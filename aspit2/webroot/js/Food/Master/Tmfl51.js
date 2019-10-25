/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global URL_LOAD_SHONINTANTO_LAYER: false */
/*global URL_UPDATE: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_DELETE: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} userName_honbuName
 * @typedef {Object} meisaiForm
 * userName_honbuName
 */

/**
 * 「食材承認担当登録」画面用JavaScriptファイル
 *
 * @version Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */

//編集フラグ
var isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース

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
            case "commandUpdate":
                //更新（コマンドリスト）
                asOnClick_update();
                break;
            case "commandToggleCriteria":
                //条件表示（コマンドリスト）
                asToggleSearchBlock(true);
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClickSearchExecute();
                break;
            case "commandDelete":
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
     * イベントのアクション割り当て
     */
    //クリアボタン・押下時処理
    $("#actionClear").on("click", function () {
        if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
            searchForm.reset();
        }
    });
    //関連付けユーザ情報検索ヘッダ部押下処理
    $("#search_user_header").on("click", function () {
        //検索条件の開閉（抽出条件コンテンツ）
        if (aspit.isSmartphone()) {
            asToggleSearchBlock(false);
        } else {
            asToggleSearchBlock();
        }
    });

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部フォーム：「有」リンク押下時
    $(document).on("click", "#detailTable_loadMeisai span.shonintanto-relation", function () {
        asOnClick_loadShonintantoLayer($(this).prop("id"));
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input, #meisaiForm select", function () {
        isModified_meisaiForm = true;
    });

    //明細ヘッダ固定
    $(window).scroll(function () {
        var $detailTable = $("#detailTable_loadMeisai");
        if ($detailTable.length) {
            var detailTableTop = $detailTable.offset().top - 90;
            var offsetWidth = jQuery(window).scrollLeft();
            if (jQuery(window).scrollTop() > detailTableTop) {
                $("#detailHeaderContainer").css({"left": -offsetWidth}).show();
            } else {
                $("#detailHeaderContainer").hide();
            }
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
    //セレクトボックス初期化処理
    aspit.closeLoadingWait();
    //検索（要求部その他）
    asOnClickSearchExecute();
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "食材承認担当登録"))) {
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

//region index用の関数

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
        asToggleTargetBlock($(".search-group-content"), vFlg);
    }
}

/**
 * ブロックの表示切替処理。
 *
 * aspit.toggleTargetBlock($target, buttonName, $buttonText, $buttonSymbol, vFlg)
 *
 * @param {object} $target
 * @param {*}      [vFlg]  true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleTargetBlock($target, vFlg) {
    var xSwitch;
    if (typeof vFlg === "boolean") {
        xSwitch = vFlg;
    } else {
        xSwitch = ($target.css("display") !== "block");
    }
    //検索部の表示を切り替え
    $target.toggle(xSwitch);
    //ボタン部分を切り替え
    if (xSwitch) {
        $("#user_search_on").show();
        $("#user_search_off").hide();
    } else if (!xSwitch) {
        $("#user_search_on").hide();
        $("#user_search_off").show();
    }
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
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
 * メッセージ表示ブロック(レイヤー)に指定メッセージを表示する。
 */
