<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety;

//インポート
use App\Common\Dao\Food\MntSubtitleDao;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitSafetyController;
use App\Controller\Food\Safety\Dao\Fmf240Dao;
use Cake\Event\Event;
use Cake\Filesystem\File;
use Cake\Http\Response;
use Exception;


/**
 * 「承認情報承認一覧」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/safety/fmf240/ と対応。
 *
 * @category Controller
 * @version  Rev 23.8.7   V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
class Fmf240Controller extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '23.8.7';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** 検索結果上限値。 */
    const SEARCH_RESULT_LIMIT = 100000;
    /** ダウンロード履歴表示日数　直近3日 */
    const DOWNLOAD_HISTORY_KEEP_DAYS = 3;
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
        $this->AspitAuth->disableSmartphone();
    }

    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/safety/fmf240/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Fmf240Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(22009, 0);
            // タイトル・サブタイトルを見出しにより切り替えるため、別途取得する
            $subtitleDao = new MntSubtitleDao($this);
            $title0 = $subtitleDao->selectTitle(22009, 0);
            $mainTitleList = $title0['ﾌﾟﾛｸﾞﾗﾑ名'];
            $subTitleList = $title0['ｻﾌﾞﾀｲﾄﾙ'];
            $title1 = $subtitleDao->selectTitle(22009, 1);
            $mainTitleHistory = $title1['ﾌﾟﾛｸﾞﾗﾑ名'];
            $subTitleHistory = $title1['ｻﾌﾞﾀｲﾄﾙ'];

            //・変数初期化処理
            $minYear = date_create('now')->modify('-2 year')->format('Y');
            $maxYear = date_create('now')->format('Y');
            $searchFormData = [
                'pageLimit'               => self::PAGE_LIMIT_DEFAULT,
                'shoninRoute'             => 3,
                'historyStatus'           => 1,
                'shoninWait_1'            => 1,
                'shoninWait_2'            => 1,
                'shoninWait_3'            => 1,
                'shoninWait_4'            => 1,
                'notShonin'               => 1,
                'radioShoninUser'         => 1,
                'radioShoninUser_history' => 1,
                'selectShoninUser'        => 0,
                'makerPrivateCodeFrom'    => '',
                'makerPrivateCodeTo'      => '',
                'makerPrivateCodeList'    => '',
                'makerPrivateCodeMethod'  => 1,
                'commonShohinCodeFrom'    => '',
                'commonShohinCodeTo'      => '',
                'commonShohinCodeList'    => '',
                'commonShohinCodeMethod'  => 1,
                'textShohinName'          => '',
                'radioShohinName'         => 1,
                'textStandard'            => '',
                'radioStandard'           => 1,
                'makerNameList'           => '',
                'dateBaseDateFrom'        => date_create(' -1month +1day')->format('Y/m/d'),
                'dateBaseDateTo'          => date_create('now')->format('Y/m/d'),
                'sequence'                => 2,
                'searchType'              => 0,
            ];

            $dao = new Fmf240Dao($this);
            $pageLimit = self::PAGE_LIMIT_DEFAULT;

            /*
            //・必須マスタ存在チェック
            //-->企業リストの存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            if (!$dao->selectExistKigyoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            }
            //-->仕入先リストの存在チェック
            if (!$dao->selectExistShiiresakiList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業仕入先'));
                return;
            }
            */

            //メーカー/仕入先セレクトボックスの設定
            $selectCom = [];
            switch ($this->getAspitSession()->workUserType()) {
                case UserType::HONBU:
                    $selectCom = [
                        'type'  => 'shiiresaki',
                        'label' => '仕入先名',
                    ];
                    break;
                case UserType::SHIIRE:
                    $selectCom = [
                        'type'  => 'maker',
                        'label' => 'メーカー名',
                    ];
                    break;
                default:
                    //その他
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI_SHONIN', 'fmf240', 'loadMeisaiShonin');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_HISTORY', 'fmf240', 'loadMeisaiHistory');
            $this->addJsUrlParameter('URL_KICK_EXE_DOWNLOAD', 'fmf240', 'kickExeDownload');
            $this->addJsUrlParameter('URL_WAIT_DOWNLOAD', 'fmf240', 'waitDownload');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER_DL', 'fmf240', 'loadHistoryLayerDl');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER_SHONIN', 'fmf240', 'loadHistoryLayerShonin');

            //ユーザ区分の受け渡し
            $this->addJsStringParameter('USER_TYPE', $this->getAspitSession()->workUserType());

            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);

            //承認ルートのセレクトボックス
            $rows = $dao->selectShoninRouteData();
            $selectShoninRoute[] =
                [
                    'code' => '0',
                    'name' => '全ての承認ルート',
                    'step' => '4'
                ];

            foreach ($rows as $value) {
                $selectShoninRoute[] =
                    [
                        'code' => $value['code'],
                        'name' => $value['name'],
                        'step' => $value['step'], //承認段階の最大値
                    ];

            }

            $selectShoninUser = [];
            // 承認ルート使用の場合、承認に関する承認担当（検索条件のプルダウンに使用）を取得
            $rows = $dao->selectShoninUserData();
            foreach ($rows as $value) {
                $selectShoninUser[$value['id']] = $value['name'];
            }

            /* MEMO:一時的にコメントアウト
            // 承認機能の使用区分チェック
            if (!($dao->selectShoninKubun() === '1')) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '承認機能を使用しない設定となっています。本画面は利用できません。');
            }

            // 食の安心機能の使用区分チェック
            if (!($dao->selectFDBKubun() === '1')) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '食の安心機能を使用しない設定となっています。本画面は利用できません。');
            }
            */

            //・画面固有View変数の初期化
            $this->set(compact('mainTitleList', 'subTitleList', 'mainTitleHistory', 'subTitleHistory',
                'searchFormData', 'minYear', 'maxYear', 'selectShoninUser', 'selectShoninRoute', 'selectCom'));
        } catch (AspitException $e) {
            $this->logger->error('Fmf240Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 商品情報承認一覧 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf240/loadMeisaiShonin で呼ばれる。
     */
    public function loadMeisaiShonin()
    {
        $this->logger->operation('商品情報承認一覧 明細画面HTML読み込み処理');
        $this->logger->debug('Fmf240Controller->loadMeisaiShonin：商品情報承認一覧 明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime'   => '',
            'pageLimit'        => self::PAGE_LIMIT_DEFAULT,
            'shonin'           => '',
            'image'            => '',
            'status'           => '',
            'shoninStatus'     => '',
            'shoninRoute'      => '',
            'comName'          => '',
            'shohinName'       => '',
            'makerPrivateCode' => '',
            'commonShohinCode' => '',
        ];
        $dao = new Fmf240Dao($this);
        $pagingData = new PagingItem();

        try {
            // ページ処理
            $pagingData = new PagingItem();
            if ($requestData['createDateTime'] === '') {
                $requestData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                //ワークデータの登録
                $dao->insertWorkTableList_forShonin($requestData['createDateTime'], $requestData);
                //初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                // ページ遷移に伴い、チェック等の情報をワークに保存
                $this->logger->debug('Tmf240Controller->loadMeisaiShonin：[WM_FDB商品情報承認一覧]ワークデータ更新');
                $dao->updateWorkTable_forShonin($requestData);
                //指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            // 表示データをワークより取得
            $pagingData = $dao->selectSearchMeisai_forShonin($requestData['createDateTime'], $pagingData);

            if ($pagingData->total === 0) {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
            } else if ($pagingData->total > self::SEARCH_RESULT_LIMIT) {
                // 件数オーバー
                $resultCode = CODE_SEARCHED_RECORD_LIMIT_OVER;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf240Controller->loadMeisaiShonin：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 商品情報承認履歴 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf240/loadMeisaiHistory で呼ばれる。
     */
    public function loadMeisaiHistory()
    {

        $this->logger->operation('商品情報承認一覧 明細画面HTML読み込み処理');
        $this->logger->debug('Fmf240Controller->loadMeisaiHistory：商品情報承認履歴 明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime'   => '',
            'pageLimit'        => self::PAGE_LIMIT_DEFAULT,
            'shonin'           => '',
            'image'            => '',
            'status'           => '',
            'shoninStatus'     => '',
            'shoninRoute'      => '',
            'comName'          => '',
            'shohinName'       => '',
            'makerPrivateCode' => '',
            'commonShohinCode' => '',
        ];
        $dao = new Fmf240Dao($this);
        $pagingData = new PagingItem();

        try {
            // ページ処理
            $pagingData = new PagingItem();
            if ($requestData['createDateTime'] === '') {
                $requestData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                //ワークデータの登録
                $dao->insertWorkTableList_forHistory($requestData['createDateTime'], $requestData);
                //初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                // ページ遷移に伴い、チェック等の情報をワークに保存
                $this->logger->debug('Tmf420Controller->loadMeisaiHistory：[WM_FDB商品情報承認一覧]ワークデータ更新');
                $dao->updateWorkTable_forHistory($requestData);
                //指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            // 表示データをワークより取得
            $pagingData = $dao->selectSearchMeisai_forHistory($requestData['createDateTime'], $pagingData);

            if ($pagingData->total === 0) {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
            } else if ($pagingData->total > self::SEARCH_RESULT_LIMIT) {
                // 件数オーバー
                $resultCode = CODE_SEARCHED_RECORD_LIMIT_OVER;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf240Controller->loadMeisaiHistory：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * ダウンロード開始処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf240/kickExeDownload で呼ばれる。
     */
    public function kickExeDownload()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('ダウンロード開始処理');
        $this->logger->debug('Fmf240Controller->kickExeDownload：ダウンロード開始処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'protoName' => '',
        ];
        $dao = new Fmf240Dao($this);
        $shoriId = '';
        $batchId = '';

        //TODO: 業務要件に応じて実装してください。
        try {
            //・設定リストの取得
            $settingList = $dao->selectSettingList();

            //・トランザクション処理
            $shoriId = $this->transaction(function () use ($dao, $requestData, $settingList) {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

                //・ワークデータを登録
                $this->logger->debug('Spl020Controller->kickExeDownload：[WZ_PHPプロトタイプ用]ワークデータ登録');
                $dao->insertWorkTableList_forShonin($createDateTime, $requestData);
                //・ダウンロードログテーブルに保存
                return $dao->insertDownloadLogTables($createDateTime, $requestData, $settingList, $this->getProgramId());
            }, $dao->getConnectionNo());

            //・ダウンロード用サンプルバッチを起動： SPL070/SPL070.exe 処理ID
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'SPL070' . DS . 'SPL070.exe ' . $shoriId;
            $this->logger->debug('Fmf240Controller->kickExeDownload：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                //・バッチエラー時、ログから削除
                $dao->deleteDownloadLogTables($shoriId);
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf240Controller->kickExeDownload：ダウンロード開始処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'requestData'));
    }

    /**
     * ダウンロード待ち合わせ処理。
     *
     * TODO: ダウンロード待ち合わせでは、'batchId' と 'shoriId' が必須です。
     *
     * URL:/ASPIT_BASE/food/safety/fmf240/waitDownload で呼ばれる。
     */
    public function waitDownload()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('ダウンロード待ち合わせ処理');
        $this->logger->debug('Fmf240Controller->waitDownload：ダウンロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'batchId' => '',
            'shoriId' => '',
        ];
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];
        $dao = new Fmf240Dao($this);

        //・バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];

        try {
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //・処理IDをもとに処理ステータスを取得
                    $status = $dao->selectDownloadStatus($shoriId);
                    break;
                default:
                    //・バッチ起動時に異常終了
                    $status = LStatusCode::NG;
                    //・ダウンロードログテーブルの[処理ｽﾃｰﾀｽ]を999(異常終了)に更新
                    $dao->updateDownloadLogStatus_ProcessingToFailed($shoriId);
                    break;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf240Controller->waitDownload：ダウンロード待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * ダウンロード履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf240/loadHistoryLayerDl で呼ばれる。
     */
    public function loadHistoryLayerDl()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('ダウンロード履歴レイヤHTML読み込み処理');
        $this->logger->debug('Fmf240Controller->loadHistoryLayerDl：ダウンロード履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Fmf240Dao($this);
        $downloadLogList = [];
        $downloadCriteriaList = [];
        $uploadLogList = [];
        $previewLogList = [];
        $previewCriteriaList = [];
        $downloadKeepDays = Fmf240Controller::DOWNLOAD_HISTORY_KEEP_DAYS;
        $openTimestamp = date_create_immutable()->getTimestamp();
        $existsProcessing = false;

        try {
            //・ダウンロードログテーブルのレコード取得
            $this->logger->debug('Fmf240Controller->loadHistoryLayerDl：ダウンロードログテーブルのレコード取得');
            $downloadLogList = $dao->selectDownloadLog($this->getFCMode(), $downloadKeepDays);
            if ($downloadLogList) {
                $this->logger->debug('Fmf240Controller->loadHistoryLayerDl：ダウンロード検索条件テーブルのレコード取得');
                $downloadCriteriaList = $dao->selectDownloadCriteria($this->getFCMode(), $downloadKeepDays);
            }

            //・アップロードログテーブルのレコード取得
            $this->logger->debug('Fmf240Controller->loadHistoryLayerDl：アップロードログテーブルのレコード取得');
            //$uploadLogList = $dao->selectUploadHistory($limitCount);

            //・プレビューログテーブルのレコード取得
            $this->logger->debug('Fmf240Controller->loadHistoryLayerDl：プレビューログテーブルのレコード取得');
            //$previewLogList = $dao->selectPreviewLog($this->getFCMode(), $previewKeepDays);
            if ($previewLogList) {
                $this->logger->debug('Fmf240Controller->loadHistoryLayerDl：プレビュー検索条件テーブルのレコード取得');
                //$previewCriteriaList = $dao->selectPreviewCriteria($this->getFCMode());
            }

            //・現在日時から１時間以内に開始された処理中レコードの有無を判定する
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
            if (!$existsProcessing) {
                foreach ($previewLogList as $previewLog) {
                    if ($previewLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($previewLog['作成日時'])) {
                        $existsProcessing = true;
                        break;
                    }
                }
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf240Controller->loadHistoryLayerDl：ダウンロード履歴レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'resultMessage', 'downloadLogList', 'downloadCriteriaList', 'uploadLogList', 'previewLogList', 'previewCriteriaList', 'existsProcessing', 'openTimestamp', 'downloadKeepDays'));
    }

    /**
     * 指定ファイルのダウンロード。
     *
     * URL:/ASPIT_BASE/food/safety/fmf240/downloadCsv で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     */
    public function downloadCsv(): ?Response
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('指定ファイルのダウンロード');
        $this->logger->debug('Fmf240Controller->downloadCsv：指定ファイルのダウンロード' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $requestData += [
            'sourceType' => '',
            'shoriId'    => '',
        ];
        $sourceType = $requestData['sourceType'];
        $shoriId = $requestData['shoriId'];
        $dao = new Fmf240Dao($this);

        try {
            //・処理IDをもとにファイル名・保存先ファイルパスを取得
            switch ($sourceType) {
                case 'download':
                    list($fileName, $filePath) = $dao->selectDownloadFileInfo($shoriId, $this->getFCMode(), $this->getProgramId());
                    break;
                case 'upload':
                    list($fileName, $filePath) = $dao->selectUploadFileInfo($shoriId);
                    break;
                case 'uploadError':
                    list($fileName, $filePath) = $dao->selectUploadErrorFileInfo($shoriId);
                    break;
                default:
                    throw new AspitUnexpectedException();
            }

            $file = new File($filePath);
            if (!$file->exists()) {
                $this->logger->error('Fmf240Controller->downloadCsv：ダウンロード失敗：ファイルが見つからないかアクセスできません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }

            //・ダウンロード処理（※ファイル名はRFC 3986 に基づき URL エンコード）
            //TODO: 詳しくは、https://book.cakephp.org/3.0/ja/controllers/request-response.html#cake-response-file を参照
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
        } catch (AspitException $e) {
            $this->logger->error('Fmf240Controller->downloadCsv：ダウンロード失敗：', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        } catch (Exception $e) {
            $this->logger->error('Fmf240Controller->downloadCsv：ダウンロード失敗：' . $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }

    /**
     * 承認実行履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf240/loadHistoryLayerShonin で呼ばれる。
     */
    public function loadHistoryLayerShonin()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('承認実行履歴レイヤHTML読み込み処理');
        $this->logger->debug('Fmf240Controller->loadHistoryLayerShonin：承認実行履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Fmf240Dao($this);
        $downloadLogList = [];
        $downloadCriteriaList = [];
        $uploadLogList = [];
        $previewLogList = [];
        $previewCriteriaList = [];
        $downloadKeepDays = Fmf240Controller::DOWNLOAD_HISTORY_KEEP_DAYS;
        $openTimestamp = date_create_immutable()->getTimestamp();
        $existsProcessing = false;

        try {
            //・ダウンロードログテーブルのレコード取得
            $this->logger->debug('Fmf240Controller->loadHistoryLayerShonin：ダウンロードログテーブルのレコード取得');
            $downloadLogList = $dao->selectDownloadLog($this->getFCMode(), $downloadKeepDays);
            if ($downloadLogList) {
                $this->logger->debug('Fmf240Controller->loadHistoryLayerShonin：ダウンロード検索条件テーブルのレコード取得');
                $downloadCriteriaList = $dao->selectDownloadCriteria($this->getFCMode(), $downloadKeepDays);
            }

            //・アップロードログテーブルのレコード取得
            $this->logger->debug('Fmf240Controller->loadHistoryLayerShonin：アップロードログテーブルのレコード取得');
            //$uploadLogList = $dao->selectUploadHistory($limitCount);

            //・プレビューログテーブルのレコード取得
            $this->logger->debug('Fmf240Controller->loadHistoryLayerShonin：プレビューログテーブルのレコード取得');
            //$previewLogList = $dao->selectPreviewLog($this->getFCMode(), $previewKeepDays);
            if ($previewLogList) {
                $this->logger->debug('Fmf240Controller->loadHistoryLayerShonin：プレビュー検索条件テーブルのレコード取得');
                //$previewCriteriaList = $dao->selectPreviewCriteria($this->getFCMode(), $previewKeepDays);
            }

            //・現在日時から１時間以内に開始された処理中レコードの有無を判定する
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
            if (!$existsProcessing) {
                foreach ($previewLogList as $previewLog) {
                    if ($previewLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($previewLog['作成日時'])) {
                        $existsProcessing = true;
                        break;
                    }
                }
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf240Controller->loadHistoryLayerShonin：承認実行履歴レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'resultMessage', 'downloadLogList', 'downloadCriteriaList', 'uploadLogList', 'previewLogList', 'previewCriteriaList', 'existsProcessing', 'openTimestamp', 'downloadKeepDays'));
    }


    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event): ?Response
    {
        //・テーマを指定 TODO: 不要な場合は削除してください
        //if ($this->isSmartphone()) {
        //    $this->viewTheme = 'Smartphone';
        //}
        //if ($this->isTablet()) {
        //    $this->viewTheme = 'Tablet';
        //}
        //・BaseAspitFoodController.phpの処理を呼ぶ
        return parent::beforeRender($event);
    }

    //region 画面の仕様に合わせて実装が必要な３～４メソッド

//TODO: 仕入先ログオンの場合に必要。そうでない場合は削除してください。
//    /**
//     * 企業店舗選択の返却。
//     *
//     * ※M_店舗仕入先選択とM_仕入先営業所設定を参照。
//     *
//     * @return string 企業店舗選択。
//     * @see BaseAspitFoodController
//     */
//    public function getKigyoTenpo(): string
//    {
//        return KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO;
//    }

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        //TODO: 詳細設計書に合わせて実装してください（詳細設計に記載がない場合、設計担当者に質問してください）
        if ($this->fcMode === NULL) {
            //TODO: 引数依存の場合
            $this->fcMode = $this->getFCModeByRequest();
        }
        return $this->fcMode;
        //TODO: FCModeの指定がない場合（仕入先用画面の場合など）は以下のような固定記述で良い
        //TODO: return FcMode::NORMAL;
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     * @see BaseAspitFoodController
     */
    public function getTenpoKubun(): string
    {
        //TODO: 詳細設計書に合わせて実装してください（詳細設計に記載がない場合、設計担当者に質問してください）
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
            $this->baseDate = date_create_immutable()->format(DateTimeUtility::DATE);
            //TODO: 詳細設計書に合わせて実装してください（詳細設計に記載がない場合、設計担当者に質問してください）
            //TODO: 企業ユーザログオンの場合、決算日を元に閉店基点日を求める以下のような実装も定番
            //$dao = new MKigyoDao($this);
            //try {
            //    $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
            //} catch (AspitException $e) {
            //    $this->baseDate = '';
            //}
        }
        return $this->baseDate;
    }

    //endregion
}
