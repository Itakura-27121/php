/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global openTmf430Form: false */
/*global openTmfk20Form: false */
/*global openTmfk00Form: false */
/*global toTmf481Form: false */
/*global toTmf482Form: false */
/*global meisaiForm: false */
/*global downloadFileForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_UPDATE: false */
/*global URL_KICK_EXE_DOWNLOAD: false */
/*global URL_WAIT_DOWNLOAD: false */
/*global URL_LOAD_LAYER_UPLOAD: false */
/*global URL_UPLOAD_FORM: false */
/*global URL_WAIT_UPLOAD: false */
/*global URL_LOAD_LAYER_DL_UL_HISTORY: false */
/*global SEARCH_RESULT_LIMIT: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global CON_FILE_SIZE_MAX_MB: false */
/*global FC_MODE: false */


/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} shokuzaiCodeFrom
 * @property {Object} shokuzaiCodeTo
 * @property {Object} shokuzaiCodeList
 * @property {Object} shokuzaiCodeMethod
 * @property {Object} pageLimit
 * @property {Object} hanseihinKubun
 * @property {Object} isKigyoMainShokuzai
 * @property {Object} attachFile
 *
 * @typedef {Object} openTmf430Form
 * @property {Object} hidShoriMode
 * @property {Object} hidKigyoShokuzaiCd
 * @property {Object} hidShiiresakiCd
 * @property {Object} hidGyoshaShokuzaiCd
 * @property {Object} hidShokuzaiId
 * @property {Object} hidShokuzaiStatus
 *
 * @typedef {Object} toTmf481Form
 * @typedef {Object} toTmf482Form
 *
 * @typedef {Object} downloadFileForm
 * @property {Object} sourceType
 * @property {Object} shoriId
 */

/**
 * 「企業食材一覧」画面用JavaScriptファイル
 *
 * @version Rev 18.9.6   No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version Rev 18.9.6   No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version Rev 23.10.5  No.509     未取引企業名の非表示対応について（s-1222） by 鷺山
 * @version Rev 25.8.19  V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 藤原
 */

