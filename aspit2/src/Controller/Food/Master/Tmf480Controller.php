<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxShokuzaiShoninRouteDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf480Dao;
use Cake\Filesystem\File;
use Cake\Http\Response;
use Cake\Network\Exception\NotFoundException;

/**
 * 「企業食材一覧」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf480/ と対応。
 *
 * 食材マスタの項目修正・追加時にやるべきことメモ
 * ・類似項目名の物理名と表示名をsrc配下とwebroot配下で全検索（PhpStormでは「Ctrl+Shift+F」が便利）
 * ・一覧表示される項目は[M_企業食材一覧表示項目設定]と[MNT_企業食材一覧表示項目_PHP]で管理されているので対応必要
 * ・項目の左寄せ中央揃え右寄せは Tmf480ColumnDefine::getColumnAlignInfo() で管理されているので確認
 * ・DB値をそのまま表示でない場合は、Tmf480ColumnDefine::formatValue() および Tmf480ColumnDefine::convertValue() を確認
 * ・必要ならば src\Common\Enum\Food\Master 配下にEnumを追加
 *
 * @category Controller
 * @version  Rev 18.9.6   No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version  Rev 18.9.6   No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version  Rev 19.12.24 保守対応・No.67 企業食材一覧で条件絞込み時のレスポンス対応 by 吉村
 * @version  Rev 23.5.9   V2A9-98  食の安心情報サービスリニューアル（ｓ-1162） by 村山
 * @version  Rev 23.10.5  No.509 未取引企業名の非表示対応について（s-1222） by 鷺山
 * @version  Rev 24.4.19   V2A9-98  食の安心情報サービスリニューアル（ｓ-1162）リリース後対応 by 村山
 * @version  Rev 25.8.25  V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 藤原
 */
