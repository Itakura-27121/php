/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global setForm: false */
/*global URL_LOAD_MEISAI_REQUIRED: false */
/*global URL_LOAD_MEISAI_PRIVATE: false */
/*global URL_LOAD_MEISAI_DL_PATTERN: false */
/*global URL_DELETE_DL_PATTERN: false */
/*global URL_LOAD_MEISAI_SELECT_ITEM: false */
/*global URL_LOAD_MEISAI_SET_DL: false */
/*global URL_LOAD_MEISAI_UL_PATTERN: false */
/*global URL_LOAD_SET_UL_PATTERN: false */

/**
 * 「商品情報条件設定」画面用JavaScriptファイル
 *
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} protoCodeFrom
 * @property {Object} protoCodeTo
 * @property {Object} protoCodeList
 * @property {Object} protoCodeMethod
 * @property {Object} pageLimit
 */

//DateObj
//編集フラグ
let isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
let dfd_com;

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
        let pageType = $("#pageType").val();
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {

            case "commandInsert":
                //新規登録（コマンドリスト）：DLパターン設定：パターン選択
                //TODO:後で
                //asOnClick_loadMeisaiDlPattern();
                break;
            case "commandUpdate":
                //更新:必須項目、非公開商品制御
                asOnClick_update();
                break;
            case "commandToggleCriteria":
                //条件表示（コマンドリスト）
                asToggleSearchBlock(true);
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                asToggleSearchBlock();
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_actionSearch();
                break;
            case "loadMeisaiRequired_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.delete").prop("checked", true);
                break;
            case "loadMeisaiRequired_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.delete").prop("checked", false);
                break;
            case "loadMeisaiPrivate_first":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisaiPrivate(this, "first");
                break;
            case "loadMeisaiPrivate_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisaiPrivate(this, "prev");
                break;
            case "loadMeisaiPrivate_next":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisaiPrivate(this, "next");
                break;
            case "loadMeisaiPrivate_last":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisaiPrivate(this, "last");
                break;
            case "loadMeisaiPrivate_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.delete").prop("checked", true);
                break;
            case "loadMeisaiPrivate_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.delete").prop("checked", false);
                break;
            case "loadMeisaiPattern":
                //DL/ULパターン設定画面「戻る」ボタン
                if (pageType === "DL") {
                    asStart_loadMeisaiDlPattern();
                } else if (pageType === "UL") {
                    asStart_loadMeisaiUlPattern();
                }
                break;
            case "loadMeisaiSetPattern":
                //DL/ULパターン設定画面「パターン内容設定」ボタン
                if (pageType === "DL") {
                    asStart_loadMeisaiSetDl();
                } else if (pageType === "UL") {
                    asStart_loadMeisaiSetUl();
                }
                break;
            //TODO:DLパターン一覧
            case "deleteDlPattern":
                asOnClick_deleteDlPattern($(this));
                break;
            //TODO:DLパターン設定
            case "loadMeisaiDlPattern_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.delete").prop("checked", true);
                break;
            case "loadMeisaiDlPattern_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.delete").prop("checked", false);
                break;
            //TODO:項目設定

            //TODO:DLパターン設定
            case "loadSetDlPattern_first":
                //ページネーション処理（明細部）
                asStartPagination_loadSetDlPattern(this, "first");
                break;
            case "loadSetDlPattern_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadSetDlPattern(this, "prev");
                break;
            case "loadSetDlPattern_next":
                //ページネーション処理（明細部）
                asStartPagination_loadSetDlPattern(this, "next");
                break;
            case "loadSetDlPattern_last":
                //ページネーション処理（明細部）
                asStartPagination_loadSetDlPattern(this, "last");
                break;
            case "loadSetDlPattern_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.delete").prop("checked", true);
                break;
            case "loadSetDlPattern_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.delete").prop("checked", false);
                break;
            case "loadMeisaiUlPattern_first":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisaiUlPattern(this, "first");
                break;
            case "loadMeisaiUlPattern_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisaiUlPattern(this, "prev");
                break;
            case "loadMeisaiUlPattern_next":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisaiUlPattern(this, "next");
                break;
            case "loadMeisaiUlPattern_last":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisaiUlPattern(this, "last");
                break;
            case "loadMeisaiUlPattern_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.delete").prop("checked", true);
                break;
            case "loadMeisaiUlPattern_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.delete").prop("checked", false);
                break;
            case "loadSetUlPattern_first":
                //ページネーション処理（明細部）
                asStartPagination_loadSetUlPattern(this, "first");
                break;
            case "loadSetUlPattern_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadSetUlPattern(this, "prev");
                break;
            case "loadSetUlPattern_next":
                //ページネーション処理（明細部）
                asStartPagination_loadSetUlPattern(this, "next");
                break;
            case "loadSetUlPattern_last":
                //ページネーション処理（明細部）
                asStartPagination_loadSetUlPattern(this, "last");
                break;
            case "loadSetUlPattern_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.delete").prop("checked", true);
                break;
            case "loadSetUlPattern_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.delete").prop("checked", false);
                break;

        }
        window.setTimeout(() => {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * TODO: 動作確認のためのダミーボタン用・後で消してください
     */
    $("#dummy_loadMeisaiRequired").click(function () {
        asStart_loadMeisaiRequired();
    });

    $("#dummy_loadMeisaiPrivate").click(function () {
        asStart_loadMeisaiPrivate();
    });

    $("#dummy_loadMeisaiSelectItem").click(function () {
        asStart_loadMeisaiSelectItem("DL", null);
    });

    $("#dummy_loadMeisaiSetDl").click(function () {
        asStart_loadMeisaiSetDl();
    });

    $("#dummy_loadMeisaiDlPattern").click(function () {
        asStart_loadMeisaiDlPattern();
    });


    $("#dummy_loadMeisaiUlPattern").click(function () {
        asOnClick_loadMeisaiUlPattern();
    });
    $("#dummy_loadSetUlPattern").click(function () {
        asOnClick_loadSetUlPattern();
    });

    /*--------------------
     * Deferredインタフェース作成
     */
    let comCriteriaFactory = function () {
        return {
            "flagRefineOnlyKigyo": "1"
        };
    };
    //仕入先検索レイヤ表示
    aspit.addSearchLayer("shiiresaki", "#comSearch", 1, "#shiiresaki", "pkey", "name", comCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：検索条件
    $(document).on("change", "#searchForm input[name=condition]", asChangeCondition);
    //検索フォーム：項目制御
    $(document).on("change", "#searchForm input[name=settingType]", asChangeSettingType);

    /*--------------------
     * 必須項目設定 / DLパターン設定：項目選択
     * 明細部イベント割り当て
     */
    //説明レイヤが開く時の処理（説明レイヤの内容切替）
    $(document).on("click", ".description", function () {
        asClickDescriptionLayer($(this));
    });
    //全選択チェックボックスイベント
    $(document).on("change", "input[name='selectAll']", function () {
        asChangeSelectAll($(this));
    });
    //表示・非表示トグルクリックイベント
    $(document).on("click", "#shohin_header, #itf_header, #breakdown_header, #attached_header", function () {
        asToggleTargetBlock($(this));
    });
    //項目絞込設定 チェックボックス変更時
    $(document).on("change", "#shohinGroup input[type=checkbox],#itfGroup input[type=checkbox],#breakdownGroup input[type=checkbox],#attachedGroup input[type=checkbox],input[name=shokuzai]", function () {
        asChangeFilter($(this));
    });

    //全て追加ボタン押下時処理
    $(document).on("click", "#addAll_top, #addAll_bottom", function () {
        asClickAddAllButton();
    });
    //追加ボタン押下時処理
    $(document).on("click", "#selectTable .select-button", function () {
        asClickAddButton($(this));
    });
    //全て解除ボタン押下時処理
    $(document).on("click", "#releaseAll_top, #releaseAll_bottom", function () {
        asClickReleaseAllButton();
    });
    //解除ボタン押下時処理
    $(document).on("click", "#setTable .select-button", function () {
        asClickReleaseButton($(this));
    });

    //複製ボタン押下時処理
    $(document).on("click", ".duplicate", function () {
        asOnClick_duplicate($(this));
    });
    //TODO:編集ボタン、登録ボタン

    //DL/UL項目選択、項目順変更時
    $(document).on("change", "#setForm .order input", function () {
        asOnChange_order();
    });

    /*--------------------
    * DLパターン内容設定
    * 明細部イベント割り当て
    */
    //ファイル形式変更時
    $(document).on("change", "input[name='fileType']", function () {
        asOnChange_fileType();
    });
    //出力形式変更時
    $(document).on("change", "input[name='outputType']", function () {
        asOnChange_outputType();
    });
    //アレルギー情報出力ﾊﾟﾀｰﾝ変更時
    $(document).on("change", "input[name='allergy']", function () {
        asOnChange_allergy();
    });
    //全選択（業者選択）クリック時
    $(document).on("click", "#gyosha_toggleOn:not(.disabled)", function () {
        asOnClick_selectAllGyosha(true);
    });
    //全解除（業者選択）クリック時
    $(document).on("click", "#gyosha_toggleOff:not(.disabled)", function () {
        asOnClick_selectAllGyosha(false);
    });
    //全業者チェック変更時
    $(document).on("change", "input[name='gyosha']:eq(0)", function () {
        asOnChange_checkAllGyosha();
    });
    //戻るボタン
    $(document).on("click", "#backToSelectPattern", function () {
        asOnClick_backToSelectPattern();
    });

//明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisaiPrivate_page, #loadMeisaiPrivate_limit", function () {
        asStartPagination_loadMeisaiPrivate(this, this.name);
    });
//明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisaiPrivate_page, #loadMeisaiPrivate_limit", function () {
        this.prevValue = this.value;
    });

