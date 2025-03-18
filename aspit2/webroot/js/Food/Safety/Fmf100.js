/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global privateSearchForm: false */
/*global meisaiForm: false */
/*global selectForm: false */
/*global setForm: false */
/*global URL_LOAD_MEISAI_REQUIRED: false */
/*global URL_UPDATE_REQUIRED: false */
/*global URL_UPDATE_PRIVATE_ITEM: false */
/*global URL_LOAD_MEISAI_PRIVATE: false */
/*global URL_KICK_EXE_LOAD_MEISAI: false */
/*global URL_WAIT_LOAD_MEISAI: false */
/*global URL_LOAD_MEISAI_PRIVATE_SHOHIN: false */
/*global URL_UPDATE_PRIVATE_SHOHIN: false */
/*global URL_DELETE_PATTERN: false */
/*global URL_LOAD_MEISAI_DL_PATTERN: false */
/*global URL_LOAD_MEISAI_UL_PATTERN: false */
/*global URL_LOAD_MEISAI_SELECT_ITEM: false */
/*global URL_LOAD_MEISAI_SET_DL: false */
/*global URL_LOAD_MEISAI_SET_UL: false */
/*global URL_UPDATE_DL_PATTERN: false */
/*global URL_UPDATE_UL_PATTERN: false */

