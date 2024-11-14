/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global layerForm_loadLayer: false */
/*global gotoTmrc00Form: false */
/*global backToPrePageForm: false */

/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_CALENDER: false */
/*global URL_LOAD_SELECTION: false */
/*global URL_GET_VALIDATION_DELETE_MEISAI: false */
/*global URL_GET_VALIDATION_UPDATE_SINGLE: false */
/*global URL_GET_VALIDATION_DELETE_SINGLE: false */
/*global URL_GET_VALIDATION_UPDATE_MULTIPLE: false */
/*global URL_DELETE_MEISAI: false */
/*global URL_UPDATE_SINGLE: false */
/*global URL_DELETE_SINGLE: false */
/*global URL_UPDATE_MULTIPLE: false */
/*global URL_LOAD_LAYER_SINGLE: false */
/*global URL_LOAD_LAYER_MULTIPLE: false */

/*global CALENDER_WEEKS: false */
/*global MEISAI_MAX_COUNT: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */

/*global FixedMidashi: false */


/**
 * 「配送・締時間設定(臨時)」画面用JavaScriptファイル
 *
 * @version  Rev 24.9.9   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */

//定数
//・結果タイプ
const RESULT_TYPE_VALID = "0";
const RESULT_TYPE_CONFIRM = "1";
const RESULT_TYPE_ERROR = "9";
//・読込タイプ
const LOAD_TYPE_MEISAI = "1";
const LOAD_TYPE_LAYER = "2";
//・設定操作
const OPERATION_HOLIDAY = "1";
const OPERATION_HAISOU = "2";
const OPERATION_SHIME_TIME = "3";
//・表示区分
const SELECTION_FILTER_EIGYOSHO = "1";
const SELECTION_FILTER_EIGYOSHO_KIGYO = "2";
const SELECTION_FILTER_ALL = "9";