//明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", () => {
        isModified_meisaiForm = true;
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
        searchForm.reset();
    }
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    //表示制御
    asToggleSearchBlock(true);
    //パターンステップの非表示
    asShow_patternStep(false, 0);
    //indexのラジオボタン初期表示
    asChangeCondition();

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
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "商品情報条件設定"))) {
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

//region index用の関数（検索条件入力画面）

/**
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock(vFlg) {
    aspit.toggleSearchBlock(vFlg);
}

/**
 * ブロックの表示切替処理。
 *
 * aspit.toggleTargetBlock($target, buttonName, $buttonText, $buttonSymbol, vFlg)
 *
 * @param {object} $target 対象のdiv
 * @param {*}      [vFlg]  true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleTargetBlock($target, vFlg) {
    let xSwitch;
    let targetName = $target.data("target");

    let $targetGroup = $("#" + targetName);
    if (typeof vFlg === "boolean") {
        xSwitch = vFlg;
    } else {
        xSwitch = ($targetGroup.css("display") !== "block");
    }
    //表示を切り替え
    $targetGroup.toggle(xSwitch);
    //ボタン部分を切り替え
    if (xSwitch) {
        $("#" + targetName + "_on").show();
        $("#" + targetName + "_off").hide();
    } else if (!xSwitch) {
        $("#" + targetName + "_on").hide();
        $("#" + targetName + "_off").show();
    }
}

/**
 * 「検索条件」の変更時処理。
 */
function asChangeCondition() {
    const $targetTenpo = $("input[name=targetTenpo]");
    const $settingType = $("input[name=settingType]");
    const $privateType = $("input[name=privateType]");
    const $itemType = $("input[name=itemType]");

    if ($("#searchForm input[name=condition]:checked").val() === "1") {
        $targetTenpo.prop("disabled", false);
        $settingType.prop("disabled", false);
        if ($("input[name=settingType]:checked").val() === "0") {
            $privateType.prop("disabled", false);
            $itemType.prop("disabled", false);
        } else {
            $privateType.prop("disabled", true);
            $itemType.prop("disabled", true);
        }
    } else {
        $targetTenpo.prop("disabled", true);
        $settingType.prop("disabled", true);
        $privateType.prop("disabled", true);
        $itemType.prop("disabled", true);
    }
}

/**
 * 「項目制御」の変更時処理。
 */
function asChangeSettingType() {
    const $privateType = $("input[name=privateType]");
    const $itemType = $("input[name=itemType]");

    switch ($("#searchForm input[name=settingType]:checked").val()) {
        case "0":
            $privateType.prop("disabled", false);
            $itemType.prop("disabled", false);
            break;
        default:
            $privateType.prop("disabled", true);
            $itemType.prop("disabled", true);
    }
}

/**
 * 検索実行処理。
 *
 */
function asOnClick_actionSearch() {

    //indexからの検索
    let condition = $("#searchForm input[name=condition]:checked").val();
    let settingType = $("#searchForm input[name=settingType]:checked").val();
    let privateType = $("#searchForm input[name=privateType]:checked").val();

    if (condition === 0 || (condition === 1 && settingType === 0)) {
        //検索条件：必須項目設定
        //または
        //検索条件：公開制御設定
        //設定方法：項目制御
        asStart_loadMeisaiRequired();
    } else if (settingType === 1 && privateType === 1) {
        //検索条件：公開制御設定
        //設定方法：非公開商品制御
        asStart_loadMeisaiPrivate();
    } else if (condition === 2) {
        //検索条件：DLパターン設定
        asStart_loadMeisaiDlPattern();
    } else if (condition === 3) {
        //検索条件：ULパターン設定
        asStart_loadMeisaiUlPattern();
    }

}

/**
 * 「説明レイヤ」が開いた時の処理
 *
 * @param $target 対象のリンク
 */
function asClickDescriptionLayer($target) {
    let title = $target.data("title");
    let contents = $target.data("contents");

    $("#layerDescriptions #description_title").html(title);
    $("#layerDescriptions #description_contents").html(contents);
}

/**
 * 「全選択」チェックボックス変更時処理
 *
 * @param $target 対象のチェックボックス
 */
function asChangeSelectAll($target) {
    let $targetCheckbox = $("input[name='shohinFilter']");
    //表示・非表示対象行
    if ($target.prop("checked")) {
        $targetCheckbox.prop("checked", true);
    } else {
        $targetCheckbox.prop("checked", false);
    }
}

/**
 * 項目絞込設定変更時
 *
 * @param $target 変更対象のチェックボックス
 */
function asChangeFilter($target) {

    let classList = $target.attr("class").split(" ");
    let filterCode = "";
    let filterSet = "";

    //マスター識別CD、ｶﾃｺﾞﾘｰCDをフィルター用に成形
    $.each(classList, function (index, value) {
        filterCode += "." + value;
    });

    if (filterCode === ".master_9") {
        //食材の情報の場合、ｶﾃｺﾞﾘｰを参照しない
        filterSet = filterCode;
    } else {
        //フィルター項目のチェック状態を取得
        let filterArr = $("input[name=shohinFilter]:checked").map(function () {
            return $(this).val();
        }).get();

        $.each(filterArr, function (index, value) {
            if (index === 0) {
                filterSet += filterCode + "." + value;
            } else {
                filterSet += "," + filterCode + "." + value;
            }
        });
    }

    //表示・非表示対象行
    if ($target.prop("checked")) {
        $("#selectTable").find(filterSet).show();
    } else {
        $("#selectTable").find(filterCode).hide();
    }

}

/**
 * 「全て追加」ボタン押下時処理
 */
function asClickAddAllButton() {
    let str;
    let pageType = $("#pageType").val();
    let $clone;

    $("#selectTable .select-button:visible").each(function (index, elem) {
        str = $(elem).data("add");
        $clone = $(elem).parents(".addRow").clone();
        $clone.removeClass("addRow");

        if (pageType === "DL" || pageType === "UL") {
            //パターン項目設定の場合
            //項目順を表示
            $clone.find(".order").show();
            //ボタンの変更
            $clone.find(".select-button").removeData("add").html("解除").next().hide();
            $clone.find(".select-button").attr("data-release", str);
            //最大の項目順 + 1を取得
            let maxOrder;
            let orderCount = $("#setTable input[name='order[]']").length;
            if (orderCount > 0) {
                maxOrder = $("#setTable input[name='order[]']:last").val();
            } else {
                maxOrder = 0;
            }
            $clone.find("input[name='order[]']").val(parseInt(maxOrder) + 1);

        }
        //append
        $clone.appendTo("#setTable tbody").show();

        //ボタンを非表示、ラベルを表示
        $(elem).hide().next().show();
    });

}

/**
 * 「追加」ボタン押下時処理
 *
 * @param $target 対象の追加ボタン
 */
function asClickAddButton($target) {

    let str = $target.data("add");
    let pageType = $("#pageType").val();
    let $clone = $target.parents(".addRow").clone();

    //必須項目選択テーブルの行を表示
    $clone.removeClass("addRow");
    //ボタンの変更
    $clone.find(".select-button").removeData("add").html("解除").next().hide();
    $clone.find(".select-button").attr("data-release", str);

    if (pageType === "DL" || pageType === "UL") {
        //項目順を表示
        $clone.find(".order").show();
        //最大の項目順 + 1を取得
        let maxOrder;
        let orderCount = $("#setTable input[name='order[]']").length;
        if (orderCount > 0) {
            maxOrder = $("#setTable input[name='order[]']:last").val();
        } else {
            maxOrder = 0;
        }
        $clone.find("input[name='order[]']").val(parseInt(maxOrder) + 1);
    }
    //append
    $clone.appendTo("#setTable tbody").show();

    //ボタンを非表示、ラベルを表示
    $target.hide().next().show();

    //TODO:setTable項目順で並び替え

}

/**
 * 「全て解除」ボタン押下時処理
 */
function asClickReleaseAllButton() {
    let str;

    $("#setTable .select-button:visible").each(function (index, elem) {
        str = $(elem).data("release");
        //項目選択テーブルのボタンを表示、ラベルを非表示
        $("#selectTable").find("[data-add='" + str + "']").show().next().hide();
        //行を削除
        $(elem).parents("tr").remove();
    });
}

/**
 * 「解除」ボタン押下時処理
 *
 * @param $target 対象の解除ボタン
 */
function asClickReleaseButton($target) {
    let str = $target.data("release");

    //項目選択テーブルのボタンを表示、ラベルを非表示
    $("#selectTable").find("[data-add='" + str + "']").show().next().hide();
    //行を削除
    $target.parents("tr").remove();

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

/**
 * commandUpdate押下時
 */
function asOnClick_update() {
    //必須項目設定、非公開商品制御（更新コマンドボタン）
    let pageType = $("#pageType").val();

    if (pageType === "required") {
        as_updateRequired(aspit.getFormData(setForm, null, null));
    } else if (pageType === "###") {
        //TODO:他ページの更新処理
    }

}

/**
 * 更新実行処理。(必須項目設定)
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateRequired(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdate").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateRequired",
        url: URL_UPDATE_REQUIRED,
        data: vData,
        success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);

        }, error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: () => { // 共通後処理
            //コマンドボタン表示
            $("#commandUpdate").removeClass("display-none");
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadMeisaiRequired用の関数（必須項目設定）

/**
 * loadMeisaiRequiredボタン押下時処理。
 */
function asStart_loadMeisaiRequired() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }

    //値の保持
    $("#pageType").val("required");
    //検索実行
    as_loadMeisaiRequired(aspit.getFormData(searchForm, null, null));
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisaiRequired(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();

    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadMeisaiRequired"
        , url: URL_LOAD_MEISAI_REQUIRED
        , data: vData
        , success: as_loadMeisaiRequired_success
        , error: as_loadMeisaiRequired_error
        , complete: as_loadMeisaiRequired_complete
    });
}

