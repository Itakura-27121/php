/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global gotoTbf370Form: false */
/*global meisaiForm: false */
/*global insertForm: false */
/*global tenpoCheckForm: false */
/*global returnToTbr020Form: false */
/*global returnToTbr021Form: false */
/*global returnToTbf080Form: false */
/*global returnToTbf081Form: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global SEARCHED_RECORD_LIMIT_OVER: false */
/*global URL_LOAD_VIEW02: false */
/*global URL_LOAD_VIEW03: false */
/*global URL_LOAD_VIEW04: false */
/*global URL_UPDATE1: false */
/*global URL_UPDATE2: false */
/*global URL_UPDATE3: false */
/*global URL_UPDATE_FOR_PAGE_MOVE: false */
/*global URL_INSERT_VIEW03: false */
/*global URL_INSERT_VIEW04: false */
/*global URL_GET_LATE_EARLY_HOUR: false */
/*global URL_GET_OUEN_TRAFFIC_COST: false */
/*global URL_GET_KINTAI_ERROR_DATA: false */
/*global URL_GET_OUEN_COUNT: false */
/*global URL_GET_SHIFT_DATA: false */
/*global URL_INSERT_REPORT: false */
/*global URL_UPDATE_CHECK_REPORT: false */
/*global MOVE_FROM: false */
/*global TBR020_SEARCH_CONDITION: false */
/*global TBR020_TARGET_DATE: false */
/*global TBR020_HEADER_KIGYO_CODE: false */
/*global TBR020_HEADER_TENPO_PKEY: false */
/*global TBR020_HEADER_BUSHO_PKEY: false */
/*global TBR020_HEADER_EMPLOYEE_CODE: false */
/*global TBR020_MEISAI_DAKOKU_DISPLAY: false */
/*global TBF080_TARGET_DATE_FROM: false */
/*global TBF080_TARGET_DATE_TO: false */
/*global TBF080_KIGYO_CODE: false */
/*global TBF080_UNKNOWN: false */
/*global DEFAULT_DATE_3MONTHS_LATER: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} searchCondition
 * @property {Object} kintaiData
 * @property {Object} ouenData
 * @property {Object} targetDateFrom_Y
 * @property {Object} targetDateFrom_M
 * @property {Object} targetDateFrom_D
 * @property {Object} targetDateTo_Y
 * @property {Object} targetDateTo_M
 * @property {Object} targetDateTo_D
 * @property {Object} targetYm_Y
 * @property {Object} targetYm_M
 * @property {Object} kigyoCode
 * @property {Object} tenpoPkey
 * @property {Object} bushoPkey
 * @property {Object} employeeCode
 * @property {Object} defaultDate
 * @property {Object} defaultGetsudo
 * @property {Object} defaultDatePrev
 * @property {Object} isTenpo
 * @property {Object} overNight
 * @property {Object} errorData
 * @property {Object} updateData
 * @property {Object} dakokuDifference
 * @property {Object} dakokuNothing
 * @property {Object} unknownErrorData
 * @property {Object} pageNumber
 * @property {Object} meisaiDakokuDisplay
 */

/**
 * 明細出力フォームの要素定義
 *
 * @typedef {Object} meisaiForm
 * @property {Object} weekdayFlg
 * @property {Object} hidTargetDateFrom_Y
 * @property {Object} hidTargetDateFrom_M
 * @property {Object} hidTargetYm
 * @property {Object} hidTargetYm_Y
 * @property {Object} hidTargetYm_M
 * @property {Object} hidKigyoCode
 * @property {Object} hidTenpoCode
 * @property {Object} pageNumber
 */

/**
 * 勤怠詳細入力フォームの要素定義
 *
 * @typedef {Object} insertForm
 * @property {Object} hidMeisaiCount
 * @property {Object} hidKigyoCode
 * @property {Object} hidDisplayEmployeeCode
 */

/**
 * 店舗確認入力フォームの要素定義
 *
 * @typedef {Object} tenpoCheckForm
 */

/**
 * ダウンロードファイルフォームの要素定義
 *
 * @typedef {Object} downloadFileForm
 * @property {Object} fileName
 * @property {Object} isFileServer
 */

//定数
//勤務区分 ※区分(2桁)＋種別(1桁)＋分類(2桁)
var WORK_TYPE_NORMAL = "00001";         //通常
var WORK_TYPE_LEGAL_HOLIDAY = "02111"; //公休

/**
 * 「勤怠入力」画面用JavaScriptファイル
 *
 * @version Rev 18.2.15  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 * @version Rev 18.11.16 No.17_088 勤怠大改修PJ_2次 ページ機能追加 by 岩武
 * @version Rev 19.1.11  No.17_089 勤怠大改修PJ_3次 明細背景色変更 by 岩武
 * @version Rev 19.12.3  help-4965 有休失効前に遡って有休を消化したい  by 岩武
 * @version Rev 20.4.8   No.113 応援用部署セレクト修正（s-1050） 部署セレクトに「ignoreWorkTenpo」オプションの追加 by 吉村
 * @version Rev 20.5.12  No.112 テストデータ作成自動化 by 松尾
 * @version Rev 20.8.27  No.152 PHPバージョンアップ（s-1065） by 髙橋
 * @version Rev 21.9.29  No.243 勤怠シフトアプリ by 川上
 * @version Rev 22.7.7   V2A9-301 iOS15・iPadOS15対応(s-1139) by中間
 * @version Rev 23.8.28  V2A9-443 勤務設定時間単位の細分化（s-1174） by 吉村
 * @version Rev 24.3.12  V2A9-878 勤怠締店舗確認済時の勤怠データ再計算の仕様変更（s-1273）  by 山下
 * @version Rev 24.5.15  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 松本
 * @version Rev 24.8.26  V2A9-1021 バッチ起動連携時のリトライ処理追加（s-1317） by 松本
 */

/**
 * @typedef {Object} gotoTbf370Form 勤怠承認一覧へ遷移フォーム
 */

//DateObj
var dateTargetDateFrom;
var dateTargetDateTo;
//編集フラグ
var isModified_meisaiForm = false;
var isModified_insertForm;
var isSoftwareKeyboard = false;
//セレクトボックス用のDeferredインタフェース
var dfd_kigyoCode;
var dfd_tenpoPkey;
var dfd_bushoPkey;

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
    if (!$("#criteriaTable").length) {
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "actionSearch":
                //検索実行
                asOnClickSearchExecute("0");
                break;
            case "commandCheckTenpo":
                //店舗確認（コマンドリスト）
                asOnClickCheckTenpo();
                break;
            case "commandGotoTbf370":
                //勤怠承認一覧（コマンドリスト）
                if (aspit.isFunction(afConfirmForPageClosing) && !afConfirmForPageClosing()) {
                    break;
                }
                gotoTbf370Form.submit();
                break;
            case "commandBack":
                //戻る（コマンドリスト）
                var $fcmode = $("#fcmode");
                switch (MOVE_FROM) {
                    case "pageMoveTBR020":
                        if ($fcmode.val() === "0") {
                            returnToTbr020Form.submit();
                        } else {
                            returnToTbr021Form.submit();
                        }
                        break;
                    case "pageMoveTBF080":
                        if ($fcmode.val() === "0") {
                            returnToTbf080Form.submit();
                        } else {
                            returnToTbf081Form.submit();
                        }
                        break;
                }
                break;
            case "commandUpdate":
                //更新（コマンドリスト）
                asOnClickUpdateData("0");
                break;
            case "commandForceUpdate":
                //強制更新（コマンドリスト）
                asOnClickUpdateData("1");
                break;
            case "commandReflectShift":
                //シフト反映
                asOnClickReflectShift();
                break;
            case "commandOverwriteShift":
                //シフト上書反映
                asOnClickOverwriteShift();
                break;
            case "commandRecalculation":
                //再計算
                asOnClickRecalculation(false, false);
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                aspit.toggleSearchBlock();
                break;
            case "actionToggleHeader":
                //明細出力ヘッダ部の開閉
                aspit.toggleTargetBlock($("#headerArea"), "ヘッダ", $("#actionToggleHeaderText"), $("#actionToggleHeaderSymbol"));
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
            case "img_targetDateFrom_calender":
                //対象期間(From)（抽出条件コンテンツ・カレンダー） '%>
                dateTargetDateFrom.openCalendar();
                break;
            case "img_targetDateTo_calender":
                //対象期間(To)（抽出条件コンテンツ・カレンダー） '%>
                dateTargetDateTo.openCalendar();
                break;
            case "actionLateEarlyRecalculation":
                //遅刻早退再計算（勤怠詳細レイヤ＿遅刻早退タブ）
                asOnClickLateEarlyRecalculation();
                break;
            case "actionOutputKintaiReport":
                //勤怠一覧出力（勤怠詳細レイヤ＿調整人件費タブ）
                asOnClickOutputKintaiReport();
                break;
            case "actionTemporarilySave":
                //一時保存（勤怠詳細レイヤ）
                asOnClickTemporarilySave();
                break;
            case "pagePrev":
                //前のページ（明細部）
                asOnClickPagePrev();
                break;
            case "pageNext":
                //次のページ（明細部）
                asOnClickPageNext();
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * 明細出力イベント割り当て
     */
    //明細出力フォーム：店舗名の変更イベント
    $(document).on("change", "#headerTenpoCode", function () {
        asChangeHeaderTenpoCode();
    });
    //明細出力フォーム：部署名の変更イベント
    $(document).on("change", "#headerBushoCode", function () {
        asChangeHeaderBushoCode();
    });
    //明細出力フォーム：従業員の変更イベント
    $(document).on("change", "#headerEmployeeCode", function () {
        asChangeHeaderEmployeeCode();
    });
    //明細出力フォーム：勤務区分リストの変更イベント
    $(document).on("change", ".workKubun", function () {
        asCalculateWorkTime(this.id);
    });
    //明細出力フォーム：出勤時間フォーカス
    $(document).on("focus", ".workStartTime", function () {
        var xHidLine = $("#hidLine").val();
        if (jQuery(this).children("input[type='text']").length && xHidLine !== "" && xHidLine !== this.id) {
            asCalculateWorkTime(xHidLine);
        }
    });
    //明細出力フォーム：出勤時間フォーカスロスト
    $(document).on("blur", ".workStartTime", function () {
        if (!aspit.validateTime(jQuery(this).children(), "出勤時間", $("#hidWorkStartTimeUnit_" + this.id).val(), 0)) {
            jQuery(this).children().val("");
            return false;
        }
        if (jQuery(this).children("input[type='text']").length) {
            afKbnSet(this.id);
            asCalculateWorkTime(this.id);
        }
        $("#hidLine").val(this.id);
    });
    //明細出力フォーム：退勤時間フォーカス
    $(document).on("focus", ".workEndTime", function () {
        var xHidLine = $("#hidLine").val();
        if (jQuery(this).children("input[type='text']").length && xHidLine !== "" && xHidLine !== this.id) {
            asCalculateWorkTime(xHidLine);
        }
    });
    //明細出力フォーム：退勤時間フォーカスロスト
    $(document).on("blur", ".workEndTime", function () {
        if (!aspit.validateTime(jQuery(this).children(), "退勤時間", $("#hidWorkEndTimeUnit_" + this.id).val(), 1)) {
            jQuery(this).children().val("");
            return false;
        }
        if (jQuery(this).children("input[type='text']").length) {
            afKbnSet(this.id);
            asCalculateWorkTime(this.id);
        }
        $("#hidLine").val(this.id);
    });
    //明細出力フォーム：休憩１開始時間フォーカス
    $(document).on("focus", ".rest1StartTime", function () {
        var xHidLine = $("#hidLine").val();
        if (jQuery(this).children("input[type='text']").length && xHidLine !== "" && xHidLine !== this.id) {
            asCalculateWorkTime(xHidLine);
        }
    });
    //明細出力フォーム：休憩１開始時間フォーカスロスト
    $(document).on("blur", ".rest1StartTime", function () {
        if (!aspit.validateTime(jQuery(this).children(), "休憩１開始時間", $("#hidRestTimeUnit_" + this.id).val(), 1)) {
            jQuery(this).children().val("");
            return false;
        }
        $("#hidLine").val(this.id);
    });
    //明細出力フォーム：休憩１終了時間フォーカス
    $(document).on("focus", ".rest1EndTime", function () {
        var xHidLine = $("#hidLine").val();
        if (jQuery(this).children("input[type='text']").length && xHidLine !== "" && xHidLine !== this.id) {
            asCalculateWorkTime(xHidLine);
        }
    });
    //明細出力フォーム：休憩１終了時間フォーカスロスト
    $(document).on("blur", ".rest1EndTime", function () {
        if (!aspit.validateTime(jQuery(this).children(), "休憩１終了時間", $("#hidRestTimeUnit_" + this.id).val(), 0)) {
            jQuery(this).children().val("");
            return false;
        }
        $("#hidLine").val(this.id);
    });
    //明細出力フォーム：休憩２開始時間フォーカス
    $(document).on("focus", ".rest2StartTime", function () {
        var xHidLine = $("#hidLine").val();
        if (jQuery(this).children("input[type='text']").length && xHidLine !== "" && xHidLine !== this.id) {
            asCalculateWorkTime(xHidLine);
        }
    });
    //明細出力フォーム：休憩２開始時間フォーカスロスト
    $(document).on("blur", ".rest2StartTime", function () {
        if (!aspit.validateTime(jQuery(this).children(), "休憩２開始時間", $("#hidRestTimeUnit_" + this.id).val(), 1)) {
            jQuery(this).children().val("");
            return false;
        }
        $("#hidLine").val(this.id);
    });
    //明細出力フォーム：休憩２終了時間フォーカス
    $(document).on("focus", ".rest2EndTime", function () {
        var xHidLine = $("#hidLine").val();
        if (jQuery(this).children("input[type='text']").length && xHidLine !== "" && xHidLine !== this.id) {
            asCalculateWorkTime(xHidLine);
        }
    });
    //明細出力フォーム：休憩２終了時間フォーカスロスト
    $(document).on("blur", ".rest2EndTime", function () {
        if (!aspit.validateTime(jQuery(this).children(), "休憩２終了時間", $("#hidRestTimeUnit_" + this.id).val(), 0)) {
            jQuery(this).children().val("");
            return false;
        }
        $("#hidLine").val(this.id);
    });
    //明細出力フォーム：休憩３開始時間フォーカス
    $(document).on("focus", ".rest3StartTime", function () {
        var xHidLine = $("#hidLine").val();
        if (jQuery(this).children("input[type='text']").length && xHidLine !== "" && xHidLine !== this.id) {
            asCalculateWorkTime(xHidLine);
        }
    });
    //明細出力フォーム：休憩３開始時間フォーカスロスト
    $(document).on("blur", ".rest3StartTime", function () {
        if (!aspit.validateTime(jQuery(this).children(), "休憩３開始時間", $("#hidRestTimeUnit_" + this.id).val(), 1)) {
            jQuery(this).children().val("");
            return false;
        }
        $("#hidLine").val(this.id);
    });
    //明細出力フォーム：休憩３終了時間フォーカス
    $(document).on("focus", ".rest3EndTime", function () {
        var xHidLine = $("#hidLine").val();
        if (jQuery(this).children("input[type='text']").length && xHidLine !== "" && xHidLine !== this.id) {
            asCalculateWorkTime(xHidLine);
        }
    });
    //明細出力フォーム：休憩３終了時間フォーカスロスト
    $(document).on("blur", ".rest3EndTime", function () {
        if (!aspit.validateTime(jQuery(this).children(), "休憩３終了時間", $("#hidRestTimeUnit_" + this.id).val(), 0)) {
            jQuery(this).children().val("");
            return false;
        }
        $("#hidLine").val(this.id);
    });
    //明細出力フォーム：ｶｳﾝﾄ1フォーカスロスト
    $(document).on("blur", ".count1", function () {
        if (!aspit.validateNumericCode0(jQuery(this).children(), "ｶｳﾝﾄ1", 2)) {
            jQuery(this).children().val("");
            return false;
        }
    });
    //明細出力フォーム：ｶｳﾝﾄ2フォーカスロスト
    $(document).on("blur", ".count2", function () {
        if (!aspit.validateNumericCode0(jQuery(this).children(), "ｶｳﾝﾄ2", 2)) {
            jQuery(this).children().val("");
            return false;
        }
    });
    //明細出力フォーム：ｶｳﾝﾄ3フォーカスロスト
    $(document).on("blur", ".count3", function () {
        if (!aspit.validateNumericCode0(jQuery(this).children(), "ｶｳﾝﾄ3", 2)) {
            jQuery(this).children().val("");
            return false;
        }
    });
    //明細出力フォーム：ｶｳﾝﾄ4フォーカスロスト
    $(document).on("blur", ".count4", function () {
        if (!aspit.validateNumericCode0(jQuery(this).children(), "ｶｳﾝﾄ4", 2)) {
            jQuery(this).children().val("");
            return false;
        }
    });
    //明細出力フォーム：ｶｳﾝﾄ5フォーカスロスト
    $(document).on("blur", ".count5", function () {
        if (!aspit.validateNumericCode0(jQuery(this).children(), "ｶｳﾝﾄ5", 2)) {
            jQuery(this).children().val("");
            return false;
        }
    });

    /*--------------------
     * 年月日検索画面から従業員検索画面に切替
     */
    $(document).on("click", ".link-employeeName", function () {
        $(".link-employeeName").prop("disabled", true);

        var xTargetYm = getGetsudo($("#hidNengappi_" + this.id).val(), $("#hidShimeDate_" + this.id).val(), $("#hidGetsudoFlg_" + this.id).val());
        $(searchForm.searchCondition[1]).prop("checked", true);
        asChangeSearchCondition();
        $(searchForm.targetYm_Y).val(xTargetYm.substring(0, 4));
        $(searchForm.targetYm_M).val(xTargetYm.substring(5, 7));
        $(searchForm.kigyoCode).val($(meisaiForm.hidKigyoCode).val());
        $(searchForm.tenpoPkey).val("0");
        $(searchForm.bushoPkey).val("0");
        $(searchForm.employeeCode).val($(this).find("#hidDisplayEmployeeCode").val());
        asOnClickSearchExecute("1");

        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".link-employeeName").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * 従業員検索画面から年月日検索画面に切替
     */
    $(document).on("click", ".link-targetDate", function () {
        $(".link-targetDate").prop("disabled", true);

        $(searchForm.searchCondition[0]).prop("checked", true);
        asChangeSearchCondition();
        $(searchForm.kintaiData[0]).prop("checked", true);
        $(searchForm.ouenData[2]).prop("checked", true);
        $(searchForm.targetDateFrom_Y).val(($(this).find("#hidTargetDate").val()).substring(0, 4));
        $(searchForm.targetDateFrom_M).val(($(this).find("#hidTargetDate").val()).substring(5, 7));
        $(searchForm.targetDateFrom_D).val(($(this).find("#hidTargetDate").val()).substring(8, 10));
        dateTargetDateFrom.setWeekName();
        $(searchForm.kigyoCode).val($(meisaiForm.hidKigyoCode).val());
        var xKigyoCode = ("00000000" + $(meisaiForm.hidKigyoCode).val()).slice(-8);
        var xTenpoCode = ("0000" + $(meisaiForm.hidTenpoCode).val()).slice(-4);
        $(searchForm.tenpoPkey).val(xKigyoCode + xTenpoCode);
        $(searchForm.bushoPkey).val("0");
        $(searchForm.employeeCode).val("");
        asOnClickSearchExecute("1");

        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".link-targetDate").prop("disabled", false);
        }, 100);
    });


    /*--------------------
     * 明細出力から勤怠詳細レイヤを呼出
     */
    $(document).on("click", ".link-kintai-detail", function () {
        $(".link-kintai-detail").prop("disabled", true);

        $("#hidSelectedEmployeeCode").val($(this).find("#hidEmployeeCodeForDetail").val());
        $("#hidSelectedTargetDate").val($(this).find("#hidTargetDateForDetail").val());
        $("#hidSelectedInputControl").val($(this).find("#hidInputControlForDetail").val());
        $("#hidSelectedIsFutureWorking").val($(this).find("#hidIsFutureWorkingForDetail").val());
        $("#hidSelectedIndex").val(this.id);
        asOnClickCheckKintaiDetail(this.id);

        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".link-kintai-detail").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * 明細出力の詳細ボタン押下
     */
    $(document).on("click", ".actionToggleMeisai", function () {
        $(".actionToggleMeisai").prop("disabled", true);

        var xIdx = this.id.split("_")[1] - 0;
        var $actionToggleMeisai = $("#actionToggleMeisai_" + xIdx);

        //詳細行の開閉
        $("#toggleMeisaiRow1_" + xIdx).toggle();
        $("#toggleMeisaiRow2_" + xIdx).toggle();

        //ボタン表示切替
        if ($actionToggleMeisai.text().trim() === "▼") {
            $actionToggleMeisai.text("▲");
        } else {
            $actionToggleMeisai.text("▼");
        }

        //選択行以外は詳細行を閉じる
        for (var xIdx1 = 0; xIdx1 < $("#hidMeisaiCount").val(); xIdx1++) {
            if (xIdx1 !== xIdx) {
                var $actionToggleMeisaiOther = $("#actionToggleMeisai_" + xIdx1);
                if ($actionToggleMeisaiOther.text().trim() === "▲") {
                    $("#toggleMeisaiRow1_" + xIdx1).toggle();
                    $("#toggleMeisaiRow2_" + xIdx1).toggle();
                    $actionToggleMeisaiOther.text("▼");
                }
            }
        }

        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".actionToggleMeisai").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * 勤怠詳細レイヤイベント割り当て
     */
    //勤怠詳細レイヤフォーム：クリアボタン
    $(document).on("click", ".clear-button", function () {
        asOnClickClear($(this).parent());
    });
    //勤怠詳細レイヤフォーム：応援先追加ボタン
    $(document).on("click", "#actionRowInsert", function () {
        asOnClickRowInsert();
    });
    //勤怠詳細レイヤフォーム：応援先店舗リストの変更イベント
    $(document).on("change", ".ouen-saki-tenpo", function () {
        var xIdx = this.id.split("_")[1];
        //応援先部署リストを作成する
        asCreateBushoList(xIdx);
        //応援交通費支払元ラジオボタンの表示制御
        asDisplayControlOuenTrafficCostPayment(xIdx);
        //応援交通費を取得する
        asGetOuenTrafficCost(xIdx);
    });
    //勤怠詳細レイヤフォーム：自店交通費フォーカス
    $(document).on("focus", "#trafficCost", function () {
        $(this).val(aspit.removeComma($(this).val()));
    });
    //勤怠詳細レイヤフォーム：自店交通費フォーカスロスト
    $(document).on("blur", "#trafficCost", function () {
        $(this).val(aspit.numberFormat($(this).val() - 0));
        $("#hidTrafficCost").val(aspit.removeComma($(this).val()));
    });
    //勤怠詳細レイヤフォーム：応援交通費フォーカス
    $(document).on("focus", ".ouenTrafficCost", function () {
        jQuery(this).children().val(aspit.removeComma(jQuery(this).children().val()));
    });
    //勤怠詳細レイヤフォーム：応援交通費フォーカスロスト
    $(document).on("blur", ".ouenTrafficCost", function () {
        jQuery(this).children().val(aspit.numberFormat(jQuery(this).children().val() - 0));
        jQuery(this).children("input[type='hidden']").val(aspit.removeComma(jQuery(this).children("input[type='text']").val()));
    });
    //勤怠詳細レイヤフォーム：開始時刻フォーカスロスト
    $(document).on("blur", ".ouenStartTime", function () {
        if (!aspit.validateTime(jQuery(this).children(), "開始時刻", $("#workStartTimeUnit").val(), 0)) {
            jQuery(this).children().val("");
            return false;
        }
    });
    //勤怠詳細レイヤフォーム：終了時刻フォーカスロスト
    $(document).on("blur", ".ouenEndTime", function () {
        if (!aspit.validateTime(jQuery(this).children(), "終了時刻", $("#workEndTimeUnit").val(), 1)) {
            jQuery(this).children().val("");
            return false;
        }
    });
    //勤怠詳細レイヤフォーム：調整人件費フォーカス
    $(document).on("focus", ".personnelExpenses", function () {
        jQuery(this).children().val(aspit.removeComma(jQuery(this).children().val()));
    });
    //勤怠詳細レイヤフォーム：調整人件費フォーカスロスト
    $(document).on("blur", ".personnelExpenses", function () {
        jQuery(this).children().val(aspit.numberFormat(jQuery(this).children().val() - 0));
        jQuery(this).children("input[type='hidden']").val(aspit.removeComma(jQuery(this).children("input[type='text']").val()));
    });

    /*--------------------
    * 店舗確認レイヤイベント割り当て
    */
    //店舗確認レイヤフォーム：確認ボタン
    $(document).on("click", ".tenpoCheck-button", function () {
        asOnClickTenpoCheck(this.id);
    });
    //店舗確認レイヤフォーム：社員確認ボタン
    $(document).on("click", ".shainCheck-button", function () {
        asOnClickShainCheck(this.id);
    });
    //店舗確認レイヤフォーム：PA確認ボタン
    $(document).on("click", ".paCheck-button", function () {
        asOnClickPaCheck(this.id);
    });

    /*--------------------
     * DateObj取得
     */
    dateTargetDateFrom = aspit.getDateObj("targetDateFrom", "対象期間(From)");
    dateTargetDateFrom.minYear = MIN_YEAR;
    dateTargetDateFrom.maxYear = MAX_YEAR;
    dateTargetDateFrom.layerLevel = 1;
    dateTargetDateTo = aspit.getDateObj("targetDateTo", "対象期間(To)");
    dateTargetDateTo.minYear = MIN_YEAR;
    dateTargetDateTo.maxYear = MAX_YEAR;
    dateTargetDateTo.layerLevel = 1;
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    var $kigyoCode = $("#kigyoCode");
    var $tenpoPkey = $("#tenpoPkey");
    var $bushoPkey = $("#bushoPkey");

    //Deferredの初期値を設定
    var xKigyoCode = "0";
    var xTenpoPkey = "0";
    if (MOVE_FROM !== "") {
        switch (MOVE_FROM) {
            case "pageMoveTBR020": //勤怠一覧表
                if ($kigyoCode.length) {
                    xKigyoCode = TBR020_HEADER_KIGYO_CODE;
                }
                if (TBR020_HEADER_TENPO_PKEY !== "") {
                    xTenpoPkey = TBR020_HEADER_TENPO_PKEY.substring(0, 12);
                }
                break;
            case "pageMoveTBF080": //勤怠締
                if ($kigyoCode.length) {
                    xKigyoCode = TBF080_KIGYO_CODE;
                }
                break;
        }
    }

    //店舗セレクト用
    var tenpoCriteriaFactory = function () {
        if ($kigyoCode.length) {
            return {"kigyoCode": $kigyoCode.val()};
        } else {
            return {"kigyoCode": 0};
        }
    };
    dfd_tenpoPkey = aspit.createSelectboxDeferred("tenpo", "#tenpoPkey", "pkey", "name", tenpoCriteriaFactory, xTenpoPkey, false, [{
        value: "0",
        text: "全ての店舗"
    }]);
    //部署セレクトDeferred作成
    asCreateBushoListForSearch();
    //企業セレクト用
    if ($kigyoCode.length) {
        var kigyoCriteriaFactory = function () {
            return {};
        };
        dfd_kigyoCode = aspit.createSelectboxDeferred("kigyo", "#kigyoCode", "code", "name", kigyoCriteriaFactory, xKigyoCode, false);

        //検索フォーム：企業セレクトの変更イベント
        $(document).on("change", "#kigyoCode", function () {
            dfd_tenpoPkey();
            dfd_bushoPkey()
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                });
        });
    }

    /*--------------------
     * 検索レイヤ表示用
     */
    if (!$(searchForm.isTenpo).val()) {
        aspit.apiSearch["tenpo"] = new AspitSearchTenpo();
    }
    //従業員検索レイヤ表示
    aspit.addTextSearchLayer("employee", "#idEmployeeSearch", 1, "#employeeCode", "#displayEmployeeName", function () {
        var kigyoCode = 0;
        if ($kigyoCode.length) {
            kigyoCode = $kigyoCode.val() - 0;
            if (kigyoCode === 0) {
                //企業CDは必須選択
                alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "企業"));
                return false;
            }
        }
        return {
            "kigyoCode": kigyoCode,
            "tenpoPkey": $tenpoPkey.val(),
            "bushoCode": $bushoPkey.val()
        };
    });
    //店舗検索レイヤ表示
    $(document).on("click", "#idTenpoSearch", function () {
        aspit.openSearchLayer(1, "tenpo", "#tenpoPkey", "pkey", "name", tenpoCriteriaFactory);
    });

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：検索条件
    $(document).on("change", "#searchForm input[name=searchCondition]", asChangeSearchCondition);
    //検索フォーム：検索条件 - 修正データ
    $(document).on("change", "#searchForm input[name=updateData]", asChangeUpdateData);
    //検索フォーム：対象期間・From～To
    $(document).on("change", "#targetDateFrom_Y, #targetDateFrom_M, #targetDateFrom_D", dateTargetDateFrom.setWeekName);
    $(document).on("change", "#targetDateTo_Y, #targetDateTo_M, #targetDateTo_D", dateTargetDateTo.setWeekName);
    //検索フォーム：店舗名
    $(document).on("change", "#tenpoPkey", function () {
        //部署リストを作成する
        dfd_bushoPkey();
    });
    //検索フォーム：数値入力レイヤ（※タブレットの場合のみ）
    if ($("#device").val() === "tablet") {
        var $employeeCode = $("#employeeCode");
        if (!aspit.bindInputNumber($employeeCode, $employeeCode, "従業員コード", 8)) {
            alert("数値入力の紐づけ失敗");
        }
        $employeeCode.attr("readonly", true);
        $employeeCode.on("focus", function () {
            $employeeCode.blur();
            isSoftwareKeyboard = true;
        });
    }

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#detailTableTBF050_meisai input, #detailTableTBF050_meisai select", function () {
        isModified_meisaiForm = true;
    });
    //明細部フォーム：確認チェック
    $(document).on("change", ".confirmFlag", function () {
        var xArray = this.id.split("_");
        asChangeConfirmFlag(xArray[1]);
    });

    /*--------------------
     * 勤怠詳細レイヤイベント割り当て
     */
    //勤怠詳細レイヤフォーム：編集フラグの有効可
    $(document).on("change", "#insertForm input, #insertForm select, #insertForm radio", function () {
        isModified_insertForm = true;
    });
    //勤怠詳細レイヤフォーム：応援交通費支払
    $(document).on("change", ".ouen-trafficCost-payment", function () {
        var xArray = this.name.split("_");
        asChangeOuenTrafficCostPayment(xArray[1]);
    });

    //店舗確認ボタンの表示制御
    if ($("#isTenpoCheck").val()) {
        $("#commandCheckTenpo").removeClass("display-none");
    }

    /*--------------------
     * その他
     */
    //取消処理( Ctrl+Z )無効化
    document.onkeydown = function (e) {
        if (!e) {
            if (event.ctrlKey && event.keyCode === 90) {
                if (event.preventDefault) {
                    event.preventDefault();
                } else {
                    event.returnValue = false;
                }
            }
        } else {
            if (e.ctrlKey && e.which === 90) {
                if (e.preventDefault) {
                    e.preventDefault();
                } else {
                    e.returnValue = false;
                }
            }
        }
    };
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
    //処理待ち画像表示
    aspit.openLoadingWait();

    if (vResetFlg) {
        //フォームコンポーネントの初期化
        searchForm.reset();
    }
    //表示制御
    aspit.toggleSearchBlock(true);
    asChangeSearchCondition();
    dateTargetDateFrom.setWeekName();
    dateTargetDateTo.setWeekName();
    $("#displayEmployeeName").empty();

    var $hidSearchCondition = $("#hidSearchCondition");
    if (vResetFlg && $hidSearchCondition.val() !== "") {
        //検索時の入力内容をセット
        $(searchForm.searchCondition).val([$hidSearchCondition.val()]);
        asChangeSearchCondition();
        $(searchForm.kintaiData).val([$("#hidKintaiData").val()]);
        $(searchForm.ouenData).val([$("#hidOuenData").val()]);
        $(searchForm.targetDateFrom_Y).val([$("#hidTargetDateFrom_Y").val()]);
        $(searchForm.targetDateFrom_M).val([$("#hidTargetDateFrom_M").val()]);
        $(searchForm.targetDateFrom_D).val([$("#hidTargetDateFrom_D").val()]);
        $(searchForm.targetDateTo_Y).val([$("#hidTargetDateTo_Y").val()]);
        $(searchForm.targetDateTo_M).val([$("#hidTargetDateTo_M").val()]);
        $(searchForm.targetDateTo_D).val([$("#hidTargetDateTo_D").val()]);
        $(searchForm.targetYm_Y).val([$("#hidTargetYm_Y").val()]);
        $(searchForm.targetYm_M).val([$("#hidTargetYm_M").val()]);
        $(searchForm.kigyoCode).val($("#hidKigyoCode").val());
        $(searchForm.tenpoPkey).val($("#hidTenpoPkey").val());
        $(searchForm.bushoPkey).val($("#hidBushoPkey").val());
        $(searchForm.employeeCode).val($("#hidEmployeeCode").val());
        dateTargetDateFrom.setWeekName();
        dateTargetDateTo.setWeekName();
    }

    //他画面からの遷移の場合は、検索条件をセットする
    if (!vResetFlg) {
        var $targetDateFrom_Y = $("#targetDateFrom_Y");
        var $targetDateFrom_M = $("#targetDateFrom_M");
        var $targetDateFrom_D = $("#targetDateFrom_D");
        switch (MOVE_FROM) {
            case "pageMoveTBR020": //勤怠一覧表
                //検索条件、対象期間
                if (TBR020_SEARCH_CONDITION === "0") {
                    //日別の場合は年月日検索
                    $(searchForm.searchCondition).val(["1"]);
                    asChangeSearchCondition();
                    $targetDateFrom_Y.val(TBR020_TARGET_DATE.substring(0, 4));
                    $targetDateFrom_M.val(TBR020_TARGET_DATE.substring(5, 7));
                    $targetDateFrom_D.val(TBR020_TARGET_DATE.substring(8, 10));
                    dateTargetDateFrom.setWeekName();
                } else {
                    //日別以外の場合は従業員検索
                    $(searchForm.searchCondition).val(["2"]);
                    asChangeSearchCondition();
                    $("#targetYm_Y").val(TBR020_TARGET_DATE.substring(0, 4));
                    $("#targetYm_M").val(TBR020_TARGET_DATE.substring(5, 7));
                }
                //社員CD
                if (TBR020_HEADER_EMPLOYEE_CODE !== "") {
                    $("#employeeCode").val(TBR020_HEADER_EMPLOYEE_CODE.substring(0, 9) - 0);
                }
                //打刻実績表示
                $(searchForm.meisaiDakokuDisplay).val([TBR020_MEISAI_DAKOKU_DISPLAY]);
                break;
            case "pageMoveTBF080": //勤怠締
                //検索条件は期間指定
                $(searchForm.searchCondition[2]).prop("checked", true);
                if (TBF080_UNKNOWN === "0") {
                    $(searchForm.overNight).prop("checked", false);
                    $(searchForm.errorData).prop("checked", true);
                    $(searchForm.updateData).prop("checked", false);
                    $(searchForm.dakokuDifference).prop("checked", false);
                    $(searchForm.dakokuNothing).prop("checked", false);
                    $(searchForm.unknownErrorData).prop("checked", false);
                } else {
                    $(searchForm.overNight).prop("checked", false);
                    $(searchForm.errorData).prop("checked", false);
                    $(searchForm.updateData).prop("checked", false);
                    $(searchForm.dakokuDifference).prop("checked", false);
                    $(searchForm.dakokuNothing).prop("checked", false);
                    $(searchForm.unknownErrorData).prop("checked", true);
                }
                asChangeSearchCondition();

                //対象期間From
                $targetDateFrom_Y.val(TBF080_TARGET_DATE_FROM.substring(0, 4));
                $targetDateFrom_M.val(TBF080_TARGET_DATE_FROM.substring(5, 7));
                $targetDateFrom_D.val(TBF080_TARGET_DATE_FROM.substring(8, 10));
                dateTargetDateFrom.setWeekName();

                //対象期間To
                $("#targetDateTo_Y").val(TBF080_TARGET_DATE_TO.substring(0, 4));
                $("#targetDateTo_M").val(TBF080_TARGET_DATE_TO.substring(5, 7));
                $("#targetDateTo_D").val(TBF080_TARGET_DATE_TO.substring(8, 10));
                dateTargetDateTo.setWeekName();
                break;
        }
    }

    //セレクトボックス全部クリア
    $("#kigyoCode, #tenpoPkey").empty();
    //セレクトボックス初期化処理
    if (dfd_kigyoCode) {
        //企業初期化
        //->店舗初期化
        //->処理待ち画像非表示化
        dfd_kigyoCode()
            .then(function () {
                return jQuery.when(dfd_tenpoPkey().then(function () {
                    return jQuery.when(dfd_bushoPkey());
                }));
            })
            .fail(function () {
                asShowCriticalErrorMessage(CODE_DB_ERROR);
            })
            .always(function () {
                if (MOVE_FROM === "pageMoveTBR020" || MOVE_FROM === "pageMoveTBF080") {
                    asOnClickSearchExecute("0");
                } else {
                    aspit.closeLoadingWait();
                }
            });
    } else {
        //店舗初期化
        //->処理待ち画像非表示化
        if (!$(searchForm.isTenpo).val()) {
            dfd_tenpoPkey()
                .then(function () {
                    return jQuery.when(dfd_bushoPkey());
                })
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                })
                .always(function () {
                    if (MOVE_FROM === "pageMoveTBR020" || MOVE_FROM === "pageMoveTBF080") {
                        asOnClickSearchExecute("0");
                    } else {
                        aspit.closeLoadingWait();
                    }
                });
        } else {
            dfd_bushoPkey()
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                })
                .always(function () {
                    if (MOVE_FROM === "pageMoveTBR020" || MOVE_FROM === "pageMoveTBF080") {
                        asOnClickSearchExecute("0");
                    } else {
                        aspit.closeLoadingWait();
                    }
                });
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "勤怠入力"))) {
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
    if (isModified_insertForm && isSoftwareKeyboard === false) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
    }
    if (isSoftwareKeyboard) {
        isSoftwareKeyboard = false;
    } else {
        isModified_insertForm = false;
    }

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
    $("#commandUpdate, #commandForceUpdate, #actionToggleCriteria, #criteriaArea").addClass("display-none");
    asShowMainMessage(getAspitMessage(vCode));
}

