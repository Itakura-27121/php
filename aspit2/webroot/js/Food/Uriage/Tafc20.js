/*以下、グローバル変数定義 */
/*global URL_LOAD_UPLOAD: false */
/*global URL_CHECK_UPLOAD_BATCH_STATUS: false */
/*global CON_FILE_SIZE_MAX_MB: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} uploadMainForm
 * @typedef {Object} downloadFileForm
 * @property {Object} serverFileName
 * @property {Object} downloadFileName

 /**
 * 「売上データアップロード」画面用JavaScriptファイル
 *
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */

//編集フラグ
var isModified_uriageUploadMainForm;

// アップロードiFrame要素
var $iFrameContents;

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function afOnloadOnce() { // jshint ignore:line

    // アップロードメインフォームのロード完了後にバインド
    var iFrame = document.getElementById("iframeUpload");
    if (iFrame) {

        // iFrameの中へアップロードメインフォームをロードする
        $(document).ready(function () {
            $("#iframeUpload").attr("src", URL_LOAD_UPLOAD);
        });

        iFrame.onload = function () {
            // フレーム内部の要素についてグローバル変数に格納
            $iFrameContents = $("#iframeUpload").contents();

            var resultCode = $iFrameContents.find("#resultCode").val() - 0;
            if (resultCode === CODE_SUCCESSFUL) {
                // -------------------------------------------------
                //アップロードメインフォーム内の各種js処理に関してはiFrame読み込み後に
                // 遅延してバインドするためiFrame.onload内に記載
                // -------------------------------------------------

                // ・テキストボタン・画像ボタンのアクション呼び出し
                $iFrameContents.find("body").on("click", ".text-button", function () {
                    $iFrameContents.find(".text-button").prop("disabled", true);
                    switch (this.id) {
                        case "actionResetUploadMain":
                            //入力リセット（アップロード画面）
                            if (confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                                asInitialize(true);
                            }
                            break;
                        case "actionSubmitUploadMain":
                            //送信（アップロード画面）
                            asClickActionSubmitUploadMain();
                            break;
                    }
                    window.setTimeout(function () {
                        //100ミリ秒後にdisabledを解除
                        $iFrameContents.find(".text-button").prop("disabled", false);
                    }, 100);
                });

                //ファイル選択ボタンをクリックした場合は、通常Input部品のファイル選択をクリックした挙動とする
                $iFrameContents.find("#uploadMainTable").on("click", ".file-select-button", function () {
                    $(this).parent().find(".upload-file-select").trigger("click");
                });

                $iFrameContents.find("#uploadMainTable").on("click", ".file-cancel-button", function () {
                    //選択したファイルを取り消す
                    asInitializeFileSelect(this);
                });

                //ファイル決定時のアイコン切替などを行う
                $iFrameContents.find("#uploadMainTable").on("change", ".upload-file-select", function () {
                    /* ファイル名表示は120文字を限界としそれ以上は切捨てて表示する(ﾌｧｲﾙ名が改行することで「送信」ボタンが隠れるのを防ぐため) */
                    var maxStringLength = 120;
                    if(this.files[0] != null){
                        var displayFileName = aspit.getSubstrByStringCount(this.files[0].name,0,maxStringLength);
                        if(aspit.getStringCount(this.files[0].name) > maxStringLength){
                            displayFileName += "  ...";
                        }
                        $(this).parent().find(".file-name-label").text(displayFileName);
                    }
                    asToggleFileSelectImage(this, false);
                });

                //・明細部フォーム：編集フラグの有効可
                $iFrameContents.find("body").on("change", "#uploadMainForm input", function () {
                    isModified_uriageUploadMainForm = true;
                });

                asInitialize(false);
            } else {
                /* iFrameは読み込まれているが、iFrame内の初期処理でエラーとなった場合はエラー描画 */
                $iFrameContents.find("#uploadMainArea").addClass("display-none");
                if (resultCode === CODE_PROCESSING) {
                    asShowMainMessage("現在アップロード中です。\nアップロードが完了するまで、次のアップロードはお待ちください。");
                    if ($iFrameContents.find("#uploadFlg").val() === "1") {
                        //アップロード後はバッチ起動確認を行う
                        setTimeout(function () {
                            asCheckBatchStatus();
                        }, 5000);
                    }
                } else {
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                }
                isModified_uriageUploadMainForm = false;
                aspit.closeLoadingWait();
            }
        };
        //アップロード履歴レイヤのバインド情報読み込み
        asBindForUpdateHistoryLayer();
    } else {
        /* iFrameが読み込まれない場合(マスタ無し時エラー など)は描画終了(AjaxWait解除) */
        aspit.closeLoadingWait();
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button", function () {
        $(".text-button").prop("disabled", true);
        switch (this.id) {
            case "commandUpload":
                //アップロード画面 遷移
                onClickCommandUpload();
                break;
            case "commandFormatSetting":
                // フォーマット設定画面 遷移
                onClickCommandFormatSetting();
                break;
            case "commandUploadHistory":
                // アップロード履歴レイヤ画面 表示
                asOnClickUploadHistory();
                break;
            case "commandConvertTableSetting":
                // 変換表設定画面 遷移
                onClickCommandConvertTableSetting();
                break;
            case "commandBack":
                // 「戻る」ボタン (日別売上予算入力画面 遷移)
                asOnClickCommandBack(isModified_uriageUploadMainForm);
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button").prop("disabled", false);
        }, 100);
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
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        $iFrameContents.find("#uploadMainForm")[0].reset();
    }
    //明細編集フラグをリセット
    isModified_uriageUploadMainForm = false;

    $iFrameContents = $("#iframeUpload").contents();

    //コマンドボタンの表示制御
    $("#commandUpload, #commandFormatSetting, #commandConvertTableSetting, #commandUploadHistory, #commandBack").removeClass("display-none");

    //アップロードセレクトの初期化
    $iFrameContents.find(".upload-file-select").each(function () {
        asInitializeFileSelect(this);
    });

    if (!vResetFlg && $iFrameContents.find("#uploadFlg").val() === "1") {
        //アップロード後はバッチ起動確認を行う
        setTimeout(function () {
            asCheckBatchStatus();
        }, 5000);
    } else {
        aspit.closeLoadingWait();
    }
}

