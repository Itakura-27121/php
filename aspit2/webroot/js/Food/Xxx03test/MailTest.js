/*以下、グローバル変数定義 */
/*global sendForm: false */
/*global URL_GET_MAIL_RESULT: false */

/**
 * 「メール送信テスト」画面用JavaScriptファイル
 *
 * @version {History}
 */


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

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button", function () {
        $(".text-button, .image-button").prop("disabled", true);
        switch (this.id) {
            case "actionSend":
                //送信（要求部その他）
                asOnClickSendExecute();
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm("送信入力内容をリセットしてよろしいですか？")) {
                    sendForm.reset();
                }
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button").prop("disabled", false);
        }, 100);
    });

}

/**
 * 送信ボタン押下時処理。
 */
function asOnClickSendExecute() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //送信入力内容を検証する
    if (!afValidateSendForm()) {
        return;
    }

    //送信実行
    asSendExecute(aspit.getFormData(sendForm, null, null));
}

/**
 * 送信入力内容を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateSendForm() {
    if (!confirm("入力内容のチェックは未実装ですがよろしいですか？")) {
        return false;
    }

    //チェックOK
    return true;
}


/**
 * 送信実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asSendExecute(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asSendExecute"
        , url: URL_GET_MAIL_RESULT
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