//DateObj
var dateBaseDateFrom;
var dateBaseDateTo;
//編集フラグ
var isModified_meisaiForm;
// アップロードiFrame要素
var $iFrameContents;
//セレクトボックス用のDeferredインタフェース
var dfd_kigyo;
var dfd_shiiresaki;
var dfd_daibunrui;
var dfd_chubunrui;
var dfd_shoninRoute;
// レイヤを開いた時刻
var openTimestamp;
// ポップアップウィンドウ
var windowTmf430;
var windowTmfk20;
var windowTmfk00;
//FCモード定数
var FC_SVR = 3;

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
            case "commandInsertNewData":
                //新規登録
                openWindowTmf430();
                break;
            case "commandConfigureDisplayItem":
                //表示項目設定
                if (afConfirmForPageClosing()) {
                    toTmf481Form.submit();
                }
                break;
            case "commandConfigureDownloadOutputItem":
                //ダウンロード出力項目設定
                if (afConfirmForPageClosing()) {
                    toTmf482Form.submit();
                }
                break;
            case "commandCancelDelete":
                //削除予定解除
                asOnClick_cancelDelete();
                break;
            case "commandBrowseConfiguration":
                //設定状況確認
                openWindowTmfk20();
                break;
            case "commandConfigureDiscontinue":
                //取扱終了設定
                openWindowTmfk00();
                break;
            case "commandDownload":
                //ダウンロード
                asOnClick_download();
                break;
            case "commandUpload":
                //アップロード
                asOnClick_loadLayerUpload();
                break;
            case "commandShowLayerDlUlHistory":
                //DL/UL履歴取
                asOnClick_loadLayerDlUlHistory();
                break;

            case "actionSearch":
                //検索実行
                asOnClick_loadMeisai();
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
            case "img_dateBaseDateFrom_calender":
                //対象期間（抽出条件コンテンツ・カレンダー）
                dateBaseDateFrom.openCalendar();
                break;
            case "img_dateBaseDateTo_calender":
                //対象期間（抽出条件コンテンツ・カレンダー）
                dateBaseDateTo.openCalendar();
                break;
            case "loadMeisai_first":
            case "loadMeisaiUnder_first":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "first");
                break;
            case "loadMeisai_prev":
            case "loadMeisaiUnder_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "prev");
                break;
            case "loadMeisai_next":
            case "loadMeisaiUnder_next":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "next");
                break;
            case "loadMeisai_last":
            case "loadMeisaiUnder_last":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "last");
                break;
            case "loadMeisai_toggleOn":
            case "loadMeisaiUnder_toggleOn":
                //ページ内全選択（明細部）
                isModified_meisaiForm = true;
                $(meisaiForm).find("input.check").prop("checked", true);
                break;
            case "loadMeisai_toggleOff":
            case "loadMeisaiUnder_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.check").prop("checked", false);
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
    dateBaseDateFrom = aspit.getDateObj("dateBaseDateFrom", "対象期間（開始日）");
    dateBaseDateFrom.minYear = MIN_YEAR;
    dateBaseDateFrom.maxYear = MAX_YEAR;
    dateBaseDateFrom.layerLevel = 1;
    dateBaseDateFrom.choiceCallback = function () {
        //カレンダでの日付決定後は日付セレクトのどれか(今回は年)のchangeイベントを発火させる
        $("#dateBaseDateFrom_Y").change();
    };
    dateBaseDateTo = aspit.getDateObj("dateBaseDateTo", "対象期間（終了日）");
    dateBaseDateTo.minYear = MIN_YEAR;
    dateBaseDateTo.maxYear = MAX_YEAR;
    dateBaseDateTo.layerLevel = 1;
    dateBaseDateTo.choiceCallback = function () {
        //カレンダでの日付決定後は日付セレクトのどれか(今回は年)のchangeイベントを発火させる
        $("#dateBaseDateTo_Y").change();
    };
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //企業
    const kigyoCriteriaFactory = function () {
        return {"excludeSelf": "0"};
    };
    if ($("#kigyo").length) {
        dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての企業"
        }]);
    } else {
        dfd_kigyo = aspit.createDummyDeferred();
    }
    //仕入先
    const shiiresakiCriteriaFactory = function () {
        const $kigyo = $("#kigyo");
        return {
            "kigyoCode": FC_MODE === FC_SVR ? $kigyo.val() : "0",
            "flagRefineOnlyKigyo": "1",
            "showNotTraded": "1",
            "fixOnly": (FC_MODE === FC_SVR && $kigyo.val() === "0")
        };
    };
    dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresaki", "#shiiresaki", "code", "name", shiiresakiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての仕入先"
    }]);

    //大分類
    const daibunruiCriteriaFactory = function () {
        const $kigyo = $("#kigyo");
        return {"kigyoCode": FC_MODE === FC_SVR ? $kigyo.val() : "0", "fixOnly": (FC_MODE === FC_SVR && $kigyo.val() === "0")};
    };
    dfd_daibunrui = aspit.createSelectboxDeferred("daibunrui", "#daibunrui", "code", "name", daibunruiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての大分類"
    }]);

    //中分類
    const $daibunrui = $("#daibunrui");
    const chubunruiCriteriaFactory = function () {
        const $kigyo = $("#kigyo");
        const daibunruiCode = $daibunrui.val();
        return {"daibunruiCode": daibunruiCode, "kigyoCode": $kigyo.val(), "fixOnly": (daibunruiCode === "0")};
    };
    if ($("#chubunrui").length) {
        dfd_chubunrui = aspit.createSelectboxDeferred("chubunrui", "#chubunrui", "code", "name", chubunruiCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての中分類"
        }]);
    } else {
        dfd_chubunrui = aspit.createDummyDeferred();
    }

    //食材承認ルート
    const shoninRouteCriteriaFactory = function () {
        const $kigyo = $("#kigyo");
        return {"kigyoCode": FC_MODE === FC_SVR ? $kigyo.val() : "0", "fixOnly": (FC_MODE === FC_SVR && $kigyo.val() === "0")};
    };
    dfd_shoninRoute = aspit.createSelectboxDeferred("shokuzaiShoninRoute", "#shoninRoute", "code", "name", shoninRouteCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての食材承認ルート"
    }]);

    /*--------------------
     * セレクトボックス連動設定
     */
    $(document).on("change", "#kigyo", function () {
        //処理待ち画像表示
        aspit.openLoadingWait();
        asOnChangeKigyoSelectBox();
        dfd_shiiresaki()
            .then(dfd_daibunrui)
            .then(dfd_chubunrui)
            .then(dfd_shoninRoute)
            .fail(function () {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            })
            .always(aspit.closeLoadingWait);
    });
    $(document).on("change", "#daibunrui", function () {
        dfd_chubunrui();
    });

    /*--------------------
     * 検索レイヤ表示用
     */
    //企業
    aspit.addSearchLayer("kigyo", "#kigyoLabel", 1, "#kigyo", "pkey", "name", kigyoCriteriaFactory);
    //仕入先
    aspit.addSearchLayer("shiiresaki", "#shiiresakiLabel", 1, "#shiiresaki", "pkey", "name", shiiresakiCriteriaFactory);
    //大分類
    aspit.addSearchLayer("daibunrui", "#daibunruiLabel", 1, "#daibunrui", "code", "name", daibunruiCriteriaFactory);
    //中分類
    aspit.addSearchLayer("chubunrui", "#chubunruiLabel", 1, "#chubunrui", "code", "name", chubunruiCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=shokuzaiCodeMethod]", asChangeShokuzaiCodeMethod);
    //検索フォーム：対象期間開始日
    $(document).on("change", "#dateBaseDateFrom_Y, #dateBaseDateFrom_M, #dateBaseDateFrom_D", dateBaseDateFrom.setWeekName);
    //検索フォーム：対象期間最終日
    $(document).on("change", "#dateBaseDateTo_Y, #dateBaseDateTo_M, #dateBaseDateTo_D", dateBaseDateTo.setWeekName);
    //検索フォーム：食材絞込条件1
    $(document).on("change", "#searchForm input[name=hanseihinKubun]", asChangeHanseihinKubun);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", function () {
        /*明細上部から明細下部へセレクトボックスの値を同期*/
        $("#loadMeisaiUnder_page").val($("#loadMeisai_page").val());
        $("#loadMeisaiUnder_limit").val($("#loadMeisai_limit").val());
        /*遷移開始*/
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>の変更イベント(明細下部)
    $(document).on("change", "#loadMeisaiUnder_page, #loadMeisaiUnder_limit", function () {
        /*明細下部から明細上部へセレクトボックスの値を同期*/
        $("#loadMeisai_page").val($("#loadMeisaiUnder_page").val());
        $("#loadMeisai_limit").val($("#loadMeisaiUnder_limit").val());
        /*遷移開始*/
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit, #loadMeisaiUnder_page, #loadMeisaiUnder_limit", function () {
        this.prevValue = this.value;
    });
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", function () {
        isModified_meisaiForm = true;
    });
    //明細部：見出し行クリック時＝＞表のソート
    $(document).on("click", "#loadMeisai_table_header td:not(.check)", function () {
        sortTable($(this).data("row"));
    });
    //明細部：リンク押下
    $(document).on("click", "#detailTable_loadMeisai span.link-text", function () {
        openWindowTmf430(this);
    });

    /*--------------------
     * DL/UL履歴レイヤーイベント割り当て
     */
    $(document).on("click", ".show-detail", function () {
        showDetail_downloadUploadHistoryLayer($(this));
    });
    $(document).on("click", "#detailTable_loadLayerDlHistory .download-file, #detailTable_loadLayerUlHistory .download-file", function () {
        asDownloadFile_downloadUploadHistoryLayer(this);
    });

    //Tmf480の画面を閉じるときにTmf430、Tmfk20、Tmfk00の画面も閉じる
    $(window).on("unload", function () {
        if (windowTmf430) {
            windowTmf430.close();
        }
        if (windowTmfk20) {
            windowTmfk20.close();
        }
        if (windowTmfk00) {
            windowTmfk00.close();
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
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    $(searchForm.shokuzaiCodeMethod).val([aspit.loadCookie("shokuzaiCodeMethod", 1)]);
    $(searchForm.attachFile).val([aspit.loadCookie("attachFile", 0)]);
    $(searchForm.deleteExpectedFood).val([aspit.loadCookie("deleteExpectedFood", 0)]);
    //表示制御
    asToggleSearchBlock(true);
    asChangeShokuzaiCodeMethod();
    asChangeHanseihinKubun();
    dateBaseDateFrom.setWeekName();
    dateBaseDateTo.setWeekName();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandInsertNewData, #commandConfigureDisplayItem, #commandConfigureDownloadOutputItem, #commandBrowseConfiguration, #commandConfigureDiscontinue, #commandDownload, #commandUpload, #commandShowLayerDlUlHistory").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    $("#kigyo,#shiiresaki, #daibunrui, #chubunrui, #shoninRoute").empty();
    //セレクトボックス初期化処理
    //企業初期化
    //->仕入先初期化
    //->大分類初期化->中分類初期化 ＆ 承認ルート初期化
    //->処理待ち画像非表示化
    dfd_kigyo()
        .then(asOnChangeKigyoSelectBox)
        .then(dfd_shoninRoute)
        .then(dfd_shiiresaki)
        .then(dfd_daibunrui)
        .then(dfd_chubunrui)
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
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "企業食材一覧"))) {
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
 * ※IEのみテキストフィールドにフォーカスが入らないブラウザバグ（？）が発生したため、
 * 強制的に一瞬フォーカスを持たせる処理を呼び出し。
 *
 * @param vLayerLevel レイヤ階層値。１～３。
 * @returns {boolean} レイヤを非表示にする場合true、false時は中断
 *
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    var ua = window.navigator.userAgent.toLowerCase();
    if (ua.indexOf("rv:11.0") !== -1) {
        //IEのみ
        $("#shokuzaiName").focus();
        setTimeout(function () {
            $("#shokuzaiName").blur();
        }, 20);
    }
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
    aspit.toggleSearchBlock(vFlg);
    if ($("#detailTable_loadMeisai").length) {
        FixedMidashi.create();
    }
}

