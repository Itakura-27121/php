/*以下、グローバル変数定義 */
/*global dataForm: false */
/*global URL_LOAD_UPLOAD: false */
/*global URL_UPLOAD_FORM: false */
/*global UPLOAD_FILE_SIZE_MAX_MB: false */
/*global URL_WAIT_UPLOAD: false */
/*global URL_LOAD_HISTORY_LAYER: false */
/*global downloadFileForm: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。

/**
 * 「棚卸データアップロード」画面用JavaScriptファイル
 *
 * @version  Rev 21.3/8   No.172 バーコードによる棚卸入力（s-977） 新規作成 by 松尾
 */

/**
 * データフォームの要素定義
 *
 * @typedef {Object} dataForm
 * @property {Object} enableSearchName
 * @property {Object} minAmount
 * @property {Object} maxAmount
 */

//DateObj
//編集フラグ
var isModified_dataForm;
//セレクトボックス用のDeferredインタフェース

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
        //TODO: エラー画面で必要な処理がある場合ここに実装が必要です。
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

    /*--------------------
     * TODO: 動作確認のためのダミーボタン用・後で消してください
     */
    $("#dummy_loadHistoryLayer").click(function () {
        asOnClick_loadHistoryLayer();
    });
    $(document).on("click", "#tabArea_loadHistoryLayer .criteria-tab-item-off", function () {
        asOnClick_loadHistoryLayer_tab(this);
    });
    $(document).on("click", "#downloadTable_loadHistoryLayer .show-detail, #previewTable_loadHistoryLayer .show-detail", function () {
        asOnClick_loadHistoryLayer_detailLink(this);
    });
    $(document).on("click", "#detailArea_loadHistoryLayer .download-file", function () {
        downloadFile(this);
    });
    $(document).on("click", "#detailArea_loadHistoryLayer .preview-file", function () {
        alert("帳票出力は未実装です");
    });


    /*--------------------
     * DateObj取得
     */
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    /*--------------------
     * 検索レイヤ表示用
     */

    /*--------------------
     * データフォームイベント割り当て
     */
    //データフォーム：編集フラグの有効可
    $(document).on("change", "#dataForm input", function () {
        isModified_dataForm = true;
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
    //セレクトボックス初期化処理
    //TODO: 下記の例のように、aspit.closeLoadingWait()が初期処理の最後にどこかで呼び出されるように実装する必要があります。
    //TODO: 例１）セレクトボックスがある場合(通常)
    //TODO:       →下記のように.then()でメソッドチェーン。
    //TODO:     dfd_kigyo()
    //TODO:         .then(dfd_tenpo)
    //TODO:         .then(dfd_bumon)
    //TODO:         .fail(function () {
    //TODO:             asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    //TODO:         })
    //TODO:         .always(aspit.closeLoadingWait);
    //TODO: 例２）セレクトボックス初期化後に検索処理を走らせる場合
    //TODO:       →done()で検索処理を呼び、そっちで待ち合わせ画像を非表示化。
    //TODO:     dfd_kigyo()
    //TODO:         .then(dfd_tenpo)
    //TODO:         .then(dfd_bumon)
    //TODO:         .done(function () {
    //TODO:             if (INITIALIZE_SEARCH_FLAG && !vResetFlg) {
    //TODO:                 asInitialize_loadMeisai();
    //TODO:             } else {
    //TODO:                 aspit.closeLoadingWait();
    //TODO:             }
    //TODO:         })
    //TODO:         .fail(function () {
    //TODO:             asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    //TODO:             aspit.closeLoadingWait();
    //TODO:         });
    //TODO: 例３）セレクトボックスが無い場合
    //TODO:       →セレクトボックス初期化は無いので、直で待ち合わせ画像非表示化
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

//region loadUpload用の関数（アップロード領域）

/**
 * loadUploadボタン押下時処理。
 */
function asOnClick_loadUpload() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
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
            var $fileCancelButton = $iFrameContents.find("#fileCancelButton");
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

            //・ファイル選択解除ボタン：ファイル選択をクリアして、ボタンを入れ替え
            $fileCancelButton.on("click", function () {
                $fileCancelButton.prop("disabled", true);
                $uploadFile.val("");
                $fileNameLabel.text("選択されていません");
                $fileCancelButton.addClass("display-none");
                $fileSelectButton.removeClass("display-none");
                window.setTimeout(function () {
                    $fileCancelButton.prop("disabled", false);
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

            //・<input type=file>のファイル選択：ラベルにファイル名(最大60文字)を設定して、ボタンを入れ替え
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
                }
            });
        } else if (uploadMode === "uploadFile") {
            //ファイルアップロード後画面
            if ($iFrameContents.find("#resultCode").val() - 0 === CODE_SUCCESSFUL) {
                //アップロード成功＝＞アップロード領域を再読込み、履歴レイヤを表示する。
                asOnClick_loadUpload();
                //履歴レイヤを表示
                as_loadHistoryLayer(aspit.getFormData(null, null, null), "upload", true);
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
    //TODO：aspit.scrollTop() と afValidate_uploadForm() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力ファイルを検証する
    if (!afValidate_uploadForm($iFrameContents)) {
        $uploadFile.prop("disabled", false);
        return;
    }

    $uploadFile.prop("disabled", false);

    $iFrameContents.find("#uploadForm").submit();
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
 * ※このサンプルはloadUploadまたは、loadUploadLayerが定義されていない場合、呼び出されません。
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
                    //TODO: 必要ならば処理ステータス表示の更新
                    if (json.status > 0) {
                        $("#shoriStatusUpload_" + jsonOfWaiting.shoriId).text("処理中(" + json.status + "/5)");
                    }
                    //毎秒更新チェック
                    setTimeout(function () {
                        as_waitUpload(jsonOfWaiting);
                    }, 1000);
                } else {
                    //履歴レイヤを表示
                    var open = $("#tabArea_loadHistoryLayer div.criteria-tab-item-on").data("tabType");
                    as_loadHistoryLayer(aspit.getFormData(null, null, null), open, false);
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

    //確認メッセージ表示
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //レイヤ表示
    as_loadHistoryLayer(aspit.getFormData(null, null, null));
}

/**
 * 履歴レイヤ表示処理。
 *
 * @param {object} vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {string} open         初期表示タブ
 * @param {bool}   isProcessing 処理中フラグ
 */
function as_loadHistoryLayer(vData, open, isProcessing) {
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
            initialize_loadHistoryLayer(resultCode, open, isProcessing);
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
 * @param {string}  open         初期表示タブ
 * @param {bool}    isProcessing 処理中フラグ
 */
function initialize_loadHistoryLayer(resultCode, open, isProcessing) {
    //TODO: 以下はレイヤレベル１の場合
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
            //初期表示タブを指定
            asSwitch_loadHistoryLayer_tab(open);

            // 処理中データが存在する場合１分毎に再表示
            if (xExistsProcessing) {
                var openTimestamp = $("#openTimestamp_loadHistoryLayer").val();
                setTimeout((function (vTimeStamp) {
                    return function () {
                        // 出力履歴レイヤを表示し続けているとき（TimeStampが履歴レイヤ初期化時から更新されていない時）
                        if ($("#layerLevel1Container").css("display") === "block" && vTimeStamp === $("#openTimestamp_loadHistoryLayer").val()) {
                            var open = $("#tabArea_loadHistoryLayer div.criteria-tab-item-on").data("tabType");
                            var progress = !$("#progressMessage_loadHistoryLayer").hasClass("display-none");
                            as_loadHistoryLayer(aspit.getFormData(null, null, null), open, progress);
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

/**
 * 履歴レイヤのタブ押下時処理。
 *
 * @param {object} obj 押下されたタブのオブジェクト
 */
function asOnClick_loadHistoryLayer_tab(obj) {
    asSwitch_loadHistoryLayer_tab($(obj).data("tabType"));
}

/**
 * 履歴レイヤのタブ切り替え処理。
 *
 * @param {string} open "download" or "upload" or "preview"
 */
function asSwitch_loadHistoryLayer_tab(open) {
    var $criteriaTab_download = $("#criteriaTab_download");
    var $criteriaTab_upload = $("#criteriaTab_upload");
    var $criteriaTab_preview = $("#criteriaTab_preview");
    var $criteriaTabContent_download = $("#criteriaTabContent_download");
    var $criteriaTabContent_upload = $("#criteriaTabContent_upload");
    var $criteriaTabContent_preview = $("#criteriaTabContent_preview");
    switch (open) {
        case "download":
            //ダウンロード
            $criteriaTab_download.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_upload.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_preview.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_download.removeClass("display-none");
            $criteriaTabContent_upload.addClass("display-none");
            $criteriaTabContent_preview.addClass("display-none");
            break;
        case "upload":
            //アップロード
            $criteriaTab_upload.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_download.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_preview.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_upload.removeClass("display-none");
            $criteriaTabContent_download.addClass("display-none");
            $criteriaTabContent_preview.addClass("display-none");
            break;
        case "preview":
            //帳票
            $criteriaTab_preview.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_upload.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_download.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_preview.removeClass("display-none");
            $criteriaTabContent_upload.addClass("display-none");
            $criteriaTabContent_download.addClass("display-none");
            break;
    }
}

/**
 * 履歴レイヤの詳細表示切り替え処理。
 *
 * @param {object} obj 押下された"検索設定参照"の<span>オブジェクト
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
    downloadFileForm.sourceType.value = $this.data("sourceType");
    downloadFileForm.shoriId.value = $this.data("shoriId");
    downloadFileForm.submit();
}

//endregion
