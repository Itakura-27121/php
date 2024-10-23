/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global layerForm_loadLayerHaisou: false */
/*global layerForm_loadLayerShimeTime: false */
/*global gotoTmrc00Form: false */
/*global gotoTmf871Form: false */
/*global gotoTmf880Form: false */

/*global URL_LOAD_MEISAI: false */
/*global URL_GET_VALIDATION_UPDATE_HAISOU: false */
/*global URL_GET_VALIDATION_UPDATE_SHIME_TIME: false */
/*global URL_GET_VALIDATION_DELETE_HAISOU: false */
/*global URL_GET_VALIDATION_DELETE_SHIME_TIME: false */
/*global URL_UPDATE_HAISOU: false */
/*global URL_UPDATE_SHIME_TIME: false */
/*global URL_DELETE_HAISOU: false */
/*global URL_DELETE_SHIME_TIME: false */
/*global URL_LOAD_LAYER_HAISOU: false */
/*global URL_LOAD_LAYER_SHIME_TIME: false */

/*global isCopied: false */

/**
 * 「配送・締時間設定(基本)」画面用JavaScriptファイル
 *
 * @version  Rev 24.7.4   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} customOnly
 * @property {Object} overwriteWithParent
 * @property {Object} activeTenpoOnly
 */

/**
 * 明細フォームの要素定義
 *
 * @typedef {Object} meisaiForm
 * @property {Object} createDateTime
 * @property {Object} searchType
 */

/**
 * 配送設定レイヤフォームの要素定義
 *
 * @typedef {Object} layerForm_loadLayerHaisou
 * @property {Object} shiiresakiCode
 * @property {Object} kigyoCode
 * @property {Object} eigyoshoCode
 * @property {Object} tenpoCode
 * @property {Object} haisouPatternCode
 * @property {Object} targetName
 * @property {Object} juchuType
 */

/**
 * 締時間設定レイヤフォームの要素定義
 *
 * @typedef {Object} layerForm_loadLayerShimeTime
 * @property {Object} shiiresakiCode
 * @property {Object} kigyoCode
 * @property {Object} eigyoshoCode
 * @property {Object} tenpoCode
 * @property {Object} haisouPatternCode
 * @property {Object} targetName
 * @property {Object} juchuType
 */

/**
 * Tmf871遷移用フォームの要素定義
 *
 * @typedef {Object} gotoTmf871Form
 * @property {Object} shiiresakiCode
 * @property {Object} kigyoCode
 * @property {Object} eigyoshoCode
 * @property {Object} tenpoCode
 * @property {Object} haisouPatternCode
 * @property {Object} targetName
 * @property {Object} searchType
 * @property {Object} juchuType
 */

//定数
//・検索条件
const SEARCH_TYPE_HAISOU = "1";
//・表示情報
const JUCHU_TYPE_NORMAL = "1";
//・結果タイプ
const RESULT_TYPE_VALID = "0";
const RESULT_TYPE_CONFIRM = "1";
const RESULT_TYPE_ERROR = "9";

