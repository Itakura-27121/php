/*以下、グローバル変数定義 */
/*global convertListForm: false */
/*global convertDetailForm: false */
/*global URL_LOAD_LAYER_CONVERT_DETAIL: false */
/*global URL_LOAD_LAYER_PERIODIC_OUTPUT_HISTORY: false */
/*global URL_DELETE_CONVERT_KUBUN: false */
/*global URL_UPDATE_CONVERT_KUBUN: false */
/*global FC_MODE: false */
/*global IS_POPUP: false */

/**
 * 変換表フォームの要素定義
 *
 * @typedef {Object} convertListForm
 */

/**
 * 変換表明細フォームの要素定義
 *
 * @typedef {Object} convertDetailForm
 */

/**
 * 「勤怠データ変換表設定」画面用JavaScriptファイル
 *
 * @version Rev 18.8.27  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 * @version Rev 18.11.1  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 適用区分設定(tbf203)追加 by 力久
 */

//編集フラグ
var isModified_convertDetailForm;
//処理モード：新規登録
var SHORI_MODE_INSERT = "1";
//処理モード：更新
var SHORI_MODE_UPDATE = "2";
//処理モード：削除
var SHORI_MODE_DELETE = "3";
//画面遷移用URL文字列
var urlString = FC_MODE === 0 ? "" : "?fcmode=" + FC_MODE;
if (IS_POPUP) {
    urlString += urlString === "" ? "?popup=1" : "&popup=1";
}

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
        var $shoriMode = $("#shoriMode");
        switch (this.id) {
            case "commandSearchCondition":
                //条件設定（コマンドリスト）
                asOpenTBF200();
                break;
            case "commandPattern":
                //パターン設定（コマンドリスト）
                $shoriMode.val("");
                asOpenTBF201();
                break;
            case "commandConvert":
                //変換表設定（コマンドリスト）
                $shoriMode.val("");
                asOpenTBF202();
                break;
            case "commandApplyKubun":
                //適用区分設定（コマンドリスト）
                asOpenTBF203();
                break;
            case "commandInsertForConvert":
                //新規追加（コマンドリスト）
                $shoriMode.val(SHORI_MODE_INSERT);
                asOnClick_loadLayerConvertDetail(aspit.getFormData(null, null, null));
                break;
            case "commandFixedTermOutputHistory":
                //定期出力実行履歴（コマンドリスト）
                asOnClickPeriodicOutputHistory();
                break;
            case "commandLayoutDocument":
                //レイアウト資料（コマンドリスト）
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "saveForConvertSub":
                //更新（勤怠データ変換表設定（明細）レイヤ）
                asOnClick_updateConvertKubun();
                break;
            case "addRowForConvertSub":
                //行追加（勤怠データ変換表設定（明細）レイヤ）
                asOnClickAddRowForConvertSub();
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * 勤怠データ変換表設定フォームイベント割り当て
     */
    //勤怠データ変換表設定フォーム：明細設定
    $(document).on("click", ".convertDetailConfig", function () {
        $("#shoriMode").val(SHORI_MODE_UPDATE);
        var sendArray = $(this).parent().parent().find(".convert-info").toArray();
        asOnClick_loadLayerConvertDetail(aspit.getFormData(null, sendArray, null));

    });
    //勤怠データ変換表設定フォーム：削除
    $(document).on("click", ".delete-convert-kubun", function () {
        $("#shoriMode").val(SHORI_MODE_DELETE);
        var sendArray = $(this).parent().parent().find(".convert-info").toArray();
        asOnClick_deleteConvertKubun(aspit.getFormData(null, sendArray, null));
    });

    /*--------------------
     * 勤怠データ変換表設定（明細）フォームイベント割り当て
     */
    //勤怠データ変換表設定（明細）フォーム：削除
    $(document).on("click", ".delete-convert-kubun-sub", function () {
        $(this).parent().parent().remove();
    });

    /*--------------------
     * 変換表フォームイベント割り当て
     */
    //変換表フォーム：編集フラグの有効可
    $(document).on("change", "#convertDetailForm input, #convertDetailForm select", function () {
        isModified_convertDetailForm = true;
    });

    //▼▼▼ Tbf200, Tbf201, Tbf202で全て同じ ▼▼▼

    /*--------------------
     * 定期出力実行履歴レイヤイベント割り当て
     */
    //定期出力実行履歴レイヤフォーム：ダウンロードパターンリスト
    $(document).on("change", "#downloadPatternList", function () {
        var className = $(this).val();
        var $fixedTermOutputLog = $(".fixed-term-output-log");
        $fixedTermOutputLog.addClass("display-none");
        if (className === "0") {
            //全パターン
            $fixedTermOutputLog.removeClass("display-none");
        } else {
            $("." + className).removeClass("display-none");
        }
    });
    //定期出力実行履歴レイヤフォーム：ダウンロード
    $(document).on("click", ".csv-download-button", function () {
        $(downloadFileForm.shoriId).val($(this).find(".shori-id").val());
        downloadFileForm.submit();
    });

    //▲▲▲ Tbf200, Tbf201, Tbf202で全て同じ ▲▲▲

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
        convertListForm.reset();
    }
    var $shoriMode = $("#shoriMode");
    switch ($shoriMode.val()) {
        case SHORI_MODE_INSERT:
            //新規登録
            asShowMainMessage(getAspitMessage(CODE_INSERT_SUCCESSFUL));
            break;
        case SHORI_MODE_UPDATE:
            //更新
            asShowMainMessage(getAspitMessage(CODE_UPDATE_SUCCESSFUL));
            break;
        case SHORI_MODE_DELETE:
            //削除
            asShowMainMessage(getAspitMessage(CODE_DELETE_SUCCESSFUL));
            break;
        default:
            asHideMainMessage();
            break;
    }
    $shoriMode.val("");
    aspit.closeLoadingWait();
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_convertDetailForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "勤怠データ変換表設定"))) {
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
    if (isModified_convertDetailForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
        isModified_convertDetailForm = false;
    }
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数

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
 * 明細設定リンク押下時処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asOnClick_loadLayerConvertDetail(vData) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //勤怠データ変換表設定(明細)レイヤ表示
    as_loadLayerConvertDetail(vData);
}

