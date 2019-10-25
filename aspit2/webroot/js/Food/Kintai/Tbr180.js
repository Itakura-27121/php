/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_INSERT_CHECK_MEISAI: false */
/*global URL_INSERT_MEISAI: false */
/*global URL_UPDATE_CHECK_MEISAI: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_INSERT_OUTPUT_LOG: false */
/*global URL_UPDATE_CHECK_OUTPUT_LOG: false */
/*global URL_LOAD_LAYER_OUTPUT_LOG: false */
/*global URL_LOAD_MEISAI_SHAIN_LIST: false */
/*global URL_INSERT_REPORT: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global DEFAULT_DATE: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} fcMode
 * @property {Object} workUserType
 * @property {Object} searchType
 * @property {Object} dateMethod
 * @property {Object} displayTargetData
 * @property {Object} kanriKubunConditions
 * @property {Object} shoriId
 * @property {Object} view03Close
 * @property {Object} view03First
 * @property {Object} pageNumber
 */

/**
 * 明細フォームの要素定義
 *
 * @typedef {Object} meisaiForm
 * @property {Object} pageNumber
 */

/**
 * ダウンロードファイルフォームの要素定義
 *
 * @typedef {Object} downloadFileForm
 * @property {Object} fileName
 * @property {Object} isFileServer
 */

/**
 * 「タイムカード」画面用JavaScriptファイル
 *
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */

//DateObj
var dateTargetDate;
var dateTargetDateFrom;
var dateTargetDateTo;
//セレクトボックス用のDeferredインタフェース
var dfd_kigyo;
var dfd_tenpo;
var dfd_busho;
var dfd_kanriKubun;
var dfd_kanriKubun1;
var dfd_kanriKubun2;
var dfd_kanriKubun3;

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

//region 共通定義の上書き関数

