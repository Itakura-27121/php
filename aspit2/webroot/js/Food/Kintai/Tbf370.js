/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global gotoTbf050Form: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_LAYER_DETAIL: false */
/*global URL_UPDATE_APPROVE: false */
/*global URL_WAIT_APPROVE: false */
/*global URL_UPDATE_REJECT: false */
/*global RETRY_MAX_COUNT: false */
/*global layerForm_loadLayerDetail: false */

/**
 * 「勤怠承認」画面用JavaScriptファイル
 *
 * @version  Rev 21.10.4  No.243 勤怠シフトアプリの開発 新規作成 by 吉村
 * @version  Rev 24.2.20  V2A9-496 応援データを考慮した勤怠承認機能の改修（s-1227） by 横尾
 * @version  Rev 24.8.26  V2A9-1021 バッチ起動連携時のリトライ処理追加（s-1317） by 松本
 */

/**
 * @typedef {Object} searchForm 検索条件フォーム
 * @property {Object} pageLimit 表示件数
 * @property {Object} status_unapproved 未承認
 * @property {Object} status_approved 承認済
 * @property {Object} status_rejected 却下
 * @property {Object} targetFilter 抽出対象
 * @property {Object} targetRangeKubun 検索条件
 * @property {Object} targetDateRange 対象期間
 *
 * @typedef {Object} gotoTbf050Form 勤怠入力へ遷移フォーム
 *
 * @typedef {Object} meisaiForm 明細部フォーム
 * @property {Object} createDateTime ワーク作成日時
 *
 * @typedef {Object} layerForm_loadLayerDetail レイヤフォーム
 */

//DateObj
var dateTargetDateFrom;
var dateTargetDateTo;
//セレクトボックス用のDeferredインタフェース
var dfd_tenpo;
var dfd_busho;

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
            case "commandGotoTbf050":
                //勤怠入力（コマンドリスト）
                gotoTbf050Form.submit();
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
                asOnClick_loadMeisai();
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
            case "actionApprove_loadLayerDetail":
                //承認（詳細情報レイヤ）
                asOnClick_updateApprove();
                break;
            case "actionReject_loadLayerDetail":
                //却下（詳細情報レイヤ）
                asOnClick_updateReject();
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
    dateTargetDateFrom = aspit.getDateObj("targetDateFrom", "対象期間(From)");
    dateTargetDateTo = aspit.getDateObj("targetDateTo", "対象期間(To)");
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    var emptyCriteriaFactory = function () {
        return {};
    };
    //店舗セレクト用
    if (isTenpo) {
        dfd_tenpo = aspit.createDummyDeferred();
    } else {
        dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", emptyCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての店舗"
        }]);
    }
    //部署セレクト用
    dfd_busho = aspit.createSelectboxDeferred("busho", "#busho", "pkey", "name", emptyCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての部署"
    }]);
    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "pkey", "name", emptyCriteriaFactory);
    //従業員検索レイヤ表示
    aspit.addTextSearchLayer("employee", "#idEmployeeSearch", 1, "#employeeCode", "#displayEmployeeName", emptyCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：抽出対象
    $(document).on("change", "#searchForm input[name=targetFilter]", asChangeTargetFilter);
    //検索フォーム：検索条件
    $(document).on("change", "#searchForm input[name=targetRangeKubun]", asChangeTargetRangeKubun);
    //検索フォーム：対象期間
    $(document).on("change", "#searchForm input[name=targetDateRange]", asChangeTargetDateRange);
    //検索フォーム：対象期間・From～To
    $(document).on("change", "#targetDateFrom_Y, #targetDateFrom_M, #targetDateFrom_D", dateTargetDateFrom.setWeekName);
    $(document).on("change", "#targetDateTo_Y, #targetDateTo_M, #targetDateTo_D", dateTargetDateTo.setWeekName);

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
        /*明細上部から明細下部へセレクトボックスの値を同期*/
        $("#loadMeisai_page").val($("#loadMeisai_bottom_page").val());
        $("#loadMeisai_limit").val($("#loadMeisai_bottom_limit").val());
        /*遷移開始*/
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit, #loadMeisai_bottom_page, #loadMeisai_bottom_limit", function () {
        this.prevValue = this.value;
    });

    //明細部フォーム：日付リンク押下時の処理
    $(document).on("click", "#meisaiForm .link-text", function () {
        asOnClick_loadLayerDetail($(this).data("rowNumber"));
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
        $("#displayEmployeeName").text("");
    }
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    $(searchForm.targetFilter).val([aspit.loadCookie("targetFilter", "9")]);
    //表示制御
    asToggleSearchBlock(true);
    asChangeTargetFilter();
    asChangeTargetDateRange();
    asChangeTargetRangeKubun();
    dateTargetDateFrom.setWeekName();
    dateTargetDateTo.setWeekName();

    //セレクトボックス初期化処理
    //・店舗セレクトと部署セレクトを並列初期化
    jQuery.when(dfd_tenpo(), dfd_busho())
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        })
        .always(aspit.closeLoadingWait);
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
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock(vFlg) {
    aspit.toggleSearchBlock(vFlg);
}

