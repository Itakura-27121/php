/*以下、グローバル変数定義 */
/*global patternSelectForm: false */
/*global addCalculationItemForm: false */
/*global URL_LOAD_SELECTING_ITEM: false */
/*global URL_LOAD_DETAIL_SETTING: false */
/*global URL_LOAD_PERIODIC_OUTPUT_SETTING: false */
/*global URL_LOAD_CRITERIA_SETTING: false */
/*global URL_LOAD_LAYER_FORMULA_SETTING: false */
/*global URL_LOAD_LAYER_PERIODIC_OUTPUT_HISTORY: false */
/*global URL_DELETE_PATTERN: false */
/*global URL_UPDATE_PATTERN: false */
/*global URL_UPDATE_DOWNLOADABLE_FLAG_ALL: false */
/*global URL_UPDATE_WORK_FORMULA: false */
/*global WORK_USER_TYPE: false */
/*global SHORI_MODE_EDIT: false */
/*global SHORI_MODE_COPY: false */
/*global SHORI_MODE_DELETE: false */
/*global SHORI_MODE_UPDATE_USE_DL: false */
/*global MAX_COL_INDEX: false */
/*global FC_MODE: false */
/*global IS_POPUP: false */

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

/**
 * 「勤怠データパターン設定」画面用JavaScriptファイル
 *
 * @version Rev 18.8.27  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 * @version Rev 18.11.1  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 適用区分設定(tbf203)追加 by 力久
 * @version Rev 23.4.10  V2A9-510 60時間残業対応データ算出のための計算式追加（s-1232） by 横尾
 * @version Rev 24.4.10 V2A9-477 勤怠データダウンロードにて[マスタ基本単価_当月度開始時点]項目を追加する件（s-1217） by 川上
 * @version Rev 24.4.24  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 鷺山
 */

