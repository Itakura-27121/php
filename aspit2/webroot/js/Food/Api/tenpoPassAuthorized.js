/*以下、グローバル変数定義 */
/*global URL_AUTHORIZE_TENPO_PASS: false */
/*global formBackToMenu: false */
/*global formPortalTop: false */
/*global passwordForm: false */
/*global reloadForm: false */

/**
 * 「画面使用権限チェック用のパスワード入力画面」用JavaScriptファイル
 *
 * このファイルの修正時は webroot\js\Food\aspit_Revision.php を更新すること！！
 *
 * @version Rev 18.11.28 No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村
 * @version Rev 19.3.7   No.17_088 勤怠大改修PJ_2次（s-682） #actionCloseを追加 by 吉村
 */

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 */
function afOnloadOnce() { // jshint ignore:line
    //認証ボタンへのバインド
    $("#actionAuthorizeTenpoPass").on("click", function () {
        $("#actionAuthorizeTenpoPass").prop("disabled", true);
        asAuthorizeTenpoPass();
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $("#actionAuthorizeTenpoPass").prop("disabled", false);
        }, 100);
    });
    //閉じるボタンへのバインド
    $("#actionClose").on("click", function () {
        $("#actionClose").prop("disabled", true);
        window.close();
        window.setTimeout(function () {
            //（念のため）100ミリ秒後にdisabledを解除
            $("#actionClose").prop("disabled", false);
        }, 100);
    });
    //メニューに戻るボタンへのバインド
    $("#actionBackToMenu").on("click", function () {
        $("#actionBackToMenu").prop("disabled", true);
        formBackToMenu.submit();
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $("#actionBackToMenu").prop("disabled", false);
        }, 100);
    });
    //ＴＯＰに戻るボタンへのバインド
    $("#actionBackToTop").on("click", function () {
        $("#actionBackToTop").prop("disabled", true);
        formPortalTop.submit();
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $("#actionBackToTop").prop("disabled", false);
        }, 100);
    });

    //レイヤ表示
    aspit.openLayerByContainerAndBackground($("#layerPasswordContainer"), $("#layerPasswordBackground"), 50, 200);

    return true;
}

/**
 * 認証ボタン押下時処理。
 */
function asAuthorizeTenpoPass() {
    var xData = aspit.getFormData(passwordForm, null, null);
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asAuthorizeTenpoPass"
        , url: URL_AUTHORIZE_TENPO_PASS
        , data: xData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage) {
                alert(json.resultMessage);
            } else {
                reloadForm.submit();
            }
        }
        , complete: function () {
            aspit.closeLoadingWait();
        }
    });
}
