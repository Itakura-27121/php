/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_GET_CATEGORY_WARNING_LIST: false */
/*global URL_KICK_EXE_TBP_250: false */
/*global URL_WAIT_TBP_250: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_KICK_EXE_DOWNLOAD: false */
/*global URL_WAIT_DOWNLOAD: false */
/*global URL_KICK_EXE_TBP_280: false */
/*global URL_WAIT_TBP_280: false */
/*global URL_KICK_EXE_TBP_290: false */
/*global URL_WAIT_TBP_290: false */
/*global URL_LOAD_HISTORY_LAYER: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global WARNING_CATEGORY_CODE_LIST_CSV: false */
/*global FC_MODE: false */
/*global BASE_DATE: false */
/*global TENPO_KUBUN: false */

/*global IS_RETURN_TO_THIS: false */
/*global INITIALIZE_SEARCH_FLAG: false */
/*global INIT_VALUE_SEARCH_CRITERIA: false */
/*global INIT_VALUE_DISPLAY_KUBUN: false */
/*global INIT_VALUE_TARGET_DATE: false */
/*global INIT_VALUE_TARGET_DATE_FROM: false */
/*global INIT_VALUE_TARGET_DATE_TO: false */
/*global INIT_VALUE_TARGET_GETSUDO: false */
/*global INIT_VALUE_KIGYO_CODE: false */
/*global INIT_VALUE_TENPO_PKEY: false */
/*global INIT_VALUE_EMPLOYEE_KUBUN: false */
/*global INIT_VALUE_EMPLOYEE_CODE: false */
/*global INIT_VALUE_DISPLAY_ORDER: false */
/*global INIT_VALUE_OVERTIME_WRITE_METHOD: false */

/**
 * 「警告者一覧」画面用JavaScriptファイル
 *
 * @version Rev 19.12.4  No.19_017 警告機能追加(s-939、s-1006) 新規作成 by 廣瀬
 * @version Rev 22.9.20  V2A9-417 連続労働日数警告処理のタイムアウトエラーの対応・誤記バグ修正 by 吉村
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} searchCriteria
 * @property {Object} displayKubun
 * @property {Object} employeeKubun
 * @property {Object} displayEmployeeCode
 * @property {Object} displayOrder
 * @property {Object} overtimeWriteMethod
 * @property {Object} createDateTime
 * @property {Object} fcmode
 */

/**
 * 明細フォームの要素定義
 *
 * @typedef {Object} meisaiForm
 * @property {Object} pageNumber
 */

/**
 * 勤怠一覧表遷移用フォームの要素定義
 *
 * @typedef {Object} pageMoveToTbr020Form
 */

/**
 * 勤怠集計表(従業員別)遷移用フォームの要素定義
 *
 * @typedef {Object} pageMoveToTbr040Form
 */

/**
 * ファイルダウンロードフォームの要素定義
 *
 * @typedef {Object} downloadFileForm
 * @property {Object} fileFormat
 * @property {Object} fileName
 * @property {Object} shoriId
 */

//DateObj
var targetDate;
var targetDateFrom;
var targetDateTo;
//編集フラグ
var isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
var dfd_kigyo;
var dfd_tenpo;
//FCモード定数
var FC_SEE = "1";
var FC_SER = "2";
var FC_SVR = "3";
//[L_警告者一覧_履歴ログ].[実行区分]
var EXECUTE_KUBUN_SEARCH = "1";
var EXECUTE_KUBUN_PREVIEW = "2";
var EXECUTE_KUBUN_ALL = "3";
var EXECUTE_KUBUN_SELECTED = "4";
//警告カテゴリCDのリスト
var WARNING_CATEGORY_CODE_LIST = WARNING_CATEGORY_CODE_LIST_CSV.split(",");

