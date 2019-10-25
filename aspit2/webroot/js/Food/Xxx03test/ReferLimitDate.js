/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global URL_LOAD_VIEW02: false */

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
            case "actionSearch":
                //結果取得（要求部その他）
                asOnClickSearchExecute();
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
function asOnClickSearchExecute() {
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    var $tableName = $("#tableName");
    var tableNameList = $tableName.val();
    var xArray = tableNameList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
    xArray = _.filter(xArray, function (str) {
        return (str !== "");
    });
    if (xArray.length === 0) {
        alert("テーブル名が未指定です");
        return;
    }
    $tableName.val(xArray.join("\n"));


    var $kigyoCode = $("#kigyoCode");
    var kigyoCodeList = $kigyoCode.val();
    xArray = kigyoCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
    xArray = _.filter(xArray, function (str) {
        return (str !== "");
    });
    if (xArray.length === 0) {
        alert("企業CDが未指定です");
        return;
    }
    $kigyoCode.val(xArray.join("\n"));

    //検索実行
    asSearchMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 結果取得処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version {History}
 */
function asSearchMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "asSearchMeisai"
        , url: URL_LOAD_VIEW02
        , data: vData
        , success: function () {
            $("#resultContainer").show();
        }
        , complete: function () {
            aspit.closeLoadingWait();
        }
    });
}