<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\Tbf200Dao;
use Exception;


/**
 * 「勤怠データダウンロード」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kintai/tbf200/ と対応。
 *
 * @category Controller
 * @version  Rev 18.8.27  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 * @version  Rev 18.11.1  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 * @version  Rev 19.3.22  No.17_089 勤怠大改修PJ_3次（s-682） 六適用区分変換対応 by 吉村
 * @version  Rev 19.10.17 No.19_030 勤怠データダウンロードレスポンス対応の件(s-1000) by 吉村み
 * @version  Rev 20.11.16 No.108 勤怠データダウンロードのパターン項目追加（s-1035） by 松尾
 * @version  Rev 24.4.24  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 鷺山
 * @version  Rev 24.11.08 V2A9-1023 有休管理新機能の追加（2次）（s-1106）_退職者の非表示設定が反映されない(help-12731) by 松本
 */
class Tbf200Controller extends BaseAspitKintaiController
{
    /** 画面Revision。 */
    const REVISION = '24.4.24';

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    //region 定数
    /** 有休データ用ワーク登録上限件数・本番環境のTBP211.configのMaxDataCountと値を合わせておく */
    const INSERT_LIMIT = 50000;

    //DLパターン区分
    /** @var string DLパターン区分：従業員情報 */
    const DL_PATTERN_EMPLOYEE = '1';
    /** @var string DLパターン区分：勤怠実績 */
    const DL_PATTERN_KINTAI = '2';
    /** @var string DLパターン区分：有休管理表情報 */
    const DL_PATTERN_PAID_HOLIDAY_MNG = '3';
    /** @var string DLパターン区分：有休履歴一覧情報 */
    const DL_PATTERN_PAID_HOLIDAY_HST = '4';

    //検索条件：対象データ
    /** @var string 対象データ：勤怠実績 */
    const TARGET_DATA_KINTAI = '1';
    /** @var string 対象データ：従業員情報 */
    const TARGET_DATA_EMPLOYEE_INFO = '2';
    /** @var string 対象データ：従業員履歴 */
    const TARGET_DATA_EMPLOYEE_HISTORY = '3';
    /** @var string 対象データ：有休管理表情報 */
    const TARGET_DATA_PAID_HOLIDAY_MNG = '4';
    /** @var string 対象データ：有休履歴一覧情報 */
    const TARGET_DATA_PAID_HOLIDAY_HST = '5';

    //検索条件：検索条件(対象範囲区分)
    /** @var string 検索条件：月度 */
    const SEARCH_CONDITION_GETSUDO = '1';
    /** @var string 検索条件：日付 */
    const SEARCH_CONDITION_DATE = '2';

    //検索条件：対象期間
    /** @var string 対象期間：単日(月)指定 */
    const TARGET_PERIOD_SINGLE = '1';
    /** @var string 対象期間：範囲指定 */
    const TARGET_PERIOD_RANGE = '2';

    //検索条件：表示対象データ
    /** @var string 表示対象データ：現在の所属店舗 */
    const DISPLAY_TENPO_AFFILIATION = '1';
    /** @var string 表示対象データ：入力店舗 */
    const DISPLAY_TENPO_SELECTED = '2';

    //検索条件：退職者
    /** @var string 退職者：表示 */
    const RETIREE_DISPLAY = '1';
    /** @var string 退職者：非表示 */
    const RETIREE_DISPLAY_NONE = '0';

    //検索条件：従業員コード
    /** @var string 従業員コード：値指定 */
    const EMPLOYEE_CODE_VALUE = '1';
    /** @var string 従業員コード：範囲指定 */
    const EMPLOYEE_CODE_RANGE = '2';

    //検索条件：DL対象
    /** @var string DL対象：全て */
    const DL_TARGET_ALL = '0';
    /** @var string DL対象：絞り込む */
    const DL_TARGET_NARROW = '1';

    //検索条件：圧縮形式
    /** @var string 圧縮形式：CAB形式 */
    const ARCHIVE_TYPE_CAB = '1';
    /** @var string 圧縮形式：ZIP形式 */
    const ARCHIVE_TYPE_ZIP = '2';
    /** @var string 圧縮形式：非圧縮 */
    const ARCHIVE_TYPE_NONE = '3';

    //勤怠パターン
    /** @var string 勤怠パターン：勤怠 */
    const KINTAI_PTN_KINTAI = '1';
    /** @var string 勤怠パターン：勤怠集計 */
    const KINTAI_PTN_SUM = '2';
    /** @var string 勤怠パターン：勤怠集計_年月 */
    const KINTAI_PTN_SUM_NENGETSU = '3';
    /** @var string 勤怠パターン：勤怠_乖離時間 */
    const KINTAI_PTN_KINTAI_GAP = '6';
    /** @var string 勤怠パターン：勤怠集計_六適用区分 */
    const KINTAI_PTN_SUM_SIX_APP = '7';
    /** @var string 勤怠パターン：勤怠集計_六適用区分まとめ */
    const KINTAI_PTN_SUM_SIX_APP_M = '8';
    /** @var string 勤怠パターン：勤怠集計_算出残業時間 */
    const KINTAI_PTN_SUM_OVERTIME = '9';
    /** @var string 勤怠パターン：勤怠_応援店舗別集計 */
    const KINTAI_PTN_KINTAI_OUEN_SUM = '10';
    /** @var string 勤怠パターン：勤怠集計_六適用区分変換まとめ */
    const KINTAI_PTN_SUM_SIX_APP_CONVERT_M = '11';
    /** @var string 勤怠パターン：有休管理表情報 */
    const KINTAI_PTN_PAID_HOLIDAY_MNG = '12';
    /** @var string 勤怠パターン：有休履歴一覧情報 */
    const KINTAI_PTN_PAID_HOLIDAY_HST = '13';