/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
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
            case "commandPreview":
                //プレビュー（コマンドリスト）
                asOnClick_loadLayerOutputLog(OUTPUT_TYPE_PREVIEW);
                break;
            case "commandOutputLog":
                //出力履歴（コマンドリスト）
                asOnClick_loadLayerOutputLog(OUTPUT_TYPE_HISTORY);
                break;
            case "commandConfigurePdf":
                //帳票設定（コマンドリスト）
                aspit.openConfigurePdfLayer();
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
            case "img_targetDate_calender":
                //年月日（抽出条件コンテンツ・カレンダー） '%>
                dateTargetDate.openCalendar();
                break;
            case "img_targetDateFrom_calender":
                //対象期間From（抽出条件コンテンツ・カレンダー） '%>
                dateTargetDateFrom.openCalendar();
                break;
            case "img_targetDateTo_calender":
                //対象期間To（抽出条件コンテンツ・カレンダー） '%>
                dateTargetDateTo.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_insertMeisai();
                break;
            case "pagePrev":
                //前のデータ（明細部）
                asOnClickPagePrev();
                break;
            case "pageNext":
                //次のデータ（明細部）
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
    dateTargetDate = aspit.getDateObj("targetDate", "年月日");
    dateTargetDate.minYear = MIN_YEAR;
    dateTargetDate.maxYear = MAX_YEAR;
    dateTargetDate.layerLevel = 1;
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
    var $kigyo = $("#kigyo");
    var $tenpo = $("#tenpo");
    var $busho = $("#busho");
    //企業セレクト用
    if ($kigyo.length) {
        var kigyoCriteriaFactory = function () {
            return {};
        };
        dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, null, false, [{
            value: "0",
            text: "全ての企業"
        }]);
    } else {
        dfd_kigyo = aspit.createDummyDeferred();
    }
    //店舗セレクト用
    var tenpoCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        return {
            "kigyoCode": kigyoCode
        };
    };
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての店舗"
    }]);
    //部署セレクト用
    var bushoCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        var tenpoPKey = $tenpo.val();
        if (!tenpoPKey) {
            tenpoPKey = "";
        }
        return {
            "kigyoCode": kigyoCode,
            "tenpoPKey": tenpoPKey
        };
    };
    dfd_busho = aspit.createSelectboxDeferred("busho", "#busho", "pkey", "name", bushoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての部署"
    }]);
    //管理区分セレクト用
    var kanriKubunCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        return {
            "kigyoCode": kigyoCode
            , "pkey": 1
        };
    };
    var xKanriKubunPreData = [{
        value: "0",
        text: "全ての管理区分"
    }];
    dfd_kanriKubun = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun", "pkey", "name", kanriKubunCriteriaFactory, "0", false, xKanriKubunPreData);
    dfd_kanriKubun1 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun1", "pkey", "name", kanriKubunCriteriaFactory, "0", false, xKanriKubunPreData);
    dfd_kanriKubun2 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun2", "pkey", "name", kanriKubunCriteriaFactory, "0", false, xKanriKubunPreData);
    dfd_kanriKubun3 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun3", "pkey", "name", kanriKubunCriteriaFactory, "0", false, xKanriKubunPreData);

    /*--------------------
     * セレクトボックス連動設定
     */
    if ($kigyo.length) {
        //企業セレクトの変更イベント
        $(document).on("change", "#kigyo", function () {
            $("#kigyoName").val(jQuery("#kigyo").children(":selected").text());
            return jQuery.when(dfd_tenpo().then(function () {
                $tenpo.change();
            }), dfd_kanriKubun(), dfd_kanriKubun1(), dfd_kanriKubun2(), dfd_kanriKubun3());
        });
    }
    //店舗セレクトの変更イベント
    $(document).on("change", "#tenpo", function () {
        dfd_busho();
    });

    /*--------------------
     * 検索レイヤ表示用
     */
    //店舗検索レイヤ
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "pkey", "name", tenpoCriteriaFactory);
    //従業員検索レイヤ
    aspit.addTextSearchLayer("employee", "#idShainSearch", 1, "#employeeCode", "#employeeName", function () {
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
            "tenpoPkey": $tenpo.val(),
            "bushoCode": $busho.val()[0].substr(8, 4) - 0
        };
    });

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：年月日
    $(document).on("change", "#targetDate_Y, #targetDate_M, #targetDate_D", dateTargetDate.setWeekName);
    //検索フォーム：対象期間From
    $(document).on("change", "#targetDateFrom_Y, #targetDateFrom_M, #targetDateFrom_D", dateTargetDateFrom.setWeekName);
    //検索フォーム：対象期間To
    $(document).on("change", "#targetDateTo_Y, #targetDateTo_M, #targetDateTo_D", dateTargetDateTo.setWeekName);
    //検索フォーム：検索条件
    $(document).on("change", "input[name=searchType]", asChangeSearchType);
    //検索フォーム：日付指定
    $(document).on("change", "input[name=dateMethod]", asChangeDateMethod);
    //検索フォーム：管理区分条件
    $(document).on("change", "#searchForm input[name=kanriKubunConditions]", asChangeKanriKubunConditions);
    //検索フォーム：数値入力レイヤ（※タブレットの場合のみ）
    if ($("#device").val() === "tablet") {
        var $employeeCode = $("#employeeCode");
        if (!aspit.bindInputNumber($employeeCode, $employeeCode, "従業員コード", 8)) {
            alert("数値入力の紐づけ失敗");
        }
        $employeeCode.attr("readonly", true);
        $employeeCode.on("focus", function () {
            $employeeCode.blur();
        });

        var $targetGetsudo_Y = $("#targetGetsudo_Y");
        if ($targetGetsudo_Y.attr("type") === "text") {
            if (!aspit.bindInputNumber($targetGetsudo_Y, $targetGetsudo_Y, "対象期間(月度)", 4)) {
                alert("数値入力の紐づけ失敗");
            }
            $targetGetsudo_Y.attr("readonly", true);
            $targetGetsudo_Y.on("focus", function () {
                $targetGetsudo_Y.blur();
            });
        }

        var targetDate_Y = $("#targetDate_Y");
        if (targetDate_Y.attr("type") === "text") {
            if (!aspit.bindInputNumber(targetDate_Y, targetDate_Y, "年月日", 4)) {
                alert("数値入力の紐づけ失敗");
            }
            targetDate_Y.attr("readonly", true);
            targetDate_Y.on("focus", function () {
                targetDate_Y.blur();
            });
        }

        var $targetDateFrom_Y = $("#targetDateFrom_Y");
        if ($targetDateFrom_Y.attr("type") === "text") {
            if (!aspit.bindInputNumber($targetDateFrom_Y, $targetDateFrom_Y, "対象期間(FROM)", 4)) {
                alert("数値入力の紐づけ失敗");
            }
            $targetDateFrom_Y.attr("readonly", true);
            $targetDateFrom_Y.on("focus", function () {
                $targetDateFrom_Y.blur();
            });
        }

        var $targetDateTo_Y = $("#targetDateTo_Y");
        if ($targetDateTo_Y.attr("type") === "text") {
            if (!aspit.bindInputNumber($targetDateTo_Y, $targetDateTo_Y, "対象期間(TO)", 4)) {
                alert("数値入力の紐づけ失敗");
            }
            $targetDateTo_Y.attr("readonly", true);
            $targetDateTo_Y.on("focus", function () {
                $targetDateTo_Y.blur();
            });
        }
    }

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部フォーム：店舗リスト変更<select>の変更イベント
    $(document).on("change", "#meisaiTenpoList", function () {
        asGetMeisaiShainList(true);
    });
    //明細部フォーム：社員リスト変更<select>の変更イベント
    $(document).on("change", "#meisaiShainList", function () {
        asChangeShainList();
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
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }
    //クッキー値の適用
    $("#datemethod-" + aspit.loadCookie("dateMethod", 1)).prop("checked", true);
    if ($("#shainKubun").length) {
        $("#shainkubun-" + aspit.loadCookie("shainKubun", 2)).prop("checked", true);
    }
    $("#displaytargetdata-" + aspit.loadCookie("displayTargetData", 1)).prop("checked", true);
    //表示制御
    asToggleSearchBlock(true);
    dateTargetDate.setWeekName();
    dateTargetDateFrom.setWeekName();
    dateTargetDateTo.setWeekName();
    asChangeSearchType();
    asChangeDateMethod();
    asChangeKanriKubunConditions();
    $("#employeeName").empty();

    //セレクトボックス全部クリア
    $("#kigyo, #tenpo, #busho, #kanriKubun").empty();
    //セレクトボックス初期化処理
    if ($(searchForm.fcMode).val() === "1" || $(searchForm.fcMode).val() === "2") {
        //企業初期化
        //->店舗＆管理区分初期化
        //->部署初期化
        //->処理待ち画像非表示化
        dfd_kigyo()
            .then(function () {
                return jQuery.when(dfd_tenpo().then(function () {
                    return jQuery.when(dfd_busho());
                }), dfd_kanriKubun(), dfd_kanriKubun1(), dfd_kanriKubun2(), dfd_kanriKubun3());
            })
            .fail(function () {
                asShowCriticalErrorMessage(CODE_DB_ERROR);
            })
            .always(aspit.closeLoadingWait);
    } else {
        if ($(searchForm.workUserType).val() !== "4") {
            //店舗初期化
            //->管理区分初期化
            //->部署初期化
            //->処理待ち画像非表示化
            dfd_tenpo()
                .then(function () {
                    return jQuery.when(dfd_busho().then(function () {
                    }), dfd_kanriKubun(), dfd_kanriKubun1(), dfd_kanriKubun2(), dfd_kanriKubun3());
                })
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                })
                .always(aspit.closeLoadingWait);
        } else {
            //管理区分初期化
            //->部署初期化
            //->処理待ち画像非表示化
            dfd_busho()
                .then(function () {
                    return jQuery.when(dfd_kanriKubun(), dfd_kanriKubun1(), dfd_kanriKubun2(), dfd_kanriKubun3());
                })
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                })
                .always(aspit.closeLoadingWait);
        }
    }
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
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
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    //出力履歴を閉じる(再表示させない)ための制御
    $(searchForm.view03Close).val("1");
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
 * 検索条件の変更時処理。
 *
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function asChangeSearchType() {
    var $targetGetsudoArea = $("#targetGetsudo");
    var $targetDateArea = $("#targetDate");
    var $targetDateFromToArea = $("#targetDateFromTo");
    var $targetPeriod = $("#targetPeriod");
    var $commandPreview = $("#commandPreview");
    switch ($(searchForm.searchType).filter(":checked").val()) {
        case "1":
            //実績
            $targetPeriod.text("対象期間");
            $(searchForm.dateMethod).prop("disabled", false);
            $(searchForm.displayTargetData).prop("disabled", false);
            $targetDateArea.hide();
            asChangeDateMethod();
            $commandPreview.show();
            break;
        case "2":
            //打刻詳細(エラー含む)
            $targetPeriod.text("年月日");
            $(searchForm.dateMethod).prop("disabled", true);
            $(searchForm.displayTargetData).prop("disabled", true);
            $targetGetsudoArea.hide();
            $targetDateArea.show();
            $targetDateFromToArea.hide();
            var $hidTargetDate = $("#hidTargetDate");
            $("#targetDate_Y").val($hidTargetDate.val().substr(0, 4));
            $("#targetDate_M").val($hidTargetDate.val().substr(5, 2));
            $("#targetDate_D").val($hidTargetDate.val().substr(8, 2));
            $commandPreview.hide();
            break;
    }
}

