/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global scrollForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_GET_DENPYO_EXISTS: false */
/*global URL_BLANK: false */
/*global URL_LOAD_MEISAI_FOR_APPEND: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global MEISAI_MAX_COUNT: false */
/*global gotoTsf050InsertForm: false */
/*global gotoTsf050Form: false */
/*global gotoTsr140Form: false */

/**
 * 「仕入伝票一覧」画面用JavaScriptファイル
 *
 * @version Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成 by 白水
 * @version Rev 19.4.5   No.18_015 軽減税率対応(s-57) ロジックに合わせて実装追加 by 村井
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} denpyoNoFrom
 * @property {Object} denpyoNoTo
 * @property {Object} denpyoNoList
 * @property {Object} denpyoNoMethod
 * @property {Object} hacchuNouhinNoMethod
 * @property {Object} hacchuNouhinNo
 * @property {Object} hacchuNouhinNoList
 * @property {Object} pageLimit
 *
 * @typedef {Object} gotoTsf050InsertForm
 * @property {Object} shiireDate
 *
 * @typedef {Object} gotoTsf050Form
 * @property {Object} denpyoNo
 *
 * @typedef {Object} gotoTsr140Form
 */

//DateObj
var dateBaseDateFrom;
var dateBaseDateTo;
//編集フラグ
var isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
var dfd_kigyo;
var dfd_tenpo;
var dfd_bumon;
var dfd_shiiresaki;
var dfd_deliveryPattern;