/**
 * 検索実行ボタン押下時処理。
 *
 * @param vKbn 0:検索実行、1:日付 or 従業員リンク押下
 */
function asOnClickSearchExecute(vKbn) {
    asHideMainMessage();
    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);

    //入力検索条件を検証する
    if (!afValidateSearchForm()) {
        aspit.closeLoadingWait();
        return;
    }
    if (isModified_meisaiForm) {
        var xMessage = "";
        if (vKbn === "0") {
            xMessage = getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH);
            if (!confirm(xMessage)) {
                return;
            }
        } else {
            xMessage = "入力途中のデータが存在します。\n画面を遷移するとそのデータがクリアされますがよろしいですか？";
            if ($("#hidInputControlForDetail").val() === "0") {
                if (!confirm(xMessage)) {
                    return;
                }
            }
        }
    }
    isModified_meisaiForm = false;

    //検索条件を保存
    $("#hidSearchCondition").val($(searchForm.searchCondition).filter(":checked").val());
    $("#hidKintaiData").val($(searchForm.kintaiData).filter(":checked").val());
    $("#hidOuenData").val($(searchForm.ouenData).filter(":checked").val());
    $("#hidTargetDateFrom_Y").val($(searchForm.targetDateFrom_Y).val());
    $("#hidTargetDateFrom_M").val($(searchForm.targetDateFrom_M).val());
    $("#hidTargetDateFrom_D").val($(searchForm.targetDateFrom_D).val());
    $("#hidTargetDateTo_Y").val($(searchForm.targetDateTo_Y).val());
    $("#hidTargetDateTo_M").val($(searchForm.targetDateTo_M).val());
    $("#hidTargetDateTo_D").val($(searchForm.targetDateTo_D).val());
    $("#hidTargetYm_Y").val($(searchForm.targetYm_Y).val());
    $("#hidTargetYm_M").val($(searchForm.targetYm_M).val());
    $("#hidKigyoCode").val($(searchForm.kigyoCode).val());
    $("#hidTenpoPkey").val($(searchForm.tenpoPkey).val());
    $("#hidBushoPkey").val($(searchForm.bushoPkey).val());
    $("#hidEmployeeCode").val($(searchForm.employeeCode).val());

    searchForm.pageNumber.value = 1;

    var xMergeData = [
        {"name": "selectedKigyoName", "value": $("#kigyoCode option:selected").text()}
        ,
        {"name": "selectedTenpoName", "value": $("#tenpoPkey option:selected").text()}
        ,
        {"name": "selectedBushoName", "value": $("#bushoPkey option:selected").text()}
    ];
    //従業員名の表示クリア
    $("#displayEmployeeName").empty();
    //検索実行
    asSearchMeisai(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateSearchForm() {
    const searchCondition = $(searchForm.searchCondition).filter(":checked").val();
    const $targetDateFrom_Y = $("#targetDateFrom_Y");
    const $targetDateFrom_M = $("#targetDateFrom_M");
    const $targetDateFrom_D = $("#targetDateFrom_D");
    const $targetDateTo_Y = $("#targetDateTo_Y");
    const $targetDateTo_M = $("#targetDateTo_M");
    const $targetDateTo_D = $("#targetDateTo_D");
    const $tenpoPkey = $("#tenpoPkey");
    const $bushoPkey = $("#bushoPkey");
    const $employeeCode = $("#employeeCode");
    let xDate;

    //対象期間：妥当性チェック・範囲チェック
    switch (searchCondition) {
        case "1": //年月日
            if (!aspit.validateDateByPrefix("targetDateFrom", "対象期間")) {
                return false;
            }
            xDate = $targetDateFrom_Y.val() + "/" + $targetDateFrom_M.val() + "/" + $targetDateFrom_D.val();
            if (DEFAULT_DATE_3MONTHS_LATER < xDate) {
                alert(`対象期間には${DEFAULT_DATE_3MONTHS_LATER}までの日付を入力してください。`);
                aspit.setFocus($targetDateFrom_Y);
                return false;
            }
            break;
        case "3": //期間指定
            if ($(searchForm.overNight).filter(":checked").val() !== "1" && $(searchForm.errorData).filter(":checked").val() !== "1" &&
                $(searchForm.updateData).filter(":checked").val() !== "1" && $(searchForm.unknownErrorData).filter(":checked").val() !== "1") {
                alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "期間指定の検索条件"));
                aspit.setFocus($(searchForm.overNight));
                return false;
            }
            if ($(searchForm.updateData).filter(":checked").val() === "1" &&
                $(searchForm.dakokuDifference).filter(":checked").val() !== "1" && $(searchForm.dakokuNothing).filter(":checked").val() !== "1") {
                alert("修正データ選択時は、打刻差異か打刻無のどちらかを選択してください。");
                aspit.setFocus($(searchForm.dakokuDifference));
                return false;
            }
            if (!aspit.validateDateByPrefix("targetDateFrom", "対象期間(開始)")) {
                return false;
            }
            if (!aspit.validateDateByPrefix("targetDateTo", "対象期間(終了)")) {
                return false;
            }
            xDate = $targetDateFrom_Y.val() + "/" + $targetDateFrom_M.val() + "/" + $targetDateFrom_D.val();
            if (DEFAULT_DATE_3MONTHS_LATER < xDate) {
                alert(`対象期間(開始)には${DEFAULT_DATE_3MONTHS_LATER}までの日付を入力してください。`);
                aspit.setFocus($targetDateFrom_Y);
                return false;
            }
            xDate = $targetDateTo_Y.val() + "/" + $targetDateTo_M.val() + "/" + $targetDateTo_D.val();
            if (DEFAULT_DATE_3MONTHS_LATER < xDate) {
                alert(`対象期間(終了)には${DEFAULT_DATE_3MONTHS_LATER}までの日付を入力してください。`);
                aspit.setFocus($targetDateTo_Y);
                return false;
            }
            if (!aspit.validateCompareDateByPrefix("targetDateFrom", "targetDateTo", "対象期間")) {
                return false;
            }
            break;
    }

    //店舗名：必須チェック
    if ($bushoPkey.val() !== "0" && $tenpoPkey.val() === "0") {
        alert("部署選択時は店舗選択が必須になります。");
        aspit.setFocus($tenpoPkey);
        return false;
    }
    if (searchCondition === "1" || searchCondition === "3") {
        if ($tenpoPkey.val() === "0") {
            if (isModified_meisaiForm === false) {
                if (!confirm("店舗が選択されていません。宜しいでしょうか？")) {
                    aspit.setFocus($tenpoPkey);
                    return false;
                }
            }
        }
    }

    //従業員：数値チェック・桁数チェック・必須チェック
    if (!aspit.validateNumericCode1($employeeCode, "従業員コード", 8)) {
        return false;
    }
    if (searchCondition === "2") {
        if (!aspit.validateNotEmpty($employeeCode, "従業員コード")) {
            return false;
        }
    }

    //チェックOK
    return true;
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @param vKbn 0:更新、1:強制更新、2:ページ遷移
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisaiForm(vKbn) {
    const xMeisaiCount = $("#hidMeisaiCount").val();
    let xWorkType;
    let xErrFlg = false;
    let xDayFlg = false;
    let xStart;
    let xEnd;
    let xChange;
    let xMsg;
    let xTraining = false;

    for (let xIdx = 0; xIdx < xMeisaiCount; xIdx++) {
        const xIsTodayOrPast = $("#hidIsTodayOrPast_" + xIdx).val();
        if ($("#hidInputControl_" + xIdx).val() === "0" && $("#hidIsAfter3Months_" + xIdx).val() === "0" && $("#hidIsFutureWorking_" + xIdx).val() === "0") {
            const $workKubun = $("#workKubun_" + xIdx);
            const $workStartTime = $("#workStartTime_" + xIdx);
            const $workEndTime = $("#workEndTime_" + xIdx);
            const $rest1StartTime = $("#rest1StartTime_" + xIdx);
            const $rest1EndTime = $("#rest1EndTime_" + xIdx);
            const $rest2StartTime = $("#rest2StartTime_" + xIdx);
            const $rest2EndTime = $("#rest2EndTime_" + xIdx);
            const $rest3StartTime = $("#rest3StartTime_" + xIdx);
            const $rest3EndTime = $("#rest3EndTime_" + xIdx);
            const $count1 = $("#count1_" + xIdx);
            const $count2 = $("#count2_" + xIdx);
            const $count3 = $("#count3_" + xIdx);
            const $count4 = $("#count4_" + xIdx);
            const $count5 = $("#count5_" + xIdx);
            const $hidWorkTime = $("#hidWorkTime_" + xIdx);
            const $hidOuenDisplayKubun = $("#hidOuenDisplayKubun_" + xIdx);
            const $hidDateChangeTime = $("#hidDateChangeTime_" + xIdx);
            const $hidDefaultWorkKubun = $("#hidDefaultWorkKubun_" + xIdx);
            const $hidEmployeeCode = $("#hidEmployeeCode_" + xIdx);
            const $hidErrorFlg = $("#hidErrorFlg_" + xIdx);
            const $hidPaidHolidayConfig = $("#hidPaidHolidayConfig_" + xIdx);
            const $hidPaidHolidayManagement = $("#hidPaidHolidayManagement_" + xIdx);
            const $cell = $("#tr_" + xIdx + " td");

            if (xIsTodayOrPast === "1") {
                //未来日でない場合のみ行う
                if ($cell.hasClass("record-cell-error-data") === false) {
                    //単価時間、労働時間の計算(※エラーデータ以外が対象)
                    asCalculateWorkTime(xIdx);
                }
            }

            //勤務種別(出勤 or 欠勤)を取得
            xWorkType = $workKubun.val();
            xWorkType = xWorkType.substring(2, 3);

            if (xIsTodayOrPast === "1") {
                //未来日でない場合のみ行う
                //勤務種別が欠勤で、出勤・退勤・休憩・カウント項目に入力がある場合
                if (xWorkType !== "0") {
                    if ($workStartTime.val() !== "" || $workEndTime.val() !== "" ||
                        $rest1StartTime.val() !== "" || $rest1EndTime.val() !== "" ||
                        $rest2StartTime.val() !== "" || $rest2EndTime.val() !== "" ||
                        $rest3StartTime.val() !== "" || $rest3EndTime.val() !== "" ||
                        ($count1.val() !== "" && $count1.val() !== undefined) ||
                        ($count2.val() !== "" && $count2.val() !== undefined) ||
                        ($count3.val() !== "" && $count3.val() !== undefined) ||
                        ($count4.val() !== "" && $count4.val() !== undefined) ||
                        ($count5.val() !== "" && $count5.val() !== undefined)) {
                        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "正しい勤務区分"));
                        $workKubun.focus();
                        return false;
                    }
                }
            }

            if (xIsTodayOrPast === "1") {
                //未来日でない場合のみ行う
                //応援データが存在する場合、勤務種別が欠勤であれば強制的に通常にセットする
                if (xWorkType !== "0" && $hidOuenDisplayKubun.val() === "2") {
                    $workKubun.val(WORK_TYPE_NORMAL);
                    $hidErrorFlg.val("1");
                    asSetBGColor(xIdx);
                    xWorkType = "0";
                }
            }

            //有休残管理ありの場合
            if ($hidPaidHolidayConfig.val() !== "0") {
                //有休残管理と勤務区分のチェック
                if ($hidPaidHolidayManagement.val() === "0" && ($workKubun.val().substring(3, 5) === "05" || $workKubun.val().substring(3, 5) === "07")) {
                    alert("有休管理が未登録の場合、もしくは有休の運用開始日より前の場合は勤務区分で有休(残管理有)を選択できません。");
                    return false;
                }
                //有休残の初期化
                if (xIdx === 0) {
                    for (let xIdx0 = 0; xIdx0 < xMeisaiCount; xIdx0++) {
                        const $hidPaidHolidayCount = $("#hidPaidHolidayCount_" + xIdx0);
                        const $hidDefaultPaidHolidayCount = $("#hidDefaultPaidHolidayCount_" + xIdx0);
                        $hidPaidHolidayCount.val($hidDefaultPaidHolidayCount.val());
                    }
                }
                //勤務区分が「有休」に変更された場合
                if ($hidDefaultWorkKubun.val() !== $workKubun.val() && $workKubun.val().substring(3, 5) === "05") {
                    for (let xIdx1 = 0; xIdx1 < xMeisaiCount; xIdx1++) {
                        const $hidEmployeeCode1 = $("#hidEmployeeCode_" + xIdx1);
                        const $hidPaidHolidayCount1 = $("#hidPaidHolidayCount_" + xIdx1);
                        const $hidPaidHolidayManagement1 = $("#hidPaidHolidayManagement_" + xIdx1);
                        //社員CDが最初にヒットした行の有休残を減算する
                        if ($hidEmployeeCode.val() === $hidEmployeeCode1.val() && $hidPaidHolidayManagement1.val() === "1") {
                            $hidPaidHolidayCount1.val($hidPaidHolidayCount1.val() - 1);
                            break;
                        }
                    }
                }
                //勤務区分が「半日休暇」に変更された場合
                if ($hidDefaultWorkKubun.val() !== $workKubun.val() && $workKubun.val().substring(3, 5) === "07") {
                    for (let xIdx2 = 0; xIdx2 < xMeisaiCount; xIdx2++) {
                        const $hidEmployeeCode2 = $("#hidEmployeeCode_" + xIdx2);
                        const $hidPaidHolidayCount2 = $("#hidPaidHolidayCount_" + xIdx2);
                        const $hidPaidHolidayManagement2 = $("#hidPaidHolidayManagement_" + xIdx2);
                        //社員CDが最初にヒットした行の有休残を減算する
                        if ($hidEmployeeCode.val() === $hidEmployeeCode2.val() && $hidPaidHolidayManagement2.val() === "1") {
                            $hidPaidHolidayCount2.val($hidPaidHolidayCount2.val() - 0.5);
                            break;
                        }
                    }
                }
                //勤務区分が「有休」から変更された場合
                if ($hidDefaultWorkKubun.val() !== $workKubun.val() && $hidDefaultWorkKubun.val().substring(3, 5) === "05") {
                    for (let xIdx3 = 0; xIdx3 < xMeisaiCount; xIdx3++) {
                        const $hidEmployeeCode3 = $("#hidEmployeeCode_" + xIdx3);
                        const $hidPaidHolidayCount3 = $("#hidPaidHolidayCount_" + xIdx3);
                        const $hidPaidHolidayManagement3 = $("#hidPaidHolidayManagement_" + xIdx3);
                        //社員CDが最初にヒットした行の有休残を加算する
                        if ($hidEmployeeCode.val() === $hidEmployeeCode3.val() && $hidPaidHolidayManagement3.val() === "1") {
                            $hidPaidHolidayCount3.val(($hidPaidHolidayCount3.val() - 0) + 1);
                            break;
                        }
                    }
                }
                //勤務区分が「半日休暇」から変更された場合
                if ($hidDefaultWorkKubun.val() !== $workKubun.val() && $hidDefaultWorkKubun.val().substring(3, 5) === "07") {
                    for (let xIdx4 = 0; xIdx4 < xMeisaiCount; xIdx4++) {
                        const $hidEmployeeCode4 = $("#hidEmployeeCode_" + xIdx4);
                        const $hidPaidHolidayCount4 = $("#hidPaidHolidayCount_" + xIdx4);
                        const $hidPaidHolidayManagement4 = $("#hidPaidHolidayManagement_" + xIdx4);
                        //社員CDが最初にヒットした行の有休残を加算する
                        if ($hidEmployeeCode.val() === $hidEmployeeCode4.val() && $hidPaidHolidayManagement4.val() === "1") {
                            $hidPaidHolidayCount4.val(($hidPaidHolidayCount4.val() - 0) + 0.5);
                            break;
                        }
                    }
                }
            }

            //勤務種別が出勤で実労働時間が0
            if (xWorkType === "0" && $hidWorkTime.val() - 0 === 0 && !xErrFlg) {
                xErrFlg = true;
            } else {
                if ($hidWorkTime.val() > 0 && !xDayFlg) {
                    //日付切替時間を跨いだ勤怠データには、Warning表示
                    xStart = $workStartTime.val();
                    xEnd = $workEndTime.val();
                    xChange = $hidDateChangeTime.val();
                    if (((xStart === xEnd) || ((xStart > xEnd) && (xStart < xChange || xEnd > xChange)) || (xStart < xEnd && xStart < xChange && xEnd > xChange)) === true) {
                        xDayFlg = true;
                    }
                }
            }

            //研修者チェック
            var $hidTrainingKubun = $("#hidTrainingKubun_" + xIdx);
            var $hidTrainingCompletionDate = $("#hidTrainingCompletionDate_" + xIdx);
            var $hidTrainingScheduledDate = $("#hidTrainingScheduledDate_" + xIdx);
            var $hidNengappi = $("#hidNengappi_" + xIdx);
            if ($hidTrainingKubun.val() === "1") {
                if (($hidTrainingCompletionDate.val() !== "9999/99/99" && $hidTrainingCompletionDate.val() > $hidNengappi.val()) || ($hidTrainingScheduledDate.val() !== "9999/99/99" && $hidTrainingScheduledDate.val() > $hidNengappi.val())) {
                    xTraining = true;
                }
            }
        }
    }

    //有休残の判定
    for (let xIdx5 = 0; xIdx5 < xMeisaiCount; xIdx5++) {
        const $hidPaidHolidayCount5 = $("#hidPaidHolidayCount_" + xIdx5);
        if ($hidPaidHolidayCount5.val() < 0) {
            alert("有休日数が不足しています。");
            return false;
        }
    }

    //ページ遷移の場合はここで終了
    if (vKbn === "2") {
        return true;
    }

    if (xTraining) {
        if (!confirm("更新するデータの中に研修期間のデータが含まれています。" +
            "\n更新処理を実行する場合、以下の内容をご確認ください。" +
            "\n" +
            "\n・入力した日以外にも、研修期間か終了後か、に違いが発生する可能性がありますので、対象期間の再計算処理を実行してください" +
            "\n・研修終了処理済みの従業員は、再計算処理を実行すると研修終了設定が解除されますので、研修者一覧でもう一度研修終了処理を実行してください" +
            "\n・研修終了処理を実行した後、再計算処理を念のためもう一度実行してください")) {
            return false;
        }
    }

    if (xErrFlg) {
        if (xDayFlg) {
            xMsg = "エラーデータ及び日付跨ぎのデータがありますが、更新してもよろしいですか？";
        } else {
            xMsg = "エラーデータがありますが、更新してもよろしいですか？";
        }
    } else {
        if (xDayFlg) {
            xMsg = "日付跨ぎのデータがありますが、更新してもよろしいですか？";
        } else {
            if (vKbn === "1") {
                xMsg = "変更していないデータも更新されますがよろしいですか？\n※最新の単価で人件費計算します";
            } else {
                xMsg = getAspitMessage(CODE_CONFIRM_UPDATE);
            }
        }
    }
    if (vKbn === "1") {
        if (xErrFlg || xDayFlg) {
            xMsg += "\n※変更していないデータも含め、最新の単価で人件費計算します";
        }
    }

    if (!confirm(xMsg)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * 勤怠詳細レイヤフォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateInsertForm() {
    var $insertTable_2 = $("#insertTable_2");
    var $insertTable_4 = $("#insertTable_4");
    var $trafficCost = $("#trafficCost");
    var $hidTrafficCost = $("#hidTrafficCost");
    var ouenMotoTenpo = $("#ouenMotoTenpo").val();
    var ouenMotoBusho = $("#ouenMotoBusho").val();
    var trafficCostAdditionKubun = $("#trafficCostAdditionKubun").val();
    var trafficCostKubun = $("#trafficCostKubun").val();
    var trafficCostEmployee = $("#trafficCostEmployee").val();
    var existOuenOtherTenpo = false;
    var existOuen = false;

    //自店交通費：数値チェック
    if ($hidTrafficCost.length) {
        if (!aspit.validateNumericCode0($hidTrafficCost, "自店交通費", 5)) {
            aspit.setFocus($trafficCost);
            return false;
        }
    }

    var checkNG = false;
    $insertTable_2.find("tbody").find("tr").each(function () {
        var $ouenSakiTenpo = $(this).find(".ouenSakiTenpo").find("select");
        var $ouenSakiBusho = $(this).find(".ouenSakiBusho").find("select");
        var $ouenStartTime = $(this).find(".ouenStartTime").find("input[type='text']");
        var $ouenEndTime = $(this).find(".ouenEndTime").find("input[type='text']");
        var $ouenTrafficCost = $(this).find(".ouenTrafficCost").find("input[type='text']");
        var $hidOuenTrafficCost = $(this).find(".ouenTrafficCost").find("input[type='hidden']");

        //所属店舗＆所属部署への応援データはNG
        if ($ouenSakiTenpo.val() - 0 === ouenMotoTenpo - 0 && $ouenSakiBusho.val() - 0 === ouenMotoBusho - 0) {
            alert(getAspitMessage(CODE_FOOD_DISABLED_SELF_OUEN));
            aspit.setFocus($ouenSakiTenpo);
            checkNG = true;
            return false;
        }
        //応援先店舗名,応援先部署名,開始時刻,終了時刻,応援交通費：必須チェック（いずれかの入力があれば、応援交通費以外は必須）
        if ($ouenSakiTenpo.val() - 0 === 0 && $ouenSakiBusho.val() - 0 === 0 && $ouenStartTime.val() === "" && $ouenEndTime.val() === "") {
            if (!($ouenTrafficCost.val() === "" || $ouenTrafficCost.val() - 0 === 0 || $hidOuenTrafficCost.val() === "" || $hidOuenTrafficCost.val() - 0 === 0)) {
                alert(getAspitMessage(CODE_FOOD_VALIDATE_ILLEGAL_OUEN));
                aspit.setFocus($ouenSakiTenpo);
                checkNG = true;
                return false;
            }
            $(this).find(".countItem").each(function () {
                var $count = $(this).find("input[type='text']");
                if ($count.val() !== "") {
                    alert(getAspitMessage(CODE_FOOD_VALIDATE_ILLEGAL_OUEN));
                    aspit.setFocus($ouenSakiTenpo);
                    checkNG = true;
                    return false;
                }
            });
        } else {
            if ($ouenSakiTenpo.val() - 0 === 0 || $ouenSakiBusho.val() - 0 === 0 || $ouenStartTime.val() === "" || $ouenEndTime.val() === "") {
                alert(getAspitMessage(CODE_FOOD_VALIDATE_ILLEGAL_OUEN));
                if ($ouenSakiTenpo.val() - 0 === 0) {
                    aspit.setFocus($ouenSakiTenpo);
                } else if ($ouenSakiBusho.val() - 0 === 0) {
                    aspit.setFocus($ouenSakiBusho);
                } else if ($ouenStartTime.val() === "") {
                    aspit.setFocus($ouenStartTime);
                } else {
                    aspit.setFocus($ouenEndTime);
                }
                checkNG = true;
                return false;
            }
        }
        //応援交通費：数値チェック
        if (!aspit.validateNumericCode0($hidOuenTrafficCost, "応援交通費", 5)) {
            aspit.setFocus($ouenTrafficCost);
            checkNG = true;
            return false;
        }
        //ｶｳﾝﾄ1～5：数値チェック
        $(this).find(".countItem").each(function () {
            var $count = $(this).find("input[type='text']");
            if (!aspit.validateNumericCode0($count, "ｶｳﾝﾄ", 2)) {
                checkNG = true;
                return false;
            }
        });
        //他店舗への応援がある場合
        if ($ouenSakiTenpo.val() - 0 !== 0 && ($ouenSakiTenpo.val() - 0 !== ouenMotoTenpo - 0)) {
            existOuenOtherTenpo = true;
        }
        //応援データの入力がある場合
        if ($ouenSakiTenpo.val() - 0 !== 0 && $ouenSakiBusho.val() - 0 !== 0 && $ouenStartTime.val() !== "" && $ouenEndTime.val() !== "") {
            existOuen = true;
        }
        if (checkNG) {
            return false;
        }
    });
    if (checkNG) {
        return false;
    }

    //応援時間：勤怠時間内チェック
    var $workStartTime = $("#workStartTime");
    var $workEndTime = $("#workEndTime");
    var kintaiStart = $workStartTime.text().trim();
    var kintaiEnd = $workEndTime.text().trim();
    var ouenStart;
    var ouenEnd;
    var xHour;
    var xMinute;
    var meisaiCount = $insertTable_2.find("tbody").find("tr").length;
    if (kintaiStart !== "" && kintaiEnd !== "") {
        if (kintaiStart > kintaiEnd) {
            xHour = kintaiEnd.split(":")[0];
            xMinute = kintaiEnd.split(":")[1];
            kintaiEnd = String(Number(xHour) + 24) + ":" + xMinute;
        }
        for (var j = 0; j < meisaiCount; j++) {
            var $ouenStart = $("input[name=ouenStartTime_" + j + "]");
            var $ouenEnd = $("input[name=ouenEndTime_" + j + "]");
            ouenStart = $ouenStart.val();
            ouenEnd = $ouenEnd.val();
            //このとき、応援時間の必須チェックはOKのはずなので、「ouenStart」が空白の場合、処理をスキップする
            if (ouenStart !== "") {
                if ($workStartTime.text().trim() === $workEndTime.text().trim()) {
                    //出勤と退勤が同じ場合
                    if ((kintaiStart > ouenStart) && (kintaiStart < ouenEnd)) {
                        //出勤(退勤)を挟むのはNG
                        alert(getAspitMessage(CODE_FOOD_VALIDATE_OVERLAP_OUEN_WORK, kintaiStart, $workEndTime.text().trim()));
                        aspit.setFocus($ouenStart);
                        return false;
                    }
                    if (kintaiStart >= ouenEnd) {
                        xHour = ouenEnd.split(":")[0];
                        xMinute = ouenEnd.split(":")[1];
                        ouenEnd = String(Number(xHour) + 24) + ":" + xMinute;
                    }
                    xHour = $workEndTime.text().trim().split(":")[0];
                    xMinute = $workEndTime.text().trim().split(":")[1];
                    kintaiEnd = String(Number(xHour) + 24) + ":" + xMinute;
                } else {
                    //出勤と退勤が異なる場合
                    if (kintaiStart > ouenEnd) {
                        xHour = ouenEnd.split(":")[0];
                        xMinute = ouenEnd.split(":")[1];
                        ouenEnd = String(Number(xHour) + 24) + ":" + xMinute;
                    }
                }
                if (kintaiStart > ouenStart) {
                    xHour = ouenStart.split(":")[0];
                    xMinute = ouenStart.split(":")[1];
                    ouenStart = String(Number(xHour) + 24) + ":" + xMinute;
                }
                if ((kintaiStart > ouenStart) || (kintaiEnd < ouenStart) || (kintaiStart > ouenEnd) || (kintaiEnd < ouenEnd) || (ouenStart >= ouenEnd)) {
                    alert(getAspitMessage(CODE_FOOD_VALIDATE_OVERLAP_OUEN_WORK, kintaiStart, $workEndTime.text().trim()));
                    aspit.setFocus($ouenStart);
                    return false;
                }
            }
        }
    }

    //応援時間：重複チェック
    if (meisaiCount > 1) {
        for (var xIdx1 = 0; xIdx1 < meisaiCount - 1; xIdx1++) {
            for (var xIdx2 = xIdx1 + 1; xIdx2 < meisaiCount; xIdx2++) {
                var $workStart_1 = $("input[name=ouenStartTime_" + xIdx1 + "]");
                var $workEnd_1 = $("input[name=ouenEndTime_" + xIdx1 + "]");
                var $workStart_2 = $("input[name=ouenStartTime_" + xIdx2 + "]");
                var $workEnd_2 = $("input[name=ouenEndTime_" + xIdx2 + "]");
                if ($workStart_1.val() !== "" && $workEnd_1.val() !== "" && $workStart_2.val() !== "" && $workEnd_2.val() !== "") {
                    if (afDuplicateOuenTime($workStart_1.val(), $workEnd_1.val(), $workStart_2.val(), $workEnd_2.val())) {
                        alert(getAspitMessage(CODE_FOOD_VALIDATE_OVERLAP_OUEN));
                        aspit.setFocus($workStart_1);
                        return false;
                    }
                }
            }
            xIdx2 = 1;
        }
    }

    //遅刻早退時間チェック
    var $lateEarlyHour = $("#lateEarly_Hour");
    var $lateEarlyMinute = $("#lateEarly_Minute");
    if ($lateEarlyHour.length) {
        if (!aspit.validateNumericCode0($lateEarlyHour, "遅刻早退時間(時間)", 2)) {
            return false;
        }
        if ($lateEarlyHour.val() < 0 || $lateEarlyHour.val() > 23) {
            alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "遅刻早退時間(時間)"));
            aspit.setFocus($lateEarlyHour);
            return false;
        }
        if (!aspit.validateNumericCode0($lateEarlyMinute, "遅刻早退時間(分)", 2)) {
            return false;
        }
        if ($lateEarlyMinute.val() < 0 || $lateEarlyMinute.val() > 59) {
            alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "遅刻早退時間(分)"));
            aspit.setFocus($lateEarlyMinute);
            return false;
        }
    }

    //調整人件費チェック
    $insertTable_4.find("tbody").find("tr").each(function () {
        var $personnelExpenses = $(this).find(".personnelExpenses").find("div");
        var $hidPersonnelExpenses = $(this).find(".personnelExpenses").find("input[type='hidden']");

        if (!aspit.validateNumericCode0($hidPersonnelExpenses, "調整人件費", 5)) {
            aspit.setFocus($personnelExpenses);
            checkNG = true;
            return false;
        }
    });
    if (checkNG) {
        return false;
    }

    if (trafficCostAdditionKubun !== "1") {
        //交通費加算区分が0(自店交通費を加算しない)の場合
        if (trafficCostKubun === "1" || trafficCostKubun === "2") {
            //交通費区分が日単位か日単位(上限あり)の場合
            if (existOuenOtherTenpo) {
                //他店舗への応援がある場合、自店交通費をクリアするか確認する
                if ($trafficCost.val().replace(/,/g, "") - 0 > 0) {
                    if (confirm(getAspitMessage(CODE_FOOD_CONFIRM_CLEAR_TRAFFIC_COST))) {
                        $trafficCost.val(0);
                        $hidTrafficCost.val(0);
                    }
                }
            }
            if (!existOuen) {
                //応援なしの場合、自店交通費をマスタからセットするか確認する
                if ($trafficCost.val().replace(/,/g, "") - 0 === 0) {
                    if (confirm("自店交通費をマスタからセットしますか？")) {
                        $trafficCost.val(aspit.numberFormat(trafficCostEmployee - 0));
                        $hidTrafficCost.val(trafficCostEmployee);
                    }
                }
            }
        }
    }

    //遅刻早退時間チェック
    if ($lateEarlyHour.val() - 0 === 0 && $lateEarlyMinute.val() - 0 === 0) {
        alert("遅刻早退時間が0のため、勤務区分を通常勤務へ変更します。");
        var xIdx = $("#rowIndex").val();
        $("#workKubun_" + xIdx).val(WORK_TYPE_NORMAL);
        $("#workKubunNormalFlg").val("1");
    }

    //チェックOK
    return true;
}