/**
 * 日付指定の変更時処理。
 *
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function asChangeDateMethod() {
    var $targetGetsudoArea = $("#targetGetsudo");
    var $targetDateArea = $("#targetDateFromTo");
    switch ($(searchForm.dateMethod).filter(":checked").val()) {
        case "1":
            //月度指定
            $targetGetsudoArea.show();
            $targetDateArea.hide();
            break;
        case "2":
            //日付範囲指定
            $targetGetsudoArea.hide();
            $targetDateArea.show();
            break;
    }
}

/**
 * 管理区分条件の変更時処理。
 *
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function asChangeKanriKubunConditions() {
    var $kanriKubunConditionsOr = $("#kanriKubunConditionsOr");
    var $kanriKubunConditionsAnd = $("#kanriKubunConditionsAnd");
    switch ($(searchForm.kanriKubunConditions).filter(":checked").val()) {
        case "0":
            //OR
            $kanriKubunConditionsOr.show();
            $kanriKubunConditionsAnd.hide();
            break;
        case "1":
            //AND
            $kanriKubunConditionsAnd.show();
            $kanriKubunConditionsOr.hide();
            break;
    }
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

//endregion

//region insertMeisai用の関数

/**
 * 検索ボタン押下時処理。
 *
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function asOnClick_insertMeisai() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadMeisai()) {
        return;
    }

    //クッキー値保存(日付指定、従業員区分、表示対象データ)
    aspit.saveCookie("dateMethod", $("input[name=dateMethod]:checked").val());
    if ($("#shainKubun").length) {
        aspit.saveCookie("shainKubun", $("input[name=shainKubun]:checked").val());
    }
    aspit.saveCookie("displayTargetData", $("input[name=displayTargetData]:checked").val());

    //出力履歴ログに登録する検索条件をセット
    asSetCriteriaForHistoryLog();

    //従業員名の表示クリア
    $("#employeeName").empty();

    //登録処理前チェック
    $("#retryCount").val("0");
    searchForm.pageNumber.value = 1;
    as_insertCheckMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 登録実行処理前チェック処理(明細)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 */
