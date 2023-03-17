
//region {methodName}用の関数（{ActionName}）

/**
 * {methodName}ボタン押下時処理。
 */
function asOnClick_{methodName}() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_{methodName}(aspit.getFormData(null, null, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_{methodName}(vData) {
    //TODO: 以下はレイヤレベル１の場合
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_{methodName}"
        , url: URL_{METHOD_NAME}
        , data: vData
        , success: () => {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            const iFrame = document.getElementById("iframeUpload");
            if (iFrame) {
                //アップロード用<iframe>の内の初期化
                asInitialize_iFrame_loadUploadLayer(iFrame);
            }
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
 * アップロード用<iframe>の内の初期化処理。
 *
 * @param {object} iFrame アップロード用<iframe>
 */
function asInitialize_iFrame_{methodName}(iFrame) {
    const xLayerLevel = 1;
    const FILE_NAME_MAX = 60;
    // <iframe>ロード時の処理をバインドする
    iFrame.onload = function () {
        const $iFrameContents = $(iFrame).contents();
        const uploadMode = $iFrameContents.find("#uploadMode").val();
        if (uploadMode === "uploadForm") {
            //アップロードフォーム画面
            const $fileSelectButton = $iFrameContents.find("#fileSelectButton");
            const $fileCancelButton = $iFrameContents.find("#fileCancelButton");
            const $actionUploadFile = $iFrameContents.find("#actionUploadFile");
            const $uploadFile = $iFrameContents.find("#uploadFile");
            const $fileNameLabel = $iFrameContents.find("#fileNameLabel");

            //・ファイル選択ボタン：<input type=file>の押下扱い
            $fileSelectButton.on("click", function () {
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
                asToggleFileSelectImage(this, true);
                window.setTimeout(() => {
                    $fileCancelButton.prop("disabled", false);
                }, 100);
            });

            //・送信ボタン
            $actionUploadFile.on("click", function () {
                $actionUploadFile.prop("disabled", true);
                {uploadFormMethodFunction}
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
            //ファイルアップロード後画面
            if ($iFrameContents.find("#resultCode").val() - 0 === CODE_SUCCESSFUL) {
                //アップロード成功＝＞このレイヤを閉じて、履歴レイヤを表示する。
                aspit.closeLayer(xLayerLevel);
                //TODO: 履歴レイヤを表示
                {loadHistoryLayerMethodFunction}
                const uploadBatchId = $iFrameContents.find("#uploadBatchId").val();
                const uploadShoriId = $iFrameContents.find("#uploadShoriId").val();
                const jsonOfWaiting = {
                    "batchId": uploadBatchId,
                    "shoriId": uploadShoriId
                };
                // 待ち合わせ（初回は10秒）
                setTimeout(() => {
                    as_waitUpload{methodSuffix}(jsonOfWaiting);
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
