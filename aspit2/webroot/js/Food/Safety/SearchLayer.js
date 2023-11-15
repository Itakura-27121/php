/*以下、グローバル変数定義 */
/*global formMakerSearchLayer: false */
/*global formJicfsSearchLayer: false */
/*global searchSfMaker_criteriaForm: false */
/*global searchSfMaker_meisaiForm: false */

/**
 * 食材ファイルアップロードレイヤ用JavaScript関数ファイル
 *
 * このファイルの修正時は webroot/js/Food/aspit_Revision.php を更新すること！！
 *
 * ※このJSファイルではaspitグローバルオブジェクトに直接以下の関数を追加する。
 * ・aspit.openSfMakerSearchLayer(targetId, nameName)
 * ・aspit.initializeSfMakerSearchLayer(targetId, nameName)
 *
 * @version webroot/js/Food/aspit_Food.js.historyを参照
 */


/**
 * メーカー検索レイヤを表示する処理。
 *
 * @param {string} targetId メーカー検索の選択結果を反映させる<div>領域のid
 * @param {string} nameName 選択結果を格納するメーカー名の<input type=hidden>のname
 */
Aspit.prototype.openSfMakerSearchLayer = function (targetId, nameName) {
    aspit.log("aspit.openSfMakerSearchLayer(" + targetId + ", " + nameName + ")");
    const SEARCH_LAYER_WRAPPER = $("#layerLevel3Container");
    const $target = jQuery("#" + targetId);
    if ($target.length === 0) {
        //反映させる<div>領域が無い場合は検索レイヤを表示しない。
        return;
    }
    const xData = {
        "_csrfToken": formMakerSearchLayer._csrfToken.value,
        "targetId": targetId,
        "nameName": nameName
    };
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・レイヤラッパーをクリア
    SEARCH_LAYER_WRAPPER.empty();
    //Ajax呼び出し
    aspit.load({
        selector: SEARCH_LAYER_WRAPPER.selector,
        name: "openMakerSearchLayer",
        url: formMakerSearchLayer.action,
        data: xData,
        success: () => aspit.initializeSfMakerSearchLayer(targetId, nameName),
        error: (responseText) => $("body").empty().append(responseText),
        complete: () => aspit.closeLoadingWait()
    });
};

/**
 * メーカー検索レイヤの初期化処理。
 *
 * @param {string} targetId メーカー検索の選択結果を反映させる<div>領域のid
 * @param {string} nameName 選択結果を格納するメーカー名の<input type=hidden>のname
 */
