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
 * @version Rev 24.1.26  V2A9-276 有休管理新機能の追加（s-1106） by 松本
 */
const CODE_ERROR_NOT_USE_AUTO_ADD = 1;

//DateObj
//編集フラグ
let isModified_meisaiForm;
let urlString = "";
if (IS_POPUP) {
    urlString = "?popup=1";
}

/** 画面毎の末尾※例：単価時間設定tmf591→1*/
/** 0:基本設定 */
const KINTAI_PROCESS_BASE_SETTING = "0";
/** 1:単価時間設定 */
const KINTAI_PROCESS_TANKA_SETTING = "1";
/** 2:勤務区分設定 */
const KINTAI_PROCESS_WORK_KUBUN_SETTING = "2";
/** 3:勤怠入力制御 */
const KINTAI_PROCESS_KINTAI_INPUT = "3";
/** 4:ﾀｲﾑﾚｺｰﾀﾞｰ入力制御 */
const KINTAI_PROCESS_TIME_RECORDER = "4";
/** 5:勤怠シフト時間帯 */
const KINTAI_PROCESS_SHIFT_TIME_RANGE = "5";
/** 6:店舗別応援設定 */
const KINTAI_PROCESS_OUEN_TENPO = "6";
/** 7:所定時間所定日数 */
const KINTAI_PROCESS_FIXED_TIME_FIXED_DAY = "7";
/** 8:有休ﾊﾟﾀｰﾝ設定 */
const KINTAI_PROCESS_GAINFUL_PATTERN = "8";

/** 登録モード*/
/** 新規登録*/
const LAYER_MODE_INSERT = "1";
/** 更新*/
const LAYER_MODE_UPDATE = "2";
/** 複写*/
const LAYER_MODE_DUPLICATE = "3";

