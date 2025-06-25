/*global formBackToMenu: false */
/*global searchForm: false */
/*global meisaiForm: false */
/*global insertForm: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global URL_LOAD_VIEW02: false */
/*global URL_LOAD_VIEW03: false */
/*global URL_INSERT_VIEW02: false */
/*global URL_INSERT_VIEW03: false */
/*global URL_UPDATE_CHECK_VIEW02: false */
/*global URL_UPDATE_CHECK_VIEW03: false */
/*global URL_GET_OVER_REDUCED_TAX_START_GETSUDO: false */
/*global URL_GET_OVER_TAX_CALC_METHOD_SWITCH_GETSUDO: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} shiiresakiCodeFrom_k
 * @property {Object} houseShiiresakiCodeFrom_k
 * @property {Object} shiiresakiCodeFrom_s
 * @property {Object} houseShiiresakiCodeFrom_s
 * @property {Object} tenpoCodeFrom_s
 * @property {Object} bumonCodeFrom_s
 * @property {Object} eigyoushoCodeFrom_s
 * @property {Object} kamokuCodeFrom_s
 * @property {Object} voucherNumberFrom_s
 * @property {Object} voucherSumAmountFrom_s
 * @property {Object} kigyoShokuzaiCodeFrom_s
 * @property {Object} shiireTankaFrom_s
 * @property {Object} shiireAmountFrom_s
 * @property {Object} shiiresakiCodeTo_k
 * @property {Object} houseShiiresakiCodeTo_k
 * @property {Object} shiiresakiCodeTo_s
 * @property {Object} houseShiiresakiCodeTo_s
 * @property {Object} tenpoCodeTo_s
 * @property {Object} bumonCodeTo_s
 * @property {Object} eigyoushoCodeTo_s
 * @property {Object} kamokuCodeTo_s
 * @property {Object} voucherNumberTo_s
 * @property {Object} voucherSumAmountTo_s
 * @property {Object} kigyoShokuzaiCodeTo_s
 * @property {Object} shiireTankaTo_s
 * @property {Object} shiireAmountTo_s
 * @property {Object} shiiresakiCodeList_k
 * @property {Object} houseShiiresakiCodeList_k
 * @property {Object} shiiresakiCodeList_s
 * @property {Object} houseShiiresakiCodeList_s
 * @property {Object} tenpoCodeList_s
 * @property {Object} bumonCodeList_s
 * @property {Object} eigyoushoCodeList_s
 * @property {Object} kamokuCodeList_s
 * @property {Object} voucherNumberList_s
 * @property {Object} kigyoShokuzaiCodeList_s
 * @property {Object} meisaiOutputContentsMethod_k
 * @property {Object} shiiresakiCodeMethod_k
 * @property {Object} houseShiiresakiCodeMethod_k
 * @property {Object} newPageMethod_s
 * @property {Object} meisaiOutputContentsMethod_s
 * @property {Object} shiiresakiCodeMethod_s
 * @property {Object} houseShiiresakiCodeMethod_s
 * @property {Object} tenpoCodeMethod_s
 * @property {Object} bumonCodeMethod_s
 * @property {Object} eigyoushoCodeMethod_s
 * @property {Object} kamokuCodeMethod_s
 * @property {Object} paymentKubunMethod_s
 * @property {Object} voucherKubunMethod_s
 * @property {Object} voucherIssueKubunMethod_s
 * @property {Object} voucherNumberMethod_s
 * @property {Object} voucherSumAmountMethod_s
 * @property {Object} kigyoShokuzaiCodeMethod_s
 * @property {Object} shiireTankaMethod_s
 * @property {Object} shiireAmountMethod_s
 * @property {Object} subtotalGyotaiCheckBox_k
 * @property {Object} subtotalChikuCheckBox_k
 * @property {Object} subtotalTenpoCheckBox_k
 * @property {Object} subtotalBumonCheckBox_k
 * @property {Object} subtotalEigyoushoCheckBox_k
 * @property {Object} subtotalKamokuCheckBox_k
 * @property {Object} subtotalVoucherCheckBox_k
 * @property {Object} shiiresakiName_k
 * @property {Object} meisaiOutputContentsCheckBox_s
 * @property {Object} meisaiOutputContentsCheckBox2_s
 * @property {Object} subtotalGyotaiCheckBox_s
 * @property {Object} subtotalChikuCheckBox_s
 * @property {Object} subtotalTenpoCheckBox_s
 * @property {Object} subtotalBumonCheckBox_s
 * @property {Object} subtotalEigyoushoCheckBox_s
 * @property {Object} subtotalKamokuCheckBox_s
 * @property {Object} subtotalVoucherCheckBox_s
 * @property {Object} shiiresakiName_s
 * @property {Object} tenpoName_s
 * @property {Object} bumonName_s
 * @property {Object} eigyoushoName_s
 * @property {Object} kamokuName_s
 * @property {Object} remarks_s
 * @property {Object} kigyoShokuzaiName_s
 * @property {Object} summary_s
 * @property {Object} targetDateModeMethod_s
 * @property {Object} targetYMFrom_s_Y
 * @property {Object} targetYMFrom_s_M
 * @property {Object} targetYMTo_s_Y
 * @property {Object} targetYMTo_s_M
 * @property {Object} targetDateFrom_s_Y
 * @property {Object} targetDateFrom_s_M
 * @property {Object} targetDateFrom_s_D
 * @property {Object} targetDateTo_s_Y
 * @property {Object} targetDateTo_s_M
 * @property {Object} targetDateTo_s_D
 * @property {Object} targetYearFrom_k
 * @property {Object} dummyTabPage
 * @property {Object} useReportType
 * @property {Object} useReportStartYM
 * @property {Object} commandType
 * @property {Object} isTenpo
 * @property {Object} pageNumber
 * @property {Object} createDateTime
 * @property {Object} newPageMethod
 * @property {Object} meisaiOutputContentsMethod
 * @property {Object} meisaiOutputContentsCheckBox
 * @property {Object} view03Close
 * @property {Object} view03First
 */

/**
 * 明細フォームの要素定義
 *
 * @typedef {Object} meisaiForm
 * @property {Object} totalPageNumber
 * @property {Object} createDateTime
 * @property {Object} newPageMethod
 * @property {Object} meisaiOutputContentsMethod
 * @property {Object} meisaiOutputContentsCheckBox
 */

/**
 * ダウンロードファイルフォームの要素定義
 *
 * @typedef {Object} downloadFileForm
 * @property {Object} fileName
 * @property {Object} isFileServer
 */

/**
 * 「電子帳簿」画面用JavaScriptファイル
 *
 * @version Rev 18.1.10  No.17_002 電子帳簿保存（s-599） 新規作成 by 岩武
 * @version  Rev 19.7.25  No.18_015 軽減税率対応(s-57) - ③受発注：出力機能 by 村井
 * @version  Rev 25.1.14  V2A9-1010 仕入先営業所毎の消費税計算対応（s-1303） by メーダーヴィ
 * @varsion  Rev 25.6.19  V2A9-1010 仕入先営業所毎の消費税計算対応（s-1303）-テストリリース後対応 by 山下
 */

// 出力タイプ(1:プレビュー、2:ダウンロード、3:出力履歴、4:検索実行)
var OUTPUT_TYPE_PREVIEW = 1;
var OUTPUT_TYPE_DOWNLOAD = 2;
var OUTPUT_TYPE_HISTORY = 3;
var OUTPUT_TYPE_SEARCH = 4;

