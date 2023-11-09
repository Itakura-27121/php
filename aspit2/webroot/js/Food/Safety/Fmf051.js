/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global meisaiForm_shokuzai: false */
/*global URL_LOAD_MEISAI_ADDRESS: false */
/*global URL_LOAD_MEISAI_SHOKUZAI: false */
/*global URL_LOAD_MEISAI_MAIL: false */
/*global URL_UPDATE_RECORDS: false */
/*global WORK_USER_TYPE: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global MIN_YEAR_HANDLING_DATE: false */
/*global MAX_YEAR_HANDLING_DATE: false */

/**
 * 「商品情報登録依頼」画面用JavaScriptファイル
 *
 * @version  Rev 23.8.10  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @typedef {Object} meisaiForm
 * @property {Object} shokuzaiCodeFrom
 * @property {Object} shokuzaiCodeTo
 * @property {Object} shokuzaiCodeList
 * @property {Object} shokuzaiCodeMethod
 * @property {Object} JANCodeFrom
 * @property {Object} JANCodeTo
 * @property {Object} JANCodeList
 * @property {Object} JANCodeMethod
 * @property {Object} pageLimit
 * @property {Object} shokuzaiKubun
 */

//DateObj
let dateHandlingBaseDate;
let dateShiireBaseDateFrom;
let dateShiireBaseDateTo;
//編集フラグ
let isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
let dfd_shiiresaki;
let dfd_kigyo;
let dfd_daibunrui;
let dfd_gyotai;
let dfd_chiku;
let dfd_tenpo;
let dfd_bumon;