var defaultKigyoCode = "0"; //企業CD選択値格納用(初期値とリセット時で中身変更)
var defaultTenpoCode = "0"; //店舗CD選択値格納用(初期値とリセット時で中身変更)
var useInitValue = true; //True：選択値として遷移時の値を使用 False：選択値として"0"を使用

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
            case "commandDownload":
                //ダウンロード（コマンドリスト）
                asOnClick_download();
                break;
            case "commandPreview":
                //プレビュー（コマンドリスト）
                asOnClick_preview();
                break;
            case "commandRecalculate":
                //警告再計算（コマンドリスト）
                asOnClick_recalculate();
                break;
            case "commandLoadHistoryLayer":
                //履歴レイヤ（コマンドリスト）
                asOnClick_loadHistoryLayer();
                break;
            case "commandConfigurePdf":
                //帳票設定（コマンドリスト）
                aspit.openConfigurePdfLayer();
                break;
            case "commandGoBack":
                //戻る（コマンドリスト）
                backToPrePageForm.submit();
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
            case "img_targetDate_calender":
                //対象期間（抽出条件コンテンツ・カレンダー）
                targetDate.openCalendar();
                break;
            case "img_targetDateFrom_calender":
                //対象期間From（抽出条件コンテンツ・カレンダー）
                targetDateFrom.openCalendar();
                break;
            case "img_targetDateTo_calender":
                //対象期間To（抽出条件コンテンツ・カレンダー）
                targetDateTo.openCalendar();
                break;
            case "buttonSelectUnselected":
                //「未選択」選択ボタン（表示条件コンテンツ）
                asOnClick_selectUnselected();
                break;
            case "buttonSelectAll":
                //「全て」選択ボタン（表示条件コンテンツ）
                asOnClick_selectAll();
                break;
            case "buttonDisplayAll":
                //条件を全て表示ボタン（表示条件コンテンツ）
                asOnClick_displayAll();
                break;
            case "buttonDisplayNoneAll":
                //条件を全て非表示ボタン（表示条件コンテンツ）
                asOnClick_displayNoneAll();
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_loadMeisai();
                break;
            case "pagePrev":
                //前のデータ（明細部）
                asPageMovement((meisaiForm.pageNumber.value - 0) - 1);
                break;
            case "pageNext":
                //次のデータ（明細部）
                asPageMovement((meisaiForm.pageNumber.value - 0) + 1);
                break;
            case "outputAll":
                //全データ出力（明細部）
                asOnClick_outputReport(EXECUTE_KUBUN_ALL);
                break;
            case "outputSelected":
                //選択データ出力（明細部）
                asOnClick_outputReport(EXECUTE_KUBUN_SELECTED);
                break;
            case "outputCurrent":
                //選択データ出力（ページ数：1のとき）（明細部）
                asOnClick_outputReport(EXECUTE_KUBUN_SELECTED);
                break;
            case "Tbr020":
                //勤怠一覧表遷移
                asOnClick_goToTbr020();
                break;
            case "Tbr040":
                //勤怠一覧表遷移
                asOnClick_goToTbr040();
                break;
            default:
                if ($(this).hasClass("command-pdf")) {
                    //PDFダウンロード・表示（履歴レイヤ）
                    as_outputReport($(this).data("fileName"));
                }
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });
    $("#outputCriteriaTable .toggle-triangle-icon").on("click", function () {
        //警告条件の開閉（表示条件コンテンツ）
        asOnClick_toggleDisplayCategory(this);
    });

    //出力履歴の検索設定参照
    $(document).on("click", ".link-text", function () {
        $("#searchCondition_" + this.id).toggle();
    });

    /*--------------------
     * DateObj取得
     */
    aspit.setStandardMinYear(MIN_YEAR);
    aspit.setStandardMaxYear(MAX_YEAR);
    targetDate = aspit.getDateObj("targetDate", "対象期間");
    targetDateFrom = aspit.getDateObj("targetDateFrom", "対象期間(From)");
    targetDateTo = aspit.getDateObj("targetDateTo", "対象期間(To)");
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */

    var $kigyo = $("#kigyo");
    var $tenpo = $("#tenpo");
    //企業セレクト用
    if ($kigyo.length) {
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
        dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての企業"
        }]);
    } else {
        dfd_kigyo = aspit.createDummyDeferred();
    }
    //店舗セレクト用
    var tenpoCriteriaFactory = function () {
        var flg;
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
            flg = (kigyoCode === "0");
        } else {
            flg = false;
        }
        if (useInitValue) {
            defaultTenpoCode = INIT_VALUE_TENPO_PKEY;
        } else {
            defaultTenpoCode = "0";
        }
        return {
            "kigyoCode": kigyoCode,
            "fixOnly": flg,
            "defaultValue": defaultTenpoCode
        };
    };
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての店舗"
    }]);

    /*--------------------
     * セレクトボックス連動設定
     */
    if ($kigyo.length) {
        //企業セレクトの変更イベント
        $(document).on("change", "#kigyo", function () {
            return jQuery.when(dfd_tenpo().then(function () {
                $tenpo.change();
            })/*, dfd_tenpo()*/);
        });
    }
    $(document).on("change", "#tenpo", function () {
        var kigyoCode = 0;
        var tenpoCode = 0;
        var tenpoPkey = $tenpo.val();
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        if (tenpoPkey > 0) {
            if (kigyoCode === 0) {
                kigyoCode = tenpoPkey.substring(0, 8) - 0;
            }
            tenpoCode = tenpoPkey.substring(8) - 0;
        }
        var xMergeData = [
            {"name": "fcmode", "value": FC_MODE},
            {"name": "baseDate", "value": BASE_DATE},
            {"name": "tenpoKubun", "value": TENPO_KUBUN},
            {"name": "kigyoCode", "value": kigyoCode},
            {"name": "tenpoCode", "value": tenpoCode}
        ];
        as_getCategoryWarningList(aspit.getFormData(null, xMergeData, null));
    });

    /*--------------------
     * 検索レイヤ表示用
     */
    //店舗検索レイヤ
    aspit.addSearchLayer("tenpo", "#tenpoSearch", 1, "#tenpo", "pkey", "name", tenpoCriteriaFactory);
    //従業員検索レイヤ
    aspit.addTextSearchLayer("employee", "#employeeSearch", 1, "#displayEmployeeCode", "#employeeName", function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val() - 0;
            if (kigyoCode === 0) {
                //企業CDは必須選択
                alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "企業"));
                return false;
            }
        }
        return {
            "kigyoCode": kigyoCode,
            "tenpoPkey": $tenpo.val()
        };
    });

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：検索条件
    $(document).on("change", "input[name=searchCriteria]", asChangeSearchCriteria);
    //検索フォーム：対象期間
    $(document).on("change", "#targetDate_Y, #targetDate_M, #targetDate_D", targetDate.setWeekName);
    //検索フォーム：対象期間From
    $(document).on("change", "#targetDateFrom_Y, #targetDateFrom_M, #targetDateFrom_D", targetDateFrom.setWeekName);
    //検索フォーム：対象期間To
    $(document).on("change", "#targetDateTo_Y, #targetDateTo_M, #targetDateTo_D", targetDateTo.setWeekName);
    //検索フォーム：警告表示条件
    $(document).on("change", "#outputCriteriaTable select.selectWarningList", asChangeSelectWarningList);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", function () {
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit", function () {
        this.prevValue = this.value;
    });
    //明細部：店舗セレクタ変更時イベント
    $(document).on("change", "#meisaiTenpoList", function () {
        asChange_meisaiTenpoList();
    });
    //明細部：従業員セレクタ変更時イベント
    $(document).on("change", "#meisaiEmployeeList", function () {
        asChange_meisaiEmployeeList();
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", function () {
        isModified_meisaiForm = true;
    });

    return true;
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書き★
 *
 * @param {boolean} vResetFlg リセット時のみtrue
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }

    //初期値の取得（Cookieから）
    var xSearchCriteria = aspit.loadCookie("searchCriteria", 1);
    var xDisplayKubun = aspit.loadCookie("displayKubun", 1);
    var xDisplayOrder = aspit.loadCookie("displayOrder", 1);
    var xOvertimeWriteMethod = aspit.loadCookie("overtimeWriteMethod", 2);

    if (INITIALIZE_SEARCH_FLAG && (!vResetFlg || !IS_RETURN_TO_THIS)) {
        //初期値の取得（画面遷移時）
        //検索条件
        xSearchCriteria = INIT_VALUE_SEARCH_CRITERIA;
        //対象期間
        switch (INIT_VALUE_SEARCH_CRITERIA) {
            case "1": //対象日付指定
                var $targetDate_Y = $("#targetDate_Y");
                var $targetDate_M = $("#targetDate_M");
                var $targetDate_D = $("#targetDate_D");
                $targetDate_Y.val(INIT_VALUE_TARGET_DATE.substring(0, 4));
                $targetDate_M.val(INIT_VALUE_TARGET_DATE.substring(5, 7));
                $targetDate_D.val(INIT_VALUE_TARGET_DATE.substring(8, 10));
                break;
            case "2": //対象月度指定
                var $targetGetsudo_Y = $("#targetGetsudo_Y");
                var $targetGetsudo_M = $("#targetGetsudo_M");
                $targetGetsudo_Y.val(INIT_VALUE_TARGET_GETSUDO.substring(0, 4));
                $targetGetsudo_M.val(INIT_VALUE_TARGET_GETSUDO.substring(5, 7));
                break;
            case "3": //範囲指定
                var $targetDateFrom_Y = $("#targetDateFrom_Y");
                var $targetDateFrom_M = $("#targetDateFrom_M");
                var $targetDateFrom_D = $("#targetDateFrom_D");
                var $targetDateTo_Y = $("#targetDateTo_Y");
                var $targetDateTo_M = $("#targetDateTo_M");
                var $targetDateTo_D = $("#targetDateTo_D");
                $targetDateFrom_Y.val(INIT_VALUE_TARGET_DATE_FROM.substring(0, 4));
                $targetDateFrom_M.val(INIT_VALUE_TARGET_DATE_FROM.substring(5, 7));
                $targetDateFrom_D.val(INIT_VALUE_TARGET_DATE_FROM.substring(8, 10));
                $targetDateTo_Y.val(INIT_VALUE_TARGET_DATE_TO.substring(0, 4));
                $targetDateTo_M.val(INIT_VALUE_TARGET_DATE_TO.substring(5, 7));
                $targetDateTo_D.val(INIT_VALUE_TARGET_DATE_TO.substring(8, 10));
                break;
        }

        //表示区分
        xDisplayKubun = INIT_VALUE_DISPLAY_KUBUN;
        //従業員区分
        $(searchForm.employeeKubun).val([INIT_VALUE_EMPLOYEE_KUBUN]);
        //従業員コード
        $(searchForm.displayEmployeeCode).val(INIT_VALUE_EMPLOYEE_CODE);
        //表示順
        xDisplayOrder = (INIT_VALUE_DISPLAY_ORDER !== "") ? INIT_VALUE_DISPLAY_ORDER : xDisplayOrder;
        //超過時間表示
        xOvertimeWriteMethod = (INIT_VALUE_OVERTIME_WRITE_METHOD !== "") ? INIT_VALUE_OVERTIME_WRITE_METHOD : xOvertimeWriteMethod;
    }
    //初期値の適用
    $("input[name=searchCriteria]").val([xSearchCriteria]);
    $("input[name=displayKubun]").val([xDisplayKubun]);
    $("input[name=displayOrder]").val([xDisplayOrder]);
    $("input[name=overtimeWriteMethod]").val([xOvertimeWriteMethod]);

    //表示制御
    asToggleSearchBlock(true);
    targetDate.setWeekName();
    targetDateFrom.setWeekName();
    targetDateTo.setWeekName();
    asChangeSearchCriteria();
    $("#employeeName").empty();
    asOnClick_selectAll();
    asOnClick_displayAll();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandPreview,#commandRecalculate,#commandLoadHistoryLayer,#commandConfigurePdf").removeClass("display-none");
    }

    useInitValue = (!vResetFlg || !IS_RETURN_TO_THIS); //セレクトボックスの初期値使用フラグ設定
    if ($("#tenpo").length) {
        //セレクトボックス全部クリア
        $("#kigyo, #tenpo").empty();
        //セレクトボックス初期化処理
        dfd_kigyo()
            .then(dfd_tenpo)
            .then(function () {
                if (vResetFlg) {
                    $("#tenpo").change();
                }
            })
            .then(function () {
                //セレクトボックス初期化成功時
                if (INITIALIZE_SEARCH_FLAG && !vResetFlg) {
                    if (IS_RETURN_TO_THIS) {
                        //戻る
                        //勤怠一覧表などが再検索なので、とりあえず + meisaiFormがないとページ遷移の関数が呼べない
                        asOnClick_loadMeisai();
                    } else {
                        //初期検索処理
                        asOnClick_loadMeisai();
                    }
                } else {
                    aspit.closeLoadingWait();
                }
            }, function () {
                //セレクトボックス初期化エラー時
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                aspit.closeLoadingWait();
            });
    } else {
        aspit.closeLoadingWait();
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "警告者一覧"))) {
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
 * @param {number} vLayerLevel レイヤ階層値。１～３。
 * @returns {boolean} レイヤを非表示にする場合true、false時は中断
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    return true;
}

