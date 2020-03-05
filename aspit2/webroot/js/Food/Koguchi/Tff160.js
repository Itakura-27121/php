/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_UPDATE: false */
/*global URL_REQUEST: false */
/*global URL_LOAD_NENGETSU_LAYER: false */
/*global URL_UPDATE_BEFORE_RESULTS: false */
/*global userType: false */

/**
 * 「経費売上予算入力」画面用JavaScriptファイル
 *
 * @version Rev 19.1.10  No.18_057  Be BLOOM様開発案件 新規作成 by 松尾み
 * @version Rev 19.1.10  No.18_057  Be BLOOM様開発案件 レイアウト改修 by 吉村
 * @version Rev 19.1.10  No.18_057  Be BLOOM様開発案件 複写、レイヤ周りの処理実装 by 川村
 * @version Rev 20.1.6   No.19_016  BeBloom カンファレ２次 by 松尾
 */


//DateObj
//編集フラグ
var isModified_meisaiForm;
var isModified_byTff220;
// ポップアップウィンドウ
var windowTff220;
// ユーザータイプ定数
var USER_TYPE_HONBU = "3";
var USER_TYPE_TENPO = "4";
var USER_TYPE_SVR = "5";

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
    if (!$("#goalArea").length) {
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "pageFirst":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai("first");
                break;
            case "pagePrev":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai("prev");
                break;
            case "pageNext":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai("next");
                break;
            case "pageLast":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai("last");
                break;
            case "commandOpenWindowTff220":
                //売上予算シミュレータのポップアップ（コマンドリスト）
                asOnClick_openWindowTff220();
                break;
            case "commandRequest":
                //申請（コマンドリスト）
                asOnClick_request();
                break;
            case "commandDecide":
                //確定（コマンドリスト）
                asOnClick_update();
                break;
            case "commandShonin":
                //承認（コマンドリスト）
                asOnClick_shonin();
                break;
            case "commandShoninCancel":
                //承認解除（コマンドリスト）
                asOnClick_shoninCancel();
                break;
            case "actionCopyResults":
                //yyyy年mm月実績を複写
                asOnClick_copyResults("beforeMonth");
                break;
            case "actionCopyLastYearResults":
                //前年度実績を複写
                asOnClick_copyResults("lastYear");
                break;

        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    //Tff160の画面を閉じるときにTff220の画面も閉じる
    $(window).on("unload", function () {
        if (windowTff220) {
            windowTff220.close();
        }
    });

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：地区計・店舗リスト<select>の変更イベント
    $(document).on("change", "#chikuTenpoList", function () {
        asStartPagination_loadMeisai(this.name);
    });
    //明細部：地区計・店舗リスト<select>のフォーカス取得時イベント
    $(document).on("focus", "#chikuTenpoList", function () {
        this.prevValue = this.value;
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input, #meisaiForm select", function () {
        isModified_meisaiForm = true;
    });

    //明細部フォーム：「カレンダーアイコン」リンク押下時
    $(document).on("click", "#img_nengetsu_calender", function () {
        asOnClick_loadNengetsuLayer();
    });

    //明細部：予算部変更時
    $(document).on("keyup", "#detailTable_loadMeisai_scroll .text-box", function (keyboardEvent) {
        if (keyboardEvent.key === "Enter") {
            $(this).blur();
        }
    });
    $(document).on("blur", "#detailTable_loadMeisai_scroll .text-box", function () {
        var $xClass = $(this).parent().attr("class");
        var $hidden = $(this).parent().find(":hidden");
        if (parseFloat(aspit.removeComma($(this).val())) === 0) {
            $(this).val("");
        }
        if ($(this).val() === "") {
            $hidden.val(0);
        } else {
            if ($xClass === "inputBudget") {
                $hidden.val(aspit.removeComma($(this).val()));
            } else if ($xClass === "inputRatio") {
                $hidden.val($(this).val());
            }

            if (!afValidate_inputForm($hidden, $xClass)) {
                $(this).val("");
                $hidden.val(0);
                aspit.setFocus($(this));
                return;
            }
            if ($xClass === "inputBudget") {
                $(this).val(aspit.numberFormat($hidden.val(), 0));
            } else if ($xClass === "inputRatio") {
                if (aspit.numberFormat($hidden.val(), 2) === "0.00") {
                    $(this).val("");
                } else {
                    $(this).val(aspit.numberFormat($hidden.val(), 2));
                }
            }
        }
        if (!asCalculate_budget($hidden, $xClass)) {
            if ($xClass === "inputBudget") {
                //予算金額入力時
                alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_DIGIT, "比率入力部"));
                $(this).val("");
                $hidden.val(0);
                aspit.setFocus($(this));
            } else {
                //予算比率入力時
                alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_DIGIT, "当月入力部"));
                $(this).val("");
                $hidden.val(0);
                aspit.setFocus($(this));
            }

        } else {
            asCalculate_budgetSum();
        }
    });

    //売上予算変更時
    $(document).on("keyup", "#uriageBudget", function (keyboardEvent) {
        if (keyboardEvent.key === "Enter") {
            $(this).blur();
        }
    });
    $(document).on("blur", "#uriageBudget", function () {
        var $hidden = $("#hiddenUriageBudget");
        $hidden.val(aspit.removeComma($(this).val()));
        if (parseFloat(aspit.removeComma($(this).val())) === 0) {
            $(this).val("");
        }
        if ($(this).val() === "") {
            $hidden.val(0);
        } else {
            $(this).val(aspit.numberFormat($hidden.val()));
        }
        if (!afValidate_inputForm($hidden, "inputBudget")) {
            $(this).val("");
            $hidden.val(0);
            aspit.setFocus($(this));
            return;
        }

        if (!asCalculate_budget_all("uriage")) {
            alert("経費予算がオーバーフローします。売上予算を変更してください。");
            $(this).val("");
            $hidden.val(0);
            aspit.setFocus($(this));
        }
    });

    //月間利益目標額変更時
    $(document).on("keyup", "#profitGoal", function (keyboardEvent) {
        if (keyboardEvent.key === "Enter") {
            $(this).blur();
        }
    });
    $(document).on("blur", "#profitGoal", function () {
        var $hidden = $("#hiddenProfitGoal");
        if (parseFloat(aspit.removeComma($(this).val())) === 0) {
            $(this).val("");
        }
        if ($(this).val() === "") {
            $hidden.val(0);
        } else {
            $hidden.val(aspit.removeComma($(this).val()));
            $(this).val(aspit.numberFormat($hidden.val()));
        }
        if (!afValidate_inputForm($hidden, "inputBudget")) {
            $(this).val("");
            $hidden.val(0);
            aspit.setFocus($(this));
            return;
        }
        asCalculate_goal();
    });
    //客数予算変更時
    $(document).on("keyup", "#uriageCustomer", function (keyboardEvent) {
        if (keyboardEvent.key === "Enter") {
            $(this).blur();
        }
    });
    $(document).on("blur", "#uriageCustomer", function () {
        var $hidden = $("#hiddenUriageCustomer");
        if (parseFloat(aspit.removeComma($(this).val())) === 0) {
            $(this).val("");
        }
        if ($(this).val() === "") {
            $hidden.val(0);
        } else {
            $hidden.val(aspit.removeComma($(this).val()));
            $(this).val(aspit.numberFormat($hidden.val()));
        }
        if (!afValidate_inputForm($hidden, "inputBudget")) {
            $(this).val("");
            $hidden.val(0);
            aspit.setFocus($(this));
        }
    });


    /*--------------------
     * スクロールに対する固定の為の実装
     */
    $(window).scroll(function () {
        var scrollTop = jQuery(window).scrollTop();
        if (scrollTop >= 80) {
            $("#searchForm, #detailFixedArea, #detailHiddenHeaderArea, #detailScrollArea").addClass("fixed");
        } else {
            $("#searchForm, #detailFixedArea, #detailHiddenHeaderArea, #detailScrollArea").removeClass("fixed");
        }
    });

    /**----------------------
     * 月度選択レイヤ
     */
    $(document).on("click", "#searchNengetsu_actionDecide", function () {
        asOnClick_actionDecide();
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
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }
    //asStartPagination_loadMeisai()の後のas_loadMeisai完了時にaspit.closeLoadingWait()呼び出し
    asStartPagination_loadMeisai("chikuTenpoList");
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_byTff220) {
        if (!confirm("シミュレータ画面で反映した結果が申請されていません。\n画面を閉じてもよろしいですか？")) {
            return false;
        }
    } else if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "経費売上予算入力"))) {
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
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数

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

/**
 * メッセージ表示ブロック(レイヤー)に指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowLayerMessage(vMessage) {
    $("#loadNengetsu_messageText").html(aspit.lfToBr(vMessage));
    $("#loadNengetsu_messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロック(レイヤー)を非表示にする。
 */
function asHideLayerMessage() {
    $("#loadNengetsu_messageText").empty();
    $("#loadNengetsu_messageContainer").addClass("display-none");
}

//endregion

//region loadMeisai用の関数
/**
 * loadMeisai用のページネーション開始処理。
 *
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadMeisai(vPaginatorName) {
    var xOption = $("#chikuTenpoList option");
    var xSelected = $("#chikuTenpoList option:selected");
    var xTenpoName = "";
    var xTenpoCode = "";
    switch (vPaginatorName) {
        case "first":
            xTenpoName = $(xOption[0]).text();
            xTenpoCode = $(xOption[0]).val();
            break;
        case "prev":
            //前ページに戻る
            xTenpoName = xSelected.prev().text();
            xTenpoCode = xSelected.prev().val();
            break;
        case "next":
            //次ページに進む
            xTenpoName = xSelected.next().text();
            xTenpoCode = xSelected.next().val();
            break;
        case "last":
            //最終ページに進む
            xTenpoName = $(xOption[xOption.length - 1]).text();
            xTenpoCode = $(xOption[xOption.length - 1]).val();
            break;
        default:
            //"page":ページ指定
            xTenpoName = xSelected.text();
            xTenpoCode = xSelected.val();
            break;
    }
    $("#chikuTenpoList").val(xTenpoCode);
    if (xOption.length === 1) {
        $("#beforePage").addClass("display-none");
        $("#afterPage").addClass("display-none");
    } else if (xTenpoCode === $(xOption[0]).val()) {
        $("#beforePage").addClass("display-none");
        $("#afterPage").removeClass("display-none");
    } else if (xTenpoCode === $(xOption[xOption.length - 1]).val()) {
        $("#beforePage").removeClass("display-none");
        $("#afterPage").addClass("display-none");
    } else {
        $("#beforePage").removeClass("display-none");
        $("#afterPage").removeClass("display-none");
    }
    //Tff220ポップアップ用のhidden値更新
    var xPadKigyoCode = ("00000000" + $("#kigyoCode").val()).substr(-8);
    var xPadTenpoCode = ("0000" + xTenpoCode).substr(-4);
    $("#tenpoPkey_fromTff160").val(xPadKigyoCode + xPadTenpoCode);

    var xMergeData = [
        {"name": "selectTenpoCode", "value": xTenpoCode}
        , {"name": "selectTenpoName", "value": xTenpoName}
    ];
    //一番上にスクロール
    aspit.scrollTop();
    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_inputForm(vObj, $xClass) {
    if ($xClass === "inputBudget") {
        //当月入力部
        if (!aspit.validateNumeric(vObj, "当月入力部", 12, 0, 0)) {
            return false;
        }
    } else {
        //比率入力部
        if (!aspit.validateNumeric(vObj, "比率入力部", 3, 2, 0)) {
            return false;
        }
    }
    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //ボタン・セレクトボックスをクリア
    $("#commandShonin,#commandShoninCancel,#commandDecide,#commandOpenWindowTff220," +
        "#goalSettingArea,#commandRequest,#buttonArea,#selectChiku").addClass("display-none");
    //明細部のテキストをクリア
    $("#meisaiContainer td").text("");
    //明細部クリア
    $("#meisaiContainer").empty().hide();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#meisaiContainer"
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
            $("#meisaiContainer").show();
            asCalculate_resultProfit();//実績部演算
            asCalculate_budget_all("initial");//予算部演算
            asCalculate_budgetSum();//予算部合計演算
            asCalculate_goal();//月間利益目標額演算
            asControl_activity();//活性制御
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
    //処理待ち画像非表示化
    aspit.closeLoadingWait();

}

/**
 * 実績（前年度実績）複写処理
 *
 * @param {string} vCopyTarget コピー対象列
 */
function asOnClick_copyResults(vCopyTarget) {

    var xLabel = "";
    var xBudgetClass = "";
    var xRatioClass = "";
    switch (vCopyTarget) {
        case "beforeMonth":
            //過去年度の複写
            xLabel = $("#idBeforeNengetsuLabel").text();
            xBudgetClass = "before-month-results";
            xRatioClass = "before-month-ratio";
            break;
        case "lastYear":
            //前年度の複写
            xLabel = "前年度";
            xBudgetClass = "last-year-results";
            xRatioClass = "last-year-ratio";
            break;
    }
    if (!confirm(xLabel + "の実績を複写します。よろしいですか？\n（負数は複写対象外です。）")) {
        return false;
    }

    //--  明細部  --
    //比率を優先敵に複写する。複写対象外なら当月入力を複写する。どちらも複写対象外なら処理を行わない。
    $("#detailTable_loadMeisai_scroll tbody tr").each(function () {
        var $this = $(this);
        var $inputRatio = $this.find("td.ratio").find("input[type=text]");
        if ($inputRatio.val() !== undefined) {
            //比率がテキスト表示の場合 比率の複写
            if (!$inputRatio.prop("disabled")) {
                //活性状態の場合
                var xRatioValue = $this.find("td." + xRatioClass).text() - 0;
                if (xRatioValue > -1) {
                    //正数なら複写
                    $inputRatio.val(xRatioValue);
                    //変更イベント発火
                    $inputRatio.blur();
                }
            }
        } else {
            //比率がラベル表示の場合 当月入力の複写
            var $inputBudget = $this.find("td.this-month-input").find("input[type=text]");
            if ($inputBudget.val() !== undefined) {
                //当月入力がテキスト表示の場合
                if (!$inputBudget.prop("disabled")) {
                    //活性状態の場合
                    var xBudgetValue = $this.find("td." + xBudgetClass + " input").val() - 0;
                    if (xBudgetValue > -1) {
                        //正数なら複写
                        $inputBudget.val(xBudgetValue);
                        //変更イベント発火
                        $inputBudget.blur();
                    }
                }
            }
        }
    });
}

/**
 * 実績部演算処理
 */
function asCalculate_resultProfit() {
    //売上実績
    var $uriageResult = $("#hiddenUriageResults").val();
    var $lastYearUriageResult = $("#hiddenLastYearUriageResults").val();
    //経費実績
    var $keihiResult = $("#hiddenSumAllBeforeMonthKeihiResult").val();
    var $lastYearKeihiResult = $("#hiddenSumAllLastYearKeihiResult").val();
    var $results = 0;
    var $sumResults = 0;
    var $sumAllResults = 0;
    var $ratio = 0;
    var xId = "";
    //(経費実績取得既定値)か月前実績合計処理
    $("#detailTable_loadMeisai_scroll td.before-month-results").each(function () {
        if ($(this).attr("class") === "cell-sum before-month-results") {
            //科目集計列
            xId = $(this).prop("id").replace("sumKamokuBeforeMonthKeihiResults", "");
            $("#sumKamokuBeforeMonthKeihiResultsLabel" + xId).text(aspit.numberFormat($sumResults));
            if ($uriageResult !== "0") {
                $ratio = ($sumResults / $uriageResult) * 100;
                $("#sumKamokuBeforeMonthKeihiResultsRatio" + xId + " label").text(aspit.numberFormat($ratio, 2));
            } else {
                $("#sumKamokuBeforeMonthKeihiResultsRatio" + xId + " label").text(aspit.numberFormat(0, 2));
            }
            $sumAllResults += $sumResults;
            $sumResults = 0;
        } else {
            //科目列
            xId = $(this).prop("id").replace("beforeMonthKeihiResults", "");
            $results = parseInt($("#hiddenBeforeMonthKeihiResults" + xId).val());
            if ($uriageResult !== "0") {
                $ratio = ($results / $uriageResult) * 100;
                $("#beforeMonthKeihiResultsRatio" + xId + " label").text(aspit.numberFormat($ratio, 2));
            } else {
                $("#beforeMonthKeihiResultsRatio" + xId + " label").text(aspit.numberFormat(0, 2));
            }
            $sumResults += $results;
        }
    });
    if ($sumAllResults !== parseInt($keihiResult)) {
        $("#messageLabel").removeClass("display-none");
    }
    $sumAllResults = 0;

    //前年実績合計処理
    $("#detailTable_loadMeisai_scroll td.last-year-results").each(function () {
        if ($(this).attr("class") === "cell-sum last-year-results") {
            //科目集計列
            xId = $(this).prop("id").replace("sumKamokuLastYearKeihiResults", "");
            $("#sumKamokuLastYearKeihiResultsLabel" + xId).text(aspit.numberFormat($sumResults));
            if ($lastYearUriageResult !== "0") {
                $ratio = ($sumResults / $lastYearUriageResult) * 100;
                $("#sumKamokuLastYearKeihiResultsRatio" + xId + " label").text(aspit.numberFormat($ratio, 2));
            } else {
                $("#sumKamokuLastYearKeihiResultsRatio" + xId + " label").text(aspit.numberFormat(0, 2));
            }
            $sumAllResults += $sumResults;
            $sumResults = 0;
        } else {
            //科目列
            xId = $(this).prop("id").replace("lastYearKeihiResults", "");
            $results = parseInt($("#hiddenLastYearKeihiResults" + xId).val());
            if ($lastYearUriageResult !== "0") {
                $ratio = ($results / $lastYearUriageResult) * 100;
                $("#lastYearKeihiResultsRatio" + xId + " label").text(aspit.numberFormat($ratio, 2));
            } else {
                $("#lastYearKeihiResultsRatio" + xId + " label").text(aspit.numberFormat(0, 2));
            }
            $sumResults += $results;
        }
    });
    if ($sumAllResults !== parseInt($lastYearKeihiResult)) {
        $("#messageLabel").removeClass("display-none");
    }
    $sumAllResults = 0;

    //経営利益
    var $beforeMonthProfit = $uriageResult - $keihiResult;
    var $lastYearProfit = $lastYearUriageResult - $lastYearKeihiResult;
    $("#lineProfit td.before-month-results label").text(aspit.numberFormat($beforeMonthProfit));
    $("#lineProfit td.last-year-results label").text(aspit.numberFormat($lastYearProfit));
    //比率
    if ($uriageResult !== "0") {
        var $resultRatio = ($keihiResult / $uriageResult) * 100;
        var $profitRatio = ($beforeMonthProfit / $uriageResult) * 100;
        $("#sumAllBeforeMonthKeihiResultRatio label").text(aspit.numberFormat($resultRatio, 2));
        $("#beforeMonthProfitRatio label").text(aspit.numberFormat($profitRatio, 2));
    } else {
        $("#sumAllBeforeMonthKeihiResultRatio label").text(aspit.numberFormat(0, 2));
        $("#beforeMonthProfitRatio label").text(aspit.numberFormat(0, 2));
    }
    if ($lastYearUriageResult !== "0") {
        var $lastYearResultRatio = ($lastYearKeihiResult / $lastYearUriageResult) * 100;
        var $lastYearProfitRatio = ($lastYearProfit / $lastYearUriageResult) * 100;
        $("#sumAllLastYearKeihiResultRatio label").text(aspit.numberFormat($lastYearResultRatio, 2));
        $("#lastYearProfitRatio label").text(aspit.numberFormat($lastYearProfitRatio, 2));
    } else {
        $("#sumAllLastYearKeihiResultRatio label").text(aspit.numberFormat(0, 2));
        $("#lastYearProfitRatio label").text(aspit.numberFormat(0, 2));
    }
}

/**
 * 経費予算部全ての演算処理
 */
function asCalculate_budget_all(xAction) {
    var $hidden = "";
    var $budgetKubun = "";
    var $xClass = "";
    var successFlag = true;
    $("#detailTable_loadMeisai_scroll td.this-month-input").each(function () {
        if (successFlag) {
            if ($(this).attr("class") !== "cell-sum this-month-input") {
                //科目列
                var xId = $(this).prop("id").replace("KeihiBudget", "");
                var $selectTenpoCode = $("#selectTenpoCode").val();
                var $keihiKubun = $("#hiddenKeihiKubun" + xId).val();//経費区分
                $budgetKubun = $("#hiddenBudgetKubun" + xId).val();//予算区分

                if ($selectTenpoCode !== "0" && xAction === "uriage") {
                    //店舗選択かつ未承認の場合
                    if ($keihiKubun === "0" || $budgetKubun === "2") {
                        $hidden = $("#hiddenThisMonthKeihiBudgetRatio" + xId);
                        $xClass = "inputRatio";
                    } else if ($budgetKubun === "3" || $budgetKubun === "1" || $budgetKubun === "") {
                        $hidden = $("#hiddenKeihiBudget" + xId);
                        $xClass = "inputBudget";
                    }
                } else if ($selectTenpoCode === "0" && xAction === "initial") {
                    //地区計(初期表示)の場合
                    $hidden = $("#hiddenKeihiBudget" + xId);
                    $xClass = "inputBudget";
                }
                successFlag = asCalculate_budget($hidden, $xClass);
            }
        }
    });
    if (successFlag) {
        asCalculate_budgetSum();
    }
    return successFlag;
}

/**
 * 予算部演算処理
 */
function asCalculate_budget(xObj, $xClass) {
    var $uriageBudget = $("#hiddenUriageBudget"); //売上予算
    var xId = "";
    var $ratio = 0;
    var $budget = 0;
    var $hiddenBudget = "";
    var $inputBudget = "";
    var $hiddenRatio = "";
    var $inputRatio = "";
    var $hiddenInputKubun = "";
    var $calculateSuccessFlag = true;

    if ($xClass === "inputBudget") {
        //予算金額入力時
        xId = xObj.prop("id").replace("hiddenKeihiBudget", "");
        $hiddenRatio = $("#hiddenThisMonthKeihiBudgetRatio" + xId);
        $inputRatio = $("#thisMonthKeihiBudgetRatio" + xId);
        $hiddenInputKubun = $("#hiddenInputKubun" + xId);
        if ($uriageBudget.val() !== "0") {
            $ratio = (parseInt(xObj.val()) / parseInt($uriageBudget.val())) * 100;
            if ($ratio > 999.99) {
                $calculateSuccessFlag = false;
            } else {
                //入力履歴区分による分岐(比率)
                if ($hiddenInputKubun.val() === "1" || $hiddenInputKubun.val() === "2") {
                    if (aspit.numberFormat($ratio, 2) === "0.00") {
                        $inputRatio.val("");
                    } else {
                        $inputRatio.val(aspit.numberFormat($ratio, 2));
                    }
                } else {
                    $inputRatio.text(aspit.numberFormat($ratio, 2));
                }
                $hiddenRatio.val(aspit.numberFormat($ratio, 2));
            }
        } else {
            //売上予算が0
            if ($hiddenInputKubun.val() === "2") {
                $inputRatio.val("");
            } else {
                $inputRatio.text(aspit.numberFormat(0, 2));
            }
            $hiddenRatio.val(aspit.numberFormat(0, 2));
        }

    } else if ($xClass === "inputRatio") {
        //予算比率入力時
        xId = xObj.prop("id").replace("hiddenThisMonthKeihiBudgetRatio", "");
        $hiddenBudget = $("#hiddenKeihiBudget" + xId);
        $inputBudget = $("#inputKeihiBudget" + xId);
        $hiddenInputKubun = $("#hiddenInputKubun" + xId);
        $ratio = xObj.val();
        $budget = Math.round(parseInt($uriageBudget.val()) * ($ratio / 100));
        if ($budget > 999999999999) {
            $calculateSuccessFlag = false;
        } else {
            if ($hiddenInputKubun.val() === "2") {
                if ($budget === 0) {
                    $inputBudget.val("");
                } else {
                    $inputBudget.val(aspit.numberFormat($budget));
                }
            } else {
                $inputBudget.text(aspit.numberFormat($budget));
            }
            $hiddenBudget.val($budget);
        }
    }
    return $calculateSuccessFlag;
}

/**
 * 予算部合計演算処理
 */
function asCalculate_budgetSum() {
    var xId = "";
    var $ratio = 0;
    var $sumBudget = 0;
    var $sumAllBudget = 0;
    var $uriageBudget = $("#hiddenUriageBudget");　//売上予算
    var $keihiBudget = $("#hiddenSumAllKeihiBudget");　// 経費予算

    //予算部合計処理
    $("#detailTable_loadMeisai_scroll td.this-month-input").each(function () {
        if ($(this).attr("class") === "cell-sum this-month-input") {
            xId = $(this).prop("id").replace("sumKamokuKeihiBudget", "");
            $("#sumKamokuKeihiBudgetLabel" + xId).text(aspit.numberFormat($sumBudget));
            //比率
            if ($uriageBudget.val() !== "0") {
                $ratio = ($sumBudget / parseInt($uriageBudget.val())) * 100;
                $("#sumKamokuKeihiBudgetRatio" + xId + " label").text(aspit.numberFormat($ratio, 2));
            } else {
                $("#sumKamokuKeihiBudgetRatio" + xId + " label").text(aspit.numberFormat(0, 2));
            }
            //科目集計列
            $sumAllBudget += $sumBudget;
            $sumBudget = 0;
        } else {
            //科目列
            var $hidden = $(this).find(":hidden");
            $sumBudget += parseInt($hidden.val());
        }
    });
    var $deleteKamokuKeihiBudget = $("#deleteKamokuKeihiBudget"); //削除科目の経費予算
    $sumAllBudget += parseInt($deleteKamokuKeihiBudget.val());
    if ($deleteKamokuKeihiBudget.val() !== "0") {
        $("#messageLabel").removeClass("display-none");
    }
    //支出費
    $("#sumAllKeihiBudget label").text(aspit.numberFormat($sumAllBudget));
    $keihiBudget.val($sumAllBudget);

    //経常利益
    var $profit = parseInt($uriageBudget.val()) - parseInt($keihiBudget.val());
    $("#lineProfit td.this-month-input label").text(aspit.numberFormat($profit));
    $("#hiddenProfit").val($profit);

    //比率
    if ($uriageBudget.val() !== "0") {
        var $budgetRatio = ($sumAllBudget / parseInt($uriageBudget.val())) * 100;
        var $budgetProfitRatio = ($profit / parseInt($uriageBudget.val())) * 100;
        $("#thisMonthSumRatio label").text(aspit.numberFormat($budgetRatio, 2));
        $("#BudgetProfitRatio label").text(aspit.numberFormat($budgetProfitRatio, 2));
    } else {
        $("#thisMonthSumRatio label").text(aspit.numberFormat(0, 2));
        $("#BudgetProfitRatio label").text(aspit.numberFormat(0, 2));
    }
}

/**
 * 目標達成までの演算処理
 */
function asCalculate_goal() {
    var $profitGoal = $("#hiddenProfitGoal").val(); //月間利益目標額
    var $profit = $("#hiddenProfit").val(); //経常利益
    if ($profitGoal === "") {
        $profitGoal = 0;
    }
    //目標達成まで
    var $toProfitGoal = parseInt($profitGoal) - parseInt($profit);
    if ($toProfitGoal > 0) {
        $("#toProfitGoal label").text(aspit.numberFormat($toProfitGoal)).css("color", "black");
    } else {
        $("#toProfitGoal label").text("目標達成").css({"color": "red", "vertical-align": "middle"});
    }
}

/**
 * コマンドボタン、ページネーション、入力部の表示制御
 *
 */
function asControl_activity() {
    var xId = "";
    var $notShoninTenpoExistFlag = $("#notShoninTenpoExistFlag");
    var $svrTenpoFlag = $("#svrTenpoFlag");
    var $buttonArea = $("#buttonArea");
    $buttonArea.removeClass("display-none");
    if (userType === USER_TYPE_HONBU || userType === USER_TYPE_SVR) {
        $("#selectChiku,#buttonArea").removeClass("display-none");
        var xSelected = $("#chikuTenpoList option:selected");
        if (xSelected.val() === "0") {
            //"地区計"選択
            $("#commandDecide,#goalSettingArea").removeClass("display-none");
            $("#commandShonin,#commandShoninCancel,#buttonArea,#commandOpenWindowTff220").addClass("display-none");
            $("#detailArea_loadMeisai .text-box,.copy_button").prop("disabled", true);
        } else {
            //店舗選択
            if ($notShoninTenpoExistFlag.val() === "1") {
                //未承認
                if (userType === USER_TYPE_HONBU || (userType === USER_TYPE_SVR && $svrTenpoFlag.val() === "1")) {
                    //本部ログインまたはSVRログインで担当店舗
                    $("#commandShonin,#commandOpenWindowTff220").removeClass("display-none");
                    $("#commandShoninCancel,#goalSettingArea").addClass("display-none");
                    $("#detailArea_loadMeisai .text-box,.copy_button").prop("disabled", false);
                } else if ($svrTenpoFlag.val() === "0") {
                    //SVRログインで担当店舗外
                    //担当店舗外
                    $("#commandShonin,#commandShoninCancel,#goalSettingArea,#buttonArea").addClass("display-none");
                    $("#detailArea_loadMeisai .text-box").prop("disabled", true);
                }
            } else {
                //承認済
                $("#commandOpenWindowTff220").removeClass("display-none");
                if (userType === USER_TYPE_HONBU) {
                    //本部ログイン
                    $("#commandShoninCancel").removeClass("display-none");
                    $("#commandShonin,#goalSettingArea,#buttonArea").addClass("display-none");
                    $("#detailArea_loadMeisai .text-box").prop("disabled", true);
                } else {
                    //SVRログイン
                    $("#commandShonin,#commandShoninCancel,#goalSettingArea,#buttonArea").addClass("display-none");
                    $("#detailArea_loadMeisai .text-box").prop("disabled", true);
                }
            }
            $("#commandDecide").addClass("display-none");
        }
    } else if (userType === USER_TYPE_TENPO) {

        if ($notShoninTenpoExistFlag.val() === "0") {
            //承認済み
            $("#detailArea_loadMeisai .text-box").prop("disabled", true);
            $buttonArea.addClass("display-none");
            $("#commandOpenWindowTff220").removeClass("display-none");
        } else {
            $("#commandRequest,#commandOpenWindowTff220").removeClass("display-none");
        }
        //予算区分固定の科目の制御
        $("#detailTable_loadMeisai_scroll td.this-month-input").each(function () {
            if ($(this).attr("class") !== "cell-sum this-month-input") {
                //科目列
                xId = $(this).prop("id").replace("KeihiBudget", "");
                var $inputBudget = $("#inputKeihiBudget" + xId);
                if ($("#hiddenBudgetKubun" + xId).val() === "1" && $("#hiddenBeforeMonthKeihiResults" + xId).val() !== "0") {
                    $inputBudget.prop("disabled", true);
                }
            }
        });
    }
    //シミュレータ使用実績があれば、売上入力できないようにする。
    if ($("#usedSimulator").val() === "1") {
        $("#uriageBudget").prop("disabled", true);
        $("#uriageCustomer").prop("disabled", true);
    }
}

//endregion

//region update用の関数

/**
 * 確定ボタン押下時処理。
 */
function asOnClick_update() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    if (!confirm("確定しますが、よろしいですか？")) {
        return;
    }
    isModified_meisaiForm = false;
    var $profitGoal = 0;
    var $profitGoalForm = $("#hiddenProfitGoal");
    if ($profitGoalForm.val() === "") {
        $profitGoal = 0;
    } else {
        $profitGoal = $profitGoalForm.val();
    }

    var xMergeData = [
        {"name": "profitGoal", "value": $profitGoal}
    ];

    //更新実行
    as_update(aspit.getFormData(meisaiForm, xMergeData, null));
}