/**
 * as_loadMeisaiRequiredの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiRequired_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisaiRequired").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            $("#commandUpdate").removeClass("display-none");
            $("#commandInsert").addClass("display-none");
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

/**
 * as_loadMeisaiRequiredのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiRequired_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadMeisaiRequiredの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiRequired_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //トグルボタンの表示処理
    $("#shohinGroup_off, #itfGroup_off, #breakdownGroup_off, #attachedGroup_off").removeClass("display-none");
    $("#shohinGroup, #itfGroup, #breakdownGroup, #attachedGroup").addClass("display-none");

    let str;
    //必須項目選択に表示のある項目の「追加」ボタン（項目選択テーブル）非表示
    $("#setTable .select-button").each(function (index, elem) {
        str = $(elem).data("release");
        //項目選択テーブルのボタンを非表示、ラベルを表示
        $("#selectTable").find("[data-add='" + str + "']").hide().next().show();
    });

    //パターンステップの非表示
    asShow_patternStep(false, 0);

    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region loadMeisaiPrivate用の関数（非公開商品制御）

/**
 * loadMeisaiPrivateボタン押下時処理。
 */
function asStart_loadMeisaiPrivate() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadMeisaiPrivate()) {
        return;
    }
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());

    //検索実行
    as_loadMeisaiPrivate(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisaiPrivate() {
    //コード：コードチェック(最大8桁)・大小比較チェック
    const protoCodeMethod = $(searchForm.protoCodeMethod).filter(":checked").val();
    const $protoCodeFrom = $(searchForm.protoCodeFrom);
    const $protoCodeTo = $(searchForm.protoCodeTo);
    const $protoCodeList = $(searchForm.protoCodeList);
    switch (protoCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($protoCodeFrom, "コード", 8)) {
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.validateNumericCode1($protoCodeFrom, "コード", 8)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($protoCodeFrom, "コード(開始)", 8)) {
                return false;
            }
            if (!aspit.validateNumericCode1($protoCodeTo, "コード(終了)", 8)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($protoCodeFrom, $protoCodeTo, "コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            const protoCodeList = aspit.zenkakuToHankaku($protoCodeList.val());
            let xArray = protoCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, str => (str !== ""));
            $protoCodeList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (let xIdx = 0; xIdx < xArray.length; xIdx++) {
                const xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "コード"));
                        aspit.setFocus($protoCodeList);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, name, 1));
                        aspit.setFocus($protoCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 8)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "半角8文字"));
                        aspit.setFocus($protoCodeList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 200) {
                alert("200件まで指定可能です");
                aspit.setFocus($protoCodeList);
                return false;
            }
            $protoCodeList.val(xArray.join("\n"));
            break;
    }
    const $protoName = $("#protoName");
    if ($protoName.length) {
        //名称：最大長チェック(最大30桁)
        if (!aspit.validateMaxLength($protoName, "名称", 30)) {
            return false;
        }
    }
    //チェックOK
    return true;
}