/**
 * 取得実行処理。
 *
 * @param {object} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_getCategoryWarningList(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getCategoryWarningList"
        , url: URL_GET_CATEGORY_WARNING_LIST
        , data: vData
        , success: function (json) { // 正常系処理
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    for (var xIdx = 0; xIdx < WARNING_CATEGORY_CODE_LIST.length; xIdx++) {
                        var category = WARNING_CATEGORY_CODE_LIST[xIdx];
                        var $warningList = $("#warningList" + category);
                        $warningList.empty();
                        $("<option>").attr("value", 0).text("全て").appendTo($warningList);
                        $("<option>").attr("value", -1).text("未選択").appendTo($warningList);
                        var warningList = json.categoryWarningList[category]["warningList"];
                        for (var xKey in warningList) {
                            if (warningList.hasOwnProperty(xKey)) {
                                $("<option>").attr("value", xKey).text(warningList[xKey]).appendTo($warningList);
                            }
                        }
                        //Edgeの場合何故か余計なスクロールをするので回避策
                        if (aspit.isEdge()) {
                            $warningList.hide();
                        }
                        $warningList.children("option:first").prop("selected", true);
                        $warningList.change();
                        if (aspit.isEdge()) {
                            $warningList.show();
                        }
                    }
                    break;
                case CODE_SQL_TIMEOUT:
                    asToggleSearchBlock(false);
                    asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
                    break;
                default: //CODE_DB_ERROR
                    asToggleSearchBlock(false);
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                    break;
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asToggleSearchBlock(false);
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//----- 以下、画面固有関数

//region index用の関数（検索条件画面）

/**
 * 検索条件の表示切替処理。
 *
 * @param {boolean} vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock(vFlg) {
    aspit.toggleSearchBlock(vFlg);
}

/**
 * 検索条件の変更時処理。
 */
function asChangeSearchCriteria() {
    var $targetDateArea = $("#targetDate");
    var $targetGetsudoArea = $("#targetGetsudo");
    var $targetDateFromToArea = $("#targetDateFromTo");
    switch ($(searchForm.searchCriteria).filter(":checked").val()) {
        case "1":
            //日付指定
            $targetDateArea.show();
            $targetGetsudoArea.hide();
            $targetDateFromToArea.hide();
            break;
        case "2":
            //月度指定
            $targetDateArea.hide();
            $targetGetsudoArea.show();
            $targetDateFromToArea.hide();
            break;
        case "3":
            //範囲指定
            $targetDateArea.hide();
            $targetGetsudoArea.hide();
            $targetDateFromToArea.show();
            break;
    }
}

/**
 * 「未選択」選択ボタン押下時処理。
 *
 * Edgeの場合何故か余計なスクロールをするので回避策を入れている。
 */
