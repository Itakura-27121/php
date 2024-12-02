/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global openTmf571Form: false */
/*global URL_LOAD_MEISAI: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global SEARCH_RESULT_LIMIT: false */


/**
 * 「店舗メニューマスタ」画面用JavaScriptファイル
 *
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
 * @version  Rev 24.11.27  V2A9-492 メニューマスタ画面統合と原価小数点対応（s-1223） by 伊藤
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} menuCodeFrom
 * @property {Object} menuCodeTo
 * @property {Object} menuCodeList
 * @property {Object} menuCodeMethod
 * @property {Object} pageLimit
 *
 * @typedef {Object} openTmf571Form
 * @property {Object} mode
 */

//DateObj
let baseDate;
//編集フラグ
let isModified_searchForm;
//セレクトボックス用のDeferredインタフェース
let dfd_tenpo;
// ポップアップウィンドウ
let windowTmf571;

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

            case "commandShowInsert":
                //新規登録
                openWindowTmf571();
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
            case "img_baseDate_calender":
                //基準日（抽出条件コンテンツ・カレンダー）
                baseDate.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_loadMeisai();
                break;
            case "loadMeisai_first":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "first");
                break;
            case "loadMeisai_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "prev");
                break;
            case "loadMeisai_next":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "next");
                break;
            case "loadMeisai_last":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "last");
                break;
            case "loadMeisai_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.delete").prop("checked", true);
                break;
            case "loadMeisai_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.delete").prop("checked", false);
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
    // 基準日
    aspit.setStandardMinYear(MIN_YEAR);
    aspit.setStandardMaxYear(MAX_YEAR);
    baseDate = aspit.getDateObj("baseDate", "基準日");

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */

    //店舗セレクト用
    const tenpoCriteriaFactory = function () {
        return {};
    };
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "code", "name", tenpoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての店舗"
    }]);

    /*--------------------
     * 検索レイヤ表示用
     */
    //店舗検索レイヤ
    aspit.addSearchLayer("tenpo", "#tenpoLabel", 1, "#tenpo", "code", "name", tenpoCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：基準日
    $(document).on("change", "#baseDate_Y, #baseDate_M, #baseDate_D", baseDate.setWeekName);

    //検索フォーム：メニューコード・指定方法
    $(document).on("change", "#searchForm input[name=menuCodeMethod]", asChangeMenuCodeMethod);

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

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#searchForm input", () => {
        isModified_searchForm = true;
    });

    //明細部：リンク押下
    $(document).on("click", "#detailTable_loadMeisai span.link-text", function () {
        const menuCd = $(this).data("menuCd");
        const gyotaiCd = $(this).data("gyotaiCd");
        const tenpoCd = $(this).data("tenpoCd");
        const menuBumonCd = $(this).data("menuBumonCd");
        openWindowTmf571(menuCd, gyotaiCd, tenpoCd, menuBumonCd);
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
    //表示制御
    asToggleSearchBlock(true);
    //メニューコードのラジオボタン選択による表示制御
    asChangeMenuCodeMethod();
    //曜日表示リセット
    baseDate.setWeekName();

    //セレクトボックス初期化処理
    dfd_tenpo()
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        })
        .always(aspit.closeLoadingWait);
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_searchForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "店舗メニューマスタ"))) {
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
    if ($("#detailTable_loadMeisai").length) {
        FixedMidashi.create();
    }
}

/**
 * コード・指定方法の変更時処理。
 */
function asChangeMenuCodeMethod() {
    const $menuCodeRangeArea = $("#menuCodeRangeArea");
    const $menuCodeListArea = $("#menuCodeListArea");
    switch ($(searchForm.menuCodeMethod).filter(":checked").val()) {
        case "1":
        case "3":
            //値指定 or 前方一致
            $(searchForm.menuCodeFrom).prop("disabled", false);
            $(searchForm.menuCodeTo).prop("disabled", true);
            $(searchForm.menuCodeList).prop("disabled", true);
            $menuCodeListArea.hide();
            $menuCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.menuCodeFrom).prop("disabled", true);
            $(searchForm.menuCodeTo).prop("disabled", true);
            $(searchForm.menuCodeList).prop("disabled", false);
            $menuCodeRangeArea.hide();
            $menuCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.menuCodeFrom).prop("disabled", false);
            $(searchForm.menuCodeTo).prop("disabled", false);
            $(searchForm.menuCodeList).prop("disabled", true);
            $menuCodeListArea.hide();
            $menuCodeRangeArea.show();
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

