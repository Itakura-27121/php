/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global layerForm_loadLayerMessageSettingSearch: false */
/*global layerForm_loadLayerMessageSettingMeisai: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_LAYER_MESSAGE_SETTING: false */
/*global URL_UPDATE_MESSAGE_SETTING: false */
/*global URL_DELETE_MESSAGE_SETTING: false */
/*global URL_LOAD_LAYER_MESSAGE_SETTING_MEISAI: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */

/**
 * 「タイムレコーダーメッセージマスタ」画面用JavaScriptファイル
 *
 * @version Rev 19.3.11  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 吉村み
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} pageLimit
 * @property {Object} timeRecorderMessage
 */

/**
 * タイムレコーダーメッセージ設定レイヤフォームの要素定義
 *
 * @typedef {Object} layerForm_loadLayerMessageSetting
 */

/**
 * タイムレコーダーメッセージ設定レイヤフォーム（明細部）の要素定義
 *
 * @typedef {Object} layerForm_loadLayerMessageSettingMeisai
 */

//DateObj
var dateViewingPeriodFrom;
var dateViewingPeriodTo;
var dateViewingPeriodFrom_messageSetting;
var dateViewingPeriodTo_messageSetting;
//編集フラグ
var isModified_meisaiForm;
var isModified_loadLayerMessageSetting;
var isModified_loadLayerMessageSettingMeisai;
//セレクトボックス用のDeferredインタフェース
var dfd_chiku;
var dfd_gyotai;
var dfd_tenpo;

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
            case "commandInsert":
                //新規登録（コマンドリスト）
                asOnClick_loadLayerMessageSetting(null);
                break;
            case "commandToggleCriteria":
                //条件表示（コマンドリスト）
                asToggleSearchBlock(true);
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                if (aspit.isSmartphone()) {
                    asToggleSearchBlock(false);
                } else {
                    asToggleSearchBlock();
                }
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "img_viewingPeriodFrom_calender":
                //掲載期間From（抽出条件コンテンツ・カレンダー） '%>
                dateViewingPeriodFrom.openCalendar();
                break;
            case "img_viewingPeriodTo_calender":
                //掲載期間To（抽出条件コンテンツ・カレンダー） '%>
                dateViewingPeriodTo.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_loadMeisai();
                break;
            case "loadMeisai_first":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "first");
                break;
            case "loadMeisai_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "prev");
                break;
            case "loadMeisai_next":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "next");
                break;
            case "loadMeisai_last":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "last");
                break;
            case "img_viewingPeriodFrom_messageSetting_calender":
                //掲載期間From（タイムレコーダーメッセージ設定レイヤ・カレンダー） '%>
                dateViewingPeriodFrom_messageSetting.openCalendar();
                break;
            case "img_viewingPeriodTo_messageSetting_calender":
                //掲載期間To（タイムレコーダーメッセージ設定レイヤ・カレンダー） '%>
                dateViewingPeriodTo_messageSetting.openCalendar();
                break;
            case "actionResetCriteria_messageSetting":
                //クリア（タイムレコーダーメッセージ設定レイヤ） '%>
                $("#chiku").val("0");
                $("#gyotai").val("0");
                $("#tenpoCodeFrom").val("");
                $("#tenpoCodeTo").val("");
                $("input[name=tenpoCodeMethod]").val(["1"]);
                asChangeTenpoCodeMethod();
                $("#tenpoName").val("");
                $("input[name=tenpoNameMethod]").val(["1"]);
                break;
            case "actionToggleCriteria_messageSetting":
                //検索条件の開閉（タイムレコーダーメッセージ設定レイヤ） '%>
                asToggleSearchBlock_messageSetting();
                break;
            case "actionSearch_messageSetting":
                //検索（タイムレコーダーメッセージ設定レイヤ）
                asOnClickSearchExecute();
                break;
            case "messageSetting_toggleOn":
                //全選択（タイムレコーダーメッセージ設定レイヤ）
                isModified_loadLayerMessageSettingMeisai = true;
                $(layerForm_loadLayerMessageSettingMeisai).find("input.tenpo-target-flag").prop("checked", true);
                break;
            case "messageSetting_toggleOff":
                //全選択解除（タイムレコーダーメッセージ設定レイヤ）
                isModified_loadLayerMessageSettingMeisai = true;
                $(layerForm_loadLayerMessageSettingMeisai).find("input.tenpo-target-flag").prop("checked", false);
                break;
            case "actionInsert":
            case "actionUpdate":
                //登録（タイムレコーダーメッセージ設定レイヤ）
                //更新（タイムレコーダーメッセージ設定レイヤ）
                asOnClick_updateMessageSetting();
                break;
            case "actionDelete":
                //削除（タイムレコーダーメッセージ設定レイヤ）
                asOnClick_deleteMessageSetting();
                break;
            default:
                if ($(this).hasClass("action-edit")) {
                    //編集（明細部）
                    var sendArray = $(this).find(".message-setting-info").toArray();
                    asOnClick_loadLayerMessageSetting(sendArray);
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
    dateViewingPeriodFrom = aspit.getDateObj("viewingPeriodFrom", "掲載期間From");
    dateViewingPeriodFrom.minYear = MIN_YEAR;
    dateViewingPeriodFrom.maxYear = MAX_YEAR;
    dateViewingPeriodFrom.layerLevel = 1;
    dateViewingPeriodTo = aspit.getDateObj("viewingPeriodTo", "掲載期間To");
    dateViewingPeriodTo.minYear = MIN_YEAR;
    dateViewingPeriodTo.maxYear = MAX_YEAR;
    dateViewingPeriodTo.layerLevel = 1;
    dateViewingPeriodFrom_messageSetting = aspit.getDateObj("viewingPeriodFrom_messageSetting", "掲載期間From");
    dateViewingPeriodFrom_messageSetting.minYear = MIN_YEAR;
    dateViewingPeriodFrom_messageSetting.maxYear = MAX_YEAR;
    dateViewingPeriodFrom_messageSetting.layerLevel = 2;
    dateViewingPeriodTo_messageSetting = aspit.getDateObj("viewingPeriodTo_messageSetting", "掲載期間To");
    dateViewingPeriodTo_messageSetting.minYear = MIN_YEAR;
    dateViewingPeriodTo_messageSetting.maxYear = MAX_YEAR;
    dateViewingPeriodTo_messageSetting.layerLevel = 2;

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //地区セレクト用
    var chikuCriteriaFactory = function () {
        return {
            "kigyoCode": 0
        };
    };
    dfd_chiku = aspit.createSelectboxDeferred("chiku", "#chiku", "pkey", "name", chikuCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての地区"
    }]);
    //業態セレクト用
    var gyotaiCriteriaFactory = function () {
        return {
            "kigyoCode": 0
        };
    };
    dfd_gyotai = aspit.createSelectboxDeferred("gyotai", "#gyotai", "pkey", "name", gyotaiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての業態"
    }]);
    //店舗セレクト用
    var tenpoCriteriaFactory = function () {
        return {
            "kigyoCode": 0
        };
    };
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, "", false, [{
        value: "0",
        text: "全ての店舗"
    }]);

    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "pkey", "name", tenpoCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：掲載期間From
    $(document).on("change", "#viewingPeriodFrom_Y, #viewingPeriodFrom_M, #viewingPeriodFrom_D", dateViewingPeriodFrom.setWeekName);
    //検索フォーム：掲載期間To
    $(document).on("change", "#viewingPeriodTo_Y, #viewingPeriodTo_M, #viewingPeriodTo_D", dateViewingPeriodTo.setWeekName);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", function () {
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit", function () {
        this.prevValue = this.value;
    });
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#detailArea_loadMeisai input, #detailArea_loadMeisai select", function () {
        isModified_meisaiForm = true;
    });

    /*--------------------
     * タイムレコーダーメッセージ設定レイヤイベント割り当て
     */
    //タイムレコーダーメッセージ設定レイヤフォーム：掲載期間From
    $(document).on("change", "#viewingPeriodFrom_messageSetting_Y, #viewingPeriodFrom_messageSetting_M, #viewingPeriodFrom_messageSetting_D", dateViewingPeriodFrom_messageSetting.setWeekName);
    //タイムレコーダーメッセージ設定レイヤフォーム：掲載期間To
    $(document).on("change", "#viewingPeriodTo_messageSetting_Y, #viewingPeriodTo_messageSetting_M, #viewingPeriodTo_messageSetting_D", dateViewingPeriodTo_messageSetting.setWeekName);
    //タイムレコーダーメッセージ設定レイヤフォーム：店舗コード・指定方法
    $(document).on("change", "#searchArea input[name=tenpoCodeMethod]", asChangeTenpoCodeMethod);
    //タイムレコーダーメッセージ設定レイヤフォーム：編集フラグの有効可
    $(document).on("change", "#layerForm_loadLayerMessageSetting input, #layerForm_loadLayerMessageSetting select", function () {
        isModified_loadLayerMessageSetting = true;
    });
    //タイムレコーダーメッセージ設定レイヤフォーム：カレンダーレイヤの日付選択時処理
    $("#layerCalenderContainer").find("table.calendar-main>tbody>tr>td").on("click", function () {
        var $viewingPeriodFromMessageSettingY = $("#viewingPeriodFrom_messageSetting_Y");
        if ($viewingPeriodFromMessageSettingY.length && $viewingPeriodFromMessageSettingY.is(":visible")) {
            isModified_loadLayerMessageSetting = true;
        }
    });
    //タイムレコーダーメッセージ設定レイヤフォーム：編集フラグの有効可
    $(document).on("change", "#layerForm_loadLayerMessageSettingMeisai input, #layerForm_loadLayerMessageSettingMeisai select", function () {
        isModified_loadLayerMessageSettingMeisai = true;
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
        searchForm.reset();
    }
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    //表示制御
    asToggleSearchBlock(true);
    dateViewingPeriodFrom.setWeekName();
    dateViewingPeriodTo.setWeekName();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandInsert").removeClass("display-none");
    }
    //セレクトボックス全部クリア
    $("#tenpo").empty();
    if (isTenpo) {
        aspit.closeLoadingWait();
    } else {
        //セレクトボックス初期化処理
        dfd_tenpo()
            .fail(function () {
                asShowCriticalErrorMessage(CODE_DB_ERROR);
            })
            .always(function () {
                aspit.closeLoadingWait();
            });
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
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "タイムレコーダーメッセージマスタ"))) {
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
    if ((isModified_loadLayerMessageSetting || isModified_loadLayerMessageSettingMeisai) && vLayerLevel === 1) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "タイムレコーダーメッセージマスタ"))) {
            return false;
        }
    }
    isModified_loadLayerMessageSetting = false;
    isModified_loadLayerMessageSettingMeisai = false;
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
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

