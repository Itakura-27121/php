/*以下、グローバル変数定義 */
/*global dataForm: false */
/*global URL_LOAD_DATA: false */
/*global URL_LOAD_CONFIRM: false */
/*global URL_UPDATE_RECORD: false */
/*global URL_DELETE_RECORD: false */
/*global code: false */
/*global minAmount: false */
/*global maxAmount: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。

/**
 * 「ポップアップ画面（更新）」画面用JavaScriptファイル
 *
 * @version  Rev YY.M.D   No.nnn ＸＸＸＸＸ 新規作成 by ＸＸ
 */

/**
 * データフォームの要素定義
 *
 * @typedef {Object} dataForm
 * @property {Object} code
 * @property {Object} name
 * @property {Object} kubun
 * @property {Object} amount
 * @property {Object} rate
 * @property {Object} fileName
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
            case "commandLoadConfirm":
                //確認（コマンドリスト）
                asOnClick_loadConfirm();
                break;
            case "commandUpdateRecord":
                //更新（コマンドリスト）
                asOnClick_updateRecord();
                break;
            case "commandDeleteRecord":
                //削除（コマンドリスト）
                asOnClick_deleteRecord();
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
    $("#dummy_loadData").click(function () {
        asOnClick_loadData();
    });
    $("#dummy_loadConfirm").click(function () {
        asOnClick_loadConfirm();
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
        $("#commandLoadConfirm, #commandDummy").removeClass("display-none");

        //TODO:「load_data.ctp」の読み込み
        asOnClick_loadData();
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
    if (vResetFlg) {
        aspit.closeLoadingWait();
    }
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "ポップアップ画面（更新）"))) {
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

//region index用の関数（ポップアップ画面）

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

//region loadData用の関数（データ部再表示）

/**
 * loadDataボタン押下時処理。
 */
function asOnClick_loadData() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_loadData() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadData()) {
        return;
    }
    if (isModified_dataForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_dataForm = false;

    //検索実行
    var xMergeData = [{"name": "code", "value": code}];
    as_loadData(aspit.getFormData(null, xMergeData, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadData() {
    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandLoadConfirm, #commandUpdateRecord, #commandDeleteRecord, #dummy_loadConfirm").addClass("display-none");
    //データエリアをクリア
    $("#dataArea").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#dataArea"
        , name: "as_loadData"
        , url: URL_LOAD_DATA
        , data: vData
        , success: as_loadData_success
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
 * as_loadDataの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadData_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadData").val() - 0) {
        case CODE_SUCCESSFUL:
            //コマンドボタンを表示
            $("#commandLoadConfirm, #commandDeleteRecord, #dummy_loadConfirm").removeClass("display-none");
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_UPDATE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

//endregion

//region loadConfirm用の関数（確認画面表示）

/**
 * loadConfirmボタン押下時処理。
 */
function asOnClick_loadConfirm() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_loadConfirm() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadConfirm()) {
        return;
    }

    //検索実行
    var xMergeData = [{"name": "code", "value": code}];
    as_loadConfirm(aspit.getFormData(dataForm, xMergeData, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadConfirm() {
    var $obj;
    //名称：最大長チェック(最大30桁)
    $obj = $("#name");
    if (!aspit.validateMaxLength($obj, "名称", 30)) {
        return false;
    }

    //数量：数値チェック(整数8桁・最小値・最大値)
    $obj = $("#amount");
    if (!aspit.validateNotEmpty($obj, "数量")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "数量", 8, 0, minAmount, maxAmount)) {
        return false;
    }

    //倍率：数値チェック(整数4桁,小数3桁)
    $obj = $("#rate");
    if (!aspit.validateNotEmpty($obj, "倍率")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "倍率", 4, 3)) {
        return false;
    }

    //ファイル名：最大長チェック(最大100桁)
    $obj = $("#fileName");
    if (!aspit.validateFileName($obj, "ファイル名", 100)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadConfirm(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandLoadConfirm, #commandUpdateRecord, #commandDeleteRecord").addClass("display-none");
    //データエリアをクリア・メッセージを非表示
    $("#dataArea").empty();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#dataArea"
        , name: "as_loadConfirm"
        , url: URL_LOAD_CONFIRM
        , data: vData
        , success: as_loadConfirm_success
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
 * as_loadConfirmの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadConfirm_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadConfirm").val() - 0) {
        case CODE_SUCCESSFUL:
            //コマンドボタンを表示
            $("#commandUpdateRecord").removeClass("display-none");
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

//endregion

//region updateRecord用の関数（更新処理）

/**
 * updateRecordボタン押下時処理。
 */
function asOnClick_updateRecord() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_updateRecord() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateRecord()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_dataForm = false;

    //更新実行
    as_updateRecord(aspit.getFormData(dataForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateRecord() {
    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateRecord(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateRecord").addClass("display-none");
    //データエリアをクリア
    $("#dataArea").empty();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateRecord"
        , url: URL_UPDATE_RECORD
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);

            //再読み込み
            var xMergeData = [{"name": "code", "value": code}];
            as_loadData(aspit.getFormData(null, xMergeData, null));

            //明細再表示
            as_loadMeisaiForSpl050();
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region deleteRecord用の関数（削除処理）

/**
 * deleteRecordボタン押下時処理。
 */
function asOnClick_deleteRecord() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    isModified_dataForm = false;

    //更新実行
    var xMergeData = [{"name": "code", "value": code}];
    as_deleteRecord(aspit.getFormData(null, xMergeData, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteRecord(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandLoadConfirm, #commandDeleteRecord, #dummy_loadConfirm").addClass("display-none");
    //データエリアをクリア
    $("#dataArea").empty();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteRecord"
        , url: URL_DELETE_RECORD
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);

            //明細再表示
            as_loadMeisaiForSpl050();
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadMeisaiForSpl050用の関数（サンプル明細画面の再表示）
/**
 * 明細再表示処理。
 *
 * //TODO: ・親画面（parent.opener）のページネーション処理を呼び出す。
 * //TODO: 　親画面のJsファイルに「asStartPagination_loadMeisai()」が定義されていること。
 * //TODO: ・作成日時を初期化し、最新のDB情報でワークを作成させる。
 * //TODO; ・ページ切替でのページネーション処理とし、明細表示時にページを維持させる。
 */
function as_loadMeisaiForSpl050() {
    if (parent.opener) {
        if (aspit.isSmartphone()) {
            //スマートフォンは、無限スクロールのため通常の検索実行とする。
            parent.opener.asOnClick_loadMeisai();
        } else {
            parent.opener.meisaiForm.createDateTime.value = "";
            parent.opener.asStartPagination_loadMeisai(parent.opener.meisaiForm.page, "page");
        }
    }
}
//endregion
