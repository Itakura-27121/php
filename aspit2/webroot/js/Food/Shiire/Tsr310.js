/*global formBackToMenu: false */
/*global searchForm: false */
/*global searchTarget_criteriaForm: false */
/*global searchTarget_meisaiForm: false */

/*global URL_LOAD_VIEW02: false */
/*global URL_LOAD_SEARCH_LAYER: false */
/*global URL_LOAD_SEARCH_LAYER_MEISAI: false */
/*global URL_PREVIEW: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 */

/**
 * 「割戻確認」画面用JavaScriptファイル
 *
 * @version Rev 17.12.26 No.17_073 センターフィー機能改修(s-790) 新規作成 by 松尾
 */

//DateObj
var dateTargetDateTo;
var dateTargetDateFrom;

//----- 共通定義の上書き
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
    var xPreviewFlag = false;
    $(document).on("click", ".text-button, .image-button", function () {
        $(".text-button, .image-button").prop("disabled", true);
        switch (this.id) {
            case "commandPreviewPdf":
                //プレビュー（コマンドリスト）
                asOnClickPreviewPdf();
                xPreviewFlag = true;
                break;
            case "commandOutputHistory":
                //出力履歴（コマンドリスト）
                asSearchHistory(aspit.getFormData(searchForm, null, null));
                xPreviewFlag = true;
                break;
            case "commandBackToMenu":
                //メニューに戻る（コマンドリスト）
                if (aspit.isFunction(afConfirmForPageClosing) && !afConfirmForPageClosing()) {
                    break;
                }
                formBackToMenu.submit();
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                aspit.toggleSearchBlock();
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                    asOnClickOutputUnitKubun();
                    asOnClickTargetRangeDateKubun();
                }
                break;
            case "searchTarget_actionClearCriteria":
                //クリアボタン（企業検索レイヤ）
                searchTarget_criteriaForm.reset();
                break;
            case "searchTarget_actionSearch":
                //検索ボタン（企業検索レイヤ）
                asOnClickSearchTarget();
                break;
            case "searchTarget_meisai_first":
                //先頭ページ（企業検索レイヤ）
                asSearchTargetMeisai(aspit.getFormData(searchTarget_meisaiForm, null, "first"));
                break;
            case "searchTarget_meisai_prev":
                //前ページ（オリジナルの検索レイヤ）
                asSearchTargetMeisai(aspit.getFormData(searchTarget_meisaiForm, null, "prev"));
                break;
            case "searchTarget_meisai_next":
                //次ページ（オリジナルの検索レイヤ）
                asSearchTargetMeisai(aspit.getFormData(searchTarget_meisaiForm, null, "next"));
                break;
            case "searchTarget_meisai_last":
                //最終ページ（オリジナルの検索レイヤ）
                asSearchTargetMeisai(aspit.getFormData(searchTarget_meisaiForm, null, "last"));
                break;
            case "img_targetDateFrom_calender":
                //日付範囲(From)（抽出条件コンテンツ・カレンダー） '%>
                dateTargetDateFrom.openCalendar();
                break;
            case "img_targetDateTo_calender":
                //更新日付(To)（抽出条件コンテンツ・カレンダー） '%>
                dateTargetDateTo.openCalendar();
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button").prop("disabled", false);
        }, 100);
    });

    /*--------------------
    * DateObj取得
    */
    dateTargetDateTo = aspit.getDateObj("targetDateTo", "対象期間(To)");
    dateTargetDateTo.minYear = MIN_YEAR;
    dateTargetDateTo.maxYear = MAX_YEAR;
    dateTargetDateTo.layerLevel = 1;
    dateTargetDateFrom = aspit.getDateObj("targetDateFrom", "対象期間(From)");
    dateTargetDateFrom.minYear = MIN_YEAR;
    dateTargetDateFrom.maxYear = MAX_YEAR;
    dateTargetDateFrom.layerLevel = 1;

    /*--------------------
     * イベントの割り当て
     */
    //企業検索レイヤ表示
    $(document).on("click", "#idTargetLabel", function () {
        xPreviewFlag = false;
        aspit.openSearchLayerSpecial(1, URL_LOAD_SEARCH_LAYER, "#idTargetSelectBox");
    });
    //企業検索レイヤのページ移動
    $(document).on("change", "#searchTarget_meisai_page", function () {
        asSearchTargetMeisai(aspit.getFormData(searchTarget_meisaiForm, null, "page"));
    });
    //企業検索レイヤのリンク押下時処理
    var $selectbox = $("#idTargetSelectBox");
    $(document).on("click", "#searchTarget_meisaiContainer span.link-text", function () {
        var xValue = $(this).parent().parent().find("input.record-value").val();
        $selectbox.val(xValue).trigger("change");
        aspit.closeLayer(1);
    });

    $("input[name='targetRangeDateKubun']:radio").change(function () {
        asOnClickTargetRangeDateKubun();
    });
    $("input[name='outputUnitKubun']:radio").change(function () {
        asOnClickOutputUnitKubun();
    });
    $("#targetDateFrom_Y").change(function () {
        dateTargetDateFrom.setWeekName();
    });
    $("#targetDateFrom_M").change(function () {
        dateTargetDateFrom.setWeekName();
    });
    $("#targetDateFrom_D").change(function () {
        dateTargetDateFrom.setWeekName();
    });
    $("#targetDateTo_Y").change(function () {
        dateTargetDateTo.setWeekName();
    });
    $("#targetDateTo_M").change(function () {
        dateTargetDateTo.setWeekName();
    });
    $("#targetDateTo_D").change(function () {
        dateTargetDateTo.setWeekName();
    });

    return true;
}

