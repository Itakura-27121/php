/*以下、グローバル変数定義 */
/*global requestForm: false */
/*global dataForm: false */
/*global URL_LOAD_SHOKUZAI: false */

//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。

/**
 * 「仕入先自社管理食材マスタ」画面用JavaScriptファイル
 *
 * @version  Rev 23.6.26  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */

/**
 * データフォームの要素定義
 *
 * @typedef {Object} dataForm
 * @property {Object} enableSearchName
 * @property {Object} minAmount
 * @property {Object} maxAmount
 */

/**
 * 定数
 */
//TODO:後で使用する
//region const

let handlingDateStart;
let handlingDateEnd;

//入力時メッセージの保持
let initial_inputMessage;

//endregion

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
    // if (!$("#criteriaTable").length) {
    //     //TODO: エラー画面で必要な処理がある場合ここに実装が必要です。
    //     return false;
    // }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        const $shoriMode = $("#shoriMode");
        const $commandId = $("#commandId");

        switch (this.id) {
            case "commandUpdateRecord":
                //更新（コマンドリスト）
                asOnClick_updateRecord();
                break;

            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "commandNext":
                //次へ（コマンドリスト）
                $commandId.val("commandNext");
                asOnClick_Next();
                break;
            case "commandCorrect":
                //入力内容の修正（コマンドリスト）
                //押下コマンドを指定して食材情報表示
                $commandId.val("commandCorrect");
                break;
            case "commandConfirmDelete":
                // 削除確認
                $commandId.val("commandConfirmDelete");
                as_loadShokuzai(aspit.getFormData(loadShokuzaiForm, null, null));
                break;
            case "commandDelete":
                // 削除
                $commandId.val("commandDelete");
                break;
            case "commandInsert":
                // 登録
                $commandId.val("commandInsert");
                as_updateShokuzai(aspit.getFormData(loadShokuzaiForm, null, null));
                break;
            case "img_handlingDateStart_calender":
                //対象期間（カレンダー）
                handlingDateStart.openCalendar();
                break;
            case "img_handlingDateEnd_calender":
                //取扱終了日（カレンダー）
                handlingDateEnd.openCalendar();
                break;
            case "handlingDateStart_Y":
            case "handlingDateStart_M":
            case "handlingDateStart_D":
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * DateObj取得
     */
    //DateObj


    const functionSetDateObjParameter = function (vDateObj, vLayerLevel) {
        vDateObj.minYear = MIN_YEAR;
        vDateObj.maxYear = MAX_YEAR;
        vDateObj.layerLevel = vLayerLevel;
        vDateObj.choiceCallback = function () {
            //日付のchangeイベントを呼ぶ
            $("#" + vDateObj.idPrefix + "_Y").trigger("change");
        };
    };
    handlingDateStart = aspit.getDateObj("handlingDateStart", "取扱開始日");
    functionSetDateObjParameter(handlingDateStart, 1);
    handlingDateEnd = aspit.getDateObj("handlingDateEnd", "取扱終了日");
    functionSetDateObjParameter(handlingDateEnd, 1);
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    /*--------------------
     * 検索レイヤ表示用
     */

    /*--------------------
     * データフォームイベント割り当て
     */

    //取扱開始日
    $(document).on("change", "#handlingDateStart_Y, #handlingDateStart_M, #handlingDateStart_D", handlingDateStart.setWeekName);
    //取扱終了日
    $(document).on("change", "#handlingDateEnd_Y, #handlingDateEnd_M, #handlingDateEnd_D", handlingDateEnd.setWeekName);

    /*--------------------
    * 説明レイヤ用
    */
    //説明用レイヤーの表示
    $(document).on("click", ".click-caution, .click-information", function () {
        asOpenInformationLayer($(this));
    });
    //說明用レイヤーの非表示
    $(document).on("click", "#actionCloseLayer_information, #layerInformationBackground", function () {
        asCloseInformationLayer();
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
    const $shoriMode = $("input[name='shoriMode']").val();
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        inputForm.reset();
        aspit.closeLoadingWait();
    } else {
        if ($shoriMode === INSERT_SHOKUZAI) {
            //初期処理時→初回の食材情報表示
            as_loadShokuzai(aspit.getFormData(requestForm, null, null));
        } else {
            //食材参照画面表示
            as_loadShokuzai(aspit.getFormData(requestForm, null, null));
        }
    }
    //表示制御

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandDummy").removeClass("display-none");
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

    // aspit.closeLoadingWait();
}

/**
 * 說明用レイヤーの表示
 *
 */
function asOpenInformationLayer(vObj) {
    const $layerInformationContainer = $("#layerInformationContainer");
    const $layerInformationBackground = $("#layerInformationBackground");
    const label = vObj.data("label");
    const text = vObj.data("text");
    $("#layerInformationLabel").html(label);
    $("#layerInformationText").html(text);

    const display_width = $(window).width();
    const display_height = $(window).height();
    const block_width = $layerInformationContainer.width();
    const block_height = $layerInformationContainer.height();
    const top = (display_height - block_height) / 2;
    const left = (display_width - block_width) / 2;
    $layerInformationContainer.css("top", top + "px");
    $layerInformationContainer.css("left", left + "px");
    $layerInformationBackground.css("height", display_height + "px");

    $("#layerInformationContainer, #layerInformationBackground").show();
}

/**
 * 說明用レイヤーの非表示
 *
 */
function asCloseInformationLayer() {
    $("#layerInformationContainer, #layerInformationBackground").hide();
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "仕入先自社管理食材マスタ"))) {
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

//region index用の関数（初期表示画面）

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

//region loadShokuzai用の関数（確認画面）

/**
 * loadShokuzaiボタン押下時処理。
 */
function asOnClick_loadShokuzai() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_loadShokuzai() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadShokuzai()) {
        return;
    }
    isModified_dataForm = false;

    //確認画面読込
    as_loadShokuzai(aspit.getFormData(inputForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadShokuzai() {
    //チェックOK
    return true;

    if ($("#")) {

    }

}

/**
 * 入力画面表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadShokuzai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdate").addClass("display-none");
    //データエリアをクリア
    $("#dataArea").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#dataArea"
        , name: "as_loadShokuzai"
        , url: URL_LOAD_SHOKUZAI
        , data: vData
        , success: as_loadShokuzai_success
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
 * as_loadShokuzaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadShokuzai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadShokuzai").val() - 0) {
        case CODE_SUCCESSFUL:
            //TODO: 必要ならば、コマンドボタンを表示
            //$("#commandUpdate").removeClass("display-none");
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

    //表示メッセージ・コマンド部制御
    const xMode = $("#shoriMode").val();
    const xPhase = $("#shoriPhase").val();
    // const xCommandId = $("#commandId").val();

    switch (xPhase) {
        case SHORI_PHASE_INPUT:
            asShowMainMessage("入力が完了したら「次へ」ボタンを押してください。");
            if (xMode === INSERT_SHOKUZAI) {
                $("#commandNext").removeClass("display-none");
                $("#stepContainer").removeClass("display-none");
            }
            break;
        case SHORI_PHASE_CONFIRM:
            asShowMainMessage("修正を行う場合は以下の「内容を修正する」ボタンを押してください。");
            $("#commandInsert").removeClass("display-none");
            break;
    }

    //初期曜日表示処理
    handlingDateStart.setWeekName();
    handlingDateEnd.setWeekName();

}

//endregion

//region loadInput用の関数（入力画面）

/**
 * 次へボタン押下時の処理
 */
function asOnClick_Next() {
    //TODO:フォームを読み込む前に入力チェック追加

    const xCommandId = $("#commandId").val();
    if (xCommandId === "commandNext") {
        $("#shoriPhase").val(SHORI_PHASE_CONFIRM);
    }

    $("#commandNext").addClass("display-none");

    asOnClick_loadShokuzai();
}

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
function as_updateShokuzai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdate #commandInsert").addClass("display-none");
    //データエリアをクリア
    $("#dataArea").empty();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateShokuzai"
        , url: URL_UPDATE_SHOKUZAI
        , data: vData
        , success: function (json) {
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asUpdateShokuzai_success(json);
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

/**
 * asUpdateShokuzaiの成功時処理。
 *
 * @param {Object} json 返却データ
 */
function asUpdateShokuzai_success(json) {
    asShowMainMessage(json.resultMessage);
    as_loadShokuzai(aspit.getFormData(null, null, null));
}

//endregion

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}