/**
 * loadMeisaiPrivate用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadMeisaiPrivate(vObj, vPaginatorName) {
    const xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisai_loadMeisaiPrivate()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
        }
        return;
    }
    //検索実行
    as_loadMeisaiPrivate(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisai_loadMeisaiPrivate() {
    let $obj;
    const detailCount = $("#detailCount").val() - 0;
    let xIdx;
    for (xIdx = 0; xIdx < detailCount; xIdx++) {
        //名称：最大長チェック(最大30桁)
        $obj = $("#name_" + xIdx);
        if (!aspit.validateMaxLength($obj, "名称", 30)) {
            return false;
        }

        //数量：数値チェック(整数8桁・最小値・最大値)
        $obj = $("#amount_" + xIdx);
        if (!aspit.validateNotEmpty($obj, "数量")) {
            return false;
        }
        if (!aspit.validateNumeric($obj, "数量", 8, 0, minAmount, maxAmount)) {
            return false;
        }

        //倍率：数値チェック(整数4桁,小数3桁)
        $obj = $("#rate_" + xIdx);
        if (!aspit.validateNotEmpty($obj, "倍率")) {
            return false;
        }
        if (!aspit.validateNumeric($obj, "倍率", 4, 3)) {
            return false;
        }

        //ファイル名：最大長チェック(最大100桁)
        $obj = $("#fileName_" + xIdx);
        if (!aspit.validateFileName($obj, "ファイル名", 100)) {
            return false;
        }
    }

    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisaiPrivate(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadMeisaiPrivate"
        , url: URL_LOAD_MEISAI_PRIVATE
        , data: vData
        , success: as_loadMeisaiPrivate_success
        , error: as_loadMeisaiPrivate_error
        , complete: as_loadMeisaiPrivate_complete
    });
}

/**
 * as_loadMeisaiPrivateの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiPrivate_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisaiPrivate").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            $("#commandUpdate").addClass("display-none");
            $("#commandInsert").addClass("display-none");
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

/**
 * as_loadMeisaiPrivateのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiPrivate_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadMeisaiPrivateの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiPrivate_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);

    let comCriteriaFactory = function () {
        return {
            "flagRefineOnlyKigyo": "1"
        };
    };

    //セレクトボックス初期化処理
    $("#shiiresaki").empty();
    //仕入先検索セレクトボックス表示
    dfd_com = aspit.createSelectboxDeferred("shiiresaki", "#shiiresaki", "code", "name", comCriteriaFactory, "0", false, [
        {value: "", text: "選択なし"},
    ]);

    //パターンステップの非表示
    asShow_patternStep(false, 0);

    //処理待ち画像非表示化
    jQuery.when(dfd_com()).always(aspit.closeLoadingWait);
}

//endregion

//region loadMeisaiDlPattern用の関数（DLパターン明細）

/**
 * パターンステップの表示切替
 *
 * @param bool true=表示、false=非表示
 * @param step 現在のステップ表示
 */
