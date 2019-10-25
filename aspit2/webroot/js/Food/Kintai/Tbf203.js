/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_APPLY_KUBUN_SETTING: false */
/*global URL_LOAD_LAYER_APPLY_KUBUN_SETTING: false */
/*global URL_UPDATE: false */
/*global URL_DELETE: false */
/*global FC_MODE: false */
/*global TENPO_LOGON: false */
/*global IS_POPUP: false */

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

/**
 * 「勤怠データ適用区分設定」画面用JavaScriptファイル
 *
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */

//DateObj
//編集フラグ
var isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース

//画面遷移用URL文字列
var urlString = FC_MODE === 0 ? "" : "?fcmode=" + FC_MODE;
if (IS_POPUP) {
    urlString += urlString === "" ? "?popup=1" : "&popup=1";
}

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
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
            case "commandToggleCriteria":
                //条件表示（コマンドリスト）
                asToggleSearchBlock(true);
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                if (aspit.isSmartphone()) {
                    asToggleSearchBlock(false);
                } else {
                    asToggleSearchBlock();
                }
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "meisai_first":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "first");
                break;
            case "meisai_prev":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "prev");
                break;
            case "meisai_next":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "next");
                break;
            case "meisai_last":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "last");
                break;
            case "meisai_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.deleteFlag").prop("checked", true);
                break;
            case "meisai_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.deleteFlag").prop("checked", false);
                break;
            case "commandSearchCondition":
                //条件設定（コマンドリスト）
                asOpenTBF200();
                break;
            case "commandPattern":
                //パターン設定（コマンドリスト）
                asOpenTBF201();
                break;
            case "commandConvert":
                //変換表設定（コマンドリスト）
                asOpenTBF202();
                break;
            case "commandApplyKubun":
                //適用区分設定（コマンドリスト）
                asOpenTBF203();
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClickSearchExecute();
                break;
            case "update_loadLayerApplyKubunSetting":
                //更新（コマンドリスト）
                asOnClickUpdateData();
                break;
            case "delete_loadLayerApplyKubunSetting":
                //削除（コマンドリスト）
                asOnClickDeleteData();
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
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#meisai_page, #meisai_limit", function () {
        asStartMeisaiPagination(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#meisai_page, #meisai_limit", function () {
        this.prevValue = this.value;
    });
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#detailTable_loadLayerApplyKubunSetting input, #detailTable_loadLayerApplyKubunSetting select", function () {
        isModified_meisaiForm = true;
    });

    //リンク押下時処理
    $(document).on("click", "span.link-text", function () {
        //店舗CD取得
        var xTenpoCode = $(this).parent().parent().find("input.hidTenpoCode").val();
        asPreOpenApplyKubunSettingLayer(xTenpoCode);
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
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }
    //表示制御
    if(TENPO_LOGON){
        asPreOpenApplyKubunSettingLayer(TENPO_CODE);
    }else{
        //クッキー値の適用
        $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
        $("#settingmethod-" + aspit.loadCookie("settingMethod", 3)).prop("checked", true);
        asToggleSearchBlock(true);
        //セレクトボックス初期化処理
        aspit.closeLoadingWait();
    }

}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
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
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
    }
    //編集ﾌﾗｸﾞ初期化
    isModified_meisaiForm = false;
    return true;
}

//----- 以下、画面固有関数

