/*以下、グローバル変数定義 */
/*global URL_LOAD_PAID_HOLIDAY_ADD_PATTERN_MEISAI: false */
/*global URL_LOAD_LAYER_PAID_HOLIDAY_PATTERN_SETTING: false */
/*global URL_INSERT_UPDATE: false */
/*global URL_DELETE: false */
/*global IS_POPUP: false */
/*global layerForm_loadLayerPaidHolidayPatternSetting: false */


/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} protoCodeFrom
 * @property {Object} protoCodeTo
 * @property {Object} protoCodeList
 * @property {Object} protoCodeMethod
 * @property {Object} pageLimit
 */

/**
 * 「勤怠基本マスタ 有休パターン」画面用JavaScriptファイル
 *
 * @version Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 * @version Rev 23.9.11  V2A9-276 有休管理新機能の追加（s-1106） by 松本
 */
var CODE_ERROR_NOT_USE_AUTO_ADD = 1;

//DateObj
//編集フラグ
var isModified_meisaiForm;
var urlString = "";
if (IS_POPUP) {
    urlString = "?popup=1";
}

/** 画面毎の末尾※例：単価時間設定tmf591→1*/
/** 0:基本設定 */
var KINTAI_PROCESS_BASE_SETTING = "0";
/** 1:単価時間設定 */
var KINTAI_PROCESS_TANKA_SETTING = "1";
/** 2:勤務区分設定 */
var KINTAI_PROCESS_WORK_KUBUN_SETTING = "2";
/** 3:勤怠入力制御 */
var KINTAI_PROCESS_KINTAI_INPUT = "3";
/** 4:ﾀｲﾑﾚｺｰﾀﾞｰ入力制御 */
var KINTAI_PROCESS_TIME_RECORDER = "4";
/** 5:勤怠シフト時間帯 */
var KINTAI_PROCESS_SHIFT_TIME_RANGE = "5";
/** 6:店舗別応援設定 */
var KINTAI_PROCESS_OUEN_TENPO = "6";
/** 7:所定時間所定日数 */
var KINTAI_PROCESS_FIXED_TIME_FIXED_DAY = "7";
/** 8:有休ﾊﾟﾀｰﾝ設定 */
var KINTAI_PROCESS_GAINFUL_PATTERN = "8";

/** 登録モード*/
/** 新規登録*/
var LAYER_MODE_INSERT = "1";
/** 更新*/
var LAYER_MODE_UPDATE = "2";
/** 複写*/
var LAYER_MODE_DUPLICATE = "3";

/** [M_有休管理ﾊﾟﾀｰﾝ設定].企業設定区分 */
/** 共通*/
var KIGYO_SETTING_KUBUN_COMMON = "1";

//セレクトボックス用のDeferredインタフェース

//region 共通定義の上書き関数

