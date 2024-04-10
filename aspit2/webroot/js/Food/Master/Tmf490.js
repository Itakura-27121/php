/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global toTmf491Form: false */
/*global toTmf492Form: false */
/*global openTmf210Form: false */
/*global meisaiForm: false */
/*global downloadFileForm: false */
/*global isChoai: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_UPDATE_CANCEL_DELETE: false */
/*global URL_UPDATE_CONFIRM: false */
/*global URL_UPDATE_KIGYO_INFO: false */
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


/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} pageLimit
 * @property {Object} shokuzaiCodeFrom
 * @property {Object} shokuzaiCodeTo
 * @property {Object} shokuzaiCodeList
 * @property {Object} shokuzaiCodeMethod
 * @property {Object} shokuzaiName
 * @property {Object} usingShokuzai
 * @property {Object} attachFile
 * @property {Object} deleteExpectedFood
 *
 * @typedef {Object} openTmf210Form
 * @property {Object} shoriMode
 * @property {Object} selectedKigyoCode
 * @property {Object} shokuzaiId
 *
 * @typedef {Object} toTmf491Form
 * @typedef {Object} toTmf492Form
 *
 * @typedef {Object} downloadFileForm
 * @property {Object} sourceType
 * @property {Object} shoriId
 */

/**
 * 「業者食材一覧」画面用JavaScriptファイル
 *
 * @version Rev 18.9.6   No.18_041  食材マスタ関連機能改修 新規作成 by 神宮
 * @version Rev 18.9.6   No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version Rev 23.5.25  V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 * @version Rev 23.12.25  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 中間
 * @version Rev 24.4.5  V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11339) by 阿部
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
let dfd_shiiresaki;
var dfd_daibunrui;
var dfd_chubunrui;
var dfd_haisouPattern;
// レイヤを開いた時刻
var openTimestamp;
// ポップアップウィンドウ
var windowTmf210;
var windowTmfk20;
var windowTmfk00;

//region 共通定義の上書き関数

/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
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
                openWindowTmf210();
                break;
            case "commandConfigureDisplayItem":
                //表示項目設定
                if (afConfirmForPageClosing()) {
                    toTmf491Form.submit();
                }
                break;
            case "commandConfigureDownloadOutputItem":
                //ダウンロード出力項目設定
                if (afConfirmForPageClosing()) {
                    toTmf492Form.submit();
                }
                break;

            case "commandCancelDelete":
                //削除予定解除ボタン
                asOnClick_cancelDelete();
                break;
            case "commandConfirm":
                //確認ボタン
                asOnClick_confirm();
                break;
            case "commandUpdateKigyoInfo":
                //企業情報上書更新ボタン
                asOnClick_updateKigyoInfo();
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
            case "commandPerTenpoDownload":
                //店舗毎単価ダウンロード
                asOnClick_perTenpoDownload();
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
     *
     */
    dateBaseDateFrom = aspit.getDateObj("dateBaseDateFrom", "対象期間（開始日）", "", MIN_YEAR, MAX_YEAR);
    dateBaseDateTo = aspit.getDateObj("dateBaseDateTo", "対象期間（終了日）", "", MIN_YEAR, MAX_YEAR);

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    var $kigyo = $("#kigyo");
    //企業
    var kigyoCriteriaFactory = function () {
        return {
            "isChoai": isChoai ? 1 : 0,
        };
    };
    dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "pkey", "name", kigyoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての企業"
    }]);

    //仕入先
    const shiiresakiCriteriaFactory = function () {
        return {
            "isChoai": 1,
        };
    };
    dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresaki", "#shiiresaki", "pkey", "name", shiiresakiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての仕入先"
    }]);

    //大分類
    var daibunruiCriteriaFactory = function () {
        var kigyoCode = $kigyo.val();
        var fixOnly = false;
        if (kigyoCode === "0") {
            fixOnly = true;
        }
        return {
            "kigyoCode": kigyoCode,
            "fixOnly": fixOnly
        };
    };

    dfd_daibunrui = aspit.createSelectboxDeferred("daibunrui", "#daibunrui", "code", "name", daibunruiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての大分類"
    }]);

    //中分類
    var chubunruiCriteriaFactory = function () {
        var kigyoCode = $kigyo.val();
        var daibunruiCode = $("#daibunrui").val();
        var fixOnly = false;
        if (daibunruiCode === "0") {
            fixOnly = true;
        }
        return {
            "kigyoCode": kigyoCode,
            "daibunruiCode": daibunruiCode,
            "fixOnly": fixOnly
        };
    };
    dfd_chubunrui = aspit.createSelectboxDeferred("chubunrui", "#chubunrui", "code", "name", chubunruiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての中分類"
    }]);

    //配送パターン
    var haisouPatternCriteriaFactory = function () {
        var kigyoCode = $kigyo.val();
        return {
            "fixOnly": (kigyoCode === "0"),
            "kigyoCode": kigyoCode
        };
    };
    dfd_haisouPattern = aspit.createSelectboxDeferred("shiiresakiDeliveryPattern", "#haisouPattern", "code", "name", haisouPatternCriteriaFactory, "", false, [{
        value: "",
        text: "全ての配送パターン"
    }]);


    /*--------------------
     * セレクトボックス連動設定
     *
     * 企業セレクト->大分類セレクト->中分類セレクト
     * 企業セレクト->配送パターン
     * 企業セレクト->仕入先セレクト
     */
    $(document).on("change", "#kigyo", function () {
        jQuery.when(dfd_daibunrui().done(dfd_chubunrui), dfd_haisouPattern());
    });

    //大分類セレクトの変更イベント
    $(document).on("change", "#daibunrui", dfd_chubunrui);

    /*--------------------
     * 検索レイヤ表示用
     */
    //企業
    aspit.addSearchLayer("kigyo", "#kigyoLabel", 1, "#kigyo", "pkey", "name", kigyoCriteriaFactory);
    //大分類
    aspit.addSearchLayer("daibunrui", "#daibunruiLabel", 1, "#daibunrui", "code", "name", daibunruiCriteriaFactory);
    //中分類
    aspit.addSearchLayer("chubunrui", "#chubunruiLabel", 1, "#chubunrui", "code", "name", chubunruiCriteriaFactory);
    //仕入先
    aspit.addSearchLayer("shiiresaki", "#shiiresakiLabel", 1, "#shiiresaki", "pkey", "name", shiiresakiCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=shokuzaiCodeMethod]", asChangeShokuzaiCodeMethod);
    //検索フォーム：対象期間開始日
    $(document).on("change", "#dateBaseDateFrom_Y, #dateBaseDateFrom_M, #dateBaseDateFrom_D", dateBaseDateFrom.setWeekName);
    //検索フォーム：対象期間最終日
    $(document).on("change", "#dateBaseDateTo_Y, #dateBaseDateTo_M, #dateBaseDateTo_D", dateBaseDateTo.setWeekName);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント（明細上部）
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", function () {
        /* 明細上部から明細下部へセレクトボックスの値を同期 */
        $("#loadMeisaiUnder_page").val($("#loadMeisai_page").val());
        $("#loadMeisaiUnder_limit").val($("#loadMeisai_limit").val());
        /* 遷移開始 */
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>の変更イベント（明細下部）
    $(document).on("change", "#loadMeisaiUnder_page, #loadMeisaiUnder_limit", function () {
        $("#loadMeisai_page").val($("#loadMeisaiUnder_page").val());
        $("#loadMeisai_limit").val($("#loadMeisaiUnder_limit").val());
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit,#loadMeisaiUnder_page, #loadMeisaiUnder_limit", function () {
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
        openWindowTmf210(this);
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

    //Tmf490の画面を閉じるときにTmf210、Tmfk20、Tmfk00の画面も閉じる
    $(window).on("unload", function () {
        if (windowTmf210) {
            windowTmf210.close();
        }
        if (windowTmfk20) {
            windowTmfk20.close();
        }
        if (windowTmfk00) {
            windowTmfk00.close();
        }
    });
    
    /*--------------------
     * 外部サービスの利用
     */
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
    }
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    $(searchForm.shokuzaiCodeMethod).val([aspit.loadCookie("shokuzaiCodeMethod", 1)]);
    $(searchForm.usingShokuzai).val([aspit.loadCookie("usingShokuzai", 1)]);
    $(searchForm.attachFile).val([aspit.loadCookie("attachFile", 0)]);
    $(searchForm.deleteExpectedFood).val([aspit.loadCookie("deleteExpectedFood", 0)]);
    //表示制御
    asToggleSearchBlock(true);
    asChangeShokuzaiCodeMethod();
    dateBaseDateFrom.setWeekName();
    dateBaseDateTo.setWeekName();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandInsertNewData, #commandConfigureDisplayItem, #commandConfigureDownloadOutputItem,#commandBrowseConfiguration, #commandConfigureDiscontinue, #commandUpdateKigyoInfo, #commandDownload, #commandPerTenpoDownload, #commandUpload, #commandShowLayerDlUlHistory").removeClass("display-none");
    }
    //セレクトボックス全部クリア
    $("#kigyo, #daibunrui, #chubunrui, #shiiresaki, #haisouPattern").empty();
    //セレクトボックス初期化処理
    //仕入先初期化
    //->大分類初期化->中分類初期化 ＆ 配送パターン初期化
    //->全て終了後に処理待ち画像非表示化
    dfd_kigyo()
        .done(function () {
            return jQuery.when(dfd_daibunrui().done(dfd_chubunrui), dfd_shiiresaki(), dfd_haisouPattern());
        }).always(aspit.closeLoadingWait);
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if ($("#isExistConfirmOrDeleteFlag").val() || $(".check :checked").length > 0) {
        //該当明細にてチェックがついている場合は確認ダイアログ表示
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "業者食材一覧"))) {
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
 *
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
 * 新規登録ボタンまたはリンク押下時、仕入先食材マスタをポップアップ起動する処理。
 *
 * @param obj 新規登録ボタン押下時はNULL、リンク押下時は押下リンクオブジェクト
 */
function openWindowTmf210(obj) {
    if (windowTmf210 != null && !windowTmf210.closed) {
        windowTmf210.close();
    }
    windowTmf210 = aspit.openWindow(URL_BLANK, "windowTmf210", 1250, 550);
    openTmf210Form.reset();
    if (obj) {
        //食材：処理モード＝2
        var key = $(obj).attr("data-key");
        var $div = $("#link-parameter-" + key);
        openTmf210Form.shoriMode.value = 2;
        openTmf210Form.selectedKigyoCode.value = "";
        openTmf210Form.shokuzaiId.value = $div.find(".shokuzaiId").val();
    } else {
        //新規登録：処理モード＝10
        openTmf210Form.shoriMode.value = 10;
        openTmf210Form.selectedKigyoCode.value = $("#kigyo").val();
        openTmf210Form.shokuzaiId.value = "";
    }
    openTmf210Form.submit();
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
    windowTmfk20 = aspit.openWindow(URL_BLANK, "windowTmfk20", 1050, 600);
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
    windowTmfk00 = aspit.openWindow(URL_BLANK, "windowTmfk00", 1050, 600);
    openTmfk00Form.submit();
}

//endregion

//region loadMeisai用の関数

/**
 * 検索ボタン押下時処理。
 */
function asOnClick_loadMeisai() {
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
    aspit.saveCookie("shokuzaiCodeMethod", $(searchForm.shokuzaiCodeMethod).filter(":checked").val());
    aspit.saveCookie("usingShokuzai", $(searchForm.usingShokuzai).filter(":checked").val());
    aspit.saveCookie("attachFile", $(searchForm.attachFile).filter(":checked").val());
    aspit.saveCookie("deleteExpectedFood", $(searchForm.deleteExpectedFood).filter(":checked").val());
    let xMergeData = [
        {"name": "choaiFlg", "value": isChoai ? 1 : 0}
        ,
    ];

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateSearchForm() {
    //食材コード：食材コードチェック(最大13桁)・大小比較チェック
    var shokuzaiCodeMethod = $(searchForm.shokuzaiCodeMethod).filter(":checked").val();
    var $shokuzaiCodeFrom = $(searchForm.shokuzaiCodeFrom);
    var $shokuzaiCodeTo = $(searchForm.shokuzaiCodeTo);
    var $shokuzaiCodeList = $(searchForm.shokuzaiCodeList);
    switch (shokuzaiCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateStringCode($shokuzaiCodeFrom, "食材コード", 13)) {
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.validateStringCode($shokuzaiCodeFrom, "食材コード", 13)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateStringCode($shokuzaiCodeFrom, "食材コード(開始)", 13)) {
                return false;
            }
            if (!aspit.validateStringCode($shokuzaiCodeTo, "食材コード(終了)", 13)) {
                return false;
            }
            if (!aspit.validateCompareString($shokuzaiCodeFrom, $shokuzaiCodeTo, "食材コード")) {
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
            for (var xIdx = 0; xIdx < xArray.length; xIdx++) {
                var xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidStringCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "食材コード"));
                        aspit.setFocus($shokuzaiCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 13)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "食材コード", "半角13文字"));
                        aspit.setFocus($shokuzaiCodeList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 500) {
                alert("500件まで指定可能です");
                aspit.setFocus($shokuzaiCodeList);
                return false;
            }
            $shokuzaiCodeList.val(xArray.join("\n"));
            break;
    }

    //食材名称：全角文字数チェック(50)
    var $shokuzaiName = $(searchForm.shokuzaiName);
    if (!aspit.validateMaxLength($shokuzaiName, "名称", 100)) {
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

//endregion

//region loadMeisai用の関数

/**
 * loadMeisai用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadMeisai(vObj, vPaginatorName) {
    var xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisai_loadMeisai()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
            //明細上部もしくは上部のセレクトボックスの内容も同期する
            if (vObj.id.indexOf("loadMeisaiUnder_") >= 0) {
                /* 下部-->上部 */
                $("#loadMeisai_" + vPaginatorName).val(xPrevValue);
            } else {
                /* 上部-->下部 */
                $("#loadMeisaiUnder_" + vPaginatorName).val(xPrevValue);
            }
            vObj.blur();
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
    //削除予定解除ボタン・確認ボタン・明細Div・メッセージを非表示
    $("#commandCancelDelete, #commandConfirm").addClass("display-none");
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

            //確認列が存在する場合、確認ボタンを表示
            if ($("#isDisplayConfirm").val() === "1") {
                $("#commandConfirm").removeClass("display-none");
            }
            //「削除予定食材のみを対象とする」場合、削除予定解除ボタンを表示
            if ($("#deleteExpectedFood").val() === "1") {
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
 * 削除予定解除ボタン押下時の処理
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

    //削除予定解除更新実行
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
        , url: URL_UPDATE_CANCEL_DELETE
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

//region updateConfirm用の関数

/**
 * 確認ボタン押下時の処理
 */
function asOnClick_confirm() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!afValidate_updateConfirm()) {
        return;
    }
    if (!confirm("企業側が変更した情報(単価等)を確認し、仕入先側の情報(単価等)に反映します。よろしいですか？")) {
        return;
    }
    isModified_meisaiForm = false;

    //確認更新実行
    as_updateConfirm(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 確認用の検証処理。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateConfirm() {
    // 画面上のチェックボックスを確認
    var existCurrentCheck = ($("#detailTable_loadMeisai").find("input.confirmFlag:checked").length > 0);
    // 別ページのチェックボックス状態を確認
    var existConfirm = ($("#existConfirm").val() !== "");

    if (!existCurrentCheck && !existConfirm) {
        alert("対象が選択されていません。\n検索結果より、確認対象の食材を選択してください。\n(複数選択可）");
        return false;
    }
    return true;
}

/**
 * 確認更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateConfirm(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //確認ボタン・明細Div・メッセージを非表示
    $("#commandConfirm").addClass("display-none");
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateConfirm"
        , url: URL_UPDATE_CONFIRM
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

//region updateKigyoInfo用の関数

/**
 * 企業情報上書更新ボタン押下時の処理
 */
function asOnClick_updateKigyoInfo() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!$("#commandCancelDelete").hasClass("display-none")) {
        //削除予定解除ボタンが表示されている場合、編集破棄確認を実施
        if (isModified_meisaiForm) {
            if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
                return;
            }
        }
    }
    if (!confirm("企業側が変更した情報(単価等)を確認し、仕入先側の情報(単価等)に反映します。よろしいですか？")) {
        return;
    }
    isModified_meisaiForm = false;

    //企業情報上書更新実行
    as_updateKigyoInfo(aspit.getFormData(null, null, null));
}

