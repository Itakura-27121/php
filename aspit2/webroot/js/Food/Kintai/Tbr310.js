/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_INSERT_WORK_LOG: false */
/*global URL_INSERT_LOG_OUTPUT: false */
/*global URL_INSERT_REPORT: false */
/*global URL_UPDATE_CHECK_REPORT: false */
/*global URL_LOAD_MEISAI_SEARCH: false */
/*global URL_LOAD_MEISAI_CONFIRM: false */
/*global URL_LOAD_LAYER_OUTPUT_LOG: false */
/*global URL_UPDATE: false */
/*global URL_WAIT_FOR_OUTPUT: false */
/*global URL_WAIT_FOR_MEISAI: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global downloadForm: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} pageLimit
 * @property {Object} fcMode
 * @property {Object} workUserType
 * @property {Object} shoriMode(
 *                               search:     検索,
 *                               preview:    プレビュー,
 *                               output:     研修完了処理対象者一覧出力,
 *                               confirm:    確認,
 *                               pagination: ページ遷移,
 *                               back:       戻る
 *                             )
 * @property {Object} retireeDisplay
 */
/**
 * 「研修者一覧」画面用JavaScriptファイル
 *
 * @version Rev 18.8.22  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 *          Rev 18.11.1  No.17_088 勤怠大改修PJ_2次（s-682） by 川村
 * @version Rev 25.5.20  V2A9-1176 研修者一覧の検索条件追加改修（s-1397） by 松本
 */

