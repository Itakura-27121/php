/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global URL_PREVIEW: false */
/*global URL_WAIT_PREVIEW: false */
/*global URL_LOAD_HISTORY_LAYER: false */
/*global IS_TENPO: false */

/**
 * 「買掛元帳」画面用JavaScriptファイル
 *
 * @version Rev 19.4.16  No.18_015 軽減税率対応(s-57) 新規作成 by 白水
 * @version Rev 19.6.26  No.18_015 軽減税率対応(s-57) by 松尾
 * @version Rev 23.3.9  V2A9-419 iOS16・Android12対応(s-1161) by 川上
 * @version Rev 23.6.22  V2A9-464 適格請求書事業者管理機能の追加（s-1213） by 吉田
 * @version Rev 24.12.17  V2A9-1010 仕入先営業所毎の消費税計算対応（s-1303） by 吉田
 */

/**
 * データフォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} targetDateMethod
 * @property {Object} subtotalGyotaiCheckBox
 * @property {Object} subtotalChikuCheckBox
 * @property {Object} subtotalTenpoCheckBox
 * @property {Object} subtotalBumonCheckBox
 * @property {Object} subtotalEigyoushoCheckBox
 * @property {Object} subtotalKamokuCheckBox
 * @property {Object} subtotalDenpyoCheckBox
 * @property {Object} minAmount
 * @property {Object} maxAmount
 */