/**
 * 応援時間の重複チェック処理。
 *
 * @param vTime1From 開始時間1
 * @param vTime1To 終了時間1
 * @param vTime2From 開始時間2
 * @param vTime2To 終了時間2
 * @returns {boolean} true:重複している、false:重複していない
 */
function afDuplicateOuenTime(vTime1From, vTime1To, vTime2From, vTime2To) {
    var duplicateFlag = false;
    var HH1 = 0;
    var HH2 = 0;

    if (vTime1From === "" && vTime1To === "" && vTime2From === "" && vTime2To === "") {
        return duplicateFlag;
    }
    //開始時間 > 終了時間の場合、終了時間に + 24時間
    if (vTime1From > vTime1To) {
        HH1 = Number(vTime1To.substr(0, 2)) + 24;
        vTime1To = HH1 + vTime1To.substr(2, 3);
        if (vTime1From > vTime2To) {
            HH2 = Number(vTime2From.substr(0, 2)) + 24;
            vTime2From = HH2 + vTime2From.substr(2, 3);
            HH2 = Number(vTime2To.substr(0, 2)) + 24;
            vTime2To = HH2 + vTime2To.substr(2, 3);
        }
    }
    if (vTime2From > vTime2To) {
        HH2 = Number(vTime2To.substr(0, 2)) + 24;
        vTime2To = HH2 + vTime2To.substr(2, 3);
        if (vTime2From > vTime1To) {
            HH2 = Number(vTime1From.substr(0, 2)) + 24;
            vTime1From = HH2 + vTime1From.substr(2, 3);
            HH2 = Number(vTime1To.substr(0, 2)) + 24;
            vTime1To = HH2 + vTime1To.substr(2, 3);
        }
    }
    //応援時間の重複チェック
    if ((vTime2From <= vTime1From && vTime1From < vTime2To) || (vTime2From < vTime1To && vTime1To < vTime2To) || (vTime1From <= vTime2From && vTime2To <= vTime1To)) {
        //重複している
        duplicateFlag = true;
    }
    return duplicateFlag;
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
    $("#commandUpdate, #commandForceUpdate").addClass("display-none");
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
            if ($("#hidUpdateButtonDisplay").val() === "1") {
                $("#commandUpdate, #commandForceUpdate").removeClass("display-none");
            }
            //明細の行数を取得する
            var meisaiCount = $("#detailTableTBF050_meisai").find("tbody").find("tr").length;
            for (var xIdx = 0; xIdx < meisaiCount; xIdx++) {
                if ($("#device").val() === "tablet") {
                    //タブレットの場合のみ、数値入力レイヤ作成
                    asCreateInputNumberLayer(xIdx, "3");
                }

                //シフトデータの文字色変更
                if ($("#hidShiftSettle_" + xIdx).val() === "1") {
                    $("#workStartTime_" + xIdx).css("color", "red");
                    $("#workEndTime_" + xIdx).css("color", "red");
                    $("#rest1StartTime_" + xIdx).css("color", "red");
                    $("#rest1EndTime_" + xIdx).css("color", "red");
                    $("#rest2StartTime_" + xIdx).css("color", "red");
                    $("#rest2EndTime_" + xIdx).css("color", "red");
                    $("#rest3StartTime_" + xIdx).css("color", "red");
                    $("#rest3EndTime_" + xIdx).css("color", "red");
                    $("#ouenTime_" + xIdx).css("color", "red");
                }
            }

            //ヘッダ再計算(表示ページを対象に集計)
            asOnClickRecalculation(true, false);

            //明細ヘッダの店舗名に選択値をセット
            var $headerTenpoCode = $("#headerTenpoCode");
            var $hidHeaderTenpoCode = $("#hidHeaderTenpoCode");
            if ($headerTenpoCode.length) {
                $headerTenpoCode.val($("#selectedTenpoCode").val());
                $hidHeaderTenpoCode.val($headerTenpoCode.val());
            }
            //明細ヘッダの部署名に選択値をセット
            var $headerBushoCode = $("#headerBushoCode");
            var $hidHeaderBushoCode = $("#hidHeaderBushoCode");
            var $selectedBushoCode = $("#selectedBushoCode");
            if ($headerBushoCode.length && $selectedBushoCode.val() !== "") {
                $headerBushoCode.val($selectedBushoCode.val());
                $hidHeaderBushoCode.val($headerBushoCode.val());
            }
            //明細ヘッダの従業員に選択値をセット
            var $headerEmployeeCode = $("#headerEmployeeCode");
            var $hidHeaderEmployeeCode = $("#hidHeaderEmployeeCode");
            if ($headerEmployeeCode.length) {
                $headerEmployeeCode.val($("#selectedEmployeeCode").val());
                $hidHeaderEmployeeCode.val($headerEmployeeCode.val());
            }

            searchForm.pageNumber.value = meisaiForm.pageNumber.value;
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        case CODE_SEARCHED_RECORD_LIMIT_OVER:
            asShowMainMessage(getAspitMessage(CODE_SEARCHED_RECORD_LIMIT_OVER, SEARCHED_RECORD_LIMIT_OVER));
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
 * (コマンド画面)店舗確認ボタン押下時処理。
 *
 */
function asOnClickCheckTenpo() {
    asHideMainMessage();
    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);

    //店舗確認レイヤ表示
    asOpenView04Layer(aspit.getFormData(searchForm, null, null));
}

/**
 * (明細出力)確認ボタン押下時処理。
 *
 * @param vIdx 明細行インデックス
 */
function asOnClickCheckKintaiDetail(vIdx) {
    asHideMainMessage();
    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);

    //勤怠詳細レイヤ表示
    asOpenView03Layer(aspit.getFormData(meisaiForm, null, null), vIdx);
}

/**
 * (勤怠詳細レイヤ)クリアボタン押下時処理。
 *
 * @param vObject
 */
function asOnClickClear(vObject) {
    //入力行をクリアする場合は編集フラグをON
    if (vObject.find("input[type='text']").val() !== "") {
        isModified_insertForm = true;
    }

    //応援先部署リストは空白のみ
    var $ouenSakiBusho = vObject.find(".ouen-saki-busho");
    $ouenSakiBusho.empty();
    $("<option>").attr("value", "0").text("").appendTo($ouenSakiBusho);
    vObject.find("select").val(0);
    vObject.find("input[type='text']").val("");
    vObject.find("input[type='radio']").val(["0"]).prop("disabled", true);
    document.getElementById(vObject.find('.displayOuenTrafficCost')[0].id).innerHTML = "0";
    vObject.find("input[type='hidden']").val("");
}

/**
 * (勤怠詳細レイヤ)応援先追加ボタン押下時処理。
 *
 */
function asOnClickRowInsert() {
    //レイヤの明細の行数を取得する
    var $insertTable2 = $("#insertTable_2");
    var xIdx = $insertTable2.find("tbody").find("tr").length;
    //応援データ表示用のテンプレートをコピーする
    var $tr = $("#ouenDataTemplateTable").find("tbody").find("tr").clone();
    //交通費支払元の初期値は「応援元」とする
    $tr.find(".ouen-trafficCost-payment").val(["0"]);
    //name属性名を変更する
    asRename($tr, xIdx);
    //レイヤの明細部に行を追加する
    $insertTable2.find("tbody").append($tr);
    //レイヤの高さを増加する
    var $view03LayerContainer = $("#view03LayerContainer");
    var height = $view03LayerContainer.height();
    $view03LayerContainer.height(height + 30);

    //応援先部署リスト作成
    asCreateBushoList(xIdx);
    //応援交通費支払元ラジオボタンの表示制御
    asDisplayControlOuenTrafficCostPayment(xIdx);
}

/**
 * name属性名変更処理。
 *
 * @param $tr 対象レコード
 * @param vIdx インデックス
 */
function asRename($tr, vIdx) {
    $tr.find(".ouen-saki-tenpo").attr({"name": "ouenSakiTenpo_" + vIdx, "id": "ouenSakiTenpo_" + vIdx});
    $tr.find(".ouen-saki-busho").attr({"name": "ouenSakiBusho_" + vIdx, "id": "ouenSakiBusho_" + vIdx});
    $tr.find(".ouen-start-time").attr({"name": "ouenStartTime_" + vIdx, "id": "ouenStartTime_" + vIdx});
    $tr.find(".ouen-end-time").attr({"name": "ouenEndTime_" + vIdx, "id": "ouenEndTime_" + vIdx});
    $tr.find(".ouen-trafficCost").attr({"name": "ouenTrafficCost_" + vIdx, "id": "ouenTrafficCost_" + vIdx});
    $tr.find(".hid-ouen-trafficCost").attr({"name": "hidOuenTrafficCost_" + vIdx, "id": "hidOuenTrafficCost_" + vIdx});
    $tr.find(".ouen-trafficCost-payment").attr({"name": "ouenTrafficCostPayment_" + vIdx});
    $tr.find(".hid-ouen-trafficCost-payment").attr({
        "name": "hidOuenTrafficCostPayment_" + vIdx,
        "id": "hidOuenTrafficCostPayment_" + vIdx
    });
    $tr.find(".hid-ouen-trafficCost-default").attr({
        "name": "hidOuenTrafficCostDefault_" + vIdx,
        "id": "hidOuenTrafficCostDefault_" + vIdx
    });
    $tr.find(".hid-ouen-trafficCost-payment-default").attr({
        "name": "hidOuenTrafficCostPaymentDefault_" + vIdx,
        "id": "hidOuenTrafficCostPaymentDefault_" + vIdx
    });
    $tr.find(".ouenCount1").attr({"name": "ouenCount1_" + vIdx, "id": "ouenCount1_" + vIdx});
    $tr.find(".ouenCount2").attr({"name": "ouenCount2_" + vIdx, "id": "ouenCount2_" + vIdx});
    $tr.find(".ouenCount3").attr({"name": "ouenCount3_" + vIdx, "id": "ouenCount3_" + vIdx});
    $tr.find(".ouenCount4").attr({"name": "ouenCount4_" + vIdx, "id": "ouenCount4_" + vIdx});
    $tr.find(".ouenCount5").attr({"name": "ouenCount5_" + vIdx, "id": "ouenCount5_" + vIdx});
}

/**
 * 応援交通費支払元ラジオボタンの表示制御。
 *
 * @param vIdx インデックス
 */
function asDisplayControlOuenTrafficCostPayment(vIdx) {
    //応援先店舗CDを取得する
    var ouenSakiTenpoCode = $("#ouenSakiTenpo_" + vIdx).val() - 0;
    //応援元店舗CDを取得する
    var ouenMotoTenpoCode = $("#ouenMotoTenpo").val() - 0;
    var $ouenTrafficCostPayment = $("input[name=ouenTrafficCostPayment_" + vIdx + "]");
    if (ouenSakiTenpoCode === 0) {
        //応援先店舗リストが空白の場合、「応援元」をセットする
        $ouenTrafficCostPayment.val(["0"]);
    } else {
        if (ouenSakiTenpoCode === ouenMotoTenpoCode) {
            //「応援元」をセットし、非活性にする
            $ouenTrafficCostPayment.val(["0"]).prop("disabled", true);
        } else {
            //活性にする
            $ouenTrafficCostPayment.prop("disabled", false);
        }
    }
    asChangeOuenTrafficCostPayment(vIdx);
}