//DateObj
var targetDateFrom_s;
var targetDateTo_s;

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
    if (!$("#criteriaTable_s").length) {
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
                asOnClickOutputLog(OUTPUT_TYPE_PREVIEW);
                break;
            case "commandDownload":
                //ダウンロード（コマンドリスト）
                asOnClickOutputLog(OUTPUT_TYPE_DOWNLOAD);
                break;
            case "commandOutputLog":
                //出力履歴（コマンドリスト）
                asOnClickOutputLog(OUTPUT_TYPE_HISTORY);
                break;
            case "commandBackToMenu":
                //メニューに戻る（コマンドリスト）
                if (aspit.isFunction(afConfirmForPageClosing) && !afConfirmForPageClosing()) {
                    break;
                }
                formBackToMenu.submit();
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                aspit.toggleSearchBlock();
                break;
            case "criteriaTab_k":
            case "criteriaTab_s":
                asOnClickTab(this);
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "img_targetDateFrom_s_calender":
                //更新日付(From)（抽出条件コンテンツ・カレンダー） '%>
                targetDateFrom_s.openCalendar();
                break;
            case "img_targetDateTo_s_calender":
                //更新日付(To)（抽出条件コンテンツ・カレンダー） '%>
                targetDateTo_s.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClickSearchExecute();
                break;
            case "pageFirst":
                //最初のページ（明細）
                asOnClickPageFirst();
                break;
            case "pagePrev":
                //前のページ（明細）
                asOnClickPagePrev();
                break;
            case "pageNext":
                //次のページ（明細）
                asOnClickPageNext();
                break;
            case "pageLast":
                //最後のページ（明細）
                asOnClickPageLast();
                break;
            default:
                if ($(this).hasClass("command-csv")) {
                    //CSVＤＬ
                    asDownloadFile($(this).find(".fileName-csv").val());
                } else if ($(this).hasClass("command-pdf")) {
                    if ($("#isEdge").val() === "true") {
                        //PDFＤＬ
                        asDownloadFile($(this).find(".fileName-pdf").val());
                    } else {
                        //PDF表示
                        asPreviewPdf($(this).find(".fileName-pdf").val());
                    }
                }
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    //出力履歴の検索設定参照
    $(document).on("click", ".link-text", function () {
        $("#searchCondition_" + this.id).toggle();
    });

    /*--------------------
     * DateObj取得
     */
    targetDateFrom_s = aspit.getDateObj("targetDateFrom_s", "対象日(From)");
    targetDateFrom_s.minYear = MIN_YEAR;
    targetDateFrom_s.maxYear = MAX_YEAR;
    targetDateFrom_s.layerLevel = 1;
    targetDateTo_s = aspit.getDateObj("targetDateTo_s", "対象日(To)");
    targetDateTo_s.minYear = MIN_YEAR;
    targetDateTo_s.maxYear = MAX_YEAR;
    targetDateTo_s.layerLevel = 1;

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：買掛元帳の小計表示：業態小計・チェック
    $(document).on("change", "#searchForm input[name=subtotalGyotaiCheckBox_k]", asChangeSubtotalGyotaiCheckBox_k);
    //検索フォーム：買掛元帳の小計表示：地区小計・チェック
    $(document).on("change", "#searchForm input[name=subtotalChikuCheckBox_k]", asChangeSubtotalChikuCheckBox_k);
    //検索フォーム：買掛元帳の小計表示：営業所小計・チェック
    $(document).on("change", "#searchForm input[name=subtotalEigyoushoCheckBox_k]", asChangeSubtotalEigyoushoCheckBox_k);
    //検索フォーム：買掛元帳の小計表示：店舗小計・チェック
    $(document).on("change", "#searchForm input[name=subtotalTenpoCheckBox_k]", asChangeSubtotalTenpoCheckBox_k);
    //検索フォーム：買掛元帳の明細出力内容・指定方法
    $(document).on("change", "#searchForm input[name=meisaiOutputContentsMethod_k]", asChangeMeisaiOutputContentsMethod_k);
    //検索フォーム：買掛元帳の仕入先コード・指定方法
    $(document).on("change", "#searchForm input[name=shiiresakiCodeMethod_k]", asChangeShiiresakiCodeMethod_k);
    //検索フォーム：買掛元帳の自社仕入先コード・指定方法
    $(document).on("change", "#searchForm input[name=houseShiiresakiCodeMethod_k]", asChangeHouseShiiresakiCodeMethod_k);
    //検索フォーム：仕入帳の明細出力内容：条件に～・チェック
    $(document).on("change", "#searchForm input[name=meisaiOutputContentsCheckBox_s]", asChangeMeisaiOutputContentsCheckBox_s);
    //検索フォーム：仕入帳の明細出力内容：条件に～・チェック
    $(document).on("change", "#searchForm input[name=meisaiOutputContentsCheckBox2_s]", asChangeMeisaiOutputContentsCheckBox2_s);
    //検索フォーム：仕入帳の小計表示：業態小計・チェック
    $(document).on("change", "#searchForm input[name=subtotalGyotaiCheckBox_s]", asChangeSubtotalGyotaiCheckBox_s);
    //検索フォーム：仕入帳の小計表示：地区小計・チェック
    $(document).on("change", "#searchForm input[name=subtotalChikuCheckBox_s]", asChangeSubtotalChikuCheckBox_s);
    //検索フォーム：仕入帳の小計表示：店舗小計・チェック
    $(document).on("change", "#searchForm input[name=subtotalTenpoCheckBox_s]", asChangeSubtotalTenpoCheckBox_s);
    //検索フォーム：仕入帳の小計表示：営業所小計・チェック
    $(document).on("change", "#searchForm input[name=subtotalEigyoushoCheckBox_s]", asChangeSubtotalEigyoushoCheckBox_s);
    //検索フォーム：仕入帳の改ページ単位：部門単位・選択
    $(document).on("change", "#searchForm input[name=newPageMethod_s]", asChangeNewPageMethod_s);
    //検索フォーム：仕入帳の明細出力内容：変更
    $(document).on("change", "#searchForm input[name=meisaiOutputContentsMethod_s]", asChangeMeisaiOutputContentsMethod_s_all);
    //検索フォーム：仕入帳の仕入先コード・指定方法
    $(document).on("change", "#searchForm input[name=shiiresakiCodeMethod_s]", asChangeShiiresakiCodeMethod_s);
    //検索フォーム：仕入帳の自社仕入先コード・指定方法
    $(document).on("change", "#searchForm input[name=houseShiiresakiCodeMethod_s]", asChangeHouseShiiresakiCodeMethod_s);
    //検索フォーム：仕入帳の店舗コード・指定方法
    $(document).on("change", "#searchForm input[name=tenpoCodeMethod_s]", asChangeTenpoCodeMethod_s);
    //検索フォーム：仕入帳の部門コード・指定方法
    $(document).on("change", "#searchForm input[name=bumonCodeMethod_s]", asChangeBumonCodeMethod_s);
    //検索フォーム：仕入帳の営業所コード・指定方法
    $(document).on("change", "#searchForm input[name=eigyoushoCodeMethod_s]", asChangeEigyoushoCodeMethod_s);
    //検索フォーム：仕入帳の科目コード・指定方法
    $(document).on("change", "#searchForm input[name=kamokuCodeMethod_s]", asChangeKamokuCodeMethod_s);
    //検索フォーム：仕入帳の伝票番号・指定方法
    $(document).on("change", "#searchForm input[name=voucherNumberMethod_s]", asChangeVoucherNumberMethod_s);
    //検索フォーム：仕入帳の伝票合計金額・指定方法
    $(document).on("change", "#searchForm input[name=voucherSumAmountMethod_s]", asChangeVoucherSumAmountMethod_s);
    //検索フォーム：仕入帳の企業食材コード・指定方法
    $(document).on("change", "#searchForm input[name=kigyoShokuzaiCodeMethod_s]", asChangeKigyoShokuzaiCodeMethod_s);
    //検索フォーム：仕入帳の仕入単価・指定方法
    $(document).on("change", "#searchForm input[name=shiireTankaMethod_s]", asChangeShiireTankaMethod_s);
    //検索フォーム：仕入帳の仕入金額・指定方法
    $(document).on("change", "#searchForm input[name=shiireAmountMethod_s]", asChangeShiireAmountMethod_s);
    //検索フォーム：対象日・指定方法
    $(document).on("change", "#searchForm input[name=targetDateModeMethod_s]", asChangeTargetDateModeMethod);
    //検索フォーム：対象日付・From～To
    $(document).on("change", "#targetDateFrom_s_Y, #targetDateFrom_s_M, #targetDateFrom_s_D", targetDateFrom_s.setWeekName);
    $(document).on("change", "#targetDateTo_s_Y, #targetDateTo_s_M, #targetDateTo_s_D", targetDateTo_s.setWeekName);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：改ページ単位変更<select>の変更イベント
    $(document).on("change", "#newPageUnit", function () {
        asChangeNewPageUnit(this);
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
 * @returns {boolean} ページ移動する場合true、false時は中断
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }
    if (!vResetFlg) {
        if ($(searchForm.useReportType).val() === "1") {
            //買掛元帳・仕入帳を利用する場合
            if ($(searchForm.isTenpo).val()) {
                //店舗ログオンの場合
                $("#dummyTabPage").val("2");
                $("#criteriaTab_k, #criteriaTabContent_k").addClass("display-none");
                $("#criteriaTab_s, #criteriaTabContent_s").removeClass("display-none");
                $("#criteriaTab_s").addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
                $("#commandDownload, #actionSearch").removeClass("display-none");
            } else {
                //本部ログオンの場合
                $("#dummyTabPage").val("1");
                $("#commandDownload, #actionSearch").addClass("display-none");
            }
        } else {
            //仕入帳のみ利用する場合
            $("#dummyTabPage").val("2");
            $("#criteriaTab_k, #criteriaTabContent_k").addClass("display-none");
            $("#criteriaTab_s, #criteriaTabContent_s").removeClass("display-none");
            $("#criteriaTab_s").addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $("#commandDownload, #actionSearch").removeClass("display-none");
        }
    }
    //クッキー値の適用(改ページ単位、明細出力内容、小計表示)
    $(searchForm.newPageMethod_s).val([aspit.loadCookie("newPageMethod_s", "1")]);
    if (!$(searchForm.newPageMethod_s).filter(":checked").val()) {
        //ラジオボタンが未選択の場合、初期値をセット
        $(searchForm.newPageMethod_s).val(["1"]);
    }
    $(searchForm.meisaiOutputContentsMethod_k).val([aspit.loadCookie("meisaiOutputContentsMethod_k", "5")]);
    $(searchForm.meisaiOutputContentsMethod_s).val([aspit.loadCookie("meisaiOutputContentsMethod_s", "5")]);
    if (aspit.loadCookie("newPageMethod_s")) {
        //クッキーが削除されていない場合
        $(searchForm.meisaiOutputContentsCheckBox_s).prop("checked", aspit.loadCookie("meisaiOutputContentsCheckBox_s"));
        $(searchForm.subtotalGyotaiCheckBox_k).prop("checked", aspit.loadCookie("subtotalGyotaiCheckBox_k"));
        $(searchForm.subtotalChikuCheckBox_k).prop("checked", aspit.loadCookie("subtotalChikuCheckBox_k"));
        $(searchForm.subtotalTenpoCheckBox_k).prop("checked", aspit.loadCookie("subtotalTenpoCheckBox_k"));
        $(searchForm.subtotalBumonCheckBox_k).prop("checked", aspit.loadCookie("subtotalBumonCheckBox_k"));
        $(searchForm.subtotalEigyoushoCheckBox_k).prop("checked", aspit.loadCookie("subtotalEigyoushoCheckBox_k"));
        $(searchForm.subtotalKamokuCheckBox_k).prop("checked", aspit.loadCookie("subtotalKamokuCheckBox_k"));
        $(searchForm.subtotalVoucherCheckBox_k).prop("checked", aspit.loadCookie("subtotalVoucherCheckBox_k"));
        $(searchForm.subtotalGyotaiCheckBox_s).prop("checked", aspit.loadCookie("subtotalGyotaiCheckBox_s"));
        $(searchForm.subtotalChikuCheckBox_s).prop("checked", aspit.loadCookie("subtotalChikuCheckBox_s"));
        $(searchForm.subtotalTenpoCheckBox_s).prop("checked", aspit.loadCookie("subtotalTenpoCheckBox_s"));
        $(searchForm.subtotalBumonCheckBox_s).prop("checked", aspit.loadCookie("subtotalBumonCheckBox_s"));
        $(searchForm.subtotalEigyoushoCheckBox_s).prop("checked", aspit.loadCookie("subtotalEigyoushoCheckBox_s"));
        $(searchForm.subtotalKamokuCheckBox_s).prop("checked", aspit.loadCookie("subtotalKamokuCheckBox_s"));
        $(searchForm.subtotalVoucherCheckBox_s).prop("checked", aspit.loadCookie("subtotalVoucherCheckBox_s"));
    } else {
        //クッキーが削除された場合(「改ページ単位」のクッキー有無でクッキーが削除されたかどうか判断する)
        $(searchForm.subtotalTenpoCheckBox_k).prop("checked", true);
        $(searchForm.subtotalBumonCheckBox_k).prop("checked", true);
        $(searchForm.subtotalVoucherCheckBox_k).prop("checked", true);
        $(searchForm.subtotalTenpoCheckBox_s).prop("checked", true);
        $(searchForm.subtotalBumonCheckBox_s).prop("checked", true);
        $(searchForm.subtotalVoucherCheckBox_s).prop("checked", true);
    }

    //表示制御
    aspit.toggleSearchBlock(true);
    asChangeSubtotalGyotaiCheckBox_k();
    asChangeSubtotalChikuCheckBox_k();
    asChangeSubtotalEigyoushoCheckBox_k();
    asChangeMeisaiOutputContentsEigyoushoCheckBox_k();
    asChangeSubtotalTenpoCheckBox_k();
    asChangeMeisaiOutputContentsMethod_k();
    asChangeShiiresakiCodeMethod_k();
    asChangeHouseShiiresakiCodeMethod_k();
    asChangeMeisaiOutputContentsCheckBox_s();
    asChangeMeisaiOutputContentsCheckBox2_s();
    asChangeMeisaiOutputContentsEigyoushoCheckBox_s();
    asChangeSubtotalGyotaiCheckBox_s();
    asChangeSubtotalChikuCheckBox_s();
    asChangeSubtotalTenpoCheckBox_s();
    asChangeSubtotalEigyoushoCheckBox_s();
    asChangeNewPageMethod_s();
    asChangeShiiresakiCodeMethod_s();
    asChangeHouseShiiresakiCodeMethod_s();
    asChangeTenpoCodeMethod_s();
    asChangeBumonCodeMethod_s();
    asChangeEigyoushoCodeMethod_s();
    asChangeKamokuCodeMethod_s();
    asChangeVoucherNumberMethod_s();
    asChangeVoucherSumAmountMethod_s();
    asChangeKigyoShokuzaiCodeMethod_s();
    asChangeShiireTankaMethod_s();
    asChangeShiireAmountMethod_s();
    asChangeMeisaiOutputContentsMethod_s_all();
    asChangeTargetDateModeMethod();
    targetDateFrom_s.setWeekName();
    targetDateTo_s.setWeekName();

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
    return true;
}

//----- 以下、画面固有関数
/**
 * 検索実行ボタン押下時処理。
 *
 */
function asOnClickSearchExecute() {
    //一番上にスクロールさせる
    // noinspection JSValidateTypes
    $(window).scrollTop(0);

    //仕入帳の入力検索条件を検証する
    if (!afValidateSearchForm_s(OUTPUT_TYPE_SEARCH)) {
        return;
    }

    //クッキー値保存(改ページ単位、明細出力内容、小計表示)
    aspit.saveCookie("newPageMethod_s", $(searchForm.newPageMethod_s).filter(":checked").val());
    aspit.saveCookie("meisaiOutputContentsMethod_s", $(searchForm.meisaiOutputContentsMethod_s).filter(":checked").val());
    aspit.saveCookie("meisaiOutputContentsCheckBox_s", $(searchForm.meisaiOutputContentsCheckBox_s).filter(":checked").val());
    aspit.saveCookie("subtotalBumonCheckBox_s", $(searchForm.subtotalBumonCheckBox_s).filter(":checked").val());
    aspit.saveCookie("subtotalEigyoushoCheckBox_s", $(searchForm.subtotalEigyoushoCheckBox_s).filter(":checked").val());
    aspit.saveCookie("subtotalKamokuCheckBox_s", $(searchForm.subtotalKamokuCheckBox_s).filter(":checked").val());
    aspit.saveCookie("subtotalVoucherCheckBox_s", $(searchForm.subtotalVoucherCheckBox_s).filter(":checked").val());
    aspit.saveCookie("meisaiOutputContentsMethod_k", $(searchForm.meisaiOutputContentsMethod_k).filter(":checked").val());
    aspit.saveCookie("subtotalGyotaiCheckBox_k", $(searchForm.subtotalGyotaiCheckBox_k).filter(":checked").val());
    aspit.saveCookie("subtotalChikuCheckBox_k", $(searchForm.subtotalChikuCheckBox_k).filter(":checked").val());
    aspit.saveCookie("subtotalTenpoCheckBox_k", $(searchForm.subtotalTenpoCheckBox_k).filter(":checked").val());
    aspit.saveCookie("subtotalBumonCheckBox_k", $(searchForm.subtotalBumonCheckBox_k).filter(":checked").val());
    aspit.saveCookie("subtotalEigyoushoCheckBox_k", $(searchForm.subtotalEigyoushoCheckBox_k).filter(":checked").val());
    aspit.saveCookie("subtotalKamokuCheckBox_k", $(searchForm.subtotalKamokuCheckBox_k).filter(":checked").val());
    aspit.saveCookie("subtotalVoucherCheckBox_k", $(searchForm.subtotalVoucherCheckBox_k).filter(":checked").val());
    aspit.saveCookie("subtotalGyotaiCheckBox_s", $(searchForm.subtotalGyotaiCheckBox_s).filter(":checked").val());
    aspit.saveCookie("subtotalChikuCheckBox_s", $(searchForm.subtotalChikuCheckBox_s).filter(":checked").val());
    aspit.saveCookie("subtotalTenpoCheckBox_s", $(searchForm.subtotalTenpoCheckBox_s).filter(":checked").val());

    //明細Divを非表示
    asHideMainMessage();
    $("#resultContainer").empty().hide();
    //検索実行
    $("#retryCount").val(0);
    searchForm.pageNumber.value = 1;
    asInsertDataView02(aspit.getFormData(searchForm, null, null));
}

/**
 * 買掛元帳の入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateSearchForm_k() {

    var xArray;
    var xTempValue;
    var xIdx;

    //買掛元帳の小計表示・伝票小計：必須チェック：伝票明細(店舗部門順)場合
    if ($(searchForm.meisaiOutputContentsMethod_k).filter(":checked").val() === "5") {
        if (!$(searchForm.subtotalVoucherCheckBox_k).filter(":checked").val()) {
            alert("伝票明細単位で出力する場合、伝票小計はチェックを入れてください。");
            aspit.setFocus($(searchForm.subtotalVoucherCheckBox_k));
            return false;
        }
    }

    //買掛元帳の小計表示・伝票小計：必須チェック：伝票明細(仕入先営業所順)場合
    if ($(searchForm.meisaiOutputContentsMethod_k).filter(":checked").val() === "10") {
        if (!$(searchForm.subtotalVoucherCheckBox_k).filter(":checked").val()) {
            alert("伝票明細単位で出力する場合、伝票小計はチェックを入れてください。");
            aspit.setFocus($(searchForm.subtotalVoucherCheckBox_k));
            return false;
        }
    }

    //買掛元帳の仕入先コード：コードチェック(最大8桁)・大小比較チェック
    var shiiresakiCodeMethod_k = $(searchForm.shiiresakiCodeMethod_k).filter(":checked").val();
    var $shiiresakiCodeFrom_k = $(searchForm.shiiresakiCodeFrom_k);
    var $shiiresakiCodeTo_k = $(searchForm.shiiresakiCodeTo_k);
    var $shiiresakiCodeList_k = $(searchForm.shiiresakiCodeList_k);
    switch (shiiresakiCodeMethod_k) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($shiiresakiCodeFrom_k, "仕入先コード", 8)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($shiiresakiCodeFrom_k, "仕入先コード(開始)", 8)) {
                return false;
            }
            if (!aspit.validateNumericCode1($shiiresakiCodeTo_k, "仕入先コード(終了)", 8)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($shiiresakiCodeFrom_k, $shiiresakiCodeTo_k, "仕入先コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            var shiiresakiCodeList_k = aspit.zenkakuToHankaku($shiiresakiCodeList_k.val());
            xArray = shiiresakiCodeList_k.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $shiiresakiCodeList_k.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (xIdx = 0; xIdx < xArray.length; xIdx++) {
                xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "仕入先コード"));
                        aspit.setFocus($shiiresakiCodeList_k);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, "仕入先コード", 1));
                        aspit.setFocus($shiiresakiCodeList_k);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 8)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "仕入先コード", "半角8文字"));
                        aspit.setFocus($shiiresakiCodeList_k);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 20) {
                alert("20件まで指定可能です");
                aspit.setFocus($shiiresakiCodeList_k);
                return false;
            }
            $shiiresakiCodeList_k.val(xArray.join("\n"));
            break;
    }

    //買掛元帳の仕入先名：全角文字数チェック(200)
    var $shiiresakiName_k = $(searchForm.shiiresakiName_s);
    if (!aspit.validateMaxLength($shiiresakiName_k, "仕入先名", 200)) {
        return false;
    }

    //買掛元帳の自社仕入先コード：コードチェック(最大8桁)・大小比較チェック
    var houseShiiresakiCodeMethod_k = $(searchForm.houseShiiresakiCodeMethod_k).filter(":checked").val();
    var $houseShiiresakiCodeFrom_k = $(searchForm.houseShiiresakiCodeFrom_k);
    var $houseShiiresakiCodeTo_k = $(searchForm.houseShiiresakiCodeTo_k);
    var $houseShiiresakiCodeList_k = $(searchForm.houseShiiresakiCodeList_k);
    switch (houseShiiresakiCodeMethod_k) {
        case "1":
            //値指定
            if (!aspit.validateStringCode($houseShiiresakiCodeFrom_k, "自社仕入先コード", 8)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateStringCode($houseShiiresakiCodeFrom_k, "自社仕入先コード(開始)", 8)) {
                return false;
            }
            if (!aspit.validateStringCode($houseShiiresakiCodeTo_k, "自社仕入先コード(終了)", 8)) {
                return false;
            }
            if (!aspit.validateCompareString($houseShiiresakiCodeFrom_k, $houseShiiresakiCodeTo_k, "自社仕入先コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            var houseShiiresakiCodeList_k = aspit.zenkakuToHankaku($houseShiiresakiCodeList_k.val());
            xArray = houseShiiresakiCodeList_k.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $houseShiiresakiCodeList_k.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (xIdx = 0; xIdx < xArray.length; xIdx++) {
                xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidStringCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "自社仕入先コード"));
                        aspit.setFocus($houseShiiresakiCodeList_k);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 8)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "自社仕入先コード", "半角8文字"));
                        aspit.setFocus($houseShiiresakiCodeList_k);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 20) {
                alert("20件まで指定可能です");
                aspit.setFocus($houseShiiresakiCodeList_k);
                return false;
            }
            $houseShiiresakiCodeList_k.val(xArray.join("\n"));
            break;
    }

    //チェックOK
    return true;
}

/**
 * 仕入帳の入力検索条件を検証する。
 *
 * @param vOutputType 出力タイプ(1:プレビュー、2:ダウンロード、3:出力履歴、4:検索実行)
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateSearchForm_s(vOutputType) {

    var xArray;
    var xTempValue;
    var xIdx;

    //対象日：日付妥当性チェック・大小比較チェック
    var targetDateModeMethod_s = $(searchForm.targetDateModeMethod_s).filter(":checked").val();
    switch (targetDateModeMethod_s) {
        case "1":
            //月度指定
            if (!aspit.validateCompareDateByPrefix("targetYMFrom_s", "targetYMTo_s", "対象日")) {
                return false;
            }
            break;
        case "2":
            //日付指定(精算仕入日)
            if (!aspit.validateDateByPrefix("targetDateFrom_s", "対象日(開始)")) {
                return false;
            }
            if (!aspit.validateDateByPrefix("targetDateTo_s", "対象日(終了)")) {
                return false;
            }
            if (!aspit.validateCompareDateByPrefix("targetDateFrom_s", "targetDateTo_s", "対象日")) {
                return false;
            }
            break;
    }

    //仕入帳の小計表示・伝票小計：必須チェック：伝票明細(店舗部門順)場合
    if ($(searchForm.meisaiOutputContentsMethod_s).filter(":checked").val() === "5") {
        if (!$(searchForm.meisaiOutputContentsCheckBox_s).filter(":checked").val()) {
            if (!$(searchForm.subtotalVoucherCheckBox_s).filter(":checked").val()) {
                alert("伝票明細単位で出力する場合、伝票小計はチェックを入れてください。");
                aspit.setFocus($(searchForm.subtotalVoucherCheckBox_s));
                return false;
            }
        }
    }

    //仕入帳の小計表示・伝票小計：必須チェック：伝票明細(仕入先営業所順)場合
    if ($(searchForm.meisaiOutputContentsMethod_s).filter(":checked").val() === "10") {
        if (!$(searchForm.meisaiOutputContentsCheckBox2_s).filter(":checked").val()) {
            if (!$(searchForm.subtotalVoucherCheckBox_s).filter(":checked").val()) {
                alert("伝票明細単位で出力する場合、伝票小計はチェックを入れてください。");
                aspit.setFocus($(searchForm.subtotalVoucherCheckBox_s));
                return false;
            }
        }
    }

    //仕入帳の仕入先コード：コードチェック(最大8桁)・大小比較チェック
    var shiiresakiCodeMethod_s = $(searchForm.shiiresakiCodeMethod_s).filter(":checked").val();
    var $shiiresakiCodeFrom_s = $(searchForm.shiiresakiCodeFrom_s);
    var $shiiresakiCodeTo_s = $(searchForm.shiiresakiCodeTo_s);
    var $shiiresakiCodeList_s = $(searchForm.shiiresakiCodeList_s);
    switch (shiiresakiCodeMethod_s) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($shiiresakiCodeFrom_s, "仕入先コード", 8)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($shiiresakiCodeFrom_s, "仕入先コード(開始)", 8)) {
                return false;
            }
            if (!aspit.validateNumericCode1($shiiresakiCodeTo_s, "仕入先コード(終了)", 8)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($shiiresakiCodeFrom_s, $shiiresakiCodeTo_s, "仕入先コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            var shiiresakiCodeList_s = aspit.zenkakuToHankaku($shiiresakiCodeList_s.val());
            xArray = shiiresakiCodeList_s.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $shiiresakiCodeList_s.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (xIdx = 0; xIdx < xArray.length; xIdx++) {
                xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "仕入先コード"));
                        aspit.setFocus($shiiresakiCodeList_s);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, "仕入先コード", 1));
                        aspit.setFocus($shiiresakiCodeList_s);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 8)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "仕入先コード", "半角8文字"));
                        aspit.setFocus($shiiresakiCodeList_s);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 20) {
                alert("20件まで指定可能です");
                aspit.setFocus($shiiresakiCodeList_s);
                return false;
            }
            $shiiresakiCodeList_s.val(xArray.join("\n"));
            break;
    }

    //仕入帳の仕入先名：全角文字数チェック(200)
    var $shiiresakiName_s = $(searchForm.shiiresakiName_s);
    if (!aspit.validateMaxLength($shiiresakiName_s, "仕入先名", 200)) {
        return false;
    }

    //仕入帳の自社仕入先コード：コードチェック(最大8桁)・大小比較チェック
    var houseShiiresakiCodeMethod_s = $(searchForm.houseShiiresakiCodeMethod_s).filter(":checked").val();
    var $houseShiiresakiCodeFrom_s = $(searchForm.houseShiiresakiCodeFrom_s);
    var $houseShiiresakiCodeTo_s = $(searchForm.houseShiiresakiCodeTo_s);
    var $houseShiiresakiCodeList_s = $(searchForm.houseShiiresakiCodeList_s);
    switch (houseShiiresakiCodeMethod_s) {
        case "1":
            //値指定
            if (!aspit.validateStringCode($houseShiiresakiCodeFrom_s, "自社仕入先コード", 8)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateStringCode($houseShiiresakiCodeFrom_s, "自社仕入先コード(開始)", 8)) {
                return false;
            }
            if (!aspit.validateStringCode($houseShiiresakiCodeTo_s, "自社仕入先コード(終了)", 8)) {
                return false;
            }
            if (!aspit.validateCompareString($houseShiiresakiCodeFrom_s, $houseShiiresakiCodeTo_s, "自社仕入先コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            var houseShiiresakiCodeList_s = aspit.zenkakuToHankaku($houseShiiresakiCodeList_s.val());
            xArray = houseShiiresakiCodeList_s.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $houseShiiresakiCodeList_s.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (xIdx = 0; xIdx < xArray.length; xIdx++) {
                xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidStringCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "自社仕入先コード"));
                        aspit.setFocus($houseShiiresakiCodeList_s);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 8)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "自社仕入先コード", "半角8文字"));
                        aspit.setFocus($houseShiiresakiCodeList_s);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 20) {
                alert("20件まで指定可能です");
                aspit.setFocus($houseShiiresakiCodeList_s);
                return false;
            }
            $houseShiiresakiCodeList_s.val(xArray.join("\n"));
            break;
    }

    if (!$(searchForm.isTenpo).val()) {
        //仕入帳の店舗コード：コードチェック(最大4桁)・大小比較チェック
        var tenpoCodeMethod_s = $(searchForm.tenpoCodeMethod_s).filter(":checked").val();
        var $tenpoCodeFrom_s = $(searchForm.tenpoCodeFrom_s);
        var $tenpoCodeTo_s = $(searchForm.tenpoCodeTo_s);
        var $tenpoCodeList_s = $(searchForm.tenpoCodeList_s);
        switch (tenpoCodeMethod_s) {
            case "1":
                //値指定
                if (!aspit.validateNumericCode1($tenpoCodeFrom_s, "店舗コード", 4)) {
                    return false;
                }
                break;
            case "4":
                //範囲指定
                if (!aspit.validateNumericCode1($tenpoCodeFrom_s, "店舗コード(開始)", 4)) {
                    return false;
                }
                if (!aspit.validateNumericCode1($tenpoCodeTo_s, "店舗コード(終了)", 4)) {
                    return false;
                }
                if (!aspit.validateCompareNumeric($tenpoCodeFrom_s, $tenpoCodeTo_s, "店舗コード")) {
                    return false;
                }
                break;
            case "2":
                //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
                var tenpoCodeList_s = aspit.zenkakuToHankaku($tenpoCodeList_s.val());
                xArray = tenpoCodeList_s.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
                xArray = _.filter(xArray, function (str) {
                    return (str !== "");
                });
                $tenpoCodeList_s.val(xArray.join("\n"));
                //次に配列要素を順番に入力値検証
                for (xIdx = 0; xIdx < xArray.length; xIdx++) {
                    xTempValue = xArray[xIdx].trim();
                    if (xTempValue !== "") {
                        if (!aspit.isValidNumericCode(xTempValue)) {
                            alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "店舗コード"));
                            aspit.setFocus($tenpoCodeList_s);
                            return false;
                        }
                        if (xTempValue - 0 < 1) {
                            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, "店舗コード", 1));
                            aspit.setFocus($tenpoCodeList_s);
                            return false;
                        }
                        if (!aspit.isValidMaxLength(xTempValue, 4)) {
                            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "店舗コード", "半角4文字"));
                            aspit.setFocus($tenpoCodeList_s);
                            return false;
                        }
                    } else {
                        xArray.splice(xIdx, 1);
                    }
                }
                if (xArray.length > 20) {
                    alert("20件まで指定可能です");
                    aspit.setFocus($tenpoCodeList_s);
                    return false;
                }
                $tenpoCodeList_s.val(xArray.join("\n"));
                break;
        }

        //仕入帳の店舗名：全角文字数チェック(200)
        var $tenpoName_s = $(searchForm.tenpoName_s);
        if (!aspit.validateMaxLength($tenpoName_s, "店舗名", 200)) {
            return false;
        }
    }

    //仕入帳の部門コード：コードチェック(最大4桁)・大小比較チェック
    var bumonCodeMethod_s = $(searchForm.bumonCodeMethod_s).filter(":checked").val();
    var $bumonCodeFrom_s = $(searchForm.bumonCodeFrom_s);
    var $bumonCodeTo_s = $(searchForm.bumonCodeTo_s);
    var $bumonCodeList_s = $(searchForm.bumonCodeList_s);
    switch (bumonCodeMethod_s) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($bumonCodeFrom_s, "部門コード", 4)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($bumonCodeFrom_s, "部門コード(開始)", 4)) {
                return false;
            }
            if (!aspit.validateNumericCode1($bumonCodeTo_s, "部門コード(終了)", 4)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($bumonCodeFrom_s, $bumonCodeTo_s, "部門コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            var bumonCodeList_s = aspit.zenkakuToHankaku($bumonCodeList_s.val());
            xArray = bumonCodeList_s.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $bumonCodeList_s.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (xIdx = 0; xIdx < xArray.length; xIdx++) {
                xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "部門コード"));
                        aspit.setFocus($bumonCodeList_s);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, "部門コード", 1));
                        aspit.setFocus($bumonCodeList_s);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 4)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "部門コード", "半角4文字"));
                        aspit.setFocus($bumonCodeList_s);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 20) {
                alert("20件まで指定可能です");
                aspit.setFocus($bumonCodeList_s);
                return false;
            }
            $bumonCodeList_s.val(xArray.join("\n"));
            break;
    }

    //仕入帳の部門名：全角文字数チェック(200)
    var $bumonName_s = $(searchForm.bumonName_s);
    if (!aspit.validateMaxLength($bumonName_s, "部門名", 200)) {
        return false;
    }

    //仕入帳の営業所コード：コードチェック(最大3桁)・大小比較チェック
    var eigyoushoCodeMethod_s = $(searchForm.eigyoushoCodeMethod_s).filter(":checked").val();
    var $eigyoushoCodeFrom_s = $(searchForm.eigyoushoCodeFrom_s);
    var $eigyoushoCodeTo_s = $(searchForm.eigyoushoCodeTo_s);
    var $eigyoushoCodeList_s = $(searchForm.eigyoushoCodeList_s);
    switch (eigyoushoCodeMethod_s) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($eigyoushoCodeFrom_s, "営業所コード", 3)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($eigyoushoCodeFrom_s, "営業所コード(開始)", 3)) {
                return false;
            }
            if (!aspit.validateNumericCode1($eigyoushoCodeTo_s, "営業所コード(終了)", 3)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($eigyoushoCodeFrom_s, $eigyoushoCodeTo_s, "営業所コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            var eigyoushoCodeList_s = aspit.zenkakuToHankaku($eigyoushoCodeList_s.val());
            xArray = eigyoushoCodeList_s.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $eigyoushoCodeList_s.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (xIdx = 0; xIdx < xArray.length; xIdx++) {
                xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "営業所コード"));
                        aspit.setFocus($eigyoushoCodeList_s);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, "営業所コード", 1));
                        aspit.setFocus($eigyoushoCodeList_s);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 3)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "営業所コード", "半角3文字"));
                        aspit.setFocus($eigyoushoCodeList_s);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 20) {
                alert("20件まで指定可能です");
                aspit.setFocus($eigyoushoCodeList_s);
                return false;
            }
            $eigyoushoCodeList_s.val(xArray.join("\n"));
            break;
    }

    //仕入帳の営業所名：全角文字数チェック(200)
    var $eigyoushoName_s = $(searchForm.eigyoushoName_s);
    if (!aspit.validateMaxLength($eigyoushoName_s, "営業所名", 200)) {
        return false;
    }

    //仕入帳の科目コード：コードチェック(最大4桁)・大小比較チェック
    var kamokuCodeMethod_s = $(searchForm.kamokuCodeMethod_s).filter(":checked").val();
    var $kamokuCodeFrom_s = $(searchForm.kamokuCodeFrom_s);
    var $kamokuCodeTo_s = $(searchForm.kamokuCodeTo_s);
    var $kamokuCodeList_s = $(searchForm.kamokuCodeList_s);
    switch (kamokuCodeMethod_s) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($kamokuCodeFrom_s, "科目コード", 4)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($kamokuCodeFrom_s, "科目コード(開始)", 4)) {
                return false;
            }
            if (!aspit.validateNumericCode1($kamokuCodeTo_s, "科目コード(終了)", 4)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($kamokuCodeFrom_s, $kamokuCodeTo_s, "科目コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            var kamokuCodeList_s = aspit.zenkakuToHankaku($kamokuCodeList_s.val());
            xArray = kamokuCodeList_s.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $kamokuCodeList_s.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (xIdx = 0; xIdx < xArray.length; xIdx++) {
                xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "科目コード"));
                        aspit.setFocus($kamokuCodeList_s);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, "科目コード", 1));
                        aspit.setFocus($kamokuCodeList_s);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 4)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "科目コード", "半角4文字"));
                        aspit.setFocus($kamokuCodeList_s);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 20) {
                alert("20件まで指定可能です");
                aspit.setFocus($kamokuCodeList_s);
                return false;
            }
            $kamokuCodeList_s.val(xArray.join("\n"));
            break;
    }

    //仕入帳の科目名：全角文字数チェック(200)
    var $kamokuName_s = $(searchForm.kamokuName_s);
    if (!aspit.validateMaxLength($kamokuName_s, "科目名", 200)) {
        return false;
    }

    //仕入帳の伝票番号：数値チェック(最大8桁)・大小比較チェック
    var voucherNumberMethod_s = $(searchForm.voucherNumberMethod_s).filter(":checked").val();
    var $voucherNumberFrom_s = $(searchForm.voucherNumberFrom_s);
    var $voucherNumberTo_s = $(searchForm.voucherNumberTo_s);
    var $voucherNumberList_s = $(searchForm.voucherNumberList_s);
    switch (voucherNumberMethod_s) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($voucherNumberFrom_s, "伝票番号", 8)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($voucherNumberFrom_s, "伝票番号(開始)", 8)) {
                return false;
            }
            if (!aspit.validateNumericCode1($voucherNumberTo_s, "伝票番号(終了)", 8)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($voucherNumberFrom_s, $voucherNumberTo_s, "伝票番号")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            var voucherNumberList_s = aspit.zenkakuToHankaku($voucherNumberList_s.val());
            xArray = voucherNumberList_s.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $voucherNumberList_s.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (xIdx = 0; xIdx < xArray.length; xIdx++) {
                xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "伝票番号"));
                        aspit.setFocus($voucherNumberList_s);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, "伝票番号", 1));
                        aspit.setFocus($voucherNumberList_s);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 8)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "伝票番号", "半角8文字"));
                        aspit.setFocus($voucherNumberList_s);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 20) {
                alert("20件まで指定可能です");
                aspit.setFocus($voucherNumberList_s);
                return false;
            }
            $voucherNumberList_s.val(xArray.join("\n"));
            break;
    }

    //仕入帳の伝票合計金額：数値チェック(最大12桁)・大小比較チェック
    var voucherSumAmountMethod_s = $(searchForm.voucherSumAmountMethod_s).filter(":checked").val();
    var $voucherSumAmountFrom_s = $(searchForm.voucherSumAmountFrom_s);
    var $voucherSumAmountTo_s = $(searchForm.voucherSumAmountTo_s);
    switch (voucherSumAmountMethod_s) {
        case "1":
            //値指定
            if (!aspit.validateNumeric($voucherSumAmountFrom_s, "伝票合計金額", 12, 0, 0, 999999999999)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumeric($voucherSumAmountFrom_s, "伝票合計金額(開始)", 12, 0, 0, 999999999999)) {
                return false;
            }
            if (!aspit.validateNumeric($voucherSumAmountTo_s, "伝票合計金額(終了)", 12, 0, 0, 999999999999)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($voucherSumAmountFrom_s, $voucherSumAmountTo_s, "伝票合計金額")) {
                return false;
            }
            break;
    }

    //仕入帳の備考：全角文字数チェック(200)
    var $remarks_s = $(searchForm.remarks_s);
    if (!aspit.validateMaxLength($remarks_s, "備考", 200)) {
        return false;
    }

    //仕入帳の企業食材コード：コードチェック(最大13桁)・大小比較チェック
    var kigyoShokuzaiCodeMethod_s = $(searchForm.kigyoShokuzaiCodeMethod_s).filter(":checked").val();
    var $kigyoShokuzaiCodeFrom_s = $(searchForm.kigyoShokuzaiCodeFrom_s);
    var $kigyoShokuzaiCodeTo_s = $(searchForm.kigyoShokuzaiCodeTo_s);
    var $kigyoShokuzaiCodeList_s = $(searchForm.kigyoShokuzaiCodeList_s);
    switch (kigyoShokuzaiCodeMethod_s) {
        case "1":
            //値指定
            if (!aspit.validateStringCode($kigyoShokuzaiCodeFrom_s, "企業食材コード", 13)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateStringCode($kigyoShokuzaiCodeFrom_s, "企業食材コード(開始)", 13)) {
                return false;
            }
            if (!aspit.validateStringCode($kigyoShokuzaiCodeTo_s, "企業食材コード(終了)", 13)) {
                return false;
            }
            if (!aspit.validateCompareString($kigyoShokuzaiCodeFrom_s, $kigyoShokuzaiCodeTo_s, "企業食材コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            var kigyoShokuzaiCodeList_s = aspit.zenkakuToHankaku($kigyoShokuzaiCodeList_s.val());
            xArray = kigyoShokuzaiCodeList_s.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $kigyoShokuzaiCodeList_s.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (xIdx = 0; xIdx < xArray.length; xIdx++) {
                xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidStringCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "企業食材コード"));
                        aspit.setFocus($kigyoShokuzaiCodeList_s);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 13)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "企業食材コード", "半角13文字"));
                        aspit.setFocus($kigyoShokuzaiCodeList_s);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 20) {
                alert("20件まで指定可能です");
                aspit.setFocus($kigyoShokuzaiCodeList_s);
                return false;
            }
            $kigyoShokuzaiCodeList_s.val(xArray.join("\n"));
            break;
    }

    //仕入帳の企業食材名称：全角文字数チェック(200)
    var $kigyoShokuzaiName_s = $(searchForm.kigyoShokuzaiName_s);
    if (!aspit.validateMaxLength($kigyoShokuzaiName_s, "企業食材名称", 200)) {
        return false;
    }

    //仕入帳の仕入単価：数値チェック(最大整数7桁、小数3桁)・大小比較チェック
    var shiireTankaMethod_s = $(searchForm.shiireTankaMethod_s).filter(":checked").val();
    var $shiireTankaFrom_s = $(searchForm.shiireTankaFrom_s);
    var $shiireTankaTo_s = $(searchForm.shiireTankaTo_s);
    switch (shiireTankaMethod_s) {
        case "1":
            //値指定
            if (!aspit.validateNumeric($shiireTankaFrom_s, "仕入単価", 7, 3, 0, 9999999.999)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumeric($shiireTankaFrom_s, "仕入単価(開始)", 7, 3, 0, 9999999.999)) {
                return false;
            }
            if (!aspit.validateNumeric($shiireTankaTo_s, "仕入単価(終了)", 7, 3, 0, 9999999.999)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($shiireTankaFrom_s, $shiireTankaTo_s, "仕入単価")) {
                return false;
            }
            break;
    }

    //仕入帳の仕入金額：数値チェック(最大10桁)・大小比較チェック
    var shiireAmountMethod_s = $(searchForm.shiireAmountMethod_s).filter(":checked").val();
    var $shiireAmountFrom_s = $(searchForm.shiireAmountFrom_s);
    var $shiireAmountTo_s = $(searchForm.shiireAmountTo_s);
    switch (shiireAmountMethod_s) {
        case "1":
            //値指定
            if (!aspit.validateNumeric($shiireAmountFrom_s, "仕入金額", 10, 0, 0, 9999999999)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumeric($shiireAmountFrom_s, "仕入金額(開始)", 10, 0, 0, 9999999999)) {
                return false;
            }
            if (!aspit.validateNumeric($shiireAmountTo_s, "仕入金額(終了)", 10, 0, 0, 9999999999)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($shiireAmountFrom_s, $shiireAmountTo_s, "仕入金額")) {
                return false;
            }
            break;
    }

    //仕入帳の摘要文言：全角文字数チェック(200)
    var $summary_s = $(searchForm.summary_s);
    if (!aspit.validateMaxLength($summary_s, "摘要文言", 200)) {
        return false;
    }

    //チェックOK
    return true;
}


/**
 * 軽減税率開始月度を跨ぐ範囲指定かどうかを確認。
 *
 */
function dfd_isIncludeReducedTaxRateStartGetsudo() {
    var dfd = $.Deferred();
    var xData = aspit.getFormData(searchForm, null, null);

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "getOverReducedTaxRateStartGetsudo"
        , url: URL_GET_OVER_REDUCED_TAX_START_GETSUDO //tsf030/getOverReducedTaxRateStartGetsudo
        , data: xData
        , success: function (json) {
            /**
             * @typedef {Object} json
             * @property {string} isOver
             */
            if (json.resultCode === CODE_SUCCESSFUL) {
                if (json.isOver === "1") {
                    dfd.resolve(true);
                } else {
                    dfd.resolve(false);
                }
            } else {
                aspit.toggleSearchBlock(false);
                $("#resultContainer").empty().hide();
                asShowMainMessage(json.resultMessage);
                dfd.reject(false);
            }
        }
        , error: function () {
            //Ajaxエラー
            aspit.toggleSearchBlock(false);
            $("#resultContainer").empty().hide();
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
    });

    return dfd.promise();
}

