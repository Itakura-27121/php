<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Dao\Food\Kintai\TimeRecorderDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\Tbr240Dao;


/**
 * 「勤務中従業員照会」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kintai/tbr240/ と対応。
 *
 * @category Controller
 * @version  Rev 18.11.21 No.17_088 勤怠大改修PJ_2次 新規作成 by 益田
 * @version  Rev 19.10.21 No.19_015 サーバーOSバージョンアップ(2019) (従業員アイコンが一部条件時に動作しない不具合修正/勤怠一覧先月今月ボタン押下エラー対応) by 藤本
 * @version  Rev 20.3.10  No.73 iOS12,iOS13,iPadOS,Android9対応のための改修（s-1031） by 川村
 * @version  Rev 20.8.20  【保守対応】タイムアウト対応（help-5883） by tamura
 * @version  Rev 22.11.15 V2A9-405 レスポンス向上対応 検索上限超えた場合のメッセージ表示正常化 by 白水
 * @version  Rev 23.10.16 V2A9-450 レスポンス向上対応 第2フェーズ タイムアウト対応 by 山下
 * @version  Rev 24.9.26 【保守対応】勤務中従業員照会にて同じ従業員が2行表示される原因が知りたい(help-12402) by 高柳
 * @version  Rev 25.4.16  V2A9-1105 スマートフォン・タブレット端末のAndroid14対応（s-1366）by 川﨑
 */
class Tbr240Controller extends BaseAspitKintaiController
{
    /** 画面Revision。 */
    const REVISION = '25.4.16';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** 結果コード：検索データ過多 */
    const RESULT_CODE_AMOUNT_OVER = 2990;

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    /** @var string 制限ログオンキー */
    protected $_restrictedLogonKey = 'timeRecorderId';

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        //ログオンチェック無効・制限ログオンチェック有効（timeRecorderId）
        $this->AspitAuth->disableLogonValidator();
        $this->setRestrictedLogonKey($this->_restrictedLogonKey);
        if ($this->isPopupRequest()) {
            //「popup=1」が指定された場合、ポップアップ画面として扱う
            $this->setIsPopup();
        }
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr240/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「勤務中従業員照会」画面初期表示');
        $this->logger->debug('Tbr240Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(2015, 0);

        $tbr241SessionData = $this->request->session()->read("tbr241");
        $this->request->session()->delete("tbr241");

        // ﾀｲﾑﾚｺｰﾀﾞｰからの呼び出し考慮
        $searchFromTimeRecorder = "0";
        if ($tbr241SessionData) {
            // ローカルﾀｲﾑﾚｺｰﾀﾞｰの場合、tbr241から遷移する
            $request = $tbr241SessionData["localTimeRecorderParam"];
        } else {
            // WEBﾀｲﾑﾚｺｰﾀﾞｰの場合は通常のPOST
            $request = $this->request->getData();
        }
        if (array_key_exists("hidSearchFromView", $request)) {
            $searchFromTimeRecorder = "1";
        }

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $dao = new Tbr240Dao($this);
        $selectboxTenpoDao = new SelectboxTenpoDao($this);
        $searchFormData = [
            'searchFromTimeRecorder' => $searchFromTimeRecorder,
            'pageLimit'              => self::PAGE_LIMIT_DEFAULT,
            'onLoadViewShift'        => '0',
            'reportOutputKubun'      => '0',
            'limit'                  => self::PAGE_LIMIT_DEFAULT,
            'employeeCode'           => "",
            'displayEmployeeName'    => "",
        ];

        //[M_勤怠基本]データ取得
        $this->logger->debug('Tbr240Controller->index：[M_勤怠基本]データ取得');
        $kintaiBase = $dao->selectExistKintaiMaster($this->getWorkComCode());
        if (!$kintaiBase) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
            return;
        }

