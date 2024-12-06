/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global pageMoveToTbf050Form: false */
/*global pageMoveToTbf051Form: false */
/*global returnToTbr040Form: false */
/*global returnToTbr041Form: false */
/*global returnToTbr042Form: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global URL_LOAD_VIEW02: false */
/*global URL_INSERT_CHECK_VIEW02: false */
/*global URL_INSERT_VIEW02: false */
/*global URL_UPDATE_CHECK_VIEW02: false */
/*global URL_LOAD_VIEW03: false */
/*global URL_INSERT_VIEW03: false */
/*global URL_UPDATE_CHECK_VIEW03: false */
/*global URL_INSERT_REPORT: false */
/*global INITIALIZE_SEARCH_FLAG: false */
/*global IS_RETURN_TO_THIS: false */
/*global MOVE_FROM: false */

/*global INIT_VALUE_SEARCH_CONDITION: false */
/*global INIT_VALUE_TARGET_YM: false */
/*global INIT_VALUE_TARGET_DATE_FROM: false */
/*global INIT_VALUE_TARGET_DATE_TO: false */
/*global INIT_VALUE_KIGYO_CODE: false */
/*global INIT_VALUE_TENPO_PKEY: false */
/*global INIT_VALUE_BUSHO_PKEY: false */
/*global INIT_VALUE_KANRI_KUBUN_CONDITION: false */
/*global INIT_VALUE_KANRI_KUBUN: false */
/*global INIT_VALUE_KANRI_KUBUN1: false */
/*global INIT_VALUE_KANRI_KUBUN2: false */
/*global INIT_VALUE_KANRI_KUBUN3: false */
/*global INIT_VALUE_DISPLAY_AFFILIATION: false */
/*global INIT_VALUE_EMPLOYEE_KUBUN: false */
/*global INIT_VALUE_EMPLOYEE_CODE: false */
/*global INIT_VALUE_DAKOKU_DIFFERENCE: false */
/*global INIT_VALUE_DAKOKU_DIFFERENCE_DISPLAY: false */
/*global INIT_VALUE_INCLUDE_AUTO_CREATION: false */
/*global INIT_VALUE_MEISAI_DAKOKU_DISPLAY: false */
/*global INIT_VALUE_DAKOKU_DATA_DISPLAY: false */
/*global INIT_VALUE_ZERO_DISPLAY: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} isTenpo
 * @property {Object} fcmode
 * @property {Object} searchCondition
 * @property {Object} kanriKubunCondition
 * @property {Object} dakokuDifferenceDisplay
 * @property {Object} meisaiDakokuDisplay
 * @property {Object} dakokuDateDisplay
 * @property {Object} displayAffiliation
 * @property {Object} includeAutoCreation
 * @property {Object} zeroDisplay
 * @property {Object} shoriId
 * @property {Object} view03Close
 * @property {Object} view03First
 * @property {Object} pageNumber
 * @property {Object} pageLimit
 */

/**
 * 明細フォームの要素定義
 *
 * @typedef {Object} meisaiForm
 * @property {Object} hidSearchCondition
 * @property {Object} hidTargetDate
 * @property {Object} headerKigyoCode
 * @property {Object} headerTenpoPkey
 * @property {Object} headerBushoPkey
 * @property {Object} headerEmployeeCode
 * @property {Object} hidTenpoPkey
 * @property {Object} hidEmployeeCode
 * @property {Object} pageNumber
 * @property {Object} hidMeisaiDakokuDisplay
 * @property {Object} searchTargetDateFrom
 * @property {Object} searchTargetDateTo
 * @property {Object} searchTargetYm
 * @property {Object} searchEmployeeKubun
 */

/**
 * ダウンロードファイルフォームの要素定義
 *
 * @typedef {Object} downloadFileForm
 * @property {Object} fileName
 * @property {Object} isFileServer
 */

/**
 * 勤怠入力遷移用フォームの要素定義
 *
 * @typedef {Object} pageMoveToTbf050Form
 * @property {Object} hidSearchCondition
 * @property {Object} hidTargetDate
 * @property {Object} headerKigyoCode
 * @property {Object} headerTenpoPkey
 * @property {Object} headerBushoPkey
 * @property {Object} headerEmployeeCode
 * @property {Object} hidMeisaiDakokuDisplay
 */

/**
 * 勤怠入力(ｼﾞｰ)遷移用フォームの要素定義
 *
 * @typedef {Object} pageMoveToTbf051Form
 * @property {Object} hidSearchCondition
 * @property {Object} hidTargetDate
 * @property {Object} headerKigyoCode
 * @property {Object} headerTenpoPkey
 * @property {Object} headerBushoPkey
 * @property {Object} headerEmployeeCode
 * @property {Object} hidMeisaiDakokuDisplay
 */

/**
 * 勤怠一覧表遷移用フォームの要素定義
 *
 * @typedef {Object} pageMoveToTbr250Form
 * @property {Object} searchCriteria
 * @property {Object} targetDateFrom
 * @property {Object} targetDateTo
 * @property {Object} targetGetsudo
 * @property {Object} kigyo
 * @property {Object} tenpo
 * @property {Object} employeeKubun
 * @property {Object} employeeCode
 */

/**
 * 「勤怠一覧表」画面用JavaScriptファイル
 *
 * @version Rev 18.5.9   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 * @version Rev 19.1.8   No.17_089 勤怠大改修PJ_3次 打刻差異(抽出条件)追加 by 岩武
 * @version Rev 19.10.21 No.19_015 サーバーOSバージョンアップ(2019) (従業員アイコンが一部条件時に動作しない不具合修正) by 藤本
 * @version Rev 20.1.30  No.19_017 警告機能追加(s-939、s-1006)  警告者一覧への遷移と戻り処理追加 by 力久
 * @version Rev 24.11.22 V2A9-454  勤怠申請時の通知・表示機能追加（s-1205） by 堺
 */

//DateObj
var dateTargetDateFrom;
var dateTargetDateTo;
//編集フラグ
var isSoftwareKeyboard = false;
//セレクトボックス用のDeferredインタフェース
var dfd_kigyoCode;
var dfd_tenpoPkey;
var dfd_bushoPkey;
var dfd_kanriKubun;
var dfd_kanriKubun1;
var dfd_kanriKubun2;
var dfd_kanriKubun3;

var defaultKigyoCode = "0"; //企業CD選択値格納用(初期値とリセット時で中身変更)
var defaultTenpoCode = "0"; //店舗CD選択値格納用(初期値とリセット時で中身変更)
var defaultBushoCode = "0"; //部署CD選択値格納用(初期値とリセット時で中身変更)
var defaultKanriCode = ["0", "0", "0", "0"]; //管理区分選択値格納用(初期値とリセット時で中身変更)
var useInitValue = true; //True：選択値として遷移時の値を使用 False：選択値として"0"を使用

//定数
//出力タイプ
var OUTPUT_TYPE_HISTORY = "1"; //出力履歴
var OUTPUT_TYPE_PREVIEW = "2"; //プレビュー

//出力対象
var OUTPUT_ALL = "1";       //全データ出力
var OUTPUT_SELECTED = "2"; //選択データ出力
var OUTPUT_CURRENT = "3";  //データ出力

