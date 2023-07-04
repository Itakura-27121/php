/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_UPDATE_RECORDS: false */


/**
 * 「栄養成分計算マスタ」画面用JavaScriptファイル
 *
 * @version  Rev 23.6.13  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 白水
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} pageLimit
 */

//DateObj
//編集フラグ
let isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
let dfd_shiiresaki;
let dfd_daibunrui;
let dfd_chubunrui;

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
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandUpdateRecords":
                //更新（コマンドリスト）
                asOnClick_updateRecords();
                break;
            case "commandToggleCriteria":
                //条件表示（コマンドリスト）
                asToggleSearchBlock(true);
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                if (aspit.isSmartphone()) {
                    asToggleSearchBlock(false);
                } else {
                    asToggleSearchBlock();
                }
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_loadMeisai();
                break;
            case "loadMeisai_first":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "first");
                break;
            case "loadMeisai_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "prev");
                break;
            case "loadMeisai_next":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "next");
                break;
            case "loadMeisai_last":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "last");
                break;
            case "automaticCalculation":
                //自動計算（明細部）
                asOnClick_automaticCalculation();
                break;
        }
        window.setTimeout(() => {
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
    //仕入先
    let shiiresakiCriteriaFactory = function () {
        return {
            "flagRefineOnlyKigyo": "1"
        };
    };
    dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresaki", "#shiiresaki", "code", "name", shiiresakiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての仕入先"
    }]);
    //食材大分類
    let daibunruiCriteriaFactory = function () {
        return {"kigyoCode": 0};
    };
    dfd_daibunrui = aspit.createSelectboxDeferred("daibunrui", "#daibunrui", "code", "name", daibunruiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての大分類"
    }]);
    //食材中分類
    let $daibunrui = $("#daibunrui");
    let chubunruiCriteriaFactory = function () {
        let daibunruiCode = $daibunrui.val();
        return {"daibunruiCode": daibunruiCode, "fixOnly": (daibunruiCode === "0")};
    };
    if ($("#chubunrui").length) {
        dfd_chubunrui = aspit.createSelectboxDeferred("chubunrui", "#chubunrui", "code", "name", chubunruiCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての中分類"
        }]);
    } else {
        dfd_chubunrui = aspit.createDummyDeferred();
    }

    /*--------------------
     * セレクトボックス連動設定
     */
    $(document).on("change", "#daibunrui", function () {
        dfd_chubunrui();
    });

    /*--------------------
     * 検索レイヤ表示用
     */
    //仕入先
    aspit.addSearchLayer("shiiresaki", "#shiiresakiLabel", 1, "#shiiresaki", "pkey", "name", shiiresakiCriteriaFactory);
    // //大分類
    aspit.addSearchLayer("daibunrui", "#daibunruiLabel", 1, "#daibunrui", "code", "name", daibunruiCriteriaFactory);
    // //中分類
    aspit.addSearchLayer("chubunrui", "#chubunruiLabel", 1, "#chubunrui", "code", "name", chubunruiCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：企業食材コード
    $(document).on("change", "#searchForm input[name=shokuzaiCodeMethod]", asChangeShokuzaiCodeMethod);
    // 「全選択」/「全選択解除」ボタン押下
    $(document).on("click", "#loadMeisai_toggleOn, #loadMeisai_toggleOff", function () {
        $("#detailArea_loadMeisai").find("input[type='checkbox']").prop("checked", (this.id === "loadMeisai_toggleOn"));
    });

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>のsss変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", function () {
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit", function () {
        this.prevValue = this.value;
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", () => {
        isModified_meisaiForm = true;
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
    }
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    $(searchForm.checkUsed).prop("checked", aspit.loadCookie("checkUsed", false));
    $(searchForm.shokuzaiCodeMethod).val([aspit.loadCookie("shokuzaiCodeMethod", 1)]);
    $(searchForm.shokuzaiNameCondition).val([aspit.loadCookie("shokuzaiNameCondition", 1)]);
    $(searchForm.targetShokuzai).val([aspit.loadCookie("targetShokuzai", 9)]);
    //表示制御
    asToggleSearchBlock(true);
    asChangeShokuzaiCodeMethod();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandDummy").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    $("#shiiresaki, #daibunrui, #chubunrui").empty();
    //セレクトボックス初期化処理
    //仕入先初期化 ＆ (大分類初期化->中分類初期化)
    //->処理待ち画像非表示化
    jQuery.when(dfd_shiiresaki(), dfd_daibunrui().done(dfd_chubunrui))
        .always(aspit.closeLoadingWait);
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "栄養成分計算マスタ"))) {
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
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock(vFlg) {
    aspit.toggleSearchBlock(vFlg);
}

/**
 * 企業食材コード・指定方法の変更時処理。
 */
function asChangeShokuzaiCodeMethod() {
    let $shokuzaiCodeRangeArea = $("#shokuzaiCodeRangeArea");
    let $shokuzaiCodeListArea = $("#shokuzaiCodeListArea");
    switch ($(searchForm.shokuzaiCodeMethod).filter(":checked").val()) {
        case "1":
        case "3":
            //値指定 or 前方一致
            $(searchForm.shokuzaiCodeFrom).prop("disabled", false);
            $(searchForm.shokuzaiCodeTo).prop("disabled", true);
            $(searchForm.shokuzaiCodeList).prop("disabled", true);
            $shokuzaiCodeListArea.hide();
            $shokuzaiCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.shokuzaiCodeFrom).prop("disabled", true);
            $(searchForm.shokuzaiCodeTo).prop("disabled", true);
            $(searchForm.shokuzaiCodeList).prop("disabled", false);
            $shokuzaiCodeRangeArea.hide();
            $shokuzaiCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.shokuzaiCodeFrom).prop("disabled", false);
            $(searchForm.shokuzaiCodeTo).prop("disabled", false);
            $(searchForm.shokuzaiCodeList).prop("disabled", true);
            $shokuzaiCodeListArea.hide();
            $shokuzaiCodeRangeArea.show();
            break;
    }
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

