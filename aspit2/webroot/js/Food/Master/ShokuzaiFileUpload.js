/*以下、グローバル変数定義 */
/*global URL_ERROR: false */
/*global URL_SHOKUZAI_FILE_UPLOAD_LOAD_LAYER: false */
/*global shokuzaiFileUpload_criteriaForm: false */


/**
 * 食材ファイルアップロードレイヤ用JavaScript関数ファイル
 *
 * このファイルの修正時は webroot/js/Food/aspit_Revision.php を更新すること！！
 *
 * ※このJSファイルではaspitグローバルオブジェクトに直接以下の関数を追加する。
 * ・aspit.showShokuzaiFileUploadLayer(vParameterMap)
 *
 * @version 別ファイル参照
 */

/**
 * ファイルアップロードレイヤの表示処理。
 *
 * aspit.showShokuzaiFileUploadLayer(vParameterMap)
 *
 * @param vParameterMap 以下の要素を持つオブジェクト
 *         {isReadOnly             : ReadOnly設定（0:通常(更新可能)、1:表示のみ）
 *         ,file1_IdSelector       : ファイル1のIDのセレクタ
 *         ,file2_IdSelector       : ファイル2のIDのセレクタ
 *         ,file3_IdSelector       : ファイル3のIDのセレクタ
 *         ,file1_NameSelector     : ファイル1のファイル名ラベルのセレクタ
 *         ,file2_NameSelector     : ファイル2のファイル名ラベルのセレクタ
 *         ,file3_NameSelector     : ファイル3のファイル名ラベルのセレクタ
 *         ,kigyoCode              : FDB用企業CD
 *         ,shiiresakiCode         : FDB用仕入先CD
 *         ,shiiresakiShokuzaiCode : FDB用仕入先食材CD
 *         ,layerLevel             : レイヤ階層値。１～３。
 *         }
 */