// ポップアップウィンドウ
var windowTsf050;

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

            case "commandInsert":
                //新規登録（コマンドリスト）
                asActionInsert();
                break;
            case "commandGoToTsr140":
                //納品/返品明細書（コマンドリスト）
                if (afConfirmForPageClosing()) {
                    gotoTsr140Form.submit();
                }
                break;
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
            case "actionSearch":
                //検索
                asOnClick_loadMeisai();
                break;
            case "actionSearchOneDenpyo":
                //１伝票を表示する
                asOnClick_searchOneDenpyo();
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
            case "img_dateBaseDateFrom_calender":
                //仕入れ日From（カレンダー）
                dateBaseDateFrom.openCalendar();
                break;
            case "img_dateBaseDateTo_calender":
                //仕入れ日To（カレンダー）
                dateBaseDateTo.openCalendar();
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);

    });

    //画面を閉じるときにポップアップも閉じる
    $(window).on("unload", function () {
        if (windowTsf050) {
            windowTsf050.close();
        }
    });

    /*--------------------
     * DateObj取得
     */
    dateBaseDateFrom = aspit.getDateObj("dateBaseDateFrom", "仕入日From", "", MIN_YEAR, MAX_YEAR);
    dateBaseDateTo = aspit.getDateObj("dateBaseDateTo", "仕入日To", "", MIN_YEAR, MAX_YEAR);
    /*--------------------
     * 三角アイコン押下による伝票情報表示切替イベント割り当て
     */
    var xGetToggleTarget = function (vObj) {
        var xKey = $(vObj).data("key");
        return $("#denpyoMeisaiTable_" + xKey).find("tbody tr.detail-item-row");
    };
    aspit.addArrowButtonClickEvent(xGetToggleTarget);
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    var $kigyo = $("#kigyo");
    var $tenpo = $("#tenpo");
    //企業セレクト用
    if ($kigyo.length) {
        var kigyoCriteriaFactory = function () {
            return {};
        };
        dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "pkey", "name", kigyoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての企業"
        }]);
    } else {
        dfd_kigyo = aspit.createDummyDeferred();
    }
    //店舗セレクト用
    var tenpoCriteriaFactory = function () {
        var kigyoCode = $kigyo.val();
        return {
            "kigyoCode": kigyoCode
        };
    };
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, "", false, [{
        value: "",
        text: "全ての店舗"
    }]);
    //部門セレクト用
    var bumonCriteriaFactory = function () {
        var kigyoCode = $kigyo.val();
        var tenpoPKey = $tenpo.val();
        if (tenpoPKey) {
            //tenpoPKey = tenpoPKey.join(",");
        } else {
            tenpoPKey = "";
        }
        return {
            "kigyoCode": kigyoCode,
            "tenpoPKey": tenpoPKey,
            "nameOnly": 1
        };
    };
    dfd_bumon = aspit.createSelectboxDeferred("bumon", "#bumon", "name", "name", bumonCriteriaFactory, "0", false, [{
        value: "",
        text: "全ての部門"
    }]);
    //仕入先セレクト用
    var shiiresakiCriteriaFactory = function () {
        var kigyoCode = "0";
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        if (kigyoCode === "0") {
            kigyoCode = Math.floor(($tenpo.val() - 0) / 10000);
        }
        var tenpoCode = ($tenpo.val() - 0) % 10000;
        return {
            "kigyoCode": kigyoCode,
            "tenpoCode": tenpoCode,
            "excludeKenpinTrust": "1"
        };
    };
    dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresaki", "#shiiresaki", "code", "name", shiiresakiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての仕入先"
    }]);
    //配送パターンセレクト用
    var deliveryPatternCriteriaFactory = function () {
        var shiiresakiCode = $("#shiiresaki").val();
        return {
            "fixOnly": (shiiresakiCode === "0"),
            "shiiresakiCode": shiiresakiCode
        };
    };
    dfd_deliveryPattern = aspit.createSelectboxDeferred("shiiresakiDeliveryPattern", "#shiiresakiDeliveryPattern", "code", "name", deliveryPatternCriteriaFactory, "", false, [{
        value: "",
        text: "全ての配送パターン"
    }]);
    /*--------------------
     * 検索レイヤ表示用
     */
    //店舗検索レイヤ
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "pkey", "name", tenpoCriteriaFactory);
    //仕入先検索レイヤ
    aspit.addSearchLayer("shiiresaki", "#idShiiresakiSearch", 1, "#shiiresaki", "code", "name", shiiresakiCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //企業セレクトの変更イベント
    $(document).on("change", "#kigyo", function () {
        jQuery.when(dfd_tenpo().then(dfd_bumon), dfd_shiiresaki().then(dfd_deliveryPattern)).always(aspit.closeLoadingWait);
    });
    //店舗セレクトの変更イベント
    $(document).on("change", "#tenpo", function () {
        jQuery.when(dfd_bumon(), dfd_shiiresaki().then(dfd_deliveryPattern)).always(aspit.closeLoadingWait);
    });
    //仕入先セレクトの変更イベント
    $(document).on("change", "#shiiresaki", function () {
        jQuery.when(dfd_deliveryPattern()).always(aspit.closeLoadingWait);
    });
    //仕入日ラジオボタン
    $(document).on("change", "#searchForm input[name=dateMethod]", asToggleDateMethod);
    //伝票番号ラジオボタン
    $(document).on("change", "#searchForm input[name=denpyoNoMethod]", asToggleDenpyoNoSearch);
    //発注書兼納品書番号ラジオボタン
    $(document).on("change", "#searchForm input[name=hacchuNouhinNoMethod]", asToggleHacchuNouhinNoSearch);
    //備考ラジオボタン
    $(document).on("change", "#searchForm input[name=existsRemarks]", asToggleRemarksNoSearch);
    //仕入日From
    $(document).on("change", "#dateBaseDateFrom_Y, #dateBaseDateFrom_M, #dateBaseDateFrom_D", dateBaseDateFrom.setWeekName);
    //仕入日To
    $(document).on("change", "#dateBaseDateTo_Y, #dateBaseDateTo_M, #dateBaseDateTo_D", dateBaseDateTo.setWeekName);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", function () {
        /*明細上部から明細下部へセレクトボックスの値を同期*/
        $("#loadMeisai_bottom_page").val($("#loadMeisai_page").val());
        $("#loadMeisai_bottom_limit").val($("#loadMeisai_limit").val());
        /*遷移開始*/
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>の変更イベント(明細下部)
    $(document).on("change", "#loadMeisai_bottom_page, #loadMeisai_bottom_limit", function () {
        /*明細下部から明細上部へセレクトボックスの値を同期*/
        $("#loadMeisai_page").val($("#loadMeisai_bottom_page").val());
        $("#loadMeisai_limit").val($("#loadMeisai_bottom_limit").val());
        /*遷移開始*/
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit, #loadMeisai_bottom_page, #loadMeisai_bottom_limit", function () {
        this.prevValue = this.value;
    });
    //明細部：伝票リンククリック時イベント
    $(document).on("click", ".action-goto-tsf050", function () {
        // 一伝票の取得
        var kigyoCode = $(this).data("kigyo");
        var denpyoNo = $(this).data("number");
        as_gotoTsf050(kigyoCode, denpyoNo);
    });
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", function () {
        isModified_meisaiForm = true;
    });

    /*--------------------
     * スクロールイベント割り当て
     *
     * ※スマートフォンの場合のみ有効
     */
    if (aspit.isSmartphone()) {
        $(document).scroll(function () {
            asScroll_loadMeisai();
        });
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
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    $("input[name=kingakuDisplayKubun]").val([aspit.loadCookie("kingakuDisplayKubun", 0)]);
    $("input[name=display_taxIncluded]").val([aspit.loadCookie("display_taxIncluded", 0)]);
    $("input[name=display_uchizeiIncluded]").val([aspit.loadCookie("display_uchizeiIncluded", 1)]);
    $("input[name=display_taxExcluded]").val([aspit.loadCookie("display_taxExcluded", 0)]);

    //表示制御
    asToggleSearchBlock(true);
    asToggleDateMethod();
    asToggleDenpyoNoSearch();
    asToggleRemarksNoSearch();
    asToggleHacchuNouhinNoSearch();
    // 曜日の表示
    dateBaseDateFrom.setWeekName();
    dateBaseDateTo.setWeekName();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandDummy").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    dfd_kigyo()
        .then(function () {
            return jQuery.when(dfd_tenpo().then(dfd_bumon(), dfd_shiiresaki().then(dfd_deliveryPattern)));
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
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "仕入伝票一覧"))) {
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
 * 新規登録コマンドボタン押下時の処理。
 *
 */
function asActionInsert() {
    aspit.scrollTop();

    if (!afValidate_actionInsert()) {
        return false;
    }
    if (afConfirmForPageClosing()) {
        //パラメーターのセット
        // 企業CD
        var $kigyo = $("#kigyo");
        if ($kigyo.length) {
            $(gotoTsf050InsertForm.kigyoCode).val($kigyo.val());
        }
        // 店舗CD
        var $tenpo = $("#tenpo");
        if ($tenpo.length) {
            $(gotoTsf050InsertForm.tenpoCode).val(($tenpo.val() - 0) % 10000);
        }
        // 部門CD
        var $bumon = $("#bumon");
        if ($bumon.length) {
            $(gotoTsf050InsertForm.bumonName).val($bumon.val());
        }
        // 仕入先CD
        var $shiiresaki = $("#shiiresaki");
        if ($shiiresaki.length) {
            $(gotoTsf050InsertForm.shiiresakiCode).val($shiiresaki.val());
        }
        // 仕入日
        var $shiireDate = $("[name=dateBaseDateFrom]");
        if ($shiireDate.length) {
            $(gotoTsf050InsertForm.shiireDate).val(aspit.getDateByPrefix("dateBaseDateFrom"));
        }
        // fcmode
        if ($("#fcmode").val() === "2") {
            var url = $(gotoTsf050InsertForm).attr("action");
            url = url.replace("?fcmode=2", "") + "?fcmode=2";
            $(gotoTsf050InsertForm).attr("action", url);
        }
        gotoTsf050InsertForm.submit();
    }
}

/**
 * 新規登録コマンドボタン押下時の処理。
 *
 */
function afValidate_actionInsert() {
    //企業名必須チェック
    var $kigyo = $("#kigyo");
    if ($kigyo.length) {
        if ($kigyo.val() === "0") {
            alert("新規登録時は企業名（E）を選択してください。");
            aspit.setFocus($kigyo);
            return false;
        }
    }

    // 年入力を全角→半角に
    var $dateBaseDateFrom_Y = $("#dateBaseDateFrom_Y");
    $dateBaseDateFrom_Y.val(aspit.zenkakuToHankaku($dateBaseDateFrom_Y.val()));
    var $dateBaseDateTo_Y = $("#dateBaseDateTo_Y");
    $dateBaseDateTo_Y.val(aspit.zenkakuToHankaku($dateBaseDateTo_Y.val()));
    //日付の妥当性チェック
    if (!aspit.validateDateByPrefix("dateBaseDateFrom", "仕入日(開始)", true, false, MIN_YEAR, MAX_YEAR)) {
        return false;
    }
    if (!aspit.validateDateByPrefix("dateBaseDateTo", "仕入日(終了)", true, false, MIN_YEAR, MAX_YEAR)) {
        return false;
    }
    //日付大小チェック
    if (!aspit.validateCompareDateByPrefix("dateBaseDateFrom", "dateBaseDateTo", "仕入日")) {
        return false;
    } // チェックOK

    return true;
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
        //見出し行生成
        FixedMidashi.create();
        aspit.toggleSearchBlock(vFlg);
    }
}