//DateObj
let targetDateObj;
//編集フラグ
let isModified_meisaiForm;
let isModified_layerForm;
//セレクトボックス用のDeferredインタフェース
let dfd_eigyosho;
let dfd_kigyo;
let dfd_tenpo;
let dfd_haisouPattern;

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
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", (event) => {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (event.currentTarget.id) {
            case "commandGotoTmrc00":
                //画面遷移（コマンドリスト）
                asOnClick_gotoTmrc00();
                break;
            case "commandGotoBackUrl":
                //画面遷移（コマンドリスト）
                asOnClick_gotoBackUrl();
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
                asOnClick_loadMeisai();
                break;
            case "img_targetDate_calender":
                //対象期間（カレンダー）
                targetDateObj.openCalendar();
                break;
            case "actionCheckCalender_loadMeisai":
                //カレンダー：全選択
                asOnClick_allCheckCalender(LOAD_TYPE_MEISAI, true);
                //ボタン活性制御
                asControlEnableFilter_loadMeisai();
                asControlLoadLayer_loadMeisai();
                break;
            case "actionUncheckCalender_loadMeisai":
                //カレンダー：全選択解除
                asOnClick_allCheckCalender(LOAD_TYPE_MEISAI, false);
                //ボタン活性制御
                asControlEnableFilter_loadMeisai();
                asControlLoadLayer_loadMeisai();
                break;
            case "actionPagingPrev6_loadMeisai":
                //カレンダー：6週前へ
                asStartPaginationCalender_loadMeisai(-6);
                break;
            case "actionPagingPrev1_loadMeisai":
                //カレンダー：1週前へ
                asStartPaginationCalender_loadMeisai(-1);
                break;
            case "actionPagingNext1_loadMeisai":
                //カレンダー：1週後へ
                asStartPaginationCalender_loadMeisai(1);
                break;
            case "actionPagingNext6_loadMeisai":
                //カレンダー：6週後へ
                asStartPaginationCalender_loadMeisai(6);
                break;
            case "actionCheckSelection_loadMeisai":
                //設定対象選択：全選択
                asOnClick_allCheckSelection(LOAD_TYPE_MEISAI, true);
                //活性制御
                asControlRowInSelection_loadMeisai();
                asControlLoadLayer_loadMeisai();
                asControlDelete_loadMeisai();
                break;
            case "actionUncheckSelection_loadMeisai":
                //設定対象選択：全選択解除
                asOnClick_allCheckSelection(LOAD_TYPE_MEISAI, false);
                //活性制御
                asControlRowInSelection_loadMeisai();
                asControlLoadLayer_loadMeisai();
                asControlDelete_loadMeisai();
                break;
            case "actionEnableFilter_loadMeisai":
                //明細画面：選択日で設定を絞り込み
                asOnClick_filter_loadMeisai(true);
                asOnClick_allCheckSelection(LOAD_TYPE_MEISAI, false);
                //活性制御
                asControlRowInSelection_loadMeisai();
                asControlLoadLayer_loadMeisai();
                asControlDelete_loadMeisai();
                break;
            case "actionDisableFilter_loadMeisai":
                //明細画面：検索実行直後の明細表示
                asOnClick_filter_loadMeisai(false);
                asOnClick_allCheckSelection(LOAD_TYPE_MEISAI, false);
                //活性制御
                asControlRowInSelection_loadMeisai();
                asControlLoadLayer_loadMeisai();
                asControlDelete_loadMeisai();
                break;
            case "actionLoadLayer_loadMeisai":
                //明細画面：休日・追加配送・締時間設定
                asOnClick_loadLayer();
                break;
            case "actionDelete_loadMeisai":
                //明細画面：設定削除
                asOnClick_delete_loadMeisai();
                break;
            case "actionUpdate_loadLayerSingle":
                //個別設定レイヤ：更新
                asOnClick_update_loadLayerSingle();
                break;
            case "actionDelete_loadLayerSingle":
                //個別設定レイヤ：設定削除
                asOnClick_delete_loadLayerSingle();
                break;
            case "actionCheckSelection_loadLayerMultiple":
                //設定対象選択：全選択
                asOnClick_allCheckSelection(LOAD_TYPE_LAYER, true);
                break;
            case "actionUncheckSelection_loadLayerMultiple":
                //設定対象選択：全選択解除
                asOnClick_allCheckSelection(LOAD_TYPE_LAYER, false);
                break;
            case "actionCheckCalender_loadLayerMultiple":
                //カレンダー：全選択
                asOnClick_allCheckCalender(LOAD_TYPE_LAYER, true);
                break;
            case "actionUncheckCalender_loadLayerMultiple":
                //カレンダー：全選択解除
                asOnClick_allCheckCalender(LOAD_TYPE_LAYER, false);
                break;
            case "actionPagingPrev6_loadLayerMultiple":
                //カレンダー：6週前へ
                asStartPaginationCalender_loadLayerMultiple(-6);
                break;
            case "actionPagingPrev1_loadLayerMultiple":
                //カレンダー：1週前へ
                asStartPaginationCalender_loadLayerMultiple(-1);
                break;
            case "actionPagingNext1_loadLayerMultiple":
                //カレンダー：1週後へ
                asStartPaginationCalender_loadLayerMultiple(1);
                break;
            case "actionPagingNext6_loadLayerMultiple":
                //カレンダー：6週後へ
                asStartPaginationCalender_loadLayerMultiple(6);
                break;
            case "actionConfirm_loadLayerMultiple":
                //一括設定レイヤ：更新確認
                asOnClick_confirm_loadLayerMultiple();
                break;
            case "actionBack_loadLayerMultiple":
                //一括設定レイヤ：戻る
                asOnClick_back_loadLayerMultiple();
                break;
            case "actionUpdate_loadLayerMultiple":
                //一括設定レイヤ：更新
                asOnClick_update_loadLayerMultiple();
                break;
        }
        window.setTimeout(() => {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * DateObj取得
     */
    aspit.setCalenderCallChangeEvent();
    aspit.setStandardMinYear(MIN_YEAR);
    aspit.setStandardMaxYear(MAX_YEAR);
    targetDateObj = aspit.getDateObj("targetDate", "対象期間");

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //営業所セレクト用
    const eigyoshoCriteriaFactory = () => {
        return {};
    };
    dfd_eigyosho = aspit.createSelectboxDeferred("eigyosho", "#eigyosho", "code", "name", eigyoshoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての営業所",
    }]);
    //企業セレクト用
    const kigyoCriteriaFactory = () => {
        return {};
    };
    dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての企業",
    }]);
    //店舗セレクト用
    const tenpoCriteriaFactory = () => {
        return {
            kigyoCode: $("#kigyo").val(),
        };
    };
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての店舗",
    }]);
    //配送パターンセレクト用
    const haisouPatternCriteriaFactory = () => {
        const xKigyoCode = $("#kigyo").val();
        const xFixOnly = (xKigyoCode === "0");
        const xPreDataValue = [{value: "", text: "選択無し"}];
        if (xFixOnly) {
            xPreDataValue.push({value: "0", text: "基本配送"});
        }
        return {
            fixOnly: xFixOnly,
            kigyoCode: xKigyoCode,
            preDataValue: xPreDataValue,
            postDataValue: [{value: "99999", text: "全配送"}],
        };
    };
    dfd_haisouPattern = aspit.createSelectboxDeferred("shiiresakiDeliveryPattern", "#haisouPattern", "code", "name", haisouPatternCriteriaFactory, "", false);

    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.addSearchLayer("eigyosho", "#idEigyoshoSearch", 1, "#eigyosho", "code", "name", eigyoshoCriteriaFactory);
    aspit.addSearchLayer("kigyo", "#idKigyoSearch", 1, "#kigyo", "code", "name", kigyoCriteriaFactory);
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "pkey", "name", tenpoCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //変更イベント：企業セレクト
    $(document).on("change", "#kigyo", () => {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //店舗、配送パターンを初期化
        jQuery.when(
            dfd_tenpo(),
            dfd_haisouPattern()
        ).fail(() => {
            asToggleSearchBlock(false);
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }).always(aspit.closeLoadingWait);
    });
    //検索フォーム：対象期間
    $(document).on("change", "#targetDate_Y, #targetDate_M, #targetDate_D", targetDateObj.setWeekName);

    /*--------------------
     * 明細部イベント割り当て
     */
    //カレンダー：日付セル
    $(document).on("change", "#calenderContainer_loadMeisai input[name='checkCell[]']", (event) => {
        //ボタン活性制御
        asControlEnableFilter_loadMeisai();
        asControlLoadLayer_loadMeisai();
    });
    //設定対象選択：設定対象行
    $(document).on("change", "#selectionContainer_loadMeisai input[name='checkSelection[]']", (event) => {
        asControlRowInSelection_loadMeisai(event.currentTarget);
        //ボタン活性制御
        asControlLoadLayer_loadMeisai();
        asControlDelete_loadMeisai();
    });
    //設定対象選択：設定済み行
    $(document).on("change", "#selectionContainer_loadMeisai input[name='checkRow[]']", (event) => {
        //ボタン活性制御
        asControlLoadLayer_loadMeisai();
        asControlDelete_loadMeisai();
    });
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", () => {
        isModified_meisaiForm = true;
    });

    /*--------------------
     * レイヤ部イベント割り当て
     */
    //レイヤ部：設定操作
    $(document).on("change", "input[name=operation_loadLayer]", asControlOperationTable_loadLayer);
    //レイヤ部：表示区分
    $(document).on("change", "input[name=selectionFilter]", asControlSelectionTable_loadLayerMultiple);
    //レイヤ部フォーム：編集フラグの有効可
    $(document).on("change", "#layerForm_loadLayer input, #layerForm_loadLayer select", () => {
        isModified_layerForm = true;
    });

    /*--------------------
     * カレンダーイベント割り当て
     */
    //カレンダー：曜日セル（チェックボックスの変更も含む）
    $(document).on("click", "div.calender-grid-layout div.calender-header", (event) => {
        //div上を押下してチェックボックスをトグルする
        const $checkbox = $(event.currentTarget).find("input[type=checkbox]");
        if (event.target.type !== "checkbox") {
            //セル（チェックボックス外）押下時は、チェックを切り替える
            $checkbox.prop("checked", !$checkbox.prop("checked"));
        }
        //チェック曜日に該当する日付チェックをトグルする
        const $cells = $checkbox.parents("div.calender-grid-layout").find("div.calender-cell");
        $cells.each(((vCheck, vWeekday) => {
            return (index, elem) => {
                if (index % 7 === vWeekday - 1) {
                    $(elem).find("input[name='checkCell[]']").prop("checked", vCheck);
                }
            };
        })($checkbox.prop("checked"), $checkbox.val()));
        //日付チェックボックス変更時処理
        $cells.find("input[name='checkCell[]']").first().change();
    });
    //カレンダー：日付セル（チェックボックスの変更も含む）
    $(document).on("click", "div.calender-grid-layout div.calender-cell", (event) => {
        //divを押下してチェックボックスをトグルする
        const $checkbox = $(event.currentTarget).find("input[type=checkbox]");
        if (event.target.type !== "checkbox") {
            //セル（チェックボックス外）押下時は、チェックを切り替える
            $checkbox.prop("checked", !$checkbox.prop("checked"));
            //日付チェックボックス変更時処理
            $checkbox.change();
        }
    });

    /*--------------------
     * 設定対象選択イベント割り当て
     */
    //設定対象選択：設定対象行
    $(document).on("click", "table.selection-table tbody tr:has(input[name='checkSelection[]'])", (event) => {
        //divを押下してチェックボックスをトグルする
        const $checkbox = $(event.currentTarget).find("input[type=checkbox]");
        if (event.target.type !== "checkbox") {
            //セル（チェックボックス外）押下時は、チェックを切り替える
            $checkbox.prop("checked", !$checkbox.prop("checked"));
            //設定対象行チェックボックス変更時処理
            $checkbox.change();
        }
    });
    //設定対象選択：設定済み行
    $(document).on("click", "table.selection-table tbody tr:has(input[name='checkRow[]'])", (event) => {
        //divを押下してチェックボックスをトグルする
        const $checkbox = $(event.currentTarget).find("input[type=checkbox]");
        if (event.target.type !== "checkbox") {
            //セル（チェックボックス外）押下時は、チェックを切り替える
            $checkbox.prop("checked", !$checkbox.prop("checked"));
            //設定済み行チェックボックス変更時処理
            $checkbox.change();
        }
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
    //表示制御
    asToggleSearchBlock(true);
    targetDateObj.setWeekName();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandGotoBackUrl, #commandGotoTmrc00").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    jQuery.when(
        dfd_eigyosho(),
        dfd_kigyo().then(() => jQuery.when(dfd_tenpo(), dfd_haisouPattern()))
    ).fail(() => {
        asToggleSearchBlock(false);
        asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    }).always(aspit.closeLoadingWait);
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "配送・締時間設定(臨時)"))) {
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
    if (isModified_layerForm && vLayerLevel === 1) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "レイヤ"))) {
            return false;
        }
        isModified_layerForm = false;
    }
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

//region loadMeisai用の関数（明細画面）

/**
 * loadMeisaiボタン押下時処理。
 */
