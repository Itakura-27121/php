/*以下、グローバル変数定義 */
/*global requestForm: false */
/*global inputForm: false */
/*global URL_LOAD_SHOKUZAI: false */
/*global openTmf210Form: false */
/*global openFmf030Form: false */

/**
 * 「仕入先自社管理食材マスタ」画面用JavaScriptファイル
 *
 * @version  Rev 23.6.26  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */

/**
 * データフォームの要素定義
 *
 * @typedef {Object} inputForm
 * @property {Object} enableSearchName
 * @property {Object} minAmount
 * @property {Object} maxAmount
 *
 * @typedef {Object} openTmf210Form
 * @property {Object} commandId
 * @property {Object} shiiresakiShokuzaiCode
 * @property {Object} shiiresakiShokuzaiName
 * @property {Object} shiiresakiShokuzaiKana
 * @property {Object} kigyoShokuzaiCode
 * @property {Object} kigyoShokuzaiName
 * @property {Object} kigyoShokuzaiKana
 * @property {Object} kikaku
 * @property {Object} kikakuKana
 * @property {Object} handlingDateStart
 * @property {Object} handlingDateEnd
 * @property {Object} temperatureZone
 * @property {Object} itemInfoKanriKubun
 * @property {Object} JANCode
 * @property {Object} attachmentFile1
 * @property {Object} attachmentFile2
 * @property {Object} attachmentFile3
 * @property {Object} attachmentFileName1
 * @property {Object} attachmentFileName2
 * @property {Object} attachmentFileName3
 */

/**
 * 定数
 */
//region const

// 処理モード
const INSERT_SHOKUZAI = "1";
const UPDATE_SHOKUZAI = "2";
const DELETE_SHOKUZAI = "3";

// 処理フェーズ
const SHORI_PHASE_REFER = "0";
const SHORI_PHASE_INPUT = "1";
const SHORI_PHASE_CONFIRM = "2";
const SHORI_PHASE_COMPLETE = "3";

let handlingDateStart;
let handlingDateEnd;

// 呼び出し元画面
let windowFmf210;

// ポップアップウィンドウ
let windowTmf210;
let windowFmf030;

//endregion