//region loadMeisai用の関数（ﾒﾆｭｰ明細画面）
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

    isModified_searchForm = false;

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    // 基準日 日付妥当性チェック
    if (!aspit.validateDateByPrefix("baseDate", "基準日", false, false)) {
        return false;
    }
    //メニューコード：コードチェック(最大14桁)・大小比較チェック
    const menuCodeMethod = $(searchForm.menuCodeMethod).filter(":checked").val();
    const $menuCodeFrom = $(searchForm.menuCodeFrom);
    const $menuCodeTo = $(searchForm.menuCodeTo);
    const $menuCodeList = $(searchForm.menuCodeList);
    switch (menuCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateStringCode($menuCodeFrom, "メニューコード", 14)) {
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.validateStringCode($menuCodeFrom, "メニューコード", 14)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateStringCode($menuCodeFrom, "メニューコード(開始)", 14)) {
                return false;
            }
            if (!aspit.validateStringCode($menuCodeTo, "メニューコード(終了)", 14)) {
                return false;
            }
            if (!aspit.validateCompareString($menuCodeFrom, $menuCodeTo, "メニューコード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            const menuCodeList = aspit.zenkakuToHankaku($menuCodeList.val());
            let xArray = menuCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, str => (str !== ""));
            $menuCodeList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (let xIdx = 0; xIdx < xArray.length; xIdx++) {
                const xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidStringCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "メニューコード"));
                        aspit.setFocus($menuCodeList);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, name, 1));
                        aspit.setFocus($menuCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 14)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "メニューコード", "半角14文字"));
                        aspit.setFocus($menuCodeList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 500) {
                alert("500件まで指定可能です");
                aspit.setFocus($menuCodeList);
                return false;
            }
            $menuCodeList.val(xArray.join("\n"));
            break;
    }
    const $menuName = $("#menuName");
    if ($menuName.length) {
        //メニュー名称：最大長チェック(最大50桁)
        if (!aspit.validateMaxLength($menuName, "メニュー名称", 50)) {
            return false;
        }
    }
    const $menuNameNew = $("#menuNameNew");
    if ($menuNameNew.length) {
        //新メニュー名称：最大長チェック(最大50桁)
        if (!aspit.validateMaxLength($menuNameNew, "新メニュー名称", 50)) {
            return false;
        }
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
            //固定ヘッダのHTMLを生成
            FixedMidashi.create();
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SEARCHED_RECORD_LIMIT_OVER:
            asShowMainMessage(getAspitMessage(CODE_SEARCHED_RECORD_LIMIT_OVER, SEARCH_RESULT_LIMIT));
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

/**
 * 新規作成ボタン・リンク押下時、店舗メニューマスタ詳細をポップアップ起動する処理。
 *
 * @param menuCd       新規登録押下時はNULL、リンク押下時は選択メニューコード
 * @param gyotaiCd     新規登録押下時はNULL、リンク押下時は選択業態コード
 * @param tenpoCd      新規登録押下時はNULL、リンク押下時は選択店舗コード
 * @param menuBumonCd  新規登録押下時はNULL、リンク押下時は選択メニュー分類コード
 */
function openWindowTmf571(menuCd, gyotaiCd, tenpoCd, menuBumonCd) {
    if (windowTmf571 != null && !windowTmf571.closed) {
        windowTmf571.close();
    }
    windowTmf571 = aspit.openWindow(URL_BLANK, "windowTmf571", 1250, 550);
    openTmf571Form.reset();
    if (menuCd) {
        //参照画面：処理モード＝showRefer
        openTmf571Form.mode.value = "showRefer";
        openTmf571Form.menuCode.value = menuCd;
        openTmf571Form.gyotaiCode.value = gyotaiCd;
        openTmf571Form.tenpoCode.value = tenpoCd;
        openTmf571Form.menuBumonOld.value = menuBumonCd;
    } else {
        //新規登録：処理モード＝showInsert
        openTmf571Form.mode.value = "showInsert";
        openTmf571Form.tenpoCode.value = "";
    }
    openTmf571Form.submit();
}

//endregion
