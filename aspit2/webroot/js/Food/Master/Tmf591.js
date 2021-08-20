/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global searchTenpoKintaiMaster_criteriaForm: false */
/*global layerForm_loadLayerTankaTimeSetting: false */
/*global URL_LOAD_TANKA_TIME: false */
/*global URL_LOAD_LAYER_TANKA_TIME_SETTING: false */
/*global URL_LOAD_LAYER_SEARCH: false */
/*global URL_LOAD_LAYER_SEARCH_MEISAI: false */
/*global URL_INSERT_UPDATE_TANKA_TIME_SETTING: false */
/*global URL_DELETE_TANKA_TIME_SETTING: false */
/*global URL_DELETE_TANKA_TIME_SETTING_BY_SETTING: false */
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
 * 「勤怠基本マスタ 時間帯設定」画面用JavaScriptファイル
 *
 * @version  Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） by 力久
 * @version  Rev 21.7.12  No.222 勤怠データ再計算における人件費処理の改修（s-1096） by 倉元
 * @version  Rev 21.8.12  No.230 シフト管理表示用社員CD使用可能対応（s-1101） by 倉元
 */

//DateObj
//編集フラグ
var isModified_meisaiForm;
var isModified_insertForm;
//セレクトボックス用のDeferredインタフェース
var applyTermSettingDateFrom = [];
var applyTermSettingDateTo = [];

var MAX_APPLY_SETTING_COUNT = 14;

var urlString = "";
if (IS_POPUP) {
    urlString =  "?popup=1";
}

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

//region 共通定義の上書き関数

/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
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
            case "commandInsert":
                //新規登録（コマンドリスト）
                var xMergeDataInsert = [];

                xMergeDataInsert.push({"name": "gyotai", "value": $("#loadTankaTime_gyotaiCode").val()});
                xMergeDataInsert.push({"name": "tenpo", "value": $("#loadTankaTime_tenpoCode").val()});
                xMergeDataInsert.push({"name": "insertMode", "value": 1}); //登録
                as_loadLayerTankaTimeSetting(aspit.getFormData(null, xMergeDataInsert, null));
                break;
            case "commandDelete":
                //削除（コマンドリスト）
                preDeleteProcess();
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "loadTankaTime_first":
                //ページネーション処理（明細部）
                asStartPagination_loadTankaTime(this, "first");
                break;
            case "loadTankaTime_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadTankaTime(this, "prev");
                break;
            case "loadTankaTime_next":
                //ページネーション処理（明細部）
                asStartPagination_loadTankaTime(this, "next");
                break;
            case "loadTankaTime_last":
                //ページネーション処理（明細部）
                asStartPagination_loadTankaTime(this, "last");
                break;
            case "loadTankaTime_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.check").prop("checked", true);
                break;
            case "loadTankaTime_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.check").prop("checked", false);
                break;
            case "searchTenpo_meisai_first":
                asStartMeisaiPaginationTenpoSetting(this, "first");
                break;
            case "searchTenpo_meisai_prev":
                asStartMeisaiPaginationTenpoSetting(this, "prev");
                break;
            case "searchTenpo_meisai_next":
                asStartMeisaiPaginationTenpoSetting(this, "next");
                break;
            case "searchTenpo_meisai_last":
                asStartMeisaiPaginationTenpoSetting(this, "last");
                break;
            case "searchTenpoKintaiMaster_actionSearch":
                //店舗検索
                preSearchTenpoProcess();
                break;
            case "duplicate_loadLayerTankaTimeSetting":
                //複写
                asDuplicateTankaTimeSetting();
                break;
            case "loadLayerTankaTimeSetting_actionAddTerm":
                //期間追加
                asAddApplyTerm();
                break;
            case "update_loadLayerTankaTimeSetting":
                //更新処理
                asUpdateTankaTimeSetting();
                break;
            case "delete_loadLayerTankaTimeSetting":
                //削除処理
                asDeleteTankaTimeSetting();
                break;
            case "toIsanPersonalCostButton":
                //違算人件費へ
                onclickToIsanPersonalCost();
                break;
            case "searchTenpoKintaiMaster_actionClearCriteria":
                //検索レイヤの初期化
                searchTenpoKintaiMaster_criteriaForm.reset();
                tenpoSearchLayerDisableMethod();
                break;
            case "initialize_loadLayerTankaTimeSetting":
                //初期設定
                $("#timeRangeStartTimeHour1").val("05");
                $("#timeRangeStartTimeMinute1").val("00");
                $("#timeRangeStartTimeHour2").val("22");
                $("#timeRangeStartTimeMinute2").val("00");
                $("#timeRangeStartTimeHour3").val("");
                $("#timeRangeStartTimeMinute3").val("");
                $("#timeRangeStartTimeHour4").val("");
                $("#timeRangeStartTimeMinute4").val("");
                $("#midnightSetting1").val("0");
                $("#midnightSetting2").val("1");
                $("#midnightSetting3").val("0");
                $("#midnightSetting4").val("0");
                $("#timeRangeTanka1").val("");
                $("#timeRangeTanka2").val("25");
                $("#timeRangeTanka3").val("");
                $("#timeRangeTanka4").val("");
                $("#timeRangeTankaKubun1").val("1");
                $("#timeRangeTankaKubun2").val("1");
                $("#timeRangeTankaKubun3").val("1");
                $("#timeRangeTankaKubun4").val("1");
                $("#overtimeWorkTankaUp").val("25");
                $("#overtimeWorkTankaUpKubun").val("1");
                asChangeTimeRangeStartTime();
                isModified_insertForm = true;
                break;

        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*---------------------
     * 店舗検索レイヤ
     */

    //ページ遷移
    $(document).on("change", "#searchTenpo_meisai_page", function () {
        //検索レイヤの初期化
        asStartMeisaiPaginationTenpoSetting(this, "page");
    });

    //リンク押下時処理
    $(document).on("click", "span.search-layer", function () {
        //店舗CD取得
        var xType = $(this).parent().parent().find("input.record-type").val();
        var xValue = $(this).parent().parent().find("input.record-value").val();
        aspit.closeLayer(1);
        openTenpoSettingTargetFunction(xValue, xType);
    });

    //店舗CD範囲指定変更時
    $(document).on("change", "[name=tenpoCodeMethod]", function () {
        tenpoSearchLayerDisableMethod();
    });

    //-------------------------------


    /*---------------------
     * 単価時間設定一覧
     */

    //リンク押下時処理
    $(document).on("click", "span.tanka_time", function () {
        //店舗CD取得
        var xApplyKubun = $(this).parent().parent().find("input.record-apply").val();
        var xGyotaiCode = $(this).parent().parent().find("input.record-gyotai").val();
        var xTenpoCode = $(this).parent().parent().find("input.record-tenpo").val();
        var xMergeData = [];
        xMergeData.push({"name": "apply", "value": xApplyKubun});
        xMergeData.push({"name": "gyotai", "value": xGyotaiCode});
        xMergeData.push({"name": "tenpo", "value": xTenpoCode});
        xMergeData.push({"name": "insertMode", "value": 2});

        as_loadLayerTankaTimeSetting(aspit.getFormData(null, xMergeData, null));
    });

    //-------------------------------

    /*---------------------
     * 単価時間設定レイヤ
     */

    //単価開始時間
    $(document).on("change", ".timeRangeStartTime", function () {
        asChangeTimeRangeStartTime();
    });

    //適用対象期間区分
    $(document).on("change", ".applyTargetTermKubun", function () {
        asChangeRadioApplyTargetTermKubun();
    });

    //適用期間 範囲
    $(document).on("change", ".applyTermRangeKubun", function () {
        var xLine = $(this).parent().parent().find("input.line-number").val();
        asChangeRadioApplyTermKubun(xLine);
    });

    //適用期間 単位
    $(document).on("change", ".applyTermUnitKubun", function () {
        var xLine = $(this).parent().parent().find("input.line-number").val();
        asChangeRadioApplyTermKubun(xLine);
    });

    //クリアボタン押下
    $(document).on("click", ".clear", function () {
        var xLine = $(this).parent().parent().find("input.line-number").val();
        var $DateFrom = $("#applyTermSettingDateFrom-"+xLine+"_Y");
        var $DateTo = $("#applyTermSettingDateTo-"+xLine+"_Y");
        $DateFrom.val("");
        $("#applyTermSettingDateFrom-"+xLine+"_M").val("");
        $("#applyTermSettingDateFrom-"+xLine+"_D").val("");
        $DateTo.val("");
        $("#applyTermSettingDateTo-"+xLine+"_M").val("");
        $("#applyTermSettingDateTo-"+xLine+"_D").val("");
        $("input[name=applyTermRangeKubun-"+xLine+"]").val(["1"]);
        $("input[name=applyTermUnitKubun-"+xLine+"]").val(["0"]);

        asChangeRadioApplyTermKubun(xLine);
        $DateFrom.trigger("change");
        $DateTo.trigger("change");
    });
    //-------------------------------


    /*--------------------
     * DateObj取得
     */

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    /*--------------------
     * 検索レイヤ表示用
     */

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadTankaTime_page, #loadTankaTime_limit", function () {
        asStartPagination_loadTankaTime(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadTankaTime_page, #loadTankaTime_limit", function () {
        this.prevValue = this.value;
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input, #meisaiForm select", function () {
        isModified_meisaiForm = true;
    });

    //レイヤフォーム：編集フラグの有効可
    $(document).on("change", "#layerForm_loadLayerTankaTimeSetting input, #layerForm_loadLayerTankaTimeSetting select", function () {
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
        $("#commandTimeRangeSetting").removeClass("display-none");
        $("#commandWorkKubunSetting").removeClass("display-none");
        $("#commandKintaiInputControl").removeClass("display-none");
        $("#commandTimeRecorderInputControl").removeClass("display-none");
        $("#commandKintaiShiftTimeRangeSetting").removeClass("display-none");
        $("#commandOuenSettingByTenpo").removeClass("display-none");
        $("#commandFixedTimeFixedDayCount").removeClass("display-none");
        $("#commandGainfulPattern").removeClass("display-none");

        asOnClick_loadLayerSearch();
    }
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "勤怠基本マスタ 時間帯設定"))) {
            return false;
        }
    }
    return true;
}

