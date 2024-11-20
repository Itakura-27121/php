/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global searchTenpoKintaiMaster_criteriaForm: false */
/*global URL_LOAD_TAB_BASE_METHOD: false */
/*global URL_LOAD_LAYER_SEARCH: false */
/*global URL_LOAD_LAYER_SEARCH_MEISAI: false */
/*global URL_LOAD_LAYER_TANKA_TIME_NAME_SETTING: false */
/*global URL_LOAD_LAYER_COUNT_SETTING: false */
/*global URL_LOAD_LAYER_DATE_CHANGE_TIME_SETTING: false */
/*global URL_LOAD_LAYER_KINTAI_DATA_RETOUCH_SETTING: false */
/*global URL_LOAD_LAYER_PERSONAL_COST_DISPLAY_SETTING: false */
/*global URL_LOAD_LAYER_TRAFFIC_COST_LIMIT: false */
/*global URL_LOAD_LAYER_REST_DAKOKU_SUPPORT_SETTING: false */
/*global URL_LOAD_LAYER_SHIFT_TIME_SETTING: false */
/*global URL_LOAD_LAYER_SHIFT_APPLY_SETTING: false */
/*global URL_INSERT_UPDATE: false */

/*global layerForm_loadLayerDateChangeTimeSetting: false */
/*global layerForm_loadLayerKintaiDataRetouchSetting: false */
/*global layerForm_loadLayerTankaTimeNameSetting: false */
/*global layerForm_loadLayerCountSetting: false */
/*global layerForm_loadLayerPersonalCostDisplaySetting: false */
/*global layerForm_loadLayerTrafficCostLimit: false */
/*global layerForm_loadLayerRestDakokuSupportSetting: false */
/*global layerForm_loadLayerShiftTimeSetting: false */
/*global layerForm_loadLayerShiftApplySetting: false */


/*global URL_INSERT_UPDATE_TANKA_TIME_NAME_SETTING: false */
/*global URL_INSERT_UPDATE_COUNT_SETTING: false */
/*global URL_INSERT_UPDATE_DATE_CHANGE_TIME_SETTING: false */
/*global URL_INSERT_UPDATE_KINTAI_DATA_RETOUCH_SETTING: false */
/*global URL_INSERT_UPDATE_PERSONAL_COST_DISPLAY_SETTING: false */
/*global URL_INSERT_UPDATE_TRAFFIC_COST_LIMIT: false */
/*global URL_INSERT_UPDATE_REST_DAKOKU_SUPPORT_SETTING: false */
/*global URL_INSERT_UPDATE_SHIFT_TIME_SETTING: false */
/*global URL_INSERT_UPDATE_SHIFT_APPLY_SETTING: false */
/*global IS_POPUP: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} protoCodeFrom
 * @property {Object} protoCodeTo
 * @property {Object} protoCodeList
 * @property {Object} protoCodeMethod
 * @property {Object} pageLimit
 */

/**
 * 「勤怠基本マスタ　基本設定」画面用JavaScriptファイル
 *
 * @version  Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） by 力久
 * @version  Rev 20.8.11  【保守】No.180 交通費が反映してる日としていない日がある(help-5843) by 松尾
 * @version  Rev 21.7.12  No.222 勤怠データ再計算における人件費処理の改修（s-1096） by 倉元
 *           Rev 22.6.27  V2A9-400 勤怠基本マスタにて内部エラーが発生する不具合 by 大隈
 * @version  Rev 23.10.23 V2A9-512 時間外計算機能の機能向上（s-1216） by 松本
 * @version  Rev 24.1.26  V2A9-276 有休管理新機能の追加（s-1106） by 松本
 * @version  Rev 24.11.20 V2A9-1157 勤怠シフトアプリの申請機能強化_フェーズ１（s-1176） by 吉村
 */

var urlString = "";
if (IS_POPUP) {
    urlString = "?popup=1";
}

//DateObj
var myCarTankaChangeDate;
//編集フラグ
var isModified_meisaiForm;
var isModified_insertForm;
//セレクトボックス用のDeferredインタフェース

/** 日付切替。 */
var TENPO_SETTING_DATE_CHANGE_SETTING = "1";
/** 勤怠データ修正。 */
var TENPO_SETTING_KINTAI_DATA_RETOUCH = "2";
/** 単価時間帯名称。 */
var TENPO_SETTING_TANKA_TIME_RANGE_NAME = "3";
/** カウント名称。 */
var TENPO_SETTING_COUNT_NAME = "4";
/** 人件費表示。 */
var TENPO_SETTING_PERSONAL_COST_DISPLAY = "5";
/** 交通費上限。 */
var TENPO_SETTING_TRAFFIC_COST_LIMIT = "6";
/** 休憩打刻支援。 */
var TENPO_SETTING_REST_DAKOKU_SUPPORT = "7";
/** シフト時間。 */
var TENPO_SETTING_SHIFT_TIME = "8";
/** シフト申請設定。 */
var TENPO_SETTING_SHIFT_APPLY_SETTING = "9";

/** 画面毎の末尾※例：単価時間設定tmf591→1*/
/** 0:基本設定 */
var KINTAI_PROCESS_BASE_SETTING = "0";
/** 1:単価時間設定 */
var KINTAI_PROCESS_TANKA_SETTING = "1";
/** 2:勤務区分設定 */
var KINTAI_PROCESS_WORK_KUBUN_SETTING = "2";
/** 3:勤怠入力制御 */
var KINTAI_PROCESS_KINTAI_INPUT = "3";
/** 4:ﾀｲﾑﾚｺｰﾀﾞｰ入力制御 */
var KINTAI_PROCESS_TIME_RECORDER = "4";
/** 5:勤怠シフト時間帯 */
var KINTAI_PROCESS_SHIFT_TIME_RANGE = "5";
/** 6:店舗別応援設定 */
var KINTAI_PROCESS_OUEN_TENPO = "6";
/** 7:所定時間所定日数 */
var KINTAI_PROCESS_FIXED_TIME_FIXED_DAY = "7";
/** 8:有休ﾊﾟﾀｰﾝ設定 */
var KINTAI_PROCESS_GAINFUL_PATTERN = "8";

/** 店舗別登録削除モード*/
/** 1:登録更新 */
var TENPO_SETTING_INSERT = 1;
/** 2:削除 */
var TENPO_SETTING_DELETE = 2;

//region 共通定義の上書き関数

/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version Rev 21.9.29  No.243 勤怠シフトアプリ by 川上
 */
