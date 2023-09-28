/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global URL_KICK_EXE_DOWNLOAD: false */
/*global URL_WAIT_DOWNLOAD: false */
/*global URL_LOAD_HISTORY_LAYER: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global WORK_USER_TYPE: false */
/*global GETSUDO_FROM: false */

/**
 * 「メニュー別商品情報」画面用JavaScriptファイル
 *
 * @version  Rev 23.9.25  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */

/**
 * データフォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} enableSearchName
 * @property {Object} minAmount
 * @property {Object} maxAmount
 * @property {Object} menuCodeMethod
 * @property {Object} menuNameCondition
 * @property {Object} shohinNameCondition
 * @property {Object} genzairyoCondition
 * @property {Object} genzairyoGensanchiCondition
 * @property {Object} recipeDeployment
 */

//DateObj
let baseDate;
//編集フラグ
let isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
let dfd_gyotai;
let dfd_tenpo;
let dfd_menuBumon;
// ユーザータイプ定数
const USER_TYPE_HONBU = 3;
const USER_TYPE_TENPO = 4;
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
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .image-icon, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        const $allergenCheckBox = $(".allergenCheckBox");
        switch (this.id) {
            case "commandKickExeDownload_excel":
                //ダウンロード（コマンドリスト）
                asOnClick_kickExeDownload("0");
                break;
            case "commandKickExeDownload_csv":
                //ダウンロード（コマンドリスト）
                asOnClick_kickExeDownload("1");
                break;
            case "commandLoadHistoryLayer":
                //履歴レイヤ（コマンドリスト）
                asOnClick_loadHistoryLayer();
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "img_baseDate_calender":
                //基準日（抽出条件コンテンツ・カレンダー）
                baseDate.openCalendar();
                break;
            case "allergen_on":
                //アレルゲン情報タブ表示制御（閉じる）
                asDisplayTabControl(true);
                break;
            case "allergen_off":
                //アレルゲン情報タブ表示制御（開く）
                asDisplayTabControl(false);
                break;
            case "selectAll_allergen":
                //アレルゲン情報全選択
                $allergenCheckBox.prop("checked", true);
                break;
            case "removeAll_allergen":
                //アレルゲン情報全選択解除
                $allergenCheckBox.prop("checked", false);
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
    // 基準日
    baseDate = aspit.getDateObj("baseDate", "基準日");
    baseDate.minYear = MIN_YEAR;
    baseDate.maxYear = MAX_YEAR;

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */

    //業態セレクト用
    let gyotaiCriteriaFactory = function () {
        return {};
    };
    if (WORK_USER_TYPE === USER_TYPE_HONBU) {
        dfd_gyotai = aspit.createSelectboxDeferred("gyotai", "#gyotai", "code", "name", gyotaiCriteriaFactory, "0", [{
        }]);
    } else {
        dfd_gyotai = aspit.createDummyDeferred();
    }

    //店舗セレクト用
    let tenpoCriteriaFactory = function () {
        return {};
    };
    if (WORK_USER_TYPE === USER_TYPE_HONBU) {
        dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "code", "name", tenpoCriteriaFactory, "0", [{
        }]);
    } else {
        dfd_tenpo = aspit.createDummyDeferred();
    }

    //メニュー部門セレクト用
    let menuBumonCriteriaFactory = function () {
        let tenpoCode;
        if (WORK_USER_TYPE === USER_TYPE_HONBU) {
            tenpoCode = $("#tenpo option:selected").val();
        } else {
            tenpoCode = $("#tenpo").val();
        }
        return {
            "tenpoCode": tenpoCode,
            "displayUnit": $("[name=displayUnit]:checked").val(),
            "getsudoFrom": GETSUDO_FROM,
        };
    };
    dfd_menuBumon = aspit.createSelectboxDeferred("menuBumon", "#menuBumon", "code", "name", menuBumonCriteriaFactory, true ,"0", [{
        value: "0",
        text: "選択無し"
    }]);

    /*--------------------
     * 検索レイヤ表示用
     */

    //業態検索レイヤ
    aspit.addSearchLayer("gyotai", "#gyotaiLabel", 1, "#gyotai", "code", "name", gyotaiCriteriaFactory);
    //店舗検索レイヤ
    aspit.addSearchLayer("tenpo", "#tenpoLabel", 1, "#tenpo", "code", "name", tenpoCriteriaFactory);

    /*--------------------
     * データフォームイベント割り当て
     */

    //表示単位が「業態」に変更された際のイベント
    $(document).on("change", "[name=displayUnit]:checked, #tenpo", function () {
        //処理待ち画像表示
        aspit.openLoadingWait();
        jQuery.when(dfd_menuBumon())
            .fail(function () {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            })
            .always(aspit.closeLoadingWait);
    });

    //検索フォーム：取扱食材基準日
    $(document).on("change", "#baseDate_Y, #baseDate_M, #baseDate_D", baseDate.setWeekName);

    //検索フォーム：食材コード・指定方法
    $(document).on("change", "#searchForm input[name=menuCodeMethod]", asChangeMenuCodeMethod);

    //メーカーポップアップセレクトの実装
    $(document).on("click", "#makerSearch", () => {
        aspit.openSfMakerSearchLayer("makerNameArea", "makerName");
    });

    //JICFSカテゴリの実装
    $(document).on("click", "#jicfsSearch", () => {
        aspit.openSfJicfsSearchLayer("jicfsArea", "jicfsCode", "jicfsName");
    });

    //メーカー名およびJICFSカテゴリの削除ボタン押下時処理
    $(document).on("click", "div.sf-maker-name-area div.delete, div.sf-jicfs-area div.delete", (event) => {
        $(event.target).parent().remove();
    });

    //「アレルゲンコンタミを含む」チェックボックスの表示制御
    $(document).on("change", "#allergenSelect", asControlAllergenContamination);

    //表示単位のラジオボタンによる表示制御
    $(document).on("change","[name=displayUnit]:checked", asControlDisplayUnit);

    /*--------------------
     * DL/UL履歴レイヤーイベント割り当て
     */
    $(document).on("click", ".show-detail", function () {
        showDetail_downloadUploadHistoryLayer($(this));
    });
    $(document).on("click", "#detailTable_loadLayerDlHistory .download-file, #detailTable_loadLayerUlHistory .download-file", function () {
        asDownloadFile_downloadUploadHistoryLayer(this);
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
        searchForm.reset();
        $("#makerNameArea").empty();
        $("#jicfsArea").empty();
    }
    //表示制御
    asChangeMenuCodeMethod();
    asControlAllergenContamination();
    //曜日表示リセット
    baseDate.setWeekName();

    //クッキー値の適用
    asLoadCookie();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandKickExeDownload_excel,#commandKickExeDownload_csv,#commandLoadHistoryLayer, #allergen_on").removeClass("display-none");
    }

    asControlDisplayUnit();

    //セレクトボックス初期化処理
    if (WORK_USER_TYPE === USER_TYPE_HONBU) {
        $("#gyotai, #tenpo, #menuBumon").empty();
    }
    jQuery.when(dfd_tenpo(), dfd_gyotai(), dfd_menuBumon())
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }).always(aspit.closeLoadingWait);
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "メニュー別商品情報"))) {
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

//region index用の関数（検索条件画面）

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
 * 表示単位の表示制御
 */
function asControlDisplayUnit() {
    const $gyotai = $("[name=gyotai]");
    const $tenpo = $("[name=tenpo]");
    const $gyotaiLabel = $("#gyotaiLabel");
    const $tenpoLabel = $("#tenpoLabel");
    const $gyotaiSelect= $("#gyotaiSelect");
    const $tenpoSelect = $("#tenpoSelect");
    const $commandButton = $("#commandKickExeDownload_csv");
    if ($("[name=displayUnit]:checked").val() === "1") {
        $gyotai.prop("disabled", false);
        $tenpo.prop("disabled", true);
        $gyotaiLabel.removeClass("display-none");
        $gyotaiSelect.removeClass("display-none");
        $tenpoLabel.addClass("display-none");
        $tenpoSelect.addClass("display-none");
        $commandButton.addClass("display-none");
    } else {
        $gyotai.prop("disabled", true);
        $tenpo.prop("disabled", false);
        $gyotaiLabel.addClass("display-none");
        $gyotaiSelect.addClass("display-none");
        $tenpoLabel.removeClass("display-none");
        $tenpoSelect.removeClass("display-none");
        $commandButton.removeClass("display-none");
    }
}

/**
 * メニューコード・指定方法の変更時処理。
 */
function asChangeMenuCodeMethod() {
    const $menuCodeRangeArea = $("#menuCodeRangeArea");
    const $menuCodeListArea = $("#menuCodeListArea");
    switch ($(searchForm.menuCodeMethod).filter(":checked").val()) {
        case "1":
        case "3":
            //値指定 or 前方一致
            $(searchForm.menuCodeFrom).prop("disabled", false);
            $(searchForm.menuCodeTo).prop("disabled", true);
            $(searchForm.menuCodeList).prop("disabled", true);
            $menuCodeListArea.hide();
            $menuCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.menuCodeFrom).prop("disabled", true);
            $(searchForm.menuCodeTo).prop("disabled", true);
            $(searchForm.menuCodeList).prop("disabled", false);
            $menuCodeRangeArea.hide();
            $menuCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.menuCodeFrom).prop("disabled", false);
            $(searchForm.menuCodeTo).prop("disabled", false);
            $(searchForm.menuCodeList).prop("disabled", true);
            $menuCodeListArea.hide();
            $menuCodeRangeArea.show();
            break;
    }
}

