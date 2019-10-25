
/**
 * 「プロトタイプ」画面用JavaScriptファイル
 *
 * このファイルの修正時はconfig\aspit-global-function.phpを更新すること！！
 *
 * @version Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 */

//----- 画面ロード時の初期処理
$(function () {
    $(document).on("click", ".text-button", function () {
        $(".text-button").prop("disabled", true);
        window.console.log(this.id);
        window.setTimeout(function () {
            //1秒後にdisabledを解除
            $(".text-button").prop("disabled", false);
        }, 1000);
    });
    $(document).on("click", "#idShiiresakiSearch", function () {
        window.console.log(this.id);
    });

    var $titleClockTime = $("#titleClockTime");
    var xSetClock = function () {
        $titleClockTime.text(moment().format("HH:mm"));
    };
    window.setInterval(xSetClock, 1000);
    xSetClock();

    window.setInterval(function(){
        $("#imageLoadingWait, #layerLoadingWaitBackground").hide();
    }, 100);
});
