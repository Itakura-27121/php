/*以下、グローバル変数定義 */
/*global URL_BLANK: false */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI_SHONIN: false */
/*global URL_LOAD_MEISAI_HISTORY: false */
/*global URL_KICK_EXE_DOWNLOAD: false */
/*global URL_KICK_EXE_SHONIN_AND_CHECK: false */
/*global URL_WAIT_DOWNLOAD: false */
/*global URL_WAIT_SHONIN: false */
/*global URL_LOAD_LAYER_DOWNLOAD_HISTORY: false */
/*global URL_LOAD_LAYER_SHONIN_HISTORY: false */
/*global URL_LOAD_LAYER_POST_MAIL: false */
/*global URL_INSERT_MAIL: false */
/*global USER_TYPE: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global AUTO_SEARCH */
/*global AUTO_SEARCH_DEFAULT */
/*global NOT_SHONIN */
/*global RADIO_SHONIN_USER */
/*global MAKER_PRIVATE_CODE */
/*global COMMON_SHONIN_CODE */

/**
 * 「承認情報承認一覧」画面用JavaScriptファイル
 *
 * @version  Rev 23.8.7   V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 * @version  Rev 24.5.20  V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11479) by 阿部
 * @version  Rev 24.9.19  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1332） by 白水
 * @version  Rev 25.7.1  V2A9-1090 食の安心情報サービス通知機能追加（s-1329） by 川﨑
 * @version  Rev 25.11.20 V2A9-1265 食の安心PBメーカーの機能強化（s-1442） by 高柳
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @typedef {Object} meisaiForm
 * @typedef {Object} openWindowFmf020Form
 * @property {Object} shoninStatus
 * @property {Object} radioShoninUser
 * @property {Object} makerPrivateCodeFrom
 * @property {Object} makerPrivateCodeTo
 * @property {Object} makerPrivateCodeList
 * @property {Object} makerPrivateCodeMethod
 * @property {Object} commonShohinCodeFrom
 * @property {Object} commonShohinCodeTo
 * @property {Object} commonShohinCodeList
 * @property {Object} commonShohinCodeMethod
 * @property {Object} textShohinName
 * @property {Object} textStandard
 * @property {Object} sequence
 * @property {Object} pageLimit
 * @property {Object} textRequester
 * @property {Object} textShoninRoute
 * @property {Object} shoninWait_1
 * @property {Object} shoninWait_2
 * @property {Object} shoninWait_3
 * @property {Object} shoninWait_4
 * @property {Object} shoninWait_5
 * @property {Object} notShonin
 * @property {Object} radioShoninUser
 * @property {Object} textShoninUser
 * @property {Object} makerName
 * @property {Object} dateBaseDateFrom_Y
 * @property {Object} dateBaseDateFrom_M
 * @property {Object} dateBaseDateFrom_D
 * @property {Object} dateBaseDateTo_Y
 * @property {Object} dateBaseDateTo_M
 * @property {Object} dateBaseDateTo_D
 */