/**
 * 検索実行ボタン押下時処理。
 *
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asOnClickSearchExecute() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidateSearchForm()) {
        return;
    }

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("settingMethod", $("input[name=settingMethod]:checked").val());

    //検索実行
    asSearchMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 明細部のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asStartMeisaiPagination(vObj, vPaginatorName) {
    var xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisaiForm()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
        }
        return;
    }
    //検索実行
    asSearchMeisai(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function afValidateSearchForm() {

    //コード：半角変換・コードチェック(最大4桁)・大小比較チェック
    var $codeFrom = $(searchForm.codeFrom);
    var $codeTo = $(searchForm.codeTo);
    aspit.modifyZenkakuToHankaku($codeFrom);
    aspit.modifyZenkakuToHankaku($codeTo);
    if (!aspit.validateNumericCode1($codeFrom, "店舗コード(開始)", 4)) {
        return false;
    }
    if (!aspit.validateNumericCode1($codeTo, "店舗コード(終了)", 4)) {
        return false;
    }
    if (!aspit.validateCompareNumeric($codeFrom, $codeTo, "店舗コード")) {
        return false;
    }
    //名称：全角文字数チェック(30)
    var $name = $("#tenpoName");
    if (!aspit.validateMaxLength($name, "店舗名", 30)) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function afValidateMeisaiForm() {

    //適用区分1
    var $applyKubun1 = $("#applyKubun1");
    if ($applyKubun1.val() === "-1"){
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "適用区分1"));
        aspit.setFocus($applyKubun1);
        return false;
    }

    //チェックOK
    return true;
}


/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asSearchMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "asSearchMeisai"
        , url: URL_LOAD_APPLY_KUBUN_SETTING
        , data: vData
        , success: asSearchMeisai_success
        , error: asSearchMeisai_error
        , complete: asSearchMeisai_complete
    });
}

/**
 * asSearchMeisaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asSearchMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Div・コマンドボタンを表示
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
 * asSearchMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asSearchMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * asSearchMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asSearchMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock(vFlg) {
    if (aspit.isSmartphone()) {
        $("#criteriaArea, #requestAdditionContainer").toggle(vFlg);
        $("#commandToggleCriteria").toggleClass("display-none", vFlg);
        if (vFlg) {
            aspit.scrollTop();
        }
    } else {
        aspit.toggleSearchBlock(vFlg);
    }
}

/**
 * 更新ボタン押下時処理。
 *
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asOnClickUpdateData() {
    asHideMainMessage_loadLayerApplyKubun();

    //入力検索条件を検証する
    if (!afValidateMeisaiForm()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    asUpdateData(aspit.getFormData(insertForm, null, null));
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asUpdateData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#insertForm").empty().hide();
    $("#delete_loadLayerApplyKubunSetting").addClass("display-none");
    $("#update_loadLayerApplyKubunSetting").addClass("display-none");
    asHideMainMessage_loadLayerApplyKubun();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateData"
        , url: URL_UPDATE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage_loadLayerApplyKubun(json.resultMessage);
            if(!TENPO_LOGON){
                $("#meisai_limit").trigger("change");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerApplyKubun(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            if(!TENPO_LOGON){
                asToggleSearchBlock(false);
            }
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 削除ボタン押下時処理。
 *
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asOnClickDeleteData() {
    asHideMainMessage_loadLayerApplyKubun();

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    asDeleteData(aspit.getFormData(insertForm, null, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asDeleteData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#insertForm").empty().hide();
    $("#delete_loadLayerApplyKubunSetting").addClass("display-none");
    $("#update_loadLayerApplyKubunSetting").addClass("display-none");
    asHideMainMessage_loadLayerApplyKubun();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asDeleteData"
        , url: URL_DELETE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage_loadLayerApplyKubun(json.resultMessage);
            if(!TENPO_LOGON){
                $("#meisai_limit").trigger("change");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerApplyKubun(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * レイヤ表示前処理。
 *
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asPreOpenApplyKubunSettingLayer(vTenpoCode){
    //一番上にスクロールさせる
    aspit.scrollTop();

    var xMergeData = [];
    xMergeData.push({"name": "tenpoCode", "value": vTenpoCode});
    asOpenApplyKubunSettingLayer(aspit.getFormData(null, xMergeData, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asOpenApplyKubunSettingLayer(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    isModified_meisaiForm = false;
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asOpenApplyKubunSettingLayer"
        , url: URL_LOAD_LAYER_APPLY_KUBUN_SETTING
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            switch ($("#resultCode_loadLayerApplyKubunSetting").val() - 0) {
                case CODE_SUCCESSFUL:
                    break;
                case CODE_NO_RECORD:
                    asShowMainMessage_loadLayerApplyKubun(getAspitMessage(CODE_NO_RECORD));
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowMainMessage_loadLayerApplyKubun(getAspitMessage(CODE_SQL_TIMEOUT));
                    break;
                default: //CODE_DB_ERROR
                    asShowMainMessage_loadLayerApplyKubun(getAspitMessage(CODE_DB_ERROR));
                    break;
            }
            aspit.openLayer(xLayerLevel);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asShowMainMessage_loadLayerApplyKubun(vMessage) {
    $("#loadLayerApplyKubunSettingMessageText").html(aspit.lfToBr(vMessage));
    $("#loadLayerApplyKubunSettingMessageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asHideMainMessage_loadLayerApplyKubun() {
    $("#loadLayerApplyKubunSettingMessageText").empty();
    $("#loadLayerApplyKubunSettingMessageContainer").addClass("display-none");
}


//endregion

//region 画面遷移用の関数

/**
 * 条件設定ボタン押下時処理。
 *
 */
function asOpenTBF200() {
    searchForm.action = "../kintai/tbf200" + urlString;
    searchForm.submit();
}

/**
 * パターン設定ボタン押下時処理。
 *
 */
function asOpenTBF201() {
    searchForm.action = "../kintai/tbf201" + urlString;
    searchForm.submit();
}

/**
 * 変換表設定ボタン押下時処理。
 *
 */
function asOpenTBF202() {
    searchForm.action = "../kintai/tbf202" + urlString;
    searchForm.submit();
}

/**
 * 適用区分設定ボタン押下時処理。
 *
 */
function asOpenTBF203() {
    searchForm.action = "../kintai/tbf203" + urlString;
    searchForm.submit();
}

//endregion