/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function afOnloadOnce() { // jshint ignore:line

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandBaseSetting":
                //基本設定（コマンドリスト）
                movePageProcess(KINTAI_PROCESS_BASE_SETTING);
                break;
            case "commandTimeRangeSetting":
                //時間帯設定（コマンドリスト）
                movePageProcess(KINTAI_PROCESS_TANKA_SETTING);
                break;
            case "commandWorkKubunSetting":
                //勤務区分設定（コマンドリスト））
                movePageProcess(KINTAI_PROCESS_WORK_KUBUN_SETTING);
                break;
            case "commandKintaiInputControl":
                //勤怠入力制御（コマンドリスト））
                movePageProcess(KINTAI_PROCESS_KINTAI_INPUT);
                break;
            case "commandTimeRecorderInputControl":
                //ﾀｲﾑﾚｺｰﾀﾞｰ入力制御（コマンドリスト））
                movePageProcess(KINTAI_PROCESS_TIME_RECORDER);
                break;
            case "commandKintaiShiftTimeRangeSetting":
                //勤怠シフト時間帯設定（コマンドリスト））
                movePageProcess(KINTAI_PROCESS_SHIFT_TIME_RANGE);
                break;
            case "commandOuenSettingByTenpo":
                //店舗別応援設定（コマンドリスト））
                movePageProcess(KINTAI_PROCESS_OUEN_TENPO);
                break;
            case "commandFixedTimeFixedDayCount":
                //所定時間所定日数（コマンドリスト））
                movePageProcess(KINTAI_PROCESS_FIXED_TIME_FIXED_DAY);
                break;
            case "commandGainfulPattern":
                //有休ﾊﾟﾀｰﾝ（コマンドリスト））
                movePageProcess(KINTAI_PROCESS_GAINFUL_PATTERN);
                break;
            case "commandInsert":
                //新規登録
                asHideMainMessage();
                //一番上にスクロールさせる
                aspit.scrollTop();

                var xMergeDataInsert = [];
                xMergeDataInsert.push({"name": "patternCode", "value": -1});
                xMergeDataInsert.push({"name": "kigyoSettingKubun", "value": 1});
                xMergeDataInsert.push({"name": "mode", "value": LAYER_MODE_INSERT});

                as_loadLayerPaidHolidayPatternSetting(aspit.getFormData(null, xMergeDataInsert, null));
                break;
            case "duplicate_loadLayerPaidHolidayPatternSetting":
                //複写登録
                asHideMainMessage();
                //一番上にスクロールさせる
                aspit.scrollTop();

                var xPatternCode = $("#patternCode").val();
                var xKigyoSettingKubun = $("#kigyoSettingKubun").val();
                var xMergeDataDuplicate = [];
                xMergeDataDuplicate.push({"name": "patternCode", "value": xPatternCode});
                xMergeDataDuplicate.push({"name": "kigyoSettingKubun", "value": xKigyoSettingKubun});
                xMergeDataDuplicate.push({"name": "mode", "value": LAYER_MODE_DUPLICATE});

                as_loadLayerPaidHolidayPatternSetting(aspit.getFormData(layerForm_loadLayerPaidHolidayPatternSetting, xMergeDataDuplicate, null));
                break;
            case "delete_loadLayerPaidHolidayPatternSetting":
                preDeleteProcess();
                break;
            case "update_loadLayerPaidHolidayPatternSetting":
                preUpdateProcess();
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
     * 明細部イベント割り当て
     */
    $(document).on("click", "span.patternName", function () {
        asHideMainMessage();
        //一番上にスクロールさせる
        aspit.scrollTop();

        var xPatternCode = $(this).parent().parent().find("input.patternCode").val();
        var xKigyoSettingKubun = $(this).parent().parent().find("input.kigyoSettingKubun").val();
        var xMergeData = [];
        xMergeData.push({"name": "patternCode", "value": xPatternCode});
        xMergeData.push({"name": "kigyoSettingKubun", "value": xKigyoSettingKubun});
        xMergeData.push({"name": "mode", "value": LAYER_MODE_UPDATE});

        as_loadLayerPaidHolidayPatternSetting(aspit.getFormData(null, xMergeData, null));
    });

    //[初回付与日区分]変更時
    $(document).on("change", "[name=firstAddDayKubun]", function () {
        changeFirstAddDayKubun();
    });

    //[２回目以降付与日]変更時
    $(document).on("change", "[name=otherAddDayKubun-1]", function () {
        changeOtherAddDayKubun();
    });

    //[企業設定区分]変更時
    $(document).on("change", "[name=kigyoSettingKubun]", function () {
        changeKigyoSettingKubun();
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
 * @version Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asInitialize(vResetFlg) {

    //コマンドボタンの表示制御
    $("#commandBaseSetting").removeClass("display-none");
    $("#commandTimeRangeSetting").removeClass("display-none");
    $("#commandWorkKubunSetting").removeClass("display-none");
    $("#commandKintaiInputControl").removeClass("display-none");
    $("#commandTimeRecorderInputControl").removeClass("display-none");
    $("#commandKintaiShiftTimeRangeSetting").removeClass("display-none");
    $("#commandOuenSettingByTenpo").removeClass("display-none");
    $("#commandFixedTimeFixedDayCount").removeClass("display-none");
    $("#commandGainfulPattern").removeClass("display-none");

    asOnClick_loadPaidHolidayAddPatternMeisai();

}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "勤怠基本マスタ 有休パターン"))) {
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
 * @version Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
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
 * @version Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asShowMainMessage_loadLayerPaidHolidayPatternSetting(vMessage) {
    $("#messageText_loadLayerPaidHolidayPatternSetting").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerPaidHolidayPatternSetting").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asHideMainMessage_loadLayerPaidHolidayPatternSetting() {
    $("#messageText_loadLayerPaidHolidayPatternSetting").empty();
    $("#messageContainer_loadLayerPaidHolidayPatternSetting").addClass("display-none");
}

//endregion

//region loadPaidHolidayAddPatternMeisai用の関数

/**
 * loadPaidHolidayAddPatternMeisaiボタン押下時処理。
 *
 * @version Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function asOnClick_loadPaidHolidayAddPatternMeisai() {
    asHideMainMessage();

    //検索実行
    as_loadPaidHolidayAddPatternMeisai(aspit.getFormData(null, null, null));
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function as_loadPaidHolidayAddPatternMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadPaidHolidayAddPatternMeisai"
        , url: URL_LOAD_PAID_HOLIDAY_ADD_PATTERN_MEISAI
        , data: vData
        , success: as_loadPaidHolidayAddPatternMeisai_success
        , error: as_loadPaidHolidayAddPatternMeisai_error
        , complete: as_loadPaidHolidayAddPatternMeisai_complete
    });
}

/**
 * as_loadPaidHolidayAddPatternMeisaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function as_loadPaidHolidayAddPatternMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadPaidHolidayAddPatternMeisai").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#commandInsert").removeClass("display-none");

            $("#resultContainer").show();
            break;
        case CODE_ERROR_NOT_USE_AUTO_ADD:
            asShowMainMessage("勤怠基本マスタで「年次有給休暇管理」が自動付与しない設定となっています。本画面は利用できません。");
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

/**
 * as_loadPaidHolidayAddPatternMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function as_loadPaidHolidayAddPatternMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadPaidHolidayAddPatternMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function as_loadPaidHolidayAddPatternMeisai_complete(responseText, textStatus, jqXHR) {
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region loadLayerPatternSettingレイヤ表示

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 */
function as_loadLayerPaidHolidayPatternSetting(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerPaidHolidayPatternSetting"
        , url: URL_LOAD_LAYER_PAID_HOLIDAY_PATTERN_SETTING
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            switch ($("#mode_loadLayerPaidHolidayPatternSetting").val()) {
                case LAYER_MODE_INSERT:
                case LAYER_MODE_DUPLICATE:
                    break;
                case LAYER_MODE_UPDATE:
                    $("#duplicate_loadLayerPaidHolidayPatternSetting").removeClass("display-none");
                    if ($("#patternCode").val() !== "-2") {
                        $("#delete_loadLayerPaidHolidayPatternSetting").removeClass("display-none");
                    }
                    break;
            }
            changeFirstAddDayKubun();
            changeOtherAddDayKubun();
            changeKigyoSettingKubun();
            aspit.openLayer(xLayerLevel);
        }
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
 * 登録前処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function preUpdateProcess() {

    // 入力値を検証する
    if (!afValidateUpdate()) {
        return;
    }

    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    var xMergeData = [];
    xMergeData.push({"name": "mode", "value": $("#mode_loadLayerPaidHolidayPatternSetting").val()});
    var xKigyoSettingKubun = $("[name=kigyoSettingKubun]:checked").val();
    if (xKigyoSettingKubun === undefined) {
        xKigyoSettingKubun = $("#kigyoSettingKubun").val();
    }
    xMergeData.push({"name": "kigyoSettingKubun", "value": xKigyoSettingKubun});
    as_updatePaidHolidayPattern(aspit.getFormData(layerForm_loadLayerPaidHolidayPatternSetting, xMergeData, null));
}


/**
 * 更新時入力チェック。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateUpdate() {
    var xMode = $("#mode_loadLayerPaidHolidayPatternSetting").val();

    //TODO 新規登録時・複写時にパターンコードの-2を通さないようにする
    var $patternCode = $("#patternCode");
    var xKigyoSettingKubun = $("[name=kigyoSettingKubun]:checked").val();
    if (xKigyoSettingKubun === undefined || xKigyoSettingKubun === KIGYO_SETTING_KUBUN_COMMON) {
        if ($patternCode.val() !== "-2") {
            if (xMode === LAYER_MODE_INSERT || xMode === LAYER_MODE_DUPLICATE) {
                //パターンコード 数値チェック 2桁
                if (!aspit.validateNumericCode1($patternCode, "パターンコード", 2)) {
                    return false;
                }
                if ($patternCode.val() === "") {
                    alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "パターンコード"));
                    aspit.setFocus($patternCode);
                    return false;
                }
            }

            //パターン名称（禁則チェック・全角文字数チェック(50)）
            var $patternName = $("#patternName");
            if (!aspit.validateMaxLength($patternName, "パターン名", 50, {
                "trim": false,
                "removeQuote": true,
                "removeComma": true
            })) {
                return false;
            }
            if ($patternName.val() === "") {
                alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "パターン名"));
                aspit.setFocus($patternName);
                return false;
            }
        }
    }

    //基準日
    //チェックする必要があるか確認
    var xFirstAddDayKubun = $("[name=firstAddDayKubun]:checked").val();
    var xOtherAddDayKubun1 = $("[name=otherAddDayKubun-1]:checked").val();
    var $firstBaseDateMonth = $("#firstAddDayKubun-baseDateMonth");
    var $firstBaseDateDay = $("#firstAddDayKubun-baseDateDay");
    var $otherBaseDateMonth = $("#otherAddDayKubun-baseDateMonth");
    var $otherBaseDateDay = $("#otherAddDayKubun-baseDateDay");
    var xBaseDateCheckFlag = false;
    var $baseDateCheckTargetMonth = {};
    var $baseDateCheckTargetDay = {};
    switch (xFirstAddDayKubun) {
        case "1":
            if (xOtherAddDayKubun1 === "3") {
                xBaseDateCheckFlag = true;
                $baseDateCheckTargetMonth = $otherBaseDateMonth;
                $baseDateCheckTargetDay = $otherBaseDateDay;
            }
            break;
        case "3":
            xBaseDateCheckFlag = true;
            $baseDateCheckTargetMonth = $firstBaseDateMonth;
            $baseDateCheckTargetDay = $firstBaseDateDay;
            break;
    }

    //チェックする必要がある場合
    if (xBaseDateCheckFlag) {
        var $year = $("#forCheckYear");
        //日付妥当チェック
        if (!aspit.validateDate($year, $baseDateCheckTargetMonth, $baseDateCheckTargetDay, "基準日", true, false)) {
            aspit.setFocus($baseDateCheckTargetMonth);
            return false;
        }
    }

    //付与日
    for (var xIdx = 1; xIdx <= 7; xIdx++) {
        var $addDayCount = $("#addDayCount-" + xIdx);
        var $addDayCountBy48Days = $("#addDayCountBy48Days-" + xIdx);
        var $addDayCountBy73Days = $("#addDayCountBy73Days-" + xIdx);
        var $addDayCountBy121Days = $("#addDayCountBy121Days-" + xIdx);
        var $addDayCountBy169Days = $("#addDayCountBy169Days-" + xIdx);
        var $addDayCountBy217Days = $("#addDayCountBy217Days-" + xIdx);

        if (!aspit.validateNumericCode1($addDayCount, "付与日数", 2)) {
            return false;
        }
        if (!aspit.validateNumericCode1($addDayCountBy48Days, "付与日数", 2)) {
            return false;
        }
        if (!aspit.validateNumericCode1($addDayCountBy73Days, "付与日数", 2)) {
            return false;
        }
        if (!aspit.validateNumericCode1($addDayCountBy121Days, "付与日数", 2)) {
            return false;
        }
        if (!aspit.validateNumericCode1($addDayCountBy169Days, "付与日数", 2)) {
            return false;
        }
        if (!aspit.validateNumericCode1($addDayCountBy217Days, "付与日数", 2)) {
            return false;
        }

        if ($addDayCount.val() === "") {
            alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "付与日数"));
            aspit.setFocus($addDayCount);
            return false;
        }
        if ($addDayCountBy48Days.val() === "") {
            alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "付与日数"));
            aspit.setFocus($addDayCountBy48Days);
            return false;
        }
        if ($addDayCountBy73Days.val() === "") {
            alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "付与日数"));
            aspit.setFocus($addDayCountBy73Days);
            return false;
        }
        if ($addDayCountBy121Days.val() === "") {
            alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "付与日数"));
            aspit.setFocus($addDayCountBy121Days);
            return false;
        }
        if ($addDayCountBy169Days.val() === "") {
            alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "付与日数"));
            aspit.setFocus($addDayCountBy169Days);
            return false;
        }
        if ($addDayCountBy217Days.val() === "") {
            alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "付与日数"));
            aspit.setFocus($addDayCountBy217Days);
            return false;
        }

    }

    //TODO 付与日数_所定労働日数より自動選択 の入力チェック


    return true;
}

/**
 * 登録処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_updatePaidHolidayPattern(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    $("#resultContainer_loadLayerPaidHolidayPatternSetting").empty();
    asHideMainMessage_loadLayerPaidHolidayPatternSetting();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updatePaidHolidayPattern"
        , url: URL_INSERT_UPDATE
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultMessage === "") {
                asOnClick_loadPaidHolidayAddPatternMeisai();
                //レイヤを初期化して表示
                asShowMainMessage_loadLayerPaidHolidayPatternSetting(getAspitMessage(CODE_SUCCESSFUL));
            } else {
                asShowMainMessage_loadLayerPaidHolidayPatternSetting(json.resultMessage);
            }
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage_loadLayerPaidHolidayPatternSetting(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 削除前処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function preDeleteProcess() {
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }

    var xMergeData = [];
    var xPatternCode = $("#patternCode").val();
    var xKigyoSettingKubun = $("#kigyoSettingKubun").val();
    xMergeData.push({"name": "patternCode", "value": xPatternCode});
    xMergeData.push({"name": "kigyoSettingKubun", "value": xKigyoSettingKubun});
    as_deletePaidHolidayPattern(aspit.getFormData(null, xMergeData, null));
}

/**
 * 削除処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_deletePaidHolidayPattern(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    $("#resultContainer_loadLayerPaidHolidayPatternSetting").empty();
    asHideMainMessage_loadLayerPaidHolidayPatternSetting();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deletePaidHolidayPattern"
        , url: URL_DELETE
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultMessage === "") {
                asOnClick_loadPaidHolidayAddPatternMeisai();
                //レイヤを初期化して表示
                asShowMainMessage_loadLayerPaidHolidayPatternSetting(getAspitMessage(CODE_SUCCESSFUL));
            } else {
                asShowMainMessage_loadLayerPaidHolidayPatternSetting(json.resultMessage);
            }
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage_loadLayerPaidHolidayPatternSetting(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * [初回付与日区分]変更時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function changeFirstAddDayKubun() {
    var xOtherAddDayKubun1 = $("#divOtherAddDayKubun-1");
    var xOtherAddDayKubun2 = $("#divOtherAddDayKubun-2");
    var xOtherAddDayKubun3 = $("#divOtherAddDayKubun-3");
    var xBaseDate_Month = $("#firstAddDayKubun-baseDateMonth");
    var xBaseDate_Day = $("#firstAddDayKubun-baseDateDay");

    switch ($("[name=firstAddDayKubun]:checked").val()) {
        case "1":
            xOtherAddDayKubun1.removeClass("display-none");
            xOtherAddDayKubun2.addClass("display-none");
            xOtherAddDayKubun3.addClass("display-none");
            xBaseDate_Month.prop("disabled", true);
            xBaseDate_Day.prop("disabled", true);
            break;
        case "2":
            xOtherAddDayKubun1.addClass("display-none");
            xOtherAddDayKubun2.removeClass("display-none");
            xOtherAddDayKubun3.addClass("display-none");
            xBaseDate_Month.prop("disabled", true);
            xBaseDate_Day.prop("disabled", true);
            break;
        default:
            xOtherAddDayKubun1.addClass("display-none");
            xOtherAddDayKubun2.addClass("display-none");
            xOtherAddDayKubun3.removeClass("display-none");
            xBaseDate_Month.prop("disabled", false);
            xBaseDate_Day.prop("disabled", false);
            break;
    }
}

/**
 * [２回目以降付与日]変更時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function changeOtherAddDayKubun() {
    var xBaseDate_Month = $("#otherAddDayKubun-baseDateMonth");
    var xBaseDate_Day = $("#otherAddDayKubun-baseDateDay");

    switch ($("[name=otherAddDayKubun-1]:checked").val()) {
        case "1":
            xBaseDate_Month.prop("disabled", true);
            xBaseDate_Day.prop("disabled", true);
            break;
        case "2":
            xBaseDate_Month.prop("disabled", true);
            xBaseDate_Day.prop("disabled", true);
            break;
        default:
            xBaseDate_Month.prop("disabled", false);
            xBaseDate_Day.prop("disabled", false);
            break;
    }
}

/**
 * [企業設定区分]変更時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function changeKigyoSettingKubun() {
    var xKigyoSettingKubun = $("[name=kigyoSettingKubun]:checked").val();
    if (xKigyoSettingKubun !== undefined) { //企業設定区分がある場合
        if (xKigyoSettingKubun === "1") {
            $("#patternTitleRow_loadLayerPaidHolidayPatternSetting").removeClass("display-none");
        } else {
            $("#patternTitleRow_loadLayerPaidHolidayPatternSetting").addClass("display-none");
        }
    }
}

//TODO 付与パターン変更時処理（付与日数_入力値での付与 と 付与日数_所定労働日数より自動選択 の出力制御）を行う関数を追加

//endregion

//region 遷移処理

/**
 * 遷移前メッセージ表示処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function movePageProcessMessage() {
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
    }
    return true;
}

/**
 * 遷移処理。
 * @param vMode 0:基本設定
 *               1:単価時間設定
 *               2:勤務区分設定
 *               3:勤怠入力制御
 *               4:ﾀｲﾑﾚｺｰﾀﾞｰ入力制御
 *               5:勤怠シフト時間帯
 *               6:店舗別応援設定
 *               7:所定時間所定日数
 *               8:有休ﾊﾟﾀｰﾝ設定
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function movePageProcess(vMode) {
    if (!movePageProcessMessage()) {
        return false;
    }
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmf59" + vMode.toString() + urlString);
    $movePageForm.submit();
}

//endregion