function asOnClick_loadMeisai() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadMeisai()) {
        return;
    }
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //・対象期間：妥当性チェック
    if (!aspit.validateDateByPrefix("targetDate", "対象期間", true)) {
        return false;
    }
    //・営業所名：必須チェック
    if (!aspit.validateSelected($("#eigyosho"), "営業所名", [])) {
        return false;
    }
    //・店舗名：必須チェック
    if (!aspit.validateSelected($("#tenpo"), "店舗名", [])) {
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
function as_loadMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadMeisai"
        , url: URL_LOAD_MEISAI
        , data: vData
        , success: as_loadMeisai_success
        , error: as_loadMeisai_error
        , complete: as_loadMeisai_complete
    });
}

/**
 * as_loadMeisaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisai").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            //カレンダー画面・設定対象選択画面 表示
            asStartPaginationCalender_loadMeisai();
            return;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        case CODE_SEARCHED_RECORD_LIMIT_OVER:
            asShowMainMessage(getAspitMessage(CODE_SEARCHED_RECORD_LIMIT_OVER, MEISAI_MAX_COUNT));
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * as_loadMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * as_loadMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
}

/**
 * 「選択日で設定を絞り込み」「検索実行直後の明細表示」押下時処理
 *
 * ・カレンダーのチェック済み日付をもとに設定対象選択の設定済み行を表示制御する
 *
 * @param {boolean} vFilter 絞り込みON・OFF
 */
function asOnClick_filter_loadMeisai(vFilter) {
    const $container = $("#selectionContainer_loadMeisai");
    //一旦全て表示
    $container.find("tr").removeClass("display-none");
    if (vFilter) {
        //チェックした日付で表示制御
        const xDateList = Array.from($("#calenderContainer_loadMeisai").find("input[name='checkCell[]']:checked")).map(elem => elem.value);
        $container.find(".target-date").filter(((vDateList) => {
            return (index, elem) => {
                return $.inArray(elem.value, vDateList) === -1;
            };
        })(xDateList)).closest("tr").addClass("display-none");
    }
}

/**
 * 設定済みチェックボックス活性制御処理
 *
 * - 指定した設定対象行から次の設定対象行の間の設定済み行が制御対象になる
 *
 * @param {Object} vCheckbox 設定対象行のcheckboxオブジェクト
 */
function asControlRowInSelection_loadMeisai(vCheckbox) {
    let $selectionList;
    if (vCheckbox && $(vCheckbox).is("input[type=checkbox]")) {
        //配列に変換する
        $selectionList = Array.from($(vCheckbox));
    } else {
        //全ての設定対象チェックボックスを取得する
        $selectionList = $("#selectionContainer_loadMeisai").find("input[name='checkSelection[]']").toArray();
    }
    $selectionList.forEach((elem) => {
        const $checkbox = $(elem);
        const $untilTr = $checkbox.closest("tr").nextUntil("tr:has(input[name='checkSelection[]'])");
        const xChecked = $checkbox.prop("checked");
        //設定済み行をチェックON・OFFして、非活性・活性する
        $untilTr.find("input[type=checkbox]:visible").prop("checked", xChecked).prop("disabled", xChecked);
        //押下イベントを無効化
        $untilTr.prop("disabled", xChecked);
    });
}

/**
 * 「選択日で設定を絞り込み」活性制御処理
 *
 * - カレンダーの日付チェックが1件以上の場合、活性する
 */
function asControlEnableFilter_loadMeisai() {
    const $button = $("#actionEnableFilter_loadMeisai");
    const xCalenderCount = $("#calenderContainer_loadMeisai").find("input[name='checkCell[]']:checked").length;
    if (xCalenderCount > 0) {
        //非活性クラスを除去
        $button.removeClass("disabled-button");
    } else {
        //非活性クラスを付与
        $button.addClass("disabled-button");
    }
}

/**
 * 「休日・追加配送・締時間設定」活性制御処理
 *
 * - カレンダーの日付チェックが1件以上の場合、活性する
 * - 設定対象選択チェックが1件以上の場合、活性する
 */
function asControlLoadLayer_loadMeisai() {
    const $button = $("#actionLoadLayer_loadMeisai");
    const xSelectionCount = $("#selectionContainer_loadMeisai").find("input[type=checkbox]:checked").length;
    const xCalenderCount = $("#calenderContainer_loadMeisai").find("input[name='checkCell[]']:checked").length;
    if (xSelectionCount > 0 || xCalenderCount > 0) {
        //非活性クラスを除去
        $button.removeClass("disabled-button");
    } else {
        //非活性クラスを付与
        $button.addClass("disabled-button");
    }
}

/**
 * 「設定削除」活性制御処理
 *
 * - 設定対象選択チェックが1件以上の場合、活性する
 */
function asControlDelete_loadMeisai() {
    const $button = $("#actionDelete_loadMeisai");
    const xRowCount = $("#selectionContainer_loadMeisai").find("input[name='checkRow[]']:checked").length;
    if (xRowCount > 0) {
        //非活性クラスを除去
        $button.removeClass("disabled-button");
    } else {
        //非活性クラスを付与
        $button.addClass("disabled-button");
    }
}

//endregion

//region loadLayerXXX用の関数（個別設定レイヤ・一括設定レイヤ）

/**
 *  休日・追加配送・締時間設定ボタン押下時処理。
 */
function asOnClick_loadLayer() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //個別設定レイヤ表示判定
    if (af_isLoadLayerSingle()) {
        //個別設定レイヤを表示
        //・設定済み行が非活性になっていることを考慮し、チェックONの行をマージする。
        const xMergeData = [
            {name: "checkRow[]", value: $("#selectionContainer_loadMeisai").find("input[name='checkRow[]']:checked").val()},
        ];
        as_loadLayerSingle(aspit.getFormData(meisaiForm, xMergeData, null));
    } else {
        //一括設定レイヤを表示
        as_loadLayerMultiple(aspit.getFormData(meisaiForm, null, null));
    }
}

/**
 * 個別設定レイヤ表示判定。
 *
 * @returns {boolean} true:個別設定レイヤを表示、false:一括設定レイヤを表示
 */
