/*以下、グローバル変数定義 */
/*global editableForm: false */
/*global URL_LOAD_EDITABLE: false */
/*global URL_LOAD_CONFIRM: false */
/*global URL_UPDATE: false */
/*global URL_DELETE: false */
/*global URL_KICK_EXE_RECIPE_GENKA_REFLECT: false */
/*global URL_WAIT_RECIPE_GENKA_REFLECT: false */
/*global URL_LOAD_LAYER_SET_MENU_BUNRUI: false */
/*global INITIAL_MODE: false */
/*global INITIAL_MENU_CODE: false */
/*global INITIAL_GYOTAI_CODE: false */
/*global INITIAL_TENPO_CODE: false */
/*global INITIAL_MENU_BUMON_OLD: false */
/*global CODE_TMF571_ERROR_REGISTERED_MENU: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global STANDARD_TAX_RATE_NEW: false */
/*global STANDARD_TAX_RATE_OLD: false */
/*global REDUCED_TAX_RATE_NEW: false */
/*global REDUCED_TAX_RATE_OLD: false */
/*global TAX_START_DATE_NEW: false */
/*global TO_DATE: false */

/**
 * 「メニューマスタ詳細」画面用JavaScriptファイル
 *
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
 * @version  Rev 24.4.1   V2A9-492 メニューマスタ画面統合と原価小数点対応（s-1223） by 伊藤
 */

/**
 * データフォームの要素定義
 *
 * @typedef {Object} editableForm
 * @property {string} tenpoName
 * @property {Object} tenpoCode
 * @property {Object} menuCode
 * @property {Object} menuBunruiSetting
 * @property {Object} menuBunruiSettingName
 * @property {Object} menuBunrui_1
 * @property {Object} menuBunruiName_1
 * @property {Object} menuBunrui_2
 * @property {Object} menuBunruiName_2
 * @property {Object} saleChannel
 * @property {Object} saleChannelName
 * @property {Object} packingMaterialFee
 * @property {Object} endDate
 * @property {Object} reserveDateOld
 * @property {Object} reserveDateNew
 * @property {Object} menuNameOld
 * @property {Object} menuNameNew
 * @property {Object} menuBumonOld
 * @property {Object} menuBumonNew
 * @property {Object} hacchuLeadTimeOld
 * @property {Object} hacchuLeadTimeNew
 * @property {Object} baikaOld
 * @property {Object} baikaNew
 * @property {Object} genkaAgainCalcTaxKubun
 * @property {Object} genkaOld
 * @property {Object} genkaNew
 * @property {Object} genkaRateOld
 * @property {Object} genkaRateNew
 * @property {Object} taxKubunOld
 * @property {Object} taxKubunNew
 * @property {Object} taxRateKubunOld
 * @property {Object} taxRateKubunNew
 */

