/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global patternForm: false */
/*global workTimeSearchForm: false */
/*global workTimeSettingForm: false */
/*global URL_LOAD_VIEW02: false */
/*global URL_LOAD_VIEW03: false */
/*global URL_LOAD_VIEW04: false */
/*global URL_LOAD_VIEW05: false */
/*global URL_UPDATE: false */
/*global URL_UPDATE_TEMP_DATA: false */
/*global URL_DELETE_TEMP_DATA: false */
/*global INSERT_PATTERN: false */
/*global UPDATE_PATTERN: false */
/*global DELETE_PATTERN: false */
/*global WORK_TIME_SETTING_BASIC: false */
/*global WORK_TIME_SETTING_YEAR: false */
/*global FC_MODE: false */
/*global IS_POPUP: false */
/*global IS_FROM_TMFL31: false */

/**
 * 「警告詳細設定」画面用JavaScriptファイル
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 * @version Rev 20.1.24  No.19_017  警告機能追加(s-939、s-1006) by 川浪
 */

//DateObj
//編集フラグ
var isModified_view03;
var isModified_view04;
//セレクトボックス用のDeferredインタフェース

//画面遷移用URL文字列
var urlString = FC_MODE === 0 ? "" : "?fcmode=" + FC_MODE;
if (IS_POPUP) {
    urlString += urlString === "" ? "?popup=1" : "&popup=1";
}

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 * @version Rev 20.1.24  No.19_017  警告機能追加(s-939、s-1006) by 川浪
 */
