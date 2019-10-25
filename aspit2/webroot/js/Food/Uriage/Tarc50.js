/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global URL_GET_TEMPLATE_DATA_LIST: false */
/*global URL_LOAD_LAYER_DOWNLOAD_HISTORY: false */
/*global URL_PREVIEW: false */
/*global URL_WAIT_FOR_PREVIEW: false */
/*global downloadForm: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} outputTemplate
 * @property {Object} targetDate_Y
 * @property {Object} targetDate_M
 * @property {Object} targetDate
 * @property {Object} tenpoPkey
 * @property {Object} menuInfo
 * @property {Object} outputOfTurnoverRate
 */

/**
 * 「Excel帳票出力(画面)」画面用JavaScriptファイル
 *
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
 */

//DateObj
//セレクトボックス用のDeferredインタフェース
var dfd_tenpoPkey;
//出力テンプレートデータセット
var outputTemplate;
var currentOutputTemplate;
// レイヤを開いた時刻
var openTimestamp;

//region 共通定義の上書き関数

/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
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
                // ダウンロード（コマンドリスト）
                asOnClick_preview();
                break;
            case "commandDownloadHistory":
                // ダウンロード履歴（コマンドリスト）
                asOnClick_loadLayerDownloadHistory();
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
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    // load_layer_download_history用
    // 検索設定参照押下時
    $(document).on("click", ".moreInformation", function () {
        $(this).parent().parent().next().toggleClass("display-none");
    });

    //ファイル名押下時
    $(document).on("click", ".downloadFileName", function () {
        var $shoriId = $(this).next().val();
        asOnClick_download($shoriId);
    });

    // 出力テンプレート変更時　メニュー情報／回転率出力表示切替
    $(document).on("change", "#outputTemplate", function () {
        asOnChangeOutputTemplate($(this).val());
    });

    /*--------------------
     * DateObj取得
     */
    /*--------------------
    * セレクトボックスDeferredインタフェース作成
    */
    //店舗セレクト用
    var $tenpoPkey = $("#tenpoPkey");
    var tenpoCriteriaFactory;
    if ($tenpoPkey.length) {
        tenpoCriteriaFactory = function () {
            return {};
        };
        dfd_tenpoPkey = aspit.createSelectboxDeferred("tenpo", "#tenpoPkey", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての店舗"
        }]);
    }

    /*--------------------
     * 検索レイヤ表示用
     */
    if ($tenpoPkey.length) {
        // 企業ログイン時
        aspit.apiSearch["tenpo"] = new AspitSearchTenpo();
        $(document).on("click", "#idTenpoSearch", function () {
            aspit.openSearchLayer(1, "tenpo", "#tenpoPkey", "pkey", "name", tenpoCriteriaFactory);
        });
    }
    return true;
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書き★
 *
 * @param vResetFlg リセット時のみtrue
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
        $("#outputTemplate").change();
    }

    //表示制御
    asToggleSearchBlock(true);

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandDownload, #commandDownloadHistory").removeClass("display-none");
    }

    //クッキー値の適用
    asLoadCookie();

    //セレクトボックス初期化処理
    // 企業ログイン時
    //セレクトボックス全部クリア
    var $tenpoPkey = $("#tenpoPkey");
    if ($tenpoPkey.length) {
        $tenpoPkey.empty();
        dfd_tenpoPkey()
            .fail(function () {
                asShowCriticalErrorMessage(CODE_DB_ERROR);
            })
            .always(function () {
                asInitializeEndLogic(vResetFlg);
            });
    } else {
        asInitializeEndLogic(vResetFlg);
    }
}

//region getTemplateDataList用の関数

/**
 * asInitialize()の終了時処理。
 *
 * @param vResetFlg リセット時のみtrue
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
 */
function asInitializeEndLogic(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    } else {
        //検索フォームのデータを設定する
        as_getTemplateDataList(aspit.getFormData(null, null, null));
    }
}

/**
 * 取得実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
 */
function as_getTemplateDataList(vData) {

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getTemplateDataList"
        , url: URL_GET_TEMPLATE_DATA_LIST
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.result["resultCode"] === CODE_SUCCESSFUL) {
                // 出力テンプレートのセット
                asSetOutputTemplate(json.result["outputTemplate"]);
            } else {
                as_getTemplateDataList_error(json.result["resultCode"]);
            }
        }
        , error: function () { // Ajaxエラー時処理
            as_getTemplateDataList_error(CODE_DB_ERROR);
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 取得実行処理「as_getTemplateDataList()」のエラー時処理。
 *
 * @param vResultMessage 結果コード
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
 */

function as_getTemplateDataList_error(vResultMessage) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //ボタンの無効化
    $("#commandDownload, #commandDownloadHistory, #commandToggleCriteria, #actionToggleCriteria, #actionResetCriteria").addClass("display-none");
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(vResultMessage));
}