//セレクトボックス用のDeferredインタフェース
var dfd_kigyo;
var dfd_tenpo;
var dfd_busho;
var dfd_kanriKubun1;
var dfd_kanriKubun2;
var dfd_kanriKubun3;
//編集フラグ
var isModified_patternSelectForm;
var isModified_formulaSettingForm;
//定数
//項目最大選択数
var PATTERN_ITEM_MAX_COUNT = 600;
//計算項目追加
var CALCULATION_ITEM_INPUT = "(入力値)";
//画面遷移用URL文字列
var urlString = FC_MODE === 0 ? "" : "?fcmode=" + FC_MODE;
if (IS_POPUP) {
    urlString += urlString === "" ? "?popup=1" : "&popup=1";
}
// DLパターン区分：有休履歴一覧情報
const DL_PATTERN_PAID_HOLIDAY_HST = "4";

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
        var $shoriMode = $("#shoriMode");
        switch (this.id) {
            case "commandSearchCondition":
                //条件設定（コマンドリスト）
                asOpenTBF200();
                break;
            case "commandPattern":
                //パターン設定（コマンドリスト）
                $shoriMode.val("");
                asOpenTBF201();
                break;
            case "commandConvert":
                //変換表設定（コマンドリスト）
                $shoriMode.val("");
                asOpenTBF202();
                break;
            case "commandApplyKubun":
                //適用区分設定（コマンドリスト）
                asOpenTBF203();
                break;
            case "commandUseDLUpdate":
                //DL使用一括更新（コマンドリスト）
                asOnClickUpdateUseDL();
                break;
            case "commandUpdate":
                //更新（コマンドリスト）
                asOnClickUpdatePatternSetting();
                break;
            case "commandFixedTermOutputHistory":
                //定期出力実行履歴（コマンドリスト）
                asOnClickPeriodicOutputHistory();
                break;
            case "commandLayoutDocument":
                //レイアウト資料（コマンドリスト）
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    const $resetFlag = $("#resetFlag");
                    $resetFlag.val("1");
                    as_loadCriteriaSetting(aspit.getFormData(patternSelectForm));
                    $resetFlag.val("0");
                }
                break;
            case "backToStep1_top":
            case "backToStep1_bottom":
                //ステップ２：戻る
                $shoriMode.val("");
                asOpenTBF201();
                break;
            case "forwardToStep3_top":
            case "forwardToStep3_bottom":
                //ステップ２：詳細設定
                asOnClickDetailConfig();
                break;
            case "addItemAll":
                //ステップ２：全て追加
                asOnClickAddItemAll();
                break;
            case "cancelItemAll":
                //ステップ２：全て解除
                asOnClickCancelItemAll();
                break;
            case "sort":
                //ステップ２：並び替え
                asOnClickSort();
                break;
            case "backToStep2_top":
            case "backToStep2_bottom":
                //ステップ３：戻る
                asOnClickBackToStep2();
                break;
            case "forwardToStep4_top":
            case "forwardToStep4_bottom":
                //ステップ３：定期出力設定
                asOnClickFixedTermOutputConfig();
                break;
            case "saveCalculationConfig":
                //計算項目追加レイヤ：設定
                asOnClickUpdateWorkFormula();
                break;
            case "backToStep3":
                //ステップ４：戻る
                asOnClickBackToStep3();
                break;
            case "forwardToStep5":
                //ステップ４：抽出条件設定
                asOnClickCriteriaSetting();
                break;
            case "backToStep4":
                //ステップ５：戻る
                asOnClickBackToStep4();
                break;
            default:
                if ($(this).hasClass("patternEdit")) {
                    //ステップ１：編集
                    asOnClickPatternEdit(this.id);
                } else if ($(this).hasClass("patternCopy")) {
                    //ステップ１：複写
                    asOnClickPatternCopy(this.id);
                } else if ($(this).hasClass("patternDelete")) {
                    //ステップ１：削除
                    asOnClickPatternDelete(this.id);
                } else if ($(this).hasClass("addItem")) {
                    //ステップ２：追加
                    asOnClickAddItem(this.id);
                } else if ($(this).hasClass("cancelItem")) {
                    //ステップ２：解除
                    if (confirm(getAspitMessage(CODE_CONFIRM_DESELECT))) {
                        asOnClickCancelItem(this);
                    }
                } else if ($(this).hasClass("calculationConfig")) {
                    //ステップ３：計算式設定
                    asOnClickCalculationConfig(this.id);
                }
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * パターン設定フォームイベント割り当て
     */
    //勤怠データパターン設定：編集フラグの有効可
    $(document).on("change", "#patternSelectForm input, #patternSelectForm select", function () {
        isModified_patternSelectForm = true;
    });

    /*--------------------
     * ステップ１：パターン選択フォームイベント割り当て
     */
    //ステップ１：パターングループ開閉
    $(document).on("click", ".patternGroupToggle", function () {
        $(".patternGroup_" + this.id).toggle();
        if ($(this).find(".toggleIconOn").hasClass("display-none")) {
            $(this).find(".toggleIconOn").removeClass("display-none");
            $(this).find(".toggleIconOff").addClass("display-none");
        } else {
            $(this).find(".toggleIconOff").removeClass("display-none");
            $(this).find(".toggleIconOn").addClass("display-none");
        }
    });

    /*--------------------
     * ステップ３：詳細設定フォームイベント割り当て
     */
    //ステップ３：固定出力区分
    $(document).on("change", ".fixOutputType", function () {
        var xIdx = this.id.split("_")[1];
        if (this.value === "4") {
            $("#fixOutputValue_" + xIdx).prop("disabled", false);
            $("#formatTarget_" + xIdx).prop("disabled", true);
        } else {
            $("#fixOutputValue_" + xIdx).prop("disabled", true);
            $("#formatTarget_" + xIdx).prop("disabled", false);
        }
    });
    //計算項目追加レイヤ：計算オプション
    $(document).on("change", "#calcOptionIfMinus", function () {
        if ($(this).prop("checked")) {
            $("#addCalculationOptionContents").text("※計算結果＜0ならば、計算結果を0に置き換える");
        } else {
            $("#addCalculationOptionContents").text("");
        }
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
    //計算項目追加レイヤ：編集フラグの有効可
    $(document).on("change", "#addCalculationItemForm input, #addCalculationItemForm select", function () {
        isModified_formulaSettingForm = true;
    });

    /*--------------------
     * ステップ４：定期出力設定フォームイベント割り当て
     */
    //ステップ４：定期出力
    $(document).on("change", "input[name=fixedTermOutput]", asChangeFixedTermOutput);
    //ステップ４：出力間隔
    $(document).on("change", "input[name=outputSpan]", asChangeOutputSpan);
    //ステップ４：ファイル作成区分
    $(document).on("change", "input[name=fileKubun], input[name=tenpoKubun]", asChangeFileKubun);
    //ステップ４：対象データ
    $(document).on("change", "input[name=employeeDataKubun]", asChangeEmployeeDataKubun);
    //ステップ４：抽出期間
    $(document).on("change", "input[name=targetDateRange]", asChangeTargetDateRange);

    /*--------------------
     * ステップ５：抽出条件設定フォームイベント割り当て
     */
    //検索フォーム：企業
    $(document).on("change", "#kigyo", asOnChangeKigyo);
    //検索フォーム：従業員コード（対象データ=5：有休履歴一覧情報）
    $(document).on("change", "#employeeCode", () => {$("#displayEmployeeName").text("");});
    //ステップ５：従業員コード(指定方法)
    $(document).on("change", "#patternSelectForm input[name=employeeCode_Method]", asChangeEmployeeCodeMethod);
    //ステップ５：DL対象
    $(document).on("change", "#patternSelectForm input[name=dlTarget]", asChangeDownloadTarget);

    //▼▼▼ Tbf200, Tbf201, Tbf202で全て同じ ▼▼▼

    /*--------------------
     * 定期出力実行履歴レイヤイベント割り当て
     */
    //定期出力実行履歴レイヤフォーム：ダウンロードパターンリスト
    $(document).on("change", "#downloadPatternList", function () {
        var className = $(this).val();
        var $fixedTermOutputLog = $(".fixed-term-output-log");
        $fixedTermOutputLog.addClass("display-none");
        if (className === "0") {
            //全パターン
            $fixedTermOutputLog.removeClass("display-none");
        } else {
            $("." + className).removeClass("display-none");
        }
    });
    //定期出力実行履歴レイヤフォーム：ダウンロード
    $(document).on("click", ".csv-download-button", function () {
        $(downloadFileForm.shoriId).val($(this).find(".shori-id").val());
        downloadFileForm.submit();
    });

    //▲▲▲ Tbf200, Tbf201, Tbf202で全て同じ ▲▲▲

    return true;
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 */
function asInitialize() { // jshint ignore:line
    var $shoriMode = $("#shoriMode");
    switch ($shoriMode.val()) {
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
        case SHORI_MODE_UPDATE_USE_DL:
            //DL使用一括更新
            asShowMainMessage("ダウンロード使用設定の一括更新が完了しました。");
            break;
        default:
            asHideMainMessage();
            break;
    }
    $shoriMode.val("");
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
    if (isModified_patternSelectForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "勤怠データパターン設定"))) {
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
 * @returns {boolean} レイヤを非表示にする場合true、false時は中断
 */
function afConfirmCloseLayer() { // jshint ignore:line
    if (isModified_formulaSettingForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
    }
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数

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
 *
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

/**
 * 勤怠パターン削除処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deletePattern(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deletePattern", url: URL_DELETE_PATTERN, data: vData, success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage !== "") {
                asShowMainMessage(json.resultMessage);
                $("#resultContainer").removeClass("criteria-group-content").empty();
                aspit.closeLoadingWait();
            } else {
                asOpenTBF201();
            }
        }, error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            aspit.closeLoadingWait();
        }
    });
}

/**
 * ステップ１：編集ボタン押下時処理。
 *
 * @param vId
 */
function asOnClickPatternEdit(vId) {
    $("#shoriMode").val(SHORI_MODE_EDIT);
    var xMergeData = [{"name": "idx", "value": vId}];
    as_loadSelectingItem(aspit.getFormData(patternSelectForm, xMergeData, null));
}

/**
 * ステップ１：複写ボタン押下時処理。
 *
 * @param vId
 */
function asOnClickPatternCopy(vId) {
    $("#shoriMode").val(SHORI_MODE_COPY);
    var xMergeData = [{"name": "idx", "value": vId}];
    as_loadSelectingItem(aspit.getFormData(patternSelectForm, xMergeData, null));
}

/**
 * ステップ１：削除ボタン押下時処理。
 *
 * @param vId
 */
function asOnClickPatternDelete(vId) {
    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    $("#shoriMode").val(SHORI_MODE_DELETE);
    var xMergeData = [{"name": "patternCode", "value": $("#hidPatternCode_" + vId).val()}];
    as_deletePattern(aspit.getFormData(null, xMergeData, null));
}

//endregion

//region loadSelectingItem用の関数

/**
 * ステップ２：項目選択画面表示処理。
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
        selector: "#resultContainer",
        name: "as_loadSelectingItem",
        url: URL_LOAD_SELECTING_ITEM,
        data: vData,
        success: as_loadSelectingItem_success,
        error: as_loadSelectingItem_error,
        complete: as_loadSelectingItem_complete
    });
}

/**
 * as_loadSelectingItemの成功時処理。
 *
 */
function as_loadSelectingItem_success() {
    var $resultCodeLoadSelectingItem = $("#resultCode_loadSelectingItem");
    switch ($resultCodeLoadSelectingItem.val() - 0) {
        case CODE_SUCCESSFUL:
            var $shoriMode = $("#shoriMode");
            var $titleMainPatternConfig = $("#titleMainPatternConfig");
            //タイトル文言の編集
            if ($shoriMode.val() === SHORI_MODE_EDIT) {
                if ($titleMainPatternConfig.text().indexOf("(編集)") === -1) {
                    $titleMainPatternConfig.text($titleMainPatternConfig.text() + "(編集)");
                }
            } else if ($shoriMode.val() === SHORI_MODE_COPY) {
                if ($titleMainPatternConfig.text().indexOf("(複写)") === -1) {
                    $titleMainPatternConfig.text($titleMainPatternConfig.text() + "(複写)");
                }
            }
            //ステップの背景色変更
            $(".setting-step").removeClass("setting-step-current");
            $("#step2").addClass("setting-step-current");
            //ステップカウント
            $("#stepCount").removeClass("display-none").text("パターン設定完了まで残り３ステップ");
            $("#commandUseDLUpdate").addClass("display-none");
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
    if ($resultCodeLoadSelectingItem.val() - 0 !== CODE_SUCCESSFUL) {
        $("#resultContainer").removeClass("criteria-group-content").empty();
    }
}

/**
 * as_loadSelectingItemのエラー時処理。
 *
 */
function as_loadSelectingItem_error() {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    $("#resultContainer").removeClass("criteria-group-content").empty();
}

/**
 * as_loadSelectingItemの完了時処理。
 */
function as_loadSelectingItem_complete() {
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 追加ボタン押下時処理。(ステップ２)
 *
 * @param vIdx 選択元テーブルのインデックス
 */
function asOnClickAddItem(vIdx) {
    var $table = $("#detailTable_loadSelectingItem_selected");
    var $hidAddCount = $("#hidAddCount");

    //追加行用のテンプレートをコピーする
    var $tr = $("#templateTable").find("tbody").find("tr").clone();

    //項目順の非活性を解除、値を設定
    $tr.find(".itemOrder").removeAttr("disabled");
    $tr.find(".itemOrder").val(asGetNextOrder());

    //項目名を設定
    var $hidItemNameAfterConvert = $("#hidItemNameAfterConvert_" + vIdx);
    $tr.find(".itemName").text($hidItemNameAfterConvert.val());
    $tr.find(".hidItemNameAdd").val($("#hidItemName_" + vIdx).val());

    //対象View項目名を設定
    $tr.find(".hidViewItemNameAdd").val($hidItemNameAfterConvert.val());

    //項目型を設定
    $tr.find(".hidItemTypeAdd").val($("#hidItemType_" + vIdx).val());

    //固定値区分を設定
    $tr.find(".hidFixOutputTypeAdd").val($("#hidFixOutputType_" + vIdx).val());

    //ﾌｫｰﾏｯﾄ対象を設定
    $tr.find(".hidFormatTargetAdd").val($("#hidFormatTarget_" + vIdx).val());

    //端数処理表示区分を設定
    $tr.find(".hidFractionDisplayKubunAdd").val($("#hidFractionDisplayKubun_" + vIdx).val());

    //選択済テーブルの行数を取得する
    var xRowIdx = $table.find("tbody").find("tr").length;

    //属性を変更する
    asRename($tr, xRowIdx);

    //選択済テーブルに行を追加する
    $table.find("tbody").append($tr);

    $hidAddCount.val($hidAddCount.val() - 0 + 1);
}

/**
 * 次の項目順取得処理。
 *
 */
function asGetNextOrder() {
    var xValue = 0;
    $(".itemOrder").each(function () {
        var xTmp = parseInt($(this).val());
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
 * @param $tr 対象行
 * @param vIdx インデックス
 */
function asRename($tr, vIdx) {
    //項目順
    $tr.find(".itemOrder").attr({"name": "itemOrder_" + vIdx, "id": "itemOrder_" + vIdx});
    //選択解除
    $tr.find(".cancelItem").attr({"id": vIdx});
    //追加フラグ
    $tr.find(".hidAddFlg").attr({"name": "hidAddFlg_" + vIdx, "id": "hidAddFlg_" + vIdx});
    //項目名
    $tr.find(".hidItemNameAdd").attr({"name": "hidItemNameAdd_" + vIdx, "id": "hidItemNameAdd_" + vIdx});
    //対象View項目名
    $tr.find(".hidViewItemNameAdd").attr({"name": "hidViewItemNameAdd_" + vIdx, "id": "hidViewItemNameAdd_" + vIdx});
    //項目型
    $tr.find(".hidItemTypeAdd").attr({"name": "hidItemTypeAdd_" + vIdx, "id": "hidItemTypeAdd_" + vIdx});
    //固定値区分
    $tr.find(".hidFixOutputTypeAdd").attr({"name": "hidFixOutputTypeAdd_" + vIdx, "id": "hidFixOutputTypeAdd_" + vIdx});
    //ﾌｫｰﾏｯﾄ対象
    $tr.find(".hidFormatTargetAdd").attr({"name": "hidFormatTargetAdd_" + vIdx, "id": "hidFormatTargetAdd_" + vIdx});
    //端数処理表示区分
    $tr.find(".hidFractionDisplayKubunAdd").attr({
        "name": "hidFractionDisplayKubunAdd_" + vIdx, "id": "hidFractionDisplayKubunAdd_" + vIdx
    });
}

/**
 * 解除ボタン押下時処理。(ステップ２)
 *
 * @param vObj 解除ボタンオブジェクト
 */
function asOnClickCancelItem(vObj) {
    var $hidRemoveCount = $("#hidRemoveCount");
    if ($("#hidAddFlg_" + vObj.id).val() === "0") {
        //既存行を解除する場合は非表示
        $("#trPatternMeisai_" + vObj.id).hide();
        $("#hidMeisaiDeletedFlg_" + vObj.id).val("1");
    } else {
        //追加行を解除する場合は削除
        var xTrObj = vObj.parentNode.parentNode;
        var xTbodyObj = vObj.parentNode.parentNode.parentNode;
        xTbodyObj.removeChild(xTrObj);
    }
    $hidRemoveCount.val($hidRemoveCount.val() - 0 + 1);
}

/**
 * 詳細設定ボタン押下時処理。(ステップ２)
 *
 */
function asOnClickDetailConfig() {
    //入力内容を検証する
    if (!afValidateItemSelectForm()) {
        return;
    }
    as_loadDetailSetting(aspit.getFormData(patternSelectForm, null, null));
}

/**
 * 入力内容を検証する。(ステップ２)
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateItemSelectForm() {
    //項目順の数値チェック
    var meisaiCount = $("#detailTable_loadSelectingItem_selected").find("tbody").find("tr").length;
    for (var xIdx = 0; xIdx < meisaiCount; xIdx++) {
        if ($("#hidMeisaiDeletedFlg_" + xIdx).val() === "1") {
            continue;
        }
        if (!aspit.validateNumericCode0($("#itemOrder_" + xIdx), "項目順", 4)) {
            return false;
        }
    }

    var xCount = 0;
    xCount += $("#hidPatternDetailListCnt").val() - 0;
    xCount += $("#hidAddCount").val() - 0;
    xCount -= $("#hidRemoveCount").val() - 0;

    //0件チェック
    if (xCount === 0) {
        alert("１つ以上選択してください。");
        return false;
    }

    //最大件数オーバーチェック
    if (xCount > PATTERN_ITEM_MAX_COUNT) {
        alert("項目は最大" + PATTERN_ITEM_MAX_COUNT + "件まで選択できます。");
        return false;
    }

    //チェックOK
    return true;
}

/**
 * ステップ２：全て追加ボタン押下時処理。
 *
 */
function asOnClickAddItemAll() {
    $(".addItem").each(function () {
        asOnClickAddItem(this.id);
    });
}

/**
 * ステップ２：全て解除ボタン押下時処理。
 *
 */
function asOnClickCancelItemAll() {
    if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_CONFIGULATION))) {
        return false;
    }
    $("#detailTable_loadSelectingItem_selected").find(".cancelItem").each(function () {
        asOnClickCancelItem(this);
    });
}

/**
 * ステップ２：並び替えボタン押下時処理。
 *
 */
function asOnClickSort() {
    //入力内容を検証する
    if (!afValidateItemSelectForm()) {
        return;
    }
    as_loadSelectingItem(aspit.getFormData(patternSelectForm, null, null));
}

//endregion

//region loadDetailSetting用の関数

/**
 * ステップ３：詳細設定画面表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadDetailSetting(vData) {
    //一番上にスクロールさせる
    aspit.scrollTop();
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer",
        name: "as_loadDetailSetting",
        url: URL_LOAD_DETAIL_SETTING,
        data: vData,
        success: as_loadDetailSetting_success,
        error: as_loadDetailSetting_error,
        complete: as_loadDetailSetting_complete
    });
}

/**
 * as_loadDetailSettingの成功時処理。
 */
function as_loadDetailSetting_success() {
    var $resultCodeLoadDetailSetting = $("#resultCode_loadDetailSetting");
    switch ($resultCodeLoadDetailSetting.val() - 0) {
        case CODE_SUCCESSFUL:
            //ステップの背景色変更
            $(".setting-step").removeClass("setting-step-current");
            $("#step3").addClass("setting-step-current");
            //ステップカウント
            $("#stepCount").removeClass("display-none").text("パターン設定完了まで残り２ステップ");
            $("#commandUseDLUpdate").addClass("display-none");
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
    if ($resultCodeLoadDetailSetting.val() - 0 !== CODE_SUCCESSFUL) {
        $("#resultContainer").removeClass("criteria-group-content").empty();
    }
}

/**
 * as_loadDetailSettingのエラー時処理。
 */
function as_loadDetailSetting_error() {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    $("#resultContainer").removeClass("criteria-group-content").empty();
}

/**
 * as_loadDetailSettingの完了時処理。
 */
function as_loadDetailSetting_complete() {
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 定期出力設定ボタン押下時処理。(ステップ３)
 *
 */
function asOnClickFixedTermOutputConfig() {
    //入力内容を検証する
    if (!afValidateAdvancedSettingForm(true)) {
        return;
    }
    as_loadPeriodicOutputSetting(aspit.getFormData(patternSelectForm, null, null));
}

/**
 * 入力内容を検証する。(ステップ３)
 *
 * @param vMoveFlag ステップ４に進む:true, ステップ２に戻る:false
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateAdvancedSettingForm(vMoveFlag) {
    var xIdx;
    var $downloadPatternName = $("#downloadPatternName");
    var $downloadFileName = $("#downloadFileName");
    var $hidPatternDetailListCnt = $("#hidPatternDetailListCnt");
    //ダウンロードパターン名：最大長チェック
    if (!aspit.validateMaxLength($downloadPatternName, "ダウンロードパターン名", 50)) {
        return false;
    }
    //ダウンロードパターン名：必須チェック
    if (!aspit.validateNotEmpty($downloadPatternName, "ダウンロードパターン名")) {
        return false;
    }
    //ダウンロードファイル名：最大長チェック
    if (!aspit.validateFileName($downloadFileName, "ダウンロードファイル名", 50)) {
        return false;
    }
    //ダウンロードファイル名：必須チェック
    if (!aspit.validateNotEmpty($downloadFileName, "ダウンロードファイル名")) {
        return false;
    }
    var $description = $("#description");
    //説明：最大長チェック
    if (!aspit.validateMaxLength($description, "説明", 100)) {
        return false;
    }
    for (xIdx = 0; xIdx < $hidPatternDetailListCnt.val(); xIdx++) {
        if ($("#hidMeisaiDeletedFlg_" + xIdx).val() === "1") {
            continue;
        }

        var $headerItemName = $("#headerItemName_" + xIdx);
        //ヘッダ項目名：最大長チェック
        if (!aspit.validateMaxLength($headerItemName, "ヘッダ項目名", 50, {"removeComma": true})) {
            return false;
        }

        //変換区分設定時のチェック（集計不可）
        var $convertKubun = $("#convertKubun_" + xIdx);
        var $summaryKubun = $("#summaryKubun_" + xIdx);
        if ($convertKubun.length) {
            if ($convertKubun.val() !== "") {
                if ($summaryKubun.is(":checked")) {
                    alert("変換区分設定時は、集計できません。");
                    $convertKubun.focus();
                    return false;
                }
            }
        }

        //文字型の場合のチェック（集計不可・小数桁無効）
        var $dataType = $("#dataType_" + xIdx);
        var $outputDecimalDigit = $("#outputDecimalDigit_" + xIdx);
        if ($dataType.val() === "1") {
            if ($outputDecimalDigit.val() !== "") {
                alert("文字型の場合、小数桁数は入力できません。");
                $dataType.focus();
                return false;
            }
        }

        //桁数の必須チェック（固定長時のみ）
        var $outputDigit = $("#outputDigit_" + xIdx);
        if ($("input[name=outputType]:checked").val() - 1 > 0) {
            if (!aspit.validateNotEmpty($outputDigit, "桁数")) {
                return false;
            }
        }

        //桁数の数値チェック・負数チェック（空白は許可）
        if ($outputDigit.val() !== "") {
            if (!aspit.validateNumeric($outputDigit, "桁数", 3, 0, 0)) {
                return false;
            }
        }

        //小数部桁数の数値チェック・負数チェック（空白は許可）
        if ($outputDecimalDigit.val() !== "") {
            if (!aspit.validateNumeric($outputDecimalDigit, "小数部桁数", 1, 0, 0)) {
                return false;
            }
        }

        if ($("#fixOutputType_" + xIdx).val() === "4") {
            var $fixOutputValue = $("#fixOutputValue_" + xIdx);
            //固定値：最大長チェック
            if (!aspit.validateMaxLength($fixOutputValue, "固定値", 30, {"removeComma": true})) {
                return false;
            }
        }

        //小数点以下端数処理桁数・処理区分の相互必須チェック
        if ($("#hidFractionDisplayKubun_" + xIdx).val() === "1") {
            var $fractionDigit = $("#fractionDigit_" + xIdx);
            var $fractionKubun = $("#fractionKubun_" + xIdx);
            if ($fractionDigit.val() !== "0") {
                if ($fractionKubun.val() === "0") {
                    alert("小数点以下端数処理区分を選択してください。");
                    $fractionKubun.focus();
                    return false;
                }
            }
            if ($fractionKubun.val() !== "0") {
                if ($fractionDigit.val() === "0") {
                    alert("小数点以下端数処理桁数を選択してください。");
                    $fractionDigit.focus();
                    return false;
                }
            }
        }
    }

    if (vMoveFlag) {
        //ステップ４に進む場合
        var xCount = 0;
        xCount += $hidPatternDetailListCnt.val() - 0;
        xCount += $("#hidAddCount").val() - 0;
        xCount -= $("#hidRemoveCount").val() - 0;
        if (xCount === 0) {
            alert("1つ以上選択してください。");
            return false;
        }
    }

    //チェックOK
    return true;
}

/**
 * 計算式設定ボタン押下時処理。(ステップ３)
 *
 * @param vIdx
 */
function asOnClickCalculationConfig(vIdx) {
    asHideMainMessage();
    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);

    var xMergeData = [{"name": "hidItemCode", "value": $("#hidItemCode_" + vIdx).val()}, {
        "name": "headerItemName",
        "value": $("#headerItemName_" + vIdx).val()
    }];
    //計算式設定レイヤ表示
    as_openAddCalculationItemLayer(aspit.getFormData(patternSelectForm, xMergeData, null), vIdx);
}

/**
 * ステップ３：戻るボタン押下時処理。
 *
 */
function asOnClickBackToStep2() {
    //入力内容を検証する
    if (!afValidateAdvancedSettingForm(false)) {
        return;
    }
    as_loadSelectingItem(aspit.getFormData(patternSelectForm, null, null));
}

//endregion

//region loadPeriodicOutputSetting用の関数

/**
 * ステップ４：定期出力設定画面表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadPeriodicOutputSetting(vData) {
    //一番上にスクロールさせる
    aspit.scrollTop();
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();
    $("#commandUpdate").addClass("display-none");
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer",
        name: "as_loadPeriodicOutputSetting",
        url: URL_LOAD_PERIODIC_OUTPUT_SETTING,
        data: vData,
        success: as_loadPeriodicOutputSetting_success,
        error: as_loadPeriodicOutputSetting_error,
        complete: as_loadPeriodicOutputSetting_complete
    });
}

/**
 * as_loadPeriodicOutputSettingの成功時処理。
 */
function as_loadPeriodicOutputSetting_success() {
    var $resultCodeLoadPeriodicOutputSetting = $("#resultCode_loadPeriodicOutputSetting");
    switch ($resultCodeLoadPeriodicOutputSetting.val() - 0) {
        case CODE_SUCCESSFUL:
            //ステップの背景色変更
            $(".setting-step").removeClass("setting-step-current");
            $("#step4").addClass("setting-step-current");
            //ステップカウント
            $("#stepCount").removeClass("display-none").text("パターン設定完了まで残り１ステップ");
            $("#commandUseDLUpdate").addClass("display-none");
            asChangeOutputSpan();
            asChangeEmployeeDataKubun();
            asChangeFixedTermOutput();
            asChangeTargetDateRange();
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
    if ($resultCodeLoadPeriodicOutputSetting.val() - 0 !== CODE_SUCCESSFUL) {
        $("#resultContainer").removeClass("criteria-group-content").empty();
    }
}

/**
 * as_loadPeriodicOutputSettingのエラー時処理。
 */
function as_loadPeriodicOutputSetting_error() {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadPeriodicOutputSettingの完了時処理。
 */
function as_loadPeriodicOutputSetting_complete() {
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 抽出条件設定ボタン押下時処理。(ステップ４)
 *
 */
function asOnClickCriteriaSetting() {
    //入力内容を検証する
    if (!afValidateFixedTermOutputSettingForm()) {
        return;
    }
    as_loadCriteriaSetting(aspit.getFormData(patternSelectForm, null, null));
}

/**
 * 入力内容を検証する。(ステップ４)
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateFixedTermOutputSettingForm() {
    if ($("input[name=fixedTermOutput]:checked").val() === "1") {
        //定期出力を実施する場合
        //出力間隔の必須チェック（日指定）
        var $outputSpan = $("input[name=outputSpan]:checked");
        if ($outputSpan.val() === "1") {
            var $outputSpanDateList = $("#outputSpanDateList");
            if ($outputSpanDateList.val() === "0") {
                alert("日付を指定してください。");
                aspit.setFocus($outputSpanDateList);
                return false;
            }
        }
        //出力間隔の必須チェック（曜日指定）
        if ($outputSpan.val() === "2") {
            var $outputSpanWeekDateList = $("#outputSpanWeekDateList");
            if ($outputSpanWeekDateList.val() === "0") {
                alert("曜日を指定してください。");
                aspit.setFocus($outputSpanWeekDateList);
                return false;
            }
        }
        if ($outputSpan.val() !== "4") {
            //出力時間の必須チェック（時間）
            var $outputTimeList_H = $("#outputTimeList_H");
            var $outputTimeList_M = $("#outputTimeList_M");
            if ($outputTimeList_H.val() === "-1" || $outputTimeList_M.val() === "-1") {
                alert("出力時間を指定してください。");
                aspit.setFocus($outputTimeList_H);
                return false;
            }
            //出力時間の必須チェック（メンテ時間チェック）
            var xTimeValue;
            xTimeValue = $outputTimeList_H.val() + $outputTimeList_M.val();
            if (xTimeValue === "0530" || xTimeValue === "0600" || xTimeValue === "0630") {
                alert("メンテナンス時間に出力することはできません。\n（５：３０、６：００、６：３０）");
                aspit.setFocus($outputTimeList_H);
                return false;
            }
        }
    }
    //チェックOK
    return true;
}

/**
 * ステップ４：戻るボタン押下時処理。
 *
 */
function asOnClickBackToStep3() {
    //入力内容を検証する
    if (!afValidateFixedTermOutputSettingForm()) {
        return;
    }
    as_loadDetailSetting(aspit.getFormData(patternSelectForm, null, null));
}

//endregion

//region loadCriteriaSetting用の関数

/**
 * ステップ５：抽出条件設定画面表示処理。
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
        selector: "#resultContainer",
        name: "as_loadCriteriaSetting",
        url: URL_LOAD_CRITERIA_SETTING,
        data: vData,
        success: as_loadCriteriaSetting_success,
        error: as_loadCriteriaSetting_error
    });
}

/**
 * as_loadCriteriaSettingの成功時処理。
 */
function as_loadCriteriaSetting_success() {
    var $resultCodeLoadCriteriaSetting = $("#resultCode_loadCriteriaSetting");
    switch ($resultCodeLoadCriteriaSetting.val() - 0) {
        case CODE_SUCCESSFUL:
            //表示制御
            asChangeTargetDateRange();
            asChangeEmployeeCodeMethod();
            asChangeDownloadTarget();
            //有休履歴一覧情報の固有表示制御
            asToggleForKubun4();
            //ステップの背景色変更
            $(".setting-step").removeClass("setting-step-current");
            $("#step5").addClass("setting-step-current");
            //ステップカウント
            $("#stepCount").removeClass("display-none").text("更新を押してパターン設定完了です");
            $("#commandUseDLUpdate").addClass("display-none");
            //更新ボタンを表示
            $("#commandUpdate").removeClass("display-none");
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
    if ($resultCodeLoadCriteriaSetting.val() - 0 !== CODE_SUCCESSFUL) {
        $("#resultContainer").removeClass("criteria-group-content").empty();
        aspit.closeLoadingWait();
    }
}

/**
 * as_loadCriteriaSettingのエラー時処理。
 */
function as_loadCriteriaSetting_error() {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    aspit.closeLoadingWait();
}

/**
 * ステップ５：戻るボタン押下時処理。
 *
 */
function asOnClickBackToStep4() {
    //入力内容を検証する
    if (!afValidateCriteriaSettingForm()) {
        return;
    }
    as_loadPeriodicOutputSetting(aspit.getFormData(patternSelectForm, null, null));
}

//endregion

/**
 * 更新ボタン押下時処理。
 *
 */
function asOnClickUpdatePatternSetting() {
    var $commandUpdate = $("#commandUpdate");
    //コマンドボタン・メッセージを非表示
    $commandUpdate.addClass("display-none");
    asHideMainMessage();
    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);

    //入力内容を検証する
    if (!afValidateCriteriaSettingForm()) {
        //コマンドボタンを表示
        $commandUpdate.removeClass("display-none");
        return;
    }
    var xMessage;
    if ($("#shoriMode").val() === SHORI_MODE_EDIT) {
        xMessage = getAspitMessage(CODE_CONFIRM_UPDATE);
    } else {
        xMessage = getAspitMessage(CODE_CONFIRM_INSERT);
    }
    if (!confirm(xMessage)) {
        //コマンドボタンを表示
        $commandUpdate.removeClass("display-none");
        return;
    }

    isModified_patternSelectForm = false;

    //更新実行
    asUpdatePatternSetting(aspit.getFormData(patternSelectForm, null, null));
}

/**
 * 入力内容を検証する。(ステップ５)
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateCriteriaSettingForm() {
    const dlPatternKubun = $("#hidKubun").val();
    //店舗セレクトチェック
    var $tenpo = $("#tenpo");
    if ($tenpo.length && !$tenpo.val()) {
        alert("店舗を選択してください。");
        $tenpo.focus();
        return false;
    }
    //部署セレクトチェック
    var $busho = $("#busho");
    if ($busho.length && !$busho.val()) {
        alert("部署を選択してください。");
        $busho.focus();
        return false;
    }
    if (dlPatternKubun !== DL_PATTERN_PAID_HOLIDAY_HST) {
        // 有休履歴一覧情報以外の場合
        //従業員区分チェック
        const $employeeKubunShain = $("#employeeKubun_Shain");
        if (!$employeeKubunShain.filter(":checked").val() && !$("#employeeKubun_Part").filter(":checked").val() && !$("#employeeKubun_Arbeit").filter(":checked").val()) {
            alert("従業員区分が未選択です");
            $employeeKubunShain.focus();
            return false;
        }
    }
    //従業員コード：数値チェック(8,0)
    var $employeeCodeFrom = $("#employeeCode_From");
    var $employeeCodeTo = $("#employeeCode_To");
    if (!aspit.validateNumericCode1($employeeCodeFrom, "従業員コード(From)", 8)) {
        return false;
    }
    if (!aspit.validateNumericCode1($employeeCodeTo, "従業員コード(To)", 8)) {
        return false;
    }
    if (dlPatternKubun === DL_PATTERN_PAID_HOLIDAY_HST) {
        // 有休履歴一覧情報の場合
        if (!aspit.validateNumericCode1($("#employeeCode"), "従業員コード", 8)) {
            return false;
        }
    }
    //従業員コード：大小比較チェック
    if (!aspit.validateCompareNumeric($employeeCodeFrom, $employeeCodeTo, "従業員コード")) {
        return false;
    }
    var $employeeName = $("#employeeName");
    //氏名：最大長チェック
    if (!aspit.validateMaxLength($employeeName, "氏名", 20)) {
        return false;
    }
    //ダウンロード対象チェック
    var $hidKintaiPattern = $("#hidKintaiPattern");
    if (($hidKintaiPattern.val() === "1" || $hidKintaiPattern.val() === "6") && $("input[name=dlTarget]:checked").val() === "1") {
        var $dlTargetError = $("#dlTarget_Error");
        if (!$dlTargetError.filter(":checked").val() && !$("#dlTarget_Modify").filter(":checked").val() && !$("#dlTarget_NotExistDakoku").filter(":checked").val()) {
            alert("ダウンロード対象の絞り込み項目が未選択です");
            $dlTargetError.focus();
            return false;
        }
    }
    //チェックOK
    return true;
}

/**
 * 勤怠パターン更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asUpdatePatternSetting(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdatePatternSetting", url: URL_UPDATE_PATTERN, data: vData, success: function (json) { // 正常系処理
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
                asOpenTBF201();
            }
        }, error: function () { // Ajaxエラー時処理
            //メッセージ表示
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            aspit.closeLoadingWait();
        }
    });
}

/**
 * DL使用一括更新ボタン押下時処理。
 *
 */
function asOnClickUpdateUseDL() {
    asHideMainMessage();
    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);

    if ($("#criteriaTable").find(".use-download:checked").size() === 0) {
        alert("DL使用パターンは一つ以上必要です。");
        return false;
    }

    $("#shoriMode").val(SHORI_MODE_UPDATE_USE_DL);
    isModified_patternSelectForm = false;

    //DL使用一括更新実行
    asUpdateUpdateUseDL(aspit.getFormData(patternSelectForm, null, null));
}

/**
 * DL使用一括更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asUpdateUpdateUseDL(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateUpdateUseDL", url: URL_UPDATE_DOWNLOADABLE_FLAG_ALL, data: vData, success: function (json) { // 正常系処理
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
                asOpenTBF201();
            }
        }, error: function () { // Ajaxエラー時処理
            //メッセージ表示
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            aspit.closeLoadingWait();
        }
    });
}

//region openAddCalculationItemLayer用の関数

/**
 * 計算式設定レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_openAddCalculationItemLayer(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container",
        name: "as_openAddCalculationItemLayer",
        url: URL_LOAD_LAYER_FORMULA_SETTING,
        data: vData,
        success: function () {
            var $resultCodeLoadFormulaSetting = $("#resultCode_loadFormulaSetting");
            switch ($resultCodeLoadFormulaSetting.val() - 0) {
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
            if ($resultCodeLoadFormulaSetting.val() - 0 !== CODE_SUCCESSFUL) {
                $("#resultContainer").removeClass("criteria-group-content").empty();
            }
            if ($("#calcOptionIfMinus").prop("checked")) {
                $("#addCalculationOptionContents").text("※計算結果＜0ならば、計算結果を0に置き換える");
            } else {
                $("#addCalculationOptionContents").text("");
            }
        },
        error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        },
        complete: function () {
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
    var $headerItemName = $("#addCalculationItem_headerItemName");
    var $calculationContents = $("#addCalculationItem_calculationContents");
    var xHeaderItemName = "";
    var xFormula = "";//表示用計算式の格納変数
    if ($headerItemName.text() !== "") {
        xHeaderItemName = $headerItemName.text();
    }
    for (var i = 1; i <= MAX_COL_INDEX; i++) {
        var $calculationItemName = $("#calculationItemName_" + i);
        var $calculationInput = $("#calculationInput_" + i);
        if (asCheckSelectInput($calculationItemName, $calculationInput)) {
            if (i === 1) {
                xHeaderItemName = xHeaderItemName + " = ";
            } else {
                xFormula = xFormula + asGetOperator("operator_" + (i - 1));
            }
            if (i !== MAX_COL_INDEX) {
                xFormula = xFormula + jQuery("#leftBracket_" + i).children(":selected").text();
            }
            xFormula = xFormula + asGetInput($calculationItemName, $calculationInput);
            if (i !== 1) {
                xFormula = xFormula + jQuery("#rightBracket_" + i).children(":selected").text();
            }
        } else {
            break;
        }
    }
    //表示用
    $calculationContents.text(xHeaderItemName + xFormula);
}

/**
 * 入力値の必須チェック。
 *
 * @param vCalculationItemName
 * @param vCalculationInput
 */
function asCheckSelectInput(vCalculationItemName, vCalculationInput) {
    if (vCalculationItemName.val() !== "") {
        if (vCalculationItemName.val() !== CALCULATION_ITEM_INPUT) {
            //計算項目が「(入力値)」以外で選択されている
            return true;
        } else {
            if ($.trim(vCalculationInput.val()) !== "") {
                //計算項目が「(入力値)」で選択されており、入力値が入力されている
                return true;
            }
        }
    }
    return false;
}

/**
 * 計算項目取得処理。
 *
 * @param vCalculationItemName
 * @param vCalculationInput
 */
function asGetInput(vCalculationItemName, vCalculationInput) {
    //計算項目で"(入力値)"が選択されている場合は入力値を取得
    if (vCalculationItemName.val() === CALCULATION_ITEM_INPUT) {
        return vCalculationInput.val();
    } else {
        return vCalculationItemName.val();
    }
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
 * 入力値項目の活性・非活性処理。
 *
 * @param vObj
 */
function asTxtDisabled(vObj) {
    var xIdx = vObj.id.split("_")[1];

    if ($("#calculationItemName_" + xIdx).val() === CALCULATION_ITEM_INPUT) {
        //「(入力値)」が選択された場合、入力項目を活性化
        $("#calculationInput_" + xIdx).prop("disabled", false);
    } else {
        //「(入力値)」以外が選択された場合、入力項目を非活性化
        $("#calculationInput_" + xIdx).prop("disabled", true);
    }
}

/**
 * 計算項目追加の入力チェックを行う。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateConfigFormula() {
    var xLeftCnt = 0;
    var xRightCnt = 0;
    for (var xIdx = 1; xIdx <= MAX_COL_INDEX; xIdx++) {
        var $calculationItemName = $("#calculationItemName_" + xIdx);
        var $calculationInput = $("#calculationInput_" + xIdx);
        //計算項目設定不正チェック
        if ($calculationItemName.val() === "") {
            if (asCheckSelectCalculationItemName(xIdx + 1)) {
                alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "計算項目" + xIdx));
                aspit.setFocus($calculationItemName);
                return false;
            } else {
                //これ以降の計算項目は選択なしのため、処理を抜ける
                break;
            }
        }
        //計算入力値の未入力チェック
        if ($calculationItemName.val() === CALCULATION_ITEM_INPUT && $.trim($calculationInput.val()) === "") {
            alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "値"));
            aspit.setFocus($calculationInput);
            return false;
        }
        //入力値のチェック
        if ($calculationItemName.val() === CALCULATION_ITEM_INPUT) {
            if (!aspit.validateNumeric($calculationInput, "入力値", 7, 2)) {
                return false;
            }
            if ($calculationInput.val() - 0 < 0.01) {
                alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "0より大きい数値"));
                aspit.setFocus($calculationInput);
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
        var calculationItemName = $(this).parent().find(".calculationItemName").val();
        if (calculationItemName !== "") {
            xLeftCnt += $(this).val() - 0;
        }
    });
    $(".rightBracket").each(function () {
        var calculationItemName = $(this).parent().find(".calculationItemName").val();
        if (calculationItemName !== "") {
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
    for (var xIdx = vIdx; xIdx <= MAX_COL_INDEX; xIdx++) {
        if ($("#calculationItemName_" + xIdx).val() !== "") {
            //選択あり
            return true;
        }
    }
    //選択なし
    return false;
}

/**
 * 計算式設定ボタン押下時処理。
 *
 */
function asOnClickUpdateWorkFormula() {
    asHideMainMessage();
    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);
    //入力チェック
    if (!afValidateConfigFormula()) {
        return;
    }
    isModified_formulaSettingForm = false;

    //計算式設定情報更新実行
    asUpdateUpdateWorkFormula(aspit.getFormData(addCalculationItemForm, null, null));
}

/**
 * 計算式設定情報更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asUpdateUpdateWorkFormula(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateUpdateWorkFormula", url: URL_UPDATE_WORK_FORMULA, data: vData, success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            aspit.closeLayer(1);
            asShowMainMessage(json.resultMessage);
        }, error: function () { // Ajaxエラー時処理
            //メッセージ表示
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: function () {
            aspit.closeLoadingWait();
        }
    });
}

//endregion

/**
 * 定期出力の変更時処理。
 *
 */
function asChangeFixedTermOutput() {
    var $fixedTermOutput = $(".fixed-term-output");
    switch ($("input[name=fixedTermOutput]:checked").val()) {
        case "0":
            //実施しない
            $fixedTermOutput.find("select").prop("disabled", true);
            $fixedTermOutput.find("input[type='radio']").prop("disabled", true);
            break;
        case "1":
            //実施する
            $fixedTermOutput.find("select").prop("disabled", false);
            $fixedTermOutput.find("input[type='radio']").prop("disabled", false);
            asChangeOutputSpan();
            asChangeEmployeeDataKubun();
            break;
    }
}

/**
 * 出力間隔の変更時処理。
 *
 */
function asChangeOutputSpan() {
    var $outputSpanDateList = $("#outputSpanDateList");
    var $outputSpanWeekDateList = $("#outputSpanWeekDateList");
    switch ($("input[name=outputSpan]:checked").val()) {
        case "1":
            //毎月
            $outputSpanDateList.prop("disabled", false);
            $outputSpanWeekDateList.prop("disabled", true);
            break;
        case "2":
            //毎週
            $outputSpanDateList.prop("disabled", true);
            $outputSpanWeekDateList.prop("disabled", false);
            break;
        case "3":
            //毎日
            $outputSpanDateList.prop("disabled", true);
            $outputSpanWeekDateList.prop("disabled", true);
            break;
    }
}

/**
 * ファイル作成区分の変更時処理。
 *
 */
function asChangeFileKubun() {
    if ($("input[name=fileKubun]:checked").val() === "3") {
        //別ファイル
        if ($("input[name=tenpoKubun]:checked").val() === "1") {
            //店舗別にファイル作成
            $("#lblFileName").text($("#txtDLFileName").val() + "_9999_YYYY" + "MM" + "DD" + "hh" + "mm" + "ss");
        } else {
            //全店単一ファイル
            $("#lblFileName").text($("#txtDLFileName").val() + "_YYYY" + "MM" + "DD" + "hh" + "mm" + "ss");
        }
    } else {
        //追記、上書き
        if ($("input[name=tenpoKubun]:checked").val() === "1") {
            //店舗別にファイル作成
            $("#lblFileName").text($("#txtDLFileName").val() + "_9999");
        } else {
            //全店単一ファイル
            $("#lblFileName").text($("#txtDLFileName").val());
        }
    }
}

/**
 * 対象データの変更時処理。
 *
 */
function asChangeEmployeeDataKubun() {
    var $targetDateRange = $("input[name=targetDateRange]");
    var $targetDateRangeList = $("#targetDateRangeList");
    switch ($("input[name=employeeDataKubun]:checked").val()) {
        case "2":
            //従業員情報
            $targetDateRange.prop("disabled", true);
            $targetDateRangeList.prop("disabled", true);
            break;
        case "3":
            //従業員履歴
            $targetDateRange.prop("disabled", false);
            asChangeTargetDateRange();
            break;
    }
}

/**
 * 企業セレクト変更時処理
 */
function asOnChangeKigyo() {
    $("#employeeCode").val("");
    $("#displayEmployeeName").text("");
}

/**
 * 抽出期間の変更時処理。
 *
 */
function asChangeTargetDateRange() {
    var $targetDateRangeList = $("#targetDateRangeList");
    switch ($("input[name=targetDateRange]:checked").val()) {
        case "1":
        case "2":
            //当月度分
            //前月度分
            $targetDateRangeList.prop("disabled", true);
            break;
        case "3":
            //直近N日分
            $targetDateRangeList.prop("disabled", false);
            break;
    }
}

/**
 * 従業員コード(指定方法)の変更時処理。
 *
 */
function asChangeEmployeeCodeMethod() {
    var $employeeCodeTo = $("#employeeCode_To");
    switch ($("input[name=employeeCode_Method]:checked").val()) {
        case "1":
            //値指定
            $employeeCodeTo.val("");
            $employeeCodeTo.prop("disabled", true);
            break;
        case "4":
            //範囲指定
            $employeeCodeTo.prop("disabled", false);
            break;
    }
}

/**
 * DL対象の変更時処理。
 *
 */
function asChangeDownloadTarget() {
    var $downloadTarget = $("#dlTarget_Error, #dlTarget_Modify, #dlTarget_NotExistDakoku");
    switch ($("input[name=dlTarget]:checked").val()) {
        case "0":
            //全て
            $downloadTarget.prop("disabled", true);
            break;
        case "1":
            //絞り込む
            $downloadTarget.prop("disabled", false);
            break;
    }
}
/**
 * 有休履歴一覧情報の固有表示制御処理。
 *
 */
function asToggleForKubun4() {
    // 店舗名
    const $tenpoSearchIcon = $("idTenpoSearch");
    const $tenpoName = $("#tenpo");
    // 従業員区分
    const $employeeKubun_Shain = $("#employeeKubun_Shain");
    const $employeeKubun_Part = $("#employeeKubun_Part");
    const $employeeKubun_Arbeit = $("#employeeKubun_Arbeit");
    // 従業員CD
    const $employeeCodeTo = $("#employeeCode_To");
    // 氏名
    const $empName = $("#employeeName");

    // [M_勤怠データ_DLパターン].[区分]
    const $dlPatternKubun = $("#hidKubun");

    // 非活性処理
    switch ($dlPatternKubun.val()) {
        case "4": //有休履歴一覧情報
            // 店舗名
            $tenpoSearchIcon.prop("disabled", true);
            $tenpoName.prop("disabled", true);
            // 従業員区分
            $employeeKubun_Shain.prop("disabled", true);
            $employeeKubun_Part.prop("disabled", true);
            $employeeKubun_Arbeit.prop("disabled", true);
            // 退職者
            $("#retireeDisplay").prop("disabled", true);
            // 管理区分
            $("#kanriKubun1").prop("disabled", true);
            $("#kanriKubun2").prop("disabled", true);
            $("#kanriKubun3").prop("disabled", true);
            // 従業員コード
            $employeeCodeTo.prop("disabled", true);
            // 氏名
            $empName.prop("disabled", true);
            $("#employeeName_Method").prop("disabled", true);
            break;
        default:
            break;
    }
    // 非表示処理
    if ($dlPatternKubun.val() === "4") {
        $("#criteriaTable tr.hide-for-kubun-4").addClass("display-none");
        $("#criteriaTable tr.show-for-kubun-4").removeClass("display-none");
    } else {
        $("#criteriaTable tr.hide-for-kubun-4").removeClass("display-none");
        $("#criteriaTable tr.show-for-kubun-4").addClass("display-none");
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
    var $kigyo = $("#kigyo");
    var $tenpo = $("#tenpo");
    //企業セレクト用
    if ($kigyo.length) {
        var kigyoCriteriaFactory = function () {
            return {};
        };
        dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, $("#hidKigyo").val(), false, [{
            value: "0", text: "全ての企業"
        }]);
    } else {
        dfd_kigyo = aspit.createDummyDeferred();
    }
    //店舗セレクト用
    var tenpoCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        return {
            "kigyoCode": kigyoCode
        };
    };
    var hidTenpo = [];
    var $hidTenpo = $("#hidTenpo");
    if ($hidTenpo.length) {
        hidTenpo = $hidTenpo.val().split(",");
    }
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, hidTenpo, false, [{
        value: "0", text: "全ての店舗"
    }]);
    //部署セレクト用
    var bushoCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        var tenpoPKey = $tenpo.val();
        if (tenpoPKey) {
            tenpoPKey = tenpoPKey.join(",");
        } else {
            tenpoPKey = "";
        }
        return {
            "kigyoCode": kigyoCode, "tenpoPKey": tenpoPKey
        };
    };
    dfd_busho = aspit.createSelectboxDeferred("busho", "#busho", "pkey", "name", bushoCriteriaFactory, $("#hidBusho").val().split(","), false, [{
        value: "0", text: "全ての部署"
    }]);
    //管理区分セレクト用
    var kanriKubunCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        return {
            "kigyoCode": kigyoCode, "pkey": 1
        };
    };
    var xKanriKubunPreData = [{
        value: "0", text: "全ての管理区分"
    }];
    dfd_kanriKubun1 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun1", "pkey", "name", kanriKubunCriteriaFactory, $("#hidKanriKubun1").val(), false, xKanriKubunPreData);
    dfd_kanriKubun2 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun2", "pkey", "name", kanriKubunCriteriaFactory, $("#hidKanriKubun2").val(), false, xKanriKubunPreData);
    dfd_kanriKubun3 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun3", "pkey", "name", kanriKubunCriteriaFactory, $("#hidKanriKubun3").val(), false, xKanriKubunPreData);

    /*--------------------
     * セレクトボックス連動設定
     */
    if ($kigyo.length) {
        //企業セレクトの変更イベント
        $(document).on("change", "#kigyo", function () {
            return jQuery.when(dfd_tenpo().then(function () {
                $tenpo.change();
            }), dfd_kanriKubun1(), dfd_kanriKubun2(), dfd_kanriKubun3());
        });
    }
    //店舗セレクトの変更イベント
    $(document).on("change", "#tenpo", function () {
        dfd_busho();
    });

    /*--------------------
     * 検索レイヤ表示用
     */
    // 店舗検索レイヤ表示
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "pkey", "name", tenpoCriteriaFactory);    //従業員検索レイヤ表示
    //　従業員検索レイヤ表示
    const employeeCriteriaFactory = () => {
        if ($kigyo.length) {
            if (!aspit.validateSelected($kigyo, "企業")) {
                return false;
            }
        }
        const kigyoCode = ($kigyo.length) ? +$kigyo.val() : 0;
        return {"kigyoCode": kigyoCode};
    };
    aspit.addTextSearchLayer("employee", "#employeeSearchContainer", 1, "#employeeCode", "#displayEmployeeName", employeeCriteriaFactory);


    //セレクトボックスクリア
    $("#kigyo, #tenpo, #busho, #kanriKubun1, #kanriKubun2, #kanriKubun3").empty();
    //セレクトボックス初期化処理
    var $fcmode = $("#fcmode");
    if ($fcmode.val() === "1" || $fcmode.val() === "2") {
        //企業初期化
        //->店舗＆管理区分初期化
        //->部署初期化
        //->処理待ち画像非表示化
        dfd_kigyo()
            .then(function () {
                return jQuery.when(dfd_tenpo().then(function () {
                    return jQuery.when(dfd_busho());
                }), dfd_kanriKubun1(), dfd_kanriKubun2(), dfd_kanriKubun3());
            })
            .fail(function () {
                asShowCriticalErrorMessage(CODE_DB_ERROR);
            })
            .always(function () {
                aspit.closeLoadingWait();
            });
    } else {
        if (WORK_USER_TYPE !== "4") {
            //店舗初期化
            //->管理区分初期化
            //->部署初期化
            //->処理待ち画像非表示化
            dfd_tenpo()
                .then(function () {
                    return jQuery.when(dfd_busho().then(function () {
                    }), dfd_kanriKubun1(), dfd_kanriKubun2(), dfd_kanriKubun3());
                })
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                })
                .always(function () {
                    aspit.closeLoadingWait();
                });
        } else {
            //管理区分初期化
            //->部署初期化
            //->処理待ち画像非表示化
            dfd_busho()
                .then(function () {
                    return jQuery.when(dfd_kanriKubun1(), dfd_kanriKubun2(), dfd_kanriKubun3());
                })
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                })
                .always(function () {
                    aspit.closeLoadingWait();
                });
        }
    }
}

