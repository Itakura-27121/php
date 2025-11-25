/*以下、グローバル変数定義 */
/*global requestForm: false */
/*global inputForm: false */
/*global downloadFileForm: false */
/*global downloadPdfForm: false */

/*global openWindowTmf210Form: false */
/*global openWindowTmf310Form: false */
/*global openWindowTmf430Form: false */
/*global openWindowFmf021Form: false */
/*global openWindowFmf022Form: false */
/*global openWindowFmf240Form: false */

/*global shokuzaiFileUpload_criteriaForm: false */


/*global MIN_YEAR: false */
/*global MAX_YEAR: false */

/*global URL_LOAD_DATA: false */
/*global URL_GET_FDB_INFO: false */
/*global URL_GET_SHONIN_ROUTE_INFO: false */
/*global URL_DELETE_TEMP_RECORD: false */
/*global URL_UPDATE_WORK_RECORD: false */
/*global URL_UPDATE_WORK_RECORDS: false */
/*global URL_WAIT_VALIDATE: false */
/*global URL_DELETE_WORK_RECORD: false */
/*global URL_UPDATE_WORK_PUBLISH: false */
/*global URL_UPDATE_RECORD: false */
/*global URL_UPDATE_CONFIRM: false */
/*global URL_UPDATE_TEMPORARY: false */
/*global URL_DELETE_RECORDS: false */
/*global URL_UPDATE_PUBLISH: false */
/*global URL_UPDATE_SHONIN: false */
/*global URL_UPDATE_REJECT: false */
/*global URL_LOAD_LAYER_IMAGE: false */
/*global URL_LOAD_LAYER_TABLE: false */
/*global URL_LOAD_LAYER_CHOICE_ITF: false */
/*global URL_LOAD_LAYER_REJECT: false */
/*global URL_LOAD_LAYER_OUTPUT: false */
/*global URL_KICK_EXE_DOWNLOAD: false */
/*global URL_WAIT_DOWNLOAD: false */

/*global MODE_NORMAL: false */
/*global MODE_SHONIN: false */

/*global VIEW_TYPE_REFER: false */
/*global VIEW_TYPE_INPUT: false */
/*global VIEW_TYPE_CONFIRM: false */
/*global VIEW_TYPE_PUBLISH: false */

/*global MASTER_KEY_CODE_SHOHIN: false */
/*global MASTER_KEY_CODE_ITF: false */
/*global MASTER_KEY_CODE_UCHIWAKE: false */
/*global MASTER_KEY_CODE_IMAGE: false */

/**
 * 「商品情報登録」画面用JavaScriptファイル
 *
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 * @version  Rev 24.5.20  V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11479) by 阿部
 * @version  Rev 24.6.21  V2A9-1075 食の安心　商品情報登録【ケース（外装）】の反映に関して（help-11831） by 川村
 * @version  Rev 24.9.19  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1332） by 白水
 * @version  Rev 24.10.23 V2A9-1133 食の安心　商品情報登録時の自動変換処理について by 川村
 * @version  Rev 25.2.27  V2A9-1156 食の安心情報サービス機能拡張の件 (s-1371) by 伊藤
 * @version  Rev 25.6.18  V2A9-1208 FDB連携項目の追加（s-1392） by 川村
 * @version  Rev 25.11.6  V2A9-1265 食の安心PBメーカーの機能強化（s-1442） by 中間
 * @version  Rev 25.11.19 V2A9-1265 食の安心PBメーカーの機能強化（s-1442） by 高柳
 */

/**
 * リクエストフォームの要素定義
 *
 * @typedef {Object} requestForm
 * @property {Object} itfCode
 * @property {Object} mode
 * @property {Object} isMaker
 * @property {Object} isUpdate
 * @property {Object} existShoninUseFlg
 * @property {Object} enableApprove
 * @property {Object} moduleKubun
 */

/**
 * 入力フォームの要素定義
 * ・load_data_XXXに埋め込んでいる
 * ・リクエストデータの要素も一部含む
 *
 * @typedef {Object} inputForm
 * @property {Object} makerCode
 * @property {Object} makerPrivateCode
 * @property {Object} commonShohinCode
 * @property {Object} approvedRequestId
 * @property {Object} latestApprovedRequestId
 * @property {Object} createDateTime
 * @property {Object} viewType
 * @property {Object} currentStep
 * @property {Object} showItfChoiceLayer
 * @property {Object} shokuzaiCodeAsRecipe
 */

/**
 * ファイルダウンロードフォームの要素定義
 *
 * @typedef {Object} downloadFileForm
 * @property {Object} createDateTime
 * @property {Object} approvedRequestId
 * @property {Object} gyoshaCode
 * @property {Object} kigyoCode
 * @property {Object} makerCode
 * @property {Object} makerPrivateCode
 * @property {Object} commonShohinCode
 * @property {Object} imageKubun
 * @property {Object} fileCode
 * @property {Object} tableType
 */

/**
 * 規格書ダウンロードフォームの要素定義
 *
 * @typedef {Object} downloadPdfForm
 * @property {Object} tempFileName
 * @property {Object} fileName
 */

/**
 * Tmf210フォームの要素定義
 *
 * @typedef {Object} openWindowTmf210Form
 * @property {Object} makerCode
 * @property {Object} makerPrivateCode
 * @property {Object} kyotuShohinCode
 * @property {Object} defaultShokuzaiName
 * @property {Object} shohinNameLong
 * @property {Object} shohinNameKana
 */

/**
 * Tmf430フォームの要素定義
 *
 * @typedef {Object} openWindowTmf430Form
 * @property {Object} makerCode
 * @property {Object} makerPrivateCode
 * @property {Object} kyotuShohinCode
 * @property {Object} defaultShokuzaiName
 * @property {Object} shohinNameLong
 * @property {Object} shohinNameKana
 */

/**
 * Tmf310フォームの要素定義
 *
 * @typedef {Object} openWindowTmf310Form
 * @property {Object} seniSyokuzaiCodeFrom
 */

/**
 * Fmf021フォームの要素定義
 *
 * @typedef {Object} openWindowFmf021Form
 * @property {Object} dataType
 * @property {Object} comCode
 * @property {Object} makerCode
 * @property {Object} makerPrivateCode
 * @property {Object} commonItemCode
 * @property {Object} hideQuality
 * @property {Object} hidePrice
 */

//DateObj
let dateObjList = [];