//押されたボタンに応じて、次の処理に渡すべきmode
let nextMode;
//DateObj
let endDate;
let reserveDateOld;
let reserveDateNew;
//編集フラグ
let isModified_dataForm;
let isModified_loadLayerSetMenuBunrui;
//セレクトボックス用のDeferredインタフェース
let dfd_tenpo;
let dfd_menuBumonOld;
let dfd_menuBumonNew;
//登録/更新成功したメニューの情報
let updatedTenpoCode = null;
let updatedMenuCode = null;
let updatedGyotaiCode = null;
let updatedMenuBumonCode = null;
// 次へ押下時、原価フォーカスされた場合の小数点切捨て回避用
let genkaOldErrFlg = false;
let genkaNewErrFlg = false;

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
    if (!$("#resultTable").length) {
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandShowCopy":
                nextMode = "showCopy";
                //複写登録（コマンドリスト）
                asOnClick_loadEditable();
                break;
            case "commandConfirmDelete":
                nextMode = "confirmDelete";
                //削除確認（コマンドリスト）
                asOnClick_loadConfirm();
                break;
            case "actionEditData":
                nextMode = "showUpdate";
                //内容を修正する
                asOnClick_loadEditable();
                break;
            case "commandLoadConfirm":
                //次へ（コマンドリスト）
                asOnClick_loadConfirm();
                break;
            case "commandBackChange":
                //入力内容の修正（コマンドリスト）
                switch (nextMode) {
                    case "confirmUpdate":
                        nextMode = "backToUpdate";
                        break;
                    case "confirmCopy":
                        nextMode = "backToCopy";
                        break;
                    case "confirmInsert":
                        nextMode = "backToInsert";
                        break;
                }
                asOnClick_loadEditable();
                break;
            case "commandUpdate":
                //更新（コマンドリスト）
                asOnClick_update(true);
                break;
            case "commandInsert":
            case "confirmCopy":
                //登録（コマンドリスト）
                asOnClick_update(false);
                break;
            case "commandBack":
                //戻る（コマンドリスト）
                nextMode = "cancelDelete";
                asOnClick_loadConfirm();
                break;
            case "commandDelete":
                //削除（コマンドリスト）
                asOnClick_delete();
                break;
            case "actionConfirmData":
                //登録内容の確認
                nextMode = "confirmData";
                asOnClick_loadConfirm();
                break;
            case "actionResetCriteriaBase":
                //入力リセット（編集画面コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                    asOnClick_Reset();
                }
                break;
            case "img_endDate_calender":
                //終了日（編集画面コンテンツ・カレンダー）
                endDate.openCalendar();
                break;
            case "img_reserveDateOld_calender":
                //予約日・現（編集画面コンテンツ・カレンダー）
                reserveDateOld.openCalendar();
                break;
            case "img_reserveDateNew_calender":
                //予約日・新（編集画面コンテンツ・カレンダー）
                reserveDateNew.openCalendar();
                break;
            case "recalculateGenkaOld":
                //原価再計算ボタン・現（編集画面コンテンツ）
                asOnClick_recalculateGenkaOld();
                break;
            case "recalculateGenkaNew":
                //原価再計算ボタン・新（編集画面コンテンツ）
                asOnClick_recalculateGenkaNew();
                break;
            case "recalculateGenkaRateOld":
                //原価率再計算ボタン・現（編集画面コンテンツ）
                asOnClick_recalculateGenkaRateOld();
                break;
            case "recalculateGenkaRateNew":
                //原価率再計算ボタン・新（編集画面コンテンツ）
                asOnClick_recalculateGenkaRateNew();
                break;
            case "recipeGenkaReflectOld":
                //レシピ原価反映ボタン・現（編集画面コンテンツ）
                asOnClick_recipeGenkaReflectOld();
                break;
            case "recipeGenkaReflectNew":
                //レシピ原価反映ボタン・新（編集画面コンテンツ）
                asOnClick_recipeGenkaReflectNew();
                break;
            case "setMenuBunruiSetting":
                //設定ボタン（編集画面コンテンツ）
                asOnClick_loadLayerSetMenuBunrui();
                break;
            case "oldCopy":
                //現情報を複写ボタン（編集画面コンテンツ）
                asOnClick_oldCopy();
                break;
            case "actionReset_loadLayerSetMenuBunrui":
                //入力リセット（メニュー分類選択レイヤー）
                asReset_loadLayerSetMenuBunrui();
                break;
            case "loadLayerSetMenuBunrui_toggleOn":
                //全選択（メニュー分類選択レイヤー）
                toggleMenuBunruiCheck(true);
                break;
            case "loadLayerSetMenuBunrui_toggleOff":
                //選択解除（メニュー分類選択レイヤー）
                toggleMenuBunruiCheck(false);
                break;
            case "actionUpdate_loadLayerSetMenuBunrui":
                //更新（メニュー分類選択レイヤー）
                asOnClick_updateMenuBunrui();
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
    aspit.setCalenderCallChangeEvent();
    aspit.setStandardMinYear(MIN_YEAR);
    aspit.setStandardMaxYear(MAX_YEAR);
    // 終了日
    endDate = aspit.getDateObj("endDate", "終了日");
    // 予約日（現情報）
    reserveDateOld = aspit.getDateObj("reserveDateOld", "予約日");
    // 予約日（新情報）
    reserveDateNew = aspit.getDateObj("reserveDateNew", "予約日");
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */

    //店舗セレクト用
    const tenpoCriteriaFactory = function () {
        const xTenpoCode = $("#tenpoCode").val();
        return {
            "defaultValue": xTenpoCode,
            "hasMenuBumon": 1,
        };
    };
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpoCode", "code", "name", tenpoCriteriaFactory, INITIAL_TENPO_CODE, false, []);
    //メニュー部門セレクト用（現情報）
    const menuBumonOldCriteriaFactory = function () {
        const xMenuBumonOld = $("#menuBumonOldValue").val();
        const xTenpoCode = $("#tenpoCode").val();
        return {
            "gyotaiTenpoKubun": 2,
            "tenpoCode": xTenpoCode,
            "defaultValue": xMenuBumonOld,
        };
    };
    dfd_menuBumonOld = aspit.createSelectboxDeferred("menuBumon", "#menuBumonOld", "code", "name", menuBumonOldCriteriaFactory, "", "0", []);
    //メニュー部門セレクト用（新情報）
    const menuBumonNewCriteriaFactory = function () {
        const xMenuBumonNew = $("#menuBumonNewValue").val();
        const xTenpoCode = $("#tenpoCode").val();
        return {
            "gyotaiTenpoKubun": 2,
            "tenpoCode": xTenpoCode,
            "defaultValue": xMenuBumonNew,
        };
    };
    dfd_menuBumonNew = aspit.createSelectboxDeferred("menuBumon", "#menuBumonNew", "code", "name", menuBumonNewCriteriaFactory, "", "0", []);

    /*--------------------
     * 検索レイヤ表示用
     */
    //店舗検索レイヤ
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpoCode", "code", "name", tenpoCriteriaFactory);


    /*--------------------
     * データフォームイベント割り当て
     */
    //データフォーム：編集フラグの有効可
    $(document).on("change", "#editableForm input", function () {
        isModified_dataForm = true;
    });

    //データフォーム：分類設定区分変更による設定ボタンの活性化
    $(document).on("change", "#editableForm input[name=menuBunruiSetting]", asOnChange_menuBunruiSetting);

    //店舗セレクトの変更イベント
    $(document).on("change", "#tenpoCode", function () {
        asChange_tenpo(this);
    });

    //データフォーム：包材代・フォーカスロスト
    $(document).on("blur", "#packingMaterialFee", function () {
        const $packingMaterialFee = $("#packingMaterialFee");
        if ($packingMaterialFee.val() === "") {
            $packingMaterialFee.val(0);
        }
    });

    //データフォーム：原価・現フォーカスロスト
    $(document).on("blur", "#genkaOld", function () {
        if (genkaOldErrFlg) {
            genkaOldErrFlg = false;
            return;
        }
        const $genkaOld = $("#genkaOld");
        const $menuGenkaDecimalFlg = $("#menuGenkaDecimalFlg").val() - 0;
        let xValue;
        aspit.modifyZenkakuToHankaku($genkaOld);
        if ($menuGenkaDecimalFlg === 0) {
            xValue = (Math.floor($genkaOld.val()));
        } else {
            const $numGenkaOld = $genkaOld.val() - 0;
            if (!Number.isInteger($numGenkaOld)) {
                const digit = $genkaOld.val().split(".")[1].length;
                // 小数点以下2桁まで切捨て
                if (digit > 2) {
                    xValue = Math.floor($genkaOld.val() * 100) / 100;
                } else {
                    xValue = $genkaOld.val() - 0;
                }
            } else {
                xValue = $genkaOld.val() - 0;
            }
        }
        if (isNaN(xValue)) {
            xValue = $genkaOld.val();
        }
        $genkaOld.val(xValue);
    });

    //データフォーム：原価・新フォーカスロスト
    $(document).on("blur", "#genkaNew", function () {
        if (genkaNewErrFlg) {
            genkaNewErrFlg = false;
            return;
        }
        const $genkaNew = $("#genkaNew");
        const $menuGenkaDecimalFlg = $("#menuGenkaDecimalFlg").val() - 0;
        let xValue;
        aspit.modifyZenkakuToHankaku($genkaNew);
        if ($menuGenkaDecimalFlg === 0) {
            xValue = (Math.floor($genkaNew.val()));
        } else {
            const $numGenkaNew = $genkaNew.val() - 0;
            if (!Number.isInteger($numGenkaNew)) {
                const digit = $genkaNew.val().split(".")[1].length;
                // 小数点以下2桁まで切捨て
                if (digit > 2) {
                    xValue = Math.floor($genkaNew.val() * 100) / 100;
                } else {
                    xValue = $genkaNew.val() - 0;
                }
            } else {
                xValue = $genkaNew.val() - 0;
            }
        }
        if (isNaN(xValue)) {
            xValue = $genkaNew.val();
        }
        $genkaNew.val(xValue);
    });

    //データフォーム：原価率・現フォーカスロスト
    $(document).on("blur", "#genkaRateOld", function () {
        const $genkaRateOld = $("#genkaRateOld");
        aspit.modifyZenkakuToHankaku($genkaRateOld);
        let xValue = (Math.round($genkaRateOld.val() * 100) / 100);
        if (isNaN(xValue)) {
            xValue = $genkaRateOld.val();
        }
        $genkaRateOld.val(xValue);
    });

    //データフォーム：原価率・新フォーカスロスト
    $(document).on("blur", "#genkaRateNew", function () {
        const $genkaRateNew = $("#genkaRateNew");
        aspit.modifyZenkakuToHankaku($genkaRateNew);
        let xValue = (Math.round($genkaRateNew.val() * 100) / 100);
        if (isNaN(xValue)) {
            xValue = $genkaRateNew.val();
        }
        $genkaRateNew.val(xValue);
    });

    return true;
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 */
function asInitialize() { // jshint ignore:line
    //初期画面表示制御
    nextMode = INITIAL_MODE;
    if (INITIAL_MODE === "showRefer") {
        asOnClick_loadConfirm();
    } else {
        asOnClick_loadEditable();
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
    if (isModified_dataForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "メニューマスタ詳細"))) {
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
    if (isModified_loadLayerSetMenuBunrui) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }

        isModified_loadLayerSetMenuBunrui = false;
    }
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数（メニュー詳細初期表示画面）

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

//endregion

//region loadEditable用の関数（編集画面）

/**
 * 入力リセット押下時処理。
 * as_loadEditableの成功時にも呼ばれる。
 */
