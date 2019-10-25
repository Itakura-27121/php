/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global URL_UPDATE: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_DELETE: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} protoCodeFrom
 * @property {Object} protoCodeTo
 * @property {Object} protoCodeList
 * @property {Object} protoCodeMethod
 * @property {Object} pageLimit
 */

/**
 * 「食材承認ルート登録」画面用JavaScriptファイル
 *
 * @version Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */

//DateObj
//編集フラグ
var isModified_meisaiForm;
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
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandUpdate":
                //更新（コマンドリスト）
                asOnClick_update("update");
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClickSearchExecute();
                break;
            case "commandDelete":
                //削除（コマンドリスト）
                asOnClickDeleteData();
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
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    /*--------------------
     * 検索レイヤ表示用
     */

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //クリアボタン・押下時処理
    $("#actionClear").on("click", function () {
        if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
            searchForm.reset();
        }
    });
    //関連付けユーザ情報検索ヘッダ部押下処理
    $("#search_shonintanto_header").on("click", function () {
        //検索条件の開閉（抽出条件コンテンツ）
        if (aspit.isSmartphone()) {
            asToggleSearchBlock(false);
        } else {
            asToggleSearchBlock();
        }
    });

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部フォーム：食材承認ルート設定選択時
    $(document).on("change", "#detailTable_loadMeisai .shonin-route-setting", function () {
        //入力チェック
        if (!afValidate_shoninRouteSetting($(this))) {
            //チェックNG：チェンジイベントをキャンセル
            var beforeValue = $(this).find("[name='defaultRouteSetting']").val();
            $(this).find("input[type='radio']").attr("checked", false);
            $(this).find("input[type='radio'][value='" + beforeValue + "']").prop("checked", true);
        } else {
            //チェックOK
            $(this).find("[name='defaultRouteSetting']").val($(this).find("input[type='radio']:checked").val());
        }
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input, #meisaiForm select", function () {
        isModified_meisaiForm = true;
    });

    //ヘッダ固定
    $(window).scroll(function () {
        var $detailTable = $("#detailTable_loadMeisai");
        if ($detailTable.length) {
            var detailTableTop = $detailTable.offset().top - 90;
            var offsetWidth = jQuery(window).scrollLeft();
            if (jQuery(window).scrollTop() > detailTableTop) {
                $("#detailHeaderContainer").css({"left": -offsetWidth}).show();
            } else {
                $("#detailHeaderContainer").hide();
            }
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
        searchForm.reset();
    }
    //セレクトボックス初期化処理
    aspit.closeLoadingWait();
    //検索（要求部その他）
    asOnClickSearchExecute();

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
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock(vFlg) {
    if (aspit.isSmartphone()) {
        $("#criteriaArea, #requestAdditionContainer").toggle(vFlg);
        $("#commandToggleCriteria").toggleClass("display-none", vFlg);
        if (vFlg) {
            aspit.scrollTop();
        }
    } else {
        asToggleTargetBlock($(".search-group-content"), vFlg);
    }
}

/**
 * ブロックの表示切替処理。
 *
 * aspit.toggleTargetBlock($target, buttonName, $buttonText, $buttonSymbol, vFlg)
 *
 * @param {object} $target
 * @param {*}      [vFlg]  true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleTargetBlock($target, vFlg) {
    var xSwitch;
    if (typeof vFlg === "boolean") {
        xSwitch = vFlg;
    } else {
        xSwitch = ($target.css("display") !== "block");
    }
    //検索部の表示を切り替え
    $target.toggle(xSwitch);
    //ボタン部分を切り替え
    if (xSwitch) {
        $("#shonintanto_search_on").show();
        $("#shonintanto_search_off").hide();
    } else if (!xSwitch) {
        $("#shonintanto_search_on").hide();
        $("#shonintanto_search_off").show();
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

//region update用の関数

/**
 * updateボタン押下時処理。
 */
function asOnClick_update(clickButton) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    isModified_meisaiForm = false;
    var deleteList = [];
    var insertShonintantoCode1 = "";
    var insertShonintantoCode2 = "";
    var routeSetting1Flag = "0";
    var routeSetting2Flag = "0";

    $(".deleteFlag:checked").each(function () {
        var ChangeFlag = false;
        var xId = $(this).prop("name").replace("routeSetting", "");
        var nowRouteSetting = $(this).val();
        //変更前の設定
        var defaultRouteSetting = $("#initialRouteSetting" + xId).val();

        if (defaultRouteSetting !== nowRouteSetting) {
            if (defaultRouteSetting !== "9") {
                //削除対象の承認担当コードリスト
                deleteList.push($("#shonintantoCode" + xId).val());
            }
            ChangeFlag = true;
        }
        if (nowRouteSetting === "1") {
            routeSetting1Flag = "1";
            if (ChangeFlag) {
                //登録対象(1段階設定)の承認担当コード
                insertShonintantoCode1 = $("#shonintantoCode" + xId).val();
            }
        } else if (nowRouteSetting === "2") {
            routeSetting2Flag = "1";
            if (ChangeFlag) {
                //登録対象(2段階設定)の承認担当コード
                insertShonintantoCode2 = $("#shonintantoCode" + xId).val();
            }
        }

    });
    if (clickButton === "search" && (deleteList[0] != null || insertShonintantoCode1 !== "" || insertShonintantoCode2 !== "")) {
        if (!confirm("選択内容が変更されています。選択内容を更新後に検索実行しますがよろしいですか？")) {
            return;
        }
    } else if (clickButton === "search") {
        return;
    }
    //入力内容を検証する
    if (!afValidate_update()) {
        return;
    }
    if (clickButton === "update" && !confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    var xMergeData = [
        {"name": "deleteList", "value": deleteList.join(",")},
        {"name": "insertShonintantoCode1", "value": insertShonintantoCode1},
        {"name": "insertShonintantoCode2", "value": insertShonintantoCode2},
        {"name": "routeSetting1Flag", "value": routeSetting1Flag},
        {"name": "routeSetting2Flag", "value": routeSetting2Flag},
        {"name": "otherRouteSettingFlag1", "value": $("#hiddenOtherRouteSettingFlag1").val()},
        {"name": "inputShoninRouteCode", "value": $("#inputShoninRouteCode").val()},
        {"name": "shoninRouteName", "value": $("#shoninRouteName").val()},
        {"name": "initialShoninRouteCode", "value": $("#initialShoninRouteCode").val()}
    ];

    //更新実行
    as_update(aspit.getFormData(searchForm, xMergeData, null), clickButton);
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_update() {
    //引継ぎ値の食材承認ルートコード
    var $takeoverShoninRouteCode = $("#initialShoninRouteCode").val();
    if (!$takeoverShoninRouteCode) {
        //登録モードのみ
        //食材承認ルートコード：必須チェック
        var $inputShoninRouteCD = $("#inputShoninRouteCode");
        if (!aspit.validateNotEmpty($inputShoninRouteCD, "食材承認ルートコード")) {
            return false;
        }
        //食材承認ルートコード：コード判定
        if (!aspit.validateNumericCode1($inputShoninRouteCD, "食材承認ルートコード", 4)) {
            return false;
        }
    }

    //食材承認ルート名：必須チェック
    var $inputShoninRouteName = $("#shoninRouteName");
    if (!aspit.validateNotEmpty($inputShoninRouteName, "食材承認ルート名")) {
        return false;
    }
    //食材承認ルート名：最大長チェック
    if (!aspit.validateMaxLength($inputShoninRouteName, "食材承認ルート名", 40)) {
        return false;
    }
    //食材設定済み件数
    var $foodSettingNumber = $("#FoodSettingNumber").val();
    //仕入先ルート設定有無
    var $shiiresakiRouteSettingFlag = $("#hiddenShiiresakiRouteSettingFlag").val();
    //表示外1段階設定フラグ
    var $otherRouteSettingFlag1 = $("#hiddenOtherRouteSettingFlag1").val();
    //食材承認ルート設定ラジオボタン(1段階/設定)
    var checkedRoute1 = $("#detailTable_loadMeisai input[type='radio'][value='1']:checked");

    if ($otherRouteSettingFlag1 === "0" && checkedRoute1.length === 0) {
        //承認担当未選択チェック
        if ($foodSettingNumber > 0) {
            alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "関連付ける食材承認担当") + "\n（既に食材マスタにルート設定されているため、食材承認担当の設定を外すことはできません。）");
            return false;
        } else if ($shiiresakiRouteSettingFlag === "1") {
            alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "関連付ける食材承認担当") + "\n（既に仕入先ルート設定に設定されているため、食材承認担当の設定を外すことはできません。）");
            return false;
        }
    }

    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 * @param clickButton 押下されたボタン
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_update(vData, clickButton) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#commandUpdate , #commandDelete , #search_shonintanto").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_update"
        , url: URL_UPDATE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (clickButton === "update") {
                asShowMainMessage(json.resultMessage);
                if ($("#initialShoninRouteCode").val() !== "") {
                    $("#search_shonintanto").removeClass("display-none");
                }
            } else if (clickButton === "search") {
                $("#initialShoninRouteCode").val($("#inputShoninRouteCode").val());
                //処理待ち画像表示
                aspit.openLoadingWait();
                searchForm.submit();
            }
            //tmfl60の検索実行
            var tmfl60Window = window.opener;
            var showMeisaiFlag = tmfl60Window.$("#showMeisaiFlag").val();
            if (showMeisaiFlag === "1") {
                tmfl60Window.$("#actionSearch").trigger("click");
            }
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