//endregion

//region loadMeisai用の関数

/**
 * 検索実行ボタン押下時処理。
 */
function asOnClick_loadMeisai() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadMeisai()) {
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
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //掲載期間From：日付妥当性チェック
    if (!aspit.validateDateByPrefix("viewingPeriodFrom", "掲載期間(開始)")) {
        return false;
    }
    //掲載期間To：日付妥当性チェック
    if (!aspit.validateDateByPrefix("viewingPeriodTo", "掲載期間(終了)")) {
        return false;
    }
    //掲載期間：大小比較チェック
    if (!aspit.validateCompareDateByPrefix("viewingPeriodFrom", "viewingPeriodTo", "掲載期間")) {
        return false;
    }
    //店舗セレクトチェック
    var $tenpo = $("#tenpo");
    if ($tenpo.length && !$tenpo.val()) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "店舗"));
        $tenpo.focus();
        return false;
    }
    //メッセージ：最大長チェック
    if (!aspit.validateMaxLength($(searchForm.timeRecorderMessage), "メッセージ", 100, {
            "trim": false,
            "removeQuote": true,
            "removeComma": true
        })) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * loadMeisai用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadMeisai(vObj, vPaginatorName) {
    var xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisai_loadMeisai()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
        }
        return;
    }
    //検索実行
    as_loadMeisai(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisai_loadMeisai() {
    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadMeisai"
        , url: URL_LOAD_MEISAI
        , data: vData
        , success: as_loadMeisai_success
        , error: as_loadMeisai_error
        , complete: as_loadMeisai_complete
    });
}