//編集フラグ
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
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandGotoTmrc00":
                //配送確認カレンダ（コマンドリスト）
                asOnClick_gotoTmrc00();
                break;
            case "commandGotoTmf880":
                //配送・締時間設定(臨時)（コマンドリスト）
                asOnClick_gotoTmf880();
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
                asOnClick_loadMeisai();
                break;
            case "loadMeisai_first":
                //明細：ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "first");
                break;
            case "loadMeisai_prev":
                //明細：ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "prev");
                break;
            case "loadMeisai_next":
                //明細：ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "next");
                break;
            case "loadMeisai_last":
                //明細：ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "last");
                break;
            case "actionCopyParent_loadLayerShimeTime":
                //締時間設定レイヤ：上位設定反映
                asOnClick_parentCopyButton_loadLayerShimeTime();
                break;
            case "actionCopyAll_loadLayerShimeTime":
                //締時間設定レイヤ：一括反映
                asOnClick_allCopyButton_loadLayerShimeTime();
                break;
            case "actionReset_loadLayerShimeTime":
                //締時間設定レイヤ：入力リセット
                asInitialize_loadLayerShimeTime(true);
                break;
            case "actionCopy_loadLayerShimeTime":
                //締時間設定レイヤ：複写
                asOnClick_gotoTmf871();
                break;
            case "actionUpdate_loadLayerShimeTime":
                //締時間設定レイヤ：更新
                asOnClick_updateShimeTime();
                break;
            case "actionDelete_loadLayerShimeTime":
                //締時間設定レイヤ：個別設定削除
                asOnClick_deleteShimeTime();
                break;
            case "actionCopyParent_loadLayerHaisou":
                //配送設定レイヤ：上位設定反映
                asOnClick_parentCopyButton_loadLayerHaisou();
                break;
            case "actionCopyAll_loadLayerHaisou":
                //配送設定レイヤ：一括反映
                asOnClick_allCopyButton_loadLayerHaisou();
                break;
            case "actionReset_loadLayerHaisou":
                //配送設定レイヤ：入力リセット
                asInitialize_loadLayerHaisou(true);
                break;
            case "actionCopy_loadLayerHaisou":
                //配送設定レイヤ：複写
                asOnClick_gotoTmf871();
                break;
            case "actionUpdate_loadLayerHaisou":
                //配送設定レイヤ：更新
                asOnClick_updateHaisou();
                break;
            case "actionDelete_loadLayerHaisou":
                //配送設定レイヤ：個別設定削除
                asOnClick_deleteHaisou();
                break;
            default:
                //・class指定でイベント発火
                switch (true) {
                    case this.classList.contains("entry-button"):
                        //個別設定（明細部）
                        asOnClick_entryButton(this);
                        break;
                    case this.classList.contains("modify-button"):
                        //設定修正（明細部）
                        asOnClick_modifyButton(this);
                        break;
                }
        }
        window.setTimeout(() => {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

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
        return {
            fixOnly: xFixOnly,  // preDataValue のみ表示するために必要
            kigyoCode: xKigyoCode,
            preDataValue: xFixOnly ? [{value: "0", text: "基本配送"}] : [],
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
    //変更イベント：表示条件１行目
    $(document).on("change", "#searchForm input[name=customOnly]", asChangeCustomOnly);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", function () {
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit", function () {
        this.prevValue = this.value;
    });

    /*--------------------
     * 締時間設定レイヤイベント割り当て
     */
    //レイヤ部フォーム：編集フラグの有効可
    $(document).on("change", "#detailTable_loadLayerShimeTime input, #detailTable_loadLayerShimeTime select", () => {
        isModified_layerForm = true;
    });

    /*--------------------
     * 配送設定レイヤイベント割り当て
     */
    //変更イベント：リードタイム
    $(document).on("change", "#detailTable_loadLayerHaisou select[name^=leadTime_]", function () {
        asChangeLeadTime($(this).val(), $(this).data("weekday"));
    });

    //レイヤ部フォーム：編集フラグの有効可
    $(document).on("change", "#detailTable_loadLayerHaisou input, #detailTable_loadLayerHaisou select", () => {
        isModified_layerForm = true;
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
    $(searchForm.customOnly).val([aspit.loadCookie("customOnly", 9)]);
    $(searchForm.overwriteWithParent).val([aspit.loadCookie("overwriteWithParent", 0)]);
    $(searchForm.activeTenpoOnly).val([aspit.loadCookie("activeTenpoOnly", 9)]);
    //表示制御
    asToggleSearchBlock(true);
    asChangeCustomOnly();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandGotoTmf880, #commandGotoTmrc00").removeClass("display-none");
        if (isCopied) {
            //TMF871で複写完了から戻ってきたときにメッセージ表示
            asToggleSearchBlock(false);
            asShowMainMessage(`${getAspitMessage(CODE_UPDATE_SUCCESSFUL)}\n\n登録内容を確認するには\n上の「配送確認カレンダ」を押してください。`);
        }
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, `${$(meisaiForm.searchType).val() === SEARCH_TYPE_HAISOU ? "配送" : "締時間"}設定レイヤ`))) {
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
 * 表示条件１行目の変更時処理
 * - "個別設定の登録データのみ表示"選択時、表示条件２行目を非活性にする。
 */
function asChangeCustomOnly() {
    $("input[name=overwriteWithParent]").prop("disabled", ($(searchForm.customOnly).filter(":checked").val() === "1"));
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

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("customOnly", $(searchForm.customOnly).filter(":checked").val());
    aspit.saveCookie("overwriteWithParent", $(searchForm.overwriteWithParent).filter(":checked").val());
    aspit.saveCookie("activeTenpoOnly", $(searchForm.activeTenpoOnly).filter(":checked").val());

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //・店舗名：必須チェック
    if (!aspit.validateSelected($("#tenpo"), "店舗名", [])) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * loadMeisai用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadMeisai(vObj, vPaginatorName) {
    //検索実行
    as_loadMeisai(aspit.getFormData(meisaiForm, null, vPaginatorName));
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
 * as_loadMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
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
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region レイヤ表示用の関数

/**
 * 個別設定ボタン押下時処理。
 *
 * - 検索条件が配送ならば、配送設定レイヤを表示する
 * - 検索条件が締時間ならば、締時間設定レイヤを表示する
 *
 * @param {Object} vObj 対象オブジェクト
 */
function asOnClick_entryButton(vObj) {
    if ($(meisaiForm.searchType).val() === SEARCH_TYPE_HAISOU) {
        asOnClick_loadLayerHaisou(vObj, false);
    } else {
        asOnClick_loadLayerShimeTime(vObj, false);
    }
}

/**
 * 設定修正ボタン押下時処理。
 *
 * - 検索条件が配送ならば、配送設定レイヤを表示する
 * - 検索条件が締時間ならば、締時間設定レイヤを表示する
 *
 * @param {Object} vObj 対象オブジェクト
 */
function asOnClick_modifyButton(vObj) {
    if ($(meisaiForm.searchType).val() === SEARCH_TYPE_HAISOU) {
        asOnClick_loadLayerHaisou(vObj, true);
    } else {
        asOnClick_loadLayerShimeTime(vObj, true);
    }
}

//endregion

//region loadLayerHaisou用の関数（配送設定レイヤ）

/**
 * loadLayerHaisouボタン押下時処理。
 *
 * @param {Object} vObj 対象オブジェクト
 * @param {boolean} vIsModify true：設定修正ボタン、false：個別設定ボタン
 */
function asOnClick_loadLayerHaisou(vObj, vIsModify) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    const xMergeData = [
        {"name": "createDateTime", "value": $(meisaiForm.createDateTime).val()},
        {"name": "rowNumber", "value": $(vObj).data("rowNumber")},
        {"name": "isModifyButton", "value": vIsModify ? 1 : 0}, //1:設定修正, 0:個別設定
        {"name": "juchuType", "value": $(vObj).data("juchuType")},
    ];
    //配送設定レイヤ表示
    as_loadLayerHaisou(aspit.getFormData(null, xMergeData, null));
}

/**
 * 配送設定レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerHaisou(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerHaisou"
        , url: URL_LOAD_LAYER_HAISOU
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerHaisou").val();
            switch (resultCode) {
                case CODE_SUCCESSFUL:
                    //レイヤを初期化して表示
                    aspit.openLayer(xLayerLevel);
                    //初期表示
                    asInitialize_loadLayerHaisou();
                    break;
                case CODE_INSERT_NO_RECORD:
                    alert("基本配送が設定されていないため、\n即受け追加受注の登録更新処理はできません。");
                    break;
                default:
                    asShowMainMessage(getAspitMessage(resultCode));
                    break;
            }
        }
        , error: () => { // Ajaxエラー時処理
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadLayerShimeTime用の関数（締時間設定レイヤ）

/**
 * loadLayerShimeTimeボタン押下時処理。
 *
 * @param {Object} vObj 対象オブジェクト
 * @param {boolean} vIsModify true：設定修正ボタン、false：個別設定ボタン
 */
function asOnClick_loadLayerShimeTime(vObj, vIsModify) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    const xMergeData = [
        {"name": "createDateTime", "value": $(meisaiForm.createDateTime).val()},
        {"name": "rowNumber", "value": $(vObj).data("rowNumber")},
        {"name": "isModifyButton", "value": vIsModify ? 1 : 0}, //1:設定修正, 0:個別設定
        {"name": "juchuType", "value": $(vObj).data("juchuType")},
    ];
    //締時間設定レイヤ表示
    as_loadLayerShimeTime(aspit.getFormData(null, xMergeData, null));
}

/**
 * 締時間設定レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerShimeTime(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerShimeTime"
        , url: URL_LOAD_LAYER_SHIME_TIME
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerShimeTime").val();
            switch (resultCode) {
                case CODE_SUCCESSFUL:
                    //レイヤを初期化して表示
                    aspit.openLayer(xLayerLevel);
                    //初期表示
                    asInitialize_loadLayerShimeTime();
                    break;
                case CODE_INSERT_NO_RECORD:
                    alert("基本配送が設定されていないため、\n即受け追加受注の登録更新処理はできません。");
                    break;
                default:
                    asShowMainMessage(getAspitMessage(resultCode));
                    break;
            }
        }
        , error: () => { // Ajaxエラー時処理
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region レイヤ用の初期処理・押下処理・変更処理

/**
 * 配送設定レイヤ：表示初期処理。
 *
 * @param vResetFlg リセット時のみtrue
 */
function asInitialize_loadLayerHaisou(vResetFlg) {
    if (vResetFlg) {
        //フォームコンポーネントの初期化
        layerForm_loadLayerHaisou.reset();
    }
    for (let i = 1; i <= 7; i++) {
        asChangeLeadTime($(`#leadTime_${i}`).val(), i);
    }
}

/**
 * 締時間設定レイヤ：表示初期処理。
 *
 * @param vResetFlg リセット時のみtrue
 */
function asInitialize_loadLayerShimeTime(vResetFlg) {
    if (vResetFlg) {
        //フォームコンポーネントの初期化
        layerForm_loadLayerShimeTime.reset();
    }
}

/**
 * 締時間設定レイヤ：上位設定反映ボタン押下時処理。
 */
function asOnClick_parentCopyButton_loadLayerShimeTime() {
    //・締時間
    for (let i = 1; i <= 7; i++) {
        $(`#shimeTime_${i}`).val($(`#parentShimeTime_${i}`).val());
    }

    isModified_layerForm = true;
}

/**
 * 配送設定レイヤ：上位設定反映ボタン押下時処理。
 */
function asOnClick_parentCopyButton_loadLayerHaisou() {
    //・リードタイム
    for (let i = 1; i <= 7; i++) {
        const xLeadTime = $(`#parentLeadTime_${i}`).val();
        $(`#leadTime_${i}`).val(xLeadTime);
        asChangeLeadTime(xLeadTime, i);
    }
    //・ピッキング日
    for (let i = 1; i <= 7; i++) {
        $(`#picking_${i}`).val($(`#parentPicking_${i}`).val());
    }
    //通常受注の場合
    if ($(layerForm_loadLayerHaisou.juchuType).val() === JUCHU_TYPE_NORMAL) {
        //・特殊休日設定
        //一旦すべてチェックOFF
        $("input[name^=specialHoliday_]").prop("checked", false);
        //2文字ずつに分割し、1文字目を「第何曜日」、2文字目を「曜日」として解釈し、該当のチェックボックスを選択状態にする
        const xHolidays = $("#parentSpecialHoliday").val().match(/.{2}/g);
        if (xHolidays) {
            xHolidays.forEach((value) => {
                $(`input[name=specialHoliday_${value.split("")[0]}_${value.split("")[1]}]`).prop("checked", true);
            });
        }
        //・祝祭日休業設定
        $("input[name=publicHoliday]").val([$("#parentPublicHoliday").val()]);
    }

    isModified_layerForm = true;
}

/**
 * 締時間設定レイヤ：一括反映ボタン押下時処理。
 */
function asOnClick_allCopyButton_loadLayerShimeTime() {
    const $shimeTimeSource = $("#shimeTimeSource");
    //・締時間：必須チェック
    if (!aspit.validateSelected($shimeTimeSource, "締時間", [""])) {
        return false;
    }
    //・締時間：一括反映
    $("select[name^=shimeTime_]").each(function () {
        $(this).val($shimeTimeSource.val());
    });

    isModified_layerForm = true;
}

/**
 * 配送設定レイヤ：一括反映ボタン押下時処理。
 */
function asOnClick_allCopyButton_loadLayerHaisou() {
    const $leadTimeSource = $("#leadTimeSource");
    const $pickingSource = $("#pickingSource");
    const xIsSelectedLeadTime = aspit.isSelected($leadTimeSource, ["-1"]);
    const xIsSelectedPicking = aspit.isSelected($pickingSource, ["-1"]);

    //・リードタイムまたはピッキング日：必須チェック
    if (!xIsSelectedLeadTime && !xIsSelectedPicking) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "リードタイムまたはピッキング日"));
        aspit.setFocus($leadTimeSource);
        return false;
    }
    //・リードタイム：一括反映
    if (xIsSelectedLeadTime) {
        for (let i = 1; i <= 7; i++) {
            $(`#leadTime_${i}`).val($leadTimeSource.val());
            asChangeLeadTime($leadTimeSource.val(), i);
        }
    }
    //・ピッキング日：一括反映
    if (xIsSelectedPicking) {
        $("select[name^=picking_]").each(function () {
            if ($(this).is(":visible")) {
                $(this).val($pickingSource.val());
            }
        });
    }

    isModified_layerForm = true;
}

