/*以下、グローバル変数定義 */
/*global URL_LOAD_SELECTING_ITEM: false */
/*global URL_LOAD_DETAIL_SETTING: false */
/*global URL_LOAD_CRITERIA_SETTING: false */
/*global URL_DELETE_PATTERN: false */
/*global URL_UPDATE_PATTERN: false */
/*global URL_LOAD_LAYER_MAIL_SAMPLES: false */
/*global URL_LOAD_LAYER_FORMULA_SETTING: false */
/*global URL_UPDATE_FORMULA_SETTING: false */
/*global SHORI_MODE_EDIT: false */
/*global SHORI_MODE_COPY: false */
/*global SHORI_MODE_DELETE: false */
/*global SHORI_MODE_EDIT_TEXT: false */
/*global SHORI_MODE_COPY_TEXT: false */
/*global PATTERN_ITEM_MAX_COUNT: false */
/*global MAX_COL_INDEX: false */


/**
 * 「パターン設定」画面用JavaScriptファイル
 *
 * @version  Rev 25.2.5   V2A9-1011 売上報告メールの機能追加（s-1302） 新規作成 by 川上
 * @version  Rev 25.4.25   V2A9-1011 売上報告メールの機能追加（s-1302） by 中間
 */

/**
 * 画面遷移フォームの要素定義
 *
 * @typedef {Object} gotoTmfj60Form
 * @typedef {Object} gotoTmfj61Form
 */


/**
 * パターン選択フォームの要素定義
 *
 * @typedef {Object} patternSelectForm
 */

/**
 * 計算式設定フォームの要素定義
 *
 * @typedef {Object} addCalculationItemForm
 */

