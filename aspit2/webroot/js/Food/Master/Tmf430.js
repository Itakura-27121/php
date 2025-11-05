/*以下、グローバル変数定義 */
/*global URL_LOAD_SHOKUZAI: false */
/*global URL_INSERT_KIGYO_SHOKUZAI: false */
/*global URL_UPDATE_KIGYO_SHOKUZAI: false */
/*global URL_DELETE_KIGYO_SHOKUZAI: false */
/*global URL_UPDATE_SHOKUZAI_SHONIN: false */
/*global URL_LOAD_LAYER_TANKA_SETTING_LAYER: false */
/*global URL_LOAD_LAYER_ADD_HAISOU_PATTERN: false */
/*global URL_GET_RULE_AND_AUTO_KIGYO_SHOKUZAI_CODE: false */
/*global URL_BLANK: false */
/*global URL_GET_KIGYO_INFO: false */
/*global EXISTS_M_KIGYO_SHOKUZAI: false */
/*global HIDE_COMMAND_CONFIRM_SETTING: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global IS_INSERT_MODE: false */
/*global IS_ASPIT: false */
/*global MASTER_FDB_USE_KUBUN: false */
/*global MASTER_SHONIN_ROUTE_USE_KUBUN: false */
/*global MASTER_OVERWRITE_SHONIN_USE_KUBUN: false */
/*global PARAMETER_SHORTNESS_FLAG: false */
/*global IS_SVR: false*/
/*global TRANSITION_PHASE_NEXT: false */
/*global TRANSITION_PHASE_PREV: false */
/*global CODE_TMF430_ERROR_DELETED: false */
/*global CODE_TMF430_ERROR_APPROVED: false */
/*global CODE_TMF430_ERROR_REGISTERED_KIGYO_SHOKUZAI: false */
/*global CODE_TMF430_ERROR_DELETED_SHIIRE_SHOKUZAI: false */
/*global CODE_TMF430_ERROR_DELETED_SHIIRESAKI: false */
/*global CODE_TMF430_ERROR_DISABLED_SOUBAHIN: false */
/*global CODE_TMF430_ERROR_REGISTERED_SHIIRE_SHOKUZAI: false */
/*global CODE_TMF430_ERROR_SET_PRICE: false */
/*global CODE_TMF430_ERROR_SET_N_PRICE: false */
/*global CODE_TMF430_ERROR_REJECTED: false */
/*global CODE_TMF430_ERROR_USED: false */
/*global CODE_TMF430_ERROR_DELIVERY_PATTERN: false */
/*global CODE_TMF430_ERROR_REMANDED: false */
/*global CODE_TMF430_ERROR_FIRST_APPROVED: false */
/*global CODE_TMF430_ERROR_NEW_SHONIN_HISTORY: false */
/*global CODE_TMF430_WARNING_DELIVERY_PATTERN: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} inputForm
 * @typedef {Object} confirmForm
 * @typedef {Object} tmf430Form
 * @typedef {Object} tmf431Form
 * @typedef {Object} tmfk00Form
 * @typedef {Object} tmfk20Form
 * @typedef {Object} tmfa20Form
 * @typedef {Object} tmf910Form
 * @typedef {Object} requestForm
 * @property {Object} pageLimit
 *
 * @typedef {Object} fmf020Form
 * @property {Object} mode
 * @property {Object} kigyoCode
 * @property {Object} gyoshaCode
 * @property {Object} shiiresakiCode
 * @property {Object} shiiresakiShokuzaiCode
 * @property {Object} makerCode
 * @property {Object} makerPrivateCode
 * @property {Object} commonShohinCode
 * @property {Object} itfCode
 * @property {Object} hideQualityFlg
 * @property {Object} hidePriceFlg
 */

/**
 * 「企業食材マスタ」画面用JavaScriptファイル
 *
 * @version Rev 18.9.12  No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 * @version Rev 20.4.24  No.110  食材マスタの配送パターンの変更処理の改修（s-1027） by 松尾
 * @version Rev 20.9.24  No.177 新規食材承認時の食材コード自動採番エラーチェック処理改修（s-1074） by 松尾
 * @version Rev 21.4.9   No.239 【保守対応】食材マスタで更新エラーとなる不具合（help-6614） by 松尾
 * @version Rev 21.8.19  No.273 【保守対応】,が入っている食材がエラーにならない（help-6575） by 松尾
 * @version Rev 23.4.24  V2A9-98　食の安心情報サービスリニューアル（ｓ-1162） by 村山
 * @version  Rev 25.9.16  V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 藤原
 */

//DateObj
var handlingDateStart;
var handlingDateEnd;
var handlingDateStartHanseihin;
var handlingDateEndHanseihin;
var newPriceBeginDate;
var newPriceBeginDate_TankaLayer;
var newPriceBeginDateHanseihin;
var newTaxKubunBeginDate;
var newChangePriceBeginDate;
//編集フラグ
var isModified_meisaiForm;
var isModified_meisaiForm_forGyosha;
var isFocused_cookUnitCode;
//初期表示時点のフォームデータ格納用
var defaultFormData = [];
var defaultSettingFlag2;
var defaultSettingFlag3;
//セレクトボックス用のDeferredインタフェース
let dfd_kigyo;
var dfd_daibunrui;
var dfd_chubunrui;
var dfd_shiiresaki;
var dfd_deliveryPattern;
var dfd_shoninRoute;
let dfd_tenpo;
//企業ごとのマスタ設定
let shoninRouteSettingFlag;
//仕入先ごとのマスタ設定
var registerRule;
var tradeSetting;
var kigyoShiiresaki;
var kikakuTrustFlag;
var addDeliveryDisplayFlag;
//ポップアップウィンドウ
var tmf430Window;
var tmf431Window;
var fmf020Window;
var fmf025Window;
var tmfk00Window;
var tmfk20Window;
var tmfa20Window;
var tmf910Window;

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
    if (PARAMETER_SHORTNESS_FLAG) {
        //パラメータ不足エラー
        alert(getAspitMessage(CODE_FOOD_REDISPLAY_FAILED_CLOSE));
        window.close();
        return false;
    }
    if ($("#tmf430Form").length === 0) {
        //エラー画面では、閉じるボタンのみ有効
        $("#commandWindowClose").click(function () {
            window.close();
        });
        return false;
    }
    var xMergeData;
    isModified_meisaiForm = false;
    isModified_meisaiForm_forGyosha = false;
    isFocused_cookUnitCode = false;
    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        //jQueryオブジェクト
        var $transitionPhaseKubun = $("#transitionPhaseKubun");
        var $tankaAddButton_1 = $("#actionAddTanka1");
        var $tankaAddButton_2 = $("#actionAddTanka2");
        var $tankaDeleteButton_2 = $("#actionDeleteTanka2");
        var $spanControl = $(".tanka-span-control");
        var $priceRow2 = $(".n-price-cell-2");
        var $priceItem2 = $(".n-price-item-2");
        var $priceRow3 = $(".n-price-cell-3");
        var $priceItem3 = $(".n-price-item-3");
        var $settingFlag2 = $("#settingFlag2");
        var $settingFlag3 = $("#settingFlag3");
        var $executeButtonId = $("#executeButtonId");
        var $kigyoShokuzaiCode = $("#kigyoShokuzaiCode");
        var $shiiresakiCode = $("#shiiresakiCode");
        var $gyoshaShokuzaiCode = $("#gyoshaShokuzaiCode");
        var $shokuzaiId = $("#hidShokuzaiId");
        var $infoKanriKubunInput = $("input[name=infoKanriKubunInput]");
        var $infoKanriKubun = $("#infoKanriKubun");
        if ($infoKanriKubunInput.length > 0) {
            $infoKanriKubun.val($infoKanriKubunInput.filter(":checked").val());
        }
        var $FDBFLG = $("#FDBFLG");
        var $makerCode = $("#makerCode");
        var $makerPrivateCode = $("#makerPrivateCode");
        var $commonShohinCode = $("#commonShohinCode");
        var $ITFCode = $("#ITFCode");
        var $hanseihinKubun = $("#hanseihinKubun");
        var $hidShoriMode = $("#hidShoriMode");
        var $kigyoCode = $("#kigyoCode");
        var $dataMode = $("#hidDataMode");

        switch (this.id) {
            case "commandHandlingSetting":
            case "actionSettingHandlingTarget":
                //引継値のセット
                $("#tmfk00FormKigyoShokuzaiCode").val($kigyoShokuzaiCode.val());
                if (["10", "11"].indexOf($hidShoriMode.val()) !== -1 && this.id === "commandHandlingSetting") {
                    //新規のとき、コマンドからの起動では自動検索を行わない
                    $("#tmfk00FormSearchExecuteFlag").val("0");
                }
                //食材使用可否取扱終了設定コマンド、取扱対象を設定ボタン
                tmfk00Window = aspit.openWindow(URL_BLANK, "Tmfk00", 1250, 550);
                tmfk00Form.submit();
                break;
            case "commandConfirmSetting":
                //引継値のセット
                $("#tmfk20FormKigyoShokuzaiCode").val($kigyoShokuzaiCode.val());
                $("#tmfk20FormShiiresakiCode").val($shiiresakiCode.val());
                $("#tmfk20FormGyoshaShokuzaiCode").val($gyoshaShokuzaiCode.val());
                if (["10", "11"].indexOf($hidShoriMode.val()) !== -1) {
                    //新規のときは自動検索を行わない
                    $("#tmfk20FormSearchExecuteFlag").val("0");
                }
                //設定状況確認コマンドボタン
                tmfk20Window = aspit.openWindow(URL_BLANK, "Tmfk20", 1250, 550);
                tmfk20Form.submit();
                break;
            case "commandShowItemInfo": //「商品情報表示」コマンド
            case "commandRegister": //「商品情報登録」コマンド
                if ($infoKanriKubun.val() === "1") {
                    //商品情報管理区分が対象外の場合、遷移を止める
                    alert("商品情報管理区分が対象外のため商品情報表示はできません。");
                    break;
                }
                if (fmf020Window != null && !fmf020Window.closed) {
                    fmf020Window.close();
                }
                fmf020Form.reset();
                if (this.id === "commandRegister") {
                    //「商品情報登録」コマンド
                    fmf020Form.mode.value = "1"; // 通常モード(=1)で固定
                    $(fmf020Form.shiiresakiCode).prop("disabled", false);
                    fmf020Form.shiiresakiCode.value = $shiiresakiCode.val();
                    $(fmf020Form.shiiresakiShokuzaiCode).prop("disabled", false);
                    fmf020Form.shiiresakiShokuzaiCode.value = $gyoshaShokuzaiCode.val();
                    $(fmf020Form.gyoshaCode).prop("disabled", false);
                    fmf020Form.gyoshaCode.value = $FDBFLG.val() === "1" ? "0" : $shiiresakiCode.val();
                    // 不使用パラメータ
                    $(fmf020Form.kigyoCode).prop("disabled", true);
                } else {
                    //「商品情報表示」コマンド
                    fmf020Form.mode.value = "2"; // 閲覧モード(=2)で固定
                    if ($("#TBLFLG").val() === "1") {
                        // 「_企業」マスタの商品
                        $(fmf020Form.kigyoCode).prop("disabled", false);
                        $(fmf020Form.gyoshaCode).prop("disabled", true);
                        fmf020Form.kigyoCode.value = $kigyoCode.val();
                    } else {
                        $(fmf020Form.kigyoCode).prop("disabled", true);
                        $(fmf020Form.gyoshaCode).prop("disabled", false);
                        fmf020Form.gyoshaCode.value = $FDBFLG.val() === "1" ? "0" : $shiiresakiCode.val();
                    }
                    // 不使用パラメータ
                    $(fmf020Form.shiiresakiCode).prop("disabled", true);
                    $(fmf020Form.shiiresakiShokuzaiCode).prop("disabled", true);
                }
                // 値をセット
                fmf020Form.makerCode.value = $makerCode.val();
                fmf020Form.makerPrivateCode.value = $makerPrivateCode.val();
                fmf020Form.commonShohinCode.value = $commonShohinCode.val();
                fmf020Form.itfCode.value = $ITFCode.val();
                fmf020Form.hideQualityFlg.value = $("#qualityNonPublicFlag").val();
                fmf020Form.hidePriceFlg.value = $("#priceNonPublicFlag").val();
                fmf020Window = aspit.openWindow(URL_BLANK, "Fmf020", 1250, 550);
                fmf020Form.submit();
                break;
            case "commandCheckHistory":
                //食材変更履歴
                $("#tmf431FormHanseihinKubun").val($hanseihinKubun.val());
                $("#tmf431FormShokuzaiId").val($shokuzaiId.val());
                $("#tmf431FormKigyoShokuzaiCode").val($kigyoShokuzaiCode.val());
                tmf431Window = aspit.openWindow(URL_BLANK, "Tmf431", 1250, 550);
                tmf431Form.submit();
                break;
            case "commandNext":
            case "commandConfirmInput":
            case "commandConfirmShonin":
            case "commandConfirmFirstShonin":
            case "commandConfirmFinalShonin":
                var $modifiedFlag = $("#modifiedFlag");
                var $modifiedFlagGyosha = $("#modifiedFlagGyosha");
                var $tempObject = $(this);
                var $inputObject = $("input, select");
                var xValidate = true;
                var xTempIsModifiedMeisaiForm = isModified_meisaiForm;
                var xTempIsModifiedMeisaiForm_ForGyosha = isModified_meisaiForm_forGyosha;
                //入力画面から次のフェーズに進むためのコマンドボタン（入力チェック有り）
                $inputObject.each(function () {
                    //単価区分はここではチェック対象に含めない
                    asValidateInput($(this), "next");
                });
                isModified_meisaiForm = xTempIsModifiedMeisaiForm;
                isModified_meisaiForm_forGyosha = xTempIsModifiedMeisaiForm_ForGyosha;
                //エラーのあるタブを表示
                if ($("#criteriaTabContent_base").find(".validate-alert").length > 0) {
                    //基本情報タブにエラーあり
                    asOnClickTab($("#criteriaTab_base")[0]);
                    xValidate = false;
                } else if ($("#criteriaTabContent_recipe").find(".validate-alert").length > 0) {
                    //レシピ情報タブにエラーあり
                    asOnClickTab($("#criteriaTab_recipe")[0]);
                    xValidate = false;
                } else if ($("#criteriaTabContent_delivery").find(".validate-alert").length > 0) {
                    //配送部門情報タブにエラーあり
                    asOnClickTab($("#criteriaTab_delivery")[0]);
                    xValidate = false;
                } else if ($inputObject.parents("td").find(".validate-alert").length > 0) {
                    //タブ非表示時にエラーあり
                    xValidate = false;
                }
                if (!xValidate || aspit.trim($("#autoNumberErrorMessageText").text()).length > 0) {
                    aspit.scrollTop();
                    asShowMainMessage("入力項目にエラーが残っています。\n各項目のエラーメッセージを確認してください。");
                } else {
                    //チェックＯＫなら店舗単価適用区分のチェック、確認
                    if (asValidateTenpoTankaKubun()) {
                        //ここまでＯＫなら次のフェーズへ
                        $transitionPhaseKubun.val(TRANSITION_PHASE_NEXT);
                        $executeButtonId.val($tempObject.prop("id"));
                        $("#deliveryBumonName").val($("#deliveryBumonCode").find("option:selected").text());
                        $("#honbuDeliveryPatternName").val($("#honbuDeliveryPatternCode").find("option:selected").text());
                        asSetHiddenByInput();
                        if ((["10", "11"].indexOf($hidShoriMode.val()) !== -1 || $hidShoriMode.val() === "1" && $dataMode.val() === "1") && registerRule["autoNumberKubun"] === "1") {
                            //新規 または 承認（新規） かつ 自動付番 でなければ頭文字を付加する
                            $kigyoShokuzaiCode.val((registerRule["kigyoShokuzaiCodePrefixKubun"] === "2" ? registerRule["kigyoShokuzaiCodePrefix"] : "") + $kigyoShokuzaiCode.val());
                        }
                        $modifiedFlag.val(isModified_meisaiForm ? "1" : "0");
                        $modifiedFlagGyosha.val(isModified_meisaiForm_forGyosha ? "1" : "0");
                        xMergeData = [
                            {"name": "defaultSettingFlag2", "value": defaultSettingFlag2},
                            {"name": "defaultSettingFlag3", "value": defaultSettingFlag3},
                            {"name": "fcMode", "value": $("#fcMode").val()},
                            {"name": "kigyoCode", "value": $("#kigyo").val()},
                            {"name": "referFlag", "value": true},
                            {"name": "selfSubmitFlag", "value": "1"}
                        ];
                        asLoadShokuzai(aspit.getFormData(inputForm, xMergeData, null));
                    } else {
                        xValidate = false;
                    }
                }
                if (!xValidate) {
                    isModified_meisaiForm = $modifiedFlag.val() === "1";
                    isModified_meisaiForm_forGyosha = $modifiedFlagGyosha.val() === "1";
                }
                break;
            case "commandRevision":
            case "commandPrev":
                //前の画面に戻るためのコマンドボタン
                $("#errorDeliveryPatternTable").find("tr:not(#dummyDeliveryPattern, #errorDeliveryPatternTableHeader)").remove();
                $("#errorDeliveryPatternTableContainer").addClass("display-none");
                $transitionPhaseKubun.val(TRANSITION_PHASE_PREV);
                $executeButtonId.val($(this).prop("id"));
                //入力チェック時にデータモードが変わるケースがあるので、戻る場合はデータモードも戻す
                $dataMode.val($("#originalDataMode").val());
                asLoadShokuzai(aspit.getFormData(inputForm, null, null));
                break;
            case "actionEditData":
            case "commandConfirmRemand":
            case "commandConfirmReject":
            case "commandConfirmDelete":
            case "commandConfirmCancelDelete":
                //参照画面から次のフェーズに進むためのコマンドボタン（入力チェック無し）
                $transitionPhaseKubun.val(TRANSITION_PHASE_NEXT);
                $executeButtonId.val($(this).prop("id"));
                xMergeData = [
                    {"name": "defaultSettingFlag2", "value": defaultSettingFlag2},
                    {"name": "defaultSettingFlag3", "value": defaultSettingFlag3}
                ];
                asLoadShokuzai(aspit.getFormData(inputForm, xMergeData, null));
                break;
            case "commandInsertShokuzai":
                //仕入先企業食材登録コマンド（仕入先企業食材モードでTMF430ポップアップ起動）
                $("#hidShiiresakiCode_ShiiresakiShokuzai").val($shiiresakiCode.val());
                $("#kigyoShokuzaiCode_ShiiresakiShokuzai").val($kigyoShokuzaiCode.val());
                $("#hidShokuzaiId_ShiiresakiShokuzai").val($shokuzaiId.val());
                $("#gyoshaShokuzaiName_ShiiresakiShokuzai").val($("#gyoshaShokuzaiName").val());
                $("#gyoshaShokuzaiKana_ShiiresakiShokuzai").val($("#gyoshaShokuzaiKana").val());
                tmf430Window = aspit.openWindow(URL_BLANK, "Tmf430_Sub", 1250, 550);
                tmf430Form.submit();
                break;
            case "commandInsert":
                //登録コマンド
                asOnClick_insertKigyoShokuzai($(this));
                break;
            case "commandUpdate":
                //更新コマンド
                $executeButtonId.val($(this).prop("id"));
                asOnClick_updateKigyoShokuzai();
                break;
            case "commandDelete":
                //削除コマンド
                $executeButtonId.val($(this).prop("id"));
                asOnClick_deleteKigyoShokuzai(false);
                break;
            case "commandCancelDelete":
                //削除予定解除コマンド
                $executeButtonId.val($(this).prop("id"));
                asOnClick_deleteKigyoShokuzai(true);
                break;
            case "commandShonin":
            case "commandFirstShonin":
            case "commandFinalShonin":
            case "commandRemand":
            case "commandReject":
                //承認系の実行コマンド
                if (this.id === "commandRemand" || this.id === "commandReject") {
                    //却下・差し戻し時は理由の入力チェックエラーが無いか確認
                    var $reasonText = $("#reasonText");
                    $reasonText.trigger("change");
                    if ($("#reasonInputArea").find(".validate-alert:visible").length > 0) {
                        //チェックNG
                        aspit.setFocus($reasonText);
                        break;
                    }
                }
                $executeButtonId.val($(this).prop("id"));
                asOnClick_shokuzaiShonin();
                break;
            case "actionKigyoShokuzaiExistsCheck":
                if (IS_SVR && $("#kigyo").val() === "0") {
                    alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "企業名称"));
                    $("#kigyo").focus();
                } else {
                    //登録状況確認ボタン
                    aspit.showKigyoShokuzaiExistsCheckLayer(1, registerRule["kigyoShokuzaiCodePrefix"] !== "", "#kigyoShokuzaiCodeInput", "#kigyoShokuzaiName", "#daibunruiCode", "#setChubunruiCodeByLayer");
                }
                break;
            case "actionOpenLayerFileUpload":
                //ファイル添付ボタン（食材）
                var xIsReadOnly = "0";
                if ($hidShoriMode.val() !== "13") {
                    //仕入先企業食材登録でなければ、更新権限による読み取り専用かどうかの判定
                    if (registerRule["authorityEdit_AttachmentFile"] === "2" && (tradeSetting["hacchuKubun"] - 0) <= 2) {
                        xIsReadOnly = "1";
                    }
                }
                var xParameterMap = {
                    "isReadOnly": xIsReadOnly,
                    "file1_IdSelector": "#fileId1",
                    "file2_IdSelector": "#fileId2",
                    "file3_IdSelector": "#fileId3",
                    "file1_NameSelector": "#fileName1",
                    "file2_NameSelector": "#fileName2",
                    "file3_NameSelector": "#fileName3",
                    "layerLevel": 1
                };
                if ($FDBFLG.val() === "1") {
                    xParameterMap["kigyoCode"] = $kigyoCode.val();
                    xParameterMap["shiiresakiCode"] = $shiiresakiCode.val();
                    xParameterMap["shiiresakiShokuzaiCode"] = $gyoshaShokuzaiCode.val();
                }
                //ファイルアップロードレイヤ表示
                isModified_meisaiForm = true;
                isModified_meisaiForm_forGyosha = true;
                aspit.showShokuzaiFileUploadLayer(xParameterMap);
                break;
            case "actionOpenLayerFileUploadHanseihin":
                //ファイル添付ボタン（半製品）
                isModified_meisaiForm = true;
                aspit.showShokuzaiFileUploadLayer({
                    "isReadOnly": "0",
                    "file1_IdSelector": "#fileId1",
                    "file2_IdSelector": "#fileId2",
                    "file3_IdSelector": "#fileId3",
                    "file1_NameSelector": "#fileName1Hanseihin",
                    "file2_NameSelector": "#fileName2Hanseihin",
                    "file3_NameSelector": "#fileName3Hanseihin",
                    "layerLevel": 1
                });
                break;
            case "actionConfirmRegister":
                //登録内容の確認ボタン
                confirmForm.submit();
                break;
            case "actionOrderBookMaster":
                //引継値のセット
                $("#tmfa20FormOB_KigyoCode").val($kigyoCode.val());
                $("#tmfa20FormOB_KigyoShokuzaiCode").val($kigyoShokuzaiCode.val());
                //オーダーブックマスタ(食材指定)へボタン
                tmfa20Window = aspit.openWindow(URL_BLANK, "Tmfa20", 1250, 550);
                tmfa20Form.submit();
                break;
            case "commandShiiresaki":
            case "actionSettingShokuzaiShiiresaki":
                //引継値のセット
                $("#tmf910FormKigyoShokuzaiCode").val($kigyoShokuzaiCode.val());
                $("#tmf910FormShokuzaiId").val($shokuzaiId.val());
                //食材仕入先設定ボタン
                tmf910Window = aspit.openWindow(URL_BLANK, "Tmf910", 1250, 550);
                tmf910Form.submit();
                break;
            case "actionAddDeliveryPattern":
                //追加配送パターンレイヤ表示
                asOnClick_loadLayerAddDeliveryPattern("deliveryPattern");
                break;
            case "actionAddHonbuDeliveryPattern":
                //本部追加配送パターンレイヤ表示
                asOnClick_loadLayerAddDeliveryPattern("honbuDeliveryPattern");
                break;
            case "actionSettingAddDeliveryPattern":
                //本部追加配送パターンレイヤの「設定」ボタン
                asSetAddDeliveryPatternCode();
                break;
            case "actionSettingNewPriceLayer":
                if (aspit.getDateByPrefix("newPriceBeginDate") > $("#workTodayDate").val()) {
                    alert("登録済みの新単価開始日が未来の日付で、まだ適用されていないため、新たな単価の設定はできません。");
                } else {
                    //単価設定レイヤ表示
                    asOnClick_loadLayerTankaSettingLayer($(this));
                }
                break;
            case "actionSettingRenewPriceLayer":
                //単価設定レイヤ表示
                asOnClick_loadLayerTankaSettingLayer($(this));
                break;
            case "actionSettingNewTanka":
                //単価設定レイヤの「単価反映」ボタン
                asSetNewTankaByTankaSettingLayer();
                break;
            case "actionResetCriteria_base":
                //基本情報タブの入力リセット
                if (confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                    asInitialize("base");
                }
                break;
            case "actionResetCriteria_recipe":
                //レシピ情報タブの入力リセット
                if (confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                    asInitialize("recipe");
                }
                break;
            case "actionResetCriteria_delivery":
                //配送部門情報タブの入力リセット
                if (confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                    asInitialize("delivery");
                }
                break;
            case "actionSettingNewPrice":
                //新単価指設定行のオープン
                $("#newPriceBeginDateHeader, #newPriceBeginDateRow, #newHonbuTankaRow, #newTenpoTankaRow, #currentPriceFinishDateRow").removeClass("display-none");
                $("#newPriceSettingRow").addClass("display-none");
                break;
            case "actionSettingNewPriceHanseihin":
                //新単価指設定行のオープン
                $("#newPriceBeginDateRowHanseihin, #newTankaRowHanseihin").removeClass("display-none");
                $("#newPriceSettingRowHanseihin").addClass("display-none");
                break;
            case "actionSettingDeliveryNewPrice":
                //新消費税区分設定行のオープン
                $("#deliveryNewPriceDateRow, #deliveryNewPriceValueRow").removeClass("display-none");
                $("#deliveryNewPriceSettingRow").addClass("display-none");
                break;
            case "actionSettingNewTax":
                //新消費税区分設定行のオープン
                $("#newTaxKubunBeginDateRow, #newTaxKubunRow, #newTaxRateKubunRow").removeClass("display-none");
                $("#newTaxSettingRow").addClass("display-none");
                break;
            case "currentTankaUpdate":
                //単価設定を上書き設定する
                $(".toggle-mode-label").addClass("display-none");
                $(".toggle-mode-input").removeClass("display-none");
                break;
            case "actionAddTanka1":
                //単価追加ボタン（１価）
                $priceRow2.removeClass("display-none");
                $priceItem2.removeClass("display-none");
                $priceRow2.find("input, textarea, select").prop("disabled", false);
                $settingFlag2.val("1");
                $tankaAddButton_1.addClass("visibility-hidden");
                $tankaDeleteButton_2.removeClass("visibility-hidden");
                if ($priceRow3.hasClass("display-none")) {
                    $spanControl.attr("colSpan", IS_INSERT_MODE ? 3 : 5);
                    $tankaAddButton_2.removeClass("visibility-hidden");
                }
                asToggleValidateThroughClass();
                break;
            case "actionAddTanka2":
                //単価追加ボタン（２価）
                $priceRow3.removeClass("display-none");
                $priceItem3.removeClass("display-none");
                $spanControl.attr("colSpan", 4);
                $tankaAddButton_2.addClass("visibility-hidden");
                $settingFlag3.val("1");
                asToggleValidateThroughClass();
                break;
            case "actionDeleteTanka2":
                //単価削除ボタン（２価）
                if ($("#isUsed2Price").val() === "1") {
                    alert("店舗・地区設定されているので、単価２は削除できません。");
                } else {
                    if (confirm("単価２を" + getAspitMessage(CODE_CONFIRM_DELETE))) {
                        $("#honbuTanka2, #tenpoTanka2, #newHonbuTanka2, #newTenpoTanka2").val("").trigger("change");
                        $("#honbuTanka2Label, #tenpoTanka2Label, #newHonbuTanka2Label, #newTenpoTanka2Label").html("");
                        $("#tenpoTankaKubun2, #newTenpoTankaKubun2").val("2");
                        $tankaAddButton_1.removeClass("visibility-hidden");
                        $tankaDeleteButton_2.addClass("visibility-hidden");
                        $priceRow2.find(".validate-alert").remove();
                        $settingFlag2.val("0");
                        if ($priceRow3.hasClass("display-none")) {
                            $priceRow2.addClass("display-none");
                            $priceItem2.addClass("display-none");
                            $spanControl.attr("colSpan", 3);
                        } else {
                            $priceRow2.find("input, textarea, select").prop("disabled", true);
                        }
                        asToggleValidateThroughClass();
                    }
                }
                break;
            case "actionDeleteTanka3":
                //単価削除ボタン（３価）
                if ($("#isUsed3Price").val() === "1") {
                    alert("店舗・地区設定されているので、単価３は削除できません。");
                } else {
                    if (confirm("単価３を" + getAspitMessage(CODE_CONFIRM_DELETE))) {
                        $("#honbuTanka3, #tenpoTanka3, #newHonbuTanka3, #newTenpoTanka3").val("").trigger("change");
                        $("#honbuTanka3Label, #tenpoTanka3Label, #newHonbuTanka3Label, #newTenpoTanka3Label").html("");
                        $("#tenpoTankaKubun3, #newTenpoTankaKubun3").val("2");
                        $priceRow3.find(".validate-alert").remove();
                        $priceRow3.addClass("display-none");
                        $priceItem3.addClass("display-none");
                        $settingFlag3.val("0");
                        if ($priceRow2.find("input, textarea, select").prop("disabled")) {
                            $priceRow2.addClass("display-none");
                            $priceItem2.addClass("display-none");
                            $spanControl.attr("colSpan", 3);
                            $tankaAddButton_1.removeClass("visibility-hidden");
                        } else {
                            $spanControl.attr("colSpan", 3);
                            $tankaAddButton_2.removeClass("visibility-hidden");
                        }
                        asToggleValidateThroughClass();
                    }
                }
                break;
            case "img_handlingDateStart_calender":
                $(this).parent().find(".nengappi-year");
                handlingDateStart.openCalendar();
                break;
            case "img_handlingDateEnd_calender":
                $(this).parent().find(".nengappi-year");
                handlingDateEnd.openCalendar();
                break;
            case "img_handlingDateStartHanseihin_calender":
                $(this).parent().find(".nengappi-year");
                handlingDateStartHanseihin.openCalendar();
                break;
            case "img_handlingDateEndHanseihin_calender":
                $(this).parent().find(".nengappi-year");
                handlingDateEndHanseihin.openCalendar();
                break;
            case "img_newPriceBeginDate_calender":
                $(this).parent().find(".nengappi-year");
                newPriceBeginDate.openCalendar();
                break;
            case "img_newPriceBeginDateHanseihin_calender":
                $(this).parent().find(".nengappi-year");
                newPriceBeginDateHanseihin.openCalendar();
                break;
            case "img_newPriceBeginDate_TankaLayer_calender":
                $(this).parent().find(".nengappi-year");
                newPriceBeginDate_TankaLayer.openCalendar();
                break;
            case "img_newTaxKubunBeginDate_calender":
                $(this).parent().find(".nengappi-year");
                newTaxKubunBeginDate.openCalendar();
                break;
            case "img_newChangePriceBeginDate_calender":
                $(this).parent().find(".nengappi-year");
                newChangePriceBeginDate.openCalendar();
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
    var functionSetDateObjParameter = function (vDateObj, vLayerLevel) {
        vDateObj.minYear = MIN_YEAR;
        vDateObj.maxYear = MAX_YEAR;
        vDateObj.layerLevel = vLayerLevel;
        vDateObj.choiceCallback = function () {
            $("#" + vDateObj.idPrefix + "_Y").trigger("change");
        };
    };
    handlingDateStart = aspit.getDateObj("handlingDateStart", "取扱開始日");
    functionSetDateObjParameter(handlingDateStart, 1);
    handlingDateEnd = aspit.getDateObj("handlingDateEnd", "取扱終了日");
    functionSetDateObjParameter(handlingDateEnd, 1);
    handlingDateStartHanseihin = aspit.getDateObj("handlingDateStartHanseihin", "半製品取扱開始日");
    functionSetDateObjParameter(handlingDateStartHanseihin, 1);
    handlingDateEndHanseihin = aspit.getDateObj("handlingDateEndHanseihin", "半製品取扱終了日");
    functionSetDateObjParameter(handlingDateEndHanseihin, 1);
    newPriceBeginDate = aspit.getDateObj("newPriceBeginDate", "新単価開始日");
    functionSetDateObjParameter(newPriceBeginDate, 1);
    newPriceBeginDate_TankaLayer = aspit.getDateObj("newPriceBeginDate_TankaLayer", "新単価開始日");
    functionSetDateObjParameter(newPriceBeginDate_TankaLayer, 2);
    newPriceBeginDateHanseihin = aspit.getDateObj("newPriceBeginDateHanseihin", "新半製品単価開始日");
    functionSetDateObjParameter(newPriceBeginDateHanseihin, 1);
    newTaxKubunBeginDate = aspit.getDateObj("newTaxKubunBeginDate", "新消費税区分開始日");
    functionSetDateObjParameter(newTaxKubunBeginDate, 1);
    newChangePriceBeginDate = aspit.getDateObj("newChangePriceBeginDate", "振替新単価開始日");
    functionSetDateObjParameter(newChangePriceBeginDate, 1);

    /*--------------------
     * その他イベント割り当て
     */
    //日付関係
    $(document).on("change", "#handlingDateStart_Y, #handlingDateStart_M, #handlingDateStart_D", function () {
        handlingDateStart.setWeekName();
    });
    $(document).on("change", "#handlingDateEnd_Y, #handlingDateEnd_M, #handlingDateEnd_D", function () {
        handlingDateEnd.setWeekName();
    });
    $(document).on("change", "#handlingDateStartHanseihin_Y, #handlingDateStartHanseihin_M, #handlingDateStartHanseihin_D", function () {
        handlingDateStartHanseihin.setWeekName();
    });
    $(document).on("change", "#handlingDateEndHanseihin_Y, #handlingDateEndHanseihin_M, #handlingDateEndHanseihin_D", function () {
        handlingDateEndHanseihin.setWeekName();
    });
    $(document).on("change", "#newPriceBeginDate_Y, #newPriceBeginDate_M, #newPriceBeginDate_D", function () {
        newPriceBeginDate.setWeekName();
        //単価終了日の変更（新単価開始日の前日）
        var xMoment = new moment(aspit.getDateByPrefix("newPriceBeginDate"));
        if (xMoment.isValid()) {
            xMoment.subtract(1, "days");
            $("#currentPriceFinishDateLabel").html(xMoment.format("YYYY月MM月DD日まで適用されます"));
        }
    });
    $(document).on("change", "#newPriceBeginDateHanseihin_Y, #newPriceBeginDateHanseihin_M, #newPriceBeginDateHanseihin_D", function () {
        newPriceBeginDateHanseihin.setWeekName();
    });
    $(document).on("change", "#newPriceBeginDate_TankaLayer_Y, #newPriceBeginDate_TankaLayer_M, #newPriceBeginDate_TankaLayer_D", function () {
        newPriceBeginDate_TankaLayer.setWeekName();
        //単価終了日の変更（新単価開始日の前日）
        var xMoment = new moment(aspit.getDateByPrefix("newPriceBeginDate_TankaLayer"));
        if (xMoment.isValid()) {
            xMoment.subtract(1, "days");
            $("#currentPriceFinishDateLabel_TankaLayer").html(xMoment.format("YYYY月MM月DD日まで適用されます"));
        }
    });
    $(document).on("change", "#newTaxKubunBeginDate_Y, #newTaxKubunBeginDate_M, #newTaxKubunBeginDate_D", function () {
        newTaxKubunBeginDate.setWeekName();
    });
    $(document).on("change", "#newChangePriceBeginDate_Y, #newChangePriceBeginDate_M, #newChangePriceBeginDate_D", function () {
        newChangePriceBeginDate.setWeekName();
    });
    //入力チェック
    $(document).on("change", "input, select, textarea", function () {
        asValidateInput($(this), "normal");
    });
    //タブ切り替え処理
    $(document).on("click", ".criteria-tab-item-off", function () {
        asOnClickTab(this);
    });
    //業者食材CD変更時の自動付番
    $(document).on("change", "#gyoshaShokuzaiCodeInput", function () {
        if (registerRule["autoNumberKubun"] === "3" && ["10", "11"].indexOf($("#hidShoriMode").val()) !== -1) {
            aspit.openLoadingWait();
            dfdGetMasterData(false).always(aspit.closeLoadingWait);
        }
    });
    //企業食材名称→仕入先食材名称の同期
    $(document).on("blur", "#kigyoShokuzaiName", function () {
        var $gyoshaShokuzaiName = $("#gyoshaShokuzaiNameInput");
        if ($gyoshaShokuzaiName.val() === "") {
            $gyoshaShokuzaiName.val($(this).val()).trigger("change");
        }
        var $kigyoShokuzaiKana = $("#kigyoShokuzaiKana");
        if ($kigyoShokuzaiKana.is(":focus")) {
            $kigyoShokuzaiKana.trigger("blur");
            aspit.setFocus($kigyoShokuzaiKana);
        } else {
            $kigyoShokuzaiKana.trigger("blur");
        }
    });
    $(document).on("blur", "#kigyoShokuzaiKana", function () {
        var $gyoshaShokuzaiKana = $("#gyoshaShokuzaiKanaInput");
        if ($gyoshaShokuzaiKana.val() === "") {
            $gyoshaShokuzaiKana.val($(this).val()).trigger("change");
        }
    });
    //本部単価→店舗単価の同期
    $(document).on("blur", "#honbuTanka, #honbuTanka2, #honbuTanka3, #newHonbuTanka, #newHonbuTanka2, #newHonbuTanka3, #newHonbuTanka_TankaLayer, #newHonbuTanka2_TankaLayer, #newHonbuTanka3_TankaLayer", function () {
        var tenpoTankaId = "#" + ($(this).prop("id").indexOf("new") !== -1 ? $(this).prop("id").replace("Honbu", "Tenpo") : $(this).prop("id").replace("honbu", "tenpo"));
        var tenpoTankaKubunId = tenpoTankaId.replace("Tanka", "TankaKubun");
        if (kigyoShiiresaki["tenpoTankaForceApplyKubun"] === "1") {
            //店舗単価強制自動反映区分 = 1 のとき、店舗単価の入力値によらず店舗単価の同期と店舗単価区分を固定金額に変更
            $(tenpoTankaId).val($(this).val()).trigger("change");
            $(tenpoTankaKubunId).val("2").trigger("change");
        } else {
            if (($(tenpoTankaId).val() === "" || $(tenpoTankaId).val() === "0.00") && $(tenpoTankaKubunId).val() === "2") {
                //上記以外の場合、店舗単価の入力値が 0 または 未入力 かつ 店舗単価区分が固定金額 であれば単価同期
                $(tenpoTankaId).val($(this).val()).trigger("change");
            }
        }
    });
    //却下・差し戻し理由の入力チェック
    $(document).on("change", "#reasonText, #reasonSelect", function () {
        if (!aspit.isValidMaxLength($(this).val(), 300)) {
            $("#reasonValidateAlert").removeClass("display-none");
        } else {
            $("#reasonValidateAlert").addClass("display-none");
        }
    });
    //編集フラグの有効化
    $(document).on("change", "#inputForm input, #inputForm select, #inputForm textarea", function () {
        isModified_meisaiForm = true;
        if ([
            "kigyoShokuzaiName",
            "kigyoShokuzaiKana",
            "daibunruiCode",
            "chubunruiCode"
        ].indexOf($(this).prop("id")) !== -1) {
            if ((tradeSetting["hacchuKubun"] - 0) > 2) {
                //企業項目は仕入先発注区分 > 2 の場合のみ業者企業食材の更新が必要になる
                isModified_meisaiForm_forGyosha = true;
            }
        } else if ([
            "shiireKubun",
            "expensesKubun",
            "tanabanCode",
            "brandKubun",
            "jishaKanriItem",
            "lossKanriTargetKubun",
            "kowakeTargetFlag"
        ].indexOf($(this).prop("name")) === -1 && !$("#criteriaTabContent_base").hasClass("display-none")) {
            //企業側にしか持っていない項目以外の変更で業者企業食材の更新フラグをたてる
            isModified_meisaiForm_forGyosha = true;
        }
    });

    //食材/半製品切り替え
    $(document).on("change", "#hanseihinKubun", asToggleShokuzaiHanseihinInput);

    /**
     * 単価指定方法の変更に伴う計算処理
     */
    $(document).on("change", "#honbuTanka, #tenpoTanka, #tenpoTankaKubun", function () {
        $("#tenpoPrice").html(priceCalculation("#honbuTanka", "#tenpoTanka", "#tenpoTankaKubun"));
    });
    $(document).on("change", "#honbuTanka2, #tenpoTanka2, #tenpoTankaKubun2", function () {
        $("#tenpoPrice2").html(priceCalculation("#honbuTanka2", "#tenpoTanka2", "#tenpoTankaKubun2"));
    });
    $(document).on("change", "#honbuTanka3, #tenpoTanka3, #tenpoTankaKubun3", function () {
        $("#tenpoPrice3").html(priceCalculation("#honbuTanka3", "#tenpoTanka3", "#tenpoTankaKubun3"));
    });
    $(document).on("change", "#newHonbuTanka, #newTenpoTanka, #newTenpoTankaKubun", function () {
        $("#newTenpoPrice").html(priceCalculation("#newHonbuTanka", "#newTenpoTanka", "#newTenpoTankaKubun"));
    });
    $(document).on("change", "#newHonbuTanka2, #newTenpoTanka2, #newTenpoTankaKubun2", function () {
        $("#newTenpoPrice2").html(priceCalculation("#newHonbuTanka2", "#newTenpoTanka2", "#newTenpoTankaKubun2"));
    });
    $(document).on("change", "#newHonbuTanka3, #newTenpoTanka3, #newTenpoTankaKubun3", function () {
        $("#newTenpoPrice3").html(priceCalculation("#newHonbuTanka3", "#newTenpoTanka3", "#newTenpoTankaKubun3"));
    });
    /**
     * 単価指定方法の変更に伴う計算処理（単価設定レイヤ）
     */
    $(document).on("change", "#newHonbuTanka_TankaLayer, #newTenpoTanka_TankaLayer, #newTenpoTankaKubun_TankaLayer", function () {
        $("#newTenpoPrice_TankaLayer").html(priceCalculation("#newHonbuTanka_TankaLayer", "#newTenpoTanka_TankaLayer", "#newTenpoTankaKubun_TankaLayer"));
    });
    $(document).on("change", "#newHonbuTanka2_TankaLayer, #newTenpoTanka2_TankaLayer, #newTenpoTankaKubun2_TankaLayer", function () {
        $("#newTenpoPrice2_TankaLayer").html(priceCalculation("#newHonbuTanka2_TankaLayer", "#newTenpoTanka2_TankaLayer", "#newTenpoTankaKubun2_TankaLayer"));
    });
    $(document).on("change", "#newHonbuTanka3_TankaLayer, #newTenpoTanka3_TankaLayer, #newTenpoTankaKubun3_TankaLayer", function () {
        $("#newTenpoPrice3_TankaLayer").html(priceCalculation("#newHonbuTanka3_TankaLayer", "#newTenpoTanka3_TankaLayer", "#newTenpoTankaKubun3_TankaLayer"));
    });

    //諸口区分による表示制御
    $(document).on("change", "#shokuchiKubun", function () {
        var $soubahinSelect = $("#soubahinKubun");
        var $nPriceItems2 = $(".n-price-item-2");
        var $nPriceItems3 = $(".n-price-item-3");
        var $nPriceRow2 = $(".n-price-cell-2");
        var $nPriceRow3 = $(".n-price-cell-3");
        var $actionAddTanka = $("#actionAddTanka1");
        var xTankaSelector = $("#honbuTanka, #tenpoTanka, #newHonbuTanka, #newTenpoTanka");
        if ($(this).val() === "1") {
            //一般→諸口の場合
            if ($("#settingFlag2").val() === "1" || $("#settingFlag3").val() === "1") {
                if (confirm("「諸口」を選択の場合、複数の単価を設定することはできません。表示を削除しますがよろしいですか？")) {
                    var xNPriceTankaSelector = "#honbuTanka2, #honbuTanka3, #newHonbuTanka2, #newHonbuTanka3";
                    xNPriceTankaSelector += ", #tenpoTanka2, #tenpoTanka3, #newTenpoTanka2, #newTenpoTanka3";
                    var xNPriceTankaKubunSelector = "#tenpoTankaKubun2, #tenpoTankaKubun3, #newTenpoTankaKubun2, #newTenpoTankaKubun3";
                    //N価の無効化
                    $("#settingFlag2, #settingFlag3").val("0");
                    $nPriceItems2.addClass("display-none");
                    $nPriceItems3.addClass("display-none");
                    $nPriceRow2.find(xNPriceTankaSelector + ", #memo2, #memo3").val("");
                    $nPriceRow3.find(xNPriceTankaSelector + ", #memo2, #memo3").val("");
                    $nPriceRow2.find(xNPriceTankaKubunSelector).val("2");
                    $nPriceRow3.find(xNPriceTankaKubunSelector).val("2");
                    $nPriceRow2.find("#hacchuUnit2, #hacchuUnit3").val("-1");
                    $nPriceRow3.find("#hacchuUnit2, #hacchuUnit3").val("-1");
                    $nPriceRow2.find("#irisu2, #irisu3").val("1.000");
                    $nPriceRow3.find("#irisu2, #irisu3").val("1.000");
                    $nPriceRow2.find(".validate-alert").remove();
                    $nPriceRow3.find(".validate-alert").remove();
                    $nPriceRow2.addClass("display-none");
                    $nPriceRow3.addClass("display-none");
                    $("#nPriceHeaderRow").addClass("display-none");
                    //単価の入力チェック実施
                    $(xTankaSelector).each(function () {
                        asValidateInput($(this), "normal");
                    });
                } else {
                    $(this).val("0");
                }
            } else {
                //単価の入力チェック実施
                $(xTankaSelector).each(function () {
                    asValidateInput($(this), "normal");
                });
            }
            //相場品セレクトの非活性化（相場品区分を使用しない場合、入力チェックＮＧ回避のため相場品区分を初期化）
            if (kigyoShiiresaki["soubahinUseKubun"] === "0") {
                $soubahinSelect.val("0").trigger("change");
            }
            $soubahinSelect.prop("disabled", true);
            $actionAddTanka.addClass("visibility-hidden");
        } else {
            //諸口→一般の場合、相場品セレクトの活性化、N価の有効化
            $soubahinSelect.prop("disabled", false);
            if (tradeSetting["nPriceUseKubun"] === "1") {
                if ($("#settingFlag2").val() !== "1") {
                    $actionAddTanka.removeClass("visibility-hidden");
                    $("#nPriceHeaderRow").removeClass("display-none");
                }
            }
            //単価の入力チェック実施
            $(xTankaSelector).each(function () {
                asValidateInput($(this), "normal");
            });
        }
        //単価項目の入力チェック有効/無効切替
        asToggleValidateThroughClass();
    });

    // 配送パターン入力欄の活性/非活性
    $(document).on("change", "#deliveryBumonCode", function () {
        if ($(this).val() === "9999") {
            $("#deliveryKubun").val("1");
        } else {
            $("#deliveryKubun").val("0");
        }
        changeDeliveryBumon($(this).val() !== "0");
        let selectedText = $(this).find("option:selected").text();
        $("input[name='deliveryBumonName']").val(selectedText);
    });

    //調理単位にフォーカスが当たったかどうか
    $(document).on("focus", "#cookUnitCode", function () {
        isFocused_cookUnitCode = true;
    });

    //単価単位（在庫単位）のチェンジイベント（食材）
    $(document).on("change", "#tankaUnit, #tankaUnitHanseihin", function () {
        var $zaikoUnit = $("#zaikoUnit");
        if ($(this).prop("id") === "tankaUnit") {
            //食材入力状態でなければスルー
            if ($("#hanseihinKubun").val() === "1") {
                return;
            }
            //食材のとき、単価単位と在庫単位が異なれば警告メッセージ表示
            if ($(this).val() !== $zaikoUnit.val() && $zaikoUnit.val() !== "-1") {
                $("#zaikoUnitCaution").removeClass("display-none");
            } else {
                $("#zaikoUnitCaution").addClass("display-none");
            }
        } else {
            //半製品入力状態でなければスルー
            if ($("#hanseihinKubun").val() !== "1") {
                return;
            }
            //半製品のとき、単価単位の変更は在庫単位にも反映する
            $zaikoUnit.val($(this).find("option:selected").val());
        }
        //新規モード かつ 調理倍率 = 1.000 かつ 調理単位に1度もフォーカスが当たっていない
        //上記条件を満たす場合、基本情報タブの単価単位とレシピタブの調理単位を同期する
        if (["10", "11", "13"].indexOf($("#hidShoriMode").val()) !== -1 && $("#cookRate").val() === "1.000" && !isFocused_cookUnitCode) {
            $("#cookUnitCode").val($(this).val());
        }
    });
    $(document).on("change", "#zaikoUnit", function () {
        //半製品の単価単位と同期、タブごとの基本情報更新
        var $selectedOption = $(this).find("option:selected");
        $("#tankaUnitHanseihin").val($selectedOption.val()).trigger("change");
        $("#tankaUnitHanseihinLabel").text($selectedOption.text());
        asUpdateOtherTabInformation();
        //半製品でない場合、単価単位と在庫単位が異なれば警告メッセージ表示
        if ($("#hanseihinKubun").val() !== "1" && !$(this).prop("disabled")) {
            if ($("#tankaUnit").val() !== $(this).val() && $(this).val() !== "-1") {
                $("#zaikoUnitCaution").removeClass("display-none");
            } else {
                $("#zaikoUnitCaution").addClass("display-none");
            }
        } else {
            $("#zaikoUnitCaution").addClass("display-none");
        }
    });

    //調理単位使用区分の切替
    $(document).on("change", "#cookUnitUseKubun2, #cookUnitUseKubun3", function () {
        var $xCookInfo = $(".cook-info-" + $(this).prop("id").substr(-1));
        if ($(this).prop("checked")) {
            $xCookInfo.find(".required-icon").removeClass("display-none");
        } else {
            $xCookInfo.find(".required-icon").addClass("display-none");
        }
        //入力チェックの実施
        $xCookInfo.find("input, select").trigger("change");
    });

    //説明用レイヤーの表示
    $(document).on("click", ".click-caution, .click-information", function () {
        asOpenInformationLayer($(this));
    });
    //說明用レイヤーの非表示
    $(document).on(aspit.isTablet() ? "touchend" : "click", "#actionCloseLayer_information", function () {
        asCloseInformationLayer();
    });
    $("#layerInformationBackground").click(function () {
        asCloseInformationLayer();
    });
    $(document).on("change", "#chubunruiCode", function () {
        //中分類名称の反映
        $("#chubunruiName").val($(this).val() !== "" ? $(this).find("option:checked").text() : "");
    });
    $(document).on("change", "#reasonText", function () {
        //入力値をラベル表示用にセット
        $("#reasonReferLabel").html(aspit.lfToBr($(this).val()));
    });
    $(document).on("change", "#reasonSelect", function () {
        //却下理由セレクトからテキストエリアに反映
        $("#reasonText").val($(this).val()).trigger("change");
    });

    return true;

}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書き★
 *
 * @param vResetType base, recipe, delivery のいずれか（初期表示時はundefined）
 */
function asInitialize(vResetType) {
    if (vResetType) {
        //タブごとのリセット処理
        aspit.openLoadingWait();
        var xTabId = "#criteriaTabContent_" + vResetType;
        $(xTabId).find("input, select, textarea").each(function () {
            aspit.log($(this).prop("tagName") + " : " + $(this).prop("id") + " : " + $(this).prop("name"));
            //値のリセットとエラーメッセージの除去
            if ($(this).is("input[type=radio]")) {
                $("input[name=" + $(this).prop("name") + "]").val([defaultFormData[$(this).prop("name")]]);
            } else if ($(this).is("input[type=checkbox]")) {
                $(this).prop("checked", defaultFormData[$(this).prop("id")] === "1");
            } else {
                $(this).val(defaultFormData[$(this).prop("id")]);
            }
            $(this).parent().find(".validate-alert").remove();
        });
        $(xTabId).find("input").each(function () {
            asValidateInput($(this), "numeric");
        });
        var $addNewPriceFlag = $("#addNewPriceFlag");
        $addNewPriceFlag.val(defaultFormData["addNewPriceFlag"]);
        switch (vResetType) {
            case "base":
                //基本情報タブ
                if (aspit.getDateByPrefix("newPriceBeginDate") === "") {
                    //新単価の設定が無ければボタン表示を戻す
                    $("#newPriceBeginDateRow, #newTankaRow").addClass("display-none");
                    $("#newPriceSettingRow").removeClass("display-none");
                    $(".new-price-item").addClass("display-none");
                }
                if (aspit.getDateByPrefix("newPriceBeginDateHanseihin") === "") {
                    //新単価の設定が無ければボタン表示を戻す（半製品）
                    $("#newPriceBeginDateRowHanseihin, #newTankaRowHanseihin").addClass("display-none");
                    $("#newPriceSettingRowHanseihin").removeClass("display-none");
                    $(".new-price-item-hanseihin").addClass("display-none");
                }
                if (aspit.getDateByPrefix("newTaxKubunBeginDate") === "") {
                    //新消費税区分の設定が無ければボタン表示に戻す
                    $("#newTaxKubunBeginDateRow, #newTaxKubunRow").addClass("display-none");
                    $("#newTaxSettingRow").removeClass("display-none");
                }
                //N価の表示リセット
                var $nPriceRow2 = $(".n-price-cell-2");
                var $nPriceItem2 = $(".n-price-item-2");
                if (defaultFormData["settingFlag2"] === "1") {
                    $nPriceRow2.removeClass("display-none").find("input, textarea, select").prop("disabled", false);
                    $nPriceItem2.removeClass("display-none").find("input, textarea, select").prop("disabled", false);
                    $("#actionAddTanka1").addClass("visibility-hidden");
                    $("#actionDeleteTanka2").removeClass("visibility-hidden");
                } else {
                    $nPriceRow2.addClass("display-none");
                    $nPriceItem2.addClass("display-none");
                    $("#actionAddTanka1").removeClass("visibility-hidden");
                    $("#actionDeleteTanka2").addClass("visibility-hidden");
                }
                if (defaultFormData["settingFlag3"] === "1") {
                    if ($nPriceRow2.hasClass("display-none")) {
                        $nPriceRow2.removeClass("display-none").find("input, textarea, select").prop("disabled", true);
                        $nPriceItem2.removeClass("display-none").find("input, textarea, select").prop("disabled", true);
                    }
                    $(".n-price-cell-3").removeClass("display-none");
                    $(".n-price-item-3").removeClass("display-none");
                    $("#actionAddTanka2").addClass("visibility-hidden");
                    $("#actionDeleteTanka3").removeClass("visibility-hidden");
                } else {
                    $(".n-price-cell-3").addClass("display-none");
                    $(".n-price-item-3").addClass("display-none");
                    $("#actionAddTanka2").removeClass("visibility-hidden");
                    $("#actionDeleteTanka3").addClass("visibility-hidden");
                }
                //2価の列が非表示（非活性）のとき、単価追加ボタンの表示
                if ($nPriceRow2.find("input:disabled").length > 0 ||
                    $(".n-price-cell-2:visible").length === 0) {
                    $("#actionAddTanka1").removeClass("visibility-hidden");
                }
                //単価をラベル表示に戻し、『新たな単価を設定する』ボタンを表示する
                $(".toggle-mode-label").removeClass("display-none");
                $(".toggle-mode-input").addClass("display-none");
                $("#newPriceBeginDate_Y").trigger("change");
                if ($addNewPriceFlag.val() === "0") {
                    $("#actionSettingNewPriceLayer").removeClass("visibility-hidden");
                }
                //単価の入力値をラベル値に反映する
                asSetTankaLabelByInputData();
                //添付ファイル名、追加配送パターン名のリセット
                $("#fileName1").text($("#hiddenFileName1").val());
                $("#fileName2").text($("#hiddenFileName2").val());
                $("#fileName3").text($("#hiddenFileName3").val());
                $("#fileName1Hanseihin").text($("#hiddenFileName1Hanseihin").val());
                $("#fileName2Hanseihin").text($("#hiddenFileName2Hanseihin").val());
                $("#fileName3Hanseihin").text($("#hiddenFileName3Hanseihin").val());
                $("#addDeliveryPatternCode").text($("#hiddenAddDeliveryPatternName").val());
                break;
            case "delivery":
                //配送部門情報タブ
                if (aspit.getDateByPrefix("newChangePriceBeginDate") === "") {
                    //新振替単価の設定が無ければボタン表示に戻す
                    $("#deliveryNewPriceDateRow, #deliveryNewPriceValueRow").addClass("display-none");
                    $("#deliveryNewPriceSettingRow").removeClass("display-none");
                    //追加配送パターン名のリセット
                    $("#addHonbuDeliveryPatternCode").text($("#hiddenAddHonbuDeliveryPatternName").val());
                }
        }
        asInitializeItem(vResetType);
    } else {
        //ヘッダ部の表示初期化
        $("#messageContainer, #completePhaseTextButtonArea, #errorDeliveryPatternTableContainer, #completeMessageArea").addClass("display-none");
        //食材情報表示
        asLoadShokuzai(aspit.getFormData(requestForm, null, null));
    }
}

/**
 * 食材画面表示後の初期処理
 */
function asInitializeItem(vResetType) {
    var xShoriPhase = $("#shoriPhase").val();
    var $multiShiiresakiCode = $("#multi_shiiresakiCode");
    //完了ボタン非表示化
    $(".shokuzai-action-button").addClass("display-none");
    if (xShoriPhase === "2" && $multiShiiresakiCode.length > 0) {
        //確認画面のとき、複数業者CD、業者食材CDデータがあれば警告表示
        var xMessage = "登録済み企業食材：[" + $("#kigyoShokuzaiCode").val() + "]" + $("#multi_kigyoShokuzaiName").val() + "\n";
        xMessage += "登録済み仕入先：[" + $multiShiiresakiCode.val() + "]" + $("#multi_shiiresakiName").val() + "\n";
        xMessage += "登録済み仕入先食材：[" + $("#multi_gyoshaShokuzaiCode").val() + "]" + $("#multi_gyoshaShokuzaiName").val() + "\n";
        $("#multiGyoshaKigyoShokuzaiCaution").html(aspit.lfToBr(xMessage));
        $("#multiGyoshaKigyoShokuzaiCautionArea").removeClass("display-none");
    } else {
        $("#multiGyoshaKigyoShokuzaiCautionArea").addClass("display-none");
    }
    //新単価、新消費税率の設定がある場合は最初から表示する
    if (aspit.getDateByPrefix("newChangePriceBeginDate") !== "") {
        $("#deliveryNewPriceDateRow, #deliveryNewPriceValueRow").removeClass("display-none");
        $("#deliveryNewPriceSettingRow").addClass("display-none");
    }
    if (aspit.getDateByPrefix("newTaxKubunBeginDate") !== "") {
        $("#newTaxKubunBeginDateRow, #newTaxKubunRow").removeClass("display-none");
        $("#newTaxSettingRow").addClass("display-none");
    }
    //フリガナ自動入力
    $.fn.autoKana("#kigyoShokuzaiName", "#kigyoShokuzaiKana", {
        katakana: true  //true：カタカナ、false：ひらがな（デフォルト）
    });
    $.fn.autoKana("#gyoshaShokuzaiNameInput", "#gyoshaShokuzaiKanaInput", {
        katakana: true  //true：カタカナ、false：ひらがな（デフォルト）
    });
    $.fn.autoKana("#kikakuNameInput", "#kikakuKanaInput", {
        katakana: true  //true：カタカナ、false：ひらがな（デフォルト）
    });
    //フリガナの半角ｶﾅ変換
    var search = [
        "ア", "イ", "ウ", "エ", "オ", "カ", "キ", "ク", "ケ", "コ", "サ", "シ", "ス", "セ", "ソ", "タ", "チ", "ツ", "テ", "ト"
        , "ナ", "ニ", "ヌ", "ネ", "ノ", "ハ", "ヒ", "フ", "ヘ", "ホ", "マ", "ミ", "ム", "メ", "モ", "ヤ", "ヰ", "ユ", "ヱ", "ヨ"
        , "ラ", "リ", "ル", "レ", "ロ", "ワ", "ヲ", "ン", "ガ", "ギ", "グ", "ゲ", "ゴ", "ザ", "ジ", "ズ", "ゼ", "ゾ"
        , "ダ", "ヂ", "ヅ", "デ", "ド", "バ", "ビ", "ブ", "ベ", "ボ", "パ", "ピ", "プ", "ペ", "ポ"
        , "ァ", "ィ", "ゥ", "ェ", "ォ", "ャ", "ュ", "ョ", "ッ", "ー", "　"
    ];
    var replace = [
        "ｱ", "ｲ", "ｳ", "ｴ", "ｵ", "ｶ", "ｷ", "ｸ", "ｹ", "ｺ", "ｻ", "ｼ", "ｽ", "ｾ", "ｿ", "ﾀ", "ﾁ", "ﾂ", "ﾃ", "ﾄ"
        , "ﾅ", "ﾆ", "ﾇ", "ﾈ", "ﾉ", "ﾊ", "ﾋ", "ﾌ", "ﾍ", "ﾎ", "ﾏ", "ﾐ", "ﾑ", "ﾒ", "ﾓ", "ﾔ", "ｲ", "ﾕ", "ｴ", "ﾖ"
        , "ﾗ", "ﾘ", "ﾙ", "ﾚ", "ﾛ", "ﾜ", "ｦ", "ﾝ", "ｶﾞ", "ｷﾞ", "ｸﾞ", "ｹﾞ", "ｺﾞ", "ｻﾞ", "ｼﾞ", "ｽﾞ", "ｾﾞ", "ｿﾞ"
        , "ﾀﾞ", "ﾁﾞ", "ﾂﾞ", "ﾃﾞ", "ﾄﾞ", "ﾊﾞ", "ﾋﾞ", "ﾌﾞ", "ﾍﾞ", "ﾎﾞ", "ﾊﾟ", "ﾋﾟ", "ﾌﾟ", "ﾍﾟ", "ﾎﾟ"
        , "ｧ", "ｨ", "ｩ", "ｪ", "ｫ", "ｬ", "ｭ", "ｮ", "ｯ", "ｰ", " "
    ];
    $("#kigyoShokuzaiKana, #gyoshaShokuzaiKanaInput, #kikakuKanaInput").off("change").on("change", function () {
        var hankakuKana = "";
        for (var idx = 0; idx < $(this).val().length; idx++) {
            var char = $(this).val().charAt(idx);
            var index = search.indexOf(char);
            if (index !== -1) {
                hankakuKana += replace[index];
            } else {
                hankakuKana += char;
            }
        }
        $(this).val(hankakuKana);
    });
    //店舗売価の計算（店舗単価適用区分のチェンジイベント発火）
    $("#tenpoTankaKubun, #tenpoTankaKubun2, #tenpoTankaKubun3, #newTenpoTankaKubun, #newTenpoTankaKubun2, #newTenpoTankaKubun3, #changePriceKubun, #newChangePriceKubun").trigger("change");

    //新単価開始日がセットされている場合、新単価情報を表示する
    var $newPriceBeginDate_Gyosha = $("#newPriceBeginDate_Gyosha");
    if (aspit.getDateByPrefix("newPriceBeginDate") !== "" || ($newPriceBeginDate_Gyosha.length > 0 && $newPriceBeginDate_Gyosha.val() !== "")) {
        //新規登録の場合はボタン押下イベントで表示制御する
        var actionSettingNewPrice = $("#actionSettingNewPrice");
        if (actionSettingNewPrice.length) {
            actionSettingNewPrice.trigger("click");
        } else {
            $(".new-price-item").removeClass("display-none");
        }
    }
    if (aspit.getDateByPrefix("newPriceBeginDateHanseihin") !== "") {
        //新規登録の場合はボタン押下イベントで表示制御する
        var actionSettingNewPriceHanseihin = $("#actionSettingNewPriceHanseihin");
        if (actionSettingNewPriceHanseihin.length) {
            actionSettingNewPriceHanseihin.trigger("click");
        } else {
            $(".new-price-item-hanseihin").removeClass("display-none");
        }
    }

    //「新たに設定した単価を修正する」ボタンは初期非表示
    $("#actionSettingRenewPriceLayer").hide();

    //レシピ情報、配送部門情報タブに基本情報のデータをコピー
    asUpdateOtherTabInformation();

    //曜日セット
    handlingDateStart.setWeekName();
    handlingDateEnd.setWeekName();
    handlingDateStartHanseihin.setWeekName();
    handlingDateEndHanseihin.setWeekName();
    newPriceBeginDate.setWeekName();
    newPriceBeginDateHanseihin.setWeekName();
    newTaxKubunBeginDate.setWeekName();
    newChangePriceBeginDate.setWeekName();

    if (xShoriPhase === "1") {
        if (vResetType) {
            if (vResetType === "base") {
                //企業名称→
                //大分類→中分類→中分類の初期値選択
                //仕入先→配送ﾊﾟﾀｰﾝ
                //企業名セレクトボックス変更時制御
                //マスタデータの取得、表示制御
                //食材承認ルート
                dfd_kigyo().then(function () {
                    jQuery.when(dfd_daibunrui().then(dfd_chubunrui),
                        dfd_shiiresaki().then(function () {
                            return jQuery.when(dfd_deliveryPattern());
                        })).always(function () {
                        if (IS_SVR) {
                            return getOnChangeKigyo();
                        }
                    }).always(function () {
                        return dfdGetMasterData(true);
                    }).always(function () {
                        return dfd_shoninRoute();
                    })
                        .always(function () {
                            var $chubunruiOptions = $("#chubunruiCode").find("option");
                            if ($chubunruiOptions.length === 1 && $("#daibunruiCode").val() !== "0") {
                                //「中分類を選択してください」しか無い場合は、「無し」に文言変更
                                $chubunruiOptions.text("無し");
                            }
                            aspit.closeLoadingWait();
                        });
                });
            } else if (vResetType === "recipe") {
                aspit.closeLoadingWait();
            } else if (vResetType === "delivery") {
                changeDeliveryBumon(false);
                aspit.closeLoadingWait();
            }
        } else {
            /*--------------------
             * セレクトボックスDeferredインタフェース作成
             */
            //criteriaFactory
            const kigyoCriteriaFactory = function () {
                let defaultValue = $("#initialKigyoCode").val();
                return {
                    "defaultValue": defaultValue
                };
            };
            var daibunruiCriteriaFactory = function () {
                let kigyoCode = IS_SVR ? $("#kigyo").val() : $("#initialKigyoCode").val();
                var defaultValue = $("#initialDaibunruiCode").val();
                let criteria = {
                    "kigyoCode": kigyoCode,
                    "fixOnly": (IS_SVR && kigyoCode === "0")
                };

                if (defaultValue && defaultValue !== "" && defaultValue !== "0") {
                    criteria.defaultValue = defaultValue;
                }
                return criteria;
            };
            var chubunruiCriteriaFactory = function () {
                let kigyoCode = IS_SVR ? $("#kigyo").val() : $("#initialKigyoCode").val();
                var daibunruiCode = $("#daibunruiCode").val();
                var defaultValue = $("#initialChubunruiCode").val();
                return {
                    "kigyoCode": kigyoCode,
                    "daibunruiCode": daibunruiCode,
                    "defaultValue": defaultValue,
                    "fixOnly": daibunruiCode === "0",
                };
            };
            var shiiresakiCriteriaFactory = function () {
                let kigyoCode = IS_SVR ? $("#kigyo").val() : $("#initialKigyoCode").val();
                var defaultValue = $("#initialShiiresakiCode").val();
                let criteria = {
                    "kigyoCode": kigyoCode,
                    "fixOnly": (IS_SVR && kigyoCode === "0")
                };
                if (defaultValue && defaultValue !== "" && defaultValue !== "0") {
                    criteria.defaultValue = defaultValue;
                }
                return criteria;
            };
            var deliveryPatternCriteriaFactory = function () {
                let kigyoCode = IS_SVR ? $("#kigyo").val() : $("#initialKigyoCode").val();
                var shiiresakiCode = $("#shiiresakiCode").val();
                var defaultValue = $("#initialDeliveryPatternCode").val();
                return {
                    "kigyoCode": kigyoCode,
                    "shiiresakiCode": shiiresakiCode,
                    "defaultValue": defaultValue,
                    "fixOnly": shiiresakiCode === "0"
                };
            };
            const shoninRouteCriteriaFactory = () => {
                const kigyoCode = IS_SVR ? $("#kigyo").val() : $("#initialKigyoCode").val();
                const shiiresakiCode = $("#shiiresakiCode").val();
                const preDataValue = $("#shoninRouteCodeInput").prop("disabled") ? [{value: "0", text: "承認ルート無し"}] : [];
                return {
                    "kigyoCode": kigyoCode,
                    "shiiresakiCode": shiiresakiCode,
                    "masterDefault": "code",
                    "preDataValue": preDataValue
                };
            };
            let tenpoCriteriaFactory = function () {
                let kigyoCode = $("#kigyo").val();
                return {
                    "kigyoCode": kigyoCode,
                    "tenpoKubun": 4
                };
            };
            var unitCriteriaFunction = function () {
                return {};
            };
            var hacchuUnitCriteriaFactory = unitCriteriaFunction;
            var tankaUnitCriteriaFactory = unitCriteriaFunction;
            var cookUnit1CriteriaFactory = unitCriteriaFunction;
            var cookUnit2CriteriaFactory = unitCriteriaFunction;
            var cookUnit3CriteriaFactory = unitCriteriaFunction;
            var honbuHacchuUnitCriteriaFactory = unitCriteriaFunction;
            var zaikoUnitCriteriaFactory = unitCriteriaFunction;
            //Deferredインタフェース
            if ($("#kigyo").prop("tagName") === "SELECT") {
                dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, "0", false, [{
                    value: "0",
                    text: "企業を選択してください"
                }]);
            } else {
                dfd_kigyo = aspit.createDummyDeferred();
            }
            if ($("#daibunruiCode").prop("tagName") === "SELECT") {
                dfd_daibunrui = aspit.createSelectboxDeferred("daibunrui", "#daibunruiCode", "code", "name", daibunruiCriteriaFactory, "0", false, [{
                    value: "0",
                    text: "大分類を選択してください"
                }]);
            } else {
                dfd_daibunrui = aspit.createDummyDeferred();
            }
            if ($("#chubunruiCode").prop("tagName") === "SELECT") {
                dfd_chubunrui = aspit.createSelectboxDeferred("chubunrui", "#chubunruiCode", "code", "name", chubunruiCriteriaFactory, "0", false, [{
                    value: "0",
                    text: "中分類を選択してください"
                }]);
            } else {
                dfd_chubunrui = aspit.createDummyDeferred();
            }
            if ($("#shiiresakiCode").prop("tagName") === "SELECT") {
                dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresaki", "#shiiresakiCode", "code", "name", shiiresakiCriteriaFactory, "0", false, [{
                    value: "0",
                    text: "仕入先を選択してください"
                }]);
            } else {
                dfd_shiiresaki = aspit.createDummyDeferred();
            }
            dfd_deliveryPattern = aspit.createSelectboxDeferred("shiiresakiDeliveryPattern", "#deliveryPatternCodeInput", "code", "name", deliveryPatternCriteriaFactory, "0", false, []);
            if ($("#shoninRouteCodeInput").length) {
                dfd_shoninRoute = aspit.createSelectboxDeferred("shokuzaiShoninRoute", "#shoninRouteCodeInput", "code", "name", shoninRouteCriteriaFactory, "0", false, []);
            } else {
                dfd_shoninRoute = aspit.createDummyDeferred();
            }
            if ($("#kigyo").length) {
                dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "code", "name", tenpoCriteriaFactory, "0", false, []);
            } else {
                dfd_tenpo = aspit.createDummyDeferred();
            }
            /*--------------------
             * 検索レイヤ表示用
             */
            aspit.addSearchLayer("kigyo", "#kigyoSearch", 1, "#kigyo", "code", "name", kigyoCriteriaFactory);
            aspit.addSearchLayer("daibunrui", "#daibunruiSearch", 1, "#daibunruiCode", "code", "name", daibunruiCriteriaFactory);
            aspit.addSearchLayer("chubunrui", "#chubunruiSearch", 1, "#chubunruiCode", "code", "name", chubunruiCriteriaFactory);
            aspit.addSearchLayer("shiiresaki", "#shiiresakiSearch", 1, "#shiiresakiCode", "code", "name", shiiresakiCriteriaFactory);
            aspit.addSearchLayer("unit", "#hacchuUnitSearch", 1, "#hacchuUnit", "code", "name", hacchuUnitCriteriaFactory);
            aspit.addSearchLayer("unit", "#hacchuUnitSearch2", 1, "#hacchuUnit2", "code", "name", hacchuUnitCriteriaFactory);
            aspit.addSearchLayer("unit", "#hacchuUnitSearch3", 1, "#hacchuUnit3", "code", "name", hacchuUnitCriteriaFactory);
            aspit.addSearchLayer("unit", "#tankaUnitSearch", 1, "#tankaUnit", "code", "name", tankaUnitCriteriaFactory);
            aspit.addSearchLayer("unit", "#tankaUnitHanseihinSearch", 1, "#tankaUnitHanseihin", "code", "name", tankaUnitCriteriaFactory);
            aspit.addSearchLayer("unit", "#cookUnitCodeSearch", 1, "#cookUnitCode", "code", "name", cookUnit1CriteriaFactory);
            aspit.addSearchLayer("unit", "#cookUnitCode2Search", 1, "#cookUnitCode2", "code", "name", cookUnit2CriteriaFactory);
            aspit.addSearchLayer("unit", "#cookUnitCode3Search", 1, "#cookUnitCode3", "code", "name", cookUnit3CriteriaFactory);
            aspit.addSearchLayer("unit", "#honbuHacchuUnitSearch", 1, "#honbuHacchuUnit", "code", "name", honbuHacchuUnitCriteriaFactory);
            aspit.addSearchLayer("unit", "#zaikoUnitSearch", 1, "#zaikoUnit", "code", "name", zaikoUnitCriteriaFactory);
            //入力フェーズの場合、セレクトボックス初期化処理→完了後、各初期処理
            $("#kigyo,#daibunruiCode, #chubunruiCode, #deliveryPatternCodeInput, #shoninRouteCodeInput").empty();
            //企業名称→
            //大分類→中分類→中分類の初期値選択
            //仕入先→配送ﾊﾟﾀｰﾝ
            //企業名セレクトボックス変更時制御
            //マスタデータの取得、表示制御
            //食材承認ルート
            dfd_kigyo().then(function () {
                jQuery.when(dfd_daibunrui().then(dfd_chubunrui),
                    dfd_shiiresaki().then(function () {
                        return jQuery.when(dfd_deliveryPattern());
                    })).always(function () {
                    if (IS_SVR) {
                        return getOnChangeKigyo();
                    }
                }).always(function () {
                    return dfdGetMasterData(true);
                }).always(function () {
                    return dfd_shoninRoute();
                })
                    .always(function () {
                        var $chubunruiOptions = $("#chubunruiCode").find("option");
                        if ($chubunruiOptions.length === 1 && $("#daibunruiCode").val() !== "0") {
                            //「中分類を選択してください」しか無い場合は、「無し」に文言変更
                            $chubunruiOptions.text("無し");
                        }
                        //表示制御
                        asInitializeItem_success();
                        asDisplayAutoNumberErrorMessage();
                        aspit.closeLoadingWait();
                    });
            });
        }
    } else {
        //それ以外の場合はセレクトボックスの初期化は無し
        dfdGetMasterData(true).done(asInitializeItem_success).always(aspit.closeLoadingWait);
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
    if (isModified_meisaiForm) {
        return window.confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "企業食材マスタ"));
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
    $("#layerLevel" + vLayerLevel + "Container").empty();
    return true;
}

//endregion

//----- 以下、画面固有関数

/**
 * 食材画面表示後の初期処理成功時処理
 *
 */
function asInitializeItem_success() {
    var validateResultCode = $("#validateResultCode").val();
    var xShoriPhase = $("#shoriPhase").val();
    //入力フェーズでの表示時点のフォーム情報を保持する
    if (xShoriPhase === "1") {
        defaultFormData = [];
        $(inputForm).find("input, select, textarea").each(function () {
                if ($(this).is("input[type=radio]") && $(this).is(":checked")) {
                    defaultFormData[$(this).prop("name")] = $(this).val();
                } else if ($(this).is("input[type=checkbox]")) {
                    defaultFormData[$(this).prop("id")] = $(this).is(":checked") ? "1" : "0";
                } else {
                    defaultFormData[$(this).prop("id")] = $(this).val();
                }
            }
        );
        if (defaultSettingFlag2 === undefined) {
            defaultSettingFlag2 = $("#settingFlag2").val();
        }
        if (defaultSettingFlag3 === undefined) {
            defaultSettingFlag3 = $("#settingFlag3").val();
        }
    }
    //食材、半製品の表示切替
    asToggleShokuzaiHanseihinInput();
    //ステップの背景色変更
    asToggleProcessStep();
    //ヘッダメッセージの表示
    asShowHeaderMessage(validateResultCode);
    //コマンドボタンの表示制御
    asToggleDisplayCommandButton(validateResultCode);
    //配送部門タブの活性非活性切替
    var xDeliveryBumonFlag = $("#deliveryBumonCode").val() !== "0";
    changeDeliveryBumon(xDeliveryBumonFlag);
    if (!xDeliveryBumonFlag) {
        //配送部門が未選択ならば、配送部門タブの単位セレクトボックスを初期化する
        $("#honbuHacchuUnit, #zaikoUnit").val("-1");
    }
    //食材情報Divの表示
    $("#shokuzaiInformationContainer").show();
    //入力チェックの有効化/無効か切替
    asToggleValidateThroughClass();
    //仕入先が選択されていれば仕入先選択の初期化
    var $shiiresakiCode = $("#shiiresakiCode");
    if ($shiiresakiCode.val() !== "0") {
        $shiiresakiCode.trigger("change");
    }

    $(document).on("change", "#kigyo", function () {
        getOnChangeKigyo();
        jQuery.when(
            dfd_daibunrui().then(dfd_chubunrui),
            dfd_shiiresaki().then(function () {
                return jQuery.when(dfd_deliveryPattern(), dfd_shoninRoute());
            })
        )
            .fail(function () {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            });
    });

    if (dfd_daibunrui) {
        //セレクトボックスが初期化済みの場合のみ
        var $daibunruiCode = $("#daibunruiCode");
        var $chubunrui = $("#chubunruiCode");
        $daibunruiCode.off("change").on("change", function () {
            //大分類名称の反映
            $("#daibunruiName").val($(this).val() !== "" ? $(this).find("option:checked").text() : "");
            //中分類セレクト連動
            aspit.openLoadingWait();
            dfd_chubunrui().always(function () {

                //登録状況確認レイヤからの反映があった場合、セレクトボックス生成後に値をセット
                var $setChubunrui = $("#setChubunruiCodeByLayer");
                if ($setChubunrui.val() !== "") {
                    $chubunrui.val($setChubunrui.val());
                    $setChubunrui.val("");
                }
                var $chubunruiOptions = $chubunrui.find("option");
                if ($chubunruiOptions.length === 1 && $daibunruiCode.val() !== "0") {
                    //「中分類を選択してください」しか無い場合は、「無し」に文言変更
                    $chubunruiOptions.text("無し");
                }
                aspit.closeLoadingWait();
            });
        });
        $shiiresakiCode.off("change").on("change", function () {
            //新規、仕入先企業食材の場合は処理不要
            if (["10", "11", "13"].indexOf($("#hidShoriMode").val()) !== -1) {
                aspit.openLoadingWait();
                //自動付番エラーメッセージの非表示化
                asHideAutoNumberErrorMessage();
                //追加配送パターンのクリア
                $("#addDeliveryPatternCode").text("");
                $("#addDeliveryPatternCodeList, #addDeliveryPatternNameList").val("");
                jQuery.when(
                    dfd_deliveryPattern(),
                    dfdGetMasterData(false)
                ).then(() => {
                    dfd_shoninRoute();
                }).then(() => {
                    aspit.log("kigyoShokuzaiCodeInput trigger change", "onChange_shiiresakiCode");
                    $("#kigyoShokuzaiCodeInput").trigger("change");
                }).fail(() => {
                    //エラー処理は既存にないので保留：asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                }).always(() => {
                    aspit.closeLoadingWait();
                });
            }
        });
    }
    //各入力値のゼロ埋め処理
    $("input").each(function () {
        asValidateInput($(this), "numeric");
    });
    //取扱開始・終了日のチェック
    $("#handlingDateStart_Y, #handlingDateEnd_Y").trigger("change");
    var $initialShoninRouteCode = $("#initialShoninRouteCode");
    if ($initialShoninRouteCode.val() !== "0") {
        //食材更新の場合、設定された承認ルートのDB値を初期選択する
        $("#shoninRouteCodeInput").val($initialShoninRouteCode.val());
    }
    //半製品の場合、単価単位を配送部門情報タブの在庫単位に反映
    if ($("#hanseihinKubun").val() === "1") {
        $("#tankaUnitHanseihin").trigger("change");
    }
    //商品情報管理区分の変更時アラート
    $("input[name=infoKanriKubunInput]").off("change").on("change", function () {
        if ($("#showItemInfoDisplayFlag").val() === "1" && $(this).val() === "1") {
            if (!confirm("関連食材の設定を破棄します。よろしいですか？")) {
                $("input[name=infoKanriKubunInput]").val(["0"]);
            }
        }
    });
    if (xShoriPhase !== "2") {
        //確認フェーズでなければ編集フラグの初期化
        isModified_meisaiForm = $("#modifiedFlag").val() === "1";
        isModified_meisaiForm_forGyosha = $("#modifiedFlagGyosha").val() === "1";
    }
}

/**
 * 食材、半製品の表示切替
 *
 */
function asToggleShokuzaiHanseihinInput() {
    var $shokuzaiOnly = $(".shokuzai-only");
    var $hanseihinOnly = $(".hanseihin-only");
    var $tankaUnitHanseihin = $("#tankaUnitHanseihin");
    var $tankaUnitHanseihinLabel = $("#tankaUnitHanseihinLabel");
    var $hanseihinKubun = $("#hanseihinKubun");
    if ($hanseihinKubun.val() === "0") {
        //食材項目の表示、半製品項目の非表示化
        $shokuzaiOnly.removeClass("display-none");
        $shokuzaiOnly.find("input:not(:hidden), select:not(:hidden)").removeClass("validate-through");
        $hanseihinOnly.addClass("display-none");
        $tankaUnitHanseihin.addClass("display-none").prop("disabled", true);
        $tankaUnitHanseihinLabel.removeClass("display-none");
        $("#tankaUnit").trigger("change");
        $hanseihinOnly.find("input, select").addClass("validate-through");
    } else {
        $shokuzaiOnly.addClass("display-none");
        $shokuzaiOnly.find("input, select").addClass("validate-through");
        $hanseihinOnly.removeClass("display-none");
        if ($("#deliveryBumonCode").find("option:selected").val() === "0") {
            $tankaUnitHanseihin.removeClass("display-none").prop("disabled", false);
            $tankaUnitHanseihinLabel.addClass("display-none");
        } else {
            $tankaUnitHanseihin.addClass("display-none").prop("disabled", true);
            $tankaUnitHanseihinLabel.removeClass("display-none");
        }
        $tankaUnitHanseihin.trigger("change");
        $hanseihinOnly.find("input:not(:hidden), select:not(:hidden)").removeClass("validate-through");
    }
    if ($hanseihinKubun.is(":visible") && $hanseihinKubun.val() === "1") {
        $("#shiiresakiCode").val("0").trigger("change");
    }
    $("#zaikoUnit").trigger("change");
    //単価単位の警告メッセージ初期化
    $("#tankaUnit, #tankaUnitHanseihin").parents("td").find(".validate-alert").remove();
}

/**
 * 食材情報表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asLoadShokuzai(vData) {
    //処理待ち画像表示
    aspit.scrollTop();
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.load({
        selector: "#shokuzaiInformationContainer"
        , name: "asLoadShokuzai"
        , url: URL_LOAD_SHOKUZAI
        , data: vData
        , success: function () {
            aspit.resizeLoadingWait();
            switch ($("#resultCode").val() - 0) {
                case CODE_SUCCESSFUL:
                    var resultMessage = $("#resultMessage").val();
                    if (resultMessage === "") {
                        //各初期化処理、完了後にwait画像非表示化
                        asInitializeItem();
                    } else {
                        //エラー画面遷移時用
                        asShowMainMessage(resultMessage);
                        $("#shokuzai_register_steps, #shokuzai_delete_steps").hide();
                        $(".command-button:not(#commandWindowClose)").addClass("display-none");
                        aspit.closeLoadingWait();
                    }
                    break;
                case
                CODE_SQL_TIMEOUT:
                    asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
                    aspit.closeLoadingWait();
                    break;
                default: //CODE_DB_ERROR
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                    aspit.closeLoadingWait();
                    break;
            }
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            aspit.closeLoadingWait();
        }
    });
}

/**
 * asLoadShokuzaiの成功時、ステップの背景色変更
 *
 */
function asToggleProcessStep() {
    var shoriPhase = $("#shoriPhase").val();
    var executeButtonId = $("#executeButtonId").val();
    executeButtonId = executeButtonId === undefined ? "" : executeButtonId;

    if (shoriPhase === "0") {
        //参照モードではステップ表示無し
        $(".shokuzai-steps").addClass("display-none");
    } else {
        if (executeButtonId.indexOf("Delete") !== -1) {
            //削除系処理の場合は削除処理用のステップ
            var $deleteStepsConfirm = $("#deleteStepsConfirm");
            var $deleteStepsComplete = $("#deleteStepsComplete");
            var completeText = "（２）" + ((executeButtonId === "commandConfirmDelete" || executeButtonId === "commandDelete") ? "削除完了" : "削除予定解除完了");
            $deleteStepsComplete.text(completeText);
            $("#shokuzai_register_steps").addClass("display-none");
            $("#shokuzai_delete_steps").removeClass("display-none");
            $("#shokuzai_delete_steps.setting-step-current").removeClass("setting-step-current");
            //背景色変更
            switch (shoriPhase) {
                case "2":   //確認
                    $deleteStepsConfirm.addClass("setting-step-current");
                    $deleteStepsComplete.removeClass("setting-step-current");
                    break;
                default:    //完了
                    $deleteStepsConfirm.removeClass("setting-step-current");
                    $deleteStepsComplete.addClass("setting-step-current");
            }
        } else {
            //上記以外なら通常のステップ
            $("#shokuzai_delete_steps").addClass("display-none");
            $("#shokuzai_register_steps").removeClass("display-none");
            var $registerStepsInput = $("#registerStepsInput");
            var $registerStepsConfirm = $("#registerStepsConfirm");
            var $registerStepsComplete = $("#registerStepsComplete");
            $registerStepsInput.removeClass("setting-step-current");
            $registerStepsConfirm.removeClass("setting-step-current");
            $registerStepsComplete.removeClass("setting-step-current");
            switch ($("#hidShoriMode").val()) {
                case "1":   //承認
                    $registerStepsComplete.text("（３）完了");
                    break;
                case "2":
                case "3":   //更新
                    $registerStepsComplete.text("（３）更新完了");
                    break;
                default:    //登録
                    $registerStepsComplete.text("（３）登録完了");
            }
            //背景色変更
            switch (shoriPhase) {
                case "1":   //入力
                    $registerStepsInput.addClass("setting-step-current");
                    break;
                case "2":   //確認
                    $registerStepsConfirm.addClass("setting-step-current");
                    break;
                default:    //完了
                    $registerStepsComplete.addClass("setting-step-current");
            }
        }
    }
}

/**
 * asLoadShokuzaiの成功時、コマンドボタンの表示制御
 *
 * @param vErrorCode エラーコード
 * @param vErrorDeliveryPatternList エラー配送パターンリスト（更新/承認時のみ。リストをJSON形式で受け取っているため）
 */
function asShowHeaderMessage(vErrorCode, vErrorDeliveryPatternList) {
    asHideAutoNumberErrorMessage();
    if (vErrorCode === "0") {
        //正常時
        asShowHeaderMessage_Success();
    } else {
        //エラー時
        $(".command-button:not(#commandWindowClose)").addClass("display-none");
        asShowHeaderMessage_Error(vErrorCode, vErrorDeliveryPatternList);
    }
}

/**
 * asLoadShokuzaiの成功時、メッセージ部の表示制御
 *
 */
function asShowHeaderMessage_Success() {
    var shoriMode = $("#hidShoriMode").val();
    var shoninStatus = $("#shoninStatus").val();
    var xMessage = "";
    var isMultiShokuzaiCaution = false;

    switch ($("#shoriPhase").val()) {
        case "0":   //参照
            if (["2", "3"].indexOf(shoriMode) !== -1 && $("#deleteFlag").val() !== "1") {
                //更新モード かつ 削除予定でない
                xMessage = "修正を行う場合は、以下の「内容を修正する」ボタンを押してください。";
                //「内容を修正する」ボタン表示
                $("#actionEditDataArea").show();
            }
            break;
        case "1":   //入力
            if (["10", "11"].indexOf(shoriMode) !== -1) {
                //新規モード
                xMessage = "各タブの入力が完了したら「次へ」ボタンを押してください。";
            } else if (["2", "3"].indexOf(shoriMode) !== -1) {
                //更新モード
                xMessage = "各タブの入力が完了したら「入力内容の確認」ボタンを押してください。";
            } else if (shoriMode === "1") {
                //承認モード
                if (["0", "1"].indexOf(MASTER_SHONIN_ROUTE_USE_KUBUN) !== -1) {
                    //承認ルートを使用しない or 一段階承認のみ使用する企業
                    xMessage = "各タブの入力内容を確認し、必要があれば修正してください。\n";
                    xMessage += "すべて確認・修正が完了したら、「承認」ボタンを押してください。\n";
                    xMessage += "承認不可の場合は「却下」ボタンを押してください。";
                } else {
                    var xIsFirstShonin;
                    //二段階承認を使用する企業
                    if (["0", "1", "6", "7"].indexOf(shoninStatus) !== -1) {
                        if (MASTER_OVERWRITE_SHONIN_USE_KUBUN === "1" && $("#finalShoninAuthority").val() === "1" || IS_ASPIT) {
                            //引上げ承認使用企業 かつ 最終承認権限あり →『最終承認』
                            xIsFirstShonin = false;
                        } else if ($("#firstShoninAuthority").val() === "1") {
                            //未承認 or 差し戻し済 かつ 一次承認権限あり →『一次承認』
                            xIsFirstShonin = true;
                        }
                    } else if (["4", "5"].indexOf(shoninStatus) !== -1) {
                        xIsFirstShonin = false;
                    }
                    if (xIsFirstShonin) {
                        xMessage = "入力内容を確認し、必要があれば修正してください。\n";
                        xMessage += "すべて確認・修正が完了したら、「一次承認」ボタンを押してください。\n";
                        xMessage += "承認不可の場合は「却下」ボタンを押してください。";
                    } else {
                        xMessage = "各タブの入力内容を確認し、必要があれば修正してください。\n";
                        xMessage += "すべて確認・修正が完了したら、「最終承認」ボタンを押してください。\n";
                        xMessage += "承認不可の場合、一次承認者への戻しは「差し戻し」ボタンを、\n";
                        xMessage += "仕入先への戻しは「却下」ボタンを押してください。";
                    }
                }
            }
            break;
        case "2":   //確認
            isMultiShokuzaiCaution = ($("#multi_shiiresakiCode").length > 0);
            if (!isMultiShokuzaiCaution) {
                var executeButtonId = $("#executeButtonId").val();
                switch (shoriMode) {
                    case "1":
                        //承認モード
                        var xCommandPrevName = "入力内容の修正";
                        xMessage = "以下の内容で承認します。\n";
                        xMessage += "入力内容をご確認ください。\n";
                        switch (executeButtonId) {
                            case "commandConfirmShonin":
                                //承認ボタン押下で遷移
                                xMessage += "入力に誤りがなければ「承認」ボタンを押してください。\n";
                                break;
                            case "commandConfirmFirstShonin":
                                //一次承認ボタン押下で遷移
                                xMessage += "入力に誤りがなければ「一次承認」ボタンを押してください。\n";
                                break;
                            case "commandConfirmFinalShonin":
                                //最終承認ボタン押下で遷移
                                xMessage += "入力に誤りがなければ「最終承認」ボタンを押してください。\n";
                                break;
                            case "commandConfirmRemand":
                                //差し戻しボタン押下で遷移
                                xCommandPrevName = "戻る";
                                xMessage = "以下の食材の承認依頼を差し戻します。\n";
                                xMessage += "食材の内容をご確認ください。\n";
                                xMessage += "誤りがなければ「差し戻し」ボタンを押してください。\n";
                                xMessage += "（※差し戻し理由の記入は任意です）\n";
                                break;
                            case "commandConfirmReject":
                                //却下ボタン押下で遷移
                                xCommandPrevName = "戻る";
                                xMessage = "以下の食材の承認依頼を却下します。\n";
                                xMessage += "食材の内容をご確認ください。\n";
                                xMessage += "誤りがなければ「却下」ボタンを押してください。\n";
                                xMessage += "（※却下理由の記入は任意です）\n";
                        }
                        xMessage += "修正を行う場合は、「" + xCommandPrevName + "」ボタンを押してください。";
                        break;
                    case "10":
                    case "11":
                    case "13":
                        //新規モード または 仕入先企業食材
                        if (executeButtonId === "commandNext") {
                            xMessage = "以下の内容で登録します。\n";
                            xMessage += "入力内容をご確認ください。\n";
                            xMessage += "入力に誤りがなければ「登録」ボタンを押してください。\n";
                            xMessage += "修正を行う場合は、「入力内容の修正」ボタンを押してください。";
                        }
                        break;
                    case "2":
                    case "3":
                        //更新モード
                        switch (executeButtonId) {
                            case "commandConfirmInput":
                                //入力内容の確認ボタン押下で遷移
                                xMessage = "以下の内容で更新します。\n";
                                xMessage += "入力内容をご確認ください。\n";
                                xMessage += "入力に誤りがなければ「更新」ボタンを押してください。\n";
                                xMessage += "修正を行う場合は、「入力内容の修正」ボタンを押してください。";
                                break;
                            case "commandConfirmDelete":
                                //削除確認ボタン押下で遷移
                                xMessage = "以下の食材を削除します。\n";
                                xMessage += "食材の内容をご確認ください。\n";
                                xMessage += "誤りがなければ「削除」ボタンを押してください。\n";
                                xMessage += "削除しない場合は「戻る」ボタンを押してください。";
                                break;
                            case "commandConfirmCancelDelete":
                                //削除予定解除確認ボタン押下で遷移
                                xMessage = "以下食材の削除予定を解除します。\n";
                                xMessage += "食材の内容をご確認ください。\n";
                                xMessage += "誤りがなければ「削除予定解除」ボタンを押してください。\n";
                                xMessage += "削除予定解除を行わない場合は「戻る」ボタンを押してください。";
                        }
                }
                break;
            }
    }
    if (xMessage !== "" || isMultiShokuzaiCaution) {
        asShowMainMessage(xMessage);
    } else {
        asHideMainMessage();
    }
}

/**
 * asLoadShokuzaiの成功時、メッセージ部の表示制御（エラーメッセージ）
 *
 * @param vErrorCode エラーコード
 * @param vErrorDeliveryPatternList エラー配送パターンリスト（更新/承認時のみ。リストをJSON形式で受け取っているため）
 */
function asShowHeaderMessage_Error(vErrorCode, vErrorDeliveryPatternList) {
    var xMessage = "";
    var xKigyoShokuzaiCode = $("#kigyoShokuzaiCode").val();
    var $commandPrev = $("#commandPrev");
    switch (vErrorCode - 0) {
        case CODE_TMF430_ERROR_DELETED:
            //更新時の割込み削除
            xMessage = "企業食材コード「" + xKigyoShokuzaiCode + "」は、他のユーザーによりデータが削除されています。";
            break;
        case CODE_TMF430_ERROR_APPROVED:
            //承認時の割込み承認
            xMessage = "企業食材コード「" + xKigyoShokuzaiCode + "」は、他のユーザーにより承認済みです。";
            break;
        case CODE_TMF430_ERROR_REGISTERED_KIGYO_SHOKUZAI:
            //新規作成時の割込み作成
            xMessage = "企業食材コード「" + xKigyoShokuzaiCode + "」は、他のユーザーにより登録済みです。";
            break;
        case CODE_TMF430_ERROR_DELETED_SHIIRE_SHOKUZAI:
            //仕入先食材割込み削除
            xMessage = "該当の食材は、他のユーザーによりデータが削除されています。";
            break;
        case CODE_TMF430_ERROR_DELETED_SHIIRESAKI:
            //仕入先割込み削除
            xMessage = "企業仕入先マスタが他のユーザーにより削除されています。";
            break;
        case CODE_TMF430_ERROR_DISABLED_SOUBAHIN:
            //相場品使用区分エラー
            xMessage = "相場品使用区分が「使用不可」のため「相場品」の登録はできません。";
            break;
        case CODE_TMF430_ERROR_REGISTERED_SHIIRE_SHOKUZAI:
            //仕入先食材使用済み
            xMessage = "仕入先食材マスタの\n";
            xMessage += "仕入先コード「" + $("#shiiresakiCode").val() + "」・仕入先食材コード「" + $("#gyoshaShokuzaiCode").val() + "」・企業コード「" + $("#kigyoCode").val() + "」は、\n";
            xMessage += "登録済みです。";
            break;
        case CODE_TMF430_ERROR_SET_PRICE:
            //削除不可食材の指定
            xMessage = "企業食材コード「" + xKigyoShokuzaiCode + "」は、店舗・地区設定されているので、削除できません。";
            break;
        case CODE_TMF430_ERROR_SET_N_PRICE:
            //N価削除不可食材の指定
            xMessage = "企業食材コード「" + xKigyoShokuzaiCode + "」は、店舗・地区設定されているので、単価２・単価３の削除はできません。";
            break;
        case CODE_TMF430_ERROR_REJECTED:
            //承認時の割込み却下
            xMessage = "企業食材コード「" + xKigyoShokuzaiCode + "」は、他のユーザにより却下済みです。";
            break;
        case CODE_TMF430_ERROR_USED:
            //削除不可食材の削除指定
            $commandPrev.removeClass("display-none");
            xMessage = "企業食材コード「" + xKigyoShokuzaiCode + "」は、使用実績があるので削除できません。\n";
            xMessage += "食材の表示に戻る場合は「戻る」ボタンを押してください。";
            break;
        case CODE_TMF430_ERROR_DELIVERY_PATTERN:
        case CODE_TMF430_WARNING_DELIVERY_PATTERN:
            //配送パターン変更時の発注締前データあり
            if (vErrorCode - 0 === CODE_TMF430_WARNING_DELIVERY_PATTERN) {
                //更新可能
                var xCommandButtonName = "";
                var xExecuteButtonId = "";
                if ($("#hidShoriMode").val() === "1") {
                    switch ($("#executeButtonId").val()) {
                        case "commandShonin":
                        case "commandConfirmShonin":
                            xCommandButtonName = "承認";
                            xExecuteButtonId = "#commandShonin";
                            break;
                        case "commandFirstShonin":
                        case "commandConfirmFirstShonin":
                            xCommandButtonName = "一次承認";
                            xExecuteButtonId = "#commandFirstShonin";
                            break;
                        case "commandFinalShonin":
                        case "commandConfirmFinalShonin":
                            xCommandButtonName = "最終承認";
                            xExecuteButtonId = "#commandFinalShonin";
                            break;
                    }
                } else {
                    xCommandButtonName = "更新";
                    xExecuteButtonId = "#commandUpdate";
                }
                xMessage = "変更前の配送パターンで、発注締前のデータが存在します。\n";
                xMessage += "配送パターンを変更すると、発注入力画面で該当データの表示・修正ができなくなります。\n";
                xMessage += "（発注締前のデータは、変更前の配送パターン情報で締められます）\n";
                xMessage += "配送パターン変更前の発注データを削除したい場合、対象データを０訂正してから配送パターンの変更を行ってください。\n";
                xMessage += "配送パターン変更前の発注データを残しておきたい場合は、入力内容に誤りがないか確認のうえ「" + xCommandButtonName + "」ボタンを押してください。\n";
                xMessage += "＜対象の配送パターン＞";
                $("#isDeliveryPatternChangeControl").val("1");
                $("#commandRevision").removeClass("display-none");
                $(xExecuteButtonId).removeClass("display-none");
            } else {
                //更新不可能
                xMessage = "変更前の配送パターンで、発注締前のデータが存在します。\n";
                xMessage += "対象データを０訂正してから、配送パターンの変更を行ってください。\n";
                xMessage += "＜対象の配送パターン＞";
            }
            //エラー対象配送パターンリストの生成・表示
            var xOriginalRow;
            var xRow;
            if (vErrorDeliveryPatternList) {
                //更新・承認の確定時はJSON形式で取得したデータをもとに生成する
                vErrorDeliveryPatternList.forEach(function (deliveryPattern) {
                    xOriginalRow = $("#dummyDeliveryPattern");
                    xRow = xOriginalRow.clone();
                    xRow.find("td").eq(0).text(deliveryPattern["tenpoCode"]);
                    xRow.find("td").eq(1).text(deliveryPattern["nouhinDate"]);
                    xRow.find("td").eq(2).text(deliveryPattern["deliveryPatternCode"]);
                    xRow.find("td").eq(3).text(deliveryPattern["deliveryPatternName"]);
                    $("#errorDeliveryPatternTable").append(xRow.removeClass("display-none").prop("id", ""));
                });
            } else {
                //確認画面表示時はHTML要素から情報を取得できる
                $("[name=errorTenpoCode]").each(function () {
                    xOriginalRow = $("#dummyDeliveryPattern");
                    xRow = xOriginalRow.clone();
                    var xId = $(this).prop("id").replace("errorTenpoCode_", "");
                    xRow.find("td").eq(0).text($(this).val());
                    xRow.find("td").eq(1).text($("#errorNouhinDate_" + xId).val());
                    xRow.find("td").eq(2).text($("#errorDeliveryPatternCode_" + xId).val());
                    xRow.find("td").eq(3).text($("#errorDeliveryPatternName_" + xId).val());
                    $("#errorDeliveryPatternTable").append(xRow.removeClass("display-none").prop("id", ""));
                });
            }
            $("#errorDeliveryPatternTableContainer").removeClass("display-none");
            break;
        case CODE_TMF430_ERROR_FIRST_APPROVED:
            //承認時の割込み却下
            xMessage = "企業食材コード「" + xKigyoShokuzaiCode + "」は、他のユーザにより一次承認済みです。";
            break;
        case CODE_TMF430_ERROR_REMANDED:
            //承認時の割込み却下
            xMessage = "企業食材コード「" + xKigyoShokuzaiCode + "」は、他のユーザにより差し戻し済みです。";
            break;
        case CODE_TMF430_ERROR_NEW_SHONIN_HISTORY:
            //承認履歴の更新日付チェックエラー
            xMessage = "食材の情報が更新されています。\n";
            xMessage += "お手数ですが再度検索からやり直してください。";
            break;
        default:
            xMessage = getAspitMessage(vErrorCode === CODE_SQL_TIMEOUT ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
    }
    asShowMainMessage(xMessage);
}

/**
 * asLoadShokuzaiの成功時、コマンドボタンの表示制御
 *
 * @param vErrorCode エラーコード
 */
function asToggleDisplayCommandButton(vErrorCode) {
    //閉じるボタン以外は一旦非表示化
    $(".command-button:not(#commandWindowClose)").addClass("display-none");
    if (vErrorCode - 0 === CODE_SUCCESSFUL || vErrorCode - 0 === CODE_TMF430_WARNING_DELIVERY_PATTERN) {
        //正常時
        switch ($("#shoriPhase").val()) {
            case "0":   //参照
                asToggleDisplayCommandButton_Refer();
                break;
            case "1":   //入力
                asToggleDisplayCommandButton_Input();
                break;
            case "2":   //確認
                asToggleDisplayCommandButton_Confirm();
                break;
            default:    //完了
            //閉じるボタン以外は非表示なので特に処理不要
        }
    } else {
        //エラー時
        if (vErrorCode - 0 === CODE_TMF430_ERROR_DELIVERY_PATTERN) {
            $("#commandRevision").removeClass("display-none");
        } else {
            $("#commandPrev").removeClass("display-none");
        }
    }
}

/**
 * asLoadShokuzaiの成功時、コマンドボタンの表示制御
 * （参照フェーズのとき）
 */
function asToggleDisplayCommandButton_Refer() {
    var shoriMode = $("#hidShoriMode").val();

    if (shoriMode === "1") {
        //承認モードで参照フェーズ →承認権限が無いので、コマンド表示無し
        return;
    }

    if (shoriMode === "40") {
        //チェックモード →「設定状況確認」「食材仕入先設定」のみ
        $("#commandShiiresaki").removeClass("display-none");
        $("#commandConfirmSetting").removeClass("display-none");
        return;
    }
    //参照フェーズでは常に表示するコマンド
    $("#commandCheckHistory").removeClass("display-none");  //食材変更履歴表示

    if (HIDE_COMMAND_CONFIRM_SETTING !== "1") {
        $("#commandConfirmSetting").removeClass("display-none");       //設定状況確認
    }
    if (EXISTS_M_KIGYO_SHOKUZAI) {
        //企業食材が存在する場合
        $("#commandConfirmDelete").removeClass("display-none");  //削除確認
    }
    if ($("#deleteFlag").val() === "1") {
        //削除予定食材の場合
        $("#commandConfirmCancelDelete").removeClass("display-none");   //削除予定解除確認
    } else {
        if (shoriMode === "2") {
            //更新（食材） →『仕入先企業食材登録』、『食材仕入先設定』
            $("#commandInsertShokuzai").removeClass("display-none");
            $("#commandShiiresaki").removeClass("display-none");
        }
        if (["2", "3"].indexOf(shoriMode) !== -1) {
            //更新である →『食材使用可否取扱終了設定』
            $("#commandHandlingSetting").removeClass("display-none");
        }
        if (["1", "2"].indexOf(shoriMode) !== -1 && MASTER_FDB_USE_KUBUN === "1") {
            //承認 or 更新（食材） かつ 食の安心情報ｻｰﾋﾞｽを使用する企業である →『商品情報登録』
            $("#commandRegister").removeClass("display-none");
        }
        if (["1", "2"].indexOf(shoriMode) !== -1 && $("#showItemInfoDisplayFlag").val() === "1") {
            //承認 or 更新（食材） かつ 商品情報の紐づきあり →『商品情報表示』
            $("#commandShowItemInfo").removeClass("display-none");
        }
    }
}

/**
 * asLoadShokuzaiの成功時、コマンドボタンの表示制御
 * （入力フェーズのとき）
 */
function asToggleDisplayCommandButton_Input() {
    var shoriMode = $("#hidShoriMode").val();
    var shoninStatus = $("#shoninStatus").val();

    if (shoriMode === "2") {
        //更新（食材）である →『仕入先企業食材登録』
        $("#commandInsertShokuzai").removeClass("display-none");
    }
    if (["1", "2", "3"].indexOf(shoriMode) !== -1 && ["1", "4"].indexOf($("#hidDataMode").val()) === -1) {
        //承認 or 更新である かつ M_企業食材が存在する →『食材変更履歴表示』
        $("#commandCheckHistory").removeClass("display-none");
    }
    if (["1", "13"].indexOf(shoriMode) === -1) {
        //承認でない かつ 仕入先企業食材でない →『設定状況確認』
        if (HIDE_COMMAND_CONFIRM_SETTING !== "1") {
            $("#commandConfirmSetting").removeClass("display-none");
        }
    }
    if (["2", "3"].indexOf(shoriMode) !== -1) {
        //更新である →『食材使用可否取扱終了設定』、『入力内容の確認』
        $("#commandHandlingSetting").removeClass("display-none");
        $("#commandConfirmInput").removeClass("display-none");
    }
    if (shoriMode === "2") {
        //更新（食材）である →『食材仕入先設定』
        $("#commandShiiresaki").removeClass("display-none");
    }
    if (["1", "2"].indexOf(shoriMode) !== -1 && MASTER_FDB_USE_KUBUN === "1") {
        //承認 or 更新（食材） かつ 食の安心情報ｻｰﾋﾞｽを使用する企業である →『商品情報登録』
        $("#commandRegister").removeClass("display-none");
    }
    if (["1", "2"].indexOf(shoriMode) !== -1 && $("#showItemInfoDisplayFlag").val() === "1") {
        //承認 or 更新（食材） かつ 商品情報の紐づきあり →『商品情報表示』
        $("#commandShowItemInfo").removeClass("display-none");
    }
    if (shoriMode === "1" && ["0", "1"].indexOf(MASTER_SHONIN_ROUTE_USE_KUBUN) !== -1) {
        //承認 かつ 承認ルートを使用しない or 一段階承認のみ使用する企業である →『承認』
        $("#commandConfirmShonin").removeClass("display-none");
    }
    if (["10", "11", "13"].indexOf(shoriMode) !== -1) {
        //新規 or 仕入先企業食材である →『次へ』
        $("#commandNext").removeClass("display-none");
    }
    if (shoriMode === "1" && MASTER_SHONIN_ROUTE_USE_KUBUN === "2") {
        //承認 かつ 二段階承認の使用企業である
        if (["0", "1", "6", "7"].indexOf(shoninStatus) !== -1) {
            if (MASTER_OVERWRITE_SHONIN_USE_KUBUN === "1" && $("#finalShoninAuthority").val() === "1" || IS_ASPIT) {
                //引上げ承認使用企業 かつ 最終承認権限あり →『最終承認』
                $("#commandConfirmFinalShonin").removeClass("display-none");
            } else if ($("#firstShoninAuthority").val() === "1") {
                //未承認 or 差し戻し済 かつ 一次承認権限あり →『一次承認』
                $("#commandConfirmFirstShonin").removeClass("display-none");
            }
        } else if (["4", "5"].indexOf(shoninStatus) !== -1) {
            //一次承認済 →『最終承認』、『差し戻し』
            $("#commandConfirmRemand").removeClass("display-none");
            $("#commandConfirmFinalShonin").removeClass("display-none");
        }
    }
    if (shoriMode === "1") {
        //承認である →『却下』
        $("#commandConfirmReject").removeClass("display-none");
    }
}

/**
 * asLoadShokuzaiの成功時、コマンドボタンの表示制御
 * （確認フェーズのとき）
 */
function asToggleDisplayCommandButton_Confirm() {
    var executeButtonId = $("#executeButtonId").val();

    if (["commandConfirmDelete", "commandConfirmCancelDelete", "commandConfirmRemand", "commandConfirmReject"].indexOf(executeButtonId) === -1) {
        //「削除確認」、「削除予定解除確認」、「差し戻し」、「却下」ボタン以外で遷移 →『入力内容の修正』
        $("#commandRevision").removeClass("display-none");
    } else {
        //「削除確認」、「削除予定解除確認」、「差し戻し」、「却下」ボタンで遷移 →『戻る』
        $("#commandPrev").removeClass("display-none");
    }
    switch (executeButtonId) {
        case "commandNext":
            //「次へ」ボタンで遷移 →『登録』
            $("#commandInsert").removeClass("display-none");
            break;
        case "commandConfirmInput":
            //「入力内容の確認」ボタンで遷移 →『更新』
            $("#commandUpdate").removeClass("display-none");
            break;
        case "commandConfirmDelete":
            //「削除確認」ボタンで遷移 →『削除』
            $("#commandDelete").removeClass("display-none");
            break;
        case "commandConfirmCancelDelete":
            //「削除予定解除確認」ボタンで遷移 →『削除予定解除』
            $("#commandCancelDelete").removeClass("display-none");
            break;
        case "commandConfirmShonin":
            //「承認」（確認）ボタンで遷移 →『承認』（確定）
            $("#commandShonin").removeClass("display-none");
            break;
        case "commandConfirmFirstShonin":
            //「一次承認」（確認）ボタンで遷移 →『一次承認』（確定）
            $("#commandFirstShonin").removeClass("display-none");
            break;
        case "commandConfirmFinalShonin":
            //「最終承認」（確認）ボタンで遷移 →『最終承認』（確定）
            $("#commandFinalShonin").removeClass("display-none");
            break;
        case "commandConfirmRemand":
            //「差し戻し」（確認）ボタンで遷移 →『差し戻し』（確定）
            $("#commandRemand").removeClass("display-none");
            break;
        case "commandConfirmReject":
            //「却下」（確認）ボタンで遷移 →『却下』（確定）
            $("#commandReject").removeClass("display-none");
            break;
    }
}

/**
 * 入力値をhidden値にセットする
 *
 */
function asSetHiddenByInput() {
    const $kigyo = $("#kigyo");
    if ($kigyo.length > 0) {
        $("#kigyoName").val($kigyo.find("option:selected").text());
    }
    var kigyoShokuzaiCode = "";
    var $autoKigyoShokuzaiCode = $("#autoKigyoShokuzaiCode");
    var $kigyoShokuzaiCodeInput = $("#kigyoShokuzaiCodeInput");
    if ((registerRule["autoNumberKubun"] === "2" || registerRule["autoNumberKubun"] === "3") && $autoKigyoShokuzaiCode.length > 0) {
        //自動付番された企業食材CD
        kigyoShokuzaiCode = aspit.trim($autoKigyoShokuzaiCode.text());
    } else if ($kigyoShokuzaiCodeInput.length > 0) {
        //入力された企業食材CD
        kigyoShokuzaiCode = $kigyoShokuzaiCodeInput.val();
    }
    if (kigyoShokuzaiCode) {
        $("#kigyoShokuzaiCode").val(kigyoShokuzaiCode);
    }
    const $daibunruiCode = $("#daibunruiCode");
    if ($daibunruiCode.length > 0) {
        $("#daibunruiName").val($daibunruiCode.find("option:selected").text());
    }
    const $chubunruiCode = $("#chubunruiCode");
    if ($chubunruiCode.length > 0) {
        $("#chubunruiName").val($chubunruiCode.find("option:selected").text());
    }
    var $shiiresakiCode = $("#shiiresakiCode");
    if ($shiiresakiCode.length > 0) {
        $("#shiiresakiName").val($shiiresakiCode.find("option:selected").text());
    }
    var infoKanriKubun = $("input[name=infoKanriKubunInput]");
    if (infoKanriKubun.length > 0) {
        $("#infoKanriKubun").val(infoKanriKubun.filter(":checked").val());
    }
    var gyoshaShokuzaiCode = $("#gyoshaShokuzaiCodeInput");
    if (gyoshaShokuzaiCode.length > 0) {
        $("#gyoshaShokuzaiCode").val(gyoshaShokuzaiCode.val());
    }
    var gyoshaShokuzaiName = $("#gyoshaShokuzaiNameInput");
    if (gyoshaShokuzaiName.length > 0) {
        $("#gyoshaShokuzaiName").val(gyoshaShokuzaiName.val());
    }
    var gyoshaShokuzaiKana = $("#gyoshaShokuzaiKanaInput");
    if (gyoshaShokuzaiKana.length > 0) {
        $("#gyoshaShokuzaiKana").val(gyoshaShokuzaiKana.val());
    }
    var kikakuName = $("#kikakuNameInput");
    if (kikakuName.length > 0) {
        $("#kikakuName").val(kikakuName.val());
    }
    var kikakuKana = $("#kikakuKanaInput");
    if (kikakuKana.length > 0) {
        $("#kikakuKana").val(kikakuKana.val());
    }
    var deliveryPatternCode = $("#deliveryPatternCodeInput");
    if (deliveryPatternCode.length > 0) {
        $("#deliveryPatternCode").val(deliveryPatternCode.val());
        $("#deliveryPatternName").val(deliveryPatternCode.find("option:selected").text());
    }
    var temperatureZone = $("#temperatureZoneInput");
    if (temperatureZone.length > 0) {
        $("#temperatureZone").val(temperatureZone.val());
    }
    var futeikanTargetKubun = $("input[name=futeikanTargetKubunInput]");
    if (futeikanTargetKubun.length > 0) {
        $("#futeikanTargetKubun").val(futeikanTargetKubun.filter(":checked").val());
    }
    var denpyoMeisaiInputTargetKubun = $("input[name=denpyoMeisaiInputTargetKubunInput]");
    if (denpyoMeisaiInputTargetKubun.length > 0) {
        $("#denpyoMeisaiInputTargetKubun").val(denpyoMeisaiInputTargetKubun.filter(":checked").val());
    }
    var $shoninRouteCodeInput = $("#shoninRouteCodeInput");
    var $shoninRouteCode = $("#shoninRouteCode");
    if ($shoninRouteCodeInput.length > 0 && $("#hanseihinKubun").val() !== "1") {
        if ($shoninRouteCodeInput.val() !== $shoninRouteCode.val()) {
            //承認ルートのみ、画面表示時点の値と選択値を比較して編集フラグを立てる
            isModified_meisaiForm = true;
            $shoninRouteCode.val($shoninRouteCodeInput.val());
        }
    }
}

//region index用の関数

/**
 * タブ切替処理。
 *
 * @param {object} vObj 押下されたタブのオブジェクト
 */
function asOnClickTab(vObj) {
    //タブが非表示なら処理不要
    if ($(vObj).length === 0) {
        return;
    }

    //タブ切替前に、基本情報データを各タブの基本情報領域にコピーする
    asUpdateOtherTabInformation();

    var $criteriaTabContent_base = $("#criteriaTabContent_base");
    var $criteriaTabContent_recipe = $("#criteriaTabContent_recipe");
    var $criteriaTabContent_delivery = $("#criteriaTabContent_delivery");
    var $criteriaArea = $(".criteria-tab-area");
    $criteriaArea.find(".criteria-tab-content").addClass("display-none");
    $criteriaArea.find(".criteria-tab-item-on").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $(vObj).addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
    switch (vObj.id) {
        case "criteriaTab_base":
            //基本情報
            $criteriaTabContent_base.removeClass("display-none");
            $criteriaTabContent_recipe.addClass("display-none");
            $criteriaTabContent_delivery.addClass("display-none");
            break;
        case "criteriaTab_recipe":
            //レシピ情報
            $criteriaTabContent_base.addClass("display-none");
            $criteriaTabContent_recipe.removeClass("display-none");
            $criteriaTabContent_delivery.addClass("display-none");
            break;
        case "criteriaTab_delivery":
            //配送部門情報
            var $honbuTanka = $("#honbuTanka");
            var $newHonbuTanka = $("#newHonbuTanka");
            var $tankaHanseihin = $("#tankaHanseihin");
            var $newTankaHanseihin = $("#newTankaHanseihin");
            var xPrefix = "#newPriceBeginDate_";
            var xNewPriceBeginDate = $(xPrefix + "Y").val() + "年" + $(xPrefix + "M").val() + "月" + $(xPrefix + "D").val() + "日";
            xPrefix = "#newPriceBeginDateHanseihin_";
            var xNewPriceBeginDateHanseihin = $(xPrefix + "Y").val() + "年" + $(xPrefix + "M").val() + "月" + $(xPrefix + "D").val() + "日";
            $("#honbuTanka_deliveryView").text($honbuTanka.val() === "" ? "0.00" : aspit.numberFormat($honbuTanka.val(), 2));
            $("#tenpoTanka_deliveryView").text(priceCalculation("#honbuTanka", "#tenpoTanka", "#tenpoTankaKubun"));
            $("#newHonbuTanka_deliveryView").text($newHonbuTanka.val() === "" ? "0.00" : aspit.numberFormat($newHonbuTanka.val(), 2));
            $("#newTenpoTanka_deliveryView").text(priceCalculation("#newHonbuTanka", "#newTenpoTanka", "#newTenpoTankaKubun"));
            $("#newPriceBeginDate_deliveryView").text(aspit.getDateByPrefix("newPriceBeginDate") === "" ? "" : xNewPriceBeginDate + "より適用されます");
            $("#tankaHanseihin_deliveryView").text($tankaHanseihin.val() === "" ? "0.00" : aspit.numberFormat($tankaHanseihin.val(), 2));
            $("#newTankaHanseihin_deliveryView").text($newTankaHanseihin.val() === "" ? "0.00" : aspit.numberFormat($newTankaHanseihin.val(), 2));
            $("#newPriceBeginDateHanseihin_deliveryView").text(aspit.getDateByPrefix("newPriceBeginDateHanseihin") === "" ? "" : xNewPriceBeginDateHanseihin + "より適用されます");
            $criteriaTabContent_base.addClass("display-none");
            $criteriaTabContent_recipe.addClass("display-none");
            $criteriaTabContent_delivery.removeClass("display-none");
            break;
    }
}

/**
 * 仕入先ごとのマスタ設定を再取得し、表示制御まで行う（deferred対応関数）
 * @param vHasMasterData マスタ設定データ取得済み（画面表示時）の場合、True
 */
function dfdGetMasterData(vHasMasterData) {
    const deferred = $.Deferred();
    if (vHasMasterData) {
        //マスタ設定取得済みの場合、hidden値から取得して表示制御
        registerRule = JSON.parse($("#registerRule").val());
        tradeSetting = JSON.parse($("#tradeSetting").val());
        kigyoShiiresaki = JSON.parse($("#kigyoShiiresaki").val());
        kikakuTrustFlag = $("#kikakuTrustFlag").val();
        addDeliveryDisplayFlag = $("#addDeliveryDisplayFlag").val();
        shoninRouteSettingFlag = $("#shoninRouteSettingFlag").val();
        asDisplayAutoNumberErrorMessage();
        asToggleDisplayByMasterSetting();
        deferred.resolve();
    } else {
        //仕入先ごとのマスタ設定取得
        var xMergeData = [
            {"name": "shiiresakiCode", "value": $("#shiiresakiCode").val()},
            {"name": "gyoshaShokuzaiCode", "value": $("#gyoshaShokuzaiCodeInput").val()},
            {"name": "shokuzaiId", "value": $("#hidShokuzaiId").val()},
            {"name": "kigyoCode", "value": $("#kigyo").val()},
            {"name": "isSVR", "value": IS_SVR}
        ];
        var xData = aspit.getFormData(null, xMergeData, null);
        //Ajax呼び出し
        aspit.ajaxJSON({
            name: "dfdGetMasterData"
            , url: URL_GET_RULE_AND_AUTO_KIGYO_SHOKUZAI_CODE
            , data: xData
            , success: function (json) {
                //食材ルールマスタ情報取得
                /**
                 * @typedef {Object} json
                 * @property {String} registerRule
                 * @property {String} tradeSetting
                 * @property {String} kigyoShiiresaki
                 * @property {String} kikakuTrustFlag
                 * @property {String} addDeliveryDisplayFlag
                 * @property {String} shoninRouteSettingFlag
                 * @property {String} autoKigyoShokuzaiCode
                 * @property {String} errorMessage
                 */
                registerRule = JSON.parse(json.registerRule);
                tradeSetting = JSON.parse(json.tradeSetting);
                kigyoShiiresaki = JSON.parse(json.kigyoShiiresaki);
                kikakuTrustFlag = json.kikakuTrustFlag;
                addDeliveryDisplayFlag = json.addDeliveryDisplayFlag;
                shoninRouteSettingFlag = json.shoninRouteSettingFlag;
                if ((registerRule["autoNumberKubun"] === "2" || registerRule["autoNumberKubun"] === "3") && ["10", "11"].indexOf($("#hidShoriMode").val()) !== -1) {
                    //自動付番する設定の場合、自動付番関連の処理
                    if (!json.errorMessage) {
                        //自動付番された企業食材CDのセット
                        $("#autoKigyoShokuzaiCode").text(json.autoKigyoShokuzaiCode);
                        asHideAutoNumberErrorMessage();
                    } else {
                        //自動付番に失敗している場合はエラーメッセージ表示
                        asShowAutoNumberErrorMessage(json.errorMessage);
                    }
                }
                //入力項目の表示切替制御
                asToggleDisplayByMasterSetting();
                aspit.log("deferred.resolve()", "dfdGetMasterData");
                deferred.resolve();
            }
            ,
            error: function () {
                //Ajaxエラー
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                aspit.log("deferred.reject()", "dfdGetMasterData");
                deferred.reject(getAspitMessage(CODE_DB_ERROR));
            }
        });
    }
    return deferred.promise();
}

/**
 * 自動付番エラーメッセージの表示（新規食材登録/新規食材承認時のみ）
 *
 */
function asDisplayAutoNumberErrorMessage() {
    var errorMessage = $("#errorMessage").val();
    var xShoriMode = $("#hidShoriMode").val();
    var xDataMode = $("#hidDataMode").val();
    if (errorMessage &&
        (["10", "11"].indexOf(xShoriMode) !== -1 ||
            (xShoriMode === "1" && xDataMode === "1"))) {
        asShowAutoNumberErrorMessage(errorMessage);
    } else {
        asHideAutoNumberErrorMessage();
    }
}

/**
 * 再取得した仕入先ごとのデータをもとに表示制御を行う
 *
 * やる処理は以下の通り
 *
 * 承認ルートセレクトボックスの有効化/無効化制御（SVRでログオンのみ）
 * 企業食材CDの表示制御
 * 企業食材名称登録ルールの表示制御
 * 中分類セレクトボックスの制御（必須/任意/不可）
 * 追加配送ﾊﾟﾀｰﾝの表示制御
 * 消費税率区分の初期化（未取得の場合のみ）
 * 相場品使用区分チェック
 * 諸口区分チェック
 * 権限有無による制御
 * N価関連の表示制御
 *
 */
function asToggleDisplayByMasterSetting() {
    var xShoriMode = $("#hidShoriMode").val();
    var xDataMode = $("#hidDataMode").val();
    //承認ルート項目
    if (IS_SVR) {
        if (kigyoShiiresaki["shoninRouteUseKubun"] === "1" && shoninRouteSettingFlag !== "0") {
            $("#shoninRouteCodeInput").prop("disabled", false);
        } else {
            $("#shoninRouteCodeInput").prop("disabled", true);
        }
    } else {
        if (kigyoShiiresaki["shoninRouteUseKubun"] === "1" && shoninRouteSettingFlag !== "0") {
            $("#shoninRouteCodeRow").removeClass("display-none");
        } else {
            $("#shoninRouteCodeRow").addClass("display-none");
        }
    }
    //企業食材CD
    if (["10", "11"].indexOf(xShoriMode) !== -1 || (xShoriMode === "1" && xDataMode === "1" && ($("#isTmpGyoshaKigyoShokuzai").val() === "0" || registerRule["autoNumberKubun"] !== "2"))) {
        //新規、または承認（新規） かつ TMP_M_業者企業食材_1次承認 にデータ無しの場合のみ表示制御が必要（他の場合はラベル表示）
        var $autoKigyoShokuzaiCode = $("#autoKigyoShokuzaiCode");
        var $kigyoShokuzaiCodeLabel = $(".kigyo-shokuzai-code-label");
        var $kigyoShokuzaiCodeInput = $("#kigyoShokuzaiCodeInput");
        if (registerRule["autoNumberKubun"] === "2" || registerRule["autoNumberKubun"] === "3") {
            $autoKigyoShokuzaiCode.removeClass("display-none");
            $kigyoShokuzaiCodeLabel.addClass("display-none");
            $kigyoShokuzaiCodeInput.addClass("validate-through").trigger("change");
        } else {
            $autoKigyoShokuzaiCode.addClass("display-none");
            $kigyoShokuzaiCodeLabel.removeClass("display-none");
            $kigyoShokuzaiCodeInput.removeClass("validate-through");
            //企業食材CDの頭文字ラベル表示と最大桁数の設定
            var prefixKigyoShokuzaiCode = registerRule["kigyoShokuzaiCodePrefixKubun"] === "2" ? registerRule["kigyoShokuzaiCodePrefix"] : "";
            var maxLength = registerRule["kigyoShokuzaiCodeDigitKubun"] === "2" ? registerRule["kigyoShokuzaiCodeDigit"] : "13";
            $("#prefixKigyoShokuzaiCode").text(prefixKigyoShokuzaiCode);
            $kigyoShokuzaiCodeInput.attr("maxLength", maxLength - prefixKigyoShokuzaiCode.length);
            $("#kigyoShokuzaiCodeValidation").text("（半角" + maxLength + "文字以内）");
        }
    }
    //企業食材名称登録ルール
    if (registerRule["shokuzaiNameRegisterRule"] !== "" && xShoriMode !== "13") {
        $("#shokuzaiNameRegisterRule").text(registerRule["shokuzaiNameRegisterRule"]);
        $("#shokuzaiRegisterRuleArea").removeClass("display-none");
    } else {
        $("#shokuzaiNameRegisterRule").text("");
        $("#shokuzaiRegisterRuleArea").addClass("display-none");
    }
    //中分類CD
    var $chubunruiRequired = $("#chubunruiRequired");
    $("#chubunruiCode").prop("disabled", false);
    if ($chubunruiRequired.length > 0 && registerRule["required_Chubunrui"] === "1") {
        if (registerRule["inputControl_Chubunrui"] === "2") {
            //必須
            $chubunruiRequired.removeClass("display-none");
        } else if (registerRule["inputControl_Chubunrui"] === "3") {
            //任意
            $chubunruiRequired.addClass("display-none");
        } else if (registerRule["inputControl_Chubunrui"] === "1") {
            //不可
            $chubunruiRequired.addClass("display-none");
            $("#chubunruiCode").prop("disabled", true);
        }
    }
    //追加配送パターン
    var $addDeliveryPatternRow = $("#addDeliveryPatternRow");
    if (addDeliveryDisplayFlag === "1") {
        $addDeliveryPatternRow.removeClass("display-none");
    } else {
        $addDeliveryPatternRow.addClass("display-none");
    }
    //消費税率区分が未取得ならば初期値セット
    var $needInitializeTaxRateKubun = $("#needInitializeTaxRateKubun");
    if ($needInitializeTaxRateKubun.val() === "1") {
        $("#taxRateKubun").val(tradeSetting["taxRateKubun"]);
    }
    //仕入先セレクト変更時は常に初期値セットのため、初期化フラグを立てる
    $needInitializeTaxRateKubun.val("1");
    //相場品使用区分チェック
    $("#soubahinKubun").trigger("change");
    //諸口区分チェック
    var $shokuchiKubun = $("#shokuchiKubun");
    var $target = $("#honbuTanka, #newHonbuTanka, #tenpoTanka, #newTenpoTanka").filter(":not(.validate-through)");
    $target.addClass("validate-through");
    $shokuchiKubun.trigger("change");
    $target.removeClass("validate-through");
    //権限有無による制御
    if (xShoriMode === "1" || xShoriMode === "2" || xShoriMode === "3") {
        //承認（新規）の場合、新規登録権限区分。承認（更新）、または更新の場合は更新権限区分を参照する
        var xAuthority = (xDataMode === "1" ? registerRule["authorityInsert"] : registerRule["authorityUpdate"]) !== "2";
        if ((xAuthority && (tradeSetting["hacchuKubun"] - 0) > 2)) {
            //更新権限がある かつ 仕入先発注区分が FAX or 未参加 の場合、入力表示
            $(".authority-input").removeClass("display-none");
            $(".authority-label").addClass("display-none");
        } else {
            //ラベル表示
            $(".authority-input").addClass("display-none");
            $(".authority-label").removeClass("display-none");
            if (xAuthority) {
                //単価関連項目は更新権限さえあれば入力表示
                $(".authority-input-nPrice").removeClass("display-none");
                $(".authority-label-nPrice").addClass("display-none");
            } else {
                $(".authority-input-nPrice").addClass("display-none");
                $(".authority-label-nPrice").removeClass("display-none");
            }
        }
        if (xAuthority && ((tradeSetting["hacchuKubun"] - 0) > 2 ||
            (registerRule["kigyoKikakuTrustKubun"] === "2" || (registerRule["kigyoCode"] === "0" && kikakuTrustFlag === "1")))) {
            //権限がある かつ (仕入先発注区分がFAX or 未参加 または 規格委任する) 場合、規格入力表示
            $(".authority-input-kikaku").removeClass("display-none");
            $(".authority-label-kikaku").addClass("display-none");
        } else {
            $(".authority-input-kikaku").addClass("display-none");
            $(".authority-label-kikaku").removeClass("display-none");
        }
        //その他情報のラベル表示制御
        if (xAuthority) {
            $(".authority-input-another").removeClass("display-none");
            $(".authority-label-another").addClass("display-none");
        } else {
            $(".authority-input-another").addClass("display-none");
            $(".authority-label-another").removeClass("display-none");
        }
        //添付ファイルの？アイコン
        if (registerRule["authorityEdit_AttachmentFile"] === "2" && (tradeSetting["hacchuKubun"] - 0) <= 2) {
            $("#fileUploadInformation").addClass("display-none");
        } else {
            $("#fileUploadInformation").removeClass("display-none");
        }
        //商品情報管理区分
        var $infoKanriInput = $("#infoKanriInput");
        var $infoKanriLabel = $("#infoKanriLabel");
        if (xAuthority && registerRule["authorityUpdate_ItemInfoKanri"] !== "2") {
            $infoKanriInput.removeClass("display-none");
            $infoKanriLabel.addClass("display-none");
        } else {
            $infoKanriInput.addClass("display-none");
            $infoKanriLabel.removeClass("display-none");
        }
    }

    var $nPriceRow2 = $(".n-price-cell-2");
    //N価関連の表示制御
    if (tradeSetting["nPriceUseKubun"] === "1" && $shokuchiKubun.val() === "0") {
        //<td>要素の中身が表示されていれば<td>要素を表示する
        if (!$(".n-price-item-2").hasClass("display-none")) {
            $nPriceRow2.removeClass("display-none");
            $("#settingFlag2").val("1");
        }
        if (!$(".n-price-item-3").hasClass("display-none")) {
            $(".n-price-cell-3").removeClass("display-none");
            $("#settingFlag3").val("1");
        }
        //2価の列が非表示（非活性）のとき、単価追加ボタンの表示
        if ($nPriceRow2.find("input:disabled").length > 0 ||
            $(".n-price-cell-2:visible").length === 0) {
            $("#actionAddTanka1").removeClass("visibility-hidden");
        }
        $("#nPriceHeaderRow").removeClass("display-none");
    } else {
        $nPriceRow2.addClass("display-none");
        $(".n-price-cell-3").addClass("display-none");
        $("#actionAddTanka1").addClass("visibility-hidden");
        $("#nPriceHeaderRow").addClass("display-none");
        $("#settingFlag2").val("0");
        $("#settingFlag3").val("0");
    }
    if ((registerRule["authorityUpdate"] === "2" && xShoriMode === "2") || xShoriMode === "1") {
        //更新（食材）かつ更新権限が無い または 承認の場合、単価追加・削除ボタンを非表示化
        $("#actionAddTanka1").addClass("visibility-hidden");
        $("#actionAddTanka2").addClass("visibility-hidden");
        $("#actionDeleteTanka2").addClass("visibility-hidden");
        $("#actionDeleteTanka3").addClass("visibility-hidden");
    }
}

/**
 * 基本情報タブの基本情報を他のタブ情報に反映する
 */
function asUpdateOtherTabInformation() {
    var isHanseihin = $("#hanseihinKubun").val() === "1";
    var $tankaUnit = isHanseihin ? $("#zaikoUnit") : $("#tankaUnit");
    var textTankaUnit = $tankaUnit.val() === "-1" ? "" : $tankaUnit.find("option:selected").text();
    var $autoKigyoShokuzaiCode = $("#autoKigyoShokuzaiCode");
    var xShoriMode = $("#hidShoriMode").val();
    //参照フェーズの場合は処理不要
    if ($("#shoriPhase").val() !== "0") {
        if (["10", "11"].indexOf(xShoriMode) !== -1 || (xShoriMode === "1" && $("#hidDataMode").val() === "1" &&
            ($("#isTmpGyoshaKigyoShokuzai").val() === "0" || (registerRule !== undefined && registerRule["autoNumberKubun"] !== "2")))) {
            if (registerRule && (registerRule["autoNumberKubun"] === "2" || registerRule["autoNumberKubun"] === "3") && $autoKigyoShokuzaiCode.length > 0) {
                //自動付番された企業食材CD
                $("#shokuzaiCode_deliveryView, #shokuzaiCode_recipeView").html(aspit.trim($autoKigyoShokuzaiCode.text()));
            } else {
                //入力された企業食材CD
                $("#shokuzaiCode_deliveryView, #shokuzaiCode_recipeView").html(aspit.trim($("#prefixKigyoShokuzaiCode").text()) + $("#kigyoShokuzaiCodeInput").val());
            }
        } else {
            //新規でなければhidden値からセット
            $("#shokuzaiCode_deliveryView, #shokuzaiCode_recipeView").html($("#kigyoShokuzaiCode").val());
        }
        $("#kigyoCode_deliveryView, #kigyoCode_recipeView").html($("#selectKigyoCode").text());
        let kigyoCode = $("#kigyo").val();
        let kigyoName = (kigyoCode !== "0") ? $("#kigyo option:selected").text() : "";
        $("#kigyoName_deliveryView, #kigyoName_recipeView").html(kigyoName);
        $("#shokuzaiKana_deliveryView, #shokuzaiKana_recipeView").html($("#kigyoShokuzaiKana").val());
        $("#hanseihinKubun_deliveryView, #hanseihinKubun_recipeView").html(isHanseihin ? "半製品" : "食材");
        $("#tankaUnit_deliveryView, #tankaUnit_recipeView").html(textTankaUnit);
    }
}

/**
 * 単価指定方法の変更に伴う計算処理
 *
 * @param  {string} idHonbuTanka      本部単価ID
 * @param  {string} idTenpoTanka      店舗単価ID
 * @param  {string} idTenpoTankaKubun 店舗単価区分ID
 * @return {string} 店舗売価
 */
function priceCalculation(idHonbuTanka, idTenpoTanka, idTenpoTankaKubun) {
    var honbuTanka = $(idHonbuTanka).val();
    honbuTanka = honbuTanka - 0;
    var tenpoTanka = $(idTenpoTanka).val();
    tenpoTanka = tenpoTanka - 0;
    var tenpoTankaKubun = $(idTenpoTankaKubun).val();
    var result;

    switch (tenpoTankaKubun) {
        case "0":
            //UP率
            result = honbuTanka + honbuTanka * (tenpoTanka / 100);
            break;
        case "1":
            //UP金額
            result = honbuTanka + tenpoTanka;
            break;
        case "2":
            //固定金額
            result = tenpoTanka;
            break;
    }

    if (!isNaN(result)) {
        return aspit.numberFormat(result, 2);
    } else {
        return "0.00";
    }
}

/**
 * 配送パターン入力欄の活性/非活性
 *
 * @param flag 配送部門情報の入力を true:有効(活性化) / false:無効(非活性化)
 */
function changeDeliveryBumon(flag) {
    if (flag) {
        // 活性
        $("#actionAddHonbuDeliveryPattern, #actionSettingDeliveryNewPrice").show();
        $("#img_newChangePriceBeginDate_calender").removeClass("display-none");
        $("#img_newChangePriceBeginDate_calender_off").addClass("display-none");
        $("#tankaUnitHanseihinLabel").removeClass("display-none");
        $("#tankaUnitHanseihin").addClass("display-none").prop("disabled", true);
        $("#tankaUnitHanseihinCellLabel").removeClass("display-none");
        $("#tankaUnitHanseihinSearch").addClass("display-none");
        $("#deliveryTable").find(".required-icon").removeClass("display-none");
        $("#honbuDeliveryPatternCode, #honbuHacchuUnit, #honbuIrisu, #zaikoUnit, " +
            "#changePrice, #changePriceKubun, #newChangePrice, #newChangePriceKubun, " +
            "#newChangePriceBeginDate_Y, #newChangePriceBeginDate_M, #newChangePriceBeginDate_D").filter(":not(input[type=hidden])").prop("disabled", false);
    } else {
        // 非活性
        $("#actionAddHonbuDeliveryPattern, #actionSettingDeliveryNewPrice").hide();
        $("#img_newChangePriceBeginDate_calender").addClass("display-none");
        $("#img_newChangePriceBeginDate_calender_off").removeClass("display-none");
        $("#tankaUnitHanseihinLabel").addClass("display-none");
        $("#tankaUnitHanseihin").removeClass("display-none").prop("disabled", false);
        $("#tankaUnitHanseihinCellLabel").addClass("display-none");
        $("#tankaUnitHanseihinSearch").removeClass("display-none");
        $("#deliveryTable").find(".required-icon").addClass("display-none");
        $("#honbuDeliveryPatternCode, #honbuHacchuUnit, #honbuIrisu, #zaikoUnit, " +
            "#changePrice, #changePriceKubun, #newChangePrice, #newChangePriceKubun, " +
            "#newChangePriceBeginDate_Y, #newChangePriceBeginDate_M, #newChangePriceBeginDate_D").filter(":not(input[type=hidden])").prop("disabled", true);
    }
    $(".delivery-bumon-unit-row").find("select").trigger("change");
}

/**
 * 入力チェックの有効化/無効化の切替（入力状態でないN価などをスルーするため）
 *
 */
function asToggleValidateThroughClass() {
    var isEnableTanka2 = $("#settingFlag2").val() === "1";
    var isEnableTanka3 = $("#settingFlag3").val() === "1";
    var targetId = "#honbuTanka2, #tenpoTanka2, #tenpoTankaKubun2, #newHonbuTanka2, #newTenpoTanka2, #newTenpoTankaKubun2, #hacchuUnit2, #irisu2";
    var $target2 = $(targetId);
    targetId = "#honbuTanka3, #tenpoTanka3, #tenpoTankaKubun3, #newHonbuTanka3, #newTenpoTanka3, #newTenpoTankaKubun3, #hacchuUnit3, #irisu3";
    var $target3 = $(targetId);
    //2価
    if (isEnableTanka2) {
        $target2.removeClass("validate-through");
    } else {
        $target2.addClass("validate-through");
    }
    //3価
    if (isEnableTanka3) {
        $target3.removeClass("validate-through");
    } else {
        $target3.addClass("validate-through");
    }
}

/**
 * 說明用レイヤーの表示
 *
 */
function asOpenInformationLayer(vObj) {
    var $layerInformationContainer = $("#layerInformationContainer");
    var $layerInformationBackground = $("#layerInformationBackground");
    var label = vObj.data("label");
    var text = vObj.data("text");
    $("#layerInformationLabel").html(label);
    $("#layerInformationText").html(text);

    var display_width = $(window).width();
    var display_height = $(window).height();
    var block_width = $layerInformationContainer.width();
    var block_height = $layerInformationContainer.height();
    var top = $(window).scrollTop() + (display_height - block_height) / 2;
    var left = (display_width - block_width) / 2;
    $layerInformationContainer.css("top", top + "px");
    $layerInformationContainer.css("left", left + "px");

    $("#layerInformationContainer, #layerInformationBackground").show();
    aspit.resizeLayerBackground($layerInformationBackground);
}

function asCloseInformationLayer() {
    $("#layerInformationContainer, #layerInformationBackground").hide();
}

/**
 * 入力値の検証
 * 再帰呼び出しは全単価項目のチェック用
 *
 * @param vObj {Object} 検証対象
 * @param vEventType {string} "normal":各changeイベント、"recall":再帰呼び出し、"numeric":桁数チェックのみ、"next":次のフェーズへの遷移前
 */
function asValidateInput(vObj, vEventType) {
    if (vObj.prop("id") === "kigyoShokuzaiCodeInput" && $("#kigyo").val() === "0") {
        vObj.closest("td").find(".validate-alert").remove();
        return;
    }

    if (vEventType !== "numeric") {
        if (vObj.prop("type") === "hidden" || vObj.is(":disabled")) {
            //hidden値と非活性の要素はチェック対象外
            if (vObj.is(":disabled")) {
                //入力項目が非活性の場合はチェックＯＫ
                vObj.parent().find(".validate-alert").remove();
            }
            return;
        }

        if (!$("#cookUnitUseKubun2").is(":checked") && vObj.parents("td").hasClass("cook-info-2")) {
            //調理単位２を使用しない場合、調理単位２の各項目はチェックＯＫ
            vObj.parent().find(".validate-alert").remove();
            return;
        }
        if (!$("#cookUnitUseKubun3").is(":checked") && vObj.parents("td").hasClass("cook-info-3")) {
            //調理単位３を使用しない場合、調理単位３の各項目はチェックＯＫ
            vObj.parent().find(".validate-alert").remove();
            return;
        }
    }

    var xType = vObj.data("validate");
    var xId = vObj.prop("id");
    var xValue = vObj.val();
    var xHtml = "";
    var addMessage = function (vMessage) {
        if (vMessage === "") {
            return;
        }
        xHtml += "<div class=\"validate-alert\">" + vMessage + "</div>";
    };
    //再帰呼び出し時は単価の個別チェックのみ
    if (vEventType !== "recall") {
        var xThisYear = "";
        var xThisMonth = "";
        var xThisDay = "";
        if (xType === "date") {
            xThisYear = $("#" + xId.slice(0, -2) + "_Y").val();
            xThisMonth = $("#" + xId.slice(0, -2) + "_M").val();
            xThisDay = $("#" + xId.slice(0, -2) + "_D").val();
        }

        //必須チェック（必須アイコンがあればチェック実施）
        if (vObj.is(":visible") && (vObj.parents("td").prev("td").find("img.required-icon:not(.display-none)").length > 0 ||
            ["honbuTanka2", "honbuTanka3", "tenpoTanka2", "tenpoTanka3", "hacchuUnit2", "hacchuUnit3", "irisu2", "irisu3",
                "newHonbuTanka2_TankaLayer", "newHonbuTanka3_TankaLayer", "newTenpoTanka2_TankaLayer", "newTenpoTanka3_TankaLayer"].indexOf(vObj.prop("id")) !== -1)) {
            //validate-throughクラスを持っている要素は対象外とする
            if (!vObj.hasClass("validate-through")) {
                switch (vObj.prop("tagName")) {
                    case "INPUT":
                        if (!aspit.notEmpty(xValue)) {
                            addMessage("入力してください。");
                        }
                        break;
                    case "SELECT":
                        if (xId.indexOf("TankaKubun") !== -1 || xId.indexOf("PriceKubun") !== -1) {
                            //単価適用区分は未選択が無いのでチェック不要
                        } else if (xId === "chubunruiCode") {
                            //中分類CDは、選択肢が「無し」のみの場合チェック不要
                            if (vObj.find("option").length > 1 && xValue === "0") {
                                addMessage("選択してください。");
                            }
                        } else if (xId.indexOf("Unit") !== -1) {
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
                    addMessage("正数を入力してください。");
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
    var xFunctionValidateNumeric = function ($target, intDigit, decDigit) {
        var value = $target.val();
        if (value === "" || !aspit.isValidNumeric(value)) {
            //不正な入力値はスルー
            return "";
        } else {
            value = "" + (value - 0);
        }
        var numericData = aspit.getNumericData(value);
        if (typeof intDigit === "number" && isFinite(intDigit)) {
            if (numericData["intDigit"] > intDigit) {
                //整数部桁数オーバー
                aspit.setFocus($target);
                return getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_DIGIT, "", intDigit).substr(1);
            }
        }
        decDigit = (typeof decDigit === "number" && isFinite(decDigit)) ? decDigit : 0;
        if (numericData["decDigit"] > decDigit) {
            //小数部桁数オーバー
            aspit.setFocus($target);
            if (decDigit === 0) {
                return getAspitMessage(CODE_VALIDATE_ILLEGAL_DECIMAL, "").substr(1);
            } else {
                return getAspitMessage(CODE_VALIDATE_OUT_OF_DEC_DIGIT, "", decDigit).substr(1);
            }
        } else {
            for (var idx = numericData["decDigit"]; idx < decDigit; idx++) {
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
        var $inputValidation = vObj.parents("td").find(".form-input-validation");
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

    if (vEventType === "numeric") {
        //桁数チェックのみの場合、ここまで
        return true;
    }

    //項目個別チェック
    var $shokuchiKubun = $("#shokuchiKubun");
    var $hanseihinKubun = $("#hanseihinKubun");
    var xSelector = "";
    var honbuTanka = $("#honbuTanka").val();
    var honbuTanka2 = $("#honbuTanka2").val();
    var honbuTanka3 = $("#honbuTanka3").val();
    var tenpoTanka = $("#tenpoTanka").val();
    var tenpoTanka2 = $("#tenpoTanka2").val();
    var tenpoTanka3 = $("#tenpoTanka3").val();
    var newHonbuTanka = $("#newHonbuTanka").val();
    var newHonbuTanka2 = $("#newHonbuTanka2").val();
    var newHonbuTanka3 = $("#newHonbuTanka3").val();
    var newTenpoTanka = $("#newTenpoTanka").val();
    var newTenpoTanka2 = $("#newTenpoTanka2").val();
    var newTenpoTanka3 = $("#newTenpoTanka3").val();
    var newHonbuTanka_TankaLayer = $("#newHonbuTanka_TankaLayer").val();
    var newHonbuTanka2_TankaLayer = $("#newHonbuTanka2_TankaLayer").val();
    var newHonbuTanka3_TankaLayer = $("#newHonbuTanka3_TankaLayer").val();
    var newTenpoTanka_TankaLayer = $("#newTenpoTanka_TankaLayer").val();
    var newTenpoTanka2_TankaLayer = $("#newTenpoTanka2_TankaLayer").val();
    var newTenpoTanka3_TankaLayer = $("#newTenpoTanka3_TankaLayer").val();
    //新開始日チェック用
    var $newTankaHanseihin = $("#newTankaHanseihin");
    var $newChangePrice = $("#newChangePrice");
    var alertDeleteFlag = false;

    /**
     * 新単価開始日必須チェック
     *
     * @param {string} vPrefix 日付入力要素のプレフィックス
     */
    var xFunctionValidateNewPriceBeginDate = function (vPrefix) {
        //既にエラーがあれば処理不要
        if (xHtml === "") {
            var xIsSettingNewTanka = false;
            var $newPriceBeginDate_Y = $("#" + vPrefix + "_Y");
            if (vPrefix.indexOf("Hanseihin") !== -1) {
                //半製品
                xIsSettingNewTanka = (($("#newTankaHanseihin").val() - 0) > 0);
            } else if (vPrefix.indexOf("Change") !== -1) {
                //振替単価
                xIsSettingNewTanka = (($("#newChangePrice").val() - 0) > 0);
            } else if (vPrefix.indexOf("TankaLayer") !== -1) {
                //単価設定レイヤ
                xIsSettingNewTanka = ((newHonbuTanka_TankaLayer - 0) > 0 || (newHonbuTanka2_TankaLayer - 0) > 0 || (newHonbuTanka3_TankaLayer - 0) > 0 ||
                    (newTenpoTanka_TankaLayer - 0) > 0 || (newTenpoTanka2_TankaLayer - 0) > 0 || (newTenpoTanka3_TankaLayer - 0) > 0);
            } else {
                //新単価
                xIsSettingNewTanka = ((newHonbuTanka - 0) > 0 || (newHonbuTanka2 - 0) > 0 || (newHonbuTanka3 - 0) > 0 ||
                    (newTenpoTanka - 0) > 0 || (newTenpoTanka2 - 0) > 0 || (newTenpoTanka3 - 0) > 0);
            }
            if (xIsSettingNewTanka) {
                //新単価に入力がある場合のみ
                if ($newPriceBeginDate_Y.val() === "" && $("#" + vPrefix + "_M").val() === "" && $("#" + vPrefix + "_D").val() === "") {
                    $newPriceBeginDate_Y.parents("td").find(".validate-alert").remove();
                    $newPriceBeginDate_Y.parents("td").append("<div class=\"validate-alert\">入力してください。</div>");
                    alertDeleteFlag = true;
                }
            } else {
                //入力が無ければエラー無し
                $newPriceBeginDate_Y.parents("td").find(".validate-alert").remove();
            }
        }
    };

    switch (xId) {
        case "kigyoShokuzaiCodeInput":
            //入力値があれば登録ルールに基づいた入力チェック
            if (!vObj.hasClass("validate-through") && xValue !== "") {
                var maxLengthKigyoShokuzai = (registerRule["kigyoShokuzaiCodeDigitKubun"] === "2" ? registerRule["kigyoShokuzaiCodeDigit"] : "13") - 0;
                if (!aspit.isValidMaxLength(xValue, maxLengthKigyoShokuzai - registerRule["kigyoShokuzaiCodePrefix"].length)) {
                    addMessage("食材登録ルール設定の桁数" + maxLengthKigyoShokuzai + "桁以上の値が入力されています。（※頭文字込み）" + maxLengthKigyoShokuzai + "桁以内で設定してください。");
                } else if (registerRule["useCodeRangeKubun"] === "2") {
                    //企業食材CDのゼロ埋めと範囲チェック
                    vObj.val(("0000000000000" + xValue).substr(-(maxLengthKigyoShokuzai - registerRule["kigyoShokuzaiCodePrefix"].length)));
                    if (registerRule["useCodeRangeFrom"] !== "" && registerRule["useCodeRangeTo"] !== "" && !(vObj.val() >= registerRule["useCodeRangeFrom"] && vObj.val() <= registerRule["useCodeRangeTo"])) {
                        addMessage("食材登録ルール設定の使用コード範囲外のコードが入力されています。");
                    }
                }
            }
            break;
        case "kigyoShokuzaiName":
        case "gyoshaShokuzaiNameInput":
            if (!aspit.isValidMaxLength(xValue, 50)) {
                addMessage("全角25文字以内で入力してください。");
            }
            if (xValue.indexOf(",") !== -1) {
                addMessage("半角カンマは使用できません。");
            }
            if (xValue.indexOf("'") !== -1) {
                addMessage("半角シングルクォートは使用できません。");
            }
            if (xValue.indexOf("\"") !== -1) {
                addMessage("半角ダブルクォートは使用できません。");
            }
            break;
        case "kigyoShokuzaiKana":
        case "gyoshaShokuzaiKanaInput":
            if (!aspit.isValidMaxLength(xValue, 30)) {
                addMessage("半角ｶﾅ30文字以内で入力してください。");
            }
            if (xValue.indexOf(",") !== -1) {
                addMessage("半角カンマは使用できません。");
            }
            if (xValue.indexOf("'") !== -1) {
                addMessage("半角シングルクォートは使用できません。");
            }
            if (xValue.indexOf("\"") !== -1) {
                addMessage("半角ダブルクォートは使用できません。");
            }
            break;
        case "handlingDateStart_Y":
        case "handlingDateStart_M":
        case "handlingDateStart_D":
        case "handlingDateEnd_Y":
        case "handlingDateEnd_M":
        case "handlingDateEnd_D":
        case "handlingDateStartHanseihin_Y":
        case "handlingDateStartHanseihin_M":
        case "handlingDateStartHanseihin_D":
        case "handlingDateEndHanseihin_Y":
        case "handlingDateEndHanseihin_M":
        case "handlingDateEndHanseihin_D":
            //新単価開始日との相関チェック
            if (xId.indexOf("DateStart") !== -1) {
                if ($hanseihinKubun.val() === "1") {
                    $("#newPriceBeginDateHanseihin_Y").trigger("change");
                } else {
                    $("#newPriceBeginDate_Y").trigger("change");
                }
            }
            //開始日終了日の範囲チェック
            var xHandlingDateStart = aspit.getDateByPrefix("handlingDateStart");
            var xHandlingDateEnd = aspit.getDateByPrefix("handlingDateEnd");
            if (xHandlingDateStart !== "" && xHandlingDateEnd !== "") {
                var momentStart = moment(xHandlingDateStart);
                var momentEnd = moment(xHandlingDateEnd);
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
            if ($hanseihinKubun.val() !== "1") {
                //仕入先開始日終了日との比較チェック
                var xSettingDate = aspit.getDateByPrefix(xId.slice(0, -2));
                var $xShiiresakiDate = $("#" + xId.slice(0, -2) + "_Gyosha");
                if ($xShiiresakiDate.length > 0) {
                    if (xSettingDate !== "" && $xShiiresakiDate.val() !== "") {
                        var momentSetting = moment(xSettingDate);
                        var momentShiiresaki = moment($xShiiresakiDate.val());
                        if (xId.indexOf("DateStart") !== -1) {
                            if (momentShiiresaki.isAfter(momentSetting, "day")) {
                                $("#handlingDateStartCaution").removeClass("display-none");
                            } else {
                                $("#handlingDateStartCaution").addClass("display-none");
                            }
                        } else {
                            if (momentSetting.isAfter(momentShiiresaki, "day")) {
                                $("#handlingDateEndCaution").removeClass("display-none");
                            } else {
                                $("#handlingDateEndCaution").addClass("display-none");
                            }
                        }
                    }
                }
            }
            break;
        case "jishaKanriItem":
            if (!aspit.isValidMaxLength(xValue, 50)) {
                addMessage("全角25文字以内で入力してください。");
            }
            if (xValue.indexOf(",") !== -1) {
                addMessage("半角カンマは使用できません。");
            }
            if (xValue.indexOf("'") !== -1) {
                addMessage("半角シングルクォートは使用できません。");
            }
            if (xValue.indexOf("\"") !== -1) {
                addMessage("半角ダブルクォートは使用できません。");
            }
            break;
        case "kikakuNameInput":
            if (!aspit.isValidMaxLength(xValue, 20)) {
                addMessage("全角10文字以内で入力してください。");
            }
            if (xValue.indexOf(",") !== -1) {
                addMessage("半角カンマは使用できません。");
            }
            if (xValue.indexOf("'") !== -1) {
                addMessage("半角シングルクォートは使用できません。");
            }
            if (xValue.indexOf("\"") !== -1) {
                addMessage("半角ダブルクォートは使用できません。");
            }
            break;
        case "kikakuKanaInput":
            if (!aspit.isValidMaxLength(xValue, 20)) {
                addMessage("半角ｶﾅ20文字以内で入力してください。");
            }
            if (xValue.indexOf(",") !== -1) {
                addMessage("半角カンマは使用できません。");
            }
            if (xValue.indexOf("'") !== -1) {
                addMessage("半角シングルクォートは使用できません。");
            }
            if (xValue.indexOf("\"") !== -1) {
                addMessage("半角ダブルクォートは使用できません。");
            }
            break;
        case "deliveryPatternCodeInput":
            var $addDeliveryPatternCodeList = $("#addDeliveryPatternCodeList");
            if ($addDeliveryPatternCodeList.length > 0) {
                if ($addDeliveryPatternCodeList.val().split(",").indexOf($("#deliveryPatternCodeInput").val()) !== -1) {
                    addMessage("選択の配送パターンは、追加配送パターンとして設定済みです。");
                }
            }
            break;
        case "honbuDeliveryPatternCode":
            var $addHonbuDeliveryPatternCodeList = $("#addHonbuDeliveryPatternCodeList");
            if ($addHonbuDeliveryPatternCodeList.length > 0) {
                if ($addHonbuDeliveryPatternCodeList.val().split(",").indexOf($("#honbuDeliveryPatternCode").val()) !== -1) {
                    addMessage("選択の配送パターンは、追加配送パターンとして設定済みです。");
                }
            }
            break;
        case "honbuTanka":
        case "honbuTanka2":
        case "honbuTanka3":
        case "tenpoTanka":
        case "tenpoTanka2":
        case "tenpoTanka3":
        case "newHonbuTanka":
        case "newHonbuTanka2":
        case "newHonbuTanka3":
        case "newTenpoTanka":
        case "newTenpoTanka2":
        case "newTenpoTanka3":
        case "newHonbuTanka_TankaLayer":
        case "newHonbuTanka2_TankaLayer":
        case "newHonbuTanka3_TankaLayer":
        case "newTenpoTanka_TankaLayer":
        case "newTenpoTanka2_TankaLayer":
        case "newTenpoTanka3_TankaLayer":
            if (vEventType !== "recall") {
                //通常のチェック処理
                if (xId.indexOf("new") !== -1) {
                    //新単価開始日のチェック
                    var xBeginDateSuffix = "";
                    if (vObj.prop("id").indexOf("TankaLayer") !== -1) {
                        xBeginDateSuffix = "_TankaLayer";
                    }
                    //必須チェック
                    xFunctionValidateNewPriceBeginDate("newPriceBeginDate" + xBeginDateSuffix);
                    if (aspit.getDateByPrefix("newPriceBeginDate" + xBeginDateSuffix) !== "") {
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
                    var xMessage = $(this).text();
                    //ゼロチェックエラーはこの後実施するのでスルー
                    if (xMessage.indexOf("その他の単価項目は０以外設定できません。") === -1) {
                        addMessage(xMessage);
                    }
                });
            }
            //ゼロチェックエラーは再帰呼び出し時か、次のフェーズ遷移時のみ実施
            if (vEventType !== "normal") {
                var tenpoTankaKubun = $("#tenpoTankaKubun").val();
                var tenpoTankaKubun2 = $("#tenpoTankaKubun2").val();
                var tenpoTankaKubun3 = $("#tenpoTankaKubun3").val();
                var newTenpoTankaKubun = $("#newTenpoTankaKubun").val();
                var newTenpoTankaKubun2 = $("#newTenpoTankaKubun2").val();
                var newTenpoTankaKubun3 = $("#newTenpoTankaKubun3").val();
                var newTenpoTankaKubun_TankaLayer = $("#newTenpoTankaKubun_TankaLayer").val();
                var newTenpoTankaKubun2_TankaLayer = $("#newTenpoTankaKubun2_TankaLayer").val();
                var newTenpoTankaKubun3_TankaLayer = $("#newTenpoTankaKubun3_TankaLayer").val();
                var isSetting2 = $("#settingFlag2").val() === "1";
                var isSetting3 = $("#settingFlag3").val() === "1";
                var isNewPriceSetting = aspit.getDateByPrefix("newPriceBeginDate") !== "";
                var xMessage = "単価の設定でいずれかの単価を０設定した場合、その他の単価項目は０以外設定できません。";
                switch (vObj.prop("id")) {
                    case "honbuTanka":
                    case "honbuTanka2":
                    case "honbuTanka3":
                        xMessage += "※旧単価情報";
                        if (xValue !== "0.00" && xValue !== "" && (honbuTanka === "0.00" || (isSetting2 && honbuTanka2 === "0.00") || (isSetting3 && honbuTanka3 === "0.00"))) {
                            addMessage(xMessage);
                        }
                        break;
                    case "tenpoTanka":
                    case "tenpoTanka2":
                    case "tenpoTanka3":
                        xMessage += "※旧単価情報";
                        if (xValue !== "0.00" && xValue !== "" &&
                            ((tenpoTanka === "0.00" && tenpoTankaKubun === "2") || (isSetting2 && tenpoTanka2 === "0.00" && tenpoTankaKubun2 === "2") || (isSetting3 && tenpoTanka3 === "0.00" && tenpoTankaKubun3 === "2"))) {
                            addMessage(xMessage);
                        }
                        break;
                    case "newHonbuTanka":
                    case "newHonbuTanka2":
                    case "newHonbuTanka3":
                        xMessage += "※新単価情報";
                        if (isNewPriceSetting && xValue !== "0.00" && xValue !== "" && (newHonbuTanka === "0.00" || (isSetting2 && newHonbuTanka2 === "0.00") || (isSetting3 && newHonbuTanka3 === "0.00"))) {
                            addMessage(xMessage);
                        }
                        break;
                    case "newTenpoTanka":
                    case "newTenpoTanka2":
                    case "newTenpoTanka3":
                        xMessage += "※新単価情報";
                        if (isNewPriceSetting && xValue !== "0.00" && xValue !== "" &&
                            ((newTenpoTanka === "0.00" && newTenpoTankaKubun === "2") || (isSetting2 && newTenpoTanka2 === "0.00" && newTenpoTankaKubun2 === "2") || (isSetting3 && newTenpoTanka3 === "0.00" && newTenpoTankaKubun3 === "2"))) {
                            addMessage(xMessage);
                        }
                        break;
                    case "newHonbuTanka_TankaLayer":
                    case "newHonbuTanka2_TankaLayer":
                    case "newHonbuTanka3_TankaLayer":
                        xMessage += "※新単価情報";
                        if (xValue !== "0.00" && xValue !== "" && (newHonbuTanka_TankaLayer === "0.00" || (isSetting2 && newHonbuTanka2_TankaLayer === "0.00") || (isSetting3 && newHonbuTanka3_TankaLayer === "0.00"))) {
                            addMessage(xMessage);
                        }
                        break;
                    case "newTenpoTanka_TankaLayer":
                    case "newTenpoTanka2_TankaLayer":
                    case "newTenpoTanka3_TankaLayer":
                        xMessage += "※新単価情報";
                        if (xValue !== "0.00" && xValue !== "" &&
                            ((newTenpoTanka_TankaLayer === "0.00" && newTenpoTankaKubun_TankaLayer === "2") || (isSetting2 && newTenpoTanka2_TankaLayer === "0.00" && newTenpoTankaKubun2_TankaLayer === "2") || (isSetting3 && newTenpoTanka3_TankaLayer === "0.00" && newTenpoTankaKubun3_TankaLayer === "2"))) {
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
                if (vObj.prop("id").indexOf("TankaLayer") !== -1) {
                    xSelector = "#newHonbuTanka_TankaLayer, #newHonbuTanka2_TankaLayer, #newHonbuTanka3_TankaLayer, ";
                    xSelector += "#newTenpoTanka_TankaLayer, #newTenpoTanka2_TankaLayer, #newTenpoTanka3_TankaLayer";
                } else {
                    if (vObj.prop("id").indexOf("new") !== -1) {
                        xSelector = "#newHonbuTanka, #newHonbuTanka2, #newHonbuTanka3, #newTenpoTanka, #newTenpoTanka2, #newTenpoTanka3";
                    } else {
                        xSelector = "#honbuTanka, #honbuTanka2, #honbuTanka3, #tenpoTanka, #tenpoTanka2, #tenpoTanka3";
                    }
                }
                $(xSelector).filter(":visible").each(function () {
                    asValidateInput($(this), "recall");
                });
                return;
            }
            break;
        case "tenpoTankaKubun":
        case "tenpoTankaKubun2":
        case "tenpoTankaKubun3":
        case "newTenpoTankaKubun":
        case "newTenpoTankaKubun2":
        case "newTenpoTankaKubun3":
        case "newTenpoTankaKubun_TankaLayer":
        case "newTenpoTankaKubun2_TankaLayer":
        case "newTenpoTankaKubun3_TankaLayer":
        case "changePriceKubun":
        case "newChangePriceKubun":
            //桁数表示の変更
            var validationText = vObj.val() === "0" ? "（整数3桁、小数2桁以内）" : "（整数7桁、小数2桁以内）";
            vObj.parents("td").find(".tenpo-tanka-validation").text(validationText);
            //店舗単価区分の変更時は、入力があれば店舗単価のチェックを行う
            var $tempObj = $("#" + xId.replace("Kubun", ""));
            if ($tempObj.val() !== "") {
                $tempObj.trigger("change");
            }
            break;
        case "newTankaHanseihin":
            //新単価開始日のチェック
            xFunctionValidateNewPriceBeginDate("newPriceBeginDateHanseihin");
            if ($hanseihinKubun.val() === "1") {
                if (aspit.getDateByPrefix("newPriceBeginDateHanseihin") !== "") {
                    //新単価 かつ 新単価開始日の設定有り の場合のみ、単価入力必須
                    if (xValue === "") {
                        addMessage("入力してください。");
                    }
                }
            }
            break;
        case "newChangePrice":
            //新単価開始日のチェック
            xFunctionValidateNewPriceBeginDate("newChangePriceBeginDate");
            if (aspit.getDateByPrefix("newChangePriceBeginDate") !== "") {
                //新単価 かつ 新単価開始日の設定有り の場合のみ、単価入力必須
                if (xValue === "") {
                    addMessage("入力してください。");
                }
            }
            break;
        case "newPriceBeginDate_Y":
        case "newPriceBeginDate_M":
        case "newPriceBeginDate_D":
            xFunctionValidateNewPriceBeginDate("newPriceBeginDate");
            //新単価との相関チェック
            $("#newHonbuTanka, #newTenpoTanka, #newHonbuTanka2, #newTenpoTanka2, #newHonbuTanka3, #newTenpoTanka3").trigger("change");
            //新単価開始日が取扱開始日より前であればＮＧ
            if (aspit.getDateByPrefix("newPriceBeginDate") !== "" && aspit.getDateByPrefix("newPriceBeginDate") < aspit.getDateByPrefix("handlingDateStart")) {
                addMessage("取扱開始日以降の日付を入力してください。");
            }
            break;
        case "newPriceBeginDateHanseihin_Y":
        case "newPriceBeginDateHanseihin_M":
        case "newPriceBeginDateHanseihin_D":
            xFunctionValidateNewPriceBeginDate("newPriceBeginDateHanseihin");
            //新単価との相関チェック
            $newTankaHanseihin.trigger("change");
            //新単価開始日が取扱開始日より前であればＮＧ
            if (aspit.getDateByPrefix("newPriceBeginDateHanseihin") !== "" && aspit.getDateByPrefix("newPriceBeginDateHanseihin") < aspit.getDateByPrefix("handlingDateStartHanseihin")) {
                addMessage("取扱開始日以降の日付を入力してください。");
            }
            break;
        case "newPriceBeginDate_TankaLayer_Y":
        case "newPriceBeginDate_TankaLayer_M":
        case "newPriceBeginDate_TankaLayer_D":
            xFunctionValidateNewPriceBeginDate("newPriceBeginDate_TankaLayer");
            //新単価との相関チェック
            $("#newHonbuTanka_TankaLayer, #newTenpoTanka_TankaLayer, #newHonbuTanka2_TankaLayer, #newTenpoTanka2_TankaLayer, #newHonbuTanka3_TankaLayer, #newTenpoTanka3_TankaLayer").trigger("change");
            break;
        case "newChangePriceBeginDate_Y":
        case "newChangePriceBeginDate_M":
        case "newChangePriceBeginDate_D":
            xFunctionValidateNewPriceBeginDate("newChangePriceBeginDate");
            //新単価との相関チェック
            $newChangePrice.trigger("change");
            break;
        case "irisu":
        case "irisu2":
        case "irisu3":
        case "honbuIrisu":
            if (xValue <= 0 && xValue !== "") {
                addMessage("0以下の数値は入力できません。");
            }
            break;
        case "memo":
        case "memo2":
        case "memo3":
            if (!aspit.isValidMaxLength(xValue, 100)) {
                addMessage("全角50文字以内で入力してください。");
            }
            if (xValue.indexOf(",") !== -1) {
                addMessage("半角カンマは使用できません。");
            }
            if (xValue.indexOf("'") !== -1) {
                addMessage("半角シングルクォートは使用できません。");
            }
            if (xValue.indexOf("\"") !== -1) {
                addMessage("半角ダブルクォートは使用できません。");
            }
            break;
        case "soubahinKubun":
            if (kigyoShiiresaki["soubahinUseKubun"] === "0" && xValue !== "0") {
                addMessage("相場品使用区分が「使用不可」のため「相場品」の登録はできません。");
            }
            break;
    }
    //エラー内容の書き出し
    if (xId.indexOf("TankaKubun") !== -1 || xId.indexOf("PriceKubun") !== -1) {
        return;
    }
    if (vObj.parents("td").find(".validate-alert").html() && !alertDeleteFlag) {
        vObj.parents("td").find(".validate-alert").remove();
    }
    vObj.parents("td").append(xHtml);
}

/**
 * 店舗単価適用区分のチェック処理
 *
 * @return boolean チェック成否
 */
function asValidateTenpoTankaKubun() {
    if ($(".validate-alert").length === 0) {
        var isSetting2 = $("#settingFlag2").val() === "1";
        var isSetting3 = $("#settingFlag3").val() === "1";
        var $tenpoTankaKubun = $("#tenpoTankaKubun");
        var $tenpoTankaKubun2 = isSetting2 ? $("#tenpoTankaKubun2") : $tenpoTankaKubun;
        var $tenpoTankaKubun3 = isSetting3 ? $("#tenpoTankaKubun3") : $tenpoTankaKubun;
        var $newTenpoTankaKubun = $("#newTenpoTankaKubun");
        var $newTenpoTankaKubun2 = isSetting2 ? $("#newTenpoTankaKubun2") : $newTenpoTankaKubun;
        var $newTenpoTankaKubun3 = isSetting3 ? $("#newTenpoTankaKubun3") : $newTenpoTankaKubun;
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
 *
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer,#errorDeliveryPatternTableContainer").addClass("display-none");
}

/**
 * 自動付番エラーメッセージの表示処理。
 *
 * @param vMessage 指定メッセージ
 */
function asShowAutoNumberErrorMessage(vMessage) {
    $("#autoNumberErrorMessageText").html(aspit.lfToBr(vMessage));
    $("#autoNumberErrorMessageContainer").removeClass("display-none");
}

/**
 * 自動付番エラーメッセージの非表示化処理。
 *
 */
function asHideAutoNumberErrorMessage() {
    $("#autoNumberErrorMessageText").empty();
    $("#autoNumberErrorMessageContainer").addClass("display-none");
}

/**
 * 確認フェーズから完了フェーズへ表示を切り替える
 *
 * @param vMessage    完了メッセージ
 * @param vShokuzaiId 食材ID
 */
function asChangeConfirmToComplete(vMessage, vShokuzaiId) {
    var xFunction = function () {
        aspit.scrollTop();
        //正常時、完了画面の表示制御
        $("#confirmFormShokuzaiId").val(vShokuzaiId);
        //完了メッセージ
        asShowMainMessage(vMessage);
        asHideAutoNumberErrorMessage();
        //ステップの背景色変更
        asToggleProcessStep();
        //コマンドボタン
        asToggleDisplayCommandButton(CODE_SUCCESSFUL);
        //完了メッセージの下に表示されるボタン・メッセージの表示制御
        asToggleDisplayActionButton();
        $("#completePhaseTextButtonArea").removeClass("display-none");
        $("#completeMessageArea").removeClass("display-none");
        //却下・差し戻し理由をラベル表示に切り替え
        $("#reasonInputArea").addClass("display-none");
        if ($("#reasonReferLabel").text() !== "") {
            $("#reasonReferArea").removeClass("display-none");
        }
    };
    //完了フェーズに移行
    $("#shoriPhase").val("3");
    $("#hidShokuzaiId").val(vShokuzaiId);
    if ($("#hidShoriMode").val() === "2" && $("#executeButtonId").val() === "commandUpdate") {
        //更新（食材）の完了時はDB値を再読み込みして完了画面を表示する
        aspit.load({
            selector: "#shokuzaiInformationContainer"
            , name: "asLoadShokuzai"
            , url: URL_LOAD_SHOKUZAI
            , data: aspit.getFormData(inputForm, null, null)
            , success: function () {
                switch ($("#resultCode").val() - 0) {
                    case CODE_SUCCESSFUL:
                        var resultMessage = $("#resultMessage").val();
                        if (resultMessage === "") {
                            xFunction();
                        } else {
                            //エラー画面遷移時用
                            asShowMainMessage(resultMessage);
                            $("#shokuzai_register_steps, #shokuzai_delete_steps").hide();
                            $(".command-button:not(#commandWindowClose)").addClass("display-none");
                        }
                        break;
                    case
                    CODE_SQL_TIMEOUT:
                        asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
                        break;
                    default: //CODE_DB_ERROR
                        asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                        break;
                }
            }
            , error: function () {
                //Ajaxエラー
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            }
            , complete: function () {
                aspit.closeLoadingWait();
            }
        });
    } else {
        //それ以外の場合、DB値の再読み込みは不要なので表示制御のみ
        xFunction();
        aspit.closeLoadingWait();
    }
}

/**
 * 完了メッセージの下に表示されるボタンの表示制御
 *
 */
function asToggleDisplayActionButton() {
    //一旦すべて非表示化
    $("#completePhaseTextButtonArea").find(".text-button").hide();
    //実行コマンドボタンによる分岐
    var xExecuteButtonId = $("#executeButtonId").val();
    var xIsShiiresakiShokuzai = $("#hidShoriMode").val() === "13";
    var $xActionSettingShokuzaiShiiresaki = $("#actionSettingShokuzaiShiiresaki");
    if (xExecuteButtonId !== "commandFirstShonin" && xExecuteButtonId !== "commandReject" && xExecuteButtonId !== "commandRemand") {
        //一次承認、却下、または差し戻しの場合はボタン表示なし
        if (xExecuteButtonId !== "commandDelete" && !xIsShiiresakiShokuzai) {
            //削除、または仕入先企業食材でない → 『登録内容確認』、『食材使用可否・取扱終了設定』
            $("#actionConfirmRegister").show();
            $("#actionSettingHandlingTarget").show();
        }
        if (xExecuteButtonId === "commandShonin" ||
            xExecuteButtonId === "commandFinalShonin") {
            //承認、最終承認、または却下が実行された → 『オーダーブックマスタ(食材指定)へ』
            $("#actionOrderBookMaster").show();
        }
        if (xIsShiiresakiShokuzai || $("#multi_shiiresakiCode").length > 0) {
            $xActionSettingShokuzaiShiiresaki.show().trigger("click");
        }
    }
}

//endregion

//region insertKigyoShokuzai用の関数

/**
 * 登録ボタンの押下時イベント
 *
 * @param {object} vObj 押下コマンドボタン
 */
function asOnClick_insertKigyoShokuzai(vObj) {
    //一番上にスクロールさせる
    aspit.scrollTop();

    $("#executeButtonId").val(vObj.prop("id"));

    //企業食材CDをhidden値にセット
    var $kigyoShokuzaiCode = $("#kigyoShokuzaiCode");
    var xKigyoShokuzaiCode;
    if ($("#hidShoriMode").val() !== "13" && registerRule["autoNumberKubun"] === "1") {
        //仕入先食材の登録でない かつ 自動付番でなければ頭文字を付加する
        xKigyoShokuzaiCode = (registerRule["kigyoShokuzaiCodePrefixKubun"] === "2" ? registerRule["kigyoShokuzaiCodePrefix"] : "") + $kigyoShokuzaiCode.val();
    } else {
        xKigyoShokuzaiCode = $kigyoShokuzaiCode.val();
    }
    $kigyoShokuzaiCode.val(xKigyoShokuzaiCode);
    $("#confirmFormKigyoShokuzaiCode").val(xKigyoShokuzaiCode);

    //登録実行処理
    as_insertKigyoShokuzai(aspit.getFormData(inputForm, null, null));
}

/**
 * 登録実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_insertKigyoShokuzai(vData) {
    //処理待ち画像表示
    aspit.scrollTop();
    aspit.openLoadingWait();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_insertKigyoShokuzai"
        , url: URL_INSERT_KIGYO_SHOKUZAI
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {String} validateResultCode
             * @property {String} autoKigyoShokuzaiCode
             * @property {String} errorMessage
             */
            if (json.validateResultCode === CODE_SUCCESSFUL) {
                if (json.resultCode === CODE_SUCCESSFUL) {
                    var xMessage = "登録が完了しました。";
                    if ($("#hidShoriMode").val() === "13") {
                        //仕入先企業食材登録の場合
                        xMessage += "\n続けて、食材仕入先設定を行ってください。";
                    }
                    asChangeConfirmToComplete(xMessage, json.shokuzaiId);
                } else {
                    //サーバ処理エラー
                    asShowMainMessage(getAspitMessage(json.resultCode));
                    aspit.closeLoadingWait();
                }
            } else {
                //入力チェックエラー
                if (json.validateResultCode === CODE_TMF430_ERROR_REGISTERED_KIGYO_SHOKUZAI && registerRule["autoNumberKubun"] === "2") {
                    if (json.errorMessage === "") {
                        //企業食材CDの衝突（再付番エラーなし）
                        var $kigyoShokuzaiCode = $("#kigyoShokuzaiCode");
                        var registeredKigyoShokuzaiCode = $kigyoShokuzaiCode.val();
                        $kigyoShokuzaiCode.val(json.autoKigyoShokuzaiCode);
                        $("#kigyoShokuzaiCodeLabel").text(aspit.trim(json.autoKigyoShokuzaiCode));
                        asShowAutoNumberErrorMessage("自動付番した企業食材コード「" + registeredKigyoShokuzaiCode + "」が他のユーザにより先に登録されました。\n再度自動付番しています。");
                    } else {
                        //企業食材CDの衝突（再付番エラーあり）
                        $(".command-button:not(#commandWindowClose)").addClass("display-none");
                        asShowAutoNumberErrorMessage(json.errorMessage);
                    }
                } else {
                    //エラー表示
                    asShowHeaderMessage(json.validateResultCode);
                }
                aspit.closeLoadingWait();
            }
        }
        , error: function (json) { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(json.resultCode));
            aspit.closeLoadingWait();
        }
        , complete: function () { // 共通後処理
            //編集フラグを無効化
            isModified_meisaiForm = false;
        }
    })
    ;
}

//endregion

//region updateKigyoShokuzai用の関数

/**
 * 更新ボタン押下時処理。
 *
 */
function asOnClick_updateKigyoShokuzai() {
    //一番上にスクロールさせる
    aspit.scrollTop();

    //変更有無のセット
    var xMergeData = [
        {"name": "modifiedFlag", "value": $("#modifiedFlag").val() === "1" ? "1" : "0"},
        {"name": "modifiedFlagGyosha", "value": $("#modifiedFlagGyosha").val() === "1" ? "1" : "0"},
        {"name": "defaultSettingFlag2", "value": defaultSettingFlag2},
        {"name": "defaultSettingFlag3", "value": defaultSettingFlag3}
    ];

    //更新実行
    as_updateKigyoShokuzai(aspit.getFormData(inputForm, xMergeData, null));
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateKigyoShokuzai(vData) {
    //処理待ち画像表示
    aspit.scrollTop();
    aspit.openLoadingWait();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateKigyoShokuzai"
        , url: URL_UPDATE_KIGYO_SHOKUZAI
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.shokuzaiId !== "-1") {
                var xMessage = "";
                switch (json.resultCode) {
                    case CODE_SUCCESSFUL:
                        xMessage = "更新が完了しました。";
                        break;
                    case CODE_UPDATE_NO_RECORD:
                        xMessage = "変更する項目がないため、更新は行いませんでした。";
                        break;
                    default:    //DBエラー
                        asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                        return;
                }
                asChangeConfirmToComplete(xMessage, json.shokuzaiId);
            } else {
                //エラーにより処理中止
                asShowHeaderMessage(json.resultCode, json.errorDeliveryPatternList);
                aspit.closeLoadingWait();
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            aspit.closeLoadingWait();
        }
        , complete: function () { // 共通後処理
            //編集フラグを無効化
            isModified_meisaiForm = false;
        }
    });
}

//endregion

//region deleteKigyoShokuzai用の関数

/**
 * deleteKigyoShokuzaiボタン押下時処理。
 *
 * @param vCancelFlag 削除予定解除の場合 true
 */
function asOnClick_deleteKigyoShokuzai(vCancelFlag) {
    //一番上にスクロールさせる
    aspit.scrollTop();

    isModified_meisaiForm = false;

    var xMergeData = [{"name": "cancelFlag", "value": vCancelFlag ? "1" : "0"}];

    //削除実行
    as_deleteKigyoShokuzai(aspit.getFormData(inputForm, xMergeData, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteKigyoShokuzai(vData) {
    //処理待ち画像表示
    aspit.scrollTop();
    aspit.openLoadingWait();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteKigyoShokuzai"
        , url: URL_DELETE_KIGYO_SHOKUZAI
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.shokuzaiId !== "-1") {
                $("#shoriPhase").val("3");    //完了フェーズに移行
                asChangeConfirmToComplete(json.resultMessage, json.shokuzaiId);
            } else {
                //エラーにより処理中止
                asShowHeaderMessage(json.resultCode);
                aspit.closeLoadingWait();
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            aspit.closeLoadingWait();
        }
        , complete: function () { // 共通後処理
            //編集フラグを無効化
            isModified_meisaiForm = false;
        }
    });
}

//endregion

/**
 * 承認系の実行ボタン押下時処理。
 *
 */
function asOnClick_shokuzaiShonin() {
    //一番上にスクロールさせる
    aspit.scrollTop();
    isModified_meisaiForm = false;

    //承認（新規）のとき、企業食材CDをhidden値にセット
    var $kigyoShokuzaiCode = $("#kigyoShokuzaiCode");
    if ($("#hidShoriMode").val() === "1" && $("#hidDataMode").val() === "1" && registerRule["autoNumberKubun"] === "1") {
        //承認（新規） かつ 自動付番 でなければ頭文字を付加する
        $kigyoShokuzaiCode.val((registerRule["kigyoShokuzaiCodePrefixKubun"] === "2" ? registerRule["kigyoShokuzaiCodePrefix"] : "") + $kigyoShokuzaiCode.val());
    }

    var xMergeData = [
        {"name": "defaultSettingFlag2", "value": defaultSettingFlag2},
        {"name": "defaultSettingFlag3", "value": defaultSettingFlag3}
    ];

    //承認実行
    as_shokuzaiShonin(aspit.getFormData(inputForm, xMergeData, null));
}

/**
 * 承認実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_shokuzaiShonin(vData) {
    //処理待ち画像表示
    aspit.scrollTop();
    aspit.openLoadingWait();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteKigyoShokuzai"
        , url: URL_UPDATE_SHOKUZAI_SHONIN
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.shokuzaiId !== "-1") {
                $("#shoriPhase").val("3");    //完了フェーズに移行
                asChangeConfirmToComplete(json.resultMessage, json.shokuzaiId);
            } else {
                //入力チェックエラー
                if (json.resultCode === CODE_TMF430_ERROR_REGISTERED_KIGYO_SHOKUZAI && registerRule["autoNumberKubun"] === "2") {
                    if (json.errorMessage === "") {
                        //企業食材CDの衝突（再付番エラーなし）
                        var $kigyoShokuzaiCode = $("#kigyoShokuzaiCode");
                        var registeredKigyoShokuzaiCode = $kigyoShokuzaiCode.val();
                        $kigyoShokuzaiCode.val(json.autoKigyoShokuzaiCode);
                        $("#kigyoShokuzaiCodeLabel").text(aspit.trim(json.autoKigyoShokuzaiCode));
                        asShowAutoNumberErrorMessage("自動付番した企業食材コード「" + registeredKigyoShokuzaiCode + "」が他のユーザにより先に登録されました。\n再度自動付番しています。");
                    } else {
                        //企業食材CDの衝突（再付番エラーあり）
                        $(".command-button:not(#commandWindowClose)").addClass("display-none");
                        asShowAutoNumberErrorMessage(json.errorMessage);
                    }
                } else {
                    //エラー表示
                    asShowHeaderMessage(json.resultCode, json.errorDeliveryPatternList);
                }
                aspit.closeLoadingWait();
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            aspit.closeLoadingWait();
        }
        , complete: function () { // 共通後処理
            //複数業者CD、業者食材CDの警告メッセージを非表示化
            $("#multiGyoshaKigyoShokuzaiCautionArea").addClass("display-none");
            //編集フラグを無効化
            isModified_meisaiForm = false;
        }
    });
}

//region loadLayerTankaSettingLayer用の関数

/**
 * loadLayerTankaSettingLayerボタン押下時処理。
 *
 * @param vObj クリックされたボタン要素
 */
function asOnClick_loadLayerTankaSettingLayer(vObj) {
    var xMergeData = [{"name": "buttonType", "value": vObj.prop("id")}];
    //レイヤ表示
    as_loadLayerTankaSettingLayer(aspit.getFormData(inputForm, xMergeData, null));
}

/**
 * 単価設定レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerTankaSettingLayer(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerTankaSettingLayer"
        , url: URL_LOAD_LAYER_TANKA_SETTING_LAYER
        , data: vData
        , success: function () {
            //店舗売価の計算（店舗単価適用区分のチェンジイベント発火）
            $("#newTenpoTankaKubun_TankaLayer, #newTenpoTankaKubun2_TankaLayer, #newTenpoTankaKubun3_TankaLayer").trigger("change");
            //旧店舗売価の計算
            if (aspit.getDateByPrefix("newPriceBeginDate") === "") {
                $("#tenpoPrice_TankaLayer").text(priceCalculation("#honbuTanka", "#tenpoTanka", "#tenpoTankaKubun"));
                $("#tenpoPrice2_TankaLayer").text(priceCalculation("#honbuTanka2", "#tenpoTanka2", "#tenpoTankaKubun2"));
                $("#tenpoPrice3_TankaLayer").text(priceCalculation("#honbuTanka3", "#tenpoTanka3", "#tenpoTankaKubun3"));
            } else {
                $("#tenpoPrice_TankaLayer").text(priceCalculation("#newHonbuTanka", "#newTenpoTanka", "#newTenpoTankaKubun"));
                $("#tenpoPrice2_TankaLayer").text(priceCalculation("#newHonbuTanka2", "#newTenpoTanka2", "#newTenpoTankaKubun2"));
                $("#tenpoPrice3_TankaLayer").text(priceCalculation("#newHonbuTanka3", "#newTenpoTanka3", "#newTenpoTankaKubun3"));
            }
            //レイヤを初期化して表示
            aspit.openLayer(1);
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
 * 単価設定レイヤの「単価反映」ボタン押下時処理
 *
 */
function asSetNewTankaByTankaSettingLayer() {
    //入力チェック
    if (!asValidateInput_TankaLayer()) {
        return;
    }

    //変更フラグをオンに
    isModified_meisaiForm = true;

    var settingFlag2 = $("#settingFlag2").val();
    var settingFlag3 = $("#settingFlag3").val();
    var $honbuTanka = $("#honbuTanka");
    var $tenpoTanka = $("#tenpoTanka");
    var $tenpoTankaKubun = $("#tenpoTankaKubun");
    var $newHonbuTanka = $("#newHonbuTanka");
    var $newTenpoTanka = $("#newTenpoTanka");
    var $newTenpoTankaKubun = $("#newTenpoTankaKubun");
    var $honbuTanka2 = $("#honbuTanka2");
    var $tenpoTanka2 = $("#tenpoTanka2");
    var $tenpoTankaKubun2 = $("#tenpoTankaKubun2");
    var $newHonbuTanka2 = $("#newHonbuTanka2");
    var $newTenpoTanka2 = $("#newTenpoTanka2");
    var $newTenpoTankaKubun2 = $("#newTenpoTankaKubun2");
    var $honbuTanka3 = $("#honbuTanka3");
    var $tenpoTanka3 = $("#tenpoTanka3");
    var $tenpoTankaKubun3 = $("#tenpoTankaKubun3");
    var $newHonbuTanka3 = $("#newHonbuTanka3");
    var $newTenpoTanka3 = $("#newTenpoTanka3");
    var $newTenpoTankaKubun3 = $("#newTenpoTankaKubun3");
    var $newPriceBeginDate_Y = $("#newPriceBeginDate_Y");
    var $newPriceBeginDate_M = $("#newPriceBeginDate_M");
    var $newPriceBeginDate_D = $("#newPriceBeginDate_D");
    //初期表示時点の情報を前回情報にセット
    $("#prevHonbuTanka").val($("#honbuTankaDefault").val());
    $("#prevTenpoTanka").val(priceCalculation("#honbuTankaDefault", "#tenpoTankaDefault", "#tenpoTankaKubunDefault").split(",").join(""));
    $("#prevNewPriceBeginDate").val($("#newPriceBeginDateDefault").val());
    $("#prevNewHonbuTanka").val($("#newHonbuTankaDefault").val());
    $("#prevNewTenpoTanka").val(priceCalculation("#newHonbuTankaDefault", "#newTenpoTankaDefault", "#newTenpoTankaKubunDefault").split(",").join(""));
    $("#prevHonbuTanka2").val($("#honbuTanka2Default").val());
    $("#prevTenpoTanka2").val(priceCalculation("#honbuTanka2Default", "#tenpoTanka2Default", "#tenpoTankaKubun2Default").split(",").join(""));
    $("#prevNewHonbuTanka2").val($("#newHonbuTanka2Default").val());
    $("#prevNewTenpoTanka2").val(priceCalculation("#newHonbuTanka2Default", "#newTenpoTanka2Default", "#newTenpoTankaKubun2Default").split(",").join(""));
    $("#prevHonbuTanka3").val($("#honbuTanka3Default").val());
    $("#prevTenpoTanka3").val(priceCalculation("#honbuTanka3Default", "#tenpoTanka3Default", "#tenpoTankaKubun3Default").split(",").join(""));
    $("#prevNewHonbuTanka3").val($("#newHonbuTanka3Default").val());
    $("#prevNewTenpoTanka3").val(priceCalculation("#newHonbuTanka3Default", "#newTenpoTanka3Default", "#newTenpoTankaKubun3Default").split(",").join(""));
    //新単価設定があれば新単価→旧単価 にスライド
    if (aspit.getDateByPrefix("newPriceBeginDate") !== "") {
        $tenpoTankaKubun.val($newTenpoTankaKubun.val()).trigger("change");
        $honbuTanka.val($newHonbuTanka.val()).trigger("change");
        $tenpoTanka.val($newTenpoTanka.val()).trigger("change");
        if (settingFlag2 === "1") {
            $tenpoTankaKubun2.val($newTenpoTankaKubun2.val()).trigger("change");
            $honbuTanka2.val($newHonbuTanka2.val()).trigger("change");
            $tenpoTanka2.val($newTenpoTanka2.val()).trigger("change");
        }
        if (settingFlag3 === "1") {
            $tenpoTankaKubun3.val($newTenpoTankaKubun3.val()).trigger("change");
            $honbuTanka3.val($newHonbuTanka3.val()).trigger("change");
            $tenpoTanka3.val($newTenpoTanka3.val()).trigger("change");
        }
    }
    //レイヤで設定した単価を新単価にセットする
    $newTenpoTankaKubun.val($("#newTenpoTankaKubun_TankaLayer").val()).trigger("change");
    $newHonbuTanka.val($("#newHonbuTanka_TankaLayer").val()).trigger("change");
    $newTenpoTanka.val($("#newTenpoTanka_TankaLayer").val()).trigger("change");
    if (settingFlag2 === "1") {
        $newTenpoTankaKubun2.val($("#newTenpoTankaKubun2_TankaLayer").val()).trigger("change");
        $newHonbuTanka2.val($("#newHonbuTanka2_TankaLayer").val()).trigger("change");
        $newTenpoTanka2.val($("#newTenpoTanka2_TankaLayer").val()).trigger("change");
    }
    if (settingFlag3 === "1") {
        $newTenpoTankaKubun3.val($("#newTenpoTankaKubun3_TankaLayer").val()).trigger("change");
        $newHonbuTanka3.val($("#newHonbuTanka3_TankaLayer").val()).trigger("change");
        $newTenpoTanka3.val($("#newTenpoTanka3_TankaLayer").val()).trigger("change");
    }
    //新単価開始日のセット
    $("prevNewPriceBeginDate").val(aspit.getDateByPrefix("newPriceBeginDate"));
    $newPriceBeginDate_Y.val($("#newPriceBeginDate_TankaLayer_Y").val());
    $newPriceBeginDate_M.val($("#newPriceBeginDate_TankaLayer_M").val());
    $newPriceBeginDate_D.val($("#newPriceBeginDate_TankaLayer_D").val()).trigger("change");
    //単価終了日の反映
    $("#currentPriceFinishDateLabel").html($("#currentPriceFinishDateLabel_TankaLayer").text());
    //単価情報の入力値からラベル表示に反映する
    asSetTankaLabelByInputData();

    //「新たな単価を設定する」ボタンを非表示化
    $("#actionSettingNewPriceLayer").addClass("visibility-hidden");
    $("#addNewPriceFlag").val("1");
    //新単価情報の表示
    $(".new-price-item").removeClass("display-none");
    //新振替単価開始日との相関チェック
    $("#newChangePriceBeginDate_Y").trigger("change");
    //レイヤーを閉じる
    aspit.closeLayer(1);
}

/**
 * 単価情報の入力値からラベル表示に反映する
 *
 */
function asSetTankaLabelByInputData() {
    var settingFlag2 = $("#settingFlag2").val();
    var settingFlag3 = $("#settingFlag3").val();

    //新単価開始日
    var newPriceBeginDate = $("#newPriceBeginDate_Y").val() + "年" + $("#newPriceBeginDate_M").val() + "月" + $("#newPriceBeginDate_D").val() + "日";
    $("#newPriceBeginDateLabel").html(newPriceBeginDate + "より適用されます");
    //本部新単価
    var newHonbuTankaLabel = aspit.numberFormat($("#newHonbuTanka").val(), 2);
    $("#newHonbuTankaLabel").text(newHonbuTankaLabel);
    if (settingFlag2 === "1") {
        newHonbuTankaLabel = aspit.numberFormat($("#newHonbuTanka2").val(), 2);
        $("#newHonbuTanka2Label").text(newHonbuTankaLabel);
    }
    if (settingFlag3 === "1") {
        newHonbuTankaLabel = aspit.numberFormat($("#newHonbuTanka3").val(), 2);
        $("#newHonbuTanka3Label").html(newHonbuTankaLabel);
    }
    //店舗新単価(新店舗売価)(店舗新単価適用区分)
    var newTenpoTankaLabel;
    newTenpoTankaLabel = aspit.numberFormat($("#newTenpoTanka").val(), 2);
    newTenpoTankaLabel += "（" + priceCalculation("#newHonbuTanka", "#newTenpoTanka", "#newTenpoTankaKubun") + "）\n";
    newTenpoTankaLabel += "（" + $("#newTenpoTankaKubun").find("option:selected").text() + "）";
    $("#newTenpoTankaLabel").html(aspit.lfToBr(newTenpoTankaLabel));
    if (settingFlag2 === "1") {
        newTenpoTankaLabel = aspit.numberFormat($("#newTenpoTanka2").val(), 2);
        newTenpoTankaLabel += "（" + priceCalculation("#newHonbuTanka2", "#newTenpoTanka2", "#newTenpoTankaKubun2") + "）\n";
        newTenpoTankaLabel += "（" + $("#newTenpoTankaKubun2").find("option:selected").text() + "）";
        $("#newTenpoTanka2Label").html(aspit.lfToBr(newTenpoTankaLabel));
    }
    if (settingFlag3 === "1") {
        newTenpoTankaLabel = aspit.numberFormat($("#newTenpoTanka3").val(), 2);
        newTenpoTankaLabel += "（" + priceCalculation("#newHonbuTanka3", "#newTenpoTanka3", "#newTenpoTankaKubun3") + "）\n";
        newTenpoTankaLabel += "（" + $("#newTenpoTankaKubun3").find("option:selected").text() + "）";
        $("#newTenpoTanka3Label").html(aspit.lfToBr(newTenpoTankaLabel));
    }
    //本部単価
    var honbuTankaLabel = aspit.numberFormat($("#honbuTanka").val(), 2);
    $("#honbuTankaLabel").text(honbuTankaLabel);
    if (settingFlag2 === "1") {
        honbuTankaLabel = aspit.numberFormat($("#honbuTanka2").val(), 2);
        $("#honbuTanka2Label").text(honbuTankaLabel);
    }
    if (settingFlag3 === "1") {
        honbuTankaLabel = aspit.numberFormat($("#honbuTanka3").val(), 2);
        $("#honbuTanka3Label").html(honbuTankaLabel);
    }
    //店舗単価(店舗売価)(店舗単価適用区分)
    var tenpoTankaLabel;
    tenpoTankaLabel = aspit.numberFormat($("#tenpoTanka").val(), 2);
    tenpoTankaLabel += "（" + priceCalculation("#honbuTanka", "#tenpoTanka", "#tenpoTankaKubun") + "）\n";
    tenpoTankaLabel += "（" + $("#tenpoTankaKubun").find("option:selected").text() + "）";
    $("#tenpoTankaLabel").html(aspit.lfToBr(tenpoTankaLabel));
    if (settingFlag2 === "1") {
        tenpoTankaLabel = aspit.numberFormat($("#tenpoTanka2").val(), 2);
        tenpoTankaLabel += "（" + priceCalculation("#honbuTanka2", "#tenpoTanka2", "#tenpoTankaKubun2") + "）\n";
        tenpoTankaLabel += "（" + $("#tenpoTankaKubun2").find("option:selected").text() + "）";
        $("#tenpoTanka2Label").html(aspit.lfToBr(tenpoTankaLabel));
    }
    if (settingFlag3 === "1") {
        tenpoTankaLabel = aspit.numberFormat($("#tenpoTanka3").val(), 2);
        tenpoTankaLabel += "（" + priceCalculation("#honbuTanka3", "#tenpoTanka3", "#tenpoTankaKubun3") + "）\n";
        tenpoTankaLabel += "（" + $("#tenpoTankaKubun3").find("option:selected").text() + "）";
        $("#tenpoTanka3Label").html(aspit.lfToBr(tenpoTankaLabel));
    }
}

/**
 * 単価設定レイヤの入力チェック処理
 *
 */
function asValidateInput_TankaLayer() {
    //新単価開始日の必須チェック
    $("#newPriceBeginDate_TankaLayer_Y").trigger("change");

    //エラー有無チェック
    if ($("#detailArea_loadLayerTankaSettingLayer").find(".validate-alert").length > 0) {
        alert("入力項目にエラーが残っています。各項目のエラーメッセージを確認してください。");
        return false;
    }

    //登録済み新単価開始日との比較チェック
    var xDefaultNewPriceBeginDate = aspit.getDateByPrefix("newPriceBeginDate");
    var xLayerNewPriceBeginDate = aspit.getDateByPrefix("newPriceBeginDate_TankaLayer");
    if (xDefaultNewPriceBeginDate !== "" && xLayerNewPriceBeginDate !== "") {
        var momentDefault = moment(xDefaultNewPriceBeginDate);
        var momentLayer = moment(xLayerNewPriceBeginDate);
        if (momentDefault.isAfter(momentLayer, "day") || xDefaultNewPriceBeginDate === xLayerNewPriceBeginDate) {
            alert("登録しようとしている新単価開始日は、登録済みの新単価開始日以前の日付となるため、単価の反映はできません。");
            return false;
        }
    }
    //入力チェックOK
    return true;
}

//endregion

//region loadLayerAddDeliveryPattern用の関数

/**
 * loadLayerAddDeliveryPatternボタン押下時処理。
 *
 * @param vType deliveryPattern, honbuDeliveryPattern のいずれか
 */
function asOnClick_loadLayerAddDeliveryPattern(vType) {
    //レイヤ表示
    var xMergeData = [
        {"name": "deliveryPatternType", "value": vType},
        {"name": "shiiresakiCode", "value": $("#shiiresakiCode").val()},
        {"name": "kigyoCode", "value": $("#kigyo").val()},
        {"name": "isSVR", "value": IS_SVR}
    ];
    switch (vType) {
        case "deliveryPattern":
            xMergeData.push({"name": "mainDeliveryPatternCode", "value": $("#deliveryPatternCodeInput").val()});
            xMergeData.push({
                "name": "selectedDeliveryPatternCode",
                "value": $("#addDeliveryPatternCodeList").val()
            });
            break;
        case "honbuDeliveryPattern":
            xMergeData.push({"name": "mainDeliveryPatternCode", "value": $("#honbuDeliveryPatternCode").val()});
            xMergeData.push({
                "name": "selectedDeliveryPatternCode",
                "value": $("#addHonbuDeliveryPatternCodeList").val()
            });
            break;
        default:
    }
    as_loadLayerAddDeliveryPattern(aspit.getFormData(null, xMergeData, null));
}

/**
 * 追加配送パターンレイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerAddDeliveryPattern(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerAddDeliveryPattern"
        , url: URL_LOAD_LAYER_ADD_HAISOU_PATTERN
        , data: vData
        , success: function () {
            switch ($("#resultCode_loadLayerAddDeliveryPattern").val() - 0) {
                case CODE_SUCCESSFUL:
                    //正常
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowDeliveryPatternLayerMessage(getAspitMessage(CODE_SQL_TIMEOUT));
                    break;
                default:
                    asShowDeliveryPatternLayerMessage(getAspitMessage(CODE_DB_ERROR));
            }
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
 * 追加配送パターンレイヤの「設定」ボタン押下時処理
 *
 */
function asSetAddDeliveryPatternCode() {
    //変更フラグをオンに
    isModified_meisaiForm = true;
    //追加配送パターンのセット
    var xDeliveryPatternNameList = [];
    var xDeliveryPatternCodeList = [];
    var $xCheckedObjects = $("input[name='deliveryPatternCheck']:checked");
    if ($xCheckedObjects.length <= 4) {
        //選択できるのは4件まで
        $xCheckedObjects.each(function () {
            var xKey = $(this).prop("id").replace("deliveryPatternCheck_", "");
            xDeliveryPatternNameList.push($("#deliveryPatternName_" + xKey).val());
            xDeliveryPatternCodeList.push($("#deliveryPatternCode_" + xKey).val());
        });
    } else {
        //5件以上選択があればアラート表示
        alert("追加配送パターンの選択は４つまでです。");
        return;
    }
    switch ($("#addDeliveryPatternLayer_DeliveryPatternType").val()) {
        case "deliveryPattern":
            //仕入先追加配送パターン
            $("#addDeliveryPatternCode").html(xDeliveryPatternNameList.join(","));
            $("#addDeliveryPatternCodeList").val(xDeliveryPatternCodeList.join(","));
            $("#addDeliveryPatternNameList").val(xDeliveryPatternNameList.join(","));
            $("#deliveryPatternCodeInput").trigger("change");
            break;
        case "honbuDeliveryPattern":
            //本部追加配送パターン
            $("#addHonbuDeliveryPatternCode").html(xDeliveryPatternNameList.join(","));
            $("#addHonbuDeliveryPatternCodeList").val(xDeliveryPatternCodeList.join(","));
            $("#addHonbuDeliveryPatternNameList").val(xDeliveryPatternNameList.join(","));
            $("#honbuDeliveryPatternCode").trigger("change");
            break;
        default:
    }
    //メッセージ表示
    aspit.closeLayer(1);
}

/**
 * 企業名セレクトボックス変更時制御
 *
 */
function getOnChangeKigyo() {
    const deferred = $.Deferred();
    //処理待ち画像表示
    aspit.openLoadingWait();

    const kigyoCode = $("#kigyo").val();
    let $autoKigyoShokuzaiCode = $("#autoKigyoShokuzaiCode");
    let $kigyoShokuzaiCodeLabel = $(".kigyo-shokuzai-code-label");
    let $kigyoShokuzaiCodeInput = $("#kigyoShokuzaiCodeInput");

    //企業コードを空欄に変更
    $("#selectKigyoCode").text("");
    //企業食材コードをデフォルト(設定なし)に変更
    $kigyoShokuzaiCodeInput.parent().find(".validate-alert").remove();
    $autoKigyoShokuzaiCode.addClass("display-none");
    $kigyoShokuzaiCodeInput.removeClass("display-none");
    $kigyoShokuzaiCodeInput.removeClass("validate-through");
    $("#prefixKigyoShokuzaiCode").text("");
    $kigyoShokuzaiCodeInput.attr("maxLength", 13);
    $("#kigyoShokuzaiCodeValidation").text("（半角13文字以内）");
    //食材名称登録ルールの非表示
    $("#shokuzaiRegisterRuleArea").addClass("display-none");
    //中分類必須アイコンの非表示
    $("#chubunruiRequired").addClass("display-none");
    //中分類セレクトボックスの有効化
    $("#chubunruiCode").prop("disabled", false);
    //項目の無効化
    $("input[type='radio'][name='infoKanriKubunInput']").prop("disabled", true);
    $("#tanabanCode").prop("disabled", true);
    $("#jishaKanriItem").prop("disabled", true);
    $("input[type='radio'][name='lossKanriTargetKubun']").prop("disabled", true);
    $("input[type='radio'][name='kowakeTargetFlag']").prop("disabled", true);
    $("#shoninRouteCodeInput").prop("disabled", true);
    //追加配送ﾊﾟﾀｰﾝの非表示
    $("#addDeliveryPatternRow").addClass("display-none");
    $("#addHonbuDeliveryPatternRow").addClass("display-none");
    //本部追加配送ﾊﾟﾀｰﾝのクリア
    $("#addHonbuDeliveryPatternCode").text("");
    $("#addHonbuDeliveryPatternCodeList, #addHonbuDeliveryPatternNameList").val("");
    //単価2、単価3の削除
    deleteNPriceData();
    //配送部門情報タブの無効化
    $("#criteriaTab_delivery").addClass("disabled");
    //配送パターン入力欄の非活性
    changeDeliveryBumon(false);

    if (kigyoCode === "0") {
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
        deferred.resolve();
        return;
    }
    //選択された企業コードを表示
    $("#selectKigyoCode").text(kigyoCode);

    //配送部門セレクトボックスの再生成
    dfd_tenpo()
        .done(function () {
            let tenpoOptions = $("#tenpo option");
            let optionCount = $("#tenpo option").length;

            if (optionCount > 0) {
                //選択された企業に配送部門が存在する場合、配送部門情報タブを有効化
                $("#criteriaTab_delivery").removeClass("disabled");
                let deliveryBumonSelect = $("select[name='deliveryBumonCode']");
                //配送部門セレクトボックスの<option>を構築
                deliveryBumonSelect.empty();
                deliveryBumonSelect.append("<option value=0>選択無し</option>");
                tenpoOptions.each(function () {
                    let option = $(this).clone();
                    deliveryBumonSelect.append(option);
                });
                deliveryBumonSelect.append("<option value=9999>配送部門（店舗指定）</option>");
            }
        });

    const xMergeData = [{"name": "kigyoCode", "value": kigyoCode}];
    const xData = aspit.getFormData(null, xMergeData, null);
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "getOnChangeKigyo"
        , url: URL_GET_KIGYO_INFO
        , data: xData
        , success: function (json) {
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    //項目の有効化
                    if (json.masterSettingData["企業修正"]["食の安心情報ｻｰﾋﾞｽ使用区分"] === "1") {
                        $("input[type='radio'][name='infoKanriKubunInput']").prop("disabled", false);
                    }
                    if (Object.keys(json.tanabanData).length > 1) {
                        $("#tanabanCode").prop("disabled", false);
                        //棚番セレクトボックスを再生成
                        updateTanabanSelect(json.tanabanData);
                    }
                    if (["1", "2"].includes(json.masterSettingData["発注基本"]["食材特殊フォーマット使用フラグ"])) {
                        $("#jishaKanriItem").prop("disabled", false);
                    }
                    if (json.masterSettingData["発注基本"]["食材特殊フォーマット使用フラグ"] === "2") {
                        $("input[type='radio'][name='lossKanriTargetKubun']").prop("disabled", false);
                    }
                    if (json.masterSettingData["発注ｺﾝﾄﾛｰﾙ"]["小分け入力利用区分"] === "1") {
                        $("input[type='radio'][name='kowakeTargetFlag']").prop("disabled", false);
                    }
                    //食材名称の登録ルール表示制御(企業基本設定で表示)
                    registerRule = JSON.parse(json.registerRule);
                    if (registerRule["shokuzaiNameRegisterRule"] !== "") {
                        $("#shokuzaiNameRegisterRule").text(registerRule["shokuzaiNameRegisterRule"]);
                        $("#shokuzaiRegisterRuleArea").removeClass("display-none");
                    }
                    //企業食材コードの表示制御(企業基本設定で表示)
                    if (registerRule["autoNumberKubun"] === "2" || registerRule["autoNumberKubun"] === "3") {
                        $autoKigyoShokuzaiCode.removeClass("display-none");
                        $kigyoShokuzaiCodeLabel.addClass("display-none");
                        $kigyoShokuzaiCodeInput.addClass("validate-through").trigger("change");
                        $kigyoShokuzaiCodeInput.parent().find(".validate-alert").remove();
                    } else {
                        $autoKigyoShokuzaiCode.addClass("display-none");
                        $kigyoShokuzaiCodeLabel.removeClass("display-none");
                        $kigyoShokuzaiCodeInput.removeClass("validate-through");
                        $kigyoShokuzaiCodeInput.parent().find(".validate-alert").remove();
                        asValidateInput($kigyoShokuzaiCodeInput);
                        //企業食材CDの頭文字ラベル表示と最大桁数の設定
                        var prefixKigyoShokuzaiCode = registerRule["kigyoShokuzaiCodePrefixKubun"] === "2" ? registerRule["kigyoShokuzaiCodePrefix"] : "";
                        var maxLength = registerRule["kigyoShokuzaiCodeDigitKubun"] === "2" ? registerRule["kigyoShokuzaiCodeDigit"] : "13";
                        $("#prefixKigyoShokuzaiCode").text(prefixKigyoShokuzaiCode);
                        $kigyoShokuzaiCodeInput.attr("maxLength", maxLength - prefixKigyoShokuzaiCode.length);
                        $("#kigyoShokuzaiCodeValidation").text("（半角" + maxLength + "文字以内）");
                    }
                    //本部配送パターンセレクトボックスを再生成
                    updateDeliveryPatternSelect(json.honbuDeliveryPatternList);
                    if (Object.keys(json.honbuDeliveryPatternList).length > 1) {
                        //追加配送ﾊﾟﾀｰﾝの表示
                        $("#addHonbuDeliveryPatternRow").removeClass("display-none");
                    }
                    deferred.resolve();
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
                    deferred.reject(getAspitMessage(CODE_SQL_TIMEOUT));
                    break;
                default: //CODE_DB_ERROR
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                    deferred.reject(getAspitMessage(CODE_DB_ERROR));
                    break;
            }
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            deferred.reject(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
    return deferred.promise();
}

/**
 * 配送部門情報タブの配送パターンセレクトボックスの<option>を構築
 *
 */
function updateDeliveryPatternSelect(honbuDeliveryPatternList) {
    const $honbuDeliveryPatternSelect = $("select[name='honbuDeliveryPatternCode']");
    $honbuDeliveryPatternSelect.empty();
    $.each(honbuDeliveryPatternList, function (code, name) {
        $honbuDeliveryPatternSelect.append($("<option>", {
            value: code,
            text: name
        }));
    });
}

/**
 * 棚番セレクトボックスの<option>を構築
 *
 */
function updateTanabanSelect(tanabanDate) {
    const $tanabanCode = $("select[name='tanabanCode']");
    $tanabanCode.empty();
    $.each(tanabanDate, function (code, name) {
        $tanabanCode.append($("<option>", {
            value: code,
            text: name
        }));
    });
}

/**
 * 単価2、単価3の初期化
 *
 */
function deleteNPriceData() {
    $("#honbuTanka2, #tenpoTanka2, #newHonbuTanka2, #newTenpoTanka2,#honbuTanka3, #tenpoTanka3, #newHonbuTanka3, #newTenpoTanka3,#hacchuUnit2,#hacchuUnit3,#irisu2,#irisu3,#memo2,#memo3").val("").trigger("change");
    $("#tenpoTankaKubun2, #newTenpoTankaKubun2,#tenpoTankaKubun3, #newTenpoTankaKubun3").val("2");
    $("#hacchuUnit2,#hacchuUnit3").val("-1");
    $("#actionDeleteTanka2").addClass("visibility-hidden");
    $(".n-price-cell-2").addClass("display-none");
    $(".n-price-item-2").addClass("display-none");
    $(".n-price-cell-3").addClass("display-none");
    $(".n-price-item-3").addClass("display-none");
    $("#nPriceHeaderRow").addClass("display-none");
    $(".n-price-cell-2").find(".validate-alert").remove();
    $(".n-price-cell-3").find(".validate-alert").remove();
    $("#settingFlag2").val("0");
    $("#settingFlag3").val("0");
    $("#newPriceBeginDate_Y, #newPriceBeginDate_M,#newPriceBeginDate_D,#newHonbuTanka, #newTenpoTanka").val("").trigger("change");
    $("#newTenpoTankaKubun").val("2");
    $("#newPriceSettingRow").removeClass("display-none");
    $("#newPriceBeginDateHeader, #newPriceBeginDateRow, #newHonbuTankaRow, #newTenpoTankaRow, #currentPriceFinishDateRow").addClass("display-none");
}

//endregion