/** [M_有休管理ﾊﾟﾀｰﾝ設定].企業設定区分 */
/** 共通*/
const KIGYO_SETTING_KUBUN_COMMON = "1";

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

                const xMergeDataInsert = [];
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

                const xPatternCode = $("#patternCode").val();
                const xKigyoSettingKubun = $("#kigyoSettingKubun").val();
                const xMergeDataDuplicate = [];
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

        const xPatternCode = $(this).parent().parent().find("input.patternCode").val();
        const xKigyoSettingKubun = $(this).parent().parent().find("input.kigyoSettingKubun").val();
        const xMergeData = [];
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

    //[付与パターン]変更時
    $(document).on("change", "[name=addPattern]", function () {
        changeAddPattern();
    });

    //[所定日数From]変更時
    $(document).on("change", "[name=workDaysFrom-range1]", function () {
        asChangeWorkDaysFrom(1);
    });
    $(document).on("change", "[name=workDaysFrom-range2]", function () {
        asChangeWorkDaysFrom(2);
    });
    $(document).on("change", "[name=workDaysFrom-range3]", function () {
        asChangeWorkDaysFrom(3);
    });
    $(document).on("change", "[name=workDaysFrom-range4]", function () {
        asChangeWorkDaysFrom(4);
    });
    $(document).on("change", "[name=workDaysFrom-range5]", function () {
        asChangeWorkDaysFrom(5);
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
    const xLayerLevel = 1;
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
            changeAddPattern();
            for (let xRangeNum = 1; xRangeNum <= 5; xRangeNum++) {
                asChangeWorkDaysFrom(xRangeNum);
            }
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

    let xUpdateConfirmMessage;
    if ($("[name=addPattern]:checked").val() === "1" && afExistEmptyWorkDaysFrom()) {
        xUpdateConfirmMessage = "所定労働日数が未入力の場合は登録されませんがよろしいですか？";
    } else {
        xUpdateConfirmMessage = getAspitMessage(CODE_CONFIRM_UPDATE);
    }
    if (!confirm(xUpdateConfirmMessage)) {
        return;
    }
    const xMergeData = [];
    xMergeData.push({"name": "mode", "value": $("#mode_loadLayerPaidHolidayPatternSetting").val()});
    let xKigyoSettingKubun = $("[name=kigyoSettingKubun]:checked").val();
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
    const xMode = $("#mode_loadLayerPaidHolidayPatternSetting").val();

    const $patternCode = $("#patternCode");
    const xKigyoSettingKubun = $("[name=kigyoSettingKubun]:checked").val();
    if (xKigyoSettingKubun === undefined || xKigyoSettingKubun === KIGYO_SETTING_KUBUN_COMMON) {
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
        const $patternName = $("#patternName");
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

    //基準日
    //チェックする必要があるか確認
    const xFirstAddDayKubun = $("[name=firstAddDayKubun]:checked").val();
    const xOtherAddDayKubun1 = $("[name=otherAddDayKubun-1]:checked").val();
    const $firstBaseDateMonth = $("#firstAddDayKubun-baseDateMonth");
    const $firstBaseDateDay = $("#firstAddDayKubun-baseDateDay");
    const $otherBaseDateMonth = $("#otherAddDayKubun-baseDateMonth");
    const $otherBaseDateDay = $("#otherAddDayKubun-baseDateDay");
    let xBaseDateCheckFlag = false;
    let $baseDateCheckTargetMonth = {};
    let $baseDateCheckTargetDay = {};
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
        const $year = $("#forCheckYear");
        //日付妥当チェック
        if (!aspit.validateDate($year, $baseDateCheckTargetMonth, $baseDateCheckTargetDay, "基準日", true, false)) {
            aspit.setFocus($baseDateCheckTargetMonth);
            return false;
        }
    }

    //所定労働日数From
    const xAddPattern = $("[name=addPattern]:checked").val();
    if (xAddPattern === "1") {
        for (let xRangeNum = 1; xRangeNum <= 4; xRangeNum++) {
            const $workDaysFrom = $(`#workDaysFrom-range${xRangeNum}`);
            const $workDaysFromNextRange = $(`#workDaysFrom-range${xRangeNum + 1}`);
            if ($workDaysFrom.val() === "" && $workDaysFromNextRange.val() !== "") {
                alert("所定労働日数を詰めて設定してください。");
                aspit.setFocus($workDaysFrom);
                return false;
            }
            if (xRangeNum === 1) {
                if (!aspit.validateNotEmpty($workDaysFrom, "所定労働日数")) {
                    return false;
                }
            }
            if ($workDaysFromNextRange.val() !== "" && $workDaysFrom.val() - 0 >= $workDaysFromNextRange.val() - 0) {
                alert("所定労働日数を左から昇順に入力してください。");
                aspit.setFocus($workDaysFromNextRange);
                return false;
            }
        }
    }

    //付与日
    if (xAddPattern === "0") {
        //入力値での付与の方をチェックする場合
        for (let xIdx = 1; xIdx <= 7; xIdx++) {
            const $addDayCount = $(`#addDayCount-${xIdx}`);

            if (!aspit.validateNumericCode1($addDayCount, "付与日数", 2)) {
                return false;
            }

            if ($addDayCount.val() === "") {
                alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "付与日数"));
                aspit.setFocus($addDayCount);
                return false;
            }

        }

    } else {
        //所定労働日数より自動選択の方をチェックする場合
        for (let xRangeNum = 1; xRangeNum <= 5; xRangeNum++) {
            const $workDaysFrom = $(`#workDaysFrom-range${xRangeNum}`);
            for (let xIdx = 1; xIdx <= 7; xIdx++) {
                const $addDayCount = $(`#addDayCount-range${xRangeNum}-${xIdx}`);
                if (!aspit.validateNumericCode1($addDayCount, "付与日数", 2)) {
                    return false;
                }
                if ($addDayCount.val() === "" && $workDaysFrom.val() !== "") {
                    alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "付与日数"));
                    aspit.setFocus($addDayCount);
                    return false;
                }
            }
        }
    }


    return true;
}