/**
 * 企業情報上書更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateKigyoInfo(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //削除予定解除ボタン・確認ボタン・明細Div・メッセージを非表示
    $("#commandCancelDelete, #commandConfirm").addClass("display-none");
    $("#resultContainer").empty().hide();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateKigyoInfo"
        , url: URL_UPDATE_KIGYO_INFO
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
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidateSearchForm()) {
        return;
    }
    //名称の埋め込み
    $("#downloadLogProgramId").val("tmf490_1");
    $("#kigyoName").val($("#kigyo").find("option:selected").text());
    $("#daibunruiName").val($("#daibunrui").find("option:selected").text());
    $("#chubunruiName").val($("#chubunrui").find("option:selected").text());
    $("#haisouPatternName").val($("#haisouPattern").find("option:selected").text());

    //ダウンロード開始
    asKickExeDownload(aspit.getFormData(searchForm, null, null));
}

/**
 * 店舗毎単価downloadボタン押下時処理。
 */
function asOnClick_perTenpoDownload() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidateSearchForm()) {
        return;
    }
    //名称の埋め込み
    $("#downloadLogProgramId").val("tmf490_2");
    $("#kigyoName").val($("#kigyo").find("option:selected").text());
    $("#daibunruiName").val($("#daibunrui").find("option:selected").text());
    $("#chubunruiName").val($("#chubunrui").find("option:selected").text());
    $("#haisouPatternName").val($("#haisouPattern").find("option:selected").text());
    let xMergeData = [
        {"name": "choaiFlg", "value": isChoai ? 1 : 0}
        ,
    ];

    //ダウンロード開始
    asKickExeDownload(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * ダウンロード開始処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asKickExeDownload(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_download"
        , url: URL_KICK_EXE_DOWNLOAD
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //レイヤ表示
                const xMergeData = [{"name": "isChoai", "value": isChoai}];
                as_loadLayerDlUlHistory(aspit.getFormData(null, xMergeData, null), "download", true);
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
 * @typedef {Object} jsonOfWaiting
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
                    const xMergeData = [{"name": "isChoai", "value": isChoai}];
                    as_loadLayerDlUlHistory(aspit.getFormData(null, xMergeData, null), open, false);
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
                    if (this.files[0] != null) {
                        //ファイル名表示は60文字を限界としそれ以上は切捨てて表示する(ファイル名が改行することで「送信」ボタンが隠れるのを防ぐため)
                        var fileName = aspit.getSubstrByStringCount(this.files[0].name, 0, FILE_NAME_MAX);
                        if (aspit.getStringCount(this.files[0].name) > FILE_NAME_MAX) {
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
                    const xMergeData = [{"name": "isChoai", "value": isChoai}];
                    as_loadLayerDlUlHistory(aspit.getFormData(null, xMergeData, null), "upload", true);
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
        if (isChoai) {
            //帳合先専用ﾓｼﾞｭｰﾙの場合GETパラメータを渡す
            $("#iframeUpload").attr("src", URL_UPLOAD_FORM + "?isChoai=1");
        } else {
            $("#iframeUpload").attr("src", URL_UPLOAD_FORM);
        }
    });
}

//endregion

//region upload ＆ waitUpload用の関数

/**
 * ファイルアップロードレイヤの送信ボタン押下時処理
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
            if ($("#layerLevel1Container").css("display") === "block") {
                if (json.status < 100) {
                    setTimeout(function () {
                        //毎秒更新チェック
                        as_waitUpload(jsonOfWaiting);
                    }, 1000);
                } else {
                    //レイヤ再表示
                    var open = ($("#criteriaTabContent_download").hasClass("display-none")) ? "upload" : "download";
                    const xMergeData = [{"name": "isChoai", "value": isChoai}];
                    as_loadLayerDlUlHistory(aspit.getFormData(null, xMergeData, null), open, false);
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
    const xMergeData = [{"name": "isChoai", "value": isChoai}];
    as_loadLayerDlUlHistory(aspit.getFormData(null, xMergeData, null), "download", false);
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
            var $openTimestampLoadLayerDownloadHistory = $("#openTimestamp_loadLayerDlUlHistory");
            openTimestamp = $openTimestampLoadLayerDownloadHistory.val();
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
                var xOpenTimestamp = $openTimestampLoadLayerDownloadHistory.val();
                setTimeout(function () {
                    // 出力履歴レイヤを表示し続けているとき
                    if ($("#layerLevel1Container").css("display") === "block" && openTimestamp === xOpenTimestamp) {
                        var open = ($("#criteriaTabContent_download").hasClass("display-none")) ? "upload" : "download";
                        var progress = !$progressMessage.hasClass("display-none");
                        const xMergeData = [{"name": "isChoai", "value": isChoai}];
                        as_loadLayerDlUlHistory(aspit.getFormData(null, xMergeData, null), open, progress);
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
