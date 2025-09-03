/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global layerForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_MEISAI_HISTORY: false */
/*global URL_LOAD_MEISAI_ITEM: false */
/*global URL_KICK_EXE_SHONIN_AND_CHECK: false */
/*global URL_KICK_EXE_DOWNLOAD: false */
/*global URL_LOAD_LAYER_SHONIN_HISTORY: false */
/*global URL_LOAD_LAYER_DOWNLOAD_HISTORY: false */
/*global URL_WAIT_DOWNLOAD: false */
/*global URL_WAIT_SHONIN: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global SEARCH_RESULT_LIMIT: false */
/*global openTmf430Form: false */
/*global popupFormFmf020Kigyo: false */
/*global popupFormFmf020GM: false */
/*global FC_MODE: false */


/**
 * 「食材承認一覧」画面用JavaScriptファイル
 *
 * @version Rev 18.11.26 No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version Rev 18.11.26 No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version Rev 23.12.4  V2A9-98  食の安心情報サービスリニューアル（ｓ-1162） by 村山
 * @version Rev 24.7.10  V2A9-856 iOS17・Android13対応（s-1248）by 高栁
 * @version Rev 25.5.13  V2A9-1105 スマートフォン・タブレット端末のAndroid14対応（s-1366）by 川﨑
 * @version Rev 25.8.7 V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 高柳
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} shokuzaiCodeFrom
 * @property {Object} shokuzaiCodeTo
 * @property {Object} shokuzaiCodeList
 * @property {Object} shokuzaiCodeMethod
 * @property {Object} pageLimit
 * @property {Object} status
 * @property {Object} onlyEndDateUpdate
 * @property {Object} expectEndDateUpdate
 * @property {Object} statusHistory
 * @property {Object} isYet
 * @property {Object} isAlready
 * @property {Object} isShoninAndNotChecked
 * @property {Object} isShonin
 * @property {Object} isRemand
 * @property {Object} isReject
 * @property {Object} isShoninAndChecked
 * @property {Object} notShonin
 * @property {Object} onlyEndDateUpdate
 * @property {Object} expectEndDateUpdate
 * @property {Object} radioShoninUser
 * @property {Object} selectShoninUser
 * @property {Object} shokuzaiNameCondition
 * @property {Object} sequence
 * @property {Object} sequenceHistory
 *
 *
 * @typedef {Object} openTmf430Form
 * @property {Object} hidKigyoShokuzaiCd
 * @property {Object} hidShiiresakiCd
 * @property {Object} hidGyoshaShokuzaiCd
 * @property {Object} hidShokuzaiId
 *
 * @typedef {Object} popupFormFmf020Kigyo
 * @typedef {Object} popupFormFmf020GM
 * @property {Object} mode
 * @property {Object} kigyoCode
 * @property {Object} gyoshaCode
 * @property {Object} makerCode
 * @property {Object} makerPrivateCode
 * @property {Object} commonShohinCode
 * @property {Object} itfCode
 * @property {Object} hideQualityFlg
 * @property {Object} hidePriceFlg
 *
 */

