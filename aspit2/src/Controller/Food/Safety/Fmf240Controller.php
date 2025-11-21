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
use Cake\Network\Exception\NotFoundException;


/**
 * 「承認情報承認一覧」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/safety/fmf240/ と対応。
 *
 * @category Controller
 * @version  Rev 23.8.7   V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 * @version  Rev 24.2.13  V2A9-98食の安心情報サービス　リニューアル(承認依頼通知機能の機能強化) by 中間
 * @version  Rev 24.5.20  V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11479) by 阿部
 * @version  Rev 24.9.19  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1332） by 白水
 * @version  Rev 25.7.1  V2A9-1090 食の安心情報サービス通知機能追加（s-1329） by 川﨑
 * @version  Rev 25.11.5  V2A9-1265 食の安心PBメーカーの機能強化（s-1442） by 中間
 * @version  Rev 25.11.20 V2A9-1265 食の安心PBメーカーの機能強化（s-1442） by 高柳
 */
class Fmf240Controller extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '25.11.20';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** 検索結果上限値。 */
    const SEARCH_RESULT_LIMIT = 100000;
    /** ダウンロード履歴表示　直近3日 */
    const DOWNLOAD_HISTORY_LIMIT = 3;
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
        if ($this->isPopupRequest()) {
            //「popup=1」が指定された場合、ポップアップ画面として扱う
            $this->setIsPopup();
        }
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

        //URLパラメータ取得
        $initialStartDate = $this->request->getQuery('start_date');
        $initialShoninUser = $this->request->getQuery('shonin_user');
        $this->set('initialShoninUser', $initialShoninUser);
        $queryParams = $this->request->getQuery();

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(22009, 0);
            $this->set('initialStartDate', $initialStartDate);
            // タイトル・サブタイトルを見出しにより切り替えるため、別途取得する
            $subtitleDao = new MntSubtitleDao($this);
            $title0 = $subtitleDao->selectTitle(22009, 0);
            $mainTitleShonin = $title0['ﾌﾟﾛｸﾞﾗﾑ名'];
            $subTitleShonin = $title0['ｻﾌﾞﾀｲﾄﾙ'];
            $title1 = $subtitleDao->selectTitle(22009, 1);
            $mainTitleHistory = $title1['ﾌﾟﾛｸﾞﾗﾑ名'];
            $subTitleHistory = $title1['ｻﾌﾞﾀｲﾄﾙ'];
            // AUTO_SEARCHは実装が良くないため、今後使わない。以降はAUTO_SEARCH_DEFAULTを使用すること
            $paramAutoSearch = filter_var($this->request->getQuery('auto_search'), FILTER_VALIDATE_BOOLEAN);
            $this->addJsNumberParameter('AUTO_SEARCH', $paramAutoSearch ? 1 : 0);
            //・変数初期化処理
            $requestType = "";
            $minYear = date_create()->modify('-2 year')->format('Y');
            $maxYear = date_create()->format('Y');
            $searchFormData = [
                'pageLimit'               => self::PAGE_LIMIT_DEFAULT,
                'selectRequester'         => '',
                'selectShoninRoute'       => '',
                'historyStatus'           => 1,
                'shoninWait_1'            => 1,
                'shoninWait_2'            => 1,
                'shoninWait_3'            => 1,
                'shoninWait_4'            => 1,
                'shoninWait_5'            => 1,
                'notShonin'               => 0,
                'radioShoninUser'         => is_numeric($initialShoninUser) ? (int)$initialShoninUser : 0,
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
                'makerName'               => '',
                'dateBaseDateFrom'        => date_create(' -1month +1day')->format('Y/m/d'),
                'dateBaseDateTo'          => date_create()->format('Y/m/d'),
                'sequence'                => 2,
                'searchType'              => 0,
            ];
            $dao = new Fmf240Dao($this);

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI_SHONIN', 'fmf240', 'loadMeisaiShonin');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_HISTORY', 'fmf240', 'loadMeisaiHistory');
            $this->addJsUrlParameter('URL_KICK_EXE_DOWNLOAD', 'fmf240', 'kickExeDownload');
            $this->addJsUrlParameter('URL_KICK_EXE_SHONIN_AND_CHECK', 'fmf240', 'kickExeShoninAndCheck');
            $this->addJsUrlParameter('URL_WAIT_DOWNLOAD', 'fmf240', 'waitDownload');
            $this->addJsUrlParameter('URL_WAIT_SHONIN', 'fmf240', 'waitShonin');
            $this->addJsUrlParameter('URL_LOAD_LAYER_DOWNLOAD_HISTORY', 'fmf240', 'loadLayerDownloadHistory');
            $this->addJsUrlParameter('URL_LOAD_LAYER_SHONIN_HISTORY', 'fmf240', 'loadLayerShoninHistory');
            $this->addJsUrlParameter('URL_LOAD_LAYER_POST_MAIL', 'fmf240', 'loadLayerPostMail');
            $this->addJsUrlParameter('URL_INSERT_MAIL', 'fmf240', 'insertMail');
            // 自動検索時に使用
            $this->addJsNumberParameter('AUTO_SEARCH_DEFAULT', filter_var($queryParams['autoSearchDefault'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0);
            $this->addJsStringParameter('NOT_SHONIN', $queryParams['notShonin'] ?? null);
            $this->addJsStringParameter('RADIO_SHONIN_USER', $queryParams['radioShoninUser'] ?? null);
            $this->addJsStringParameter('MAKER_PRIVATE_CODE', $queryParams['makerPrivateCode'] ?? null);
            $this->addJsStringParameter('COMMON_SHONIN_CODE', $queryParams['commonShohinCode'] ?? null);
            //ユーザ区分の受け渡し
            if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
                $this->addJsStringParameter('USER_TYPE', UserType::HONBU);
            } else {
                $this->addJsStringParameter('USER_TYPE', $this->getAspitSession()->workUserType());
            }

            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);
            // 食の安心機能の使用区分チェック
            if (!($dao->selectExistFDBKubun())) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '食の安心機能を使用しない設定となっています。本画面は利用できません。');
            } else {
                // 承認機能の使用区分チェック
                if (!($dao->selectExistShoninKubun())) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', '承認機能を使用しない設定となっています。本画面は利用できません。');
                }
            }

            //承認依頼元（企業／仕入先）の指定
            switch ($this->getAspitSession()->workUserType()) {
                case UserType::HONBU:
                case UserType::TENPO:
                    $requestType = "shiiresaki";
                    break;
                case UserType::SHIIRE:
                    $requestType = "maker";
                    break;
            }

            //承認ルートのセレクトボックス
            $selectShoninRoute = $dao->selectShoninRouteData();
            $selectShoninRouteDefault =
                [
                    'code' => '0',
                    'name' => '全ての承認ルート',
                    'step' => '5'
                ];
            array_unshift($selectShoninRoute, $selectShoninRouteDefault);

            // 承認担当のセレクトボックス
            $selectShoninUser = $dao->selectShoninUserData();

            //・画面固有View変数の初期化
            $this->set(compact('mainTitleShonin', 'subTitleShonin', 'mainTitleHistory', 'subTitleHistory',
                'searchFormData', 'minYear', 'maxYear', 'selectShoninUser', 'selectShoninRoute', 'requestType',
                'initialStartDate'));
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
            'image'            => '',
            'status'           => '',
            'shoninStatus'     => '',
            'shoninRoute'      => '',
            'shohinName'       => '',
            'makerPrivateCode' => '',
            'commonShohinCode' => '',
        ];
        $dao = new Fmf240Dao($this);
        $pagingData = new PagingItem();
        $shoninRouteList = [];
        $otherPageStatus = 0;

        try {
            // ページ処理
            $pagingData = new PagingItem();
            if ($requestData['createDateTime'] === '') {
                $requestData['createDateTime'] = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //ワークデータの登録
                $dao->insertWorkTableList_forShonin($requestData['createDateTime'], $requestData);
                //初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                // ページ遷移に伴い、チェック等の情報をワークに保存
                $this->logger->debug('Fmf240Controller->loadMeisaiShonin：[WM_FDB商品情報承認一覧]ワークデータ更新');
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
                foreach ($pagingData->data as $item) {
                    if ($item['承認ルートCD']) {
                        // 承認ルートCDが確定している場合取得しない
                        $shoninRouteList[$item['承認依頼ID']] = [];
                    } else {
                        // 承認ルートセレクトを取得
                        $shoninRouteList[$item['承認依頼ID']] = $dao->selectShoninRouteData_forShonin($item['承認ユーザID']);
                    }
                }
                $resultCode = CODE_SUCCESSFUL;
            }

            //他ページのチェック、選択承認ルートの設定行数を取得
            if ($dao->selectExistShoninOtherPage($requestData['createDateTime'], $pagingData)) {
                $otherPageStatus = 1;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf240Controller->loadMeisaiShonin：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData', 'shoninRouteList', 'otherPageStatus'));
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
                $requestData['createDateTime'] = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //ワークデータの登録
                $dao->insertWorkTableList_forHistory($requestData['createDateTime'], $requestData);
                //初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                // ページ遷移に伴い、チェック等の情報をワークに保存
                $this->logger->debug('Fmf240Controller->loadMeisaiHistory：[WM_FDB商品情報承認一覧]ワークデータ更新');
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
     * 承認待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf240/waitShonin で呼ばれる。
     */
    public function waitShonin()
    {
        $this->logger->operation('承認待ち合わせ処理');
        $this->logger->debug('Fmf240Controller->waitShonin：承認待ち合わせ処理' . var_export($this->request->getData(), TRUE));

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
                    $dao = new Fmf240Dao($this);
                    $status = $dao->selectShoninStatus($shoriId);
                    break;
                default:
                    $status = LStatusCode::NG;
                    break;
            }

        } catch (AspitException $e) {
            $this->logger->error('Fmf240Controller->waitShonin：承認待ち合わせ処理要求失敗', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }
        //返却形式をJSON指定
        $this->response->withType('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * ダウンロード開始処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf240/kickExeDownload で呼ばれる。
     */
    public function kickExeDownload()
    {
        $this->logger->operation('kickExeDownload読み込み処理');
        $this->logger->debug('Fmf240Controller->kickExeDownload：検索結果ダウンロード処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Fmf240Dao($this);
        $shoriId = '';
        $batchId = '';

        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime'   => '',
            'pageLimit'        => self::PAGE_LIMIT_DEFAULT,
            'image'            => '',
            'status'           => '',
            'shoninStatus'     => '',
            'shoninRoute'      => '',
            'comName'          => '',
            'shohinName'       => '',
            'makerPrivateCode' => '',
            'commonShohinCode' => '',
        ];

        try {
            list($batchSqlId, $shoriId) = $this->transaction(function () use ($dao, $requestData) {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

                //ワークデータの登録
                $batchSqlId = $dao->insertBatchSql_ForInsertWorkTable($createDateTime, $requestData);
                //ダウンロードログに保存
                $shoriId = $dao->insertDownloadLogTables($createDateTime, '', $requestData, $this->getProgramId());

                return [$batchSqlId, $shoriId];
            }, $dao->getConnectionNo());

            //バッチ起動
            //商品情報承認ダウンロードバッチを起動： FMP250/FMP250.exe 処理ID バッチSQLID
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'FMP250' . DS . 'FMP250.exe ' . $shoriId . ' ' . $batchSqlId;
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
                $resultMessage = $result['resultMessage'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '';
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                //バッチエラー時、ログから削除
                $dao->deleteDownloadLogTables($shoriId);
            }

        } catch (AspitException $e) {
            $this->logger->error('Fmf240Controller->kickExeDownload：ダウンロード処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
        }

        //返却形式をJSON指定
        $this->response->withType('application/json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId'));

    }

    /**
     * ダウンロード待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf240/waitDownload で呼ばれる。
     */
    public function waitDownload()
    {
        $this->logger->operation('ダウンロード待ち合わせ処理');
        $this->logger->debug('Fmf240Controller->waitDownload：ダウンロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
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
     * URL:/ASPIT_BASE/food/safety/fmf240/loadLayerDownloadHistory で呼ばれる。
     */
    public function loadLayerDownloadHistory()
    {
        $this->logger->operation('ダウンロード履歴レイヤーHTML読み込み処理');
        $this->logger->debug('Fmf240Controller->loadLayerDownloadHistory：ダウンロード履歴レイヤーHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        $openTimestamp = date_create_immutable()->getTimestamp();
        $existsProcessing = false;
        $downloadCriteriaList = [];
        $downloadLogList = [];

        try {
            //・変数初期化処理
            $dao = new Fmf240Dao($this);

            //[L_ダウンロードログF]のレコード取得
            $this->logger->debug('Fmf240Controller->loadLayerDownloadHistory：[L_ダウンロードログF]のレコード取得');
            $downloadLogList = $dao->selectDownloadLog($this->getFCMode(), self::DOWNLOAD_HISTORY_LIMIT);
            if ($downloadLogList) {
                //[L_ダウンロード検索条件F]のレコード取得
                $this->logger->debug('Fmf240Controller->loadLayerDownloadHistory：[L_ダウンロード検索条件F]のレコード取得');
                $downloadCriteriaList = $dao->selectDownloadCriteria($this->getFCMode(), self::DOWNLOAD_HISTORY_LIMIT);

                //現在日時-1時間のタイムスタンプ
                $borderTimestamp = date_create_immutable('now -1 hour')->getTimestamp();

                foreach ($downloadLogList as $downloadLog) {
                    if ($downloadLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($downloadLog['作成日時'])) {
                        $existsProcessing = true;
                        break;
                    }
                }

                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '';
            } else {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
                $resultMessage = 'ダウンロード履歴はありません。';
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf240Controller->loadLayerDownloadHistory：レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'downloadLogList', 'downloadCriteriaList', 'existsProcessing', 'openTimestamp'));
    }

    /**
     * 承認実行履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf240/loadLayerShoninHistory で呼ばれる。
     */
    public function loadLayerShoninHistory()
    {
        $this->logger->operation('承認実行履歴レイヤーHTML読み込み処理');
        $this->logger->debug('Fmf240Controller->loadLayerShoninHistory：承認実行履歴レイヤーHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        $openTimestamp = date_create_immutable()->getTimestamp();
        $existsProcessing = false;
        $shoninLogList = [];
        $shoninCriteriaList = [];

        try {
            //・変数初期化処理
            $dao = new Fmf240Dao($this);

            //[L_商品情報承認実行ログ]のレコード取得
            $this->logger->debug('Fmf240Controller->loadLayerShoninHistory：[L_商品情報承認実行ログ]のレコード取得');
            $shoninLogList = $dao->selectShoninLog(self::DOWNLOAD_HISTORY_LIMIT);
            if ($shoninLogList) {
                //エラーファイル存在チェック
                foreach ($shoninLogList as &$shoninLogRef) {
                    if ($shoninLogRef['保存先ﾌｧｲﾙﾊﾟｽ'] && file_exists($shoninLogRef['保存先ﾌｧｲﾙﾊﾟｽ'])) {
                        $shoninLogRef['エラーファイル有無'] = true;
                    } else {
                        $shoninLogRef['エラーファイル有無'] = false;
                    }
                }
                //[L_商品情報承認実行ログ_検索条件]のレコード取得
                $this->logger->debug('Fmf240Controller->loadLayerShoninHistory：[L_商品情報承認実行ログ_検索条件]のレコード取得');
                $shoninCriteriaList = $dao->selectShoninCriteria(self::DOWNLOAD_HISTORY_LIMIT);

                //現在日時-1時間のタイムスタンプ
                $borderTimestamp = date_create_immutable('now -1 hour')->getTimestamp();

                foreach ($shoninLogList as $shoninLog) {
                    if ($shoninLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($shoninLog['実行日時'])) {
                        $existsProcessing = true;
                        break;
                    }
                }

                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '';
            } else {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
                $resultMessage = '承認実行履歴はありません。';
            }

        } catch (AspitException $e) {
            $this->logger->error('Fmf240Controller->loadLayerShoninHistory：承認実行履歴レイヤーHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'shoninLogList', 'shoninCriteriaList', 'existsProcessing', 'openTimestamp'));
    }

    /**
     * 承認実行履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf240/loadLayerPostMail で呼ばれる。
     */
    public function loadLayerPostMail()
    {
        $this->logger->operation('承認実行履歴レイヤーHTML読み込み処理');
        $this->logger->debug('Fmf240Controller->loadLayerPostMail：承認依頼メール送信レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestMailList = [];
        $requestData = $this->request->getData();
        $resultMessage = $requestData["resultMessage"];

        try {

            $dao = new Fmf240Dao($this);

            //[L_ダウンロードログF]のレコード取得
            $this->logger->debug('Fmf240Controller->loadLayerPostMail：[M_FDB商品情報_承認依頼]のレコード取得');

            $requestMailList = $dao->selectRequestMailList();

            if ($requestMailList) {
                $resultCode = CODE_SUCCESSFUL;
            } else {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
                $resultMessage = '承認依頼メール送信対象はありません。';
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Fmf240Controller->loadLayerPostMail：承認依頼メール送信レイヤ 表示エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'requestData', 'requestMailList'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf240/insertMail で呼ばれる。
     */
    public function insertMail()
    {
        $this->logger->operation('承認依頼メール送信処理');
        $this->logger->debug('Fmf240Controller->insertMail：承認依頼メール送信処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf240Dao($this);

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->insertMail($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Fmf240Controller->insertMail：更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $this->logger->debug('Fmf240Controller->insertMail：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf240Controller->insertMail：更新処理エラー', $e);
            $resultCode = $e->getCode();
        }

        //・結果返却
        $this->set(compact('resultCode'));
    }


    /**
     * 承認・チェック要求処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf240/kickExeShoninAndCheck で呼ばれる。
     */
    public function kickExeShoninAndCheck()
    {
        $this->logger->operation('承認・チェック要求処理');
        $this->logger->debug('Fmf240Controller->kickExeShoninAndCheck：承認・チェック要求処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $batchId = "";
        $shoriId = "";
        $dao = new Fmf240Dao($this);

        //画面から検索値を取得
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime'   => '',
            'pageLimit'        => self::PAGE_LIMIT_DEFAULT,
            'image'            => '',
            'status'           => '',
            'shoninStatus'     => '',
            'shoninRoute'      => '',
            'comName'          => '',
            'shohinName'       => '',
            'makerPrivateCode' => '',
            'commonShohinCode' => '',
        ];

        try {
            // チェックの状態の入力反映
            $this->logger->debug('Fmf240Controller->loadMeisai：[WM_FDB商品情報承認一覧]ワークデータ更新');
            $dao->updateWorkTable_forShonin($requestData);

            $shoriId = $this->transaction(function () use ($dao, $requestData) {
                //商品情報承認実行ログに保存
                return $dao->insertShoninLogTables($requestData);
            });

            //バッチ起動
            //商品情報承認バッチを起動： FMP240/FMP240.exe [L_商品情報承認実行ログ].[処理ID]
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'FMP240' . DS . 'FMP240.exe ' . $shoriId;
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
                $resultMessage = $result['resultMessage'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '';
            }

        } catch (AspitException $e) {
            switch ($e->getCode()) {
                case CODE_DELETED:
                    //処理対象がすでに削除されているエラー
                    $resultCode = $e->getCode();
                    $resultMessage = "ユーザによりデータが削除されています。\n検索をやり直してください。";
                    break;
                default:
                    //その他エラー
                    $resultCode = CODE_DB_ERROR;
                    $resultMessage = $e->getMessage();
                    break;
            }
            $this->logger->error('Fmf240Controller->update：更新失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->withType('application/json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId'));
    }

    /**
     * 指定ファイルのダウンロードレスポンス生成
     *
     * URL:/ASPIT_BASE/food/master/fmf240/download-file で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     */
    public function downloadFile(): ?Response
    {
        $this->logger->operation('ファイルダウンロード処理');
        $this->logger->debug('Fmf240Controller->downloadFile：ファイルダウンロード処理：' . var_export($this->request->getData(), TRUE));

        $requestData = $this->request->getData();

        try {
            $dao = new Fmf240Dao($this);

            //処理IDをもとにﾌｧｲﾙ名・保存先ファイルパスを取得
            switch ($requestData['sourceType']) {
                case 'download':
                    list($fileName, $filePath) = $dao->selectDownloadFileInfo($requestData['shoriId'], $this->getFCMode(), $this->getProgramId());
                    break;
                case 'shoninError':
                    list($fileName, $filePath) = $dao->selectShoninErrorFileInfo($requestData['shoriId']);
                    break;
                default:
                    throw new AspitUnexpectedException();
            }

            $file = new File($filePath);
            if (!$file->exists()) {
                $this->logger->error('Fmf240Controller->downloadFile：ダウンロード失敗：ファイルが見つからないかアクセスできません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }
            if (!$file->readable()) {
                $this->logger->error('Fmf240Controller->downloadFile：ダウンロード失敗：ファイルの読み込みができません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
        } catch (AspitException|NotFoundException $e) {
            $this->logger->error('Fmf240Controller->downloadFile：ダウンロード失敗：' . $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event): ?Response
    {
        return parent::beforeRender($event);
    }

    //region 画面の仕様に合わせて実装が必要な３～４メソッド

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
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