function afOnloadOnce() { // jshint ignore:line

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandBaseSetting":
                //基本設定（コマンドリスト）
                movePageProcess(KINTAI_PROCESS_BASE_SETTING);
                break;
            case "commandTimeRangeSetting":
                //時間帯設定（コマンドリスト）
                movePageProcess(KINTAI_PROCESS_TANKA_SETTING);
                break;
            case "commandWorkKubunSetting":
                //勤務区分設定（コマンドリスト））
                movePageProcess(KINTAI_PROCESS_WORK_KUBUN_SETTING);
                break;
            case "commandKintaiInputControl":
                //勤怠入力制御（コマンドリスト））
                movePageProcess(KINTAI_PROCESS_KINTAI_INPUT);
                break;
            case "commandTimeRecorderInputControl":
                //ﾀｲﾑﾚｺｰﾀﾞｰ入力制御（コマンドリスト））
                movePageProcess(KINTAI_PROCESS_TIME_RECORDER);
                break;
            case "commandKintaiShiftTimeRangeSetting":
                //勤怠シフト時間帯設定（コマンドリスト））
                movePageProcess(KINTAI_PROCESS_SHIFT_TIME_RANGE);
                break;
            case "commandOuenSettingByTenpo":
                //店舗別応援設定（コマンドリスト））
                movePageProcess(KINTAI_PROCESS_OUEN_TENPO);
                break;
            case "commandFixedTimeFixedDayCount":
                //所定時間所定日数（コマンドリスト））
                movePageProcess(KINTAI_PROCESS_FIXED_TIME_FIXED_DAY);
                break;
            case "commandGainfulPattern":
                //有休ﾊﾟﾀｰﾝ（コマンドリスト））
                movePageProcess(KINTAI_PROCESS_GAINFUL_PATTERN);
                break;
            case "commandUpdate":
                asOnClickUpdateData();
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "loadTabBaseMethod":
                //タブ移動
                asOnClick_loadTabBaseMethod();
                break;
            case "loadTabPersonalCostTrain":
                //タブ移動
                asOnClick_loadTabPersonalCostTrain();
                break;
            case "loadTabTimeRecorder":
                //タブ移動
                asOnClick_loadTabTimeRecorder();
                break;
            case "loadTabShift":
                //タブ移動
                asOnClick_loadTabShift();
                break;
            case "loadTabApp":
                //タブ移動
                asOnClick_loadTabApp();
                break;
            case "tenpoSettingDateChangeSetting":
                //検索レイヤ呼び出し
                asOnClick_loadLayerSearch(TENPO_SETTING_DATE_CHANGE_SETTING);
                break;
            case "tenpoSettingKintaiDataRetouch":
                //検索レイヤ呼び出し
                asOnClick_loadLayerSearch(TENPO_SETTING_KINTAI_DATA_RETOUCH);
                break;
            case "tankaTimeNameSetting":
                //検索レイヤ呼び出し
                asOnClick_loadLayerSearch(TENPO_SETTING_TANKA_TIME_RANGE_NAME);
                break;
            case "tenpoSettingCountSetting":
                //検索レイヤ呼び出し
                asOnClick_loadLayerSearch(TENPO_SETTING_COUNT_NAME);
                break;
            case "tenpoSettingPersonalCostDisplay":
                //検索レイヤ呼び出し
                asOnClick_loadLayerSearch(TENPO_SETTING_PERSONAL_COST_DISPLAY);
                break;
            case "tenpoSettingTrafficCostLimit":
                //検索レイヤ呼び出し
                asOnClick_loadLayerSearch(TENPO_SETTING_TRAFFIC_COST_LIMIT);
                break;
            case "tenpoSettingRestDakokuSupport":
                //検索レイヤ呼び出し
                asOnClick_loadLayerSearch(TENPO_SETTING_REST_DAKOKU_SUPPORT);
                break;
            case "tenpoSettingShiftTime":
                //検索レイヤ呼び出し
                asOnClick_loadLayerSearch(TENPO_SETTING_SHIFT_TIME);
                break;
            case "tenpoSettingShiftApplySetting":
                //検索レイヤ呼び出し
                asOnClick_loadLayerSearch(TENPO_SETTING_SHIFT_APPLY_SETTING);
                break;
            case "searchTenpoKintaiMaster_actionSearch":
                preSearchTenpoProcess();
                break;
            case "searchTenpo_meisai_first":
                //店舗検索レイヤ　最初のページへ
                asStartMeisaiPaginationTenpoSetting(this, "first");
                break;
            case "searchTenpo_meisai_prev":
                //店舗検索レイヤ　前のページへ
                asStartMeisaiPaginationTenpoSetting(this, "prev");
                break;
            case "searchTenpo_meisai_next":
                //店舗検索レイヤ　次のページへ
                asStartMeisaiPaginationTenpoSetting(this, "next");
                break;
            case "searchTenpo_meisai_last":
                //店舗検索レイヤ　最後のページへ
                asStartMeisaiPaginationTenpoSetting(this, "last");
                break;
            case "action_loadLayerDateChangeTimeSetting":
                //日付変更時刻更新　店舗設定
                insertTenpoSettingTargetFunction(TENPO_SETTING_DATE_CHANGE_SETTING, TENPO_SETTING_INSERT);
                break;
            case "action_loadLayerKintaiDataRetouchSetting":
                //勤怠データ修正更新　店舗設定
                insertTenpoSettingTargetFunction(TENPO_SETTING_KINTAI_DATA_RETOUCH, TENPO_SETTING_INSERT);
                break;
            case "action_loadLayerTankaTimeNameSetting":
                //単価時間名称更新　店舗設定
                insertTenpoSettingTargetFunction(TENPO_SETTING_TANKA_TIME_RANGE_NAME, TENPO_SETTING_INSERT);
                break;
            case "action_loadLayerCountSetting":
                //ｶｳﾝﾄ設定更新　店舗設定
                insertTenpoSettingTargetFunction(TENPO_SETTING_COUNT_NAME, TENPO_SETTING_INSERT);
                break;
            case "action_loadLayerPersonalCostDisplaySetting":
                //人件費表示更新　店舗設定
                insertTenpoSettingTargetFunction(TENPO_SETTING_PERSONAL_COST_DISPLAY, TENPO_SETTING_INSERT);
                break;
            case "action_loadLayerTrafficCostLimit":
                //交通費上限更新　店舗設定
                insertTenpoSettingTargetFunction(TENPO_SETTING_TRAFFIC_COST_LIMIT, TENPO_SETTING_INSERT);
                break;
            case "action_loadLayerRestDakokuSupportSetting":
                //休憩支援更新　店舗設定
                insertTenpoSettingTargetFunction(TENPO_SETTING_REST_DAKOKU_SUPPORT, TENPO_SETTING_INSERT);
                break;
            case "action_loadLayerShiftTimeSetting":
                //シフト時間設定更新　店舗設定
                insertTenpoSettingTargetFunction(TENPO_SETTING_SHIFT_TIME, TENPO_SETTING_INSERT);
                break;
            case "action_loadLayerShiftApplySetting":
                //シフト適用設定更新　店舗設定
                insertTenpoSettingTargetFunction(TENPO_SETTING_SHIFT_APPLY_SETTING, TENPO_SETTING_INSERT);
                break;

            case "delete_loadLayerDateChangeTimeSetting":
                //日付変更時刻更新　店舗設定
                insertTenpoSettingTargetFunction(TENPO_SETTING_DATE_CHANGE_SETTING, TENPO_SETTING_DELETE);
                break;
            case "delete_loadLayerKintaiDataRetouchSetting":
                //勤怠データ修正更新　店舗設定
                insertTenpoSettingTargetFunction(TENPO_SETTING_KINTAI_DATA_RETOUCH, TENPO_SETTING_DELETE);
                break;
            case "delete_loadLayerTankaTimeNameSetting":
                //単価時間名称更新　店舗設定
                insertTenpoSettingTargetFunction(TENPO_SETTING_TANKA_TIME_RANGE_NAME, TENPO_SETTING_DELETE);
                break;
            case "delete_loadLayerCountSetting":
                //ｶｳﾝﾄ設定更新　店舗設定
                insertTenpoSettingTargetFunction(TENPO_SETTING_COUNT_NAME, TENPO_SETTING_DELETE);
                break;
            case "delete_loadLayerPersonalCostDisplaySetting":
                //人件費表示更新　店舗設定
                insertTenpoSettingTargetFunction(TENPO_SETTING_PERSONAL_COST_DISPLAY, TENPO_SETTING_DELETE);
                break;
            case "delete_loadLayerTrafficCostLimit":
                //交通費上限更新　店舗設定
                insertTenpoSettingTargetFunction(TENPO_SETTING_TRAFFIC_COST_LIMIT, TENPO_SETTING_DELETE);
                break;
            case "delete_loadLayerRestDakokuSupportSetting":
                //休憩支援更新　店舗設定
                insertTenpoSettingTargetFunction(TENPO_SETTING_REST_DAKOKU_SUPPORT, TENPO_SETTING_DELETE);
                break;
            case "delete_loadLayerShiftTimeSetting":
                //シフト時間設定更新　店舗設定
                insertTenpoSettingTargetFunction(TENPO_SETTING_SHIFT_TIME, TENPO_SETTING_DELETE);
                break;

            case "delete_loadLayerShiftApplySetting":
                //シフト適用設定更新　店舗設定
                insertTenpoSettingTargetFunction(TENPO_SETTING_SHIFT_APPLY_SETTING, TENPO_SETTING_DELETE);
                break;

            case "searchTenpoKintaiMaster_actionClearCriteria":
                //検索レイヤの初期化
                searchTenpoKintaiMaster_criteriaForm.reset();
                tenpoSearchLayerDisableMethod();
                break;
            case "img_myCarTankaChangeDate_calender":
                //カレンダー
                myCarTankaChangeDate.openCalendar();
                break;
            case "toIsanPersonalCostButton":
                //違算人件費へ
                onclickToIsanPersonalCost();
                break;
            case "toIsanPersonalCostButton_loadLayerCountSetting":
                //違算人件費へ
                onclickToIsanPersonalCost();
                break;
            case "toIsanPersonalCostButton_loadLayerTrafficCostLimit":
                //違算人件費へ
                onclickToIsanPersonalCost();
                break;

        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    //--検索レイヤ動作--

    //検索レイヤ　ページ指定
    $(document).on("change", "#searchTenpo_meisai_page", function () {
        //検索レイヤの初期化
        asStartMeisaiPaginationTenpoSetting(this, "page");
    });

    //リンク押下時処理
    $(document).on("click", "span.link-text", function () {
        //店舗CD取得
        var xType = $(this).parent().parent().find("input.record-type").val();
        var xValue = $(this).parent().parent().find("input.record-value").val();
        var xMode = $("#hidTenpoSettingMode").val();
        aspit.closeLayer(1);
        openTenpoSettingTargetFunction(xMode, xValue, xType);
    });

    //店舗CD範囲指定変更時
    $(document).on("change", "[name=tenpoCodeMethod]", function () {
        tenpoSearchLayerDisableMethod();
    });

    $(document).on("change", "#shiftApplyFrom_loadLayerShiftApplySetting", function () {
        asChangeShiftApplyFrom_loadLayerShiftApplySetting();
    });

    $(document).on("change", "[name=restDakokuSupportExists_loadLayerRestDakokuSupportSetting]", function () {
        asChangeRestDakokuSupportKubun_loadLayerRestDakokuSupportSetting();
    });

    $(document).on("change", "[name=trainTermKubunShain], [name=trainTermUnitShain]", function () {
        changeTrainTermKubun(0);
    });

    $(document).on("change", "[name=trainTermKubunPart], [name=trainTermUnitPart]", function () {
        changeTrainTermKubun(1);
    });

    $(document).on("change", "[name=trainTermKubunArbeit], [name=trainTermUnitArbeit]", function () {
        changeTrainTermKubun(2);
    });

    $(document).on("change", "[name=timeUnitAnalysis]", function () {
        changeTimeUnitAnalysis();
    });

    $(document).on("change", "[name=trainTermKubunShain], [name=trainTermUnitShain]", function () {
        asChangeTrainTermValue(0);
    });

    $(document).on("change", "[name=trainTermKubunPart], [name=trainTermUnitPart]", function () {
        asChangeTrainTermValue(1);
    });

    $(document).on("change", "[name=trainTermKubunArbeit], [name=trainTermUnitArbeit]", function () {
        asChangeTrainTermValue(2);
    });

    //年度開始ラベル変更処理
    $(document).on("change", "[name=getsudoFlag], #shimeDayShain, #personalCostTotalStartDayShain, [name=getsudoFlagPA], #shimeDayPA, #personalCostTotalStartDayPA", function () {
        asSetPersonalCostTotalStartDayLbl();
    });

    //日付切替時刻変更時処理
    $(document).on("change", "#dateChangeTimeHour, #dateChangeTimeMinute", function () {
        asOnchangeDayChange(1);
    });
    //日付切替時刻変更時処理(店舗別)
    $(document).on("change", "#dateChangeTimeHour_loadLayerDateChangeTimeSetting, #dateChangeTimeMinute_loadLayerDateChangeTimeSetting", function () {
        asOnchangeDayChange(2);
    });

    $(document).on("change", "[name=calculateTargetHolidayShift]", function () {
        asChangeCalculateTargetHolidayShift();
    });

    $(document).on("change", "#detailTable_loadTabBaseSetting [name=gainfulControlSettingFlag]", function () {
        asChangeGainfulControlSettingFlag();
    });

    //----------------


    /*--------------------
     * DateObj取得
     */

    myCarTankaChangeDate = aspit.getDateObj("myCarTankaChangeDate", "単価切替日");
    myCarTankaChangeDate.minYear = 1900;
    myCarTankaChangeDate.maxYear = 2999;
    myCarTankaChangeDate.layerLevel = 1;

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    /*--------------------
     * 検索レイヤ表示用
     */

    /*--------------------
     * 検索フォームイベント割り当て
     */
    $(document).on("change", "#myCarTankaChangeDate_Y, #myCarTankaChangeDate_M, #myCarTankaChangeDate_D", function () {
        myCarTankaChangeDate.setWeekName();
        asChangeTankaChangeDate();
    });
    $("#layerCalenderContainer").find("table.calendar-main>tbody>tr>td").on("click", function () {
        var xDate = $(this).find(".calendar-date").val();
        if (xDate) {
            switch ($(this).parent().parent().parent().parent().find("#layerCalender_labelCalendarTitle").text()) {
                case "単価切替日":
                    asChangeTankaChangeDate();
                    break;
            }
        }
    });


    //検索フォーム：コード・指定方法

    /*--------------------
     * 明細部イベント割り当て
     */
    $(document).on("change", "#shiftApplyFrom", function () {
        asChangeShiftApplyFrom();
    });
    $(document).on("change", "[name=restDakokuSupportKubun]", function () {
        asChangeRestDakokuSupportKubun();
    });
    $(document).on("change", "[name=recalculateTimingKubun]", function () {
        asChangeRecalculateTimingKubun();
    });
    $(document).on("change", "#criteriaTabContent_5 [name='provisionalDataHandling']", (event) => {
        const $showNextWorkDate1span = $("#showNextWorkDate1span");
        switch ($(event.currentTarget).val()) {
            case "1": //確定シフトとして表示する
                $showNextWorkDate1span.text("直近のシフトから算出");
                break;
            case "2": //仮入力シフトとして表示する（シフト予定欄に[仮]で表示する）
                $showNextWorkDate1span.text("直近の通知済シフトから算出・仮入力シフトを含まない");
                break;
            case "0": //表示しない
                $showNextWorkDate1span.text("直近の通知済シフトから算出");
                break;
        }
    });
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input, #meisaiForm select", function () {
        isModified_meisaiForm = true;
    });
    //レイヤフォーム：編集フラグの有効可
    $(document).on("change", "#layerForm_loadLayerCountSetting input, #layerForm_loadLayerCountSetting select, " +
        "#layerForm_loadLayerDateChangeTimeSetting input, #layerForm_loadLayerDateChangeTimeSetting select, " +
        "#layerForm_loadLayerKintaiDataRetouchSetting input, #layerForm_loadLayerKintaiDataRetouchSetting select, " +
        "#layerForm_loadLayerPersonalCostDisplaySetting input, #layerForm_loadLayerPersonalCostDisplaySetting select, " +
        "#layerForm_loadLayerRestDakokuSupportSetting input, #layerForm_loadLayerRestDakokuSupportSetting select, " +
        "#layerForm_loadLayerShiftApplySetting input, #layerForm_loadLayerShiftApplySetting select, " +
        "#layerForm_loadLayerShiftTimeSetting input, #layerForm_loadLayerShiftTimeSetting select, " +
        "#layerForm_loadLayerTankaTimeNameSetting input, #layerForm_loadLayerTankaTimeNameSetting select, " +
        "#layerForm_loadLayerTrafficCostLimit input, #layerForm_loadLayerTrafficCostLimit select ", function () {
        isModified_insertForm = true;
    });

    return true;
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書き★
 *
 * @param vResetFlg リセット時のみtrue
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }
    //表示制御

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandBaseSetting").removeClass("display-none");

        as_loadTabBaseMethod(aspit.getFormData(searchForm, null, null));
    }
}

