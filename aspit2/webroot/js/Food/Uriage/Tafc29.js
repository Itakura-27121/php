/*以下、グローバル変数定義 */
/*global URL_LOAD_UPLOAD_HISTORY: false */

/**
 * 「売上データアップロード」画面内共通JavaScriptファイル
 * ※Tafc2*の画面に共通で（index.ctpの末尾に）ロードする。
 * このファイルには他のTafc2*.jsと衝突しないようにグローバル定義を行う
 *
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */

//#region "■アップロード履歴レイヤ関連"

/**
 * アップロード履歴レイヤ内のバインド処理
 *
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asBindForUpdateHistoryLayer() {    // jshint ignore:line
    /*--------------------
     * ダウンロード系ボタン割り当て
     */
    $(document).on("click", "#uploadHistoryTable .download-file", function () {
        asDownloadFile_uploadHistoryLayer(this);
    });
}

/**
 * アップロード履歴ボタン押下時処理
 *
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asOnClickUploadHistory() {
    //一番上にスクロールさせる
    aspit.scrollTop();
    //アップロード履歴レイヤを表示する
    asOpenUploadHistoryLayer();
}

/**
 * アップロード履歴レイヤ表示処理。
 *
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asOpenUploadHistoryLayer() {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();

    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asOpenUploadHistoryLayer"
        , url: URL_LOAD_UPLOAD_HISTORY
        , data: aspit.getFormData(null, [{"name": "hidPopup", "value": $("#hidPopup").val()}], null)
        , success: function () {
            aspit.openLayer(xLayerLevel);
            asInitialize_uploadHistoryLayer();
        }
        , error: function () {
            //Ajaxエラー
            asShowView02Message(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * レイヤを非表示にする前に呼び出される処理。
 *
 * 上書き用。
 *
 * @param vLayerLevel レイヤ階層値。１～３。
 * @returns {boolean} レイヤを非表示にする場合true、false時は中断
 */
afConfirmCloseLayer = function (vLayerLevel) {
    var $iframeUpload = $("#iframeUpload").contents();
    // アップロード画面に処理中を表示しているのであれば、処理が終了したか確認する意味を込めて再読み込みを行う
    if ($iframeUpload.length > 0) {
        if ($iframeUpload.find("#resultCode").val() - 0 === CODE_PROCESSING) {
            $iframeUpload.find("#uploadFlg").val("0");
            $iframeUpload.find("#uploadMainForm").submit();
        }
    }
    return true;
};

/**
 * アップロード履歴レイヤ初期表示処理
 *
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asInitialize_uploadHistoryLayer() {
    var $MessageObj = $("#resultMessage_View02");
    if ($MessageObj.val() !== "") {
        asShowView02Message($MessageObj.val());
    }

    /* 処理中データが存在する場合は所定メッセージの表示に加え、5秒更新を行う */
    if ($("#uploadHistoryTable").find(".status-processing").length &&
        $("#layerLevel1Container").css("display") === "block") {
        $("#processingExistInformation").removeClass("display-none");
        setTimeout(function () {
            if ($("#layerLevel1Container").css("display") === "block") {
                asOnClickUploadHistory();
            }
        }, 5000);
    }
}

/**
 * ファイルダウンロード処理
 *
 * @param vObj クリックされた対象のspanオブジェクト
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asDownloadFile_uploadHistoryLayer(vObj) {    // jshint ignore:line
    var $targetTd = $(vObj).parent();

    if ($targetTd.hasClass("td-error-file")) {
        downloadFileForm.downloadFileName.value = "Err_" + $targetTd.find(".targetFileName").val();
        downloadFileForm.serverFileName.value = $targetTd.find(".resultFileName").val();
    } else {
        downloadFileForm.downloadFileName.value = $targetTd.find(".targetFileName").val();
        downloadFileForm.serverFileName.value = $targetTd.find(".backupFileName").val();
    }

    downloadFileForm.submit();
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asShowView02Message(vMessage) {
    $("#view02MessageText").html(aspit.lfToBr(vMessage));
    $("#view02MessageContainer").removeClass("display-none");
}

//#endregion

//#region "■画面上部コマンドボタン遷移関連"

/**
 * 戻るボタン押下時処理
 * (taf260[日別売上予算入力]へ遷移する)
 *
 * @param isModifiedFormFlg フォーム内に変更があったかどうかのフラグ
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asOnClickCommandBack(isModifiedFormFlg) {    // jshint ignore:line
    if (isModifiedFormFlg) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "売上データアップロード画面"))) {
            return;
        }
    }
    $("#goToTAF260Form").submit();
}

/**
 * プログラム単位ページ移動処理
 * (明細編集フラグが立っている場合は確認メッセージを出す)
 *
 * @param vRelativePath 移動先ページへの相対パス
 * @param isModifiedFormFlg フォーム内に変更があったかどうかのフラグ
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asProgramIdPageMove(vRelativePath, isModifiedFormFlg) {    // jshint ignore:line
    if (isModifiedFormFlg) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
    }

    var $goToTafc2XForm = $("#goToTafc2XForm");
    $goToTafc2XForm.attr("action", vRelativePath);
    $goToTafc2XForm.submit();
}

//#endregion