/**
 * リードタイム変更時処理。
 *
 * - 締時間の表示制御を行う。
 * - ピッキング日の表示制御を行う。締時間が設定されてない場合、非表示にする。
 *
 * @param {number} vLeadTime リードタイム選択値
 * @param {number} vWeekday 曜日(1:日～7:土）
 */
function asChangeLeadTime(vLeadTime, vWeekday) {
    const $shimeTime = $(`#shimeTimeText_${vWeekday}`);
    const $picking = $(`#picking_${vWeekday}`);
    if (+vLeadTime === -1) {
        $shimeTime.text("");
        $picking.val(-1);
        $picking.addClass("display-none");
    } else {
        //リードタイム選択値が示す曜日の締時間を表示
        const xShimeTime = $(`#shimeTime_${((vWeekday - 1 - vLeadTime % 7 + 7) % 7) + 1}`).val().trim();
        $shimeTime.text(xShimeTime);
        if (xShimeTime === "") {
            $picking.val(-1);
            $picking.addClass("display-none");
        } else {
            $picking.removeClass("display-none");
        }
    }
}

//endregion

//region updateHaisou用の関数（配送更新処理）

/**
 * 配送設定レイヤ：更新ボタン押下時処理。
 */
function asOnClick_updateHaisou() {
    //入力内容を検証する
    if (!afValidate_updateHaisou()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    //一番上にスクロールさせる
    aspit.scrollTop();

    //更新前チェック結果取得 -> 更新処理
    as_getValidationUpdateHaisou(aspit.getFormData(layerForm_loadLayerHaisou, null, null));
}

/**
 * 配送設定レイヤ：更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateHaisou() {
    //・リードタイム：必須チェック
    const $leadTimes = $("select[name^=leadTime_]");
    if ($leadTimes.toArray().every(select => +$(select).val() === -1)) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "リードタイム受注曜日"));
        aspit.setFocus($leadTimes[0]);
        return false;
    }
    //・リードタイム：先付設定チェック
    //各リードタイムの値が前の有効なリードタイム(xPrevValue)よりも大きくなっている場合エラー
    //最初(xFirstValidIndex)の有効なリードタイムが全体の範囲(7日間)を超えている場合エラー
    /**
     * 先付設定チェックのアラート表示
     * @param {Object} $obj 対象オブジェクト
     */
    const xShowLeadTimeError = ($obj) => {
        alert("リードタイム受注曜日を正しく設定してください");
        aspit.setFocus($obj);
    };
    let xPrevValue = Infinity;
    let xFirstValidIndex;
    for (let i = 1; i <= 7; i++) {
        const $leadTime = $(`#leadTime_${i}`);
        const xLeadTime = +$leadTime.val();
        if (xLeadTime > -1) {
            if (xLeadTime - xPrevValue > i - 1) {
                xShowLeadTimeError($leadTime);
                //チェックNG
                return false;
            }
            if (xPrevValue === Infinity) {
                xFirstValidIndex = i;
            }
            xPrevValue = xLeadTime - (i - 1);
        }
    }
    const $leadTime = $(`#leadTime_${xFirstValidIndex}`);
    if (+$leadTime.val() - xPrevValue > 7 + (xFirstValidIndex - 1)) {
        xShowLeadTimeError($leadTime);
        //チェックNG
        return false;
    }
    //・締時間：必須チェック
    for (let i = 1; i <= 7; i++) {
        const $leadTime = $(`#leadTime_${i}`);
        if (+$leadTime.val() > -1 && $(`#shimeTimeText_${i}`).text().trim() === "") {
            alert("締時間が未設定です。\n「検索条件を開く」を押し、「検索条件」を「締時間」に変更後、検索実行してから締時間の設定を行ってください。");
            aspit.setFocus($leadTime);
            return false;
        }
    }
    //通常受注の場合
    if ($(layerForm_loadLayerHaisou.juchuType).val() === JUCHU_TYPE_NORMAL) {
        //・特殊休日設定：選択チェック
        if ($("input[name^=specialHoliday_]").toArray().every(checkbox => $(checkbox).prop("checked"))) {
            alert("特殊休日設定を全てチェックすることは出来ません。");
            return false;
        }
    }
    //チェックOK
    return true;
}