/**
 * as_loadMeisaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisai").val() - 0) {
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
 * as_loadMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region loadLayerMessageSetting用の関数

/**
 * 新規登録または編集ボタン押下時処理。
 *
 * @param vData
 */
function asOnClick_loadLayerMessageSetting(vData) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //確認メッセージ表示
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //タイムレコーダーメッセージ設定レイヤ表示
    as_loadLayerMessageSetting(aspit.getFormData(null, vData, null));
}

/**
 * タイムレコーダーメッセージ設定レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerMessageSetting(vData) {
    isModified_loadLayerMessageSetting = false;
    isModified_loadLayerMessageSettingMeisai = false;
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    $("#resultContainer_messageSetting").empty().hide();
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerMessageSetting"
        , url: URL_LOAD_LAYER_MESSAGE_SETTING
        , data: vData
        , success: function () {
            switch ($("#resultCode_loadLayerMessageSetting").val() - 0) {
                case CODE_SUCCESSFUL:
                    //レイヤを初期化して表示
                    dateViewingPeriodFrom_messageSetting.setWeekName();
                    dateViewingPeriodTo_messageSetting.setWeekName();
                    asChangeTenpoCodeMethod();
                    //セレクトボックス全部クリア
                    $("#chiku, #gyotai").empty();
                    if (isTenpo) {
                        $("#actionArea").removeClass("display-none");
                        //処理待ち画像非表示化
                        aspit.closeLoadingWait();
                    } else {
                        //セレクトボックス初期化処理
                        dfd_chiku()
                            .then(dfd_gyotai)
                            .fail(function () {
                                asShowCriticalErrorMessage(CODE_DB_ERROR);
                                //処理待ち画像非表示化
                                aspit.closeLoadingWait();
                            })
                            .always(function () {
                                asOnClickSearchExecute();
                            });
                    }
                    aspit.openLayer(xLayerLevel);
                    break;
                case CODE_NO_RECORD:
                    aspit.openLayer(xLayerLevel);
                    asShowMessageSettingLayerMessage(getAspitMessage(CODE_NO_RECORD));
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    break;
                case CODE_SQL_TIMEOUT:
                    aspit.openLayer(xLayerLevel);
                    asShowMessageSettingLayerMessage(getAspitMessage(CODE_SQL_TIMEOUT));
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    break;
                default: //CODE_DB_ERROR
                    aspit.openLayer(xLayerLevel);
                    asShowMessageSettingLayerMessage(getAspitMessage(CODE_DB_ERROR));
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    break;
            }
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
        , complete: function () {
            //検索条件入力部非表示化(タイムレコーダーメッセージ設定レイヤ)
            asToggleSearchBlock_messageSetting(false);
        }
    });
}

/**
 * 店舗コード・指定方法の変更時処理。
 *
 */
