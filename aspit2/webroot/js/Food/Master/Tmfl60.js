/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global URL_LOAD_MEISAI: false */
/*global tmfl61Form: false */
/*global URL_BLANK: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} shoninRouteCodeFrom
 * @property {Object} shoninRouteCodeTo
 * @property {Object} shoninRouteCodeMethod
 * @property {Object} shoninRouteName
 */

/**
 * 「食材承認ルートマスタ」画面用JavaScriptファイル
 *
 * @version Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */

//DateObj
//編集フラグ
var isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース

//TMFL61画面
var windowTMFL61;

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
            case "commandNew":
                //新規登録（コマンドリスト）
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
                asOnClick_loadMeisai();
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
    $(document).on("change", "#searchForm input[name=shoninRouteCodeMethod]", asChangeShoninRouteCodeMethod);

    /*--------------------
     * 明細部イベント割り当て
     */

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input, #meisaiForm select", function () {
        isModified_meisaiForm = true;
    });
    //明細部フォーム：「コード」、「名称」リンク押下時
    $(document).on("click", "#detailTable_loadMeisai span.link-to-tmfl61", function () {
        asOpenWindow($(this));
    });
    //ヘッダ固定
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

    //TMFL60の画面を閉じるときにTMFL61の画面も閉じる
    $(window).on("unload", function () {
        if (windowTMFL61) {
            windowTMFL61.close();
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
    asChangeShoninRouteCodeMethod();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandNew").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    aspit.closeLoadingWait();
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
 * コード・指定方法の変更時処理。
 */
function asChangeShoninRouteCodeMethod() {
    switch ($(searchForm.shoninRouteCodeMethod).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.shoninRouteCodeFrom).prop("disabled", false);
            $(searchForm.shoninRouteCodeTo).prop("disabled", true);
            break;
        case "4":
            //範囲指定
            $(searchForm.shoninRouteCodeFrom).prop("disabled", false);
            $(searchForm.shoninRouteCodeTo).prop("disabled", false);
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
 * tmfl61画面表示処理。
 */
function asOpenWindow($vObject) {
    var xId;
    if ($vObject.hasClass("code-link")) {
        xId = $vObject.prop("id").replace("codeLink", "");
    } else if ($vObject.hasClass("name-link")) {
        xId = $vObject.prop("id").replace("nameLink", "");
    }

    $("#initialShoninRouteCode").val($("#meisaiShoninRouteCode" + xId).val());
    $("#hiddenShoninRouteName").val($("#meisaiShoninRouteName" + xId).val());
    $("#hiddenFoodSettingNumber").val($("#meisaiShoninRouteNumber" + xId).val());

    if (windowTMFL61 != null && !windowTMFL61.closed) {
        windowTMFL61.close();
    }
    var xOption = "scrollbars=1,resizable=1,width=1100";
    windowTMFL61 = window.open(URL_BLANK, "TMFL61", xOption);
    tmfl61Form.submit();
}

//endregion

//region loadMeisai用の関数

/**
 * 検索実行ボタン押下時処理。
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
    //食材承認ルートコード：コードチェック(最大4桁)・大小比較チェック
    var shoninRouteCodeMethod = $(searchForm.shoninRouteCodeMethod).filter(":checked").val();
    var shoninRouteCodeFrom = $(searchForm.shoninRouteCodeFrom);
    var shoninRouteCodeTo = $(searchForm.shoninRouteCodeTo);
    switch (shoninRouteCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1(shoninRouteCodeFrom, "食材承認ルートコード", 4)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1(shoninRouteCodeFrom, "食材承認ルートコード", 4)) {
                return false;
            }
            if (!aspit.validateNumericCode1(shoninRouteCodeTo, "食材承認ルートコード", 4)) {
                return false;
            }
            if (!aspit.validateCompareNumeric(shoninRouteCodeFrom, shoninRouteCodeTo, "食材承認ルートコード")) {
                return false;
            }
            break;
    }
    //食材承認ルート名：最大長チェック
    var shoninRouteName = $(searchForm.shoninRouteName);
    if (!aspit.validateMaxLength(shoninRouteName, "食材承認担ルート名", 40)) {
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
