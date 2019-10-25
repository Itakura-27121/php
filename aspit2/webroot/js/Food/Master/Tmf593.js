/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global kintaiInput_meisaiForm: false */
/*global searchTenpoKintaiMaster_criteriaForm: false */
/*global layerForm_loadLayerKintaiInputControl: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global URL_LOAD_KINTAI_INPUT_CONTROL: false */
/*global URL_LOAD_LAYER_KINTAI_INPUT_CONTROL: false */
/*global URL_LOAD_LAYER_SEARCH: false */
/*global URL_LOAD_LAYER_SEARCH_MEISAI: false */
/*global URL_INSERT_UPDATE: false */
/*global URL_DELETE: false */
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
 * 「勤怠基本マスタ 勤怠入力設定」画面用JavaScriptファイル
 *
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） by 力久
 */

//DateObj
//編集フラグ
var isModified_meisaiForm;
var isModified_insertForm;
//セレクトボックス用のDeferredインタフェース
var dateMethodShain;
var dateMethodPA;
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
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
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
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "loadKintaiInputControl_tenpoSearch":
                //店舗絞込
                asOnClick_loadLayerSearch();
                break;
            case "searchTenpoKintaiMaster_actionClearCriteria":
                //検索レイヤの初期化
                searchTenpoKintaiMaster_criteriaForm.reset();
                tenpoSearchLayerDisableMethod();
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
                preSearchTenpoProcess();
                break;
            case "img_dateMethodShain_calender":
                dateMethodShain.openCalendar();
                break;
            case "img_dateMethodPA_calender":
                dateMethodPA.openCalendar();
                break;
            case "loadLayerKintaiInputControl_actionClearCriteria":
                layerForm_loadLayerKintaiInputControl.reset();
                asChangeControlMethod(1);
                asChangeControlMethod(2);
                break;
            case "loadLayerKintaiInputControl_update":
                asOnClickUpdateData();
                break;
            case "loadLayerKintaiInputControl_delete":
                asOnClickDeleteData();
                break;

            case "kintaiInput_meisai_first":
                asStartMeisaiPaginationKintaiInputControl(this, "first");
                break;
            case "kintaiInput_meisai_prev":
                asStartMeisaiPaginationKintaiInputControl(this, "prev");
                break;
            case "kintaiInput_meisai_next":
                asStartMeisaiPaginationKintaiInputControl(this, "next");
                break;
            case "kintaiInput_meisai_last":
                asStartMeisaiPaginationKintaiInputControl(this, "last");
                break;

        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });


    $(document).on("change", "#kintaiInput_meisai_page", function () {
        asStartMeisaiPaginationKintaiInputControl(this, "page");
    });
    $(document).on("change", "#kintaiInput_meisai_limit", function () {
        //検索レイヤの初期化
        asStartMeisaiPaginationKintaiInputControl(this, "limit");
    });

    //リンク押下時処理
    $(document).on("click", "span.search-layer", function () {
        //店舗CD取得
        var xType = $(this).parent().parent().find("input.record-type").val();
        var xValue = $(this).parent().parent().find("input.record-value").val();
        aspit.closeLayer(1);
        openTenpoSettingTargetFunction(xValue, xType);
    });

    //リンク押下時処理
    $(document).on("click", "span.input_control", function () {
        //店舗CD取得
        var xValue = $(this).parent().parent().find("input.record-value").val();
        aspit.closeLayer(1);
        asOnClick_loadLayerKintaiInputControl(xValue);
    });

    //制御方法変更時
    $(document).on("change", ".controlMethodShain", function () {
        asChangeControlMethod(1);
    });

    //制御方法変更時
    $(document).on("change", ".controlMethodPA", function () {
        asChangeControlMethod(2);
    });

    //店舗CD範囲指定変更時
    $(document).on("change", "[name=tenpoCodeMethod]", function () {
        tenpoSearchLayerDisableMethod();
    });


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
    $(document).on("change", "#searchForm input[name=protoCodeMethod]", asChangeProtoCodeMethod);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadKintaiInputControl_page, #loadKintaiInputControl_limit", function () {
        asStartPagination_loadKintaiInputControl(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadKintaiInputControl_page, #loadKintaiInputControl_limit", function () {
        this.prevValue = this.value;
    });

    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#searchTenpo_meisai_page", function () {
        asStartMeisaiPaginationTenpoSetting(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#searchTenpo_meisai_page", function () {
        this.prevValue = this.value;
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input, #meisaiForm select", function () {
        isModified_meisaiForm = true;
    });

    //レイヤフォーム：編集フラグの有効可
    $(document).on("change", "#layerForm_loadLayerKintaiInputControl input, #layerForm_loadLayerKintaiInputControl select", function () {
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
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }
    //表示制御
    asToggleSearchBlock(true);
    asChangeProtoCodeMethod();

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

        asOnClick_loadKintaiInputControl();
    }
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "勤怠基本マスタ 勤怠入力設定"))) {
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
    if(vLayerLevel < 3) {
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

//region index用の関数

/**
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock(vFlg) {
    if (aspit.isSmartphone()) {
        $("#criteriaArea, #requestAdditionContainer").toggle(vFlg);
        $("#commandToggleCriteria").toggleClass("display-none", vFlg);
        if (vFlg) {
            aspit.scrollTop();
        }
    } else {
        aspit.toggleSearchBlock(vFlg);
    }
}

/**
 * コード・指定方法の変更時処理。
 *
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asChangeProtoCodeMethod() {
    var $protoCodeRangeArea = $("#protoCodeRangeArea");
    var $protoCodeListArea = $("#protoCodeListArea");
    switch ($(searchForm.protoCodeMethod).filter(":checked").val()) {
        case "1":
        case "3":
            //値指定 or 前方一致
            $(searchForm.protoCodeFrom).prop("disabled", false);
            $(searchForm.protoCodeTo).prop("disabled", true);
            $(searchForm.protoCodeList).prop("disabled", true);
            $protoCodeListArea.hide();
            $protoCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.protoCodeFrom).prop("disabled", true);
            $(searchForm.protoCodeTo).prop("disabled", true);
            $(searchForm.protoCodeList).prop("disabled", false);
            $protoCodeRangeArea.hide();
            $protoCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.protoCodeFrom).prop("disabled", false);
            $(searchForm.protoCodeTo).prop("disabled", false);
            $(searchForm.protoCodeList).prop("disabled", true);
            $protoCodeListArea.hide();
            $protoCodeRangeArea.show();
            break;
    }
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する(勤怠入力制御レイヤ用)。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asShowMainMessage_messageText_loadLayerKintaiInputControl(vMessage) {
    $("#messageText_loadLayerKintaiInputControl").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerKintaiInputControl").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

//endregion

//region loadKintaiInputControl用の関数

/**
 * 明細部のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asStartMeisaiPaginationKintaiInputControl(vObj, vPaginatorName) {
    //検索実行

    var xLimit = $("#kintaiInput_meisai_limit").val();
    var xMergeData = [];
    aspit.saveCookie("pageLimit_tmf593", xLimit);
    xMergeData.push({"name": "pageLimit", "value": xLimit});
    as_loadKintaiInputControl(aspit.getFormData(kintaiInput_meisaiForm, xMergeData, vPaginatorName));
}

/**
 * loadKintaiInputControlボタン押下時処理。
 *
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnClick_loadKintaiInputControl() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //検索実行
    var xLimit = aspit.loadCookie("pageLimit_tmf593", 10);
    var xMergeData = [];
    xMergeData.push({"name": "pageLimit", "value": xLimit});
    xMergeData.push({"name": "type", "value": 0});
    xMergeData.push({"name": "value", "value": 0});
    xMergeData.push({"name": "codeFrom", "value": ""});
    xMergeData.push({"name": "codeTo", "value": ""});
    as_loadKintaiInputControl(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * loadKintaiInputControl用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asStartPagination_loadKintaiInputControl(vObj, vPaginatorName) {
    var xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisai_loadKintaiInputControl()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
        }
        return;
    }
    //検索実行
    as_loadKintaiInputControl(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateMeisai_loadKintaiInputControl() {
    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadKintaiInputControl(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadKintaiInputControl"
        , url: URL_LOAD_KINTAI_INPUT_CONTROL
        , data: vData
        , success: as_loadKintaiInputControl_success
        , error: as_loadKintaiInputControl_error
        , complete: as_loadKintaiInputControl_complete
    });
}

/**
 * as_loadKintaiInputControlの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadKintaiInputControl_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadKintaiInputControl").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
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
 * as_loadKintaiInputControlのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadKintaiInputControl_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadKintaiInputControlの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadKintaiInputControl_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region loadLayerKintaiInputControl用の関数

/**
 * loadLayerKintaiInputControlボタン押下時処理。
 *
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnClick_loadLayerKintaiInputControl(vValue) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    var xMergeData = [];
    xMergeData.push({"name": "tenpoCode", "value": vValue});

    as_loadLayerKintaiInputControl(aspit.getFormData(null, xMergeData, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadLayerKintaiInputControl(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerKintaiInputControl"
        , url: URL_LOAD_LAYER_KINTAI_INPUT_CONTROL
        , data: vData
        , success: function () {
            dateMethodShain = aspit.getDateObj("dateMethodShain", "詳細設定(社員)");
            dateMethodShain.minYear = MIN_YEAR;
            dateMethodShain.maxYear = MAX_YEAR;
            dateMethodShain.layerLevel = 3;
            dateMethodShain.choiceCallback = function(){isModified_insertForm = true;};

            dateMethodPA = aspit.getDateObj("dateMethodPA", "詳細設定(PA)");
            dateMethodPA.minYear = MIN_YEAR;
            dateMethodPA.maxYear = MAX_YEAR;
            dateMethodPA.layerLevel = 3;
            dateMethodPA.choiceCallback = function(){isModified_insertForm = true;};

            $(document).on("change", "#dateMethodShain_Y, #dateMethodShain_M, #dateMethodShain_D", dateMethodShain.setWeekName);
            $(document).on("change", "#dateMethodPA_Y, #dateMethodPA_M, #dateMethodPA_D", dateMethodPA.setWeekName);
            dateMethodShain.setWeekName();
            dateMethodPA.setWeekName();

            asChangeControlMethod(1);
            asChangeControlMethod(2);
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
    var xLimit = aspit.loadCookie("pageLimit", 10);

    var xMergeData = [];
    xMergeData.push({"name": "value", "value": vValue});
    xMergeData.push({"name": "type", "value": vType});
    xMergeData.push({"name": "pageLimit", "value": xLimit});

    as_loadKintaiInputControl(aspit.getFormData(null, xMergeData, null));
}

//endregion


/**
 * 制御方法変更時処理。
 *
 * @param vShainKubun          対象社員区分 1:社員 2:PA
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asChangeControlMethod(vShainKubun) {
    var xControlMethod;
    var xTarget = "";
    if (vShainKubun === 1) {
        xTarget = "Shain";
        xControlMethod = $("input[name=controlMethodShain]:checked").val();
    } else {
        xTarget = "PA";
        xControlMethod = $("input[name=controlMethodPA]:checked").val();
    }

    var $DetailSettingShime = $("#divShime" + xTarget);
    var $DetailSettingDayCount = $("#divDayCount" + xTarget);
    var $DetailSettingDate = $("#divDate" + xTarget);
    switch (xControlMethod) {
        case "0":
            $DetailSettingShime.removeClass("display-none");
            $DetailSettingDayCount.addClass("display-none");
            $DetailSettingDate.addClass("display-none");
            break;
        case "1":
            $DetailSettingShime.addClass("display-none");
            $DetailSettingDayCount.removeClass("display-none");
            $DetailSettingDate.addClass("display-none");
            break;
        case "2":
            $DetailSettingShime.addClass("display-none");
            $DetailSettingDayCount.addClass("display-none");
            $DetailSettingDate.removeClass("display-none");
            break;
    }
}

/**
 * 更新ボタン押下時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnClickUpdateData() {

    // 入力値を検証する
    if (!afValidateUpdateKintaiInputControl()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    //編集ﾌﾗｸﾞ false
    isModified_insertForm = false;

    var xTenpoCode = $("#loadLayerKintaiInputControl_tenpoCode").val();
    var xMergeData = [];
    xMergeData.push({"name": "tenpoCode", "value": xTenpoCode});
    var xUpdateData = aspit.getFormData(layerForm_loadLayerKintaiInputControl, xMergeData, null);

    asUpdateData(xUpdateData);
}

/**
 * 更新時入力チェック。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateUpdateKintaiInputControl() {

    //社員 日付指定 日付妥当性チェック
    if ($("[name=controlMethodShain]:checked").val() === "2") {
        if (!aspit.validateDateByPrefix("dateMethodShain", "詳細設定", false, false)) {
            return false;
        }
    }
    //PA 日付指定 日付妥当性チェック
    if ($("[name=controlMethodPA]:checked").val() === "2") {
        if (!aspit.validateDateByPrefix("dateMethodPA", "詳細設定", false, false)) {
            return false;
        }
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
    $("#loadLayerKintaiInputControl_update").addClass("display-none");
    $("#loadLayerKintaiInputControl_delete").addClass("display-none");
    $("#layerForm_loadLayerKintaiInputControl").empty().hide();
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
                asStartMeisaiPaginationKintaiInputControl($("#kintaiInput_meisai_page"), "page"); //勤怠入力制御一覧画面を更新
                asShowMainMessage_messageText_loadLayerKintaiInputControl(getAspitMessage(CODE_UPDATE_SUCCESSFUL));
            } else {
                asShowMainMessage_messageText_loadLayerKintaiInputControl(json.resultMessage);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_messageText_loadLayerKintaiInputControl(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 削除ボタン押下時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnClickDeleteData() {

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    //編集ﾌﾗｸﾞ false
    isModified_insertForm = false;

    var xTenpoCode = $("#loadLayerKintaiInputControl_tenpoCode").val();
    var xMergeData = [];
    xMergeData.push({"name": "tenpoCode", "value": xTenpoCode});
    var xUpdateData = aspit.getFormData(layerForm_loadLayerKintaiInputControl, xMergeData, null);

    asDeleteData(xUpdateData);
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asDeleteData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#loadLayerKintaiInputControl_update").addClass("display-none");
    $("#loadLayerKintaiInputControl_delete").addClass("display-none");
    $("#layerForm_loadLayerKintaiInputControl").empty().hide();
    asHideMainMessage();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asDeleteData"
        , url: URL_DELETE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage === "") {
                asStartMeisaiPaginationKintaiInputControl($("#kintaiInput_meisai_page"), "page"); //勤怠入力制御一覧画面を更新
                asShowMainMessage_messageText_loadLayerKintaiInputControl(getAspitMessage(CODE_DELETE_SUCCESSFUL));
            } else {
                asShowMainMessage_messageText_loadLayerKintaiInputControl(json.resultMessage);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_messageText_loadLayerKintaiInputControl(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 店舗レイヤ非活性処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function tenpoSearchLayerDisableMethod(){
    var $CodeTo = $("input[name=codeTo]");
    var xTenpoCodeMethod = $("input[name=tenpoCodeMethod]:checked").val();
    if(xTenpoCodeMethod === "1"){
        $CodeTo.prop("disabled", true);
    }else{
        $CodeTo.prop("disabled", false);
    }
}

/**
 * 店舗レイヤ検索時。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function preSearchTenpoProcess(){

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

//endregion