/**
 * 日付指定・指定方法の変更時処理。
 */
function asToggleDateMethod() {
    var $img_dateBaseDateTo_calender = $("#img_dateBaseDateTo_calender");
    var $img_dateBaseDateTo_calender_off = $("#img_dateBaseDateTo_calender_off");
    var $dateBaseDateToBlock = $("#dateBaseDateToBlock");

    switch ($(searchForm.dateMethod).filter(":checked").val()) {
        case "1":
            //単日指定
            $dateBaseDateToBlock.addClass("display-none");
            $(searchForm.dateBaseDateTo_Y).prop("disabled", true);
            $(searchForm.dateBaseDateTo_M).prop("disabled", true);
            $(searchForm.dateBaseDateTo_D).prop("disabled", true);
            $img_dateBaseDateTo_calender.hide();
            $img_dateBaseDateTo_calender_off.show();
            break;
        case "4":
            //範囲指定
            $dateBaseDateToBlock.removeClass("display-none");
            $(searchForm.dateBaseDateTo_Y).prop("disabled", false);
            $(searchForm.dateBaseDateTo_M).prop("disabled", false);
            $(searchForm.dateBaseDateTo_D).prop("disabled", false);
            $img_dateBaseDateTo_calender.show();
            $img_dateBaseDateTo_calender_off.hide();
            break;
    }
}