    //[L_勤怠データ_定期出力結果].[処理結果区分]
    /** @var string 処理結果区分：処理中 */
    const SHORI_RESULT_KUBUN_PROCESSING = '0';
    /** @var string 処理結果区分：失敗 */
    const SHORI_RESULT_KUBUN_ERROR = '1';
    /** @var string 処理結果区分：データ無し */
    const SHORI_RESULT_KUBUN_NO_RECORD = '8';
    /** @var string 処理結果区分：成功 */
    const SHORI_RESULT_KUBUN_SUCCESS = '9';
    //endregion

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
     * URL:/ASPIT_BASE/food/kintai/tbf200/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->operation('抽出条件入力画面初期表示');
        $this->logger->debug('「勤怠データダウンロード」画面初期表示');
        $this->logger->debug('Tbf200Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(2010, 0);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $dao = new Tbf200Dao($this);
        $minYear = date_create_immutable()->modify('-1 year')->format('Y');
        $maxYear = date_create_immutable()->modify('+1 year')->format('Y');

        //[M_勤怠基本]データ取得
        $this->logger->debug('Tbf200Controller->index：[M_勤怠基本]データ取得');
        $kintaiBase = $dao->selectExistKintaiMaster($this->getWorkComCode());
        if (!$kintaiBase) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
            return;
        }

        //・システム年度の取得
        $sysNendo = $dao->selectSysNendo();
        $this->logger->debug('Tbf200Controller->index：$sysNendo＝' . $sysNendo);

        //・有休取得目標警告月数の取得
        $monthCount = $dao->selectMonthCount();
        $this->logger->debug('Tbf200Controller->index：$monthCount＝' . $monthCount);

        //フォームデータ作成
        $searchFormData = [
            'targetDate'      => date_create_immutable()->format(DateTimeUtility::DATE),
            'targetYm'        => date_create_immutable()->format('Y/m'),
            'tenpo'           => '',
            'requireKigyoFlg' => '0',
        ];

        //月度時企業選択必須フラグを取得する
        if ($this->getFCMode() === FcMode::FC_SEE) {
            $fcTenpoSetting = $dao->selectFcTenpoSetting();
            if ($fcTenpoSetting === '0') {
                //ＦＣ店舗設定：ﾁｪｯｸ無しの場合
                $searchFormData['requireKigyoFlg'] = '1';
            }
        }

        //店舗ログイン時は店舗コードを設定する
        if ($this->isTenpo()) {
            $searchFormData["tenpo"] = sprintf('%08d', $this->getWorkComCode()) . sprintf('%04d', $this->getWorkBrcCode());
        }