//DateObj
//編集フラグ
let isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
let dfd_com;
//FMF020画面
let windowFmf020;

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
    // パラメータで渡された開始日（YYYYMMDD形式）を年・月・日に分けて自動設定
    if (typeof initialStartDate !== "undefined" && initialStartDate.length === 8 && AUTO_SEARCH) {
        const yyyy = initialStartDate.substring(0, 4);
        const mm = initialStartDate.substring(4, 6);
        const dd = initialStartDate.substring(6, 8);

        $("#dateBaseDateFrom_Y").val(yyyy);
        $("#dateBaseDateFrom_M").val(mm);
        $("#dateBaseDateFrom_D").val(dd);
    }
    // パラメータで渡された承認担当（shonin_user）の値に応じてラジオボタンを選択
    $(window).on("load", function () {
        if (typeof initialShoninUser !== "undefined" && AUTO_SEARCH) {
            $("input[name='radioShoninUser']").prop("checked", false);

            switch (String(initialShoninUser)) {

                case "1":
                    $("#radioShoninUser-1").prop("checked", true);
                    break;
                case "2":
                    $("#radioShoninUser-2").prop("checked", true);
                    break;
                default:// "0" または未指定の場合は「全ての商品」を選択
                    $("#radioShoninUser-0").prop("checked", true);
                    break;
            }
        }
    });
    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "actionShonin":
                //承認（コマンドリスト）
                asOnClick_updateCheckbox();
                break;
            case "actionPostMail":
                //承認依頼メール送信
                asOnClick_postMail();
                break;
            case "commandLoadLayerPostMail":
                //承認依頼メール送信レイヤ（コマンドリスト）
                asOnClick_loadLayerPostMail();
                break;
            case "commandKickExeDownload":
                //ダウンロード（コマンドリスト）
                asOnClick_kickExeDownload();
                break;
            case "commandLoadLayerDownloadHistory":
                //ダウンロード履歴（コマンドリスト）
                asOnClick_loadLayerDownloadHistory();
                break;
            case "commandLoadLayerShoninHistory":
                //承認実行履歴（コマンドリスト）
                asOnClick_loadLayerShoninHistory();
                break;
            case "commandToggleCriteria":
                //条件表示（コマンドリスト）
                asToggleSearchBlock(true);
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                asToggleSearchBlock();
                break;
            case "noSelectDateBaseDate":
                //開始日の指定なし
                clearDateBaseDate();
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
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_loadMeisai();
                break;
            case "loadMeisaiShonin_first":
            case "loadMeisaiShonin_bottom_first":
                //ページネーション処理（承認-明細部）
                asStartPagination_loadMeisaiShonin(this, "first");
                break;
            case "loadMeisaiShonin_prev":
            case "loadMeisaiShonin_bottom_prev":
                //ページネーション処理（承認-明細部）
                asStartPagination_loadMeisaiShonin(this, "prev");
                break;
            case "loadMeisaiShonin_next":
            case "loadMeisaiShonin_bottom_next":
                //ページネーション処理（承認-明細部）
                asStartPagination_loadMeisaiShonin(this, "next");
                break;
            case "loadMeisaiShonin_last":
            case "loadMeisaiShonin_bottom_last":
                //ページネーション処理（承認-明細部）
                asStartPagination_loadMeisaiShonin(this, "last");
                break;
            case "loadMeisaiShonin_toggleOn":
            case "loadMeisaiShonin_bottom_toggleOn":
                //ページ内全選択（承認-明細部）
                asChangeToggle(true);
                $(meisaiForm).find("input.shonin").prop("checked", true);
                break;
            case "loadMeisaiShonin_toggleOff":
            case "loadMeisaiShonin_bottom_toggleOff":
                //ページ内全選択解除（承認-明細部）
                asChangeToggle(false);
                break;
            case "loadMeisaiHistory_first":
            case "loadMeisaiHistory_bottom_first":
                //ページネーション処理（履歴-明細部）
                asStartPagination_loadMeisaiHistory(this, "first");
                break;
            case "loadMeisaiHistory_prev":
            case "loadMeisaiHistory_bottom_prev":
                //ページネーション処理（履歴-明細部）
                asStartPagination_loadMeisaiHistory(this, "prev");
                break;
            case "loadMeisaiHistory_next":
            case "loadMeisaiHistory_bottom_next":
                //ページネーション処理（履歴-明細部）
                asStartPagination_loadMeisaiHistory(this, "next");
                break;
            case "loadMeisaiHistory_last":
            case "loadMeisaiHistory_bottom_last":
                //ページネーション処理（履歴-明細部）
                asStartPagination_loadMeisaiHistory(this, "last");
                break;

        }
        window.setTimeout(() => {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });
    //ダウンロード履歴レイヤ
    $(document).on("click", "#downloadTable_loadLayerDownloadHistory .show-detail", function () {
        asOnClick_loadLayerDownloadHistory_detailLink(this);
    });
    $(document).on("click", "#detailArea_loadLayerDownloadHistory .download-file", function () {
        asDownloadFile(this);
    });
    //承認実行履歴レイヤ
    $(document).on("click", "#detailArea_loadLayerShoninHistory .show-detail", function () {
        asOnClick_loadLayerShoninHistory_detailLink(this);
    });
    $(document).on("click", "#detailArea_loadLayerShoninHistory .download-file", function () {
        asDownloadFile(this);
    });
    //商品情報承認 リンク
    $(document).on("click", ".shohinLink", function () {
        asOpenWindow($(this));
    });
    //承認依頼メール送信レイヤ 全選択クリック時
    $(document).on("click", "#mail_toggleOn", function () {
        asOnClick_selectAllMail(true);
    });
    //承認依頼メール送信レイヤ 全解除クリック時
    $(document).on("click", "#mail_toggleOff", function () {
        asOnClick_selectAllMail(false);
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
    let comCriteriaFactory = function () {
        return {
            "flagRefineOnlyKigyo": "1"
        };
    };

    //承認依頼元検索---
    if (USER_TYPE === "3") {
        //企業本部ログオン時、仕入先セレクトボックスの設定
        dfd_com = aspit.createSelectboxDeferred("shiiresaki", "#shiiresaki", "code", "name", comCriteriaFactory, "0", false, [
            {value: "all", text: "全ての依頼元"},
            {value: "self", text: "自企業"},
        ]);
        //仕入先検索レイヤ表示
        aspit.addSearchLayer("shiiresaki", "#requesterSearch", 1, "#shiiresaki", "pkey", "name", comCriteriaFactory);

    } else if (USER_TYPE === "2") {
        //仕入先ログオン時、メーカーセレクトボックスの設定
        dfd_com = aspit.createSelectboxDeferred("maker", "#maker", "code", "name", comCriteriaFactory, "0", false, [
            {value: "all", text: "全ての依頼元"},
            {value: "self", text: "自企業"},
        ]);
        //メーカー検索レイヤ表示
        aspit.addSearchLayer("maker", "#requesterSearch", 1, "#maker", "pkey", "name", comCriteriaFactory);
    }

    //商品情報メーカー名検索---
    $(document).on("click", "#makerSearch", () => {
        aspit.openSfMakerSearchLayer("makerNameArea", "makerName");
    });
    //メーカー名の削除ボタン押下時処理
    $(document).on("click", "div.sf-maker-name-area div.delete", (event) => {
        $(event.target).parent().remove();
    });

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=makerPrivateCodeMethod]", asChangeMakerPrivateCodeMethod);
    $(document).on("change", "#searchForm input[name=commonShohinCodeMethod]", asChangeCommonShohinCodeMethod);
    $(document).on("change", "#searchForm #selectShoninRoute", asChangeSelectShoninRoute);
    $(document).on("change", "#searchForm #selectShoninUser", asChangeSelectShoninUser);
    //承認依頼元変更時
    $(document).on("change", "#searchForm #shiiresaki , #searchForm #maker", asChangeSelectRequester);

    //タブ切り替え
    $(document).on("click", ".criteria-tab-item-off", function () {
        asOnClickTab(this);
    });

    /*--------------------
     * 明細部イベント割り当て
     */
    //承認-------------------------
    //承認-明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisaiShonin_page, #loadMeisaiShonin_limit", function () {
        //明細上部から明細下部へセレクトボックスの値を同期
        $("#loadMeisaiShonin_bottom_page").val($("#loadMeisaiShonin_page").val());
        $("#loadMeisaiShonin_bottom_limit").val($("#loadMeisaiShonin_limit").val());
        //遷移開始
        asStartPagination_loadMeisaiShonin(this, this.name);
    });
    $(document).on("change", "#loadMeisaiShonin_bottom_page, #loadMeisaiShonin_bottom_limit", function () {
        //明細上部から明細下部へセレクトボックスの値を同期
        $("#loadMeisaiShonin_page").val($("#loadMeisaiShonin_bottom_page").val());
        $("#loadMeisaiShonin_limit").val($("#loadMeisaiShonin_bottom_limit").val());
        //遷移開始
        asStartPagination_loadMeisaiShonin(this, this.name);
    });

    //承認-明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisaiShonin_page, #loadMeisaiShonin_limit, #loadMeisaiShonin_bottom_page, #loadMeisaiShonin_bottom_limit", function () {
        this.prevValue = this.value;
    });

    //履歴-------------------------
    //履歴-明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisaiHistory_page, #loadMeisaiHistory_limit", function () {
        //明細上部から明細下部へセレクトボックスの値を同期
        $("#loadMeisaiHistory_bottom_page").val($("#loadMeisaiHistory_page").val());
        $("#loadMeisaiHistory_bottom_limit").val($("#loadMeisaiHistory_limit").val());
        //遷移開始
        asStartPagination_loadMeisaiHistory(this, this.name);
    });
    $(document).on("change", "#loadMeisaiHistory_bottom_page, #loadMeisaiHistory_bottom_limit", function () {
        //明細上部から明細下部へセレクトボックスの値を同期
        $("#loadMeisaiHistory_page").val($("#loadMeisaiHistory_bottom_page").val());
        $("#loadMeisaiHistory_limit").val($("#loadMeisaiHistory_bottom_limit").val());
        //遷移開始
        asStartPagination_loadMeisaiHistory(this, this.name);
    });
    //履歴-明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisaiHistory_page, #loadMeisaiHistory_limit, #loadMeisaiHistory_bottom_page, #loadMeisaiHistory_bottom_limit", function () {
        this.prevValue = this.value;
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", () => {
        isModified_meisaiForm = true;
    });

    /*--------------------
    * このページを離れる場合にはポップアップウィンドウを閉じる
    */
    $(window).on("unload", function () {
        if (windowFmf020 != null && !windowFmf020.closed) {
            windowFmf020.close();
        }
    });
    // AUTO_SEARCH は Controller 側で埋め込まれる、自動検索フラグ
    if (typeof AUTO_SEARCH !== "undefined" && AUTO_SEARCH === 1) {
        asOnClick_loadMeisai();
    }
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
    $(searchForm.pageLimit).val([aspit.loadCookie("limit_shonin", 10)]);
    $(searchForm.notShonin).val([aspit.loadCookie("notShonin", 0)]);
    $(searchForm.shoninStatus).val([aspit.loadCookie("shoninStatus", 1)]);
    $(searchForm.radioShoninUser).val([aspit.loadCookie("radioShoninUser_shonin", 0)]);
    $(searchForm.sequence).val([aspit.loadCookie("sequence_shonin", 1)]);

    //表示制御
    asToggleSearchBlock(true);
    asChangeMakerPrivateCodeMethod();
    asChangeCommonShohinCodeMethod();
    asChangeSelectShoninRoute();
    asChangeSelectShoninUser();
    //メーカープライベートコード・共通商品コードの表示初期化
    asOnClickTab($("#criteriaTab_shonin").get(0));

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandLoadLayerPostMail,#commandKickExeDownload,#commandLoadLayerDownloadHistory,#commandLoadLayerShoninHistory").removeClass("display-none");
        $("#actionShonin").addClass("display-none");
    }

    //タブ表示の初期化
    asInitializeTabAndItem();

    //セレクトボックス初期化処理
    $("#shiiresaki").empty();
    $("#maker").empty();
    //セレクトボックス初期化処理
    //->処理待ち画像非表示化
    if (USER_TYPE === "2" || USER_TYPE === "3") {
        jQuery.when(dfd_com()).always(aspit.closeLoadingWait);
    } else {
        jQuery.when().always(aspit.closeLoadingWait);
        if (AUTO_SEARCH_DEFAULT) {
            if (!vResetFlg) {
                // 画面初期表示時だけ遷移時の検索条件適応
                asAutoSearchCriteria();
            }
            asOnClick_loadMeisai();
        }
    }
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "承認情報承認一覧"))) {
            return false;
        }
    }
    return true;
}