/**
 * 「商品情報条件設定」画面用JavaScriptファイル
 *
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 * @version  Rev 24.5.20  V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11479) by 阿部
 * @version  Rev 24.9.19  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1332） by 白水
 * @version  Rev 25.1.20  V2A9-1156 食の安心情報サービス機能拡張の件（s-1371） ※アレルゲン対応 by 川村
 * @version  Rev 25.3.12  V2A9-1156 食の安心情報サービス機能拡張の件（s-1371） by 川村
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} selectForm
 * @typedef {Object} searchForm
 * @property {Object} limit
 * @property {Object} page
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
                //新規登録（コマンドリスト）：DL/ULパターン明細
                asOnClick_insert();
                break;
            case "commandUpdate":
                //更新:必須項目、非公開商品制御、DL/ULパターン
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
            case "actionPrivateSearch":
                //検索（要求部その他）
                asOnClick_actionPrivateSearch();
                break;
            case "loadMeisaiPrivateShohin_first":
            case "loadMeisaiPrivateShohin_bottom_first":
                //ページネーション処理（非公開商品制御：明細部）
                asStartPagination_loadMeisaiPrivateShohin(this, "first");
                break;
            case "loadMeisaiPrivateShohin_prev":
            case "loadMeisaiPrivateShohin_bottom_prev":
                //ページネーション処理（非公開商品制御：明細部）
                asStartPagination_loadMeisaiPrivateShohin(this, "prev");
                break;
            case "loadMeisaiPrivateShohin_next":
            case "loadMeisaiPrivateShohin_bottom_next":
                //ページネーション処理（非公開商品制御：明細部）
                asStartPagination_loadMeisaiPrivateShohin(this, "next");
                break;
            case "loadMeisaiPrivateShohin_last":
            case "loadMeisaiPrivateShohin_bottom_last":
                //ページネーション処理（非公開商品制御：明細部）
                asStartPagination_loadMeisaiPrivateShohin(this, "last");
                break;
            case "loadMeisaiPattern":
            case "loadMeisaiPattern_bottom":
                //DL/ULパターン設定画面「戻る」ボタン
                if (isModified_meisaiForm) {
                    if (confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                        if (pageType === "DL") {
                            asStart_loadMeisaiDlPattern();
                        } else if (pageType === "UL") {
                            asStart_loadMeisaiUlPattern();
                        }
                    }
                }
                break;
            case "loadMeisaiSetPattern":
            case "loadMeisaiSetPattern_bottom":
                //DL/ULパターン設定画面「パターン内容設定」ボタン
                if (pageType === "DL") {
                    asStart_loadMeisaiSetDl();
                } else if (pageType === "UL") {
                    asStart_loadMeisaiSetUl();
                }
                break;

        }
        window.setTimeout(() => {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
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
    //全選択チェックボックスイベント
    $(document).on("click", "#toggleOn", function () {
        asClickToggle(true);
    });
    //全解除チェックボックスイベント
    $(document).on("click", "#toggleOff", function () {
        asClickToggle(false);
    });
    //表示・非表示トグルクリックイベント
    $(document).on("click", "#shohin_header, #itf_header, #breakdown_header, #attached_header", function () {
        asToggleTargetBlock($(this));
    });
    //項目絞込設定 チェックボックス変更時
    $(document).on("change", "#shohinGroup input[type=checkbox],#itfGroup input[type=checkbox],#breakdownGroup input[type=checkbox],#attachedGroup input[type=checkbox],input[name=shokuzai]", function () {
        asChangeFilter();
    });

    //項目絞込設定 チェックボックス変更時
    $(document).on("change", "input[name=shohinFilter]", function () {
        asChangeFilter();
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

    //複写、編集ボタン押下時処理
    $(document).on("click", ".duplicatePattern, .modifyPattern", function () {
        asOnClick_actionType($(this));
    });

    //削除ボタン押下時処理
    $(document).on("click", ".deletePattern", function () {
        asOnClick_deletePattern($(this));
    });

    /*--------------------
    * DLパターン内容設定
    * 明細部イベント割り当て
    */
    //ファイル形式変更時
    $(document).on("change", "input[name='fileType']", function () {
        asOnChange_fileType();
        asControl_itemName();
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
    $(document).on("change", "input[name='gyosha[]']:eq(0)", function () {
        asOnChange_checkAllGyosha();
    });
    //戻るボタン
    $(document).on("click", "#backToSelectPattern, #backToSelectPattern_bottom", function () {
        asOnClick_backToSelectPattern();
    });

    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisaiPrivateShohin_page, #loadMeisaiPrivateShohin_limit", function () {
        asStartPagination_loadMeisaiPrivateShohin(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisaiPrivateShohin_bottom_page, #loadMeisaiPrivateShohin_bottom_limit", function () {
        //明細上部から明細下部へセレクトボックスの値を同期
        $("#loadMeisaiPrivateShohin_page").val($("#loadMeisaiPrivateShohin_bottom_page").val());
        $("#loadMeisaiPrivateShohin_limit").val($("#loadMeisaiPrivateShohin_bottom_limit").val());
        //遷移開始
        asStartPagination_loadMeisaiPrivateShohin(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisaiPrivateShohin_page, #loadMeisaiPrivateShohin_limit", function () {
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

    //店舗ユーザの場合
    if ($("#userType").val() === "4") {
        $("#commandUpdate").addClass("display-none");
        $("#titleArea").addClass("display-none");
        $("#requestContainer").addClass("display-none");
        $("#detailArea_loadMeisaiRequired_tenpo").removeClass("display-none");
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

/**
 * 項目説明レイヤの生成処理
 *
 * ・項目ごとに項目説明レイヤを作成しておく
 */
function asInitialize_descriptionLayers() {
    const xIsCloned = $(".layer-description_items").length > 1;

    $(".descriptionArea .description").each((($base, vIsCloned) => {
        return (index, elem) => {
            const xNewId = "description_items_" + index;
            let $clone;
            let xTitle;
            let xText;

            //・IDを書き換え
            $(elem).find(".id").val(xNewId);

            //・未生成の場合、項目説明レイヤを複製
            if (!vIsCloned) {
                $clone = $base.clone();
                //・IDを書き換え
                $clone.attr("id", xNewId);
                //・タイトルと説明内容を設定
                xTitle = $(elem).data("title");
                xText = $(elem).data("contents");
                $clone.find(".title-main").find("span").html(xTitle);
                $clone.find(".description-text").html(xText);
                //・HTML追加
                $base.after($clone);
            }
        };
    })($("#description_items"), xIsCloned));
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
    const $shohinType = $("input[name=shohinType]");

    if ($("#searchForm input[name=condition]:checked").val() === "1") {
        $targetTenpo.prop("disabled", false);
        $settingType.prop("disabled", false);
        if ($("input[name=settingType]:checked").val() === "0") {
            $privateType.prop("disabled", false);
            $shohinType.prop("disabled", false);
        } else {
            $privateType.prop("disabled", true);
            $shohinType.prop("disabled", true);
        }
    } else {
        $targetTenpo.prop("disabled", true);
        $settingType.prop("disabled", true);
        $privateType.prop("disabled", true);
        $shohinType.prop("disabled", true);
    }
}

/**
 * 「項目制御」の変更時処理。
 */
function asChangeSettingType() {
    const $privateType = $("input[name=privateType]");
    const $shohinType = $("input[name=shohinType]");

    switch ($("#searchForm input[name=settingType]:checked").val()) {
        case "0":
            $privateType.prop("disabled", false);
            $shohinType.prop("disabled", false);
            break;
        default:
            $privateType.prop("disabled", true);
            $shohinType.prop("disabled", true);
    }
}

/**
 * 検索実行処理。
 *
 */
function asOnClick_actionSearch() {
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }

    //初期化
    $("#pageType").val("");
    $("#patternId").val("");
    $("#actionType").val("");
    $("#pageStatus").val("");

    //indexからの検索
    let condition = $("#searchForm input[name=condition]:checked").val();
    let settingType = $("#searchForm input[name=settingType]:checked").val();
    let privateType = $("#searchForm input[name=privateType]:checked").val();

    if (condition === "0" || (condition === "1" && settingType === "0")) {
        //検索条件：必須項目設定
        //または
        //検索条件：公開制御設定
        //設定方法：項目制御
        //設定方法：非公開項目制御 or 公開項目制御
        let pageStatus;
        if (condition === "0") {
            //必須項目設定
            pageStatus = 0;
        } else if (privateType === "0") {
            //非公開項目制御
            pageStatus = 1;
        } else {
            //公開項目制御
            pageStatus = 2;
        }
        asStart_loadMeisaiRequired(pageStatus);
    } else if (condition === "1" && settingType === "1") {
        //検索条件：公開制御設定
        //設定方法：非公開商品制御
        asStart_loadMeisaiPrivate();
    } else if (condition === "2") {
        //検索条件：DLパターン設定
        asStart_loadMeisaiDlPattern();
    } else if (condition === "3") {
        //検索条件：ULパターン設定
        asStart_loadMeisaiUlPattern();
    }

}

/**
 * 「全選択」チェックボックス変更時処理
 * @param bool true=全選択、false=全解除
 *
 */
function asClickToggle(bool) {
    let $targetCheckbox = $("input[name='shohinFilter']");
    //表示・非表示対象行
    if (bool) {
        $targetCheckbox.prop("checked", true);
    } else {
        $targetCheckbox.prop("checked", false);
    }
    //フィルター動作
    asChangeFilter();
}

/**
 * 項目絞込設定変更時
 *
 */
function asChangeFilter() {

    let $selectTable = $("#selectTable");

    //常時表示項目以外の項目を一度全て非表示化
    $selectTable.find(".addRow:not(.always)").hide();

    //項目配列の作成
    let xShohinFilterList = [];
    $("input[name=shohinFilter]:checked").each(function () {
        xShohinFilterList.push(".addRow" + "." + $(this).val());
    });

    //カテゴリー配列の作成
    const xCategoryList = ["#shohinGroup", "#itfGroup", "#breakdownGroup", "#attachedGroup"];
    let xGroupFilterList = [];
    //4つのグループごとに処理する
    $.each(xCategoryList, function (index, xCategory) {
        $(xCategory + " :checked").each(function () {
            xGroupFilterList.push("." + $(this).attr("class").replace(" ", "."));
        });
    });

    //表示処理
    let xSelectorText = "";
    $.each(xShohinFilterList, function (index1, value1) {
        $.each(xGroupFilterList, function (index2, value2) {
            if (index1 > 0 || index2 > 0) {
                xSelectorText += ",";
            }
            xSelectorText += value1 + value2;
        });
    });
    $selectTable.find(xSelectorText).show();

    //「食材マスタ情報」の表示制御
    if ($("#userType").val() !== "6") {
        if ($("input[name=shokuzai]").prop("checked")) {
            $selectTable.find(".addRow.master_9").show();
        } else {
            $selectTable.find(".addRow.master_9").hide();
        }
    }
}

/**
 * 「全て追加」ボタン押下時処理
 */
function asClickAddAllButton() {
    let str;
    let pageType = $("#pageType").val();
    let $clone;
    let maxOrder = 0;
    let $order = $("#setTable input[name='order[]']:visible");
    let orderCount = $order.length;

    //最大の項目順を取得
    $order.each(function (index, elem) {
        if (Number($(elem).val()) > maxOrder) {
            maxOrder = Number($(elem).val());
        }
    });
    if (orderCount !== 0) {
        maxOrder = Math.floor(maxOrder / 10) * 10;
    }

    $("#selectTable .select-button:visible").each(function (index, elem) {
        str = $(elem).data("add");
        $clone = $(elem).parents(".addRow").clone();
        if (pageType === "DL") {
            $clone.find("td:last").remove(); //カラム列「UL」を除く
        }
        $clone.removeClass("addRow");
        //ボタンの変更
        $clone.find(".select-button").removeData("add").html("解除").next().hide();
        $clone.find(".select-button").attr("data-release", str);

        if (pageType === "DL" || pageType === "UL") {
            //パターン項目設定の場合
            //項目順を表示
            $clone.find(".order").show();
            //ボタンの変更
            $clone.find(".select-button").removeData("add").html("解除").next().hide();
            $clone.find(".select-button").attr("data-release", str);

            //最大の項目順 + 10を設定
            $clone.find("input[name='order[]']").val(parseInt(maxOrder) + 10);
            maxOrder += 10;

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
    if (pageType === "DL") {
        $clone.find("td:last").remove(); //カラム列「UL」を除く
    }

    //必須項目選択テーブルの行を表示
    $clone.removeClass("addRow");
    //ボタンの変更
    $clone.find(".select-button").removeData("add").html("解除").next().hide();
    $clone.find(".select-button").attr("data-release", str);

    if (pageType === "DL" || pageType === "UL") {
        let maxOrder = 0;
        let $order = $("#setTable input[name='order[]']:visible");
        let orderCount = $order.length;
        //項目順を表示
        $clone.find(".order").show();

        //最大の項目順を取得
        $order.each(function (index, elem) {
            if (Number($(elem).val()) > maxOrder) {
                maxOrder = Number($(elem).val());
            }
        });
        if (orderCount !== 0) {
            maxOrder = Math.floor(maxOrder / 10) * 10;
        }
        //最大の項目順+10を設定
        $clone.find("input[name='order[]']").val(parseInt(maxOrder) + 10);
    }
    //append
    $clone.appendTo("#setTable tbody").show();

    //ボタンを非表示、ラベルを表示
    $target.hide().next().show();

    if (pageType === "required") {
        asOnChange_orderRequired();
    }
}

/**
 * 「全て解除」ボタン押下時処理
 */
function asClickReleaseAllButton() {
    let str;

    $("#setTable .select-button").each(function (index, elem) {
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
    //更新コマンドボタン
    let pageType = $("#pageType").val();
    let actionType = $("#actionType").val();
    let pageStatus = $("#pageStatus").val();
    let targetTenpo = $("input[name='targetTenpo']:checked").val();
    let shohinType = $("input[name='shohinType']:checked").val();

    let xMergeData = [
        {"name": "pageType", "value": pageType},
        {"name": "actionType", "value": actionType},
        {"name": "pageStatus", "value": pageStatus},
        {"name": "targetTenpo", "value": targetTenpo},
        {"name": "shohinType", "value": shohinType}
    ];

    switch (pageType) {
        case "required":
            if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
                return;
            }
            if (pageStatus === "0") {
                as_updateRequired(aspit.getFormData(setForm, null, null));
            } else {
                as_updatePrivateItem(aspit.getFormData(setForm, xMergeData, null));
            }
            break;
        case "privateShohin":
            if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
                return;
            }
            as_updatePrivateShohin(aspit.getFormData(setForm, xMergeData, null));
            break;
        case "DL":
            //入力検索条件を検証する
            if (!afValidate_updateDlPattern()) {
                return;
            }
            //更新確認
            if (actionType === "modify") {
                if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
                    return;
                }
            } else {
                if (!confirm(getAspitMessage(CODE_CONFIRM_INSERT))) {
                    return;
                }
            }
            as_updateDlPattern(aspit.getFormData(setForm, xMergeData, null));
            break;
        case "UL":
            //入力検索条件を検証する
            if (!afValidate_updateUlPattern()) {
                return;
            }
            as_updateUlPattern(aspit.getFormData(setForm, xMergeData, null));
            break;
    }
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateDlPattern() {
    let $obj;

    //パターン名
    $obj = $("#patternName");
    if (!aspit.validateNotEmpty($obj, "パターン名")) {
        return false;
    }
    //商品情報ファイル名
    $obj = $("#shohin");
    if (!aspit.validateNotEmpty($obj, "商品情報ファイル名")) {
        return false;
    }
    if (!aspit.isValidStringCode($obj.val())) {
        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "商品情報ファイル名"));
        aspit.setFocus($obj);
        return false;
    }
    //ITF情報ファイル名
    $obj = $("#itf");
    if (!aspit.validateNotEmpty($obj, "ITF情報ファイル名")) {
        return false;
    }
    if (!aspit.isValidStringCode($obj.val())) {
        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "ITF情報ファイル名"));
        aspit.setFocus($obj);
        return false;
    }
    //内訳情報ファイル名
    $obj = $("#breakdown");
    if (!aspit.validateNotEmpty($obj, "内訳情報ファイル名")) {
        return false;
    }
    if (!aspit.isValidStringCode($obj.val())) {
        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "内訳情報ファイル名"));
        aspit.setFocus($obj);
        return false;
    }
    //画像添付ファイル情報ファイル名
    $obj = $("#attached");
    if (!aspit.validateNotEmpty($obj, "画像添付ファイル情報ファイル名")) {
        return false;
    }
    if (!aspit.isValidStringCode($obj.val())) {
        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "画像添付ファイル情報ファイル名"));
        aspit.setFocus($obj);
        return false;
    }
    //食材情報ファイル名
    $obj = $("#shokuzai");
    if ($obj.val() !== "") {
        if (!aspit.isValidStringCode($obj.val())) {
            alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "食材情報ファイル名"));
            aspit.setFocus($obj);
            return false;
        }
    }
    //アレルギー情報出力パターン
    if ($("input[name='allergy']:checked").val() === "2") {
        if (!aspit.validateNotEmpty($("#allergy_include"), "アレルギー情報出力パターン 含む")) {
            return false;
        }
        if (!aspit.validateNotEmpty($("#allergy_notInclude"), "アレルギー情報出力パターン 含まない")) {
            return false;
        }
        if (!aspit.validateNotEmpty($("#allergy_notEntered"), "アレルギー情報出力パターン 未入力")) {
            return false;
        }
        if (!aspit.validateNotEmpty($("#allergy_later"), "アレルギー情報出力パターン 後日登録")) {
            return false;
        }
    }

    //チェックOK
    return true;
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateUlPattern() {
    let $obj;

    //パターン名
    $obj = $("#patternName");
    if (!aspit.validateNotEmpty($obj, "パターン名")) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * 更新実行処理。(必須項目設定)
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateRequired(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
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
            //コマンドボタン非表示
            $("#commandUpdate").addClass("display-none");
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            //編集フラグ
            isModified_meisaiForm = false;
        }
    });
}

