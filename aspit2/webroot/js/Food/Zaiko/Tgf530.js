/*以下、グローバル変数定義 */
/*global URL_LOAD_UPLOAD: false */
/*global URL_UPLOAD_FORM: false */
/*global URL_UPLOAD_FILE: false */
/*global URL_WAIT_UPLOAD: false */
/*global URL_LOAD_HISTORY_LAYER: false */
/*global MAX_UPLOAD_FILE_COUNT: false*/
/*global UPLOAD_FILE_SIZE_MAX_MB: false */
/*global downloadFileForm: false */

/**
 * 「棚卸データアップロード」画面用JavaScriptファイル
 *
 * @version  Rev 21.3/8   No.172 バーコードによる棚卸入力（s-977） 新規作成 by 松尾
 */

//DateObj
//編集フラグ
var isModified_uploadForm;
//ファイル情報を保持しておく配列
var selectedFiles;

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
    $(document).on("click", ".text-button, .image-button", function () {
        $(".text-button, .image-button").prop("disabled", true);
        switch (this.id) {
            case "commandLoadHistoryLayer":
                //履歴レイヤ（コマンドリスト）
                asOnClick_loadHistoryLayer();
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
            $(".text-button, .image-button").prop("disabled", false);
        }, 100);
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
    }
    //iFrame要素の読み込み
    asOnClick_loadUpload();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandLoadHistoryLayer,#commandDummy").removeClass("display-none");
    }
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
    if (isModified_uploadForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "棚卸データアップロード"))) {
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
    var $iFrame = $("#iframeUpload");
    if ($iFrame.contents().find("#uploadMode").val() === "uploadFile") {
        //・アップロード結果画面表示中の場合、<iframe>の中へアップロードフォームをリロードする
        $iFrame.attr("src", URL_UPLOAD_FORM);
    }
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数（検索条件画面）

/**
 * 選択ファイル初期化処理。
 */
function asInitializeSelectedFiles() {
    selectedFiles = [];
    for (var i = 0; i < MAX_UPLOAD_FILE_COUNT; i++) {
        selectedFiles.push(null);
    }
}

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

//region loadUpload用の関数（アップロード領域）

/**
 * loadUploadボタン押下時処理。
 */
function asOnClick_loadUpload() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //iFrame要素の読み込み
    as_loadUpload(aspit.getFormData(null, null, null), false);
}

/**
 * アップロード領域表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param batchId バッチID（アップロード処理後の遷移時のみセットされる）
 */
function as_loadUpload(vData, batchId) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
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
                asInitialize_iFrame_loadUpload(iFrame, batchId);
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
 * @param {number} batchId バッチID（アップロード処理後の遷移時のみセットされる）
 */