/**
 * fmf020画面表示処理。
 */

function asOpenWindow($vObject) {
    let approvedRequestId = $vObject.parents("tr").data("approved_request_id");
    let gyoshaCode = $vObject.parents("tr").data("gyosha_code");
    let makerCode = $vObject.parents("tr").data("maker_code");
    let makerPrivateCode = $vObject.parents("tr").data("maker_private_code");
    let commonShohinCode = $vObject.parents("tr").data("common_shohin_code");

    if (windowFmf020 != null && !windowFmf020.closed) {
        windowFmf020.close();
    }
    let xOption = "scrollbars=1,resizable=1,width=1100";
    windowFmf020 = window.open(URL_BLANK, "windowFmf020", xOption);
    openWindowFmf020Form.reset();

    openWindowFmf020Form.approvedRequestId.value = approvedRequestId;
    openWindowFmf020Form.gyoshaCode.value = gyoshaCode;
    openWindowFmf020Form.makerCode.value = makerCode;
    openWindowFmf020Form.makerPrivateCode.value = makerPrivateCode;
    openWindowFmf020Form.commonShohinCode.value = commonShohinCode;

    openWindowFmf020Form.submit();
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
    const $autoSearchFlag = $("#autoSearchFlag");
    if ($autoSearchFlag.val() === "1") {
        //検索実行
        asOnClick_loadMeisai();
        $autoSearchFlag.val("");
    }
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
 * タブ切り替え
 *
 * @param obj クリックしたタブのオブジェクト
 */
function asOnClickTab(obj) {
    let $shoninObjects = $(".title-list, .itemShonin");
    let $historyObjects = $(".title-history, .itemHistory");
    let $makerPrivateCodeObjects = $("#makerPrivateCodeMethodArea > label");
    let $commonShohinCodeObjects = $("#commonShohinCodeMethodArea > label");
    let $sequenceMethod = $("#sequenceMethodArea > label");
    let $criteriaArea = $(".criteria-tab-area");
    let $searchType = $("#searchType");
    let $shoninWait = $("#shoninWaitArea > label");
    $criteriaArea.find(".criteria-tab-content").addClass("display-none");
    $criteriaArea.find(".criteria-tab-item-on").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $(obj).addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");

    switch (obj.id) {
        case "criteriaTab_shonin":
            $shoninObjects.removeClass("display-none");
            $historyObjects.addClass("display-none");
            //メーカープライベートコード、共通商品コードはタブで表示内容が変化するため
            $makerPrivateCodeObjects.slice(1, 3).addClass("display-none");
            $commonShohinCodeObjects.slice(1, 3).addClass("display-none");
            $sequenceMethod.eq(0).addClass("display-none");
            $searchType.val("0");

            $(searchForm.pageLimit).val([aspit.loadCookie("limit_shonin", 10)]);
            $(searchForm.radioShoninUser).val([aspit.loadCookie("radioShoninUser_shonin", 0)]);
            //表示順が処理日時（承認履歴タブにのみ存在）の場合、メーカープライベートを選択
            if ($("input:radio[name='sequence']:checked").val() === "1" && aspit.loadCookie("sequence_shonin") === "") {
                $(searchForm.sequence).val(["2"]);
            } else {
                $(searchForm.sequence).val([aspit.loadCookie("sequence_shonin", 1)]);
            }

            //承認ルートの選択値によって承認待ちチェックボックスを非表示
            asChangeSelectShoninRoute();
            break;
        case "criteriaTab_history":
            $shoninObjects.addClass("display-none");
            $historyObjects.removeClass("display-none");
            //メーカープライベートコード、共通商品コードはタブで表示内容が変化するため
            $makerPrivateCodeObjects.slice(1, 3).removeClass("display-none");
            $commonShohinCodeObjects.slice(1, 3).removeClass("display-none");
            $sequenceMethod.eq(0).removeClass("display-none");
            $searchType.val("1");

            $(searchForm.pageLimit).val([aspit.loadCookie("limit_history", 10)]);
            $(searchForm.radioShoninUser).val([aspit.loadCookie("radioShoninUser_history", 0)]);
            $(searchForm.sequence).val([aspit.loadCookie("sequence_history", 1)]);
            //承認待ちチェックボックスをすべて表示
            $shoninWait.removeClass("display-none");
            break;
    }
}

/**
 * タブとアイテムの初期表示
 */
function asInitializeTabAndItem() {
    let $criteriaTab_shonin = $("#criteriaTab_shonin");
    let $criteriaTab_history = $("#criteriaTab_history");
    let $itemShonin = $(".itemShonin");
    let $itemHistory = $(".itemHistory");
    let $searchType = $("#searchType");
    switch ($searchType.val()) {
        case "0":
            $criteriaTab_shonin.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_history.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $itemShonin.removeClass("display-none");
            $itemHistory.addClass("display-none");
            $searchType.val("0");
            break;
        case "1":
            $criteriaTab_shonin.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_history.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $itemHistory.removeClass("display-none");
            $itemShonin.addClass("display-none");
            $searchType.val("1");
            break;
    }
}

/**
 * 開始日指定なしボタン
 */
function clearDateBaseDate() {
    $("#dateBaseDateFrom_Y").val("");
    $("#dateBaseDateFrom_M").val("");
    $("#dateBaseDateFrom_D").val("");
    dateBaseDateFrom.setWeekName();
}

/**
 * チェックボックス：ページ内全選択／全選択解除処理
 */
function asChangeToggle(bool) {
    $(meisaiForm).find("input.shonin").prop("checked", bool);
}

/**
 * コード・指定方法の変更時処理。makerPrivateCode
 */
function asChangeMakerPrivateCodeMethod() {
    const $makerPrivateCodeRangeArea = $("#makerPrivateCodeRangeArea");
    const $makerPrivateCodeListArea = $("#makerPrivateCodeListArea");

    switch ($(searchForm.makerPrivateCodeMethod).filter(":checked").val()) {
        case "1":
        case "3":
            //値指定 or 前方一致
            $(searchForm.makerPrivateCodeFrom).prop("disabled", false);
            $(searchForm.makerPrivateCodeTo).prop("disabled", true);
            $(searchForm.makerPrivateCodeList).prop("disabled", true);
            $makerPrivateCodeListArea.hide();
            $makerPrivateCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.makerPrivateCodeFrom).prop("disabled", true);
            $(searchForm.makerPrivateCodeTo).prop("disabled", true);
            $(searchForm.makerPrivateCodeList).prop("disabled", false);
            $makerPrivateCodeRangeArea.hide();
            $makerPrivateCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.makerPrivateCodeFrom).prop("disabled", false);
            $(searchForm.makerPrivateCodeTo).prop("disabled", false);
            $(searchForm.makerPrivateCodeList).prop("disabled", true);
            $makerPrivateCodeListArea.hide();
            $makerPrivateCodeRangeArea.show();
            break;
    }
}

