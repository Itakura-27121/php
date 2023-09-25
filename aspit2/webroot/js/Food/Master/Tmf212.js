/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global reflectInformationInputForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_UPDATE_RECORDS: false */
/*global IS_INPUT_PHASE: false */
/*global URL_UPDATE_WORK_RECORDS: false */

/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global IS_AUTO_REFLECT_TENPO_TANKA: false */

/**
 * 「店舗毎単価設定（仕入先食材マスタ）」画面用JavaScriptファイル
 *
 * @version  Rev 23.6.20  V2A9-488 トーホー様買掛システム（1次フェーズ） 新規作成 by 川村
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} pageLimit
 * @property {Object} displayOrder
 * @property {Object} tenpoCodeFrom
 * @property {Object} tenpoCodeTo
 * @property {Object} tenpoCodeMethod
 * @property {Object} tenpoName
 * @property {Object} tenpoNameMethod
 * @property {Object} settingExistsFilter
 */

//DateObj
let applyStartDate;
let applyEndDate;
let newTankaStartDate;
let dateObj_loadMeisai = [];

//編集フラグ
let isModified_meisaiForm;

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
            case "commandUpdateRecords":
                //更新（コマンドリスト）
                asOnClick_updateRecords();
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
            case "loadMeisai_reflect":
                //ページ内全明細一括反映（明細部）
                asOnClick_copyToCurrentPage();
                break;
            case "loadMeisai_reflectAll":
                //全明細一括反映（明細部）
                asOnClick_copyToAllPage();
                break;
            case "img_applyStartDate_calender":
                //適用開始日（カレンダー）
                applyStartDate.openCalendar();
                break;
            case "img_applyEndDate_calender":
                //適用終了日（カレンダー）
                applyEndDate.openCalendar();
                break;
            case "img_newTankaStartDate_calender":
                //新単価開始日（カレンダー）
                newTankaStartDate.openCalendar();
                break;
            default:
                if (!this.id.indexOf("actionAdd")) {
                    //明細：追加
                    asOnClick_addRow(this);
                } else if (!this.id.indexOf("actionCancel")) {
                    //明細：キャンセル
                    asOnClick_cancelRow(this);
                } else if (!this.id.indexOf("actionCopy")) {
                    //明細：反映
                    asOnClick_copyRow(this);
                } else if (!this.id.indexOf("img_applyStartDate")) {
                    //明細：適用開始日（カレンダー）
                    asOnClick_openCalendar_loadMeisai(this);
                } else if (!this.id.indexOf("img_applyEndDate")) {
                    //明細：適用終了日（カレンダー）
                    asOnClick_openCalendar_loadMeisai(this);
                } else if (!this.id.indexOf("img_newTankaStartDate")) {
                    //明細：新単価開始日（カレンダー）
                    asOnClick_openCalendar_loadMeisai(this);
                }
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
    aspit.setStandardMinYear(MIN_YEAR);
    aspit.setStandardMaxYear(MAX_YEAR);
    applyStartDate = aspit.getDateObj("applyStartDate", "適用開始日");
    applyEndDate = aspit.getDateObj("applyEndDate", "適用終了日");
    newTankaStartDate = aspit.getDateObj("newTankaStartDate", "新単価開始日");

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：店舗コード・指定方法
    $(document).on("change", "#searchForm input[name=tenpoCodeMethod]", asChangeTenpoCodeMethod);

    //反映情報入力部：取扱開始日
    $(document).on("change", "#applyStartDate_Y, #applyStartDate_M, #applyStartDate_D", applyStartDate.setWeekName);
    //反映情報入力部：取扱終了日
    $(document).on("change", "#applyEndDate_Y, #applyEndDate_M, #applyEndDate_D", applyEndDate.setWeekName);
    //反映情報入力部：新単価開始日
    $(document).on("change", "#newTankaStartDate_Y, #newTankaStartDate_M, #newTankaStartDate_D", newTankaStartDate.setWeekName);
    //反映情報入力部：店舗単価計算
    $(document).on("change", "#honbuTanka, #tenpoTanka, #tenpoTankaKubun", function () {
        as_calcTenpoTanka(null);
    });
    //反映情報入力部：店舗新単価計算
    $(document).on("change", "#newHonbuTanka, #newTenpoTanka, #newTenpoTankaKubun", function () {
        as_calcNewTenpoTanka(null);
    });
    //反映情報入力部：本部単価⇒店舗単価の同期
    $(document).on("blur", "#honbuTanka", function () {
        as_overWriteTenpoTanka($(this).val(), $("#tenpoTanka"), $("#tenpoTankaKubun"));
    });
    //反映情報入力部：本部新単価⇒店舗新単価の同期
    $(document).on("blur", "#newHonbuTanka", function () {
        as_overWriteTenpoTanka($(this).val(), $("#newTenpoTanka"), $("#newTenpoTankaKubun"));
    });
    //反映情報入力部：入力チェック
    $(document).on("change", "#reflectInformationInputTable input:text, #reflectInformationInputTable select", function () {
        as_validateInput(true, this.id);
    });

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
    //明細部：取扱開始日・取扱終了日・新単価開始日
    $(document).on("change", "#detailTable_loadMeisai .nengappi-year, #detailTable_loadMeisai .nengappi-month, #detailTable_loadMeisai .nengappi-day", function () {
        asChange_nengappi_loadMeisai(this);
    });
    //明細部：店舗単価計算
    $(document).on("change", "#detailTable_loadMeisai [id^='honbuTanka_'], #detailTable_loadMeisai [id^='tenpoTanka_'], #detailTable_loadMeisai [id^='tenpoTankaKubun_']", function () {
        as_calcTenpoTanka($(this).data("rowPrefix"));
    });
    //明細部：店舗新単価計算
    $(document).on("change", "#detailTable_loadMeisai [id^='newHonbuTanka_'], #detailTable_loadMeisai [id^='newTenpoTanka_'], #detailTable_loadMeisai [id^='newTenpoTankaKubun_']", function () {
        as_calcNewTenpoTanka($(this).data("rowPrefix"));
    });
    //明細部：本部単価⇒店舗単価の同期
    $(document).on("blur", "#detailTable_loadMeisai [id^='honbuTanka_']", function () {
        const rowPrefix = $(this).data("rowPrefix");
        as_overWriteTenpoTanka($(this).val(), $("#" + af_prefixedId("tenpoTanka", rowPrefix)), $("#" + af_prefixedId("tenpoTankaKubun", rowPrefix)));
    });
    //明細部：本部新単価⇒店舗新単価の同期
    $(document).on("blur", "#detailTable_loadMeisai [id^='newHonbuTanka_']", function () {
        const rowPrefix = $(this).data("rowPrefix");
        as_overWriteTenpoTanka($(this).val(), $("#" + af_prefixedId("newTenpoTanka", rowPrefix)), $("#" + af_prefixedId("newTenpoTankaKubun", rowPrefix)));
    });
    //明細部：入力チェック
    $(document).on("change", "#detailTable_loadMeisai input:text, #detailTable_loadMeisai select", function () {
        as_validateInput(true, this.id, $(this).data("rowPrefix"));
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#detailTable_loadMeisai input, #detailTable_loadMeisai select", () => {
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
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    $(searchForm.displayOrder).val([aspit.loadCookie("displayOrder", "1")]);
    $(searchForm.settingExistsFilter).val([aspit.loadCookie("settingExistsFilter", "9")]);
    //表示制御
    asToggleSearchBlock(true);
    asChangeTenpoCodeMethod();

    //曜日表示
    applyStartDate.setWeekName();
    applyEndDate.setWeekName();
    newTankaStartDate.setWeekName();

    //店舗単価の計算
    as_calcTenpoTanka(null);
    as_calcNewTenpoTanka(null);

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
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "店舗毎単価設定"))) {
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
 * 店舗コード・指定方法の変更時処理。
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
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("displayOrder", $(searchForm.displayOrder).filter(":checked").val());
    aspit.saveCookie("settingExistsFilter", $(searchForm.settingExistsFilter).filter(":checked").val());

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
    const tenpoCodeMethod = $(searchForm.tenpoCodeMethod).filter(":checked").val();
    const $tenpoCodeFrom = $(searchForm.tenpoCodeFrom);
    const $tenpoCodeTo = $(searchForm.tenpoCodeTo);
    switch (tenpoCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($tenpoCodeFrom, "店舗コード", 4)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($tenpoCodeFrom, "店舗コード(開始)", 4)) {
                return false;
            }
            if (!aspit.validateNumericCode1($tenpoCodeTo, "店舗コード(終了)", 4)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($tenpoCodeFrom, $tenpoCodeTo, "店舗コード")) {
                return false;
            }
            break;
    }
    const $tenpoName = $("#tenpoName");
    if ($tenpoName.length) {
        //名称：最大長チェック(最大50桁)
        if (!aspit.validateMaxLength($tenpoName, "店舗名", 50)) {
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
    const xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisai_loadMeisai()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
        }
        return;
    }
    //検索実行
    as_loadMeisai(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisai_loadMeisai() {
    //入力チェック：入力値
    af_rowPrefixesInCurrentPage().forEach(rowPrefix => {
        if (af_isUpdateRow(rowPrefix)) {
            as_validateInput(false, null, rowPrefix);
        }
    });
    //入力チェック：明細部
    if ($("#detailTable_loadMeisai .validate-alert").length > 0) {
        alert("明細部にエラーが残っているため更新できません。\n各項目のエラーメッセージを確認してください。");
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
    //コマンドボタンを非表示
    $("#commandUpdateRecords").addClass("display-none");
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
            $("#commandUpdateRecords").removeClass("display-none");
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

    //カレンダーオブジェクト用意
    dateObj_loadMeisai = [];
    af_rowPrefixesInCurrentPage().forEach(rowPrefix => {
        //カレンダーオブジェクトを初期化
        dateObj_loadMeisai.push(aspit.getDateObj(af_prefixedId("applyStartDate", rowPrefix), "適用開始日"));
        dateObj_loadMeisai.push(aspit.getDateObj(af_prefixedId("applyEndDate", rowPrefix), "適用終了日"));
        dateObj_loadMeisai.push(aspit.getDateObj(af_prefixedId("newTankaStartDate", rowPrefix), "新単価開始日"));

        //店舗単価の計算
        as_calcTenpoTanka(rowPrefix);
        as_calcNewTenpoTanka(rowPrefix);
        as_calcKigyoTenpoTankaValues(rowPrefix);
    });
    //曜日表示
    dateObj_loadMeisai.map(dateObj => dateObj.setWeekName());

    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region 明細画面用の関数
/**
 * 全明細一括反映ボタン押下時の処理。
 */
function asOnClick_copyToAllPage() {
    asHideMainMessage();
    //反映情報入力部データを検証する
    if (!afValidate_reflectInformationInputTable()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    //入力可能行に複写する
    as_copyRows();

    isModified_meisaiForm = true;

    //更新実行
    const xMergeData = [
        {"name": "createDateTime", "value": meisaiForm.createDateTime.value}
    ];
    as_updateWorkRecords(aspit.getFormData(reflectInformationInputForm, xMergeData, null));
}

/**
 * 全明細一括反映実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateWorkRecords(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateWorkRecords"
        , url: URL_UPDATE_WORK_RECORDS
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * ページ内全明細一括反映ボタン押下時の処理。
 * ・入力可能行に反映する
 */
function asOnClick_copyToCurrentPage() {
    //反映情報入力部データを検証する
    if (!afValidate_reflectInformationInputTable()) {
        return;
    }
    //入力可能行に複写する
    as_copyRows();

    isModified_meisaiForm = true;
}

/**
 * 追加ボタン押下時の処理。
 *
 * @param {object} obj 押下ボタンオブジェクト
 */
function asOnClick_addRow(obj) {
    const rowPrefix = $(obj).data("rowPrefix");
    $("#detailTable_loadMeisai tr.row-disabled-" + rowPrefix).addClass("display-none");
    $("#detailTable_loadMeisai tr.row-enabled-" + rowPrefix).removeClass("display-none");
    $("#" + af_prefixedId("settingDisabled", rowPrefix)).prop("disabled", true);
    $("#" + af_prefixedId("settingEnabled", rowPrefix)).prop("disabled", false);

    isModified_meisaiForm = true;
}

/**
 * キャンセルボタン押下時の処理。
 *
 * @param {object} obj 押下ボタンオブジェクト
 */
function asOnClick_cancelRow(obj) {
    const rowPrefix = $(obj).data("rowPrefix");
    $("#detailTable_loadMeisai tr.row-disabled-" + rowPrefix).removeClass("display-none");
    $("#detailTable_loadMeisai tr.row-enabled-" + rowPrefix).addClass("display-none");
    $("#" + af_prefixedId("settingDisabled", rowPrefix)).prop("disabled", false);
    $("#" + af_prefixedId("settingEnabled", rowPrefix)).prop("disabled", true);
    //初期化
    as_resetRow(rowPrefix);
    as_removeDivValidateAlert(rowPrefix);

    isModified_meisaiForm = true;

    //店舗単価計算
    as_calcTenpoTanka(rowPrefix);
    as_calcNewTenpoTanka(rowPrefix);
}

/**
 * 反映ボタン押下時の処理。
 *
 * @param {object} obj 押下ボタンオブジェクト
 */
function asOnClick_copyRow(obj) {
    const rowPrefix = $(obj).data("rowPrefix");
    //反映情報入力部データを検証する
    if (!afValidate_reflectInformationInputTable()) {
        return;
    }
    //複写
    as_copyRow(rowPrefix);
    as_removeDivValidateAlert(rowPrefix);

    isModified_meisaiForm = true;
}

/**
 * 明細のカレンダーを表示
 *
 * @param {object} obj 押下ボタンオブジェクト
 */
function asOnClick_openCalendar_loadMeisai(obj) {
    const fieldPrefix = $(obj).data("fieldPrefix");
    const calendar = dateObj_loadMeisai.find(dateObj => dateObj["idPrefix"] === fieldPrefix);
    if (calendar) {
        calendar.openCalendar();
    }
}

/**
 * 明細の年月日セレクトの変更時処理
 *
 * @param {object} obj 変更オブジェクト
 */
function asChange_nengappi_loadMeisai(obj) {
    const calendar = dateObj_loadMeisai.find(dateObj => {
        return dateObj["idPrefix"] + "_Y" === obj.id ||
            dateObj["idPrefix"] + "_M" === obj.id ||
            dateObj["idPrefix"] + "_D" === obj.id;
    });
    if (calendar) {
        calendar.setWeekName();
    }
}

/**
 * 反映情報入力部の入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_reflectInformationInputTable() {
    //入力チェック：入力値
    as_validateInput(false);

    //入力チェック：反映情報入力部
    if ($("#reflectInformationInputTable .validate-alert").length > 0) {
        alert("反映情報入力部にエラーが残っているため反映できません。\n各項目のエラーメッセージを確認してください。");
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 明細の入力可能行に反映情報を入力する
 */
function as_copyRows() {
    //入力可能行に複写する
    af_rowPrefixesInCurrentPage().forEach(rowPrefix => {
        if (af_isUpdateRow(rowPrefix)) {
            as_copyRow(rowPrefix);
        }
    });
    as_removeDivValidateAlert();
}

/**
 * 明細の指定行に反映情報を入力する
 *
 * @param {string} rowPrefix 行プレフィックス
 */
function as_copyRow(rowPrefix) {
    //反映元
    const applyStartDate = moment(aspit.getDateByPrefix("applyStartDate"));
    const applyEndDate = moment(aspit.getDateByPrefix("applyEndDate"));
    const honbuTanka = $("#honbuTanka").val();
    const tenpoTanka = $("#tenpoTanka").val();
    const tenpoTankaKubun = $("#tenpoTankaKubun").val();
    const calcTenpoTanka = $("#calcTenpoTanka").text();
    const newTankaStartDate = moment(aspit.getDateByPrefix("newTankaStartDate"));
    const newHonbuTanka = $("#newHonbuTanka").val();
    const newTenpoTanka = $("#newTenpoTanka").val();
    const newTenpoTankaKubun = $("#newTenpoTankaKubun").val();
    const calcNewTenpoTanka = $("#calcNewTenpoTanka").text();
    //反映先
    $("#" + af_prefixedId("applyStartDate", rowPrefix, "Y")).val(applyStartDate.isValid() ? applyStartDate.format("YYYY") : "");
    $("#" + af_prefixedId("applyStartDate", rowPrefix, "M")).val(applyStartDate.isValid() ? applyStartDate.format("MM") : "");
    $("#" + af_prefixedId("applyStartDate", rowPrefix, "D")).val(applyStartDate.isValid() ? applyStartDate.format("DD") : "");
    $("#" + af_prefixedId("applyEndDate", rowPrefix, "Y")).val(applyEndDate.isValid() ? applyEndDate.format("YYYY") : "");
    $("#" + af_prefixedId("applyEndDate", rowPrefix, "M")).val(applyEndDate.isValid() ? applyEndDate.format("MM") : "");
    $("#" + af_prefixedId("applyEndDate", rowPrefix, "D")).val(applyEndDate.isValid() ? applyEndDate.format("DD") : "");
    $("#" + af_prefixedId("honbuTanka", rowPrefix)).val(honbuTanka);
    $("#" + af_prefixedId("tenpoTanka", rowPrefix)).val(tenpoTanka);
    $("#" + af_prefixedId("tenpoTankaKubun", rowPrefix)).val(tenpoTankaKubun);
    $("#" + af_prefixedId("calcTenpoTanka", rowPrefix)).text(calcTenpoTanka);
    $("#" + af_prefixedId("newTankaStartDate", rowPrefix, "Y")).val(newTankaStartDate.isValid() ? newTankaStartDate.format("YYYY") : "");
    $("#" + af_prefixedId("newTankaStartDate", rowPrefix, "M")).val(newTankaStartDate.isValid() ? newTankaStartDate.format("MM") : "");
    $("#" + af_prefixedId("newTankaStartDate", rowPrefix, "D")).val(newTankaStartDate.isValid() ? newTankaStartDate.format("DD") : "");
    $("#" + af_prefixedId("newHonbuTanka", rowPrefix)).val(newHonbuTanka);
    $("#" + af_prefixedId("newTenpoTanka", rowPrefix)).val(newTenpoTanka);
    $("#" + af_prefixedId("newTenpoTankaKubun", rowPrefix)).val(newTenpoTankaKubun);
    $("#" + af_prefixedId("calcNewTenpoTanka", rowPrefix)).text(calcNewTenpoTanka);
}


/**
 * 指定の行を初期化する
 *
 * @param {string} rowPrefix 行プレフィックス
 */
function as_resetRow(rowPrefix) {
    //初期値
    const applyStartDate = moment($("#" + af_prefixedId("hidApplyStartDate", rowPrefix)).val());
    const applyEndDate = moment($("#" + af_prefixedId("hidApplyEndDate", rowPrefix)).val());
    const honbuTanka = $("#" + af_prefixedId("hidHonbuTanka", rowPrefix)).val();
    const tenpoTanka = $("#" + af_prefixedId("hidTenpoTanka", rowPrefix)).val();
    const tenpoTankaKubun = $("#" + af_prefixedId("hidTenpoTankaKubun", rowPrefix)).val();
    const newTankaStartDate = moment($("#" + af_prefixedId("hidNewTankaStartDate", rowPrefix)).val());
    const newHonbuTanka = $("#" + af_prefixedId("hidNewHonbuTanka", rowPrefix)).val();
    const newTenpoTanka = $("#" + af_prefixedId("hidNewTenpoTanka", rowPrefix)).val();
    const newTenpoTankaKubun = $("#" + af_prefixedId("hidNewTenpoTankaKubun", rowPrefix)).val();
    $("#" + af_prefixedId("applyStartDate", rowPrefix, "Y")).val(applyStartDate.isValid() ? applyStartDate.format("YYYY") : "");
    $("#" + af_prefixedId("applyStartDate", rowPrefix, "M")).val(applyStartDate.isValid() ? applyStartDate.format("MM") : "");
    $("#" + af_prefixedId("applyStartDate", rowPrefix, "D")).val(applyStartDate.isValid() ? applyStartDate.format("DD") : "");
    $("#" + af_prefixedId("applyEndDate", rowPrefix, "Y")).val(applyEndDate.isValid() ? applyEndDate.format("YYYY") : "");
    $("#" + af_prefixedId("applyEndDate", rowPrefix, "M")).val(applyEndDate.isValid() ? applyEndDate.format("MM") : "");
    $("#" + af_prefixedId("applyEndDate", rowPrefix, "D")).val(applyEndDate.isValid() ? applyEndDate.format("DD") : "");
    $("#" + af_prefixedId("honbuTanka", rowPrefix)).val(honbuTanka);
    $("#" + af_prefixedId("tenpoTanka", rowPrefix)).val(tenpoTanka);
    $("#" + af_prefixedId("tenpoTankaKubun", rowPrefix)).val(tenpoTankaKubun);
    $("#" + af_prefixedId("newTankaStartDate", rowPrefix, "Y")).val(newTankaStartDate.isValid() ? newTankaStartDate.format("YYYY") : "");
    $("#" + af_prefixedId("newTankaStartDate", rowPrefix, "M")).val(newTankaStartDate.isValid() ? newTankaStartDate.format("MM") : "");
    $("#" + af_prefixedId("newTankaStartDate", rowPrefix, "D")).val(newTankaStartDate.isValid() ? newTankaStartDate.format("DD") : "");
    $("#" + af_prefixedId("newHonbuTanka", rowPrefix)).val(newHonbuTanka);
    $("#" + af_prefixedId("newTenpoTanka", rowPrefix)).val(newTenpoTanka);
    $("#" + af_prefixedId("newTenpoTankaKubun", rowPrefix)).val(newTenpoTankaKubun);
}

/**
 * 行プレフィックスを要素IDに付加する
 *
 * @param {string} vId               要素ID
 * @param {string} vRowPrefix        行プレフィックス。未指定の場合、反映情報入力部の要素IDを返す想定
 * @param {string|array} [vOptional] 行プレフィックス以降の文字列
 * @returns {string} 行プレフィックス付加要素ID
 */
function af_prefixedId(vId, vRowPrefix, vOptional) {
    let arr = [vId];
    let xOptional = vOptional;
    if (vRowPrefix !== null && vRowPrefix !== undefined && vRowPrefix !== "") {
        arr.push(vRowPrefix);
    }
    if (xOptional === null || xOptional === undefined) {
        xOptional = [];
    }
    if (!$.isArray(xOptional)) {
        xOptional = [xOptional];
    }
    return [...arr, ...xOptional].join("_");
}

/**
 * 現在ページの行プレフィックスを全て取得する
 *
 * @return {array} 行プレフィックスリスト
 */
function af_rowPrefixesInCurrentPage() {
    const p = [];
    const $rowPrefixes = $("#detailTable_loadMeisai input.row-prefix");
    for (let i = 0; i < $rowPrefixes.length; i++) {
        p.push($rowPrefixes.eq(i).val());
    }
    return p;
}

/**
 * 指定の行が更新対象かどうか判定する
 *
 * @param {string} rowPrefix 行プレフィックス
 * @return {boolean} 更新対象のときtrue
 */
function af_isUpdateRow(rowPrefix) {
    return !$("#detailTable_loadMeisai tr.row-enabled-" + rowPrefix).eq(0).hasClass("display-none");
}

//endregion

//region 入力チェック関連

/**
 * エラーメッセージ要素を削除する
 *
 * @param {string} [rowPrefix] 行プレフィックス。未指定時は明細全体を対象にする
 */
function as_removeDivValidateAlert(rowPrefix) {
    let $target = $("#detailTable_loadMeisai");
    if (rowPrefix !== null && rowPrefix !== undefined) {
        $target = $target.find(".row-enabled-" + rowPrefix);
    }
    $target.find(".validate-alert").remove();
}

/**
 * 入力値の検証
 *
 * ・反映情報入力部または明細部の入力項目を変更した、更新または反映する際に呼ばれる。
 * ・引数の要素ID別に検証する。
 * ・入力内容が妥当である場合に相関チェックを実施する。
 * ・異常時は該当する要素IDと同じテーブルセルにエラーメッセージ要素を追加し表示する。
 * （検証内容）
 *     - 適用開始日：[必須]、日付
 *     - 適用終了日：日付、相関 => 適用開始日以降
 *     - 本部単価：[必須]、数値、桁数
 *     - 店舗単価：[必須]、数値、桁数
 *     - 新単価開始日：日付、相関 => 本部新単価または店舗新単価入力時は必須, 適用開始日以降
 *     - 本部新単価：数値、桁数、相関 => 新単価開始日入力時は必須
 *     - 店舗新単価：数値、桁数、相関 => 新単価開始日入力時は必須
 *
 * @param {boolean} isChange 入力値の変更時
 * @param {string} [objId] 要素ID。未指定時は全項目を検証する
 * @param {string} [rowPrefix] 行プレフィックス。未指定時は反映情報入力部を検証する
 */
function as_validateInput(isChange, objId, rowPrefix) {

    /**
     * エラーメッセージ要素を追加する
     *
     * @param {object} $target 対象オブジェクト
     * @param {string} message メッセージ
     */
    const appendDivValidateAlert = ($target, message) => {
        $target.parents("td").append("<div class='validate-alert'>" + message + "</div>");
    };

    /**
     * エラーメッセージ要素を削除する
     *
     * @param {object} $target 対象オブジェクト
     */
    const removeDivValidateAlert = ($target) => {
        $target.parents("td").find(".validate-alert").remove();
    };

    /**
     * 必須チェック
     *
     * @param {object} $target 対象オブジェクト
     * @param {string} [value] 検証値
     * @returns {boolean} 妥当な場合true
     */
    const validateRequire = ($target, value) => {
        let valid = true;
        let xValue = value;
        if (xValue === null || xValue === undefined) {
            xValue = $target.val();
        }
        if (!aspit.notEmpty(xValue)) {
            appendDivValidateAlert($target, getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "").slice(1));
            valid = false;
        }
        return valid;
    };

    /**
     * 数値の妥当性チェック
     *
     * @param {object} $target 対象オブジェクト
     * @param {number} intDigit 整数部桁数
     * @param {number} decDigit 小数部桁数
     * @returns {boolean} 妥当な場合true
     */
    const validateNumeric = ($target, intDigit, decDigit) => {
        let valid = true;
        const xValue = aspit.convertByRule($target.val(), {"removeComma": true});
        $target.val(xValue);

        if (xValue === "") {
            //空文字はOK
            return true;
        }
        //数値チェック
        if (!aspit.isValidNumeric(xValue)) {
            appendDivValidateAlert($target, getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "").slice(1));
            valid = false;
        }
        //正数チェック
        if (xValue < 0) {
            appendDivValidateAlert($target, "正数を入力してください。");
            valid = false;
        }

        if (valid) {
            const numericData = aspit.getNumericData("" + (xValue - 0));
            //整数部桁数チェック
            if (numericData["intDigit"] > intDigit) {
                appendDivValidateAlert($target, getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_DIGIT, "").slice(1));
                valid = false;
            }
            //小数部桁数チェック
            if (numericData["decDigit"] > decDigit) {
                appendDivValidateAlert($target, getAspitMessage(CODE_VALIDATE_OUT_OF_DEC_DIGIT, "", decDigit).slice(1));
                valid = false;
            }

            if (valid) {
                $target.val(aspit.numberFormat(numericData["value"], decDigit, true));
            }
        }
        return valid;
    };

    /**
     * 日付の妥当性チェック
     *
     * @param {object} $target 対象オブジェクト
     * @param {string} y 年
     * @param {string} m 月
     * @param {string} d 日
     * @returns {boolean} 妥当な場合true
     */
    const validateDate = ($target, y, m, d) => {
        let valid = true;
        //日付チェック
        if (!aspit.isValidDate(y, m, d)) {
            appendDivValidateAlert($target, getAspitMessage(CODE_VALIDATE_NOT_A_DATE, "").slice(1));
            valid = false;
        }
        //年範囲チェック
        if ((y < MIN_YEAR || y > MAX_YEAR) && y !== "") {
            appendDivValidateAlert($target, getAspitMessage(CODE_VALIDATE_OUT_OF_YEAR_RANGE, "", MIN_YEAR, MAX_YEAR).slice(2));
            valid = false;
        }
        return valid;
    };

    /**
     * 適用開始日の検証
     */
    const validateApplyStartDate = () => {
        const $y = $("#" + af_prefixedId("applyStartDate", rowPrefix, "Y"));
        const $m = $("#" + af_prefixedId("applyStartDate", rowPrefix, "M"));
        const $d = $("#" + af_prefixedId("applyStartDate", rowPrefix, "D"));
        const xApplyStartDate = aspit.getDateByPrefix(af_prefixedId("applyStartDate", rowPrefix));
        removeDivValidateAlert($y);

        if (!isChange) {
            //必須チェック
            if (!validateRequire($y, xApplyStartDate)) {
                return;
            }
        }
        //日付の妥当性チェック
        validateDate($y, $y.val(), $m.val(), $d.val());
    };

    /**
     * 適用終了日の検証
     */
    const validateApplyEndDate = () => {
        const $y = $("#" + af_prefixedId("applyEndDate", rowPrefix, "Y"));
        const $m = $("#" + af_prefixedId("applyEndDate", rowPrefix, "M"));
        const $d = $("#" + af_prefixedId("applyEndDate", rowPrefix, "D"));
        const xApplyStartDate = aspit.getDateByPrefix(af_prefixedId("applyStartDate", rowPrefix));
        const xApplyEndDate = aspit.getDateByPrefix(af_prefixedId("applyEndDate", rowPrefix));
        removeDivValidateAlert($y);
        //日付の妥当性チェック
        if (!validateDate($y, $y.val(), $m.val(), $d.val())) {
            return;
        }

        //相関チェック：適用開始日＜＝適用終了日
        if (xApplyStartDate !== "" && xApplyEndDate !== "") {
            if (moment(xApplyStartDate).isAfter(moment(xApplyEndDate), "day")) {
                appendDivValidateAlert($y, getAspitMessage(CODE_VALIDATE_REVERSE_DATE, "").slice(1));
            }
        }
    };

    /**
     * 本部単価の検証
     */
    const validateHonbuTanka = () => {
        const $honbuTanka = $("#" + af_prefixedId("honbuTanka", rowPrefix));
        removeDivValidateAlert($honbuTanka);

        if (!isChange) {
            //必須チェック
            if (!validateRequire($honbuTanka)) {
                return;
            }
        }
        //数値の妥当性チェック
        validateNumeric($honbuTanka, 7, 2);
    };

    /**
     * 店舗単価の検証
     */
    const validateTenpoTanka = () => {
        const $tenpoTanka = $("#" + af_prefixedId("tenpoTanka", rowPrefix));
        const isUpRate = $("#" + af_prefixedId("tenpoTankaKubun", rowPrefix)).val() === "0";
        removeDivValidateAlert($tenpoTanka);

        if (!isChange) {
            //必須チェック
            if (!validateRequire($tenpoTanka)) {
                return;
            }
        }
        //数値の妥当性チェック
        validateNumeric($tenpoTanka, isUpRate ? 3 : 7, 2);
    };

    /**
     * 新単価開始日の検証
     */
    const validateNewTankaStartDate = () => {
        const $y = $("#" + af_prefixedId("newTankaStartDate", rowPrefix, "Y"));
        const $m = $("#" + af_prefixedId("newTankaStartDate", rowPrefix, "M"));
        const $d = $("#" + af_prefixedId("newTankaStartDate", rowPrefix, "D"));
        const xNewHonbuTanka = $("#" + af_prefixedId("newHonbuTanka", rowPrefix)).val();
        const xNewTenpoTanka = $("#" + af_prefixedId("newTenpoTanka", rowPrefix)).val();
        const xApplyStartDate = aspit.getDateByPrefix(af_prefixedId("applyStartDate", rowPrefix));
        const xNewTankaStartDate = aspit.getDateByPrefix(af_prefixedId("newTankaStartDate", rowPrefix));
        removeDivValidateAlert($y);
        //日付の妥当性チェック
        if (!validateDate($y, $y.val(), $m.val(), $d.val())) {
            return;
        }
        //相関チェック：新単価開始日が必須
        if (+xNewHonbuTanka > 0 || +xNewTenpoTanka > 0) {
            validateRequire($y, xNewTankaStartDate);
        }
        //相関チェック：新単価開始日＞＝取扱開始日
        if (xApplyStartDate !== "" && xNewTankaStartDate !== "") {
            if (moment(xApplyStartDate).isAfter(moment(xNewTankaStartDate), "day")) {
                appendDivValidateAlert($y, "適用開始日以降の日付を入力してください。");
            }
        }
    };

    /**
     * 本部新単価の検証
     */
    const validateNewHonbuTanka = () => {
        const $newHonbuTanka = $("#" + af_prefixedId("newHonbuTanka", rowPrefix));
        const xNewTankaStartDate = aspit.getDateByPrefix(af_prefixedId("newTankaStartDate", rowPrefix));
        removeDivValidateAlert($newHonbuTanka);

        //数値の妥当性チェック
        if (!validateNumeric($newHonbuTanka, 7, 2)) {
            return;
        }
        //相関チェック：新単価が必須
        if (xNewTankaStartDate !== "") {
            validateRequire($newHonbuTanka);
        }
    };

    /**
     * 店舗新単価の検証
     */
    const validateNewTenpoTanka = () => {
        const $newTenpoTanka = $("#" + af_prefixedId("newTenpoTanka", rowPrefix));
        const isUpRate = $("#" + af_prefixedId("newTenpoTankaKubun", rowPrefix)).val() === "0";
        const xNewTankaStartDate = aspit.getDateByPrefix(af_prefixedId("newTankaStartDate", rowPrefix));
        removeDivValidateAlert($newTenpoTanka);

        //数値の妥当性チェック
        if (!validateNumeric($newTenpoTanka, isUpRate ? 3 : 7, 2)) {
            return;
        }
        //相関チェック：新単価が必須
        if (xNewTankaStartDate !== "") {
            validateRequire($newTenpoTanka);
        }
    };

    // 確認フェーズなら入力チェックしない
    if (!IS_INPUT_PHASE) {
        return;
    }

    switch (objId) {
        case af_prefixedId("applyStartDate", rowPrefix, "Y"):
        case af_prefixedId("applyStartDate", rowPrefix, "M"):
        case af_prefixedId("applyStartDate", rowPrefix, "D"):
            //適用開始日
            validateApplyStartDate();
            //適用終了日
            validateApplyEndDate();
            //新単価開始日
            validateNewTankaStartDate();
            break;
        case af_prefixedId("applyEndDate", rowPrefix, "Y"):
        case af_prefixedId("applyEndDate", rowPrefix, "M"):
        case af_prefixedId("applyEndDate", rowPrefix, "D"):
            //適用終了日
            validateApplyEndDate();
            break;
        case af_prefixedId("honbuTanka", rowPrefix):
            //本部単価
            validateHonbuTanka();
            break;
        case af_prefixedId("tenpoTanka", rowPrefix):
        case af_prefixedId("tenpoTankaKubun", rowPrefix):
            //店舗単価
            validateTenpoTanka();
            break;
        case af_prefixedId("newTankaStartDate", rowPrefix, "Y"):
        case af_prefixedId("newTankaStartDate", rowPrefix, "M"):
        case af_prefixedId("newTankaStartDate", rowPrefix, "D"):
            //新単価開始日
            validateNewTankaStartDate();
            //本部新単価
            validateNewHonbuTanka();
            //店舗新単価
            validateNewTenpoTanka();
            break;
        case af_prefixedId("newHonbuTanka", rowPrefix):
            //新単価開始日
            validateNewTankaStartDate();
            //本部新単価
            validateNewHonbuTanka();
            break;
        case af_prefixedId("newTenpoTanka", rowPrefix):
        case af_prefixedId("newTenpoTankaKubun", rowPrefix):
            //新単価開始日
            validateNewTankaStartDate();
            //店舗新単価
            validateNewTenpoTanka();
            break;
        default:
            //全項目
            validateApplyStartDate();
            validateApplyEndDate();
            validateHonbuTanka();
            validateTenpoTanka();
            validateNewTankaStartDate();
            validateNewHonbuTanka();
            validateNewTenpoTanka();
    }
}

//endregion

//region 店舗単価関連


/**
 * 本部単価⇒店舗単価の反映
 *
 * @param {string} honbuTanka 本部単価
 * @param {Object} tenpoTankaObj 店舗単価オブジェクト
 * @param {Object} tankaKubunObj 単価適用区分オブジェクト
 */
function as_overWriteTenpoTanka(honbuTanka, tenpoTankaObj, tankaKubunObj) {
    if (IS_AUTO_REFLECT_TENPO_TANKA) {
        //店舗単価を強制自動反映する場合、店舗単価を本部単価の入力値、店舗単価適用区分を「固定金額」にする。
        tenpoTankaObj.val(honbuTanka);
        tankaKubunObj.val("2");
        tenpoTankaObj.trigger("change");
    } else if (tankaKubunObj.val() === "2" && (tenpoTankaObj.val() === "" || tenpoTankaObj.val() - 0 === 0)) {
        //店舗単価適用区分が「固定金額」かつ店舗単価が未入力（もしくは0）の場合、店舗単価を本部単価の入力値にする。
        tenpoTankaObj.val(honbuTanka);
        tenpoTankaObj.trigger("change");
    }
}

/**
 * 業者店舗旧単価の計算（明細部）
 *
 * @param {string} rowPrefix 行プレフィックス
 */
function as_calcTenpoTanka(rowPrefix) {
    as_calculateTenpoTanka(
        $("#" + af_prefixedId("honbuTanka", rowPrefix)).val(),
        $("#" + af_prefixedId("tenpoTanka", rowPrefix)).val(),
        $("#" + af_prefixedId("tenpoTankaKubun", rowPrefix)).val(),
        $("#" + af_prefixedId("calcTenpoTanka", rowPrefix)));
}

/**
 * 業者店舗新単価の計算（明細部）
 *
 * @param {string} rowPrefix 行プレフィックス
 */
function as_calcNewTenpoTanka(rowPrefix) {
    as_calculateTenpoTanka(
        $("#" + af_prefixedId("newHonbuTanka", rowPrefix)).val(),
        $("#" + af_prefixedId("newTenpoTanka", rowPrefix)).val(),
        $("#" + af_prefixedId("newTenpoTankaKubun", rowPrefix)).val(),
        $("#" + af_prefixedId("calcNewTenpoTanka", rowPrefix)));
}

/**
 * 企業店舗旧単価／企業店舗新単価の計算（明細部）
 *
 * @param {string} rowPrefix 行プレフィックス
 */
function as_calcKigyoTenpoTankaValues(rowPrefix) {
    as_calculateTenpoTanka(
        $("#" + af_prefixedId("kigyoHonbuTanka", rowPrefix)).val(),
        $("#" + af_prefixedId("kigyoTenpoTanka", rowPrefix)).val(),
        $("#" + af_prefixedId("kigyoTenpoTankaKubun", rowPrefix)).val(),
        $("#" + af_prefixedId("calcKigyoTenpoTanka", rowPrefix)));
    as_calculateTenpoTanka(
        $("#" + af_prefixedId("kigyoNewHonbuTanka", rowPrefix)).val(),
        $("#" + af_prefixedId("kigyoNewTenpoTanka", rowPrefix)).val(),
        $("#" + af_prefixedId("kigyoNewTenpoTankaKubun", rowPrefix)).val(),
        $("#" + af_prefixedId("calcKigyoNewTenpoTanka", rowPrefix)));
}

/**
 * 店舗単価の計算を行う
 *
 * @param {string} honbuTanka 本部単価
 * @param {string} tenpoTanka 店舗単価
 * @param {string} tenpoTankaKubun 店舗単価適用区分
 * @param {object} $target 対象オブジェクト
 */
function as_calculateTenpoTanka(honbuTanka, tenpoTanka, tenpoTankaKubun, $target) {
    const value = aspit.calculateTenpoTanka(honbuTanka, tenpoTankaKubun, tenpoTanka, false);
    $target.text("(" + aspit.numberFormat(isNaN(value) ? 0 : value, 2) + ")");
}

//endregion

//region updateRecords用の関数（更新処理）

/**
 * updateRecordsボタン押下時処理。
 */
function asOnClick_updateRecords() {
    asHideMainMessage();
    //入力内容を検証する
    if (!afValidate_updateRecords()) {
        return;
    }
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    /**
     * ★ポップアップ元画面の関数が見つからない警告を抑止する★
     * @typedef {Object} parent.owner
     * @property {function} asModifyMeisaiForm
     */
    if (aspit.isFunction(parent.opener.asModifyMeisaiForm)) {
        // 呼び出し元画面の編集フラグを立てる
        parent.opener.asModifyMeisaiForm();
    }

    //更新実行
    as_updateRecords(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateRecords() {
    if (!afValidateMeisai_loadMeisai()) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateRecords(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateRecords").addClass("display-none");
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateRecords"
        , url: URL_UPDATE_RECORDS
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //コマンドボタンを表示
            $("#commandUpdateRecords").removeClass("display-none");
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
