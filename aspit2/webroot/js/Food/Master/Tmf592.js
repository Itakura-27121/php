/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_WORK_KUBUN_SETTING: false */
/*global URL_UPDATE: false */
/*global IS_POPUP: false */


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
 * 「勤怠基本マスタ 勤務区分設定」画面用JavaScriptファイル
 *
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） by 力久
 */

//DateObj
//編集フラグ
var isModified_meisaiForm;

var urlString = "";
if (IS_POPUP) {
    urlString =  "?popup=1";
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
//セレクトボックス用のDeferredインタフェース

//region 共通定義の上書き関数

/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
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
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "commandUpdate":
                asOnClickUpdateData();
                break;
            case "toIsanPersonalCostButton":
                //違算人件費へ
                onclickToIsanPersonalCost();
                break;

        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });


    //分類変更時
    $(document).on("change", ".bunrui", function () {
        var xLine = $(this).parent().parent().find("input.line-number").val();
        asChangeBunruiLine(xLine);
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
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法

    /*--------------------
     * 明細部イベント割り当て
     */

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input, #meisaiForm select", function () {
        isModified_meisaiForm = true;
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
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    //表示制御
    asToggleSearchBlock(true);
    asChangeProtoCodeMethod();

    if (!vResetFlg) {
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
    }

    asOnClick_loadWorkKubunSetting();
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "勤怠基本マスタ 勤務区分設定"))) {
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
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数

/**
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock(vFlg) {
    if (aspit.isSmartphone()) {
        $("#criteriaArea, #requestAdditionContainer").toggle(vFlg);
        $("#commandToggleCriteria").toggleClass("display-none", vFlg);
        if (vFlg) {
            aspit.scrollTop();
        }
    } else {
        aspit.toggleSearchBlock(vFlg);
    }
}

/**
 * コード・指定方法の変更時処理。
 *
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asChangeProtoCodeMethod() {
    var $protoCodeRangeArea = $("#protoCodeRangeArea");
    var $protoCodeListArea = $("#protoCodeListArea");
    switch ($(searchForm.protoCodeMethod).filter(":checked").val()) {
        case "1":
        case "3":
            //値指定 or 前方一致
            $(searchForm.protoCodeFrom).prop("disabled", false);
            $(searchForm.protoCodeTo).prop("disabled", true);
            $(searchForm.protoCodeList).prop("disabled", true);
            $protoCodeListArea.hide();
            $protoCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.protoCodeFrom).prop("disabled", true);
            $(searchForm.protoCodeTo).prop("disabled", true);
            $(searchForm.protoCodeList).prop("disabled", false);
            $protoCodeRangeArea.hide();
            $protoCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.protoCodeFrom).prop("disabled", false);
            $(searchForm.protoCodeTo).prop("disabled", false);
            $(searchForm.protoCodeList).prop("disabled", true);
            $protoCodeListArea.hide();
            $protoCodeRangeArea.show();
            break;
    }
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

//endregion

//region loadWorkKubunSetting用の関数

/**
 * loadWorkKubunSettingボタン押下時処理。
 *
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnClick_loadWorkKubunSetting() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadWorkKubunSetting()) {
        return;
    }
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());

    //検索実行
    as_loadWorkKubunSetting(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidate_loadWorkKubunSetting() {
    //コード：コードチェック(最大8桁)・大小比較チェック
    var protoCodeMethod = $(searchForm.protoCodeMethod).filter(":checked").val();
    var $protoCodeFrom = $(searchForm.protoCodeFrom);
    var $protoCodeTo = $(searchForm.protoCodeTo);
    var $protoCodeList = $(searchForm.protoCodeList);
    switch (protoCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($protoCodeFrom, "コード", 8)) {
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.validateNumericCode1($protoCodeFrom, "コード", 8)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($protoCodeFrom, "コード(開始)", 8)) {
                return false;
            }
            if (!aspit.validateNumericCode1($protoCodeTo, "コード(終了)", 8)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($protoCodeFrom, $protoCodeTo, "コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            var protoCodeList = aspit.zenkakuToHankaku($protoCodeList.val());
            var xArray = protoCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $protoCodeList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (var xIdx = 0; xIdx < xArray.length; xIdx++) {
                var xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "コード"));
                        aspit.setFocus($protoCodeList);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, name, 1));
                        aspit.setFocus($protoCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 8)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "半角8文字"));
                        aspit.setFocus($protoCodeList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 200) {
                alert("200件まで指定可能です");
                aspit.setFocus($protoCodeList);
                return false;
            }
            $protoCodeList.val(xArray.join("\n"));
            break;
    }
    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadWorkKubunSetting(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadWorkKubunSetting"
        , url: URL_LOAD_WORK_KUBUN_SETTING
        , data: vData
        , success: as_loadWorkKubunSetting_success
        , error: as_loadWorkKubunSetting_error
        , complete: as_loadWorkKubunSetting_complete
    });
}

/**
 * as_loadWorkKubunSettingの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadWorkKubunSetting_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadWorkKubunSetting").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            asChangeBunrui();
            $("#commandUpdate").removeClass("display-none");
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
 * as_loadWorkKubunSettingのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadWorkKubunSetting_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadWorkKubunSettingの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadWorkKubunSetting_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}


/**
 * 分類セレクトボックス（全行）変更時処理。
 *
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asChangeBunrui() {
    if ($("#holidayShiftFlag_loadWorkKubunSetting").val() === "1") {
        for (var xLine = 0; xLine <= 26; xLine++) {
            asChangeBunruiLine(xLine);
        }
    } else {
        //休日出勤ﾌﾗｸﾞが0の場合、単価UPは全てdisabled
        $(".holidayShiftTankaUp").prop("disabled", true);
    }
}

/**
 * 分類セレクトボックス（個別）変更時処理。
 *
 * @param vLine 行数
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asChangeBunruiLine(vLine) {
    if ($("#holidayShiftFlag_loadWorkKubunSetting").val() === "1") {
        var xBunrui = $("#bunrui_" + vLine).val();
        $("#holidayShiftTankaUp_" + vLine + ", #holidayShiftTankaUp_" + vLine).prop("disabled", xBunrui !== "2");
    }
}


/**
 * 更新ボタン押下時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnClickUpdateData() {

    // 入力値を検証する
    if (!afValidateUpdateWorkKubunSetting()) {
        return;
    }

    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    var xMergeData = [];
    xMergeData.push({"name": "holidayShiftFlag", "value": $("#holidayShiftFlag_loadWorkKubunSetting").val()});

    var xUpdateData = aspit.getFormData(meisaiForm, xMergeData, null);

    asUpdateData(xUpdateData);
}


/**
 * 更新時入力チェック。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateUpdateWorkKubunSetting() {

    var xHolidayShiftFlag = $("#holidayShiftFlag_loadWorkKubunSetting").val();

    for (var xIdx = 0; xIdx <= $("#maxLineNumber_loadWorkKubunSetting").val(); xIdx++) {
        var $bunrui = $("#bunrui_" + xIdx); //分類
        var $workKubunName = $("#workKubunName_" + xIdx); //名称
        var $workKubunShortName = $("#workKubunShortName_" + xIdx); //略称
        var $holidayShiftTankaUp = $("#holidayShiftTankaUp_" + xIdx); //UP率
        var $displayOrder = $("#displayOrder_" + xIdx); //表示順

        if ($bunrui.val() !== "0") {

            //勤務区分名称（禁則チェック・全角文字数チェック(5)） 必須
            if (!aspit.validateMaxLength($workKubunName, "勤務区分名", 20)) {
                return false;
            }

            if($workKubunName.val() === ""){
                alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "勤務区分名"));
                aspit.setFocus($workKubunName);
                return false;
            }

            //勤務区分略称（禁則チェック・全角文字数チェック(5)） 必須
            if (!aspit.validateMaxLength($workKubunShortName, "略称", 6)) {
                return false;
            }

            if($workKubunShortName.val() === ""){
                alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "略称"));
                aspit.setFocus($workKubunShortName);
                return false;
            }

            //UP率 数値チェック 3桁
            if (xHolidayShiftFlag === "1" && ($bunrui.val() === "2")) {
                //休出ﾌﾗｸﾞが1かつ分類が休出の場合チェック
                if (!aspit.validateNumericCode1($holidayShiftTankaUp, "UP率", 3)) {
                    return false;
                }

                if($holidayShiftTankaUp.val() === ""){
                    alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "UP率"));
                    aspit.setFocus($holidayShiftTankaUp);
                    return false;
                }

            }


            //表示順 必須 数値チェック 3桁
            if (!aspit.validateNumericCode1($displayOrder, "表示順", 3)) {
                return false;
            }

        }

    }


    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asUpdateData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#detailArea_loadWorkKubunSetting").empty().hide();
    $("#commandUpdate").addClass("display-none");
    asHideMainMessage();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateData"
        , url: URL_UPDATE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage === "") {
                asShowMainMessage(getAspitMessage(CODE_UPDATE_SUCCESSFUL));
            } else {
                asShowMainMessage(json.resultMessage);
            }
            //違算人件費へのリンク表示
            if (json.count > 0) {
                $("#isanPersonalCost").removeClass("display-none");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            isModified_meisaiForm = false;
        }
    });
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
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmf59" + vMode.toString() + urlString);
    $movePageForm.submit();
}

/**
 * TBF320遷移処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function onclickToIsanPersonalCost() {
    if (!movePageProcessMessage()) {
        return false;
    }
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./../kintai/tbf320" + urlString);
    $movePageForm.submit();
}

//endregion