function asChangeTenpoCodeMethod() {
    var $tenpoCodeTo = $("#tenpoCodeTo");
    switch ($("input[name=tenpoCodeMethod]:checked").val()) {
        case "1":
            //値指定
            $tenpoCodeTo.prop("disabled", true);
            break;
        case "4":
            //範囲指定
            $tenpoCodeTo.prop("disabled", false);
            break;
    }
}

/**
 * 検索条件の表示切替処理(タイムレコーダーメッセージ設定レイヤ)。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock_messageSetting(vFlg) {
    aspit.toggleTargetBlock($("#searchArea"), "検索条件", $("#actionToggleCriteriaText_messageSetting"), $("#actionToggleCriteriaSymbol_messageSetting"), vFlg);
}

/**
 * 検索実行ボタン押下時処理（タイムレコーダーメッセージ設定レイヤ）。
 *
 */
function asOnClickSearchExecute() {
    asHideMessageSettingLayerMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    //入力検索条件を検証する
    if (!afValidateSearchForm()) {
        return;
    }
    if (isModified_loadLayerMessageSettingMeisai) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_loadLayerMessageSettingMeisai = false;
    //検索実行
    asSearchMeisai(aspit.getFormData(layerForm_loadLayerMessageSettingSearch, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateSearchForm() {
    //地区セレクトチェック
    var $chiku = $("#chiku");
    if ($chiku.length && !$chiku.val()) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "地区"));
        $chiku.focus();
        return false;
    }
    //業態セレクトチェック
    var $gyotai = $("#gyotai");
    if ($gyotai.length && !$gyotai.val()) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "業態"));
        $gyotai.focus();
        return false;
    }
    //店舗コード：数値チェック(4,0)
    var $tenpoCodeFrom = $("#tenpoCodeFrom");
    var $tenpoCodeTo = $("#tenpoCodeTo");
    if (!aspit.validateNumericCode1($tenpoCodeFrom, "店舗コード(From)", 4)) {
        return false;
    }
    if ($("input[name=tenpoCodeMethod]:checked").val() === "4") {
        //範囲指定
        if (!aspit.validateNumericCode1($tenpoCodeTo, "店舗コード(To)", 4)) {
            return false;
        }
        //店舗コード：大小比較チェック
        if (!aspit.validateCompareNumeric($tenpoCodeFrom, $tenpoCodeTo, "店舗コード")) {
            return false;
        }
    }
    //店舗名：最大長チェック
    if (!aspit.validateMaxLength($("#tenpoName"), "店舗名", 50)) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asSearchMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer_messageSetting").empty().hide();
    $("#actionArea").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer_messageSetting"
        , name: "asSearchMeisai"
        , url: URL_LOAD_LAYER_MESSAGE_SETTING_MEISAI
        , data: vData
        , success: asSearchMeisai_success
        , error: asSearchMeisai_error
        , complete: asSearchMeisai_complete
    });
}

