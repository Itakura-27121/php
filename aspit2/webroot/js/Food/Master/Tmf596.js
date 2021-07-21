/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global meisaiForm_loadOuenSettingByTenpoMeisai: false */
/*global searchTenpoKintaiMaster_criteriaForm: false */
/*global loadOuenSettingByTenpo_criteriaForm: false */
/*global URL_LOAD_OUEN_SETTING_BY_TENPO: false */
/*global URL_LOAD_LAYER_SEARCH_MEISAI: false */
/*global URL_LOAD_LAYER_SEARCH: false */
/*global URL_LOAD_OUEN_SETTING_BY_TENPO_MEISAI: false */
/*global URL_INSERT_UPDATE: false */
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
 * 「勤怠基本マスタ 店舗別応援設定」画面用JavaScriptファイル
 *
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） by 力久
 * @version  Rev 21.7.12  No.222 勤怠データ再計算における人件費処理の改修（s-1096） by 倉元
 */

//DateObj
//編集フラグ
var isModified_meisaiForm;
var dfd_chiku;
var dfd_gyotai;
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
            case "loadOuenSettingByTenpo_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.check").prop("checked", false);
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "commandUpdate":
                asOnClickUpdateData();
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
                //検索
                preSearchTenpoProcess();
                break;
            case "loadOuenSettingByTenpo_actionClearCriteria":
                var xFunction = function clearFunction() {
                    aspit.openLoadingWait();
                    loadOuenSettingByTenpo_criteriaForm.reset();

                    jQuery.when(dfd_chiku(), dfd_gyotai())
                        .always(aspit.closeLoadingWait);

                };
                xFunction();
                tenpoSearchLayerDisableMethod();
                break;
            case "loadOuenSettingByTenpo_actionSearch":
                asOnclick_loadOuenSettingByTenpoMeisai();
                break;
            case "toIsanPersonalCostButton":
                //違算人件費へ
                onclickToIsanPersonalCost();
                break;
            default:

                $(document).on("click", ".loadOuenSettingByTenpoMeisai_actionAllNotSelect", function () {
                    var $ouenFlag = $(".ouenFlag");
                    var $tankaUpSetting = $(".tankaUpSetting");
                    var $tankaUpSettingKubun = $(".tankaUpSettingKubun");
                    $ouenFlag.prop("checked", false);
                    $("#ouenFlag_All").prop("checked", false);
                    $ouenFlag.prop("disabled", false);
                    $tankaUpSetting.prop("disabled", false);
                    $tankaUpSettingKubun.prop("disabled", false);
                    asChangeOuenFlag();
                });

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
        var xTenpoCode = $(this).parent().parent().find("input.record-value").val();
        aspit.closeLayer(1);
        openTenpoSettingTargetFunction(xTenpoCode);
    });

    //店舗CD範囲指定変更時
    $(document).on("change", "[name=tenpoCodeMethod]", function () {
        tenpoSearchLayerDisableMethod();
    });

    /*---------------------
    * 応援先設定
    */

    //応援可否
    $(document).on("change", ".ouenFlag", function () {
        var xLine = $(this).parent().parent().find("input.line-number").val();
        asChangeOuenFlagLine(xLine);
    });

    //全店舗応援可否
    $(document).on("change", "#ouenFlag_All", function () {
        asOuenFlagAllButtonProcess();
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
    $(document).on("change", "input[name=tenpoCodeMethod]", asChangeTenpoCodeMethod);

    /*--------------------
     * 明細部イベント割り当て
     */

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input, #meisaiForm select, #meisaiForm_loadOuenSettingByTenpoMeisai input, #meisaiForm_loadOuenSettingByTenpoMeisai select", function () {
        isModified_meisaiForm = true;
    });

    return true;
}