Aspit.prototype.initializeSfMakerSearchLayer = function (targetId, nameName) {
    aspit.log("aspit.initializeSfMakerSearchLayer(" + targetId + ", " + nameName + ")");
    /*--------------------
     * ローカル変数初期化
     */
    const SEARCH_LAYER_LEVEL = 3;
    const SEARCH_LAYER_WRAPPER = $("#layerLevel3Container");
    const $target = $("#" + targetId);
    const $buttons = $(".text-button, .image-button");
    const $meisaiContainer = $("#searchSfMaker_meisaiContainer");
    //ボタン連打対応のロック処理
    const xLockButtons = () => $buttons.prop("disabled", true);
    //xLockButtonsのアンロック処理
    const xUnlockButtons = () => window.setTimeout(() => $buttons.prop("disabled", false), 100);
    //検索ボタン押下時のバリデーション
    const xValidateForm = () => {
        //名称：全角文字数チェック(30)
        const $name = $(searchSfMaker_criteriaForm.name);
        if (!aspit.validateMaxLength($name, "名称", 30)) {
            return false;
        }
        //OK
        return true;
    };
    //検索処理
    const xSearchMeisai = (vData) => {
        aspit.openLoadingWait();
        $meisaiContainer.empty();
        aspit.load({
            selector: "#searchSfMaker_meisaiContainer"
            , name: "searchSfMaker.searchMeisai"
            , url: searchSfMaker_criteriaForm.action
            , data: vData
            , success: () => {
                aspit.adjustLayerVerticalPosition(SEARCH_LAYER_WRAPPER);
                //チェックボックスの初期化
                $meisaiContainer.find("input.checkbox").each((index, element) => {
                    const $checkbox = $(element);
                    const xName = $checkbox.data("name");
                    if ($target.find(`div[data-name='${xName}']`).length) {
                        $checkbox.prop("checked", true);
                    }
                });
            }
            , error: (responseText) => $("body").empty().append(responseText)
            , complete: () => aspit.closeLoadingWait()
        });
    };
    /*--------------------
     * イベントのアクション割り当て
     */
    //クリアボタン押下時処理
    $("#searchSfMaker_actionClearCriteria").on("click", () => {
        xLockButtons();
        searchSfMaker_criteriaForm.reset();
        xUnlockButtons();
    });
    //検索ボタン押下時処理
    $("#searchSfMaker_actionSearch").on("click", () => {
        xLockButtons();
        if (xValidateForm()) {
            xSearchMeisai(aspit.getFormData(searchSfMaker_criteriaForm));
        }
        xUnlockButtons();
    });
    //ページネーションイベント処理
    $meisaiContainer.on("click", "#searchSfMaker_paginationArea .pagination-button", (event) => {
        xLockButtons();
        let xName = "";
        switch (event.currentTarget.id) {
            case "searchSfMaker_meisai_first":
                xName = "first";
                break;
            case "searchSfMaker_meisai_prev":
                xName = "prev";
                break;
            case "searchSfMaker_meisai_next":
                xName = "next";
                break;
            case "searchSfMaker_meisai_last":
                xName = "last";
                break;
        }
        xSearchMeisai(aspit.getFormData(searchSfMaker_meisaiForm, null, xName));
        xUnlockButtons();
    });
    $meisaiContainer.on("change", "#searchSfMaker_meisai_page", (event) => {
        xLockButtons();
        xSearchMeisai(aspit.getFormData(searchSfMaker_meisaiForm, null, "page"));
        xUnlockButtons();
    });
    //チェックボックス押下時処理
    $meisaiContainer.on("click", "input.checkbox", (event) => {
        const xName = $(event.currentTarget).data("name");
        if (event.currentTarget.checked) {
            const $row = $("<div>").attr("data-name", xName);
            $row.append($("<div>").addClass("name").text(xName));
            $row.append($("<div>").addClass("delete").text("削除"));
            $row.append($("<input type='hidden'>").attr("name", nameName + "[]").val(xName));
            $target.append($row);
        } else {
            $target.find(`div[data-name='${xName}']`).remove();
        }
    });
    /*-
     * イベントのアクション割り当てココマデ
     *------------------------------*/
    aspit.openLayer(SEARCH_LAYER_LEVEL);
};

/**
 * JICFSカテゴリ選択レイヤを表示する処理。
 *
 * @param {string} targetId メーカー検索の選択結果を反映させる<div>領域のid
 * @param {string} codeName 選択結果を格納するJICFSカテゴリCDの<input type=hidden>のname
 * @param {string} nameName 選択結果を格納するJICFSカテゴリ名の<input type=hidden>のname
 */
Aspit.prototype.openSfJicfsSearchLayer = function (targetId, codeName, nameName) {
    aspit.log("aspit.openSfJicfsSearchLayer(" + targetId + ", " + codeName + ", " + nameName + ")");
    const $target = jQuery("#" + targetId);
    if ($target.length === 0) {
        //反映させる<div>領域が無い場合は検索レイヤを表示しない。
        return;
    }
    const xData = {
        "_csrfToken": formJicfsSearchLayer._csrfToken.value,
        "single": 0,
        "targetId": targetId,
        "codeName": codeName,
        "nameName": nameName
    };
    aspit.openSfJicfsSearchLayerAjax(xData, "openSfJicfsSearchLayer", targetId, codeName, nameName);
};

/**
 * JICFSカテゴリ検索レイヤを表示する処理のAjax呼び出し部分。
 * @param {object} vData 送信データ
 * @param {string} vName 処理名
 * @param {string} targetId メーカー検索の選択結果を反映させる<div>領域のid
 * @param {string} codeName 選択結果を格納するJICFSカテゴリCDの<input type=hidden>のname
 * @param {string} nameName 選択結果を格納するJICFSカテゴリ名の<input type=hidden>のname
 */
Aspit.prototype.openSfJicfsSearchLayerAjax = function (vData, vName, targetId, codeName, nameName) {
    const SEARCH_LAYER_WRAPPER = $("#layerLevel3Container");
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・レイヤラッパーをクリア
    SEARCH_LAYER_WRAPPER.empty();
    //Ajax呼び出し
    aspit.load({
        selector: SEARCH_LAYER_WRAPPER.selector,
        name: vName,
        url: formJicfsSearchLayer.action,
        data: vData,
        success: () => aspit.initializeSfJicfsSearchLayer(targetId, codeName, nameName),
        error: (responseText) => $("body").empty().append(responseText),
        complete: () => aspit.closeLoadingWait()
    });
};