//DateObj
var dateTargetDateFrom;
var dateTargetDateTo;
//セレクトボックス用のDeferredインタフェース
var dfd_shiiresaki;
var dfd_tenpo;
var dfd_gyotai;
var dfd_chiku;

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
            case "commandPreview":
                //プレビュー（コマンドリスト）
                asOnClick_preview();
                break;
            case "commandLoadHistoryLayer":
                //履歴レイヤ（コマンドリスト）
                asOnClick_loadHistoryLayer();
                break;
            case "commandConfigurePdf":
                //帳票設定（コマンドリスト）
                aspit.openConfigurePdfLayer();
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
            case "img_targetDateFrom_calender":
                //日付範囲(From)（抽出条件コンテンツ・カレンダー） '%>
                dateTargetDateFrom.openCalendar();
                break;
            case "img_targetDateTo_calender":
                //日付範囲(To)（抽出条件コンテンツ・カレンダー） '%>
                dateTargetDateTo.openCalendar();
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //仕入先セレクト用
    var shiiresakiCriteriaFactory = function () {
        return {
            "flagRefineOnlyKigyo": "1"
        };
    };
    dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresaki", "#shiiresaki", "code", "name", shiiresakiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての仕入先"
    }]);
    //店舗セレクト用
    var tenpoCriteriaFactory = function () {
        return {};
    };
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "code", "name", tenpoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての店舗"
    }]);
    //業態セレクト用
    var gyotaiCriteriaFactory = function () {
        return {};
    };
    dfd_gyotai = aspit.createSelectboxDeferred("gyotai", "#gyotai", "code", "name", gyotaiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての業態"
    }]);
    //地区セレクト用
    var chikuCriteriaFactory = function () {
        return {};
    };
    dfd_chiku = aspit.createSelectboxDeferred("chiku", "#chiku", "code", "name", chikuCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての地区"
    }]);

    /*--------------------
     * 検索レイヤ表示用
     */
    //仕入先検索レイヤ
    aspit.addSearchLayer("shiiresaki", "#idShiiresakiSearch", 1, "#shiiresaki", "code", "name", shiiresakiCriteriaFactory);
    //店舗検索レイヤ
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "code", "name", tenpoCriteriaFactory);
    //業態検索レイヤ
    aspit.addSearchLayer("gyotai", "#idGyotaiSearch", 1, "#gyotai", "code", "name", gyotaiCriteriaFactory);
    //地区検索レイヤ
    aspit.addSearchLayer("chiku", "#idChikuSearch", 1, "#chiku", "code", "name", chikuCriteriaFactory);

    /*--------------------
     * DateObj取得
     */
    dateTargetDateFrom = aspit.getDateObj("targetDateFrom", "対象日(From)");
    dateTargetDateFrom.minYear = MIN_YEAR;
    dateTargetDateFrom.maxYear = MAX_YEAR;
    dateTargetDateTo = aspit.getDateObj("targetDateTo", "対象日(To)");
    dateTargetDateTo.minYear = MIN_YEAR;
    dateTargetDateTo.maxYear = MAX_YEAR;

    /*--------------------
     * 検索フォームイベント割り当て
     */
    // 検索フォーム：日付範囲
    $(document).on("change", "#targetDateFrom_Y, #targetDateFrom_M, #targetDateFrom_D", function () {
        dateTargetDateFrom.setWeekName();
    });
    $(document).on("change", "#targetDateTo_Y, #targetDateTo_M, #targetDateTo_D", function () {
        dateTargetDateTo.setWeekName();
    });
    //検索フォーム：買掛元帳の対象日・指定方法
    $(document).on("change", "#searchForm input[name=targetDateMethod]", asToggleTargetDate);
    //検索フォーム：買掛元帳の明細出力内容
    $(document).on("change", "#searchForm input[name=meisaiOutputContentsMethod]", asChangeMeisaiOutputContentsMethod);
    //検索フォーム：買掛元帳の小計表示：業態小計・チェック
    $(document).on("change", "#searchForm input[name=subtotalGyotaiCheckBox]", asChangeSubtotalGyotaiCheckBox);
    //検索フォーム：買掛元帳の小計表示：地区小計・チェック
    $(document).on("change", "#searchForm input[name=subtotalChikuCheckBox]", asChangeSubtotalChikuCheckBox);
    //検索フォーム：買掛元帳の小計表示：店舗小計・チェック
    $(document).on("change", "#searchForm input[name=subtotalTenpoCheckBox]", asChangeSubtotalTenpoCheckBox);
    //検索フォーム：買掛元帳の小計表示：部門小計・チェック
    $(document).on("change", "#searchForm input[name=subtotalBumonCheckBox]", asChangeSubtotalBumonCheckBox);
    //検索フォーム：買掛元帳の小計表示：営業所小計・チェック
    $(document).on("change", "#searchForm input[name=subtotalEigyoushoCheckBox]", asChangeSubtotalEigyoushoCheckBox);
    /*--------------------
    * 出力履歴レイヤーイベント割り当て
    */
    $(document).on("click", "#tabArea_loadHistoryLayer .criteria-tab-item-off", function () {
        asOnClick_loadHistoryLayer_tab(this);
    });
    $(document).on("click", "#downloadTable_loadHistoryLayer .show-detail", function () {
        asOnClick_loadHistoryLayer_detailLink(this);
    });
    $(document).on("click", "#detailArea_loadHistoryLayer .preview-download-button", function () {
        var shoriId = $(this).parent().find(".shoriId").val();
        aspit.showPdfByPreviewLog(shoriId, "買掛元帳");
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
    //曜日セット
    dateTargetDateFrom.setWeekName();
    dateTargetDateTo.setWeekName();
    //クッキー値の適用
    asLoadCookie();
    //表示制御
    asChangeSubtotalGyotaiCheckBox();
    asChangeSubtotalChikuCheckBox();
    asChangeSubtotalTenpoCheckBox();
    asChangeSubtotalBumonCheckBox();
    asChangeSubtotalEigyoushoCheckBox();
    asChangeMeisaiOutputContentsMethod();
    asToggleTargetDate();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandPreview,#commandLoadHistoryLayer,#commandConfigurePdf").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    $("#shiiresaki, #tenpo, #gyotai, #chiku").empty();
    // 仕入先 -> 店舗、業態、地区
    dfd_shiiresaki()
        .then(function () {
            if (!IS_TENPO) {
                return jQuery.when(
                    dfd_tenpo()
                    , dfd_gyotai()
                    , dfd_chiku()
                );
            }
        })
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        })
        .always(aspit.closeLoadingWait);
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