function asOnClick_selectUnselected() {
    var $selectWarningList = $("#outputCriteriaTable select.selectWarningList");
    if (aspit.isEdge()) {
        $selectWarningList.hide();
        $selectWarningList.val([-1]).each(asChangeSelectWarningList);
        $selectWarningList.show();
    } else {
        $selectWarningList.val([-1]).each(asChangeSelectWarningList);
    }
}

/**
 * 「全て」選択ボタン押下時処理。
 *
 * Edgeの場合何故か余計なスクロールをするので回避策を入れている。
 */
function asOnClick_selectAll() {
    var $selectWarningList = $("#outputCriteriaTable select.selectWarningList");
    if (aspit.isEdge()) {
        $selectWarningList.hide();
        $selectWarningList.val([0]).each(asChangeSelectWarningList);
        $selectWarningList.show();
    } else {
        $selectWarningList.val([0]).each(asChangeSelectWarningList);
    }
}

/**
 * 条件を全て表示ボタン押下時処理。
 */
function asOnClick_displayAll() {
    $("#outputCriteriaTable .toggle-triangle-icon-on").removeClass("display-none");
    $("#outputCriteriaTable .toggle-triangle-icon-off").addClass("display-none");
    $("#outputCriteriaTable .warning-category-list-row").removeClass("display-none");
}

/**
 * 条件を全て非表示ボタン押下時処理。
 */
function asOnClick_displayNoneAll() {
    $("#outputCriteriaTable .toggle-triangle-icon-on").addClass("display-none");
    $("#outputCriteriaTable .toggle-triangle-icon-off").removeClass("display-none");
    $("#outputCriteriaTable .warning-category-list-row").addClass("display-none");
}

/**
 * 条件表示トグルボタン押下時処理。
 */
function asOnClick_toggleDisplayCategory(vObject) {
    var categoryCode = $(vObject).parent().data("categoryCode");

    //トグルボタンの表示切替
    $(vObject).parent().children().removeClass("display-none");
    $(vObject).addClass("display-none");

    //警告リスト表示切替
    if ($(vObject).hasClass("toggle-triangle-icon-on")) {
        $("#warningCategoryListRow" + categoryCode).addClass("display-none");
    } else {
        $("#warningCategoryListRow" + categoryCode).removeClass("display-none");
    }
}

/**
 * 検索フォーム：警告表示条件の変更時処理。
 *
 * 「(全て選択)」「(0件選択)」「(3件選択)」のような表示を行う。
 * "未選択"は選択数に含めない。
 */
