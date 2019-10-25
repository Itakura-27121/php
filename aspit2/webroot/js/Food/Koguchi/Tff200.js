/*以下、グローバル変数定義 */
/*global dataForm: false */
/*global URL_LOAD_UPLOAD: false */
/*global URL_UPLOAD_FORM: false */
/*global UPLOAD_FILE_SIZE_MAX_MB: false */
/*global URL_WAIT_UPLOAD: false */
/*global URL_LOAD_HISTORY_LAYER: false */
/*global downloadFileForm: false */


/**
 * 「経費実績データアップロード」画面用JavaScriptファイル
 *
 * @version Rev 19.10.21 No.19_016 経費実績データアップロード 新規作成 by 廣瀬
 */

//DateObj
//編集フラグ
var isModified_dataForm = false;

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
    if (!$("#dataForm").length) {
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandLoadHistoryLayer":
                //履歴レイヤ（コマンドリスト）
                asOnClick_loadHistoryLayer();
                break;

            case "commandLoadUpload":
                //アップロード画面再表示（コマンドリスト）
                if (isModified_dataForm) {
                    if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                        break;
                    }
                }
                asOnClick_loadUpload();
                break;

            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                asInitialize(true);
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * データフォームイベント割り当て
     */
    //データフォーム：編集フラグの有効可
    $(document).on("change", "#dataForm input", function () {
        isModified_dataForm = true;
    });

    /*--------------------
     * アップロード履歴レイヤイベント割り当て
     */
    $(document).on("click", "#detailArea_loadHistoryLayer .download-file", function () {
        downloadFile(this);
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
        dataForm.reset();
    }
    //表示制御

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandLoadHistoryLayer,#commandDummy").removeClass("display-none");
    }
    //アップロード領域表示
    asOnClick_loadUpload();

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
    if (isModified_dataForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "経費実績データアップロード"))) {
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

//endregion

//----- 以下、画面固有関数

//region index用の関数（検索条件画面）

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

//region loadUpload用の関数（アップロードHTML）

/**
 * loadUploadボタン押下時処理。
 */
function asOnClick_loadUpload() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //編集フラグの無効化
    isModified_dataForm = false;

    //入力リセットボタン表示
    $("#actionResetCriteria").removeClass("display-none");

    //アップロード領域を再表示
    as_loadUpload(aspit.getFormData(null, null, null));
}

/**
 * アップロード領域表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadUpload(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#dataForm"
        , name: "as_loadUpload"
        , url: URL_LOAD_UPLOAD
        , data: vData
        , success: function () {
            var iFrame = document.getElementById("iframeUpload");
            if (iFrame) {
                //アップロード用<iframe>の内の初期化
                asInitialize_iFrame_loadUpload(iFrame);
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
 * アップロード用<iframe>の内の初期化処理。
 *
 * @param {object} iFrame アップロード用<iframe>
 */
