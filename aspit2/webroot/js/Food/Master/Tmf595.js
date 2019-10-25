/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global searchTenpoKintaiMaster_criteriaForm: false */
/*global URL_LOAD_KINTAI_SHIFT_TIME_RANGE_SETTING: false */
/*global URL_LOAD_LAYER_SEARCH: false */
/*global URL_LOAD_LAYER_SEARCH_MEISAI: false */
/*global URL_UPDATE: false */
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
 * 「勤怠基本マスタ 勤怠ｼﾌﾄ時間帯」画面用JavaScriptファイル
 *
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） by 力久
 */

//DateObj
//編集フラグ
var isModified_meisaiForm;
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
            case "searchTenpo_meisai_first":
                //店舗絞込　最初のページへ
                asStartMeisaiPaginationTenpoSetting(this, "first");
                break;
            case "searchTenpo_meisai_prev":
                //店舗絞込　前のページへ
                asStartMeisaiPaginationTenpoSetting(this, "prev");
                break;
            case "searchTenpo_meisai_next":
                //店舗絞込　次のページへ
                asStartMeisaiPaginationTenpoSetting(this, "next");
                break;
            case "searchTenpo_meisai_last":
                //店舗絞込　最後のページへ
                asStartMeisaiPaginationTenpoSetting(this, "last");
                break;
            case "searchTenpoKintaiMaster_actionClearCriteria":
                //検索レイヤの初期化
                searchTenpoKintaiMaster_criteriaForm.reset();
                tenpoSearchLayerDisableMethod();
                break;
            case "searchTenpoKintaiMaster_actionSearch":
                //店舗絞込　検索
                preSearchTenpoProcess();
                break;
            case "loadKintaiShiftTimeRangeSetting_actionClearCriteria":
                //シフト時間帯設定　クリア
                meisaiForm.reset();
                asChangeTimeRangeStartTime();
                break;
            case "commandUpdate":
                //更新
                asOnClickUpdateData();
                break;
            case "commandDelete":
                //削除（コマンドリスト）
                preDeleteProcess();
                break;

        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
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
    //ページ遷移
    $(document).on("change", "#searchTenpo_meisai_page", function () {
        //検索レイヤの初期化
        asStartMeisaiPaginationTenpoSetting(this, "page");
    });

    /*--------------------
     * 検索フォームイベント割り当て
     */


    //リンク押下時処理
    $(document).on("click", "span.search-layer", function () {
        //店舗CD取得
        var xType = $(this).parent().parent().find("input.record-type").val();
        var xValue = $(this).parent().parent().find("input.record-value").val();
        var xName = $(this).parent().parent().find("input.record-name").val();
        aspit.closeLayer(1);
        openTenpoSettingTargetFunction(xValue, xType, xName);
    });

    //店舗CD範囲指定変更時
    $(document).on("change", "[name=tenpoCodeMethod]", function () {
        var $CodeTo = $("input[name=codeTo]");
        var xTenpoCodeMethod = $("input[name=tenpoCodeMethod]:checked").val();
        if(xTenpoCodeMethod === "1"){
            $CodeTo.prop("disabled", true);
        }else{
            $CodeTo.prop("disabled", false);
        }
    });

    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=protoCodeMethod]", asChangeProtoCodeMethod);

    /*--------------------
     * 明細部イベント割り当て
     */

    //リンク押下時処理
    $(document).on("change", ".startTime", function () {
        asChangeTimeRangeStartTime();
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "勤怠基本マスタ 勤怠ｼﾌﾄ時間帯"))) {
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

//region loadKintaiShiftTimeRangeSetting用の関数

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadKintaiShiftTimeRangeSetting(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadKintaiShiftTimeRangeSetting"
        , url: URL_LOAD_KINTAI_SHIFT_TIME_RANGE_SETTING
        , data: vData
        , success: as_loadKintaiShiftTimeRangeSetting_success
        , error: as_loadKintaiShiftTimeRangeSetting_error
        , complete: as_loadKintaiShiftTimeRangeSetting_complete
    });
}