/**
 * コード・指定方法の変更時処理。commonShohinCodeMethod
 */
function asChangeCommonShohinCodeMethod() {
    const $commonShohinCodeRangeArea = $("#commonShohinCodeRangeArea");
    const $commonShohinCodeListArea = $("#commonShohinCodeListArea");
    switch ($(searchForm.commonShohinCodeMethod).filter(":checked").val()) {
        case "1":
        case "3":
            //値指定 or 前方一致
            $(searchForm.commonShohinCodeFrom).prop("disabled", false);
            $(searchForm.commonShohinCodeTo).prop("disabled", true);
            $(searchForm.commonShohinCodeList).prop("disabled", true);
            $commonShohinCodeListArea.hide();
            $commonShohinCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.commonShohinCodeFrom).prop("disabled", true);
            $(searchForm.commonShohinCodeTo).prop("disabled", true);
            $(searchForm.commonShohinCodeList).prop("disabled", false);
            $commonShohinCodeRangeArea.hide();
            $commonShohinCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.commonShohinCodeFrom).prop("disabled", false);
            $(searchForm.commonShohinCodeTo).prop("disabled", false);
            $(searchForm.commonShohinCodeList).prop("disabled", true);
            $commonShohinCodeListArea.hide();
            $commonShohinCodeRangeArea.show();
            break;
    }
}

/**
 * セレクトボックスの変更時処理。selectRequester
 */
function asChangeSelectRequester() {

    let selector;

    if ($("#maker").length) {
        selector = "#maker";
    } else if ($("#shiiresaki").length) {
        selector = "#shiiresaki";
    }

    let value = $(selector + " option:selected").val();
    let text = $(selector + " option:selected").text();
    //検索用に承認依頼元企業CDを取得
    $("#selectRequester").val(value);
    //ダウンロード／ダウンロード履歴レイヤ用に承認依頼元企業名を取得
    $("#textRequester").val(text);

}

/**
 * セレクトボックスの変更時処理。selectShoninRoute
 */
function asChangeSelectShoninRoute() {
    const $selectShoninRoute = $("#selectShoninRoute option:selected");
    let step = $selectShoninRoute.data("step");
    let text = $selectShoninRoute.text();
    const $shoninWait = $("#shoninWaitArea > label");
    //初期化
    $shoninWait.addClass("display-none");
    //承認ルートで設定された承認段階の最大値までチェックボックスを表示
    for (let i = 1; i <= step; i++) {
        $shoninWait.eq(i - 1).removeClass("display-none");
    }
    //ダウンロード／ダウンロード履歴レイヤ用に承認ルート名を取得
    $("#textShoninRoute").val(text);
}

/**
 * セレクトボックスの変更時処理。selectShoninUser
 */