/**
 * 部署セレクト(検索フォーム)作成処理。
 *
 */
function asCreateBushoListForSearch() {
    //Deferredの初期値を設定
    var xBushoPkey = "0";
    if (MOVE_FROM !== "") {
        switch (MOVE_FROM) {
            case "pageMoveTBR020": //勤怠一覧表
                if (TBR020_HEADER_BUSHO_PKEY !== "0") {
                    xBushoPkey = TBR020_HEADER_BUSHO_PKEY.substring(8, 12) - 0;
                }
                break;
        }
    }

    var $kigyoCode = $("#kigyoCode");
    var $tenpoPkey = $("#tenpoPkey");
    var bushoCriteriaFactory = function () {
        if ($kigyoCode.length) {
            return {
                "kigyoCode": $kigyoCode.val(),
                "tenpoPKey": $tenpoPkey.val()
            };
        } else {
            return {
                "kigyoCode": 0,
                "tenpoPKey": $tenpoPkey.val()
            };
        }
    };
    dfd_bushoPkey = aspit.createSelectboxDeferred("busho", "#bushoPkey", "code", "name", bushoCriteriaFactory, xBushoPkey, false, [{
        value: "0",
        text: "全ての部署"
    }]);
}

/**
 * 部署セレクト(勤怠詳細)作成処理。
 *
 * @param vIdx インデックス
 */
function asCreateBushoList(vIdx) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    var $ouenSakiTenpo = $("#ouenSakiTenpo_" + vIdx);
    var bushoCriteriaFactory = function () {
        return {
            "kigyoCode": $("#hidKigyoCode").val(),
            "tenpoCode": $("#ouenSakiTenpo_" + vIdx).val(),
            "ignoreWorkTenpo": 1
        };
    };
    var bushoCode = $("#ouenSakiBushoDefault_" + vIdx).val();
    var dfd_busho = aspit.createSelectboxDeferred("busho", "#ouenSakiBusho_" + vIdx, "code", "name", bushoCriteriaFactory, bushoCode, false, [{
        value: "0",
        text: ""
    }]);

    if ($("#device").val() === "tablet") {
        //タブレットの場合のみ、数値入力レイヤ作成
        asCreateInputNumberLayer(vIdx, "1");
    }

    dfd_busho().always(function () {
        var $ouenSakiBusho = $("#ouenSakiBusho_" + vIdx);
        if ($ouenSakiBusho.children("option").length <= 1) {
            //部署セレクトが空欄のみ ⇒ FC店舗以外の店舗に対する応援実績が存在するため、FC店舗でない店舗が選択されているので応援実績から部署情報を追加する
            $("input[name=ouenSakiBushoCode_" + $ouenSakiTenpo.val() + "]").each(function () {
                var xBushoId = $(this).data("id");
                var xBushoCode = $("#ouenSakiBushoCode_" + xBushoId).val();
                var xBushoName = $("#ouenSakiBushoName_" + xBushoId).val();
                $ouenSakiBusho.append($("<option>").attr("value", xBushoCode).text(xBushoName));
                $ouenSakiBusho.val(bushoCode);
            });
        }
        //部署セレクト初期化の１秒後に処理待ち画像非表示化（※暫定対応。本来はasGetOuenTrafficCostをDeferred化して、両方の完了後に処理待ち画像を非表示化する必要がある）
        window.setTimeout(aspit.closeLoadingWait, 1000);
    });
}

/**
 * 数値入力レイヤ作成処理。
 *
 * @param vIdx インデックス
 * @param vKbn 1:応援タブ(詳細画面)、2:遅刻早退・調整人件費タブ(詳細画面)、3:明細画面
 */
function asCreateInputNumberLayer(vIdx, vKbn) {
    if (vKbn === "1") {
        //自店交通費
        var $trafficCost = $("#trafficCost");
        if ($trafficCost.length) {
            if (!aspit.bindInputNumber($trafficCost, $trafficCost, "自店交通費", 5)) {
                alert("数値入力の紐づけ失敗");
            }
            $trafficCost.attr("readonly", true);
            $trafficCost.on("focus", function () {
                $trafficCost.blur();
                isSoftwareKeyboard = true;
            });
        }
        //応援交通費
        var $ouenTrafficCost = $("#ouenTrafficCost_" + vIdx);
        var $hidOuenTrafficCost = $("input[name=hidOuenTrafficCost_" + vIdx + "]");
        var $ouenTrafficCostId = "ouenTrafficCost_" + vIdx;
        if ($ouenTrafficCost.length) {
            if (!aspit.bindInputNumber($ouenTrafficCost, $hidOuenTrafficCost, "応援交通費", 5, 0, false, function () {
                document.getElementById($ouenTrafficCostId).innerHTML = aspit.numberFormat(Number(document.getElementById($ouenTrafficCostId).innerHTML));
            })) {
                alert("数値入力の紐づけ失敗");
            }
            $ouenTrafficCost.attr("readonly", true);
            $ouenTrafficCost.on("click", function () {
                isSoftwareKeyboard = true;
            });
        }
        //ｶｳﾝﾄ1～5(詳細画面)
        for (var $i = 1; $i <= 5; $i++) {
            var $inputOuenCount = $("input[name=ouenCount" + $i + "_" + vIdx + "]");
            var $ouenCountName = $("#ouenCountName" + $i);
            if ($inputOuenCount.length) {
                if (!aspit.bindInputNumber($inputOuenCount, $inputOuenCount, $ouenCountName.val(), 2)) {
                    alert("数値入力の紐づけ失敗");
                }
                $inputOuenCount.attr("readonly", true);
            }
        }
        $(".input-ouenCount").on("focus", function () {
            $(".input-ouenCount").blur();
            isSoftwareKeyboard = true;
        });
    } else if (vKbn === "2") {
        //遅刻早退(時間)
        var $lateEarly_Hour = $("#lateEarly_Hour");
        if ($lateEarly_Hour.length) {
            if (!aspit.bindInputNumber($lateEarly_Hour, $lateEarly_Hour, "遅刻早退(時間)", 2)) {
                alert("数値入力の紐づけ失敗");
            }
            $lateEarly_Hour.attr("readonly", true);
            $lateEarly_Hour.on("focus", function () {
                $lateEarly_Hour.blur();
                isSoftwareKeyboard = true;
            });
        }
        //遅刻早退(分)
        var $lateEarly_Minute = $("#lateEarly_Minute");
        if ($lateEarly_Minute.length) {
            if (!aspit.bindInputNumber($lateEarly_Minute, $lateEarly_Minute, "遅刻早退(分)", 2)) {
                alert("数値入力の紐づけ失敗");
            }
            $lateEarly_Minute.attr("readonly", true);
            $lateEarly_Minute.on("focus", function () {
                $lateEarly_Minute.blur();
                isSoftwareKeyboard = true;
            });
        }
        //調整人件費1～3
        for (var $j = 1; $j <= 3; $j++) {
            var $personnelExpenses = $("#personnelExpenses" + $j);
            var $hidPersonnelExpenses = $("input[name=hidPersonnelExpenses" + $j + "]");
            var $personnelExpensesName = $("#personnelExpensesName" + $j);
            if ($personnelExpenses.length) {
                if (!aspit.bindInputNumber($personnelExpenses, $hidPersonnelExpenses, $personnelExpensesName.val(), 5)) {
                    alert("数値入力の紐づけ失敗");
                }
                $personnelExpenses.attr("readonly", true);
            }
        }
        $(".input-personnelExpenses").on("click", function () {
            isSoftwareKeyboard = true;
        });
    } else if (vKbn === "3") {
        //ｶｳﾝﾄ1～5(明細画面)
        for (var $k = 1; $k <= 5; $k++) {
            var $inputCount = $("input[name=count" + $k + "_" + vIdx + "]");
            var $countName = $("#countName" + $k);
            if ($inputCount.length) {
                if (!aspit.bindInputNumber($inputCount, $inputCount, $countName.val(), 2)) {
                    alert("数値入力の紐づけ失敗");
                }
                $inputCount.attr("readonly", true);
            }
        }
        $(".input-count").on("focus", function () {
            $(".input-count").blur();
            isSoftwareKeyboard = true;
        });
    }
}

/**
 * 応援交通費の取得処理。
 *
 * @param vIdx インデックス
 */
function asGetOuenTrafficCost(vIdx) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    //応援先店舗CDを取得する
    var $ouenSakiTenpo = $("#ouenSakiTenpo_" + vIdx);
    var ouenSakiTenpoCode = $ouenSakiTenpo.val() - 0;
    if (ouenSakiTenpoCode === 0) {
        //応援先店舗リストが空白の場合、応援交通費は0とする
        document.getElementById("ouenTrafficCost_" + vIdx).innerHTML = 0;
        $("input[name=hidOuenTrafficCost_" + vIdx + "]").val(0);
        aspit.closeLoadingWait();
        return true;
    }
    //応援元店舗CDを取得する
    var ouenMotoTenpoCode = $("#ouenMotoTenpo").val() - 0;
    //応援先店舗のnameのインデックスを外す
    $ouenSakiTenpo.attr("name", "ouenSakiTenpo");
    var sendArray = $("#ouenSakiTenpo_" + vIdx + ", #hidEmployeeCode, #hidNengappi, #fcmode, #hidKigyoCode").toArray();
    var data = aspit.getFormData(null, sendArray, null);

    //Ajax呼び出し
    aspit.ajaxJSON({
        selector: "#layerLevel1Container"
        , name: "asGetOuenTrafficCost"
        , url: URL_GET_OUEN_TRAFFIC_COST
        , data: data
        , success: function (jsonData) {
            //応援先店舗のnameにインデックスを付与する
            $ouenSakiTenpo.attr("name", "ouenSakiTenpo_" + vIdx);
            var resultMessage = jsonData["resultMessage"];
            if (resultMessage !== "") {
                //レイヤにメッセージを表示して、処理を終了する
                asShowView03Message(resultMessage);
            } else {
                //応援交通費を書き換える
                //応援交通費
                var $ouenTrafficCostId = "ouenTrafficCost_" + vIdx;
                var $hidOuenTrafficCost = $("input[name=hidOuenTrafficCost_" + vIdx + "]");
                var $ouenTrafficCostPayment = $("input[name=ouenTrafficCostPayment_" + vIdx + "]");
                if (jsonData["isDataExist"]) {
                    document.getElementById($ouenTrafficCostId).innerHTML = jsonData["ouenSakiTenpoData"]["応援交通費"] - 0;
                    $hidOuenTrafficCost.val(jsonData["ouenSakiTenpoData"]["応援交通費"] - 0);
                } else {
                    document.getElementById($ouenTrafficCostId).innerHTML = 0;
                    $hidOuenTrafficCost.val(0);
                }
                //応援交通費のカンマフォーマット
                document.getElementById($ouenTrafficCostId).innerHTML = aspit.numberFormat(document.getElementById($ouenTrafficCostId).innerHTML);
                //交通費支払元
                if (ouenSakiTenpoCode !== ouenMotoTenpoCode) {
                    if (jsonData["isDataExist"]) {
                        $ouenTrafficCostPayment.val([jsonData["ouenSakiTenpoData"]["交通費支払元"]]);
                    } else {
                        $ouenTrafficCostPayment.val(0);
                    }
                    asChangeOuenTrafficCostPayment(vIdx);
                }
                //交通費支払元のデフォルトを設定
                if ($ouenTrafficCostPayment.filter(":checked").val() === "1") {
                    $("#hidOuenTrafficCostPaymentDefault_" + vIdx).val(1);
                } else {
                    $("#hidOuenTrafficCostPaymentDefault_" + vIdx).val(0);
                }
            }
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            aspit.closeLoadingWait();
        }
    });
}

/**
 * (店舗確認レイヤ)確認ボタン押下時処理。
 *
 * @param vIdx
 */
function asOnClickTenpoCheck(vIdx) {
    //入力データを検証する
    if (!afValidateTenpoCheckForm(vIdx)) {
        return;
    }
    //押下されたボタン種類に応じて確認区分を設定
    $("#hidCheckKubun").val("0");
    //押下された行インデックスを設定
    $("#hidSelectedRow").val(vIdx);
    //エラーデータチェック
    asGetKintaiErrorData(aspit.getFormData(tenpoCheckForm, null, null));
}

/**
 * (店舗確認レイヤ)社員確認ボタン押下時処理。
 *
 * @param vIdx
 */
function asOnClickShainCheck(vIdx) {
    //入力データを検証する
    if (!afValidateTenpoCheckForm(vIdx)) {
        return;
    }
    //押下されたボタン種類に応じて確認区分を設定
    $("#hidCheckKubun").val("1");
    //押下された行インデックスを設定
    $("#hidSelectedRow").val(vIdx);
    //エラーデータチェック
    asGetKintaiErrorData(aspit.getFormData(tenpoCheckForm, null, null));
}

/**
 * (店舗確認レイヤ)PA確認ボタン押下時処理。
 *
 * @param vIdx
 */
function asOnClickPaCheck(vIdx) {
    //入力データを検証する
    if (!afValidateTenpoCheckForm(vIdx)) {
        return;
    }
    //押下されたボタン種類に応じて確認区分を設定
    $("#hidCheckKubun").val("2");
    //押下された行インデックスを設定
    $("#hidSelectedRow").val(vIdx);
    //エラーデータチェック
    asGetKintaiErrorData(aspit.getFormData(tenpoCheckForm, null, null));
}

/**
 * 店舗確認レイヤフォーム入力データを検証する。
 *
 * @param vIdx
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateTenpoCheckForm(vIdx) {
    var targetYear = $("#getsudoYear_" + vIdx).val();
    var targetMonth = ("00" + $("#getsudoMonth_" + vIdx).val()).slice(-2);
    var targetGetsudo;

    //日付判定を用いてラベル表示の場合はhiddenから月度を取得する
    if (aspit.isValidDate(targetYear, targetMonth, "01")) {
        targetGetsudo = targetYear + "/" + targetMonth;
    } else {
        targetGetsudo = $("#hidGetsudo_" + vIdx).val();
    }

    //未来の確認チェック
    if ($("#hidBaseGetsudo").val() < targetGetsudo) {
        alert("来月以降の確認はできません。");
        return false;
    }

    //チェックOK
    return true;
}

/**
 * エラーデータチェック。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asGetKintaiErrorData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージをクリア
    asHideView04Message();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asGetKintaiErrorData"
        , url: URL_GET_KINTAI_ERROR_DATA
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {string} errorExist
             * @property {string} kintaiCheckErrFlg
             * @property {string} reCalculation
             */
            if (json.resultMessage !== "") {
                asShowView04Message(json.resultMessage);
            } else {
                if (json.kintaiCheckErrFlg === "0") {
                    //エラーデータがある場合、確認可
                    switch (true) {
                        case json.errorExist === "0" && json.reCalculation === "0":
                            //エラーデータ無、かつ、再計算対象無
                            if (confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
                                asInsertDataView04(vData);
                            }
                            break;
                        case json.errorExist === "1" && json.reCalculation === "0":
                            //エラーデータ有、かつ、再計算対象無
                            if (confirm("対象データにエラーデータが含まれています。確認処理を続行しますか？")) {
                                asInsertDataView04(vData);
                            }
                            break;
                        case json.errorExist === "0" && json.reCalculation === "1":
                            //エラーデータ無、かつ、再計算対象有
                            asShowView04Message("確認対象に再計算対象データが含まれているため処理を中断しました");
                            break;
                        case json.errorExist === "1" && json.reCalculation === "1":
                            //エラーデータ有、かつ、再計算対象有
                            asShowView04Message("確認対象に再計算対象データが含まれているため処理を中断しました");
                            break;
                    }
                } else if (json.kintaiCheckErrFlg === "1") {
                    //エラーデータがある場合、確認不可
                    switch (true) {
                        case json.errorExist === "0" && json.reCalculation === "0":
                            //エラーデータ無、かつ、再計算対象無
                            if (confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
                                asInsertDataView04(vData);
                            }
                            break;
                        case json.errorExist === "1" && json.reCalculation === "0":
                            //エラーデータ有、かつ、再計算対象無
                            asShowView04Message("確認対象にエラーデータが含まれているため処理を中断しました");
                            break;
                        case json.errorExist === "0" && json.reCalculation === "1":
                            //エラーデータ無、かつ、再計算対象有
                            asShowView04Message("確認対象に再計算対象データが含まれているため処理を中断しました");
                            break;
                        case json.errorExist === "1" && json.reCalculation === "1":
                            //エラーデータ有、かつ、再計算対象有
                            asShowView04Message("確認対象にエラーデータ・再計算対象データが含まれているため処理を中断しました");
                            break;
                    }
                }
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowView04Message(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 登録実行処理(店舗確認レイヤ)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */

function asInsertDataView04(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージをクリア
    asHideView04Message();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asInsertDataView04"
        , url: URL_INSERT_VIEW04
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultMessage !== "") {
                asShowView04Message(json.resultMessage);
            } else {
                asShowView04Message(getAspitMessage(CODE_UPDATE_SUCCESSFUL));
                //レイヤ明細Divを非表示
                $("#view04Meisai").hide();
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowView04Message(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 更新・強制更新ボタン押下時処理。
 *
 * @param vKbn 0:更新、1:強制更新
 */
function asOnClickUpdateData(vKbn) {
    var $commandUpdate = $("#commandUpdate");
    var $commandForceUpdate = $("#commandForceUpdate");
    //コマンドボタン・メッセージを非表示
    $commandUpdate.addClass("display-none");
    $commandForceUpdate.addClass("display-none");
    asHideMainMessage();
    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);

    //入力検索条件を検証する
    if (!afValidateMeisaiForm(vKbn)) {
        //コマンドボタンを表示
        $commandUpdate.removeClass("display-none");
        $commandForceUpdate.removeClass("display-none");
        return;
    }
    isModified_meisaiForm = false;

    //パラメータセット
    $("#updateKbn").val(vKbn);
    //更新実行
    asUpdateData(aspit.getFormData(meisaiForm, null, null));
}

/**
 * シフト反映ボタン押下時処理。
 *
 */
function asOnClickReflectShift() {
    asHideMainMessage();
    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);

    if (!confirm("シフトデータを反映します(入力済み勤怠データには反映しません)。\nよろしいですか？")) {
        return;
    }

    //コマンドボタン・メッセージを非表示
    $("#commandUpdate").addClass("display-none");
    $("#commandForceUpdate").addClass("display-none");

    //パラメータセット
    $("#shiftKbn").val("0");
    //シフト反映実行
    asGetShiftData(aspit.getFormData(meisaiForm, null, null), "0");
}

/**
 * シフト上書反映ボタン押下時処理。
 *
 */
function asOnClickOverwriteShift() {
    asHideMainMessage();
    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);

    if (!confirm("シフトデータを反映します(入力済み勤怠データを含みます)。\nよろしいですか？")) {
        return;
    }

    //コマンドボタン・メッセージを非表示
    $("#commandUpdate").addClass("display-none");
    $("#commandForceUpdate").addClass("display-none");

    //パラメータセット
    $("#shiftKbn").val("1");
    //シフト反映実行
    asGetShiftData(aspit.getFormData(meisaiForm, null, null), "1");
}

/**
 * 再計算ボタン押下時処理。
 *
 * @param vSearch 検索処理で呼ばれる場合はTrue
 * @param vShift シフト反映処理で呼ばれる場合はTrue
 */
function asOnClickRecalculation(vSearch, vShift) {
    var $headerTimeDisplayMethod = $("#hidHeaderTimeDisplayMethod");
    var xHidLine = $("#hidLine").val();
    var xWorkCount = 0;
    var xErrorCount = 0;
    var xCount1 = 0;
    var xCount2 = 0;
    var xCount3 = 0;
    var xCount4 = 0;
    var xCount5 = 0;
    var xWorkTime = 0;

    if (!vSearch) {
        if (xHidLine !== "") {
            //単価時間、労働時間の計算(休憩時間を加味するため)
            asCalculateWorkTime(xHidLine);
        }
    }

    for (var xIdx = 0; xIdx < $("#hidMeisaiCount").val(); xIdx++) {
        if (vShift) {
            //単価時間、労働時間の計算
            asCalculateWorkTime(xIdx);
        }
        if (vSearch) {
            if (!afRestChk(xIdx)) {
                //ｴﾗｰの場合は単価時間、実労働時間を初期化
                afDefaultSet(xIdx);
            }
            //背景色をｾｯﾄ
            asSetBGColor(xIdx);
        }
        var $cell = $("#tr_" + xIdx + " td");
        if ($("#workKubun_" + xIdx).val().substring(2, 3) === "0") {
            xWorkCount += 1;
        }
        if ($cell.hasClass("record-cell-error-data") === true) {
            xErrorCount += 1;
        }
        xCount1 += ($("#count1_" + xIdx).val() - 0);
        xCount2 += ($("#count2_" + xIdx).val() - 0);
        xCount3 += ($("#count3_" + xIdx).val() - 0);
        xCount4 += ($("#count4_" + xIdx).val() - 0);
        xCount5 += ($("#count5_" + xIdx).val() - 0);
    }

    var xTan1Total = $("#hidTan1Total").val() - 0;
    var xTan2Total = $("#hidTan2Total").val() - 0;
    var xTan3Total = $("#hidTan3Total").val() - 0;
    var xTan4Total = $("#hidTan4Total").val() - 0;
    $("#headerWorkCount").text(xWorkCount);
    $("#headerErrorCount").text(xErrorCount);
    $("#headerCount1").text(xCount1);
    $("#headerCount2").text(xCount2);
    $("#headerCount3").text(xCount3);
    $("#headerCount4").text(xCount4);
    $("#headerCount5").text(xCount5);
    if ($headerTimeDisplayMethod.val() === "2") {
        xWorkTime = Number(xTan1Total) + Number(xTan2Total) + Number(xTan3Total) + Number(xTan4Total);
        $("#headerTanka1").text(afFmt60Data(String(xTan1Total), 1));
        $("#headerTanka2").text(afFmt60Data(String(xTan2Total), 1));
        $("#headerTanka3").text(afFmt60Data(String(xTan3Total), 1));
        $("#headerTanka4").text(afFmt60Data(String(xTan4Total), 1));
        $("#headerWorkTime").text(afFmt60Data(String(xWorkTime), 1));
    } else {
        xWorkTime = Math.round((Number(xTan1Total) + Number(xTan2Total) + Number(xTan3Total) + Number(xTan4Total)) * 100) / 100;
        $("#headerTanka1").text(afFmtData(String(xTan1Total), 2, 1));
        $("#headerTanka2").text(afFmtData(String(xTan2Total), 2, 1));
        $("#headerTanka3").text(afFmtData(String(xTan3Total), 2, 1));
        $("#headerTanka4").text(afFmtData(String(xTan4Total), 2, 1));
        $("#headerWorkTime").text(afFmtData(String(xWorkTime), 2, 1));
    }

    if (!vSearch) {
        //応援入人数と応援出人数を取得
        asGetOuenCount(aspit.getFormData(meisaiForm, null, null));
    }
}

/**
 * 応援入人数と応援出人数を取得。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asGetOuenCount(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asGetOuenCount"
        , url: URL_GET_OUEN_COUNT
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {string} ouenIn
             * @property {string} ouenOut
             */
            if (json.resultMessage !== "") {
                $("#headerOuenIn").text("");
                $("#headerOuenOut").text("");
            } else {
                $("#headerOuenIn").text(json.ouenIn);
                $("#headerOuenOut").text(json.ouenOut);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
        }
        , complete: function () { // 共通後処理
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
function asUpdateData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateData"
        , url: URL_UPDATE1
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {Object} criteria
             */
            if (json.resultMessage !== "") {
                //メッセージ表示
                asShowMainMessage(json.resultMessage);
                //検索条件入力部非表示化
                aspit.toggleSearchBlock(false);
                //明細Divを非表示
                $("#resultContainer").empty().hide();
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            } else {
                json.criteria["retryCount"] = 0;
                asLoadCommonFunctionKintaiBatch(json.criteria);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //メッセージ表示
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
            aspit.toggleSearchBlock(false);
            //明細Divを非表示
            $("#resultContainer").empty().hide();
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
        , complete: function () { // 共通後処理
        }
    });
}

/**
 * 勤怠共通バッチとの非同期通信。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asLoadCommonFunctionKintaiBatch(vData) {
    const xMergeData = [
        {"name": "createDateTime", "value": vData["createDateTime"]}
        ,
        {"name": "aspitID", "value": vData["aspitID"]}
        ,
        {"name": "kigyoCode", "value": vData["kigyoCode"]}
        ,
        {"name": "shainCode", "value": vData["shainCode"]}
        ,
        {"name": "nengappi", "value": vData["nengappi"]}
        ,
        {"name": "stampKubun", "value": ""}
        ,
        {"name": "stampTime", "value": ""}
        ,
        {"name": "roundTime", "value": ""}
        ,
        {"name": "count", "value": ""}
        ,
        {"name": "tenpoCode", "value": ""}
        ,
        {"name": "sessionID", "value": ""}
        ,
        {"name": "exeStartKubun", "value": 1}
        ,
        {"name": "retryCount", "value": vData["retryCount"]}
    ];

    const xData = aspit.getFormData(meisaiForm, xMergeData, null);
    aspit.ajaxJSON({
        name: "asLoadCommonFunctionKintaiBatch"
        , url: URL_UPDATE2
        , data: xData
        , success: function (json) {
            // 正常系処理
            const xMergeData = [
                {"name": "shoriId", "value": json.shoriId}
                ,
                {"name": "batchId", "value": json.batchId}
            ];
            const retryMaxCount = 3; //TODO:仮。Configの値を使用
            if (json.resultCode === CODE_COMMAND_ERROR && vData["retryCount"] < retryMaxCount) {
                //リトライ
                vData["retryCount"] += 1;
                asLoadCommonFunctionKintaiBatch(vData);
            } else {
                window.setTimeout(function () {
                    //2000ミリ秒後にチェック処理実行
                    const xData = aspit.getFormData(meisaiForm, xMergeData, null);
                    const xParameterMap = {
                        name: "asLoadCommonFunctionKintaiBatch"
                        , url: URL_UPDATE3
                        , interval: 2000
                        , data: xData
                        , success: asLoadCommonFunctionKintaiBatch_Success
                        , error: asLoadCommonFunctionKintaiBatch_Failed
                    };
                    //Batch終了確認関数
                    Aspit.prototype.waitProcessing(xParameterMap, 5000);
                }, 2000);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //メッセージ表示
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
            aspit.toggleSearchBlock(false);
            //明細Divを非表示
            $("#resultContainer").empty().hide();
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
        , complete: function () { // 共通後処理
        }
    });
}

/**
 * asLoadCommonFunctionKintaiBatchの成功時処理。
 *
 * @param jsonOfWait
 */
