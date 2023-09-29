/*以下、グローバル変数定義 */
/*global dataForm: false */
/*global requestForm: false */

/*global URL_LOAD_DATA: false */
/*global URL_UPDATE_RECORD: false */

/*global VIEW_TYPE_INPUT: false */
/*global VIEW_TYPE_UPDATE: false */
/*global VIEW_TYPE_CONFIRM: false */
/*global VIEW_TYPE_RECONFIRM: false */
/*global VIEW_TYPE_PUBLISH: false */
/*global VIEW_TYPE_COMPLETE: false */
/*global VIEW_TYPE_TEMP: false */
/*global VIEW_TYPE_SHONIN: false */


/**
 * 「商品情報登録」画面用JavaScriptファイル
 *
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */

/**
 * データフォームの要素定義 TODO:dataForm → inputForm, requestForm に書き換え
 *
 * @typedef {Object} dataForm
 * @property {Object} enableSearchName
 * @property {Object} minAmount
 * @property {Object} maxAmount
 */

//DateObj
//編集フラグ
let isModified_dataForm;
//セレクトボックス用のDeferredインタフェース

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
    /*--------------------
     * 画面固有の中断判定
     * ・Fmf020Controller の index() にてerror画面が表示された場合の対応
     * ・asInitialize -> as_loadData と処理される想定のため、
     *   if (!$("#criteriaTable").length) では判定できない（index.ctpには無いので常時trueとなってしまう）。
     */
    if ($("#resultCode").val() - 0 === CODE_DB_ERROR) {
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandOpenWindowTMF210":
                //食材登録（コマンドリスト）
                // TODO: 実装まだ
                console.log("commandOpenWindowTMF210");
                break;
            case "commandOpenWindowTMF430":
                //食材登録（コマンドリスト）
                // TODO: 実装まだ
                console.log("commandOpenWindowTMF430");
                break;
            case "commandLoadDataCopy":
                //複写登録（コマンドリスト）
                // TODO: 実装まだ
                console.log("commandLoadDataCopy");
                break;
            case "commandLoadHistoryLayer":
                //変更履歴（コマンドリスト）
                // TODO: 実装まだ
                console.log("commandLoadHistoryLayer");
                break;
            case "commandOpenWindowTmf310":
                //レシピマスタ（コマンドリスト）
                // TODO: 実装まだ
                console.log("commandOpenWindowTmf310");
                break;
            case "commandLoadOutputLayer":
                //規格書出力（コマンドリスト）
                // TODO: 実装まだ
                console.log("commandLoadOutputLayer");
                break;
            case "commandUpdateConfirm":
                //確認（コマンドリスト）
                // TODO: 実装まだ
                console.log("commandUpdateConfirm");
                break;
            case "commandDelete":
                //削除（コマンドリスト）
                // TODO: 実装まだ
                console.log("commandDelete");
                break;
            case "commandUpdateTemp":
                //一時保存（コマンドリスト）
                // TODO: 実装まだ
                console.log("commandUpdateTemp");
                break;
            case "commandLoadDataBack":
                //入力内容の修正（コマンドリスト）
                // TODO: 実装まだ
                console.log("commandLoadDataBack");
                break;
            case "commandLoadDataNext":
                //次へ（コマンドリスト）
                // TODO: 実装まだ
                console.log("commandLoadDataNext");
                break;
            case "commandUpdate":
                //登録（コマンドリスト）
                // TODO: 実装まだ
                console.log("commandUpdate");
                break;
            case "commandUpdateShonin":
                //承認（コマンドリスト）
                // TODO: 実装まだ
                console.log("commandUpdateShonin");
                break;
            case "commandLoadRejectLayer":
                //却下（コマンドリスト）
                // TODO: 実装まだ
                console.log("commandLoadRejectLayer");
                break;
            case "actionResetCriteria":
                // TODO: タブ毎の入力リセット？
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            default:
                if (!this.id.indexOf("actionLoadTempData")) {
                    //一時保存データ読込画面：一時保存データ -> 読込ボタン
                    // TODO: 実装まだ
                    console.log(this.id);
                } else if (!this.id.indexOf("actionLoadWorkData")) {
                    //一時保存データ読込画面：更新未完了データ -> 読込ボタン
                    // TODO: 実装まだ
                    console.log(this.id);
                } else if (!this.id.indexOf("actionToggleCategory")) {
                    //カテゴリ開閉ボタン
                    asOnClick_toggleCategory(this);
                } else if (!this.id.indexOf("actionEnableImage")) {
                    //画像情報：登録ボタン
                    asOnClick_enableImage(this);
                } else if (!this.id.indexOf("actionDisableImage")) {
                    //画像情報：削除ボタン
                    asOnClick_disableImage(this);
                }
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
     * セレクトボックスDeferredインタフェース作成
     */
    /*--------------------
     * 検索レイヤ表示用
     */
    //ＪＩＣＦＳコード（標準分類）
    $(document).on("click", "#jicfsSearch", () => {
        aspit.openSfJicfsSearchLayer("jicfsArea", "jicfsCode", "jicfsName");
    });
    /*--------------------
     * 入力画面、確認画面イベント割り当て
     */
    //項目説明レイヤ
    $(document).on("click", ".description", function () {
        const xDescriptionId = $(this).find(".id").val();
        const $xLayerContainer = $("#" + xDescriptionId);
        const xTitle = $(this).find(".title").val();
        const xText = $(this).find(".text").val();
        $xLayerContainer.find(".title-main").find("span").html(xTitle);
        $xLayerContainer.find(".description-text").html(xText);
    });
    //タブ切替
    $(document).on("click", "#tabArea_loadData .criteria-tab-item-off", function () {
        asOnClick_loadData_tab(this);
    });
    //データフォーム：編集フラグの有効可
    $(document).on("change", "#dataForm input", function () {
        isModified_dataForm = true;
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
        dataForm.reset();
    }
    //表示制御
    //セレクトボックス初期化処理
    //TODO: 下記の例のように、aspit.closeLoadingWait()が初期処理の最後にどこかで呼び出されるように実装する必要があります。
    //TODO: 例１）セレクトボックスがある場合(通常)
    //TODO:       →下記のように.then()でメソッドチェーン。
    //TODO:     dfd_kigyo()
    //TODO:         .then(dfd_tenpo)
    //TODO:         .then(dfd_bumon)
    //TODO:         .fail(function () {
    //TODO:             asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    //TODO:         })
    //TODO:         .always(aspit.closeLoadingWait);
    //TODO: 例２）セレクトボックス初期化後に検索処理を走らせる場合
    //TODO:       →done()で検索処理を呼び、そっちで待ち合わせ画像を非表示化。
    //TODO:     dfd_kigyo()
    //TODO:         .then(dfd_tenpo)
    //TODO:         .then(dfd_bumon)
    //TODO:         .done(function () {
    //TODO:             if (INITIALIZE_SEARCH_FLAG && !vResetFlg) {
    //TODO:                 asInitialize_loadMeisai();
    //TODO:             } else {
    //TODO:                 aspit.closeLoadingWait();
    //TODO:             }
    //TODO:         })
    //TODO:         .fail(function () {
    //TODO:             asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    //TODO:             aspit.closeLoadingWait();
    //TODO:         });
    //TODO: 例３）セレクトボックスが無い場合
    //TODO:       →セレクトボックス初期化は無いので、直で待ち合わせ画像非表示化

    if (vResetFlg) {
        aspit.closeLoadingWait();
    } else {
        // 一時保存データ読込画面／入力画面／確認画面 の表示
        as_loadData(aspit.getFormData(requestForm, null, null));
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "商品情報登録"))) {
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

//region index用の関数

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

//region loadData用の関数（商品情報表示）

/**
 * loadDataボタン押下時処理。
 */
function asOnClick_loadData() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_loadData() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadData()) {
        return;
    }
    if (isModified_dataForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_dataForm = false;

    //検索実行
    as_loadData(aspit.getFormData(null, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadData() {
    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //商品情報エリア・コマンドボタンを非表示
    $("#commandLoadConfirm, #commandUpdateRecord").addClass("display-none"); //TODO
    $("#resultContainer").empty().hide();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadData"
        , url: URL_LOAD_DATA
        , data: vData
        , success: as_loadData_success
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
 * as_loadDataの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadData_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadData").val() - 0) {
        case CODE_SUCCESSFUL:
            //商品情報エリアを表示
            $("#resultContainer").show();
            //要素の表示切替
            as_toggleElement();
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
 * loadData後の要素表示切替
 * ・viewType：表示しているctpファイル
 * ・TODO 他
 *
 */
function as_toggleElement() {
    //コマンドボタンの表示制御
    switch ($("#viewType").val()) {
        case VIEW_TYPE_INPUT: //入力画面
        case VIEW_TYPE_UPDATE: //更新画面
            $("#stepContainer, #commandLoadDataNext, #commandUpdateTemp").removeClass("display-none");
            break;
        case VIEW_TYPE_CONFIRM: //確認画面
            $("#commandOpenWindowTMF210").removeClass("display-none");
            $("#commandOpenWindowTMF430").removeClass("display-none");
            $("#commandOpenWindowTmf310").removeClass("display-none");
            $("#commandLoadHistoryLayer").removeClass("display-none");
            $("#commandLoadOutputLayer").removeClass("display-none");
            $("#commandLoadDataCopy").removeClass("display-none");
            $("#commandUpdateConfirm").removeClass("display-none");
            $("#commandDelete").removeClass("display-none");
            break;
        case VIEW_TYPE_RECONFIRM: //確認画面（入力後）
            $("#stepContainer, #commandLoadDataBack").removeClass("display-none");
            $("#commandLoadDataNext").removeClass("display-none"); //TODO メーカーログイン時
            $("#commandUpdate").removeClass("display-none");　//TODO メーカーログイン以外時
            break;
        case VIEW_TYPE_PUBLISH: //公開設定画面
            $("#stepContainer, #commandLoadDataBack, #commandUpdate").removeClass("display-none");
            break;
        case VIEW_TYPE_COMPLETE: //完了画面
            // TODO: 特に無し？
            break;
        case VIEW_TYPE_TEMP: //一時保存データ読込画面
            // TODO: 特に無し？
            break;
        case VIEW_TYPE_SHONIN: //承認画面
            $("#stepContainer, #commandUpdateShonin, #commandLoadRejectLayer").removeClass("display-none");
            break;
    }

    // カテゴリを開く
    asToggle_AllCategoryGroup();
}

//region カテゴリ開閉用の関数
/**
 * カテゴリ開閉ボタン押下時処理。
 *
 * @param {object} vObj 押下されたボタンのオブジェクト
 */
function asOnClick_toggleCategory(vObj) {
    asToggle_categoryGroup($(vObj).data("category"));
}

/**
 * 画像情報：登録ボタン押下時処理。
 *
 * @param {object} vObj 押下されたボタンのオブジェクト
 */
function asOnClick_enableImage(vObj) {
    const xCategory = $(vObj).data("category");
    asToggle_categoryToggleIcon(xCategory);
    asToggle_categoryGroup(xCategory, false);
}

/**
 * 画像情報：削除ボタン押下時処理。
 *
 * @param {object} vObj 押下されたボタンのオブジェクト
 */
function asOnClick_disableImage(vObj) {
    const xCategory = $(vObj).data("category");
    asToggle_categoryToggleIcon(xCategory);
    asToggle_categoryGroup(xCategory, false);
}

/**
 * 画像情報：カテゴリ開閉ボタン表示切替処理。
 *
 * @param {object} vCategory 対象カテゴリ
 * @param {boolean} vFlg true:開く、false:閉じる。未指定時、トグル処理
 */
function asToggle_categoryToggleIcon(vCategory, vFlg) {
    const $enableButton = $("#actionEnableImage_" + vCategory);
    const $disableButton = $("#actionDisableImage_" + vCategory);
    const $toggleIcon = $("#actionToggleCategory_" + vCategory);
    let xSwitch;
    if (typeof vFlg === "boolean") {
        xSwitch = vFlg;
    } else {
        xSwitch = $enableButton.hasClass("display-none");
    }
    if (xSwitch) {
        $enableButton.removeClass("display-none");
        $disableButton.addClass("display-none");
        $toggleIcon.addClass("display-none");
    } else {
        $enableButton.addClass("display-none");
        $disableButton.removeClass("display-none");
        $toggleIcon.removeClass("display-none");
    }
}

/**
 * カテゴリ開閉処理。
 *
 * @param {object} vCategory 対象カテゴリ
 * @param {boolean} vFlg true:開く、false:閉じる。未指定時、トグル処理
 */
function asToggle_categoryGroup(vCategory, vFlg) {
    const $tr = $(".category-group-" + vCategory);
    const $on = $("#categoryToggleIcon_" + vCategory + "_on");
    const $off = $("#categoryToggleIcon_" + vCategory + "_off");
    let xSwitch;
    if (typeof vFlg === "boolean") {
        xSwitch = vFlg;
    } else {
        xSwitch = $on.hasClass("display-none");
    }
    if (xSwitch) {
        $tr.removeClass("display-none");
        $on.removeClass("display-none");
        $off.addClass("display-none");
    } else {
        $tr.addClass("display-none");
        $on.addClass("display-none");
        $off.removeClass("display-none");
    }
}

/**
 * 全てのカテゴリ開閉処理。
 *
 */
function asToggle_AllCategoryGroup() {
    af_categoryUniqueKeys("criteriaTabTable_shohin").forEach((xKey) => {
        asToggle_categoryGroup(xKey, true);
    });
    af_categoryUniqueKeys("criteriaTabTable_itf").forEach((xKey) => {
        asToggle_categoryGroup(xKey, true);
    });
    af_categoryUniqueKeys("criteriaTabTable_uchiwake").forEach((xKey) => {
        asToggle_categoryGroup(xKey, true);
    });
    af_categoryUniqueKeys("criteriaTabTable_image").forEach((xKey) => {
        asToggle_categoryGroup(xKey, false);
    });
}

/**
 * カテゴリのユニークキーを全て取得する
 * ・ユニークキー：ﾏｽﾀ識別CD_カテゴリCD の形式
 *
 * @param {string} vTableName 指定テーブル
 * @return {array} ユニークキーリスト（[ﾏｽﾀ識別CD_カテゴリCD]）
 */
function af_categoryUniqueKeys(vTableName) {
    const p = [];
    const $keys = $("#" + vTableName + " .category-unique-key");
    for (let i = 0; i < $keys.length; i++) {
        p.push($keys.eq(i).val());
    }
    return p;
}

//endregion

//region タブ切替用の関数
/**
 * 商品情報のタブ押下時処理。
 *
 * @param {object} obj 押下されたタブのオブジェクト
 */
function asOnClick_loadData_tab(obj) {
    asSwitch_loadData_tab($(obj).data("tab-type"));
}

/**
 * 商品情報のタブ切り替え処理。
 * ・タブボタンの表示切替のみで、タブ内テーブルなどの表示制御は行っていない。
 *
 * @param {string} open "shohin" or "itf" or "uchiwake" or "image"
 */
function asSwitch_loadData_tab(open) {
    const $fixedTable = $("#criteriaFixedTable");
    switch (open) {
        case "shohin":      //商品情報
            $fixedTable.find(".criteria-fixed-group-shohin").removeClass("display-none");
            $fixedTable.find(".criteria-fixed-group-itf, .criteria-fixed-group-uchiwake, .criteria-fixed-group-image").addClass("display-none");
            $("#criteriaTab_shohin").addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $("#criteriaTab_itf, #criteriaTab_uchiwake, #criteriaTab_image").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $("#criteriaTabContent_shohin").removeClass("display-none");
            $("#criteriaTabContent_itf, #criteriaTabContent_uchiwake, #criteriaTabContent_image").addClass("display-none");
            break;
        case "itf":         //ITF情報
            $fixedTable.find(".criteria-fixed-group-itf").removeClass("display-none");
            $fixedTable.find(".criteria-fixed-group-shohin, .criteria-fixed-group-uchiwake, .criteria-fixed-group-image").addClass("display-none");
            $("#criteriaTab_itf").addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $("#criteriaTab_shohin, #criteriaTab_uchiwake, #criteriaTab_image").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $("#criteriaTabContent_itf").removeClass("display-none");
            $("#criteriaTabContent_shohin, #criteriaTabContent_uchiwake, #criteriaTabContent_image").addClass("display-none");
            break;
        case "uchiwake":    //内訳情報
            $fixedTable.find(".criteria-fixed-group-uchiwake").removeClass("display-none");
            $fixedTable.find(".criteria-fixed-group-shohin, .criteria-fixed-group-itf, .criteria-fixed-group-image").addClass("display-none");
            $("#criteriaTab_uchiwake").addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $("#criteriaTab_shohin, #criteriaTab_itf, #criteriaTab_image").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $("#criteriaTabContent_uchiwake").removeClass("display-none");
            $("#criteriaTabContent_shohin, #criteriaTabContent_itf, #criteriaTabContent_image").addClass("display-none");
            break;
        case "image":       //画像・添付ファイル情報
            $fixedTable.find(".criteria-fixed-group-image").removeClass("display-none");
            $fixedTable.find(".criteria-fixed-group-shohin, .criteria-fixed-group-itf, .criteria-fixed-group-uchiwake").addClass("display-none");
            $("#criteriaTab_image").addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $("#criteriaTab_shohin, #criteriaTab_itf, #criteriaTab_uchiwake").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $("#criteriaTabContent_image").removeClass("display-none");
            $("#criteriaTabContent_shohin, #criteriaTabContent_itf, #criteriaTabContent_uchiwake").addClass("display-none");
            break;
    }
}

//endregion

//endregion


//region updateRecord用の関数（更新処理）

/**
 * updateRecordボタン押下時処理。
 */
function asOnClick_updateRecord() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_updateRecord() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateRecord()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_dataForm = false;

    //更新実行
    as_updateRecord(aspit.getFormData(dataForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateRecord() {
    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateRecord(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateRecord").addClass("display-none");
    //データエリアをクリア
    $("#dataArea").empty();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateRecord"
        , url: URL_UPDATE_RECORD
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
            as_loadData(aspit.getFormData(null, null, null));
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

//region openWindowFmf021用の関数（商品情報変更履歴のポップアップ）

// ポップアップウィンドウ
let windowFmf021;

/**
 * openWindowFmf021ボタン押下時処理。
 */
function asOnClick_openWindowFmf021() {
    if (windowFmf021 != null && !windowFmf021.closed) {
        windowFmf021.close();
    }
    windowFmf021 = aspit.openWindow("", "windowFmf021", 1100, 600);

    openWindowFmf021Form.submit();
}

//endregion

//region openWindowFmf022用の関数（入力不備一覧のポップアップ）

// ポップアップウィンドウ
let windowFmf022;

/**
 * openWindowFmf022ボタン押下時処理。
 */
function asOnClick_openWindowFmf022() {
    if (windowFmf022 != null && !windowFmf022.closed) {
        windowFmf022.close();
    }
    windowFmf022 = aspit.openWindow("", "windowFmf022", 1100, 600);

    openWindowFmf022Form.submit();
}

//endregion