/**
 * 勤怠データ変換表設定(明細)レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerConvertDetail(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerConvertDetail"
        , url: URL_LOAD_LAYER_CONVERT_DETAIL
        , data: vData
        , success: function () {
            asInitialize_ConvertDetailLayer();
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
 * 勤怠データ変換表設定(明細)レイヤ初期化処理。
 *
 */
function asInitialize_ConvertDetailLayer() {
    //フォームコンポーネントの初期化
    convertDetailForm.reset();
}

/**
 * 削除ボタン押下時処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asOnClick_deleteConvertKubun(vData) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    isModified_convertDetailForm = false;

    //削除実行
    as_deleteConvertKubun(vData);
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteConvertKubun(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteConvertKubun"
        , url: URL_DELETE_CONVERT_KUBUN
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage !== "") {
                //メッセージ表示
                asShowMainMessage(json.resultMessage);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            } else {
                asOpenTBF202();
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region load_conversion_table_advanced_setting用の関数

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessageForConvertSub(vMessage) {
    $("#messageTextForConvertSub").html(aspit.lfToBr(vMessage));
    $("#messageContainerForConvertSub").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 */
function asHideMainMessageForConvertSub() {
    $("#messageTextForConvertSub").empty();
    $("#messageContainerForConvertSub").addClass("display-none");
}

/**
 * 行追加ボタン押下時処理(明細レイヤ)。
 *
 */