//編集フラグ
let isModified_patternSelectForm;
let isModified_formulaSettingForm;
//計算項目追加
let CALCULATION_ITEM_INPUT = "(入力値)";
//セレクトボックス用のDeferredインタフェース
let dfd_tenpo;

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
        let $xShoriMode = $("#shoriMode");
        switch (this.id) {
            case "commandGotoTmfj60":
                //パターン設定（コマンドリスト）
                $xShoriMode.val("");
                asOnClick_gotoTmfj60();
                break;
            case "commandUpdatePattern":
                //更新（コマンドリスト）
                asOnClick_updatePattern();
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm("抽出条件をリセットしてよろしいですか？")) {
                    let $xResetFlag = $("#resetFlag");
                    $xResetFlag.val("1");
                    as_loadCriteriaSetting(aspit.getFormData(patternSelectForm, null, null));
                    $xResetFlag.val("0");
                }
                break;
            case "backToStep1_top":
            case "backToStep1_bottom":
                //ステップ２：戻る
                $xShoriMode.val("");
                asOnClick_gotoTmfj60();
                break;
            case "forwardToStep3_top":
            case "forwardToStep3_bottom":
                //ステップ２：詳細設定
                asOnClick_loadDetailSetting();
                break;
            case "addItemAll":
                //ステップ２：全て追加
                asOnClick_addItemAll();
                break;
            case "cancelItemAll":
                //ステップ２：全て解除
                asOnClick_cancelItemAll();
                break;
            case "sort":
                //ステップ２：並び替え
                asOnClick_sort();
                break;
            case "backToStep2_top":
            case "backToStep2_bottom":
                //ステップ３：戻る
                asOnClick_backToStep2();
                break;
            case "saveCalculationConfig":
                //計算項目追加レイヤ：設定
                asOnClick_updateFormulaSetting();
                break;
            case "forwardToStep4_top":
            case "forwardToStep4_bottom":
                //ステップ3：抽出条件設定
                asOnClick_loadCriteriaSetting();
                break;
            case "backToStep3":
                //ステップ４：戻る
                asOnClick_backToStep3();
                break;
            default:
                if ($(this).hasClass("patternEdit")) {
                    //ステップ１：編集
                    asOnClick_patternEdit($(this).data("idx"));
                } else if ($(this).hasClass("patternCopy")) {
                    //ステップ１：複写
                    asOnClick_patternCopy($(this).data("idx"));
                } else if ($(this).hasClass("patternDelete")) {
                    //ステップ１：削除
                    asOnClick_patternDelete($(this).data("idx"));
                } else if ($(this).hasClass("addItem")) {
                    //ステップ２：追加
                    asOnClick_addItem(this);
                } else if ($(this).hasClass("cancelItem")) {
                    //ステップ２、ステップ３：解除
                    if (confirm(getAspitMessage(CODE_CONFIRM_DESELECT))) {
                        asOnClick_cancelItem(this);
                    }
                } else if ($(this).hasClass("sampleConfig")) {
                    //ステップ３：サンプル表示
                    asOnClick_loadLayerMailSamples();
                } else if ($(this).hasClass("calculationConfig")) {
                    //ステップ３：計算式設定
                    asOnClick_loadLayerFormulaSetting(this);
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
    /*--------------------
     * 検索レイヤ表示用
     */

    /*--------------------
     * パターン設定フォームイベント割り当て
     */
    //売上報告メールパターン設定：編集フラグの有効可
    $(document).on("change", "#patternSelectForm input, #patternSelectForm select", function () {
        isModified_patternSelectForm = true;
    });

    /*--------------------
     * ステップ１：パターン選択フォームイベント割り当て
     */
    //ステップ１：基本パターングループ開閉
    $(document).on("click", ".group-header", function () {
        $(".patternGroup").toggle();
        if ($(this).find(".toggleIconOn").hasClass("display-none")) {
            $(this).find(".toggleIconOn").removeClass("display-none");
            $(this).find(".toggleIconOff").addClass("display-none");
        } else {
            $(this).find(".toggleIconOff").removeClass("display-none");
            $(this).find(".toggleIconOn").addClass("display-none");
        }
    });

    /*--------------------
     * ステップ２：項目選択フォームイベント割り当て
     */
    //ステップ２：出力形式により選択可能項目を制御
    $(document).on("change", ".outputTypeRadio", function () {
        let $xOutputTypeChecked = $("input:radio[name='outputType']:checked");
        let $xHidOutputType = $("#hidOutputType");
        let $xLoadSelectingItemMoto = $("#detailTable_loadSelectingItem_moto");
        let $xLoadSelectingItemSelected = $("#detailTable_loadSelectingItem_selected");

        if ($xOutputTypeChecked.val() !== "1") {
            if (confirm("PDF、CSVに出力不可の項目が選択できなくなります。変更してよろしいですか？")) {
                if ($xOutputTypeChecked.val() === "2") {
                    //PDF添付を選択の場合
                    //選択可能項目部
                    $xLoadSelectingItemMoto.find(".csvDisplayNone").each(function () {
                        $("#trListMeisai_" + this.id).removeClass("display-none");
                    });
                    $xLoadSelectingItemMoto.find(".pdfDisplayNone").each(function () {
                        $("#trListMeisai_" + this.id).addClass("display-none");
                    });
                    //ユーザ選択項目部
                    $xLoadSelectingItemSelected.find(".pdfDisplayNone").each(function () {
                        asOnClick_cancelItem(this);
                    });
                } else {
                    //CSV添付を選択の場合
                    //選択可能項目部
                    $xLoadSelectingItemMoto.find(".pdfDisplayNone").each(function () {
                        $("#trListMeisai_" + this.id).removeClass("display-none");
                    });
                    $xLoadSelectingItemMoto.find(".csvDisplayNone").each(function () {
                        $("#trListMeisai_" + this.id).addClass("display-none");
                    });
                    //ユーザ選択項目部
                    $xLoadSelectingItemSelected.find(".csvDisplayNone").each(function () {
                        asOnClick_cancelItem(this);
                    });
                }
                $xHidOutputType.val($xOutputTypeChecked.val());
            } else {
                document.getElementById("outputtype-" + $xOutputTypeChecked.val()).checked = false;
                document.getElementById("outputtype-" + $xHidOutputType.val()).checked = true;
            }
        } else {
            //メール本文を選択の場合
            $xLoadSelectingItemMoto.find(".pdfDisplayNone, csvDisplayNone").each(function () {
                $("#trListMeisai_" + this.id).removeClass("display-none");
            });
            $xHidOutputType.val($xOutputTypeChecked.val());
        }
    });

    /*--------------------
     * ステップ３：詳細設定フォームイベント割り当て
     */
    //並び順ラジオボタンの変更により小計出力の表示制御
    $(document).on("change", "input[name=sort]", function () {
        asChangeSortRadio();
    });

    //ランキング出力チェックボックスの変更によりランキング数の活性・非活性
    $(document).on("change", "#salesRanking_1day, #salesRanking_total", function () {
        asChangeRankingCountDisable();
    });

    //計算項目追加レイヤ：編集フラグの有効可
    $(document).on("change", "#addCalculationItemForm input, #addCalculationItemForm select", function () {
        isModified_formulaSettingForm = true;
    });
    //計算項目追加レイヤ：演算子、括弧
    $(document).on("change", ".operatorOrBracket", function () {
        asEditFormula();
    });
    //計算項目追加レイヤ：入力値
    $(document).on("blur", ".calculationInput", function () {
        asEditFormula();
    });
    //計算項目追加レイヤ：計算項目
    $(document).on("change", ".calculationItemName", function () {
        asTxtDisabled(this);
        asEditFormula();
    });

    return true;
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書き★
 *
 */
function asInitialize() { // jshint ignore:line
    let $xShoriMode = $("#shoriMode");
    switch ($xShoriMode.val()) {
        case SHORI_MODE_EDIT:
            //編集
            asShowMainMessage(getAspitMessage(CODE_UPDATE_SUCCESSFUL));
            break;
        case SHORI_MODE_COPY:
            //複写
            asShowMainMessage(getAspitMessage(CODE_INSERT_SUCCESSFUL));
            break;
        case SHORI_MODE_DELETE:
            //削除
            asShowMainMessage(getAspitMessage(CODE_DELETE_SUCCESSFUL));
            break;
        default:
            asHideMainMessage();
            break;
    }
    $xShoriMode.val("");

    //表示制御

    //コマンドボタンの表示制御
    $("#commandGotoTmfj60").removeClass("display-none");

    aspit.closeLoadingWait();
}

/**
 * 画面遷移前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_patternSelectForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "パターン設定"))) {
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
    if (isModified_formulaSettingForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
    }
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数（パターン選択画面（初期表示））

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

/**
 * ステップ１：編集ボタン押下時処理。
 *
 * @param vId
 */
function asOnClick_patternEdit(vId) {
    $("#shoriMode").val(SHORI_MODE_EDIT);
    let xMergeData = [{"name": "idx", "value": vId}];
    as_loadSelectingItem(aspit.getFormData(patternSelectForm, xMergeData, null));
}

/**
 * ステップ１：複写ボタン押下時処理。
 *
 * @param vId
 */
function asOnClick_patternCopy(vId) {
    $("#shoriMode").val(SHORI_MODE_COPY);
    let xMergeData = [{"name": "idx", "value": vId}];
    as_loadSelectingItem(aspit.getFormData(patternSelectForm, xMergeData, null));
}

/**
 * ステップ１：削除ボタン押下時処理。
 *
 * @param vId
 */
function asOnClick_patternDelete(vId) {
    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    $("#shoriMode").val(SHORI_MODE_DELETE);
    let xMergeData = [{"name": "patternCode", "value": $("#hidPatternCode_" + vId).val()}];
    as_deletePattern(aspit.getFormData(null, xMergeData, null));
}

//endregion

//region loadSelectingItem用の関数（項目選択画面（ステップ２））

/**
 * loadSelectingItem押下時処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadSelectingItem(vData) {
    //一番上にスクロールさせる
    aspit.scrollTop();
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadSelectingItem"
        , url: URL_LOAD_SELECTING_ITEM
        , data: vData
        , success: as_loadSelectingItem_success
        , error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            $("#resultContainer").removeClass("criteria-group-content").empty();
        }
        , complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * as_loadSelectingItemの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadSelectingItem_success(responseText, textStatus, jqXHR) {
    let $xResultCodeLoadSelectingItem = $("#resultCode_loadSelectingItem");
    switch ($xResultCodeLoadSelectingItem.val() - 0) {
        case CODE_SUCCESSFUL:
            let $xShoriMode = $("#shoriMode");
            let $xTitleMainPatternConfig = $("#titleMainPatternConfig");
            //タイトル文言の編集
            if ($xShoriMode.val() === SHORI_MODE_EDIT) {
                if ($xTitleMainPatternConfig.text().indexOf(SHORI_MODE_EDIT_TEXT) === -1) {
                    $xTitleMainPatternConfig.text($xTitleMainPatternConfig.text() + SHORI_MODE_EDIT_TEXT);
                }
            } else if ($xShoriMode.val() === SHORI_MODE_COPY) {
                if ($xTitleMainPatternConfig.text().indexOf(SHORI_MODE_COPY_TEXT) === -1) {
                    $xTitleMainPatternConfig.text($xTitleMainPatternConfig.text() + SHORI_MODE_COPY_TEXT);
                }
            }
            //ステップの背景色変更
            $(".setting-step").removeClass("setting-step-current");
            $("#step2").addClass("setting-step-current");
            //ステップカウント
            $("#stepCount").removeClass("display-none").text("パターン設定完了まで残り２ステップ");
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
    if ($xResultCodeLoadSelectingItem.val() - 0 !== CODE_SUCCESSFUL) {
        $("#resultContainer").removeClass("criteria-group-content").empty();
    }
    //出力形式による表示項目制御
    let $xLoadSelectingItemMoto = $("#detailTable_loadSelectingItem_moto");
    switch ($("input:radio[name='outputType']:checked").val()) {
        case "2":
            $xLoadSelectingItemMoto.find(".pdfDisplayNone").each(function () {
                $("#trListMeisai_" + this.id).addClass("display-none");
            });
            break;
        case "3":
            $xLoadSelectingItemMoto.find(".csvDisplayNone").each(function () {
                $("#trListMeisai_" + this.id).addClass("display-none");
            });
            break;
    }
}

/**
 * 項目選択画面の入力を検証する。(ステップ２)
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_itemSelectForm() {
    //項目順の数値チェック
    let xMeisaiCount = $("#detailTable_loadSelectingItem_selected").find("tbody tr").length;
    for (let xIdx = 0; xIdx < xMeisaiCount; xIdx++) {
        if ($("#hidMeisaiDeletedFlg_" + xIdx).val() === "1") {
            continue;
        }
        let $itemOrder = $("#itemOrder_" + xIdx);
        // 削除された行のインデックスをスキップ
        if ($itemOrder.length === 0) {
            continue;
        }
        if (!aspit.validateNumericCode0($itemOrder, "項目順", 4)) {
            return false;
        }
    }

    let xCount = 0;
    xCount += $("#hidPatternDetailListCnt").val() - 0;
    xCount += $("#hidAddCount").val() - 0;
    xCount -= $("#hidRemoveCount").val() - 0;

    //0件チェック
    if (xCount === 0) {
        alert("１つ以上選択してください。");
        return false;
    }

    //チェックOK
    return true;
}

/**
 * ステップ２：全て追加ボタン押下時処理。
 *
 */
function asOnClick_addItemAll() {
    $(".addItem").each(function () {
        asOnClick_addItem(this);
    });
}

/**
 * 追加ボタン押下時処理。(ステップ２)
 *
 * @param vObj 追加ボタンのオブジェクト
 */
function asOnClick_addItem(vObj) {
    let $xHidOutputUnitKubun = $("#hidOutputUnitKubun");
    if ($xHidOutputUnitKubun.val() === "1") {
        if (asGetSelectableCount() <= 0) {
            alert("既に" + PATTERN_ITEM_MAX_COUNT + "項目選択しているため追加できません");
            return false;
        }
    }

    let xIdx = vObj.id;
    let $xTable = $("#detailTable_loadSelectingItem_selected");
    let $xHidAddCount = $("#hidAddCount");

    //追加行用のテンプレートをコピーする
    let $xTr = $("#templateTable").find("tbody").find("tr").clone();

    //項目順の非活性を解除、値を設定
    $xTr.find(".itemOrder").removeAttr("disabled");
    $xTr.find(".itemOrder").val(asGetNextOrder());

    //項目名を設定
    let $xHidItemName = $("#hidItemName_" + xIdx);
    $xTr.find(".itemName").text($xHidItemName.val());
    $xTr.find(".hidItemNameAdd").val($xHidItemName.val());

    //項目型を設定
    $xTr.find(".hidItemTypeAdd").val($("#hidItemType_" + xIdx).val());

    //PDF出力可否を設定
    if ($(vObj).hasClass("pdfDisplayNone")) {
        $xTr.find(".cancelItem").addClass("pdfDisplayNone");
    }

    //CSV出力可否を設定
    if ($(vObj).hasClass("csvDisplayNone")) {
        $xTr.find(".cancelItem").addClass("csvDisplayNone");
    }

    //選択済テーブルの行数を取得する
    let xRowIdx = $xTable.find("tbody").find("tr").length;

    //属性を変更する
    asRename($xTr, xRowIdx);

    //選択済テーブルに行を追加する
    $xTable.find("tbody").append($xTr);

    $xHidAddCount.val($xHidAddCount.val() - 0 + 1);

    if ($xHidOutputUnitKubun.val() === "1") {
        //店舗単位出力の場合、選択可能項目数コメント更新
        asUpdateSelectableCountComment(asGetSelectableCount());
    }
}

/**
 * 次の項目順取得処理。
 *
 */
function asGetNextOrder() {
    let xValue = 0;
    $(".itemOrder").each(function () {
        let xTmp = $(this).val() - 0;
        if (!isNaN(xTmp)) {
            if (xValue < xTmp) {
                xValue = xTmp;
            }
        }
    });
    xValue++;
    if (xValue > 9999) {
        xValue = 9999;
    }
    return xValue;
}

/**
 * 属性変更処理。
 *
 * @param $vTr 対象行
 * @param vIdx インデックス
 */
function asRename($vTr, vIdx) {
    //項目順
    $vTr.find(".itemOrder").attr({"name": "itemOrder_" + vIdx, "id": "itemOrder_" + vIdx});
    //選択解除
    $vTr.find(".cancelItem").attr({"id": vIdx});
    //追加フラグ
    $vTr.find(".hidAddFlg").attr({"name": "hidAddFlg_" + vIdx, "id": "hidAddFlg_" + vIdx});
    //項目名
    $vTr.find(".hidItemNameAdd").attr({"name": "hidItemNameAdd_" + vIdx, "id": "hidItemNameAdd_" + vIdx});
    //項目型
    $vTr.find(".hidItemTypeAdd").attr({"name": "hidItemTypeAdd_" + vIdx, "id": "hidItemTypeAdd_" + vIdx});
}

/**
 * ステップ２：全て解除ボタン押下時処理。
 *
 */
function asOnClick_cancelItemAll() {
    if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_CONFIGULATION))) {
        return false;
    }
    $("#detailTable_loadSelectingItem_selected").find(".cancelItem").each(function () {
        asOnClick_cancelItem(this);
    });
}

