/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_LAYER_KINTAI_DATA_MIGRATION_RESERVATION: false */
/*global URL_INSERT_RESERVATION: false */
/*global URL_UPDATE_RESERVATION: false */
/*global URL_DELETE_RESERVATION: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} kigyoCodeFrom
 * @property {Object} kigyoCodeTo
 * @property {Object} kigyoCodeMethod
 * @property {Object} pageLimit
 * @property {Object} migrationCondition
 * @property {Object} displayOrder
 * @property {Object} reserved
 * @property {Object} unreserved
 */

/**
 * 予約設定フォームの要素定義
 *
 * @typedef {Object} layerForm_loadLayerKintaiDataMigrationReservation
 */

/**
 * 「勤怠データ移行」画面用JavaScriptファイル
 *
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
 */

//DateObj
var dateTargetDate;
var dateTargetDateForInsertForm;
//編集フラグ
//セレクトボックス用のDeferredインタフェース

//定数
//処理区分
var SHORI_KUBUN_INSERT = "1"; //登録
var SHORI_KUBUN_UPDATE = "2"; //更新

//region 共通定義の上書き関数

/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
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
            case "img_targetDate_calender":
                //予約日時（抽出条件コンテンツ・カレンダー）
                dateTargetDate.openCalendar();
                break;
            case "img_targetDateForInsertForm_calender":
                //予約日時（予約設定レイヤ・カレンダー）
                dateTargetDateForInsertForm.openCalendar();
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
            case "actionInsert_loadLayerKintaiDataMigrationReservation":
                //登録（予約設定レイヤ）
                asOnClick_insertReservation();
                break;
            case "actionUpdate_loadLayerKintaiDataMigrationReservation":
                //更新（予約設定レイヤ）
                asOnClick_updateReservation();
                break;
            case "actionDelete_loadLayerKintaiDataMigrationReservation":
                //削除（予約設定レイヤ）
                asOnClick_deleteReservation();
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
    dateTargetDate = aspit.getDateObj("targetDate", "予約日時");
    dateTargetDate.minYear = MIN_YEAR;
    dateTargetDate.maxYear = MAX_YEAR;
    dateTargetDate.layerLevel = 1;
    dateTargetDateForInsertForm = aspit.getDateObj("targetDateForInsertForm", "予約日時");
    dateTargetDateForInsertForm.minYear = MIN_YEAR;
    dateTargetDateForInsertForm.maxYear = MAX_YEAR;
    dateTargetDateForInsertForm.layerLevel = 2; //予約設定レイヤがレベル1なので2とする

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    /*--------------------
     * 検索レイヤ表示用
     */

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：企業コード・指定方法
    $(document).on("change", "#searchForm input[name=kigyoCodeMethod]", asChangeKigyoCodeMethod);
    //検索フォーム：予約日時
    $(document).on("change", "#targetDate_Y, #targetDate_M, #targetDate_D", dateTargetDate.setWeekName);
    //検索フォーム：データ移行状況
    $(document).on("change", "#searchForm input[name=migrationCondition]", asChangeMigrationCondition);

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
    //明細部：企業コード、企業名称リンク押下時イベント
    $(document).on("click", ".link-text", function () {
        asOnClick_loadLayerKintaiDataMigrationReservation(this.id);
    });

    /*--------------------
     * 予約設定レイヤイベント割り当て
     */
    //予約設定レイヤ：予約日
    $(document).on("change", "#targetDateForInsertForm_Y, #targetDateForInsertForm_M, #targetDateForInsertForm_D", dateTargetDateForInsertForm.setWeekName);

    return true;
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書き★
 *
 * @param vResetFlg リセット時のみtrue
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }

    //クッキー値の適用(表示件数、企業コード(指定方法)、データ移行状況、表示順)
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit_tbf340", "15"));
    $(searchForm.kigyoCodeMethod).val([aspit.loadCookie("kigyoCodeMethod", "1")]);
    $(searchForm.migrationCondition).val([aspit.loadCookie("migrationCondition", "0")]);
    $(searchForm.displayOrder).val([aspit.loadCookie("displayOrder", "0")]);

    //表示制御
    asToggleSearchBlock(true);
    asChangeKigyoCodeMethod();
    asChangeMigrationCondition();
    dateTargetDate.setWeekName();

    //処理待ち画像非表示
    aspit.closeLoadingWait();
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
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
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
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
 * 企業コード・指定方法の変更時処理。
 *
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
 */
