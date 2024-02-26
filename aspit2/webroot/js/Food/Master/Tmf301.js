/*以下、グローバル変数定義 */
/*global editableForm: false */
/*global URL_LOAD_EDITABLE: false */
/*global URL_LOAD_CONFIRM: false */
/*global URL_UPDATE: false */
/*global URL_DELETE: false */
/*global INITIAL_MODE: false */
/*global INITIAL_MENU_CODE: false */
/*global INITIAL_GYOTAI_CODE: false */
/*global CODE_TMF301_ERROR_REGISTERED_MENU: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */

//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。

/**
 * 「メニューマスタ詳細」画面用JavaScriptファイル
 *
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
 */

/**
 * データフォームの要素定義
 *
 * @typedef {Object} editableForm
 * @property {string} gyotaiName
 * @property {Object} menuCode
 * @property {Object} menuBunruiSetting
 * @property {Object} menuBunruiSettingName
 * @property {Object} menuCategory_1
 * @property {Object} menuCategoryName_1
 * @property {Object} menuCategory_2
 * @property {Object} menuCategoryName_2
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

//現在の画面のmode
let mode;
//押されたボタンに応じて、次の処理に渡すべきmode
let nextMode;
//DateObj
let endDate;
let reserveDateOld;
let reserveDateNew;
//編集フラグ
let isModified_dataForm;
//セレクトボックス用のDeferredインタフェース
let dfd_gyotai;
let dfd_menuBumonOld;
let dfd_menuBumonNew;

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
        //TODO: エラー画面で必要な処理がある場合ここに実装が必要です。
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
                //TODO 後で考える「現在の画面のmode」と「押されたボタンに応じて、次の処理に渡すべきmode」
                //次へ（コマンドリスト）
                switch (mode) {
                    case "showUpdate":
                        nextMode = "confirmUpdate";
                        break;
                    case "showCopy":
                        nextMode = "confirmCopy";
                        break;
                    case "showInsert":
                        nextMode = "confirmInsert";
                        break;
                }
                asOnClick_loadConfirm();
                break;
            case "commandBackChange":
                //入力内容の修正（コマンドリスト）
                switch (mode) {
                    case "confirmUpdate":
                        nextMode = "showUpdate";
                        break;
                    case "confirmCopy":
                        nextMode = "showCopy";
                        break;
                    case "confirmInsert":
                        nextMode = "showInsert";
                        break;
                }
                asOnClick_loadEditable();
                break;
            case "commandUpdate":
                //更新（コマンドリスト）
                nextMode = "update";
                asOnClick_update();
                break;
            case "commandInsert":
            case "confirmCopy":
                //登録（コマンドリスト）
                nextMode = "insert";
                asOnClick_update();
                break;
            case "commandBack":
                //戻る（コマンドリスト）
                nextMode = "showRefer";
                asOnClick_loadConfirm();
                break;
            case "commandDelete":
                //削除（コマンドリスト）
                asOnClick_delete();
                break;
            case "actionConfirmData":
                //登録内容の確認
                nextMode = "confirmDate";
                asOnClick_loadConfirm();
                break;
            case "actionResetCriteriaBase":
                //入力リセット（編集画面コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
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
    // 終了日
    aspit.setStandardMinYear(MIN_YEAR);
    aspit.setStandardMaxYear(MAX_YEAR);
    baseDate = aspit.getDateObj("endDate", "終了日");
    // 予約日（現情報）
    reserveDateOld = aspit.getDateObj("reserveDateOld", "予約日");
    // 予約日（新情報）
    reserveDateNew = aspit.getDateObj("reserveDateNew", "予約日");
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */

    //業態セレクト用
    const gyotaiCriteriaFactory = function () {
        return {};
    };
    dfd_gyotai = aspit.createSelectboxDeferred("gyotai", "#gyotai", "code", "name", gyotaiCriteriaFactory, "", false, []);
    //メニュー部門セレクト用（現情報）
    const menuBumonOldCriteriaFactory = function () {
        return {};
    };
    dfd_menuBumonOld = aspit.createSelectboxDeferred("menuBumon", "#menuBumonOld", "code", "name", menuBumonOldCriteriaFactory, true, "0", []);
    //メニュー部門セレクト用（新情報）
    const menuBumonNewCriteriaFactory = function () {
        return {};
    };
    dfd_menuBumonNew = aspit.createSelectboxDeferred("menuBumon", "#menuBumonNew", "code", "name", menuBumonNewCriteriaFactory, true, "0", []);

    /*--------------------
     * 検索レイヤ表示用
     */
    //業態検索レイヤ
    aspit.addSearchLayer("gyotai", "#gyotaiLabel", 1, "#gyotai", "code", "name", gyotaiCriteriaFactory);


    /*--------------------
     * データフォームイベント割り当て
     */
    //データフォーム：編集フラグの有効可
    $(document).on("change", "#dataForm input", function () {
        isModified_dataForm = true;
    });

    /*--------------------
     * 編集画面イベント割り当て
     */
    //編集画面：原価再計算ボタン・現
    $(document).on("click", "#recalculateGenkaOld", function () {
        asOnClick_genkaOldReCalculate("genkaOld");
    });
    //編集画面：原価再計算ボタン・新
    $(document).on("click", "#recalculateGenkaNew", function () {
        asOnClick_genkaNewReCalculate("genkaNew");
    });
    //編集画面：原価率再計算ボタン・現
    $(document).on("click", "#recalculateGenkaRateOld", function () {
        asOnClick_genkaOldReCalculate("genkaRateOld");
    });
    //編集画面：原価率再計算ボタン・新
    $(document).on("click", "#recalculateGenkaRateNew", function () {
        asOnClick_genkaNewReCalculate("genkaRateOld");
    });
    //編集画面：レシピ原価反映ボタン・現
    $(document).on("click", "#recipiGenkaReflectOld", function () {
        asOnClick_recipiGenkaReflect(0);
    });
    //編集画面：レシピ原価反映ボタン・新
    $(document).on("click", "#recipiGenkaReflectNew", function () {
        asOnClick_recipiGenkaReflect(1);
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
    mode = "";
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
 */
function asOnClick_Reset() {
    //フォームコンポーネントの初期化
    editableForm.reset();
}

/**
 * loadEditableボタン押下時処理。
 */
function asOnClick_loadEditable() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (isModified_dataForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_dataForm = false;

    //検索実行
    let xForm;
    switch (true) {
        case nextMode === "showUpdate":                   //参照画面→更新画面
        case nextMode === "showCopy":                     //参照画面→複写画面
        case nextMode === "showInsert" && mode !== "":    //入力内容の確認画面→新規登録画面
            xForm = confirmForm;
            break;
        default:               //その他
            xForm = null;
            break;
    }
    const xMergeData = [
        {"name": "mode", "value": nextMode},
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
    //データエリアをクリア
    $("#dataArea").empty();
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
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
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
    switch ($("#resultCode_loadEditable").val() - 0) {
        case CODE_SUCCESSFUL:
            mode = nextMode;
            //コマンドボタンを表示
            $("#commandLoadConfirm").removeClass("display-none");
            $("#registerSteps").removeClass("display-none");
            //処理フェーズを表示
            $("#registerStepsInput").addClass("setting-step-current");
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
 * 再計算ボタン押下時処理。(現情報）
 * 原価を算出して、原価率に結果をセットする。
 * 原価率を算出して、原価に結果をセットする。
 *
 * @param vName 選択ボタン識別（原価・現：genkaOld、原価率・現：genkaRateOld）
 */
function asOnClick_genkaOldReCalculate(vName) {
    const $genkaAgainCalcTaxKubun = $("input[name='genkaAgainCalcTaxKubun']:checked").val();
    const $taxKubunOld = $("#taxKubunOld").val();
    let $baika;
    //消費税率の使用有無チェック
    if ((($genkaAgainCalcTaxKubun === "1") && (($taxKubunOld === "0") || ($taxKubunOld === "2"))) || (($genkaAgainCalcTaxKubun === "2") && ($taxKubunOld === "1"))) {
        //原価：税抜　かつ　消費税区分：外税または非課税
        //原価：税込　かつ　消費税区分：内税
        $baika = $("#baikaOld").val();
    } else {
        //計算に使用する消費税率（M_ｺﾝﾄﾛｰﾙ）を取得する
        const vUseTaxRate = asGetTaxRate(0);

        //消費税区分："内税"
        if ($taxKubunOld === "1") {
            //税抜きした売価を求める　※切り上げ
            $baika = Math.ceil($("#baikaOld").val() / (1 + vUseTaxRate / 100));
        } else {
            //税込した売価を求める　※切捨て
            $baika = Math.floor($("#baikaOld").val() * (1 + vUseTaxRate / 100));
        }
    }

    const $genkaRateOld = $("#genkaRateOld").val();
    const $genkaOld = $("#genkaOld").val();
    const $recipiGenkaOld = $("#recipiGenkaOld").val();
    switch (vName) {
        case "genkaOld":
            //原価計算
            $("#genkaOld").val("");
            if ($genkaRateOld !== "" && $genkaOld === "") {
                $("#genkaOld").val(Math.round(($baika * ($genkaRateOld / 100), 2)));
                if ($("#genkaOld").val() === "NaN") {
                    $("#genkaOld").val(0);
                }
            }
            break;
        case "genkaRateOld":
            //原価率計算
            $("#genkaRateOld").val("");
            if ($genkaOld !== "" && $genkaRateOld === "") {
                $("#genkaRateOld").val((Math.round(($genkaOld / $baika * 100 * 100), 2)) / 100);
                if ($("#genkaRateOld").val() === "NaN") {
                    $("#genkaRateOld").val(0);
                }
            }
            //レシピ原価反映の原価計算
            if ($recipiGenkaOld !== "" && $("#baikaOld").val() !== "") {
                $("#recipiGenkaOld").val((Math.round(($recipiGenkaOld / $baika * 100 * 100)), 2) / 100);
                if ($("#recipiGenkaOld").val() === "NaN") {
                    $("#recipiGenkaOld").val(0);
                }
                $("#recipiGenkaOld").text($("#recipiGenkaOld").val());
            }
            break;
    }
}


/**
 * 再計算ボタン押下時処理。(新情報）
 * 原価を算出して、原価率に結果をセットする。
 * 原価率を算出して、原価に結果をセットする。
 *
 * @param vName 選択ボタン識別（原価・新：genkaNew、原価率・現：genkaRateNew）
 */
function asOnClick_genkaNewReCalculate(vName) {
    const $genkaAgainCalcTaxKubun = $("input[name='genkaAgainCalcTaxKubun']:checked").val();
    const $taxKubunNew = $("#taxKubunNew");
    let $baika;
    //消費税率の使用有無チェック
    if ((($genkaAgainCalcTaxKubun === "1") && (($taxKubunNew === "0") || ($taxKubunNew === "2"))) || (($genkaAgainCalcTaxKubun === "2") && ($taxKubunNew === "1"))) {
        //原価：税抜　かつ　消費税区分：外税または非課税
        //原価：税込　かつ　消費税区分：内税
        $baika = $("#baikaNew");
    } else {
        //計算に使用する消費税率（M_ｺﾝﾄﾛｰﾙ）を取得する
        const vUseTaxRate = asGetTaxRate(1);

        //消費税区分："内税"
        if ($taxKubunNew === "1") {
            //税抜きした売価を求める　※切り上げ
            $baika = Math.ceil($("#baikaNew").val() / (1 + vUseTaxRate / 100));
        } else {
            //税込した売価を求める　※切捨て
            $baika = Math.floor($("#baikaNew").val() * (1 + vUseTaxRate / 100));
        }
    }

    const $genkaRateNew = $("#genkaRateNew").val();
    const $genkaNew = $("#genkaNew").val();
    const $recipiGenkaNew = $("#recipiGenkaNew").val();
    switch (vName) {
        case "genkaNew":
            //原価計算
            $("#genkaNew").val("");
            if ($genkaRateNew !== "" && $genkaNew === "") {
                $("#genkaNew").val(Math.round(($baika * ($genkaRateNew / 100)), 2));
                if ($("#genkaNew").val() === "NaN") {
                    $("#genkaNew").val(0);
                }
            }
            break;
        case "genkaRateNew":
            //原価率計算
            $("#genkaRateNew").val("");
            if ($genkaNew !== "" && $genkaRateNew === "") {
                $("#genkaRateNew").val((Math.round(($genkaNew / $baika * 100 * 100)), 2) / 100);
                if ($("#genkaRateNew").val() === "NaN") {
                    $("#genkaRateNew").val(0);
                }
            }
            //レシピ原価反映の原価計算
            if ($recipiGenkaNew !== "" && $("#baikaNew").val() !== "") {
                $("#recipiGenkaNew").val((Math.round(($recipiGenkaNew / $baika * 100 * 100)), 2) / 100);
                if ($("#recipiGenkaNew").val() === "NaN") {
                    $("#recipiGenkaNew").val(0);
                }
                $("#recipiGenkaNew").text($("#recipiGenkaNew").val());
            }
            break;
    }
}

/**
 * 消費税率（M_ｺﾝﾄﾛｰﾙ）を取得する
 *
 * @param vNewOldKbn 新旧処理区分  0:旧（現）、1:新
 * @return taxRate 算出した消費税率
 */
function asGetTaxRate(vNewOldKbn) {
    let $judgDate;
    let $taxRateKubun;
    let $taxRate;
    if (vNewOldKbn === 0) {
        $judgDate = $("#reserveDateOld_Y").val() + "/" + $("#reserveDateOld_M").val() + "/" + $("#reserveDateOld_D").val();
        $taxRateKubun = $("input[name='taxRateKubunOld']:checked").val();
    } else {
        $judgDate = $("#reserveDateNew").val();
        $taxRateKubun = $("input[name='taxRateKubunNew']:checked").val();
    }
    if ($judgDate === "//") {
        //予約日が未入力の場合、本日日付で消費税率を判断する
        const toDay = new Date();
        $judgDate = toDay.getFullYear() + "/" + toDay.getMonth() + "/" + toDay.getDate();
    }
    //TODO:計算に使用する消費税率（M_ｺﾝﾄﾛｰﾙ）を取得する、$taxRateはダミー値
    switch (true) {
        case $judgDate >= "2019/10/01":
            //新消費税区分
            if ($taxRateKubun === "1") {
                //消費税率
                $taxRate = 10.00;
            } else {
                //軽減税率
                $taxRate = 8.00;
            }
            break;
        case $judgDate < "2019/10/01":
            //旧消費税区分
            if ($taxRateKubun === "1") {
                //消費税率
                $taxRate = 10.00;
            } else {
                //軽減税率
                $taxRate = 8.00;
            }
            break;
    }
    return $taxRate;
}

/**
 * 消費税率（M_ｺﾝﾄﾛｰﾙ）を取得する
 *
 * @param vNewOldKbn 新旧処理区分  0:旧（現）、1:新
 */
function asOnClick_recipiGenkaReflect(vNewOldKbn) {
}

//endregion

//region loadConfirm用の関数（参照確認画面）

/**
 * loadConfirmボタン押下時処理。
 */
function asOnClick_loadConfirm() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_loadConfirm() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    // if (!afValidate_loadConfirm()) {
    //     return;
    // }

    //確認画面/完了画面での名称を取得
    let menuCategoryName1List = [];
    let menuCategoryName2List = [];
    switch (nextMode) {
        case "showRefer":
        case "confimDelete":
            break;
        case "confirmUpdate":
            $("#gyotaiName").val($("#gyotai").find("option:selected").text());
            $("#menuCategory_1").find("option:selected").each((index, element) => {
                menuCategoryName1List.push($(element).text());
            });
            $("#menuCategory_2").find("option:selected").each((index, element) => {
                menuCategoryName2List.push($(element).text());
            });
            $("#saleChannelName").val($("#saleChannel").find("option:selected").text());
            $("#menuBumonOldName").val($("#menuBumonOld").find("option:selected").text());
            $("#abcKubunOldName").val($("#abcKubunOld").find("option:selected").text());
            $("#taxKubunOldName").val($("#taxKubunOld").find("option:selected").text());
            $("#menuBumonNewName").val($("#menuBumonNew").find("option:selected").text());
            $("#abcKubunNewName").val($("#abcKubunNew").find("option:selected").text());
            $("#taxKubunNewName").val($("#taxKubunNew").find("option:selected").text());
            break;
        default:
            $("#gyotaiName").val($("#gyotai").find("option:selected").text());
            $("#menuCategory_1").find("option:selected").each((index, element) => {
                menuCategoryName1List.push($(element).text());
            });
            $("#menuCategory_2").find("option:selected").each((index, element) => {
                menuCategoryName2List.push($(element).text());
            });
            $("#saleChannelName").val($("#saleChannel").find("option:selected").text());
            $("#menuBumonOldName").val($("#menuBumonOld").find("option:selected").text());
            $("#abcKubunOldName").val($("#abcKubunOld").find("option:selected").text());
            $("#taxKubunOldName").val($("#taxKubunOld").find("option:selected").text());
            break;
    }

    //検索実行
    let xForm;
    switch (nextMode) {
        case "confirmInsert":  //新規登録画面→参照画面
        case "confirmUpdate":  //更新画面→参照画面
        case "confirmCopy":    //複写画面→参照画面
            xForm = editableForm;
            break;
        default:               //その他
            xForm = null;
            break;
    }
    let xMergeData;
    switch (nextMode) {
        case "showRefer":  //TMF300→TMF301（参照画面）
            xMergeData = [
                {"name": "menuCode", "value": INITIAL_MENU_CODE},
                {"name": "gyotaiCode", "value": INITIAL_GYOTAI_CODE},
                {"name": "mode", "value": nextMode}];
            break;
        case "confimDelete":  //参照画面→削除確認画面
            xMergeData = [
                {"name": "mode", "value": nextMode}];
            break;
        default:
            xMergeData = [
                {"name": "mode", "value": nextMode},
                {"name": "menuCategoryName1List", "value": menuCategoryName1List},
                {"name": "menuCategoryName2List", "value": menuCategoryName2List}];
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
    //現情報
    // メニューコード：半角英数＋一部記号・14桁・必須
    const $menuCode = $("#menuCode");
    //半角変換
    aspit.modifyZenkakuToHankaku($menuCode);
    if (!aspit.validateNotEmpty($menuCode, "メニューCD")) {
        return false;
    }
    if (!aspit.validateMaxLength($menuCode, "メニューCD", 14)) {
        return false;
    }
    // 包材代：半角数字・8桁・必須
    const $packingMaterialFee = $("#packingMaterialFee");
    //半角変換
    aspit.modifyZenkakuToHankaku($packingMaterialFee);
    if (!aspit.validateNotEmpty($packingMaterialFee, "包材代")) {
        return false;
    }
    if (!aspit.validateNumeric($packingMaterialFee, "包材代", 8)) {
        return false;
    }
    // 終了日：入力されている場合、正しい日付
    const $endDate = $("#endDate_Y");
    if ($endDate === "") {
        //半角変換
        aspit.modifyZenkakuToHankaku($endDate);
        if (aspit.getDateByPrefix("endDate") === "") {
            alert("日付の設定が誤っています");
            return false;
        }
    }
    // 予約日：入力されている場合、正しい日付
    const $reserveDateOld = $("#reserveDateOld_Y");
    if ($reserveDateOld === "") {
        //半角変換
        aspit.modifyZenkakuToHankaku($reserveDateOld);
        if (aspit.getDateByPrefix("reserveDateOld") === "") {
            alert("日付の設定が誤っています");
            return false;
        }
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
    //半角変換
    aspit.modifyZenkakuToHankaku($hacchuLeadTimeOld);
    if (!aspit.validateNotEmpty($hacchuLeadTimeOld, "発注リードタイム")) {
        return false;
    }
    if (!aspit.validateNumeric($hacchuLeadTimeOld, "発注リードタイム", 1)) {
        return false;
    }
    // 売価：半角数字・1桁・必須
    const $baikaOld = $("#baikaOld");
    //半角変換
    aspit.modifyZenkakuToHankaku($baikaOld);
    if (!aspit.validateNotEmpty($baikaOld, "売価")) {
        return false;
    }
    if (!aspit.validateNumeric($baikaOld, "売価", 8)) {
        return false;
    }
    // 原価：半角数字・8桁・必須
    const $genkaOld = $("#genkaOld");
    //半角変換
    aspit.modifyZenkakuToHankaku($genkaOld);
    if (!aspit.validateNotEmpty($genkaOld, "原価")) {
        return false;
    }
    if (!aspit.validateNumeric($genkaOld, "原価", 8)) {
        return false;
    }
    // 原価率：半角数字・1桁・必須
    const $genkaRateOld = $("#genkaRateOld");
    //半角変換
    aspit.modifyZenkakuToHankaku($genkaRateOld);
    if (!aspit.validateNotEmpty($genkaRateOld, "原価率")) {
        return false;
    }

    //新情報
    let formElements = document.forms.editableForm;
    if (!formElements.reserveDateNew.disabled) {
        // 予約日：入力されている場合、正しい日付
        const $reserveDateNew = $("#reserveDateNew_Y");
        if ($reserveDateNew === "") {
            //半角変換
            aspit.modifyZenkakuToHankaku($reserveDateNew);
            if (aspit.getDateByPrefix("reserveDateNew") === "") {
                alert("日付の設定が誤っています");
                return false;
            }
        }
        // メニュー名称：50桁・必須
        const $menuNameNew = $("#menuNameNew");
        if (!aspit.validateNotEmpty($menuNameNew, "メニュー名称")) {
            return false;
        }
        if (!aspit.validateMaxLength($menuNameNew, "メニュー名称", 50)) {
            return false;
        }
        // 発注リードタイム：半角数字・1桁・必須
        const $hacchuLeadTimeNew = $("#hacchuLeadTimeNew");
        //半角変換
        aspit.modifyZenkakuToHankaku($hacchuLeadTimeNew);
        if (!aspit.validateNotEmpty($hacchuLeadTimeNew, "発注リードタイム")) {
            return false;
        }
        if (!aspit.validateNumeric($hacchuLeadTimeNew, "発注リードタイム", 1)) {
            return false;
        }
        // 売価：半角数字・1桁・必須
        const $baikaNew = $("#baikaNew");
        //半角変換
        aspit.modifyZenkakuToHankaku($baikaNew);
        if (!aspit.validateNotEmpty($baikaNew, "売価")) {
            return false;
        }
        if (!aspit.validateNumeric($baikaNew, "売価", 8)) {
            return false;
        }
        // 原価：半角数字・8桁・必須
        const $genkaNew = $("#genkaNew");
        //半角変換
        aspit.modifyZenkakuToHankaku($genkaNew);
        if (!aspit.validateNotEmpty($genkaNew, "原価")) {
            return false;
        }
        if (!aspit.validateNumeric($genkaNew, "原価", 8)) {
            return false;
        }
        // 原価率：半角数字・1桁・必須
        const $genkaRateNew = $("#genkaRateNew");
        //半角変換
        aspit.modifyZenkakuToHankaku($genkaRateNew);
        if (!aspit.validateNotEmpty($genkaRateNew, "原価率")) {
            return false;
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
    const xMenuCode = $("#menuCode").val();
    switch ($("#resultCode_loadConfirm").val() - 0) {
        case CODE_SUCCESSFUL:
            mode = nextMode;
            //コマンドボタン・メッセージ・進歩バーを表示
            switch (mode) {
                case "showRefer":
                    //TMF300→TMF301（参照画面）
                    $("#commandShowCopy, #commandConfirmDelete,#actionEditDataArea").removeClass("display-none");
                    asShowMainMessage("修正を行う場合は、以下の「内容を修正する」ボタンを押してください。");
                    break;
                case "confirmUpdate":
                    //更新画面→確認画面(更新)
                    $("#commandBackChange, #commandUpdate,#registerSteps,#messageTextConfirmUpdate").removeClass("display-none");
                    //処理フェーズを表示
                    $("#registerStepsConfirm").addClass("setting-step-current");
                    break;
                case "confirmInsert":
                case "confirmCopy":
                    //複写画面→確認画面(登録),新規登録画面→確認画面(登録)
                    $("#commandBackChange, #commandInsert,#registerSteps,#messageTextConfirmUpdate").removeClass("display-none");
                    //処理フェーズを表示
                    $("#registerStepsConfirm").addClass("setting-step-current");
                    break;
                case "confirmDelete":
                    //参照画面→確認画面(削除)
                    $("#commandBack, #commandDelete, #deleteSteps, #messageTextConfirmDelete").removeClass("display-none");
                    //処理フェーズを表示
                    $("#deleteStepsConfirm").addClass("setting-step-current");
                    break;
            }
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_TMF301_ERROR_REGISTERED_MENU:
            asShowMainMessage("メニューコード「" + xMenuCode + "」は、他のユーザーにより登録済みです。");
            $("#commandBack").removeClass("display-none");
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

//endregion

//region update用の関数（登録・更新処理）

/**
 * updateボタン押下時処理。
 */
function asOnClick_update() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_dataForm = false;

    //更新実行
    as_update(aspit.getFormData(confirmForm, null, null));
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
            mode = nextMode;
            switch (mode) {
                case "update":
                    asShowMainMessage(getAspitMessage(CODE_UPDATE_SUCCESSFUL));
                    break;
                case "insert":
                    asShowMainMessage(getAspitMessage(CODE_INSERT_SUCCESSFUL));
                    break;
            }
            $("#actionConfirmDataArea,#messageConfirmArea,#resultTableArea").removeClass("display-none");
            $("#registerStepsComplete").addClass("setting-step-current");
            //結果画面に更新したメニューの情報を表示する
            $("#gyotaiNameResultTable").text(json.gyotaiName);
            $("#menuCodeResultTable").text(json.menuCode);
            $("#menuBunruiSettingNameResultTable").text(json.menuBunruiSettingName);
            $("#menuCategoryName1ResultTable").text(json.menuCategoryName_1);
            $("#menuCategoryName2ResultTable").text(json.menuCategoryName_2);
            $("#saleChannelNameResultTable").text(json.saleChannelName);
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
            asShowMainMessage(json.resultMessage);
            $("#resultTableArea,#messageConfirmArea").removeClass("display-none");
            //処理フェーズを表示
            $("#deleteStepsComplete").addClass("setting-step-current");
            //結果画面に削除されたメニューの情報を表示する
            $("#gyotaiNameResultTable").text(json.gyotaiName);
            $("#menuCodeResultTable").text(json.menuCode);
            $("#menuBunruiSettingNameResultTable").text(json.menuBunruiSettingName);
            $("#menuCategoryName1ResultTable").text(json.menuCategoryName_1);
            $("#menuCategoryName2ResultTable").text(json.menuCategoryName_2);
            $("#saleChannelNameResultTable").text(json.saleChannelName);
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