/**
 * 解除ボタン押下時処理。(ステップ２)
 *
 * @param vObj 解除ボタンオブジェクト
 */
function asOnClick_cancelItem(vObj) {
    let $xHidRemoveCount = $("#hidRemoveCount");
    if ($("#hidAddFlg_" + vObj.id).val() === "0") {
        //既存行を解除する場合は非表示
        $("#trPatternMeisai_" + vObj.id).hide();
        $("#hidMeisaiDeletedFlg_" + vObj.id).val("1");
    } else {
        //追加行を解除する場合は削除
        let $xTrObj = $(vObj).closest("tr");
        $xTrObj.remove();
    }
    $xHidRemoveCount.val($xHidRemoveCount.val() - 0 + 1);

    if ($("#hidOutputUnitKubun").val() === "1") {
        //店舗単位出力の場合、選択可能項目数コメント更新
        asUpdateSelectableCountComment(asGetSelectableCount());
    }
}

/**
 * 残り選択可能項目数 取得処理。
 *@return {number} 選択可能項目数
 */
function asGetSelectableCount() {
    let xHidPatternDetailListCnt = $("#hidPatternDetailListCnt").val() - 0;
    let xHidAddCount = $("#hidAddCount").val() - 0;
    let xHidRemoveCount = $("#hidRemoveCount").val() - 0;
    return PATTERN_ITEM_MAX_COUNT - (xHidPatternDetailListCnt + xHidAddCount - xHidRemoveCount);
}

