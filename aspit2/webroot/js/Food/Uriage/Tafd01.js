/*以下、グローバル変数定義 */
/*global dataForm: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。

/**
 * 「販売チャネル別利益管理　販売チャネル設定」画面用JavaScriptファイル
 *
 * @version  Rev 22.8.26  No.293 販売チャネル別利益管理機能の作成について（s-1135） 新規作成 by 白水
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
    if (!$("#saleChanelSettingTable").length) {
        //TODO: エラー画面で必要な処理がある場合ここに実装が必要です。
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandGotoTafd00":
                //画面遷移（コマンドリスト）
                asOnClick_gotoTafd00();
                break;

            case "commandAddRow":
                //行追加処理（要求部その他）
                asOnClickCommandAddRow();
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
    $("#dummy_gotoTafd00").click(function () {
        asOnClick_gotoTafd00();
    });
    $("#dummy_gotoTafd02").click(function () {
        asOnClick_gotoTafd02();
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
        $("#commandGotoTafd00,#commandGotoTafd02,#commandUpdate").removeClass("display-none");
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "販売チャネル別利益管理　販売チャネル設定"))) {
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

/**
 * 行追加ボタン押下時処理(メイン画面用)
 *
 * @version Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
function asOnClickCommandAddRow() {
    asHideMainMessage();
    //行追加処理
    var $saleChanelSettingTable = $("#saleChanelSettingTable");
    var $tr = $("#saleChanelSettingSubTable").find("tbody").find("tr").clone();
    var $addCount = $saleChanelSettingTable.find(".sub-saleChanelCode").length;

    //行追加するtrのname、idにindexを付与
    $tr.find(".sub-saleChanelCode").attr({
        "name": "addSaleChanelCode_" + $addCount,
        "id": "addSaleChanelCode_" + $addCount,
        "class": "text-width-saleChanel-code"
    });
    $tr.find(".sub-saleChanelName").attr({
        "name": "addSaleChanelName_" + $addCount,
        "id": "addSaleChanelName_" + $addCount,
        "class": "text-width-saleChanelName"
    });
    $tr.find(".sub-provisionalSalesCommissionRate").attr({
        "name": " addProvisionalSalesCommissionRate_" + $addCount,
        "id": "addProvisionalSalesCommissionRate_" + $addCount,
        "class": "text-width-rate",
        "value": "0.00"
    });
    $tr.find(".sub-deleteCheckbox").attr({
        "name": "addDeleteCheckbox_" + $addCount,
        "id": "addDeleteCheckbox_" + $addCount
    });
    $saleChanelSettingTable.find("tbody").append($tr);
}


//----- 以下、画面固有関数

//region index用の関数（販売チャネル別利益管理　販売チャネル設定）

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

//region gotoTafd00用の関数（Tafd00への画面遷移）

/**
 * gotoTafd00ボタン押下時処理。
 */
function asOnClick_gotoTafd00() {
    if (afConfirmForPageClosing()) {
        gotoTafd00Form.submit();
    }
}

//endregion

//region gotoTafd02用の関数（Tafd02への画面遷移）

/**
 * gotoTafd02ボタン押下時処理。
 */
function asOnClick_gotoTafd02() {
    if (afConfirmForPageClosing()) {
        gotoTafd02Form.submit();
    }
}

//endregion