function af_isLoadLayerSingle() {
    const $calenderContainer = $("#calenderContainer_loadMeisai");
    const $selectionContainer = $("#selectionContainer_loadMeisai");
    //カレンダー日付にチェックがある場合、一括設定レイヤを表示
    if ($calenderContainer.find("input[name='checkCell[]']:checked").length > 0) {
        return false;
    }
    //設定対象行にチェックがある場合、一括設定レイヤを表示
    if ($selectionContainer.find("input[name='checkSelection[]']:checked").length > 0) {
        return false;
    }
    //設定済み行に複数チェックがある場合、一括設定レイヤを表示
    if ($selectionContainer.find("input[name='checkRow[]']:checked").length > 1) {
        return false;
    }
    //個別設定レイヤを表示
    return true;
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerSingle(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerSingle"
        , url: URL_LOAD_LAYER_SINGLE
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerSingle").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);
                //レイヤ表示初期処理
                asInitialize_loadLayer();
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

/**
 * 一括設定レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerMultiple(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerMultiple"
        , url: URL_LOAD_LAYER_MULTIPLE
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerMultiple").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);
                //レイヤ表示初期処理
                asInitialize_loadLayer();
                //カレンダー画面・設定対象選択画面 表示
                asStartPaginationCalender_loadLayerMultiple();
            } else {
                asShowMainMessage(getAspitMessage(resultCode));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * レイヤ表示初期処理。
 */
function asInitialize_loadLayer() {
    asControlOperationTable_loadLayer();
}

//endregion

//region レイヤ用の関数（個別設定レイヤ・一括設定レイヤ）

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage_loadLayer(vMessage) {
    $("#messageText_loadLayer").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 */
function asHideMainMessage_loadLayer() {
    $("#messageText_loadLayer").empty();
    $("#messageContainer_loadLayer").addClass("display-none");
}

/**
 * 設定操作テーブルの表示制御処理
 */
function asControlOperationTable_loadLayer() {
    const $layer = $("#layerLevel1Container");
    const $span = $layer.find(".message-operation > span");
    const $text = $layer.find(".message-operation-haisou");
    const $holiday = $layer.find(".operation-holiday");
    const $leadTime = $layer.find(".operation-lead-time");
    const $shimeTime = $layer.find(".operation-shime-time");

    //個別設定レイヤの締時間の場合はhidden、それ以外radio
    const $operation = $layer.find("input[name=operation_loadLayer]");
    let xValue;
    if ($operation.is("input[type=hidden]")) {
        xValue = $operation.val();
    } else {
        xValue = $operation.filter(":checked").val();
    }

    switch (xValue) {
        case OPERATION_HOLIDAY:
            $span.text("休日");
            $text.addClass("display-none");
            $holiday.removeClass("display-none");
            $leadTime.addClass("display-none");
            $shimeTime.addClass("display-none");
            break;
        case OPERATION_HAISOU:
            $span.text("配送");
            $text.removeClass("display-none");
            $holiday.addClass("display-none");
            $leadTime.removeClass("display-none");
            $shimeTime.removeClass("display-none");
            break;
        case OPERATION_SHIME_TIME:
            $span.text("締時間");
            $text.addClass("display-none");
            $holiday.addClass("display-none");
            $leadTime.addClass("display-none");
            $shimeTime.removeClass("display-none");
            break;
        default:
            break;
    }
}

/**
 * 設定対象選択画面の表示制御処理
 */
function asControlSelectionTable_loadLayerMultiple() {
    const $container = $("#selectionContainer_loadLayerMultiple");
    switch ($("input[name=selectionFilter]:checked").val()) {
        case SELECTION_FILTER_EIGYOSHO:
            $container.find(".selection-eigyosho").closest("tr").removeClass("display-none");
            $container.find(".selection-kigyo").closest("tr").addClass("display-none");
            $container.find(".selection-tenpo").closest("tr").addClass("display-none");
            break;
        case SELECTION_FILTER_EIGYOSHO_KIGYO:
            $container.find(".selection-eigyosho").closest("tr").removeClass("display-none");
            $container.find(".selection-kigyo").closest("tr").removeClass("display-none");
            $container.find(".selection-tenpo").closest("tr").addClass("display-none");
            break;
        case SELECTION_FILTER_ALL:
            $container.find(".selection-eigyosho").closest("tr").removeClass("display-none");
            $container.find(".selection-kigyo").closest("tr").removeClass("display-none");
            $container.find(".selection-tenpo").closest("tr").removeClass("display-none");
            break;
        default:
            break;
    }
}

/**
 * 「更新確認」押下時処理
 */
function asOnClick_confirm_loadLayerMultiple() {
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する（レイヤ共通）
    if (!afValidate_update_loadLayer()) {
        return;
    }
    //入力内容を検証する（一括設定レイヤ用）
    if (!afValidate_confirm_loadLayerMultiple()) {
        return;
    }
    //表示制御
    asControlElementToConfirm();
}

/**
 * レイヤ：更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_update_loadLayer() {
    const $layer = $("#layerLevel1Container");

    //個別設定レイヤの締時間の場合はhidden、それ以外radio
    const $operation = $layer.find("input[name=operation_loadLayer]");
    let xValue;
    if ($operation.is("input[type=hidden]")) {
        xValue = $operation.val();
    } else {
        xValue = $operation.filter(":checked").val();
    }

    //・設定操作毎のチェック
    switch (xValue) {
        case OPERATION_HOLIDAY:
            //・休日期間：必須チェック
            if (!aspit.validateSelected($("#holiday_loadLayer"), "休日期間", [""])) {
                return false;
            }
            break;
        case OPERATION_HAISOU:
            //・リードタイム：必須チェック
            if (!aspit.validateSelected($("#leadTime_loadLayer"), "リードタイム", [""])) {
                return false;
            }
            break;
        case OPERATION_SHIME_TIME:
            //・締時間：必須チェック
            if (!aspit.validateSelected($("#shimeTime_loadLayer"), "締時間", [""])) {
                return false;
            }
            break;
        default:
            break;
    }
    //チェックOK
    return true;
}

/**
 * 個別設定レイヤ：更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_confirm_loadLayerSingle() {
    if ($("#layerContainer_loadLayerSingle").find("input[name=operation_loadLayer]:checked").val() === OPERATION_HAISOU) {
        //リードタイム：過去日付チェック
        /** @typedef {Function} moment.isBefore */
        const $leadTime = $("#leadTime_loadLayer");
        const xHacchuDate = moment($("#targetDate_loadLayerSingle").val()).subtract(+$leadTime.val(), "days");
        if (xHacchuDate.isBefore(moment(), "day")) {
            alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_PAST_DATE, "リードタイム（受注日）"));
            aspit.setFocus($leadTime);
            return false;
        }
    }

    // チェックOK
    return true;
}

/**
 * 一括設定レイヤ：更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_confirm_loadLayerMultiple() {
    const xSelections = $("#selectionContainer_loadLayerMultiple").find("input[name='checkSelection[]']:checked:visible");
    const xCells = $("#calenderContainer_loadLayerMultiple").find("input[name='checkCell[]']:checked");

    //設定対象選択：必須チェック
    if (xSelections.length === 0) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "営業所／企業／店舗"));
        return false;
    }
    //カレンダーの日付：必須チェック
    if (xCells.length === 0) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "カレンダーの日付"));
        return false;
    }

    if ($("#layerContainer_loadLayerMultiple").find("input[name=operation_loadLayer]:checked").val() === OPERATION_HAISOU) {
        //リードタイム：過去日付チェック（最小日付のみ）
        /** @typedef {Function} moment.isBefore */
        const $leadTime = $("#leadTime_loadLayer");
        const xCell = Array.from(xCells).reduce((e1, e2) => moment(e1.value).isBefore(moment(e2.value)) ? e1 : e2);
        const xHacchuDate = moment(xCell.value).subtract(+$leadTime.val(), "days");
        if (xHacchuDate.isBefore(moment(), "day")) {
            alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_PAST_DATE, "リードタイム（受注日）"));
            aspit.setFocus($leadTime);
            return false;
        }
    }

    // チェックOK
    return true;
}

/**
 * 「戻る」押下時処理
 */
function asOnClick_back_loadLayerMultiple() {
    asHideMainMessage_loadLayer();
    //一番上にスクロールさせる
    aspit.scrollTop();
    
    //表示制御
    asControlElementToBack();
}

/**
 * 確認レイアウト用に表示制御を行う
 *
 * - ラジオボタンをラベル表示する
 * - セレクトボックスをラベル表示する
 * - 一部のボタンを非表示にする
 * - 設定対象でチェックした行をラベル表示する
 */