/**
 * as_loadKintaiShiftTimeRangeSettingの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadKintaiShiftTimeRangeSetting_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadKintaiShiftTimeRangeSetting").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            asChangeTimeRangeStartTime();
            $("#resultContainer").show();
            $("#commandUpdate").removeClass("display-none");
            //自設定かつ企業設定でない場合、削除ﾎﾞﾀﾝ表示
            if ($("#ownSettingFlag_loadKintaiShiftTimeRangeSetting").val() === "1" &&
                ($("#tenpoCode_loadKintaiShiftTimeRangeSetting").val() !== "0" || $("#gyotaiCode_loadKintaiShiftTimeRangeSetting").val() !== "0")) {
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
 * as_loadKintaiShiftTimeRangeSettingのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadKintaiShiftTimeRangeSetting_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadKintaiShiftTimeRangeSettingの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadKintaiShiftTimeRangeSetting_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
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
 * @param vName           設定対象名称
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function openTenpoSettingTargetFunction(vValue, vType, vName) {

    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    var xMergeData = [];
    xMergeData.push({"name": "value", "value": vValue});
    xMergeData.push({"name": "type", "value": vType});
    xMergeData.push({"name": "name", "value": vName});

    as_loadKintaiShiftTimeRangeSetting(aspit.getFormData(null, xMergeData, null));
}

/**
 * 更新ボタン押下時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnClickUpdateData() {

    // 入力値を検証する
    if (!afValidateUpdateKintaiShiftTimeRange()) {
        return;
    }

    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    var xMergeData = [];
    xMergeData.push({"name": "tenpoCode", "value": $("#tenpoCode_loadKintaiShiftTimeRangeSetting").val()});
    xMergeData.push({"name": "gyotaiCode", "value": $("#gyotaiCode_loadKintaiShiftTimeRangeSetting").val()});

    var xUpdateData = aspit.getFormData(meisaiForm, xMergeData, null);

    asUpdateData(xUpdateData);
}

/**
 *機能概要：時間の範囲が正しいかどうかをチェック
 */
