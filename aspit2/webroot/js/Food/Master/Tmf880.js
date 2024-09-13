/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global layerForm_loadLayerSingle: false */
/*global layerForm_loadLayerMultiple: false */
/*global gotoTmrc00Form: false */
/*global backToPrePageForm: false */

/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_CALENDER: false */
/*global URL_LOAD_SELECTION: false */
/*global URL_GET_VALIDATION_DELETE_MEISAI: false */
/*global URL_GET_VALIDATION_UPDATE_SINGLE: false */
/*global URL_GET_VALIDATION_DELETE_SINGLE: false */
/*global URL_GET_VALIDATION_UPDATE_MULTIPLE: false */
/*global URL_DELETE_MEISAI: false */
/*global URL_UPDATE_SINGLE: false */
/*global URL_DELETE_SINGLE: false */
/*global URL_UPDATE_MULTIPLE: false */
/*global URL_LOAD_LAYER_SINGLE: false */
/*global URL_LOAD_LAYER_MULTIPLE: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。

/**
 * 「配送・締時間設定(臨時)」画面用JavaScriptファイル
 *
 * @version  Rev 24.9.9   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */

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

//DateObj
let targetDateObj;
//編集フラグ
let isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
let dfd_eigyosho;
let dfd_kigyo;
let dfd_tenpo;
let dfd_haisouPattern;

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
        //TODO: エラー画面で必要な処理がある場合ここに実装が必要です。
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        //TODO: 上記の「.prop("disabled", true)」ボタン連打対応している
        //TODO: ボタン押下イベントを独自で追加すると連打対応がされないため、基本的にボタン押下イベントはここに追加する事
        switch (this.id) {
            case "commandGotoTmrc00":
                //画面遷移（コマンドリスト）
                asOnClick_gotoTmrc00();
                break;
            case "commandGotoBackUrl":
                //画面遷移（コマンドリスト）
                asOnClick_gotoBackUrl();
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                asToggleSearchBlock();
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
            case "img_targetDate_calender":
                //対象期間（カレンダー）
                targetDateObj.openCalendar();
                break;
            case "actionCheckCalender_loadMeisai":
                //カレンダー：全選択
                aspit.log("未実装");
                break;
            case "actionUncheckCalender_loadMeisai":
                //カレンダー：全選択解除
                aspit.log("未実装");
                break;
            case "actionPagingPrev6_loadMeisai":
                //カレンダー：6週前へ
                asStartPaginationCalender_loadMeisai(-6);
                break;
            case "actionPagingPrev1_loadMeisai":
                //カレンダー：1週前へ
                asStartPaginationCalender_loadMeisai(-1);
                break;
            case "actionPagingNext1_loadMeisai":
                //カレンダー：1週後へ
                asStartPaginationCalender_loadMeisai(1);
                break;
            case "actionPagingNext6_loadMeisai":
                //カレンダー：6週後へ
                asStartPaginationCalender_loadMeisai(6);
                break;
            case "actionCheckSelection_loadMeisai":
                //設定対象選択：全選択
                aspit.log("未実装");
                break;
            case "actionUncheckSelection_loadMeisai":
                //設定対象選択：全選択解除
                aspit.log("未実装");
                break;
            case "actionFilter_loadMeisai":
                //明細画面：選択日で設定を絞り込み
                aspit.log("未実装");
                break;
            case "actionReset_loadMeisai":
                //明細画面：検索実行直後の明細表示
                aspit.log("未実装");
                break;
            case "actionLoadLayer_loadMeisai":
                //明細画面：休日・追加配送・締時間設定
                asOnClick_loadLayer();
                break;
            case "actionDelete_loadMeisai":
                //明細画面：設定削除
                aspit.log("未実装");
                break;
            case "actionUpdate_loadLayerSingle":
                //個別設定レイヤ：更新
                aspit.log("未実装");
                break;
            case "actionDelete_loadLayerSingle":
                //個別設定レイヤ：設定削除
                aspit.log("未実装");
                break;
            case "actionCheckSelection_loadLayerMultiple":
                //設定対象選択：全選択
                aspit.log("未実装");
                break;
            case "actionUncheckSelection_loadLayerMultiple":
                //設定対象選択：全選択解除
                aspit.log("未実装");
                break;
            case "actionCheckCalender_loadLayerMultiple":
                //カレンダー：全選択
                aspit.log("未実装");
                break;
            case "actionUncheckCalender_loadLayerMultiple":
                //カレンダー：全選択解除
                aspit.log("未実装");
                break;
            case "actionPagingPrev6_loadLayerMultiple":
                //カレンダー：6週前へ
                asStartPaginationCalender_loadLayerMultiple(-6);
                break;
            case "actionPagingPrev1_loadLayerMultiple":
                //カレンダー：1週前へ
                asStartPaginationCalender_loadLayerMultiple(-1);
                break;
            case "actionPagingNext1_loadLayerMultiple":
                //カレンダー：1週後へ
                asStartPaginationCalender_loadLayerMultiple(1);
                break;
            case "actionPagingNext6_loadLayerMultiple":
                //カレンダー：6週後へ
                asStartPaginationCalender_loadLayerMultiple(6);
                break;
            case "actionConfirm_loadLayerMultiple":
                //一括設定レイヤ：更新確認
                aspit.log("未実装");
                break;
            case "actionBack_loadLayerMultiple":
                //一括設定レイヤ：戻る
                aspit.log("未実装");
                break;
            case "actionUpdate_loadLayerMultiple":
                //一括設定レイヤ：更新
                aspit.log("未実装");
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
    aspit.setCalenderCallChangeEvent();
    aspit.setStandardMinYear(MIN_YEAR);
    aspit.setStandardMaxYear(MAX_YEAR);
    targetDateObj = aspit.getDateObj("targetDate", "対象期間");

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //営業所セレクト用
    const eigyoshoCriteriaFactory = () => {
        return {};
    };
    dfd_eigyosho = aspit.createSelectboxDeferred("eigyosho", "#eigyosho", "code", "name", eigyoshoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての営業所",
    }]);
    //企業セレクト用
    const kigyoCriteriaFactory = () => {
        return {};
    };
    dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての企業",
    }]);
    //店舗セレクト用
    const tenpoCriteriaFactory = () => {
        return {
            kigyoCode: $("#kigyo").val(),
        };
    };
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての店舗",
    }]);
    //配送パターンセレクト用
    const haisouPatternCriteriaFactory = () => {
        const xKigyoCode = $("#kigyo").val();
        const xFixOnly = (xKigyoCode === "0");
        const xPreDataValue = [{value: "", text: "選択無し"}];
        if (xFixOnly) {
            xPreDataValue.push({value: "0", text: "基本配送"});
        }
        return {
            fixOnly: xFixOnly,
            kigyoCode: xKigyoCode,
            preDataValue: xPreDataValue,
            postDataValue: [{value: "99999", text: "全配送"}],
        };
    };
    dfd_haisouPattern = aspit.createSelectboxDeferred("shiiresakiDeliveryPattern", "#haisouPattern", "code", "name", haisouPatternCriteriaFactory, "", false);

    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.addSearchLayer("eigyosho", "#idEigyoshoSearch", 1, "#eigyosho", "code", "name", eigyoshoCriteriaFactory);
    aspit.addSearchLayer("kigyo", "#idKigyoSearch", 1, "#kigyo", "code", "name", kigyoCriteriaFactory);
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "pkey", "name", tenpoCriteriaFactory);

    //TODO この行以降にラジオボタンやセレクトボックスの「change」イベントなどを記載する事
    //TODO ！！！ ボタン押下については、連打対応が必要なため「テキストボタン・画像ボタンのアクション呼び出し」に記載する事 ！！！
    /*--------------------
     * 検索フォームイベント割り当て
     */
    //変更イベント：企業セレクト
    $(document).on("change", "#kigyo", () => {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //店舗、配送パターンを初期化
        jQuery.when(
            dfd_tenpo(),
            dfd_haisouPattern()
        ).fail(() => {
            asToggleSearchBlock(false);
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }).always(aspit.closeLoadingWait);
    });
    //検索フォーム：対象期間
    $(document).on("change", "#targetDate_Y, #targetDate_M, #targetDate_D", targetDateObj.setWeekName);

    /*--------------------
     * 明細部イベント割り当て
     */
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
    //表示制御
    asToggleSearchBlock(true);
    targetDateObj.setWeekName();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandGotoBackUrl, #commandGotoTmrc00").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    jQuery.when(
        dfd_eigyosho(),
        dfd_kigyo().then(() => jQuery.when(dfd_tenpo(), dfd_haisouPattern()))
    ).fail(() => {
        asToggleSearchBlock(false);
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "配送・締時間設定(臨時)"))) {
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

/**
 * loadMeisaiボタン押下時処理。
 */
function asOnClick_loadMeisai() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_loadMeisai() の実行順は設計に合わせて変更してもよい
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

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //TODO 営業所、店舗の必須チェック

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
            //カレンダー画面・設定対象選択画面 表示
            asStartPaginationCalender_loadMeisai();
            return;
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
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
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
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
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
}


