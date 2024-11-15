<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf880Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「配送・締時間設定(臨時)」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf880/ と対応。
 *
 * @category Controller
 * @version  Rev 24.9.9   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */
class Tmf880Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '24.9.9';
    /** 検索結果表示件数上限値 */
    const MEISAI_MAX_COUNT = 10000;
    /** カレンダーに表示する週数 */
    const CALENDER_WEEKS = 6;
    /** 休日期間の最大日数 */
    const HOLIDAY_MAX_DAYS = 31;
    /** リードタイムの最大日数 */
    const LEAD_TIME_MAX_DAYS = 14;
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
        //対応不可端末
        $this->AspitAuth->disableSmartphone();
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/master/tmf880/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tmf880Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13088, 0);

            //・変数初期化処理
            $requestData = $this->request->getData() + [
                    'backProgramId' => '',
                ];
            if ($requestData['backProgramId'] !== '') {
                $requestData['backUrl'] = AspitPath::getBaseUrlOfPhp() . '/food/master/' . $requestData['backProgramId'];
            }
            $dao = new Tmf880Dao($this);
            $today = date_create_immutable('today');
            $searchFormData = [
                'calenderWeeks' => self::CALENDER_WEEKS,
                'minYear'       => $today->modify('-2 year')->format('Y'),
                'maxYear'       => $today->modify('+2 year')->format('Y'),
                'targetDate'    => $today->format(DateTimeUtility::DATE),
            ];

            //・必須マスタ存在チェック
            $criteria = [
                'fcmode'     => $this->getFCMode(),
                'kigyoTenpo' => $this->getKigyoTenpo(),
                'tenpoKubun' => $this->getTenpoKubun(),
                'baseDate'   => $this->getBaseDate(),
            ];
            //-->企業リストの存在チェック
            if (!$dao->selectExistKigyoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            }
            //-->店舗リストの存在チェック
            if (!$dao->selectExistTenpoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                return;
            }
            //-->営業所リストの存在チェック
            if (!$dao->selectExistEigyoshoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '営業所'));
                return;
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmf880', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_CALENDER', 'tmf880', 'loadCalender');
            $this->addJsUrlParameter('URL_LOAD_SELECTION', 'tmf880', 'loadSelection');
            $this->addJsUrlParameter('URL_GET_VALIDATION_DELETE_MEISAI', 'tmf880', 'getValidationDeleteMeisai');
            $this->addJsUrlParameter('URL_GET_VALIDATION_UPDATE_SINGLE', 'tmf880', 'getValidationUpdateSingle');
            $this->addJsUrlParameter('URL_GET_VALIDATION_DELETE_SINGLE', 'tmf880', 'getValidationDeleteSingle');
            $this->addJsUrlParameter('URL_GET_VALIDATION_UPDATE_MULTIPLE', 'tmf880', 'getValidationUpdateMultiple');
            $this->addJsUrlParameter('URL_DELETE_MEISAI', 'tmf880', 'deleteMeisai');
            $this->addJsUrlParameter('URL_UPDATE_SINGLE', 'tmf880', 'updateSingle');
            $this->addJsUrlParameter('URL_DELETE_SINGLE', 'tmf880', 'deleteSingle');
            $this->addJsUrlParameter('URL_UPDATE_MULTIPLE', 'tmf880', 'updateMultiple');
            $this->addJsUrlParameter('URL_LOAD_LAYER_SINGLE', 'tmf880', 'loadLayerSingle');
            $this->addJsUrlParameter('URL_LOAD_LAYER_MULTIPLE', 'tmf880', 'loadLayerMultiple');
            $this->addJsNumberParameter('CALENDER_WEEKS', self::CALENDER_WEEKS);
            $this->addJsNumberParameter('MEISAI_MAX_COUNT', self::MEISAI_MAX_COUNT);
            $this->addJsNumberParameter('MIN_YEAR', $searchFormData['minYear']);
            $this->addJsNumberParameter('MAX_YEAR', $searchFormData['maxYear']);

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData', 'requestData'));
        } catch (AspitException $e) {
            $this->logger->error('Tmf880Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf880/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tmf880Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmf880Dao($this);

        //対象期間の算出（対象日付以前直近の日曜日から６週間分）
        $targetDate = date_create_immutable($requestData['targetDate']);
        if ($targetDate->format('w') == 0) {
            // 当日が日曜日の場合はそのまま
            $targetDateFrom = $targetDate;
        } else {
            // 日曜日以外の場合は直前の日曜日に移動
            $targetDateFrom = $targetDate->modify('last sunday');
        }
        $requestData += [
            'targetDateFrom' => $targetDateFrom->format(DateTimeUtility::DATE),
            'targetDateTo'   => $targetDateFrom->modify((self::CALENDER_WEEKS - 1) . ' weeks')->modify('next saturday')->format(DateTimeUtility::DATE),
        ];

        try {
            //・検索結果の件数を取得する
            $this->logger->debug('Tmf880Controller->loadMeisai：検索結果の件数を取得');
            $rowCount = $dao->selectMeisaiCount($requestData + [
                    'kigyoTenpo' => $this->getKigyoTenpo(),
                    'tenpoKubun' => $this->getTenpoKubun(),
                    'baseDate'   => $this->getBaseDate()
                ]);
            if ($rowCount > 0) {
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitRecordLimitOverException $e) {
            $this->logger->error('Tmf880Controller->loadMeisai：検索結果最大件数超過エラー', $e);
            $resultCode = CODE_SEARCHED_RECORD_LIMIT_OVER;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf880Controller->loadMeisai：明細画面HTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData'));
    }

    /**
     * 個別設定レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf880/loadLayerSingle で呼ばれる。
     */
    public function loadLayerSingle()
    {
        $this->logger->operation('個別設定レイヤHTML読み込み処理');
        $this->logger->debug('Tmf880Controller->loadLayerSingle：個別設定レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['checkRow' => []];
        $dao = new Tmf880Dao($this);
        $singleData = [];
        $holidayList = [];
        $leadTimeList = [];
        $shimeTimeList = [];

        try {
            //画面表示に必要な情報の取得
            $singleData = $dao->selectSingleData($requestData);

            //セレクトボックス用リスト取得
            $holidayList = $dao->selectHolidayPeriodList();
            $leadTimeList = $dao->selectLeadTimeList();
            $shimeTimeList = ['' => ''] + $dao->selectSwitchTime();

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf880Controller->loadLayerSingle：個別設定レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'singleData', 'holidayList', 'leadTimeList', 'shimeTimeList'));
    }

    /**
     * 一括設定レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf880/loadLayerMultiple で呼ばれる。
     */
    public function loadLayerMultiple()
    {
        $this->logger->operation('一括設定レイヤHTML読み込み処理');
        $this->logger->debug('Tmf880Controller->loadLayerMultiple：一括設定レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmf880Dao($this);
        $haisouPatternList = [];
        $holidayList = [];
        $leadTimeList = [];
        $shimeTimeList = [];

        try {
            //セレクトボックス用リスト取得
            $haisouPatternList = $dao->selectDeliveryPatternList($requestData);
            $holidayList = $dao->selectHolidayPeriodList();
            $leadTimeList = $dao->selectLeadTimeList();
            $shimeTimeList = ['' => ''] + $dao->selectSwitchTime();

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf880Controller->loadLayerSingle：個別設定レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'haisouPatternList', 'holidayList', 'leadTimeList', 'shimeTimeList', 'requestData'));
    }

    /**
     * カレンダー画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf880/loadCalender で呼ばれる。
     */
    public function loadCalender()
    {
        $this->logger->operation('カレンダー画面HTML読み込み処理');
        $this->logger->debug('Tmf880Controller->loadCalender：カレンダー画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + [
                'modifiedTargetDate' => '',
                'addWeek'            => 0,
                'meisaiCell'         => [],
            ];
        $dao = new Tmf880Dao($this);
        $calenderData = [];

        //対象期間の算出（対象日付以前直近の日曜日から６週間分）
        $targetDate = date_create_immutable($requestData['modifiedTargetDate'])->modify("{$requestData['addWeek']} weeks");
        if ($targetDate->format('w') == 0) {
            // 当日が日曜日の場合はそのまま
            $targetDateFrom = $targetDate;
        } else {
            // 日曜日以外の場合は直前の日曜日に移動
            $targetDateFrom = $targetDate->modify('last sunday');
        }
        $requestData += [
            'targetDateFrom' => $targetDateFrom->format(DateTimeUtility::DATE),
            'targetDateTo'   => $targetDateFrom->modify((self::CALENDER_WEEKS - 1) . ' weeks')->modify('next saturday')->format(DateTimeUtility::DATE),
        ];
        //対象期間の上書き
        $requestData['modifiedTargetDate'] = $targetDate->format(DateTimeUtility::DATE);

        try {
            //対象期間をもとにレコード取得
            $calenderData = $dao->selectCalender($requestData + [
                    'kigyoTenpo' => $this->getKigyoTenpo(),
                    'tenpoKubun' => $this->getTenpoKubun(),
                    'baseDate'   => $this->getBaseDate()
                ]);
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf880Controller->loadCalender：カレンダー画面HTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'calenderData', 'requestData'));
    }

    /**
     * 設定対象選択画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf880/loadSelection で呼ばれる。
     */
    public function loadSelection()
    {
        $this->logger->operation('設定対象選択画面HTML読み込み処理');
        $this->logger->debug('Tmf880Controller->loadSelection：設定対象選択画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['meisaiSelection' => []];
        $dao = new Tmf880Dao($this);
        $selectionData = [];
        $shimeTimeList = [];

        //対象期間の算出（対象日付以前直近の日曜日から６週間分）
        $targetDate = date_create_immutable($requestData['modifiedTargetDate'])->modify("{$requestData['addWeek']} weeks");
        if ($targetDate->format('w') == 0) {
            // 当日が日曜日の場合はそのまま
            $targetDateFrom = $targetDate;
        } else {
            // 日曜日以外の場合は直前の日曜日に移動
            $targetDateFrom = $targetDate->modify('last sunday');
        }
        $requestData += [
            'targetDateFrom' => $targetDateFrom->format(DateTimeUtility::DATE),
            'targetDateTo'   => $targetDateFrom->modify((self::CALENDER_WEEKS - 1) . ' weeks')->modify('next saturday')->format(DateTimeUtility::DATE),
        ];

        try {
            //日付を跨る締時間の表記を変更するために用意しておく
            $shimeTimeList = ['' => ''] + $dao->selectSwitchTime();
            //設定対象選択情報の取得
            $selectionData = $dao->selectSelection($requestData + [
                    'kigyoTenpo' => $this->getKigyoTenpo(),
                    'tenpoKubun' => $this->getTenpoKubun(),
                    'baseDate'   => $this->getBaseDate()
                ]);
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitRecordLimitOverException $e) {
            $this->logger->error('Tmf880Controller->loadSelection：検索結果最大件数超過エラー', $e);
            $resultCode = CODE_SEARCHED_RECORD_LIMIT_OVER;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf880Controller->loadSelection：設定対象選択画面HTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'selectionData', 'shimeTimeList', 'requestData'));
    }

    /**
     * 明細削除前チェック結果取得。
     *
     * URL:/ASPIT_BASE/food/master/tmf880/getValidationDeleteMeisai で呼ばれる。
     * deleteMeisai()を呼び出す前に呼び出されて、resultTypeとして処理続行/確認/エラーの結果情報をレスポンスで返す。
     */
    public function getValidationDeleteMeisai()
    {
        $this->logger->operation('明細削除前チェック結果取得');
        $this->logger->debug('Tmf880Controller->getValidationDeleteMeisai：明細削除前チェック結果取得' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + [
                'checkRow' => [],
            ];
        $dao = new Tmf880Dao($this);
        $resultType = '';
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

        try {
            //・ワーク登録
            $dao->insertWorkBeforeDeleteMeisai($requestData, $createDateTime);
            //・チェック結果の取得
            [$resultType, $resultMessage] = $dao->selectValidationBeforeDeleteMeisai();
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf880Controller->getValidationDeleteMeisai：明細削除前チェック結果取得エラー', $e);
            $resultMessage = $this->getMessage($e->getCode());
        }

        //・JSON形式で結果返却
        $this->set(compact('resultType', 'resultMessage', 'createDateTime'));
    }

    /**
     * 個別更新前チェック結果取得。
     *
     * URL:/ASPIT_BASE/food/master/tmf880/getValidationUpdateSingle で呼ばれる。
     * updateSingle()を呼び出す前に呼び出されて、resultTypeとして処理続行/確認/エラーの結果情報をレスポンスで返す。
     */
    public function getValidationUpdateSingle()
    {
        $this->logger->operation('個別更新前チェック結果取得');
        $this->logger->debug('Tmf880Controller->getValidationUpdateSingle：個別更新前チェック結果取得' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + [
                'operation_loadLayer' => '',
                'holiday_loadLayer'   => '',
                'leadTime_loadLayer'  => '',
                'shimeTime_loadLayer' => '',
                'rowKey'              => '',
            ];
        $dao = new Tmf880Dao($this);
        $resultType = '';
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

        try {
            //・ワーク登録
            $dao->insertWorkBeforeUpdateSingle($requestData, $createDateTime);
            //・チェック結果の取得
            [$resultType, $resultMessage] = $dao->selectValidationBeforeUpdateSingle();
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf880Controller->getValidationUpdateSingle：個別更新前チェック結果取得エラー', $e);
            $resultMessage = $this->getMessage($e->getCode());
        }

        //・JSON形式で結果返却
        $this->set(compact('resultType', 'resultMessage', 'createDateTime'));
    }

    /**
     * 個別削除前チェック結果取得。
     *
     * URL:/ASPIT_BASE/food/master/tmf880/getValidationDeleteSingle で呼ばれる。
     * deleteSingle()を呼び出す前に呼び出されて、resultTypeとして処理続行/確認/エラーの結果情報をレスポンスで返す。
     */
    public function getValidationDeleteSingle()
    {
        $this->logger->operation('個別削除前チェック結果取得');
        $this->logger->debug('Tmf880Controller->getValidationDeleteSingle：個別削除前チェック結果取得' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + [
                'rowKey' => '',
            ];
        $dao = new Tmf880Dao($this);
        $resultType = '';
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

        try {
            //・ワーク登録
            $dao->insertWorkBeforeDeleteSingle($requestData, $createDateTime);
            //・チェック結果の取得
            [$resultType, $resultMessage] = $dao->selectValidationBeforeDeleteSingle();
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf880Controller->getValidationDeleteSingle：個別削除前チェック結果取得エラー', $e);
            $resultMessage = $this->getMessage($e->getCode());
        }

        //・JSON形式で結果返却
        $this->set(compact('resultType', 'resultMessage', 'createDateTime'));
    }

    /**
     * 一括更新前チェック結果取得。
     *
     * URL:/ASPIT_BASE/food/master/tmf880/getValidationUpdateMultiple で呼ばれる。
     * updateMultiple()を呼び出す前に呼び出されて、resultTypeとして処理続行/確認/エラーの結果情報をレスポンスで返す。
     */
    public function getValidationUpdateMultiple()
    {
        $this->logger->operation('一括更新前チェック結果取得');
        $this->logger->debug('Tmf880Controller->getValidationUpdateMultiple：一括更新前チェック結果取得' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + [
                'operation_loadLayer'     => '',
                'haisouPattern_loadLayer' => '',
                'holiday_loadLayer'       => '',
                'leadTime_loadLayer'      => '',
                'shimeTime_loadLayer'     => '',
                'checkCell'               => [],
                'selectedSelection'       => [],
            ];
        $dao = new Tmf880Dao($this);
        $resultType = '';
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

        try {
            //・ワーク登録
            $dao->insertWorkBeforeUpdateMultiple($requestData, $createDateTime);
            //・チェック結果の取得
            [$resultType, $resultMessage] = $dao->selectValidationBeforeUpdateMultiple($createDateTime);
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf880Controller->getValidationUpdateMultiple：一括更新前チェック結果取得エラー', $e);
            $resultMessage = $this->getMessage($e->getCode());
        }

        //・JSON形式で結果返却
        $this->set(compact('resultType', 'resultMessage', 'createDateTime'));
    }

    /**
     * 明細削除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf880/deleteMeisai で呼ばれる。
     */
    public function deleteMeisai()
    {
        $this->logger->operation('明細削除処理');
        $this->logger->debug('Tmf880Controller->deleteMeisai：明細削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['createDateTime' => ''];
        $dao = new Tmf880Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・削除処理
        try {
            //・トランザクションテーブルの削除
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                return $dao->deleteMeisai($createDateTime);
            }, $dao->getConnectionNo());

            //・使用済みワーク削除
            $dao->deleteWorkData($createDateTime);

            if ($rowCount > 0) {
                //削除成功
                $this->logger->debug('Tmf880Controller->deleteMeisai：明細削除処理成功');
                $resultCode = CODE_DELETE_SUCCESSFUL;
            } else {
                $this->logger->debug('Tmf880Controller->deleteMeisai：明細削除処理失敗');
                $resultCode = CODE_DELETE_FAILED;
            }
            $resultMessage = $this->getMessage($resultCode);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            if ($resultCode === CODE_DELETE_FAILED) {
                $this->logger->error('Tmf880Controller->deleteMeisai：明細削除処理チェックエラー', $e);
            } else {
                $this->logger->error('Tmf880Controller->deleteMeisai：明細削除処理エラー', $e);
                $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            }
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 個別更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf880/updateSingle で呼ばれる。
     */
    public function updateSingle()
    {
        $this->logger->operation('個別更新処理');
        $this->logger->debug('Tmf880Controller->updateSingle：個別更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['createDateTime' => ''];
        $dao = new Tmf880Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->updateSingle($createDateTime, $updateDateTime);
            }, $dao->getConnectionNo());

            //・使用済みワーク削除
            $dao->deleteWorkData($createDateTime);

            if ($rowCount > 0) {
                //更新成功
                $this->logger->debug('Tmf880Controller->updateSingle：個別更新処理成功');
                $resultCode = CODE_UPDATE_SUCCESSFUL;
            } else {
                $this->logger->debug('Tmf880Controller->updateSingle：個別更新処理失敗');
                $resultCode = CODE_UPDATE_FAILED;
            }
            $resultMessage = $this->getMessage($resultCode);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            if ($resultCode === CODE_UPDATE_FAILED) {
                $this->logger->error('Tmf880Controller->updateSingle：個別更新処理チェックエラー', $e);
            } else {
                $this->logger->error('Tmf880Controller->updateSingle：個別更新処理エラー', $e);
                $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            }
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 個別削除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf880/deleteSingle で呼ばれる。
     */
    public function deleteSingle()
    {
        $this->logger->operation('個別削除処理');
        $this->logger->debug('Tmf880Controller->deleteSingle：個別削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['createDateTime' => ''];
        $dao = new Tmf880Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・削除処理
        try {
            //・トランザクションテーブルの削除
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                return $dao->deleteSingle($createDateTime);
            }, $dao->getConnectionNo());

            //・使用済みワーク削除
            $dao->deleteWorkData($createDateTime);

            if ($rowCount > 0) {
                //削除成功
                $this->logger->debug('Tmf880Controller->deleteSingle：個別削除処理成功');
                $resultCode = CODE_DELETE_SUCCESSFUL;
            } else {
                $this->logger->debug('Tmf880Controller->deleteSingle：個別削除処理失敗');
                $resultCode = CODE_DELETE_FAILED;
            }
            $resultMessage = $this->getMessage($resultCode);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            if ($resultCode === CODE_DELETE_FAILED) {
                $this->logger->error('Tmf880Controller->deleteSingle：個別削除処理チェックエラー', $e);
            } else {
                $this->logger->error('Tmf880Controller->deleteSingle：個別削除処理エラー', $e);
                $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            }
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 一括更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf880/updateMultiple で呼ばれる。
     */
    public function updateMultiple()
    {
        $this->logger->operation('一括更新処理');
        $this->logger->debug('Tmf880Controller->updateMultiple：一括更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['createDateTime' => ''];
        $dao = new Tmf880Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->updateMultiple($createDateTime, $updateDateTime);
            }, $dao->getConnectionNo());

            //・使用済みワーク削除
            $dao->deleteWorkData($createDateTime);

            if ($rowCount > 0) {
                //更新成功
                $this->logger->debug('Tmf880Controller->updateMultiple：一括更新処理成功');
                $resultCode = CODE_UPDATE_SUCCESSFUL;
            } else {
                $this->logger->debug('Tmf880Controller->updateMultiple：一括更新処理失敗');
                $resultCode = CODE_UPDATE_FAILED;
            }
            $resultMessage = $this->getMessage($resultCode);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            if ($resultCode === CODE_UPDATE_FAILED) {
                $this->logger->error('Tmf880Controller->updateMultiple：一括更新処理チェックエラー', $e);
            } else {
                $this->logger->error('Tmf880Controller->updateMultiple：一括更新処理エラー', $e);
                $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            }
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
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
     * 企業店舗選択の返却。
     *
     * ※M_企業仕入先を参照。
     *
     * @return string 企業店舗選択。
     * @see BaseAspitFoodController
     */
    public function getKigyoTenpo(): string
    {
        return KigyoTenpoSelection::KIGYO_SHIIRESAKI;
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
            $this->baseDate = date_create_immutable()->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }

    //endregion
}
