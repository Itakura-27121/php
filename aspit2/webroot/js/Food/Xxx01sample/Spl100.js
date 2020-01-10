/*以下、グローバル変数定義 */
/*global URL_LOAD_MAIN: false */
/*global URL_UPDATE_RECORD: false */
/*global URL_SPL110: false */

/**
 * 「リリースファイル対象案件管理」画面用JavaScriptファイル
 *
 * @version Rev 19.12.24 No.52 社内環境対応 新規作成 by 吉村
 */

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

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        if (this.id === "commandLoadMain") {
            asOnClick_loadMain();
        } else {
            if ($(this).hasClass("modify-button")) {
                asOnClick_modifyButton($(this).data("key"));
            } else if ($(this).hasClass("insert-button")) {
                asOnClick_insertButton($(this).data("key"));
            } else if ($(this).hasClass("update-button")) {
                asOnClick_updateButton($(this).data("key"));
            } else if ($(this).hasClass("delete-button")) {
                asOnClick_deleteButton($(this).data("key"));
            }
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    $("#dataArea").on("click", ".link-text", function () {
        var no = $(this).data("no");
        aspit.openWindow(URL_SPL110 + "?no=" + no, "spl110", 1050);
    });

    return true;
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 */
function asInitialize() { // jshint ignore:line
    asOnClick_loadMain();
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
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
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数（ソース更新用画面）

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageThinContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageThinContainer").addClass("display-none");
}

//endregion


//region loadMain用の関数（メイン画面）

/**
 * loadMeisaiボタン押下時処理。
 */
function asOnClick_loadMain() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    //検索実行
    as_loadMain(aspit.getFormData(null, null, null));
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMain(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#dataArea"
        , name: "as_loadMain"
        , url: URL_LOAD_MAIN
        , data: vData
        , success: function () {
            switch ($("#resultCode_loadMain").val() - 0) {
                case CODE_SUCCESSFUL:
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
        , error: function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            aspit.closeLoadingWait();
        }
    });
}

//endregion


//region updateRecord用の関数（更新処理）

/**
 * 編集ボタン押下時の処理
 *
 * @param key キーインデックス
 */
function asOnClick_modifyButton(key) {
    $("#no_" + key + ", #name_" + key + ", #modifyButton_" + key + ", #deleteButton_" + key).addClass("display-none");
    $("#newNo_" + key + ", #newName_" + key).removeClass("display-none");
    if ($("#record_" + key).text() === "登録済") {
        $("#updateButton_" + key).removeClass("display-none");
    } else {
        $("#insertButton_" + key).removeClass("display-none");
    }
}

/**
 * 登録ボタン押下時の処理
 *
 * @param key キーインデックス
 */
function asOnClick_insertButton(key) {
    $("#no_" + key + ", #name_" + key).removeClass("display-none");
    $("#newNo_" + key + ", #newName_" + key + ", #insertButton_" + key).addClass("display-none");
    $("#record_" + key).text("処理中");

    var xMergeData = [
        {"name": "key", "value": key},
        {"name": "action", "value": "insert"},
        {"name": "newNo", "value": $("#newNo_" + key).val()},
        {"name": "newName", "value": $("#newName_" + key).val()},
        {"name": "keyId", "value": $("#keyId_" + key).val()}
    ];

    //更新実行
    as_updateRecord(aspit.getFormData(null, xMergeData, null));
}

/**
 * 更新ボタン押下時の処理
 *
 * @param key キーインデックス
 */
function asOnClick_updateButton(key) {
    $("#no_" + key + ", #name_" + key).removeClass("display-none");
    $("#newNo_" + key + ", #newName_" + key + ", #updateButton_" + key).addClass("display-none");
    $("#record_" + key).text("処理中");

    var xMergeData = [
        {"name": "key", "value": key},
        {"name": "action", "value": "update"},
        {"name": "backupNo", "value": $("#backupNo_" + key).val()},
        {"name": "newNo", "value": $("#newNo_" + key).val()},
        {"name": "newName", "value": $("#newName_" + key).val()}
    ];

    //更新実行
    as_updateRecord(aspit.getFormData(null, xMergeData, null));
}

/**
 * 削除ボタン押下時の処理
 *
 * @param key キーインデックス
 */
function asOnClick_deleteButton(key) {
    $("#modifyButton_" + key + ", #deleteButton_" + key).addClass("display-none");
    $("#no_" + key + ", #name_" + key).text("");
    $("#record_" + key).text("処理中");

    var xMergeData = [
        {"name": "key", "value": key},
        {"name": "action", "value": "delete"},
        {"name": "backupNo", "value": $("#backupNo_" + key).val()}
    ];

    //更新実行
    as_updateRecord(aspit.getFormData(null, xMergeData, null));
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateRecord(vData) {
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateRecords"
        , url: URL_UPDATE_RECORD
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {number} resultCode
             * @property {string} resultMessage
             * @property {number} key
             * @property {string} action
             * @property {string} newNo
             * @property {string} newName
             */
            var $record = $("#record_" + json.key);
            if (json.resultCode === CODE_SUCCESSFUL) {
                switch (json.action) {
                    case "insert":
                    case "update":
                        $("#modifyButton_" + json.key + ", #deleteButton_" + json.key).removeClass("display-none");
                        $record.text("登録済");
                        $("#backupNo_" + json.key).val(json.newNo);
                        $("#no_" + json.key).text(json.newNo);
                        $("#name_" + json.key).text(json.newName);
                        break;
                    case "delete":
                        if ($("#keyId_" + json.key).val()) {
                            $("#modifyButton_" + json.key).removeClass("display-none");
                            $record.text("未登録");
                        } else {
                            $record.text("削除済");
                        }
                        break;
                }
            } else {
                $record.text("エラー");
                //一番上にスクロールさせる
                aspit.scrollTop();
                asShowMainMessage(json.resultMessage);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_UPDATE_FAILED));
        }
    });
}

//endregion