/*--------------------

/**
* 表示初期処理。
*
* 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
* ★共通定義の画面上書き★
*
* @param vResetFlg リセット時のみtrue
* @returns {boolean} ページ移動する場合true、false時は中断
*/
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }

    //曜日名のセット
    dateTargetDateFrom.setWeekName();
    dateTargetDateTo.setWeekName();

    //クッキー値の適用
    $("#outputunitkubun-" + aspit.loadCookie("outputUnitKubun", 0)).prop("checked", true);
    $("#displaytaxkubun-" + aspit.loadCookie("displayTaxKubun", 0)).prop("checked", true);
    if (aspit.loadCookie("outputTenpoFlag", "1") === "1") {
        $("#idCheckboxOutputTenpo").prop("checked", true);
    } else {
        $("#idCheckboxOutputTenpo").prop("checked", false);
    }
    if (aspit.loadCookie("outputBumonFlag", "1") === "1") {
        $("#idCheckboxOutputBumon").prop("checked", true);
    } else {
        $("#idCheckboxOutputBumon").prop("checked", false);
    }
    if (aspit.loadCookie("outputDaibunruiFlag", "1") === "1") {
        $("#idCheckboxOutputDaibunrui").prop("checked", true);
    } else {
        $("#idCheckboxOutputDaibunrui").prop("checked", false);
    }
    if (aspit.loadCookie("outputShokuzaiFlag", "1") === "1") {
        $("#idCheckboxOutputShokuzai").prop("checked", true);
    } else {
        $("#idCheckboxOutputShokuzai").prop("checked", false);
    }
    //表示制御
    aspit.toggleSearchBlock(true);
    asOnClickOutputUnitKubun();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandPreviewPdf, #commandInsertNewData, #commandConfigurePdf").removeClass("display-none");
    }
    aspit.closeLoadingWait();
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 */
function afConfirmForPageClosing() { // jshint ignore:line
    return true;
}

//----- 以下、画面固有関数

/**
 * 検索ボタン（企業検索レイヤ）押下時処理。
 */
function asOnClickSearchTarget() {

    //入力検索条件を検証する
    if (!afValidateSearchTarget()) {
        return;
    }
    var xMergeData = [{"name": "currentSelected", "value": $("#idTargetLabel").val()}];
    asSearchTargetMeisai(aspit.getFormData(searchTarget_criteriaForm, xMergeData, null));
}

