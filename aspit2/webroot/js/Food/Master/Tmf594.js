/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global searchTenpoKintaiMaster_criteriaForm: false */
/*global meisaiForm_loadTimeRecorderInputControl: false */
/*global layerForm_loadLayerTimeRecorderInputControl: false */
/*global URL_LOAD_TIME_RECORDER_INPUT_CONTROL: false */
/*global URL_LOAD_LAYER_TIME_RECORDER_INPUT_CONTROL: false */
/*global URL_LOAD_LAYER_SEARCH: false */
/*global URL_LOAD_LAYER_SEARCH_MEISAI: false */
/*global URL_INSERT_UPDATE: false */
/*global URL_DELETE: false */
/*global URL_PASS_DELETE: false */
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
 * 「勤怠基本マスタ ﾀｲﾑﾚｺｰﾀﾞｰ入力制御」画面用JavaScriptファイル
 *
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） by 力久
 * @version  Rev 21.7.12  No.222 勤怠データ再計算における人件費処理の改修（s-1096） by 倉元
 * @version  Rev 22.5.30   V2A9-196 (株)トリプルアイズ顔認証システム連携機能追加(s-1083) by 川上
 */

//DateObj
//編集フラグ
var isModified_meisaiForm;
var isModified_insertForm;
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
            case "actionDummy":
                //ダミー（要求部その他）
                alert("要求部のダミーです");
                break;
            case "loadTimeRecorderInputControl_first":
                //ページネーション処理（明細部）
                asStartPagination_loadTimeRecorderInputControl(this, "first");
                break;
            case "loadTimeRecorderInputControl_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadTimeRecorderInputControl(this, "prev");
                break;
            case "loadTimeRecorderInputControl_next":
                //ページネーション処理（明細部）
                asStartPagination_loadTimeRecorderInputControl(this, "next");
                break;
            case "loadTimeRecorderInputControl_last":
                //ページネーション処理（明細部）
                asStartPagination_loadTimeRecorderInputControl(this, "last");
                break;
            case "loadTimeRecorderInputControl_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.check").prop("checked", true);
                break;
            case "loadTimeRecorderInputControl_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.check").prop("checked", false);
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "timeRecorderInput_meisai_first":
                //タイムレコーダー入力制御明細　最初のページへ
                asStartPagination_loadTimeRecorderInputControl(this, "first");
                break;
            case "timeRecorderInput_meisai_prev":
                //タイムレコーダー入力制御明細　前のページへ
                asStartPagination_loadTimeRecorderInputControl(this, "prev");
                break;
            case "timeRecorderInput_meisai_next":
                //タイムレコーダー入力制御明細　次のページへ
                asStartPagination_loadTimeRecorderInputControl(this, "next");
                break;
            case "timeRecorderInput_meisai_last":
                //タイムレコーダー入力制御明細　最後のページへ
                asStartPagination_loadTimeRecorderInputControl(this, "last");
                break;
            case "loadTimeRecorderInputControl_tenpoSearch":
                //店舗絞込
                asOnClick_loadLayerSearch();
                break;
            case "searchTenpoKintaiMaster_actionClearCriteria":
                //検索レイヤの初期化
                searchTenpoKintaiMaster_criteriaForm.reset();
                tenpoSearchLayerDisableMethod();
                break;
            case "searchTenpo_meisai_first":
                //店舗絞込　最初のページへ
                asStartMeisaiPaginationTenpoSetting(this, "first");
                break;
            case "searchTenpo_meisai_prev":
                //店舗絞込　前のページへ
                asStartMeisaiPaginationTenpoSetting(this, "prev");
                break;
            case "searchTenpo_meisai_next":
                //店舗絞込　次のページへ
                asStartMeisaiPaginationTenpoSetting(this, "next");
                break;
            case "searchTenpo_meisai_last":
                //店舗絞込　最後のページへ
                asStartMeisaiPaginationTenpoSetting(this, "last");
                break;
            case "searchTenpoKintaiMaster_actionSearch":
                //店舗絞込　検索
                preSearchTenpoProcess();
                break;
            case "loadLayerTimeRecorderInputControl_update":
                //タイムレコーダー入力制御レイヤ　更新
                asOnClickUpdateData();
                break;
            case "loadLayerTimeRecorderInputControl_delete":
                //タイムレコーダー入力制御レイヤ　削除
                asOnClickDeleteData();
                break;
            case "loadLayerTimeRecorderInputControl_actionClearCriteria":
                //クリア
                layerForm_loadLayerTimeRecorderInputControl.reset();
                break;

        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------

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
    $(document).on("change", "#searchForm input[name=protoCodeMethod]", asChangeProtoCodeMethod);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#timeRecorderInput_meisai_page, #timeRecorderInput_meisai_limit", function () {
        asStartPagination_loadTimeRecorderInputControl(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#timeRecorderInput_meisai_page, #timeRecorderInput_meisai_limit", function () {
        this.prevValue = this.value;
    });

    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#searchTenpo_meisai_page", function () {
        asStartMeisaiPaginationTenpoSetting(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#searchTenpo_meisai_page", function () {
        this.prevValue = this.value;
    });

    //リンク押下時処理
    $(document).on("click", "span.search-layer", function () {
        //店舗CD取得
        var xType = $(this).parent().parent().find("input.record-type").val();
        var xValue = $(this).parent().parent().find("input.record-value").val();
        aspit.closeLayer(1);
        openTenpoSettingTargetFunction(xValue, xType);
    });

    //リンク押下時処理
    $(document).on("click", "span.input_control", function () {
        //店舗CD取得
        var xValue = $(this).parent().parent().find("input.record-value").val();
        aspit.closeLayer(1);
        asOnClick_loadLayerTimeRecorderInputControl(xValue);
    });

    //店舗CD範囲指定変更時
    $(document).on("change", "[name=tenpoCodeMethod]", function () {
        tenpoSearchLayerDisableMethod();
    });

    //パス削除
    $(document).on("click", ".loadTimeRecorderInputControl_deletePass", function () {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
            return;
        }
        var xValue = $(this).parent().parent().find("input.record-value").val();
        asOnClickPassWordDeleteData(xValue);
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input, #meisaiForm select", function () {
        isModified_meisaiForm = true;
    });

    //レイヤフォーム：編集フラグの有効可
    $(document).on("change", "#layerForm_loadLayerTimeRecorderInputControl input, #layerForm_loadLayerTimeRecorderInputControl select", function () {
        isModified_insertForm = true;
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

        asOnClick_loadTimeRecorderInputControl();
    }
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "勤怠基本マスタ ﾀｲﾑﾚｺｰﾀﾞｰ入力制御"))) {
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
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    if (isModified_insertForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
    }
    //編集ﾌﾗｸﾞ初期化
    isModified_insertForm = false;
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
 * パスワード削除ボタン押下時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnClickPassWordDeleteData(vTenpoCode) {

    var xMergeData = [];
    xMergeData.push({"name": "tenpoCode", "value": vTenpoCode});
    var xUpdateData = aspit.getFormData(meisaiForm_loadTimeRecorderInputControl, xMergeData, null);

    asPassWordDeleteData(xUpdateData);
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asPassWordDeleteData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    asHideMainMessage();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asDeleteData"
        , url: URL_PASS_DELETE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage === "") {
                asStartPagination_loadTimeRecorderInputControl($("#kintaiInput_meisai_page"), "page");
            } else {
                asShowMainMessage(json.resultMessage);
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
        }
    });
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