function asControlElementToConfirm() {
    const $layer = $("#layerContainer_loadLayerMultiple");
    //-----------------------------
    // 設定操作部
    //-----------------------------
    let $obj;
    //設定操作：ラベル表示
    $obj = $layer.find("input[name=operation_loadLayer]:checked");
    $obj.closest("td").find("label").addClass("display-none");
    $obj.closest("td").find("span").removeClass("display-none").text($obj.parent().text());
    //配送パターン名：ラベル表示
    $obj = $layer.find("select[name=haisouPattern_loadLayer]");
    $obj.next("span").removeClass("display-none").text($obj.find(":selected").text());
    $obj.addClass("display-none");
    //休日期間：ラベル表示
    $obj = $layer.find("select[name=holiday_loadLayer]");
    $obj.next("span").removeClass("display-none").text($obj.find(":selected").text());
    $obj.addClass("display-none");
    //リードタイム：ラベル表示
    $obj = $layer.find("select[name=leadTime_loadLayer]");
    $obj.next("span").removeClass("display-none").text($obj.find(":selected").text());
    $obj.addClass("display-none");
    //締時間：ラベル表示
    $obj = $layer.find("select[name=shimeTime_loadLayer]");
    $obj.next("span").removeClass("display-none").text($obj.find(":selected").text());
    $obj.addClass("display-none");

    //-----------------------------
    // 設定対象部
    //-----------------------------
    const $container = $("#selectionContainer_loadLayerMultiple");
    const $listTable = $("#selectedListTable_loadLayerMultiple");
    const $checked = $container.find("input[name='checkSelection[]']:checked:visible");
    //設定対象：チェックボックス非表示
    $container.addClass("display-none");
    //表示区分：非表示
    $("#selectionFilterTable_loadLayerMultiple").addClass("display-none");
    //更新件数：表示・チェック数カウント
    $("#selectedCountTable_loadLayerMultiple").removeClass("display-none").find("span").text($checked.length);
    //設定対象：リスト表示
    $listTable.removeClass("display-none");
    $checked.each((($table) => {
        return (index, elem) => {
            const $checkbox = $(elem);
            const $input = $(`<input type='hidden' name='selectedSelection[]' value='${$checkbox.val()}'>`);
            const $td = $("<td>").addClass($checkbox.data("class")).text($checkbox.data("name")).append($input);
            const $tr = $("<tr>").append($td);
            $table.find("tbody").append($tr);
        };
    })($listTable));
    //ボタン：非表示
    $("#selectionCheckingArea_loadLayerMultiple").addClass("display-none");

    //-----------------------------
    // カレンダー部
    //-----------------------------
    //チェックボックス：非活性
    $layer.find("div.calender-grid-layout").find("input[type=checkbox]").prop("disabled", true);
    //セル：押下イベント無効
    $layer.find("div.calender-grid-layout > div").prop("disabled", true);
    //ボタン：非表示
    $("#calenderPagingArea_loadLayerMultiple").addClass("display-none");

    //-----------------------------
    // コマンド部
    //-----------------------------
    //更新確認：非表示
    $("#actionConfirm_loadLayerMultiple").addClass("display-none");
    //戻る・更新：表示
    $("#actionBack_loadLayerMultiple").removeClass("display-none");
    $("#actionUpdate_loadLayerMultiple").removeClass("display-none");
}

/**
 * 入力レイアウト用に表示制御を行う
 *
 * -「更新確認」で表示制御した要素を元に戻す
 */
function asControlElementToBack() {
    const $layer = $("#layerContainer_loadLayerMultiple");
    //-----------------------------
    // 設定操作部
    //-----------------------------
    let $obj;
    //設定操作：ラジオボタン表示
    $obj = $layer.find("input[name=operation_loadLayer]:checked");
    $obj.closest("td").find("label").removeClass("display-none");
    $obj.closest("td").find("span").addClass("display-none").text("");
    //配送パターン名：セレクトボックス表示
    $obj = $layer.find("select[name=haisouPattern_loadLayer]");
    $obj.next("span").addClass("display-none").text("");
    $obj.removeClass("display-none");
    //休日期間：セレクトボックス表示
    $obj = $layer.find("select[name=holiday_loadLayer]");
    $obj.next("span").addClass("display-none").text("");
    $obj.removeClass("display-none");
    //リードタイム：セレクトボックス表示
    $obj = $layer.find("select[name=leadTime_loadLayer]");
    $obj.next("span").addClass("display-none").text("");
    $obj.removeClass("display-none");
    //締時間：セレクトボックス表示
    $obj = $layer.find("select[name=shimeTime_loadLayer]");
    $obj.next("span").addClass("display-none").text("");
    $obj.removeClass("display-none");

    //-----------------------------
    // 設定対象部
    //-----------------------------
    //設定対象：チェックボックス表示
    $("#selectionContainer_loadLayerMultiple").removeClass("display-none");
    //表示区分：表示
    $("#selectionFilterTable_loadLayerMultiple").removeClass("display-none");
    //更新件数：非表示・カウント初期化
    $("#selectedCountTable_loadLayerMultiple").addClass("display-none").find("span").text("");
    //設定対象：リスト非表示
    $("#selectedListTable_loadLayerMultiple").addClass("display-none").find("tr").remove();
    //ボタン：表示
    $("#selectionCheckingArea_loadLayerMultiple").removeClass("display-none");

    //-----------------------------
    // カレンダー部
    //-----------------------------
    //チェックボックス：活性
    $layer.find("div.calender-grid-layout").find("input[type=checkbox]").prop("disabled", false);
    //セル：押下イベント有効
    $layer.find("div.calender-grid-layout > div").prop("disabled", false);
    //ボタン：表示
    $("#calenderPagingArea_loadLayerMultiple").removeClass("display-none");

    //-----------------------------
    // コマンド部
    //-----------------------------
    //更新確認：表示
    $("#actionConfirm_loadLayerMultiple").removeClass("display-none");
    //戻る・更新：非表示
    $("#actionBack_loadLayerMultiple").addClass("display-none");
    $("#actionUpdate_loadLayerMultiple").addClass("display-none");
}

//endregion

//region loadCalender・loadSelection用の関数（カレンダー画面・設定対象選択画面）

/**
 * カレンダーのページネーション開始処理。（明細用）
 *
 * - 明細画面表示処理の正常終了時と「6週前へ」ボタン押下時などで呼ばれる。
 * - "カレンダー画面表示処理"と"設定対象選択画面表示処理"を並列で呼び出す。
 * - 上記の処理が全て正常終了だったとき表示制御処理を行う。
 * - いずれかの処理でエラーが発生した場合、エラーメッセージを表示する。
 *
 * @param {number} vAddWeek 加算する週
 */
function asStartPaginationCalender_loadMeisai(vAddWeek = 0) {
    const xType = LOAD_TYPE_MEISAI;

    //確認メッセージ
    if (!afConfirmStartPaginationCalender(xType, vAddWeek)) {
        return;
    }
    //処理待ち画像表示
    aspit.openLoadingWait();

    const xMergeData = [
        {name: "loadTypeFrom", value: xType},
        {name: "addWeek", value: vAddWeek},
    ];
    const xData = aspit.getFormData(meisaiForm, xMergeData, null);

    //並列実行：カレンダー表示処理、設定対象選択画面表示処理
    jQuery.when(
        dfd_loadCalender(xType, xData),
        dfd_loadSelection(xType, xData)
    ).then(() => {
        //・正常終了
        //ボタン活性制御
        asControlEnableFilter_loadMeisai();
        asControlLoadLayer_loadMeisai();
        asControlDelete_loadMeisai();
    }).fail((vResultCode) => {
        //・エラー時
        //明細Divを非表示・メッセージ表示
        $("#resultContainer").empty().hide();
        switch (vResultCode) {
            case CODE_SQL_TIMEOUT:
                asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
                break;
            case CODE_SEARCHED_RECORD_LIMIT_OVER:
                asShowMainMessage(getAspitMessage(CODE_SEARCHED_RECORD_LIMIT_OVER, MEISAI_MAX_COUNT));
                break;
            default:
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                break;
        }
    }).always(() => {
        //検索条件入力部非表示化
        asToggleSearchBlock(false);
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    });
}

