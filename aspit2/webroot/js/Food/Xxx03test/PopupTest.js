/*以下、グローバル変数定義 */
/*global URL_BLANK: false */
/*global popupForm: false */

/**
 * 「メール送信テスト」画面用JavaScriptファイル
 *
 * @version {History}
 */
//編集フラグ
var windowPopupTest;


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
            case "actionPopup":
                //ポップアップを開く（要求部その他）
                asOpenPopup();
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
function asOpenPopup() {
    //一番上にスクロールさせる
    aspit.scrollTop();

    var xUrl = URL_BLANK;
    var xOptionMap = {
        "width": 900,
        "height": 600,
        "left": 50,
        "top": 50,
        "menubar": "no",
        "toolbar": "no",
        "location": "no",
        "status": "no",
        "resizable": "yes",
        "scrollbars": "no"
    };
    var xOption = "";
    _.each(xOptionMap, function (val, key) {
        if (xOption) {
            xOption += ",";
        }
        xOption += key + "=" + val;
    });

    if (windowPopupTest && !windowPopupTest.closed) {
        windowPopupTest.close();
    }
    windowPopupTest = window.open(xUrl, "popupTest", xOption);

    popupForm.target = "popupTest";
    popupForm.submit();
}
