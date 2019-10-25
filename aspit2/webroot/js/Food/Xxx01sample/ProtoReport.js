/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global downloadFileForm: false */
/*global URL_PREVIEW: false */
/*global URL_WAIT_PDF: false */

//TODO: 各プログラムではプロトタイプの処理の残骸が残らないようにしてください。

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
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} downloadFileForm
 * @property {Object} fileName
 * @property {Object} isFileServer
 */

/**
 * 「プロトタイプ＋帳票」画面用JavaScriptファイル
 *
 * @version {History}
 */

//DateObj
//編集フラグ
//セレクトボックス用のDeferredインタフェース

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version {History}
 */
function afOnloadOnce() { // jshint ignore:line
    if (!$("#criteriaTable").length) {
        //TODO: エラー画面で必要な処理がある場合ここに実装が必要です。
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandPreviewPdf":
                //プレビュー（コマンドリスト）
                asOnClickPreviewPdf(false);
                break;
            case "commandPreviewFileServerPdf":
                //履歴プレビュー（コマンドリスト）
                asOnClickPreviewFileServerPdf();
                break;
            case "commandDownloadPdf":
                //PDFのDL（コマンドリスト）
                asOnClickPreviewPdf(true);
                break;
            case "commandDownloadFileServerPdf":
                //履歴<br>PDFのDL（コマンドリスト）
                downloadFileForm.fileName.value = "Dummy.pdf";
                downloadFileForm.isFileServer.value = 1;
                downloadFileForm.submit();
                break;
            case "commandConfigurePdf":
                //帳票設定（コマンドリスト）
                aspit.openConfigurePdfLayer();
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
                alert("検索ボタンは動作しません");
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

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=protoCodeMethod]", asChangeProtoCodeMethod);

    return true;
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書き★
 *
 * @param vResetFlg リセット時のみtrue
 * @version {History}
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
    aspit.toggleSearchBlock(true);
    asChangeProtoCodeMethod();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandPreviewPdf, #commandPreviewFileServerPdf, #commandDownloadPdf, #commandDownloadFileServerPdf, #commandConfigurePdf").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    aspit.closeLoadingWait();
    //TODO: ↑のように、aspit.closeLoadingWait()が初期処理の最後にどこかで呼び出されるように実装する必要があります。
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version {History}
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
 * @version {History}
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    return true;
}

//----- 以下、画面固有関数

/**
 * プレビューボタンまたはPDFのDLボタンの押下時処理。
 *
 * @param {boolean} vIsDownload ダウンロードの場合true
 * @version {History}
 */
function asOnClickPreviewPdf(vIsDownload) {
    asHideMainMessage();
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    var xData = aspit.getFormData(null, null, null);
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asOnClickPreviewPdf"
        , url: URL_PREVIEW
        , data: xData
        , success: function (jsonOfPdf) { // 正常系処理
            var xWaitData = aspit.getFormData(null, [
                {"name": "batchId", "value": jsonOfPdf.batchId}
                ,
                {"name": "fileName", "value": jsonOfPdf.fileName}
            ], null);
            var xParameterMap = {
                name: "asWaitPreviewPdf"
                , url: URL_WAIT_PDF
                , interval: 5000
                , data: xWaitData
                , success: function () {
                    asPreviewPdf_success(jsonOfPdf, vIsDownload);
                }
                , error: asPreviewPdf_error
            };
            aspit.waitProcessing(xParameterMap);
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * プレビューボタンまたはPDFのDLボタンの押下時の正常時処理。
 *
 * @param {object}  jsonOfPdf   帳票出力要求時のJSON
 * @param {boolean} vIsDownload ダウンロードの場合true
 */
function asPreviewPdf_success(jsonOfPdf, vIsDownload) {
    if (vIsDownload) {
        downloadFileForm.fileName.value = jsonOfPdf.fileName;
        downloadFileForm.isFileServer.value = 0;
        downloadFileForm.submit();
    } else {
        aspit.showPdf(jsonOfPdf.fileName, "納品明細書");
    }
    aspit.closeLoadingWait();
}


/**
 * プレビューボタンまたはPDFのDLボタンの押下時の異常時処理。
 *
 * @param {object} json 待ち合わせURLからの戻り情報
 */
function asPreviewPdf_error(json) {
    if (json) {
        asShowMainMessage(json.resultMessage);
    } else {
        asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
    }
    aspit.closeLoadingWait();
}

/**
 * 履歴プレビューボタン押下時処理。
 *
 * @version {History}
 */
function asOnClickPreviewFileServerPdf() {
    aspit.showFileServerPdf("Dummy.pdf", "ダミーのＰＤＦ");
}

/**
 * コード・指定方法の変更時処理。
 *
 * @version {History}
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
 * @version {History}
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version {History}
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}
