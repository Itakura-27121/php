/*以下、グローバル変数定義 */
/*global dataForm: false */
/*global URL_DELETE_RECORDS: false */
/*global URL_UPDATE_RECORDS: false */
/*global URL_INSERT_RECORD: false */
/*global URL_GET_TORIHIKISAKI: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。

/**
 * 「ポップアップ画面」画面用JavaScriptファイル
 *
 * @version  Rev 23.8.13  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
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
            case "commandUpdateRecords":
                //更新（コマンドリスト）
                asOnClick_updateRecords();
                break;
            case "commandDeleteRecords":
                //削除（コマンドリスト）
                asOnClick_deleteRecords();
                break;
            case "commandInsertRecords":
                //登録（コマンドリスト）
                asOnClick_insertRecord();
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


    /*--------------------
     * DateObj取得
     */
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //仕入先セレクト用
    const shiiresakiCriteriaFactory = function () {
        return {"kigyoCode": 0};
    };
    dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresaki", "#shiiresakiCode", "pkey", "name", shiiresakiCriteriaFactory, "0", false);

    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.addSearchLayer("shiiresaki", "#idShiiresakiSearch", 1, "#shiiresakiCode", "pkey", "name", shiiresakiCriteriaFactory);

    /*--------------------
     * データフォームイベント割り当て
     */
    //データフォーム：編集フラグの有効可
    $(document).on("change", "#dataForm input", function () {
        isModified_dataForm = true;
    });

    /*--------------------
     * セレクトボックス変更イベント割り当て
     */
    $(document).on("change", "#shiiresakiCode", (event) => {
        asOnChangeShiiresaki(event.target);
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
    $("#shiiresakiCode").empty();
    dfd_shiiresaki()
        .done(function () {
            //登録コマンドが存在する場合、取引先情報のデフォルト値取得。
            if ($("#commandInsertRecords").length) {
                asOnChangeShiiresaki($("#shiiresakiCode"));
            }
        })
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        })
        .always(aspit.closeLoadingWait);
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "ポップアップ画面"))) {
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

//region deleteRecords用の関数（削除処理）

/**
 * deleteRecordsボタン押下時処理。
 */
function asOnClick_deleteRecords() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_deleteRecords() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 入力内容を検証する
    //if (!afValidate_deleteRecords()) {
    //    return;
    //}
    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    isModified_meisaiForm = false;

    //削除実行
    //TODO: ここで指定するフォームは削除対象データを含むフォームの為、本来は「meisaiForm」等
    as_deleteRecords(aspit.getFormData(dataForm, null, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteRecords(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    $("#commandDeleteRecords").addClass("display-none");
    $("#commandUpdateRecords").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#dataForm").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteRecords", url: URL_DELETE_RECORDS, data: vData, success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
        }, error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: function () { // 共通後処理
            //検索条件入力部非表示化
            // asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region updateRecords用の関数（更新処理）

/**
 * updateRecordsボタン押下時処理。
 */
function asOnClick_updateRecords() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_updateRecords() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateRecords()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_dataForm = false;

    //更新実行
    as_updateRecords(aspit.getFormData(dataForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateRecords() {
    //担当者名必須チェック
    let $tantoshaName = $("#tantoshaName");
    if (!aspit.validateNotEmpty($tantoshaName, "担当者名")) {
        return false;
    }
    //担当者名入力長チェック
    if (!aspit.validateMaxLength($tantoshaName, "担当者名", 50)) {
        return false;
    }
    //所在地郵便番号：全角文字を半角文字に変換
    let $postalCode = $("#postalCode");
    $postalCode.val(aspit.zenkakuToHankaku($postalCode.val()));
    //所在地郵便番号：英数字と一部の記号チェック
    if (!aspit.validateStringCode($postalCode, "郵便番号", 8)) {
        return false;
    }
    //所在地：シングルクォート「'」、ダブルクォート「"」を除去
    let $location = $("#location");
    $location.val(aspit.removeQuote($location.val()));
    //所在地：最大長チェック
    if (!aspit.validateMaxLength($location, "所在地", 50)) {
        return false;
    }
    //所在地：半角カンマチェック
    if ($location.val().indexOf(",") !== -1) {
        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_COMMA, "所在地"));
        aspit.setFocus($location);
        return false;
    }
    //電話番号：全角文字を半角文字に変換
    let $phoneNumber = $("#phoneNumber");
    $phoneNumber.val(aspit.zenkakuToHankaku($phoneNumber.val()));
    //電話番号：英数字と一部の記号チェック
    if (!aspit.validateStringCode($phoneNumber, "電話番号", 12)) {
        return false;
    }
    //担当者メールアドレス必須チェック
    let $mailAddress = $("#mailAddress");
    if (!aspit.validateNotEmpty($mailAddress, "担当者メールアドレス")) {
        return false;
    }
    //担当者メールアドレス入力長チェック
    if (!aspit.validateMailAddress($mailAddress, "担当者メールアドレス", 100)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateRecords(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandDeleteRecords").addClass("display-none");
    $("#commandUpdateRecords").addClass("display-none");
    //データエリアをクリア
    $("#dataForm").empty();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateRecords", url: URL_UPDATE_RECORDS, data: vData, success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);

        }, error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: () => { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region insertRecord用の関数（登録処理）

/**
 * insertRecordボタン押下時処理。
 */
function asOnClick_insertRecord() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_insertRecord() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 入力内容を検証する
    if (!afValidate_insertRecord()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_INSERT))) {
        return;
    }
    isModified_meisaiForm = false;

    //登録実行
    //TODO: aspit.getFormData()の第一引数にはフォームを渡す必要がある
    as_insertRecord(aspit.getFormData(dataForm, null, null));
}

/**
 * 登録対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_insertRecord() {
    //連絡先コード必須チェック
    let $contactCode = $("#contactCode");
    if (!aspit.validateNotEmpty($contactCode, "連絡先コード")) {
        return false;
    }
    //連絡先コード整数チェック
    if (!aspit.validateNumeric($contactCode, "連絡先コード", 4)) {
        return false;
    }
    //担当者名必須チェック
    let $tantoshaName = $("#tantoshaName");
    if (!aspit.validateNotEmpty($tantoshaName, "担当者名")) {
        return false;
    }
    //担当者名入力長チェック
    if (!aspit.validateMaxLength($tantoshaName, "担当者名", 50)) {
        return false;
    }
    //所在地郵便番号：全角文字を半角文字に変換
    let $postalCode = $("#postalCode");
    $postalCode.val(aspit.zenkakuToHankaku($postalCode.val()));
    //所在地郵便番号：英数字と一部の記号チェック
    if (!aspit.validateStringCode($postalCode, "郵便番号", 8)) {
        return false;
    }
    //所在地：シングルクォート「'」、ダブルクォート「"」を除去
    let $location = $("#location");
    $location.val(aspit.removeQuote($location.val()));
    //所在地：最大長チェック
    if (!aspit.validateMaxLength($location, "所在地", 50)) {
        return false;
    }
    //所在地：半角カンマチェック
    if ($location.val().indexOf(",") !== -1) {
        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_COMMA, "所在地"));
        aspit.setFocus($location);
        return false;
    }
    //電話番号：全角文字を半角文字に変換
    let $phoneNumber = $("#phoneNumber");
    $phoneNumber.val(aspit.zenkakuToHankaku($phoneNumber.val()));
    //電話番号：英数字と一部の記号チェック
    if (!aspit.validateStringCode($phoneNumber, "電話番号", 12)) {
        return false;
    }
    //担当者メールアドレス必須チェック
    let $mailAddress = $("#mailAddress");
    if (!aspit.validateNotEmpty($mailAddress, "担当者メールアドレス")) {
        return false;
    }
    //担当者メールアドレス入力長チェック
    if (!aspit.validateMailAddress($mailAddress, "担当者メールアドレス", 100)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisai_loadMeisai() {
    let $obj;
    const detailCount = $("#detailCount").val() - 0;
    let xIdx;
    for (xIdx = 0; xIdx < detailCount; xIdx++) {
        //名称：最大長チェック(最大30桁)
        $obj = $("#name_" + xIdx);
        if (!aspit.validateMaxLength($obj, "名称", 30)) {
            return false;
        }

        //数量：数値チェック(整数8桁・最小値・最大値)
        $obj = $("#amount_" + xIdx);
        if (!aspit.validateNotEmpty($obj, "数量")) {
            return false;
        }
        if (!aspit.validateNumeric($obj, "数量", 8, 0, minAmount, maxAmount)) {
            return false;
        }

        //倍率：数値チェック(整数4桁,小数3桁)
        $obj = $("#rate_" + xIdx);
        if (!aspit.validateNotEmpty($obj, "倍率")) {
            return false;
        }
        if (!aspit.validateNumeric($obj, "倍率", 4, 3)) {
            return false;
        }

        //ファイル名：最大長チェック(最大100桁)
        $obj = $("#fileName_" + xIdx);
        if (!aspit.validateFileName($obj, "ファイル名", 100)) {
            return false;
        }
    }

    //チェックOK
    return true;
}

/**
 * 登録実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_insertRecord(vData) {
    console.log(vData);
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    $("#commandInsertRecords").addClass("display-none");
    //TODO: 必要ならば、明細Divをクリア・非表示
    $("#dataForm").empty().hide();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_insertRecord", url: URL_INSERT_RECORD, data: vData, success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);

        }, error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: () => { // 共通後処理
            //検索条件入力部非表示化
            // asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

/**
 * 取引先情報取得処理。
 *
 * @param vObj 送信対象
 */
function asOnChangeShiiresaki(vObj) {
    const xData = aspit.getFormData(dataForm, [{"name": "shiiresakiCode", "value": $(vObj).val()}]);
    //処理待ち画像表示
    aspit.openLoadingWait();
    //その他必要があれば準備
    aspit.ajaxJSON({
        name: "asOnChangeShiiresaki", url: URL_GET_TORIHIKISAKI, data: xData, success: json => { // 正常系処理
            console.log(json.torihikisakiData["所在地郵便番号"]);
            $("[name='postalCode']").val(json.torihikisakiData["所在地郵便番号"]);
            $("[name='location']").val(json.torihikisakiData["所在地1"]);
            $("[name='phoneNumber']").val(json.torihikisakiData["電話番号"]);

        }, error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: () => { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}
