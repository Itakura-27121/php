/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_GET_SEARCH_CRITERIA: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_DUMMY_REQUEST: false */
/*global URL_DELETE_SIMULATOR_WORK_DATA: false */
/*global URL_UPDATE_YOSAN: false */

/**
 * 「売上予算シミュレータ」画面用JavaScriptファイル
 *
 * @version Rev 20.1.7   No.19_016 売上予算シミュレーションの開発 新規作成 by 松尾
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 */

//DateObj
//編集フラグ
var isModified_meisaiForm;
var isUpdated;
//セレクトボックス用のDeferredインタフェース
var dfd_tenpoPkey;
//データ入力中のセッション切れ防止のためのリクエストを送信する周期（単位：分）
var requestCycleTime = 20;
var shouldSendDummyRequest = false;
//直前のblurイベントが発火した「シミュレータ名 + 要素名」を保持（月度テーブル→詳細テーブル再計算処理時利用）
var currentBlurObjectName = "";

//region 共通定義の上書き関数

/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 */
function afOnloadOnce() { // jshint ignore:line
    if (!$("#criteriaTable").length) {
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandGotoTff150":
                //画面遷移（コマンドリスト）
                asOnClick_gotoTff150();
                break;
            case "commandUpdateSimulatorData":
                //一時保存（コマンドリスト）
                asOnClick_updateYosan(false);
                break;
            case "commandUpdateYosan":
                //予算確定（コマンドリスト）
                asOnClick_updateYosan($("#requestFromTff160").val() === "0");
                break;
            case "buttonOpenWindowTar200":
                //ポップアップ
                asOnClick_openWindowTar200();
                break;
            case "buttonOpenWindowTar210":
                //ポップアップ
                asOnClick_openWindowTar210();
                break;
            case "buttonOpenWindowTar150":
                //ポップアップ
                asOnClick_openWindowTar150();
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                aspit.toggleSearchBlock();
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_loadMeisai();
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
    if ($("#tenpoPkey").length > 0) {
        //店舗セレクト用
        var tenpoCriteriaFactory = function () {
            return {"kigyoCode": 0};
        };
        dfd_tenpoPkey = aspit.createSelectboxDeferred("tenpo", "#tenpoPkey", "pkey", "name", tenpoCriteriaFactory, "0", false, []);
        //検索レイヤ表示用
        aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpoPkey", "pkey", "name", tenpoCriteriaFactory);
    } else {
        dfd_tenpoPkey = aspit.createDummyDeferred();
    }
    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#tenpoPkey", asChangeTenpoPkey);
    $(document).on("change", "#yosanCalculateYM_Y,#yosanCalculateYM_M,#targetGetsudoFrom,#targetGetsudoRange", asChangeTargetGetsudo);
    $(document).on("change", "input[name='viewPersonalCostTable']", function () {
        $("input[name='personalCostInputType']").prop("disabled", $("input[name='viewPersonalCostTable']:checked").val() === "0");
    });

    /*--------------------
     * 明細部イベント割り当て
     */
    //日別シミュレータヘッダ固定
    $(window).scroll(function () {
        var $xDetailTable = $("#dateDataTable");
        if ($xDetailTable.length > 0) {
            var xDetailTableTop = $xDetailTable.offset().top - 90;
            var offsetWidth = jQuery(window).scrollLeft();
            if (jQuery(window).scrollTop() > xDetailTableTop) {
                $("#dateDataTableHeaderContainer").css({"left": 10 - offsetWidth}).show();
            } else {
                $("#dateDataTableHeaderContainer").hide();
            }
        }
    });

    //フォーカス移動時イベント
    $(document).on("blur", "table.detail-table input.validate-target,#simulatorRemarks", function () {
        if ($(this).prop("id") !== "simulatorRemarks") {
            currentBlurObjectName = $(this).parents("table").prop("id").replace("DataTable", "") + "_" + $(this).prop("name");
        }
        asOnBlur_meisaiInputData($(this));
    });
    //三角形開閉ボタン
    $(document).on("click", "table.detail-table .toggle-triangle-icon", function () {
        asOnClick_DetailTableToggleButton($(this));
    });
    //入力項目切替
    $(document).on("change", "table.detail-table input.radio-input-type", function () {
        asOnChange_InputTypeRadioButton($(this));
    });
    //シミュレータ採用ボタン
    $(document).on("click", "table.detail-table div.using-button", function () {
        asOnClick_usingSimulatorButton($(this));
    });
    //シミュレータ削除ボタン
    $(document).on("click", "table.detail-table div.delete-button", function () {
        asOnClick_deleteSimulatorButton($(this));
    });
    //固定ヘッダのラジオボタンと値連動
    $(document).on("change", "#dateDataTableFixed input.radio-input-type", function () {
        $("#dateDataTable input.radio-input-type").val([$(this).filter(":checked").val()]);
    });
    $(document).on("change", "#dateDataTable input.radio-input-type", function () {
        $("#dateDataTableFixed input.radio-input-type").val([$(this).filter(":checked").val()]);
    });
    //月予算直接入力 日割/曜日別平均割ボタン
    $(document).on("click", "#recalculateByDay", function () {
        asOnClick_recalculateByDayForMonthYosanDirectInput(false);
    });
    $(document).on("click", "#recalculateByDayOfWeek", function () {
        asOnClick_recalculateByDayOfWeekForMonthYosanDirectInput();
    });
    //日別 曜日別/平日週末別割り振りボタン
    $(document).on("click", "#divideByDayOfWeekFixed,#divideByDayOfWeek", function () {
        asOnClick_recalculateForDate("ByDayOfWeek");
    });
    $(document).on("click", "#divideByWeekdayAndHolidayFixed,#divideByWeekdayAndHoliday", function () {
        asOnClick_recalculateForDate("ByWeekdayAndHoliday");
    });
    //明細部フォーム：編集フラグの有効可
    $(document).on("blur", "#resultContainer input", function () {
        isModified_meisaiForm = true;
        shouldSendDummyRequest = true;
    });

    return true;
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書き★
 *
 * @param {boolean} vResetFlg リセット時のみtrue
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }
    //表示制御
    aspit.toggleSearchBlock(true);

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        var xSelector = "#commandOpenWindowTar200";
        xSelector += ($("#isUseInputYosan").val() === "1" || $("#isAspit").val() === "1") ? ",#commandGotoTff150" : "";
        $(xSelector).removeClass("display-none");
    }

    //セレクトボックス初期化処理（処理待ち画像の非表示化は店舗チェンジイベントに任せる。）
    $("#tenpoPkey").empty();
    dfd_tenpoPkey()
        .done(function () {
            //Tff160(経費売上予算入力)からポップアップ表示の場合、自動検索実行
            asChangeTenpoPkey($("#requestFromTff160").val() === "1");
        })
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            aspit.closeLoadingWait();
        });
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "売上予算シミュレータ"))) {
            return false;
        }
    } else {
        if (isUpdated && $("#requestFromTff160").val() === "1") {
            //ポップアップ表示 かつ 更新完了の場合、閉じるボタン押下で親ウィンドウの売上予算に値を反映
            var xUsingUriageYosan = $("#usingUriageYosan").val();
            var xUsingCustomerCount = $("#usingCustomerCount").val();
            window.opener.$("#uriageBudget").val(aspit.numberFormat(xUsingUriageYosan), 0, false).trigger("blur").prop("disabled", true);
            window.opener.$("#hiddenUriageBudget").val(xUsingUriageYosan);
            window.opener.$("#uriageCustomer").val(aspit.numberFormat(xUsingCustomerCount), 0, false).trigger("blur").prop("disabled", true);
            window.opener.$("#hiddenUriageCustomer").val(xUsingCustomerCount);
        }
    }
    return true;
}


/**
 * レイヤを非表示にする前に呼び出される処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @param {number} vLayerLevel レイヤ階層値。１～３。
 * @returns {boolean} レイヤを非表示にする場合true、false時は中断
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    return true;
}

//endregion

//----- 以下、画面固有関数

//region 計算用の関数など

/**
 * カンマ区切り制御を含む端数処理
 * @param vValue {number} 対象値
 * @param vDigit {number} 端数桁数（0:1の位まで有効、1:小数第1位まで有効、2:小数第2位まで有効…、-1:10の位まで有効、-2:100の位まで有効…）
 * @param vNoComma {boolean} カンマ区切り無効のときTrue
 * @param vMethod {number} 端数処理方法（未指定時は四捨五入）
 */
function hasuShoriWithComma(vValue, vDigit, vNoComma, vMethod) {
    vDigit = parseIntRemoveComma(vDigit);
    vMethod = parseIntRemoveComma(vMethod);
    vMethod = [HASU_SHORI_METHOD_FLOOR, HASU_SHORI_METHOD_CEILING].indexOf(vMethod) === -1 ? HASU_SHORI_METHOD_ROUND : vMethod;
    vValue = aspit.calculateHasuByDigit(aspit.removeComma(vValue), vDigit, vMethod);
    return aspit.numberFormat(vValue, vDigit > 0 ? vDigit : 0, vNoComma);
}

/**
 * カンマ除去を含むparseInt（非数値は NaN のまま返す）
 * @param xValue {string} 対象値
 */
function parseIntRemoveComma(xValue) {
    return parseInt(aspit.removeComma(xValue), 10);
}

/**
 * ゼロ除算ではデフォルト値を返却する除算処理
 * @param xNum1 {string} 分母
 * @param xNum2 {string} 分子
 * @param xDefault {number} ゼロ除算のときに返すデフォルト値（未指定、または非数値のとき規定値：0）
 */
function divideSafeZero(xNum1, xNum2, xDefault) {
    if (isNaN(xDefault)) {
        xDefault = 0;
    }
    //事前にカンマ除去
    xNum1 = parseFloat(aspit.removeComma(xNum1));
    xNum2 = parseFloat(aspit.removeComma(xNum2));
    if (xNum2 === 0) {
        return xDefault;
    } else {
        return xNum1 / xNum2;
    }
}

//endregion

//region index用の関数（検索条件画面）

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param {string} vMessage 指定メッセージ
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

/**
 * 実績参照期間のラベル表示を変更する。
 */
function asChangeTargetGetsudo() {
    var xLabel;
    var $xTargetGetsudoRange = $("#targetGetsudoRange");
    var xYosanCalculateYM = $("#requestFromTff160").val() === "1" ? $("#yosanCalculateYM").val() : aspit.getNengetsuByPrefix("yosanCalculateYM");
    var xFromMoment = moment(xYosanCalculateYM, "YYYY/MM").add("months", -$("#targetGetsudoFrom").val());
    xLabel = xFromMoment.format("YYYY年MM月度");
    var xToMoment = moment(xFromMoment.format("YYYY/MM"), "YYYY/MM").add("months", parseIntRemoveComma($xTargetGetsudoRange.val()) - 1);
    if ($xTargetGetsudoRange.val() - 0 > 1) {
        xLabel += " ～ ";
        xLabel += xToMoment.format("YYYY年MM月度");
    }
    $("#spanTargetGetsudoRange").text(xLabel);
    $("#targetGetsudoFromYM").val(xFromMoment.format("YYYY/MM"));
    $("#targetGetsudoToYM").val(xToMoment.format("YYYY/MM"));
}

//endregion

//region getSearchCriteria用の関数（検索画面）

/**
 * 店舗セレクタ変更時処理。
 * @param {boolean} vShouldSearch 自動検索実行が必要な場合はTrue（未指定時False）
 */
function asChangeTenpoPkey(vShouldSearch) {
    var xMergeData = [];
    var xTenpoPkey = $("#tenpoPkey").val();
    var xShouldSearch = vShouldSearch === true;
    if (xTenpoPkey) {
        xMergeData = [
            {"name": "kigyoCode", "value": parseIntRemoveComma(xTenpoPkey.substr(0, 8))},
            {"name": "tenpoCode", "value": parseIntRemoveComma(xTenpoPkey.substr(8, 4))}
        ];
    }
    as_GetSearchCriteria(aspit.getFormData(null, xMergeData, null), xShouldSearch);
}

/**
 * 検索条件取得処理。
 *
 * @param {object} vData 送信データ配列
 * @param {boolean} vShouldSearch 自動検索実行が必要な場合はTrue
 */
