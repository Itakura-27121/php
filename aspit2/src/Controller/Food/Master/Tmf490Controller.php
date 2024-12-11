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
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf490Dao;
use Cake\Filesystem\File;
use Cake\Http\Response;
use Cake\Network\Exception\NotFoundException;

/**
 * 「業者食材一覧」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf490/ と対応。
 *
 * 食材マスタの項目修正・追加時にやるべきことメモ
 * ・類似項目名の物理名と表示名をsrc配下とwebroot配下で全検索（PhpStormでは「Ctrl+Shift+F」が便利）
 * ・一覧表示される項目は[M_業者食材一覧表示項目設定]と[MNT_業者食材一覧表示項目_PHP]で管理されているので対応必要
 * ・項目の左寄せ中央揃え右寄せは Tmf490ColumnDefine::getColumnAlignInfo() で管理されているので確認
 * ・DB値をそのまま表示でない場合は、Tmf490ColumnDefine::formatValue() および Tmf480ColumnDefine::convertValue() を確認
 * ・必要ならば src\Common\Enum\Food\Master 配下にEnumを追加
 *
 * @category Controller
 * @version  Rev 18.9.6   No.18_041  食材マスタ関連機能改修 新規作成 by 神宮
 * @version  Rev 18.9.6   No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version  Rev 23.5.25  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 * @version  Rev 23.6.20  V2A9-488 トーホー様買掛システム（1次フェーズ） by 川村
 * @version  Rev 23.10.03  V2A9-98 食の安心情報サービス リニューアル by 村山
 * @version  Rev 23.12.25  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 中間
 * @version  Rev 24.4.5  V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11339) by 阿部
 * @version  Rev 24.9.19  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1332） by 白水
 * @version  Rev 24.12.11 V2A9-1081 トーホー様買掛案件の追加対応2次（s-1343） by 高柳
 */