/**
 * コード・指定方法の変更時処理。
 */
function asChangeShokuzaiCodeMethod() {
    var $shokuzaiCodeRangeArea = $("#shokuzaiCodeRangeArea");
    var $shokuzaiCodeListArea = $("#shokuzaiCodeListArea");
    switch ($(searchForm.shokuzaiCodeMethod).filter(":checked").val()) {
        case "1":
        case "3":
            //値指定 or 前方一致
            $(searchForm.shokuzaiCodeFrom).prop("disabled", false);
            $(searchForm.shokuzaiCodeTo).prop("disabled", true);
            $(searchForm.shokuzaiCodeList).prop("disabled", true);
            $shokuzaiCodeListArea.hide();
            $shokuzaiCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.shokuzaiCodeFrom).prop("disabled", true);
            $(searchForm.shokuzaiCodeTo).prop("disabled", true);
            $(searchForm.shokuzaiCodeList).prop("disabled", false);
            $shokuzaiCodeRangeArea.hide();
            $shokuzaiCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.shokuzaiCodeFrom).prop("disabled", false);
            $(searchForm.shokuzaiCodeTo).prop("disabled", false);
            $(searchForm.shokuzaiCodeList).prop("disabled", true);
            $shokuzaiCodeListArea.hide();
            $shokuzaiCodeRangeArea.show();
            break;
    }
}

