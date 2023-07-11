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

//FMF250画面
let windowFmf250;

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
            case "commandUpdate":
                //更新、登録（コマンドリスト）
                asOnClick_update();
                break;

            case "commandDelete":
                //削除（コマンドリスト）
                asOnClick_delete();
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
     * DateObj取得
     */
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */

    //ユーザ検索用
    let userCriteriaFactory = function () {
        return {"searchUserType": "3"};
    };
    /*--------------------
     * 検索レイヤ表示用(承認担当ユーザ情報)
     */
    //ユーザ検索レイヤ表示
    aspit.addTextSearchLayer("user", "#actionStepModify_1", 1, "#shonintantoUserId_1", "#shonintantoUserInfo_1", userCriteriaFactory);
    aspit.addTextSearchLayer("user", "#actionStepModify_2, #actionStepAdd_2", 1, "#shonintantoUserId_2", "#shonintantoUserInfo_2", userCriteriaFactory);
    aspit.addTextSearchLayer("user", "#actionStepModify_3, #actionStepAdd_3", 1, "#shonintantoUserId_3", "#shonintantoUserInfo_3", userCriteriaFactory);
    aspit.addTextSearchLayer("user", "#actionStepModify_4, #actionStepAdd_4", 1, "#shonintantoUserId_4", "#shonintantoUserInfo_4", userCriteriaFactory);

    /*--------------------
     * 検索レイヤ表示用(承認依頼先ユーザ情報)
     */
    //ユーザ検索レイヤ表示
    aspit.addTextSearchLayer("user", ".shoninOrderUserSearch", 1, "#shoninOrderUser", "#displayShoninOrderUser", userCriteriaFactory);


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
            //2段階目以降の必須アイコンごと置き換え
            $targetArea.find(".step-head").html((num + 1) + "段階目");
            //ボタンのIDを再設定
            $targetArea.find(".shonin-add-button").attr("id", "actionStepAdd_" + (num + 1));
            $targetArea.find(".shonin-modify-button").attr("id", "actionStepModify_" + (num + 1));
            $targetArea.find(".shonin-delete-button").attr("id", "actionStepDelete_" + (num + 1));
            //表示の変更
            $targetArea.find(".shonin-add-button").removeClass("display-none");
            $targetArea.find(".shonin-modify-button").addClass("display-none");
            $targetArea.find(".shonin-delete-button").addClass("display-none");
            //hidden値の初期化
            $targetArea.find(".shonintantoUserId")
                .attr("id", "shonintantoUserId_" + (num + 1))
                .val("");
            $targetArea.find(".userInfo")
                .attr("id", "shonintantoUserInfo_" + (num + 1))
                .html("");
            $targetArea.find(".shoninStep")
                .attr("id", "shoninStep_" + (num + 1))
                .val(num + 1);
        }
    }
}

/**
 * 承認段階削除
 */
function asClickShoninStepDeleteMethod() {
    const target = ".shoninStepArea";
    const $shoninStepArea = $(target);
    if ($shoninStepArea.length > 1) {
        $(this).parents(".shoninStepArea").remove();
    }

    $(target).each(function (index) {
        //1段階目は再設定から除外する
        if (index > 0) {
            $(this).find(".step-head").html(String(index + 1) + "段階目");
            //ボタンIDの再設定
            $(this).find(".shonin-add-button").attr("id", "actionStepAdd_" + (index + 1));
            $(this).find(".shonin-modify-button").attr("id", "actionStepModify_" + (index + 1));
            $(this).find(".shonin-delete-button").attr("id", "actionStepDelete_" + (index + 1));
            //hidden値の再設定
            $(this).find(".shonintantoUserId")
                .attr("id", "shonintantoUserId_" + (index + 1));
            $(this).find(".userInfo")
                .attr("id", "shonintantoUserInfo_" + (index + 1));
            $(this).find(".shoninStep")
                .attr("id", "shoninStep_" + (index + 1))
                .val(index + 1);

        }
    });

    //最終行に追加ボタンを表示
    $(target).eq(-1).find(".shonin-add-button").removeClass("display-none");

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
    $targetArea.find("#shonintantoUserInfo_" + (num + 1)).html("");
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
    //引継ぎ値の食材承認ルートコード
    let $takeoverShoninRouteCode = $("#initialShoninRouteCode").val();
    if (!$takeoverShoninRouteCode) {
        //登録モードのみ
        //承認ルートコード：必須チェック
        let $shoninRouteCode = $("#shoninRouteCode");
        if (!aspit.validateNotEmpty($shoninRouteCode, "承認ルートコード")) {
            return false;
        }
        //承認ルートコード：コード判定
        if (!aspit.validateNumericCode1($shoninRouteCode, "承認ルートコード", 8)) {
            return false;
        }
    }

    //承認ルート名：必須チェック
    let $shoninRouteName = $("#shoninRouteName");
    if (!aspit.validateNotEmpty($shoninRouteName, "承認ルート名")) {
        return false;
    }
    //承認ルート名：最大長チェック
    if (!aspit.validateMaxLength($shoninRouteName, "承認ルート名", 40)) {
        return false;
    }

    //承認段階：1段階目必須チェック
    let $shonintantoUserId_1 = $("#shonintantoUserId_1");
    if (!aspit.validateNotEmpty($shonintantoUserId_1, "1段階目")) {
        return false;
    }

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
    $("#commandUpdate , #commandDelete").addClass("display-none");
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

            //fmf250の検索実行
            let windowFmf250 = window.opener;
            windowFmf250.$("#actionSearch").trigger("click");

        }, error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: () => { // 共通後処理
            //コマンドボタン表示
            $("#commandUpdate , #commandDelete").removeClass("display-none");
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
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    isModified_meisaiForm = false;

    //削除実行
    as_delete(aspit.getFormData(dataForm, null, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_delete(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_delete", url: URL_DELETE, data: vData, success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);

            //fmf250の検索実行
            let windowFmf250 = window.opener;
            windowFmf250.$("#actionSearch").trigger("click");

        }, error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));

        }, complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();

            $("#dataForm").remove();
            $("#commandDelete").remove();
            $("#commandUpdate").remove();

        }
    });
}

//endregion