/**
 * 残り選択可能項目数コメントの更新処理。
 *
 * @param vSelectableCount 残り選択可能項目数
 */
function asUpdateSelectableCountComment(vSelectableCount) {
    if (vSelectableCount > 0) {
        $("#selectableCount").text("残り" + vSelectableCount + "項目選択可能です");
    } else {
        $("#selectableCount").text("既に" + PATTERN_ITEM_MAX_COUNT + "項目選択しているため追加できません");
    }
}

/**
 * ステップ２：並び替えボタン押下時処理。
 *
 */
function asOnClick_sort() {
    //入力内容を検証する
    if (!afValidate_itemSelectForm()) {
        return;
    }
    $("#moveMotoStep".id).val("2");
    as_loadSelectingItem(aspit.getFormData(patternSelectForm, null, null));
}

//endregion

//region loadDetailSetting用の関数（詳細設定画面（ステップ３））

/**
 * loadDetailSettingボタン押下時処理。
 */
function asOnClick_loadDetailSetting() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_itemSelectForm()) {
        return;
    }

    //検索実行
    as_loadDetailSetting(aspit.getFormData(patternSelectForm, null, null));
}

/**
 * 詳細設定画面の入力を検証する。
 *
 * @param vMoveFlag ステップ４に進む:true, ステップ２に戻る:false
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadDetailSettingForm(vMoveFlag) {
    let xIdx;
    let $xPatternName = $("#patternName");
    let $xRankingCount = $("#rankingCount");
    let $xHidPatternDetailListCnt = $("#hidPatternDetailListCnt");

    //パターン名：必須チェック
    if (!aspit.validateNotEmpty($xPatternName, "パターン名")) {
        return false;
    }
    //パターン名：最大長チェック
    if (!aspit.validateMaxLength($xPatternName, "パターン名", 50)) {
        return false;
    }
    if ($("#outputType").val() === "1") {
        //ランキング数チェック
        if (!aspit.validateNumeric($xRankingCount, "ランキング数", 2, 0, 1)) {
            return false;
        }
    }
    //説明：最大長チェック
    if (!aspit.validateMaxLength($("#patternDescription"), "説明", 100)) {
        return false;
    }
    for (xIdx = 0; xIdx < $xHidPatternDetailListCnt.val(); xIdx++) {
        if ($("#hidMeisaiDeletedFlg_" + xIdx).val() === "1") {
            continue;
        }
        //出力項目名：最大長チェック
        if (!aspit.validateMaxLength($("#outputItemName_" + xIdx), "出力項目名", 50, {"removeComma": true})) {
            return false;
        }
        //接尾語：最大長チェック
        if (!aspit.validateMaxLength($("#suffix_" + xIdx), "接尾語", 50, {"removeComma": true})) {
            return false;
        }

    }

    if (vMoveFlag) {
        //ステップ４に進む場合

        //項目選択必須
        let xCount = 0;
        xCount += $xHidPatternDetailListCnt.val() - 0;
        xCount += $("#hidAddCount").val() - 0;
        xCount -= $("#hidRemoveCount").val() - 0;
        if (xCount === 0) {
            alert("1つ以上選択してください。");
            return false;
        }

        //計算式設定必須
        for (xIdx = 0; xIdx < $xHidPatternDetailListCnt.val(); xIdx++) {
            if ($("#hidMeisaiDeletedFlg_" + xIdx).val() === "1") {
                continue;
            }
            if ($("#hidItemType_" + xIdx).val() === "4") {
                if ($("#loadLayerFormulaSetting_" + xIdx).data("set") === 0) {
                    alert("計算式を設定してください");
                    return false;
                }
            }
        }
    }

    //チェックOK
    return true;
}

/**
 * 詳細設定画面表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadDetailSetting(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdatePattern").addClass("display-none");
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadDetailSetting"
        , url: URL_LOAD_DETAIL_SETTING
        , data: vData
        , success: as_loadDetailSetting_success
        , error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            $("#resultContainer").removeClass("criteria-group-content").empty();
        }
        , complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * as_loadDetailSettingの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadDetailSetting_success(responseText, textStatus, jqXHR) {
    let $xResultCodeLoadDetailSetting = $("#resultCode_loadDetailSetting");
    switch ($xResultCodeLoadDetailSetting.val() - 0) {
        case CODE_SUCCESSFUL:
            //ステップの背景色変更
            $(".setting-step").removeClass("setting-step-current");
            $("#step3").addClass("setting-step-current");
            //ステップカウント
            $("#stepCount").removeClass("display-none").text("パターン設定完了まで残り１ステップ");
            asChangeRankingCountDisable();
            asChangeSortRadio();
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
    if ($xResultCodeLoadDetailSetting.val() - 0 !== CODE_SUCCESSFUL) {
        $("#resultContainer").removeClass("criteria-group-content").empty();
    }
}

/**
 * ステップ３：戻るボタン押下時処理。
 *
 */
