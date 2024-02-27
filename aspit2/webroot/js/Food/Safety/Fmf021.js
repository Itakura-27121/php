/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_GET_MEISAI_DATA: false */
/*global HIDE_QUALITY: false */
/*global HIDE_PRICE: false */

/**
 * 「商品情報変更履歴（商品情報登録）」画面用JavaScriptファイル
 *
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 吉村
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @typedef {Object} meisaiForm
 */

const mergeData = [{"name": "hideQuality", "value": HIDE_QUALITY}, {"name": "hidePrice", "value": HIDE_PRICE}];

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
    if (!$("#searchForm").length) {
        return false;
    }

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：表示情報
    $(document).on("change", "#masterIdCode", asChangeMasterIdCode);
    //検索フォーム：ITFコード・内訳商品のメーカープライベートコード・画像区分
    $(document).on("change", "#itfCode, #uchiwakeCode, #imageKubun", asChangeSubKey);

    return true;
}

/**
 * 表示初期処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 */
function asInitialize() { // jshint ignore:line
    //表示制御
    asChangeMasterIdCode();

    //明細表示実行
    as_loadMeisai(aspit.getFormData(searchForm, mergeData));
}

//endregion

//----- 以下、画面固有関数

//region index用の関数（検索条件画面）

/**
 * 表示情報の変更時処理。
 */
function asChangeMasterIdCode() {
    $("#criteriaTable tr.category-key").addClass("display-none");
    $("#masterId_" + $("#masterIdCode").val()).removeClass("display-none");
    $("#itfCode, #uchiwakeCode, #imageKubun").val("");
    asChangeSubKey();
}

/**
 * ITFコード・内訳商品のメーカープライベートコード・画像区分の変更時処理。
 */
function asChangeSubKey() {
    switch ($("#masterIdCode").val()) {
        case "0": //商品情報
            break;
        case "1": //ITF情報
            if ($("#itfCode").val() === "") {
                return; //何もしない
            }
            break;
        case "2": //内訳情報
            if ($("#uchiwakeCode").val() === "") {
                return; //何もしない
            }
            break;
        case "3": //画像情報
            if ($("#imageKubun").val() === "") {
                return; //何もしない
            }
            break;
        default:
            return;
    }
    //明細表示実行
    as_loadMeisai(aspit.getFormData(searchForm, mergeData));
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param {string}  vMessage      指定メッセージ
 * @param {boolean} vCloseLoading true指定時、処理待ち画像非表示化
 */
function asShowMainMessage(vMessage, vCloseLoading) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
    if (vCloseLoading) {
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    }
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
        , success: (responseText, textStatus, jqXHR) => {
            switch ($("#resultCode_loadMeisai").val() - 0) {
                case CODE_SUCCESSFUL:
                    //明細Divを表示
                    $("#resultContainer").show();
                    asLoadHistories();
                    break;
                case CODE_NO_RECORD:
                    asShowMainMessage(getAspitMessage(CODE_NO_RECORD), true);
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT), true);
                    break;
                default: //CODE_DB_ERROR
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR), true);
                    break;
            }
        }
        , error: (responseText, textStatus, jqXHR) => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR), true);
        }
    });
}

/**
 * 履歴データのロード
 */
function asLoadHistories() {
    const $tr = $("#detailTable_loadMeisai > tbody > tr.history-row-loading:first");
    if ($tr.length) {
        const key = $tr.data("key");
        const xMergeData = [
            {"name": "hideQuality", "value": HIDE_QUALITY},
            {"name": "hidePrice", "value": HIDE_PRICE},
            {"name": "historyDate", "value": $tr.data("date")},
            {"name": "historyUser", "value": $tr.data("user")}
        ];
        //履歴明細データ取得
        as_getMeisaiData(key, aspit.getFormData(meisaiForm, xMergeData));
    } else {
        //loadingの残骸を処置
        $("#detailTable_loadMeisai td.loading").text("").removeClass("loading");
        //<table>の履歴見出し固定のHTML生成
        FixedMidashi.create();
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    }
}

//endregion

//region getMeisaiData用の関数（履歴明細データ）

/**
 * 履歴明細取得処理。
 *
 * @param key   履歴明細の行を特定するキー
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_getMeisaiData(key, vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getMeisaiData"
        , url: URL_GET_MEISAI_DATA
        , data: vData
        , success: (json) => {
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    //取得した履歴明細データを画面に反映する
                    for (let colNo in json.data) {
                        const $cell = $("#history_" + key + "_" + colNo);
                        if ($cell.hasClass("private")) {
                            $cell.text("非公開").removeClass("loading");
                        } else if ($cell.hasClass("private2")) {
                            $cell.text("").removeClass("loading");
                        } else {
                            const value = json.data[colNo] ? json.data[colNo] : "";
                            $cell.text(value).removeClass("loading");
                            let tmpKey = key;
                            while (tmpKey >= 0) {
                                tmpKey--;
                                const $compare = $(tmpKey >= 0 ? "#history_" + tmpKey + "_" + colNo : "#history_current_" + colNo);
                                if ($compare.hasClass("loading")) {
                                    $compare.text(value).removeClass("loading");
                                } else {
                                    if ($compare.text() !== value) {
                                        //差異ありの場合、色変え
                                        $compare.addClass("changed");
                                    }
                                    tmpKey = -1;
                                }
                            }
                        }
                    }
                    $("#historyRow_" + key).removeClass("history-row-loading").addClass("history-row");
                    asLoadHistories();
                    break;
                case CODE_NO_RECORD:
                    asShowMainMessage(getAspitMessage(CODE_NO_RECORD), true);
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT), true);
                    break;
                default: //CODE_DB_ERROR
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR), true);
                    break;
            }
        }
        , error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR), true);
        }
    });
}

//endregion