//DateObj
var dateTrainingEndDateFrom;
var dateTrainingEndDateTo;
//編集フラグ
var isModified_meisaiForm;
var temp_isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
var dfd_kigyo;
var dfd_tenpo;
// レイヤを開いた時刻
var openTimestamp;

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 *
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
        var sendArray = $(searchForm.shoriMode).toArray();
        switch (this.id) {
            case "commandPreview":
                //プレビュー（コマンドリスト）
                $(searchForm.shoriMode).val("preview");
                asOnClickPreview();
                break;
            case "commandOutputLog":
                //出力履歴（コマンドリスト）
                $(searchForm.shoriMode).val("history");
                asOpenOutputLogLayer(aspit.getFormData(searchForm, null, null));
                break;
            case "commandConfirm":
                //確認（コマンドリスト）
                $(searchForm.shoriMode).val("confirm");
                asSearchMeisai_display(aspit.getFormData(meisaiForm, sendArray, null));
                break;
            case "commandBack":
                //戻る（コマンドリスト）
                $(searchForm.shoriMode).val("back");
                //確認画面遷移前の編集ﾌﾗｸﾞを戻す
                isModified_meisaiForm = temp_isModified_meisaiForm;
                asSearchMeisai_display(aspit.getFormData(meisaiForm, sendArray, null));
                break;
            case "commandTrainingEnd":
                //研修完了処理実行（コマンドリスト）
                asOnClickUpdateData();
                break;
            case "trainingEndListOutput":
                //研修完了処理対象者一覧を出力する
                $(searchForm.shoriMode).val("output");
                asOnClickTrainingEndListOutput();
                break;
            case "commandConfigurePdf":
                //帳票設定（コマンドリスト）
                aspit.openConfigurePdfLayer();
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
            case "img_trainingEndDateFrom_calender":
                //研修完了日From（抽出条件コンテンツ・カレンダー） '%>
                dateTrainingEndDateFrom.openCalendar();
                break;
            case "img_trainingEndDateTo_calender":
                //研修完了日To（抽出条件コンテンツ・カレンダー） '%>
                dateTrainingEndDateTo.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                $(searchForm.shoriMode).val("search");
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
            case "meisaiUnder_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.trainingEndFlag").prop("checked", true);
                break;
            case "meisai_toggleOff":
            case "meisaiUnder_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.trainingEndFlag").prop("checked", false);
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    //従業員更新時
    $(document).on("change", "#employeeCode", function () {
        $("#employeeName").empty();
    });

    //氏名押下時
    $(document).on("click", ".link-name", function () {
        asOnClickOutputKintaiReport(this);
    });

    // load_layer_download_history用
    //帳票出力ボタン押下時
    $(document).on("click", ".preview-download-button", function () {
        var xFileName = $(this).next().val();
        //ファイル名を渡して表示
        if ($("#isEdge").val()) {
            //Edge時ダウンロード
            asOnClick_download(xFileName);
        } else {
            // PDFポップアップ　
            asOnClick_previewPdf(xFileName, "研修者一覧");
        }
    });

    // 検索設定参照押下時
    $(document).on("click", ".moreInformation", function () {
        $(this).parent().parent().next().toggleClass("display-none");
    });

    /*--------------------
     * DateObj取得
     */
    dateTrainingEndDateFrom = aspit.getDateObj("trainingEndDateFrom", "研修完了日(From)");
    dateTrainingEndDateFrom.minYear = MIN_YEAR;
    dateTrainingEndDateFrom.maxYear = MAX_YEAR;
    dateTrainingEndDateFrom.layerLevel = 1;
    dateTrainingEndDateTo = aspit.getDateObj("trainingEndDateTo", "研修完了日(To)");
    dateTrainingEndDateTo.minYear = MIN_YEAR;
    dateTrainingEndDateTo.maxYear = MAX_YEAR;
    dateTrainingEndDateTo.layerLevel = 1;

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
        dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, null, false, []);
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

    /*--------------------
     * セレクトボックス連動設定
     */
    if ($kigyo.length) {
        //企業セレクトの変更イベント
        $(document).on("change", "#kigyo", function () {
            return jQuery.when(dfd_tenpo());
        });
    }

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
            "tenpoPkey": $tenpo.val() - 0
        };
    });

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：研修完了日From
    $(document).on("change", "#trainingEndDateFrom_Y, #trainingEndDateFrom_M, #trainingEndDateFrom_D", dateTrainingEndDateFrom.setWeekName);
    //検索フォーム：研修完了日To
    $(document).on("change", "#trainingEndDateTo_Y, #trainingEndDateTo_M, #trainingEndDateTo_D", dateTrainingEndDateTo.setWeekName);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#meisai_page, #meisai_limit", function () {
        $("#meisaiUnder_page").val($("#meisai_page").val());
        $("#meisaiUnder_limit").val($("#meisai_limit").val());
        asStartMeisaiPagination(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#meisaiUnder_page, #meisaiUnder_limit", function () {
        $("#meisai_page").val($("#meisaiUnder_page").val());
        $("#meisai_limit").val($("#meisaiUnder_limit").val());
        asStartMeisaiPagination(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#meisai_page, #meisai_limit, #meisaiUnder_page, #meisaiUnder_limit", function () {
        this.prevValue = this.value;
    });
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#detailTable select", function () {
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
 * @param vResetFlg リセット時のみtrue
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
        $("#employeeName").empty();
    }
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 20));
    $(searchForm.retireeDisplay).val([aspit.loadCookie("retireeDisplay", "0")]);
    //表示制御
    asToggleSearchBlock(true);
    dateTrainingEndDateFrom.setWeekName();
    dateTrainingEndDateTo.setWeekName();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandShowLayer").removeClass("display-none");
    }
    //セレクトボックス全部クリア
    $("#kigyo, #tenpo").empty();
    //セレクトボックス初期化処理
    if ($(searchForm.fcmode).val() === "1") {
        //企業初期化
        //->店舗初期化
        //->処理待ち画像非表示化
        dfd_kigyo()
            .then(function () {
                return jQuery.when(dfd_tenpo());
            })
            .fail(function () {
                asShowCriticalErrorMessage(CODE_DB_ERROR);
            })
            .always(aspit.closeLoadingWait);
    } else {
        if ($(searchForm.workUserType).val() !== "4") {
            //店舗初期化
            //->処理待ち画像非表示化
            dfd_tenpo()
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                })
                .always(aspit.closeLoadingWait);
        } else {
            aspit.closeLoadingWait();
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "研修者一覧"))) {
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

//----- 以下、画面固有関数

/**
 * 検索実行ボタン押下時処理。
 *
 */
function asOnClickSearchExecute() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidateSearchForm()) {
        return;
    }
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    var xTenpoPkey = "";
    var xTenpoName = "";
    if ($("#tenpo").length) {
        //全店舗PKEY
        var xOption = $("#tenpo option");
        xOption.each(function (idx) {
            if ($(this).val() !== "0") {
                xTenpoPkey += $(this).val();
                if (idx !== xOption.length - 1) {
                    xTenpoPkey += ",";
                }
            }
        });
        //選択店舗名を整形
        var xArray = [];
        var xSelected = $("#tenpo option:selected");
        xSelected.each(function () {
            xArray.push($(this).text());
        });
        xTenpoName = xArray[0];
        if (xArray.length > 1 && xSelected.val() !== "0") {
            xTenpoName += "　他" + (xArray.length - 1) + "店舗";
        }
    }

    var xMergeData = [
        {"name": "tenpoPkeyAll", "value": xTenpoPkey}
        ,
        {"name": "programId", "value": "tbr310"}
    ];

    //選択企業名
    $(searchForm.kigyoName).val($("#kigyo option:selected").text());
    //選択店舗名
    $(searchForm.tenpoName).val(xTenpoName);
    //選択従業員
    $(searchForm.employeeName).val($("#employeeName").text());

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("retireeDisplay", $(searchForm.retireeDisplay).filter(":checked").val());

    //ワーク登録
    asSearchMeisai(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 研修完了処理対象者一覧を出力する 押下時処理。
 *
 */
function asOnClickTrainingEndListOutput() {
    //検索押下時に登録された処理IDをPOST
    var xMergeData = [
        {"name": "shoriMode", "value": $(searchForm.shoriMode).val()}
        ,
        {"name": "shoriId", "value": $("#shoriId").val()}
    ];
    asTrainingEndListOutput(aspit.getFormData(null, xMergeData, null));
}

/**
 * 明細部のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartMeisaiPagination(vObj, vPaginatorName) {
    var xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisaiForm()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
        }
        return;
    }
    $(searchForm.shoriMode).val("pagination");
    var sendArray = $(searchForm.shoriMode).toArray();
    //検索実行
    asSearchMeisai_display(aspit.getFormData(meisaiForm, sendArray, vPaginatorName));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateSearchForm() {
    //店舗セレクト：必須チェック
    var $tenpo = $("#tenpo");
    if ($tenpo.length && !$tenpo.val()) {
        alert("店舗名を選択してください");
        $tenpo.focus();
        return false;
    }
    //従業員CD：数値チェック(8,0)
    if (!aspit.validateNumericCode1($("#employeeCode"), "従業員", 8)) {
        return false;
    }
    //日付妥当性チェック・未来日チェック
    if (!aspit.validateDateByPrefix("trainingEndDateFrom", "研修完了日(From)", false, true)) {
        return false;
    }
    if (!aspit.validateDateByPrefix("trainingEndDateTo", "研修完了日(To)", false, true)) {
        return false;
    }
    //日付大小チェック
    if (!aspit.validateCompareDateByPrefix("trainingEndDateFrom", "trainingEndDateTo", "研修完了日")) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisaiForm() {
    //チェックOK
    return true;
}

/**
 * 検索実行処理(ワーク、ログ登録)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asSearchMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#commandConfirm").addClass("display-none");
    $("#commandBack").addClass("display-none");
    $("#commandTrainingEnd").addClass("display-none");
    $("#trainingEndListOutput").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asSearchMeisai"
        , url: URL_INSERT_WORK_LOG
        , data: vData
        , success: function (json) {
            switch (json.resultCode - 0) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //処理IDを保存
                    $("#shoriId").val(json.shoriId);
                    //選択従業員
                    $(searchForm.employeeName).val(json.meisaiFormData["employeeName"]);
                    switch ($(searchForm.shoriMode).val()) {
                        case "search":
                            setTimeout(function () {
                                // 待ち合わせ処理
                                asWaitForMeisai(json);
                            }, 5000);
                            break;
                        case "preview":
                            var xMergeData = [
                                {"name": "shoriId", "value": json.shoriId}
                                ,
                                {"name": "createDateTime", "value": json.meisaiFormData["createDateTime"]}
                            ];
                            //レイヤ表示
                            asOpenOutputLogLayer(aspit.getFormData(searchForm, xMergeData, null));
                            break;
                        default:
                            asSearchMeisai_error();
                    }
                    break;
                default:
                    asSearchMeisai_error();
            }
        }
        , error: asSearchMeisai_error
    });
}

/**
 * 明細表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asSearchMeisai_display(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#commandConfirm").addClass("display-none");
    $("#commandBack").addClass("display-none");
    $("#commandTrainingEnd").addClass("display-none");
    $("#employeeName").empty();
    asHideMainMessage();
    var url;
    if ($(searchForm.shoriMode).val() === "confirm") {
        //確認
        url = URL_LOAD_MEISAI_CONFIRM;
        //確認画面遷移前の編集ﾌﾗｸﾞを保存
        temp_isModified_meisaiForm = isModified_meisaiForm;
        isModified_meisaiForm = false;
    } else {
        //検索
        url = URL_LOAD_MEISAI_SEARCH;
    }
    aspit.load({
        selector: "#resultContainer"
        , name: "asSearchMeisai_display"
        , url: url
        , data: vData
        , success: asSearchMeisai_success // 正常系処理
        , error: asSearchMeisai_error
        , complete: asSearchMeisai_complete
    });
}

/**
 * waitForMeisaiの処理。
 *
 * @param {Object} vJson
 * @typedef {Object} json
 * @property {number} resultCode
 * @property {array}  meisaiFormData
 * @property {string} shoriId
 * @property {string} status
 */
function asWaitForMeisai(vJson) {

    var xMergeData = [
        {"name": "shoriId", "value": vJson.shoriId}
        ,
        {"name": "batchId", "value": vJson.batchId}
    ];
    var xData = aspit.getFormData(null, xMergeData, null);

    aspit.ajaxJSON({
        name: "asWaitForMeisai"
        , url: URL_WAIT_FOR_MEISAI
        , data: xData
        , success: function (json) { // 正常系処理
            switch (json.resultCode - 0) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    var xStatus = json.status - 0;
                    if (xStatus < 100) {
                        setTimeout(function () {
                            //待ち合わせ
                            asWaitForMeisai(vJson);
                        }, 5000);
                    } else {
                        switch (xStatus) {
                            case 100:
                                //検索実行押下時のシステム日付を引き継ぐ
                                var xMergeData = [
                                    {"name": "createDateTime", "value": vJson.meisaiFormData["createDateTime"]}
                                ];
                                asSearchMeisai_display(aspit.getFormData(searchForm, xMergeData, null));
                                break;
                            case 998:
                                asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
                                asSearchMeisai_complete();
                                break;
                            default:
                                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                                asSearchMeisai_complete();
                        }
                    }
                    break;
                default:
                    asSearchMeisai_error();
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
        }
    });
}

//region  asSearchMeisaiの終了処理群

/**
 * asSearchMeisaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function asSearchMeisai_success(responseText, textStatus, jqXHR) {
    var $commandBack = $("#commandBack");
    switch ($("#resultCode").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Div・コマンドボタンを表示
            $("#resultContainer").show();
            if ($(searchForm.shoriMode).val() === "confirm") {
                $commandBack.removeClass("display-none");
                $("#commandTrainingEnd").removeClass("display-none");
            } else {
                $("#commandConfirm").removeClass("display-none");
            }
            break;
        case CODE_NO_RECORD:
            var message;
            if ($(searchForm.shoriMode).val() === "confirm") {
                $commandBack.removeClass("display-none");
                message = "研修完了対象者が存在しません。";
            } else {
                message = getAspitMessage(CODE_NO_RECORD);
            }
            asShowMainMessage(message);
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
 */
function asSearchMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    asSearchMeisai_complete();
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
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

/**
 * 研修完了処理対象者一覧を出力する 押下時処理(ワーク、ログ登録)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asTrainingEndListOutput(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asTrainingEndListOutput"
        , url: URL_INSERT_LOG_OUTPUT
        , data: vData
        , success: function (json) {
            switch (json.resultCode - 0) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    asWaitForOutput(json);
                    break;
                default:
                    $("#trainingEndListOutput").addClass("display-none");
                    asSearchMeisai_error();
            }
        }
        , error: function () {
            $("#trainingEndListOutput").addClass("display-none");
            asSearchMeisai_error();
        }
    });
}

/**
 * asWaitForOutputの処理。
 *
 * @param {Object} vJson
 * @typedef {Object} json
 * @property {number} resultCode
 * @property {array}  meisaiFormData
 * @property {string} shoriId
 * @property {string} status
 */
function asWaitForOutput(vJson) {

    var xMergeData = [
        {"name": "shoriId", "value": vJson.shoriId}
        ,
        {"name": "batchId", "value": vJson.batchId}
    ];
    var xData = aspit.getFormData(null, xMergeData, null);

    aspit.ajaxJSON({
        name: "asWaitForOutput"
        , url: URL_WAIT_FOR_OUTPUT
        , data: xData
        , success: function (json) { // 正常系処理

            switch (json.resultCode - 0) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    var xStatus = json.status - 0;
                    if (xStatus < 100) {
                        setTimeout(function () {
                            //待ち合わせ
                            asWaitForOutput(vJson);
                        }, 5000);
                    } else {
                        switch (xStatus) {
                            case 100:
                                //処理待ち画像非表示化
                                aspit.closeLoadingWait();
                                if ($("#isEdge").val()) {
                                    //Edge時ダウンロード
                                    asOnClick_download(json.fileName);
                                } else {
                                    // PDFポップアップ　
                                    asOnClick_previewPdf(json.fileName, "研修者一覧");
                                }
                                break;
                            case 998:
                                asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
                                //処理待ち画像非表示化
                                aspit.closeLoadingWait();
                                break;
                            default:
                                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                                //処理待ち画像非表示化
                                aspit.closeLoadingWait();
                        }
                    }
                    break;
                default:
                    asSearchMeisai_error();
            }
        }
        , error: function () { // Ajaxエラー時処理
            asSearchMeisai_error();
        }
        , complete: function () {
            $("#trainingEndListOutput").addClass("display-none");
        }
    });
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
 * プレビューボタン押下時処理。
 *
 */
function asOnClickPreview() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidateSearchForm()) {
        return;
    }
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //明細Div・コマンドボタン・メッセージを非表示・レイヤラッパーをクリア
    $("#resultContainer").empty().hide();
    $("#commandConfirm").addClass("display-none");
    $("#commandBack").addClass("display-none");
    $("#commandTrainingEnd").addClass("display-none");
    asHideMainMessage();
    $("#layerLevel1Container").empty();

    asOpenOutputLogLayer(aspit.getFormData(searchForm, null, null));

    //ワークに必要情報を登録する。
    asOnClickSearchExecute();
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asOpenOutputLogLayer(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asOpenOutputLogLayer"
        , url: URL_LOAD_LAYER_OUTPUT_LOG
        , data: vData
        , success: asOpenOutputLogLayer_success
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
 * レイヤ表示処理「asOpenOutputLogLayer()」の成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function asOpenOutputLogLayer_success(responseText, textStatus, jqXHR) {
    var xLayerLevel = 1;
    var $resultCode = $("#resultCode_loadLayerDownloadLog").val() - 0;
    var $shoriId = $("#shoriId_loadLayerDownloadLog").val() - 0;
    var $createDateTime = $("#createDateTime_loadLayerDownloadLog").val();

    switch ($resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
            //最後にレイヤを開いた日付を更新
            var openTimestamp_loadLayerOutputLog = $("#openTimestamp_loadLayerOutputLog");
            openTimestamp = openTimestamp_loadLayerOutputLog.val();

            if ($shoriId) {
                //注意書き表示
                $("#processing_message").removeClass("display-none");
            }
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);

            var xShoriStatus = $("#shoriStatus_" + $shoriId).val() - 0;
            if (xShoriStatus < 100) {
                //再表示処理
                setTimeout(function () {
                    var xOpenTimestamp = openTimestamp_loadLayerOutputLog.val();
                    // 出力履歴レイヤを表示し続けているとき
                    if ($("#layerLevel1Container").css("display") === "block" && openTimestamp === xOpenTimestamp) {
                        // 処理IDを渡して再表示
                        var xMergeData = [
                            {"name": "shoriId", "value": $shoriId}
                            ,
                            {"name": "createDateTime", "value": $createDateTime}
                        ];
                        asOpenOutputLogLayer(aspit.getFormData(searchForm, xMergeData, null));
                    }
                }, 5000);
            } else if (xShoriStatus > 100) {
                $("#employeeName").empty();
            }
            break;
        default:
            $("#keepDaysDescription").addClass("display-none");
            asShowMainMessage_loadLayerDownloadLog(getAspitMessage($resultCode));
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
    }
}