//編集フラグ
let isModified_inputForm;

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
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function (event) {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandOpenWindowTmf210":
                //食材登録（コマンドリスト）
                asOnClick_openWindowTmf210();
                break;
            case "commandOpenWindowTmf430":
                //食材登録（コマンドリスト）
                asOnClick_openWindowTmf430();
                break;
            case "commandLoadDataCopy":
                //複写登録（コマンドリスト）
                asOnClick_loadDataCopy();
                break;
            case "commandLoadHistoryLayer":
                //変更履歴（コマンドリスト）
                asOnClick_loadHistoryLayer();
                break;
            case "commandOpenWindowTmf310":
                //レシピマスタ（コマンドリスト）
                asOnClick_openWindowTmf310();
                break;
            case "commandLoadOutputLayer":
                //規格書出力（コマンドリスト）
                asOnClick_loadLayerOutput();
                break;
            case "commandLoadPublish":
                //公開設定（コマンドリスト）
                asOnClick_loadDataPublish();
                break;
            case "commandUpdateConfirm":
                //確認（コマンドリスト）
                asOnClick_updateConfirm();
                break;
            case "commandDelete":
                //削除（コマンドリスト）
                asOnClick_deleteRecord();
                break;
            case "commandUpdateTemp":
                //一時保存（コマンドリスト）
                asOnClick_updateTemporary();
                break;
            case "commandLoadDataBack":
                //入力内容の修正（コマンドリスト）
                asOnClick_loadDataBack();
                break;
            case "commandLoadDataNext":
                //次へ（コマンドリスト）
                asOnClick_loadDataNext();
                break;
            case "commandUpdate":
                //登録（コマンドリスト）
                asOnClick_updateRecord();
                break;
            case "commandUpdatePublish":
                //公開設定：登録（コマンドリスト）
                asOnClick_updatePublish();
                break;
            case "commandUpdateShonin":
                //承認（コマンドリスト）
                asOnClick_updateShonin();
                break;
            case "commandLoadRejectLayer":
                //却下（コマンドリスト）
                asOnClick_loadLayerReject();
                break;
            case "actionLoadDataNew":
                //読込せず入力を始める
                asOnClick_loadDataNew();
                break;
            case "actionLoadDataUpdate":
                //内容を修正する
                asOnClick_loadDataUpdate();
                break;
            case "actionLoadDataRefer":
                //登録内容の確認
                asOnClick_loadDataRefer();
                break;
            case "actionLoadDataTempList":
                //一時保存データを確認
                asOnClick_loadDataTempList();
                break;
            case "actionOpenWindowTmf210":
                //商品情報の関連付けを行う
                asOnClick_openWindowTmf210();
                break;
            case "actionOpenWindowTmf430":
                //商品情報の関連付けを行う
                asOnClick_openWindowTmf430();
                break;
            case "actionCheckAllFilter":
                //表示項目の絞り込み：全選択
                asOnClick_checkAllFilter();
                break;
            case "actionUncheckAllFilter":
                //表示項目の絞り込み：全選択解除
                asOnClick_uncheckAllFilter();
                break;
            case "actionFilterColumns":
                //表示項目の絞り込み：選択した内容で表示項目を絞り込む
                asOnClick_filterColumns();
                break;
            case "actionAddUchiwake":
                //内訳･新規追加
                asOnClick_addUchiwake();
                break;
            case "actionDeleteUchiwake":
                //表示内訳削除
                asOnClick_deleteUchiwake();
                break;
            case "actionCheckAllPublish":
                //公開設定：全選択
                asOnClick_checkAllPublish();
                break;
            case "actionUncheckAllPublish":
                //公開設定：選択解除
                asOnClick_uncheckAllPublish();
                break;
            case "actionResetCriteria_pits":
                //PITS標準項目タブ入力リセット
                asResetCriteriaAsPits();
                break;
            case "actionResetCriteria_shohin":
                //商品情報入力リセット
                asResetCriteria(MASTER_KEY_CODE_SHOHIN);
                break;
            case "actionResetCriteria_itf":
                //ITF情報入力リセット
                asResetCriteria(MASTER_KEY_CODE_ITF);
                break;
            case "actionResetCriteria_uchiwake":
                //内訳情報入力リセット
                asResetCriteria(MASTER_KEY_CODE_UCHIWAKE);
                break;
            case "actionResetCriteria_image":
                //画像情報入力リセット
                asResetCriteria(MASTER_KEY_CODE_IMAGE);
                break;
            default:
                if (!this.id.indexOf("actionEnableImage")) {
                    //画像情報：登録ボタン
                    event.stopPropagation(); //ヘッダのクリックイベントを発火させない
                    asOnClick_enableImage(this);
                } else if (!this.id.indexOf("actionDisableImage")) {
                    //画像情報：削除ボタン
                    event.stopPropagation(); //ヘッダのクリックイベントを発火させない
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
    aspit.setCalenderCallChangeEvent();
    aspit.setStandardMinYear(MIN_YEAR);
    aspit.setStandardMaxYear(MAX_YEAR);
    /*--------------------
     *完了画面イベント割り当て
     */
    //明細部：リンク押下
    $(document).on("click", "#messageContainer_loadData span.link-text", function () {
        asOnClick_openWindowFmf240();
    });
    /*--------------------
     * 一時保存データ読込画面イベント割り当て
     */
    //読込ボタン
    $(document).on("click", ".temp-list-table .action-load-data", function () {
        asOnClick_loadDataTemp(this);
    });
    //削除ボタン
    $(document).on("click", ".temp-list-table .action-delete", function () {
        asOnClick_deleteTemp(this);
    });
    /*--------------------
     * 入力画面、確認画面イベント割り当て
     */
    //自動変換処理(プライベートコード系）
    $(document).on("change", ".auto-format-private-code", function () {
        this.value = af_getPrivateCodeWithAutoFormat(this.value);
    });
    //自動変換処理(カナ系）
    $(document).on("change", ".auto-format-kana", function () {
        this.value = af_getKanaWithAutoFormat(this.value);
    });
    //PITS標準項目タブの連動
    $(document).on("change", "#inputForm input, #inputForm select, #inputForm textarea", function () {
        let $obj;
        if (!this.id.indexOf("fdbPits_")) {
            $obj = $("#" + this.id.replace(/^fdbPits_/, "fdbInput_"));
        } else {
            $obj = $("#" + this.id.replace(/^fdbInput_/, "fdbPits_"));
        }
        if ($obj.length && !$(this).is($obj)) {
            $obj.val(this.value);
            asOnChange_nengappi($obj[0]);
        }
    });
    //PITS標準項目：ITFコードセレクト
    $(document).on("change", "#fdbPits_itfCodeList", function () {
        //ITF情報のITFコードセレクトに複写し発火。
        const $obj = $("#itfCodeList");
        $obj.val(this.value);
        $obj.change();
    });
    //カテゴリ開閉
    $(document).on("click", "#criteriaTabArea_loadData .category-group-header", function () {
        const xCategory = $(this).find(".category-unique-key").val();
        if (xCategory) {
            if (!$(this).find(".category-toggle-button").hasClass("display-none")) {
                asToggle_categoryGroup(xCategory);
            }
        }
    });
    //年月日
    $(document).on("change", ".nengappi-year, .nengappi-month, .nengappi-day", function () {
        asOnChange_nengappi(this);
    });
    //カレンダー
    $(document).on("click", ".image-calender", function () {
        asOnClick_openCalendar(this);
    });
    //タブ切替
    $(document).on("click", "#tabArea_loadData .criteria-tab-item-off", function () {
        asOnClick_loadData_tab(this);
    });
    //承認ルートセレクト
    $(document).on("change", "#shoninRouteCode", function () {
        asOnChange_shoninRouteCodeList();
    });
    //ITF情報：ITF追加
    $(document).on("click", ".action-add-itf", function () {
        asOnClick_addItf();
    });
    //ITF情報：ITF削除
    $(document).on("click", ".action-delete-itf", function () {
        asOnClick_deleteItf();
    });
    //ITF情報：ITFコードセレクト
    $(document).on("change", "#itfCodeList", function () {
        asOnChange_itfCodeList();
    });
    //内訳商品のメーカープライベートコードセレクト
    $(document).on("change", "#uchiwakeCodeList", function () {
        asOnChange_uchiwakeCodeList();
    });
    //表入力ボタン
    $(document).on("click", ".action-load-layer-table", function () {
        asOnClick_loadTableLayer(this);
    });
    //画像登録ボタン
    $(document).on("click", ".action-load-layer-image", function () {
        asOnClick_loadImageLayer(this);
    });
    //画像情報のファイルダウンロード
    $(document).on("click", ".download-fdb-file", function () {
        as_downloadFdbFile(this);
    });
    //動画URL
    $(document).on("click", ".open-url", (event) => {
        const $obj = $(event.target);
        if ($obj.length) {
            window.open($obj.text());
        }
    });
    //inputForm：編集フラグの有効可
    $(document).on("change", "#inputForm input, #inputForm select, #inputForm textarea", function () {
        isModified_inputForm = true;
    });
    /*--------------------
     * 入力部品の個別イベント割り当て
     * ・id="fdbInput_{ﾏｽﾀ識別CD}_{ｶﾃｺﾞﾘｰCD}_{項目連番}" の形式
     * ・画像情報のｶﾃｺﾞﾘｰCDは、"0"と画像区分(G01,G02,...）からなる。
     */
    //ＪＩＣＦＳコード（標準分類）
    $(document).on("click", ".jicfs-search-single", (event) => {
        const xId = $(event.target).closest("td").find("input").attr("id");
        aspit.openSfJicfsSingleSearchLayer(xId, "");
    });
    //メーカーコード区分
    $(document).on("change", "#fdbInput_0_0_1, #fdbInput_1_0_2, #fdbInput_2_0_1, #fdbInput_3_0_1", function () {
        //同じ項目は同じ入力値にする
        const value = $(this).val();
        $("#fdbInput_0_0_1").val(value);
        $("#fdbInput_1_0_2").val(value);
        $("#fdbInput_2_0_1").val(value);
        $("#fdbInput_3_0_1").val(value);
    });
    //メーカーコード
    $(document).on("change", "#fdbInput_0_0_2, #fdbInput_1_0_3, #fdbInput_2_0_2, #fdbInput_3_0_2", function () {
        //同じ項目は同じ入力値にする
        const value = $(this).val();
        $("#fdbInput_0_0_2").val(value);
        $("#fdbInput_1_0_3").val(value);
        $("#fdbInput_2_0_2").val(value);
        $("#fdbInput_3_0_2").val(value);
    });
    //メーカープライベートコード
    $(document).on("change", "#fdbInput_0_0_3, #fdbInput_1_0_4, #fdbInput_2_0_3, #fdbInput_3_0_3", function () {
        //同じ項目は同じ入力値にする
        const value = $(this).val();
        $("#fdbInput_0_0_3").val(value);
        $("#fdbInput_1_0_4").val(value);
        $("#fdbInput_2_0_3").val(value);
        $("#fdbInput_3_0_3").val(value);
    });
    //共通商品コード
    $(document).on("change", "#fdbInput_0_0_4, #fdbInput_1_0_5, #fdbInput_2_0_4, #fdbInput_3_0_4", function () {
        //同じ項目は同じ入力値にする
        const value = $(this).val();
        $("#fdbInput_0_0_4").val(value);
        $("#fdbInput_1_0_5").val(value);
        $("#fdbInput_2_0_4").val(value);
        $("#fdbInput_3_0_4").val(value);
    });
    //商品名・長
    $(document).on("change", "#fdbInput_0_0_80, #fdbInput_1_0_12", function () {
        //同じ項目は同じ入力値にする
        const value = $(this).val();
        $("#fdbInput_0_0_80").val(value);
        $("#fdbInput_1_0_12").val(value);
    });
    //商品カナ名・長
    $(document).on("change", "#fdbInput_0_1_82, #fdbInput_1_1_13", function () {
        //同じ項目は同じ入力値にする
        const value = $(this).val();
        $("#fdbInput_0_1_82").val(value);
        $("#fdbInput_1_1_13").val(value);
    });
    //商品名・短
    $(document).on("change", "#fdbInput_0_1_81, #fdbInput_1_1_14", function () {
        //同じ項目は同じ入力値にする
        const value = $(this).val();
        $("#fdbInput_0_1_81").val(value);
        $("#fdbInput_1_1_14").val(value);
    });
    //メーカー正式商品名（カナ）（PITS標準項目タブにもある）
    $(document).on("change", "#fdbInput_0_1_78, #fdbInput_1_1_11, #fdbPits_0_1_78, #fdbPits_1_1_11", function () {
        //同じ項目は同じ入力値にする
        const value = $(this).val();
        $("#fdbInput_0_1_78").val(value);
        $("#fdbInput_1_1_11").val(value);
        $("#fdbPits_0_1_78").val(value);
        $("#fdbPits_1_1_11").val(value);
    });
    //酒類識別区分（PITS標準項目タブにもある）
    $(document).on("change", "#fdbInput_0_10_110, #fdbInput_1_0_10, #fdbPits_0_10_110", function () {
        //同じ項目は同じ入力値にする
        const value = $(this).val();
        $("#fdbInput_0_10_110").val(value);
        $("#fdbInput_1_0_10").val(value);
        $("#fdbPits_0_10_110").val(value);
    });
    //ITFコード
    $(document).on("change", "#fdbInput_1_0_1", function () {
        //・[WM_FDBITF情報].[ＩＴＦコード識別区分]の更新条件と合わせる
        const xVal = $(this).val();
        const $target = $("#" + af_getIdOfFdbSpan("1_1_8"));
        if (xVal === "00000000000000" || xVal === "0000000000000000") {
            $target.text("ＩＴＦコードなし");
        } else {
            $target.text((xVal.length === 14) ? "ＩＴＦコード１４桁" : "ＩＴＦコード１６桁");
        }
    });
    //販売対象国コード
    $(document).on("change", "#fdbInput_0_1_61", function () {
        $("#text_0_1_61").val($(this).val());
    });
    //原産国コード
    $(document).on("change", "#fdbInput_0_3_313", function () {
        $("#text_0_3_313").val($(this).val());
        $("#fdbInput_0_3_314").val($(this).children(":selected").text());
    });
    //消費税区分
    $(document).on("change", "#fdbInput_0_11_90, #fdbPits_0_11_90", function () {
        const $input = $("#" + af_getIdOfFdbInput("0_11_91"));
        const $span = $("#" + af_getIdOfFdbSpan("0_11_91"));
        let xTaxRate;

        switch ($(this).val()) {
            case "2": //非課税
                xTaxRate = "0";
                break;
            case "3": //標準税率
                xTaxRate = +$("#setting_taxRate").val();
                break;
            case "5": //軽減税率
                xTaxRate = +$("#setting_reducedTaxRate").val();
                break;
            default:
                xTaxRate = "";
        }
        $input.val(xTaxRate);
        $span.text(xTaxRate);
    });
    /*--------------------
     * レイヤ部イベント割り当て
     */
    //表入力レイヤ：入力値反映
    $(document).on("click", "#actionInput_loadTableLayer", function () {
        asOnClick_inputFromTableLayer();
    });
    //表入力レイヤ：行追加
    $(document).on("click", "#actionAddRow_loadTableLayer", function () {
        asOnClick_addRowInTableLayer();
    });
    //表入力レイヤ：行削除
    $(document).on("click", "#detailTable_loadTableLayer .action-delete-row", function () {
        asOnClick_deleteRowInTableLayer(this);
    });
    //表入力レイヤ：末尾カラム変更時
    $(document).on("change", "#detailTable_loadTableLayer td:nth-last-child(2) input", function () {
        asOnChange_lastNameInTableLayer();
    });
    //ITFコード選択レイヤ：選択
    $(document).on("click", "#actionChoice_loadItfChoiceLayer", function () {
        asOnClick_choiceInItfChoiceLayer();
    });
    //却下レイヤ：却下
    $(document).on("click", "#actionReject_loadRejectLayer", function () {
        asOnClick_rejectInRejectLayer();
    });
    //規格書出力レイヤ：帳票出力
    $(document).on("click", "#actionOutput_loadOutputLayer", function () {
        asOnClick_outputInOutputLayer();
    });

    //Fmf020の画面を閉じるときにFmf021、Fmf022の画面も閉じる
    $(window).on("unload", function () {
        if (windowFmf021) {
            windowFmf021.close();
        }
        if (windowFmf022) {
            windowFmf022.close();
        }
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
    //初回表示
    as_loadData(aspit.getFormData(requestForm, null, null));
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

//region 初期画面（index）用の関数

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
 * コマンドボタン非表示処理。
 */
function asHideCommandList() {
    //コマンドボタンを非表示
    $(".command-button:not(#commandWindowClose, #commandBackToMenu, #commandBackToTop)").addClass("display-none");
}

/**
 * 入力リセット処理。
 *
 * ・処理が重たいので処理待ち画像を表示する。
 *
 * @param {string} vMasterKeyCode ﾏｽﾀ識別CD
 */
function asResetCriteria(vMasterKeyCode) {
    const $params = $(".fdb-input-optional-param");
    let xPromise = $.Deferred().resolve().promise();
    let $param;
    let xKey;

    //・リセット確認メッセージ
    if (!confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
        return;
    }

    //処理待ち画像表示
    aspit.openLoadingWait();

    //・FDB項目を１つずつ設定
    for (let xIdx = 0; xIdx < $params.length; xIdx++) {
        $param = $params.eq(xIdx);
        xKey = $param.val();
        //・非活性項目はスキップ
        if (af_isDisabledFdbInput(xKey)) {
            continue;
        }
        //・ﾏｽﾀ識別CDが異なる項目はスキップ
        if (xKey.split("_")[0] !== vMasterKeyCode) {
            continue;
        }
        //・固定項目はスキップ
        if (xKey.split("_")[1] === "0") {
            continue;
        }
        //・処理対象に追加
        xPromise = xPromise.then(af_resetFdbInput($param.val(), $param.data("type"), $param.data("defaultVal")));
    }

    xPromise.then(() => {
        //デフォルト値が登録できない可能性があるので自動変換する
        asInitialize_autoFormat();
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    });
}

/**
 * PITS標準項目タブ用の入力リセット処理。
 *
 * ・処理が重たいので処理待ち画像を表示する。
 */
function asResetCriteriaAsPits() {
    const $params = $(".fdb-input-optional-param");
    let xPromise = $.Deferred().resolve().promise();
    let $param;
    let xKey;

    //・リセット確認メッセージ
    if (!confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
        return;
    }

    //処理待ち画像表示
    aspit.openLoadingWait();

    //・FDB項目を１つずつ設定
    for (let xIdx = 0; xIdx < $params.length; xIdx++) {
        $param = $params.eq(xIdx);
        xKey = $param.val();
        //・非活性項目はスキップ
        if (af_isDisabledFdbInput(xKey)) {
            continue;
        }
        //・PITS標準項目タブに含まれない場合スキップ
        if (!$("#fdbPits_" + xKey).length) {
            continue;
        }
        //・固定項目はスキップ
        if (xKey.split("_")[1] === "0") {
            continue;
        }
        //・処理対象に追加
        xPromise = xPromise.then(af_resetFdbInput($param.val(), $param.data("type"), $param.data("defaultVal")));
    }

    xPromise.then(() => {
        //デフォルト値が登録できない可能性があるので自動変換する
        asInitialize_autoFormat();
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    });
}

/**
 * 入力リセット用デフォルト値セット処理。
 *
 * @param {string} vKey input要素キー
 * @param {string} vType input要素タイプ
 * @param {string} vValue デフォルト値
 * @return {Function}
 */
function af_resetFdbInput(vKey, vType, vValue) {
    return () => {
        const d = $.Deferred();
        setTimeout(() => {
            switch (vType) {
                case "date":
                    as_setFdbInputAsDate(vKey, vValue);
                    break;
                case "select":
                    as_setFdbInputAsSelect(vKey, vValue);
                    break;
                default:
                    as_setFdbInput(vKey, vValue);
                    break;
            }
            //PITS標準項目タブ連動対応
            if (vType === "date") {
                $("#" + af_getIdOfFdbInput(vKey) + "_Y").change();
                $("#" + af_getIdOfFdbInput(vKey) + "_M").change();
                $("#" + af_getIdOfFdbInput(vKey) + "_D").change();
            } else {
                $("#" + af_getIdOfFdbInput(vKey)).change();
            }
            d.resolve();
        });
        return d.promise();
    };
}

//endregion

//region カテゴリ開閉用の関数

/**
 * カテゴリ開閉処理。
 *
 * @param {string} vCategory 対象カテゴリキー
 * @param {boolean} vFlg true:開く、false:閉じる。未指定時、トグル処理
 */
function asToggle_categoryGroup(vCategory, vFlg) {
    const $groups = $(".category-group-column.category-group-" + vCategory);
    const $on = $("#categoryToggleIcon_" + vCategory + "_on");
    const $off = $("#categoryToggleIcon_" + vCategory + "_off");
    let xToggleOn;
    if (typeof vFlg === "boolean") {
        xToggleOn = vFlg;
    } else {
        xToggleOn = $on.hasClass("display-none");
    }
    //カテゴリの表示制御
    if (xToggleOn) {
        $groups.each((index, elem) => {
            as_controlDisplayToCategoryGroup($(elem), true);
        });
    } else {
        $groups.addClass("display-none");
    }
    //トグルアイコンの表示制御
    if (xToggleOn) {
        $on.removeClass("display-none");
        $off.addClass("display-none");
        //カテゴリヘッダに非表示クラスを削除（表示項目絞り込み処理の表示制御に利用）
        $groups.prevAll(".category-group-header:first").removeClass("category-toggle-icon-off");
    } else {
        $on.addClass("display-none");
        $off.removeClass("display-none");
        //カテゴリヘッダに非表示クラスを追加（表示項目絞り込み処理の表示制御に利用）
        $groups.prevAll(".category-group-header:first").addClass("category-toggle-icon-off");
    }
}

//endregion

//region 表示項目の絞り込み用の関数
/**
 * 表示項目の絞り込み：全選択 押下時処理
 */
function asOnClick_checkAllFilter() {
    $("#filterColumnsContent label > input").prop("checked", true);
}

/**
 * 表示項目の絞り込み：全選択解除 押下時処理
 */
function asOnClick_uncheckAllFilter() {
    $("#filterColumnsContent label > input").prop("checked", false);
}

/**
 * 表示項目の絞り込み：選択した内容で表示項目を絞り込む 押下時処理
 */
function asOnClick_filterColumns() {
    asControl_filterColumns();
}

/**
 * 表示項目の絞り込み：チェック状態と合致するカテゴリ表示制御処理
 */
function asControl_filterColumns() {
    const $groups = $(".category-group-column");

    //・チェックされた絞り込みを抽出
    const xKeyList = $("#filterColumnsContent label > input:checked").map(function () {
        return this.value;
    }).get();

    if (xKeyList.length > 0) {
        //・一旦すべてに非表示クラスを追加する
        $groups.addClass("filter-column-off");
        //・チェックされた絞り込みの該当行から非表示クラスを削除
        xKeyList.forEach((vKey) => {
            $(".filter-column-" + vKey).closest(".category-group-column").removeClass("filter-column-off");
        });
    } else {
        //・全選択解除時は全選択と見なす
        $groups.removeClass("filter-column-off");
    }

    //・表示制御（カテゴリ開閉で閉じられている場合は閉じたままにする）
    $groups.each((index, elem) => {
        const xToggleOn = !$(elem).prevAll(".category-group-header:first").hasClass("category-toggle-icon-off");
        as_controlDisplayToCategoryGroup($(elem), xToggleOn);
    });

    //・カテゴリ配下が全て非表示の場合、カテゴリヘッダを非表示にする
    af_categoryUniqueKeys().forEach((xKey) => {
        const $header = $(".category-group-header.category-group-" + xKey);
        const $column = $(".category-group-column.category-group-" + xKey + ":not(.filter-column-off)");
        if ($column.length) {
            $header.removeClass("display-none");
        } else {
            $header.addClass("display-none");
        }
    });

    //・全項目表示されてない場合、文言表示
    $("#criteriaTabArea_loadData").find("table").each((index, elem) => {
        const $table = $(elem);
        const $header = $table.find(".category-group-header:not(.display-none)");
        $table.prev("div.all-hide-message").remove();
        if (!$header.length) {
            const $msgDiv = $("<div class='all-hide-message'>").append($("<div class='flexbox-center'>").append($("<span>表示対象の項目が存在しません。</span>")));
            $table.before($msgDiv);
        }
    });
}

/**
 * 表示項目の絞り込みとカテゴリ開閉による表示制御
 *
 * @param {object} $group .category-group-column または category-group-{category} クラスセレクタ
 * @param {boolean} vIsToggle true:カテゴリ開閉ボタンで折り畳み済み／false:折り畳んでいない
 */
function as_controlDisplayToCategoryGroup($group, vIsToggle) {
    if (vIsToggle && !$group.hasClass("filter-column-off")) {
        $group.removeClass("display-none");
    } else {
        $group.addClass("display-none");
    }
}

//endregion

//region 画像情報：追加／削除ボタンの関数

/**
 * 画像情報：登録ボタン押下時処理。
 *
 * @param {object} vObj 押下されたボタンのオブジェクト
 */
function asOnClick_enableImage(vObj) {

    isModified_inputForm = true;

    const xCategory = $(vObj).closest("tr").find(".category-unique-key").val();
    const xMergeData = [
        {"name": "masterKeyCode", "value": MASTER_KEY_CODE_IMAGE},
        {"name": "imageKubun", "value": $(vObj).data("imageKubun")},
    ];
    //ワーク更新
    dfd_updateWorkRecord(aspit.getFormData(inputForm, xMergeData, null)).then(((vCategory) => {
        return (vJson) => {
            asToggle_categoryToggleIcon(vCategory);
            asToggle_categoryGroup(vCategory, true);
            asToggle_categoryImageAsLinkPits(vCategory, true);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        };
    })(xCategory));
}

/**
 * 画像情報：削除ボタン押下時処理。
 *
 * @param {object} vObj 押下されたボタンのオブジェクト
 */
function asOnClick_disableImage(vObj) {
    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }

    isModified_inputForm = true;

    const xCategory = $(vObj).closest("tr").find(".category-unique-key").val();
    const xMergeData = [
        {"name": "masterKeyCode", "value": MASTER_KEY_CODE_IMAGE},
        {"name": "imageKubun", "value": $(vObj).data("imageKubun")},
    ];
    //ワーク削除
    dfd_deleteWorkRecord(aspit.getFormData(inputForm, xMergeData, null)).then(((vCategory) => {
        return (vJson) => {
            asToggle_categoryToggleIcon(vCategory);
            asToggle_categoryGroup(vCategory, false);
            asToggle_categoryImageAsLinkPits(vCategory, false);
            //・画像を非表示
            as_showFdbImage((vCategory + "_1"), false); //添付ファイル１（画像ファイル）
            as_showFdbImage((vCategory + "_2"), false); //添付ファイル２
            as_showFdbImage((vCategory + "_3"), false); //添付ファイル３
            //・入力値を破棄
            asResetImageKubun(vCategory);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        };
    })(xCategory));
}

/**
 * 画像情報：画像区分毎の初期化処理
 *
 * @param {string} vCategory 対象カテゴリキー
 */
function asResetImageKubun(vCategory) {
    $(".category-group-" + vCategory).find("input, select, textarea").each((index, elem) => {
        const $obj = $(elem);
        const xId = $obj.attr("id");
        if (xId !== undefined && !xId.indexOf("fdbInput_")) {
            $obj.val("");
        }
    });
}

/**
 * 画像情報：カテゴリ開閉ボタン表示切替処理。
 *
 * @param {string} vCategory 対象カテゴリキー
 */
function asToggle_categoryToggleIcon(vCategory) {
    const $enableButton = $("#actionEnableImage_" + vCategory);
    const $disableButton = $("#actionDisableImage_" + vCategory);
    const $toggleIcon = $enableButton.closest("tr").find(".category-toggle-button");
    const $exist = $("#hidExistImage_" + vCategory.replace(/^fdbPits_/, ""));
    if ($enableButton.hasClass("display-none")) {
        //登録ボタンを表示し、更新対象から外す
        $enableButton.removeClass("display-none");
        $disableButton.addClass("display-none");
        $toggleIcon.addClass("display-none");
        $exist.val("0");
    } else {
        //削除ボタンを表示し、更新対象にする
        $enableButton.addClass("display-none");
        $disableButton.removeClass("display-none");
        $toggleIcon.removeClass("display-none");
        $exist.val("1");
    }
}

/**
 * 画像情報：PITS標準項目タブ連動処理。
 *
 * @param {string} vCategory 対象カテゴリキー
 * @param {boolean} vFlg カテゴリ開閉　true:開く、false:閉じる
 */
function asToggle_categoryImageAsLinkPits(vCategory, vFlg) {
    //・登録ボタン、削除ボタン、カテゴリ開閉ボタンの表示制御
    let xTarget;
    let $enableButton;
    let $disableButton;
    let $toggleIcon;

    //表示制御の対象はもう片方の画像情報
    if (!vCategory.indexOf("fdbPits_")) {
        xTarget = vCategory.replace(/^fdbPits_/, "");
    } else {
        xTarget = "fdbPits_" + vCategory;
    }
    $enableButton = $("#actionEnableImage_" + xTarget);
    $disableButton = $("#actionDisableImage_" + xTarget);
    $toggleIcon = $enableButton.closest("tr").find(".category-toggle-button");
    if ($enableButton.hasClass("display-none")) {
        $enableButton.removeClass("display-none");
        $disableButton.addClass("display-none");
        $toggleIcon.addClass("display-none");
    } else {
        $enableButton.addClass("display-none");
        $disableButton.removeClass("display-none");
        $toggleIcon.removeClass("display-none");
    }

    //・カテゴリ開閉処理
    asToggle_categoryGroup(xTarget, vFlg);
}

//endregion

//region タブ切替用の関数

/**
 * タブ押下時処理。
 *
 * @param {object} obj 押下されたタブのオブジェクト
 */
function asOnClick_loadData_tab(obj) {
    asSwitch_loadData_tab($(obj).data("tab-type"));
}

/**
 * タブ切り替え処理。
 * ・タブの表示切替に加えて固定項目の表示切り替えも行う。
 *
 * @param {string} open "pits" or "shohin" or "itf" or "uchiwake" or "image"
 */
function asSwitch_loadData_tab(open) {
    const $criteriaFixedTable_shohin = $("#criteriaFixedTable_shohin");

    //一旦全部非表示
    $("#criteriaFixedTable_shohin, #criteriaFixedTable_itf, #criteriaFixedTable_uchiwake, #criteriaFixedTable_image").addClass("display-none");
    $("#criteriaTab_pits, #criteriaTab_shohin, #criteriaTab_itf, #criteriaTab_uchiwake, #criteriaTab_image").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $("#criteriaTabContent_pits, #criteriaTabContent_shohin, #criteriaTabContent_itf, #criteriaTabContent_uchiwake, #criteriaTabContent_image").addClass("display-none");

    switch (open) {
        case "pits": //PITS標準項目
            $criteriaFixedTable_shohin.removeClass("display-none");
            $("#criteriaTab_pits").addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $("#criteriaTabContent_pits").removeClass("display-none");
            break;
        case "shohin": //商品情報
            $criteriaFixedTable_shohin.removeClass("display-none");
            $("#criteriaTab_shohin").addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $("#criteriaTabContent_shohin").removeClass("display-none");
            break;
        case "itf": //ITF情報
            $("#criteriaFixedTable_itf").removeClass("display-none");
            $("#criteriaTab_itf").addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $("#criteriaTabContent_itf").removeClass("display-none");
            break;
        case "uchiwake": //内訳情報
            $("#criteriaFixedTable_uchiwake").removeClass("display-none");
            $("#criteriaTab_uchiwake").addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $("#criteriaTabContent_uchiwake").removeClass("display-none");
            break;
        case "image": //画像・添付ファイル情報
            $("#criteriaFixedTable_image").removeClass("display-none");
            $("#criteriaTab_image").addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $("#criteriaTabContent_image").removeClass("display-none");
            break;
    }
}

//endregion

//region 年月日関連用の関数

/**
 * 年月日セレクトの変更時処理
 *
 * @param {object} vObj 変更オブジェクト
 */
function asOnChange_nengappi(vObj) {
    const xCalendar = dateObjList.find(dateObj => {
        return dateObj["idPrefix"] + "_Y" === vObj.id ||
            dateObj["idPrefix"] + "_M" === vObj.id ||
            dateObj["idPrefix"] + "_D" === vObj.id;
    });
    if (xCalendar) {
        xCalendar.setWeekName();
    }
}

/**
 * カレンダーを表示
 *
 * @param {object} vObj 押下カレンダー
 */
function asOnClick_openCalendar(vObj) {
    const xFieldPrefix = $(vObj).data("fieldPrefix");
    const xCalendar = dateObjList.find(dateObj => function (vFieldPrefix) {
        return dateObj["idPrefix"] === vFieldPrefix;
    }(xFieldPrefix));
    if (xCalendar) {
        xCalendar.openCalendar();
    }
}

//endregion

//region 公開設定画面用の関数

/**
 * 公開設定：全選択 押下時処理
 */
function asOnClick_checkAllPublish() {
    $("#publishTable_loadPublishData input").prop("checked", true);
}

/**
 * 公開設定：全選択解除 押下時処理
 */
function asOnClick_uncheckAllPublish() {
    $("#publishTable_loadPublishData input").prop("checked", false);
}

//endregion

//region 承認ルート用の関数

/**
 * 承認ルートセレクト変更時処理。
 */
function asOnChange_shoninRouteCodeList() {
    //・メーカーログインかつPBモジュールのみ許容
    if ($("#workUserType").val() !== "6" || $(requestForm.moduleKubun).val() !== "2") {
        return;
    }

    //承認ルート関連情報取得
    as_getShoninRouteInfo(aspit.getFormData(inputForm, null, null));
}

/**
 * 承認ルート関連情報取得実行処理。
 *
 * @param {Object} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_getShoninRouteInfo(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getShoninRouteInfo"
        , url: URL_GET_SHONIN_ROUTE_INFO
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {number} resultCode
             * @property {string} resultMessage
             * @property {Object} dataList
             */
            if (json.resultCode === CODE_SUCCESSFUL) {
                //描画更新
                as_changeFdbData(json.dataList);
                //PITS項目の「メーカー名（正式メーカーカナ名）」に連動
                $("input[name=fdbPits_0_1_74]").val($("#fdbInput_0_1_74").val());
                //再取得したデータが登録できない可能性があるので自動変換する
                asInitialize_autoFormat();
            } else {
                asShowMainMessage(json.resultMessage);
            }
        }
        , error: () => { //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => aspit.closeLoadingWait() // 共通後処理
    });
}