/**
 * 配送設定レイヤ：更新前チェック結果取得処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_getValidationUpdateHaisou(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getValidationUpdateHaisou"
        , url: URL_GET_VALIDATION_UPDATE_HAISOU
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {Object} resultData
             */
            aspit.log("取得データ＝" + JSON.stringify(json), "as_getValidationUpdateHaisou");

            //結果を基にアラート表示
            const xFunc = (vData => {
                return () => as_updateHaisou(vData);
            })(aspit.getFormData(layerForm_loadLayerHaisou, null, null));
            as_getValidation_success(json.resultData, xFunc);
        }
        , error: as_getValidation_error
    });
}

/**
 * 配送設定レイヤ：更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateHaisou(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateHaisou"
        , url: URL_UPDATE_HAISOU
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {number} resultCode
             * @property {string} resultMessage
             */
            //TODO 受取値を $resultData['resultCode','resultMessage','errorWeekday'] に変更
            as_ajaxUpdateOrDelete_success(json.resultCode, json.resultMessage);
        }
        , error: as_ajaxUpdateOrDelete_error
        , complete: as_ajaxUpdateOrDelete_complete
    });
}

//endregion

//region updateShimeTime用の関数（締時間更新処理）

/**
 * 締時間設定レイヤ：更新ボタン押下時処理。
 */