/**
 * 更新ボタン押下時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnClickUpdateData() {

    // 入力値を検証する
    if (!afValidateUpdateBaseMethod()) {
        return;
    }

    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    var xUpdateData = aspit.getFormData(meisaiForm, null, null);

    asUpdateData(xUpdateData);
}

/**
 * 更新時入力チェック。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateUpdateBaseMethod() {

    var xIdx;
    var xIndexString;
    //=========基本情報=========
    //入退社前後猶予期間　入社前
    var $xEntryWaitTerm = $("#enterCompanyWaitTerm");
    if (!aspit.validateNumericCode0($xEntryWaitTerm, "入社前猶予期間", 2, {})) {
        asOnClick_loadTabBaseMethod();
        aspit.setFocus($xEntryWaitTerm);
        return false;
    }

    //入退社前後猶予期間　退社前
    var $xLeaveWaitTerm = $("#leaveCompanyWaitTerm");
    if (!aspit.validateNumericCode0($xLeaveWaitTerm, "退社前猶予期間", 2, {})) {
        asOnClick_loadTabBaseMethod();
        aspit.setFocus($xLeaveWaitTerm);
        return false;
    }

    //単価時間設定　使用個数
    var $TankaNmUsingCount = $("#tankaTimeRangeUsingCount");
    var xTankaNmIdList = ["tankaTimeRangeName1", "tankaTimeRangeName2", "tankaTimeRangeName3", "tankaTimeRangeName4"];
    for (xIdx = 3; xIdx >= 1; xIdx--) {
        if ($TankaNmUsingCount.val() < (xIdx + 1).toString()) {
            if ($("#" + xTankaNmIdList[xIdx]).val() !== "") {
                alert("単価時間帯名称使用個数を超えて単価時間帯を設定しています。");
                aspit.setFocus($TankaNmUsingCount);
                return false;
            }
        }
    }

    //単価の名称1～名称5（禁則チェック・全角文字数チェック(10)）
    for (xIdx in xTankaNmIdList) {
        var $xTankaNm = $("#" + xTankaNmIdList[xIdx]);
        xIndexString = String(parseInt(xIdx, 10) + 1);
        if (!aspit.validateMaxLength($xTankaNm, "単価時間帯名称" + xIndexString, 10)) {
            asOnClick_loadTabBaseMethod();
            aspit.setFocus($xTankaNm);
            return false;
        }
    }

    //カウント名称　使用個数
    var $CountNmUsingCount = $("#countUsingCount");
    var xCountNmIdList = ["countName1", "countName2", "countName3", "countName4", "countName5"];
    var xCountIdList = ["countTanka1", "countTanka2", "countTanka3", "countTanka4", "countTanka5"];
    for (xIdx = 4; xIdx >= 1; xIdx--) {
        if ($CountNmUsingCount.val() < (xIdx + 1).toString()) {
            if ($("#" + xCountNmIdList[xIdx]).val() !== "") {
                alert("カウント設定使用個数を超えてカウントを設定しています。");
                aspit.setFocus($CountNmUsingCount);
                return false;
            }

            var xCountTanka = $("#" + xCountIdList[xIdx]);
            if (xCountTanka.val() !== "" &&
                xCountTanka.val() !== "0") {
                alert("カウント設定使用個数を超えてカウントを設定しています。");
                aspit.setFocus($CountNmUsingCount);
                return false;
            }
        }
    }

    //カウントの名称1～名称5（禁則チェック・全角文字数チェック(10)）
    for (xIdx in xCountNmIdList) {
        var $xCountNm = $("#" + xCountNmIdList[xIdx]);
        xIndexString = String(parseInt(xIdx, 10) + 1);
        if (!aspit.validateMaxLength($xCountNm, "カウント名称" + xIndexString, 10)) {
            asOnClick_loadTabBaseMethod();
            aspit.setFocus($xCountNm);
            return false;
        }
    }

    //カウント1～5（数値チェック・桁数チェック）
    for (xIdx in xCountIdList) {
        var $xCount = $("#" + xCountIdList[xIdx]);

        if ($xCount.val() !== "") {

            xIndexString = String(parseInt(xIdx, 10) + 1);
            if (!aspit.validateNumericCode0($xCount, "カウント単価" + xIndexString, 6)) {
                asOnClick_loadTabBaseMethod();
                aspit.setFocus($xCount);
                return false;
            }
        }
    }

    //=========人件費・研修=========

    //優先順位
    var $order1 = $("#tankaCalculatePriorityTimeRange");
    var $order2 = $("#tankaCalculatePriorityWeek");
    var $order3 = $("#tankaCalculatePriorityOuen");
    if (parseInt($order1.val(), 10) + parseInt($order2.val(), 10) + parseInt($order3.val(), 10) !== 6) {
        alert("単価計算の優先順位は重複登録できません");
        asOnClick_loadTabPersonalCostTrain();
        aspit.setFocus($order1);
        return false;
    }

    //手当の名称1～名称5（禁則チェック・全角文字数チェック(10)）
    var xControlPersonalCostNmIdList = ["controlPersonalCostName1", "controlPersonalCostName2", "controlPersonalCostName3"];
    for (xIdx in xControlPersonalCostNmIdList) {
        var $xControlPersonalCostNm = $("#" + xControlPersonalCostNmIdList[xIdx]);
        xIndexString = String(parseInt(xIdx, 10) + 1);
        if (!aspit.validateMaxLength($xControlPersonalCostNm, "調整人件費" + xIndexString, 10, {})) {
            asOnClick_loadTabPersonalCostTrain();
            aspit.setFocus($xControlPersonalCostNm);
            return false;
        }
    }

    //手当の名称1～名称5（禁則チェック・全角文字数チェック(10)）
    var xTeateNmIdList = ["teateName1", "teateName2", "teateName3", "teateName4", "teateName5"];
    for (xIdx in xTeateNmIdList) {
        var $xTeateNm = $("#" + xTeateNmIdList[xIdx]);
        xIndexString = String(parseInt(xIdx, 10) + 1);
        if (!aspit.validateMaxLength($xTeateNm, "手当名称" + xIndexString, 10)) {
            asOnClick_loadTabPersonalCostTrain();
            aspit.setFocus($xTeateNm);
            return false;
        }
    }

    //控除の名称1～名称5（禁則チェック・全角文字数チェック(10)）
    var xKoujoNmIdList = ["koujoName1", "koujoName2", "koujoName3", "koujoName4", "koujoName5"];
    for (xIdx in xKoujoNmIdList) {
        var $xKoujoNm = $("#" + xKoujoNmIdList[xIdx]);
        xIndexString = String(parseInt(xIdx, 10) + 1);
        if (!aspit.validateMaxLength($xKoujoNm, "控除名称" + xIndexString, 10)) {
            asOnClick_loadTabPersonalCostTrain();
            aspit.setFocus($xKoujoNm);
            return false;
        }
    }

    // 交通費の上限設定（数値チェック(8,0)・マイナスチェック）
    var $trafficCostKigyoLimitSetting = $("#trafficCostKigyoLimitSetting");
    if ($trafficCostKigyoLimitSetting.val() !== "") {
        if (!aspit.validateNumericCode1($trafficCostKigyoLimitSetting, "企業上限設定", 8)) {
            asOnClick_loadTabPersonalCostTrain();
            aspit.setFocus($trafficCostKigyoLimitSetting);
            return false;
        }
    }

    //研修期間（禁則チェック・数値チェック(在籍期間(2,0)/勤務日数(3,0)/勤務時間(3,0))・正数チェック）
    var xSuffixList = ["Shain", "Part", "Arbeit"];
    for (xIdx in xSuffixList) {
        var $xTrainTerm = $("#trainTermValue" + xSuffixList[xIdx]);
        var xTrainTermKubun = $("input[name=trainTermKubun" + xSuffixList[xIdx] + "]:checked").val();

        if ($xTrainTerm.val() !== "") {
            var xLength;
            switch (xTrainTermKubun) {
                case "0": //在籍期間
                    if ($("input[name=trainTermUnit" + xSuffixList[xIdx] + "]:checked").val() === "0") {
                        xLength = 2;
                    } else {
                        xLength = 3;
                    }
                    break;
                case "1": //勤務日数
                    xLength = 3;
                    break;
                case "2": //勤務時間
                    xLength = 3;
                    break;
            }
            if (!aspit.validateNumericCode1($xTrainTerm, "研修期間", xLength, {
                "trim": false,
                "removeQuote": true,
                "removeComma": true
            })) {
                asOnClick_loadTabPersonalCostTrain();
                aspit.setFocus($xTrainTerm);
                return false;
            }

            if ($xTrainTerm.val() - 0 <= 0) {
                alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "0より大きい数値"));
                asOnClick_loadTabPersonalCostTrain();
                aspit.setFocus($xTrainTerm);
                return false;
            }
        }
    }

    //日付妥当性チェック
    var $myCarNewYear = $("#myCarTankaChangeDate_Y");
    var $myCarNewMonth = $("#myCarTankaChangeDate_M");
    var $myCarNewDay = $("#myCarTankaChangeDate_D");
    if (!aspit.validateDateByPrefix("myCarTankaChangeDate", "単価切替日", false, false)) {
        asOnClick_loadTabPersonalCostTrain();
        aspit.setFocus($myCarNewYear);
        return false;
    }

    //リッター旧単価
    var $xMyCarLitterTanka = $("#myCarLitterTanka");
    var $xMileagePerLiter = $("#mileagePerLiter");
    var $xMyCarLitterNewTanka = $("#myCarLitterNewTanka");
    if ($xMileagePerLiter.val() !== "" && $xMyCarLitterTanka.val() === "") {
        //走行距離が入力されている場合のみ入力必須
        alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "リッター単価"));
        asOnClick_loadTabPersonalCostTrain();
        aspit.setFocus($xMyCarLitterTanka);
        return false;
    }
    if (!aspit.validateNumeric($xMyCarLitterTanka, "リッター単価", 4, 1)) {
        asOnClick_loadTabPersonalCostTrain();
        aspit.setFocus($xMyCarLitterTanka);
        return false;
    }
    if ($xMyCarLitterTanka.val() !== "" && $xMyCarLitterTanka.val() - 0 <= 0) {
        alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "0より大きい数値"));
        asOnClick_loadTabPersonalCostTrain();
        aspit.setFocus($xMyCarLitterTanka);
        return false;
    }

    //リッター新単価（単価切替日が入力されている場合のみ）
    if ($myCarNewYear.val() !== "" && $myCarNewMonth.val() !== "" && $myCarNewDay.val() !== "") {
        if ($xMileagePerLiter.val() !== "" && $xMyCarLitterNewTanka.val() === "") {
            //走行距離が入力されている場合のみ入力必須
            alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "リッター新単価"));
            asOnClick_loadTabPersonalCostTrain();
            aspit.setFocus($xMyCarLitterNewTanka);
            return false;
        }
        if (!aspit.validateNumeric($xMyCarLitterNewTanka, "リッター新単価", 4, 1)) {
            asOnClick_loadTabPersonalCostTrain();
            aspit.setFocus($xMyCarLitterNewTanka);
            return false;
        }
        if ($xMyCarLitterNewTanka.val() !== "" && $xMyCarLitterNewTanka.val() - 0 <= 0) {
            alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "0より大きい数値"));
            asOnClick_loadTabPersonalCostTrain();
            aspit.setFocus($xMyCarLitterNewTanka);
            return false;
        }
    }

    //走行距離
    if (($xMyCarLitterTanka.val() !== "" ||
            ($myCarNewYear.val() !== "" && $myCarNewMonth.val() !== "" && $myCarNewDay.val() !== "" && $xMyCarLitterNewTanka.val() !== "")) &&
        $xMileagePerLiter.val() === "") {
        //リッター単価/新単価が入力されている場合のみ入力必須
        alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "燃費"));
        asOnClick_loadTabPersonalCostTrain();
        aspit.setFocus($xMileagePerLiter);
        return false;
    }
    if (!aspit.validateNumeric($xMileagePerLiter, "燃費", 4, 1)) {
        asOnClick_loadTabPersonalCostTrain();
        aspit.setFocus($xMileagePerLiter);
        return false;
    }
    if ($xMileagePerLiter.val() !== "" && $xMileagePerLiter.val() - 0 <= 0) {
        alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "0より大きい数値"));
        asOnClick_loadTabPersonalCostTrain();
        aspit.setFocus($xMileagePerLiter);
        return false;
    }

    //リッター

    //=========タイムレコーダー=========

    // 入力値を検証する
    var xDakokuSupport = $("[name=restDakokuSupportKubun]:checked").val();
    var $restSupport1 = $("#restDakokuSupportMinuteSetting1");
    var $restSupport2 = $("#restDakokuSupportMinuteSetting2");
    var $hasuShoriRestTime = $("#hasuShoriRestTime"); //休憩時間　端数処理
    if (xDakokuSupport === "1") {
        //必須チェック
        if ($restSupport1.val() === "0" && $restSupport2.val() === "0") {
            alert("休憩打刻支援ありの時は休憩設定時間を必ず設定してください。");
            asOnClick_loadTabTimeRecorder();
            aspit.setFocus($restSupport1);
            return false;
        }

        //店舗設定の場合、端数とのチェックはなし※その代わり、画面にコメントを追加
        if ($restSupport1.val() % $hasuShoriRestTime.val() !== 0) {
            alert("時間端数処理・休憩時間に対して休憩設定時間の設定が間違っています。");
            asOnClick_loadTabTimeRecorder();
            aspit.setFocus($restSupport1);
            return false;
        }

        if ($restSupport2.val() % $hasuShoriRestTime.val() !== 0) {
            alert("時間端数処理・休憩時間に対して休憩設定時間の設定が間違っています。");
            asOnClick_loadTabTimeRecorder();
            aspit.setFocus($restSupport2);
            return false;
        }
    }

    //=========シフト=========

    //-- 日付切替時刻とシフト開始～終了時間の関係
    var $objFocus = $("#shiftTimeHourFrom");
    var xTimeFrom = $objFocus.val() + ":" + $("#shiftTimeMinuteFrom").val();
    var xTimeTo = $("#shiftTimeHourTo").val() + ":" + $("#shiftTimeMinuteTo").val();
    var xDateChangeTime = $("#dateChangeTimeHour").val() + ":" + $("#dateChangeTimeMinute").val();
    if (!afValidateUpdateShiftTimeSetting(xTimeFrom, xTimeTo, xDateChangeTime, $objFocus)) {
        asOnClick_loadTabShift();
        aspit.setFocus($objFocus);
        return;
    }

    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asUpdateData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#commandUpdate").addClass("display-none");
    asHideMainMessage();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateData"
        , url: URL_INSERT_UPDATE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage === "") {
                asShowMainMessage(getAspitMessage(CODE_UPDATE_SUCCESSFUL));
            } else {
                asShowMainMessage(json.resultMessage);
            }
            if (json.count > 0) {
                $("#isanPersonalCost").removeClass("display-none");
            }
            //「有休付与パターン設定」コマンドボタン表示制御
            if (json["hidPaidHolidayKubun"] !== "2") {
                $("#commandGainfulPattern").addClass("display-none");
            } else {
                $("#commandGainfulPattern").removeClass("display-none");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
        }
        , complete: function () { // 共通後処理
            isModified_meisaiForm = false;
            $("#content_full").empty().hide();

            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "勤怠基本マスタ"))) {
            return false;
        }
    }
    return true;
}

/**
 * レイヤを非表示にする前に呼び出される処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @param vLayerLevel レイヤ階層値。１～３。
 * @returns {boolean} レイヤを非表示にする場合true、false時は中断
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    if (isModified_insertForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
    }
    //編集ﾌﾗｸﾞ初期化
    isModified_insertForm = false;
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

function asShowMeisaiMessage(vMessage) {
    $("#result").html(aspit.lfToBr(vMessage));
    $("#resultCodeContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

//endregion

//region loadTabBaseMethod用の関数

/**
 * loadTabBaseMethodボタン押下時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version Rev 21.9.29  No.243 勤怠シフトアプリ by 川上
 */
