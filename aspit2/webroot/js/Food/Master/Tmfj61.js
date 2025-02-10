/*以下、グローバル変数定義 */
/*global convertListForm: false */
/*global convertDetailForm: false */
/*global URL_DELETE_CONVERSION_TABLE: false */
/*global URL_UPDATE_CONVERSION_TABLE: false */
/*global URL_LOAD_LAYER_CONVERSION_SETTING: false */

/**
 * 「変換表設定」画面用JavaScriptファイル
 *
 * @version  Rev 25.2.5   V2A9-1011 売上報告メールの機能追加（s-1302） 新規作成 by 川上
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
let isModified_convertDetailForm;
//処理モード：新規登録
let SHORI_MODE_INSERT = "1";
//処理モード：更新
let SHORI_MODE_UPDATE = "2";
//処理モード：削除
let SHORI_MODE_DELETE = "3";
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
        let $shoriMode = $("#shoriMode");
        switch (this.id) {
            case "commandGotoTmfj60":
                //パターン設定画面遷移（コマンドリスト）
                $shoriMode.val("");
                asOnClick_gotoTmfj60();
                break;
            case "commandGotoTmfj61":
                //変換表設定画面遷移（コマンドリスト）
                $shoriMode.val("");
                asOnClick_gotoTmfj61();
                break;
            case "commandInsertConversionTable":
                //新規追加（コマンドリスト）
                $shoriMode.val(SHORI_MODE_INSERT);
                asOnClick_loadLayerConversionSetting(aspit.getFormData(null, null, null));
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "saveForConvertSub":
                //更新（売上報告メール変換表設定（明細）レイヤ）
                asOnClick_updateConversionTable();
                break;
            case "addRowForConvertSub":
                //行追加（売上報告メール変換表設定（明細）レイヤ）
                asOnClickAddRowForConvertSub();
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * 売上報告メール変換表設定フォームイベント割り当て
     */
    //売上報告メール変換表設定フォーム：明細設定リンク
    $(document).on("click", ".convertDetailConfig", function () {
        //更新モード
        $("#shoriMode").val(SHORI_MODE_UPDATE);
        let vMergeData = $(this).parent().parent().find(".convert-info").toArray();
        asOnClick_loadLayerConversionSetting(aspit.getFormData(null, vMergeData, null));

    });
    //売上報告メール変換表設定フォーム：削除
    $(document).on("click", ".delete-convert-kubun", function () {
        //TODO:削除モード $("#shoriMode").val(SHORI_MODE_DELETE);
        //TODO:vMergeData持たせる var sendArray = $(this).parent().parent().find(".convert-info").toArray();
        asOnClick_deleteConversionTable(aspit.getFormData(null, null, null));
    });

    /*--------------------
     * 売上報告メール変換表設定(レイヤ)フォームイベント割り当て
     */
    //売上報告メール変換表設定(レイヤ)フォーム：編集フラグの有効可
    $(document).on("change", "#convertDetailForm input", function () {
        isModified_convertDetailForm = true;
    });
    //売上報告メール変換表設定（レイヤ）フォーム：削除
    $(document).on("click", ".delete-convert-kubun-sub", function () {
        $(this).parent().parent().remove();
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

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandGotoTmfj60,#commandGotoTmfj61,#commandInsertConversionTable").removeClass("display-none");
    }

    let $shoriMode = $("#shoriMode");
    switch ($shoriMode.val()) {
        case SHORI_MODE_INSERT:
            //新規登録
            asShowMainMessage(getAspitMessage(CODE_INSERT_SUCCESSFUL));
            break;
        case SHORI_MODE_UPDATE:
            //更新
            asShowMainMessage(getAspitMessage(CODE_UPDATE_SUCCESSFUL));
            break;
        case SHORI_MODE_DELETE:
            //削除
            asShowMainMessage(getAspitMessage(CODE_DELETE_SUCCESSFUL));
            break;
        default:
            asHideMainMessage();
            break;
    }
    $shoriMode.val("");
    aspit.closeLoadingWait();
}