//endregion

//region loadLayerXXX用の関数（個別設定レイヤ・一括設定レイヤ）

/**
 *  休日・追加配送・締時間設定ボタン押下時処理。
 */
function asOnClick_loadLayer() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //個別設定レイヤ表示判定
    if (af_isLoadLayerSingle()) {
        //個別設定レイヤ
        as_loadLayerSingle(aspit.getFormData(meisaiForm, null, null));
    } else {
        //一括設定レイヤ
        as_loadLayerMultiple(aspit.getFormData(meisaiForm, null, null));
    }
}

/**
 * 個別設定レイヤ表示判定。
 *
 * ・設定済み行を単一チェック時
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function af_isLoadLayerSingle() {
    //TODO checkSettingのクラス名は仮
    return Array.from($("input[name=checkSetting]")).filter(elem => elem.checked).length === 1;
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerSingle(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerSingle"
        , url: URL_LOAD_LAYER_SINGLE
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerSingle").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);

                //TODO 仮の表示制御
                const $trHoliday = $(".tr-holiday");
                const $trLeadTime = $(".tr-lead-time");
                const $trShimeTime = $(".tr-shime-time");
                const $note = $(".message-update-haisou");
                const $span = $(".message-update-target span");
                switch (layerForm_loadLayerSingle.kubun.value) {
                    case "1":
                        $trHoliday.removeClass("display-none");
                        $trLeadTime.addClass("display-none");
                        $trShimeTime.addClass("display-none");
                        $note.addClass("display-none");
                        $span.text("休日");
                        break;
                    case "2":
                        $trHoliday.addClass("display-none");
                        $trLeadTime.removeClass("display-none");
                        $trShimeTime.removeClass("display-none");
                        $note.removeClass("display-none");
                        $span.text("配送");
                        break;
                    case "3":
                        $trHoliday.addClass("display-none");
                        $trLeadTime.addClass("display-none");
                        $trShimeTime.removeClass("display-none");
                        $note.addClass("display-none");
                        $span.text("締時間");
                        break;
                }
            } else {
                asShowMainMessage(getAspitMessage(resultCode));
            }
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
 * 一括設定レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerMultiple(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerMultiple"
        , url: URL_LOAD_LAYER_MULTIPLE
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerMultiple").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);

                //TODO 仮の表示制御
                const $trHoliday = $(".tr-holiday");
                const $trLeadTime = $(".tr-lead-time");
                const $trShimeTime = $(".tr-shime-time");
                const $note = $(".message-update-haisou");
                const $span = $(".message-update-target span");
                switch (layerForm_loadLayerMultiple.kubun.value) {
                    case "1":
                        $trHoliday.removeClass("display-none");
                        $trLeadTime.addClass("display-none");
                        $trShimeTime.addClass("display-none");
                        $note.addClass("display-none");
                        $span.text("休日");
                        break;
                    case "2":
                        $trHoliday.addClass("display-none");
                        $trLeadTime.removeClass("display-none");
                        $trShimeTime.removeClass("display-none");
                        $note.removeClass("display-none");
                        $span.text("配送");
                        break;
                    case "3":
                        $trHoliday.addClass("display-none");
                        $trLeadTime.addClass("display-none");
                        $trShimeTime.removeClass("display-none");
                        $note.addClass("display-none");
                        $span.text("締時間");
                        break;
                }

                //カレンダー画面・設定対象選択画面 表示
                asStartPaginationCalender_loadLayerMultiple();
            } else {
                asShowMainMessage(getAspitMessage(resultCode));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadCalender・loadSelection用の関数（カレンダー画面・設定対象選択画面）

/**
 * カレンダーのページネーション開始処理。（明細用）
 *
 * @param {numeric} vAddWeek 加算する週
 */