function asOnClick_backToStep2() {
    //入力内容を検証する
    if (!afValidate_loadDetailSettingForm(false)) {
        return;
    }
    as_loadSelectingItem(aspit.getFormData(patternSelectForm, null, null));
}

/**
 * ステップ３：並び順ラジオボタンの変更により小計出力の表示制御
 *
 */
function asChangeSortRadio() {
    let $xSubTotalOutput = $("input[name='subtotalOutput']");
    let $xSubTotalOutput_text = $("#subtotalOutput_text");
    switch ($("input[name='sort']:checked").val()) {
        case "0":
        case "3":
            $xSubTotalOutput.prop("disabled", true);
            $xSubTotalOutput_text.text("");
            $("#subtotaloutput-0").prop("checked", true);
            $("#subtotaloutput-1").prop("checked", false);
            break;
        case "1":
            $xSubTotalOutput.prop("disabled", false);
            $xSubTotalOutput_text.text("（業態小計出力する）");
            break;
        case "2":
            $xSubTotalOutput.prop("disabled", false);
            $xSubTotalOutput_text.text("（地区小計出力する）");
            break;
    }
}

/**
 * ステップ３：ランキング数テキストボックスの活性化・非活性化。
 *
 */
function asChangeRankingCountDisable() {
    if ($("#salesRanking_1day").prop("checked") || $("#salesRanking_total").prop("checked")) {
        $("#rankingCount").prop("disabled", false);
    } else {
        $("#rankingCount").prop("disabled", true);
    }
}