/**
 * クッキーを保存する。
 *
 * ・明細出力内容（店舗合計／部門合計／仕入先合計／仕入先合計（適格請求書事業者表示有）／営業所合計／科目合計／伝票合計（店舗部門順）／伝票合計（仕入先営業所順）／伝票明細（店舗部門順）／伝票明細（仕入先営業所順））
 * ・金額表示（本部金額／店舗金額）
 */
function asSaveCookie() {
    aspit.saveCookie("kingakuDisplayKubun", $(searchForm.kingakuDisplayKubun).filter(":checked").val());
    aspit.saveCookie("meisaiOutputContentsMethod", $(searchForm.meisaiOutputContentsMethod).filter(":checked").val());
}

/**
 * クッキーを読み込む。
 *
 * ・明細出力内容（店舗合計／部門合計／仕入先合計／仕入先合計（適格請求書事業者表示有）／営業所合計／科目合計／伝票合計（店舗部門順）／伝票合計（仕入先営業所順）／伝票明細（店舗部門順）／伝票明細（仕入先営業所順））
 * ・金額表示選択（本部金額／店舗金額）
 */
function asLoadCookie() {
    $(searchForm.kingakuDisplayKubun).val([aspit.loadCookie("kingakuDisplayKubun", "0")]);
    $(searchForm.meisaiOutputContentsMethod).val([aspit.loadCookie("meisaiOutputContentsMethod", (IS_TENPO ? "2" : "1"))]);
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
 * 対象日の変更時処理。
 */
function asToggleTargetDate() {
    var $targetGetsudo = $("#targetGetsudo");
    var $targetDateFromTo = $("#targetDateFromTo");
    switch ($(searchForm.targetDateMethod).filter(":checked").val()) {
        case "0":
            //月度
            $targetGetsudo.removeClass("display-none");
            $targetDateFromTo.addClass("display-none");
            break;
        case "1":
            //範囲指定
            $targetGetsudo.addClass("display-none");
            $targetDateFromTo.removeClass("display-none");
            break;
    }
}

/**
 * 買掛元帳の小計表示：明細出力内容変更時処理。
 */
function asChangeMeisaiOutputContentsMethod() {
    var xCheckedValue = $(searchForm.meisaiOutputContentsMethod).filter(":checked").val();

    //科目小計
    if (xCheckedValue === "4" || xCheckedValue === "5") {
        //伝票合計（店舗部門順） or 伝票明細（店舗部門順） → 活性
        $(searchForm.subtotalKamokuCheckBox).prop("disabled", false);
    } else {
        //それ以外 → 非活性
        $(searchForm.subtotalKamokuCheckBox).prop("disabled", true);
    }
    //店舗小計
    if (xCheckedValue === "1" || xCheckedValue === "2" || xCheckedValue === "3" || xCheckedValue === "7" || xCheckedValue === "8" || xCheckedValue === "9" || xCheckedValue === "10") {
        //店舗合計 or 部門合計 or 仕入先合計 or 仕入先合計（定期各請求書事業者表示有） or 営業所合計 or 伝票合計（仕入先営業所順） or 伝票明細（仕入先営業所順） → 非活性
        $(searchForm.subtotalTenpoCheckBox).prop("disabled", true);
    } else {
        if(xCheckedValue === "6" && $(searchForm.subtotalEigyoushoCheckBox).prop("checked")){
            //科目合計 かつ 営業所小計がチェックオン → 非活性
            $(searchForm.subtotalTenpoCheckBox).prop("disabled", true);
        }else {
            //それ以外 → 活性
            $(searchForm.subtotalTenpoCheckBox).prop("disabled", false);
        }
    }
    //部門小計
    if ((xCheckedValue === "4" || xCheckedValue === "5" || xCheckedValue === "6") && ($(searchForm.subtotalTenpoCheckBox).prop("checked") || $(searchForm.subtotalTenpoCheckBox).length === 0)) {
        //伝票合計（店舗部門順） or 伝票明細（店舗部門順） or 科目合計 かつ 店舗小計がチェックされている or 店舗ﾛｸﾞｵﾝ時
        if($(searchForm.subtotalTenpoCheckBox).length === 0 && xCheckedValue === "6" && $(searchForm.subtotalEigyoushoCheckBox).prop("checked")){
            //店舗ﾛｸﾞｵﾝ時 かつ 科目合計 かつ 営業所小計がチェックオン → 非活性
            $(searchForm.subtotalBumonCheckBox).prop("disabled", true);
        }else {
            //それ以外 → 活性
            $(searchForm.subtotalBumonCheckBox).prop("disabled", false);
        }
    } else {
            //それ以外 → 非活性
            $(searchForm.subtotalBumonCheckBox).prop("disabled", true);
    }
    //伝票小計
    if (xCheckedValue === "5" || xCheckedValue === "10") {
        //伝票明細（店舗部門順） or 伝票明細（仕入先営業所順） → 活性
        $(searchForm.subtotalDenpyoCheckBox).prop("disabled", false);
    } else {
        //それ以外 → 非活性
        $(searchForm.subtotalDenpyoCheckBox).prop("disabled", true);
    }
    //業態小計、地区小計
    if (xCheckedValue === "3" || xCheckedValue === "7" || xCheckedValue === "8" || xCheckedValue === "9" || xCheckedValue === "10") {
        //仕入先合計 or 仕入先合計（適格請求書事業者表示有） or 営業所合計 or 伝票合計（仕入先営業所順） or 伝票明細（仕入先営業所順）→ 非活性
        $(searchForm.subtotalGyotaiCheckBox).prop("disabled", true);
        $(searchForm.subtotalChikuCheckBox).prop("disabled", true);
        $("#subtotalGyotaiCheckBox, #subtotalChikuCheckBox").filter(":checked").change();
    } else {
        if((xCheckedValue === "1" || xCheckedValue === "2" || xCheckedValue === "6") && $(searchForm.subtotalEigyoushoCheckBox).prop("checked")){
            //（店舗合計 or 部門合計 or 科目合計） かつ 営業所小計がチェックオン → 非活性
            $(searchForm.subtotalGyotaiCheckBox).prop("disabled", true);
            $(searchForm.subtotalChikuCheckBox).prop("disabled", true);
            $("#subtotalGyotaiCheckBox, #subtotalChikuCheckBox").filter(":checked").change();
        }else {
            //それ以外 → 活性
            $(searchForm.subtotalGyotaiCheckBox).prop("disabled", false);
            $(searchForm.subtotalChikuCheckBox).prop("disabled", false);
            $("#subtotalGyotaiCheckBox, #subtotalChikuCheckBox").filter(":checked").change();
        }
    }
    //営業所小計
    if (xCheckedValue === "3" || xCheckedValue === "7" || xCheckedValue === "8" || xCheckedValue === "4" || xCheckedValue === "5") {
        //仕入先合計 or 仕入先合計（適格請求書事業者表示有） or 営業所合計 or 伝票合計（店舗部門順） or 伝票明細（店舗部門順）→ 非活性
        $(searchForm.subtotalEigyoushoCheckBox).prop("disabled", true);
    } else {
        //それ以外
        if (((xCheckedValue === "1" || xCheckedValue === "2" || xCheckedValue === "6") && ($(searchForm.subtotalGyotaiCheckBox).prop("checked") || $(searchForm.subtotalChikuCheckBox).prop("checked")) || (xCheckedValue === "6" && ($(searchForm.subtotalTenpoCheckBox).prop("checked") || $(searchForm.subtotalBumonCheckBox).prop("checked"))))) {
            //((店舗合計 or 部門合計 or 科目合計) かつ （業態小計 or 地区小計がチェックオン)) or (科目合計 かつ (店舗小計 or 部門小計)がチェックオン) → 非活性
            $(searchForm.subtotalEigyoushoCheckBox).prop("disabled", true);
        } else {
            //それ以外 → 活性
            $(searchForm.subtotalEigyoushoCheckBox).prop("disabled", false);
        }
    }
}

/**
 * 買掛元帳の小計表示：業態小計・変更時処理。
 */
function asChangeSubtotalGyotaiCheckBox() {
    if ($(searchForm.subtotalGyotaiCheckBox).filter(":checked").val()) {
        $(searchForm.subtotalChikuCheckBox).prop("disabled", true);
    } else {
        $(searchForm.subtotalChikuCheckBox).prop("disabled", false);
    }
    //営業所小計の制御
    asChangeSubtotalCheckBox_EigyoushoCheckBoxControl(false, $(searchForm.subtotalGyotaiCheckBox).filter(":checked").val());
}

/**
 * 買掛元帳の小計表示：地区小計・変更時処理。
 */
function asChangeSubtotalChikuCheckBox() {
    if ($(searchForm.subtotalChikuCheckBox).filter(":checked").val()) {
        $(searchForm.subtotalGyotaiCheckBox).prop("disabled", true);
    } else {
        $(searchForm.subtotalGyotaiCheckBox).prop("disabled", false);
    }
    //営業所小計の制御
    asChangeSubtotalCheckBox_EigyoushoCheckBoxControl(false, $(searchForm.subtotalChikuCheckBox).filter(":checked").val());
}

/**
 * 買掛元帳の小計表示：店舗小計・変更時処理。
 */
function asChangeSubtotalTenpoCheckBox() {
    var xCheckedValue = $(searchForm.meisaiOutputContentsMethod).filter(":checked").val();
    if ($(searchForm.subtotalTenpoCheckBox).filter(":checked").val() && (xCheckedValue === "4" || xCheckedValue === "5" || xCheckedValue === "6")) {
        $(searchForm.subtotalBumonCheckBox).prop("disabled", false);
    } else {
        $(searchForm.subtotalBumonCheckBox).prop("disabled", true);
    }
    //営業所小計の制御
    asChangeSubtotalCheckBox_EigyoushoCheckBoxControl(false, $(searchForm.subtotalTenpoCheckBox).filter(":checked").val());
}

/**
 * 買掛元帳の小計表示：部門小計・変更時処理。
 */
function asChangeSubtotalBumonCheckBox() {
    if ($(searchForm.subtotalTenpoCheckBox).length === 0) {
        //店舗ﾛｸﾞｵﾝ時のみ処理
        //営業所小計の制御
        asChangeSubtotalCheckBox_EigyoushoCheckBoxControl(false, $(searchForm.subtotalBumonCheckBox).filter(":checked").val());
    }
}

/**
 * 買掛元帳の小計表示：営業所小計・変更時処理。
 */
function asChangeSubtotalEigyoushoCheckBox() {
    //営業所小計の制御
    asChangeSubtotalCheckBox_EigyoushoCheckBoxControl(true, $(searchForm.subtotalEigyoushoCheckBox).filter(":checked").val());
}

/**
 * 買掛元帳の小計表示：小計表示変更時の営業所小計の活性非活性制御処理。
 *
 * @param vChangeSubtotalEigyoushoCheckBox 営業所小計のチェックボックス変更時：true/営業所小計以外の小計表示チェックボックス変更時：false
 * @param vCheckSubtotalCheckBox 対象小計表示チェックオン：1/対象小計表示チェックオフ：0
 */
function asChangeSubtotalCheckBox_EigyoushoCheckBoxControl(vChangeSubtotalEigyoushoCheckBox, vCheckSubtotalCheckBox) {
    var xCheckedValue = $(searchForm.meisaiOutputContentsMethod).filter(":checked").val();
    if (vChangeSubtotalEigyoushoCheckBox) {
        //営業所小計のチェックボックス変更時
        if (vCheckSubtotalCheckBox) {
            //営業所小計チェックオンの場合
            //業態小計、地区小計、店舗小計、部門小計 → 非活性
            $(searchForm.subtotalGyotaiCheckBox).prop("disabled", true);
            $(searchForm.subtotalChikuCheckBox).prop("disabled", true);
            $(searchForm.subtotalTenpoCheckBox).prop("disabled", true);
            $(searchForm.subtotalBumonCheckBox).prop("disabled", true);
            //業態小計、地区小計、店舗小計、部門小計 → チェックを外す
            $(searchForm.subtotalGyotaiCheckBox).prop("checked", false);
            $(searchForm.subtotalChikuCheckBox).prop("checked", false);
            $(searchForm.subtotalTenpoCheckBox).prop("checked", false);
            $(searchForm.subtotalBumonCheckBox).prop("checked", false);
        } else {
            //営業所小計チェックオフの場合
            if (xCheckedValue === "1" || xCheckedValue === "2") {
                //店舗合計 or 部門合計の場合
                //業態小計、地区小計 → 活性
                $(searchForm.subtotalGyotaiCheckBox).prop("disabled", false);
                $(searchForm.subtotalChikuCheckBox).prop("disabled", false);
            } else if (xCheckedValue === "6") {
                //科目合計の場合
                //業態小計、地区小計、店舗小計 → 活性
                $(searchForm.subtotalGyotaiCheckBox).prop("disabled", false);
                $(searchForm.subtotalChikuCheckBox).prop("disabled", false);
                $(searchForm.subtotalTenpoCheckBox).prop("disabled", false);
                if ($(searchForm.subtotalTenpoCheckBox).length === 0) {
                    //店舗ﾛｸﾞｵﾝ時
                    //部門小計 → 活性
                    $(searchForm.subtotalBumonCheckBox).prop("disabled", false);
                } else {
                    //店舗ﾛｸﾞｵﾝではない
                    if ($(searchForm.subtotalTenpoCheckBox).filter(":checked").val()) {
                        //店舗小計にチェックがある場合
                        //部門小計 → 活性
                        $(searchForm.subtotalBumonCheckBox).prop("disabled", false);
                    }
                }
            }
        }
    } else {
        //営業所小計以外の小計表示チェックボックス変更時
        if (xCheckedValue === "1" || xCheckedValue === "2" || xCheckedValue === "6") {
            //店舗合計 or 部門合計 or 科目合計の場合
            if (vCheckSubtotalCheckBox) {
                //チェックオン
                //営業所小計 → 非活性
                $(searchForm.subtotalEigyoushoCheckBox).prop("disabled", true);
            } else {
                //チェックオフ
                if ($(searchForm.subtotalGyotaiCheckBox).filter(":checked").val() || $(searchForm.subtotalChikuCheckBox).filter(":checked").val() || (xCheckedValue === "6" && $(searchForm.subtotalTenpoCheckBox).prop("checked"))) {
                    //業態小計 or 地区小計 or (科目合計 かつ 店舗小計) のいずれかがチェックオンの場合
                    //営業小計 → 非活性のまま
                } else {
                    //業態小計 or 地区小計 or 店舗小計のいずれかもチェックオンではない場合
                    //営業所小計 → 活性
                    $(searchForm.subtotalEigyoushoCheckBox).prop("disabled", false);
                }
            }
        }else{
            //営業所小計 → チェックを外す
            $(searchForm.subtotalEigyoushoCheckBox).prop("checked", false);
        }
    }
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageThinContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageThinContainer").addClass("display-none");
}

//endregion

//region preview用の関数（帳票生成）

/**
 * previewボタン押下時処理。
 *
 * ※waitが定義されていない場合、帳票の内容は確認できません。
 */
function asOnClick_preview() {
    //入力検索条件を検証
    if (!afValidateSearchForm()) {
        return;
    }
    //クッキー値保存
    asSaveCookie();
    asHideMainMessage();
    //hidden値のセット
    asSetHiddenBySearchForm();
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    var xData = aspit.getFormData(searchForm, null, null);
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asOnClick_preview"
        , url: URL_PREVIEW
        , data: xData
        , success: function (jsonOfPdf) { // 正常系処理
            if (jsonOfPdf.resultCode === CODE_SUCCESSFUL) {
                //履歴レイヤを表示
                as_loadHistoryLayer(aspit.getFormData(null, null, null));
                // 5秒後に待ち合わせ処理呼び出し
                setTimeout(function () {
                    as_waitPreview(jsonOfPdf);
                }, 5000);
            } else {
                asShowMainMessage(getAspitMessage(jsonOfPdf.resultCode));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateSearchForm() {
    //対象日：入力チェック
    switch ($(searchForm.targetDateMethod).filter(":checked").val()) {
        case "0":
            //対象日(月度)：必須チェック
            var $targetGetsudo_Y = $("#targetGetsudo_Y");
            var $targetGetsudo_M = $("#targetGetsudo_M");

            if (!aspit.validateNotEmpty($targetGetsudo_Y, "月度")) {
                aspit.setFocus($targetGetsudo_Y);
                return false;
            }
            if (!aspit.validateNotEmpty($targetGetsudo_M, "月度")) {
                aspit.setFocus($targetGetsudo_Y);
                return false;
            }
            break;
        case "1":
            //対象日(範囲指定)：必須チェック
            var $targetGetsudo_From_Y = $("#targetGetsudoFrom_Y");
            var $targetGetsudo_To_Y = $("#targetGetsudoTo_Y");
            if (!aspit.validateDateByPrefix("targetDateFrom", "対象日（開始日）", true, false)) {
                aspit.setFocus($targetGetsudo_From_Y);
                return false;
            }
            if (!aspit.validateDateByPrefix("targetDateTo", "対象日（終了日）", true, false)) {
                aspit.setFocus($targetGetsudo_To_Y);
                return false;
            }
            //対象日(範囲指定)：範囲チェック
            if (!aspit.validateCompareDateByPrefix("targetDateFrom", "targetDateTo", "対象日")) {
                aspit.setFocus($targetGetsudo_From_Y);
                return false;
            }
            break;
    }
    //仕入先名：必須チェック
    var $shiiresaki = $("#shiiresaki");
    if ($shiiresaki.find("option:selected").length === 0) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "仕入先"));
        aspit.setFocus($shiiresaki);
        return false;
    }
    //店舗名：必須チェック
    var $tenpo = $("#tenpo");
    if ($tenpo.length > 0 && $tenpo.find("option:selected").length === 0) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "店舗"));
        aspit.setFocus($tenpo);
        return false;
    }
    //業態名：必須チェック
    var $gyotai = $("#gyotai");
    if ($gyotai.length > 0 && $gyotai.find("option:selected").length === 0) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "業態"));
        aspit.setFocus($gyotai);
        return false;
    }
    //地区名：必須チェック
    var $chiku = $("#chiku");
    if ($chiku.length > 0 && $chiku.find("option:selected").length === 0) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "地区"));
        aspit.setFocus($chiku);
        return false;
    }
    //小計表示：業態と地区が同時に選択されてないかチェック
    var $subtotalGyotaiCheckBox = $("input[name=subtotalGyotaiCheckBox]:checked");
    var $subtotalChikuCheckBox = $("input[name=subtotalChikuCheckBox]:checked");

    if ((!$subtotalGyotaiCheckBox.hasClass("display-none")) && (!$subtotalChikuCheckBox.hasClass("display-none"))) {
        if (($subtotalGyotaiCheckBox.val() === "1") && ($subtotalChikuCheckBox.val() === "1")) {
            alert("業態と地区の両方を有りには選択できません");
            aspit.setFocus($subtotalGyotaiCheckBox);
            return false;
        }
    }
    return true;
}

