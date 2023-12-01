/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global patternForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_LAYER_PATTERN_SETTING: false */
/*global URL_UPDATE: false */
/*global INSERT_PATTERN: false */
/*global UPDATE_PATTERN: false */
/*global DELETE_PATTERN: false */
/*global IS_POPUP: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} patternCodeMethod
 * @property {Object} patternCodeFrom
 * @property {Object} patternCodeTo
 * @property {Object} patternName
 */

/**
 * 変形労働パターン設定フォームの要素定義
 *
 * @typedef {Object} patternForm
 * @property {Object} patternCode
 * @property {Object} patternName
 */

/**
 * 「変形労働パターン設定」画面用JavaScriptファイル
 *
 * @version Rev 19.1.4  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 * @version  Rev 23.10.30 V2A9-371 勤怠管理 変形労働設定の追加改修（s-1165） by 松本
 */

//DateObj
//セレクトボックス用のDeferredインタフェース
//編集フラグ
let isModified_layerPatternSetting;
//画面遷移用URL文字列
const isPopupUrlString = IS_POPUP ? "?popup=1" : "";

//----- 共通定義の上書き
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
            case "commandChangeWorkSetting":
                //変形労働基本設定（コマンドリスト）
                onClickCommandChangeWorkSetting();
                break;
            case "commandChangeWorkPatternSetting":
                //変形労働パターン設定（コマンドリスト）
                onClickCommandChangeWorkPatternSetting();
                break;
            case "commandChangeWorkPatternSelect":
                //変形労働パターン選択（コマンドリスト）
                onClickCommandChangeWorkPatternSelect();
                break;
            case "commandInsert":
                //パターン新規登録（コマンドリスト）
                asOnClickRegisterNewData();
                break;
            case "commandKintaiMaster":
                //勤怠基本マスタ（コマンドリスト）
                onClickCommandKintaiMaster();
                break;
            case "commandWarningSetting":
                //警告設定（コマンドリスト）
                onClickCommandWarningSetting();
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
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "first");
                break;
            case "meisai_prev":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "prev");
                break;
            case "meisai_next":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "next");
                break;
            case "meisai_last":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "last");
                break;
            case "actionResetPatternSettingLayer":
                //入力リセット（変形労働パターン設定）
                isModified_layerPatternSetting = false;
                patternForm.reset();
                break;
            case "fixedTimeCalculate":
                //所定時間計算処理
                asCalculateFixedTime();
                break;
            case "loadTabNendo_1":
                asOnClick_loadTab(1);
                break;
            case "loadTabNendo_2":
                asOnClick_loadTab(2);
                break;
            case "loadTabNendo_3":
                asOnClick_loadTab(3);
                break;
            case "actionSave":
                //更新処理
                asOnClickUpdateData();
                break;
            case "actionDelete":
                //削除処理
                if (confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
                    asOnClickDeleteData();
                }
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
        asStartMeisaiPagination(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#meisai_page, #meisai_limit", function () {
        this.prevValue = this.value;
    });
    //明細部フォーム：パターン名押下時
    $(document).on("click", ".pattern-name", function () {
        asOnClickPatternName($(this));
    });
    // 変形労働パターン設定レイヤ：入力内容変更時
    $(document).on("change", "#patternSettingLayerContainer input", function () {
        isModified_layerPatternSetting = true;
    });

    /*--------------------
     * 変形労働パターン設定レイヤイベント割り当て
     */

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
    $("#patterncodemethod-" + aspit.loadCookie("patternCodeMethod", 1)).prop("checked", true);
    //表示制御
    asToggleSearchBlock(true);
    asChangePatternCodeMethod();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandInsert").removeClass("display-none");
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
    if (vLayerLevel === 1 && (isModified_layerPatternSetting)) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "変形労働パターン設定"))) {
            return false;
        }
    }

    return true;
}

//----- 以下、画面固有関数

/**
 * 検索実行ボタン押下時処理。
 *
 */