//endregion

//region loadCriteriaSetting用の関数（パターン設定画面（ステップ４））

/**
 * loadCriteriaSettingボタン押下時処理。
 */
function asOnClick_loadCriteriaSetting() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadDetailSettingForm(true)) {
        return;
    }

    //検索実行
    as_loadCriteriaSetting(aspit.getFormData(patternSelectForm, null, null));
}

/**
 * 抽出条件設定画面の入力を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadCriteriaSettingForm() {
    //店舗セレクトチェック
    let $xTenpo = $("#tenpo");
    if ($xTenpo.length && !$xTenpo.val()) {
        alert("店舗を選択してください。");
        $xTenpo.focus();
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 抽出条件設定画面表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadCriteriaSetting(vData) {
    //一番上にスクロールさせる
    aspit.scrollTop();
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadCriteriaSetting"
        , url: URL_LOAD_CRITERIA_SETTING
        , data: vData
        , success: as_loadCriteriaSetting_success
        , error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * as_loadCriteriaSettingの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadCriteriaSetting_success(responseText, textStatus, jqXHR) {
    let $xResultCodeLoadCriteriaSetting = $("#resultCode_loadCriteriaSetting");
    switch ($xResultCodeLoadCriteriaSetting.val() - 0) {
        case CODE_SUCCESSFUL:
            //ステップの背景色変更
            $(".setting-step").removeClass("setting-step-current");
            $("#step4").addClass("setting-step-current");
            //ステップカウント
            $("#stepCount").removeClass("display-none").text("更新を押してパターン設定完了です");
            //更新ボタンを表示
            $("#commandUpdatePattern").removeClass("display-none");
            //セレクトボックスDeferredインタフェース作成
            asCreateSelectBox();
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
    if ($xResultCodeLoadCriteriaSetting.val() - 0 !== CODE_SUCCESSFUL) {
        $("#resultContainer").removeClass("criteria-group-content").empty();
        aspit.closeLoadingWait();
    }
}

/**
 * セレクトボックス作成処理。
 *
 */
function asCreateSelectBox() {
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //店舗セレクト用
    let tenpoCriteriaFactory = function () {
        return {};
    };
    let hidTenpo = $("#hidTenpo").val().split(",");
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, hidTenpo, false, [{
        value: "0", text: "全ての店舗"
    }]);

    /*--------------------
     * 検索レイヤ表示用
     */
    // 店舗検索レイヤ表示
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "pkey", "name", tenpoCriteriaFactory);    //従業員検索レイヤ表示

    //セレクトボックスクリア
    $("#tenpo").empty();
    //セレクトボックス初期化処理
    //店舗初期化
    dfd_tenpo()
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        })
        .always(aspit.closeLoadingWait);

}

/**
 * ステップ４：戻るボタン押下時処理。
 *
 */
function asOnClick_backToStep3() {
    //入力内容を検証する
    if (!afValidate_loadCriteriaSettingForm()) {
        return;
    }
    as_loadDetailSetting(aspit.getFormData(patternSelectForm, null, null));
}

//endregion