//処理区分
var OUTPUT_MEISAI = "1"; //明細出力
var OUTPUT_REPORT = "2"; //帳票出力

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 18.5.9   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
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
            case "commandOutputLog":
                //出力履歴（コマンドリスト）
                asOnClickOutputLog(OUTPUT_TYPE_HISTORY);
                break;
            case "commandPreview":
                //プレビュー（コマンドリスト）
                asOnClickOutputLog(OUTPUT_TYPE_PREVIEW);
                break;
            case "commandPdfConfig":
                //帳票設定（コマンドリスト）
                aspit.openConfigurePdfLayer();
                break;
            case "commandBack":
                //戻る（コマンドリスト）
                switch (MOVE_FROM) {
                    case "pageMoveTBR040":
                        switch ($(searchForm.fcmode).val()) {
                            case "0":
                                returnToTbr040Form.submit();
                                break;
                            case "1":
                                returnToTbr041Form.submit();
                                break;
                            case "2":
                                returnToTbr042Form.submit();
                                break;
                        }
                        break;
                    default:
                        //勤怠集計表以外から遷移時の戻る押下時
                        backToPrePageForm.submit();
                        break;
                }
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
            case "img_targetDateFrom_calender":
                //対象期間(From)（抽出条件コンテンツ・カレンダー）
                dateTargetDateFrom.openCalendar();
                break;
            case "img_targetDateTo_calender":
                //対象期間(To)（抽出条件コンテンツ・カレンダー）
                dateTargetDateTo.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClickSearchExecute();
                break;
            case "pagePrev":
                //前のページ（明細部）
                asOnClickPagePrev();
                break;
            case "pageNext":
                //次のページ（明細部）
                asOnClickPageNext();
                break;
            case "outputAll":
                //全データ出力（明細部）
                asOnClickOutputReport(OUTPUT_ALL);
                break;
            case "outputSelected":
                //選択データ出力（明細部）
                asOnClickOutputReport(OUTPUT_SELECTED);
                break;
            case "outputCurrent":
                //データ出力（明細部）
                asOnClickOutputReport(OUTPUT_CURRENT);
                break;
            case "linkToTBR250":
                asMoveProgram($("#pageMoveToTbr250Form"));
                break;
            default:
                if ($(this).hasClass("command-pdf")) {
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

    //Deferredの初期値を設定
    var $kigyoCode = $("#kigyoCode");
    var $tenpoPkey = $("#tenpoPkey");
    var $bushoPkey = $("#bushoPkey");
    //店舗セレクト用
    var tenpoCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyoCode.is("select")) {
            kigyoCode = $kigyoCode.val();
        }
        if (useInitValue) {
            defaultTenpoCode = INIT_VALUE_TENPO_PKEY.split(",");
        } else {
            defaultTenpoCode = "0";
        }
        return {
            "kigyoCode": kigyoCode,
            "defaultValue": defaultTenpoCode
        };
    };
    dfd_tenpoPkey = aspit.createSelectboxDeferred("tenpo", "#tenpoPkey", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての店舗"
    }]);
    //部署セレクトDeferred作成
    asCreateBushoList();
    //管理区分セレクト用
    var kanriKubunCriteriaFactoryAll = function(vMode){
        return function(){
            var kigyoCode = 0;
            if ($kigyoCode.is("select")) {
                kigyoCode = $kigyoCode.val();
            }
            if (useInitValue) {
                switch(vMode){
                    case 0:
                        defaultKanriCode[vMode] = INIT_VALUE_KANRI_KUBUN.split(",");
                        break;
                    case 1:
                        defaultKanriCode[vMode] = INIT_VALUE_KANRI_KUBUN1;
                        break;
                    case 2:
                        defaultKanriCode[vMode] = INIT_VALUE_KANRI_KUBUN2;
                        break;
                    case 3:
                        defaultKanriCode[vMode] = INIT_VALUE_KANRI_KUBUN3;
                        break;
                }
            }else{
                defaultKanriCode[vMode] = "0";
            }

            return {
                "kigyoCode": kigyoCode,
                "pkey": 1,
                "defaultValue": defaultKanriCode[vMode]
            };
        };
    };
    var kanriKubunCriteriaFactory0 = kanriKubunCriteriaFactoryAll(0);
    var kanriKubunCriteriaFactory1 = kanriKubunCriteriaFactoryAll(1);
    var kanriKubunCriteriaFactory2 = kanriKubunCriteriaFactoryAll(2);
    var kanriKubunCriteriaFactory3 = kanriKubunCriteriaFactoryAll(3);
    dfd_kanriKubun = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun", "pkey", "name", kanriKubunCriteriaFactory0, "0", false, [{
        value: "0",
        text: "全ての管理区分"
    }]);
    dfd_kanriKubun1 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun1", "pkey", "name", kanriKubunCriteriaFactory1, "0", false, [{
        value: "0",
        text: "全ての管理区分"
    }]);
    dfd_kanriKubun2 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun2", "pkey", "name", kanriKubunCriteriaFactory2, "0", false, [{
        value: "0",
        text: "全ての管理区分"
    }]);
    dfd_kanriKubun3 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun3", "pkey", "name", kanriKubunCriteriaFactory3, "0", false, [{
        value: "0",
        text: "全ての管理区分"
    }]);
    //企業セレクト用
    if ($kigyoCode.length) {
        var kigyoCriteriaFactory = function () {
            if (useInitValue) {
                defaultKigyoCode = INIT_VALUE_KIGYO_CODE;
            } else {
                defaultKigyoCode = "0";
            }
            return {
                "defaultValue": defaultKigyoCode
            };
        };
        dfd_kigyoCode = aspit.createSelectboxDeferred("kigyo", "#kigyoCode", "code", "name", kigyoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての企業"
        }]);

        //検索フォーム：企業セレクトの変更イベント
        $(document).on("change", "#kigyoCode", function () {
            return jQuery.when(dfd_tenpoPkey().then(function () {
                $("#tenpoPkey").change();
            }), dfd_kanriKubun(), dfd_kanriKubun1(), dfd_kanriKubun2(), dfd_kanriKubun3());
        });
    }

    /*--------------------
     * 検索レイヤ表示用
     */
    if (!$(searchForm.isTenpo).val()) {
        aspit.apiSearch["tenpo"] = new AspitSearchTenpo();
    }
    //店舗検索レイヤ表示
    $(document).on("click", "#tenpoSearch", function () {
        aspit.openSearchLayer(1, "tenpo", "#tenpoPkey", "pkey", "name", tenpoCriteriaFactory);
    });
    //従業員検索レイヤ表示
    aspit.addTextSearchLayer("employee", "#employeeSearch", 1, "#employeeCode", "#employeeName", function () {
        var kigyoCode = 0;
        if ($kigyoCode.is("select")) {
            kigyoCode = $kigyoCode.val() - 0;
            if (kigyoCode === 0) {
                //企業CDは必須選択
                alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "企業"));
                return false;
            }
        }
        var tenpoCode = 0;
        if ($tenpoPkey.is("select")) {
            tenpoCode = $tenpoPkey.val() - 0;
        }
        return {
            "kigyoCode": kigyoCode,
            "tenpoPkey": tenpoCode,
            "bushoCode": $bushoPkey.val()[0].substr(8, 4) - 0
        };
    });

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：検索条件
    $(document).on("change", "#searchForm input[name=searchCondition]", asChangeSearchCondition);
    //検索フォーム：対象期間・From～To
    $(document).on("change", "#targetDateFrom_Y, #targetDateFrom_M, #targetDateFrom_D", dateTargetDateFrom.setWeekName);
    $(document).on("change", "#targetDateTo_Y, #targetDateTo_M, #targetDateTo_D", dateTargetDateTo.setWeekName);
    //検索フォーム：管理区分条件
    $(document).on("change", "#searchForm input[name=kanriKubunCondition]", asChangeKanriKubunCondition);
    //検索フォーム：打刻差異表示
    $(document).on("change", "#searchForm input[name=dakokuDifferenceDisplay]", asChangeDakokuDifferenceDisplay);
    //検索フォーム：明細打刻表示
    $(document).on("change", "#searchForm input[name=meisaiDakokuDisplay]", asChangeMeisaiDakokuDisplay);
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
    //検索フォーム：店舗名
    $(document).on("change", "#tenpoPkey", function () {
        dfd_bushoPkey();
    });

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：店舗名変更<select>の変更イベント
    $(document).on("change", "#headerTenpoPkey", function () {
        asChangeHeaderTenpoPkey();
    });
    //明細部：部署名変更<select>の変更イベント
    $(document).on("change", "#headerBushoPkey", function () {
        asChangeHeaderBushoPkey();
    });
    //明細部：従業員変更<select>の変更イベント
    $(document).on("change", "#headerEmployeeCode", function () {
        asChangeHeaderEmployeeCode();
    });
    //明細部：勤怠入力リンク
    $(document).on("click", "#linkToTBF050", function () {
        if ($(searchForm.fcmode).val() === "0") {
            $(pageMoveToTbf050Form.hidSearchCondition).val($(meisaiForm.hidSearchCondition).val());
            $(pageMoveToTbf050Form.hidTargetDate).val($(meisaiForm.hidTargetDate).val());
            $(pageMoveToTbf050Form.headerKigyoCode).val($(meisaiForm.headerKigyoCode).val());
            if ($(meisaiForm.headerTenpoPkey).length) {
                $(pageMoveToTbf050Form.headerTenpoPkey).val($(meisaiForm.headerTenpoPkey).val());
            } else {
                $(pageMoveToTbf050Form.headerTenpoPkey).val($(meisaiForm.hidTenpoPkey).val());
            }
            $(pageMoveToTbf050Form.headerBushoPkey).val($(meisaiForm.headerBushoPkey).val());
            if ($(meisaiForm.headerEmployeeCode).length) {
                $(pageMoveToTbf050Form.headerEmployeeCode).val($(meisaiForm.headerEmployeeCode).val());
            } else {
                $(pageMoveToTbf050Form.headerEmployeeCode).val($(meisaiForm.hidEmployeeCode).val());
            }
            $(pageMoveToTbf050Form.hidMeisaiDakokuDisplay).val($(meisaiForm.hidMeisaiDakokuDisplay).val());
            pageMoveToTbf050Form.submit();
        } else {
            $(pageMoveToTbf051Form.hidSearchCondition).val($(meisaiForm.hidSearchCondition).val());
            $(pageMoveToTbf051Form.hidTargetDate).val($(meisaiForm.hidTargetDate).val());
            $(pageMoveToTbf051Form.headerKigyoCode).val($(meisaiForm.headerKigyoCode).val());
            if ($(meisaiForm.headerTenpoPkey).length) {
                $(pageMoveToTbf051Form.headerTenpoPkey).val($(meisaiForm.headerTenpoPkey).val());
            } else {
                $(pageMoveToTbf051Form.headerTenpoPkey).val($(meisaiForm.hidTenpoPkey).val());
            }
            $(pageMoveToTbf051Form.headerBushoPkey).val($(meisaiForm.headerBushoPkey).val());
            if ($(meisaiForm.headerEmployeeCode).length) {
                $(pageMoveToTbf051Form.headerEmployeeCode).val($(meisaiForm.headerEmployeeCode).val());
            } else {
                $(pageMoveToTbf051Form.headerEmployeeCode).val($(meisaiForm.hidEmployeeCode).val());
            }
            $(pageMoveToTbf051Form.hidMeisaiDakokuDisplay).val($(meisaiForm.hidMeisaiDakokuDisplay).val());
            pageMoveToTbf051Form.submit();
        }
    });
    //明細部：全項目表示ボタン
    $(document).on("click", "#displayAll", function () {
        asAllDisplay();
    });
    //明細部：非表示ボタン(勤怠)
    $(document).on("click", ".noDisplayKintai-button", function () {
        asToggleMeisaiKintai(this.id, false);
    });
    //明細部：非表示ボタン(応援入)
    $(document).on("click", ".noDisplayOuenIn-button", function () {
        asToggleMeisaiOuenIn(this.id, false);
    });
    //明細部：非表示ボタン(応援出)
    $(document).on("click", ".noDisplayOuenOut-button", function () {
        asToggleMeisaiOuenOut(this.id, false);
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
 * @version Rev 18.5.9   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }

    //クッキー値の適用(検索条件、打刻時刻年月日表示、実績「0」表示)
    $(searchForm.searchCondition).val([aspit.loadCookie("searchCondition", "0")]);
    $(searchForm.dakokuDateDisplay).val([aspit.loadCookie("dakokuDateDisplay", "0")]);
    $(searchForm.zeroDisplay).val([aspit.loadCookie("zeroDisplay", "1")]);

    if (INITIALIZE_SEARCH_FLAG && (!vResetFlg || !IS_RETURN_TO_THIS)) {
        //遷移時の初期表示時または遷移時のリセット時
        var $targetDateFrom_Y = $("#targetDateFrom_Y");
        var $targetDateFrom_M = $("#targetDateFrom_M");
        var $targetDateFrom_D = $("#targetDateFrom_D");
        var $targetDateTo_Y = $("#targetDateTo_Y");
        var $targetDateTo_M = $("#targetDateTo_M");
        var $targetDateTo_D = $("#targetDateTo_D");
        var $targetYm_Y = $("#targetYm_Y");
        var $targetYm_M = $("#targetYm_M");

        switch (MOVE_FROM) {
            case "pageMoveTBR040": //勤怠集計表から遷移
                //勤怠集計表から受け取った検索条件をセットする
                //検索条件、対象期間
                if (INIT_VALUE_SEARCH_CONDITION === "0") {
                    //月度の場合は従業員別(月度)検索
                    $(searchForm.searchCondition).val(["1"]);
                    asChangeSearchCondition();
                    $targetYm_Y.val(INIT_VALUE_TARGET_YM.substring(0, 4));
                    $targetYm_M.val(INIT_VALUE_TARGET_YM.substring(5, 7));
                } else {
                    //日付範囲指定の場合は従業員別(範囲指定)検索
                    $(searchForm.searchCondition).val(["2"]);
                    asChangeSearchCondition();
                    $targetDateFrom_Y.val(INIT_VALUE_TARGET_DATE_FROM.substring(0, 4));
                    $targetDateFrom_M.val(INIT_VALUE_TARGET_DATE_FROM.substring(5, 7));
                    $targetDateFrom_D.val(INIT_VALUE_TARGET_DATE_FROM.substring(8, 10));
                    $targetDateTo_Y.val(INIT_VALUE_TARGET_DATE_TO.substring(0, 4));
                    $targetDateTo_M.val(INIT_VALUE_TARGET_DATE_TO.substring(5, 7));
                    $targetDateTo_D.val(INIT_VALUE_TARGET_DATE_TO.substring(8, 10));
                    dateTargetDateFrom.setWeekName();
                    dateTargetDateTo.setWeekName();
                }
                break;
            default:
                //戻る遷移 または 勤怠集計表以外から遷移時
                //画面遷移前の検索条件をセットする
                //検索条件
                $(searchForm.searchCondition).val([INIT_VALUE_SEARCH_CONDITION]);
                asChangeSearchCondition();

                //対象期間
                switch ($(searchForm.searchCondition).filter(":checked").val()) {
                    case "0": //日付指定
                        $targetDateFrom_Y.val(INIT_VALUE_TARGET_DATE_FROM.substring(0, 4));
                        $targetDateFrom_M.val(INIT_VALUE_TARGET_DATE_FROM.substring(5, 7));
                        $targetDateFrom_D.val(INIT_VALUE_TARGET_DATE_FROM.substring(8, 10));
                        dateTargetDateFrom.setWeekName();
                        break;
                    case "1": //従業員別(月度)
                        $targetYm_Y.val(INIT_VALUE_TARGET_YM.substring(0, 4));
                        $targetYm_M.val(INIT_VALUE_TARGET_YM.substring(5, 7));
                        break;
                    case "2": //従業員別(範囲指定)
                    case "3": //警告者
                        $targetDateFrom_Y.val(INIT_VALUE_TARGET_DATE_FROM.substring(0, 4));
                        $targetDateFrom_M.val(INIT_VALUE_TARGET_DATE_FROM.substring(5, 7));
                        $targetDateFrom_D.val(INIT_VALUE_TARGET_DATE_FROM.substring(8, 10));
                        $targetDateTo_Y.val(INIT_VALUE_TARGET_DATE_TO.substring(0, 4));
                        $targetDateTo_M.val(INIT_VALUE_TARGET_DATE_TO.substring(5, 7));
                        $targetDateTo_D.val(INIT_VALUE_TARGET_DATE_TO.substring(8, 10));
                        dateTargetDateFrom.setWeekName();
                        dateTargetDateTo.setWeekName();
                        break;
                }
                //管理区分ラジオボタン
                $(searchForm.kanriKubunCondition).val([INIT_VALUE_KANRI_KUBUN_CONDITION]);
                //従業員区分
                $(searchForm.employeeKubun).val([INIT_VALUE_EMPLOYEE_KUBUN]);
                //表示所属
                $(searchForm.displayAffiliation).val([INIT_VALUE_DISPLAY_AFFILIATION]);
                //従業員コード
                $(searchForm.employeeCode).val(INIT_VALUE_EMPLOYEE_CODE);
                //絞込条件
                $(searchForm.dakokuDifference).val([INIT_VALUE_DAKOKU_DIFFERENCE]);
                //打刻差異表示
                $(searchForm.dakokuDifferenceDisplay).val([INIT_VALUE_DAKOKU_DIFFERENCE_DISPLAY]);
                $(searchForm.includeAutoCreation).prop("checked", (INIT_VALUE_INCLUDE_AUTO_CREATION === "1"));
                //打刻実績表示
                $(searchForm.meisaiDakokuDisplay).val([INIT_VALUE_MEISAI_DAKOKU_DISPLAY]);
                //打刻時刻年月日表示
                $(searchForm.dakokuDateDisplay).val([INIT_VALUE_DAKOKU_DATA_DISPLAY]);
                //実績「０」表示
                $(searchForm.zeroDisplay).val([INIT_VALUE_ZERO_DISPLAY]);

                break;
        }
    }else{
        //通常初期表示時
        asChangeSearchCondition(); //値がデフォルト値で再セットされてしまうため、遷移時などでは不要
    }

    //表示制御
    asToggleSearchBlock(true);
    asChangeKanriKubunCondition();
    asChangeDakokuDifferenceDisplay();
    asChangeMeisaiDakokuDisplay();
    dateTargetDateFrom.setWeekName();
    dateTargetDateTo.setWeekName();
    $("#employeeName").empty();

    useInitValue = (!vResetFlg || !IS_RETURN_TO_THIS); //セレクトボックスの初期値使用フラグ設定
    //セレクトボックス全部クリア
    $("#kigyoCode, #tenpoPkey, #kanriKubun, #kanriKubun1, #kanriKubun2, #kanriKubun3").empty();
    //セレクトボックス初期化処理
    //メモ：サンプルコード「https://cosmicb-2s.backlog.com/alias/wiki/242437」のように修正したいが、検証時間の都合上見送る. 2020/02/05 時点
    if (dfd_kigyoCode) {
        //企業初期化
        //->店舗初期化
        //->処理待ち画像非表示化
        dfd_kigyoCode()
            .then(function () {
                return jQuery.when(dfd_tenpoPkey().then(function () {
                    return jQuery.when(dfd_bushoPkey());
                }), dfd_kanriKubun(), dfd_kanriKubun1(), dfd_kanriKubun2(), dfd_kanriKubun3());
            })
            .fail(function () {
                asShowCriticalErrorMessage(CODE_DB_ERROR);
            })
            .always(function () {
                if (INITIALIZE_SEARCH_FLAG && !vResetFlg) {
                    //初期検索処理
                    asOnClickSearchExecute();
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
                    return jQuery.when(dfd_bushoPkey().then(function () {
                    }), dfd_kanriKubun(), dfd_kanriKubun1(), dfd_kanriKubun2(), dfd_kanriKubun3());
                })
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                })
                .always(function () {
                    if (INITIALIZE_SEARCH_FLAG && !vResetFlg) {
                        //初期検索処理
                        asOnClickSearchExecute();
                    } else {
                        aspit.closeLoadingWait();
                    }
                });
        } else {
            dfd_bushoPkey()
                .then(function () {
                    return jQuery.when(dfd_kanriKubun(), dfd_kanriKubun1(), dfd_kanriKubun2(), dfd_kanriKubun3());
                })
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                })
                .always(function () {
                    if (INITIALIZE_SEARCH_FLAG && !vResetFlg) {
                        //初期検索処理
                        asOnClickSearchExecute();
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
 * @version Rev 18.5.9   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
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
 * @version Rev 18.5.9   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    if (isSoftwareKeyboard) {
        isSoftwareKeyboard = false;
    } else {
        //出力履歴を閉じる(再表示させない)ための制御
        $(searchForm.view03Close).val("1");
    }
    return true;
}

//----- 以下、画面固有関数

/**
 * 部署セレクト作成処理。
 *
 * @version Rev 18.9.11  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asCreateBushoList() {
    //Deferredの初期値を設定
    var $kigyoCode = $("#kigyoCode");
    var $tenpoPkey = $("#tenpoPkey");
    var $hidTenpoPkey = $("#hidTenpoPkey");
    if (!$(searchForm.isTenpo).val()) {
        var bushoCriteriaFactory = function () {
            var kigyoCode = 0;
            if ($kigyoCode.is("select")) {
                kigyoCode = $kigyoCode.val();
            }
            if (useInitValue) {
                defaultBushoCode = INIT_VALUE_BUSHO_PKEY.split(",");
            } else {
                defaultBushoCode = "0";
            }
            return {
                "kigyoCode": kigyoCode,
                "tenpoPKey": $tenpoPkey.val().toString(),
                "defaultValue": defaultBushoCode
            };
        };
        dfd_bushoPkey = aspit.createSelectboxDeferred("busho", "#bushoPkey", "pkey", "name", bushoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての部署"
        }]);
    } else {
        var bushoCriteriaFactoryIsTenpo = function () {
            if (useInitValue) {
                defaultBushoCode = INIT_VALUE_BUSHO_PKEY.split(",");
            } else {
                defaultBushoCode = "0";
            }
            return {
                "kigyoCode": 0,
                "tenpoPKey": $hidTenpoPkey.val(),
                "defaultValue": defaultBushoCode
            };
        };
        dfd_bushoPkey = aspit.createSelectboxDeferred("busho", "#bushoPkey", "pkey", "name", bushoCriteriaFactoryIsTenpo, "0", false, [{
            value: "0",
            text: "全ての部署"
        }]);
    }
}

/**
 * 検索実行ボタン押下時処理。
 *
 * @version Rev 18.5.9   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asOnClickSearchExecute() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidateSearchForm()) {
        aspit.closeLoadingWait(); //画面遷移かつエラー時にwait画面が消えない対策用
        return;
    }

    //クッキー値保存(検索条件、打刻時刻年月日表示、実績「0」表示)
    aspit.saveCookie("searchCondition", $(searchForm.searchCondition).filter(":checked").val());
    aspit.saveCookie("dakokuDateDisplay", $(searchForm.dakokuDateDisplay).filter(":checked").val());
    aspit.saveCookie("zeroDisplay", $(searchForm.zeroDisplay).filter(":checked").val());

    //履歴ログに登録する検索条件をセット
    asSetCriteriaForHistoryLog();

    var xMergeData = [
        {"name": "programId", "value": "tbr020"}
    ];

    //従業員名の表示クリア
    $("#employeeName").empty();

    //処理前チェック
    $("#retryCount").val("0");
    $("#hidCreateDateTime").val("");
    searchForm.pageNumber.value = 1;
    asInsertCheckView02(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.5.9   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function afValidateSearchForm() {
    var $targetDateFrom_Y = $("#targetDateFrom_Y");
    var $targetDateFrom_M = $("#targetDateFrom_M");
    var $targetDateFrom_D = $("#targetDateFrom_D");
    var $targetDateTo_Y = $("#targetDateTo_Y");
    var $targetDateTo_M = $("#targetDateTo_M");
    var $targetDateTo_D = $("#targetDateTo_D");
    var $kigyoCode = $("#kigyoCode");
    var $employeeCode = $("#employeeCode");
    var $employeeName = $("#employeeName");
    var $tenpoPkey = $("#tenpoPkey");
    var $bushoPkey = $("#bushoPkey");
    var $kanriKubun = $("#kanriKubun");

    // 対象期間：妥当性チェック・大小チェック・範囲チェック
    switch ($(searchForm.searchCondition).filter(":checked").val()) {
        case "0": //日付指定
            if (!aspit.validateDateByPrefix("targetDateFrom", "対象期間")) {
                return false;
            }
            break;
        case "2": //従業員別(範囲指定)
        case "3": //警告者
            if (!aspit.validateDateByPrefix("targetDateFrom", "対象期間(開始)")) {
                return false;
            }
            if (!aspit.validateDateByPrefix("targetDateTo", "対象期間(終了)")) {
                return false;
            }
            if (!aspit.validateCompareDateByPrefix("targetDateFrom", "targetDateTo", "対象期間")) {
                return false;
            }
            var xDateF = new Date($targetDateFrom_Y.val() + "/" + $targetDateFrom_M.val() + "/" + $targetDateFrom_D.val());
            var xDateT = new Date($targetDateTo_Y.val() + "/" + $targetDateTo_M.val() + "/" + $targetDateTo_D.val());
            xDateF.setMonth(xDateF.getMonth() + 1);
            xDateF.setDate(xDateF.getDate() - 1);
            if (xDateF < xDateT) {
                alert("設定可能な日付の範囲を超えています。");
                aspit.setFocus($targetDateFrom_Y);
                return false;
            }
            break;
    }

    //従業員：数値チェック・桁数チェック
    if ($employeeCode.val() === "") {
        $employeeName.empty();
    } else {
        if ($kigyoCode.length) {
            if ($kigyoCode.val() === "0") {
                alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "従業員指定時は企業"));
                aspit.setFocus($kigyoCode);
                return false;
            }
        }
    }

    if (!aspit.validateNumericCode1($employeeCode, "従業員コード", 8)) {
        return false;
    }

    //店舗選択必須チェック
    if (!$(searchForm.isTenpo).val()) {
        if ($tenpoPkey.val() === null) {
            alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "店舗"));
            aspit.setFocus($tenpoPkey);
            return false;
        }
    }

    //部署選択必須チェック
    if ($bushoPkey.val() === null) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "部署"));
        aspit.setFocus($bushoPkey);
        return false;
    }

    //管理区分選択必須チェック
    if ($(searchForm.kanriKubunCondition).filter(":checked").val() === "0") {
        if ($kanriKubun.val() === null) {
            alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "管理区分"));
            aspit.setFocus($kanriKubun);
            return false;
        }
    }

    //チェックOK
    return true;
}

/**
 * 処理前チェック処理(VIEW02)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.7.27  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asInsertCheckView02(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#commandPreview, #commandOutputLog").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asInsertCheckView02"
        , url: URL_INSERT_CHECK_VIEW02
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage !== "") {
                asShowMainMessage(json.resultMessage);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            } else {
                asInsertDataView02(vData);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
        , complete: function () { // 共通後処理
        }
    });
}

/**
 * 登録実行処理(VIEW02)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.7.27  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asInsertDataView02(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asInsertDataView02"
        , url: URL_INSERT_VIEW02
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
                asShowMainMessage(json.resultMessage);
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
                $("#hidCreateDateTime").val(json.createDateTime);
                window.setTimeout(function () {
                    asUpdateCheckView02(aspit.getFormData(searchForm, xMergeData, null), OUTPUT_MEISAI);
                }, 1000);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
        , complete: function () { // 共通後処理
        }
    });
}

/**
 * 処理ステータス更新チェック処理(VIEW02)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vKbn 処理区分(1:明細出力、2:帳票出力)
 * @version Rev 18.7.27  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asUpdateCheckView02(vData, vKbn) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateCheckView02"
        , url: URL_UPDATE_CHECK_VIEW02
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {string} exeStatusFlag
             * @property {string} fileName
             */
            if (json.exeStatusFlag === "success") {
                if (vKbn === OUTPUT_MEISAI) {
                    asSearchMeisai(vData);
                } else {
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    //コマンドボタンを表示
                    $("#commandPreview, #commandOutputLog").removeClass("display-none");
                    if ($("#hidIsEdge").val() === "true") {
                        //PDFＤＬ
                        asDownloadFile(json.fileName);
                    } else {
                        //PDF表示
                        asPreviewPdf(json.fileName);
                    }
                }
            } else if (json.exeStatusFlag === "process") {
                setTimeout(function () {
                    asUpdateCheckView02(vData, vKbn);
                }, 5000);
            } else if (json.exeStatusFlag === "retry") {
                //バッチ起動チェックエラー（1秒後リトライ）
                var objRetryCount = $("#retryCount");
                var numRetryCount = parseInt(objRetryCount.val()) + 1;
                objRetryCount.val(numRetryCount);
                if (objRetryCount.val() >= 3) {
                    asShowMainMessage(json.resultMessage);
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                } else {
                    setTimeout(function () {
                        asUpdateCheckView02(vData, vKbn);
                    }, 1000);
                }
            } else {
                asShowMainMessage(json.resultMessage);
                //検索条件入力部非表示化
                aspit.toggleSearchBlock(false);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
                //コマンドボタンを表示
                $("#commandPreview, #commandOutputLog").removeClass("display-none");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
        , complete: function () { // 共通後処理
        }
    });
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.5.9   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asSearchMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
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
 * @version Rev 18.5.9   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asSearchMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Div・コマンドボタンを表示
            $("#resultContainer").show();
            $("#commandPreview, #commandOutputLog").removeClass("display-none");

            //ヘッダ店舗名(select)をセット
            var $headerTenpoPkey = $("#headerTenpoPkey");
            if ($headerTenpoPkey.length) {
                $headerTenpoPkey.val($("#hidSelectedTenpoPkey").val());
            }

            //ヘッダ部署名(select)をセット
            var $headerBushoPkey = $("#headerBushoPkey");
            if ($headerBushoPkey.length) {
                $headerBushoPkey.val($("#hidSelectedBushoPkey").val());
            }

            //ヘッダ従業員(select)をセット
            var $headerEmployeeCode = $("#headerEmployeeCode");
            if ($headerEmployeeCode.length) {
                $headerEmployeeCode.val($("#hidSelectedEmployeeCode").val());
            }

            //非表示項目の適用(設定をクッキーから取得)
            //勤怠
            for (var xIdx0 = 0; xIdx0 <= 11; xIdx0++) {
                if (xIdx0 === 4) {
                    //単価1～4時間
                    for (var xIdx1 = 0; xIdx1 <= 4; xIdx1++) {
                        if (aspit.loadCookie("colKintai-4-" + xIdx1, "1") === "0") {
                            $(".colKintai-4-" + xIdx1).toggle();
                        }
                    }
                } else {
                    if (aspit.loadCookie("colKintai-" + xIdx0, "1") === "0") {
                        $(".colKintai-" + xIdx0).toggle();
                    }
                }
            }
            //応援入
            for (var xIdx2 = 0; xIdx2 <= 7; xIdx2++) {
                if (xIdx2 === 4) {
                    //単価1～4時間
                    for (var xIdx3 = 0; xIdx3 <= 4; xIdx3++) {
                        if (aspit.loadCookie("colOuenIn-4-" + xIdx3, "1") === "0") {
                            $(".colOuenIn-4-" + xIdx3).toggle();
                        }
                    }
                } else {
                    if (aspit.loadCookie("colOuenIn-" + xIdx2, "1") === "0") {
                        $(".colOuenIn-" + xIdx2).toggle();
                    }
                }
            }
            //応援出
            for (var xIdx4 = 0; xIdx4 <= 7; xIdx4++) {
                if (xIdx4 === 4) {
                    //単価1～4時間
                    for (var xIdx5 = 0; xIdx5 <= 4; xIdx5++) {
                        if (aspit.loadCookie("colOuenOut-4-" + xIdx5, "1") === "0") {
                            $(".colOuenOut-4-" + xIdx5).toggle();
                        }
                    }
                } else {
                    if (aspit.loadCookie("colOuenOut-" + xIdx4, "1") === "0") {
                        $(".colOuenOut-" + xIdx4).toggle();
                    }
                }
            }

            //データ出力ボタンの表示制御
            if ($headerTenpoPkey.length || $headerBushoPkey.length || $headerEmployeeCode.length) {
                $("#outputAll, #outputSelected").removeClass("display-none");
                $("#outputCurrent").addClass("display-none");
            } else {
                $("#outputAll, #outputSelected").addClass("display-none");
                $("#outputCurrent").removeClass("display-none");
            }

            searchForm.pageNumber.value = meisaiForm.pageNumber.value;

            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default:
            break;
    }
}