/**
 * 更新実行処理。(非公開項目制御 / 公開項目制御)
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updatePrivateItem(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    //コマンドボタンを非表示
    $("#commandUpdate").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updatePrivateItem",
        url: URL_UPDATE_PRIVATE_ITEM,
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
            //コマンドボタン非表示
            $("#commandUpdate").addClass("display-none");
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            //編集フラグ
            isModified_meisaiForm = false;
        }
    });
}

//endregion

//region loadMeisaiRequired用の関数（必須項目設定）

/**
 * loadMeisaiRequiredボタン押下時処理。
 *
 * @param pageStatus 処理ステータス
 */
function asStart_loadMeisaiRequired(pageStatus) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //値の保持
    $("#pageStatus").val(pageStatus);
    let xMergeData = [
        {"name": "pageStatus", "value": pageStatus}
    ];
    //検索実行
    as_loadMeisaiRequired(aspit.getFormData(searchForm, xMergeData, null));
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
            //パターンステップの非表示
            asShow_patternStep(false, 0);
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
    //編集フラグ
    isModified_meisaiForm = true;
    //値の保持
    $("#pageType").val("required");
    //処理待ち画像非表示化
    aspit.closeLoadingWait();

    //・項目レイヤの生成
    asInitialize_descriptionLayers();
}