//region deletePattern用の関数（パターン設定削除処理）

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deletePattern(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deletePattern"
        , url: URL_DELETE_PATTERN
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage !== "") {
                asShowMainMessage(json.resultMessage);
                $("#resultContainer").removeClass("criteria-group-content").empty();
                aspit.closeLoadingWait();
            } else {
                asOnClick_gotoTmfj60();
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region updatePattern用の関数（パターン設定更新処理）

/**
 * updatePatternボタン押下時処理。
 */
function asOnClick_updatePattern() {
    let $xCommandUpdate = $("#commandUpdate");
    //コマンドボタン・メッセージを非表示
    $xCommandUpdate.addClass("display-none");
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_loadCriteriaSettingForm()) {
        //コマンドボタンを表示
        $xCommandUpdate.removeClass("display-none");
        return;
    }
    let xMessage;
    if ($("#shoriMode").val() === SHORI_MODE_EDIT) {
        xMessage = getAspitMessage(CODE_CONFIRM_UPDATE);
    } else {
        xMessage = getAspitMessage(CODE_CONFIRM_INSERT);
    }
    if (!confirm(xMessage)) {
        //コマンドボタンを表示
        $xCommandUpdate.removeClass("display-none");
        return;
    }
    isModified_patternSelectForm = false;

    //更新実行
    as_updatePattern(aspit.getFormData(patternSelectForm, null, null));
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updatePattern(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updatePattern"
        , url: URL_UPDATE_PATTERN
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage !== "") {
                //メッセージ表示
                asShowMainMessage(json.resultMessage);
                $("#resultContainer").removeClass("criteria-group-content").empty();
                aspit.closeLoadingWait();
            } else {
                asOnClick_gotoTmfj60();
            }
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadLayerMailSamples用の関数（メール本文サンプルレイヤ）

/**
 * loadLayerMailSamplesボタン押下時処理。
 */
function asOnClick_loadLayerMailSamples() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_loadDetailSettingForm(false)) {
        return;
    }

    let xHidPatternDetailListCnt = $("#hidPatternDetailListCnt").val() - 0;
    let xHidAddCount = $("#hidAddCount").val() - 0;
    let xHidRemoveCount = $("#hidRemoveCount").val() - 0;
    let xMeisaiCount = xHidPatternDetailListCnt + xHidAddCount - xHidRemoveCount;
    let xMergeData = [{"name": "meisaiCount", "value": xMeisaiCount}];
    //レイヤ表示
    as_loadLayerMailSamples(aspit.getFormData(patternSelectForm, xMergeData, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerMailSamples(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerMailSamples"
        , url: URL_LOAD_LAYER_MAIL_SAMPLES
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerMailSamples").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);
            } else {
                asShowMainMessage(getAspitMessage(resultCode));
            }
        }
        , error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadLayerFormulaSetting用の関数（計算式設定レイヤ）

/**
 * loadLayerFormulaSettingボタン押下時処理。
 *
 * @param vObj
 */
function asOnClick_loadLayerFormulaSetting(vObj) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    let xIdx = $(vObj).data("key");
    let xMergeData = [
        {"name": "hidItemCode", "value": $("#hidItemCode_" + xIdx).val()},
        {"name": "hidItemName", "value": $("#outputItemName_" + xIdx).val()},
        {"name": "hidIdx", "value": xIdx},
        {"name": "hidSettingFlag", "value": $(vObj).data("set")}
    ];

    //レイヤ表示
    as_loadLayerFormulaSetting(aspit.getFormData(patternSelectForm, xMergeData, null));
}

/**
 * 計算式設定レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerFormulaSetting(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerFormulaSetting"
        , url: URL_LOAD_LAYER_FORMULA_SETTING
        , data: vData
        , success: () => {
            let $xResultCodeLoadLayerFormulaSetting = $("#resultCode_loadLayerFormulaSetting");
            switch ($xResultCodeLoadLayerFormulaSetting.val() - 0) {
                case CODE_SUCCESSFUL:
                    //計算式再編集処理
                    asEditFormula();
                    isModified_formulaSettingForm = false;
                    aspit.openLayer(xLayerLevel);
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
            if ($xResultCodeLoadLayerFormulaSetting.val() - 0 !== CODE_SUCCESSFUL) {
                $("#resultContainer").removeClass("criteria-group-content").empty();
            }
        }
        , error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 計算式再編集処理。
 *
 */
function asEditFormula() {
    let $xItemName = $("#addCalculationItem_itemName");
    let xItemName = "";
    let xFormula = "";//表示用計算式の格納変数
    if ($xItemName.text() !== "") {
        xItemName = $xItemName.text();
    }
    for (let i = 1; i <= MAX_COL_INDEX; i++) {
        let $xCalculationItemName = $("#calculationItemName_" + i);
        let $xCalculationInput = $("#calculationInput_" + i);
        if (asCheckSelectInput($xCalculationItemName, $xCalculationInput)) {
            if (i === 1) {
                xItemName = xItemName + " = ";
            } else {
                xFormula = xFormula + asGetOperator("operator_" + (i - 1));
            }
            if (i !== MAX_COL_INDEX) {
                xFormula = xFormula + jQuery("#leftBracket_" + i).children(":selected").text();
            }
            xFormula = xFormula + asGetInput($xCalculationItemName, $xCalculationInput);
            if (i !== 1) {
                xFormula = xFormula + jQuery("#rightBracket_" + i).children(":selected").text();
            }
        } else {
            break;
        }
    }
    //表示用
    $("#addCalculationItem_calculationContents").text(xItemName + xFormula);
}

/**
 * 入力値の必須チェック。
 *
 * @param $vCalculationItemName
 * @param $vCalculationInput
 */
function asCheckSelectInput($vCalculationItemName, $vCalculationInput) {
    if ($vCalculationItemName.val() !== "") {
        if ($vCalculationItemName.val() !== CALCULATION_ITEM_INPUT) {
            //計算項目が「(入力値)」以外で選択されている
            return true;
        } else {
            if ($.trim($vCalculationInput.val()) !== "") {
                //計算項目が「(入力値)」で選択されており、入力値が入力されている
                return true;
            }
        }
    }
    return false;
}

/**
 * 演算子の変換処理。
 *
 * @param vName
 */
function asGetOperator(vName) {
    switch ($("#" + vName).val() - 0) {
        case 1:
            return " ＋ ";
        case 2:
            return " － ";
        case 3:
            return " × ";
        case 4:
            return " ÷ ";
    }
}