/**
 * asSearchMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.5.9   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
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
 * @version Rev 18.5.9   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asSearchMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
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
        aspit.toggleSearchBlock(vFlg);
    }
}

/**
 * 出力履歴、プレビューボタン押下時処理。
 *
 * @param vOutputType 出力タイプ(1:出力履歴、2:プレビュー)
 * @version Rev 18.5.9   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asOnClickOutputLog(vOutputType) {
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (vOutputType === OUTPUT_TYPE_PREVIEW) {
        if (!afValidateSearchForm()) {
            return;
        }
    }

    //クッキー値保存(検索条件、打刻時刻年月日表示、実績「0」表示)
    if (vOutputType === OUTPUT_TYPE_PREVIEW) {
        aspit.saveCookie("searchCondition", $(searchForm.searchCondition).filter(":checked").val());
        aspit.saveCookie("dakokuDateDisplay", $(searchForm.dakokuDateDisplay).filter(":checked").val());
        aspit.saveCookie("zeroDisplay", $(searchForm.zeroDisplay).filter(":checked").val());
    }

    //履歴ログに登録する検索条件をセット
    asSetCriteriaForHistoryLog();

    var xMergeData = [
        {"name": "programId", "value": "tbr020"}
    ];

    //従業員名の表示クリア
    $("#employeeName").empty();

    // 処理IDをクリア
    $(searchForm.shoriId).prop("value", "");
    // 出力履歴を閉じない(再表示させる)ための制御
    $(searchForm.view03Close).prop("value", "0");
    // 初回の再表示は通常よりも早く行うための制御
    $(searchForm.view03First).prop("value", "1");
    //出力履歴レイヤ表示
    $("#retryCount").val(0);
    $("#hidCreateDateTime").val("");
    asOpenView03Layer(aspit.getFormData(searchForm, xMergeData, null), vOutputType);
}

/**
 * 出力履歴レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vOutputType 出力タイプ(1:出力履歴、2:プレビュー)
 * @version Rev 18.6.12  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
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
    if (vOutputType === OUTPUT_TYPE_PREVIEW) {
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
            asInitialize_View03(vOutputType);
            aspit.openLayer(xLayerLevel);
            if (vOutputType === OUTPUT_TYPE_PREVIEW) {
                asInsertDataView03(vData, vOutputType);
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
 * 出力履歴レイヤ表示処理。(EXE実行完了後の最後の再表示)
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vOutputType 出力タイプ(1:出力履歴、2:プレビュー)
 * @version Rev 18.6.18  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asOpenView03Layer_last(vData, vOutputType) {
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
            asInitialize_View03(vOutputType);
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
 * @param vOutputType 出力タイプ(1:出力履歴、2:プレビュー)
 * @version Rev 18.6.12  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asInitialize_View03(vOutputType) {
    switch ($("#resultCodeView03").val() - 0) {
        case CODE_SUCCESSFUL:
            asHideView03Message();
            if (vOutputType === OUTPUT_TYPE_PREVIEW) {
                $("#downloadMessage").removeClass("display-none");
            }
            $("#periodMessage").removeClass("display-none");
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
 * 登録実行処理(VIEW03)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vOutputType 出力タイプ(1:出力履歴、2:プレビュー)
 * @version Rev 18.6.13  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asInsertDataView03(vData, vOutputType) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asInsertDataView03"
        , url: URL_INSERT_VIEW03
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
                asShowMainMessage(json.resultMessage);
            } else if (json.resultCode === 0) {
                $("#shoriId").val(json.shoriId);
                $("#batchId").val(json.batchId);
                $("#hidCreateDateTime").val(json.createDateTime);
                window.setTimeout(function () {
                    asUpdateCheckView03(aspit.getFormData(searchForm, null, null), vOutputType);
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
 * 処理ステータス更新チェック処理(VIEW03)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vOutputType 出力タイプ(1:出力履歴、2:プレビュー)
 * @version Rev 18.6.18  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asUpdateCheckView03(vData, vOutputType) {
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
                            asUpdateCheckView03(vData, vOutputType);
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
                            asOpenView03Layer(vData, vOutputType);
                        }, waitTime);
                    } else {
                        setTimeout(function () {
                            asOpenView03Layer_last(vData, vOutputType);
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
 * 検索条件の変更時処理。
 *
 * @version Rev 18.5.10  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asChangeSearchCondition() {
    var $targetDateFromArea = $("#targetDateFromArea");
    var $targetDateMiddleArea = $("#targetDateMiddleArea");
    var $targetDateToArea = $("#targetDateToArea");
    var $targetYmArea = $("#targetYmArea");
    var $outputUnitLabel = $("#outputUnitLabel");
    var $displayAffiliationLabel = $("#displayAffiliationLabel");
    var $outputUnitArea = $("#outputUnitArea");
    var $displayAffiliationArea = $("#displayAffiliationArea");

    switch ($(searchForm.searchCondition).filter(":checked").val()) {
        case "0": //日付指定
            $targetDateFromArea.removeClass("display-none");
            $targetDateMiddleArea.addClass("display-none");
            $targetDateToArea.addClass("display-none");
            $targetYmArea.addClass("display-none");
            $outputUnitLabel.removeClass("display-none");
            $displayAffiliationLabel.addClass("display-none");
            $outputUnitArea.removeClass("display-none");
            $displayAffiliationArea.addClass("display-none");
            break;
        case "1": //従業員別(月度)
            $targetDateFromArea.addClass("display-none");
            $targetDateMiddleArea.addClass("display-none");
            $targetDateToArea.addClass("display-none");
            $targetYmArea.removeClass("display-none");
            $outputUnitLabel.addClass("display-none");
            $displayAffiliationLabel.removeClass("display-none");
            $outputUnitArea.addClass("display-none");
            $displayAffiliationArea.removeClass("display-none");
            break;
        case "2": //従業員別(範囲指定)
        case "3": //警告者
            $targetDateFromArea.removeClass("display-none");
            $targetDateMiddleArea.removeClass("display-none");
            $targetDateToArea.removeClass("display-none");
            $targetYmArea.addClass("display-none");
            $outputUnitLabel.addClass("display-none");
            $displayAffiliationLabel.removeClass("display-none");
            $outputUnitArea.addClass("display-none");
            $displayAffiliationArea.removeClass("display-none");
            break;
    }
    asSetDefaultDate();
}

/**
 * 対象期間にデフォルト値を設定する。
 *
 * @version Rev 18.5.10  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asSetDefaultDate() {
    var $targetDateFrom_Y = $("#targetDateFrom_Y");
    var $targetDateFrom_M = $("#targetDateFrom_M");
    var $targetDateFrom_D = $("#targetDateFrom_D");
    var $targetDateTo_Y = $("#targetDateTo_Y");
    var $targetDateTo_M = $("#targetDateTo_M");
    var $targetDateTo_D = $("#targetDateTo_D");
    var $targetYm_Y = $("#targetYm_Y");
    var $targetYm_M = $("#targetYm_M");
    var defaultTargetDate = new Date($("#hidDefaultTargetDate").val());
    var defaultTargetMonth = ("00" + (defaultTargetDate.getMonth() + 1)).slice(-2);
    var defaultTargetDay = ("00" + defaultTargetDate.getDate()).slice(-2);
    var defaultGetsudoFrom = new Date($("#hidDefaultGetsudoFrom").val());
    var defaultGetsudoMonth = ("00" + (defaultGetsudoFrom.getMonth() + 1)).slice(-2);
    var defaultGetsudoDay = ("00" + defaultGetsudoFrom.getDate()).slice(-2);
    var $defaultTargetYm = $("#hidDefaultTargetYm");

    //日付To(デフォルト：システム日付)
    $targetDateTo_Y.val(defaultTargetDate.getFullYear());
    $targetDateTo_M.val(defaultTargetMonth);
    $targetDateTo_D.val(defaultTargetDay);
    //月度(デフォルト：対象月度)
    $targetYm_Y.val($defaultTargetYm.val().substring(0, 4));
    $targetYm_M.val($defaultTargetYm.val().substring(5, 7));
    switch ($(searchForm.searchCondition).filter(":checked").val()) {
        case "0": //日付指定
            //日付From(デフォルト：システム日付)
            $targetDateFrom_Y.val(defaultTargetDate.getFullYear());
            $targetDateFrom_M.val(defaultTargetMonth);
            $targetDateFrom_D.val(defaultTargetDay);
            break;
        case "2": //従業員別(範囲指定)
        case "3": //警告者
            //日付From(デフォルト：月度開始日)
            $targetDateFrom_Y.val(defaultGetsudoFrom.getFullYear());
            $targetDateFrom_M.val(defaultGetsudoMonth);
            $targetDateFrom_D.val(defaultGetsudoDay);
            break;
    }
    dateTargetDateFrom.setWeekName();
    dateTargetDateTo.setWeekName();
}

/**
 * 管理区分条件の変更時処理。
 *
 * @version Rev 18.5.11  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asChangeKanriKubunCondition() {
    var $kanriKubun = $("#kanriKubun");
    var $individualKanriKubun = $("#individualKanriKubun");

    switch ($(searchForm.kanriKubunCondition).filter(":checked").val()) {
        case "0": //OR
            $kanriKubun.removeClass("display-none");
            $individualKanriKubun.addClass("display-none");
            break;
        case "1": //AND
            $kanriKubun.addClass("display-none");
            $individualKanriKubun.removeClass("display-none");
            break;
    }
}

/**
 * 打刻差異表示の変更時処理。
 *
 * @version Rev 18.5.11  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asChangeDakokuDifferenceDisplay() {
    var $includeAutoCreation = $("#includeAutoCreation");

    switch ($(searchForm.dakokuDifferenceDisplay).filter(":checked").val()) {
        case "0": //しない
            $includeAutoCreation.prop("disabled", true);
            break;
        case "1": //する
            $includeAutoCreation.prop("disabled", false);
            break;
    }
}

/**
 * 明細打刻表示の変更時処理。
 *
 * @version Rev 18.5.11  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asChangeMeisaiDakokuDisplay() {
    var $dakokuDateDisplay = $("input[name=dakokuDateDisplay]");

    switch ($(searchForm.meisaiDakokuDisplay).filter(":checked").val()) {
        case "0": //しない
            $dakokuDateDisplay.prop("disabled", true);
            break;
        case "1": //する
            $dakokuDateDisplay.prop("disabled", false);
            break;
    }
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.5.9   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.5.9   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.6.12  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asShowView03Message(vMessage) {
    $("#view03MessageText").html(aspit.lfToBr(vMessage));
    $("#view03MessageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.6.12  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asHideView03Message() {
    $("#view03MessageText").empty();
    $("#view03MessageContainer").addClass("display-none");
}

/**
 * ダウンロードファイルを取得する。
 *
 * @param vFileName 対象ファイルのパス
 * @version Rev 18.6.21  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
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
 * @version Rev 18.6.21  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asPreviewPdf(vFileName) {
    aspit.showFileServerPdf(vFileName, "勤怠一覧表");
}

/**
 * 履歴ログに登録する検索条件をセットする。
 *
 * @version Rev 18.8.1  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asSetCriteriaForHistoryLog() {
    //選択された企業名を取得
    if ($("#kigyoCode").length) {
        $("#hidSelectedKigyoName").val($("#kigyoCode option:selected").text());
    }

    //選択された店舗名を取得
    if ($("#isTenpo").val() !== "1") {
        var $tenpoPkey = $("#tenpoPkey option:selected");
        $tenpoPkey.each(function () {
            if ($tenpoPkey.length === 1) {
                $("#hidSelectedTenpoName").val($(this).text());
            } else {
                if ($(this).val() === "0") {
                    $("#hidSelectedTenpoName").val($(this).text());
                } else {
                    $("#hidSelectedTenpoName").val($(this).text() + " 他" + ($tenpoPkey.length - 1) + "店舗");
                }
            }
            return false;
        });
    }

    //選択された部署名を取得
    var $bushoPkey = $("#bushoPkey option:selected");
    $bushoPkey.each(function () {
        if ($bushoPkey.length === 1) {
            $("#hidSelectedBushoName").val($(this).text());
        } else {
            if ($(this).val() === "0") {
                $("#hidSelectedBushoName").val($(this).text());
            } else {
                $("#hidSelectedBushoName").val($(this).text() + " 他" + ($bushoPkey.length - 1) + "部署");
            }
        }
        return false;
    });

    //選択された管理区分名を取得
    if ($(searchForm.kanriKubunCondition).filter(":checked").val() === "0") {
        var $kanriKubun = $("#kanriKubun option:selected");
        $kanriKubun.each(function () {
            if ($kanriKubun.length === 1) {
                $("#hidSelectedKanriKubunName").val($(this).text());
            } else {
                if ($(this).val() === "0") {
                    $("#hidSelectedKanriKubunName").val($(this).text());
                } else {
                    $("#hidSelectedKanriKubunName").val($(this).text() + " 他" + ($kanriKubun.length - 1) + "管理区分");
                }
            }
            return false;
        });
    } else {
        var $kanriKubun1 = $("#kanriKubun1 option:selected");
        var $kanriKubun2 = $("#kanriKubun2 option:selected");
        var $kanriKubun3 = $("#kanriKubun3 option:selected");
        if ($kanriKubun1.val() === "0" && $kanriKubun2.val() === "0" && $kanriKubun3 === "0") {
            $("#hidSelectedKanriKubunName").val("選択無し");
        } else {
            var xTemp = "";
            var xCnt = 0;
            if ($kanriKubun1.val() !== "0") {
                xTemp = $kanriKubun1.text();
                if ($kanriKubun2.val() !== "0") {
                    xCnt += 1;
                }
                if ($kanriKubun3.val() !== "0") {
                    xCnt += 1;
                }
            } else {
                if ($kanriKubun2.val() !== "0") {
                    xTemp = $kanriKubun2.text();
                    if ($kanriKubun3.val() !== "0") {
                        xCnt += 1;
                    }
                } else {
                    if ($kanriKubun3.val() !== "0") {
                        xTemp = $kanriKubun3.text();
                    }
                }
            }
            if (xCnt > 0) {
                xTemp += " 他" + xCnt + "管理区分";
            }
            $("#hidSelectedKanriKubunName").val(xTemp);
        }
    }

    //指定された従業員名を取得
    $("#hidSelectedEmployeeName").val($("#employeeName").text());
}

/**
 * 明細部の全項目表示処理。
 *
 * @version Rev 18.8.7  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asAllDisplay() {
    //勤怠
    for (var xIdx0 = 0; xIdx0 <= 12; xIdx0++) {
        if (xIdx0 === 4) {
            //単価1～4時間
            for (var xIdx1 = 0; xIdx1 <= 4; xIdx1++) {
                asToggleMeisaiKintai(xIdx0 + "-" + xIdx1, true);
            }
        } else {
            asToggleMeisaiKintai(xIdx0, true);
        }
    }
    //応援入
    for (var xIdx2 = 0; xIdx2 <= 7; xIdx2++) {
        if (xIdx2 === 4) {
            //単価1～4時間
            for (var xIdx3 = 0; xIdx3 <= 4; xIdx3++) {
                asToggleMeisaiOuenIn(xIdx2 + "-" + xIdx3, true);
            }
        } else {
            asToggleMeisaiOuenIn(xIdx2, true);
        }
    }
    //応援出
    for (var xIdx4 = 0; xIdx4 <= 7; xIdx4++) {
        if (xIdx4 === 4) {
            //単価1～4時間
            for (var xIdx5 = 0; xIdx5 <= 4; xIdx5++) {
                asToggleMeisaiOuenOut(xIdx4 + "-" + xIdx5, true);
            }
        } else {
            asToggleMeisaiOuenOut(xIdx4, true);
        }
    }
}

/**
 * 明細部(勤怠)の項目別表示・非表示処理。
 *
 * @param vIdx
 * @param vShow
 * @version Rev 18.8.7  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asToggleMeisaiKintai(vIdx, vShow) {
    $(".colKintai-" + vIdx).toggle(vShow);
    //表示設定をクッキーに保存(0:非表示、1:表示)
    if (vShow) {
        aspit.saveCookie("colKintai-" + vIdx, "1");
    } else {
        aspit.saveCookie("colKintai-" + vIdx, "0");
    }
}

/**
 * 明細部(応援入)の項目別表示・非表示処理。
 *
 * @param vIdx
 * @param vShow
 * @version Rev 18.8.7  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asToggleMeisaiOuenIn(vIdx, vShow) {
    $(".colOuenIn-" + vIdx).toggle(vShow);
    //表示設定をクッキーに保存(0:非表示、1:表示)
    if (vShow) {
        aspit.saveCookie("colOuenIn-" + vIdx, "1");
    } else {
        aspit.saveCookie("colOuenIn-" + vIdx, "0");
    }
}

/**
 * 明細部(応援出)の項目別表示・非表示処理。
 *
 * @param vIdx
 * @param vShow
 * @version Rev 18.8.7  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asToggleMeisaiOuenOut(vIdx, vShow) {
    $(".colOuenOut-" + vIdx).toggle(vShow);
    //表示設定をクッキーに保存(0:非表示、1:表示)
    if (vShow) {
        aspit.saveCookie("colOuenOut-" + vIdx, "1");
    } else {
        aspit.saveCookie("colOuenOut-" + vIdx, "0");
    }
}

/**
 * 前のページボタン押下時処理。
 *
 * @version Rev 18.8.8  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 岩武
 */
