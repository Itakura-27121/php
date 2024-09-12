/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global confirmForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_GET_VALIDATION_CONFIRM_HAISOU: false */
/*global URL_GET_VALIDATION_CONFIRM_SHIME_TIME: false */
/*global URL_LOAD_CONFIRM: false */
/*global URL_INSERT_HAISOU_COPY: false */
/*global URL_INSERT_SHIME_TIME_COPY: false */
/*global gotoTmf870Form: false */

/**
 * 「配送・締時間設定(複写登録)」画面用JavaScriptファイル
 *
 * @version  Rev 24.7.4   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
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
 * @property {Object} customOnly
 * @property {Object} overwriteWithParent
 */

/**
 * Tmf870遷移用フォームの要素定義
 *
 * @typedef {Object} gotoTmf870Form
 * @property {Object} isCopied
 */

//DateObj
//編集フラグ
let isModified_meisaiForm;
//処理モード
let processMode;
//セレクトボックス用のDeferredインタフェース
let dfd_eigyosho;
let dfd_kigyo;
let dfd_tenpo;
let dfd_haisouPattern;
//定数
//・検索条件
const SEARCH_TYPE_HAISOU = "1";
//・結果タイプ
const RESULT_TYPE_VALID = "0";
const RESULT_TYPE_ERROR_ALERT = "8";
const RESULT_TYPE_ERROR = "9";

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
            case "commandGotoTmf870":
                //画面遷移（コマンドリスト）
                asOnClick_gotoTmf870();
                break;
            case "commandInsert":
                //複写登録（コマンドリスト）
                if ($(confirmForm.searchType).val() === SEARCH_TYPE_HAISOU) {
                    asOnClick_insertHaisouCopy();
                } else {
                    asOnClick_insertShimeTimeCopy();
                }
                break;
            case "commandLoadConfirm":
                //次へ（コマンドリスト）
                // 必須チェック
                if (!afCheck_loadConfirm()) {
                    break;
                }
                if ($(meisaiForm.searchType).val() === SEARCH_TYPE_HAISOU) {
                    as_getValidationConfirmHaisou(aspit.getFormData(meisaiForm, null, null));
                } else {
                    as_getValidationConfirmShimeTime(aspit.getFormData(meisaiForm, null, null));
                }
                break;
            case "commandBack":
                //戻る（コマンドリスト）
                processMode = "back";
                asOnClick_loadMeisai();
                break;
            case "commandCopyCancel":
                //複写中止
                asOnClick_gotoTmf870();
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
                processMode = "search";
                asOnClick_loadMeisai();
                break;
            case "loadMeisai_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.copyFlag").prop("checked", true);
                break;
            case "loadMeisai_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.copyFlag").prop("checked", false);
                break;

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
    //表示制御
    asToggleSearchBlock(true);
    asChangeCustomOnly();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandGotoTmf870").removeClass("display-none");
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
 * 表示条件・個別設定の変更時処理。
 *
 */
function asChangeCustomOnly() {
    $(searchForm.overwriteWithParent).prop("disabled", $(searchForm.customOnly).filter(":checked").val() === "1");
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

    let xForm;
    switch (processMode) {
        case "back":  //戻る
            xForm = confirmForm;
            break;
        case "search":  //検索
            xForm = searchForm;
            break;
    }

    //検索実行
    as_loadMeisai(aspit.getFormData(xForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //・店舗名：必須チェック
    if ($("#tenpo :selected").length === 0) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "店舗名"));
        aspit.setFocus($("#tenpo"));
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
    switch (processMode) {
        case "back":
            //コマンドボタンを非表示
            $("#commandBack").addClass("display-none");
            $("#commandInsert").addClass("display-none");
            //処理フェーズを表示
            $("#registerStepsConfirm").removeClass("setting-step-current");
            //検索開閉ボタンを表示
            $("#actionToggleCriteria").removeClass("display-none");
            break;
        case "search":
            //コマンドボタンを非表示
            $("#commandLoadConfirm").addClass("display-none");
            break;
    }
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
            //コマンドボタンを表示
            $("#commandLoadConfirm").removeClass("display-none");
            if (processMode === "back") {
                //処理フェーズを表示
                $("#registerStepsInput").addClass("setting-step-current");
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

//region loadConfirm用の関数（確認画面）

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afCheck_loadConfirm() {
    //複写対象の選択必須チェック
    if ($("#detailTable_loadMeisai .copyFlag:checked").length === 0) {
        alert("複写対象を1つ以上選択してください");
        return false;
    }
    // チェックOK
    return true;
}

/**
 * 確認画面チェック結果取得処理。(配送設定)
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_getValidationConfirmHaisou(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getValidationConfirmHaisou"
        , url: URL_GET_VALIDATION_CONFIRM_HAISOU
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultType
             * @property {string} resultMessage
             */
            aspit.log("取得データ＝" + JSON.stringify(json), "as_getValidationConfirmHaisou");

            //結果を基にアラート表示
            const xFunc = (vData => {
                return () => asOnClick_loadConfirm(vData);
            })(aspit.getFormData(meisaiForm, null, null));
            as_getValidation_success(json.resultType, json.resultMessage, xFunc);
        }
        , error: as_getValidation_error
    });
}

