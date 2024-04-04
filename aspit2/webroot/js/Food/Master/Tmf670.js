/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global pageMoveToTmf610Form: false */
/*global pageMoveToTbf320Form: false */
/*global URL_UPLOAD_FORM: false */
/*global URL_WAIT_UPLOAD: false */
/*global URL_LOAD_HISTORY_LAYER: false */
/*global FC_MODE: false */

/**
 * 「従業員アップロード」画面用JavaScriptファイル
 *
 * @version Rev 18.11.30 No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 * @version Rev 24.3.8 V2A9-276 有休管理新機能の追加（s-1106） by 吉田
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 */

//定数
const $iframeUpload = $("#iframeUpload");

//アップロードファイル名
const UPLOAD_FILE_NAME_JUGYOIN = "jugyoin.csv";
const UPLOAD_FILE_NAME_YUKYU = "yukyu.csv";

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
    if (!$iframeUpload.length) {
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandMoveToTmf610":
                //従業員マスタ（コマンドリスト）
                pageMoveToTmf610Form.submit();
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                asInitialize(true);
                break;
            case "commandLoadHistoryLayer":
                //有休情報アップロード履歴レイヤ（コマンドリスト）
                asOnClick_loadHistoryLayer();
                break;
            case "commandTemplateLoadHistoryLayer":
                //有休情報アップロードテンプレートレイヤ（コマンドリスト）
                asOnClick_loadTemplateHistoryLayer();
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    $(document).on("click", "#tabArea_loadHistoryLayer .criteria-tab-item-off", function () {
        asOnClick_loadHistoryLayer_tab(this);
    });

    /*--------------------
     * アップロード履歴レイヤイベント割り当て
     */
    $(document).on("click", "#detailArea_loadHistoryLayer .download-file", function () {
        downloadFile(this);
    });

    //<iframe>ロード時時に<iframe>内の初期処理実施

    const iFrame = document.getElementById("iframeUpload");
    iFrame.onload = () => {
        asInitialize_iFrame();
    };
    $iframeUpload.attr("src", URL_UPLOAD_FORM + `?fcmode=${FC_MODE}`);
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

    //表示制御
    asToggleSearchBlock(true);
    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandLoadHistoryLayer").removeClass("display-none");
    }
    //セレクトボックス初期化処理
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
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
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

//region uploadForm用の関数（アップロードフォーム）
/**
 * iFrameのload後に動く処理
 */
