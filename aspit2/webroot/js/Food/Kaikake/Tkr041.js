/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global URL_PREVIEW: false */
/*global URL_WAIT_PREVIEW: false */
/*global URL_LOAD_HISTORY_LAYER: false */
/*global URL_GET_KIGYO_SHIIRE_DATA: false */

/**
 * 「買掛元帳（FC）」画面用JavaScriptファイル
 *
 * @version Rev 19.4.16  No.18_015 軽減税率対応(s-57) 新規作成 by 白水
 * @version Rev 19.6.26  No.18_015 軽減税率対応(s-57) by 松尾
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} targetDateMethod
 */

//DateObj
var dateTargetDateFrom;
var dateTargetDateTo;
//セレクトボックス用のDeferredインタフェース
var dfd_shiiresaki;
var dfd_kigyo;
var kigyoInfoList;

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
            case "commandPreview":
                //プレビュー（コマンドリスト）
                asOnClick_preview();
                break;
            case "commandLoadHistoryLayer":
                //履歴レイヤ（コマンドリスト）
                asOnClick_loadHistoryLayer();
                break;
            case "commandConfigurePdf":
                //ダミー（コマンドリスト）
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
            case "img_targetDateFrom_calender":
                //日付範囲(From)（抽出条件コンテンツ・カレンダー） '%>
                dateTargetDateFrom.openCalendar();
                break;
            case "img_targetDateTo_calender":
                //日付範囲(To)（抽出条件コンテンツ・カレンダー） '%>
                dateTargetDateTo.openCalendar();
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * TODO: 動作確認のためのダミーボタン用・後で消してください
     */
    $(document).on("click", "#tabArea_loadHistoryLayer .criteria-tab-item-off", function () {
        asOnClick_loadHistoryLayer_tab(this);
    });
    $(document).on("click", "#downloadTable_loadHistoryLayer .show-detail", function () {
        asOnClick_loadHistoryLayer_detailLink(this);
    });

    /*--------------------
     * DateObj取得
     */
    dateTargetDateFrom = aspit.getDateObj("targetDateFrom", "対象日(From)");
    dateTargetDateFrom.minYear = MIN_YEAR;
    dateTargetDateFrom.maxYear = MAX_YEAR;
    dateTargetDateTo = aspit.getDateObj("targetDateTo", "対象日(To)");
    dateTargetDateTo.minYear = MIN_YEAR;
    dateTargetDateTo.maxYear = MAX_YEAR;
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //企業セレクト用
    var $kigyo = $("#kigyo");
    var kigyoCriteriaFactory = function () {
        return {};
    };
    dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, null, false, [{
        value: "0",
        text: "全ての企業"
    }]);

    //仕入先セレクト用
    var shiiresakiCriteriaFactory = function () {
        var kigyoCode = $kigyo.val() - 0;
        return {
            "kigyoCode": kigyoCode,
            "flagRefineOnlyKigyo": "0",
            "fixOnly": (kigyoCode === 0)
        };
    };
    dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresaki", "#shiiresaki", "code", "name", shiiresakiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての仕入先"
    }]);

    /*--------------------
     * 検索レイヤ表示用
     */

    /*--------------------
     * 検索フォームイベント割り当て
     */
    // 検索フォーム：日付範囲
    $(document).on("change", "#targetDateFrom_Y, #targetDateFrom_M, #targetDateFrom_D", function () {
        dateTargetDateFrom.setWeekName();
    });
    $(document).on("change", "#targetDateTo_Y, #targetDateTo_M, #targetDateTo_D", function () {
        dateTargetDateTo.setWeekName();
    });
    //企業セレクトの変更イベント
    $(document).on("change", "#kigyo", function () {
        dfd_shiiresaki().then(asRewriteTargetDate());
    });
    //仕入先セレクトの変更イベント
    $(document).on("change", "#shiiresaki", function () {
        asRewriteTargetDate();
    });
    //検索フォーム：買掛元帳の対象日・指定方法
    $(document).on("change", "#searchForm input[name=targetDateMethod]", asToggleTargetDate);
    /*--------------------
    * 出力履歴レイヤーイベント割り当て
    */
    $(document).on("click", "#detailArea_loadHistoryLayer .preview-download-button", function () {
        var shoriId = $(this).parent().find(".shoriId").val();
        aspit.showPdfByPreviewLog(shoriId, "買掛元帳");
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
    }
    asToggleTargetDate();
    //曜日セット
    dateTargetDateFrom.setWeekName();
    dateTargetDateTo.setWeekName();
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    //表示制御
    asToggleSearchBlock(true);
    //企業または仕入先企業の基準日データの取得
    getItemListKigyoShiire();
    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandPreview,#commandLoadHistoryLayer,#commandConfigurePdf").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    $("#kigyo, #shiiresaki").empty();
    dfd_kigyo().then(dfd_shiiresaki()).always(aspit.closeLoadingWait);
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
 * 対象日の変更時処理。
 */
function asToggleTargetDate() {
    var $targetGetsudo = $("#targetGetsudo");
    var $targetDateFromTo = $("#targetDateFromTo");
    switch ($(searchForm.targetDateMethod).filter(":checked").val()) {
        case "0":
            //月度
            $targetGetsudo.removeClass("display-none");
            $targetDateFromTo.addClass("display-none");
            break;
        case "1":
            //範囲指定
            $targetGetsudo.addClass("display-none");
            $targetDateFromTo.removeClass("display-none");
            break;
    }
}

/**
 * 企業または仕入先企業の基準日データの取得処理。
 *
 */
function getItemListKigyoShiire() {
    var data = aspit.getFormData(null, null, null);
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "getItemListKigyoShiire"
        , url: URL_GET_KIGYO_SHIIRE_DATA
        , data: data
        , success: function (jsonData) { // 正常系処理
            kigyoInfoList = jsonData["list"];
        }
        , error: function () { // Ajaxエラー時処理
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
    });
}