/**
 * 所定労働日数Fromが未入力 かつ 付与日数がひとつでも入力済 である範囲が存在するか。
 *
 * @return bool 存在する場合True
 */
function afExistEmptyWorkDaysFrom() {
    for (let xRangeNum = 1; xRangeNum <= 5; xRangeNum++) {
        const $workDaysFrom = $(`#workDaysFrom-range${xRangeNum}`);
        for (let xIdx = 1; xIdx <= 7; xIdx++) {
            const $addDayCount = $(`#addDayCount-range${xRangeNum}-${xIdx}`);
            if ($workDaysFrom.val() === "" && $addDayCount.val() !== "") {
                return true;
            }
        }
    }
    return false;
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

    const xMergeData = [];
    const xPatternCode = $("#patternCode").val();
    const xKigyoSettingKubun = $("#kigyoSettingKubun").val();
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
    const xOtherAddDayKubun1 = $("#divOtherAddDayKubun-1");
    const xOtherAddDayKubun2 = $("#divOtherAddDayKubun-2");
    const xOtherAddDayKubun3 = $("#divOtherAddDayKubun-3");
    const xBaseDate_Month = $("#firstAddDayKubun-baseDateMonth");
    const xBaseDate_Day = $("#firstAddDayKubun-baseDateDay");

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
    const xBaseDate_Month = $("#otherAddDayKubun-baseDateMonth");
    const xBaseDate_Day = $("#otherAddDayKubun-baseDateDay");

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
    const xKigyoSettingKubun = $("[name=kigyoSettingKubun]:checked").val();
    if (xKigyoSettingKubun !== undefined) { //企業設定区分がある場合
        if (xKigyoSettingKubun === "1") {
            $("#patternTitleRow_loadLayerPaidHolidayPatternSetting").removeClass("display-none");
        } else {
            $("#patternTitleRow_loadLayerPaidHolidayPatternSetting").addClass("display-none");
        }
    }
}

/**
 * [付与パターン]変更時処理。
 *
 */
function changeAddPattern() {
    const xAddPattern = $("[name=addPattern]:checked").val();
    if (xAddPattern === "0") {
        for (let xIdx = 1; xIdx <= 7; xIdx++) {
            $(`#addDayCount-${xIdx}`).prop("disabled", false);
            for (let xRangeNum = 1; xRangeNum <= 5; xRangeNum++) {
                $(`#workDaysFrom-range${xRangeNum}`).prop("disabled", true);
                $(`#addDayCount-range${xRangeNum}-${xIdx}`).prop("disabled", true);
            }
        }
    } else {
        for (let xIdx = 1; xIdx <= 7; xIdx++) {
            $(`#addDayCount-${xIdx}`).prop("disabled", true);
            for (let xRangeNum = 1; xRangeNum <= 5; xRangeNum++) {
                $(`#workDaysFrom-range${xRangeNum}`).prop("disabled", false);
                $(`#addDayCount-range${xRangeNum}-${xIdx}`).prop("disabled", false);
            }
        }
    }
}

/**
 * [所定労働日数From]変更時処理。
 *
 * @param vRangeNum 所定労働日数範囲の番号
 */
function asChangeWorkDaysFrom(vRangeNum) {
    const $workDaysFrom = $(`#workDaysFrom-range${vRangeNum}`);
    const $workDaysTo = $(`#workDaysTo-range${vRangeNum - 1}`);
    //入力チェック
    if (!aspit.validateNumericCode0($workDaysFrom, "所定労働日数", 3)) {
        $workDaysFrom.val("");
        $workDaysTo.text("");
        return false;
    }
    //ひとつ前の範囲の所定労働日数Toの表示値を変更
    if (vRangeNum !== 1) {
        if ($workDaysFrom.val() === "") {
            $workDaysTo.text("");
        } else {
            $workDaysTo.text(`${$workDaysFrom.val() - 1}日`);
        }
    }
}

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
    const $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmf59" + vMode.toString() + urlString);
    $movePageForm.submit();
}

//endregion
