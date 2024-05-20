
/**
 * 「商品情報基本マスタ」画面用JavaScriptファイル
 *
 * @version  Rev 23.5.23  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 弓山
 * @version  Rev 24.5.20  V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11479) by 阿部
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
//ユーザータイプ定数
//利用者区分(メーカー)
const USER_TYPE_MAKER = "6";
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
            case "criteriaTabAllShohinInfo":
            case "criteriaTabMakerRegistrationShohinInfo":
            case "criteriaTabSupplierRegisteredShohinInfo":
            case "criteriaTabCompanyRegisteredShohinInfo":
                //タブの切替（抽出条件コンテンツ）
                asOnClickTab(this);
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    $("#criteriaTabContentMakerRegistrationShohinInfo input[name='individualSettingMakerRegistrationShohinInfo']")
        .change(function(){onChangeIndividualSettings("MakerRegistrationShohinInfo");});
    $("#criteriaTabContentSupplierRegisteredShohinInfo input[name='individualSettingSupplierRegisteredShohinInfo']")
        .change(function(){onChangeIndividualSettings("SupplierRegisteredShohinInfo");});
    $("#criteriaTabContentCompanyRegisteredShohinInfo input[name='individualSettingCompanyRegisteredShohinInfo']")
        .change(function(){onChangeIndividualSettings("CompanyRegisteredShohinInfo");});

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

    /*--------------------
     * 外部サービスの利用
     */
    //fullstar
    fs.clear();fs.show("48452144-e98c-4903-af9c-43ec1ca8c41a", "ユーザーのUUID", { company_name: "ユーザーの会社名", user_name: "ユーザーの氏名", user_email: "ユーザーのEmail", plan_name: "ユーザーのプラン名", tags: "" });fs.tracking();fs.survey();fs.guide();fs.checklist();fs.tooltip();
    //チャットBOT
    (function (c, n, s) {
        if (c[n] === void 0) {
            c["ULObject"] = n;
            c[n] = c[n] || function () {
                (c[n].q = c[n].q || []).push(arguments);
            };
            c[n].l = 1 * new Date();
            var e = document.createElement("script");
            e.async = 1;
            e.src = s + "/chatbot.js";
            var t = document.getElementsByTagName("script")[0];
            t.parentNode.insertBefore(e, t);
        }
    })(window, "ul_widget", "https://support-widget.userlocal.jp");
    ul_widget("init", {"id": "8b8f9609164a451eb206", "lg_id": ""});
    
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
    onChangeIndividualSettings("MakerRegistrationShohinInfo");
    onChangeIndividualSettings("SupplierRegisteredShohinInfo");
    onChangeIndividualSettings("CompanyRegisteredShohinInfo");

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

//region index用の関数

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
    const $criteriaArea = $("#criteriaArea");
    $criteriaArea.find(".criteria-tab-content").addClass("display-none");
    $criteriaArea.find(".criteria-tab-item-on").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $(vObj).addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
    switch (vObj.id) {
        case "criteriaTabAllShohinInfo":
            $("#criteriaTabContentAllShohinInfo").removeClass("display-none");
            break;
        case "criteriaTabMakerRegistrationShohinInfo":
            $("#criteriaTabContentMakerRegistrationShohinInfo").removeClass("display-none");
            break;
        case "criteriaTabSupplierRegisteredShohinInfo":
            $("#criteriaTabContentSupplierRegisteredShohinInfo").removeClass("display-none");
            break;
        case "criteriaTabCompanyRegisteredShohinInfo":
            $("#criteriaTabContentCompanyRegisteredShohinInfo").removeClass("display-none");
            break;
    }
}

function asOnClickCheckboxOn() {
    // 全てのチェックボックスにチェックを入れる　全選択
    $("#criteriaTable").find("input[type=checkbox]").prop("checked", true);
}

function asOnClickCheckboxOff() {
    // 全てのチェックボックスにチェックを入れる
    $("#criteriaTable").find("input[type=checkbox]").prop("checked", false);
}

/**
 * 「登録商品情報」タブの「個別設定」変更時処理
 */

function onChangeIndividualSettings(vStr) {
    const tabName = "#criteriaTabContent" + vStr;
    const Name = " input[name='individualSetting" + vStr + "']:checked";
    const val = $("" + tabName + Name + "").val();
    if (val === "1") {
        $(tabName +　" .individual-setting").prop("disabled", false);
    } else {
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
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateRecord()) {
        return;
    }

    if ($("#hidWorkUserType").val() !== USER_TYPE_MAKER && $("#notificationMailAddress").val() === "") {
        //通知先メールアドレスが未入力の場合は確認メッセージの内容を変更する
        if (!confirm("通知先メールアドレスが入力されていないため、メールでの通知は行われませんがよろしいですか？")) {
            return;
        }
    } else {
        //通常確認メッセージ
        if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
            return;
        }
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

    if ($("#hidWorkUserType").val() !== USER_TYPE_MAKER) {
        //・「通知先メールアドレス」の妥当性チェック
        const $mailAddress = $("#notificationMailAddress");
        if (!aspit.isValidMailAddress($mailAddress.val())) {
            aspit.setFocus($mailAddress);
            alert("通知先メールアドレスが不正です。もう一度確認して下さい。");
            return false;
        }
    }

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
