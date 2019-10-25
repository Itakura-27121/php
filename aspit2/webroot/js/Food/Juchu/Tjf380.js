/*global formBackToMenu: false */
/*global searchForm: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global URL_LOAD_VIEW02: false */
/*global tjf390Form: false */
/*global URL_BLANK: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 */

/**
 * 「発注締状況一覧」画面用JavaScriptファイル
 *
 *
 * @version Rev 17.12.19 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */

//DateObj
var dateRangeDateFrom;
var dateRangeDateTo;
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
 * @version Rev 17.12.19 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
function afOnloadOnce() { // jshint ignore:line
    if (!$("#criteriaTable").length) {
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button", function () {
        $(".text-button, .image-button").prop("disabled", true);
        switch (this.id) {
            case "commandBackToMenu":
                //メニューに戻る（コマンドリスト）
                if (aspit.isFunction(afConfirmForPageClosing) && !afConfirmForPageClosing()) {
                    break;
                }
                formBackToMenu.submit();
                break;
            case "commandClose":
                //閉じる（コマンドリスト）
                window.close();
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                aspit.toggleSearchBlock();
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "img_rangeDateFrom_calender":
                //日付範囲(From)（抽出条件コンテンツ・カレンダー） '%>
                dateRangeDateFrom.openCalendar();
                break;
            case "img_rangeDateTo_calender":
                //日付範囲(To)（抽出条件コンテンツ・カレンダー） '%>
                dateRangeDateTo.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClickSearchExecute();
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * DateObj取得
     */
    dateRangeDateFrom = aspit.getDateObj("rangeDateFrom", "日付範囲(From)");
    dateRangeDateFrom.minYear = MIN_YEAR;
    dateRangeDateFrom.maxYear = MAX_YEAR;
    dateRangeDateTo = aspit.getDateObj("rangeDateTo", "日付範囲(To)");
    dateRangeDateTo.minYear = MIN_YEAR;
    dateRangeDateTo.maxYear = MAX_YEAR;
    dateRangeDateFrom.layerLevel = 1;
    dateRangeDateFrom.choiceCallback = asChangeRangeDate;

    /*--------------------
     * 検索フォームイベント割り当て
     */
    // 検索フォーム：日付範囲
    $(document).on("change", "#rangeDateFrom_Y, #rangeDateFrom_M, #rangeDateFrom_D", asChangeRangeDate);
    $(document).on("change", "#rangeDateTo_Y, #rangeDateTo_M, #rangeDateTo_D", asChangeRangeDate);

    // 「全選択」/「全選択解除」ボタン押下
    $(document).on("click", "#selectAll, #selectAllCancel", function () {
        $("#weekdayCriteria").find("input[type='checkbox']").prop("checked", (this.id === "selectAll"));
    });

    /*--------------------
     * 明細部イベント割り当て
     */

    var windowTJF390;
    // 「処理中」/「済」リンク押下
    $(document).on("click", "#detailTableTJF380 .link-to-tjf390-processing,#detailTableTJF380 .link-to-tjf390-processed", function () {
        // 引数を渡してTJF390画面をポップアップ表示する  [POST]
        // 引数：セッション利用区分、発注日(yyyy/mm/dd）、締時間（hh:mm）、締処理フラグ（1[処理中] or 9[済]）
        var xOption = "channelmode=1,scrollbars=1,resizable=1";
        windowTJF390 = window.open(URL_BLANK, "TJF390", xOption);
        // 引数：発注日(yyyy/mm/dd）
        $("#hacchuDate").val($(this).find(".hacchuDate").val());
        // 引数：締時間（hh:mm）
        $("#shimeTime").val($(this).find(".shimeTime").val());
        // 引数：締処理フラグ（1[処理中] or 9[済]）
        $("#shimeStatus").val($(this).find(".shimeStatus").val());
        tjf390Form.submit();
    });
    // TJF380の画面を閉じるときにTJF390の画面も閉じる
    $(window).on("unload", function () {
        if (windowTJF390) {
            windowTJF390.close();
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
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version Rev 17.12.19 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }
    //表示制御
    aspit.toggleSearchBlock(true);
    asChangeRangeDate();
    if (vResetFlg) {
        aspit.closeLoadingWait();
    } else {
        //検索実行
        asSearchMeisai(aspit.getFormData(searchForm, null, null));
    }
}

//----- 以下、画面固有関数
/**
 * 検索実行ボタン押下時処理。
 *
 * @version Rev 17.12.19 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
function asOnClickSearchExecute() {
    //一番上にスクロールさせる
    // noinspection JSValidateTypes
    $(window).scrollTop(0);

    //入力検索条件を検証する
    if (!afValidateSearchForm()) {
        return;
    }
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
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 17.12.19 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
function afValidateSearchForm() {
    //日付：日付妥当性チェック・未来日チェック・大小比較チェック
    if (!aspit.validateDateByPrefix("rangeDateFrom", "日付(開始)", false, true)) {
        return false;
    }
    if (!aspit.validateDateByPrefix("rangeDateTo", "日付(終了)", false, true)) {
        return false;
    }
    if (!aspit.validateCompareDateByPrefix("rangeDateFrom", "rangeDateTo", "日付")) {
        return false;
    }
    // 曜日チェックボックスが1つ以上チェックされていること
    if ($("#weekdayCriteria").find("input[type='checkbox']:checked").size() === 0) {
        alert("1つ以上曜日を選択してください。");
        return false;
    }
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 17.12.19 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
function asSearchMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#commandUpdate").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "asSearchMeisai"
        , url: URL_LOAD_VIEW02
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
 * @version Rev 17.12.19 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
function asSearchMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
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
 * @version Rev 17.12.19 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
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
 * @version Rev 17.12.19 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
function asSearchMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 日付範囲指定の変更時処理。
 *
 * @version Rev 17.12.19 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
function asChangeRangeDate() {
    dateRangeDateFrom.setWeekName();
    dateRangeDateTo.setWeekName();
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 17.12.19 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 17.12.19 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