function asOnClick_updateShimeTime() {
    //入力内容を検証する
    if (!afValidate_updateShimeTime()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    //一番上にスクロールさせる
    aspit.scrollTop();

    //更新前チェック結果取得 -> 更新処理
    as_getValidationUpdateShimeTime(aspit.getFormData(layerForm_loadLayerShimeTime, null, null));
}

/**
 * 締時間設定レイヤ：更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateShimeTime() {
    //・締時間：必須チェック
    const $shimeTimes = $("select[name^=shimeTime_]");
    if ($shimeTimes.toArray().every(select => $(select).val() === "")) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "締時間"));
        aspit.setFocus($shimeTimes[0]);
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 締時間設定レイヤ：更新前チェック結果取得処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_getValidationUpdateShimeTime(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getValidationUpdateShimeTime"
        , url: URL_GET_VALIDATION_UPDATE_SHIME_TIME
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {Object} resultData
             */
            aspit.log("取得データ＝" + JSON.stringify(json), "as_getValidationUpdateShimeTime");

            //結果を基にアラート表示
            const xFunc = (vData => {
                return () => as_updateShimeTime(vData);
            })(aspit.getFormData(layerForm_loadLayerShimeTime, null, null));
            as_getValidation_success(json.resultData, xFunc);
        }
        , error: as_getValidation_error
    });
}