function asOnClick_loadTabBaseMethod() {

    $("#loadTabBaseMethod").addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
    $("#loadTabPersonalCostTrain").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $("#loadTabTimeRecorder").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $("#loadTabShift").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $("#loadTabApp").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");

    $("#criteriaTabContent_1").removeClass("display-none");
    $("#criteriaTabContent_2").addClass("display-none");
    $("#criteriaTabContent_3").addClass("display-none");
    $("#criteriaTabContent_4").addClass("display-none");
    $("#criteriaTabContent_5").addClass("display-none");
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadTabBaseMethod(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    $("#commandUpdate").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadTabBaseMethod"
        , url: URL_LOAD_TAB_BASE_METHOD
        , data: vData
        , success: as_loadTabBaseMethod_success
        , error: as_loadTabBaseMethod_error
        , complete: as_loadTabBaseMethod_complete
    });
}

/**
 * as_loadTabBaseMethodの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadTabBaseMethod_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadTabBaseMethod").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示]
            asChangeShiftApplyFrom();
            asChangeRestDakokuSupportKubun();
            changeTrainTermKubun(0);
            changeTrainTermKubun(1);
            changeTrainTermKubun(2);
            changeTimeUnitAnalysis();
            asChangeRecalculateTimingKubun();
            asSetPersonalCostTotalStartDayLbl();
            asOnchangeDayChange(1);
            asChangeTrainTermValue();
            asChangeTankaChangeDate();
            asChangeCalculateTargetHolidayShift();
            asChangeGainfulControlSettingFlag();
            $("#criteriaTabContent_5 [name='provisionalDataHandling']:checked").change();
            $("#resultContainer").show();
            $("#commandUpdate").removeClass("display-none");

            if ($("#notInsertFlag").val() !== "1") {
                //企業設定がある場合
                $("#commandTimeRangeSetting").removeClass("display-none");
                $("#commandWorkKubunSetting").removeClass("display-none");
                $("#commandKintaiInputControl").removeClass("display-none");
                $("#commandTimeRecorderInputControl").removeClass("display-none");
                $("#commandKintaiShiftTimeRangeSetting").removeClass("display-none");
                $("#commandOuenSettingByTenpo").removeClass("display-none");
                $("#commandFixedTimeFixedDayCount").removeClass("display-none");
                if ($("#hidPaidHolidayKubun").val() === "2") {
                    $("#commandGainfulPattern").removeClass("display-none");
                }
            } else {
                //企業設定がない場合
                //店舗設定ボタン
                $(".tenpoSettingSize").addClass("display-none");
            }

            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

/**
 * as_loadTabBaseMethodのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadTabBaseMethod_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadTabBaseMethodの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadTabBaseMethod_complete(responseText, textStatus, jqXHR) {
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region loadTabPersonalCostTrain用の関数

/**
 * loadTabPersonalCostTrainボタン押下時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version Rev 21.9.29  No.243 勤怠シフトアプリ by 川上
 */
function asOnClick_loadTabPersonalCostTrain() {

    $("#loadTabBaseMethod").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $("#loadTabPersonalCostTrain").addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
    $("#loadTabTimeRecorder").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $("#loadTabShift").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $("#loadTabApp").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");

    $("#criteriaTabContent_1").addClass("display-none");
    $("#criteriaTabContent_2").removeClass("display-none");
    $("#criteriaTabContent_3").addClass("display-none");
    $("#criteriaTabContent_4").addClass("display-none");
    $("#criteriaTabContent_5").addClass("display-none");
}

//endregion

//region loadTabTimeRecorder用の関数

/**
 * loadTabTimeRecorderボタン押下時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version Rev 21.9.29  No.243 勤怠シフトアプリ by 川上
 */
function asOnClick_loadTabTimeRecorder() {

    $("#loadTabBaseMethod").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $("#loadTabPersonalCostTrain").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $("#loadTabTimeRecorder").addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
    $("#loadTabShift").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $("#loadTabApp").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");

    $("#criteriaTabContent_1").addClass("display-none");
    $("#criteriaTabContent_2").addClass("display-none");
    $("#criteriaTabContent_3").removeClass("display-none");
    $("#criteriaTabContent_4").addClass("display-none");
    $("#criteriaTabContent_5").addClass("display-none");
}

//endregion

//region loadTabShift用の関数

/**
 * loadTabShiftボタン押下時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version Rev 21.9.29  No.243 勤怠シフトアプリ by 川上
 */
function asOnClick_loadTabShift() {

    $("#loadTabBaseMethod").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $("#loadTabPersonalCostTrain").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $("#loadTabTimeRecorder").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $("#loadTabShift").addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
    $("#loadTabApp").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");

    $("#criteriaTabContent_1").addClass("display-none");
    $("#criteriaTabContent_2").addClass("display-none");
    $("#criteriaTabContent_3").addClass("display-none");
    $("#criteriaTabContent_4").removeClass("display-none");
    $("#criteriaTabContent_5").addClass("display-none");
}

//endregion

//region loadTabApp用の関数

/**
 * loadTabAppボタン押下時処理。
 *
 * @version Rev 21.9.29  No.243 勤怠シフトアプリ 新規作成　by 川上
 */
function asOnClick_loadTabApp() {

    $("#loadTabBaseMethod").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $("#loadTabPersonalCostTrain").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $("#loadTabTimeRecorder").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $("#loadTabShift").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $("#loadTabApp").addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");

    $("#criteriaTabContent_1").addClass("display-none");
    $("#criteriaTabContent_2").addClass("display-none");
    $("#criteriaTabContent_3").addClass("display-none");
    $("#criteriaTabContent_4").addClass("display-none");
    $("#criteriaTabContent_5").removeClass("display-none");
}

//endregion

//region loadLayerSearch用の関数