/**
 * 確認画面チェック結果取得処理。(締時間設定)
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_getValidationConfirmShimeTime(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getValidationConfirmShimeTime"
        , url: URL_GET_VALIDATION_CONFIRM_SHIME_TIME
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultType
             * @property {string} resultMessage
             **/
            aspit.log("取得データ＝" + JSON.stringify(json), "as_getValidationConfirmShimeTime");

            //結果を基にアラート表示
            const xFunc = (vData => {
                return () => asOnClick_loadConfirm(vData);
            })(aspit.getFormData(meisaiForm, null, null));
            as_getValidation_success(json.resultType, json.resultMessage, xFunc);
        }
        , error: as_getValidation_error
    });
}

/**
 * loadConfirmボタン押下時処理。
 */
function asOnClick_loadConfirm(vData) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandLoadConfirm").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    //処理フェーズを非表示
    $("#registerStepsInput").removeClass("setting-step-current");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadConfirm"
        , url: URL_LOAD_CONFIRM
        , data: vData
        , success: as_loadConfirm_success
        , error: as_loadMeisai_error
        , complete: as_loadMeisai_complete
    });
}

/**
 * asOnClick_loadConfirmの成功時処理。
 */
function as_loadConfirm_success() {
    switch ($("#resultCode_loadMeisai").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            //処理フェーズを表示
            $("#registerStepsConfirm").addClass("setting-step-current");
            //コマンドボタンを表示
            $("#commandInsert").removeClass("display-none");
            $("#commandBack").removeClass("display-none");
            //検索開閉ボタンを非表示
            $("#actionToggleCriteria").addClass("display-none");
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

//endregion

//region insertHaisouCopy用の関数（配送複写登録処理）

/**
 * insertHaisouCopyボタン押下時処理。
 */
function asOnClick_insertHaisouCopy() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    //複写登録実行
    as_insertHaisouCopy(aspit.getFormData(confirmForm, null, null));
}

/**
 * 複写登録実行処理。（配送）
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_insertHaisouCopy(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    $("#commandInsert").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_insertHaisouCopy"
        , url: URL_INSERT_HAISOU_COPY
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultCode
             * @property {string} resultMessage
             */
            as_ajaxInsert_success(json.resultCode, json.resultMessage);
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region insertShimeTimeCopy用の関数（締時間複写登録処理）

/**
 * insertShimeTimeCopyボタン押下時処理。
 */
function asOnClick_insertShimeTimeCopy() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    //複写登録実行
    as_insertShimeTimeCopy(aspit.getFormData(confirmForm, null, null));
}

/**
 * 複写登録実行処理。（締時間）
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_insertShimeTimeCopy(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    $("#commandInsert").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_insertShimeTimeCopy"
        , url: URL_INSERT_SHIME_TIME_COPY
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultCode
             * @property {string} resultMessage
             */
            as_ajaxInsert_success(json.resultCode, json.resultMessage);
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region 複写登録時のAjaxレスポンス処理

/**
 * 複写登録成功時処理。
 *
 * @param {number} vResultCode 結果コード
 * @param {string} vResultMessage 結果メッセージ
 */
function as_ajaxInsert_success(vResultCode, vResultMessage) {
    const $commandBack = $("#commandBack");
    switch (+vResultCode) {
        case CODE_INSERT_SUCCESSFUL:
            asSuccess_gotoTmf870();
            break;
        case CODE_INSERT_FAILED:
            //複写登録失敗時
            //コマンドボタンを非表示
            $commandBack.addClass("display-none");
            asShowMainMessage(json.resultMessage);
            break;
        default:
            //想定外エラー
            //コマンドボタンを非表示
            $commandBack.addClass("display-none");
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

//endregion

//region gotoTmf870用の関数（Tmf870への画面遷移）

/**
 * gotoTmf870ボタン押下時処理。
 */
function asOnClick_gotoTmf870() {
    if (!confirm("複写を中止しますが、よろしいですか？")) {
        return;
    }
    if (afConfirmForPageClosing()) {
        gotoTmf870Form.submit();
    }
}

/**
 * 複写登録完了時処理。
 */
function asSuccess_gotoTmf870() {
    gotoTmf870Form.isCopied.value = 1;
    gotoTmf870Form.submit();
}

//endregion

//region Ajaxレスポンス処理
/**
 * as_getValidationXXXの成功時処理。
 *
 * - 結果タイプが処理続行ならば、vFuncの確認画面表示処理を実行する
 * - 結果タイプがエラーならば、エラーメッセージをダイアログ表示し、処理中断
 *
 * @param {string} vType 結果タイプ
 * @param {string} vMessage メッセージ
 * @param {Function} vFunc 更新関数、削除関数
 */
function as_getValidation_success(vType, vMessage, vFunc) {
    switch (vType) {
        case RESULT_TYPE_VALID:
            //確認画面表示処理実行
            if (aspit.isFunction(vFunc)) {
                vFunc();
            }
            break;
        case RESULT_TYPE_ERROR_ALERT:
            alert(vMessage);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            break;
        case RESULT_TYPE_ERROR:
            asShowMainMessage(vMessage);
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
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