function asOnChange_orderRequired() {
    //tr要素を取得して並び替え
    let $orderRow = $("#setTable tbody tr.orderRow");

    let $elements = $orderRow.sort(function (before, after) {
        //データ属性の値を参照
        let beforeMasterCode = $(before).find("input[name='masterCode[]']").val();
        let afterMasterCode = $(after).find("input[name='masterCode[]']").val();
        let beforeOrder = $(before).find("input[name='order[]']").val();
        let afterOrder = $(after).find("input[name='order[]']").val();
        let beforeVal;
        let afterVal;

        beforeVal = Number(beforeMasterCode + ("000" + beforeOrder).slice(-3));
        afterVal = Number(afterMasterCode + ("000" + afterOrder).slice(-3));

        //昇順ソート
        if (beforeVal > afterVal) {
            return 1;
        } else if (beforeVal < afterVal) {
            return -1;
        }
        return 0;
    });

    $orderRow.remove();

    $elements.each(function () {
        $("#setTable tbody").append($(this));
    });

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

    //検索実行
    as_loadMeisaiPrivate(aspit.getFormData(searchForm, null, null));
}

/**
 * loadMeisaiPrivateShohin用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadMeisaiPrivateShohin(vObj, vPaginatorName) {

    //検索実行
    as_loadMeisaiPrivateShohin(aspit.getFormData(selectForm, null, vPaginatorName));
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisaiPrivate(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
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
            //パターンステップの非表示
            asShow_patternStep(false, 0);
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

    //選択、設定コンテナの非表示
    $("#privateSelectContainer").addClass("display-none");
    $("#privateSetContainer").addClass("display-none");
    //編集フラグ
    isModified_meisaiForm = true;
    //値の保持
    $("#pageType").val("privateShohin");
    //処理待ち画像非表示化
    jQuery.when(dfd_com()).always(aspit.closeLoadingWait);
}

/**
 * 検索実行処理。
 *
 */