/**
 * loadLayerSearchボタン押下時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnClick_loadLayerSearch(vMode) {

    isModified_insertForm = false;

    var xLimit = aspit.loadCookie("pageLimit", 10);
    var xDisplayOrder = aspit.loadCookie("displayOrder", 1);
    var xMergeData = [];
    xMergeData.push({"name": "mode", "value": vMode});
    xMergeData.push({"name": "pageLimit", "value": xLimit});
    xMergeData.push({"name": "displayOrder", "value": xDisplayOrder});

    //レイヤ表示
    as_loadLayerSearch(aspit.getFormData(null, xMergeData, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadLayerSearch(vData) {

    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerSearch"
        , url: URL_LOAD_LAYER_SEARCH
        , data: vData
        , success: function () {
            //レイヤを初期化して表示

            aspit.openLayer(xLayerLevel);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

function as_searchLayerSearch(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細部をクリア
    $("#searchTenpoKintaiMaster_meisaiContainer").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#searchTenpoKintaiMaster_meisaiContainer"
        , name: "as_searchLayerSearch"
        , url: URL_LOAD_LAYER_SEARCH_MEISAI
        , data: vData
        , success: function () {
            var resultCode = ($("#resultCode").val() - 0);
            if (resultCode === CODE_SUCCESSFUL) {
                //明細表示＆縦位置調整
                var $xLayerContainer = $("#layerLevel1Container");
                aspit.adjustLayerVerticalPosition($xLayerContainer, vData["layerTop"]);
                $("#searchTenpoKintaiMaster_meisaiContainer").show();
            } else {
                asShowMeisaiMessage(getAspitMessage(resultCode));
            }
        }
        , error: function (responseText) {
            //Ajaxエラー
            $("body").empty().append(responseText);
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });

}

/**
 * 明細部のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asStartMeisaiPaginationTenpoSetting(vObj, vPaginatorName) {
    //検索実行

    as_searchLayerSearch(aspit.getFormData(searchTenpo_meisaiForm, null, vPaginatorName));
}

//endregion

//region loadLayerTankaTimeNameSetting用の関数

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadLayerTankaTimeNameSetting(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerTankaTimeNameSetting"
        , url: URL_LOAD_LAYER_TANKA_TIME_NAME_SETTING
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 更新実行処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnclick_updateTankaTimeNameSetting(xMergeData, vUpdateMode) {

    if (vUpdateMode === TENPO_SETTING_INSERT) {
        // 入力値を検証する
        if (!afValidateUpdateTankaTimeNameSetting()) {
            return;
        }

        if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
            return;
        }
    } else {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
            return;
        }
    }

    //編集ﾌﾗｸﾞ false
    isModified_insertForm = false;

    xMergeData.push({"name": "tenpoCode", "value": $("#tenpoCode_loadLayerTankaTimeNameSetting").val()});
    xMergeData.push({"name": "gyotaiCode", "value": $("#gyotaiCode_loadLayerTankaTimeNameSetting").val()});

    var xSearchData = aspit.getFormData(layerForm_loadLayerTankaTimeNameSetting, xMergeData, null);
    asUpdateDataTankaTimeNameSetting(xSearchData, vUpdateMode);
}

/**
 * 更新時入力チェック。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateUpdateTankaTimeNameSetting() {

    var xIdx;

    //単価時間設定　使用個数
    var $TankaNmUsingCount = $("#tankaTimeRangeUsingCount_loadLayerTankaTimeNameSetting");
    var xTankaNmIdList = ["tankaTimeName1", "tankaTimeName2", "tankaTimeName3", "tankaTimeName4"];
    for (xIdx = 3; xIdx >= 1; xIdx--) {
        if ($TankaNmUsingCount.val() < (xIdx + 1).toString()) {
            if ($("#" + xTankaNmIdList[xIdx] + "_loadLayerTankaTimeNameSetting").val() !== "") {
                alert("単価時間帯名称使用個数を超えて単価時間帯を設定しています。");
                aspit.setFocus($TankaNmUsingCount);
                return false;
            }
        }
    }

    //単価の名称1～名称5（禁則チェック・全角文字数チェック(10)）
    for (xIdx in xTankaNmIdList) {
        var $xTankaNm = $("#" + xTankaNmIdList[xIdx] + "_loadLayerTankaTimeNameSetting");
        var xIndexString = String(parseInt(xIdx, 10) + 1);
        if (!aspit.validateMaxLength($xTankaNm, "単価時間帯名称" + xIndexString, 10)) {
            return false;
        }
    }

    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vUpdateMode 1:登録/更新 2:削除
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asUpdateDataTankaTimeNameSetting(vData, vUpdateMode) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#detailArea_loadLayerTankaTimeNameSetting").addClass("display-none");
    asHideMainMessage();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateDataTankaTimeNameSetting"
        , url: URL_INSERT_UPDATE_TANKA_TIME_NAME_SETTING
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage === "") {
                if (vUpdateMode === TENPO_SETTING_INSERT) {
                    asShowMainMessage_loadLayerTankaTimeNameSetting(getAspitMessage(CODE_UPDATE_SUCCESSFUL));
                } else {
                    asShowMainMessage_loadLayerTankaTimeNameSetting(getAspitMessage(CODE_DELETE_SUCCESSFUL));
                }
            } else {
                asShowMainMessage_loadLayerTankaTimeNameSetting(json.resultMessage);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerTankaTimeNameSetting(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asShowMainMessage_loadLayerTankaTimeNameSetting(vMessage) {
    $("#messageText_loadLayerTankaTimeNameSetting").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerTankaTimeNameSetting").removeClass("display-none");
}

//endregion

//region loadLayerCountSetting用の関数

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadLayerCountSetting(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerCountSetting"
        , url: URL_LOAD_LAYER_COUNT_SETTING
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 更新実行処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnclick_updateCountSetting(xMergeData, vUpdateMode) {

    if (vUpdateMode === TENPO_SETTING_INSERT) {
        // 入力値を検証する
        if (!afValidateUpdateCountSetting()) {
            return;
        }

        if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
            return;
        }
    } else {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
            return;
        }
    }

    //編集ﾌﾗｸﾞ false
    isModified_insertForm = false;

    xMergeData.push({"name": "tenpoCode", "value": $("#tenpoCode_loadLayerCountSetting").val()});
    xMergeData.push({"name": "gyotaiCode", "value": $("#gyotaiCode_loadLayerCountSetting").val()});

    var xSearchData = aspit.getFormData(layerForm_loadLayerCountSetting, xMergeData, null);
    asUpdateDataCountSetting(xSearchData, vUpdateMode);
}

/**
 * 更新時入力チェック。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateUpdateCountSetting() {


    var xIdx;
    var xIndexString;

    //カウント名称　使用個数
    var $CountNmUsingCount = $("#countUsingCount_loadLayerCountSetting");
    var xCountNmIdList = ["countTankaName1", "countTankaName2", "countTankaName3", "countTankaName4", "countTankaName5"];
    var xCountIdList = ["countTanka1", "countTanka2", "countTanka3", "countTanka4", "countTanka5"];
    for (xIdx = 4; xIdx >= 1; xIdx--) {
        if ($CountNmUsingCount.val() < (xIdx + 1).toString()) {
            var $CountName = $("#" + xCountNmIdList[xIdx] + "_loadLayerCountSetting");
            if ($CountName.val() !== "") {
                alert("カウント設定使用個数を超えてカウントを設定しています。");
                aspit.setFocus($CountName);
                return false;
            }

            var $CountTanka = $("#" + xCountIdList[xIdx] + "_loadLayerCountSetting");
            if ($CountTanka.val() !== "" &&
                $CountTanka.val() !== "0") {
                alert("カウント設定使用個数を超えてカウントを設定しています。");
                aspit.setFocus($CountTanka);
                return false;
            }

        }
    }

    //カウントの名称1～名称5（禁則チェック・全角文字数チェック(10)）
    for (xIdx in xCountNmIdList) {
        var $xCountNm = $("#" + xCountNmIdList[xIdx] + "_loadLayerCountSetting");
        xIndexString = String(parseInt(xIdx, 10) + 1);
        if (!aspit.validateMaxLength($xCountNm, "カウント名称" + xIndexString, 10)) {
            return false;
        }
    }

    //カウント1～5（数値チェック・桁数チェック）
    for (xIdx in xCountIdList) {
        var $xCount = $("#" + xCountIdList[xIdx] + "_loadLayerCountSetting");

        if ($xCount.val() !== "") {
            xIndexString = String(parseInt(xIdx, 10) + 1);
            if (!aspit.validateNumericCode0($xCount, "カウント単価" + xIndexString, 6)) {
                return false;
            }
        }
    }

    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vUpdateMode 1:登録/更新 2:削除
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asUpdateDataCountSetting(vData, vUpdateMode) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#detailArea_loadLayerCountSetting").addClass("display-none");
    asHideMainMessage();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateDataCountSetting"
        , url: URL_INSERT_UPDATE_COUNT_SETTING
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage === "") {
                if (vUpdateMode === TENPO_SETTING_INSERT) {
                    asShowMainMessage_loadLayerCountSetting(getAspitMessage(CODE_UPDATE_SUCCESSFUL));
                } else {
                    asShowMainMessage_loadLayerCountSetting(getAspitMessage(CODE_DELETE_SUCCESSFUL));
                }
            } else {
                asShowMainMessage_loadLayerCountSetting(json.resultMessage);
            }
            //違算人件費へのリンク表示
            if (json.count > 0) {
                $("#isanPersonalCost_loadLayerCountSetting").removeClass("display-none");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerCountSetting(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asShowMainMessage_loadLayerCountSetting(vMessage) {
    $("#messageText_loadLayerCountSetting").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerCountSetting").removeClass("display-none");
}

//endregion

//region loadLayerDateChangeTimeSetting用の関数

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadLayerDateChangeTimeSetting(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerDateChangeTimeSetting"
        , url: URL_LOAD_LAYER_DATE_CHANGE_TIME_SETTING
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            asOnchangeDayChange(2);
            aspit.openLayer(xLayerLevel);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 更新実行処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnclick_updateDataDateChangeTimeSetting(xMergeData, vUpdateMode) {

    if (vUpdateMode === TENPO_SETTING_INSERT) {
        // 入力値を検証する
        if (!afValidateUpdateDataDateChangeTimeSetting()) {
            return;
        }

        if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
            return;
        }
    } else {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
            return;
        }
    }

    //編集ﾌﾗｸﾞ false
    isModified_insertForm = false;

    xMergeData.push({"name": "tenpoCode", "value": $("#tenpoCode_loadLayerDateChangeTimeSetting").val()});
    xMergeData.push({"name": "gyotaiCode", "value": $("#gyotaiCode_loadLayerDateChangeTimeSetting").val()});

    var xSearchData = aspit.getFormData(layerForm_loadLayerDateChangeTimeSetting, xMergeData, null);
    asUpdateDataDateChangeTimeSetting(xSearchData, vUpdateMode);
}

/**
 * 更新時入力チェック。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateUpdateDataDateChangeTimeSetting() {

    var $objFocus = $("#dateChangeTimeHour_loadLayerDateChangeTimeSetting");
    var xDateChangeTime = $objFocus.val() + ":" + $("#dateChangeTimeMinute_loadLayerDateChangeTimeSetting").val();
    var xTimeFrom = $("#shiftTimeFrom_loadLayerDateChangeTimeSetting").val();
    var xTimeTo = $("#shiftTimeTo_loadLayerDateChangeTimeSetting").val();

    return afValidateUpdateShiftTimeSetting(xTimeFrom, xTimeTo, xDateChangeTime, $objFocus);
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vUpdateMode 1:登録/更新 2:削除
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asUpdateDataDateChangeTimeSetting(vData, vUpdateMode) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#detailArea_loadLayerDateChangeTimeSetting").addClass("display-none");

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateDataDateChangeTimeSetting"
        , url: URL_INSERT_UPDATE_DATE_CHANGE_TIME_SETTING
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage === "") {
                if (vUpdateMode === TENPO_SETTING_INSERT) {
                    asShowMainMessage_loadLayerDateChangeTimeSetting(getAspitMessage(CODE_UPDATE_SUCCESSFUL));
                } else {
                    asShowMainMessage_loadLayerDateChangeTimeSetting(getAspitMessage(CODE_DELETE_SUCCESSFUL));
                }
            } else {
                asShowMainMessage_loadLayerDateChangeTimeSetting(json.resultMessage);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerDateChangeTimeSetting(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asShowMainMessage_loadLayerDateChangeTimeSetting(vMessage) {
    $("#messageText_loadLayerDateChangeTimeSetting").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerDateChangeTimeSetting").removeClass("display-none");
}

//endregion

//region loadLayerKintaiDataRetouchSetting用の関数

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadLayerKintaiDataRetouchSetting(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerKintaiDataRetouchSetting"
        , url: URL_LOAD_LAYER_KINTAI_DATA_RETOUCH_SETTING
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 更新実行処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnclick_updateKintaiDataRetouchSetting(xMergeData, vUpdateMode) {

    if (vUpdateMode === TENPO_SETTING_INSERT) {
        // 入力値を検証する
        if (!afValidateUpdateKintaiDataRetouchSetting()) {
            return;
        }

        if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
            return;
        }
    } else {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
            return;
        }
    }

    //編集ﾌﾗｸﾞ false
    isModified_insertForm = false;

    xMergeData.push({"name": "tenpoCode", "value": $("#tenpoCode_loadLayerKintaiDataRetouchSetting").val()});
    xMergeData.push({"name": "gyotaiCode", "value": $("#gyotaiCode_loadLayerKintaiDataRetouchSetting").val()});

    var xSearchData = aspit.getFormData(layerForm_loadLayerKintaiDataRetouchSetting, xMergeData, null);
    asUpdateDataKintaiDataRetouchSetting(xSearchData, vUpdateMode);
}

/**
 * 更新時入力チェック。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateUpdateKintaiDataRetouchSetting() {
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vUpdateMode 1:登録/更新 2:削除
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asUpdateDataKintaiDataRetouchSetting(vData, vUpdateMode) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示

    $("#detailArea_loadLayerKintaiDataRetouchSetting").addClass("display-none");

    asHideMainMessage();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateDataKintaiDataRetouchSetting"
        , url: URL_INSERT_UPDATE_KINTAI_DATA_RETOUCH_SETTING
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage === "") {
                if (vUpdateMode === TENPO_SETTING_INSERT) {
                    asShowMainMessage_loadLayerKintaiDataRetouchSetting(getAspitMessage(CODE_UPDATE_SUCCESSFUL));
                } else {
                    asShowMainMessage_loadLayerKintaiDataRetouchSetting(getAspitMessage(CODE_DELETE_SUCCESSFUL));
                }
            } else {
                asShowMainMessage_loadLayerKintaiDataRetouchSetting(json.resultMessage);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerKintaiDataRetouchSetting(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asShowMainMessage_loadLayerKintaiDataRetouchSetting(vMessage) {
    $("#messageText_loadLayerKintaiDataRetouchSetting").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerKintaiDataRetouchSetting").removeClass("display-none");
}

//endregion

//region loadLayerPersonalCostDisplaySetting用の関数

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadLayerPersonalCostDisplaySetting(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerPersonalCostDisplaySetting"
        , url: URL_LOAD_LAYER_PERSONAL_COST_DISPLAY_SETTING
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 更新実行処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnclick_updatePersonalCostDisplaySetting(xMergeData, vUpdateMode) {

    if (vUpdateMode === TENPO_SETTING_INSERT) {
        // 入力値を検証する
        if (!afValidateUpdatePersonalCostDisplaySetting()) {
            return;
        }

        if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
            return;
        }
    } else {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
            return;
        }
    }

    //編集ﾌﾗｸﾞ false
    isModified_insertForm = false;

    xMergeData.push({"name": "tenpoCode", "value": $("#tenpoCode_loadLayerPersonalCostDisplaySetting").val()});
    xMergeData.push({"name": "gyotaiCode", "value": $("#gyotaiCode_loadLayerPersonalCostDisplaySetting").val()});

    var xSearchData = aspit.getFormData(layerForm_loadLayerPersonalCostDisplaySetting, xMergeData, null);
    asUpdateDataPersonalCostDisplaySetting(xSearchData, vUpdateMode);
}

/**
 * 更新時入力チェック。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateUpdatePersonalCostDisplaySetting() {
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vUpdateMode 1:登録/更新 2:削除
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asUpdateDataPersonalCostDisplaySetting(vData, vUpdateMode) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示

    $("#detailArea_loadLayerPersonalCostDisplaySetting").addClass("display-none");

    asHideMainMessage();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateDataPersonalCostDisplaySetting"
        , url: URL_INSERT_UPDATE_PERSONAL_COST_DISPLAY_SETTING
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage === "") {
                if (vUpdateMode === TENPO_SETTING_INSERT) {
                    asShowMainMessage_loadLayerPersonalCostDisplaySetting(getAspitMessage(CODE_UPDATE_SUCCESSFUL));
                } else {
                    asShowMainMessage_loadLayerPersonalCostDisplaySetting(getAspitMessage(CODE_DELETE_SUCCESSFUL));
                }
            } else {
                asShowMainMessage_loadLayerPersonalCostDisplaySetting(json.resultMessage);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerPersonalCostDisplaySetting(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asShowMainMessage_loadLayerPersonalCostDisplaySetting(vMessage) {
    $("#messageText_loadLayerPersonalCostDisplaySetting").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerPersonalCostDisplaySetting").removeClass("display-none");
}

//endregion

//region loadLayerTrafficCostLimit用の関数

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadLayerTrafficCostLimit(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerTrafficCostLimit"
        , url: URL_LOAD_LAYER_TRAFFIC_COST_LIMIT
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 更新実行処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnclick_updateTrafficCostLimit(xMergeData, vUpdateMode) {

    if (vUpdateMode === TENPO_SETTING_INSERT) {
        // 入力値を検証する
        if (!afValidateUpdateTrafficCostLimit()) {
            return;
        }

        if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
            return;
        }
    } else {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
            return;
        }
    }

    //編集ﾌﾗｸﾞ false
    isModified_insertForm = false;

    xMergeData.push({"name": "tenpoCode", "value": $("#tenpoCode_loadLayerTrafficCostLimit").val()});
    xMergeData.push({"name": "gyotaiCode", "value": $("#gyotaiCode_loadLayerTrafficCostLimit").val()});

    var xSearchData = aspit.getFormData(layerForm_loadLayerTrafficCostLimit, xMergeData, null);
    asUpdateDataTrafficCostLimit(xSearchData, vUpdateMode);
}

/**
 * 更新時入力チェック。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateUpdateTrafficCostLimit() {

    // 交通費の上限設定（数値チェック(8,0)・マイナスチェック）
    var $trafficCostKigyoLimitSetting = $("#trafficCostLimit_loadLayerTrafficCostLimit");
    if ($trafficCostKigyoLimitSetting.val() !== "") {
        if (!aspit.validateNumericCode0($trafficCostKigyoLimitSetting, "交通費上限", 8)) {
            return false;
        }
    }

    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vUpdateMode 1:登録/更新 2:削除
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asUpdateDataTrafficCostLimit(vData, vUpdateMode) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示

    $("#detailArea_loadLayerTrafficCostLimit").addClass("display-none");

    asHideMainMessage();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateDataTrafficCostLimit"
        , url: URL_INSERT_UPDATE_TRAFFIC_COST_LIMIT
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage === "") {
                if (vUpdateMode === TENPO_SETTING_INSERT) {
                    asShowMainMessage_loadLayerTrafficCostLimit(getAspitMessage(CODE_UPDATE_SUCCESSFUL));
                } else {
                    asShowMainMessage_loadLayerTrafficCostLimit(getAspitMessage(CODE_DELETE_SUCCESSFUL));
                }
            } else {
                asShowMainMessage_loadLayerTrafficCostLimit(json.resultMessage);
            }
            //違算人件費へのリンク表示
            if (json.count > 0) {
                $("#isanPersonalCost_loadLayerTrafficCostLimit").removeClass("display-none");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerTrafficCostLimit(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asShowMainMessage_loadLayerTrafficCostLimit(vMessage) {
    $("#messageText_loadLayerTrafficCostLimit").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerTrafficCostLimit").removeClass("display-none");
}

//endregion

//region loadLayerRestDakokuSupportSetting用の関数

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadLayerRestDakokuSupportSetting(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerRestDakokuSupportSetting"
        , url: URL_LOAD_LAYER_REST_DAKOKU_SUPPORT_SETTING
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            asChangeRestDakokuSupportKubun_loadLayerRestDakokuSupportSetting();
            $("#spanRestRoundTime_loadLayerRestDakokuSupportSetting").text($("#hasuShoriRestTime").val());
            aspit.openLayer(xLayerLevel);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 更新実行処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnclick_updateRestDakokuSupportSetting(xMergeData, vUpdateMode) {

    // 入力値を検証する
    var xDakokuSupport = $("[name=restDakokuSupportExists_loadLayerRestDakokuSupportSetting]:checked").val();
    var $restSupport1 = $("#restDakokuSupportSetting1_loadLayerRestDakokuSupportSetting");
    var $restSupport2 = $("#restDakokuSupportSetting2_loadLayerRestDakokuSupportSetting");
    var $hasuShoriRestTime = $("#hasuShoriRestTime"); //休憩時間　端数処理
    if (vUpdateMode === TENPO_SETTING_INSERT) {
        if (!afValidateUpdateRestDakokuSupportSetting(xDakokuSupport, $restSupport1, $restSupport2, $hasuShoriRestTime)) {
            return;
        }

        if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
            return;
        }
    } else {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
            return;
        }
    }

    //編集ﾌﾗｸﾞ false
    isModified_insertForm = false;

    xMergeData.push({"name": "tenpoCode", "value": $("#tenpoCode_loadLayerRestDakokuSupportSetting").val()});
    xMergeData.push({"name": "gyotaiCode", "value": $("#gyotaiCode_loadLayerRestDakokuSupportSetting").val()});

    var xSearchData = aspit.getFormData(layerForm_loadLayerRestDakokuSupportSetting, xMergeData, null);
    asUpdateDataRestDakokuSupportSetting(xSearchData, vUpdateMode);
}

/**
 * 更新時入力チェック。
 *
 * @param vDakokuSupportKubun 打刻支援区分
 * @param vObjRestSupport1 打刻支援分1
 * @param vObjRestSupport2 打刻支援分2
 * @param vObjHasuShoriRestTime 休憩時間端数処理
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateUpdateRestDakokuSupportSetting(vDakokuSupportKubun, vObjRestSupport1, vObjRestSupport2, vObjHasuShoriRestTime) {

    if (vDakokuSupportKubun === "1") {
        //必須チェック
        if (vObjRestSupport1.val() === "0" && vObjRestSupport2.val() === "0") {
            alert("休憩打刻支援ありの時は休憩設定時間を必ず設定してください。");
            aspit.setFocus(vObjRestSupport1);
            return false;
        }

        //店舗設定の場合、端数とのチェックはなし※その代わり、画面にコメントを追加
        if (vObjRestSupport1.val() % vObjHasuShoriRestTime.val() !== 0) {
            alert("時間端数処理・休憩時間に対して休憩設定時間の設定が間違っています。");
            asOnClick_loadTabTimeRecorder();
            aspit.setFocus(vObjRestSupport1);
            return false;
        }

        if (vObjRestSupport2.val() % vObjHasuShoriRestTime.val() !== 0) {
            alert("時間端数処理・休憩時間に対して休憩設定時間の設定が間違っています。");
            asOnClick_loadTabTimeRecorder();
            aspit.setFocus(vObjRestSupport2);
            return false;
        }
    }

    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vUpdateMode 1:登録/更新 2:削除
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asUpdateDataRestDakokuSupportSetting(vData, vUpdateMode) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#detailArea_loadLayerRestDakokuSupportSetting").addClass("display-none");
    asHideMainMessage();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateDataRestDakokuSupportSetting"
        , url: URL_INSERT_UPDATE_REST_DAKOKU_SUPPORT_SETTING
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage === "") {
                if (vUpdateMode === TENPO_SETTING_INSERT) {
                    asShowMainMessage_loadLayerRestDakokuSupportSetting(getAspitMessage(CODE_UPDATE_SUCCESSFUL));
                } else {
                    asShowMainMessage_loadLayerRestDakokuSupportSetting(getAspitMessage(CODE_DELETE_SUCCESSFUL));
                }
            } else {
                asShowMainMessage_loadLayerRestDakokuSupportSetting(json.resultMessage);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerRestDakokuSupportSetting(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asShowMainMessage_loadLayerRestDakokuSupportSetting(vMessage) {
    $("#messageText_loadLayerRestDakokuSupportSetting").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerRestDakokuSupportSetting").removeClass("display-none");
}

//endregion

//region loadLayerShiftTimeSetting用の関数

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadLayerShiftTimeSetting(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerShiftTimeSetting"
        , url: URL_LOAD_LAYER_SHIFT_TIME_SETTING
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 更新実行処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnclick_updateShiftTimeSetting(xMergeData, vUpdateMode) {

    // 入力値を検証する
    var $objFocus = $("#shiftStartTimeHour_loadLayerShiftTimeSetting");
    var xTimeFrom = $objFocus.val() + ":" + $("#shiftStartTimeMinute_loadLayerShiftTimeSetting").val();
    var xTimeTo = $("#shiftEndTimeHour_loadLayerShiftTimeSetting").val() + ":" + $("#shiftEndTimeMinute_loadLayerShiftTimeSetting").val();
    var xDateChangeTime = $("#dateChangeTime_loadLayerShiftTimeSetting").val();
    if (vUpdateMode === TENPO_SETTING_INSERT) {
        if (!afValidateUpdateShiftTimeSetting(xTimeFrom, xTimeTo, xDateChangeTime, $objFocus)) {
            return;
        }

        if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
            return;
        }
    } else {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
            return;
        }
    }

    //編集ﾌﾗｸﾞ false
    isModified_insertForm = false;

    xMergeData.push({"name": "tenpoCode", "value": $("#tenpoCode_loadLayerShiftTimeSetting").val()});
    xMergeData.push({"name": "gyotaiCode", "value": $("#gyotaiCode_loadLayerShiftTimeSetting").val()});

    var xSearchData = aspit.getFormData(layerForm_loadLayerShiftTimeSetting, xMergeData, null);
    asUpdateDataShiftTimeSetting(xSearchData, vUpdateMode);
}

/**
 * 更新時入力チェック。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateUpdateShiftTimeSetting(vShiftTimeFrom, vShiftTimeTo, vDateChangeTime, vObjFocus) {

    var xShiftTimeIsError = false;
    //-- シフト開始時間がシフト終了時間より小さい場合（0時跨ぎ考慮）
    if (vShiftTimeFrom > vShiftTimeTo) {
        //-- 「シフト開始時間～24時」と「0時～シフト終了時間」の範囲をﾁｪｯｸ
        if (vShiftTimeFrom < vDateChangeTime && vDateChangeTime <= "24:00") {
            xShiftTimeIsError = true;
        }
        if ("00:00" <= vDateChangeTime && vDateChangeTime < vShiftTimeTo) {
            xShiftTimeIsError = true;
        }
    } else {
        //-- 「シフト開始時間～シフト終了時間」の範囲をﾁｪｯｸ
        if (vShiftTimeFrom < vDateChangeTime && vDateChangeTime < vShiftTimeTo) {
            xShiftTimeIsError = true;
        }
    }

    if (xShiftTimeIsError) {
        alert("日付切替時刻がシフト開始時間～シフト終了時間の範囲内となる設定はできません。");
        aspit.setFocus(vObjFocus);
        return false;
    }

    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vUpdateMode 1:登録/更新 2:削除
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asUpdateDataShiftTimeSetting(vData, vUpdateMode) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#detailArea_loadLayerShiftTimeSetting").addClass("display-none");
    asHideMainMessage();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateDataShiftTimeSetting"
        , url: URL_INSERT_UPDATE_SHIFT_TIME_SETTING
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage === "") {
                if (vUpdateMode === TENPO_SETTING_INSERT) {
                    asShowMainMessage_loadLayerShiftTimeSetting(getAspitMessage(CODE_UPDATE_SUCCESSFUL));
                } else {
                    asShowMainMessage_loadLayerShiftTimeSetting(getAspitMessage(CODE_DELETE_SUCCESSFUL));
                }
            } else {
                asShowMainMessage_loadLayerShiftTimeSetting(json.resultMessage);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerShiftTimeSetting(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asShowMainMessage_loadLayerShiftTimeSetting(vMessage) {
    $("#messageText_loadLayerShiftTimeSetting").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerShiftTimeSetting").removeClass("display-none");
}

//endregion

//region loadLayerShiftApplySetting用の関数

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadLayerShiftApplySetting(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerShiftApplySetting"
        , url: URL_LOAD_LAYER_SHIFT_APPLY_SETTING
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            asChangeShiftApplyFrom_loadLayerShiftApplySetting();
            aspit.openLayer(xLayerLevel);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 更新実行処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnclick_updateShiftApplySetting(xMergeData, vUpdateMode) {

    if (vUpdateMode === TENPO_SETTING_INSERT) {
        // 入力値を検証する
        if (!afValidateUpdateShiftApplySetting()) {
            return;
        }

        if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
            return;
        }
    } else {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
            return;
        }
    }

    //編集ﾌﾗｸﾞ false
    isModified_insertForm = false;

    xMergeData.push({"name": "tenpoCode", "value": $("#tenpoCode_loadLayerShiftApplySetting").val()});
    xMergeData.push({"name": "gyotaiCode", "value": $("#gyotaiCode_loadLayerShiftApplySetting").val()});

    var xSearchData = aspit.getFormData(layerForm_loadLayerShiftApplySetting, xMergeData, null);
    asUpdateDataShiftApplySetting(xSearchData, vUpdateMode);
}

/**
 * 更新時入力チェック。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateUpdateShiftApplySetting() {
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vUpdateMode 1:登録/更新 2:削除
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asUpdateDataShiftApplySetting(vData, vUpdateMode) {

    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#detailArea_loadLayerShiftApplySetting").addClass("display-none");
    asHideMainMessage();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateDataShiftApplySetting"
        , url: URL_INSERT_UPDATE_SHIFT_APPLY_SETTING
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage === "") {
                if (vUpdateMode === TENPO_SETTING_INSERT) {
                    asShowMainMessage_loadLayerShiftApplySetting(getAspitMessage(CODE_UPDATE_SUCCESSFUL));
                } else {
                    asShowMainMessage_loadLayerShiftApplySetting(getAspitMessage(CODE_DELETE_SUCCESSFUL));
                }
            } else {
                asShowMainMessage_loadLayerShiftApplySetting(json.resultMessage);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerShiftApplySetting(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asShowMainMessage_loadLayerShiftApplySetting(vMessage) {
    $("#messageText_loadLayerShiftApplySetting").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerShiftApplySetting").removeClass("display-none");
}

//endregion

/**
 * 休憩打刻支援ラジオボタン変更時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asChangeRestDakokuSupportKubun() {
    //休憩打刻支援「設定１」「設定２」の活性を操作
    var $objSetting1 = $("#restDakokuSupportMinuteSetting1");
    var $objSetting2 = $("#restDakokuSupportMinuteSetting2");
    switch ($("[name=restDakokuSupportKubun]:checked").val()) {
        case "0":
            $objSetting1.prop("disabled", true);
            $objSetting2.prop("disabled", true);
            break;
        case "1":
            $objSetting1.prop("disabled", false);
            $objSetting2.prop("disabled", false);
            break;
    }
}

/**
 * 勤怠データ再計算変更時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asChangeRecalculateTimingKubun() {
    var xValue = $("[name=recalculateTimingKubun]:checked").val();
    var xHour = $("#recalculateTimeHour");
    var xMinute = $("#recalculateTimeMinute");
    if (xValue === "1") {
        //日次
        xHour.prop("disabled", false);
        xMinute.prop("disabled", false);
    } else {
        //リアルタイム
        xHour.prop("disabled", true);
        xMinute.prop("disabled", true);
    }
}

/**
 * 休憩打刻支援ラジオボタン変更時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asChangeRestDakokuSupportKubun_loadLayerRestDakokuSupportSetting() {
    //休憩打刻支援「設定１」「設定２」の活性を操作
    var $objSetting1 = $("#restDakokuSupportSetting1_loadLayerRestDakokuSupportSetting");
    var $objSetting2 = $("#restDakokuSupportSetting2_loadLayerRestDakokuSupportSetting");
    switch ($("[name=restDakokuSupportExists_loadLayerRestDakokuSupportSetting]:checked").val()) {
        case "0":
            $objSetting1.prop("disabled", true);
            $objSetting2.prop("disabled", true);
            break;
        case "1":
            $objSetting1.prop("disabled", false);
            $objSetting2.prop("disabled", false);
            break;
    }
}

/**
 * シフト申請開始セレクトボックス変更時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asChangeShiftApplyFrom() {
    //シフト申請期間セレクトボックスの表示非表示を操作
    var $objToNone = $("#shiftApplyToNone");
    var $objToWeek = $("#shiftApplyToWeek");
    var $objToMonth = $("#shiftApplyToMonth");
    switch ($("#shiftApplyFrom").val()) {
        case "0":
            $objToNone.removeClass("display-none");
            $objToWeek.addClass("display-none");
            $objToMonth.addClass("display-none");
            break;
        case "1":
        case "2":
            $objToNone.addClass("display-none");
            $objToWeek.removeClass("display-none");
            $objToMonth.addClass("display-none");
            break;
        case "3":
            $objToNone.addClass("display-none");
            $objToWeek.addClass("display-none");
            $objToMonth.removeClass("display-none");
            break;
    }
}

/**
 * シフト申請開始セレクトボックス変更時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asChangeShiftApplyFrom_loadLayerShiftApplySetting() {
    //シフト申請期間セレクトボックスの表示非表示を操作
    var $objToNone = $("#shiftApplyToNone_loadLayerShiftApplySetting");
    var $objToWeek = $("#shiftApplyToWeek_loadLayerShiftApplySetting");
    var $objToMonth = $("#shiftApplyToMonth_loadLayerShiftApplySetting");
    switch ($("#shiftApplyFrom_loadLayerShiftApplySetting").val()) {
        case "0":
            $objToNone.removeClass("display-none");
            $objToWeek.addClass("display-none");
            $objToMonth.addClass("display-none");
            break;
        case "1":
        case "2":
            $objToNone.addClass("display-none");
            $objToWeek.removeClass("display-none");
            $objToMonth.addClass("display-none");
            break;
        case "3":
            $objToNone.addClass("display-none");
            $objToWeek.addClass("display-none");
            $objToMonth.removeClass("display-none");
            break;
    }
}

/**
 * 店舗別レイヤ表示処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function openTenpoSettingTargetFunction(vMode, vValue, vType) {

    asHideMainMessage();

    var xMergeData = [];
    xMergeData.push({"name": "mode", "value": vMode});
    xMergeData.push({"name": "value", "value": vValue});
    xMergeData.push({"name": "type", "value": vType});

    switch (vMode) {
        case TENPO_SETTING_DATE_CHANGE_SETTING:
            //レイヤ表示
            as_loadLayerDateChangeTimeSetting(aspit.getFormData(null, xMergeData, null));
            break;
        case TENPO_SETTING_KINTAI_DATA_RETOUCH:
            //レイヤ表示
            as_loadLayerKintaiDataRetouchSetting(aspit.getFormData(null, xMergeData, null));
            break;
        case TENPO_SETTING_TANKA_TIME_RANGE_NAME:
            //レイヤ表示
            as_loadLayerTankaTimeNameSetting(aspit.getFormData(null, xMergeData, null));
            break;
        case TENPO_SETTING_COUNT_NAME:
            //レイヤ表示
            as_loadLayerCountSetting(aspit.getFormData(null, xMergeData, null));
            break;
        case TENPO_SETTING_PERSONAL_COST_DISPLAY:
            //レイヤ表示
            as_loadLayerPersonalCostDisplaySetting(aspit.getFormData(null, xMergeData, null));
            break;
        case TENPO_SETTING_TRAFFIC_COST_LIMIT:
            //レイヤ表示
            as_loadLayerTrafficCostLimit(aspit.getFormData(null, xMergeData, null));
            break;
        case TENPO_SETTING_REST_DAKOKU_SUPPORT:
            //レイヤ表示
            as_loadLayerRestDakokuSupportSetting(aspit.getFormData(null, xMergeData, null));
            break;
        case TENPO_SETTING_SHIFT_TIME:
            //レイヤ表示
            as_loadLayerShiftTimeSetting(aspit.getFormData(null, xMergeData, null));
            break;
        case TENPO_SETTING_SHIFT_APPLY_SETTING:
            //レイヤ表示
            as_loadLayerShiftApplySetting(aspit.getFormData(null, xMergeData, null));
            break;
    }
}


/**
 * 店舗別レイヤ登録削除処理。
 *
 * @param vMode 登録/削除を行う機能「TENPO_SETTING_～」参照
 * @param vUpdateMode 1:登録/更新 2:削除
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function insertTenpoSettingTargetFunction(vMode, vUpdateMode) {

    var xMergeData = [];
    xMergeData.push({"name": "updateMode", "value": vUpdateMode});

    switch (vMode) {
        case TENPO_SETTING_DATE_CHANGE_SETTING:
            //日付変更時刻更新　店舗設定
            asOnclick_updateDataDateChangeTimeSetting(xMergeData, vUpdateMode);
            break;
        case TENPO_SETTING_KINTAI_DATA_RETOUCH:
            //勤怠データ修正更新　店舗設定
            asOnclick_updateKintaiDataRetouchSetting(xMergeData, vUpdateMode);
            break;
        case TENPO_SETTING_TANKA_TIME_RANGE_NAME:
            //単価時間名称更新　店舗設定
            asOnclick_updateTankaTimeNameSetting(xMergeData, vUpdateMode);
            break;
        case TENPO_SETTING_COUNT_NAME:
            //ｶｳﾝﾄ設定更新　店舗設定
            asOnclick_updateCountSetting(xMergeData, vUpdateMode);
            break;
        case TENPO_SETTING_PERSONAL_COST_DISPLAY:
            //人件費表示更新　店舗設定
            asOnclick_updatePersonalCostDisplaySetting(xMergeData, vUpdateMode);
            break;
        case TENPO_SETTING_TRAFFIC_COST_LIMIT:
            //交通費上限更新　店舗設定
            asOnclick_updateTrafficCostLimit(xMergeData, vUpdateMode);
            break;
        case TENPO_SETTING_REST_DAKOKU_SUPPORT:
            //休憩支援更新　店舗設定
            asOnclick_updateRestDakokuSupportSetting(xMergeData, vUpdateMode);
            break;
        case TENPO_SETTING_SHIFT_TIME:
            //シフト時間設定更新　店舗設定
            asOnclick_updateShiftTimeSetting(xMergeData, vUpdateMode);
            break;
        case TENPO_SETTING_SHIFT_APPLY_SETTING:
            //シフト適用設定更新　店舗設定
            asOnclick_updateShiftApplySetting(xMergeData, vUpdateMode);
            break;
    }
}

/**
 * 研修期間区分変更時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function changeTrainTermKubun(vType) {

    var xTargetName = "";
    switch (vType) {
        case 0: //社員
            xTargetName = "Shain";
            break;
        case 1: //パート
            xTargetName = "Part";
            break;
        case 2: //アルバイト
            xTargetName = "Arbeit";
            break;
    }
    var xTrainTermKubun = $("input[name=trainTermKubun" + xTargetName + "]:checked").val();
    var xTrainTermUnitArbeit = $("input[name=trainTermUnit" + xTargetName + "]:checked").val();

    var $preTextTrainTermValue = $("#preTextTrainTermValue" + xTargetName);
    var $textTrainTermValue = $("#textTrainTermValue" + xTargetName);
    var $trainTermUnit = $("#spanTrainTermUnit" + xTargetName);

    var $trainTermValue = $("#trainTermValue" + xTargetName);
    var $trainTermValueMonth = $("#trainTermValue" + xTargetName + "_hidMonth");
    var $trainTermValueDay = $("#trainTermValue" + xTargetName + "_hidDay");
    var $trainTermValueTime = $("#trainTermValue" + xTargetName + "_hidTime");

    switch (xTrainTermKubun) {
        case "0": //在籍期間
            $preTextTrainTermValue.text("入社日より");
            if (xTrainTermUnitArbeit === "0") {
                //月
                $textTrainTermValue.text("ヶ月");
            } else {
                //日
                $textTrainTermValue.text("日");
            }
            $trainTermUnit.removeClass("display-none");
            $trainTermValue.val($trainTermValueMonth.val());
            break;
        case "1": //勤務日数
            $trainTermUnit.addClass("display-none");
            $textTrainTermValue.text("日（実労働日数）");
            $trainTermValue.val($trainTermValueDay.val());
            break;
        case "2": //勤務時間
            $trainTermUnit.addClass("display-none");
            $textTrainTermValue.text("時間（実労働時間）");
            $trainTermValue.val($trainTermValueTime.val());
            break;
    }
}

/**
 * 分析時間変更時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function changeTimeUnitAnalysis() {
    var xValue = $("[name=timeUnitAnalysis]:checked").val();
    var $shiftTimeMinuteFrom = $("#shiftTimeMinuteFrom");
    var $shiftTimeMinuteTo = $("#shiftTimeMinuteTo");
    if (xValue === "0") {
        $shiftTimeMinuteFrom.prop("disabled", true);
        $shiftTimeMinuteTo.prop("disabled", true);
    } else {
        $shiftTimeMinuteFrom.prop("disabled", false);
        $shiftTimeMinuteTo.prop("disabled", false);
    }
}

/**
 * 研修期間変更時処理。(研修期間区分変更時、値が戻るよう保持)
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asChangeTrainTermValue(vType) {

    var xTargetName = "";
    switch (vType) {
        case 0: //社員
            xTargetName = "Shain";
            break;
        case 1: //パート
            xTargetName = "Part";
            break;
        case 2: //アルバイト
            xTargetName = "Arbeit";
            break;
    }

    var xTrainTermKubun = $("input[name=trainTermKubun" + xTargetName + "]:checked").val();
    var $trainTermValue = $("#trainTermValue" + xTargetName);
    var $trainTermValueMonth = $("#trainTermValue" + xTargetName + "_hidMonth");
    var $trainTermValueDay = $("#trainTermValue" + xTargetName + "_hidDay");
    var $trainTermValueTime = $("#trainTermValue" + xTargetName + "_hidTime");

    switch (xTrainTermKubun) {
        case "0": //在籍期間
            $trainTermValueMonth.val($trainTermValue.val());

            break;
        case "1": //勤務日数
            $trainTermValueDay.val($trainTermValue.val());
            break;
        case "2": //勤務時間
            $trainTermValueTime.val($trainTermValue.val());
            break;
    }

}

/**
 * 店舗レイヤ非活性処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function tenpoSearchLayerDisableMethod() {
    var $CodeTo = $("input[name=codeTo]");
    var xTenpoCodeMethod = $("input[name=tenpoCodeMethod]:checked").val();
    if (xTenpoCodeMethod === "1") {
        $CodeTo.prop("disabled", true);
    } else {
        $CodeTo.prop("disabled", false);
    }
}

/**
 * 人件費累計開始日ラベルの内容日付をセット。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asSetPersonalCostTotalStartDayLbl() {
    var xMonthShain;
    var xMonthPA;
    //parseInt→→"01"などの文字を1などのInt型に変換（パラメータ：(文字列,何進数)）
    //社員
    var $shimeDayShain = $("#shimeDayShain");
    if ($shimeDayShain.val() !== "99") {
        if ($("input[name=getsudoFlag]:checked").val() === "0") {
            //締め日が開始月の場合→月 , 日+1
            $("#lblNendoStartDayShain").text(parseInt($("#personalCostTotalStartDayShain").val(), 10) + "月" + ($shimeDayShain.val() - 0 + 1) + "日");
        } else {
            //締め日が終了月の場合→月-1 , 日+1
            xMonthShain = $("#personalCostTotalStartDayShain").val() - 1;
            if (xMonthShain < 1) {
                xMonthShain = 12;
            }
            $("#lblNendoStartDayShain").text(xMonthShain + "月" + ($shimeDayShain.val() - 0 + 1) + "日");
        }
    } else {
        $("#lblNendoStartDayShain").text(parseInt($("#personalCostTotalStartDayShain").val(), 10) + "月" + "1" + "日");
    }
    //PA [name=getsudoFlagPA], #shimeDayPA, #personalCostTotalStartDayPA
    var $shimeDayPA = $("#shimeDayPA");
    if ($shimeDayPA.val() !== "99") {
        if ($("input[name=getsudoFlagPA]:checked").val() === "0") {
            //締め日が開始月の場合→月 , 日+1
            $("#lblNendoStartDayPA").text(parseInt($("#personalCostTotalStartDayPA").val(), 10) + "月" + ($shimeDayPA.val() - 0 + 1) + "日");
        } else {
            //締め日が終了月の場合→月-1 , 日+1
            xMonthPA = $("#personalCostTotalStartDayPA").val() - 1;
            if (xMonthPA < 1) {
                xMonthPA = 12;
            }
            $("#lblNendoStartDayPA").text(xMonthPA + "月" + ($shimeDayPA.val() - 0 + 1) + "日");
        }
    } else {
        $("#lblNendoStartDayPA").text(parseInt($("#personalCostTotalStartDayPA").val(), 10) + "月" + "1" + "日");
    }
}

/**
 * 日付切替時刻変更時。
 * @param mode 1:企業設定 2:店舗設定
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnchangeDayChange(mode) {
    var tenpoSettingName = "";
    if (mode === 2) {
        tenpoSettingName = "_loadLayerDateChangeTimeSetting";
    }

    if ($("#dateChangeTimeHour" + tenpoSettingName).val() === "00" &&
        $("#dateChangeTimeMinute" + tenpoSettingName).val() === "00") {
        $("#divDateChangeKubun" + tenpoSettingName).hide();
    } else {
        $("#divDateChangeKubun" + tenpoSettingName).show();
    }
}

/**
 * 店舗レイヤ検索時。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function preSearchTenpoProcess() {

    // 入力値を検証する
    if (!afValidateSearchTenpo()) {
        return;
    }

    var xLimit = $("[name=pageLimit]").val();
    var xDisplayOrder = $("input[name=displayOrder]:checked").val();
    aspit.saveCookie("pageLimit", xLimit);
    aspit.saveCookie("displayOrder", xDisplayOrder);

    var xMergeData = [
        {"name": "mode", "value": $("#hidTenpoSettingMode").val()}
    ];
    var xSearchData = aspit.getFormData(searchTenpoKintaiMaster_criteriaForm, xMergeData, null);

    as_searchLayerSearch(xSearchData);
}

/**
 * 店舗検索時入力チェック。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateSearchTenpo() {

    //コード：半角変換・コードチェック(最大4桁)・大小比較チェック
    var $codeFrom = $(searchTenpoKintaiMaster_criteriaForm.codeFrom);
    var $codeTo = $(searchTenpoKintaiMaster_criteriaForm.codeTo);
    aspit.modifyZenkakuToHankaku($codeFrom);
    aspit.modifyZenkakuToHankaku($codeTo);
    if (!aspit.validateNumericCode1($codeFrom, "店舗コード(開始)", 4)) {
        return false;
    }
    if (!aspit.validateNumericCode1($codeTo, "店舗コード(終了)", 4)) {
        return false;
    }
    if (!aspit.validateCompareNumeric($codeFrom, $codeTo, "店舗コード")) {
        return false;
    }
    //名称：全角文字数チェック(30)
    var $name = $("#tenpoName");
    if (!aspit.validateMaxLength($name, "店舗名", 30)) {
        return false;
    }
    //OK
    return true;
}

/**
 * 単価切替日変更時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asChangeTankaChangeDate() {
    var xYear = $("#myCarTankaChangeDate_Y").val();
    var xMonth = $("#myCarTankaChangeDate_M").val();
    var xDay = $("#myCarTankaChangeDate_D").val();
    var $newLitter = $("#myCarLitterNewTanka");

    if (xYear !== "" && xMonth !== "" && xDay !== "") {
        $newLitter.prop("disabled", false);
    } else {
        $newLitter.prop("disabled", true);
    }
}

/**
 * 休日出勤変更時処理。
 *
 */
