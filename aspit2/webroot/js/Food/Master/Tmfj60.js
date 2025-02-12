/*以下、グローバル変数定義 */
/*global dataForm: false */
/*global URL_LOAD_SELECTING_ITEM: false */
/*global URL_LOAD_DETAIL_SETTING: false */
/*global URL_LOAD_CRITERIA_SETTING: false */
/*global URL_DELETE_PATTERN: false */
/*global URL_UPDATE_PATTERN: false */
/*global URL_LOAD_LAYER_MAIL_SAMPLES: false */
/*global URL_LOAD_LAYER_FORMULA_SETTING: false */
/*global URL_UPDATE_FORMULA_SETTING: false */
/*global SHORI_MODE_EDIT: false */
/*global SHORI_MODE_COPY: false */
/*global SHORI_MODE_DELETE: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。

/**
 * 「パターン設定」画面用JavaScriptファイル
 *
 * @version  Rev 25.2.5   V2A9-1011 売上報告メールの機能追加（s-1302） 新規作成 by 川上
 */

/**
 * 画面遷移フォームの要素定義
 *
 * @typedef {Object} gotoTmfj60Form
 * @typedef {Object} gotoTmfj61Form
 */

/**
 * データフォームの要素定義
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
    if (!$("#criteriaTable").length) {
        //TODO: エラー画面で必要な処理がある場合ここに実装が必要です。
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        let $shoriMode = $("#shoriMode");
        switch (this.id) {
            case "commandGotoTmfj60":
                //パターン設定（コマンドリスト）
                asOnClick_gotoTmfj60();
                break;
            case "commandGotoTmfj61":
                //変換表設定（コマンドリスト）
                asOnClick_gotoTmfj61();
                break;
            case "commandUpdatePattern":
                //更新（コマンドリスト）
                asOnClick_updatePattern();
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "backToStep1_top":
            case "backToStep1_bottom":
                //ステップ２：戻る
                $shoriMode.val("");
                asOnClick_gotoTmfj60();
                break;
            case "forwardToStep3_top":
            case "forwardToStep3_bottom":
                //ステップ２：詳細設定
                asOnClick_loadDetailSetting();
                break;
            case "addItemAll":
                //ステップ２：全て追加
                asOnClickAddItemAll();
                break;
            case "cancelItemAll":
                //ステップ２：全て解除
                asOnClickCancelItemAll();
                break;
            case "sort":
                //ステップ２：並び替え
                asOnClickSort();
                break;
            case "backToStep2_top":
            case "backToStep2_bottom":
                //ステップ３：戻る
                asOnClickBackToStep2();
                break;
            case "saveCalculationConfig":
                //計算項目追加レイヤ：設定
                asOnClickUpdateWorkFormula();
                break;
            case "forwardToStep4_top":
            case "forwardToStep4_bottom":
                //ステップ3：抽出条件設定
                asOnClick_loadCriteriaSetting();
                break;
            case "backToStep3":
                //ステップ４：戻る
                asOnClickBackToStep3();
                break;
            default:
                if ($(this).hasClass("patternEdit")) {
                    //ステップ１：編集
                    asOnClickPatternEdit(this.id);
                } else if ($(this).hasClass("patternCopy")) {
                    //ステップ１：複写
                    asOnClickPatternCopy(this.id);
                } else if ($(this).hasClass("patternDelete")) {
                    //ステップ１：削除
                    asOnClickPatternDelete(this.id);
                } else if ($(this).hasClass("addItem")) {
                    //ステップ２：追加
                    asOnClickAddItem(this.id);
                } else if ($(this).hasClass("cancelItem")) {
                    //ステップ２：解除
                    if (confirm(getAspitMessage(CODE_CONFIRM_DESELECT))) {
                        asOnClickCancelItem(this);
                    }
                } else if ($(this).hasClass("calculationConfig")) {
                    //ステップ３：計算式設定
                    asOnClickCalculationConfig(this.id);
                }
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * TODO: 動作確認のためのダミーボタン用・後で消してください
     */
    $("#dummy_loadSelectingItem").click(function () {
        as_loadSelectingItem(aspit.getFormData(null, null, null));
    });
    $("#dummy_loadDetailSetting").click(function () {
        asOnClick_loadDetailSetting();
    });
    $("#dummy_loadCriteriaSetting").click(function () {
        asOnClick_loadCriteriaSetting();
    });
    $("#dummy_loadLayerMailSamples").click(function () {
        asOnClick_loadLayerMailSamples();
    });
    $(document).on("click", "#actionInsert_loadLayerMailSamples", function () {
        alert("ダミーです");
    });
    $("#dummy_loadLayerFormulaSetting").click(function () {
        asOnClick_loadLayerFormulaSetting();
    });
    $(document).on("click", "#actionInsert_loadLayerFormulaSetting", function () {
        alert("ダミーです");
    });
    $("#dummy_gotoTmfj60").click(function () {
        asOnClick_gotoTmfj60();
    });
    $("#dummy_gotoTmfj61").click(function () {
        asOnClick_gotoTmfj61();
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
     * データフォームイベント割り当て
     */
    //データフォーム：編集フラグの有効可
    $(document).on("change", "#dataForm input", function () {
        isModified_dataForm = true;
    });

    /*--------------------
     * ステップ１：パターン選択フォームイベント割り当て
     */
    //ステップ１：基本パターングループ開閉
    $(document).on("click", ".group-header", function () {
        $(".patternGroup").toggle();
        if ($(this).find(".toggleIconOn").hasClass("display-none")) {
            $(this).find(".toggleIconOn").removeClass("display-none");
            $(this).find(".toggleIconOff").addClass("display-none");
        } else {
            $(this).find(".toggleIconOff").removeClass("display-none");
            $(this).find(".toggleIconOn").addClass("display-none");
        }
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

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandGotoTmfj60,#commandGotoTmfj61").removeClass("display-none");
    }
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
    if (isModified_dataForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "パターン設定"))) {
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

//region index用の関数（パターン選択画面（初期表示））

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

/**
 * ステップ１：編集ボタン押下時処理。
 *
 * @param vId
 */
function asOnClickPatternEdit(vId) {
    $("#shoriMode").val(SHORI_MODE_EDIT);
    //TODO formとマージデータ持たせる let xMergeData = [{"name": "idx", "value": vId}];
    as_loadSelectingItem(aspit.getFormData(null, null, null));
}

/**
 * ステップ１：複写ボタン押下時処理。
 *
 * @param vId
 */
function asOnClickPatternCopy(vId) {
    $("#shoriMode").val(SHORI_MODE_COPY);
    //TODO formとマージデータ持たせる let xMergeData = [{"name": "idx", "value": vId}];
    as_loadSelectingItem(aspit.getFormData(null, null, null));
}

/**
 * ステップ１：削除ボタン押下時処理。
 *
 * @param vId
 */
function asOnClickPatternDelete(vId) {
    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    $("#shoriMode").val(SHORI_MODE_DELETE);
    let xMergeData = [{"name": "patternCode", "value": $("#hidPatternCode_" + vId).val()}];
    as_deletePattern(aspit.getFormData(null, xMergeData, null));
}

//endregion

//region loadSelectingItem用の関数（項目選択画面（ステップ２））

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadSelectingItem(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdatePattern").addClass("display-none");
    //データエリアをクリア
    $("#dataArea").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadSelectingItem"
        , url: URL_LOAD_SELECTING_ITEM
        , data: vData
        , success: as_loadSelectingItem_success
        , error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            $("#resultContainer").removeClass("criteria-group-content").empty();
        }
        , complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * as_loadSelectingItemの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadSelectingItem_success(responseText, textStatus, jqXHR) {
    let $resultCodeLoadSelectingItem = $("#resultCode_loadSelectingItem");
    switch ($resultCodeLoadSelectingItem.val() - 0) {
        case CODE_SUCCESSFUL:
            let $shoriMode = $("#shoriMode");
            let $titleMainPatternConfig = $("#titleMainPatternConfig");
            //タイトル文言の編集
            if ($shoriMode.val() === SHORI_MODE_EDIT) {
                if ($titleMainPatternConfig.text().indexOf("(編集)") === -1) {
                    $titleMainPatternConfig.text($titleMainPatternConfig.text() + "(編集)");
                }
            } else if ($shoriMode.val() === SHORI_MODE_COPY) {
                if ($titleMainPatternConfig.text().indexOf("(複写)") === -1) {
                    $titleMainPatternConfig.text($titleMainPatternConfig.text() + "(複写)");
                }
            }
            //ステップの背景色変更
            $(".setting-step").removeClass("setting-step-current");
            $("#step2").addClass("setting-step-current");
            //ステップカウント
            $("#stepCount").removeClass("display-none").text("パターン設定完了まで残り２ステップ");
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
    if ($resultCodeLoadSelectingItem.val() - 0 !== CODE_SUCCESSFUL) {
        $("#resultContainer").removeClass("criteria-group-content").empty();
    }
}

//endregion

//region loadDetailSetting用の関数（詳細設定画面（ステップ３））

/**
 * loadDetailSettingボタン押下時処理。
 */
function asOnClick_loadDetailSetting() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadDetailSetting()) {
        return;
    }

    //検索実行
    //TODO: FORM持たせる
    as_loadDetailSetting(aspit.getFormData(null, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadDetailSetting() {
    //TODO
    //チェックOK
    return true;
}

/**
 * 詳細設定画面表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadDetailSetting(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdatePattern").addClass("display-none");
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadDetailSetting"
        , url: URL_LOAD_DETAIL_SETTING
        , data: vData
        , success: as_loadDetailSetting_success
        , error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            $("#resultContainer").removeClass("criteria-group-content").empty();
        }
        , complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * as_loadDetailSettingの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadDetailSetting_success(responseText, textStatus, jqXHR) {
    let $resultCodeLoadDetailSetting = $("#resultCode_loadDetailSetting");
    switch ($resultCodeLoadDetailSetting.val() - 0) {
        case CODE_SUCCESSFUL:
            //ステップの背景色変更
            $(".setting-step").removeClass("setting-step-current");
            $("#step3").addClass("setting-step-current");
            //ステップカウント
            $("#stepCount").removeClass("display-none").text("パターン設定完了まで残り１ステップ");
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
    if ($resultCodeLoadDetailSetting.val() - 0 !== CODE_SUCCESSFUL) {
        $("#resultContainer").removeClass("criteria-group-content").empty();
    }
}

/**
 * ステップ３：戻るボタン押下時処理。
 *
 */
function asOnClickBackToStep2() {
    //入力内容を検証する
    if (!afValidate_loadCriteriaSetting(false)) {
        return;
    }
    //TODO Form持たせる
    as_loadSelectingItem(aspit.getFormData(null, null, null));
}

//endregion

//region loadCriteriaSetting用の関数（パターン設定画面（ステップ４））

/**
 * loadCriteriaSettingボタン押下時処理。
 */
function asOnClick_loadCriteriaSetting() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadCriteriaSetting()) {
        return;
    }

    //検索実行
    //TODO Form持たせる
    as_loadCriteriaSetting(aspit.getFormData(null, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadCriteriaSetting() {
    //チェックOK
    return true;
}

/**
 * 抽出条件設定画面表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadCriteriaSetting(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadCriteriaSetting"
        , url: URL_LOAD_CRITERIA_SETTING
        , data: vData
        , success: as_loadCriteriaSetting_success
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
 * as_loadCriteriaSettingの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadCriteriaSetting_success(responseText, textStatus, jqXHR) {
    let $resultCodeLoadCriteriaSetting = $("#resultCode_loadCriteriaSetting");
    switch ($resultCodeLoadCriteriaSetting.val() - 0) {
        case CODE_SUCCESSFUL:
            //ステップの背景色変更
            $(".setting-step").removeClass("setting-step-current");
            $("#step4").addClass("setting-step-current");
            //ステップカウント
            $("#stepCount").removeClass("display-none").text("更新を押してパターン設定完了です");
            //更新ボタンを表示
            $("#commandUpdatePattern").removeClass("display-none");
            //TODO セレクトボックスDeferredインタフェース作成
            //TODO asCreateSelectBox();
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
    if ($resultCodeLoadCriteriaSetting.val() - 0 !== CODE_SUCCESSFUL) {
        $("#resultContainer").removeClass("criteria-group-content").empty();
        aspit.closeLoadingWait();
    }
}


/**
 * ステップ４：戻るボタン押下時処理。
 *
 */
function asOnClickBackToStep3() {
    //入力内容を検証する
    if (!afValidate_updatePattern()) {
        return;
    }
    //TODO Form持たせる
    as_loadDetailSetting(aspit.getFormData(null, null, null));
}

//endregion

//region deletePattern用の関数（パターン設定削除処理）

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deletePattern(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deletePattern"
        , url: URL_DELETE_PATTERN
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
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

//region updatePattern用の関数（パターン設定更新処理）

/**
 * updatePatternボタン押下時処理。
 */
function asOnClick_updatePattern() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_updatePattern() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updatePattern()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_dataForm = false;

    //更新実行
    as_updatePattern(aspit.getFormData(dataForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updatePattern() {
    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updatePattern(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdatePattern").addClass("display-none");
    //データエリアをクリア
    $("#dataArea").empty();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updatePattern"
        , url: URL_UPDATE_PATTERN
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
            as_loadSelectingItem(aspit.getFormData(null, null, null));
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

//region loadLayerMailSamples用の関数（メール本文サンプルレイヤ）

/**
 * loadLayerMailSamplesボタン押下時処理。
 */
function asOnClick_loadLayerMailSamples() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 必要ならば、確認メッセージ表示
    //if (isModified_meisaiForm) {
    //    if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
    //        return;
    //    }
    //}
    //isModified_meisaiForm = false;

    //レイヤ表示
    as_loadLayerMailSamples(aspit.getFormData(null, null, null));
}

/**
 * レイヤフォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadLayerMailSamples() {
    let $obj;
    //コード：コードチェック(最大8桁)
    $obj = $("#code_loadLayerMailSamples");
    if (!aspit.validateNotEmpty($obj, "コード")) {
        return false;
    }
    if (!aspit.validateNumericCode1($obj, "コード", 8)) {
        return false;
    }

    //名称：最大長チェック(最大30桁)
    $obj = $("#name_loadLayerMailSamples");
    if (!aspit.validateMaxLength($obj, "名称", 30)) {
        return false;
    }

    //数量：数値チェック(整数8桁・最小値・最大値)
    $obj = $("#amount_loadLayerMailSamples");
    if (!aspit.validateNotEmpty($obj, "数量")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "数量", 8, 0, minAmount, maxAmount)) {
        return false;
    }

    //倍率：数値チェック(整数4桁,小数3桁)
    $obj = $("#rate_loadLayerMailSamples");
    if (!aspit.validateNotEmpty($obj, "倍率")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "倍率", 4, 3)) {
        return false;
    }

    //ファイル名：最大長チェック(最大100桁)
    $obj = $("#fileName_loadLayerMailSamples");
    if (!aspit.validateFileName($obj, "ファイル名", 100)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerMailSamples(vData) {
    //TODO: 以下はレイヤレベル１の場合
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
    //TODO: 必要ならば、明細Divをクリア・非表示
    //$("#resultContainer").empty().hide();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerMailSamples"
        , url: URL_LOAD_LAYER_MAIL_SAMPLES
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerMailSamples").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);
            } else {
                asShowMainMessage(getAspitMessage(resultCode));
            }
        }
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

//endregion

//region loadLayerFormulaSetting用の関数（計算式設定レイヤ）

/**
 * loadLayerFormulaSettingボタン押下時処理。
 */
function asOnClick_loadLayerFormulaSetting() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 必要ならば、確認メッセージ表示
    //if (isModified_meisaiForm) {
    //    if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
    //        return;
    //    }
    //}
    //isModified_meisaiForm = false;

    //レイヤ表示
    as_loadLayerFormulaSetting(aspit.getFormData(null, null, null));
}

/**
 * レイヤフォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadLayerFormulaSetting() {
    let $obj;
    //コード：コードチェック(最大8桁)
    $obj = $("#code_loadLayerFormulaSetting");
    if (!aspit.validateNotEmpty($obj, "コード")) {
        return false;
    }
    if (!aspit.validateNumericCode1($obj, "コード", 8)) {
        return false;
    }

    //名称：最大長チェック(最大30桁)
    $obj = $("#name_loadLayerFormulaSetting");
    if (!aspit.validateMaxLength($obj, "名称", 30)) {
        return false;
    }

    //数量：数値チェック(整数8桁・最小値・最大値)
    $obj = $("#amount_loadLayerFormulaSetting");
    if (!aspit.validateNotEmpty($obj, "数量")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "数量", 8, 0, minAmount, maxAmount)) {
        return false;
    }

    //倍率：数値チェック(整数4桁,小数3桁)
    $obj = $("#rate_loadLayerFormulaSetting");
    if (!aspit.validateNotEmpty($obj, "倍率")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "倍率", 4, 3)) {
        return false;
    }

    //ファイル名：最大長チェック(最大100桁)
    $obj = $("#fileName_loadLayerFormulaSetting");
    if (!aspit.validateFileName($obj, "ファイル名", 100)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerFormulaSetting(vData) {
    //TODO: 以下はレイヤレベル１の場合
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
    //TODO: 必要ならば、明細Divをクリア・非表示
    //$("#resultContainer").empty().hide();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerFormulaSetting"
        , url: URL_LOAD_LAYER_FORMULA_SETTING
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerFormulaSetting").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);
            } else {
                asShowMainMessage(getAspitMessage(resultCode));
            }
        }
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

//endregion

//region updateFormulaSetting用の関数（計算式設定更新処理）

/**
 * updateFormulaSettingボタン押下時処理。
 */
function asOnClick_updateFormulaSetting() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_updateFormulaSetting() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateFormulaSetting()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_dataForm = false;

    //更新実行
    as_updateFormulaSetting(aspit.getFormData(dataForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateFormulaSetting() {
    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateFormulaSetting(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdatePattern").addClass("display-none");
    //データエリアをクリア
    $("#dataArea").empty();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateFormulaSetting"
        , url: URL_UPDATE_FORMULA_SETTING
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
            as_loadSelectingItem(aspit.getFormData(null, null, null));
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

//region gotoTmfj60用の関数（Tmfj60、Tmfj61への画面遷移）

/**
 * gotoTmfj60ボタン押下時処理。
 */
function asOnClick_gotoTmfj60() {
    if (afConfirmForPageClosing()) {
        gotoTmfj60Form.submit();
    }
}

//endregion

//region gotoTmfj61用の関数（Tmfj61への画面遷移）

/**
 * gotoTmfj61ボタン押下時処理。
 */
function asOnClick_gotoTmfj61() {
    if (afConfirmForPageClosing()) {
        gotoTmfj61Form.submit();
    }
}

//endregion