//endregion

//region loadMeisai用の関数（明細画面）

//同時実行抑止のための、明細追加可否フラグ
let appendable_loadMeisai = false;

/**
 * loadMeisaiボタン押下時処理。
 */
function asOnClick_loadMeisai() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadMeisai()) {
        return;
    }
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("checkUsed", $("[name=checkUsed]:checked").val());
    aspit.saveCookie("shokuzaiCodeMethod", $(searchForm.shokuzaiCodeMethod).filter(":checked").val());
    aspit.saveCookie("shokuzaiNameCondition", $(searchForm.shokuzaiNameCondition).filter(":checked").val());
    aspit.saveCookie("targetShokuzai", $(searchForm.targetShokuzai).filter(":checked").val());

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //企業食材コード：コードチェック(最大13桁)・大小比較チェック
    let shokuzaiCodeMethod = $(searchForm.shokuzaiCodeMethod).filter(":checked").val();
    let $shokuzaiCodeFrom = $(searchForm.shokuzaiCodeFrom);
    let $shokuzaiCodeTo = $(searchForm.shokuzaiCodeTo);
    let $shokuzaiCodeList = $(searchForm.shokuzaiCodeList);
    switch (shokuzaiCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateStringCode($shokuzaiCodeFrom, "企業食材コード", 13)) {
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.validateStringCode($shokuzaiCodeFrom, "企業食材コード", 13)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateStringCode($shokuzaiCodeFrom, "企業食材コードの左の項目", 13)) {
                return false;
            }
            if (!aspit.validateStringCode($shokuzaiCodeTo, "企業食材コードの右の項目", 13)) {
                return false;
            }
            if (!aspit.validateCompareString($shokuzaiCodeFrom, $shokuzaiCodeTo, "企業食材コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            let shokuzaiCodeList = aspit.zenkakuToHankaku($shokuzaiCodeList.val());
            let xArray = shokuzaiCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $shokuzaiCodeList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (let xIdx = 0; xIdx < xArray.length; xIdx++) {
                let xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidStringCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "企業食材コード"));
                        aspit.setFocus($shokuzaiCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 13)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "企業食材コード", "13字数"));
                        aspit.setFocus($shokuzaiCodeList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 200) {
                alert("企業食材コードは200件まで指定可能です");
                aspit.setFocus($shokuzaiCodeList);
                return false;
            }
            $shokuzaiCodeList.val(xArray.join("\n"));
            break;
    }

    //企業食材名称の文字数チェック
    let $shokuzaiName = $("#shokuzaiName");
    if (!aspit.validateMaxLength($shokuzaiName, "企業食材名称", 50)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * loadMeisai用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadMeisai(vObj, vPaginatorName) {
    const xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisai()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
        }
        return;
    }
    //検索実行
    as_loadMeisai(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateRecords").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //スマートフォン用の明細追加可否フラグを初期化
    appendable_loadMeisai = false;
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadMeisai"
        , url: URL_LOAD_MEISAI
        , data: vData
        , success: as_loadMeisai_success
        , error: as_loadMeisai_error
        , complete: as_loadMeisai_complete
    });
}