/**
 * 入力検索条件（オリジナルの検索レイヤ）を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateSearchTarget() {
    //コード：半角変換・コードチェック(最大8桁)・大小比較チェック
    var $codeFrom = $(searchTarget_criteriaForm.codeFrom);
    var $codeTo = $(searchTarget_criteriaForm.codeTo);
    aspit.modifyZenkakuToHankaku($codeFrom);
    aspit.modifyZenkakuToHankaku($codeTo);
    if (!aspit.validateNumericCode1($codeFrom, "コード(開始)", 8)) {
        return false;
    }
    if (!aspit.validateNumericCode1($codeTo, "コード(終了)", 8)) {
        return false;
    }
    if (!aspit.validateCompareNumeric($codeFrom, $codeTo, "コード")) {
        return false;
    }
    //名称：全角文字数チェック(30)
    var $name = $(searchTarget_criteriaForm.name);
    if (!aspit.validateMaxLength($name, "名称", 30)) {
        return false;
    }
    //OK
    return true;
}

/**
 * 検索ボタン（企業検索レイヤ）押下時処理（入力条件検証済）。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asSearchTargetMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細部をクリア
    $("#searchTarget_meisaiContainer").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#searchTarget_meisaiContainer"
        , name: "asSearchTargetMeisai"
        , url: URL_LOAD_SEARCH_LAYER_MEISAI
        , data: vData
        , success: function () {
            //明細表示＆縦位置調整
            var $xLayerContainer = $("#layerLevel1Container");
            aspit.adjustLayerVerticalPosition($xLayerContainer, vData["layerTop"]);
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
 * 対象期間の入力方法変更処理。
 */
function asOnClickTargetRangeDateKubun() {
    if ($("input[name='targetRangeDateKubun']:eq(0)").prop("checked")) {
        $("#idRangeDate").addClass("display-none");
        $("#idGetsudo").removeClass("display-none");
    } else {
        $("#idGetsudo").addClass("display-none");
        $("#idRangeDate").removeClass("display-none");
    }
}

/**
 * 出力単位の変更時処理。
 */
function asOnClickOutputUnitKubun() {
    if ($("input[name='outputUnitKubun']:eq(0)").prop("checked")) {
        //仕入先合計選択時
        $("#idCheckboxOutputTenpo").prop("disabled", true);
        $("#idCheckboxOutputBumon").prop("disabled", true);
        $("#idCheckboxOutputDaibunrui").prop("disabled", true);
        $("#idCheckboxOutputShokuzai").prop("disabled", true);
    } else if ($("input[name='outputUnitKubun']:eq(1)").prop("checked")) {
        //店舗部門合計選択時
        $("#idCheckboxOutputTenpo").prop("disabled", false);
        $("#idCheckboxOutputBumon").prop("disabled", false);
        $("#idCheckboxOutputDaibunrui").prop("disabled", true);
        $("#idCheckboxOutputShokuzai").prop("disabled", true);
    } else {
        //食材明細選択時
        $("#idCheckboxOutputTenpo").prop("disabled", false);
        $("#idCheckboxOutputBumon").prop("disabled", false);
        $("#idCheckboxOutputDaibunrui").prop("disabled", false);
        $("#idCheckboxOutputShokuzai").prop("disabled", false);
    }
}