//region loadMeisai用の関数

/**
 * 検索実行ボタン押下時処理。
 */
function asOnClickSearchExecute() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadMeisai()) {
        return;
    }
    isModified_meisaiForm = false;
    asOnClick_update("search");

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //食材承認担当コード：コードチェック(最大4桁)
    var $shonintantoCodeFrom = $(searchForm.shonintantoCodeFrom);
    var $shonintantoCodeTo = $(searchForm.shonintantoCodeTo);
    if (!aspit.validateNumericCode1($shonintantoCodeFrom, "食材承認担当コード", 4)) {
        return false;
    }
    if (!aspit.validateNumericCode1($shonintantoCodeTo, "食材承認担当コード", 4)) {
        return false;
    }
    //食材承認担当コード:大小比較チェック
    if (!aspit.validateCompareNumeric($shonintantoCodeFrom, $shonintantoCodeTo, "食材承認担当コード")) {
        return false;
    }
    //食材承認担当名：最大長チェック
    var $shonintantoName = $(searchForm.shonintantoName);
    if (!aspit.validateMaxLength($shonintantoName, "食材承認担当名", 40)) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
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
            $("#commandUpdate , #commandDelete").removeClass("display-none");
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

/**
 * as_loadMeisai「食材承認ルート設定」ラジオボタン押下時処理。
 */