function asChangeSelectShoninUser() {
    let text = $("#selectShoninUser option:selected").text();
    //ダウンロード／ダウンロード履歴レイヤ用に承認ルート名を取得
    $("#textShoninUser").val(text);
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
 * 自動検索時の検索条件を設定。
 */
function asAutoSearchCriteria() {
    // 未承認（新規/更新）
    if (NOT_SHONIN !== null) {
        $(searchForm.notShonin).val([NOT_SHONIN]);
    }
    // 承認担当
    if (RADIO_SHONIN_USER !== null) {
        $(searchForm.radioShoninUser).val([RADIO_SHONIN_USER]);
    }
    // メーカープライベートコード
    if (MAKER_PRIVATE_CODE !== null) {
        $(searchForm.makerPrivateCodeFrom).val(MAKER_PRIVATE_CODE);
    }
    // 共通商品コード
    if (COMMON_SHONIN_CODE !== null) {
        $(searchForm.commonShohinCodeFrom).val(COMMON_SHONIN_CODE);
    }
}

//endregion

//loadMeisai--------------------
//region loadMeisai用の関数（商品情報承認一覧 明細画面）

/**
 * loadMeisaiボタン押下時処理。
 */
function asOnClick_loadMeisai() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //検索実行
    if ($(searchForm.searchType).val() === "0") {
        //商品情報承認タブ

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
        aspit.saveCookie("limit_shonin", $(searchForm.pageLimit).val());
        aspit.saveCookie("notShonin", $("[name=notShonin]:checked").val());
        aspit.saveCookie("radioShoninUser_shonin", $("[name=radioShoninUser]:checked").val());
        aspit.saveCookie("sequence_shonin", $("[name=sequence]:checked").val());

        asLoadMeisaiShonin(aspit.getFormData(searchForm, null, null));
    } else {
        //承認履歴タブ

        //入力検索条件を検証する
        if (!afValidate_loadMeisaiHistory()) {
            return;
        }
        if (isModified_meisaiForm) {
            if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
                return;
            }
        }
        isModified_meisaiForm = false;

        //クッキー値保存
        aspit.saveCookie("limit_history", $(searchForm.pageLimit).val());
        aspit.saveCookie("shoninStatus", $("[name=shoninStatus]:checked").val());
        aspit.saveCookie("radioShoninUser_history", $("[name=radioShoninUser]:checked").val());
        aspit.saveCookie("sequence_history", $("[name=sequence]:checked").val());

        asLoadMeisaiHistory(aspit.getFormData(searchForm, null, null));
    }
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    const makerPrivateCodeMethod = $(searchForm.makerPrivateCodeMethod).filter(":checked").val();
    const $makerPrivateCodeFrom = $(searchForm.makerPrivateCodeFrom);
    const $makerPrivateCodeTo = $(searchForm.makerPrivateCodeTo);
    const commonShohinCodeMethod = $(searchForm.commonShohinCodeMethod).filter(":checked").val();
    const $commonShohinCodeFrom = $(searchForm.commonShohinCodeFrom);
    const $commonShohinCodeTo = $(searchForm.commonShohinCodeTo);
    const $textShohinName = $(searchForm.textShohinName);
    const $textStandard = $(searchForm.textStandard);

    //最終処理ステータス
    if ($("input[name^=shoninWait_]:checked").size() === 0) {
        alert("最終処理ステータスを選択してください");
        return false;
    }
    //メーカープライベートコード
    switch (makerPrivateCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateStringCode($makerPrivateCodeFrom, "メーカープライベートコード", 13)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateStringCode($makerPrivateCodeFrom, "メーカープライベートコード(開始)", 13)) {
                return false;
            }
            if (!aspit.validateStringCode($makerPrivateCodeTo, "メーカープライベートコード(終了)", 13)) {
                return false;
            }
            if (!aspit.validateCompareString($makerPrivateCodeFrom, $makerPrivateCodeTo, "メーカープライベートコード")) {
                return false;
            }
            break;
    }

    //共通商品コード
    switch (commonShohinCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateStringCode($commonShohinCodeFrom, "共通商品コード", 13)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateStringCode($commonShohinCodeFrom, "共通商品コード(開始)", 13)) {
                return false;
            }
            if (!aspit.validateStringCode($commonShohinCodeTo, "共通商品コード(終了)", 13)) {
                return false;
            }
            if (!aspit.validateCompareString($commonShohinCodeFrom, $commonShohinCodeTo, "共通商品コード")) {
                return false;
            }
            break;
    }

    //商品名称
    if (!aspit.validateMaxLength($textShohinName, "商品名称", 50, {
        "trim": true,
        "removeQuote": true,
        "removeComma": true
    })) {
        return false;
    }

    //規格
    if (!aspit.validateMaxLength($textStandard, "規格", 200, {
        "trim": true,
        "removeQuote": true,
        "removeComma": true
    })) {
        return false;
    }

    //日付大小チェック
    if (!aspit.validateCompareDateByPrefix("dateBaseDateFrom", "dateBaseDateTo", "対象期間")) {
        return false;
    } // チェックOK

    //チェックOK
    return true;
}

/**
 * loadMeisaiShonin用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadMeisaiShonin(vObj, vPaginatorName) {

    const xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisai_loadMeisaiShonin()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
        }
        return;
    }

    //検索実行
    asLoadMeisaiShonin(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisai_loadMeisaiShonin() {

    if ($("input[name^=shoninWait_]:checked").size() === 0) {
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
function asLoadMeisaiShonin(vData) {

    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer",
        name: "asLoadMeisaiShonin",
        url: URL_LOAD_MEISAI_SHONIN,
        data: vData,
        success: asLoadMeisaiShonin_success,
        error: asLoadMeisaiShonin_error,
        complete: asLoadMeisaiShonin_complete
    });

}

/**
 * asLoadMeisaiShoninの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function asLoadMeisaiShonin_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisaiShonin").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            //承認ボタンを表示
            $("#actionShonin").removeClass("display-none");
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
 * asLoadMeisaiShoninのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function asLoadMeisaiShonin_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * loadMeisaiShonin用の承認実行処理
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */

function asLoadMeisaiShonin_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 承認実行処理。
 *
 */
function asOnClick_updateCheckbox() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    // 画面上のチェックボックスを確認
    let checkSize = $("#detailTable_loadMeisaiShonin input[type=checkbox]:checked").size();
    // 他ページの設定済み行を確認
    let otherPageStatus = $("#otherPageStatus").val();

    if (checkSize === 0 && otherPageStatus === "0") {
        alert("対象が選択されていません。\n検索結果より、承認する商品を選択してください。\n（複数選択可）");
    } else {
        //確認
        if (confirm("承認します。よろしいですか？")) {
            isModified_meisaiForm = false;

            let nameNameString = "";
            $("#searchForm input[name='makerName[]']").each(function (index) {
                if (index === 0) {
                    nameNameString = $(this).val();
                } else {
                    nameNameString += "、" + $(this).val();
                }
            });

            let xMergeData = [
                {"name": "createDateTime", "value": $("#meisaiForm #createDateTime").val()},
                {"name": "searchType", "value": "0"},
                {"name": "textRequester", "value": $(searchForm.textRequester).val()},
                {"name": "textShoninRoute", "value": $(searchForm.textShoninRoute).val()},
                {"name": "shoninWait_1", "value": $(searchForm.shoninWait_1).val()},
                {"name": "shoninWait_2", "value": $(searchForm.shoninWait_2).val()},
                {"name": "shoninWait_3", "value": $(searchForm.shoninWait_3).val()},
                {"name": "shoninWait_4", "value": $(searchForm.shoninWait_4).val()},
                {"name": "shoninWait_5", "value": $(searchForm.shoninWait_5).val()},
                {"name": "notShonin", "value": $(searchForm.notShonin).filter(":checked").val()},
                {"name": "radioShoninUser", "value": $(searchForm.radioShoninUser).filter(":checked").val()},
                {"name": "textShoninUser", "value": $(searchForm.textShoninUser).val()},
                {"name": "makerPrivateCodeFrom", "value": $(searchForm.makerPrivateCodeFrom).val()},
                {"name": "makerPrivateCodeTo", "value": $(searchForm.makerPrivateCodeTo).val()},
                {"name": "makerPrivateCodeList", "value": $(searchForm.makerPrivateCodeList).val()},
                {"name": "makerPrivateCodeMethod", "value": $(searchForm.makerPrivateCodeMethod).filter(":checked").val()},
                {"name": "commonShohinCodeFrom", "value": $(searchForm.commonShohinCodeFrom).val()},
                {"name": "commonShohinCodeTo", "value": $(searchForm.commonShohinCodeTo).val()},
                {"name": "commonShohinCodeList", "value": $(searchForm.commonShohinCodeList).val()},
                {"name": "commonShohinCodeMethod", "value": $(searchForm.commonShohinCodeMethod).filter(":checked").val()},
                {"name": "textShohinName", "value": $(searchForm.textShohinName).val()},
                {"name": "textStandard", "value": $(searchForm.textStandard).val()},
                {"name": "textShohinName", "value": $(searchForm.textShohinName).val()},
                {"name": "makerName", "value": nameNameString},
                {"name": "dateBaseDateFrom_Y", "value": $(searchForm.dateBaseDateFrom_Y).val()},
                {"name": "dateBaseDateFrom_M", "value": $(searchForm.dateBaseDateFrom_M).val()},
                {"name": "dateBaseDateFrom_D", "value": $(searchForm.dateBaseDateFrom_D).val()},
                {"name": "dateBaseDateTo_Y", "value": $(searchForm.dateBaseDateTo_Y).val()},
                {"name": "dateBaseDateTo_M", "value": $(searchForm.dateBaseDateTo_M).val()},
                {"name": "dateBaseDateTo_D", "value": $(searchForm.dateBaseDateTo_D).val()},
                {"name": "sequence", "value": $(searchForm.sequence).filter(":checked").val()},
            ];

            updateCheckbox(aspit.getFormData(meisaiForm, xMergeData, null));
        }
    }

    return false;
}