/**
 * 伝票番号・指定方法の変更時処理。
 */
function asToggleDenpyoNoSearch() {
    var $denpyoNoRangeArea = $("#denpyoNoRangeArea");
    var $denpyoNoListArea = $("#denpyoNoListArea");
    var $oneDenpyoButton = $("#actionSearchOneDenpyo");

    switch ($(searchForm.denpyoNoMethod).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.denpyoNoFrom).prop("disabled", false);
            $(searchForm.denpyoNoTo).prop("disabled", true);
            $(searchForm.denpyoNoList).prop("disabled", true);
            $denpyoNoListArea.hide();
            $denpyoNoRangeArea.show();
            $oneDenpyoButton.show();
            break;
        case "2":
            //複数指定
            $(searchForm.denpyoNoFrom).prop("disabled", true);
            $(searchForm.denpyoNoTo).prop("disabled", true);
            $(searchForm.denpyoNoList).prop("disabled", false);
            $denpyoNoRangeArea.hide();
            $oneDenpyoButton.hide();
            $denpyoNoListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.denpyoNoFrom).prop("disabled", false);
            $(searchForm.denpyoNoTo).prop("disabled", false);
            $(searchForm.denpyoNoList).prop("disabled", true);
            $denpyoNoListArea.hide();
            $denpyoNoRangeArea.show();
            $oneDenpyoButton.hide();
            break;
    }
}

/**
 * 発注書兼納品書No.・指定方法の変更時処理。
 */
function asToggleHacchuNouhinNoSearch() {
    var $rangeArea = $("#hacchuNouhinNoRangeArea");
    var $listArea = $("#hacchuNouhinNoListArea");

    switch ($("[name='hacchuNouhinNoMethod']:checked").val()) {
        case "1":
            //値指定
            $listArea.addClass("display-none");
            $rangeArea.removeClass("display-none");
            break;
        case "2":
            //複数指定
            $rangeArea.addClass("display-none");
            $listArea.removeClass("display-none");
            break;
    }
}

/**
 * 備考・指定方法の変更時処理。
 *
 */