class Tmf480Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '25.8.25';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** 検索結果上限値。（※：2019/02/26現在の本番最大データは約６万件） */
    const SEARCH_RESULT_LIMIT = 1000000;
    /** ダウンロード履歴表示　直近3日 */
    const DOWNLOAD_HISTORY_LIMIT = 3;
    /** アップロード履歴表示　直近100件 */
    const UPLOAD_HISTORY_LIMIT = 100;
    /** アップロードファイルサイズ上限 */
    const CON_FILE_SIZE_MAX_MB = UPLOAD_FILE_SIZE_MAX_MB;
    /** アップロード処理中データ存在チェック時に使用する、抽出対象の実行日時分数 */
    const CON_PROCESSING_DATA_FILTER_MINUTES = 60;
    //endregion

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf480/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tmf480Controller->index：検索画面');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13056, 0);

            //・変数初期化処理
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
            if ($this->isAspit()) {
                $minYear = DateTimeUtility::MIN_YEAR;
                $maxYear = DateTimeUtility::MAX_YEAR;
            } else {
                $minYear = date_create('now')->modify('-1 year')->format('Y');
                $maxYear = date_create('now')->modify('+1 year')->format('Y');
            }
            $isSVR = $this->getFCMode() === FcMode::SVR;
            //検索初期値
            $searchFormData = [
                'pageLimit'             => self::PAGE_LIMIT_DEFAULT,
                'shokuzaiCodeMethod'    => CodeMethod::VALUE,
                'shokuzaiNameCondition' => 1,
                'dateBaseDateFrom'      => '',
                'dateBaseDateTo'        => '',
                'hanseihinKubun'        => ExistsFilter::ALL,
                'isKigyoMainShokuzai'   => 0,
                'isAvailableShokuzai'   => 0,
                'isUnavailableShokuzai' => 0,
                'isUnusedShokuzai'      => 0,
                'isUnmatchedShokuzai'   => 0,
                'isTankaZeroShokuzai'   => 0,
                'attachFile'            => 0,
                'deleteExpectedFood'    => ExistsFilter::NOT_EXISTS,
            ];

            $dao = new Tmf480Dao($this);

            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate(), 'showNotTraded' => "1"];
            //-->仕入先リストの存在チェック
            if (!$dao->selectExistShiiresakiList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業仕入先'));
                return;
            }

            //-->大分類リストの存在チェック
            if (!$dao->selectExistDaibunruiList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '大分類'));
                return;
            }

            //表示制御用の設定リスト取得
            $settingList = $dao->selectDisplaySetting('view', '', '', $isSVR);
            //削除予定食材項目、食材承認ルート項目の表示有無判断、中分類リストの存在チェック
            if ($isSVR) {
                $isShoninRoute = false;
                $isDisplayDeleteShokuzai = false;
                $existChubunrui = false;
                foreach ($settingList as $row) {
                    if ($row['食材承認ルート設定使用段階'] > 0) {
                        $isShoninRoute = true;
                    }
                    if ($row['不要食材削除フラグ'] > 0) {
                        $isDisplayDeleteShokuzai = true;
                    }
                    if ($row['中分類有無'] > 0) {
                        $existChubunrui = true;
                    }
                    if ($isShoninRoute && $isDisplayDeleteShokuzai && $existChubunrui) {
                        break;
                    }
                }
            } else {
                $isShoninRoute = $settingList['食材承認ルート設定使用段階'] > 0;
                $isDisplayDeleteShokuzai = $settingList['不要食材削除フラグ'] > 0;
                $existChubunrui = $settingList['中分類有無'];
            }

            if ($isShoninRoute) {
                //-->食材承認ルートの存在チェック
                $shokuzaiShoninRouteDao = new SelectboxShokuzaiShoninRouteDao($this);
                if (!$shokuzaiShoninRouteDao->selectExistList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '食材承認ルート'));
                    return;
                }
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmf480', 'loadMeisai');
            $this->addJsUrlParameter('URL_UPDATE', 'tmf480', 'update');
            $this->addJsUrlParameter('URL_KICK_EXE_DOWNLOAD', 'tmf480', 'kickExeDownload');
            $this->addJsUrlParameter('URL_WAIT_DOWNLOAD', 'tmf480', 'waitDownload');
            $this->addJsUrlParameter('URL_LOAD_LAYER_UPLOAD', 'tmf480', 'loadLayerUpload');
            $this->addJsUrlParameter('URL_UPLOAD_FORM', 'tmf480', 'uploadForm');
            $this->addJsUrlParameter('URL_WAIT_UPLOAD', 'tmf480', 'waitUpload');
            $this->addJsUrlParameter('URL_LOAD_LAYER_DL_UL_HISTORY', 'tmf480', 'loadLayerDlUlHistory');
            $this->addJsNumberParameter('SEARCH_RESULT_LIMIT', self::SEARCH_RESULT_LIMIT);
            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);
            $this->addJsNumberParameter('CON_FILE_SIZE_MAX_MB', self::CON_FILE_SIZE_MAX_MB);
            $this->addJsBoolParameter('IS_SVR', $isSVR);

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData', 'minYear', 'maxYear', 'isShoninRoute', 'isDisplayDeleteShokuzai', 'existChubunrui', 'isSVR'));
        } catch (AspitException $e) {
            $this->logger->error('Tmf480Controller->index：検索画面エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf480/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('HTML読み込み処理');
        $this->logger->debug('Tmf480Controller->loadMeisai：HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $dao = new Tmf480Dao($this);
        $timeList = []; //←処理時間計測用リスト

        //画面から検索値を取得
        $meisaiFormData = $this->request->getData() + self::getSearchFormDefault();
        $isSVR = $meisaiFormData['isSVR'] === '1';
        // ページ処理
        $pagingData = new PagingItem();

        // 削除予定食材を抽出対象から除外しない時
        $isDisplayDeleteRelease = ($meisaiFormData['deleteExpectedFood'] !== ExistsFilter::NOT_EXISTS);

        $timeList['0_START'] = microtime(true);
        try {
            // 表示制御用の設定リスト取得
            $settingList = $dao->selectDisplaySetting('view', $meisaiFormData['shiiresaki'], (string)$meisaiFormData['kigyo'], $isSVR);
            if ($isSVR) {
                if ($meisaiFormData['kigyo'] === '0') {
                    $mergingList = [
                        '食材特殊フォーマット使用フラグ'    => '0',
                        '発注ｺﾝﾄﾛｰﾙ有無'           => '0',
                        'N価使用'                  => '0',
                        'FDB加入区分'              => '0',
                        '不要食材削除フラグ'          => '0',
                        '食材承認ルート設定使用段階'  => '0',
                        '新消費税区分使用ﾌﾗｸﾞ'     => '0',
                        'ﾚｼﾋﾟ複数調理単位使用ﾌﾗｸﾞ' => '0',
                        '伝票明細入力対象使用ﾌﾗｸﾞ' => '0',
                        '中分類有無'               => '0',
                    ];

                    foreach ($settingList as $row) {
                        foreach ($mergingList as $key => $val) {
                            $mergingList[$key] = strval(max((int)$val, (int)($row[$key] ?? 0)));
                        }
                    }
                    $settingList = $mergingList;
                }
            }
            $timeList['1_selectDisplaySetting'] = microtime(true);

            if ($meisaiFormData['createDateTime'] === '') {
                $meisaiFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                //ワークデータの更新
                $dao->insertWorkTable($meisaiFormData['createDateTime'], $meisaiFormData, $settingList, $isSVR);
                $timeList['2_insertWorkTable'] = microtime(true);
                //初回は１ページ目を表示
                $pagingData->limit = (int)$meisaiFormData['pageLimit'];
                $pagingData->page = 1;
                $existDeleteCheck = false;
            } else {
                //ワークデータ更新
                $this->logger->debug('Tmf480Controller->loadMeisai：[WM_企業食材一覧]ワークデータ更新');
                $dao->updateWorkByMeisaiData($meisaiFormData, $isSVR);
                $timeList['2_updateWorkByMeisaiData'] = microtime(true);
                //指定ページへのページネーション
                $pagingData->limit = (int)$meisaiFormData['limit'];
                $pagingData->page = (int)$meisaiFormData['page'];
                $existDeleteCheck = true;
            }

            if ($meisaiFormData['deleteExpectedFood'] === ExistsFilter::ALL) {
                //削除予定食材の有無チェック
                $isDisplayDeleteRelease = $dao->selectExistWorkDeleteExpected($meisaiFormData['createDateTime']);
                $timeList['3_selectExistWorkDeleteExpected'] = microtime(true);
            }

            //表示項目設定を取得
            if ($settingList['項目設定'] && !$isSVR) {
                // 表示項目設定ありの場合
                $showTable = $dao->selectShowTable_Setting($settingList, 'view');
                $timeList['4_selectShowTable_Setting'] = microtime(true);
            } else {
                // 表示項目設定なしの場合
                $showTable = $dao->selectShowTable_Default($settingList, 'view', $isSVR);
                $timeList['4_selectShowTable_Default'] = microtime(true);
            }
            // 固定項目の場所を特定
            $fixedCols = array_reduce($showTable, function ($carry, $item) {
                $carry += ($item['表示固定区分'] == 1) ? 1 : 0;
                return $carry;
            }, ($isDisplayDeleteRelease ? 1 : 0));

            //[WM_企業食材一覧]ワークデータのレコードを取得
            $this->logger->debug('Tmf480Controller->loadMeisai：[WM_企業食材一覧]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($meisaiFormData['createDateTime'], $pagingData);
            $timeList['5_selectSearchMeisai'] = microtime(true);
            if ($pagingData->total === 0) {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
            } else if ($pagingData->total > self::SEARCH_RESULT_LIMIT) {
                // 件数オーバー
                $resultCode = CODE_SEARCHED_RECORD_LIMIT_OVER;
            } else {
                if ($existDeleteCheck) {
                    if ($isDisplayDeleteRelease) {
                        // 削除チェックがページ外にあるかどうかを取得
                        $existDeleteCheck = $dao->selectExistWorkTableDeleteCheck($meisaiFormData['createDateTime'], $pagingData);
                        $timeList['6_selectExistWorkTableDeleteCheck'] = microtime(true);
                    } else {
                        $existDeleteCheck = false;
                    }
                }
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmf480Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        } finally {
            $timeList['9_END'] = microtime(true);
            $beforeTime = 0;
            $str = 'Tmf480Controller->loadMeisai：各処理の経過時間情報';
            foreach ($timeList as $key => $time) {
                if ($beforeTime) {
                    $diff = $time - $beforeTime;
                    $str .= sprintf("\n%34s : %-16f : %f秒", $key, $time, $diff);
                } else {
                    $str .= sprintf("\n%34s : %-16f", $key, $time);
                }
                $beforeTime = $time;
            }
            $this->logger->debug($str);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'showTable', 'pagingData', 'meisaiFormData', 'fixedCols', 'isDisplayDeleteRelease', 'existDeleteCheck', 'isSVR'));
    }

    /**
     * 検索条件フォームの初期値を返す（未定義対策用）。
     *
     * @return array
     */
    private static function getSearchFormDefault(): array
    {
        return [
            'createDateTime'        => '',
            'pageLimit'             => self::PAGE_LIMIT_DEFAULT,
            'kigyo'                 => 0,
            'shiiresaki'            => 0,
            'daibunrui'             => 0,
            'chubunrui'             => 0,
            'shokuzaiCodeFrom'      => '',
            'shokuzaiCodeTo'        => '',
            'shokuzaiCodeList'      => '',
            'shokuzaiCodeMethod'    => CodeMethod::VALUE,
            'shokuzaiName'          => '',
            'shokuzaiNameCondition' => 1,
            'dateBaseDateFrom'      => '',
            'dateBaseDateTo'        => '',
            'hanseihinKubun'        => ExistsFilter::ALL,
            'isKigyoMainShokuzai'   => 0,
            'isAvailableShokuzai'   => 0,
            'isUnavailableShokuzai' => 0,
            'isUnusedShokuzai'      => 0,
            'isUnmatchedShokuzai'   => 0,
            'isTankaZeroShokuzai'   => 0,
            'attachFile'            => 0,
            'shoninRoute'           => 0,
            'deleteExpectedFood'    => ExistsFilter::ALL,
            'sortKey'               => '',
            'sortSequence'          => '',
        ];
    }


    /**
     * 削除予定解除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf480/update で呼ばれる。
     */
    public function update()
    {
        $this->logger->operation('削除予定解除処理');
        $this->logger->debug('Tmf480Controller->update：削除予定解除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmf480Dao($this);
        //画面から検索値を取得
        $meisaiFormData = $this->request->getData();
        $isSVR = $meisaiFormData['isSVR'] === '1';

        //・更新処理
        try {
            // チェックボックスの状態をワークに保存する
            $dao->updateWorkByMeisaiData($meisaiFormData, $isSVR);

            $this->transaction(function () use ($dao, $meisaiFormData) {
                return $dao->updateCancelDelete($meisaiFormData['createDateTime']);
            }, $dao->getConnectionNo());
            //更新成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_FOOD_CANCEL_DELETE_SHOKUZAI);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            if ($resultCode == CODE_DB_ERROR) {
                $resultMessage = "食材の削除予定解除に失敗しました。\n再度検索を行ったうえで対象を指定してください。";
            } else {
                $resultMessage = $e->getMessage();
            }
            $this->logger->error('Tmf480Controller->update：更新失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    //region ダウンロード関連

    /**
     * 明細のダウンロード処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf480/kickExeDownload で呼ばれる。
     */
    public function kickExeDownload()
    {
        $this->logger->operation('ダウンロード処理');
        $this->logger->debug('Tmf480Controller->kickExeDownload：ダウンロード処理' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $dao = new Tmf480Dao($this);
        $shoriId = '';
        $batchId = '';

        //画面から検索値を取得
        $requestData = $this->request->getData() + self::getSearchFormDefault();
        try {
            list($batchSqlId, $shoriId) = $this->transaction(function () use ($dao, $requestData) {
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                $isSVR = $requestData['isSVR'] === '1';

                // 表示制御用の設定リスト取得
                $settingList = $dao->selectDisplaySetting('download', $requestData['shiiresaki'], (string)$requestData['kigyo'], $isSVR);
                if ($isSVR) {
                    if ($requestData['kigyo'] === '0') {
                        $mergingList = [
                            '食材特殊フォーマット使用フラグ'    => '0',
                            '発注ｺﾝﾄﾛｰﾙ有無'           => '0',
                            'N価使用'                  => '0',
                            'FDB加入区分'              => '0',
                            '不要食材削除フラグ'          => '0',
                            '食材承認ルート設定使用段階'  => '0',
                            '新消費税区分使用ﾌﾗｸﾞ'     => '0',
                            'ﾚｼﾋﾟ複数調理単位使用ﾌﾗｸﾞ' => '0',
                            '伝票明細入力対象使用ﾌﾗｸﾞ' => '0',
                            '中分類有無'               => '0',
                        ];

                        foreach ($settingList as $row) {
                            foreach ($mergingList as $key => $val) {
                                $mergingList[$key] = strval(max((int)$val, (int)($row[$key] ?? 0)));
                            }
                        }
                        $settingList = $mergingList;
                    }
                }
                //ワークデータの登録
                $batchSqlId = $dao->insertBatchSql_ForInsertWork($createDateTime, $requestData, $settingList, $isSVR);
                //ダウンロードログに保存
                $shoriId = $dao->insertDownloadLogTables($createDateTime, $requestData, $settingList, $this->getProgramId(), $isSVR);

                return [$batchSqlId, $shoriId];
            }, $dao->getConnectionNo());

            //・企業食材ダウンロードバッチを起動： TMPL30/TMPL30.exe 処理ID バッチSQLID 仕入先CD
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TMPL30' . DS . 'TMPL30.exe ' . $shoriId . ' ' . $batchSqlId . ' ' . $requestData['shiiresaki'];
            $this->logger->debug('Tmf480Controller->kickExeDownload：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                //バッチエラー時、ログから削除
                $dao->deleteDownloadLogTables($shoriId);
            }

        } catch (AspitException $e) {
            $this->logger->error('Tmf480Controller->kickExeDownload：ダウンロード処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'requestData'));

    }

    /**
     * ダウンロード待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf480/waitDownload で呼ばれる。
     */
    public function waitDownload()
    {
        $this->logger->operation('ダウンロード待ち合わせ処理');
        $this->logger->debug('Tmf480Controller->waitDownload：ダウンロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];

        // バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];

        try {
            $dao = new LDownloadLogDao($this);
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //処理IDをもとに処理ステータスを取得
                    $status = $dao->selectDownloadStatus($shoriId);
                    break;
                default:
                    //バッチ起動時に異常終了
                    $status = LStatusCode::NG;
                    //[L_ダウンロードログF].[処理ｽﾃｰﾀｽ]を999(異常終了)に更新
                    $dao->updateDownloadLogStatus_ProcessingToFailed($shoriId);
                    break;
            }

        } catch (AspitException $e) {
            $this->logger->error('Tmf480Controller->waitDownload：ダウンロード待ち合わせ要求失敗', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }
    //endregion


    //region アップロード関連
    /**
     * アップロードレイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf480/loadLayerUpload で呼ばれる。
     *
     * 無条件にHTML返すだけなので特に処理なし。
     */
    public function loadLayerUpload()
    {
        $this->logger->operation('アップロードレイヤHTML読み込み処理');
    }

    /**
     * アップロードフォームHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf480/uploadForm で呼ばれる。
     *
     * <iframe>内。
     */
    public function uploadForm()
    {
        $this->logger->operation('アップロードフォームHTML読み込み処理');
        //iFrame専用の共通初期化処理を実施
        $this->initializeForIFrame();
    }

    /**
     * ファイルアップロード処理。
     *
     * 受信したファイルを所定のアップロードフォルダに移動し、アップロードバッチを起動する。
     *
     * URL:/ASPIT_BASE/food/master/tmf480/uploadFile で呼ばれる。
     */
    public function uploadFile()
    {
        $this->logger->operation('ファイルアップロード処理');
        $this->logger->debug('Tmf480Controller->uploadFile：ファイルアップロード処理' . var_export($this->request->getData(), TRUE));

        $shoriId = '';
        $batchId = '';
        try {
            $dao = new Tmf480Dao($this);

            //・[L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_企業食材] へ登録
            $shoriId = $this->transaction(function () use ($dao) {
                //アップロードフォルダパスを準備
                $uploadFolder = self::getUploadFolderPath();
                if (!file_exists($uploadFolder)) {
                    mkdir($uploadFolder, 0777, TRUE);
                }
                $requestData = $this->request->getData();
                $uploadFile = $requestData['uploadFile'];
                $fileName = $uploadFile['name'];
                if ($uploadFile['size'] === 0) {
                    throw new AspitUnexpectedException();
                }
                $uploadFilePath = $uploadFolder . basename($uploadFile['tmp_name']);
                //一時ファイルをアップロードフォルダへ移動する
                move_uploaded_file($uploadFile['tmp_name'], $uploadFilePath);
                //ログテーブルへ登録
                return $dao->insertUploadLog($uploadFilePath, $fileName);
            }, $dao->getConnectionNo());

            //・企業食材アップロードバッチを起動： TMP520/TMP520.exe 処理ID
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TMP520' . DS . 'TMP520.exe ' . $shoriId;
            $this->logger->debug('Tmf480Controller->uploadFile：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);

            if ($result['batchId'] === '') {
                $this->logger->debug('TMP520バッチ起動エラー');
                $resultCode = $result['resultCode'];
                $resultMessage = $result['resultMessage'];
            } else {
                $batchId = $result['batchId'];
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '';
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                //バッチ起動リクエストのエラー時、ステータスを異常終了に更新
                $dao->updateUploadLogStatusFailed($shoriId);
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //iFrame専用の共通初期化処理を実施
        parent::initializeForIFrame();

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId'));
    }

    /**
     * アップロード待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf480/waitUpload で呼ばれる。
     */
    public function waitUpload()
    {
        $this->logger->operation('アップロード待ち合わせ処理');
        $this->logger->debug('Tmf480Controller->waitUpload：アップロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];

        // バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];

        try {
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //処理IDをもとに処理ステータスを取得
                    $dao = new Tmf480Dao($this);
                    $status = $dao->selectUploadLogStatus($shoriId);
                    break;
                default:
                    $status = 999;
                    break;
            }

        } catch (AspitException $e) {
            $this->logger->error('Tmf480Controller->waitUpload：アップロード待ち合わせ要求失敗', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = 999;
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }
    //endregion

    /**
     * DL/UL履歴レイヤーHTML読み込み処理
     *
     * URL:/ASPIT_BASE/food/master/tmf480/loadLayerDlUlHistory で呼ばれる。
     */
    public function loadLayerDlUlHistory()
    {
        $this->logger->operation('DL/UL履歴レイヤーHTML読み込み処理');
        $this->logger->debug('Tmf480Controller->loadLayerDlUlHistory：DL/UL履歴レイヤーHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        $openTimestamp = date_create_immutable('now')->getTimestamp();
        $existsProcessing = false;
        try {

            //・変数初期化処理
            $dao = new Tmf480Dao($this);

            //[L_ダウンロードログF]のレコード取得
            $this->logger->debug('Tmf480Controller->loadLayerDownloadHistory：[L_ダウンロードログF]のレコード取得');
            $downloadLogList = $dao->selectDownloadLog($this->getFCMode(), self::DOWNLOAD_HISTORY_LIMIT);
            if ($downloadLogList) {
                //[L_ダウンロード検索条件F]のレコード取得
                $this->logger->debug('Tmf480Controller->loadLayerDownloadHistory：[L_ダウンロード検索条件F]のレコード取得');
                $downloadCriteriaList = $dao->selectDownloadCriteria($this->getFCMode(), self::DOWNLOAD_HISTORY_LIMIT);
            }

            //[L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_企業食材]のレコード取得
            $uploadLogList = $dao->selectUploadHistory();

            //現在日時-1時間のタイムスタンプ
            $borderTimestamp = date_create_immutable('now -1 hour')->getTimestamp();

            foreach ($downloadLogList as $downloadLog) {
                if ($downloadLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($downloadLog['作成日時'])) {
                    $existsProcessing = true;
                    break;
                }
            }
            if (!$existsProcessing) {
                foreach ($uploadLogList as $uploadLog) {
                    if ($uploadLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($uploadLog['実行日時'])) {
                        $existsProcessing = true;
                        break;
                    }
                }
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $this->logger->error('Tmf480Controller->loadLayerDlUlHistory：レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'downloadLogList', 'downloadCriteriaList', 'uploadLogList', 'existsProcessing', 'openTimestamp'));
    }

    /**
     * 指定ファイルのダウンロードレスポンス生成
     *
     * URL:/ASPIT_BASE/food/master/tmf480/download-file で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     * @throws AspitException ダウンロードファイル取得エラー時
     */
    public function downloadFile()
    {
        $this->logger->operation('ファイルダウンロード処理');
        $this->logger->debug('Tmf480Controller->downloadFile：ファイルダウンロード処理：' . var_export($this->request->getData(), TRUE));

        $requestData = $this->request->getData();

        try {
            $dao = new Tmf480Dao($this);

            //処理IDをもとにﾌｧｲﾙ名・保存先ファイルパスを取得
            switch ($requestData['sourceType']) {
                case 'download':
                    list($fileName, $filePath) = $dao->selectDownloadFileInfo($requestData['shoriId'], $this->getFCMode(), $this->getProgramId());
                    break;
                case 'upload':
                    list($fileName, $filePath) = $dao->selectUploadFileInfo($requestData['shoriId']);
                    break;
                case 'uploadError':
                    list($fileName, $filePath) = $dao->selectUploadErrorFileInfo($requestData['shoriId']);
                    break;
                default:
                    throw new AspitUnexpectedException();
            }

            $file = new File($filePath);
            if (!$file->exists()) {
                $this->logger->error('Tmf480Controller->downloadFile：ダウンロード失敗：ファイルが見つからないかアクセスできません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }
            if (!$file->readable()) {
                $this->logger->error('Tmf480Controller->downloadFile：ダウンロード失敗：ファイルの読み込みができません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }
            $response = $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $response;
        } catch (AspitNoRecordException $e) {
            $this->logger->error('Tmf480Controller->downloadFile：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        } catch (NotFoundException $e) {
            $this->logger->error('Tmf480Controller->downloadFile：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }

    //region 画面の仕様に合わせて実装が必要な３メソッド

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        if ($this->fcMode === NULL) {
            $this->fcMode = $this->getFCModeByRequest();
        }
        return $this->fcMode;
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     * @see BaseAspitFoodController
     */
    public function getTenpoKubun(): string
    {
        return TenpoKubun::ALL;
    }

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }
    //endregion
}