function asOnClickAddRowForConvertSub() {
    var $table = $("#detailTable_loadLayerConvertDetail");

    //追加行用のテンプレートをコピーする
    var $tr = $("#templateTableForConvertSub").find("tbody").find("tr").clone();

    //ASPITコード、勤怠データ側コードの非活性を解除
    $tr.find(".convertSubAspitCode").removeAttr("disabled");
    $tr.find(".convertSubCode").removeAttr("disabled");

    //属性を変更する
    var $keys = $table.find(".key");
    var keys = $keys.map(function () {
        return this.value;
    }).get();
    var xIdx = Math.max.apply(null, keys);
    if ($.isNumeric(xIdx)) {
        xIdx += 1;
    } else {
        xIdx = 0;
    }
    asRenameForConvertSub($tr, xIdx);

    //明細テーブルに行を追加する
    $table.find("tbody").append($tr);
}

/**
 * 属性変更処理(明細レイヤ)。
 *
 * @param $tr 対象行
 * @param vIdx インデックス
 */
function asRenameForConvertSub($tr, vIdx) {
    //ASPITコード
    $tr.find(".convertSubAspitCode").attr({
        "name": "convertMotoCode_" + vIdx,
        "id": "convertMotoCode_" + vIdx
    });
    //勤怠データ側コード
    $tr.find(".convertSubCode").attr({
        "name": "convertSakiCode_" + vIdx,
        "id": "convertSakiCode_" + vIdx
    });
    //明細のインデックス
    $tr.find(".key").attr({
        "value": vIdx
    });
}

/**
 * 更新ボタン押下時処理。
 *
 */
function asOnClick_updateConvertKubun() {
    //メッセージを非表示
    asHideMainMessageForConvertSub();
    //一番上にスクロールさせる
    aspit.scrollTop();
    //明細行のインデックスを取得
    var $keys = $("#detailTable_loadLayerConvertDetail").find(".key");
    var keys = $keys.map(function () {
        return this.value;
    }).get();
    //入力データを検証する
    if (!afValidate_updateConvertKubun(keys)) {
        return;
    }
    isModified_convertDetailForm = false;
    var xMergeData = [
        {"name": "keys", "value": keys.join(",")}
    ];
    //更新実行
    as_updateConvertKubun(aspit.getFormData(convertDetailForm, xMergeData, null));
}

