/*以下、グローバル変数定義 */
/*global dataForm: false */
/*global URL_UPDATE: false */
/*global URL_DELETE: false */
/*global USER_TYPE: false */
/*global URL_LOAD_SEARCH_LAYER: false */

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

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchOtherUser_criteriaForm
 */

/**
 * 明細フォームの要素定義
 *
 * @typedef {Object} searchOtherUser_meisaiForm
 * @property {Object} currentSelected
 */

//DateObj
//編集フラグ
let isModified_dataForm;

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
            case "searchOtherUser_actionClearCriteria":
                //クリアボタン（ユーザ検索レイヤ固有版）
                searchOtherUser_criteriaForm.reset();
                break;
            case "searchOtherUser_actionSearch":
                //検索ボタン（ユーザ検索レイヤ固有版）
                let xMergeData = [{
                    "name": "search", "value": "1"
                }];
                asSearchOtherUserMeisai(aspit.getFormData(searchOtherUser_criteriaForm, xMergeData, null));
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    //ユーザ検索用
    let userCriteriaFactory = function () {
        return {"searchUserType": USER_TYPE === "3" ? "3,4" : USER_TYPE};
    };
    /*--------------------
     * 検索レイヤ表示用(承認担当ユーザ情報)
     */
    //ユーザ検索レイヤ表示
    aspit.addTextSearchLayer("user", "#actionStepModify_1, #actionStepAdd_1", 1, "#shonintantoUserId_1", "#shonintantoUserInfo_1", userCriteriaFactory);
    aspit.addTextSearchLayer("user", "#actionStepModify_2, #actionStepAdd_2", 1, "#shonintantoUserId_2", "#shonintantoUserInfo_2", userCriteriaFactory);
    aspit.addTextSearchLayer("user", "#actionStepModify_3, #actionStepAdd_3", 1, "#shonintantoUserId_3", "#shonintantoUserInfo_3", userCriteriaFactory);
    aspit.addTextSearchLayer("user", "#actionStepModify_4, #actionStepAdd_4", 1, "#shonintantoUserId_4", "#shonintantoUserInfo_4", userCriteriaFactory);
    aspit.addTextSearchLayer("user", "#actionStepModify_5, #actionStepAdd_5", 1, "#shonintantoUserId_5", "#shonintantoUserInfo_5", userCriteriaFactory);

    /*--------------------
     * 検索レイヤ表示用:固有版(承認依頼先ユーザ情報)
     */
    //ユーザ検索レイヤ表示
    $(document).on("click", "#actionOrderModify", function () {
        aspit.openSearchLayerSpecial(1, URL_LOAD_SEARCH_LAYER, "#loadSearchlayerModify");
    });
    $(document).on("click", "#actionOrderAdd", function () {
        aspit.openSearchLayerSpecial(1, URL_LOAD_SEARCH_LAYER, "#loadSearchlayerAdd");
    });

    //ページネーションイベント処理
    $(document).on("click", "#searchOtherUser_paginationArea .pagination-button", function () {
        let xName = "";
        switch (this.id) {
            case "searchOtherUser_meisai_first":
                xName = "first";
                break;
            case "searchOtherUser_meisai_prev":
                xName = "prev";
                break;
            case "searchOtherUser_meisai_next":
                xName = "next";
                break;
            case "searchOtherUser_meisai_last":
                xName = "last";
                break;
        }
        let xMergeData = [{
            "name": "search", "value": "0"
        }];
        asSearchOtherUserMeisai(aspit.getFormData(searchOtherUser_meisaiForm, xMergeData, xName));
    });
    $(document).on("change", "#searchOtherUser_meisai_page", function () {
        asSearchOtherUserMeisai(aspit.getFormData(searchOtherUser_meisaiForm, null, "page"));
    });

    //承認依頼先 選択時処理
    let $text = jQuery("#shoninOrderUserId");
    let $label = jQuery("#displayShoninOrderUser");
    let $code = jQuery("#shoninOrderKigyoCd");
    $(document).on("click", "#searchOtherUser_meisaiContainer span.link-text", function () {
        let $row = $(this).parent().parent();
        $text.val($row.find("input.record-value").val());
        $label.text($row.find("input.record-text").val());
        $code.val($row.find("input.record-code").val());
        aspit.closeLayer(1);

        //返却行のボタン表示変更
        $("#actionOrderModify").removeClass("display-none");
        $("#actionOrderDelete").removeClass("display-none");
        $("#actionOrderAdd").addClass("display-none");

    });

    /*--------------------
     * 承認段階 行追加／削除用
     */
    //行削除
    $(document).on("click", ".shoninStepArea .shonin-delete-button", asClickShoninStepDeleteMethod);

    /*--------------------
     * 承認依頼先 追加／削除用
     */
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "商品情報承認ルートマスタ登録"))) {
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
    /*
    ユーザ検索レイヤの返却値によって、承認段階が変化した場合
    ボタン部の表示を変更する
     */
    let $userInfo;
    let $userText;
    let $userId;
    let userIdBefore;
    let rowNum;
    const $shoninStepArea = $(".shoninStepArea");
    let num = $shoninStepArea.length;
    let $targetArea;
    let xNoneUserNameFlg;

    //メッセージを非表示
    asHideMainMessage();

    $shoninStepArea.each(function (index) {
        $userInfo = $(this).find(".userInfo");
        $userText = $(this).find(".userText");
        $userId = $(this).find(".shonintantoUserId");
        xNoneUserNameFlg = !aspit.notEmpty($userInfo.html()) && aspit.notEmpty($userId.val());

        if (xNoneUserNameFlg) {
            //ユーザ名が無い場合は比較用で一時的にラベルを当てはめる
            $userInfo.html($userId.val());
        }

        if ($userText.val() !== $userInfo.html()) {

            if (xNoneUserNameFlg) {
                //一時的に当てはめたラベルを削除する
                $userInfo.html("");
            }

            //ユーザID重複チェック
            rowNum = asUserDuplicateCheck(index + 1);
            if (rowNum !== 0) {

                //設定値を戻す
                userIdBefore = $userText.val();
                $userInfo.html(userIdBefore);

                if (userIdBefore !== "") {
                    $userId.val(userIdBefore.match(/\[(.+)]/)[1]);
                } else {
                    $userId.val("");
                }
                //メッセージの表示
                asShowMainMessage("承認担当ユーザの重複登録はできません");
                return true;
            }
            //ラベルの成形
            $userInfo.html("[" + $userId.val() + "]" + $userInfo.html());
            $userText.val($userInfo.html());

            //返却行のボタン表示変更
            $(this).find(".shonin-add-button").addClass("display-none");
            $(this).find(".shonin-modify-button").removeClass("display-none");
            if (index !== 0) {
                $(this).find(".shonin-delete-button").removeClass("display-none");
            } else {
                $(this).find(".shonin-delete-button").addClass("display-none");
            }

            //最終行変更／追加、4行以下の場合の場合、新規行を追加
            if (index + 1 === num && num < 5) {
                //新規行の追加
                $targetArea = $shoninStepArea.eq(-1);
                $targetArea.clone(true).insertBefore($targetArea);

                //次行の承認段階の表示初期化
                asResetShoninStep(index + 1);

            }
        }

        if (!aspit.notEmpty($userInfo.html()) && aspit.notEmpty($userId.val())) {
            $userInfo.html("[" + $userId.val() + "]");
        }

    });

    return true;
}