// ユーザータイプ定数
const USER_TYPE_SHIIRE = 2;
const USER_TYPE_HONBU = 3;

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
            case "commandToggleCriteria":
                //条件表示（コマンドリスト）
                asToggleSearchBlock(true);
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
            case "img_dateHandlingBaseDate_calender":
                //取扱食材基準日（抽出条件コンテンツ・カレンダー）
                dateHandlingBaseDate.openCalendar();
                break;
            case "img_dateShiireBaseDateFrom_calender":
                //仕入実績期間（開始日）（抽出条件コンテンツ・カレンダー）
                dateShiireBaseDateFrom.openCalendar();
                break;
            case "img_dateShiireBaseDateTo_calender":
                //対象期間（抽出条件コンテンツ・カレンダー）
                //値指定の場合はアクションを行わない
                if ($("[name=shiireAchievementsKbn]:checked").val() === "1") {
                    dateShiireBaseDateTo.openCalendar();
                }
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_loadMeisai();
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
                $(meisaiForm).find("input.delete").prop("checked", true);
                break;
            case "loadMeisai_toggleOff":
            case "loadMeisaiUnder_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.delete").prop("checked", false);
                break;
            case "addNewShokuzai":
            case "addMailList_all":
            case "deleteMailList_all":
                asOnclickUpdateRecords($(this));
                break;
            case "commandSendMail":
                if (confirm("送信待ちリストの内容でメール送信を行いますがよろしいですか？")) {
                    asOnClick_sendMail();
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
    // 取扱食材基準日
    dateHandlingBaseDate = aspit.getDateObj("dateHandlingBaseDate", "取扱食材基準日");
    dateHandlingBaseDate.minYear = MIN_YEAR_HANDLING_DATE;
    dateHandlingBaseDate.maxYear = MAX_YEAR_HANDLING_DATE;
    // 仕入実績期間（開始日）
    dateShiireBaseDateFrom = aspit.getDateObj("dateShiireBaseDateFrom", "仕入実績期間（開始日）");
    dateShiireBaseDateFrom.minYear = MIN_YEAR;
    dateShiireBaseDateFrom.maxYear = MAX_YEAR;
    // 仕入実績期間（終了日）
    dateShiireBaseDateTo = aspit.getDateObj("dateShiireBaseDateTo", "仕入実績期間（終了日）");
    dateShiireBaseDateTo.minYear = MIN_YEAR;
    dateShiireBaseDateTo.maxYear = MAX_YEAR;

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */

    const $kigyo = $("#kigyo");
    const $gyotai = $("#gyotai");
    const $chiku = $("#chiku");
    let $tenpo = $("#tenpo");
    const $bumon = $("#bumon");

    //仕入先
    const shiiresakiCriteriaFactory = function () {
        return {
            "flagRefineOnlyKigyo": "1",
            "showNotTraded": "1"
        };
    };
    dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresaki", "#shiiresaki", "code", "name", shiiresakiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての仕入先"
    }]);

    //企業
    let kigyoCriteriaFactory;
    if ($kigyo.length) {
        kigyoCriteriaFactory = function () {
            return {
                "baseDate": "",
                "useSafety": "1"
            };
        };
        dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての企業"
        }]);
    } else {
        dfd_kigyo = aspit.createDummyDeferred();
    }

    //大分類
    let daibunruiCriteriaFactory = function () {
        return {"kigyoCode": 0};
    };
    dfd_daibunrui = aspit.createSelectboxDeferred("daibunrui", "#daibunrui", "code", "name", daibunruiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての大分類"
    }]);

    //業態セレクト用
    let gyotaiCriteriaFactory = function () {
        return {};
    };
    if ($gyotai.length) {
        dfd_gyotai = aspit.createSelectboxDeferred("gyotai", "#gyotai", "code", "name", gyotaiCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての業態"
        }]);
    } else {
        dfd_gyotai = aspit.createDummyDeferred();
    }

    //地区セレクト用
    let chikuCriteriaFactory = function () {
        return {};
    };

    if ($chiku.length) {
        dfd_chiku = aspit.createSelectboxDeferred("chiku", "#chiku", "code", "name", chikuCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての地区"
        }]);
    }

    //店舗セレクト用
    let tenpoCriteriaFactory = function () {
        //選択業態コードを取得
        let gyotaiList = [];
        if ($gyotai.val()) {
            gyotaiList = $gyotai.val();
        }
        let gyotaiPKey;
        if ($("#gyotai option:selected").val() !== "0" && WORK_USER_TYPE === USER_TYPE_HONBU ) {
            //カンマ区切りの文字列に変換
            gyotaiPKey = gyotaiList.join(",");
        } else {
            gyotaiPKey = "";
        }
        //選択地区コードを取得
        let chikuList = [];
        if ($chiku.val()) {
            chikuList = $chiku.val();
        }
        let chikuPKey;
        if ($("#chiku option:selected").val() !== "0" && WORK_USER_TYPE === USER_TYPE_HONBU ) {
            //カンマ区切りの文字列に変換
            chikuPKey = chikuList.join(",");
        } else {
            chikuPKey = "";
        }
        return {
            "gyotaiCode": gyotaiPKey,
            "chikuCode": chikuPKey
        };
    };
    if ($tenpo.length) {
        dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "code", "name", tenpoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての店舗"
        }]);
    } else {
        dfd_tenpo = aspit.createDummyDeferred();
    }

    //部門セレクト用
    let bumonCriteriaFactory = function () {
        $tenpo = $("#tenpo");
        let tenpoList = [];
        if ($("#tenpo option:selected").val() === "0") {
            //「全ての店舗」が選択済みになっている場合は。「全ての店舗」以外のoptionが入る
            $("#tenpo .data").each(function (i) {
                tenpoList.push($(this).val());
            });
        } else {
            if ($tenpo.val()) {
                tenpoList = $tenpo.val();
            }
        }
        let tenpoListAddZero = [];
        tenpoListAddZero = tenpoList.map(function (element) {
            return ("00000000" + WORK_KIGYO_CODE).slice(-8) + ("0000" + element).slice(-4);
        });
        let tenpoPKey;
        if (WORK_USER_TYPE === USER_TYPE_HONBU) {
            //カンマ区切りの文字列に変換
            tenpoPKey = tenpoListAddZero.join(",");
        } else {
            tenpoPKey = "";
        }
        let tenpoCode;
        if (tenpoPKey === "" && $("#hidTenpoChangeFlg").val() === "1") {
            //店舗名で「全ての店舗」のみ表示の場合は、部門名が「全ての部門」のみとなる
            tenpoCode = 99999;
        } else {
            tenpoCode = 0;
        }
        return {
            "tenpoPKey": tenpoPKey,
            "tenpoCode": tenpoCode
        };
    };

    if ($bumon.length) {
        dfd_bumon = aspit.createSelectboxDeferred("bumon", "#bumon", "codeName", "name", bumonCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての部門"
        }]);
    } else {
        dfd_bumon = aspit.createDummyDeferred();
    }

    /*--------------------
     * 検索レイヤ表示用
     */

    //仕入先
    aspit.addSearchLayer("shiiresaki", "#shiiresakiLabel", 1, "#shiiresaki", "pkey", "name", shiiresakiCriteriaFactory);
    //大分類
    aspit.addSearchLayer("daibunrui", "#daibunruiLabel", 1, "#daibunrui", "code", "name", daibunruiCriteriaFactory);
    //企業
    aspit.addSearchLayer("kigyo", "#kigyoLabel", 1, "#kigyo", "code", "name", kigyoCriteriaFactory);
    //業態検索レイヤ
    aspit.addSearchLayer("gyotai", "#gyotaiLabel", 1, "#gyotai", "code", "name", gyotaiCriteriaFactory);
    //地区検索レイヤ
    aspit.addSearchLayer("chiku", "#chikuLabel", 1, "#chiku", "code", "name", chikuCriteriaFactory);
    //店舗検索レイヤ
    aspit.addSearchLayer("tenpo", "#tenpoLabel", 1, "#tenpo", "code", "name", tenpoCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：食材コード・指定方法
    $(document).on("change", "#searchForm input[name=shokuzaiCodeMethod]", asChangeShokuzaiCodeMethod);
    //検索フォーム：JANコード・指定方法
    $(document).on("change", "#searchForm input[name=JANCodeMethod]", asChangeJANCodeMethod);

    //業態セレクトの変更イベント
    $(document).on("change", "#gyotai", function () {
        jQuery.when(dfd_tenpo().then(dfd_bumon)).always(aspit.closeLoadingWait);
    });
    //地区セレクトの変更イベント
    $(document).on("change", "#chiku", function () {
        dfd_tenpo()
            .fail(function () {
                asShowCriticalErrorMessage(CODE_DB_ERROR);
            });
    });
    //店舗セレクトの変更イベント
    $(document).on("change", "#tenpo", function () {
        dfd_bumon()
            .fail(function () {
                asShowCriticalErrorMessage(CODE_DB_ERROR);
            });
    });

    //ワーク登録用メーカー名称保持
    $(document).on("change", "#maker", function () {
        if (WORK_USER_TYPE === USER_TYPE_SHIIRE) {
            $("#hidMakerName").val($("#maker option:selected").text());
        }
    });

    //定型文セレクトの変更イベント
    $(document).on("change", "#fixedFormatSelect", function () {
        asControlPhraseText(true);
    });

    //検索フォーム：取扱食材基準日
    $(document).on("change", "#dateHandlingBaseDate_Y, #dateHandlingBaseDate_M, #dateHandlingBaseDate_D", dateHandlingBaseDate.setWeekName);
    //検索フォーム：仕入実績期間（開始日）
    $(document).on("change", "#dateShiireBaseDateFrom_Y, #dateShiireBaseDateFrom_M, #dateShiireBaseDateFrom_D", dateShiireBaseDateFrom.setWeekName);
    //検索フォーム：仕入実績期間（終了日）
    $(document).on("change", "#dateShiireBaseDateTo_Y, #dateShiireBaseDateTo_M, #dateShiireBaseDateTo_D", dateShiireBaseDateTo.setWeekName);

    // 日付指定無しボタンのクリックイベント
    $(document).on("click", ".reset-baseDate", function () {
        const buttonIdName = $(this).attr("id");
        switch (buttonIdName) {
            case "noSelectHandlingBaseDate":
                asClearDateBaseDate("dateHandlingBaseDate", "取扱食材基準日");
                break;
            case "noSelectShiireDate_from":
                asClearDateBaseDate("dateShiireBaseDateFrom", "仕入実績期間（開始日）");
                break;
            case "noSelectShiireDate_to":
                asClearDateBaseDate("dateShiireBaseDateTo", "仕入実績期間（終了日）");
                break;
        }
    });

    //検索項目表示名の変更（食材コード・食材名称）
    $(document).on("change", "[name=shokuzaiKubun]:checked", asLabelControl);

    //仕入実績期間のラジオボタンによる表示制御
    $(document).on("change","[name=shiireAchievementsKbn]:checked",function () {
        asControlShiireLabel();
    });

    // 追加ボタン・削除ボタンクリックイベント
    $(document).on("click", ".addMailList, .deleteMailList", function () {
        asOnclickUpdateRecords($(this));
    });

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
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
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit ,#loadMeisaiUnder_page", function () {
        this.prevValue = this.value;
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", () => {
        isModified_meisaiForm = true;
    });

    //連絡先リストのメールアドレス表示制御
    $(document).on("change", ".mailSelect", function() {
        asControlMailAddress($(this));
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
    asLoadCookie();
    //表示制御
    asToggleSearchBlock(true);
    asChangeShokuzaiCodeMethod();
    asChangeJANCodeMethod();
    asControlShiireLabel();
    asControlPhraseText(false);
    dateHandlingBaseDate.setWeekName();
    if (WORK_USER_TYPE === USER_TYPE_HONBU) {
        dateShiireBaseDateFrom.setWeekName();
        dateShiireBaseDateTo.setWeekName();
    }

    if (WORK_USER_TYPE === USER_TYPE_SHIIRE) {
        $("#hidMakerName").val($("#maker option:selected").text());
        asLabelControl();
    }

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandDummy").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    switch (WORK_USER_TYPE) {
        case USER_TYPE_HONBU:
            // 本部ユーザログオン
            $("#shiiresaki, #daibunrui, #gyotai, #chiku, #tenpo, #bumon").empty();
            jQuery.when(dfd_shiiresaki(), dfd_daibunrui(), dfd_gyotai(), dfd_chiku(), dfd_tenpo(), dfd_bumon())
                .fail(function () {
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                }).always(aspit.closeLoadingWait);
            break;
        case USER_TYPE_SHIIRE:
            // 仕入先ユーザログオン
            $("#kigyo").empty();
            jQuery.when(dfd_kigyo()).always(aspit.closeLoadingWait);
            break;
        default:
            aspit.closeLoadingWait();
            break;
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "商品情報登録依頼"))) {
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

//region index用の関数（ポップアップ画面）

/**
 * クッキー値保存
 *
 */
function asSaveCookie() {
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("shokuzaiKubun", $("[name=shokuzaiKubun]:checked").val());
    aspit.saveCookie("shokuzaiCodeMethod", $("[name=shokuzaiCodeMethod]:checked").val());
    aspit.saveCookie("shokuzaiNameCondition", $("[name=shokuzaiNameCondition]:checked").val());
    aspit.saveCookie("JANCodeMethod", $("[name=JANCodeMethod]:checked").val());
    aspit.saveCookie("relationShohinKbn", $("[name=relationShohinKbn]:checked").val());
    aspit.saveCookie("shiireAchievementsKbn", $("[name=shiireAchievementsKbn]:checked").val());
    aspit.saveCookie("mailStatusCondition", $("[name=mailStatusCondition]:checked").val());
}

/**
 * クッキー値の適用
 *
 */
function asLoadCookie() {
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    $(searchForm.shokuzaiKubun).val([aspit.loadCookie("shokuzaiKubun", 1)]);
    $(searchForm.shokuzaiCodeMethod).val([aspit.loadCookie("shokuzaiCodeMethod", 1)]);
    $(searchForm.shokuzaiNameCondition).val([aspit.loadCookie("shokuzaiNameCondition", 0)]);
    $(searchForm.JANCodeMethod).val([aspit.loadCookie("JANCodeMethod", 1)]);
    $(searchForm.relationShohinKbn).val([aspit.loadCookie("relationShohinKbn", 2)]);
    $(searchForm.shiireAchievementsKbn).val([aspit.loadCookie("shiireAchievementsKbn", 1)]);
    $(searchForm.mailStatusCondition).val([aspit.loadCookie("mailStatusCondition", 0)]);
}

/**
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock(vFlg) {
        aspit.toggleSearchBlock(vFlg);
}

/**
 * 食材コード・指定方法の変更時処理。
 */
function asChangeShokuzaiCodeMethod() {
    const $shokuzaiCodeRangeArea = $("#shokuzaiCodeRangeArea");
    const $shokuzaiCodeListArea = $("#shokuzaiCodeListArea");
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
 * JANコード・指定方法の変更時処理。
 */
function asChangeJANCodeMethod() {
    const $JANCodeRangeArea = $("#JANCodeRangeArea");
    const $JANCodeListArea = $("#JANCodeListArea");
    switch ($(searchForm.JANCodeMethod).filter(":checked").val()) {
        case "1":
        case "3":
            //値指定 or 前方一致
            $(searchForm.JANCodeFrom).prop("disabled", false);
            $(searchForm.JANCodeTo).prop("disabled", true);
            $(searchForm.JANCodeList).prop("disabled", true);
            $JANCodeListArea.hide();
            $JANCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.JANCodeFrom).prop("disabled", true);
            $(searchForm.JANCodeTo).prop("disabled", true);
            $(searchForm.JANCodeList).prop("disabled", false);
            $JANCodeRangeArea.hide();
            $JANCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.JANCodeFrom).prop("disabled", false);
            $(searchForm.JANCodeTo).prop("disabled", false);
            $(searchForm.JANCodeList).prop("disabled", true);
            $JANCodeListArea.hide();
            $JANCodeRangeArea.show();
            break;
    }
}

