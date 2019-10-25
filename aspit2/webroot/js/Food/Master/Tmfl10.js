/*global formBackToMenu: false */
/*global formRebateCheckWindow: false */
/*global searchForm: false */
/*global meisaiForm: false */
/*global insertForm: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global URL_LOAD_VIEW02: false */
/*global URL_LOAD_VIEW03: false */
/*global URL_INSERT: false */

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
 * @property {Object} dateBaseDate
 * @property {Object} extractionNotConfigured
 * @property {Object} nonDisplayMeisai_Shiiresaki
 * @property {Object} nonDisplayMeisai_Daibunrui
 * @property {Object} nonDisplayMeisai_Shokuzai
 * @property {Object} displayHandlingEndShokuzai
 * @property {Object} displayRebateRate
 * @property {Object} displaySettings
 */

/**
 * 「割戻設定」画面用JavaScriptファイル
 *
 * このファイルの修正時はconfig\aspit-global-function.phpを更新すること！！
 *
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */

//DateObj
var dateBaseDate;
//編集フラグ
var isModified_insertForm;
//セレクトボックス用のDeferredインタフェース
var dfd_shiiresakiCode;

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function afOnloadOnce() { // jshint ignore:line
    if (!$("#criteriaTable").length) {
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button", function () {
        $(".text-button, .image-button").prop("disabled", true);
        switch (this.id) {
            case "commandBackToMenu":
                //メニューに戻る（コマンドリスト）
                if (aspit.isFunction(afConfirmForPageClosing) && !afConfirmForPageClosing()) {
                    break;
                }
                formBackToMenu.submit();
                break;
            case "commandRebateCheckWindow":
                //割戻確認画面（コマンドリスト）
                formRebateCheckWindow.submit();
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                aspit.toggleSearchBlock();
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "img_dateBaseDate_calender":
                //基準日（抽出条件コンテンツ・カレンダー） '%>
                dateBaseDate.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClickSearchExecute();
                break;
            case "meisai_first":
            case "meisaiUnder_first":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "first");
                break;
            case "meisai_prev":
            case "meisaiUnder_prev":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "prev");
                break;
            case "meisai_next":
            case "meisaiUnder_next":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "next");
                break;
            case "meisai_last":
            case "meisaiUnder_last":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "last");
                break;
            case "meisai_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.deleteFlag").prop("checked", true);
                break;
            case "meisai_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.deleteFlag").prop("checked", false);
                break;
            case "actionResetInsert":
                //[割戻設定レイヤ]入力リセット
                if (isModified_insertForm) {
                    if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                        break;
                    }
                }
                asReloadView03Layer(this);
                break;
            case "actionRowInsert":
                //[割戻設定レイヤ]行追加
                asOnClickRowInsert();
                break;
            case "actionRowDelete":
                //[割戻設定レイヤ]行削除
                asOnClickRowDelete(this);
                break;
            case "actionInsert":
                //[割戻設定レイヤ]登録
                asOnClickInsertData();
                break;

        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * DateObj取得
     */
    dateBaseDate = aspit.getDateObj("dateBaseDate", "基準日");
    dateBaseDate.minYear = MIN_YEAR;
    dateBaseDate.maxYear = MAX_YEAR;
    dateBaseDate.layerLevel = 1;
    dateBaseDate.choiceCallback = function () {
        //カレンダでの日付決定後は日付セレクトのどれか(今回は年)のchangeイベントを発火させる
        $("#dateBaseDate_Y").change();
    };
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */

    //仕入先セレクト用
    var shiiresakiCriteriaFactory = function () {
        return {"flagRefineOnlyKigyo": "1"};
    };
    dfd_shiiresakiCode = aspit.createSelectboxDeferred("shiiresaki", "#shiiresaki", "code", "name", shiiresakiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての仕入先"
    }]);

    //大分類セレクト用
    var daibunruiCriteriaFactory = function () {
        return {};
    };
    dfd_daibunruiCode = aspit.createSelectboxDeferred("daibunrui", "#daibunrui", "pkey", "name", daibunruiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての大分類"
    }]);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：(全ての検索条件)
    $(document).on("change", "#searchForm input , #searchForm select", function () {
        $("input[name=holdPageNum_updateRebateSettings]").val(0);
    });
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=shokuzaiCodeMethod]", asChangeShokuzaiCodeMethod);
    //検索フォーム：基準日
    $(document).on("change", "#dateBaseDate_Y, #dateBaseDate_M, #dateBaseDate_D", dateBaseDate.setWeekName);
    //検索フォーム：基準日(時点or以降セレクト)
    $(document).on("change", "select[name=baseDateLater]", asChangeBaseDateLater);

    //検索フォーム：対象設定
    $(document).on("change", "input[name=extractionNotConfigured]", asChangeExtractionNotConfigured);

    //検索画面にフォーカスが当たっている場合にEnterキー押下で検索実行
    // noinspection SpellCheckingInspection
    $(document).on("keydown", "#searchForm", function (e) {
        // EnterKey && 食材コードテキストエリア(改行可)以外のフォーカス && 検索レイヤも立ち上がっていない場合
        var xFocusObj = $(":focus");
        if (e.keyCode === 13 && xFocusObj.attr("id") !== "shokuzaiCodeList" && $("#layerLevel1Background").css("display") === "none") {
            xFocusObj.blur();
            $("#actionSearch").click();
        }
    });

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント(明細上部)
    $(document).on("change", "#meisai_page, #meisai_limit", function () {
        /* 明細上部から明細下部へセレクトボックスの値を同期 */
        $("#meisaiUnder_page").val($("#meisai_page").val());
        $("#meisaiUnder_limit").val($("#meisai_limit").val());
        /* 遷移開始 */
        asStartMeisaiPagination(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>の変更イベント(明細下部)
    $(document).on("change", "#meisaiUnder_page, #meisaiUnder_limit", function () {
        /* 明細下部から明細上部へセレクトボックスの値を同期 */
        $("#meisai_page").val($("#meisaiUnder_page").val());
        $("#meisai_limit").val($("#meisaiUnder_limit").val());
        /* 遷移開始 */
        asStartMeisaiPagination(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#meisai_page, #meisai_limit , #meisaiUnder_page, #meisaiUnder_limit", function () {
        this.prevValue = this.value;
    });
    //明細部：食材名称クリック時イベント
    $(document).on("click", ".rebateSettingLayerOpen", function () {
        var sendArray = $(this).find(".rebateSettingsInfo").toArray();
        asOnClickInsertNewData(sendArray);
    });

    /*--------------------
     * 割戻設定レイヤイベント割り当て
     */

    //割戻設定レイヤフォーム：上位設定の表示トグル
    $(document).on("click", "#upperSettingToggle", asToggleUpperSettingRow);

    //割戻設定レイヤフォーム：適用開始日・適用終了日（カレンダー）
    $(document).on("click", "#insertForm .image-calender", function () {
        afDateObjectOnInsertForm(this).openCalendar();
    });

    //割戻設定レイヤフォーム：編集フラグの有効可
    $(document).on("change", "#insertForm input, #insertForm select", function () {
        isModified_insertForm = true;
    });

    //割戻設定レイヤフォーム：編集フラグの有効可
    $(document).on("change", ".rebate-setting-value-area", function () {
        if ($(this).parent().find(".setting-unit").val() === "3") {
            asCalculateRebateSetting(this);
        }
    });

    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.addSearchLayer("shiiresaki", "#idShiiresakiSearch", 1, "#shiiresaki", "code", "name", shiiresakiCriteriaFactory);
    aspit.addSearchLayer("daibunrui", "#idDaibunruiSearch", 1, "#daibunrui", "pkey", "name", daibunruiCriteriaFactory);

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
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }
    //クッキー値の適用
    //・表示件数
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    //・取扱食材・割戻率・設定内容  チェックボックス
    $(searchForm.displayHandlingEndShokuzai).prop("checked", (aspit.loadCookie("displayHandlingEndShokuzai") === "1"));
    $(searchForm.displayRebateRate).prop("checked", (aspit.loadCookie("displayRebateRate") === "1"));
    $(searchForm.displaySettings).prop("checked", (aspit.loadCookie("displaySettings") === "1"));
    //表示制御
    aspit.toggleSearchBlock(true);
    asChangeShokuzaiCodeMethod();
    asChangeExtractionNotConfigured();
    asChangeBaseDateLater();
    dateBaseDate.setWeekName();

    //セレクトボックス全部クリア
    $("#kigyoCode, #tenpoPkey").empty();
    //セレクトボックス初期化処理
    dfd_shiiresakiCode();
    dfd_daibunruiCode();
    aspit.closeLoadingWait();
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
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
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    if (isModified_insertForm && vLayerLevel === 1) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
        isModified_insertForm = false;
    }
    return true;
}

//----- 以下、画面固有関数
/**
 * 検索実行ボタン押下時処理。
 *
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asOnClickSearchExecute() {
    //一番上にスクロールさせる
    // noinspection JSValidateTypes
    $(window).scrollTop(0);

    //入力検索条件を検証する
    if (!afValidateSearchForm()) {
        return;
    }

    //クッキー値保存
    //・表示件数
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    //・取扱食材・割戻率・設定内容  チェックボックス
    aspit.saveCookie("displayHandlingEndShokuzai", $(searchForm.displayHandlingEndShokuzai).prop("checked") ? "1" : "0");
    aspit.saveCookie("displayRebateRate", $(searchForm.displayRebateRate).prop("checked") ? "1" : "0");
    aspit.saveCookie("displaySettings", $(searchForm.displaySettings).prop("checked") ? "1" : "0");

    //検索実行
    asSearchMeisai(aspit.getFormData(searchForm, null, null));

    //検索終了の際にページ固定用hidden値を初期化する
    $("input[name=holdPageNum_updateRebateSettings]").val("0");
}

/**
 * 明細部のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asStartMeisaiPagination(vObj, vPaginatorName) {
    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);
    //検索実行
    asSearchMeisai(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function afValidateSearchForm() {

    //仕入先コード必須チェック
    if (!aspit.isSelected($("#shiiresaki"), [])) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "仕入先"));
        return false;
    }

    //大分類コード必須チェック
    if (!aspit.isSelected($("#daibunrui"), [])) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "大分類"));
        return false;
    }

    //コード：コードチェック(最大13桁)・大小比較チェック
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
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "コード"));
                        aspit.setFocus($shokuzaiCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 13)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "食材コード", "半角13文字(全角26"));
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
    //名称：全角文字数チェック(50)
    var $shokuzaiName = $(searchForm.shokuzaiName);
    if (!aspit.validateMaxLength($shokuzaiName, "名称", 50)) {
        return false;
    }

    //基準日：日付妥当性チェック
    if (!aspit.validateDateByPrefix("dateBaseDate", "基準日")) {
        return false;
    }

    //表示対象データ (仕入先/大分類/食材) 明細表示可否チェック
    if (!$(searchForm.extractionNotConfigured).prop("checked")) {
        if ($(searchForm.nonDisplayMeisai_Shiiresaki).prop("checked") &&
            $(searchForm.nonDisplayMeisai_Daibunrui).prop("checked") &&
            $(searchForm.nonDisplayMeisai_Shokuzai).prop("checked")) {
            alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "表示対象データ"));
            return false;
        }
    }

    return true;
}


/**
 * 割戻設定レイヤフォーム入力データ1行についてすべて空白かどうかを検証する
 *
 * @returns {boolean} true:すべて空白、false:1つ以上でも入力有り
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function afIsEmptyRebateSettingLayer1row(index) {
    var startDateY = $("#dateRebateSettingStartDate_" + index + "_Y");
    var startDateM = $("#dateRebateSettingStartDate_" + index + "_M");
    var startDateD = $("#dateRebateSettingStartDate_" + index + "_D");
    var endDateY = $("#dateRebateSettingEndDate_" + index + "_Y");
    var endDateM = $("#dateRebateSettingEndDate_" + index + "_M");
    var endDateD = $("#dateRebateSettingEndDate_" + index + "_D");
    var rebateSettingValue = $("#rebateSettingValue_" + index);

    return (rebateSettingValue.val() === "" &&
        startDateY.val() === "" && startDateM.val() === "" && startDateD.val() === "" &&
        endDateY.val() === "" && endDateM.val() === "" && endDateD.val() === "");

}

/**
 * 割戻設定レイヤフォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function afValidateInsertForm() {
    var rebateSettingValue;
    var dateRangeList = [];

    for (var i = 0; i <= $("#rowCount_insertTable").val(); i++) {
        rebateSettingValue = $("#rebateSettingValue_" + i);

        /* 明細行(上位行では無い) かつ 行削除がされていない行についてチェック */
        if ($("#rowUpperSettingFlg_" + i).val() === "0" && $("#rowDeleteFlg_" + i).val() === "0") {

            /* 入力欄がすべて空白であればチェックをしない */
            if (afIsEmptyRebateSettingLayer1row(i)) {
                continue;
            }

            //割戻設定：必須チェック
            if (!aspit.validateNotEmpty(rebateSettingValue, "割戻設定")) {
                return false;
            }
            if ($("#rebateSetting_yenOrPercent_" + i).val() === "1") {
                //割戻設定(パーセント)：数値チェック
                if (!aspit.validateNumeric(rebateSettingValue, "割戻設定", 2, 1, 0.1)) {
                    return false;
                }
            } else {
                //割戻設定(円)：数値チェック
                if (!aspit.validateNumeric(rebateSettingValue, "割戻設定", 7, 0, 1)) {
                    return false;
                }
            }

            //適用開始日：日付妥当性チェック
            if (!aspit.validateDateByPrefix("dateRebateSettingStartDate_" + i, "適用開始日")) {
                return false;
            }
            //適用終了日：日付妥当性チェック
            if (!aspit.validateDateByPrefix("dateRebateSettingEndDate_" + i, "適用終了日")) {
                return false;
            }
            //適用終了日：日付大小チェック(Toまで入力済みの場合)
            if (aspit.getDateByPrefix("dateRebateSettingStartDate_" + i) !== "" && aspit.getDateByPrefix("dateRebateSettingEndDate_" + i) !== "") {
                if (!aspit.validateCompareDateByPrefix("dateRebateSettingStartDate_" + i, "dateRebateSettingEndDate_" + i, "適用開始日および適用終了日")) {
                    return false;
                }
            }

            dateRangeList.push({
                "fieldPrefix": "dateRebateSettingStartDate_" + i,
                "startDate": aspit.getDateByPrefix("dateRebateSettingStartDate_" + i) !== "" ?
                    aspit.getDateByPrefix("dateRebateSettingStartDate_" + i) : "0000/00/00"
                ,
                "endDate": aspit.getDateByPrefix("dateRebateSettingEndDate_" + i) !== "" ?
                    aspit.getDateByPrefix("dateRebateSettingEndDate_" + i) : "9999/99/99"
            });
        }
    }

    //適用開始日・適用終了日の期間重複チェック
    if (!afValidateDateRangeDuplicated(dateRangeList)) {
        return false;
    }

    console.log("割戻設定レイヤ 登録前チェック All OK.");

    return true;
}

