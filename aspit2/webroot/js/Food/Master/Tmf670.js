/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global pageMoveToTmf610Form: false */
/*global pageMoveToTmf611Form: false */
/*global pageMoveToTbf320Form: false */
/*global pageMoveToTbf321Form: false */
/*global UPLOAD_FLG: false */
/*global UPLOAD_MESSAGE: false */

/**
 * 「従業員アップロード」画面用JavaScriptファイル
 *
 * @version Rev 18.11.30 No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 */

//定数
//アップロードファイル名
var UPLOAD_FILE_NAME = "jugyoin.csv";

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

    var $fcmode = $("#fcmode");
    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandMoveToTmf610":
                //従業員マスタ（コマンドリスト）
                if ($fcmode.val() === "0") {
                    pageMoveToTmf610Form.submit();
                } else {
                    pageMoveToTmf611Form.submit();
                }
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                asInitialize(true);
                break;
            case "actionUpload":
                //送信（要求部その他）
                asOnClickUploadFile();
                break;
            case "actionMoveToTbf320":
                //違算人件費チェック/再計算へ（要求部その他）
                if ($fcmode.val() === "0") {
                    pageMoveToTbf320Form.submit();
                } else {
                    pageMoveToTbf321Form.submit();
                }
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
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

    //表示制御
    if (UPLOAD_FLG === "1") {
        asToggleSearchBlock(false);
        asShowMainMessage(UPLOAD_MESSAGE);
    } else {
        asToggleSearchBlock(true);
    }

    //セレクトボックス初期化処理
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
 * 送信ボタン押下時処理。
 */
function asOnClickUploadFile() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidateSearchForm()) {
        return;
    }

    //ファイルアップロード
    document.searchForm.submit();
}

/**
 * 入力内容を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateSearchForm() {
    var $uploadFile = $("#uploadFile");

    //送信ファイル必須チェック
    if (!aspit.notEmpty($uploadFile.val())) {
        alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "ファイル名"));
        $uploadFile.focus();
        return false;
    }

    //送信ファイル名チェック
    var index = $uploadFile.val().indexOf(UPLOAD_FILE_NAME);
    if (index === -1) {
        alert("送信ファイルは「" + UPLOAD_FILE_NAME + "」のみ設定可能です。");
        $uploadFile.focus();
        return false;
    }

    //チェックOK
    return true;
}

//endregion