function as_insertCheckMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#commandPreview, #commandOutputLog").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_insertCheckMeisai"
        , url: URL_INSERT_CHECK_MEISAI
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
                //検索条件入力部非表示化
                asToggleSearchBlock(false);
            } else {
                as_insertMeisai(vData);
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
 * 登録実行処理(明細)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function as_insertMeisai(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_insertMeisai"
        , url: URL_INSERT_MEISAI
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
                    {"name": "createDateTime", "value": json.createDateTime}
                ];
                window.setTimeout(function () {
                    as_updateCheckMeisai(aspit.getFormData(searchForm, xMergeData, null), OUTPUT_MEISAI);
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
 * 処理ステータス更新チェック処理(明細)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vKbn 処理区分(1:明細出力、2:帳票出力)
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 */
function as_updateCheckMeisai(vData, vKbn) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateCheckMeisai"
        , url: URL_UPDATE_CHECK_MEISAI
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
                    as_loadMeisai(vData);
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
                    as_updateCheckMeisai(vData, vKbn);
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
                    //検索条件入力部非表示化
                    asToggleSearchBlock(false);
                } else {
                    setTimeout(function () {
                        as_updateCheckMeisai(vData, vKbn);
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

//endregion

//region loadMeisai用の関数

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function afValidate_loadMeisai() {
    var $targetDateFrom_Y = $("#targetDateFrom_Y");
    var $targetDateFrom_M = $("#targetDateFrom_M");
    var $targetDateFrom_D = $("#targetDateFrom_D");
    var $targetDateTo_Y = $("#targetDateTo_Y");
    var $targetDateTo_M = $("#targetDateTo_M");
    var $targetDateTo_D = $("#targetDateTo_D");
    var $targetDate_Y = $("#targetDate_Y");
    var $targetDate_M = $("#targetDate_M");
    var $targetDate_D = $("#targetDate_D");

    //対象期間
    switch ($(searchForm.searchType).filter(":checked").val()) {
        case "1":
            //実績
            switch ($(searchForm.dateMethod).filter(":checked").val()) {
                case "1":
                    //月度指定
                    //管理者チェック
                    if (!asCheckTextYear("targetGetsudo_Y", "対象期間")) {
                        return false;
                    }
                    //未来日チェック
                    var $targetGetsudoY = $("#targetGetsudo_Y");
                    var getsudo = $targetGetsudoY.val() + "/" + $("#targetGetsudo_M").val();
                    if ($("#hidGetsudo").val() < getsudo) {
                        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_FUTURE, "対象期間"));
                        aspit.setFocus($targetGetsudoY);
                        return false;
                    }
                    break;
                case "2":
                    //日付範囲指定
                    var targetDateFrom = $targetDateFrom_Y.val() + "/" + ("0" + $targetDateFrom_M.val()).slice(-2) + "/" + ("0" + $targetDateFrom_D.val()).slice(-2);
                    var targetDateTo = $targetDateTo_Y.val() + "/" + ("0" + $targetDateTo_M.val()).slice(-2) + "/" + ("0" + $targetDateTo_D.val()).slice(-2);
                    //管理者チェック
                    if (!asCheckTextYear("targetDateFrom_Y", "対象期間From")) {
                        return false;
                    }
                    if (!asCheckTextYear("targetDateTo_Y", "対象期間To")) {
                        return false;
                    }
                    //日付妥当性チェック・未来日チェック
                    if (!aspit.validateDateByPrefix("targetDateFrom", "対象期間From", false, true)) {
                        return false;
                    }
                    if (!aspit.validateDateByPrefix("targetDateTo", "対象期間To", false, false)) {
                        return false;
                    }
                    if (targetDateTo > DEFAULT_DATE) {
                        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_FUTURE, "対象期間To"));
                        aspit.setFocus($targetDateTo_Y);
                        return false;
                    }
                    //日付大小チェック
                    if (!aspit.validateCompareDateByPrefix("targetDateFrom", "targetDateTo", "対象期間")) {
                        return false;
                    }
                    //範囲チェック(1ヶ月以内であること)
                    var jStart = new Date(targetDateFrom);
                    var jEnd = new Date(targetDateTo);
                    //一ヶ月たす
                    jStart.setMonth(jStart.getMonth() + 1);
                    //一日たす
                    jEnd.setDate(jEnd.getDate() + 1);
                    if (jStart < jEnd) {
                        alert("設定可能な日付の範囲を超えています。");
                        return false;
                    }
                    break;
            }
            break;
        case "2":
            //打刻詳細(エラー含む)
            var targetDate = $targetDate_Y.val() + "/" + ("0" + $targetDate_M.val()).slice(-2) + "/" + ("0" + $targetDate_D.val()).slice(-2);
            //管理者チェック
            if (!asCheckTextYear("targetDate_Y", "年月日")) {
                return false;
            }
            //日付妥当性チェック・未来日チェック
            if (!aspit.validateDateByPrefix("targetDate", "年月日", false, false)) {
                return false;
            }
            if (targetDate > DEFAULT_DATE) {
                alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_FUTURE, "年月日"));
                aspit.setFocus($targetDate_Y);
                return false;
            }
            break;
    }
    //部署名
    if (!$("#busho").val()) {
        alert("部署名を選択してください。");
        return false;
    }
    //管理区分
    if ($("input[name=kanriKubunConditions]:checked").val() === "0") {
        if (!$("#kanriKubun").val()) {
            alert("管理区分を選択してください。");
            return false;
        }
    }
    //従業員CD：数値チェック(8,0)
    if (!aspit.validateNumericCode1($("#employeeCode"), "従業員", 8)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * 管理者の場合の年のチェック
 *
 * @param vYearId
 * @param vYearName
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function asCheckTextYear(vYearId, vYearName) {
    var $vYearId = $("#" + vYearId);
    //全角から半角へ変更
    $vYearId.val(aspit.zenkakuToHankaku($vYearId.val()));
    //数値チェック
    if (!aspit.validateNumericCode1($vYearId, vYearName, 4)) {
        return false;
    }
    //範囲チェック
    var J_MIN_YEAR = 1900;
    var J_MAX_YEAR = 2999;
    var message = "1900～2999を入力してください。";
    if ($vYearId.val() < J_MIN_YEAR) {
        $vYearId.focus();
        alert(message);
        return false;
    }
    if (J_MAX_YEAR < $vYearId.val()) {
        $vYearId.focus();
        alert(message);
        return false;
    }

    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function as_loadMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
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
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function as_loadMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisai").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Div・コマンドボタンを表示
            $("#resultContainer").show();
            $("#commandPreview, #commandOutputLog").removeClass("display-none");

            //明細ヘッダ店舗名(select)をセット
            $("#meisaiTenpoList").val($("#hidSelectedTenpoPkey").val());
            asGetMeisaiShainList(false);

            searchForm.pageNumber.value = meisaiForm.pageNumber.value;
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
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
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
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function as_loadMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region insertOutputLog用の関数

/**
 * 登録実行処理(出力履歴)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vOutputType 出力タイプ(1:出力履歴、2:プレビュー)
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function as_insertOutputLog(vData, vOutputType) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_insertOutputLog"
        , url: URL_INSERT_OUTPUT_LOG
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
                    as_updateCheckOutputLog(aspit.getFormData(searchForm, null, null), vOutputType);
                }, 1000);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessageForOutputLog(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 処理ステータス更新チェック処理(出力履歴)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vOutputType 出力タイプ(1:出力履歴、2:プレビュー)
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 */
function as_updateCheckOutputLog(vData, vOutputType) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateCheckOutputLog"
        , url: URL_UPDATE_CHECK_OUTPUT_LOG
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
                            as_updateCheckOutputLog(vData, vOutputType);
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
                            as_loadLayerOutputLog(vData, vOutputType, "0");
                        }, waitTime);
                    } else {
                        setTimeout(function () {
                            as_loadLayerOutputLog(vData, vOutputType, "1");
                        }, waitTime);
                    }
                }
                $(searchForm.view03First).prop("value", "0");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessageForOutputLog(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadLayerOutputLog用の関数

/**
 * 出力履歴、プレビューボタン押下時処理。
 *
 * @param vOutputType 出力タイプ(1:出力履歴、2:プレビュー)
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function asOnClick_loadLayerOutputLog(vOutputType) {
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (vOutputType === OUTPUT_TYPE_PREVIEW) {
        //入力検索条件を検証する
        if (!afValidate_loadMeisai()) {
            return;
        }

        //クッキー値保存(日付指定、従業員区分、表示対象データ)
        aspit.saveCookie("dateMethod", $("input[name=dateMethod]:checked").val());
        if ($("#shainKubun").length) {
            aspit.saveCookie("shainKubun", $("input[name=shainKubun]:checked").val());
        }
        aspit.saveCookie("displayTargetData", $("input[name=displayTargetData]:checked").val());
    }

    //出力履歴ログに登録する検索条件をセット
    asSetCriteriaForHistoryLog();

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
    as_loadLayerOutputLog(aspit.getFormData(searchForm, null, null), vOutputType, "0");
}

/**
 * 出力履歴レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vOutputType 出力タイプ(1:出力履歴、2:プレビュー)
 * @param vLast EXE実行完了後の最後の再表示の場合は '1'
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function as_loadLayerOutputLog(vData, vOutputType, vLast) {
    if ($(searchForm.view03Close).val() === "1") {
        return;
    }
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessageForOutputLog();
    if (vOutputType === OUTPUT_TYPE_PREVIEW) {
        asHideMainMessage();
        $("#resultContainer").empty().hide();
    }
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerOutputLog"
        , url: URL_LOAD_LAYER_OUTPUT_LOG
        , data: vData
        , success: function () {
            as_InitializeLayerOutputLog(vOutputType);
            //出力履歴レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            if (vOutputType === OUTPUT_TYPE_PREVIEW && vLast !== "1") {
                as_insertOutputLog(vData, vOutputType);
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
 * 出力履歴レイヤ初期化処理。
 *
 * @param vOutputType 出力タイプ(1:出力履歴、2:プレビュー)
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 */
function as_InitializeLayerOutputLog(vOutputType) {
    switch ($("#resultCode_loadLayerOutputLog").val() - 0) {
        case CODE_SUCCESSFUL:
            asHideMainMessageForOutputLog();
            if (vOutputType === OUTPUT_TYPE_PREVIEW) {
                $("#downloadMessage").removeClass("display-none");
            }
            $("#periodMessage").removeClass("display-none");
            break;
        case CODE_NO_RECORD_OUTPUT_HISTORY:
            asShowMainMessageForOutputLog(getAspitMessage(CODE_NO_RECORD_OUTPUT_HISTORY));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessageForOutputLog(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            asShowMainMessageForOutputLog(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 */
function asShowMainMessageForOutputLog(vMessage) {
    $("#messageText_loadLayerOutputLog").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerOutputLog").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 */
function asHideMainMessageForOutputLog() {
    $("#messageText_loadLayerOutputLog").empty();
    $("#messageContainer_loadLayerOutputLog").addClass("display-none");
}

/**
 * 出力履歴ログに登録する検索条件をセットする。
 *
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 */
function asSetCriteriaForHistoryLog() {
    //選択された企業名を取得
    if ($("#kigyo").length) {
        $("#hidSelectedKigyoName").val($("#kigyo option:selected").text());
    }

    //選択された店舗名を取得
    if ($("#tenpo").length) {
        $("#hidSelectedTenpoName").val($("#tenpo option:selected").text());
    }

    //選択された部署名を取得
    var $busho = $("#busho option:selected");
    $busho.each(function () {
        if ($busho.length === 1) {
            $("#hidSelectedBushoName").val($(this).text());
        } else {
            if ($(this).val() === "0") {
                $("#hidSelectedBushoName").val($(this).text());
            } else {
                $("#hidSelectedBushoName").val($(this).text() + " 他" + ($busho.length - 1) + "部署");
            }
        }
        return false;
    });

    //選択された管理区分名を取得
    if ($(searchForm.kanriKubunConditions).filter(":checked").val() === "0") {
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
    $("#hidSelectedEmployeeName").val($("#employeeName").html());
}

/**
 * ダウンロードファイルを取得する。
 *
 * @param vFileName 対象ファイルのパス
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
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
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 */
function asPreviewPdf(vFileName) {
    aspit.showFileServerPdf(vFileName, "タイムカード");
}

//endregion

/**
 * 明細の社員リスト取得処理。
 *
 * @param vMovePage true:ページ移動する、false:ページ移動しない
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function asGetMeisaiShainList(vMovePage) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    var xMergeData = [
        {"name": "createDateTime", "value": $("#hidCreateDateTime_meisai").val()}
        ,
        {"name": "tenpo", "value": $("#meisaiTenpoList").val()}
        ,
        {"name": "searchType", "value": $("#hidSearchType").val()}
        ,
        {"name": "fcMode", "value": $("#fcMode").val()}
    ];
    var data = aspit.getFormData(null, xMergeData, null);

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asGetMeisaiShainList"
        , url: URL_LOAD_MEISAI_SHAIN_LIST
        , data: data
        , success: function (jsonData) { // 正常系処理
            //明細の社員リスト書き換え処理
            asRewriteMeisaiShainList(jsonData);
            if (vMovePage) {
                //ページ移動
                asChangeShainList();
            } else {
                //ヘッダ従業員(select)をセット
                $("#meisaiShainList").val($("#hidSelectedEmployeeCode").val());
            }
        }
        , error: function () { // Ajaxエラー時処理
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 明細の社員リスト書き換え処理。
 *
 * @param vData jsonデータ
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function asRewriteMeisaiShainList(vData) {
    var meisaiShainList = vData["meisaiShainList"];
    if (meisaiShainList) {
        var $meisaiShainList = jQuery("#meisaiShainList");
        $meisaiShainList.empty();
        for (var i = 0; i < meisaiShainList.length; i++) {
            var shain = meisaiShainList[i];
            $("<option>").attr("value", shain["code"]).text(shain["name"]).appendTo($meisaiShainList);
        }
        if (!$meisaiShainList.children("option:selected").length) {
            $meisaiShainList.children("option:first").prop("selected", true);
        }
    }
}

/**
 * 明細部の社員リスト変更時処理。
 *
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function asChangeShainList() {
    var xMergeData = [
        {"name": "changeEmployee", "value": "1"}
        ,
        {"name": "meisaiTenpo", "value": $("#meisaiTenpoList").val()}
        ,
        {"name": "meisaiEmployee", "value": $("#meisaiShainList").val()}
        ,
        {"name": "createDateTime", "value": $("#hidCreateDateTime_meisai").val()}
        ,
        {"name": "selectedKigyoName", "value": $("#hidHeaderKigyoName").val()}
    ];
    as_loadMeisai(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 前のデータボタン押下時処理。
 *
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function asOnClickPagePrev() {
    searchForm.pageNumber.value = parseInt(searchForm.pageNumber.value) - 1;
    var xMergeData = [
        {"name": "createDateTime", "value": $("#hidCreateDateTime_meisai").val()}
        ,
        {"name": "selectedKigyoName", "value": $("#hidHeaderKigyoName").val()}
    ];
    as_loadMeisai(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 次のデータボタン押下時処理。
 *
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
function asOnClickPageNext() {
    searchForm.pageNumber.value = parseInt(searchForm.pageNumber.value) + 1;
    var xMergeData = [
        {"name": "createDateTime", "value": $("#hidCreateDateTime_meisai").val()}
        ,
        {"name": "selectedKigyoName", "value": $("#hidHeaderKigyoName").val()}
    ];
    as_loadMeisai(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 全データ出力、選択データ出力、データ出力ボタン押下時処理。
 *
 * @param vOutput 出力対象(1:全データ出力、2:選択データ出力、3:データ出力)
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 */
function asOnClickOutputReport(vOutput) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //登録実行処理
    $("#retryCount").val(0);
    $("#outputReport").val(vOutput);
    asInsertDataReport(aspit.getFormData(searchForm, aspit.getFormData(meisaiForm, null, null), null));
}

/**
 * 登録実行処理(帳票出力)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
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
                    {"name": "createDateTime", "value": json.createDateTime}
                ];
                window.setTimeout(function () {
                    as_updateCheckMeisai(aspit.getFormData(searchForm, xMergeData, null), OUTPUT_REPORT);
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