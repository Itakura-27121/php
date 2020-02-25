/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_VIEW02: false */
/*global URL_LOAD_VIEW03: false */
/*global URL_LOAD_VIEW06: false */
/*global URL_UPDATE: false */
/*global CODE_NO_PATTERN_MASTER: false */
/*global FC_MODE: false */
/*global IS_POPUP: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} tenpoCodeFrom
 * @property {Object} tenpoCodeTo
 * @property {Object} tenpoCodeMethod
 * @property {Object} pageLimit
 */

/**
 * 「警告詳細選択」画面用JavaScriptファイル
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 * @version Rev 20.1.24  No.19_017 警告機能追加(s-939、s-1006) by 藤本
 */

//DateObj
//編集フラグ
var isModified_meisaiForm;
var isModified_view04;
//セレクトボックス用のDeferredインタフェース
var dfd_gyotaiPkey;
var dfd_kigyoPkey;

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
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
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
                asOnClickUpdateSelectedPattern();
                break;
            case "commandToggleCriteria":
                //条件表示（コマンドリスト）
                asToggleSearchBlock(true);
                break;
            case "commandWarning":
                //警告設定（コマンドリスト）
                onClickCommandWarning();
                break;
            case "commandWarningSetting":
                //警告詳細設定（コマンドリスト）
                onClickCommandWarningSetting();
                break;
            case "commandWarningSelect":
                //警告詳細選択（コマンドリスト）
                onClickCommandWarningSelect();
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
                asOnClickSearchSelectedPattern();
                break;
            case "meisai_first":
            case "meisaiUnder_first":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "first");
                break;
            case "meisai_prev":
            case "meisaiUnder_prev":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "prev");
                break;
            case "meisai_next":
            case "meisaiUnder_next":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "next");
                break;
            case "meisai_last":
            case "meisaiUnder_last":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "last");
                break;
            case "patternSelectTitleLabel":
                //レイヤ表示（警告詳細パターン選択説明レイヤ）
                asOnClickShowLayer();
                break;
            case "view04SearchFormButton":
                // 労働時間設定検索処理
                var tmpFlg = true;
                if ($("#view04SearchArea").is(":visible")) {
                    tmpFlg = false;
                }
                asToggleView04SearchForm(tmpFlg);
                break;
            case "actionOpenLayer04":
                // 労働時間設定レイヤ表示処理
                asOnClickWorkTimeSetting();
                break;
            case "actionClearSearchView04":
                // 労働時間設定レイヤ内検索条件クリア
                workTimeSearchForm.reset();
                $("#selectSettingYear").prop("disabled", true);
                break;
            case "actionSearchView04":
                // 労働時間設定レイヤ内検索処理
                asOnClickView04SearchExecute();
                break;
            case "actionInputResetView04":
                // 労働時間設定レイヤ内入力リセット処理
                isModified_view04 = false;
                workTimeSettingForm.reset();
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
    var xKigyoCode = "0";
    var xGyotaiCode = "0";

    //業態セレクト用
    var gyotaiCriteriaFactory = function () {
        if ($kigyoCode.length) {
            return {"kigyoCode": $kigyoCode.val()};
        } else {
            return {"kigyoCode": 0};
        }
    };
    dfd_gyotaiPkey = aspit.createSelectboxDeferred(
        "gyotai"
        , "#gyotaiPkey"
        , "code"
        , "name"
        , gyotaiCriteriaFactory
        , xGyotaiCode
        , false
        , [{value: "0", text: "全ての業態"}]
    );
    var kigyoCriteriaFactory = function () {
        return {"kigyoCode": 0};
    };
    dfd_kigyoPkey = aspit.createSelectboxDeferred(
        "kigyo"
        , "#kigyoPkey"
        , "code"
        , "name"
        , kigyoCriteriaFactory
        , xKigyoCode
        , false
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
        $("#meisaiUnder_page").val($("#meisai_page").val());
        $("#meisaiUnder_limit").val($("#meisai_limit").val());
        /*遷移開始*/
        asStartMeisaiPagination(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>の変更イベント(明細下部)
    $(document).on("change", "#meisaiUnder_page, #meisaiUnder_limit", function () {
        /*明細下部から明細上部へセレクトボックスの値を同期*/
        $("#meisai_page").val($("#meisaiUnder_page").val());
        $("#meisai_limit").val($("#meisaiUnder_limit").val());
        /*遷移開始*/
        asStartMeisaiPagination(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#meisai_page, #meisai_limit", function () {
        this.prevValue = this.value;
    });
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#detailArea select", function () {
        isModified_meisaiForm = true;
    });
    //明細部フォーム：セレクト変更時のﾌﾗｸﾞ管理
    $(document).on("change", "#meisaiForm .select-pattern-list", function () {
        $(this).parents("td").find(".select-pattern-flg").val("1");
    });
    //明細部フォーム：セレクト変更時のﾌﾗｸﾞ管理
    $(document).on("click", ".warning-pattern-label-link", function () {
        var kigyoCode = $(this).parents("td").find(".setting-kigyo-code").val();
        var patternCode = $(this).parents("td").find(".pattern-code").val();
        var patternName = $(this).text();
        $("#kigyoCode").val(kigyoCode);
        $("#selectedPatternCode").val(patternCode);
        $("#selectedPatternName").val(patternName);

        // 変形詳細ﾊﾟﾀｰﾝ画面（読み取り専用）を表示する）
        asOpenView03Layer(aspit.getFormData(readOnlyForm, null, null));
    });
    //労働時間設定検索部：設定条件の変更イベント (TMFL31/TMFL32 共通)
    $(document).on("change", "input[name='workTimeSettingType']", function () {
        asChangeWorkTimeSettingType();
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
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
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
    //表示制御
    asToggleSearchBlock(true);
    asChangeTenpoCodeMethod();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandShowLayer").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    jQuery.when(dfd_kigyoPkey(), dfd_gyotaiPkey()).always(aspit.closeLoadingWait);
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "警告詳細選択"))) {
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
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    return true;
}