function asChangeKigyoCodeMethod() {
    switch ($(searchForm.kigyoCodeMethod).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.kigyoCodeTo).prop("disabled", true);
            break;
        case "4":
            //範囲指定
            $(searchForm.kigyoCodeTo).prop("disabled", false);
            break;
    }
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

/**
 * データ移行状況の変更時処理。
 *
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
 */
function asChangeMigrationCondition() {
    var $reserved = $("#reserved");
    var $unreserved = $("#unreserved");

    switch ($(searchForm.migrationCondition).filter(":checked").val()) {
        case "0": //全て
        case "2": //移行完了
            $reserved.prop("disabled", true);
            $unreserved.prop("disabled", true);
            break;
        case "1": //移行未完了
            $reserved.prop("disabled", false);
            $unreserved.prop("disabled", false);
            break;
    }
}

//endregion

//region loadMeisai用の関数

/**
 * 検索ボタン押下時処理。
 *
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
 */
function asOnClick_loadMeisai() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadMeisai()) {
        return;
    }

    //クッキー値保存(表示件数、企業コード(指定方法)、データ移行状況、表示順)
    aspit.saveCookie("pageLimit_tbf340", $(searchForm.pageLimit).val());
    aspit.saveCookie("kigyoCodeMethod", $(searchForm.kigyoCodeMethod).filter(":checked").val());
    aspit.saveCookie("migrationCondition", $(searchForm.migrationCondition).filter(":checked").val());
    aspit.saveCookie("displayOrder", $(searchForm.displayOrder).filter(":checked").val());

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
 */
function afValidate_loadMeisai() {
    //企業コード：コードチェック(最大8桁)・大小比較チェック
    var kigyoCodeMethod = $(searchForm.kigyoCodeMethod).filter(":checked").val();
    var $kigyoCodeFrom = $(searchForm.kigyoCodeFrom);
    var $kigyoCodeTo = $(searchForm.kigyoCodeTo);
    switch (kigyoCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($kigyoCodeFrom, "企業コード", 8)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($kigyoCodeFrom, "企業コード(開始)", 8)) {
                return false;
            }
            if (!aspit.validateNumericCode1($kigyoCodeTo, "企業コード(終了)", 8)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($kigyoCodeFrom, $kigyoCodeTo, "企業コード")) {
                return false;
            }
            break;
    }

    //予約日の妥当性チェック
    if (!aspit.validateDateByPrefix("targetDate", "予約日")) {
        return false;
    }

    //移行未完了の未選択チェック
    if ($(searchForm.migrationCondition).filter(":checked").val() === "1") {
        if ($(searchForm.reserved).filter(":checked").val() !== "1" && $(searchForm.unreserved).filter(":checked").val() !== "1") {
            alert("予約の有無を１つ以上選択してください。");
            aspit.setFocus($(searchForm.reserved));
            return false;
        }
    }

    //企業名称：シングルクォート「'」、ダブルクォート「"」を除去
    var $kigyoName = $("#kigyoName");
    $kigyoName.val(aspit.removeQuote($kigyoName.val()));

    //チェックOK
    return true;
}

/**
 * loadMeisai用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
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
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
 */