/**
 * JICFSカテゴリ検索レイヤの初期化処理。
 *
 * @param {string} targetId メーカー検索の選択結果を反映させる<div>領域のid
 * @param {string} codeName 選択結果を格納するJICFSカテゴリCDの<input type=hidden>のname
 * @param {string} nameName 選択結果を格納するJICFSカテゴリ名の<input type=hidden>のname *
 */
Aspit.prototype.initializeSfJicfsSearchLayer = function (targetId, codeName, nameName) {
    aspit.log("aspit.initializeSfJicfsSearchLayer(" + targetId + ", " + codeName + ", " + nameName + ")");
    /*--------------------
     * ローカル変数初期化
     */
    const SEARCH_LAYER_LEVEL = 3;
    const $target = $("#" + targetId);
    const $buttons = $(".text-button, span.link-text");
    const $detailTable = $("#searchSfJicfs_searchLayerDetailTable");
    //ボタン連打対応のロック処理
    const xLockButtons = () => $buttons.prop("disabled", true);
    //xLockButtonsのアンロック処理
    const xUnlockButtons = () => window.setTimeout(() => $buttons.prop("disabled", false), 100);
    /*--------------------
     * イベントのアクション割り当て
     */
    //展開ボタン押下時処理
    $detailTable.on("click", "div.extract", (event) => {
        xLockButtons();
        const xData = {
            "_csrfToken": formJicfsSearchLayer._csrfToken.value,
            "single": 0,
            "level": $(event.currentTarget).data("level"),
            "code1": $(event.currentTarget).data("code1"),
            "code2": $(event.currentTarget).data("code2"),
            "code3": $(event.currentTarget).data("code3")
        };
        aspit.openSfJicfsSearchLayerAjax(xData, "onClickDivExtract", targetId, codeName, nameName);
        xUnlockButtons();
    });
    //パンくずリストのリンク押下時処理
    $("#searchSfJicfs_breadcrumbList").on("click", "span.link-text", (event) => {
        xLockButtons();
        const xData = {
            "_csrfToken": formJicfsSearchLayer._csrfToken.value,
            "single": 0,
            "level": $(event.currentTarget).data("level"),
            "code1": $(event.currentTarget).data("code1"),
            "code2": $(event.currentTarget).data("code2"),
            "code3": $(event.currentTarget).data("code3")
        };
        aspit.openSfJicfsSearchLayerAjax(xData, "onClickSpanLinkText", targetId, codeName, nameName);
        xUnlockButtons();
    });
    //チェックボックス押下時処理
    $detailTable.on("click", "input.checkbox", (event) => {
        const xCode = $(event.currentTarget).data("code");
        const xName = $(event.currentTarget).data("name");
        if (event.currentTarget.checked) {
            const $row = $("<div>").attr("data-name", xName);
            $row.append($("<div>").addClass("name").text(xName));
            $row.append($("<div>").addClass("delete").text("削除"));
            $row.append($("<input type='hidden'>").attr("name", codeName + "[]").val(xCode));
            $row.append($("<input type='hidden'>").attr("name", nameName + "[]").val(xName));
            $target.append($row);
        } else {
            $target.find(`div[data-name='${xName}']`).remove();
        }
    });
    /*-
     * イベントのアクション割り当てココマデ
     *------------------------------*/
    //チェックボックスの初期化
    $detailTable.find("input.checkbox").each((index, element) => {
        const $checkbox = $(element);
        const xName = $checkbox.data("name");
        if ($target.find(`div[data-name='${xName}']`).length) {
            $checkbox.prop("checked", true);
        }
    });
    aspit.openLayer(SEARCH_LAYER_LEVEL);
};

/**
 * JICFSカテゴリ選択レイヤを表示する処理（単一選択用）。
 *
 * @param {string} codeId 選択結果を格納するJICFSカテゴリCDのId
 * @param {string} nameId 選択結果を格納するJICFSカテゴリ名のId
 */