//----- 以下、画面固有関数

/**
 * 検索実行ボタン押下時処理。
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asOnClickSearchSelectedPattern() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidateSelectedPatternSearchForm()) {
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

    //検索実行
    asSearchSelectedPatternMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 明細部のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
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
    asSearchSelectedPatternMeisai(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function afValidateSelectedPatternSearchForm() {
    //コード：コードチェック(最大8桁)・大小比較チェック
    var tenpoCodeMethod = $(searchForm.tenpoCodeMethod).filter(":checked").val();
    aspit.modifyTrim($(searchForm.tenpoCodeFrom));
    aspit.modifyTrim($(searchForm.tenpoCodeTo));
    aspit.modifyTrim($(searchForm.tenpoName));
    var $tenpoCodeFrom = $(searchForm.tenpoCodeFrom);
    var $tenpoCodeTo = $(searchForm.tenpoCodeTo);
    var $tenpoName = $(searchForm.tenpoName);

    // 店舗CD
    switch (tenpoCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($tenpoCodeFrom, "店舗コード", 8)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($tenpoCodeFrom, "店舗コード(開始)", 8)) {
                return false;
            }
            if (!aspit.validateNumericCode1($tenpoCodeTo, "店舗コード(終了)", 8)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($tenpoCodeFrom, $tenpoCodeTo, "店舗コード")) {
                return false;
            }
            break;
    }

    // 店舗名称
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
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function afValidateMeisaiForm() {
    //チェック不要
    return true;
}


/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asSearchSelectedPatternMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#commandUpdate").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "asSearchSelectedPatternMeisai"
        , url: URL_LOAD_VIEW02
        , data: vData
        , success: asSearchSelectedPatternMeisai_success
        , error: asSearchSelectedPatternMeisai_error
        , complete: asSearchSelectedPatternMeisai_complete
    });
}

/**
 * asSearchMeisaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asSearchSelectedPatternMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Div・コマンドボタンを表示
            $("#resultContainer").show();
            $("#commandUpdate").removeClass("display-none");
            break;
        case CODE_NO_PATTERN_MASTER:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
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
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asSearchSelectedPatternMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * asSearchMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asSearchSelectedPatternMeisai_complete(responseText, textStatus, jqXHR) {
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
 * 警告詳細パターン選択ヘッダ押下時処理。
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asOnClickShowLayer() {
    asHideMainMessage();

    //警告詳細パターン選択説明レイヤ表示
    asOpenView06Layer(aspit.getFormData(null, null, null));
}

/**
 * 更新ボタン押下時処理。
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asOnClickUpdateSelectedPattern() {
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
    asUpdateSelectedPatternData(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asUpdateSelectedPatternData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#commandUpdate").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateSelectedPatternData"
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
 * 警告詳細パターン選択説明レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asOpenView06Layer(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asOpenView06Layer"
        , url: URL_LOAD_VIEW06
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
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
 * コード・指定方法の変更時処理。
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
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
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

/**
 * 警告設定コマンドボタン押下時処理
 */
function onClickCommandWarning() {
    if (isModified_meisaiForm) {
        if (!confirm("警告詳細パターン選択がクリアされますが、よろしいですか？")) {
            return false;
        }
    }
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmfl30" + urlString);
    $movePageForm.submit();
}

/**
 * 警告詳細設定コマンドボタン押下時処理
 */
function onClickCommandWarningSetting() {
    if (isModified_meisaiForm) {
        if (!confirm("警告詳細パターン選択がクリアされますが、よろしいですか？")) {
            return false;
        }
    }
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmfl31" + urlString);
    $movePageForm.submit();
}

/**
 * 警告詳細選択コマンドボタン押下時処理
 */
function onClickCommandWarningSelect() {
    if (isModified_meisaiForm) {
        if (!confirm("警告詳細パターン選択がクリアされますが、よろしいですか？")) {
            return false;
        }
    }
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmfl32" + urlString);
    $movePageForm.submit();
}

/**
 * パターン情報レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asOpenView03Layer(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asOpenView03Layer"
        , url: URL_LOAD_VIEW03
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel, 10, 10);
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