/**
 * 仕入実績期間のラベル表示制御
 */
function asControlShiireLabel() {
    const $year = $("#dateShiireBaseDateTo_Y");
    const $month = $("#dateShiireBaseDateTo_M");
    const $day = $("#dateShiireBaseDateTo_D");
    if ($("[name=shiireAchievementsKbn]:checked").val() === "0") {
        $year.prop("disabled", true);
        $month.prop("disabled", true);
        $day.prop("disabled", true);
    } else {
        $year.prop("disabled", false);
        $month.prop("disabled", false);
        $day.prop("disabled", false);
    }
}

/**
 * 日付指定なしボタン
 */
function asClearDateBaseDate(vPrefix, vName) {
    $("#" + vPrefix + "_Y").val("");
    $("#" + vPrefix + "_M").val("");
    $("#" + vPrefix + "_D").val("");
    const $obj = aspit.getDateObj(vPrefix, vName);
    $obj.setWeekName();
}

/**
 * 食材コード・食材名称のラベル表示制御
 */
function asLabelControl() {
    const $shokuzaiCodeLabel = $("#shokuzaiCodeLabel");
    const $shokuzaiNameLabel = $("#shokuzaiNameLabel");
    const $kigyoNameArea = $("#kigyoNameArea");
    const kubun = $("input:radio[name=shokuzaiKubun]:checked").val();
    if (kubun === "2") {
        $shokuzaiCodeLabel.text("自社管理食材コード");
        $shokuzaiNameLabel.text("自社管理食材名称");
        $kigyoNameArea.addClass("display-none");
    } else {
        $shokuzaiCodeLabel.text("仕入先食材コード");
        $shokuzaiNameLabel.text("仕入先食材名称");
        $kigyoNameArea.removeClass("display-none");
    }
}

