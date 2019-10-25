/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global searchTenpoKintaiMaster_criteriaForm: false */
/*global URL_LOAD_FIXED_TIME_FIXED_DAY_COUNT_SETTING: false */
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
 * 「勤怠基本マスタ 所定時間所定日数」画面用JavaScriptファイル
 *
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） by 力久
 */

//DateObj
//編集フラグ
var isModified_meisaiForm;
var urlString = "";
if (IS_POPUP) {
    urlString = "?popup=1";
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
//セレクトボックス用のDeferredインタフェース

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
            case "loadFixedTimeFixedDayCountSetting_actionClearCriteria":
                asCalculateFixedTimeFixedDayCount();
                break;
            case "loadTabNendo_1":

                asOnClick_loadTab(1);
                break;
            case "loadTabNendo_2":
                asOnClick_loadTab(2);
                break;
            case "loadTabNendo_3":
                asOnClick_loadTab(3);
                break;
            case "commandUpdate":
                asOnClickUpdateData();
                break;
            case "commandDelete":
                asOnClickDeleteData();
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
                //検索
                preSearchTenpoProcess();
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

    //半日設定
    $(document).on("change", "[name=halfDayFixedTimePAFlag], [name=halfDayFixedTimePAKubun]", function () {
        asChangeHalfDayFixedSetting();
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
    $(document).on("change", "#loadFixedTimeFixedDayCountSetting_page, #loadFixedTimeFixedDayCountSetting_limit", function () {
        asStartPagination_loadFixedTimeFixedDayCountSetting(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadFixedTimeFixedDayCountSetting_page, #loadFixedTimeFixedDayCountSetting_limit", function () {
        this.prevValue = this.value;
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input, #meisaiForm select", function () {
        isModified_meisaiForm = true;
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
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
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

        asOnClick_loadLayerSearch();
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "勤怠基本マスタ 所定時間所定日数"))) {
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
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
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
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

//endregion

//region loadFixedTimeFixedDayCountSetting用の関数

/**
 * loadFixedTimeFixedDayCountSetting用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asStartPagination_loadFixedTimeFixedDayCountSetting(vObj, vPaginatorName) {
    var xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisai_loadFixedTimeFixedDayCountSetting()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
        }
        return;
    }
    //検索実行
    as_loadFixedTimeFixedDayCountSetting(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateMeisai_loadFixedTimeFixedDayCountSetting() {
    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadFixedTimeFixedDayCountSetting(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadFixedTimeFixedDayCountSetting"
        , url: URL_LOAD_FIXED_TIME_FIXED_DAY_COUNT_SETTING
        , data: vData
        , success: as_loadFixedTimeFixedDayCountSetting_success
        , error: as_loadFixedTimeFixedDayCountSetting_error
        , complete: as_loadFixedTimeFixedDayCountSetting_complete
    });
}

/**
 * as_loadFixedTimeFixedDayCountSettingの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadFixedTimeFixedDayCountSetting_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadFixedTimeFixedDayCountSetting").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            asChangeHalfDayFixedSetting();
            asOnClick_loadTab(2);
            $("#resultContainer").show();
            $("#commandUpdate").removeClass("display-none");
            if (!($("#tenpoCode_loadFixedTimeFixedDayCountSetting").val() === "0" && $("#gyotaiCode_loadFixedTimeFixedDayCountSetting").val() === "0") &&
                $("#existSettingFlag").val() === "1") {
                //企業設定じゃないかつ、設定がある場合、削除ボタンを表示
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

    as_loadFixedTimeFixedDayCountSetting(aspit.getFormData(null, xMergeData, null));
}

//endregion


/**
 * タブボタン押下時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnClick_loadTab(vMode) {
    var xLoadTabNendo_1 = $("#loadTabNendo_1");
    var xLoadTabNendo_2 = $("#loadTabNendo_2");
    var xLoadTabNendo_3 = $("#loadTabNendo_3");
    var xCriteriaTabContent_1 = $("#criteriaTabContent_1");
    var xCriteriaTabContent_2 = $("#criteriaTabContent_2");
    var xCriteriaTabContent_3 = $("#criteriaTabContent_3");
    xLoadTabNendo_1.removeClass("tab-on");
    xLoadTabNendo_2.removeClass("tab-on");
    xLoadTabNendo_3.removeClass("tab-on");
    switch (vMode) {
        case 1:
            xLoadTabNendo_1.addClass("tab-on");
            xLoadTabNendo_1.css("color", "black");
            xLoadTabNendo_2.css("color", "gray");
            xLoadTabNendo_3.css("color", "gray");

            xCriteriaTabContent_1.removeClass("display-none");
            xCriteriaTabContent_2.addClass("display-none");
            xCriteriaTabContent_3.addClass("display-none");
            break;
        case 2:
            xLoadTabNendo_2.addClass("tab-on");
            xLoadTabNendo_1.css("color", "gray");
            xLoadTabNendo_2.css("color", "black");
            xLoadTabNendo_3.css("color", "gray");

            xCriteriaTabContent_1.addClass("display-none");
            xCriteriaTabContent_2.removeClass("display-none");
            xCriteriaTabContent_3.addClass("display-none");
            break;
        case 3:
            xLoadTabNendo_3.addClass("tab-on");
            xLoadTabNendo_1.css("color", "gray");
            xLoadTabNendo_2.css("color", "gray");
            xLoadTabNendo_3.css("color", "black");

            xCriteriaTabContent_1.addClass("display-none");
            xCriteriaTabContent_2.addClass("display-none");
            xCriteriaTabContent_3.removeClass("display-none");
            break;
    }
}

/**
 * as_loadFixedTimeFixedDayCountSettingのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadFixedTimeFixedDayCountSetting_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * 所定時間所定日数計算処理。
 *
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asCalculateFixedTimeFixedDayCount() {

    var $monthFixedTimeForCalculate = $("#monthFixedTimeForCalculate");
    var xDigit = $("#monthDigit").val() - 1;
    var $monthHasuShori = $("#monthHasuShori");
    var xHasuShori;
    if ($monthHasuShori.val() === "1") {
        xHasuShori = HASU_SHORI_METHOD_CEILING;
    } else if ($monthHasuShori.val() === "2") {
        xHasuShori = HASU_SHORI_METHOD_ROUND;
    } else {
        xHasuShori = HASU_SHORI_METHOD_FLOOR;
    }

    if ($monthFixedTimeForCalculate.val() === "") {
        alert("所定時間の計算に必要な項目が入力されていません。\n換算用の時間を入力してください。");
        aspit.setFocus($monthFixedTimeForCalculate);
        return;
    }

    var xIdx;
    var xFixedTime;
    var xFixedDayCount;
    var idNumber = $(".tab-on").attr("id").substr(-1, 1);
    var xSuffix = $("#nendo_" + idNumber).val();

    //入力があるかチェック、あれば確認表示、なければそのまま実行
    for (xIdx = 1; xIdx <= 12; xIdx++) {
        var xTempGetsudo = ("00" + xIdx).substr(-2);
        var xTempNenGetsudo = xSuffix + xTempGetsudo;

        if ($("#monthFixedTime_" + xTempNenGetsudo).val() !== "" || $("#monthFixedDayCount_" + xTempNenGetsudo).val() !== "") {
            if (!confirm("入力されている所定時間・所定日数の値を、自動計算した値へ書き換えます。\nよろしいですか？")) {
                return;
            } else {
                break;
            }
        }
    }

    for (xIdx = 1; xIdx <= 12; xIdx++) {
        var xGetsudo = ("00" + xIdx).substr(-2);
        var xNenGetsudo = xSuffix + xGetsudo;
        var xDayCount = $("#dayCount_" + xNenGetsudo).val();
        //所定時間
        var $monthFixedTime = $("#monthFixedTime_" + xNenGetsudo);
        xFixedTime = aspit.calculateHasuByDigit($monthFixedTimeForCalculate.val() * xDayCount / 7, xDigit, xHasuShori);
        $monthFixedTime.val(xFixedTime);

        //所定日数
        var $monthFixedDayCount = $("#monthFixedDayCount_" + xNenGetsudo);
        xFixedDayCount = aspit.calculateHasuByDigit(xFixedTime / 8, 0, xHasuShori);
        $monthFixedDayCount.val(xFixedDayCount);

    }

}

/**
 * 更新ボタン押下時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnClickUpdateData() {

    // 入力値を検証する
    if (!afValidateUpdateFixedTimeFixedDayCount()) {
        return;
    }

    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    var xTenpoCode = $("#tenpoCode_loadFixedTimeFixedDayCountSetting").val();
    var xGyotaiCode = $("#gyotaiCode_loadFixedTimeFixedDayCountSetting").val();
    var xMergeData = [];
    xMergeData.push({"name": "tenpoCode", "value": xTenpoCode});
    xMergeData.push({"name": "gyotaiCode", "value": xGyotaiCode});
    var xUpdateData = aspit.getFormData(meisaiForm, xMergeData, null);

    asUpdateData(xUpdateData);
}

/**
 * 更新時入力チェック。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateUpdateFixedTimeFixedDayCount() {

    //半日 社員
    var $halfDayWorkFixedTime = $("#halfDayWorkFixedTime");
    if (!aspit.validateNumericCode1($halfDayWorkFixedTime, "半日/労働時間", 1)) {
        return false;
    }

    //必須
    if ($halfDayWorkFixedTime.val() === "") {
        alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "半日/労働時間"));
        aspit.setFocus($halfDayWorkFixedTime);
        return false;
    }
    var xHalfDayFixedTimePAKubun = $("[name=halfDayFixedTimePAKubun]:checked").val(); //範囲選択

    //半日 PA
    if (xHalfDayFixedTimePAKubun === "2") {
        var $halfDayWorkFixedTimePA = $("#halfDayWorkFixedTimePA");
        if (!aspit.validateNumericCode1($halfDayWorkFixedTimePA, "半日/労働時間", 1)) {
            return false;
        }

        //必須
        if ($halfDayWorkFixedTimePA.val() === "") {
            alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "半日/労働時間"));
            aspit.setFocus($halfDayWorkFixedTimePA);
            return false;
        }
    }

    //TODO:所定時間セレクトボックス対応 三次
    if(false) {
        //日 社員
        var dayMaxTime = 24;
        var $fullDayWorkFixedTimeShain = $("#fullDayWorkFixedTimeShain");
        if (!aspit.validateNumericCode1($fullDayWorkFixedTimeShain, "日/労働時間", 2)) {
            return false;
        }
        //1日は24時間以内
        if ($fullDayWorkFixedTimeShain.val() > dayMaxTime) {
            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_VALUE, "日/労働時間", dayMaxTime));
            aspit.setFocus($fullDayWorkFixedTimeShain);
            return false;
        }

        //必須
        if ($fullDayWorkFixedTimeShain.val() === "") {
            alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "日/労働時間"));
            aspit.setFocus($fullDayWorkFixedTimeShain);
            return false;
        }

        //日 PA
        var $fullDayWorkFixedTimePA = $("#fullDayWorkFixedTimePA");
        if (!aspit.validateNumericCode1($fullDayWorkFixedTimePA, "日/労働時間", 2)) {
            return false;
        }
        //1日は24時間以内
        if ($fullDayWorkFixedTimePA.val() > dayMaxTime) {
            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_VALUE, "日/労働時間", dayMaxTime));
            aspit.setFocus($fullDayWorkFixedTimePA);
            return false;
        }

        //必須
        if ($fullDayWorkFixedTimePA.val() === "") {
            alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "日/労働時間"));
            aspit.setFocus($fullDayWorkFixedTimePA);
            return false;
        }
    }

    //週時間
    var weekMaxTime = 168;
    var $weekWorkFixedTime = $("#weekWorkFixedTime");
    if (!aspit.validateNumericCode1($weekWorkFixedTime, "週/労働時間", 3)) {
        return false;
    }
    //1週間は168時間以内
    if ($weekWorkFixedTime.val() > weekMaxTime) {
        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_VALUE, "週/労働時間", weekMaxTime));
        aspit.setFocus($weekWorkFixedTime);
        return false;
    }

    //必須
    if ($weekWorkFixedTime.val() === "") {
        alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "週/労働時間"));
        aspit.setFocus($weekWorkFixedTime);
        return false;
    }

    //年換算時間
    var $monthFixedTimeForCalculate = $("#monthFixedTimeForCalculate");
    if (!aspit.validateNumericCode1($monthFixedTimeForCalculate, "年換算時間", 3)) {
        return false;
    }
    //1週間は168時間以内
    if ($monthFixedTimeForCalculate.val() > weekMaxTime) {
        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_VALUE, "年換算時間", weekMaxTime));
        aspit.setFocus($monthFixedTimeForCalculate);
        return false;
    }

    //必須
    if ($monthFixedTimeForCalculate.val() === "") {
        alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "年換算時間"));
        aspit.setFocus($monthFixedTimeForCalculate);
        return false;
    }

    var xIdx1;
    var xIdx2;
    var xSuffixList = [$("#nendo_1").val(), $("#nendo_2").val(), $("#nendo_3").val()];
    for (xIdx1 = 0; xIdx1 <= 2; xIdx1++) {

        for (xIdx2 = 1; xIdx2 <= 12; xIdx2++) {
            var xGetsudo = ("00" + xIdx2).substr(-2);
            var xNenGetsudo = xSuffixList[xIdx1] + xGetsudo;
            var xDayCount = $("#dayCount_" + xNenGetsudo).val();
            //所定時間
            var $monthFixedTime = $("#monthFixedTime_" + xNenGetsudo);
            //所定日数
            var $monthFixedDayCount = $("#monthFixedDayCount_" + xNenGetsudo);

            //ペアチェック
            if ($monthFixedTime.val() === "" && $monthFixedDayCount.val() !== "") {
                alert("所定時間を入力してください");
                aspit.setFocus($monthFixedTime);
                return false;
            } else if ($monthFixedTime.val() !== "" && $monthFixedDayCount.val() === "") {
                alert("所定日数を入力してください");
                aspit.setFocus($monthFixedDayCount);
                return false;
            }

            //所定時間 数値 桁数 最小 最大値チェック
            if (!aspit.validateNumeric($monthFixedTime, "所定時間", 3, 2, 1)) {
                return false;
            }

            //所定日数 数値 桁数 最小 最大値チェック
            var xMaxDayCount = aspit.calculateHasuByDigit(xDayCount - (xDayCount / 7), 0, HASU_SHORI_METHOD_ROUND);
            if (!aspit.validateNumeric($monthFixedDayCount, "所定日数", 2, 0, 1, xMaxDayCount)) {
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
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asUpdateData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#contentArea_loadLayerTankaTimeNameSetting").empty().hide();
    $("#commandUpdate").addClass("display-none");
    $("#commandDelete").addClass("display-none");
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
            //違算人件費へのリンク表示
            if (json.count > 0) {
                $("#isanPersonalCost").removeClass("display-none");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            isModified_meisaiForm = false;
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

    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }

    var xTenpoCode = $("#tenpoCode_loadFixedTimeFixedDayCountSetting").val();
    var xGyotaiCode = $("#gyotaiCode_loadFixedTimeFixedDayCountSetting").val();
    var xMergeData = [];
    xMergeData.push({"name": "tenpoCode", "value": xTenpoCode});
    xMergeData.push({"name": "gyotaiCode", "value": xGyotaiCode});
    var xUpdateData = aspit.getFormData(meisaiForm, xMergeData, null);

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
    $("#contentArea_loadLayerTankaTimeNameSetting").empty().hide();
    $("#commandUpdate").addClass("display-none");
    $("#commandDelete").addClass("display-none");
    asHideMainMessage();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateData"
        , url: URL_DELETE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage === "") {
                asShowMainMessage(getAspitMessage(CODE_DELETE_SUCCESSFUL));
            } else {
                asShowMainMessage(json.resultMessage);
            }
            //違算人件費へのリンク表示
            if (json.count > 0) {
                $("#isanPersonalCost").removeClass("display-none");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            isModified_meisaiForm = false;
            aspit.closeLoadingWait();
        }
    });
}

/**
 * as_loadFixedTimeFixedDayCountSettingの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadFixedTimeFixedDayCountSetting_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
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
 * 半日設定変更時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asChangeHalfDayFixedSetting() {
    var $halfSetting = $("input[name=halfDayFixedTimePAFlag]:checked").val();
    var $halfSettingKubun = $("input[name=halfDayFixedTimePAKubun]:checked").val();
    var $halfDayFixedTimePAKubun = $("[name=halfDayFixedTimePAKubun]");
    var $halfDayWorkFixedTimePA = $("#halfDayWorkFixedTimePA");
    if ($halfSetting === "2") {
        $halfDayFixedTimePAKubun.prop("disabled", true);
        $halfDayWorkFixedTimePA.prop("disabled", true);
    } else if ($halfSetting === "1" && $halfSettingKubun === "1") {
        $halfDayFixedTimePAKubun.prop("disabled", false);
        $halfDayWorkFixedTimePA.prop("disabled", true);
    } else {
        $halfDayFixedTimePAKubun.prop("disabled", false);
        $halfDayWorkFixedTimePA.prop("disabled", false);
    }
}

//endregion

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