function as_GetSearchCriteria(vData, vShouldSearch) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asChangeTenpoPkey"
        , url: URL_GET_SEARCH_CRITERIA
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                asSetSearchCriteria(json.searchCriteria);
                if (vShouldSearch) {
                    //自動検索実行
                    as_loadMeisai(aspit.getFormData(searchForm, null, null));
                }
            } else {
                asShowMainMessage(json.resultMessage);
                aspit.closeLoadingWait();
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 取得した検索条件を画面にセットする。
 *
 * @param {object} vCriteria    取得した検索条件
 */
function asSetSearchCriteria(vCriteria) {
    if (vCriteria["targetGetsudoFrom"]) {
        //検索条件が保存されていた場合のみ
        $("#targetGetsudoFrom").val(vCriteria["targetGetsudoFrom"]);
        $("#targetGetsudoRange").val(vCriteria["targetGetsudoRange"]);
        $("#outputMonthYosanDirectInput").prop("checked", vCriteria["outputMonthYosanDirectInput"] === "1");
        $("#outputByDayOfWeek").prop("checked", vCriteria["outputByDayOfWeek"] === "1");
        $("#outputByWeekdayAndHoliday").prop("checked", vCriteria["outputByWeekdayAndHoliday"] === "1");
        $("#outputByDate").prop("checked", vCriteria["outputByDate"] === "1");
        $("input[name='viewPersonalCostTable']").val([vCriteria["viewPersonalCostTable"]]);
        $("input[name='personalCostInputType']").val([vCriteria["personalCostInputType"]]);
        $("#hasuShoriDigitKubun").val(vCriteria["hasuShoriDigitKubun"]);
        $("input[name='hasuShoriMethodKubun']").val([vCriteria["hasuShoriMethodKubun"]]);
    }
    $("#targetGetsudoRange,input[name='viewPersonalCostTable']").trigger("change");
    if ($("#requestFromTff160").val() !== "1") {
        aspit.closeLoadingWait();
    }
}

//endregion

//region loadMeisai用の関数（明細画面）

/**
 * loadMeisaiボタン押下時処理。
 */
function asOnClick_loadMeisai() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadMeisai()) {
        return;
    }
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    if ($("#outputMonthYosanDirectInput,#outputByDayOfWeek,#outputByWeekdayAndHoliday,#outputByDate").filter(":checked").length === 0) {
        alert("出力するシミュレータを選択してください。");
        aspit.setFocus($("#outputMonthYosanDirectInput"));
        return false;
    }
    var $xTargetGetsudoRange = $("#targetGetsudoRange");
    if ($("#targetGetsudoFrom").val() - 0 < $xTargetGetsudoRange.val() - 0) {
        alert("実績参照期間（期間）に実績参照期間（開始）以下の数値を入力してください。");
        aspit.setFocus($xTargetGetsudoRange);
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 「当予算を日割で再計算」ボタン押下時処理。
 *
 * @param vIsInitialize {boolean} 初期表示時True
 * ※売上、予算、客数を日数で按分し、その値を元に他の項目も計算する
 */
function asOnClick_recalculateByDayForMonthYosanDirectInput(vIsInitialize) {
    var $xTargetTable = $("#monthYosanDirectInputDataTable");
    var $xGetsudoRow = $xTargetTable.find("tbody:not(.simulator-detail-table) tr");
    var xYosanCalculateDateCount = parseIntRemoveComma($("#yosanCalculateDateCount").val());
    var xUriage = hasuShoriWithComma(divideSafeZero($xGetsudoRow.find("input[name=oldUriage]").val(), xYosanCalculateDateCount), 0, false);
    var xYosan = hasuShoriWithComma(divideSafeZero($xGetsudoRow.find("input[name=oldYosan]").val(), xYosanCalculateDateCount), 0, false);
    var xCustomerCount = hasuShoriWithComma(divideSafeZero($xGetsudoRow.find("input[name=oldCustomerCount]").val(), xYosanCalculateDateCount), 0, false);
    var xRotationRate = hasuShoriWithComma(divideSafeZero(xCustomerCount, $xGetsudoRow.find("input[name=oldSeatCount]").val()), 2, true);
    var xCustomerTanka = hasuShoriWithComma(divideSafeZero(xUriage, xCustomerCount), 0, false);
    var xCompleteRate = hasuShoriWithComma((divideSafeZero(xUriage, xYosan)) * 100, 2, true);
    //セット処理
    var $xTargetRow = $xTargetTable.find("tbody.simulator-detail-table tr");
    $xTargetRow.find("span[data-cell-name=oldUriage]").text(xUriage);
    $xTargetRow.find("input[name=oldUriage]").val(xUriage);
    $xTargetRow.find("span[data-cell-name=oldYosan]").text(xYosan);
    $xTargetRow.find("input[name=oldYosan]").val(xYosan);
    $xTargetRow.find("span[data-cell-name=oldCustomerCount]").text(xCustomerCount);
    $xTargetRow.find("input[name=oldCustomerCount]").val(xCustomerCount);
    $xTargetRow.find("span[data-cell-name=oldRotationRate]").text(xRotationRate);
    $xTargetRow.find("input[name=oldRotationRate]").val(xRotationRate);
    $xTargetRow.find("span[data-cell-name=oldCustomerTanka]").text(xCustomerTanka);
    $xTargetRow.find("input[name=oldCustomerTanka]").val(xCustomerTanka);
    $xTargetRow.find("span[data-cell-name=oldCompleteRate]").text(xCompleteRate);
    $xTargetRow.find("input[name=oldCompleteRate]").val(xCompleteRate);
    //表示値の更新（初期表示時以外）
    if (!vIsInitialize) {
        $("#recalculateKubun").val("2");
        $("#monthYosanDirectInput_detailLabel").text("月予算を日割で再計算");
        //詳細情報テーブルの再計算
        asCalculateGetsudoDetailTableData("monthYosanDirectInputDataTable", true, false);
    }
}

/**
 * 「当予算を曜日別平均割で再計算」ボタン押下時処理。
 *
 * ※退避しているDBから取得済みのデータをセット
 */
function asOnClick_recalculateByDayOfWeekForMonthYosanDirectInput() {
    var $xTargetTable = $("#monthYosanDirectInputDataTable");
    $xTargetTable.find("tbody.simulator-detail-table tr").each(function () {
        var xTemp;
        xTemp = hasuShoriWithComma($(this).find("input[name=workUriage]").val(), 0, false);
        $(this).find("span[data-cell-name=oldUriage]").text(xTemp);
        $(this).find("input[name=oldUriage]").val(xTemp);
        xTemp = hasuShoriWithComma($(this).find("input[name=workYosan]").val(), 0, false);
        $(this).find("span[data-cell-name=oldYosan]").text(xTemp);
        $(this).find("input[name=oldYosan]").val(xTemp);
        xTemp = hasuShoriWithComma($(this).find("input[name=workCustomerCount]").val(), 0, false);
        $(this).find("span[data-cell-name=oldCustomerCount]").text(xTemp);
        $(this).find("input[name=oldCustomerCount]").val(xTemp);
        xTemp = hasuShoriWithComma($(this).find("input[name=workRotationRate]").val(), 2, true);
        $(this).find("span[data-cell-name=oldRotationRate]").text(xTemp);
        $(this).find("input[name=oldRotationRate]").val(xTemp);
        xTemp = hasuShoriWithComma($(this).find("input[name=workCustomerTanka]").val(), 0, false);
        $(this).find("span[data-cell-name=oldCustomerTanka]").text(xTemp);
        $(this).find("input[name=oldCustomerTanka]").val(xTemp);
        xTemp = hasuShoriWithComma($(this).find("input[name=workCompleteRate]").val(), 2, true);
        $(this).find("span[data-cell-name=oldCompleteRate]").text(xTemp);
        $(this).find("input[name=oldCompleteRate]").val(xTemp);
    });
    //表示値の更新
    $("#recalculateKubun").val("1");
    $("#monthYosanDirectInput_detailLabel").text("月予算を曜日別平均割で再計算");
    //詳細情報テーブルの再計算
    asCalculateGetsudoDetailTableData("monthYosanDirectInputDataTable", true, false);
}

/**
 * 「曜日別に割り振り」・「平日週末別に割り振り」ボタン押下時処理。
 *
 *  @param {string} vSuffix hidden要素のname属性のサフィックス（ByDayOfWeek or ByWeekdayAndHoliday）
 */
function asOnClick_recalculateForDate(vSuffix) {
    var $xTargetRow = $("#dateDataTable").find("tbody.simulator-detail-table tr");
    var isDayOfWeek = vSuffix === "ByDayOfWeek";
    var xCodeList = isDayOfWeek ? [1, 2, 3, 4, 5, 6, 7] : [1, 2, 3, 4];
    xCodeList.forEach(function (code) {
        var xRowSelector = "." + (isDayOfWeek ? "day-of-week-" : "weekday-and-holiday-") + code;
        var xTemp;
        var $xFirstRow = $(xRowSelector + ":first");
        var $xRow = $(xRowSelector);
        if ($xFirstRow.length > 0) {
            xTemp = hasuShoriWithComma($xFirstRow.find("input[name=oldUriage" + vSuffix + "]").val(), 0, false);
            $xRow.find("span[data-cell-name=oldUriage]").text(xTemp);
            $xRow.find("input[name=oldUriage]").val(xTemp);
            xTemp = hasuShoriWithComma($xFirstRow.find("input[name=oldYosan" + vSuffix + "]").val(), 0, false);
            $xRow.find("span[data-cell-name=oldYosan]").text(xTemp);
            $xRow.find("input[name=oldYosan]").val(xTemp);
            xTemp = hasuShoriWithComma($xFirstRow.find("input[name=oldCustomerCount" + vSuffix + "]").val(), 0, false);
            $xRow.find("span[data-cell-name=oldCustomerCount]").text(xTemp);
            $xRow.find("input[name=oldCustomerCount]").val(xTemp);
            xTemp = hasuShoriWithComma($xFirstRow.find("input[name=oldRotationRate" + vSuffix + "]").val(), 2, true);
            $xRow.find("span[data-cell-name=oldRotationRate]").text(xTemp);
            $xRow.find("input[name=oldRotationRate]").val(xTemp);
            xTemp = hasuShoriWithComma($xFirstRow.find("input[name=oldCustomerTanka" + vSuffix + "]").val(), 0, false);
            $xRow.find("span[data-cell-name=oldCustomerTanka]").text(xTemp);
            $xRow.find("input[name=oldCustomerTanka]").val(xTemp);
            xTemp = hasuShoriWithComma($xFirstRow.find("input[name=oldCompleteRate" + vSuffix + "]").val(), 2, true);
            $xRow.find("span[data-cell-name=oldCompleteRate]").text(xTemp);
            $xRow.find("input[name=oldCompleteRate]").val(xTemp);
        }
    });
    //日別割り振り区分の更新
    $("#divideKubun").val(isDayOfWeek ? "1" : "2");
    //表示値の更新
    $("#date_detailLabel,#date_detailLabelFixed").text(isDayOfWeek ? "曜日別に割り振り" : "平日・週末別に割り振り");
    $xTargetRow.each(function () {
        //入力値を過去実績で上書きして、各行再計算を行う
        var $xCustomerCount = $(this).find("input[name=yosanCustomerCount]");
        var $xUriageYosan = $(this).find("input[name=yosanUriageYosan]");
        $xCustomerCount.val(hasuShoriWithComma($(this).find("input[name=oldCustomerCount]").val(), 0, false));
        $xUriageYosan.val(hasuShoriWithComma($(this).find("input[name=oldUriage]").val(), 0, false));
        asCalculateYosan($xCustomerCount);
        asCalculateYosan($xUriageYosan);
    });
    //入力した予算情報を詳細情報テーブルに反映
    asCalculateGetsudoDetailTableData("dateDataTable", false, false);
    //黄色背景表示制御
    asCheckDifferent("dateDataTable", false);
}

/**
 * 三角形開閉ボタン押下時処理。
 *
 * @param {Object} $vThisObject       押下したボタン要素
 */
function asOnClick_DetailTableToggleButton($vThisObject) {
    var xPrefix = $vThisObject.parent().data("prefix");

    var $xTarget;
    if ($vThisObject.parent().data("isFixed")) {
        $xTarget = $($vThisObject.parent().data("targetTableId")).children("thead.simulator-detail-table, tbody.simulator-detail-table");
    } else {
        $xTarget = $vThisObject.parents("table").children("thead.simulator-detail-table, tbody.simulator-detail-table");
    }

    if ($vThisObject.hasClass("toggle-triangle-icon-on")) {
        $("#" + xPrefix + "_on").addClass("display-none");
        $("#" + xPrefix + "_off").removeClass("display-none");
        if ($vThisObject.parent().data("isFixed")) {
            $("#" + xPrefix + "_fixed_on").addClass("display-none");
            $("#" + xPrefix + "_fixed_off").removeClass("display-none");
        }
        $xTarget.addClass("display-none");
    } else {
        $("#" + xPrefix + "_on").removeClass("display-none");
        $("#" + xPrefix + "_off").addClass("display-none");
        if ($vThisObject.parent().data("isFixed")) {
            $("#" + xPrefix + "_fixed_on").removeClass("display-none");
            $("#" + xPrefix + "_fixed_off").addClass("display-none");
        }
        $xTarget.removeClass("display-none");
    }
}

/**
 * 入力項目ラジオボタン変更時処理。
 *
 * @param {Object} $vThisObject       押下したボタン要素
 */
function asOnChange_InputTypeRadioButton($vThisObject) {
    var xInputType = $("input[name=" + $vThisObject.prop("name") + "]:checked").val();
    var $xTemp = $vThisObject.parents("table").find("tbody tr td div");
    var $xInputCustomerCount = $xTemp.filter(".input-customer-count");
    var $xLabelCustomerCount = $xTemp.filter(".label-customer-count");
    var $xInputCustomerTanka = $xTemp.filter(".input-customer-tanka");
    var $xLabelCustomerTanka = $xTemp.filter(".label-customer-tanka");
    var $xInputKingaku = $xTemp.filter(".input-kingaku");
    var $xLabelKingaku = $xTemp.filter(".label-kingaku");
    switch (xInputType) {
        case "1":
            $xInputCustomerCount.removeClass("display-none");
            $xLabelCustomerCount.addClass("display-none");
            $xInputCustomerTanka.addClass("display-none");
            $xLabelCustomerTanka.removeClass("display-none");
            $xInputKingaku.removeClass("display-none");
            $xLabelKingaku.addClass("display-none");
            break;
        case "2":
            $xInputCustomerCount.addClass("display-none");
            $xLabelCustomerCount.removeClass("display-none");
            $xInputCustomerTanka.removeClass("display-none");
            $xLabelCustomerTanka.addClass("display-none");
            $xInputKingaku.removeClass("display-none");
            $xLabelKingaku.addClass("display-none");
            break;
        default:
            $xInputCustomerCount.removeClass("display-none");
            $xLabelCustomerCount.addClass("display-none");
            $xInputCustomerTanka.removeClass("display-none");
            $xLabelCustomerTanka.addClass("display-none");
            $xInputKingaku.addClass("display-none");
            $xLabelKingaku.removeClass("display-none");
    }
}

/**
 * シミュレータ採用ボタン押下時処理。
 *
 * @param {Object} $vThisObject       押下したボタン要素
 */
function asOnClick_usingSimulatorButton($vThisObject) {
    var $xUsingSimulatorName = $("#usingSimulatorName");
    var xCurrentSimulatorTableId = "#" + $xUsingSimulatorName.val() + "DataTable";
    var xNewSimulatorName = $vThisObject.prop("id").replace("Using", "").replace("Fixed", "");
    var xNewSimulatorTableId = "#" + xNewSimulatorName + "DataTable";
    var $xCurrentUsingSimulator = $(xCurrentSimulatorTableId + " thead tr td div.table-title," + xCurrentSimulatorTableId + "Fixed thead tr td div.table-title");
    var $xNewUsingSimulator = $(xNewSimulatorTableId + " thead tr td div.table-title," + xNewSimulatorTableId + "Fixed thead tr td div.table-title");
    $xCurrentUsingSimulator.removeClass("using-simulator");
    $xCurrentUsingSimulator.children("span.using-label").addClass("display-none");
    $xNewUsingSimulator.addClass("using-simulator");
    $xNewUsingSimulator.children("span.using-label").removeClass("display-none");
    $xUsingSimulatorName.val(xNewSimulatorName);
}

/**
 * 明細フォーム入力データを検証・フォーマットして表示データを再計算する。
 *
 * @param {Object} $vThisObject 検証対象jQueryオブジェクト
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function asOnBlur_meisaiInputData($vThisObject) {
    //入力チェック
    if (!validateMeisaiInputData($vThisObject, true)) {
        return false;
    }
    //項目計算処理
    asCalculateYosan($vThisObject);
    //入力した予算情報を詳細(月度)情報テーブルに反映
    asCalculateGetsudoDetailTableData($vThisObject.parents("table").prop("id"), false, false);
}

/**
 * 明細フォーム入力データを検証・フォーマットする。
 *
 * @param $vObject {Object} 検証対象jQueryオブジェクト
 * @param vFocusFlag {boolean} チェックＮＧ時、フォーカス移動が必要ならTrue
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function validateMeisaiInputData($vObject, vFocusFlag) {
    if ($vObject.prop("id") === "simulatorRemarks") {
        //備考（全角500文字以内）
        if (!validateMaxLength($vObject, "備考", 1000, vFocusFlag)) {
            if (vFocusFlag) {
                /**
                 * 半分に分割しながら再帰的に文字列を連結させて制限ギリギリのバイト数の文字列を生成
                 * @param vString1 半分にする文字列
                 * @param vString2 半分にした文字列を連結される文字列
                 */
                var cutMaxLength = function (vString1, vString2) {
                    var xString = vString1.substr(0, Math.ceil(vString1.length / 2));
                    if (xString.length <= 1) {
                        //再帰処理おわり
                        if (aspit.getStringCount(vString2 + xString) > 1000) {
                            //NG⇒最後の文字は連結不可
                            return vString2;
                        } else {
                            //OK⇒最後の文字を連結可能
                            return vString2 + xString;
                        }
                    } else {
                        //再帰処理
                        if (aspit.getStringCount(vString2 + xString) > 1000) {
                            //NG⇒さらに半分にして試す
                            return cutMaxLength(xString, vString2);
                        } else {
                            //OK⇒もう半分を半分にして追加して試す
                            return cutMaxLength(vString1.substr(xString.length, vString1.length - xString.length), vString2 + xString);
                        }
                    }
                };
                $vObject.val(cutMaxLength($vObject.val(), ""));
            }
            return false;
        }
    } else {
        $vObject.val(aspit.removeComma($vObject.val()));
        var xItemName = $vObject.data("itemName");
        var xIntDigit = $vObject.data("intDigit");
        var xDecDigit = $vObject.data("decDigit");
        var xMinValue = $vObject.data("notMinus") - 0 === 1 ? 0 : undefined;
        var xNoComma = xDecDigit - 0 > 0;
        //備考以外は入力必須
        if (!validateNotEmpty($vObject, xItemName, vFocusFlag)) {
            if (vFocusFlag) {
                $vObject.val("0");
            }
            return false;
        }
        //桁数チェック
        if (!validateNumeric($vObject, xItemName, xIntDigit, xDecDigit, xMinValue, vFocusFlag)) {
            if (vFocusFlag) {
                $vObject.val("0");
            }
            return false;
        }
        //数値フォーマット（～～率のみ小数表示があるのでカンマ不要）
        $vObject.val(aspit.numberFormat($vObject.val(), xDecDigit, xNoComma));
    }

    //チェックOK
    return true;
}

