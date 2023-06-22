/*以下、グローバル変数定義 */
/*global dataForm: false */
/*global URL_UPDATE_RECORD: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。

/**
 * 「商品情報基本マスタ」画面用JavaScriptファイル
 *
 * @version  Rev 23.5.23  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 弓山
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
            case "select_all":
                //全選択
                //asOnClickSelectAllAlertKubun(true);
                asOnClickCheckboxOn();
                break;
            case "all_release":
                //全解除
                asOnClickCheckboxOff();
                break;
            case "criteriaTabAllProductInformation":
            case "criteriaTabMakerRegistrationProductInformation":
            case "criteriaTabSupplierRegisteredProductInformation":
            case "criteriaTabCompanyRegisteredProductInformation":
                //タブの切替（抽出条件コンテンツ）
                asOnClickTab(this);
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    //$([individual_setting_2]).on(, true);
    //$('[name="individual_setting_2"]').on(true);

    //$("#criteriaTabContentMakerRegistrationProductInformation input[name='individualSettingMakerRegistrationProductInformation']").change(onChangeIndividualSettingsMakerRegistrationProductInformation);
    //$("#criteriaTabContentSupplierRegisteredProductInformation input[name='individualSettingSupplierRegisteredProductInformation']").change(onChangeIndividualSettingsSupplierRegisteredProductInformation);
    //$("#criteriaTabContentCompanyRegisteredProductInformation input[name='individualSettingCompanyRegisteredProductInformation']").change(onChangeIndividualSettingsCompanyRegisteredProductInformation);
    $("#criteriaTabContentMakerRegistrationProductInformation input[name='individualSettingMakerRegistrationProductInformation']")
        .change(function(){onChangeIndividualSettings("MakerRegistrationProductInformation");});
    $("#criteriaTabContentSupplierRegisteredProductInformation input[name='individualSettingSupplierRegisteredProductInformation']")
        .change(function(){onChangeIndividualSettings("SupplierRegisteredProductInformation");});
    $("#criteriaTabContentCompanyRegisteredProductInformation input[name='individualSettingCompanyRegisteredProductInformation']")
        .change(function(){onChangeIndividualSettings("CompanyRegisteredProductInformation");});

    /*--------------------
     * TODO: 動作確認のためのダミーボタン用・後で消してください
     */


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
    //onChangeIndividualSettingsMakerRegistrationProductInformation();
    //onChangeIndividualSettingsSupplierRegisteredProductInformation();
    //onChangeIndividualSettingsCompanyRegisteredProductInformation();
    onChangeIndividualSettings("MakerRegistrationProductInformation");
    onChangeIndividualSettings("SupplierRegisteredProductInformation");
    onChangeIndividualSettings("CompanyRegisteredProductInformation");

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandUpdateRecord").removeClass("display-none");
    }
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "商品情報基本マスタ"))) {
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

/**
 * タブ切替処理。
 *
 * @param {object} vObj 押下されたタブのオブジェクト
 * @version {History}
 */
function asOnClickTab(vObj) {
    var $criteriaArea = $("#criteriaArea");
    $criteriaArea.find(".criteria-tab-content").addClass("display-none");
    $criteriaArea.find(".criteria-tab-item-on").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $(vObj).addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
    switch (vObj.id) {
        case "criteriaTabAllProductInformation":
            $("#criteriaTabContentAllProductInformation").removeClass("display-none");
            break;
        case "criteriaTabMakerRegistrationProductInformation":
            $("#criteriaTabContentMakerRegistrationProductInformation").removeClass("display-none");
            break;
        case "criteriaTabSupplierRegisteredProductInformation":
            $("#criteriaTabContentSupplierRegisteredProductInformation").removeClass("display-none");
            break;
        case "criteriaTabCompanyRegisteredProductInformation":
            $("#criteriaTabContentCompanyRegisteredProductInformation").removeClass("display-none");
            break;
    }
}

function asOnClickCheckboxOn() {
    // 全てのチェックボックスにチェックを入れる　全選択
    $("#criteriaTable").find("input[type=checkbox]").prop("checked", true).change();
}

function asOnClickCheckboxOff() {
    // 全てのチェックボックスにチェックを入れる
    $("#criteriaTable").find("input[type=checkbox]").prop("checked", false).change();
}

/**
 * 「メーカー登録商品情報」タブの「個別設定」変更時処理
 */
//function onChangeIndividualSettingsMakerRegistrationProductInformation() {
//    const val = $("#criteriaTabContentMakerRegistrationProductInformation input[name='individualSettingMakerRegistrationProductInformation']:checked").val();
//    aspit.log("動作確認＝" + val);
//    if (val === "1") {
//        $("#criteriaTabContentMakerRegistrationProductInformation .individual-setting").prop("disabled", false);
//    } else {
//        $("#criteriaTabContentMakerRegistrationProductInformation .individual-setting").prop("disabled", true);
//    }
//}

//function onChangeIndividualSettingsSupplierRegisteredProductInformation() {
//    const val = $("#criteriaTabContentSupplierRegisteredProductInformation input[name='individualSettingSupplierRegisteredProductInformation']:checked").val();
//    aspit.log("動作確認＝" + val);
//    if (val === "1") {
//        $("#criteriaTabContentSupplierRegisteredProductInformation .individual-setting").prop("disabled", false);
//    } else {
//        $("#criteriaTabContentSupplierRegisteredProductInformation .individual-setting").prop("disabled", true);
//    }
//}

//function onChangeIndividualSettingsCompanyRegisteredProductInformation() {
//    const val = $("#criteriaTabContentCompanyRegisteredProductInformation input[name='individualSettingCompanyRegisteredProductInformation']:checked").val();
//    aspit.log("動作確認＝" + val);
//    if (val === "1") {
//        $("#criteriaTabContentCompanyRegisteredProductInformation .individual-setting").prop("disabled", false);
//    } else {
//        $("#criteriaTabContentCompanyRegisteredProductInformation .individual-setting").prop("disabled", true);
//    }
//}

function onChangeIndividualSettings(vStr) {
    aspit.log("動作確認＝" + vStr);
    const tabName = "#criteriaTabContent" + vStr;
    aspit.log("動作確認＝" + tabName);
    const Name = " input[name='individualSetting" + vStr + "']:checked";
    aspit.log("動作確認＝" + Name);
    //const val = $("#criteriaTabContentCompanyRegisteredProductInformation input[name='individualSettingCompanyRegisteredProductInformation']:checked").val();
    const val = $("" + tabName + Name + "").val();
    aspit.log("動作確認＝" + val);
    if (val === "1") {
        //$("#criteriaTabContentCompanyRegisteredProductInformation .individual-setting").prop("disabled", false);
        $(tabName +　" .individual-setting").prop("disabled", false);
    } else {
        //$("#criteriaTabContentCompanyRegisteredProductInformation .individual-setting").prop("disabled", true);
        $(tabName +　" .individual-setting").prop("disabled", true);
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