//endregion

//----- 以下、画面固有関数

/**
 * 対象承認段階の表示初期化
 */
function asResetShoninStep(num) {
    const $targetArea = $(".shoninStepArea");
    //承認段階の表示
    $targetArea.eq(num).find(".step-head").html((num + 1) + "段階目");
    //ボタンIDの再設定
    $targetArea.eq(num).find(".shonin-add-button").attr("id", "actionStepAdd_" + (num + 1));
    $targetArea.eq(num).find(".shonin-modify-button").attr("id", "actionStepModify_" + (num + 1));
    $targetArea.eq(num).find(".shonin-delete-button").attr("id", "actionStepDelete_" + (num + 1));
    //hidden値の再設定
    $targetArea.eq(num).find(".shonintantoUserId")
        .attr("id", "shonintantoUserId_" + (num + 1))
        .val("");
    $targetArea.eq(num).find(".userText")
        .attr("id", "shonintantoUserText_" + (num + 1))
        .val("");
    $targetArea.eq(num).find(".userInfo")
        .attr("id", "shonintantoUserInfo_" + (num + 1))
        .html("");
    $targetArea.eq(num).find(".shoninStep")
        .attr("id", "shoninStep_" + (num + 1))
        .val((num + 1));
    //ボタン表示
    $targetArea.eq(num).find(".shonin-add-button").removeClass("display-none");
    $targetArea.eq(num).find(".shonin-modify-button").addClass("display-none");
    $targetArea.eq(num).find(".shonin-delete-button").addClass("display-none");

}