//region loadLayerPeriodicOutputHistory用の関数

//▼▼▼ Tbf200, Tbf201, Tbf202で全て同じ ▼▼▼

/**
 * 定期出力実行履歴ボタン押下時処理。
 *
 */
function asOnClickPeriodicOutputHistory() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示処理
    as_openPeriodicOutputHistoryLayer(aspit.getFormData(null, null, null));
}

/**
 * 定期出力実行履歴レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_openPeriodicOutputHistoryLayer(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    $("#layerLevel1Container").empty();
    //メッセージをクリア
    asHidePeriodicOutputHistoryMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container",
        name: "as_openPeriodicOutputHistoryLayer",
        url: URL_LOAD_LAYER_PERIODIC_OUTPUT_HISTORY,
        data: vData,
        success: function () {
            aspit.openLayer(xLayerLevel);
            switch ($("#resultCode_loadLayerPeriodicOutputHistory").val() - 0) {
                case CODE_SUCCESSFUL:
                    break;
                case CODE_NO_RECORD:
                    asShowPeriodicOutputHistoryMessage("定期出力実行履歴はありません。");
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowPeriodicOutputHistoryMessage(getAspitMessage(CODE_SQL_TIMEOUT));
                    break;
                default: //CODE_DB_ERROR
                    asShowPeriodicOutputHistoryMessage(getAspitMessage(CODE_DB_ERROR));
                    break;
            }
        },
        error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        },
        complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 定期出力実行履歴レイヤのメッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.2.5   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 吉村み
 */
