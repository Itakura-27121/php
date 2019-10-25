/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_ROUTE_LAYER: false */
/*global tmfl51Form: false */
/*global URL_BLANK: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} shonintantoCodeFrom
 * @property {Object} shonintantoCodeTo
 * @property {Object} shonintantoCodeMethod
 * @property {Object} shonintantoName
 * @property {Object} userId
 */

/**
 * 「食材承認担当設定」画面用JavaScriptファイル
 *
 * @version Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */

//編集フラグ
var isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース

//TMFL51画面
var windowTMFL51;

//region 共通定義の上書き関数

/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by ＸＸ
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
            case "commandNew":
                asOpenWindow($(this));
                break;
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
            case "actionSearch":
                //検索（要求部その他）
                asOnClickSearchExecute();
                break;

        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    //ユーザ検索用
    var userCriteriaFactory = function () {
        return {"searchUserType": "3"};
    };
    /*--------------------
     * 検索レイヤ表示用
     */
    //ユーザ検索レイヤ表示
    aspit.addTextSearchLayer("user", "#idUserSearch", 1, "#userId", "#displayUser", userCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=shonintantoCodeMethod]", asChangeShonintantoCodeMethod);
    //検索フォーム：ユーザID変更時
    $(document).on("change", "#userId", function () {
        $("#displayUser").text("");
    });

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部フォーム：「コード」、「名称」リンク押下時
    $(document).on("click", "#detailTable_loadMeisai span.link-to-tmfl51", function () {
        asOpenWindow($(this));
    });
    //明細部フォーム：「有」リンク押下時
    $(document).on("click", "#detailTable_loadMeisai span.route-relation", function () {
        asOnClick_loadRouteLayer($(this).prop("id"));
    });
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input, #meisaiForm select", function () {
        isModified_meisaiForm = true;
    });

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

    //TMFL50の画面を閉じるときにTMFL51の画面も閉じる
    $(window).on("unload", function () {
        if (windowTMFL51) {
            windowTMFL51.close();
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
    asChangeShonintantoCodeMethod();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandNew").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    aspit.closeLoadingWait();
    //ユーザ情報のラベル初期化
    $("#displayUser").text("");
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "食材承認担当設定"))) {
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
        aspit.toggleSearchBlock(vFlg);
    }
}

/**
 * 新規登録ボタン押下時処理。
 */
function asOpenWindow($vObject) {
    var xId;
    if ($vObject.hasClass("code-link")) {
        xId = $vObject.prop("id").replace("codeLink", "");
    } else if ($vObject.hasClass("name-link")) {
        xId = $vObject.prop("id").replace("nameLink", "");
    }

    $("#hiddenShonintantoCode").val($("#code" + xId).val());
    $("#hiddenShonintantoName").val($("#name" + xId).val());
    $("#relation").val($("#relation" + xId).val());

    if (windowTMFL51 != null && !windowTMFL51.closed) {
        windowTMFL51.close();
    }
    var xOption = "scrollbars=1,resizable=1,width=1100";
    windowTMFL51 = window.open(URL_BLANK, "TMFL51", xOption);
    tmfl51Form.submit();
}

/**
 * コード・指定方法の変更時処理。
 */
function asChangeShonintantoCodeMethod() {
    var $shonintantoCodeRangeArea = $("#shonintantoCodeRangeArea");
    switch ($(searchForm.shonintantoCodeMethod).filter(":checked").val()) {
        case "1":
        case "3":
            //値指定 or 前方一致
            $(searchForm.shonintantoCodeFrom).prop("disabled", false);
            $(searchForm.shonintantoCodeTo).prop("disabled", true);
            $shonintantoCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.shonintantoCodeFrom).prop("disabled", true);
            $(searchForm.shonintantoCodeTo).prop("disabled", true);
            $shonintantoCodeRangeArea.hide();
            break;
        case "4":
            //範囲指定
            $(searchForm.shonintantoCodeFrom).prop("disabled", false);
            $(searchForm.shonintantoCodeTo).prop("disabled", false);
            $shonintantoCodeRangeArea.show();
            break;
    }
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
 * メッセージ表示ブロック(レイヤー)に指定メッセージを表示する。
 *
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
    //食材承認担当コード：コードチェック(最大4桁)・大小比較チェック
    var shonintantoCodeMethod = $(searchForm.shonintantoCodeMethod).filter(":checked").val();
    var $shonintantoCodeFrom = $(searchForm.shonintantoCodeFrom);
    var $shonintantoCodeTo = $(searchForm.shonintantoCodeTo);
    switch (shonintantoCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($shonintantoCodeFrom, "食材承認担当コード", 4)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($shonintantoCodeFrom, "食材承認担当コード", 4)) {
                return false;
            }
            if (!aspit.validateNumericCode1($shonintantoCodeTo, "食材承認担当コード", 4)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($shonintantoCodeFrom, $shonintantoCodeTo, "食材承認担当コード")) {
                return false;
            }
            break;
    }
    //食材承認担当名：最大長チェック
    var $shonintantoName = $(searchForm.shonintantoName);
    if (!aspit.validateMaxLength($shonintantoName, "食材承認担当名", 40)) {
        return false;
    }

    //ユーザ情報：英数字と一部の記号チェック
    var $userId = $(searchForm.userId);
    if (!aspit.validateStringCode($userId, "ユーザ情報", 8)) {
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
    var showMeisaiFlag = "0"; //明細表示フラグ
    switch ($("#resultCode_loadMeisai").val() - 0) {

        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            showMeisaiFlag = "1";
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            showMeisaiFlag = "0";
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            showMeisaiFlag = "0";
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            showMeisaiFlag = "0";
            break;
    }
    $("#showMeisaiFlag").val(showMeisaiFlag);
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
    $("#showMeisaiFlag").val("0");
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

//region loadRouteLayer用の関数

/**
 * loadRouteLayerリンク押下時処理。
 * @param vId relationLink + クリックした行番号
 */
function asOnClick_loadRouteLayer(vId) {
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
        {"name": "relation", "value": $("#relation" + xId).val()},
        {"name": "name", "value": $("#name" + xId).val()}
    ];
    //検索実行
    as_loadRouteLayer(aspit.getFormData(null, xMergeData, null));
}


/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadRouteLayer(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    asHideLayerMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadRouteLayer"
        , url: URL_LOAD_ROUTE_LAYER
        , data: vData
        , success: as_loadRouteLayer_success
        , error: as_loadRouteLayer_error
        , complete: as_loadRouteLayer_complete
    });
}

/**
 * as_loadRouteLayerの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadRouteLayer_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadRouteLayer").val() - 0) {
        case CODE_SUCCESSFUL:
            asHideLayerMessage();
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
 * as_loadRouteLayerのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadRouteLayer_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowLayerMessage();
}

/**
 * as_loadRouteLayerの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadRouteLayer_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion


