/*以下、グローバル変数定義 */
/*global requestForm: false */
/*global inputForm: false */
/*global URL_LOAD_SHOKUZAI: false */
/*global URL_GET_KIGYO_DATA: false */
/*global URL_UPDATE_SHOKUZAI: false */
/*global URL_LOAD_LAYER_OPTIONAL_DELIVERY_PATTERN: false */
/*global URL_LOAD_LAYER_TANKA_SETTING: false */
/*global URL_BLANK: false */
/*global isChoai: false */

/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global popupFormFmf030: false */
/*global popupFormTmf211: false */
/*global popupFormTmf212: false */
/*global popupFormTmfk20: false */
/*global popupFormTmfa20: false */
/*global toTmf210Form: false */

/**
 * 「仕入先食材マスタ」画面用JavaScriptファイル
 *
 * @version Rev 18.9.14  No.18_041  食材マスタ関連機能改修 新規作成（原案） by 吉村
 * @version Rev 18.9.14  No.18_041  食材マスタ関連機能改修 新規作成 by 田原
 * @version Rev 20.4.24  No.110  食材マスタの配送パターンの変更処理の改修（s-1027） by 松尾
 * @version Rev 20.10.26 No.202 【保守】食材マスタの複写登録について（help-5830） by 鈴木
 * @version Rev 21.4.9   No.239 【保守対応】食材マスタで更新エラーとなる不具合（help-6614） by 松尾
 * @version Rev 23.4.24  V2A9-98  食の安心情報サービスリニューアル（ｓ-1162） by 村山
 * @version Rev 23.6.20  V2A9-488 トーホー様買掛システム（1次フェーズ） by 川村
 * @version Rev 23.10.25 V2A9-450 レスポンス向上対応 第2フェーズ（s-1208） by 山下
 * @version Rev 24.2.6   V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 川村
 * @version Rev 25.4.23  V2A9-1092 トーホー様買掛案件の追加対応（3次）（s-1353） by 堺
 */

/**
 * 定数
 */
//region const

//DB処理モード
const DB_SHORI_MODE_INSERT = 1;
const DB_SHORI_MODE_UPDATE = 2;
const DB_SHORI_MODE_OVERWRITE = 5;
const DB_SHORI_MODE_CANCEL_DELETE = 8;
const DB_SHORI_MODE_DELETE = 9;

const SHOKUZAI_MASTER_SHORI_MODE_UPDATE_SHOKUZAI = "2";
const SHOKUZAI_MASTER_SHORI_MODE_UPDATE_WITH_SOFT_MERIT = "4";
const SHOKUZAI_MASTER_SHORI_MODE_INSERT = "10";
const SHOKUZAI_MASTER_SHORI_MODE_INSERT_WITH_FDB = "11";
const SHOKUZAI_MASTER_SHORI_MODE_COMPLETE = "30";

//処理フェーズ
const SHORI_PHASE_REFER = "0";
const SHORI_PHASE_INPUT = "1";
const SHORI_PHASE_CONFIRM = "2";
const SHORI_PHASE_COMPLETE = "3";

//入力タイプ（項目の入力制御で利用）
const INPUT_TYPE_DISABLED = "1";  //入力不可
const INPUT_TYPE_REQUIRED = "2";  //入力必須
const INPUT_TYPE_OPTIONAL = "3";  //入力任意

//変更タイプ（Step表示の制御などで利用）
const DIFFERENCE_TYPE_NOT_NEED_APPROVAL = "2";    //承認が不要な項目の変更
const DIFFERENCE_TYPE_NONE = "9";                 //変更項目なし


//endregion

//DateObj
let handlingDateStart;
let handlingDateEnd;
let newTankaBeginDate;
let newTaxKubunBeginDate;
let layerNewTankaBeginDate;

//編集フラグ
let isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
let dfd_kigyoSelect;
let dfd_daibunrui;
let dfd_chubunrui;
let dfd_shiiresakiDeliveryPattern;
let dfd_shoninRoute;
//食材ルールマスタ情報・その他マスタ情報
let shokuzaiRuleMaster;
let otherMaster;
//入力時メッセージの保持
let initial_inputMessage;

// ポップアップウィンドウ
let windowPopupFmf030;
let windowPopupTmf211;
let windowPopupTmf212;
let windowPopupTmfk20;
let windowPopupTmfa20;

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
     * ・Tmf210Controller の index() にてerror画面が表示された場合の対応
     * ・asInitialize -> asLoadShokuzai と処理される想定のため、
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
        const $shoriMode = $("#shoriMode");
        const $shoriPhase = $("#shoriPhase");
        const $commandId = $("#commandId");
        const $shokuzaiId = $("#shokuzaiId");
        const shokuzaiId = $shokuzaiId.val();
        const workComCode = $("#workComCode").val();
        const kigyoCode = $("#kigyoCode").val();
        const shiiresakiShokuzaiCode = $("#shiiresakiShokuzaiCode").val();
        const shiiresakiShokuzaiName = $("#shiiresakiShokuzaiName").val();
        let xMergeData = [];
        switch (this.id) {
            case "commandCheckHistory":
                //食材変更履歴表示（コマンドリスト）
                // ポップアップ表示
                if (windowPopupTmf211 && !windowPopupTmf211.closed) {
                    windowPopupTmf211.close();
                }
                $("#tmf211ShokuzaiId").val(shokuzaiId);
                windowPopupTmf211 = aspit.openWindow(URL_BLANK, "popupTmf211", 1250, 550);
                popupFormTmf211.submit();
                break;
            case "commandDuplicate":
                //複写登録（コマンドリスト）
                $shoriMode.val(SHOKUZAI_MASTER_SHORI_MODE_INSERT);
                afShowTitle("insert");
                $commandId.val("commandDuplicate");
                $shokuzaiId.val("0");
                $("#shoninStatus").val("0");
                asLoadShokuzai(aspit.getFormData(inputForm, null, null));
                break;
            case "commandConfirmSetting":
                //設定状況確認（コマンドリスト）
                // ポップアップ表示
                if (windowPopupTmfk20 && !windowPopupTmfk20.closed) {
                    windowPopupTmfk20.close();
                }
                // 値を渡す
                const $popupFormTmfk20 = $("#popupFormTmfk20");
                $popupFormTmfk20.find("#tmfk20KigyoCode").val(kigyoCode);
                $popupFormTmfk20.find("#tmfk20KigyoShokuzaiCode").val($("#kigyoShokuzaiCode").val());
                $popupFormTmfk20.find("#tmfk20ShiiresakiShokuzaiCode").val(shiiresakiShokuzaiCode);
                if (!isUpdate()) {
                    //新規のときは自動検索を行わない
                    $("#tmfk20SearchExecuteFlag").val("0");
                }
                windowPopupTmfk20 = aspit.openWindow(URL_BLANK, "popupTmfk20", 1250, 550);
                popupFormTmfk20.submit();
                break;
            case "commandNext":
                //次へ（コマンドリスト）
                $commandId.val("commandNext");
                asOnClick_Next();
                break;
            case "commandConfirmInput":
                //入力内容の確認（コマンドリスト）
                $commandId.val("commandConfirmInput");
                asOnClick_Next();
                break;
            case "commandConfirmCancelDelete":
                // 削除予定解除確認
                $commandId.val("commandConfirmCancelDelete");
                asLoadShokuzai(aspit.getFormData(inputForm, null, null));
                break;
            case "commandConfirmDelete":
                // 削除確認
                $commandId.val("commandConfirmDelete");
                asLoadShokuzai(aspit.getFormData(inputForm, null, null));
                break;
            case "commandUpdateKigyoInfo":
                if (confirm("企業側が変更した情報(単価等)を確認し、仕入先側の情報(単価等)に反映します。よろしいですか？")) {
                    // 企業情報上書更新
                    $commandId.val("commandUpdateKigyoInfo");
                    asUpdateShokuzai(aspit.getFormData(inputForm, null, null));
                }
                break;
            case "commandCorrect":
                //入力内容の修正（コマンドリスト）
                //押下コマンドを指定して食材情報表示
                $commandId.val("commandCorrect");
                asLoadShokuzai(aspit.getFormData(inputForm, null, null));
                break;
            case "commandBack":
                //戻る
                $commandId.val("commandBack");
                asLoadShokuzai(aspit.getFormData(inputForm, null, null));
                break;
            case "commandRequest":
                //申請（コマンドリスト）
                //押下コマンドを指定して食材更新呼び出し
                $commandId.val("commandRequest");
                xMergeData = [{
                    "name": "isDeliveryPatternChangeControl",
                    "value": $("#isDeliveryPatternChangeControl").val()
                }, {
                    "name": "createDateTime",
                    "value": requestForm.createDateTime.value
                }];
                asUpdateShokuzai(aspit.getFormData(inputForm, xMergeData, null));
                break;
            case "commandDelete":
                // 削除
                $commandId.val("commandDelete");
                asUpdateShokuzai(aspit.getFormData(inputForm, null, null));
                break;
            case "commandCancelDelete":
                // 削除予定解除
                $commandId.val("commandCancelDelete");
                asUpdateShokuzai(aspit.getFormData(inputForm, null, null));
                break;
            case "actionResetCriteria":
                //入力リセット（入力フォーム内）
                if (confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                    asInitialize(true);
                }
                break;
            case "newTankaSettingButton":
                //新単価設定ボタン（入力フォーム内）
                $("#newTankaStartRow,#newHonbuTankaRow,#newTenpoTankaRow").removeClass("display-none");
                $("#newTankaSettingRow").addClass("display-none");
                break;
            case "newTaxRateSettingButton":
                //新税率設定ボタン（入力フォーム内）
                $("#newTaxKubunStartRow,#newTaxKubunRow").removeClass("display-none");
                $("#newTaxRateSettingRow").addClass("display-none");
                break;
            case "actionOptionalDeliveryPattern":
                //追加配送パターン追加ボタン押下時処理（入力フォーム内）
                const deliveryPatternCode = $("#deliveryPatternCode").val();
                const optionalDeliveryPatternCodeList = $("#optionalDeliveryPatternCodeList").val();
                xMergeData = [
                    {"name": "kigyoCode", "value": kigyoCode},
                    {"name": "deliveryPatternCode", "value": deliveryPatternCode},
                    {"name": "optionalDeliveryPatternCodeList", "value": optionalDeliveryPatternCodeList}
                ];
                as_loadLayerOptionalDeliveryPattern(aspit.getFormData(null, xMergeData, null));
                break;
            case "actionNewTankaSetting":
                //新たな単価を設定するボタン押下時処理
                if (aspit.getDateByPrefix("newTankaBeginDate") > $("#workTodayDate").val()) {
                    alert("登録済みの新単価開始日が未来の日付で、まだ適用されていないため、新たな単価の設定はできません。");
                } else {
                    as_loadLayerTankaSetting(aspit.getFormData(inputForm, null, null));
                }
                break;
            case "actionEditTanka":
                //単価設定を上書き修正する
                asToggleInputModeTankaArea(true);
                break;
            case "actionEditData":
                //押下コマンドを指定して食材情報表示
                $commandId.val("actionEditData");
                asLoadShokuzai(aspit.getFormData(inputForm, null, null));
                break;
            case "img_handlingDateStart_calender":
                //対象期間（カレンダー）
                handlingDateStart.openCalendar();
                break;
            case "img_handlingDateEnd_calender":
                //取扱終了日（カレンダー）
                handlingDateEnd.openCalendar();
                break;
            case "img_newTankaBeginDate_calender":
                //新単価開始日（カレンダー）
                newTankaBeginDate.openCalendar();
                break;
            case "img_newTaxKubunBeginDate_calender":
                //新消費税区分開始日（カレンダー）
                newTaxKubunBeginDate.openCalendar();
                break;
            case "shokuzai_button":
                //関連商品情報＞食材選択ポップアップ
                // ポップアップ表示
                if (windowPopupFmf030 && !windowPopupFmf030.closed) {
                    windowPopupFmf030.close();
                }
                let selectKigyoCode;
                const radio = $("[name=relatedItemInfo]:checked").val();
                if (radio === "0") {
                    selectKigyoCode = kigyoCode;
                } else {
                    selectKigyoCode = 0;
                }
                // 値を渡す
                $("#fmf030ShiiresakiCode").val(workComCode);
                $("#fmf030SelectKigyoCode").val(selectKigyoCode);
                $("#fmf030ShiiresakiShokuzaiCode").val(shiiresakiShokuzaiCode);
                $("#fmf030ShiiresakiShokuzaiName").val(shiiresakiShokuzaiName);
                windowPopupFmf030 = aspit.openWindow(URL_BLANK, "popupFmf030", 1000, 680);
                popupFormFmf030.submit();
                break;
            case "delete_relation_button":
                //関連商品情報＞関連削除ボタン
                afDeleteRelation(false);
                break;
            case "setNewTanka_InsertMode":
                //新単価の追加
                asShowNewTankaArea();
                break;
            case "addTanka2button":
                //2価項目の表示
                asDisplayTankaN(2, false, true);
                break;
            case "addTanka3button":
                //3価項目の表示
                asDisplayTankaN(3, false, true);
                break;
            case "deleteTanka2button":
                //2価項目の削除
                if (confirm("単価２を" + getAspitMessage(CODE_CONFIRM_DELETE))) {
                    asDisplayTankaN(2, false, false);
                }
                break;
            case "deleteTanka3button":
                //3価項目の削除
                if (confirm("単価３を" + getAspitMessage(CODE_CONFIRM_DELETE))) {
                    asDisplayTankaN(3, false, false);
                }
                break;
            case "actionPopupPerTenpoTankaSetting":
                //店舗毎単価設定
                // ポップアップ表示
                if (windowPopupTmf212 && !windowPopupTmf212.closed) {
                    windowPopupTmf212.close();
                }
                $("#tmf212ShoriMode").val($shoriMode.val());
                $("#tmf212ShoriPhase").val($shoriPhase.val());
                $("#tmf212ShokuzaiId").val(shokuzaiId);
                $("#tmf212ShiiresakiShokuzaiCode").val(shiiresakiShokuzaiCode);
                $("#tmf212ShiiresakiShokuzaiName").val(shiiresakiShokuzaiName);
                $("#tmf212KigyoCode").val(kigyoCode);
                if ($shoriPhase.val() === SHORI_PHASE_INPUT) {
                    $("#tmf212ApplyStartDate").val(aspit.getDateByPrefix("handlingDateStart"));
                    $("#tmf212ApplyEndDate").val(aspit.getDateByPrefix("handlingDateEnd"));
                } else {
                    $("#tmf212ApplyStartDate").val($("#handlingDateStart").val());
                    $("#tmf212ApplyEndDate").val($("#handlingDateEnd").val());
                }
                windowPopupTmf212 = aspit.openWindow(URL_BLANK, "popupTmf212", 1450, 550);
                popupFormTmf212.submit();
                break;
            case "setNewTaxKubun":
                //新たな消費税区分を設定する
                asSetNewTaxKubun();
                break;
            case "attachmentFileEdit":
                //添付ファイルボタン
                //ファイル添付ボタン（食材）
                const xParameterMap = {
                    "isReadOnly": (shokuzaiRuleMaster["authorityEdit_AttachmentFile"] === "1" && !isInsertShoninStatus()) ? "1" : "0",
                    "file1_IdSelector": "#attachmentFile1",
                    "file2_IdSelector": "#attachmentFile2",
                    "file3_IdSelector": "#attachmentFile3",
                    "file1_NameSelector": "#attachmentFileNameLabel1",
                    "file2_NameSelector": "#attachmentFileNameLabel2",
                    "file3_NameSelector": "#attachmentFileNameLabel3",
                    "layerLevel": 1
                };
                if ($("#hidFDBFLG").val() === "1") {
                    xParameterMap["kigyoCode"] = kigyoCode;
                    xParameterMap["shiiresakiCode"] = workComCode;
                    xParameterMap["shiiresakiShokuzaiCode"] = shiiresakiShokuzaiCode;
                }
                //ファイルアップロードレイヤ表示
                isModified_meisaiForm = true;
                aspit.showShokuzaiFileUploadLayer(xParameterMap);
                break;
            case "actionSetting_loadLayerOptionalDeliveryPattern":
                //追加配送パターンレイヤー：設定ボタン
                asSettingOptionalDeliveryPattern();
                break;
            case "actionSetting_loadLayerTankaSettingLayer":
                //単価設定レイヤー：設定ボタン
                asSettingTanka();
                break;
            case "img_layerNewTankaBeginDate_calender":
                //新単価開始日（カレンダー）
                layerNewTankaBeginDate.openCalendar();
                break;
            case "actionConfirmData":
                //登録内容の確認
                toTmf210Form.submit();
                break;
            case "actionToOrderBookMaster":
                //オーダーブックマスタ（食材指定）へ
                // ポップアップ表示
                if (windowPopupTmfa20 && !windowPopupTmfa20.closed) {
                    windowPopupTmfa20.close();
                }
                windowPopupTmfa20 = aspit.openWindow(URL_BLANK, "popupTmfa20", 1250, 550);
                popupFormTmfa20.submit();
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);

        //画面を閉じるときに Fmf030, Tmf211, Tmf212, Tmfk20 も閉じる
        $(window).on("unload", function () {
            if (windowPopupFmf030) {
                windowPopupFmf030.close();
            }
            if (windowPopupTmf211) {
                windowPopupTmf211.close();
            }
            if (windowPopupTmf212) {
                windowPopupTmf212.close();
            }
            if (windowPopupTmfk20) {
                windowPopupTmfk20.close();
            }
        });
    });

    /*--------------------
     * DateObj取得
     */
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
    newTankaBeginDate = aspit.getDateObj("newTankaBeginDate", "新単価開始日");
    functionSetDateObjParameter(newTankaBeginDate, 1);
    newTaxKubunBeginDate = aspit.getDateObj("newTaxKubunBeginDate", "新消費税区分開始日");
    functionSetDateObjParameter(newTaxKubunBeginDate, 1);
    layerNewTankaBeginDate = aspit.getDateObj("layerNewTankaBeginDate", "新単価開始日");
    functionSetDateObjParameter(layerNewTankaBeginDate, 2);

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //企業セレクト用
    const kigyoCriteriaFactory = function () {
        const xDefaultValue = $("#kigyoCodeDefault").val();
        return {
            "defaultValue": xDefaultValue,
            "hasAuthorityInsertShokuzai": "1"
        };
    };
    dfd_kigyoSelect = aspit.createSelectboxDeferred("kigyo", "#kigyoCode", "code", "name", kigyoCriteriaFactory, "0", false, [{
        value: "0",
        text: "企業を選択してください"
    }]);

    //大分類セレクト用
    const daibunruiCriteriaFactory = function () {
        const kigyoCode = $("#kigyoCode").val();
        let fixOnly = true;
        if (kigyoCode > 0) {
            fixOnly = false;
        }
        const xDefaultValue = $("#daibunruiCodeDefault").val();
        return {
            "kigyoCode": kigyoCode,
            "fixOnly": fixOnly,
            "defaultValue": xDefaultValue
        };
    };
    dfd_daibunrui = aspit.createSelectboxDeferred("daibunrui", "#daibunruiCode", "code", "name", daibunruiCriteriaFactory, "0", false, [{
        value: "0",
        text: "大分類を選択してください"
    }]);

    //中分類セレクト用
    const chubunruiCriteriaFactory = function () {
        const kigyoCode = $("#kigyoCode").val();
        const daibunruiCode = $("#daibunruiCode").val();
        let fixOnly = true;
        if (daibunruiCode > 0) {
            fixOnly = false;
        }
        const xDefaultValue = $("#chubunruiCodeDefault").val();
        return {
            "kigyoCode": kigyoCode,
            "daibunruiCode": daibunruiCode,
            "fixOnly": fixOnly,
            "defaultValue": xDefaultValue
        };
    };
    dfd_chubunrui = aspit.createSelectboxDeferred("chubunrui", "#chubunruiCode", "code", "name", chubunruiCriteriaFactory, "0", false, [{
        value: "0",
        text: "中分類を選択してください"
    }]);

    //仕入先配送パターンセレクト用
    const shiiresakiDeliveryPatternCriteriaFactory = function () {
        const kigyoCode = $("#kigyoCode").val();
        let fixOnly = true;
        if (kigyoCode > 0) {
            fixOnly = false;
        }
        const xDefaultValue = $("#deliveryPatternCodeDefault").val();
        return {
            "kigyoCode": kigyoCode,
            "fixOnly": fixOnly,
            "defaultValue": xDefaultValue
        };
    };
    dfd_shiiresakiDeliveryPattern = aspit.createSelectboxDeferred("shiiresakiDeliveryPattern", "#deliveryPatternCode", "code", "name", shiiresakiDeliveryPatternCriteriaFactory, "", false, []);

    //単位セレクト用
    const unitCriteriaFunction = function () {
        return {};
    };
    const hacchuTaniCriteriaFactory = unitCriteriaFunction;
    const tankaTaniCriteriaFactory = unitCriteriaFunction;

    //食材承認ルート
    const shoninRouteCriteriaFactory = function () {
        const kigyoCode = $("#kigyoCode").val();
        const xDefaultValue = $("#shokuzaiShoninRouteCodeDefault").val();
        let xMasterDefault = "code";
        if (xDefaultValue !== "0") {
            //承認ルート設定済みの場合はマスタの初期値はセットしない
            xMasterDefault = "";
        }
        return {
            "kigyoCode": kigyoCode,
            "defaultValue": xDefaultValue,
            "masterDefault": xMasterDefault
        };
    };
    dfd_shoninRoute = aspit.createSelectboxDeferred("shokuzaiShoninRoute", "#shokuzaiShoninRouteCode", "code", "name", shoninRouteCriteriaFactory, "0", false, []);

    /*--------------------
     * セレクトボックス連動設定
     */
    //企業セレクトの変更イベント
    $(document).on("change", "#kigyoCode", function () {
        aspit.openLoadingWait();
        //選択済み追加配送ﾊﾟﾀｰﾝのクリア
        $("#optionalDeliveryPatternNameListLabel").text("");
        $("#optionalDeliveryPatternCodeList").val("");
        $("#optionalDeliveryPatternNameList").val("");

        //N価の設定内容クリア
        asDisplayTankaN(2, false, false);
        asDisplayTankaN(3, false, false);

        //大分類・中分類の初期値設定のクリア
        $("#daibunruiCodeDefault").val("0");
        $("#chubunruiCodeDefault").val("0");

        //セレクトボックスの連動
        jQuery.when(dfd_daibunrui().then(dfd_chubunrui), dfd_shiiresakiDeliveryPattern(), dfd_shoninRoute()).always(dfd_getKigyoData);
    });
    //大分類セレクトの変更イベント
    $(document).on("change", "#daibunruiCode", function () {
        aspit.openLoadingWait();
        dfd_chubunrui().then(function () {
            asChubunruiSelectAfter();
            aspit.closeLoadingWait();
        });
    });

    /*--------------------
    * その他イベント割り当て
    */
    //取扱開始日
    $(document).on("change", "#handlingDateStart_Y, #handlingDateStart_M, #handlingDateStart_D", handlingDateStart.setWeekName);
    //取扱終了日
    $(document).on("change", "#handlingDateEnd_Y, #handlingDateEnd_M, #handlingDateEnd_D", handlingDateEnd.setWeekName);
    //新単価開始日
    $(document).on("change", "#newTankaBeginDate_Y, #newTankaBeginDate_M, #newTankaBeginDate_D", function () {
        newTankaBeginDate.setWeekName();
        asSetTankaEndDate("newTankaBeginDate", "currentTankaEndDateLabel");
    });
    //新消費税区分開始日
    $(document).on("change", "#newTaxKubunBeginDate_Y, #newTaxKubunBeginDate_M, #newTaxKubunBeginDate_D", newTaxKubunBeginDate.setWeekName);
    //新単価開始日（レイヤー）
    $(document).on("change", "#layerNewTankaBeginDate_Y, #layerNewTankaBeginDate_M, #layerNewTankaBeginDate_D", function () {
        layerNewTankaBeginDate.setWeekName();
        asSetTankaEndDate("layerNewTankaBeginDate", "layerTankaEndDateLabel");
    });
    //商品情報管理区分
    $(document).on("change", "input[name=itemInfoKanriKubun]", function () {
        asChangeItemInfoKanriKubun(false);
    });
    //諸口区分変更イベント
    $(document).on("change", "#shokuchiKubun", function () {
        asChangeShokuchiKubun();
    });

    //仕入先食材コード変更時の自動付番処理
    $(document).on("change", "#shiiresakiShokuzaiCode", function () {
        if (shokuzaiRuleMaster["autoNumberKubun"] === "3" && isUnapprovedInsert()) {
            asAutoNumberWithShiiresakiShokuzaiCode($(this).val());
        }
    });

    //本部単価⇒店舗単価の同期
    $(document).on("blur", "#honbuTanka, #honbuTanka_2, #honbuTanka_3, #newHonbuTanka, #newHonbuTanka_2, #newHonbuTanka_3, #layerNewHonbuTanka, #layerNewHonbuTanka_2, #layerNewHonbuTanka_3", function () {
        const honbuTankaId = $(this).prop("id");
        //本部単価のidから店舗単価のidを判断
        let tenpoTankaId;
        if (honbuTankaId.indexOf("new") !== -1 || honbuTankaId.indexOf("layerNew") !== -1) {
            tenpoTankaId = honbuTankaId.replace("Honbu", "Tenpo");
        } else {
            tenpoTankaId = honbuTankaId.replace("honbu", "tenpo");
        }
        //店舗単価のidから店舗単価適用区分のidを判断
        const tenpoTankaKubunId = tenpoTankaId.replace("Tanka", "TankaKubun");
        asOverWriteTenpoTanka($(this), $("#" + tenpoTankaId), $("#" + tenpoTankaKubunId));
    });
    //仕入先食材名称→企業食材名称の同期
    $(document).on("blur", "#shiiresakiShokuzaiName", function () {
        asSetKigyoShokuzaiName();
        const $shiiresakiShokuzaiKana = $("#shiiresakiShokuzaiKana");
        $shiiresakiShokuzaiKana.trigger("blur");
        aspit.setFocus($shiiresakiShokuzaiKana);
    });
    $(document).on("blur", "#shiiresakiShokuzaiKana", function () {
        asSetKigyoShokuzaiKanaName();
    });

    //店舗単価計算
    $(document).on("change", "#honbuTanka, #tenpoTanka, #tenpoTankaKubun", function () {
        asCalcTenpoTanka($("#honbuTanka"), $("#tenpoTanka"), $("#tenpoTankaKubun"), $("#tenpoTankaLabel"));
    });
    $(document).on("change", "#honbuTanka_2, #tenpoTanka_2, #tenpoTankaKubun_2", function () {
        asCalcTenpoTanka($("#honbuTanka_2"), $("#tenpoTanka_2"), $("#tenpoTankaKubun_2"), $("#tenpoTankaLabel_2"));
    });
    $(document).on("change", "#honbuTanka_3, #tenpoTanka_3, #tenpoTankaKubun_3", function () {
        asCalcTenpoTanka($("#honbuTanka_3"), $("#tenpoTanka_3"), $("#tenpoTankaKubun_3"), $("#tenpoTankaLabel_3"));
    });
    $(document).on("change", "#newHonbuTanka, #newTenpoTanka, #newTenpoTankaKubun", function () {
        asCalcTenpoTanka($("#newHonbuTanka"), $("#newTenpoTanka"), $("#newTenpoTankaKubun"), $("#newTenpoTankaLabel"));
    });
    $(document).on("change", "#newHonbuTanka_2, #newTenpoTanka_2, #newTenpoTankaKubun_2", function () {
        asCalcTenpoTanka($("#newHonbuTanka_2"), $("#newTenpoTanka_2"), $("#newTenpoTankaKubun_2"), $("#newTenpoTankaLabel_2"));
    });
    $(document).on("change", "#newHonbuTanka_3, #newTenpoTanka_3, #newTenpoTankaKubun_3", function () {
        asCalcTenpoTanka($("#newHonbuTanka_3"), $("#newTenpoTanka_3"), $("#newTenpoTankaKubun_3"), $("#newTenpoTankaLabel_3"));
    });
    //新単価計算（レイヤー）
    $(document).on("change", "#layerNewHonbuTanka, #layerNewTenpoTanka, #layerNewTenpoTankaKubun", function () {
        asCalcTenpoTanka($("#layerNewHonbuTanka"), $("#layerNewTenpoTanka"), $("#layerNewTenpoTankaKubun"), $("#layerNewTenpoTankaLabel"));
    });
    $(document).on("change", "#layerNewHonbuTanka_2, #layerNewTenpoTanka_2, #layerNewTenpoTankaKubun_2", function () {
        asCalcTenpoTanka($("#layerNewHonbuTanka_2"), $("#layerNewTenpoTanka_2"), $("#layerNewTenpoTankaKubun_2"), $("#layerNewTenpoTankaLabel_2"));
    });
    $(document).on("change", "#layerNewHonbuTanka_3, #layerNewTenpoTanka_3, #layerNewTenpoTankaKubun_3", function () {
        asCalcTenpoTanka($("#layerNewHonbuTanka_3"), $("#layerNewTenpoTanka_3"), $("#layerNewTenpoTankaKubun_3"), $("#layerNewTenpoTankaLabel_3"));
    });

    //入力チェック
    $(document).on("change", "input, select, textarea", function () {
        asValidateInput($(this), "normal");
    });
    //編集フラグの有効化
    $(document).on("change", "#inputForm input, #inputForm select, #inputForm textarea", function () {
        isModified_meisaiForm = true;
    });

    /*--------------------
     * 検索レイヤ表示用
     */
    //企業検索レイヤ
    aspit.addSearchLayer("kigyo", "#idKigyoSearch", 1, "#kigyoCode", "code", "name", kigyoCriteriaFactory);
    //大分類
    aspit.addSearchLayer("daibunrui", "#idDaibunruiSearch", 1, "#daibunruiCode", "code", "name", daibunruiCriteriaFactory);
    //中分類
    aspit.addSearchLayer("chubunrui", "#idChubunruiSearch", 1, "#chubunruiCode", "code", "name", chubunruiCriteriaFactory);
    //発注単位
    aspit.addSearchLayer("unit", "#idHacchuTaniSearch", 1, "#hacchuTani", "code", "name", hacchuTaniCriteriaFactory);
    aspit.addSearchLayer("unit", "#idHacchuTaniSearch_2", 1, "#hacchuTani_2", "code", "name", hacchuTaniCriteriaFactory);
    aspit.addSearchLayer("unit", "#idHacchuTaniSearch_3", 1, "#hacchuTani_3", "code", "name", hacchuTaniCriteriaFactory);
    //単価単位
    aspit.addSearchLayer("unit", "#idTankaTaniSearch", 1, "#tankaTani", "code", "name", tankaTaniCriteriaFactory);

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

    //編集フラグの初期化
    isModified_meisaiForm = false;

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
        //N価の設定情報のリセット（単価情報部の表示制御はasInitializeTankaAreaViewで行う）
        $("#tankaExistFlag_2").val($("#tankaExistFlag_2_ForReset").val());
        $("#tankaExistFlag_3").val($("#tankaExistFlag_3_ForReset").val());

        //大・中分類セレクトの初期情報のリセット
        $("#daibunruiCodeDefault").val($("#daibunruiCodeDefault_ForReset").val());
        $("#chubunruiCodeDefault").val($("#chubunruiCodeDefault_ForReset").val());

        //更新モードの場合
        if (isUpdate()) {
            //新単価設定情報のリセット
            const prevTankaInfoFlagForReset = $("#prevTankaInfoFlag_ForReset").val();
            $("#prevTankaInfoFlag").val(prevTankaInfoFlagForReset);
            if (prevTankaInfoFlagForReset === "0") {
                $("#actionNewTankaSetting").removeClass("visibility-hidden");
            }
            //参照モード用のラベルに単価情報をセット
            asSetTankaLabelByInputData();
            asSetTankaEndDate("newTankaBeginDate", "currentTankaEndDateLabel");
        }
        asCalcTenpoTankaAll(); // 単価の計算
        asInitializeSelectbox(); // セレクトボックスの初期化
        asSetWeekNameAll(); // 曜日の表示
        asInitializeItemInfoKanriKubun(); // 商品情報管理区分の初期制御
        asInitializeTankaAreaView(); // 単価情報の初期表示
        asChangeShokuchiKubun(); // 諸口区分による表示制御
        // 食材関連商品情報のリセット
        const $shohinInfo_shohinName = $("#shohinInfo_shohinName");
        const shohinInfo_shohinNameOriginal = $("#shohinInfo_shohinNameOriginal").val();
        $shohinInfo_shohinName.prop("readOnly", false);
        $shohinInfo_shohinName.val(shohinInfo_shohinNameOriginal);
        $shohinInfo_shohinName.prop("readOnly", true);
        $("#hidShohinName").val(shohinInfo_shohinNameOriginal);
        $("#hidMakerCd").val($("#shohinInfo_makerCodeOriginal").val());
        $("#hidMakerPCd").val($("#shohinInfo_makerPrivateCodeOriginal").val());
        $("#hidCoShohin").val($("#shohinInfo_commonShohinCodeOriginal").val());
        $("#hidFDBFLG").val($("#shohinInfo_FDBFLGOriginal").val());
        $("#hidITFCode").val($("#shohinInfo_ITFCodeOriginal").val());

        // 追加配送パターンの初期化
        asInitializeOptionalDeliveryPattern();

        //新消費税区分の設定が無ければボタン表示に戻す
        if (aspit.getDateByPrefix("newTaxKubunBeginDate") === "") {
            asInitializeNewTaxKubun();
        }
        //添付ファイル名のリセット
        asInitializeAttachmentFile();
        // エラーメッセージはすべて削除する
        $("#inputForm").find(".validate-alert").remove();
        asShowMainMessage(initial_inputMessage);
    } else {
        //初期処理時→初回の食材情報表示
        asLoadShokuzai(aspit.getFormData(requestForm, null, null));
    }
}

/**
 * セレクトボックスの初期化処理。
 */
function asInitializeSelectbox() {
    //セレクトボックス全部クリア
    $("#kigyoCode, #deliveryPatternCode, #daibunruiCode, #chubunruiCode, #shokuzaiShoninRouteCode").empty();
    if ($("#kigyoCode").prop("tagName") === "SELECT") {
        //企業セレクトボックス初期化処理->大分類セレクトボックス初期化処理->中分類セレクトボックス初期化処理、
        //企業セレクトボックス初期化処理->配送パターンセレクトボックス初期化処理、
        //企業セレクトボックス初期化処理->企業別データ取得処理、
        //->全て終了後に処理待ち画像非表示化
        dfd_kigyoSelect()
            .done(function () {
                return jQuery.when(dfd_daibunrui().done(asChubunruiInitialize), dfd_shiiresakiDeliveryPattern(), dfd_shoninRoute());
            }).always(dfd_getKigyoData);
    } else {
        //配送パターンセレクトボックス初期化処理
        jQuery.when(dfd_daibunrui().done(asChubunruiInitialize), dfd_shiiresakiDeliveryPattern(), dfd_shoninRoute())
            .always(aspit.closeLoadingWait());
    }
}

/**
 * 中分類セレクトの初期化処理
 */
function asChubunruiInitialize() {
    dfd_chubunrui().then(function () {
        asChubunruiSelectAfter();
    });
}

/**
 *「中分類を選択してください」しか無い場合は、「無し」に文言変更する
 */
function asChubunruiSelectAfter() {
    const $chubunruiOptions = $("#chubunruiCode").find("option");
    if ($chubunruiOptions.length === 1 && $("#daibunruiCode").val() !== "0") {
        $chubunruiOptions.text("無し");
    }
}

/**
 * 追加配送パターンの初期化処理。
 */
function asInitializeOptionalDeliveryPattern() {
    const $optionalDeliveryPatternNameListOriginal = $("#optionalDeliveryPatternNameListOriginal");
    $("#optionalDeliveryPatternCodeList").val($("#optionalDeliveryPatternCodeListOriginal").val());
    $("#optionalDeliveryPatternNameList").val($optionalDeliveryPatternNameListOriginal.val());
    $("#optionalDeliveryPatternNameListLabel").text($optionalDeliveryPatternNameListOriginal.val());
}

/**
 * 添付ファイルの初期化処理。
 */
function asInitializeAttachmentFile() {
    const attachmentFileName1 = $("#attachmentFileName1_ForReset").val();
    const attachmentFileName2 = $("#attachmentFileName2_ForReset").val();
    const attachmentFileName3 = $("#attachmentFileName3_ForReset").val();

    $("#attachmentFile1").val($("#attachmentFile1_ForReset").val());
    $("#attachmentFile2").val($("#attachmentFile2_ForReset").val());
    $("#attachmentFile3").val($("#attachmentFile3_ForReset").val());
    $("#attachmentFileName1").val(attachmentFileName1);
    $("#attachmentFileName2").val(attachmentFileName2);
    $("#attachmentFileName3").val(attachmentFileName3);
    $("#attachmentFileNameLabel1").text(attachmentFileName1);
    $("#attachmentFileNameLabel2").text(attachmentFileName2);
    $("#attachmentFileNameLabel3").text(attachmentFileName3);
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 */
function afConfirmForPageClosing() { // jshint ignore:line
    const shoriPhase = $("#shoriPhase").val();
    // 確認画面の場合は必ず確認を行う
    if (shoriPhase === SHORI_PHASE_CONFIRM) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "仕入先食材マスタ"))) {
            return false;
        }
    } else if (shoriPhase === SHORI_PHASE_INPUT && isModified_meisaiForm) {
        // 画面を閉じる前の確認
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "仕入先食材マスタ"))) {
            return false;
        }
    }
    return true;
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
 * レイヤを非表示にする前に呼び出される処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @param vLayerLevel レイヤ階層値。１～３。
 * @returns {boolean} レイヤを非表示にする場合true、false時は中断
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    //単価レイヤの入力値が残ることで「次へ」の入力チェックNGとならないよう、レイヤを閉じるタイミングで常に中身を消しておく
    $("#layerLevel" + vLayerLevel + "Container").empty();
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数

/**
 * タイトル表示切替
 *
 * @param mode insert:新規 update:変更
 */
function afShowTitle(mode) {
    if (mode === "insert") {
        $(".title-insert").removeClass("display-none");
        $(".title-update").addClass("display-none");
    } else {
        $(".title-insert").addClass("display-none");
        $(".title-update").removeClass("display-none");
    }
}

//endregion

//region loadShokuzai用の関数

/**
 * 次へボタン押下時の処理
 */
function asOnClick_Next() {
    isModified_meisaiForm = false;
    //入力チェック処理
    $("input, select").each(function () {
        asValidateInput($(this), "next");
    });

    if ($(".validate-alert").length > 0 || aspit.trim($("#autoNumberErrorMessageText").text()).length > 0) {
        aspit.scrollTop();
        asShowMainMessage("入力項目にエラーが残っています。\n各項目のエラーメッセージを確認してください。");
    } else {
        let xValidate = true;
        const $modifiedFlag = $("#modifiedFlag");
        //チェックＯＫなら店舗単価適用区分のチェック、確認
        if (asValidateTenpoTankaKubun()) {
            //ここまでＯＫなら次のフェーズへ
            //セレクトボックスの選択テキストをhiddenに設定
            const $kigyoCode = $("#kigyoCode");
            const $daibunruiCode = $("#daibunruiCode");
            const $chubunruiCode = $("#chubunruiCode");
            const $shokuzaiShoninRouteCode = $("#shokuzaiShoninRouteCode");
            const $hacchuTani = $("#hacchuTani");
            const $hacchuTani2 = $("#hacchuTani_2");
            const $hacchuTani3 = $("#hacchuTani_3");
            const $tankaTani = $("#tankaTani");
            if ($kigyoCode.prop("tagName") === "SELECT") {
                $("#kigyoName").val($kigyoCode.find("option:selected").text());
            }
            if ($daibunruiCode.prop("tagName") === "SELECT") {
                if ($daibunruiCode.find("option:selected").val() === "0") {
                    $("#daibunruiName").val("選択無し");
                } else {
                    $("#daibunruiName").val($daibunruiCode.find("option:selected").text());
                }
            }
            if ($chubunruiCode.prop("tagName") === "SELECT") {
                if ($chubunruiCode.find("option:selected").val() === "0") {
                    $("#chubunruiName").val("選択無し");
                } else {
                    $("#chubunruiName").val($chubunruiCode.find("option:selected").text());
                }
            }
            if ($hacchuTani.prop("tagName") === "SELECT") {
                $("#hacchuTaniName").val($hacchuTani.find("option:selected").text());
            }
            if ($hacchuTani2.prop("tagName") === "SELECT") {
                $("#hacchuTaniName_2").val($hacchuTani2.find("option:selected").text());
            }
            if ($hacchuTani3.prop("tagName") === "SELECT") {
                $("#hacchuTaniName_3").val($hacchuTani3.find("option:selected").text());
            }
            if ($tankaTani.prop("tagName") === "SELECT") {
                $("#tankaTaniName").val($tankaTani.find("option:selected").text());
            }
            if ($shokuzaiShoninRouteCode.prop("tagName") === "SELECT") {
                if ($shokuzaiShoninRouteCode.find("option:selected").val() === "0") {
                    $("#shokuzaiShoninRouteName").val("選択無し");
                } else {
                    $("#shokuzaiShoninRouteName").val($shokuzaiShoninRouteCode.find("option:selected").text());
                }
            }
            $("#deliveryPatternName").val($("#deliveryPatternCode").find("option:selected").text());
            // 添付ファイル名称をhiddenにセット
            $("#attachmentFileName1").val($("#attachmentFileNameLabel1").text());
            $("#attachmentFileName2").val($("#attachmentFileNameLabel2").text());
            $("#attachmentFileName3").val($("#attachmentFileNameLabel3").text());
            asLoadShokuzai(aspit.getFormData(inputForm, null, null));
        } else {
            xValidate = false;
        }
        if (!xValidate) {
            isModified_meisaiForm = $modifiedFlag.val() === "1";
            aspit.closeLoadingWait();
        }
    }
}

/**
 * 食材情報表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asLoadShokuzai(vData) {

    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタン・メッセージ・食材情報Divを非表示
    $(".command-button:not(#commandWindowClose)").addClass("display-none");
    if ($("#shoriPhase").val() === SHORI_PHASE_COMPLETE) {
        //完了フェーズ時はメッセージセット済みなので消さずに非表示にだけしておく
        $("#messageContainer").addClass("display-none");
    } else {
        asHideMainMessage();
    }
    $("#resultContainer").empty().hide();

    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "asLoadShokuzai"
        , url: URL_LOAD_SHOKUZAI
        , data: vData
        , success: function (responseText, textStatus, jqXHR) {
            asLoadShokuzai_success(responseText, textStatus, jqXHR);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            aspit.closeLoadingWait();
        }
    });
}

/**
 * asLoadShokuzaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function asLoadShokuzai_success(responseText, textStatus, jqXHR) {
    const $resultContainer = $("#resultContainer");
    const $messageContainer = $("#messageContainer");
    switch ($("#resultCode").val() - 0) {
        case CODE_SUCCESSFUL:

            //食材ルールマスタ情報取得
            const $shokuzaiRuleMaster = $("#shokuzaiRuleMaster");
            if ($shokuzaiRuleMaster.val() !== "") {
                shokuzaiRuleMaster = JSON.parse($shokuzaiRuleMaster.val());
            } else {
                $("#shokuzaiRegisterRuleArea").addClass("display-none");
            }
            //その他マスタ情報取得
            const $otherMaster = $("#otherMaster");
            if ($otherMaster.val() !== "") {
                otherMaster = JSON.parse($otherMaster.val());
            }
            //メッセージの設定＆コマンドボタンを表示＆食材情報Divの表示＆セレクトボックスの初期化＆処理待ち画像を非表示化

            asCalcTenpoTankaAll(); // 店舗単価の計算

            const $actionEditData = $("#actionEditData");
            const xPhase = $("#shoriPhase").val();
            const xCommandId = $("#commandId").val();
            let xAddMessage = afAddMessage();

            switch (xPhase) {
                case SHORI_PHASE_REFER:
                    //■参照フェーズ
                    //Step表示制御
                    $("#stepContainer").addClass("display-none");

                    //表示メッセージ・コマンド部制御
                    if (isDeleteShokuzai()) {
                        const xMoment = new moment($("#deleteDate").val());
                        $("#deleteDate_information").text(xMoment.format("YYYY年MM月DD日")); // 削除予定日付の入力
                        $("#deleteInfo").removeClass("display-none");
                        $("#commandCheckHistory, #commandConfirmCancelDelete").removeClass("display-none");
                        if (isShowCommandConfirmSetting()) {
                            $("#commandConfirmSetting").removeClass("display-none");
                        }
                        if (hasAuthorityUpdate()) {
                            $("#commandConfirmDelete").removeClass("display-none");
                        }
                    } else {
                        $("#commandCheckHistory, #commandDuplicate").removeClass("display-none");
                        if (isShowCommandConfirmSetting()) {
                            $("#commandConfirmSetting").removeClass("display-none");
                        }
                        if (isEnableCommandUpdateKigyoInfo()) {
                            $("#commandUpdateKigyoInfo").removeClass("display-none");
                        }
                        if (hasAuthorityUpdate()) {
                            $("#commandConfirmDelete, #actionEditData").removeClass("display-none");
                            xAddMessage = xAddMessage + "修正を行う場合は以下の「内容を修正する」ボタンを押してください。";
                        }
                        asShowMainMessage(xAddMessage);
                    }
                    if (isChoai) {
                        //帳合先モジュール場合、食材編集不可のためコマンドボタンなどを非表示にする。
                        //「閉じる」以外は非表示
                        $(".command-button").not("#commandWindowClose").addClass("display-none");
                        //「内容を修正するボタン」～文言を非表示
                        $messageContainer.addClass("display-none");
                        $actionEditData.addClass("display-none");
                        $("#deleteInfo").addClass("display-none");
                    }
                    asControlItemByKigyoDataForReference(); //マスタ設定による表示制御
                    asInitializeTankaAreaView(); // 単価情報の初期表示
                    $resultContainer.show();
                    aspit.closeLoadingWait();
                    break;
                case SHORI_PHASE_INPUT:
                    //■入力フェーズ
                    //「内容を修正するボタン」を非表示
                    $actionEditData.addClass("display-none");
                    //Step表示制御
                    asSetStepContainer(xPhase);
                    //表示メッセージ・コマンド部制御
                    if (isUpdate()) {
                        initial_inputMessage = xAddMessage + "入力が完了したら「入力内容の確認」ボタンを押してください。";
                        $("#commandCheckHistory, #commandConfirmInput").removeClass("display-none");
                        if (isShowCommandConfirmSetting()) {
                            $("#commandConfirmSetting").removeClass("display-none");
                        }
                    } else {
                        initial_inputMessage = xAddMessage + "入力が完了したら「次へ」ボタンを押してください。";
                        $("#commandNext").removeClass("display-none");
                        if (isShowCommandConfirmSetting()) {
                            $("#commandConfirmSetting").removeClass("display-none");
                        }
                    }
                    asShowMainMessage(initial_inputMessage);
                    asInitializeSelectbox(); // セレクトボックスの初期化
                    if ($("#kigyoCode").prop("tagName") !== "SELECT") {
                        //企業がセレクトボックス表示でない場合はasInitializeSelectboxで企業情報による制御が走らないのでこちらで制御する
                        asControlItemByKigyoData(); // 企業情報による画面制御
                    }
                    if (xCommandId === "commandCorrect" && $("#prevTankaInfoFlag").val() === "1") {
                        // 入力内容の修正画面でかつ新単価レイヤーによる新単価設定済の場合は、ボタン表示させない
                        $("#actionNewTankaSetting").addClass("visibility-hidden");
                    }
                    asSetWeekNameAll(); // 曜日の表示
                    asInitializeItemInfoKanriKubun(); // 商品情報管理区分の初期制御
                    asInitializeTankaAreaView(); // 単価情報の初期表示
                    asChangeShokuchiKubun(); // 諸口区分による表示制御
                    asAutoKanaInput(); //ふりがな自動入力設定
                    $resultContainer.show();
                    //aspit.closeLoadingWait();
                    break;
                case SHORI_PHASE_CONFIRM:
                    //■確認フェーズ
                    //「内容を修正するボタン」を非表示
                    $actionEditData.addClass("display-none");
                    //Step表示制御
                    asSetStepContainer(xPhase);
                    //メッセージを取得して表示
                    const xMessage = $("#resultMessage").val();
                    const validateError = $("#validateError").val();
                    asShowMainMessage(xMessage);

                    //表示メッセージ・コマンド部制御
                    const $commandBack = $("#commandBack");
                    switch (xCommandId) {
                        case "commandNext":
                        case "commandConfirmInput":
                            $("#commandCorrect").removeClass("display-none");
                            if (!validateError || $("#isDeliveryPatternChangeControl").val() === "1") {
                                //「次へ」「入力内容の確認」押下時⇒「入力内容の修正」「申請」を表示
                                $("#commandRequest").removeClass("display-none");
                            }
                            break;
                        case "commandConfirmCancelDelete":
                            $commandBack.removeClass("display-none");
                            if (!validateError) {
                                //「削除予定解除確認」押下時⇒「戻る」「削除予定解除」を表示
                                $("#commandCancelDelete").removeClass("display-none");
                            }
                            break;
                        case "commandConfirmDelete":
                            $commandBack.removeClass("display-none");
                            if (!validateError) {
                                //「削除確認」押下時⇒「戻る」「削除」を表示
                                $("#commandDelete").removeClass("display-none");
                            }
                            break;

                    }
                    asControlItemByKigyoDataForReference(); //マスタ設定による表示制御
                    asInitializeTankaAreaView(); // 単価情報の初期表示
                    $resultContainer.show();
                    aspit.closeLoadingWait();
                    break;
                case SHORI_PHASE_COMPLETE:
                    //■完了フェーズ（index.ctp関連の制御はasUpdateShokuzai_successで実施済み）
                    $messageContainer.removeClass("display-none");
                    $("#completeInfo").removeClass("display-none");
                    asControlItemByKigyoDataForReference(); //マスタ設定による表示制御
                    asInitializeTankaAreaView(); // 単価情報の初期表示
                    $resultContainer.show();
                    aspit.closeLoadingWait();
                    break;
            }
            break;
        case 9999:
            // 画面固有エラー
            $messageContainer.removeClass("display-none");
            $resultContainer.show();
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            aspit.closeLoadingWait();
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            aspit.closeLoadingWait();
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            aspit.closeLoadingWait();
            break;
    }
}

/**
 * ステップ表示制御
 *
 * @param vPhase  処理フェーズ
 */
function asSetStepContainer(vPhase) {
    const xStep = vPhase;
    const $clsStep1Obj = $(".step-1");
    const $clsStep2Obj = $(".step-2");
    const $idStep1Label = $("#step1");
    const $idStep2Label = $("#step2");
    const $idStep3Label = $("#step3");

    //他の操作から戻った場合を考慮して最初に全てのSTEPを表示
    $clsStep1Obj.removeClass("display-none");
    $clsStep2Obj.removeClass("display-none");

    switch (DBShoriMode()) {
        case DB_SHORI_MODE_INSERT:
            //ステップ表示文言制御
            $idStep1Label.text("（１）食材情報の入力");
            $idStep2Label.text("（２）入力内容の確認");
            $idStep3Label.text("（３）登録申請完了");
            break;
        case DB_SHORI_MODE_UPDATE:
            //ステップ表示文言制御
            $idStep1Label.text("（１）食材情報の入力");
            $idStep2Label.text("（２）入力内容の確認");
            switch ($("#differenceType").val()) {
                case DIFFERENCE_TYPE_NOT_NEED_APPROVAL:
                    //変更した内容が承認不要項目のみ
                    $idStep3Label.text("（３）更新完了");
                    break;
                case DIFFERENCE_TYPE_NONE:
                    //変更なし
                    $idStep3Label.text("（３）完了");
                    break;
                default :
                    //承認必要項目を変更
                    $idStep3Label.text("（３）申請完了");
                    break;
            }
            break;
        case DB_SHORI_MODE_OVERWRITE:
            //不要ステップを非表示
            $clsStep1Obj.addClass("display-none");
            $clsStep2Obj.addClass("display-none");

            //ステップ表示文言制御
            $idStep3Label.text("（１）完了");
            break;
        case DB_SHORI_MODE_CANCEL_DELETE:
            //不要ステップを非表示
            $clsStep1Obj.addClass("display-none");

            //ステップ表示文言制御
            $idStep2Label.text("（１）食材情報の確認");
            $idStep3Label.text("（２）削除予定解除完了");
            break;
        case DB_SHORI_MODE_DELETE:
            //不要ステップを非表示
            $clsStep1Obj.addClass("display-none");

            //ステップ表示文言制御
            $idStep2Label.text("（１）食材情報の確認");
            $idStep3Label.text("（２）削除完了");
            break;
    }

    //現在のステップを強調
    $(".setting-step").removeClass("setting-step-current");
    $("#step" + xStep).addClass("setting-step-current");

    //ステップ表示
    $("#stepContainer").removeClass("display-none");
}

/**
 * 企業側削除食材、企業側却下食材のメッセージ表示
 *
 * @returns string
 */
function afAddMessage() {
    let xMessage = "";
    const $kigyoShokuzaiDeleteFlag = $("#kigyoShokuzaiDeleteFlag");
    const $rejectFlag = $("#rejectFlag");
    if ($kigyoShokuzaiDeleteFlag.length > 0 && $kigyoShokuzaiDeleteFlag.val() === "1") {
        xMessage += "企業側で削除された食材です。\n";
    }
    if ($rejectFlag.length > 0 && $rejectFlag.val() === "1") {
        xMessage += "企業側で却下された食材です。\n";
    }
    return xMessage;
}

/**
 * 企業情報から各種情報の取得（Deferred対応関数）。
 *
 * @returns Promise
 */
function dfd_getKigyoData() {
    const deferred = new $.Deferred();
    const xData = aspit.getFormData(inputForm, null, null);
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "dfd_getKigyoData"
        , url: URL_GET_KIGYO_DATA
        , data: xData
        , success: function (json) {
            //食材ルールマスタ情報取得
            /**
             * @typedef {Object} json
             * @property {Object} shokuzaiRuleMaster
             * @property {Object} otherMaster
             */
            shokuzaiRuleMaster = json.shokuzaiRuleMaster;
            otherMaster = json.otherMaster;

            //表示制御実施
            if (!asControlItemByKigyoData()) {
                aspit.closeLoadingWait();
            }
            deferred.resolve();
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            deferred.reject(getAspitMessage(CODE_DB_ERROR));
            aspit.closeLoadingWait();
        }
    });
    return deferred.promise();
}

/**
 * 企業情報に依存する画面項目の表示変更処理
 * @return {boolean} true:中分類連動によって読込画像が閉じられた、false:中分類連動しないため読込画像が閉じられなかった
 */
function asControlItemByKigyoData() {
    let closedLoadingWaitFlag = false;

    // エラーメッセージはすべて削除する
    $("#inputForm").find(".validate-alert").remove();
    asHideAutoNumberErrorMessage();


    // 表示切替処理
    // 食材登録ルールによる制御
    const $kigyoCode = $("#kigyoCode");

    //登録ルール部の表示内容をセット
    if (shokuzaiRuleMaster["kigyoCode"] !== "0") {
        let text;
        //企業略称
        if ($kigyoCode.prop("tagName") === "SELECT") {
            text = $kigyoCode.find("option:selected").text();
        } else {
            text = $("#kigyoName").val();
        }
        $("#shokuzaiRegisterRuleLabel_kigyoName").text(text);

        //企業食材CD桁数
        if (shokuzaiRuleMaster["kigyoShokuzaiCodeDigitKubun"] === "2") {
            text = shokuzaiRuleMaster["kigyoShokuzaiCodeDigit"] + "桁※頭文字含む";
        } else {
            text = "指定なし(13桁)※頭文字含む";
        }
        $("#shokuzaiRegisterRuleLabel_digit").text(text);

        //企業食材CD頭文字
        if (shokuzaiRuleMaster["kigyoShokuzaiCodePrefixKubun"] === "2") {
            text = shokuzaiRuleMaster["kigyoShokuzaiCodePrefix"];
        } else {
            text = "指定なし";
        }
        $("#shokuzaiRegisterRuleLabel_prefix").text(text);

        //企業食材CD使用コード範囲
        if (shokuzaiRuleMaster["useCodeRangeKubun"] === "2") {
            text = shokuzaiRuleMaster["useCodeRangeFrom"] + "～" + shokuzaiRuleMaster["useCodeRangeTo"];
        } else {
            text = "指定なし";
        }
        $("#shokuzaiRegisterRuleLabel_range").text(text);

        //自動付番区分
        switch (shokuzaiRuleMaster["autoNumberKubun"]) {
            case "2":
                text = "使用コード範囲にしたがって自動付番する";
                break;
            case "3":
                text = "頭文字 + 仕入先食材コードで自動付番する";
                break;
            default:
                text = "自動付番しない";
                break;
        }
        $("#shokuzaiRegisterRuleLabel_autoNumber").text(text);

        //食材名称の登録ルール
        $("#shokuzaiRegisterRuleLabel_namingRules").text(shokuzaiRuleMaster["shokuzaiNameRegisterRule"]);

        $("#shokuzaiRegisterRuleArea").removeClass("display-none");
    } else {
        $("#shokuzaiRegisterRuleArea").addClass("display-none");
    }
    // 企業食材コード
    const $kigyoShokuzaiCode = $("#kigyoShokuzaiCode");
    const $autoKigyoShokuzaiCodeLabel = $("#autoKigyoShokuzaiCodeLabel");
    const $kigyoShokuzaiCodeItem = $(".kigyo-shokuzai-code-item");
    if (isUnapprovedInsert()) {
        const autoNumberKubun = shokuzaiRuleMaster["autoNumberKubun"];
        //新規未承認のｽﾃｰﾀｽの場合は企業食材CD編集可能なので登録ルールに従った表示制御を行う
        switch (autoNumberKubun) {
            case "2":
            case "3":
                //自動付番の場合
                $kigyoShokuzaiCode.val("");
                if (autoNumberKubun === "2") {
                    //使用コード範囲に従って自動付番
                    $autoKigyoShokuzaiCodeLabel.text("（自動付番）");
                } else {
                    //頭文字+仕入先食材コードで自動付番
                    asAutoNumberWithShiiresakiShokuzaiCode($("#shiiresakiShokuzaiCode").val());
                }
                $autoKigyoShokuzaiCodeLabel.removeClass("display-none");
                $kigyoShokuzaiCodeItem.addClass("display-none");
                $kigyoShokuzaiCode.addClass("validate-through").trigger("change");

                $kigyoShokuzaiCode.parents("td").find(".form-input-validation").addClass("display-none");
                $kigyoShokuzaiCode.parents("td").find(".form-input-information").addClass("display-none");
                $kigyoShokuzaiCode.parents("td").find(".click-information").addClass("display-none");

                break;
            default:
                //自動付番でない場合
                $autoKigyoShokuzaiCodeLabel.addClass("display-none");
                $kigyoShokuzaiCodeItem.removeClass("display-none");
                $kigyoShokuzaiCode.removeClass("validate-through");

                //企業食材CDの頭文字ラベル表示と最大桁数の設定
                const kigyoShokuzaiCodePrefix = shokuzaiRuleMaster["kigyoShokuzaiCodePrefixKubun"] === "2" ? shokuzaiRuleMaster["kigyoShokuzaiCodePrefix"] : "";
                const maxLength = shokuzaiRuleMaster["kigyoShokuzaiCodeDigitKubun"] === "2" ? shokuzaiRuleMaster["kigyoShokuzaiCodeDigit"] : "13";
                $("#kigyoShokuzaiCodePrefixLabel").text(kigyoShokuzaiCodePrefix);
                $kigyoShokuzaiCode.attr("maxLength", maxLength - kigyoShokuzaiCodePrefix.length);
                $("#kigyoShokuzaiCodeValidation").text("（半角" + maxLength + "文字以内）");
                asControlInputItem("#kigyoShokuzaiCode", shokuzaiRuleMaster["inputControl_KigyoShokuzaiCode"]);
                break;
        }
    }
    // 企業食材名称
    asControlInputItem("#kigyoShokuzaiName", shokuzaiRuleMaster["inputControl_KigyoShokuzaiName"]);
    // 企業食材ｶﾅ名称
    asControlInputItem("#kigyoShokuzaiKana", shokuzaiRuleMaster["inputControl_KigyoShokuzaiKana"]);
    // 規格
    asControlInputItem("#kikaku", shokuzaiRuleMaster["inputControl_Kikaku"]);
    // 大分類・中分類
    const $chubunruiCodeDefault = $("#chubunruiCodeDefault");
    asControlInputItem("#daibunruiCode", shokuzaiRuleMaster["inputControl_Daibunrui"]);
    asControlInputItem("#chubunruiCode", shokuzaiRuleMaster["inputControl_Chubunrui"]);
    if (DBShoriMode() === DB_SHORI_MODE_INSERT) {
        //確認画面から戻った時に登録ルールの初期値で上書きされないよう、初期値をセットするのは初期値未設定の時のみとする
        if (shokuzaiRuleMaster["inputControlDefaultKubun_Daibunrui"] === "2" && $("#daibunruiCodeDefault").val() === "0") {
            if (shokuzaiRuleMaster["inputControlDefaultKubun_Chubunrui"] === "2" && $chubunruiCodeDefault.val() === "0") {
                $("#chubunruiCode").empty();
                $chubunruiCodeDefault.val(shokuzaiRuleMaster["inputControlDefault_Chubunrui"]);
            }
            $("#daibunruiCode").val(shokuzaiRuleMaster["inputControlDefault_Daibunrui"]).trigger("change");
            closedLoadingWaitFlag = true;
        }
    }
    asDisplayItem(".chubunruiExistItem", otherMaster["existChubunruiMasterFlag"]);

    // その他マスタ情報による制御
    if (typeof otherMaster === "undefined") {
        otherMaster = {
            "existShiiresakiDeliveryPatternMasterFlag": "0",
            "hacchuControlFlag": "0",
            "ftpKigyoKanriShinFlg": "0"
        };
    }
    asDisplayItem(".optionalDeliveryPatternItem", otherMaster["existShiiresakiDeliveryPatternMasterFlag"]);
    asDisplayItem(".hacchuControlExistItem", otherMaster["hacchuControlFlag"] || otherMaster["ftpKigyoKanriShinFlg"]);
    if (otherMaster["useTankaNKubun"] === "1") {
        $("#tankaNHeaderTr").removeClass("display-none");
    } else {
        $("#tankaNHeaderTr").addClass("display-none");
    }
    const $needInitializeTaxRateKubun = $("#needInitializeTaxRateKubun");
    if ($needInitializeTaxRateKubun.val() === "1") {
        //消費税率区分が未設定なら、DB設定の初期値により初期化
        $("#taxRateKubun").find("option").filter("[value=" + otherMaster["taxRateKubunDefault"] + "]").prop("selected", true);
    }
    //企業セレクト変更時は、常に初期値による初期化が必要なのでフラグを立てておく（ただし、複写登録の場合のみ除外）
    if ($("#isDuplicate").val() !== "1") {
        $needInitializeTaxRateKubun.val("1");
    }
    // 承認ルート
    asDisplayItem(".useShoninRouteItem", otherMaster["useShoninRouteKubun"] === "1");

    //業者委任ﾌﾗｸﾞによる制御
    if (otherMaster["gyoshaDelegationFlag"] === "0") {
        //説明アイコンの制御
        $("#kigyoShokuzaiNameCell").find(".image-icon").removeClass("display-none");
        $(".gyoshaDelegationInfoText").each(function () {
            const xText = $(this).find(".click-information").data("baseText") + $(this).find(".click-information").data("additionalText");
            $(this).find(".click-information").data("text", xText);
        });

        if (!isUnapprovedInsert()) {
            //新規未承認でなければ業者委任項目は編集不可（[却下・新規]なども編集不可）
            $(".gyoshaDelegationItem").each(function () {
                asControlInputItem("#" + $(this).prop("id"), INPUT_TYPE_DISABLED);
            });
        }
    } else {
        $("#kigyoShokuzaiNameCell").find(".image-icon").addClass("display-none");
        $(".gyoshaDelegationInfoText").each(function () {
            const xText = $(this).find(".click-information").data("baseText");
            $(this).find(".click-information").data("text", xText);
        });
    }

    //食材自動承認区分による制御
    if (otherMaster["shokuzaiAutoShoninKubun"] !== "0") {
        asDisplayRequireItem(".autoShoninItem", true);
    }
    //店舗毎単価使用区分による制御
    if (otherMaster["perTenpoTankaKubun"] === "1") {
        $("#perTenpoTankaSettingArea").removeClass("display-none");
    } else {
        $("#perTenpoTankaSettingArea").addClass("display-none");
    }
    return closedLoadingWaitFlag;
}

/**
 * 企業情報に依存する画面項目の表示制御（参照・確認フェーズ用）
 * otherMasterの設定情報による表示制御のみ実施
 */
function asControlItemByKigyoDataForReference() {

    asDisplayItem(".chubunruiExistItem", otherMaster["existChubunruiMasterFlag"]);
    asDisplayItem(".optionalDeliveryPatternItem", otherMaster["existShiiresakiDeliveryPatternMasterFlag"]);
    asDisplayItem(".hacchuControlExistItem", otherMaster["hacchuControlFlag"] || otherMaster["ftpKigyoKanriShinFlg"]);
    asDisplayItem(".useShoninRouteItem", otherMaster["useShoninRouteKubun"] === "1");
    if (otherMaster["useTankaNKubun"] === "1") {
        $("#tankaNHeaderTr").removeClass("display-none");
    } else {
        $("#tankaNHeaderTr").addClass("display-none");
    }
    if (otherMaster["perTenpoTankaKubun"] === "1") {
        $("#perTenpoTankaSettingArea").removeClass("display-none");
    } else {
        $("#perTenpoTankaSettingArea").addClass("display-none");
    }
}

/**
 * 「商品情報管理区分」の初期制御
 */
function asInitializeItemInfoKanriKubun() {
    const shoriMode = $("#shoriMode").val();
    if (shoriMode === SHOKUZAI_MASTER_SHORI_MODE_INSERT_WITH_FDB) {
        //FDBからの新規登録時は商品情報管理区分と関連食材の変更不可
        $("input[name=itemInfoKanriKubun]").prop("disabled", true);
        $("#shokuzai_button").addClass("display-none");
    } else {
        asChangeItemInfoKanriKubun(true); // 商品情報管理区分が対象外の場合の処理
    }

}


/**
 * ふりがな自動入力
 *
 */
function asAutoKanaInput() {

    //フリガナ自動入力
    $.fn.autoKana("#shiiresakiShokuzaiName", "#shiiresakiShokuzaiKana", {
        katakana: true  //true：カタカナ、false：ひらがな（デフォルト）
    });
    $.fn.autoKana("#kigyoShokuzaiName", "#kigyoShokuzaiKana", {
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
    $("#shiiresakiShokuzaiKana, #kigyoShokuzaiKana, #kikakuKana").off("change").on("change", function () {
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
 * 関連商品情報＞関連削除ボタンの処理
 *
 * @param vNotConfirmFlag true:confirmを出さない　false:confirmを出す
 */
function afDeleteRelation(vNotConfirmFlag) {
    if (vNotConfirmFlag || confirm("関連食材の設定を破棄します。よろしいですか？")) {
        //関連商品情報をクリア
        $("#shohinInfo_shohinName").val("");
        $("#hidShohinName").val("");
        $("#hidMakerCd").val("");
        $("#hidMakerPCd").val("");
        $("#hidCoShohin").val("");
        $("#hidFDBFLG").val("");
        $("#hidITFCode").val("");
        $("input[name=relatedItemInfo]:eq(1)").prop("checked", true);
        return true;
    } else {
        //確認キャンセル時は何もしない
        return false;
    }


}

/**
 * 商品情報管理区分の変更に伴う処理
 *
 * @param vNotConfirmFlag true:confirmを出さない　false:confirmを出す
 */
function asChangeItemInfoKanriKubun(vNotConfirmFlag) {
    const itemInfoKanriKubunValue = $("input[name=itemInfoKanriKubun]:checked").val();
    const $shokuzai_button = $("#shokuzai_button");
    const $delete_relation_button = $("#delete_relation_button");
    const shoriMode = $("#shoriMode").val();
    const shoriPhase = $("#shoriPhase").val();

    switch (itemInfoKanriKubunValue) {
        case "0":
            //対象
            if (shoriMode !== SHOKUZAI_MASTER_SHORI_MODE_INSERT_WITH_FDB) {
                $shokuzai_button.removeClass("display-none");
            }
            $delete_relation_button.removeClass("display-none");
            $("input[name=relatedItemInfo]").prop("disabled", false);

            break;
        case "1":
            //対象外
            if ((shoriMode === SHOKUZAI_MASTER_SHORI_MODE_INSERT && shoriPhase === SHORI_PHASE_INPUT) ||
                $("#shohinInfo_shohinName").val() === "" || afDeleteRelation(vNotConfirmFlag)) {
                $shokuzai_button.addClass("display-none");
                $delete_relation_button.addClass("display-none");

            } else {
                //対象外にできない時はラジオボタンの変更を元に戻す
                $("#iteminfokanrikubun-" + "0").prop("checked", true);

            }
            break;
    }
}

/**
 * 諸口区分の変更に伴う処理
 *
 */
function asChangeShokuchiKubun() {
    const $shokuchiKubun = $("#shokuchiKubun");
    const $soubahinKubun = $("#soubahinKubun");
    switch ($shokuchiKubun.val()) {
        case "0":
            // 一般
            $soubahinKubun.prop("disabled", false);
            if (otherMaster["useTankaNKubun"] !== "0") {
                //N価設定可能にする
                if ($("#tankaExistFlag_2").val() === "1") {
                    $("#addTanka2button").addClass("visibility-hidden");
                    $("#deleteTanka2button").removeClass("visibility-hidden");
                } else {
                    $("#addTanka2button").removeClass("visibility-hidden");
                    $("#deleteTanka2button").addClass("visibility-hidden");
                }
                if ($("#tankaExistFlag_3").val() === "1") {
                    $("#addTanka3button").addClass("visibility-hidden");
                    $("#deleteTanka3button").removeClass("visibility-hidden");
                } else {
                    $("#addTanka3button").removeClass("visibility-hidden");
                    $("#deleteTanka3button").addClass("visibility-hidden");
                }
            }
            break;
        case "1":
            // 諸口
            if (!afCheckTankaNInput(0) || (afCheckTankaNInput(0) &&
                confirm("「諸口」を選択の場合、複数の単価を設定することはできません。表示を削除しますがよろしいですか？"))) {
                $soubahinKubun.val("0").trigger("change");
                $soubahinKubun.prop("disabled", true);

                asDisplayTankaN(2, false, false);
                asDisplayTankaN(3, false, false);
                $("#addTanka2button").addClass("visibility-hidden");
            } else {
                $shokuchiKubun.val("0");
            }
            break;
    }

    //単価の入力チェック実施
    const xTankaSelector = $("#honbuTanka, #tenpoTanka, #newHonbuTanka, #newTenpoTanka, #honbuTanka_2, #tenpoTanka_2, #newHonbuTanka_2, #newTenpoTanka_2, #honbuTanka_3, #tenpoTanka_3, #newHonbuTanka_3, #newTenpoTanka_3");
    $(xTankaSelector).each(function () {
        asValidateInput($(this), "normal");
    });
}

/**
 * 単価情報部表示の初期設定
 *
 */
function asInitializeTankaAreaView() {
    const $newTankaArea = $(".newTankaArea");
    if (isUpdate()) {
        asToggleInputModeTankaArea(false);
        // 新単価表示（業者or企業どちらかに設定があれば表示）
        if ($("#newTankaBeginDateLabel").text() !== "" || $("#newTankaBeginDate_kigyo").val() !== "9999/99/99") {
            $newTankaArea.removeClass("display-none");
        } else {
            $newTankaArea.addClass("display-none");
        }
    } else {
        asToggleInputModeTankaArea(true);
        // 新単価表示
        if ($("#newTankaBeginDateLabel").text() !== "") {
            $("#header_newTanka").addClass("display-none");
            $newTankaArea.removeClass("display-none");
        } else {
            $("#header_newTanka").removeClass("display-none");
            $newTankaArea.addClass("display-none");
            $newTankaArea.find("input[type=text]").val("");
        }
    }

    //N価情報部の表示制御
    asDisplayTankaN(2, false, $("#tankaExistFlag_2").val() === "1");
    asDisplayTankaN(3, false, $("#tankaExistFlag_3").val() === "1");
}

/**
 * 新単価の追加
 * 新規登録時の「新たな単価を設定する」ボタン押下時の処理
 */
function asShowNewTankaArea() {
    $("#header_newTanka").addClass("display-none");
    $(".newTankaArea").removeClass("display-none");
}

/**
 * 単価情報部の参照モード/入力モードを切り替える
 * @param flag　 true:inputモード false:参照モード
 */
function asToggleInputModeTankaArea(flag) {
    const $inputTankaItem = $(".tanka-input");
    const $labelTankaItem = $(".tanka-label");
    const $criteriaTankaTable = $("#criteriaTankaTable");
    if (flag) {
        // inputモード
        $inputTankaItem.removeClass("display-none");
        $labelTankaItem.addClass("display-none");
        $criteriaTankaTable.find(".form-input-validation").removeClass("display-none");
    } else {
        // 参照モード
        $inputTankaItem.addClass("display-none");
        $labelTankaItem.removeClass("display-none");
        $criteriaTankaTable.find(".form-input-validation").addClass("display-none");
    }
}

/**
 * N価情報エリアが表示/非表示かを確認する
 * @param N 2価、3価（空のときは両方のどちらかが表示ならtrue）
 */
function afCheckTankaNInput(N) {
    const $target2 = $(".tankaNArea_2");
    const $target3 = $(".tankaNArea_3");
    let flag;
    switch (N) {
        case 2:
            flag = !$target2.hasClass("display-none");
            break;
        case 3:
            flag = !$target3.hasClass("display-none");
            break;
        default:
            flag = (!$target2.hasClass("display-none") || !$target3.hasClass("display-none"));
    }
    return flag;
}

/**
 * N価情報エリアを表示する/非表示にする
 * @param N 2価、3価
 * @param layerFlag　 true:レイヤーを対象にする
 * @param flag　 true:表示 false:非表示
 */
function asDisplayTankaN(N, layerFlag, flag) {
    let target;
    const xPhase = $("#shoriPhase").val();
    const tankaExistFlag2 = ($("#tankaExistFlag_2").val() === "1");
    const tankaExistFlag3 = ($("#tankaExistFlag_3").val() === "1");

    const shokuchiKubun = $("#shokuchiKubun").val();
    if (layerFlag) {
        target = ".layerTankaNArea_" + String(N);
    } else {
        target = ".tankaNArea_" + String(N);
    }
    if (flag) {
        //表示
        $(target).removeClass("display-none");
        $(target).find("input, textarea, select").prop("disabled", false);
        $("#addTanka" + String(N) + "button").addClass("visibility-hidden");
        $("#deleteTanka" + String(N) + "button").removeClass("visibility-hidden");
        $("#tankaExistFlag_" + String(N)).val(1);
    } else {
        //非表示
        $("#honbuTanka_" + String(N)).val("");
        $("#tenpoTanka_" + String(N)).val("");
        $("#tenpoTankaKubun_" + String(N)).val("2");
        $("#tenpoTankaLabel_" + String(N)).text("");
        $("#newHonbuTanka_" + String(N)).val("");
        $("#newTenpoTanka_" + String(N)).val("");
        $("#newTenpoTankaKubun_" + String(N)).val("2");
        $("#newTenpoTankaLabel_" + String(N)).text("");
        $("#hacchuTani_" + String(N)).val("-1");
        $("#hacchuTaniName_" + String(N)).val("");
        $("#hacchuIrisu_" + String(N)).val("1.000");
        $("#memo_" + String(N)).val("");
        $(target).find(".tanka-label").text("");
        $(target).find(".validate-alert").remove();
        $(target).find("input, textarea, select").prop("disabled", true);
        if (xPhase === SHORI_PHASE_INPUT && !layerFlag) {
            //入力フェーズの通常部は1価3価のみの場合も2価エリアを表示したままにする
            if (N === 2) {
                //２価削除時(３価存在時は表示したままとする）
                if (!tankaExistFlag3) {
                    $(target).addClass("display-none");
                }
            }
            if (N === 3) {
                //３価削除時(２価が非活性で表示されてたら一緒に非表示にする）
                if (!tankaExistFlag2) {
                    $(".tankaNArea_2").addClass("display-none");
                }
                $(target).addClass("display-none");
            }
        } else {
            //参照・確認フェーズ or 単価レイヤの場合は存在しなければ非表示
            $(target).addClass("display-none");
        }
        if (shokuchiKubun === "0") {
            //諸口区分が「一般」の場合のみN価設定可能
            $("#addTanka" + String(N) + "button").removeClass("visibility-hidden");
        }
        $("#deleteTanka" + String(N) + "button").addClass("visibility-hidden");
        $("#tankaExistFlag_" + String(N)).val(0);
    }

    //入力チェックの有効化無効化切替
    asToggleValidateThroughClassTankaN(N, layerFlag, flag);

    // 単価列の数を数えて、colSpanを変更する
    let colSpanMax;
    if (isUpdate()) {
        colSpanMax = 6;
    } else {
        colSpanMax = 3;
    }
    const colSpan = colSpanMax - $("#tankaRowCountTr").find("td.display-none").length + 1;

    $("#tankaSettingHeader").attr("colSpan", colSpan, target);
    $("#newTankaSettingHeader").attr("colSpan", colSpan, target);
    $("#tankaOtherInfo").attr("colSpan", colSpan, target);
    $("#setNewTankaCell").attr("colSpan", colSpan - 1, target);
}

/**
 * N価エリアの入力チェックの有効化/無効化の切替（入力状態でないN価などをスルーするため）
 * @param N 2価、3価
 * @param layerFlag　 true:レイヤーを対象にする
 * @param flag　 true:有効化 false:無効化
 */
function asToggleValidateThroughClassTankaN(N, layerFlag, flag) {

    let targetId;
    if (layerFlag) {
        targetId = "#layerNewHonbuTanka_" + String(N) + " , #layerNewTenpoTanka_" + String(N) + ", #layerNewTenpoTankaKubun_" + String(N);
    } else {
        targetId = "#honbuTanka_" + String(N) + " , #tenpoTanka_" + String(N) + ", #tenpoTankaKubun_" + String(N) + ", #newHonbuTanka_" + String(N) + ", #newTenpoTanka_" + String(N) + ", #newTenpoTankaKubun_" + String(N) + ", #hacchuTani_" + String(N) + ", #hacchuIrisu_" + String(N);
    }

    const $target = $(targetId);

    if (flag) {
        //有効化
        $target.removeClass("validate-through");
    } else {
        //無効化
        $target.addClass("validate-through");
    }

}

/**
 * 曜日の表示（初期表示用）
 *
 */
function asSetWeekNameAll() {
    handlingDateStart.setWeekName();
    handlingDateEnd.setWeekName();
    newTankaBeginDate.setWeekName();
    newTaxKubunBeginDate.setWeekName();
}

/**
 * 店舗単価の計算（初期表示用）
 *
 */
function asCalcTenpoTankaAll() {
    asCalcTenpoTanka($("#honbuTanka"), $("#tenpoTanka"), $("#tenpoTankaKubun"), $("#tenpoTankaLabel"));
    asCalcTenpoTanka($("#honbuTanka_kigyo"), $("#tenpoTanka_kigyo"), $("#tenpoTankaKubun_kigyo"), $("#tenpoTankaLabel_kigyo"));
    asCalcTenpoTanka($("#honbuTanka_2"), $("#tenpoTanka_2"), $("#tenpoTankaKubun_2"), $("#tenpoTankaLabel_2"));
    asCalcTenpoTanka($("#honbuTanka_2_kigyo"), $("#tenpoTanka_2_kigyo"), $("#tenpoTankaKubun_2_kigyo"), $("#tenpoTankaLabel_2_kigyo"));
    asCalcTenpoTanka($("#honbuTanka_3"), $("#tenpoTanka_3"), $("#tenpoTankaKubun_3"), $("#tenpoTankaLabel_3"));
    asCalcTenpoTanka($("#honbuTanka_3_kigyo"), $("#tenpoTanka_3_kigyo"), $("#tenpoTankaKubun_3_kigyo"), $("#tenpoTankaLabel_3_kigyo"));
    asCalcTenpoTanka($("#newHonbuTanka"), $("#newTenpoTanka"), $("#newTenpoTankaKubun"), $("#newTenpoTankaLabel"));
    asCalcTenpoTanka($("#newHonbuTanka_kigyo"), $("#newTenpoTanka_kigyo"), $("#newTenpoTankaKubun_kigyo"), $("#newTenpoTankaLabel_kigyo"));
    asCalcTenpoTanka($("#newHonbuTanka_2"), $("#newTenpoTanka_2"), $("#newTenpoTankaKubun_2"), $("#newTenpoTankaLabel_2"));
    asCalcTenpoTanka($("#newHonbuTanka_2_kigyo"), $("#newTenpoTanka_2_kigyo"), $("#newTenpoTankaKubun_2_kigyo"), $("#newTenpoTankaLabel_2_kigyo"));
    asCalcTenpoTanka($("#newHonbuTanka_3"), $("#newTenpoTanka_3"), $("#newTenpoTankaKubun_3"), $("#newTenpoTankaLabel_3"));
    asCalcTenpoTanka($("#newHonbuTanka_3_kigyo"), $("#newTenpoTanka_3_kigyo"), $("#newTenpoTankaKubun_3_kigyo"), $("#newTenpoTankaLabel_3_kigyo"));
}

/**
 * 店舗単価の計算
 *
 *     @param vObjHonbuTanka 本部単価のObject
 *      @param vObjTenpoTanka 店舗単価のObject
 *      @param vObjTankaKubun 単価適用区分のObject
 *      @param vObjTankaLabel 店舗単価ラベルのObject
 *
 */
function asCalcTenpoTanka(vObjHonbuTanka, vObjTenpoTanka, vObjTankaKubun, vObjTankaLabel) {
    let honbuTanka;
    let tenpoTanka;
    let kubun;
    let price = 0;

    honbuTanka = vObjHonbuTanka.val() - 0;
    tenpoTanka = vObjTenpoTanka.val() - 0;
    kubun = vObjTankaKubun.val() - 0;

    switch (kubun) {
        case 0:
            // UP率
            price = honbuTanka * (100 + tenpoTanka) / 100;
            break;
        case 1:
            // UP額
            price = honbuTanka + tenpoTanka;
            break;
        case 2:
            // 固定金額
            price = tenpoTanka;
            break;
    }
    if (isNaN(price)) {
        price = 0;
    }
    vObjTankaLabel.text("(" + aspit.numberFormat(price, 2) + ")");
}

/**
 * 本部単価⇒店舗単価の反映
 *
 *     @param vObjHonbuTanka 本部単価のObject
 *      @param vObjTenpoTanka 店舗単価のObject
 *      @param vObjTankaKubun 単価適用区分のObject
 *
 */
function asOverWriteTenpoTanka(vObjHonbuTanka, vObjTenpoTanka, vObjTankaKubun) {

    if (otherMaster["tenpoTankaAutoReflectionKubun"] === "1") {
        //店舗単価強制自動反映区分=1（強制自動反映する）の場合は「店舗単価：本部単価の入力値、店舗単価適用区分：「固定金額」にする」
        vObjTenpoTanka.val(vObjHonbuTanka.val());
        vObjTankaKubun.val("2");
        //店舗単価ラベルの再計算と桁数表示の調整
        vObjTankaKubun.trigger("change");
    } else {
        if (vObjTankaKubun.val() === "2" && (vObjTenpoTanka.val() === "" || vObjTenpoTanka.val() - 0 === 0)) {
            //店舗単価適用区分が「固定金額」で店舗単価が未入力（もしくは0）の場合に本部単価の値を反映する
            vObjTenpoTanka.val(vObjHonbuTanka.val());
            //店舗単価ラベルの再計算
            vObjTenpoTanka.trigger("change");
        }
    }
}

/**
 * 「新たな消費税区分を設定する」ボタン押下時の処理
 */
function asSetNewTaxKubun() {
    $(".tr_newTaxKubunItem ").removeClass("display-none");
    $("#tr_newTaxKubunHeader").addClass("display-none");
}

/**
 * 「新たな消費税区分を設定する」の初期化処理
 */
function asInitializeNewTaxKubun() {
    $(".tr_newTaxKubunItem ").addClass("display-none");
    $("#tr_newTaxKubunHeader").removeClass("display-none");
}

/**
 * 項目の入力制御処理（汎用）。
 *
 * @param elementName 項目指定
 * @param vType 1:入力不可、2:入力必須、3:入力任意
 */
function asControlInputItem(elementName, vType) {
    let label = "";
    switch (vType) {
        case INPUT_TYPE_DISABLED:
            // 入力不可
            asDisplayRequireItem(elementName + "_tr", false);
            if (isUpdate()) {
                if ($(elementName).prop("tagName") === "SELECT") {
                    const nameObjId = elementName.replace("Code", "Name");
                    label = $(nameObjId).val();
                } else {
                    label = $(elementName).val();
                }
            } else {
                //新規登録時は企業変更可能なので、入力済みの情報があれば消す（labelには何もセットしない）
                //セレクト要素（大分類・中分類）は企業リスト変更時の初期化に任せる
                if ($(elementName).prop("tagName") === "INPUT") {
                    $(elementName).val("");
                }
            }
            $(elementName).parents("td").find(".value-label").text(label).removeClass("display-none");
            $(elementName).parents("td").find(".form-input-validation").addClass("display-none");
            $(elementName).parents("td").find(".form-input-information").addClass("display-none");
            $(elementName).parents("td").find(".click-information").addClass("display-none");
            if ($(elementName).prop("tagName") === "SELECT") {
                //セレクト要素の場合は検索レイヤも利用不可にする
                asToggleSearchLayerActiveMode(elementName, false);
            }
            $(elementName).addClass("display-none");
            break;
        case INPUT_TYPE_REQUIRED:
            // 入力必須
            asDisplayRequireItem(elementName + "_tr", true);
            $(elementName).parents("td").find(".value-label").addClass("display-none");
            $(elementName).parents("td").find(".form-input-validation").removeClass("display-none");
            $(elementName).parents("td").find(".form-input-information").removeClass("display-none");
            $(elementName).parents("td").find(".click-information").removeClass("display-none");
            if ($(elementName).prop("tagName") === "SELECT") {
                //セレクト要素の場合は検索レイヤも利用可能にする
                asToggleSearchLayerActiveMode(elementName, true);
            }
            $(elementName).removeClass("display-none");
            break;
        case INPUT_TYPE_OPTIONAL:
            // 入力任意
            asDisplayRequireItem(elementName + "_tr", false);
            $(elementName).parents("td").find(".value-label").addClass("display-none");
            $(elementName).parents("td").find(".form-input-validation").removeClass("display-none");
            $(elementName).parents("td").find(".form-input-information").removeClass("display-none");
            $(elementName).parents("td").find(".click-information").removeClass("display-none");
            if ($(elementName).prop("tagName") === "SELECT") {
                //セレクト要素の場合は検索レイヤも利用可能にする
                asToggleSearchLayerActiveMode(elementName, true);
            }
            $(elementName).removeClass("display-none");
            break;
    }
}

/**
 * 検索レイヤの利用可能・不可切替処理
 *
 * @param elementName 項目指定（"daibunruiCode" or "chubunruiCode"のみを想定）
 * @param vFlg true:利用可能にする、false:利用不可にする
 */
function asToggleSearchLayerActiveMode(elementName, vFlg) {

    let $enableTd = "";
    let $disableTd = "";

    switch (elementName) {
        case "#daibunruiCode":
            $enableTd = $("#idDaibunruiSearch");
            $disableTd = $("#idDaibunruiSearchDisabled");
            break;
        case "#chubunruiCode":
            $enableTd = $("#idChubunruiSearch");
            $disableTd = $("#idChubunruiSearchDisabled");
            break;
        default:
            //想定外の要素が来た場合は何もしない
            return;
    }

    if (vFlg) {
        //利用可能にする
        $enableTd.removeClass("display-none");
        $disableTd.addClass("display-none");
    } else {
        //利用不可にする
        $enableTd.addClass("display-none");
        $disableTd.removeClass("display-none");
    }
}

/**
 * 項目の表示切替処理（汎用）。
 * 参照・確認モード時は列の非表示のみ実施
 * @param elementName 項目指定
 * @param vFlg true:表示する、false:非表示にする（規定値true）
 */
function asDisplayItem(elementName, vFlg) {
    const $Obj = $(elementName);
    const xPhase = $("#shoriPhase").val();
    if (vFlg) {
        if (xPhase === SHORI_PHASE_INPUT) {
            $Obj.find("input").prop("disabled", false);
            $Obj.find("select").prop("disabled", false);
        }
        $Obj.removeClass("display-none");
    } else {
        if (xPhase === SHORI_PHASE_INPUT) {
            $Obj.find("input").prop("disabled", true);
            $Obj.find("select").prop("disabled", true);
        }
        $Obj.addClass("display-none");
    }
}

/**
 * 項目を必須入力にする。
 *
 * @param elementName_tr 項目指定
 * @param vFlg true:表示する、false:非表示にする
 */
function asDisplayRequireItem(elementName_tr, vFlg) {
    const $Obj = $(elementName_tr);
    if (vFlg) {
        $Obj.find("cell-criteria-field").find("input").addClass("required-item");
        $Obj.find("cell-criteria-field").find("select").addClass("required-item");
        $Obj.find("td").find(".required-icon").removeClass("display-none");
    } else {
        $Obj.find("cell-criteria-field").find("input").removeClass("required-item");
        $Obj.find("cell-criteria-field").find("select").removeClass("required-item");
        $Obj.find("td").find(".required-icon").addClass("display-none");
    }
}


/**
 * 入力値の検証
 * 再帰呼び出しは全単価項目のチェック用
 *
 * @param vObj {Object} 検証対象
 * @param vEventType {string} "normal":各changeイベント、"recall":再帰呼び出し、"next":次のフェーズへの遷移前
 */
function asValidateInput(vObj, vEventType) {

    if (vObj.prop("type") === "hidden" || vObj.is(":disabled")) {
        //hidden値と非活性の要素はチェック対象外
        if (vObj.is(":disabled")) {
            //入力項目が非活性の場合はチェックＯＫ
            vObj.parent().find(".validate-alert").remove();
        }
        return;
    }

    const xType = vObj.data("validate");
    const xId = vObj.prop("id");
    let xValue = vObj.val();
    let xHtml = "";
    const addMessage = function (vMessage) {
        if (vMessage === "") {
            return;
        }
        xHtml += "<div class=\"validate-alert\">" + vMessage + "</div>";
    };
    //再帰呼び出し時は単価の個別チェックのみ
    if (vEventType !== "recall") {
        let xThisYear = "";
        let xThisMonth = "";
        let xThisDay = "";
        if (xType === "date") {
            xThisYear = $("#" + xId.slice(0, -2) + "_Y").val();
            xThisMonth = $("#" + xId.slice(0, -2) + "_M").val();
            xThisDay = $("#" + xId.slice(0, -2) + "_D").val();
        }

        //必須チェック（必須アイコンがあればチェック実施）
        if (vObj.parents("td").prev("td").find("img.required-icon:not(.display-none)").length > 0 ||
            ["honbuTanka_2", "honbuTanka_3", "tenpoTanka_2", "tenpoTanka_3"
                , "hacchuTani_2", "hacchuTani_3", "hacchuIrisu_2", "hacchuIrisu_3"
                , "layerNewHonbuTanka_2", "layerNewHonbuTanka_3", "layerNewTenpoTanka_2", "layerNewTenpoTanka_3"].indexOf(vObj.prop("id")) !== -1) {
            //validate-throughクラスを持っている要素は対象外とする
            if (!vObj.hasClass("validate-through")) {
                switch (vObj.prop("tagName")) {
                    case "INPUT":
                        if (!aspit.notEmpty(xValue)) {
                            addMessage("入力してください。");
                        }
                        break;
                    case "SELECT":
                        if (xId.indexOf("TankaKubun") !== -1) {
                            //単価適用区分は未選択が無いのでチェック不要
                        } else if (xId === "chubunruiCode") {
                            //中分類CDは、選択肢が「無し」のみの場合チェック不要
                            if (vObj.find("option").length > 1 && xValue === "0") {
                                addMessage("選択してください。");
                            }
                        } else if (xId.indexOf("Tani") !== -1) {
                            //単位の未選択値は -1
                            if (xValue === "-1") {
                                addMessage("選択してください。");
                            }
                        } else {
                            if (xValue === "0") {
                                addMessage("選択してください。");
                            }
                        }
                        break;
                }
            }
        }

        //入力タイプ別チェック（英数字、数値、など）
        switch (xType) {
            case "positiveNumeric":
                //スペースの除去
                xValue = aspit.trim(xValue);
                //カンマの除去
                xValue = aspit.removeComma(xValue);
                vObj.val(xValue);
                if (!aspit.isValidNumeric(xValue)) {
                    addMessage("正しい数値を入力してください。");
                }
                if (xValue < 0) {
                    // 以下の配列に指定したidは正数チェックをスルーする
                    if ($.inArray(xId, ["hacchuIrisu", "hacchuIrisu_2", "hacchuIrisu_3"]) === -1) {
                        addMessage("正数を入力してください。");
                    }
                }
                break;
            case "stringCode":
                if (!aspit.isValidStringCode(xValue)) {
                    addMessage("不正な文字が使用されています。");
                }
                break;
            case "hankaku":
                if (!aspit.isValidHankaku(xValue)) {
                    addMessage("半角で入力してください。※全角英数字、全角スペースとなっていないかご確認ください。");
                }
                break;
            case "date":
                if (!aspit.isValidDate(xThisYear, xThisMonth, xThisDay)) {
                    addMessage("日付の設定が誤っています。");
                }
                if (!(xThisYear >= 1900 && xThisYear <= 2999) && xThisYear !== "") {
                    addMessage("1900～2999を入力してください。");
                }
                break;
            case "JANCode":
                if (!aspit.isValidNumericCode(xValue)) {
                    addMessage("不正な文字が使用されています。");
                }
                break;
        }
    }

    /**
     * 指定されたテキスト要素の桁数判定を行う。
     *
     * @param {object} $target    : 判定対象のテキスト要素。
     * @param {number} intDigit   : 整数部桁数。
     * @param {number} [decDigit] : 小数部桁数。
     * @returns {string} エラーメッセージ
     */
    const xFunctionValidateNumeric = function ($target, intDigit, decDigit) {
        let value = $target.val();
        if (value === "" || !aspit.isValidNumeric(value)) {
            //不正な入力値はスルー
            return "";
        } else {
            value = "" + (value - 0);
        }
        const numericData = aspit.getNumericData(value);
        if (typeof intDigit === "number" && isFinite(intDigit)) {
            if (numericData["intDigit"] > intDigit) {
                //整数部桁数オーバー
                aspit.setFocus($target);
                return getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_DIGIT, "", intDigit).slice(1);
            }
        }
        decDigit = (typeof decDigit === "number" && isFinite(decDigit)) ? decDigit : 0;
        if (numericData["decDigit"] > decDigit) {
            //小数部桁数オーバー
            aspit.setFocus($target);
            if (decDigit === 0) {
                return getAspitMessage(CODE_VALIDATE_ILLEGAL_DECIMAL, "").slice(1);
            } else {
                return getAspitMessage(CODE_VALIDATE_OUT_OF_DEC_DIGIT, "", decDigit).slice(1);
            }
        } else {
            for (let idx = numericData["decDigit"]; idx < decDigit; idx++) {
                if (("" + numericData["value"]).indexOf(".") === -1) {
                    numericData["value"] += ".0";
                } else {
                    numericData["value"] += "0";
                }
            }
        }
        //小数以下はゼロ埋めする
        $target.val(numericData["value"]);
        return "";
    };

    if (vObj.is("input") && vEventType !== "recall") {
        //桁数チェック
        const $inputValidation = vObj.parents("td").find(".form-input-validation");
        if ($inputValidation.length) {
            switch (aspit.trim($inputValidation.text())) {
                case "（整数7桁、小数2桁以内）":
                    addMessage(xFunctionValidateNumeric(vObj, 7, 2));
                    break;
                case "（整数6桁、小数3桁以内）":
                    addMessage(xFunctionValidateNumeric(vObj, 6, 3));
                    break;
                case "（整数3桁、小数2桁以内）":
                    addMessage(xFunctionValidateNumeric(vObj, 3, 2));
                    break;
                case "（整数2桁、小数1桁以内）":
                    addMessage(xFunctionValidateNumeric(vObj, 2, 1));
            }
        }
    }

    //項目個別チェック
    const $shokuchiKubun = $("#shokuchiKubun");
    let xSelector = "";
    const honbuTanka = $("#honbuTanka").val();
    const honbuTanka2 = $("#honbuTanka_2").val();
    const honbuTanka3 = $("#honbuTanka_3").val();
    const tenpoTanka = $("#tenpoTanka").val();
    const tenpoTanka2 = $("#tenpoTanka_2").val();
    const tenpoTanka3 = $("#tenpoTanka_3").val();
    const newHonbuTanka = $("#newHonbuTanka").val();
    const newHonbuTanka2 = $("#newHonbuTanka_2").val();
    const newHonbuTanka3 = $("#newHonbuTanka_3").val();
    const newTenpoTanka = $("#newTenpoTanka").val();
    const newTenpoTanka2 = $("#newTenpoTanka_2").val();
    const newTenpoTanka3 = $("#newTenpoTanka_3").val();
    const layerNewHonbuTanka = $("#layerNewHonbuTanka").val();
    const layerNewHonbuTanka2 = $("#layerNewHonbuTanka_2").val();
    const layerNewHonbuTanka3 = $("#layerNewHonbuTanka_3").val();
    const layerNewTenpoTanka = $("#layerNewTenpoTanka").val();
    const layerNewTenpoTanka2 = $("#layerNewTenpoTanka_2").val();
    const layerNewTenpoTanka3 = $("#layerNewTenpoTanka_3").val();
    //新開始日チェック用
    let alertDeleteFlag = false;
    /**
     * 新単価開始日必須チェック
     *
     * @param {string} vPrefix 日付入力要素のプレフィックス
     */
    const xFunctionValidateNewTankaBeginDate = function (vPrefix) {
        //既にエラーがあれば処理不要
        if (xHtml === "") {
            let xIsSettingNewTanka;
            const $newTankaBeginDate_Y = $("#" + vPrefix + "_Y");
            if (vPrefix.indexOf("layer") !== -1) {
                //単価設定レイヤ
                xIsSettingNewTanka = ((layerNewHonbuTanka - 0) > 0 || (layerNewHonbuTanka2 - 0) > 0 || (layerNewHonbuTanka3 - 0) > 0 ||
                    (layerNewTenpoTanka - 0) > 0 || (layerNewTenpoTanka2 - 0) > 0 || (layerNewTenpoTanka3 - 0) > 0);
            } else {
                //新単価
                xIsSettingNewTanka = ((newHonbuTanka - 0) > 0 || (newHonbuTanka2 - 0) > 0 || (newHonbuTanka3 - 0) > 0 ||
                    (newTenpoTanka - 0) > 0 || (newTenpoTanka2 - 0) > 0 || (newTenpoTanka3 - 0) > 0);
            }
            if (xIsSettingNewTanka) {
                //新単価に入力がある場合のみ
                if ($newTankaBeginDate_Y.val() === "" && $("#" + vPrefix + "_M").val() === "" && $("#" + vPrefix + "_D").val() === "") {
                    $newTankaBeginDate_Y.parents("td").find(".validate-alert").remove();
                    $newTankaBeginDate_Y.parents("td").append("<div class=\"validate-alert\">入力してください。</div>");
                    alertDeleteFlag = true;
                }
            } else {
                //入力が無ければエラー無し
                $newTankaBeginDate_Y.parents("td").find(".validate-alert").remove();
            }
        }
    };

    switch (xId) {
        case "kigyoShokuzaiCode":
            //入力値があれば登録ルールに基づいた入力チェック
            if (!vObj.hasClass("validate-through") && xValue !== "") {
                const maxLengthKigyoShokuzai = (shokuzaiRuleMaster["kigyoShokuzaiCodeDigitKubun"] === "2" ? shokuzaiRuleMaster["kigyoShokuzaiCodeDigit"] : "13") - 0;
                if (!aspit.isValidMaxLength(xValue, maxLengthKigyoShokuzai - shokuzaiRuleMaster["kigyoShokuzaiCodePrefix"].length)) {
                    addMessage("食材登録ルール設定の桁数" + maxLengthKigyoShokuzai + "桁以上の値が入力されています。（※頭文字込み）" + maxLengthKigyoShokuzai + "桁以内で設定してください。");
                } else if (shokuzaiRuleMaster["useCodeRangeKubun"] === "2") {
                    //企業食材CDのゼロ埋めと範囲チェック
                    vObj.val(("0000000000000" + xValue).slice(-1 * shokuzaiRuleMaster["shokuzaiCodeSuffixLength"]));
                    if (shokuzaiRuleMaster["useCodeRangeFrom"] !== "" && shokuzaiRuleMaster["useCodeRangeTo"] !== "" && !(vObj.val() >= shokuzaiRuleMaster["useCodeRangeFrom"] && vObj.val() <= shokuzaiRuleMaster["useCodeRangeTo"])) {
                        addMessage("食材登録ルール設定の使用コード範囲外のコードが入力されています。");
                    }
                }
            }
            break;
        case "kigyoShokuzaiName":
        case "shiiresakiShokuzaiName":
            if (!aspit.isValidMaxLength(xValue, 50)) {
                addMessage("全角25文字以内で入力してください。");
            }
            if (xValue.indexOf(",") !== -1) {
                addMessage("半角カンマは使用できません。");
            }
            break;
        case "kigyoShokuzaiKana":
        case "shiiresakiShokuzaiKana":
            if (!aspit.isValidMaxLength(xValue, 30)) {
                addMessage("半角ｶﾅ30文字以内で入力してください。");
            }
            if (xValue.indexOf(",") !== -1) {
                addMessage("半角カンマは使用できません。");
            }
            break;
        case "handlingDateStart_Y":
        case "handlingDateStart_M":
        case "handlingDateStart_D":
        case "handlingDateEnd_Y":
        case "handlingDateEnd_M":
        case "handlingDateEnd_D":
            //新単価開始日との相関チェック
            if (xId.indexOf("DateStart") !== -1) {
                $("#newTankaBeginDate_Y").trigger("change");
            }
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
            if (xValue.indexOf(",") !== -1) {
                addMessage("半角カンマは使用できません。");
            }
            break;
        case "deliveryPatternCode":
            if ($("#optionalDeliveryPatternCodeList").val().split(",").indexOf($("#deliveryPatternCode").val()) !== -1) {
                addMessage("選択の配送パターンは、追加配送パターンとして設定済みです。");
            }
            break;
        case "honbuTanka":
        case "honbuTanka_2":
        case "honbuTanka_3":
        case "tenpoTanka":
        case "tenpoTanka_2":
        case "tenpoTanka_3":
        case "newHonbuTanka":
        case "newHonbuTanka_2":
        case "newHonbuTanka_3":
        case "newTenpoTanka":
        case "newTenpoTanka_2":
        case "newTenpoTanka_3":
        case "layerNewHonbuTanka":
        case "layerNewHonbuTanka_2":
        case "layerNewHonbuTanka_3":
        case "layerNewTenpoTanka":
        case "layerNewTenpoTanka_2":
        case "layerNewTenpoTanka_3":
            if (vEventType !== "recall") {
                //通常のチェック処理
                if (xId.indexOf("new") !== -1 || xId.indexOf("layerNew") !== -1) {
                    //新単価開始日のチェック
                    let xBeginDateId = "newTankaBeginDate";
                    if (vObj.prop("id").indexOf("layer") !== -1) {
                        xBeginDateId = "layerNewTankaBeginDate";
                    }
                    xFunctionValidateNewTankaBeginDate(xBeginDateId);

                    if (aspit.getDateByPrefix(xBeginDateId) !== "") {
                        //新単価 かつ 新単価開始日の設定有り の場合のみ、単価入力必須
                        if (xHtml === "" && xValue === "" && !vObj.hasClass("validate-through")) {
                            addMessage("入力してください。");
                        }
                    }
                }
                //諸口区分チェック
                if (xValue !== "") {
                    if ($shokuchiKubun.val() === "1" && (xValue - 0) !== 0) {
                        addMessage("諸口の場合、単価は0を設定してください。");
                    }
                }
            } else {
                //他の単価項目入力に伴う入力チェックの場合、上記チェックはスルーして現在発生中のエラーを取得する
                vObj.parent().find(".validate-alert").each(function () {
                    const xMessage = $(this).text();
                    //ゼロチェックエラーはこの後実施するのでスルー
                    if (xMessage.indexOf("その他の単価項目は０以外設定できません。") === -1) {
                        addMessage(xMessage);
                    }
                });
            }
            //ゼロチェックエラーは再帰呼び出し時か、次のフェーズ遷移時のみ実施
            if (vEventType !== "normal") {
                const tenpoTankaKubun = $("#tenpoTankaKubun").val();
                const tenpoTankaKubun2 = $("#tenpoTankaKubun_2").val();
                const tenpoTankaKubun3 = $("#tenpoTankaKubun_3").val();
                const newTenpoTankaKubun = $("#newTenpoTankaKubun").val();
                const newTenpoTankaKubun2 = $("#newTenpoTankaKubun_2").val();
                const newTenpoTankaKubun3 = $("#newTenpoTankaKubun_3").val();
                const layerNewTenpoTankaKubun = $("#layerNewTenpoTankaKubun").val();
                const layerNewTenpoTankaKubun2 = $("#layerNewTenpoTankaKubun_2").val();
                const layerNewTenpoTankaKubun3 = $("#layerNewTenpoTankaKubun_3").val();
                const isSetting2 = $("#tankaExistFlag_2").val() === "1";
                const isSetting3 = $("#tankaExistFlag_3").val() === "1";
                const isNewTankaSetting = aspit.getDateByPrefix("newTankaBeginDate") !== "";
                let xMessage = "単価の設定でいずれかの単価を０設定した場合、その他の単価項目は０以外設定できません。";
                switch (vObj.prop("id")) {
                    case "honbuTanka":
                    case "honbuTanka_2":
                    case "honbuTanka_3":
                        xMessage += "※旧単価情報";
                        if (xValue !== "0.00" && xValue !== "" && (honbuTanka === "0.00" || (isSetting2 && honbuTanka2 === "0.00") || (isSetting3 && honbuTanka3 === "0.00"))) {
                            addMessage(xMessage);
                        }
                        break;
                    case "tenpoTanka":
                    case "tenpoTanka_2":
                    case "tenpoTanka_3":
                        xMessage += "※旧単価情報";
                        if (xValue !== "0.00" && xValue !== "" &&
                            ((tenpoTanka === "0.00" && tenpoTankaKubun === "2") || (isSetting2 && tenpoTanka2 === "0.00" && tenpoTankaKubun2 === "2") || (isSetting3 && tenpoTanka3 === "0.00" && tenpoTankaKubun3 === "2"))) {
                            addMessage(xMessage);
                        }
                        break;
                    case "newHonbuTanka":
                    case "newHonbuTanka_2":
                    case "newHonbuTanka_3":
                        xMessage += "※新単価情報";
                        if (isNewTankaSetting && xValue !== "0.00" && xValue !== "" && (newHonbuTanka === "0.00" || (isSetting2 && newHonbuTanka2 === "0.00") || (isSetting3 && newHonbuTanka3 === "0.00"))) {
                            addMessage(xMessage);
                        }
                        break;
                    case "newTenpoTanka":
                    case "newTenpoTanka_2":
                    case "newTenpoTanka_3":
                        xMessage += "※新単価情報";
                        if (isNewTankaSetting && xValue !== "0.00" && xValue !== "" &&
                            ((newTenpoTanka === "0.00" && newTenpoTankaKubun === "2") || (isSetting2 && newTenpoTanka2 === "0.00" && newTenpoTankaKubun2 === "2") || (isSetting3 && newTenpoTanka3 === "0.00" && newTenpoTankaKubun3 === "2"))) {
                            addMessage(xMessage);

                        }
                        break;
                    case "layerNewHonbuTanka":
                    case "layerNewHonbuTanka_2":
                    case "layerNewHonbuTanka_3":
                        xMessage += "※新単価情報";
                        if (isNewTankaSetting && xValue !== "0.00" && xValue !== "" && (layerNewHonbuTanka === "0.00" || (isSetting2 && layerNewHonbuTanka2 === "0.00") || (isSetting3 && layerNewHonbuTanka3 === "0.00"))) {
                            addMessage(xMessage);
                        }
                        break;
                    case "layerNewTenpoTanka":
                    case "layerNewTenpoTanka_2":
                    case "layerNewTenpoTanka_3":
                        xMessage += "※新単価情報";
                        if (isNewTankaSetting && xValue !== "0.00" && xValue !== "" &&
                            ((layerNewTenpoTanka === "0.00" && layerNewTenpoTankaKubun === "2") || (isSetting2 && layerNewTenpoTanka2 === "0.00" && layerNewTenpoTankaKubun2 === "2") || (isSetting3 && layerNewTenpoTanka3 === "0.00" && layerNewTenpoTankaKubun3 === "2"))) {
                            addMessage(xMessage);
                        }
                        break;
                }
                if (xHtml === "") {
                    //ゼロチェックOK
                    vObj.parents("td").find(".validate-alert").each(function () {
                        if ($(this).text() === xMessage) {
                            $(this).remove();
                        }
                    });
                    return;
                }
            } else {
                //エラー内容の書き出し
                if (vObj.parents("td").find(".validate-alert").html()) {
                    vObj.parents("td").find(".validate-alert").remove();
                }
                vObj.parents("td").append(xHtml);
                //相関チェックが必要な単価項目について再帰呼び出しでチェック実施
                if (vObj.prop("id").indexOf("layer") !== -1) {
                    xSelector = "#layerNewHonbuTanka, #layerNewHonbuTanka_2, #layerNewHonbuTanka_3, ";
                    xSelector += "#layerNewTenpoTanka, #layerNewTenpoTanka_2, #layerNewTenpoTanka_3";
                } else {
                    if (vObj.prop("id").indexOf("new") !== -1) {
                        xSelector = "#newHonbuTanka, #newHonbuTanka_2, #newHonbuTanka_3, #newTenpoTanka, #newTenpoTanka_2, #newTenpoTanka_3";
                    } else {
                        xSelector = "#honbuTanka, #honbuTanka_2, #honbuTanka_3, #tenpoTanka, #tenpoTanka_2, #tenpoTanka_3";
                    }
                }
                $(xSelector).filter(":visible").each(function () {
                    asValidateInput($(this), "recall");
                });
                return;
            }
            break;
        case "tenpoTankaKubun":
        case "tenpoTankaKubun_2":
        case "tenpoTankaKubun_3":
        case "newTenpoTankaKubun":
        case "newTenpoTankaKubun_2":
        case "newTenpoTankaKubun_3":
        case "layerNewTenpoTankaKubun":
        case "layerNewTenpoTankaKubun_2":
        case "layerNewTenpoTankaKubun_3":
            //桁数表示の変更
            const validationText = vObj.val() === "0" ? "（整数3桁、小数2桁以内）" : "（整数7桁、小数2桁以内）";
            vObj.parents("td").find(".tenpoTankaDigitInfo").text(validationText);
            //店舗単価区分の変更時は、入力があれば店舗単価のチェックを行う
            const $tempObj = $("#" + xId.replace("Kubun", ""));
            if ($tempObj.val() !== "") {
                $tempObj.trigger("change");
            }
            break;
        case "newTankaBeginDate_Y":
        case "newTankaBeginDate_M":
        case "newTankaBeginDate_D":
            xFunctionValidateNewTankaBeginDate("newTankaBeginDate");
            //新単価との相関チェック
            $("#newHonbuTanka, #newTenpoTanka, #newHonbuTanka_2, #newTenpoTanka_2, #newHonbuTanka_3, #newTenpoTanka_3").trigger("change");
            //新単価開始日が取扱開始日より前であればＮＧ
            if (aspit.getDateByPrefix("newTankaBeginDate") !== "" && aspit.getDateByPrefix("newTankaBeginDate") < aspit.getDateByPrefix("handlingDateStart")) {
                addMessage("取扱開始日以降の日付を入力してください。");
            }
            break;
        case "layerNewTankaBeginDate_Y":
        case "layerNewTankaBeginDate_M":
        case "layerNewTankaBeginDate_D":
            xFunctionValidateNewTankaBeginDate("layerNewTankaBeginDate");
            //新単価との相関チェック
            $("#layerNewHonbuTanka, #layerNewTenpoTanka, #layerNewHonbuTanka_2, #layerNewTenpoTanka_2, #layerNewHonbuTanka_3, #layerNewTenpoTanka_3").trigger("change");
            break;
        case "hacchuIrisu":
        case "hacchuIrisu_2":
        case "hacchuIrisu_3":
            if (xValue <= 0 && xValue !== "") {
                addMessage("0以下の数値は入力できません。");
            }
            break;
        case "memo":
        case "memo_2":
        case "memo_3":
            if (!aspit.isValidMaxLength(xValue, 100)) {
                addMessage("全角50文字以内で入力してください。");
            }
            break;
        case "soubahinKubun":
            if (otherMaster["useSoubahinKubun"] === "0" && xValue !== "0") {
                addMessage("相場品使用区分が「使用不可」のため「相場品」の登録はできません。");
            }
            break;
    }
    //エラー内容の書き出し
    if (xId.indexOf("TankaKubun") !== -1) {
        return;
    }
    if (vObj.parents("td").find(".validate-alert").html() && !alertDeleteFlag) {
        vObj.parents("td").find(".validate-alert").remove();
    }
    vObj.parents("td").append(xHtml);
}

/**
 * 仕入先食材名称入力→入力チェックに問題がなければ企業食材名称に反映
 *
 */
function asSetKigyoShokuzaiName() {
    const $kigyoShokuzaiName = $("#kigyoShokuzaiName");
    if ($kigyoShokuzaiName.val() !== "" || shokuzaiRuleMaster["inputControl_KigyoShokuzaiName"] === INPUT_TYPE_DISABLED) {
        //企業食材名入力済みの場合と企業食材名称入力不可の場合は何もしない
        return;
    }
    $kigyoShokuzaiName.val($("#shiiresakiShokuzaiName").val());
}

/**
 * 仕入先食材ｶﾅ名称入力→入力チェックに問題がなければ企業食材ｶﾅ名称に反映
 *
 */
function asSetKigyoShokuzaiKanaName() {
    const $kigyoShokuzaiKana = $("#kigyoShokuzaiKana");
    if ($kigyoShokuzaiKana.val() !== "" || shokuzaiRuleMaster["inputControl_KigyoShokuzaiKana"] === INPUT_TYPE_DISABLED) {
        //企業食材ｶﾅ名称入力済みの場合と企業食材ｶﾅ名称入力不可のは何もしない
        return;
    }
    $kigyoShokuzaiKana.val($("#shiiresakiShokuzaiKana").val());
}

/**
 * 食材情報表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asUpdateShokuzai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //食材情報Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").hide();
    $(".command-button:not(#commandWindowClose)").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateShokuzai"
        , url: URL_UPDATE_SHOKUZAI
        , data: vData
        , success: function (json) {
            /**
             * @typedef {Object} json
             * @property {bool} isDeliveryPatternChangeControl
             * @property {string} kigyoShokuzaiCode
             * @property {array} errorDeliveryPatternList
             */
            asUpdateShokuzai_success(json);
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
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
    if (json.resultCode === CODE_UNEXPECTED_ERROR) {
        asShowMainMessage(json.resultMessage);
        aspit.closeLoadingWait();
        return;
    }
    const $shoriPhase = $("#shoriPhase");
    const $shoriMode = $("#shoriMode");
    const $commandId = $("#commandId");

    //その他マスタ情報取得
    const $otherMaster = $("#otherMaster");
    if ($otherMaster.val() !== "") {
        otherMaster = JSON.parse($otherMaster.val());
    }

    if (json.isDeliveryPatternChangeControl) {
        //配送パターン変更制御が有効 かつ エラー配送パターンが存在する場合、申請ボタンを表示
        $("#commandRequest").removeClass("display-none");
        $("#isDeliveryPatternChangeControl").val("1");
    } else {
        //■完了フェーズ
        $shoriPhase.val(SHORI_PHASE_COMPLETE);

        //「内容を修正するボタン」を非表示
        const $actionEditData = $("#actionEditData");
        $actionEditData.addClass("display-none");

        //Step表示制御
        asSetStepContainer($shoriPhase.val());
    }

    //処理メッセージを取得
    const xMessage = json.resultMessage;
    asShowMainMessage(xMessage);

    if (json.resultCode === CODE_SUCCESSFUL && $commandId.val() !== "commandDelete" && !json.isDeliveryPatternChangeControl) {
        //登録内容確認への引継値をセット
        $("#tmf210ShokuzaiId").val(json.shokuzaiId);
        $("#tmf210ShoriMode").val(SHOKUZAI_MASTER_SHORI_MODE_UPDATE_SHOKUZAI);
        //オーダーブックマスタへの引継値をセット（企業仕入先マスタ設定済み AND 企業食材CD設定有り時のみ）
        const kigyoCode = $("#kigyoCode").val();
        const kigyoShokuzaiCode = json.kigyoShokuzaiCode;
        if (otherMaster["existKigyoShiiresakiMasterFlag"] === "1" && kigyoShokuzaiCode !== "") {
            $("#tmfa20OB_KigyoCd").val(kigyoCode);
            $("#tmfa20OB_KShokuzaiCd").val(kigyoShokuzaiCode);
            $("#actionToOrderBookMaster").removeClass("display-none");
        } else {
            //オーダーブックマスタ登録できない旨をメッセージ表示
            let xText;
            if (otherMaster["existKigyoShiiresakiMasterFlag"] !== "1") {
                xText = "※企業CD：" + kigyoCode + "は企業仕入先マスタに登録されていない為、オーダーブック登録できません。";
            } else {
                xText = "※企業食材コード未登録時はオーダーブック登録できません。";
            }
            $("#disableToOrderBookMasterMessage").text(xText).removeClass("display-none");
        }
        // 削除予定解除の場合は、削除予定メッセージを隠す
        if ($commandId.val() === "commandCancelDelete") {
            $("#deleteInfo").addClass("display-none");
        }

        //食材情報部を再読み込み
        $shoriMode.val(SHOKUZAI_MASTER_SHORI_MODE_COMPLETE);
        $commandId.val("");
        $("#shokuzaiId").val(json.shokuzaiId);
        asLoadShokuzai(aspit.getFormData(inputForm, null, null));
    } else {
        if (json.errorDeliveryPatternList.length > 0) {
            //配送ﾊﾟﾀｰﾝエラーの場合はエラーとなる配送ﾊﾟﾀｰﾝ情報の表示
            const $rowOriginal = $("#errorDeliveryPatternBaseTable").find("tr");
            json.errorDeliveryPatternList.forEach(function (deliveryPattern) {
                const $row = $rowOriginal.clone();
                $row.find("td").eq(0).text(deliveryPattern["tenpoCode"]);
                $row.find("td").eq(1).text(deliveryPattern["nouhinDate"]);
                $row.find("td").eq(2).text(deliveryPattern["deliveryPatternCode"]);
                $row.find("td").eq(3).text(deliveryPattern["deliveryPatternName"]);
                $("#errorDeliveryPatternTable").append($row);
            });
            $("#errorDeliveryPatternList").removeClass("display-none");
            $("#commandCorrect").removeClass("display-none");
            $("#resultContainer").show();
        }
        //エラーおよび削除時は食材情報部再読み込みしないので、そのまま表示完了
        aspit.closeLoadingWait();
    }
}

/**
 * 店舗単価適用区分のチェック処理
 *
 * @return boolean チェック成否
 * @version Rev 18.9.12  No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 */
function asValidateTenpoTankaKubun() {
    if ($(".validate-alert").length === 0) {
        const isSetting2 = $("#tankaExistFlag_2").val() === "1";
        const isSetting3 = $("#tankaExistFlag_3").val() === "1";
        const $tenpoTankaKubun = $("#tenpoTankaKubun");
        const $tenpoTankaKubun2 = isSetting2 ? $("#tenpoTankaKubun_2") : $tenpoTankaKubun;
        const $tenpoTankaKubun3 = isSetting3 ? $("#tenpoTankaKubun_3") : $tenpoTankaKubun;
        const $newTenpoTankaKubun = $("#newTenpoTankaKubun");
        const $newTenpoTankaKubun2 = isSetting2 ? $("#newTenpoTankaKubun_2") : $newTenpoTankaKubun;
        const $newTenpoTankaKubun3 = isSetting3 ? $("#newTenpoTankaKubun_3") : $newTenpoTankaKubun;
        if ($tenpoTankaKubun.val() !== $tenpoTankaKubun2.val() || $tenpoTankaKubun.val() !== $tenpoTankaKubun3.val()) {
            if (!confirm("単価適用区分が異なりますがよろしいですか？※旧単価情報")) {
                $tenpoTankaKubun.focus();
                return false;
            }
        }
        if ($newTenpoTankaKubun.val() !== $newTenpoTankaKubun2.val() || $newTenpoTankaKubun.val() !== $newTenpoTankaKubun3.val()) {
            if (!confirm("単価適用区分が異なりますがよろしいですか？※新単価情報")) {
                $newTenpoTankaKubun.focus();
                return false;
            }
        }
    }
    return true;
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

/**
 * 仕入先食材CDの変更による自動付番処理
 *
 * @param {string} vShiiresakiShokuzaiCode 仕入先食材CD
 * @version Rev 18.9.12  No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 */
function asAutoNumberWithShiiresakiShokuzaiCode(vShiiresakiShokuzaiCode) {

    //エラーメッセージを隠す
    asHideAutoNumberErrorMessage();

    if (vShiiresakiShokuzaiCode === "") {
        //未入力時は自動付番しない
        return;
    }

    const xSuffixLength = shokuzaiRuleMaster["shokuzaiCodeSuffixLength"];

    if (vShiiresakiShokuzaiCode.length > xSuffixLength) {
        //桁数エラー
        asShowAutoNumberErrorMessage("仕入先食材コードを半角" + xSuffixLength + "文字以内で入力してください。");
        $("#autoKigyoShokuzaiCodeLabel").text("");
    } else {
        const xPrefix = shokuzaiRuleMaster["kigyoShokuzaiCodePrefixKubun"] === "2" ? shokuzaiRuleMaster["kigyoShokuzaiCodePrefix"] : "";

        if (shokuzaiRuleMaster["useCodeRangeKubun"] === "2") {
            //使用コード範囲設定がある場合
            let tempKigyoShokuzaiCode = "0000000000000" + vShiiresakiShokuzaiCode;
            tempKigyoShokuzaiCode = tempKigyoShokuzaiCode.slice(-1 * xSuffixLength);
            if (shokuzaiRuleMaster["useCodeRangeFrom"] <= tempKigyoShokuzaiCode && shokuzaiRuleMaster["useCodeRangeTo"] >= tempKigyoShokuzaiCode) {
                //使用コード範囲内であれば0埋めした値を企業食材CDとして表示
                $("#autoKigyoShokuzaiCodeLabel").text(xPrefix + tempKigyoShokuzaiCode);
            } else {
                //範囲エラー
                asShowAutoNumberErrorMessage("食材登録ルール設定の使用コード範囲外のコードが入力されています。");
                $("#autoKigyoShokuzaiCodeLabel").text("");
            }

        } else {
            //使用コード範囲設定が無い場合はそのまま頭文字を付けて表示
            $("#autoKigyoShokuzaiCodeLabel").text(xPrefix + vShiiresakiShokuzaiCode);
        }

    }
}

/**
 * 自動付番エラーメッセージの表示処理。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.9.12  No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 */
function asShowAutoNumberErrorMessage(vMessage) {
    $("#autoNumberErrorMessageText").html(aspit.lfToBr(vMessage));
    $("#autoNumberErrorMessageContainer").removeClass("display-none");
}

/**
 * 自動付番エラーメッセージの非表示化処理。
 *
 * @version Rev 18.9.12  No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 */
function asHideAutoNumberErrorMessage() {
    $("#autoNumberErrorMessageText").empty();
    $("#autoNumberErrorMessageContainer").addClass("display-none");
}

/**
 * 編集フラグを立てる
 * ・ポップアップ画面から編集フラグを立てたい場合に利用する。
 *
 * ★TMF212から呼ばれる関数のため、「jshint ignore:line」★
 */
function asModifyMeisaiForm() { // jshint ignore:line
    isModified_meisaiForm = true;
}

//endregion

//region loadLayerAddDeliveryPattern用の関数

/**
 * 追加配送パターン設定レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerOptionalDeliveryPattern(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //レイヤラッパーをクリア
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerOptionalDeliveryPattern"
        , url: URL_LOAD_LAYER_OPTIONAL_DELIVERY_PATTERN
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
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
 * 追加配送パターンの設定処理。
 *
 */
function asSettingOptionalDeliveryPattern() {
    const xLayerLevel = 1;
    // チェックを取得してリストを作る
    const pattern = $("[class=deliveryPatternCheck]:checked").map(function () {
        return $(this).attr("id").replace("deliveryPatternCheck_", "");
    }).get();
    let patternCodeList = "";
    let patternNameList = "";
    let count = 0;
    $.each(pattern, function (index, value) {
        const patternCode = $("#deliveryPatternCode_" + value).val();
        const patternName = $("#deliveryPatternName_" + value).text();
        patternCodeList += patternCode + ",";
        patternNameList += patternName + ",";
        count++;
    });
    if (count > 4) {
        alert("追加配送パターンの選択は４つまでです。");
        return;
    }
    patternCodeList = patternCodeList.slice(0, -1);
    patternNameList = patternNameList.slice(0, -1);
    $("#optionalDeliveryPatternCodeList").val(patternCodeList);
    $("#optionalDeliveryPatternNameList").val(patternNameList);
    $("#optionalDeliveryPatternNameListLabel").text(patternNameList);
    $("#deliveryPatternCode").trigger("change"); // バリデーションを作動させる（不要なエラーメッセージを消す）
    aspit.closeLayer(xLayerLevel);
}

//endregion

//region loadLayerTankaSetting用の関数

/**
 * 単価設定レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerTankaSetting(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //レイヤラッパーをクリア
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerTankaSetting"
        , url: URL_LOAD_LAYER_TANKA_SETTING
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            as_showLayerTankaSetting();
            aspit.openLayer(xLayerLevel);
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
 * 入力画面で入力中の情報を元にレイヤを表示する。
 *
 */
function as_showLayerTankaSetting() {

    // 新単価開始日関連の処理（曜日セット・終了日ラベルのセット）
    layerNewTankaBeginDate.setWeekName();
    asSetTankaEndDate("layerNewTankaBeginDate", "layerTankaEndDateLabel");

    //1価
    asCalcTenpoTanka($("#layerNewHonbuTanka"), $("#layerNewTenpoTanka"), $("#layerNewTenpoTankaKubun"), $("#layerNewTenpoTankaLabel"));
    asCalcTenpoTanka($("#layerHonbuTanka"), $("#layerTenpoTanka"), $("#layerTenpoTankaKubun"), $("#layerTenpoTankaLabel"));


    //2価
    const tankaExistFlag_2 = $("#tankaExistFlag_2").val();
    if (tankaExistFlag_2 !== "0") {
        asCalcTenpoTanka($("#layerNewHonbuTanka_2"), $("#layerNewTenpoTanka_2"), $("#layerNewTenpoTankaKubun_2"), $("#layerNewTenpoTankaLabel_2"));
        asCalcTenpoTanka($("#layerHonbuTanka_2"), $("#layerTenpoTanka_2"), $("#layerTenpoTankaKubun_2"), $("#layerTenpoTankaLabel_2"));
    } else {
        asDisplayTankaN(2, true, false);
    }
    //3価
    const tankaExistFlag_3 = $("#tankaExistFlag_3").val();
    if (tankaExistFlag_3 !== "0") {
        asCalcTenpoTanka($("#layerNewHonbuTanka_3"), $("#layerNewTenpoTanka_3"), $("#layerNewTenpoTankaKubun_3"), $("#layerNewTenpoTankaLabel_3"));
        asCalcTenpoTanka($("#layerHonbuTanka_3"), $("#layerTenpoTanka_3"), $("#layerTenpoTankaKubun_3"), $("#layerTenpoTankaLabel_3"));
    } else {
        asDisplayTankaN(3, true, false);
    }
}

/**
 * 単価設定処理。
 *
 */
function asSettingTanka() {
    const xLayerLevel = 1;
    // 入力チェック
    if (!asValidateInput_TankaLayer()) {
        return;
    }

    //新単価開始日（changeイベントで単価終了日ラベルの制御も実行）
    $("#newTankaBeginDate_Y").val($("#layerNewTankaBeginDate_Y").val());
    $("#newTankaBeginDate_M").val($("#layerNewTankaBeginDate_M").val());
    $("#newTankaBeginDate_D").val($("#layerNewTankaBeginDate_D").val()).trigger("change");

    //新単価情報にレイヤの内容をセット（changeイベントで店舗単価計算や桁数表示部の制御も実行）
    const layerNewHonbuTanka1 = $("#layerNewHonbuTanka").val();
    const layerNewTenpoTanka1 = $("#layerNewTenpoTanka").val();
    const layerNewTenpoTankaKubun1 = $("#layerNewTenpoTankaKubun").val();
    $("#newHonbuTanka").val(layerNewHonbuTanka1).trigger("change");
    $("#newTenpoTanka").val(layerNewTenpoTanka1).trigger("change");
    $("#newTenpoTankaKubun").val(layerNewTenpoTankaKubun1).trigger("change");

    const $tankaExistFlag_2 = $("#tankaExistFlag_2");
    const $tankaExistFlag_3 = $("#tankaExistFlag_3");
    if ($tankaExistFlag_2.val() !== "0") {
        //2価情報
        const layerNewHonbuTanka2 = $("#layerNewHonbuTanka_2").val();
        const layerNewTenpoTanka2 = $("#layerNewTenpoTanka_2").val();
        const layerNewTenpoTankaKubun2 = $("#layerNewTenpoTankaKubun_2").val();
        $("#newHonbuTanka_2").val(layerNewHonbuTanka2).trigger("change");
        $("#newTenpoTanka_2").val(layerNewTenpoTanka2).trigger("change");
        $("#newTenpoTankaKubun_2").val(layerNewTenpoTankaKubun2).trigger("change");
    }
    if ($tankaExistFlag_3.val() !== "0") {
        //3価情報
        const layerNewHonbuTanka3 = $("#layerNewHonbuTanka_3").val();
        const layerNewTenpoTanka3 = $("#layerNewTenpoTanka_3").val();
        const layerNewTenpoTankaKubun3 = $("#layerNewTenpoTankaKubun_3").val();
        $("#newHonbuTanka_3").val(layerNewHonbuTanka3).trigger("change");
        $("#newTenpoTanka_3").val(layerNewTenpoTanka3).trigger("change");
        $("#newTenpoTankaKubun_3").val(layerNewTenpoTankaKubun3).trigger("change");
    }

    //旧単価情報にレイヤの内容をセット（単価レイヤ初回起動前の新単価情報）
    const layerHonbuTanka1 = $("#layerHonbuTanka").val();
    const layerTenpoTanka1 = $("#layerTenpoTanka").val();
    const layerTenpoTankaKubun1 = $("#layerTenpoTankaKubun").val();
    $("#honbuTanka").val(layerHonbuTanka1).trigger("change");
    $("#tenpoTanka").val(layerTenpoTanka1).trigger("change");
    $("#tenpoTankaKubun").val(layerTenpoTankaKubun1).trigger("change");

    if ($tankaExistFlag_2.val() !== "0") {
        //2価情報
        const layerHonbuTanka2 = $("#layerHonbuTanka_2").val();
        const layerTenpoTanka2 = $("#layerTenpoTanka_2").val();
        const layerTenpoTankaKubun2 = $("#layerTenpoTankaKubun_2").val();
        $("#honbuTanka_2").val(layerHonbuTanka2).trigger("change");
        $("#tenpoTanka_2").val(layerTenpoTanka2).trigger("change");
        $("#tenpoTankaKubun_2").val(layerTenpoTankaKubun2).trigger("change");
    }
    if ($tankaExistFlag_3.val() !== "0") {
        //3価情報
        const layerHonbuTanka3 = $("#layerHonbuTanka_3").val();
        const layerTenpoTanka3 = $("#layerTenpoTanka_3").val();
        const layerTenpoTankaKubun3 = $("#layerTenpoTankaKubun_3").val();
        $("#honbuTanka_3").val(layerHonbuTanka3).trigger("change");
        $("#tenpoTanka_3").val(layerTenpoTanka3).trigger("change");
        $("#tenpoTankaKubun_3").val(layerTenpoTankaKubun3).trigger("change");
    }

    //単価情報の入力値からラベル表示に反映する
    asSetTankaLabelByInputData();

    //新単価情報部を表示
    $(".newTankaArea").removeClass("display-none");

    // 「新たな単価を設定する」ボタンを非表示にする
    $("#actionNewTankaSetting").addClass("visibility-hidden");
    // 企業前回単価情報フラグを立てる
    $("#prevTankaInfoFlag").val("1");

    aspit.closeLayer(xLayerLevel);
}


/**
 * 単価設定レイヤの入力チェック処理
 *
 */
function asValidateInput_TankaLayer() {
    //新単価開始日の必須チェック
    $("#layerNewTankaBeginDate_Y").trigger("change");

    //エラー有無チェック
    if ($("#detailArea_loadLayerTankaSettingLayer").find(".validate-alert").length > 0) {
        alert("入力項目にエラーが残っています。各項目のエラーメッセージを確認してください。");
        return false;
    }

    //登録済み新単価開始日との比較チェック
    const xDefaultNewTankaBeginDate = aspit.getDateByPrefix("newTankaBeginDate");
    const xLayerNewTankaBeginDate = aspit.getDateByPrefix("layerNewTankaBeginDate");
    if (xDefaultNewTankaBeginDate !== "" && xLayerNewTankaBeginDate !== "") {
        const momentDefault = moment(xDefaultNewTankaBeginDate);
        const momentLayer = moment(xLayerNewTankaBeginDate);
        if (momentDefault.isAfter(momentLayer, "day") || xDefaultNewTankaBeginDate === xLayerNewTankaBeginDate) {
            alert("登録しようとしている新単価開始日は、登録済みの新単価開始日以前の日付となるため、単価の反映はできません。");
            return false;
        }
    }
    //入力チェックOK
    return true;
}

/**
 * 新単価開始日の要素から新単価開始日を取得⇒ラベルに単価終了日をセット
 *
 * @param   prefix_dateBlock    新単価開始日の要素のプレフィックス
 * @param   id_tankaEndDateLabel 単価終了日ラベルのid
 *
 */
function asSetTankaEndDate(prefix_dateBlock, id_tankaEndDateLabel) {
    const xMoment = new moment(aspit.getDateByPrefix(prefix_dateBlock));
    if (xMoment.isValid()) {
        xMoment.subtract(1, "days");
        $("#" + id_tankaEndDateLabel).text(xMoment.format("YYYY年MM月DD日まで適用されます"));
    } else {
        $("#" + id_tankaEndDateLabel).text("");
    }
}

/**
 * 単価情報の入力値からラベル表示に反映する
 *
 */
function asSetTankaLabelByInputData() {
    const tankaExistFlag2 = ($("#tankaExistFlag_2").val() === "1");
    const tankaExistFlag3 = ($("#tankaExistFlag_3").val() === "1");

    //新単価開始日
    const xMoment = new moment(aspit.getDateByPrefix("newTankaBeginDate"));
    if (xMoment.isValid()) {
        $("#newTankaBeginDateLabel").text(xMoment.format("YYYY年MM月DD日より適用されます"));
    }


    //新単価情報
    //1価
    $("#label_newHonbuTanka").text(aspit.numberFormat($("#newHonbuTanka").val()));
    $("#label_newTenpoTanka").text(aspit.numberFormat($("#newTenpoTanka").val()));
    $("#label_newTenpoTankaKubun").text("(" + $("#newTenpoTankaKubun").find("option:selected").text() + ")");

    //2価
    if (tankaExistFlag2) {
        $("#label_newHonbuTanka_2").text(aspit.numberFormat($("#newHonbuTanka_2").val()));
        $("#label_newTenpoTanka_2").text(aspit.numberFormat($("#newTenpoTanka_2").val()));
        $("#label_newTenpoTankaKubun_2").text("(" + $("#newTenpoTankaKubun_2").find("option:selected").text() + ")");
    }

    //3価
    if (tankaExistFlag3) {
        $("#label_newHonbuTanka_3").text(aspit.numberFormat($("#newHonbuTanka_3").val()));
        $("#label_newTenpoTanka_3").text(aspit.numberFormat($("#newTenpoTanka_3").val()));
        $("#label_newTenpoTankaKubun_3").text("(" + $("#newTenpoTankaKubun_3").find("option:selected").text() + ")");
    }

    //単価情報
    //1価
    $("#label_honbuTanka").text(aspit.numberFormat($("#honbuTanka").val()));
    $("#label_tenpoTanka").text(aspit.numberFormat($("#tenpoTanka").val()));
    $("#label_tenpoTankaKubun").text("(" + $("#tenpoTankaKubun").find("option:selected").text() + ")");

    //2価
    if (tankaExistFlag2) {
        $("#label_honbuTanka_2").text(aspit.numberFormat($("#honbuTanka_2").val()));
        $("#label_tenpoTanka_2").text(aspit.numberFormat($("#tenpoTanka_2").val()));
        $("#label_tenpoTankaKubun_2").text("(" + $("#tenpoTankaKubun_2").find("option:selected").text() + ")");
    }

    //3価
    if (tankaExistFlag3) {
        $("#label_honbuTanka_3").text(aspit.numberFormat($("#honbuTanka_3").val()));
        $("#label_tenpoTanka_3").text(aspit.numberFormat($("#tenpoTanka_3").val()));
        $("#label_tenpoTankaKubun_3").text("(" + $("#tenpoTankaKubun_3").find("option:selected").text() + ")");
    }


}

//endregion

//region 判断用の関数群

/**
 * DB登録ﾓｰﾄﾞ判断用処理。更新か否か（M_業者企業食材が存在する状態の場合true）
 *
 */
function isUpdate() {
    const shoriMode = $("#shoriMode").val();
    switch (shoriMode) {
        case SHOKUZAI_MASTER_SHORI_MODE_UPDATE_SHOKUZAI:
        case SHOKUZAI_MASTER_SHORI_MODE_UPDATE_WITH_SOFT_MERIT:
        case SHOKUZAI_MASTER_SHORI_MODE_COMPLETE:
            return true;
        default:
            return false;
    }
}

/**
 * 承認ステータスが新規か否か（M_業者企業食材.企業反映日付 is null の承認ステータスかどうか）
 *[却下・新規]なども企業に一度も承認されていないので新規未承認という扱いになる
 *
 */
function isInsertShoninStatus() {
    const shoninStatus = $("#shoninStatus").val();
    switch (shoninStatus) {
        case "0": // ShoninStatus::UNAPPROVED_INSERT
        case "4": // ShoninStatus::FIRST_APPROVED_INSERT:
        case "6": // ShoninStatus::REMANDED_INSERT:
        case "8": // ShoninStatus::REJECTED_INSERT:
            return true;
        default :
            return false;
    }
}

/**
 * 新規未承認か否か
 * 企業側で一度も承認処理されていないか（却下や一次承認もされていないか）どうかの判断に利用
 *
 */
function isUnapprovedInsert() {
    const shoninStatus = $("#shoninStatus").val();
    return (shoninStatus === "0");
}


/**
 * 更新権限があるかどうか
 *
 */
function hasAuthorityUpdate() {
    return (shokuzaiRuleMaster["authorityUpdate"] !== "1" || isInsertShoninStatus());
}

/**
 * 設定状況確認ボタンを表示するかどうか
 *
 */
function isShowCommandConfirmSetting() {
    return $("#hideCommandConfirmSetting").val() !== "1";
}

/**
 * DB処理モード判断用処理。（削除予定解除や上書き更新等の判断も含む）
 *
 * @return {number}
 */
function DBShoriMode() {
    const commandId = $("#commandId").val();

    if (isUpdate()) {
        switch (commandId) {
            case "commandConfirmCancelDelete":
            case "commandCancelDelete":
                return DB_SHORI_MODE_CANCEL_DELETE;
            case "commandConfirmDelete":
            case "commandDelete":
                return DB_SHORI_MODE_DELETE;
            case "commandUpdateKigyoInfo":
                return DB_SHORI_MODE_OVERWRITE;
            default:
                return DB_SHORI_MODE_UPDATE;
        }
    } else {
        return DB_SHORI_MODE_INSERT;
    }
}

/**
 * 削除予定か否か
 *
 */
function isDeleteShokuzai() {
    return $("#deleteDate").val() !== "9999/99/99";
}

/**
 * 「企業情報上書更新」が利用可能か否か
 *
 */
function isEnableCommandUpdateKigyoInfo() {
    return ($("#kigyoUpdateFlag").val() === "1" && $("#shiiresakiShokuzaiName").val() !== "" && $("#shiiresakiShokuzaiKana").val() !== "");
}

//endregion