/**
 * asSearchMeisaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function asSearchMeisai_success(responseText, textStatus, jqXHR) {
    var $detailAreaLoadLayerMessageSetting = $("#detailArea_loadLayerMessageSetting");
    var $tenpoListArea = $("#tenpoListArea");
    switch ($("#resultCode_loadLayerMessageSettingMeisai").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Div・コマンドボタンを表示
            $("#resultContainer_messageSetting").show();
            $("#actionArea").removeClass("display-none");
            break;
        case CODE_NO_RECORD:
            asShowMessageSettingLayerMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMessageSettingLayerMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            $detailAreaLoadLayerMessageSetting.hide();
            $tenpoListArea.hide();
            break;
        default: //CODE_DB_ERROR
            asShowMessageSettingLayerMessage(getAspitMessage(CODE_DB_ERROR));
            //明細Div・メッセージを非表示・レイヤラッパーをクリア
            $detailAreaLoadLayerMessageSetting.hide();
            $tenpoListArea.hide();
            break;
    }
}

/**
 * asSearchMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function asSearchMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMessageSettingLayerMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * asSearchMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function asSearchMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化(タイムレコーダーメッセージ設定レイヤ)
    asToggleSearchBlock_messageSetting(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region updateMessageSetting用の関数

/**
 * 登録または更新ボタン押下時処理。
 */
function asOnClick_updateMessageSetting() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    //入力内容を検証する
    if (!afValidate_updateMessageSetting()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_loadLayerMessageSetting = false;
    isModified_loadLayerMessageSettingMeisai = false;
    var xMeisaiData = null;
    if (!isTenpo) {
        xMeisaiData = aspit.getFormData(layerForm_loadLayerMessageSettingMeisai, null, null);
    }
    var xUpdateData = aspit.getFormData(layerForm_loadLayerMessageSetting, xMeisaiData, null);
    //更新実行
    as_updateMessageSetting(xUpdateData);
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateMessageSetting(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMessageSettingLayerMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateMessageSetting"
        , url: URL_UPDATE_MESSAGE_SETTING
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMessageSettingLayerMessage(json.resultMessage);
            $("#detailArea_loadLayerMessageSetting").hide();
            $("#tenpoListArea").hide();
            $("#actionArea").hide();
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMessageSettingLayerMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateMessageSetting() {
    //掲載期間From：日付妥当性チェック
    if (!aspit.validateDateByPrefix("viewingPeriodFrom_messageSetting", "掲載期間(開始)")) {
        return false;
    }
    //掲載期間To：日付妥当性チェック
    if (!aspit.validateDateByPrefix("viewingPeriodTo_messageSetting", "掲載期間(終了)")) {
        return false;
    }
    //掲載期間：大小比較チェック
    if (!aspit.validateCompareDateByPrefix("viewingPeriodFrom_messageSetting", "viewingPeriodTo_messageSetting", "掲載期間")) {
        return false;
    }
    //メッセージ：必須チェック
    var $timeRecorderMessage = $("#timeRecorderMessage_messageSetting");
    if (!aspit.validateNotEmpty($timeRecorderMessage, "メッセージ")) {
        return false;
    }
    //メッセージ：最大長チェック
    if (!aspit.validateMaxLength($timeRecorderMessage, "メッセージ", 100, {
            "trim": false,
            "removeQuote": true,
            "removeComma": true
        })) {
        return false;
    }
    //選択店舗：必須チェック
    if (!isTenpo) {
        if ($("#detailTable_messageSetting").find("input[type='checkbox']:checked").size() === 0) {
            alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "店舗"));
            return false;
        }
    }

    //チェックOK
    return true;
}

//endregion

//region deleteMessageSetting用の関数

/**
 * 削除ボタン押下時処理。
 */
function asOnClick_deleteMessageSetting() {
    asHideMessageSettingLayerMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    isModified_loadLayerMessageSetting = false;
    isModified_loadLayerMessageSettingMeisai = false;
    //削除実行
    as_deleteMessageSetting(aspit.getFormData(layerForm_loadLayerMessageSetting, null, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteMessageSetting(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMessageSettingLayerMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteMessageSetting"
        , url: URL_DELETE_MESSAGE_SETTING
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMessageSettingLayerMessage(json.resultMessage);
            $("#detailArea_loadLayerMessageSetting").hide();
            $("#tenpoListArea").hide();
            $("#actionArea").hide();
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMessageSettingLayerMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowMessageSettingLayerMessage(vMessage) {
    $("#messageText_loadLayerMessageSetting").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerMessageSetting").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 */
function asHideMessageSettingLayerMessage() {
    $("#messageText_loadLayerMessageSetting").empty();
    $("#messageContainer_loadLayerMessageSetting").addClass("display-none");
}

//endregion