function createSelectBox() {
    var $kigyo = $("#kigyoCode");
    //地区セレクト用
    var chikuCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        return {
            "kigyoCode": kigyoCode
        };
    };
    dfd_chiku = aspit.createSelectboxDeferred("chiku", "#chiku", "code", "name", chikuCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての地区"
    }]);
    //業態セレクト用
    var gyotaiCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        return {
            "kigyoCode": kigyoCode
        };
    };
    dfd_gyotai = aspit.createSelectboxDeferred("gyotai", "#gyotai", "code", "name", gyotaiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての業態"
    }]);

    //セレクトボックス初期化処理
    $("#chiku, #gyotai").empty();

    jQuery.when(dfd_chiku(), dfd_gyotai())
        .always(aspit.closeLoadingWait);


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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "勤怠基本マスタ 店舗別応援設定"))) {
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
function asChangeTenpoCodeMethod() {
    var $xTenpoCodeMethod = $("input[name=tenpoCodeMethod]:checked");
    var $xCodeTo = $("input[name=codeTo]");
    switch ($xTenpoCodeMethod.val()) {
        case "1":
            $xCodeTo.prop("disabled", true);
            break;
        case "2":
            $xCodeTo.prop("disabled", false);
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

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asShowMainMessage_load_ouen_setting_by_tenpo_meisai(vMessage) {
    $("#messageText_load_ouen_setting_by_tenpo_meisai").html(aspit.lfToBr(vMessage));
    $("#messageContainer_load_ouen_setting_by_tenpo_meisai").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asHideMainMessage_load_ouen_setting_by_tenpo_meisai() {
    $("#messageText_load_ouen_setting_by_tenpo_meisai").empty();
    $("#messageContainer_load_ouen_setting_by_tenpo_meisai").addClass("display-none");
}

//endregion

//region loadLayerSearch用の関数

/**
 * loadLayerSearchボタン押下時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnClick_loadLayerSearch() {
    asHideMainMessage();
    asHideMainMessage_load_ouen_setting_by_tenpo_meisai();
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
    //$("#resultContainer").empty().hide();
    asHideMainMessage();
    asHideMainMessage_load_ouen_setting_by_tenpo_meisai();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerSearch"
        , url: URL_LOAD_LAYER_SEARCH
        , data: vData
        , success: function () {
            asChangeTenpoCodeMethod();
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
 * @param vTenpoCode          店舗CD
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function openTenpoSettingTargetFunction(vTenpoCode) {

    asHideMainMessage();
    asHideMainMessage_load_ouen_setting_by_tenpo_meisai();
    //一番上にスクロールさせる
    aspit.scrollTop();

    var xMergeData = [];
    xMergeData.push({"name": "tenpoCode", "value": vTenpoCode});

    as_loadOuenSettingByTenpo(aspit.getFormData(null, xMergeData, null));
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

//region loadOuenSettingByTenpo用の関数

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadOuenSettingByTenpo(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    asHideMainMessage_load_ouen_setting_by_tenpo_meisai();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadOuenSettingByTenpo"
        , url: URL_LOAD_OUEN_SETTING_BY_TENPO
        , data: vData
        , success: as_loadOuenSettingByTenpo_success
        , error: as_loadOuenSettingByTenpo_error
        , complete: as_loadOuenSettingByTenpo_complete
    });
}

/**
 * as_loadOuenSettingByTenpoの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadOuenSettingByTenpo_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadOuenSettingByTenpo").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            asChangeTenpoCodeMethod();
            createSelectBox();
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            break;
    }
}

/**
 * as_loadOuenSettingByTenpoのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadOuenSettingByTenpo_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * as_loadOuenSettingByTenpoの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadOuenSettingByTenpo_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
}

/**
 * 検索実行処理。
 *
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnclick_loadOuenSettingByTenpoMeisai() {

    // 入力値を検証する
    if (!afValidateUpdateKintaiOuenSettingByTenpoMeisai()) {
        return;
    }

    var xMergeData = [];
    xMergeData.push({"name": "tenpoCode", "value": $("#tenpoCode_loadOuenSettingByTenpo").val()});
    var xSearchData = aspit.getFormData(loadOuenSettingByTenpo_criteriaForm, xMergeData, null);
    as_loadOuenSettingByTenpoMeisai(xSearchData);
}


/**
 * 検索時入力チェック。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateUpdateKintaiOuenSettingByTenpoMeisai() {

    //店舗CDFrom
    var $codeFrom = $("#codeFrom");
    if (!aspit.validateNumericCode1($codeFrom, "店舗コード(開始)", 4)) {
        return false;
    }

    if($("input[name=tenpoCodeMethod]:checked").val() === "2") {
        //店舗CDTo
        var $codeTo = $("#codeTo");
        if (!aspit.validateNumericCode1($codeTo, "店舗コード(終了)", 4)) {
            return false;
        }

        if (!aspit.validateCompareNumeric($codeFrom, $codeTo, "店舗コード")) {
            return false;
        }
    }

    //店舗名称
    var $tenpoName = $("#tenpoName");
    return (aspit.validateMaxLength($tenpoName, "店舗名称", 50, {
            "trim": false,
            "removeQuote": false,
            "removeComma": false
        }));
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadOuenSettingByTenpoMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    asHideMainMessage();
    asHideMainMessage_load_ouen_setting_by_tenpo_meisai();
    //Ajax呼び出し
    aspit.load({
        selector: "#loadOuenSettingByTenpo_meisaiContainer"
        , name: "as_loadOuenSettingByTenpoMeisai"
        , url: URL_LOAD_OUEN_SETTING_BY_TENPO_MEISAI
        , data: vData
        , success: as_loadOuenSettingByTenpoMeisai_success
        , error: as_loadOuenSettingByTenpoMeisai_error
        , complete: as_loadOuenSettingByTenpoMeisai_complete
    });
}

/**
 * as_loadOuenSettingByTenpoの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadOuenSettingByTenpoMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadOuenSettingByTenpoMeisai").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            $("#commandUpdate").removeClass("display-none");
            asOuenFlagAllButtonProcess();
            asChangeTenpoCodeMethod();
            break;
        case CODE_NO_RECORD:
            asShowMainMessage_load_ouen_setting_by_tenpo_meisai(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage_load_ouen_setting_by_tenpo_meisai(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage_load_ouen_setting_by_tenpo_meisai(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

/**
 * as_loadOuenSettingByTenpoのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadOuenSettingByTenpoMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage_load_ouen_setting_by_tenpo_meisai(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadOuenSettingByTenpoの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadOuenSettingByTenpoMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 応援可否チェックボックス（全行）変更時処理。
 *
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asChangeOuenFlag() {
    var xLineCount = $("#record-count").val();
    for (var xLine = 1; xLine < xLineCount + 1; xLine++) {
        //$("#tankaUpSetting_" + xLine + ", #tankaUpSettingKubun_" + xLine).prop("disabled", !$("#ouenFlagCheck_" + xLine).is(":checked"));
        asChangeOuenFlagLine(xLine);
    }
}

/**
 * 応援可否チェックボックス（個別）変更時処理。
 *
 * @param vLine 行数
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asChangeOuenFlagLine(vLine) {
    $("#tankaUpSetting_" + vLine + ", #tankaUpSettingKubun_" + vLine).prop("disabled", !$("#ouenFlagCheck_" + vLine).is(":checked"));
}

/**
 * 全店舗応援可否チェックボックスの状態による処理。
 *
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOuenFlagAllButtonProcess(){
    var $ouenFlag = $(".ouenFlag");
    var $tankaUpSetting = $(".tankaUpSetting");
    var $tankaUpSettingKubun = $(".tankaUpSettingKubun");
    $ouenFlag.prop("disabled", false);
    $tankaUpSetting.prop("disabled", false);
    $tankaUpSettingKubun.prop("disabled", false);
    if ($("#ouenFlag_All").is(":checked")) {
        $ouenFlag.prop("disabled", true);
        $tankaUpSetting.prop("disabled", true);
        $tankaUpSettingKubun.prop("disabled", true);
    } else {
        asChangeOuenFlag();
    }
}

/**
 * 更新ボタン押下時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnClickUpdateData() {

    //入力のないものに0を代入
    var xLineCount = parseInt($("#record-count").val(),10);
    for (var xLine = 1; xLine < xLineCount + 1; xLine++) {
        var $tenpoCode = $("#tankaUpSetting_" + xLine);
        if($tenpoCode.val() === ""){
            $tenpoCode.val(0);
        }
    }

    // 入力値を検証する
    if (!afValidateUpdateOuenSettingByTenpo()) {
        return;
    }

    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    //編集ﾌﾗｸﾞ false
    isModified_meisaiForm = false;

    var xOwnTenpoCode = $("#tenpoCode_loadOuenSettingByTenpoMeisai").val();
    var xMergeData = [];
    xMergeData.push({"name": "ownTenpoCode", "value": xOwnTenpoCode});
    xMergeData.push({"name": "lineCount", "value": xLineCount});
    for (xLine = 1; xLine < xLineCount + 1; xLine++) {
            //チェックを押されてる
        xMergeData.push({"name": "tenpoCode_" + xLine, "value": $("#tenpoCode_" + xLine).val()});
    }
    var xUpdateData = aspit.getFormData(meisaiForm_loadOuenSettingByTenpoMeisai, xMergeData, null);

    asUpdateData(xUpdateData);
}


/**
 * 更新時入力チェック。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateUpdateOuenSettingByTenpo() {
    var xLineCount = $("#record-count").val();
    var xIdx;

    for (xIdx = 1; xIdx <= xLineCount; xIdx++) {
        var xLength;
        if ($("#tankaUpSettingKubun_" + xIdx).val() === "0") {
            xLength = 6;
        } else {
            xLength = 3;
        }

        if ($("#ouenFlagCheck_" + xIdx).prop("checked")) {
            var $tankaUpSetting = $("#tankaUpSetting_" + xIdx);
            if (!aspit.validateNumericCode0($tankaUpSetting, "単価UP設定", xLength)) {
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
    $("#searchTenpoFull_loadOuenSettingByTenpo").empty().hide();
    $("#detailArea_loadOuenSettingByTenpoMeisai").empty().hide();
    $("#commandUpdate").addClass("display-none");
    asHideMainMessage();
    asHideMainMessage_load_ouen_setting_by_tenpo_meisai();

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
            if(json.count > 0){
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
    if($("input[name=tenpoCodeMethod]:checked").val() === "2") {
        if (!aspit.validateNumericCode1($codeTo, "店舗コード(終了)", 4)) {
            return false;
        }
        if (!aspit.validateCompareNumeric($codeFrom, $codeTo, "店舗コード")) {
            return false;
        }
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