/**
 * 承認・チェック処理
 *
 * @param vData 送信フォームデータ
 */
function updateCheckbox(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();

    // Ajax呼び出し
    aspit.ajaxJSON({
        name: "updateCheckbox",
        url: URL_KICK_EXE_SHONIN_AND_CHECK,
        data: vData,
        success: updateCheckbox_success,
        error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        },
        complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 承認・チェックの成功時処理
 *
 */
function updateCheckbox_success(json) {

    //処理成功
    let vMessage;
    let $resultContainer = $("#resultContainer");
    switch (json.resultCode) {
        case CODE_SUCCESSFUL:
            vMessage = "承認が終了しました。";

            //レイヤ表示
            asLoadLayerShoninHistory(aspit.getFormData(null, null, null));
            //承認実行後、レイヤを閉じたとき検索を実行するフラグ
            $("#autoSearchFlag").val("1");

            // 待ち合わせ（初回は10秒）
            setTimeout(function () {
                asWaitShonin(json);
            }, 10000);
            break;
        case CODE_NO_RECORD:
        case CODE_DELETED:
            vMessage = json.resultMessage;
            alert(vMessage);
            break;
        case CODE_DB_ERROR:
            //その他エラー
            vMessage = "データの取得に失敗しました。\n再度実行してください。\n問題が解決しない場合は、お手数ですがアスピットまでお問い合わせください。";
            //明細Div
            $resultContainer.empty().hide();
            asShowMainMessage(vMessage);
            break;
    }
}

/**
 * waitShoninの処理。
 *
 * @param {Object} jsonOfPdf
 * @typedef {Object} jsonOfPdf
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} batchId
 * @property {string} fileName
 */
function asWaitShonin(jsonOfPdf) {
    if (jsonOfPdf.resultCode === CODE_SUCCESSFUL) {
        //待ち合わせ
        let xMergeData = [{"name": "batchId", "value": jsonOfPdf.batchId}, {"name": "shoriId", "value": jsonOfPdf.shoriId}];
        let xData = aspit.getFormData(null, xMergeData, null);
        aspit.ajaxJSON({
            name: "asWaitShonin",
            url: URL_WAIT_SHONIN,
            data: xData,
            success: function (json) { // 正常系処理
                if ($("#layerLevel1Container").css("display") === "block") {
                    if (json.status < 100) {
                        $("#shoriStatusShoninHistory_" + json.shoriId).text("処理中(" + json.status + "%)");
                        //待ち合わせ続行
                        window.setTimeout(function () {
                            //毎秒更新チェック
                            asWaitShonin(jsonOfPdf);
                        }, 1000);
                    } else {
                        asLoadLayerShoninHistory(aspit.getFormData(null, null, null), true);
                    }
                }
            }, error: function () { // Ajaxエラー時処理
                //Ajaxエラー
                asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        });
    } else {
        //エラー
        asShowMainMessage(jsonOfPdf.resultMessage);
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    }
}

//endregion

//loadMeisaiHistory--------------------
//region loadMeisaiHistory用の関数（商品情報承認履歴 明細画面）

//同時実行抑止のための、明細追加可否フラグ
let appendable_loadMeisaiHistory = false;

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisaiHistory() {
    const makerPrivateCodeMethod = $(searchForm.makerPrivateCodeMethod).filter(":checked").val();
    const $makerPrivateCodeFrom = $(searchForm.makerPrivateCodeFrom);
    const $makerPrivateCodeTo = $(searchForm.makerPrivateCodeTo);
    const $makerPrivateCodeList = $(searchForm.makerPrivateCodeList);
    const commonShohinCodeMethod = $(searchForm.commonShohinCodeMethod).filter(":checked").val();
    const $commonShohinCodeFrom = $(searchForm.commonShohinCodeFrom);
    const $commonShohinCodeTo = $(searchForm.commonShohinCodeTo);
    const $commonShohinCodeList = $(searchForm.commonShohinCodeList);
    const $textShohinName = $(searchForm.textShohinName);
    const $textStandard = $(searchForm.textStandard);
    let xArray;

    //メーカープライベートコード
    switch (makerPrivateCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateStringCode($makerPrivateCodeFrom, "メーカープライベートコード", 13)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateStringCode($makerPrivateCodeFrom, "メーカープライベートコード(開始)", 13)) {
                return false;
            }
            if (!aspit.validateStringCode($makerPrivateCodeTo, "メーカープライベートコード(終了)", 13)) {
                return false;
            }
            if (!aspit.validateCompareString($makerPrivateCodeFrom, $makerPrivateCodeTo, "メーカープライベートコード")) {
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.validateStringCode($makerPrivateCodeFrom, "メーカープライベートコード", 13)) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            let makerPrivateCodeList = aspit.zenkakuToHankaku($makerPrivateCodeList.val());
            xArray = makerPrivateCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $makerPrivateCodeList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (let xIdx = 0; xIdx < xArray.length; xIdx++) {
                let xTempValue = aspit.convertByRule(xArray[xIdx]);
                if (xTempValue !== "") {
                    if (!aspit.isValidStringCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "メーカープライベートコード"));
                        aspit.setFocus($makerPrivateCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 13)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "半角13文字"));
                        aspit.setFocus($makerPrivateCodeList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 200) {
                alert("200件まで指定可能です");
                aspit.setFocus($makerPrivateCodeList);
                return false;
            }
            $makerPrivateCodeList.val(xArray.join("\n"));
            break;
    }

    //共通商品コード
    switch (commonShohinCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateStringCode($commonShohinCodeFrom, "共通商品コード", 13)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateStringCode($commonShohinCodeFrom, "共通商品コード(開始)", 13)) {
                return false;
            }
            if (!aspit.validateStringCode($commonShohinCodeTo, "共通商品コード(終了)", 13)) {
                return false;
            }
            if (!aspit.validateCompareString($commonShohinCodeFrom, $commonShohinCodeTo, "共通商品コード")) {
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.validateStringCode($commonShohinCodeFrom, "共通商品コード", 13)) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            let commonShohinCodeList = aspit.zenkakuToHankaku($commonShohinCodeList.val());
            xArray = commonShohinCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $commonShohinCodeList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (let xIdx = 0; xIdx < xArray.length; xIdx++) {
                let xTempValue = aspit.convertByRule(xArray[xIdx]);
                if (xTempValue !== "") {
                    if (!aspit.isValidStringCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "共通商品コード"));
                        aspit.setFocus($commonShohinCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 13)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "半角13文字"));
                        aspit.setFocus($commonShohinCodeList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 200) {
                alert("200件まで指定可能です");
                aspit.setFocus($commonShohinCodeList);
                return false;
            }
            $commonShohinCodeList.val(xArray.join("\n"));
            break;
    }

    //商品名称
    if (!aspit.validateMaxLength($textShohinName, "商品名称", 50, {
        "trim": true,
        "removeQuote": true,
        "removeComma": true
    })) {
        return false;
    }

    //規格
    if (!aspit.validateMaxLength($textStandard, "規格", 200, {
        "trim": true,
        "removeQuote": true,
        "removeComma": true
    })) {
        return false;
    }

    //日付大小チェック
    if (!aspit.validateCompareDateByPrefix("dateBaseDateFrom", "dateBaseDateTo", "対象期間")) {
        return false;
    } // チェックOK

    //チェックOK
    return true;
}