/**
 * 計算項目取得処理。
 *
 * @param $vCalculationItemName
 * @param $vCalculationInput
 */
function asGetInput($vCalculationItemName, $vCalculationInput) {
    //計算項目で"(入力値)"が選択されている場合は入力値を取得
    if ($vCalculationItemName.val() === CALCULATION_ITEM_INPUT) {
        return $vCalculationInput.val();
    } else {
        return $vCalculationItemName.val();
    }
}

/**
 * 入力値項目の活性・非活性処理。
 *
 * @param $vObj
 */
function asTxtDisabled($vObj) {
    let xIdx = $vObj.id.split("_")[1];

    if ($("#calculationItemName_" + xIdx).val() === CALCULATION_ITEM_INPUT) {
        //「(入力値)」が選択された場合、入力項目を活性化
        $("#calculationInput_" + xIdx).prop("disabled", false);
    } else {
        //「(入力値)」以外が選択された場合、入力項目を非活性化
        $("#calculationInput_" + xIdx).prop("disabled", true);
    }
}

//endregion

//region updateFormulaSetting用の関数（計算式設定更新処理）

/**
 * updateFormulaSettingボタン押下時処理。
 */
function asOnClick_updateFormulaSetting() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_configFormula()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_formulaSettingForm = false;

    //更新実行
    as_updateFormulaSetting(aspit.getFormData(addCalculationItemForm, null, null));
}

/**
 * 計算項目追加レイヤの入力を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_configFormula() {
    let xLeftCnt = 0;
    let xRightCnt = 0;
    for (let xIdx = 1; xIdx <= MAX_COL_INDEX; xIdx++) {
        let $xCalculationItemName = $("#calculationItemName_" + xIdx);
        let $xCalculationInput = $("#calculationInput_" + xIdx);
        //計算項目設定不正チェック
        if ($xCalculationItemName.val() === "") {
            if (asCheckSelectCalculationItemName(xIdx + 1)) {
                alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "計算項目" + xIdx));
                aspit.setFocus($xCalculationItemName);
                return false;
            } else {
                //これ以降の計算項目は選択なしのため、処理を抜ける
                break;
            }
        }
        //計算入力値の未入力チェック
        if ($xCalculationItemName.val() === CALCULATION_ITEM_INPUT && $.trim($xCalculationInput.val()) === "") {
            alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "値"));
            aspit.setFocus($xCalculationInput);
            return false;
        }
        //入力値のチェック
        if ($xCalculationItemName.val() === CALCULATION_ITEM_INPUT) {
            if (!aspit.validateNumeric($xCalculationInput, "入力値", 7, 2)) {
                return false;
            }
            if ($xCalculationInput.val() - 0 < 0.01) {
                alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "0より大きい数値"));
                aspit.setFocus($xCalculationInput);
                return false;
            }
        }
        //左右の括弧の整合性をチェック
        xLeftCnt += $("#leftBracket_" + xIdx).val() - 0;
        xRightCnt += $("#rightBracket_" + xIdx).val() - 0;
        if (xRightCnt > xLeftCnt) {
            alert("括弧の指定が正しくありません。");
            aspit.setFocus($("#leftBracket_1"));
            return false;
        }
    }
    //左右の括弧の数をチェック
    xLeftCnt = 0;
    xRightCnt = 0;
    $(".leftBracket").each(function () {
        let xCalculationItemName = $(this).parent().find(".xCalculationItemName").val();
        if (xCalculationItemName !== "") {
            xLeftCnt += $(this).val() - 0;
        }
    });
    $(".rightBracket").each(function () {
        let xCalculationItemName = $(this).parent().find(".xCalculationItemName").val();
        if (xCalculationItemName !== "") {
            xRightCnt += $(this).val() - 0;
        }
    });
    if (xLeftCnt !== xRightCnt) {
        alert("左右の括弧の数が正しくありません。");
        aspit.setFocus($("#leftBracket_1"));
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 計算項目の選択チェック。
 *
 * @param vIdx
 */
function asCheckSelectCalculationItemName(vIdx) {
    for (let xIdx = vIdx; xIdx <= MAX_COL_INDEX; xIdx++) {
        if ($("#calculationItemName_" + xIdx).val() !== "") {
            //選択あり
            return true;
        }
    }
    //選択なし
    return false;
}

/**
 * 計算式設定情報更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateFormulaSetting(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateFormulaSetting"
        , url: URL_UPDATE_FORMULA_SETTING
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {string} idx
             * @property {int} settingFlag
             */
            aspit.closeLayer(1);
            asShowMainMessage(json.resultMessage);
            //計算式設定済み
            $("#loadLayerFormulaSetting_" + json.idx).data("set", json.settingFlag);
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

//region 画面遷移用の関数（Tmfj60、Tmfj61への画面遷移）

/**
 * gotoTmfj60ボタン押下時処理。
 */
function asOnClick_gotoTmfj60() {
    if (afConfirmForPageClosing()) {
        patternSelectForm.submit();
    }
}

/**
 * gotoTmfj61ボタン押下時処理。
 */
function asOnClick_gotoTmfj61() {
    if (afConfirmForPageClosing()) {
        gotoTmfj61Form.submit();
    }
}

//endregion
