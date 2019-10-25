/*global formLogoff: false */


/**
 * ログオン後のトップ画面用JavaScriptファイル
 *
 * @version 暫定版
 */


var windowTjf370;

//未実装
$(function () {
    /*--------------------
     * テキストボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button", function () {
        $(".text-button").prop("disabled", true);
        switch (this.id) {
            case "actionPopupTjf370":
                //TJF370をポップアップ
                popupTjf370();
                break;
            case "actionLogoff":
                //ログオフ
                $("#imageLoadingWait").show();
                $("#layerLoadingWaitBackground").width($(document).width()).height($(document).height()).show();
                formLogoff.submit();
                break;

        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });
    window.addEventListener("unload", function () {
        if (windowTjf370) {
            windowTjf370.close();
        }
    }, false);
    $("#imageLoadingWait").hide();
    $("#layerLoadingWaitBackground").hide();
});

/**
 * TJF370をポップアップする処理（暫定版で使用している機能）。
 */
function popupTjf370() {
    var url = "/aspit2/food/juchu/tjf370";
    var option = "width=350,height=180,toolbar=no,menubar=no,scrollbar=no,status=no,location=no,resizable=no";
    windowTjf370 = window.open(url, "windowTjf370", option);
    windowTjf370.moveTo(0, 0);
}