/**
 * 抽出対象の変更時処理。
 *
 */
function asChangeTargetFilter() {
    if ($("input[name=targetFilter]:checked").val() == 1) {
        $("input[name=approvalFilter]").prop("disabled", true);
    } else {
        $("input[name=approvalFilter]").prop("disabled", false);
    }
}


/**
 * 検索条件の変更時処理。
 *
 */
function asChangeTargetRangeKubun() {
    var $targetDateFromArea = $("#targetDateFromArea");
    var $targetDateToArea = $("#targetDateToArea");
    var $targetYmFromArea = $("#targetYmFromArea");
    var $targetYmToArea = $("#targetYmToArea");
    var targetDateSingle = "#targetdaterange-1"; //※警告回避の為別変数に取り出し
    var $parent = $(targetDateSingle).parent();
    var parentHtml = $parent.html();
    var tempTargetDateRange = $(searchForm.targetDateRange).filter(":checked").val();
    switch ($(searchForm.targetRangeKubun).filter(":checked").val()) {
        case "1":
            //月度
            $targetDateFromArea.addClass("display-none");
            $targetDateToArea.addClass("display-none");
            $targetYmFromArea.removeClass("display-none");
            $targetYmToArea.removeClass("display-none");
            $parent.html(parentHtml.replace("単日", "単月"));
            break;
        case "2":
            //日付
            $targetDateFromArea.removeClass("display-none");
            $targetDateToArea.removeClass("display-none");
            $targetYmFromArea.addClass("display-none");
            $targetYmToArea.addClass("display-none");
            $parent.html(parentHtml.replace("単月", "単日"));
            break;
    }
    $("#targetdaterange-" + tempTargetDateRange).prop("checked", true);
}

/**
 * 対象期間の変更時処理。
 *
 */