        //・必須マスタ存在チェック
        //[M_勤怠データ_DLパターン]の存在チェック
        $existDownloadPattern = $dao->selectExistDownloadPattern();
        if (!$existDownloadPattern) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, 'パターン'));
            return;
        }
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

        //[M_勤怠データ_DLパターン]のレコードを取得
        $this->logger->debug('Tbf200Controller->index：[M_勤怠データ_DLパターン]のレコードを取得');
        $dlPatternEmp = $dao->selectDownloadPatternInfo(self::DL_PATTERN_EMPLOYEE);
        $dlPatternKin = $dao->selectDownloadPatternInfo(self::DL_PATTERN_KINTAI);
        $dlPatternPaidHolidayMng = $dao->selectDownloadPatternInfo(self::DL_PATTERN_PAID_HOLIDAY_MNG);
        $dlPatternPaidHolidayHst = $dao->selectDownloadPatternInfo(self::DL_PATTERN_PAID_HOLIDAY_HST);
        $dlPatternEmpKv = [];
        $dlPatternKinKv = [];
        $dlPatternPaidHolidayMngKv = [];
        $dlPatternPaidHolidayHstKv = [];
        $dlPatternEmpKvHid = [];
        $dlPatternKinKvHid = [];
        $dlPatternPaidHolidayMngKvHid = [];
        $dlPatternPaidHolidayHstKvHid = [];

        foreach ($dlPatternEmp as $row) {
            $dlPatternEmpKv[sprintf('%04d', $row['パターンCD']) . sprintf('%02d', $row['勤怠パターン'])] = $row['パターン名称'];
        }
        foreach ($dlPatternKin as $row) {
            $dlPatternKinKv[sprintf('%04d', $row['パターンCD']) . sprintf('%02d', $row['勤怠パターン'])] = $row['パターン名称'];
        }
        foreach ($dlPatternPaidHolidayMng as $row) {
            $dlPatternPaidHolidayMngKv[sprintf('%04d', $row['パターンCD']) . sprintf('%02d', $row['勤怠パターン'])] = $row['パターン名称'];
        }
        foreach ($dlPatternPaidHolidayHst as $row) {
            $dlPatternPaidHolidayHstKv[sprintf('%04d', $row['パターンCD']) . sprintf('%02d', $row['勤怠パターン'])] = $row['パターン名称'];
        }
        foreach ($dlPatternEmp as $row) {
            $dlPatternEmpKvHid[sprintf('%04d', $row['パターンCD']) . sprintf('%02d', $row['勤怠パターン'])] = $row['DLファイル名'];
        }
        foreach ($dlPatternKin as $row) {
            $dlPatternKinKvHid[sprintf('%04d', $row['パターンCD']) . sprintf('%02d', $row['勤怠パターン'])] = $row['DLファイル名'];
        }
        foreach ($dlPatternPaidHolidayMng as $row) {
            $dlPatternPaidHolidayMngKvHid[sprintf('%04d', $row['パターンCD']) . sprintf('%02d', $row['勤怠パターン'])] = $row['DLファイル名'];
        }
        foreach ($dlPatternPaidHolidayHst as $row) {
            $dlPatternPaidHolidayHstKvHid[sprintf('%04d', $row['パターンCD']) . sprintf('%02d', $row['勤怠パターン'])] = $row['DLファイル名'];
        }

        if (!$dlPatternEmp) {
            $dlPatternEmpKv = ['0' => ''];
            $dlPatternEmpKvHid = ['0' => ''];
        }
        if (!$dlPatternKin) {
            $dlPatternKinKv = ['0' => ''];
            $dlPatternKinKvHid = ['0' => ''];
        }
        if (!$dlPatternPaidHolidayMng) {
            $dlPatternPaidHolidayMngKv = ['0' => ''];
            $dlPatternPaidHolidayMngKvHid = ['0' => ''];
        }
        if (!$dlPatternPaidHolidayHst) {
            $dlPatternPaidHolidayHstKv = ['0' => ''];
            $dlPatternPaidHolidayHstKvHid = ['0' => ''];
        }

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_LAYER_DOWNLOAD_HISTORY', 'tbf200', 'loadLayerDownloadHistory');
        $this->addJsUrlParameter('URL_LOAD_LAYER_PERIODIC_OUTPUT_HISTORY', 'tbf200', 'loadLayerPeriodicOutputHistory');
        $this->addJsUrlParameter('URL_INSERT_DOWN_LOAD_LOG', 'tbf200', 'insertDownLoadLog');
        $this->addJsUrlParameter('URL_WAIT_BATCH', 'tbf200', 'waitBatch');
        $this->addJsUrlParameter('URL_GET_TARGET_DATA_INFO', 'tbf200', 'getTargetDataInfo');
        $this->addJsNumberParameter('MIN_YEAR', $minYear);
        $this->addJsNumberParameter('MAX_YEAR', $maxYear);
        $this->addJsStringParameter('FC_MODE', $this->getFCMode());
        $this->addJsBoolParameter('IS_POPUP', $this->isPopupRequest());
        $this->addJsNumberParameter('SYSTEM_NENDO', $sysNendo);

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData', 'minYear', 'maxYear', 'dlPatternEmpKv', 'dlPatternKinKv', 'dlPatternEmpKvHid', 'dlPatternKinKvHid', 'dlPatternEmp', 'dlPatternKin', 'dlPatternPaidHolidayMngKv', 'dlPatternPaidHolidayMngKvHid', 'dlPatternPaidHolidayHstKv', 'dlPatternPaidHolidayHstKvHid', 'sysNendo', 'monthCount'));
    }

    /**
     * 登録処理(ダウンロード)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf200/insertDownLoadLog で呼ばれる。
     *
     * ※現在の命名規則・テンプレートに従うならば、「kickExeDownload（ダウンロード開始処理）」と命名すべき処理。
     */
    public function insertDownLoadLog()
    {
        $this->logger->operation('ダウンロード起動処理');
        $this->logger->debug('Tbf200Controller->insertDownLoadLog：登録処理(ダウンロード)' . var_export($this->request->getData(), TRUE));
        $temp = '';

        //・変数初期化処理
        $searchFormData = $this->request->getData()
            + [
                'createDateTime'          => date_create_immutable()->format(DateTimeUtility::DATE_TIME_MS),
                'kigyo'                   => '0',
                'employeeKubun_Shain'     => '0',
                'employeeKubun_Part'      => '0',
                'employeeKubun_Arbeit'    => '0',
                'employeeCode_To'         => '',
                'kanriKubun1'             => '',
                'kanriKubun2'             => '',
                'kanriKubun3'             => '',
                'outputNoWork'            => '0',
                'dlTarget'                => '0',
                'dlTarget_Error'          => '0',
                'dlTarget_Modify'         => '0',
                'dlTarget_NotExistDakoku' => '0',
                'targetDateShain_From'    => '',
                'targetDateShain_To'      => '',
                'targetDatePA_From'       => '',
                'targetDatePA_To'         => '',
                'targetDate_From'         => '',
                'targetDate_To'           => '',
                'tenpoKubun'              => $this->getTenpoKubun(),
                'baseDate'                => $this->getBaseDate(),
                'filterUnused'            => '0',
                'monthCount'              => '',
            ];
        if ($searchFormData['downloadFileName'] === '') {
            $searchFormData['downloadFileName'] = $searchFormData['downloadFileNameLabel'];
        }
        if ($searchFormData['dataKubun'] == self::TARGET_DATA_PAID_HOLIDAY_HST) {
            // 有休履歴一覧情報の場合、右記固定...検索条件：日付、対象期間：範囲指定
            $searchFormData['targetRangeKubun'] = self::SEARCH_CONDITION_DATE;
            $searchFormData['targetDateRange'] = self::TARGET_PERIOD_RANGE;
        }
        switch ($searchFormData['targetRangeKubun']) {
            case self::SEARCH_CONDITION_GETSUDO:
                //検索条件：月度
                if ($searchFormData['targetDateRange'] === self::TARGET_PERIOD_SINGLE) {
                    $searchFormData['targetDate_From'] = $searchFormData['targetYmFrom'];
                    $searchFormData['targetDate_To'] = $searchFormData['targetYmFrom'];
                } else {
                    $searchFormData['targetDate_From'] = $searchFormData['targetYmFrom'];
                    $searchFormData['targetDate_To'] = $searchFormData['targetYmTo'];
                }
                break;
            case self::SEARCH_CONDITION_DATE:
                //検索条件：日付
                if ($searchFormData['targetDateRange'] === self::TARGET_PERIOD_SINGLE) {
                    $searchFormData['targetDate_From'] = $searchFormData['targetDateFrom'];
                    $searchFormData['targetDate_To'] = $searchFormData['targetDateFrom'];
                } else {
                    $searchFormData['targetDate_From'] = $searchFormData['targetDateFrom'];
                    $searchFormData['targetDate_To'] = $searchFormData['targetDateTo'];
                }
                break;
            default:
                //検索条件：年度 または 対象データ=2:従業員情報（disabledのためnull）の場合、空文字登録
                break;
        }
        //検索条件：従業員コード
        if ($searchFormData['dataKubun'] === '5') {
            $searchFormData['employeeCode_From'] = $searchFormData['employeeCode'];
            $searchFormData['employeeCode_To'] = $searchFormData['employeeCode_From'];
        }
        if ($searchFormData['employeeCode_Method'] === self::EMPLOYEE_CODE_VALUE) {
            //従業員コード：値指定
            $searchFormData['employeeCode_To'] = $searchFormData['employeeCode_From'];
        }
        $dao = new Tbf200Dao($this);
        $kintaiMasterDao = new KintaiMasterDao($this);

        try {
            //処理IDが発行済(再表示)の場合はDB登録およびバッチ起動を行わずに抜ける
            if ($this->notEmpty($searchFormData['shoriId'])) {
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '';
                $shoriId = $searchFormData['shoriId'];
                $batchId = '';
                //結果返却
                $this->set(compact('resultCode', 'resultMessage', 'shoriId', 'batchId'));
                return;
            }
            //データ取得時アクセスログの出力
            switch ($searchFormData['dataKubun']) {
                case self::TARGET_DATA_KINTAI:
                    //勤怠実績
                    $temp = '勤怠データダウンロード【' . $searchFormData['downloadPatternName'] . '】';
                    break;
                case self::TARGET_DATA_EMPLOYEE_INFO:
                    //従業員情報
                    $temp = '従業員情報【' . $searchFormData['downloadPatternName'] . '】';
                    break;
                case self::TARGET_DATA_EMPLOYEE_HISTORY:
                    //従業員履歴
                    $temp = '従業員履歴【' . $searchFormData['downloadPatternName'] . '】';
                    break;
                case self::TARGET_DATA_PAID_HOLIDAY_MNG:
                    // 有休管理表情報
                    $temp = '有休管理表情報【' . $searchFormData['downloadPatternName'] . '】';
                    break;
                case self::TARGET_DATA_PAID_HOLIDAY_HST:
                    // 有休履歴一覧情報
                    $temp = '有休履歴一覧情報【' . $searchFormData['downloadPatternName'] . '】';
                    break;
            }
            $this->logger->access($temp);

            $kintaiPattern = ltrim(substr($searchFormData['downloadPatternKin'], 4, 2), '0');
            //対象期間の算出
            switch ($searchFormData['dataKubun']) {
                case self::TARGET_DATA_EMPLOYEE_INFO:
                    //対象データが「従業員情報」の場合、作成日時をセット
                    $createDateTime = date_create_immutable($searchFormData['createDateTime'])->format(DateTimeUtility::DATE);
                    $searchFormData['targetDateShain_From'] = $createDateTime;
                    $searchFormData['targetDateShain_To'] = $createDateTime;
                    $searchFormData['targetDatePA_From'] = $createDateTime;
                    $searchFormData['targetDatePA_To'] = $createDateTime;
                    break;
                case self::TARGET_DATA_PAID_HOLIDAY_MNG:
                    //対象データが「有休管理表情報」の場合、年度でワークに登録済みなので、年月日条件は無し
                    $searchFormData['targetDateShain_From'] = '';
                    $searchFormData['targetDateShain_To'] = '';
                    $searchFormData['targetDatePA_From'] = '';
                    $searchFormData['targetDatePA_To'] = '';
                    break;
                default:
                    //対象データが「従業員情報」「有休管理情報」でない場合
                    if ($searchFormData['targetRangeKubun'] === self::SEARCH_CONDITION_GETSUDO) {
                        //検索条件が「月度」の場合
                        switch ($kintaiPattern) {
                            case self::KINTAI_PTN_SUM:
                            case self::KINTAI_PTN_SUM_NENGETSU:
                            case self::KINTAI_PTN_SUM_SIX_APP:
                            case self::KINTAI_PTN_SUM_SIX_APP_M:
                            case self::KINTAI_PTN_SUM_SIX_APP_CONVERT_M:
                            case self::KINTAI_PTN_SUM_OVERTIME:
                                //勤怠集計 or 勤怠集計_年月 or 勤怠集計_六適用区分 or 勤怠集計_六適用区分まとめ or 勤怠集計_六適用区分変換まとめ or 勤怠集計_算出残業時間 の場合、"01"日固定
                                if ($searchFormData['targetDateRange'] === self::TARGET_PERIOD_SINGLE) {
                                    $targetYm = $searchFormData['targetYmFrom'] . '/01';
                                    $searchFormData['targetDateShain_From'] = $targetYm;
                                    $searchFormData['targetDateShain_To'] = $targetYm;
                                    $searchFormData['targetDatePA_From'] = $targetYm;
                                    $searchFormData['targetDatePA_To'] = $targetYm;
                                } else {
                                    $targetYmFrom = $searchFormData['targetYmFrom'] . '/01';
                                    $targetYmTo = $searchFormData['targetYmTo'] . '/01';
                                    $searchFormData['targetDateShain_From'] = $targetYmFrom;
                                    $searchFormData['targetDateShain_To'] = $targetYmTo;
                                    $searchFormData['targetDatePA_From'] = $targetYmFrom;
                                    $searchFormData['targetDatePA_To'] = $targetYmTo;
                                }
                                break;
                            default:
                                //[TMP_店舗別勤怠基本]データ取得
                                $this->logger->debug('Tbf200Controller->insertDownLoadLog：[TMP_店舗別勤怠基本]データ取得');
                                $tmpKintaiMaster = $kintaiMasterDao->selectTmpKintaiMaster($this->getWorkComCode(), ['0' => $this->getWorkBrcCode()]);
                                $kintaiMaster_tenpo = $tmpKintaiMaster[$this->getWorkBrcCode()];
                                $shimeDay = $kintaiMaster_tenpo->getByColName('締日');
                                $getsudoFlg = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞ');
                                $shimeDayPa = $kintaiMaster_tenpo->getByColName('締日PA');
                                $getsudoFlgPa = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞPA');
                                if ($searchFormData['targetDateRange'] === self::TARGET_PERIOD_SINGLE) {
                                    //対象期間が「単月指定」の場合
                                    $result = $this->getGetsudoDate($searchFormData['targetYmFrom'], $shimeDay, $getsudoFlg);
                                    $searchFormData['targetDateShain_From'] = $result['from'];
                                    $searchFormData['targetDateShain_To'] = $result['to'];
                                    $result = $this->getGetsudoDate($searchFormData['targetYmFrom'], $shimeDayPa, $getsudoFlgPa);
                                    $searchFormData['targetDatePA_From'] = $result['from'];
                                } else {
                                    //対象期間が「範囲指定」の場合
                                    $result = $this->getGetsudoDate($searchFormData['targetYmFrom'], $shimeDay, $getsudoFlg);
                                    $searchFormData['targetDateShain_From'] = $result['from'];
                                    $result = $this->getGetsudoDate($searchFormData['targetYmTo'], $shimeDay, $getsudoFlg);
                                    $searchFormData['targetDateShain_To'] = $result['to'];
                                    $result = $this->getGetsudoDate($searchFormData['targetYmFrom'], $shimeDayPa, $getsudoFlgPa);
                                    $searchFormData['targetDatePA_From'] = $result['from'];
                                    $result = $this->getGetsudoDate($searchFormData['targetYmTo'], $shimeDayPa, $getsudoFlgPa);
                                }
                                $searchFormData['targetDatePA_To'] = $result['to'];
                                break;
                        }
                    } else {
                        if ($searchFormData['targetDateRange'] === self::TARGET_PERIOD_SINGLE) {
                            //対象期間が「単日指定」の場合
                            $searchFormData['targetDateShain_From'] = $searchFormData['targetDateFrom'];
                            $searchFormData['targetDateShain_To'] = $searchFormData['targetDateFrom'];
                            $searchFormData['targetDatePA_From'] = $searchFormData['targetDateFrom'];
                            $searchFormData['targetDatePA_To'] = $searchFormData['targetDateFrom'];
                        } else {
                            //対象期間が「範囲指定」の場合
                            $searchFormData['targetDateShain_From'] = $searchFormData['targetDateFrom'];
                            $searchFormData['targetDateShain_To'] = $searchFormData['targetDateTo'];
                            $searchFormData['targetDatePA_From'] = $searchFormData['targetDateFrom'];
                            $searchFormData['targetDatePA_To'] = $searchFormData['targetDateTo'];
                        }
                    }
                    break;
            }
            // パターンコード取得
            switch ($searchFormData['dataKubun']) {
                case self::TARGET_DATA_KINTAI: //対象データ：勤怠実績
                    $downloadPattern = $searchFormData['downloadPatternKin'];
                    break;
                case self::TARGET_DATA_PAID_HOLIDAY_MNG://対象データ：有休管理表情報
                    $downloadPattern = $searchFormData['downloadPatternPaidHolidayMng'];
                    break;
                case self::TARGET_DATA_PAID_HOLIDAY_HST://対象データ：有休履歴一覧情報
                    $downloadPattern = $searchFormData['downloadPatternPaidHolidayHst'];
                    break;
                default://対象データ：従業員情報、従業員履歴
                    $downloadPattern = $searchFormData['downloadPatternEmp'];
                    break;
            }
            $searchFormData['patternCode'] = ltrim(substr($downloadPattern, 0, 4), '0');
            // 表示対象データの制御
            if ($searchFormData['dataKubun'] === self::TARGET_DATA_KINTAI) {
                switch ($kintaiPattern) {
                    case self::KINTAI_PTN_SUM:                  //勤怠集計
                    case self::KINTAI_PTN_SUM_NENGETSU:         //勤怠集計_年月
                    case self::KINTAI_PTN_SUM_SIX_APP:          //勤怠集計_六適用区分
                    case self::KINTAI_PTN_SUM_SIX_APP_M:        //勤怠集計_六適用区分まとめ
                    case self::KINTAI_PTN_SUM_SIX_APP_CONVERT_M://勤怠集計_六適用区分変換まとめ
                    case self::KINTAI_PTN_SUM_OVERTIME:         //勤怠集計_算出残業時間
                        //表示対象データ：現在の所属店舗で固定
                        $searchFormData['displayTenpoKubun'] = self::DISPLAY_TENPO_AFFILIATION;
                        break;
                }
            } else {
                //表示対象データ：現在の所属店舗で固定
                $searchFormData['displayTenpoKubun'] = self::DISPLAY_TENPO_AFFILIATION;
            }

            //WB_有休管理表登録処理
            if ($searchFormData['dataKubun'] === self::TARGET_DATA_PAID_HOLIDAY_MNG) {
                if ($dao->insertWBPaidHolidayKanriHyoByCriteria($searchFormData) > Tbf200Controller::INSERT_LIMIT) {
                    //上限オーバーの場合はバッチ起動を行わずに抜ける
                    $resultCode = CODE_SEARCHED_RECORD_LIMIT_OVER;
                    $resultMessage = $this->getMessage($resultCode, Tbf200Controller::INSERT_LIMIT);
                    $this->set(compact('resultCode', 'resultMessage'));
                    return;
                }
            }

            //ワークテーブル登録処理
            $this->logger->debug('Tbf200Controller->insertDownLoadLog：ワークテーブル登録処理');
            $dao->insertSearchConditionToWorkTable($searchFormData);

            //ログテーブル登録処理
            $this->logger->debug('Tbf200Controller->insertDownLoadLog：ログテーブル登録処理');
            $shoriId = $dao->insertDownloadInfoToLogTable($searchFormData, $kintaiPattern);

            //バッチ起動
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TBP211' . DS . 'TBP211.exe 3 ' . $shoriId;
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];

            //バッチエラー時、ログから削除
            if ($result['resultCode'] === CODE_COMMAND_ERROR) {
                $downloadLogDao = new LDownloadLogDao($this);
                $downloadLogDao->deleteDownloadLogAndCriteria($shoriId);
            }

            $resultCode = $result['resultCode'];
            $resultMessage = $result['resultMessage'];
        } catch (AspitException $e) {
            //登録失敗
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf200Controller->insertDownLoadLog：データ登録失敗：' . $e);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'shoriId', 'batchId'));
    }

    /**
     * 待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf200/waitBatch で呼ばれる。
     */
    public function waitBatch()
    {
        $this->logger->operation('待ち合わせ処理');
        $this->logger->debug('Tbf200Controller->waitBatch：待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $downloadLogFormData = $this->request->getData();
        $dao = new Tbf200Dao($this);
        $isBatchErr = false;

        try {
            //バッチの処理ステータスを取得
            if ($this->notEmpty($downloadLogFormData['batchId'])) {
                $result = $this->selectBatchStatus($downloadLogFormData['batchId']);
                if ($result['resultCode'] === CODE_COMMAND_ERROR) {
                    $this->logger->error('Tbf200Controller->waitBatch：バッチ起動失敗：' . $result['resultMessage']);
                    $resultCode = $result['resultCode'];
                    $resultMessage = $result['resultMessage'];
                    $isRedisplay = false;
                    $isBatchErr = true;
                    //結果返却
                    $this->set(compact('resultCode', 'resultMessage', 'isRedisplay', 'isBatchErr'));
                    return;
                }
            }

            //[L_ダウンロードログF]より処理ステータスを取得
            $this->logger->debug('Tbf200Controller->waitBatch：[L_ダウンロードログF]より処理ステータスを取得');
            $shoriStatus = $dao->selectShoriStatus($downloadLogFormData['shoriId']);

            //処理ｽﾃｰﾀｽが100未満の場合は待ち合わせ続行
            if ($shoriStatus < 100) {
                $isRedisplay = true;
            } else {
                $isRedisplay = false;
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf200Controller->waitBatch：処理ステータス取得失敗：' . $e);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'isRedisplay', 'isBatchErr'));
    }

    /**
     * ダウンロード実行履歴レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf200/loadLayerDownloadHistory で呼ばれる。
     */
    public function loadLayerDownloadHistory()
    {
        $this->logger->operation('ダウンロード実行履歴レイヤ表示処理');
        $this->logger->debug('Tbf200Controller->loadLayerDownloadHistory：ダウンロード実行履歴レイヤ表示処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbf200Dao($this);
        $requestData = $this->request->getData();
        try {
            //[L_ダウンロードログF]のレコード取得
            $this->logger->debug('Tbf200Controller->loadLayerDownloadHistory：[L_ダウンロードログF]のレコード取得');
            $searchLog = $dao->selectDownloadLog($requestData);
            if ($searchLog) {
                //[L_ダウンロード検索条件F]のレコード取得
                $this->logger->debug('Tbf200Controller->loadLayerDownloadHistory：[L_ダウンロード検索条件F]のレコード取得');
                $searchCondition = $dao->selectDownloadCriteria($requestData);
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf200Controller->loadLayerDownloadHistory：データ取得失敗：' . $e);
        }
        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'searchLog', 'searchCondition'));
    }

    /**
     * 定期出力実行履歴レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf200/loadLayerPeriodicOutputHistory で呼ばれる。
     */
    public function loadLayerPeriodicOutputHistory()
    {
        $this->logger->operation('定期出力実行履歴レイヤ表示処理');
        $this->logger->debug('Tbf200Controller->loadLayerPeriodicOutputHistory：定期出力実行履歴レイヤ表示処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbf200Dao($this);
        try {
            //[L_勤怠データ_定期出力結果]のレコード取得
            $this->logger->debug('Tbf200Controller->loadLayerPeriodicOutputHistory：[L_勤怠データ_定期出力結果]のレコード取得');
            $searchLog = $dao->selectFixedTermOutputLog();
            $downloadPatternList[] = '全パターン';
            if ($searchLog) {
                $resultCode = CODE_SUCCESSFUL;
                foreach ($searchLog as $row) {
                    $downloadPatternList[$row['パターンCD']] = $row['パターン名称'];
                }
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf200Controller->loadLayerPeriodicOutputHistory：データ取得失敗：' . $e);
        }
        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'searchLog', 'downloadPatternList'));
    }

    /**
     * ファイルダウンロード処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf200/downloadFile で呼ばれる。
     */
    public function downloadFile()
    {
        $this->logger->operation('ダウンロード処理');
        $this->logger->debug('Tbf200Controller->download：ダウンロード処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $downloadFileFormData = $this->request->getData();
        $dao = new Tbf200Dao($this);
        try {
            if ($downloadFileFormData['layerName'] === 'DownloadHistory') {
                //ダウンロード実行履歴
                //[L_ダウンロードログF]よりダウンロードファイルに関する情報を取得
                $this->logger->debug('Tbf200Controller->downloadFile：[L_ダウンロードログF]よりダウンロードファイルに関する情報を取得');
                $downloadInfo = $dao->selectDownloadFileInfo($downloadFileFormData['shoriId']);
                $filePath = $downloadInfo['保存先ファイルパス'];
                $fileName = $downloadInfo['ﾌｧｲﾙ名'];
                //この時点のパターン名は「(パターンCD)パターン名」。
                $dlPatternName = $downloadInfo['ﾀﾞｳﾝﾛｰﾄﾞﾊﾟﾀｰﾝ名'];
                //対象データ区分を取得
                $targetDataKubun = '';
                switch ($downloadInfo['対象ﾃﾞｰﾀ名']) {
                    case '勤怠実績':
                        $targetDataKubun = self::TARGET_DATA_KINTAI;
                        break;
                    case '従業員情報':
                        $targetDataKubun = self::TARGET_DATA_EMPLOYEE_INFO;
                        break;
                    case '従業員履歴':
                        $targetDataKubun = self::TARGET_DATA_EMPLOYEE_HISTORY;
                        break;
                    case '有休管理表情報':
                        $targetDataKubun = self::TARGET_DATA_PAID_HOLIDAY_MNG;
                        break;
                    case '有休履歴一覧情報':
                        $targetDataKubun = self::TARGET_DATA_PAID_HOLIDAY_HST;
                        break;
                }
            } else {
                //定期出力実行履歴
                $downloadInfo = $dao->selectFixedTermLog($downloadFileFormData['shoriId']);
                $filePath = $downloadInfo['保存先ファイルパス'];
                $fileName = $downloadInfo['ファイル名'];
                $dlPatternName = '(' . $downloadInfo['パターンCD'] . ')' . $downloadInfo['パターン名称'];
                $targetDataKubun = $downloadInfo['対象データ区分'];
            }
            //データ取得成功時アクセスログの出力
            switch ($targetDataKubun) {
                case self::TARGET_DATA_KINTAI:
                    $this->logger->accessSuccess('勤怠データダウンロード【' . $dlPatternName . '】');
                    break;
                case self::TARGET_DATA_EMPLOYEE_INFO:
                    $this->logger->accessSuccessCount('従業員情報【' . $dlPatternName . '】', (int)($downloadInfo['件数']));
                    break;
                case self::TARGET_DATA_EMPLOYEE_HISTORY:
                    $this->logger->accessSuccessCount('従業員履歴【' . $dlPatternName . '】', (int)($downloadInfo['件数']));
                    break;
                case self::TARGET_DATA_PAID_HOLIDAY_MNG:
                    $this->logger->accessSuccessCount('有休管理表情報【' . $dlPatternName . '】', (int)($downloadInfo['件数']));
                    break;
                case self::TARGET_DATA_PAID_HOLIDAY_HST:
                    $this->logger->accessSuccessCount('有休履歴一覧情報【' . $dlPatternName . '】', (int)($downloadInfo['件数']));
                    break;
            }
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
        } catch (Exception $e) {
            $this->logger->error('Tbf200Controller->download：ダウンロード失敗：' . $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }

    /**
     * DLパターン情報リストの取得処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf200/getTargetDataInfo で呼ばれる。
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function getTargetDataInfo()
    {
        $this->logger->operation('DLパターン情報リストの取得処理');
        $this->logger->debug('Tbf320Controller->getTargetDataInfo：DLパターン情報リストの取得処理');

        //変数初期化処理
        $dao = new Tbf200Dao($this);
        $dlPatternDataList = [];
        $tempDlPatternDataList = [];
        $dlPatternKubunList = [self::DL_PATTERN_EMPLOYEE, self::DL_PATTERN_KINTAI, self::DL_PATTERN_PAID_HOLIDAY_MNG, self::DL_PATTERN_PAID_HOLIDAY_HST];
        foreach ($dlPatternKubunList as $dlPatternKubun) {
            //[M_抽出条件]
            $targetDataInfo = $dao->selectTargetDataInfo($dlPatternKubun);
            //[M_抽出条件_選択店舗]
            $targetTenpo = $dao->selectTargetTenpo($dlPatternKubun);
            //[M_抽出条件_選択部署]
            $targetBusho = $dao->selectTargetBusho($dlPatternKubun);
            //[M_抽出条件_選択管理区分]
            $targetKanriKubun = $dao->selectTargetKanriKubun($dlPatternKubun);
            $patternKubunInfo = [];
            foreach ($targetDataInfo as $targetData) {
                $patternInfo = $targetData;
                $patternCode = $targetData['patternCode'];
                //該当パターンCDの店舗リストを取得して、カンマ区切りで設定
                $tenpoList = array_reduce($targetTenpo, function ($carry, $item) use ($patternCode) {
                    if ($item['パターンCD'] === $patternCode) {
                        $carry[] = $item['店舗CD'];
                    }
                    return $carry;
                }, []);
                if ($tenpoList) {
                    $patternInfo['tenpo'] = implode(',', $tenpoList);
                }
                //該当パターンCDの部署リストを取得して、カンマ区切りで設定
                $bushoList = array_reduce($targetBusho, function ($carry, $item) use ($patternCode) {
                    if ($item['パターンCD'] === $patternCode) {
                        $carry[] = $item['部署CD'];
                    }
                    return $carry;
                }, []);
                if ($bushoList) {
                    $patternInfo['busho'] = implode(',', $bushoList);
                }
                //該当パターンCDの管理区分リストを取得して、カンマ区切りで設定
                $kanriKubunList = array_reduce($targetKanriKubun, function ($carry, $item) use ($patternCode) {
                    if ($item['パターンCD'] === $patternCode) {
                        $carry[] = $item['管理区分CD'];
                    }
                    return $carry;
                }, []);
                if ($kanriKubunList[0]) {
                    $patternInfo['kanriKubun1'] = $kanriKubunList[0];
                }
                if ($kanriKubunList[1]) {
                    $patternInfo['kanriKubun2'] = $kanriKubunList[1];
                }
                if ($kanriKubunList[2]) {
                    $patternInfo['kanriKubun3'] = $kanriKubunList[2];
                }
                //パターンCDごとの配列
                $patternKubunInfo[$patternCode] = $patternInfo;
            }
            //DLパターン区分ごとの配列
            $tempDlPatternDataList[$dlPatternKubun] = $patternKubunInfo;
        }
        //対象データごとの配列
        $dlPatternDataList[self::TARGET_DATA_KINTAI] = $tempDlPatternDataList[self::DL_PATTERN_KINTAI];
        $dlPatternDataList[self::TARGET_DATA_EMPLOYEE_INFO] = $tempDlPatternDataList[self::DL_PATTERN_EMPLOYEE];
        $dlPatternDataList[self::TARGET_DATA_EMPLOYEE_HISTORY] = $tempDlPatternDataList[self::DL_PATTERN_EMPLOYEE];
        $dlPatternDataList[self::TARGET_DATA_PAID_HOLIDAY_MNG] = $tempDlPatternDataList[self::DL_PATTERN_PAID_HOLIDAY_MNG];
        $dlPatternDataList[self::TARGET_DATA_PAID_HOLIDAY_HST] = $tempDlPatternDataList[self::DL_PATTERN_PAID_HOLIDAY_HST];

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('dlPatternDataList'));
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