//endregion

//region ITFコード用の関数

/**
 * ITF追加ボタン押下時処理。
 */
function asOnClick_addItf() {
    asHideMainMessage();

    //・ITFコード：入力チェック
    if (!aspit.validateNotEmpty($("#" + af_getIdOfFdbInput("1_0_1")), "ITFコード")) {
        return;
    }

    //・入力チェック -> ITF情報ワーク更新
    dfd_validateFdbInput(MASTER_KEY_CODE_ITF).then(() => {
        isModified_inputForm = true;

        //・ITF情報ワーク更新
        const xMergeData = [
            {"name": "masterKeyCode", "value": MASTER_KEY_CODE_ITF},
        ];
        return dfd_updateWorkRecord(aspit.getFormData(inputForm, xMergeData, null));
    }).then((() => {
        return (vJson) => {
            //・追加したITFコードをセレクトに追加する
            const $select = $("#itfCodeList");
            as_controlSelectbox($select, vJson.itfCodeList);
            //・選択したITFコードを削除対象にする
            $("#hidDeleteItfCode").val($select.val());
            //PTIS標準項目タブ内も連動
            as_controlSelectbox($("#fdbPits_itfCodeList"), vJson.itfCodeList);

            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        };
    })());
}

/**
 * ITF削除ボタン押下時処理。
 */
function asOnClick_deleteItf() {
    asHideMainMessage();

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }

    isModified_inputForm = true;

    //・ITF情報ワーク削除
    const xMergeData = [
        {"name": "masterKeyCode", "value": MASTER_KEY_CODE_ITF},
    ];
    dfd_deleteWorkRecord(aspit.getFormData(inputForm, xMergeData, null)).then((() => {
        return (vJson) => {
            //・追加したITFコードをセレクトから削除する
            const $select = $("#itfCodeList");
            as_controlSelectbox($select, vJson.itfCodeList);
            //PTIS標準項目タブ内も連動
            as_controlSelectbox($("#fdbPits_itfCodeList"), vJson.itfCodeList);

            if ($select.children().length > 0) {
                //・ITFコードセレクト変更
                as_changeItfCodeList();
            } else {
                $("#hidDeleteItfCode").val("");
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        };
    })());
}

/**
 * ITFコードセレクト変更時処理。
 */
function asOnChange_itfCodeList() {
    asHideMainMessage();

    const $itfCode = $("#" + af_getIdOfFdbInput("1_0_1"));
    const $hidItfCode = $("#hidDeleteItfCode");

    /**
     * ITFコードセレクトを元に戻す
     * @private
     */
    const _undoItfCodeList = (($hidItfCode) => {
        return () => {
            $("#itfCodeList").val($hidItfCode.val());
            $("#fdbPits_itfCodeList").val($hidItfCode.val());
        };
    })($hidItfCode);

    //・入力画面以外の場合、ITF情報取得のみ
    if ($(inputForm.viewType).val() !== VIEW_TYPE_INPUT) {
        //・ITFコードセレクト変更
        as_changeItfCodeList();

        //処理終了
        return;
    }

    //・ITFコードが変更されている場合を考慮
    if (!aspit.notEmpty($itfCode.val())) {
        $itfCode.val($hidItfCode.val());
    } else if ($itfCode.val() !== $hidItfCode.val()) {
        alert("ITFコードが変更されています。\nITF追加ボタンを押して反映してください。");
        _undoItfCodeList();
        return;
    }

    //入力チェック -> ITF情報ワーク更新 -> ITF情報取得
    dfd_validateFdbInput(MASTER_KEY_CODE_ITF).then(() => {
        isModified_inputForm = true;

        //・ITF情報ワーク更新
        const xMergeData = [
            {"name": "masterKeyCode", "value": MASTER_KEY_CODE_ITF},
        ];
        return dfd_updateWorkRecord(aspit.getFormData(inputForm, xMergeData, null));
    }, () => {
        //入力チェックNG
        _undoItfCodeList();
    }).then(() => {
        //・ITFコードセレクト変更
        as_changeItfCodeList();
    });
}

/**
 * ITFコードセレクト変更処理。
 */
function as_changeItfCodeList() {
    //・ITF情報のエラークラスを削除
    $("#criteriaFixedTable_itf td, #criteriaTabTable_itf td").removeClass("fdb-cell-error");

    const $itfCodeList = $("#itfCodeList");
    const xMergeData = [
        {"name": "masterKeyCode", "value": MASTER_KEY_CODE_ITF},
        {"name": "itfCode", "value": $itfCodeList.val()},
    ];

    dfd_getFdbInfo(aspit.getFormData(inputForm, xMergeData, null)).then((($itfCodeList) => {
        return () => {
            //・選択したITFコードを削除対象にする
            $("#hidDeleteItfCode").val($itfCodeList.val());
            //・ITF情報全てに変更イベントを発火（PITS標準項目タブ連動）
            $("#fdbPits_1_0_1").val($itfCodeList.val());
            $("#fdbPits_itfCodeList").val($itfCodeList.val());
            $("#criteriaTabTable_itf").find("input, select, textarea, span").each((index, elem) => {
                const $elem = $(elem);
                let $obj;
                if ($elem.is("span")) {
                    if (!elem.id.indexOf("fdbPits_")) {
                        $obj = $("#" + elem.id.replace(/^fdbPits_/, "fdbSpan_"));
                    } else {
                        $obj = $("#" + elem.id.replace(/^fdbSpan_/, "fdbPits_"));
                    }
                    if ($obj.length && !$elem.is($obj)) {
                        $obj.text($elem.text());
                    }
                } else {
                    $elem.change();
                }
            });
            //再取得したデータが登録できない可能性があるので自動変換する
            asInitialize_autoFormat();
        };
    })($itfCodeList));
}

//endregion

//region 内訳商品のメーカープライベートコード用の関数

/**
 * 内訳追加ボタン押下時処理。
 */
function asOnClick_addUchiwake() {
    asHideMainMessage();

    //・内訳商品のメーカープライベートコード：入力チェック
    if (!aspit.validateNotEmpty($("#" + af_getIdOfFdbInput("2_0_5")), "内訳商品のメーカープライベートコード")) {
        return;
    }

    //・入力チェック -> 内訳情報ワーク更新
    dfd_validateFdbInput(MASTER_KEY_CODE_UCHIWAKE).then(() => {
        isModified_inputForm = true;

        //・内訳情報ワーク更新
        const xMergeData = [
            {"name": "masterKeyCode", "value": MASTER_KEY_CODE_UCHIWAKE},
        ];
        return dfd_updateWorkRecord(aspit.getFormData(inputForm, xMergeData, null));
    }).then((() => {
        return (vJson) => {
            //・追加した内訳商品のメーカープライベートコードをセレクトに追加する
            const $select = $("#uchiwakeCodeList");
            as_controlSelectbox($select, vJson.uchiwakeCodeList);
            //・選択した内訳商品のメーカープライベートコードを削除対象にする
            $("#hidDeleteUchiwakeCode").val($select.val());
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        };
    })());
}

/**
 * 内訳削除ボタン押下時処理。
 */
function asOnClick_deleteUchiwake() {
    asHideMainMessage();

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }

    isModified_inputForm = true;

    //・内訳情報ワーク削除
    const xMergeData = [
        {"name": "masterKeyCode", "value": MASTER_KEY_CODE_UCHIWAKE},
    ];
    dfd_deleteWorkRecord(aspit.getFormData(inputForm, xMergeData, null)).then((() => {
        return (vJson) => {
            //・追加した内訳商品のメーカープライベートコードをセレクトから削除する
            const $select = $("#uchiwakeCodeList");
            as_controlSelectbox($select, vJson.uchiwakeCodeList);

            if ($select.children().length > 0) {
                //・内訳商品のメーカープライベートコードセレクト変更
                as_changeUchiwakeCodeList();
            } else {
                $("#hidDeleteUchiwakeCode").val("");
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        };
    })());
}

/**
 * 内訳商品のメーカープライベートコードセレクト変更時処理。
 */
function asOnChange_uchiwakeCodeList() {
    asHideMainMessage();

    const $uchiwakeCode = $("#" + af_getIdOfFdbInput("2_0_5"));
    const $hidUchiwakeCode = $("#hidDeleteUchiwakeCode");

    /**
     * 内訳商品のメーカープライベートコードセレクトを元に戻す
     * @private
     */
    const _undoUchiwakeCodeList = (($hidUchiwakeCode) => {
        return () => {
            $("#uchiwakeCodeList").val($hidUchiwakeCode.val());
        };
    })($hidUchiwakeCode);

    //・入力画面以外の場合、内訳情報取得のみ
    if ($(inputForm.viewType).val() !== VIEW_TYPE_INPUT) {
        //・内訳商品のメーカープライベートコードセレクト変更
        as_changeUchiwakeCodeList();

        //処理終了
        return;
    }

    //・内訳商品のメーカープライベートコードが変更されている場合を考慮
    if (!aspit.notEmpty($uchiwakeCode.val())) {
        $uchiwakeCode.val($hidUchiwakeCode.val());
    } else if ($uchiwakeCode.val() !== $hidUchiwakeCode.val()) {
        alert("内訳商品のメーカープライベートコードが変更されています。\n内訳追加ボタンを押して反映してください。");
        _undoUchiwakeCodeList();
        return;
    }

    //入力チェック -> 内訳情報ワーク更新 -> 内訳情報取得
    dfd_validateFdbInput(MASTER_KEY_CODE_UCHIWAKE).then(() => {
        isModified_inputForm = true;

        const xMergeData = [
            {"name": "masterKeyCode", "value": MASTER_KEY_CODE_UCHIWAKE},
        ];
        return dfd_updateWorkRecord(aspit.getFormData(inputForm, xMergeData, null));
    }, () => {
        //入力チェックNG
        _undoUchiwakeCodeList();
    }).then(() => {
        //・内訳商品のメーカープライベートコードセレクト変更
        as_changeUchiwakeCodeList();
    });
}

/**
 * 内訳商品のメーカープライベートコード変更処理。
 */
function as_changeUchiwakeCodeList() {
    //・内訳情報のエラークラスを削除
    $("#criteriaFixedTable_uchiwake td, #criteriaTabTable_uchiwake td").removeClass("fdb-cell-error");

    const xMergeData = [
        {"name": "masterKeyCode", "value": MASTER_KEY_CODE_UCHIWAKE},
        {"name": "uchiwakeCode", "value": $("#uchiwakeCodeList").val()},
    ];
    dfd_getFdbInfo(aspit.getFormData(inputForm, xMergeData, null)).then(() => {
        //・選択した内訳商品のメーカープライベートコードを削除対象にする
        $("#hidDeleteUchiwakeCode").val($("#uchiwakeCodeList").val());
    });
}

//endregion

//region FDB情報の描画更新用の関数

/**
 * FDB情報取得実行処理。
 *
 * @param {Object} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @return {Promise}
 */
function dfd_getFdbInfo(vData) {
    const dfd = new $.Deferred();

    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "dfd_getFdbInfo"
        , url: URL_GET_FDB_INFO
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {number} resultCode
             * @property {string} resultMessage
             * @property {Object} dataList
             * @property {Object} errorList
             */
            if (json.resultCode === CODE_SUCCESSFUL) {
                //描画更新
                as_changeFdbData(json.dataList);
                //エラー項目の制御
                asControlErrorColumn(json.errorList);
                dfd.resolve();
            } else {
                asShowMainMessage(json.resultMessage);
                dfd.reject();
            }
        }
        , error: () => { //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            dfd.reject();
        }
        , complete: () => aspit.closeLoadingWait() // 共通後処理
    });

    return dfd.promise();
}

/**
 * セレクトボックス再構築処理。
 *
 * @param {Object} $select セレクトボックスオブジェクト
 * @param {Object} vList リスト
 */
function as_controlSelectbox($select, vList) {
    const $parent = $select.closest(".input-fdb-column");
    const $content = $parent.find(".code-list-content");
    const $input = $parent.find("input");

    $select.empty();
    if (Object.keys(vList).length > 0) {
        //セレクトの内容を作成
        for (let xKey in vList) {
            $("<option>").attr("value", xKey).text(xKey).appendTo($select);
        }
        //選択（無ければ先頭を選択）
        $select.children("option[value=" + $input.val() + "]").prop("selected", true);
        if (!$select.children("option:selected").length) {
            $select.children("option:first").prop("selected", true);
        }
        $content.removeClass("display-none");
    } else {
        //セレクトの内容が無くなる場合、非表示にしてテキストを空にする
        $input.val("");
        $content.addClass("display-none");
    }
}

/**
 * FDB情報データ変更処理。
 *
 * 以下の場合に呼ばれる。
 * - ITFコードセレクト変更時
 * - 内訳商品のメーカープライベートコードセレクト変更時
 * - 承認ルートセレクト変更時
 *
 * @param {Object} vDataList FDB情報リスト
 */
function as_changeFdbData(vDataList) {
    vDataList.forEach((data) => {
        const $param = $("#fdbInputParam_" + data.key);
        //・デフォルト値を変更
        $param.data("defaultVal", data.value);
        //・要素ごとに処理分岐
        switch ($param.data("type")) {
            case "date":
                as_setFdbInputAsDate(data.key, data.value, data.text);
                break;
            case "select":
                as_setFdbInputAsSelect(data.key, data.value, data.text);
                break;
            default:
                as_setFdbInput(data.key, data.value, data.text);
                break;
        }
    });
}

/**
 * テキスト要素へのデータ設定処理。
 *
 * @param {string} vKey キー
 * @param {string} vValue value
 * @param {string} vText text
 */
function as_setFdbInput(vKey, vValue, vText) {
    //・input or hidden
    $("#" + af_getIdOfFdbInput(vKey)).val(vValue);
    //・span
    $("#" + af_getIdOfFdbSpan(vKey)).text(vText);
}

/**
 * セレクトボックス要素へのデータ設定処理。
 *
 * @param {string} vKey キー
 * @param {string} vValue value
 * @param {string} vText text
 */
function as_setFdbInputAsSelect(vKey, vValue, vText) {
    const $obj = $("#" + af_getIdOfFdbInput(vKey));

    //・span
    $("#" + af_getIdOfFdbSpan(vKey)).text(vText);

    //・活性項目 or 非活性項目のhidden要素を更新
    $obj.val(vValue);
    //・該当なしの場合、先頭選択
    if (!$obj.children("option:selected").length) {
        $obj.children("option:first").prop("selected", true);
    }
}

/**
 * 日付要素へのデータ設定処理。
 *
 * @param {string} vKey キー
 * @param {string} vValue value
 * @param {string} vText text
 */