/**
 * 指定されたテキスト要素の最大長チェックを行う。
 * ※警告メッセージを個別のものとするため、共通の実装をもとに入力チェック個別実装
 *
 * aspit.validateMaxLength($target, name, maxLength[, rule])
 *
 * @param {object} $vTarget   判定対象のテキスト要素。
 * @param {string} vName      判定対象の名称。
 * @param {number} vMaxLength 最大長（※全角文字を2文字で数える）。
 * @param {boolean} vFocusFlag チェックＮＧ時、フォーカス移動が必要ならTrue
 * @returns {boolean} 妥当な場合true
 */
function validateMaxLength($vTarget, vName, vMaxLength, vFocusFlag) {
    var value = aspit.convertByRule($vTarget.val());
    $vTarget.val(value);
    if (value === "") {
        return true;
    }
    if (!aspit.isValidMaxLength(value, vMaxLength)) {
        alert("備考に500文字以上入力されているため、501文字目以降は切り取られて更新されます。");
        aspit.setFocus($vTarget);
        return false;
    }
    //OK
    return true;
}

/**
 * 指定されたテキスト要素の入力有無判定を行う。
 * ※フォーカス移動が必要無い場合もあるので、共通の実装をもとに入力チェック個別実装
 *
 * @param {object} $vTarget 判定対象のテキスト要素。
 * @param {string} vName    判定対象の名称。
 * @param {boolean} vFocusFlag チェックＮＧ時、フォーカス移動が必要ならTrue
 * @returns {boolean} 妥当な場合true
 */
function validateNotEmpty($vTarget, vName, vFocusFlag) {
    var value = aspit.convertByRule($vTarget.val());
    $vTarget.val(value);
    if (!aspit.notEmpty(value)) {
        alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, vName));
        if (vFocusFlag) {
            aspit.setFocus($vTarget);
        }
        return false;
    }
    //OK
    return true;
}

/**
 * 指定されたテキスト要素の数値判定+桁数判定を行う。
 * ※フォーカス移動が必要無い場合もあるので、共通の実装をもとに入力チェック個別実装
 *
 * @param {object} $vTarget    判定対象のテキスト要素。
 * @param {string} vName       判定対象の名称。
 * @param {number} vIntDigit   整数部桁数。
 * @param {number} vDecDigit   小数部桁数。
 * @param {number} vMinValue   最小値。
 * @param {boolean} vFocusFlag チェックＮＧ時、フォーカス移動が必要ならTrue
 * @returns {boolean} 妥当な場合true
 */
function validateNumeric($vTarget, vName, vIntDigit, vDecDigit, vMinValue, vFocusFlag) {
    var value = $vTarget.val();
    var xSetFocus = function () {
        if (vFocusFlag) {
            aspit.setFocus($vTarget);
        }
    };
    if (value === "") {
        return true;
    }
    if (!aspit.isValidNumeric(value)) {
        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, vName));
        xSetFocus();
        return false;
    }
    var numericData = aspit.getNumericData(value);
    $vTarget.val(numericData["value"]);
    if (typeof vIntDigit === "number" && isFinite(vIntDigit)) {
        if (numericData["intDigit"] > vIntDigit) {
            //整数部桁数オーバー
            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_DIGIT, vName, vIntDigit));
            xSetFocus();
            return false;
        }
    }
    vDecDigit = (typeof vDecDigit === "number" && isFinite(vDecDigit)) ? vDecDigit : 0;
    if (numericData["decDigit"] > vDecDigit) {
        //小数部桁数オーバー
        if (vDecDigit === 0) {
            alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_DECIMAL, vName));
        } else {
            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_DEC_DIGIT, vName, vDecDigit));
        }
        xSetFocus();
        return false;
    }
    if (typeof vMinValue === "number" && isFinite(vMinValue)) {
        if (value - 0 < vMinValue) {
            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, vName, vMinValue));
            xSetFocus();
            return false;
        }
    }
    //OK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param {Object} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisai(vData) {
    isUpdated = false;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateSimulatorData,#commandUpdateYosan").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadMeisai"
        , url: URL_LOAD_MEISAI
        , data: vData
        , success: as_loadMeisai_success
        , error: as_loadMeisai_error
        , complete: as_loadMeisai_complete
    });
}

/**
 * as_loadMeisaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisai").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            //予算承認ステータスによる表示制御
            var $xToggleByShoninStatus = $("#commandUpdateSimulatorData,#commandUpdateYosan");
            if ($("#yosanShoninStatus").val() === "2") {
                //承認済
                $xToggleByShoninStatus.addClass("display-none");
            } else {
                //未承認
                if ($("#isUseInputYosan").val() === "1" && $("#isAspit").val() !== "1") {
                    //経費売上予算入力使用ユーザ かつ 管理者ユーザでない場合、予算確定コマンドボタンは非表示のまま
                    $("#commandUpdateSimulatorData").removeClass("display-none");
                } else {
                    $xToggleByShoninStatus.removeClass("display-none");
                }
            }
            if ($("#isConfirmed").val() === "1") {
                //予算確定済みの場合、一時保存ボタンは非表示
                $("#commandUpdateSimulatorData").addClass("display-none");
            }
            //三角形開閉ボタンの表示制御
            $("table.detail-table .toggle-triangle-icon-on").removeClass("display-none");
            //入力項目の表示制御
            $("input.radio-input-type").each(function () {
                asOnChange_InputTypeRadioButton($(this));
            });
            //月予算直接入力の再計算区分に応じて実績を再表示
            if ($("#recalculateKubun").val() === "2") {
                asOnClick_recalculateByDayForMonthYosanDirectInput(true);
            }
            //シミュレータごとに表示値の計算、反映
            ["monthYosanDirectInputDataTable", "dayOfWeekDataTable", "weekdayAndHolidayDataTable", "dateDataTable"].forEach(function (tableId) {
                var $xTable = $("#" + tableId);
                if ($xTable.length > 0) {
                    var xSimulatorName = tableId.replace("DataTable", "");
                    if ($("#isDifferentHasuShoriCriteria").val() === "1" || $("#" + xSimulatorName + "_exists").val() !== "1") {
                        //前回検索から端数処理方法が変更されている、またはシミュレータ結果が存在しない場合、実績から表示値を計算する。
                        $xTable.find("tbody tr").each(function () {
                            var $xTemp;
                            if (tableId === "dateDataTable") {
                                $xTemp = $(this).find("input[name=yosanCustomerCount],input[name=yosanUriageYosan]");
                            } else {
                                $xTemp = $(this).find("input[name=yosanCustomerCountGrowRate],input[name=yosanCustomerTankaSubtract],input[name=yosanYosanGrowRate]");
                            }
                            $xTemp.each(function () {
                                asCalculateYosan($(this));
                            });
                        });
                        //入力した予算情報を詳細(月度)情報テーブルに反映
                        asCalculateGetsudoDetailTableData(tableId, true, false);
                    } else {
                        //シミュレータ結果が存在する場合、表示値はそのままで計算値との比較を行い、差があれば黄色背景表示とする。
                        asCheckDifferent(tableId, true);
                        //人件費率概算入力表の合計欄のみ計算が必要
                        asCalculatePersonalCost($("#personalCost_personalCount_1"));
                        //シミュレータの人件費率のみ再計算
                        asCalculateGetsudoDetailTableData(tableId, false, true);
                    }
                }
            });
            //データ入力中のタイムアウト防止のため、requestCycleTimeに設定した周期で裏で空のリクエストを送信する。
            asSendDummyRequest();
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
 * 表示値と計算値を比較し、差があれば黄色背景表示、無ければ通常背景表示とする。
 * @param {string} vTableId 処理対象テーブルID
 * @param {boolean} vIsInitialize 明細初期表示時の場合True
 */