/**
 * プレビュー履歴表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asSearchHistory(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asSearchHistory"
        , url: URL_LOAD_VIEW02
        , data: vData
        , success: function (responseText, textStatus, jqXHR) {
            asSearchHistory_success(responseText, textStatus, jqXHR);
        }
        , error: asSearchHistory_error
        , complete: asSearchHistory_complete
    });
}

/**
 * asSearchHistoryの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function asSearchHistory_success(responseText, textStatus, jqXHR) {
    var xLayerLevel = 1;

    //検索設定参照のクリックイベント
    $(".moreInformation").on("click", function () {
        $("#searchConditionInformation_" + $(this).attr("id").slice(18)).toggleClass("display-none");
    });
    //PDFプレビューのクリックイベント
    var xFileName;
    if ($("#isEdge").val() === "true") {
        //Edgeのときはダウンロードになる
        $(".previewDownloadButton").on("click", function () {
            xFileName = $("#idDownloadFileName_" + $(this).attr("id").slice(24)).val();
            downloadFileForm.fileName.value = xFileName;
            downloadFileForm.isFileServer.value = 1;
            downloadFileForm.submit();
        });
    } else {
        $(".previewDownloadButton").on("click", function () {
            xFileName = $("#idDownloadFileName_" + $(this).attr("id").slice(24)).val();
            aspit.showFileServerPdf(xFileName, "割戻確認表");
        });
    }

    switch ($("#resultCode").val() - 0) {
        case CODE_SUCCESSFUL:
            aspit.openLayer(xLayerLevel);
            var statusFirstRow = $("#idShoriStatusFirstRow").val();
            if (statusFirstRow === "Process") {
                var timerId = window.setTimeout(function () {
                    if ($("#layerLevel1Container").css("display") !== "none") {
                        asSearchHistory(aspit.getFormData(searchForm, null, null));
                    } else {
                        clearTimeout(timerId);
                    }
                }, 5000);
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
 * asSearchHistoryのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function asSearchHistory_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * asSearchHistoryの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function asSearchHistory_complete(responseText, textStatus, jqXHR) {
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * プレビューボタン押下時処理。
 */
