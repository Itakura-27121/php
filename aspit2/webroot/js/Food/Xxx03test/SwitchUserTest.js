/*以下、グローバル変数定義 */
/*global URL_GET_USER_INFO: false */
/*global URL_GET_RESULT_BY_SWITCH_USER: false */

/**
 * 「ユーザ切り替え処理のテスト用」画面用JavaScriptファイル
 *
 */

/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 */
function afOnloadOnce() {// jshint ignore:line
    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        if (this.id === "actionSwitchUser") {
            asOnClick_actionSwitchUser();
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    //入力値変更
    $(document).on("change", "#requestKigyoCode ,#requestUserId", asGet_userInfo);
}

//切替先ユーザの利用者区分
var logonUserType = "";

/**
 * ユーザ情報取得処理。
 *
 */
function asGet_userInfo() {
    aspit.openLoadingWait();
    var xUserId = $("#requestUserId").val();
    var xKigyoCode = $("#requestKigyoCode").val();
    if (xUserId === "" || xKigyoCode === "") {
        asClearSession();
        $("#resultMessage").text("");
        aspit.closeLoadingWait();
        return true;
    }

    var xMergeData = [
        {"name": "userId", "value": xUserId},
        {"name": "kigyoCode", "value": xKigyoCode}
    ];
    aspit.ajaxJSON({
        name: "asGet_userInfo"
        , url: URL_GET_USER_INFO
        , data: aspit.getFormData(null, xMergeData, null)
        , success: function (json) {
            /**
             * @typedef {object} json
             * @property {string} logonUserId
             * @property {string} logonUserName
             * @property {string} logonUserType
             * @property {string} logonComCode
             * @property {string} logonComName
             * @property {string} logonBrcCode
             * @property {string} logonBrcName
             * @property {string} adminUserId
             * @property {string} adminUserName
             * @property {string} adminUserType
             * @property {string} adminComCode
             * @property {string} adminComName
             * @property {string} adminBrcCode
             * @property {string} adminBrcName
             * @property {string} workUserType
             * @property {string} workComCode
             * @property {string} workComName
             * @property {string} workBrcCode
             * @property {string} workBrcName
             * @property {number} resultCode
             * @property {string} resultMessage
             */
            logonUserType = json.logonUserType;
            if (json.resultCode === CODE_SUCCESSFUL) {
                asShowSession(json);
            } else {
                asClearSession();
            }
            $("#resultMessage").text(json.resultMessage);
        }
        , error: function () { // Ajaxエラー時処理
            $("#resultMessage").text("ユーザ情報取得処理で失敗しました。");
        }
        , complete: aspit.closeLoadingWait
    });
}

/**
 * セッション情報表示処理。
 *
 * @param {Object} json
 */
function asShowSession(json) {
    $("#logonUserId").text(json.logonUserId);
    $("#logonUserName").text(json.logonUserName);
    $("#logonUserType").text(json.logonUserType);
    $("#logonComCode").text(json.logonComCode);
    $("#logonComName").text(json.logonComName);
    $("#logonBrcCode").text(json.logonBrcCode);
    $("#logonBrcName").text(json.logonBrcName);
    $("#adminUserId").text(json.adminUserId);
    $("#adminUserName").text(json.adminUserName);
    $("#adminUserType").text(json.adminUserType);
    $("#adminComCode").text(json.adminComCode);
    $("#adminComName").text(json.adminComName);
    $("#adminBrcCode").text(json.adminBrcCode);
    $("#adminBrcName").text(json.adminBrcName);
    $("#workUserType").text(json.workUserType);
    $("#workComCode").text(json.workComCode);
    $("#workComName").text(json.workComName);
    $("#workBrcCode").text(json.workBrcCode);
    $("#workBrcName").text(json.workBrcName);
}

/**
 * セッション情報初期化処理。
 *
 */
function asClearSession() {
    $("#logonUserId").text("");
    $("#logonUserName").text("");
    $("#logonUserType").text("");
    $("#logonComCode").text("");
    $("#logonComName").text("");
    $("#logonBrcCode").text("");
    $("#logonBrcName").text("");
    $("#adminUserId").text("");
    $("#adminUserName").text("");
    $("#adminUserType").text("");
    $("#adminComCode").text("");
    $("#adminComName").text("");
    $("#adminBrcCode").text("");
    $("#adminBrcName").text("");
    $("#workUserType").text("");
    $("#workComCode").text("");
    $("#workComName").text("");
    $("#workBrcCode").text("");
    $("#workBrcName").text("");
}

/**
 * ユーザ切り替え処理。
 *
 * TOP画面用フォームの要素定義
 * @typedef {Object} gotoPortalTopForm
 */
function asOnClick_actionSwitchUser() {
    aspit.openLoadingWait();
    var xUserId = $("#requestUserId").val();
    var xKigyoCode = $("#requestKigyoCode").val();
    var xMergeData = [
        {"name": "userId", "value": xUserId},
        {"name": "kigyoCode", "value": xKigyoCode},
        {"name": "logonUserType", "value": logonUserType}
    ];
    aspit.ajaxJSON({
        name: "asOnClick_actionSwitchUser"
        , url: URL_GET_RESULT_BY_SWITCH_USER
        , data: aspit.getFormData(null, xMergeData, null)
        , success: function (json) {
            /**
             * @typedef {Object} json
             * @property {boolean} result
             * @property {string} resultMessage
             */
            if (json.result) {
                //TOP画面へ遷移
                gotoPortalTopForm.submit();
            } else {
                aspit.closeLoadingWait();
            }
            $("#resultMessage").text(json.resultMessage);
        }
        , error: function () { // Ajaxエラー時処理
            $("#resultMessage").text("ユーザ切り替え処理で失敗しました。");
            aspit.closeLoadingWait();
        }
    });
}
