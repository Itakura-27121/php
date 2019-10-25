/*global tjf370Form: false */
/*global tjf390Form: false */
/*global URL_BLANK: false */

//----- グローバル初期処理
history.forward();
_.mixin(_.str.exports());

//----- 画面ロード時の初期処理
$(function () {
    /*--------------------
     * イベント割り当て処理
     */

    var windowTJF390;
    // 「処理中」リンク押下
    $(document).on("click", "#normalKigyoTable .link-to-tjf390", function () {
        // 引数を渡してTJF390画面をポップアップ表示する  [POST]
        // 引数：セッション利用区分、発注日(yyyy/mm/dd）、締時間（hh:mm）、ログオン仕入先CD、ログオン営業所CD
        var xOption = "width=800,height="+screen.availHeight+",scrollbars=1,resizable=1";
        windowTJF390 = window.open(URL_BLANK, "TJF390", xOption);
        // 引数：発注日(yyyy/mm/dd）
        $("#hacchuDate").val($(this).find(".hacchuDate").val());
        // 引数：締時間（hh:mm）
        $("#shimeTime").val($(this).find(".shimeTime").val());
        tjf390Form.submit();
    });
    // 「再表示」ボタン押下
    $(document).on("click", "#redisplayButton", function () {
        // 自画面を再表示する
        tjf370Form.submit();
    });
    // 「閉じる」ボタン押下
    $(document).on("click", "#closeButton", function () {
        // 自画面を閉じる
        window.close();
    });
    // TJF370の画面を閉じるときにTJF390の画面も閉じる
    $(window).on("unload", function () {
        if (windowTJF390) {
            windowTJF390.close();
        }
    });
});