function asToggleRemarksNoSearch() {
    switch ($("#searchForm input[name=existsRemarks]").filter(":checked").val()) {
        case "1":
            //有
            $(searchForm.remarksText).prop("disabled", false);
            $(searchForm.remarksMethod).prop("disabled", false);
            break;
        case "9":
        //全て
        case "0":
            //無
            $(searchForm.remarksText).prop("disabled", true);
            $(searchForm.remarksMethod).prop("disabled", true);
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
    aspit.saveCookie("kingakuDisplayKubun", $("input[name=kingakuDisplayKubun]:checked").val());
    aspit.saveCookie("display_taxIncluded", $("input[name=display_taxIncluded]").prop("checked") ? 1 : 0);
    aspit.saveCookie("display_uchizeiIncluded", $("input[name=display_uchizeiIncluded]").prop("checked") ? 1 : 0);
    aspit.saveCookie("display_taxExcluded", $("input[name=display_taxExcluded]").prop("checked") ? 1 : 0);

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    var xArray;
    var xIdx;
    var xTempValue;

    // 年入力を全角→半角に
    var $dateBaseDateFrom_Y = $("#dateBaseDateFrom_Y");
    $dateBaseDateFrom_Y.val(aspit.zenkakuToHankaku($dateBaseDateFrom_Y.val()));
    var $dateBaseDateTo_Y = $("#dateBaseDateTo_Y");
    $dateBaseDateTo_Y.val(aspit.zenkakuToHankaku($dateBaseDateTo_Y.val()));
    //日付の妥当性チェック
    if (!aspit.validateDateByPrefix("dateBaseDateFrom", "仕入日(開始)", true, false, MIN_YEAR, MAX_YEAR)) {
        return false;
    }
    if (!aspit.validateDateByPrefix("dateBaseDateTo", "仕入日(終了)", true, false, MIN_YEAR, MAX_YEAR)) {
        return false;
    }

    //日付大小チェック
    if ($(searchForm.dateMethod).filter(":checked").val() !== "1") {
        if (!aspit.validateCompareDateByPrefix("dateBaseDateFrom", "dateBaseDateTo", "仕入日")) {
            return false;
        }
    }

    //伝票番号チェック(最大8桁)・大小比較チェック
    var denpyoNoMethod = $(searchForm.denpyoNoMethod).filter(":checked").val();
    var $denpyoNoFrom = $(searchForm.denpyoNoFrom);
    var $denpyoNoTo = $(searchForm.denpyoNoTo);
    var $denpyoNoList = $(searchForm.denpyoNoList);
    aspit.modifyZenkakuToHankaku($denpyoNoFrom);
    aspit.modifyZenkakuToHankaku($denpyoNoTo);
    switch (denpyoNoMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($denpyoNoFrom, "伝票番号", 8)) {
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.validateNumericCode1($denpyoNoFrom, "伝票番号", 8)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($denpyoNoFrom, "伝票番号(開始)", 8)) {
                return false;
            }
            if (!aspit.validateNumericCode1($denpyoNoTo, "伝票番号(終了)", 8)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($denpyoNoFrom, $denpyoNoTo, "伝票番号")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            var denpyoNoList = aspit.zenkakuToHankaku($denpyoNoList.val());
            xArray = denpyoNoList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $denpyoNoList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (xIdx = 0; xIdx < xArray.length; xIdx++) {
                xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "伝票番号"));
                        aspit.setFocus($denpyoNoList);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, "伝票番号", 1));
                        aspit.setFocus($denpyoNoList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 8)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "伝票番号", "半角8文字"));
                        aspit.setFocus($denpyoNoList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 500) {
                alert("500件まで指定可能です");
                aspit.setFocus($denpyoNoList);
                return false;
            }
            $denpyoNoList.val(xArray.join("\n"));
            break;
    }

    //発注書兼納品書No.
    var $hacchuNouhinNoMethod = $(searchForm.hacchuNouhinNoMethod);
    var hacchuNouhinNoMethod = $hacchuNouhinNoMethod.filter(":checked").val();
    var $hacchuNouhinNo = $(searchForm.hacchuNouhinNo);
    var $hacchuNouhinNoList = $(searchForm.hacchuNouhinNoList);
    if ($hacchuNouhinNoMethod.length) {
        switch (hacchuNouhinNoMethod) {
            case "1":
                //値指定
                aspit.modifyZenkakuToHankaku($hacchuNouhinNo);
                if (!aspit.validateNumericCode1($hacchuNouhinNo, "発注書兼納品書番号", 12)) {
                    return false;
                }
                break;
            case "2":
                //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
                var hacchuNouhinNoList = aspit.zenkakuToHankaku($hacchuNouhinNoList.val());
                xArray = hacchuNouhinNoList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
                xArray = _.filter(xArray, function (str) {
                    return (str !== "");
                });
                $hacchuNouhinNoList.val(xArray.join("\n"));
                //次に配列要素を順番に入力値検証
                for (xIdx = 0; xIdx < xArray.length; xIdx++) {
                    xTempValue = xArray[xIdx].trim();
                    if (xTempValue !== "") {
                        if (!aspit.isValidNumericCode(xTempValue)) {
                            alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "発注書兼納品書番号"));
                            aspit.setFocus($hacchuNouhinNoList);
                            return false;
                        }
                        if (xTempValue - 0 < 1) {
                            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, "発注書兼納品書番号", 1));
                            aspit.setFocus($hacchuNouhinNoList);
                            return false;
                        }
                        if (!aspit.isValidMaxLength(xTempValue, 12)) {
                            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "発注書兼納品書番号", "半角12文字"));
                            aspit.setFocus($hacchuNouhinNoList);
                            return false;
                        }
                    } else {
                        xArray.splice(xIdx, 1);
                    }
                }
                if (xArray.length > 500) {
                    alert("500件まで指定可能です");
                    aspit.setFocus($hacchuNouhinNoList);
                    return false;
                }
                $denpyoNoList.val(xArray.join("\n"));
                break;
        }
    }

    //備考
    var $remarks = $("#remarksText");
    if ($remarks.length) {
        if ($remarks.val() !== "") {
            //備考：最大長チェック
            if (!aspit.validateMaxLength($remarks, "備考", 100, {"removeComma": true})) {
                return false;
            }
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
    //スマートフォン用の明細追加可否フラグを立てる
    appendable_loadMeisai = true;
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
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        case CODE_SEARCHED_RECORD_LIMIT_OVER:
            asShowMainMessage(getAspitMessage(CODE_SEARCHED_RECORD_LIMIT_OVER, MEISAI_MAX_COUNT));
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

//endregion

//region 「１伝票を表示する」用の関数

/**
 * actionSearchOneDenpyoのボタン押下時処理
 *
 */
function asOnClick_searchOneDenpyo() {
    aspit.scrollTop();
    //入力検索条件を検証する
    if (!afValidate_searchOneDenpyo()) {
        return;
    }
    // 表示されているポップアップがあれば閉じる
    if (windowTsf050 && !windowTsf050.closed) {
        windowTsf050.close();
    }
    // 検索処理
    var $kigyo = $("#kigyo");
    var kigyoCode;
    if ($kigyo.length) {
        kigyoCode = $kigyo.val();
    } else {
        kigyoCode = 0;
    }
    as_searchOneDenpyo(kigyoCode, $("#denpyoNoFrom").val());
}

/**
 * actionSearchOneDenpyoのボタン押下時のバリデーション処理
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_searchOneDenpyo() {
    //企業名必須チェック
    var $kigyo = $("#kigyo");
    if ($kigyo.length) {
        if ($kigyo.val() === "0") {
            alert("伝票表示時は企業名（E）を選択してください。");
            aspit.setFocus($kigyo);
            return false;
        }
    }

    //伝票番号
    // 必須チェック
    var $denpyoNoFrom = $(searchForm.denpyoNoFrom);
    aspit.modifyZenkakuToHankaku($denpyoNoFrom);
    if (!aspit.validateNotEmpty($denpyoNoFrom, "伝票番号")) {
        return false;
    }
    // 数値チェック
    if (!aspit.validateNumericCode1($denpyoNoFrom, "伝票番号", 8)) {
        return false;
    } //チェックOK

    return true;
}

/**
 * 一伝票の取得
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function as_searchOneDenpyo(kigyo, denpyoNo) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    // 伝票存在チェック
    var xMergeData = [
        {"name": "kigyo", "value": kigyo},
        {"name": "denpyoNo", "value": denpyoNo}
    ];
    var xData = aspit.getFormData(null, xMergeData, null);

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "dfd_getKigyoData"
        , url: URL_GET_DENPYO_EXISTS //tsf040/getDenpyoExists
        , data: xData
        , success: function (json) {
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    // 伝票データありの場合
                    as_gotoTsf050(kigyo, denpyoNo);
                    break;
                case CODE_NO_RECORD:
                    // 伝票データなしの場合
                    alert("対象伝票がありません。再度検索してください。");
                    aspit.setFocus($("#denpyoNoFrom"));
                    break;
                default:
                    //エラー
                    asShowMainMessage(json.resultMessage);
                    break;
            }
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            // 共通後処理
            aspit.closeLoadingWait();
        }
    });

}

/**
 * 伝票表示画面への遷移
 * tsf050 へ遷移
 *
 * @param kigyoCode 企業CD
 * @param denpyoNo 伝票番号
 */
function as_gotoTsf050(kigyoCode, denpyoNo) {
    //パラメーターのセット
    $(gotoTsf050Form.kigyoCode).val(kigyoCode);
    $(gotoTsf050Form.denpyoNo).val(denpyoNo);
    // fcmode
    if ($("#fcmode").val() === "2") {
        var url = $(gotoTsf050Form).attr("action");
        url = url.replace("?fcmode=2", "") + "?fcmode=2";
        $(gotoTsf050Form).attr("action", url);
    }
    $(gotoTsf050Form).attr("target", "popupTsf050");
    windowTsf050 = aspit.openWindow(URL_BLANK, "popupTsf050", 1000, 680);
    gotoTsf050Form.submit();
}

//endregion

//region スマートフォンの場合のみ有効な関数

//同時実行抑止のための、明細追加可否フラグ
var appendable_loadMeisai = false;

/**
 * loadMeisai用のスクロール時処理
 */
function asScroll_loadMeisai() {
    if (aspit.isSmartphone()) {
        var $window = $(window);
        if (appendable_loadMeisai) {
            if ($(document).height() - screen.height < $window.scrollTop()) {
                //画面下端への到達時
                var randomTimeout = Math.random() * 10 + 1;
                setTimeout(function () {
                    if (appendable_loadMeisai) {
                        appendable_loadMeisai = false;
                        //明細データの追加処理呼び出し
                        as_loadMeisai_forAppend(aspit.getFormData(scrollForm, null, "next"));
                    }
                }, randomTimeout);
            }
        }
        //ボタン領域の表示位置制御
        $("#buttonArea_loadMeisai").toggleClass("bottom-fixed", $window.scrollTop() > 40);
    }
}

/**
 * loadMeisai用の明細データの追加処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisai_forAppend(vData) {
    var $loadingWait = $("#loadingWait_loadMeisai");
    var $endBlock = $("#endBlock_loadMeisai");
    //明細部処理待ち画像表示
    $loadingWait.removeClass("display-none");
    //Ajax呼び出し
    aspit.ajaxHtml({
        name: "as_loadMeisai_forAppend"
        , url: URL_LOAD_MEISAI_FOR_APPEND
        , data: vData
        , success: function (responseHtml) {
            var $temp = $("<div>").append(responseHtml);
            var resultCode = $temp.find(".resultCode").val() - 0;
            var page = $temp.find(".page").val() - 0;

            switch (resultCode) {
                case CODE_SUCCESSFUL:
                    //読込HTMLを追加
                    $loadingWait.before(responseHtml);
                    //ページを更新
                    $(scrollForm.page).val(page);
                    //明細部処理待ち画像非表示
                    $loadingWait.addClass("display-none");
                    //明細追加可否フラグを追加可に戻す
                    appendable_loadMeisai = true;
                    break;
                case CODE_NO_RECORD:
                    // データ無し：スクロール処理の終了
                    //終了ブロックを表示
                    $endBlock.removeClass("display-none");
                    //明細部処理待ち画像非表示
                    $loadingWait.addClass("display-none");
                    break;
                default:
                    // エラー時
                    as_loadMeisai_forAppend_error(resultCode);
                    break;
            }
        }
        , error: function () {
            as_loadMeisai_forAppend_error(CODE_DB_ERROR);
        }
    });
}

/**
 * as_loadMeisai_forAppendのエラー時処理。
 *
 * @param code エラーメッセージのコード
 */
function as_loadMeisai_forAppend_error(code) {
    $("#resultContainer").empty().hide();
    var message = getAspitMessage(code);
    asShowMainMessage(message);
    asToggleSearchBlock(false);
}

//endregion