/**
 * 消費税計算方法切替月度を跨ぐ範囲指定かどうかを確認。
 *
 */
function dfd_isIncludeTaxCalcMethodSwitchGetsudo() {
    var dfd = $.Deferred();
    var xData = aspit.getFormData(searchForm, null, null);

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "getOverTaxCalcMethodSwitchGetsudo"
        , url: URL_GET_OVER_TAX_CALC_METHOD_SWITCH_GETSUDO //tsf030/getOverTaxCalcMethodSwitchGetsudo
        , data: xData
        , success: function (json) {
            if (json.resultCode === CODE_SUCCESSFUL) {
                if (json.isOver === "1") {
                    dfd.resolve(true);
                } else {
                    dfd.resolve(false);
                }
            } else {
                aspit.toggleSearchBlock(false);
                $("#resultContainer").empty().hide();
                asShowMainMessage(json.resultMessage);
                dfd.reject(false);
            }
        }
        , error: function () {
            //Ajaxエラー
            aspit.toggleSearchBlock(false);
            $("#resultContainer").empty().hide();
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
    });

    return dfd.promise();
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
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "asSearchMeisai"
        , url: URL_LOAD_VIEW02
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
    aspit.toggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 出力履歴、プレビュー、ダウンロードボタン押下時処理。
 *
 * @param vOutputType 出力タイプ(1:プレビュー、2:ダウンロード、3:出力履歴)
 */
