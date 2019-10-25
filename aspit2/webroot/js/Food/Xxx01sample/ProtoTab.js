/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */

//TODO: 各プログラムではプロトタイプの処理の残骸が残らないようにしてください。

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} protoCodeFrom
 * @property {Object} protoCodeTo
 * @property {Object} protoCodeList
 * @property {Object} protoCodeMethod
 * @property {Object} protoName
 * @property {Object} protoAmount
 * @property {Object} rangeOfUpdateDate
 * @property {Object} pageLimit
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} downloadFileForm
 * @property {Object} fileName
 * @property {Object} isFileServer
 */

/**
 * 「プロトタイプ＋タブ」画面用JavaScriptファイル
 *
 * @version {History}
 */

//DateObj
var dateUpdateDateFrom;
var dateUpdateDateTo;
var dateRangeDateFrom;
//編集フラグ
//セレクトボックス用のDeferredインタフェース
var dfd_kigyoCode;
var dfd_tenpoPkey;

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version {History}
 */
function afOnloadOnce() { // jshint ignore:line
    if (!$("#criteriaTable").length) {
        //TODO: エラー画面で必要な処理がある場合ここに実装が必要です。
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                aspit.toggleSearchBlock();
                break;
            case "actionToggleOptionCriteria":
                //検索オプションの開閉（抽出条件コンテンツ）
                aspit.toggleTargetBlock($("#optionCriteria"), "検索オプション", $("#actionToggleOptionCriteriaText"), $("#actionToggleOptionCriteriaSymbol"));
                break;
            case "criteriaTab_1":
            case "criteriaTab_2":
            case "criteriaTab_3":
                //タブの切替（抽出条件コンテンツ）
                asOnClickTab(this);
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "img_updateDateFrom_calender":
                //更新日付(From)（抽出条件コンテンツ・カレンダー）
                dateUpdateDateFrom.openCalendar();
                break;
            case "img_updateDateTo_calender":
                //更新日付(To)（抽出条件コンテンツ・カレンダー）
                dateUpdateDateTo.openCalendar();
                break;
            case "img_rangeDateFrom_calender":
                //日付範囲(From)（抽出条件コンテンツ・カレンダー）
                dateRangeDateFrom.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                alert("検索ボタンは動作しません");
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
    dateUpdateDateFrom = aspit.getDateObj("updateDateFrom", "更新日付(From)");
    dateUpdateDateFrom.minYear = MIN_YEAR;
    dateUpdateDateFrom.maxYear = MAX_YEAR;
    dateUpdateDateFrom.layerLevel = 1;
    dateUpdateDateTo = aspit.getDateObj("updateDateTo", "更新日付(To)");
    dateUpdateDateTo.minYear = MIN_YEAR;
    dateUpdateDateTo.maxYear = MAX_YEAR;
    dateUpdateDateTo.layerLevel = 1;
    dateRangeDateFrom = aspit.getDateObj("rangeDateFrom", "日付範囲(From)");
    dateRangeDateFrom.minYear = MIN_YEAR;
    dateRangeDateFrom.maxYear = MAX_YEAR;
    dateRangeDateFrom.layerLevel = 1;
    dateRangeDateFrom.choiceCallback = asChangeRangeDate;
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    var $kigyoCode = $("#kigyoCode");
    //店舗セレクト用
    var tenpoCriteriaFactory = function () {
        if ($kigyoCode.length) {
            return {"kigyoCode": $kigyoCode.val()};
        } else {
            return {"kigyoCode": 0};
        }
    };
    dfd_tenpoPkey = aspit.createSelectboxDeferred("tenpo", "#tenpoPkey", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての店舗"
    }]);
    //企業セレクト用
    if ($kigyoCode.length) {
        var kigyoCriteriaFactory = function () {
            return {};
        };
        dfd_kigyoCode = aspit.createSelectboxDeferred("kigyo", "#kigyoCode", "code", "name", kigyoCriteriaFactory, null, false);

        //検索フォーム：企業セレクトの変更イベント
        $(document).on("change", "#kigyoCode", function () {
            dfd_tenpoPkey()
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                });
        });
    }

    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.apiSearch["tenpo"] = new AspitSearchTenpo();
    //店舗検索レイヤ表示
    $(document).on("click", "#idTenpoSearch", function () {
        aspit.openSearchLayer(1, "tenpo", "#tenpoPkey", "pkey", "name", tenpoCriteriaFactory);
    });

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=protoCodeMethod]", asChangeProtoCodeMethod);
    //検索フォーム：更新日付・範囲指定
    $(document).on("change", "#searchForm input[name=rangeOfUpdateDate]", asChangeRangeOfUpdateDate);
    //検索フォーム：更新日付・From～To
    $(document).on("change", "#updateDateFrom_Y, #updateDateFrom_M, #updateDateFrom_D", dateUpdateDateFrom.setWeekName);
    $(document).on("change", "#updateDateTo_Y, #updateDateTo_M, #updateDateTo_D", dateUpdateDateTo.setWeekName);
    //検索フォーム：日付範囲
    $(document).on("change", "#rangeDateFrom_Y, #rangeDateFrom_M, #rangeDateFrom_D, #rangeDateDays", asChangeRangeDate);

    return true;
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書き★
 *
 * @param vResetFlg リセット時のみtrue
 * @version {History}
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
    aspit.toggleSearchBlock(true);
    asChangeProtoCodeMethod();
    asChangeRangeOfUpdateDate();
    dateUpdateDateFrom.setWeekName();
    dateUpdateDateTo.setWeekName();
    asChangeRangeDate();

    //セレクトボックス全部クリア
    $("#kigyoCode, #tenpoPkey").empty();
    //セレクトボックス初期化処理
    if (dfd_kigyoCode) {
        //企業初期化
        //->店舗初期化
        //->処理待ち画像非表示化
        dfd_kigyoCode()
            .then(dfd_tenpoPkey)
            .fail(function () {
                asShowCriticalErrorMessage(CODE_DB_ERROR);
            })
            .always(aspit.closeLoadingWait);
    } else {
        //店舗初期化
        //->処理待ち画像非表示化
        dfd_tenpoPkey()
            .fail(function () {
                asShowCriticalErrorMessage(CODE_DB_ERROR);
            })
            .always(aspit.closeLoadingWait);
    }
    //TODO: ↑のように、aspit.closeLoadingWait()が呼び出されるように実装する必要があります。
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version {History}
 */