function asStartPaginationCalender_loadMeisai(vAddWeek = 0) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    const xType = meisaiForm.loadTypeFrom.value;
    const xMergeData = [
        {name: "addWeek", value: vAddWeek},
    ];
    const xData = aspit.getFormData(meisaiForm, xMergeData, null);

    jQuery.when(
        dfd_loadCalender(xType, xData),
        dfd_loadSelection(xType, xData)
    ).then(() => {
        //正常表示
    }).fail(() => {
        //Ajaxエラー
        //明細Divを非表示・メッセージを表示
        $("#resultContainer").empty().hide();
        asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    }).always(() => {
        //検索条件入力部非表示化
        asToggleSearchBlock(false);
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    });
}

/**
 * カレンダーのページネーション開始処理。（一括設定レイヤ用）
 *
 * @param {number} vAddWeek 加算する週
 */
function asStartPaginationCalender_loadLayerMultiple(vAddWeek = 0) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    const xType = layerForm_loadLayerMultiple.loadTypeFrom.value;
    const xMergeData = [
        {name: "addWeek", value: vAddWeek},
    ];
    const xData = aspit.getFormData(layerForm_loadLayerMultiple, xMergeData, null);

    let xPromise;
    if (vAddWeek === 0) {
        //初期表示時
        xPromise = jQuery.when(dfd_loadCalender(xType, xData), dfd_loadSelection(xType, xData));
    } else {
        xPromise = jQuery.when(dfd_loadCalender(xType, xData));
    }
    xPromise.then(() => {
        //正常表示
    }).fail(() => {
        //Ajaxエラー
        //TODO レイヤ本体を非表示・メッセージを表示
        $("#detailArea_loadLayerMultiple").empty().hide();
        asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    }).always(() => {
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    });
}

