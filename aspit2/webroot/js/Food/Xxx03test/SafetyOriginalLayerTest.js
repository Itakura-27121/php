/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global URL_UPDATE: false */

/**
 * 「食の安心オリジナル検索レイヤのテスト」画面用JavaScriptファイル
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
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                asToggleSearchBlock();
                break;
            case "commandUpdate":
                //更新処理ではなく送信テスト（コマンドリスト）
                asOnClick_update();
                break;
        }
        window.setTimeout(() => {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    $(document).on("click", "#makerSearch", () => {
        aspit.openSfMakerSearchLayer("makerNameArea", "makerName");
    });

    $(document).on("click", "#jicfsSearch", () => {
        aspit.openSfJicfsSearchLayer("jicfsArea", "jicfsCode", "jicfsName");
    });

    $(document).on("click", "#jicfsSearchSingle", () => {
        aspit.openSfJicfsSingleSearchLayer("jicfsSingleCode", "jicfsSingleName");
    });

    //削除ボタン押下時処理
    $(document).on("click", "div.sf-maker-name-area div.delete, div.sf-jicfs-area div.delete", (event) => {
        $(event.target).parent().remove();
    });

    //hiddenの名称項目に値がセットされたとき、ラベル項目に同じ値を表示する・・・というのをやってみたテスト
    $(document).on("change", "#jicfsSingleName", (event) => {
        $("#jicfsSingleNameLabel").text($(event.target).val());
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

//endregion

//region update用の関数（更新処理）

/**
 * updateボタン押下時処理。
 */
function asOnClick_update() {
    //一番上にスクロールさせる
    aspit.scrollTop();

    //更新実行
    as_update(aspit.getFormData(searchForm));
}