        //必須マスタ存在チェック
        $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
        if ($this->getFCMode() == FcMode::FC_SEE || $this->getFCMode() == FcMode::FC_SER || $this->getFCMode() == FcMode::SVR) {
            //企業リストの存在チェック
            $selectboxKigyoDao = new SelectboxKigyoDao($this);
            if (!$selectboxKigyoDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            }
        }
        //店舗リストの存在チェック
        if (!$selectboxTenpoDao->selectExistList($criteria)) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
            return;
        }

        // 店舗セレクトの初期選択キーを取得
        if ($this->isTenpo() || $searchFromTimeRecorder === "1") {
            // 店舗ﾛｸﾞｵﾝorﾀｲﾑﾚｺｰﾀﾞｰから起動の場合は対象店舗を初期選択
            $defaultSelectedTenpoCodeKey = str_pad($this->getAspitSession()->workComCode(), 8, "0", STR_PAD_LEFT) . str_pad($this->getAspitSession()->workBrcCode(), 4, "0", STR_PAD_LEFT);
        } else {
            // 上記以外は「全ての店舗」を初期選択
            $defaultSelectedTenpoCodeKey = "0";
        }

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tbr240', 'loadView02');
        $this->addJsUrlParameter('URL_OUTPUT_REPORT', 'tbr020', 'insertView03');
        $this->addJsUrlParameter('URL_WAIT_PDF', 'tbr240', 'waitPdf');
        $this->addJsStringParameter("DEFAULT_SELECTED_TENPO_CODE_KEY", $defaultSelectedTenpoCodeKey);
        $this->addJsNumberParameter("RESULT_CODE_AMOUNT_OVER", self::RESULT_CODE_AMOUNT_OVER);

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr240/loadView02 で呼ばれる。
     */
    public function loadView02()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tbr240Controller->loadView02：明細表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $fcmode = $this->getFCMode();
        $tenpoCodeList = [];
        $resultCode = 0;
        $errorMessage = "";
        $dao = new Tbr240Dao($this);
        $meisaiFormData = $this->request->getData()
            + [
                'isCreatedWork'          => "0",
                'createDateTime'         => date_create('now')->format('Y/m/d H:i:s'),
                'kigyoCode'              => $this->getAspitSession()->workComCode(),
                'tenpoPkey'              => $this->getAspitSession()->workComCode() . str_pad($this->getAspitSession()->workBrcCode(), 4, '0', STR_PAD_LEFT),
                'employeeKubun'          => '2',
                'employeeCode'           => '0',
                'bushoDisplayKubun'      => '1',
                'orderKubun'             => '1',
                'today'                  => date_create('now')->format('Y/m/d'),
                'searchFromTimeRecorder' => "0",
                'page'                   => '1',
                'pageLimit'              => self::PAGE_LIMIT_DEFAULT,
                'onLoadViewShift'        => '0',
                "graphFirstHour"         => date_create("now")->modify("-2 hour")->format("H"),
                'prevCount'              => '0',
                'nextCount'              => '0',
                'addHour'                => '0',
                'todayMonthStartDate'    => '',
                'todayMonthEndDate'      => '',
                'beforeMonthStartDate'   => '',
                'beforeMonthEndDate'     => '',
            ];

        // 対象の店舗CDリストを設定
        if (is_array($meisaiFormData["tenpoPkey"])) {
            if (in_array("0", $meisaiFormData["tenpoPkey"], true)) {
                $selectboxTenpoDao = new SelectboxTenpoDao($this);
                $criteria = ['kigyoCode' => $meisaiFormData["kigyoCode"], 'fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
                try {
                    $selectboxTenpoList = $selectboxTenpoDao->selectList($criteria);
                    foreach ($selectboxTenpoList as $value) {
                        $tenpoCodeList[$value["code"]] = $value["code"];
                    }
                } catch (AspitException $e) {
                    $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
                    $errorMessage = $this->getMessage($resultCode);
                    $this->logger->error('Tbr240Controller->loadView02：明細データ取得失敗：' . strval($e));
                    $this->set(compact('resultCode', 'errorMessage'));
                    return;
                }
            } else {
                foreach ($meisaiFormData["tenpoPkey"] as $value) {
                    $tmpTenpoCode = (int)substr(str_pad($value, 12, "0", STR_PAD_LEFT), 8, 4);
                    $tenpoCodeList[(string)$tmpTenpoCode] = (string)$tmpTenpoCode;
                }
            }
        } else {
            $tmpTenpoCode = (int)substr(str_pad($meisaiFormData["tenpoPkey"], 12, "0", STR_PAD_LEFT), 8, 4);
            $tenpoCodeList[(string)$tmpTenpoCode] = (string)$tmpTenpoCode;
        }
        $meisaiFormData["tenpoCodeList"] = $tenpoCodeList;

        try {
            // TMP_店舗別勤怠基本の取得
            $kintaiMasterDao = new KintaiMasterDao($this);
            $kintaiMasterDao->setRestrictedLogonKey($this->_restrictedLogonKey);
            $kintaiMasterList = $kintaiMasterDao->selectTmpKintaiMaster($meisaiFormData["kigyoCode"], $tenpoCodeList);
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $errorMessage = $this->getMessage($resultCode);
            $this->logger->error('Tbr240Controller->loadView02：TMP_店舗別勤怠基本の取得失敗：' . strval($e));
            $this->set(compact('resultCode', 'errorMessage'));
            return;
        }

        // 勤怠一覧出力区分の取得
        try {
            if ($meisaiFormData["searchFromTimeRecorder"] === "1") {
                // ﾀｲﾑﾚｺｰﾀﾞｰ起動の場合：店舗設定を取得して制御
                $timeRecorderDao = new TimeRecorderDao($this);
                $timeRecorderDao->setRestrictedLogonKey($this->_restrictedLogonKey);
                $timeRecorderData = $timeRecorderDao->selectTimeRecorderData($this->getAspitSession()->workComCode(), $this->getAspitSession()->workBrcCode());
                $outputReportKubun = $timeRecorderData["勤怠一覧出力区分"];
            } else {
                // ﾒﾆｭｰ起動の場合：出力機能を使う店舗が１店舗でもあればすべて表示、なければ非表示
                $outputReportKubun = $dao->selectOutputReportKubunMaxValue($meisaiFormData["kigyoCode"]);
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $errorMessage = $this->getMessage($resultCode);
            $this->logger->error('Tbr240Controller->loadView02：明細データ取得失敗：' . strval($e));
            $this->set(compact('resultCode', 'errorMessage'));
            return;
        }

        $pagingData = new PagingItem();
        try {
            // 制限ログオンキーのセット
            $dao->setRestrictedLogonKey($this->_restrictedLogonKey);

            // ワーク作成
            if ($meisaiFormData["isCreatedWork"] === "0") {
                $dao->insertWorkWorkingList($meisaiFormData, $kintaiMasterList);
            }

            if ($meisaiFormData["searchFromTimeRecorder"] === "1") {
                // ﾀｲﾑﾚｺｰﾀﾞｰから起動の場合は一括表示
                $workingList = $dao->selectWorkingListDataList($meisaiFormData);
                $pagingData->page = 1;
                $pagingData->total = count($workingList);
                $pagingData->limit = $pagingData->total;
                $pagingData->data = $workingList;
            } else {
                // ﾒﾆｭｰから起動の場合はページャー表示
                $pagingData->limit = (int)$meisaiFormData['limit'];
                $pagingData->page = (int)$meisaiFormData['page'];
                $pagingData = $dao->selectWorkingListPagingData($meisaiFormData, $pagingData);
            }
            if ($pagingData->total === 0) {
                $errorMessage = "対象データはありませんでした。";
            }

            // 本日日付の設定
            $meisaiFormData["today"] = date_create($meisaiFormData["today"])->format('Y/m/d');

        } catch (AspitRecordLimitOverException $e) {
            // 検索対象データが多すぎる場合のエラー
            $resultCode = self::RESULT_CODE_AMOUNT_OVER;
            $errorMessage = $this->getMessage($resultCode);
            $this->logger->error('Tbr240Controller->loadView02：検索対象データ過多');
            $this->set(compact('resultCode', 'errorMessage'));
            return;

        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $errorMessage = $this->getMessage($resultCode);
            $this->logger->error('Tbr240Controller->loadView02：勤務中データ取得失敗：' . strval($e));
            $this->set(compact('resultCode', 'errorMessage'));
            return;
        }

        // シフト表示用の情報を取得
        $shiftDisplaySetting = [];
        $shiftList = [];
        $shiftDisplayClassList = [];
        if ($meisaiFormData["searchFromTimeRecorder"] === "1") {
            $nowYM = substr($meisaiFormData["today"], 0, 7);
            $beforeYM = date_create(substr($meisaiFormData["today"], 0, 7) . "/01")->modify("-1 month")->format("Y/m");
            $meisaiFormData = $meisaiFormData
                +
                [
                    "beforeMonthStartDate" => $beforeYM . "/01",
                    "beforeMonthEndDate"   => $beforeYM . "/31",
                    "todayMonthStartDate"  => $nowYM . "/01",
                    "todayMonthEndDate"    => $nowYM . "/31",
                ];
            //シフト表示設定情報（初期値を現在時刻-2時間とする（表示範囲の都合））
            $graphFirstHour = date_create("now")->modify("-2 hour")->format("H");
            // 一時間進む/戻るを加味した表示時間範囲の設定
            if (array_key_exists("graphFirstHour", $meisaiFormData) && $meisaiFormData["onLoadViewShift"] === "1") {
                $meisaiFormData["graphFirstHour"] += $meisaiFormData["addHour"];
                if ($meisaiFormData["graphFirstHour"] < 0) {
                    $meisaiFormData["graphFirstHour"] += 24;
                } else if ($meisaiFormData["graphFirstHour"] > 23) {
                    $meisaiFormData["graphFirstHour"] -= 24;
                }
                $graphFirstHour = $meisaiFormData["graphFirstHour"];
            } else {
                $meisaiFormData["graphFirstHour"] = $graphFirstHour;
            }
            // 進む・戻るボタン表示制御
            $shiftDisplaySetting["canChangeTimeBefore"] = true;
            $shiftDisplaySetting["canChangeTimeAfter"] = true;
            $prevCount = array_key_exists("prevCount", $meisaiFormData) ? $meisaiFormData["prevCount"] : 0;
            $nextCount = array_key_exists("nextCount", $meisaiFormData) ? $meisaiFormData["nextCount"] : 0;
            if ((int)$meisaiFormData["addHour"] < 0) {
                $prevCount += 1;
                $nextCount -= 1;
            } else if ((int)$meisaiFormData["addHour"] > 0) {
                $prevCount -= 1;
                $nextCount += 1;
            }
            if ($prevCount >= 10) {
                $shiftDisplaySetting["canChangeTimeBefore"] = false;
            } else if ($nextCount >= 10) {
                $shiftDisplaySetting["canChangeTimeAfter"] = false;
            }
            $meisaiFormData["prevCount"] = $prevCount;
            $meisaiFormData["nextCount"] = $nextCount;
            $shiftDisplaySetting["timeLine"] = [
                "1" => (int)$graphFirstHour,
                "2" => $graphFirstHour + 1 > 23 ? $graphFirstHour - 24 + 1 : $graphFirstHour + 1,
                "3" => $graphFirstHour + 2 > 23 ? $graphFirstHour - 24 + 2 : $graphFirstHour + 2,
                "4" => $graphFirstHour + 3 > 23 ? $graphFirstHour - 24 + 3 : $graphFirstHour + 3,
                "5" => $graphFirstHour + 4 > 23 ? $graphFirstHour - 24 + 4 : $graphFirstHour + 4,
            ];
            try {
                // 現在時刻-2時間から表示を行うので、システム時刻-2時間とする
                $serverDate = date_create("now")->modify("-2 hour")->format("Y/m/d") . " " . str_pad((string)$shiftDisplaySetting["timeLine"][1], 2, "0", STR_PAD_LEFT) . ":00:00";

                // シフト表情報取得
                $shiftList = $dao->selectShiftTimeDataList($meisaiFormData, $serverDate, $kintaiMasterList);

                // シフト表表示用の設定リスト
                $shiftDisplayClassList = $this->getConvertedShiftData($pagingData->data, $shiftList, $shiftDisplaySetting["timeLine"]);
            } catch (AspitException $e) {
                $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
                $errorMessage = $this->getMessage($resultCode);
                $this->logger->error('Tbr240Controller->loadView02：シフトデータ取得失敗：' . strval($e));
                $this->set(compact('resultCode', 'errorMessage'));
                return;
            }
        }

        //View変数の初期化
        $this->set(compact('pagingData', 'resultCode', 'meisaiFormData', 'shiftDisplaySetting', 'shiftDisplayClassList', 'shiftList', 'outputReportKubun', 'fcmode', 'errorMessage'));
    }

    /**
     * 帳票待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr240/wait-pdf で呼ばれる。
     */
    public function waitPdf()
    {
        $this->logger->operation('帳票待ち合わせ処理');
        $this->logger->debug('Tbr240Controller->waitPdf：帳票待ち合わせ処理：' . var_export($this->request->getData(), TRUE));

        //終了判定処理
        $requestData = $this->request->getData();
        $dao = new Tbr240Dao($this);
        try {
            $fileInfo = $dao->selectPdfSaveInfo($requestData['shoriId']);
            if (count($fileInfo) <= 0) {
                $result = ['shoriId' => $requestData['shoriId'], 'resultCode' => CODE_DB_ERROR, 'resultMessage' => $this->getMessage(CODE_DB_ERROR)];
            } else {
                if ($fileInfo["StatusCode"] === "100") {
                    $result = ['shoriId' => $requestData['shoriId'], 'resultCode' => CODE_SUCCESSFUL, 'resultMessage' => "", 'fileName' => $fileInfo["FileName"]];
                } else if ($fileInfo["StatusCode"] === "998") {
                    $result = ['shoriId' => $requestData['shoriId'], 'resultCode' => CODE_NO_RECORD, 'resultMessage' => $this->getMessage(CODE_NO_RECORD)];
                } else if ($fileInfo["StatusCode"] === "999") {
                    $result = ['shoriId' => $requestData['shoriId'], 'resultCode' => CODE_COMMAND_ERROR, 'resultMessage' => $this->getMessage(CODE_COMMAND_ERROR)];
                } else {
                    $result = ['shoriId' => $requestData['shoriId'], 'resultCode' => CODE_PROCESSING, 'resultMessage' => $this->getMessage(CODE_PROCESSING)];
                }
            }
        } catch (AspitException $e) {
            // error
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf230Controller->openWorkingList：dao->selectWorkingList：' . strval($e));
            $result = ['shoriId' => $requestData['shoriId'], 'resultCode' => $resultCode, 'resultMessage' => $this->getMessage($resultCode)];
        }


        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set($result);
    }

    /**
     * シフト表表示用の設定の取得
     * シフト表の表示範囲内でセルの色付けを行うためのクラス・IDを取得する
     *
     * @param array $workingList  勤務一覧データリスト
     * @param array $shiftList    シフトデータリスト
     * @param array $timeLineList 表示時間リスト
     * @return array シフト表表示用の設定リスト
     */
    private function getConvertedShiftData(array $workingList, array $shiftList, array $timeLineList): array
    {

        $nowDateTime = date_create("now")->format("Y/m/d H:i:s");
        $nowHour = date_create("now")->format("H");
        $nowMinutes = date_create("now")->format("i");
        $minutesLineList = ["1" => "00", "2" => "15", "3" => "30", "4" => "45"];
        $shiftDisplayClassList = [];

        // 勤務一覧の実績・シフトデータに対し、表示範囲の時間内(前後2時間、15分刻み)のHTML用のクラス・IDを設定する
        foreach ($workingList as $key => $value) {
            foreach ($timeLineList as $timeLineKey => $time) {
                $time = str_pad((string)$time, 2, "0", STR_PAD_LEFT);
                foreach ($minutesLineList as $minutesLineKey => $minutes) {

                    // 出勤予定セルクラス名・ID名を設定する
                    $tmpPlanClassName = "";
                    foreach ($shiftList[$value["入力店舗CD"]] as $shiftData) {
                        // 対象の勤務一覧情報に対し、同社員CD＆同年月日のシフトデータをあてこむ
                        if ($shiftData["社員CD"] !== $value["社員CD"]) continue;
                        if ($shiftData["年月日"] !== $value["年月日"]) continue;

                        if ($shiftData["出勤時間"] !== "") {
                            if ($shiftData["退勤時間"] === "") {

                                // シフト上勤務中のデータで、対象のセルが色付け対象か（クラスを追加するか）を判断する
                                if ($shiftData["出勤時間"] <= $nowHour . ":" . $nowMinutes) {
                                    // 通常
                                    if ($shiftData["出勤時間"] <= $time . ":" . $minutes && $time . ":" . $minutes < $nowHour . ":" . $nowMinutes) {
                                        $tmpPlanClassName = "color-plan-work";
                                    }
                                } else {
                                    // 日またぎ
                                    if ($shiftData["出勤時間"] <= ($time + 24) . ":" . $minutes && ($time + 24) . ":" . $minutes < ($nowHour + 24) . ":" . $nowMinutes) {
                                        $tmpPlanClassName = "color-plan-work";
                                    }
                                }
                            } else {

                                // シフト上退勤済みのデータで、対象のセルが色付け対象か（クラスを追加するか）を判断する
                                // 表示範囲に過去時刻が含まれるためのチェック
                                if ($shiftData["出勤時間"] > $shiftData["退勤時間"]) {
                                    // 日またぎ
                                    $endHour = substr($shiftData["退勤時間"], 0, 2) + 24;
                                } else {
                                    // 通常
                                    $endHour = substr($shiftData["退勤時間"], 0, 2);
                                }
                                $endMinutes = substr($shiftData["退勤時間"], 3, 2);

                                // 対象セルが出勤～退勤時間ないならば色付け対象とする（クラスを追加）
                                if ($shiftData["出勤時間"] <= $time . ":" . $minutes && $time . ":" . $minutes < $endHour . ":" . $endMinutes) {
                                    $tmpPlanClassName = "color-plan-work";
                                }
                            }
                        }
                    }

                    // 実績セルクラス名・ID名を設定する
                    $tmpRealClassName = "";
                    if ($value["入店時間"] !== "" && $value["打刻区分"] !== "1") {
                        if ($value["退店時間"] === "") {
                            // 打刻の秒まるめを考慮して未来時刻の打刻は除外
                            if ($value["年月日"] . " " . $value["入店時間"] . ":00" <= $nowDateTime) {
                                // 勤務中のデータで、対象のセルが色付け対象か（クラスを追加するか）を判断する
                                if ($value["入店時間"] <= $nowHour . ":" . $nowMinutes) {
                                    // 通常
                                    if ($value["入店時間"] <= $time . ":" . $minutes && $time . ":" . $minutes <= $nowHour . ":" . $nowMinutes) {
                                        $tmpRealClassName = "color-real-work";
                                    }
                                } else {
                                    // 日またぎ
                                    if ($value["入店時間"] <= ($time + 24) . ":" . $minutes && ($time + 24) . ":" . $minutes <= ($nowHour + 24) . ":" . $nowMinutes) {
                                        $tmpRealClassName = "color-real-work";
                                    }
                                }
                            }
                        } else {
                            // 退勤済みのデータで、対象のセルが色付け対象か（クラスを追加するか）を判断する
                            // 表示範囲に過去時刻が含まれるためのチェック
                            if ($value["入店時間"] > $value["退店時間"]) {
                                // 日またぎ
                                $endHour = substr($value["退店時間"], 0, 2) + 24;
                            } else {
                                // 通常
                                $endHour = substr($value["退店時間"], 0, 2);
                            }
                            $endMinutes = substr($value["退店時間"], 3, 2);

                            // 対象セルが出勤～退勤時間ないならば色付け対象とする（クラスを追加）
                            if ($value["入店時間"] <= $time . ":" . $minutes && $time . ":" . $minutes <= $endHour . ":" . $endMinutes) {
                                $tmpRealClassName = "color-real-work";
                            }
                        }
                    }

                    // 勤務一覧の各表示行に対し、時間・分単位でシフト・実績の表示用クラス名＆IDをセット
                    $shiftDisplayClassList[$key][$timeLineKey][$minutesLineKey] = [
                        "planClassName" => $tmpPlanClassName,
                        "planIdName"    => "graphTimePlan_" . $timeLineKey . "_" . $minutes,
                        "realClassName" => $tmpRealClassName,
                        "realIdName"    => "graphTimeReal_" . $timeLineKey . "_" . $minutes,
                    ];
                }
            }
        }

        return $shiftDisplayClassList;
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