/**
 * 複数の日付範囲FromToで期間重複が無いかどうかをチェックする
 *
 * @param dateRangeList 日付範囲FromTo
 *                         {"fieldPrefix": "日付要素のフィールド名プレフィックス"
 *                         ,"startDate": "開始日付"
 *                         , "endDate": "終了日付"}   のリスト
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function afValidateDateRangeDuplicated(dateRangeList) {
    var dateRange1;
    var dateRange2;
    var checkOKFlg = true;

    /* あらかじめ日付範囲は[開始日付]の昇順に並べ替えておく */
    dateRangeList.sort(
        function (compare1, compare2) {
            if (compare1["startDate"] < compare2["startDate"]) {
                return 1;
            }
            if (compare1["startDate"] > compare2["startDate"]) {
                return -1;
            }
            return 0;
        }
    );

    /* ソートしたリストでループしながらn番目要素の終了とn+1番目要素の開始がかぶっていないかチェックする */
    $.each(dateRangeList, function (index, dateRange) {
            if (dateRange1 !== undefined) {
                dateRange2 = dateRange;
                if (dateRange2["startDate"] <= dateRange1["endDate"] && dateRange1["startDate"] <= dateRange2["endDate"]) {
                    alert("適用開始日と適用終了日には、他適用期間と重複しない期間を入力してください。");
                    $("#" + dateRange2["fieldPrefix"] + "_Y").focus();
                    checkOKFlg = false;
                    return false;
                }
            }
            dateRange1 = dateRange;
        }
    );

    return checkOKFlg;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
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
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asSearchMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Div・コマンドボタンを表示
            $("#resultContainer").show();
            //割戻後単価情報について初期表示
            $(".rebateSettingLayerOpen").each(function () {
                if ($(this).parent().find(".setting-unit").val() === "3") {
                    asCalculateRebateSetting(this);
                }
                asColoringColumnAndSetSettingUnit(this);
            });
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SEARCHED_RECORD_LIMIT_OVER:
            asShowMainMessage(getAspitMessage(CODE_SEARCHED_RECORD_LIMIT_OVER, "10,000"));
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
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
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
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asSearchMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 食材名称クリック時処理（割戻設定レイヤ展開）。
 *
 * @param vData データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asOnClickInsertNewData(vData) {
    //割戻設定レイヤ表示
    asOpenView03Layer(aspit.getFormData(null, vData, null));
}

