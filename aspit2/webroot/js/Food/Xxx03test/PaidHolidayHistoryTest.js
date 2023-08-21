/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global URL_LOAD_LAYER_PAID_HOLIDAY_HISTORY: false */

/**
 * 「有休履歴一覧レイヤの共通化テスト」画面用JavaScriptファイル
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
    if (!$("#criteriaTable").length) {
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandLoadLayer":
                //レイヤ表示（コマンドリスト）
                asOnClick_loadLayerPaidHolidayHistory();
                break;
        }
        window.setTimeout(() => {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    return true;
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書き★
 *
 * @param vResetFlg リセット時のみtrue
 */
function asInitialize(vResetFlg) { // jshint ignore:line
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }
    //表示制御
    asToggleSearchBlock(true);
    aspit.closeLoadingWait();
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 */
function afConfirmForPageClosing() { // jshint ignore:line
    return true;
}


/**
 * レイヤを非表示にする前に呼び出される処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @param vLayerLevel レイヤ階層値。１～３。
 * @returns {boolean} レイヤを非表示にする場合true、false時は中断
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数（検索条件画面）

/**
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock(vFlg) {
    aspit.toggleSearchBlock(vFlg);
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

//endregion

//region loadLayerPaidHolidayHistory用の関数

/**
 * loadLayerPaidHolidayHistoryボタン押下時処理。
 */
function asOnClick_loadLayerPaidHolidayHistory() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadLayer()) {
        return;
    }

    //レイヤ表示
    as_loadLayerPaidHolidayHistory(aspit.getFormData(searchForm));
}

/**
 * レイヤフォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadLayer() {
    let $obj;
    $obj = $("#kigyoCode");
    if (!aspit.validateNotEmpty($obj, "[M_社員].[企業CD]")) {
        return false;
    }
    if (!aspit.validateNumericCode1($obj, "[M_社員].[企業CD]", 8)) {
        return false;
    }
    $obj = $("#shainCode");
    if (!aspit.validateNotEmpty($obj, "[M_社員].[社員CD]")) {
        return false;
    }
    if (!aspit.validateNumericCode1($obj, "[M_社員].[社員CD]", 8)) {
        return false;
    }
    $obj = $("#nendo");
    if (!aspit.validateNumeric($obj, "年度", 4)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerPaidHolidayHistory(vData) {
    const xLayerLevel = 2;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel2Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container",
        name: "as_loadLayerPaidHolidayHistory",
        url: URL_LOAD_LAYER_PAID_HOLIDAY_HISTORY,
        data: vData,
        success: () => {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
        },
        error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        },
        complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
