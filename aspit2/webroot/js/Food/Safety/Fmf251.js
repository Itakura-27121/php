/*以下、グローバル変数定義 */
/*global dataForm: false */
/*global URL_UPDATE: false */
/*global URL_DELETE: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。

/**
 * 「商品情報承認ルート登録」画面用JavaScriptファイル
 *
 * @version  Rev 23.6.28  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */

/**
 * データフォームの要素定義
 *
 * @typedef {Object} dataForm
 * @property {Object} enableSearchName
 * @property {Object} minAmount
 * @property {Object} maxAmount
 */

//DateObj
//編集フラグ
let isModified_dataForm;
//セレクトボックス用のDeferredインタフェース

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
        //TODO: エラー画面で必要な処理がある場合ここに実装が必要です。
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandUpdate":
                //更新（コマンドリスト）
                asOnClick_update();
                break;

            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * TODO: 動作確認のためのダミーボタン用・後で消してください
     */


    /*--------------------
     * DateObj取得
     */
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    /*--------------------
     * 検索レイヤ表示用
     */

    /*--------------------
     * 承認段階 行追加／削除用
     */
    //行追加
    $(document).on("click", ".shoninStepArea .shonin-add-button", asClickShoninStepAddMethod);
    //行削除
    $(document).on("click", ".shoninStepArea .shonin-delete-button", asClickShoninStepDeleteMethod);

    /*--------------------
     * 承認依頼先 追加／削除用
     */
    //追加
    $(document).on("click", ".shoninOrderArea .shonin-add-button", asClickShoninOrderAddMethod);
    //削除
    $(document).on("click", ".shoninOrderArea .shonin-delete-button", asClickShoninOrderDeleteMethod);

    /*--------------------
     * データフォームイベント割り当て
     */
    //データフォーム：編集フラグの有効可
    $(document).on("change", "#dataForm input", function () {
        isModified_dataForm = true;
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
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        dataForm.reset();
    }
    //表示制御

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandDummy").removeClass("display-none");
    }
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
    if (isModified_dataForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "商品情報承認ルート登録"))) {
            return false;
        }
    }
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

/**
 * 承認段階追加
 */
function asClickShoninStepAddMethod() {
    let $shoninStepArea = $(".shoninStepArea");
    let $cloneArea = $shoninStepArea.last();
    let $targetArea;
    let num = $shoninStepArea.length;
    if (num < 5) {
        //複製元のボタン表示の変更
        if (num === 1) {
            //先頭行のみ
            $cloneArea.find(".shonin-add-button").addClass("display-none");
            $cloneArea.find(".shonin-modify-button").removeClass("display-none");
            $cloneArea.find(".shonin-delete-button").addClass("display-none");
        } else {
            $cloneArea.find(".shonin-add-button").addClass("display-none");
            $cloneArea.find(".shonin-modify-button").removeClass("display-none");
            $cloneArea.find(".shonin-delete-button").removeClass("display-none");
        }

        //複製先の表示の変更
        if (num < 4) {
            $targetArea = $shoninStepArea.eq(num - 1);
            $targetArea.clone(true).insertBefore($cloneArea);
            //2段階目以降の必須アイコンを削除
            $targetArea.find(".step-head").html((num + 1) + "段階目");
            //ボタンのIDを再設定
            $targetArea.find(".shonin-add-button").attr("id", "actionStepAdd_" + (num + 1));
            $targetArea.find(".shonin-modify-button").attr("id", "actionStepModify_" + (num + 1));
            $targetArea.find(".shonin-delete-button").attr("id", "actionStepDelete_" + (num + 1));
            //表示の変更
            $targetArea.find(".shonin-add-button").removeClass("display-none");
            $targetArea.find(".shonin-modify-button").addClass("display-none");
            $targetArea.find(".shonin-delete-button").addClass("display-none");
        }
    }
}

/**
 * 承認段階削除
 */
function asClickShoninStepDeleteMethod() {
    let $shoninStepArea = $(".shoninStepArea");
    let num = $shoninStepArea.length;
    if (num > 1) {
        $(this).parents(".shoninStepArea").remove();
    }
    $shoninStepArea.each(function (index) {
        if (index === 0) {
            //必須アイコンを維持
            $(this).find(".step-head span").html((index + 1) + "段階目");
        } else {
            $(this).find(".step-head").html((index + 1) + "段階目");
        }
        $(this).find(".shonin-add-button").attr("id", "actionStepAdd_" + (index + 1));
        $(this).find(".shonin-modify-button").attr("id", "actionStepModify_" + (index + 1));
        $(this).find(".shonin-delete-button").attr("id", "actionStepDelete_" + (index + 1));
    });

    //最終行に追加ボタンを表示
    $(".shoninStepArea:eq(-1)").find(".shonin-add-button").removeClass("display-none");

}

/**
 * 承認依頼先追加
 */
function asClickShoninOrderAddMethod() {
    const $targetArea = $(".shoninOrderArea");
    $targetArea.find(".shonin-add-button").addClass("display-none");
    $targetArea.find(".shonin-modify-button").removeClass("display-none");
    $targetArea.find(".shonin-delete-button").removeClass("display-none");

}

/**
 * 承認依頼先削除
 */
function asClickShoninOrderDeleteMethod() {
    const $targetArea = $(".shoninOrderArea");
    $targetArea.find(".shonin-add-button").removeClass("display-none");
    $targetArea.find(".shonin-modify-button").addClass("display-none");
    $targetArea.find(".shonin-delete-button").addClass("display-none");

}

//region index用の関数（商品情報承認ルート登録）

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageThinContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageThinContainer").addClass("display-none");
}

//endregion

//region update用の関数（更新処理）

/**
 * updateボタン押下時処理。
 */
function asOnClick_update() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_update() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_update()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_dataForm = false;

    //更新実行
    as_update(aspit.getFormData(dataForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_update() {
    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_update(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdate").addClass("display-none");
    //データエリアをクリア
    $("#dataArea").empty();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_update"
        , url: URL_UPDATE
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);

        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region delete用の関数（削除処理）

/**
 * deleteボタン押下時処理。
 */
function asOnClick_delete() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_delete() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 入力内容を検証する
    //if (!afValidate_delete()) {
    //    return;
    //}
    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    isModified_meisaiForm = false;

    //削除実行
    //TODO: ここで指定するフォームは削除対象データを含むフォームの為、本来は「meisaiForm」等
    as_delete(aspit.getFormData(searchForm, null, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_delete(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_delete"
        , url: URL_DELETE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