function asCheckDifferent(vTableId, vIsInitialize) {
    var xCalculateValue;    //過去実績平均をもとに計算した値
    var xSimulatorValue;    //DBに保存されたシミュレータ結果の値
    var xIsDate = vTableId === "dateDataTable";

    /**
     * 各差異チェック用関数
     * @param {Object} $vThisObject
     * @return {boolean} 差異ありの場合True
     */
        //回転率の差異チェック（客数から回転率、または回転率から客数の計算結果どちらかで差異が無ければＯＫ）
    var checkDifferentRotationRate = function ($vThisObject) {
            var xCustomerCountByDay = parseFloat($vThisObject.find("input[name=customerCount]").val());
            var xOldSeatCount = parseIntRemoveComma($vThisObject.find("input[name=oldSeatCount]").val());
            xCalculateValue = hasuShoriWithComma(divideSafeZero(xCustomerCountByDay, xOldSeatCount), 2, true);
            xSimulatorValue = $vThisObject.find("input[name=rotationRate]").val();
            var xIsDifferent = parseFloat(xCalculateValue) !== parseFloat(xSimulatorValue);
            if (xIsDifferent) {
                xCalculateValue = hasuShoriWithComma(xOldSeatCount * parseFloat($vThisObject.find("input[name=rotationRate]").val()), 0, true);
                xSimulatorValue = $vThisObject.find("input[name=customerCount]").val();
                xIsDifferent = parseIntRemoveComma(xCalculateValue) !== parseIntRemoveComma(xSimulatorValue);
            }
            if (xIsDifferent) {
                $vThisObject.find("input[name=rotationRate]").parents("td").addClass("cell-color-different");
            } else {
                $vThisObject.find("input[name=rotationRate]").parents("td").removeClass("cell-color-different");
            }
            return xIsDifferent;
        };
    //客数の差異チェック（客数から客数伸び率、または客数伸び率から客数の計算結果どちらかで差異が無ければＯＫ）
    var checkDifferentCustomerCount = function ($vThisObject) {
        var xCustomerCount = parseIntRemoveComma($vThisObject.find("input[name=customerCount]").val());
        var xOldCustomerCount = parseIntRemoveComma($vThisObject.find("input[name=oldCustomerCount]").val());
        var xIsDifferent = false;
        if (xOldCustomerCount !== 0) {
            xCalculateValue = hasuShoriWithComma((divideSafeZero(xCustomerCount, xOldCustomerCount, 1) - 1) * 100, 1, true);
            xSimulatorValue = $vThisObject.find("input[name=customerCountGrowRate]").val();
            xIsDifferent = parseFloat(xCalculateValue) !== parseFloat(xSimulatorValue);
            if (xIsDifferent) {
                xCalculateValue = hasuShoriWithComma(xOldCustomerCount * (100 + parseFloat($vThisObject.find("input[name=customerCountGrowRate]").val())) / 100, 0, true);
                xSimulatorValue = xCustomerCount;
                xIsDifferent = parseIntRemoveComma(xCalculateValue) !== parseIntRemoveComma(xSimulatorValue);
            }
        }
        if (xIsDifferent) {
            $vThisObject.find("input[name=customerCount]").parents("td").addClass("cell-color-different");
        } else {
            $vThisObject.find("input[name=customerCount]").parents("td").removeClass("cell-color-different");
        }
        return xIsDifferent;
    };
    //客単価の差異チェック
    var checkDifferentCustomerTanka = function ($vThisObject, vIsGetsudo) {
        var xCustomerTankaSubtract = parseIntRemoveComma($vThisObject.find("input[name=customerTankaSubtract]").val());
        var xOldCustomerTanka = parseIntRemoveComma($vThisObject.find("input[name=oldCustomerTanka]").val());
        xCalculateValue = xOldCustomerTanka + xCustomerTankaSubtract;
        xSimulatorValue = $vThisObject.find("input[name=customerTanka]").val();
        var xIsDifferent = parseIntRemoveComma(xCalculateValue) !== parseIntRemoveComma(xSimulatorValue);
        if (xIsDifferent) {
            $vThisObject.find("input[name=customerTanka]").parents("td").addClass("cell-color-different");
            if (xIsDate && vIsGetsudo) {
                $("#dateDataTableFixed").find("span[data-cell-name=yosanCustomerTanka]").parents("td").addClass("cell-color-different");
            }
        } else {
            $vThisObject.find("input[name=customerTanka]").parents("td").removeClass("cell-color-different");
            if (xIsDate && vIsGetsudo) {
                $("#dateDataTableFixed").find("span[data-cell-name=yosanCustomerTanka]").parents("td").removeClass("cell-color-different");
            }
        }
        return xIsDifferent;
    };
    //売上予算の差異チェック（売上予算から予算伸び率、または予算伸び率から売上予算の計算結果どちらかで差異が無ければＯＫ）
    var checkDifferentUriageYosan = function ($vThisObject) {
        var xUriageYosan = parseIntRemoveComma($vThisObject.find("input[name=uriageYosan]").val());
        var xOldUriage = parseIntRemoveComma($vThisObject.find("input[name=oldUriage]").val());
        var xIsDifferent = false;
        if (xOldUriage !== 0) {
            xCalculateValue = hasuShoriWithComma((divideSafeZero(xUriageYosan, xOldUriage, 1) - 1) * 100, 1, true);
            xSimulatorValue = $vThisObject.find("input[name=yosanGrowRate]").val();
            xIsDifferent = parseFloat(xCalculateValue) !== parseFloat(xSimulatorValue);
            if (xIsDifferent) {
                xCalculateValue = hasuShoriWithComma(xOldUriage * (100 + parseFloat(xSimulatorValue)) / 100, 0, true);
                xSimulatorValue = xUriageYosan;
                xIsDifferent = parseFloat(xCalculateValue) !== parseFloat(xSimulatorValue);
            }
        }
        if (xIsDifferent) {
            $vThisObject.find("input[name=uriageYosan]").parents("td").addClass("cell-color-different");
        } else {
            $vThisObject.find("input[name=uriageYosan]").parents("td").removeClass("cell-color-different");
        }
        return xIsDifferent;
    };

    // ■詳細テーブル■
    var xIsDifferentRotationRate = false;
    var xIsDifferentCustomerCount = false;
    var xIsDifferentUriageYosan = false;
    $("#" + vTableId + " tbody.simulator-detail-table tr").each(function () {
        //構成比の差異チェック
        var xGetsudoUriageYosan = parseIntRemoveComma($("#" + vTableId + " tbody:not(.simulator-detail-table) tr").find("input[name=uriageYosan]").val());
        var xDetailUriageYosan = parseIntRemoveComma($(this).find("input[name=uriageYosan]").val()) * (xIsDate ? 1 : parseIntRemoveComma($(this).find("input[name=dateCount]").val()));
        xCalculateValue = hasuShoriWithComma(divideSafeZero(xDetailUriageYosan, xGetsudoUriageYosan) * 100, 1, true);
        xSimulatorValue = $(this).find("input[name=ratio]").val();
        if (parseFloat(xCalculateValue) !== parseFloat(xSimulatorValue)) {
            $(this).find("input[name=ratio]").parents("td").addClass("cell-color-different");
        } else {
            $(this).find("input[name=ratio]").parents("td").removeClass("cell-color-different");
        }
        //回転率の差異チェック
        if (checkDifferentRotationRate($(this))) {
            xIsDifferentRotationRate = true;
        }
        //客数の差異チェック
        if (checkDifferentCustomerCount($(this))) {
            xIsDifferentCustomerCount = true;
        }
        //客単価の差異チェック
        checkDifferentCustomerTanka($(this), false);
        //売上予算の差異チェック
        if (checkDifferentUriageYosan($(this))) {
            xIsDifferentUriageYosan = true;
        }
    });

    // ■月度テーブル（詳細テーブルに黄色背景表示のある列を黄色背景表示とする）■
    $("#" + vTableId + " tbody:not(.simulator-detail-table) tr").each(function () {
        var xIsDate = vTableId === "dateDataTable";
        //回転率の差異チェック
        if (xIsDifferentRotationRate) {
            $(this).find("input[name=rotationRate]").parents("td").addClass("cell-color-different");
            if (xIsDate) {
                $("#dateDataTableFixed").find("span[data-cell-name=yosanRotationRate]").parents("td").addClass("cell-color-different");
            }
        } else {
            $(this).find("input[name=rotationRate]").parents("td").removeClass("cell-color-different");
            if (xIsDate) {
                $("#dateDataTableFixed").find("span[data-cell-name=yosanRotationRate]").parents("td").removeClass("cell-color-different");
            }
        }
        //客数の差異チェック
        if (xIsDifferentCustomerCount) {
            $(this).find("input[name=customerCount]").parents("td").addClass("cell-color-different");
            if (xIsDate) {
                $("#dateDataTableFixed").find("span[data-cell-name=yosanCustomerCount]").parents("td").addClass("cell-color-different");
            }
        } else {
            $(this).find("input[name=customerCount]").parents("td").removeClass("cell-color-different");
            if (xIsDate) {
                $("#dateDataTableFixed").find("span[data-cell-name=yosanCustomerCount]").parents("td").removeClass("cell-color-different");
            }
        }
        //客単価の差異チェック
        checkDifferentCustomerTanka($(this), true);
        //売上予算の差異チェック
        if (xIsDifferentUriageYosan) {
            $(this).find("input[name=uriageYosan]").parents("td").addClass("cell-color-different");
            if (xIsDate) {
                $("#dateDataTableFixed").find("span[data-cell-name=yosanUriageYosan]").parents("td").addClass("cell-color-different");
            }
        } else {
            $(this).find("input[name=uriageYosan]").parents("td").removeClass("cell-color-different");
            if (xIsDate) {
                $("#dateDataTableFixed").find("span[data-cell-name=yosanUriageYosan]").parents("td").removeClass("cell-color-different");
            }
        }
    });

    //初期表示時のみ、凡例の表示制御（非表示→表示のみ）
    if (vIsInitialize && $("#" + vTableId).find(".cell-color-different").length > 0) {
        var simulatorName = vTableId.replace("DataTable", "");
        $("#" + simulatorName + "_cellColorInformationContainer").removeClass("display-none");
    }
}

/**
 * セッションタイムアウト防止のため空のリクエストを送信する。
 */
function asSendDummyRequest() {
    setTimeout(function () {
        if ($("#resultContainer").is(":visible")) {
            if (shouldSendDummyRequest) {
                //前回のダミーリクエスト以降明細入力あり かつ 明細表示中であればAjax呼び出し
                aspit.ajaxJSON({
                    name: "asSendDummyRequest"
                    , url: URL_LOAD_DUMMY_REQUEST
                    , data: aspit.getFormData(null, null, null)
                    , success: function () {
                        //何もしない
                    }
                    , error: function () {
                        //何もしない
                    }
                });
                shouldSendDummyRequest = false;
            }
            //明細表示中である限り繰り返し処理
            asSendDummyRequest();
        }
    }, requestCycleTime * 60 * 1000);
}

/**
 * 各予算項目の計算処理。
 *
 * @param $vObject {Object} 値が変更されたinput要素
 *
 * ※各項目のname属性は、同じ行内では一意に定まる。（tr要素内ではname属性による要素の特定が可能）
 */
function asCalculateYosan($vObject) {
    //計算・ラベル更新
    switch ($vObject.prop("name")) {
        case "yosanCustomerCountGrowRate":
            //変更項目：客数伸び率
            asCalculateCustomerCountByGrowRate($vObject);       //客数（実績.客数 * 予算.客数伸び率）
            asCalculateRotationRate($vObject);                  //回転率（予算.客数 / 実績.席数）
            break;
        case "yosanCustomerCount":
            //変更項目：客数
            asCalculateCustomerCountGrowRate($vObject);         //客数伸び率（予算.客数 / 実績.客数）
            asCalculateRotationRate($vObject);                  //回転率（予算.客数 / 実績.席数）
            break;
        case "yosanRotationRate":
            //変更項目：回転率
            asCalculateCustomerCountByRotationRate($vObject);   //客数（実績.席数 * 予算.回転率）
            asCalculateCustomerCountGrowRate($vObject);         //客数伸び率（予算.客数 / 実績.客数）
            break;
        case "yosanCustomerTankaSubtract":
            //変更項目：客単価加減値
            asCalculateCustomerTanka($vObject);                 //客単価（実績.客単価 * 予算.客単価加減値）
            break;
        case "yosanCustomerTanka":
            //変更項目：客単価
            asCalculateCustomerTankaSubtract($vObject);         //客単価加減値（予算.客単価 - 実績.客単価）
            break;
        case "yosanYosanGrowRate":
            //変更項目：予算伸び率
            asCalculateUriageYosan($vObject);                   //売上予算（実績.売上 * 予算.予算伸び率）
            break;
        case "yosanUriageYosan":
            //変更項目：売上予算（月予算直接入力では事前に入力値を端数処理する必要あり）
            if ($vObject.parents("table").prop("id") === "monthYosanDirectInputDataTable") {
                $vObject.val(hasuShoriWithComma(parseIntRemoveComma($vObject.val()), -$("#hasuShoriDigitKubun").val(), false, $("#hasuShoriMethodKubun").val()));
            }
            asCalculateYosanGrowRate($vObject);                 //予算伸び率（予算.売上予算 / 実績.売上）
            break;
        case "personalCount":
        case "costByHour":
        case "averageTime":
            //人件費概算入力表
            asCalculatePersonalCost($vObject);                  //1日あたりの金額、概算金額の小計、合計
            return;
    }
    //ラベル表示の予算項目を再計算し、表示中の値をhidden値に反映
    asSetHiddenByInput($vObject);
}