function asLoadCommonFunctionKintaiBatch_Success(jsonOfWait) {
    //メッセージ表示
    asShowMainMessage(jsonOfWait.resultMessage);
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //明細Divを非表示
    $("#resultContainer").empty().hide();
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * asLoadCommonFunctionKintaiBatchの失敗時処理。
 *
 */
function asLoadCommonFunctionKintaiBatch_Failed() {
    //メッセージ表示
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //明細Divを非表示
    $("#resultContainer").empty().hide();
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * シフト反映実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vKbn 0:シフト反映、1:シフト上書反映
 */
function asGetShiftData(vData, vKbn) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asGetShiftData"
        , url: URL_GET_SHIFT_DATA
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {Object} shiftKintai
             */
            if (json.resultMessage !== "") {
                asShowMainMessage(json.resultMessage);
            } else {
                let xIsReplaced = false;
                for (var xIdx = 0; xIdx < $("#hidMeisaiCount").val(); xIdx++) {
                    var $workKubun = $("#workKubun_" + xIdx);
                    var $workStartTime = $("#workStartTime_" + xIdx);
                    var $workEndTime = $("#workEndTime_" + xIdx);
                    var $rest1StartTime = $("#rest1StartTime_" + xIdx);
                    var $rest1EndTime = $("#rest1EndTime_" + xIdx);
                    var $rest2StartTime = $("#rest2StartTime_" + xIdx);
                    var $rest2EndTime = $("#rest2EndTime_" + xIdx);
                    var $rest3StartTime = $("#rest3StartTime_" + xIdx);
                    var $rest3EndTime = $("#rest3EndTime_" + xIdx);
                    var $ouenTime = $("#ouenTime_" + xIdx);
                    var xKigyoCode = $("#hidKigyoCode_" + xIdx).val();
                    var xEmployeeCode = $("#hidEmployeeCode_" + xIdx).val();
                    var xNengappi = $("#hidNengappi_" + xIdx).val();

                    //入力制御なし＆シフト反映ありの場合は反映対象
                    if ($("#hidInputControl_" + xIdx).val() === "0" && $("#hidShiftFlag_" + xIdx).val() === "1") {
                        //シフト反映の場合は勤務区分が公休のみ反映 シフト上書反映は全て反映
                        if ((vKbn === "0" && $workKubun.val().substring(0, 2) === "02") || vKbn === "1") {
                            for (var xIdx2 = 0; xIdx2 < json.shiftKintai.length; xIdx2++) {
                                if (json.shiftKintai[xIdx2]["企業"] === xKigyoCode && json.shiftKintai[xIdx2]["社員"] === xEmployeeCode && json.shiftKintai[xIdx2]["年月日"] === xNengappi) {
                                    //勤怠シフトデータが存在すれば反映
                                    if (json.shiftKintai[xIdx2]["勤怠ｼﾌﾄﾃﾞｰﾀ有"] === "1") {
                                        $workKubun.val(("00" + json.shiftKintai[xIdx2]["勤務区分"]).slice(-2) + json.shiftKintai[xIdx2]["種別"] + ("00" + json.shiftKintai[xIdx2]["分類"]).slice(-2));
                                        if ($workKubun.val() == null) {
                                            //シフトの勤務区分が明細に存在しない場合、以下を代わりにセット
                                            if (json.shiftKintai[xIdx2]["種別"] === "0") {
                                                //シフトの種別 = 出勤の場合、通常
                                                $workKubun.val("00001");
                                            } else {
                                                //シフトの種別 = 出勤以外（休み）の場合、公休
                                                $workKubun.val("02111");
                                            }
                                            //メッセージ表示用
                                            xIsReplaced = true;
                                        }
                                        $workStartTime.val(json.shiftKintai[xIdx2]["出勤時間"]);
                                        $workEndTime.val(json.shiftKintai[xIdx2]["退勤時間"]);
                                        $rest1StartTime.val(json.shiftKintai[xIdx2]["休憩1開始時間"]);
                                        $rest1EndTime.val(json.shiftKintai[xIdx2]["休憩1終了時間"]);
                                        $rest2StartTime.val(json.shiftKintai[xIdx2]["休憩2開始時間"]);
                                        $rest2EndTime.val(json.shiftKintai[xIdx2]["休憩2終了時間"]);
                                        $rest3StartTime.val(json.shiftKintai[xIdx2]["休憩3開始時間"]);
                                        $rest3EndTime.val(json.shiftKintai[xIdx2]["休憩3終了時間"]);
                                        if (json.shiftKintai[xIdx2]["応援時間"] - 0 > 0) {
                                            if (json.shiftKintai[xIdx2]["時間表示方法"] === "1") {
                                                var xWork = json.shiftKintai[xIdx2]["応援時間"] - 0;
                                                $ouenTime.html(afFmtData(String(xWork), 2, 0));
                                            } else {
                                                $ouenTime.html(afFmt60Data(String(json.shiftKintai[xIdx2]["応援時間"]), 0));
                                            }
                                        }
                                        $workStartTime.css("color", "red");
                                        $workEndTime.css("color", "red");
                                        $rest1StartTime.css("color", "red");
                                        $rest1EndTime.css("color", "red");
                                        $rest2StartTime.css("color", "red");
                                        $rest2EndTime.css("color", "red");
                                        $rest3StartTime.css("color", "red");
                                        $rest3EndTime.css("color", "red");
                                        $ouenTime.css("color", "red");
                                    }
                                }
                            }
                        }
                    }
                }
                asOnClickRecalculation(false, true);
                isModified_meisaiForm = true;
                if (xIsReplaced) {
                    asShowMainMessage("シフト反映されたデータに使用できない勤務区分が含まれています。\n反映されたデータを確認してください。");
                }
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //コマンドボタン・メッセージを表示
            $("#commandUpdate").removeClass("display-none");
            $("#commandForceUpdate").removeClass("display-none");
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 勤怠詳細レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vIdx 明細行インデックス
 */
function asOpenView03Layer(vData, vIdx) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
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
            $("#rowIndex").val(vIdx);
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
 * 勤怠詳細レイヤ初期化処理。
 *
 */
function asInitialize_View03() {
    //フォームコンポーネントの初期化
    insertForm.reset();
    isModified_insertForm = false;

    //レイヤの明細の行数を取得する
    var meisaiCount = $("#insertTable_2").find("tbody").find("tr").length;
    for (var xIdx = 0; xIdx < meisaiCount; xIdx++) {
        //応援先部署リストの初期化
        asCreateBushoList(xIdx);
        //応援交通費支払元ラジオボタンの表示制御
        asDisplayControlOuenTrafficCostPayment(xIdx);
    }

    if ($("#device").val() === "tablet") {
        //タブレットの場合のみ、数値入力レイヤ作成
        asCreateInputNumberLayer("", "2");
    }

    //全てのタブが非表示の場合(不要線対応)
    if (!$("#criteriaTab_1").length && !$("#criteriaTab_2").length && !$("#criteriaTab_3").length) {
        $(".criteria-tab-after").addClass("display-none");
    }
}

/**
 * 店舗確認レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asOpenView04Layer(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asOpenView04Layer"
        , url: URL_LOAD_VIEW04
        , data: vData
        , success: function () {
            asInitialize_View04();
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
 * 店舗確認レイヤ初期化処理。
 *
 */
function asInitialize_View04() {
    //フォームコンポーネントの初期化
    tenpoCheckForm.reset();

    switch ($("#resultCodeView04").val() - 0) {
        case CODE_SUCCESSFUL:
            asHideView04Message();
            $("#view04MessageContainer1").removeClass("display-none");
            $("#view04MessageContainer2").removeClass("display-none");
            break;
        case CODE_NO_RECORD:
            asShowView04Message(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowView04Message(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            asShowView04Message(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

/**
 * (勤怠詳細レイヤ＿遅刻早退タブ)遅刻早退再計算ボタン押下時処理。
 *
 */
function asOnClickLateEarlyRecalculation() {
    if ($("#hidWorkStartTime").val() === "" || $("#hidWorkEndTime").val() === "") {
        alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "出退勤時間"));
        return;
    }
    //遅刻早退時間取得
    asGetLateEarlyHour(aspit.getFormData(insertForm, null, null));
}

/**
 * 遅刻早退時間取得処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */

function asGetLateEarlyHour(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージをクリア
    asHideView03Message();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asGetLateEarlyHour"
        , url: URL_GET_LATE_EARLY_HOUR
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {string} hour
             * @property {string} minute
             */
            if (json.resultMessage !== "") {
                asShowView03Message(json.resultMessage);
            } else {
                $("#lateEarly_Hour").val(json.hour);
                $("#lateEarly_Minute").val(json.minute);
                asShowView03Message("遅刻早退再計算が終了しました。");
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
 * (勤怠詳細レイヤ＿調整人件費タブ)勤怠一覧出力ボタン押下時処理。
 *
 */
function asOnClickOutputKintaiReport() {
    asHideView03Message();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //登録実行処理
    $("#retryCount").val(0);
    var xMergeData = [
        {"name": "programId", "value": "tbf050"}
        ,
        {"name": "createDateTime", "value": $("#hidCreateDateTime").val()}
        ,
        {"name": "hidGetsudo", "value": $("#hidGetsudo").val()}
        ,
        {
            "name": "hidEmployeeName",
            "value": insertForm.hidDisplayEmployeeCode.value + "　" + $("#hidEmployeeName").val()
        }
        ,
        {"name": "searchKigyoCode", "value": insertForm.hidKigyoCode.value}
        ,
        {"name": "searchTenpoCode", "value": $("#ouenMotoTenpo").val()}
        ,
        {"name": "searchBushoCode", "value": $("#ouenMotoBusho").val()}
        ,
        {"name": "searchEmployeeCode", "value": insertForm.hidDisplayEmployeeCode.value}
    ];
    asInsertDataReport(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 登録実行処理(勤怠一覧出力)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asInsertDataReport(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asInsertDataReport"
        , url: URL_INSERT_REPORT
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {string} shoriId
             * @property {string} batchId
             * @property {string} createDateTime
             */
            if (json.resultMessage !== "") {
                asShowView03Message(json.resultMessage);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            } else {
                var xMergeData = [
                    {"name": "shoriId", "value": json.shoriId}
                    ,
                    {"name": "batchId", "value": json.batchId}
                    ,
                    {"name": "hidCreateDateTime", "value": json.createDateTime}
                ];
                window.setTimeout(function () {
                    asUpdateCheckReport(aspit.getFormData(searchForm, xMergeData, null));
                }, 1000);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowView03Message(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
        , complete: function () { // 共通後処理
        }
    });
}

/**
 * 処理ステータス更新チェック処理(勤怠一覧出力)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asUpdateCheckReport(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateCheckReport"
        , url: URL_UPDATE_CHECK_REPORT
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {string} exeStatusFlag
             * @property {string} fileName
             */
            if (json.exeStatusFlag === "success") {
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
                if ($("#hidIsEdge").val() === "true") {
                    //PDFＤＬ
                    asDownloadFile(json.fileName);
                } else {
                    //PDF表示
                    asPreviewPdf(json.fileName);
                }
            } else if (json.exeStatusFlag === "process") {
                setTimeout(function () {
                    asUpdateCheckReport(vData);
                }, 5000);
            } else if (json.exeStatusFlag === "retry") {
                //バッチ起動チェックエラー（1秒後リトライ）
                var objRetryCount = $("#retryCount");
                var numRetryCount = parseInt(objRetryCount.val()) + 1;
                objRetryCount.val(numRetryCount);
                if (objRetryCount.val() >= 3) {
                    asShowView03Message(json.resultMessage);
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                } else {
                    setTimeout(function () {
                        asUpdateCheckReport(vData);
                    }, 1000);
                }
            } else {
                asShowView03Message(json.resultMessage);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowView03Message(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
        , complete: function () { // 共通後処理
        }
    });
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
    aspit.showFileServerPdf(vFileName, "勤怠一覧表");
}

/**
 * (勤怠詳細レイヤ)一時保存ボタン押下時処理。
 *
 */
function asOnClickTemporarilySave() {
    var $hidOuenTimeWork = $("#hidOuenTimeWork");
    var xMeisaiCount = $("#insertTable_2").find("tbody").find("tr").length;
    var xOuenTime = 0;
    var xOuenStartTime = "";
    var xOuenEndTime = "";
    var xIdx = $("#hidSelectedIndex").val();
    var $hidOuenStartTime = $("#hidOuenStartTime_" + xIdx);
    var $hidOuenEndTime = $("#hidOuenEndTime_" + xIdx);

    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);

    //入力データを検証する
    if (!afValidateInsertForm()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_INSERT))) {
        //更新キャンセル時は、遅刻早退時間=0による通常勤務変更を元に戻す
        var $workKubunNormalFlg = $("#workKubunNormalFlg");
        if ($workKubunNormalFlg.val() === "1") {
            $workKubunNormalFlg.val("0");
        }
        return;
    }

    //応援時間の合計を算出する
    for (var i = 0; i < xMeisaiCount; i++) {
        var $ouenStartTime = $("input[name=ouenStartTime_" + i + "]");
        var $ouenEndTime = $("input[name=ouenEndTime_" + i + "]");
        xOuenTime += afGetTimes($ouenStartTime.val(), $ouenEndTime.val());
        //応援開始・終了時刻をカンマ区切り文字列に変換
        if ($ouenStartTime.val() !== "") {
            if (xOuenStartTime === "") {
                xOuenStartTime = $ouenStartTime.val();
                xOuenEndTime = $ouenEndTime.val();
            } else {
                xOuenStartTime += "," + $ouenStartTime.val();
                xOuenEndTime += "," + $ouenEndTime.val();
            }
        }
    }
    $hidOuenTimeWork.val(xOuenTime);
    $hidOuenStartTime.val(xOuenStartTime);
    $hidOuenEndTime.val(xOuenEndTime);

    var xMergeData = [
        {"name": "ouenTime", "value": $hidOuenTimeWork.val()}
    ];

    //レイヤの明細の行数を取得する
    $(insertForm.hidMeisaiCount).val(xMeisaiCount);
    //登録実行
    asInsertData(aspit.getFormData(insertForm, xMergeData, null));
}

/**
 * 登録実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */

function asInsertData(vData) {
    var xIdx = $("#hidSelectedIndex").val();
    var $hidOuenTimeWork = $("#hidOuenTimeWork");
    var $ouenTime = $("#ouenTime_" + xIdx);
    var $timeDisplayMethod = $("#hidTimeDisplayMethod_" + xIdx);
    var $hidOuenDisplayKubun = $("#hidOuenDisplayKubun_" + xIdx);

    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージをクリア
    asHideView03Message();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asInsertData"
        , url: URL_INSERT_VIEW03
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultMessage !== "") {
                asShowView03Message(json.resultMessage);
            } else {
                asShowView03Message("勤怠・応援入力の一時保存が終了しました。");
                //レイヤ明細Divを非表示
                $("#view03Meisai").hide();

                //一時保存した場合、明細を変更したとみなす
                isModified_meisaiForm = true;

                //応援時間を画面にセット
                if ($hidOuenTimeWork.val() - 0 === 0) {
                    $ouenTime.html("");
                    $hidOuenDisplayKubun.val("1");
                } else {
                    if ($timeDisplayMethod.val() === "2") {
                        $ouenTime.html(afFmt60Data(String($hidOuenTimeWork.val()), 0));
                    } else {
                        $ouenTime.html(afFmtData(String($hidOuenTimeWork.val()), 2, 0));
                    }
                    $hidOuenDisplayKubun.val("2");
                }
                $hidOuenTimeWork.val("");
                asCalculateWorkTime(xIdx);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowView03Message(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //編集フラグのクリア
            isModified_insertForm = false;
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * タブ切替処理。
 *
 * @param {object} vObj 押下されたタブのオブジェクト
 */
function asOnClickTab(vObj) {
    var $view03Meisai = $("#view03Meisai");
    $view03Meisai.find(".criteria-tab-content").addClass("display-none");
    $view03Meisai.find(".criteria-tab-item-on").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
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
 * 検索条件の変更時処理。
 *
 */
function asChangeSearchCondition() {
    var $kintaiDataArea = $("#kintaiDataArea");
    var $ouenDataArea = $("#ouenDataArea");
    var $targetDateFromArea = $("#targetDateFromArea");
    var $targetDateMiddleArea = $("#targetDateMiddleArea");
    var $targetDateToArea = $("#targetDateToArea");
    var $targetYmArea = $("#targetYmArea");
    var $idEmployeeSearch = $("#idEmployeeSearch");
    var $idEmployee = $("#idEmployee");
    var $employeeInfoArea = $("#employeeInfoArea");
    var $overNight = $("#overNight");
    var $errorData = $("#errorData");
    var $updateData = $("#updateData");
    var $dakokuDifference = $("#dakokuDifference");
    var $dakokuNothing = $("#dakokuNothing");
    var $unknownErrorData = $("#unknownErrorData");
    switch ($(searchForm.searchCondition).filter(":checked").val()) {
        case "1": //日付指定
            $kintaiDataArea.removeClass("display-none");
            $ouenDataArea.removeClass("display-none");
            $targetDateFromArea.removeClass("display-none");
            $targetDateMiddleArea.addClass("display-none");
            $targetDateToArea.addClass("display-none");
            $targetYmArea.addClass("display-none");
            $idEmployeeSearch.removeClass("display-none");
            $idEmployee.addClass("display-none");
            $idEmployee.parent().addClass("criteria-cell-label-search").removeClass("criteria-cell-label");
            $employeeInfoArea.removeClass("display-none");
            $overNight.prop("disabled", true);
            $errorData.prop("disabled", true);
            $updateData.prop("disabled", true);
            $dakokuDifference.prop("disabled", true);
            $dakokuNothing.prop("disabled", true);
            $unknownErrorData.prop("disabled", true);
            dateTargetDateFrom = aspit.getDateObj("targetDateFrom", "対象期間");
            dateTargetDateFrom.minYear = MIN_YEAR;
            dateTargetDateFrom.maxYear = MAX_YEAR;
            dateTargetDateFrom.layerLevel = 1;
            break;
        case "2": //従業員指定
            $kintaiDataArea.addClass("display-none");
            $ouenDataArea.addClass("display-none");
            $targetDateFromArea.addClass("display-none");
            $targetDateMiddleArea.addClass("display-none");
            $targetDateToArea.addClass("display-none");
            $targetYmArea.removeClass("display-none");
            $idEmployeeSearch.removeClass("display-none");
            $idEmployee.addClass("display-none");
            $idEmployee.parent().addClass("criteria-cell-label-search").removeClass("criteria-cell-label");
            $employeeInfoArea.removeClass("display-none");
            $overNight.prop("disabled", true);
            $errorData.prop("disabled", true);
            $updateData.prop("disabled", true);
            $dakokuDifference.prop("disabled", true);
            $dakokuNothing.prop("disabled", true);
            $unknownErrorData.prop("disabled", true);
            break;
        case "3": //期間指定
            $kintaiDataArea.addClass("display-none");
            $ouenDataArea.addClass("display-none");
            $targetDateFromArea.removeClass("display-none");
            $targetDateMiddleArea.removeClass("display-none");
            $targetDateToArea.removeClass("display-none");
            $targetYmArea.addClass("display-none");
            $idEmployeeSearch.addClass("display-none");
            $idEmployee.removeClass("display-none");
            $idEmployee.parent().removeClass("criteria-cell-label-search").addClass("criteria-cell-label");
            $employeeInfoArea.addClass("display-none");
            $overNight.prop("disabled", false);
            $errorData.prop("disabled", false);
            $updateData.prop("disabled", false);
            $dakokuDifference.prop("disabled", false);
            $dakokuNothing.prop("disabled", false);
            $unknownErrorData.prop("disabled", false);
            dateTargetDateFrom = aspit.getDateObj("targetDateFrom", "対象期間(From)");
            dateTargetDateFrom.minYear = MIN_YEAR;
            dateTargetDateFrom.maxYear = MAX_YEAR;
            dateTargetDateFrom.layerLevel = 1;
            break;
    }
    asChangeUpdateData();
    asSetDefaultDate();
}

/**
 * 対象期間にデフォルト値を設定する。
 *
 */
function asSetDefaultDate() {
    var $defaultDate = new Date(searchForm.defaultDate.value);
    var $defaultMonth = ("00" + ($defaultDate.getMonth() + 1)).slice(-2);
    var $defaultDay = ("00" + $defaultDate.getDate()).slice(-2);
    $("#targetDateFrom_Y").val($defaultDate.getFullYear());
    $("#targetDateFrom_M").val($defaultMonth);
    $("#targetDateFrom_D").val($defaultDay);
    $("#targetYm_Y").val(searchForm.defaultGetsudo.value.substring(0, 4));
    $("#targetYm_M").val(searchForm.defaultGetsudo.value.substring(5, 7));
    $("#targetDateTo_Y").val($defaultDate.getFullYear());
    $("#targetDateTo_M").val($defaultMonth);
    $("#targetDateTo_D").val($defaultDay);
    dateTargetDateFrom.setWeekName();
    dateTargetDateTo.setWeekName();
}

/**
 * 検索条件 - 修正データの変更時処理。
 *
 */
function asChangeUpdateData() {
    var $dakokuDifference = $("#dakokuDifference");
    var $dakokuNothing = $("#dakokuNothing");
    //打刻差異と打刻無を活性・非活性化
    if ($(searchForm.searchCondition).filter(":checked").val() === "3" && $(searchForm.updateData).filter(":checked").val() === "1") {
        $dakokuDifference.prop("disabled", false);
        $dakokuNothing.prop("disabled", false);
    } else {
        $dakokuDifference.prop("disabled", true);
        $dakokuNothing.prop("disabled", true);
    }
}

/**
 * 明細部フォーム：確認チェック・変更時処理。
 *
 * @param vIdx
 */
function asChangeConfirmFlag(vIdx) {
    if ($("#confirmFlag_" + vIdx).filter(":checked").val() === "1") {
        $("#hidConfirmFlag_" + vIdx).val(1);
    } else {
        $("#hidConfirmFlag_" + vIdx).val(0);
    }
}

/**
 * 勤怠詳細レイヤフォーム：応援交通費支払・変更時処理。
 *
 * @param vIdx
 */
function asChangeOuenTrafficCostPayment(vIdx) {
    if ($("input[name=ouenTrafficCostPayment_" + vIdx + "]").filter(":checked").val() === "1") {
        $("#hidOuenTrafficCostPayment_" + vIdx).val(1);
    } else {
        $("#hidOuenTrafficCostPayment_" + vIdx).val(0);
    }
}

/**
 * 単価時間、労働時間の計算処理。
 *
 * @param vIdx
 */
function asCalculateWorkTime(vIdx) {
    if ($("#hidInputControl_" + vIdx).val() === "0") {
        if (!afRestChk(vIdx)) {
            afDefaultSet(vIdx);
            return;
        }
    }
    if (!afSetTankaTimes(vIdx)) {
        return;
    }
    afSetDisplay(vIdx);
}

/**
 * 入力項目妥当性ﾁｪｯｸ。
 *
 * @param vIdx
 */
function afRestChk(vIdx) {
    var $workStartTime = $("#workStartTime_" + vIdx);
    var $workEndTime = $("#workEndTime_" + vIdx);
    var $rest1StartTime = $("#rest1StartTime_" + vIdx);
    var $rest1EndTime = $("#rest1EndTime_" + vIdx);
    var $rest2StartTime = $("#rest2StartTime_" + vIdx);
    var $rest2EndTime = $("#rest2EndTime_" + vIdx);
    var $rest3StartTime = $("#rest3StartTime_" + vIdx);
    var $rest3EndTime = $("#rest3EndTime_" + vIdx);
    var $hidOuenDisplayKubun = $("#hidOuenDisplayKubun_" + vIdx);
    var $hidOuenStartTime = $("#hidOuenStartTime_" + vIdx);
    var $hidOuenEndTime = $("#hidOuenEndTime_" + vIdx);
    var xHourStart;
    var xMinuteStart;
    var xHourEnd;
    var xMinuteEnd;
    var xWorkStartTime;
    var xWorkEndTime;

    //出退勤勤時間チェック
    if ($workStartTime.val() === "" && $workEndTime.val() !== "") {
        return false;
    }
    if ($workStartTime.val() !== "" && $workEndTime.val() === "") {
        return false;
    }
    //休憩時間チェック
    if ($rest1StartTime.val() === "" && $rest1EndTime.val() !== "") {
        return false;
    }
    if ($rest1StartTime.val() !== "" && $rest1EndTime.val() === "") {
        return false;
    }
    if ($rest2StartTime.val() !== "" && $rest1EndTime.val() === "") {
        return false;
    }
    if ($rest2StartTime.val() === "" && $rest2EndTime.val() !== "") {
        return false;
    }
    if ($rest2StartTime.val() !== "" && $rest2EndTime.val() === "") {
        return false;
    }
    if ($rest3StartTime.val() !== "" && $rest2EndTime.val() === "") {
        return false;
    }
    if ($rest3StartTime.val() === "" && $rest3EndTime.val() !== "") {
        return false;
    }
    if ($rest3StartTime.val() !== "" && $rest3EndTime.val() === "") {
        return false;
    }

    //勤務区分が休暇だが、応援ﾃﾞｰﾀの登録がある場合
    var xWorkType;
    xWorkType = $("#workKubun_" + vIdx).val();
    xWorkType = xWorkType.substring(2, 3);
    if (xWorkType === "1" && $hidOuenDisplayKubun.val() === "2") {
        return false;
    }

    //勤務区分が出勤で出勤時間・退勤時間省略時
    if (xWorkType === "0" && $workStartTime.val() === "" && $workEndTime.val() === "") {
        return false;
    }

    //データ妥当性チェック
    //応援時間のチェック
    if ($hidOuenStartTime.val() !== "" || $hidOuenEndTime.val() !== "") {
        //応援有
        var xArrOuenStartTime = $hidOuenStartTime.val().split(",");
        var xArrOuenEndTime = $hidOuenEndTime.val().split(",");
        for (var xIdx = 0; xIdx < xArrOuenStartTime.length; xIdx++) {
            if (($workStartTime.val() < $workEndTime.val() && xArrOuenStartTime[xIdx] > $workEndTime.val()) ||
                ($workStartTime.val() < $workEndTime.val() && xArrOuenStartTime[xIdx] < $workStartTime.val()) ||
                ($workStartTime.val() > $workEndTime.val() && xArrOuenStartTime[xIdx] < $workStartTime.val() && xArrOuenStartTime[xIdx] > $workEndTime.val()) ||
                ($workStartTime.val() < $workEndTime.val() && xArrOuenEndTime[xIdx] > $workEndTime.val()) ||
                ($workStartTime.val() < $workEndTime.val() && xArrOuenEndTime[xIdx] < $workStartTime.val()) ||
                ($workStartTime.val() > $workEndTime.val() && xArrOuenEndTime[xIdx] < $workStartTime.val() && xArrOuenEndTime[xIdx] > $workEndTime.val())) {
                //応援開始・終了が出勤～退勤にない場合
                //出勤＜退勤かつ応援開始＞退勤 または 出勤＜退勤かつ応援開始＜出勤 または 出勤＞退勤(日跨ぎ)かつ応援開始＜出勤かつ応援開始＞退勤 または
                //出勤＜退勤かつ応援終了＞退勤 または 出勤＜退勤かつ応援終了＜出勤 または 出勤＞退勤(日跨ぎ)かつ応援終了＜出勤かつ応援終了＞退勤
                return false;
            } else {
                if ($workStartTime.val() > $workEndTime.val() && xArrOuenStartTime[xIdx] < $workStartTime.val() && xArrOuenEndTime[xIdx] > $workStartTime.val()) {
                    //応援開始・終了が日付跨ぎで前後している場合は、開始に24時間加算
                    xHourStart = (xArrOuenStartTime[xIdx].substring(0, 2) - 0) + 24;
                    xMinuteStart = xArrOuenStartTime[xIdx].substring(3, 5);
                    xHourEnd = xArrOuenEndTime[xIdx].substring(0, 2);
                    xMinuteEnd = xArrOuenEndTime[xIdx].substring(3, 5);
                } else if ($workStartTime.val() > $workEndTime.val() && xArrOuenStartTime[xIdx] >= $workStartTime.val() && xArrOuenEndTime[xIdx] < $workStartTime.val()) {
                    //応援開始・終了が日付跨ぎで前後していない場合は、終了に24時間加算
                    xHourStart = xArrOuenStartTime[xIdx].substring(0, 2);
                    xMinuteStart = xArrOuenStartTime[xIdx].substring(3, 5);
                    xHourEnd = (xArrOuenEndTime[xIdx].substring(0, 2) - 0) + 24;
                    xMinuteEnd = xArrOuenEndTime[xIdx].substring(3, 5);
                } else {
                    xHourStart = xArrOuenStartTime[xIdx].substring(0, 2);
                    xMinuteStart = xArrOuenStartTime[xIdx].substring(3, 5);
                    xHourEnd = xArrOuenEndTime[xIdx].substring(0, 2);
                    xMinuteEnd = xArrOuenEndTime[xIdx].substring(3, 5);
                }
                xWorkStartTime = xHourStart + ":" + xMinuteStart;
                xWorkEndTime = xHourEnd + ":" + xMinuteEnd;
                if (xWorkStartTime > xWorkEndTime) {
                    //応援開始と終了が前後する場合
                    return false;
                }
            }
        }
    }

    //休憩時間が勤務時間中かチェック
    if ($rest1StartTime.val() !== "") {
        if (afInTime($workStartTime.val(), $workEndTime.val(), $rest1StartTime.val(), $rest1EndTime.val()) === false) {
            return false;
        }
    }
    if ($rest2StartTime.val() !== "") {
        if (afInTime($workStartTime.val(), $workEndTime.val(), $rest2StartTime.val(), $rest2EndTime.val()) === false) {
            return false;
        }
    }
    if ($rest3StartTime.val() !== "") {
        if (afInTime($workStartTime.val(), $workEndTime.val(), $rest3StartTime.val(), $rest3EndTime.val()) === false) {
            return false;
        }
    }

    //休憩時間が重複していないかチェック
    if ($rest1StartTime.val() !== "" && $rest2StartTime.val() !== "") {
        if (afInTime2($workStartTime.val(), $workEndTime.val(), $rest1StartTime.val(), $rest1EndTime.val(), $rest2StartTime.val(), $rest2EndTime.val()) === false) {
            return false;
        }
    }
    if ($rest2StartTime.val() !== "" && $rest3StartTime.val() !== "") {
        if (afInTime2($workStartTime.val(), $workEndTime.val(), $rest2StartTime.val(), $rest2EndTime.val(), $rest3StartTime.val(), $rest3EndTime.val()) === false) {
            return false;
        }
    }

    if ($rest1StartTime.val() !== "" && $rest2StartTime.val() !== "") {
        if ($workStartTime.val() > $rest1StartTime.val() && $workStartTime.val() < $rest2StartTime.val()) {
            return false;
        }
    }
    if ($rest1StartTime.val() !== "" && $rest2StartTime.val() !== "" && $rest3StartTime.val() !== "") {
        if ($rest1StartTime.val() < $rest2StartTime.val() && $rest2StartTime.val() > $rest3StartTime.val() && $rest3StartTime.val() > $rest1StartTime.val()) {
            return false;
        }
        if ($rest1StartTime.val() > $rest2StartTime.val() && $rest2StartTime.val() > $rest3StartTime.val() && $rest3StartTime.val() < $rest1StartTime.val()) {
            return false;
        }
    }

    //休憩時間を順番に入力しているか？
    if (($rest1StartTime.val() === "") && ($rest2StartTime.val() !== "" || $rest3StartTime.val() !== "")) {
        return false;
    }
    return !($rest2StartTime.val() === "" && $rest3StartTime.val() !== "");
}

/**
 * 時間の重複ﾁｪｯｸ。
 *
 * @param vOutTime_Fr
 * @param vOutTime_To
 * @param vInTime_Fr
 * @param vInTime_To
 */
function afInTime(vOutTime_Fr, vOutTime_To, vInTime_Fr, vInTime_To) {
    var HH;
    HH = 0;

    //出勤時間 > 退勤時間
    if (vOutTime_Fr > vOutTime_To) {
        //退勤時間に24時間加算
        HH = Number(vOutTime_To.substr(0, 2)) + 24;
        vOutTime_To = String(HH) + vOutTime_To.substr(2, 3);

        //休憩開始時間 > 休憩終了時間
        if (vInTime_Fr > vInTime_To) {
            //休憩終了時間に24時間加算
            HH = Number(vInTime_To.substr(0, 2)) + 24;
            vInTime_To = String(HH) + vInTime_To.substr(2, 3);
        } else {
            //休憩終了時間 < 出勤時間
            if (vInTime_To < vOutTime_Fr) {
                //休憩開始時間24時間加算
                HH = Number(vInTime_Fr.substr(0, 2)) + 24;
                vInTime_Fr = String(HH) + vInTime_Fr.substr(2, 3);

                //休憩終了時間に24時間加算
                HH = Number(vInTime_To.substr(0, 2)) + 24;
                vInTime_To = String(HH) + vInTime_To.substr(2, 3);
            }
        }
    }

    //出勤時間<=休憩開始時間<=休憩終了時間<=退勤時間
    return (vInTime_Fr <= vInTime_To) && (vOutTime_Fr <= vInTime_Fr) && (vInTime_To <= vOutTime_To);
}

/**
 * 休憩時間の重複ﾁｪｯｸ。
 *
 * @param vStartTime_Fr
 * @param vEndTime_To
 * @param vOutTime_Fr
 * @param vOutTime_To
 * @param vInTime_Fr
 * @param vInTime_To
 */
function afInTime2(vStartTime_Fr, vEndTime_To, vOutTime_Fr, vOutTime_To, vInTime_Fr, vInTime_To) {
    var HH;
    HH = 0;
    var xOutTime_Fr;
    var xOutTime_To;
    var xInTime_Fr;
    var xInTime_To;

    xOutTime_Fr = vOutTime_Fr;
    xOutTime_To = vOutTime_To;
    xInTime_Fr = vInTime_Fr;
    xInTime_To = vInTime_To;
    //休憩時間1と2のチェック
    if ((vStartTime_Fr > vEndTime_To) && (vOutTime_Fr > vOutTime_To)) {
        //休憩終了時間①に24時間加算
        HH = Number(vOutTime_To.substr(0, 2)) + 24;
        xOutTime_To = String(HH) + vOutTime_To.substr(2, 3);
        if (vStartTime_Fr > vInTime_Fr) {
            //休憩開始時間②、休憩終了時間②に24時間加算
            HH = Number(vInTime_Fr.substr(0, 2)) + 24;
            xInTime_Fr = String(HH) + vInTime_Fr.substr(2, 3);
            HH = Number(vInTime_To.substr(0, 2)) + 24;
            xInTime_To = String(HH) + vInTime_To.substr(2, 3);
        }
    }
    if ((vStartTime_Fr > vEndTime_To) && (vOutTime_To > vInTime_Fr)) {
        //休憩開始時間②、休憩終了時間②に24時間加算
        HH = Number(vInTime_Fr.substr(0, 2)) + 24;
        xInTime_Fr = String(HH) + vInTime_Fr.substr(2, 3);
        HH = Number(xInTime_To.substr(0, 2)) + 24;
        xInTime_To = String(HH) + vInTime_To.substr(2, 3);
        if (vStartTime_Fr >= vOutTime_Fr || vEndTime_To < vInTime_Fr) {
            //休憩開始時間①、休憩終了時間①に24時間加算
            HH = Number(vOutTime_Fr.substr(0, 2)) + 24;
            xOutTime_Fr = String(HH) + vOutTime_Fr.substr(2, 3);
            HH = Number(vOutTime_To.substr(0, 2)) + 24;
            xOutTime_To = String(HH) + vOutTime_To.substr(2, 3);
        }
    }
    if ((vStartTime_Fr > vEndTime_To) && (vInTime_Fr > vInTime_To)) {
        //休憩終了時間②に24時間加算
        HH = Number(vInTime_To.substr(0, 2)) + 24;
        xInTime_To = String(HH) + vInTime_To.substr(2, 3);
        if (vStartTime_Fr >= vOutTime_Fr) {
            //休憩開始時間①、休憩終了時間①に24時間加算
            HH = Number(vOutTime_Fr.substr(0, 2)) + 24;
            xOutTime_Fr = String(HH) + vOutTime_Fr.substr(2, 3);
            HH = Number(vOutTime_To.substr(0, 2)) + 24;
            xOutTime_To = String(HH) + vOutTime_To.substr(2, 3);
        }
    }

    //休憩開始①<=休憩終了①<=休憩開始②<=休憩終了②
    return (xOutTime_Fr <= xOutTime_To) && (xOutTime_To <= xInTime_Fr) && (xInTime_Fr <= xInTime_To);
}

/**
 * 初期値ｾｯﾄ。
 *
 * @param vIdx
 */
function afDefaultSet(vIdx) {

    $("#hidTan1_" + vIdx).val(0);
    $("#hidTan2_" + vIdx).val(0);
    $("#hidTan3_" + vIdx).val(0);
    $("#hidTan4_" + vIdx).val(0);
    $("#hidRest1_" + vIdx).val(0);
    $("#hidRest2_" + vIdx).val(0);
    $("#hidRest3_" + vIdx).val(0);
    $("#hidWorkTime_" + vIdx).val(0);

    $("#hidRestFull1_" + vIdx).val(0);
    $("#hidRestFull2_" + vIdx).val(0);
    $("#hidRestFull3_" + vIdx).val(0);
    $("#hidTanFull1_" + vIdx).val(0);
    $("#hidTanFull2_" + vIdx).val(0);
    $("#hidTanFull3_" + vIdx).val(0);
    $("#hidTanFull4_" + vIdx).val(0);

    afSetDisplay(vIdx);
}

/**
 * 単価時間帯毎の時間計算。
 *
 * @param vIdx
 */
function afSetTankaTimes(vIdx) {
    var xLoop_Idx;
    var xLoop_Idx2;
    var xTime_Fr;
    var xTime_To;
    var xTime_Sta;
    var xTime_End;
    var xShoriCnt;
    var xTime_MaxCnt;
    var xTimeKei = new Array(4);
    var xTimeRestKei = new Array(4);

    //２次元配列定義
    var xTimes = new Array(4);
    for (xLoop_Idx = 1; xLoop_Idx <= 4; xLoop_Idx++) {
        xTimeKei[xLoop_Idx] = 0;
        xTimeRestKei[xLoop_Idx] = 0;
        xTimes[xLoop_Idx] = new Array(4);
        for (xLoop_Idx2 = 1; xLoop_Idx2 <= 4; xLoop_Idx2++) {
            xTimes[xLoop_Idx][xLoop_Idx2] = 0;
        }
    }
    //画面項目格納用変数
    var xWorkStart;
    var xWorkEnd;
    var xRestS = new Array(3);
    var xRestE = new Array(3);
    var xTmpTankaTime = new Array(4);
    var xTankaTime = new Array(4);
    var xTankaTimeIdx = new Array(4);

    //出勤時間・退勤時間・休憩時間１～３・単価時間１～４・単価時間ｲﾝﾃﾞｯｸｽ１～４取得
    xWorkStart = $("#workStartTime_" + vIdx).val();
    xWorkEnd = $("#workEndTime_" + vIdx).val();
    xRestS[1] = $("#rest1StartTime_" + vIdx).val();
    xRestE[1] = $("#rest1EndTime_" + vIdx).val();
    xRestS[2] = $("#rest2StartTime_" + vIdx).val();
    xRestE[2] = $("#rest2EndTime_" + vIdx).val();
    xRestS[3] = $("#rest3StartTime_" + vIdx).val();
    xRestE[3] = $("#rest3EndTime_" + vIdx).val();
    xTmpTankaTime[1] = $("#hidTankaTime1StartTime_" + vIdx).val();
    xTmpTankaTime[2] = $("#hidTankaTime2StartTime_" + vIdx).val();
    xTmpTankaTime[3] = $("#hidTankaTime3StartTime_" + vIdx).val();
    xTmpTankaTime[4] = $("#hidTankaTime4StartTime_" + vIdx).val();

    //単価時間１～４の最小時間が設定されたｲﾝﾃﾞｯｸｽを取得
    var xCntIdx;                          //ｶｳﾝﾄ表示用ｶｳﾝﾀ
    var xTankaIdx_min = 1;
    for (xCntIdx = 1; xCntIdx <= 3; xCntIdx++) {
        if (xTmpTankaTime[xCntIdx + 1] !== "" && xTmpTankaTime[xCntIdx] > xTmpTankaTime[xCntIdx + 1]) {
            xTankaIdx_min = xCntIdx + 1;
            break;
        }
    }
    xCntIdx = xTankaIdx_min;

    //変数の初期化
    for (var xIdx2 = 1; xIdx2 <= 4; xIdx2++) {
        xTankaTimeIdx[xIdx2] = "0";
        xTankaTime[xIdx2] = "";
    }

    //単価時間1～4を昇順に並び替える
    var xIdx3 = 0;
    for (var xIdx4 = 1; xIdx4 <= 4; xIdx4++) {
        //単価時間が設定されている時
        if (xTmpTankaTime[xCntIdx] !== "") {
            //ｶｳﾝﾄUp
            xIdx3 = xIdx3 + 1;
            xTankaTimeIdx[xIdx3] = xCntIdx;
            xTankaTime[xIdx3] = xTmpTankaTime[xCntIdx];
        }
        if (xCntIdx < 4) {
            xCntIdx++;
        } else {
            xCntIdx = 1;
        }
    }

    //単価設定数の取得
    for (xLoop_Idx = 1; xLoop_Idx <= 4; xLoop_Idx++) {
        if (xTankaTime[xLoop_Idx] !== "") {
            xTime_MaxCnt = xLoop_Idx;
        }
    }

    for (xLoop_Idx = 1; xLoop_Idx <= 4; xLoop_Idx++) {
        switch (xLoop_Idx) {
            case 1:
                //出勤時間・退勤時間の単価時間を求める
                xTime_Fr = xWorkStart;
                xTime_To = xWorkEnd;
                break;
            default:
                //休憩時間１～３の単価時間を求める
                xTime_Fr = xRestS[xLoop_Idx - 1];
                xTime_To = xRestE[xLoop_Idx - 1];
                break;
        }

        //---------------------単価時間判定処理--------------------------//
        //正しい時間範囲が入力されている時
        if (xTime_Fr !== "" && xTime_To !== "") {
            //単価時間１のみを設定している場合
            if (xTankaTime[2] === "") {
                //時間数を加算
                xTimes[xLoop_Idx][xTankaTimeIdx[1]] += afGetTimes(xTime_Fr, xTime_To);
            } else {
                xShoriCnt = 0;
                xTime_Sta = xTime_Fr;       //開始時間検索結果
                xTime_End = "";             //終了時間検索結果

                //終了時間検索結果が終了時間と一致するまでLoop
                while (xTime_End !== xTime_To) {
                    xShoriCnt += 1;         //処理ｶｳﾝﾄUp

                    //検索開始時間セット
                    if (xTime_End !== "") {
                        xTime_Sta = xTime_End;
                    }

                    //単価時間１と比較
                    if (xTime_Sta < xTankaTime[1]) {
                        if (xTime_Sta <= xTime_To && (xTime_To < xTankaTime[1])) {
                            //～終了時間をセット
                            xTime_End = xTime_To;
                        } else {
                            //～単価時間１をセット
                            xTime_End = xTankaTime[1];
                        }
                        //単価時間Max時間数を加算
                        xTimes[xLoop_Idx][xTankaTimeIdx[xTime_MaxCnt]] += afGetTimes(xTime_Sta, xTime_End);
                    } else {
                        //単価時間１・２と比較
                        if (xTankaTime[1] <= xTime_Sta && xTime_Sta < xTankaTime[2]) {
                            if (xTime_Sta <= xTime_To && xTankaTime[1] <= xTime_To && xTime_To < xTankaTime[2]) {
                                //～終了時間をセット
                                xTime_End = xTime_To;
                            } else {
                                //～単価時間２をセット
                                xTime_End = xTankaTime[2];
                            }
                            //時間数を加算
                            xTimes[xLoop_Idx][xTankaTimeIdx[1]] += afGetTimes(xTime_Sta, xTime_End);
                        } else {
                            //単価時間２・３と比較
                            if ((xTankaTime[2] <= xTime_Sta && xTime_Sta < xTankaTime[3]) || (xTankaTime[3] === "")) {
                                if ((xTime_Sta <= xTime_To && xTankaTime[2] <= xTime_To && xTime_To < xTankaTime[3]) ||
                                    (xTankaTime[3] === "" && (xTime_Sta <= xTime_To || (xTime_Sta > xTime_To && xTime_To < xTankaTime[1])))) {
                                    //～終了時間をセット
                                    xTime_End = xTime_To;
                                } else {
                                    if (xTankaTime[3] !== "") {
                                        //～単価時間３をセット
                                        xTime_End = xTankaTime[3];
                                    } else {
                                        //～単価時間１をセット
                                        xTime_End = xTankaTime[1];
                                    }
                                }
                                //時間数を加算
                                xTimes[xLoop_Idx][xTankaTimeIdx[2]] += afGetTimes(xTime_Sta, xTime_End);
                            } else {
                                //単価時間３・４と比較
                                if ((xTankaTime[3] <= xTime_Sta && xTime_Sta < xTankaTime[4]) || (xTankaTime[4] === "")) {
                                    if ((xTime_Sta <= xTime_To && xTankaTime[3] <= xTime_To && xTime_To < xTankaTime[4]) ||
                                        (xTankaTime[4] === "" && (xTime_Sta <= xTime_To || (xTime_Sta > xTime_To && xTime_To < xTankaTime[1])))) {
                                        //～終了時間をセット
                                        xTime_End = xTime_To;
                                    } else {
                                        if (xTankaTime[4] !== "") {
                                            //～単価時間４をセット
                                            xTime_End = xTankaTime[4];
                                        } else {
                                            //～単価時間１をセット
                                            xTime_End = xTankaTime[1];
                                        }
                                    }
                                    //時間数を加算
                                    xTimes[xLoop_Idx][xTankaTimeIdx[3]] += afGetTimes(xTime_Sta, xTime_End);
                                } else {
                                    //単価時間１と比較
                                    if (xTime_To < xTankaTime[1] || xTime_Sta <= xTime_To) {
                                        //～終了時間をセット
                                        xTime_End = xTime_To;
                                    } else {
                                        //～単価時間１をセット
                                        xTime_End = xTankaTime[1];
                                    }
                                    //単価時間Max時間数を加算
                                    xTimes[xLoop_Idx][xTankaTimeIdx[xTime_MaxCnt]] += afGetTimes(xTime_Sta, xTime_End);
                                }
                            }
                        }
                        if (xShoriCnt >= 10) {
                            alert("単価時間設定でエラーが発生しました");
                            return false;
                        }
                    }
                }
            }
        }
    }
    //---------------------------------------------------------------//

    //勤務時間を集計
    for (xLoop_Idx = 1; xLoop_Idx <= 4; xLoop_Idx++) {
        for (xLoop_Idx2 = 1; xLoop_Idx2 <= 4; xLoop_Idx2++) {
            if (xLoop_Idx === 1) {
                //出勤～退勤時間を加算
                xTimeKei[xLoop_Idx2] += xTimes[xLoop_Idx][xLoop_Idx2];
            } else {
                //休憩時間を加算
                xTimeRestKei[xLoop_Idx2] += xTimes[xLoop_Idx][xLoop_Idx2];
                //休憩時間１・２・３を減算
                xTimeKei[xLoop_Idx2] -= xTimes[xLoop_Idx][xLoop_Idx2];
            }
        }
    }

    //単価時間帯毎の時間を画面にセット
    //単価時間 小数第4位
    $("#hidTanFull1_" + vIdx).val(xTimeKei[1]);
    $("#hidTanFull2_" + vIdx).val(xTimeKei[2]);
    $("#hidTanFull3_" + vIdx).val(xTimeKei[3]);
    $("#hidTanFull4_" + vIdx).val(xTimeKei[4]);
    //単価時間 四捨五入
    $("#hidTan1_" + vIdx).val(Math.round(xTimeKei[1] * 100) / 100);
    $("#hidTan2_" + vIdx).val(Math.round(xTimeKei[2] * 100) / 100);
    $("#hidTan3_" + vIdx).val(Math.round(xTimeKei[3] * 100) / 100);
    $("#hidTan4_" + vIdx).val(Math.round(xTimeKei[4] * 100) / 100);
    //休憩時間 小数第4位
    $("#hidRestFull1_" + vIdx).val(xTimeRestKei[1]);
    $("#hidRestFull2_" + vIdx).val(xTimeRestKei[2]);
    $("#hidRestFull3_" + vIdx).val(xTimeRestKei[3]);
    //休憩時間 四捨五入
    $("#hidRest1_" + vIdx).val(Math.round(xTimeRestKei[1] * 100) / 100);
    $("#hidRest2_" + vIdx).val(Math.round(xTimeRestKei[2] * 100) / 100);
    $("#hidRest3_" + vIdx).val(Math.round(xTimeRestKei[3] * 100) / 100);
    //実働時間 四捨五入
    $("#hidWorkTime_" + vIdx).val(Math.round((xTimeKei[1] + xTimeKei[2] + xTimeKei[3] + xTimeKei[4]) * 100) / 100);

    return true;
}

/**
 * 時間計算。
 *
 * @param vTime_Fr
 * @param vTime_To
 */
function afGetTimes(vTime_Fr, vTime_To) {
    var xTimes;
    var xTimes_4;
    var xDate;

    //system日付取得
    var Date_Fr = new Date();
    var Date_To = new Date();

    //時間範囲をセット
    Date_Fr.setHours(Number(vTime_Fr.substr(0, 2)), Number(vTime_Fr.substr(3, 2)), 0, 0);
    Date_To.setHours(Number(vTime_To.substr(0, 2)), Number(vTime_To.substr(3, 2)), 0, 0);

    //日跨ぎの場合
    if (Date_Fr > Date_To) {
        //前日をｾｯﾄ
        xDate = Date_Fr.getDate();
        xDate -= 1;
        Date_Fr.setDate(xDate);
    }

    //時間差取得
    xTimes = (Date_To - Date_Fr) / (60 * 60 * 1000);

    //小数第5位を四捨五入
    xTimes_4 = Math.round(xTimes * 10000) / 10000;

    return xTimes_4;
}

/**
 * 単価時間、実労働時間をｾｯﾄ。
 *
 * @param vIdx
 */
function afSetDisplay(vIdx) {
    var $tanka1 = $("#tanka1_" + vIdx);
    var $tanka2 = $("#tanka2_" + vIdx);
    var $tanka3 = $("#tanka3_" + vIdx);
    var $tanka4 = $("#tanka4_" + vIdx);
    var $hidTan1 = $("#hidTan1_" + vIdx);
    var $hidTan2 = $("#hidTan2_" + vIdx);
    var $hidTan3 = $("#hidTan3_" + vIdx);
    var $hidTan4 = $("#hidTan4_" + vIdx);
    var $hidTan1Total = $("#hidTan1Total");
    var $hidTan2Total = $("#hidTan2Total");
    var $hidTan3Total = $("#hidTan3Total");
    var $hidTan4Total = $("#hidTan4Total");
    var $timeDisplayMethod = $("#hidTimeDisplayMethod_" + vIdx);
    var $workTime = $("#workTime_" + vIdx);
    var $hidWorkTime = $("#hidWorkTime_" + vIdx);
    var $workKubun = $("#workKubun_" + vIdx);
    var $workFlg = $("#hidWorkFlg_" + vIdx);
    var $errorFlg = $("#hidErrorFlg_" + vIdx);
    var $hidOuenDisplayKubun = $("#hidOuenDisplayKubun_" + vIdx);
    var $workCount = $("#hidWorkCount");
    var $errorCount = $("#hidErrorCount");
    var $hidDefaultErrorFlg = $("#hidDefaultErrorFlg_" + vIdx);
    var xTan1B;
    var xTan1A;
    var xTan2B;
    var xTan2A;
    var xTan3B;
    var xTan3A;
    var xTan4B;
    var xTan4A;

    //検索時にエラーの場合は単価時間に0をセット
    if ($hidDefaultErrorFlg.val() === "1") {
        $hidTan1.val(0);
        $hidTan2.val(0);
        $hidTan3.val(0);
        $hidTan4.val(0);
    }

    //単価1時間変更前
    if ($tanka1.length) {
        xTan1B = $tanka1.html();
        if ($timeDisplayMethod.val() === "2") {
            xTan1B = afCngDecimalData(xTan1B);
        }
        if (isNaN(xTan1B)) {
            xTan1B = 0;
        } else {
            xTan1B = Number(xTan1B);
        }
    } else {
        xTan1B = 0;
    }
    //単価1時間変更後
    xTan1A = $hidTan1.val();
    if (isNaN(xTan1A)) {
        xTan1A = 0;
    } else {
        xTan1A = Number(xTan1A);
    }

    //単価2時間変更前
    if ($tanka2.length) {
        xTan2B = $tanka2.html();
        if ($timeDisplayMethod.val() === "2") {
            xTan2B = afCngDecimalData(xTan2B);
        }
        if (isNaN(xTan2B)) {
            xTan2B = 0;
        } else {
            xTan2B = Number(xTan2B);
        }
    } else {
        xTan2B = 0;
    }
    //単価2時間変更後
    xTan2A = $hidTan2.val();
    if (isNaN(xTan2A)) {
        xTan2A = 0;
    } else {
        xTan2A = Number(xTan2A);
    }

    //単価3時間変更前
    if ($tanka3.length) {
        xTan3B = $tanka3.html();
        if ($timeDisplayMethod.val() === "2") {
            xTan3B = afCngDecimalData(xTan3B);
        }
        if (isNaN(xTan3B)) {
            xTan3B = 0;
        } else {
            xTan3B = Number(xTan3B);
        }
    } else {
        xTan3B = 0;
    }
    //単価3時間変更後
    xTan3A = $hidTan3.val();
    if (isNaN(xTan3A)) {
        xTan3A = 0;
    } else {
        xTan3A = Number(xTan3A);
    }

    //単価4時間変更前
    if ($tanka4.length) {
        xTan4B = $tanka4.html();
        if ($timeDisplayMethod.val() === "2") {
            xTan4B = afCngDecimalData(xTan4B);
        }
        if (isNaN(xTan4B)) {
            xTan4B = 0;
        } else {
            xTan4B = Number(xTan4B);
        }
    } else {
        xTan4B = 0;
    }
    //単価4時間変更後
    xTan4A = $hidTan4.val();
    if (isNaN(xTan4A)) {
        xTan4A = 0;
    } else {
        xTan4A = Number(xTan4A);
    }

    $hidTan1Total.val(Number($hidTan1Total.val()) - xTan1B + xTan1A);
    $hidTan2Total.val(Number($hidTan2Total.val()) - xTan2B + xTan2A);
    $hidTan3Total.val(Number($hidTan3Total.val()) - xTan3B + xTan3A);
    $hidTan4Total.val(Number($hidTan4Total.val()) - xTan4B + xTan4A);

    //単価時間①～④をｾｯﾄ(※検索時エラーを除く)
    if ($hidDefaultErrorFlg.val() === "0") {
        if ($timeDisplayMethod.val() === "2") {
            $tanka1.html(afFmt60Data(String($hidTan1.val()), 0));
            $tanka2.html(afFmt60Data(String($hidTan2.val()), 0));
            $tanka3.html(afFmt60Data(String($hidTan3.val()), 0));
            $tanka4.html(afFmt60Data(String($hidTan4.val()), 0));
            $workTime.html(afFmt60Data(String($hidWorkTime.val()), 0));
        } else {
            $tanka1.html(afFmtData(String($hidTan1.val()), 2, 0));
            $tanka2.html(afFmtData(String($hidTan2.val()), 2, 0));
            $tanka3.html(afFmtData(String($hidTan3.val()), 2, 0));
            $tanka4.html(afFmtData(String($hidTan4.val()), 2, 0));
            $workTime.html(afFmtData(String($hidWorkTime.val()), 2, 0));
        }
    }

    var xWorkType;
    xWorkType = $workKubun.val();
    xWorkType = xWorkType.substring(2, 3);

    //出勤日数ｶｳﾝﾄ
    var xWorkTypeA = Number($workFlg.val());  //変更前
    var xWorkTypeB = Number(xWorkType);       //変更後
    //変更前が出勤ならば、日数から減算
    if (xWorkTypeA === "0") {
        $workCount.val(Number($workCount.val()) - 1);
    }
    //変更後が出勤ならば、日数に加算
    if (xWorkTypeB === "0") {
        $workCount.val(Number($workCount.val()) + 1);
    }
    //隠し項目に現在の種別をｾｯﾄ
    $workFlg.val(xWorkTypeB);

    /*ｴﾗｰ件数ｶｳﾝﾄ*/
    var xErrorA = $errorFlg.val();
    if (xErrorA === "1") {
        $errorCount.val(Number($errorCount.val()) - 1);
    }

    //勤務区分(種別)が出勤で、実労働時間=0 または休暇で応援ﾃﾞｰﾀが登録されている場合ばｴﾗｰ
    if ((xWorkType === "0" && $hidWorkTime.val() === "0") || (xWorkType === "1" && $hidOuenDisplayKubun.val() === "2")) {
        $errorFlg.val("1");
        $errorCount.val(Number($errorCount.val()) + 1);
    } else {
        $errorFlg.val("0");
    }

    //背景色をｾｯﾄ
    asSetBGColor(vIdx);
}

/**
 * 60進数⇒10進数変換。
 *
 * @param vValue
 */
function afCngDecimalData(vValue) {
    var xInteger = vValue.substring(0, vValue.indexOf(":"));
    var xDecimal = vValue.substring(vValue.indexOf(":") + 1);

    if (vValue === 0) {
        return " ";
    } else {
        // 小数部分
        if (Number(xDecimal) !== 0) {
            xDecimal = aspit.calculateHasuByDigit((xDecimal / 60) * 100, 0, 1);
            xDecimal = xDecimal / 100;
        }
        return parseInt(xInteger) + parseFloat(xDecimal);
    }
}

/**
 * 小数桁ﾌｫｰﾏｯﾄ。
 *
 * @param vValue
 * @param vDigit
 * @param v0Display
 */
function afFmtData(vValue, vDigit, v0Display) {
    if (vValue - 0 === 0 && v0Display === 0) {
        return " ";
    } else {
        try {
            //先に端数処理する
            return afFmtPoint("" + aspit.calculateHasuByDigit(vValue, vDigit, HASU_SHORI_METHOD_ROUND), vDigit, 0);
        } catch (e) {
            return "";
        }
    }
}

/**
 * 60進数ﾌｫｰﾏｯﾄ。
 *
 * @param vValue
 * @param v0Display
 */
function afFmt60Data(vValue, v0Display) {
    var xWork = 0;
    var xWork_Fix = Math.floor(vValue);
    var xWork_60 = 0;

    if (vValue - 0 === 0) {
        if (v0Display === 0) {
            return " ";
        } else {
            return "0:00";
        }
    } else {
        xWork_60 = ((vValue - xWork_Fix) * 0.6).toFixed(2);
        if (xWork_60 === "0.60") {
            xWork = Math.round(vValue * 10) / 10;
            xWork_Fix = xWork;
            xWork = xWork.toFixed(2);
        } else {
            xWork = xWork_Fix + ((vValue - xWork_Fix) * 0.6);
            xWork = aspit.calculateHasuByDigit(xWork * 100, 0, 1) / 100;
            xWork = xWork.toFixed(2);
        }
        if (String(xWork).indexOf(".") === -1) {
            xWork = xWork + ".00";
        }
        xWork = aspit.numberFormat(xWork_Fix, 0) + ":" + String(xWork).split(".")[1];

        return xWork;
    }
}

/**
 * 指定小数桁数に従い数値をフォーマットする。
 *
 * @param vNumber
 * @param vPoint
 */
function afFmtPoint(vNumber, vPoint) {

    if (vNumber === "" || vNumber === null || vNumber === "NaN") {
        return "";
    }

    var xDigit = vNumber.indexOf(".", 0);	//整数桁数(小数部が無い時は-1を返す)
    var xInteger;					        //整数部
    var xDecimal = "";			            //処理結果格納変数
    var xIdx;					            //繰返し処理用添え字

    //小数部有り
    if (xDigit >= 0) {
        //小数部の格納
        xDecimal = vNumber.substring(xDigit, vNumber.length);
    } else {
        //小数部が無い時引数の文字列長を整数桁数とする
        xDigit = vNumber.length;

        if (vPoint !== 0) {
            xDecimal = ".";		//小数桁指定があるときは小数点を付加する
        } else {
            vPoint = -1;
        }
    }

    //整数部の取得(引数数値の1文字目から整数桁分取得)
    xInteger = vNumber.substring(0, xDigit);

    //小数部の編集(指定小数桁数を超えてるものは切り捨てる)
    xDecimal = xDecimal.substring(0, vPoint + 1);

    //小数部の桁数を指定桁数にする
    for (xIdx = xDecimal.length; xIdx < vPoint + 1; xIdx++) {
        xDecimal = xDecimal + "0";
    }

    return xInteger + xDecimal;
}

/**
 * 勤務区分の自動ｾｯﾄ処理。
 *
 * @param vIdx
 */
function afKbnSet(vIdx) {
    var $workStartTime = $("#workStartTime_" + vIdx);
    var $workEndTime = $("#workEndTime_" + vIdx);
    var $workKubun = $("#workKubun_" + vIdx);
    var $hidOuenDisplayKubun = $("#hidOuenDisplayKubun_" + vIdx);
    var xWorkType;

    //出勤・退勤に入力値がある場合、勤務区分が休暇の場合は通常(種別:0)に自動ｾｯﾄ
    if ($workStartTime.val() !== "" && $workEndTime.val() !== "") {
        xWorkType = $workKubun.val();
        xWorkType = xWorkType.substring(2, 3);
        if (xWorkType === "1") {
            $workKubun.val(WORK_TYPE_NORMAL);
        }
    }

    //出勤・退勤に入力値がないかつ応援ﾃﾞｰﾀが無い場合、勤務区分が出勤の場合は公休(種別:1)に自動ｾｯﾄ
    if ($workStartTime.val() === "" && $workEndTime.val() === "") {
        xWorkType = $workKubun.val();
        xWorkType = xWorkType.substring(2, 3);
        if (xWorkType === "0" && $hidOuenDisplayKubun.val() !== "2") {
            $workKubun.val(WORK_TYPE_LEGAL_HOLIDAY);
        }
    }
}

/**
 * 背景色をｾｯﾄ。
 *
 * @param vIdx
 */
function asSetBGColor(vIdx) {
    var $cell = $("#tr_" + vIdx + " td");
    var $hidDefaultErrorFlg = $("#hidDefaultErrorFlg_" + vIdx); //ASP版同様の動作のため
    var $workStartTime = $("#workStartTime_" + vIdx);
    var $workEndTime = $("#workEndTime_" + vIdx);
    var $rest1StartTime = $("#rest1StartTime_" + vIdx);
    var $rest1EndTime = $("#rest1EndTime_" + vIdx);
    var $rest2StartTime = $("#rest2StartTime_" + vIdx);
    var $rest2EndTime = $("#rest2EndTime_" + vIdx);
    var $rest3StartTime = $("#rest3StartTime_" + vIdx);
    var $rest3EndTime = $("#rest3EndTime_" + vIdx);
    var $hidOuenStartTime = $("#hidOuenStartTime_" + vIdx);
    var $hidOuenEndTime = $("#hidOuenEndTime_" + vIdx);
    var xHourStart;
    var xMinuteStart;
    var xHourEnd;
    var xMinuteEnd;
    var xWorkStartTime;
    var xWorkEndTime;
    var $cellPlus;

    //検索条件に応じて背景色を設定するセルを選定
    switch ($(searchForm.searchCondition).filter(":checked").val()) {
        case "1": //日付指定(従業員コード、氏名、従区)
            $cellPlus = $("#tr_" + vIdx + " td.employeeCode, #tr_" + vIdx + " td.employeeName, #tr_" + vIdx + " td.employeeKubun");
            break;
        case "2": //従業員指定(日付、曜日)
            $cellPlus = $("#tr_" + vIdx + " td.nengappi, #tr_" + vIdx + " td.weekday");
            break;
        case "3": //期間指定(年月日、曜日、従業員コード、氏名、従区)
            $cellPlus = $("#tr_" + vIdx + " td.nengappi, #tr_" + vIdx + " td.weekday, #tr_" + vIdx + " td.employeeCode, #tr_" + vIdx + " td.employeeName, #tr_" + vIdx + " td.employeeKubun");
            break;
    }

    if ($("#hidErrorFlg_" + vIdx).val() === "1" || $hidDefaultErrorFlg.val() === "1") {
        //ｴﾗｰﾃﾞｰﾀ
        $cell.removeClass("record-cell-error-data");
        $cell.removeClass("record-cell-different-from-dakoku");
        $cell.removeClass("record-cell-ouen-data");
        $cell.removeClass("record-cell-error-ouen");
        $cell.removeClass("record-cell-dakoku-nothing-input");

        //初回(検索時)以降は使用しない
        $hidDefaultErrorFlg.val("0");

        if ($workStartTime.val() === "" && $workEndTime.val() === "") {
            //出勤と退勤がない場合
            $("#tr_" + vIdx + " td.workStartTime").addClass("record-cell-error-data");
            $("#tr_" + vIdx + " td.workEndTime").addClass("record-cell-error-data");
            $cellPlus.addClass("record-cell-error-data");
            if ($hidOuenStartTime.val() !== "" || $hidOuenEndTime.val() !== "") {
                //応援がある場合
                $("#tr_" + vIdx + " td.rest1StartTime").addClass("record-cell-error-data");
                $("#tr_" + vIdx + " td.rest1EndTime").addClass("record-cell-error-data");
                $("#tr_" + vIdx + " td.rest2StartTime").addClass("record-cell-error-data");
                $("#tr_" + vIdx + " td.rest2EndTime").addClass("record-cell-error-data");
                $("#tr_" + vIdx + " td.rest3StartTime").addClass("record-cell-error-data");
                $("#tr_" + vIdx + " td.rest3EndTime").addClass("record-cell-error-data");
            }
        } else if ($workStartTime.val() === "" && $workEndTime.val() !== "") {
            //出勤がなく退勤がある場合
            $("#tr_" + vIdx + " td.workStartTime").addClass("record-cell-error-data");
            $cellPlus.addClass("record-cell-error-data");
        } else if ($workStartTime.val() !== "" && $workEndTime.val() === "") {
            //出勤があり退勤がない場合
            $("#tr_" + vIdx + " td.workEndTime").addClass("record-cell-error-data");
            $cellPlus.addClass("record-cell-error-data");
        } else if ($workStartTime.val() === $workEndTime.val()) {
            //出勤と退勤が同時刻の場合
            $("#tr_" + vIdx + " td.workStartTime").addClass("record-cell-error-data");
            $("#tr_" + vIdx + " td.workEndTime").addClass("record-cell-error-data");
            $cellPlus.addClass("record-cell-error-data");
        } else {
            //出勤と退勤がある場合
            //休憩1
            if ($rest1StartTime.val() === "" && $rest1EndTime.val() !== "") {
                //休憩1開始がなく休憩1終了がある場合
                $("#tr_" + vIdx + " td.rest1StartTime").addClass("record-cell-error-data");
                $cellPlus.addClass("record-cell-error-data");
            } else if ($rest1StartTime.val() !== "" && $rest1EndTime.val() === "") {
                //休憩1開始があり休憩1終了がない場合
                $("#tr_" + vIdx + " td.rest1EndTime").addClass("record-cell-error-data");
                $cellPlus.addClass("record-cell-error-data");
            } else if ($rest1StartTime.val() !== "" && $rest1EndTime.val() !== "") {
                //休憩1開始と休憩1終了がある場合
                if (($workStartTime.val() < $workEndTime.val() && $rest1StartTime.val() > $workEndTime.val()) ||
                    ($workStartTime.val() < $workEndTime.val() && $rest1StartTime.val() < $workStartTime.val()) ||
                    ($workStartTime.val() > $workEndTime.val() && $rest1StartTime.val() < $workStartTime.val() && $rest1StartTime.val() > $workEndTime.val())) {
                    //休憩開始が出勤～退勤にない場合
                    //出勤＜退勤かつ休憩1開始＞退勤 または 出勤＜退勤かつ休憩1開始＜出勤 または 出勤＞退勤(日跨ぎ)かつ休憩1開始＜出勤かつ休憩1開始＞退勤
                    $("#tr_" + vIdx + " td.workStartTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.workEndTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest1StartTime").addClass("record-cell-error-data");
                    $cellPlus.addClass("record-cell-error-data");
                } else if (($workStartTime.val() < $workEndTime.val() && $rest1EndTime.val() > $workEndTime.val()) ||
                    ($workStartTime.val() < $workEndTime.val() && $rest1EndTime.val() < $workStartTime.val()) ||
                    ($workStartTime.val() > $workEndTime.val() && $rest1EndTime.val() < $workStartTime.val() && $rest1EndTime.val() > $workEndTime.val())) {
                    //休憩終了が出勤～退勤にない場合
                    //出勤＜退勤かつ休憩1終了＞退勤 または 出勤＜退勤かつ休憩1終了＜出勤 または 出勤＞退勤(日跨ぎ)かつ休憩1終了＜出勤かつ休憩1終了＞退勤
                    $("#tr_" + vIdx + " td.workStartTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.workEndTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest1EndTime").addClass("record-cell-error-data");
                    $cellPlus.addClass("record-cell-error-data");
                } else {
                    if ($workStartTime.val() > $workEndTime.val() && $rest1StartTime.val() < $workStartTime.val() && $rest1EndTime.val() > $workStartTime.val()) {
                        //休憩1開始・終了が日付跨ぎで前後している場合は、開始に24時間加算
                        xHourStart = ($rest1StartTime.val().substring(0, 2) - 0) + 24;
                        xMinuteStart = $rest1StartTime.val().substring(3, 5);
                        xHourEnd = $rest1EndTime.val().substring(0, 2);
                        xMinuteEnd = $rest1EndTime.val().substring(3, 5);
                    } else if ($workStartTime.val() > $workEndTime.val() && $rest1StartTime.val() > $workStartTime.val() && $rest1EndTime.val() < $workStartTime.val()) {
                        //休憩1開始・終了が日付跨ぎで前後していない場合は、終了に24時間加算
                        xHourStart = $rest1StartTime.val().substring(0, 2);
                        xMinuteStart = $rest1StartTime.val().substring(3, 5);
                        xHourEnd = ($rest1EndTime.val().substring(0, 2) - 0) + 24;
                        xMinuteEnd = $rest1EndTime.val().substring(3, 5);
                    } else {
                        xHourStart = $rest1StartTime.val().substring(0, 2);
                        xMinuteStart = $rest1StartTime.val().substring(3, 5);
                        xHourEnd = $rest1EndTime.val().substring(0, 2);
                        xMinuteEnd = $rest1EndTime.val().substring(3, 5);
                    }
                    xWorkStartTime = xHourStart + ":" + xMinuteStart;
                    xWorkEndTime = xHourEnd + ":" + xMinuteEnd;
                    if (xWorkStartTime > xWorkEndTime) {
                        //休憩開始と終了が前後する場合
                        $("#tr_" + vIdx + " td.rest1StartTime").addClass("record-cell-error-data");
                        $("#tr_" + vIdx + " td.rest1EndTime").addClass("record-cell-error-data");
                        $cellPlus.addClass("record-cell-error-data");
                    }
                }
            } else if ($rest1StartTime.val() === "" && $rest1EndTime.val() === "" && ($rest2StartTime.val() !== "" || $rest2EndTime.val() !== "" || $rest3StartTime.val() !== "" || $rest3EndTime.val() !== "")) {
                //休憩1がなく休憩2か休憩3がある場合
                $("#tr_" + vIdx + " td.rest1StartTime").addClass("record-cell-error-data");
                $("#tr_" + vIdx + " td.rest1EndTime").addClass("record-cell-error-data");
                $cellPlus.addClass("record-cell-error-data");
            }

            //休憩2
            if ($rest2StartTime.val() === "" && $rest2EndTime.val() !== "") {
                //休憩2開始がなく休憩2終了がある場合
                $("#tr_" + vIdx + " td.rest2StartTime").addClass("record-cell-error-data");
                $cellPlus.addClass("record-cell-error-data");
            } else if ($rest2StartTime.val() !== "" && $rest2EndTime.val() === "") {
                //休憩2開始があり休憩2終了がない場合
                $("#tr_" + vIdx + " td.rest2EndTime").addClass("record-cell-error-data");
                $cellPlus.addClass("record-cell-error-data");
            } else if ($rest2StartTime.val() !== "" && $rest2EndTime.val() !== "") {
                //休憩2開始と休憩2終了がある場合
                if (($workStartTime.val() < $workEndTime.val() && $rest2StartTime.val() > $workEndTime.val()) ||
                    ($workStartTime.val() < $workEndTime.val() && $rest2StartTime.val() < $workStartTime.val()) ||
                    ($workStartTime.val() > $workEndTime.val() && $rest2StartTime.val() < $workStartTime.val() && $rest2StartTime.val() > $workEndTime.val())) {
                    //休憩開始が出勤～退勤にない場合
                    //出勤＜退勤かつ休憩2開始＞退勤 または 出勤＜退勤かつ休憩2開始＜出勤 または 出勤＞退勤(日跨ぎ)かつ休憩2開始＜出勤かつ休憩2開始＞退勤
                    $("#tr_" + vIdx + " td.workStartTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.workEndTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest2StartTime").addClass("record-cell-error-data");
                    $cellPlus.addClass("record-cell-error-data");
                } else if (($workStartTime.val() < $workEndTime.val() && $rest2EndTime.val() > $workEndTime.val()) ||
                    ($workStartTime.val() < $workEndTime.val() && $rest2EndTime.val() < $workStartTime.val()) ||
                    ($workStartTime.val() > $workEndTime.val() && $rest2EndTime.val() < $workStartTime.val() && $rest2EndTime.val() > $workEndTime.val())) {
                    //休憩終了が出勤～退勤にない場合
                    //出勤＜退勤かつ休憩2終了＞退勤 または 出勤＜退勤かつ休憩2終了＜出勤 または 出勤＞退勤(日跨ぎ)かつ休憩2終了＜出勤かつ休憩2終了＞退勤
                    $("#tr_" + vIdx + " td.workStartTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.workEndTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest2EndTime").addClass("record-cell-error-data");
                    $cellPlus.addClass("record-cell-error-data");
                } else {
                    if ($workStartTime.val() > $workEndTime.val() && $rest2StartTime.val() < $workStartTime.val() && $rest2EndTime.val() > $workStartTime.val()) {
                        //休憩2開始・終了が日付跨ぎで前後している場合は、開始に24時間加算
                        xHourStart = ($rest2StartTime.val().substring(0, 2) - 0) + 24;
                        xMinuteStart = $rest2StartTime.val().substring(3, 5);
                        xHourEnd = $rest2EndTime.val().substring(0, 2);
                        xMinuteEnd = $rest2EndTime.val().substring(3, 5);
                    } else if ($workStartTime.val() > $workEndTime.val() && $rest2StartTime.val() > $workStartTime.val() && $rest2EndTime.val() < $workStartTime.val()) {
                        //休憩2開始・終了が日付跨ぎで前後していない場合は、終了に24時間加算
                        xHourStart = $rest2StartTime.val().substring(0, 2);
                        xMinuteStart = $rest2StartTime.val().substring(3, 5);
                        xHourEnd = ($rest2EndTime.val().substring(0, 2) - 0) + 24;
                        xMinuteEnd = $rest2EndTime.val().substring(3, 5);
                    } else {
                        xHourStart = $rest2StartTime.val().substring(0, 2);
                        xMinuteStart = $rest2StartTime.val().substring(3, 5);
                        xHourEnd = $rest2EndTime.val().substring(0, 2);
                        xMinuteEnd = $rest2EndTime.val().substring(3, 5);
                    }
                    xWorkStartTime = xHourStart + ":" + xMinuteStart;
                    xWorkEndTime = xHourEnd + ":" + xMinuteEnd;
                    if (xWorkStartTime > xWorkEndTime) {
                        //休憩開始と終了が前後する場合
                        $("#tr_" + vIdx + " td.rest2StartTime").addClass("record-cell-error-data");
                        $("#tr_" + vIdx + " td.rest2EndTime").addClass("record-cell-error-data");
                        $cellPlus.addClass("record-cell-error-data");
                    }
                }
            } else if ($rest2StartTime.val() === "" && $rest2EndTime.val() === "" && ($rest3StartTime.val() !== "" || $rest3EndTime.val() !== "")) {
                //休憩2がなく休憩3がある場合
                $("#tr_" + vIdx + " td.rest2StartTime").addClass("record-cell-error-data");
                $("#tr_" + vIdx + " td.rest2EndTime").addClass("record-cell-error-data");
                $cellPlus.addClass("record-cell-error-data");
            }

            //休憩3
            if ($rest3StartTime.val() === "" && $rest3EndTime.val() !== "") {
                //休憩3開始がなく休憩3終了がある場合
                $("#tr_" + vIdx + " td.rest3StartTime").addClass("record-cell-error-data");
                $cellPlus.addClass("record-cell-error-data");
            } else if ($rest3StartTime.val() !== "" && $rest3EndTime.val() === "") {
                //休憩3開始があり休憩3終了がない場合
                $("#tr_" + vIdx + " td.rest3EndTime").addClass("record-cell-error-data");
                $cellPlus.addClass("record-cell-error-data");
            } else if ($rest3StartTime.val() !== "" && $rest3EndTime.val() !== "") {
                //休憩3開始と休憩3終了がある場合
                if (($workStartTime.val() < $workEndTime.val() && $rest3StartTime.val() > $workEndTime.val()) ||
                    ($workStartTime.val() < $workEndTime.val() && $rest3StartTime.val() < $workStartTime.val()) ||
                    ($workStartTime.val() > $workEndTime.val() && $rest3StartTime.val() < $workStartTime.val() && $rest3StartTime.val() > $workEndTime.val())) {
                    //休憩開始が出勤～退勤にない場合
                    //出勤＜退勤かつ休憩3開始＞退勤 または 出勤＜退勤かつ休憩3開始＜出勤 または 出勤＞退勤(日跨ぎ)かつ休憩3開始＜出勤かつ休憩3開始＞退勤
                    $("#tr_" + vIdx + " td.workStartTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.workEndTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest3StartTime").addClass("record-cell-error-data");
                    $cellPlus.addClass("record-cell-error-data");
                } else if (($workStartTime.val() < $workEndTime.val() && $rest3EndTime.val() > $workEndTime.val()) ||
                    ($workStartTime.val() < $workEndTime.val() && $rest3EndTime.val() < $workStartTime.val()) ||
                    ($workStartTime.val() > $workEndTime.val() && $rest3EndTime.val() < $workStartTime.val() && $rest3EndTime.val() > $workEndTime.val())) {
                    //休憩終了が出勤～退勤にない場合
                    //出勤＜退勤かつ休憩3終了＞退勤 または 出勤＜退勤かつ休憩3終了＜出勤 または 出勤＞退勤(日跨ぎ)かつ休憩3終了＜出勤かつ休憩3終了＞退勤
                    $("#tr_" + vIdx + " td.workStartTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.workEndTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest3EndTime").addClass("record-cell-error-data");
                    $cellPlus.addClass("record-cell-error-data");
                } else {
                    if ($workStartTime.val() > $workEndTime.val() && $rest3StartTime.val() < $workStartTime.val() && $rest3EndTime.val() > $workStartTime.val()) {
                        //休憩3開始・終了が日付跨ぎで前後している場合は、開始に24時間加算
                        xHourStart = ($rest3StartTime.val().substring(0, 2) - 0) + 24;
                        xMinuteStart = $rest3StartTime.val().substring(3, 5);
                        xHourEnd = $rest3EndTime.val().substring(0, 2);
                        xMinuteEnd = $rest3EndTime.val().substring(3, 5);
                    } else if ($workStartTime.val() > $workEndTime.val() && $rest3StartTime.val() > $workStartTime.val() && $rest3EndTime.val() < $workStartTime.val()) {
                        //休憩3開始・終了が日付跨ぎで前後していない場合は、終了に24時間加算
                        xHourStart = $rest3StartTime.val().substring(0, 2);
                        xMinuteStart = $rest3StartTime.val().substring(3, 5);
                        xHourEnd = ($rest3EndTime.val().substring(0, 2) - 0) + 24;
                        xMinuteEnd = $rest3EndTime.val().substring(3, 5);
                    } else {
                        xHourStart = $rest3StartTime.val().substring(0, 2);
                        xMinuteStart = $rest3StartTime.val().substring(3, 5);
                        xHourEnd = $rest3EndTime.val().substring(0, 2);
                        xMinuteEnd = $rest3EndTime.val().substring(3, 5);
                    }
                    xWorkStartTime = xHourStart + ":" + xMinuteStart;
                    xWorkEndTime = xHourEnd + ":" + xMinuteEnd;
                    if (xWorkStartTime > xWorkEndTime) {
                        //休憩開始と終了が前後する場合
                        $("#tr_" + vIdx + " td.rest3StartTime").addClass("record-cell-error-data");
                        $("#tr_" + vIdx + " td.rest3EndTime").addClass("record-cell-error-data");
                        $cellPlus.addClass("record-cell-error-data");
                    }
                }
            }

            if ($cell.hasClass("record-cell-error-data") === false) {
                if (($("#workKubun_" + vIdx).val().substring(2, 3) !== "0" && $("#hidOuenDisplayKubun_" + vIdx).val() === "2") || $("#hidOuenDataFlg_" + vIdx).val() === "1") {
                    //勤務種別が欠勤で応援データが存在する場合、もしくは応援データに誤りがある場合
                    $("#tr_" + vIdx + " td.workStartTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.workEndTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest1StartTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest1EndTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest2StartTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest2EndTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest3StartTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest3EndTime").addClass("record-cell-error-data");
                    $cellPlus.addClass("record-cell-error-data");
                } else {
                    //上記以外のエラー(休憩時間重複、休憩1～3が前後する)の場合
                    $("#tr_" + vIdx + " td.rest1StartTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest1EndTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest2StartTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest2EndTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest3StartTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest3EndTime").addClass("record-cell-error-data");
                    $cellPlus.addClass("record-cell-error-data");
                }
            }
        }
    } else if ($hidOuenStartTime.val() !== "" || $hidOuenEndTime.val() !== "") {
        //応援有
        var xArrOuenStartTime = $hidOuenStartTime.val().split(",");
        var xArrOuenEndTime = $hidOuenEndTime.val().split(",");

        $cell.removeClass("record-cell-error-data");
        $cell.removeClass("record-cell-different-from-dakoku");
        $cell.removeClass("record-cell-dakoku-nothing-input");

        for (var xIdx = 0; xIdx < xArrOuenStartTime.length; xIdx++) {
            if (($workStartTime.val() < $workEndTime.val() && xArrOuenStartTime[xIdx] > $workEndTime.val()) ||
                ($workStartTime.val() < $workEndTime.val() && xArrOuenStartTime[xIdx] < $workStartTime.val()) ||
                ($workStartTime.val() > $workEndTime.val() && xArrOuenStartTime[xIdx] < $workStartTime.val() && xArrOuenStartTime[xIdx] > $workEndTime.val()) ||
                ($workStartTime.val() < $workEndTime.val() && xArrOuenEndTime[xIdx] > $workEndTime.val()) ||
                ($workStartTime.val() < $workEndTime.val() && xArrOuenEndTime[xIdx] < $workStartTime.val()) ||
                ($workStartTime.val() > $workEndTime.val() && xArrOuenEndTime[xIdx] < $workStartTime.val() && xArrOuenEndTime[xIdx] > $workEndTime.val())) {
                //応援開始・終了が出勤～退勤にない場合
                //出勤＜退勤かつ応援開始＞退勤 または 出勤＜退勤かつ応援開始＜出勤 または 出勤＞退勤(日跨ぎ)かつ応援開始＜出勤かつ応援開始＞退勤 または
                //出勤＜退勤かつ応援終了＞退勤 または 出勤＜退勤かつ応援終了＜出勤 または 出勤＞退勤(日跨ぎ)かつ応援終了＜出勤かつ応援終了＞退勤
                $("#tr_" + vIdx + " td.workStartTime").addClass("record-cell-error-data");
                $("#tr_" + vIdx + " td.workEndTime").addClass("record-cell-error-data");
                $("#tr_" + vIdx + " td.rest1StartTime").addClass("record-cell-error-data");
                $("#tr_" + vIdx + " td.rest1EndTime").addClass("record-cell-error-data");
                $("#tr_" + vIdx + " td.rest2StartTime").addClass("record-cell-error-data");
                $("#tr_" + vIdx + " td.rest2EndTime").addClass("record-cell-error-data");
                $("#tr_" + vIdx + " td.rest3StartTime").addClass("record-cell-error-data");
                $("#tr_" + vIdx + " td.rest3EndTime").addClass("record-cell-error-data");
                $cellPlus.addClass("record-cell-error-data");
                break;
            } else {
                if ($workStartTime.val() > $workEndTime.val() && xArrOuenStartTime[xIdx] < $workStartTime.val() && xArrOuenEndTime[xIdx] > $workStartTime.val()) {
                    //応援開始・終了が日付跨ぎで前後している場合は、開始に24時間加算
                    xHourStart = (xArrOuenStartTime[xIdx].substring(0, 2) - 0) + 24;
                    xMinuteStart = xArrOuenStartTime[xIdx].substring(3, 5);
                    xHourEnd = xArrOuenEndTime[xIdx].substring(0, 2);
                    xMinuteEnd = xArrOuenEndTime[xIdx].substring(3, 5);
                } else if ($workStartTime.val() > $workEndTime.val() && xArrOuenStartTime[xIdx] >= $workStartTime.val() && xArrOuenEndTime[xIdx] < $workStartTime.val()) {
                    //応援開始・終了が日付跨ぎで前後していない場合は、終了に24時間加算
                    xHourStart = xArrOuenStartTime[xIdx].substring(0, 2);
                    xMinuteStart = xArrOuenStartTime[xIdx].substring(3, 5);
                    xHourEnd = (xArrOuenEndTime[xIdx].substring(0, 2) - 0) + 24;
                    xMinuteEnd = xArrOuenEndTime[xIdx].substring(3, 5);
                } else {
                    xHourStart = xArrOuenStartTime[xIdx].substring(0, 2);
                    xMinuteStart = xArrOuenStartTime[xIdx].substring(3, 5);
                    xHourEnd = xArrOuenEndTime[xIdx].substring(0, 2);
                    xMinuteEnd = xArrOuenEndTime[xIdx].substring(3, 5);
                }
                xWorkStartTime = xHourStart + ":" + xMinuteStart;
                xWorkEndTime = xHourEnd + ":" + xMinuteEnd;
                if (xWorkStartTime > xWorkEndTime) {
                    //応援開始と終了が前後する場合
                    $("#tr_" + vIdx + " td.workStartTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.workEndTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest1StartTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest1EndTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest2StartTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest2EndTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest3StartTime").addClass("record-cell-error-data");
                    $("#tr_" + vIdx + " td.rest3EndTime").addClass("record-cell-error-data");
                    $cellPlus.addClass("record-cell-error-data");
                    break;
                }
            }
        }

        if ($cell.hasClass("record-cell-error-data") === false && $("#hidOuenError_" + vIdx).val() === "1") {
            //応援エラーがなく応援先部署不明エラーの場合は、応援先部署不明エラーを設定する
            $cell.addClass("record-cell-error-ouen");
        } else if ($cell.hasClass("record-cell-error-data") === false && $("#hidOuenPerson_" + vIdx).val() === "1") {
            //応援エラーがない場合は、応援を設定する
            $cell.addClass("record-cell-ouen-data");
        }
        if ($cell.hasClass("record-cell-error-data") === false && $("#hidDakokuDifference_" + vIdx).val() === "1") {
            //応援エラーがなく打刻差異がある場合は、打刻差異を設定する
            asSetBGColorForDifferentFromDakoku(vIdx);
        }
        if ($cell.hasClass("record-cell-error-data") === false) {
            //応援エラーがない場合は、打刻なし入力を設定する
            asSetBGColorForDakokuNothingInput(vIdx);
        }
    } else if ($("#hidDakokuDifference_" + vIdx).val() === "1") {
        //打刻差異
        $cell.removeClass("record-cell-error-data");
        $cell.removeClass("record-cell-different-from-dakoku");

        //打刻差異を設定
        asSetBGColorForDifferentFromDakoku(vIdx);
        //打刻なし入力を設定
        asSetBGColorForDakokuNothingInput(vIdx);
    } else {
        //通常
        $cell.removeClass("record-cell-error-data");
        $cell.removeClass("record-cell-dakoku-nothing-input");

        //打刻なし入力を設定
        asSetBGColorForDakokuNothingInput(vIdx);
    }
}

/**
 * 「打刻差異」のセル背景色設定処理。
 *
 * @param vIdx
 */
function asSetBGColorForDifferentFromDakoku(vIdx) {
    var $hidWorkStartTimeDakokuDifference = $("#hidWorkStartTimeDakokuDifference_" + vIdx);
    var $hidWorkEndTimeDakokuDifference = $("#hidWorkEndTimeDakokuDifference_" + vIdx);
    var $hidRest1StartTimeDakokuDifference = $("#hidRest1StartTimeDakokuDifference_" + vIdx);
    var $hidRest1EndTimeDakokuDifference = $("#hidRest1EndTimeDakokuDifference_" + vIdx);
    var $hidRest2StartTimeDakokuDifference = $("#hidRest2StartTimeDakokuDifference_" + vIdx);
    var $hidRest2EndTimeDakokuDifference = $("#hidRest2EndTimeDakokuDifference_" + vIdx);
    var $hidRest3StartTimeDakokuDifference = $("#hidRest3StartTimeDakokuDifference_" + vIdx);
    var $hidRest3EndTimeDakokuDifference = $("#hidRest3EndTimeDakokuDifference_" + vIdx);
    var $cellWorkStartTime = $("#tr_" + vIdx + " td.workStartTime");
    var $cellWorkEndTime = $("#tr_" + vIdx + " td.workEndTime");
    var $cellRest1StartTime = $("#tr_" + vIdx + " td.rest1StartTime");
    var $cellRest1EndTime = $("#tr_" + vIdx + " td.rest1EndTime");
    var $cellRest2StartTime = $("#tr_" + vIdx + " td.rest2StartTime");
    var $cellRest2EndTime = $("#tr_" + vIdx + " td.rest2EndTime");
    var $cellRest3StartTime = $("#tr_" + vIdx + " td.rest3StartTime");
    var $cellRest3EndTime = $("#tr_" + vIdx + " td.rest3EndTime");

    //出勤、退勤、休憩1～3
    if ($hidWorkStartTimeDakokuDifference.val() === "1") {
        $cellWorkStartTime.removeClass("record-cell-error-ouen");
        $cellWorkStartTime.removeClass("record-cell-ouen-data");
        $cellWorkStartTime.addClass("record-cell-different-from-dakoku");
    }
    if ($hidWorkEndTimeDakokuDifference.val() === "1") {
        $cellWorkEndTime.removeClass("record-cell-error-ouen");
        $cellWorkEndTime.removeClass("record-cell-ouen-data");
        $cellWorkEndTime.addClass("record-cell-different-from-dakoku");
    }
    if ($hidRest1StartTimeDakokuDifference.val() === "1") {
        $cellRest1StartTime.removeClass("record-cell-error-ouen");
        $cellRest1StartTime.removeClass("record-cell-ouen-data");
        $cellRest1StartTime.addClass("record-cell-different-from-dakoku");
    }
    if ($hidRest1EndTimeDakokuDifference.val() === "1") {
        $cellRest1EndTime.removeClass("record-cell-error-ouen");
        $cellRest1EndTime.removeClass("record-cell-ouen-data");
        $cellRest1EndTime.addClass("record-cell-different-from-dakoku");
    }
    if ($hidRest2StartTimeDakokuDifference.val() === "1") {
        $cellRest2StartTime.removeClass("record-cell-error-ouen");
        $cellRest2StartTime.removeClass("record-cell-ouen-data");
        $cellRest2StartTime.addClass("record-cell-different-from-dakoku");
    }
    if ($hidRest2EndTimeDakokuDifference.val() === "1") {
        $cellRest2EndTime.removeClass("record-cell-error-ouen");
        $cellRest2EndTime.removeClass("record-cell-ouen-data");
        $cellRest2EndTime.addClass("record-cell-different-from-dakoku");
    }
    if ($hidRest3StartTimeDakokuDifference.val() === "1") {
        $cellRest3StartTime.removeClass("record-cell-error-ouen");
        $cellRest3StartTime.removeClass("record-cell-ouen-data");
        $cellRest3StartTime.addClass("record-cell-different-from-dakoku");
    }
    if ($hidRest3EndTimeDakokuDifference.val() === "1") {
        $cellRest3EndTime.removeClass("record-cell-error-ouen");
        $cellRest3EndTime.removeClass("record-cell-ouen-data");
        $cellRest3EndTime.addClass("record-cell-different-from-dakoku");
    }
}

/**
 * 「打刻なし入力」のセル背景色設定処理。
 *
 * @param vIdx
 */
function asSetBGColorForDakokuNothingInput(vIdx) {
    var $workStartTime = $("#workStartTime_" + vIdx);
    var $workEndTime = $("#workEndTime_" + vIdx);
    var $rest1StartTime = $("#rest1StartTime_" + vIdx);
    var $rest1EndTime = $("#rest1EndTime_" + vIdx);
    var $rest2StartTime = $("#rest2StartTime_" + vIdx);
    var $rest2EndTime = $("#rest2EndTime_" + vIdx);
    var $rest3StartTime = $("#rest3StartTime_" + vIdx);
    var $rest3EndTime = $("#rest3EndTime_" + vIdx);
    var $hidDakokuWorkStartTime = $("#hidDakokuWorkStartTime_" + vIdx);
    var $hidDakokuWorkEndTime = $("#hidDakokuWorkEndTime_" + vIdx);
    var $hidDakokuRest1StartTime = $("#hidDakokuRest1StartTime_" + vIdx);
    var $hidDakokuRest1EndTime = $("#hidDakokuRest1EndTime_" + vIdx);
    var $hidDakokuRest2StartTime = $("#hidDakokuRest2StartTime_" + vIdx);
    var $hidDakokuRest2EndTime = $("#hidDakokuRest2EndTime_" + vIdx);
    var $hidDakokuRest3StartTime = $("#hidDakokuRest3StartTime_" + vIdx);
    var $hidDakokuRest3EndTime = $("#hidDakokuRest3EndTime_" + vIdx);
    var $cellWorkStartTime = $("#tr_" + vIdx + " td.workStartTime");
    var $cellWorkEndTime = $("#tr_" + vIdx + " td.workEndTime");
    var $cellRest1StartTime = $("#tr_" + vIdx + " td.rest1StartTime");
    var $cellRest1EndTime = $("#tr_" + vIdx + " td.rest1EndTime");
    var $cellRest2StartTime = $("#tr_" + vIdx + " td.rest2StartTime");
    var $cellRest2EndTime = $("#tr_" + vIdx + " td.rest2EndTime");
    var $cellRest3StartTime = $("#tr_" + vIdx + " td.rest3StartTime");
    var $cellRest3EndTime = $("#tr_" + vIdx + " td.rest3EndTime");

    //出勤、退勤、休憩1～3
    if ($hidDakokuWorkStartTime.val() === "" && $workStartTime.val() !== "") {
        $cellWorkStartTime.removeClass("record-cell-error-ouen");
        $cellWorkStartTime.removeClass("record-cell-ouen-data");
        $cellWorkStartTime.addClass("record-cell-dakoku-nothing-input");
    }
    if ($hidDakokuWorkEndTime.val() === "" && $workEndTime.val() !== "") {
        $cellWorkEndTime.removeClass("record-cell-error-ouen");
        $cellWorkEndTime.removeClass("record-cell-ouen-data");
        $cellWorkEndTime.addClass("record-cell-dakoku-nothing-input");
    }
    if ($hidDakokuRest1StartTime.val() === "" && $rest1StartTime.val() !== "") {
        $cellRest1StartTime.removeClass("record-cell-error-ouen");
        $cellRest1StartTime.removeClass("record-cell-ouen-data");
        $cellRest1StartTime.addClass("record-cell-dakoku-nothing-input");
    }
    if ($hidDakokuRest1EndTime.val() === "" && $rest1EndTime.val() !== "") {
        $cellRest1EndTime.removeClass("record-cell-error-ouen");
        $cellRest1EndTime.removeClass("record-cell-ouen-data");
        $cellRest1EndTime.addClass("record-cell-dakoku-nothing-input");
    }
    if ($hidDakokuRest2StartTime.val() === "" && $rest2StartTime.val() !== "") {
        $cellRest2StartTime.removeClass("record-cell-error-ouen");
        $cellRest2StartTime.removeClass("record-cell-ouen-data");
        $cellRest2StartTime.addClass("record-cell-dakoku-nothing-input");
    }
    if ($hidDakokuRest2EndTime.val() === "" && $rest2EndTime.val() !== "") {
        $cellRest2EndTime.removeClass("record-cell-error-ouen");
        $cellRest2EndTime.removeClass("record-cell-ouen-data");
        $cellRest2EndTime.addClass("record-cell-dakoku-nothing-input");
    }
    if ($hidDakokuRest3StartTime.val() === "" && $rest3StartTime.val() !== "") {
        $cellRest3StartTime.removeClass("record-cell-error-ouen");
        $cellRest3StartTime.removeClass("record-cell-ouen-data");
        $cellRest3StartTime.addClass("record-cell-dakoku-nothing-input");
    }
    if ($hidDakokuRest3EndTime.val() === "" && $rest3EndTime.val() !== "") {
        $cellRest3EndTime.removeClass("record-cell-error-ouen");
        $cellRest3EndTime.removeClass("record-cell-ouen-data");
        $cellRest3EndTime.addClass("record-cell-dakoku-nothing-input");
    }
}

/**
 * 月度(yyyy/MM)の取得処理。
 *
 * @param vDate        入力日付
 * @param vShimeDay    締日（1～28:指定日、99:月末日）
 * @param vGetsudoFlag 月度フラグ（0:開始月 1:終了月）
 */
function getGetsudo(vDate, vShimeDay, vGetsudoFlag) {
    var xDate = new Date(vDate);

    if (vShimeDay === "99") {
        return vDate.substring(0, 7);
    } else {
        if (vGetsudoFlag === "1") {
            if (vDate.substring(8, 10) - 0 <= vShimeDay - 0) {
                //締日以前
                return vDate.substring(0, 7);
            } else {
                xDate.setMonth(xDate.getMonth() + 1);
                return xDate.getFullYear() + "/" + ("00" + (xDate.getMonth() + 1)).slice(-2);
            }
        } else {
            if (vDate.substring(8, 10) - 0 <= vShimeDay - 0) {
                //締日以前
                xDate.setMonth(xDate.getMonth() - 1);
                return xDate.getFullYear() + "/" + ("00" + (xDate.getMonth() + 1)).slice(-2);
            } else {
                return vDate.substring(0, 7);
            }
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
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowView03Message(vMessage) {
    $("#view03MessageText").html(aspit.lfToBr(vMessage));
    $("#view03MessageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 */
function asHideView03Message() {
    $("#view03MessageText").empty();
    $("#view03MessageContainer").addClass("display-none");
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowView04Message(vMessage) {
    $("#view04MessageText").html(aspit.lfToBr(vMessage));
    $("#view04MessageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 */
function asHideView04Message() {
    $("#view04MessageText").empty();
    $("#view04MessageContainer").addClass("display-none");
}

/**
 * 店舗名の変更時処理。
 *
 */
function asChangeHeaderTenpoCode() {
    const $headerTenpoCode = $("#headerTenpoCode");
    const $hidHeaderTenpoCode = $("#hidHeaderTenpoCode");
    const $headerBushoCode = $("#headerBushoCode");
    const $hidHeaderBushoCode = $("#hidHeaderBushoCode");
    const $headerEmployeeCode = $("#headerEmployeeCode");
    const $hidHeaderEmployeeCode = $("#hidHeaderEmployeeCode");

    //入力検索条件を検証する
    if (!afValidateMeisaiForm("2")) {
        $headerTenpoCode.val($hidHeaderTenpoCode.val());
        $headerBushoCode.val($hidHeaderBushoCode.val());
        $headerEmployeeCode.val($hidHeaderEmployeeCode.val());
        return;
    }
    isModified_meisaiForm = false;
    $hidHeaderTenpoCode.val($headerTenpoCode.val());
    $hidHeaderBushoCode.val($headerBushoCode.val());
    $hidHeaderEmployeeCode.val($headerEmployeeCode.val());

    const xMergeData = [
        {"name": "changeSelect", "value": "1"}
        ,
        {"name": "changeTenpo", "value": "1"}
        ,
        {"name": "createDateTime", "value": $("#hidCreateDateTime").val()}
        ,
        {"name": "headerTenpoCode", "value": $headerTenpoCode.val()}
        ,
        {"name": "headerBushoCode", "value": $headerBushoCode.val()}
        ,
        {"name": "headerEmployeeCode", "value": $headerEmployeeCode.val()}
        ,
        {"name": "selectedKigyoName", "value": $("#selectedKigyoName").val()}
    ];
    asUpdateDataForPageMove(aspit.getFormData(meisaiForm, null, null), xMergeData);
}

/**
 * 部署名の変更時処理。
 *
 */
function asChangeHeaderBushoCode() {
    const $headerTenpoCode = $("#headerTenpoCode");
    const $hidHeaderTenpoCode = $("#hidHeaderTenpoCode");
    const $headerBushoCode = $("#headerBushoCode");
    const $hidHeaderBushoCode = $("#hidHeaderBushoCode");

    //入力検索条件を検証する
    if (!afValidateMeisaiForm("2")) {
        $headerTenpoCode.val($hidHeaderTenpoCode.val());
        $headerBushoCode.val($hidHeaderBushoCode.val());
        return;
    }
    isModified_meisaiForm = false;
    $hidHeaderTenpoCode.val($headerTenpoCode.val());
    $hidHeaderBushoCode.val($headerBushoCode.val());

    const xMergeData = [
        {"name": "changeSelect", "value": "1"}
        ,
        {"name": "createDateTime", "value": $("#hidCreateDateTime").val()}
        ,
        {"name": "headerTenpoCode", "value": $headerTenpoCode.val()}
        ,
        {"name": "headerBushoCode", "value": $headerBushoCode.val()}
        ,
        {"name": "selectedKigyoName", "value": $("#selectedKigyoName").val()}
        ,
        {"name": "selectedTenpoName", "value": $("#selectedTenpoName").val()}
    ];
    asUpdateDataForPageMove(aspit.getFormData(meisaiForm, null, null), xMergeData);
}

/**
 * 従業員の変更時処理。
 *
 */
function asChangeHeaderEmployeeCode() {
    var $headerTenpoCode = $("#headerTenpoCode");
    var $hidHeaderTenpoCode = $("#hidHeaderTenpoCode");
    var $headerEmployeeCode = $("#headerEmployeeCode");
    var $hidHeaderEmployeeCode = $("#hidHeaderEmployeeCode");

    //入力検索条件を検証する
    if (!afValidateMeisaiForm("2")) {
        $headerTenpoCode.val($hidHeaderTenpoCode.val());
        $headerEmployeeCode.val($hidHeaderEmployeeCode.val());
        return;
    }
    isModified_meisaiForm = false;
    $hidHeaderTenpoCode.val($headerTenpoCode.val());
    $hidHeaderEmployeeCode.val($headerEmployeeCode.val());

    var xMergeData = [
        {"name": "changeSelect", "value": "1"}
        ,
        {"name": "createDateTime", "value": $("#hidCreateDateTime").val()}
        ,
        {"name": "headerTenpoCode", "value": $headerTenpoCode.val()}
        ,
        {"name": "headerEmployeeCode", "value": $headerEmployeeCode.val()}
        ,
        {"name": "selectedKigyoName", "value": $("#selectedKigyoName").val()}
        ,
        {"name": "selectedTenpoName", "value": $("#selectedTenpoName").val()}
    ];
    asUpdateDataForPageMove(aspit.getFormData(meisaiForm, null, null), xMergeData);
}

/**
 * 前のページボタン押下時処理。
 *
 */
function asOnClickPagePrev() {
    //入力検索条件を検証する
    if (!afValidateMeisaiForm("2")) {
        return;
    }
    isModified_meisaiForm = false;

    searchForm.pageNumber.value = parseInt(searchForm.pageNumber.value) - 1;
    const xMergeData = [
        {"name": "pageMove", "value": "1"}
        ,
        {"name": "createDateTime", "value": $("#hidCreateDateTime").val()}
        ,
        {"name": "selectedKigyoName", "value": $("#selectedKigyoName").val()}
        ,
        {"name": "selectedTenpoName", "value": $("#selectedTenpoName").val()}
    ];
    asUpdateDataForPageMove(aspit.getFormData(meisaiForm, null, null), xMergeData);
}

/**
 * 次のページボタン押下時処理。
 *
 */
function asOnClickPageNext() {
    //入力検索条件を検証する
    if (!afValidateMeisaiForm("2")) {
        return;
    }
    isModified_meisaiForm = false;

    searchForm.pageNumber.value = parseInt(searchForm.pageNumber.value) + 1;
    const xMergeData = [
        {"name": "pageMove", "value": "1"}
        ,
        {"name": "createDateTime", "value": $("#hidCreateDateTime").val()}
        ,
        {"name": "selectedKigyoName", "value": $("#selectedKigyoName").val()}
        ,
        {"name": "selectedTenpoName", "value": $("#selectedTenpoName").val()}
    ];
    asUpdateDataForPageMove(aspit.getFormData(meisaiForm, null, null), xMergeData);
}

/**
 * 更新実行処理(ページ遷移時)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vMergeData マージデータ
 */
function asUpdateDataForPageMove(vData, vMergeData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateDataForPageMove"
        , url: URL_UPDATE_FOR_PAGE_MOVE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage !== "") {
                //メッセージ表示
                asShowMainMessage(json.resultMessage);
                //検索条件入力部非表示化
                aspit.toggleSearchBlock(false);
                //明細Divを非表示
                $("#resultContainer").empty().hide();
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            } else {
                asSearchMeisai(aspit.getFormData(searchForm, vMergeData, null));
            }
        }
        , error: function () { // Ajaxエラー時処理
            //メッセージ表示
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
            aspit.toggleSearchBlock(false);
            //明細Divを非表示
            $("#resultContainer").empty().hide();
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
        , complete: function () { // 共通後処理
        }
    });
}