function asOnClick_Reset() {
    //フォームコンポーネントの初期化
    editableForm.reset();

    //編集フラグの無効化
    isModified_dataForm = false;

    asOnChange_menuBunruiSetting();

    switch (nextMode) {
        case "showCopy":
        case "showInsert":
        case "backToCopy":
        case "backToInsert":
            //新情報のテキストボックスを空に変更
            $("#menuNameNew,#hacchuLeadTimeNew,#baikaNew,#genkaNew,#genkaRateNew").val("");
            //新情報のセレクトボックスをダミーに変更
            $("#reserveDateNewArea,#menuBumonNew,#taxKubunNew,#taxRateKubunNewArea").addClass("display-none");
            $("#reserveDateNewDummyArea,#menuBumonNewDummy,#taxKubunNewDummy,#taxRateKubunNewDummyArea").removeClass("display-none");
            break;
        case "showUpdate":
        case "backToUpdate":
            //編集画面(更新)を表示の場合
            const $idTenpoSearchDummy = $("#idTenpoSearchDummy");
            $("#criteriaTableEditable").find(".new-items").prop("disabled", false);
            $idTenpoSearchDummy.removeClass("criteria-cell-label-search");
            $idTenpoSearchDummy.addClass("criteria-cell-label");
            break;
        default:
            break;
    }

    //セレクトボックス初期化処理
    dfd_tenpo()
        .then(() => jQuery.when(dfd_menuBumonOld(), dfd_menuBumonNew()))
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        })
        .always(aspit.closeLoadingWait());
}

/**
 * 分類設定区分の変更時処理。
 */
function asOnChange_menuBunruiSetting() {
    const $setMenuBunruiSetting = $("#setMenuBunruiSetting");
    const $menuBunrui_1 = $("#menuBunrui_1");
    const $menuBunrui_2 = $("#menuBunrui_2");
    switch ($("input[name='menuBunruiSetting']:checked").val()) {
        case "1":
            //店舗
            $setMenuBunruiSetting.addClass("display-none");
            $menuBunrui_1.find("option[value=0]").text("選択なし");
            $menuBunrui_2.find("option[value=0]").text("選択なし");
            break;
        case "2":
            //共通
            $setMenuBunruiSetting.removeClass("display-none");
            $menuBunrui_1.find("option[value=0]").text("共通に準ずる");
            $menuBunrui_2.find("option[value=0]").text("共通に準ずる");
            break;
    }
}

/**
 * loadEditableボタン押下時処理。
 */
function asOnClick_loadEditable() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //検索実行
    let xForm;
    switch (true) {
        case nextMode === "showUpdate":        //参照画面→編集画面(更新)
        case nextMode === "showCopy":          //参照画面→編集画面(複写)
        case nextMode === "backToUpdate":      //入力内容の確認画面→編集画面(更新)
        case nextMode === "backToCopy":        //入力内容の確認画面→編集画面(複写)
        case nextMode === "backToInsert":      //入力内容の確認画面→編集画面(新規)
            xForm = confirmForm;
            break;
        default:               //その他
            xForm = null;
            break;
    }
    const xMergeData = [
        {"name": "nextMode", "value": nextMode}
    ];
    as_loadEditable(aspit.getFormData(xForm, xMergeData, null));
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadEditable(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandShowCopy, #commandConfirmDelete, #commandBackChange, #commandUpdate, #commandInsert, #commandBack, #commandDelete").addClass("display-none");
    //処理フェーズを非表示
    $("#registerStepsConfirm,#deleteStepsConfirm").removeClass("setting-step-current");
    //ボタンを非表示
    $("#oldCopy,#recipeGenkaReflectOld,#recipeGenkaReflectNew,#recalculateGenkaNew,#recalculateGenkaRateNew").addClass("display-none");
    //データエリアをクリア
    $("#dataArea").empty();
    //登録内容の確認画面用変数をクリア
    updatedTenpoCode = null;
    updatedMenuCode = null;
    //Ajax呼び出し
    aspit.load({
        selector: "#dataArea"
        , name: "as_loadEditable"
        , url: URL_LOAD_EDITABLE
        , data: vData
        , success: as_loadEditable_success
        , error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => {
            switch (nextMode) {
                case "showUpdate":
                case "backToUpdate":
                    break;
                default:
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    break;
            }
        }
    });
}

/**
 * as_loadEditableの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadEditable_success(responseText, textStatus, jqXHR) {
    const resultCode = ($("#resultCode_loadEditable").val() - 0);
    switch (resultCode) {
        case CODE_SUCCESSFUL:
            //店舗・メニュー分類セレクトボックス等、編集画面の初期化
            asOnClick_Reset();
            //コマンドボタンを表示
            $("#commandLoadConfirm").removeClass("display-none");
            $("#registerSteps").removeClass("display-none");
            //処理フェーズを表示
            $("#registerStepsInput").addClass("setting-step-current");
            switch (nextMode) {
                case "showUpdate":
                case "backToUpdate":
                    //ボタンを表示
                    $("#oldCopy,#recalculateGenkaNew,#recalculateGenkaRateNew").removeClass("display-none");
                    //進捗バーの文言変更
                    $("#registerStepsInsertComplete").addClass("display-none");
                    $("#registerStepsUpdateComplete").removeClass("display-none");
                    //レシピ原価反映処理
                    kickExeRecipeGenkaReflect($("#recipeFlg").val(), $("#tenpoCode").val(), $("#menuCode").val());
                    break;
            }
            break;
        default: //CODE_NO_RECORD,CODE_SQL_TIMEOUT,CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(resultCode));
            //データエリアをクリア
            $("#dataArea").empty();
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            break;
    }
}

/**
 *  原価再計算ボタン・現 押下処理
 */
function asOnClick_recalculateGenkaOld() {
    recalculateTanka(false, false, "");
}

/**
 * 原価再計算ボタン・新 押下処理
 */
function asOnClick_recalculateGenkaNew() {
    recalculateTanka(false, true, "");
}

/**
 * 原価率再計算ボタン・現 押下処理
 */
function asOnClick_recalculateGenkaRateOld() {
    recalculateTanka(true, false, "");
}

/**
 * 原価率再計算ボタン・新 押下処理
 */
function asOnClick_recalculateGenkaRateNew() {
    recalculateTanka(true, true, "");
}

/**
 * 再計算ボタン押下時処理。
 *
 * 1.消費税率の使用有無を判断
 * 2.消費税率が必要な場合取得する
 *
 * genkaToRate=trueの場合、以下を行う
 * 3.原価率計算する
 * 4.レシピ原価反映の原価計算
 *
 * isNew=falseの場合、以下を行う
 * 3.原価計算する
 *
 * @param {boolean} genkaToRate  原価から原価率の場合true、原価率から原価の場合false
 * @param {boolean} isNew        新の場合true、現の場合false
 * @param {string} recipeGenkaValue 再計算ボタン押下の場合　""、レシピ原価率計算の場合　レシピ原価の値
 */