/**
 * アップロードファイル選択エリアの表示初期処理。
 *
 * @param vObj アップロード用Input要素
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asInitializeFileSelect(vObj) {
    $(vObj).parent().find(".upload-file-select").val("");
    $(vObj).parent().find(".file-name-label").text("選択されていません");
    asToggleFileSelectImage(vObj, true);
}

/**
 * アップロードファイルボタンの表示切替処理
 *
 * @param vObj アップロード用Input要素
 * @param vFlg true:[参照]ボタン表示   false:[×]ボタン表示
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asToggleFileSelectImage(vObj, vFlg) {
    if (vFlg) {
        $(vObj).parent().find(".file-select-button").removeClass("display-none");
        $(vObj).parent().find(".file-cancel-button").addClass("display-none");
    } else {
        $(vObj).parent().find(".file-select-button").addClass("display-none");
        $(vObj).parent().find(".file-cancel-button").removeClass("display-none");
    }
}

/**
 * jsonによるバッチ起動の監視処理
 *
 * @param vRetryCount 現在のリトライ回数
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asCheckBatchStatus(vRetryCount) {

    var retryCount = vRetryCount ? vRetryCount : 1;

    //処理待ち画像表示
    aspit.openLoadingWait();

    var xMergeData = [
        {"name": "batchId", "value": $iFrameContents.find("#uploadBatchId").val()},
        {"name": "shoriId", "value": $iFrameContents.find("#uploadShoriId").val()},
        {"name": "retryCount", "value": retryCount}
    ];

    //Ajax呼び出し
    /**
     * @typedef {Object} json
     * @property {bool} retryFlg
     * @property {bool} retryCount
     */
    aspit.ajaxJSON({
        name: "asCheckBatchStatus"
        , url: URL_CHECK_UPLOAD_BATCH_STATUS
        , data: aspit.getFormData(null, xMergeData, null)
        , success: function (json) { // 正常系処理
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    // アップロード履歴レイヤ画面 初期表示
                    asOnClickUploadHistory();
                    break;
                default: //CODE_COMMAND_ERROR
                    if (json.retryFlg) {
                        retryCount++;
                        setTimeout(function () {
                            asCheckBatchStatus(retryCount);
                        }, 1000);
                    } else {
                        //更新結果メッセージを表示
                        $iFrameContents.find("#uploadMainArea").addClass("display-none");
                        asShowMainMessage(json.resultMessage);
                        aspit.closeLoadingWait();
                        break;
                    }
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            $iFrameContents.find("#uploadMainArea").addClass("display-none");
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_uriageUploadMainForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
    }
    return true;
}

//----- 以下、画面固有関数

/**
 * 送信ボタン押下時処理
 *
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asClickActionSubmitUploadMain() {
    $iFrameContents.find(".upload-file-select").prop("disabled", true);

    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidateUploadMainForm()) {
        $iFrameContents.find(".upload-file-select").prop("disabled", false);
        return;
    }

    $iFrameContents.find(".upload-file-select").prop("disabled", false);

    $iFrameContents.find("#uploadFlg").val("1");
    $iFrameContents.find("#uploadMainForm")[0].submit();
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function afValidateUploadMainForm() {

    //ファイル選択リストの中でファイルが選択されているオブジェクトのみを取得する
    var $targetSelectedFile = $iFrameContents.find(".upload-file-select").filter(function () {
        return ($(this).val() !== "");
    });

    //------------------------------------------------------
    //１件も値が設定されていない場合は、ファイル未選択エラー
    //------------------------------------------------------
    if ($targetSelectedFile.length === 0) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "ファイル"));
        return false;
    }

    //-----------------------------------------------------------------------------------
    //ﾌｧｲﾙ名チェック(ファイルが設定されていてもそのファイルがCSVファイルでなければエラー)
    //-----------------------------------------------------------------------------------
    var fileNameErrorFlg = false;
    $targetSelectedFile.each(function () {
        var dotSplit = $(this).val().split(".");
        //「.」で区切った内の一番最後の文字列が"csv"でなければエラー
        if (dotSplit[dotSplit.length - 1].toLowerCase() !== "csv") {
            fileNameErrorFlg = true;
            return false;
        }
    });
    if (fileNameErrorFlg) {
        alert("ﾌｧｲﾙ名が***.csvではありません");
        return false;
    }

    //--------------------------------------------
    //ファイルサイズチェック（Constの指定値と比較）
    //--------------------------------------------
    //  -->まずファイルサイズチェックを行い、エラー行の[データ種別]をリスト取得する
    var fileSizeErrors = [];
    $targetSelectedFile.each(function () {
        var fileSizeMB = aspit.calculateHasuByDigit(this.files[0].size / Math.pow(2, 20), 1, HASU_SHORI_METHOD_CEILING);
        if (fileSizeMB > CON_FILE_SIZE_MAX_MB) {
            fileSizeErrors.push($(this).parent().parent().find(".data-kind-name").val());
        }
    });
    //  -->エラー行の[データ種別]リストをもとにエラーメッセージを作成する
    if (fileSizeErrors.length > 0) {
        alert(fileSizeErrors.join(",") + "はファイルサイズが大きいため、アップロードできません。");
        return false;
    }

    return true;
}

/**
 * アップロードボタン押下時処理(ページリロードを行う)
 *
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function onClickCommandUpload() {
    asProgramIdPageMove("./tafc20", isModified_uriageUploadMainForm);
}

/**
 * フォーマット設定ボタン押下時処理
 *
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function onClickCommandFormatSetting() {
    asProgramIdPageMove("./tafc21", isModified_uriageUploadMainForm);
}

/**
 * 変換表設定ボタン押下時処理
 *
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function onClickCommandConvertTableSetting() {
    asProgramIdPageMove("./tafc22", isModified_uriageUploadMainForm);
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asShowMainMessage(vMessage) {
    $iFrameContents.find("#messageText").html(aspit.lfToBr(vMessage));
    $iFrameContents.find("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asHideMainMessage() {
    $iFrameContents.find("#messageText").empty();
    $iFrameContents.find("#messageContainer").addClass("display-none");
}
