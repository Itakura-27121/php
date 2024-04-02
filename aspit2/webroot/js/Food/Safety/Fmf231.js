/*以下、グローバル変数定義 */
/*global dataForm: false */
/*global URL_DELETE_RECORDS: false */
/*global URL_UPDATE_RECORDS: false */
/*global URL_INSERT_RECORD: false */
/*global URL_GET_TORIHIKISAKI: false */

/**
 * 「取引先連絡先登録/更新」画面用JavaScriptファイル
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
     * DateObj取得
     */
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //仕入先セレクト用
    const shiiresakiCriteriaFactory = function () {
        return {"kigyoCode": 0};
    };
    dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresaki", "#torihikisakiCode", "pkey", "name", shiiresakiCriteriaFactory, "0", false);

    //メーカーセレクト用
    const makerCriteriaFactory = function () {
        return {};
    };
    dfd_maker = aspit.createSelectboxDeferred("maker", "#torihikisakiCode", "pkey", "name", makerCriteriaFactory, "0", false);

    /*--------------------
     * 検索レイヤ表示用
     */
    if ($("tr[data-role]").data("role") === "shiiresaki") {
        aspit.addSearchLayer("shiiresaki", "#idTorihikisakiSearch", 1, "#torihikisakiCode", "pkey", "name", shiiresakiCriteriaFactory);
    } else if ($("tr[data-role]").data("role") === "maker") {
        aspit.addSearchLayer("maker", "#idTorihikisakiSearch", 1, "#torihikisakiCode", "pkey", "name", makerCriteriaFactory);
    }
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
    $(document).on("change", "#torihikisakiCode", (event) => {
        asOnChangeTorihikisaki(event.target);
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

    //セレクトボックス初期化処理
    $("#torihikisakiCode").empty();
    if ($("tr[data-role]").data("role") === "shiiresaki") {
        dfd_shiiresaki()
            .done(function () {
                //登録コマンドが存在する場合、取引先情報のデフォルト値取得。
                if ($("#commandInsertRecords").length) {
                    asOnChangeTorihikisaki($("#torihikisakiCode"));
                }
            })
            .fail(function () {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            })
            .always(aspit.closeLoadingWait);
    } else if ($("tr[data-role]").data("role") === "maker") {
        dfd_maker()
            .done(function () {
                //登録コマンドが存在する場合、取引先情報のデフォルト値取得。
                if ($("#commandInsertRecords").length) {
                    asOnChangeTorihikisaki($("#torihikisakiCode"));
                }
            })
            .fail(function () {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            })
            .always(aspit.closeLoadingWait);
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

/**
 * 取引先情報取得処理。
 *
 * @param vObj 送信対象
 */
function asOnChangeTorihikisaki(vObj) {
    const xData = aspit.getFormData(dataForm, [{"name": "torihikisakiCode", "value": $(vObj).val()}]);
    //処理待ち画像表示
    aspit.openLoadingWait();
    //その他必要があれば準備
    aspit.ajaxJSON({
        name: "asOnChangeTorihikisaki", url: URL_GET_TORIHIKISAKI, data: xData, success: json => { // 正常系処理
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

//endregion

//region deleteRecords用の関数（削除処理）

/**
 * deleteRecordsボタン押下時処理。
 */
function asOnClick_deleteRecords() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    isModified_dataForm = false;

    //削除実行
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
            //fmf230の検索実行
            var fmf230Window = window.opener;
            fmf230Window.$("#actionSearch").trigger("click");

        }, error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: function () { // 共通後処理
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
    if (!aspit.validateStringCode($phoneNumber, "電話番号", 13)) {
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
            //fmf230の検索実行
            var fmf230Window = window.opener;
            fmf230Window.$("#actionSearch").trigger("click");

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
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!afValidate_insertRecord()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_INSERT))) {
        return;
    }
    isModified_dataForm = false;

    //登録実行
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
    if (!aspit.validateNumericCode0($contactCode, "連絡先コード", 4)) {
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
 * 登録実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_insertRecord(vData) {
    console.log(vData);
    //処理待ち画像表示
    aspit.openLoadingWait();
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
            //fmf230の検索実行
            if (json.resultCode === CODE_SUCCESSFUL) {
                // 登録失敗時は入力状況を保持したいため、成功時のみ実行。
                $("#commandInsertRecords").addClass("display-none");
                $("#dataForm").empty().hide();
                const fmf230Window = window.opener;
                fmf230Window.$("#actionSearch").trigger("click");
            }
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