function asInitialize_iFrame_loadUpload(iFrame) {
    var FILE_NAME_MAX = 60;
    // <iframe>ロード時の処理をバインドする
    iFrame.onload = function () {
        var $iFrameContents = $(iFrame).contents();
        var uploadMode = $iFrameContents.find("#uploadMode").val();
        if (uploadMode === "uploadForm") {
            //アップロードフォーム画面
            var $fileSelectButton = $iFrameContents.find("#fileSelectButton");
            var $actionUploadFile = $iFrameContents.find("#actionUploadFile");
            var $uploadFile = $iFrameContents.find("#uploadFile");
            var $fileNameLabel = $iFrameContents.find("#fileNameLabel");

            //・ファイル選択ボタン：<input type=file>の押下扱い
            $fileSelectButton.on("click", function () {
                $fileSelectButton.prop("disabled", true);
                $uploadFile.trigger("click");
                window.setTimeout(function () {
                    $fileSelectButton.prop("disabled", false);
                }, 100);
            });

            //・送信ボタン
            $actionUploadFile.on("click", function () {
                $actionUploadFile.prop("disabled", true);
                uploadFile_uploadForm($iFrameContents);
                window.setTimeout(function () {
                    $actionUploadFile.prop("disabled", false);
                }, 100);
            });

            //・<input type=file>のファイル選択：ラベルにファイル名(最大60文字)を設定
            $uploadFile.on("change", function () {
                var fileInfo = this.files[0];
                if (fileInfo != null) {
                    //※ファイル名の改行防止・「送信」ボタンが隠れるのを防ぐ
                    var fileName = aspit.getSubstrByStringCount(fileInfo.name, 0, FILE_NAME_MAX);
                    if (aspit.getStringCount(fileInfo.name) > FILE_NAME_MAX) {
                        fileName += "  ...";
                    }
                    $fileNameLabel.text(fileName);
                }
            });

            //編集フラグの有効可
            $uploadFile.on("change", function () {
                isModified_dataForm = true;
            });
        } else if (uploadMode === "uploadFile") {
            //ファイルアップロード後画面
            if ($iFrameContents.find("#resultCode").val() - 0 === CODE_SUCCESSFUL) {
                //アップロード成功＝＞履歴レイヤを表示する。
                as_loadHistoryLayer(aspit.getFormData(null, null, null), true);
                var uploadBatchId = $iFrameContents.find("#uploadBatchId").val();
                var uploadShoriId = $iFrameContents.find("#uploadShoriId").val();
                var jsonOfWaiting = {
                    "batchId": uploadBatchId,
                    "shoriId": uploadShoriId
                };
                // 待ち合わせ（初回は10秒）
                setTimeout(function () {
                    as_waitUpload(jsonOfWaiting);
                }, 10000);
            } else {
                //結果画面にてエラーメッセージ表示
            }
        }
    };

    // <iframe>の中へアップロードフォームをロードする
    $(document).ready(function () {
        $("#iframeUpload").attr("src", URL_UPLOAD_FORM);
    });
}

//endregion

//region uploadForm用の関数（アップロードフォーム）

/**
 * uploadFormの処理。
 *
 * ファイルアップロードレイヤの送信ボタン押下時処理。
 *
 * @param {object} $iFrameContents <iframe>内のコンテンツのjQueryオブジェクト
 */
function uploadFile_uploadForm($iFrameContents) {
    var $uploadFile = $iFrameContents.find("#uploadFile");
    $uploadFile.prop("disabled", true);

    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力ファイルを検証する
    if (!afValidate_uploadForm($iFrameContents)) {
        $uploadFile.prop("disabled", false);
        return;
    }

    $uploadFile.prop("disabled", false);

    $iFrameContents.find("#uploadForm").submit();

    //入力リセットボタン非表示
    $("#actionResetCriteria").addClass("display-none");

    //編集フラグ無効化
    isModified_dataForm = false;
}

/**
 * 入力ファイルを検証する。
 *
 * @param {object} $iFrameContents <iframe>内のコンテンツのjQueryオブジェクト
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_uploadForm($iFrameContents) {
    var $uploadFile = $iFrameContents.find("#uploadFile");
    var fileInfo = $uploadFile[0].files[0];
    //ファイルが選択されていない場合エラーを返す
    if (!fileInfo) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "ファイル"));
        return false;
    }

    //ファイル名チェック(上限全角100文字・ファイルが設定されていてもそのファイルがCSVファイルでなければエラー)
    var FILE_NAME_LIMIT = 200;
    if (aspit.getStringCount(fileInfo.name) > FILE_NAME_LIMIT) {
        alert("ファイル名が全角100文字以内のファイルを選択してください");
        return false;
    }
    var dotSplit = fileInfo.name.split(".");
    if (dotSplit[dotSplit.length - 1].toLowerCase() !== "csv") {
        alert("ファイル名が***.csvではありません");
        return false;
    }

    //ファイルサイズチェック（０＜fileInfo.size≦５ＭＢならＯＫ）
    if (fileInfo.size === 0) {
        alert(fileInfo.name + "は空のファイルです。別のファイルを指定してください。");
        return false;
    }
    var xLimitSize = UPLOAD_FILE_SIZE_MAX_MB * 1024 * 1024;
    if (fileInfo.size > xLimitSize) {
        alert(fileInfo.name + "はファイルサイズが大きいため、アップロードできません。");
        return false;
    }

    return true;
}

//endregion


//region waitUpload用の関数（アップロード待ち合わせ処理）

/**
 * waitUploadの処理。
 *
 * @param {Object} jsonOfWaiting
 * @typedef {Object} jsonOfWaiting
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} shoriId
 * @property {string} batchId
 */