function asShow_patternStep(bool, step) {

    if (bool) {
        $("#stepArea").show();
        $("#step1").removeClass("setting-step-current");
        $("#step2").removeClass("setting-step-current");
        $("#step3").removeClass("setting-step-current");
        $("#step" + step).addClass("setting-step-current");
    } else {
        $("#stepArea").hide();
    }

}

/**
 * loadMeisaiDlPatternボタン押下時処理。
 */
function asStart_loadMeisaiDlPattern() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }

    //検索実行
    as_loadMeisaiDlPattern(aspit.getFormData(searchForm, null, null));
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisaiDlPattern(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();

    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadMeisaiDlPattern"
        , url: URL_LOAD_MEISAI_DL_PATTERN
        , data: vData
        , success: as_loadMeisaiDlPattern_success
        , error: as_loadMeisaiDlPattern_error
        , complete: as_loadMeisaiDlPattern_complete
    });
}

/**
 * as_loadMeisaiDlPatternの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiDlPattern_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisaiDlPattern").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            $("#commandUpdate").addClass("display-none");
            $("#commandInsert").removeClass("display-none");
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

/**
 * as_loadMeisaiDlPatternのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiDlPattern_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadMeisaiDlPatternの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiDlPattern_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);

    //パターンステップの表示、ステップ１
    asShow_patternStep(true, 1);

    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 複製ボタン押下時処理
 *
 * @param $target           押下ボタン
 */