/**
 * 締時間設定レイヤ：更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateShimeTime(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateShimeTime"
        , url: URL_UPDATE_SHIME_TIME
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {number} resultCode
             * @property {string} resultMessage
             */
            //TODO 受取値を $resultData['resultCode','resultMessage','errorWeekday'] に変更
            as_ajaxUpdateOrDelete_success(json.resultCode, json.resultMessage);
        }
        , error: as_ajaxUpdateOrDelete_error
        , complete: as_ajaxUpdateOrDelete_complete
    });
}

//endregion

//region deleteHaisou用の関数（配送削除処理）

/**
 * 配送設定レイヤ：個別設定削除ボタン押下時処理。
 */
function asOnClick_deleteHaisou() {
    //一番上にスクロールさせる
    aspit.scrollTop();

    //削除前チェック結果取得 -> 削除処理
    as_getValidationDeleteHaisou(aspit.getFormData(layerForm_loadLayerHaisou, null, null));
}

/**
 * 配送設定レイヤ：削除前チェック結果取得処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_getValidationDeleteHaisou(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getValidationDeleteHaisou"
        , url: URL_GET_VALIDATION_DELETE_HAISOU
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {Object} resultData
             */
            aspit.log("取得データ＝" + JSON.stringify(json), "as_getValidationDeleteHaisou");

            //結果を基にアラート表示
            const xFunc = (vData => {
                return () => as_deleteHaisou(vData);
            })(aspit.getFormData(layerForm_loadLayerHaisou, null, null));
            as_getValidation_success(json.resultData, xFunc);
        }
        , error: as_getValidation_error
    });
}