function asjCheckHanni() {
    var xRow;
    var xTime;
    var xHour;
    var xMinute;
    var xTimeList = [];
    //範囲チェック
    xTime = $("#startTimeHour_1").val() + $("#startTimeMinute_1").val();
    if (xTime !== "") {
        xTimeList[1] = xTime;
        for (xRow = 1; xRow <= 10; xRow++) {
            xHour = $("#startTimeHour_" + (xRow + 1));
            xMinute = $("#startTimeMinute_" + (xRow + 1));
            xTime   = xHour.val() + xMinute.val();
            if (xTime !== "") {
                if (xTimeList[1] > xTime) {
                    xTimeList[xRow+1] = ((Number(xHour.val()) + 24) + ":" + xMinute.val());
                } else {
                    xTimeList[xRow+1] = xTime;
                }
                if (xTimeList[xRow] >= xTimeList[xRow+1]) {
                    alert("開始時間の設定が誤っています");
                    aspit.setFocus(xHour);
                    return false;
                }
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
    $("#commandUpdate").addClass("display-none");
    $("#commandDelete").addClass("display-none");
    $("#resultContainer").empty().hide();
    asHideMainMessage();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateData"
        , url: URL_UPDATE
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
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
        }
        , complete: function () { // 共通後処理
            isModified_meisaiForm = false;
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 更新時入力チェック。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateUpdateKintaiShiftTimeRange() {
    var xIdx;
    var xHour;
    var xMinute;

    for (xIdx = 1; xIdx <= 10; xIdx++) {

        var $timeRangeName = $("#timeRangeName_" + xIdx);
        if (!aspit.validateMaxLength($timeRangeName, "時間帯名称" + (xIdx), 50)) {
            return false;
        }

        var $timeRangeShortName = $("#timeRangeShortName_" + xIdx);
        if (!aspit.validateMaxLength($timeRangeShortName, "時間帯略称" + (xIdx), 4)) {
            return false;
        }

        //開始時間
        //::ペアチェック
        xHour = $("#startTimeHour_" + xIdx);
        xMinute = $("#startTimeMinute_" + xIdx);
        if ((xHour.val() !== "" && xMinute.val() === "") ||
            (xHour.val() === "" && xMinute.val() !== "")) {
            alert("開始時間" + (xIdx) + "の設定が誤っています");
            if (xHour.val() === "") {
                aspit.setFocus(xHour);
            } else {
                aspit.setFocus(xMinute);
            }
            return false;
        }
        //::入力順序チェック
        if (xIdx < 9) {
            if(xHour.val() === "" && xMinute.val() === ""){
                if ($("#startTimeHour_" + (xIdx + 1)).val() !== "" && $("#startTimeMinute_" + (xIdx + 1)) !== "") {
                    alert("開始時間は1から順に入力してください");
                    aspit.setFocus(xHour);
                    return false;
                }
            }
        }

        //::必須チェック
        //時間帯名称or時間帯略称or開始時間(時)or開始時間(分) どれかが入力されているなら全項目入力必須
        if ($timeRangeName.val() !== "" ||
            $timeRangeShortName.val() !== "" ||
            xHour.val() !== "" ||
            xMinute.val() !== "") {
            if ($timeRangeName.val() === "") {
                alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "時間帯名称" + (xIdx)));
                aspit.setFocus($timeRangeName);
                return false;
            }
            if ($timeRangeShortName.val() === "") {
                alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "時間帯略称" + (xIdx)));
                aspit.setFocus($timeRangeShortName);
                return false;
            }
            if (xHour.val() === "") {
                alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "開始時間" + (xIdx)));
                aspit.setFocus(xHour);
                return false;
            }
            if (xMinute.val() === "") {
                alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "開始時間" + (xIdx)));
                aspit.setFocus(xMinute);
                return false;
            }
        }
    }

    //１件以上入力されていることが必須
    var $Hour1 = $("#startTimeHour_1");
    if ($Hour1.val() === "") {
        alert("出力順１の明細を入力してください");
        aspit.setFocus($Hour1);
        return false;
    }

    //::範囲チェック
    return asjCheckHanni();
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

    xMergeDataDelete.push({"name": "gyotai", "value": $("#gyotaiCode_loadKintaiShiftTimeRangeSetting").val()});
    xMergeDataDelete.push({"name": "tenpo", "value": $("#tenpoCode_loadKintaiShiftTimeRangeSetting").val()});
    as_deleteData(aspit.getFormData(null, xMergeDataDelete, null));
}

/**
 * 削除処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_deleteData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //コマンドボタン非表示
    $("#commandUpdate").addClass("display-none");
    $("#commandDelete").addClass("display-none");
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteData"
        , url: URL_DELETE
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultMessage === "") {
                //レイヤを初期化して表示
                asShowMainMessage(getAspitMessage(CODE_SUCCESSFUL));
            } else {
                asShowMainMessage(json.resultMessage);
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
 * 単価時間帯開始時間変更時処理
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asChangeTimeRangeStartTime() {
    for (var idx1 = 1; idx1 <= 10; idx1++) {
        var changeTargetTime = $("#startTimeHour_" + idx1).val() + ":" + $("#startTimeMinute_" + idx1).val();
        var changeTargetLength = changeTargetTime.length;
        var $spanTargetEndTime = $("#endTime_" + idx1); //記載する終了時間
        var $hidInputEndTime = $("#hidEndTime_" + idx1); //更新用終了時間
        $spanTargetEndTime.text("");
        $hidInputEndTime.val("");
        if (changeTargetLength === 5) {
            var tempIdx = idx1 % 10 + 1;
            for (var idx2 = 1; idx2 <= 10; idx2++) {
                var tempTime2 = $("#startTimeHour_" + tempIdx).val() + ":" + $("#startTimeMinute_" + tempIdx).val();
                var tempLength2 = tempTime2.length;

                if (tempLength2 === 5) {
                    //変更した開始時間の次移行の行に入力がある開始時間がある場合
                    $spanTargetEndTime.text("～　" + tempTime2);
                    $hidInputEndTime.val(tempTime2);
                    break;
                }

                if (tempIdx === 10) {
                    tempIdx = 1;
                } else {
                    tempIdx++;
                }
            }
        }
    }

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