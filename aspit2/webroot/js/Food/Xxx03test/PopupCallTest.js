/*以下、グローバル変数定義 */
/*global popupForm: false */

/**
 * 「ポップアップ呼び出しによるテスト用」画面用JavaScriptファイル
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
 */
function afOnloadOnce() { // jshint ignore:line
    if (!$("#criteriaTable").length) {
        //TODO: エラー画面で必要な処理がある場合ここに実装が必要です。
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "actionCall":
                //呼び出し（要求部その他）
                asOnClickCall();
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    return true;
}

//----- 以下、画面固有関数

/**
 * 呼び出しボタン押下時処理。
 */
function asOnClickCall() {
    //一番上にスクロールさせる
    aspit.scrollTop();

    var xWidth = $("#width").val() - 0;
    var xHeight = $("#height").val() - 0;
    if (!xWidth) {
        xWidth = 900;
    }
    if (!xHeight) {
        xHeight = 600;
    }
    var xOptions = {};
    var maxIndex = $("#maxIndex").val() - 0;
    var xIdx;
    if (+$("#criteriaTable").find("input.isGetOrPost:checked").val()) {
        //・POST で画面呼び出し
        var $popupParameters = $("#popupParameters");
        $popupParameters.empty();
        for (xIdx = 1; xIdx <= maxIndex; xIdx++) {
            var $input = $("<input type='hidden'>");
            $input.attr("name", $("#param" + xIdx).val());
            $input.val($("#param" + xIdx + "value").val());
            $popupParameters.append($input);
        }
        aspit.openWindow("", "test", xWidth, xHeight, xOptions);
        popupForm.submit();
    } else {
        //・GET で画面呼び出し
        var xUrl = $("#url").val();
        var xParams = [];
        for (xIdx = 1; xIdx <= maxIndex; xIdx++) {
            xParams.push($("#param" + xIdx).val() + "=" + $("#param" + xIdx + "value").val());
        }
        if (xParams) {
            xUrl = xUrl + "?" + xParams.join("&");
        }
        aspit.openWindow(xUrl, "test", xWidth, xHeight, xOptions);

    }
}