function afValidateMeisai_loadMeisai() {
    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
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
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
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
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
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
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
 */
function as_loadMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region loadLayerKintaiDataMigrationReservation用の関数

/**
 * 企業コード・企業名称リンク押下時処理。
 *
 * @param vIdx 行インデックス
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
 */
function asOnClick_loadLayerKintaiDataMigrationReservation(vIdx) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    var xMergeData = [
        {"name": "kigyoCode", "value": $("#kigyoCode_" + vIdx).val()}
        ,
        {"name": "kigyoName", "value": $("#kigyoName_" + vIdx).val()}
        ,
        {"name": "reserveDate", "value": $("#reserveDate_" + vIdx).val()}
        ,
        {"name": "reserveTime", "value": $("#reserveTime_" + vIdx).val()}
        ,
        {"name": "reserveNo", "value": $("#reserveNo_" + vIdx).val()}
        ,
        {"name": "recentDataMigrationStatus", "value": $("#recentDataMigrationStatus_" + vIdx).val()}
        ,
        {"name": "pastDataMigrationStatus", "value": $("#pastDataMigrationStatus_" + vIdx).val()}
        ,
        {"name": "kintaiUseKubun", "value": $("#kintaiUseKubun_" + vIdx).val()}
    ];

    //勤怠データ移行予約設定レイヤ表示
    as_loadLayerKintaiDataMigrationReservation(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 勤怠データ移行予約設定レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
 */
function as_loadLayerKintaiDataMigrationReservation(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerKintaiDataMigrationReservation"
        , url: URL_LOAD_LAYER_KINTAI_DATA_MIGRATION_RESERVATION
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            dateTargetDateForInsertForm.setWeekName();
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

//endregion

//region insertReservation用の関数

/**
 * 登録ボタン押下時処理。
 *
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
 */
function asOnClick_insertReservation() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_reservation(SHORI_KUBUN_INSERT)) {
        return;
    }

    if (!confirm(getAspitMessage(CODE_CONFIRM_INSERT))) {
        return;
    }

    //登録実行
    as_insertReservation(aspit.getFormData(layerForm_loadLayerKintaiDataMigrationReservation, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @param vKbn 処理区分 1:登録、2:更新
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
 */
function afValidate_reservation(vKbn) {
    var $targetDateForInsertForm_Y = $("#targetDateForInsertForm_Y");
    var $targetDateForInsertForm_M = $("#targetDateForInsertForm_M");
    var $targetDateForInsertForm_D = $("#targetDateForInsertForm_D");
    var $targetTimeForInsertForm = $("#targetTimeForInsertForm");
    var $pastDataMigrationStatus = $("#pastDataMigrationStatus");

    //予約日≦システム日付チェック
    var xCheckDate = new Date();
    var dt2 = new Date();
    var dt3 = new Date();
    dt2.setDate(dt2.getDate() + 2);
    dt3.setDate(dt3.getDate() + 3);
    var xAfterDay2 = dt2.getFullYear() + "/" + ("00" + (dt2.getMonth() + 1)).slice(-2) + "/" + ("00" + dt2.getDate()).slice(-2);
    var xAfterDay3 = dt3.getFullYear() + "/" + ("00" + (dt3.getMonth() + 1)).slice(-2) + "/" + ("00" + dt3.getDate()).slice(-2);
    if (vKbn === SHORI_KUBUN_INSERT) {
        //登録の場合
        var xDateInsert = $targetDateForInsertForm_Y.val() + "/" + $targetDateForInsertForm_M.val() + "/" + $targetDateForInsertForm_D.val();
        if (xDateInsert < xAfterDay3) {
            alert("予約日は（" + xAfterDay3 + "）以降を指定してください。");
            aspit.setFocus($targetDateForInsertForm_D);
            return false;
        }
    } else if (vKbn === SHORI_KUBUN_UPDATE && $pastDataMigrationStatus.val() !== "1") {
        //更新の場合
        var xDateUpdate = $targetDateForInsertForm_Y.val() + "/" + $targetDateForInsertForm_M.val() + "/" + $targetDateForInsertForm_D.val();
        if (xDateUpdate < xAfterDay2) {
            alert("予約日は（" + xAfterDay2 + "）以降を指定してください。");
            aspit.setFocus($targetDateForInsertForm_D);
            return false;
        }
    }

    //予約日の妥当性チェック
    if (!aspit.validateDateByPrefix("targetDateForInsertForm", "予約日")) {
        return false;
    }

    //予約時刻の必須チェック
    if ($targetTimeForInsertForm.val() === "") {
        alert("予約時刻を指定してください。");
        aspit.setFocus($targetTimeForInsertForm);
        return false;
    }

    if (vKbn === SHORI_KUBUN_UPDATE) {
        //更新の場合
        var xDateF = new Date($targetDateForInsertForm_Y.val() + "/" + $targetDateForInsertForm_M.val() + "/" + $targetDateForInsertForm_D.val() + " 00:00:00");
        var xDateT = new Date($targetDateForInsertForm_Y.val() + "/" + $targetDateForInsertForm_M.val() + "/" + $targetDateForInsertForm_D.val() + " 23:59:59");
        if (xDateF <= xCheckDate && xDateT >= xCheckDate && $pastDataMigrationStatus.val() === "1") {
            //当日を指定かつ過去データ移行済みの場合
            var xDate = new Date($targetDateForInsertForm_Y.val() + "/" + $targetDateForInsertForm_M.val() + "/" + $targetDateForInsertForm_D.val() + " " + ("00" + $targetTimeForInsertForm.val()).slice(-2) + ":00:00");
            xCheckDate.setHours(xCheckDate.getHours() + 3);
            if (xDate <= xCheckDate) {
                //3時間以上空けていない場合はチェックNG
                alert("当日の予約変更の場合は3時間以上空けてください。");
                aspit.setFocus($targetTimeForInsertForm);
                return false;
            }
        }
    }

    //チェックOK
    return true;
}

/**
 * 登録実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
 */
function as_insertReservation(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_insertReservation"
        , url: URL_INSERT_RESERVATION
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} checkError
             * @property {string} resultMessage
             */
            if (json.checkError === "1") {
                alert(json.resultMessage);
                aspit.setFocus($("#targetDateForInsertForm_D"));
            } else {
                aspit.closeLayer(xLayerLevel);
                asShowMainMessage(json.resultMessage);
                //検索条件入力部非表示化
                asToggleSearchBlock(false);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region updateReservation用の関数

/**
 * 更新ボタン押下時処理。
 *
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
 */
function asOnClick_updateReservation() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_reservation(SHORI_KUBUN_UPDATE)) {
        return;
    }

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    //更新実行
    as_updateReservation(aspit.getFormData(layerForm_loadLayerKintaiDataMigrationReservation, null, null));
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
 */
function as_updateReservation(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateReservation"
        , url: URL_UPDATE_RESERVATION
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} checkError
             * @property {string} resultMessage
             */
            if (json.checkError === "1") {
                alert(json.resultMessage);
                aspit.setFocus($("#targetDateForInsertForm_D"));
            } else {
                aspit.closeLayer(xLayerLevel);
                asShowMainMessage(json.resultMessage);
                //検索条件入力部非表示化
                asToggleSearchBlock(false);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region deleteReservation用の関数

/**
 * 削除ボタン押下時処理。
 *
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
 */
function asOnClick_deleteReservation() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }

    //削除実行
    as_deleteReservation(aspit.getFormData(layerForm_loadLayerKintaiDataMigrationReservation, null, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.11.1  No.18_046 勤怠データ移行プログラム構築 新規作成 by 岩武
 */
function as_deleteReservation(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteReservation"
        , url: URL_DELETE_RESERVATION
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            aspit.closeLayer(xLayerLevel);
            asShowMainMessage(json.resultMessage);
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