function asOnClickPreviewPdf() {
    //入力検索条件を検証
    if (!afValidateSearchForm()) {
        return;
    }
    //hidden値のセット
    asSetHiddenBySearchForm();
    var xData = aspit.getFormData(searchForm, null, null);
    //クッキー値保存
    if ($("input[name='outputUnitKubun']:eq(0)").prop("checked")) {
        aspit.saveCookie("outputUnitKubun", "0");
    } else if ($("input[name='outputUnitKubun']:eq(1)").prop("checked")) {
        aspit.saveCookie("outputUnitKubun", "1");
    } else {
        aspit.saveCookie("outputUnitKubun", "2");
    }
    if ($("#idCheckboxOutputTenpo").filter(":checked").val() === "1") {
        aspit.saveCookie("outputTenpoFlag", "1");
    } else {
        aspit.saveCookie("outputTenpoFlag", "0");
    }
    if ($("#idCheckboxOutputBumon").filter(":checked").val() === "1") {
        aspit.saveCookie("outputBumonFlag", "1");
    } else {
        aspit.saveCookie("outputBumonFlag", "0");
    }
    if ($("#idCheckboxOutputDaibunrui").filter(":checked").val() === "1") {
        aspit.saveCookie("outputDaibunruiFlag", "1");
    } else {
        aspit.saveCookie("outputDaibunruiFlag", "0");
    }
    if ($("#idCheckboxOutputShokuzai").filter(":checked").val() === "1") {
        aspit.saveCookie("outputShokuzaiFlag", "1");
    } else {
        aspit.saveCookie("outputShokuzaiFlag", "0");
    }
    if ($("input[name='displayTaxKubun']:eq(0)").prop("checked")) {
        aspit.saveCookie("displayTaxKubun", "1");
    } else if ($("input[name='displayTaxKubun']:eq(1)").prop("checked")) {
        aspit.saveCookie("displayTaxKubun", "0");
    }

    //処理待ち画像表示
    aspit.openLoadingWait();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asOnClickPreviewPdf"
        , url: URL_PREVIEW
        , data: xData
        , success: function (json) {
            if (json.resultCode === CODE_SUCCESSFUL) {
                //正常時
                $("#idPreviewShoriId").val(json.previewShoriId);
                asSearchHistory(aspit.getFormData(searchForm, null, null));
            } else {
                //異常時
                asShowMainMessage(json.resultMessage);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 検索領域のhidden値をセットする
 */
function asSetHiddenBySearchForm() {
    $("#idTargetKigyoName").val($("#idTargetSelectBox").find("option:selected").text());
    if ($("input[name='targetRangeDateKubun']:checked").val() === "0") {
        //月度指定
        var targetYear = $("#idTargetYear").val();
        var targetMonth = $("#idTargetMonth").val();
        $("#idStringTargetDate").val(targetYear + "/" + (targetMonth.length === 1 ? "0" : "") + targetMonth);
        $("#idStringTargetDateForSVS").val(targetYear + "年" + (targetMonth.length === 1 ? "0" : "") + targetMonth + "月");
    } else {
        //範囲指定
        var stringTargetDate = aspit.getDateByPrefix("targetDateFrom") + " ～ " + aspit.getDateByPrefix("targetDateTo");
        $("#idStringTargetDate").val(stringTargetDate);
        var stringTargetDateForSVS = $("#targetDateFrom_Y").val() + "年" + $("#targetDateFrom_M").val() + "月" + $("#targetDateFrom_D").val() + "日" + " ～ " +
            $("#targetDateTo_Y").val() + "年" + $("#targetDateTo_M").val() + "月" + $("#targetDateTo_D").val() + "日";
        $("#idStringTargetDateForSVS").val(stringTargetDateForSVS);
    }
    var stringOutputFlag = "";
    var checkboxOutputTenpo = $("#idCheckboxOutputTenpo");
    if (checkboxOutputTenpo.prop("checked") && !checkboxOutputTenpo.prop("disabled")) {
        if (stringOutputFlag !== "") {
            stringOutputFlag += " ";
        }
        stringOutputFlag += "店舗";
    }
    var checkboxOutputBumon = $("#idCheckboxOutputBumon");
    if (checkboxOutputBumon.prop("checked") && !checkboxOutputBumon.prop("disabled")) {
        if (stringOutputFlag !== "") {
            stringOutputFlag += " ";
        }
        stringOutputFlag += "部門";
    }
    var checkboxOutputDaibunrui = $("#idCheckboxOutputDaibunrui");
    if (checkboxOutputDaibunrui.prop("checked") && !checkboxOutputDaibunrui.prop("disabled")) {
        if (stringOutputFlag !== "") {
            stringOutputFlag += " ";
        }
        stringOutputFlag += "大分類";
    }
    var checkboxOutputShokuzai = $("#idCheckboxOutputShokuzai");
    if (checkboxOutputShokuzai.prop("checked") && !checkboxOutputShokuzai.prop("disabled")) {
        if (stringOutputFlag !== "") {
            stringOutputFlag += " ";
        }
        stringOutputFlag += "食材";
    }
    $("#idStringOutputFlag").val(stringOutputFlag);
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateSearchForm() {
    /* 出力項目のチェック */
    if ($("input[name='outputUnitKubun']:eq(1)").prop("checked")) {
        //店舗部門合計選択時
        if (!$("#idCheckboxOutputTenpo").prop("checked") && !$("#idCheckboxOutputBumon").prop("checked")) {
            alert("出力項目が選択されていません。");
            return false;
        }
    } else if ($("input[name='outputUnitKubun']:eq(2)").prop("checked")) {
        //食材明細選択時
        if (!$("#idCheckboxOutputDaibunrui").prop("checked") && (!$("#idCheckboxOutputShokuzai").prop("checked"))) {
            alert("出力項目「大分類」または「食材」を少なくとも一つ選択してください。");
            return false;
        }
    }
    /* 対象期間のチェック */
    var targetDateFrom_Y = $("#targetDateFrom_Y");
    if ($("input[name='targetRangeDateKubun']:eq(1)").prop("checked")) {
        if (!aspit.validateDateByPrefix("targetDateFrom", "対象期間（開始）", true)) {
            targetDateFrom_Y.focus();
            return false;
        }
        if (!aspit.validateDateByPrefix("targetDateTo", "対象期間（終了）", true)) {
            targetDateFrom_Y.focus();
            return false;
        }
        if (!aspit.validateCompareDateByPrefix("targetDateFrom", "targetDateTo", "対象期間")) {
            targetDateFrom_Y.focus();
            return false;
        }
        var xFrom = moment(aspit.getDateByPrefix("targetDateFrom"));
        var xTo = moment(aspit.getDateByPrefix("targetDateTo"));
        if (xTo.diff(xFrom, "years", true) > 1) {
            alert("対象期間は1年以内で入力してください。");
            targetDateFrom_Y.focus();
            return false;
        }
    }
    return true;
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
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