/**
 * 検索領域のhidden値をセットする
 *
 */
function asSetHiddenBySearchForm() {
    //セレクトボックスの選択値の最初のテキストを取得
    $("#shiiresakiFirstSelected").val($("#shiiresaki").find("option:selected:first").text());
    $("#tenpoFirstSelected").val($("#tenpo").find("option:selected:first").text());
    $("#gyotaiFirstSelected").val($("#gyotai").find("option:selected:first").text());
    $("#chikuFirstSelected").val($("#chiku").find("option:selected:first").text());
}

//endregion

//region waitPreview用の関数（帳票生成待ち合わせ）
/**
 * waitPreviewの処理。
 *
 * @param {Object} jsonOfPdf
 * @typedef {Object} jsonOfPdf
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} batchId
 * @property {string} shoriId
 */
function as_waitPreview(jsonOfPdf) {
    //待ち合わせ
    var xMergeData = [
        {"name": "batchId", "value": jsonOfPdf.batchId}
        ,
        {"name": "shoriId", "value": jsonOfPdf.shoriId}
    ];
    var xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitPreview"
        , url: URL_WAIT_PREVIEW
        , data: xData
        , success: function (json) { // 正常系処理
            if ($("#layerLevel1Container").css("display") === "block") {
                if (json.status < 100) {
                    if (json.status > 0) {
                        $("#shoriStatusDownload_" + jsonOfPdf.shoriId).text("処理中(" + json.status + "/5)");
                    }
                    //毎秒更新チェック
                    setTimeout(function () {
                        as_waitPreview(jsonOfPdf);
                    }, 1000);
                } else {
                    //履歴レイヤを再表示
                    as_loadHistoryLayer(aspit.getFormData(null, null, null));
                }
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadHistoryLayer用の関数（出力履歴レイヤー）

/**
 * loadHistoryLayerボタン押下時処理。
 */
function asOnClick_loadHistoryLayer() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_loadHistoryLayer(aspit.getFormData(null, null, null));
}

/**
 * 履歴レイヤ表示処理。
 *
 * @param {object} vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadHistoryLayer(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadHistoryLayer"
        , url: URL_LOAD_HISTORY_LAYER
        , data: vData
        , success: function () {
            var resultCode = $("#resultCode_loadHistoryLayer").val() - 0;
            initialize_loadHistoryLayer(resultCode);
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

// 履歴レイヤを開いた時刻
var openTimestamp_loadHistoryLayer;

/**
 * 履歴レイヤの初期化処理。
 *
 * @param {numeric} resultCode   結果コード
 */
function initialize_loadHistoryLayer(resultCode) {
    var xLayerLevel = 1;
    switch (resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
            //グローバル変数に格納
            openTimestamp_loadHistoryLayer = $("#openTimestamp_loadHistoryLayer").val();
            var xExistsProcessing = $("#existsProcessing_loadHistoryLayer").val() === "1";
            var $meisaiMassage = $("#meisaiMassage");

            //レイヤを初期化して表示
            if (xExistsProcessing) {
                $meisaiMassage.removeClass("display-none");
            } else {
                $meisaiMassage.addClass("display-none");
            }
            aspit.openLayer(xLayerLevel);

            // 処理中データが存在する場合１分毎に再表示
            if (xExistsProcessing) {
                setTimeout(function () {
                    // 出力履歴レイヤを表示し続けているとき
                    if ($("#layerLevel1Container").css("display") === "block" && openTimestamp_loadHistoryLayer === $("#openTimestamp_loadHistoryLayer").val()) {
                        as_loadHistoryLayer(aspit.getFormData(null, null, null));
                    }
                }, 60000);
            }
            break;
        default:
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
    }
}

/**
 * 履歴レイヤの詳細表示切り替え処理。
 *
 * @param {object} obj 押下されたセルのオブジェクト
 */
function asOnClick_loadHistoryLayer_detailLink(obj) {
    var $targetRow = $(obj).parents("tr").next();
    if ($targetRow.hasClass("display-none")) {
        $targetRow.removeClass("display-none");
    } else {
        $targetRow.addClass("display-none");
    }
}

//endregion