function as_waitUpload(jsonOfWaiting) {
    //待ち合わせ
    var xMergeData = [
        {"name": "shoriId", "value": jsonOfWaiting.shoriId}
        ,
        {"name": "batchId", "value": jsonOfWaiting.batchId}
    ];
    var xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitUpload"
        , url: URL_WAIT_UPLOAD
        , data: xData
        , success: function (json) { // 正常系処理
            if ($("#layerLevel1Container").css("display") === "block") {
                if (json.status < 100) {
                    if (json.status > 0) {
                        $("#shoriStatusUpload_" + jsonOfWaiting.shoriId).text("処理中(" + json.status + "/5)");
                    }
                    //毎秒更新チェック
                    setTimeout(function () {
                        as_waitUpload(jsonOfWaiting);
                    }, 1000);
                } else {
                    //履歴レイヤを再表示
                    as_loadHistoryLayer(aspit.getFormData(null, null, null), false);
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

//region loadHistoryLayer用の関数（履歴レイヤ）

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
 * @param {bool}   isProcessing 処理中フラグ
 */
function as_loadHistoryLayer(vData, isProcessing) {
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
            initialize_loadHistoryLayer(resultCode, isProcessing);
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
 * @param {bool}    isProcessing 処理中フラグ
 */
function initialize_loadHistoryLayer(resultCode, isProcessing) {
    var xLayerLevel = 1;
    switch (resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
            //グローバル変数に格納
            openTimestamp_loadHistoryLayer = $("#openTimestamp_loadHistoryLayer").val();
            var xExistsProcessing = $("#existsProcessing_loadHistoryLayer").val();

            //レイヤを初期化して表示
            var $progressMessage = $("#progressMessage_loadHistoryLayer");
            if (isProcessing) {
                $progressMessage.html(aspit.lfToBr("この画面を閉じても処理は継続されます。\n" +
                    "条件によっては処理に時間がかかりますので、「閉じる」を押してしばらくしてから履歴画面から状況をご確認ください。"));
                $progressMessage.removeClass("display-none");
            } else {
                $progressMessage.empty().addClass("display-none");
            }
            aspit.openLayer(xLayerLevel);

            // 処理中データが存在する場合10秒毎に再表示
            if (xExistsProcessing) {
                setTimeout(function () {
                    // 出力履歴レイヤを表示し続けているとき
                    if ($("#layerLevel1Container").css("display") === "block" && openTimestamp_loadHistoryLayer === $("#openTimestamp_loadHistoryLayer").val()) {
                        var progress = !$("#progressMessage_loadHistoryLayer").hasClass("display-none");
                        as_loadHistoryLayer(aspit.getFormData(null, null, null), progress);
                    }
                }, 10000);
            }
            break;
        default:
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
    }
}

//endregion

//region downloadFile用の関数（指定ファイルのダウンロード）

/**
 * downloadFileの処理。
 *
 * ファイルダウンロード処理。
 *
 * @param {object} vObj クリックされた対象のspanオブジェクト
 */
function downloadFile(vObj) {
    var $targetTd = $(vObj).parent();
    downloadFileForm.sourceType.value = $targetTd.find(".sourceType").val();
    downloadFileForm.shoriId.value = $targetTd.find(".shoriId").val();
    downloadFileForm.submit();
}

//endregion