function asChangeSelectWarningList() {
    var $warningList = $(this);
    var categoryCode = $warningList.data("categoryCode");
    var $selectedCount = $("#selectedCountOfCategory" + categoryCode);
    var selectedValues = $warningList.val();
    if (selectedValues === null) {
        selectedValues = ["-1"];
        $warningList.val([-1]);
    }
    if (selectedValues.indexOf("0") >= 0) {
        $selectedCount.text("(全て選択)");
    } else {
        var count = selectedValues.length;
        if (selectedValues.indexOf("-1") >= 0) {
            count--;
        }
        $selectedCount.text("(" + count + "件選択)");
    }
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param {string} vMessage 指定メッセージ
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
    if (!afValidate_SearchCriteria()) {
        return;
    }
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //選択企業、選択店舗の名称を取得
    asSetHiddenSelectedKigyoTenpo();

    //警告絞り込みの有無を取得
    asSetHiddenSelectedWarning();

    //選択警告を文字列に変換して保持
    asSetHiddenSelectedWarningCsv();

    //クッキー値保存
    aspit.saveCookie("searchCriteria", $("input[name=searchCriteria]:checked").val());
    aspit.saveCookie("displayKubun", $("input[name=displayKubun]:checked").val());
    aspit.saveCookie("displayOrder", $("input[name=displayOrder]:checked").val());
    aspit.saveCookie("overtimeWriteMethod", $("input[name=overtimeWriteMethod]:checked").val());

    //従業員名の表示クリア
    $("#employeeName").empty();

    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //明細Div・メッセージを非表示化
    $("#resultContainer").hide();
    $("#commandDownload").addClass("display-none");
    asHideMainMessage();

    var xMergeData = [
        {"name": "executeKubun", "value": EXECUTE_KUBUN_SEARCH}
    ];

    //Exe起動処理要求
    as_kickExeTbp250(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 検索実行処理。
 *
 * @param {object} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#commandDownload").addClass("display-none");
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
 * @param {string} responseText レスポンステキスト
 * @param {string} textStatus ステータス
 * @param {object} jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisai").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Div・コマンドボタンを表示
            $("#resultContainer").show();
            if (!aspit.isTablet()) {
                $("#commandDownload").removeClass("display-none");
            }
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
 * @param {string} responseText レスポンステキスト
 * @param {string} textStatus ステータス
 * @param {object} jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadMeisaiの完了時処理。
 *
 * @param {string} responseText レスポンステキスト
 * @param {string} textStatus ステータス
 * @param {object} jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //コマンドボタンの表示制御
    if (!aspit.isTablet()) {
        $("#commandDownload").removeClass("display-none");
    }
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region TBP250バッチ起動

/**
 * TBP250バッチ起動（警告者一覧バッチ）。
 *
 * @param {object} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_kickExeTbp250(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_kickExeTbp250"
        , url: URL_KICK_EXE_TBP_250
        , data: vData
        , success: function (json) { // 正常系処理
            //バッチ起動時点の作成日時を保持
            if (json.executeKubun === EXECUTE_KUBUN_SEARCH || json.executeKubun === EXECUTE_KUBUN_PREVIEW) {
                $("#createDateTime").val(json.createDateTime);
            }
            if (json.executeKubun === EXECUTE_KUBUN_PREVIEW) {
                if (json.resultCode === CODE_SUCCESSFUL) {
                    var xFuncSuccess = function () {
                        as_waitTbp250(json);
                    };
                    //履歴レイヤ表示
                    as_loadHistoryLayer(aspit.getFormData(searchForm, null, null), true, true, xFuncSuccess);
                }
            } else {
                //待ち合わせ（プレビュー以外）
                setTimeout(function () {
                    as_waitTbp250(json);
                }, 5000);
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

/**
 * TBP250バッチ待ち合わせ処理（警告者一覧バッチ）。
 *
 * @param {Object} jsonOfWaiting
 * @typedef {Object} jsonOfWaiting
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} batchId
 * @property {string} shoriId
 * @property {string} createDateTime
 * @property {number} executeKubun
 */
function as_waitTbp250(jsonOfWaiting) {
    if (jsonOfWaiting.resultCode === CODE_SUCCESSFUL) {
        //待ち合わせ
        var xMergeData = [
            {"name": "batchId", "value": jsonOfWaiting.batchId},
            {"name": "shoriId", "value": jsonOfWaiting.shoriId},
            {"name": "createDateTime", "value": searchForm.createDateTime.value},
            {"name": "fcmode", "value": searchForm.fcmode.value},
            {"name": "paging_pageNumber", "value": 1},
            {"name": "paging_pageKey", "value": 0},
            {"name": "paging_displayEmployeeCode", "value": 0},
            {"name": "executeKubun", "value": jsonOfWaiting.executeKubun}
        ];
        var xData = aspit.getFormData(null, xMergeData, null);
        aspit.ajaxJSON({
            name: "as_waitTbp250"
            , url: URL_WAIT_TBP_250
            , data: xData
            , success: function (json) { // 正常系処理
                if (json.executeKubun === EXECUTE_KUBUN_PREVIEW) {
                    if ($("#layerLevel1Container").css("display") === "block") {
                        if (json.status < 100) {
                            $("#shoriStatus_" + jsonOfWaiting.shoriId).text("処理中(" + json.status + "/3)");
                            //毎秒更新チェック
                            window.setTimeout(function () {
                                as_waitTbp250(jsonOfWaiting);
                            }, 1000);
                        } else {
                            //出力履歴再読み込み
                            as_loadHistoryLayer(aspit.getFormData(searchForm, null, null), false, true);
                        }
                    }
                } else {
                    if (json.status < 100) {
                        //待ち合わせ続行
                        window.setTimeout(function () {
                            as_waitTbp250(jsonOfWaiting);
                        }, 1000);
                    } else {
                        if (json.resultCode === CODE_SUCCESSFUL) {
                            if (json.executeKubun === EXECUTE_KUBUN_SEARCH) {
                                //明細読み込み
                                as_loadMeisai(aspit.getFormData(searchForm, xMergeData, null));
                            } else {
                                //帳票出力
                                as_outputReport(json.fileName);
                            }
                        } else {
                            //エラー
                            asShowMainMessage(aspit.lfToBr(json.resultMessage));
                            //処理待ち画像非表示化
                            aspit.closeLoadingWait();
                        }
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
        asShowMainMessage(aspit.lfToBr(jsonOfWaiting.resultMessage));
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    }
}

//endregion

//region preview用の関数（帳票生成処理）

/**
 * previewボタン押下時処理。
 */
function asOnClick_preview() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_SearchCriteria()) {
        return;
    }
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //選択企業、選択店舗の名称を取得
    asSetHiddenSelectedKigyoTenpo();

    //警告絞り込みの有無を取得
    asSetHiddenSelectedWarning();

    //選択警告を文字列に変換して保持
    asSetHiddenSelectedWarningCsv();

    //クッキー値保存
    aspit.saveCookie("searchCriteria", $("input[name=searchCriteria]:checked").val());
    aspit.saveCookie("displayKubun", $("input[name=displayKubun]:checked").val());
    aspit.saveCookie("displayOrder", $("input[name=displayOrder]:checked").val());
    aspit.saveCookie("overtimeWriteMethod", $("input[name=overtimeWriteMethod]:checked").val());

    //従業員名の表示クリア
    $("#employeeName").empty();

    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //明細Div・メッセージを非表示化
    $("#resultContainer").hide();
    $("#commandDownload").addClass("display-none");
    asHideMainMessage();

    var xMergeData = [
        {"name": "executeKubun", "value": EXECUTE_KUBUN_PREVIEW}
    ];

    //Exe起動処理要求
    as_kickExeTbp250(aspit.getFormData(searchForm, xMergeData, null));
}

//endregion

//region loadHistoryLayer用の関数（履歴レイヤ）

/**
 * loadHistoryLayerボタン押下時処理。
 */
function asOnClick_loadHistoryLayer() {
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
    as_loadHistoryLayer(aspit.getFormData(searchForm, null, null), false, false);
}

/**
 * 履歴レイヤ表示処理。
 *
 * @param {object} vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {bool}   isProcessing 処理中フラグ
 * @param {bool}   isPreview    プレビューで呼び出しか否か
 * @param {function} vFuncSuccess  成功時実行処理
 */
function as_loadHistoryLayer(vData, isProcessing, isPreview, vFuncSuccess) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    asHideHistoryLayerMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadHistoryLayer"
        , url: URL_LOAD_HISTORY_LAYER
        , data: vData
        , success: function () {
            var resultCode = $("#resultCode_loadHistoryLayer").val() - 0;
            initialize_loadHistoryLayer(resultCode, isProcessing, isPreview);
            if (vFuncSuccess) {
                vFuncSuccess();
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

// 履歴レイヤを開いた時刻
var openTimestamp_loadHistoryLayer;

/**
 * 履歴レイヤの初期化処理。
 *
 * @param {numeric} resultCode   結果コード
 * @param {bool}    isProcessing 処理中フラグ
 * @param {bool}    isPreview    プレビューで呼び出しか否か
 */
function initialize_loadHistoryLayer(resultCode, isProcessing, isPreview) {
    var xLayerLevel = 1;
    switch (resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
            //グローバル変数に格納
            openTimestamp_loadHistoryLayer = $("#openTimestamp_loadHistoryLayer").val();

            //レイヤを初期化して表示
            asHideHistoryLayerMessage();
            $("#periodMessage").removeClass("display-none");
            if (isPreview) {
                if (isProcessing) {
                    $("#downloadMessage").removeClass("display-none");
                } else {
                    $("#downloadMessage").addClass("display-none");
                }
            }
            aspit.openLayer(xLayerLevel);

            // 処理中データが存在する場合１分毎に再表示
            if (isProcessing) {
                setTimeout(function () {
                    // 出力履歴レイヤを表示し続けているとき
                    if ($("#layerLevel1Container").css("display") === "block" && openTimestamp_loadHistoryLayer === $("#openTimestamp_loadHistoryLayer").val()) {
                        var progress = !$("#progressMessage_loadHistoryLayer").hasClass("display-none");
                        as_loadHistoryLayer(aspit.getFormData(null, null, null), isProcessing, isPreview, progress);
                    }
                }, 60000);
            }
            break;
        case CODE_NO_RECORD_OUTPUT_HISTORY:
            aspit.openLayer(xLayerLevel);
            asShowHistoryLayerMessage(getAspitMessage(CODE_NO_RECORD_OUTPUT_HISTORY));
            break;
        case CODE_SQL_TIMEOUT:
            aspit.openLayer(xLayerLevel);
            asShowHistoryLayerMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            aspit.openLayer(xLayerLevel);
            asShowHistoryLayerMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param {string} vMessage 指定メッセージ
 */
function asShowHistoryLayerMessage(vMessage) {
    $("#messageText_loadHistoryLayer").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadHistoryLayer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 */
function asHideHistoryLayerMessage() {
    $("#messageText_loadHistoryLayer").empty();
    $("#messageContainer_loadHistoryLayer").addClass("display-none");
}

//endregion

//region 帳票出力処理

/**
 * データ出力ボタン押下時処理。
 *
 * @param vExecuteKubun
 */
function asOnClick_outputReport(vExecuteKubun) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //選択企業、選択店舗の名称を取得
    asSetHiddenSelectedKigyoTenpo();

    //警告絞り込みの有無を取得
    asSetHiddenSelectedWarning();

    var xMergeData = [
        {"name": "executeKubun", "value": vExecuteKubun}
    ];

    //Exe起動処理要求
    as_kickExeTbp250(aspit.getFormData(meisaiForm, xMergeData, null));
}

/**
 * 帳票出力処理
 *
 * @param {string} vFileName 帳票PDFファイル名
 */
function as_outputReport(vFileName) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    if (aspit.isEdge()) {
        //PDFダウンロード
        asDownloadFile("pdf", vFileName, 0);
    } else {
        //PDF表示
        asPreviewPdf(vFileName);
    }

    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}


/**
 * PDFファイルを表示する。
 *
 * @param {string} vFileName 対象ファイルのパス
 */
function asPreviewPdf(vFileName) {
    aspit.showFileServerPdf(vFileName, "警告者一覧");
}

//endregion

//region 警告再計算処理

/**
 * 警告再計算ボタン押下時処理。
 */
function asOnClick_recalculate() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_SearchCriteria()) {
        return;
    }
    if (!afValidate_recalculate()) {
        return;
    }

    //選択企業、選択店舗の名称を取得
    asSetHiddenSelectedKigyoTenpo();

    //警告絞り込みの有無を取得
    asSetHiddenSelectedWarning();

    //選択警告を文字列に変換して保持
    asSetHiddenSelectedWarningCsv();

    //従業員名の表示クリア
    $("#employeeName").empty();

    var xMergeData = [
        {"name": "executeKubun", "value": EXECUTE_KUBUN_SEARCH}
    ];

    //Exe起動処理要求
    as_kickExeTbp280(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 警告再計算前のチェック処理。
 */
function afValidate_recalculate() {
    var $kigyo = $("#kigyo");
    var $tenpo = $("#tenpo");
    var xTenpoSelectedFlg = $tenpo.val() !== "0";
    var xFcMode = $("#fcmode").val();

    switch (xFcMode) {
        case FC_SEE:
        case FC_SER:
            if ($kigyo.val() === "0") {
                alert("企業を指定してください。");
                return false;
            }
            break;
        case FC_SVR:
            if (!xTenpoSelectedFlg) {
                alert("店舗を指定してください。");
                return false;
            }
            break;
    }

    //現在日付と開始日を比較
    var xStartDateStr;
    switch ($("input[name=searchCriteria]:checked").val()) {
        case "1":
            //日付指定
            xStartDateStr = aspit.getDateByPrefix("targetDate");
            break;
        case "2":
            //月度指定
            xStartDateStr = $("#targetGetsudo_Y").val() + "/" + $("#targetGetsudo_M").val() + "/1";
            break;
        case "3":
            //範囲指定
            xStartDateStr = aspit.getDateByPrefix("targetDate");
            break;
    }
    var xStartDate = new moment(xStartDateStr);
    var xTwoMonthAgo = new moment().subtract(2, "months");

    if (!xTenpoSelectedFlg) {
        if (xStartDate.isBefore(xTwoMonthAgo)) {
            alert("処理開始日が２か月より過去となる場合は店舗を選択してください。");
            return false;
        } else {
            return confirm("店舗が「全ての店舗」の場合、警告再計算処理に時間がかかる事がありますがよろしいですか？");
        }
    }

    return confirm("警告再計算処理を実行します。よろしいですか？");
}

//endregion

//region TBP280バッチ起動

/**
 * TBP280バッチ起動（労働時間集計バッチ）。
 *
 * ※再計算処理１。
 *
 * @param {object} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_kickExeTbp280(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //明細Div・メッセージを非表示化
    $("#resultContainer").hide();
    $("#commandDownload").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_kickExeTbp280"
        , url: URL_KICK_EXE_TBP_280
        , data: vData
        , success: function (json) { // 正常系処理
            // 待ち合わせ（初回は5秒）
            setTimeout(function () {
                as_waitTbp280(json);
            }, 5000);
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
 * TBP280バッチ待ち合わせ処理（労働時間集計バッチ）。
 *
 * ※再計算処理待ち合わせ１。
 *
 * @param {Object} jsonOfWaiting
 * @typedef {Object} jsonOfPdf
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} batchId
 * @property {string} executeControlKubun
 * @property {string} summaryPeriodFrom
 * @property {string} kigyoCode
 * @property {string} tenpoCode
 * @property {string} shainCode
 */
function as_waitTbp280(jsonOfWaiting) {
    if (jsonOfWaiting.resultCode === CODE_SUCCESSFUL) {
        //待ち合わせ
        var xMergeData = [
            {"name": "batchId", "value": jsonOfWaiting.batchId},
            {"name": "executeControlKubun", "value": jsonOfWaiting.executeControlKubun},
            {"name": "warningStartDate", "value": jsonOfWaiting.summaryPeriodFrom},
            {"name": "kigyoCode", "value": jsonOfWaiting.kigyoCode},
            {"name": "tenpoCode", "value": jsonOfWaiting.tenpoCode},
            {"name": "shainCode", "value": jsonOfWaiting.shainCode}
        ];
        var xData = aspit.getFormData(null, xMergeData, null);
        aspit.ajaxJSON({
            name: "as_waitTbp280"
            , url: URL_WAIT_TBP_280
            , data: xData
            , success: function (json) { // 正常系処理
                switch (json.resultCode) {
                    case CODE_SUCCESSFUL:
                        //Tbp290起動
                        as_kickExeTbp290(xData);
                        break;
                    case CODE_PROCESSING:
                        //待ち合わせ続行
                        window.setTimeout(function () {
                            as_waitTbp280(jsonOfWaiting);
                        }, 5000);
                        break;
                    default:
                        //エラー
                        asShowMainMessage(json.resultMessage);
                        //処理待ち画像非表示化
                        aspit.closeLoadingWait();
                        break;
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
        asShowMainMessage(jsonOfWaiting.resultMessage);
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    }
}

//endregion

//region TBP290バッチ起動

/**
 * TBP290バッチ起動（労働時間警告バッチ）。
 *
 * ※再計算処理２。
 *
 * @param {object} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_kickExeTbp290(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_kickExeTbp290"
        , url: URL_KICK_EXE_TBP_290
        , data: vData
        , success: function (json) { // 正常系処理
            // 待ち合わせ（初回は5秒）
            setTimeout(function () {
                as_waitTbp290(json);
            }, 5000);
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
 * TBP290バッチ待ち合わせ処理（労働時間警告バッチ）。
 *
 * ※再計算処理待ち合わせ２。
 *
 * @param {Object} jsonOfWaiting
 * @typedef {Object} jsonOfWaiting
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} batchId
 */
function as_waitTbp290(jsonOfWaiting) {
    if (jsonOfWaiting.resultCode === CODE_SUCCESSFUL) {
        //待ち合わせ
        var xMergeData = [
            {"name": "batchId", "value": jsonOfWaiting.batchId},
            {"name": "executeKubun", "value": EXECUTE_KUBUN_SEARCH}
        ];
        var xData = aspit.getFormData(null, xMergeData, null);
        aspit.ajaxJSON({
            name: "as_waitTbp290"
            , url: URL_WAIT_TBP_290
            , data: xData
            , success: function (json) { // 正常系処理
                switch (json.resultCode) {
                    case CODE_SUCCESSFUL:
                        //明細読み込み
                        as_kickExeTbp250(aspit.getFormData(searchForm, xMergeData, null));
                        break;
                    case CODE_PROCESSING:
                        //待ち合わせ続行
                        window.setTimeout(function () {
                            as_waitTbp290(jsonOfWaiting);
                        }, 5000);
                        break;
                    default:
                        //エラー
                        asShowMainMessage(json.resultMessage);
                        //処理待ち画像非表示化
                        aspit.closeLoadingWait();
                        break;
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
        asShowMainMessage(jsonOfWaiting.resultMessage);
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    }
}

//endregion

//region ダウンロード処理

/**
 * downloadボタン押下時処理。
 */
function asOnClick_download() {
    //入力内容を検証する
    if (!afValidate_kickExeDownload()) {
        return;
    }

    //ダウンロード用Exe起動処理要求
    as_kickExeDownload(aspit.getFormData(searchForm, null, null));
}

/**
 * ダウンロード用の条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_kickExeDownload() {
    if (!afValidate_SearchCriteria()) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * ダウンロード用Exe起動処理。
 *
 * @param {object} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_kickExeDownload(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_kickExeDownload"
        , url: URL_KICK_EXE_DOWNLOAD
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                // 待ち合わせ（初回は5秒）
                setTimeout(function () {
                    as_waitDownload(json);
                }, 5000);
            } else {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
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

/**
 * waitDownloadの処理。
 *
 * @param {Object} jsonOfWaiting
 * @typedef {Object} jsonOfWaiting
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} shoriId
 * @property {string} batchId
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
            if (json.status < 100) {
                //待ち合わせ続行
                window.setTimeout(function () {
                    as_waitDownload(jsonOfPdf);
                }, 1000);
            } else {
                if (json.resultCode === CODE_SUCCESSFUL) {
                    //ファイルダウンロード
                    asDownloadFile("csv", "", json.shoriId);
                } else {
                    //エラー
                    asShowMainMessage(getAspitMessage(CODE_DOWNLOAD_FAILED));
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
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

//region ページング関係の処理

/**
 * ページ移動処理
 *
 * @param {int} vPageNumber ページ番号
 */
function asPageMovement(vPageNumber) {
    var xMergeData = [
        {"name": "paging_pageNumber", "value": vPageNumber},
        {"name": "paging_pageKey", "value": 0},
        {"name": "paging_displayEmployeeCode", "value": 0}
    ];
    as_loadMeisai(aspit.getFormData(meisaiForm, xMergeData, null));
}

/**
 * meisaiTenpoListセレクタ変更時処理
 */
function asChange_meisaiTenpoList() {
    var xMergeData = [
        {"name": "paging_pageNumber", "value": 0},
        {"name": "paging_pageKey", "value": $("#meisaiTenpoList :selected").val() - 0},
        {"name": "paging_displayEmployeeCode", "value": 0}
    ];
    as_loadMeisai(aspit.getFormData(meisaiForm, xMergeData, null));
}

/**
 * meisaiEmployeeListセレクタ変更時処理
 */
function asChange_meisaiEmployeeList() {
    var xMergeData = [
        {"name": "paging_pageNumber", "value": 0},
        {"name": "paging_pageKey", "value": $("#meisaiTenpoList :selected").val() - 0},
        {"name": "paging_displayEmployeeCode", "value": $("#meisaiEmployeeList :selected").val() - 0}
    ];
    as_loadMeisai(aspit.getFormData(meisaiForm, xMergeData, null));
}

/**
 * loadMeisai用のページネーション開始処理。
 *
 * @param {object} vObj           押下ボタン<img> or 選択変更<select>
 * @param {string} vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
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

//endregion

//region 複数のメソッドで使われる共通処理

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_SearchCriteria() {
    switch ($("input[name=searchCriteria]:checked").val()) {
        case "1":
            //日付指定
            if (!aspit.validateDateByPrefix("targetDate", "対象期間", true, false)) {
                return false;
            }
            break;
        case "2":
            //月度指定
            if (!aspit.validateDateByPrefix("targetGetsudo", "対象期間", true, false)) {
                return false;
            }
            break;
        case "3":
            //範囲指定
            if (!aspit.validateDateByPrefix("targetDateFrom", "対象期間(開始)", true, false)) {
                return false;
            }
            if (!aspit.validateDateByPrefix("targetDateTo", "対象期間(終了)", true, false)) {
                return false;
            }
            //大小チェック
            if (!aspit.validateCompareDateByPrefix("targetDateFrom", "targetDateTo", "対象期間")) {
                return false;
            }
            //範囲チェック（１か月以内）
            var xStart = moment(aspit.getDateByPrefix("targetDateFrom"));
            var xEnd = moment(aspit.getDateByPrefix("targetDateTo"));
            xStart.add(1, "months").add(-1, "days");
            if (xStart.isBefore(xEnd)) {
                alert(getAspitMessage(CODE_VALIDATE_RANGE_DATE, "対象期間", "１か月"));
                aspit.setFocus($("#targetDateFrom_Y"));
                return false;
            }
            break;
    }

    //従業員コード：数値チェック(8,0)
    var $employee = $("#displayEmployeeCode");
    if (!aspit.validateNumericCode1($employee, "従業員", 8)) {
        return false;
    }

    //企業指定チェック
    var xFcMode = $("#fcmode").val();
    if (xFcMode === FC_SEE || xFcMode === FC_SER) {
        if ($employee.val()) {
            if ($("#kigyo").val() === "0") {
                alert("従業員指定時は企業を選択してください。");
                return false;
            }
        }
    }

    //警告表示条件チェック
    if (!asValidate_WarningList()) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "警告表示条件"));
        return false;
    }

    //チェックOK
    return true;
}

/**
 * 警告表示条件チェック処理
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function asValidate_WarningList() {
    var $idList = $("#outputCriteriaTable select.selectWarningList").map(function () {
        return $(this).prop("id");
    });
    //警告表示条件に1件でも選択無しがある場合NG
    for (var index = 0; index < $idList.length; index++) {
        if ($("#" + $idList[index]).val() === null) {
            return false;
        }
    }
    //警告表示条件がすべて「未選択」のみの場合NG
    var unselectedAllFlg = true;
    for (index = 0; index < $idList.length; index++) {
        var selectedValues = $("#" + $idList[index]).val();
        if (selectedValues.length > 1) {
            unselectedAllFlg = false;
            break;
        }
        if (selectedValues[0] !== "-1") {
            unselectedAllFlg = false;
            break;
        }
    }
    if (unselectedAllFlg) {
        aspit.setFocus($("#" + $idList[0]));
        return false;
    }

    //チェックOK
    return true;
}

/**
 * 選択企業と選択店舗の名称を取得してhiddenにセットする。
 */
function asSetHiddenSelectedKigyoTenpo() {
    if ($("#kigyo").length) {
        $("#hidSelectedKigyoName").val($("#kigyo :selected").text());
    }
    if ($("#tenpo").length) {
        $("#hidSelectedTenpoName").val($("#tenpo :selected").text());
    }
}

/**
 * 警告絞り込みの有無を取得してhiddenにセットする。
 */
function asSetHiddenSelectedWarning() {
    var unselectedCategory = false;
    var categoryName = "";
    var $hidSelectWarning = $("#hidSelectedWarning");
    $hidSelectWarning.val("全て");
    var $idList = $("#outputCriteriaTable select.selectWarningList").map(function () {
        return $(this).prop("id");
    });
    for (var index = 0; index < $idList.length; index++) {
        var $warningSelector = $("#" + $idList[index]);
        var selectedValues = $warningSelector.val();
        if (selectedValues.indexOf("0") >= 0) {
            //「全て」選択時
            if (!categoryName) {
                categoryName = $(".span-category-name")[index].innerText;
            }
            continue;
        }
        if (selectedValues.slice(-1)[0] === "-1") {
            //「未選択」のみ選択時
            unselectedCategory = true;
            continue;
        }
        //選択された警告内容をhiddenに書き込み
        $hidSelectWarning.val("絞り込み有 (" + $warningSelector.find("option:selected:last").text() + ") 他");
        return;
    }
    if (unselectedCategory) {
        //選択された警告が無く、未選択の警告カテゴリがある場合
        $hidSelectWarning.val("絞り込み有 (" + categoryName + ") 他");
    }
}

/**
 * 選択した警告をカンマ区切り文字列に変換してhiddenにセットする。
 */
function asSetHiddenSelectedWarningCsv() {
    var $hiddenIdList = $("#outputCriteriaTable .selectedWarningCsv").map(function () {
        return $(this).prop("id");
    });
    var $selectIdList = $("#outputCriteriaTable select.selectWarningList").map(function () {
        return $(this).prop("id");
    });
    for (var index = 0; index < $hiddenIdList.length; index++) {
        var $hidSelectedWarningCsv = $("#" + $hiddenIdList[index]);
        var $warningList = $("#" + $selectIdList[index]);
        $hidSelectedWarningCsv.val($warningList.val().join(","));
    }
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisai_loadMeisai() {
    var $obj;
    var detailCount = $("#detailCount").val() - 0;
    var xIdx;
    for (xIdx = 0; xIdx < detailCount; xIdx++) {
        //名称：最大長チェック(最大30桁)
        $obj = $("#name_" + xIdx);
        if (!aspit.validateMaxLength($obj, "名称", 30)) {
            return false;
        }

        //数量：数値チェック(整数8桁・最小値・最大値)
        $obj = $("#amount_" + xIdx);
        if (!aspit.validateNotEmpty($obj, "数量")) {
            return false;
        }
        if (!aspit.validateNumeric($obj, "数量", 8, 0, minAmount, maxAmount)) {
            return false;
        }

        //倍率：数値チェック(整数4桁,小数3桁)
        $obj = $("#rate_" + xIdx);
        if (!aspit.validateNotEmpty($obj, "倍率")) {
            return false;
        }
        if (!aspit.validateNumeric($obj, "倍率", 4, 3)) {
            return false;
        }

        //ファイル名：最大長チェック(最大100桁)
        $obj = $("#fileName_" + xIdx);
        if (!aspit.validateFileName($obj, "ファイル名", 100)) {
            return false;
        }
    }

    //チェックOK
    return true;
}


/**
 * ダウンロードファイルを取得する。
 *
 * @param {string} vFileFormat "pdf" or "csv"
 * @param {string} vFileName   対象ファイル名（PDFダウンロード用）
 * @param {number} vShoriId    処理ID（CSVダウンロード用）
 */
function asDownloadFile(vFileFormat, vFileName, vShoriId) {
    switch (vFileFormat) {
        case "pdf":
            downloadFileForm.fileFormat.value = "pdf";
            downloadFileForm.fileName.value = vFileName;
            downloadFileForm.shoriId.value = "";
            downloadFileForm.submit();
            break;
        case "csv":
            downloadFileForm.fileFormat.value = "csv";
            downloadFileForm.fileName.value = "";
            downloadFileForm.shoriId.value = vShoriId;
            downloadFileForm.submit();
            break;
    }
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region gotoTbr020用の関数（勤怠一覧表(TBR020)への画面遷移）

/**
 * gotoTbr020ボタン押下時処理。
 */
function asOnClick_goToTbr020() {
    if (afConfirmForPageClosing()) {
        pageMoveToTbr020Form.submit();
    }
}

//endregion

//region gotoTbr040用の関数（勤怠集計表(TBR040)への画面遷移）

/**
 * gotoTbr040ボタン押下時処理。
 */
function asOnClick_goToTbr040() {
    if (afConfirmForPageClosing()) {
        pageMoveToTbr040Form.submit();
    }
}

//endregion