/**
 * アレルゲン情報タブの表示制御
 *
 */
function asDisplayTabControl(vFlg) {
    if (vFlg) {
        $("#allergen_on").addClass("display-none");
        $("#allergen_off").removeClass("display-none");
        $(".allergenContents").addClass("display-none");
    } else {
        $("#allergen_off").addClass("display-none");
        $("#allergen_on").removeClass("display-none");
        $(".allergenContents").removeClass("display-none");
    }
}

/**
 * 「アレルゲンコンタミを含む」チェックボックスの表示制御
 *
 */
function asControlAllergenContamination() {
    const selectVal = $("[name=allergenSelect] option:selected").val();
    const $allergenIncluded = $("[name=allergenIncluded]");
    if (selectVal === "1" || selectVal === "2") {
        $allergenIncluded.prop("disabled", false);
    } else {
        $allergenIncluded.prop("disabled", true);
    }
}

/**
 * クッキー値保存
 *
 */
function asSaveCookie() {
    aspit.saveCookie("displayUnit", $("[name=displayUnit]:checked").val());
    aspit.saveCookie("menuCodeMethod", $("[name=menuCodeMethod]:checked").val());
    aspit.saveCookie("menuNameCondition", $("[name=menuNameCondition]:checked").val());
    aspit.saveCookie("shohinNameCondition", $("[name=shohinNameCondition]:checked").val());
    aspit.saveCookie("genzairyoCondition", $("[name=genzairyoCondition]:checked").val());
    aspit.saveCookie("genzairyoGensanchiCondition", $("[name=genzairyoGensanchiCondition]:checked").val());
    aspit.saveCookie("recipeDeployment", $("[name=recipeDeployment]:checked").val());
}