/**
 * 配送設定レイヤ：削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteHaisou(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteHaisou"
        , url: URL_DELETE_HAISOU
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {number} resultCode
             * @property {string} resultMessage
             */
            //TODO 受取値を $resultData['resultCode','resultMessage','errorWeekday'] に変更
            as_ajaxUpdateOrDelete_success(json.resultCode, json.resultMessage);
        }
        , error: as_ajaxUpdateOrDelete_error
        , complete: as_ajaxUpdateOrDelete_complete
    });
}

//endregion

//region deleteShimeTime用の関数（締時間削除処理）

/**
 * 締時間設定レイヤ：個別設定削除ボタン押下時処理。
 */
function asOnClick_deleteShimeTime() {
    //一番上にスクロールさせる
    aspit.scrollTop();

    //削除前チェック結果取得 -> 削除処理
    as_getValidationDeleteShimeTime(aspit.getFormData(layerForm_loadLayerShimeTime, null, null));
}

/**
 * 締時間設定レイヤ：削除前チェック結果取得処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_getValidationDeleteShimeTime(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getValidationDeleteShimeTime"
        , url: URL_GET_VALIDATION_DELETE_SHIME_TIME
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {Object} resultData
             */
            aspit.log("取得データ＝" + JSON.stringify(json), "as_getValidationDeleteShimeTime");

            //結果を基にアラート表示
            const xFunc = (vData => {
                return () => as_deleteShimeTime(vData);
            })(aspit.getFormData(layerForm_loadLayerShimeTime, null, null));
            as_getValidation_success(json.resultData, xFunc);
        }
        , error: as_getValidation_error
    });
}

/**
 * 締時間設定レイヤ：削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteShimeTime(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteShimeTime"
        , url: URL_DELETE_SHIME_TIME
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {number} resultCode
             * @property {string} resultMessage
             */
            //TODO 受取値を $resultData['resultCode','resultMessage','errorWeekday'] に変更
            as_ajaxUpdateOrDelete_success(json.resultCode, json.resultMessage);
        }
        , error: as_ajaxUpdateOrDelete_error
        , complete: as_ajaxUpdateOrDelete_complete
    });
}

//endregion

//region レイヤ用のAjaxレスポンス処理
/**
 * as_getValidationXXXの成功時処理。
 *
 * - 結果タイプが処理続行ならば、vFuncの更新または削除処理を実行する
 * - 結果タイプが確認ならば、一度確認ダイアログを表示し、OKの場合にvFuncの更新または削除処理を実行する（キャンセル時は中断）
 * - 結果タイプがエラーならば、エラーメッセージをダイアログ表示し、処理中断
 *
 * @param {Object} vResultData チェック結果オブジェクト [resultType, message, errorWeekday]
 * @param {Function} vFunc 更新関数、削除関数
 */
function as_getValidation_success(vResultData, vFunc) {
    switch (vResultData["resultType"]) {
        case RESULT_TYPE_VALID:
            isModified_layerForm = false;

            //更新実行 or 削除実行
            if (aspit.isFunction(vFunc)) {
                vFunc();
            }
            break;
        case RESULT_TYPE_CONFIRM:
            if (!confirm(vResultData["message"])) {
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
                return;
            }

            isModified_layerForm = false;

            //更新実行 or 削除実行
            if (aspit.isFunction(vFunc)) {
                vFunc();
            }
            break;
        case RESULT_TYPE_ERROR:
            //アラート表示
            alert(vResultData["message"]);
            //指定がある場合、フォーカスする
            if (vResultData["errorWeekday"] > 0) {
                //TODO リードタイムか締時間の分岐は要検討
                if ($(meisaiForm.searchType).val() === SEARCH_TYPE_HAISOU) {
                    aspit.setFocus($(`#leadTime_${vResultData["errorWeekday"]}`));
                } else {
                    aspit.setFocus($(`#shimeTime_${vResultData["errorWeekday"]}`));
                }
            }
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            break;
        default:
            //想定外エラー
            as_getValidation_error();
            break;
    }
}

/**
 * as_getValidationXXXのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_getValidation_error(responseText, textStatus, jqXHR) {
    isModified_layerForm = false;
    //レイヤを閉じる
    aspit.closeLayer(1);
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//region レイヤ用のAjaxレスポンス処理
/**
 * as_updateXXX, as_deleteXXXの成功時処理。
 *
 * TODO 受取値を $resultData['resultCode','resultMessage','errorWeekday'] に変更
 *
 * @param {number} vResultCode 結果コード
 * @param {string} vResultMessage 結果メッセージ
 */
function as_ajaxUpdateOrDelete_success(vResultCode, vResultMessage) {
    switch (+vResultCode) {
        case CODE_UPDATE_SUCCESSFUL:
        case CODE_DELETE_SUCCESSFUL:
            if ($(meisaiForm.searchType).val() === SEARCH_TYPE_HAISOU) {
                //・配送設定レイヤ
                //メッセージ表示
                $("#messageText_loadLayerHaisou").html(aspit.lfToBr(vResultMessage));
                $("#messageContainer_loadLayerHaisou").removeClass("display-none");
                //レイヤ本体を非表示
                $("#detailArea_loadLayerHaisou").empty().hide();
            } else {
                //・締時間設定レイヤ
                //メッセージ表示
                $("#messageText_loadLayerShimeTime").html(aspit.lfToBr(vResultMessage));
                $("#messageContainer_loadLayerShimeTime").removeClass("display-none");
                //レイヤ本体を非表示
                $("#detailArea_loadLayerShimeTime").empty().hide();
            }

            //明細を描画更新する
            const xMergeData = [
                {"name": "createDateTime", "value": ""}, //作成日時をリセットしてワークを再登録させる
                {"name": "pageLimit", "value": $(meisaiForm.limit).val()}, //明細部の表示件数で上書き
            ];
            as_loadMeisai(aspit.getFormData(meisaiForm, xMergeData, null));
            break;
        case CODE_UPDATE_FAILED:
        case CODE_DELETE_FAILED:
            //更新削除 or 削除失敗
            alert(vResultMessage);
            //指定がある場合、フォーカスする
            if (vResultData["errorWeekday"] > 0) {
                //TODO リードタイムか締時間の分岐は要検討
                if ($(meisaiForm.searchType).val() === SEARCH_TYPE_HAISOU) {
                    aspit.setFocus($(`#leadTime_${vResultData["errorWeekday"]}`));
                } else {
                    aspit.setFocus($(`#shimeTime_${vResultData["errorWeekday"]}`));
                }
            }
            break;
        default:
            //想定外エラー
            as_ajaxUpdateOrDelete_error();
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
function as_ajaxUpdateOrDelete_error(responseText, textStatus, jqXHR) {
    isModified_layerForm = false;
    //レイヤを閉じる
    aspit.closeLayer(1);
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_ajaxUpdateOrDelete_complete(responseText, textStatus, jqXHR) {
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region gotoTmrc00用の関数（Tmrc00への画面遷移）

/**
 * 「配送確認カレンダ」コマンドボタン押下時処理。
 */
function asOnClick_gotoTmrc00() {
    if (afConfirmForPageClosing()) {
        gotoTmrc00Form.submit();
    }
}

//endregion

//region gotoTmf871用の関数（Tmf871への画面遷移）

/**
 * 「複写」ボタン押下時処理。
 */
function asOnClick_gotoTmf871() {
    if (afConfirmCloseLayer(1)) {
        //表示中のレイヤが配送設定か締時間設定で参照フォームを切り替える
        const xForm = $(meisaiForm.searchType).val() === SEARCH_TYPE_HAISOU ? layerForm_loadLayerHaisou : layerForm_loadLayerShimeTime;
        gotoTmf871Form.shiiresakiCode.value = xForm.shiiresakiCode.value;
        gotoTmf871Form.kigyoCode.value = xForm.kigyoCode.value;
        gotoTmf871Form.eigyoshoCode.value = xForm.eigyoshoCode.value;
        gotoTmf871Form.tenpoCode.value = xForm.tenpoCode.value;
        gotoTmf871Form.haisouPatternCode.value = xForm.haisouPatternCode.value;
        gotoTmf871Form.targetName.value = xForm.targetName.value;
        gotoTmf871Form.juchuType.value = xForm.juchuType.value;
        gotoTmf871Form.searchType.value = meisaiForm.searchType.value;
        //遷移
        gotoTmf871Form.submit();
    }
}

//endregion

//region gotoTmf880用の関数（Tmf880への画面遷移）

/**
 * 「配送・締時間設定(臨時)」コマンドボタン押下時処理。
 */
function asOnClick_gotoTmf880() {
    if (afConfirmForPageClosing()) {
        gotoTmf880Form.submit();
    }
}

//endregion