class Tmf490Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '24.12.11';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** 検索結果上限値。（※：2019/02/26現在の本番最大データは約２４万件） */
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
     * URL:/ASPIT_BASE/food/master/tmf490/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tmf490Controller->index：検索画面');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13057, 0);

            //・変数初期化処理
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
            if ($this->isAspit()) {
                $minYear = DateTimeUtility::MIN_YEAR;
                $maxYear = DateTimeUtility::MAX_YEAR;
            } else {
                $minYear = date_create()->modify('-1 year')->format('Y');
                $maxYear = date_create()->modify('+1 year')->format('Y');
            }
            //検索初期値
            $searchFormData = [
                'pageLimit'             => self::PAGE_LIMIT_DEFAULT,
                'shokuzaiCodeMethod'    => CodeMethod::VALUE,
                'shokuzaiNameCondition' => 1,
                'dateBaseDateFrom'      => '',
                'dateBaseDateTo'        => '',
                'attachFile'            => 0,
                'deleteExpectedFood'    => ExistsFilter::NOT_EXISTS,
            ];

            $dao = new Tmf490Dao($this);

            // 帳合先専用ﾓｼﾞｭｰﾙ判定
            $isChoai = $this->isChoai();

            //・必須マスタ存在チェック
            $criteria = ['kigyoTenpo' => $this->getKigyoTenpo(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate(), 'maintenanceOnly' => 0];
            if ($isChoai) {
                if (!$dao->selectExistChoaiTenpo()) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '帳合先店舗'));
                    return;
                }
            } else {
                //-->企業リストの存在チェック
                if (!$dao->selectExistKigyoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業仕入先'));
                    return;
                }
            }

            //表示制御用の設定リスト取得
            $settingList = $dao->selectDisplaySetting('view');
            //削除予定食材項目、企業情報上書き更新ボタンの表示有無判断、中分類リストの存在チェック
            $isDisplayKigyoInfoUpdateButton = $settingList['企業情報上書更新ボタン表示有無'] > 0;
            $isDisplayDeleteShokuzai = $settingList['不要食材削除フラグ'] > 0;
            $existChubunrui = $settingList['中分類有無'];
            $isDisplayPerTenpoDownloadButton = $settingList['店舗毎単価ダウンロードボタン表示有無'] > 0;

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmf490', 'loadMeisai');
            $this->addJsUrlParameter('URL_UPDATE_CANCEL_DELETE', 'tmf490', 'updateCancelDelete');
            $this->addJsUrlParameter('URL_UPDATE_CONFIRM', 'tmf490', 'updateConfirm');
            $this->addJsUrlParameter('URL_UPDATE_KIGYO_INFO', 'tmf490', 'updateKigyoInfo');
            $this->addJsUrlParameter('URL_KICK_EXE_DOWNLOAD', 'tmf490', 'kickExeDownload');
            $this->addJsUrlParameter('URL_WAIT_DOWNLOAD', 'tmf490', 'waitDownload');
            $this->addJsUrlParameter('URL_LOAD_LAYER_UPLOAD', 'tmf490', 'loadLayerUpload');
            $this->addJsUrlParameter('URL_UPLOAD_FORM', 'tmf490', 'uploadForm');
            $this->addJsUrlParameter('URL_WAIT_UPLOAD', 'tmf490', 'waitUpload');
            $this->addJsUrlParameter('URL_LOAD_LAYER_DL_UL_HISTORY', 'tmf490', 'loadLayerDlUlHistory');
            $this->addJsNumberParameter('SEARCH_RESULT_LIMIT', self::SEARCH_RESULT_LIMIT);
            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);
            $this->addJsNumberParameter('CON_FILE_SIZE_MAX_MB', self::CON_FILE_SIZE_MAX_MB);

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData', 'minYear', 'maxYear', 'isDisplayKigyoInfoUpdateButton', 'isDisplayDeleteShokuzai', 'existChubunrui', 'isDisplayPerTenpoDownloadButton', 'isChoai'));
        } catch (AspitException $e) {
            $this->logger->error('Tmf490Controller->index：検索画面エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面のHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf490/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面のHTML読み込み処理');
        $this->logger->debug('Tmf490Controller->loadMeisai：明細画面のHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmf490Dao($this);
        $timeList = []; //←処理時間計測用リスト

        //画面から検索値を取得
        $meisaiFormData = $this->request->getData() + self::getSearchFormDefault();

        // ページ処理
        $pagingData = new PagingItem();

        // 削除予定食材を抽出対象から除外しない時
        $isDisplayDeleteRelease = ($meisaiFormData['deleteExpectedFood'] !== ExistsFilter::NOT_EXISTS);

        $timeList['0_START'] = microtime(true);
        $showTable = [];
        $fixedCols = [];
        $isDisplayConfirm = false;
        $existDeleteCheck = false;
        $existConfirm = false;
        $isChoai = $meisaiFormData['choaiFlg'] === "1";
        try {
            //発注基本マスタによる登録企業有無による項目の表示制御を設定
            $settingList = $dao->selectDisplaySetting('view', $meisaiFormData['kigyo']);
            $timeList['1_selectDisplaySetting'] = microtime(true);

            if ($meisaiFormData['createDateTime'] === '') {
                $meisaiFormData['createDateTime'] = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

                //[WM_業者食材一覧]ワークデータを作成
                $this->logger->debug('Tmf490Controller->loadMeisai：[WM_業者食材一覧]ワークデータを作成');
                //ワークデータの登録
                $dao->insertWorkTable($meisaiFormData['createDateTime'], $meisaiFormData, $settingList);
                $timeList['2_insertWorkTable'] = microtime(true);
                //初回は１ページ目を表示
                $pagingData->limit = (int)$meisaiFormData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //[WM_業者食材一覧]ワークデータを更新
                $this->logger->debug('Tmf490Controller->loadMeisai：[WM_業者食材一覧]ワークデータを更新');
                $dao->updateWorkByMeisaiData($meisaiFormData);
                $timeList['2_updateWorkByMeisaiData'] = microtime(true);
                //指定ページへのページネーション
                $pagingData->limit = (int)$meisaiFormData['limit'];
                $pagingData->page = (int)$meisaiFormData['page'];
                $existDeleteCheck = true;
                $existConfirm = true;
            }

            if ($meisaiFormData['deleteExpectedFood'] === ExistsFilter::ALL) {
                //削除予定食材の有無チェック
                $isDisplayDeleteRelease = $dao->selectExistWorkDeleteExpected($meisaiFormData['createDateTime']);
                $timeList['3_selectExistWorkDeleteExpected'] = microtime(true);
            }

            //表示項目設定を取得する
            if ($isChoai) {
                // 帳合先専用ﾓｼﾞｭｰﾙの場合
                $showTable = $dao->selectShowTable_Default($settingList, 'choai');
            } else if ($settingList['項目設定']) {
                // 表示項目設定ありの場合
                $showTable = $dao->selectShowTable_Setting($settingList, 'view');
                $timeList['4_selectShowTable_Setting'] = microtime(true);
            } else {
                // 表示項目設定なしの場合
                $showTable = $dao->selectShowTable_Default($settingList, 'view');
                $timeList['4_selectShowTable_Default'] = microtime(true);
            }
            if ($meisaiFormData['deleteExpectedFood'] === ExistsFilter::EXISTS) {
                //「削除予定食材のみを対象とする」を選択時、確認列を非表示
                $showTable = array_filter($showTable, function ($item) {
                    return $item['TBL項目名'] !== '確認ﾌﾗｸﾞ';
                });
            } else {
                //確認列の表示判定
                $isDisplayConfirm = array_reduce($showTable, function ($carry, $item) {
                    if ($item['TBL項目名'] === '確認ﾌﾗｸﾞ') {
                        $carry = true;
                    }
                    return $carry;
                }, false);
                if ($isDisplayConfirm) {
                    $isDisplayConfirm = $dao->selectExistWorkKigyoUpdate($meisaiFormData['createDateTime']);
                }
            }

            // 固定項目の場所を特定
            $fixedCols = array_reduce($showTable, function ($carry, $item) {
                $carry += ($item['表示固定区分'] == 1) ? 1 : 0;
                return $carry;
            }, ($isDisplayDeleteRelease ? 1 : 0));

            //[WM_業者食材一覧]ワークデータのレコードを取得
            $this->logger->debug('Tmf490Controller->loadMeisai：[WM_業者食材一覧]ワークデータを取得');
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
                if ($existConfirm) {
                    if ($isDisplayConfirm) {
                        // 確認チェックがページ外にあるかどうかを取得
                        $existConfirm = $dao->selectExistWorkTableConfirmFlag($meisaiFormData['createDateTime'], $pagingData);
                        $timeList['7_selectExistWorkTableConfirmFlag'] = microtime(true);
                    } else {
                        $existConfirm = false;
                    }
                }

                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmf490Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        } finally {
            $timeList['9_END'] = microtime(true);
            $beforeTime = 0;
            $str = 'Tmf490Controller->loadMeisai：各処理の経過時間情報';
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
        $this->set(compact('resultCode',
            'showTable',
            'pagingData',
            'meisaiFormData',
            'fixedCols',
            'isDisplayDeleteRelease',
            'isDisplayConfirm',
            'existDeleteCheck',
            'existConfirm',
            'isChoai'));
    }

    /**
     * 検索条件フォームの初期値を返す（未定義対策用）。
     *
     * @return array
     */
    private static function getSearchFormDefault(): array
    {
        return [
            'createDateTime'         => '',
            'shokuzaiCodeFrom'       => '',
            'shokuzaiCodeTo'         => '',
            'shokuzaiCodeList'       => '',
            'shokuzaiCodeMethod'     => '',
            'isYetShoninShokuzai'    => 0,
            'isShoninShokuzai'       => 0,
            'isRefusedShokuzai'      => 0,
            'isYetConfirmedShokuzai' => 0,
            'isUnmatchedShokuzai'    => 0,
            'isTankaZeroShokuzai'    => 0,
            'deleteExpectedFood'     => ExistsFilter::ALL,
            'sortKey'                => '',
            'sortSequence'           => '',
        ];
    }

    //region 更新系処理

    /**
     * 削除予定解除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf490/updateCancelDelete で呼ばれる。
     */
    public function updateCancelDelete()
    {
        $this->logger->operation('削除予定解除処理');
        $this->logger->debug('Tmf490Controller->updateCancelDelete：削除予定解除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmf490Dao($this);
        //画面からリクエストデータを取得
        $requestData = $this->request->getData();

        try {
            //・チェックボックスの状態をワークに保存する
            $dao->updateWorkByMeisaiData($requestData);

            //・更新トランザクション処理
            $this->transaction(function () use ($dao, $requestData) {
                $dao->updateCancelDelete($requestData['createDateTime']);
            }, $dao->getConnectionNo());

            //・更新成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_FOOD_CANCEL_DELETE_SHOKUZAI);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            if ($resultCode == CODE_DB_ERROR) {
                $resultMessage = "食材の削除予定解除に失敗しました。\n再度検索を行ったうえで対象を指定してください。";
            } else {
                $resultMessage = $e->getMessage();
            }
            $this->logger->error('Tmf480Controller->updateCancelDelete：更新失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->withtype('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 確認処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf490/updateConfirm で呼ばれる。
     */
    public function updateConfirm()
    {
        $this->logger->operation('確認処理');
        $this->logger->debug('Tmf490Controller->updateConfirm：確認処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmf490Dao($this);
        //画面からリクエストデータを取得
        $requestData = $this->request->getData();

        try {
            //・更新前に明細情報の反映
            $this->logger->debug('Tmf490Controller->updateConfirm：[WM_業者食材一覧]ワークデータを更新');
            $dao->updateWorkByMeisaiData($requestData);

            //・更新対象の取得
            $shokuzaiList = $dao->selectShokuzaiList_updateConfirm($requestData['createDateTime']);

            //・企業情報上書更新の更新トランザクション処理
            $this->updateKigyoInfoTransaction($dao, $shokuzaiList);

            //・更新成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '確認' . $this->getMessage(CODE_UPDATE_SUCCESSFUL);
        } catch (AspitException $e) {
            $this->logger->error('Tmf490Controller->updateKigyoInfoLogic：更新失敗', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            if ($resultCode == CODE_DB_ERROR) {
                $resultMessage = "食材の確認に失敗しました。\n再度検索を行ったうえで対象を指定してください。";
            } else if ($resultCode == CODE_SQL_DEADLOCK) {
                $resultMessage = $this->getMessage(CODE_UPDATED);
            }
        }

        //返却形式をJSON指定
        $this->response->withtype('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 企業情報上書更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf490/updateKigyoInfo で呼ばれる。
     */
    public function updateKigyoInfo()
    {
        $this->logger->operation('企業情報上書更新処理');
        $this->logger->debug('Tmf490Controller->updateKigyoInfo：企業情報上書更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmf490Dao($this);

        try {
            //・更新対象の取得
            $shokuzaiList = $dao->selectShokuzaiList_updateKigyoInfo();

            if ($shokuzaiList) {
                //・企業情報上書更新の更新トランザクション処理
                $this->updateKigyoInfoTransaction($dao, $shokuzaiList);

                //・更新成功
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '上書' . $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = '上書' . $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tmf490Controller->updateKigyoInfoLogic：更新失敗', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            if ($resultCode == CODE_DB_ERROR) {
                $resultMessage = $this->getMessage(CODE_UPDATE_FAILED);
            } else if ($resultCode == CODE_SQL_DEADLOCK) {
                $resultMessage = $this->getMessage(CODE_UPDATED);
            }
        }

        //返却形式をJSON指定
        $this->response->withtype('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 企業情報上書更新の更新トランザクション処理
     *
     * @param Tmf490Dao $dao          DAO
     * @param array     $shokuzaiList 更新対象の食材情報リスト
     * @throws AspitException DBエラー発生時
     */
    private function updateKigyoInfoTransaction(Tmf490Dao $dao, array $shokuzaiList)
    {
        //・設定の取得
        $settingList = $dao->selectDisplaySetting('view');

        //・更新トランザクション
        $this->transaction(function () use ($dao, $shokuzaiList, $settingList) {
            //----------------------------------------------------------------------------
            // ★注意★
            // [M_業者企業食材]のトリガーを1レコードずつ起動するため、UPDATEを１食材ずつ実行する
            //----------------------------------------------------------------------------
            $updateDateTime = date_create()->format(DateTimeUtility::DATE_TIME);
            foreach ($shokuzaiList as $shokuzaiInfo) {
                $shokuzaiId = $shokuzaiInfo['食材ID'];
                //・[M_業者企業食材] を更新
                if (!$dao->updateGyoshaColumns_GyoshaKigyoShokuzai($updateDateTime, $shokuzaiId)) {
                    throw new AspitDatabaseException(<<<MESSAGE
仕入先コード「{$shokuzaiInfo['仕入先CD']}」と企業コード「{$shokuzaiInfo['企業CD']}」の間で使用する
仕入先食材コード「{$shokuzaiInfo['仕入先食材CD']}」の食材は
他のユーザーよりすでに更新されています。
MESSAGE
                        , CODE_DELETED);
                }
                if ($settingList['店舗毎単価ダウンロードボタン表示有無'] > 0) {
                    //・[M_業者企業食材_店舗毎] を更新
                    $dao->updateGyoshaColumns_GyoshaKigyoShokuzaiPerTenpo($shokuzaiId);
                }
                if ($settingList['N価使用'] > 0) {
                    //・[M_業者企業食材_単価] を更新
                    $dao->updateGyoshaColumns_GyoshaKigyoShokuzaiTanka($updateDateTime, $shokuzaiId, 2);
                    $dao->updateGyoshaColumns_GyoshaKigyoShokuzaiTanka($updateDateTime, $shokuzaiId, 3);
                }
                //・ストアド[PM_業者企業食材_承認履歴_登録更新]を呼び出し
                $dao->executePmGyoshaKigyoShokuzaiShoninHistoryUpdate($updateDateTime, $shokuzaiId);
            }
        });
    }
    //endregion

    //region ダウンロード関連

    /**
     * 明細のダウンロード処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf490/kickExeDownload で呼ばれる。
     */
    public function kickExeDownload()
    {
        $this->logger->operation('ダウンロード処理');
        $this->logger->debug('Tmf490Controller->kickExeDownload：ダウンロード処理' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $dao = new Tmf490Dao($this);
        $shoriId = '';
        $batchId = '';

        //画面から検索値を取得
        $requestData = $this->request->getData() + self::getSearchFormDefault();

        try {
            list($batchSqlId, $shoriId) = $this->transaction(function () use ($dao, $requestData) {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

                // 表示制御用の設定リスト取得
                $settingList = $dao->selectDisplaySetting('download', $requestData['kigyo']);

                //ワークデータの登録
                $batchSqlId = $dao->insertBatchSql_ForInsertWork($createDateTime, $requestData, $settingList);
                //ダウンロードログに保存
                $shoriId = $dao->insertDownloadLogTables($createDateTime, $requestData, $settingList);

                return [$batchSqlId, $shoriId];
            }, $dao->getConnectionNo());

            //・業者食材ダウンロードバッチを起動： TMPL40/TMPL40.exe 処理ID バッチSQLID 企業CD
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TMPL40' . DS . 'TMPL40.exe ' . $shoriId . ' ' . $batchSqlId . ' ' . $requestData['kigyo'];
            $this->logger->debug('Tmf490Controller->kickExeDownload：バッチ起動：' . $command);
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
            $this->logger->error('Tmf490Controller->kickExeDownload：ダウンロード処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //返却形式をJSON指定
        $this->response->withtype('json');
        //結果返却
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'requestData'));
    }

    /**
     * ダウンロード待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf490/waitDownload で呼ばれる。
     */
    public function waitDownload()
    {
        $this->logger->operation('ダウンロード待ち合わせ処理');
        $this->logger->debug('Tmf490Controller->waitDownload：ダウンロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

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
            $this->logger->error('Tmf490Controller->waitDownload：帳票待ち合わせ要求失敗', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }
        //返却形式をJSON指定
        $this->response->withtype('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }
    //endregion

    //region アップロード関連
    /**
     * アップロードレイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf490/loadLayerUpload で呼ばれる。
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
     * URL:/ASPIT_BASE/food/master/tmf490/uploadForm で呼ばれる。
     *
     * <iframe>内。
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function uploadForm()
    {
        $this->logger->operation('アップロードフォームHTML読み込み処理');
        //iFrame専用の共通初期化処理を実施
        $isChoai = ($_GET['isChoai'] === "1");
        $dao = new Tmf490Dao($this);
        $settingList = $dao->selectDisplaySetting('view');
        $isDisplayPerTenpoDownloadButton = $settingList['店舗毎単価ダウンロードボタン表示有無'] > 0;
        //・画面固有View変数の初期化
        $this->set(compact('isDisplayPerTenpoDownloadButton', 'isChoai'));

        $this->initializeForIFrame();
    }

    /**
     * ファイルアップロード処理。
     *
     * 受信したファイルを所定のアップロードフォルダに移動し、アップロードバッチを起動する。
     *
     * URL:/ASPIT_BASE/food/master/tmf490/uploadFile で呼ばれる。
     */
    public function uploadFile()
    {
        $this->logger->operation('ファイルアップロード処理');
        $this->logger->debug('Tmf490Controller->uploadFile：ファイルアップロード処理' . var_export($this->request->getData(), TRUE));

        $shoriId = '';
        $batchId = '';
        try {
            $dao = new Tmf490Dao($this);

            //・[L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_企業食材] へ登録
            $shoriId = $this->transaction(function () use ($dao) {
                //アップロードフォルダパスを準備
                $uploadFolder = self::getUploadFolderPath();
                if (!file_exists($uploadFolder)) {
                    mkdir($uploadFolder, 0777, TRUE);
                }
                $requestData = $this->request->getData();
                if ($requestData['fileKbn']) {
                    $fileKbn = (int)$requestData['fileKbn'];
                } else {
                    $fileKbn = 1;
                }
                $uploadFile = $requestData['uploadFile'];
                $fileName = $uploadFile['name'];
                if ($uploadFile['size'] === 0) {
                    throw new AspitUnexpectedException();
                }
                $uploadFilePath = $uploadFolder . basename($uploadFile['tmp_name']);
                //一時ファイルをアップロードフォルダへ移動する
                move_uploaded_file($uploadFile['tmp_name'], $uploadFilePath);
                //ログテーブルへ登録
                return $dao->insertUploadLog($uploadFilePath, $fileName, $fileKbn, (int)$requestData['isChoai']);
            }, $dao->getConnectionNo());

            //・業者食材アップロードバッチを起動： TMP530/TMP530.exe 処理ID
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TMP530' . DS . 'TMP530.exe ' . $shoriId;
            $this->logger->debug('Tmf490Controller->uploadFile：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);

            if ($result['batchId'] === '') {
                $this->logger->debug('TMP530バッチ起動エラー');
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
     * URL:/ASPIT_BASE/food/master/tmf490/waitUpload で呼ばれる。
     */
    public function waitUpload()
    {
        $this->logger->operation('アップロード待ち合わせ処理');
        $this->logger->debug('Tmf490Controller->waitUpload：アップロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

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
                    $dao = new Tmf490Dao($this);
                    $status = $dao->selectUploadLogStatus($shoriId);
                    break;
                default:
                    $status = 999;
                    break;
            }

        } catch (AspitException $e) {
            $this->logger->error('Tmf490Controller->waitUpload：アップロード待ち合わせ要求失敗', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = 999;
        }
        //返却形式をJSON指定
        $this->response->withtype('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }
    //endregion

    /**
     * DL/UL履歴レイヤーHTML読み込み処理
     *
     * URL:/ASPIT_BASE/food/master/tmf490/loadLayerDlUlHistory で呼ばれる。
     */
    public function loadLayerDlUlHistory()
    {
        $this->logger->operation('DL/UL履歴レイヤーHTML読み込み処理');
        $this->logger->debug('Tmf490Controller->loadLayerDlUlHistory：DL/UL履歴レイヤーHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        $openTimestamp = date_create_immutable()->getTimestamp();
        $existsProcessing = false;
        $downloadLogList = [];
        $downloadCriteriaList = [];
        $uploadLogList = [];
        $isDisplayPerTenpoDownloadButton = false;
        $isChoai = $this->isChoai();
        try {

            //・変数初期化処理
            $dao = new Tmf490Dao($this);
            $settingList = $dao->selectDisplaySetting('view');
            if ($isChoai) {
                $isDisplayPerTenpoDownloadButton = true;
            } else {
                $isDisplayPerTenpoDownloadButton = $settingList['店舗毎単価ダウンロードボタン表示有無'] > 0;
            }

            //[L_ダウンロードログF]のレコード取得
            $this->logger->debug('Tbf200Controller->loadLayerDownloadHistory：[L_ダウンロードログF]のレコード取得');
            $downloadLogList = $dao->selectDownloadLog($this->getFCMode(), self::DOWNLOAD_HISTORY_LIMIT, $isDisplayPerTenpoDownloadButton);

            if ($downloadLogList) {
                //[L_ダウンロード検索条件F]のレコード取得
                $this->logger->debug('Tbf200Controller->loadLayerDownloadHistory：[L_ダウンロード検索条件F]のレコード取得');
                $downloadCriteriaList = $dao->selectDownloadCriteria($this->getFCMode(), self::DOWNLOAD_HISTORY_LIMIT);
            }

            //[L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_業者食材]のレコード取得
            $uploadLogList = $dao->selectUploadHistory($isDisplayPerTenpoDownloadButton);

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
            $this->logger->error('Tmf490Controller->loadLayerDlUlHistory：レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode',
            'resultMessage',
            'downloadLogList',
            'downloadCriteriaList',
            'uploadLogList',
            'existsProcessing',
            'openTimestamp',
            'isDisplayPerTenpoDownloadButton'));
    }

    /**
     * 指定ファイルのダウンロードレスポンス生成。
     *
     * URL:/ASPIT_BASE/food/master/tmf490/download-file で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     * @throws AspitException ダウンロードファイル取得エラー時
     */
    public function downloadFile(): ?Response
    {
        $this->logger->operation('ファイルダウンロード処理');
        $this->logger->debug('Tmf490Controller->downloadFile：ファイルダウンロード処理：' . var_export($this->request->getData(), TRUE));

        $requestData = $this->request->getData();

        try {
            $dao = new Tmf490Dao($this);

            //処理IDをもとにﾌｧｲﾙ名・保存先ファイルパスを取得
            switch ($requestData['sourceType']) {
                case 'download':
                    list($fileName, $filePath) = $dao->selectDownloadFileInfo($requestData['shoriId'], $this->getFCMode());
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
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
        } catch (NotFoundException $e) {
            $this->logger->error('Tmf490Controller->download：ダウンロード処理エラー', new AspitException($e->getMessage()));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }

    }

    //region 画面の仕様に合わせて実装が必要な４メソッド

    /**
     * 企業店舗選択の返却。
     *
     * @return string 企業店舗選択。
     * @see BaseAspitFoodController
     */
    public function getKigyoTenpo(): string
    {
        return KigyoTenpoSelection::KIGYO_SELECTION;
    }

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