/**
 * カレンダーのページネーション開始処理。（一括設定レイヤ用）
 *
 * - 一括設定レイヤ表示処理の正常終了時（初期表示）と「6週前へ」ボタン押下時など（ページング）で呼ばれる。
 * - 初期表示時は、"カレンダー画面表示処理"と"設定対象選択画面表示処理"を並列で呼び出す。
 * - ページング時は、"カレンダー画面表示処理"のみ呼び出す。
 * - 上記の処理が全て終わったタイミングで表示制御処理を行う。
 * - いずれかの処理でエラーが発生した場合、エラーメッセージを表示する。
 *
 * @param {number} vAddWeek 加算する週
 */
function asStartPaginationCalender_loadLayerMultiple(vAddWeek = 0) {
    const xType = LOAD_TYPE_LAYER;

    //確認メッセージ
    if (!afConfirmStartPaginationCalender(xType, vAddWeek)) {
        return;
    }
    //処理待ち画像表示
    aspit.openLoadingWait();

    const xMergeData = [
        {name: "loadTypeFrom", value: xType},
        {name: "addWeek", value: vAddWeek},
    ];
    const xData = aspit.getFormData(layerForm_loadLayer, xMergeData, null);

    let xPromise;
    if (vAddWeek === 0) {
        //初期表示：カレンダー表示処理、設定対象選択画面表示処理
        //・明細画面のチェック状況を引き継ぐ
        const xTmpData1 = [];
        const xTmpData2 = [];
        $("#calenderContainer_loadMeisai").find("input[name='checkCell[]']:checked").each((index, elem) => {
            xTmpData1.push({name: "meisaiCell[]", value: elem.value});
        });
        $("#selectionContainer_loadMeisai").find("input[name='checkSelection[]']:checked").each((index, elem) => {
            xTmpData2.push({name: "meisaiSelection[]", value: elem.value});
        });
        xPromise = jQuery.when(
            dfd_loadCalender(xType, xData.concat(xTmpData1)),
            dfd_loadSelection(xType, xData.concat(xTmpData2))
        );
    } else {
        //ページング：カレンダー表示処理
        xPromise = jQuery.when(dfd_loadCalender(xType, xData));
    }
    xPromise.then(() => {
        //・正常終了
    }).fail((vResultCode) => {
        //・エラー時
        //レイヤ本体を非表示・メッセージ表示
        $("#detailArea_loadLayer").empty().hide();
        switch (vResultCode) {
            case CODE_SQL_TIMEOUT:
                asShowMainMessage_loadLayer(getAspitMessage(CODE_SQL_TIMEOUT));
                break;
            case CODE_SEARCHED_RECORD_LIMIT_OVER:
                asShowMainMessage_loadLayer(getAspitMessage(CODE_SEARCHED_RECORD_LIMIT_OVER, MEISAI_MAX_COUNT));
                break;
            default:
                asShowMainMessage_loadLayer(getAspitMessage(CODE_DB_ERROR));
                break;
        }
    }).always(() => {
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    });
}

/**
 * カレンダー画面表示処理。
 *
 * - 呼び出し元（明細画面 or 一括設定レイヤ）により、処理を分岐させる
 *   - Ajaxロードするセレクタ
 *   - ページングにより更新された対象日付をフォームに上書き
 *
 * @param vLoadType 読込タイプ
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @return {Promise} カレンダー画面表示用のDeferredオブジェクト
 */
function dfd_loadCalender(vLoadType, vData) {
    const xDeferred = $.Deferred();
    let $modifiedTargetDate;
    let xSelector;
    switch (vLoadType) {
        case LOAD_TYPE_MEISAI:
            $modifiedTargetDate = $("#modifiedTargetDate_loadMeisai");
            xSelector = "#calenderContainer_loadMeisai";
            break;
        case LOAD_TYPE_LAYER:
            $modifiedTargetDate = $("#modifiedTargetDate_loadLayerMultiple");
            xSelector = "#calenderContainer_loadLayerMultiple";
            break;
        default:
            //想定外エラー
            return xDeferred.reject().promise();
    }

    const $container = $(xSelector);
    const xCheckedList = Array.from($container.find("input[name='checkCell[]']:checked")).map(elem => elem.value);
    //Ajax呼び出し
    aspit.load({
        selector: xSelector
        , name: "dfd_loadCalender"
        , url: URL_LOAD_CALENDER
        , data: vData
        , success: () => {
            const xResultCode = $container.find(".result-code").val() - 0;
            if (xResultCode === CODE_SUCCESSFUL) {
                //対象期間の更新
                $modifiedTargetDate.val($container.find(".modified-target-date").val());
                //曜日チェックボックス：チェックOFFにする
                $container.find("input[name='checkHeader[]']").prop("checked", false);
                //日付チェックボックス：チェック状態を保持する
                $container.find("input[name='checkCell[]']").filter((index, elem) => xCheckedList.includes(elem.value)).prop("checked", true);
                xDeferred.resolve();
            } else {
                //エラーコードを渡して、Promise->fail()でメッセージ表示
                xDeferred.reject(xResultCode);
            }
        }
        , error: () => {
            xDeferred.reject();
        }
    });
    return xDeferred.promise();
}

/**
 * 設定対象選択画面表示処理。
 *
 * - 呼び出し元（明細画面 or 一括設定レイヤ）により、処理を分岐させる
 *   - Ajaxロードするセレクタ
 *   - 固定見出しの作成判定
 *
 * @param vLoadType 読込タイプ
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @return {Promise} 設定対象選択画面表示用のDeferredオブジェクト
 */
function dfd_loadSelection(vLoadType, vData) {
    const xDeferred = $.Deferred();
    let xSelector;
    let xIsFixedMidashi = false;
    switch (vLoadType) {
        case LOAD_TYPE_MEISAI:
            xSelector = "#selectionContainer_loadMeisai";
            xIsFixedMidashi = true;
            break;
        case LOAD_TYPE_LAYER:
            xSelector = "#selectionContainer_loadLayerMultiple";
            break;
        default:
            //想定外エラー
            return xDeferred.reject().promise();
    }

    //Ajax呼び出し
    aspit.load({
        selector: xSelector
        , name: "dfd_loadSelection"
        , url: URL_LOAD_SELECTION
        , data: vData
        , success: () => {
            const xResultCode = $(xSelector).find(".result-code").val() - 0;
            if (xResultCode === CODE_SUCCESSFUL) {
                if (xIsFixedMidashi) {
                    //固定見出しを再作成
                    FixedMidashi.create();
                }
                xDeferred.resolve();
            } else {
                //エラーコードを渡して、Promise->fail()でメッセージ表示
                xDeferred.reject(xResultCode);
            }
        }
        , error: () => {
            xDeferred.reject();
        }
    });
    return xDeferred.promise();
}

/**
 * カレンダーのページネーション前確認処理。
 *
 * @param {string} vLoadType 読込タイプ
 * @param {number} vAddWeek 加算する週
 * @returns {boolean} ページネーションする場合true、false時は中断
 */