/**
 * 定型文セレクト表示制御
 *
 * @param vFlg true:変更時 false:初期読込時
 */
function asControlPhraseText(vFlg) {
    const $messageTextArea = $("#massageTextArea");
    const $hidPhraseSelect = $("#hidPhraseSelect");
    const $select = $("#fixedFormatSelect option:selected");
    const phraseText = $("#phraseText_" + $select.val()).val();
    const beforeText = $("#phraseText_" + $hidPhraseSelect.val()).val();
    const modifyText = $messageTextArea.val();

    if (vFlg) {
        if ($messageTextArea.val() !== beforeText) {
            if (confirm("入力途中のメッセージがありますが、変更してよろしいですか？")) {
                $messageTextArea.val(phraseText);
                $hidPhraseSelect.val($select.val());
            } else {
                $("#fixedFormatSelect option[value='" + $hidPhraseSelect.val() + "']").prop("selected",true);
                $messageTextArea.val(modifyText);
                return false;
            }
        } else {
            $messageTextArea.val(phraseText);
            $hidPhraseSelect.val($select.val());
        }
    } else {
        $hidPhraseSelect.val($select.val());
        $messageTextArea.val(phraseText);
    }
}

/**
 * 連絡先リストのメールアドレス表示制御
 *
 * @param vObj
 */