/**
 * ページ移動前確認処理。
 *TODO:削除？
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_convertDetailForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "変換表設定"))) {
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
    if (isModified_convertDetailForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
        isModified_convertDetailForm = false;
    }
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数（変換表設定画面）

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

//region deleteConversionTable用の関数（変換表設定削除処理）

/**
 * deleteConversionTableボタン押下時処理。
 */
function asOnClick_deleteConversionTable() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }

    //削除実行
    //TODO: ここで指定するフォームは削除対象データを含むフォームの為、本来は「meisaiForm」等
    as_deleteConversionTable(aspit.getFormData(null, null, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteConversionTable(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteConversionTable"
        , url: URL_DELETE_CONVERSION_TABLE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage !== "") {
                //メッセージ表示
                asShowMainMessage(json.resultMessage);
            } else {
                asOnClick_gotoTmfj61();
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region updateConversionTable用の関数（変換表設定更新処理）

/**
 * 更新ボタン押下時処理。
 */
function asOnClick_updateConversionTable() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //明細行のインデックスを取得
    let $keys = $("#detailTable_loadLayerConvertDetail").find(".key");
    let keys = $keys.map(function () {
        return this.value;
    }).get();

    //入力内容を検証する
    if (!afValidate_updateConversionTable(keys)) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_convertDetailForm = false;

    let xMergeData = [
        {"name": "keys", "value": keys.join(",")}
    ];
    //更新実行
    as_updateConversionTable(aspit.getFormData(convertDetailForm, xMergeData, null));
}

/**
 * 更新対象データを検証する。
 *
 * @param vKeys 明細行のインデックスの配列
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateConversionTable(vKeys) {
    let checkFlag = true;
    let xAspitCodeArray = [];
    let $newConvertKubun = $("#newConvertKubun");
    if ($newConvertKubun.length) {
        //新規登録の場合
        //変換区分：必須チェック
        if (!aspit.validateNotEmpty($newConvertKubun, "変換区分")) {
            return false;
        }
        //変換区分：最大長チェック
        if (!aspit.validateMaxLength($newConvertKubun, "変換区分", 4)) {
            return false;
        }
    }
    let $convertKubunName = $(".convert-kubun").find("#convertKubunName");
    //変換区分名：最大長チェック
    if (!aspit.validateMaxLength($convertKubunName, "変換区分名", 30)) {
        return false;
    }
    $.each(vKeys, function (index, value) {
        let $convertMotoCode = $("#convertMotoCode_" + value);
        let $convertSakiCode = $("#convertSakiCode_" + value);
        if ($("#deleteFlag_" + value).length) {
            //既存行
            //売上報告メール側コード：最大長チェック
            if (!aspit.validateMaxLength($convertSakiCode, "売上報告メール側コード", 30)) {
                checkFlag = false;
                return false;
            }
            xAspitCodeArray.push($convertMotoCode.val());
        } else {
            //追加行
            //ASPITコードの必須チェック
            if ($convertSakiCode.val().length > 0) {
                if (!aspit.validateNotEmpty($convertMotoCode, "ASPITコード")) {
                    checkFlag = false;
                    return false;
                }
            }
            //ASPITコードの重複チェック
            if ($convertMotoCode.val().length > 0) {
                for (let i in xAspitCodeArray) {
                    if ($convertMotoCode.val() === xAspitCodeArray[i]) {
                        alert("ASPITコードが重複しています。");
                        $convertMotoCode.focus();
                        checkFlag = false;
                        return false;
                    }
                }
                xAspitCodeArray.push($convertMotoCode.val());
            }
            //ASPITコード：最大長チェック
            if (!aspit.validateMaxLength($convertMotoCode, "ASPITコード", 30)) {
                checkFlag = false;
                return false;
            }
            //売上報告メール側コード：最大長チェック
            if (!aspit.validateMaxLength($convertSakiCode, "売上報告メール側コード", 30)) {
                checkFlag = false;
                return false;
            }
        }
    });

    //チェックOK
    return checkFlag;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateConversionTable(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    asHideMainMessage_loadLayerConversionSetting();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateConversionTable"
        , url: URL_UPDATE_CONVERSION_TABLE
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage !== "") {
                //メッセージ表示
                asShowMainMessage_loadLayerConversionSetting(json.resultMessage);
            } else {
                let xLayerLevel = 1;
                aspit.closeLayer(xLayerLevel);
                asOnClick_gotoTmfj61();
            }
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerConversionSetting(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadLayerConversionSetting用の関数（変換表設定レイヤ）

/**
 * loadLayerConversionSettingボタン押下時処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asOnClick_loadLayerConversionSetting(vData) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //編集ﾌﾗｸﾞ
    isModified_convertDetailForm = false;

    //レイヤ表示
    as_loadLayerConversionSetting(vData);
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerConversionSetting(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerConversionSetting"
        , url: URL_LOAD_LAYER_CONVERSION_SETTING
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerConversionSetting").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //レイヤを初期化して表示
                convertDetailForm.reset();
                aspit.openLayer(xLayerLevel);
            } else {
                asShowMainMessage(getAspitMessage(resultCode));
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

//endregion

//region gotoTmfj60用の関数（Tmfj60への画面遷移）

/**
 * gotoTmfj60ボタン押下時処理。
 */
function asOnClick_gotoTmfj60() {
    if (afConfirmForPageClosing()) {
        gotoTmfj60Form.submit();
    }
}

//endregion

//region gotoTmfj61用の関数（Tmfj61への画面遷移）

/**
 * gotoTmfj61ボタン押下時処理。
 */
function asOnClick_gotoTmfj61() {
    if (afConfirmForPageClosing()) {
        gotoTmfj61Form.submit();
    }
}

//endregion


//region 変換表レイヤ画面で使う関数


/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage_loadLayerConversionSetting(vMessage) {
    $("#messageText_loadLayerConversionSetting").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerConversionSetting").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 */
function asHideMainMessage_loadLayerConversionSetting() {
    $("#messageText_loadLayerConversionSetting").empty();
    $("#messageContainer_loadLayerConversionSetting").addClass("display-none");
}

/**
 * 行追加ボタン押下時処理(レイヤ)。
 *
 */
function asOnClickAddRowForConvertSub() {
    var $table = $("#detailTable_loadLayerConvertDetail");

    //追加行用のテンプレートをコピーする
    var $tr = $("#templateTableForConvertSub").find("tbody").find("tr").clone();

    //ASPITコード、売上報告メール側コードの非活性を解除
    $tr.find(".convertSubAspitCode").removeAttr("disabled");
    $tr.find(".convertSubCode").removeAttr("disabled");

    //属性を変更する
    var $keys = $table.find(".key");
    var keys = $keys.map(function () {
        return this.value;
    }).get();
    var xIdx = Math.max.apply(null, keys);
    if ($.isNumeric(xIdx)) {
        xIdx += 1;
    } else {
        xIdx = 0;
    }
    asRenameForConvertSub($tr, xIdx);

    //明細テーブルに行を追加する
    $table.find("tbody").append($tr);
}


/**
 * 属性変更処理(レイヤ)。
 *
 * @param $tr 対象行
 * @param vIdx インデックス
 */
function asRenameForConvertSub($tr, vIdx) {
    //ASPITコード
    $tr.find(".convertSubAspitCode").attr({
        "name": "convertMotoCode_" + vIdx,
        "id": "convertMotoCode_" + vIdx
    });
    //売上報告メール側コード
    $tr.find(".convertSubCode").attr({
        "name": "convertSakiCode_" + vIdx,
        "id": "convertSakiCode_" + vIdx
    });
    //明細のインデックス
    $tr.find(".key").attr({
        "value": vIdx
    });
}

//endregion