function asOnClick_actionPrivateSearch() {

    //入力検索条件を検証する
    if (!afValidate_privateSearch()) {
        return;
    }

    //ページネーション用のdetailCountを初期化
    $("#detailCount").val("");

    as_kickExeLoadMeisai(aspit.getFormData(privateSearchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_privateSearch() {
    let $makerCodeFrom = $("#makerCodeFrom");
    let $makerCodeTo = $("#makerCodeTo");
    let $makerPrivateCodeFrom = $("#makerPrivateCodeFrom");
    let $makerPrivateCodeTo = $("#makerPrivateCodeTo");
    let $commonShohinCodeFrom = $("#commonShohinCodeFrom");
    let $commonShohinCodeTo = $("#commonShohinCodeTo");
    let $makerName = $("#makerName");
    let $shohinName = $("#shohinName");
    let $kigyoShokuzaiCodeFrom = $("#kigyoShokuzaiCodeFrom");
    let $kigyoShokuzaiCodeTo = $("#kigyoShokuzaiCodeTo");
    let $kigyoShokuzaiName = $("#kigyoShokuzaiName");

    //メーカーコード
    if (!aspit.validateNumericCode0($makerCodeFrom, "メーカーコードFROM", 10)) {
        return false;
    }
    if (!aspit.validateNumericCode0($makerCodeTo, "メーカーコードTO", 10)) {
        return false;
    }
    if (!aspit.validateCompareNumeric($makerCodeFrom, $makerCodeTo, "メーカーコード")) {
        return false;
    }

    //メーカープライベートコード
    if (!aspit.isValidStringCode($makerPrivateCodeFrom.val())) {
        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "メーカープライベートコードFROM"));
        aspit.setFocus($makerPrivateCodeFrom);
        return false;
    }
    if (!aspit.isValidStringCode($makerPrivateCodeTo.val())) {
        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "メーカープライベートコードTO"));
        aspit.setFocus($makerPrivateCodeTo);
        return false;
    }
    if (!aspit.validateCompareNumeric($makerPrivateCodeFrom, $makerPrivateCodeTo, "メーカープライベートコード")) {
        return false;
    }

    //共通商品コード
    if (!aspit.validateNumericCode0($commonShohinCodeFrom, "共通商品コードFROM", 13)) {
        return false;
    }
    if (!aspit.validateNumericCode0($commonShohinCodeTo, "共通商品コードTO", 13)) {
        return false;
    }
    if (!aspit.validateCompareNumeric($commonShohinCodeFrom, $commonShohinCodeTo, "共通商品コード")) {
        return false;
    }

    //メーカー名
    if (!aspit.validateMaxLength($makerName, "メーカー名", 50)) {
        return false;
    }

    //商品名
    if (!aspit.validateMaxLength($shohinName, "商品名", 100)) {
        return false;
    }

    //企業食材コード
    if (!aspit.isValidStringCode($kigyoShokuzaiCodeFrom.val())) {
        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "企業食材コードFROM"));
        aspit.setFocus($kigyoShokuzaiCodeFrom);
        return false;
    }
    if (!aspit.isValidStringCode($kigyoShokuzaiCodeTo.val())) {
        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "企業食材コードTO"));
        aspit.setFocus($kigyoShokuzaiCodeTo);
        return false;
    }
    if (!aspit.validateCompareNumeric($kigyoShokuzaiCodeFrom, $kigyoShokuzaiCodeTo, "企業食材コード")) {
        return false;
    }

    //企業食材名称
    if (!aspit.validateMaxLength($kigyoShokuzaiName, "企業食材名称", 50)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * 商品情報ワーク登録用Exe起動処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_kickExeLoadMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_kickExeLoadMeisai"
        , url: URL_KICK_EXE_LOAD_MEISAI
        , data: vData
        , success: json => { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                // 待ち合わせ（初回は5秒）
                setTimeout(() => {
                    as_waitLoadMeisai(json);
                }, 5000);
            } else {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * waitLoadMeisaiの処理。
 *
 *
 * @param {Object} jsonOfWaiting
 * @typedef {Object} jsonOfWaiting
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} shoriId
 * @property {string} batchId
 */
function as_waitLoadMeisai(jsonOfWaiting) {
    //待ち合わせ
    const xMergeData = [
        {"name": "shoriId", "value": jsonOfWaiting.shoriId},
        {"name": "batchId", "value": jsonOfWaiting.batchId},
        {"name": "createDateTime", "value": jsonOfWaiting.createDateTime},
    ];
    const xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitLoadMeisai"
        , url: URL_WAIT_LOAD_MEISAI
        , data: xData
        , success: json => { // 正常系処理
            if (json.status < 100) {
                //処理ｽﾃｰﾀｽ < 100 の場合は処理中
                setTimeout(() => {
                    as_waitLoadMeisai(jsonOfWaiting);
                }, 1000);
            } else if (json.status === "100") { // バッチ正常終了
                const xMergeData = [
                    {"name": "createDateTime", "value": jsonOfWaiting.createDateTime},
                    {"name": "detailCount", "value": $("#detailCount").val()},
                    {"name": "pageLimit", "value": $("#pageLimit option:selected").val()},
                ];
                //検索実行
                as_loadMeisaiPrivateShohin(aspit.getFormData(null, xMergeData, null));
            } else {
                switch (json.status) {
                    case "996": //タイムアウトエラー
                        asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
                        break;
                    case "997": //データ制限数オーバーエラー
                        asShowMainMessage("データ制限数を超えたため、検索条件を見直して再度検索を実行してください。");
                        break;
                    case "998": //抽出データ無し
                        asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
                        break;
                    default: //異常終了
                        asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                        break;
                }
                //検索結果領域の非表示
                $("#privateResultContainer").addClass("display-none");
                $("#privateSetContainer").addClass("display-none");
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisaiPrivateShohin(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateRecords").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#privateResultContainer").empty();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#privateResultContainer"
        , name: "as_loadMeisaiPrivateShohin"
        , url: URL_LOAD_MEISAI_PRIVATE_SHOHIN
        , data: vData
        , success: as_loadMeisaiPrivateShohin_success
        , error: as_loadMeisaiPrivateShohin_error
        , complete: as_loadMeisaiPrivateShohin_complete
    });
}

/**
 * as_loadMeisaiPrivateShohinの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiPrivateShohin_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisaiPrivateShohin").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#privateResultContainer").show();
            //コマンドボタンを表示
            $("#commandUpdateRecords").removeClass("display-none");
            //表示切替
            $("#privateSelectContainer").removeClass("display-none");
            $("#privateSetContainer").removeClass("display-none");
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
 * as_loadMeisaiPrivateShohinのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiPrivateShohin_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadMeisaiPrivateShohinの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiPrivateShohin_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //コマンドボタンを表示
    $("#commandUpdate").removeClass("display-none");

    let str;
    //必須項目選択に表示のある項目の「追加」ボタン（項目選択テーブル）非表示
    $("#setTable .select-button").each(function (index, elem) {
        str = $(elem).data("release");
        //項目選択テーブルのボタンを非表示、ラベルを表示
        $("#selectTable").find("[data-add='" + str + "']").hide().next().show();
    });
    //編集フラグ
    isModified_meisaiForm = true;
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 更新実行処理。(非公開商品制御)
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updatePrivateShohin(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    //コマンドボタンを非表示
    $("#commandUpdate").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updatePrivateShohin",
        url: URL_UPDATE_PRIVATE_SHOHIN,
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
            //コマンドボタン非表示
            $("#commandUpdate").addClass("display-none");
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            //編集フラグ
            isModified_meisaiForm = false;
        }
    });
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
    //値の保存
    $("#pageType").val("DL");
    //コマンドボタン表示
    $("#commandUpdate").addClass("display-none");
    $("#commandInsert").removeClass("display-none");
    //編集フラグ
    isModified_meisaiForm = false;
    //パターンステップの表示、ステップ１
    asShow_patternStep(true, 1);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 新規登録ボタン押下時処理
 *
 * @param $target           押下ボタン
 */

function asOnClick_insert($target) {
    //DL or UL
    let pageType = $("#pageType").val();
    asStart_loadMeisaiSelectItem(pageType, "", "");
}

/**
 * 複写、編集ボタン押下時処理
 *
 * @param $target           押下ボタン
 */

function asOnClick_actionType($target) {
    //DL or UL
    let pageType = $("#pageType").val();
    //空の場合 新規 or 有の場合 編集/複製
    let patternId = $target.data("id");
    //編集 or 複製
    let actionType = $target.data("action");
    asStart_loadMeisaiSelectItem(pageType, patternId, actionType);
}

/**
 * パターン削除ボタン押下時処理
 *
 * @param $target           押下ボタン
 */
function asOnClick_deletePattern($target) {

    //確認
    if (!confirm("削除してもよろしいですか？")) {
        return false;
    }
    let patternId = $target.data("id");
    let pageType = $("#pageType").val();
    let xMergeData = [
        {"name": "patternId", "value": patternId},
        {"name": "pageType", "value": pageType},
    ];
    as_deletePattern(aspit.getFormData(null, xMergeData, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deletePattern(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deletePattern",
        url: URL_DELETE_PATTERN,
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
            if ($("#pageType").val() === "DL") {
                asStart_loadMeisaiDlPattern();
            } else {
                asStart_loadMeisaiUlPattern();
            }

            //メッセージ表示
            asShowMainMessage(getAspitMessage(CODE_SUCCESSFUL));

            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadMeisaiUlPattern用の関数（ULパターン明細）
/**
 * loadMeisaiUlPatternボタン押下時処理。
 */
function asStart_loadMeisaiUlPattern() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //検索実行
    as_loadMeisaiUlPattern(aspit.getFormData(searchForm, null, null));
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
    //値の保存
    $("#pageType").val("UL");
    //コマンドボタン表示
    $("#commandUpdate").addClass("display-none");
    $("#commandInsert").addClass("display-none");
    //編集フラグ
    isModified_meisaiForm = false;
    //パターンステップの表示、ステップ１
    asShow_patternStep(true, 1);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region loadMeisaiSelectItem用の関数（項目選択）

/**
 * loadMeisaiSelectItem処理
 *
 * @param pageType 表示タイプ(DL/UL)
 * @param patternId パターンID
 * @param actionType 編集/複製
 *
 */
function asStart_loadMeisaiSelectItem(pageType, patternId, actionType) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //値の保持
    $("#pageType").val(pageType);
    $("#patternId").val(patternId);
    $("#actionType").val(actionType);
    //ワークの有無
    //明細から選択の遷移では存在しない
    //設定から選択の遷移（戻る）ではワークの生成時間が記載
    let createDateTime;
    let $createDateTime = $("#createDateTime");
    if ($createDateTime.length) {
        createDateTime = $createDateTime.val();
    } else {
        createDateTime = "";
    }

    let xMergeData = [
        {"name": "pageType", "value": pageType},
        {"name": "patternId", "value": patternId},
        {"name": "actionType", "value": actionType},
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
            $("#commandInsert").addClass("display-none");
            $("#commandUpdate").addClass("display-none");
            //パターンステップの表示、ステップ２
            asShow_patternStep(true, 2);

            //食材の表示／非表示
            let $shokuzaiArea = $(".shokuzaiArea");
            if ($("#pageType").val() === "DL") {
                $shokuzaiArea.removeClass("display-none");
            } else {
                $shokuzaiArea.addClass("display-none");
            }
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
    //DL/UL項目選択に表示のある項目の「追加」ボタン（項目選択テーブル）非表示
    $("#setTable .select-button").each(function (index, elem) {
        str = $(elem).data("release");
        //項目選択テーブルのボタンを非表示、ラベルを表示
        $("#selectTable").find("[data-add='" + str + "']").hide().next().show();
    });

    //UL項目選択が必須項目の場合、「追加」ボタン（項目選択テーブル）非表示
    $("#setTable .required").each(function (index, elem) {
        str = $(elem).data("release");
        //項目選択テーブルのボタンを非表示、ラベルを表示
        $("#selectTable").find("[data-add='" + str + "']").hide().next().show();
    });

    //項目順の並び替え
    asOnChange_order();
    //編集フラグ
    isModified_meisaiForm = true;
    //処理待ち画像非表示化
    aspit.closeLoadingWait();

    //・項目レイヤの生成
    asInitialize_descriptionLayers();
}

/**
 * 項目順変更時
 *
 */

function asOnChange_order() {
    let orderNum = 10;
    //tr要素を取得して並び替え
    let $elements = $("#setTable tbody tr").sort(function (before, after) {
        //データ属性の値を参照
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

    $("#setTable tbody").empty();

    $elements.each(function () {
        $("#setTable tbody").append($(this));
        if ($(this).is(":visible")) {
            $(this).find("input[name='order[]']").val(orderNum);
            orderNum += 10;
        }
    });

}

//endregion

//region loadMeisaiSetDl用の関数（DLパターン内容設定）
/**
 * loadMeisaiSetPatternボタン押下時処理。
 */
function asStart_loadMeisaiSetDl() {
    asHideMainMessage();

    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadMeisaiSetPattern("DL")) {
        return;
    }

    //値の保存
    let pageType = $("#pageType").val();
    let patternId = $("#patternId").val();
    let actionType = $("#actionType").val();

    let xMergeData = [
        {"name": "pageType", "value": pageType},
        {"name": "patternId", "value": patternId},
        {"name": "actionType", "value": actionType},
    ];

    //画面遷移
    as_loadMeisaiSetDl(aspit.getFormData(setForm, xMergeData, null));
}

/**
 * 入力検索条件を検証する。
 * @param page ページ区分（DL or UL)
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisaiSetPattern(page) {

    //項目順
    let emptyCount = 0;
    let numericCount = 0;
    let numArray = [];
    $("#setTable input[name='order[]']").each(function () {
        //必須チェック
        if (!aspit.notEmpty($(this).val())) {
            emptyCount++;
        }
        //数値チェック
        if (!aspit.isValidNumericCode($(this).val())) {
            numericCount++;
        }
        if ($(this).is(":visible")) {
            numArray.push($(this).val());
        }
    });
    if (numArray.length === 0) {
        alert(page + "項目を一つ以上設定してください");
        return false;
    } else if (emptyCount > 0) {
        alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "項目順"));
        return false;
    } else if (numericCount > 0) {
        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_DIGIT, "項目順"));
        return false;
    }
    //重複チェック
    let resultArray = new Set(numArray);
    if (resultArray.size !== numArray.length) {
        alert("項目順が重複しています");
        return false;
    }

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
            //コマンドボタンの表示切替
            $("#commandInsert").addClass("display-none");
            $("#commandUpdate").removeClass("display-none");
            //パターンステップの表示、ステップ３
            asShow_patternStep(true, 3);
            //初期イベント処理
            asOnChange_fileType();
            asOnChange_outputType();
            asOnChange_allergy();
            if ($("input[name='gyosha[]']:eq(0)").prop("checked")) {
                asOnClick_selectAllGyosha(true);
            }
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
    //編集フラグ
    isModified_meisaiForm = true;
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * ファイル形式変更時
 */
function asOnChange_fileType() {
    let fileType = $("input[name='fileType']:checked").val();
    let $target = $(".fileTypeStr");
    let $check = $("input[name='itemName']");
    switch (fileType) {
        case "0":
            $target.text("CSV");
            $check.prop("disabled", false);
            break;
        case "1":
            $target.text("DAT");
            $check.prop("disabled", true);
            break;
    }
}

/**
 * 「項目名を出力する」チェック制御処理
 */
function asControl_itemName() {
    let fileType = $("input[name='fileType']:checked").val();
    let $check = $("input[name='itemName']");
    switch (fileType) {
        case "0":
            $check.prop("checked", true);
            break;
        case "1":
            $check.prop("checked", false);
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
    let $targetCheckbox = $("input[name='gyosha[]']");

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
    let $targetCheckbox = $("input[name='gyosha[]']:eq(0)");
    let bool = $targetCheckbox.prop("checked");
    asOnClick_selectAllGyosha(bool);
}

/**
 * 戻るボタン処理
 *
 */
function asOnClick_backToSelectPattern() {
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return;
        }
    }

    //値の取得
    let pageType = $("#pageType").val();
    let patternId = $("#patternId").val();
    let actionType = $("#actionType").val();
    //ワークの有無
    let createDateTime = $("#createDateTime").val();

    let xMergeData = [
        {"name": "pageType", "value": pageType},
        {"name": "patternId", "value": patternId},
        {"name": "actionType", "value": actionType},
        {"name": "createDateTime", "value": createDateTime},
    ];

    //検索実行
    as_loadMeisaiSelectItem(aspit.getFormData(searchForm, xMergeData, null));

}

/**
 * 更新実行処理。(DLパターン設定)
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateDlPattern(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateDlPattern",
        url: URL_UPDATE_DL_PATTERN,
        data: vData,
        success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {int} resultCode
             * @property {string} resultMessage
             */

            //メッセージ表示
            if (json.resultCode !== 2001) {
                //コマンドボタン非表示
                $("#commandUpdate").addClass("display-none");
                //ステップエリアを非表示
                asShow_patternStep(true, 1);
                //明細の再読み込み
                asStart_loadMeisaiDlPattern();
            }

            //メッセージ表示
            asShowMainMessage(json.resultMessage);

        }, error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: () => { // 共通後処理

            //編集フラグ
            isModified_meisaiForm = false;
            //処理待ち画像非表示化
            aspit.closeLoadingWait();

        }
    });
}

//endregion

//region loadMeisaiSetUl用の関数（ULパターン内容設定）
/**
 * loadMeisaiSetPatternボタン押下時処理。
 */
function asStart_loadMeisaiSetUl() {
    asHideMainMessage();

    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadMeisaiSetPattern("UL")) {
        return;
    }

    //値の保存
    let pageType = $("#pageType").val();
    let patternId = $("#patternId").val();
    let actionType = $("#actionType").val();

    let xMergeData = [
        {"name": "pageType", "value": pageType},
        {"name": "patternId", "value": patternId},
        {"name": "actionType", "value": actionType}
    ];

    //画面遷移
    as_loadMeisaiSetUl(aspit.getFormData(setForm, xMergeData, null));
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisaiSetUl(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();

    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadMeisaiSetUl"
        , url: URL_LOAD_MEISAI_SET_UL
        , data: vData
        , success: as_loadMeisaiSetUl_success
        , error: as_loadMeisaiSetUl_error
        , complete: as_loadMeisaiSetUl_complete
    });
}

/**
 * as_loadMeisaiSetUlの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiSetUl_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisaiSetUl").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            //コマンドボタンの表示切替
            $("#commandInsert").addClass("display-none");
            $("#commandUpdate").removeClass("display-none");
            //パターンステップの表示、ステップ３
            asShow_patternStep(true, 3);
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
 * as_loadMeisaiSetUlのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiSetUl_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadMeisaiSetUlの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiSetUl_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //編集フラグ
    isModified_meisaiForm = true;
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 更新実行処理。(ULパターン設定)
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateUlPattern(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateUlPattern",
        url: URL_UPDATE_UL_PATTERN,
        data: vData,
        success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {int} resultCode
             * @property {string} resultMessage
             */

            //コマンドボタン非表示
            $("#commandUpdate").addClass("display-none");
            //ステップエリアを非表示
            asShow_patternStep(true, 1);
            //明細の再読み込み
            asStart_loadMeisaiUlPattern();
            //メッセージ表示
            asShowMainMessage(json.resultMessage);

        }, error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: () => { // 共通後処理
            //編集フラグ
            isModified_meisaiForm = false;
            //処理待ち画像非表示化
            aspit.closeLoadingWait();

        }
    });
}

//endregion