/**
 * 研修完了処理実行ボタン押下時処理。
 *
 */
function asOnClickUpdateData() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidateMeisaiForm()) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    asUpdateData(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 更新実行処理。
 *
 * @typedef {Object} json
 * @property {string} resultCode
 * @property {string} resultMessage
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asUpdateData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#commandTrainingEnd").addClass("display-none");
    $("#commandBack").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateData"
        , url: URL_UPDATE
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultCode - 0 === CODE_SUCCESSFUL) {
                $("#trainingEndListOutput").removeClass("display-none");
            }
            asShowMainMessage(json.resultMessage);
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。(load_layer_download_history)
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage_loadLayerDownloadLog(vMessage) {
    $("#outputLogMessageText").html(aspit.lfToBr(vMessage));
    $("#outputLogMessageContainer").removeClass("display-none");
    $("#outputLogMeisai").addClass("display-none");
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
 * 氏名押下時処理
 *
 * @param vObj オブジェクト
 */
function asOnClickOutputKintaiReport(vObj) {
    var xShainName = $(vObj).text();
    var xKigyoCode = $(vObj).next().val();
    var xTenpoCode = $(vObj).next().next().val();
    var xShainCode = $(vObj).next().next().next().val();
    var xNow = new Date();
    var xDateTime = function (vDate) {
        var xFormat = "yyyy/MM/dd HH:mm:ss";
        xFormat = xFormat.replace(/yyyy/g, vDate.getFullYear());
        xFormat = xFormat.replace(/MM/g, ("0" + (vDate.getMonth() + 1)).slice(-2));
        xFormat = xFormat.replace(/dd/g, ("0" + vDate.getDate()).slice(-2));
        xFormat = xFormat.replace(/HH/g, ("0" + vDate.getHours()).slice(-2));
        xFormat = xFormat.replace(/mm/g, ("0" + vDate.getMinutes()).slice(-2));
        xFormat = xFormat.replace(/ss/g, ("0" + vDate.getSeconds()).slice(-2));
        return xFormat;
    };

    //登録実行処理
    $("#retryCount").val(0);
    var xMergeData = [
        {"name": "programId", "value": "tbr310"}
        ,
        {"name": "createDateTime", "value": xDateTime(xNow)}
        ,
        {"name": "hidGetsudo", "value": $("#targetGetsudo_Y").val() + "/" + $("#targetGetsudo_M").val()}
        ,
        {"name": "hidEmployeeName", "value": xShainCode + "　" + xShainName}
        ,
        {"name": "searchKigyoCode", "value": xKigyoCode}
        ,
        {"name": "searchTenpoCode", "value": xTenpoCode}
        ,
        {"name": "searchBushoCode", "value": "0"}
        ,
        {"name": "searchEmployeeCode", "value": xShainCode}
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
                    asUpdateCheckReport(aspit.getFormData(searchForm, xMergeData, null));
                }, 1000);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(json.resultMessage);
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
                if ($("#isEdge").val()) {
                    //PDFＤＬ
                    asOnClick_download(json.fileName);
                } else {
                    //PDF表示
                    asOnClick_previewPdf(json.fileName, "勤怠一覧表");
                }
            } else if (json.exeStatusFlag === "process") {
                setTimeout(function () {
                    asUpdateCheckReport(vData);
                }, 5000);
            } else if (json.exeStatusFlag === "retry") {
                //バッチ起動チェックエラー（1秒後リトライ）
                var $retryCount = $("#retryCount");
                $retryCount.val(($retryCount.val() - 0) + 1);
                if ($retryCount.val() >= 3) {
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                } else {
                    setTimeout(function () {
                        asUpdateCheckReport(vData);
                    }, 1000);
                }
            } else {
                $("#existKintaiDataError").removeClass("display-none");
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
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
 * 帳票出力ボタン押下時処理(ダウンロード)。
 *
 * @typedef {Object} downloadForm
 * @property {Object} fileName
 *
 * @param {string} vFileName ﾌｧｲﾙ名称
 */
function asOnClick_download(vFileName) {
    downloadForm.fileName.value = vFileName;
    downloadForm.isFileServer.value = 1;
    downloadForm.submit();
}

/**
 * 帳票出力ボタン押下時処理(ポップアップ表示)。
 *
 * @param {string} vFileName ﾌｧｲﾙ名称
 * @param {string} vTitle タイトル
 */
function asOnClick_previewPdf(vFileName, vTitle) {
    aspit.showFileServerPdf(vFileName, vTitle);
}