function as_setFdbInputAsDate(vKey, vValue, vText) {
    const xIdPrefix = af_getIdOfFdbInput(vKey);
    let xMoment;
    let $date_Y;
    let $date_M;
    let $date_D;
    let xCalendar;

    //・span
    $("#" + af_getIdOfFdbSpan(vKey)).text(vText);

    xMoment = moment(vValue, "YYYY/MM/DD");
    $date_Y = $("#" + xIdPrefix + "_Y");
    $date_M = $("#" + xIdPrefix + "_M");
    $date_D = $("#" + xIdPrefix + "_D");
    if (xMoment.isValid()) {
        $date_Y.val(xMoment.format("YYYY"));
        $date_M.val(xMoment.format("MM"));
        $date_D.val(xMoment.format("DD"));
    } else {
        $date_Y.val("");
        $date_M.val("");
        $date_D.val("");
    }
    //・曜日設定
    xCalendar = dateObjList.find(dateObj => dateObj["idPrefix"] === xIdPrefix);
    if (xCalendar) {
        xCalendar.setWeekName();
    }
}

//endregion

//region FDB要素取得関数

/**
 * FDB項目のspan要素ID取得処理。
 *
 * @param {string} vKey ﾏｽﾀ識別CD_ｶﾃｺﾞﾘｰCD_項目連番
 * @return {string} spanId
 */
function af_getIdOfFdbSpan(vKey) {
    return "fdbSpan_" + vKey;
}

/**
 * FDB項目のinput要素ID取得処理。
 *
 * ・span要素表示時のhidden要素にも同じIDが割り当てられている。
 *
 * @param {string} vKey ﾏｽﾀ識別CD_ｶﾃｺﾞﾘｰCD_項目連番
 * @return {string} inputId
 */
function af_getIdOfFdbInput(vKey) {
    return "fdbInput_" + vKey;
}

/**
 * FDB項目の非活性判定。
 *
 * @param {string} vKey キー
 * @return {boolean} 非活性の場合true
 */
function af_isDisabledFdbInput(vKey) {
    return !!$("#" + af_getIdOfFdbSpan(vKey)).length;
}

/**
 * カテゴリを全て取得する
 *
 * @param {Object} $table 指定テーブルオブジェクト（未指定時、全て対象）
 * @return {array} カテゴリリスト（[ﾏｽﾀ識別CD_カテゴリCD]）
 */
function af_categoryUniqueKeys($table) {
    const p = [];
    let $keys;
    if ($table !== undefined) {
        $keys = $table.find(".category-unique-key");
    } else {
        $keys = $(".category-unique-key");
    }
    for (let i = 0; i < $keys.length; i++) {
        p.push($keys.eq(i).val());
    }
    return p;
}

//endregion

//region loadData全般呼び出しボタン押下の関数

/**
 * 読込せず入力を始めるボタン押下時処理。
 */
function asOnClick_loadDataNew() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!afConfirm_loadData()) {
        return;
    }

    const xMergeData = [
        {"name": "command", "value": "load"},
    ];
    //FDB情報表示
    as_loadData(aspit.getFormData(inputForm, xMergeData, null));
}

/**
 * 一時保存データ読込：読込ボタン押下時処理。
 *
 * @param {object} vObj 押下されたボタンのオブジェクト
 */
function asOnClick_loadDataTemp(vObj) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!afConfirm_loadData()) {
        return;
    }

    const $obj = $(vObj).closest("tr").find(".fdb-temporary-param");
    const xMergeData = [
        {"name": "command", "value": "load"},
        {"name": "tempLoad_loadType", "value": $obj.data("loadType")}, //サーバ側で取得先制御用 TMP or WM
        {"name": "createDateTime_TMP", "value": $obj.data("createDateTime")},
        {"name": "aspitId", "value": $obj.data("aspitId")},
        {"name": "approvedRequestId", "value": !!$obj.data("approvedRequestId") ? $obj.data("approvedRequestId") : "0"},
        {"name": "gyoshaCode", "value": $obj.data("gyoshaCode")},
        {"name": "kigyoCode", "value": $obj.data("kigyoCode")},
        {"name": "makerCode", "value": $obj.data("makerCode")},
        {"name": "makerPrivateCode", "value": $obj.data("makerPrivateCode")},
        {"name": "commonShohinCode", "value": $obj.data("commonShohinCode")},
    ];
    //FDB情報表示
    as_loadData(aspit.getFormData(inputForm, xMergeData, null));
}

/**
 * 読込前の確認処理。
 *
 * @return {boolean} OKの場合true
 */
function afConfirm_loadData() {
    if ($(inputForm.isUpdate).val()) {
        //・却下チェック
        if ($(inputForm.latestApprovedRequestId).val() > "0") {
            if (!confirm("申請中の商品に対して修正を行うと現在進行中の承認依頼は却下され、\n新たな承認依頼が作成されます。よろしいですか？")) {
                return false;
            }
        }
    }

    return true;
}

/**
 * 複写登録ボタン押下時処理。
 */
function asOnClick_loadDataCopy() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //・新規登録で開く
    $(inputForm.isUpdate).val("");
    $(inputForm.latestApprovedRequestId).val("0");

    const xMergeData = [
        {"name": "command", "value": "copy"}
    ];
    //FDB情報表示
    as_loadData(aspit.getFormData(inputForm, xMergeData, null));
}

/**
 * 公開設定ボタン押下時処理。
 */
function asOnClick_loadDataPublish() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    const xMergeData = [
        {"name": "command", "value": "publish"}
    ];
    //FDB情報表示
    as_loadData(aspit.getFormData(inputForm, xMergeData, null));
}

/**
 * 内容を修正するボタン押下時処理。
 */
function asOnClick_loadDataUpdate() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    const xMergeData = [
        {"name": "command", "value": "edit"}
    ];
    //FDB情報表示
    as_loadData(aspit.getFormData(inputForm, xMergeData, null));
}

/**
 * 次へボタン押下時処理。
 */
function asOnClick_loadDataNext() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //・画面によって挙動を変える
    switch ($(inputForm.viewType).val()) {
        case VIEW_TYPE_INPUT: //入力画面
            //FMF022を閉じる
            if (windowFmf022 != null && !windowFmf022.closed) {
                windowFmf022.close();
            }
            //・入力チェック
            if (!afValidate_updateWork()) {
                return;
            }
            //・却下チェック
            if ($(inputForm.latestApprovedRequestId).val() > "0") {
                if (!confirm("現在進行中の承認依頼は却下され、\n新たな承認依頼が作成されます。よろしいですか？")) {
                    return;
                }
            }
            //・FDB情報入力チェック
            dfd_validateFdbInput().then(() => {
                isModified_inputForm = true;

                //・ワーク更新、入力チェックバッチ呼び出し
                as_updateWorkRecords(aspit.getFormData(inputForm, null, null));
            });
            return;
        case VIEW_TYPE_CONFIRM: //確認画面

            isModified_inputForm = true;

            const xMergeData = [
                {"name": "command", "value": "next"}
            ];
            //FDB情報表示
            as_loadData(aspit.getFormData(inputForm, xMergeData, null));
            return;
        default:
            break;
    }

    //あり得ない
    alert(getAspitMessage(CODE_UNEXPECTED_ERROR));
}

/**
 * 次へ押下時（ワーク更新）の入力値を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateWork() {
    //・承認ルート
    const $obj = $("#shoninRouteCode");
    //必須チェック
    if ($obj.is("select")) {
        if (!aspit.validateSelected($obj, "承認ルート", [""])) {
            return false;
        }
    } else if ($obj.val() === "") {
        alert("承認ルートの登録が必要です。");
        return false;
    }

    //OK
    return true;
}

/**
 * 入力内容の修正ボタン押下時処理。
 */
function asOnClick_loadDataBack() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //・画面によって挙動を変える
    switch ($(inputForm.viewType).val()) {
        case VIEW_TYPE_CONFIRM: //確認画面
            const xMergeData = [
                {"name": "command", "value": "retry"}
            ];
            //FDB情報表示
            as_loadData(aspit.getFormData(inputForm, xMergeData, null));
            return;
        case VIEW_TYPE_PUBLISH: //公開設定画面
            as_updateWorkPublish(aspit.getFormData(inputForm, null, null));
            return;
        default:
            break;
    }

    //あり得ない
    alert(getAspitMessage(CODE_UNEXPECTED_ERROR));
}

/**
 * 登録内容の確認ボタン押下時処理。
 */
function asOnClick_loadDataRefer() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    const xMergeData = [
        {"name": "command", "value": "refer"}
    ];
    //FDB情報表示
    as_loadData(aspit.getFormData(inputForm, xMergeData, null));
}

/**
 * 一時保存情報を確認ボタン押下時処理。
 */
function asOnClick_loadDataTempList() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    const xMergeData = [
        {"name": "command", "value": "temporary"}
    ];
    //FDB情報表示
    as_loadData(aspit.getFormData(inputForm, xMergeData, null));
}

//endregion

//region 入力検証用の関数

/**
 * 入力フォームの入力データを検証する。
 *
 * ・エラー時、タブ切替のあとにフォーカスするため入力チェック部分は共通処理を参考に実装。
 * ・処理が重たいので処理待ち画像を表示する。
 *
 * @param {string} vMasterKeyCode ﾏｽﾀ識別CD
 * @return {Promise}
 */
function dfd_validateFdbInput(vMasterKeyCode) {

    /**
     * 小数点以下の桁数チェックを行い、超えた分を切り捨てる。
     *
     * @param {Object} $target 対象オブジェクト
     * @param {string} vMasterKey ﾏｽﾀ識別CD
     * @param {string} vNumber 項目連番
     * @param {string} vName 判定対象の名称。
     */
    const _alertRoundDown = function ($target, vMasterKey, vNumber, vName) {
        const xMasterKey = "" + vMasterKey;
        const xNumber = vNumber - 0;
        const xValue = $target.val();
        let xLimitDigit = -1;
        let xNumericData;
        let xIntDigit;
        let xDecDigit;

        //項目連番ごとに切り捨てる桁数を取得
        switch (xMasterKey) {
            case MASTER_KEY_CODE_SHOHIN:
                if ([10, 23, 32, 34, 35, 36, 38, 54, 88, 96, 112, 117, 125, 127, 149, 150, 151, 201, 208, 209, 210, 211, 216, 217, 218, 219, 220, 221, 222, 229, 235, 237, 241].includes(xNumber)) {
                    xLimitDigit = 0;
                } else if ([42, 113, 121, 148, 207, 212, 213, 223, 224, 225, 226, 227, 228, 232, 234, 242, 243, 244, 245, 246].includes(xNumber)) {
                    xLimitDigit = 1;
                } else if ([24, 40, 91, 95, 99, 101, 102, 103, 104, 105, 106, 107, 214, 215, 230, 231, 233, 236, 238, 239, 240, 361, 362].includes(xNumber)) {
                    xLimitDigit = 2;
                } else if ([202, 203, 204, 205, 247, 248, 249, 250, 251, 252].includes(xNumber)) {
                    xLimitDigit = 3;
                }
                break;
            case MASTER_KEY_CODE_ITF:
                if ([16, 22, 25, 26, 27, 28, 30, 31, 41, 42, 43, 44, 45, 54, 55, 56, 57, 58, 59, 69, 70, 71, 72, 73, 74, 77, 78, 80, 81, 82, 83].includes(xNumber)) {
                    xLimitDigit = 0;
                } else if ([].includes(xNumber)) {
                    xLimitDigit = 1;
                } else if ([15, 19, 20].includes(xNumber)) {
                    xLimitDigit = 2;
                } else if ([].includes(xNumber)) {
                    xLimitDigit = 3;
                }
                break;
            case MASTER_KEY_CODE_UCHIWAKE:
                if ([7].includes(xNumber)) {
                    xLimitDigit = 0;
                } else if ([].includes(xNumber)) {
                    xLimitDigit = 1;
                } else if ([].includes(xNumber)) {
                    xLimitDigit = 2;
                } else if ([].includes(xNumber)) {
                    xLimitDigit = 3;
                }
                break;
            case MASTER_KEY_CODE_IMAGE:
                if ([6, 7, 8, 9, 10, 11, 13, 14, 15, 16, 17, 19, 20, 21].includes(xNumber)) {
                    xLimitDigit = 0;
                } else if ([].includes(xNumber)) {
                    xLimitDigit = 1;
                } else if ([].includes(xNumber)) {
                    xLimitDigit = 2;
                } else if ([].includes(xNumber)) {
                    xLimitDigit = 3;
                }
                break;
            default:
                break;
        }

        //・切り捨て不要
        if (xLimitDigit < 0) {
            return;
        }

        //・桁数以下の文字を削除
        xNumericData = aspit.getNumericData(xValue);
        xIntDigit = xNumericData["intDigit"];
        xDecDigit = xNumericData["decDigit"];
        if (xDecDigit > xLimitDigit) {
            $target.val(aspit.getSubstrByStringCount(xValue, 0, xIntDigit + (xLimitDigit > 0 ? (xLimitDigit + 1) : 0)));
            alert(vName + " : 小数点第" + (xLimitDigit + 1) + "位以下は切り捨てられます。");
        }
    };

    /**
     * エラー時のアラート表示など
     *
     * @param {object} $target フォーカス対象の要素
     * @param {string} vMsg メッセージ
     * @param {string} vMasterKey ﾏｽﾀ識別CD
     * @param {string} vCateKey ｶﾃｺﾞﾘｰCD
     */
    const _alertError = ($target, vMsg, vMasterKey, vCateKey) => {
        //・項目にフォーカス
        asFocusErrorColumn($target, vMasterKey, vCateKey);
        //・アラート
        alert(vMsg);
    };

    /**
     * 指定されたテキスト要素の数値判定を行う。
     *
     * @param {Object} $target 検証対象オブジェクト
     * @param {string} vName 判定対象の名称
     * @returns {string} エラーメッセージ（チェックOKは空文字）
     */
    const _validateNumeric = ($target, vName) => {
        const xValue = $target.val();

        if (xValue === "") {
            //OK
            return "";
        }
        if (!aspit.isValidNumeric(xValue)) {
            //NG
            return getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, vName);
        }
        //OK
        return "";
    };

    /**
     * 指定された日付入力要素の日付判定を行う。
     *
     * @param {string} vKey 判定対象のキー
     * @param {string} vName 判定対象の名称
     * @returns {string} エラーメッセージ（チェックOKは空文字）
     */
    const _validateDate = function (vKey, vName) {
        const xIdPrefix = af_getIdOfFdbInput(vKey);
        const $year = $("#" + xIdPrefix + "_Y");
        const $month = $("#" + xIdPrefix + "_M");
        const $day = $("#" + xIdPrefix + "_D");

        if (!aspit.isValidDate($year.val(), $month.val(), $day.val())) {
            //NG
            return getAspitMessage(CODE_VALIDATE_NOT_A_DATE, vName);
        }
        //OK
        return "";
    };

    /**
     * 指定されたテキスト要素の最大長チェックを行う。
     *
     * @param {Object} $target 検証対象オブジェクト
     * @param {string} vName 判定対象の名称。
     * @param {number} vMaxLength 最大長（※全角文字を2文字で数える）
     * @returns {string} エラーメッセージ（チェックOKは空文字）
     */
    const _validateMaxLength = function ($target, vName, vMaxLength) {
        const xValue = aspit.convertByRule($target.val());
        $target.val(xValue);
        if (xValue === "") {
            //OK
            return "";
        }
        if (!aspit.isValidMaxLength(xValue, vMaxLength)) {
            //NG
            return getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, vName, "全角" + ~~(vMaxLength / 2) + "文字");
        }
        //OK
        return "";
    };

    /**
     * ITF情報特有のチェックを行う。
     *
     * @param {Object} $target 検証対象オブジェクト
     * @param {string} vName 判定対象の名称。
     * @param {string} vType 判定対象の要素タイプ (text, numeric, date)。
     * @returns {string} エラーメッセージ（チェックOKは空文字）
     */
    const _validateITF = function ($target, vName, vType) {
        if ($("#" + af_getIdOfFdbInput("1_0_1")).val() !== "" || $("#itfCodeList").children().length > 0) {
            // ITFコードが入力されている または ITF情報が登録済み の場合、チェックOKとする
            return "";
        }
        if (["ITFコード", "メーカーコード", "メーカープライベートコード", "共通商品コード"].includes(vName)) {
            // キー項目は、チェックOKとする
            return "";
        }
        if (["商品名・長", "商品カナ名・長", "商品名・短", "メーカー正式商品名（カナ）", "酒類識別区分"].includes(vName)) {
            // 自動設定される項目は、チェックOKとする
            return "";
        }

        // 入力・変更がある項目チェック
        switch (vType) {
            case "text":
            case "numeric":
                if ($target.val() > "") {
                    //NG
                    return vName + "（ITF情報）を登録したい場合は、ITFコードを入力してください。";
                }
                break;
            case "select":
                if ($target.children("option:first-child").val() === "") {
                    if ($target.val() > "") {
                        //NG
                        return vName + "（ITF情報）を登録したい場合は、ITFコードを入力してください。";
                    }
                }
                break;
            default:
                break;
        }
        //OK
        return "";
    };

    /**
     * 入力値を検証
     * @param {Object} $param 追加パラメータ要素
     * @return {function}
     * @private
     */
    const _validateFdbInput = ($param) => {
        return () => {
            const d = $.Deferred();
            setTimeout(() => {
                const xColumnName = $param.data("name");
                const xMaxLength = $param.data("maxLen");
                const xKey = $param.val();
                const xMasterKeyCode = xKey.split("_")[0];
                const xCategoryCode = xKey.split("_")[1];
                const xNumber = xKey.split("_")[2];
                let $obj = $("#" + af_getIdOfFdbInput(xKey));
                let xErrMsg = "";

                //・ﾏｽﾀ識別ごとの入力チェック
                switch (xMasterKeyCode) {
                    case MASTER_KEY_CODE_ITF:
                        xErrMsg = _validateITF($obj, xColumnName, $param.data("type"));
                        break;
                    default:
                        break;
                }
                if (xErrMsg !== "") {
                    //NG
                    _alertError($obj, xErrMsg, xMasterKeyCode, xCategoryCode);
                    d.reject();
                    return;
                }

                //・要素ごとの入力チェック
                switch ($param.data("type")) {
                    case "text":    //テキスト
                        //桁数チェック
                        xErrMsg = _validateMaxLength($obj, xColumnName, xMaxLength);
                        break;
                    case "numeric": //数値
                        //数値チェック
                        xErrMsg = _validateNumeric($obj, xColumnName);
                        //桁数チェック
                        if (xErrMsg === "") {
                            xErrMsg = _validateMaxLength($obj, xColumnName, xMaxLength);
                        }
                        break;
                    case "date":    //日付
                        $obj = $("#" + af_getIdOfFdbInput(xKey) + "_Y");
                        //日付チェック
                        xErrMsg = _validateDate(xKey, xColumnName);
                        break;
                    default:
                        break;
                }

                if (xErrMsg !== "") {
                    //NG
                    _alertError($obj, xErrMsg, xMasterKeyCode, xCategoryCode);
                    d.reject();
                } else {
                    //・切り捨て処理
                    if ($param.data("type") === "numeric") {
                        _alertRoundDown($obj, xMasterKeyCode, xNumber, xColumnName);
                    }
                    //OK
                    d.resolve();
                }
            });
            return d.promise();
        };
    };

    const xIsAll = vMasterKeyCode === undefined;
    const $params = $(".fdb-input-optional-param");
    let xPromise = $.Deferred().resolve().promise();
    let $param;
    let xKey;

    //処理待ち画像表示
    aspit.openLoadingWait();

    if (xIsAll) {
        //全てのエラークラスを削除
        $("td").removeClass("fdb-cell-error");
    }

    //・FDB項目を１つずつチェック
    for (let xIdx = 0; xIdx < $params.length; xIdx++) {
        $param = $params.eq(xIdx);
        xKey = $param.val();
        //・非活性項目はスキップ
        if (af_isDisabledFdbInput(xKey)) {
            continue;
        }
        //・ﾏｽﾀ識別CDが異なる項目はスキップ
        if (!xIsAll && xKey.split("_")[0] !== vMasterKeyCode) {
            continue;
        }
        //・処理対象に追加
        xPromise = xPromise.then(_validateFdbInput($param));
    }
    //全て終了後、処理待ち画像非表示化
    xPromise.then(() => {
        aspit.closeLoadingWait();
        $.Deferred().resolve().promise();
    }, () => {
        aspit.closeLoadingWait();
        $.Deferred().reject().promise();
    });

    return xPromise;
}