function asControlMailAddress(vObj) {
    const idName = vObj.attr("id");
    const array = idName.split("_");
    const shiiresakiCode = array[1];
    const addressCode = $("#" + idName + " option:selected").val();
    const mailAddress = $("#hidMailAddress_" + shiiresakiCode + "_" + addressCode).val();
    $("#mailAddress_" + shiiresakiCode).text(mailAddress);
    $("#postMailAddress_" + shiiresakiCode).val(mailAddress);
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
 * DBエラーが発生した場合に明細部を非表示にする。
 */
function asControlMessage() {
    const shokuzai = $("#resultCode_loadMeisai_shokuzai").val();
    const mail = $("#resultCode_loadMeisai_mail").val();
    const address = $("#resultCode_loadMeisai_address").val();

    const $messageText = $("#messageText");
    const $messageContainer = $("#messageContainer");
    const $detailArea_messageContent = $("#detailArea_messageContent");
    const $detailArea_addressMeisai = $("#detailArea_addressMeisai");
    const $detailArea_tableContent = $("#detailArea_tableContent");

    if (shokuzai === CODE_DB_ERROR || mail === CODE_DB_ERROR || address === CODE_DB_ERROR) {
        // 明細の領域3種類のどこかでDBエラーが発生している場合はDBエラーのメッセージを表示
        $messageText.html(aspit.lfToBr(getAspitMessage(CODE_DB_ERROR)));
        $messageContainer.removeClass("display-none");
        $detailArea_messageContent.addClass("display-none");
        $detailArea_addressMeisai.addClass("display-none");
        $detailArea_tableContent.addClass("display-none");
    } else if (shokuzai === CODE_SQL_TIMEOUT || mail === CODE_SQL_TIMEOUT || address === CODE_SQL_TIMEOUT) {
        // 明細の領域3種類のどこかでDBタイムアウトが発生している場合はタイムアウトのメッセージを表示
        $messageText.html(aspit.lfToBr(getAspitMessage(CODE_SQL_TIMEOUT)));
        $messageContainer.removeClass("display-none");
        $detailArea_messageContent.addClass("display-none");
        $detailArea_addressMeisai.addClass("display-none");
        $detailArea_tableContent.addClass("display-none");
    }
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
    asSaveCookie();

    //検索実行
    as_loadMeisai_shokuzai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {

    //食材コード：コードチェック(最大13桁)・大小比較チェック
    const shokuzaiCodeMethod = $(searchForm.shokuzaiCodeMethod).filter(":checked").val();
    const $shokuzaiCodeFrom = $(searchForm.shokuzaiCodeFrom);
    const $shokuzaiCodeTo = $(searchForm.shokuzaiCodeTo);
    const $shokuzaiCodeList = $(searchForm.shokuzaiCodeList);

    let shokuzaiCodeLabel;
    let shokuzaiNameLabel;
    if (WORK_USER_TYPE === USER_TYPE_HONBU) {
        shokuzaiCodeLabel = "企業食材コード";
        shokuzaiNameLabel = "企業食材名称";
    } else {
        shokuzaiCodeLabel = "仕入先食材コード";
        shokuzaiNameLabel = "仕入先食材名称";
    }

    switch (shokuzaiCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateStringCode($shokuzaiCodeFrom, shokuzaiCodeLabel, 13)) {
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.validateStringCode($shokuzaiCodeFrom, shokuzaiCodeLabel, 13)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateStringCode($shokuzaiCodeFrom, shokuzaiCodeLabel + "(開始)", 13)) {
                return false;
            }
            if (!aspit.validateStringCode($shokuzaiCodeTo, shokuzaiCodeLabel + "(終了)", 13)) {
                return false;
            }
            if (!aspit.validateCompareString($shokuzaiCodeFrom, $shokuzaiCodeTo, shokuzaiCodeLabel)) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            const shokuzaiCodeList = aspit.zenkakuToHankaku($shokuzaiCodeList.val());
            let xArray = shokuzaiCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $shokuzaiCodeList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (let xIdx = 0; xIdx < xArray.length; xIdx++) {
                const xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidStringCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, shokuzaiCodeLabel));
                        aspit.setFocus($shokuzaiCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 13)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, shokuzaiCodeLabel, "半角13文字"));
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
    const $shokuzaiName = $(searchForm.shokuzaiName);
    if (!aspit.validateMaxLength($shokuzaiName, shokuzaiNameLabel, 50)) {
        return false;
    }

    //JANコード：コードチェック(最大13桁)・大小比較チェック
    const JANCodeMethod = $(searchForm.JANCodeMethod).filter(":checked").val();
    const $JANCodeFrom = $(searchForm.JANCodeFrom);
    const $JANCodeTo = $(searchForm.JANCodeTo);
    const $JANCodeList = $(searchForm.JANCodeList);

    switch (JANCodeMethod) {
        case "1":
            //値指定
            if (!aspit.isValidNumericCode($JANCodeFrom.val())) {
                alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "JANコード"));
                return false;
            }
            if (!aspit.isValidMaxLength($JANCodeFrom.val(), 13)) {
                alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "JANコード", "半角" + "13文字"));
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.isValidNumericCode($JANCodeFrom.val())) {
                alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "JANコード"));
                return false;
            }
            if (!aspit.isValidMaxLength($JANCodeFrom.val(), 13)) {
                alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "JANコード", "半角" + "13文字"));
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.isValidNumericCode($JANCodeFrom.val())) {
                alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "JANコード(開始)"));
                return false;
            }
            if (!aspit.isValidNumericCode($JANCodeTo.val())) {
                alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "JANコード(終了)"));
                return false;
            }
            if (!aspit.validateCompareString($JANCodeFrom, $JANCodeTo, "JANコード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            const JANCodeList = aspit.zenkakuToHankaku($JANCodeList.val());
            let xArray_3 = JANCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray_3 = _.filter(xArray_3, function (str) {
                return (str !== "");
            });
            $JANCodeList.val(xArray_3.join("\n"));
            //次に配列要素を順番に入力値検証
            for (let xIdx = 0; xIdx < xArray_3.length; xIdx++) {
                const xTempValue = xArray_3[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidStringCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "JANコード"));
                        aspit.setFocus($JANCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 13)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "JANコード", "半角13文字"));
                        aspit.setFocus($JANCodeList);
                        return false;
                    }
                } else {
                    xArray_3.splice(xIdx, 1);
                }
            }
            if (xArray_3.length > 500) {
                alert("500件まで指定可能です");
                aspit.setFocus($JANCodeList);
                return false;
            }
            $JANCodeList.val(xArray_3.join("\n"));
            break;
    }

    // 日付妥当性チェック
    let dateArray = [
        ["dateHandlingBaseDate", "取扱食材基準日", false],
    ];

    if (WORK_USER_TYPE === USER_TYPE_HONBU) {
        dateArray.push(["dateShiireBaseDateFrom", "仕入実績期間（開始日）", false]);
        dateArray.push(["dateShiireBaseDateTo", "仕入実績期間（終了日）", false]);
    }

    for (let i in dateArray) {
        if (!aspit.validateDateByPrefix(dateArray[i][0], dateArray[i][1], false, dateArray[i][2])) {
            return false;
        }
    }

    if (WORK_USER_TYPE === USER_TYPE_HONBU) {
        // 仕入実績期間：大小比較チェック
        if (!aspit.validateCompareDateByPrefix("dateShiireBaseDateFrom", "dateShiireBaseDateTo", "仕入実績期間")) {
            return false;
        }
        // 仕入実績期間：終了日指定かつ開始日未指定チェック
        const $shiireBaseDateFrom = $("#dateShiireBaseDateFrom_Y");
        const $shiireBaseDateTo = $("#dateShiireBaseDateTo_Y");
        if ($shiireBaseDateFrom.val() === "" && $shiireBaseDateTo.val() !== "") {
            alert("仕入実績期間（終了日）で絞込みをする場合、仕入実績期間（開始日）の入力が必須となっています。");
            aspit.setFocus($shiireBaseDateFrom);
            return false;
        }

        const dayFrom = $("#dateShiireBaseDateFrom_D").val();
        const dayTo = $("#dateShiireBaseDateTo_D").val();
        const gyotaiVal = $("#gyotai option:selected").val();
        const chikuVal = $("#chiku option:selected").val();
        const tenpoVal = $("#tenpo option:selected").val();
        const bumonVal = $("#bumon option:selected").val();

        // 仕入実績期間無しで業態名・地区名・店舗名・部門名を選択することはできない
        if (dayFrom === "" && dayTo === "" && !(gyotaiVal === "0" && chikuVal === "0" && tenpoVal === "0" && bumonVal === "0")) {
            alert("仕入実績で絞込みをする場合、期間の入力が必須となっています。");
            return false;
        }

    }

    //チェックOK
    return true;
}