//endregion

/**
 * 表示初期処理（ｾﾚｸﾄﾎﾞｯｸｽ：出力テンプレートのセット／参照可能期間ﾃｷｽﾄ）。
 *
 * @param vOutputTemplate 出力ﾃﾝﾌﾟﾚｰﾄ
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
 */
function asSetOutputTemplate(vOutputTemplate) {
    outputTemplate = {};
    var xOutputTemplateData = vOutputTemplate;
    var $outputTemplate = jQuery("#outputTemplate");
    var xFirstValue = xOutputTemplateData[0]["value"];

    // value値をキーにしてoutputTemplateに追加 ＆ aspit.createSelectboxDeferred() のロジックを真似て、セレクトボックスの<option>を構築。
    $outputTemplate.empty();
    for (var i = 0; i < xOutputTemplateData.length; i++) {
        var xValueKey = xOutputTemplateData[i]["value"];
        var xText = xOutputTemplateData[i]["text"];
        outputTemplate[xValueKey] = xOutputTemplateData[i];
        $("<option>").attr("value", xValueKey).addClass("data").text(xText).appendTo($outputTemplate);
    }
    $outputTemplate.children("option:first").prop("selected", true);

    //出力テンプレート変更時処理の呼び出し
    asOnChangeOutputTemplate(xFirstValue);
}

/**
 * 出力テンプレートセレクトボックスの変更時処理。
 *
 * @param vValueKey 出力テンプレートセレクトボックスの選択値
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 吉村
 */