//DateObj
//編集フラグ
let isModified_inputForm;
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
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);

        const $commandId = $("#commandId");
        // ファイルアップローダー用
        const $workComCode = $("#workComCode").val();
        const $shokuzaiCode = $("#shokuzaiCode").val();

        switch (this.id) {
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "actionEditData":
                // 「内容の修正」ボタン
                $commandId.val("actionEditData");
                asPrepareLoadShokuzai();
                break;
            case "actionConfirmData":
                $commandId.val("actionConfirmData");
                // 「登録内容の確認」ボタン
                asPrepareLoadShokuzai();
                break;
            case "commandNext":
                // 「次へ」コマンド
                $commandId.val("commandNext");
                asPrepareLoadShokuzai();
                break;
            case "commandCorrect":
                // 「入力内容の修正」コマンド
                $commandId.val("commandCorrect");
                asPrepareLoadShokuzai();
                break;
            case "commandConfirmInput":
                // 「入力内容の確認」コマンド
                $commandId.val("commandConfirmInput");
                asPrepareLoadShokuzai();
                break;
            case "commandInsert":
                // 「登録」コマンド
                $commandId.val("commandInsert");
                asPrepareLoadShokuzai();
                break;
            case "commandUpdate":
                // 「更新」コマンド
                $commandId.val("commandUpdate");
                asPrepareLoadShokuzai();
                break;
            case "commandConfirmDelete":
                // 「削除確認」コマンド
                $commandId.val("commandConfirmDelete");
                asPrepareLoadShokuzai();
                break;
            case "commandBack":
                // 「戻る」コマンド
                $commandId.val("commandBack");
                asPrepareLoadShokuzai();
                break;
            case "commandDelete":
                // 「削除」コマンド
                $commandId.val("commandDelete");
                asPrepareLoadShokuzai();
                break;
            case "commandDuplicate":
                // 「複写登録」コマンド
                $commandId.val("commandDuplicate");
                asDeleteRelationOriginal();
                asPrepareLoadShokuzai();
                break;
            case "commandShiiresakiDuplicate":
                // 「仕入先複写登録」コマンド
                $commandId.val("commandDuplicate");
                openWindowTmf210();
                break;
            case "img_handlingDateStart_calender":
                //対象期間（カレンダー）
                handlingDateStart.openCalendar();
                break;
            case "img_handlingDateEnd_calender":
                //取扱終了日（カレンダー）
                handlingDateEnd.openCalendar();
                break;
            case "attachmentFileEdit":
                // 「添付ファイル」ボタン
                const xParameterMap = {
                    "isReadOnly": 0,
                    "file1_IdSelector": "#attachmentFileId1",
                    "file2_IdSelector": "#attachmentFileId2",
                    "file3_IdSelector": "#attachmentFileId3",
                    "file1_NameSelector": "#attachmentFileNameLabel1",
                    "file2_NameSelector": "#attachmentFileNameLabel2",
                    "file3_NameSelector": "#attachmentFileNameLabel3",
                    "kigyoCode": 0,
                    "shiiresakiCode":$workComCode,
                    "shiiresakiShokuzaiCode":$shokuzaiCode,
                    "layerLevel": 1,
                };
                //ファイルアップロードレイヤ表示
                isModified_inputForm = true;
                aspit.showShokuzaiFileUploadLayer(xParameterMap);
                break;
            case "delete_relation_button":
                // 「関連削除」ボタン
                if (!aspit.notEmpty($("#hidMakerCd").val())) {
                    alert("関連食材が選択されていません。");
                    break;
                }
                if (confirm("関連食材の設定を破棄します。よろしいですか？")) {
                    asControlRelation(false);
                    $("input[name=itemInfoKanriKubun]").val(["1"]);
                    asControlItemInfoKanriKubun();
                }
                break;
            case "shokuzai_button":
                // 「食材選択」ボタン
                openWindowFmf030();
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
    //商品情報管理区分
    $(document).on("change", "input[name=itemInfoKanriKubun]", function () {
        //関連商品表示が無い かつ 「対象外」を選択時
        if (aspit.notEmpty($("#hidMakerCd").val()) && $("input[name=itemInfoKanriKubun]:checked").val() === "1") {
            if (confirm("関連食材の設定を破棄します。よろしいですか？")) {
                asControlRelation(false);
            } else {
                //キャンセルされた場合は区分を元に戻す
                $("input[name=itemInfoKanriKubun]").val(["0"]);
            }
        }
        asControlItemInfoKanriKubun();
    });
    //入力チェック
    $(document).on("change", "input, select, textarea", function () {
        asValidateInput($(this));
    });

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
    $(document).on("change", "#inputForm input", function () {
        isModified_inputForm = true;
    });

    /*--------------------
    * このページを離れる場合にはこの画面から開いたポップアップウィンドウを閉じる
    */
    $(window).on("unload", function () {
        if (windowFmf030 != null && !windowFmf030.closed) {
            windowFmf030.close();
        }
        if (windowTmf210 != null && !windowTmf210.closed) {
            windowTmf210.close();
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
        inputForm.reset();
        //添付ファイル名のリセット
        asInitializeAttachmentFile();
        //エラーメッセージはすべて削除する
        $("#inputForm").find(".validate-alert").remove();
        asShowMainMessage($("#originalMessage").val());
        //関連商品情報の値を再度セットする
        asControlRelation(true);
        //関連商品情報ボタン表示制御
        asControlItemInfoKanriKubun();

        aspit.closeLoadingWait();
    } else {
        // 事前チェックで問題が無い場合は読込を行う
        if ($("#requestForm").length > 0) {
            as_loadShokuzai(aspit.getFormData(requestForm, null, null));
        } else {
            aspit.closeLoadingWait();
        }
    }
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
    if (isModified_inputForm) {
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
 * メッセージ表示ブロックを非表示にする。
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageThinContainer").addClass("display-none");
}

//endregion

//region loadShokuzai用の関数

/**
 * 画面遷移の前の準備処理。
 */
function asPrepareLoadShokuzai() {
    const xCommandId = $("#commandId").val();

    // 入力内容に問題が残っている場合は画面遷移を行わない
    if (xCommandId === "commandNext" ||
        xCommandId === "commandConfirmInput") {
        if (!afValidationCheck()) {
            return;
        }
    }

    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    isModified_inputForm = false;

    asCommandDisplayNone();
    asControlPhase();

    const xShoriPhase = $("#shoriPhase").val();

    if (xShoriPhase === SHORI_PHASE_COMPLETE) {
        as_updateShokuzai(aspit.getFormData(inputForm, null, null));
    } else {
        as_loadShokuzai(aspit.getFormData(inputForm, null, null));
    }
}

/**
 * 「次へ」「入力内容の確認」コマンド押下時の入力チェック処理
 * @returns {boolean} 問題が無い場合はtrue、false時は中断
 */
function afValidationCheck() {
    const $errorCount = $("#errorCount");
    $errorCount.val("0");

    isModified_inputForm = false;
    //入力チェック処理
    $("input, select").not($("input[type='hidden']")).each(function () {
        asValidateInput($(this));
    });

    //商品情報管理区分の入力済チェック
    if ($("input[name=itemInfoKanriKubun]:checked").val() === "0" && !aspit.notEmpty($("#hidMakerCd").val())) {
        const xHtml = "<div class=\"validate-alert\">" +
            "商品情報管理区分で「対象」を選択している場合は商品情報を選択してください。" + "</div>";
        $("#relationShohinArea").append(xHtml);
        $errorCount.val(($errorCount.val() - 0) + 1);
    } else {
        $errorCount.val(($errorCount.val() - 0) - 1);
    }

    // 入力内容にエラーが存在する場合はメッセージを表示
    if (($errorCount.val() - 0) > 0) {
        asShowMainMessage("入力項目にエラーが残っています。\n" + "各項目のエラーメッセージを確認してください。");
        return false;
    }
    return true;
}

/**
 * 関連商品情報のセット処理
 *
 * @param vResetFlg true:リセット時 false:関連削除ボタン押下時
 */
function asControlRelation(vResetFlg) {
    if (vResetFlg) {
        //リセットボタン押下時に商品情報を再度格納
        $("#txtShohinName").val($("#shohinNameOriginal").val());
        $("#hidMakerCd").val($("#makerCodeOriginal").val());
        $("#hidMakerPCd").val($("#makerPrivateCodeOriginal").val());
        $("#hidCoShohin").val($("#commonShohinCodeOriginal").val());
        $("#hidFDBFLG").val($("#FDBFLGOriginal").val());
        $("#hidITFCode").val($("#ITFCodeOriginal").val());
    } else {
        //関連商品情報をクリア
        $("#txtShohinName").val("");
        $("#hidShohinName").val("");
        $("#hidMakerCd").val("");
        $("#hidMakerPCd").val("");
        $("#hidCoShohin").val("");
        $("#hidFDBFLG").val("");
        $("#hidITFCode").val("");
    }
}

/**
 * 関連商品情報の変更比較用に格納された値の一括リセット処理
 */
function asDeleteRelationOriginal() {
    $("#makerCodeOriginal").val("");
    $("#makerPrivateCodeOriginal").val("");
    $("#commonShohinCodeOriginal").val("");
    $("#FDBFLGOriginal").val("");
    $("#ITFCodeOriginal").val("");
}

/**
 * コマンド・ボタンを全て非表示にする。
 */
function asCommandDisplayNone() {
    // 表示制御を行うコマンド・ボタンを一度全て非表示に
    $(".command-button").not("#commandWindowClose").each(function(i,xObj){
        $(xObj).addClass("display-none");
    });
    $("#referContainer").addClass("display-none");
    $("#completeContainer").addClass("display-none");
}

/**
 * 画面表示を行う前に処理モード・処理フェーズの更新を行う
 */
function asControlPhase() {
    const xCommandId = $("#commandId").val();
    const $shoriPhase = $("#shoriPhase");
    const $shoriMode = $("#shoriMode");

    switch (xCommandId) {
        case "commandBack": // 戻る
        case "actionConfirmData": // 登録内容の確認
            $shoriPhase.val(SHORI_PHASE_REFER);
            $shoriMode.val(UPDATE_SHOKUZAI);
            break;
        case "commandNext": // 次へ
        case "commandConfirmInput": // 入力内容の確認
        case "commandConfirmDelete": // 削除確認
            $shoriPhase.val(SHORI_PHASE_CONFIRM);
            if (xCommandId === "commandNext") {
                // 添付ファイル名称をhiddenにセット
                $("#attachmentFileName1").val($("#attachmentFileNameLabel1").text());
                $("#attachmentFileName2").val($("#attachmentFileNameLabel2").text());
                $("#attachmentFileName3").val($("#attachmentFileNameLabel3").text());
            }
            if (xCommandId === "commandConfirmDelete") {
                $shoriMode.val(DELETE_SHOKUZAI);
            }
            break;
        case "commandCorrect": // 入力内容の修正
        case "actionEditData": // 内容を修正する
        case "commandDuplicate": // 複写登録
            $shoriPhase.val(SHORI_PHASE_INPUT);
            if (xCommandId === "commandDuplicate") {
                $shoriMode.val(INSERT_SHOKUZAI);
            }
            break;
        case "commandInsert": // 登録
        case "commandUpdate": // 更新
        case "commandDelete": // 削除
            $shoriPhase.val(SHORI_PHASE_COMPLETE);
            break;
    }
}

/**
 * コマンドボタンやメッセージの表示制御を行う
 */
function asControlCommandButton() {
    const xShoriPhase = $("#shoriPhase").val();
    const xShoriMode = $("#shoriMode").val();
    const $commandCorrect = $("#commandCorrect");
    let xAddMessage = "";

    // コントローラー側で設定したメッセージ
    const xDuplicationMessage = $("#errorMessage").val();
    const xResultMessage = $("#resultMessage").val();

    // フェーズごとの処理
    switch (xShoriPhase) {
        case SHORI_PHASE_REFER:
            $("#commandShiiresakiDuplicate").removeClass("display-none");
            $("#commandDuplicate").removeClass("display-none");
            $("#commandConfirmDelete").removeClass("display-none");
            $("#referContainer").removeClass("display-none");
            xAddMessage += "修正を行う場合は以下の「内容を修正する」ボタンを押してください。";
            break;
        case SHORI_PHASE_INPUT:
            // モードごとの処理
            switch (xShoriMode) {
                case INSERT_SHOKUZAI:
                    // 「次へ」コマンド表示
                    $("#commandNext").removeClass("display-none");
                    xAddMessage += "入力が完了したら「次へ」ボタンを押してください。";
                    break;
                case UPDATE_SHOKUZAI:
                    // 「更新」コマンド表示
                    $("#commandConfirmInput").removeClass("display-none");
                    xAddMessage += "入力が完了したら「入力内容の確認」ボタンを押してください。";
                    break;
                default:
            }
            break;

        case SHORI_PHASE_CONFIRM:
            // モードごとの処理
            switch (xShoriMode) {
                case INSERT_SHOKUZAI:
                    // 「入力内容の修正」コマンド表示
                    $commandCorrect.removeClass("display-none");
                    // 自社管理食材コードが重複している場合は重複メッセージを表示
                    if (aspit.notEmpty(xDuplicationMessage)) {
                        xAddMessage += xDuplicationMessage;
                    } else {
                        // 自社管理食材コードの重複がなければ「登録」コマンド表示
                        $("#commandInsert").removeClass("display-none");
                        xAddMessage += "以下の内容で登録いたします。\n" +
                            "入力内容をご確認ください。\n" +
                            "問題が無ければ「登録」ボタンを押してください。\n" +
                            "修正を行う場合は、「入力内容の修正」ボタンを押してください。"
                    }
                    break;
                case UPDATE_SHOKUZAI:
                    // 「更新」コマンド表示
                    $("#commandUpdate").removeClass("display-none");
                    // 「入力内容の修正」コマンド表示
                    $commandCorrect.removeClass("display-none");
                    xAddMessage += "以下の内容で更新いたします。\n" +
                        "入力内容をご確認ください。\n" +
                        "問題が無ければ「更新」ボタンを押してください。\n" +
                        "修正を行う場合は、「入力内容の修正」ボタンを押してください。";
                    break;
                case DELETE_SHOKUZAI:
                    // 「削除」コマンド表示
                    $("#commandDelete").removeClass("display-none");
                    // 「戻る」コマンド表示
                    $("#commandBack").removeClass("display-none");
                    xAddMessage += "以下の食材を削除いたします。\n" +
                        "食材の内容をご確認ください。\n" +
                        "誤りが無ければ「削除」ボタンを押してください。";
            }
            break;
        case SHORI_PHASE_COMPLETE:
            // 「登録内容の確認」ボタンなどの表示
            $("#completeContainer").removeClass("display-none");
            xAddMessage += xResultMessage;
    }

    // リセットボタン押下用にメッセージ内容を保持
    $("#originalMessage").val(xAddMessage);
    // メッセージを表示
    asShowMainMessage(xAddMessage);
}


/**
 * 入力内容を検証する。
 *
 * @param vObj {Object} 検証対象
 */
function asValidateInput(vObj) {
    const xId = vObj.prop("id");
    let xValue = vObj.val();
    let xHtml = "";
    const $errorCount = $("#errorCount");
    let xErrorCount = $errorCount.val() - 0;
    const xType = vObj.data("validate");
    let xThisYear = "";
    let xThisMonth = "";
    let xThisDay = "";

    const addMessage = function (vMessage) {
        if (vMessage === "") {
            return;
        }
        xHtml += "<div class=\"validate-alert\">" + vMessage + "</div>";
    };

    if (xType === "date") {
        xThisYear = $("#" + xId.slice(0, -2) + "_Y").val();
        xThisMonth = $("#" + xId.slice(0, -2) + "_M").val();
        xThisDay = $("#" + xId.slice(0, -2) + "_D").val();
    }

    vObj.parents("td").find(".validate-alert").remove();

    switch (xId) {
        case "shokuzaiCode":
            if (!aspit.isValidStringCode(xValue)) {
                addMessage("不正な文字が使用されています。");
            }
            if (!aspit.isValidMaxLength(xValue, 13)) {
                addMessage("半角ｶﾅ13文字以内で入力してください。");
            }
            break;
        case "shokuzaiName":
            if (!aspit.isValidMaxLength(xValue, 50)) {
                addMessage("全角25文字以内で入力してください。");
            }
            if (xValue.indexOf(",") !== -1) {
                addMessage("半角カンマは使用できません。");
            }
            break;
        case "shokuzaiKana":
            if (!aspit.isValidMaxLength(xValue, 30)) {
                addMessage("半角ｶﾅ30文字以内で入力してください。");
            }
            if (!aspit.isValidHankaku(xValue)) {
                addMessage("半角ｶﾅで入力してください。");
            }
            if (xValue.indexOf(",") !== -1) {
                addMessage("半角カンマは使用できません。");
            }
            break;
        case "kikaku":
            if (!aspit.isValidMaxLength(xValue, 20)) {
                addMessage("全角10文字以内で入力してください。");
            }
            if (xValue.indexOf(",") !== -1) {
                addMessage("半角カンマは使用できません。");
            }
            break;
        case "kikakuKana":
            if (!aspit.isValidMaxLength(xValue, 20)) {
                addMessage("半角ｶﾅ20文字以内で入力してください。");
            }
            if (!aspit.isValidHankaku(xValue)) {
                addMessage("半角ｶﾅで入力してください。");
            }
            if (xValue.indexOf(",") !== -1) {
                addMessage("半角カンマは使用できません。");
            }
            break;
        case "JANCode":
            if (!aspit.isValidMaxLength(xValue, 13)) {
                addMessage("半角数字13文字以内で入力してください。");
            }
            if (!aspit.isValidNumericCode(xValue)) {
                addMessage("不正な文字が使用されています。");
            }
            break;
        case "handlingDateStart_Y":
        case "handlingDateStart_M":
        case "handlingDateStart_D":
        case "handlingDateEnd_Y":
        case "handlingDateEnd_M":
        case "handlingDateEnd_D":
            //開始日終了日の範囲チェック
            const xHandlingDateStart = aspit.getDateByPrefix("handlingDateStart");
            const xHandlingDateEnd = aspit.getDateByPrefix("handlingDateEnd");
            if (xHandlingDateStart !== "" && xHandlingDateEnd !== "") {
                const momentStart = moment(xHandlingDateStart);
                const momentEnd = moment(xHandlingDateEnd);
                if (xId.indexOf("DateEnd") !== -1) {
                    //メッセージの表示は終了日側のみ
                    if (momentStart.isAfter(momentEnd, "day")) {
                        addMessage("日付の範囲指定が誤っています。");
                    }
                } else {
                    //エラーメッセージは終了日側に表示したいので、取扱終了日のチェンジイベント発火
                    $("#handlingDateEnd_Y").trigger("change");
                }
            }
            break;
    }

    if (xType === "date") {
        if (!aspit.isValidDate(xThisYear, xThisMonth, xThisDay)) {
            addMessage("日付の設定が誤っています。");
        }
        if (!(xThisYear >= 1900 && xThisYear <= 2999) && xThisYear !== "") {
            addMessage("1900～2999を入力してください。");
        }
    }

    // 必須項目の未入力チェック
    if (vObj.hasClass("required-item")) {
        if (!aspit.notEmpty(xValue)) {
            addMessage("入力してください。");
        }
    }

    // エラーメッセージの表示
    vObj.parents("td").append(xHtml);
    // エラー対象のカウント
    if (xHtml !== "") {
        xErrorCount ++;
        $errorCount.val(xErrorCount);
    }
}

/**
 * ふりがな自動入力
 *
 */
function asAutoKanaInput() {

    //フリガナ自動入力
    $.fn.autoKana("#shokuzaiName", "#shokuzaiKana", {
        katakana: true  //true：カタカナ、false：ひらがな（デフォルト）
    });
    $.fn.autoKana("#kikaku", "#kikakuKana", {
        katakana: true  //true：カタカナ、false：ひらがな（デフォルト）
    });
    //フリガナの半角ｶﾅ変換
    const search = [
        "ア", "イ", "ウ", "エ", "オ", "カ", "キ", "ク", "ケ", "コ", "サ", "シ", "ス", "セ", "ソ", "タ", "チ", "ツ", "テ", "ト"
        , "ナ", "ニ", "ヌ", "ネ", "ノ", "ハ", "ヒ", "フ", "ヘ", "ホ", "マ", "ミ", "ム", "メ", "モ", "ヤ", "ヰ", "ユ", "ヱ", "ヨ"
        , "ラ", "リ", "ル", "レ", "ロ", "ワ", "ヲ", "ン", "ガ", "ギ", "グ", "ゲ", "ゴ", "ザ", "ジ", "ズ", "ゼ", "ゾ"
        , "ダ", "ヂ", "ヅ", "デ", "ド", "バ", "ビ", "ブ", "ベ", "ボ", "パ", "ピ", "プ", "ペ", "ポ"
        , "ァ", "ィ", "ゥ", "ェ", "ォ", "ャ", "ュ", "ョ", "ッ", "ー", "　"
    ];
    const replace = [
        "ｱ", "ｲ", "ｳ", "ｴ", "ｵ", "ｶ", "ｷ", "ｸ", "ｹ", "ｺ", "ｻ", "ｼ", "ｽ", "ｾ", "ｿ", "ﾀ", "ﾁ", "ﾂ", "ﾃ", "ﾄ"
        , "ﾅ", "ﾆ", "ﾇ", "ﾈ", "ﾉ", "ﾊ", "ﾋ", "ﾌ", "ﾍ", "ﾎ", "ﾏ", "ﾐ", "ﾑ", "ﾒ", "ﾓ", "ﾔ", "ｲ", "ﾕ", "ｴ", "ﾖ"
        , "ﾗ", "ﾘ", "ﾙ", "ﾚ", "ﾛ", "ﾜ", "ｦ", "ﾝ", "ｶﾞ", "ｷﾞ", "ｸﾞ", "ｹﾞ", "ｺﾞ", "ｻﾞ", "ｼﾞ", "ｽﾞ", "ｾﾞ", "ｿﾞ"
        , "ﾀﾞ", "ﾁﾞ", "ﾂﾞ", "ﾃﾞ", "ﾄﾞ", "ﾊﾞ", "ﾋﾞ", "ﾌﾞ", "ﾍﾞ", "ﾎﾞ", "ﾊﾟ", "ﾋﾟ", "ﾌﾟ", "ﾍﾟ", "ﾎﾟ"
        , "ｧ", "ｨ", "ｩ", "ｪ", "ｫ", "ｬ", "ｭ", "ｮ", "ｯ", "ｰ", " "
    ];
    $("#shokuzaiKana, #kikakuKana").off("change").on("change", function () {
        let hankakuKana = "";
        for (let idx = 0; idx < $(this).val().length; idx++) {
            const char = $(this).val().charAt(idx);
            const index = search.indexOf(char);
            if (index !== -1) {
                hankakuKana += replace[index];
            } else {
                hankakuKana += char;
            }
        }
        $(this).val(hankakuKana);
    });
}

/**
 * 添付ファイルの初期化処理。
 */
function asInitializeAttachmentFile() {
    const attachmentFileName1 = $("#attachmentFileName1_ForReset").val();
    const attachmentFileName2 = $("#attachmentFileName2_ForReset").val();
    const attachmentFileName3 = $("#attachmentFileName3_ForReset").val();

    $("#attachmentFileId1").val($("#attachmentFileId1_ForReset").val());
    $("#attachmentFileId2").val($("#attachmentFileId2_ForReset").val());
    $("#attachmentFileId3").val($("#attachmentFileId3_ForReset").val());
    $("#attachmentFileName1").val(attachmentFileName1);
    $("#attachmentFileName2").val(attachmentFileName2);
    $("#attachmentFileName3").val(attachmentFileName3);
    $("#attachmentFileNameLabel1").text(attachmentFileName1);
    $("#attachmentFileNameLabel2").text(attachmentFileName2);
    $("#attachmentFileNameLabel3").text(attachmentFileName3);
}

/**
 * 画面表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadShokuzai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandInsert").addClass("display-none");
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

    // コマンドボタン表示制御
    asControlCommandButton();
    //Step表示制御
    asSetStepContainer();
    //初期曜日表示処理
    handlingDateStart.setWeekName();
    handlingDateEnd.setWeekName();
    // 関連商品情報の初期表示制御
    asControlItemInfoKanriKubun();
    // 半角ｶﾅ自動入力
    asAutoKanaInput();
}

/**
 * ステップ表示制御
 */
function asSetStepContainer() {
    const xStep = $("#shoriPhase").val();
    const xShoriMode = $("#shoriMode").val();
    const $clsStep1Obj = $(".step-1");
    const $clsStep2Obj = $(".step-2");
    const $idStep1Label = $("#step1");
    const $idStep2Label = $("#step2");
    const $idStep3Label = $("#step3");
    const $stepContainer = $("#stepContainer");

    //他の操作から戻った場合を考慮して最初に全てのSTEPを表示
    $clsStep1Obj.removeClass("display-none");
    $clsStep2Obj.removeClass("display-none");

    switch (xShoriMode) {
        case INSERT_SHOKUZAI:
            //ステップ表示文言制御
            $idStep1Label.text("（１）食材情報の入力");
            $idStep2Label.text("（２）入力内容の確認");
            $idStep3Label.text("（３）登録完了");
            $stepContainer.removeClass("display-none");
            break;
        case UPDATE_SHOKUZAI:
            //ステップ表示文言制御
            $idStep1Label.text("（１）食材情報の入力");
            $idStep2Label.text("（２）入力内容の確認");
            $idStep3Label.text("（３）更新完了");
            if (xStep !== SHORI_PHASE_REFER) {
                //ステップ表示
                $stepContainer.removeClass("display-none");
            } else {
                $stepContainer.addClass("display-none");
            }
            break;
        case DELETE_SHOKUZAI:
            //不要ステップを非表示
            $clsStep1Obj.addClass("display-none");
            //ステップ表示文言制御
            $idStep2Label.text("（１）食材情報の確認");
            $idStep3Label.text("（２）削除完了");
            //ステップ表示
            $stepContainer.removeClass("display-none");
            break;
    }

    //現在のステップを強調
    $(".setting-step").removeClass("setting-step-current");
    $("#step" + xStep).addClass("setting-step-current");
}

/**
 * 商品情報管理区分に伴う表示制御処理
 */
function asControlItemInfoKanriKubun(){
    const xItemInfoKanriKubun = $("input[name=itemInfoKanriKubun]:checked").val();
    const $shokuzai_button = $("#shokuzai_button");
    const $delete_relation_button = $("#delete_relation_button");
    switch (xItemInfoKanriKubun) {
        case "1": // 対象外
            $shokuzai_button.addClass("display-none");
            $delete_relation_button.addClass("display-none");
            break;
        case "0": // 対象
            $shokuzai_button.removeClass("display-none");
            $delete_relation_button.removeClass("display-none");
    }
}

//endregion

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateShokuzai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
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
 * as_updateShokuzaiの成功時処理。
 *
 * @param {Object} json 返却データ
 */
function asUpdateShokuzai_success(json) {

    const $shoriMode = $("#shoriMode");

    asShowMainMessage(json.resultMessage);

    // ステップ表示制御
    asSetStepContainer();
    //削除完了時はデータエリアをクリア
    if ($shoriMode.val() === DELETE_SHOKUZAI) {
        $("#dataArea").remove();
    }
    // 「登録内容の確認」ボタン表示
    if ($shoriMode.length > 0 && $shoriMode.val() !== DELETE_SHOKUZAI) {
        $("#completeContainer").removeClass("display-none");
    } else {
        $("#completeContainer").addClass("display-none");
    }
    // FMF210の検索実行(既に検索がされている場合のみ)
    windowFmf210 = window.opener;
    if (windowFmf210.$("#resultContainer").children().length) {
        windowFmf210.$("#actionSearch").trigger("click");
    }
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

/**
 * 「仕入先複写登録」コマンド押下時に仕入先食材マスタ(tmf210)をポップアップ起動する処理。
 */
function openWindowTmf210() {
    if (windowTmf210 != null && !windowTmf210.closed) {
        windowTmf210.close();
    }
    windowTmf210 = aspit.openWindow(URL_BLANK, "windowTmf210", 1250, 550);
    openTmf210Form.reset();
    const shokuzaiCode = $("#shokuzaiCode").val();
    const shokuzaiName = $("#shokuzaiName").val();
    const shokuzaiKana = $("#shokuzaiKana").val();

    openTmf210Form.commandId.value = "commandDuplicate";
    openTmf210Form.shiiresakiShokuzaiCode.value = shokuzaiCode;
    openTmf210Form.shiiresakiShokuzaiName.value = shokuzaiName;
    openTmf210Form.shiiresakiShokuzaiKana.value = shokuzaiKana;
    openTmf210Form.kigyoShokuzaiCode.value = shokuzaiCode;
    openTmf210Form.kigyoShokuzaiName.value = shokuzaiName;
    openTmf210Form.kigyoShokuzaiKana.value = shokuzaiKana;
    openTmf210Form.kikaku.value = $("#kikaku").val();
    openTmf210Form.kikakuKana.value = $("#kikakuKana").val();
    openTmf210Form.handlingDateStart.value = $("#handlingDateStart").val();
    openTmf210Form.handlingDateEnd.value = $("#handlingDateEnd").val();
    openTmf210Form.temperatureZone.value = $("#temperatureZone").val();
    openTmf210Form.itemInfoKanriKubun.value = $("#itemInfoKanriKubun").val();
    openTmf210Form.JANCode.value = $("#JANCode").val();
    openTmf210Form.attachmentFile1.value = $("#attachmentFileId1").val();
    openTmf210Form.attachmentFile2.value = $("#attachmentFileId2").val();
    openTmf210Form.attachmentFile3.value = $("#attachmentFileId3").val();
    openTmf210Form.attachmentFileName1.value = $("#attachmentFileName1").val();
    openTmf210Form.attachmentFileName2.value = $("#attachmentFileName2").val();
    openTmf210Form.attachmentFileName3.value = $("#attachmentFileName3").val();

    openTmf210Form.submit();
}

/**
 * 商品関連付けマスタ(FMF030)ポップアップ処理。
 */
function openWindowFmf030() {
    //関連商品情報＞食材選択ポップアップ
    // ポップアップ表示
    if (windowFmf030 && !windowFmf030.closed) {
        windowFmf030.close();
    }
    // 値を渡す
    $("#fmf030ShiiresakiCode").val($("#workComCode").val());
    $("#fmf030SelectKigyoCode").val("0");
    $("#fmf030ShiiresakiShokuzaiCode").val($("#shokuzaiCode").val());
    $("#fmf030ShiiresakiShokuzaiName").val($("#shokuzaiName").val());
    windowPopupFmf030 = aspit.openWindow(URL_BLANK, "windowFmf030", 1250, 550);
    openFmf030Form.submit();
}