/**
 * ラベル表示中の予算項目を再計算した後、表示中のテキストボックス、またはラベルからhidden値を更新する。
 * @param $vObject {Object} 値が変更されたinput要素
 */
function asSetHiddenByInput($vObject) {
    var $xRow = $vObject.parents("tr");
    var $xLabelCustomerTankaSubtract;
    var $xLabelCustomerTanka;
    var $xLabelCustomerCountGrowRate;
    var $xLabelCustomerCount;
    var $xLabelRotationRate;
    var $xLabelYosanGrowRate;
    var $xLabelUriageYosan;
    var $xYosanCustomerCount;
    var $xYosanUriageYosan;
    var $xYosanCustomerTanka;
    var xInputType = $vObject.parents("table").find("input[type=radio].radio-input-type:checked").val();
    if (xInputType === "1" || $vObject.data("date-flag")) {
        //客数と金額
        $xLabelCustomerTankaSubtract = $xRow.find("span[data-cell-name=labelCustomerTankaSubtract]");
        $xLabelCustomerTanka = $xRow.find("span[data-cell-name=labelCustomerTanka]");
        $xYosanCustomerCount = $xRow.find("input[name=yosanCustomerCount]");
        $xYosanUriageYosan = $xRow.find("input[name=yosanUriageYosan]");
        //客数と金額から、客単価のラベル表示値を更新 → 過去実績の客単価から客単価加減値を求める
        var xCustomerTanka = aspit.calculateHasuByDigit(divideSafeZero($xYosanUriageYosan.val(), $xYosanCustomerCount.val()), 0, HASU_SHORI_METHOD_ROUND);
        $xLabelCustomerTanka.text(aspit.numberFormat(xCustomerTanka));
        $xLabelCustomerTankaSubtract.text(hasuShoriWithComma(xCustomerTanka - parseIntRemoveComma($xRow.find("input[name=oldCustomerTanka]").val()), 0, false));
        //hidden値反映
        $xRow.find("input[name=customerCountGrowRate]").val($xRow.find("input[name=yosanCustomerCountGrowRate]").val());
        $xRow.find("input[name=customerCount]").val($xYosanCustomerCount.val());
        $xRow.find("input[name=rotationRate]").val($xRow.find("input[name=yosanRotationRate]").val());
        $xRow.find("input[name=customerTankaSubtract]").val(aspit.trim($xLabelCustomerTankaSubtract.text()));
        $xRow.find("input[name=customerTanka]").val(aspit.trim($xLabelCustomerTanka.text()));
        $xRow.find("input[name=yosanGrowRate]").val($xRow.find("input[name=yosanYosanGrowRate]").val());
        $xRow.find("input[name=uriageYosan]").val($xYosanUriageYosan.val());
        //hidden値から客数と金額のラベル表示値、客単価の入力値を同期
        $xRow.find("span[data-cell-name=labelCustomerCountGrowRate]").text($xRow.find("input[name=customerCountGrowRate]").val());
        $xRow.find("span[data-cell-name=labelCustomerCount]").text($xRow.find("input[name=customerCount]").val());
        $xRow.find("span[data-cell-name=labelRotationRate]").text($xRow.find("input[name=rotationRate]").val());
        $xRow.find("span[data-cell-name=labelYosanGrowRate]").text($xRow.find("input[name=yosanGrowRate]").val());
        $xRow.find("span[data-cell-name=labelUriageYosan]").text($xRow.find("input[name=uriageYosan]").val());
        $xRow.find("input[name=yosanCustomerTankaSubtract]").val(hasuShoriWithComma($xRow.find("input[name=customerTankaSubtract]").val(), 0, false));
        $xRow.find("input[name=yosanCustomerTanka]").val(hasuShoriWithComma($xRow.find("input[name=customerTanka]").val(), 0, false));
    } else if (xInputType === "2") {
        //客単価と金額
        $xLabelCustomerCountGrowRate = $xRow.find("span[data-cell-name=labelCustomerCountGrowRate]");
        $xLabelCustomerCount = $xRow.find("span[data-cell-name=labelCustomerCount]");
        $xLabelRotationRate = $xRow.find("span[data-cell-name=labelRotationRate]");
        $xYosanCustomerTanka = $xRow.find("input[name=yosanCustomerTanka]");
        $xYosanUriageYosan = $xRow.find("input[name=yosanUriageYosan]");
        //客単価と金額から、客数のラベル表示値を更新 → 過去実績の客数から客数伸び率、席数から回転率を求める
        var xCustomerCount = hasuShoriWithComma(divideSafeZero($xYosanUriageYosan.val(), $xYosanCustomerTanka.val()), 0, false);
        var $xOldCustomerCount = $xRow.find("input[name=oldCustomerCount]");
        $xLabelCustomerCount.text(xCustomerCount);
        $xLabelCustomerCountGrowRate.text(hasuShoriWithComma((divideSafeZero(xCustomerCount, $xOldCustomerCount.val(), 1) - 1) * 100, 1, true));
        //回転率の計算では月度情報の項目入力の場合、1日あたりの客数をもとに計算する必要あり
        var xCalculateDateCount = $vObject.data("getsudo-flag") ? parseIntRemoveComma($("#yosanCalculateDateCount").val()) : 1;
        var $xOldSeatCount = $xRow.find("input[name=oldSeatCount]");
        $xLabelRotationRate.text(hasuShoriWithComma(divideSafeZero(xCustomerCount, $xOldSeatCount.val() * xCalculateDateCount), 2, true));
        //hidden値反映
        $xRow.find("input[name=customerCountGrowRate]").val(aspit.trim($xLabelCustomerCountGrowRate.text()));
        $xRow.find("input[name=customerCount]").val(aspit.trim($xLabelCustomerCount.text()));
        $xRow.find("input[name=rotationRate]").val(aspit.trim($xLabelRotationRate.text()));
        $xRow.find("input[name=customerTankaSubtract]").val($xRow.find("input[name=yosanCustomerTankaSubtract]").val());
        $xRow.find("input[name=customerTanka]").val($xYosanCustomerTanka.val());
        $xRow.find("input[name=yosanGrowRate]").val($xRow.find("input[name=yosanYosanGrowRate]").val());
        $xRow.find("input[name=uriageYosan]").val($xYosanUriageYosan.val());
        //hidden値から客単価と金額のラベル表示値、客数の入力値を同期
        $xRow.find("span[data-cell-name=labelCustomerTankaSubtract]").text($xRow.find("input[name=customerTankaSubtract]").val());
        $xRow.find("span[data-cell-name=labelCustomerTanka]").text($xRow.find("input[name=customerTanka]").val());
        $xRow.find("span[data-cell-name=labelYosanGrowRate]").text($xRow.find("input[name=yosanGrowRate]").val());
        $xRow.find("span[data-cell-name=labelUriageYosan]").text($xRow.find("input[name=uriageYosan]").val());
        $xRow.find("input[name=yosanCustomerCountGrowRate]").val(hasuShoriWithComma($xRow.find("input[name=customerCountGrowRate]").val(), 1, true));
        $xRow.find("input[name=yosanCustomerCount]").val(hasuShoriWithComma($xRow.find("input[name=customerCount]").val(), 0, false));
        $xRow.find("input[name=yosanRotationRate]").val(hasuShoriWithComma($xRow.find("input[name=rotationRate]").val(), 2, true));
    } else {
        //客数と客単価
        $xLabelYosanGrowRate = $xRow.find("span[data-cell-name=labelYosanGrowRate]");
        $xLabelUriageYosan = $xRow.find("span[data-cell-name=labelUriageYosan]");
        $xYosanCustomerCount = $xRow.find("input[name=yosanCustomerCount]");
        $xYosanCustomerTanka = $xRow.find("input[name=yosanCustomerTanka]");
        //客数と客単価から、売上予算のラベル表示値を更新 → 過去実績の売上から予算伸び率を求める
        var xUriageYosan;
        if ($vObject.parents("table").prop("id") === "monthYosanDirectInputDataTable") {
            xUriageYosan = hasuShoriWithComma(parseIntRemoveComma($xYosanCustomerTanka.val()) * parseIntRemoveComma($xYosanCustomerCount.val()), -$("#hasuShoriDigitKubun").val(), false, $("#hasuShoriMethodKubun").val());
        } else {
            xUriageYosan = hasuShoriWithComma(parseIntRemoveComma($xYosanCustomerTanka.val()) * parseIntRemoveComma($xYosanCustomerCount.val()), 0, false);
        }
        $xLabelUriageYosan.text(xUriageYosan);
        var $xOldUriage = $xRow.find("input[name=oldUriage]");
        $xLabelYosanGrowRate.text(hasuShoriWithComma((divideSafeZero(xUriageYosan, $xOldUriage.val(), 1) - 1) * 100, 1, true));
        //hidden値反映
        $xRow.find("input[name=customerCountGrowRate]").val($xRow.find("input[name=yosanCustomerCountGrowRate]").val());
        $xRow.find("input[name=customerCount]").val($xYosanCustomerCount.val());
        $xRow.find("input[name=rotationRate]").val($xRow.find("input[name=yosanRotationRate]").val());
        $xRow.find("input[name=customerTankaSubtract]").val($xRow.find("input[name=yosanCustomerTankaSubtract]").val());
        $xRow.find("input[name=customerTanka]").val($xYosanCustomerTanka.val());
        $xRow.find("input[name=yosanGrowRate]").val(aspit.trim($xLabelYosanGrowRate.text()));
        $xRow.find("input[name=uriageYosan]").val(aspit.trim($xLabelUriageYosan.text()));
        //hidden値から客数と客単価のラベル表示値、金額の入力値を同期
        $xRow.find("span[data-cell-name=labelCustomerCountGrowRate]").text($xRow.find("input[name=customerCountGrowRate]").val());
        $xRow.find("span[data-cell-name=labelCustomerCount]").text($xRow.find("input[name=customerCount]").val());
        $xRow.find("span[data-cell-name=labelRotationRate]").text($xRow.find("input[name=rotationRate]").val());
        $xRow.find("span[data-cell-name=labelCustomerTankaSubtract]").text($xRow.find("input[name=customerTankaSubtract]").val());
        $xRow.find("span[data-cell-name=labelCustomerTanka]").text($xRow.find("input[name=customerTanka]").val());
        $xRow.find("input[name=yosanYosanGrowRate]").val(hasuShoriWithComma($xRow.find("input[name=yosanGrowRate]").val(), 1, true));
        $xRow.find("input[name=yosanUriageYosan]").val(hasuShoriWithComma($xRow.find("input[name=uriageYosan]").val(), 0, false));
    }
}

/**
 * 詳細(月度)情報テーブル → 月度(詳細)情報テーブルへのデータ反映処理。
 *
 * @param vTargetTableId {string} 処理対象テーブルID
 * @param vForceCalculateFlag {boolean} 月度テーブル→詳細テーブルのデータ反映による再計算を強制的に全て行いたい場合（初期化時など）はTrue
 * @param vOnlyPersonalCostCalculate {boolean} 人件費率計算のみ実施する場合True（結果あり時の初期表示用）
 * ※構成比、人件費率の計算・セットもここで行う。
 */