function asOnChangeOutputTemplate(vValueKey) {
    // 選択中出力テンプレートを保存
    currentOutputTemplate = outputTemplate[vValueKey];
    if (currentOutputTemplate) {
        //メニュー情報の表示
        if (currentOutputTemplate["menuInfo"]) {
            $("#tr_menuInfo").removeClass("display-none");
        } else {
            $("#tr_menuInfo").addClass("display-none");
        }
        //回転率の表示
        if (currentOutputTemplate["outputOfTurnoverRate"]) {
            $("#tr_outputOfTurnoverRate").removeClass("display-none");
        } else {
            $("#tr_outputOfTurnoverRate").addClass("display-none");
        }

        $("#referLimitText").text(currentOutputTemplate["referLimitText"]);
    } else {
        //異常時・本来あり得ない
        $("#tr_menuInfo").removeClass("display-none");
        $("#tr_outputOfTurnoverRate").removeClass("display-none");
        $("#referLimitText").text("");
    }
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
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
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数

/**
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 * * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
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
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
 */
function afValidateSearchForm() {

    var $outputTemplate = $("#outputTemplate");
    if ($outputTemplate[0].options.value === "") {
        alert("出力テンプレートを選択してください。");
        $outputTemplate.focus();
        return false;
    }

    var xTargetGetsudo = $("#targetDate_Y").val() + "/" + $("#targetDate_M").val();
    if (xTargetGetsudo < currentOutputTemplate["referLimitGetsudo"]) {
        alert(getAspitMessage(CODE_FOOD_VALIDATE_OUT_OF_REFER_LIMIT) + "\n" + currentOutputTemplate["referLimitText"]);
        return false;
    }

    //選択店舗のチェック
    var $tenpoPkey = $("#tenpoPkey");
    if ($tenpoPkey.length) {
        var xTenpoPkey = $tenpoPkey.val();
        if (!xTenpoPkey) {
            alert("店舗名は一つ以上選択してください。");
            return false;
        }
        if (($tenpoPkey[0].selectedIndex === 0 && $tenpoPkey[0].length - 1 > 50) || xTenpoPkey.length > 50) {
            alert("店舗名は最大50件まで選択できます。");
            return false;
        }
    }
    //チェックOK
    return true;
}

/**
 * クッキーを保存する。
 *
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
 */
function asSaveCookie() {
    // ラジオボタン：回転率出力 のクッキーを保存する。
    aspit.saveCookie("outputOfTurnoverRate", $("[name=outputOfTurnoverRate]:checked").val());
}

/**
 * クッキーを読み込む。
 *
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
 */
function asLoadCookie() {
    // ラジオボタン：回転率出力 のクッキーを読み込む。
    $("input[name=outputOfTurnoverRate]").val([aspit.loadCookie("outputOfTurnoverRate", 0)]);
}

//endregion

//region loadLayerDownloadHistory用の関数

/**
 * メッセージ表示ブロックに指定メッセージを表示する。(load_layer_download_history)
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
 */
function asShowMainMessage_loadLayerDownloadHistory(vMessage) {
    $("#messageText_loadLayerDownloadHistory").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerDownloadHistory").removeClass("display-none");
}


/**
 * loadLayerDownloadHistoryボタン押下時処理。
 *
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
 */
function asOnClick_loadLayerDownloadHistory() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_loadLayerDownloadHistory(aspit.getFormData(null, null, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
 */
function as_loadLayerDownloadHistory(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    $("#resultContainer").empty().hide();
    asHideMainMessage();

    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerDownloadHistory"
        , url: URL_LOAD_LAYER_DOWNLOAD_HISTORY
        , data: vData
        , success: as_loadLayerDownloadHistory_success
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
 * レイヤ表示処理「as_loadLayerDownloadHistory()」の成功時処理。
 *
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
 */
function as_loadLayerDownloadHistory_success() {
    var xLayerLevel = 1;
    var $resultCode = $("#resultCode_loadLayerDownloadHistory").val() - 0;
    switch ($resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
            //グローバル変数に格納
            var $openTimestampLoadLayerDownloadHistory = $("#openTimestamp_loadLayerDownloadHistory");
            openTimestamp = $openTimestampLoadLayerDownloadHistory.val();

            var xExistsProcessing = $("#existsProcessing_loadLayerDownloadHistory").val();

            // 処理中メッセージの表示／非表示
            if (xExistsProcessing) {
                $("#processing_message").removeClass("display-none");
            } else {
                $("#processing_message").addClass("display-none");
            }

            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);

            // 処理中データが存在するとき再表示
            if (xExistsProcessing) {
                var xOpenTimestamp = $openTimestampLoadLayerDownloadHistory.val();
                setTimeout(function () {
                    // 出力履歴レイヤを表示し続けているとき
                    if ($("#layerLevel1Container").css("display") === "block" && openTimestamp === xOpenTimestamp) {
                        as_loadLayerDownloadHistory(aspit.getFormData(null, null, null));
                    }
                }, 60000);
            }
            break;
        default:
            asShowMainMessage_loadLayerDownloadHistory(getAspitMessage($resultCode));
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
    }
}

//endregion

//region preview用の関数

/**
 * previewボタン押下時処理。
 *
 * ※waitが定義されていない場合、帳票の内容は確認できません。
 *
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
 */
function asOnClick_preview() {
    //入力チェック
    if (!afValidateSearchForm()) {
        return;
    }

    asHideMainMessage();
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
        , success: function (json) { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //クッキー保存
                asSaveCookie();
                //履歴レイヤ表示
                as_loadLayerDownloadHistory(aspit.getFormData(null, null, null));
                // 待ち合わせ
                setTimeout(function () {
                    as_waitForPreview(json);
                }, 5000);
            } else {
                //Ajaxエラー
                asShowMainMessage(getAspitMessage(json.resultCode));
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

//endregion

//region waitForPreview用の関数

/**
 * waitForPreviewの処理。
 *
 * ※帳票待ち合わせのサンプル。
 * ※このサンプルはpreviewForPreviewが定義されていない場合、呼び出されません。
 *
 * @param {Object} jsonOfPdf
 * @typedef {Object} json
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} shoriId
 * @property {string} batchId
 * @property {string} status
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
 */
function as_waitForPreview(jsonOfPdf) {
    var xMergeData = [
        {"name": "shoriId", "value": jsonOfPdf.shoriId}
        ,
        {"name": "batchId", "value": jsonOfPdf.batchId}
    ];
    var xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "asWaitPdf"
        , url: URL_WAIT_FOR_PREVIEW
        , data: xData
        , success: function (json) { // 正常系処理
            // ﾒｯｾｰｼﾞ更新
            if (json.status < 5) {
                $("#shoriStatus_" + json.shoriId).text("処理中（" + json.status + "/5)");
                setTimeout(function () {
                    as_waitForPreview(jsonOfPdf);
                }, 5000);
            } else if ($("#layerLevel1Container").css("display") === "block") {
                //レイヤ再表示
                as_loadLayerDownloadHistory(aspit.getFormData(null, null, null));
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

//region download用の関数

/**
 * downloadボタン押下時処理。
 *
 * @typedef {Object} downloadForm
 * @property {Object} shoriId
 *
 * @param vShoriId 処理ID
 * @version Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
 */
function asOnClick_download(vShoriId) {
    downloadForm.shoriId.value = vShoriId;
    downloadForm.submit();
}

//endregion