/**
 * 変換表設定(明細レイヤ)の入力データを検証する。
 *
 * @param vKeys 明細行のインデックスの配列
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateConvertKubun(vKeys) {
    var checkFlag = true;
    var xAspitCodeArray = [];
    var $newConvertKubun = $("#newConvertKubun");
    if ($newConvertKubun.length) {
        //新規登録の場合
        //変換区分：最大長チェック
        if (!aspit.validateMaxLength($newConvertKubun, "変換区分", 4)) {
            return false;
        }
        //変換区分：必須チェック
        if (!aspit.validateNotEmpty($newConvertKubun, "変換区分")) {
            return false;
        }
    }
    var $convertKubunName = $(".convert-kubun").find("#convertKubunName");
    //変換区分名：最大長チェック
    if (!aspit.validateMaxLength($convertKubunName, "変換区分名", 30)) {
        return false;
    }
    $.each(vKeys, function (index, value) {
        var $convertMotoCode = $("#convertMotoCode_" + value);
        var $convertSakiCode = $("#convertSakiCode_" + value);
        if ($("#deleteFlag_" + value).length) {
            //既存行
            //勤怠データ側コード：最大長チェック
            if (!aspit.validateMaxLength($convertSakiCode, "勤怠データ側コード", 30)) {
                checkFlag = false;
                return false;
            }
            xAspitCodeArray.push($convertMotoCode.val());
        } else {
            //追加行
            //ASPITコード：最大長チェック
            if (!aspit.validateMaxLength($convertMotoCode, "ASPITコード", 30)) {
                checkFlag = false;
                return false;
            }
            //勤怠データ側コード：最大長チェック
            if (!aspit.validateMaxLength($convertSakiCode, "勤怠データ側コード", 30)) {
                checkFlag = false;
                return false;
            }
            //ASPITコードの必須チェック
            if ($convertSakiCode.val().length > 0) {
                if (!aspit.validateNotEmpty($convertMotoCode, "ASPITコード")) {
                    checkFlag = false;
                    return false;
                }
            }
            //ASPITコードの重複チェック
            if ($convertMotoCode.val().length > 0) {
                for (var i in xAspitCodeArray) {
                    if ($convertMotoCode.val() === xAspitCodeArray[i]) {
                        alert("ASPITコードが重複しています。");
                        $convertMotoCode.focus();
                        checkFlag = false;
                        return false;
                    }
                }
                xAspitCodeArray.push($convertMotoCode.val());
            }
        }
    });

    //チェックOK
    return checkFlag;
}

/**
 * 更新実行処理(明細レイヤ)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateConvertKubun(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessageForConvertSub();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateConvertKubun"
        , url: URL_UPDATE_CONVERT_KUBUN
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {string} index
             * @property {string} count
             */
            if (json.resultMessage !== "") {
                //メッセージ表示
                asShowMainMessageForConvertSub(json.resultMessage);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            } else {
                var xLayerLevel = 1;
                aspit.closeLayer(xLayerLevel);
                asOpenTBF202();
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessageForConvertSub(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadLayerPeriodicOutputHistory用の関数

//▼▼▼ Tbf200, Tbf201, Tbf202で全て同じ ▼▼▼

/**
 * 定期出力実行履歴ボタン押下時処理。
 *
 */
function asOnClickPeriodicOutputHistory() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示処理
    as_openPeriodicOutputHistoryLayer(aspit.getFormData(null, null, null));
}

/**
 * 定期出力実行履歴レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_openPeriodicOutputHistoryLayer(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    $("#layerLevel1Container").empty();
    //メッセージをクリア
    asHidePeriodicOutputHistoryMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_openPeriodicOutputHistoryLayer"
        , url: URL_LOAD_LAYER_PERIODIC_OUTPUT_HISTORY
        , data: vData
        , success: function () {
            aspit.openLayer(xLayerLevel);
            switch ($("#resultCode_loadLayerPeriodicOutputHistory").val() - 0) {
                case CODE_SUCCESSFUL:
                    break;
                case CODE_NO_RECORD:
                    asShowPeriodicOutputHistoryMessage("定期出力実行履歴はありません。");
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowPeriodicOutputHistoryMessage(getAspitMessage(CODE_SQL_TIMEOUT));
                    break;
                default: //CODE_DB_ERROR
                    asShowPeriodicOutputHistoryMessage(getAspitMessage(CODE_DB_ERROR));
                    break;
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
 * 定期出力実行履歴レイヤのメッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.2.5   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 吉村み
 */
function asShowPeriodicOutputHistoryMessage(vMessage) {
    $("#messageText_loadLayerPeriodicOutputHistory").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerPeriodicOutputHistory").removeClass("display-none");
}

/**
 * 定期出力実行履歴レイヤのメッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.2.5   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 吉村み
 */
function asHidePeriodicOutputHistoryMessage() {
    $("#messageText_loadLayerPeriodicOutputHistory").empty();
    $("#messageContainer_loadLayerPeriodicOutputHistory").addClass("display-none");
}

//▲▲▲ Tbf200, Tbf201, Tbf202で全て同じ ▲▲▲

//endregion

//region 画面遷移用の関数

/**
 * 条件設定ボタン押下時処理。
 *
 */
function asOpenTBF200() {
    convertListForm.action = "../kintai/tbf200" + urlString;
    convertListForm.submit();
}

/**
 * パターン設定ボタン押下時処理。
 *
 */
function asOpenTBF201() {
    convertListForm.action = "../kintai/tbf201" + urlString;
    convertListForm.submit();
}

/**
 * 変換表設定ボタン押下時処理。
 *
 */
function asOpenTBF202() {
    convertListForm.action = "../kintai/tbf202" + urlString;
    convertListForm.submit();
}

/**
 * 適用区分設定ボタン押下時処理。
 *
 */
function asOpenTBF203() {
    convertListForm.action = "../kintai/tbf203" + urlString;
    convertListForm.submit();
}

//endregion