function asOnClickOutputLog(vOutputType) {

    var $targetYearFrom;

    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);

    if (vOutputType === OUTPUT_TYPE_PREVIEW || vOutputType === OUTPUT_TYPE_DOWNLOAD) {
        if (searchForm.dummyTabPage.value === "1") {
            //買掛元帳の入力検索条件を検証する
            if (!afValidateSearchForm_k()) {
                return;
            }
            $targetYearFrom = $("#targetYearFrom_k");
        } else {
            //仕入帳の入力検索条件を検証する
            if (!afValidateSearchForm_s(vOutputType)) {
                return;
            }
            var targetDateModeMethod_s = $(searchForm.targetDateModeMethod_s).filter(":checked").val();
            switch (targetDateModeMethod_s) {
                case "1":
                    //月度指定
                    $targetYearFrom = $("#targetYMFrom_s_Y");
                    break;
                case "2":
                    //日付指定(精算仕入日)
                    $targetYearFrom = $("#targetDateFrom_s_Y");
                    break;
            }
        }
        $.when(dfd_isIncludeReducedTaxRateStartGetsudo())
            .done(function () {
                if (arguments[0]) {
                    alert("軽減税率開始月度を跨ぐ範囲指定はできません。");
                    aspit.setFocus($targetYearFrom);
                } else {
                    $.when(dfd_isIncludeTaxCalcMethodSwitchGetsudo())
                        .done(function () {
                            if (arguments[0]) {
                                alert("消費税計算方法切替月度を跨ぐ範囲指定はできません。");
                                aspit.setFocus($targetYearFrom);
                            } else {
                                //クッキー値保存(改ページ単位、明細出力内容、小計表示)
                                aspit.saveCookie("newPageMethod_s", $(searchForm.newPageMethod_s).filter(":checked").val());
                                aspit.saveCookie("meisaiOutputContentsMethod_s", $(searchForm.meisaiOutputContentsMethod_s).filter(":checked").val());
                                aspit.saveCookie("meisaiOutputContentsCheckBox_s", $(searchForm.meisaiOutputContentsCheckBox_s).filter(":checked").val());
                                aspit.saveCookie("subtotalBumonCheckBox_s", $(searchForm.subtotalBumonCheckBox_s).filter(":checked").val());
                                aspit.saveCookie("subtotalEigyoushoCheckBox_s", $(searchForm.subtotalEigyoushoCheckBox_s).filter(":checked").val());
                                aspit.saveCookie("subtotalKamokuCheckBox_s", $(searchForm.subtotalKamokuCheckBox_s).filter(":checked").val());
                                aspit.saveCookie("subtotalVoucherCheckBox_s", $(searchForm.subtotalVoucherCheckBox_s).filter(":checked").val());
                                aspit.saveCookie("meisaiOutputContentsMethod_k", $(searchForm.meisaiOutputContentsMethod_k).filter(":checked").val());
                                aspit.saveCookie("subtotalGyotaiCheckBox_k", $(searchForm.subtotalGyotaiCheckBox_k).filter(":checked").val());
                                aspit.saveCookie("subtotalChikuCheckBox_k", $(searchForm.subtotalChikuCheckBox_k).filter(":checked").val());
                                aspit.saveCookie("subtotalTenpoCheckBox_k", $(searchForm.subtotalTenpoCheckBox_k).filter(":checked").val());
                                aspit.saveCookie("subtotalBumonCheckBox_k", $(searchForm.subtotalBumonCheckBox_k).filter(":checked").val());
                                aspit.saveCookie("subtotalEigyoushoCheckBox_k", $(searchForm.subtotalEigyoushoCheckBox_k).filter(":checked").val());
                                aspit.saveCookie("subtotalKamokuCheckBox_k", $(searchForm.subtotalKamokuCheckBox_k).filter(":checked").val());
                                aspit.saveCookie("subtotalVoucherCheckBox_k", $(searchForm.subtotalVoucherCheckBox_k).filter(":checked").val());
                                aspit.saveCookie("subtotalGyotaiCheckBox_s", $(searchForm.subtotalGyotaiCheckBox_s).filter(":checked").val());
                                aspit.saveCookie("subtotalChikuCheckBox_s", $(searchForm.subtotalChikuCheckBox_s).filter(":checked").val());
                                aspit.saveCookie("subtotalTenpoCheckBox_s", $(searchForm.subtotalTenpoCheckBox_s).filter(":checked").val());
                                // 押下されたボタン(出力履歴、プレビュー、ダウンロード)の種類をセット
                                $(searchForm.commandType).prop("value", vOutputType);
                                // 処理IDをクリア
                                $(searchForm.shoriID).prop("value", "");
                                // 出力履歴を閉じない(再表示させる)ための制御
                                $(searchForm.view03Close).prop("value", "0");
                                // 初回の再表示は通常よりも早く行うための制御
                                $(searchForm.view03First).prop("value", "1");
                                //出力履歴レイヤ表示
                                $("#retryCount").val(0);
                                asOpenView03Layer(aspit.getFormData(searchForm, null, null), vOutputType);
                            }
                        });
                }
            });
    } else {
        // 押下されたボタン(出力履歴、プレビュー、ダウンロード)の種類をセット
        $(searchForm.commandType).prop("value", vOutputType);
        // 処理IDをクリア
        $(searchForm.shoriID).prop("value", "");
        // 出力履歴を閉じない(再表示させる)ための制御
        $(searchForm.view03Close).prop("value", "0");
        // 初回の再表示は通常よりも早く行うための制御
        $(searchForm.view03First).prop("value", "1");
        //出力履歴レイヤ表示
        $("#retryCount").val(0);
        asOpenView03Layer(aspit.getFormData(searchForm, null, null), vOutputType);
    }
}

/**
 * 出力履歴レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vOutputType 出力タイプ(1:プレビュー、2:ダウンロード、3:出力履歴)
 */