/**
 * クッキー値の適用
 *
 */
function asLoadCookie() {
    $(searchForm.displayUnit).val([aspit.loadCookie("displayUnit", 1)]);
    $(searchForm.menuCodeMethod).val([aspit.loadCookie("menuCodeMethod", 1)]);
    $(searchForm.menuNameCondition).val([aspit.loadCookie("menuNameCondition", 0)]);
    $(searchForm.shohinNameCondition).val([aspit.loadCookie("shohinNameCondition", 0)]);
    $(searchForm.genzairyoCondition).val([aspit.loadCookie("genzairyoCondition", 0)]);
    $(searchForm.genzairyoGensanchiCondition).val([aspit.loadCookie("genzairyoGensanchiCondition", 0)]);
    $(searchForm.recipeDeployment).val([aspit.loadCookie("recipeDeployment", 2)]);
}

//endregion

//region kickExeDownload用の関数（ダウンロード開始処理）

/**
 * kickExeDownloadボタン押下時処理。
 *
 * @param vMode 0:Excel出力 1:CSV出力。
 */
function asOnClick_kickExeDownload(vMode) {
    //入力内容を検証する
    if (!afValidate_kickExeDownload()) {
        return;
    }
    //クッキー値保存
    asSaveCookie();

    //検索条件（業態名）
    let gyotaiName;
    if (WORK_USER_TYPE === USER_TYPE_TENPO) {
        gyotaiName = $("#gyotaiName").val();
    } else {
        gyotaiName = $("#gyotai option:selected").text();
    }
    //検索条件（店舗名）
    let tenpoName;
    if (WORK_USER_TYPE === USER_TYPE_TENPO) {
        tenpoName = $("#tenpoName").val();
    } else {
        tenpoName = $("#gyotai option:selected").text();
    }
    //検索条件（メニューグループ）
    const menuGroup = $("[name='menuGroup[]'] option:selected").text();
    //検索条件（メニュー部門）
    const menuBumon = $("[name='menuBumon[]'] option:selected").text();
    //検索条件（メニュー分類1）
    const menuCategory_1 = $("[name='menuCategory_1[]'] option:selected").text();
    //検索条件（メニュー分類2）
    const menuCategory_2 = $("[name='menuCategory_2[]'] option:selected").text();
    //検索条件（原産国）
    const gensankoku = $("[name=gensankokuSelect] option:selected").text();
    //検索条件（主原料の遺伝子組換）
    const geneticRecombination = $("[name=geneticRecombination] option:selected").text();
    //検索条件（最初にチェックが入っているアレルゲン名）
    let allergenName = "";
    const allergenVal = $(".allergenCheckBox:checked").val();
    if (allergenVal !== null) {
        allergenName = allergenVal;
    }
    //検索条件（メーカー名称）
    const makerName = $("[name='makerName[]'] option:selected").val();
    //検索条件（メーカー名称）
    const jicfsName = $("[name='jicfsName[]'] option:selected").val();

    const xMergeData = [
        {"name": "downloadMode", "value": vMode},
        {"name": "gyotaiName", "value": gyotaiName},
        {"name": "tenpoName", "value": tenpoName},
        {"name": "menuGroupName", "value": menuGroup},
        {"name": "menuBumonName", "value": menuBumon},
        {"name": "menuCategory1Name", "value": menuCategory_1},
        {"name": "menuCategory2Name", "value": menuCategory_2},
        {"name": "gensankokuName", "value": gensankoku},
        {"name": "geneticRecombinationName", "value": geneticRecombination},
        {"name": "makerName", "value": makerName},
        {"name": "jicfsName", "value": jicfsName},
        {"name": "allergenFirstName", "value": allergenName},
        {"name": "outputPatternName", "value": $("#outputPattern option:selected").text()},
    ];

    //ダウンロード用Exe起動処理要求
    as_kickExeDownload(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * ダウンロード用の条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_kickExeDownload() {

    // 基準日 日付妥当性チェック
    if (!aspit.validateDateByPrefix("baseDate", "基準日", false, false)) {
        return false;
    }

    //メニューコード：コードチェック(最大14桁)・大小比較チェック
    const menuCodeMethod = $(searchForm.menuCodeMethod).filter(":checked").val();
    const $menuCodeFrom = $(searchForm.menuCodeFrom);
    const $menuCodeTo = $(searchForm.menuCodeTo);
    const $menuCodeList = $(searchForm.menuCodeList);

    switch (menuCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateStringCode($menuCodeFrom, "メニューコード", 14)) {
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.validateStringCode($menuCodeFrom, "メニューコード", 14)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateStringCode($menuCodeFrom, "メニューコード(開始)", 14)) {
                return false;
            }
            if (!aspit.validateStringCode($menuCodeTo, "メニューコード(終了)", 14)) {
                return false;
            }
            if (!aspit.validateCompareString($menuCodeFrom, $menuCodeTo, "メニューコード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            const menuCodeList = aspit.zenkakuToHankaku($menuCodeList.val());
            let xArray_2 = menuCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray_2 = _.filter(xArray_2, function (str) {
                return (str !== "");
            });
            $menuCodeList.val(xArray_2.join("\n"));
            //次に配列要素を順番に入力値検証
            for (let xIdx = 0; xIdx < xArray_2.length; xIdx++) {
                const xTempValue = xArray_2[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidStringCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "メニューコード"));
                        aspit.setFocus($menuCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 14)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "メニューコード", "半角14文字"));
                        aspit.setFocus($menuCodeList);
                        return false;
                    }
                } else {
                    xArray_2.splice(xIdx, 1);
                }
            }
            if (xArray_2.length > 500) {
                alert("500件まで指定可能です");
                aspit.setFocus($menuCodeList);
                return false;
            }
            $menuCodeList.val(xArray_2.join("\n"));
            break;
    }

    //全角文字数チェック
    const maxLengthArray = [
        ["#menuName", "メニュー名称", 50],
        ["#shohinName", "商品名称", 100],
        ["#gensankokuInput", "原産国", 500],
        ["#genzairyo", "原材料", 500],
        ["#genzairyoGensanchi", "原材料原産地", 500],
    ];
    for (let i in maxLengthArray) {
        if (!aspit.validateMaxLength($(maxLengthArray[i][0]), maxLengthArray[i][1], maxLengthArray[i][2])) {
            return false;
        }
    }

    //チェックOK
    return true;
}