function asChangeTargetDateRange() {
    var $targetDateTo_Y = $("#targetDateTo_Y");
    var $targetDateTo_M = $("#targetDateTo_M");
    var $targetDateTo_D = $("#targetDateTo_D");
    var $img_targetDateTo_calender = $("#img_targetDateTo_calender");
    var $img_targetDateTo_calender_off = $("#img_targetDateTo_calender_off");
    var $targetYmTo_Y = $("#targetYmTo_Y");
    var $targetYmTo_M = $("#targetYmTo_M");

    switch ($(searchForm.targetDateRange).filter(":checked").val()) {
        case "1":
            //単日(月)指定
            $targetDateTo_Y.prop("disabled", true);
            $targetDateTo_M.prop("disabled", true);
            $targetDateTo_D.prop("disabled", true);
            $img_targetDateTo_calender.addClass("display-none");
            $img_targetDateTo_calender_off.removeClass("display-none");
            $targetYmTo_Y.prop("disabled", true);
            $targetYmTo_M.prop("disabled", true);
            dateTargetDateFrom = aspit.getDateObj("targetDateFrom", "対象期間");
            break;
        case "2":
            //範囲指定
            $targetDateTo_Y.prop("disabled", false);
            $targetDateTo_M.prop("disabled", false);
            $targetDateTo_D.prop("disabled", false);
            $img_targetDateTo_calender.removeClass("display-none");
            $img_targetDateTo_calender_off.addClass("display-none");
            $targetYmTo_Y.prop("disabled", false);
            $targetYmTo_M.prop("disabled", false);
            dateTargetDateFrom = aspit.getDateObj("targetDateFrom", "対象期間(From)");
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

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("targetFilter", $(searchForm.targetFilter).filter(":checked").val());

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //ステータス：いずれか必須
    if (!$(searchForm.status_unapproved).prop("checked") &&
        !$(searchForm.status_approved).prop("checked") &&
        !$(searchForm.status_rejected).prop("checked")) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "ステータスのいずれか"));
        aspit.setFocus($(searchForm.status_unapproved));
        return false;
    }

    //対象期間：日付妥当性チェック・範囲チェック
    if ($(searchForm.targetRangeKubun).filter(":checked").val() === "2") {
        if (!aspit.validateDateByPrefix("targetDateFrom", "対象期間(開始)", true)) {
            return false;
        }
        if (!aspit.validateDateByPrefix("targetDateTo", "対象期間(終了)", true)) {
            return false;
        }
        if (!aspit.validateCompareDateByPrefix("targetDateFrom", "targetDateTo", "対象期間")) {
            return false;
        }
    } else {
        var $targetYmFromY = $("#targetYmFrom_Y");
        if (!aspit.validateNotEmpty($targetYmFromY, "対象期間(開始)")) {
            return false;
        }
        if (!aspit.validateNotEmpty($("#targetYmTo_Y"), "対象期間(終了)")) {
            return false;
        }
        if (aspit.getNengetsuByPrefix("targetDateFrom") > aspit.getNengetsuByPrefix("targetDateTo")) {
            alert(getAspitMessage(CODE_VALIDATE_REVERSE, "対象期間"));
            aspit.setFocus($targetYmFromY);
            return false;
        }

    }

    //店舗名：必須チェック
    if (!isTenpo) {
        if (!aspit.validateSelected($("#tenpo"), "店舗名", [])) {
            return false;
        }
    }

    //部署名：必須チェック
    if (!aspit.validateSelected($("#busho"), "店舗名", [])) {
        return false;
    }

    //従業員：数値コード８桁チェック
    if (!aspit.validateNumericCode1($("#employeeCode"), "従業員コード", 8)) {
        return false;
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

//region loadLayerDetail用の関数（詳細情報レイヤ）

/**
 * loadLayerDetailボタン押下時処理。
 *
 * @param {number} vRowNumber [WTB_勤怠承認].[行番号]
 */
function asOnClick_loadLayerDetail(vRowNumber) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    var xData = [
        {"name": "createDateTime", "value": meisaiForm.createDateTime.value},
        {"name": "rowNumber", "value": vRowNumber}
    ];

    //レイヤ表示
    as_loadLayerDetail(aspit.getFormData(null, xData, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerDetail(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerDetail"
        , url: URL_LOAD_LAYER_DETAIL
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            var xResultMessage = $("#resultMessage_loadLayerDetail").val();
            if (xResultMessage) {
                asShowLayerMessage(xResultMessage);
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
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowLayerMessage(vMessage) {
    $("#messageContainer_loadLayerDetail").removeClass("display-none");
    $("#messageText_loadLayerDetail").html(aspit.lfToBr(vMessage));
}

/**
 * メッセージ表示ブロックを非表示にする。
 */
function asHideLayerMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

//endregion

//region updateApprove用の関数（承認処理）

/**
 * updateApproveボタン押下時処理。
 */
function asOnClick_updateApprove() {
    asHideLayerMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    //承認処理実行
    as_updateApprove(aspit.getFormData(layerForm_loadLayerDetail, null, null), 0);
}

/**
 * 承認処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vRetryCount リトライ回数
 */
function as_updateApprove(vData, vRetryCount) {
    vData.push({"name": "retryCount", "value": vRetryCount});
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideLayerMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateApprove"
        , url: URL_UPDATE_APPROVE
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                // 待ち合わせ（初回は10秒）
                setTimeout(function () {
                    as_waitApprove(json);
                }, 10000);
            } else {
                if (json.resultCode === CODE_COMMAND_ERROR && vRetryCount < RETRY_MAX_COUNT) {
                    //リトライ
                    vRetryCount += 1;
                    as_updateApprove(vData, vRetryCount);
                } else {
                    asShowLayerMessage(json.resultMessage ? json.resultMessage : getAspitMessage(CODE_DB_ERROR));
                    if (json.resultCode === CODE_NO_RECORD) {
                        //申請が取り消されている場合は詳細情報を非表示化する
                        $("#mainArea_loadLayerDetail").addClass("display-none");
                    }
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                }
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowLayerMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region waitApprove用の関数（承認待ち合わせ処理）

/**
 * waitApproveの処理。
 *
 * @param {Object} jsonOfWaiting
 * @typedef {Object} jsonOfWaiting
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} shoriId
 * @property {string} batchId
 * @property {string} createDateTime
 * @property {string} rowNumber
 * @property {string} updateKintaiDateTime
 */
function as_waitApprove(jsonOfWaiting) {
    //待ち合わせ
    var xMergeData = [
        {"name": "shoriId", "value": jsonOfWaiting.shoriId},
        {"name": "batchId", "value": jsonOfWaiting.batchId},
        {"name": "createDateTime", "value": jsonOfWaiting.createDateTime},
        {"name": "rowNumber", "value": jsonOfWaiting.rowNumber},
        {"name": "updateKintaiDateTime", "value": jsonOfWaiting.updateKintaiDateTime}
    ];
    var xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitApprove"
        , url: URL_WAIT_APPROVE
        , data: xData
        , success: function (json) { // 正常系処理
            if (json.status < 100) {
                //毎秒更新チェック
                setTimeout(function () {
                    as_waitApprove(jsonOfWaiting);
                }, 1000);
            } else {
                //結果表示
                $("#mainArea_loadLayerDetail").addClass("display-none");
                asShowLayerMessage(json.resultMessage);
                asStartPagination_loadMeisai();
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowLayerMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region updateReject用の関数（却下処理）

/**
 * updateRejectボタン押下時処理。
 */
function asOnClick_updateReject() {
    asHideLayerMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateReject()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    //却下処理実行
    as_updateReject(aspit.getFormData(layerForm_loadLayerDetail, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateReject() {
    //却下理由：全角50文字チェック
    if (!aspit.validateMaxLength($("#reason_loadLayerDetail"), "却下理由", 50)) {
        return false;
    }

    //チェックOK
    return true;
}


/**
 * 却下処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateReject(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideLayerMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateReject"
        , url: URL_UPDATE_REJECT
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            $("#mainArea_loadLayerDetail").addClass("display-none");
            asShowLayerMessage(json.resultMessage);
            asStartPagination_loadMeisai();
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowLayerMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
