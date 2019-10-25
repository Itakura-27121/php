/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_UPDATE: false */

/**
 * 「食材承認ルート設定マスタ」画面用JavaScriptファイル
 *
 * @version Rev 18.12.14 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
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
                asOnClick_update();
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
    $("#search_shoninRoute_header").on("click", function () {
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
    //表示制御
    //更新ボタン
    $("#commandUpdate").removeClass("display-none");
    //セレクトボックス初期化処理
    aspit.closeLoadingWait();
    //初回表示時は自動検索処理を行う
    asOnClickSearchExecute();
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 */
function afConfirmForPageClosing() { // jshint ignore:line
    //明細部変更チェック
    return afValidate_changeLoadMeisai();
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
        $("#shoninRoute_search_on").show();
        $("#shoninRoute_search_off").hide();
    } else if (!xSwitch) {
        $("#shoninRoute_search_on").hide();
        $("#shoninRoute_search_off").show();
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

/**
 * 明細部変更チェック。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_changeLoadMeisai() {
    var changeFlag = false;
    $("input:checkbox[name='relationSetting']").each(function () {
        var routeCode = $(this).prop("id").replace("relationSetting", "");
        //現在の関連付け設定
        var nowRelationSetting = ($(this).prop("checked") ? "1" : "0");
        //変更前の関連付け設定
        var defaultRelationSetting = $("#defaultRelationSetting" + routeCode).val();

        if (defaultRelationSetting !== nowRelationSetting) {
            changeFlag = true;
        }
    });
    //現在の初期値設定
    var nowInitialValue = $("input[name='initialValue']:checked").val();
    //変更前の初期値設定
    var defaultInitialValue = $("#defaultInitialValue").val();
    if (defaultInitialValue !== nowInitialValue) {
        changeFlag = true;
    }

    if (changeFlag) {
        if (!confirm("選択内容が破棄されますが、よろしいですか？")) {
            return false;
        }
    }
    //チェックOK
    return true;
}

//endregion

//region loadMeisai用の関数

/**
 * 検索ボタン押下時処理。
 */
function asOnClickSearchExecute() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    //明細部変更チェック
    if (!afValidate_changeLoadMeisai()) {
        return;
    }
    //入力検索条件を検証する
    if (!afValidate_loadMeisai()) {
        return;
    }
    isModified_meisaiForm = false;

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //食材承認ルートコード：コードチェック(最大4桁)
    var $shoninRouteCodeFrom = $(searchForm.shoninRouteCodeFrom);
    var $shoninRouteCodeTo = $(searchForm.shoninRouteCodeTo);
    if (!aspit.validateNumericCode1($shoninRouteCodeFrom, "食材承認ルートコード", 4)) {
        return false;
    }
    if (!aspit.validateNumericCode1($shoninRouteCodeTo, "食材承認ルートコード", 4)) {
        return false;
    }
    //食材承認担当コード:大小比較チェック
    if (!aspit.validateCompareNumeric($shoninRouteCodeFrom, $shoninRouteCodeTo, "食材承認ルートコード")) {
        return false;
    }
    //食材承認担当名：最大長チェック
    var $shoninRouteName = $(searchForm.shoninRouteName);
    if (!aspit.validateMaxLength($shoninRouteName, "食材承認ルート名", 80)) {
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
    //必要ならば、コマンドボタンを非表示
    $("#commandUpdate").addClass("display-none");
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
            //必要ならば、コマンドボタンを表示
            $("#commandUpdate").removeClass("display-none");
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

//region update用の関数

/**
 * updateボタン押下時処理。
 */
function asOnClick_update() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    var meisaiShoninRouteCodeList = [];
    var insertRouteCodeList = [];
    var insertInitialValueList = [];

    $("input:checkbox[name='relationSetting']").each(function () {
        var routeCode = $(this).prop("id").replace("relationSetting", "");
        //明細に表示されているﾙｰﾄCD
        meisaiShoninRouteCodeList.push(routeCode);

        if ($(this).prop("checked")) {
            //登録対象のﾙｰﾄCD
            insertRouteCodeList.push(routeCode);
            //登録対象の初期値区分
            insertInitialValueList.push($("#initialvalue-" + routeCode).prop("checked") ? "1" : "0");
        }
    });

    //初期値設定されているデータのﾙｰﾄCD
    var nowInitialRouteCode = $("input[name='initialValue']:checked").val();

    //入力内容を検証する
    if (!afValidate_update()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    var xMergeData = [
        {"name": "meisaiShoninRouteCodeList", "value": meisaiShoninRouteCodeList.join(",")},
        {"name": "insertRouteCodeList", "value": insertRouteCodeList.join(",")},
        {"name": "insertInitialValueList", "value": insertInitialValueList.join(",")},
        {"name": "nowInitialRouteCode", "value": nowInitialRouteCode},
        {"name": "shiiresakiCode", "value": $("#hidShiiresakiCode").val()}
    ];

    //更新実行
    as_update(aspit.getFormData(meisaiForm, xMergeData, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_update() {

    //チェックされている初期値ラジオボタン
    var checkedInitialValue = $("#detailTable_loadMeisai input[name='initialValue']:checked");

    if ($("#detailTable_loadMeisai input[name='relationSetting']:checked").length > 0 || $("#hiddenOtherRelationSettingFlag").val() === "1") {
        //関連付け設定にチェック有または表示外に関連付け設定がある
        if (checkedInitialValue.length <= 0) {
            //表示内初期値選択無し
            if ($("#hiddenOtherInitialValueSettingFlag").val() === "0") {
                //表示外に初期値区分設定がない
                alert("初期値が設定されていません。");
                return false;
            }
        } else if (!$("#relationSetting" + checkedInitialValue.val()).prop("checked")) {
            //初期値選択している関連付け設定にチェックがない
            alert("関連付け設定の無いルートコードに初期値が設定されています。");
            checkedInitialValue.focus();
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
function as_update(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    $("#commandUpdate").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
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