/**
 * 割戻設定レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asOpenView03Layer(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    $("#layerLevel1Background").width($(document).width()).height($(document).height());
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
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
 * 割戻設定レイヤ初期化処理。
 *
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asInitialize_View03() {
    var view03Obj = $("#view03LayerContainer");
    var view03MessageObj = $("#resultMessage_View03");
    //フォームコンポーネントの初期化
    insertForm.reset();
    isModified_insertForm = false;

    if (view03MessageObj.val() === "") {
        //割戻後単価情報について初期表示
        view03Obj.find(".rebate-setting-value").each(function () {
            if ($("#settingUnit_insertTable").val() === "3") {
                asCalculateRebateSetting(this);
            }
            asColoringColumnAndSetSettingUnit(this);
        });
        if ($("#settingUnit_insertTable").val() === "3") {
            view03Obj.removeClass("layout-tanka-not-exist");
        } else {
            view03Obj.removeClass("layout-tanka-exist");
        }
        //レイヤ明細行(上位設定行では無い行)が１行も無い場合は新規行を１行挿入
        if ($("#insertTable").find(".row-upper-setting-flg[value=0]").length === 0) {
            asOnClickRowInsert();
        }
    } else {
        asShowView03Message(view03MessageObj.val());
        view03Obj.removeClass("layout-tanka-exist");
    }
}

/**
 * 割戻設定レイヤ再読込処理。
 *
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asReloadView03Layer(vObj) {
    //行キーを特定
    var searchKey = $(vObj).find("input[name=key]").val();
    //明細より同じ行キーの要素を探し出す
    var targetObj = $("#detailTable").find("input[name=key][value='" + searchKey + "']");
    //一致する行キーの要素をもとにレイヤを再表示する
    asOnClickInsertNewData(targetObj.parent().find(".rebateSettingsInfo").toArray());
}

/**
 * 割戻設定レイヤ：上位設定表示トグル処理
 *
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asToggleUpperSettingRow() {
    var targetObj = $("#insertTable").find(".upperSettingRow");
    //上位設定行の表示非表示を切り替える
    targetObj.toggleClass("display-none");

    //トグルテキストを切り替える( 開く <--> 閉じる )
    aspit.toggleTargetBlock(targetObj, "上位設定", $("#upperSettingToggleText"),
        $("#actionUpperSettingToggleSymbol"), !(targetObj.hasClass("display-none")));
}

/**
 * 割戻設定レイヤ：適用開始日・適用終了日のカレンダーから動的に日付オブジェクトを生成し返却
 *
 * @param {Object}vCalenderImageObj : カレンダーの画像オブジェクト
 * @return {Object}dateInsertFormDate : 日付オブジェクト
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function afDateObjectOnInsertForm(vCalenderImageObj) {
    var dateInsertFormDate;
    var prefixName = $(vCalenderImageObj).parent().find(".aspit-nengappi").attr("name");
    dateInsertFormDate = aspit.getDateObj(prefixName, prefixName.match("StartDate") ? "適用開始日" : "適用終了日");
    dateInsertFormDate.minYear = MIN_YEAR;
    dateInsertFormDate.maxYear = MAX_YEAR;
    dateInsertFormDate.choiceCallback = function () {
        isModified_insertForm = true;
    };
    return dateInsertFormDate;
}

/**
 * 行追加処理。
 *
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asOnClickRowInsert() {

    //クローン専用のテンプレート行を取得
    var $xClone = $("#tableBaseAddRow").find(".tr-base-add-row").clone(true);

    //年月日セレクトに関してはすでにIDが振られているため、ID重複をふせぐため行番号をつけたIDを新たに付与する
    var $rowIndexObj = $("#rowCount_insertTable");

    var $prefix;

    $prefix = "rebateSettingValue";
    $xClone.find("input[name=" + $prefix + "]").attr("id", $prefix + "_" + $rowIndexObj.val()).attr("name", $prefix + "_" + $rowIndexObj.val());
    $prefix = "rebateSetting_yenOrPercent";
    $xClone.find("select[name=" + $prefix + "]").attr("id", $prefix + "_" + $rowIndexObj.val()).attr("name", $prefix + "_" + $rowIndexObj.val());


    $prefix = "dateRebateSettingStartDate";
    $xClone.find("#" + $prefix + "_Y").attr("id", $prefix + "_" + $rowIndexObj.val() + "_Y").attr("name", $prefix + "_" + $rowIndexObj.val() + "_Y");
    $xClone.find("#" + $prefix + "_M").attr("id", $prefix + "_" + $rowIndexObj.val() + "_M").attr("name", $prefix + "_" + $rowIndexObj.val() + "_M");
    $xClone.find("#" + $prefix + "_D").attr("id", $prefix + "_" + $rowIndexObj.val() + "_D").attr("name", $prefix + "_" + $rowIndexObj.val() + "_D");
    $xClone.find("#" + $prefix + "_W").attr("id", $prefix + "_" + $rowIndexObj.val() + "_W").attr("name", $prefix + "_" + $rowIndexObj.val() + "_W");
    $xClone.find("input[name=" + $prefix + "]").attr("name", $prefix + "_" + $rowIndexObj.val());
    $prefix = "dateRebateSettingEndDate";
    $xClone.find("#" + $prefix + "_Y").attr("id", $prefix + "_" + $rowIndexObj.val() + "_Y").attr("name", $prefix + "_" + $rowIndexObj.val() + "_Y");
    $xClone.find("#" + $prefix + "_M").attr("id", $prefix + "_" + $rowIndexObj.val() + "_M").attr("name", $prefix + "_" + $rowIndexObj.val() + "_M");
    $xClone.find("#" + $prefix + "_D").attr("id", $prefix + "_" + $rowIndexObj.val() + "_D").attr("name", $prefix + "_" + $rowIndexObj.val() + "_D");
    $xClone.find("#" + $prefix + "_W").attr("id", $prefix + "_" + $rowIndexObj.val() + "_W").attr("name", $prefix + "_" + $rowIndexObj.val() + "_W");
    $xClone.find("input[name=" + $prefix + "]").attr("name", $prefix + "_" + $rowIndexObj.val());

    $prefix = "rowDeleteFlg";
    $xClone.find("input[name=" + $prefix + "]").attr("id", $prefix + "_" + $rowIndexObj.val()).attr("name", $prefix + "_" + $rowIndexObj.val());
    $prefix = "rowUpperSettingFlg";
    $xClone.find("input[name=" + $prefix + "]").attr("id", $prefix + "_" + $rowIndexObj.val()).attr("name", $prefix + "_" + $rowIndexObj.val());

    //行のクローンを実施
    $xClone.appendTo("#body_Meisai_detailLayer");

    //行件数のインクリメント
    $rowIndexObj.val($rowIndexObj.val() - 0 + 1);
}

/**
 * 行削除処理。
 *
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asOnClickRowDelete(vObj) {
    //アラート表示後に行削除の表示処理を行う
    alert("更新ボタン押下時に削除されます");
    //削除行についてグレーアウトするためのClassを付与
    $(vObj).parent().parent().addClass("deletedRow");
    //テキストボックスとセレクトを非活性
    $(vObj).parent().parent().find("input[type=text],select").prop("disabled", true);
    //カレンダーボタンおよび削除ボタンを非表示に
    $(vObj).parent().parent().find(".image-calender").hide();
    $(vObj).hide();
    //削除ボタン押下も編集したとみなし編集フラグをたてる
    isModified_insertForm = true;
    //削除フラグを立てる
    $(vObj).parent().parent().find(".row-delete-flg").val("1");
}

/**
 * 設定された設定単位値より、行ごとの[仕入先・大分類・食材]行の色付けおよび、設定単位の表示テキストのセットを行う
 * また、有効設定値より、行ごとの[仕入先・大分類・食材]行の色付けおよび、有効設定の表示テキストのセットを行う
 *
 * @param {Object} vTargetObj : 対象のtd内オブジェクト
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asColoringColumnAndSetSettingUnit(vTargetObj) {
    var settingUnit = $(vTargetObj).parent().find(".setting-unit").val();
    var validSettings = $(vTargetObj).parent().find(".valid-settings").val();
    var targetTr = $(vTargetObj).parent().parent();

    /* 設定単位による色付けと設定単位項目へのデータセットの実施 */
    switch (settingUnit) {
        case "1":
            targetTr.addClass("row-shiiresaki");
            targetTr.find(".setting-unit-name").text("仕入先");
            break;
        case "2":
            targetTr.addClass("row-daibunrui");
            targetTr.find(".setting-unit-name").text("大分類");
            break;
        default:
            targetTr.addClass("row-shokuzai");
            targetTr.find(".setting-unit-name").text("食材");
            break;
    }

    /* 有効設定による色付けと有効設定項目へのデータセットの実施 */
    var UpperSettingConsiderationFlg = ($("#meisaiForm").find("input[name=displaySettings]").val() === "1");
    switch (validSettings) {
        case "1":
            if (UpperSettingConsiderationFlg && settingUnit !== validSettings) {
                targetTr.addClass("row-shiiresaki-valid");
            }
            targetTr.find(".valid-settings-name").text("仕入先");
            break;
        case "2":
            if (UpperSettingConsiderationFlg && settingUnit !== validSettings) {
                targetTr.addClass("row-daibunrui-valid");
            }
            targetTr.find(".valid-settings-name").text("大分類");
            break;
        case "3":
            if (UpperSettingConsiderationFlg && settingUnit !== validSettings) {
                targetTr.addClass("row-shokuzai-valid");
            }
            targetTr.find(".valid-settings-name").text("食材");
            break;
        default:
            targetTr.find(".valid-settings-name").text("");
            break;
    }
}