/**
 * as_loadMeisaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisai").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            //スマートフォン用の明細追加可否フラグを立てる
            appendable_loadMeisai = true;
            //コマンドボタンを表示
            $("#commandUpdateRecords").removeClass("display-none");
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
 * as_loadMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region updateRecords用の関数（更新処理）

/**
 * updateRecordsボタン押下時処理。
 */
function asOnClick_updateRecords() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateRecords()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    as_updateRecords(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateRecords() {
    if (!afValidateMeisai()) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisai() {
    //表示件数データの入力チェック
    let dataCount = $("#selectCount").val() - 0;

    for (let xIdx = 0; xIdx < dataCount; xIdx++) {
        let $conversionMagnification = $("#conversionMagnification_" + xIdx);
        let $conversionFactor = $("#conversionFactor_" + xIdx);
        let $calories = $("#calories_" + xIdx);
        let $protein = $("#protein_" + xIdx);
        let $lipid = $("#lipid_" + xIdx);
        let $carbohydrates = $("#carbohydrates_" + xIdx);
        let $sodium = $("#sodium_" + xIdx);
        let $saltEquivalent_ = $("#saltEquivalent_" + xIdx);

        //変換倍率
        //   ::数値チェック(整数チェック,正数チェック,桁数チェック,範囲チェック)
        if ($conversionMagnification.val()) {
            if (!aspit.validateNumeric($conversionMagnification, "変換倍率", 6, 4, 0)) {
                return false;
            }
        }

        //換算係数
        //   ::数値チェック(整数チェック,正数チェック,桁数チェック,範囲チェック)
        if ($conversionMagnification.val()) {
            if (!aspit.validateNumeric($conversionFactor, "換算係数", 6, 3, 0)) {
                return false;
            }
        }

        //カロリー
        //   ::数値チェック(整数チェック,正数チェック,桁数チェック,範囲チェック)
        if (!aspit.validateNumeric($calories, "カロリー(kcal)", 6, 3, 0)) {
            return false;
        }

        //たんぱく質(
        //   ::数値チェック(整数チェック,正数チェック,桁数チェック,範囲チェック)
        if (!aspit.validateNumeric($protein, "たんぱく質(g)", 6, 3, 0)) {
            return false;
        }

        //脂質
        //   ::数値チェック(整数チェック,正数チェック,桁数チェック,範囲チェック)
        if (!aspit.validateNumeric($lipid, "脂質(g)", 6, 3, 0)) {
            return false;
        }

        //炭水化物
        //   ::数値チェック(整数チェック,正数チェック,桁数チェック,範囲チェック)
        if (!aspit.validateNumeric($carbohydrates, "炭水化物(g)", 6, 3, 0)) {
            return false;
        }

        //ナトリウム
        //   ::数値チェック(整数チェック,正数チェック,桁数チェック,範囲チェック)
        if (!aspit.validateNumeric($sodium, "ナトリウム(mg)", 6, 3, 0)) {
            return false;
        }

        //食塩相当量
        //   ::数値チェック(整数チェック,正数チェック,桁数チェック,範囲チェック)
        if (!aspit.validateNumeric($saltEquivalent_, "食塩相当量(g)", 6, 3, 0)) {
            return false;
        }
    }
    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateRecords(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateRecords").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateRecords"
        , url: URL_UPDATE_RECORDS
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region automaticCalculation用の関数（自動計算処理）

/**
 * 自動計算ボタン押下時処理。
 */
function asOnClick_automaticCalculation() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_automaticCalculation()) {
        return;
    }
    if (!confirm("自動計算を行いますか？")) {
        return;
    }

    //自動計算実行
    $("input[name=selection]:checked").each(function () {
        // 親要素（tr）取得
        let $parentObject = $(this).parents(".row");
        // 計算値取得
        let conversionMagnificationValue = $parentObject.find("input.conversion-magnification").val();
        let conversionFactorValue = $parentObject.find("input.conversion-factor").val();
        let calories_forCalculationValue = $parentObject.find("input.calories-for-calculation").val();
        let protein_forCalculationValue = $parentObject.find("input.protein-for-calculation").val();
        let lipid_forCalculationValue = $parentObject.find("input.lipid-for-calculation").val();
        let carbohydrates_forCalculationValue = $parentObject.find("input.carbohydrates-for-calculation").val();
        let sodium_forCalculationValue = $parentObject.find("input.sodium-for-calculation").val();
        let saltEquivalent_forCalculationValue = $parentObject.find("input.saltEquivalent-for-calculation").val();

        // 各栄養素ごとに計算する（WM_栄養成分計算.「栄養成分名」_計算用　÷　変換倍率 × 換算係数）
        $parentObject.find("input.calories").val(aspit.calculateHasuByDigit(calories_forCalculationValue / conversionMagnificationValue * conversionFactorValue, 3, 1));
        $parentObject.find("input.protein").val(aspit.calculateHasuByDigit(protein_forCalculationValue / conversionMagnificationValue * conversionFactorValue, 3, 1));
        $parentObject.find("input.lipid").val(aspit.calculateHasuByDigit(lipid_forCalculationValue / conversionMagnificationValue * conversionFactorValue, 3, 1));
        $parentObject.find("input.carbohydrates").val(aspit.calculateHasuByDigit(carbohydrates_forCalculationValue / conversionMagnificationValue * conversionFactorValue, 3, 1));
        $parentObject.find("input.sodium").val(aspit.calculateHasuByDigit(sodium_forCalculationValue / conversionMagnificationValue * conversionFactorValue, 3, 1));
        $parentObject.find("input.saltEquivalent").val(aspit.calculateHasuByDigit(saltEquivalent_forCalculationValue / conversionMagnificationValue * conversionFactorValue, 3, 1));
    });

}

/**
 * 自動計算の対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_automaticCalculation() {

    // 「選択」にチェックされているか確認
    if ($("input[name=selection]:checkbox:checked").length > 0) {
        let checkValidate; //入力チェック判定用
        // チェック済み食材のみ入力チェックする
        $("input[name=selection]:checked").each(function () {
            checkValidate = false;
            // 親要素（tr）取得
            let $parentObject = $(this).parents(".row");
            // 値取得
            let $conversionMagnification = $parentObject.find("input.conversion-magnification");
            let $conversionFactor = $parentObject.find("input.conversion-factor");

            //変換倍率
            //   ::必須チェック
            if (!aspit.validateNotEmpty($conversionMagnification, "変換倍率")) {
                return false;
            }
            //   ::数値チェック(整数チェック,正数チェック,桁数チェック,範囲チェック)
            if (!aspit.validateNumeric($conversionMagnification, "変換倍率", 6, 4, 0)) {
                return false;
            }

            //換算係数
            //   ::必須チェック
            if (!aspit.validateNotEmpty($conversionFactor, "換算係数")) {
                return false;
            }
            //   ::数値チェック(整数チェック,正数チェック,桁数チェック,範囲チェック)
            if (!aspit.validateNumeric($conversionFactor, "換算係数", 6, 3, 0)) {
                return false;
            }
            checkValidate = true;  //チェックOK
        });

        //入力チェック判定
        if (!checkValidate) {
            return false;
        }
    } else {
        alert("自動計算を行う食材にチェックを付けてください");
        return false;
    }
    //チェックOK
    return true;
}

//endregion
