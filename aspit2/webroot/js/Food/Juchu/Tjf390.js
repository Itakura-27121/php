/*global searchForm: false */
/*global URL_LOAD_VIEW02: false */
/*global URL_LOAD_VIEW03: false */
/*global downloadFileForm: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} workUserType
 * @property {Object} shimeSituation
 * @property {Object} displayContent
 *
 *ダウンロードファイルフォームの要素定義
 *
 * @typedef {Object} downloadFileForm
 * @property {Object} shimeSituation
 * @property {Object} displayContent
 */

/**
 * 「発注締詳細情報」画面用JavaScriptファイル
 *
 *
 * @version Rev 17.12.20 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */

//編集フラグ
var isModified_meisaiForm;

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 17.12.20 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
function afOnloadOnce() { // jshint ignore:line
    if (!$("#criteriaTable").length) {
        // エラー画面では、閉じるボタンのみ有効
        $("#commandClose").click(function () {
            window.close();
        });
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button", function () {
        $(".text-button, .image-button").prop("disabled", true);
        switch (this.id) {
            case "commandDownload":
                // 最新情報DL（コマンドリスト）
                asOnClickDownload();
                break;
            case "commandClose":
                // 閉じる（コマンドリスト）
                window.close();
                break;
            case "actionSearch":
                // 検索（要求部その他）
                asOnClickSearchExecute();
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button").prop("disabled", false);
        }, 100);
    });
    return true;
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @param vResetFlg リセット時のみtrue
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version Rev 17.12.19 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
function asInitialize(vResetFlg) { // jshint ignore:line
    //表示制御
    aspit.toggleSearchBlock(true);
    //検索実行
    asSearchMeisai(aspit.getFormData(searchForm, null, null));
}

//----- 以下、画面固有関数
/**
 * 検索実行ボタン押下時処理。
 *
 * @version Rev 17.12.20 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
function asOnClickSearchExecute() {
    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);

    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //検索実行
    asSearchMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 17.12.20 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
function asSearchMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    var url;
    if (searchForm.workUserType.value === "2") {
        //仕入先の場合
        url = URL_LOAD_VIEW02;
    } else {
        //管理者の場合
        url = URL_LOAD_VIEW03;
    }
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "asSearchMeisai"
        , url: url
        , data: vData
        , success: asSearchMeisai_success
        , error: asSearchMeisai_error
        , complete: asSearchMeisai_complete
    });
}

/**
 * asSearchMeisaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 17.12.20 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
function asSearchMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode").val() - 0) {
        case CODE_SUCCESSFUL:
            // 明細Divを表示
            $("#resultContainer").show();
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
 * asSearchMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 17.12.20 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
function asSearchMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * asSearchMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 17.12.20 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
function asSearchMeisai_complete(responseText, textStatus, jqXHR) {
    //「再表示」/「検索」ボタンの表示制御
    if ($("#displayControlActionSearch").val() === "1") {
        $("#actionSearch").removeClass("display-none");
    } else {
        $("#actionSearch").addClass("display-none");
    }
    //「最新情報DL」ボタンの表示制御
    if ($("#displayControlDownload").val() === "1") {
        $("#commandDownload").removeClass("display-none");
    } else {
        $("#commandDownload").addClass("display-none");
    }
    //検索条件入力部表示化(※TJF390は検索部を常に表示する)
    aspit.toggleSearchBlock(true);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 最新情報DLボタン押下時処理。
 *
 * @version Rev 17.12.20 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
function asOnClickDownload() {
    //一番上にスクロールさせる
    // noinspection JSValidateTypes
    $(window).scrollTop(0);

    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //最新情報DL
    downloadFileForm.shimeSituation.value = $(searchForm.shimeSituation).filter(":checked").val();
    downloadFileForm.displayContent.value = $(searchForm.displayContent).filter(":checked").val();
    downloadFileForm.submit();
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 17.12.20 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 17.12.20 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