/**
 * エラー項目の制御処理
 *
 * ・背景色の変更
 * ・強制表示
 *
 * @param {object} vErrorList エラー項目リスト
 */
function asControlErrorColumn(vErrorList) {
    const xItfCode = $("#itfCodeList").val();
    const xUchiwakeCode = $("#uchiwakeCodeList").val();
    let xData;
    let xCategoryCode;
    let xNumberKey;
    let $obj;

    //エラー項目の背景色を変更
    for (let xIdx in vErrorList) {
        xData = vErrorList[xIdx];

        xCategoryCode = xData["masterKeyCode"] === MASTER_KEY_CODE_IMAGE ? xData["subKey"] : xData["categoryCode"];
        xNumberKey = xData["masterKeyCode"] + "_" + xCategoryCode + "_" + xData["columnNumber"];

        if ($("#fdbInputParam_" + xNumberKey).data("type") === "date") {
            $obj = $("#" + af_getIdOfFdbInput(xNumberKey) + "_Y");
        } else {
            $obj = $("#" + af_getIdOfFdbInput(xNumberKey));
        }

        switch (xData["masterKeyCode"]) {
            case MASTER_KEY_CODE_ITF:
                //・選択中のITFコードのみ背景色変更
                if (xItfCode === xData["subKey"]) {
                    $obj.closest("td").addClass("fdb-cell-error");
                }
                break;
            case MASTER_KEY_CODE_UCHIWAKE:
                //・選択中の内訳プライベートコードのみ背景色変更
                if (xUchiwakeCode === xData["subKey"]) {
                    $obj.closest("td").addClass("fdb-cell-error");
                }
                break;
            default:
                //・背景色変更
                $obj.closest("td").addClass("fdb-cell-error");
                break;
        }
        //・エラー項目を表示
        asShowErrorColumn($obj, xData["masterKeyCode"], xCategoryCode);
    }
}

/**
 * エラー項目にフォーカス
 *
 * @param {object} $target 判定対象の要素
 * @param {string} vMasterKey ﾏｽﾀ識別CD
 * @param {string} vCateKey ｶﾃｺﾞﾘｰCD
 */
function asFocusErrorColumn($target, vMasterKey, vCateKey) {
    let xTabKey;
    switch (vMasterKey) {
        case MASTER_KEY_CODE_SHOHIN:
            xTabKey = "shohin";
            break;
        case MASTER_KEY_CODE_ITF:
            xTabKey = "itf";
            break;
        case MASTER_KEY_CODE_UCHIWAKE:
            xTabKey = "uchiwake";
            break;
        case MASTER_KEY_CODE_IMAGE:
            xTabKey = "image";
            break;
        default:
            break;
    }
    //・タブ切替
    asSwitch_loadData_tab(xTabKey);
    //・項目の強制表示
    asShowErrorColumn($target, vMasterKey, vCateKey);
    // 要素が画面中央に来るようにスクロール
    $target.closest("tr")[0].scrollIntoView({block: "center"});
    aspit.setFocus($target);
}

/**
 * エラー項目の強制表示
 *
 * @param {object} $target 表示対象の要素
 * @param {string} vMasterKey ﾏｽﾀ識別CD
 * @param {string} vCateKey ｶﾃｺﾞﾘｰCD
 */
function asShowErrorColumn($target, vMasterKey, vCateKey) {
    const xCategory = vMasterKey + "_" + vCateKey;
    //・対象のヘッダと項目を表示、開いた状態にする、表示項目なしメッセージを削除
    if ($target.filter(":hidden")) {
        $(".category-group-header.category-group-" + xCategory).removeClass("display-none");
        $("#categoryToggleIcon_" + xCategory + "_on").removeClass("display-none");
        $("#categoryToggleIcon_" + xCategory + "_off").addClass("display-none");
        $target.closest("tr").removeClass("filter-column-off").removeClass("display-none");
        $target.closest("table").prev("div.all-hide-message").remove();
    }
}

//endregion

//region loadData用の関数

/**
 * 商品情報表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    asHideCommandList();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadData"
        , url: URL_LOAD_DATA
        , data: vData
        , success: as_loadData_success
        , error: () => { //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => aspit.closeLoadingWait() // 共通後処理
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
            //初期化
            asInitialize_loadData_success();
            // 要素が存在する場合アラートを表示
            if ($("#shouldShowPbCompleteAlertFlg").length > 0) {
                setTimeout(function () {
                    alert("登録は完了しましたが、このままでは公開されません。\n「商品情報承認一覧」で承認作業が必要です。");
                }, 100);
            }
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            asInitialize_loadData_error();
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            asInitialize_loadData_error();
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            asInitialize_loadData_error();
            break;
    }
}

/**
 * loadData成功時の初期化処理
 */
function asInitialize_loadData_success() {
    //・コマンドリストの初期化
    asInitialize_commandList();
    //・ステップ領域の初期化
    asInitialize_stepContainer();
    //・タブの指定：商品情報
    asSwitch_loadData_tab("pits");
    //・カテゴリ折り畳みの初期化
    asInitialize_categoryGroup();
    //・カレンダーオブジェクトの初期化
    asInitialize_calender();
    //・キー項目の初期化
    asInitialize_commonColumns();
    //・項目レイヤの生成
    asInitialize_descriptionLayers();
    //・自動変換処理
    asInitialize_autoFormat();
    //・G01 外観情報の登録/削除ボタンの非表示
    $("#actionEnableImage_fdbPits_3_G01").addClass("display-none");
    $("#actionDisableImage_fdbPits_3_G01").addClass("display-none");
    $("#actionEnableImage_3_G01").addClass("display-none");
    $("#actionDisableImage_3_G01").addClass("display-none");
}

/**
 * loadData失敗時の初期化処理
 */
function asInitialize_loadData_error() {
    //・ステップ領域を非表示
    $("#stepContainer").addClass("display-none");
}

/**
 * コマンドリストの初期化処理
 */
function asInitialize_commandList() {
    const xMode = $(requestForm.mode).val();
    const xIsMaker = $(requestForm.isMaker).val();
    const xEnableApprove = $(requestForm.enableApprove).val();
    const xIsPBModule = ("" + $(requestForm.moduleKubun).val()) === "2";
    const xIsShowRecipe = $(inputForm.shokuzaiCodeAsRecipe).val() > "";
    const xCurrentStep = $(inputForm.currentStep).val();

    //コマンドボタンの表示制御
    switch ($(inputForm.viewType).val()) {
        case VIEW_TYPE_REFER: //参照画面
            $("#commandOpenWindowTmf210").removeClass("display-none");
            $("#commandOpenWindowTmf430").removeClass("display-none");
            if (xIsShowRecipe) {
                $("#commandOpenWindowTmf310").removeClass("display-none");
            }
            $("#commandLoadHistoryLayer").removeClass("display-none");
            $("#commandLoadOutputLayer").removeClass("display-none");
            if (!xIsPBModule) {
                $("#commandLoadPublish").removeClass("display-none");
            }
            if (xMode === MODE_NORMAL) {
                $("#commandLoadDataCopy").removeClass("display-none");
                $("#commandUpdateConfirm").removeClass("display-none");
                $("#commandDelete").removeClass("display-none");
            }
            return;
        case VIEW_TYPE_INPUT: //入力画面
            $("#commandLoadDataNext, #commandUpdateTemp").removeClass("display-none");
            return;
        case VIEW_TYPE_CONFIRM: //確認画面
            if (xMode === MODE_SHONIN) {
                if (xEnableApprove) {
                    $("#commandUpdateShonin, #commandLoadRejectLayer").removeClass("display-none");
                }
            } else {
                $("#commandLoadDataBack").removeClass("display-none");
                if (xIsMaker && !xIsPBModule) {
                    $("#commandLoadDataNext").removeClass("display-none");
                } else {
                    $("#commandUpdate").removeClass("display-none");
                }
            }
            return;
        case VIEW_TYPE_PUBLISH: //公開設定画面
            if (!xCurrentStep) {
                $("#commandUpdatePublish").removeClass("display-none");
            } else {
                $("#commandUpdate, #commandLoadDataBack").removeClass("display-none");
            }
            return;
    }
}

/**
 * ステップ領域の初期化処理
 */
function asInitialize_stepContainer() {
    const $stepContainer = $("#stepContainer");
    const $step1 = $("#step1");
    const $step2 = $("#step2");
    const $step3 = $("#step3");
    const $step4 = $("#step4");
    const xIsMaker = $(requestForm.isMaker).val();
    const xIsPBModule = ("" + $(requestForm.moduleKubun).val()) === "2";
    const xExistShoninUseFlg = $(requestForm.existShoninUseFlg).val();
    const xIsUpdate = $(inputForm.isUpdate).val();
    const xViewType = $(inputForm.viewType).val();
    const xCurrentStep = $(inputForm.currentStep).val();

    /**
     * ステップの非表示
     * @param {object} $step 非表示にする要素
     * @private
     */
    const _hideStep = ($step) => {
        $step.addClass("display-none");
        $step.prev("div").addClass("display-none");
    };

    //・ステップの指定が無い場合表示なし
    if (!xCurrentStep) {
        $stepContainer.addClass("display-none");
        return;
    }

    //・ステップ領域を表示
    $stepContainer.removeClass("display-none");

    //・ステップを強調
    $stepContainer.find(".setting-step").removeClass("setting-step-current");
    $("#step" + xCurrentStep).addClass("setting-step-current");

    //・ステップの文言変更（１回目のみ）
    if (xCurrentStep - 0 === 1) {
        switch (xViewType) {
            case VIEW_TYPE_INPUT: //入力画面
                const str = xIsUpdate ? "更新" : "登録";
                $step1.text("（１）商品情報の入力");
                $step2.text("（２）入力内容の確認");
                if (xIsMaker && !xIsPBModule) {
                    $step3.text("（３）公開設定");
                    $step4.text("（４）" + str + "完了");
                } else if (xIsMaker && xIsPBModule && xExistShoninUseFlg) {
                    // 更新起動の場合も社内登録完了
                    $step3.text("（３）社内登録完了");
                    _hideStep($step4);
                } else {
                    $step3.text("（３）" + str + "完了");
                    _hideStep($step4);
                }
                break;
            case VIEW_TYPE_CONFIRM: //承認画面
                $step1.text("（１）商品情報の確認");
                $step2.text("（２）完了");
                _hideStep($step3);
                _hideStep($step4);
                break;
        }
    }
}

/**
 * カテゴリの折り畳み初期化処理。
 */
function asInitialize_categoryGroup() {
    //・先に表示項目絞り込みによる表示制御
    asControl_filterColumns();
    //・カテゴリ開閉による表示制御
    af_categoryUniqueKeys($("#criteriaTabTable_pits")).forEach((xKey) => {
        if (!xKey.indexOf("fdbPits_" + MASTER_KEY_CODE_IMAGE)) {
            if (xKey === "fdbPits_" + MASTER_KEY_CODE_IMAGE + "_G01") {
                asToggle_categoryGroup(xKey, true);
            } else {
                asToggle_categoryGroup(xKey, false);
            }
        } else {
            asToggle_categoryGroup(xKey, true);
        }
    });
    af_categoryUniqueKeys($("#criteriaTabTable_shohin")).forEach((xKey) => {
        asToggle_categoryGroup(xKey, true);
    });
    af_categoryUniqueKeys($("#criteriaTabTable_itf")).forEach((xKey) => {
        asToggle_categoryGroup(xKey, true);
    });
    af_categoryUniqueKeys($("#criteriaTabTable_uchiwake")).forEach((xKey) => {
        asToggle_categoryGroup(xKey, true);
    });
    af_categoryUniqueKeys($("#criteriaTabTable_image")).forEach((xKey) => {
        if (xKey === MASTER_KEY_CODE_IMAGE + "_G01") {
            asToggle_categoryGroup(xKey, true);
        } else {
            asToggle_categoryGroup(xKey, false);
        }
    });
}

/**
 * カレンダーオブジェクトの初期化処理
 */
function asInitialize_calender() {
    //カレンダーオブジェクト用意
    dateObjList = [];
    const $years = $(".nengappi-year"); //代表して年を取得
    if (!$years.length) {
        return;
    }
    $years.each((index, elem) => {
        const $elem = $(elem);
        const xIdPrefix = $elem.siblings(".aspit-nengappi").attr("name");
        //カレンダーを使用不可に
        if ($elem.prop("disabled")) {
            $("#img_" + xIdPrefix + "_calender").toggleClass("display-none");
            $("#img_" + xIdPrefix + "_calender_off").toggleClass("display-none");
        }
        const xChoiceCallback = function (vFieldPrefix, vDate) {
            //・PITS標準項目タブ内にも反映させるため、年月日それぞれイベント発火。
            $("#" + vFieldPrefix + "_Y").change();
            $("#" + vFieldPrefix + "_M").change();
            $("#" + vFieldPrefix + "_D").change();
        };
        const xDateObj = aspit.getDateObj(xIdPrefix, $elem.data("name"), null, null, null, null, null, null, xChoiceCallback);
        xDateObj.setWeekName();
        dateObjList.push(xDateObj);
    });
}

/**
 * キー項目の初期化処理。
 */
function asInitialize_commonColumns() {
    let xValue;
    let xText;

    //・入力画面のみ
    if ($(inputForm.viewType).val() !== VIEW_TYPE_INPUT) {
        return;
    }

    //メーカーコード区分
    xValue = $("#" + af_getIdOfFdbInput("0_0_1")).val();
    xText = $("#" + af_getIdOfFdbSpan("0_0_1")).text();
    as_setFdbInput("1_0_2", xValue, xText);
    as_setFdbInput("2_0_1", xValue, xText);
    as_setFdbInput("3_0_1", xValue, xText);

    //メーカーコード
    xValue = $("#" + af_getIdOfFdbInput("0_0_2")).val();
    xText = $("#" + af_getIdOfFdbSpan("0_0_2")).text();
    as_setFdbInput("1_0_3", xValue, xText);
    as_setFdbInput("2_0_2", xValue, xText);
    as_setFdbInput("3_0_2", xValue, xText);

    //メーカープライベートコード
    xValue = $("#" + af_getIdOfFdbInput("0_0_3")).val();
    xText = $("#" + af_getIdOfFdbSpan("0_0_3")).text();
    as_setFdbInput("1_0_4", xValue, xText);
    as_setFdbInput("2_0_3", xValue, xText);
    as_setFdbInput("3_0_3", xValue, xText);

    //共通商品コード
    xValue = $("#" + af_getIdOfFdbInput("0_0_4")).val();
    xText = $("#" + af_getIdOfFdbSpan("0_0_4")).text();
    as_setFdbInput("1_0_5", xValue, xText);
    as_setFdbInput("2_0_4", xValue, xText);
    as_setFdbInput("3_0_4", xValue, xText);

    //販売対象国コード
    $("#" + af_getIdOfFdbInput("0_1_61")).change();
    //原産国コード
    if ($("#" + af_getIdOfFdbInput("0_3_314")).val() === "") {
        $("#" + af_getIdOfFdbInput("0_3_313")).change();
    }
    //消費税区分
    $("#" + af_getIdOfFdbInput("0_11_90")).change();
}

/**
 * 項目説明レイヤの生成処理
 *
 * ・項目ごとに項目説明レイヤを作成しておく
 */
function asInitialize_descriptionLayers() {
    //生成済み項目レイヤ削除
    $(".layer-description-category-cloned").remove();

    $(".category-group-column .description").each(($base => {
        return (index, elem) => {
            const xNewId = "description_category_" + index;
            let $clone;
            let xTitle;
            let xText;

            //・IDを書き換え
            $(elem).find(".id").val(xNewId);
            //・レイヤを複製
            $clone = $base.clone();
            //・複製したレイヤのIDを書き換え、クラス追加
            $clone.attr("id", xNewId);
            $clone.addClass("layer-description-category-cloned");
            //・タイトルと説明内容を設定
            xTitle = $(elem).find(".title").val();
            xText = $(elem).find(".text").val();
            $clone.find(".title-main").find("span").html(xTitle);
            $clone.find(".description-text").html(xText);
            //・HTML追加
            $base.after($clone);
        };
    })($("#description_category")));
}

/**
 * 自動変換処理
 *
 * ・以下クラスを持つ項目を自動変換する
 * ・auto-format-private-code
 * ・auto-format-kana
 */
function asInitialize_autoFormat() {
    $(".auto-format-private-code").each((index, elem) => {
        //自動変換
        const xValue = af_getPrivateCodeWithAutoFormat(elem.value);
        elem.value = xValue;
        //非活性項目の場合ラベルにも設定する
        if ($(elem).prop("type") === "hidden") {
            $(elem).prev("span").text(xValue);
        }
    });
    $(".auto-format-kana").each((index, elem) => {
        //自動変換
        const xValue = af_getKanaWithAutoFormat(elem.value);
        elem.value = xValue;
        //非活性項目の場合ラベルにも設定する
        if ($(elem).prop("type") === "hidden") {
            $(elem).prev("span").text(xValue);
        }
    });
}