function afConfirmStartPaginationCalender(vLoadType, vAddWeek) {
    let $container;
    switch (vLoadType) {
        case LOAD_TYPE_MEISAI:
            $container = $("#calenderContainer_loadMeisai");
            break;
        case LOAD_TYPE_LAYER:
            $container = $("#calenderContainer_loadLayerMultiple");
            break;
        default:
            return;
    }

    if (vAddWeek === 0) {
        //週移動が無い場合、チェック不要
        return true;
    }
    //開始日と終了日(0～42）を導出し、チェックが有れば確認アラートを表示
    const xMin = (vAddWeek > 0) ? 0 : 7 * (CALENDER_WEEKS + vAddWeek);
    const xMax = (vAddWeek > 0) ? 7 * vAddWeek : 7 * CALENDER_WEEKS;
    const xLength = $container.find("div.calender-cell").slice(xMin, xMax).find("input[name='checkCell[]']:checked").length;
    if (xLength > 0) {
        if (!confirm("日付選択が解除されますが、よろしいですか？")) {
            return false;
        }
    }
    return true;
}

/**
 * カレンダーの全選択・全選択解除
 *
 * @param vLoadType 読込タイプ
 * @param {boolean} vFlg チェックON・OFF
 */
function asOnClick_allCheckCalender(vLoadType, vFlg) {
    let $container;
    switch (vLoadType) {
        case LOAD_TYPE_MEISAI:
            $container = $("#calenderContainer_loadMeisai");
            break;
        case LOAD_TYPE_LAYER:
            $container = $("#calenderContainer_loadLayerMultiple");
            break;
        default:
            return;
    }
    if (typeof vFlg !== "boolean") {
        vFlg = false;
    }
    //チェックON・OFF
    $container.find("input[type=checkbox]").prop("checked", vFlg);
}

/**
 * 設定対象選択の全選択・全選択解除
 *
 * @param vLoadType 読込タイプ
 * @param {boolean} vFlg チェックON・OFF
 */
function asOnClick_allCheckSelection(vLoadType, vFlg) {
    let $container;

    switch (vLoadType) {
        case LOAD_TYPE_MEISAI:
            $container = $("#selectionContainer_loadMeisai");
            break;
        case LOAD_TYPE_LAYER:
            $container = $("#selectionContainer_loadLayerMultiple");
            break;
        default:
            return;
    }
    if (typeof vFlg !== "boolean") {
        vFlg = false;
    }

    let $checkbox = $container.find("input[type=checkbox]");
    if (vFlg) {
        //チェックONのとき、表示されている行のみON
        $checkbox = $checkbox.filter(":visible");
    }
    //チェックON・OFF
    $checkbox.prop("checked", vFlg);
}

//endregion

//region 更新・削除ボタン用の関数（明細部、レイヤ部）

/**
 * 明細画面：「設定削除」押下時処理
 */
function asOnClick_delete_loadMeisai() {
    asHideMainMessage();

    //入力内容を検証する
    if (!afValidate_deleteMeisai()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    //一番上にスクロールさせる
    aspit.scrollTop();

    //明細削除前チェック -> 明細削除
    //・設定済み行が非活性になっていることを考慮し、明細フォームから除去・チェックONの行だけ取得して追加する。
    let xData = [];
    $("#selectionContainer_loadMeisai").find("input[name='checkRow[]']:checked:visible").each((index, elem) => {
        xData.push({name: "checkRow[]", value: elem.value});
    });
    xData = aspit.getFormData(meisaiForm, null, null).filter(item => item.name !== "checkRow[]").concat(xData);
    as_getValidationDeleteMeisai(xData);
}

/**
 * 明細画面：削除対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_deleteMeisai() {
    //設定済み：必須チェック
    if ($("#selectionContainer_loadMeisai").find("input[name='checkRow[]']:checked").length === 0) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "休日設定／追加配送設定／締時間設定のいずれか"));
        return false;
    }
    // チェックOK
    return true;
}

/**
 * 個別設定レイヤ：「更新」押下時処理
 */
function asOnClick_update_loadLayerSingle() {
    asHideMainMessage_loadLayer();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する（レイヤ共通）
    if (!afValidate_update_loadLayer()) {
        return;
    }
    //入力内容を検証する（個別設定レイヤ用）
    if (!afValidate_confirm_loadLayerSingle()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    //個別更新前チェック -> 個別更新
    as_getValidationUpdateSingle(aspit.getFormData(layerForm_loadLayer, null, null));
}

/**
 * 個別設定レイヤ：「設定削除」押下時処理
 */
function asOnClick_delete_loadLayerSingle() {
    asHideMainMessage_loadLayer();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }

    //個別削除前チェック -> 個別削除
    as_getValidationDeleteSingle(aspit.getFormData(layerForm_loadLayer, null, null));
}

/**
 * 一括設定レイヤ：「更新」押下時処理
 */
function asOnClick_update_loadLayerMultiple() {
    asHideMainMessage_loadLayer();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    //一括更新前チェック -> 一括更新
    let xData = aspit.getFormData(layerForm_loadLayer, null, null);
    //・フォームから破棄して、確認画面のリスト内容（selectedSelection）を更新対象とする。
    xData = xData.filter(item => item.name !== "checkSelection[]");
    //・カレンダーが非活性になっていることを考慮し、フォームから破棄して、チェックONのセルだけ取得して追加する。
    xData = xData.filter(item => item.name !== "checkCell[]").concat(Array.from($("#calenderContainer_loadLayerMultiple").find("input[name='checkCell[]']:checked")).map(elem => ({
        name: "checkCell[]",
        value: elem.value
    })));
    as_getValidationUpdateMultiple(xData);
}

//endregion

//region 更新・削除前チェック結果取得用の関数

/**
 * 明細画面：削除前チェック結果取得処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_getValidationDeleteMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getValidationDeleteMeisai"
        , url: URL_GET_VALIDATION_DELETE_MEISAI
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultType
             * @property {string} resultMessage
             */
            aspit.log("取得データ＝" + JSON.stringify(json), "as_getValidationDeleteMeisai");

            //結果を基にアラート表示
            const xValidFunc = ((vData, vCreateDateTime) => {
                return () => {
                    isModified_meisaiForm = false;
                    //ワーク作成日時を引き継いで削除処理へ
                    as_deleteMeisai(vData.concat([{name: "createDateTime", value: vCreateDateTime}]));
                };
            })(vData, json.createDateTime);
            const xErrorFunc = () => as_getValidation_error_loadMeisai();
            as_getValidation_success(json.resultType, json.resultMessage, xValidFunc, xErrorFunc);
        }
        , error: as_getValidation_error_loadMeisai
    });
}

/**
 * 個別設定レイヤ：更新前チェック結果取得処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_getValidationUpdateSingle(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getValidationUpdateSingle"
        , url: URL_GET_VALIDATION_UPDATE_SINGLE
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultType
             * @property {string} resultMessage
             */
            aspit.log("取得データ＝" + JSON.stringify(json), "as_getValidationUpdateSingle");

            //結果を基にアラート表示
            const xValidFunc = ((vData, vCreateDateTime) => {
                return () => {
                    isModified_layerForm = false;
                    //ワーク作成日時を引き継いで更新処理へ
                    as_updateSingle(vData.concat([{name: "createDateTime", value: vCreateDateTime}]));
                };
            })(vData, json.createDateTime);
            const xErrorFunc = () => as_getValidation_error_loadLayer();
            as_getValidation_success(json.resultType, json.resultMessage, xValidFunc, xErrorFunc);
        }
        , error: as_getValidation_error_loadLayer
    });
}

/**
 * 個別設定レイヤ：削除前チェック結果取得処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_getValidationDeleteSingle(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getValidationDeleteSingle"
        , url: URL_GET_VALIDATION_DELETE_SINGLE
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultType
             * @property {string} resultMessage
             */
            aspit.log("取得データ＝" + JSON.stringify(json), "as_getValidationDeleteSingle");

            //結果を基にアラート表示
            const xValidFunc = ((vData, vCreateDateTime) => {
                return () => {
                    isModified_layerForm = false;
                    //ワーク作成日時を引き継いで削除処理へ
                    as_deleteSingle(vData.concat([{name: "createDateTime", value: vCreateDateTime}]));
                };
            })(vData, json.createDateTime);
            const xErrorFunc = () => as_getValidation_error_loadLayer();
            as_getValidation_success(json.resultType, json.resultMessage, xValidFunc, xErrorFunc);
        }
        , error: as_getValidation_error_loadLayer
    });
}