function asCalculateGetsudoDetailTableData(vTargetTableId, vForceCalculateFlag, vOnlyPersonalCostCalculate) {
    var xIndex;
    var $xTargetTable = $("#" + vTargetTableId);
    var xSimulatorName = vTargetTableId.replace("DataTable", "");
    var xCalculateDateCount = parseIntRemoveComma($("#yosanCalculateDateCount").val());
    var xIsDate = vTargetTableId === "dateDataTable";
    var xVisiblePersonalCostTable = $("#detailArea_personalCost").length > 0;
    var xPersonalCostInputType = $("#personalCostInputType").val();
    switch (vTargetTableId) {
        case "monthYosanDirectInputDataTable":
            //・月度情報 → 詳細情報への反映
            //  ※再計算する詳細情報の項目は、入力した項目とラベル表示中の項目のみ。（残り１項目は値が変化しないため。）
            //月度テーブルの客数伸び率、予算伸び率を詳細テーブルへ反映（客単価は伸び率をもとに求めた客数、予算から算出する）
            var xCustomerCountGrowRate = hasuShoriWithComma($xTargetTable.find("input[name=customerCountGrowRate]").val(), 1, true);
            var xInputType = $("input[name=monthYosanDirectInput_inputType]").filter(":checked").val();
            $xTargetTable.find("tbody.simulator-detail-table tr").each(function () {
                if ($(this).find("span[data-cell-name=yosanCustomerCountGrowRate]").length > 0) {
                    xIndex = $(this).data("index");
                    var $xCustomerCount = $("#monthYosanDirectInput_customerCount_" + xIndex);
                    var $xUriageYosan = $("#monthYosanDirectInput_uriageYosan_" + xIndex);
                    var xYosanCustomerCount = parseIntRemoveComma($xCustomerCount.val());
                    var xYosanUriageYosan = parseIntRemoveComma($xUriageYosan.val());
                    //人件費概算入力表のblurイベントによる起動時、人件費率以外の再計算は不要。
                    if (!vOnlyPersonalCostCalculate && (currentBlurObjectName.indexOf("personalCostTable") === -1 || vForceCalculateFlag)) {
                        //取得値と実績データから残りの項目値の計算
                        if (currentBlurObjectName === "monthYosanDirectInput_yosanCustomerCount" || vForceCalculateFlag ||
                            currentBlurObjectName === "monthYosanDirectInput_yosanCustomerCountGrowRate" ||
                            currentBlurObjectName === "monthYosanDirectInput_yosanRotationRate" || xInputType === "2") {
                            //客数の再計算（客数入力時、または入力項目が「客単価と金額」の場合）
                            xYosanCustomerCount = hasuShoriWithComma(((100 + parseFloat(xCustomerCountGrowRate)) / 100) * parseIntRemoveComma($(this).find("input[name=oldCustomerCount]").val()), 0, false);
                            $(this).find("span[data-cell-name=yosanCustomerCountGrowRate]").text(xCustomerCountGrowRate);
                            $("#monthYosanDirectInput_customerCountGrowRate_" + xIndex).val(xCustomerCountGrowRate);
                            $(this).find("span[data-cell-name=yosanCustomerCount]").text(xYosanCustomerCount);
                            $xCustomerCount.val(xYosanCustomerCount);
                            xTemp = hasuShoriWithComma(divideSafeZero(xYosanCustomerCount, $(this).find("input[name=oldSeatCount]").val()), 2, true);
                            $(this).find("span[data-cell-name=yosanRotationRate]").text(xTemp);
                            $("#monthYosanDirectInput_rotationRate_" + xIndex).val(xTemp);
                        }
                        if (currentBlurObjectName === "monthYosanDirectInput_yosanUriageYosan" || vForceCalculateFlag ||
                            currentBlurObjectName === "monthYosanDirectInput_yosanYosanGrowRate" || xInputType === "3") {
                            //金額の再計算（金額入力時、または入力項目が「客数と客単価」の場合）
                            var xYosanGrowRate;
                            if ($("#recalculateKubun").val() === "1") {
                                //曜日別平均割
                                var xRate = divideSafeZero($(this).find("input[name=oldTotalUriage]").val(), $(this).parents("table").find("tbody:not(.simulator-detail-table)").find("input[name=oldTotalUriage]").val());
                                xYosanUriageYosan = hasuShoriWithComma(divideSafeZero($("#monthYosanDirectInput_yosanUriageYosan").val(), parseIntRemoveComma($("#monthYosanDirectInput_dateCount_" + xIndex).val())) * xRate, 0, false);
                            } else {
                                //日割
                                xYosanUriageYosan = hasuShoriWithComma(divideSafeZero($("#monthYosanDirectInput_yosanUriageYosan").val(), $("#yosanCalculateDateCount").val()), 0, false);
                            }
                            xYosanGrowRate = hasuShoriWithComma((divideSafeZero(xYosanUriageYosan, $(this).find("input[name=oldUriage]").val(), 1) - 1) * 100, 1, true);
                            $(this).find("span[data-cell-name=yosanUriageYosan]").text(xYosanUriageYosan);
                            $xUriageYosan.val(xYosanUriageYosan);
                            $(this).find("span[data-cell-name=yosanYosanGrowRate]").text(xYosanGrowRate);
                            $("#monthYosanDirectInput_yosanGrowRate_" + xIndex).val(xYosanGrowRate);
                        }
                        //客単価の再計算（客単価は常に再計算。差異チェックは詳細テーブルと月度テーブルとでそれぞれ実施。）
                        xTemp = hasuShoriWithComma(divideSafeZero(xYosanUriageYosan, xYosanCustomerCount), 0, false);
                        $(this).find("span[data-cell-name=yosanCustomerTanka]").text(xTemp);
                        $("#monthYosanDirectInput_customerTanka_" + xIndex).val(xTemp);
                        xTemp = hasuShoriWithComma(parseIntRemoveComma(xTemp) - parseIntRemoveComma($(this).find("input[name=oldCustomerTanka]").val()), 0, false);
                        $(this).find("span[data-cell-name=yosanCustomerTankaSubtract]").text(xTemp);
                        $("#monthYosanDirectInput_customerTankaSubtract_" + xIndex).val(xTemp);

                        //構成比
                        var xWorkYosanUriageYosan = parseIntRemoveComma(xYosanUriageYosan) * parseIntRemoveComma($(this).find("input[name=dateCount]").val());
                        xTemp = hasuShoriWithComma(divideSafeZero(xWorkYosanUriageYosan, $("#monthYosanDirectInput_uriageYosan").val()) * 100, 1, true);
                        $(this).find("span[data-cell-name=yosanRatio]").text(xTemp);
                        $("#monthYosanDirectInput_ratio_" + xIndex).val(xTemp);
                    }
                    //人件費率
                    if (xVisiblePersonalCostTable) {
                        if (xPersonalCostInputType === "1") {
                            //人件費入力が曜日別の場合、詳細テーブルの人件費率も表示できる
                            xTemp = hasuShoriWithComma(divideSafeZero($("#personalCost_costByDay_" + $(this).data("index")).val(), xYosanUriageYosan) * 100, 1, true);
                            $("#monthYosanDirectInput_personalCostRate_" + xIndex).val(xTemp);
                            $(this).find("span[data-cell-name=yosanPersonalCostRate]").text(xTemp + "%");
                        }
                    }
                }
            });
            if (xVisiblePersonalCostTable) {
                //月度テーブルの人件費率
                var $monthYosanDirectInput_personalCostRate = $("#monthYosanDirectInput_personalCostRate");
                $monthYosanDirectInput_personalCostRate.val(hasuShoriWithComma(divideSafeZero(aspit.trim($("#totalKingaku").text()), $("#monthYosanDirectInput_yosanUriageYosan").val()) * 100, 1, true));
                $("#monthYosanDirectInputPersonalCostRateLabel").text($monthYosanDirectInput_personalCostRate.val() + "%");
            }
            break;
        case "dayOfWeekDataTable":
        case "weekdayAndHolidayDataTable":
        case "dateDataTable":
            //・詳細情報 → 月度情報への反映
            if (xIsDate) {
                //日別の場合は固定ヘッダの考慮
                $xTargetTable = $("#dateDataTable,#dateDataTableFixed");
            }
            //客数*日数、客単価*客数*日数、売上予算*日数をそれぞれ合算する
            var xTotalCustomerCount = 0;
            var xTotalCustomerTanka = 0;
            var xTotalUriageYosan = 0;
            $xTargetTable.find("tbody.simulator-detail-table tr").each(function () {
                var $xOldDataCount = $(this).find("input[name=dateCount]");
                var xDateCount = $xOldDataCount.length > 0 ? parseIntRemoveComma($xOldDataCount.val()) : 1;
                var xTempCustomerCount = parseIntRemoveComma($(this).find("input[name=customerCount]").val()) * xDateCount;
                var xTempUriageYosan = parseIntRemoveComma($(this).find("input[name=uriageYosan]").val());
                xTotalCustomerCount += xTempCustomerCount;
                xTotalCustomerTanka += parseIntRemoveComma($(this).find("input[name=customerTanka]").val()) * xTempCustomerCount;
                xTotalUriageYosan += xTempUriageYosan * xDateCount;
                //人件費率
                if (xVisiblePersonalCostTable) {
                    switch (vTargetTableId) {
                        case "dayOfWeekDataTable":
                            if (xPersonalCostInputType === "1") {
                                //人件費入力が曜日別の場合、詳細テーブルの人件費率も表示できる
                                xTemp = hasuShoriWithComma(divideSafeZero($("#personalCost_costByDay_" + $(this).data("index")).val(), xTempUriageYosan) * 100, 1, true);
                                $(this).find("input[name=personalCostRate]").val(xTemp);
                                $(this).find("span[data-cell-name=yosanPersonalCostRate]").text(xTemp + "%");
                            }
                            break;
                        case "weekdayAndHolidayDataTable":
                            if (xPersonalCostInputType === "2") {
                                //人件費入力が平日週末別の場合、詳細テーブルの人件費率も表示できる
                                xTemp = hasuShoriWithComma(divideSafeZero($("#personalCost_costByDay_" + $(this).data("index")).val(), xTempUriageYosan) * 100, 1, true);
                                $(this).find("input[name=personalCostRate]").val(xTemp);
                                $(this).find("span[data-cell-name=yosanPersonalCostRate]").text(xTemp + "%");
                            }
                            break;
                        case "dateDataTable":
                            //日別テーブルの場合、人件費入力の種類によらず常に人件費率を表示可能
                            var xDataName = xPersonalCostInputType === "1" ? "dayOfWeek" : "weekdayAndHoliday";
                            xTemp = hasuShoriWithComma(divideSafeZero($("#personalCost_costByDay_" + $(this).data(xDataName)).val(), xTempUriageYosan) * 100, 1, true);
                            $(this).find("input[name=personalCostRate]").val(xTemp);
                            $(this).find("span[data-cell-name=yosanPersonalCostRate]").text(xTemp + "%");
                            break;
                    }
                }
            });
            var $xUriageYosan = $("#" + xSimulatorName + "_uriageYosan");
            if (!vOnlyPersonalCostCalculate) {
                //月度情報の取得
                xTotalCustomerCount = aspit.numberFormat(xTotalCustomerCount, 0, false);
                xTotalUriageYosan = hasuShoriWithComma(xTotalUriageYosan, -$("#hasuShoriDigitKubun").val(), false, $("#hasuShoriMethodKubun").val());
                xTotalCustomerTanka = hasuShoriWithComma(divideSafeZero(xTotalUriageYosan, xTotalCustomerCount), 0, false);
                //計算結果の反映
                var $xGetsudoRow = $xTargetTable.find("tbody:not(.simulator-detail-table) tr");
                var xTemp;
                $("#" + xSimulatorName + "_customerCount").val(xTotalCustomerCount);
                $xGetsudoRow.find("span[data-cell-name=yosanCustomerCount]").text(xTotalCustomerCount);
                $("#" + xSimulatorName + "_customerTanka").val(xTotalCustomerTanka);
                $xGetsudoRow.find("span[data-cell-name=yosanCustomerTanka]").text(xTotalCustomerTanka);
                $xUriageYosan.val(xTotalUriageYosan);
                $xGetsudoRow.find("span[data-cell-name=yosanUriageYosan]").text(xTotalUriageYosan);
                xTemp = hasuShoriWithComma((divideSafeZero(xTotalCustomerCount, $xGetsudoRow.find("input[name=oldCustomerCount]").val(), 1) - 1) * 100, 1, true);
                $("#" + xSimulatorName + "_customerCountGrowRate").val(xTemp);
                $xGetsudoRow.find("span[data-cell-name=yosanCustomerCountGrowRate]").text(xTemp);
                xTemp = hasuShoriWithComma(divideSafeZero(parseIntRemoveComma(xTotalCustomerCount), parseIntRemoveComma($xGetsudoRow.find("input[name=oldSeatCount]").val()) * xCalculateDateCount), 2, true);
                $("#" + xSimulatorName + "_rotationRate").val(xTemp);
                $xGetsudoRow.find("span[data-cell-name=yosanRotationRate]").text(xTemp);
                xTemp = hasuShoriWithComma(parseIntRemoveComma(xTotalCustomerTanka) - parseIntRemoveComma($xGetsudoRow.find("input[name=oldCustomerTanka]").val()), 0, false);
                $("#" + xSimulatorName + "_customerTankaSubtract").val(xTemp);
                $xGetsudoRow.find("span[data-cell-name=yosanCustomerTankaSubtract]").text(xTemp);
                xTemp = hasuShoriWithComma((divideSafeZero(xTotalUriageYosan, parseIntRemoveComma($xGetsudoRow.find("input[name=oldUriage]").val()), 1) - 1) * 100, 1, true);
                $("#" + xSimulatorName + "_yosanGrowRate").val(xTemp);
                $xGetsudoRow.find("span[data-cell-name=yosanYosanGrowRate]").text(xTemp);
                //構成比
                $xTargetTable.find("tbody.simulator-detail-table tr").each(function () {
                    xIndex = $(this).data("index");
                    var xWorkDateCount = xIsDate ? "1" : $(this).find("input[name=dateCount]").val();
                    var xWorkYosanUriageYosan = parseIntRemoveComma(parseIntRemoveComma($(this).find("input[name=uriageYosan]").val())) * xWorkDateCount;
                    xTemp = hasuShoriWithComma(divideSafeZero(xWorkYosanUriageYosan, parseIntRemoveComma($xUriageYosan.val())) * 100, 1, true);
                    $("#" + xSimulatorName + "_ratio_" + xIndex).val(xTemp);
                    $(this).find("span[data-cell-name=yosanRatio]").text(xTemp);
                });
            }
            if (xVisiblePersonalCostTable) {
                //月度テーブルの人件費率
                var $xTargetTable_personalCostRate = $("#" + xSimulatorName + "_personalCostRate");
                $xTargetTable_personalCostRate.val(hasuShoriWithComma(divideSafeZero(aspit.trim($("#totalKingaku").text()), aspit.trim($xUriageYosan.val())) * 100, 1, true));
                $("#" + xSimulatorName + "PersonalCostRateLabel").text($xTargetTable_personalCostRate.val() + "%");
                if (xIsDate) {
                    $("#" + xSimulatorName + "PersonalCostRateLabelFixed").text($xTargetTable_personalCostRate.val() + "%");
                }
            }
            break;
        default:
            //人件費概算入力表が入力された場合、他のテーブルの情報を更新する。
            ["monthYosanDirectInputDataTable", "dayOfWeekDataTable", "weekdayAndHolidayDataTable", "dateDataTable"].forEach(function (value) {
                asCalculateGetsudoDetailTableData(value, false, false);
            });
    }
    //差異表示制御（黄色背景 or 通常背景）
    asCheckDifferent(vTargetTableId, false);
}