function recalculateTanka(genkaToRate, isNew, recipeGenkaValue) {
    const $genka = $("#genka" + (isNew ? "New" : "Old"));
    const $rate = $("#genkaRate" + (isNew ? "New" : "Old"));
    const $baika = $("#baika" + (isNew ? "New" : "Old"));
    const $recipeGenka = $("#recipeGenka" + (isNew ? "New" : "Old"));
    const $recipeGenkaRate = $("#recipeGenkaRate" + (isNew ? "New" : "Old"));
    const genkaAgainCalcTaxKubun = $("input[name='genkaAgainCalcTaxKubun']:checked").val();
    const taxKubun = $("#taxKubun" + (isNew ? "New" : "Old")).val();
    const baika = $baika.val();
    let baikaCalc;
    const $menuGenkaDecimalFlg = $("#menuGenkaDecimalFlg").val() - 0;

    // 売価入力チェック：半角変換・禁則文字除去・数値(整数6桁、最小値0、最大値999.99)
    aspit.modifyZenkakuToHankaku($baika);
    if ($baika.val() !== "") {
        if (!aspit.validateNotEmpty($baika, "売価")) {
            return false;
        }
        if (!aspit.validateNumeric($baika, "売価", 6, 0, 0, 999999)) {
            return false;
        }
    }

    if (((genkaAgainCalcTaxKubun === "2") && ((taxKubun === "0") || (taxKubun === "2"))) || ((genkaAgainCalcTaxKubun === "1") && (taxKubun === "1"))) {
        //税の考え方が同じ組み合わせの場合(原価：税抜　かつ　消費税区分：外税または非課税、原価：税込　かつ　消費税区分：内税)
        //そのまま売価を使用
        baikaCalc = baika;
    } else {
        //税の考え方が異なる場合
        //計算に使用する消費税率を取得
        const xTaxRate = asGetTaxRate(isNew);
        //消費税区分で税抜・税込を判断し、売価を求める
        if (taxKubun === "1") {
            //税抜きした売価を求める　※切り上げ
            baikaCalc = Math.ceil(baika * 100 / (100 + xTaxRate));
        } else {
            //税込した売価を求める　※切捨て
            baikaCalc = Math.floor(+baika + baika * xTaxRate / 100);
        }
    }

    if (genkaToRate) {
        // 原価入力チェック：半角変換・禁則文字除去・数値(整数6桁または整数6桁小数点以下2桁、最小値0)
        aspit.modifyZenkakuToHankaku($genka);
        let decDigit = 0;
        if ($genka.val() !== "") {
            if (!aspit.validateNotEmpty($genka, "原価")) {
                return false;
            }
            decDigit = ($menuGenkaDecimalFlg === 0) ? 0 : 2;
            if (!aspit.validateNumeric($genka, "原価", 6, decDigit, 0)) {
                if (isNew) {
                    genkaNewErrFlg = true;
                } else {
                    genkaOldErrFlg = true;
                }
                return false;
            }
        }
        const genka = $genka.val();
        const recipeGenka = recipeGenkaValue !== "" ? recipeGenkaValue : $recipeGenka.val();
        const $recipeGenkaRateValue = $("#recipeGenkaRate" + (isNew ? "New" : "Old") + "Value");
        if (recipeGenkaValue === "") {
            $rate.val("");
            //売価と原価から原価率(%)を求める
            if (genka !== "" && baika !== "" && baika !== "0") {
                $rate.val(calculateBaikaAndGenkaToRate(+genka, baikaCalc));
            }
        }
        //レシピ原価反映の原価計算
        if (recipeGenka !== "" && baika !== "") {
            const recipeGenkaRate = calculateBaikaAndGenkaToRate(+recipeGenka, baikaCalc);
            $recipeGenkaRate.text(recipeGenkaRate);
            $recipeGenkaRateValue.val(recipeGenkaRate);
        }
    } else {
        // 原価率入力チェック：半角変換・禁則文字除去・数値(整数3桁、小数2桁、最小値0、最大値999.99)
        aspit.modifyZenkakuToHankaku($rate);
        if ($rate.val() !== "") {
            if (!aspit.validateNotEmpty($rate, "原価率")) {
                return false;
            }
            if (!aspit.validateNumeric($rate, "原価率", 3, 2, 0, 999.99)) {
                return false;
            }
        }
        //売価と原価率(%)から原価を求める
        $genka.val("");
        const rate = $rate.val();
        if (rate !== "") {
            let xGenka;
            if ($menuGenkaDecimalFlg === 1) {
                xGenka = aspit.numberFormat(baikaCalc * rate / 100, 2, true) - 0;
            } else {
                xGenka = Math.floor(baikaCalc * rate / 100);
            }
            if (isNaN(xGenka)) {
                xGenka = 0;
            }
            $genka.val(xGenka);
        }
    }
}

/**
 * 消費税率を取得する
 *
 * @param {boolean} isNew       新の場合true、現の場合false
 * @return {number}             算出した消費税率
 */
function asGetTaxRate(isNew) {
    let judgeDate = aspit.getDateByPrefix("reserveDate" + (isNew ? "New" : "Old"));
    const taxRateKubun = +(isNew ? $("input[name='taxRateKubunNew']:checked").val() : $("input[name='taxRateKubunOld']:checked").val());
    if (judgeDate === "") {
        //予約日が未入力の場合、本日日付で消費税率を判断する
        judgeDate = TO_DATE;
    }
    if (taxRateKubun === 1) {
        //標準税率
        if (judgeDate >= TAX_START_DATE_NEW) {
            return STANDARD_TAX_RATE_NEW;
        } else {
            return STANDARD_TAX_RATE_OLD;
        }
    } else {
        //軽減税率
        if (judgeDate >= TAX_START_DATE_NEW) {
            return REDUCED_TAX_RATE_NEW;
        } else {
            return REDUCED_TAX_RATE_OLD;
        }
    }
}

/**
 * 売価（値）と原価（値）から原価率（％）を求める
 *
 * @param {number} genka     原価（値）
 * @param {number} baika     売価（計算用）
 * @return {number}          計算された原価率
 */
function calculateBaikaAndGenkaToRate(genka, baika) {
    let xRate = Math.round(genka * 10000 / baika) / 100;
    if (isNaN(xRate)) {
        xRate = 0;
    }
    return xRate;
}

/**
 * レシピ単価反映ボタン・現　押下処理
 */
function asOnClick_recipeGenkaReflectOld() {
    recipeGenkaReflect(false);
}

/**
 * レシピ単価反映ボタン・新　押下処理
 */
function asOnClick_recipeGenkaReflectNew() {
    recipeGenkaReflect(true);
}

/**
 * レシピ単価反映ボタン押下処理
 *
 * @param {boolean} isNew       新の場合true、現の場合false
 */
function recipeGenkaReflect(isNew) {
    const recipeGenka = $("#recipeGenka" + (isNew ? "New" : "Old") + "Value").val();
    const recipeGenkaRate = $("#recipeGenkaRate" + (isNew ? "New" : "Old") + "Value").val();
    const $genka = $("#genka" + (isNew ? "New" : "Old"));
    const $genkaRate = $("#genkaRate" + (isNew ? "New" : "Old"));

    $genka.val(recipeGenka);
    $genkaRate.val(recipeGenkaRate);
}

/**
 *  現情報を複写ボタン 押下処理
 */
function asOnClick_oldCopy() {
    //現情報の内容を新情報に移す
    $("#reserveDateNew_Y").val($("#reserveDateOld_Y").val());
    $("#reserveDateNew_M").val($("#reserveDateOld_M").val());
    $("#reserveDateNew_D").val($("#reserveDateOld_D").val());
    $("#menuNameNew").val($("#menuNameOld").val());
    $("#menuBumonNew").val($("#menuBumonOld").val());
    $("#hacchuLeadTimeNew").val($("#hacchuLeadTimeOld").val());
    $("#baikaNew").val($("#baikaOld").val());
    $("#genkaNew").val($("#genkaOld").val());
    $("#genkaRateNew").val($("#genkaRateOld").val());
    $("#taxKubunNew").val($("#taxKubunOld").val());
    $("input[name='taxRateKubunNew']").val([$("input[name='taxRateKubunOld']:checked").val()]);

}

//endregion

//region kickExeRecipeGenkaReflect用の関数（バッチ起動処理）

/**
 * レシピ原価反映処理
 *
 * @param recipeFlg       新情報登録済みの場合true、新情報登録されていない場合false
 * @param tenpoCode       店舗CD
 * @param menuCode        メニューCD
 */
