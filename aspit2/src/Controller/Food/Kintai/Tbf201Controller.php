<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\Tbf201Dao;


/**
 * 「勤怠データダウンロード(パターン設定)」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kintai/tbf201/ と対応。
 *
 * @category Controller
 * @version  Rev 18.8.27  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 * @version  Rev 18.11.1  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 * @version  Rev 19.3.22  No.17_089 勤怠大改修PJ_3次（s-682） 六適用区分変換対応 by 吉村
 * @version  Rev 23.4.10  V2A9-510 60時間残業対応データ算出のための計算式追加（s-1232） by 横尾
 * @version  Rev 24.4.10 V2A9-477 勤怠データダウンロードにて[マスタ基本単価_当月度開始時点]項目を追加する件（s-1217） by 川上
 * @version  Rev 24.4.24  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 鷺山
 */
class Tbf201Controller extends BaseAspitKintaiController
{
    /** 画面Revision。 */
    const REVISION = '24.4.24';

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    //固定出力区分
    /** @var string 固定出力区分：DB値 */
    const FIXED_OUTPUT_KUBUN_DB = '0';
    /** @var string 固定出力区分：対象期間From */
    const FIXED_OUTPUT_KUBUN_TARGET_DATE_FROM = '1';
    /** @var string 固定出力区分：対象期間To */
    const FIXED_OUTPUT_KUBUN_TARGET_DATE_TO = '2';
    /** @var string 固定出力区分：システム日付 */
    const FIXED_OUTPUT_KUBUN_SYSTEM_DATE = '3';
    /** @var string 固定出力区分：固定値 */
    const FIXED_OUTPUT_KUBUN_FIXED = '4';
    /** @var string 固定出力区分：計算式 */
    const FIXED_OUTPUT_KUBUN_FORMULA = '5';

    //フォーマット対象
    /** @var string フォーマット対象：数値 */
    const FORMAT_TARGET_NUMERIC = '0';
    /** @var string フォーマット対象：文字列 */
    const FORMAT_TARGET_STRING = '1';
    /** @var string フォーマット対象：日付型 */
    const FORMAT_TARGET_DATE = '2';
    /** @var string フォーマット対象：月度 */
    const FORMAT_TARGET_GETSUDO = '3';
    /** @var string フォーマット対象：時間 */
    const FORMAT_TARGET_TIME = '4';
    /** @var string フォーマット対象：時刻 */
    const FORMAT_TARGET_TIMES_OF_DAY = '5';
    /** @var string フォーマット対象：対象無し */
    const FORMAT_TARGET_NONE = '99';

    //項目型
    /** @var string 項目型：数値 */
    const ITEM_TYPE_NUMERIC = '0';
    /** @var string 項目型：文字列 */
    const ITEM_TYPE_STRING = '1';

    //出力形式
    /** @var string 出力形式：CSV */
    const OUTPUT_TYPE_CSV = '1';
    /** @var string 出力形式：固定長CSV */
    const OUTPUT_TYPE_FIXED_CSV = '2';
    /** @var string 出力形式：固定長(DAT) */
    const OUTPUT_TYPE_FIXED_DAT = '3';