/**
 * 確定実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_update(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#meisaiContainer").empty().hide();
    $("#commandDecide ,#goalSettingArea, #buttonArea , #selectChiku").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_update"
        , url: URL_UPDATE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
            if (json.resultCode === CODE_SUCCESSFUL) {
                $("#selectChiku").removeClass("display-none");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 申請ボタン押下時処理。
 */
function asOnClick_request() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    if (!confirm("申請しますが、よろしいですか？")) {
        return;
    }
    isModified_meisaiForm = false;
    isModified_byTff220 = false;

    //更新実行
    as_request(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 申請実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_request(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#meisaiContainer").empty().hide();
    $("#commandRequest , #buttonArea").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_request"
        , url: URL_REQUEST
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 承認ボタン押下時処理。
 */
function asOnClick_shonin() {
    asHideMainMessage();
    var changeFlag = false;
    //一番上にスクロールさせる
    aspit.scrollTop();
    if (isModified_meisaiForm || isModified_byTff220) {
        changeFlag = true;
    }
    if (!confirm("承認しますが、よろしいですか？")) {
        return;
    }
    isModified_meisaiForm = false;
    isModified_byTff220 = false;
    var xMergeData = [
        {"name": "changeFlag", "value": changeFlag}
    ];
    //更新実行
    as_shonin(aspit.getFormData(meisaiForm, xMergeData, null));
}

/**
 * 承認実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_shonin(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#meisaiContainer").empty().hide();
    $("#commandShonin , #buttonArea,#selectChiku").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_shonin"
        , url: URL_SHONIN
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
            if (json.resultCode === CODE_SUCCESSFUL) {
                $("#selectChiku").removeClass("display-none");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 承認解除ボタン押下時処理。
 */
function asOnClick_shoninCancel() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    if (!confirm("承認を解除します、よろしいですか？")) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    as_shoninCancel(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 承認解除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_shoninCancel(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#meisaiContainer").empty().hide();
    $("#commandRequest , #buttonArea , #selectChiku").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_shoninCancel"
        , url: URL_SHONIN_CANCEL
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
            if (json.resultCode === CODE_SUCCESSFUL) {
                $("#selectChiku").removeClass("display-none");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}


//endregion

//region loadRouteLayer用の関数
/**
 * loadRouteLayerリンク押下時処理。
 */
function asOnClick_loadNengetsuLayer() {
    //レイヤ表示
    as_loadNengetsuLayer(aspit.getFormData(searchForm, null, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadNengetsuLayer(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    asHideLayerMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadNengetsuLayer"
        , url: URL_LOAD_NENGETSU_LAYER
        , data: vData
        , success: as_loadNengetsuLayer_success
        , error: as_loadNengetsuLayer_error
        , complete: as_loadNengetsuLayer_complete
    });
}

/**
 * as_loadNengetsuLayerの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadNengetsuLayer_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadNengetsuLayer").val() - 0) {
        case CODE_SUCCESSFUL:
            aspit.openLayer(1);
            break;
        case CODE_NO_RECORD:
            aspit.openLayer(1);
            asShowLayerMessage("表示対象のデータがありませんでした。（他ユーザにより設定が解除されています）");
            break;
        case CODE_SQL_TIMEOUT:
            aspit.openLayer(1);
            asShowLayerMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            aspit.openLayer(1);
            asShowLayerMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

/**
 * as_loadNengetsuLayerのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadNengetsuLayer_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowLayerMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadNengetsuLayerの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadNengetsuLayer_complete(responseText, textStatus, jqXHR) {
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 確定ボタン押下時処理
 */
function asOnClick_actionDecide() {
    var xMergeData = [
        {"name": "selectNengetsu", "value": $("#selectNengetsu").val()}
        ,
        {"name": "selectTenpoCode", "value": $("#selectTenpoCode").val()}
    ];

    as_updateBeforeResults(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 過去実績更新処理
 */
function as_updateBeforeResults(vData) {
//処理待ち画像表示
    aspit.openLoadingWait();
    asHideLayerMessage();
    $("#messageLabel").addClass("display-none");
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateBeforeResults"
        , url: URL_UPDATE_BEFORE_RESULTS
        , data: vData
        , success: function (json) { // 正常系処理
            asUpdate_beforeResults(json);
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowLayerMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * as_updateBeforeResultsの成功時処理
 *
 * @typedef {Object} vJson
 * @property {string} resultCode
 * @property {array} resultHeaderData
 * @property {array} resultMeisaiData
 */
function asUpdate_beforeResults(vJson) {
    switch (vJson.resultCode - 0) {
        case CODE_SUCCESSFUL:
            var xHeaderData = vJson.resultHeaderData;
            var xMeisaiData = vJson.resultMeisaiData;

            // --明細の更新--
            //ヘッダ部
            $("#beforeNengetsu").val(xHeaderData["売上年月"]);
            $("#idBeforeNengetsuLabel").text(xHeaderData["nengetsuLabel"]);
            $(".col-before-month-results label").text(xHeaderData["nengetsuLabel"]);
            $("#beforeResults_header").text(aspit.numberFormat(xHeaderData["純売上"]));
            $("#hiddenUriageResults").val(xHeaderData["純売上"]);
            $("#beforeCustomer_header").text(aspit.numberFormat(xHeaderData["客数"]));
            $("#hiddenSumAllBeforeMonthKeihiResult").val(xHeaderData["sumBeforeResult"]);
            $("#idSumBeforeResultLabel").text(aspit.numberFormat(xHeaderData["sumBeforeResult"]));

            //明細部
            $("#detailTable_loadMeisai_scroll tbody tr").each(function (xRow) {
                    var $kamokuCode = $("#kamokuCode" + xRow);
                    if ($kamokuCode.length) {
                        //科目CDのある行が更新対象
                        xMeisaiData.forEach(function (xIdx) {
                            if ($kamokuCode.val() === xIdx["kamokuCode"]) {
                                //取得データの科目CDと同じ行を更新
                                var xBeforeResult = xIdx["beforeResult"];
                                $("#beforeMonthKeihiResults" + xRow + " label").text(aspit.numberFormat(xBeforeResult));
                                $("#hiddenBeforeMonthKeihiResults" + xRow).val(xBeforeResult);
                            }
                        });
                    }
                }
            );

            //再計算
            asCalculate_resultProfit();
            asControl_activity();

            aspit.closeLayer(1);
            break;
        default:
            asShowLayerMessage(getAspitMessage(vJson.resultCode));
    }

}

//endregion

//region openWindowTff220用の関数（売上予算シミュレータ(TFF220)へのポップアップ）

/**
 * openWindowTff220ボタン押下時処理。
 */
function asOnClick_openWindowTff220() {
    isModified_byTff220 = true;
    if (windowTff220 != null && !windowTff220.closed) {
        windowTff220.close();
    }
    windowTff220 = aspit.openWindow("", "windowTff220", 1100, 600);
    openWindowTff220Form.submit();
}

//endregion