function kickExeRecipeGenkaReflect(recipeFlg, tenpoCode, menuCode) {
    const xMergeData = [
        {"name": "tenpoCode", "value": tenpoCode},
        {"name": "menuCode", "value": menuCode}
    ];
    //バックグラウンドでAjax更新する
    aspit.ajaxJSON({
        name: "kickExeTwp320"
        , url: URL_KICK_EXE_RECIPE_GENKA_REFLECT
        , data: aspit.getFormData(null, xMergeData, null)
        , success: function (json) { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //待ち合わせ（初回は10秒）
                setTimeout(function () {
                    waitRecipeGenkaReflect(json, recipeFlg);
                }, 10000);
            } else {
                //サーバ処理エラー
            }
        }
        , error: function () {
        }
    });
}

//endregion

//region waitRecipeGenkaReflect用の関数（更新待ち合わせ処理）

/**
 * レシピ原価反映処理（更新待ち合わせ処理）
 *
 * @param {Object} jsonOfWaiting
 * @param {Object} recipeFlg            新情報登録済みの場合true、新情報登録されていない場合false
 *
 * @typedef {Object} jsonOfWaiting
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} shoriId
 * @property {string} batchId
 * @property {string} recipeGenkaOld
 * @property {string} recipeGenkaNew
 */
function waitRecipeGenkaReflect(jsonOfWaiting, recipeFlg) {
    //待ち合わせ
    const xMergeData = [
        {"name": "shoriId", "value": jsonOfWaiting.shoriId},
        {"name": "batchId", "value": jsonOfWaiting.batchId},
        {"name": "createDateTime", "value": jsonOfWaiting.createDateTime},
        {"name": "tenpoCode", "value": jsonOfWaiting.tenpoCode},
        {"name": "menuCode", "value": jsonOfWaiting.menuCode}
    ];
    //バックグラウンドでAjax更新する
    aspit.ajaxJSON({
        name: "waitTwp320"
        , url: URL_WAIT_RECIPE_GENKA_REFLECT
        , data: aspit.getFormData(null, xMergeData, null)
        , success: function (json) { // 正常系処理
            switch (json.status) {
                case "100":
                    switch (nextMode) {
                        //編集画面（更新）時のみ処理続行
                        case "showUpdate":
                        case "backToUpdate":
                            //レシピ原価・原価率を画面表示
                            if (json.recipeGenkaOld > "0") {
                                $("#recipeGenkaReflectOld").removeClass("display-none");
                                //レシピ原価を画面に表示
                                $("#recipeGenkaOld").text(json.recipeGenkaOld);
                                $("#recipeGenkaOldValue").val(json.recipeGenkaOld);
                                //レシピ原価率を計算し画面に表示
                                recalculateTanka(true, false, json.recipeGenkaOld);

                            }
                            if (json.recipeGenkaNew > "0") {
                                //M_メニュー新情報にデータがあるか確認
                                if (recipeFlg) {
                                    $("#recipeGenkaReflectNew").removeClass("display-none");
                                    //レシピ原価・レシピ原価率を画面に表示
                                    $("#recipeGenkaNew").text(json.recipeGenkaNew);
                                    $("#recipeGenkaNewValue").val(json.recipeGenkaNew);
                                    //レシピ原価率を計算し画面に表示
                                    recalculateTanka(true, true, json.recipeGenkaNew);
                                }
                            }
                            break;
                    }
                    break;
                case "0":
                case "1":
                    //未処理・処理中
                    //毎秒更新チェック
                    setTimeout(() => {
                        waitRecipeGenkaReflect(jsonOfWaiting, recipeFlg);
                    }, 1000);
                    break;
                default:
                    //異常終了
                    break;
            }
        }
        , error: function () {
        }
    });
}

//endregion

//region loadConfirm用の関数（参照確認画面）

/**
 * loadConfirmボタン押下時処理。
 */
