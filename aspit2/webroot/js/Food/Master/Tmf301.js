/*以下、グローバル変数定義 */
/*global dataForm: false */
/*global URL_LOAD_EDITABLE: false */
/*global URL_LOAD_CONFIRM: false */
/*global URL_UPDATE: false */
/*global URL_DELETE: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。

/**
 * 「メニューマスタ詳細」画面用JavaScriptファイル
 *
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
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
let isModified_dataForm;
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
            case "commandShowCopy":
                mode = "showCopy";
                //複写登録（コマンドリスト）
                asOnClick_loadEditable();
                break;
            case "commandConfirmDelete":
                mode = "confirmDelete";
                //削除確認（コマンドリスト）
                asOnClick_loadConfirm();
                break;
            case "commandLoadConfirm":
                //次へ（コマンドリスト）
                switch (mode) {
                    case "showUpdate":
                        mode = "confirmUpdate";
                        break;
                    case "showCopy":
                        mode = "confirmCopy";
                        break;
                    case "showInsert":
                        mode = "confirmInsert";
                        break;
                }
                asOnClick_loadConfirm();
                break;
            case "commandBackChange":
                //入力内容の修正（コマンドリスト）
                switch (mode) {
                    case "confirmUpdate":
                        mode = "showUpdate";
                        break;
                    case "confirmCopy":
                        mode = "showCopy";
                        break;
                    case "confirmInsert":
                        mode = "showInsert";
                        break;
                }
                asOnClick_loadEditable();
                break;
            case "commandUpdate":
                //更新（コマンドリスト）
                mode = "update";
                asOnClick_update();
                break;
            case "commandInsert":
            case "confirmCopy":
                //登録（コマンドリスト）
                mode = "insert";
                asOnClick_update();
                break;
            case "commandBack":
                //戻る（コマンドリスト）
                mode = "showRefer";
                asOnClick_loadConfirm();
                break;
            case "commandDelete":
                //削除（コマンドリスト）
                asOnClick_delete();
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
    $("#dummy_loadEditable").click(function () {
        asOnClick_loadEditable();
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

    if (mode === "showRefer") {
        asOnClick_loadConfirm();
    } else if (mode === "showInsert") {
        asOnClick_loadEditable();
    } else {
        return false;
    }

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandDummy").removeClass("display-none");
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "メニューマスタ詳細"))) {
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

//region index用の関数（メニュー詳細初期表示画面）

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

//region loadEditable用の関数（編集画面）

/**
 * loadEditableボタン押下時処理。
 */
function asOnClick_loadEditable() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_loadEditable() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadEditable()) {
        return;
    }
    if (isModified_dataForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_dataForm = false;

    //検索実行
    as_loadEditable(aspit.getFormData(null, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadEditable() {
    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadEditable(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandShowCopy, #commandConfirmDelete, #commandBackChange, #commandUpdate, #commandInsert, #commandBack, #commandDelete").addClass("display-none");
    //データエリアをクリア
    $("#dataArea").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#dataArea"
        , name: "as_loadEditable"
        , url: URL_LOAD_EDITABLE
        , data: vData
        , success: as_loadEditable_success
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
 * as_loadEditableの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadEditable_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadEditable").val() - 0) {
        case CODE_SUCCESSFUL:
            //コマンドボタンを表示
            $("#commandLoadConfirm").removeClass("display-none");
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

//region loadConfirm用の関数（参照確認画面）

/**
 * loadConfirmボタン押下時処理。
 */
function asOnClick_loadConfirm() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_loadConfirm() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    // if (!afValidate_loadConfirm()) {
    //     return;
    // }

    //検索実行
    as_loadConfirm(aspit.getFormData(dataForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadConfirm() {
    //数量最小値：数値チェック(整数8桁)
    const $minAmount = $(dataForm.minAmount);
    if (!aspit.validateNotEmpty($minAmount, "数量最小値")) {
        return false;
    }
    if (!aspit.validateNumeric($minAmount, "数量最小値", 8)) {
        return false;
    }
    //数量最大値：数値チェック(整数8桁)
    const $maxAmount = $(dataForm.maxAmount);
    if (!aspit.validateNotEmpty($maxAmount, "数量最大値")) {
        return false;
    }
    if (!aspit.validateNumeric($maxAmount, "数量最大値", 8)) {
        return false;
    }
    //数量最小値＆数量最大値：大小チェック
    if (!aspit.validateCompareNumeric($minAmount, $maxAmount, "数量最小値と数量最大値")) {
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
    $("#commandLoadConfirm, #commandShowCopy, #commandConfirmDelete, #commandBack, #commandDelete").addClass("display-none");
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
            switch (mode) {
                case "showRefer":
                    //TMF300→TMF301（参照画面）
                    $("#commandShowCopy, #commandConfirmDelete").removeClass("display-none");
                    break;
                case "confirmUpdate":
                    //更新画面→確認画面(更新)
                    $("#commandBackChange, #commandUpdate").removeClass("display-none");
                    break;
                case "confirmInsert":
                case "confirmCopy":
                    //複写画面→確認画面(登録),新規登録画面→確認画面(登録)
                    $("#commandBackChange, #commandInsert").removeClass("display-none");
                    break;
                case "confirmDelete":
                    //参照画面→確認画面(削除)
                    $("#commandBack, #commandDelete").removeClass("display-none");
                    break;
            }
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

//region update用の関数（登録・更新処理）

/**
 * updateボタン押下時処理。
 */
function asOnClick_update() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_update() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_update()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_dataForm = false;

    //更新実行
    as_update(aspit.getFormData(dataForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_update() {
    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_update(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdate, #commandDelete").addClass("display-none");
    //データエリアをクリア
    $("#dataArea").empty();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_update"
        , url: URL_UPDATE
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
            as_loadEditable(aspit.getFormData(null, null, null));
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region delete用の関数（削除画面）

/**
 * deleteボタン押下時処理。
 */
function asOnClick_delete() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_delete() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 入力内容を検証する
    //if (!afValidate_delete()) {
    //    return;
    //}
    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    isModified_meisaiForm = false;

    //削除実行
    //TODO: ここで指定するフォームは削除対象データを含むフォームの為、本来は「meisaiForm」等
    as_delete(aspit.getFormData(searchForm, null, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_delete(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_delete"
        , url: URL_DELETE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
