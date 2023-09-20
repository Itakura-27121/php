/*以下、グローバル変数定義 */
/*global dataForm: false */
/*global requestForm: false */
/*global URL_LOAD_DATA: false */
/*global URL_LOAD_CONFIRM: false */
/*global URL_UPDATE_RECORD: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。

/**
 * 「商品情報登録」画面用JavaScriptファイル
 *
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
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
    /*--------------------
     * 画面固有の中断判定
     * ・Fmf020Controller の index() にてerror画面が表示された場合の対応
     * ・asInitialize -> as_loadData と処理される想定のため、
     *   if (!$("#criteriaTable").length) では判定できない（index.ctpには無いので常時trueとなってしまう）。
     */
    if ($("#resultCode").val() - 0 === CODE_DB_ERROR) {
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
            case "commandOpenWindowFmf021":
                //ポップアップ（コマンドリスト）
                asOnClick_openWindowFmf021();
                break;
            case "commandUpdateRecord":
                //更新（コマンドリスト）
                asOnClick_updateRecord();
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
    $("#dummy_openWindowFmf021").click(function () {
        asOnClick_openWindowFmf021();
    });
    $("#dummy_openWindowFmf022").click(function () {
        asOnClick_openWindowFmf022();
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
        $("#commandLoadConfirm,#commandOpenWindowFmf021,#commandDummy").removeClass("display-none");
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
    } else {
        // 一時保存データ読込画面／入力画面／確認画面 の表示
        as_loadData(aspit.getFormData(requestForm, null, null));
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "商品情報登録"))) {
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

//region index用の関数（サンプル画面）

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
    as_loadData(aspit.getFormData(null, null, null));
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
    //商品情報エリア・コマンドボタンを非表示
    $("#commandLoadConfirm, #commandUpdateRecord").addClass("display-none"); //TODO
    $("#resultContainer").empty().hide();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadData"
        , url: URL_LOAD_DATA
        , data: vData
        , success: as_loadData_success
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
 * as_loadDataの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadData_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadData").val() - 0) {
        case CODE_SUCCESSFUL:
            //商品情報エリアを表示
            $("#resultContainer").show();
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
    $("#commandLoadConfirm, #commandUpdateRecord").addClass("display-none");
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
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
            as_loadData(aspit.getFormData(null, null, null));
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

//region openWindowFmf021用の関数（商品情報変更履歴のポップアップ）

// ポップアップウィンドウ
let windowFmf021;

/**
 * openWindowFmf021ボタン押下時処理。
 */
function asOnClick_openWindowFmf021() {
    if (windowFmf021 != null && !windowFmf021.closed) {
        windowFmf021.close();
    }
    windowFmf021 = aspit.openWindow("", "windowFmf021", 1100, 600);

    openWindowFmf021Form.submit();
}

//endregion

//region openWindowFmf022用の関数（入力不備一覧のポップアップ）

// ポップアップウィンドウ
let windowFmf022;

/**
 * openWindowFmf022ボタン押下時処理。
 */
function asOnClick_openWindowFmf022() {
    if (windowFmf022 != null && !windowFmf022.closed) {
        windowFmf022.close();
    }
    windowFmf022 = aspit.openWindow("", "windowFmf022", 1100, 600);

    openWindowFmf022Form.submit();
}

//endregion