/**
 * 割戻後単価を、現単価・新単価、それぞれ計算し所定の位置に表示する
 *
 * @param {Object} vObj : 変更された割戻率(額)テキストもしくは割戻区分セレクトのオブジェクト
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asCalculateRebateSetting(vObj) {
    var rebateSetting = $(vObj).parent().find(".rebate-setting-yen-or-percent")[0].value;
    var honbuOldTanka = $(vObj).parent().find(".honbu-old-tanka")[0].value;
    var honbuNewTanka = $(vObj).parent().find(".honbu-new-tanka")[0].value;
    var honbuNewTankaStartDate = $(vObj).parent().find(".new-tanka-start-date")[0].value;
    var rebateValue = $(vObj).parent().find(".rebate-setting-value")[0].value;
    var roundDigit = $(vObj).parent().find(".rebate-tanka-digit")[0].value;
    var roundWay = $(vObj).parent().find(".rebate-tanka-round-way")[0].value;
    var afterRebateObj = {"afterTanka": 0, "afterPercent": 0, "boolDisplayRebateRate": false, "spanText": ""};

    //割戻後現単価 計算
    if (rebateValue !== "" && rebateSetting !== "0") {
        afterRebateObj = afCalculateRebate(rebateValue, rebateSetting, honbuOldTanka, roundDigit, roundWay);
    }
    $(vObj).parent().parent().find(".displayOldTankaAfterRebate").html(afterRebateObj["spanText"]);
    $(vObj).parent().parent().find(".displayOldTankaAfterRebate").toggleClass("td-minus-tanka", (afterRebateObj["afterTanka"] < 0));

    //割戻後新単価 計算
    afterRebateObj = {"afterTanka": 0, "afterPercent": 0, "boolDisplayRebateRate": false, "spanText": ""};
    if (rebateValue !== "" && rebateSetting !== "0" && honbuNewTankaStartDate !== "9999/99/99") {
        afterRebateObj = afCalculateRebate(rebateValue, rebateSetting, honbuNewTanka, roundDigit, roundWay);
    }
    $(vObj).parent().parent().find(".displayNewTankaAfterRebate").html(afterRebateObj["spanText"]);
    $(vObj).parent().parent().find(".displayNewTankaAfterRebate").toggleClass("td-minus-tanka", (afterRebateObj["afterTanka"] < 0));
}

/**
 * 登録ボタン押下時処理。
 *
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asOnClickInsertData() {

    //入力データを検証する
    if (!afValidateInsertForm()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    //登録実行
    asInsertData(aspit.getFormData(insertForm, null, null));
}

/**
 * 登録実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asInsertData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //レイヤ明細Divを非表示
    $("#view03Meisai").hide();
    //メッセージをクリア
    asHideView03Message();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asInsertData"
        , url: URL_INSERT
        , data: vData
        , success: function (json) { // 正常系処理
            asShowView03Message(json.resultMessage);
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowView03Message(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //編集フラグのクリア
            isModified_insertForm = false;
            //割戻設定マスタ編集後の次回検索では現在のページ数を表示する
            $("input[name=holdPageNum_updateRebateSettings]").val($("#meisai_page").val());
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * コード・指定方法の変更時処理。
 *
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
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
 * 対象設定"未設定分を抽出する"チェック変更時イベント処理
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asChangeExtractionNotConfigured() {
    //対象設定"未設定分を抽出する"チェック有りの場合は表示対象データ(仕入先/大分類/食材)エリアを非活性にする
    $(".displayDataSettings").find("input,select").prop("disabled", $("input[name=extractionNotConfigured]").prop("checked"));
}

/**
 * 基準日(時点or以降セレクト)変更時イベント処理
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asChangeBaseDateLater() {
    //"以降"が選択されている場合は設定表示内容を非活性にする
    var xTargetObj = $("input[name=displaySettings]");
    if ($("select[name=baseDateLater]").val() === "1") {
        xTargetObj.prop("checked", false);
        xTargetObj.prop("disabled", true);
    } else {
        xTargetObj.prop("disabled", false);
    }
}

/**
 * 割戻設定の自動計算
 *
 * @rebateValue 割戻率(額)
 * @rebateSetting 率 or 額
 * @honbuTanka 単価
 * @roundDigit 小数桁数
 * @roundWay 丸め区分(0:切捨て  1:四捨五入   2:切上げ)
 * @return Object 自動計算後の値セット
 *                   { "afterTanka" : 割戻計算後単価
 *                   , "afterPercent" : 割戻計算後パーセンテージ
 *                   , "boolDisplayRebateRate" : 割戻パーセント表示可否
 *                   , "spanText" : 表示用テキスト}
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function afCalculateRebate(rebateValue, rebateSetting, honbuTanka, roundDigit, roundWay) {
    var xText = "";
    var xAfterTanka = 0;
    var xAfterPercent = 0;
    var xBoolDisplayRebateRate = ($("#meisaiForm").find("input[name=displayRebateRate]").val() === "1");

    if ($.isNumeric(rebateValue) && $.isNumeric(honbuTanka)) {
        switch (rebateSetting) {
            case "1":    /* % の計算 */
                xAfterTanka += aspit.calculateHasuByDigit(honbuTanka * ((1000 - rebateValue * 10) / 1000), roundDigit - 0, roundWay - 0);
                xText += xAfterTanka.toLocaleString("ja-JP", {minimumFractionDigits: roundDigit});
                if (xBoolDisplayRebateRate) {
                    xAfterPercent = (rebateValue - 0).toFixed(1);
                    xText += "<br />" + "(" + xAfterPercent + "%)";
                }
                break;
            case "2":     /* 円 の計算 */
                xAfterTanka += aspit.calculateHasuByDigit(honbuTanka - rebateValue, roundDigit - 0, roundWay - 0);
                xText += xAfterTanka.toLocaleString("ja-JP", {minimumFractionDigits: roundDigit});
                if (xBoolDisplayRebateRate) {
                    /* 除算における誤差をなくすため、分子を(食材単価のmax桁数+1の)1千倍し除算後元に戻す（元に戻す際に百分率表示のための100倍も加味する） */
                    /* 0除算に関しては、'[除算結果] | 0' (除算結果と0の論理和をとる)にて対応 */
                    xAfterPercent = aspit.calculateHasuByDigit((rebateValue * 10000000 / honbuTanka | 0) / 100000, roundDigit - 0, roundWay - 0).toFixed(1);
                    xText += "<br />" + "(" + xAfterPercent + "%)";
                }
                break;
            default:
                break;
        }
    }

    return {
        "afterTanka": xAfterTanka
        , "afterPercent": xAfterPercent
        , "boolDisplayRebateRate": xBoolDisplayRebateRate
        , "spanText": xText
    };
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asShowView03Message(vMessage) {
    $("#view03MessageText").html(aspit.lfToBr(vMessage));
    $("#view03MessageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 17.12.13 No.17_073 センターフィー機能改修(s-790) 新規作成 by 藤本
 */
function asHideView03Message() {
    $("#view03MessageText").empty();
    $("#view03MessageContainer").addClass("display-none");
}