function afOnloadOnce() { // jshint ignore:line

    if (!IS_FROM_TMFL31) {
        /*--------------------
         * 警告詳細選択画面以外から呼び出された場合のイベント設定
         * ※一部イベントしか処理しない
        */
        $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
            switch (this.id) {
                case "view04SearchFormButton":
                    // 労働時間設定検索処理
                    var tmpFlg = true;
                    if ($("#view04SearchArea").is(":visible")) {
                        tmpFlg = false;
                    }
                    asToggleView04SearchForm(tmpFlg);
                    break;
                case "actionOpenLayer04":
                    // 労働時間設定レイヤ表示処理
                    asOnClickWorkTimeSetting();
                    break;
                case "actionClearSearchView04":
                    // 労働時間設定レイヤ内検索条件クリア
                    workTimeSearchForm.reset();
                    $("#selectSettingYear").prop("disabled", true);
                    break;
                case "actionSearchView04":
                    // 労働時間設定レイヤ内検索処理
                    asOnClickView04SearchExecute();
                    break;
                case "actionInputResetView04":
                    // 労働時間設定レイヤ内入力リセット処理
                    isModified_view04 = false;
                    workTimeSettingForm.reset();
                    break;
            }
            window.setTimeout(function () {
                //100ミリ秒後にdisabledを解除
                $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
            }, 100);
        });

        // 上記イベント以外の設定を行わないためここで終了
        return false;
    }

    if (!$("#criteriaTable").length) {
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandShowLayer":
                //新規登録（コマンドリスト）
                asOnClickRegisterNewData();
                break;
            case "commandWarning":
                //警告設定（コマンドリスト）
                onClickCommandWarning();
                break;
            case "commandWarningSetting":
                //警告詳細設定（コマンドリスト）
                onClickCommandWarningSetting();
                break;
            case "commandWarningSelect":
                //警告詳細選択（コマンドリスト）
                onClickCommandWarningSelect();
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
            case "actionSearch":
                //検索（要求部その他）
                asOnClickSearchExecute();
                break;
            case "meisai_first":
            case "meisaiUnder_first":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "first");
                break;
            case "meisai_prev":
            case "meisaiUnder_prev":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "prev");
                break;
            case "meisai_next":
            case "meisaiUnder_next":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "next");
                break;
            case "meisai_last":
            case "meisaiUnder_last":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "last");
                break;
            case "actionResetInputView03":
                // 入力リセット（警告詳細設定）
                isModified_view03 = false;
                patternForm.reset();
                asToggleInsertPatternViewSetting();
                break;
            case "actionSave":
                // 更新処理
                asOnClickUpdateData();
                break;
            case "actionDelete":
                // 削除処理
                if (confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
                    asOnClickDeleteData();
                }
                break;
            case "view04SearchFormButton":
                // 労働時間設定検索処理
                var tmpFlg = true;
                if ($("#view04SearchArea").is(":visible")) {
                    tmpFlg = false;
                }
                asToggleView04SearchForm(tmpFlg);
                break;
            case "actionOpenLayer04":
                // 労働時間設定レイヤ表示処理
                asOnClickWorkTimeSetting();
                break;
            case "actionClearSearchView04":
                // 労働時間設定レイヤ内検索条件クリア
                workTimeSearchForm.reset();
                $("#selectSettingYear").prop("disabled", true);
                break;
            case "actionSearchView04":
                // 労働時間設定レイヤ内検索処理
                asOnClickView04SearchExecute();
                break;
            case "actionInputResetView04":
                // 労働時間設定レイヤ内入力リセット処理
                isModified_view04 = false;
                workTimeSettingForm.reset();
                break;
            case "actionTempSaveDelete":
                // 労働時間設定レイヤ：一時削除
                asOnClickTempSaveUpdate("9");
                break;
            case "actionTempSaveUpdate":
                // 労働時間設定レイヤ：一時保存
                asOnClickTempSaveUpdate("1");
                break;

        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });


    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=patternCodeMethod]", asChangePatternCodeMethod);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#meisai_page, #meisai_limit", function () {
        $("#meisaiUnder_page").val($("#meisai_page").val());
        $("#meisaiUnder_limit").val($("#meisai_limit").val());
        /*遷移開始*/
        asStartMeisaiPagination(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>の変更イベント(明細下部)
    $(document).on("change", "#meisaiUnder_page, #meisaiUnder_limit", function () {
        /*明細下部から明細上部へセレクトボックスの値を同期*/
        $("#meisai_page").val($("#meisaiUnder_page").val());
        $("#meisai_limit").val($("#meisaiUnder_limit").val());
        /*遷移開始*/
        asStartMeisaiPagination(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#meisai_page, #meisai_limit", function () {
        this.prevValue = this.value;
    });
    //明細部フォーム：パターン名称押下時
    $(document).on("click", ".pattern-name", function () {
        asOnClickPatternName($(this));
    });
    // 警告詳細設定レイヤ：入力内容変更時
    $(document).on("change", "#view03LayerContainer input", function () {
        isModified_view03 = true;
    });

    /*--------------------
     * 警告詳細設定レイヤイベント割り当て
     */
    $(document).on("change", "input[name='registerType']", function () {
        asToggleInsertPatternViewSetting();
    });

    /*--------------------
     * 労働時間設定検索部イベント割り当て
     */
    //検索部：登録方法の変更イベント
    //登録方法ラジオボタンで"通常登録"を選択している場合は、"複写元"行を表示する
    $(document).on("click", "input[name='workTimeRegisterType']", function () {
        if ($("input[name=workTimeRegisterType]:checked").val() === "0") {
            $(".tr_copyBase").hide();
        } else {
            $(".tr_copyBase").show();
        }
    });
    //検索部：設定条件の変更イベント
    $(document).on("change", "input[name='workTimeSettingType']", function () {
        if ($("input[name=workTimeSettingType]:checked").val() === "0") {
            $("#selectSettingYear").prop("disabled", true);
        } else {
            $("#selectSettingYear").prop("disabled", false);
        }
    });
    // 労働時間設：変更時
    $(document).on("change", "#view04Meisai input", function () {
        isModified_view04 = true;
    });
    // 一般労働時間設：変更時
    $(document).on("blur", "#view04NormalTable input", function () {
        asCalcView04InputSummary();
    });
    // 留学生労働時間設：変更時
    $(document).on("blur", "#view04InternationalTable input", function () {
        asCalcView04InputSummary();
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
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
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
    asChangePatternCodeMethod();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandShowLayer").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    aspit.closeLoadingWait();
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function afConfirmForPageClosing() { // jshint ignore:line

    return true;
}


/**
 * レイヤを非表示にする前に呼び出される処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @param vLayerLevel レイヤ階層値。１～３。
 * @returns {boolean} レイヤを非表示にする場合true、false時は中断
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    if (vLayerLevel === 1 && (isModified_view03 || isModified_view04)) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "警告詳細設定"))) {
            return false;
        }

        // 月労働時間の一時保存分を削除
        asDeleteTempSaveData(aspit.getFormData(patternForm, null, null));

    } else if (vLayerLevel === 2 && isModified_view04) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "労働時間設定"))) {
            return false;
        }
    }


    return true;
}

//----- 以下、画面固有関数

/**
 * 検索実行ボタン押下時処理。
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asOnClickSearchExecute() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidateSearchForm()) {
        return;
    }
    isModified_view03 = false;
    isModified_view04 = false;

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());

    //検索実行
    asSearchMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 明細部のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asStartMeisaiPagination(vObj, vPaginatorName) {
    var xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisaiForm()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
        }
        return;
    }
    //検索実行
    asSearchMeisai(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function afValidateSearchForm() {
    //コード：コードチェック(最大4桁)・大小比較チェック
    var patternCodeMethod = $(searchForm.patternCodeMethod).filter(":checked").val();
    aspit.modifyTrim($(searchForm.patternCodeFrom));
    aspit.modifyTrim($(searchForm.patternCodeTo));
    aspit.modifyTrim($(searchForm.patternNameSearch));
    var $patternCodeFrom = $(searchForm.patternCodeFrom);
    var $patternCodeTo = $(searchForm.patternCodeTo);
    var $patternNameSearch = $(searchForm.patternNameSearch);

    // パターンCD
    switch (patternCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($patternCodeFrom, "パターンコード", 4)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($patternCodeFrom, "パターンコード(開始)", 4)) {
                return false;
            }
            if (!aspit.validateNumericCode1($patternCodeTo, "パターンコード(終了)", 4)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($patternCodeFrom, $patternCodeTo, "パターンコード")) {
                return false;
            }
            break;
    }

    // パターン名称
    if (!aspit.validateMaxLength($patternNameSearch, "パターン名", 50)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function afValidateMeisaiForm() {
    //チェックOK
    return true;
}


/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asSearchMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "asSearchMeisai"
        , url: URL_LOAD_VIEW02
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
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 * @version Rev 20.1.24  No.19_017  警告機能追加(s-939、s-1006) by 川浪
 */
function asSearchMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode").val() - 0) {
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
 * asSearchMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asSearchMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * asSearchMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asSearchMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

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
 * 新規登録ボタン押下時処理。
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asOnClickRegisterNewData() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    $("#execMode").val(INSERT_PATTERN);

    //新規登録レイヤ表示
    asOpenView03Layer(aspit.getFormData(null, null, null));
}

/**
 * パターン名称リンク押下時処理。
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asOnClickPatternName(vObj) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    $("#execMode").val(UPDATE_PATTERN);
    $("#selectedPatternCode").val(vObj.data("patternCode"));
    $("#selectedPatternName").val(vObj.text());

    //パターンレイヤ表示
    asOpenView03Layer(aspit.getFormData(meisaiForm, null, null));
}


/**
 * 更新ボタン押下時処理。
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 * @version Rev 20.1.24  No.19_017  警告機能追加(s-939、s-1006) by 川浪
 */
function asOnClickUpdateData() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    // 入力チェック
    if (!afValidateUpdateDate()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_view03 = false;
    isModified_view04 = false;

    //更新実行
    asUpdateData(aspit.getFormData(patternForm, null, null));
}

/**
 * パターン更新時入力チェック
 * @returns {boolean}
 */
function afValidateUpdateDate() {
    var $patternCode = $("#patternCode");
    if ($patternCode.prop("type") !== "hidden") {
        if (!aspit.validateNotEmpty($patternCode, "パターンコード")) {
            return false;
        }
        if ($patternCode.is(":visible")) {
            if (!aspit.validateNumericCode1($patternCode, "パターンコード", 4)) {
                return false;
            }
        }
    }

    // パターン名
    var $patternName = $("#patternName");
    if (!aspit.validateNotEmpty($patternName, "パターン名")) {
        return false;
    }
    if (!aspit.validateMaxLength($patternName, "パターン名", 50)) {
        return false;
    }

    // 各種数値
    var i, j, maxLength;
    var $obj;
    var alignLoopLimit = 5;
    var $targetRowWorkLimitSet = $("#workLimitSettingKubun");
    if ($targetRowWorkLimitSet.val() === "1") {
        alignLoopLimit = 3;
    }

    for (i = 0; i <= 2; i++) {
        if (i === 0) {
            maxLength = 2;
        } else {
            maxLength = 3;
        }
        for (j = 0; j <= alignLoopLimit; j++) {
            $obj = $("#inputValue_" + i + "_" + j);
            if (!aspit.validateNotEmpty($obj, "時間・日数")) {
                return false;
            }
            if (!aspit.validateNumeric($obj, "時間・日数", maxLength, 0, 0, "")) {
                return false;
            }
            if (!aspit.validateHankaku($obj, "時間・日数", maxLength)) {
                return false;
            }

        }
    }

    alignLoopLimit = 2;
    if ($targetRowWorkLimitSet.val() === "1") {
        alignLoopLimit = 1;
    }
    for (i = 3; i <= 6; i++) {
        if (i === 5) {
            maxLength = 2;
        } else {
            maxLength = 3;
        }
        for (j = 0; j <= alignLoopLimit; j++) {
            $obj = $("#inputValue_" + i + "_" + j);
            if (!aspit.validateNotEmpty($obj, "時間・日数")) {
                return false;
            }
            if (!aspit.validateNumeric($obj, "時間・日数", maxLength, 0, 0, "")) {
                return false;
            }
            if (!aspit.validateHankaku($obj, "時間・日数", maxLength)) {
                return false;
            }
        }
    }

    for (i = 0; i <= 6; i++) {
        if (i <= 2) {
            maxLength = 3;
        } else {
            maxLength = 4;
        }
        for (j = 0; j <= 1; j++) {
            $obj = $("#inputValueOverTime_" + i + "_" + j);
            if (!aspit.validateNotEmpty($obj, "残業時間")) {
                return false;
            }
            if (!aspit.validateNumeric($obj, "残業時間", maxLength, 0, 0, "")) {
                return false;
            }
            if (!aspit.validateHankaku($obj, "残業時間", maxLength)) {
                return false;
            }
        }
    }

    // １ヶ月の残業時間警告 設定１～４
    for (i = 0; i < 4; i++) {
        var $targetSelectValueOver = $("#selectValueOverTimeSet_" + i);
        var $targetInputValueOver = $("#inputValueOverTimeSet_" + i);
        // 正の整数チェック ("○○時間"テキストボックス)
        if (!aspit.validateNumericCode1($targetInputValueOver, "１ヶ月の残業時間警告", 3)) {
            return false;
        }
        // 必須チェック ("○○時間"テキストボックス)
        if ($targetSelectValueOver.val() !== "0") {
            if (!aspit.validateNotEmpty($targetInputValueOver, "１ヶ月の残業時間警告")) {
                return false;
            }
        }
        // 必須チェック ("○○日まで"セレクトボックス)
        if ($targetInputValueOver.val() !== "") {
            if (!aspit.validateNumericCode1($targetSelectValueOver, "１ヶ月の残業時間警告", 2)) {
                return false;
            }
        }
    }

    // １ヶ月の残業時間警告 設定１～４のうち設定値有りのもの(セレクトもテキストも空白ではない設定)のみを抽出する。
    var overTimeSet_CheckList = [];
    for (i = 0; i < 4; i++) {
        var $targetSelect = $("#selectValueOverTimeSet_" + i);
        var $targetText = $("#inputValueOverTimeSet_" + i);
        if ($targetSelect.val() > 0 && $targetText.val() > 0) {
            overTimeSet_CheckList.push({
                "$targetSelect": $targetSelect
                , "$targetText": $targetText
            });
        }
    }

    // １ヶ月の残業時間警告 設定１～４ (大小チェック) (※設定値無し(空白値)の行を除く)
    for (i = 0; i < overTimeSet_CheckList.length - 1; i++) {
        // 日付セレクト
        var $targetFrom = overTimeSet_CheckList[i].$targetSelect;
        var $targetTo = overTimeSet_CheckList[i + 1].$targetSelect;
        if ($targetFrom.val() > 0 && $targetTo.val() > 0) {
            if (!asValidateCompareNumeric($targetFrom, $targetTo, "日にち")) {
                return false;
            }
        }
        // 時間テキスト
        $targetFrom = overTimeSet_CheckList[i].$targetText;
        $targetTo = overTimeSet_CheckList[i + 1].$targetText;
        if ($targetFrom.val() > 0 && $targetTo.val() > 0) {
            if (!asValidateCompareNumeric($targetFrom, $targetTo, "時間")) {
                return false;
            }
        }
    }

    return true;
}

/**
 * セレクトボックス値およびテキスト値の大小比較（数値順）を行う
 * 共通であるaspit.validateCompareNumericを使用しなかった理由は以下2点。
 * ・共通ではイコールを含まない「＞」NGのチェックだが、イコールを含む「≧」NGのチェックとしたかった為
 * ・文言を個別で用意したかったため
 *
 * @param {object}  $target1 : 判定対象要素１。
 * @param {object}  $target2 : 判定対象要素２。
 * @param {string}  name     : 判定対象の名称。
 * @returns {boolean} 妥当な場合true。いずれかが未入力の場合もtrue。
 */
function asValidateCompareNumeric($target1, $target2, name) {
    var value1 = $target1.val();
    var value2 = $target2.val();
    if (value1 === "" || value2 === "") {
        return true;
    }
    if (value1 - 0 >= value2 - 0) {
        alert("設定１～４の" + name + "は昇順で入力してください。");
        aspit.setFocus($target2);
        return false;
    }
    return true;
}

/**
 * 更新ボタン押下時処理。
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asOnClickDeleteData() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //更新実行
    $("#view03execMode").val(DELETE_PATTERN);
    asUpdateData(aspit.getFormData(patternForm, null, null));
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 * @version Rev 20.1.24  No.19_017  警告機能追加(s-939、s-1006) by 川浪
 */
function asUpdateData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideView03Message();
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
            asShowView03Message(json.resultMessage);

            //入力部・入力リセット非表示化
            $("#actionResetInputView03").hide();
            $("#view03Meisai").hide();
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowView03Message(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            // 明細表示済みの場合
            if ($("#meisaiForm").length > 0) {
                // 検索条件入力部非表示化
                asToggleSearchBlock(false);
                // 再検索処理
                asSearchMeisai(aspit.getFormData(searchForm, null, null));
            }
        }
    });
}

/**
 * パターン情報レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asOpenView03Layer(vData) {
    isModified_view03 = false;
    isModified_view04 = false;

    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asOpenView03Layer"
        , url: URL_LOAD_VIEW03
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel, 10, 10);

            // 新規登録時の表示制御
            asToggleInsertPatternViewSetting();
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
 * 新規登録時のパターン登録レイヤ表示制御処理。
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asToggleInsertPatternViewSetting() {
    var $patternCode = $("#patternCode");
    var $patternCodeLabel = $("#patternCodeLabel");

    if ($("input[name=registerType]:checked").val() === "0") {
        $patternCode.hide();
        $patternCode.val("0");
        $patternCodeLabel.text("企業基本設定");
    } else {
        if ($patternCode.attr("type") === "text") {
            $patternCode.val("");
            $patternCode.show();
        }
        $patternCodeLabel.text("パターンCD");
    }
}

/**
 * 労働時間設定ボタン押下時処理。
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asOnClickWorkTimeSetting() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //新規登録レイヤ表示
    asOpenView04Layer(aspit.getFormData($("#patternForm").toArray(), null, null));
}

/**
 * 月／労働時間設定レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asOpenView04Layer(vData) {
    isModified_view04 = false;

    var xLayerLevel = 2;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel2Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container"
        , name: "asOpenView04Layer"
        , url: URL_LOAD_VIEW04
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel, 20, 20);

            //クッキー値の適用
            $("#settingTypeNormal").prop("checked", aspit.loadCookie("settingTypeNormal", "1") === "1");
            $("#settingTypeInternational").prop("checked", aspit.loadCookie("settingTypeInternational", "1") === "1");
            var radioNo = aspit.loadCookie("workTimeSettingType", 0);
            $("#worktimesettingtype-" + radioNo).prop("checked", true);
            if (radioNo === "1") {
                $("#selectSettingYear").prop("disabled", false);
            }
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
 * 月／労働時間設定レイヤ検索イベント。
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asOnClickView04SearchExecute() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    // 入力検索条件を検証する
    // 出力内容
    if (!($("input[name='settingTypeNormal']:checked").val() === "1" || $("input[name='settingTypeInternational']:checked").val() === "1")) {
        alert("チェックボックスに１つ以上チェックしてください。");
        return false;
    }

    // 選択年度
    var $checkedWorkTimeSettingType = $("input[name='workTimeSettingType']:checked");
    var $selectedCopyBaseYear = $("#copyBaseYear option:selected");
    if ($("input[name='workTimeRegisterType']:checked").val() === "1") {
        // 複写時のみ
        if (($checkedWorkTimeSettingType.val() === WORK_TIME_SETTING_YEAR && $selectedCopyBaseYear.val() === $("#selectSettingYear option:selected").val()) ||
            ($checkedWorkTimeSettingType.val() === WORK_TIME_SETTING_BASIC && $selectedCopyBaseYear.val() === "0")
        ) {
            alert("複写元と複写先は、異なる設定を選択してください。");
            return false;
        }
    }

    //クッキー値保存
    aspit.saveCookie("settingTypeNormal", $("input[name=settingTypeNormal]").is(":checked") ? "1" : 0);
    aspit.saveCookie("settingTypeInternational", $("input[name=settingTypeInternational]").is(":checked") ? "1" : 0);
    aspit.saveCookie("workTimeSettingType", $("input[name=workTimeSettingType]:checked").val());

    //検索実行
    asSearchView04Meisai(aspit.getFormData($("#workTimeSearchForm").toArray(), null, null));
}

/**
 * 月／労働時間設定レイヤ検索処理。
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asSearchView04Meisai(vData) {
    isModified_view04 = false;

    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#view04resultContainer").empty().hide();
    asHideView04Message();
    //Ajax呼び出し
    aspit.load({
        selector: "#view04resultContainer"
        , name: "asSearchView04Meisai"
        , url: URL_LOAD_VIEW05
        , data: vData
        , success: asSearchView04Meisai_success
        , error: asSearchView04Meisai_error
        , complete: asSearchView04Meisai_complete
    });
}

/**
 * asSearchView04Meisaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asSearchView04Meisai_success(responseText, textStatus, jqXHR) {
    switch ($("#view04resultCode").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#view04resultContainer").show();
            break;
        default: //CODE_DB_ERROR
            asShowView04Message(getAspitMessage(CODE_DB_ERROR));
            break;
    }

    // 各時間の合計を計算
    asCalcView04InputSummary();
}

/**
 * asSearchView04Meisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asSearchView04Meisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowView04Message(getAspitMessage(CODE_DB_ERROR));
}

/**
 * asSearchView04Meisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 * @version Rev 20.1.24  No.19_017  警告機能追加(s-939、s-1006) by 川浪
 */
function asSearchView04Meisai_complete(responseText, textStatus, jqXHR) {
    //　検索条件入力部非表示化
    asToggleView04SearchForm(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 労働時間合計算出処理
 */
function asCalcView04InputSummary() {
    // 一般
    for (var i = 0; i < 6; i++) {
        var $inputNormalValue_sum = $("#inputNormalValue_sum_" + i);
        $inputNormalValue_sum.text("0");
    }
    $("#view04NormalTable input").each(function () {
        var key = $(this).prop("name").substr(-1, 1);
        var $inputNormalValue_sum = $("#inputNormalValue_sum_" + key);

        // 不正値の場合は対応する集計エリアを空文字にする
        if (!aspit.isValidNumericCode($(this).val()) || !aspit.notEmpty(aspit.trim($(this).val()))) {
            $inputNormalValue_sum.text("");
            return true;  //.eachループ継続
        }
        // 対象の集計エリアで不正値が１つも無い場合にのみ加算処理を行う
        if (aspit.notEmpty($inputNormalValue_sum.text())) {
            var val = $(this).val() - 0;
            $inputNormalValue_sum.text($inputNormalValue_sum.text() - 0 + val);
        }
    });

    // 留学生
    $("#inputInternationalValue_sum_0").text("0");
    $("#inputInternationalValue_sum_2").text("0");
    $("#inputInternationalValue_sum_4").text("0");
    $("#view04InternationalTable input").each(function () {
        var key = $(this).prop("name").substr(-1, 1);
        var $inputInternationalValue_sum = $("#inputInternationalValue_sum_" + key);

        // 不正値の場合は対応する集計エリアを空文字にする
        if (!aspit.isValidNumericCode($(this).val()) || !aspit.notEmpty(aspit.trim($(this).val()))) {
            $inputInternationalValue_sum.text("");
            return true;  //.eachループ継続
        }
        // 対象の集計エリアで不正値が１つも無い場合にのみ加算処理を行う
        if (aspit.notEmpty($inputInternationalValue_sum.text())) {
            var val = $(this).val() - 0;
            $inputInternationalValue_sum.text($inputInternationalValue_sum.text() - 0 + val);
        }
    });

}

/**
 * 労働時間設定検索条件開閉処理
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asToggleView04SearchForm(vFlg) {
    if (vFlg !== false) {
        vFlg = true;
    }

    if (vFlg) {
        $("#view04SearchArea").show();
        $("#view04SearchFormButton").text("▲");
    } else {
        $("#view04SearchArea").hide();
        $("#view04SearchFormButton").text("▼");
    }
}

/**
 * コード・指定方法の変更時処理。
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asChangePatternCodeMethod() {
    var $patternCodeRangeArea = $("#patternCodeRangeArea");
    switch ($(searchForm.patternCodeMethod).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.patternCodeFrom).prop("disabled", false);
            $(searchForm.patternCodeTo).prop("disabled", true);
            $patternCodeRangeArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.patternCodeFrom).prop("disabled", false);
            $(searchForm.patternCodeTo).prop("disabled", false);
            $patternCodeRangeArea.show();
            break;
    }
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asShowView03Message(vMessage) {
    $("#view03MessageText").html(aspit.lfToBr(vMessage));
    $("#view03MessageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asHideView03Message() {
    $("#view03MessageText").empty();
    $("#view03MessageContainer").addClass("display-none");
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asShowView04Message(vMessage) {
    $("#view04messageText").html(aspit.lfToBr(vMessage));
    $("#view04messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asHideView04Message() {
    $("#view04messageText").empty();
    $("#view04messageContainer").addClass("display-none");
}

/**
 * ／労働時間設定レイヤ一時保存・削除ボタン押下時処理
 *
 * @param vExecuteType
 */
function asOnClickTempSaveUpdate(vExecuteType) {
    // 入力チェック
    if (!afValidateTempSaveUpdate()) {
        return;
    }

    // 処理モードの変更
    $("#hidTempSaveType").val(vExecuteType);

    // 一時保存・削除処理。
    asUpdateTempSaveData(aspit.getFormData(workTimeSettingForm, null, null));
}

/**
 * 労働時間設定レイヤ一時保存時入力チェック
 * @returns {boolean}
 */
function afValidateTempSaveUpdate() {
    // 判定ﾌﾗｸﾞ
    var ret = true;

    $("#view04NormalTable, #view04InternationalTable").find("input[type=text]").each(function () {
        if (!aspit.validateNotEmpty($(this), "月の労働時間")) {
            ret = false;
            return ret;
        }
        if (!aspit.validateNumericCode0($(this), "月の労働時間", 3)) {
            ret = false;
            return ret;
        }
    });

    return ret;
}

/*
* 月／労働時間設定レイヤ一時保存・削除処理。
*
* @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
*/
function asUpdateTempSaveData(vData) {
    //一番上にスクロールさせる
    aspit.scrollTop();

    // 編集ﾌﾗｸﾞの更新
    isModified_view03 = true;
    isModified_view04 = false;

    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#view04resultContainer").empty().hide();
    asHideView04Message();
    //Ajax呼び出し
    aspit.ajaxJSON({
        selector: "#view04resultContainer"
        , name: "asSearchView04Meisai"
        , url: URL_UPDATE_TEMP_DATA
        , data: vData
        , success: function (jsonData) {
            asShowView04Message(jsonData["resultMessage"]);
        }
        , error: function () {
            //Ajaxエラー
            asShowView04Message(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //　検索条件入力部非表示化
            asToggleView04SearchForm(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 警告設定コマンドボタン押下時処理
 */
function onClickCommandWarning() {
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmfl30" + urlString);
    $movePageForm.submit();
}

/**
 * 警告詳細設定コマンドボタン押下時処理
 */
function onClickCommandWarningSetting() {
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmfl31" + urlString);
    $movePageForm.submit();
}

/**
 * 警告詳細選択コマンドボタン押下時処理
 */
function onClickCommandWarningSelect() {
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmfl32" + urlString);
    $movePageForm.submit();
}

/*
* 未保存でパターン登録レイヤを閉じる場合に、労働時間の一時保存データを削除する
*
* @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
*/
function asDeleteTempSaveData(vData) {

    //処理待ち画像表示
    aspit.openLoadingWait();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asDeleteTempSaveData"
        , url: URL_DELETE_TEMP_DATA
        , data: vData
        , success: function (json) { // 正常系処理
            console.log(json["resultMessage"]);
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

