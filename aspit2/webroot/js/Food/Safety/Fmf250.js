/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global fmf251Form: false */
/*global URL_BLANK: false */
/*global USER_TYPE: false */
/*global URL_LOAD_SEARCH_LAYER: false */

/**
 * 「商品情報承認ルートマスタ」画面用JavaScriptファイル
 *
 * @version  Rev 23.6.28  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 * @version  Rev 24.5.20  V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11479) by 阿部
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @typedef {Object} meisaiForm
 * @typedef {Object} searchOtherUser_criteriaForm
 * @property {Object} pageLimit
 * @property {Object} shoninRouteCodeFrom
 * @property {Object} shoninRouteCodeTo
 * @property {Object} shoninRouteName
 * @property {Object} shoninRouteNameMethod
 * @property {Object} shonintantoUser
 * @property {Object} shoninOrderMethod
 * @property {Object} shoninOrderUser

 */

/**
 * 明細フォームの要素定義
 *
 * @typedef {Object} searchOtherUser_meisaiForm
 * @property {Object} currentSelected
 */

//DateObj
//編集フラグ
let isModified_dataForm;

//FMF251画面
let windowFmf251;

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
            case "commandInsert":
                //新規作成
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
            case "loadMeisai_first":
            case "loadMeisai_bottom_first":
                //ページネーション処理（承認-明細部）
                asStartPagination_loadMeisai(this, "first");
                break;
            case "loadMeisai_prev":
            case "loadMeisai_bottom_prev":
                //ページネーション処理（承認-明細部）
                asStartPagination_loadMeisai(this, "prev");
                break;
            case "loadMeisai_next":
            case "loadMeisai_bottom_next":
                //ページネーション処理（承認-明細部）
                asStartPagination_loadMeisai(this, "next");
                break;
            case "loadMeisai_last":
            case "loadMeisai_bottom_last":
                //ページネーション処理（承認-明細部）
                asStartPagination_loadMeisai(this, "last");
                break;
            case "searchOtherUser_actionClearCriteria":
                //クリアボタン（ユーザ検索レイヤ固有版）
                searchOtherUser_criteriaForm.reset();
                break;
            case "searchOtherUser_actionSearch":
                //検索ボタン（ユーザ検索レイヤ固有版）
                let xMergeData = [{
                    "name": "search", "value": "1"
                }];
                asSearchOtherUserMeisai(aspit.getFormData(searchOtherUser_criteriaForm, xMergeData, null));
                break;
        }
        window.setTimeout(() => {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    //ユーザ検索用
    let userCriteriaFactory = function () {
        return {"searchUserType": USER_TYPE === "3" ? "3,4" : USER_TYPE};
    };
    /*--------------------
     * 検索レイヤ表示用(承認担当ユーザ情報)
     */
    //ユーザ検索レイヤ表示
    aspit.addTextSearchLayer("user", ".shonintantoUserSearch", 1, "#shonintantoUser", "#displayShonintantoUser", userCriteriaFactory);

    /*--------------------
     * 検索レイヤ表示用:固有版(承認依頼先ユーザ情報)
     */
    //ユーザ検索レイヤ表示
    $(document).on("click", ".shoninOrderUserSearch", function () {
        aspit.openSearchLayerSpecial(1, URL_LOAD_SEARCH_LAYER, "#loadSearchlayer");
    });

    //ページネーションイベント処理
    $(document).on("click", "#searchOtherUser_paginationArea .pagination-button", function () {
        let xName = "";
        switch (this.id) {
            case "searchOtherUser_meisai_first":
                xName = "first";
                break;
            case "searchOtherUser_meisai_prev":
                xName = "prev";
                break;
            case "searchOtherUser_meisai_next":
                xName = "next";
                break;
            case "searchOtherUser_meisai_last":
                xName = "last";
                break;
        }
        let xMergeData = [{
            "name": "search", "value": "0"
        }];
        asSearchOtherUserMeisai(aspit.getFormData(searchOtherUser_meisaiForm, xMergeData, xName));
    });
    $(document).on("change", "#searchOtherUser_meisai_page", function () {
        asSearchOtherUserMeisai(aspit.getFormData(searchOtherUser_meisaiForm, null, "page"));
    });

    //リンク押下時処理
    let $text = jQuery("#shoninOrderUser");
    let $label = jQuery("#displayShoninOrderUser");
    $(document).on("click", "#searchOtherUser_meisaiContainer span.link-text", function () {
        let $row = $(this).parent().parent();
        $text.val($row.find("input.record-value").val());
        $label.text($row.find("input.record-text").val());
        aspit.closeLayer(1);
    });

    /*--------------------
     * 承認依頼先設定ラジオボタン設定
     */
    //ラジオボタン：変更時
    $(document).on("change", "#searchForm input[name=shoninOrderMethod]", asChangeShoninOrderMethod);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=shoninRouteCodeMethod]", asChangeShoninRouteCodeMethod);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", function () {
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_bottom_page, #loadMeisai_bottom_limit", function () {
        //明細上部から明細下部へセレクトボックスの値を同期
        $("#loadMeisai_page").val($("#loadMeisai_bottom_page").val());
        $("#loadMeisai_limit").val($("#loadMeisai_bottom_limit").val());
        //遷移開始
        asStartPagination_loadMeisai(this, this.name);
    });

    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit, #loadMeisai_bottom_page, #loadMeisai_bottom_limit", function () {
        this.prevValue = this.value;
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", () => {
        isModified_dataForm = true;
    });

    //明細部フォーム：「コード」、「名称」リンク押下時
    $(document).on("click", "#detailTable_loadMeisai span.link-to-fmf251", function () {
        asOpenWindow($(this));
    });

    /*--------------------
    * このページを離れる場合にはポップアップウィンドウを閉じる
    */
    $(window).on("unload", function () {
        if (windowFmf251 != null && !windowFmf251.closed) {
            windowFmf251.close();
        }
    });

    /*--------------------
     * 外部サービスの利用
     */
    //fullstar
    fs.clear();fs.show("48452144-e98c-4903-af9c-43ec1ca8c41a", "ユーザーのUUID", { company_name: "ユーザーの会社名", user_name: "ユーザーの氏名", user_email: "ユーザーのEmail", plan_name: "ユーザーのプラン名", tags: "" });fs.tracking();fs.survey();fs.guide();fs.checklist();fs.tooltip();
    //チャットBOT
    (function (c, n, s) {
        if (c[n] === void 0) {
            c["ULObject"] = n;
            c[n] = c[n] || function () {
                (c[n].q = c[n].q || []).push(arguments);
            };
            c[n].l = 1 * new Date();
            var e = document.createElement("script");
            e.async = 1;
            e.src = s + "/chatbot.js";
            var t = document.getElementsByTagName("script")[0];
            t.parentNode.insertBefore(e, t);
        }
    })(window, "ul_widget", "https://support-widget.userlocal.jp");
    ul_widget("init", {"id": "8b8f9609164a451eb206", "lg_id": ""});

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
        //ラベルの初期化
        $("#displayShonintantoUser").text("");
        $("#displayShoninOrderUser").text("");
    }
    //クッキー値の適用
    $(searchForm.pageLimit).val([aspit.loadCookie("limit", 10)]);
    $(searchForm.shoninRouteCodeMethod).val([aspit.loadCookie("shoninRouteCodeMethod", 1)]);
    $(searchForm.shoninRouteNameMethod).val([aspit.loadCookie("shoninRouteNameMethod", 1)]);
    $(searchForm.shoninOrderMethod).val([aspit.loadCookie("shoninOrderMethod", 9)]);

    //表示制御
    asToggleSearchBlock(true);
    asChangeShoninRouteCodeMethod();
    asChangeShoninOrderMethod();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandOpenWindowFmf251,#commandDummy").removeClass("display-none");
    }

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
    if (isModified_dataForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "商品情報承認ルートマスタ"))) {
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
 * 承認ルートコード・指定方法の変更時処理。
 */
function asChangeShoninRouteCodeMethod() {
    switch ($(searchForm.shoninRouteCodeMethod).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.shoninRouteCodeFrom).prop("disabled", false);
            $(searchForm.shoninRouteCodeTo).prop("disabled", true).val("");
            break;
        case "4":
            //範囲指定
            $(searchForm.shoninRouteCodeFrom).prop("disabled", false);
            $(searchForm.shoninRouteCodeTo).prop("disabled", false);
            break;
    }
}