function afValidate_shoninRouteSetting(vObj) {
    //食材承認ルート使用有無
    var MasterShoninRouteSetting = $("#hiddenMasterShoninRouteSetting").val();
    var OtherRouteSettingFlag1 = $("#hiddenOtherRouteSettingFlag1").val();
    var checkedRoute1 = $("#detailTable_loadMeisai input[type='radio'][value='1']:checked");

    var nowChecked = vObj.find("input[type='radio']:checked").val();

    if (MasterShoninRouteSetting === "1") {
        if (OtherRouteSettingFlag1 === "1" || checkedRoute1.length >= 2) {
            alert("既に設定されています。");
            return false;
        }
    } else {
        var OtherRouteSettingFlag2 = $("#hiddenOtherRouteSettingFlag2").val();
        var checkedRoute2 = $("#detailTable_loadMeisai input[type='radio'][value='2']:checked");

        if (nowChecked === "1" && (OtherRouteSettingFlag1 === "1" || checkedRoute1.length >= 2)) {
            //表示外一段階設定フラグ = 1 または 他の行の 1段階にチェックが存在する
            alert("１段階目は既に設定されています。");
            return false;
        } else if (OtherRouteSettingFlag2 === "1" || checkedRoute2.length >= 2) {
            //表示外二段階設定フラグ = 1 または 他の行の 2段階にチェックが存在する
            alert("２段階目は既に設定されています。");
            return false;
        } else if ((OtherRouteSettingFlag1 === "0" && checkedRoute1.length <= 0) && (OtherRouteSettingFlag2 === "1" || checkedRoute2.length === 1)) {
            //1段階が設定されていないかつ2段階目が設定されている
            if (nowChecked === "9") {
                //1段階のチェックを外した時
                alert("２段階目が設定されています。");
                return false;
            } else {
                //2段階にチェックを入れた時
                alert("１段階目が設定されていません。");
                return false;
            }
        }
    }
    return true;
}

//endregion

//region delete用の関数

/**
 * 削除ボタン押下時処理。
 */
function asOnClickDeleteData() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    // if (isModified_meisaiForm) {
    if (!confirm("削除します。よろしいですか？")) {
        return;
    }
    isModified_meisaiForm = false;
    var xMergeData = [
        {"name": "inputShoninRouteCode", "value": $("#inputShoninRouteCode").val()}
    ];
    //削除実行
    asDeleteData(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asDeleteData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#commandDelete , #commandUpdate , #search_shonintanto").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asDeleteData"
        , url: URL_DELETE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
            if (json.resultCode === CODE_DELETE_SUCCESSFUL) {
                //tmfl60の検索実行
                var tmfl60Window = window.opener;
                var showMeisaiFlag = tmfl60Window.$("#showMeisaiFlag").val();
                if (showMeisaiFlag === "1") {
                    tmfl60Window.$("#actionSearch").trigger("click");
                }
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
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