    //ステップ４のファイル名の注釈
    //※警告回避の為、定数化
    const FILE_NAME_COMMENTS = '（9999は店舗コードになります）';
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
     * 保持しているプログラムIDの返却。
     * ※画面としては「勤怠データダウンロード」内の1画面となるためtbf200を返す形へオーバーライド
     *
     * @return string 「勤怠データダウンロード」のプログラムID
     * @see AspitItem
     */
    public function getProgramId(): string
    {
        return 'tbf200';
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf201/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->operation('ステップ１：パターン選択画面');
        $this->logger->debug('「勤怠データパターン設定」画面初期表示');
        $this->logger->debug('Tbf201Controller->index：STEP1:パターン選択画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(2011, 0);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $dao = new Tbf201Dao($this);
        try {
            //[M_勤怠データ_DLパターン]データ取得
            $this->logger->debug('Tbf201Controller->index：[M_勤怠データ_DLパターン]データ取得');
            $dlPattern = $dao->selectDownloadPatternMaster($this->getFCMode());
            if (!$dlPattern) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, 'パターン'));
                return;
            }
            //メッセージを表示するための処理モードを取得
            $requestData = $this->request->getData()
                + [
                    'shoriMode' => '',
                ];
            $shoriMode = $requestData['shoriMode'];
        } catch (AspitException $e) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $e->getMessage());
            return;
        }

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_LAYER_PERIODIC_OUTPUT_HISTORY', 'tbf200', 'loadLayerPeriodicOutputHistory');//※定期出力実行履歴レイヤが全く同じなのでtbf200を呼ぶ
        $this->addJsUrlParameter('URL_LOAD_SELECTING_ITEM', 'tbf201', 'loadSelectingItem');
        $this->addJsUrlParameter('URL_LOAD_DETAIL_SETTING', 'tbf201', 'loadDetailSetting');
        $this->addJsUrlParameter('URL_LOAD_PERIODIC_OUTPUT_SETTING', 'tbf201', 'loadPeriodicOutputSetting');
        $this->addJsUrlParameter('URL_LOAD_CRITERIA_SETTING', 'tbf201', 'loadCriteriaSetting');
        $this->addJsUrlParameter('URL_LOAD_LAYER_FORMULA_SETTING', 'tbf201', 'loadLayerFormulaSetting');
        $this->addJsUrlParameter('URL_DELETE_PATTERN', 'tbf201', 'deletePattern');
        $this->addJsUrlParameter('URL_UPDATE_PATTERN', 'tbf201', 'updatePattern');
        $this->addJsUrlParameter('URL_UPDATE_DOWNLOADABLE_FLAG_ALL', 'tbf201', 'updateDownloadableFlagAll');
        $this->addJsUrlParameter('URL_UPDATE_WORK_FORMULA', 'tbf201', 'updateWorkFormula');
        $this->addJsStringParameter('WORK_USER_TYPE', $this->getAspitSession()->workUserType());
        $this->addJsStringParameter('SHORI_MODE_EDIT', Tbf201Dao::SHORI_MODE_EDIT);
        $this->addJsStringParameter('SHORI_MODE_COPY', Tbf201Dao::SHORI_MODE_COPY);
        $this->addJsStringParameter('SHORI_MODE_DELETE', Tbf201Dao::SHORI_MODE_DELETE);
        $this->addJsStringParameter('SHORI_MODE_UPDATE_USE_DL', Tbf201Dao::SHORI_MODE_UPDATE_USE_DL);
        $this->addJsNumberParameter('MAX_COL_INDEX', Tbf201Dao::MAX_COL_INDEX);
        $this->addJsStringParameter('FC_MODE', $this->getFCMode());
        $this->addJsBoolParameter('IS_POPUP', $this->isPopupRequest());

        //・画面固有View変数の初期化
        $this->set(compact('dlPattern', 'shoriMode'));
    }

    /**
     * ステップ２：項目選択画面表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf201/loadSelectingItem で呼ばれる。
     */
    public function loadSelectingItem()
    {
        $this->logger->operation('ステップ２：項目選択画面');
        $this->logger->debug('Tbf201Controller->loadSelectingItem：項目選択画面(STEP2)表示処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $searchFormData = $this->request->getData()
            + [
                'createDateTime' => date_create_immutable('now')->format(DateTimeUtility::DATE_TIME_MS),
                'kigyoCode'      => '0',
                'patternCode'    => '0',
            ];
        $dao = new Tbf201Dao($this);

        //取得対象のKeyを取得
        if ($searchFormData['moveMotoStep'] === '3' || $searchFormData['moveMotoStep'] === '2') {
            //STEP3から戻ってきた場合またはSTEP2で並び替えの場合
            $searchFormData['patternCode'] = $this->request->getData('hidPatternCode');
            $searchFormData['createDateTime'] = $this->request->getData('hidCreateDateTime');
        } else {
            //STEP1から進んできた場合
            $idx = $this->request->getData('idx');
            $searchFormData['patternCode'] = $this->request->getData('hidPatternCode_' . $idx);
        }

        try {
            //[M_勤怠データ_DLパターン]のレコード取得
            $this->logger->debug('Tbf201Controller->loadSelectingItem：[M_勤怠データ_DLパターン]のレコード取得');
            try {
                $dlPattern = $dao->selectDownloadPatternMasterForItemSelect($searchFormData['patternCode']);
                //[MNT_DL項目設定_勤怠]のレコード取得
                $this->logger->debug('Tbf201Controller->loadSelectingItem：[MNT_DL項目設定_勤怠]のレコード取得');
                $itemList = $dao->selectDownloadItemList($dlPattern['対象Viewテーブル名']);
                if ($searchFormData['moveMotoStep'] === '3' || $searchFormData['moveMotoStep'] === '2') {
                    //STEP3から戻ってきた場合またはSTEP2で並び替えの場合
                    //パターン詳細ワーク更新処理
                    $this->logger->debug('Tbf201Controller->loadSelectingItem：パターン詳細ワーク更新処理');
                    $dao->updateWorkTableForDownloadPatternDetail($searchFormData);
                } else {
                    //STEP1から進んできた場合
                    //パターン詳細ワーク登録処理
                    $this->logger->debug('Tbf201Controller->loadSelectingItem：パターン詳細ワーク登録処理');
                    //[M_抽出条件].[オプション条件]のデフォルト値
                    $searchFormData['optionCriteria'] = [
                        'kigyo'                   => '0',
                        'displayTenpoKubun'       => '2',
                        'employeeKubun_Shain'     => '1',
                        'employeeKubun_Part'      => '1',
                        'employeeKubun_Arbeit'    => '1',
                        'retireeDisplay'          => '1',
                        'employeeCode_From'       => '',
                        'employeeCode_To'         => '',
                        'employeeCode_Method'     => '1',
                        'employeeName'            => '',
                        'employeeName_Method'     => '1',
                        'outputNoWork'            => '0',
                        'dlTarget'                => '0',
                        'dlTarget_Error'          => '0',
                        'dlTarget_Modify'         => '0',
                        'dlTarget_NotExistDakoku' => '0',
                        'existRecord_Tenpo'       => '0',
                        'existRecord_Busho'       => '0',
                        'existRecord_KanriKubun'  => '0',
                    ];
                    $dao->insertDownloadPatternDetailToWorkTable($searchFormData);
                }

                //[WM_勤怠データ_DLパターン詳細]のレコード取得
                $this->logger->debug('Tbf201Controller->loadSelectingItem：[WM_勤怠データ_DLパターン詳細]のレコード取得');
                $patternDetail = $dao->selectDownloadPatternDetailWork($searchFormData['createDateTime'], $searchFormData['patternCode']);
                $resultCode = CODE_SUCCESSFUL;
            } catch (AspitNoRecordException $e) {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf201Controller->loadSelectingItem：データ取得失敗：' . strval($e));
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'dlPattern', 'itemList', 'patternDetail', 'searchFormData'));
    }

    /**
     * ステップ３：詳細設定画面表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf201/loadDetailSetting で呼ばれる。
     */
    public function loadDetailSetting()
    {
        $this->logger->operation('ステップ３：詳細設定画面');
        $this->logger->debug('Tbf201Controller->loadDetailSetting：詳細設定画面(STEP3)表示処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbf201Dao($this);
        $searchFormData = $this->request->getData();
        try {
            //パターン詳細ワーク更新処理
            $this->logger->debug('Tbf201Controller->loadDetailSetting：パターン詳細ワーク更新処理');
            $dao->updateWorkTableForDownloadPatternDetail($searchFormData);
            //[WM_勤怠データ_DLパターン]のレコード取得
            $this->logger->debug('Tbf201Controller->loadDetailSetting：[WM_勤怠データ_DLパターン]のレコード取得');
            $pattern = $dao->selectDownloadPatternWork($searchFormData['hidCreateDateTime'], $searchFormData['hidPatternCode']);
            //[WM_勤怠データ_DLパターン詳細]のレコード取得
            $this->logger->debug('Tbf201Controller->loadDetailSetting：[WM_勤怠データ_DLパターン詳細]のレコード取得');
            $patternDetail = $dao->selectDownloadPatternDetailWork($searchFormData['hidCreateDateTime'], $searchFormData['hidPatternCode']);
            //[MT_ﾌｫｰﾏｯﾄ形式]のレコード取得
            $this->logger->debug('Tbf201Controller->loadDetailSetting：[MT_ﾌｫｰﾏｯﾄ形式]のレコード取得');
            $formatDateForSelect = $dao->selectFormatMaster('2'); //形式区分 = 2(日付)
            $formatTimeForSelect = $dao->selectFormatMaster('3'); //形式区分 = 3(時間)
            //フォーマット(日付)セレクト用の配列を作成
            $formatDateForSelect = ['0' => '変換なし'] + $formatDateForSelect;
            //フォーマット(時間)セレクト用の配列を作成
            $formatTimeForSelect = ['0' => '変換なし'] + $formatTimeForSelect;

            //[M_勤怠データ変換区分表]のレコード取得
            $this->logger->debug('Tbf201Controller->loadDetailSetting：[M_勤怠データ変換区分表]のレコード取得');
            $convertListForSelect = $dao->selectKintaiDataConvertKubun();
            $convertListForSelect = ['' => ''] + $convertListForSelect;

            //小数点以下端数処理桁数セレクト用の配列を作成
            $fractionDigit = [
                '0' => '',
                '1' => '第一位',
                '2' => '第二位',
                '3' => '第三位',
                '4' => '第四位',
                '5' => '第五位',
            ];

            //小数点以下端数処理区分セレクト用の配列を作成
            $fractionKubun = [
                '0' => '',
                '1' => '切り上げ',
                '2' => '四捨五入',
                '3' => '切り捨て',
            ];

            //固定出力区分セレクト用の配列を作成
            $fixOutputType = [
                '1' => '対象期間From',
                '2' => '対象期間To',
                '3' => 'システム日付',
                '4' => '固定値',
            ];

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf201Controller->loadDetailSetting：データ取得失敗：' . strval($e));
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'searchFormData', 'pattern', 'patternDetail', 'convertListForSelect', 'fractionDigit',
            'fractionKubun', 'fixOutputType', 'formatDate', 'formatTime', 'formatDateForSelect', 'formatTimeForSelect'));
    }

    /**
     * ステップ４：定期出力設定画面表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf201/loadPeriodicOutputSetting で呼ばれる。
     */
    public function loadPeriodicOutputSetting()
    {
        $this->logger->operation('ステップ４：定期出力設定画面');
        $this->logger->debug('Tbf201Controller->loadPeriodicOutputSetting：定期出力設定画面(STEP4)表示処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbf201Dao($this);
        $searchFormData = $this->request->getData();
        try {
            //パターン詳細ワーク更新処理
            $this->logger->debug('Tbf201Controller->loadPeriodicOutputSetting：パターン詳細ワーク更新処理');
            $dao->updateWorkTableForDownloadPatternDetail($searchFormData);
            //[WM_勤怠データ_DLパターン]のレコード取得
            $this->logger->debug('Tbf201Controller->loadPeriodicOutputSetting：[WM_勤怠データ_DLパターン]のレコード取得');
            $pattern = $dao->selectDownloadPatternWork($searchFormData['hidCreateDateTime'], $searchFormData['hidPatternCode']);
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf201Controller->loadPeriodicOutputSetting：データ取得失敗：' . strval($e));
        }

        //出力間隔：日リスト
        $outputSpanDateList = ['0' => ''];
        for ($i = 1; $i <= 28; $i++) {
            $outputSpanDateList += [(string)$i => (string)$i];
        }
        $outputSpanDateList += ['99' => '末'];
        //出力間隔：曜日リスト
        $outputSpanWeekDateList = [
            '0' => '',
            '1' => '日',
            '2' => '月',
            '3' => '火',
            '4' => '水',
            '5' => '木',
            '6' => '金',
            '7' => '土',
        ];
        //出力時間：時間リスト
        $outputTimeList_H = ['-1' => ''];
        for ($i = 0; $i <= 23; $i++) {
            $outputTimeList_H += [substr('00' . (string)$i, -2) => (string)$i];
        }
        //出力時間：分リスト
        $outputTimeList_M = [
            '-1' => '',
            '00' => '00',
            '30' => '30',
        ];
        //抽出期間リスト
        $targetDateRangeList = [];
        for ($i = 1; $i <= 31; $i++) {
            $targetDateRangeList += [(string)$i => (string)$i];
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'searchFormData', 'pattern', 'formatDate',
            'outputSpanDateList', 'outputSpanWeekDateList', 'outputTimeList_H', 'outputTimeList_M', 'targetDateRangeList'));
    }

    /**
     * ステップ５：抽出条件設定画面表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf201/loadCriteriaSetting で呼ばれる。
     */
    public function loadCriteriaSetting()
    {
        $this->logger->operation('ステップ５：抽出条件設定画面');
        $this->logger->debug('Tbf201Controller->loadCriteriaSetting：抽出条件設定画面(STEP5)表示処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbf201Dao($this);

        //・有休取得目標警告月数の取得
        try {
            $monthCount = $dao->selectMonthCount();
            $this->logger->debug('Tbf201Controller->loadCriteriaSetting：$monthCount＝' . $monthCount);
        } catch (AspitDatabaseException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf201Controller->loadCriteriaSetting：データ取得失敗：' . strval($e));
        }

        $searchFormData = $this->request->getData();
        switch ($searchFormData['hidKintaiPattern']) {
            case Tbf200Controller::KINTAI_PTN_SUM:
                //勤怠集計
            case Tbf200Controller::KINTAI_PTN_SUM_NENGETSU:
                //勤怠集計_年月
            case Tbf200Controller::KINTAI_PTN_SUM_SIX_APP:
                //勤怠集計_六適用区分
            case Tbf200Controller::KINTAI_PTN_SUM_SIX_APP_M:
                //勤怠集計_六適用区分まとめ
            case Tbf200Controller::KINTAI_PTN_SUM_SIX_APP_CONVERT_M:
                //勤怠集計_六適用区分変換まとめ
            case Tbf200Controller::KINTAI_PTN_SUM_OVERTIME:
                //勤怠集計_算出残業時間
            case Tbf200Controller::KINTAI_PTN_PAID_HOLIDAY_MNG:
                //有休管理表情報
            case Tbf200Controller::KINTAI_PTN_PAID_HOLIDAY_HST:
                //有休履歴一覧情報
                //表示対象データ：現在の所属店舗で固定
                $searchFormData['notSelectDisplayTenpoKubun'] = true;
                break;
            default:
                $searchFormData['notSelectDisplayTenpoKubun'] = false;
                break;
        }
        try {
            if (!$searchFormData['resetFlag']) {
                //パターン詳細ワーク更新処理
                $this->logger->debug('Tbf201Controller->loadCriteriaSetting：パターン詳細ワーク更新処理');
                $dao->updateWorkTableForDownloadPatternDetail($searchFormData);
            }
            //[W_抽出条件]のレコード取得
            $this->logger->debug('Tbf201Controller->loadCriteriaSetting：[W_抽出条件]のレコード取得');
            $wkCriteria = $dao->selectCriteriaWork($searchFormData['hidCreateDateTime']);
            $criteria = [
                'isAspit'     => ($this->getAspitSession()->workUserType() === UserType::ASPIT),
                'isTenpo'     => ($this->getAspitSession()->workUserType() === UserType::TENPO),
                'fcmode'      => $searchFormData['fcmode'],
                'tenpo'       => '0',
                'busho'       => '0',
                'kanriKubun1' => '0',
                'kanriKubun2' => '0',
                'kanriKubun3' => '0',
            ];
            if ($wkCriteria) {
                //[W_抽出条件_選択店舗]のレコード取得
                $this->logger->debug('Tbf201Controller->loadCriteriaSetting：[W_抽出条件_選択店舗]のレコード取得');
                $wkCriteriaTenpo = $dao->selectCriteriaTenpoWork($searchFormData['hidCreateDateTime']);
                //[W_抽出条件_選択部署]のレコード取得
                $this->logger->debug('Tbf201Controller->loadCriteriaSetting：[W_抽出条件_選択部署]のレコード取得');
                $wkCriteriaBusho = $dao->selectCriteriaBushoWork($searchFormData['hidCreateDateTime']);
                //[W_抽出条件_選択管理区分]のレコード取得
                $this->logger->debug('Tbf201Controller->loadCriteriaSetting：[W_抽出条件_選択管理区分]のレコード取得');
                $wkCriteriaKanriKubun = $dao->selectCriteriaKanriKubunWork($searchFormData['hidCreateDateTime']);
                $criteria += json_decode($wkCriteria[0]['オプション条件'], true);
                if ($wkCriteriaTenpo) {
                    $criteria['tenpo'] = implode(',', $wkCriteriaTenpo);
                }
                if ($wkCriteriaBusho) {
                    $criteria['busho'] = implode(',', $wkCriteriaBusho);
                }
                for ($i = 0; $i < count($wkCriteriaKanriKubun); $i++) {
                    $criteria['kanriKubun' . (string)($i + 1)] = $wkCriteriaKanriKubun[$i];
                }
            }
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf201Controller->loadCriteriaSetting：データ取得失敗：' . strval($e));
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'searchFormData', 'criteria', 'monthCount'));
    }

    /**
     * 計算式設定レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf201/loadLayerFormulaSetting で呼ばれる。
     */
    public function loadLayerFormulaSetting()
    {
        $this->logger->operation('計算式設定レイヤ表示処理');
        $this->logger->debug('Tbf201Controller->loadLayerFormulaSetting：計算式設定レイヤ表示処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbf201Dao($this);
        $meisaiFormData = $this->request->getData();
        try {
            //[WM_勤怠データ_DLパターン詳細_計算式]取得
            $calculationDataList = $dao->selectDownloadPatternDetailWork_Calculation($meisaiFormData);
            $calculationItemList = [];
            foreach ($calculationDataList as $calculationData) {
                //今後新たに追加することが不可能なView項目の変換（※データ移行を想定）
                switch ($calculationData['計算View項目名']) {
                    case '遅刻時間':
                    case '早退時間':
                    case '交通費ｻﾌﾞ':
                    case '月給人件費':
                    case '遅刻時間_基本':
                    case '早退時間_基本':
                    case '遅刻時間_土曜':
                    case '早退時間_土曜':
                    case '遅刻時間_日祝':
                    case '早退時間_日祝':
                    case '遅刻時間_SP1':
                    case '早退時間_SP1':
                    case '遅刻時間_SP2':
                    case '早退時間_SP2':
                    case '遅刻時間_SP3':
                    case '早退時間_SP3':
                        $calculationData['計算View項目名'] = '(入力値)';
                        $calculationData['計算入力値'] = 0;
                        break;
                    case '支給額':
                        $calculationData['計算View項目名'] = '人件費';
                        break;
                }
                if ($calculationData['計算View項目名'] === '(入力値)') {
                    $calculationData['計算入力値活性フラグ'] = false;
                    $calculationData['計算入力値'] = (float)$calculationData['計算入力値'];
                } else {
                    $calculationData['計算入力値活性フラグ'] = true;
                    $calculationData['計算入力値'] = '';
                }
                //計算項目順ごとの配列
                $calculationItemList[$calculationData['計算項目順']] = $calculationData;
            }
            //[WM_勤怠データ_DLパターン詳細_計算式]にレコードが無い場合、初期値をセット
            $tempCalculationItemList = [];
            for ($i = 1; $i <= Tbf201Dao::MAX_COL_INDEX; $i++) {
                $tempCalculationItemList[$i] = [
                    '計算項目順'        => $i,
                    '計算View項目名'    => '',
                    '計算入力値'        => '',
                    '計算演算子'        => '1',
                    '左括弧'            => '0',
                    '右括弧'            => '0',
                    '計算入力値活性フラグ' => true,
                ];
            }
            $calculationItemList += $tempCalculationItemList;

            //[WM_勤怠データ_DLパターン詳細]計算実施区分、計算オプション_IfMinus取得
            $calculationOption = $dao->selectDownloadPatternDetailWork_CalculationOption($meisaiFormData);

            //計算View項目リスト取得
            $this->logger->debug('Tbf201Controller->loadLayerFormulaSetting：計算View項目リスト取得');
            $viewItemList = $dao->selectCalculationViewItemList($meisaiFormData['hidTargetViewName']);
            //計算項目セレクト用の配列を作成
            $viewItemListForSelect = [];
            foreach ($viewItemList as $key => $row) {
                $viewItemListForSelect[$row['項目名']] = $row['項目名'];
            }
            $viewItemListForSelect = ['' => ''] + $viewItemListForSelect;
            //括弧セレクト用の配列を作成
            for ($idx = 1; $idx < Tbf201Dao::MAX_COL_INDEX; $idx++) {
                $leftBracket[$idx] = [
                    '0' => '',
                ];
                $rightBracket[$idx] = [
                    '0' => '',
                ];
                $tempLeftBracket = '';
                $tempRightBracket = '';
                for ($subIdx = 1; $subIdx <= $idx; $subIdx++) {
                    $tempLeftBracket .= '(';
                    $tempRightBracket .= ')';
                    $leftBracket[$idx] += [
                        $subIdx => $tempLeftBracket,
                    ];
                    $rightBracket[$idx] += [
                        $subIdx => $tempRightBracket,
                    ];
                }
            }
            //演算子セレクト用の配列を作成
            $operator = [
                '1' => '＋',
                '2' => '－',
                '3' => '×',
                '4' => '÷',
            ];
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf201Controller->loadLayerFormulaSetting：データ取得失敗：' . strval($e));
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'meisaiFormData', 'leftBracket', 'rightBracket',
            'viewItemListForSelect', 'operator', 'calculationItemList', 'calculationOption'));
    }

    /**
     * 勤怠パターン削除処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf201/deletePattern で呼ばれる。
     */
    public function deletePattern()
    {
        $this->logger->operation('勤怠パターン削除処理');
        $this->logger->debug('Tbf201Controller->deletePattern：勤怠パターン削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbf201Dao($this);
        //削除対象のパターンCDを取得
        $patternCode = $this->request->getData('patternCode');
        try {
            //[M_勤怠データ_DLパターン]および関連テーブル削除処理
            $this->logger->debug('Tbf201Controller->deletePattern：[M_勤怠データ_DLパターン]および関連テーブル削除処理');
            $this->transaction(function () use ($dao, $patternCode) {
                $dao->deleteDownloadPatternData($patternCode);
            }, $dao->getConnectionNo());
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf201Controller->deletePattern：データ削除失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 勤怠パターン更新処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf201/updatePattern で呼ばれる。
     */
    public function updatePattern()
    {
        $this->logger->operation('ステップ１：パターン選択画面（更新処理）');
        $this->logger->debug('Tbf201Controller->updatePattern：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData();
        $dao = new Tbf201Dao($this);
        try {
            //パターン設定の登録または更新処理
            $this->transaction(function () use ($dao, $meisaiFormData) {
                $dao->updatePattern($meisaiFormData);
            }, $dao->getConnectionNo());
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf201Controller->updatePattern：データ更新失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * DL使用一括更新処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf201/updateDownloadableFlagAll で呼ばれる。
     */
    public function updateDownloadableFlagAll()
    {
        $this->logger->operation('DL使用一括更新処理');
        $this->logger->debug('Tbf201Controller->updateDownloadableFlagAll：DL使用一括更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData();
        $dao = new Tbf201Dao($this);
        try {
            $this->transaction(function () use ($dao, $meisaiFormData) {
                //[M_勤怠データ_DL未使用パターン]の更新処理
                $dao->updateDisablePatternList($meisaiFormData);
            }, $dao->getConnectionNo());
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf201Controller->updateDownloadableFlagAll：データ更新失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 計算式設定情報の更新処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf201/updateWorkFormula で呼ばれる。
     */
    public function updateWorkFormula()
    {
        $this->logger->operation('計算式設定情報の更新処理');
        $this->logger->debug('Tbf201Controller->updateWorkFormula：計算式設定情報の更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData();
        $meisaiFormData += [
            'calcOptionIfMinus' => '0',
        ];
        $dao = new Tbf201Dao($this);
        try {
            //[WM_勤怠データ_DLパターン詳細]の更新処理（UPDATE）
            $dao->updateDownloadPatternDetailWorkForCalcOption($meisaiFormData['hidCreateDateTime'], $meisaiFormData['hidPatternCode'], $meisaiFormData['hidItemCode']
                , $meisaiFormData['calcOptionDiv'], $meisaiFormData['calcOptionIfMinus']);
            //[WM_勤怠データ_DLパターン詳細_計算式]の更新処理（DELETE-INSERT）
            $dao->updateWorkFormula($meisaiFormData);
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '計算式を一時保存しました。';
            if ($meisaiFormData['hidHeaderItemName'] !== '') {
                $resultMessage = 'ヘッダ項目名：' . $meisaiFormData['hidHeaderItemName'] . '　' . $resultMessage;
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf201Controller->updateWorkFormula：データ更新失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 項目名を表示用に変換する。
     *
     * @param string $name 項目名
     * @return string 変換後の項目名
     */
    public static function convertColName(string $name): string
    {
        switch ($name) {
            case '社員CD':
                return '従業員CD';
            case '社員区分':
                return '従業員区分';
            case '社員区分名':
                return '従業員区分名';
            case '支給額':
                return '人件費';
            default:
                return $name;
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