/**
 * 承認依頼先設定の変更時処理。
 */

function asChangeShoninOrderMethod() {
    switch ($(searchForm.shoninOrderMethod).filter(":checked").val()) {
        case "1":
        //設定済み
        case "9":
            //全て
            $(searchForm.shoninOrderUser).prop("disabled", false);
            break;
        case "0":
            //未設定
            $(searchForm.shoninOrderUser).prop("disabled", true).val("");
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
    if (isModified_dataForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_dataForm = false;

    //クッキー値保存
    aspit.saveCookie("limit", $(searchForm.pageLimit).val());
    aspit.saveCookie("shoninRouteCodeMethod", $(searchForm.shoninRouteCodeMethod).filter(":checked").val());
    aspit.saveCookie("shoninRouteNameMethod", $(searchForm.shoninRouteNameMethod).filter(":checked").val());
    aspit.saveCookie("shoninOrderMethod", $(searchForm.shoninOrderMethod).filter(":checked").val());

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //コード：コードチェック(最大8桁)・大小比較チェック
    const protoCodeMethod = $(searchForm.shoninRouteCodeMethod).filter(":checked").val();
    const $shoninRouteCodeFrom = $(searchForm.shoninRouteCodeFrom);
    const $shoninRouteCodeTo = $(searchForm.shoninRouteCodeTo);
    switch (protoCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($shoninRouteCodeFrom, "コード", 8)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($shoninRouteCodeFrom, "コード(開始)", 8)) {
                return false;
            }
            if (!aspit.validateNumericCode1($shoninRouteCodeTo, "コード(終了)", 8)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($shoninRouteCodeFrom, $shoninRouteCodeTo, "コード")) {
                return false;
            }
            break;
    }
    const shoninRouteName = $(searchForm.shoninRouteName);
    if (!aspit.validateMaxLength(shoninRouteName, "承認ルート名", 40)) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * fmf251画面表示処理。
 */

function asOpenWindow($vObject) {
    let xId;
    if ($vObject.hasClass("code-link")) {
        xId = $vObject.prop("id").replace("codeLink", "");
    }

    $("#initialShoninRouteCode").val($("#meisaiShoninRouteCode" + xId).val());

    if (windowFmf251 != null && !windowFmf251.closed) {
        windowFmf251.close();
    }
    let xOption = "scrollbars=1,resizable=1,width=1100,height=550";
    windowFmf251 = window.open(URL_BLANK, "FMF251", xOption);
    fmf251Form.submit();
}

//endregion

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

    console.log(vData);
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer",
        name: "as_loadMeisai",
        url: URL_LOAD_MEISAI,
        data: vData,
        success: as_loadMeisai_success,
        error: as_loadMeisai_error,
        complete: as_loadMeisai_complete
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

//region ユーザ検索レイヤ：個別版用の関数（明細画面）
/**
 * 検索ボタン押下時処理（入力条件検証済）。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asSearchOtherUserMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細部をクリア
    $("#searchOtherUser_meisaiContainer").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#searchOtherUser_meisaiContainer",
        name: "aspitSearchOtherUser.searchMeisai",
        url: searchOtherUser_criteriaForm.action,
        data: vData,
        success: function () {
            //明細表示＆縦位置調整
            let $xLayerContainer = $("#layerLevel" + searchOtherUser_criteriaForm.layerLevel.value + "Container");
            aspit.adjustLayerVerticalPosition($xLayerContainer, vData["layerTop"]);
        },
        error: function (responseText) {
            //Ajaxエラー
            $("body").empty().append(responseText);
        },
        complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
