/*以下、グローバル変数定義 */

/**
 * 「食材ファイルアップロード部品のテスト用」画面用JavaScriptファイル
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
            case "actionShowShokuzaiFileUploadLayer":
                //結果取得（要求部その他）
                asOnClickShowShokuzaiFileUploadLayer();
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
 * 結果取得ボタン押下時処理。
 */
function asOnClickShowShokuzaiFileUploadLayer() {
    //一番上にスクロールさせる
    aspit.scrollTop();

    //パラメータを検証する
    if (!afValidateParameters()) {
        return;
    }
    var xParameterMap = {
        "isReadOnly" : $("#criteriaTable").find("input[name='isReadOnly']:checked").val(),
        "file1_IdSelector" : "#file1_Id",
        "file2_IdSelector" : "#file2_Id",
        "file3_IdSelector" : "#file3_Id",
        "file1_NameSelector" : "#file1_Name",
        "file2_NameSelector" : "#file2_Name",
        "file3_NameSelector" : "#file3_Name",
        "kigyoCode" : $("#kigyoCode").val(),
        "shiiresakiCode" : $("#shiiresakiCode").val(),
        "shiiresakiShokuzaiCode" : $("#shiiresakiShokuzaiCode").val(),
        "layerLevel" : 1
    };
    //レイヤ表示
    aspit.showShokuzaiFileUploadLayer(xParameterMap);
}

/**
 * パラメータを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateParameters() {
    //kigyoCode
    var $target = $("#kigyoCode");
    if (!aspit.validateNotEmpty($target, "企業CD")) {
        return false;
    }
    if (!aspit.validateNumericCode0($target, "企業CD", 8)) {
        return false;
    }
    //shiiresakiCode
    $target = $("#shiiresakiCode");
    if (!aspit.validateNotEmpty($target, "仕入先CD")) {
        return false;
    }
    if (!aspit.validateNumericCode0($target, "仕入先CD", 8)) {
        return false;
    }
    //shiiresakiShokuzaiCode
    $target = $("#shiiresakiShokuzaiCode");
    if (!aspit.validateStringCode($target, "仕入先食材CD", 13)) {
        return false;
    }
    //チェックOK
    return true;
}