//region loadTimeRecorderInputControl用の関数

/**
 * loadTimeRecorderInputControlボタン押下時処理。
 *
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnClick_loadTimeRecorderInputControl() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadTimeRecorderInputControl()) {
        return;
    }
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //検索実行
    var xLimit = aspit.loadCookie("pageLimit_tmf594", 10);
    var xMergeData = [];
    xMergeData.push({"name": "pageLimit", "value": xLimit});
    xMergeData.push({"name": "type", "value": 0});
    xMergeData.push({"name": "value", "value": 0});
    xMergeData.push({"name": "codeFrom", "value": ""});
    xMergeData.push({"name": "codeTo", "value": ""});

    as_loadTimeRecorderInputControl(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 明細部のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asStartPagination_loadTimeRecorderInputControl(vObj, vPaginatorName) {
    //検索実行
    var xLimit = $("#timeRecorderInput_meisai_limit").val();
    aspit.saveCookie("pageLimit_tmf594", xLimit);
    as_loadTimeRecorderInputControl(aspit.getFormData(meisaiForm_loadTimeRecorderInputControl, null, vPaginatorName));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidate_loadTimeRecorderInputControl() {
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
function as_loadTimeRecorderInputControl(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadTimeRecorderInputControl"
        , url: URL_LOAD_TIME_RECORDER_INPUT_CONTROL
        , data: vData
        , success: as_loadTimeRecorderInputControl_success
        , error: as_loadTimeRecorderInputControl_error
        , complete: as_loadTimeRecorderInputControl_complete
    });
}

/**
 * as_loadTimeRecorderInputControlの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadTimeRecorderInputControl_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadTimeRecorderInputControl").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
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
 * as_loadTimeRecorderInputControlのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadTimeRecorderInputControl_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadTimeRecorderInputControlの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadTimeRecorderInputControl_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region loadLayerTimeRecorderInputControl用の関数

/**
 * loadLayerTimeRecorderInputControlボタン押下時処理。
 *
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnClick_loadLayerTimeRecorderInputControl(vValue) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    var xMergeData = [];
    xMergeData.push({"name": "tenpoCode", "value": vValue});

    //レイヤ表示
    as_loadLayerTimeRecorderInputControl(aspit.getFormData(null, xMergeData, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadLayerTimeRecorderInputControl(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerTimeRecorderInputControl"
        , url: URL_LOAD_LAYER_TIME_RECORDER_INPUT_CONTROL
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            asUsingCountDisabled();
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

function asUsingCountDisabled(){
    var xUsingCount = parseInt($("#loadLayerTimeRecorderInputControl_usingCount").val(),10) + 1;

    for(var xIdx = 3;xIdx>=xUsingCount;xIdx--){
        $("#countdisplay-"+xIdx+"-0").prop("checked", true);
        $("#countdisplay-"+xIdx+"-1").prop("disabled", true);
    }
}

//region loadLayerSearch用の関数

/**
 * loadLayerSearchボタン押下時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnClick_loadLayerSearch() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    var xLimit = aspit.loadCookie("pageLimit", 10);
    var xDisplayOrder = aspit.loadCookie("displayOrder", 1);
    var xMergeData = [];
    xMergeData.push({"name": "pageLimit", "value": xLimit});
    xMergeData.push({"name": "displayOrder", "value": xDisplayOrder});

    //レイヤ表示
    as_loadLayerSearch(aspit.getFormData(null, xMergeData, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function as_loadLayerSearch(vData) {

    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerSearch"
        , url: URL_LOAD_LAYER_SEARCH
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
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

function as_searchLayerSearch(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細部をクリア
    $("#searchTenpoKintaiMaster_meisaiContainer").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#searchTenpoKintaiMaster_meisaiContainer"
        , name: "as_searchLayerSearch"
        , url: URL_LOAD_LAYER_SEARCH_MEISAI
        , data: vData
        , success: function () {
            //明細表示＆縦位置調整
            var $xLayerContainer = $("#layerLevel1Container");
            aspit.adjustLayerVerticalPosition($xLayerContainer, vData["layerTop"]);
            $("#searchTenpoKintaiMaster_meisaiContainer").show();
        }
        , error: function (responseText) {
            //Ajaxエラー
            $("body").empty().append(responseText);
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });

}

/**
 * 明細部のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asStartMeisaiPaginationTenpoSetting(vObj, vPaginatorName) {
    //検索実行

    as_searchLayerSearch(aspit.getFormData(searchTenpo_meisaiForm, null, vPaginatorName));
}

/**
 * 企業業態店舗選択後の設定画面表示。
 *
 * @param vValue          業態CD or 店舗CD(vTypeで判定)
 * @param vType           1: 業態 2: 地区(来ない予定) 3: 店舗 4: 企業
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function openTenpoSettingTargetFunction(vValue, vType) {

    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    var xLimit = aspit.loadCookie("pageLimit", 10);
    var xMergeData = [];
    xMergeData.push({"name": "value", "value": vValue});
    xMergeData.push({"name": "type", "value": vType});
    xMergeData.push({"name": "pageLimit", "value": xLimit});

    as_loadTimeRecorderInputControl(aspit.getFormData(null, xMergeData, null));
}

//endregion

/**
 * 更新ボタン押下時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnClickUpdateData() {
    // 入力値を検証する
    if (!afValidateUpdateTimeRecorder()) {
        return;
    }

    if ($("#logonUserType").val() === "1" && $("#settingTarget").val() === "企業基本設定"  && $("#mntAizeApiKanri").val() === "1" && $("#patternCount").val() > 1 && $("#maxPatternCount").val() === "1") {
        alert("マスタ顔画像が複数登録された従業員が存在するため、最大パターン登録数を減らすことはできません。");
        return;
    }

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    //編集ﾌﾗｸﾞ false
    isModified_insertForm = false;

    var xTenpoCode = $("#loadLayerTimeRecorderInputControl_tenpoCode").val();
    var xMergeData = [];
    xMergeData.push({"name": "tenpoCode", "value": xTenpoCode});
    var xUpdateData = aspit.getFormData(layerForm_loadLayerTimeRecorderInputControl, xMergeData, null);

    asUpdateData(xUpdateData);
}

/**
 * 更新時入力チェック。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateUpdateTimeRecorder() {

    //ボタン名称 入店（禁則チェック・全角文字数チェック(20)）
    var $buttonNameEntry = $("#buttonNameEntry");
    if (!aspit.validateMaxLength($buttonNameEntry, "ボタン名称入店", 20)) {
        return false;
    }
    //ボタン名称 退店（禁則チェック・全角文字数チェック(20)）
    var $buttonNameLeave = $("#buttonNameLeave");
    return (aspit.validateMaxLength($buttonNameLeave, "ボタン名称退店", 20));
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
    $("#loadLayerTimeRecorderInputControl_update").addClass("display-none");
    $("#loadLayerTimeRecorderInputControl_delete").addClass("display-none");
    asHideMainMessage();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateData"
        , url: URL_INSERT_UPDATE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage === "") {
                asStartPagination_loadTimeRecorderInputControl($("#kintaiInput_meisai_page"), "page"); //勤怠入力制御一覧画面を更新
                asShowMainMessage_messageText_loadLayerTimeRecorderInputControl(getAspitMessage(CODE_UPDATE_SUCCESSFUL));
            } else {
                asShowMainMessage_messageText_loadLayerTimeRecorderInputControl(json.resultMessage);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_messageText_loadLayerTimeRecorderInputControl(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
        }
        , complete: function () { // 共通後処理
            $("#layerForm_loadLayerTimeRecorderInputControl").empty().hide();
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 削除ボタン押下時処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asOnClickDeleteData() {

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }

    //編集ﾌﾗｸﾞ false
    isModified_insertForm = false;

    var xTenpoCode = $("#loadLayerTimeRecorderInputControl_tenpoCode").val();
    var xMergeData = [];
    xMergeData.push({"name": "tenpoCode", "value": xTenpoCode});
    var xUpdateData = aspit.getFormData(layerForm_loadLayerTimeRecorderInputControl, xMergeData, null);

    asDeleteData(xUpdateData);
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asDeleteData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#loadLayerTimeRecorderInputControl_update").addClass("display-none");
    $("#loadLayerTimeRecorderInputControl_delete").addClass("display-none");
    asHideMainMessage();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asDeleteData"
        , url: URL_DELETE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage === "") {
                asStartPagination_loadTimeRecorderInputControl($("#kintaiInput_meisai_page"), "page"); //勤怠入力制御一覧画面を更新
                asShowMainMessage_messageText_loadLayerTimeRecorderInputControl(getAspitMessage(CODE_DELETE_SUCCESSFUL));
            } else {
                asShowMainMessage_messageText_loadLayerTimeRecorderInputControl(json.resultMessage);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_messageText_loadLayerTimeRecorderInputControl(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
        }
        , complete: function () { // 共通後処理
            $("#layerForm_loadLayerTimeRecorderInputControl").empty().hide();
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 店舗レイヤ非活性処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function tenpoSearchLayerDisableMethod(){
    var $CodeTo = $("input[name=codeTo]");
    var xTenpoCodeMethod = $("input[name=tenpoCodeMethod]:checked").val();
    if(xTenpoCodeMethod === "1"){
        $CodeTo.prop("disabled", true);
    }else{
        $CodeTo.prop("disabled", false);
    }
}

/**
 * 店舗レイヤ検索時。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function preSearchTenpoProcess(){

    // 入力値を検証する
    if (!afValidateSearchTenpo()) {
        return;
    }

    var xLimit = $("[name=pageLimit]").val();
    var xDisplayOrder = $("input[name=displayOrder]:checked").val();
    aspit.saveCookie("pageLimit", xLimit);
    aspit.saveCookie("displayOrder", xDisplayOrder);

    var xSearchData = aspit.getFormData(searchTenpoKintaiMaster_criteriaForm, null, null);

    as_searchLayerSearch(xSearchData);
}

/**
 * 店舗検索時入力チェック。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function afValidateSearchTenpo() {

    //コード：半角変換・コードチェック(最大4桁)・大小比較チェック
    var $codeFrom = $(searchTenpoKintaiMaster_criteriaForm.codeFrom);
    var $codeTo = $(searchTenpoKintaiMaster_criteriaForm.codeTo);
    aspit.modifyZenkakuToHankaku($codeFrom);
    aspit.modifyZenkakuToHankaku($codeTo);
    if (!aspit.validateNumericCode1($codeFrom, "店舗コード(開始)", 4)) {
        return false;
    }
    if (!aspit.validateNumericCode1($codeTo, "店舗コード(終了)", 4)) {
        return false;
    }
    if (!aspit.validateCompareNumeric($codeFrom, $codeTo, "店舗コード")) {
        return false;
    }
    //名称：全角文字数チェック(30)
    var $name = $("#tenpoName");
    if (!aspit.validateMaxLength($name, "店舗名", 30)) {
        return false;
    }
    //OK
    return true;
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する(勤怠入力制御レイヤ用)。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function asShowMainMessage_messageText_loadLayerTimeRecorderInputControl(vMessage) {
    $("#messageText_loadLayerTimeRecorderInputControl").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerTimeRecorderInputControl").removeClass("display-none");
}

//endregion

//region 遷移処理

/**
 * 遷移前メッセージ表示処理。
 *
 * @version Rev 18.8.9   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
function movePageProcessMessage(){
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
function movePageProcess(vMode){
    if (!movePageProcessMessage()) {
        return false;
    }
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmf59"+vMode.toString() + urlString);
    $movePageForm.submit();
}

//endregion