/**
 * カレンダー表示処理。
 *
 * TODO 明細または一括設定レイヤから呼び出される
 * TODO 呼び出し元により色々分岐させる
 *
 * @param vType
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function dfd_loadCalender(vType, vData) {
    const xDeferred = $.Deferred();
    let $modifiedTargetDate;
    let xSelector;
    switch (+vType) {
        case 1:
            $modifiedTargetDate = $("#modifiedTargetDate_loadMeisai");
            xSelector = "#calenderContainer_loadMeisai";
            break;
        case 2:
            $modifiedTargetDate = $("#modifiedTargetDate_loadLayerMultiple");
            xSelector = "#calenderContainer_loadLayerMultiple";
            break;
        default:
            //想定外エラー
            return xDeferred.reject().promise();
    }

    const $container = $(xSelector);
    const xCheckedList = Array.from($container.find("input[name^=checkCalender_]:checked")).map(elem => elem.name);
    //Ajax呼び出し
    aspit.load({
        selector: xSelector
        , name: "dfd_loadCalender"
        , url: URL_LOAD_CALENDER
        , data: vData
        , success: () => {
            if ($container.find(".result-code").val() - 0 === CODE_SUCCESSFUL) {
                //対象期間の更新
                $modifiedTargetDate.val($container.find(".modified-target-date").val());
                //チェック状態の保持
                $container.find("input[name^=checkCalender_]").each(function () {
                    if (xCheckedList.includes(this.name)) {
                        this.checked = true;
                    }
                });
                xDeferred.resolve();
            } else {
                xDeferred.reject();
            }
        }
        , error: () => {
            xDeferred.reject();
        }
    });
    return xDeferred.promise();
}

/**
 * 設定対象テーブル表示処理。
 *
 * TODO 明細または一括設定レイヤから呼び出される
 * TODO 呼び出し元により色々分岐させる
 *
 * @param vType
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function dfd_loadSelection(vType, vData) {
    const xDeferred = $.Deferred();
    let xSelector;
    let xIsFixedMidashi = false;
    switch (+vType) {
        case 1:
            xSelector = "#selectionContainer_loadMeisai";
            xIsFixedMidashi = true;
            break;
        case 2:
            xSelector = "#selectionContainer_loadLayerMultiple";
            break;
        default:
            //想定外エラー
            return xDeferred.reject().promise();
    }

    //Ajax呼び出し
    aspit.load({
        selector: xSelector
        , name: "dfd_loadSelection"
        , url: URL_LOAD_SELECTION
        , data: vData
        , success: () => {
            if ($(xSelector).find(".result-code").val() - 0 === CODE_SUCCESSFUL) {
                if (xIsFixedMidashi) {
                    //固定見出しを再作成
                    FixedMidashi.create();
                }
                xDeferred.resolve();
            } else {
                xDeferred.reject();
            }
        }
        , error: () => {
            xDeferred.reject();
        }
    });
    return xDeferred.promise();
}

//endregion

//region getValidationDeleteMeisai用の関数（明細削除前チェック結果取得）

/**
 * getValidationDeleteMeisaiボタン押下時処理。
 *
 * ※getはボタン押下をトリガーにすることは殆どなく、onChangeやフォーカス移動などのタイミングで、
 *   最新のDB値等をJS処理用に取得する目的で用いる。
 */