/**
 * 更新ではなく送信テスト実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_update(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_update"
        , url: URL_UPDATE
        , data: vData
        , success: json => alert("ログファイルを確認してください。")
        , error: () => asShowMainMessage(getAspitMessage(CODE_DB_ERROR))
        , complete: () => aspit.closeLoadingWait()
    });
}

//endregion

// //region あとで共通に移動させる
//
// const SEARCH_LAYER_LEVEL = 3;
// const SEARCH_LAYER_WRAPPER = $("#layerLevel3Container");
//
// /**
//  * メーカー検索レイヤを表示する処理。
//  *
//  * @param {string} targetId メーカー検索の選択結果を反映させる<div>領域のid
//  * @param {string} nameName 選択結果を格納するメーカー名の<input type=hidden>のname
//  */
// function openMakerSearchLayer(targetId, nameName) {
//     aspit.log("openMakerSearchLayer(" + targetId + ", " + nameName + ")");
//     const $target = jQuery("#" + targetId);
//     if ($target.length === 0) {
//         //反映させる<div>領域が無い場合は検索レイヤを表示しない。
//         return;
//     }
//     const xData = {
//         "_csrfToken": formMakerSearchLayer._csrfToken.value,
//         "targetId": targetId,
//         "nameName": nameName
//     };
//     //処理待ち画像表示
//     aspit.openLoadingWait();
//     //明細Div・レイヤラッパーをクリア
//     SEARCH_LAYER_WRAPPER.empty();
//     //Ajax呼び出し
//     aspit.load({
//         selector: SEARCH_LAYER_WRAPPER.selector,
//         name: "openMakerSearchLayer",
//         url: formMakerSearchLayer.action,
//         data: xData,
//         success: () => initializeMakerSearchLayer(targetId, nameName),
//         error: (responseText) => $("body").empty().append(responseText),
//         complete: () => aspit.closeLoadingWait()
//     });
// }
//
// /**
//  * メーカー検索レイヤの初期化処理。
//  *
//  * @param {string} targetId メーカー検索の選択結果を反映させる<div>領域のid
//  * @param {string} nameName 選択結果を格納するメーカー名の<input type=hidden>のname
//  */
// function initializeMakerSearchLayer(targetId, nameName) {
//     aspit.log("initializeMakerSearchLayer(" + targetId + ", " + nameName + ")");
//     /*--------------------
//      * ローカル変数初期化
//      */
//     const $target = $("#" + targetId);
//     const $buttons = $(".text-button, .image-button");
//     const $meisaiContainer = $("#searchSfMaker_meisaiContainer");
//     //ボタン連打対応のロック処理
//     const xLockButtons = () => $buttons.prop("disabled", true);
//     //xLockButtonsのアンロック処理
//     const xUnlockButtons = () => window.setTimeout(() => $buttons.prop("disabled", false), 100);
//     //検索ボタン押下時のバリデーション
//     const xValidateForm = () => {
//         //名称：全角文字数チェック(30)
//         const $name = $(searchSfMaker_criteriaForm.name);
//         if (!aspit.validateMaxLength($name, "名称", 30)) {
//             return false;
//         }
//         //OK
//         return true;
//     };
//     //検索処理
//     const xSearchMeisai = (vData) => {
//         aspit.openLoadingWait();
//         $meisaiContainer.empty();
//         aspit.load({
//             selector: "#searchSfMaker_meisaiContainer"
//             , name: "searchSfMaker.searchMeisai"
//             , url: searchSfMaker_criteriaForm.action
//             , data: vData
//             , success: () => {
//                 aspit.adjustLayerVerticalPosition(SEARCH_LAYER_WRAPPER);
//                 //チェックボックスの初期化
//                 $meisaiContainer.find("input.checkbox").each((index, element) => {
//                     const $checkbox = $(element);
//                     const xName = $checkbox.data("name");
//                     if ($target.find(`div[data-name='${xName}']`).length) {
//                         $checkbox.prop("checked", true);
//                     }
//                 });
//             }
//             , error: (responseText) => $("body").empty().append(responseText)
//             , complete: () => aspit.closeLoadingWait()
//         });
//     };
//     /*--------------------
//      * イベントのアクション割り当て
//      */
//     //クリアボタン押下時処理
//     $("#searchSfMaker_actionClearCriteria").on("click", () => {
//         xLockButtons();
//         searchSfMaker_criteriaForm.reset();
//         xUnlockButtons();
//     });
//     //検索ボタン押下時処理
//     $("#searchSfMaker_actionSearch").on("click", () => {
//         xLockButtons();
//         if (xValidateForm()) {
//             xSearchMeisai(aspit.getFormData(searchSfMaker_criteriaForm));
//         }
//         xUnlockButtons();
//     });
//     //ページネーションイベント処理
//     $meisaiContainer.on("click", "#searchSfMaker_paginationArea .pagination-button", (event) => {
//         xLockButtons();
//         searchSfMaker_meisaiForm.currentSelected.value = xGetCurrentSelected();
//         var xName = "";
//         switch (event.target.id) {
//             case "searchSfMaker_meisai_first":
//                 xName = "first";
//                 break;
//             case "searchSfMaker_meisai_prev":
//                 xName = "prev";
//                 break;
//             case "searchSfMaker_meisai_next":
//                 xName = "next";
//                 break;
//             case "searchSfMaker_meisai_last":
//                 xName = "last";
//                 break;
//         }
//         xSearchMeisai(aspit.getFormData(searchSfMaker_meisaiForm, null, xName));
//         xUnlockButtons();
//     });
//     //チェックボックス押下時処理
//     $meisaiContainer.on("click", "input.checkbox", (event) => {
//         const xName = $(event.target).data("name");
//         if (event.target.checked) {
//             const $row = $("<div>").attr("data-name", xName);
//             $row.append($("<div>").addClass("name").text(xName));
//             $row.append($("<div>").addClass("delete").text("削除"));
//             $row.append($("<input type='hidden'>").attr("name", nameName + "[]").val(xName));
//             $target.append($row);
//         } else {
//             $target.find(`div[data-name='${xName}']`).remove();
//         }
//     });
//     /*-
//      * イベントのアクション割り当てココマデ
//      *------------------------------*/
//     aspit.openLayer(SEARCH_LAYER_LEVEL);
// }
//
// /**
//  * JICFSカテゴリ検索レイヤを表示する処理。
//  *
//  * @param {string} targetId メーカー検索の選択結果を反映させる<div>領域のid
//  * @param {string} codeName 選択結果を格納するJICFSカテゴリCDの<input type=hidden>のname
//  * @param {string} nameName 選択結果を格納するJICFSカテゴリ名の<input type=hidden>のname
//  */
// function openJicfsSearchLayer(targetId, codeName, nameName) {
//     aspit.log("openJicfsSearchLayer(" + targetId + ", " + codeName + ", " + nameName + ")");
//     const $target = jQuery("#" + targetId);
//     if ($target.length === 0) {
//         //反映させる<div>領域が無い場合は検索レイヤを表示しない。
//         return;
//     }
//     const xData = {
//         "_csrfToken": formJicfsSearchLayer._csrfToken.value,
//         "targetId": targetId,
//         "codeName": codeName,
//         "nameName": nameName
//     };
//     openJicfsSearchLayerAjax(xData, "openJicfsSearchLayer", targetId, codeName, nameName);
// }
//
// /**
//  JICFSカテゴリ検索レイヤを表示する処理のAjax呼び出し部分。
//  *
//  * @param {object} vData 送信データ
//  * @param {string} vName 処理名
//  * @param {string} targetId メーカー検索の選択結果を反映させる<div>領域のid
//  * @param {string} codeName 選択結果を格納するJICFSカテゴリCDの<input type=hidden>のname
//  * @param {string} nameName 選択結果を格納するJICFSカテゴリ名の<input type=hidden>のname
//  */
// function openJicfsSearchLayerAjax(vData, vName, targetId, codeName, nameName) {
//     //処理待ち画像表示
//     aspit.openLoadingWait();
//     //明細Div・レイヤラッパーをクリア
//     SEARCH_LAYER_WRAPPER.empty();
//     //Ajax呼び出し
//     aspit.load({
//         selector: SEARCH_LAYER_WRAPPER.selector,
//         name: vName,
//         url: formJicfsSearchLayer.action,
//         data: vData,
//         success: () => initializeJicfsSearchLayer(targetId, codeName, nameName),
//         error: (responseText) => $("body").empty().append(responseText),
//         complete: () => aspit.closeLoadingWait()
//     });
// }
//
// /**
//  * メーカー検索レイヤの初期化処理。
//  *
//  * @param {string} targetId メーカー検索の選択結果を反映させる<div>領域のid
//  * @param {string} codeName 選択結果を格納するJICFSカテゴリCDの<input type=hidden>のname
//  * @param {string} nameName 選択結果を格納するJICFSカテゴリ名の<input type=hidden>のname
//  */
// function initializeJicfsSearchLayer(targetId, codeName, nameName) {
//     aspit.log("initializeJicfsSearchLayer(" + targetId + ", " + codeName + ", " + nameName + ")");
//     /*--------------------
//      * ローカル変数初期化
//      */
//     const $target = $("#" + targetId);
//     const $buttons = $(".text-button, span.link-text");
//     const $detailTable = $("#searchSfJicfs_searchLayerDetailTable");
//     //ボタン連打対応のロック処理
//     const xLockButtons = () => $buttons.prop("disabled", true);
//     //xLockButtonsのアンロック処理
//     const xUnlockButtons = () => window.setTimeout(() => $buttons.prop("disabled", false), 100);
//     /*--------------------
//      * イベントのアクション割り当て
//      */
//     //展開ボタン押下時処理
//     $detailTable.on("click", "div.extract", (event) => {
//         xLockButtons();
//         const xData = {
//             "_csrfToken": formJicfsSearchLayer._csrfToken.value,
//             "level": $(event.target).data("level"),
//             "code1": $(event.target).data("code1"),
//             "code2": $(event.target).data("code2"),
//             "code3": $(event.target).data("code3")
//         };
//         openJicfsSearchLayerAjax(xData, "onClickDivExtract", targetId, codeName, nameName);
//         xUnlockButtons();
//     });
//     //パンくずリストのリンク押下時処理
//     $("#searchSfJicfs_breadcrumbList").on("click", "span.link-text", (event) => {
//         xLockButtons();
//         const xData = {
//             "_csrfToken": formJicfsSearchLayer._csrfToken.value,
//             "level": $(event.target).data("level"),
//             "code1": $(event.target).data("code1"),
//             "code2": $(event.target).data("code2"),
//             "code3": $(event.target).data("code3")
//         };
//         openJicfsSearchLayerAjax(xData, "onClickSpanLinkText", targetId, codeName, nameName);
//         xUnlockButtons();
//     });
//     //チェックボックス押下時処理
//     $detailTable.on("click", "input.checkbox", (event) => {
//         const xCode = $(event.target).data("code");
//         const xName = $(event.target).data("name");
//         if (event.target.checked) {
//             const $row = $("<div>").attr("data-name", xName);
//             $row.append($("<div>").addClass("name").text(xName));
//             $row.append($("<div>").addClass("delete").text("削除"));
//             $row.append($("<input type='hidden'>").attr("name", codeName + "[]").val(xCode));
//             $row.append($("<input type='hidden'>").attr("name", nameName + "[]").val(xName));
//             $target.append($row);
//         } else {
//             $target.find(`div[data-name='${xName}']`).remove();
//         }
//     });
//     /*-
//      * イベントのアクション割り当てココマデ
//      *------------------------------*/
//     //チェックボックスの初期化
//     $detailTable.find("input.checkbox").each((index, element) => {
//         const $checkbox = $(element);
//         const xName = $checkbox.data("name");
//         if ($target.find(`div[data-name='${xName}']`).length) {
//             $checkbox.prop("checked", true);
//         }
//     });
//     aspit.openLayer(SEARCH_LAYER_LEVEL);
// }
//
// //endregion