//DateObj
let dateBaseDateFrom;
let dateBaseDateTo;
//編集フラグ
let isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
let dfd_kigyo;
let dfd_shiiresaki;
let dfd_daibunrui;
let dfd_chubunrui;
let dfd_shoninRoute;
// レイヤを開いた時刻
let openTimestamp;
//明細セレクトボックス用
let meisai_dfd_daibunrui = [];
let meisai_dfd_chubunrui = [];
// ポップアップウィンドウ
let windowTmf430;
let windowFmf020;
//FCモード定数
let FC_SVR = 3;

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
    var clickEvent = "click";

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on(clickEvent, ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);

        switch (this.id) {
            case "commandDownload":
                //ダウンロード
                asOnClick_kickExeDownload();
                break;
            case "commandLayerDownloadHistory":
                //ダウンロード履歴
                asOnClick_loadLayerDownloadHistory();
                break;
            case "commandLayerShoninHistory":
                //承認実行履歴
                asOnClick_loadLayerShoninHistory();
                break;
            case "commandConfirm":
                //空番・重複確認
                asOnClick_loadKigyoShokuzaiExistsCheck();
                break;
            case "commandShowCriteria":
                //条件表示（コマンドリスト）
                showSearchBlock();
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
            case "selectAllStatus":
                //全選択
                selectAllStatus();
                break;
            case "releaseAllStatus":
                //全解除
                releaseAllStatus();
                break;
            case "noSelectDateBaseDate":
                //開始日の指定なし
                clearDateBaseDate();
                break;
            case "img_dateBaseDateFrom_calender":
                //対象期間（抽出条件コンテンツ・カレンダー）
                dateBaseDateFrom.openCalendar();
                break;
            case "img_dateBaseDateTo_calender":
                //対象期間（抽出条件コンテンツ・カレンダー）
                dateBaseDateTo.openCalendar();
                break;
            case "openConditionDetail":
                //詳細条件を開く（スマートフォン用）
                openConditionDetailForSmartphone();
                break;
            case "actionSearch":
                //検索実行
                asOnClick_loadMeisai();
                break;
            case "loadMeisai_first":
            case "loadMeisai_bottom_first":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "first");
                break;
            case "loadMeisai_prev":
            case "loadMeisai_bottom_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "prev");
                break;
            case "loadMeisai_next":
            case "loadMeisai_bottom_next":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "next");
                break;
            case "loadMeisai_last":
            case "loadMeisai_bottom_last":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "last");
                break;
            case "loadMeisai_toggleOn":
            case "loadMeisai_bottom_toggleOn":
            //ページ内全選択（明細部）
            case "actionSelectAll":
            case "actionSelectAll_footer":
                //全選択（明細部スマートフォン版）
                checkboxToggle("on");
                break;
            case "loadMeisai_toggleOff":
            case "loadMeisai_bottom_toggleOff":
            //ページ内全選択解除（明細部）
            case "actionReleaseAll":
            case "actionReleaseAll_footer":
                //全選択解除（明細部スマートフォン版）
                checkboxToggle("off");
                break;
            case "loadMeisaiHistory_first":
            case "loadMeisaiHistory_bottom_first":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisaiHistory(this, "first");
                break;
            case "loadMeisaiHistory_prev":
            case "loadMeisaiHistory_bottom_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisaiHistory(this, "prev");
                break;
            case "loadMeisaiHistory_next":
            case "loadMeisaiHistory_bottom_next":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisaiHistory(this, "next");
                break;
            case "loadMeisaiHistory_last":
            case "loadMeisaiHistory_bottom_last":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisaiHistory(this, "last");
                break;
            case "loadMeisaiHistory_toggleOn":
            case "loadMeisaiHistory_bottom_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.check").prop("checked", true);
                break;
            case "loadMeisaiHistory_toggleOff":
            case "loadMeisaiHistory_bottom_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.check").prop("checked", false);
                break;
            case "actionShonin":
            case "actionShonin_footer":
                //承認（明細部）
                asOnClick_updateCheckbox("shonin");
                break;
            case "actionShoninAll":
            case "actionShoninAll_footer":
                //一括承認（明細部）
                asOnClick_updateCheckbox("shoninAll");
                break;
            case "actionCheck":
            case "actionCheck_footer":
                //チェック（明細部）
                asOnClick_updateCheckbox("check");
                break;
            case "actionCheckAll":
            case "actionCheckAll_footer":
                //一括チェック（明細部）
                asOnClick_updateCheckbox("checkAll");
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
    //食材承認ルート
    const shoninRouteCriteriaFactory = function () {
        const $kigyo = $("#kigyo");
        return {
            "kigyoCode": FC_MODE === FC_SVR ? $kigyo.val() : "0",
        };
    };
    if ($("#selectShoninUser").length) {
        dfd_shoninRoute = aspit.createSelectboxDeferred("shonintanto", "#selectShoninUser", "code", "name", shoninRouteCriteriaFactory, "0", false, undefined, undefined, true);
    } else {
        dfd_shoninRoute = aspit.createDummyDeferred();
    }

    //企業
    const kigyoCriteriaFactory = function () {
        return {};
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
            "fixOnly": (FC_MODE === FC_SVR && $kigyo.val() === "0")
        };
    };
    dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresaki", "#shiiresaki", "code", "name", shiiresakiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての仕入先"
    }]);
    //食材大分類
    const daibunruiCriteriaFactory = function () {
        const $kigyo = $("#kigyo");
        return {
            "kigyoCode": FC_MODE === FC_SVR ? $kigyo.val() : "0",
            "fixOnly": (FC_MODE === FC_SVR && $kigyo.val() === "0")
        };
    };
    dfd_daibunrui = aspit.createSelectboxDeferred("daibunrui", "#daibunrui", "code", "name", daibunruiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての大分類"
    }]);
    //食材中分類
    const chubunruiCriteriaFactory = function () {
        const $kigyo = $("#kigyo");
        const $daibunrui = $("#daibunrui");
        return {
            "kigyoCode": FC_MODE === FC_SVR ? $kigyo.val() : "0",
            "daibunruiCode": $daibunrui.val(),
            "fixOnly": ($daibunrui.val() === "0"),
        };
    };
    if ($("#chubunrui").length) {
        dfd_chubunrui = aspit.createSelectboxDeferred("chubunrui", "#chubunrui", "code", "name", chubunruiCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての中分類"
        }]);
    } else {
        dfd_chubunrui = aspit.createDummyDeferred();
    }

    /*--------------------
     * セレクトボックス連動設定
     */
    $(document).on("change", "#kigyo", function () {
        //処理待ち画像表示
        aspit.openLoadingWait();
        dfd_shoninRoute()
            .then(asOnChangeKigyoSelectBox)
            .then(dfd_shiiresaki)
            .then(dfd_daibunrui)
            .then(dfd_chubunrui)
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
    // //大分類
    aspit.addSearchLayer("daibunrui", "#daibunruiLabel", 1, "#daibunrui", "code", "name", daibunruiCriteriaFactory);
    // //中分類
    aspit.addSearchLayer("chubunrui", "#chubunruiLabel", 1, "#chubunrui", "code", "name", chubunruiCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：対象期間開始日
    $(document).on("change", "#dateBaseDateFrom_Y, #dateBaseDateFrom_M, #dateBaseDateFrom_D", dateBaseDateFrom.setWeekName);
    //検索フォーム：対象期間最終日
    $(document).on("change", "#dateBaseDateTo_Y, #dateBaseDateTo_M, #dateBaseDateTo_D", dateBaseDateTo.setWeekName);
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=shokuzaiCodeMethod]", asChangeShokuzaiCodeMethod);
    //タブ切り替え
    $(document).on("click", ".criteria-tab-item-off", function () {
        asOnClickTab(this);
    });

    // [ステータス：ラジオボタン]：取扱終了日チェックボックス表示切り替え
    $(document).on("change", "input[name=status]", asOnClickStatusRadioButton);

    // [未承認（新規／更新）]：取扱終了日チェックボックス表示切り替え
    $(document).on("change", "input[name=notShonin]", asOnClickNotShoninRadioButton);

    // 食材承認担当の「【承認担当】が担当する食材のみ」セレクトボックスを操作したときは、同じ項目のラジオボタンにチェックが入るようにする
    $(document).on("change", "#selectShoninUser", function () {
        $("#radioShoninUser-2").prop("checked", true);
    });


    /*--------------------
     * 明細部（承認一覧）イベント割り当て
     */
    //明細部（承認一覧）：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", function () {
        //明細上部から明細下部へセレクトボックスの値を同期
        $("#loadMeisai_bottom_page").val($("#loadMeisai_page").val());
        $("#loadMeisai_bottom_limit").val($("#loadMeisai_limit").val());
        //遷移開始
        asStartPagination_loadMeisai(this, this.name);
    });
    $(document).on("change", "#loadMeisai_bottom_page, #loadMeisai_bottom_limit", function () {
        //明細下部から明細上部へセレクトボックスの値を同期
        $("#loadMeisai_page").val($("#loadMeisai_bottom_page").val());
        $("#loadMeisai_limit").val($("#loadMeisai_bottom_limit").val());
        //遷移開始
        asStartPagination_loadMeisai(this, this.name);
    });

    //明細部（承認一覧）：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit, #loadMeisai_bottom_page, #loadMeisai_bottom_limit", function () {
        this.prevValue = this.value;
    });

    //明細部（承認一覧）：選択した大分類に応じて、中分類を変更する
    $(document).on("change", "[id^=daibunrui_]", function () {
        var num = $(this).parents("tr").prev("tr").find("[name=key]").val();
        meisai_dfd_chubunrui[num]();
    });

    //明細部（承認一覧）：項目を変更した行処理対象とする
    $(document).on("change", "[id^=shokuzaiCode_]", function () {
        var num = $(this).attr("id").replace("shokuzaiCode_", "");
        onCheckbox(num);
    });
    $(document).on("change", "[id^=daibunrui_]", function () {
        var num = $(this).attr("id").replace("daibunrui_", "");
        onCheckbox(num);
    });
    $(document).on("change", "[id^=chubunrui_]", function () {
        var num = $(this).attr("id").replace("chubunrui_", "");
        onCheckbox(num);
    });

    //明細部（承認一覧）：対象食材について、食材承認画面をポップアップ表示する※SVRかつ企業食材名以外
    $(document).on("click", ".shokuzai-link", function () {
        openWindowTmf430(this, false);
    });
    //明細部（承認一覧）：対象食材について、食材承認画面をポップアップ表示する※SVRかつ企業食材名
    $(document).on("click", ".shokuzai-link-next-row", function () {
        openWindowTmf430(this, true);
    });
    //明細部：対象食材について、食の安心情報をポップアップ表示する
    $(document).on("click", ".fdb-link", function () {
        openWindowFmf020(this);
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input.check", function () {
        isModified_meisaiForm = true;
    });


    /*--------------------
     * 明細部（承認履歴）イベント割り当て
     */
    //明細部（承認履歴）：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisaiHistory_page, #loadMeisaiHistory_limit", function () {
        //明細上部から明細下部へセレクトボックスの値を同期
        $("#loadMeisaiHistory_bottom_page").val($("#loadMeisaiHistory_page").val());
        $("#loadMeisaiHistory_bottom_limit").val($("#loadMeisaiHistory_limit").val());
        //遷移開始
        asStartPagination_loadMeisaiHistory(this, this.name);
    });
    $(document).on("change", "#loadMeisaiHistory_bottom_page, #loadMeisaiHistory_bottom_limit", function () {
        //明細下部から明細上部へセレクトボックスの値を同期
        $("#loadMeisaiHistory_page").val($("#loadMeisaiHistory_bottom_page").val());
        $("#loadMeisaiHistory_limit").val($("#loadMeisaiHistory_bottom_limit").val());
        //遷移開始
        asStartPagination_loadMeisaiHistory(this, this.name);
    });

    //明細部（承認履歴）：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisaiHistory_page, #loadMeisaiHistory_limit, #loadMeisaiHistory_bottom_page, #loadMeisaiHistory_bottom_limit", function () {
        this.prevValue = this.value;
    });


    if (aspit.isSmartphone()) {
        /*--------------------
         * スマートフォン用：イベント割り当て
         */
        //スマートフォン用：詳細の開閉
        $(document).on(clickEvent, ".smartphone-header-row", function () {
            showDetail_row($(this));
        });

        //スマートフォン用：スクロール時の処理
        $(document).scroll(function () {
            var $Obj = $("body");
            scroll_buttonArea_footer_show();
            scroll_loadMeisaiItem($Obj);
        });
    }

    /*--------------------
     * 履歴レイヤーイベント割り当て
     */
    $(document).on(clickEvent, ".show-detail", function () {
        showDetail_layer($(this));
    });

    $(document).on(clickEvent, ".download-file", function () {
        asDownloadFile(this);
    });

    /*--------------------
     * リサイズイベント
     */
    (function () {
        var timer = 0;
        window.onresize = function () {
            if (timer > 0) {
                clearTimeout(timer);
            }
            timer = setTimeout(function () {
                if (!aspit.isSmartphone()) {
                    if ($("#detailTable_loadMeisai").length || $("#detailTable_loadMeisaiHistory").length) {
                        FixedMidashi.create();
                    }
                }
            }, 200);
        };
    }());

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
    asLoadCookie();
    //表示制御
    asToggleSearchBlock(true);
    asChangeShokuzaiCodeMethod();
    dateBaseDateFrom.setWeekName();
    dateBaseDateTo.setWeekName();
    asOnClickStatusRadioButton();
    asOnClickNotShoninRadioButton();
    if (!vResetFlg) {
        //コマンドボタンの表示制御
        if (aspit.isPc()) {
            $("#commandDownload, #commandLayerDownloadHistory, #commandLayerShoninHistory, #commandConfirm").removeClass("display-none");
        } else {
            $("#commandLayerShoninHistory, #commandConfirm").removeClass("display-none");
        }
        $("#commandShowCriteria").addClass("display-none");

    }
    //タブ表示の初期化
    asInitializeTabAndItem();
    //セレクトボックス初期化処理
    $("#kigyo,#selectShoninUser,#shiiresaki, #daibunrui, #chubunrui").empty();
    //セレクトボックス初期化処理
    //仕入先初期化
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "食材承認一覧"))) {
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
    var $autoSearchFlag = $("#autoSearchFlag");
    if ($autoSearchFlag.val() === "1") {
        //検索実行
        asOnClick_loadMeisai();
        $autoSearchFlag.val("");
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
    if (aspit.isSmartphone()) {
        //条件表示ボタン表示
        $("#commandShowCriteria").removeClass("display-none");
        //検索条件を非表示化
        aspit.toggleSearchBlock(vFlg);
    } else {
        aspit.toggleSearchBlock(vFlg);
        if ($("#detailTable_loadMeisai").length || $("#detailTable_loadMeisaiHistory").length) {
            FixedMidashi.create();
        }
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
 * 全選択ボタン
 */
function selectAllStatus() {
    $("#selectAllStatus").parent("td").find("input[type=checkbox]").prop("checked", true);
}

/**
 * 全解除ボタン
 */
function releaseAllStatus() {
    $("#selectAllStatus").parent("td").find("input[type=checkbox]").prop("checked", false);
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
 * タブ切り替え
 *
 * @param obj クリックしたタブのオブジェクト
 */
function asOnClickTab(obj) {
    var $shoninObjects = $(".title-list, .itemShokuzaiShonin");
    var $historyObjects = $(".title-history, .itemShoninHistory");
    var $criteriaArea = $(".criteria-tab-area");
    var $searchType = $("#searchType");
    $criteriaArea.find(".criteria-tab-content").addClass("display-none");
    $criteriaArea.find(".criteria-tab-item-on").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $(obj).addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
    switch (obj.id) {
        case "criteriaTab_shokuzaiShonin":
            $shoninObjects.removeClass("display-none");
            $historyObjects.addClass("display-none");
            $searchType.val("0");
            break;
        case "criteriaTab_shoninHistory":
            $shoninObjects.addClass("display-none");
            $historyObjects.removeClass("display-none");
            $searchType.val("1");
            break;
    }
}

/**
 * タブとアイテムの初期表示
 */
function asInitializeTabAndItem() {
    var $criteriaTab_shokuzaiShonin = $("#criteriaTab_shokuzaiShonin");
    var $criteriaTab_shoninHistory = $("#criteriaTab_shoninHistory");
    var $itemShokuzaiShonin = $(".itemShokuzaiShonin");
    var $itemShoninHistory = $(".itemShoninHistory");
    var $searchType = $("#searchType");
    switch ($searchType.val()) {
        case "0":
            $criteriaTab_shokuzaiShonin.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_shoninHistory.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $itemShokuzaiShonin.removeClass("display-none");
            $itemShoninHistory.addClass("display-none");
            $searchType.val("0");
            break;
        case "1":
            $criteriaTab_shokuzaiShonin.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_shoninHistory.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $itemShoninHistory.removeClass("display-none");
            $itemShokuzaiShonin.addClass("display-none");
            $searchType.val("1");
            break;
    }
}

/**
 * ステータス：ラジオボタンの取扱終了日チェックボックスの表示切替処理
 */
function asOnClickStatusRadioButton() {
    var xStatusId = $("input[name=status]:checked").val();
    var $onlyEndDateUpdateLabel = $("#onlyEndDateUpdateLabel");
    var $expectEndDateUpdateLabel = $("#expectEndDateUpdateLabel");
    switch (xStatusId) {
        case "0":
        case "1":
        case "4":
        case "5":
        case "6":
        case "7":
            $onlyEndDateUpdateLabel.hide();
            $expectEndDateUpdateLabel.hide();
            break;
        case "2":
        case "3":
            $onlyEndDateUpdateLabel.show();
            $expectEndDateUpdateLabel.show();
            break;
    }
}

/**
 * 未承認（新規／更新）の取扱終了日チェックボックスの表示切替処理
 */
function asOnClickNotShoninRadioButton() {
    var xNotShoninId = $("input[name=notShonin]:checked").val();
    var $onlyEndDateUpdateLabel = $("#onlyEndDateUpdateLabel");
    var $expectEndDateUpdateLabel = $("#expectEndDateUpdateLabel");
    switch (xNotShoninId) {
        case "1":
            $onlyEndDateUpdateLabel.hide();
            $expectEndDateUpdateLabel.hide();
            break;
        case "0":
        case "2":
            $onlyEndDateUpdateLabel.show();
            $expectEndDateUpdateLabel.show();
            break;
    }
}

/**
 * 企業セレクトボックス変更時の処理(SVRログオン時のみ)
 */
function asOnChangeKigyoSelectBox() {
    if (FC_MODE !== FC_SVR) {
        return;
    }
    let $svrSelectShoninUser = $("#svrSelectShoninUser");
    let $isSelectEmpty = $("#selectShoninUser option").length;
    if ($("#kigyo").val() === "0" || $isSelectEmpty === 0) {
        $svrSelectShoninUser.hide();
        $("#radioShoninUser-0").prop("checked", true);
    } else {
        $svrSelectShoninUser.show();
    }
}


//endregion

//region 共通で利用する関数

/**
 * loadMeisaiボタン押下時処理。
 */
function asOnClick_loadMeisai() {
    //検索実行：食材承認 or 承認履歴 の判断
    var xIsShonin = false;
    if ($("#searchType").val() === "0" || aspit.isSmartphone()) {
        // スマートフォン版は食材承認のみ
        xIsShonin = true;
    }

    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!afValidate_loadMeisai(xIsShonin)) {
        return;
    }

    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //クッキー値保存
    asSaveCookie();

    //名称などの埋め込み
    asSetNameValues();
    //検索実行
    if (xIsShonin) {
        //食材承認一覧の検索処理
        as_loadMeisai(aspit.getFormData(searchForm, null, null));
    } else {
        //食材承認履歴の検索処理
        as_loadMeisaiHistory(aspit.getFormData(searchForm, null, null));
    }

}

/**
 * 入力検索条件を検証する。
 *
 * @param   vIsShonin 食材承認検索の場合true
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai(vIsShonin) {
    if (vIsShonin) {
        //ステータス（2段階用）チェックボックス
        var $existShoninRoute2StepCheckbox = $("#existShoninRoute2StepCheckbox");
        if ($existShoninRoute2StepCheckbox.length) {
            if ($existShoninRoute2StepCheckbox.find(":checked").length < 1) {
                alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "ステータス"));
                aspit.setFocus($("input[name=isYet]"));
                return false;
            }
        }
    }

    // 仕入先の必須チェック
    var $shiiresaki = $("#shiiresaki");
    if ($shiiresaki.find("option:selected").length < 1) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "仕入先"));
        aspit.setFocus($shiiresaki);
        return false;
    }

    //コード：コードチェック(最大8桁)・大小比較チェック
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
            if (!aspit.validateStringCode($shokuzaiCodeFrom, "企業食材コードの左の項目", 13)) {
                return false;
            }
            if (!aspit.validateStringCode($shokuzaiCodeTo, "企業食材コードの右の項目", 13)) {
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
            for (var xIdx = 0; xIdx < xArray.length; xIdx++) {
                var xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidStringCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "企業食材コード"));
                        aspit.setFocus($shokuzaiCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 13)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "企業食材コード", "13字数"));
                        aspit.setFocus($shokuzaiCodeList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 100) {
                alert("企業食材コードは100件まで指定可能です");
                aspit.setFocus($shokuzaiCodeList);
                return false;
            }
            $shokuzaiCodeList.val(xArray.join("\n"));
            break;
    }
    //企業食材名称の文字数チェック
    var $shokuzaiName = $("#shokuzaiName");
    if (!aspit.validateMaxLength($shokuzaiName, "企業食材名称", 80)) {
        return false;
    }
    // 範囲指定
    if (!aspit.validateDateByPrefix("dateBaseDateFrom", "対象期間(開始日)", false, false)) {
        return false;
    }
    if (!aspit.validateDateByPrefix("dateBaseDateTo", "対象期間(終了日)", false, false)) {
        return false;
    }
    if (!aspit.validateCompareDateByPrefix("dateBaseDateFrom", "dateBaseDateTo", "対象期間")) {
        // 対象期間の日付の範囲指定が誤っています。
        return false;
    }

    //チェックOK
    return true;
}

/**
 * クッキー値保存
 *
 */
function asSaveCookie() {
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    var $isYet = $(searchForm.isYet);
    var $isAlready = $(searchForm.isAlready);
    var $isShoninAndNotChecked = $(searchForm.isShoninAndNotChecked);
    var $isShonin = $(searchForm.isShonin);
    var $isRemand = $(searchForm.isRemand);
    var $isReject = $(searchForm.isReject);
    var $isShoninAndChecked = $(searchForm.isShoninAndChecked);
    if ($isYet.length) {
        aspit.saveCookie("isYet", !!$isYet.filter(":checked").val());
    }
    if ($isAlready.length) {
        aspit.saveCookie("isAlready", !!$isAlready.filter(":checked").val());
    }
    if ($isShoninAndNotChecked.length) {
        aspit.saveCookie("isShoninAndNotChecked", !!$isShoninAndNotChecked.filter(":checked").val());
    }
    if ($isShonin.length) {
        aspit.saveCookie("isShonin", !!$isShonin.filter(":checked").val());
    }
    if ($isRemand.length) {
        aspit.saveCookie("isRemand", !!$isRemand.filter(":checked").val());
    }
    if ($isReject.length) {
        aspit.saveCookie("isReject", !!$isReject.filter(":checked").val());
    }
    if ($isShoninAndChecked.length) {
        aspit.saveCookie("isShoninAndChecked", !!$isShoninAndChecked.filter(":checked").val());
    }
    aspit.saveCookie("status", $("[name=status]:checked").val());
    aspit.saveCookie("statusHistory", $("[name=statusHistory]:checked").val());
    aspit.saveCookie("notShonin", $("[name=notShonin]:checked").val());
    aspit.saveCookie("onlyEndDateUpdate", !!$(searchForm.onlyEndDateUpdate).filter(":checked").val());
    aspit.saveCookie("expectEndDateUpdate", !!$(searchForm.expectEndDateUpdate).filter(":checked").val());
    aspit.saveCookie("radioShoninUser", $("[name=radioShoninUser]:checked").val());
    aspit.saveCookie("shokuzaiCodeMethod", $("[name=shokuzaiCodeMethod]:checked").val());
    aspit.saveCookie("shokuzaiNameCondition", $("[name=shokuzaiNameCondition]:checked").val());
    aspit.saveCookie("sequence", $("[name=sequence]:checked").val());
    aspit.saveCookie("sequenceHistory", $("[name=sequenceHistory]:checked").val());
}

/**
 * クッキー値の適用
 *
 */
function asLoadCookie() {
    if (!aspit.isSmartphone()) {
        $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    }
    $("input[name=status]").val([aspit.loadCookie("status", 3)]);
    $("input[name=statusHistory]").val([aspit.loadCookie("statusHistory", 1)]);
    $(searchForm.isYet).prop("checked", aspit.loadCookie("isYet", true));
    $(searchForm.isAlready).prop("checked", aspit.loadCookie("isAlready", true));
    $(searchForm.isShoninAndNotChecked).prop("checked", aspit.loadCookie("isShoninAndNotChecked", false));
    $(searchForm.isShonin).prop("checked", aspit.loadCookie("isShonin", true));
    $(searchForm.isRemand).prop("checked", aspit.loadCookie("isRemand", true));
    $(searchForm.isReject).prop("checked", aspit.loadCookie("isReject", false));
    $(searchForm.isShoninAndChecked).prop("checked", aspit.loadCookie("isShoninAndChecked", false));
    $("input[name=notShonin]").val([aspit.loadCookie("notShonin", 0)]);
    $(searchForm.onlyEndDateUpdate).prop("checked", aspit.loadCookie("onlyEndDateUpdate", false));
    $(searchForm.expectEndDateUpdate).prop("checked", aspit.loadCookie("expectEndDateUpdate", false));
    $("input[name=radioShoninUser]").val([aspit.loadCookie("radioShoninUser", 1)]);
    $("input[name=shokuzaiCodeMethod]").val([aspit.loadCookie("shokuzaiCodeMethod", 1)]);
    $("input[name=shokuzaiNameCondition]").val([aspit.loadCookie("shokuzaiNameCondition", 1)]);
    $("input[name=sequence]").val([aspit.loadCookie("sequence", 0)]);
    $("input[name=sequenceHistory]").val([aspit.loadCookie("sequenceHistory", 4)]);
}

/**
 * resultContainerをtableの幅に応じて広げる。
 *
 */
function spreadResultContainer() {
    var $resultContainer = $("#resultContainer");
    if ($resultContainer.find("table")[0].rows.length > 2) {
        var column = $resultContainer.find("table")[0].rows[2].cells.length + 1;
        $resultContainer.width(column * 100);
    }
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
    var valid = true;
    $("#detailTable_loadMeisai").find("input.check:enabled:checked").each(function () {
        //企業食材ｺｰﾄﾞ：食材CDチェック（※必須チェックは無し）
        var num = $(this).parents("tr").prev("tr").find("[name=key]").val();
        var $shokuzaiCode = $("#shokuzaiCode_" + num + ":text");
        if ($shokuzaiCode.length) {
            if (!aspit.validateStringCode($shokuzaiCode, "企業食材ｺｰﾄﾞ", 13)) {
                valid = false;
                return false;
            }
        }
    });
    if (!valid) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * 食材承認一覧の検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタン・明細Div・メッセージを非表示
    $("#actionShonin, #actionShoninAll, #actionCheck, #actionCheckAll").addClass("display-none");
    $("#resultContainer").empty().hide();
    $("#detailArea_loadMeisai_footer").addClass("display-none");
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
    var xResultCode = $("#resultCode_loadMeisai").val() - 0;
    if (xResultCode === CODE_SUCCESSFUL) {
        //コマンド部を表示
        $("#actionShonin, #actionShoninAll, #actionCheck, #actionCheckAll").removeClass("display-none");

        //明細Divを表示
        $("#resultContainer").show();
        if (aspit.isSmartphone()) {
        } else {
            spreadResultContainer();
        }

        //行ごとに大分類・中分類セレクトを初期化(大分類セレクトはSVRの場合のみ行ごとに初期化)
        $("#detailTable_loadMeisai").find("input[name=key]").each(function () {
            const num = $(this).val();
            const $detailRow = $(this).closest("tr").next("tr");
            const kigyoCode = $("#kigyoCode_" + num).val();
            const $daibunruiSelect = $detailRow.find("#daibunrui_" + num);
            const $chubunruiSelect = $detailRow.find("#chubunrui_" + num);
            const xDefaultDaibunrui = $("#daibunrui_default_" + num).val();
            const xDefaultChubunrui = $("#chubunrui_default_" + num).val();
            const $meisai_daibunrui = $("#daibunrui_" + num);

            //明細の大分類
            const daibunruiCriteriaFactory = function () {
                return {
                    "kigyoCode": kigyoCode,
                };
            };
            if ($daibunruiSelect.length > 0 && FC_MODE === FC_SVR) {
                meisai_dfd_daibunrui[num] = aspit.createSelectboxDeferred("daibunrui", "#daibunrui_" + num, "code", "name", daibunruiCriteriaFactory, xDefaultDaibunrui, false, [{
                    value: "0",
                    text: "選択してください"
                }]);
            } else {
                meisai_dfd_daibunrui[num] = aspit.createDummyDeferred();
            }

            //明細の中分類
            const chubunruiCriteriaFactory = function () {
                const daibunruiCode = $meisai_daibunrui.val();
                return {
                    "kigyoCode": FC_MODE === FC_SVR ? kigyoCode : "0",
                    "daibunruiCode": daibunruiCode,
                    "fixOnly": (daibunruiCode === "0"),
                };
            };
            if ($chubunruiSelect.length > 0) {
                meisai_dfd_chubunrui[num] = aspit.createSelectboxDeferred("chubunrui", "#chubunrui_" + num, "code", "name", chubunruiCriteriaFactory, xDefaultChubunrui, false, [{
                    value: "0",
                    text: "選択してください"
                }]);
            } else {
                meisai_dfd_chubunrui[num] = aspit.createDummyDeferred();
            }

            //セレクトボックス初期化
            meisai_dfd_daibunrui[num]()
                .then(meisai_dfd_chubunrui[num])
                .fail(function () {
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                });
        });

        if (!aspit.isSmartphone()) {
            FixedMidashi.create();
        }
    } else {
        asShowMainMessage(getAspitMessage(xResultCode, SEARCH_RESULT_LIMIT));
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
 * ページ内全選択・全選択解除
 *
 * @param type on:全選択 off:全選択解除
 */
function checkboxToggle(type) {
    if (type === "on") {
        $(meisaiForm).find("input.check:not([disabled])").prop("checked", true);
    } else {
        $(meisaiForm).find("input.check:not([disabled])").prop("checked", false);
    }
    isModified_meisaiForm = true;
}

/**
 * 更新チェックを入れる
 *
 * @param num 対象行の番号
 */
function onCheckbox(num) {
    $("#check_" + num).filter(":enabled").prop("checked", true);
    isModified_meisaiForm = true;
}

/**
 * 企業食材マスタをポップアップ起動する処理。
 *
 * @param obj 押下リンクオブジェクト
 * @param isNextRow SVRかつ企業食材名のリンクの場合：true
 */
function openWindowTmf430(obj, isNextRow) {

    if (windowTmf430 != null && !windowTmf430.closed) {
        windowTmf430.close();
    }
    windowTmf430 = aspit.openWindow(URL_BLANK, "windowTmf430", 1250, 550);
    openTmf430Form.reset();
    let $tr = $(obj).parents("tr");
    if (isNextRow) {
        $tr = $tr.prev();
    }
    let key = $tr.find("[name=key]").val();
    openTmf430Form.hidKigyoShokuzaiCd.value = $tr.find("#shokuzaiCode_" + key).val();
    openTmf430Form.hidShiiresakiCd.value = $tr.next().find("#shiiresakiCode_" + key).val();
    openTmf430Form.hidGyoshaShokuzaiCd.value = $tr.find("#shiiresakiShokuzaiCode_" + key).val();
    openTmf430Form.hidShokuzaiId.value = $tr.next().find("#shokuzaiID_" + key).val();
    openTmf430Form.submit();
}

/**
 * FDB商品情報画面をポップアップ起動する処理。
 *
 * @param obj 押下ボタンオブジェクト
 */
function openWindowFmf020(obj) {
    if (windowFmf020 != null && !windowFmf020.closed) {
        windowFmf020.close();
    }
    windowFmf020 = aspit.openWindow(URL_BLANK, "windowFmf020", 1250, 550);
    const xRegisterFlg = $(obj).data("registration-flag");
    popupFormFmf020Kigyo.reset();
    popupFormFmf020GM.reset();
    if (xRegisterFlg === 1) {
        // [M_FDB商品情報_商品基本他_企業]の商品情報への遷移
        popupFormFmf020Kigyo.kigyoCode.value = $(obj).data("kigyo-code");
        popupFormFmf020Kigyo.makerCode.value = $(obj).data("maker-code");
        popupFormFmf020Kigyo.makerPrivateCode.value = $(obj).data("maker-private-code");
        popupFormFmf020Kigyo.commonShohinCode.value = $(obj).data("common-code");
        popupFormFmf020Kigyo.itfCode.value = $(obj).data("itf-code");
        popupFormFmf020Kigyo.hideQualityFlg.value = $(obj).data("secret-quality-flag");
        popupFormFmf020Kigyo.hidePriceFlg.value = $(obj).data("secret-price-flag");
        popupFormFmf020Kigyo.submit();
    } else {
        // [M_FDB商品情報_商品基本他]の商品情報への遷移
        popupFormFmf020GM.gyoshaCode.value = $(obj).data("gyosha-code");
        popupFormFmf020GM.makerCode.value = $(obj).data("maker-code");
        popupFormFmf020GM.makerPrivateCode.value = $(obj).data("maker-private-code");
        popupFormFmf020GM.commonShohinCode.value = $(obj).data("common-code");
        popupFormFmf020GM.itfCode.value = $(obj).data("itf-code");
        popupFormFmf020GM.hideQualityFlg.value = $(obj).data("secret-quality-flag");
        popupFormFmf020GM.hidePriceFlg.value = $(obj).data("secret-price-flag");
        popupFormFmf020GM.submit();
    }
}

//endregion

//region loadMeisaiHistory用の関数

/**
 * loadMeisaiHistory用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadMeisaiHistory(vObj, vPaginatorName) {
    var xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisai_loadMeisaiHistory()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
        }
        return;
    }
    //検索実行
    as_loadMeisaiHistory(aspit.getFormData(meisaiForm, null, vPaginatorName));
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
 * 食材承認履歴の検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisaiHistory(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタン・明細Div・メッセージを非表示
    $("#actionShonin, #actionShoninAll, #actionCheck, #actionCheckAll").addClass("display-none");
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadMeisaiHistory"
        , url: URL_LOAD_MEISAI_HISTORY
        , data: vData
        , success: as_loadMeisaiHistory_success
        , error: as_loadMeisaiHistory_error
        , complete: as_loadMeisaiHistory_complete
    });
}

/**
 * as_loadMeisaiHistoryの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiHistory_success(responseText, textStatus, jqXHR) {
    var xResultCode = $("#resultCode_loadMeisaiHistory").val() - 0;
    if (xResultCode === CODE_SUCCESSFUL) {
        //明細Divを表示
        $("#resultContainer").show();
        spreadResultContainer();

        FixedMidashi.create();
    } else {
        asShowMainMessage(getAspitMessage(xResultCode, SEARCH_RESULT_LIMIT));
    }
}

/**
 * as_loadMeisaiHistoryのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiHistory_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadMeisaiHistoryの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiHistory_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region kickExeDownload ＆ waitDownload用の関数

/**
 * kickExeDownloadボタン押下時処理。
 */
function asOnClick_kickExeDownload() {
    asHideMainMessage();

    //入力明細データを検証する
    if (!afValidateMeisai_loadMeisai()) {
        return;
    }

    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //名称などの埋め込み
    asSetNameValues();

    var xData = aspit.getFormData(searchForm, null, null);
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asOnClick_kickExeDownload"
        , url: URL_KICK_EXE_DOWNLOAD
        , data: xData
        , success: function (json) { // 正常系処理
            //レイヤ表示
            as_loadLayerDownloadHistory(aspit.getFormData(null, null, null), true);
            // 待ち合わせ（初回は10秒）
            setTimeout(function () {
                as_waitDownload(json);
            }, 10000);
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
 * 名称などの埋め込み。
 */
function asSetNameValues() {
    //食材承認担当
    var $shoninUserLabel = $("#shoninUserLabel");
    if ($shoninUserLabel.length) {
        var $shoninUser = $("input[name=radioShoninUser]:checked");
        var xShoninUser = "";
        if ($shoninUser.val() === "2") {
            xShoninUser = $("#selectShoninUser option:selected").text() + "が担当する食材のみ";
        } else {
            xShoninUser = $shoninUser.parent("label").text();
        }
        $shoninUserLabel.val(xShoninUser.replace(/[\n 　]/g, ""));
    }

    //選択企業名
    $("#kigyoName").val($("#kigyo").find("option:selected").text());

    //選択仕入先名
    var xArray = [];
    var xShiiresakiName = "";
    var xSelected = $("#shiiresaki option:selected");
    xSelected.each(function () {
        xArray.push($(this).text());
    });
    if (xSelected.val() !== "0") {
        //全ての仕入先を選択していない
        xShiiresakiName += xArray.join("、");
    } else {
        //"全ての仕入先"固定
        xShiiresakiName = xArray[0];
    }
    $("#shiiresakiName").val(xShiiresakiName);

    //大分類名
    $("#daibunruiName").val($("#daibunrui").find("option:selected").text());
    //中分類名
    var $chubunrui = $("#chubunrui");
    if ($chubunrui.length) {
        $("#chubunruiName").val($chubunrui.find("option:selected").text());
    }
}


/**
 * waitDownloadの処理。
 *
 * @param {Object} json
 * @typedef {Object} json
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} batchId
 * @property {string} shoriId
 */
function as_waitDownload(json) {
    if (json.resultCode === CODE_SUCCESSFUL) {
        //待ち合わせ
        var xMergeData = [
            {"name": "batchId", "value": json.batchId}
            ,
            {"name": "shoriId", "value": json.shoriId}
        ];
        var xData = aspit.getFormData(null, xMergeData, null);
        aspit.ajaxJSON({
            name: "as_waitDownload"
            , url: URL_WAIT_DOWNLOAD
            , data: xData
            , success: function (json) { // 正常系処理
                if ($("#layerLevel1Container").css("display") === "block") {
                    if (json.status < 100) {
                        //毎秒更新チェック
                        window.setTimeout(function () {
                            as_waitDownload(json);
                        }, 1000);
                    } else {
                        as_loadLayerDownloadHistory(aspit.getFormData(null, null, null), false);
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
    } else {
        //エラー
        asShowMainMessage(json.resultMessage);
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    }
}

//endregion

//region loadLayerDownloadHistory用の関数

/**
 * ダウンロード履歴ボタン押下時処理。
 */
function asOnClick_loadLayerDownloadHistory() {
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_loadLayerDownloadHistory(aspit.getFormData(null, null, null), false);
}

/**
 * ダウンロード履歴レイヤ表示処理。
 *
 * @param {object} vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {bool}   isProcessing 処理中フラグ
 */
function as_loadLayerDownloadHistory(vData, isProcessing) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerDownloadHistory"
        , url: URL_LOAD_LAYER_DOWNLOAD_HISTORY
        , data: vData
        , success: function () {
            var resultCode = $("#resultCode_loadLayerDownloadHistory").val() - 0;
            initializeDownloadHistoryLayer(resultCode, isProcessing);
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
 * ダウンロード履歴レイヤの初期化処理。
 *
 * @param {number} resultCode   結果コード
 * @param {bool}   isProcessing 処理中フラグ
 */
function initializeDownloadHistoryLayer(resultCode, isProcessing) {
    var xLayerLevel = 1;
    if (resultCode === CODE_SUCCESSFUL) {
        //正常
        openTimestamp = $("#openTimestamp_loadLayerDownloadHistory").val();
        var xExistsProcessing = $("#existsProcessing_loadLayerDownloadHistory").val();
        var $progressMessage = $("#progressMessage_loadLayerDlUlHistory");
        if (isProcessing) {
            $progressMessage.html(aspit.lfToBr("この画面を閉じても処理は継続されます。\n" +
                "条件によっては処理に時間がかかりますので、「閉じる」を押してしばらくしてから「ダウンロード履歴」画面から状況をご確認ください。"));
            $progressMessage.removeClass("display-none");
        } else {
            $progressMessage.empty().addClass("display-none");
        }

        // 処理中データが存在するとき再表示
        if (xExistsProcessing) {
            setTimeout(function () {
                // 出力履歴レイヤを表示し続けているとき
                if ($("#layerLevel1Container").css("display") === "block" && openTimestamp === $("#openTimestamp_loadLayerDownloadHistory").val()) {
                    var progress = !$("#progressMessage_loadLayerDlUlHistory").hasClass("display-none");
                    as_loadLayerDownloadHistory(aspit.getFormData(null, null, null), progress);
                }
            }, 60000);
        }
    }
    //レイヤを初期化して表示
    aspit.openLayer(xLayerLevel);
}

//endregion

//region loadLayerShoninHistory用の関数

/**
 * 承認実行履歴ボタン押下時処理。
 */
function asOnClick_loadLayerShoninHistory() {
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_loadLayerShoninHistory(aspit.getFormData(layerForm, null, null));
}

/**
 * 承認実行履歴レイヤ表示処理。
 *
 * @param {object} vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerShoninHistory(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerShoninHistory"
        , url: URL_LOAD_LAYER_SHONIN_HISTORY
        , data: vData
        , success: function () {
            var resultCode = $("#resultCode_loadLayerShoninHistory").val() - 0;
            if (resultCode === CODE_SUCCESSFUL) {
                //正常
                openTimestamp = $("#openTimestamp_loadLayerShoninHistory").val();
                var xExistsProcessing = $("#existsProcessing_loadLayerShoninHistory").val();

                // 処理中データが存在するとき再表示
                if (xExistsProcessing) {
                    setTimeout(function () {
                        // 出力履歴レイヤを表示し続けているとき
                        if ($("#layerLevel1Container").css("display") === "block" && openTimestamp === $("#openTimestamp_loadLayerShoninHistory").val()) {
                            as_loadLayerShoninHistory(aspit.getFormData(layerForm, null, null));
                        }
                    }, 60000);
                }
            }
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

//endregion

//region 履歴レイヤ共通の関数
/**
 * 詳細の表示/非表示
 *
 * @param {object} $Obj 押下されたオブジェクト
 *
 */
function showDetail_layer($Obj) {
    var $targetRow = $Obj.parents("tr").next();
    if ($targetRow.hasClass("display-none")) {
        $targetRow.removeClass("display-none");
    } else {
        $targetRow.addClass("display-none");
    }

    if (aspit.isSmartphone()) {
        if ($Obj.hasClass("open")) {
            $Obj.addClass("display-none");
            $Obj.next(".close").removeClass("display-none");
        } else {
            $Obj.addClass("display-none");
            $Obj.prev(".open").removeClass("display-none");
        }
    }
}

/**
 * ファイルダウンロード処理
 *
 * @param vObj クリックされた対象のspanオブジェクト
 */
function asDownloadFile(vObj) {
    var $targetTd = $(vObj).parent();
    downloadFileForm.sourceType.value = $targetTd.find(".sourceType").val();
    downloadFileForm.shoriId.value = $targetTd.find(".shoriId").val();
    downloadFileForm.submit();
}

//endregion


//region kickExeShoninAndCheck ＆ waitShonin用の関数

/**
 * 削除予定解除ボタン押下時処理。
 *
 * @param shoriMode 処理モード
 */
function asOnClick_updateCheckbox(shoriMode) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!afValidate_updateCheckbox(shoriMode)) {
        return;
    }

    var confirmMessage = "";
    switch (shoriMode) {
        case "shonin":
            confirmMessage = "承認します。よろしいですか？";
            break;
        case "shoninAll":
            confirmMessage = "一括して承認します。よろしいですか？";
            break;
        case "check":
            confirmMessage = "チェックします。よろしいですか？";
            break;
        case "checkAll":
            confirmMessage = "一括してチェックします。よろしいですか？";
            break;
    }
    //確認
    if (!confirm(confirmMessage)) {
        return;
    }
    $("#shoriMode").val(shoriMode);

    isModified_meisaiForm = false;
    updateCheckbox(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 承認・チェック処理用の検証処理。
 *
 * @param shoriMode 処理モード
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateCheckbox(shoriMode) {
    var errorMessage = "";
    switch (shoriMode) {
        case "shoninAll":
        case "checkAll":
            //チェックボックス状態は関係なし
            break;
        case "shonin":
            errorMessage = "対象が選択されていません。\n検索結果より、承認する食材を選択してください。\n（複数選択可）";
            break;
        case "check":
            errorMessage = "対象が選択されていません。\n検索結果より、チェックする食材を選択してください。\n（複数選択可）";
            break;
    }
    if (errorMessage) {
        if (aspit.isSmartphone()) {
            if (!$("#detailTable_loadMeisai").find("input.check:enabled:checked").length) {
                alert(errorMessage);
                return false;
            }
        } else {
            // 画面上のチェックボックスを確認
            var existCurrentCheck = ($("#detailTable_loadMeisai").find("input.check:enabled:checked").length > 0);
            // 別ページのチェックボックス状態を確認
            var existCheck = ($("#existCheck").val() !== "");

            if (!existCurrentCheck && !existCheck) {
                alert(errorMessage);
                return false;
            }
        }
    }

    if (!afValidateMeisai_loadMeisai()) {
        return false;
    }

    //チェックOK
    return true;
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
        name: "as_kickExeShoninAndCheck"
        , url: URL_KICK_EXE_SHONIN_AND_CHECK
        , data: vData
        , success: updateCheckbox_success
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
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
    // モードを取得
    var text;
    var shoriMode = $("#shoriMode").val();
    switch (shoriMode) {
        case "shonin":
        case "shoninAll":
            text = "承認";
            break;
        case "check":
        case "checkAll":
            text = "チェック";
            break;
    }
    //処理成功
    var vMessage;
    var $resultContainer = $("#resultContainer");
    switch (json.resultCode) {
        //TODO:要確認
        case CODE_SUCCESSFUL:
            vMessage = text + "が終了しました。";
            //レイヤ表示
            as_loadLayerShoninHistory(aspit.getFormData(layerForm, null, null));

            //承認実行後、レイヤを閉じたとき検索を実行するフラグ
            $("#autoSearchFlag").val("1");
            // 待ち合わせ（初回は10秒）
            setTimeout(function () {
                as_waitShonin(json);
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
function as_waitShonin(jsonOfPdf) {
    if (jsonOfPdf.resultCode === CODE_SUCCESSFUL) {
        //待ち合わせ
        var xMergeData = [
            {"name": "batchId", "value": jsonOfPdf.batchId}
            ,
            {"name": "shoriId", "value": jsonOfPdf.shoriId}
        ];
        var xData = aspit.getFormData(null, xMergeData, null);
        aspit.ajaxJSON({
            name: "as_waitShonin"
            , url: URL_WAIT_SHONIN
            , data: xData
            , success: function (json) { // 正常系処理
                if ($("#layerLevel1Container").css("display") === "block") {
                    if (json.status < 100) {
                        $("#shoriStatusShoninHistory_" + json.shoriId).text("処理中(" + json.status + "%)");
                        //待ち合わせ続行
                        window.setTimeout(function () {
                            //毎秒更新チェック
                            as_waitShonin(jsonOfPdf);
                        }, 1000);
                    } else {
                        as_loadLayerShoninHistory(aspit.getFormData(layerForm, null, null), true);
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
    } else {
        //エラー
        asShowMainMessage(jsonOfPdf.resultMessage);
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    }
}

//endregion

//region KigyoShokuzaiExistsCheck用の関数
/**
 * 空番・重複確認ボタン押下時処理。
 */
function asOnClick_loadKigyoShokuzaiExistsCheck() {
    asHideMainMessage();
    aspit.showKigyoShokuzaiExistsCheckLayer(1);
}

//endregion


//region スマートフォン用関数群

/**
 * 検索条件を開く（スマホ専用）。
 *
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function showSearchBlock() {
    //条件表示ボタン非表示
    $("#commandShowCriteria").addClass("display-none");
    //検索条件を表示
    aspit.toggleSearchBlock(true);
    //一番上までスクロール
    aspit.scrollTop();
}

/**
 * 詳細条件を開く（スマートフォン用）（スマートフォン用）
 */
function openConditionDetailForSmartphone() {
    asToggleButtonForSmartphone($("#openConditionDetail"));
    $(".tr-ConditionDetail").toggle();
}

/**
 * 「開く」ボタンの切り替え（スマートフォン用）
 *
 * @param $actionToggleCriteria ボタン
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleButtonForSmartphone($actionToggleCriteria, vFlg) {
    var text = $actionToggleCriteria.text();
    if ($actionToggleCriteria.text().indexOf("開く") > -1 || vFlg) {
        text = $actionToggleCriteria.text().replace("開く", "閉じる").replace("▼", "▲");
    } else {
        text = $actionToggleCriteria.text().replace("閉じる", "開く").replace("▲", "▼");
    }
    $actionToggleCriteria.text(text);

    if (vFlg) {
        aspit.scrollTop();
    }
}

/**
 * スマートフォン用：明細の詳細の表示/非表示
 *
 * @param {object} $Obj 押下されたオブジェクト
 *
 */
function showDetail_row($Obj) {
    var $targetRow = $Obj.nextAll(".smartphone-detail-row:first");
    if ($targetRow.hasClass("display-none")) {
        $targetRow.removeClass("display-none");
        $Obj.find(".open").addClass("display-none");
        $Obj.find(".close").removeClass("display-none");
    } else {
        $targetRow.addClass("display-none");
        $Obj.find(".open").removeClass("display-none");
        $Obj.find(".close").addClass("display-none");
    }
}

/**
 * スマートフォン用：下部のボタンエリアを表示する
 *
 */
function scroll_buttonArea_footer_show() {
    var $Obj = $("#detailTable_loadMeisai");
    // スマートフォンでしか機能しない
    if (!aspit.isSmartphone()) {
        return;
    }
    // テーブルが描画済でないときは機能しない
    if ($Obj.length === 0) {
        return;
    }
    var $buttonArea_footer = $("#buttonArea_footer");
    var scroll = $(window).scrollTop();
    var buttonTop = $("#actionShonin").offset().top;
    if (scroll > buttonTop) {
        $buttonArea_footer.removeClass("display-none");
    } else {
        $buttonArea_footer.addClass("display-none");
    }
}

/**
 * スマートフォン用：スクロール下部に到達すると新規の行を表示
 *
 */
function scroll_loadMeisaiItem() {
    var $Obj = $("#detailTable_loadMeisai");
    // スマートフォンでしか機能しない
    if (!aspit.isSmartphone()) {
        return;
    }
    // テーブルが描画済でないときは機能しない
    if ($Obj.length === 0) {
        return;
    }
    // すべてのデータが出尽くしている場合、ロードしない
    if ($Obj.find(".smartphone-header-row:last").hasClass("data-end")) {
        $("#detailArea_loadMeisai_footer").removeClass("display-none");
        return;
    }
    // 前の処理がロード中の場合、ロードしない
    if ($Obj.find("tr:last").hasClass("loading")) {
        return;
    }

    var scrollHeight = $Obj.get(0).scrollHeight;
    var scrollPosition = $Obj.height() + jQuery(document).scrollTop();
    if ((scrollHeight - scrollPosition) / scrollHeight <= 0.10) { // TODO 10%で適切か？
        var count = $Obj.find(".smartphone-header-row").length;
        var tr = "<tr class=\"loading\"><td>ロード中</td></tr>"; // TODO ローディング画像
        $Obj.append(tr);

        var xMergeData = [
            {"name": "count", "value": count}
            ,
            {"name": "createDateTime", "value": $("[name=createDateTime]").val()}
            ,
            {"name": "checkMode", "value": $("#checkMode").val()}
        ];
        var xData = aspit.getFormData(null, xMergeData, null);

        //Ajax呼び出し
        aspit.ajaxHtml({
            name: "as_loadMeisaiItem"
            , url: URL_LOAD_MEISAI_ITEM
            , data: xData
            , success: as_scroll_loadMeisaiItem_success
        });
    }
}

/**
 * scroll_loadMeisaiItem() の成功時処理
 *
 * @param {string} data サーバから返却されたHTML
 */
function as_scroll_loadMeisaiItem_success(data) {
    var $Obj = $("#detailTable_loadMeisai");
    if (data.replace(/\s+/g, "").length > 0) {
        // 成功時
        var num = $(data).find("#key").val();
        $Obj.find(".loading").replaceWith(data);

        // 中分類を準備
        var $chubunrui_default = $("#chubunrui_default_" + num);
        if ($chubunrui_default.length) {
            var $meisai_daibunrui = $("#daibunrui_" + num);
            var xDefaultChubunrui = $chubunrui_default.val();
            var chubunruiCriteriaFactory = function () {
                var daibunruiCode = $meisai_daibunrui.val();
                return {"daibunruiCode": daibunruiCode, "fixOnly": (daibunruiCode === "0")};
            };

            meisai_dfd_chubunrui[num] = aspit.createSelectboxDeferred("chubunrui", "#chubunrui_" + num, "code", "name", chubunruiCriteriaFactory, xDefaultChubunrui, false, [{
                value: "0",
                text: "選択してください"
            }]);
            meisai_dfd_chubunrui[num]();
        }

    } else {
        // データが返ってこない場合、スクロール処理を止める。
        $Obj.find(".smartphone-header-row:last").addClass("data-end");
        $Obj.find(".loading").remove();
    }
}

//endregion