function asOnClickSearchExecute() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidateSearchForm()) {
        return;
    }
    isModified_layerPatternSetting = false;

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("patternCodeMethod", $("input[name=patternCodeMethod]:checked").val());
    //検索実行
    asSearchMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 明細部のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartMeisaiPagination(vObj, vPaginatorName) {
    const xPrevValue = vObj.prevValue;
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
 */
function afValidateSearchForm() {
    const $patternCodeFrom = $(searchForm.patternCodeFrom);
    const $patternCodeTo = $(searchForm.patternCodeTo);
    const $patternName = $(searchForm.patternName);
    //パターンコード：数値チェック(4,0)
    if (!aspit.validateNumericCode1($patternCodeFrom, "パターンコード(From)", 4)) {
        return false;
    }
    if ($(searchForm.patternCodeMethod).filter(":checked").val() === "4") {
        //範囲指定
        if (!aspit.validateNumericCode1($patternCodeTo, "パターンコード(To)", 4)) {
            return false;
        }
        //パターンコード：大小比較チェック
        if (!aspit.validateCompareNumeric($patternCodeFrom, $patternCodeTo, "パターンコード")) {
            return false;
        }
    }
    //パターン名：最大長チェック
    if (!aspit.validateMaxLength($patternName, "パターン名", 50)) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisaiForm() {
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
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "asSearchMeisai"
        , url: URL_LOAD_MEISAI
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
 */
function asOnClickRegisterNewData() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    $("#execMode").val(INSERT_PATTERN);

    //変形労働パターン設定レイヤ表示
    asOpenPatternSettingLayer(aspit.getFormData(null, null, null));
}

/**
 * パターン名リンク押下時処理。
 *
 */
function asOnClickPatternName(vObj) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    $("#execMode").val(UPDATE_PATTERN);
    $("#selectedPatternCode").val(vObj.find(".selectedPatternCode").val());
    $("#selectedPatternName").val(vObj.find(".selectedPatternName").val());

    //変形労働パターン設定レイヤ表示
    asOpenPatternSettingLayer(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 年度タブ押下時処理。
 *
 */
function asOnClick_loadTab(vMode) {
    const xLoadTabNendo_1 = $("#loadTabNendo_1");
    const xLoadTabNendo_2 = $("#loadTabNendo_2");
    const xLoadTabNendo_3 = $("#loadTabNendo_3");
    const xCriteriaTabContent_1 = $("#criteriaTabContent_1");
    const xCriteriaTabContent_2 = $("#criteriaTabContent_2");
    const xCriteriaTabContent_3 = $("#criteriaTabContent_3");
    xLoadTabNendo_1.removeClass("tab-on");
    xLoadTabNendo_2.removeClass("tab-on");
    xLoadTabNendo_3.removeClass("tab-on");
    switch (vMode) {
        case 1:
            xLoadTabNendo_1.addClass("tab-on");
            xLoadTabNendo_1.css("color", "black");
            xLoadTabNendo_2.css("color", "gray");
            xLoadTabNendo_3.css("color", "gray");

            xCriteriaTabContent_1.removeClass("display-none");
            xCriteriaTabContent_2.addClass("display-none");
            xCriteriaTabContent_3.addClass("display-none");
            break;
        case 2:
            xLoadTabNendo_2.addClass("tab-on");
            xLoadTabNendo_1.css("color", "gray");
            xLoadTabNendo_2.css("color", "black");
            xLoadTabNendo_3.css("color", "gray");

            xCriteriaTabContent_1.addClass("display-none");
            xCriteriaTabContent_2.removeClass("display-none");
            xCriteriaTabContent_3.addClass("display-none");
            break;
        case 3:
            xLoadTabNendo_3.addClass("tab-on");
            xLoadTabNendo_1.css("color", "gray");
            xLoadTabNendo_2.css("color", "gray");
            xLoadTabNendo_3.css("color", "black");

            xCriteriaTabContent_1.addClass("display-none");
            xCriteriaTabContent_2.addClass("display-none");
            xCriteriaTabContent_3.removeClass("display-none");
            break;
    }
}

/**
 * 所定時間計算処理。
 *
 */
function asCalculateFixedTime() {
    const $weekWorkTimeShain = $("#weekWorkTime_Shain");
    const $weekWorkTimePA = $("#weekWorkTime_PA");
    const xDigit = $("#monthDigit").val() - 0;
    const xHasuShori = $("#monthHasuShori").val() - 0;
    //入力チェック
    if ($weekWorkTimeShain.val() === "") {
        alert("所定時間の計算に必要な項目が入力されていません。\n換算用の時間を入力してください。");
        aspit.setFocus($weekWorkTimeShain);
        return;
    }
    if ($weekWorkTimePA.val() === "") {
        alert("所定時間の計算に必要な項目が入力されていません。\n換算用の時間を入力してください。");
        aspit.setFocus($weekWorkTimePA);
        return;
    }
    if (!aspit.validateNumeric($weekWorkTimeShain, "週／労働時間(社員)", 2, 0, 0, "")) {
        return false;
    }
    if (!aspit.validateNumeric($weekWorkTimePA, "週／労働時間(ＰＡ)", 2, 0, 0, "")) {
        return false;
    }
    //表示中の年度
    const xDisplayedNendo = $("#nendo_" + $(".tab-on").attr("id").slice(-1)).val();
    //上書き確認
    for (let xIdx = 1; xIdx <= 12; xIdx++) {
        const xNenGetsudo = xDisplayedNendo + ("00" + xIdx).slice(-2);
        if ($("#monthFixedTimeShain_" + xNenGetsudo).val() !== "" || $("#monthFixedTimePA_" + xNenGetsudo).val() !== "") {
            if (!confirm("入力されている所定時間の値を、自動計算した値へ書き換えます。\nよろしいですか？")) {
                return;
            } else {
                break;
            }
        }
    }
    //計算
    for (let xIdx = 1; xIdx <= 12; xIdx++) {
        const xNenGetsudo = xDisplayedNendo + ("00" + xIdx).slice(-2);
        const xDayCount = $("#dayCount_" + xNenGetsudo).val();
        const $monthFixedTimeShain = $("#monthFixedTimeShain_" + xNenGetsudo);
        const $monthFixedTimePA = $("#monthFixedTimePA_" + xNenGetsudo);
        const xFixedTimeShain = aspit.calculateHasuByDigit($weekWorkTimeShain.val() * xDayCount / 7, xDigit, xHasuShori);
        const xFixedTimePA = aspit.calculateHasuByDigit($weekWorkTimePA.val() * xDayCount / 7, xDigit, xHasuShori);
        $monthFixedTimeShain.val(xFixedTimeShain);
        $monthFixedTimePA.val(xFixedTimePA);
    }
}

/**
 * 更新ボタン押下時処理。
 *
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
    isModified_layerPatternSetting = false;

    //更新実行
    asUpdateData(aspit.getFormData(patternForm, null, null));
}

/**
 * パターン更新時入力チェック
 * @returns {boolean}
 */
function afValidateUpdateDate() {
    //パターンコード
    const $patternCode = $(patternForm.patternCode);
    if ($patternCode.prop("type") !== "hidden" && $patternCode.is(":visible")) {
        if (!aspit.validateNotEmpty($patternCode, "パターンコード")) {
            return false;
        }
        if (!aspit.validateNumeric($patternCode, "パターンコード", 4, 0, 1, 9999)) {
            return false;
        }
    }
    //パターン名
    const $patternName = $(patternForm.patternName);
    if (!aspit.validateMaxLength($patternName, "パターン名", 50)) {
        return false;
    }
    if (!aspit.validateNotEmpty($patternName, "パターン名")) {
        return false;
    }
    //日／労働時間(社員)
    const $dayWorkTime_Shain = $("#dayWorkTime_Shain");
    if (!aspit.validateNotEmpty($dayWorkTime_Shain, "日／労働時間(社員)")) {
        return false;
    }
    if (!aspit.validateNumeric($dayWorkTime_Shain, "日／労働時間(社員)", 2, 0, 0, "")) {
        return false;
    }
    if (!aspit.validateHankaku($dayWorkTime_Shain, "日／労働時間(社員)", 2)) {
        return false;
    }
    //日／労働時間(ＰＡ)
    const $dayWorkTime_PA = $("#dayWorkTime_PA");
    if (!aspit.validateNotEmpty($dayWorkTime_PA, "日／労働時間(ＰＡ)")) {
        return false;
    }
    if (!aspit.validateNumeric($dayWorkTime_PA, "日／労働時間(ＰＡ)", 2, 0, 0, "")) {
        return false;
    }
    if (!aspit.validateHankaku($dayWorkTime_PA, "日／労働時間(ＰＡ)", 2)) {
        return false;
    }
    //週／労働時間(社員)
    const $weekWorkTime_Shain = $("#weekWorkTime_Shain");
    if (!aspit.validateNotEmpty($weekWorkTime_Shain, "週／労働時間(社員)")) {
        return false;
    }
    if (!aspit.validateNumeric($weekWorkTime_Shain, "週／労働時間(社員)", 2, 0, 0, "")) {
        return false;
    }
    if (!aspit.validateHankaku($weekWorkTime_Shain, "週／労働時間(社員)", 2)) {
        return false;
    }
    //週／労働時間(ＰＡ)
    const $weekWorkTime_PA = $("#weekWorkTime_PA");
    if (!aspit.validateNotEmpty($weekWorkTime_PA, "週／労働時間(ＰＡ)")) {
        return false;
    }
    if (!aspit.validateNumeric($weekWorkTime_PA, "週／労働時間(ＰＡ)", 2, 0, 0, "")) {
        return false;
    }
    if (!aspit.validateHankaku($weekWorkTime_PA, "週／労働時間(ＰＡ)", 2)) {
        return false;
    }
    //週／労働時間／月・年換算用(社員)
    const $monthWorkTime_Shain = $("#monthWorkTime_Shain");
    if (!aspit.validateNotEmpty($monthWorkTime_Shain, "週／労働時間／月・年換算用(社員)")) {
        return false;
    }
    if (!aspit.validateNumeric($monthWorkTime_Shain, "週／労働時間／月・年換算用(社員)", 2, 0, 0, "")) {
        return false;
    }
    if (!aspit.validateHankaku($monthWorkTime_Shain, "週／労働時間／月・年換算用(社員)", 2)) {
        return false;
    }
    //週／労働時間／月・年換算用(ＰＡ)
    const $monthWorkTime_PA = $("#monthWorkTime_PA");
    if (!aspit.validateNotEmpty($monthWorkTime_PA, "週／労働時間／月・年換算用(ＰＡ)")) {
        return false;
    }
    if (!aspit.validateNumeric($monthWorkTime_PA, "週／労働時間／月・年換算用(ＰＡ)", 2, 0, 0, "")) {
        return false;
    }
    if (!aspit.validateHankaku($monthWorkTime_PA, "週／労働時間／月・年換算用(ＰＡ)", 2)) {
        return false;
    }
    //日／労働時間(留学生)
    const $dayWorkTime_Foreign = $("#dayWorkTime_Foreign");
    if (!aspit.validateNotEmpty($dayWorkTime_Foreign, "日／労働時間(留学生)")) {
        return false;
    }
    if (!aspit.validateNumeric($dayWorkTime_Foreign, "日／労働時間(留学生)", 2, 0, 0, "")) {
        return false;
    }
    if (!aspit.validateHankaku($dayWorkTime_Foreign, "日／労働時間(留学生)", 2)) {
        return false;
    }
    //週／労働時間(留学生)
    const $weekWorkTime_Foreign = $("#weekWorkTime_Foreign");
    if (!aspit.validateNotEmpty($weekWorkTime_Foreign, "週／労働時間(留学生)")) {
        return false;
    }
    if (!aspit.validateNumeric($weekWorkTime_Foreign, "週／労働時間(留学生)", 2, 0, 0, "")) {
        return false;
    }
    if (!aspit.validateHankaku($weekWorkTime_Foreign, "週／労働時間(留学生)", 2)) {
        return false;
    }
    //所定時間（社員）、所定時間（PA）
    const $nendo_1 = $("#nendo_1");
    if ($nendo_1.val()) { //変形労働種別が月変形でない場合はundefinedなのでfalse
        let xIdx1, xIdx2;
        const xSuffixList = [$nendo_1.val(), $("#nendo_2").val(), $("#nendo_3").val()];
        for (xIdx1 = 0; xIdx1 <= 2; xIdx1++) {
            for (xIdx2 = 1; xIdx2 <= 12; xIdx2++) {
                const xNenGetsudo = xSuffixList[xIdx1] + ("00" + xIdx2).slice(-2);
                const $monthFixedTimeShain = $("#monthFixedTimeShain_" + xNenGetsudo);
                const $monthFixedTimePA = $("#monthFixedTimePA_" + xNenGetsudo);
                //ペアチェック
                if ($monthFixedTimeShain.val() === "" && $monthFixedTimePA.val() !== "") {
                    alert("社員の所定時間を入力してください");
                    asOnClick_loadTab(xIdx1 + 1);
                    aspit.setFocus($monthFixedTimeShain);
                    return false;
                } else if ($monthFixedTimeShain.val() !== "" && $monthFixedTimePA.val() === "") {
                    alert("PAの所定時間を入力してください");
                    asOnClick_loadTab(xIdx1 + 1);
                    aspit.setFocus($monthFixedTimePA);
                    return false;
                }
                if (!aspit.validateNumeric($monthFixedTimeShain, "所定時間", 3, 2, 1)) {
                    asOnClick_loadTab(xIdx1 + 1);
                    aspit.setFocus($monthFixedTimeShain);
                    return false;
                }
                if (!aspit.validateNumeric($monthFixedTimePA, "所定時間", 3, 2, 1)) {
                    asOnClick_loadTab(xIdx1 + 1);
                    aspit.setFocus($monthFixedTimePA);
                    return false;
                }
            }
        }
    }
    return true;
}

/**
 * 削除ボタン押下時処理。
 *
 */
function asOnClickDeleteData() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    isModified_layerPatternSetting = false;

    //更新実行
    $("#patternSettingLayerExecMode").val(DELETE_PATTERN);
    asUpdateData(aspit.getFormData(patternForm, null, null));
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asUpdateData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHidePatternSettingLayerMessage();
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
            asShowPatternSettingLayerMessage(json.resultMessage);

            //入力部・入力リセット非表示化
            $("#actionResetPatternSettingLayer").hide();
            $("#patternSettingLayerMeisai").hide();
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowPatternSettingLayerMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            // 再検索処理
            asSearchMeisai(aspit.getFormData(searchForm, null, null));
        }
    });
}