/**
 * 承認段階削除
 */
function asClickShoninStepDeleteMethod() {
    let shoninStepAreaClass = ".shoninStepArea";
    const $shoninStepArea = $(shoninStepAreaClass);
    let $lastRow;
    let deleteShoninStep;
    let lastShoninStep;

    //削除行の承認段階
    deleteShoninStep = $(this).parents(".step-body").find(".shoninStep").val();
    if (deleteShoninStep !== "5") {
        //行削除
        $(this).parents(shoninStepAreaClass).remove();
    }

    //最終行を取得
    $lastRow = $shoninStepArea.eq(-1);
    //最終行の承認段階
    lastShoninStep = $lastRow.find(".shoninStep").val();

    //5段階目以外＋最終行に登録がある場合、または5段階目の削除の場合
    if ($lastRow.find(".shonintantoUserId").val() !== "" && deleteShoninStep !== "5") {
        //最終行をclone
        $lastRow.clone(true).insertBefore($lastRow);
    }

    //対象承認段階の表示初期化
    asResetShoninStep(lastShoninStep - 1);

    //ID連番の再設定
    $(shoninStepAreaClass).each(function (index) {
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
            $(this).find(".userText")
                .attr("id", "shonintantoUserText_" + (index + 1));
            $(this).find(".userInfo")
                .attr("id", "shonintantoUserInfo_" + (index + 1));
            $(this).find(".shoninStep")
                .attr("id", "shoninStep_" + (index + 1))
                .val(index + 1);
        }
    });

}

/**
 * 承認依頼先削除
 */
function asClickShoninOrderDeleteMethod() {
    const $targetArea = $(".shoninOrderArea");
    $targetArea.find(".shonin-add-button").removeClass("display-none");
    $targetArea.find(".shonin-modify-button").addClass("display-none");
    $targetArea.find(".shonin-delete-button").addClass("display-none");
    $targetArea.find("#displayShoninOrderUser").html("");
    $targetArea.find("#shoninOrderUserId").val("");
    $targetArea.find("#shoninOrderKigyoCd").val("");
}

/**
 * ユーザID重複チェック
 */
function asUserDuplicateCheck(rowNum) {

    let userIdArray = [];

    $(".shonintantoUserId").each(function (index) {
        userIdArray.push($(this).val());
    });

    let setArray = new Set(userIdArray);
    if (setArray.size === userIdArray.length) {
        //重複がない場合、0を返す
        rowNum = 0;
    }
    return rowNum;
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
    $("#commandUpdate, #commandDelete, #commandWindowClose").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_update", url: URL_UPDATE, data: vData, success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @typedef {int} resultCode
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);

            if (json.resultCode === CODE_INSERT_SUCCESSFUL) {
                //新規登録時は完了メッセージの表示のみとする
                $("#dataForm").remove();
            } else {
                //コマンドボタン表示
                $("#commandUpdate, #commandDelete").removeClass("display-none");
            }

            // FMF250の検索実行(検索明細が表示されている場合のみ)
            windowFmf250 = window.opener;
            if (windowFmf250.$("#resultContainer").children().length) {
                windowFmf250.$("#actionSearch").trigger("click");
            }

        }, error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            $("#dataForm").remove();
        }, complete: () => { // 共通後処理
            //「閉じる」コマンドボタン表示
            $("#commandWindowClose").removeClass("display-none");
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
    isModified_dataForm = false;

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
    //コマンドボタンを非表示
    $("#commandUpdate, #commandDelete, #commandWindowClose").addClass("display-none");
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
            $("#commandWindowClose").removeClass("display-none");
        }
    });
}

//endregion

//region ユーザ検索レイヤ：個別版用の関数（明細画面）
/**
 * 検索ボタン押下時処理（入力条件検証済）。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asSearchOtherUserMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細部をクリア
    $("#searchOtherUser_meisaiContainer").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#searchOtherUser_meisaiContainer",
        name: "aspitSearchOtherUser.searchMeisai",
        url: searchOtherUser_criteriaForm.action,
        data: vData,
        success: function () {
            //明細表示＆縦位置調整
            let $xLayerContainer = $("#layerLevel" + searchOtherUser_criteriaForm.layerLevel.value + "Container");
            aspit.adjustLayerVerticalPosition($xLayerContainer, vData["layerTop"]);
        },
        error: function (responseText) {
            //Ajaxエラー
            $("body").empty().append(responseText);
        },
        complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