function asOpenView03Layer(vData, vOutputType) {
    if ($(searchForm.view03Close).val() === "1") {
        return;
    }
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideView03Message();
    if (vOutputType === OUTPUT_TYPE_PREVIEW || vOutputType === OUTPUT_TYPE_DOWNLOAD) {
        asHideMainMessage();
        $("#resultContainer").empty().hide();
    }
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asOpenView03Layer"
        , url: URL_LOAD_VIEW03
        , data: vData
        , success: function () {
            asInitialize_View03();
            aspit.openLayer(xLayerLevel);
            if ($(searchForm.commandType).val() === "1" || $(searchForm.commandType).val() === "2") {
                asInsertDataView03(vData);
            }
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

function asOpenView03Layer_last(vData) {
    if ($(searchForm.view03Close).val() === "1") {
        return;
    }
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideView03Message();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asOpenView03Layer"
        , url: URL_LOAD_VIEW03
        , data: vData
        , success: function () {
            asInitialize_View03();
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
 * 出力履歴レイヤ初期化処理。
 *
 */
function asInitialize_View03() {
    //フォームコンポーネントの初期化
    insertForm.reset();

    switch ($("#resultCodeView03").val() - 0) {
        case CODE_SUCCESSFUL:
            asHideView03Message();
            break;
        case CODE_NO_RECORD_OUTPUT_HISTORY:
            asShowView03Message(getAspitMessage(CODE_NO_RECORD_OUTPUT_HISTORY));
            break;
        case CODE_SQL_TIMEOUT:
            asShowView03Message(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            asShowView03Message(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

/**
 * 最初のページボタン押下時処理。
 *
 */
function asOnClickPageFirst() {
    searchForm.pageNumber.value = 1;
    searchForm.createDateTime.value = meisaiForm.createDateTime.value;
    searchForm.newPageMethod.value = meisaiForm.newPageMethod.value;
    searchForm.meisaiOutputContentsMethod.value = meisaiForm.meisaiOutputContentsMethod.value;
    searchForm.meisaiOutputContentsCheckBox.value = meisaiForm.meisaiOutputContentsCheckBox.value;
    asSearchMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 前のページボタン押下時処理。
 *
 */
function asOnClickPagePrev() {
    searchForm.pageNumber.value = parseInt(searchForm.pageNumber.value) - 1;
    searchForm.createDateTime.value = meisaiForm.createDateTime.value;
    searchForm.newPageMethod.value = meisaiForm.newPageMethod.value;
    searchForm.meisaiOutputContentsMethod.value = meisaiForm.meisaiOutputContentsMethod.value;
    searchForm.meisaiOutputContentsCheckBox.value = meisaiForm.meisaiOutputContentsCheckBox.value;
    asSearchMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 次のページボタン押下時処理。
 *
 */
function asOnClickPageNext() {
    searchForm.pageNumber.value = parseInt(searchForm.pageNumber.value) + 1;
    searchForm.createDateTime.value = meisaiForm.createDateTime.value;
    searchForm.newPageMethod.value = meisaiForm.newPageMethod.value;
    searchForm.meisaiOutputContentsMethod.value = meisaiForm.meisaiOutputContentsMethod.value;
    searchForm.meisaiOutputContentsCheckBox.value = meisaiForm.meisaiOutputContentsCheckBox.value;
    asSearchMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 最後のページボタン押下時処理。
 *
 */
function asOnClickPageLast() {
    searchForm.pageNumber.value = meisaiForm.totalPageNumber.value;
    searchForm.createDateTime.value = meisaiForm.createDateTime.value;
    searchForm.newPageMethod.value = meisaiForm.newPageMethod.value;
    searchForm.meisaiOutputContentsMethod.value = meisaiForm.meisaiOutputContentsMethod.value;
    searchForm.meisaiOutputContentsCheckBox.value = meisaiForm.meisaiOutputContentsCheckBox.value;
    asSearchMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 登録実行処理(View02)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asInsertDataView02(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asInsertDataView02"
        , url: URL_INSERT_VIEW02
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {string} createDateTime
             * @property {string} newPageMethod
             * @property {string} meisaiOutputContentsMethod
             * @property {string} meisaiOutputContentsCheckBox
             * @property {string} shoriID
             * @property {string} batchId
             */
            if (json.resultMessage !== "") {
                asShowMainMessage(json.resultMessage);
            } else if (json.resultCode === 0) {
                $("#createDateTime").val(json.createDateTime);
                $("#newPageMethod").val(json.newPageMethod);
                $("#meisaiOutputContentsMethod").val(json.meisaiOutputContentsMethod);
                $("#meisaiOutputContentsCheckBox").val(json.meisaiOutputContentsCheckBox);
                $("#shoriID").val(json.shoriID);
                $("#batchId").val(json.batchId);
                window.setTimeout(function () {
                    asUpdateCheckView02(aspit.getFormData(searchForm, null, null));
                }, 1000);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            aspit.toggleSearchBlock(false);
        }
    });
}

/**
 * 登録実行処理(VIEW03)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asInsertDataView03(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asInsertDataView03"
        , url: URL_INSERT_VIEW03
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {string} shoriID
             * @property {string} batchId
             */
            if (json.resultMessage !== "") {
                asShowMainMessage(json.resultMessage);
            } else if (json.resultCode === 0) {
                $("#shoriID").val(json.shoriID);
                $("#batchId").val(json.batchId);
                window.setTimeout(function () {
                    asUpdateCheckView03(aspit.getFormData(searchForm, null, null));
                }, 1000);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowView03Message(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 処理ステータス更新チェック処理(View02)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asUpdateCheckView02(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateCheckView02"
        , url: URL_UPDATE_CHECK_VIEW02
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {bool} exeStatusFlag
             */
            if (json.exeStatusFlag === "success") {
                asSearchMeisai(vData);
            } else if (json.exeStatusFlag === "process") {
                setTimeout(function () {
                    asUpdateCheckView02(vData);
                }, 5000);
            } else if (json.exeStatusFlag === "retry") {
                //バッチ起動チェックエラー（1秒後リトライ）
                var objRetryCount = $("#retryCount");
                var numRetryCount = parseInt(objRetryCount.val()) + 1;
                objRetryCount.val(numRetryCount);
                if (objRetryCount.val() >= 3) {
                    asShowMainMessage(json.resultMessage);
                } else {
                    setTimeout(function () {
                        asUpdateCheckView02(vData);
                    }, 1000);
                }
            } else {
                asShowMainMessage(json.resultMessage);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
        }
    });
}

/**
 * 処理ステータス更新チェック処理(VIEW03)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asUpdateCheckView03(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateCheckView03"
        , url: URL_UPDATE_CHECK_VIEW03
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {bool} isRedisplay
             * @property {bool} isBatchErr
             */
            if (json.resultMessage !== "") {
                if (json.isBatchErr) {
                    //バッチ起動チェックエラー（1秒後リトライ）
                    var objRetryCount = $("#retryCount");
                    var numRetryCount = parseInt(objRetryCount.val()) + 1;
                    objRetryCount.val(numRetryCount);
                    if (objRetryCount.val() < 3) {
                        setTimeout(function () {
                            asUpdateCheckView03(vData);
                        }, 1000);
                    }
                }
                //出力履歴を閉じる(再表示させない)ための制御
                $(searchForm.view03Close).val("1");
                aspit.closeLayer(1);
                //検索条件入力部非表示化
                aspit.toggleSearchBlock(false);
                asShowMainMessage(json.resultMessage);
            } else if (json.resultCode === 0) {
                var waitTime;
                if ($(searchForm.view03First).val() === "1") {
                    waitTime = 500;
                } else {
                    waitTime = 5000;
                }
                if ($(searchForm.view03Close).val() === "0") {
                    if (json.isRedisplay) {
                        setTimeout(function () {
                            asOpenView03Layer(vData);
                        }, waitTime);
                    } else {
                        setTimeout(function () {
                            asOpenView03Layer_last(vData);
                        }, waitTime);
                    }
                }
                $(searchForm.view03First).prop("value", "0");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowView03Message(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 買掛元帳の仕入先コード・指定方法の変更時処理。
 *
 */
function asChangeShiiresakiCodeMethod_k() {
    var $shiiresakiCodeRangeArea = $("#shiiresakiCodeRangeArea_k");
    var $shiiresakiCodeListArea = $("#shiiresakiCodeListArea_k");
    switch ($(searchForm.shiiresakiCodeMethod_k).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.shiiresakiCodeFrom_k).prop("disabled", false);
            $(searchForm.shiiresakiCodeTo_k).prop("disabled", true);
            $(searchForm.shiiresakiCodeList_k).prop("disabled", true);
            $shiiresakiCodeListArea.hide();
            $shiiresakiCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.shiiresakiCodeFrom_k).prop("disabled", true);
            $(searchForm.shiiresakiCodeTo_k).prop("disabled", true);
            $(searchForm.shiiresakiCodeList_k).prop("disabled", false);
            $shiiresakiCodeRangeArea.hide();
            $shiiresakiCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.shiiresakiCodeFrom_k).prop("disabled", false);
            $(searchForm.shiiresakiCodeTo_k).prop("disabled", false);
            $(searchForm.shiiresakiCodeList_k).prop("disabled", true);
            $shiiresakiCodeListArea.hide();
            $shiiresakiCodeRangeArea.show();
            break;
    }
}

/**
 * 買掛元帳の自社仕入先コード・指定方法の変更時処理。
 *
 */
function asChangeHouseShiiresakiCodeMethod_k() {
    var $houseShiiresakiCodeRangeArea = $("#houseShiiresakiCodeRangeArea_k");
    var $houseShiiresakiCodeListArea = $("#houseShiiresakiCodeListArea_k");
    switch ($(searchForm.houseShiiresakiCodeMethod_k).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.houseShiiresakiCodeFrom_k).prop("disabled", false);
            $(searchForm.houseShiiresakiCodeTo_k).prop("disabled", true);
            $(searchForm.houseShiiresakiCodeList_k).prop("disabled", true);
            $houseShiiresakiCodeListArea.hide();
            $houseShiiresakiCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.houseShiiresakiCodeFrom_k).prop("disabled", true);
            $(searchForm.houseShiiresakiCodeTo_k).prop("disabled", true);
            $(searchForm.houseShiiresakiCodeList_k).prop("disabled", false);
            $houseShiiresakiCodeRangeArea.hide();
            $houseShiiresakiCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.houseShiiresakiCodeFrom_k).prop("disabled", false);
            $(searchForm.houseShiiresakiCodeTo_k).prop("disabled", false);
            $(searchForm.houseShiiresakiCodeList_k).prop("disabled", true);
            $houseShiiresakiCodeListArea.hide();
            $houseShiiresakiCodeRangeArea.show();
            break;
    }
}

/**
 * 仕入帳の仕入先コード・指定方法の変更時処理。
 *
 */
function asChangeShiiresakiCodeMethod_s() {
    var $shiiresakiCodeRangeArea = $("#shiiresakiCodeRangeArea_s");
    var $shiiresakiCodeListArea = $("#shiiresakiCodeListArea_s");
    switch ($(searchForm.shiiresakiCodeMethod_s).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.shiiresakiCodeFrom_s).prop("disabled", false);
            $(searchForm.shiiresakiCodeTo_s).prop("disabled", true);
            $(searchForm.shiiresakiCodeList_s).prop("disabled", true);
            $shiiresakiCodeListArea.hide();
            $shiiresakiCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.shiiresakiCodeFrom_s).prop("disabled", true);
            $(searchForm.shiiresakiCodeTo_s).prop("disabled", true);
            $(searchForm.shiiresakiCodeList_s).prop("disabled", false);
            $shiiresakiCodeRangeArea.hide();
            $shiiresakiCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.shiiresakiCodeFrom_s).prop("disabled", false);
            $(searchForm.shiiresakiCodeTo_s).prop("disabled", false);
            $(searchForm.shiiresakiCodeList_s).prop("disabled", true);
            $shiiresakiCodeListArea.hide();
            $shiiresakiCodeRangeArea.show();
            break;
    }
}

/**
 * 仕入帳の自社仕入先コード・指定方法の変更時処理。
 *
 */
function asChangeHouseShiiresakiCodeMethod_s() {
    var $houseShiiresakiCodeRangeArea = $("#houseShiiresakiCodeRangeArea_s");
    var $houseShiiresakiCodeListArea = $("#houseShiiresakiCodeListArea_s");
    switch ($(searchForm.houseShiiresakiCodeMethod_s).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.houseShiiresakiCodeFrom_s).prop("disabled", false);
            $(searchForm.houseShiiresakiCodeTo_s).prop("disabled", true);
            $(searchForm.houseShiiresakiCodeList_s).prop("disabled", true);
            $houseShiiresakiCodeListArea.hide();
            $houseShiiresakiCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.houseShiiresakiCodeFrom_s).prop("disabled", true);
            $(searchForm.houseShiiresakiCodeTo_s).prop("disabled", true);
            $(searchForm.houseShiiresakiCodeList_s).prop("disabled", false);
            $houseShiiresakiCodeRangeArea.hide();
            $houseShiiresakiCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.houseShiiresakiCodeFrom_s).prop("disabled", false);
            $(searchForm.houseShiiresakiCodeTo_s).prop("disabled", false);
            $(searchForm.houseShiiresakiCodeList_s).prop("disabled", true);
            $houseShiiresakiCodeListArea.hide();
            $houseShiiresakiCodeRangeArea.show();
            break;
    }
}

/**
 * 仕入帳の店舗コード・指定方法の変更時処理。
 *
 */
function asChangeTenpoCodeMethod_s() {
    var $tenpoCodeRangeArea = $("#tenpoCodeRangeArea_s");
    var $tenpoCodeListArea = $("#tenpoCodeListArea_s");
    switch ($(searchForm.tenpoCodeMethod_s).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.tenpoCodeFrom_s).prop("disabled", false);
            $(searchForm.tenpoCodeTo_s).prop("disabled", true);
            $(searchForm.tenpoCodeList_s).prop("disabled", true);
            $tenpoCodeListArea.hide();
            $tenpoCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.tenpoCodeFrom_s).prop("disabled", true);
            $(searchForm.tenpoCodeTo_s).prop("disabled", true);
            $(searchForm.tenpoCodeList_s).prop("disabled", false);
            $tenpoCodeRangeArea.hide();
            $tenpoCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.tenpoCodeFrom_s).prop("disabled", false);
            $(searchForm.tenpoCodeTo_s).prop("disabled", false);
            $(searchForm.tenpoCodeList_s).prop("disabled", true);
            $tenpoCodeListArea.hide();
            $tenpoCodeRangeArea.show();
            break;
    }
}

/**
 * 仕入帳の部門コード・指定方法の変更時処理。
 *
 */
function asChangeBumonCodeMethod_s() {
    var $bumonCodeRangeArea = $("#bumonCodeRangeArea_s");
    var $bumonCodeListArea = $("#bumonCodeListArea_s");
    switch ($(searchForm.bumonCodeMethod_s).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.bumonCodeFrom_s).prop("disabled", false);
            $(searchForm.bumonCodeTo_s).prop("disabled", true);
            $(searchForm.bumonCodeList_s).prop("disabled", true);
            $bumonCodeListArea.hide();
            $bumonCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.bumonCodeFrom_s).prop("disabled", true);
            $(searchForm.bumonCodeTo_s).prop("disabled", true);
            $(searchForm.bumonCodeList_s).prop("disabled", false);
            $bumonCodeRangeArea.hide();
            $bumonCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.bumonCodeFrom_s).prop("disabled", false);
            $(searchForm.bumonCodeTo_s).prop("disabled", false);
            $(searchForm.bumonCodeList_s).prop("disabled", true);
            $bumonCodeListArea.hide();
            $bumonCodeRangeArea.show();
            break;
    }
}

/**
 * 仕入帳の営業所コード・指定方法の変更時処理。
 *
 */
function asChangeEigyoushoCodeMethod_s() {
    var $eigyoushoCodeRangeArea = $("#eigyoushoCodeRangeArea_s");
    var $eigyoushoCodeListArea = $("#eigyoushoCodeListArea_s");
    switch ($(searchForm.eigyoushoCodeMethod_s).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.eigyoushoCodeFrom_s).prop("disabled", false);
            $(searchForm.eigyoushoCodeTo_s).prop("disabled", true);
            $(searchForm.eigyoushoCodeList_s).prop("disabled", true);
            $eigyoushoCodeListArea.hide();
            $eigyoushoCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.eigyoushoCodeFrom_s).prop("disabled", true);
            $(searchForm.eigyoushoCodeTo_s).prop("disabled", true);
            $(searchForm.eigyoushoCodeList_s).prop("disabled", false);
            $eigyoushoCodeRangeArea.hide();
            $eigyoushoCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.eigyoushoCodeFrom_s).prop("disabled", false);
            $(searchForm.eigyoushoCodeTo_s).prop("disabled", false);
            $(searchForm.eigyoushoCodeList_s).prop("disabled", true);
            $eigyoushoCodeListArea.hide();
            $eigyoushoCodeRangeArea.show();
            break;
    }
}

/**
 * 仕入帳の科目コード・指定方法の変更時処理。
 *
 */
function asChangeKamokuCodeMethod_s() {
    var $kamokuCodeRangeArea = $("#kamokuCodeRangeArea_s");
    var $kamokuCodeListArea = $("#kamokuCodeListArea_s");
    switch ($(searchForm.kamokuCodeMethod_s).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.kamokuCodeFrom_s).prop("disabled", false);
            $(searchForm.kamokuCodeTo_s).prop("disabled", true);
            $(searchForm.kamokuCodeList_s).prop("disabled", true);
            $kamokuCodeListArea.hide();
            $kamokuCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.kamokuCodeFrom_s).prop("disabled", true);
            $(searchForm.kamokuCodeTo_s).prop("disabled", true);
            $(searchForm.kamokuCodeList_s).prop("disabled", false);
            $kamokuCodeRangeArea.hide();
            $kamokuCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.kamokuCodeFrom_s).prop("disabled", false);
            $(searchForm.kamokuCodeTo_s).prop("disabled", false);
            $(searchForm.kamokuCodeList_s).prop("disabled", true);
            $kamokuCodeListArea.hide();
            $kamokuCodeRangeArea.show();
            break;
    }
}