/**
 * プライベートコード系の自動変換処理
 *
 * 以下の変換を行う
 * ・a-z→A-Z
 */
function af_getPrivateCodeWithAutoFormat(vValue) {
    return vValue.replace(/[a-z]/g, (match) => match.toUpperCase());
}

/**
 * カナ系の自動変換処理
 *
 * 以下の変換を行う
 * ・a-z → A-Z
 * ・ｧｨｩｪｫｯｬｭｮ → ｱｲｳｴｵﾂﾔﾕﾖ
 */
function af_getKanaWithAutoFormat(vValue) {
    const xMap = {"ｧ": "ｱ", "ｨ": "ｲ", "ｩ": "ｳ", "ｪ": "ｴ", "ｫ": "ｵ", "ｯ": "ﾂ", "ｬ": "ﾔ", "ｭ": "ﾕ", "ｮ": "ﾖ"};
    return vValue.replace(/[ｧｨｩｪｫｯｬｭｮa-z]/g, (match) => {
        return xMap[match] || match.toUpperCase();
    });
}

//endregion

//region ワーク更新処理用の関数

/**
 * ワーク更新実行処理。
 *
 * ・ITFコード追加時、内訳商品のプライベートコード追加時、画像情報追加時に呼ばれる。
 *
 * @param {Object} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @return {Promise}
 */
function dfd_updateWorkRecord(vData) {
    const dfd = new $.Deferred();

    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    asHideCommandList();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "dfd_updateWorkRecord"
        , url: URL_UPDATE_WORK_RECORD
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {Object} itfCodeList
             * @property {Object} uchiwakeCodeList
             */
            if (json.resultCode === CODE_SUCCESSFUL) {
                dfd.resolve(json);
            } else {
                asShowMainMessage(json.resultMessage);
                dfd.reject();
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: () => { //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            dfd.reject();
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
        , complete: () => {
            //コマンドリストの初期化
            asInitialize_commandList();
        }
    });

    return dfd.promise();
}

/**
 * 一括ワーク更新実行処理。
 *
 * @param {Object} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateWorkRecords(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    asHideCommandList();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateWorkRecords"
        , url: URL_UPDATE_WORK_RECORDS
        , data: vData
        , success: json => { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //・待ち合わせ（初回は5秒）
                setTimeout(() => {
                    as_waitValidate(json);
                }, 5000);
            } else {
                asShowMainMessage(json.resultMessage);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: () => { //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 入力チェックの待ち合わせ処理。
 *
 * @param {Object} jsonOfWaiting
 * @typedef {Object} jsonOfWaiting
 * @property {string} batchId
 */
function as_waitValidate(jsonOfWaiting) {
    //待ち合わせ
    const xMergeData = [
        {"name": "batchId", "value": jsonOfWaiting.batchId},
        {"name": "createDateTime", "value": $(inputForm.createDateTime).val()},
    ];
    const xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitValidate"
        , url: URL_WAIT_VALIDATE
        , data: xData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {numeric} status
             * @property {numeric} errorKubun
             * @property {Object} errorList
             */
            const xStatus = json.status - 0;
            const xErrorKubun = json.errorKubun - 0;
            if (xStatus < 100) {
                setTimeout(() => {
                    as_waitValidate(jsonOfWaiting);
                }, 1000);
            } else if (xStatus === 100) {
                //・エラーまたは警告有りの場合、ポップアップ表示
                if (xErrorKubun === 0 || xErrorKubun === 1) {
                    as_openWindowFmf022();
                }
                //・エラー有りの場合、画面遷移しない
                if (xErrorKubun === 0) {
                    //エラー項目の制御
                    asControlErrorColumn(json.errorList);
                    //コマンドリストの初期化
                    asInitialize_commandList();
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                } else {
                    //確認画面を表示
                    const xMergeData = [
                        {"name": "command", "value": "next"},
                    ];
                    as_loadData(aspit.getFormData(inputForm, xMergeData, null));
                }
            } else {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                //コマンドリストの初期化
                asInitialize_commandList();
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: () => { //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 公開設定ワーク登録実行処理。
 *
 * @param {Object} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateWorkPublish(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    asHideCommandList();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateWorkPublish"
        , url: URL_UPDATE_WORK_PUBLISH
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} createDateTime
             */
            if (json.resultCode === CODE_SUCCESSFUL) {
                const xMergeData = [
                    {"name": "command", "value": "retry"},
                ];
                //FDB情報表示
                as_loadData(aspit.getFormData(inputForm, xMergeData, null));
            } else {
                asShowMainMessage(json.resultMessage);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: () => { //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region ワーク削除処理用の関数

/**
 * ワーク削除実行処理。
 *
 * ・ITFコード削除時、内訳商品のプライベートコード削除時、画像情報削除時に呼ばれる。
 *
 * @param {Object} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @return {Promise}
 */
function dfd_deleteWorkRecord(vData) {
    const dfd = new $.Deferred();

    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    asHideCommandList();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "dfd_deleteWorkRecord"
        , url: URL_DELETE_WORK_RECORD
        , data: vData
        , success: json => { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //コマンドリストの初期化
                asInitialize_commandList();
                dfd.resolve(json);
            } else {
                asShowMainMessage(json.resultMessage);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
                dfd.reject();
            }
        }
        , error: () => { //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            dfd.reject();
        }
    });

    return dfd.promise();
}

//endregion

//region 一時保存読込データ削除用の関数

/**
 * 一時保存データ読込：削除ボタン押下時処理。
 *
 * @param {object} vObj 押下されたボタンのオブジェクト
 */
function asOnClick_deleteTemp(vObj) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    const $obj = $(vObj).closest("tr").find(".fdb-temporary-param");
    //・却下チェック
    if ($(inputForm.latestApprovedRequestId).val() === ($obj.data("approvedRequestId") + "")) {
        if (!confirm("申請中の承認依頼を削除すると入力再開ができなくなります。\nよろしいですか？")) {
            return;
        }
    } else {
        //・削除確認
        if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
            return;
        }
    }

    const xMergeData = [
        {"name": "tempLoad_loadType", "value": $obj.data("loadType")}, //サーバ側で取得先制御用 TMP or WM
        {"name": "createDateTime_TMP", "value": $obj.data("createDateTime")},
        {"name": "aspitId", "value": $obj.data("aspitId")},
        {"name": "approvedRequestId", "value": !!$obj.data("approvedRequestId") ? $obj.data("approvedRequestId") : "0"},
        {"name": "gyoshaCode", "value": $obj.data("gyoshaCode")},
        {"name": "kigyoCode", "value": $obj.data("kigyoCode")},
        {"name": "makerCode", "value": $obj.data("makerCode")},
        {"name": "makerPrivateCode", "value": $obj.data("makerPrivateCode")},
        {"name": "commonShohinCode", "value": $obj.data("commonShohinCode")},
    ];
    //一時保存削除
    as_deleteTempRecord(aspit.getFormData(inputForm, xMergeData, null));
}

/**
 * 一時保存データ削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteTempRecord(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタン・FDB情報を非表示
    asHideCommandList();
    $("#resultContainer").hide();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteTempRecord"
        , url: URL_DELETE_TEMP_RECORD
        , data: vData
        , success: json => { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //再表示
                const xMergeData = [
                    {"name": "command", "value": "delete"}
                ];
                as_loadData(aspit.getFormData(inputForm, xMergeData, null));
            } else {
                asShowMainMessage(json.resultMessage);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: () => { //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region マスタ登録処理用の関数

/**
 * 登録ボタン押下時処理。
 */
function asOnClick_updateRecord() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //・ITFコード選択レイヤを表示する場合、処理中断
    if (afShow_itfChoiceLayer()) {
        return;
    }

    if (!confirm(getAspitMessage(CODE_CONFIRM_INSERT))) {
        return;
    }

    isModified_inputForm = false;

    //更新実行
    as_updateRecord(aspit.getFormData(inputForm, null, null));
}

/**
 * 登録実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateRecord(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    asHideCommandList();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateRecord"
        , url: URL_UPDATE_RECORD
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {Object} primaryKeys
             * @property {string} approvedRequestId
             */
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    //・次回の取得データを登録したキーにする
                    $(inputForm.gyoshaCode).val(json.primaryKeys["gyoshaCode"]);
                    $(inputForm.makerCode).val(json.primaryKeys["makerCode"]);
                    $(inputForm.makerPrivateCode).val(json.primaryKeys["makerPrivateCode"]);
                    $(inputForm.commonShohinCode).val(json.primaryKeys["commonShohinCode"]);
                    $(inputForm.approvedRequestId).val(json.approvedRequestId);
                    $(inputForm.latestApprovedRequestId).val(json.approvedRequestId);

                    //・登録完了したので作成日時を初期化
                    $(inputForm.createDateTime).val("");

                    //・承認依頼しない場合、更新判定を更新
                    if (json.approvedRequestId - 0 === 0) {
                        $(inputForm.isUpdate).val("1");
                    }

                    const xMergeData = [
                        {"name": "command", "value": "complete"},
                    ];
                    as_loadData(aspit.getFormData(inputForm, xMergeData, null));
                    break;
                case CODE_COMMAND_ERROR:
                    asShowMainMessage(json.resultMessage);
                    //コマンドリストの初期化
                    asInitialize_commandList();
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    break;
                default:
                    asShowMainMessage(json.resultMessage);
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    break;
            }
        }
        , error: () => {　//Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region 確認処理用の関数

/**
 * 確認ボタン押下時処理。
 */
function asOnClick_updateConfirm() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    isModified_inputForm = false;

    //更新実行
    as_updateConfirm(aspit.getFormData(inputForm, null, null));
}

/**
 * 確認実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateConfirm(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    asHideCommandList();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateConfirm"
        , url: URL_UPDATE_CONFIRM
        , data: vData
        , success: json => { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                const xMergeData = [
                    {"name": "command", "value": "confirm"}
                ];
                as_loadData(aspit.getFormData(inputForm, xMergeData, null));
            } else {
                asShowMainMessage(json.resultMessage);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: () => {　//Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region 削除処理用の関数
/**
 * 削除ボタン押下時処理。
 */
function asOnClick_deleteRecord() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }

    isModified_inputForm = false;

    //更新実行
    as_deleteRecords(aspit.getFormData(inputForm, null, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteRecords(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタン・FDB情報を非表示
    asHideCommandList();
    $("#resultContainer").hide();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteRecords"
        , url: URL_DELETE_RECORDS
        , data: vData
        , success: json => { // 正常系処理
            //・メッセージを表示して終了
            asShowMainMessage(json.resultMessage);
        }
        , error: () => { //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => aspit.closeLoadingWait() // 共通後処理
    });
}

//endregion

//region 一時保存処理用の関数

/**
 * 一時保存ボタン押下時処理。
 */
function asOnClick_updateTemporary() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm("一時保存してよろしいですか？")) {
        return;
    }

    //・FDB情報入力チェック
    dfd_validateFdbInput().then(() => {
        isModified_inputForm = false;

        //更新実行
        as_updateTemporary(aspit.getFormData(inputForm, null, null));
    });
}

/**
 * 一時保存実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateTemporary(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    asHideCommandList();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateTemporary"
        , url: URL_UPDATE_TEMPORARY
        , data: vData
        , success: json => { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //・登録完了したので作成日時を初期化
                $(inputForm.createDateTime).val("");

                const xMergeData = [
                    {"name": "command", "value": "temporary"},
                    {"name": "tempLoad_loadType", "value": "temp"}, //一時保存データ読込と同じパラメータを渡す。
                    {"name": "createDateTime_TMP", "value": json.createDateTime},
                    {"name": "gyoshaCode", "value": json.primaryKeys["gyoshaCode"]},
                    {"name": "kigyoCode", "value": json.primaryKeys["kigyoCode"]},
                    {"name": "makerCode", "value": json.primaryKeys["makerCode"]},
                    {"name": "makerPrivateCode", "value": json.primaryKeys["makerPrivateCode"]},
                    {"name": "commonShohinCode", "value": json.primaryKeys["commonShohinCode"]},
                ];
                //FDB情報表示
                as_loadData(aspit.getFormData(inputForm, xMergeData, null));
            } else {
                asShowMainMessage(json.resultMessage);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: () => { //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region 公開設定更新処理用の関数

/**
 * 公開設定：登録ボタン押下時処理。
 */
function asOnClick_updatePublish() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    isModified_inputForm = false;

    //更新実行
    as_updatePublish(aspit.getFormData(inputForm, null, null));
}

/**
 * 公開設定の更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updatePublish(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updatePublish"
        , url: URL_UPDATE_PUBLISH
        , data: vData
        , success: json => { // 正常系処理
            //・メッセージを表示して終了
            asShowMainMessage(json.resultMessage);
        }
        , error: () => { //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => aspit.closeLoadingWait() // 共通後処理
    });
}

//endregion

//region 承認処理用の関数

/**
 * 承認ボタン押下時処理。
 */
function asOnClick_updateShonin() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力チェック
    if (!afValidate_updateShonin()) {
        return;
    }

    if (!confirm("承認してよろしいですか？")) {
        return;
    }

    isModified_inputForm = false;

    //更新実行
    as_updateShonin(aspit.getFormData(inputForm, null, null));
}