//region 各項目の計算用

/**
 * 伸び率をもとに客数計算処理。
 * @param $vObject {Object} 値が変更されたinput要素
 */
function asCalculateCustomerCountByGrowRate($vObject) {
    var $xRow = $vObject.parents("tr"); //処理対象行要素
    var $xTarget;                       //計算結果を反映する対象要素
    var xOldCustomerCount;              //過去実績平均の客数
    var xYosanCustomerCountGrowRate;    //予算の客数伸び率
    //計算処理
    $xTarget = $xRow.find("input[name=yosanCustomerCount]");
    xOldCustomerCount = parseIntRemoveComma($xRow.find("input[name=oldCustomerCount]").val());
    xYosanCustomerCountGrowRate = (parseFloat($xRow.find("input[name=yosanCustomerCountGrowRate]").val()) + 100) / 100;
    $xTarget.val(hasuShoriWithComma(xOldCustomerCount * xYosanCustomerCountGrowRate, 0, false));
}

/**
 * 回転率をもとに客数計算処理。
 * @param $vObject {Object} 値が変更されたinput要素
 */
function asCalculateCustomerCountByRotationRate($vObject) {
    var $xRow = $vObject.parents("tr"); //処理対象行要素
    var $xTarget;                       //計算結果を反映する対象要素
    var xOldSeatCount;                  //過去実績平均の席数
    var xYosanRotationRate;             //予算の回転率
    //月度情報の項目を入力する場合、過去実績の参照期間日数も計算に必要。
    var xCalculateDateCount = $vObject.data("getsudo-flag") ? parseIntRemoveComma($("#yosanCalculateDateCount").val()) : 1;
    //計算処理
    $xTarget = $xRow.find("input[name=yosanCustomerCount]");
    xOldSeatCount = parseIntRemoveComma($xRow.find("input[name=oldSeatCount]").val());
    xYosanRotationRate = parseFloat($xRow.find("input[name=yosanRotationRate]").val());
    $xTarget.val(hasuShoriWithComma(xOldSeatCount * xYosanRotationRate * xCalculateDateCount, 0, false));
}

/**
 * 客数伸び率計算処理。
 * @param $vObject {Object} 値が変更されたinput要素
 */
function asCalculateCustomerCountGrowRate($vObject) {
    var $xRow = $vObject.parents("tr"); //処理対象行要素
    var $xTarget;                       //計算結果を反映する対象要素
    var xOldCustomerCount;              //過去実績平均の客数
    var xYosanCustomerCount;            //予算の客数
    //計算処理
    $xTarget = $xRow.find("input[name=yosanCustomerCountGrowRate]");
    xOldCustomerCount = parseIntRemoveComma($xRow.find("input[name=oldCustomerCount]").val());
    xYosanCustomerCount = parseIntRemoveComma($xRow.find("input[name=yosanCustomerCount]").val());
    $xTarget.val(hasuShoriWithComma((divideSafeZero(xYosanCustomerCount, xOldCustomerCount, 1) - 1) * 100, 1, true));
    if ($vObject.data("date-flag")) {
        //日別の場合のみ、計算結果によるラベル更新
        var $xHiddenTarget = $xRow.find("input[name=customerCountGrowRate]");
        $xHiddenTarget.val($xTarget.val());
        $xHiddenTarget.prev("span").text($xTarget.val());
    }
}

/**
 * 回転率計算処理。
 * @param $vObject {Object} 値が変更されたinput要素
 */
function asCalculateRotationRate($vObject) {
    var $xRow = $vObject.parents("tr"); //処理対象行要素
    var $xTarget;                       //計算結果を反映する対象要素
    var xOldSeatCount;                  //過去実績平均の席数
    var xYosanCustomerCount;            //予算の客数
    //月度情報の項目を入力する場合、過去実績の参照期間日数も計算に必要。
    var xCalculateDateCount = $vObject.data("getsudo-flag") ? parseIntRemoveComma($("#yosanCalculateDateCount").val()) : 1;
    //計算処理
    $xTarget = $xRow.find("input[name=yosanRotationRate]");
    xOldSeatCount = parseIntRemoveComma($xRow.find("input[name=oldSeatCount]").val());
    xYosanCustomerCount = parseIntRemoveComma($xRow.find("input[name=yosanCustomerCount]").val());
    $xTarget.val(hasuShoriWithComma(divideSafeZero(xYosanCustomerCount, xOldSeatCount * xCalculateDateCount), 2, true));
    if ($vObject.data("date-flag")) {
        //日別の場合のみ、計算結果によるラベル更新
        var $xHiddenTarget = $xRow.find("input[name=rotationRate]");
        $xHiddenTarget.val($xTarget.val());
        $xHiddenTarget.prev("span").text($xTarget.val());
    }
}

/**
 * 客単価計算処理。
 * @param $vObject {Object} 値が変更されたinput要素
 */
function asCalculateCustomerTanka($vObject) {
    var $xRow = $vObject.parents("tr"); //処理対象行要素
    var $xTarget;                       //計算結果を反映する対象要素
    var xOldCustomerTanka;              //過去実績平均の客単価
    var xYosanCustomerTankaSubtract;    //予算の客単価加減値
    //計算処理
    $xTarget = $xRow.find("input[name=yosanCustomerTanka]");
    xOldCustomerTanka = parseIntRemoveComma($xRow.find("input[name=oldCustomerTanka]").val());
    xYosanCustomerTankaSubtract = parseIntRemoveComma($xRow.find("input[name=yosanCustomerTankaSubtract]").val());
    $xTarget.val(hasuShoriWithComma(xOldCustomerTanka + xYosanCustomerTankaSubtract, 0, false));
}

/**
 * 客単価加減値計算処理。
 * @param $vObject {Object} 値が変更されたinput要素
 */
function asCalculateCustomerTankaSubtract($vObject) {
    var $xRow = $vObject.parents("tr"); //処理対象行要素
    var $xTarget;                       //計算結果を反映する対象要素
    var xOldCustomerTanka;              //過去実績平均の客単価
    var xYosanCustomerTanka;            //予算の客単価加減値
    //計算処理
    $xTarget = $xRow.find("input[name=yosanCustomerTankaSubtract]");
    xOldCustomerTanka = parseIntRemoveComma($xRow.find("input[name=oldCustomerTanka]").val());
    xYosanCustomerTanka = parseIntRemoveComma($xRow.find("input[name=yosanCustomerTanka]").val());
    $xTarget.val(hasuShoriWithComma(xYosanCustomerTanka - xOldCustomerTanka, 0, false));
}

/**
 * 売上予算計算処理。
 * @param $vObject {Object} 値が変更されたinput要素
 */
function asCalculateUriageYosan($vObject) {
    var $xRow = $vObject.parents("tr"); //処理対象行要素
    var $xTarget;                       //計算結果を反映する対象要素
    var xOldUriage;                     //過去実績平均の売上
    var xYosanYosanGrowRate;            //予算の客単価加減値
    //計算処理
    $xTarget = $xRow.find("input[name=yosanUriageYosan]");
    xOldUriage = parseIntRemoveComma($xRow.find("input[name=oldUriage]").val());
    xYosanYosanGrowRate = (parseFloat($xRow.find("input[name=yosanYosanGrowRate]").val()) + 100) / 100;
    if ($vObject.parents("table").prop("id") === "monthYosanDirectInputDataTable") {
        $xTarget.val(hasuShoriWithComma(xOldUriage * xYosanYosanGrowRate, -$("#hasuShoriDigitKubun").val(), false, $("#hasuShoriMethodKubun").val()));
    } else {
        $xTarget.val(hasuShoriWithComma(xOldUriage * xYosanYosanGrowRate, 0, false));
    }
}

/**
 * 予算伸び率計算処理。
 * @param $vObject {Object} 値が変更されたinput要素
 */
function asCalculateYosanGrowRate($vObject) {
    var $xRow = $vObject.parents("tr"); //処理対象行要素
    var $xTarget;                       //計算結果を反映する対象要素
    var xOldUriage;                     //過去実績平均の売上
    var xYosanUriageYosan;              //予算の客単価加減値
    //計算処理
    $xTarget = $xRow.find("input[name=yosanYosanGrowRate]");
    xOldUriage = parseIntRemoveComma($xRow.find("input[name=oldUriage]").val());
    xYosanUriageYosan = parseIntRemoveComma($xRow.find("input[name=yosanUriageYosan]").val());
    $xTarget.val(hasuShoriWithComma((divideSafeZero(xYosanUriageYosan, xOldUriage, 1) - 1) * 100, 1, true));
    if ($vObject.data("date-flag")) {
        //日別の場合のみ、計算結果によるラベル更新
        var $xHiddenTarget = $xRow.find("input[name=yosanGrowRate]");
        $xHiddenTarget.val($xTarget.val());
        $xHiddenTarget.prev("span").text($xTarget.val());
    }
}

/**
 * 1日あたりの金額、概算金額の小計・合計計算処理。
 * @param $vObject {Object} 値が変更されたinput要素
 */
function asCalculatePersonalCost($vObject) {
    var $xRow = $vObject.parents("tr"); //処理対象行要素
    //小計の計算
    var xPersonalCount = parseIntRemoveComma($xRow.find("input[name=personalCount]").val());
    var xCostByHour = parseIntRemoveComma($xRow.find("input[name=costByHour]").val());
    var xAverageTime = parseFloat(aspit.removeComma($xRow.find("input[name=averageTime]").val()));
    var xDateCount = parseIntRemoveComma($xRow.find("input[name=dateCount]").val());
    var xTemp;
    xTemp = hasuShoriWithComma(xCostByHour * xAverageTime * xPersonalCount, 0, false);
    $xRow.find("span[data-cell-name=costByDay]").text(xTemp);
    $xRow.find("input[name=costByDay]").val(xTemp);
    xTemp = hasuShoriWithComma(xCostByHour * xAverageTime * xPersonalCount * xDateCount, 0, false);
    $xRow.find("span[data-cell-name=kingaku]").text(xTemp);
    $xRow.find("input[name=kingaku]").val(xTemp);
    //合計の計算
    var xTotalCostByDay = 0;
    var xTotalKingaku = 0;
    $("#personalCostTable").find("tbody tr").each(function () {
        if ($(this).find("input[name=personalCount]").length > 0) {
            xTotalCostByDay += parseIntRemoveComma(aspit.trim($(this).find("span[data-cell-name=costByDay]").text()));
            xTotalKingaku += parseIntRemoveComma(aspit.trim($(this).find("span[data-cell-name=kingaku]").text()));
        }
    });
    $("#totalCostByDay").text(hasuShoriWithComma(xTotalCostByDay, 0, false));
    $("#totalKingaku").text(hasuShoriWithComma(xTotalKingaku, 0, false));
}

//endregion

/**
 * as_loadMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region update系の関数（一時保存、予算確定）

/**
 * updateYosanボタン押下時処理。
 *
 * @param {boolean} vConfirmFlag 実績の確定まで実施する場合はTrue（予算確定コマンド かつ Tff160からの遷移でない）
 */
function asOnClick_updateYosan(vConfirmFlag) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_update()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_INSERT))) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    var xMergeData = asGetMergeData();
    xMergeData.push({"name": "confirmFlag", "value": vConfirmFlag ? "1" : "0"});
    as_updateYosan(aspit.getFormData(meisaiForm, xMergeData, null));
}

