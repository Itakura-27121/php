/**
 * 「入力不備一覧（商品情報登録）」画面用JavaScriptファイル
 *
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 吉村
 */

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
    if (!$("#detailArea").length) {
        return false;
    }

    /*--------------------
     * 明細領域イベント割り当て
     */
    //明細領域：リンクの押下
    $(document).on("click", "#detailTable span.link-text", (event) => {
        const $target = $(event.target);
        if (window.opener && window.opener.hasOwnProperty("asFocusColumn")) {
            window.opener.asFocusColumn($target.data("masterKeyCode"), $target.data("columnNumber"), $target.data("categoryCode"), $target.data("subKey"));
        }
    });

    return true;
}

//endregion

//----- 以下、画面固有関数