function asShowPeriodicOutputHistoryMessage(vMessage) {
    $("#messageText_loadLayerPeriodicOutputHistory").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerPeriodicOutputHistory").removeClass("display-none");
}

/**
 * 定期出力実行履歴レイヤのメッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.2.5   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 吉村み
 */
function asHidePeriodicOutputHistoryMessage() {
    $("#messageText_loadLayerPeriodicOutputHistory").empty();
    $("#messageContainer_loadLayerPeriodicOutputHistory").addClass("display-none");
}

//▲▲▲ Tbf200, Tbf201, Tbf202で全て同じ ▲▲▲

//endregion

//region 画面遷移用の関数

/**
 * 条件設定ボタン押下時処理。
 *
 */
function asOpenTBF200() {
    if (!movePageProcessMessage()) {
        return false;
    }
    patternSelectForm.action = "../kintai/tbf200" + urlString;
    patternSelectForm.submit();
}

/**
 * パターン設定ボタン押下時処理。
 *
 */
function asOpenTBF201() {


    if (!movePageProcessMessage()) {
        return false;
    }
    patternSelectForm.action = "../kintai/tbf201" + urlString;
    patternSelectForm.submit();
}

/**
 * 変換表設定ボタン押下時処理。
 *
 */
function asOpenTBF202() {
    if (!movePageProcessMessage()) {
        return false;
    }
    patternSelectForm.action = "../kintai/tbf202" + urlString;
    patternSelectForm.submit();
}

/**
 * 適用区分設定ボタン押下時処理。
 *
 */
function asOpenTBF203() {
    patternSelectForm.action = "../kintai/tbf203" + urlString;
    patternSelectForm.submit();
}

/**
 * 遷移前メッセージ表示処理。
 *
 */
function movePageProcessMessage() {
    if (isModified_patternSelectForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
    }
    return true;
}

//endregion
