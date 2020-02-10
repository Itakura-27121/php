<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\Tbr250Dao;
use Cake\Event\Event;
use Cake\Filesystem\File;
use Cake\Http\Response;
use Exception;


/**
 * 「警告者一覧」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kintai/tbr250/ と対応。
 *
 * @category Controller
 * @version  Rev 19.12.4  No.19_017 警告機能追加(s-939、s-1006) 新規作成 by 廣瀬
 */
class Tbr250Controller extends BaseAspitKintaiController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '19.12.4';
    /** ダウンロード履歴表示日数　直近3日 */
    const DOWNLOAD_HISTORY_KEEP_DAYS = 3;

    //検索条件：検索条件
    /** @var string 検索条件：対象日付指定 */
    const SEARCH_CRITERIA_DATE = '1';
    /** @var string 検索条件：対象月度指定 */
    const SEARCH_CRITERIA_GETSUDO = '2';
    /** @var string 検索条件：範囲指定 */
    const SEARCH_CRITERIA_FROM_TO = '3';

    //検索条件：表示区分
    /** @var string 表示条件：シフト */
    const DISPLAY_KUBUN_SHIFT = '1';
    /** @var string 表示条件：勤怠 */
    const DISPLAY_KUBUN_KINTAI = '2';
    /** @var string 表示条件：エラー */
    const DISPLAY_KUBUN_ERROR = '3';

    //検索条件：従業員区分
    /** @var string 従業員区分：社員 */
    const EMPLOYEE_KUBUN_SHAIN = '1';
    /** @var string 従業員区分：PA */
    const EMPLOYEE_KUBUN_PA = '2';
    /** @var string 従業員区分：全員 */
    const EMPLOYEE_KUBUN_ALL = '3';

    //検索条件：表示順
    /** @var string 表示順：従業員順 */
    const DISPLAY_ORDER_EMPLOYEE = '1';
    /** @var string 表示順：対象期間順 */
    const DISPLAY_ORDER_TARGET_RANGE = '2';

    //検索条件：超過時間表示
    /** @var string 超過時間表示：６０進法表示 */
    const OVERTIME_WRITE_METHOD_60 = '1';
    /** @var string 超過時間表示：１０進法表示 */
    const OVERTIME_WRITE_METHOD_10 = '2';

    //実行区分
    /** @ver string 検索 */
    const EXECUTE_KUBUN_SEARCH = '1';
    /** @ver string プレビュー */
    const EXECUTE_KUBUN_PREVIEW = '2';
    /** @ver string 全データ出力 */
    const EXECUTE_KUBUN_ALL = '3';
    /** @ver string 選択データ出力 */
    const EXECUTE_KUBUN_SELECTED = '4';

    //バッチ処理ステータス
    /** @var int 正常終了 */
    const CODE_TBR250_BATCH_SUCCESS = 100;
    /** @var int 抽出データ無し */
    const CODE_TBR250_BATCH_NO_RECORD = 998;

    /** @ver int 選択店舗内に勤怠締め設定が異なるデータを含むエラー */
    const CODE_TBR250_ERROR_DIFFERENT_SETTINGS = 11;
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
        //スマートフォンは不可
        $this->AspitAuth->disableSmartphone();
        if ($this->isPopupRequest()) {
            //「popup=1」が指定された場合、ポップアップ画面として扱う。
            $this->setIsPopup();
        }
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tbr250Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(2016, 0);

            //・必須マスタ存在チェック
            $dao = new Tbr250Dao($this);
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            if ($this->getFCMode() === FcMode::FC_SEE || $this->getFCMode() === FcMode::FC_SER) {
                //企業リストの存在チェック
                if (!$dao->selectExistKigyoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                    return;
                }
            }
            //店舗リストの存在チェック
            if (!$this->isTenpo()) {
                if (!$dao->selectExistTenpoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                    return;
                }
            }
            //警告チェック設定の存在チェック
            if (!$dao->selectExistWarningCheckSetting($this->getFCMode(), $this->baseDate)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '警告設定マスタより警告設定の登録を行ってください。');
                return;
            }

            //表示する警告内容リスト取得
            $outputWarningList = $dao->selectOutputWarningList_forIndex($this->getFCMode());

            //・変数初期化処理
            $today = date_create_immutable('today')->format(DateTimeUtility::DATE);
            $searchFormData = [
                'fcMode'       => $this->getFCMode(),
                'criteriaJson' => '',
                'backUrl'      => '',
                'minYear',
                'maxYear',
                'targetDate'   => date_create_immutable($today)->format('Y/m/d'),
                'targetGetsudo',
                'targetDateFrom',
            ];

            //警告カテゴリCDのリストを取得
            $warningCategoryCodeList = array_keys($outputWarningList);

            //対象期間(年)の最大・最小
            if ($this->isAspit()) {
                $searchFormData['minYear'] = DateTimeUtility::MIN_YEAR;
                $searchFormData['maxYear'] = DateTimeUtility::MAX_YEAR;
            } else {
                $searchFormData['minYear'] = date_create('-1 year')->format('Y');
                $searchFormData['maxYear'] = date_create('+2 year')->format('Y');
            }

            //締日、月度ﾌﾗｸﾞを取得する
            list($shimeDay, $getsudoFlag) = $dao->selectShimeDayAndGetsudoFlag($this->getAspitSession()->workComCode(), ['0'], self::EMPLOYEE_KUBUN_ALL);
            $searchFormData['targetGetsudo'] = $this->getGetsudo($today, $shimeDay, $getsudoFlag);
            $searchFormData['targetDateFrom'] = $this->getGetsudoDate($searchFormData['targetGetsudo'], $shimeDay, $getsudoFlag)['from'];

            //画面遷移時、遷移元からの検索条件取得処理
            $jsInitValues = $this->request->getData() + [
                    'isReturnToThis'       => '0',
                    'moveFrom'             => '',
                    'criteriaJson'         => '',
                    'backUrl'              => '',
                    'searchCriteria'       => '3',
                    'displayKubun'         => '2',
                    'targetDate'           => '',
                    'targetDateFrom'       => '',
                    'targetDateTo'         => '',
                    'targetGetsudo'        => '',
                    'kigyo'                => '0',
                    'tenpo'                => '0',
                    'employeeKubun'        => '',
                    'employeeCode'         => '',
                    'displayOrder'         => '',
                    'overtimeWriteMethod'  => '',
                    'initializeSearchFlag' => false,
                ];
            if ($jsInitValues['isReturnToThis']) {
                //戻るボタンで遷移時
                $jsInitValues = json_decode($jsInitValues['criteriaJson'], true) + [
                        'isReturnToThis' => $jsInitValues['isReturnToThis'],
                        'moveFrom'       => $jsInitValues['moveFrom'],
                        'kigyo'          => '0',
                        'tenpo'          => '0',
                    ];
                $jsInitValues['initializeSearchFlag'] = true;
            } elseif ($jsInitValues['moveFrom']) {
                //他画面から遷移時
                $searchFormData['criteriaJson'] = $jsInitValues['criteriaJson'];
                $searchFormData['backUrl'] = $jsInitValues['backUrl'];
                $jsInitValues['initializeSearchFlag'] = true;
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_GET_CATEGORY_WARNING_LIST', 'tbr250', 'getCategoryWarningList');
            $this->addJsUrlParameter('URL_KICK_EXE_TBP_250', 'tbr250', 'kickExeTbp250');
            $this->addJsUrlParameter('URL_WAIT_TBP_250', 'tbr250', 'waitTbp250');
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tbr250', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'tbr250', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_PREVIEW', 'tbr250', 'preview');
            $this->addJsUrlParameter('URL_WAIT_PREVIEW', 'tbr250', 'waitPreview');
            $this->addJsUrlParameter('URL_KICK_EXE_DOWNLOAD', 'tbr250', 'kickExeDownload');
            $this->addJsUrlParameter('URL_WAIT_DOWNLOAD', 'tbr250', 'waitDownload');
            $this->addJsUrlParameter('URL_DOWNLOAD_FILE', 'tbr250', 'downloadFile');
            $this->addJsUrlParameter('URL_KICK_EXE_TBP_280', 'tbr250', 'kickExeTbp280');
            $this->addJsUrlParameter('URL_WAIT_TBP_280', 'tbr250', 'waitTbp280');
            $this->addJsUrlParameter('URL_KICK_EXE_TBP_290', 'tbr250', 'kickExeTbp290');
            $this->addJsUrlParameter('URL_WAIT_TBP_290', 'tbr250', 'waitTbp290');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'tbr250', 'loadHistoryLayer');
            $this->addJsStringParameter('WARNING_CATEGORY_CODE_LIST_CSV', implode(',', $warningCategoryCodeList));
            $this->addJsNumberParameter('MIN_YEAR', $searchFormData['minYear']);
            $this->addJsNumberParameter('MAX_YEAR', $searchFormData['maxYear']);

            $this->addJsStringParameter('MOVE_FROM', $jsInitValues['moveFrom']); //TODO:要らないかも
            $this->addJsBoolParameter('IS_RETURN_TO_THIS', ($jsInitValues['isReturnToThis'] === '1'));
            $this->addJsBoolParameter('INITIALIZE_SEARCH_FLAG', $jsInitValues['initializeSearchFlag']);
            $this->addJsStringParameter('INIT_VALUE_SEARCH_CRITERIA', $jsInitValues['searchCriteria']);
            $this->addJsStringParameter('INIT_VALUE_DISPLAY_KUBUN', $jsInitValues['displayKubun']);
            $this->addJsStringParameter('INIT_VALUE_TARGET_DATE', $jsInitValues['targetDate']);
            $this->addJsStringParameter('INIT_VALUE_TARGET_DATE_FROM', $jsInitValues['targetDateFrom']);
            $this->addJsStringParameter('INIT_VALUE_TARGET_DATE_TO', $jsInitValues['targetDateTo']);
            $this->addJsStringParameter('INIT_VALUE_TARGET_GETSUDO', $jsInitValues['targetGetsudo']);
            $this->addJsStringParameter('INIT_VALUE_KIGYO_CODE', $jsInitValues['kigyo']);
            $this->addJsStringParameter('INIT_VALUE_TENPO_PKEY', $jsInitValues['tenpo']);
            $this->addJsStringParameter('INIT_VALUE_EMPLOYEE_KUBUN', $jsInitValues['employeeKubun']);
            $this->addJsStringParameter('INIT_VALUE_EMPLOYEE_CODE', $jsInitValues['employeeCode']);
            $this->addJsStringParameter('INIT_VALUE_DISPLAY_ORDER', $jsInitValues['displayOrder']);
            $this->addJsStringParameter('INIT_VALUE_OVERTIME_WRITE_METHOD', $jsInitValues['overtimeWriteMethod']);

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData', 'outputWarningList'));
        } catch (AspitException $e) {
            $this->logger->error('Tbr250Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 警告カテゴリリスト取得。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/getCategoryWarningList で呼ばれる。
     */
    public function getCategoryWarningList()
    {
        $this->logger->operation('警告カテゴリリスト取得');
        $this->logger->debug('Tbr250Controller->getCategoryWarningList：警告カテゴリリスト取得' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbr250Dao($this);
        $requestData = $this->request->getData() + ['kigyoCode' => '0', 'tenpoCode' => '0'];

        try {
            //警告カテゴリリスト取得
            $categoryWarningList = $dao->selectCategoryWarningList($requestData['kigyoCode'], $requestData['tenpoCode']);
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tbr250Controller->getCategoryWarningList：警告カテゴリリスト取得', $e);
            $categoryWarningList = [];
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'categoryWarningList'));
    }

    /**
     * TBP250バッチ起動。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/kickExeTbp250 で呼ばれる。
     */
    public function kickExeTbp250()
    {
        $this->logger->operation('TBP250バッチ起動');
        $this->logger->debug('Tbr250Controller->kickExeTbp250：TBP250バッチ起動' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tbr250Dao($this);
        $aspitSession = $this->getAspitSession();
        $createDateTime = '';
        $shoriId = '';
        $batchId = '';

        //検索、プレビュー時は作成日時を更新
        switch ($requestData['hidExecuteKubun']) {
            case self::EXECUTE_KUBUN_SEARCH:
            case self::EXECUTE_KUBUN_PREVIEW:
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME_MS);
                break;
            case self::EXECUTE_KUBUN_ALL:
            case self::EXECUTE_KUBUN_SELECTED:
                $createDateTime = $requestData['createDateTime'];
                break;
        }

        //選択企業、選択店舗を取得し、$requestDataのkigyoCode, tenpoCodeとしてセット
        $requestData['kigyoCode'] = '0';
        $requestData['tenpoCode'] = '0';
        if ($this->isTenpo()) {
            //店舗ログオン時
            $requestData['kigyoCode'] = $aspitSession->workComCode();
            $requestData['tenpoCode'] = $aspitSession->workBrcCode();
        } else {
            if ($requestData['tenpo'] !== '0') {
                //店舗選択時
                $requestData['tenpoCode'] = substr($requestData['tenpo'], 8, 4);
                $requestData['kigyoCode'] = substr($requestData['tenpo'], 0, 8);
            } else {
                if ($this->getFCMode() === FcMode::NORMAL) {
                    //本部ログオンで店舗未選択時
                    $requestData['kigyoCode'] = $aspitSession->workComCode();
                } elseif ($this->getFCMode() === FcMode::FC_SEE || $this->getFCMode() === FcMode::FC_SER) {
                    //FCジー・ザーで店舗未選択時
                    $requestData['kigyoCode'] = $requestData['kigyo'];
                }
            }
        }
        try {
            if ($requestData['hidExecuteKubun'] === self::EXECUTE_KUBUN_SEARCH || $requestData['hidExecuteKubun'] === self::EXECUTE_KUBUN_PREVIEW) {
                //・締日チェックのため[W_抽出条件_選択店舗]は先に登録する
                $this->logger->debug('Tbr250Controller->loadMeisai：[W_抽出条件_選択店舗]登録');
                $dao->insertWorkCriteriaTenpo($createDateTime, $this->getFCMode(), $this->getBaseDate(), $requestData);
                //・リクエストパラメータチェック
                if ($requestData['searchCriteria'] === self::SEARCH_CRITERIA_GETSUDO) {
                    //月度指定時
                    if ($dao->selectExistDifferentShimeDayAndGetsudoFlag($createDateTime)) {
                        //選択店舗内で社員・PAで締日が異なるデータが存在した場合
                        $this->viewBuilder()->setTemplate('error');
                        $this->set('resultMessage', "社員とPAで勤怠締の設定が異なるデータを含んでいます。\n条件を絞るか、期間指定にて再度検索を行ってください。");
                        $this->set('resultCode', self::CODE_TBR250_ERROR_DIFFERENT_SETTINGS);
                        return;
                    } else {
                        $dao->updateWorkCriteriaTenpo($createDateTime, $requestData);
                    }
                }
            }

            //・ログテーブルとワークテーブルを登録して処理IDを取得
            $shoriId = $dao->insertLogAndWork($createDateTime, $this->getFCMode(), $requestData);

            //・バッチを起動： TBP250/TBP250.exe 処理ID バッチSQLID
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TBP250' . DS . 'TBP250.exe ' . $shoriId;
            $this->logger->debug('Tbr250Controller->kickExeTbp250：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            $resultMessage = '';
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
                $resultMessage = $result['resultMessage'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                //バッチエラー時、ログから削除
                $dao->deleteDownloadLogTables($shoriId);
            }

        } catch (AspitException $e) {
            $this->logger->error('Tbr250Controller->kickExeTbp250：Exe起動処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'createDateTime'));
    }

    /**
     * 待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/waitTbp250 で呼ばれる。
     */
    public function waitTbp250()
    {
        $this->logger->debug('Tbr250Controller->waitTbp250：待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbr250Dao($this);
        $fcMode = $this->getFCMode();
        $result = [
            'resultCode'     => CODE_SUCCESSFUL,
            'resultMessage'  => '',
            'createDateTime' => '',
            'fileName'       => '',
        ];

        //JSから渡されたデータを取得
        $requestData = $this->request->getData();
        $result['createDateTime'] = $requestData['createDateTime'];

        //ステータス確認
        $batchStatus = $this->selectBatchStatus($requestData['batchId']);

        try {
            switch ($batchStatus['resultCode']) {
                case CODE_SUCCESSFUL:
                    //バッチ処理終了
                    $shoriStatus = $dao->selectWarningListLog_shoriStatus($requestData['shoriId']);
                    switch ($shoriStatus) {
                        case self::CODE_TBR250_BATCH_SUCCESS:
                            //正常終了
                            $result['resultCode'] = CODE_SUCCESSFUL;
                            $result['fileName'] = $dao->selectFileName_WarningListLog($requestData['createDateTime'], $fcMode);
                            break;
                        case self::CODE_TBR250_BATCH_NO_RECORD:
                            //抽出データ無し
                            $result['resultCode'] = CODE_NO_RECORD;
                            $result['resultMessage'] = $this->getMessage(CODE_NO_RECORD);
                            break;
                        default:
                            $result['resultCode'] = CODE_DB_ERROR;
                            $result['resultMessage'] = $this->getMessage(CODE_DB_ERROR);
                            break;
                    }
                    break;
                case CODE_PROCESSING:
                    //バッチ処理中
                    $result['resultCode'] = CODE_PROCESSING;
                    break;
                default:
                    $result['resultCode'] = CODE_DB_ERROR;
                    $result['resultMessage'] = $batchStatus['resultMessage'];
                    break;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tbr250Controller->waitTbp250：Exe起動待ち合わせ処理エラー', $e);
            $result['resultCode'] = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $result['resultMessage'] = $this->getMessage($result['resultCode']);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set($result);
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tbr250Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $fcMode = $this->getFCMode();
        $isTenpo = $this->isTenpo();
        $isPopup = $this->isPopup();
        $dao = new Tbr250Dao($this);

        try {
            //・画面表示用データ取得
            $this->logger->debug('Tbr250Controller->loadMeisai：[SVB_警告者一覧_勤怠実績]から表示用データを取得');
            $pageDataList = $dao->selectSearchMeisai($requestData['createDateTime'], $requestData['paging_pageNumber'], $requestData['paging_pageKey'], $requestData['paging_employeeCode'], $requestData);
            if (empty($pageDataList)) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }

            //先頭データを取得
            $firstPageData = $pageDataList[0];

            //店舗リスト取得
            $tenpoInfoList = [];
            if (!$isTenpo) {
                $this->logger->debug('Tbr250Controller->loadMeisai：店舗リスト取得');
                $tenpoInfoList = $dao->selectTenpoInfoListMeisaiForm($requestData['createDateTime']);
            }
            //従業員リスト取得
            $employeeInfoList = [];
            if ($requestData['displayOrder'] === self::DISPLAY_ORDER_EMPLOYEE) {
                $this->logger->debug('Tbr250Controller->loadMeisai：従業員リスト取得');
                $employeeInfoList = $dao->selectEmployeeInfoListMeisaiForm($requestData['createDateTime'], $firstPageData['改ページキー']);
            }
            //画面遷移用検索条件作成処理
            //検索条件/対象期間
            $requestData['toTbr020SearchTargetDateFrom'] = '';
            $requestData['toTbr020SearchTargetDateTo'] = '';
            $requestData['toTbr040DateMethod'] = '';
            $requestData['toTbr040SearchTargetDateFrom'] = '';
            $requestData['toTbr040SearchTargetDateSpan'] = '';
            $requestData['toTbr040SearchTargetGetsudo'] = '';
            switch ($requestData['searchCriteria']) {
                case self::SEARCH_CRITERIA_DATE:
                    //勤怠一覧表
                    $requestData['toTbr020SearchTargetDateFrom'] = $requestData['targetDate'];
                    $requestData['toTbr020SearchTargetDateTo'] = $requestData['targetDate'];
                    //勤怠集計表(従業員別)
                    $requestData['toTbr040DateMethod'] = '1';
                    $requestData['toTbr040SearchTargetDateFrom'] = $requestData['targetDate'];
                    $requestData['toTbr040SearchTargetDateSpan'] = '1';
                    break;
                case self::SEARCH_CRITERIA_GETSUDO:
                    //勤怠一覧表
                    //締日、月度ﾌﾗｸﾞを取得する
                    list($shimeDay, $getsudoFlag) = $dao->selectShimeDayAndGetsudoFlag($firstPageData['企業CD'], [$firstPageData['店舗CD']], self::EMPLOYEE_KUBUN_ALL);
                    $getsudoDate = $this->getGetsudoDate($requestData['targetGetsudo'], $shimeDay, $getsudoFlag);
                    $requestData['toTbr020SearchTargetDateFrom'] = $getsudoDate['from'];
                    $requestData['toTbr020SearchTargetDateTo'] = $getsudoDate['to'];
                    //勤怠集計表(従業員別)
                    $requestData['toTbr040DateMethod'] = '0';
                    $requestData['toTbr040SearchTargetGetsudo'] = $requestData['targetGetsudo'];
                    break;
                case self::SEARCH_CRITERIA_FROM_TO:
                    //勤怠一覧表
                    $requestData['toTbr020SearchTargetDateFrom'] = $requestData['targetDateFrom'];
                    $requestData['toTbr020SearchTargetDateTo'] = $requestData['targetDateTo'];
                    //勤怠集計表(従業員別)
                    $requestData['toTbr040DateMethod'] = '1';
                    $date1 = $requestData['targetDateFrom'];
                    $date2 = $requestData['targetDateTo'];
                    $dayDiff = (strtotime($date2) - strtotime($date1)) / (3600 * 24);
                    $requestData['toTbr040SearchTargetDateFrom'] = $requestData['targetDateFrom'];
                    $requestData['toTbr040SearchTargetDateSpan'] = strval($dayDiff + 1);
                    break;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tbr250Controller->loadMeisai：明細読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pageDataList', 'firstPageData', 'fcMode', 'isTenpo', 'tenpoInfoList', 'employeeInfoList', 'isPopup'));
    }

    /**
     * 帳票生成処理。
     *
     * TODO: このサンプルでは、共通関数requestPdf() により帳票生成をバッチ処理にリクエストします。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/preview で呼ばれる。
     */
    public function preview()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('帳票生成処理');
        $this->logger->debug('Tbr250Controller->preview：帳票生成処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $dao = new Tbr250Dao($this);
        $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);

        //TODO: 業務要件に応じて実装してください。
        try {
            //・ワークデータを登録
            $dao->insertWorkForPdf($createDateTime);
            //・ワーク抽出ＳＱＬ構築と存在チェック
            $pdfSql = $dao->selectExistWorkAndGetPdfSql($createDateTime);
        } catch (AspitException $e) {
            $this->logger->error('Tbr250Controller->preview：帳票生成処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $batchId = '';
            $fileName = '';

            //・JSON形式で結果返却
            $this->response->type('json');
            $this->set(compact('resultCode', 'resultMessage', 'batchId', 'fileName'));
            return;
        }
        //・帳票出力要求の送信－＞待ち合わせ用の処理IDの取得
        $result = $this->requestPdf('sample_2.xml', $pdfSql);

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set($result);
    }

    /**
     * 帳票生成待ち合わせ処理。
     *
     * TODO: 帳票生成待ち合わせでは、'batchId' と 'fileName' が必須です。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/waitPreview で呼ばれる。
     */
    public function waitPreview()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('待ち合わせ処理');
        $this->logger->debug('Tbr250Controller->waitPreview：帳票生成待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'batchId'  => '',
            'fileName' => '',
        ];
        $batchId = $requestData['batchId'];
        $fileName = $requestData['fileName'];

        //・バッチ処理の問い合わせ結果取得および、帳票ファイルの存在チェック
        $result = $this->selectBatchStatusAndCheckPdf($batchId, $fileName);

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set($result);
    }

    /**
     * ダウンロード開始処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/kickExeDownload で呼ばれる。
     */
    public function kickExeDownload()
    {
        $this->logger->operation('ダウンロード開始処理');
        $this->logger->debug('Tbr250Controller->kickExeDownload：ダウンロード開始処理' . var_export($this->request->getData(), TRUE));
        $this->logger->access('警告者一覧（csv）');

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tbr250Dao($this);
        $batchId = '';
        $shoriId = '';

        try {
            //・トランザクション処理
            $shoriId = $this->transaction(function () use ($dao, $requestData) {
                //・CSVダウンロード用SQLを[Z_バッチ実行SQL]に登録
                $batchSqlId = $dao->insertBatchSql_ForDownloadCSV($requestData['createDateTime'], $requestData);
                //・[L_CSVダウンロード管理F]に登録
                $dao->insertCsvDownloadLogTables($batchSqlId, $requestData, $this->getProgramId());

                return $batchSqlId;
            }, $dao->getConnectionNo());

            //・CSVダウンロードバッチを起動： TWP460/TWP460.exe バッチSQLID
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'SPL070' . DS . 'SPL070.exe ' . $shoriId;
            $this->logger->debug('Tbr250Controller->kickExeDownload：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tbr250Controller->kickExeDownload：ダウンロード開始処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'requestData'));
    }

    /**
     * ダウンロード待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/waitDownload で呼ばれる。
     */
    public function waitDownload()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('ダウンロード待ち合わせ処理');
        $this->logger->debug('Tbr250Controller->waitDownload：ダウンロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'batchId' => '',
            'shoriId' => '',
        ];
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];
        $dao = new Tbr250Dao($this);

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
            $this->logger->error('Tbr250Controller->waitDownload：ダウンロード待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * 指定ファイルのダウンロード。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/downloadFile で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     */
    public function downloadFile()
    {
        $this->logger->operation('指定ファイルのダウンロード');
        $this->logger->debug('Tbr250Controller->downloadFile：指定ファイルのダウンロード' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'shoriId' => '',
        ];
        $shoriId = $requestData['shoriId'];
        $dao = new Tbr250Dao($this);

        try {
            //・処理IDをもとにファイル名・保存先ファイルパスを取得
            list($fileName, $filePath) = $dao->selectDownloadFileInfo($shoriId, $this->getProgramId());

            $file = new File($filePath);
            if (!$file->exists()) {
                $this->logger->error('Tbr250Controller->downloadFile：ダウンロード失敗：ファイルが見つからないかアクセスできません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }

            //・ダウンロード処理（※ファイル名はRFC 3986 に基づき URL エンコード）
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
        } catch (AspitException $e) {
            $this->logger->error('Tbr250Controller->downloadFile：ダウンロード失敗：', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        } catch (Exception $e) {
            $this->logger->error('Tbr250Controller->downloadFile：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }


    /**
     * TBP280バッチ起動。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/kickExeTbp280 で呼ばれる。
     */
    public function kickExeTbp280()
    {
        $this->logger->operation('TBP280バッチ起動');
        $this->logger->debug('Tbr250Controller->kickExeTbp280：TBP280バッチ起動' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $aspitSession = $this->getAspitSession();
        $dao = new Tbr250Dao($this);
        $batchId = '';
        $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME_MS);
        $kigyoCode = '';
        $tenpoCode = '';

        //選択企業、選択店舗を取得し、$requestDataのkigyoCode, tenpoCodeとしてセット
        $requestData['kigyoCode'] = '0';
        $requestData['tenpoCode'] = '0';
        if ($this->isTenpo()) {
            //店舗ログオン時
            $requestData['kigyoCode'] = $aspitSession->workComCode();
            $requestData['tenpoCode'] = $aspitSession->workBrcCode();
        } else {
            if ($requestData['tenpo'] !== '0') {
                //店舗選択時
                $requestData['tenpoCode'] = substr($requestData['tenpo'], 8, 4);
                $requestData['kigyoCode'] = substr($requestData['tenpo'], 0, 8);
            } else {
                if ($this->getFCMode() === FcMode::NORMAL) {
                    //本部ログオンで店舗未選択時
                    $requestData['kigyoCode'] = $aspitSession->workComCode();
                } elseif ($this->getFCMode() === FcMode::FC_SEE || $this->getFCMode() === FcMode::FC_SER) {
                    //FCジー・ザーで店舗未選択時
                    $requestData['kigyoCode'] = $requestData['kigyo'];
                }
            }
        }

        try {
            //・締日チェックのため[W_抽出条件_選択店舗]に登録する
            $this->logger->debug('Tbr250Controller->loadMeisai：[W_抽出条件_選択店舗]登録');
            $dao->insertWorkCriteriaTenpo($createDateTime, $this->getFCMode(), $this->getBaseDate(), $requestData);
            //・リクエストパラメータチェック
            if ($requestData['searchCriteria'] === self::SEARCH_CRITERIA_GETSUDO) {
                //月度指定時
                if ($dao->selectExistDifferentShimeDayAndGetsudoFlag($createDateTime)) {
                    //選択店舗内で社員・PAで締日が異なるデータが存在した場合
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', "社員とPAで勤怠締の設定が異なるデータを含んでいます。\n条件を絞るか、期間指定にて再度検索を行ってください。");
                    $this->set('resultCode', self::CODE_TBR250_ERROR_DIFFERENT_SETTINGS);
                    return;
                } else {
                    $dao->updateWorkCriteriaTenpo($createDateTime, $requestData);
                }
            }

            //バッチに渡す引数の値を取得
            if ($requestData['displayKubun'] === self::DISPLAY_KUBUN_SHIFT) {
                $executeControlKubun = '2';
            } else {
                $executeControlKubun = '1';
            }
            $summaryPeriodFrom = '';
            $summaryPeriodTo = '';
            switch ($requestData['searchCriteria']) {
                case self::SEARCH_CRITERIA_DATE:
                    $summaryPeriodFrom = $requestData['targetDate'];
                    $summaryPeriodTo = '';
                    break;
                case self::SEARCH_CRITERIA_GETSUDO:
                    $summaryPeriodFrom = $requestData['targetGetsudo'];
                    $summaryPeriodTo = '';
                    break;
                case self::SEARCH_CRITERIA_FROM_TO:
                    $summaryPeriodFrom = $requestData['targetDateFrom'];
                    $summaryPeriodTo = $requestData['targetDateTo'];
                    break;
            }

            //・バッチを起動： TBP280/TBP280.exe
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TBP280' . DS . 'TBP280.exe ' . 'aspit2' . ' ' . '{batchId}' . ' ' . $requestData['kigyoCode'] . ' ' . $executeControlKubun . ' ' . $summaryPeriodFrom . ' ' . $summaryPeriodTo;
            $this->logger->debug('Tbr250Controller->kickExeTbp280：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            $resultMessage = '';
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
                $resultMessage = $result['resultMessage'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
                $kigyoCode = $requestData['kigyoCode'];
                $tenpoCode = $requestData['tenpoCode'];
            }
        } catch (AspitException $e) {
            $this->logger->error('Tbr250Controller->kickExeTbp280：Exe起動処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'executeControlKubun', 'summaryPeriodFrom', 'kigyoCode', 'tenpoCode'));
    }

    /**
     * 待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/waitTbp280 で呼ばれる。
     */
    public function waitTbp280()
    {
        $this->logger->operation('待ち合わせ処理');
        $this->logger->debug('Tbr250Controller->waitTbp280：待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $result = [
            'resultCode'    => CODE_SUCCESSFUL,
            'resultMessage' => '',
        ];

        //ステータス確認
        $batchStatus = $this->selectBatchStatus($requestData['batchId']);

        switch ($batchStatus['resultCode']) {
            case CODE_SUCCESSFUL:
                //正常終了
                $result['resultCode'] = CODE_SUCCESSFUL;
                break;
            case CODE_PROCESSING:
                //バッチ処理中
                $result['resultCode'] = CODE_PROCESSING;
                break;
            default:
                $result['resultCode'] = CODE_DB_ERROR;
                $result['resultMessage'] = $batchStatus['resultMessage'];
                break;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set($result);
    }

    /**
     * TBP290バッチ起動。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/kickExeTbp290 で呼ばれる。
     */
    public function kickExeTbp290()
    {
        $this->logger->operation('TBP290バッチ起動');
        $this->logger->debug('Tbr250Controller->kickExeTbp290：TBP290バッチ起動' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $executeControlKubun = $requestData['executeControlKubun'];
        $warningStartDate = $requestData['warningStartDate'];
        $kigyoCode = $requestData['kigyoCode'];
        $tenpoCode = $requestData['tenpoCode'];

        //・バッチを起動： TBP290/TBP290.exe 処理ID バッチSQLID
        $command = AspitPath::getPathOfBatchDotNet() . DS . 'TBP290' . DS . 'TBP290.exe ' . 'aspit2' . ' ' . '{batchId}' . $executeControlKubun . ' ' . $warningStartDate . ' ' . $kigyoCode . ' ' . $tenpoCode;
        $this->logger->debug('Tbr250Controller->kickExeTbp290：バッチ起動：' . $command);
        $result = $this->requestBatchCommand($command);
        $batchId = $result['batchId'];
        $resultMessage = '';
        if ($batchId === '') {
            $resultCode = $result['resultCode'];
            $resultMessage = $result['resultMessage'];
        } else {
            $resultCode = CODE_SUCCESSFUL;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId'));
    }

    /**
     * 待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/waitTbp290 で呼ばれる。
     */
    public function waitTbp290()
    {
        $this->logger->operation('待ち合わせ処理');
        $this->logger->debug('Tbr250Controller->waitTbp290：待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $result = [
            'resultCode'    => CODE_SUCCESSFUL,
            'resultMessage' => '',
        ];

        //ステータス確認
        $batchStatus = $this->selectBatchStatus($requestData['batchId']);

        switch ($batchStatus['resultCode']) {
            case CODE_SUCCESSFUL:
                //正常終了
                $result['resultCode'] = CODE_SUCCESSFUL;
                break;
            case CODE_PROCESSING:
                //バッチ処理中
                $result['resultCode'] = CODE_PROCESSING;
                break;
            default:
                $result['resultCode'] = CODE_DB_ERROR;
                $result['resultMessage'] = $batchStatus['resultMessage'];
                break;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set($result);
    }

    /**
     * 履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr250/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        $this->logger->operation('履歴レイヤHTML読み込み処理');
        $this->logger->debug('Tbr250Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbr250Dao($this);
        $fcMode = $this->getFCMode();

        try {
            //[L_警告者一覧_履歴ログ]のレコード取得
            $this->logger->debug('Tbr250Controller->loadHistoryLayer：[L_警告者一覧_履歴ログ]のレコード取得');
            $outputLog = $dao->selectWarningListLog($fcMode);

            if ($outputLog) {
                //[L_出力履歴ログ_検索条件F]のレコード取得
                $this->logger->debug('Tbr250Controller->loadHistoryLayer：[L_出力履歴ログ_検索条件F]のレコード取得');
                $outputLogCondition = $dao->selectWarningListLogCondition($fcMode);

                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD_OUTPUT_HISTORY;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbr250Controller->loadHistoryLayer：データ取得失敗；' . strval($e));
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'outputLog', 'outputLogCondition'));
    }


    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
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
