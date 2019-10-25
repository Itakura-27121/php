/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global URL_LOAD_MEISAI: false */

/**
 * 「原価分析設定マスタ」画面用JavaScriptファイル
 *
 * @version Rev 19.7.5   No.19_010 営業日報売上と、メニューグループの差異解消(s-891) 新規作成 by 廣瀬
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} groupCodeFrom
 * @property {Object} groupCodeTo
 * @property {Object} groupCodeMethod
 * @property {Object} groupName
 * @property {Object} pageLimit
 */

// ポップアップウィンドウ
var windowTmfm21;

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
            case "commandOpenWindowTmfm21":
                //ポップアップ（コマンドリスト）
                openWindowTmfm21(0);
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
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=groupCodeMethod]", asChangeGroupCodeMethod);

    /*--------------------
     * 明細部イベント割り当て
     */
    //ポップアップ（リンクテキスト）
    $(document).on("click", "span.link-text", function () {
        openWindowTmfm21($(this).data("code"));
    });

    //TMFM20の画面を閉じるときにTMFM21の画面も閉じる
    $(window).on("unload", function () {
        if (windowTmfm21) {
            windowTmfm21.close();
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
    //クッキー値の適用
    $("input[name=groupCodeMethod]").val([aspit.loadCookie("groupCodeMethod", 4)]);
    //表示制御
    asToggleSearchBlock(true);
    asChangeGroupCodeMethod();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandOpenWindowTmfm21,#commandDummy").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    aspit.closeLoadingWait();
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
 * コード・指定方法の変更時処理。
 */
function asChangeGroupCodeMethod() {
    var $groupCodeRangeArea = $("#groupCodeRangeArea");
    switch ($(searchForm.groupCodeMethod).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.groupCodeFrom).prop("disabled", false);
            $(searchForm.groupCodeTo).prop("disabled", true);
            $groupCodeRangeArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.groupCodeFrom).prop("disabled", false);
            $(searchForm.groupCodeTo).prop("disabled", false);
            $groupCodeRangeArea.show();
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

//region loadMeisai用の関数（原価分析設定明細画面）

/**
 * loadMeisaiボタン押下時処理。
 */
function asOnClick_loadMeisai() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //分析グループCDを半角に変換
    aspit.modifyZenkakuToHankaku($(searchForm.groupCodeFrom));
    aspit.modifyZenkakuToHankaku($(searchForm.groupCodeTo));

    //入力検索条件を検証する
    if (!afValidate_loadMeisai()) {
        return;
    }

    //クッキー値保存
    aspit.saveCookie("groupCodeMethod", $(searchForm.groupCodeMethod).filter(":checked").val());

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    var groupCodeMethod = $(searchForm.groupCodeMethod).filter(":checked").val();
    var $groupCodeFrom = $(searchForm.groupCodeFrom);
    var $groupCodeTo = $(searchForm.groupCodeTo);
    var $groupName = $("#groupName");

    //コード：数値チェック(最大2桁), 最小値チェック(1), 最大値チェック(6), 大小比較チェック
    switch (groupCodeMethod) {
        case "1":
            //値指定の場合
            if (!aspit.validateNumeric($groupCodeFrom, "分析グループコード", 2, 0, 1, 6)) {
                return false;
            }
            break;
        case "4":
            //範囲指定の場合
            if (!aspit.validateNumeric($groupCodeFrom, "分析グループコード(開始)", 2, 0, 1, 6)) {
                return false;
            }
            if (!aspit.validateNumeric($groupCodeTo, "分析グループコード(終了)", 2, 0, 1, 6)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($groupCodeFrom, $groupCodeTo, "分析グループコード")) {
                return false;
            }
            break;
    }

    //名称：最大長チェック(最大20Byte)
    if ($groupName.length) {
        if (!aspit.validateMaxLength($groupName, "分析グループ名称", 20)) {
            return false;
        }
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
    var showMeisaiFlag = false; //明細表示フラグ
    switch ($("#resultCode_loadMeisai").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            showMeisaiFlag = true;
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            showMeisaiFlag = false;
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            showMeisaiFlag = false;
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            showMeisaiFlag = false;
            break;
    }
    $("#showMeisaiFlag").val(showMeisaiFlag);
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

//region openWindowTmfm21用の関数（tmfm21のポップアップ）

/**
 * 原価分析グループ登録画面表示処理。
 *
 * @param groupCode 登録画面に渡す分析グループコード情報
 */
function openWindowTmfm21(groupCode) {
    if (windowTmfm21 != null && !windowTmfm21.closed) {
        windowTmfm21.close();
    }

    $(openWindowTmfm21Form.groupCode).val(groupCode);

    windowTmfm21 = aspit.openWindow("", "windowTmfm21", 1100, 600);

    openWindowTmfm21Form.submit();
}

//endregion