function asOnClick_duplicate($target) {
    //DL or UL
    let page = $target.data("page");
    //空の場合 新規 or 有の場合 編集/複製
    let patternId = $target.data("id");
    //変数 or 複製
    let action = $target.data("action");
    asStart_loadMeisaiSelectItem(page, patternId, action);
}

/**
 * DLパターン削除ボタン押下時処理
 *
 * @param $target           押下ボタン
 */
function asOnClick_deleteDlPattern($target) {

    //確認
    if (!confirm("削除してもよろしいですか？")) {
        return false;
    }

    let patternId = $target.data("id");
    let xMergeData = [
        {"name": "patternId", "value": patternId}
    ];
    as_deleteDlPattern(aspit.getFormData(null, xMergeData, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteDlPattern(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteDlPattern",
        url: URL_DELETE_DL_PATTERN,
        data: vData,
        success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
        }, error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));

        }, complete: function () { // 共通後処理
            //明細の再読み込み
            asStart_loadMeisaiDlPattern();
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadMeisaiSelectItem用の関数（項目選択）

/**
 * loadMeisaiSelectItem処理
 *
 * @param page 表示タイプ(DL/UL)
 * @param patternId パターンID
 * @param action 編集/複製
 *
 */
function asStart_loadMeisaiSelectItem(page, patternId, action) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //値の保持
    $("#pageType").val(page);
    $("#patternId").val(patternId);
    $("#actionType").val(action);
    //ワークの有無
    //明細から選択の遷移では存在しない
    //設定から選択の遷移（戻る）ではワークの生成時間が記載
    let createDateTime
    if ($("#createDateTime").length) {
        createDateTime = $("#createDateTime").val();
    } else {
        createDateTime = "";
    }

    let xMergeData = [
        {"name": "type", "value": page},
        {"name": "patternId", "value": patternId},
        {"name": "action", "value": action},
        {"name": "createDateTime", "value": createDateTime},
    ];

    //検索実行
    as_loadMeisaiSelectItem(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 検索実行処理。
 *
 * @param {object} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisaiSelectItem(vData) {

    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadMeisaiSelectItem"
        , url: URL_LOAD_MEISAI_SELECT_ITEM
        , data: vData
        , success: as_loadMeisaiSelectItem_success
        , error: as_loadMeisaiSelectItem_error
        , complete: as_loadMeisaiSelectItem_complete
    });
}

/**
 * as_loadMeisaiSelectItemの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiSelectItem_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisaiSelectItem").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

/**
 * as_loadMeisaiSelectItemのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiSelectItem_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadMeisaiSelectItemの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiSelectItem_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //トグルボタンの表示処理
    $("#shohinGroup_off, #itfGroup_off, #breakdownGroup_off, #attachedGroup_off").removeClass("display-none");
    $("#shohinGroup, #itfGroup, #breakdownGroup, #attachedGroup").addClass("display-none");

    let str;
    //DL項目選択に表示のある項目の「追加」ボタン（項目選択テーブル）非表示
    $("#setTable .select-button").each(function (index, elem) {
        str = $(elem).data("release");
        //項目選択テーブルのボタンを非表示、ラベルを表示
        $("#selectTable").find("[data-add='" + str + "']").hide().next().show();
    });

    //パターンステップの表示、ステップ２
    asShow_patternStep(true, 2);

    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 項目順変更時
 *
 */

function asOnChange_order() {
    //TODO:同じ並び順、数値以外のバリデート
    //tr要素を取得して並び替え
    let $elements = $("#setTable tbody tr").sort(function (before, after) {

        //★カスタムデータ属性の値を参照
        let beforeVal = $(before).find("input[name='order[]']").val();
        let afterVal = $(after).find("input[name='order[]']").val();
        //昇順ソート
        if (Number(beforeVal) > Number(afterVal)) {
            return 1;
        } else if (Number(beforeVal) < Number(afterVal)) {
            return -1;
        }
        return 0;
    });

    //全て削除
    $("#setTable tbody").empty();

    //並び替えた順にliを追加する
    $elements.each(function () {
        $("#setTable tbody").append($(this));

    });
}

//endregion

//region meisaiLoadSetDl用の関数（DLパターン内容設定）
/**
 * meisaiLoadSetDlボタン押下時処理。
 */