function asShowLayerMessage() {
    $("#view03MessageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロック(レイヤー)を非表示にする。
 */
function asHideLayerMessage() {
    $("#view03MessageText").empty();
    $("#view03MessageContainer").addClass("display-none");
}

//endregion

//region loadMeisai用の関数

/**
 * 検索実行ボタン押下時処理。
 */
function asOnClickSearchExecute() {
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
    //ユーザID：英数字と一部の記号チェック
    var $userId = $(searchForm.userId);
    if (!aspit.validateStringCode($userId, "ユーザID", 8)) {
        return false;
    }
    //ユーザ名/本部名：最大長チェック
    var $userName = $(searchForm.userName_honbuName);
    if (!aspit.validateMaxLength($userName, "本部名/ユーザ名", 50)) {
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
            //コマンドボタンの表示制御
            $("#commandDelete,#commandUpdate").removeClass("display-none");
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

//region loadShonintantoLayer用の関数

/**
 * loadShonintantoLayer「有」リンク押下時処理。
 * @param vId relationLink + クリックした行番号
 */
function asOnClick_loadShonintantoLayer(vId) {
    asHideLayerMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    var xId = vId.replace("relationLink", "");
    var xMergeData = [
        {"name": "userId", "value": $("#relationUserId" + xId).val()}
    ];

    //検索実行
    as_loadShonintantoLayer(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadShonintantoLayer(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#load_shonintanto_layerMeisai").empty().hide();
    asHideLayerMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadShonintantoLayer"
        , url: URL_LOAD_SHONINTANTO_LAYER
        , data: vData
        , success: as_loadShonintantoLayer_success
        , error: as_loadShonintantoLayer_error
        , complete: as_loadShonintantoLayer_complete
    });
}

/**
 * as_loadShonintantoLayerの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadShonintantoLayer_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadShonintantoLayer").val() - 0) {
        case CODE_SUCCESSFUL:
            asHideLayerMessage();
            $("#load_shonintanto_layerMeisai").show();
            aspit.openLayer(1);
            break;
        case CODE_NO_RECORD:
            aspit.openLayer(1);
            asShowLayerMessage();
            break;
        case CODE_SQL_TIMEOUT:
            aspit.openLayer(1);
            asShowLayerMessage();
            break;
        default: //CODE_DB_ERROR
            aspit.openLayer(1);
            asShowLayerMessage();
            break;
    }
}

/**
 * as_loadShonintantoLayerのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadShonintantoLayer_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    aspit.openLayer(1);
    asShowLayerMessage();
}

/**
 * as_loadShonintantoLayerの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadShonintantoLayer_complete(responseText, textStatus, jqXHR) {
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region update用の関数

/**
 * updateボタン押下時処理。
 */
function asOnClick_update() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_update()) {
        return;
    }

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;
    var deleteList = [];
    var insertList = [];
    $(".deleteFlag").each(function () {
        var xId = $(this).prop("id").replace("relationSetting", "");
        var hiddenId = $("#hiddenRelationSetting" + xId).val();
        if (hiddenId === "1" && !$(this).prop("checked")) {
            //削除対象のリスト
            deleteList.push($("#relationUserId" + xId).val());
        } else if (hiddenId === "0" && $(this).prop("checked")) {
            //登録対象のリスト
            insertList.push($("#relationUserId" + xId).val());
        }
    });

    var xMergeData = [
        {"name": "deleteList", "value": deleteList.join(",")},
        {"name": "insertList", "value": insertList.join(",")}
    ];

    //更新実行
    as_update(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_update() {
    //引継ぎ値の承認担当コード
    var $takeoverShonintantoCode = $("#settingShonintantoCode").val();
    if (!$takeoverShonintantoCode) {
        //登録モードのみ
        //食材承認担当コード：必須チェック
        var $inputShonintantoCD = $("#shonintantoCode");
        if (!aspit.validateNotEmpty($inputShonintantoCD, "食材承認担当コード")) {
            return false;
        }
        //食材承認担当コード：コード判定
        if (!aspit.validateNumericCode1($inputShonintantoCD, "食材承認担当コード", 4)) {
            return false;
        }
    }

    //食材承認担当名：必須チェック
    var $inputShonintantoName = $("#shonintantoName");
    if (!aspit.validateNotEmpty($inputShonintantoName, "食材承認担当名")) {
        return false;
    }
    //食材承認担当名：最大長チェック
    if (!aspit.validateMaxLength($inputShonintantoName, "食材承認担当名", 40)) {
        return false;
    }

    //ユーザ未選択チェック
    //選択しているユーザの数
    var $relationUserSetting = $(".setting").find("input[type='checkbox']:checked");
    $("#relationUserSetting").val($relationUserSetting.size());
    if ($takeoverShonintantoCode && $("#settingRouteRelation").val() !== "0") {
        //表示外関連付けユーザ存在フラグ
        var $routeRelationUserExistFlg = $("#routeRelationUserExistFlg").val();
        if ($routeRelationUserExistFlg === "0" && $relationUserSetting.size() === 0) {
            alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "関連付けるユーザID") + "\n（食材承認ルート上に設定されているため、ユーザIDの設定を外すことはできません。）");
            return false;
        }
    }
    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_update(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#commandUpdate , #commandDelete , #search_user_header").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出しcommandUpdate
    aspit.ajaxJSON({
        name: "as_update"
        , url: URL_UPDATE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage === "ROUTE_SETTING_ERROR") {
                alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "関連付けるユーザID") + "\n（食材承認ルート上に設定されているため、ユーザIDの設定を外すことはできません。）");
                return false;
            } else {
                asShowMainMessage(json.resultMessage);
                if ($("#settingShonintantoCode").val() !== "") {
                    $("#search_user_header").removeClass("display-none");
                }
            }

            var tmfl50Window = window.opener;
            var showMeisaiFlag = tmfl50Window.$("#showMeisaiFlag").val();
            if (showMeisaiFlag === "1") {
                //tmfl50の検索実行
                tmfl50Window.$("#actionSearch").trigger("click");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region delete用の関数

/**
 * 削除ボタン押下時処理。
 */
function asOnClickDeleteData() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    // if (isModified_meisaiForm) {
    if (!confirm("削除します。よろしいですか？")) {
        return;
    }
// }
    isModified_meisaiForm = false;

    //削除実行
    asDeleteData(aspit.getFormData(searchForm, null, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asDeleteData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#commandDelete , #commandUpdate , #search_user").addClass("display-none");
    asHideMainMessage();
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
            asShowMainMessage(json.resultMessage);
            if (json.resultCode === CODE_DELETE_SUCCESSFUL) {

                var tmfl50Window = window.opener;
                var showMeisaiFlag = tmfl50Window.$("#showMeisaiFlag").val();
                if (showMeisaiFlag === "1") {
                    //tmfl50の検索実行
                    tmfl50Window.$("#actionSearch").trigger("click");
                }
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