function asInitialize_iFrame_loadUpload(iFrame, batchId) {
    var FILE_NAME_MAX = 120;
    //利用可能なアップロードファイルIDを配列で管理する（1は最初から使用済みなので初期状態で利用可能なのは 2～）
    var usableIdList = [];
    for (var i = 2; i <= MAX_UPLOAD_FILE_COUNT; i++) {
        usableIdList.push("" + i);
    }
    //ファイルが未選択の状態の要素ID
    var nextId = "1";

    // <iframe>ロード時の処理をバインドする
    iFrame.onload = function () {
        var $iFrame = $(iFrame);
        var $iFrameContents = $iFrame.contents();
        var uploadMode = $iFrameContents.find("#uploadMode").val();
        if (uploadMode === "uploadForm") {
            //アップロードフォーム画面
            var $actionUploadFile = $iFrameContents.find("#actionUploadFile");
            var $actionResetUploadMain = $iFrameContents.find("#actionResetUploadMain");
            var $detailTable_uploadFormBody = $iFrameContents.find("#detailTable_uploadForm tbody");
            var $fileUploadTemplate = $iFrameContents.find("#fileUploadTemplate_---ID---");

            //イベント割り当て
            //・iFrame内でのドラッグ＆ドロップ時=>デフォルト処理無効
            $iFrameContents.find("#uploadMainArea").on("dragenter", function (event) {
                event.preventDefault();
            }).on("dragover", function (event) {
                event.preventDefault();
            }).on("dragleave", function (event) {
                event.preventDefault();
            }).on("drop", function (event) {
                event.stopPropagation();
                event.preventDefault();
            });
            //・ドラッグ要素がドロップ要素に入った時=>領域の色を変える＆デフォルト処理無効
            //・ドラッグ要素がドロップ要素中にある間=>デフォルト処理無効
            //・ドラッグ要素がドロップ要素から出た処理=>領域の色を戻す＆デフォルト処理無効
            //・ドロップ時=>ファイル選択処理を起動する
            $iFrameContents.find("#fileDropArea").on("dragenter", function (event) {
                event.stopPropagation();
                event.preventDefault();
                $(this).addClass("dragover");
            }).on("dragover", function (event) {
                event.stopPropagation();
                event.preventDefault();
            }).on("dragleave", function (event) {
                event.stopPropagation();
                event.preventDefault();
                $(this).removeClass("dragover");
            }).on("drop", (function () {
                return function (event) {
                    event.stopPropagation();
                    event.preventDefault();
                    var xData = event.originalEvent.dataTransfer;
                    var xFiles = xData.files;
                    if (xFiles) {
                        //ファイル選択処理
                        var $fileSelectButton;
                        var $fileCancelButton;
                        var $fileNameLabel;
                        var fileName;
                        //ファイル数上限チェック（利用可能なIDが無くてもnextIdに値があればあと1個セット可能）
                        if (xFiles.length > usableIdList.length &&
                            !(xFiles.length === usableIdList.length + 1 && nextId !== "")) {
                            alert("同時にアップロード可能なファイル数は" + MAX_UPLOAD_FILE_COUNT + "個までです。");
                        } else {
                            for (var i = 0; i < xFiles.length; i++) {
                                //※ファイル名の改行防止
                                fileName = aspit.getSubstrByStringCount(xFiles[i].name, 0, FILE_NAME_MAX);
                                if (aspit.getStringCount(xFiles[i].name) > FILE_NAME_MAX) {
                                    fileName += "  ...";
                                }
                                //ファイル選択処理
                                $fileSelectButton = $iFrameContents.find("#fileSelectButton_" + nextId);
                                $fileCancelButton = $iFrameContents.find("#fileCancelButton_" + nextId);
                                $fileNameLabel = $iFrameContents.find("#fileNameLabel_" + nextId);
                                $fileNameLabel.text(fileName);
                                $fileSelectButton.addClass("display-none");
                                $fileCancelButton.removeClass("display-none");
                                selectedFiles[nextId - 1] = xFiles[i];
                                //利用可能なIDに空きがあれば要素を追加
                                if (usableIdList.length > 0) {
                                    var xId = usableIdList.shift();
                                    var tempHtml = $fileUploadTemplate.prop("outerHTML").split("---ID---").join(xId);
                                    $detailTable_uploadFormBody.prepend(tempHtml);
                                    nextId = xId;
                                    $iFrameContents.find("#fileUploadTemplate_" + xId).removeClass("display-none");
                                    _BindUpdateFile(xId);
                                } else {
                                    nextId = "";
                                }
                            }
                            //iFrame要素の高さ調整
                            $iFrame.height($iFrameContents.find("#uploadMainArea").outerHeight());
                            isModified_uploadForm = true;
                        }
                    }
                    $(this).removeClass("dragover");
                };
            })());

            //・送信ボタン
            $actionUploadFile.on("click", function () {
                $actionUploadFile.prop("disabled", true);
                uploadFile_uploadForm($iFrameContents);
                window.setTimeout(function () {
                    $actionUploadFile.prop("disabled", false);
                }, 100);
            });

            //入力リセットボタン
            $actionResetUploadMain.on("click", function () {
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
            });

            //ファイル参照ボタンは複数あるため関数化して使いまわす
            var _BindUpdateFile = function (vId) {
                var $fileSelectButton = $iFrameContents.find("#fileSelectButton_" + vId);
                var $fileCancelButton = $iFrameContents.find("#fileCancelButton_" + vId);
                var $uploadFile = $iFrameContents.find("#uploadFile_" + vId);
                var $fileNameLabel = $iFrameContents.find("#fileNameLabel_" + vId);

                //・ファイル選択ボタン：<input type=file>の押下扱い
                $fileSelectButton.on("click", function () {
                    $fileSelectButton.prop("disabled", true);
                    $uploadFile.trigger("click");
                    window.setTimeout(function () {
                        $fileSelectButton.prop("disabled", false);
                    }, 100);
                });

                //・ファイル選択解除ボタン：ファイル選択をクリアして、ボタンを入れ替え
                $fileCancelButton.on("click", function () {
                    var xId = $(this).prop("id").replace("fileCancelButton_", "");
                    $fileCancelButton.prop("disabled", true);
                    if (nextId !== "") {
                        //未選択要素がある⇒要素を削除するだけ
                        $iFrameContents.find("#fileUploadTemplate_" + xId).remove();
                        usableIdList.push(xId);
                        if (usableIdList.length === MAX_UPLOAD_FILE_COUNT - 1) {
                            //一件も選択されていない状態になった場合、ラベル表示
                            $iFrameContents.find("#fileNameLabel_" + nextId).text("選択されていません");
                        }
                        //iFrame要素の高さ調整
                        $iFrame.height($iFrameContents.find("#uploadMainArea").outerHeight());
                    } else {
                        //上記以外⇒要素を削除のうえ、同IDで新規要素を再作成（一番上に要素を作るため）
                        $iFrameContents.find("#fileUploadTemplate_" + xId).remove();
                        var tempHtml = $fileUploadTemplate.prop("outerHTML").split("---ID---").join(xId);
                        $detailTable_uploadFormBody.prepend(tempHtml);
                        nextId = xId;
                        $iFrameContents.find("#fileUploadTemplate_" + xId).removeClass("display-none");
                        _BindUpdateFile(xId);

                    }
                    selectedFiles[xId - 1] = null;
                    window.setTimeout(function () {
                        $fileCancelButton.prop("disabled", false);
                    }, 100);
                });

                //・<input type=file>のファイル選択：ラベルにファイル名を設定して、ボタンを入れ替え
                $uploadFile.on("change", function () {
                    var fileInfo = this.files[0];
                    if (fileInfo != null) {
                        //※ファイル名の改行防止・「送信」ボタンが隠れるのを防ぐ
                        var fileName = aspit.getSubstrByStringCount(fileInfo.name, 0, FILE_NAME_MAX);
                        if (aspit.getStringCount(fileInfo.name) > FILE_NAME_MAX) {
                            fileName += "  ...";
                        }
                        $fileNameLabel.text(fileName);
                        $fileSelectButton.addClass("display-none");
                        $fileCancelButton.removeClass("display-none");
                        selectedFiles[nextId - 1] = fileInfo;
                        isModified_uploadForm = true;
                        //利用可能なIDに空きがあれば要素を追加
                        if (usableIdList.length > 0) {
                            var xId = usableIdList.shift();
                            var tempHtml = $fileUploadTemplate.prop("outerHTML").split("---ID---").join(xId);
                            $detailTable_uploadFormBody.prepend(tempHtml);
                            nextId = xId;
                            $iFrameContents.find("#fileUploadTemplate_" + xId).removeClass("display-none");
                            //iFrame要素の高さ調整
                            $iFrame.height($iFrameContents.find("#uploadMainArea").outerHeight());
                            _BindUpdateFile(xId);
                        } else {
                            nextId = "";
                        }
                    }
                });
            };
            //ID = 1 の要素に割り当て
            _BindUpdateFile("1");
            //iFrame要素の高さ調整
            $iFrame.height($iFrameContents.find("#uploadMainArea").outerHeight());
        } else if (uploadMode === "uploadFile") {
            //ファイルアップロード後画面
            if (batchId || $iFrameContents.find("#resultCode").val() - 0 === CODE_SUCCESSFUL) {
                //アップロード成功＝＞アップロード領域を再読込み、履歴レイヤを表示する。
                asOnClick_loadUpload();
                //履歴レイヤを表示
                as_loadHistoryLayer(aspit.getFormData(null, null, null), "upload", true);
                var uploadBatchId = batchId ? batchId : $iFrameContents.find("#uploadBatchId").val();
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
        //登録方法の初期値セット
        $iFrameContents.find("input:radio[name='registerMethodKubun']").val([$("#registerMethod").val()]);
        //選択ファイルリストの初期化と変更フラグの無効化
        asInitializeSelectedFiles();
        isModified_uploadForm = false;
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
 * 送信ボタン押下時処理。
 *
 * @param {object} $iFrameContents <iframe>内のコンテンツのjQueryオブジェクト
 */
function uploadFile_uploadForm($iFrameContents) {
    var $uploadFile = $iFrameContents.find("input.upload-file-select");

    $uploadFile.prop("disabled", true);
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    //入力ファイルを検証する
    if (!afValidate_uploadForm($iFrameContents)) {
        $uploadFile.prop("disabled", false);
        return;
    }

    //確認メッセージ表示
    if (!confirm($iFrameContents.find("input[name=registerMethodKubun]:checked").parent("label").text() + "で送信しますがよろしいですか？")) {
        return;
    }

    //選択ファイル情報を含むFormData生成
    var xFormData = new FormData();
    $iFrameContents.find("#registerMethod").val($iFrameContents.find("input[name=registerMethodKubun]:checked").val());
    var xUploadForm = aspit.getFormData($iFrameContents.find("#uploadForm")[0], null, null);
    for (var i = 0; i < xUploadForm.length; i++) {
        var xNameValue = xUploadForm[i];
        xFormData.append(xNameValue.name, xNameValue.value);
    }
    selectedFiles.forEach(function (file, index) {
        if (file) {
            xFormData.append("uploadFile_" + (index + 1), file);
        }
    });

    $uploadFile.prop("disabled", false);
    //Ajax呼び出し
    aspit.openLoadingWait();
    $.ajax(URL_UPLOAD_FILE, {
        type: "POST"
        , data: xFormData
        , dataType: "json"
        , processData: false
        , contentType: false
        , success: function (json) {
            if (json.resultMessage === "") {
                //iFrame内再読込（アップロード中画面に遷移する）
                as_loadUpload(aspit.getFormData(null, null, null), json.batchId);
            } else {
                //サーバーエラー
                asShowMainMessage(json.resultMessage);
            }
        }
        , error: function (jqXHR) {
            if (jqXHR["responseJSON"] && ("spCode" in jqXHR["responseJSON"])) {
                top.window.location.href = URL_ERROR + jqXHR["responseJSON"]["spCode"];
                return;
            }
            if (jqXHR.responseText && (jqXHR.responseText.indexOf("__ASPIT_CUSTOM_ERROR__") > -1)) {
                //画面全体を受信したページに置換
                $("html").empty().append(jqXHR.responseText);
                return;
            }
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 入力ファイルを検証する。
 *
 * @param {object} $iFrameContents <iframe>内のコンテンツのjQueryオブジェクト
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_uploadForm($iFrameContents) {
    var checkResult = true;
    var fileSelected = false;
    var fileSizeOverList = [];

    selectedFiles.forEach(function (file) {
        //ファイルは1個でも選択されていればＯＫ
        if (checkResult && !fileSelected && file) {
            fileSelected = true;
        }

        if (checkResult && file) {
            if (file.name.split(".").pop().toLowerCase() !== "csv") {
                alert("ファイル名が***.csvではありません");
                checkResult = false;
            }
        }

        //ファイルサイズチェック
        if (file) {
            if (file.size > UPLOAD_FILE_SIZE_MAX_MB * 1024 * 1024) {
                fileSizeOverList.push(file.name);
            }
        }
    });
    //1個もファイルが選択されていない場合エラーを返す
    if (!fileSelected) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "ファイル"));
        return false;
    }
    //ファイルサイズ超過は対象ファイル名をカンマ区切りで通知
    if (checkResult && fileSizeOverList.length > 0) {
        alert(fileSizeOverList.join(",") + "はファイルサイズが大きいため、アップロードできません。");
        checkResult = false;
    }

    return checkResult;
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
                    //毎秒更新チェック
                    setTimeout(function () {
                        as_waitUpload(jsonOfWaiting);
                    }, 1000);
                } else {
                    //アップロード中画面を再読込
                    $("#iframeUpload").attr("src", URL_UPLOAD_FORM);
                    //履歴レイヤを表示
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

            // 処理中データが存在する場合１分毎に再表示
            if (xExistsProcessing) {
                var openTimestamp = $("#openTimestamp_loadHistoryLayer").val();
                setTimeout((function (vTimeStamp) {
                    return function () {
                        // 出力履歴レイヤを表示し続けているとき（TimeStampが履歴レイヤ初期化時から更新されていない時）
                        if ($("#layerLevel1Container").css("display") === "block" && vTimeStamp === $("#openTimestamp_loadHistoryLayer").val()) {
                            var progress = !$("#progressMessage_loadHistoryLayer").hasClass("display-none");
                            as_loadHistoryLayer(aspit.getFormData(null, null, null), progress);
                        }
                    };
                })(openTimestamp), 60000);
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
    var $this = $(vObj);
    downloadFileForm.downloadFileName.value = $this.data("downloadFileName");
    downloadFileForm.serverFileName.value = $this.data("serverFileName");
    downloadFileForm.submit();
}

//endregion