/**
 * 承認処理：入力値を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateShonin() {
    //・承認ルート
    const $obj = $("#shoninRouteCode");
    //必須チェック
    if ($obj.is("select")) {
        if (!aspit.validateSelected($obj, "承認ルート", [""])) {
            return false;
        }
    } else if ($obj.val() === "") {
        alert("承認ルートの登録が必要です。");
        return false;
    }

    //OK
    return true;
}

/**
 * 承認実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateShonin(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    asHideCommandList();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateShonin"
        , url: URL_UPDATE_SHONIN
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {boolean} isLastApprove
             * @property {boolean} isKigyoShohin
             */
            if (json.resultCode === CODE_SUCCESSFUL) {
                //・最終承認時
                if (json.isLastApprove) {
                    //・承認依頼IDをクリア
                    $(inputForm.approvedRequestId).val("0");
                    $(inputForm.latestApprovedRequestId).val("0");
                    //・更新判定を更新
                    $(inputForm.isUpdate).val("1");
                    //・企業商品に登録する場合、業者CDを企業CDに設定
                    if (json.isKigyoShohin) {
                        $(inputForm.kigyoCode).val($(inputForm.gyoshaCode).val());
                        $(inputForm.gyoshaCode).val("0");
                    }
                }

                const xMergeData = [
                    {"name": "command", "value": "shonin"}
                ];
                as_loadData(aspit.getFormData(inputForm, xMergeData, null));
            } else {
                asShowMainMessage(json.resultMessage);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: () => { //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region 表入力レイヤ用の関数

/**
 * 表入力ボタン押下時処理。
 *
 * @param {object} vObj 押下されたボタンのオブジェクト
 */
function asOnClick_loadTableLayer(vObj) {
    const $obj = $(vObj);

    /**
     * 入力値の取得
     * @param {string} vKey 'numberKey'
     * @return {string} 入力値
     * @private
     */
    const _getInputData = (vKey) => {
        return aspit.convertByRule($("#" + af_getIdOfFdbInput(vKey)).val());
    };

    const xMergeData = [
        {"name": "title", "value": $obj.data("title")},
        {"name": "key1", "value": $obj.data("key1")},
        {"name": "key2", "value": $obj.data("key2")},
        {"name": "key3", "value": $obj.data("key3")},
        {"name": "name1", "value": $obj.data("name1")},
        {"name": "name2", "value": $obj.data("name2")},
        {"name": "name3", "value": $obj.data("name3")},
        {"name": "value1", "value": _getInputData($obj.data("key1"))},
        {"name": "value2", "value": _getInputData($obj.data("key2"))},
        {"name": "value3", "value": _getInputData($obj.data("key3"))},
        {"name": "isSum", "value": +$obj.data("isSum")},
    ];
    //レイヤ表示
    as_loadLayerTable(aspit.getFormData(null, xMergeData, null));
}

/**
 * 表入力レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerTable(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerTable"
        , url: URL_LOAD_LAYER_TABLE
        , data: vData
        , success: () => {
            if ($("#resultCode_loadTableLayer").val() - 0 !== CODE_SUCCESSFUL) {
                //メッセージを表示
                $("#messageContainer_loadTableLayer").removeClass("display-none");
            }
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
        }
        , error: () => { //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => aspit.closeLoadingWait() // 共通後処理
    });
}

/**
 * 表入力レイヤ：入力値反映ボタン押下時処理。
 *
 */
function asOnClick_inputFromTableLayer() {
    const xLayerLevel = 1; //表入力レイヤ表示時と合わせる
    const xNumberKey1 = $("#tableLayerTheadName1").val();
    const xNumberKey2 = $("#tableLayerTheadName2").val();
    const xNumberKey3 = $("#tableLayerTheadName3").val();
    const xDelimiter = $("#tableLayerDelimiter").val();

    /**
     * 親画面の項目連番に入力値を反映
     * @param {string} xNumberKey 項目連番キー
     * @private
     */
    const _setFdbInput = ((vDelimiter) => {
        return (vNumberKey) => {
            if (vNumberKey > "") {
                //・列ごとに入力値を取得、「$」で結合
                const xValue = $("#detailTable_loadTableLayer").find(".table-layer-tbody-" + vNumberKey).find("input, select").map(function () {
                    return aspit.convertByRule(this.value);
                }).get().join(vDelimiter);
                //・入力値反映
                $("#" + af_getIdOfFdbInput(vNumberKey)).val(xValue);
            }
        };
    })(xDelimiter);

    //・未入力の行を削除
    $("#detailTable_loadTableLayer tbody tr").each((index, elem) => {
        const $tr = $(elem);
        const xValue1 = $tr.find(".table-layer-tbody-" + xNumberKey1).find("input, select").val();
        const xValue2 = $tr.find(".table-layer-tbody-" + xNumberKey2).find("input, select").val();
        const xValue3 = $tr.find(".table-layer-tbody-" + xNumberKey3).find("input, select").val();
        if (xValue1 === "" && xValue2 === "" && xValue3 === "") {
            //削除
            $tr.remove();
        }
    });

    //・各列を親画面に反映
    _setFdbInput(xNumberKey1);
    _setFdbInput(xNumberKey2);
    _setFdbInput(xNumberKey3);

    //レイヤを閉じる
    aspit.closeLayer(xLayerLevel);
}

/**
 * 表入力レイヤ：行追加ボタン押下時処理。
 */
function asOnClick_addRowInTableLayer() {
    const $clone = $("#templateTable_loadTableLayer tr").clone();
    const xNumberKey1 = $("#tableLayerTheadName1").val();
    const xNumberKey2 = $("#tableLayerTheadName2").val();
    const xNumberKey3 = $("#tableLayerTheadName3").val();
    const $maxKey = $("#tableLayerTbodyMaxKey");
    const xNextKey = +$maxKey.val() + 1;

    /**
     * idとnameを更新
     * @param {string} xNumberKey 項目連番キー
     * @private
     */
    const _setIdName = (xNumberKey) => {
        if (xNumberKey > "") {
            const $input = $clone.find(".table-layer-tbody-" + xNumberKey).find("input, select");
            //id="tableInput_{項目連番}_tempKey" を置換する
            const xNewKey = $input.attr("id").replace(/tempKey$/, xNextKey);
            $input.attr("id", xNewKey);
            $input.attr("name", xNewKey);
        }
    };

    //idとnameを更新
    _setIdName(xNumberKey1);
    _setIdName(xNumberKey2);
    _setIdName(xNumberKey3);

    //テーブルに追加
    $("#detailTable_loadTableLayer").find("tbody").append($clone);

    //番号の更新
    as_updateKeyInTableLayer();

    //hiddenを更新
    $maxKey.val(xNextKey);
}

/**
 * 表入力レイヤ：削除ボタン押下時処理。
 *
 * @param {object} vObj 押下されたボタンのオブジェクト
 */
function asOnClick_deleteRowInTableLayer(vObj) {
    const xNumberKey1 = $("#tableLayerTheadName1").val();
    const xNumberKey2 = $("#tableLayerTheadName2").val();
    const xNumberKey3 = $("#tableLayerTheadName3").val();

    /**
     * inputを初期化
     * @param {string} xNumberKey 項目連番キー
     * @private
     */
    const _setEmpty = (xNumberKey) => {
        if (xNumberKey > "") {
            const $input = $(vObj).closest("tr").find(".table-layer-tbody-" + xNumberKey).find("input, select");
            $input.val("");
        }
    };

    //表示行数により処理分岐
    if ($("#detailTable_loadTableLayer tbody tr").length > 1) {
        //削除
        $(vObj).closest("tr").remove();

        //番号の更新
        as_updateKeyInTableLayer();
    } else {
        //初期化（空欄をセット）
        _setEmpty(xNumberKey1);
        _setEmpty(xNumberKey2);
        _setEmpty(xNumberKey3);
    }
}

/**
 * 表入力レイヤ：末尾カラム変更時処理。
 */
function asOnChange_lastNameInTableLayer() {
    if (!$("#sumTable_loadTableLayer").length) {
        //合計欄は表示しないので処理中断
        return;
    }
    //・末尾カラムの入力値を取得
    const xValues = $("#detailTable_loadTableLayer tbody tr td:nth-last-child(2)").find("input").map(function () {
        return aspit.zenkakuToHankaku(aspit.convertByRule(this.value));
    }).get();
    //・数値のみ抽出
    const xValue = xValues.filter(function (v) {
        return aspit.isValidNumeric(v);
    });
    //・合計を設定
    $("#sumText_loadTableLayer").text(xValue.reduce((n, m) => (+n) + (+m), 0));
}

/**
 * 表入力レイヤ：番号の更新処理
 */
function as_updateKeyInTableLayer() {
    const $tdKeyList = $("#detailTable_loadTableLayer tbody tr td:nth-child(1)");
    $tdKeyList.each((index, elem) => {
        $(elem).text(index + 1);
    });
}

//endregion

//region 画像登録レイヤ用の関数

/**
 * loadImageLayerボタン押下時処理。
 *
 * @param {object} vObj 押下されたボタンのオブジェクト
 */
function asOnClick_loadImageLayer(vObj) {
    asHideMainMessage();

    const xMergeData = [
        {"name": "createDateTime", "value": $(inputForm.createDateTime).val()},
        {"name": "numberKey", "value": $(vObj).data("numberKey")},
        {"name": "imageKubun", "value": $(vObj).data("imageKubun")},
        {"name": "fileCode", "value": $(vObj).data("fileCode")},
    ];
    //レイヤ表示
    as_loadImageLayer(aspit.getFormData(null, xMergeData, null));
}

/**
 * 画像登録レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadImageLayer(vData) {
    const xLayerLevel = 1;

    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadImageLayer"
        , url: URL_LOAD_LAYER_IMAGE
        , data: vData
        , success: () => {
            if ($("#shokuzaiFileUpload_resultCode").val() - 0 === CODE_SUCCESSFUL) {
                //レイヤ初期処理
                asInitialize_loadImageLayer();
            } else {
                //メッセージを表示
                $("#shokuzaiFileUpload_messageContainer").removeClass("display-none");
            }
            //・レイヤを表示
            aspit.openLayer(xLayerLevel);
        }
        , error: () => { //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => aspit.closeLoadingWait() //処理待ち画像非表示化
    });
}

/**
 * 画像登録レイヤ初期化処理。
 *
 * ・ShokuzaiFileUpload.js をほぼコピー。（単一画像用に改修）
 * ・そのため、 load_image_layer.ctp の内容も ShokuzaiFileUpload/load_layer.ctp に合わせている。
 * ・upload時の処理を独自実装するため個別対応
 */
function asInitialize_loadImageLayer() {
    const xLayerLevel = 1;

    const $fileImage = $("#shokuzaiFileUpload_fileImage");
    const $fileName = $("#shokuzaiFileUpload_fileName");
    const $fileSelect = $("#shokuzaiFileUpload_fileSelect");
    const $fileCancel = $("#shokuzaiFileUpload_fileCancel");
    const $file = $("#shokuzaiFileUpload_file");
    const xExtensionList = $file.attr("accept").replace(/\./g, "").split(",");
    const LIMIT_SIZE_MB = $("#LIMIT_SIZE_MB").val();

    const xNumberKey = $("#shokuzaiFileUpload_numberKey").val();

    let xSelectedFile = null;
    let xModifyFlag = false;

    /**
     * ファイル選択処理。
     *
     * @param {File} vFile ファイル情報
     * @private
     */
    const _selectFile = function (vFile) {
        const xTemp = vFile.name.split(".");
        let xExtension = (xTemp.length === 1 || (xTemp[0] === "" && xTemp.length === 2)) ? "" : xTemp.pop().toLowerCase();
        //※FDBの仕様によりJPEGは添付可能な拡張子でないがアップロードは許可し、DBには'jpg'で登録する。
        if (xExtension === "jpeg") {
            xExtension = "jpg";
        }
        if (!xExtension || $.inArray(xExtension, xExtensionList) < 0) {
            $fileName.html(aspit.lfToBr("登録できないファイル種類です。\n登録可能なファイルの拡張子は、" + xExtensionList.join("、") + "となります。"));
            return false;
        }
        const xLimitSize = LIMIT_SIZE_MB * 1024 * 1024;
        if (xLimitSize < vFile.size) {
            $fileName.html(aspit.lfToBr("登録できるファイルのファイルサイズは" + LIMIT_SIZE_MB + "MBまでです。\n" + LIMIT_SIZE_MB + "MB以内で登録してください。"));
            return false;
        }
        // OK、ファイル情報取得
        aspit.log(vFile, "_selectFile");
        if (vFile.type.match(/image.*/)) {
            const xFileReader = new FileReader();
            xFileReader.onloadend = function () {
                aspit.log("ファイルの読み込み後、画像をロードする", "_selectFile");
                _loadImageByUrl(xFileReader.result, $fileImage);
            };
            xFileReader.readAsDataURL(vFile);
        } else {
            $fileImage.attr("src", "");
        }
        xModifyFlag = true;
        xSelectedFile = vFile;
        _setFileName(vFile.name);
    };
    /**
     * ファイル名の設定処理。
     *
     * @param {string} vFileName ファイル名
     * @private
     */
    const _setFileName = function (vFileName) {
        // ファイル名表示は120文字を限界としそれ以上は切捨てて表示する
        const maxStringLength = 120;
        let displayFileName = aspit.getSubstrByStringCount(vFileName, 0, maxStringLength);
        if (aspit.getStringCount(vFileName) > maxStringLength) {
            displayFileName += "  ...";
        }
        $fileName.text(displayFileName);
        $fileSelect.addClass("display-none");
        $fileCancel.removeClass("display-none");
    };
    /**
     * ファイル名のクリア処理。
     *
     * @param {string} vMessage メッセージ
     * @private
     */
    const _clearFileName = function (vMessage) {
        //ファイルのクリア、画像のクリア、ファイル名＝vMessage、選択ボタン表示、キャンセルボタン非表示
        xModifyFlag = true;
        xSelectedFile = null;
        $file.val("");
        $fileImage.attr("src", "");
        $fileName.text(vMessage);
        $fileSelect.removeClass("display-none");
        $fileCancel.addClass("display-none");
    };
    /**
     * 画像ロード元URLから$imageへの画像ロード処理。
     *
     * @param {string} vUrl   画像ロード元URL
     * @param {object} $image 読み込み先<img>のjQueryオブジェクト
     * @private
     */
    const _loadImageByUrl = function (vUrl, $image) {
        const xImage = new Image();
        xImage.onload = function () {
            const xCanvas = $("#shokuzaiFileUpload_workCanvas").get(0);
            const xMaxWidth = 480;
            const xMaxHeight = 80;
            const xContext = xCanvas.getContext("2d");
            let xWidth, xHeight;
            try {
                xContext.clearRect(0, 0, xCanvas.width, xCanvas.height);
                if (xMaxWidth < xImage.width || xMaxHeight < xImage.height) {
                    if ((xImage.width / xMaxWidth) > (xImage.height / xMaxHeight)) {
                        xWidth = xMaxWidth;
                        xHeight = Math.floor(xImage.height * xMaxWidth / xImage.width);
                    } else {
                        xWidth = Math.floor(xImage.width * xMaxHeight / xImage.height);
                        xHeight = xMaxHeight;
                    }
                } else {
                    xWidth = xImage.width;
                    xHeight = xImage.height;
                }
                xCanvas.width = xWidth;
                xCanvas.height = xHeight;
            } catch (e) {
                aspit.log(e, "_loadImageByUrl");
            }
            try {
                xContext.drawImage(xImage, 0, 0, xWidth, xHeight);
            } catch (e) {
                //画像ではないファイルの拡張子偽装
                aspit.log(e, "_loadImageByUrl");
                return;
            }
            try {
                $image.attr("src", xCanvas.toDataURL());
            } catch (e) {
                aspit.log(e, "_loadImageByUrl");
            }
        };
        try {
            xImage.src = vUrl;
        } catch (e) {
            aspit.log(e, "_loadImageByUrl");
            alert(e);
        }
    };
    /**
     * ファイルアップロード処理。
     *
     * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
     * @private
     */
    const _uploadFile = function (vData) {
        //編集していない場合、レイヤ閉じるだけ。
        if (!xModifyFlag) {
            aspit.closeLayer(xLayerLevel);
            return;
        }
        const xFormData = new FormData();
        for (let i = 0; i < vData.length; i++) {
            let xNameValue = vData[i];
            xFormData.append(xNameValue.name, xNameValue.value);
        }
        if (xSelectedFile) {
            xFormData.append("file", xSelectedFile);
        }
        //処理待ち画像表示
        aspit.openLoadingWait();
        //メッセージ非表示
        $("#shokuzaiFileUpload_messageContainer").addClass("display-none");
        // アップロード・送信
        aspit.log(vData, "_uploadFile");
        aspit.log(xSelectedFile, "_uploadFile");
        const xData = {
            type: "POST"
            , dataType: "json"
            , data: xFormData
            , processData: false
            , contentType: false
            , success: function (json) {
                /**
                 * @typedef {Object} json
                 * @property {Object} primaryKeys
                 * @property {string} registerDate
                 */
                aspit.log(json, "_uploadFile");
                if (json.resultCode === CODE_SUCCESSFUL) {
                    //・画像を更新
                    as_showFdbImage(xNumberKey, !!xSelectedFile, json.primaryKeys, json.registerDate);

                    xModifyFlag = false;
                    aspit.closeLayer(xLayerLevel);
                } else {
                    $("#shokuzaiFileUpload_messageContainer").removeClass("display-none");
                    $("#shokuzaiFileUpload_messageText").html("ファイルの登録に失敗しました。");
                }
            }
            , error: () => {
                $("#shokuzaiFileUpload_messageContainer").removeClass("display-none");
                $("#shokuzaiFileUpload_messageText").html("ファイルの登録に失敗しました。");
            }
            , complete: () => aspit.closeLoadingWait() //処理待ち画像非表示化
        };
        $.ajax($("#shokuzaiFileUpload_criteriaForm").attr("action"), xData);
    };

    //登録済みの画像を表示
    const xFileUrl = $("#shokuzaiFileUpload_fileIdUrl").val();
    if (xFileUrl) {
        const xIsImage = $("#shokuzaiFileUpload_fileIdImage").val();
        if (xIsImage) {
            _loadImageByUrl(xFileUrl, $fileImage);
        }
        const xFileName = $("#shokuzaiFileUpload_fileIdName").val();
        if (xFileName) {
            _setFileName(xFileName);
        }
    }

    //イベント割り当て
    //・レイヤ内でのドラッグ＆ドロップ時=>デフォルト処理無効
    $("#shokuzaiFileUpload_container").on("dragenter", function (event) {
        event.preventDefault();
    }).on("dragover", function (event) {
        event.preventDefault();
    }).on("dragleave", function (event) {
        event.preventDefault();
    }).on("drop", function (event) {
        event.stopPropagation();
        event.preventDefault();
    });

    //・ドラッグ要素がドロップ要素に入った時=>領域の色を変える＆デフォルト処理無効
    //・ドラッグ要素がドロップ要素中にある間=>デフォルト処理無効
    //・ドラッグ要素がドロップ要素から出た処理=>領域の色を戻す＆デフォルト処理無効
    //・ドロップ時=>ファイル選択処理を起動する
    $("#shokuzaiFileUpload_fileContainer").on("dragenter", function (event) {
        event.stopPropagation();
        event.preventDefault();
        $(this).addClass("dragover");
    }).on("dragover", function (event) {
        event.stopPropagation();
        event.preventDefault();
    }).on("dragleave", function (event) {
        event.stopPropagation();
        event.preventDefault();
        $(this).addClass("dragover");
    }).on("drop", (function (selectFile, confirm, vFileUrl) {
        return function (event) {
            event.stopPropagation();
            event.preventDefault();
            const xData = event.originalEvent.dataTransfer;
            const xFiles = xData.files;
            if (xFiles) {
                if (vFileUrl !== "") {
                    if (!confirm("ファイルの選択を上書きしてよろしいですか？")) {
                        return;
                    }
                }
                //ファイル選択処理呼び出し
                selectFile(xFiles[0]);
            }
        };
    })(_selectFile, confirm, xFileUrl));

    //・ファイル選択ボタン押下時=>隠しフォームの<input type="file">の押下時処理を起動する=>ファイル選択処理へ
    $fileSelect.on("click", (function ($file) {
        return function () {
            $file.trigger("click");
        };
    })($file));

    //・ファイルキャンセルボタン押下時=>選択したファイルを取り消す
    $fileCancel.on("click", (function (confirm, clearFileName, vFileUrl) {
        return function () {
            if (vFileUrl !== "") {
                if (!confirm("ファイルの選択を取り消してよろしいですか？")) {
                    return;
                }
            }
            //ファイルのクリア、画像のクリア、ファイル名＝「選択されていません」、選択ボタン表示、キャンセルボタン非表示
            clearFileName("選択されていません");
        };
    })(confirm, _clearFileName, xFileUrl));

    //・隠しフォームの<input type="file">の変更時=>ファイル選択処理を起動する
    $file.on("change", (function (selectFile, $file) {
        return function () {
            if ($file.val()) {
                //ファイル選択処理呼び出し
                selectFile($file.prop("files")[0]);
            }
        };
    })(_selectFile, $file));

    //・ファイル登録ボタン押下時=>アップロード処理起動
    $("#shokuzaiFileUpload_upload").on("click", function () {
        if (!confirm("選択したファイルを登録します。\nよろしいですか？")) {
            return;
        }
        _uploadFile(aspit.getFormData(shokuzaiFileUpload_criteriaForm, null, null));
    });

    //・レイヤを閉じる場合に確認処理を入れる
    const xBackupFunction = afConfirmCloseLayer;
    afConfirmCloseLayer = function (vLayerLevel) { // jshint ignore:line
        if (xModifyFlag) {
            //入力内容が破棄されますが、よろしいですか？
            if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                return false;
            }
        }
        afConfirmCloseLayer = xBackupFunction; // jshint ignore:line
        return true;
    };
}

/**
 * 画像描画処理。
 *
 * @param {string} vNumberKey ﾏｽﾀ識別CD_ｶﾃｺﾞﾘｰCD_項目連番
 * @param {boolean} vShow 表示判定
 * @param {Object} vPrimaryKeys キー項目リスト
 * @param {string} vRegisterDate 画像登録更新日
 */
function as_showFdbImage(vNumberKey, vShow, vPrimaryKeys, vRegisterDate) {
    const $image = $(".fdb-image-" + vNumberKey);
    const $content = $(".fdb-image-content-" + vNumberKey);
    const xMasterKeyCode = vNumberKey.split("_")[0];
    const xCategoryCode = vNumberKey.split("_")[1];

    if (vShow) {
        let xUrl = $image.data("baseUrl");
        xUrl += "?createDate=" + $(inputForm.createDateTime).val();
        xUrl += "&gyoshaCode=" + vPrimaryKeys["gyoshaCode"];
        xUrl += "&makerCode=" + vPrimaryKeys["makerCode"];
        xUrl += "&makerPrivateCode=" + vPrimaryKeys["makerPrivateCode"];
        xUrl += "&commonItemCode=" + vPrimaryKeys["commonShohinCode"];
        xUrl += "&imageKubun=" + $image.data("imageKubun");
        xUrl += "&fileCode=" + $image.data("fileCode");
        $image.removeAttr("src").attr("src", xUrl);
        $content.removeClass("display-none");
    } else {
        $image.removeAttr("src");
        $content.addClass("display-none");
    }

    if (xMasterKeyCode === MASTER_KEY_CODE_IMAGE) {
        //画像登録更新日
        let xRegisterDate = vShow ? vRegisterDate : "";
        as_setFdbInput(`${xMasterKeyCode}_${xCategoryCode}_27`, xRegisterDate, xRegisterDate);
    }
}

//endregion

//region ITFコード選択レイヤ用の関数

/**
 * ITFコード選択レイヤ表示処理。
 *
 * @return {boolean} レイヤ表示時true
 */
function afShow_itfChoiceLayer() {
    //・ITFコード選択画面表示判定
    if ($(inputForm.showItfChoiceLayer).val()) {
        const xMergeData = [
            {"name": "createDateTime", "value": $(inputForm.createDateTime).val()},
            {"name": "itfCode", "value": $(requestForm.itfCode).val()},
        ];
        //ITFコード選択レイヤ表示
        as_loadLayerChoiceItf(aspit.getFormData(null, xMergeData, null));
        return true;
    }
    //表示しない
    return false;
}

/**
 * ITFコード選択レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerChoiceItf(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerChoiceItf"
        , url: URL_LOAD_LAYER_CHOICE_ITF
        , data: vData
        , success: () => {
            if ($("#resultCode_loadItfChoiceLayer").val() - 0 !== CODE_SUCCESSFUL) {
                //メッセージを表示
                $("#messageContainer_loadItfChoiceLayer").removeClass("display-none");
            }
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
        }
        , error: () => { //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => aspit.closeLoadingWait() // 共通後処理
    });
}


/**
 * ITFコード選択レイヤ：選択ボタン押下時処理。
 */
function asOnClick_choiceInItfChoiceLayer() {
    const xLayerLevel = 1; //ITFコード選択レイヤ表示時と合わせる

    //入力チェック
    if (!afValidate_itfChoice()) {
        return;
    }

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    isModified_inputForm = false;

    const xMergeData = [
        {"name": "choiceItfCode", "value": $("#itfCode_loadItfChoiceLayer").val()},
    ];
    //更新実行
    as_updateRecord(aspit.getFormData(inputForm, xMergeData, null));

    //レイヤを閉じる
    aspit.closeLayer(xLayerLevel);
}

/**
 * ITFコード選択レイヤ：入力値を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_itfChoice() {
    //・ITFコード
    const $obj = $("#itfCode_loadItfChoiceLayer");
    //必須チェック
    if (!aspit.validateSelected($obj, "ITFコード", [""])) {
        return false;
    }
    //OK
    return true;
}

//endregion

//region 却下レイヤ用の関数

/**
 * 却下ボタン押下時処理。
 */
function asOnClick_loadLayerReject() {
    //レイヤ表示
    as_loadLayerReject(aspit.getFormData(null, null, null));
}

/**
 * 却下レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerReject(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerReject"
        , url: URL_LOAD_LAYER_REJECT
        , data: vData
        , success: () => {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
        }
        , error: () => { //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => aspit.closeLoadingWait() // 共通後処理
    });
}

/**
 * 却下レイヤ：却下ボタン押下時処理。
 */
function asOnClick_rejectInRejectLayer() {
    //入力チェック
    if (!afValidate_updateReject()) {
        return;
    }

    if (!confirm("却下してよろしいですか？")) {
        return;
    }

    isModified_inputForm = false;

    const xMergeData = [
        {"name": "rejectReason", "value": $("#rejectReason_loadRejectLayer").val()},
    ];
    //却下実行
    as_updateReject(aspit.getFormData(requestForm, xMergeData, null));
}

/**
 * 却下レイヤ：入力値を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateReject() {
    //・却下理由
    const $reason = $("#rejectReason_loadRejectLayer");
    //必須チェック
    if (!aspit.validateNotEmpty($reason, "却下理由")) {
        return false;
    }
    //桁数チェック
    if (!aspit.validateMaxLengthByLf($reason, "却下理由", 2000)) {
        return false;
    }

    //OK
    return true;
}

/**
 * 却下実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateReject(vData) {
    const xLayerLevel = 1; //却下レイヤ表示時と合わせる
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタン・メッセージ非表示
    asHideCommandList();
    $("#messageContainer_loadRejectLayer").addClass("display-none");
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateReject"
        , url: URL_UPDATE_REJECT
        , data: vData
        , success: json => { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //FDB情報を非表示
                $("#resultContainer").hide();
                //ステップを進める
                $("#stepContainer").find(".setting-step").removeClass("setting-step-current");
                $("#step2").addClass("setting-step-current");
                //メッセージ表示
                asShowMainMessage(json.resultMessage);
                //レイヤを閉じる
                aspit.closeLayer(xLayerLevel);
            } else {
                $("#messageContainer_loadRejectLayer").removeClass("display-none");
                $("#messageText_loadRejectLayer").html(aspit.lfToBr(json.resultMessage));
            }
        }
        , error: () => { //Ajaxエラー
            $("#messageContainer_loadRejectLayer").removeClass("display-none");
            $("#messageText_loadRejectLayer").html(aspit.lfToBr(getAspitMessage(CODE_DB_ERROR)));
        }
        , complete: () => aspit.closeLoadingWait() // 共通後処理
    });
}

//endregion

//region 規格書出力レイヤ用の関数

/**
 * 規格書出力ボタン押下時処理。
 */
function asOnClick_loadLayerOutput() {
    //レイヤ表示
    as_loadLayerOutput(aspit.getFormData(null, null, null));
}

/**
 * 規格書出力レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerOutput(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerOutput"
        , url: URL_LOAD_LAYER_OUTPUT
        , data: vData
        , success: () => {
            if ($("#resultCode_loadOutputLayer").val() - 0 !== CODE_SUCCESSFUL) {
                //メッセージ表示
                $("#messageContainer_loadOutputLayer").removeClass("display-none");
            }
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
        }
        , error: () => { //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => aspit.closeLoadingWait() // 共通後処理
    });
}

/**
 * 規格書出力レイヤ：帳票出力ボタン押下時処理。
 */
function asOnClick_outputInOutputLayer() {
    const $templateId = $("#templateId");
    const xMergeData = [
        {"name": "templateId", "value": $templateId.val()},
        {"name": "fileName", "value": $templateId.children(":selected").text()},
    ];

    //ダウンロード用Exe起動処理要求
    as_kickExeDownload(aspit.getFormData(inputForm, xMergeData, null));
}

/**
 * 規格書ダウンロード用Exe起動処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_kickExeDownload(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージ非表示
    $("#messageContainer_loadOutputLayer").addClass("display-none");
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_kickExeDownload"
        , url: URL_KICK_EXE_DOWNLOAD
        , data: vData
        , success: json => { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                // 待ち合わせ（初回は10秒）
                setTimeout(() => {
                    as_waitDownload(json);
                }, 10000);
            } else {
                $("#messageContainer_loadOutputLayer").removeClass("display-none");
                $("#messageText_loadOutputLayer").html(aspit.lfToBr(getAspitMessage(CODE_DB_ERROR)));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: () => {
            $("#messageContainer_loadOutputLayer").removeClass("display-none");
            $("#messageText_loadOutputLayer").html(aspit.lfToBr(getAspitMessage(CODE_COMMAND_ERROR)));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 規格書ダウンロード待ち合わせ処理。
 *
 * @param {Object} jsonOfWaiting
 * @typedef {Object} jsonOfWaiting
 * @property {number} resultCode
 * @property {string} batchId
 * @property {string} createDateTime
 * @property {string} tempFileName
 * @property {string} fileName
 */
function as_waitDownload(jsonOfWaiting) {
    const xMergeData = [
        {"name": "batchId", "value": jsonOfWaiting.batchId},
        {"name": "createDateTime", "value": jsonOfWaiting.createDateTime},
    ];
    const xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitDownload"
        , url: URL_WAIT_DOWNLOAD
        , data: xData
        , success: json => { // 正常系処理
            const xStatus = json.status - 0;
            if (xStatus < 100) {
                //毎秒更新チェック
                setTimeout(() => {
                    as_waitDownload(jsonOfWaiting);
                }, 1000);
            } else if (xStatus === 100) {
                //ダウンロード処理
                as_downloadPdfFile(jsonOfWaiting.tempFileName, jsonOfWaiting.fileName);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            } else {
                $("#messageContainer_loadOutputLayer").removeClass("display-none");
                $("#messageText_loadOutputLayer").html(aspit.lfToBr(getAspitMessage(CODE_DB_ERROR)));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: () => { // Ajaxエラー
            $("#messageContainer_loadOutputLayer").removeClass("display-none");
            $("#messageText_loadOutputLayer").html(aspit.lfToBr(getAspitMessage(CODE_COMMAND_ERROR)));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region ダウンロード用の関数

/**
 * 添付ファイルのダウンロード処理
 *
 * @param {object} vObj 押下されたボタンのオブジェクト
 */
function as_downloadFdbFile(vObj) {
    const $obj = $(vObj);
    downloadFileForm.createDateTime.value = $obj.data("createDateTime");
    downloadFileForm.approvedRequestId.value = $obj.data("approvedRequestId");
    downloadFileForm.gyoshaCode.value = $obj.data("gyoshaCode");
    downloadFileForm.kigyoCode.value = $obj.data("kigyoCode");
    downloadFileForm.makerCode.value = $obj.data("makerCode");
    downloadFileForm.makerPrivateCode.value = $obj.data("makerPrivateCode");
    downloadFileForm.commonShohinCode.value = $obj.data("commonShohinCode");
    downloadFileForm.imageKubun.value = $obj.data("imageKubun");
    downloadFileForm.fileCode.value = $obj.data("fileCode");
    downloadFileForm.tableType.value = $obj.data("tableType");
    downloadFileForm.submit();
}

/**
 * 規格書のダウンロード処理
 *
 * @param {string} vTempFileName 一時ファイル名
 * @param {string} vFileName ダウンロードファイル名
 */
function as_downloadPdfFile(vTempFileName, vFileName) {
    downloadPdfForm.tempFileName.value = vTempFileName;
    downloadPdfForm.fileName.value = vFileName;
    downloadPdfForm.submit();
}

//endregion

//region 「Tmf210：業者食材マスタ」ポップアップ用の関数

// ポップアップウィンドウ
let windowTmf210;

/**
 * openWindowTmf210ボタン押下時処理。
 */
function asOnClick_openWindowTmf210() {
    if (windowTmf210 != null && !windowTmf210.closed) {
        windowTmf210.close();
    }
    windowTmf210 = aspit.openWindow("", "windowTmf210", 1100, 600);

    //0_0_73：メーカー名（正式メーカー名）
    //0_1_78：メーカー正式商品名（カナ）
    //0_0_80：商品名・長
    const xMakerName = $("#" + af_getIdOfFdbSpan("0_0_73")).text();
    const xMakerNameKana = $("#" + af_getIdOfFdbSpan("0_1_78")).text();
    const xLongName = $("#" + af_getIdOfFdbSpan("0_0_80")).text();
    openWindowTmf210Form.makerCode.value = $("#" + af_getIdOfFdbSpan("0_0_2")).text();
    openWindowTmf210Form.makerPrivateCode.value = $("#" + af_getIdOfFdbSpan("0_0_3")).text();
    openWindowTmf210Form.kyotuShohinCode.value = $("#" + af_getIdOfFdbSpan("0_0_4")).text();
    openWindowTmf210Form.defaultShokuzaiName.value = (xMakerName + xLongName).substring(0, 25);
    openWindowTmf210Form.shohinNameLong.value = xLongName;
    openWindowTmf210Form.shohinNameKana.value = xMakerNameKana.substring(0, 30);

    openWindowTmf210Form.submit();
}

//endregion

//region 「Tmf310：レシピマスタ」ポップアップ用の関数

// ポップアップウィンドウ
let windowTmf310;

/**
 * openWindowTmf310ボタン押下時処理。
 */
function asOnClick_openWindowTmf310() {
    if (windowTmf310 != null && !windowTmf310.closed) {
        windowTmf310.close();
    }
    windowTmf310 = aspit.openWindow("", "windowTmf310", 1100, 600);

    openWindowTmf310Form.seniSyokuzaiCodeFrom.value = $(inputForm.shokuzaiCodeAsRecipe).val();

    openWindowTmf310Form.submit();
}

//endregion

//region 「Tmf430：企業食材マスタ」ポップアップ用の関数

//ポップアップウィンドウ
let windowTmf430;

/**
 * openWindowTmf430ボタン押下時処理。
 */
function asOnClick_openWindowTmf430() {
    if (windowTmf430 != null && !windowTmf430.closed) {
        windowTmf430.close();
    }
    windowTmf430 = aspit.openWindow("", "windowTmf430", 1100, 600);

    //0_0_73：メーカー名（正式メーカー名）
    //0_1_78：メーカー正式商品名（カナ）
    //0_0_80：商品名・長
    const xMakerName = $("#" + af_getIdOfFdbSpan("0_0_73")).text();
    const xMakerNameKana = $("#" + af_getIdOfFdbSpan("0_1_78")).text();
    const xLongName = $("#" + af_getIdOfFdbSpan("0_0_80")).text();
    openWindowTmf430Form.makerCode.value = $("#" + af_getIdOfFdbSpan("0_0_2")).text();
    openWindowTmf430Form.makerPrivateCode.value = $("#" + af_getIdOfFdbSpan("0_0_3")).text();
    openWindowTmf430Form.kyotuShohinCode.value = $("#" + af_getIdOfFdbSpan("0_0_4")).text();
    openWindowTmf430Form.defaultShokuzaiName.value = (xMakerName + xLongName).substring(0, 25);
    openWindowTmf430Form.shohinNameLong.value = xLongName;
    openWindowTmf430Form.shohinNameKana.value = xMakerNameKana.substring(0, 30);

    openWindowTmf430Form.submit();
}

//endregion

//region 「Fmf021：商品情報変更履歴」ポップアップ用の関数

//ポップアップウィンドウ
let windowFmf021;

/**
 * 変更履歴ボタン押下時処理。
 */
function asOnClick_loadHistoryLayer() {
    as_openWindowFmf021();
}

/**
 * 商品情報変更履歴のポップアップ表示処理。
 */
function as_openWindowFmf021() {
    if (windowFmf021 != null && !windowFmf021.closed) {
        windowFmf021.close();
    }
    windowFmf021 = aspit.openWindow("", "windowFmf021", 1100, 600);

    openWindowFmf021Form.dataType.value = $(inputForm.kigyoCode).val() > "0" ? "3" : "2"; //3:本部 or 2:仕入先
    openWindowFmf021Form.comCode.value = $(inputForm.kigyoCode).val() > "0" ? $(inputForm.kigyoCode).val() : $(inputForm.gyoshaCode).val();
    openWindowFmf021Form.makerCode.value = $(inputForm.makerCode).val();
    openWindowFmf021Form.makerPrivateCode.value = $(inputForm.makerPrivateCode).val();
    openWindowFmf021Form.commonItemCode.value = $(inputForm.commonShohinCode).val();
    openWindowFmf021Form.hideQuality.value = $(inputForm.hideQualityFlg).val();
    openWindowFmf021Form.hidePrice.value = $(inputForm.hidePriceFlg).val();
    openWindowFmf021Form.submit();
}

//endregion

//region 「Fmf022：入力不備一覧」ポップアップ用の関数

//ポップアップウィンドウ
let windowFmf022;

/**
 * 入力不備一覧のポップアップ表示処理。
 */
function as_openWindowFmf022() {
    if (windowFmf022 != null && !windowFmf022.closed) {
        windowFmf022.close();
    }
    windowFmf022 = aspit.openWindow("", "windowFmf022", 1038, 500, {left: 470});

    //引継ぎ値設定
    openWindowFmf022Form.createDateTime.value = $(inputForm.createDateTime).val();
    openWindowFmf022Form.submit();
}

/**
 * 入力エラー項目の項目表示変更処理。
 *
 * ★FMF022から呼ばれる関数のため、「jshint ignore:line」★
 *
 * @param {number} vMasterKeyCode [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
 * @param {number} vColumnNumber [M_FDBﾏｽﾀ項目名管理].[項目連番]
 * @param {number} vCategoryCode [M_FDBﾏｽﾀ項目名管理].[ｶﾃｺﾞﾘｰCD]
 * @param {string} vSubKey [WM_FDB商品情報登録ｴﾗｰ].[SubKey]
 */
function asFocusColumn(vMasterKeyCode, vColumnNumber, vCategoryCode, vSubKey) { // jshint ignore:line
    const xMasterKeyCode = "" + vMasterKeyCode;
    const xSubKey = "" + vSubKey;
    const xCategoryCode = xMasterKeyCode === MASTER_KEY_CODE_IMAGE ? xSubKey : vCategoryCode;
    const xNumberKey = xMasterKeyCode + "_" + xCategoryCode + "_" + vColumnNumber;
    const $itf = $("#itfCodeList");
    const $uchiwake = $("#uchiwakeCodeList");
    let $obj;

    if ($("#fdbInputParam_" + xNumberKey).data("type") === "date") {
        $obj = $("#" + af_getIdOfFdbInput(xNumberKey) + "_Y");
    } else {
        $obj = $("#" + af_getIdOfFdbInput(xNumberKey));
    }

    if (xSubKey !== "") {
        switch (xMasterKeyCode) {
            case MASTER_KEY_CODE_ITF:
                //セレクト内に存在しない場合、処理中断
                if (!$itf.children("option[value=" + xSubKey + "]").length) {
                    return;
                }
                //選択しているITFコードと異なる場合、描画更新
                if (xSubKey !== $itf.val()) {
                    //データ取得
                    $itf.val(xSubKey);
                    asOnChange_itfCodeList();
                }
                break;
            case MASTER_KEY_CODE_UCHIWAKE:
                //セレクト内に存在しない場合、処理中断
                if (!$uchiwake.children("option[value=" + xSubKey + "]").length) {
                    return;
                }
                //選択している内訳商品のメーカープライベートコードと異なる場合、描画更新
                if (xSubKey !== $uchiwake.val()) {
                    //データ取得
                    $uchiwake.val(xSubKey);
                    asOnChange_uchiwakeCodeList();
                }
                break;
            default:
                break;
        }
    }
    //・項目にフォーカス
    asFocusErrorColumn($obj, xMasterKeyCode, xCategoryCode);
}

//endregion

//region openWindowFmf240用の関数（fmf240のポップアップ）

//ポップアップウィンドウ
let windowFmf240;

/**
 * 商品情報承認一覧リンク押下時処理。
 *
 */
function asOnClick_openWindowFmf240() {
    if (windowFmf240 != null && !windowFmf240.closed) {
        windowFmf240.close();
    }
    windowFmf240 = aspit.openWindow("", "windowFmf240", 1250, 550);

    //引継ぎ値設定
    openWindowFmf240Form.makerPrivateCode.value = $(inputForm.makerPrivateCode).val();
    openWindowFmf240Form.commonShohinCode.value = $(inputForm.commonShohinCode).val();
    openWindowFmf240Form.submit();
}

//endregion
