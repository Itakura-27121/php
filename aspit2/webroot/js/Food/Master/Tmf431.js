/*以下、グローバル変数定義 */
/*global historyCount: false */

/**
 * 「食材変更履歴（企業食材マスタ）」画面用JavaScriptファイル
 *
 * ※このファイルはTmf211（仕入先食材マスタの食材変更履歴）と兼用です
 *
 * @version Rev 18.9.12  No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 * @version Rev 19.1.17  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 吉村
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
    if (!$("#resultContainer").length) {
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "actionShowAll":
                //全件表示
                $("#historyTableContainer").find("tr.display-none").removeClass("display-none");
                $("#resultContainer").find("span.current-count").text("表示件数：" + historyCount + "件");
                $("#actionShowAll").hide();
                //行が追加されるため、固定見出しを再作成
                FixedMidashi.create();
                break;
        }

        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button").prop("disabled", false);
        }, 100);
    });

    //テーブルの縦横固定が必要なため、固定見出しを画面ロード時に作成
    FixedMidashi.create();

    return true;
}

//endregion