function asOnClickPagePrev() {
    searchForm.pageNumber.value = parseInt(searchForm.pageNumber.value) - 1;
    var xMergeData = [
        {"name": "pageMove", "value": "1"}
    ];
    asSearchMeisai(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 次のページボタン押下時処理。
 *
 * @version Rev 18.8.8  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 岩武
 */
function asOnClickPageNext() {
    searchForm.pageNumber.value = parseInt(searchForm.pageNumber.value) + 1;
    var xMergeData = [
        {"name": "pageMove", "value": "1"}
    ];
    asSearchMeisai(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 店舗名変更<select>の変更時処理。
 *
 * @version Rev 18.8.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 岩武
 */
function asChangeHeaderTenpoPkey() {
    if ($(searchForm.searchCondition).filter(":checked").val() === "0") {
        //検索条件：日付指定
        //店舗PKEYに付与されているページ番号を取得
        var xTenpoPkey = $("#headerTenpoPkey option:selected").val();
        searchForm.pageNumber.value = parseInt(xTenpoPkey.substring(12, xTenpoPkey.length)) + 1;
        asSearchMeisai(aspit.getFormData(searchForm, null, null));
    } else {
        //検索条件：日付指定以外
        //選択した店舗PKEYを送信
        var xMergeData = [
            {"name": "selectedTenpoPkey", "value": $("#headerTenpoPkey option:selected").val()}
            ,
            {"name": "changeTenpo", "value": "1"}
        ];
        asSearchMeisai(aspit.getFormData(searchForm, xMergeData, null));
    }
}

/**
 * 部署名変更<select>の変更時処理。
 *
 * @version Rev 18.8.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 岩武
 */
function asChangeHeaderBushoPkey() {
    //選択した部署PKEYを送信
    var xMergeData = [
        {"name": "selectedBushoPkey", "value": $("#headerBushoPkey option:selected").val()}
    ];
    asSearchMeisai(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 従業員変更<select>の変更時処理。
 *
 * @version Rev 18.8.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 岩武
 */
function asChangeHeaderEmployeeCode() {
    //社員CDに付与されているページ番号を取得
    var xEmployeeCode = $("#headerEmployeeCode option:selected").val();
    searchForm.pageNumber.value = parseInt(xEmployeeCode.substring(9, xEmployeeCode.length)) + 1;
    var xMergeData = [
        {"name": "selectedTenpoPkey", "value": $("#headerTenpoPkey option:selected").val()}
    ];
    asSearchMeisai(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 全データ出力、選択データ出力、データ出力ボタン押下時処理。
 *
 * @param vOutput 出力対象(1:全データ出力、2:選択データ出力、3:データ出力)
 * @version Rev 18.8.16   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asOnClickOutputReport(vOutput) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //登録実行処理
    $("#retryCount").val(0);
    $("#outputReport").val(vOutput);
    var xMergeData = [
        {"name": "programId", "value": "tbr020"}
    ];
    asInsertDataReport(aspit.getFormData(searchForm, aspit.getFormData(meisaiForm, xMergeData, null), null));
}

/**
 * 登録実行処理(帳票出力)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.16  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 */
function asInsertDataReport(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandPreview, #commandOutputLog").addClass("display-none");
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
                asShowMainMessage(json.resultMessage);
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
                    asUpdateCheckView02(aspit.getFormData(searchForm, xMergeData, null), OUTPUT_REPORT);
                }, 1000);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
        , complete: function () { // 共通後処理
        }
    });
}

/**
 * 別プログラムへの遷移処理。
 *
 * @param {object} $obj 遷移先用フォームのjQueryオブジェクト
 */
function asMoveProgram($obj) {
    //hidden値セット
    asSetSearchCriteria();

    //遷移処理
    $obj.submit();
}

/**
 * 検索条件を送るため、hiddenにセットする。
 *
 */
function asSetSearchCriteria() {

    //TBR250への遷移処理時
    //対象期間
    $(pageMoveToTbr250Form.targetDateFrom).val($(meisaiForm.searchTargetDateFrom).val());
    $(pageMoveToTbr250Form.targetDateTo).val($(meisaiForm.searchTargetDateTo).val());
    //企業CD
    //企業は開いているページの企業CDを遷移
    $(pageMoveToTbr250Form.kigyo).val($(meisaiForm.headerKigyoCode).val());
    //店舗CD
    //勤怠一覧表(マルチセレクト)→警告者一覧(シングルセレクト)のため、開いている店舗CDを遷移
    if ($(meisaiForm.headerTenpoPkey).length) {
        $(pageMoveToTbr250Form.tenpo).val($(meisaiForm.headerTenpoPkey).val());
    } else {
        $(pageMoveToTbr250Form.tenpo).val($(meisaiForm.hidTenpoPkey).val());
    }
    //従業員CD
    //検索条件で指定した従業員CDを遷移
    $(pageMoveToTbr250Form.displayEmployeeCode).val($(meisaiForm.hidEmployeeCode).val());
    //従業員区分 (警告者一覧とは値の持ち方が異なるので、変換)
    var xEmployeeKubun = "3";
    switch ($(meisaiForm.searchEmployeeKubun).val()) {
        case "0":
            //社員
            xEmployeeKubun = "1";
            break;
        case "1":
            //PA
            xEmployeeKubun = "2";
            break;
        case "2":
            //全員
            xEmployeeKubun = "3";
            break;
    }
    $(pageMoveToTbr250Form.employeeKubun).val(xEmployeeKubun);
}
