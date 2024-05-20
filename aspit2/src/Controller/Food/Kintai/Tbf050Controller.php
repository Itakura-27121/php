<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Dao\Food\Hacchu\HacchuDao;
use App\Common\Dao\Food\Kintai\KintaiDao;
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Dao\Food\Kintai\TankaTimeConfigDao;
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\Kintai\KintaiCommonResultCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\Food\Kintai\KintaiCommonResult;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Item\Food\Kintai\PersonalCostCriteria;
use App\Common\Item\Food\Master\ShainMaster;
use App\Common\Utility\AspitPath;
use App\Common\Utility\datetimeUtility;
use App\Common\Utility\Food\GetsudoTrait;
use App\Controller\Food\Api\Dao\SelectboxBushoDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\Tbf010Dao;
use App\Controller\Food\Kintai\Dao\Tbf050Dao;
use Exception;


/**
 * 「勤怠入力」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kintai/tbf050/ と対応。
 *
 * @category Controller
 * @version  Rev 18.2.15  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 * @version  Rev 18.11.16 No.17_088 勤怠大改修PJ_2次 ページ機能追加 by 岩武
 * @version  Rev 19.1.11  No.17_089 勤怠大改修PJ_3次 明細背景色変更 by 岩武
 * @version  Rev 20.3.23  【保守対応】No.120 勤怠の確認処理をしているが勤怠入力ができてしまう(help-5398) by 吉村み
 * @version  Rev 20.5.12  No.112 テストデータ作成自動化 by 松尾
 * @version  Rev 20.6.29  【保守対応】勤怠入力タイムアウトエラー(help-5725) by tamura
 * @version  Rev 20.8.17  【保守対応】勤怠入力がエラーになって開けない(help-5878) by tamura
 * @version  Rev 20.8.26  【保守対応】反映されている交通費がおかしい(help-5805) by 西野
 * @version  Rev 20.8.27  No.152 PHPバージョンアップ（s-1065） by 髙橋
 * @version  Rev 21.9.29  No.243 勤怠シフトアプリ by 川上
 * @version  Rev 22.7.7   V2A9-301 iOS15・iPadOS15対応(s-1139) by中間
 * @version  Rev 23.8.28  V2A9-443 勤務設定時間単位の細分化（s-1174） by 吉村
 * @version  Rev 23.9.29  V2A9-854 自店交通費の仕様改修（s-1216） by 吉村
 * @version  Rev 24.3.12  V2A9-878 勤怠締店舗確認済時の勤怠データ再計算の仕様変更（s-1273）  by 山下
 * @version  Rev 24.5.15  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 松本
 */
class Tbf050Controller extends BaseAspitKintaiController
{
    /** 画面Revision。 */
    const REVISION = '24.5.15';
    /** 表示件数初期値。 */
    const SEARCHED_RECORD_LIMIT_OVER = 1000;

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
        if ($this->isPopupRequest()) {
            //「popup=1」が指定された場合、ポップアップ画面として扱う
            $this->setIsPopup();
        }
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf050/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('勤怠入力画面初期表示');
        $this->logger->debug('Tbf050Controller->index：検索画面：' . var_export($this->request->getData(), TRUE));
        //業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(2002, 0);

        //変数初期化処理
        $minYear = date_create('now')->modify('-2 year')->format('Y');
        $maxYear = date_create('now')->modify('+1 year')->format('Y');
        $dao = new Tbf050Dao($this);
        $KintaiMasterDao = new KintaiMasterDao($this);
        $selectboxTenpoDao = new SelectboxTenpoDao($this);
        $requestData = $this->request->getData() + [
                'moveFrom'     => '', //遷移元プログラムID
                'criteriaJson' => '', //戻る遷移用の情報
            ];

