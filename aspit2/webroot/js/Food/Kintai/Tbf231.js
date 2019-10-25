/*以下、グローバル変数定義 */
/*global URL_OUTPUT_REPORT: false */
/*global URL_WAIT_PDF: false */

/**
 * 「勤務中従業員一覧」画面用JavaScriptファイル
 *
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */


//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function afOnloadOnce() { // jshint ignore:line
    // 画面サイズ調整
    var minHeight = 600;
    if ($(window).height() - 0 < minHeight) {
        var ratio = (($(window).height() - 0) / minHeight) * 100;
        $("body").css("zoom", ratio + "%");
    }

    // 初期処理
    asInitialize();

    /*--------------------
     * 閉じるボタンイベント割り当て
     */
    $(document).on("click", "#closeButton", function () {
        window.close();
    });

    /*--------------------
     * 勤怠一覧表示切替ボタンイベント割り当て
     */
    $(document).on("click", "#displaySwitchButton", function () {
        // 勤怠一覧表示切替
        asToggleDisplayContents();
    });

    /*--------------------
     * 勤怠一覧出力ボタンイベント割り当て
     */
    $(document).on("click", ".working-list-button", function () {
        if ($(this).hasClass("disabled-output-button")) {
            return;
        }

        // 送信する情報の設定
        setSendDataForWorkingListOutput($(this).data("employee"), $(this).data("tenpo"), $(this).data("month"));

        // 勤怠一覧出力処理
        asOnClickPreviewPdf(aspit.getFormData($("#formWorkReport"), null, null), false);
    });

    /*--------------------
     * 一時間進むボタンイベント割り当て
     */
    $(document).on("click", "#addOneButton", function () {
        asSubmit(1);
    });

    /*--------------------
     * 一時間戻るボタンイベント割り当て
     */
    $(document).on("click", "#minusOneButton", function () {
        asSubmit(-1);
    });

    return true;
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書き★
 *
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asInitialize() {
    // ローディング非表示
    aspit.closeLoadingWait();
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function afConfirmForPageClosing() { // jshint ignore:line
    return true;
}

/**
 * レイヤを非表示にする前に呼び出される処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @param vLayerLevel レイヤ階層値。１～３。
 * @returns {boolean} レイヤを非表示にする場合true、false時は中断
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    if (isModified_insertForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
    }
    return true;
}

/**
 * 勤務一覧表示切替
 */
function asToggleDisplayContents() {
    var $displaySwitchButtonLabel = $("#displaySwitchButtonLabel");
    var $workingListTable = $("#workingListTable");
    var $workingListGraph = $("#workingListGraph");
    var $addOneButton = $("#addOneButton");
    var minusOneButton = $("#minusOneButton");
    var $title = $("#title");
    if ($workingListTable.is(":visible")) {
        $workingListTable.addClass("display-none");
        $workingListGraph.removeClass("display-none");
        $addOneButton.removeClass("display-none");
        minusOneButton.removeClass("display-none");
        $displaySwitchButtonLabel.html("勤務一覧");
        $title.html("シフト表");
    } else {
        $workingListTable.removeClass("display-none");
        $workingListGraph.addClass("display-none");
        $addOneButton.addClass("display-none");
        minusOneButton.addClass("display-none");
        $displaySwitchButtonLabel.html("シフト表");
        $title.html("勤務一覧");
    }
}

/**
 * 一時間進む/戻るイベント
 */
function asSubmit(vHour) {
    $("#hidAddHour").val(vHour);
    $("#formTbf231").submit();
}

/**
 * 勤怠一覧表出力用情報セット
 *
 * @param vEmployeeCode 社員CD
 * @param vTenpoCode 企業CD・店舗CD(8桁ゼロ埋め企業CDと店舗CDの連結）
 * @param vMonth 月度
 */
function setSendDataForWorkingListOutput(vEmployeeCode, vTenpoCode, vMonth) {

    // 表示用社員CDのセット
    $("#hidSendEmployeeCode").val(vEmployeeCode);

    // 店舗CDのセット
    $("#hidSendTenpoCode").val(vTenpoCode);

    // 日付情報のセット
    $("input[name='targetYm']").val(vMonth);
    $("input[name='targetYm_Y']").val(vMonth.substr(0, 4));
    $("input[name='targetYm_M']").val(vMonth.substr(5, 2));

}

/**
 * 勤怠一覧出力
 *
 * @param vData
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asOnClickPreviewPdf(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    // 勤怠一覧表出力ボタンを非活性にする
    $(".working-list-button").addClass("disabled-output-button");

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asOnClickPreviewPdf"
        , url: URL_OUTPUT_REPORT
        , data: vData
        , success: function (jsonOfPdf) { // 正常系処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            asWaitPdf(jsonOfPdf);
        }
        , error: function () { // Ajaxエラー時処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 帳票待ち合わせ処理。
 *
 * @param {Object} jsonOfPdf
 * @typedef {Object} jsonOfPdf
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} batchId
 * @property {string} fileName
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asWaitPdf(jsonOfPdf) {
    //待ち合わせ
    var xMergeData = [
        {"name": "shoriId", "value": jsonOfPdf.shoriId}
    ];
    var xData = aspit.getFormData(null, xMergeData, null);
    var $workingListButton = $(".working-list-button");
    aspit.ajaxJSON({
        name: "asWaitPdf"
        , url: URL_WAIT_PDF
        , data: xData
        , success: function (json) { // 正常系処理
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    // 勤怠一覧表出力ボタンを活性にする
                    $workingListButton.removeClass("disabled-output-button");

                    aspit.showFileServerPdf(json.fileName, "勤怠一覧表");
                    aspit.closeLoadingWait();
                    break;
                case CODE_PROCESSING:
                    //待ち合わせ続行
                    window.setTimeout(function () {
                        asWaitPdf(json);
                    }, 5000);
                    break;
                case CODE_COMMAND_ERROR:
                    // 勤怠一覧表出力ボタンを活性にする
                    $workingListButton.removeClass("disabled-output-button");

                    alert(getAspitMessage(CODE_COMMAND_ERROR));
                    break;
                case CODE_SQL_TIMEOUT:
                    // 勤怠一覧表出力ボタンを活性にする
                    $workingListButton.removeClass("disabled-output-button");

                    alert(getAspitMessage(CODE_SQL_TIMEOUT));
                    break;
                case CODE_DB_ERROR:
                    // 勤怠一覧表出力ボタンを活性にする
                    $workingListButton.removeClass("disabled-output-button");

                    alert(getAspitMessage(CODE_DB_ERROR));
                    break;
                default:
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    break;
            }
        }
        , error: function () { // Ajaxエラー時処理
            // 勤怠一覧表出力ボタンを活性にする
            $workingListButton.removeClass("disabled-output-button");

            // メッセージ
            alert(getAspitMessage(CODE_DB_ERROR));

            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });

}