/**
 * レコード更新開始処理。
 *
 * @param vObj
 */
function asOnclickUpdateRecords(vObj) {

    let shokuzaiCode = "";
    let shokuzaiName = "";
    let targetCode = "";
    let targetName = "";
    let JANCode = "";
    let shokuzaiExistFlg = "0";
    let xButton;
    let xMode;
    const makerCode = $("#maker option:selected").val();

    if ($(vObj).hasClass("addMailList")) {
        xButton = "addMailList";
    } else if ($(vObj).hasClass("deleteMailList")) {
        xButton = "deleteMailList";
    } else {
        xButton = $(vObj).attr("id");
    }

    switch (xButton) {
        case "addMailList":
            shokuzaiCode = $(vObj).closest("tr").children("td").eq(0).children("label").text();
            shokuzaiName = $(vObj).closest("tr").children("td").eq(1).children("label").text();
            targetCode = $(vObj).closest("tr").children(".targetCode:hidden").val();
            targetName = $(vObj).closest("tr").children(".targetName:hidden").val();
            JANCode = $(vObj).closest("tr").children(".JANCode:hidden").val();
            xMode = "insert_single";
            break;
        case "deleteMailList":
            if (WORK_USER_TYPE === USER_TYPE_HONBU) {
                shokuzaiCode = $(vObj).closest("tr").children("td").eq(1).children("label").text();
                shokuzaiName = $(vObj).closest("tr").children("td").eq(2).children("label").text();
            } else {
                shokuzaiCode = $(vObj).closest("tr").children("td").eq(0).children("label").text();
                shokuzaiName = $(vObj).closest("tr").children("td").eq(1).children("label").text();
            }
            targetCode = $(vObj).closest("tr").children(".targetCode:hidden").val();
            targetName = $(vObj).closest("tr").children(".targetName:hidden").val();
            JANCode = $(vObj).closest("tr").children(".JANCode:hidden").val();
            shokuzaiExistFlg = $(vObj).closest("tr").children(".shokuzaiExistFlg:hidden").val();
            xMode = "delete_single";
            break;
        case "addNewShokuzai":
            // 入力チェック
            if (!afValidate_inputShokuzai()) {
                return;
            }
            const $selectShiiresaki = $("#shiiresaki_mail option:selected");
            shokuzaiCode = $("#shiiresakiShokuzaiCodeForm").val();
            shokuzaiName = $("#shiiresakiShokuzaiNameForm").val();
            targetCode = $selectShiiresaki.val();
            targetName = $selectShiiresaki.text();
            xMode = "insert_single_new";
            break;
        case "addMailList_all":
            xMode = "insert_all";
            if (!confirm("現在表示されている食材リストの内容が全て追加されますがよろしいですか？")) {
                return;
            }
            break;
        case "deleteMailList_all":
            xMode = "delete_all";
            if (!confirm("送信待ちリストの内容が全て削除されますがよろしいですか？")) {
                return;
            }
            break;
    }

    const xMergeData = [
        {"name": "shokuzaiCode", "value": shokuzaiCode},
        {"name": "shokuzaiName", "value": shokuzaiName},
        {"name": "targetCode", "value": targetCode},
        {"name": "targetName", "value": targetName},
        {"name": "JANCode", "value": JANCode},
        {"name": "makerCode", "value": makerCode},
        {"name": "mode", "value": xMode},
        {"name": "shokuzaiExistFlg", "value": shokuzaiExistFlg},
        {"name": "firstRowNumber", "value": $("#hidFirstRowNumber").val()},
        {"name": "lastRowNumber", "value": $("#hidLastRowNumber").val()},
    ];

    as_updateRecords(aspit.getFormData(meisaiForm_shokuzai, xMergeData, null));
}