Aspit.prototype.showShokuzaiFileUploadLayer = function (vParameterMap) {
    var isReadOnly = ("isReadOnly" in vParameterMap) ? +vParameterMap["isReadOnly"] : 0;
    var file1_IdSelector = ("file1_IdSelector" in vParameterMap) ? vParameterMap["file1_IdSelector"] : "";
    var file2_IdSelector = ("file2_IdSelector" in vParameterMap) ? vParameterMap["file2_IdSelector"] : "";
    var file3_IdSelector = ("file3_IdSelector" in vParameterMap) ? vParameterMap["file3_IdSelector"] : "";
    var file1_NameSelector = ("file1_NameSelector" in vParameterMap) ? vParameterMap["file1_NameSelector"] : "";
    var file2_NameSelector = ("file2_NameSelector" in vParameterMap) ? vParameterMap["file2_NameSelector"] : "";
    var file3_NameSelector = ("file3_NameSelector" in vParameterMap) ? vParameterMap["file3_NameSelector"] : "";
    var kigyoCode = ("kigyoCode" in vParameterMap) ? vParameterMap["kigyoCode"] : 0;
    var shiiresakiCode = ("shiiresakiCode" in vParameterMap) ? vParameterMap["shiiresakiCode"] : 0;
    var shiiresakiShokuzaiCode = ("shiiresakiShokuzaiCode" in vParameterMap) ? vParameterMap["shiiresakiShokuzaiCode"] : "";
    var layerLevel = ("layerLevel" in vParameterMap) ? vParameterMap["layerLevel"] : 3;

    var extensionList = ["jpg", "jpeg", "png", "gif", "zip", "pdf", "xls", "xlsx", "xlsm", "doc", "docx", "docm"];
    var LIMIT_SIZE_MB = 3;
    var $fileContainer = [];
    var $fileImage = [];
    var $fileName = [];
    var $fileSelect = [];
    var $fileCancel = [];
    var $file = [];
    var $file_Id = [];
    var $file_Name = [];
    var selectedFile = [null, null, null, null];
    var modifyFlag = false;
    // ローカル関数５つ
    /**
     * ファイル選択処理。
     *
     * @param {File} vFile ファイル情報
     * @param {number} vIndex    1～3
     * @private
     */
    var _selectFile = function (vFile, vIndex) {
        var xTemp = vFile.name.split(".");
        var xExtension = (xTemp.length === 1 || (xTemp[0] === "" && xTemp.length === 2)) ? "" : xTemp.pop().toLowerCase();
        if (!xExtension || $.inArray(xExtension, extensionList) < 0) {
            $fileName[vIndex].html(aspit.lfToBr("登録できないファイル種類です。\n登録可能なファイルの拡張子は、" + extensionList.join("、") + "となります。"));
            return false;
        }
        var xLimitSize = LIMIT_SIZE_MB * 1024 * 1024;
        if (xLimitSize < vFile.size) {
            $fileName[vIndex].html(aspit.lfToBr("登録できるファイルのファイルサイズは" + LIMIT_SIZE_MB + "MBまでです。\n" + LIMIT_SIZE_MB + "MB以内で登録してください。"));
            return false;
        }
        // OK、ファイル情報取得
        aspit.log(vFile, "_selectFile");
        if (vFile.type.match(/image.*/)) {
            var xFileReader = new FileReader();
            xFileReader.onloadend = function () {
                aspit.log("ファイルの読み込み後、画像をロードする", "_selectFile");
                _loadImageByUrl(xFileReader.result, $fileImage[vIndex]);
            };
            xFileReader.readAsDataURL(vFile);
        } else {
            $fileImage[vIndex].attr("src", "");
        }
        modifyFlag = true;
        selectedFile[vIndex] = vFile;
        $file_Id[vIndex].val("");
        $file_Name[vIndex].val("");
        _setFileName(vFile.name, vIndex);
    };
    /**
     * ファイル名の設定処理。
     *
     * @param {string} vFileName ファイル名
     * @param {number} vIndex    1～3
     * @private
     */
    var _setFileName = function (vFileName, vIndex) {
        // ファイル名表示は120文字を限界としそれ以上は切捨てて表示する
        var maxStringLength = 120;
        var displayFileName = aspit.getSubstrByStringCount(vFileName, 0, maxStringLength);
        if (aspit.getStringCount(vFileName) > maxStringLength) {
            displayFileName += "  ...";
        }
        $fileName[vIndex].text(displayFileName);
        if (!isReadOnly) {
            $fileSelect[vIndex].addClass("display-none");
            $fileCancel[vIndex].removeClass("display-none");
        }
    };
    /**
     * ファイル名のクリア処理。
     *
     * @param {string} vMessage メッセージ
     * @param {number} vIndex   1～3
     * @private
     */
    var _clearFileName = function (vMessage, vIndex) {
        //ファイルのクリア、画像のクリア、ファイル名＝vMessage、選択ボタン表示、キャンセルボタン非表示
        modifyFlag = true;
        selectedFile[vIndex] = null;
        $file_Id[vIndex].val("");
        $file_Name[vIndex].val("");
        $file[vIndex].val("");
        $fileImage[vIndex].attr("src", "");
        $fileName[vIndex].text(vMessage);
        if (!isReadOnly) {
            $fileSelect[vIndex].removeClass("display-none");
            $fileCancel[vIndex].addClass("display-none");
        }
    };
    /**
     * 画像ロード元URLから$imageへの画像ロード処理。
     *
     * @param {string} vUrl   画像ロード元URL
     * @param {object} $image 読み込み先<img>のjQueryオブジェクト
     * @private
     */
    var _loadImageByUrl = function (vUrl, $image) {
        var xImage = new Image();
        xImage.onload = function () {
            var xCanvas = $("#shokuzaiFileUpload_workCanvas").get(0);
            var xMaxWidth = 480;
            var xMaxHeight = 80;
            var xContext = xCanvas.getContext("2d");
            var xWidth, xHeight;
            try {
                xContext.clearRect(0, 0, xCanvas.width, xCanvas.height);
                if (xMaxWidth < xImage.width || xMaxHeight < xImage.height) {
                    if ((xImage.width / xMaxWidth) > (xImage.height / xMaxHeight)) {
                        xWidth = xMaxWidth;
                        xHeight = Math.floor(xImage.height * xMaxWidth / xImage.width);
                    } else {
                        xWidth = Math.floor(xImage.width * xMaxHeight / xImage.height);
                        xHeight = xMaxHeight;
                    }
                } else {
                    xWidth = xImage.width;
                    xHeight = xImage.height;
                }
                xCanvas.width = xWidth;
                xCanvas.height = xHeight;
            } catch (e) {
                aspit.log(e, "_loadImageByUrl");
            }
            try {
                xContext.drawImage(xImage, 0, 0, xWidth, xHeight);
            } catch (e) {
                //画像ではないファイルの拡張子偽装
                aspit.log(e, "_loadImageByUrl");
                return;
            }
            try {
                $image.attr("src", xCanvas.toDataURL());
            } catch (e) {
                aspit.log(e, "_loadImageByUrl");
            }
        };
        try {
            xImage.src = vUrl;
        } catch (e) {
            aspit.log(e, "_loadImageByUrl");
            alert(e);
        }
    };
    /**
     * ファイルアップロード処理。
     *
     * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
     * @private
     */
    var _uploadFile = function (vData) {
        if (isReadOnly) {
            return;
        }
        var xFormData = new FormData();
        for (var i = 0; i < vData.length; i++) {
            var xNameValue = vData[i];
            xFormData.append(xNameValue.name, xNameValue.value);
        }
        for (var xIdx = 1; xIdx <= 3; xIdx++) {
            if (selectedFile[xIdx]) {
                xFormData.append("file" + xIdx, selectedFile[xIdx]);
            }
        }
        //処理待ち画像表示
        aspit.openLoadingWait();
        // アップロード・送信
        aspit.log(vData, "_uploadFile");
        aspit.log(selectedFile, "_uploadFile");
        var xData = {
            type: "POST"
            , dataType: "json"
            , data: xFormData
            , processData: false
            , contentType: false
            , success: function (json) {
                aspit.log(json, "_uploadFile");
                if (json.resultCode === CODE_SUCCESSFUL) {
                    if (json["file1_IdSelector"]) {
                        $(json["file1_IdSelector"]).val(json["file1_Id"]);
                    }
                    if (json["file2_IdSelector"]) {
                        $(json["file2_IdSelector"]).val(json["file2_Id"]);
                    }
                    if (json["file3_IdSelector"]) {
                        $(json["file3_IdSelector"]).val(json["file3_Id"]);
                    }
                    if (json["file1_NameSelector"]) {
                        $(json["file1_NameSelector"]).text(json["file1_Name"]);
                    }
                    if (json["file2_NameSelector"]) {
                        $(json["file2_NameSelector"]).text(json["file2_Name"]);
                    }
                    if (json["file3_NameSelector"]) {
                        $(json["file3_NameSelector"]).text(json["file3_Name"]);
                    }
                    modifyFlag = false;
                    aspit.closeLayer(layerLevel);
                } else {
                    if ($fileCancel[1].hasClass("display-none")) {
                        _clearFileName("ファイルの登録に失敗しました。", 1);
                    }
                    if ($fileCancel[2].hasClass("display-none")) {
                        _clearFileName("ファイルの登録に失敗しました。", 2);
                    }
                    if ($fileCancel[3].hasClass("display-none")) {
                        _clearFileName("ファイルの登録に失敗しました。", 3);
                    }
                }
            }
            , error: function (jqXHR, textStatus, errorThrown) {
                aspit.log(jqXHR, "_uploadFile");
                aspit.log(errorThrown, "_uploadFile");
                if (jqXHR["responseJSON"] && ("spCode" in jqXHR["responseJSON"])) {
                    top.window.location.href = URL_ERROR + jqXHR["responseJSON"]["spCode"];
                    return;
                }
                if (jqXHR.responseText && (jqXHR.responseText.indexOf("__ASPIT_CUSTOM_ERROR__") > -1)) {
                    //画面全体を受信したページに置換
                    $("html").empty().append(jqXHR.responseText);
                }
            }
            , complete: function () {
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        };
        $.ajax($("#shokuzaiFileUpload_criteriaForm").attr("action"), xData);
    };

    //ここから改めて、ファイルアップロードレイヤの表示処理
    var fileId = [];
    fileId[1] = file1_IdSelector ? $(file1_IdSelector).val() : "";
    fileId[2] = file2_IdSelector ? $(file2_IdSelector).val() : "";
    fileId[3] = file3_IdSelector ? $(file3_IdSelector).val() : "";
    var fileName = [];
    fileName[1] = file1_NameSelector ? $(file1_NameSelector).val() : "";
    fileName[2] = file2_NameSelector ? $(file2_NameSelector).val() : "";
    fileName[3] = file3_NameSelector ? $(file3_NameSelector).val() : "";
    var xMergeData = [
        {"name": "isReadOnly", "value": isReadOnly},
        {"name": "kigyoCode", "value": kigyoCode},
        {"name": "shiiresakiCode", "value": shiiresakiCode},
        {"name": "shiiresakiShokuzaiCode", "value": shiiresakiShokuzaiCode},
        {"name": "file1_Id", "value": fileId[1]},
        {"name": "file2_Id", "value": fileId[2]},
        {"name": "file3_Id", "value": fileId[3]},
        {"name": "file1_Name", "value": fileName[1]},
        {"name": "file2_Name", "value": fileName[2]},
        {"name": "file3_Name", "value": fileName[3]},
        {"name": "file1_IdSelector", "value": file1_IdSelector},
        {"name": "file2_IdSelector", "value": file2_IdSelector},
        {"name": "file3_IdSelector", "value": file3_IdSelector},
        {"name": "file1_NameSelector", "value": file1_NameSelector},
        {"name": "file2_NameSelector", "value": file2_NameSelector},
        {"name": "file3_NameSelector", "value": file3_NameSelector},
        {"name": "layerLevel", "value": layerLevel}
    ];
    var xData = aspit.getFormData(null, xMergeData, null);
    //処理待ち画像表示
    aspit.openLoadingWait();
    var layerContainerSelector = "#layerLevel" + layerLevel + "Container";
    $(layerContainerSelector).empty();
    //Ajax呼び出し
    aspit.load({
        selector: layerContainerSelector
        , name: "showShokuzaiFileUploadLayer"
        , url: URL_SHOKUZAI_FILE_UPLOAD_LOAD_LAYER
        , data: xData
        , success: function () {
            //レイヤ表示成功時処理

            //処理用の変数を初期化
            $fileContainer[0] = $("#shokuzaiFileUpload_file0Container");
            $fileContainer[1] = $("#shokuzaiFileUpload_file1Container");
            $fileContainer[2] = $("#shokuzaiFileUpload_file2Container");
            $fileContainer[3] = $("#shokuzaiFileUpload_file3Container");
            $fileImage[0] = $("#shokuzaiFileUpload_file0Image");
            $fileImage[1] = $("#shokuzaiFileUpload_file1Image");
            $fileImage[2] = $("#shokuzaiFileUpload_file2Image");
            $fileImage[3] = $("#shokuzaiFileUpload_file3Image");
            $fileName[0] = null;
            $fileName[1] = $("#shokuzaiFileUpload_file1Name");
            $fileName[2] = $("#shokuzaiFileUpload_file2Name");
            $fileName[3] = $("#shokuzaiFileUpload_file3Name");
            $fileSelect[0] = null;
            $fileSelect[1] = $("#shokuzaiFileUpload_file1Select");
            $fileSelect[2] = $("#shokuzaiFileUpload_file2Select");
            $fileSelect[3] = $("#shokuzaiFileUpload_file3Select");
            $fileCancel[0] = null;
            $fileCancel[1] = $("#shokuzaiFileUpload_file1Cancel");
            $fileCancel[2] = $("#shokuzaiFileUpload_file2Cancel");
            $fileCancel[3] = $("#shokuzaiFileUpload_file3Cancel");
            $file[0] = null;
            $file[1] = $("#shokuzaiFileUpload_file1");
            $file[2] = $("#shokuzaiFileUpload_file2");
            $file[3] = $("#shokuzaiFileUpload_file3");
            $file_Id[0] = null;
            $file_Id[1] = $("#shokuzaiFileUpload_file1_Id");
            $file_Id[2] = $("#shokuzaiFileUpload_file2_Id");
            $file_Id[3] = $("#shokuzaiFileUpload_file3_Id");
            $file_Name[0] = null;
            $file_Name[1] = $("#shokuzaiFileUpload_file1_Name");
            $file_Name[2] = $("#shokuzaiFileUpload_file2_Name");
            $file_Name[3] = $("#shokuzaiFileUpload_file3_Name");
            extensionList = $file[1].attr("accept").replace(/\./g, "").split(",");
            LIMIT_SIZE_MB = $("#LIMIT_SIZE_MB").val();

            var xIdx;
            for (xIdx = 0; xIdx <= 3; xIdx++) {
                var xFileUrl = $("#shokuzaiFileUpload_fileId" + xIdx + "Url").val();
                if (xFileUrl) {
                    var xIsImage = $("#shokuzaiFileUpload_fileId" + xIdx + "Image").val();
                    if (xIsImage) {
                        _loadImageByUrl(xFileUrl, $fileImage[xIdx]);
                    }
                    var xFileName = $("#shokuzaiFileUpload_fileId" + xIdx + "Name").val();
                    if (xFileName) {
                        _setFileName(xFileName, xIdx);
                    }
                }
            }

            if (!isReadOnly) {
                //イベント割り当て
                //・レイヤ内でのドラッグ＆ドロップ時=>デフォルト処理無効
                $("#shokuzaiFileUpload_container").on("dragenter", function (event) {
                    event.preventDefault();
                }).on("dragover", function (event) {
                    event.preventDefault();
                }).on("dragleave", function (event) {
                    event.preventDefault();
                }).on("drop", function (event) {
                    event.stopPropagation();
                    event.preventDefault();
                });
                for (xIdx = 1; xIdx <= 3; xIdx++) {
                    //・ドラッグ要素がドロップ要素に入った時=>領域の色を変える＆デフォルト処理無効
                    //・ドラッグ要素がドロップ要素中にある間=>デフォルト処理無効
                    //・ドラッグ要素がドロップ要素から出た処理=>領域の色を戻す＆デフォルト処理無効
                    //・ドロップ時=>ファイル選択処理を起動する
                    $fileContainer[xIdx].on("dragenter", function (event) {
                        event.stopPropagation();
                        event.preventDefault();
                        this.classList.add("dragover");
                    }).on("dragover", function (event) {
                        event.stopPropagation();
                        event.preventDefault();
                    }).on("dragleave", function (event) {
                        event.stopPropagation();
                        event.preventDefault();
                        this.classList.remove("dragover");
                    }).on("drop", (function (selectFile, confirm, vFileId, vIdx) {
                        return function (event) {
                            event.stopPropagation();
                            event.preventDefault();
                            var xData = event.originalEvent.dataTransfer;
                            var xFiles = xData.files;
                            if (xFiles) {
                                if (vFileId[vIdx] > 0) {
                                    if (!confirm("ファイルの選択を上書きしてよろしいですか？")) {
                                        return;
                                    }
                                    vFileId[vIdx] = 0;
                                }
                                //ファイル選択処理呼び出し
                                selectFile(xFiles[0], vIdx);
                            }
                        };
                    })(_selectFile, confirm, fileId, xIdx));

                    //・ファイル選択ボタン押下時=>隠しフォームの<input type="file">の押下時処理を起動する=>ファイル選択処理へ
                    $fileSelect[xIdx].on("click", (function ($file) {
                        return function () {
                            $file.trigger("click");
                        };
                    })($file[xIdx]));

                    //・ファイルキャンセルボタン押下時=>選択したファイルを取り消す
                    $fileCancel[xIdx].on("click", (function (confirm, clearFileName, vFileId, vIdx) {
                        return function () {
                            if (vFileId[vIdx] > 0) {
                                if (!confirm("ファイルの選択を取り消してよろしいですか？")) {
                                    return;
                                }
                                vFileId[vIdx] = 0;
                            }
                            //ファイルのクリア、画像のクリア、ファイル名＝「選択されていません」、選択ボタン表示、キャンセルボタン非表示
                            clearFileName("選択されていません", vIdx);
                        };
                    })(confirm, _clearFileName, fileId, xIdx));

                    //・隠しフォームの<input type="file">の変更時=>ファイル選択処理を起動する
                    $file[xIdx].on("change", (function (selectFile, $file, vIdx) {
                        return function () {
                            if ($file.val()) {
                                //ファイル選択処理呼び出し
                                selectFile($file.prop("files")[0], vIdx);
                            }
                        };
                    })(_selectFile, $file[xIdx], xIdx));
                }
                //・ファイル登録ボタン押下時=>アップロード処理起動
                $("#shokuzaiFileUpload_upload").on("click", function () {
                    if (!confirm("選択したファイルを登録します。\nよろしいですか？")) {
                        return;
                    }
                    _uploadFile(aspit.getFormData(shokuzaiFileUpload_criteriaForm, null, null));
                });
            }

            //・レイヤを閉じる場合に確認処理を入れる
            var xBackupFunction = afConfirmCloseLayer;
            // noinspection JSUndeclaredVariable, JSUnusedLocalSymbols
            afConfirmCloseLayer = function (vLayerLevel) {
                if (modifyFlag) {
                    //入力内容が破棄されますが、よろしいですか？
                    if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                        return false;
                    }
                }
                // noinspection JSUndeclaredVariable
                afConfirmCloseLayer = xBackupFunction;
                return true;
            };

            //・レイヤを表示
            aspit.openLayer(layerLevel);
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
};
