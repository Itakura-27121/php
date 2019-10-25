/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_UPDATE: false */
/*global IS_POPUP: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} tenpoCodeFrom
 * @property {Object} tenpoCodeTo
 * @property {Object} tenpoCodeMethod
 * @property {Object} tenpoName
 * @property {Object} pageLimit
 */

/**
 * 「変形労働パターン選択」画面用JavaScriptファイル
 *
 * @version Rev 19.1.4  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 */

//DateObj
//編集フラグ
var isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
var dfd_gyotai;
//画面遷移用URL文字列
var isPopupUrlString = IS_POPUP ? "?popup=1" : "";

//----- 共通定義の上書き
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
            case "commandChangeWorkSetting":
                //変形労働基本設定（コマンドリスト）
                onClickCommandChangeWorkSetting();
                break;
            case "commandChangeWorkPatternSetting":
                //変形労働パターン設定（コマンドリスト）
                onClickCommandChangeWorkPatternSetting();
                break;
            case "commandChangeWorkPatternSelect":
                //変形労働パターン選択（コマンドリスト）
                onClickCommandChangeWorkPatternSelect();
                break;
            case "commandKintaiMaster":
                //勤怠基本マスタ（コマンドリスト）
                onClickCommandKintaiMaster();
                break;
            case "commandWarningSetting":
                //警告設定（コマンドリスト）
                onClickCommandWarningSetting();
                break;
            case "commandUpdate":
                //更新（コマンドリスト）
                asOnClickUpdateData();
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
    var $kigyoCode = $("#kigyoCode");

    //Deferredの初期値を設定
    var xGyotaiCode = "0";

    //業態セレクト用
    var gyotaiCriteriaFactory = function () {
        if ($kigyoCode.length) {
            return {"kigyoCode": $kigyoCode.val()};
        } else {
            return {"kigyoCode": 0};
        }
    };
    dfd_gyotai = aspit.createSelectboxDeferred(
        "gyotai"
        , "#gyotaiCode"
        , "code"
        , "name"
        , gyotaiCriteriaFactory
        , xGyotaiCode
        , false
        , [{value: "0", text: "全ての業態"}]
    );

    /*--------------------
     * 検索レイヤ表示用
     */

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=tenpoCodeMethod]", asChangeTenpoCodeMethod);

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
    $(document).on("change", "#detailArea select, #detailArea input", function () {
        isModified_meisaiForm = true;
    });
    //明細部フォーム：セレクト変更時のﾌﾗｸﾞ管理
    $(document).on("change", "#meisaiForm .select-pattern-list", function () {
        $(this).parents("td").find(".select-pattern-flg").val("1");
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
    $("#tenpocodemethod-" + aspit.loadCookie("tenpoCodeMethod", 1)).prop("checked", true);
    //表示制御
    asToggleSearchBlock(true);
    asChangeTenpoCodeMethod();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandShowLayer").removeClass("display-none");
    }
    //セレクトボックス全部クリア
    $("#gyotaiCode").empty();
    //セレクトボックス初期化処理
    dfd_gyotai()
        .fail(function () {
            asShowCriticalErrorMessage(CODE_DB_ERROR);
        })
        .always(function () {
            aspit.closeLoadingWait();
        });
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "変形労働パターン選択"))) {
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

//----- 以下、画面固有関数

/**
 * 検索実行ボタン押下時処理。
 *
 */
function asOnClickSearchExecute() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidateSearchForm()) {
        return;
    }
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("tenpoCodeMethod", $("input[name=tenpoCodeMethod]:checked").val());

    //検索実行
    asSearchMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 明細部のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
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
 */
function afValidateSearchForm() {
    var $tenpoCodeFrom = $(searchForm.tenpoCodeFrom);
    var $tenpoCodeTo = $(searchForm.tenpoCodeTo);
    var $tenpoName = $(searchForm.tenpoName);
    //店舗コード：数値チェック(4,0)
    if (!aspit.validateNumericCode1($tenpoCodeFrom, "店舗コード(From)", 4)) {
        return false;
    }
    if ($(searchForm.tenpoCodeMethod).filter(":checked").val() === "4") {
        //範囲指定
        if (!aspit.validateNumericCode1($tenpoCodeTo, "店舗コード(To)", 4)) {
            return false;
        }
        //店舗コード：大小比較チェック
        if (!aspit.validateCompareNumeric($tenpoCodeFrom, $tenpoCodeTo, "店舗コード")) {
            return false;
        }
    }
    //店舗名称
    if (!aspit.validateMaxLength($tenpoName, "店舗名", 50)) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisaiForm() {
    //チェック不要
    return true;
}


/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asSearchMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#commandUpdate").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "asSearchMeisai"
        , url: URL_LOAD_MEISAI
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
 */
function asSearchMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Div・コマンドボタンを表示
            $("#resultContainer").show();
            $("#commandUpdate").removeClass("display-none");
            break;
        case CODE_MASTER_IS_NOT_REGISTERED:
            asShowMainMessage(getAspitMessage(CODE_MASTER_IS_NOT_REGISTERED, "変形労働パターン"));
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
 */
function asOnClickUpdateData() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidateMeisaiForm()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    asUpdateData(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asUpdateData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#commandUpdate").addClass("display-none");
    asHideMainMessage();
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
            asShowMainMessage(json.resultMessage);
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

/**
 * コード・指定方法の変更時処理。
 *
 */
function asChangeTenpoCodeMethod() {
    switch ($(searchForm.tenpoCodeMethod).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.tenpoCodeFrom).prop("disabled", false);
            $(searchForm.tenpoCodeTo).prop("disabled", true);
            break;
        case "4":
            //範囲指定
            $(searchForm.tenpoCodeFrom).prop("disabled", false);
            $(searchForm.tenpoCodeTo).prop("disabled", false);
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
 *
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

/**
 * 変形労働基本設定コマンドボタン押下時処理
 */
function onClickCommandChangeWorkSetting() {
    if (!movePageProcessMessage()) {
        return false;
    }
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmfl20" + isPopupUrlString);
    $movePageForm.submit();
}

/**
 * 変形労働パターン設定コマンドボタン押下時処理
 */
function onClickCommandChangeWorkPatternSetting() {
    if (!movePageProcessMessage()) {
        return false;
    }
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmfl21" + isPopupUrlString);
    $movePageForm.submit();
}

/**
 * 変形労働パターン選択コマンドボタン押下時処理
 */
function onClickCommandChangeWorkPatternSelect() {
    if (!movePageProcessMessage()) {
        return false;
    }
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmfl22" + isPopupUrlString);
    $movePageForm.submit();
}

/**
 * 勤怠基本マスタコマンドボタン押下時処理。
 *
 */
function onClickCommandKintaiMaster() {
    if (!movePageProcessMessage()) {
        return false;
    }
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmf590" + isPopupUrlString);
    $movePageForm.submit();
}

/**
 * 警告設定コマンドボタン押下時処理。
 *
 */
function onClickCommandWarningSetting() {
    if (!movePageProcessMessage()) {
        return false;
    }
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmfl30" + isPopupUrlString);
    $movePageForm.submit();
}

/**
 * 遷移前メッセージ表示処理。
 *
 */
function movePageProcessMessage() {
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
    }
    return true;
}