$(function() {
    //メニューに戻るの割り当て
    $(document).on("click", "#imgBackToPreUrl", function () {
        $("#imgBackToPreUrl").prop("disabled", true);
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $("#imgBackToPreUrl").prop("disabled", false);
        }, 100);
        //メニューに戻る（コマンドリスト）
        formBackToMenu.submit();
    });
    $(document).on("click", "#imgBackToMenu", function () {
        $("#imgBackToMenu").prop("disabled", true);
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $("#imgBackToMenu").prop("disabled", false);
        }, 100);
        //ＴＯＰに戻る（コマンドリスト）
        if(confirm('ポータルを終了します。よろしいですか？') == false) {
            return;
        }
        formPortalTop.submit();
    });
});