function asOnClick_loadConfirm() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    switch (nextMode) {
        case "showRefer":      //一覧画面（TMF570）→参照画面
        case "confirmDelete":  //参照画面→確認画面(削除)
        case "confirmData":    //完了画面(登録/更新)→参照画面
        case "cancelDelete":   //確認画面(削除)→参照画面
            break;
        default:
            if (!afValidate_loadConfirm()) {
                return;
            }
            break;
    }

    //モードを設定
    switch (nextMode) {
        case "showUpdate":
        case "backToUpdate":
            nextMode = "confirmUpdate";
            break;
        case "showCopy":
        case "backToCopy":
            nextMode = "confirmCopy";
            break;
        case "showInsert":
        case "backToInsert":
            nextMode = "confirmInsert";
            break;
    }

    //編集フラグの無効化
    isModified_dataForm = false;

    //確認画面/完了画面での名称を取得
    let menuBunruiName1List = [];
    let menuBunruiName2List = [];
    const $tenpoName = $("#tenpoName");
    const selectedTenpoName = $("#tenpoCode").find("option:selected").text();
    const $menuBunrui_1 = $("#menuBunrui_1").find("option:selected");
    const $menuBunruiName1 = $("#menuBunruiName1");
    const $menuBunrui_2 = $("#menuBunrui_2").find("option:selected");
    const $menuBunruiName2 = $("#menuBunruiName2");
    const $saleChannelName = $("#saleChannelName");
    const selectedSaleChannelName = $("#saleChannel").find("option:selected").text();
    const $menuBumonOldName = $("#menuBumonOldName");
    const selectedMenuBumonOldName = $("#menuBumonOld").find("option:selected").text();
    const $taxKubunOldName = $("#taxKubunOldName");
    const selectedTaxKubunOldName = $("#taxKubunOld").find("option:selected").text();
    switch (nextMode) {
        case "confirmUpdate":
            $tenpoName.val(selectedTenpoName);
            $menuBunrui_1.each((index, element) => {
                menuBunruiName1List.push($(element).text());
            });
            if (menuBunruiName1List.includes("選択なし") || menuBunruiName1List.includes("共通に準ずる")) {
                $menuBunruiName1.val(menuBunruiName1List[0]);
            } else {
                $menuBunruiName1.val(menuBunruiName1List.join("\n"));
            }
            $menuBunrui_2.each((index, element) => {
                menuBunruiName2List.push($(element).text());
            });
            if (menuBunruiName2List.includes("選択なし") || menuBunruiName2List.includes("共通に準ずる")) {
                $menuBunruiName2.val(menuBunruiName2List[0]);
            } else {
                $menuBunruiName2.val(menuBunruiName2List.join("\n"));
            }
            $saleChannelName.val(selectedSaleChannelName);
            $menuBumonOldName.val(selectedMenuBumonOldName);
            $taxKubunOldName.val(selectedTaxKubunOldName);
            $("#menuBumonNewName").val($("#menuBumonNew").find("option:selected").text());
            $("#taxKubunNewName").val($("#taxKubunNew").find("option:selected").text());
            break;
        case "confirmInsert":
        case "confirmCopy":
            $tenpoName.val(selectedTenpoName);
            $menuBunrui_1.each((index, element) => {
                menuBunruiName1List.push($(element).text());
            });
            if (menuBunruiName1List.includes("選択なし") || menuBunruiName1List.includes("共通に準ずる")) {
                $menuBunruiName1.val(menuBunruiName1List[0]);
            } else {
                $menuBunruiName1.val(menuBunruiName1List.join("\n"));
            }
            $menuBunrui_2.each((index, element) => {
                menuBunruiName2List.push($(element).text());
            });
            if (menuBunruiName2List.includes("選択なし") || menuBunruiName2List.includes("共通に準ずる")) {
                $menuBunruiName2.val(menuBunruiName2List[0]);
            } else {
                $menuBunruiName2.val(menuBunruiName2List.join("\n"));
            }
            $saleChannelName.val(selectedSaleChannelName);
            $menuBumonOldName.val(selectedMenuBumonOldName);
            $taxKubunOldName.val(selectedTaxKubunOldName);
            break;
        case "showRefer":
        case "confirmDelete":
            break;
        default:
            break;
    }

    //検索実行
    let xForm;
    switch (nextMode) {
        case "confirmInsert":  //編集画面(登録)→確認画面(登録)
        case "confirmUpdate":  //編集画面(更新)→確認画面(更新)
        case "confirmCopy":    //編集画面(複写)→確認画面(複写)
            xForm = editableForm;
            break;
        default:               //その他
            xForm = null;
            break;
    }
    let xMergeData;
    switch (nextMode) {
        case "showRefer":      //TMF570→TMF571（参照画面）
        case "confirmDelete":  //参照画面→確認画面(削除)
        case "cancelDelete":   //確認画面(削除)→参照画面
            xMergeData = [
                {"name": "menuCode", "value": INITIAL_MENU_CODE},
                {"name": "gyotaiCode", "value": INITIAL_GYOTAI_CODE},
                {"name": "tenpoCode", "value": INITIAL_TENPO_CODE},
                {"name": "menuBumonOld", "value": INITIAL_MENU_BUMON_OLD},
                {"name": "nextMode", "value": nextMode}];
            break;
        case "confirmData":　　　//完了画面(登録/更新)→参照画面
            xMergeData = [
                {"name": "menuCode", "value": updatedMenuCode},
                {"name": "gyotaiCode", "value": updatedGyotaiCode},
                {"name": "tenpoCode", "value": updatedTenpoCode},
                {"name": "menuBumonOld", "value": updatedMenuBumonCode},
                {"name": "nextMode", "value": nextMode}];
            break;
        default:
            xMergeData = [
                {"name": "nextMode", "value": nextMode},
            ];
            break;
    }
    as_loadConfirm(aspit.getFormData(xForm, xMergeData));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadConfirm() {
    // システム日付の180日後
    const dateAfter180Days = new Date();
    dateAfter180Days.setDate(dateAfter180Days.getDate() + 180);
    //現情報
    // メニューコード：半角英数＋一部記号・14桁・必須
    const $menuCode = $("#menuCode");
    aspit.modifyZenkakuToHankaku($menuCode);
    if (!aspit.validateNotEmpty($menuCode, "メニューCD")) {
        return false;
    }
    if (!aspit.validateStringCode($menuCode, "メニューCD", 14)) {
        return false;
    }
    // 包材代：半角数字・8桁・必須
    const $packingMaterialFee = $("#packingMaterialFee");
    aspit.modifyZenkakuToHankaku($packingMaterialFee);
    if (!aspit.validateNotEmpty($packingMaterialFee, "包材代")) {
        return false;
    }
    if (!aspit.validateNumeric($packingMaterialFee, "包材代", 8)) {
        return false;
    }
    // 終了日：入力されている場合、正しい日付
    const $endDate_Y = $("#endDate_Y");
    if ($endDate_Y.val() !== "") {
        aspit.modifyZenkakuToHankaku($endDate_Y);
        if (!aspit.validateDateByPrefix("endDate", "終了日", true)) {
            return false;
        }

    }
    // 予約日：入力されている場合、正しい日付
    const $reserveDateOld_Y = $("#reserveDateOld_Y");
    if ($reserveDateOld_Y.val() !== "") {
        aspit.modifyZenkakuToHankaku($reserveDateOld_Y);
        if (!aspit.validateDateByPrefix("reserveDateOld", "予約日", true)) {
            return false;
        }
    }
    const reserveDateOld = new Date(aspit.getDateByPrefix("reserveDateOld"));
    if (reserveDateOld > dateAfter180Days) {
        alert("予約日はシステム日付から１８０日の間で設定して下さい");
        aspit.setFocus($reserveDateOld_Y);
        return false;
    }
    // メニュー名称：50桁・必須
    const $menuNameOld = $("#menuNameOld");
    if (!aspit.validateNotEmpty($menuNameOld, "メニュー名称")) {
        return false;
    }
    if (!aspit.validateMaxLength($menuNameOld, "メニュー名称", 50)) {
        return false;
    }
    // 発注リードタイム：半角数字・1桁・必須
    const $hacchuLeadTimeOld = $("#hacchuLeadTimeOld");
    aspit.modifyZenkakuToHankaku($hacchuLeadTimeOld);
    if (!aspit.validateNotEmpty($hacchuLeadTimeOld, "発注リードタイム")) {
        return false;
    }
    if (!aspit.validateNumeric($hacchuLeadTimeOld, "発注リードタイム", 1)) {
        return false;
    }
    // 売価：半角変換・必須・数値(整数6桁、最小値0、最大値999.99)
    const $baikaOld = $("#baikaOld");
    aspit.modifyZenkakuToHankaku($baikaOld);
    if (!aspit.validateNotEmpty($baikaOld, "売価")) {
        return false;
    }
    if (!aspit.validateNumeric($baikaOld, "売価", 6, 0, 0, 999999)) {
        return false;
    }
    // 原価：半角変換・必須・数値(整数6桁または整数6桁小数点以下2桁、最小値0)
    const $genkaOld = $("#genkaOld");
    const $menuGenkaDecimalFlg = $("#menuGenkaDecimalFlg").val() - 0;
    let decDigit = 0;
    aspit.modifyZenkakuToHankaku($genkaOld);
    if (!aspit.validateNotEmpty($genkaOld, "原価")) {
        return false;
    }
    decDigit = ($menuGenkaDecimalFlg === 0) ? 0 : 2;
    if (!aspit.validateNumeric($genkaOld, "原価", 6, decDigit, 0)) {
        genkaOldErrFlg = true;
        return false;
    }
    // 原価率：半角変換・必須・数値(整数3桁、小数2桁、最小値0、最大値999.99)
    const $genkaRateOld = $("#genkaRateOld");
    aspit.modifyZenkakuToHankaku($genkaRateOld);
    if (!aspit.validateNotEmpty($genkaRateOld, "原価率")) {
        return false;
    }
    if (!aspit.validateNumeric($genkaRateOld, "原価率", 3, 2, 0, 999.99)) {
        return false;
    }

    //新情報
    const $reserveDateNew_Y = $("#reserveDateNew_Y");
    const $menuNameNew = $("#menuNameNew");
    const $hacchuLeadTimeNew = $("#hacchuLeadTimeNew");
    const $baikaNew = $("#baikaNew");
    const $genkaNew = $("#genkaNew");
    const $genkaRateNew = $("#genkaRateNew");
    if (!$menuNameNew.prop("disabled")) {
        if ($reserveDateNew_Y.val() !== "" ||
            $menuNameNew.val() !== "" ||
            $hacchuLeadTimeNew.val() !== "" ||
            $baikaNew.val() !== "" ||
            ($genkaNew.val() !== "" &&
                $genkaNew.val() !== "0") ||
            ($genkaRateNew.val() !== "" &&
                $genkaRateNew.val() !== "0")) {
            // 予約日：入力されている場合、正しい日付・大小チェック
            if ($reserveDateNew_Y.val() !== "") {
                aspit.modifyZenkakuToHankaku($reserveDateNew_Y);
                if (!aspit.validateDateByPrefix("reserveDateNew", "予約日", true)) {
                    return false;
                }
                if (!aspit.validateCompareDateByPrefix("reserveDateOld", "reserveDateNew", "予約日")) {
                    return false;
                }
                const reserveDateNew = new Date(aspit.getDateByPrefix("reserveDateNew"));
                if (reserveDateOld >= reserveDateNew) {
                    alert("新メニューの予約日は現メニューｰの予約日より後に設定して下さい");
                    aspit.setFocus($reserveDateNew_Y);
                    return false;
                }
                if (reserveDateNew > dateAfter180Days) {
                    alert("予約日はシステム日付から１８０日の間で設定して下さい");
                    aspit.setFocus($reserveDateNew_Y);
                    return false;
                }
            }
            // メニュー名称：50桁・必須
            if (!aspit.validateNotEmpty($menuNameNew, "メニュー名称")) {
                return false;
            }
            if (!aspit.validateMaxLength($menuNameNew, "メニュー名称", 50)) {
                return false;
            }
            // 発注リードタイム：半角数字・1桁・必須
            aspit.modifyZenkakuToHankaku($hacchuLeadTimeNew);
            if (!aspit.validateNotEmpty($hacchuLeadTimeNew, "発注リードタイム")) {
                return false;
            }
            if (!aspit.validateNumeric($hacchuLeadTimeNew, "発注リードタイム", 1)) {
                return false;
            }
            // 売価：半角変換・必須・数値(整数6桁、最小値0、最大値999.99)
            aspit.modifyZenkakuToHankaku($baikaNew);
            if (!aspit.validateNotEmpty($baikaNew, "売価")) {
                return false;
            }
            if (!aspit.validateNumeric($baikaNew, "売価", 6, 0, 0, 999999)) {
                return false;
            }
            // 原価：半角変換・必須・数値(整数6桁または整数6桁小数点以下2桁、最小値0)
            aspit.modifyZenkakuToHankaku($genkaNew);
            if (!aspit.validateNotEmpty($genkaNew, "原価")) {
                return false;
            }
            if (!aspit.validateNumeric($genkaNew, "原価", 6, decDigit, 0)) {
                genkaNewErrFlg = true;
                return false;
            }
            // 原価率：半角変換・必須・数値(整数3桁、小数2桁、最小値0、最大値999.99)
            aspit.modifyZenkakuToHankaku($genkaRateNew);
            if (!aspit.validateNotEmpty($genkaRateNew, "原価率")) {
                return false;
            }
            if (!aspit.validateNumeric($genkaRateNew, "原価率", 3, 2, 0, 999.99)) {
                return false;
            }
        }
    }

    // チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadConfirm(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandLoadConfirm, #commandShowCopy, #commandConfirmDelete, #commandBack, #commandDelete").addClass("display-none");
    //完了画面内容を非表示
    $("#registerSteps, #deleteSteps, #actionConfirmDataArea, #resultTableArea").addClass("display-none");
    //処理フェーズを非表示
    $("#registerStepsInput").removeClass("setting-step-current");
    //データエリアをクリア・メッセージを非表示
    $("#dataArea").empty();
    asHideMainMessage();
    $("#messageConfirmArea").addClass("display-none");
    //登録内容の確認画面用変数をクリア
    updatedTenpoCode = null;
    updatedMenuCode = null;
    updatedGyotaiCode = null;
    updatedMenuBumonCode = null;
    //Ajax呼び出し
    aspit.load({
        selector: "#dataArea"
        , name: "as_loadConfirm"
        , url: URL_LOAD_CONFIRM
        , data: vData
        , success: as_loadConfirm_success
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
 * as_loadConfirmの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadConfirm_success(responseText, textStatus, jqXHR) {
    const resultMessage = $("#resultMessage_loadConfirm").val();
    switch ($("#resultCode_loadConfirm").val() - 0) {
        case CODE_SUCCESSFUL:
            const $registerStepsConfirm = $("#registerStepsConfirm");
            //コマンドボタン・メッセージ・進歩バーを表示
            switch (nextMode) {
                case "showRefer":
                case "cancelDelete":
                    //TMF570→TMF571（参照画面）
                    //確認画面(削除)→参照画面
                    $("#commandShowCopy, #commandConfirmDelete,#actionEditDataArea").removeClass("display-none");
                    asShowMainMessage("修正を行う場合は、以下の「内容を修正する」ボタンを押してください。");
                    break;
                case "confirmUpdate":
                    //編集画面(更新)→確認画面(更新)
                    $("#commandBackChange, #commandUpdate,#registerSteps,#messageTextConfirmUpdate").removeClass("display-none");
                    //処理フェーズを表示
                    $registerStepsConfirm.addClass("setting-step-current");
                    break;
                case "confirmInsert":
                case "confirmCopy":
                    //編集画面(登録)→確認画面(登録),編集画面(複写)→確認画面(複写)
                    $("#commandBackChange, #commandInsert,#registerSteps,#messageTextConfirmUpdate").removeClass("display-none");
                    //処理フェーズを表示
                    $registerStepsConfirm.addClass("setting-step-current");
                    break;
                case "confirmDelete":
                    //参照画面→確認画面(削除)
                    $("#commandBack, #commandDelete, #deleteSteps, #messageTextConfirmDelete").removeClass("display-none");
                    //処理フェーズを表示
                    $("#deleteStepsConfirm").addClass("setting-step-current");
                    break;
            }
            break;
        case CODE_TMF571_ERROR_REGISTERED_MENU:
            asShowMainMessage(resultMessage);
            $("#commandBackChange").removeClass("display-none");
            break;
        case CODE_DELETED:
            asShowMainMessage(resultMessage);
            $("#criteriaAreaLoadConfirm").addClass("display-none");
            break;
        case CODE_DELETE_FAILED:
            asShowMainMessage(resultMessage);
            $("#commandDelete").addClass("display-none");
            break;
        default: //CODE_SQL_TIMEOUT,CODE_NO_RECORD,CODE_DB_ERROR
            asShowMainMessage(resultMessage);
            //データエリアをクリア・メッセージを非表示
            $("#dataArea").empty();
            break;
    }
}

//endregion

//region update用の関数（登録・更新処理）

/**
 * updateボタン押下時処理。
 *
 * @param {boolean} isUpdate     更新時はtrue、登録時はfalse
 */
function asOnClick_update(isUpdate) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    if (isUpdate) {
        nextMode = "update";
    } else {
        nextMode = "insert";
    }
    isModified_dataForm = false;

    //更新実行
    const xMergeData = [
        {"name": "nextMode", "value": nextMode}
    ];
    as_update(aspit.getFormData(confirmForm, xMergeData, null));
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_update(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdate, #commandDelete, #commandBackChange, #commandInsert").addClass("display-none");
    //処理フェーズを非表示
    $("#registerStepsConfirm,#deleteStepsConfirm").removeClass("setting-step-current");
    //データエリアをクリア
    $("#dataArea").empty();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_update"
        , url: URL_UPDATE
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            switch (json.resultCode - 0) {
                case CODE_SUCCESSFUL:
                    switch (nextMode) {
                        case "update":
                            asShowMainMessage(getAspitMessage(CODE_UPDATE_SUCCESSFUL));
                            $("#registerStepsUpdateComplete").addClass("setting-step-current");
                            break;
                        case "insert":
                            asShowMainMessage(getAspitMessage(CODE_INSERT_SUCCESSFUL));
                            $("#registerStepsInsertComplete").addClass("setting-step-current");
                            break;
                    }
                    $("#actionConfirmDataArea,#messageConfirmArea,#resultTableArea").removeClass("display-none");
                    //結果画面に更新したメニューの情報を表示する
                    //（店舗名称、メニューコード、分類設定区分、メニュー分類1、メニュー分類2、販売チャネル）
                    $("#tenpoNameResultTable").text(json.tenpoName);
                    $("#menuCodeResultTable").text(json.menuCode);
                    $("#menuBunruiSettingNameResultTable").text(json.menuBunruiSettingName);
                    const $menuBunruiName1ResultTable = $("#menuBunruiName1ResultTable");
                    $menuBunruiName1ResultTable.empty();
                    json.menuBunruiName_1.split("\n").forEach((name) => {
                        $menuBunruiName1ResultTable.append($("<div>").text(name));
                    });
                    const $menuBunruiName2ResultTable = $("#menuBunruiName2ResultTable");
                    $menuBunruiName2ResultTable.empty();
                    json.menuBunruiName_2.split("\n").forEach((name) => {
                        $menuBunruiName2ResultTable.append($("<div>").text(name));
                    });
                    $("#saleChannelNameResultTable").text(json.saleChannelName);

                    //「登録内容の確認」ボタン押下時用に、登録/更新成功したメニューの情報を保持しておく
                    updatedTenpoCode = json.tenpoCode;
                    updatedMenuCode = json.menuCode;
                    updatedGyotaiCode = json.gyotaiCode;
                    updatedMenuBumonCode = json.menuBumonOld;
                    break;
                default:
                    asShowMainMessage(json.resultMessage);
                    break;
            }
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

//region delete用の関数（削除画面）

/**
 * deleteボタン押下時処理。
 */
function asOnClick_delete() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    nextMode = "delete";

    //削除実行
    as_delete(aspit.getFormData(confirmForm, null, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_delete(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandBack, #commandDelete").addClass("display-none");
    //進捗フェーズを非表示
    $("#deleteStepsConfirm").removeClass("setting-step-current");
    //明細Div・メッセージを非表示
    $("#messageTextConfirmDelete").addClass("display-none");
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //データエリアをクリア
    $("#dataArea").empty();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_delete"
        , url: URL_DELETE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            switch (json.resultCode - 0) {
                case CODE_SUCCESSFUL:
                    asShowMainMessage(json.resultMessage);
                    $("#resultTableArea,#messageConfirmArea").removeClass("display-none");
                    //処理フェーズを表示
                    $("#deleteStepsComplete").addClass("setting-step-current");
                    //結果画面に削除されたメニューの情報を表示する
                    //（店舗名称、メニューコード、分類設定区分、メニュー分類1、メニュー分類2、販売チャネル）
                    $("#tenpoNameResultTable").text(json.tenpoName);
                    $("#menuCodeResultTable").text(json.menuCode);
                    $("#menuBunruiSettingNameResultTable").text(json.menuBunruiSettingName);
                    const $menuBunruiName1ResultTable = $("#menuBunruiName1ResultTable");
                    $menuBunruiName1ResultTable.empty();
                    json.menuBunruiName_1.split("\n").forEach((name) => {
                        $menuBunruiName1ResultTable.append($("<div>").text(name));
                    });
                    const $menuBunruiName2ResultTable = $("#menuBunruiName2ResultTable");
                    $menuBunruiName2ResultTable.empty();
                    json.menuBunruiName_2.split("\n").forEach((name) => {
                        $menuBunruiName2ResultTable.append($("<div>").text(name));
                    });
                    $("#saleChannelNameResultTable").text(json.saleChannelName);
                    break;
                default:
                    asShowMainMessage(json.resultMessage);
                    break;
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

//region loadLayerSetMenuBunrui用の関数（メニュー分類選択レイヤー）
/**
 * 全選択・全選択解除
 *
 * @param {boolean} on true:全選択、false:全選択解除
 */
function toggleMenuBunruiCheck(on) {

    $("#criteriaTable_loadLayerSetMenuBunrui .menu-bunrui-check").prop("checked", on);
    isModified_loadLayerSetMenuBunrui = true;
}

/**
 * メニュー分類選択レイヤ入力リセット処理
 *
 */
function asReset_loadLayerSetMenuBunrui() {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //フォームコンポーネントの初期化
    layerForm_loadLayerSetMenuBunrui.reset();

    //編集フラグの初期化
    isModified_loadLayerSetMenuBunrui = false;
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * setMenuBunruiSettingボタン押下時処理。
 */
function asOnClick_loadLayerSetMenuBunrui() {
    asHideMainMessage_loadLayerSetMenuBunrui();
    //レイヤ編集フラグ初期化
    isModified_loadLayerSetMenuBunrui = false;

    //レイヤ表示
    as_loadLayerSetMenuBunrui(aspit.getFormData(editableForm, null, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerSetMenuBunrui(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage_loadLayerSetMenuBunrui();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container",
        name: "as_loadLayerSetMenuBunrui",
        url: URL_LOAD_LAYER_SET_MENU_BUNRUI,
        data: vData,
        success: () => {
            const resultCode = +$("#resultCode_loadLayerSetMenuBunrui").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //レイヤ表示
                aspit.openLayer(xLayerLevel);
            } else {
                aspit.openLayer(xLayerLevel);
                asShowMainMessage_loadLayerSetMenuBunrui("メニュー分類マスタが存在しません。");
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        },
        error: () => {
            //Ajaxエラー
            asShowMainMessage_loadLayerSetMenuBunrui(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        },
        complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メニュー分類選択レイヤメッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage_loadLayerSetMenuBunrui(vMessage) {
    $("#messageText_loadLayerSetMenuBunrui").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerSetMenuBunrui").removeClass("display-none");
}

/**
 * メニュー分類選択レイヤメッセージ表示ブロックを非表示にする。
 */
function asHideMainMessage_loadLayerSetMenuBunrui() {
    $("#messageText_loadLayerSetMenuBunrui").empty();
    $("#messageContainer_loadLayerSetMenuBunrui").addClass("display-none");
}

/**
 * 更新ボタン押下処理。
 * 編集画面に選択内容を反映する
 */
function asOnClick_updateMenuBunrui() {
    //選択内容を取得
    const $check = $("#criteriaTable_loadLayerSetMenuBunrui input.menu-bunrui-check:checked");
    let menuBunrui1List = [];
    let menuBunrui2List = [];
    $check.each((index, element) => {
        if ($(element).data("menuBunrui") === "メニュー分類1") {
            menuBunrui1List.push($(element).data("bunruiCode"));
        } else {
            menuBunrui2List.push($(element).data("bunruiCode"));
        }
    });

    //選択内容を編集画面に反映
    if (menuBunrui1List.length === 0) {
        menuBunrui1List = [0];
    }
    if (menuBunrui2List.length === 0) {
        menuBunrui2List = [0];
    }
    $("#menuBunrui_1").val(menuBunrui1List);
    $("#menuBunrui_2").val(menuBunrui2List);

    //レイヤ編集フラグ初期化
    isModified_loadLayerSetMenuBunrui = false;

    //レイヤーを閉じる
    aspit.closeLayer(1);
}

//endregion

//region セレクトボックス変更時処理
/**
 * 店舗セレクトの変更時処理
 *
 * @param {object} vObj 店舗セレクトオブジェクト
 */
function asChange_tenpo(vObj) {

    aspit.openLoadingWait();
    // 店舗 -> メニュー部門名称・現、
    //     -> メニュー部門名称・新、
    jQuery.when(dfd_menuBumonOld(), dfd_menuBumonNew())
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        })
        .always(aspit.closeLoadingWait);
}

//endregion