function asOnClick_getValidationDeleteMeisai() {
    //取得実行
    as_getValidationDeleteMeisai(aspit.getFormData(null, null, null));
}

/**
 * 取得実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_getValidationDeleteMeisai(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getValidationDeleteMeisai"
        , url: URL_GET_VALIDATION_DELETE_MEISAI
        , data: vData
        , success: json => { // 正常系処理
            alert("getValidationDeleteMeisaiの処理が正常終了しました。取得内容は開発者ツールのコンソールログを確認してください。");
            aspit.log("取得データ＝" + JSON.stringify(json), "as_getValidationDeleteMeisai");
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

//region getValidationUpdateSingle用の関数（個別更新前チェック結果取得）

/**
 * getValidationUpdateSingleボタン押下時処理。
 *
 * ※getはボタン押下をトリガーにすることは殆どなく、onChangeやフォーカス移動などのタイミングで、
 *   最新のDB値等をJS処理用に取得する目的で用いる。
 */
function asOnClick_getValidationUpdateSingle() {
    //取得実行
    as_getValidationUpdateSingle(aspit.getFormData(null, null, null));
}

/**
 * 取得実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_getValidationUpdateSingle(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getValidationUpdateSingle"
        , url: URL_GET_VALIDATION_UPDATE_SINGLE
        , data: vData
        , success: json => { // 正常系処理
            alert("getValidationUpdateSingleの処理が正常終了しました。取得内容は開発者ツールのコンソールログを確認してください。");
            aspit.log("取得データ＝" + JSON.stringify(json), "as_getValidationUpdateSingle");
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

//region getValidationDeleteSingle用の関数（個別削除前チェック結果取得）

/**
 * getValidationDeleteSingleボタン押下時処理。
 *
 * ※getはボタン押下をトリガーにすることは殆どなく、onChangeやフォーカス移動などのタイミングで、
 *   最新のDB値等をJS処理用に取得する目的で用いる。
 */
function asOnClick_getValidationDeleteSingle() {
    //取得実行
    as_getValidationDeleteSingle(aspit.getFormData(null, null, null));
}

