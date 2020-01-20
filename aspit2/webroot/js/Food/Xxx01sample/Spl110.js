/*以下、グローバル変数定義 */
/*global URL_UPDATE_RECORD: false */
/*global reloadForm: false */

/**
 * 「リリース対象（SVF・TABLE）登録」画面用JavaScriptファイル
 *
 * @version Rev 20.1.9   No.52 社内環境対応 新規作成 by 吉村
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
        switch (this.id) {
            case "actionSearch":
                aspit.openLoadingWait();
                reloadForm.submit();
                break;
            case "insertSvfButton":
                onclick_InsertSvfButton();
                break;
            case "insertTableButton":
                onclick_InsertTableButton();
                break;
            default:
                if ($(this).hasClass("update-svf-button")) {
                    onclick_UpdateSvfButton(this);
                } else if ($(this).hasClass("delete-svf-button")) {
                    onclick_DeleteSvfButton(this);
                } else if ($(this).hasClass("update-table-button")) {
                    onclick_UpdateTableButton(this);
                } else if ($(this).hasClass("delete-table-button")) {
                    onclick_DeleteTableButton(this);
                }
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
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

//region index用の関数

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

//region updateRecord用の関数（更新処理）

/**
 * SVFの登録ボタン押下時の処理
 */
function onclick_InsertSvfButton() {
    var $fileName = $("#fileName");
    var $remarks = $("#remarks");
    //XMLファイル名：必須チェック・最大長チェック(最大30桁)
    if (!aspit.validateNotEmpty($fileName, "XMLファイル名")) {
        return;
    }
    if (!aspit.validateMaxLength($fileName, "XMLファイル名", 30)) {
        return;
    }
    //補足説明：最大長チェック(最大1000桁)
    if (!aspit.validateMaxLength($remarks, "補足説明", 1000)) {
        return;
    }
    $("#fileName, #remarks").prop("disabled", true);
    $("#insertSvfButton").addClass("display-none");
    $("#actionSvfText").removeClass("display-none");
    var xMergeData = [
        {"name": "action", "value": "insertSvf"},
        {"name": "matterNo", "value": $("#matterNo").val()},
        {"name": "fileName", "value": $fileName.val()},
        {"name": "remarks", "value": $remarks.val()}
    ];

    //更新実行
    as_updateRecord(aspit.getFormData(null, xMergeData, null));
}

/**
 * SVFの更新ボタン押下時の処理
 *
 * @param {object} obj 押下ボタン
 */
function onclick_UpdateSvfButton(obj) {
    var key = $(obj).data("key");
    var $fileName = $("#fileName_" + key);
    var $remarks = $("#remarks_" + key);
    //補足説明：最大長チェック(最大1000桁)
    if (!aspit.validateMaxLength($remarks, "補足説明", 1000)) {
        return;
    }

    $remarks.prop("disabled", true);
    $("#updateSvfButton_" + key + ", #deleteSvfButton_" + key).addClass("display-none");
    $("#actionSvfText_" + key).removeClass("display-none");
    var xMergeData = [
        {"name": "action", "value": "updateSvf"},
        {"name": "key", "value": key},
        {"name": "matterNo", "value": $("#matterNo").val()},
        {"name": "fileName", "value": $fileName.val()},
        {"name": "remarks", "value": $remarks.val()}
    ];

    //更新実行
    as_updateRecord(aspit.getFormData(null, xMergeData, null));
}

/**
 * SVFの削除ボタン押下時の処理
 *
 * @param {object} obj 押下ボタン
 */
function onclick_DeleteSvfButton(obj) {
    var key = $(obj).data("key");
    $("#remarks_" + key).prop("disabled", true);
    $("#updateSvfButton_" + key + ", #deleteSvfButton_" + key).addClass("display-none");
    $("#actionSvfText_" + key).removeClass("display-none");
    var xMergeData = [
        {"name": "action", "value": "deleteSvf"},
        {"name": "key", "value": key},
        {"name": "matterNo", "value": $("#matterNo").val()},
        {"name": "fileName", "value": $("#fileName_" + key).val()}
    ];

    //更新実行
    as_updateRecord(aspit.getFormData(null, xMergeData, null));
}


/**
 * テーブルの登録ボタン押下時の処理
 */