/**
 * 入力食材の内容を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_inputShokuzai() {
    const $shokuzaiCode = $("#shiiresakiShokuzaiCodeForm");
    const $shokuzaiName = $("#shiiresakiShokuzaiNameForm");
    //仕入先食材コード：半角文字数チェック(13)
    if (!aspit.validateStringCode($shokuzaiCode, "仕入先食材コード", 13)) {
        return false;
    }
    //仕入先食材コード：入力済みチェック
    if (!aspit.validateNotEmpty($shokuzaiCode, "仕入先食材コード")) {
        return false;
    }

    //仕入先食材名称：全角文字数チェック(50)
    if (!aspit.validateMaxLength($shokuzaiName, "仕入先食材名称", 50)) {
        return false;
    }

    //仕入先食材名称：入力済みチェック
    if (!aspit.validateNotEmpty($shokuzaiName, "仕入先食材名称")) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * メール登録前チェック処理。
 *
 */
function asOnClick_sendMail() {

    const $massageTextArea = $("#massageTextArea");

    //メッセージ内容入力済みチェック
    if (!aspit.validateNotEmpty($massageTextArea, "メッセージの内容")) {
        return false;
    }

    if (!aspit.isValidMaxLength($massageTextArea.val(), 2500)) {
        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "メッセージの内容", "全角2500文字"));
        aspit.setFocus($massageTextArea);
        return false;
    }

    //改行コード「\n」を「\r\n」に置換
    const message = $massageTextArea.val().replace(/\n/g, "\r\n");
    const xMergeData = [
        {"name": "message", "value": message},
    ];

    as_insertMailRecords(aspit.getFormData(meisaiForm, xMergeData, null));
}