/**
 * ダウンロード用Exe起動処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_kickExeDownload(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandKickExeDownload_excel").addClass("display-none");
    $("#commandKickExeDownload_csv").addClass("display-none");
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_kickExeDownload"
        , url: URL_KICK_EXE_DOWNLOAD
        , data: vData
        , success: json => { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //履歴レイヤを表示
                as_loadHistoryLayer(aspit.getFormData(null, null, null), "download", true);
                // 待ち合わせ（初回は10秒）
                setTimeout(() => {
                    as_waitDownload(json);
                }, 10000);
            } else {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region waitDownload用の関数（ダウンロード待ち合わせ処理）

/**
 * waitDownloadの処理。
 *
 * ※このサンプルはkickExeDownloadが定義されていない場合、呼び出されません。
 *
 * @param {Object} jsonOfWaiting
 * @typedef {Object} jsonOfWaiting
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} shoriId
 * @property {string} batchId
 */
function as_waitDownload(jsonOfWaiting) {
    //待ち合わせ
    const xMergeData = [
        {"name": "shoriId", "value": jsonOfWaiting.shoriId}
        ,
        {"name": "batchId", "value": jsonOfWaiting.batchId}
    ];
    const xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitDownload"
        , url: URL_WAIT_DOWNLOAD
        , data: xData
        , success: json => { // 正常系処理
            if ($("#layerLevel1Container").css("display") === "block") {
                if (json.status < 100) {
                    if (json.status > 0) {
                        $("#shoriStatusDownload_" + jsonOfWaiting.shoriId).text("処理中(" + json.status + "/5)");
                    }
                    //毎秒更新チェック
                    setTimeout(() => {
                        as_waitDownload(jsonOfWaiting);
                    }, 1000);
                } else {
                    //履歴レイヤを表示
                    const open = $("#tabArea_loadHistoryLayer div.criteria-tab-item-on").data("tabType");
                    as_loadHistoryLayer(aspit.getFormData(null, null, null), open, false);
                }
            }
            // コマンドボタンの制御
            // 「Excel出力」コマンド
            $("#commandKickExeDownload_excel").removeClass("display-none");
            // 「CSV出力」コマンド(表示単位：店舗の場合のみ非表示解除)
            if ($("[name=displayUnit]:checked").val() === "2") {
                $("#commandKickExeDownload_csv").removeClass("display-none");
            }
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadHistoryLayer用の関数（履歴レイヤ）

/**
 * loadHistoryLayerボタン押下時処理。
 */
function asOnClick_loadHistoryLayer() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_loadHistoryLayer(aspit.getFormData(null, null, null));
}

/**
 * 履歴レイヤ表示処理。
 *
 * @param {object} vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {string} open         初期表示タブ
 * @param {bool}   isProcessing 処理中フラグ
 */
function as_loadHistoryLayer(vData, open, isProcessing) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadHistoryLayer"
        , url: URL_LOAD_HISTORY_LAYER
        , data: vData
        , success: () => {
            const resultCode = $("#resultCode_loadHistoryLayer").val() - 0;
            initialize_loadHistoryLayer(resultCode, open, isProcessing);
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


/**
 * 履歴レイヤの初期化処理。
 *
 * @param {numeric} resultCode   結果コード
 * @param {string}  open         初期表示タブ
 * @param {bool}    isProcessing 処理中フラグ
 */
function initialize_loadHistoryLayer(resultCode, open, isProcessing) {
    const xLayerLevel = 1;
    switch (resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
            const xExistsProcessing = $("#existsProcessing_loadHistoryLayer").val();

            //レイヤを初期化して表示
            const $progressMessage = $("#progressMessage_loadHistoryLayer");
            if (isProcessing) {
                $progressMessage.html(aspit.lfToBr("この画面を閉じても処理は継続されます。\n" +
                    "条件によっては処理に時間がかかりますので、「閉じる」を押してしばらくしてから履歴画面から状況をご確認ください。"));
                $progressMessage.removeClass("display-none");
            } else {
                $progressMessage.empty().addClass("display-none");
            }
            aspit.openLayer(xLayerLevel);

            // 処理中データが存在する場合１分毎に再表示
            if (xExistsProcessing) {
                const openTimestamp = $("#openTimestamp_loadHistoryLayer").val();
                setTimeout((vTimeStamp => () => {
                    // 出力履歴レイヤを表示し続けているとき（TimeStampが履歴レイヤ初期化時から更新されていない時）
                    if ($("#layerLevel1Container").css("display") === "block" && vTimeStamp === $("#openTimestamp_loadHistoryLayer").val()) {
                        const open = $("#tabArea_loadHistoryLayer div.criteria-tab-item-on").data("tabType");
                        const progress = !$("#progressMessage_loadHistoryLayer").hasClass("display-none");
                        as_loadHistoryLayer(aspit.getFormData(null, null, null), open, progress);
                    }
                })(openTimestamp), 60000);
            }
            break;
        default:
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
    }
}

/**
 * 詳細の表示/非表示
 *
 * @param {object} $Obj 押下されたオブジェクト
 */
function showDetail_downloadUploadHistoryLayer($Obj) {
    const $targetRow = $Obj.parents("tr").next();
    if ($targetRow.hasClass("display-none")) {
        $targetRow.removeClass("display-none");
    } else {
        $targetRow.addClass("display-none");
    }
}

/**
 * ファイルダウンロード処理
 *
 * @param vObj クリックされた対象のspanオブジェクト
 */
function asDownloadFile_downloadUploadHistoryLayer(vObj) {
    const $targetTd = $(vObj).parent();
    downloadFileForm.sourceType.value = $targetTd.find(".sourceType").val();
    downloadFileForm.shoriId.value = $targetTd.find(".shoriId").val();
    downloadFileForm.submit();
}

//endregion