/**
 * loadMeisaiHistory用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadMeisaiHistory(vObj, vPaginatorName) {

    const xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisai_loadMeisaiHistory()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
        }
        return;
    }
    //検索実行
    asLoadMeisaiHistory(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisai_loadMeisaiHistory() {

    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asLoadMeisaiHistory(vData) {

    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //スマートフォン用の明細追加可否フラグを初期化
    appendable_loadMeisaiHistory = false;
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer",
        name: "asLoadMeisaiHistory",
        url: URL_LOAD_MEISAI_HISTORY,
        data: vData,
        success: asLoadMeisaiHistory_success,
        error: asLoadMeisaiHistory_error,
        complete: asLoadMeisaiHistory_complete
    });
}

/**
 * asLoadMeisaiHistoryの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function asLoadMeisaiHistory_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisaiHistory").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            //スマートフォン用の明細追加可否フラグを立てる
            appendable_loadMeisaiHistory = true;
            //承認ボタンを非表示
            $("#actionShonin").addClass("display-none");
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
 * asLoadMeisaiHistoryのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function asLoadMeisaiHistory_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * asLoadMeisaiHistoryの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function asLoadMeisaiHistory_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region kickExeDownload用の関数（ダウンロード開始処理）

/**
 * kickExeDownloadボタン押下時処理。
 */
function asOnClick_kickExeDownload() {
    //入力内容を検証する
    if (!afValidate_kickExeDownload()) {
        return;
    }

    //ダウンロード用Exe起動処理要求
    asKickExeDownload(aspit.getFormData(searchForm, null, null));
}

/**
 * ダウンロード用の条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_kickExeDownload() {
    if (!afValidate_loadMeisai()) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * ダウンロード用Exe起動処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asKickExeDownload(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asKickExeDownload", url: URL_KICK_EXE_DOWNLOAD, data: vData, success: json => { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //履歴レイヤを表示
                asLoadLayerDownloadHistory(aspit.getFormData(null, null, null), "download", true);
                // 待ち合わせ（初回は10秒）
                setTimeout(() => {
                    asWaitDownload(json);
                }, 10000);
            } else {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }, error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region waitDownload用の関数（ダウンロード待ち合わせ処理）

/**
 * waitDownloadの処理。
 *
 * ※このサンプルはkickExeDownloadが定義されていない場合、呼び出されません。
 *
 * @param {Object} jsonOfWaiting
 * @typedef {Object} jsonOfWaiting
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} shoriId
 * @property {string} batchId
 */
function asWaitDownload(jsonOfWaiting) {
    //待ち合わせ
    const xMergeData = [{"name": "shoriId", "value": jsonOfWaiting.shoriId}, {"name": "batchId", "value": jsonOfWaiting.batchId}];
    const xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "asWaitDownload", url: URL_WAIT_DOWNLOAD, data: xData, success: json => { // 正常系処理
            if ($("#layerLevel1Container").css("display") === "block") {
                if (json.status < 100) {
                    if (json.status > 0) {
                        $("#shoriStatusDownload_" + jsonOfWaiting.shoriId).text("処理中(" + json.status + "/5)");
                    }
                    //毎秒更新チェック
                    setTimeout(() => {
                        asWaitDownload(jsonOfWaiting);
                    }, 1000);
                } else {
                    //履歴レイヤを表示
                    let open = $("#tabArea_loadLayerDownloadHistory div.criteria-tab-item-on").data("tabType");
                    asLoadLayerDownloadHistory(aspit.getFormData(null, null, null), open, false);
                }
            }
        }, error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadLayerPostMail用の関数（承認依頼メール送信レイヤ）
/**
 * loadLayerPostMailボタン押下時処理。
 */
function asOnClick_loadLayerPostMail() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //確認メッセージ表示
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    let xMergeData = [{
        "name": "resultMessage",
        "value": ""
    }];

    //レイヤ表示
    asLoadLayerPostMail(aspit.getFormData(null, xMergeData, null));
}

/**
 * 承認実行履歴レイヤ表示処理。
 *
 * @param {object} vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asLoadLayerPostMail(vData) {
    let xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container",
        name: "asLoadLayerPostMail",
        url: URL_LOAD_LAYER_POST_MAIL,
        data: vData, success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
        }, error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 承認実行処理。
 *
 */
function asOnClick_postMail() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    // 画面上のチェックボックスを確認
    let checkSize = $("#detailTable_loadLayerPostMail input[type=checkbox]:checked").size();

    if (checkSize === 0) {
        alert("対象が選択されていません。\n検索結果より、承認依頼メールを送信するを対象を選択してください。\n（複数選択可）");
    } else {
        //確認
        if (confirm("送信します。よろしいですか？")) {
            isModified_meisaiForm = false;

            asInsertMailRecords(aspit.getFormData(meisaiForm, null, null));
        }
    }

    return false;
}