/**
 * loadMeisai_shokuzai用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadMeisai(vObj, vPaginatorName) {
    const xMergeData = [
        {"name": "createDateTime", "value": $("[name=createDateTime]").val()},
        {"name": "limit", "value": $("#loadMeisai_limit option:selected").val()},
        {"name": "page", "value": $("#loadMeisai_page option:selected").val()},
        {"name": "updateFlg", "value": "0"},
    ];

    //検索実行
    as_loadMeisai_shokuzai(aspit.getFormData(meisaiForm_shokuzai, xMergeData, vPaginatorName));
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisai_address(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadMeisai_address"
        , url: URL_LOAD_MEISAI_ADDRESS
        , data: vData
        , success: as_loadMeisai_address_success
        , error: as_loadMeisai_address_error
        , complete: as_loadMeisai_address_complete
    });
}

/**
 * as_loadMeisai_addressの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_address_success(responseText, textStatus, jqXHR) {
    const $sendMail = $("#commandSendMail");
    switch ($("#resultCode_loadMeisai_address").val() - 0) {
        case CODE_SUCCESSFUL:
            if ($("#resultCode_mail").val() - 0 === CODE_NO_RECORD) {
                $sendMail.addClass("display-none");
            } else {
                $sendMail.removeClass("display-none");
            }
            break;
        case CODE_NO_RECORD:
            $sendMail.addClass("display-none");
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            $sendMail.addClass("display-none");
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        case CODE_INSERT_NO_RECORD:
            $sendMail.addClass("display-none");
            asShowMainMessage("メール送信待ちリストに食材を登録してください。");
            break;
        default: //CODE_DB_ERROR
            $sendMail.addClass("display-none");
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

/**
 * as_loadMeisai_addressのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_address_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadMeisai_addressの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_address_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);

    $("#resultContainer").show();

    $("#detailArea_tableContent").removeClass("display-none");
    $("#detailArea_messageContent").removeClass("display-none");

    // メールアドレス表示制御
    $(".mailSelect").each(function(i, element){
        asControlMailAddress($(element));
    });

    asControlMessage();

    //検索条件入力部非表示化
    asToggleSearchBlock(false);

    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}


/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisai_shokuzai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#detailArea_tableContent").addClass("display-none");
    $("#detailArea_messageContent").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#divLoadMeisai_shokuzai"
        , name: "as_loadMeisai_shokuzai"
        , url: URL_LOAD_MEISAI_SHOKUZAI
        , data: vData
        , success: as_loadMeisai_shokuzai_success
        , error: as_loadMeisai_shokuzai_error
        , complete: as_loadMeisai_shokuzai_complete
    });
}

/**
 * as_loadMeisai_shokuzaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_shokuzai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisai_shokuzai").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#divLoadMeisai_shokuzai").show();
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
function as_loadMeisai_shokuzai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadMeisai_shokuzaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_shokuzai_complete(responseText, textStatus, jqXHR) {
    const xMergeData = [
        {"name": "makerCode", "value": $("[name=maker] option:selected").val()}
    ];
    as_loadMeisai_mail(aspit.getFormData(null, xMergeData, null));
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisai_mail(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#divLoadMeisai_mail"
        , name: "as_loadMeisai_mail"
        , url: URL_LOAD_MEISAI_MAIL
        , data: vData
        , success: as_loadMeisai_mail_success
        , error: as_loadMeisai_mail_error
        , complete: as_loadMeisai_mail_complete
    });
}

/**
 * as_loadMeisai_mailの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_mail_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_mail").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#divLoadMeisai_mail").show();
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
 * as_loadMeisai_mailのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_mail_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadMeisai_mailの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_mail_complete(responseText, textStatus, jqXHR) {
    const xMergeData = [
        {"name": "makerCode", "value": $("[name=maker] option:selected").val()}
    ];
    as_loadMeisai_address(aspit.getFormData(null, xMergeData, null));
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateRecords(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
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

            const xMergeData = [
                    {"name": "createDateTime", "value": $("[name=createDateTime]").val()},
                    {"name": "limit", "value": $("#loadMeisai_limit option:selected").val()},
                    {"name": "page", "value": $("#loadMeisai_page option:selected").val()},
                    {"name": "updateFlg", "value": "1"},
                ];
            as_loadMeisai_shokuzai(aspit.getFormData(null, xMergeData, null));
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_insertMailRecords(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_insertMailRecords"
        , url: URL_INSERT_MAIL
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);

            $("#detailArea_messageContent").addClass("display-none");
            $("#resultContainer").empty();
            $("#divLoadMeisai_shokuzai").empty();
            $("#divLoadMeisai_mail").empty();

            // 明細編集時の読込かどうかのﾌﾗｸﾞ
            $("#updateFlg").val("1");

        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