        //[M_勤怠基本]データ取得
        $this->logger->debug('Tbf050Controller->index：[M_勤怠基本]データ取得');
        $kintaiBase = $dao->selectExistKintaiMaster($this->getWorkComCode());
        if (!$kintaiBase) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
            return;
        }

        //[M_勤怠基本]から勤怠申請使用フラグ,勤怠シフトアプリ使用フラグ取得
        $KintaiShinseiAndKintaiAppUseFlag = $dao->selectKintaiShinseiAndKintaiAppUseFlag($this->getWorkComCode());

        //[TMP_店舗別勤怠基本]データ作成(全店舗分)
        $this->logger->debug('Tbf050Controller->index：[TMP_店舗別勤怠基本]データ作成(全店舗分)');
        $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'kigyoCode' => $this->getWorkComCode()];
        $temp = $selectboxTenpoDao->selectList($criteria);
        $tenpoCodeArray = array();
        $tenpoCodeArray[] = '0'; //0は企業設定
        foreach ($temp as $key => $row) {
            $tenpoCodeArray[] = $row['code'];
        }
        $KintaiMasterDao->selectTmpKintaiMaster($this->getWorkComCode(), $tenpoCodeArray);

        //[TMP_店舗別勤怠基本]データ取得
        $this->logger->debug('Tbf050Controller->index：[TMP_店舗別勤怠基本]データ取得');
        $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($this->getWorkComCode(), ['0' => $this->getWorkBrcCode()]);
        $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $this->getWorkBrcCode());
        $bushoKanriUnit = $kintaiMaster_tenpo->getByColName('部署管理単位');
        $dateChangeTime = $kintaiMaster_tenpo->getByColName('日付切替時刻');
        $dateChangeKubun = $kintaiMaster_tenpo->getByColName('日付切替区分');
        $shimeDay = $kintaiMaster_tenpo->getByColName('締日');
        $getsudoFlg = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞ');

        //日付切替時刻・区分から基準日を算出
        if ($dateChangeTime === '00:00') {
            $defaultDate = date_create('now')->format('Y/m/d');
        } else {
            if ($dateChangeKubun === '0') {
                if (date_create('now')->format('H:i') < $dateChangeTime) {
                    $defaultDate = date_create('now')->modify('-1 day')->format('Y/m/d');
                } else {
                    $defaultDate = date_create('now')->format('Y/m/d');
                }
            } else {
                if (date_create('now')->format('H:i') < $dateChangeTime) {
                    $defaultDate = date_create('now')->format('Y/m/d');
                } else {
                    $defaultDate = date_create('now')->modify('+1 day')->format('Y/m/d');
                }
            }
        }

        //各種日付の設定
        $defaultGetsudo = $this->getGetsudo($defaultDate, $shimeDay, $getsudoFlg);
        $defaultDatePrev = date_create($defaultDate)->modify('-1 day')->format('Y/m/d');
        $defaultDate3MonthsLater = date_create($defaultDate)->modify('3 month')->format('Y/m/d');
        $searchFormData = [
            'targetDateFrom'      => $defaultDate,
            'targetDateTo'        => $defaultDate,
            'targetYm'            => $defaultGetsudo,
            'employeeCode'        => '',
            'displayEmployeeName' => '',
            'moveFrom'            => '',
            'returnToTbr020'      => false,
            'returnToTbf080'      => false,
        ];

        //[M_店舗]データ取得
        $this->logger->debug('Tbf050Controller->index：[M_店舗]データ取得');
        $isTenpoCheck = $dao->isDisplayTenpoCheck($this->getFCMode(), $this->isTenpo());

        //必須マスタ存在チェック
        $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
        if ($this->getFCMode() == FcMode::FC_SEE || $this->getFCMode() == FcMode::FC_SER) {
            //企業リストの存在チェック
            $selectboxKigyoDao = new SelectboxKigyoDao($this);
            if (!$selectboxKigyoDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            }
        }
        //店舗リストの存在チェック
        $selectboxTenpoDao = new SelectboxTenpoDao($this);
        if (!$selectboxTenpoDao->selectExistList($criteria)) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
            return;
        }
        //部署リストの存在チェック
        $selectboxBushoDao = new SelectboxBushoDao($this);
        if (!$selectboxBushoDao->selectExistList($criteria)) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '部署'));
            return;
        }

        switch ($requestData['moveFrom']) {
            case 'pageMoveTBR020':
                // 勤怠一覧表からの遷移－＞初期表示時に検索する
                $searchFormData['returnToTbr020'] = true;
                $searchFormData['criteriaJson'] = $requestData['criteriaJson'];
                $searchFormData['moveFrom'] = $requestData['moveFrom'];
                break;
            case 'pageMoveTBF080';
                // 勤怠締からの遷移－＞検索条件のセットのみで、初期表示時に検索しない
                $searchFormData['returnToTbf080'] = true;
                $searchFormData['criteriaJson'] = $requestData['criteriaJson'];
                break;
            default:
                // データ引継なし
                break;
        }

        //画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tbf050', 'loadView02');
        $this->addJsUrlParameter('URL_LOAD_VIEW03', 'tbf050', 'loadView03');
        $this->addJsUrlParameter('URL_LOAD_VIEW04', 'tbf050', 'loadView04');
        $this->addJsUrlParameter('URL_UPDATE1', 'tbf050', 'update1');
        $this->addJsUrlParameter('URL_UPDATE2', 'tbf050', 'update2');
        $this->addJsUrlParameter('URL_UPDATE3', 'tbf050', 'update3');
        $this->addJsUrlParameter('URL_UPDATE_FOR_PAGE_MOVE', 'tbf050', 'updateForPageMove');
        $this->addJsUrlParameter('URL_INSERT_VIEW03', 'tbf050', 'insertView03');
        $this->addJsUrlParameter('URL_INSERT_VIEW04', 'tbf050', 'insertView04');
        $this->addJsUrlParameter('URL_GET_LATE_EARLY_HOUR', 'tbf050', 'getLateEarlyHour');
        $this->addJsUrlParameter('URL_GET_OUEN_TRAFFIC_COST', 'tbf050', 'getOuenTrafficCost');
        $this->addJsUrlParameter('URL_GET_KINTAI_ERROR_DATA', 'tbf050', 'getKintaiErrorData');
        $this->addJsUrlParameter('URL_GET_OUEN_COUNT', 'tbf050', 'getOuenCount');
        $this->addJsUrlParameter('URL_GET_SHIFT_DATA', 'tbf050', 'getShiftData');
        $this->addJsUrlParameter('URL_INSERT_REPORT', 'tbr020', 'insertReport');
        $this->addJsUrlParameter('URL_UPDATE_CHECK_REPORT', 'tbr020', 'updateCheckView02');
        $this->addJsNumberParameter('MIN_YEAR', $minYear);
        $this->addJsNumberParameter('MAX_YEAR', $maxYear);
        $this->addJsNumberParameter('SEARCHED_RECORD_LIMIT_OVER', self::SEARCHED_RECORD_LIMIT_OVER);
        $this->addJsStringParameter('DEFAULT_DATE_3MONTHS_LATER', $defaultDate3MonthsLater);
        if (array_key_exists('moveFrom', $requestData)) {
            $this->addJsStringParameter('MOVE_FROM', $requestData['moveFrom']);
        }
        if (array_key_exists('hidSearchCondition', $requestData)) {
            $this->addJsStringParameter('TBR020_SEARCH_CONDITION', $requestData['hidSearchCondition']);
        }
        if (array_key_exists('hidTargetDate', $requestData)) {
            $this->addJsStringParameter('TBR020_TARGET_DATE', $requestData['hidTargetDate']);
        }
        if (array_key_exists('headerKigyoCode', $requestData)) {
            $this->addJsStringParameter('TBR020_HEADER_KIGYO_CODE', $requestData['headerKigyoCode']);
        }
        if (array_key_exists('headerTenpoPkey', $requestData)) {
            $this->addJsStringParameter('TBR020_HEADER_TENPO_PKEY', $requestData['headerTenpoPkey']);
        }
        if (array_key_exists('headerBushoPkey', $requestData)) {
            $this->addJsStringParameter('TBR020_HEADER_BUSHO_PKEY', $requestData['headerBushoPkey']);
        }
        if (array_key_exists('headerEmployeeCode', $requestData)) {
            if ($this->notEmpty($requestData['headerEmployeeCode'])) {
                $this->addJsStringParameter('TBR020_HEADER_EMPLOYEE_CODE', $dao->selectDisplayEmployeeCode($requestData['headerKigyoCode'], substr($requestData['headerEmployeeCode'], 0, 9)));
            } else {
                $this->addJsStringParameter('TBR020_HEADER_EMPLOYEE_CODE', $requestData['headerEmployeeCode']);
            }
        }
        if (array_key_exists('hidMeisaiDakokuDisplay', $requestData)) {
            $this->addJsStringParameter('TBR020_MEISAI_DAKOKU_DISPLAY', $requestData['hidMeisaiDakokuDisplay']);
        }
        if (array_key_exists('targetDateFrom', $requestData)) {
            $this->addJsStringParameter('TBF080_TARGET_DATE_FROM', $requestData['targetDateFrom']);
        }
        if (array_key_exists('targetDateTo', $requestData)) {
            $this->addJsStringParameter('TBF080_TARGET_DATE_TO', $requestData['targetDateTo']);
        }
        if (array_key_exists('kigyoCode', $requestData)) {
            $this->addJsStringParameter('TBF080_KIGYO_CODE', $requestData['kigyoCode']);
        }
        if (array_key_exists('unknown', $requestData)) {
            $this->addJsStringParameter('TBF080_UNKNOWN', $requestData['unknown']);
        }

        //画面固有View変数の初期化
        $this->set(compact('minYear', 'maxYear', 'searchFormData', 'defaultDate', 'defaultGetsudo', 'defaultDatePrev', 'isTenpoCheck', 'bushoKanriUnit', 'KintaiShinseiAndKintaiAppUseFlag'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf050/loadView02 で呼ばれる。
     */
    public function loadView02()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->access('勤怠入力');
        $this->logger->debug('Tbf050Controller->loadView02：明細表示処理：' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'kigyoCode'          => $this->getWorkComCode(),
                'weekdayFlg'         => '0',
                'tankaAmountOfUsage' => '0',
                'countAmountOfUsage' => '0',
                'createDateTime'     => date_create('now')->format('Y/m/d H:i:s'),
                'today'              => '',
                'nengappiF'          => '',
                'nengappiT'          => '',
                'overNight'          => '',
                'errorData'          => '',
                'dakokuDifference'   => '',
                'dakokuNothing'      => '',
                'unknownErrorData'   => '',
                'changeSelect'       => '0',
                'changeTenpo'        => '0',
                'pageMove'           => '0',
            ];
        $dao = new Tbf050Dao($this);
        $hacDao = new HacchuDao($this);
        $selectboxTenpoDao = new SelectboxTenpoDao($this);
        $KintaiMasterDao = new KintaiMasterDao($this);
        $tankaTimeConfigDao = new TankaTimeConfigDao($this);
        $fcmode = $meisaiFormData['fcmode'];
        $meisaiTenpoInfo = array();
        $meisaiTenpoList = array();
        $meisaiBushoList = array();
        $meisaiEmployeeInfo = array();
        $meisaiEmployeeInfoAllTenpo = array();
        $meisaiEmployeeList = array();
        $selectedTenpoCode = '';
        $selectedBushoCode = '';
        $selectedEmployeeCode = '';
        $kintaiResult = array();
        $count = 0;

        try {
            //店舗ログイン時は店舗コードを設定する
            if ($meisaiFormData["isTenpo"] === "1") {
                $meisaiFormData["tenpoPkey"] = sprintf('%08d', $this->getWorkComCode()) . sprintf('%04d', $this->getWorkBrcCode());
            }

            if ($meisaiFormData['changeSelect'] === '0' && $meisaiFormData['pageMove'] === '0') {
                //検索実行時はワークデータを作成する
                if ($this->notempty($meisaiFormData['employeeCode'])) {
                    //表示用社員CDから社員CDを取得
                    $this->logger->debug('Tbf050Controller->loadView02：表示用社員CDから社員CDを取得');
                    $meisaiFormData['employeeCode'] = $dao->selectEmployeeCode($meisaiFormData['kigyoCode'], $meisaiFormData['employeeCode']);
                    if (!$this->notempty($meisaiFormData['employeeCode'])) {
                        $resultCode = CODE_NO_RECORD;
                        //View変数の初期化
                        $this->set(compact('resultCode'));
                        return;
                    }
                }

                //曜日判定(年月日の表示色を変更するため)
                if (date('w', strtotime($meisaiFormData['targetDateFrom'])) === "6") {
                    //土曜日
                    $weekdayFlg = "1";
                } elseif (date('w', strtotime($meisaiFormData['targetDateFrom'])) === "0") {
                    //日曜日
                    $weekdayFlg = "2";
                } else {
                    //土日以外は祝祭日判定
                    if ($hacDao->selectExistPublicHoliday($meisaiFormData['targetDateFrom'])) {
                        $weekdayFlg = "2";
                    } else {
                        $weekdayFlg = "0";
                    }
                }
                $meisaiFormData["weekdayFlg"] = $weekdayFlg;

                //店舗リスト取得
                $this->logger->debug('Tbf050Controller->loadView02：店舗リスト取得');
                $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'kigyoCode' => $meisaiFormData['kigyoCode']];
                $temp = $selectboxTenpoDao->selectList($criteria);
                $tenpoCodeArray = array();
                $tenpoCodeArray[] = '0'; //0は企業設定
                foreach ($temp as $key => $row) {
                    $tenpoCodeArray[] = $row['code'];
                }

                //[TMP_店舗別勤怠基本]データ取得
                $fcTenpoFlg = "0"; //1:FC企業の設定参照必要有
                if ($meisaiFormData['tenpoPkey'] === "0") {
                    $tenpoCode = $meisaiFormData['tenpoPkey'];
                } else {
                    $tenpoCode = ltrim(substr($meisaiFormData['tenpoPkey'], 8, 4), '0');
                }
                $this->logger->debug('Tbf050Controller->loadView02：[TMP_店舗別勤怠基本]データ取得');
                $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($meisaiFormData['kigyoCode'], $tenpoCodeArray);
                $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $tenpoCode);

                //FC企業の設定参照の要否チェック
                if ($meisaiFormData["isTenpo"] !== "1") {
                    foreach ($tenpoCodeArray as $key => $row) {
                        $temp1 = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $row);
                        if ($temp1->getByColName('FC企業CD') !== "0") {
                            $fcTenpoFlg = "1";
                            break;
                        }
                    }
                } else {
                    if ($kintaiMaster_tenpo->getByColName('FC企業CD') !== "0") {
                        $fcTenpoFlg = "1";
                    }
                }

                if (!$kintaiMaster_tenpo) {
                    //[M_勤怠基本]を取得できない場合は終了
                    $resultCode = CODE_NO_RECORD;
                    $this->set(compact('resultCode'));
                    return;
                }

                //[WB_勤怠実績ﾃﾞｰﾀ更新F]を事前削除
                $this->logger->debug('Tbf050Controller->loadView02：[WB_勤怠実績ﾃﾞｰﾀ更新F]を事前削除');
                $dao->deleteWorkForKintaiResultUpdate($meisaiFormData['createDateTime']);

                //当日度を取得
                $meisaiFormData['today'] = $dao->getTodayDate($meisaiFormData['createDateTime'], $kintaiMaster_tenpo->getByColName('日付切替時刻'), $kintaiMaster_tenpo->getByColName('日付切替区分'));

                $count = 0;
                $kintaiResult = "";
                if ($meisaiFormData['searchCondition'] === $dao::SEARCH_NENGAPPI) {
                    //[WB_勤怠実績ﾃﾞｰﾀ更新F]件数取得処理
                    $this->logger->debug('Tbf050Controller->loadView02：[WB_勤怠実績ﾃﾞｰﾀ更新F]件数取得処理(年月日検索)');
                    if ($dao->selectWorkForKintaiResultUpdateCountByNengappi($meisaiFormData, $kintaiMaster_tenpo, $fcTenpoFlg) > self::SEARCHED_RECORD_LIMIT_OVER) {
                        $this->set('resultCode', CODE_SEARCHED_RECORD_LIMIT_OVER);
                        return;
                    }

                    //[TMP_日別店舗別単価時間設定]を登録
                    $tankaTimeConfigDao->selectTmpTankaTimeConfig($meisaiFormData['kigyoCode'], $tenpoCodeArray, date_create($meisaiFormData['targetDateFrom']), date_create($meisaiFormData['targetDateFrom']));

                    //[WB_勤怠実績ﾃﾞｰﾀ更新F]を登録
                    $this->logger->debug('Tbf050Controller->loadView02：[WB_勤怠実績ﾃﾞｰﾀ更新F]を登録(年月日検索)');
                    $count = $this->transaction(function () use ($dao, $meisaiFormData, $kintaiMaster_tenpo, $fcTenpoFlg) {
                        return $dao->registerWorkForKintaiResultUpdateByNengappi($meisaiFormData, $kintaiMaster_tenpo, $fcTenpoFlg);
                    }, $dao->getConnectionNo());
                } elseif ($meisaiFormData['searchCondition'] === $dao::SEARCH_EMPLOYEE) {
                    //従業員指定検索の対象者リストを取得
                    $this->logger->debug('Tbf050Controller->loadView02：従業員指定検索の対象者リストを取得');
                    $employeeList = $dao->selectEmployeeListForEmployeeSearch($meisaiFormData['kigyoCode'], ($meisaiFormData['tenpoPkey'] === '0') ? '0' : substr($meisaiFormData['tenpoPkey'], 8, 4),
                        $meisaiFormData['bushoPkey'], $meisaiFormData['employeeKubun'], $meisaiFormData['employeeCode'], $meisaiFormData['targetYm']);

                    foreach ($employeeList as $key => $row) {
                        $employeeCode = $row['社員CD'];
                        //[M_社員]のレコードを取得
                        $this->logger->debug('Tbf050Controller->loadView02：[M_社員]データ取得');
                        $employeeConfig = $dao->selectEmployeeConfig($meisaiFormData['kigyoCode'], $employeeCode);
                        if ($employeeConfig) {
                            if ($meisaiFormData['isTenpo'] !== "1" || $employeeConfig['社員区分'] !== "0" || $kintaiMaster_tenpo->getByColName('勤怠修正区分') !== "1") {
                                //1.月度開始日/月度終了日を取得
                                $getsudo = $this->getGetsudoDate($meisaiFormData['targetYm'], $employeeConfig['締日'], $employeeConfig['月度ﾌﾗｸﾞ']);
                                $getsudoF = $getsudo['from'];
                                $getsudoT = $getsudo['to'];
                                //2.検索開始日、検索終了日に月度開始日、月度終了日をセット
                                $searchDateF = $getsudoF;
                                $searchDateT = $getsudoT;
                                //3.3か月後の月度終了日より対象月度の終了日が大きい場合、3か月後の月度終了日を検索終了日とする
                                $getsudo3MonthsLater = $this->getGetsudoDateByDate(date_create($meisaiFormData['today'])->modify('3 month')->format('Y/m/d'), $employeeConfig['締日']);
                                if ($getsudo3MonthsLater['to'] < $getsudoT) {
                                    $searchDateT = $getsudo3MonthsLater['to'];
                                }
                                //4.本部・店舗ログイン時かつ店舗選択有りの場合、新店舗開始日を考慮する
                                if ($meisaiFormData['fcmode'] === "0" && $meisaiFormData['tenpoPkey'] !== "0") {
                                    if ($employeeConfig['店舗CD'] === substr($meisaiFormData['tenpoPkey'], 8, 4) && $employeeConfig['店舗CD'] !== $employeeConfig['新店舗CD']) {
                                        //旧店舗CDが選択店舗で、新店舗開始日+7日が月度終了日より小さい場合は、終了日を新店舗開始日+6日に置き換える
                                        if ($employeeConfig['新店舗開始日'] !== '9999/99/99') {
                                            if ($searchDateT >= date_create($employeeConfig['新店舗開始日'])->modify('+7 day')->format('Y/m/d')) {
                                                $searchDateT = date_create($employeeConfig['新店舗開始日'])->modify('+6 day')->format('Y/m/d');
                                            }
                                        }
                                    } elseif ($employeeConfig['新店舗CD'] === substr($meisaiFormData['tenpoPkey'], 8, 4) && $employeeConfig['店舗CD'] !== $employeeConfig['新店舗CD']) {
                                        //新店舗CDが選択店舗で、新店舗開始日-7日が月度開始日より大きい場合は、開始日を新店舗開始日-7日に置き換える
                                        if ($searchDateF < date_create($employeeConfig['新店舗開始日'])->modify('-7 day')->format('Y/m/d')) {
                                            $searchDateF = date_create($employeeConfig['新店舗開始日'])->modify('-7 day')->format('Y/m/d');
                                        }
                                    }
                                }
                                //5.入退社日を考慮する
                                if ($employeeConfig['入社年月日'] !== "") {
                                    $entryDate = date_create($employeeConfig['入社年月日'])->modify(-1 * $employeeConfig['入社前猶予期間'] . ' day')->format('Y/m/d');
                                    if ($entryDate > $searchDateF) {
                                        $searchDateF = $entryDate;
                                    }
                                }
                                if ($employeeConfig['退社年月日'] !== "" && $employeeConfig['退社年月日'] !== "9999/99/99") {
                                    $leaveDate = date_create($employeeConfig['退社年月日'])->modify($employeeConfig['退社後猶予期間'] . ' day')->format('Y/m/d');
                                    if ($leaveDate < $searchDateT) {
                                        $searchDateT = $leaveDate;
                                    }
                                }

                                //開始日と終了日を設定
                                $meisaiFormData['nengappiF'] = $searchDateF;
                                $meisaiFormData['nengappiT'] = $searchDateT;

                                if ($searchDateF <= $searchDateT) {
                                    //[TMP_日別店舗別単価時間設定]を登録
                                    $tankaTimeConfigDao->selectTmpTankaTimeConfig($meisaiFormData['kigyoCode'], $tenpoCodeArray, date_create($searchDateF), date_create($searchDateT));

                                    //[WB_勤怠実績ﾃﾞｰﾀ更新F]を登録
                                    $this->logger->debug('Tbf050Controller->loadView02：[WB_勤怠実績ﾃﾞｰﾀ更新F]を登録(従業員検索)');
                                    $count += $this->transaction(function () use ($dao, $meisaiFormData, $employeeConfig, $employeeCode) {
                                        return $dao->registerWorkForKintaiResultUpdateByEmployee($meisaiFormData, $employeeConfig, $employeeCode);
                                    }, $dao->getConnectionNo());
                                }
                            }
                        }
                    }
                } else {
                    $meisaiFormData['nengappiF'] = date_create($meisaiFormData['targetDateFrom'])->format('Y/m/d');
                    $meisaiFormData['nengappiT'] = date_create($meisaiFormData['targetDateTo'])->format('Y/m/d');

                    //選択された検索条件を配列に格納
                    $searchCondition = array();
                    if ($meisaiFormData['overNight']) {
                        $searchCondition[] = $dao::SEARCH_DATE_PERIOD_OVERNIGHT;
                    }
                    if ($meisaiFormData['errorData']) {
                        $searchCondition[] = $dao::SEARCH_DATE_PERIOD_ERROR_DATA;
                    }
                    if ($meisaiFormData['dakokuDifference']) {
                        $searchCondition[] = $dao::SEARCH_DATE_PERIOD_DAKOKU_DIFFERENCE;
                    }
                    if ($meisaiFormData['dakokuNothing']) {
                        $searchCondition[] = $dao::SEARCH_DATE_PERIOD_DAKOKU_NOTHING;
                    }
                    if ($meisaiFormData['unknownErrorData']) {
                        $searchCondition[] = $dao::SEARCH_DATE_PERIOD_UNKNOWN_ERROR_DATA;
                    }

                    //[WB_勤怠実績ﾃﾞｰﾀ更新F]件数取得処理
                    $this->logger->debug('Tbf050Controller->loadView02：[WB_勤怠実績ﾃﾞｰﾀ更新F]件数取得処理(エラーデータ等検索)');
                    foreach ($searchCondition as $row) {
                        $count += $dao->selectWorkForKintaiResultUpdateCountByErrorData($meisaiFormData, $kintaiMaster_tenpo, $fcTenpoFlg, '0', $row);
                        $count += $dao->selectWorkForKintaiResultUpdateCountByErrorData($meisaiFormData, $kintaiMaster_tenpo, $fcTenpoFlg, '1', $row);
                    }
                    if ($count > self::SEARCHED_RECORD_LIMIT_OVER) {
                        $this->set('resultCode', CODE_SEARCHED_RECORD_LIMIT_OVER);
                        return;
                    }

                    //[TMP_日別店舗別単価時間設定]を登録
                    $tankaTimeConfigDao->selectTmpTankaTimeConfig($meisaiFormData['kigyoCode'], $tenpoCodeArray, date_create($meisaiFormData['nengappiF']), date_create($meisaiFormData['nengappiT']));

                    //[WB_勤怠実績ﾃﾞｰﾀ更新F]を登録
                    $this->logger->debug('Tbf050Controller->loadView02：[WB_勤怠実績ﾃﾞｰﾀ更新F]を登録(エラーデータ等検索)');
                    $count = $this->transaction(function () use ($dao, $meisaiFormData, $kintaiMaster_tenpo, $fcTenpoFlg, $searchCondition) {
                        return $dao->registerWorkForKintaiResultUpdateByErrorData($meisaiFormData, $kintaiMaster_tenpo, $fcTenpoFlg, $searchCondition);
                    }, $dao->getConnectionNo());
                }
            }

            if ($count > 0 || $meisaiFormData['changeSelect'] === '1' || $meisaiFormData['pageMove'] === '1') {
                //明細ヘッダの検索条件選択時はワークデータ作成後の処理を行う
                if ($meisaiFormData['searchCondition'] !== $dao::SEARCH_DATE_PERIOD) {
                    if ($meisaiFormData['tenpoPkey'] === '0') {
                        //対象店舗情報を取得
                        $this->logger->debug('Tbf050Controller->loadView02：対象店舗情報を取得');
                        $meisaiTenpoInfo = $dao->selectTenpoInfoFromWork($meisaiFormData['createDateTime']);
                        //明細ヘッダのセレクト用配列を作成
                        foreach ($meisaiTenpoInfo as $key => $row) {
                            $meisaiTenpoList[$row['店舗CD']] = $row['店舗名称'];
                        }
                        if ($meisaiFormData['changeSelect'] === '1' && $meisaiFormData['pageMove'] === '0') {
                            //店舗名セレクト変更時
                            $selectedTenpoCode = $meisaiFormData['headerTenpoCode'];

                            //ページ番号取得(日付指定)
                            if ($meisaiFormData['searchCondition'] === $dao::SEARCH_NENGAPPI) {
                                foreach ($meisaiTenpoInfo as $key => $row) {
                                    if ($row['店舗CD'] === $selectedTenpoCode) {
                                        $meisaiFormData['pageNumber'] = $key + 1;
                                        break;
                                    }
                                }
                            }
                        } elseif ($meisaiFormData['changeSelect'] === '0' && $meisaiFormData['pageMove'] === '1' && $meisaiFormData['searchCondition'] === $dao::SEARCH_NENGAPPI) {
                            //ページ遷移時
                            $selectedTenpoCode = $meisaiTenpoInfo[$meisaiFormData['pageNumber'] - 1]['店舗CD'];
                        } else {
                            //初回検索時
                            $selectedTenpoCode = $meisaiTenpoInfo[0]['店舗CD'];
                        }
                    } else {
                        $selectedTenpoCode = substr($meisaiFormData['tenpoPkey'], 8, 4);
                    }
                }

                if ($meisaiFormData['searchCondition'] === $dao::SEARCH_NENGAPPI) {
                    if ($meisaiFormData['bushoPkey'] === '0') {
                        if ($meisaiFormData['changeTenpo'] === '1' && $meisaiFormData['pageMove'] === '0') {
                            //店舗名セレクト変更時
                            $meisaiTenpoCode = $meisaiFormData['headerTenpoCode'];
                        } elseif ($meisaiFormData['changeSelect'] === '1' && $meisaiFormData['changeTenpo'] === '0' && $meisaiFormData['pageMove'] === '0') {
                            //部署名セレクト変更時
                            if ($this->notEmpty($meisaiFormData['headerTenpoCode'])) {
                                $meisaiTenpoCode = $meisaiFormData['headerTenpoCode'];
                            } else {
                                if ($meisaiFormData["isTenpo"] === "1") {
                                    $meisaiTenpoCode = $this->getWorkBrcCode();
                                } else {
                                    $meisaiTenpoCode = substr($meisaiFormData['hidTenpoPkey'], 8, 4);
                                }
                            }
                        } elseif ($meisaiFormData['changeSelect'] === '0' && $meisaiFormData['pageMove'] === '1') {
                            //ページ遷移時
                            $meisaiTenpoCode = $meisaiTenpoInfo[$meisaiFormData['pageNumber'] - 1]['店舗CD'];
                        } else {
                            if ($meisaiFormData['tenpoPkey'] === '0') {
                                $meisaiTenpoCode = $meisaiTenpoInfo[0]['店舗CD'];
                            } else {
                                $meisaiTenpoCode = substr($meisaiFormData['tenpoPkey'], 8, 4);
                            }
                        }
                        //対象部署情報を取得
                        $this->logger->debug('Tbf050Controller->loadView02：対象部署情報を取得');
                        $meisaiBushoList = $dao->selectBushoInfoFromWork($meisaiFormData['createDateTime'], $meisaiTenpoCode);
                        $meisaiBushoList = ['0' => '全ての部署'] + $meisaiBushoList;
                        if ($meisaiFormData['changeSelect'] === '1') {
                            if ($meisaiFormData['changeTenpo'] === '0') {
                                $selectedBushoCode = $meisaiFormData['headerBushoCode'];
                            } else {
                                $selectedBushoCode = '';
                            }
                        }
                    } else {
                        $selectedBushoCode = $meisaiFormData['bushoPkey'];
                    }
                }

                if ($meisaiFormData['searchCondition'] === $dao::SEARCH_EMPLOYEE) {
                    if (!$this->notEmpty($meisaiFormData['employeeCode'])) {
                        //全ての店舗を指定の場合は、全店舗の従業員情報を取得
                        if ($meisaiFormData['tenpoPkey'] === '0') {
                            $meisaiEmployeeInfoAllTenpo = $dao->selectEmployeeInfoFromWork($meisaiFormData['createDateTime'], '');
                        }
                        if ($meisaiFormData['changeSelect'] === '1') {
                            if ($this->notEmpty($meisaiFormData['headerTenpoCode'])) {
                                $meisaiTenpoCode = $meisaiFormData['headerTenpoCode'];
                            } else {
                                $meisaiTenpoCode = substr($meisaiFormData['hidTenpoPkey'], 8, 4);
                            }
                        } else {
                            if ($meisaiFormData['tenpoPkey'] === '0') {
                                if ($meisaiFormData['pageMove'] === '1') {
                                    $meisaiTenpoCode = $meisaiEmployeeInfoAllTenpo[$meisaiFormData['pageNumber'] - 1]['店舗CD'];
                                } else {
                                    $meisaiTenpoCode = $meisaiTenpoInfo[0]['店舗CD'];
                                }
                            } else {
                                $meisaiTenpoCode = substr($meisaiFormData['tenpoPkey'], 8, 4);
                            }
                        }
                        //対象従業員情報を取得
                        $this->logger->debug('Tbf050Controller->loadView02：対象従業員情報を取得');
                        $meisaiEmployeeInfo = $dao->selectEmployeeInfoFromWork($meisaiFormData['createDateTime'], $meisaiTenpoCode);
                        //明細ヘッダのセレクト用配列を作成
                        foreach ($meisaiEmployeeInfo as $key => $row) {
                            $meisaiEmployeeList[$row['社員CD']] = '(' . $row['表示用社員CD'] . ')' . $row['氏名'];
                        }
                        if ($meisaiFormData['changeSelect'] === '0' && $meisaiFormData['pageMove'] === '0') {
                            //初回検索時
                            $selectedEmployeeCode = $meisaiEmployeeInfo[0]['社員CD'];
                        } elseif ($meisaiFormData['changeSelect'] === '0' && $meisaiFormData['pageMove'] === '1') {
                            //ページ遷移時
                            if ($meisaiFormData['tenpoPkey'] === '0') {
                                $selectedTenpoCode = $meisaiEmployeeInfoAllTenpo[$meisaiFormData['pageNumber'] - 1]['店舗CD'];
                                $selectedEmployeeCode = $meisaiEmployeeInfoAllTenpo[$meisaiFormData['pageNumber'] - 1]['社員CD'];
                            } else {
                                $selectedTenpoCode = $meisaiEmployeeInfo[$meisaiFormData['pageNumber'] - 1]['店舗CD'];
                                $selectedEmployeeCode = $meisaiEmployeeInfo[$meisaiFormData['pageNumber'] - 1]['社員CD'];
                            }
                        } else {
                            if ($meisaiFormData['changeTenpo'] === '0') {
                                //従業員セレクト変更時
                                $selectedEmployeeCode = $meisaiFormData['headerEmployeeCode'];
                            } else {
                                //店舗名セレクト変更時
                                $selectedEmployeeCode = $meisaiEmployeeInfo[0]['社員CD'];
                            }
                            //ページ番号取得(従業員指定)
                            if ($meisaiFormData['tenpoPkey'] === '0') {
                                foreach ($meisaiEmployeeInfoAllTenpo as $key => $row) {
                                    if ($row['社員CD'] === $selectedEmployeeCode) {
                                        $meisaiFormData['pageNumber'] = $key + 1;
                                        break;
                                    }
                                }
                            } else {
                                foreach ($meisaiEmployeeInfo as $key => $row) {
                                    if ($row['社員CD'] === $selectedEmployeeCode) {
                                        $meisaiFormData['pageNumber'] = $key + 1;
                                        break;
                                    }
                                }
                            }
                        }
                    } else {
                        if ($meisaiFormData['changeSelect'] !== '0' || $meisaiFormData['pageMove'] !== '0') {
                            //ページ遷移の場合は表示用社員CDから社員CDを取得
                            $this->logger->debug('Tbf050Controller->loadView02：表示用社員CDから社員CDを取得');
                            $meisaiFormData['employeeCode'] = $dao->selectEmployeeCode($meisaiFormData['kigyoCode'], $meisaiFormData['employeeCode']);
                        }

                        //対象従業員氏名を取得
                        $this->logger->debug('Tbf050Controller->loadView02：対象従業員氏名を取得');
                        $meisaiFormData['selectedEmployeeName'] = $dao->selectEmployeeName($meisaiFormData['kigyoCode'], $meisaiFormData['employeeCode']);
                        $selectedEmployeeCode = $meisaiFormData['employeeCode'];
                    }
                    //[M_社員]のレコードを取得
                    $this->logger->debug('Tbf050Controller->loadView02：[M_社員]データ取得');
                    $employeeInfo = $dao->selectEmployeeInfoInterim($meisaiFormData['kigyoCode'], $selectedEmployeeCode, $meisaiFormData['employeeKubun']);
                }

                //[WB_勤怠実績ﾃﾞｰﾀ更新F]のレコードを取得
                $this->logger->debug('Tbf050Controller->loadView02：[WB_勤怠実績ﾃﾞｰﾀ更新F]のレコードを取得');
                $kintaiResult = $dao->selectWorkForKintaiResultUpdate($meisaiFormData, $selectedTenpoCode, $selectedBushoCode, $selectedEmployeeCode);
                //ヘッダ集計情報をセット
                $kintaiSummary = $kintaiResult[0];

                //単価時間帯使用数とカウント使用数を取得
                $this->logger->debug('Tbf050Controller->loadView02：単価時間帯使用数とカウント使用数を取得');
                if ($selectedTenpoCode !== '') {
                    $tenpoCode = $selectedTenpoCode;
                } else {
                    if ($meisaiFormData['tenpoPkey'] !== '0') {
                        $tenpoCode = substr($meisaiFormData['tenpoPkey'], 8, 4);
                    } else {
                        $tenpoCode = '0';
                    }
                }
                $numberOfUse = $dao->selectNumberOfUse($meisaiFormData['kigyoCode'], $tenpoCode);
                $tankaNumber = $numberOfUse['単価時間帯使用数'];
                $countNumber = $numberOfUse['カウント使用数'];

                //単価時間帯名称とカウント名称を取得
                $this->logger->debug('Tbf050Controller->loadView02：単価時間帯名称とカウント名称を取得');
                $userDefinedName = $dao->selectUserDefinedName($meisaiFormData['kigyoCode'], $tenpoCode);
                if (count($userDefinedName) === 1) {
                    //全ての店舗の名称が一致する場合(店舗選択時)
                    $tankaNameForHeader = [
                        '単価時間帯1名称' => $userDefinedName[0]['単価時間帯1名称ヘッダ'],
                        '単価時間帯2名称' => $userDefinedName[0]['単価時間帯2名称ヘッダ'],
                        '単価時間帯3名称' => $userDefinedName[0]['単価時間帯3名称ヘッダ'],
                        '単価時間帯4名称' => $userDefinedName[0]['単価時間帯4名称ヘッダ'],
                    ];
                    $tankaName = [
                        '単価時間帯1名称' => $userDefinedName[0]['単価時間帯1名称'],
                        '単価時間帯2名称' => $userDefinedName[0]['単価時間帯2名称'],
                        '単価時間帯3名称' => $userDefinedName[0]['単価時間帯3名称'],
                        '単価時間帯4名称' => $userDefinedName[0]['単価時間帯4名称'],
                    ];
                    $countName = [
                        'ｶｳﾝﾄ1名称' => $userDefinedName[0]['ｶｳﾝﾄ1名称'],
                        'ｶｳﾝﾄ2名称' => $userDefinedName[0]['ｶｳﾝﾄ2名称'],
                        'ｶｳﾝﾄ3名称' => $userDefinedName[0]['ｶｳﾝﾄ3名称'],
                        'ｶｳﾝﾄ4名称' => $userDefinedName[0]['ｶｳﾝﾄ4名称'],
                        'ｶｳﾝﾄ5名称' => $userDefinedName[0]['ｶｳﾝﾄ5名称'],
                    ];
                } else {
                    //名称が複数ある場合(店舗未選択時)
                    $tankaNameForHeader = [
                        '単価時間帯1名称' => '単価時間１',
                        '単価時間帯2名称' => '単価時間２',
                        '単価時間帯3名称' => '単価時間３',
                        '単価時間帯4名称' => '単価時間４',
                    ];
                    $tankaName = [
                        '単価時間帯1名称' => '１',
                        '単価時間帯2名称' => '２',
                        '単価時間帯3名称' => '３',
                        '単価時間帯4名称' => '４',
                    ];
                    $countName = [
                        'ｶｳﾝﾄ1名称' => 'カウント1',
                        'ｶｳﾝﾄ2名称' => 'カウント2',
                        'ｶｳﾝﾄ3名称' => 'カウント3',
                        'ｶｳﾝﾄ4名称' => 'カウント4',
                        'ｶｳﾝﾄ5名称' => 'カウント5',
                    ];
                }

                //[M_勤怠基本勤務区分設定]のレコードを取得
                //※有休有無、半休有無それぞれ取得すること
                //※さらに↑それぞれについて種別:出勤の有無で取得すること
                $this->logger->debug('Tbf050Controller->loadView02：[M_勤怠基本勤務区分設定]データ取得');
                $workKubun = [
                    '0' => $dao->selectWorkKubunInfo('1', '0', $meisaiFormData['kigyoCode']),
                    '1' => $dao->selectWorkKubunInfo('1', '1', $meisaiFormData['kigyoCode'])
                ];
                $workKubunWithoutHalfDay = [
                    '0' => $dao->selectWorkKubunInfo('0', '0', $meisaiFormData['kigyoCode']),
                    '1' => $dao->selectWorkKubunInfo('0', '1', $meisaiFormData['kigyoCode'])
                ];
                //有休無、半休有
                $workKubunFc0 = [
                    '0' => $dao->selectWorkKubunInfoFc('0', '1', '0', $meisaiFormData['createDateTime']),
                    '1' => $dao->selectWorkKubunInfoFc('0', '1', '1', $meisaiFormData['createDateTime'])
                ];
                //有休有、半休有
                $workKubunFc1 = [
                    '0' => $dao->selectWorkKubunInfoFc('1', '1', '0', $meisaiFormData['createDateTime']),
                    '1' => $dao->selectWorkKubunInfoFc('1', '1', '1', $meisaiFormData['createDateTime'])
                ];
                //有休無、半休無
                $workKubunFcWithoutHalfDay0 = [
                    '0' => $dao->selectWorkKubunInfoFc('0', '0', '0', $meisaiFormData['createDateTime']),
                    '1' => $dao->selectWorkKubunInfoFc('0', '0', '1', $meisaiFormData['createDateTime'])
                ];
                //有休有、半休無
                $workKubunFcWithoutHalfDay1 = [
                    '0' => $dao->selectWorkKubunInfoFc('1', '0', '0', $meisaiFormData['createDateTime']),
                    '1' => $dao->selectWorkKubunInfoFc('1', '0', '1', $meisaiFormData['createDateTime'])
                ];
            }

            if ($meisaiFormData['searchCondition'] === $dao::SEARCH_NENGAPPI) {
                $pageNumber = $meisaiFormData['pageNumber'];
                $totalPageNumber = count($meisaiTenpoInfo);
            } elseif ($meisaiFormData['searchCondition'] === $dao::SEARCH_EMPLOYEE) {
                $pageNumber = $meisaiFormData['pageNumber'];
                if ($meisaiFormData['tenpoPkey'] === '0') {
                    $totalPageNumber = count($meisaiEmployeeInfoAllTenpo);
                } else {
                    $totalPageNumber = count($meisaiEmployeeInfo);
                }
            } else {
                $pageNumber = 0;
            }

            if ($kintaiResult) {
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf050Controller->loadView02：勤怠明細データ取得失敗：' . strval($e));
        }

        //View変数の初期化
        $this->set(compact('kintaiResult', 'resultCode', 'meisaiFormData', 'workKubun', 'workKubunWithoutHalfDay', 'workKubunFc0', 'workKubunFc1', 'workKubunFcWithoutHalfDay0', 'workKubunFcWithoutHalfDay1', 'tankaNameForHeader', 'tankaName', 'countName', 'employeeInfo', 'kintaiSummary',
            'fcmode', 'tankaNumber', 'countNumber', 'meisaiTenpoList', 'meisaiBushoList', 'meisaiEmployeeList', 'selectedTenpoCode', 'selectedBushoCode', 'selectedEmployeeCode',
            'pageNumber', 'totalPageNumber'));

        $this->logger->accessSuccess('勤怠入力');
    }

    /**
     * 勤怠詳細レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf050/loadView03 で呼ばれる。
     */
    public function loadView03()
    {
        $this->logger->operation('勤怠詳細レイヤ表示');
        $this->logger->debug('Tbf050Controller->loadView03：勤怠詳細レイヤ表示処理：' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $meisaiFormData = $this->request->getData();
        $inputControl = $meisaiFormData['hidSelectedInputControl'];
        $dao = new Tbf050Dao($this);
        $ouenDao = new Tbf010Dao($this);
        $KintaiMasterDao = new KintaiMasterDao($this);
        $fcmode = $meisaiFormData['fcmode'];

        try {
            //[WB_勤怠実績ﾃﾞｰﾀ更新F]のレコードを取得
            $this->logger->debug('Tbf050Controller->loadView03：[WB_勤怠実績ﾃﾞｰﾀ更新F]のレコードを取得');
            $kintaiDetail = $dao->selectKintaiDetailInfo($meisaiFormData);
            if ($kintaiDetail) {
                if ($kintaiDetail[0]['応援区分'] === ShainMaster::OUEN_KUBUN_POSSIBLE) {
                    //応援区分：有
                    //応援先店舗リストを取得する
                    $this->logger->debug('Tbf050Controller->loadView03：応援先店舗リストを取得する');
                    $ouenSakiTenpoList = $ouenDao->selectOuenSakiTenpoList($meisaiFormData['hidKigyoCode'], $meisaiFormData['hidSelectedEmployeeCode'], $meisaiFormData['fcmode'], $this->getBaseDate(), $meisaiFormData['hidSelectedTargetDate']);
                    $ouenSakiTenpoList = ['0' => ''] + $ouenSakiTenpoList;
                    if (!array_key_exists((int)$kintaiDetail[0]['店舗CD'], $ouenSakiTenpoList)) {
                        //所属店舗がリストに存在しない場合、追加する
                        $ouenSakiTenpoList = $ouenSakiTenpoList + [(int)$kintaiDetail[0]['店舗CD'] => $kintaiDetail[0]['店舗名称']];
                    }
                    foreach ($kintaiDetail as $key => $row) {
                        if (!array_key_exists((int)$row['応援先店舗CD'], $ouenSakiTenpoList)) {
                            //応援データの応援先店舗がリストに存在しない場合、追加する
                            $ouenSakiTenpoList = $ouenSakiTenpoList + [(int)$row['応援先店舗CD'] => $row['応援店舗名称']];
                        }
                    }
                } else {
                    //応援区分：無
                    //所属店舗のみ
                    $ouenSakiTenpoList = ['0' => ''] + [(int)$kintaiDetail[0]['店舗CD'] => $kintaiDetail[0]['店舗名称']];
                }

                //[TMP_店舗別勤怠基本]データ取得
                $this->logger->debug('Tbf050Controller->loadView03：[TMP_店舗別勤怠基本]データ取得');
                $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($kintaiDetail[0]['企業CD'], ['0' => $kintaiDetail[0]['店舗CD']]);
                $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $kintaiDetail[0]['店舗CD']);
                if ($kintaiDetail[0]['社員区分'] === ShainMaster::SHAIN_KUBUN_SHAIN) {
                    $shimeDay = $kintaiMaster_tenpo->getByColName('締日');
                    $getsudoFlg = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞ');
                } else {
                    $shimeDay = $kintaiMaster_tenpo->getByColName('締日PA');
                    $getsudoFlg = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞPA');
                }
                $meisaiFormData['hidGetsudo'] = $this->getGetsudo($kintaiDetail[0]['年月日'], $shimeDay, $getsudoFlg);

                $resultCodeView03 = CODE_SUCCESSFUL;
            } else {
                $resultCodeView03 = CODE_NO_RECORD;
            }
        } catch (AspitException $e) {
            $resultCodeView03 = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf050Controller->loadView03：勤怠詳細データ取得失敗：' . strval($e));
        }

        //View変数の初期化
        $this->set(compact('kintaiDetail', 'resultCodeView03', 'inputControl', 'ouenSakiTenpoList', 'fcmode', 'meisaiFormData'));
    }

    /**
     * 店舗確認レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf050/loadView04 で呼ばれる。
     */
    public function loadView04()
    {
        $this->logger->operation('店舗確認レイヤ表示');
        $this->logger->debug('Tbf050Controller->loadView04：店舗確認レイヤ表示処理：' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $minYear = date_create('now')->modify('-1 year')->format('Y');
        $maxYear = date_create('now')->format('Y');
        $defaultYear = date_create('now')->format('Y');
        $defaultMonth = date_create('now')->format('n');
        $baseGetsudo = date_create('now')->format('Y/m');
        $searchFormData = $this->request->getData() + [
                'kigyoCode' => $this->getWorkComCode()
            ];
        $kigyoCode = $searchFormData['kigyoCode'];
        $dao = new Tbf050Dao($this);

        try {
            //[M_店舗]のレコードを取得(店舗確認のデータ)
            $this->logger->debug('Tbf050Controller->loadView04：[M_店舗]のレコードを取得(店舗確認のデータ)');
            $tenpoCheckInfo = $dao->selectTenpoCheckInfo($searchFormData['kigyoCode'], $searchFormData['isTenpo'], $searchFormData['fcmode']);
            if ($tenpoCheckInfo) {
                $resultCodeView04 = CODE_SUCCESSFUL;
            } else {
                $resultCodeView04 = CODE_NO_RECORD;
            }
        } catch (AspitException $e) {
            $resultCodeView04 = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf050Controller->loadView04：店舗確認データ取得失敗：' . strval($e));
        }

        //View変数の初期化
        $this->set(compact('tenpoCheckInfo', 'resultCodeView04', 'minYear', 'maxYear', 'defaultYear', 'defaultMonth', 'baseGetsudo', 'kigyoCode'));
    }

    /**
     * 明細更新処理。
     *   有休残管理のチェックおよびワークデータの更新を行う。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf050/update1 で呼ばれる。
     */
    public function update1()
    {
        if ($this->request->getData('updateKbn') === '0') {
            $this->logger->operation('更新処理');
        } else {
            $this->logger->operation('強制更新処理');
        }
        $this->logger->debug('Tbf050Controller->update1：更新実行処理：' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $meisaiFormData = $this->request->getData();
        $dao = new Tbf050Dao($this);
        $message = '';
        $paidHolidayInfo = array();

        try {
            //勤怠実績データ更新処理(更新 or 強制更新)
            $this->logger->debug('Tbf050Controller->update1：勤怠実績データ更新処理(更新 or 強制更新)');
            $count = $this->transaction(function () use ($dao, $meisaiFormData) {
                return $dao->updateKintaiResult($meisaiFormData);
            }, $dao->getConnectionNo());
            if ($count > 0) {
                //『他店応援ありで交通費加算区分＝０の場合の交通費クリア更新』
                $this->logger->debug('Tbf050Controller->updateWorkForKintaiResultUpdateTrafficCost：[WB_勤怠実績ﾃﾞｰﾀ更新F]更新(他店応援ありで交通費加算区分＝０の場合の交通費クリア更新)');
                $dao->updateWorkForKintaiResultUpdateTrafficCost($meisaiFormData['hidCreateDateTime']);
            }

            //強制更新時に入力制御を除く全てのデータを更新対象にする
            if ($meisaiFormData['updateKbn'] === '1') {
                $count += $dao->updateWorkForKintaiResultUpdateForAll($meisaiFormData['hidCreateDateTime']);
            }

            //ページ遷移で更新された件数を取得
            $this->logger->debug('Tbf050Controller->update1：ページ遷移で更新された件数を取得');
            $count += $dao->selectUpdateTargetCount($meisaiFormData['hidCreateDateTime']);

            if ($count > 0) {
                //期間別有休残が未設定の従業員を取得
                $this->logger->debug('Tbf050Controller->update1：期間別有休残が未設定の従業員を取得');
                $paidHolidayInfo = $dao->selectPaidHolidayInfo($meisaiFormData['hidCreateDateTime']);

                if ($paidHolidayInfo) {
                    foreach ($paidHolidayInfo as $key => $row) {
                        if ($key === 0) {
                            $message .= "<div class='line-space'>";
                            $message .= "以下の従業員は有休残管理が未設定です。<br>";
                            $message .= "設定内容をご確認の上、再度検索実行処理を行ってください。";
                            $message .= "</div>";
                            $message .= "<table>";
                        }
                        $message .= "<tr>";
                        $message .= "<td class='message-text'>従業員コード：" . $row['社員CD'] . "</td>";
                        $message .= "<td class='message-text'>氏名：" . $row['氏名'] . "</td>";
                        $message .= "</tr>";
                        if ($key === count($paidHolidayInfo)) {
                            $message .= "</table>";
                        }
                    }
                } else {
                    $employeeCode = '';
                    $nengappi = '';

                    if ($meisaiFormData['hidSearchCondition'] === $dao::SEARCH_NENGAPPI) {
                        $nengappi = $meisaiFormData['hidTargetDateForDetail'];
                    } elseif ($meisaiFormData['hidSearchCondition'] === $dao::SEARCH_EMPLOYEE) {
                        $employeeCode = $meisaiFormData['hidEmployeeCodeForDetail'];
                    }

                    $criteria = [
                        'createDateTime' => $meisaiFormData['hidCreateDateTime'],
                        'aspitID'        => $dao->getAspitIdTbf050(),
                        'kigyoCode'      => $meisaiFormData['hidKigyoCode'],
                        'shainCode'      => $employeeCode,
                        'nengappi'       => $nengappi,
                    ];
                }
            }

            //更新成功
            $resultCode = 0;
            if ($count === 0) {
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            } else {
                if ($paidHolidayInfo) {
                    $resultMessage = $message;
                } else {
                    $resultMessage = '';
                }
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf050Controller->update1：勤怠データ更新処理失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'criteria'));
    }

    /**
     * 明細更新処理。
     *   勤怠共通バッチを起動。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf050/update2 で呼ばれる。
     */
    public function update2()
    {
        $this->logger->debug('Tbf050Controller->update2：更新実行処理：' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $meisaiFormData = $this->request->getData();
        $kintaiDao = new KintaiDao($this);

        $criteria = new PersonalCostCriteria([
            'createDateTime' => $meisaiFormData['createDateTime'],
            'kigyoCode'      => $meisaiFormData['kigyoCode'],
            'nengappi'       => $meisaiFormData['nengappi'],
        ]);

        $result = $this->updateKintaiTableBatch($kintaiDao, $criteria);

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set([
            'shoriId' => $result['shoriId'],
            'batchId' => $result['batchId'],
        ]);
    }

    /**
     * 明細更新処理。
     *   勤怠共通バッチの終了確認および残処理を行う。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf050/update3 で呼ばれる。
     */
    public function update3()
    {
        $this->logger->debug('Tbf050Controller->update3：更新実行処理：' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $meisaiFormData = $this->request->getData();
        $dao = new Tbf050Dao($this);
        $kintaiDao = new KintaiDao($this);

        try {
            $shoriId = $this->request->getData('shoriId');
            $batchId = $this->request->getData('batchId');

            //バッチ処理終了確認
            $result = $this->waitBatchFinish($kintaiDao, $shoriId, $batchId);

            //処理終了か判断
            if (!$result['finishFlag']) {
                //処理終了していない場合

                //返却形式をJSON指定
                $this->response->type('json');
                $this->set([
                    'resultCode'    => $result['resultCode'],
                    'resultMessage' => ''
                ]);
                return;
            }

            /* @var KintaiCommonResult $kintaiResult */
            $kintaiResult = $result['kintaiResult'];
            $kintaiResultCode = $kintaiResult->getResultCode();

            switch ($kintaiResultCode) {
                case KintaiCommonResultCode::FINISH:
                    //処理正常終了
                    $message = $this->getMessage(CODE_UPDATE_SUCCESSFUL);

                    //[WB_勤怠実績ﾃﾞｰﾀ更新F]のレコードを取得(自店交通費の上限値情報を取得)
                    $this->logger->debug('Tbf050Controller->update3：[WB_勤怠実績ﾃﾞｰﾀ更新F]のレコードを取得(自店交通費の上限値情報を取得)');
                    $trafficCostInfo = $dao->selectTrafficCostInfo($meisaiFormData['hidCreateDateTime']);
                    //上限値オーバーのメッセージを出力
                    foreach ($trafficCostInfo as $key => $row) {
                        if ($key === 0) {
                            $message .= "<div class='line-space'>";
                            $message .= "以下の従業員は自店交通費が上限値を超えた為、入力値とは異なる交通費で更新されています。<br>";
                            $message .= "更新値が想定結果と異なる場合は、修正対象の従業員を指定し、再度検索実行処理を行い修正してください。";
                            $message .= "</div>";
                            $message .= "<table>";
                        }
                        $message .= "<tr>";
                        $message .= "<td class='message-text'>" . date_create($row['年月日'])->format('Y年m月d日') . "(" . DateTimeUtility::getWeekdayAbbr(date_create($row['年月日'])) . ")</td>";
                        $message .= "<td class='message-text'>従業員コード：" . $row['表示用社員CD'] . "</td>";
                        $message .= "<td class='message-text'>氏名：" . $row['氏名'] . "</td>";
                        $message .= "<td class='message-text'>自店交通費：《入力値》" . number_format(intval($row['入力値']), 0) . "円</td>";
                        $message .= "<td class='message-text'>《更新値》" . number_format(intval($row['更新値']), 0) . "円</td>";
                        $message .= "</tr>";
                        if ($key === count($trafficCostInfo)) {
                            $message .= "</table>";
                        }
                    }

                    //強制更新＆従業員検索の場合
                    if ($meisaiFormData['updateKbn'] === "1" && $meisaiFormData['hidSearchCondition'] === $dao::SEARCH_EMPLOYEE) {
                        //[B_勤怠再計算対象]のレコードを削除
                        $this->logger->debug('Tbf050Controller->update3：[B_勤怠再計算対象]のレコードを削除');
                        $dao->deleteKintaiReCalculationData($meisaiFormData['hidKigyoCode'], $meisaiFormData['hidEmployeeCode_0'], substr($meisaiFormData['hidNengappi_0'], 0, 7));
                    }
                    break;
                case KintaiCommonResultCode::ERROR_SHIME_FINISH:
                    //勤怠締済
                    $message = "勤怠締済のデータは更新できません。";
                    break;
                case KintaiCommonResultCode::ERROR_NO_DATA_KINTAI:
                    //勤怠データ無し
                    $message = "勤怠データが存在しません。";
                    break;
                case KintaiCommonResultCode::ERROR_OUEN_TIME_DUPLICATE:
                    //応援データ重複
                    $message = "応援データが重複しています。";
                    break;
                case KintaiCommonResultCode::ERROR_CHECK_FINISH:
                    //勤怠確認済み
                    $message = "勤怠確認済みの為、更新できません。";
                    break;
                case KintaiCommonResultCode::ERROR_LACK_PAID_VACATION:
                    //有休残日数不足
                    $message = "有休残日数が不足しています。";
                    break;
                case KintaiCommonResultCode::ERROR_NO_RECORD_TERM_GAINFUL_COUNT:
                    //B_期間別有休残Fレコードなし
                    $message = "期間別有休残が未設定の従業員がいます。";
                    break;
                case KintaiCommonResultCode::ERROR_CAN_NOT_MERGE:
                    //打刻マージエラー
                    $message = "打刻反映不可の為、更新できません。";
                    break;
                case KintaiCommonResultCode::ERROR_DATABASE:
                    //DBエラー
                    $message = $this->getMessage(CODE_SQL_TIMEOUT);
                    break;
                default:
                    $message = $this->getMessage(CODE_SQL_TIMEOUT);
            }

            $resultCode = $result['resultCode'];
            $resultMessage = $message;
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf050Controller->update3：勤怠データ更新処理失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 明細更新処理(ページ遷移用)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf050/updateForPageMove で呼ばれる。
     */
    public function updateForPageMove()
    {
        $this->logger->debug('Tbf050Controller->updateForPageMove：更新実行処理：' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $meisaiFormData = $this->request->getData();
        $dao = new Tbf050Dao($this);

        try {
            $meisaiFormData['updateKbn'] = '0';

            //勤怠実績データ更新処理
            $this->logger->debug('Tbf050Controller->updateForPageMove：勤怠実績データ更新処理');
            $this->transaction(function () use ($dao, $meisaiFormData) {
                return $dao->updateKintaiResult($meisaiFormData);
            }, $dao->getConnectionNo());

            $resultCode = 0;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf050Controller->updateForPageMove：勤怠データ更新処理失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 登録実行処理(View03)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf050/insertView03 で呼ばれる。
     */
    public function insertView03()
    {
        $this->logger->operation('一時保存処理実行');
        $this->logger->debug('Tbf050Controller->insertView03：登録実行処理(View03)：' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $insertFormData = $this->request->getData()
            + [
                'hidTrafficCost'            => '0',
                'hidPersonnelExpenses1'     => '0',
                'hidPersonnelExpenses2'     => '0',
                'hidPersonnelExpenses3'     => '0',
                'personnelExpensesPayment1' => '0',
                'personnelExpensesPayment2' => '0',
                'personnelExpensesPayment3' => '0',
            ];
        $dao = new Tbf050Dao($this);

        try {
            //[WB_勤怠実績ﾃﾞｰﾀ更新F]を更新
            $this->logger->debug('Tbf050Controller->insertView03：[WB_勤怠実績ﾃﾞｰﾀ更新F]を更新(勤怠データ1件と紐づく応援データn件を更新する)');
            $this->transaction(function () use ($dao, $insertFormData) {
                return $dao->saveWorkForKintaiResultUpdate($insertFormData);
            }, $dao->getConnectionNo());

            //更新成功
            $resultCode = 0;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf050Controller->insertView03：一時保存処理失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 登録実行処理(View04)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf050/insertView04 で呼ばれる。
     */
    public function insertView04()
    {
        $this->logger->operation('店舗確認実行');
        $this->logger->debug('Tbf050Controller->insertView04：登録実行処理(View04)：' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $tenpoCheckFormData = $this->request->getData();
        $idx = $tenpoCheckFormData['hidSelectedRow'];
        $kigyoCode = $tenpoCheckFormData['hidKigyoCode'];
        $tenpoCode = $tenpoCheckFormData['hidTenpoCode_' . $idx];
        if ($this->notEmpty($tenpoCheckFormData['getsudoYear_' . $idx])) {
            $getsudo = $tenpoCheckFormData['getsudoYear_' . $idx] . "/" . sprintf('%02d', $tenpoCheckFormData['getsudoMonth_' . $idx]);
        } else {
            $getsudo = $tenpoCheckFormData['hidGetsudo_' . $idx];
        }
        $checkDateTime = date_create('now')->format('Y/m/d H:i:s');
        $checkKubun = $tenpoCheckFormData['hidCheckKubun'];
        $dao = new Tbf050Dao($this);

        try {
            //[B_勤怠実績確認F]を登録
            $this->logger->debug('Tbf050Controller->insertView04：[B_勤怠実績確認F]を登録');
            $this->transaction(function () use ($dao, $kigyoCode, $tenpoCode, $getsudo, $checkDateTime, $checkKubun) {
                return $dao->registerKintaiResultCheck($kigyoCode, $tenpoCode, $getsudo, $checkDateTime, $checkKubun);
            }, $dao->getConnectionNo());

            //登録成功
            $resultCode = 0;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf050Controller->insertView04：店舗確認処理失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 遅刻早退時間取得処理(View03)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf050/getLateEarlyHour で呼ばれる。
     */
    public function getLateEarlyHour()
    {
        $this->logger->operation('遅刻早退時間取得処理(View03)');
        $this->logger->debug('Tbf050Controller->getLateEarlyHour：遅刻早退時間取得処理(View03)：' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $insertFormData = $this->request->getData();
        $dao = new Tbf050Dao($this);

        try {
            switch ($insertFormData['lateEarlyCalculateKubun']) {
                case $dao::LATE_EARLY_SHIFT:
                    //[E_勤怠F]データ取得(シフトから取得)
                    $this->logger->debug('Tbf050Controller->getLateEarlyHour：[E_勤怠F]データ取得(シフトから取得)');
                    $lateEarlyInfo = $dao->selectLateEarlyInfoByShift($insertFormData['hidWorkStartTime'], $insertFormData['hidWorkEndTime'], $insertFormData['hidKigyoCode'], $insertFormData['hidEmployeeCode'], $insertFormData['hidNengappi']);
                    if ($lateEarlyInfo) {
                        $result = $this->getLateEarlyHourCalculationResultByShift($lateEarlyInfo['シフト出勤時間'], $lateEarlyInfo['シフト退勤時間'], $lateEarlyInfo['出勤時間'], $lateEarlyInfo['退勤時間']);
                    } else {
                        $result = "0:00";
                    }
                    $array = explode(':', $result);
                    $hour = $array[0];
                    $minute = $array[1];
                    break;
                case $dao::LATE_EARLY_KINTAI_CONFIG:
                    //[M_社員]データ取得(勤怠基本情報から取得)
                    $this->logger->debug('Tbf050Controller->getLateEarlyHour：[M_社員]データ取得(勤怠基本情報から取得)');
                    $lateEarlyInfo = $dao->selectLateEarlyInfoByKintaiBaseConfig($insertFormData['hidWorkStartTime'], $insertFormData['hidWorkEndTime'], $insertFormData['hidCreateDateTime'], $insertFormData['hidKigyoCode'], $insertFormData['hidEmployeeCode'], $insertFormData['hidNengappi']);
                    if ($lateEarlyInfo) {
                        $result = $this->getLateEarlyHourCalculationResultByShift($lateEarlyInfo['基本開始時間'], $lateEarlyInfo['基本終了時間'], $lateEarlyInfo['出勤時間'], $lateEarlyInfo['退勤時間']);
                    } else {
                        $result = "0:00";
                    }
                    $array = explode(':', $result);
                    $hour = $array[0];
                    $minute = $array[1];
                    break;
                case $dao::LATE_EARLY_PRESCRIBED_HOUR:
                    //[M_変形労働ﾊﾟﾀｰﾝ]データ取得(変形労働の場合)
                    $this->logger->debug('Tbf050Controller->getLateEarlyHour：[M_変形労働ﾊﾟﾀｰﾝ]データ取得(変形労働の場合)');
                    $lateEarlyInfo = $dao->selectLateEarlyInfoByModifiedWork($insertFormData['hidWorkStartTime'], $insertFormData['hidWorkEndTime'], $insertFormData['hidCreateDateTime'], $insertFormData['hidKigyoCode'], $insertFormData['hidEmployeeCode'], $insertFormData['hidNengappi']);
                    if ($lateEarlyInfo) {
                        $workHour = strval($lateEarlyInfo['日労働時間'] - 0);
                        if (!$this->notEmpty($workHour) || $workHour === "0") {
                            //[M_所定時間設定]データ取得(所定労働の場合)
                            $this->logger->debug('Tbf050Controller->getLateEarlyHour：[M_所定時間設定]データ取得(所定労働の場合)');
                            $lateEarlyInfo = $dao->selectLateEarlyInfoByPrescribedWork($insertFormData['hidWorkStartTime'], $insertFormData['hidWorkEndTime'], $insertFormData['hidCreateDateTime'], $insertFormData['hidKigyoCode'], $insertFormData['hidEmployeeCode'], $insertFormData['hidNengappi']);
                            if ($lateEarlyInfo) {
                                if ($insertFormData['hidEmployeeKubun'] === "0") {
                                    $workHour = strval($lateEarlyInfo['日所定時間'] - 0);
                                } else {
                                    $workHour = strval($lateEarlyInfo['日所定時間PA'] - 0);
                                }
                                $result = $this->getLateEarlyHourCalculationResultByPrescribedWorkHour($workHour, $lateEarlyInfo['出勤時間'], $lateEarlyInfo['退勤時間']);
                            } else {
                                $result = "0:00";
                            }
                        } else {
                            $result = $this->getLateEarlyHourCalculationResultByPrescribedWorkHour($workHour, $lateEarlyInfo['出勤時間'], $lateEarlyInfo['退勤時間']);
                        }
                    } else {
                        //[M_所定時間設定]データ取得(所定労働の場合)
                        $this->logger->debug('Tbf050Controller->getLateEarlyHour：[M_所定時間設定]データ取得(所定労働の場合)');
                        $lateEarlyInfo = $dao->selectLateEarlyInfoByPrescribedWork($insertFormData['hidWorkStartTime'], $insertFormData['hidWorkEndTime'], $insertFormData['hidCreateDateTime'], $insertFormData['hidKigyoCode'], $insertFormData['hidEmployeeCode'], $insertFormData['hidNengappi']);
                        if ($lateEarlyInfo) {
                            if ($insertFormData['hidEmployeeKubun'] === "0") {
                                $workHour = strval($lateEarlyInfo['日所定時間'] - 0);
                            } else {
                                $workHour = strval($lateEarlyInfo['日所定時間PA'] - 0);
                            }
                            $result = $this->getLateEarlyHourCalculationResultByPrescribedWorkHour($workHour, $lateEarlyInfo['出勤時間'], $lateEarlyInfo['退勤時間']);
                        } else {
                            $result = "0:00";
                        }
                    }
                    $array = explode(':', $result);
                    $hour = $array[0];
                    $minute = $array[1];
                    break;
            }
            //成功
            $resultCode = 0;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf050Controller->getLateEarlyHour：遅刻早退時間取得処理失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'hour', 'minute'));
    }

    /**
     * 応援交通費の取得処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf050/getOuenTrafficCost で呼ばれる。
     */
    public function getOuenTrafficCost()
    {
        $this->logger->operation('応援交通費取得');
        $this->logger->debug('Tbf050Controller->getOuenTrafficCost：応援交通費取得処理：' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tbf010Dao($this);
        $resultMessage = '';
        $isDataExist = false;

        try {
            //応援先店舗データを取得する
            $this->logger->debug('Tbf050Controller->getOuenTrafficCost：応援交通費を取得する');
            $ouenSakiTenpoData = $dao->selectOuenSakiTenpoData($requestData['hidKigyoCode'], $requestData['ouenSakiTenpo'], $requestData['hidEmployeeCode'], $requestData['fcmode'], $this->getBaseDate(), $requestData['hidNengappi']);
            $isDataExist = true;
        } catch (AspitNoRecordException $e) {
            //応援データ無しの場合、処理不要
        } catch (AspitException $e) {
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf050Controller->getOuenTrafficCost：応援交通費取得処理失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('ouenSakiTenpoData', 'resultMessage', 'isDataExist'));
    }

    /**
     * エラーデータチェック。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf050/getKintaiErrorData で呼ばれる。
     */
    public function getKintaiErrorData()
    {
        $this->logger->operation('店舗確認用エラーデータチェック');
        $this->logger->debug('Tbf050Controller->getKintaiErrorData：エラーデータチェック：' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $tenpoCheckFormData = $this->request->getData();
        $idx = $tenpoCheckFormData['hidSelectedRow'];
        $kigyoCode = $tenpoCheckFormData['hidKigyoCode'];
        $tenpoCode = $tenpoCheckFormData['hidTenpoCode_' . $idx];
        $checkKubun = $tenpoCheckFormData['hidCheckKubun'];
        if ($this->notEmpty($tenpoCheckFormData['getsudoYear_' . $idx])) {
            $getsudo = $tenpoCheckFormData['getsudoYear_' . $idx] . "/" . sprintf('%02d', $tenpoCheckFormData['getsudoMonth_' . $idx]);
        } else {
            $getsudo = $tenpoCheckFormData['hidGetsudo_' . $idx];
        }
        $dao = new Tbf050Dao($this);
        $KintaiMasterDao = new KintaiMasterDao($this);
        $result = false;

        try {
            //[TMP_店舗別勤怠基本]データ取得
            $this->logger->debug('Tbf050Controller->getKintaiErrorData：[TMP_店舗別勤怠基本]データ取得');
            $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($kigyoCode, ['0' => $tenpoCode]);
            $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $tenpoCode);
            $kintaiCheckErrFlg = $kintaiMaster_tenpo->getByColName('勤怠確認ｴﾗｰﾌﾗｸﾞ');
            $shimeDay = $kintaiMaster_tenpo->getByColName('締日');
            $getsudoFlg = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞ');
            $shimeDayPa = $kintaiMaster_tenpo->getByColName('締日PA');
            $getsudoFlgPa = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞPA');
            //月度開始日・月度終了日を取得(社員)
            $getsudoDate = $this->getGetsudoDate($getsudo, $shimeDay, $getsudoFlg);
            //月度開始日・月度終了日を取得(PA)
            $getsudoDatePa = $this->getGetsudoDate($getsudo, $shimeDayPa, $getsudoFlgPa);
            //[B_勤怠実績F]のレコードを取得(エラーデータ件数)
            $this->logger->debug('Tbf050Controller->getKintaiErrorData：[B_勤怠実績F]のレコードを取得(エラーデータ件数)');
            switch ($checkKubun) {
                case '0': //確認
                    $result = $dao->selectKintaiResultErrorExist($kigyoCode, $tenpoCode, $checkKubun, $getsudoDate['from'], $getsudoDate['to']);
                    //[B_勤怠実績F].[再計算対象ﾌﾗｸﾞ]取得
                    $reCalculation = $dao->selectKintaiResultDataForReCalculationFlg($kigyoCode, $tenpoCode, $checkKubun, $getsudoDate['from'], $getsudoDate['to']);
                    if (!$result) {
                        $result = $dao->selectKintaiResultErrorExist($kigyoCode, $tenpoCode, $checkKubun, $getsudoDatePa['from'], $getsudoDatePa['to']);
                        //[B_勤怠実績F].[再計算対象ﾌﾗｸﾞ]取得
                        $reCalculation = $dao->selectKintaiResultDataForReCalculationFlg($kigyoCode, $tenpoCode, $checkKubun, $getsudoDatePa['from'], $getsudoDatePa['to']);
                    }
                    break;
                case '1': //社員確認
                    $result = $dao->selectKintaiResultErrorExist($kigyoCode, $tenpoCode, $checkKubun, $getsudoDate['from'], $getsudoDate['to']);
                    //[B_勤怠実績F].[再計算対象ﾌﾗｸﾞ]取得
                    $reCalculation = $dao->selectKintaiResultDataForReCalculationFlg($kigyoCode, $tenpoCode, $checkKubun, $getsudoDate['from'], $getsudoDate['to']);
                    break;
                case '2': //PA確認
                    $result = $dao->selectKintaiResultErrorExist($kigyoCode, $tenpoCode, $checkKubun, $getsudoDatePa['from'], $getsudoDatePa['to']);
                    //[B_勤怠実績F].[再計算対象ﾌﾗｸﾞ]取得
                    $reCalculation = $dao->selectKintaiResultDataForReCalculationFlg($kigyoCode, $tenpoCode, $checkKubun, $getsudoDatePa['from'], $getsudoDatePa['to']);
                    break;
            }
            if ($result) {
                $errorExist = '1';
            } else {
                $errorExist = '0';
            }
            //成功
            $resultCode = 0;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf050Controller->getKintaiErrorData：エラーデータチェック処理失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'errorExist', 'kintaiCheckErrFlg', 'reCalculation'));
    }

    /**
     * 応援入人数と応援出人数を取得。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf050/getOuenCount で呼ばれる。
     */
    public function getOuenCount()
    {
        $this->logger->operation('応援入人数と応援出人数を取得');
        $this->logger->debug('Tbf050Controller->getOuenCount：応援入人数と応援出人数を取得：' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $meisaiFormData = $this->request->getData() + [
                'headerEmployeeCode' => ''
            ];
        $dao = new Tbf050Dao($this);

        //店舗CDの設定
        if (array_key_exists('headerTenpoCode', $meisaiFormData)) {
            $meisaiFormData["hidTenpoPkey"] = sprintf('%08d', $this->getWorkComCode()) . sprintf('%04d', $meisaiFormData['headerTenpoCode']);
        }

        //部署CDの設定
        if (array_key_exists('headerBushoCode', $meisaiFormData)) {
            $meisaiFormData['hidBushoPkey'] = $meisaiFormData['headerBushoCode'];
        }

        try {
            //[WB_勤怠実績ﾃﾞｰﾀ更新F]データ取得
            $this->logger->debug('Tbf050Controller->selectOuenCount：[WB_勤怠実績ﾃﾞｰﾀ更新F]データ取得');
            $result = $dao->selectOuenCount($meisaiFormData['hidSearchCondition'], $meisaiFormData['hidCreateDateTime'], $meisaiFormData['hidKigyoCode'], $meisaiFormData['hidTenpoPkey'], $meisaiFormData['hidBushoPkey'], $meisaiFormData['headerEmployeeCode']);
            $ouenIn = $result['応援入人数'];
            $ouenOut = $result['応援出人数'];

            //成功
            $resultCode = 0;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf050Controller->getOuenCount：応援人数取得処理失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'ouenIn', 'ouenOut'));
    }

    /**
     * シフトデータを取得。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf050/getShiftData で呼ばれる。
     */
    public function getShiftData()
    {
        $this->logger->operation('シフト反映処理');
        $this->logger->debug('Tbf050Controller->getShiftData：シフトデータを取得：' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $meisaiFormData = $this->request->getData();
        $dao = new Tbf050Dao($this);

        try {
            //[WB_勤怠実績ﾃﾞｰﾀ更新F]登録処理(シフト反映 or シフト上書反映)
            $this->logger->debug('Tbf050Controller->getShiftData：[WB_勤怠実績ﾃﾞｰﾀ更新F]登録処理(シフト反映 or シフト上書反映)');
            $this->transaction(function () use ($dao, $meisaiFormData) {
                return $dao->registerWorkForKintaiResultUpdateForShift($meisaiFormData);
            }, $dao->getConnectionNo());

            //[WB_勤怠実績ﾃﾞｰﾀ更新F]取得処理(シフト勤怠データ取得)
            $this->logger->debug('Tbf050Controller->getShiftData：[WB_勤怠実績ﾃﾞｰﾀ更新F]取得処理(シフト勤怠データ取得)');
            $shiftKintai = $dao->selectShiftKintaiData($meisaiFormData);

            //[WB_勤怠実績ﾃﾞｰﾀ更新F]更新処理(シフト勤怠データ反映)
            $this->logger->debug('Tbf050Controller->getShiftData：[WB_勤怠実績ﾃﾞｰﾀ更新F]更新処理(シフト勤怠データ反映)');
            $dao->updateWorkByShiftData($shiftKintai);

            //[WB_勤怠実績ﾃﾞｰﾀ更新F]更新処理(シフト勤怠データの自店交通費を更新)
            $this->logger->debug('Tbf050Controller->getShiftData：[WB_勤怠実績ﾃﾞｰﾀ更新F]更新処理(シフト勤怠データの自店交通費を更新)');
            $dao->updateTrafficCostForShift($meisaiFormData, $shiftKintai);

            //成功
            $resultCode = 0;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf050Controller->getShiftData：シフトデータ取得処理失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'shiftKintai'));
    }

    /**
     * 遅刻早退時間を返却(シフト、勤怠基本情報から計算)。
     *
     * @param string $baseStartTime 出勤時間(所定)(hh:nn)
     * @param string $baseEndTime   退勤時間(所定)(hh:nn)
     * @param string $workStartTime 出勤時間(実績)(hh:nn)
     * @param string $workEndTime   退勤時間(実績)(hh:nn)
     * @return string 遅刻早退時間(時：0～23、分：0～59)
     */
    private function getLateEarlyHourCalculationResultByShift(string $baseStartTime, string $baseEndTime, string $workStartTime, string $workEndTime): string
    {
        //実績時間が日付を跨ぐ場合
        if ($workStartTime > $workEndTime) {
            $workEndTime = substr($workEndTime, 0, 2) + 24 . ":" . substr($workEndTime, 3, 2);
        }

        //遅刻時間の算出
        if ($baseStartTime < $workStartTime) {
            $lateHour = substr($workStartTime, 0, 2) - substr($baseStartTime, 0, 2);
            $lateMinute = substr($workStartTime, 3, 2) - substr($baseStartTime, 3, 2);
            if ($lateMinute < 0) {
                $lateHour -= 1;
                $lateMinute += 60;
            }
            $lateHourMinute = sprintf('%02d', $lateHour) . ":" . sprintf('%02d', $lateMinute);
        } else {
            //所定勤務時間が日付を跨ぐ場合
            if ($baseStartTime > $baseEndTime && $workStartTime < $workEndTime && $baseStartTime > $workEndTime) {
                $lateHour = substr($workStartTime, 0, 2) - substr($baseStartTime, 0, 2) + 24;
                $lateMinute = substr($workStartTime, 3, 2) - substr($baseStartTime, 3, 2);
                if ($lateMinute < 0) {
                    $lateHour -= 1;
                    $lateMinute += 60;
                }
                $lateHourMinute = sprintf('%02d', $lateHour) . ":" . sprintf('%02d', $lateMinute);
            } else {
                $lateHourMinute = "00:00";
            }
        }

        //早退時間の算出
        if ($baseEndTime > $workEndTime) {
            $earlyHour = substr($baseEndTime, 0, 2) - substr($workEndTime, 0, 2);
            $earlyMinute = substr($baseEndTime, 3, 2) - substr($workEndTime, 3, 2);
            if ($earlyMinute < 0) {
                $earlyHour -= 1;
                $earlyMinute += 60;
            }
            $earlyHourMinute = sprintf('%02d', $earlyHour) . ":" . sprintf('%02d', $earlyMinute);
        } else {
            //所定勤務時間が日付を跨ぐ場合
            if ($baseStartTime > $baseEndTime && $workStartTime < $workEndTime && $baseEndTime < $workStartTime) {
                $earlyHour = substr($baseEndTime, 0, 2) - substr($workEndTime, 0, 2) + 24;
                $earlyMinute = substr($baseEndTime, 3, 2) - substr($workEndTime, 3, 2);
                if ($earlyMinute < 0) {
                    $earlyHour -= 1;
                    $earlyMinute += 60;
                }
                $earlyHourMinute = sprintf('%02d', $earlyHour) . ":" . sprintf('%02d', $earlyMinute);
            } else {
                $earlyHourMinute = "00:00";
            }
        }

        //遅刻と早退時間を足す
        $hour = substr($lateHourMinute, 0, 2) + substr($earlyHourMinute, 0, 2);
        $minute = substr($lateHourMinute, 3, 2) + substr($earlyHourMinute, 3, 2);
        if ($minute >= 60) {
            $hour += 1;
            $minute -= 60;
        }

        return $hour . ":" . sprintf('%02d', $minute);
    }

    /**
     * 遅刻早退時間を返却(日の所定労働時間から計算)。
     *
     * @param string $workHour      所定労働時間
     * @param string $workStartTime 出勤時間(実績)(hh:nn)
     * @param string $workEndTime   退勤時間(実績)(hh:nn)
     * @return string 遅刻早退時間(時：0～23、分：0～59)
     */
    private function getLateEarlyHourCalculationResultByPrescribedWorkHour(string $workHour, string $workStartTime, string $workEndTime): string
    {
        //出退勤時間から労働時間(実績)を算出
        if ($workStartTime < $workEndTime) {
            $hour1 = substr($workEndTime, 0, 2) - substr($workStartTime, 0, 2);
        } else {
            $hour1 = substr($workEndTime, 0, 2) - substr($workStartTime, 0, 2) + 24;
        }
        $minute1 = substr($workEndTime, 3, 2) - substr($workStartTime, 3, 2);
        if ($minute1 < 0) {
            $hour1 -= 1;
            $minute1 += 60;
        }
        $hour1 = sprintf('%02d', $hour1);
        $minute1 = sprintf('%02d', $minute1);
        $time1 = $hour1 . ':' . $minute1;

        //所定労働時間
        $array = explode('.', $workHour);
        $hour2 = sprintf('%02d', $array[0]);
        if ($this->notEmpty($array[1])) {
            $minute2 = sprintf('%02d', bcmul(str_pad($array[1], 2, '0', STR_PAD_RIGHT), '0.6'));
        } else {
            //所定労働時間が整数の場合
            $minute2 = "00";
        }
        $time2 = $hour2 . ':' . $minute2;

        //遅刻早退時間を算出
        if ($time1 >= $time2) {
            $result = "0:00";
        } else {
            $hour = $hour2 - $hour1;
            $minute = $minute2 - $minute1;
            if ($minute < 0) {
                $hour -= 1;
                $minute += 60;
            }
            $result = $hour . ":" . sprintf('%02d', $minute);
        }
        return $result;
    }

    /**
     * ファイルダウンロード処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf050/download-file で呼ばれる。
     */
    public function downloadFile()
    {
        $this->logger->operation('勤怠一覧表の出力');
        $this->logger->debug('Tbf050Controller->download：ダウンロード処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $downloadFileFormData = $this->request->getData();

        try {
            $fileName = $downloadFileFormData['fileName'];
            $isFileServer = $downloadFileFormData['isFileServer'];
            $filePath = '';
            if ($fileName) {
                if ($isFileServer) {
                    $filePath = AspitPath::getPathOfFileServerPdf() . DS . $fileName;
                } else {
                    $filePath = AspitPath::getPathOfPdf() . DS . $fileName;
                }
            }
            $response = $this->response->withFile($filePath, ['download' => true, 'name' => $fileName]);
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $response;
        } catch (Exception $e) {
            $this->logger->error('Tbf050Controller->download：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }

    /**
     * 指定した店舗の[TMP_店舗別勤怠基本]の返却。
     *
     * @param array  $kintaiMasterList
     * @param string $tenpoCode
     * @return KintaiMaster
     */
    private function getKintaiMaster_tenpo(array $kintaiMasterList, string $tenpoCode): KintaiMaster
    {
        return $kintaiMasterList[$tenpoCode];
    }

    //↓以下の３つは各画面で個別に実装する事。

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
     * @throws AspitException DBエラー発生時
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            //決算日・月度フラグから起点日取得
            $dao = new MKigyoDao($this);
            $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
        }
        return $this->baseDate;
    }

    use GetsudoTrait;
}