/**
 * レイヤを非表示にする前に呼び出される処理。
 * ※※カレンダーはレイヤレベルを３に指定しており、trueしか返さない※※
 * ※※レイヤが増える時は注意※※
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @param vLayerLevel レイヤ階層値。１～３。
 * @returns {boolean} レイヤを非表示にする場合true、false時は中断
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    if(vLayerLevel < 3){
        if (isModified_insertForm) {
            if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                return false;
            }
        }
        //編集ﾌﾗｸﾞ初期化
        isModified_insertForm = false;
    }
    return true;
}

//endregion

//----- 以下、画面固有関数


//region loadTankaTime用の関数

/**
 * loadTankaTime用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asStartPagination_loadTankaTime(vObj, vPaginatorName) {
    var xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisai_loadTankaTime()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
        }
        return;
    }
    //検索実行
    as_loadTankaTime(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateMeisai_loadTankaTime() {
    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadTankaTime(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadTankaTime"
        , url: URL_LOAD_TANKA_TIME
        , data: vData
        , success: as_loadTankaTime_success
        , error: as_loadTankaTime_error
        , complete: as_loadTankaTime_complete
    });
}

/**
 * as_loadTankaTimeの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version Rev 21.8.12  No.230 シフト管理表示用社員CD使用可能対応（s-1101） by 倉元
 */