function asStart_loadMeisaiSetDl() {
    asHideMainMessage();

    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadMeisaiSetDl()) {
        return;
    }

    //値の保存
    //内容設定画面から「戻る」ボタンで遷移した場合の選択画面での処理
    //1=ワークを読み込み 0=ワークを新規登録
    $("#existWork").val("1");

    let page = $("#pageType").val();
    let patternId = $("#patternId").val();
    let action = $("#actionType").val();

    let xMergeData = [
        {"name": "type", "value": page},
        {"name": "patternId", "value": patternId},
        {"name": "action", "value": action},
    ];

    //画面遷移
    as_loadMeisaiSetDl(aspit.getFormData(setForm, xMergeData, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisaiSetDl() {
    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisaiSetDl(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();

    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadMeisaiSetDl"
        , url: URL_LOAD_MEISAI_SET_DL
        , data: vData
        , success: as_loadMeisaiSetDl_success
        , error: as_loadMeisaiSetDl_error
        , complete: as_loadMeisaiSetDl_complete
    });
}

/**
 * as_loadMeisaiSetDlの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiSetDl_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisaiSetDl").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

/**
 * as_loadMeisaiSetDlのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiSetDl_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadMeisaiSetDlの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiSetDl_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);

    //パターンステップの表示、ステップ３
    asShow_patternStep(true, 3);

    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * ファイル形式変更時
 */
function asOnChange_fileType() {

    let fileType = $("input[name='fileType']:checked").val();
    let $target = $(".fileTypeStr");
    switch (fileType) {
        case "0":
            $target.text("CSV");
            break;
        case "1":
            $target.text("DAT");
            break;
    }
}

/**
 * 出力形式変更時
 */
function asOnChange_outputType() {

    let outputType = $("input[name='outputType']:checked").val();
    let $outputHour = $("#outputHour");
    let $outputMinute = $("#outputMinute");
    let $selectGyoshaTable = $("#selectGyoshaTable");
    let $gyosha_toggleOn = $("#gyosha_toggleOn");
    let $gyosha_toggleOff = $("#gyosha_toggleOff");
    let timeFlag;
    let gyoshaFlag;
    let toggleBtnFlag;

    //全選択、全解除の制御

    switch (outputType) {
        case "0":
            timeFlag = true;
            gyoshaFlag = false;
            toggleBtnFlag = false;
            break;
        case "1":
        case "2":
            timeFlag = false;
            gyoshaFlag = true;
            toggleBtnFlag = true;
            break;
    }

    $outputHour.attr("disabled", timeFlag);
    $outputMinute.attr("disabled", timeFlag);
    if (toggleBtnFlag) {
        $gyosha_toggleOn.addClass("disabled");
        $gyosha_toggleOff.addClass("disabled");
    } else {
        $gyosha_toggleOn.removeClass("disabled");
        $gyosha_toggleOff.removeClass("disabled");
    }

    if ($selectGyoshaTable.length) {
        $selectGyoshaTable.find("input").attr("disabled", gyoshaFlag);
    }
}

/**
 * アレルギー情報出力ﾊﾟﾀｰﾝ変更時
 */
function asOnChange_allergy() {

    let allergy = $("input[name='allergy']:checked").val();
    let $allergyPatternTable = $("#allergyPatternTable");

    switch (allergy) {
        case "1":
            $allergyPatternTable.find("input").attr("disabled", true);
            break;
        case "2":
            $allergyPatternTable.find("input").attr("disabled", false);
            break;
    }
}

/**
 * 全選択、全解除ボタンクリック時
 *
 * @param bool 全選択=true、全解除=false
 */
function asOnClick_selectAllGyosha(bool) {
    let $targetCheckbox = $("input[name='gyosha']");

    //表示・非表示対象行
    if (bool) {
        //全業者以外のチェックボックスOFF、非活性
        $targetCheckbox.not(":eq(0)").prop("checked", false);
        $targetCheckbox.not(":eq(0)").prop("disabled", true);
        //全業者ON、活性
        $targetCheckbox.eq(0).prop("checked", bool);
        $targetCheckbox.eq(0).prop("disabled", false);
    } else {
        //全てのチェックボックスOFF
        $targetCheckbox.prop("checked", bool);
        $targetCheckbox.prop("disabled", false);
    }
}

/**
 * 全業者チェックボックス変更時
 *
 */
function asOnChange_checkAllGyosha() {
    let $targetCheckbox = $("input[name='gyosha']:eq(0)");
    let bool = $targetCheckbox.prop("checked");
    asOnClick_selectAllGyosha(bool);
}

/**
 * 戻るボタン処理
 *
 */
function asOnClick_backToSelectPattern() {

    //値の取得
    let page = $("#pageType").val();
    let patternId = $("#patternId").val();
    let action = $("#actionType").val();
    //ワークの有無
    let createDateTime = $("#createDateTime").val();

    let xMergeData = [
        {"name": "type", "value": page},
        {"name": "patternId", "value": patternId},
        {"name": "action", "value": action},
        {"name": "createDateTime", "value": createDateTime},
    ];

    //検索実行
    as_loadMeisaiSelectItem(aspit.getFormData(searchForm, xMergeData, null));

}

//endregion

//region loadMeisaiUlPattern用の関数（ULパターン明細）

//同時実行抑止のための、明細追加可否フラグ
let appendable_loadMeisaiUlPattern = false;

/**
 * loadMeisaiUlPatternボタン押下時処理。
 */
function asStart_loadMeisaiUlPattern() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadMeisaiUlPattern()) {
        return;
    }
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());

    //検索実行
    as_loadMeisaiUlPattern(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisaiUlPattern() {
    //コード：コードチェック(最大8桁)・大小比較チェック
    const protoCodeMethod = $(searchForm.protoCodeMethod).filter(":checked").val();
    const $protoCodeFrom = $(searchForm.protoCodeFrom);
    const $protoCodeTo = $(searchForm.protoCodeTo);
    const $protoCodeList = $(searchForm.protoCodeList);
    switch (protoCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($protoCodeFrom, "コード", 8)) {
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.validateNumericCode1($protoCodeFrom, "コード", 8)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($protoCodeFrom, "コード(開始)", 8)) {
                return false;
            }
            if (!aspit.validateNumericCode1($protoCodeTo, "コード(終了)", 8)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($protoCodeFrom, $protoCodeTo, "コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            const protoCodeList = aspit.zenkakuToHankaku($protoCodeList.val());
            let xArray = protoCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, str => (str !== ""));
            $protoCodeList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (let xIdx = 0; xIdx < xArray.length; xIdx++) {
                const xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "コード"));
                        aspit.setFocus($protoCodeList);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, name, 1));
                        aspit.setFocus($protoCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 8)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "半角8文字"));
                        aspit.setFocus($protoCodeList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 200) {
                alert("200件まで指定可能です");
                aspit.setFocus($protoCodeList);
                return false;
            }
            $protoCodeList.val(xArray.join("\n"));
            break;
    }
    const $protoName = $("#protoName");
    if ($protoName.length) {
        //名称：最大長チェック(最大30桁)
        if (!aspit.validateMaxLength($protoName, "名称", 30)) {
            return false;
        }
    }
    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisaiUlPattern(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //スマートフォン用の明細追加可否フラグを初期化
    appendable_loadMeisaiUlPattern = false;
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadMeisaiUlPattern"
        , url: URL_LOAD_MEISAI_UL_PATTERN
        , data: vData
        , success: as_loadMeisaiUlPattern_success
        , error: as_loadMeisaiUlPattern_error
        , complete: as_loadMeisaiUlPattern_complete
    });
}