/**
 * 食材絞込条件1の変更時処理。
 */
function asChangeHanseihinKubun() {
    $(searchForm.isKigyoMainShokuzai).prop("disabled", $(searchForm.hanseihinKubun).filter(":checked").val() !== "0");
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
 * 新規作成ボタン押下時、企業食材マスタをポップアップ起動する処理。
 *
 * @param obj 新規登録押下時はNULL、リンク押下時は押下リンクオブジェクト
 */
function openWindowTmf430(obj) {
    if (windowTmf430 != null && !windowTmf430.closed) {
        windowTmf430.close();
    }
    windowTmf430 = aspit.openWindow(URL_BLANK, "windowTmf430", 1250, 550);
    openTmf430Form.reset();
    if (obj) {
        var key = $(obj).attr("data-key");
        var $div = $("#link-parameter-" + key);
        openTmf430Form.hidKigyoShokuzaiCd.value = $div.find(".kigyoShokuzaiCode").val();
        openTmf430Form.hidShiiresakiCd.value = $div.find(".shiiresakiCode").val();
        openTmf430Form.hidGyoshaShokuzaiCd.value = $div.find(".gyoshaShokuzaiCode").val();
        openTmf430Form.hidShokuzaiId.value = $div.find(".shokuzaiId").val();
        if ($div.find(".hanseihinKubun").val() === "0") {
            //食材：処理モード＝2
            openTmf430Form.hidShoriMode.value = 2;
            openTmf430Form.hidShokuzaiStatus.value = $div.find(".shokuzaiStatus").val();
        } else {
            //半製品：処理モード＝3
            openTmf430Form.hidShoriMode.value = 3;
            openTmf430Form.hidShokuzaiStatus.value = 0;
        }
    } else {
        //新規登録：処理モード＝10
        openTmf430Form.hidShoriMode.value = 10;
        openTmf430Form.hidKigyoShokuzaiCd.value = "";
        openTmf430Form.hidShiiresakiCd.value = $("#shiiresaki").val();
        openTmf430Form.hidGyoshaShokuzaiCd.value = "";
        openTmf430Form.hidShokuzaiId.value = 0;
        openTmf430Form.hidTankaFlg.value = 0;
        openTmf430Form.hidShokuzaiStatus.value = 0;
    }
    openTmf430Form.submit();
}

/**
 * 設定状況確認ボタン押下時、食材設定状況確認（tmfk20）をポップアップ起動する処理。
 *
 * ※Rev 18.9.6現在はASP版のtmfk20を呼び出しのためPOST遷移。
 * ※PHP版はGET遷移になる可能性あり。
 */
function openWindowTmfk20() {
    if (windowTmfk20 != null && !windowTmfk20.closed) {
        windowTmfk20.close();
    }
    windowTmfk20 = aspit.openWindow(URL_BLANK, "windowTmfk20", 900, 600);
    openTmfk20Form.submit();
}

/**
 * 取扱終了設定ボタン押下時、食材使用可否取扱終了設定（tmfk00）をポップアップ起動する処理。
 *
 * ※Rev 18.9.6現在はASP版のtmfk00を呼び出しのためPOST遷移。
 * ※PHP版はGET遷移になる可能性あり。
 */
function openWindowTmfk00() {
    if (windowTmfk00 != null && !windowTmfk00.closed) {
        windowTmfk00.close();
    }
    windowTmfk00 = aspit.openWindow(URL_BLANK, "windowTmfk00", 900, 600);
    openTmfk00Form.submit();
}

/**
 * 企業セレクトボックス変更時の処理(SVRログオン時のみ)
 */
function asOnChangeKigyoSelectBox() {
    if (FC_MODE !== FC_SVR) {
        return;
    }
    let $svrSelectShoninUser = $("#svrSelectShoninUser");
    if ($("#kigyo").val() === "0") {
        $svrSelectShoninUser.hide();
        $("#radioShoninUser-0").prop("checked", true);
    } else {
        $svrSelectShoninUser.show();
    }
}

//endregion

//region loadMeisai用の関数

/**
 * loadMeisaiボタン押下時処理。
 *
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
    aspit.saveCookie("attachFile", $(searchForm.attachFile).filter(":checked").val());
    aspit.saveCookie("shokuzaiCodeMethod", $(searchForm.shokuzaiCodeMethod).filter(":checked").val());
    aspit.saveCookie("deleteExpectedFood", $(searchForm.deleteExpectedFood).filter(":checked").val());

    if ($("#shiiresaki").val() > 0 && $("input[name=hanseihinKubun]:checked").val() === "1") {
        //削除予定解除ボタン・明細Div・メッセージを非表示
        $("#commandCancelDelete").addClass("display-none");
        $("#resultContainer").empty().hide();
        asHideMainMessage();
        //後、「検索データはありませんでした。」メッセージを表示
        asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
        asToggleSearchBlock(false);
        return;
    }

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    // 企業食材コード：食材コードチェック(最大13桁)・大小比較チェック
    var shokuzaiCodeMethod = $(searchForm.shokuzaiCodeMethod).filter(":checked").val();
    var $shokuzaiCodeFrom = $(searchForm.shokuzaiCodeFrom);
    var $shokuzaiCodeTo = $(searchForm.shokuzaiCodeTo);
    var $shokuzaiCodeList = $(searchForm.shokuzaiCodeList);
    switch (shokuzaiCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateStringCode($shokuzaiCodeFrom, "企業食材コード", 13)) {
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.validateStringCode($shokuzaiCodeFrom, "企業食材コード", 13)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateStringCode($shokuzaiCodeFrom, "企業食材コード(開始)", 13)) {
                return false;
            }
            if (!aspit.validateStringCode($shokuzaiCodeTo, "企業食材コード(終了)", 13)) {
                return false;
            }
            if (!aspit.validateCompareString($shokuzaiCodeFrom, $shokuzaiCodeTo, "企業食材コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            var shokuzaiCodeList = aspit.zenkakuToHankaku($shokuzaiCodeList.val());
            var xArray = shokuzaiCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $shokuzaiCodeList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            var name = "企業食材コード";
            for (var xIdx = 0; xIdx < xArray.length; xIdx++) {
                var xTempValue = xArray[xIdx].trim();
                xTempValue = aspit.convertByRule(xTempValue);
                if (xTempValue !== "") {
                    xArray[xIdx] = xTempValue;
                    if (!aspit.isValidStringCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, name));
                        aspit.setFocus($shokuzaiCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 13)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, name, "半角13文字"));
                        aspit.setFocus($shokuzaiCodeList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 200) {
                alert("200件まで指定可能です");
                aspit.setFocus($shokuzaiCodeList);
                return false;
            }
            $shokuzaiCodeList.val(xArray.join("\n"));
            break;
    }
    // 企業食材名称：最大長チェック(最大50桁)
    var $shokuzaiName = $(searchForm.shokuzaiName);
    if (!aspit.validateMaxLength($shokuzaiName, "企業食材名称", 50)) {
        return false;
    }
    // 対象期間：日付妥当性チェック
    if (!aspit.validateDateByPrefix("dateBaseDateFrom", "対象期間（開始日）", false, false)) {
        return false;
    }
    if (!aspit.validateDateByPrefix("dateBaseDateTo", "対象期間（終了日）", false, false)) {
        return false;
    }
    // 対象期間：大小比較チェック
    if (!aspit.validateCompareDateByPrefix("dateBaseDateFrom", "dateBaseDateTo", "対象期間")) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * loadMeisai用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 *
 */
function asStartPagination_loadMeisai(vObj, vPaginatorName) {
    var xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisai_loadMeisai()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
            if (vObj.id.indexOf("loadMeisaiUnder_") >= 0) {
                /* 下部-->上部 */
                $("#loadMeisai_" + vPaginatorName).val(xPrevValue);
            } else {
                /* 上部-->下部 */
                $("#loadMeisaiUnder_" + vPaginatorName).val(xPrevValue);
            }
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
    //削除予定解除ボタン・明細Div・メッセージを非表示
    $("#commandCancelDelete").addClass("display-none");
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
            FixedMidashi.create();
            //削除予定食材が存在する場合、削除予定解除ボタンを表示
            if ($("#isDisplayDeleteRelease").val() === "1") {
                $("#commandCancelDelete").removeClass("display-none");
            }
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
 *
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
 * テーブルのソート
 *
 * @param row ソートする列
 */
function sortTable(row) {
    var $sortKey = $("#sortKey");
    var $sortSequence = $("#sortSequence");
    var sequence = "";
    //ASC/DESCをトグルする（初回はASC）
    if ($sortKey.val() !== row) {
        sequence = "ASC";
    } else {
        sequence = $sortSequence.val();
        sequence = (sequence === "DESC") ? "ASC" : "DESC";
    }
    $sortKey.val(row);
    $sortSequence.val(sequence);

    //検索実行
    as_loadMeisai(aspit.getFormData(meisaiForm, null, "first"));
}

//endregion

//region updateCancelDelete用の関数

/**
 * 削除予定解除ボタン押下時処理。
 *
 */
function asOnClick_cancelDelete() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!afValidate_updateCancelDelete()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_FOOD_CONFIRM_CANCEL_DELETE_SHOKUZAI))) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    as_updateCancelDelete(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 削除予定解除用の検証処理。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateCancelDelete() {
    // 画面上のチェックボックスを確認
    var existCurrentCheck = ($("#detailTable_loadMeisai").find("input.deleteFlag:checked").length > 0);
    // 別ページのチェックボックス状態を確認
    var existDeleteCheck = ($("#existDeleteCheck").val() !== "");

    if (!existCurrentCheck && !existDeleteCheck) {
        alert(getAspitMessage(CODE_FOOD_VALIDATE_SELECTION_REQUIRED_DELETE_SHOKUZAI));
        return false;
    }
    return true;
}

/**
 * 削除予定解除更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateCancelDelete(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //削除予定解除ボタン・明細Div・メッセージを非表示
    $("#commandCancelDelete").addClass("display-none");
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateCancelDelete"
        , url: URL_UPDATE
        , data: vData
        , success: function (json) { // 正常系処理
            asShowMainMessage(json.resultMessage);
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_UPDATE_FAILED));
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

//region kickExeDownload ＆ waitDownload用の関数

/**
 * downloadボタン押下時処理。
 */
function asOnClick_download() {
    //入力検索条件を検証する
    if (!afValidate_loadMeisai()) {
        return;
    }
    //処理待ち画像表示
    aspit.openLoadingWait();
    asHideMainMessage();
    //名称の埋め込み
    $("#shiiresakiName").val($("#shiiresaki").find("option:selected").text());
    $("#daibunruiName").val($("#daibunrui").find("option:selected").text());
    $("#chubunruiName").val($("#chubunrui").find("option:selected").text());
    $("#shoninRouteName").val($("#shoninRoute").find("option:selected").text());
    //ダウンロード開始
    asKickExeDownload(aspit.getFormData(searchForm, null, null));
}

/**
 * ダウンロード開始処理
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asKickExeDownload(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_download"
        , url: URL_KICK_EXE_DOWNLOAD
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //レイヤ表示
                as_loadLayerDlUlHistory(aspit.getFormData(null, null, null), "download", true);
                // 待ち合わせ（初回は10秒）
                setTimeout(function () {
                    as_waitDownload(json);
                }, 10000);
            } else {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                asToggleSearchBlock(false);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            asToggleSearchBlock(false);
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * waitDownloadの処理。
 *
 * @param {Object} jsonOfWaiting
 * @typedef {Object} jsonOfPdf
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} batchId
 * @property {string} fileName
 */
function as_waitDownload(jsonOfWaiting) {
    //待ち合わせ
    var xMergeData = [
        {"name": "shoriId", "value": jsonOfWaiting.shoriId}
        ,
        {"name": "batchId", "value": jsonOfWaiting.batchId}
    ];
    var xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitDownload"
        , url: URL_WAIT_DOWNLOAD
        , data: xData
        , success: function (json) { // 正常系処理
            if ($("#layerLevel1Container").css("display") === "block") {
                if (json.status < 100) {
                    setTimeout(function () {
                        //毎秒更新チェック
                        as_waitDownload(jsonOfWaiting);
                    }, 1000);
                } else {
                    //レイヤ再表示
                    var open = ($("#criteriaTabContent_download").hasClass("display-none")) ? "upload" : "download";
                    as_loadLayerDlUlHistory(aspit.getFormData(null, null, null), open, false);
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

//region loadLayerUpload用の関数

/**
 * loadLayerUploadボタン押下時処理。
 *
 */
function asOnClick_loadLayerUpload() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_loadLayerUpload(aspit.getFormData(null, null, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerUpload(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerUpload"
        , url: URL_LOAD_LAYER_UPLOAD
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            // アップロードメインフォームのロード完了後にバインド
            var iFrame = document.getElementById("iframeUpload");
            if (iFrame) {
                //アップロード用<iframe>の内の初期化
                asInitialize_iFrameUpload(iFrame);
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

/**
 * アップロード用<iframe>の内の初期化処理。
 *
 * @param {object} iFrame アップロード用<iframe>
 */
function asInitialize_iFrameUpload(iFrame) {
    var xLayerLevel = 1;
    var FILE_NAME_MAX = 60;
    // <iframe>ロード時の処理をバインドする
    iFrame.onload = function () {
        // フレーム内部の要素についてグローバル変数に格納
        $iFrameContents = $("#iframeUpload").contents();
        switch ($iFrameContents.find("#uploadMode").val()) {
            case "uploadForm":
                //アップロードフォーム内の要素に処理をバインドする。
                var $fileSelectButton = $iFrameContents.find("#fileSelectButton");
                var $fileCancelButton = $iFrameContents.find("#fileCancelButton");
                var $actionSubmitUploadMain = $iFrameContents.find("#actionSubmitUploadMain");
                var $uploadFile = $iFrameContents.find("#uploadFile");
                var $fileNameLabel = $iFrameContents.find("#fileNameLabel");
                //・ファイル選択ボタン
                $fileSelectButton.on("click", function () {
                    $fileSelectButton.prop("disabled", true);
                    //ファイル選択→<input type=file>の押下扱い
                    $uploadFile.trigger("click");
                    window.setTimeout(function () {
                        $fileSelectButton.prop("disabled", false);
                    }, 100);
                });
                //・ファイル選択解除ボタン
                $fileCancelButton.on("click", function () {
                    $fileCancelButton.prop("disabled", true);
                    //ファイル選択をクリアして、ボタンを入れ替え
                    $uploadFile.val("");
                    $fileNameLabel.text("選択されていません");
                    asToggleFileSelectImage(this, true);
                    window.setTimeout(function () {
                        $fileCancelButton.prop("disabled", false);
                    }, 100);
                });
                //・送信ボタン
                $actionSubmitUploadMain.on("click", function () {
                    $actionSubmitUploadMain.prop("disabled", true);
                    asClickActionSubmitUploadMain();
                    window.setTimeout(function () {
                        $actionSubmitUploadMain.prop("disabled", false);
                    }, 100);
                });
                //・<input type=file>のファイル選択
                $uploadFile.on("change", function () {
                    var fileInfo = this.files[0];
                    if (fileInfo != null) {
                        //ファイル名表示は60文字を限界としそれ以上は切捨てて表示する(ファイル名が改行することで「送信」ボタンが隠れるのを防ぐため)
                        var fileName = aspit.getSubstrByStringCount(fileInfo.name, 0, FILE_NAME_MAX);
                        if (aspit.getStringCount(fileInfo.name) > FILE_NAME_MAX) {
                            fileName += "  ...";
                        }
                        $fileNameLabel.text(fileName);
                        //ボタンを入れ替え
                        asToggleFileSelectImage(this, false);
                    }
                });

                break;
            case "uploadFile":
                //ファイルアップロード後画面
                if ($iFrameContents.find("#resultCode").val() - 0 === CODE_SUCCESSFUL) {
                    //アップロード成功＝＞このレイヤを閉じて、履歴レイヤを表示する。
                    aspit.closeLayer(xLayerLevel);
                    as_loadLayerDlUlHistory(aspit.getFormData(null, null, null), "upload", true);
                    var uploadBatchId = $iFrameContents.find("#uploadBatchId").val();
                    var uploadShoriId = $iFrameContents.find("#uploadShoriId").val();
                    var jsonOfWaiting = {
                        "batchId": uploadBatchId,
                        "shoriId": uploadShoriId
                    };
                    // 待ち合わせ（初回は10秒）
                    setTimeout(function () {
                        as_waitUpload(jsonOfWaiting);
                    }, 10000);
                } else {
                    //結果画面にてエラーメッセージ表示
                }
                break;
        }
    };

    // <iframe>の中へアップロードフォームをロードする
    $(document).ready(function () {
        $("#iframeUpload").attr("src", URL_UPLOAD_FORM);
    });
}

//endregion

//region upload ＆ waitUpload用の関数

/**
 * ファイルアップロードレイヤの送信ボタン押下時処理
 *
 */
function asClickActionSubmitUploadMain() {
    var $uploadFile = $iFrameContents.find("#uploadFile");
    $uploadFile.prop("disabled", true);

    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidateUploadForm()) {
        $uploadFile.prop("disabled", false);
        return;
    }

    $uploadFile.prop("disabled", false);

    $iFrameContents.find("#uploadForm").submit();
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateUploadForm() {
    var $uploadFile = $iFrameContents.find("#uploadFile");
    var fileInfo = $uploadFile[0].files[0];
    //ファイルが選択されていない場合エラーを返す
    if (!fileInfo) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "ファイル"));
        return false;
    }

    //ファイル名チェック(上限全角100文字・ファイルが設定されていてもそのファイルがCSVファイルでなければエラー)
    var FILE_NAME_LIMIT = 200;
    if (aspit.getStringCount(fileInfo.name) > FILE_NAME_LIMIT) {
        alert("ファイル名が全角100文字以内のファイルを選択してください");
        return false;
    }
    var dotSplit = fileInfo.name.split(".");
    if (dotSplit[dotSplit.length - 1].toLowerCase() !== "csv") {
        alert("ファイル名が***.csvではありません");
        return false;
    }

    //ファイルサイズチェック（０＜fileInfo.size≦５ＭＢならＯＫ）
    if (fileInfo.size === 0) {
        alert(fileInfo.name + "は空のファイルです。別のファイルを指定してください。");
        return false;
    }
    var xLimitSize = CON_FILE_SIZE_MAX_MB * 1024 * 1024;
    if (fileInfo.size > xLimitSize) {
        alert(fileInfo.name + "はファイルサイズが大きいため、アップロードできません。");
        return false;
    }

    return true;
}

/**
 * アップロードファイルボタンの表示切替処理
 *
 * @param vObj アップロード用Input要素
 * @param vFlg true:[参照]ボタン表示   false:[×]ボタン表示
 */
function asToggleFileSelectImage(vObj, vFlg) {
    if (vFlg) {
        $(vObj).parent().find("#fileSelectButton").removeClass("display-none");
        $(vObj).parent().find("#fileCancelButton").addClass("display-none");
    } else {
        $(vObj).parent().find("#fileSelectButton").addClass("display-none");
        $(vObj).parent().find("#fileCancelButton").removeClass("display-none");
    }
}

/**
 * waitUploadの処理。
 *
 * @param {Object} jsonOfWaiting
 * @typedef {Object} jsonOfPdf
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} batchId
 * @property {string} fileName
 */
function as_waitUpload(jsonOfWaiting) {
    //待ち合わせ
    var xMergeData = [
        {"name": "shoriId", "value": jsonOfWaiting.shoriId}
        ,
        {"name": "batchId", "value": jsonOfWaiting.batchId}
    ];
    var xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitUpload"
        , url: URL_WAIT_UPLOAD
        , data: xData
        , success: function (json) { // 正常系処理
            // ﾒｯｾｰｼﾞ更新
            if (json.status < 100) {
                setTimeout(function () {
                    //毎秒更新チェック
                    as_waitUpload(jsonOfWaiting);
                }, 1000);
            } else if ($("#layerLevel1Container").css("display") === "block") {
                //レイヤ再表示
                var open = ($("#criteriaTabContent_download").hasClass("display-none")) ? "upload" : "download";
                as_loadLayerDlUlHistory(aspit.getFormData(null, null, null), open, false);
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

//region loadLayerDlUlHistory用の関数

/**
 * loadLayerDlUlHistoryボタン押下時処理。
 *
 */
function asOnClick_loadLayerDlUlHistory() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_loadLayerDlUlHistory(aspit.getFormData(null, null, null), "download", false);
}

/**
 * レイヤ表示処理。
 *
 * @param {object} vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {string} open         初期表示タブ
 * @param {bool}   isProcessing 処理中フラグ
 */
function as_loadLayerDlUlHistory(vData, open, isProcessing) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerDlUlHistory"
        , url: URL_LOAD_LAYER_DL_UL_HISTORY
        , data: vData
        , success: function () {
            var resultCode = $("#resultCode_loadLayerDlUlHistory").val() - 0;
            initializeDlUlHistoryLayer(resultCode, open, isProcessing);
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
 * DL/UL履歴レイヤーの初期化処理。
 *
 * @param {numeric} resultCode   結果コード
 * @param {string}  open         初期表示タブ
 * @param {bool}    isProcessing 処理中フラグ
 */
function initializeDlUlHistoryLayer(resultCode, open, isProcessing) {
    var xLayerLevel = 1;
    switch (resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
            //グローバル変数に格納
            openTimestamp = $("#openTimestamp_loadLayerDlUlHistory").val();
            var xExistsProcessing = $("#existsProcessing_loadLayerDlUlHistory").val();

            //レイヤを初期化して表示
            var $progressMessage = $("#progressMessage_loadLayerDlUlHistory");
            if (isProcessing) {
                $progressMessage.html(aspit.lfToBr("この画面を閉じても処理は継続されます。\n" +
                    "条件によっては処理に時間がかかりますので、「閉じる」を押してしばらくしてから「ダウンロード/アップロード履歴」画面から状況をご確認ください。"));
                $progressMessage.removeClass("display-none");
            } else {
                $progressMessage.empty().addClass("display-none");
            }
            aspit.openLayer(xLayerLevel);
            //初期表示タブを指定
            asOnClickTab(open);

            // 処理中データが存在するとき再表示
            if (xExistsProcessing) {
                setTimeout(function () {
                    // 出力履歴レイヤを表示し続けているとき
                    if ($("#layerLevel1Container").css("display") === "block" && openTimestamp === $("#openTimestamp_loadLayerDlUlHistory").val()) {
                        var open = ($("#criteriaTabContent_download").hasClass("display-none")) ? "upload" : "download";
                        var progress = !$("#progressMessage_loadLayerDlUlHistory").hasClass("display-none");
                        as_loadLayerDlUlHistory(aspit.getFormData(null, null, null), open, progress);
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
 * 詳細の表示/非表示
 *
 * @param {object} $Obj 押下されたオブジェクト
 */
function showDetail_downloadUploadHistoryLayer($Obj) {
    var $targetRow = $Obj.parents("tr").next();
    if ($targetRow.hasClass("display-none")) {
        $targetRow.removeClass("display-none");
    } else {
        $targetRow.addClass("display-none");
    }
}

/**
 * ファイルダウンロード処理
 *
 * @param vObj クリックされた対象のspanオブジェクト
 */
function asDownloadFile_downloadUploadHistoryLayer(vObj) {
    var $targetTd = $(vObj).parent();
    downloadFileForm.sourceType.value = $targetTd.find(".sourceType").val();
    downloadFileForm.shoriId.value = $targetTd.find(".shoriId").val();
    downloadFileForm.submit();
}

/**
 * タブ切替処理。
 *
 * @param {object} obj 押下されたタブのオブジェクト
 */
$(document).on("click", ".criteria-tab-item-off", function () {
    var open = "";
    switch (this.id) {
        case "criteriaTab_download":
            open = "download";
            break;
        case "criteriaTab_upload":
            open = "upload";
            break;
    }
    asOnClickTab(open);
});

function asOnClickTab(open) {
    var $criteriaTab_download = $("#criteriaTab_download");
    var $criteriaTab_upload = $("#criteriaTab_upload");
    var $criteriaTabContent_download = $("#criteriaTabContent_download");
    var $criteriaTabContent_upload = $("#criteriaTabContent_upload");
    switch (open) {
        case "download":
            //ダウンロード
            $criteriaTab_download.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_upload.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_download.removeClass("display-none");
            $criteriaTabContent_upload.addClass("display-none");
            break;
        case "upload":
            //アップロード
            $criteriaTab_upload.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_download.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_upload.removeClass("display-none");
            $criteriaTabContent_download.addClass("display-none");
            break;
    }
}

//endregion