/**
 * 仕入帳の伝票番号・指定方法の変更時処理。
 *
 */
function asChangeVoucherNumberMethod_s() {
    var $voucherNumberRangeArea = $("#voucherNumberRangeArea_s");
    var $voucherNumberListArea = $("#voucherNumberListArea_s");
    switch ($(searchForm.voucherNumberMethod_s).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.voucherNumberFrom_s).prop("disabled", false);
            $(searchForm.voucherNumberTo_s).prop("disabled", true);
            $(searchForm.voucherNumberList_s).prop("disabled", true);
            $voucherNumberListArea.hide();
            $voucherNumberRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.voucherNumberFrom_s).prop("disabled", true);
            $(searchForm.voucherNumberTo_s).prop("disabled", true);
            $(searchForm.voucherNumberList_s).prop("disabled", false);
            $voucherNumberRangeArea.hide();
            $voucherNumberListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.voucherNumberFrom_s).prop("disabled", false);
            $(searchForm.voucherNumberTo_s).prop("disabled", false);
            $(searchForm.voucherNumberList_s).prop("disabled", true);
            $voucherNumberListArea.hide();
            $voucherNumberRangeArea.show();
            break;
    }
}

/**
 * 仕入帳の伝票合計金額・指定方法の変更時処理。
 *
 */
function asChangeVoucherSumAmountMethod_s() {
    switch ($(searchForm.voucherSumAmountMethod_s).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.voucherSumAmountFrom_s).prop("disabled", false);
            $(searchForm.voucherSumAmountTo_s).prop("disabled", true);
            break;
        case "4":
            //範囲指定
            $(searchForm.voucherSumAmountFrom_s).prop("disabled", false);
            $(searchForm.voucherSumAmountTo_s).prop("disabled", false);
            break;
    }
}

/**
 * 仕入帳の企業食材コード・指定方法の変更時処理。
 *
 */
function asChangeKigyoShokuzaiCodeMethod_s() {
    var $kigyoShokuzaiCodeRangeArea = $("#kigyoShokuzaiCodeRangeArea_s");
    var $kigyoShokuzaiCodeListArea = $("#kigyoShokuzaiCodeListArea_s");
    switch ($(searchForm.kigyoShokuzaiCodeMethod_s).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.kigyoShokuzaiCodeFrom_s).prop("disabled", false);
            $(searchForm.kigyoShokuzaiCodeTo_s).prop("disabled", true);
            $(searchForm.kigyoShokuzaiCodeList_s).prop("disabled", true);
            $kigyoShokuzaiCodeListArea.hide();
            $kigyoShokuzaiCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.kigyoShokuzaiCodeFrom_s).prop("disabled", true);
            $(searchForm.kigyoShokuzaiCodeTo_s).prop("disabled", true);
            $(searchForm.kigyoShokuzaiCodeList_s).prop("disabled", false);
            $kigyoShokuzaiCodeRangeArea.hide();
            $kigyoShokuzaiCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.kigyoShokuzaiCodeFrom_s).prop("disabled", false);
            $(searchForm.kigyoShokuzaiCodeTo_s).prop("disabled", false);
            $(searchForm.kigyoShokuzaiCodeList_s).prop("disabled", true);
            $kigyoShokuzaiCodeListArea.hide();
            $kigyoShokuzaiCodeRangeArea.show();
            break;
    }
}

/**
 * 仕入帳の仕入単価・指定方法の変更時処理。
 *
 */
function asChangeShiireTankaMethod_s() {
    switch ($(searchForm.shiireTankaMethod_s).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.shiireTankaFrom_s).prop("disabled", false);
            $(searchForm.shiireTankaTo_s).prop("disabled", true);
            break;
        case "4":
            //範囲指定
            $(searchForm.shiireTankaFrom_s).prop("disabled", false);
            $(searchForm.shiireTankaTo_s).prop("disabled", false);
            break;
    }
}

/**
 * 仕入帳の仕入金額・指定方法の変更時処理。
 *
 */
function asChangeShiireAmountMethod_s() {
    switch ($(searchForm.shiireAmountMethod_s).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.shiireAmountFrom_s).prop("disabled", false);
            $(searchForm.shiireAmountTo_s).prop("disabled", true);
            break;
        case "4":
            //範囲指定
            $(searchForm.shiireAmountFrom_s).prop("disabled", false);
            $(searchForm.shiireAmountTo_s).prop("disabled", false);
            break;
    }
}

/**
 * 買掛元帳の明細出力内容・変更時処理。
 *
 */
function asChangeMeisaiOutputContentsMethod_k() {
    switch ($(searchForm.meisaiOutputContentsMethod_k).filter(":checked").val()) {
        case "1":
            //店舗合計
            $(searchForm.subtotalGyotaiCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalChikuCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalTenpoCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalBumonCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalEigyoushoCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalKamokuCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalVoucherCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalEigyoushoCheckBox_k).prop("checked", false);
            asChangeSubtotalGyotaiCheckBox_k();
            asChangeSubtotalChikuCheckBox_k();
            break;
        case "2":
            //部門合計
            $(searchForm.subtotalGyotaiCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalChikuCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalTenpoCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalBumonCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalEigyoushoCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalKamokuCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalVoucherCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalEigyoushoCheckBox_k).prop("checked", false);
            asChangeSubtotalGyotaiCheckBox_k();
            asChangeSubtotalChikuCheckBox_k();
            break;
        case "8":
            //営業所合計
            $(searchForm.subtotalGyotaiCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalChikuCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalTenpoCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalBumonCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalEigyoushoCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalKamokuCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalVoucherCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalEigyoushoCheckBox_k).prop("checked", false);
            break;
        case "3":
            //科目合計
            $(searchForm.subtotalGyotaiCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalChikuCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalTenpoCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalKamokuCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalVoucherCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalEigyoushoCheckBox_k).prop("checked", false);
            asChangeSubtotalGyotaiCheckBox_k();
            asChangeSubtotalChikuCheckBox_k();
            asChangeSubtotalTenpoCheckBox_k();
            break;
        case "4":
            //伝票合計(店舗部門順)
            $(searchForm.subtotalGyotaiCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalChikuCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalTenpoCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalEigyoushoCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalKamokuCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalVoucherCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalEigyoushoCheckBox_k).prop("checked", false);
            asChangeSubtotalGyotaiCheckBox_k();
            asChangeSubtotalChikuCheckBox_k();
            asChangeSubtotalTenpoCheckBox_k();
            break;
        case "9":
            //伝票合計(仕入先営業所順)
            $(searchForm.subtotalGyotaiCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalChikuCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalTenpoCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalBumonCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalEigyoushoCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalKamokuCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalVoucherCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalEigyoushoCheckBox_k).prop("checked", false);
            break;
        case "5":
            //伝票明細(店舗部門順)
            $(searchForm.subtotalGyotaiCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalChikuCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalTenpoCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalKamokuCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalVoucherCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalEigyoushoCheckBox_k).prop("checked", false);
            asChangeSubtotalGyotaiCheckBox_k();
            asChangeSubtotalChikuCheckBox_k();
            asChangeSubtotalTenpoCheckBox_k();
            break;
        case "10":
            //伝票明細(仕入先営業所順)
            $(searchForm.subtotalGyotaiCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalChikuCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalTenpoCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalBumonCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalEigyoushoCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalKamokuCheckBox_k).prop("disabled", true);
            $(searchForm.subtotalVoucherCheckBox_k).prop("disabled", false);
            $(searchForm.subtotalEigyoushoCheckBox_k).prop("checked", false);
            break;
    }
}

/**
 * 明細部の改ページ単位変更時処理。
 *
 * @param vObj           選択変更<select>
 */
function asChangeNewPageUnit(vObj) {
    searchForm.pageNumber.value = vObj.value;
    searchForm.createDateTime.value = meisaiForm.createDateTime.value;
    searchForm.newPageMethod.value = meisaiForm.newPageMethod.value;
    searchForm.meisaiOutputContentsMethod.value = meisaiForm.meisaiOutputContentsMethod.value;
    searchForm.meisaiOutputContentsCheckBox.value = meisaiForm.meisaiOutputContentsCheckBox.value;
    asSearchMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 買掛元帳の小計表示：業態小計・変更時処理。
 *
 */
function asChangeSubtotalGyotaiCheckBox_k() {
    if ($(searchForm.subtotalGyotaiCheckBox_k).filter(":checked").val()) {
        $(searchForm.subtotalChikuCheckBox_k).prop("disabled", true);
    } else {
        $(searchForm.subtotalChikuCheckBox_k).prop("disabled", false);
    }
    asChangeMeisaiOutputContentsEigyoushoCheckBox_k();
}

/**
 * 買掛元帳の小計表示：地区小計・変更時処理。
 *
 */
function asChangeSubtotalChikuCheckBox_k() {
    if ($(searchForm.subtotalChikuCheckBox_k).filter(":checked").val()) {
        $(searchForm.subtotalGyotaiCheckBox_k).prop("disabled", true);
    } else {
        $(searchForm.subtotalGyotaiCheckBox_k).prop("disabled", false);
    }
    asChangeMeisaiOutputContentsEigyoushoCheckBox_k();
}

/**
 * 買掛元帳の小計表示：営業所小計・変更時処理。
 *
 */
function asChangeSubtotalEigyoushoCheckBox_k() {
    if ($(searchForm.subtotalEigyoushoCheckBox_k).filter(":checked").val()) {
        $(searchForm.subtotalGyotaiCheckBox_k).prop("disabled", true);
        $(searchForm.subtotalChikuCheckBox_k).prop("disabled", true);
        $(searchForm.subtotalTenpoCheckBox_k).prop("disabled", true);
        $(searchForm.subtotalBumonCheckBox_k).prop("disabled", true);
        $(searchForm.subtotalKamokuCheckBox_k).prop("disabled", true);
    } else {
        switch ($(searchForm.meisaiOutputContentsMethod_k).filter(":checked").val()) {
            //明細出力内容
            case "1":
                //店舗合計
                //業態・地区を活性化
                $(searchForm.subtotalGyotaiCheckBox_k).prop("disabled", false);
                $(searchForm.subtotalChikuCheckBox_k).prop("disabled", false);
                break;
            case "2":
            case "3":
                //部門合計・科目合計
                //業態・地区・店舗を活性化
                $(searchForm.subtotalGyotaiCheckBox_k).prop("disabled", false);
                $(searchForm.subtotalChikuCheckBox_k).prop("disabled", false);
                $(searchForm.subtotalTenpoCheckBox_k).prop("disabled", false);
                break;
            case "8":
            case "4":
            case "5":
                //営業所合計
                //伝票合計(店舗部門順)
                //伝票明細(店舗部門順)
                //元々、営業所小計が非活性のため起こりえない
                break;
            case "9":
                //伝票合計(仕入先営業所順)
                //営業所を活性化(asChangeMeisaiOutputContentsEigyoushoCheckBox_k()で行う)
                break;
            case "10":
                //伝票明細(仕入先営業所順)
                //伝票を活性化
                $(searchForm.subtotalVoucherCheckBox_k).prop("disabled", false);
                break;
        }
    }
    asChangeMeisaiOutputContentsEigyoushoCheckBox_k();
}

/**
 * 買掛元帳の小計表示：買掛元帳の小計表示/明細出力内容による営業所小計・変更時処理。
 *
 */
function asChangeMeisaiOutputContentsEigyoushoCheckBox_k() {
    const $contentsMethod = $(searchForm.meisaiOutputContentsMethod_k);
    const $chiku = $(searchForm.subtotalChikuCheckBox_k);
    const $gyotai = $(searchForm.subtotalGyotaiCheckBox_k);
    const $tenpo = $(searchForm.subtotalTenpoCheckBox_k);
    const $bumon = $(searchForm.subtotalBumonCheckBox_k);
    const $kamoku = $(searchForm.subtotalKamokuCheckBox_k);

    if ($contentsMethod.filter(":checked").val() === "8" ||
        $contentsMethod.filter(":checked").val() === "4" ||
        $contentsMethod.filter(":checked").val() === "5") {
        //明細出力内容が 8:営業所合計、4:伝票合計（店舗部門順）、5:伝票明細（仕入先営業所）の場合、営業所小計は非活性
        $(searchForm.subtotalEigyoushoCheckBox_k).prop("disabled", true);
    } else {
        if (($chiku.filter(":checked").val() && !$chiku.is(":disabled")) ||
            ($gyotai.filter(":checked").val() && !$gyotai.is(":disabled")) ||
            ($tenpo.filter(":checked").val() && !$tenpo.is(":disabled")) ||
            ($bumon.filter(":checked").val() && !$bumon.is(":disabled")) ||
            ($kamoku.filter(":checked").val()) && !$kamoku.is(":disabled")) {
            $(searchForm.subtotalEigyoushoCheckBox_k).prop("disabled", true);
        } else {
            //活性化している企業側の小計(「業態小計」「地区小計」「店舗小計」「部門小計」「科目小計」)が選択されていない場合、営業所小計は活性
            $(searchForm.subtotalEigyoushoCheckBox_k).prop("disabled", false);
        }
    }
}

/**
 * 買掛元帳の小計表示：店舗小計・変更時処理。
 *
 */
function asChangeSubtotalTenpoCheckBox_k() {
    if ($(searchForm.subtotalTenpoCheckBox_k).filter(":checked").val()) {
        if ($(searchForm.meisaiOutputContentsMethod_k).filter(":checked").val() === "3" ||
            $(searchForm.meisaiOutputContentsMethod_k).filter(":checked").val() === "4" ||
            $(searchForm.meisaiOutputContentsMethod_k).filter(":checked").val() === "5") {
            $(searchForm.subtotalBumonCheckBox_k).prop("disabled", false);
        }
    } else {
        $(searchForm.subtotalBumonCheckBox_k).prop("disabled", true);
    }
    asChangeMeisaiOutputContentsEigyoushoCheckBox_k();
}

/**
 * 仕入帳の改ページ単位：部門単位・選択時処理。
 *
 */
function asChangeNewPageMethod_s() {
    if (!$(searchForm.isTenpo).val()) {
        $(searchForm.meisaiOutputContentsMethod_s[1]).prop("disabled", false);
        if ($(searchForm.newPageMethod_s).filter(":checked").val() === "3" && !$(searchForm.isTenpo).val()) {
            if ($(searchForm.meisaiOutputContentsMethod_s).filter(":checked").val() === "1") {
                $(searchForm.meisaiOutputContentsMethod_s[6]).prop("checked", true);
                $(searchForm.meisaiOutputContentsCheckBox_s).prop("disabled", false);
                asChangeMeisaiOutputContentsMethod_s();
            }
            $(searchForm.meisaiOutputContentsMethod_s[0]).prop("disabled", true);
            $(searchForm.meisaiOutputContentsMethod_s[2]).prop("disabled", true);
        } else {
            $(searchForm.meisaiOutputContentsMethod_s[0]).prop("disabled", false);
        }
        if ($(searchForm.newPageMethod_s).filter(":checked").val() === "4") {
            $(searchForm.meisaiOutputContentsMethod_s[0]).prop("disabled", true);
            $(searchForm.meisaiOutputContentsMethod_s[1]).prop("disabled", true);
            $(searchForm.meisaiOutputContentsMethod_s[2]).prop("disabled", false);
            asChangeMeisaiOutputContentsMethod_s();
        } else {
            $(searchForm.meisaiOutputContentsMethod_s[2]).prop("disabled", true);
        }
    } else {
        if ($(searchForm.newPageMethod_s).filter(":checked").val() === "4") {
            $(searchForm.meisaiOutputContentsMethod_s[0]).prop("disabled", true);
            $(searchForm.meisaiOutputContentsMethod_s[1]).prop("disabled", false);
        } else {
            $(searchForm.meisaiOutputContentsMethod_s[0]).prop("disabled", false);
            $(searchForm.meisaiOutputContentsMethod_s[1]).prop("disabled", true);
        }
        asChangeMeisaiOutputContentsMethod_s();
    }
}

/**
 * 仕入帳の明細出力内容・変更時処理。
 *
 */
function asChangeMeisaiOutputContentsMethod_s_all() {
    $(searchForm.meisaiOutputContentsCheckBox_s).prop("disabled", true);
    if ($(searchForm.meisaiOutputContentsMethod_s).filter(":checked").val() === "5") {
        $(searchForm.meisaiOutputContentsCheckBox_s).prop("disabled", false);
        $(searchForm.meisaiOutputContentsCheckBox2_s).prop("checked", false);
    }
    if ($(searchForm.meisaiOutputContentsMethod_s).filter(":checked").val() === "10") {
        $(searchForm.meisaiOutputContentsCheckBox2_s).prop("disabled", false);
        $(searchForm.meisaiOutputContentsCheckBox_s).prop("checked", false);
    } else {
        $(searchForm.meisaiOutputContentsCheckBox2_s).prop("disabled", true);
    }
    asChangeMeisaiOutputContentsMethod_s();
}

/**
 * 仕入帳の明細出力内容：条件に～・変更時処理。
 *
 */
function asChangeMeisaiOutputContentsCheckBox_s() {
    if ($(searchForm.meisaiOutputContentsCheckBox_s).filter(":checked").val()) {
        $(searchForm.subtotalVoucherCheckBox_s).prop("disabled", true);
        $(searchForm.subtotalVoucherCheckBox_s).prop("checked", false);
    } else {
        $(searchForm.subtotalVoucherCheckBox_s).prop("disabled", false);
        $(searchForm.subtotalVoucherCheckBox_s).prop("checked", true);
    }
}

/**
 * 仕入帳の明細出力内容：条件に～・変更時処理。
 *
 */
function asChangeMeisaiOutputContentsCheckBox2_s() {
    if ($(searchForm.meisaiOutputContentsCheckBox2_s).filter(":checked").val()) {
        $(searchForm.subtotalVoucherCheckBox_s).prop("disabled", true);
        $(searchForm.subtotalVoucherCheckBox_s).prop("checked", false);
    } else {
        $(searchForm.subtotalVoucherCheckBox_s).prop("disabled", false);
        $(searchForm.subtotalVoucherCheckBox_s).prop("checked", true);
    }
}

/**
 * 仕入帳の小計表示：業態小計・変更時処理。
 *
 */
function asChangeSubtotalGyotaiCheckBox_s() {
    if ($(searchForm.subtotalGyotaiCheckBox_s).filter(":checked").val()) {
        $(searchForm.subtotalChikuCheckBox_s).prop("disabled", true);
    } else {
        $(searchForm.subtotalChikuCheckBox_s).prop("disabled", false);
    }
    asChangeMeisaiOutputContentsEigyoushoCheckBox_s();
}

/**
 * 仕入帳の小計表示：地区小計・変更時処理。
 *
 */
function asChangeSubtotalChikuCheckBox_s() {
    if ($(searchForm.subtotalChikuCheckBox_s).filter(":checked").val()) {
        $(searchForm.subtotalGyotaiCheckBox_s).prop("disabled", true);
    } else {
        $(searchForm.subtotalGyotaiCheckBox_s).prop("disabled", false);
    }
    asChangeMeisaiOutputContentsEigyoushoCheckBox_s();
}

/**
 * 仕入帳の小計表示：営業所小計・変更時処理。
 *
 */
function asChangeSubtotalEigyoushoCheckBox_s() {
    if ($(searchForm.subtotalEigyoushoCheckBox_s).filter(":checked").val()) {
        $(searchForm.subtotalGyotaiCheckBox_s).prop("disabled", true);
        $(searchForm.subtotalChikuCheckBox_s).prop("disabled", true);
        $(searchForm.subtotalTenpoCheckBox_s).prop("disabled", true);
        $(searchForm.subtotalBumonCheckBox_s).prop("disabled", true);
        $(searchForm.subtotalKamokuCheckBox_s).prop("disabled", true);
    } else {
        switch ($(searchForm.meisaiOutputContentsMethod_s).filter(":checked").val()) {
            //明細出力内容
            case "1":
                //店舗合計
                //業態・地区を活性化
                $(searchForm.subtotalGyotaiCheckBox_s).prop("disabled", false);
                $(searchForm.subtotalChikuCheckBox_s).prop("disabled", false);
                break;
            case "2":
            case "3":
                //部門合計・科目合計
                //業態・地区・店舗を活性化
                $(searchForm.subtotalGyotaiCheckBox_s).prop("disabled", false);
                $(searchForm.subtotalChikuCheckBox_s).prop("disabled", false);
                $(searchForm.subtotalTenpoCheckBox_s).prop("disabled", false);
                break;
            case "8":
            case "4":
            case "5":
                //営業所合計
                //伝票合計(店舗部門順)
                //伝票明細(店舗部門順)
                //元々、営業所小計が非活性のため起こりえない
                break;
            case "9":
                //伝票合計(仕入先営業所順)
                //営業所を活性化(asChangeMeisaiOutputContentsEigyoushoCheckBox_s()で行う)
                break;
            case "10":
                //伝票明細(仕入先営業所順)
                if ($(searchForm.meisaiOutputContentsCheckBox2_s).filter(":checked").val()) {
                    //伝票を非活性のまま
                } else {
                    //伝票を活性化
                    $(searchForm.subtotalVoucherCheckBox_s).prop("disabled", false);
                }
                break;
        }
    }
    asChangeMeisaiOutputContentsEigyoushoCheckBox_s();
}

/**
 * 仕入帳の小計表示：仕入帳の小計表示/明細出力内容による営業所小計・変更時処理。
 *
 */
function asChangeMeisaiOutputContentsEigyoushoCheckBox_s() {
    const $chiku = $(searchForm.subtotalChikuCheckBox_s);
    const $gyotai = $(searchForm.subtotalGyotaiCheckBox_s);
    const $tenpo = $(searchForm.subtotalTenpoCheckBox_s);
    const $bumon = $(searchForm.subtotalBumonCheckBox_s);
    const $kamoku = $(searchForm.subtotalKamokuCheckBox_s);
    const $outputContentsMethod = $(searchForm.meisaiOutputContentsMethod_s);

    if ($outputContentsMethod.filter(":checked").val() === "8" ||
        $outputContentsMethod.filter(":checked").val() === "4" ||
        $outputContentsMethod.filter(":checked").val() === "5") {
        //明細出力内容が 8:営業所合計、4:伝票合計（店舗部門順）、5:伝票明細（仕入先営業所）の場合、営業所小計は非活性
        $(searchForm.subtotalEigyoushoCheckBox_s).prop("disabled", true);
    } else {
        if (($chiku.filter(":checked").val() && !$chiku.is(":disabled")) ||
            ($gyotai.filter(":checked").val() && !$gyotai.is(":disabled")) ||
            ($tenpo.filter(":checked").val() && !$tenpo.is(":disabled")) ||
            ($bumon.filter(":checked").val() && !$bumon.is(":disabled")) ||
            ($kamoku.filter(":checked").val() && !$kamoku.is(":disabled"))
        ) {
            $(searchForm.subtotalEigyoushoCheckBox_s).prop("disabled", true);
        } else {
            //活性化している企業側の小計(「業態小計」「地区小計」「店舗小計」「部門小計」「科目小計」)が選択されていない場合、営業所小計は活性
            $(searchForm.subtotalEigyoushoCheckBox_s).prop("disabled", false);
        }
    }
}

/**
 * 仕入帳の明細出力内容・変更時処理。
 *
 */
function asChangeMeisaiOutputContentsMethod_s() {
    switch ($(searchForm.meisaiOutputContentsMethod_s).filter(":checked").val()) {
        case "1":
            //店舗合計
            $(searchForm.subtotalGyotaiCheckBox_s).prop("disabled", false);
            $(searchForm.subtotalChikuCheckBox_s).prop("disabled", false);
            $(searchForm.subtotalTenpoCheckBox_s).prop("disabled", true);
            $(searchForm.subtotalBumonCheckBox_s).prop("disabled", true);
            $(searchForm.subtotalEigyoushoCheckBox_s).prop("disabled", false);
            $(searchForm.subtotalKamokuCheckBox_s).prop("disabled", true);
            $(searchForm.subtotalVoucherCheckBox_s).prop("disabled", true);
            $(searchForm.subtotalEigyoushoCheckBox_s).prop("checked", false);

            //部門コード、部門名を非活性
            asDepartmentInvalid();

            //営業所コード、営業所名を非活性
            asEigyoushoInvalid();

            //科目コード、科目名を非活性
            asSubjectInvalid();

            //伝票情報を非活性
            asVoucherInfoInvalid();

            //伝票明細情報を非活性
            asVoucherDetailsInfoInvalid();

            //小計表示：業態小計・変更時処理
            asChangeSubtotalGyotaiCheckBox_s();
            //小計表示：地区小計・変更時処理
            asChangeSubtotalChikuCheckBox_s();
            break;
        case "2":
            //部門合計
            $(searchForm.subtotalGyotaiCheckBox_s).prop("disabled", false);
            $(searchForm.subtotalChikuCheckBox_s).prop("disabled", false);
            $(searchForm.subtotalTenpoCheckBox_s).prop("disabled", false);
            $(searchForm.subtotalBumonCheckBox_s).prop("disabled", true);
            $(searchForm.subtotalEigyoushoCheckBox_s).prop("disabled", false);
            $(searchForm.subtotalKamokuCheckBox_s).prop("disabled", true);
            $(searchForm.subtotalVoucherCheckBox_s).prop("disabled", true);
            $(searchForm.subtotalEigyoushoCheckBox_s).prop("checked", false);
            asChangeSubtotalTenpoCheckBox_s();
            //部門コード、部門名を活性
            asDepartmentValid();

            //営業所コード、営業所名を非活性
            asEigyoushoInvalid();

            //科目コード、科目名を非活性
            asSubjectInvalid();

            //伝票情報を非活性
            asVoucherInfoInvalid();

            //伝票明細情報を非活性
            asVoucherDetailsInfoInvalid();

            //小計表示：業態小計・変更時処理
            asChangeSubtotalGyotaiCheckBox_s();
            //小計表示：地区小計・変更時処理
            asChangeSubtotalChikuCheckBox_s();
            //小計表示：店舗小計・変更時処理
            asChangeSubtotalTenpoCheckBox_s();
            break;
        case "8":
            //営業所合計
            $(searchForm.subtotalGyotaiCheckBox_s).prop("disabled", true);
            $(searchForm.subtotalChikuCheckBox_s).prop("disabled", true);
            $(searchForm.subtotalTenpoCheckBox_s).prop("disabled", true);
            $(searchForm.subtotalBumonCheckBox_s).prop("disabled", true);
            $(searchForm.subtotalEigyoushoCheckBox_s).prop("disabled", true);
            $(searchForm.subtotalKamokuCheckBox_s).prop("disabled", true);
            $(searchForm.subtotalVoucherCheckBox_s).prop("disabled", true);
            $(searchForm.subtotalEigyoushoCheckBox_s).prop("checked", false);

            //部門コード、部門名を非活性
            asDepartmentInvalid();

            //営業所コード、営業所名を活性
            asEigyoushoValid();

            //科目コード、科目名を非活性
            asSubjectInvalid();

            //伝票情報を非活性
            asVoucherInfoInvalid();

            //伝票明細情報を非活性
            asVoucherDetailsInfoInvalid();
            break;
        case "3":
            //科目合計
            $(searchForm.subtotalTenpoCheckBox_s).prop("disabled", false);
            if ($(searchForm.isTenpo).val()) {
                $(searchForm.subtotalBumonCheckBox_s).prop("disabled", false);
            }
            $(searchForm.subtotalGyotaiCheckBox_s).prop("disabled", false);
            $(searchForm.subtotalChikuCheckBox_s).prop("disabled", false);
            $(searchForm.subtotalEigyoushoCheckBox_s).prop("disabled", false);
            $(searchForm.subtotalKamokuCheckBox_s).prop("disabled", true);
            $(searchForm.subtotalVoucherCheckBox_s).prop("disabled", true);
            $(searchForm.subtotalEigyoushoCheckBox_s).prop("checked", false);
            asChangeSubtotalTenpoCheckBox_s();

            //部門コード、部門名を活性
            asDepartmentValid();

            //営業所コード、営業所名を非活性
            asEigyoushoInvalid();

            //科目コード、科目名を活性
            asSubjectValid();

            //伝票情報を非活性
            asVoucherInfoInvalid();

            //伝票明細情報を非活性
            asVoucherDetailsInfoInvalid();

            //小計表示：業態小計・変更時処理
            asChangeSubtotalGyotaiCheckBox_s();
            //小計表示：地区小計・変更時処理
            asChangeSubtotalChikuCheckBox_s();
            //小計表示：店舗小計・変更時処理
            asChangeSubtotalTenpoCheckBox_s();
            break;
        case "4":
        case "9":
            if ($(searchForm.meisaiOutputContentsMethod_s).filter(":checked").val() === "4") {
                //伝票合計(店舗部門順)
                $(searchForm.subtotalTenpoCheckBox_s).prop("disabled", false);
                if ($(searchForm.isTenpo).val()) {
                    $(searchForm.subtotalBumonCheckBox_s).prop("disabled", false);
                }
                $(searchForm.subtotalGyotaiCheckBox_s).prop("disabled", false);
                $(searchForm.subtotalChikuCheckBox_s).prop("disabled", false);
                $(searchForm.subtotalEigyoushoCheckBox_s).prop("disabled", true);
                $(searchForm.subtotalKamokuCheckBox_s).prop("disabled", false);
                $(searchForm.subtotalVoucherCheckBox_s).prop("disabled", true);

                //小計表示：業態小計・変更時処理
                asChangeSubtotalGyotaiCheckBox_s();
                //小計表示：地区小計・変更時処理
                asChangeSubtotalChikuCheckBox_s();
                //小計表示：店舗小計・変更時処理
                asChangeSubtotalTenpoCheckBox_s();
            } else {
                //伝票合計(仕入先営業所順)
                $(searchForm.subtotalGyotaiCheckBox_s).prop("disabled", true);
                $(searchForm.subtotalChikuCheckBox_s).prop("disabled", true);
                $(searchForm.subtotalTenpoCheckBox_s).prop("disabled", true);
                $(searchForm.subtotalBumonCheckBox_s).prop("disabled", true);
                $(searchForm.subtotalEigyoushoCheckBox_s).prop("disabled", false);
                $(searchForm.subtotalKamokuCheckBox_s).prop("disabled", true);
                $(searchForm.subtotalVoucherCheckBox_s).prop("disabled", true);
            }
            $(searchForm.subtotalEigyoushoCheckBox_s).prop("checked", false);
            //部門コード、部門名を活性
            asDepartmentValid();

            //営業所コード、営業所名を活性
            asEigyoushoValid();

            //科目コード、科目名を活性
            asSubjectValid();

            //伝票情報を活性
            asVoucherInfoValid();

            //伝票明細情報を非活性
            asVoucherDetailsInfoInvalid();
            break;
        case "5":
        case "10":
            if ($(searchForm.meisaiOutputContentsMethod_s).filter(":checked").val() === "5") {
                //伝票明細(店舗部門順)
                $(searchForm.subtotalTenpoCheckBox_s).prop("disabled", false);
                if ($(searchForm.isTenpo).val()) {
                    $(searchForm.subtotalBumonCheckBox_s).prop("disabled", false);
                }
                $(searchForm.subtotalGyotaiCheckBox_s).prop("disabled", false);
                $(searchForm.subtotalChikuCheckBox_s).prop("disabled", false);
                $(searchForm.subtotalEigyoushoCheckBox_s).prop("disabled", true);
                $(searchForm.subtotalKamokuCheckBox_s).prop("disabled", false);
                $(searchForm.subtotalVoucherCheckBox_s).prop("disabled", false);
                //小計表示：業態小計・変更時処理
                asChangeSubtotalGyotaiCheckBox_s();
                //小計表示：地区小計・変更時処理
                asChangeSubtotalChikuCheckBox_s();
                //小計表示：店舗小計・変更時処理
                asChangeSubtotalTenpoCheckBox_s();
            } else {
                //伝票明細(仕入先営業所順)
                $(searchForm.subtotalGyotaiCheckBox_s).prop("disabled", true);
                $(searchForm.subtotalChikuCheckBox_s).prop("disabled", true);
                $(searchForm.subtotalTenpoCheckBox_s).prop("disabled", true);
                $(searchForm.subtotalBumonCheckBox_s).prop("disabled", true);
                $(searchForm.subtotalEigyoushoCheckBox_s).prop("disabled", false);
                $(searchForm.subtotalKamokuCheckBox_s).prop("disabled", true);
                $(searchForm.subtotalVoucherCheckBox_s).prop("disabled", false);
            }
            $(searchForm.subtotalEigyoushoCheckBox_s).prop("checked", false);
            //部門コード、部門名を活性
            asDepartmentValid();

            //営業所コード、営業所名を活性
            asEigyoushoValid();

            //科目コード、科目名を活性
            asSubjectValid();

            //伝票情報を活性
            asVoucherInfoValid();

            //伝票明細情報を活性
            asVoucherDetailsInfoValid();
            break;
    }
}

/**
 * 仕入帳の小計表示：店舗小計・変更時処理。
 *
 */
function asChangeSubtotalTenpoCheckBox_s() {
    if (!$(searchForm.isTenpo).val()) {
        if ($(searchForm.subtotalTenpoCheckBox_s).filter(":checked").val()) {
            if ($(searchForm.meisaiOutputContentsMethod_s).filter(":checked").val() === "3" ||
                $(searchForm.meisaiOutputContentsMethod_s).filter(":checked").val() === "4" ||
                $(searchForm.meisaiOutputContentsMethod_s).filter(":checked").val() === "5") {
                $(searchForm.subtotalBumonCheckBox_s).prop("disabled", false);
            }
        } else {
            $(searchForm.subtotalBumonCheckBox_s).prop("disabled", true);
        }
    }
    asChangeMeisaiOutputContentsEigyoushoCheckBox_s();
}

/**
 * 仕入帳の部門コード、部門名・非活性処理。
 *
 */
function asDepartmentInvalid() {
    $(searchForm.bumonCodeFrom_s).prop("disabled", true);
    $(searchForm.bumonCodeFrom_s).prop("value", "");
    $(searchForm.bumonCodeTo_s).prop("disabled", true);
    $(searchForm.bumonCodeTo_s).prop("value", "");
    $(searchForm.bumonCodeList_s).prop("disabled", true);
    $(searchForm.bumonCodeList_s).prop("value", "");
    $(searchForm.bumonCodeMethod_s).prop("disabled", true);
    $(searchForm.bumonName_s).prop("disabled", true);
    $(searchForm.bumonName_s).prop("value", "");
}

/**
 * 仕入帳の部門コード、部門名・活性処理。
 *
 */
function asDepartmentValid() {
    $(searchForm.bumonCodeFrom_s).prop("disabled", false);
    $(searchForm.bumonCodeTo_s).prop("disabled", false);
    $(searchForm.bumonCodeList_s).prop("disabled", false);
    $(searchForm.bumonCodeMethod_s).prop("disabled", false);
    $(searchForm.bumonName_s).prop("disabled", false);
    asChangeBumonCodeMethod_s();
}

/**
 * 仕入帳の営業所コード、営業所名・非活性処理。
 *
 */
function asEigyoushoInvalid() {
    $(searchForm.eigyoushoCodeFrom_s).prop("disabled", true);
    $(searchForm.eigyoushoCodeFrom_s).prop("value", "");
    $(searchForm.eigyoushoCodeTo_s).prop("disabled", true);
    $(searchForm.eigyoushoCodeTo_s).prop("value", "");
    $(searchForm.eigyoushoCodeList_s).prop("disabled", true);
    $(searchForm.eigyoushoCodeList_s).prop("value", "");
    $(searchForm.eigyoushoCodeMethod_s).prop("disabled", true);
    $(searchForm.eigyoushoName_s).prop("disabled", true);
    $(searchForm.eigyoushoName_s).prop("value", "");
}

/**
 * 仕入帳の営業所コード、営業所名・活性処理。
 *
 */
function asEigyoushoValid() {
    $(searchForm.eigyoushoCodeFrom_s).prop("disabled", false);
    $(searchForm.eigyoushoCodeTo_s).prop("disabled", false);
    $(searchForm.eigyoushoCodeList_s).prop("disabled", false);
    $(searchForm.eigyoushoCodeMethod_s).prop("disabled", false);
    $(searchForm.eigyoushoName_s).prop("disabled", false);
    asChangeEigyoushoCodeMethod_s();
}

/**
 * 仕入帳の科目コード、科目名・非活性処理。
 *
 */
function asSubjectInvalid() {
    $(searchForm.kamokuCodeFrom_s).prop("disabled", true);
    $(searchForm.kamokuCodeFrom_s).prop("value", "");
    $(searchForm.kamokuCodeTo_s).prop("disabled", true);
    $(searchForm.kamokuCodeTo_s).prop("value", "");
    $(searchForm.kamokuCodeList_s).prop("disabled", true);
    $(searchForm.kamokuCodeList_s).prop("value", "");
    $(searchForm.kamokuCodeMethod_s).prop("disabled", true);
    $(searchForm.kamokuName_s).prop("disabled", true);
    $(searchForm.kamokuName_s).prop("value", "");
}

/**
 * 仕入帳の科目コード、科目名・活性処理。
 *
 */
function asSubjectValid() {
    $(searchForm.kamokuCodeFrom_s).prop("disabled", false);
    $(searchForm.kamokuCodeTo_s).prop("disabled", false);
    $(searchForm.kamokuCodeList_s).prop("disabled", false);
    $(searchForm.kamokuCodeMethod_s).prop("disabled", false);
    $(searchForm.kamokuName_s).prop("disabled", false);
    asChangeKamokuCodeMethod_s();
}

/**
 * 仕入帳の伝票情報・非活性処理。
 *
 */
function asVoucherInfoInvalid() {
    $(searchForm.paymentKubunMethod_s).prop("disabled", true);
    $(searchForm.voucherKubunMethod_s).prop("disabled", true);
    $(searchForm.voucherIssueKubunMethod_s).prop("disabled", true);
    $(searchForm.voucherNumberFrom_s).prop("disabled", true);
    $(searchForm.voucherNumberFrom_s).prop("value", "");
    $(searchForm.voucherNumberTo_s).prop("disabled", true);
    $(searchForm.voucherNumberTo_s).prop("value", "");
    $(searchForm.voucherNumberList_s).prop("disabled", true);
    $(searchForm.voucherNumberList_s).prop("value", "");
    $(searchForm.voucherNumberMethod_s).prop("disabled", true);
    $(searchForm.voucherSumAmountFrom_s).prop("disabled", true);
    $(searchForm.voucherSumAmountFrom_s).prop("value", "");
    $(searchForm.voucherSumAmountTo_s).prop("disabled", true);
    $(searchForm.voucherSumAmountTo_s).prop("value", "");
    $(searchForm.voucherSumAmountMethod_s).prop("disabled", true);
    $(searchForm.remarks_s).prop("disabled", true);
    $(searchForm.remarks_s).prop("value", "");
}

/**
 * 仕入帳の伝票情報・活性処理。
 *
 */
function asVoucherInfoValid() {
    $(searchForm.paymentKubunMethod_s).prop("disabled", false);
    $(searchForm.voucherKubunMethod_s).prop("disabled", false);
    $(searchForm.voucherIssueKubunMethod_s).prop("disabled", false);
    $(searchForm.voucherNumberFrom_s).prop("disabled", false);
    $(searchForm.voucherNumberTo_s).prop("disabled", false);
    $(searchForm.voucherNumberList_s).prop("disabled", false);
    $(searchForm.voucherNumberMethod_s).prop("disabled", false);
    $(searchForm.voucherSumAmountFrom_s).prop("disabled", false);
    $(searchForm.voucherSumAmountTo_s).prop("disabled", false);
    $(searchForm.voucherSumAmountMethod_s).prop("disabled", false);
    $(searchForm.remarks_s).prop("disabled", false);
    asChangeVoucherNumberMethod_s();
    asChangeVoucherSumAmountMethod_s();
}

/**
 * 仕入帳の伝票明細情報・非活性処理。
 *
 */
function asVoucherDetailsInfoInvalid() {
    $(searchForm.kigyoShokuzaiCodeFrom_s).prop("disabled", true);
    $(searchForm.kigyoShokuzaiCodeFrom_s).prop("value", "");
    $(searchForm.kigyoShokuzaiCodeTo_s).prop("disabled", true);
    $(searchForm.kigyoShokuzaiCodeTo_s).prop("value", "");
    $(searchForm.kigyoShokuzaiCodeList_s).prop("disabled", true);
    $(searchForm.kigyoShokuzaiCodeList_s).prop("value", "");
    $(searchForm.kigyoShokuzaiCodeMethod_s).prop("disabled", true);
    $(searchForm.kigyoShokuzaiName_s).prop("disabled", true);
    $(searchForm.kigyoShokuzaiName_s).prop("value", "");
    $(searchForm.shiireTankaFrom_s).prop("disabled", true);
    $(searchForm.shiireTankaFrom_s).prop("value", "");
    $(searchForm.shiireTankaTo_s).prop("disabled", true);
    $(searchForm.shiireTankaTo_s).prop("value", "");
    $(searchForm.shiireTankaMethod_s).prop("disabled", true);
    $(searchForm.shiireAmountFrom_s).prop("disabled", true);
    $(searchForm.shiireAmountFrom_s).prop("value", "");
    $(searchForm.shiireAmountTo_s).prop("disabled", true);
    $(searchForm.shiireAmountTo_s).prop("value", "");
    $(searchForm.shiireAmountMethod_s).prop("disabled", true);
    $(searchForm.summary_s).prop("disabled", true);
    $(searchForm.summary_s).prop("value", "");
}

/**
 * 仕入帳の伝票明細情報・活性処理。
 *
 */
function asVoucherDetailsInfoValid() {
    $(searchForm.kigyoShokuzaiCodeFrom_s).prop("disabled", false);
    $(searchForm.kigyoShokuzaiCodeTo_s).prop("disabled", false);
    $(searchForm.kigyoShokuzaiCodeList_s).prop("disabled", false);
    $(searchForm.kigyoShokuzaiCodeMethod_s).prop("disabled", false);
    $(searchForm.kigyoShokuzaiName_s).prop("disabled", false);
    $(searchForm.shiireTankaFrom_s).prop("disabled", false);
    $(searchForm.shiireTankaTo_s).prop("disabled", false);
    $(searchForm.shiireTankaMethod_s).prop("disabled", false);
    $(searchForm.shiireAmountFrom_s).prop("disabled", false);
    $(searchForm.shiireAmountTo_s).prop("disabled", false);
    $(searchForm.shiireAmountMethod_s).prop("disabled", false);
    $(searchForm.summary_s).prop("disabled", false);
    asChangeKigyoShokuzaiCodeMethod_s();
    asChangeShiireTankaMethod_s();
    asChangeShiireAmountMethod_s();
}

/**
 * 対象日・指定方法の変更時処理。
 *
 */
function asChangeTargetDateModeMethod() {
    var $targetMonthArea_s = $("#targetMonthArea_s");
    var $targetDateArea_s = $("#targetDateArea_s");
    switch ($(searchForm.targetDateModeMethod_s).filter(":checked").val()) {
        case "1":
            //月度指定
            $(searchForm.targetYMFrom_s_Y).prop("disabled", false);
            $(searchForm.targetYMFrom_s_M).prop("disabled", false);
            $(searchForm.targetYMTo_s_Y).prop("disabled", false);
            $(searchForm.targetYMTo_s_M).prop("disabled", false);
            $(searchForm.targetDateFrom_s_Y).prop("disabled", true);
            $(searchForm.targetDateFrom_s_M).prop("disabled", true);
            $(searchForm.targetDateFrom_s_D).prop("disabled", true);
            $(searchForm.targetDateTo_s_Y).prop("disabled", true);
            $(searchForm.targetDateTo_s_M).prop("disabled", true);
            $(searchForm.targetDateTo_s_D).prop("disabled", true);
            $targetMonthArea_s.show();
            $targetDateArea_s.hide();
            break;
        case "2":
            //日付指定（精算仕入日）
            $(searchForm.targetYMFrom_s_Y).prop("disabled", true);
            $(searchForm.targetYMFrom_s_M).prop("disabled", true);
            $(searchForm.targetYMTo_s_Y).prop("disabled", true);
            $(searchForm.targetYMTo_s_M).prop("disabled", true);
            $(searchForm.targetDateFrom_s_Y).prop("disabled", false);
            $(searchForm.targetDateFrom_s_M).prop("disabled", false);
            $(searchForm.targetDateFrom_s_D).prop("disabled", false);
            $(searchForm.targetDateTo_s_Y).prop("disabled", false);
            $(searchForm.targetDateTo_s_M).prop("disabled", false);
            $(searchForm.targetDateTo_s_D).prop("disabled", false);
            $targetMonthArea_s.hide();
            $targetDateArea_s.show();
            break;
    }
}

/**
 * タブ切替処理。
 *
 * @param {object} vObj 押下されたタブのオブジェクト
 */
function asOnClickTab(vObj) {
    var $criteriaArea = $("#criteriaArea");
    $criteriaArea.find(".criteria-tab-content").addClass("display-none");
    $criteriaArea.find(".criteria-tab-item-on").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $(vObj).addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
    if (vObj.id === "criteriaTab_k") {
        $("#dummyTabPage").val("1");
        $("#criteriaTabContent_k").removeClass("display-none");
        $("#commandDownload, #actionSearch").addClass("display-none");
    } else {
        $("#dummyTabPage").val("2");
        $("#criteriaTabContent_s").removeClass("display-none");
        $("#commandDownload, #actionSearch").removeClass("display-none");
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
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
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
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowView03Message(vMessage) {
    $("#view03MessageText").html(aspit.lfToBr(vMessage));
    $("#view03MessageContainer").removeClass("display-none");
    $("#view03MessageContainerProcess").addClass("display-none");
    $("#view03Meisai").addClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 */
function asHideView03Message() {
    $("#view03MessageText").empty();
    $("#view03MessageContainer").addClass("display-none");
    $("#view03MessageContainerProcess").removeClass("display-none");
    $("#view03Meisai").removeClass("display-none");
}

/**
 * ダウンロードファイルを取得する。
 *
 * @param vFileName 対象ファイルのパス
 */
function asDownloadFile(vFileName) {
    $(downloadFileForm.fileName).prop("value", vFileName);
    downloadFileForm.isFileServer.value = 1;
    downloadFileForm.submit();
}

/**
 * PDFファイルを表示する。
 *
 * @param vFileName 対象ファイルのパス
 */
function asPreviewPdf(vFileName) {
    aspit.showFileServerPdf(vFileName, "電子帳簿");
}

/**
 * レイヤを非表示にする前に呼び出される処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} レイヤを非表示にする場合true、false時は中断
 */
function afConfirmCloseLayer() { // jshint ignore:line
    //出力履歴を閉じる(再表示させない)ための制御
    $(searchForm.view03Close).val("1");
    return true;
}