/**
 * as_loadMeisaiUlPatternの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiUlPattern_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisaiUlPattern").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

/**
 * as_loadMeisaiUlPatternのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiUlPattern_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadMeisaiUlPatternの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiUlPattern_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//region loadSetUlPattern用の関数（ULパターン内容設定）

//同時実行抑止のための、明細追加可否フラグ
let appendable_loadSetUlPattern = false;

/**
 * loadSetUlPatternボタン押下時処理。
 */
function asOnClick_loadSetUlPattern() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_loadSetUlPattern() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadSetUlPattern()) {
        return;
    }
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());

    //検索実行
    as_loadSetUlPattern(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadSetUlPattern() {
    //コード：コードチェック(最大8桁)・大小比較チェック
    const protoCodeMethod = $(searchForm.protoCodeMethod).filter(":checked").val();
    const $protoCodeFrom = $(searchForm.protoCodeFrom);
    const $protoCodeTo = $(searchForm.protoCodeTo);
    const $protoCodeList = $(searchForm.protoCodeList);
    switch (protoCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($protoCodeFrom, "コード", 8)) {
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.validateNumericCode1($protoCodeFrom, "コード", 8)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($protoCodeFrom, "コード(開始)", 8)) {
                return false;
            }
            if (!aspit.validateNumericCode1($protoCodeTo, "コード(終了)", 8)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($protoCodeFrom, $protoCodeTo, "コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            const protoCodeList = aspit.zenkakuToHankaku($protoCodeList.val());
            let xArray = protoCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, str => (str !== ""));
            $protoCodeList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (let xIdx = 0; xIdx < xArray.length; xIdx++) {
                const xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "コード"));
                        aspit.setFocus($protoCodeList);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, name, 1));
                        aspit.setFocus($protoCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 8)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "半角8文字"));
                        aspit.setFocus($protoCodeList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 200) {
                alert("200件まで指定可能です");
                aspit.setFocus($protoCodeList);
                return false;
            }
            $protoCodeList.val(xArray.join("\n"));
            break;
    }
    const $protoName = $("#protoName");
    if ($protoName.length) {
        //名称：最大長チェック(最大30桁)
        if (!aspit.validateMaxLength($protoName, "名称", 30)) {
            return false;
        }
    }
    //チェックOK
    return true;
}

/**
 * loadSetUlPattern用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadSetUlPattern(vObj, vPaginatorName) {
    const xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisai_loadSetUlPattern()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
        }
        return;
    }
    //検索実行
    as_loadSetUlPattern(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisai_loadSetUlPattern() {
    let $obj;
    const detailCount = $("#detailCount").val() - 0;
    let xIdx;
    for (xIdx = 0; xIdx < detailCount; xIdx++) {
        //名称：最大長チェック(最大30桁)
        $obj = $("#name_" + xIdx);
        if (!aspit.validateMaxLength($obj, "名称", 30)) {
            return false;
        }

        //数量：数値チェック(整数8桁・最小値・最大値)
        $obj = $("#amount_" + xIdx);
        if (!aspit.validateNotEmpty($obj, "数量")) {
            return false;
        }
        if (!aspit.validateNumeric($obj, "数量", 8, 0, minAmount, maxAmount)) {
            return false;
        }

        //倍率：数値チェック(整数4桁,小数3桁)
        $obj = $("#rate_" + xIdx);
        if (!aspit.validateNotEmpty($obj, "倍率")) {
            return false;
        }
        if (!aspit.validateNumeric($obj, "倍率", 4, 3)) {
            return false;
        }

        //ファイル名：最大長チェック(最大100桁)
        $obj = $("#fileName_" + xIdx);
        if (!aspit.validateFileName($obj, "ファイル名", 100)) {
            return false;
        }
    }

    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadSetUlPattern(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //スマートフォン用の明細追加可否フラグを初期化
    appendable_loadSetUlPattern = false;
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadSetUlPattern"
        , url: URL_LOAD_SET_UL_PATTERN
        , data: vData
        , success: as_loadSetUlPattern_success
        , error: as_loadSetUlPattern_error
        , complete: as_loadSetUlPattern_complete
    });
}

/**
 * as_loadSetUlPatternの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadSetUlPattern_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadSetUlPattern").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

/**
 * as_loadSetUlPatternのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadSetUlPattern_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadSetUlPatternの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadSetUlPattern_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion
