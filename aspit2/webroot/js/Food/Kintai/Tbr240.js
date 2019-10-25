/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global isTenpo: false */
/*global URL_LOAD_VIEW02: false */
/*global URL_OUTPUT_REPORT: false */
/*global URL_WAIT_PDF: false */
/*global DEFAULT_SELECTED_TENPO_CODE_KEY: false */
/*global RESULT_CODE_AMOUNT_OVER: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} kigyoCode
 * @property {Object} tenpoCode
 * @property {Object} employeeKubun
 * @property {Object} employeeCode
 * @property {Object} bushoDisplayKubun
 * @property {Object} orderKubun
 * @property {Object} pageLimit
 */

/**
 * 「勤務中従業員照会」画面用JavaScriptファイル
 *
 * @version Rev 18.11.21 No.17_088 勤怠大改修PJ_2次 新規作成 by 益田
 * @version  Rev 19.10.21 No.19_015 サーバーOSバージョンアップ(2019) (従業員アイコンが一部条件時に動作しない不具合修正) by 藤本
 */

//DateObj
//セレクトボックス用のDeferredインタフェース
var dfd_kigyoCode;
var dfd_tenpoPkey;

// ﾀｲﾑﾚｺｰﾀﾞｰからの呼び出しの場合の変数
var isFromTimeRecorder = false;

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 18.11.21 No.17_001 勤怠大改修PJ_2次 新規作成 by 益田
 */
function afOnloadOnce() { // jshint ignore:line
    if (!$("#criteriaTable").length) {
        return false;
    }

    // ﾀｲﾑﾚｺｰﾀﾞｰからの呼び出しの場合の変数設定
    isFromTimeRecorder = $("#searchFromTimeRecorder").val() - 0 > 0;

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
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
                //検索（要求部その他）

                // ボタン押下での検索後は一覧を表示（ｼﾌﾄ表示情報の初期化）
                $("#onLoadViewShift").val("0");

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
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * DateObj取得
     */

    /*--------------------
    * セレクトボックスDeferredインタフェース作成
    */
    var $kigyoCode = $("#kigyoCode");
    var $tenpoPkey = $("#tenpoPkey");

    //Deferredの初期値を設定
    var xKigyoCode = "0";
    var xTenpoPkey = [DEFAULT_SELECTED_TENPO_CODE_KEY];

    //店舗セレクト用
    if (!isFromTimeRecorder) {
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
        //企業セレクト用
        if ($kigyoCode.length) {
            var kigyoCriteriaFactory = function () {
                return {};
            };
            dfd_kigyoCode = aspit.createSelectboxDeferred("kigyo", "#kigyoCode", "code", "name", kigyoCriteriaFactory, xKigyoCode, false);

            //検索フォーム：企業セレクトの変更イベント
            $(document).on("change", "#kigyoCode", function () {
                dfd_tenpoPkey()
                    .fail(function () {
                        asShowCriticalErrorMessage(CODE_DB_ERROR);
                    });
            });
        }
    }

    /*--------------------
     * 検索レイヤ表示用
     */
    if (!isFromTimeRecorder) {
        if (!isTenpo) {
            aspit.apiSearch["tenpo"] = new AspitSearchTenpo();
        }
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
        var tenpoCode = 0;
        if ($tenpoPkey.is("select")) {
            tenpoCode = $tenpoPkey.val()[0];
        }
        return {
            "kigyoCode": kigyoCode,
            "tenpoPkey": tenpoCode
        };
    });
    //店舗検索レイヤ表示
    $(document).on("click", "#idTenpoSearch", function () {
        aspit.openSearchLayer(1, "tenpo", "#tenpoPkey", "pkey", "name", tenpoCriteriaFactory);
    });

    /*--------------------
     * 検索フォームイベント割り当て
     */

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#meisai_page, #meisai_limit", function () {
        $("#meisaiUnder_page").val($("#meisai_page").val());
        $("#meisaiUnder_limit").val($("#meisai_limit").val());
        /*遷移開始*/
        asStartMeisaiPagination(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>の変更イベント(明細下部)
    $(document).on("change", "#meisaiUnder_page, #meisaiUnder_limit", function () {
        /*明細下部から明細上部へセレクトボックスの値を同期*/
        $("#meisai_page").val($("#meisaiUnder_page").val());
        $("#meisai_limit").val($("#meisaiUnder_limit").val());
        /*遷移開始*/
        asStartMeisaiPagination(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#meisai_page, #meisai_limit", function () {
        this.prevValue = this.value;
    });

    /*--------------------
     * 勤怠一覧表示切替ボタンイベント割り当て
     */
    $(document).on("click", "#displaySwitchButton", function () {
        // 勤怠一覧表示切替
        asToggleDisplayContents();
    });

    /*--------------------
     * 勤怠一覧出力ボタンイベント割り当て
     */
    $(document).on("click", ".working-list-button", function () {
        if ($(this).hasClass("disabled-output-button")) {
            return;
        }

        // 送信する情報の設定
        setSendDataForWorkingListOutput($(this));

        // 勤怠一覧出力処理
        asOnClickPreviewPdf(aspit.getFormData($("#formWorkReport"), null, null), false);
    });

    /*--------------------
     * 一時間進むボタンイベント割り当て
     */
    $(document).on("click", "#addOneButton", function () {
        asMoveTimeLine(1);
    });

    /*--------------------
     * 一時間戻るボタンイベント割り当て
     */
    $(document).on("click", "#minusOneButton", function () {
        asMoveTimeLine(-1);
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
 * @version Rev 18.11.21 No.17_001 勤怠大改修PJ_2次 新規作成 by 益田
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }
    //クッキー値の適用
    $(searchForm.limit).val(aspit.loadCookie("pageLimit", 10));
    $("#employeekubun-" + aspit.loadCookie("employeeKubun", 2)).prop("checked", true);
    $("#bushodisplaykubun-" + aspit.loadCookie("bushoDisplayKubun", 1)).prop("checked", true);
    $("#orderkubun-" + aspit.loadCookie("orderKubun", 1)).prop("checked", true);

    //表示制御
    asToggleSearchBlock(true);

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandShowLayer").removeClass("display-none");
    }

    //セレクトボックス全部クリア
    $("#kigyoCode, #tenpoPkey").empty();

    // ﾀｲﾑﾚｺｰﾀﾞｰからの呼び出しの場合の変数設定
    if (isFromTimeRecorder && vResetFlg !== true) {
        // コマンド非表示のための余白調整
        $("#requestContainer").css("padding-top", "20px");

        // 表示件数は非表示にする
        $("#criteriaTablePageLimit").hide();

        //検索条件入力部非表示化
        asToggleSearchBlock(false);
    }

    //セレクトボックス初期化処理
    if (dfd_kigyoCode) {
        //企業初期化
        //->店舗初期化
        //->処理待ち画像非表示化
        dfd_kigyoCode()
            .then(dfd_tenpoPkey)
            .then(function () {
                if (isFromTimeRecorder && vResetFlg !== true) {
                    //検索実行
                    asSearchMeisai(aspit.getFormData(searchForm, null, null));
                } else {
                    aspit.closeLoadingWait();
                }
            })
            .fail(function () {
                asShowCriticalErrorMessage(CODE_DB_ERROR);
                aspit.closeLoadingWait();
            });
    } else {
        //店舗初期化
        //->処理待ち画像非表示化
        if (!isFromTimeRecorder && !isTenpo) {
            dfd_tenpoPkey()
                .then(function () {
                    if (isFromTimeRecorder && vResetFlg !== true) {
                        //検索実行
                        asSearchMeisai(aspit.getFormData(searchForm, null, null));
                    } else {
                        aspit.closeLoadingWait();
                    }
                })
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                    aspit.closeLoadingWait();
                });
        } else {
            if (isFromTimeRecorder && vResetFlg !== true) {
                //検索実行
                asSearchMeisai(aspit.getFormData(searchForm, null, null));
            } else {
                aspit.closeLoadingWait();
            }
        }
    }
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version Rev 18.11.21 No.17_001 勤怠大改修PJ_2次 新規作成 by 益田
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
 * @version Rev 18.11.21 No.17_001 勤怠大改修PJ_2次 新規作成 by 益田
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    return true;
}

//----- 以下、画面固有関数

/**
 * 検索実行ボタン押下時処理。
 *
 * @version Rev 18.11.21 No.17_001 勤怠大改修PJ_2次 新規作成 by 益田
 */
function asOnClickSearchExecute() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidateSearchForm()) {
        return;
    }

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.limit).val());
    aspit.saveCookie("employeeKubun", $("input[name=employeeKubun]:checked").val());
    aspit.saveCookie("bushoDisplayKubun", $("input[name=bushoDisplayKubun]:checked").val());
    aspit.saveCookie("orderKubun", $("input[name=orderKubun]:checked").val());

    //検索実行
    asSearchMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 明細部のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 * @version Rev 18.11.21 No.17_001 勤怠大改修PJ_2次 新規作成 by 益田
 */
function asStartMeisaiPagination(vObj, vPaginatorName) {
    //検索実行
    asSearchMeisai(aspit.getFormData(searchForm, aspit.getFormData(meisaiForm, null, vPaginatorName), null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.11.21 No.17_001 勤怠大改修PJ_2次 新規作成 by 益田
 */
function afValidateSearchForm() {
    //従業員コード：コードチェック(最大8桁)
    var $employeeCode = $(searchForm.employeeCode);
    if (!aspit.validateNumericCode1($employeeCode, "従業員コード", 8)) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.11.21 No.17_001 勤怠大改修PJ_2次 新規作成 by 益田
 */
function asSearchMeisai(vData) {
    //従業員名の表示クリア
    $("#displayEmployeeName").empty();

    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#commandUpdate").addClass("display-none");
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
 * @version Rev 18.11.21 No.17_001 勤怠大改修PJ_2次 新規作成 by 益田
 */
function asSearchMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Div・コマンドボタンを表示
            $("#resultContainer").show();
            $("#commandUpdate").removeClass("display-none");
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        case RESULT_CODE_AMOUNT_OVER:
            asShowMainMessage("処理対象のデータ数が閾値を超えています。\n条件を絞って再度検索してください。");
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
 * @version Rev 18.11.21 No.17_001 勤怠大改修PJ_2次 新規作成 by 益田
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
 * @version Rev 18.11.21 No.17_001 勤怠大改修PJ_2次 新規作成 by 益田
 */
function asSearchMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();

    // レイアウト調整
    asDisplaySettingAfterSearchMeisai_complete();
}

/**
 * 明細取得後のレイアウト調整。
 *
 * @version Rev 18.11.21 No.17_001 勤怠大改修PJ_2次 新規作成 by 益田
 */
function asDisplaySettingAfterSearchMeisai_complete() {
    var $rowEmployeeLabel = $("#workingListTable .row-employee-label");
    var $rowTenpoLabel = $("#workingListTable .row-tenpo-label");
    var $rowBushoLabel = $("#workingListTable .row-busho-label");
    var $rowPdfLabel = $("#workingListTable .row-pdf-label");

    if ($rowBushoLabel.is(":visible") && $rowPdfLabel.is(":visible")) {
        $rowEmployeeLabel.css("width", "260px");
        $rowTenpoLabel.css("width", "200px");
        $rowBushoLabel.css("width", "200px");
    } else if ($rowBushoLabel.is(":visible")) {
        $rowEmployeeLabel.css("width", "320px");
        $rowTenpoLabel.css("width", "245px");
        $rowBushoLabel.css("width", "245px");
    } else if ($rowPdfLabel.is(":visible")) {
        $rowEmployeeLabel.css("width", "360px");
        $rowTenpoLabel.css("width", "300px");
    } else {
        $rowEmployeeLabel.css("width", "460px");
        $rowTenpoLabel.css("width", "350px");
    }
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
 * 勤務一覧表示切替
 */
function asToggleDisplayContents() {
    var $displaySwitchButtonLabel = $("#displaySwitchButtonLabel");
    var $workingListTable = $("#workingListTable");
    var $workingListGraph = $("#workingListGraph");
    var $addOneButton = $("#addOneButton");
    var minusOneButton = $("#minusOneButton");
    if ($workingListTable.is(":visible")) {
        $workingListTable.addClass("display-none");
        $workingListGraph.removeClass("display-none");

        if ($("#nextCount").val() < 10) {
            $addOneButton.removeClass("display-none");
        }
        if ($("#prevCount").val() < 10) {
            minusOneButton.removeClass("display-none");
        }

        $displaySwitchButtonLabel.html("勤務一覧");
    } else {
        $workingListTable.removeClass("display-none");
        $workingListGraph.addClass("display-none");
        $addOneButton.addClass("display-none");
        minusOneButton.addClass("display-none");
        $displaySwitchButtonLabel.html("シフト表");
    }
}

/**
 * 勤怠一覧表出力用情報セット
 *
 * @param vObj ボタンオブジェクト
 */
function setSendDataForWorkingListOutput(vObj) {


    // 表示用社員CDのセット
    $("#hidSendEmployeeCode").val(vObj.data("employee"));

    // 企業CDのセット
    $("#hidSendKigyoCode").val(vObj.data("kigyo"));

    // 店舗CDのセット
    $("#hidSendTenpoCode").val(("00000000" + vObj.data("kigyo")).slice(-8) + vObj.data("tenpo"));

    // 日付情報のセット
    $("input[name='targetYm']").val(vObj.data("month"));
    $("input[name='targetYm_Y']").val(vObj.data("month").substr(0, 4));
    $("input[name='targetYm_M']").val(vObj.data("month").substr(5, 2));

}

/**
 * 勤怠一覧出力
 *
 * @param vData
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asOnClickPreviewPdf(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    // 勤怠一覧表出力ボタンを非活性にする
    $(".working-list-button").addClass("disabled-output-button");

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asOnClickPreviewPdf"
        , url: URL_OUTPUT_REPORT
        , data: vData
        , success: function (jsonOfPdf) { // 正常系処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            asWaitPdf(jsonOfPdf);
        }
        , error: function () { // Ajaxエラー時処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 帳票待ち合わせ処理。
 *
 * @param {Object} jsonOfPdf
 * @typedef {Object} jsonOfPdf
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} batchId
 * @property {string} fileName
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asWaitPdf(jsonOfPdf) {
    //待ち合わせ
    var xMergeData = [
        {"name": "shoriId", "value": jsonOfPdf.shoriId}
    ];
    var xData = aspit.getFormData(null, xMergeData, null);
    var $workingListButton = $(".working-list-button");
    aspit.ajaxJSON({
        name: "asWaitPdf"
        , url: URL_WAIT_PDF
        , data: xData
        , success: function (json) { // 正常系処理
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    // 勤怠一覧表出力ボタンを活性にする
                    $workingListButton.removeClass("disabled-output-button");

                    aspit.showFileServerPdf(json.fileName, "勤怠一覧表");
                    aspit.closeLoadingWait();
                    break;
                case CODE_PROCESSING:
                    //待ち合わせ続行
                    window.setTimeout(function () {
                        asWaitPdf(json);
                    }, 5000);
                    break;
                case CODE_NO_RECORD:
                    // 勤怠一覧表出力ボタンを活性にする
                    $workingListButton.removeClass("disabled-output-button");

                    alert(getAspitMessage(CODE_NO_RECORD));
                    break;
                case CODE_COMMAND_ERROR:
                    // 勤怠一覧表出力ボタンを活性にする
                    $workingListButton.removeClass("disabled-output-button");

                    alert(getAspitMessage(CODE_COMMAND_ERROR));
                    break;
                case CODE_SQL_TIMEOUT:
                    // 勤怠一覧表出力ボタンを活性にする
                    $workingListButton.removeClass("disabled-output-button");

                    alert(getAspitMessage(CODE_SQL_TIMEOUT));
                    break;
                case CODE_DB_ERROR:
                    // 勤怠一覧表出力ボタンを活性にする
                    $workingListButton.removeClass("disabled-output-button");

                    alert(getAspitMessage(CODE_DB_ERROR));
                    break;
                default:
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    break;
            }
        }
        , error: function () { // Ajaxエラー時処理
            // 勤怠一覧表出力ボタンを活性にする
            $workingListButton.removeClass("disabled-output-button");

            // メッセージ
            alert(getAspitMessage(CODE_DB_ERROR));

            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.11.21 No.17_001 勤怠大改修PJ_2次 新規作成 by 益田
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.11.21 No.17_001 勤怠大改修PJ_2次 新規作成 by 益田
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

/**
 * 一時間進む/戻るイベント
 *
 * @version Rev 18.11.21 No.17_001 勤怠大改修PJ_2次 新規作成 by 益田
 */
function asMoveTimeLine(vHour) {
    $("#addHour").val(vHour);
    $("#onLoadViewShift").val("1");
    asSearchMeisai(aspit.getFormData(meisaiForm, aspit.getFormData(searchForm, null, null), null));
}