function afConfirmForPageClosing() { // jshint ignore:line
    return true;
}


/**
 * レイヤを非表示にする前に呼び出される処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @param vLayerLevel レイヤ階層値。１～３。
 * @returns {boolean} レイヤを非表示にする場合true、false時は中断
 * @version {History}
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    return true;
}

//----- 以下、画面固有関数

/**
 * 致命的エラーの表示処理。
 *
 * @param vCode エラーコード。
 */
function asShowCriticalErrorMessage(vCode) {
    //各種ボタンを無効化してメッセージを表示する
    $("#commandPreviewPdf, #commandPreviewFileServerPdf, #commandDownloadPdf, #commandDownloadFileServerPdf, #commandInsertNewData, #commandDownloadFile, #commandConfigurePdf, #actionToggleCriteria, #criteriaArea, #requestAdditionContainer").addClass("display-none");
    asShowMainMessage(getAspitMessage(vCode));
}

/**
 * タブ切替処理。
 *
 * @param {object} vObj 押下されたタブのオブジェクト
 * @version {History}
 */
function asOnClickTab(vObj) {
    var $criteriaArea = $("#criteriaArea");
    $criteriaArea.find(".criteria-tab-content").addClass("display-none");
    $criteriaArea.find(".criteria-tab-item-on").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $(vObj).addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
    switch (vObj.id) {
        case "criteriaTab_1":
            $("#criteriaTabContent_1").removeClass("display-none");
            break;
        case "criteriaTab_2":
            $("#criteriaTabContent_2").removeClass("display-none");
            break;
        case "criteriaTab_3":
            $("#criteriaTabContent_3").removeClass("display-none");
            break;
    }
}

/**
 * コード・指定方法の変更時処理。
 *
 * @version {History}
 */
function asChangeProtoCodeMethod() {
    var $protoCodeRangeArea = $("#protoCodeRangeArea");
    var $protoCodeListArea = $("#protoCodeListArea");
    switch ($(searchForm.protoCodeMethod).filter(":checked").val()) {
        case "1":
        case "3":
            //値指定 or 前方一致
            $(searchForm.protoCodeFrom).prop("disabled", false);
            $(searchForm.protoCodeTo).prop("disabled", true);
            $(searchForm.protoCodeList).prop("disabled", true);
            $protoCodeListArea.hide();
            $protoCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.protoCodeFrom).prop("disabled", true);
            $(searchForm.protoCodeTo).prop("disabled", true);
            $(searchForm.protoCodeList).prop("disabled", false);
            $protoCodeRangeArea.hide();
            $protoCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.protoCodeFrom).prop("disabled", false);
            $(searchForm.protoCodeTo).prop("disabled", false);
            $(searchForm.protoCodeList).prop("disabled", true);
            $protoCodeListArea.hide();
            $protoCodeRangeArea.show();
            break;
    }
}

/**
 * 更新日付・範囲指定の変更時処理。
 *
 * @version {History}
 */
function asChangeRangeOfUpdateDate() {
    var xIsRange = ($(searchForm.rangeOfUpdateDate).filter(":checked").val() === "1");
    $("#updateDateTo_Y, #updateDateTo_M, #updateDateTo_D").prop("disabled", !xIsRange).toggleClass("txtDisabled", !xIsRange);
    $("#img_updateDateTo_calender").toggle(xIsRange);
    $("#img_updateDateTo_calender_off").toggle(!xIsRange);
}

/**
 * 更新日付・範囲指定の変更時処理。
 *
 * @version {History}
 */
function asChangeRangeDate() {
    dateRangeDateFrom.setWeekName();
    var xMoment = moment(aspit.getDateByPrefix("rangeDateFrom"), "YYYY/MM/DD");
    if (xMoment.isValid()) {
        var xDiff = $("#rangeDateDays").val() - 1;
        xMoment.add("days", xDiff);
        $("#rangeDateTo").text(xMoment.format("YYYY年MM月DD日(ddd)"));
    } else {
        $("#rangeDateTo").text("");
    }
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version {History}
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}