/**
 * 対象日書き換え処理。
 *
 */
function asRewriteTargetDate() {
    //変数初期化
    var getsudoSelectData = "";
    var getsudoDateFromSelectData = "";
    var getsudoDateToSelectData = "";
    //企業セレクト・仕入先セレクトデータ取得
    var kigyoCode = $("#kigyo").val() - 0;
    var shiiresakiCode = $("#shiiresaki").val() - 0;
    //企業・仕入先企業データカウント取得
    var dataCount = kigyoInfoList.length;

    //対象日を設定する
    //企業名が"すべての企業"の場合
    if (kigyoCode === 0) {
        getsudoSelectData = LOGON_TARGET_GETSUDO;
        getsudoDateFromSelectData = LOGON_TARGET_DATE_FROM;
        getsudoDateToSelectData = LOGON_TARGET_DATE_TO;
    } else {
        //企業名が"すべての企業"以外の場合
        //kigyoInfoListのデータと選択した企業が一致した場合
        for (var idx = 0; idx < dataCount; idx++) {
            var listDataKigyoCode = kigyoInfoList[idx]["kigyoCode"] - 0;
            var listDataShiiresakiCode = kigyoInfoList[idx]["shiiresakiCode"] - 0;
            //仕入先名が"全ての仕入先"の場合
            if (shiiresakiCode === 0) {
                if (listDataKigyoCode === kigyoCode) {
                    getsudoSelectData = kigyoInfoList[idx]["kigyoGetsudo"];
                    getsudoDateFromSelectData = kigyoInfoList[idx]["kigyoGetsudoFromTo"].substr(0, 10);
                    getsudoDateToSelectData = kigyoInfoList[idx]["kigyoGetsudoFromTo"].substr(10, 10);
                    break;
                }
            } else {
                if (listDataShiiresakiCode === shiiresakiCode) {
                    getsudoSelectData = kigyoInfoList[idx]["shiiresakiKigyoGetsudo"];
                    getsudoDateFromSelectData = kigyoInfoList[idx]["shiiresakiKigyoGetsudoFromTo"].substr(0, 10);
                    getsudoDateToSelectData = kigyoInfoList[idx]["shiiresakiKigyoGetsudoFromTo"].substr(10, 10);
                    break;
                }
            }
        }
    }
    //対象日書き換え
    //年度
    var $targetGetsudo_Y = $("#targetGetsudo_Y");
    var $targetGetsudo_M = $("#targetGetsudo_M");
    if (getsudoSelectData.length >= 7) {
        $targetGetsudo_Y.val(getsudoSelectData.substr(0, 4));
        $targetGetsudo_M.val(getsudoSelectData.substr(5, 2));
    }
    //年月日
    var $targetDateFrom_Y = $("#targetDateFrom_Y");
    var $targetDateFrom_M = $("#targetDateFrom_M");
    var $targetDateFrom_D = $("#targetDateFrom_D");
    var $targetDateTo_Y = $("#targetDateTo_Y");
    var $targetDateTo_M = $("#targetDateTo_M");
    var $targetDateTo_D = $("#targetDateTo_D");
    if (getsudoDateFromSelectData.length >= 10) {
        $targetDateFrom_Y.val(getsudoDateFromSelectData.substr(0, 4));
        $targetDateFrom_M.val(getsudoDateFromSelectData.substr(5, 2));
        $targetDateFrom_D.val(getsudoDateFromSelectData.substr(8, 2));
    }
    if (getsudoDateToSelectData.length >= 10) {
        $targetDateTo_Y.val(getsudoDateToSelectData.substr(0, 4));
        $targetDateTo_M.val(getsudoDateToSelectData.substr(5, 2));
        $targetDateTo_D.val(getsudoDateToSelectData.substr(8, 2));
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

//region preview用の関数（帳票生成）

/**
 * previewボタン押下時処理。
 *
 * ※waitが定義されていない場合、帳票の内容は確認できません。
 */
function asOnClick_preview() {
    asHideMainMessage();
    //入力検索条件を検証する
    if (!afValidate_preview()) {
        return;
    }
    //hidden値のセット
    asSetHiddenBySearchForm();
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    var xData = aspit.getFormData(searchForm, null, null);
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asOnClick_preview"
        , url: URL_PREVIEW
        , data: xData
        , success: function (jsonOfPdf) { // 正常系処理
            if (jsonOfPdf.resultCode === CODE_SUCCESSFUL) {
                //履歴レイヤを表示
                as_loadHistoryLayer(aspit.getFormData(null, null, null));
                // 2秒後に待ち合わせ処理呼び出し
                setTimeout(function () {
                    as_waitPreview(jsonOfPdf);
                }, 5000);
            } else {
                asShowMainMessage(jsonOfPdf.resultMessage);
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
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_preview() {
    //対象日必須チェック
    switch ($(searchForm.targetDateMethod).filter(":checked").val()) {
        case "0":
            //対象日(月度)：必須チェック
            var $targetGetsudo_Y = $("#targetGetsudo_Y");
            var $targetGetsudo_M = $("#targetGetsudo_M");

            if (!aspit.validateNotEmpty($targetGetsudo_Y, "月度")) {
                aspit.setFocus($targetGetsudo_Y);
                return false;
            }
            if (!aspit.validateNotEmpty($targetGetsudo_M, "月度")) {
                aspit.setFocus($targetGetsudo_M);
                return false;
            }
            break;
        case "1":
            var $targetGetsudo_From_Y = $("#targetGetsudoFrom_Y");
            var $targetGetsudo_To_Y = $("#targetGetsudoTo_Y");
            //対象日(範囲指定)：必須チェック
            if (!aspit.validateDateByPrefix("targetDateFrom", "対象日（開始日）", true, false)) {
                aspit.setFocus($targetGetsudo_From_Y);
                return false;
            }
            if (!aspit.validateDateByPrefix("targetDateTo", "対象日（終了日）", true, false)) {
                aspit.setFocus($targetGetsudo_To_Y);
                return false;
            }
            //対象日(範囲指定)：範囲チェック
            if (!aspit.validateCompareDateByPrefix("targetDateFrom", "targetDateTo", "対象日")) {
                aspit.setFocus($targetGetsudo_From_Y);
                return false;
            }
            break;
    }

    //企業名必須チェック
    if (!aspit.validateSelected($("#kigyo"), "企業名", [])) {
        return false;
    }
    //仕入先名必須チェック
    if (!aspit.validateSelected($("#shiiresaki"), "仕入先名", [])) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 検索領域のhidden値をセットする
 *
 */
function asSetHiddenBySearchForm() {
    //セレクトボックスの選択値の最初のテキストを取得
    $("#kigyoFirstSelected").val($("#kigyo").find("option:selected:first").text());
    $("#shiiresakiFirstSelected").val($("#shiiresaki").find("option:selected:first").text());
}

//endregion

//region waitPreview用の関数（帳票生成待ち合わせ）

/**
 * waitPreviewの処理。
 *
 * @param {Object} jsonOfPdf
 * @typedef {Object} jsonOfPdf
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} batchId
 * @property {string} shoriId
 */
function as_waitPreview(jsonOfPdf) {
    //待ち合わせ
    var xMergeData = [
        {"name": "batchId", "value": jsonOfPdf.batchId}
        ,
        {"name": "shoriId", "value": jsonOfPdf.shoriId}
    ];
    var xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitPreview"
        , url: URL_WAIT_PREVIEW
        , data: xData
        , success: function (json) { // 正常系処理
            if ($("#layerLevel1Container").css("display") === "block") {
                if (json.status < 100) {
                    if (json.status > 0) {
                        $("#shoriStatusDownload_" + jsonOfPdf.shoriId).text("処理中(" + json.status + "/5)");
                    }
                    //毎秒更新チェック
                    setTimeout(function () {
                        as_waitPreview(jsonOfPdf);
                    }, 1000);
                } else {
                    //履歴レイヤを再表示
                    as_loadHistoryLayer(aspit.getFormData(null, null, null));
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

//region loadHistoryLayer用の関数（出力履歴レイヤー）

/**
 * loadHistoryLayerボタン押下時処理。
 */
function asOnClick_loadHistoryLayer() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_loadHistoryLayer(aspit.getFormData(null, null, null));
}

/**
 * 履歴レイヤ表示処理。
 *
 * @param {object} vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadHistoryLayer(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadHistoryLayer"
        , url: URL_LOAD_HISTORY_LAYER
        , data: vData
        , success: function () {
            var resultCode = $("#resultCode_loadHistoryLayer").val() - 0;
            initialize_loadHistoryLayer(resultCode);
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
 */
function initialize_loadHistoryLayer(resultCode) {
    var xLayerLevel = 1;
    switch (resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
            //グローバル変数に格納
            openTimestamp_loadHistoryLayer = $("#openTimestamp_loadHistoryLayer").val();
            var xExistsProcessing = $("#existsProcessing_loadHistoryLayer").val() === "1";
            var $meisaiMassage = $("#meisaiMassage");

            //レイヤを初期化して表示
            if (xExistsProcessing) {
                $meisaiMassage.removeClass("display-none");
            } else {
                $meisaiMassage.addClass("display-none");
            }
            aspit.openLayer(xLayerLevel);

            // 処理中データが存在する場合１分毎に再表示
            if (xExistsProcessing) {
                setTimeout(function () {
                    // 出力履歴レイヤを表示し続けているとき
                    if ($("#layerLevel1Container").css("display") === "block" && openTimestamp_loadHistoryLayer === $("#openTimestamp_loadHistoryLayer").val()) {
                        as_loadHistoryLayer(aspit.getFormData(null, null, null));
                    }
                }, 60000);
            }
            break;
        default:
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
    }
}

/**
 * 履歴レイヤの詳細表示切り替え処理。
 *
 * @param {object} obj 押下されたセルのオブジェクト
 */
function asOnClick_loadHistoryLayer_detailLink(obj) {
    var $targetRow = $(obj).parents("tr").next();
    if ($targetRow.hasClass("display-none")) {
        $targetRow.removeClass("display-none");
    } else {
        $targetRow.addClass("display-none");
    }
}

//endregion