Aspit.prototype.openSfJicfsSingleSearchLayer = function (codeId, nameId) {
    aspit.log("aspit.openSfJicfsSingleSearchLayer(" + codeId + ", " + nameId + ")");
    if ($("#" + codeId).length === 0) {
        //選択したコードの格納先が無い場合は検索レイヤを表示しない。
        return;
    }
    const xData = {
        "_csrfToken": formJicfsSearchLayer._csrfToken.value,
        "single": 1,
        "codeId": codeId,
        "nameId": nameId
    };
    aspit.openSfJicfsSingleSearchLayerAjax(xData, "openSfJicfsSingleSearchLayer", codeId, nameId);
};

/**
 * JICFSカテゴリ検索レイヤを表示する処理のAjax呼び出し部分（単一選択用）。
 * @param {object} vData 送信データ
 * @param {string} vName 処理名
 * @param {string} codeId 選択結果を格納するJICFSカテゴリCDのId
 * @param {string} nameId 選択結果を格納するJICFSカテゴリ名のId
 */
Aspit.prototype.openSfJicfsSingleSearchLayerAjax = function (vData, vName, codeId, nameId) {
    const SEARCH_LAYER_WRAPPER = $("#layerLevel3Container");
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・レイヤラッパーをクリア
    SEARCH_LAYER_WRAPPER.empty();
    //Ajax呼び出し
    aspit.load({
        selector: SEARCH_LAYER_WRAPPER.selector,
        name: vName,
        url: formJicfsSearchLayer.action,
        data: vData,
        success: () => aspit.initializeSfJicfsSingleSearchLayer(codeId, nameId),
        error: (responseText) => $("body").empty().append(responseText),
        complete: () => aspit.closeLoadingWait()
    });
};

/**
 * JICFSカテゴリ検索レイヤの初期化処理。
 *
 * @param {string} codeId 選択結果を格納するJICFSカテゴリCDのId
 * @param {string} nameId 選択結果を格納するJICFSカテゴリ名のId
 */
Aspit.prototype.initializeSfJicfsSingleSearchLayer = function (codeId, nameId) {
    aspit.log("aspit.initializeSfJicfsSingleSearchLayer(" + codeId + ", " + nameId + ")");
    /*--------------------
     * ローカル変数初期化
     */
    const SEARCH_LAYER_LEVEL = 3;
    const $code = $("#" + codeId);
    const $name = $("#" + nameId);
    const $buttons = $(".text-button, span.link-text");
    const $detailTable = $("#searchSfJicfs_searchLayerDetailTable");
    //ボタン連打対応のロック処理
    const xLockButtons = () => $buttons.prop("disabled", true);
    //xLockButtonsのアンロック処理
    const xUnlockButtons = () => window.setTimeout(() => $buttons.prop("disabled", false), 100);
    /*--------------------
     * イベントのアクション割り当て
     */
    //展開ボタン押下時処理
    $detailTable.on("click", "div.extract", (event) => {
        xLockButtons();
        const xData = {
            "_csrfToken": formJicfsSearchLayer._csrfToken.value,
            "single": 1,
            "level": $(event.currentTarget).data("level"),
            "code1": $(event.currentTarget).data("code1"),
            "code2": $(event.currentTarget).data("code2"),
            "code3": $(event.currentTarget).data("code3")
        };
        aspit.openSfJicfsSingleSearchLayerAjax(xData, "onClickDivExtract", codeId, nameId);
        xUnlockButtons();
    });
    //パンくずリストのリンク押下時処理
    $("#searchSfJicfs_breadcrumbList").on("click", "span.link-text", (event) => {
        xLockButtons();
        const xData = {
            "_csrfToken": formJicfsSearchLayer._csrfToken.value,
            "single": 1,
            "level": $(event.currentTarget).data("level"),
            "code1": $(event.currentTarget).data("code1"),
            "code2": $(event.currentTarget).data("code2"),
            "code3": $(event.currentTarget).data("code3")
        };
        aspit.openSfJicfsSingleSearchLayerAjax(xData, "onClickSpanLinkText", codeId, nameId);
        xUnlockButtons();
    });
    //選択ボタン押下時処理
    $detailTable.on("click", "span.link-text", (event) => {
        $code.val($(event.currentTarget).data("code")).change();
        $name.val($(event.currentTarget).data("name")).change();
        aspit.closeLayer(SEARCH_LAYER_LEVEL);
    });
    /*-
     * イベントのアクション割り当てココマデ
     *------------------------------*/
    aspit.openLayer(SEARCH_LAYER_LEVEL);
};