/**
 * 承認・チェック処理
 *
 * @param vData 送信フォームデータ
 */
function asInsertMailRecords(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();

    let resultMessage = "";

    // Ajax呼び出し
    aspit.ajaxJSON({
        name: "postMail",
        url: URL_INSERT_MAIL,
        data: vData,
        success: function () {
            resultMessage = "承認依頼メール送信が完了しました。\n※実際にメールが送信されるまでには、多少時間がかかります。";
        },
        error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            resultMessage = "承認依頼メール送信でエラーが発生しました。";
        },
        complete: function () { // 共通後処理
            //明細再表示
            let xMergeData = [{
                "name": "resultMessage",
                "value": resultMessage
            }];
            asLoadLayerPostMail(aspit.getFormData(meisaiForm, xMergeData, null));

            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 全選択、全解除ボタンクリック時
 *
 * @param bool 全選択=true、全解除=false
 */
function asOnClick_selectAllMail(bool) {
    let $targetCheckbox = $("input[name='check[]']");
    $targetCheckbox.prop("checked", bool);
}

//endregion

//region loadLayerDownloadHistory用の関数（ダウンロード履歴レイヤ）

/**
 * loadLayerDownloadHistoryボタン押下時処理。
 */
function asOnClick_loadLayerDownloadHistory() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //確認メッセージ表示
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //レイヤ表示
    asLoadLayerDownloadHistory(aspit.getFormData(null, null, null));
}

/**
 * 履歴レイヤ表示処理。
 *
 * @param {object} vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {string} open         初期表示タブ
 * @param {bool}   isProcessing 処理中フラグ
 */
function asLoadLayerDownloadHistory(vData, open, isProcessing) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container", name: "asLoadLayerDownloadHistory", url: URL_LOAD_LAYER_DOWNLOAD_HISTORY, data: vData, success: () => {
            const resultCode = $("#resultCode_loadLayerDownloadHistory").val() - 0;
            initialize_loadLayerDownloadHistory(resultCode, open, isProcessing);
        }, error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 履歴レイヤの初期化処理。
 *
 * @param {numeric} resultCode   結果コード
 * @param {string}  open         初期表示タブ
 * @param {bool}    isProcessing 処理中フラグ
 */
function initialize_loadLayerDownloadHistory(resultCode, open, isProcessing) {
    const xLayerLevel = 1;
    switch (resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
            const xExistsProcessing = $("#existsProcessing_loadLayerDownloadHistory").val();

            //レイヤを初期化して表示
            const $progressMessage = $("#progressMessage_loadLayerDownloadHistory");
            if (isProcessing) {
                $progressMessage.html(aspit.lfToBr("この画面を閉じても処理は継続されます。\n" + "条件によっては処理に時間がかかりますので、「閉じる」を押してしばらくしてから履歴画面から状況をご確認ください。"));
                $progressMessage.removeClass("display-none");
            } else {
                $progressMessage.empty().addClass("display-none");
            }
            aspit.openLayer(xLayerLevel);

            // 処理中データが存在する場合１分毎に再表示
            if (xExistsProcessing) {
                const openTimestamp = $("#openTimestamp_loadLayerDownloadHistory").val();
                setTimeout((vTimeStamp => () => {
                    // 出力履歴レイヤを表示し続けているとき（TimeStampが履歴レイヤ初期化時から更新されていない時）
                    if ($("#layerLevel1Container").css("display") === "block" && vTimeStamp === $("#openTimestamp_loadLayerDownloadHistory").val()) {
                        const open = $("#tabArea_loadLayerDownloadHistory div.criteria-tab-item-on").data("tabType");
                        const progress = !$("#progressMessage_loadLayerDownloadHistory").hasClass("display-none");
                        asLoadLayerDownloadHistory(aspit.getFormData(null, null, null), open, progress);
                    }
                })(openTimestamp), 60000);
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
 * @param {object} obj 押下された"検索設定参照"の<span>オブジェクト
 */
function asOnClick_loadLayerDownloadHistory_detailLink(obj) {
    const $targetRow = $(obj).parents("tr").next();
    if ($targetRow.hasClass("display-none")) {
        $targetRow.removeClass("display-none");
    } else {
        $targetRow.addClass("display-none");
    }
}

//endregion

//region downloadCsv用の関数（指定ファイルのダウンロード）
/**
 * downloadCsvの処理。
 *
 * ファイルダウンロード処理。
 *
 * @param {object} vObj クリックされた対象のspanオブジェクト
 */
function asDownloadFile(vObj) {
    let $targetTd = $(vObj).parent();
    downloadFileForm.sourceType.value = $targetTd.find(".sourceType").val();
    downloadFileForm.shoriId.value = $targetTd.find(".shoriId").val();
    downloadFileForm.submit();
}

//endregion

//region loadLayerShoninHistory用の関数（承認実行履歴レイヤ）

/**
 * loadLayerShoninHistoryボタン押下時処理。
 */
function asOnClick_loadLayerShoninHistory() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    asLoadLayerShoninHistory(aspit.getFormData(null, null, null));
}

/**
 * 承認実行履歴レイヤ表示処理。
 *
 * @param {object} vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asLoadLayerShoninHistory(vData) {
    let xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container",
        name: "asLoadLayerShoninHistory",
        url: URL_LOAD_LAYER_SHONIN_HISTORY,
        data: vData, success: function () {
            let resultCode = $("#resultCode_loadLayerShoninHistory").val() - 0;
            if (resultCode === CODE_SUCCESSFUL) {
                //正常
                openTimestamp = $("#openTimestamp_loadLayerShoninHistory").val();
                let xExistsProcessing = $("#existsProcessing_loadLayerShoninHistory").val();

                // 処理中データが存在するとき再表示
                if (xExistsProcessing) {
                    setTimeout(function () {
                        // 出力履歴レイヤを表示し続けているとき
                        if ($("#layerLevel1Container").css("display") === "block" && openTimestamp === $("#openTimestamp_loadLayerShoninHistory").val()) {
                            asLoadLayerShoninHistory(aspit.getFormData(null, null, null));
                        }
                    }, 60000);
                }
            }
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
        }, error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 履歴レイヤの詳細表示切り替え処理。
 *
 * @param {object} obj 押下された"検索設定参照"の<span>オブジェクト
 */
function asOnClick_loadLayerShoninHistory_detailLink(obj) {
    const $targetRow = $(obj).parents("tr").next();
    if ($targetRow.hasClass("display-none")) {
        $targetRow.removeClass("display-none");
    } else {
        $targetRow.addClass("display-none");
    }
}

//endregion