function as_loadTankaTime_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadTankaTime").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            var settingFlag = $("#loadTankaTime_settingFlag"); //設定存在ﾌﾗｸﾞ(基本設定がない場合、新規登録は非表示)
            var settingCount = $("#loadTankaTime_settingCount"); //設定数(「MAX_APPLY_SETTING_COUNT」までなど)
            if (settingFlag.val() === "1" || settingCount.val() >= MAX_APPLY_SETTING_COUNT) {
                if($("#loadTankaTime_shiftUserKubun").val() === "0"){ //TODO:シフト画面実装まで
                    $("#commandInsert").removeClass("display-none");
                }
            }else{
                $("#spnInsertMessage_loadTankaTime").removeClass("display-none");
            }
            if (settingFlag.val() === "1" &&
                ($("#loadTankaTime_tenpoCode").val() !== "0" || $("#loadTankaTime_gyotaiCode").val() !== "0")) {
                $("#commandDelete").removeClass("display-none");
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
 * as_loadTankaTimeのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadTankaTime_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadTankaTimeの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadTankaTime_complete(responseText, textStatus, jqXHR) {
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region loadLayerTankaTimeSetting用の関数

/**
 * 複写処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asDuplicateTankaTimeSetting() {
    //複写（コマンドリスト）

    //レイヤ上部へスクロール移動
    jQuery(window).scrollTop($("#loadLayerTankaTimeSetting_layer_top").val());

    var xMergeDataDuplicate = [];
    xMergeDataDuplicate.push({"name": "gyotai", "value": $("#loadLayerTankaTimeSetting_gyotaiCode").val()});
    xMergeDataDuplicate.push({"name": "tenpo", "value": $("#loadLayerTankaTimeSetting_tenpoCode").val()});
    xMergeDataDuplicate.push({"name": "lineCount", "value": $("#lineCount").val()});
    xMergeDataDuplicate.push({"name": "insertMode", "value": 3}); //複写
    as_loadLayerTankaTimeSetting(aspit.getFormData(layerForm_loadLayerTankaTimeSetting, xMergeDataDuplicate, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadLayerTankaTimeSetting(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    //$("#resultContainer").empty().hide();
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerTankaTimeSetting"
        , url: URL_LOAD_LAYER_TANKA_TIME_SETTING
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            var xInsertMode = $("#loadLayerTankaTimeSetting_insertMode").val();
            if ($("#loadLayerTankaTimeSetting_applyKubun").val() === "0") {
                //基本設定
                $(".baseSettingNotDisplay").addClass("display-none");
                $(".baseSettingDisplay").removeClass("display-none");
                $("#delete_loadLayerTankaTimeSetting").addClass("display-none");

                var settingFlag = $("#loadTankaTime_settingFlag"); //設定存在ﾌﾗｸﾞ(基本設定がない場合、複写は非表示)
                var settingCount = $("#loadTankaTime_settingCount"); //設定数(「MAX_APPLY_SETTING_COUNT」までなど)
                if (settingFlag.val() !== "1" || settingCount.val() >= MAX_APPLY_SETTING_COUNT) {
                    $("#duplicate_loadLayerTankaTimeSetting").addClass("display-none");
                }

                if($("#loadTankaTime_shiftUserKubun").val() === "1") { //TODO:シフト画面実装まで
                    $("#duplicate_loadLayerTankaTimeSetting").hide();
                }

            } else {
                //基本設定以外

                //行ごとの処理
                applyTermSettingDateFrom = [];
                applyTermSettingDateTo = [];
                var lineCount = parseInt($("#lineCount").val(),10) + 1;
                var xIdx;
                for (xIdx = 1; xIdx < lineCount; xIdx++) {
                    asChangeRadioApplyTermKubun(xIdx);
                    asAddApplyTermDateLine(xIdx);

                    //対象期間（抽出条件コンテンツ・カレンダー）
                    dateFromFunction(xIdx);
                    //対象期間（抽出条件コンテンツ・カレンダー）
                    dateToFunction(xIdx);
                }
                if($("#loadTankaTime_shiftUserKubun").val() === "1"){ //TODO:シフト画面実装まで
                    $(".shiftNoUseColumn").prop("disabled", true);
                    $("#loadLayerTankaTimeSetting_actionAddTerm").hide();
                    $("#duplicate_loadLayerTankaTimeSetting").hide();
                }else{
                    asUseApplyTargetDisabled();
                }

            }

            if (xInsertMode === "1") {
                //新規登録時
                $("#duplicate_loadLayerTankaTimeSetting").addClass("display-none");
                $("#delete_loadLayerTankaTimeSetting").addClass("display-none");
                $("#update_loadLayerTankaTimeSetting").text("登録");
            } else {
                $("#update_loadLayerTankaTimeSetting").text("更新");
            }
            //単価開始時間変更時処理
            asChangeTimeRangeStartTime();

            //適用期間区分変更時処理
            asChangeRadioApplyTargetTermKubun();

            var xLayerTop = ($(window).height() - $("#layerLevel1Container").outerHeight()) / 2;
            $("#loadLayerTankaTimeSetting_layer_top").val(xLayerTop);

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
 * 削除前処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function preDeleteProcess() {
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }

    var xMergeDataDelete = [];

    xMergeDataDelete.push({"name": "gyotai", "value": $("#loadTankaTime_gyotaiCode").val()});
    xMergeDataDelete.push({"name": "tenpo", "value": $("#loadTankaTime_tenpoCode").val()});
    as_deleteTankaTimeSetting(aspit.getFormData(null, xMergeDataDelete, null));
}

/**
 * 削除処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_deleteTankaTimeSetting(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //コマンドボタン非表示
    $("#commandUpdate").addClass("display-none");
    $("#commandDelete").addClass("display-none");
    $("#commandInsert").addClass("display-none");
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteTankaTimeSetting"
        , url: URL_DELETE_TANKA_TIME_SETTING
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultMessage === "") {
                //レイヤを初期化して表示
                asShowMainMessage(getAspitMessage(CODE_SUCCESSFUL));
            } else {
                asShowMainMessage(json.resultMessage);
            }
            //違算人件費へのリンク表示
            if (json.count > 0) {
                $("#isanPersonalCost").removeClass("display-none");
            }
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
 * Fromカレンダー処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function dateFromFunction(vLine) {
    $("#img_applyTermSettingDateFrom-" + vLine + "_calender").on("click", applyTermSettingDateFrom[vLine].openCalendar);

}

/**
 * Toカレンダー処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function dateToFunction(vLine) {
    $("#img_applyTermSettingDateTo-" + vLine + "_calender").on("click", applyTermSettingDateTo[vLine].openCalendar);
}

/**
 * 更新実行処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asUpdateTankaTimeSetting() {

    // 入力値を検証する
    if (!afValidateUpdateTankaTimeSetting()) {
        return;
    }

    //レイヤ上部へスクロール移動
    jQuery(window).scrollTop($("#loadLayerTankaTimeSetting_layer_top").val());

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    //編集ﾌﾗｸﾞ false
    isModified_insertForm = false;

    var xMergeData = [];
    xMergeData.push({"name": "apply", "value": $("#loadLayerTankaTimeSetting_applyKubun").val()});
    xMergeData.push({"name": "gyotai", "value": $("#loadLayerTankaTimeSetting_gyotaiCode").val()});
    xMergeData.push({"name": "tenpo", "value": $("#loadLayerTankaTimeSetting_tenpoCode").val()});
    xMergeData.push({"name": "lineCount", "value": $("#lineCount").val()});

    if($("#loadTankaTime_shiftUserKubun").val() === "1"){ //TODO:シフト画面実装まで
        aspit.openLoadingWait();
        $(".shiftNoUseColumn").prop("disabled", false);
    }

    as_updateLayerTankaTimeSetting(aspit.getFormData(layerForm_loadLayerTankaTimeSetting, xMergeData, null));
}


/**
 * 更新時入力チェック。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateUpdateTankaTimeSetting() {
    var xTankaKubunMoneyUpFlag = false; //深夜区分がTrue かつ 金額UPの場合、または残業UPが金額UPの場合、True(アラート表示)

    var xBaseSettingFlag = ($("#loadLayerTankaTimeSetting_applyKubun").val() === "0");

    if (!xBaseSettingFlag) {
        //名称（必須チェック・禁則チェック・全角文字数チェック(10)）
        var $tankaName = $("#applyKubunName");

        if (!aspit.validateMaxLength($tankaName, "名称", 20)) {
            return false;
        }
        if ($tankaName.val() === "") {
            alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "名称"));
            aspit.setFocus($tankaName);
            return false;
        }

        //略称（禁則チェック・全角文字数チェック(5)）
        var $tankaShortName = $("#applyKubunShortName");

        if (!aspit.validateMaxLength($tankaShortName, "略称", 10)) {
            return false;
        }
        if ($tankaShortName.val() === "") {
            alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "略称"));
            aspit.setFocus($tankaShortName);
            return false;
        }
    }

    //優先順位 数値チェック 2桁
    var $xPriorityRanking = $("#priorityRanking");
    if (!aspit.validateNumericCode1($xPriorityRanking, "優先順位", 2)) {
        return false;
    }

    if ($xPriorityRanking.val() === "") {
        alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "優先順位"));
        aspit.setFocus($xPriorityRanking);
        return false;
    }

    if (!xBaseSettingFlag) {
        //基本単価設定
        var $weekDayTankaUp = $("#weekDayTankaUp");
        var validateDigit;
        if($("#weekDayTankaUpKubun").val() === "0") {
            //円UP
            validateDigit = 6;
        }else{
            //率UP
            validateDigit = 3;
        }

        if ($weekDayTankaUp.val() !== "") {
            if (!aspit.validateNumericCode1($weekDayTankaUp, "基本単価設定", validateDigit)) {
                return false;
            }
        }
    }

    //単価時間設定チェック
    var $tankaTimeHour1 = $("#timeRangeStartTimeHour1");
    var $tankaTimeMinute1 = $("#timeRangeStartTimeMinute1");
    //単価時間帯1は必須
    if ($tankaTimeHour1.val() === "" || $tankaTimeMinute1.val() === "") {
        alert("単価時間帯1を入力してください");
        if ($tankaTimeHour1.val() === "") {
            aspit.setFocus($tankaTimeHour1);
        } else {
            aspit.setFocus($tankaTimeMinute1);
        }
        return false;
    }

    var xInputFlag = true; //入力が全てない時間帯があった場合、false
    var xFirstTime = "";
    var xLastTime = "";
    for (var xIdx = 1; xIdx <= 4; xIdx++) {

        var $tankaTimeHour = $("#timeRangeStartTimeHour" + xIdx);
        var $tankaTimeMinute = $("#timeRangeStartTimeMinute" + xIdx);
        var xTankaTime = $tankaTimeHour.val() + ":" + $tankaTimeMinute.val();
        var xMidnight = $("#midnightSetting" + xIdx).val();
        var $Tanka = $("#timeRangeTanka" + xIdx);
        var xTankaKubun = $("#timeRangeTankaKubun" + xIdx).val();

        if (xTankaTime === ":" &&
            xMidnight === "0" &&
            $Tanka.val() === "") {
            //入力が全てないのでチェックなし

            xInputFlag = false; //これ以降の時間帯に入力があった場合、不正データ
        } else {

            //必須チェック
            if (xTankaTime.length !== 5 &&
                (xMidnight !== "0" ||
                    $Tanka.val() !== "")) {
                alert("単価時間帯" + xIdx + "を入力してください");
                if ($tankaTimeHour.val() === "") {
                    aspit.setFocus($tankaTimeHour);
                } else {
                    aspit.setFocus($tankaTimeMinute);
                }
                return false;

            }

            //入力順序チェック
            if (!xInputFlag) {
                if (xTankaTime !== ":") {
                    alert("単価時間帯は1から順に入力してください");
                    aspit.setFocus($tankaTimeHour);
                    return false;
                }
            }

            //ペアチェック
            if (xTankaTime.length !== 5) {
                alert("単価時間帯" + xIdx + "の設定が誤っています");
                if ($tankaTimeHour.val() === "") {
                    aspit.setFocus($tankaTimeHour);
                } else {
                    aspit.setFocus($tankaTimeMinute);
                }
                return false;
            }
            var xBaseDateToday = "2000/01/01 ";//計算用日付 本日
            var xBaseDateTomorrow = "2000/01/02 ";//計算用日付 翌日
            if (xIdx === 1) {
                //一週目
                xFirstTime = xBaseDateToday + xTankaTime;
            } else if (xIdx === 2) {
                //二週目
                if (xFirstTime === xBaseDateToday + xTankaTime) {
                    alert("単価時間帯の設定が誤っています");
                    return false;
                }
                if (xFirstTime < xBaseDateToday + xTankaTime) {
                    xLastTime = xBaseDateToday + xTankaTime;
                } else {
                    xLastTime = xBaseDateTomorrow + xTankaTime;
                }
            } else {
                //三週目以降 時間重複チェック
                if (xFirstTime.substr(11, 5) === xTankaTime) {
                    //同値チェック
                    alert("単価時間帯の設定が誤っています");
                    return false;
                } else if (xFirstTime.substr(11, 5) > xTankaTime && xLastTime >= xBaseDateTomorrow + xTankaTime) {
                    //単価時間が今日の場合
                    alert("単価時間帯の設定が誤っています");
                    return false;
                } else if (xFirstTime.substr(11, 5) < xTankaTime && xLastTime >= xBaseDateToday + xTankaTime) {
                    //単価時間が翌日の場合
                    alert("単価時間帯の設定が誤っています");
                    return false;
                } else {
                    if (xLastTime < xLastTime.substr(0, 11) + xTankaTime) {
                        //最後の時間と同じ日
                        xLastTime = xLastTime.substr(0, 11) + xTankaTime;
                    } else {
                        //次の日
                        xLastTime = xBaseDateTomorrow + xTankaTime;
                    }
                }
            }

            var validateTankaDigit;
            if(xTankaKubun === "0") {
                //円UP
                validateTankaDigit = 6;
            }else{
                //率UP
                validateTankaDigit = 3;
            }

            //数値チェック
            if ($Tanka.val() !== "") {
                if (!aspit.validateNumericCode1($Tanka, "単価" + xIdx + "UP設定", validateTankaDigit)) {
                    return false;
                }
                //深夜区分が1 かつ 単価区分が金額UPの場合
                if (xMidnight === "1" && xTankaKubun === "0") {
                    xTankaKubunMoneyUpFlag = true;
                }
            }


        }

    }

    //残業単価設定
    var $overTimeWorkTanka = $("#overtimeWorkTankaUp");
    var xOvertimeWorkTankaUpKubun = $("#overtimeWorkTankaUpKubun").val();

    var validateOvertimeWorkDigit;
    if(xOvertimeWorkTankaUpKubun === "0") {
        //円UP
        validateOvertimeWorkDigit = 6;
    }else{
        //率UP
        validateOvertimeWorkDigit = 3;
    }
    if ($overTimeWorkTanka.val() !== "") {
        if (!aspit.validateNumericCode1($overTimeWorkTanka, "残業単価設定", validateOvertimeWorkDigit)) {
            return false;
        }

        //残業単価設定区分
        if (xOvertimeWorkTankaUpKubun === "0") {
            xTankaKubunMoneyUpFlag = true;
        }
    }

    if (!xBaseSettingFlag) {
        var xApplyTargetKubun = $("[name=applyTargetTermKubun]:checked").val(); //適用対象期間区分

        if (xApplyTargetKubun === "0") {
            //適用対象
            if (!($("#applyTargetMonday").prop("checked") ||
                    $("#applyTargetTuesday").prop("checked") ||
                    $("#applyTargetWednesday").prop("checked") ||
                    $("#applyTargetThursday").prop("checked") ||
                    $("#applyTargetFriday").prop("checked") ||
                    $("#applyTargetSaturday").prop("checked") ||
                    $("#applyTargetSunday").prop("checked") ||
                    $("#applyTargetHolidayYesterday").prop("checked") ||
                    $("#applyTargetHoliday").prop("checked"))) {
                //一つもチェックされていない

                alert("適用対象を入力してください");
                return false;
            }
        } else {
            //適用期間
            var xInputCount = 0;
            var xFromDate;
            var xToDate;
            for (xIdx = 1; xIdx <= $("#lineCount").val(); xIdx++) {
                if (xInputCount > 99) {
                    alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "対象期間", "99"));
                    return false;
                }

                var xApplyTermRangeKubun = $("[name=applyTermRangeKubun-" + xIdx + "]:checked").val(); //範囲選択
                var xApplyTermUnitKubun = $("[name=applyTermUnitKubun-" + xIdx + "]:checked").val(); //単位選択
                if (xApplyTermUnitKubun === "0") {
                    //年月日
                    var $fromDate = $("#applyTermSettingDateFrom-" + xIdx + "_Y");
                    xFromDate = $fromDate.val();
                    xFromDate = xFromDate + $("#applyTermSettingDateFrom-" + xIdx + "_M").val();
                    xFromDate = xFromDate + $("#applyTermSettingDateFrom-" + xIdx + "_D").val();
                    xToDate = $("#applyTermSettingDateTo-" + xIdx + "_Y").val();
                    xToDate = xToDate + $("#applyTermSettingDateTo-" + xIdx + "_M").val();
                    xToDate = xToDate + $("#applyTermSettingDateTo-" + xIdx + "_D").val();

                    if (xFromDate !== "" || xToDate !== "") {
                        //日付妥当性チェック
                        if (!aspit.validateDateByPrefix("applyTermSettingDateFrom-" + xIdx, "設定日付", true, false)) {
                            return false;
                        }

                        if (xApplyTermRangeKubun === "1") {
                            //範囲指定

                            //日付妥当性チェック
                            if (!aspit.validateDateByPrefix("applyTermSettingDateTo-" + xIdx, "設定日付", true, false)) {
                                return false;
                            }

                            //大小チェック
                            if(xFromDate >= xToDate){
                                alert(getAspitMessage(CODE_VALIDATE_NOT_A_DATE, "設定日付"));
                                aspit.setFocus($fromDate);
                                return false;
                            }

                        }
                        xInputCount = xInputCount + 1;
                    }
                } else {
                    //月日
                    var $year = $("#forCheckYear");
                    var $fromMonth = $("#applyTermSettingMonthFrom-" + xIdx);
                    var $fromDay = $("#applyTermSettingDayFrom-" + xIdx);
                    var $toMonth = $("#applyTermSettingMonthTo-" + xIdx);
                    var $toDay = $("#applyTermSettingDayTo-" + xIdx);
                    xFromDate = $fromMonth.val() + $fromDay.val();
                    xToDate = $toMonth.val() + $toDay.val();

                    if (xFromDate !== "" || xToDate !== "") {

                        //日付妥当チェック
                        if (!aspit.validateDate($year, $fromMonth, $fromDay, "設定日付", true, false)) {
                            aspit.setFocus($fromMonth);
                            return false;
                        }

                        if (xApplyTermRangeKubun === "1") {
                            //範囲指定

                            //日付妥当性チェック
                            if (!aspit.validateDate($year, $toMonth, $toDay, "設定日付", true, false)) {
                                aspit.setFocus($toMonth);
                                return false;
                            }

                        }
                        xInputCount = xInputCount + 1;
                    }
                }
            }
            if (xInputCount === 0) {
                alert("適用期間を入力してください");
                return false;
            }
        }
    }

    //残業設定、UP設定にて「円UP」が選択されている場合（1個でも）
    if (xTankaKubunMoneyUpFlag) {
        alert("深夜設定、もしくは、残業設定で円UPが設定されています。UP後の単価が基本になる単価の25％未満になる従業員が発生しないよう、ご注意ください。");
    }

    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_updateLayerTankaTimeSetting(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    //明細Div・コマンドボタン・メッセージを非表示
    $("#commandUpdate").addClass("display-none");
    asHideMainMessage();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateLayerTankaTimeSetting"
        , url: URL_INSERT_UPDATE_TANKA_TIME_SETTING
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage === "") {
                $("#contentArea_loadLayerTankaTimeSetting").hide();

                //店舗CD取得
                var xTempTenpo = $("#loadTankaTime_tenpoCode").val();
                var xTempGyotai = $("#loadTankaTime_gyotaiCode").val();
                var xType;
                var xValue;
                if (xTempTenpo === "0") {
                    xType = "1";
                    xValue = xTempGyotai;
                } else {
                    xType = "3";
                    xValue = xTempTenpo;
                }
                //aspit.closeLayer(1);
                openTenpoSettingTargetFunction(xValue, xType);

                asShowMainMessage_loadLayerTankaTimeSetting(getAspitMessage(CODE_UPDATE_SUCCESSFUL));
            } else {
                asShowMainMessage_loadLayerTankaTimeSetting(json.resultMessage);
            }
            //違算人件費へのリンク表示
            if (json.count > 0) {
                $("#isanPersonalCostByTenpo").removeClass("display-none");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerTankaTimeSetting(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 設定別削除実行処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asDeleteTankaTimeSetting() {

    //レイヤ上部へスクロール移動
    jQuery(window).scrollTop($("#loadLayerTankaTimeSetting_layer_top").val());

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }

    //編集ﾌﾗｸﾞ false
    isModified_insertForm = false;

    var xMergeData = [];
    xMergeData.push({"name": "apply", "value": $("#loadLayerTankaTimeSetting_applyKubun").val()});
    xMergeData.push({"name": "gyotai", "value": $("#loadLayerTankaTimeSetting_gyotaiCode").val()});
    xMergeData.push({"name": "tenpo", "value": $("#loadLayerTankaTimeSetting_tenpoCode").val()});
    xMergeData.push({"name": "lineCount", "value": $("#lineCount").val()});

    as_deleteLayerTankaTimeSetting(aspit.getFormData(layerForm_loadLayerTankaTimeSetting, xMergeData, null));
}

/**
 * 設定別削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_deleteLayerTankaTimeSetting(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    //明細Div・コマンドボタン・メッセージを非表示
    $("#commandUpdate").addClass("display-none");
    $("#contentArea_loadLayerTankaTimeSetting").hide();
    asHideMainMessage();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteLayerTankaTimeSetting"
        , url: URL_DELETE_TANKA_TIME_SETTING_BY_SETTING
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage === "") {

                //店舗CD取得
                var xTempTenpo = $("#loadTankaTime_tenpoCode").val();
                var xTempGyotai = $("#loadTankaTime_gyotaiCode").val();
                var xType;
                var xValue;
                if (xTempTenpo === "0") {
                    xType = "1";
                    xValue = xTempGyotai;
                } else {
                    xType = "3";
                    xValue = xTempTenpo;
                }
                //aspit.closeLayer(1);
                openTenpoSettingTargetFunction(xValue, xType);

                asShowMainMessage_loadLayerTankaTimeSetting(getAspitMessage(CODE_DELETE_SUCCESSFUL));
            } else {
                asShowMainMessage_loadLayerTankaTimeSetting(json.resultMessage);
            }
            //違算人件費へのリンク表示
            if (json.count > 0) {
                $("#isanPersonalCostByTenpo").removeClass("display-none");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerTankaTimeSetting(getAspitMessage(CODE_DB_ERROR));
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
function asShowMainMessage_loadLayerTankaTimeSetting(vMessage) {
    $("#messageText_loadLayerTankaTimeSetting").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerTankaTimeSetting").removeClass("display-none");
}

//region loadLayerSearch用の関数

/**
 * loadLayerSearchボタン押下時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnClick_loadLayerSearch() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    var xLimit = aspit.loadCookie("pageLimit", 10);
    var xDisplayOrder = aspit.loadCookie("displayOrder", 1);
    var xMergeData = [];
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
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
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
            //明細表示＆縦位置調整
            var $xLayerContainer = $("#layerLevel1Container");
            aspit.adjustLayerVerticalPosition($xLayerContainer, vData["layerTop"]);
            $("#searchTenpoKintaiMaster_meisaiContainer").show();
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

/**
 * 企業業態店舗選択後の設定画面表示。
 *
 * @param vValue          業態CD or 店舗CD(vTypeで判定)
 * @param vType           1: 業態 2: 地区(来ない予定) 3: 店舗 4: 企業
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function openTenpoSettingTargetFunction(vValue, vType) {

    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    var xMergeData = [];
    xMergeData.push({"name": "value", "value": vValue});
    xMergeData.push({"name": "type", "value": vType});

    as_loadTankaTime(aspit.getFormData(null, xMergeData, null));
}

//endregion

/**
 * 単価時間帯開始時間変更時処理
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asChangeTimeRangeStartTime() {

    var xTankaTimeRange1 = $("#timeRangeStartTimeHour1").val() + ":" + $("#timeRangeStartTimeMinute1").val();
    var xTankaTimeRange2 = $("#timeRangeStartTimeHour2").val() + ":" + $("#timeRangeStartTimeMinute2").val();
    var xTankaTimeRange3 = $("#timeRangeStartTimeHour3").val() + ":" + $("#timeRangeStartTimeMinute3").val();
    var xTankaTimeRange4 = $("#timeRangeStartTimeHour4").val() + ":" + $("#timeRangeStartTimeMinute4").val();
    var $spanTimeRangeEndTime1 = $("#timeRangeEndTime1");
    var $spanTimeRangeEndTime2 = $("#timeRangeEndTime2");
    var $spanTimeRangeEndTime3 = $("#timeRangeEndTime3");
    var $spanTimeRangeEndTime4 = $("#timeRangeEndTime4");

    var xLength1 = xTankaTimeRange1.length;
    var xLength2 = xTankaTimeRange2.length;
    var xLength3 = xTankaTimeRange3.length;
    var xLength4 = xTankaTimeRange4.length;
    $spanTimeRangeEndTime1.text(xLength1 !== 5 ? "" : xLength2 === 5 ? xTankaTimeRange2 : xLength3 === 5 ? xTankaTimeRange3 : xLength4 === 5 ? xTankaTimeRange3 : "");
    $spanTimeRangeEndTime2.text(xLength2 !== 5 ? "" : xLength3 === 5 ? xTankaTimeRange3 : xLength4 === 5 ? xTankaTimeRange4 : xLength1 === 5 ? xTankaTimeRange1 : "");
    $spanTimeRangeEndTime3.text(xLength3 !== 5 ? "" : xLength4 === 5 ? xTankaTimeRange4 : xLength1 === 5 ? xTankaTimeRange1 : xLength2 === 5 ? xTankaTimeRange2 : "");
    $spanTimeRangeEndTime4.text(xLength4 !== 5 ? "" : xLength1 === 5 ? xTankaTimeRange1 : xLength2 === 5 ? xTankaTimeRange2 : xLength3 === 5 ? xTankaTimeRange3 : "");

}

/**
 * コピーしたテンプレートの名称など更新
 *
 * @param $tr            テンプレートtr
 * @param vIdx           行数
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asColumnInfoUpdate($tr, vIdx) {

    $tr.find(".applyTermDateLine").prop({
        "name": "applyTermDateLine-" + vIdx,
        "id": "applyTermDateLine-" + vIdx
    });
    $tr.find(".applyTermMonthDayLine").prop({
        "name": "applyTermMonthDayLine-" + vIdx,
        "id": "applyTermMonthDayLine-" + vIdx
    });

    $tr.find(".applyTermSettingMonthFrom").prop({
        "name": "applyTermSettingMonthFrom-" + vIdx,
        "id": "applyTermSettingMonthFrom-" + vIdx
    });
    $tr.find(".applyTermSettingDayFrom").prop({
        "name": "applyTermSettingDayFrom-" + vIdx,
        "id": "applyTermSettingDayFrom-" + vIdx
    });
    $tr.find(".applyTermSettingMonthTo").prop({
        "name": "applyTermSettingMonthTo-" + vIdx,
        "id": "applyTermSettingMonthTo-" + vIdx
    });
    $tr.find(".applyTermSettingDayTo").prop({
        "name": "applyTermSettingDayTo-" + vIdx,
        "id": "applyTermSettingDayTo-" + vIdx
    });

    $tr.find("#applyTermSettingDateFrom_Y").prop({
        "name": "applyTermSettingDateFrom-" + vIdx + "_Y",
        "id": "applyTermSettingDateFrom-" + vIdx + "_Y"
    });

    $tr.find("#applyTermSettingDateFrom_M").prop({
        "name": "applyTermSettingDateFrom-" + vIdx + "_M",
        "id": "applyTermSettingDateFrom-" + vIdx + "_M"
    });

    $tr.find("#applyTermSettingDateFrom_D").prop({
        "name": "applyTermSettingDateFrom-" + vIdx + "_D",
        "id": "applyTermSettingDateFrom-" + vIdx + "_D"
    });
    $tr.find("#applyTermSettingDateFrom_W").prop({
        "name": "applyTermSettingDateFrom-" + vIdx + "_W",
        "id": "applyTermSettingDateFrom-" + vIdx + "_W"
    });

    $tr.find("#applyTermSettingDateTo_Y").prop({
        "name": "applyTermSettingDateTo-" + vIdx + "_Y",
        "id": "applyTermSettingDateTo-" + vIdx + "_Y"
    });
    $tr.find("#applyTermSettingDateTo_M").prop({
        "name": "applyTermSettingDateTo-" + vIdx + "_M",
        "id": "applyTermSettingDateTo-" + vIdx + "_M"
    });
    $tr.find("#applyTermSettingDateTo_D").prop({
        "name": "applyTermSettingDateTo-" + vIdx + "_D",
        "id": "applyTermSettingDateTo-" + vIdx + "_D"
    });
    $tr.find("#applyTermSettingDateTo_W").prop({
        "name": "applyTermSettingDateTo-" + vIdx + "_W",
        "id": "applyTermSettingDateTo-" + vIdx + "_W"
    });

    $tr.find("#img_applyTermSettingDateFrom_calender").prop({
        "name": "img_applyTermSettingDateFrom-" + vIdx + "_calender",
        "id": "img_applyTermSettingDateFrom-" + vIdx + "_calender"
    });
    $tr.find("#img_applyTermSettingDateTo_calender").prop({
        "name": "img_applyTermSettingDateTo-" + vIdx + "_calender",
        "id": "img_applyTermSettingDateTo-" + vIdx + "_calender"
    });
    $tr.find("#lineClearButton").prop({
        "name": "lineClearButton-" + vIdx,
        "id": "lineClearButton-" + vIdx
    });


    $tr.find(".applyTermRangeKubun").each(function () {
        $(this).attr("name", "applyTermRangeKubun-" + vIdx);
        $(this).attr("id", "applyTermRangeKubun-" + vIdx + "-" + $(this).val());
        $(this).parent().attr("for", "applyTermRangeKubun-" + vIdx + "-" + $(this).val());
    });
    $tr.find(".applyTermUnitKubun").each(function () {
        $(this).attr("name", "applyTermUnitKubun-" + vIdx);
        $(this).attr("id", "applyTermUnitKubun-" + vIdx + "-" + $(this).val());
        $(this).parent().attr("for", "applyTermUnitKubun-" + vIdx + "-" + $(this).val());
    });

    $tr.prop({"id": "applyTermLine-" + vIdx});
    $tr.find(".line-number").val(vIdx);
}

/**
 * 期間追加ﾎﾞﾀﾝ押下時処理
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asAddApplyTerm() {

    //レイヤの明細の行数を取得する
    var $insertTable = $("#detail-table-applyTerm");
    var xIdx = $insertTable.find("tbody").find("tr").length;

    //テンプレートをコピーする
    var $tr = $("#templateApplyTerm").clone();
    $tr.removeClass("display-none");
    asColumnInfoUpdate($tr, xIdx);

    $insertTable.append($tr);
    asAddApplyTermDateLine(xIdx);
    asChangeRadioApplyTermKubun(xIdx);

    $("#lineCount").val(xIdx);

    //対象期間（抽出条件コンテンツ・カレンダー）
    dateFromFunction(xIdx);
    //対象期間（抽出条件コンテンツ・カレンダー）
    dateToFunction(xIdx);
}

/**
 * 適用期間ラジオボタン変更時処理
 *
 * @param vLine            行数
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asChangeRadioApplyTermKubun(vLine) {

    var xValueRangeKubun = $("input[name=applyTermRangeKubun-" + vLine + "]:checked").val();
    var xValueUnitKubun = $("input[name=applyTermUnitKubun-" + vLine + "]:checked").val();

    var xApplyTermDateLine = $("#applyTermDateLine-" + vLine);
    var xApplyTermMonthDayLine = $("#applyTermMonthDayLine-" + vLine);

    var xApplyTermSettingDateToYear = $("#applyTermSettingDateTo-" + vLine + "_Y");
    var xApplyTermSettingDateToMonth = $("#applyTermSettingDateTo-" + vLine + "_M");
    var xApplyTermSettingDateToDay = $("#applyTermSettingDateTo-" + vLine + "_D");

    var xApplyTermSettingMonthDayToMonth = $("#applyTermSettingMonthTo-" + vLine);
    var xApplyTermSettingMonthDayToDay = $("#applyTermSettingDayTo-" + vLine);

    if (xValueUnitKubun === "0") {
        //年月日
        xApplyTermDateLine.removeClass("display-none");
        xApplyTermMonthDayLine.addClass("display-none");
    } else {
        //月日
        xApplyTermDateLine.addClass("display-none");
        xApplyTermMonthDayLine.removeClass("display-none");
    }

    if (xValueRangeKubun === "0" && xValueUnitKubun === "0") {
        //日指定　年月日

        xApplyTermSettingDateToYear.prop("disabled", true);
        xApplyTermSettingDateToMonth.prop("disabled", true);
        xApplyTermSettingDateToDay.prop("disabled", true);

        xApplyTermSettingMonthDayToMonth.prop("disabled", true);
        xApplyTermSettingMonthDayToDay.prop("disabled", true);

    } else if (xValueRangeKubun === "1" && xValueUnitKubun === "0") {
        //期間指定　年月日

        xApplyTermSettingDateToYear.prop("disabled", false);
        xApplyTermSettingDateToMonth.prop("disabled", false);
        xApplyTermSettingDateToDay.prop("disabled", false);

        xApplyTermSettingMonthDayToMonth.prop("disabled", false);
        xApplyTermSettingMonthDayToDay.prop("disabled", false);
    } else if (xValueRangeKubun === "0" && xValueUnitKubun === "1") {
        //日指定　月日

        xApplyTermSettingDateToYear.prop("disabled", true);
        xApplyTermSettingDateToMonth.prop("disabled", true);
        xApplyTermSettingDateToDay.prop("disabled", true);

        xApplyTermSettingMonthDayToMonth.prop("disabled", true);
        xApplyTermSettingMonthDayToDay.prop("disabled", true);

    } else {
        //期間指定　月日

        xApplyTermSettingDateToYear.prop("disabled", true);
        xApplyTermSettingDateToMonth.prop("disabled", false);
        xApplyTermSettingDateToDay.prop("disabled", false);

        xApplyTermSettingMonthDayToMonth.prop("disabled", false);
        xApplyTermSettingMonthDayToDay.prop("disabled", false);

    }
}

/**
 * 適用対象期間ラジオボタン変更時処理
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asChangeRadioApplyTargetTermKubun() {

    var xValue = $("input[name=applyTargetTermKubun]:checked").val();
    if (xValue === "0") {
        $("#div-table-applyTarget").removeClass("display-none");
        $("#div-table-applyTerm").addClass("display-none");
    } else {
        $("#div-table-applyTarget").addClass("display-none");
        $("#div-table-applyTerm").removeClass("display-none");
    }
}

/**
 * 年月日追加時処理
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asAddApplyTermDateLine(vLine) {

    applyTermSettingDateFrom[vLine] = aspit.getDateObj("applyTermSettingDateFrom-" + vLine, "設定日付From", null, 1900, 2999, 3, null, null, function(){isModified_insertForm = true;});

    $(document).on("change", "#applyTermSettingDateFrom-" + vLine + "_Y, #applyTermSettingDateFrom-" + vLine + "_M, #applyTermSettingDateFrom-" + vLine + "_D", applyTermSettingDateFrom[vLine].setWeekName);
    applyTermSettingDateFrom[vLine].setWeekName();

    applyTermSettingDateTo[vLine] = aspit.getDateObj("applyTermSettingDateTo-" + vLine, "設定日付To", null, 1900, 2999, 3, null, null, function(){isModified_insertForm = true;});

    $(document).on("change", "#applyTermSettingDateTo-" + vLine + "_Y, #applyTermSettingDateTo-" + vLine + "_M, #applyTermSettingDateTo-" + vLine + "_D", applyTermSettingDateTo[vLine].setWeekName);
    applyTermSettingDateTo[vLine].setWeekName();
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

    var xSearchData = aspit.getFormData(searchTenpoKintaiMaster_criteriaForm, null, null);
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
 * 他の適用区分で使用されている適用対象を非活性にする処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asUseApplyTargetDisabled() {

    var setApplyTarget = $("#loadTankaTime_setApplyTarget").val(); //設定されている適用対象(例：「月曜、火曜、祝日、」)
    var xIdList = ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday", "HolidayYesterday", "Holiday"]; //Id名
    var xCheckList = ["月曜、", "火曜、", "水曜、", "木曜、", "金曜、", "土曜、", "日曜、", "祝前日、", "祝日、"]; //設定チェック用
    var $applyTarget = []; //適用対象オブジェクト(設定確認用)
    var $applyTargetForDisabled = []; //適用対象オブジェクト(非活性用)
    var xIdx;
    //オブジェクト取得
    for (xIdx in xIdList) {
        $applyTarget[xIdx] = $("#applyTarget" + xIdList[xIdx] + ":checked");
        $applyTargetForDisabled[xIdx] = $("#applyTarget" + xIdList[xIdx]);
    }

    //レイヤを開いた適用区分で適用対象にしていないかつ、他に設定されている適用対象は非活性
    for (xIdx in $applyTarget) {
        if($applyTarget[xIdx].val() !== "1" && setApplyTarget.match(xCheckList[xIdx])){
            $applyTargetForDisabled[xIdx].prop("disabled", true);
        }
    }
}


//endregion

//region 遷移処理

/**
 * 遷移前メッセージ表示処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function movePageProcessMessage(){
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
function movePageProcess(vMode){
    if (!movePageProcessMessage()) {
        return false;
    }
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmf59"+vMode.toString() + urlString);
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