/**
 * 変形労働パターン設定レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asOpenPatternSettingLayer(vData) {
    isModified_layerPatternSetting = false;
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asOpenPatternSettingLayer"
        , url: URL_LOAD_LAYER_PATTERN_SETTING
        , data: vData
        , success: function () {
            aspit.openLayer(xLayerLevel, 10, 10);
            asOnClick_loadTab(2);
            const $resultMessagePatternSettingLayer = $("#resultMessage_patternSettingLayer");
            if ($resultMessagePatternSettingLayer.val() !== "") {
                //入力部・入力リセット非表示化
                $("#actionResetPatternSettingLayer").hide();
                $("#patternSettingLayerMeisai").hide();
                asShowPatternSettingLayerMessage($resultMessagePatternSettingLayer.val());
            }
        }
        , error: function () {
            //Ajaxエラー
            asShowPatternSettingLayerMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * コード・指定方法の変更時処理。
 *
 */
function asChangePatternCodeMethod() {
    const $patternCodeRangeArea = $("#patternCodeRangeArea");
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
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowPatternSettingLayerMessage(vMessage) {
    $("#patternSettingLayerMessageText").html(aspit.lfToBr(vMessage));
    $("#patternSettingLayerMessageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 */
function asHidePatternSettingLayerMessage() {
    $("#patternSettingLayerMessageText").empty();
    $("#patternSettingLayerMessageContainer").addClass("display-none");
}

/**
 * 変形労働基本設定コマンドボタン押下時処理
 */
function onClickCommandChangeWorkSetting() {
    const $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmfl20" + isPopupUrlString);
    $movePageForm.submit();
}

/**
 * 変形労働パターン設定コマンドボタン押下時処理
 */
function onClickCommandChangeWorkPatternSetting() {
    const $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmfl21" + isPopupUrlString);
    $movePageForm.submit();
}

/**
 * 変形労働パターン選択コマンドボタン押下時処理
 */
function onClickCommandChangeWorkPatternSelect() {
    const $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmfl22" + isPopupUrlString);
    $movePageForm.submit();
}

/**
 * 勤怠基本マスタコマンドボタン押下時処理。
 *
 */
function onClickCommandKintaiMaster() {
    const $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmf590" + isPopupUrlString);
    $movePageForm.submit();
}

/**
 * 警告設定コマンドボタン押下時処理。
 *
 */
function onClickCommandWarningSetting() {
    const $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmfl30" + isPopupUrlString);
    $movePageForm.submit();
}