function onclick_InsertTableButton() {
    var $tableName = $("#tableName");
    var $content = $("#content");
    //テーブル名：必須チェック・最大長チェック(最大64桁)
    if (!aspit.validateNotEmpty($tableName, "テーブル名")) {
        return;
    }
    if (!aspit.validateMaxLength($tableName, "テーブル名", 64)) {
        return;
    }
    //変更内容：最大長チェック(最大1000桁)
    if (!aspit.validateMaxLength($content, "変更内容", 1000)) {
        return;
    }

    $("#tableName, #content").prop("disabled", true);
    $("#insertTableButton").addClass("display-none");
    $("#actionTableText").removeClass("display-none");
    var xMergeData = [
        {"name": "action", "value": "insertTable"},
        {"name": "matterNo", "value": $("#matterNo").val()},
        {"name": "tableName", "value": $tableName.val()},
        {"name": "content", "value": $content.val()}
    ];

    //更新実行
    as_updateRecord(aspit.getFormData(null, xMergeData, null));
}

/**
 * テーブルの更新ボタン押下時の処理
 *
 * @param {object} obj 押下ボタン
 */
function onclick_UpdateTableButton(obj) {
    var key = $(obj).data("key");
    var $tableName = $("#tableName_" + key);
    var $content = $("#content_" + key);
    //変更内容：最大長チェック(最大1000桁)
    if (!aspit.validateMaxLength($content, "変更内容", 1000)) {
        return;
    }

    $content.prop("disabled", true);
    $("#updateTableButton_" + key + ", #deleteTableButton_" + key).addClass("display-none");
    $("#actionTableText_" + key).removeClass("display-none");
    var xMergeData = [
        {"name": "action", "value": "updateTable"},
        {"name": "key", "value": key},
        {"name": "matterNo", "value": $("#matterNo").val()},
        {"name": "tableName", "value": $tableName.val()},
        {"name": "content", "value": $content.val()}
    ];

    //更新実行
    as_updateRecord(aspit.getFormData(null, xMergeData, null));
}

/**
 * テーブルの削除ボタン押下時の処理
 *
 * @param {object} obj 押下ボタン
 */
function onclick_DeleteTableButton(obj) {
    var key = $(obj).data("key");
    $("#content_" + key).prop("disabled", true);
    $("#updateTableButton_" + key + ", #deleteTableButton_" + key).addClass("display-none");
    $("#actionTableText_" + key).removeClass("display-none");
    var xMergeData = [
        {"name": "action", "value": "deleteTable"},
        {"name": "key", "value": key},
        {"name": "matterNo", "value": $("#matterNo").val()},
        {"name": "tableName", "value": $("#tableName_" + key).val()}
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
             * @property {string} matterNo
             * @property {string} fileName
             * @property {string} remarks
             * @property {string} tableName
             * @property {string} content
             */
            if (json.resultCode === CODE_SUCCESSFUL) {
                switch (json.action) {
                    case "insertSvf":
                        var $newSvfRow = $("<tr>");
                        $newSvfRow.append($("<td>").text(json.fileName));
                        $newSvfRow.append($("<td>").text(json.remarks));
                        $newSvfRow.append($("<td>"));
                        $("#insertSvfRow").before($newSvfRow);
                        break;
                    case "updateSvf":
                        $("#actionSvfText_" + json.key).addClass("display-none");
                        $("#updateSvfButton_" + json.key + ", #deleteSvfButton_" + json.key).removeClass("display-none");
                        $("#remarks_" + json.key).prop("disabled", false);
                        break;
                    case "deleteSvf":
                        $("#updateSvfRow_" + json.key).remove();
                        break;
                    case "insertTable":
                        var $newTableRow = $("<tr>");
                        $newTableRow.append($("<td>").text(json.tableName));
                        $newTableRow.append($("<td>").text(json.content));
                        $newTableRow.append($("<td>"));
                        $("#insertTableRow").before($newTableRow);
                        break;
                    case "updateTable":
                        $("#actionTableText_" + json.key).addClass("display-none");
                        $("#updateTableButton_" + json.key + ", #deleteTableButton_" + json.key).removeClass("display-none");
                        $("#content_" + json.key).prop("disabled", false);
                        break;
                    case "deleteTable":
                        $("#updateTableRow_" + json.key).remove();
                        break;
                }
            } else {
                //一番上にスクロールさせる
                aspit.scrollTop();
                asShowMainMessage(json.resultMessage);
            }
            $("#actionSvfText, #actionTableText").addClass("display-none");
            $("#insertSvfButton, #insertTableButton").removeClass("display-none");
            $("#fileName, #remarks, #tableName, #content").prop("disabled", false).val("");
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_UPDATE_FAILED));
        }
    });
}

//endregion