function asInitialize_iFrame() {
    const iFrame = document.getElementById("iframeUpload");
    const FILE_NAME_MAX = 60;
    aspit.log("asInitialize_iFrame()");
    const $iFrameContents = $(iFrame).contents();
    const uploadMode = $iFrameContents.find("#uploadMode").val();
    if (uploadMode === "uploadForm") {
        aspit.log("uploadMode(uploadForm)");
        //アップロードフォーム画面
        const $actionResetCriteria = $iFrameContents.find("#actionResetCriteria");
        const $fileSelectButton = $iFrameContents.find("#fileSelectButton");
        const $fileCancelButton = $iFrameContents.find("#fileCancelButton");
        const $actionUploadFile = $iFrameContents.find("#actionUploadFile");
        const $uploadFile = $iFrameContents.find("#uploadFile");
        const $fileNameLabel = $iFrameContents.find("#fileNameLabel");

        //・入力リセットボタン
        $actionResetCriteria.on("click", () => {
            aspit.log("リセットボタン押下");
            //ファイル選択をクリアして、ボタンを入れ替え
            $uploadFile.val("");
            $fileNameLabel.text("選択されていません");
            $fileCancelButton.addClass("display-none");
            $fileSelectButton.removeClass("display-none");
            //データ種別をデフォルト値に設定
            $iFrameContents.find("input[name=dataType]:first").prop("checked", true);
            window.setTimeout(() => {
                $fileCancelButton.prop("disabled", false);
            }, 100);
        });

        //・ファイル選択ボタン：<input type=file>の押下扱い
        $fileSelectButton.on("click", () => {
            aspit.log("ファイル選択ボタン押下");
            $fileSelectButton.prop("disabled", true);
            $uploadFile.trigger("click");
            window.setTimeout(() => {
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
            window.setTimeout(() => {
                $fileCancelButton.prop("disabled", false);
            }, 100);
        });

        //・送信ボタン
        $actionUploadFile.on("click", () => {
            aspit.log("送信ボタン押した");
            $actionUploadFile.prop("disabled", true);
            uploadFile_uploadForm($iFrameContents);
            window.setTimeout(() => {
                $actionUploadFile.prop("disabled", false);
            }, 100);
        });

        //・<input type=file>のファイル選択：ラベルにファイル名(最大60文字)を設定して、ボタンを入れ替え
        $uploadFile.on("change", function () {
            const fileInfo = this.files[0];
            if (fileInfo != null) {
                //※ファイル名の改行防止・「送信」ボタンが隠れるのを防ぐ
                let fileName = aspit.getSubstrByStringCount(fileInfo.name, 0, FILE_NAME_MAX);
                if (aspit.getStringCount(fileInfo.name) > FILE_NAME_MAX) {
                    fileName += "  ...";
                }
                $fileNameLabel.text(fileName);
                $fileSelectButton.addClass("display-none");
                $fileCancelButton.removeClass("display-none");
            }
        });
    } else if (uploadMode === "uploadFile") {
        aspit.log("uploadMode(uploadFile)");
        //ファイルアップロード後画面
        const resultCode = $iFrameContents.find("#resultCode").val() - 0;
        if (resultCode === CODE_SUCCESSFUL) {
            //アップロード成功
            const dataType = $iFrameContents.find("#dataType").val() - 0;
            switch (dataType) {
                case 2: //有休情報
                    aspit.log("dataType(有休情報)");
                    //履歴レイヤを表示する
                    as_loadHistoryLayer(aspit.getFormData(null, null, null), "upload", true);
                    const uploadBatchId = $iFrameContents.find("#uploadBatchId").val();
                    const uploadShoriId = $iFrameContents.find("#uploadShoriId").val();
                    const jsonOfWaiting = {
                        "batchId": uploadBatchId,
                        "shoriId": uploadShoriId
                    };
                    // 待ち合わせ（初回は10秒）
                    setTimeout(() => {
                        as_waitUpload(jsonOfWaiting);
                    }, 10000);
                    $iframeUpload.attr("src", URL_UPLOAD_FORM);
                    break;
                default://従業員マスタ、データ種別非表示
                    aspit.log("dataType(従業員マスタ)");
                    const $actionMoveToTbf320 = $iFrameContents.find("#actionMoveToTbf320");
                    //・違算人件費チェック/再計算へ
                    $actionMoveToTbf320.on("click", () => {
                        aspit.log("違算人件費チェック/再計算へボタン押下");
                        $actionMoveToTbf320.prop("disabled", true);
                        pageMoveToTbf320Form.submit();
                        window.setTimeout(() => {
                            $actionMoveToTbf320.prop("disabled", false);
                        }, 100);
                    });
                    break;
            }
        } else {
            //結果画面にてエラーメッセージ表示
        }
    }

}

/**
 * uploadFormの処理。
 *
 * ファイルアップロードレイヤの送信ボタン押下時処理。
 *
 * @param {object} $iFrameContents <iframe>内のコンテンツのjQueryオブジェクト
 */
function uploadFile_uploadForm($iFrameContents) {
    const $uploadFile = $iFrameContents.find("#uploadFile");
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
}

/**
 * 入力ファイルを検証する。
 *
 * @param {object} $iFrameContents <iframe>内のコンテンツのjQueryオブジェクト
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_uploadForm($iFrameContents) {
    const $uploadFile = $iFrameContents.find("#uploadFile");
    const fileInfo = $uploadFile[0].files[0];
    //ファイルが選択されていない場合エラーを返す
    if (!fileInfo) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "ファイル名"));
        return false;
    }

    //ファイル名チェック(上限全角100文字・ファイルが設定されていてもそのファイルがCSVファイルでなければエラー)
    const FILE_NAME_LIMIT = 200;
    if (aspit.getStringCount(fileInfo.name) > FILE_NAME_LIMIT) {
        alert("ファイル名が全角100文字以内のファイルを選択してください");
        return false;
    }
    const dotSplit = fileInfo.name.split(".");
    if (dotSplit[dotSplit.length - 1].toLowerCase() !== "csv") {
        alert("ファイル名が***.csvではありません");
        return false;
    }

    //送信ファイル名チェック
    const dataType = $iFrameContents.find("input[name=dataType]:checked").val() - 0;
    switch (dataType) {
        case 2:
            const index2 = $uploadFile.val().indexOf(UPLOAD_FILE_NAME_YUKYU);
            if (index2 === -1) {
                alert("送信ファイルは「" + UPLOAD_FILE_NAME_YUKYU + "」のみ設定可能です。");
                $uploadFile.focus();
                return false;
            }
            break;
        default:
            const index = $uploadFile.val().indexOf(UPLOAD_FILE_NAME_JUGYOIN);
            if (index === -1) {
                alert("送信ファイルは「" + UPLOAD_FILE_NAME_JUGYOIN + "」のみ設定可能です。");
                $uploadFile.focus();
                return false;
            }
            break;
    }

    //ファイルサイズチェック（０＜fileInfo.size・上限は一応なし）
    if (fileInfo.size === 0) {
        alert(fileInfo.name + "は空のファイルです。別のファイルを指定してください。");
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
    const xMergeData = [
        {"name": "shoriId", "value": jsonOfWaiting.shoriId}
        ,
        {"name": "batchId", "value": jsonOfWaiting.batchId}
    ];
    const xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitUpload"
        , url: URL_WAIT_UPLOAD
        , data: xData
        , success: json => { // 正常系処理
            if ($("#layerLevel1Container").css("display") === "block") {
                if (json.status < 100) {
                    if (json.status > 0) {
                        $("#shoriStatusUpload_" + jsonOfWaiting.shoriId).text("処理中(" + json.status + "/5)");
                    }
                    //毎秒更新チェック
                    setTimeout(() => {
                        as_waitUpload(jsonOfWaiting);
                    }, 1000);
                } else {
                    //履歴レイヤを再表示
                    const open = $("#tabArea_loadHistoryLayer div.criteria-tab-item-on").data("tabType");
                    as_loadHistoryLayer(aspit.getFormData(null, null, null), open, false);
                }
            }
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadHistoryLayer用の関数（有休情報履歴レイヤ）

/**
 * loadTemplateHistoryLayerボタン押下時処理。
 */
function asOnClick_loadTemplateHistoryLayer() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_loadHistoryLayer(aspit.getFormData(), "template");
}

/**
 * loadHistoryLayerボタン押下時処理。
 */
function asOnClick_loadHistoryLayer() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_loadHistoryLayer(aspit.getFormData(), "upload");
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
        , success: () => {
            const resultCode = $("#resultCode_loadHistoryLayer").val() - 0;
            initialize_loadHistoryLayer(resultCode, open, isProcessing);
        }
        , error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => {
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
    const xLayerLevel = 1;
    switch (resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
            //グローバル変数に格納
            const xExistsProcessing = $("#existsProcessing_loadHistoryLayer").val();

            //レイヤを初期化して表示
            const $progressMessage = $("#progressMessage_loadHistoryLayer");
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
                const openTimestamp = $("#openTimestamp_loadHistoryLayer").val();
                setTimeout((vTimeStamp => () => {
                    // 出力履歴レイヤを表示し続けているとき（TimeStampが履歴レイヤ初期化時から更新されていない時）
                    if ($("#layerLevel1Container").css("display") === "block" && vTimeStamp === $("#openTimestamp_loadHistoryLayer").val()) {
                        const open = $("#tabArea_loadHistoryLayer div.criteria-tab-item-on").data("tabType");
                        const progress = !$("#progressMessage_loadHistoryLayer").hasClass("display-none");
                        as_loadHistoryLayer(aspit.getFormData(null, null, null), open, progress);
                    }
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
 * @param {string} open "template" or "upload"
 */
function asSwitch_loadHistoryLayer_tab(open) {
    const $criteriaTab_template = $("#criteriaTab_template");
    const $criteriaTab_upload = $("#criteriaTab_upload");
    const $criteriaTabContent_template = $("#criteriaTabContent_template");
    const $criteriaTabContent_upload = $("#criteriaTabContent_upload");
    switch (open) {
        case "template":
            //ダウンロード
            $criteriaTab_template.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_upload.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_template.removeClass("display-none");
            $criteriaTabContent_upload.addClass("display-none");
            break;
        case "upload":
            //アップロード
            $criteriaTab_upload.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_template.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_upload.removeClass("display-none");
            $criteriaTabContent_template.addClass("display-none");
            break;
    }
}

//region downloadFile用の関数（指定ファイルのダウンロード）
/**
 * downloadFileの処理。
 *
 * ファイルダウンロード処理。
 *
 * @param {object} vObj クリックされた対象のspanオブジェクト
 */
function downloadFile(vObj) {
    const $this = $(vObj);
    downloadFileForm.sourceType.value = $this.data("sourceType");
    downloadFileForm.shoriId.value = $this.data("shoriId");
    downloadFileForm.submit();
}

//endregion