/**
 * 取得実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_getValidationDeleteSingle(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getValidationDeleteSingle"
        , url: URL_GET_VALIDATION_DELETE_SINGLE
        , data: vData
        , success: json => { // 正常系処理
            alert("getValidationDeleteSingleの処理が正常終了しました。取得内容は開発者ツールのコンソールログを確認してください。");
            aspit.log("取得データ＝" + JSON.stringify(json), "as_getValidationDeleteSingle");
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

//region getValidationUpdateMultiple用の関数（一括更新前チェック結果取得）

/**
 * getValidationUpdateMultipleボタン押下時処理。
 *
 * ※getはボタン押下をトリガーにすることは殆どなく、onChangeやフォーカス移動などのタイミングで、
 *   最新のDB値等をJS処理用に取得する目的で用いる。
 */
function asOnClick_getValidationUpdateMultiple() {
    //取得実行
    as_getValidationUpdateMultiple(aspit.getFormData(null, null, null));
}

/**
 * 取得実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_getValidationUpdateMultiple(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getValidationUpdateMultiple"
        , url: URL_GET_VALIDATION_UPDATE_MULTIPLE
        , data: vData
        , success: json => { // 正常系処理
            alert("getValidationUpdateMultipleの処理が正常終了しました。取得内容は開発者ツールのコンソールログを確認してください。");
            aspit.log("取得データ＝" + JSON.stringify(json), "as_getValidationUpdateMultiple");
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

//region deleteMeisai用の関数（明細削除処理）

/**
 * deleteMeisaiボタン押下時処理。
 */
function asOnClick_deleteMeisai() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_deleteMeisai() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 入力内容を検証する
    //if (!afValidate_deleteMeisai()) {
    //    return;
    //}
    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    isModified_meisaiForm = false;

    //削除実行
    //TODO: ここで指定するフォームは削除対象データを含むフォームの為、本来は「meisaiForm」等
    as_deleteMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteMeisai"
        , url: URL_DELETE_MEISAI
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

//region updateSingle用の関数（個別更新処理）

/**
 * updateSingleボタン押下時処理。
 */
function asOnClick_updateSingle() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_updateSingle() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateSingle()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    as_updateSingle(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateSingle() {
    // if (!afValidateMeisai_loadMeisai()) {
    //     return false;
    // }
    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateSingle(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateSingle").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateSingle"
        , url: URL_UPDATE_SINGLE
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

//region deleteSingle用の関数（個別削除処理）

/**
 * deleteSingleボタン押下時処理。
 */
function asOnClick_deleteSingle() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_deleteSingle() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 入力内容を検証する
    //if (!afValidate_deleteSingle()) {
    //    return;
    //}
    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    isModified_meisaiForm = false;

    //削除実行
    //TODO: ここで指定するフォームは削除対象データを含むフォームの為、本来は「meisaiForm」等
    as_deleteSingle(aspit.getFormData(searchForm, null, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteSingle(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteSingle"
        , url: URL_DELETE_SINGLE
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

//region updateMultiple用の関数（一括更新処理）

/**
 * updateMultipleボタン押下時処理。
 */
function asOnClick_updateMultiple() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_updateMultiple() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateMultiple()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    as_updateMultiple(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateMultiple() {
    // if (!afValidateMeisai_loadMeisai()) {
    //     return false;
    // }
    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateMultiple(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateSingle").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateMultiple"
        , url: URL_UPDATE_MULTIPLE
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

//region gotoTmrc00用の関数（Tmrc00への画面遷移）

/**
 * gotoTmrc00ボタン押下時処理。
 */
function asOnClick_gotoTmrc00() {
    if (afConfirmForPageClosing()) {
        gotoTmrc00Form.submit();
    }
}

//endregion

//region gotoBackUrl用の関数（遷移元画面遷移）

/**
 * gotoBackUrlボタン押下時処理。
 */
function asOnClick_gotoBackUrl() {
    if (afConfirmForPageClosing()) {
        backToPrePageForm.submit();
    }
}

//endregion