function asChangeCalculateTargetHolidayShift() {
    const $holidayShiftIn40Hour = $("input[name=holidayShiftIn40Hour]");
    if ($("input[name=calculateTargetHolidayShift]:checked").val() === "1") {
        $holidayShiftIn40Hour.prop("disabled", false);
    } else {
        $holidayShiftIn40Hour.prop("disabled", true);
    }
}

/**
 * 年次有給休暇管理変更時処理
 *
 */
function asChangeGainfulControlSettingFlag() {
    const $monthsForEmployeeFilter = $("#monthsForEmployeeFilter");
    if ($("#detailTable_loadTabBaseSetting [name=gainfulControlSettingFlag]:checked").val() === "0") {
        $monthsForEmployeeFilter.prop("disabled", true);
    } else {
        $monthsForEmployeeFilter.prop("disabled", false);
    }
}

//region 遷移処理

/**
 * 遷移前メッセージ表示処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function movePageProcessMessage() {
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
    }
    return true;
}

/**
 * 遷移処理。
 * @param vMode 0:基本設定
 *               1:単価時間設定
 *               2:勤務区分設定
 *               3:勤怠入力制御
 *               4:ﾀｲﾑﾚｺｰﾀﾞｰ入力制御
 *               5:勤怠シフト時間帯
 *               6:店舗別応援設定
 *               7:所定時間所定日数
 *               8:有休ﾊﾟﾀｰﾝ設定
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function movePageProcess(vMode) {
    if (!movePageProcessMessage()) {
        return false;
    }
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmf59" + vMode.toString() + urlString);
    $movePageForm.submit();
}

/**
 * TBF320遷移処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function onclickToIsanPersonalCost() {
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./../kintai/tbf320" + urlString);
    $movePageForm.submit();
}

//endregion