/**
 * 更新実行処理。
 *
 * @param {Object} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateYosan(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateSimulatorData,#commandUpdateYosan").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateYosan"
        , url: URL_UPDATE_YOSAN
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {number} resultCode
             * @property {string} resultMessage
             * @property {number} usingUriageYosan
             * @property {number} usingCustomerCount
             */
            isUpdated = true;
            $("#usingUriageYosan").val(json.usingUriageYosan);
            $("#usingCustomerCount").val(json.usingCustomerCount);
            asShowMainMessage(json.resultMessage);
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            aspit.toggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_update() {
    var xValidate = true;
    //入力値チェック
    $("table.detail-table input.validate-target").each(function () {
        //各入力値（ラベル表示値含む）について入力チェックを実施（ＮＧ時フォーカスは対象行の一番左のテキストボックス）
        if (!validateMeisaiInputData($(this), false)) {
            aspit.setFocus($(this).parents("tr").find("input.validate-target:visible").first());
            xValidate = false;
            return false;
        }
    });
    if (!xValidate) {
        //上記チェックでＮＧなら抜ける
        return false;
    }
    if ($("#usingSimulatorName").val() === "") {
        alert("採用するシミュレータを選択してください。");
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 画面入力値を整理して連想配列として返却する。
 *
 * @return {Array} 画面入力値を整形したデータ配列
 */
function asGetMergeData() {
    var xMergeData = [];
    var $xRow;

    /**
     * xMergeDataに要素を追加する。
     * @param key {string} nameにあたる
     * @param value {string} valueにあたる
     * @param isNumeric {boolean} trueのとき、valueの値を数値としてセット。falseのときは文字列としてそのままセット。
     */
    var xAddKeyValue = function (key, value, isNumeric) {
        if (isNumeric) {
            xMergeData.push({"name": key, "value": parseFloat(aspit.removeComma(value))});
        } else {
            xMergeData.push({"name": key, "value": value});
        }
    };
    /**
     * 文字列データを数値として配列にセットする。
     * @param array {Array} セットする対象の配列オブジェクト
     * @param value {string} セットする値
     * ※ただし、空文字は空文字のままセットする。
     */
    var xAddValueAsNumeric = function (array, value) {
        array.push(value === "" ? "" : parseFloat(aspit.removeComma(value)));
    };

    //複数行ある場合はカンマ区切り文字列にしてセットする
    var xIndex;
    var xWorkCustomerCountGrowRate;
    var xWorkCustomerCount;
    var xWorkRotationRate;
    var xWorkCustomerTankaSubtract;
    var xWorkCustomerTanka;
    var xWorkYosanGrowRate;
    var xWorkUriageYosan;
    var xWorkRatio;
    var xWorkPersonalCostRate;
    var xWorkRowKubun;
    var xWorkDateCount;

    var xTableObjectList = [$("#monthYosanDirectInputDataTable"), $("#dayOfWeekDataTable"), $("#weekdayAndHolidayDataTable"), $("#dateDataTable")];

    xTableObjectList.forEach(function ($table) {
        if ($table.length > 0) {
            var xSimulatorName = $table.prop("id").replace("DataTable", "");
            xAddKeyValue(xSimulatorName, "1");

            //入力区分・月予算直接入力再計算区分・日別割り振り区分
            if (xSimulatorName === "date") {
                xAddKeyValue(xSimulatorName + "_inputType", "0", true);
                xAddKeyValue(xSimulatorName + "_divideKubun", $("#divideKubun").val(), true);
            } else {
                xAddKeyValue(xSimulatorName + "_inputType", $("input[name=" + xSimulatorName + "_inputType]:checked").val(), true);
                xAddKeyValue(xSimulatorName + "_divideKubun", "0", true);
            }
            if (xSimulatorName === "monthYosanDirectInput") {
                xAddKeyValue(xSimulatorName + "_recalculateKubun", $("#recalculateKubun").val(), true);
            } else {
                xAddKeyValue(xSimulatorName + "_recalculateKubun", "0", true);
            }
            //月度情報
            $xRow = $table.find("tbody:not(.simulator-detail-table) tr");
            xAddKeyValue(xSimulatorName + "_getsudo_customerCountGrowRate", $("#" + xSimulatorName + "_customerCountGrowRate").val(), true);
            xAddKeyValue(xSimulatorName + "_getsudo_customerCount", $("#" + xSimulatorName + "_customerCount").val(), true);
            xAddKeyValue(xSimulatorName + "_getsudo_rotationRate", $("#" + xSimulatorName + "_rotationRate").val(), true);
            xAddKeyValue(xSimulatorName + "_getsudo_customerTankaSubtract", $("#" + xSimulatorName + "_customerTankaSubtract").val(), true);
            xAddKeyValue(xSimulatorName + "_getsudo_customerTanka", $("#" + xSimulatorName + "_customerTanka").val(), true);
            xAddKeyValue(xSimulatorName + "_getsudo_yosanGrowRate", $("#" + xSimulatorName + "_yosanGrowRate").val(), true);
            xAddKeyValue(xSimulatorName + "_getsudo_uriageYosan", $("#" + xSimulatorName + "_uriageYosan").val(), true);
            xAddKeyValue(xSimulatorName + "_getsudo_personalCostRate", $("#" + xSimulatorName + "_personalCostRate").val(), true);
            //詳細情報
            xWorkCustomerCountGrowRate = [];
            xWorkCustomerCount = [];
            xWorkRotationRate = [];
            xWorkCustomerTankaSubtract = [];
            xWorkCustomerTanka = [];
            xWorkYosanGrowRate = [];
            xWorkUriageYosan = [];
            xWorkRatio = [];
            xWorkPersonalCostRate = [];
            xWorkRowKubun = [];
            xWorkDateCount = [];
            $xRow = $table.find("tbody.simulator-detail-table tr");
            $xRow.each(function () {
                xIndex = $(this).data("index");
                xAddValueAsNumeric(xWorkCustomerCountGrowRate, $("#" + xSimulatorName + "_customerCountGrowRate_" + xIndex).val());
                xAddValueAsNumeric(xWorkCustomerCount, $("#" + xSimulatorName + "_customerCount_" + xIndex).val());
                xAddValueAsNumeric(xWorkRotationRate, $("#" + xSimulatorName + "_rotationRate_" + xIndex).val());
                xAddValueAsNumeric(xWorkCustomerTankaSubtract, $("#" + xSimulatorName + "_customerTankaSubtract_" + xIndex).val());
                xAddValueAsNumeric(xWorkCustomerTanka, $("#" + xSimulatorName + "_customerTanka_" + xIndex).val());
                xAddValueAsNumeric(xWorkYosanGrowRate, $("#" + xSimulatorName + "_yosanGrowRate_" + xIndex).val());
                xAddValueAsNumeric(xWorkUriageYosan, $("#" + xSimulatorName + "_uriageYosan_" + xIndex).val());
                xAddValueAsNumeric(xWorkRatio, $("#" + xSimulatorName + "_ratio_" + xIndex).val());
                xAddValueAsNumeric(xWorkPersonalCostRate, $("#" + xSimulatorName + "_personalCostRate_" + xIndex).val());
                xWorkRowKubun.push($("#" + xSimulatorName + "_rowKubun_" + xIndex).val());
                if (xSimulatorName !== "date") {
                    xAddValueAsNumeric(xWorkDateCount, $("#" + xSimulatorName + "_dateCount_" + xIndex).val());
                }
            });
            xAddKeyValue(xSimulatorName + "_detail_customerCountGrowRate", xWorkCustomerCountGrowRate.join(","), false);
            xAddKeyValue(xSimulatorName + "_detail_customerCount", xWorkCustomerCount.join(","), false);
            xAddKeyValue(xSimulatorName + "_detail_rotationRate", xWorkRotationRate.join(","), false);
            xAddKeyValue(xSimulatorName + "_detail_customerTankaSubtract", xWorkCustomerTankaSubtract.join(","), false);
            xAddKeyValue(xSimulatorName + "_detail_customerTanka", xWorkCustomerTanka.join(","), false);
            xAddKeyValue(xSimulatorName + "_detail_yosanGrowRate", xWorkYosanGrowRate.join(","), false);
            xAddKeyValue(xSimulatorName + "_detail_uriageYosan", xWorkUriageYosan.join(","), false);
            xAddKeyValue(xSimulatorName + "_detail_ratio", xWorkRatio.join(","), false);
            xAddKeyValue(xSimulatorName + "_detail_personalCostRate", xWorkPersonalCostRate.join(","), false);
            xAddKeyValue(xSimulatorName + "_detail_rowKubun", xWorkRowKubun.join(","), false);
            if (xWorkDateCount.length > 0) {
                xAddKeyValue(xSimulatorName + "_detail_dateCount", xWorkDateCount.join(","), false);
            }
        }
    });
    //備考
    xAddKeyValue("simulatorRemarks", $("#simulatorRemarks").val(), false);
    //人件費概算入力表
    var $xPersonalCostTable = $("#personalCostTable");
    if ($xPersonalCostTable.length > 0) {
        xWorkRowKubun = [];
        xWorkDateCount = [];
        var xWorkPersonalCount = [];
        var xWorkCostByHour = [];
        var xWorkAverageTime = [];
        var xWorkCostByDay = [];
        var xWorkKingaku = [];
        $xPersonalCostTable.find("tbody tr").each(function () {
            xIndex = $(this).data("index");
            if (xIndex) {
                xAddValueAsNumeric(xWorkRowKubun, $("#personalCost_rowKubun_" + xIndex).val());
                xAddValueAsNumeric(xWorkPersonalCount, $("#personalCost_personalCount_" + xIndex).val());
                xAddValueAsNumeric(xWorkCostByHour, $("#personalCost_costByHour_" + xIndex).val());
                xAddValueAsNumeric(xWorkDateCount, $("#personalCost_dateCount_" + xIndex).val());
                xAddValueAsNumeric(xWorkAverageTime, $("#personalCost_averageTime_" + xIndex).val());
                xAddValueAsNumeric(xWorkCostByDay, $("#personalCost_costByDay_" + xIndex).val());
                xAddValueAsNumeric(xWorkKingaku, $("#personalCost_kingaku_" + xIndex).val());
            }
        });
        xAddKeyValue("personalCost_rowKubun", xWorkRowKubun.join(","), false);
        xAddKeyValue("personalCost_personalCount", xWorkPersonalCount.join(","), false);
        xAddKeyValue("personalCost_costByHour", xWorkCostByHour.join(","), false);
        xAddKeyValue("personalCost_dateCount", xWorkDateCount.join(","), false);
        xAddKeyValue("personalCost_averageTime", xWorkAverageTime.join(","), false);
        xAddKeyValue("personalCost_costByDay", xWorkCostByDay.join(","), false);
        xAddKeyValue("personalCost_kingaku", xWorkKingaku.join(","), false);
    }

    return xMergeData;
}

//endregion

//region deleteSimulatorWorkData用の関数（シミュレータ結果ワーク削除処理）

/**
 * deleteSimulatorWorkDataボタン押下時処理。
 *
 * @param {Object} $vThisObject       押下したボタン要素
 */
function asOnClick_deleteSimulatorButton($vThisObject) {
    //対象シミュレータが採用中でないこと
    if ($vThisObject.data("simulatorName") === $("#usingSimulatorName").val()) {
        alert("採用中のシミュレータを削除することはできません。");
        return;
    }
    //対象シミュレータ以外に表示中のシミュレータが存在すること
    if ($("div.delete-button:not([data-simulator-name=" + $vThisObject.data("simulatorName") + "]):visible").length === 0) {
        alert("シミュレータを全て削除することはできません。");
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    isModified_meisaiForm = false;

    //削除実行
    var xMergeData = [
        {"name": "targetSimulatorId", "value": $vThisObject.data("simulatorId")}
    ];
    as_deleteSimulatorWorkData(aspit.getFormData(meisaiForm, xMergeData, null), $vThisObject.data("simulatorName"));
}

/**
 * 削除実行処理。
 *
 * @param {Object} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {string} vSimulatorName 対象シミュレータ名
 */
function as_deleteSimulatorWorkData(vData, vSimulatorName) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteSimulatorWorkData"
        , url: URL_DELETE_SIMULATOR_WORK_DATA
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //正常
                $("#" + vSimulatorName + "Container").remove();
            } else {
                //DBエラー
                asShowMainMessage(json.resultMessage);
                //明細部、コマンド部の表示制御
                $("#resultContainer").empty().hide();
                $("#commandUpdateSimulatorData,#commandUpdateYosan").addClass("display-none");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //明細部、コマンド部の表示制御
            $("#resultContainer").empty().hide();
            $("#commandUpdateSimulatorData,#commandUpdateYosan").addClass("display-none");
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region gotoTff150用の関数（売上経費予算入力（TFF160）への画面遷移）

/**
 * gotoTff150ボタン押下時処理。
 */
function asOnClick_gotoTff150() {
    if (afConfirmForPageClosing()) {
        gotoTff150Form.submit();
    }
}

//endregion

//region openWindowTar200用の関数（予算実績表（曜日別）(TAR200)へのポップアップ）

// ポップアップウィンドウ
var windowTar200;

/**
 * openWindowTar200ボタン押下時処理。
 */
function asOnClick_openWindowTar200() {
    if (windowTar200 != null && !windowTar200.closed) {
        windowTar200.close();
    }
    windowTar200 = aspit.openWindow("", "windowTar200", 1100, 600);

    openWindowTar200Form.submit();
}

//endregion

//region openWindowTar210用の関数（予算実績表（月別）(TAR210)へのポップアップ）

// ポップアップウィンドウ
var windowTar210;

/**
 * openWindowTar210ボタン押下時処理。
 */
function asOnClick_openWindowTar210() {
    if (windowTar210 != null && !windowTar210.closed) {
        windowTar210.close();
    }
    windowTar210 = aspit.openWindow("", "windowTar210", 1100, 600);

    openWindowTar210Form.submit();
}

//endregion

//region openWindowTar150用の関数（客層別売上(TAR150)へのポップアップ）

// ポップアップウィンドウ
var windowTar150;

/**
 * openWindowTar150ボタン押下時処理。
 */
function asOnClick_openWindowTar150() {
    if (windowTar150 != null && !windowTar150.closed) {
        windowTar150.close();
    }
    windowTar150 = aspit.openWindow("", "windowTar150", 1100, 600);

    openWindowTar150Form.submit();
}

//endregion