/**
 * 一括設定レイヤ：更新前チェック結果取得処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_getValidationUpdateMultiple(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getValidationUpdateMultiple"
        , url: URL_GET_VALIDATION_UPDATE_MULTIPLE
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultType
             * @property {string} resultMessage
             */
            aspit.log("取得データ＝" + JSON.stringify(json), "as_getValidationUpdateMultiple");

            //結果を基にアラート表示
            const xValidFunc = ((vData, vCreateDateTime) => {
                return () => {
                    isModified_layerForm = false;
                    //ワーク作成日時を引き継いで更新処理へ
                    as_updateMultiple(vData.concat([{name: "createDateTime", value: vCreateDateTime}]));
                };
            })(vData, json.createDateTime);
            const xErrorFunc = () => as_getValidation_error_loadLayer();
            as_getValidation_success(json.resultType, json.resultMessage, xValidFunc, xErrorFunc);
        }
        , error: as_getValidation_error_loadLayer
    });
}

/**
 * as_getValidationXXXの成功時処理。
 *
 * - 結果タイプが処理続行ならば、vValidFuncの正常時処理を実行する
 * - 結果タイプが確認ならば、一度確認ダイアログを表示し、OKの場合にvValidFuncの正常時処理を実行する（キャンセル時は中断）
 * - 結果タイプがエラーならば、vErrorFuncのエラー時処理を実行し、処理中断
 *
 * @param {string} vResultType 結果タイプ
 * @param {string} vMessage メッセージ
 * @param {Function} vValidFunc 正常時処理
 * @param {Function} vErrorFunc エラー時処理
 */
function as_getValidation_success(vResultType, vMessage, vValidFunc, vErrorFunc) {
    switch (vResultType) {
        case RESULT_TYPE_VALID:
            //更新実行 or 削除実行
            if (aspit.isFunction(vValidFunc)) {
                vValidFunc();
            }
            break;
        case RESULT_TYPE_CONFIRM:
            if (!confirm(vMessage)) {
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
                return;
            }
            //更新実行 or 削除実行
            if (aspit.isFunction(vValidFunc)) {
                vValidFunc();
            }
            break;
        case RESULT_TYPE_ERROR:
            alert(vMessage);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            break;
        default:
            //想定外エラー
            if (aspit.isFunction(vErrorFunc)) {
                vErrorFunc();
            }
            break;
    }
}

/**
 * 明細画面：as_getValidationXXXのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_getValidation_error_loadMeisai(responseText, textStatus, jqXHR) {
    isModified_meisaiForm = false;
    //明細Divを非表示・メッセージ表示
    $("#resultContainer").empty().hide();
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * レイヤ：as_getValidationXXXのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_getValidation_error_loadLayer(responseText, textStatus, jqXHR) {
    isModified_layerForm = false;
    //レイヤ本体を非表示・メッセージ表示
    $("#detailArea_loadLayer").empty().hide();
    asShowMainMessage_loadLayer(getAspitMessage(CODE_DB_ERROR));
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region updateXXX・deleteXXX用の関数（更新処理・削除処理）

/**
 * 明細画面：削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteMeisai(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteMeisai"
        , url: URL_DELETE_MEISAI
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {number} resultCode
             * @property {string} resultMessage
             */
            switch (+json.resultCode) {
                case CODE_DELETE_SUCCESSFUL:
                    //メッセージ表示
                    asShowMainMessage(json.resultMessage);
                    //明細を描画更新する
                    asStartPaginationCalender_loadMeisai();
                    break;
                case CODE_DELETE_FAILED:
                    //更新削除 or 削除失敗
                    alert(json.resultMessage);
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    break;
                default:
                    //想定外エラー
                    as_deleteMeisai_error();
                    break;
            }
        }
        , error: as_deleteMeisai_error
        , complete: () => { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
        }
    });
}

/**
 * as_updateXXX, as_deleteXXXのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_deleteMeisai_error(responseText, textStatus, jqXHR) {
    isModified_meisaiForm = false;
    //明細Divを非表示・メッセージ表示
    $("#resultContainer").empty().hide();
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 個別設定レイヤ：更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateSingle(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateSingle"
        , url: URL_UPDATE_SINGLE
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {number} resultCode
             * @property {string} resultMessage
             */
            as_ajaxUpdateOrDelete_success_loadLayer(json.resultCode, json.resultMessage);
        }
        , error: as_ajaxUpdateOrDelete_error_loadLayer
    });
}

/**
 * 個別設定レイヤ：削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteSingle(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteSingle"
        , url: URL_DELETE_SINGLE
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {number} resultCode
             * @property {string} resultMessage
             */
            as_ajaxUpdateOrDelete_success_loadLayer(json.resultCode, json.resultMessage);
        }
        , error: as_ajaxUpdateOrDelete_error_loadLayer
    });
}

/**
 * 一括設定レイヤ：更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateMultiple(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateMultiple"
        , url: URL_UPDATE_MULTIPLE
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {number} resultCode
             * @property {string} resultMessage
             */
            as_ajaxUpdateOrDelete_success_loadLayer(json.resultCode, json.resultMessage);
        }
        , error: as_ajaxUpdateOrDelete_error_loadLayer
    });
}

/**
 * as_updateXXX, as_deleteXXXの成功時処理。
 *
 * @param {number} vResultCode 結果コード
 * @param {string} vResultMessage 結果メッセージ
 */
function as_ajaxUpdateOrDelete_success_loadLayer(vResultCode, vResultMessage) {
    switch (+vResultCode) {
        case CODE_UPDATE_SUCCESSFUL:
        case CODE_DELETE_SUCCESSFUL:
            //レイヤ本体を非表示・メッセージ表示
            $("#detailArea_loadLayer").empty().hide();
            asShowMainMessage_loadLayer(vResultMessage);
            //カレンダー画面・設定対象選択画面 表示
            asStartPaginationCalender_loadMeisai();
            break;
        case CODE_UPDATE_FAILED:
        case CODE_DELETE_FAILED:
            //更新削除 or 削除失敗
            alert(vResultMessage);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage_loadLayer(getAspitMessage(CODE_SQL_TIMEOUT));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            break;
        default:
            //想定外エラー
            as_ajaxUpdateOrDelete_error_loadLayer();
            break;
    }
}

/**
 * as_updateXXX, as_deleteXXXのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_ajaxUpdateOrDelete_error_loadLayer(responseText, textStatus, jqXHR) {
    isModified_layerForm = false;
    //レイヤ本体を非表示・メッセージ表示
    $("#detailArea_loadLayer").empty().hide();
    asShowMainMessage_loadLayer(getAspitMessage(CODE_DB_ERROR));
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region gotoTmrc00用の関数（Tmrc00への画面遷移）

/**
 * gotoTmrc00ボタン押下時処理。
 */
function asOnClick_gotoTmrc00() {
    if (afConfirmForPageClosing()) {
        gotoTmrc00Form.submit();
    }
}

//endregion

//region gotoBackUrl用の関数（遷移元画面遷移）

/**
 * gotoBackUrlボタン押下時処理。
 */
function asOnClick_gotoBackUrl() {
    if (afConfirmForPageClosing()) {
        backToPrePageForm.submit();
    }
}

//endregion
