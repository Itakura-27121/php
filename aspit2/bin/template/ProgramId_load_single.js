
//region {methodName}用の関数（{ActionName}）

/**
 * {methodName}ボタン押下時処理。
 */
function asOnClick_{methodName}() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_{methodName}() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_{methodName}()) {
        return;
    }
    if (isModified_dataForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_dataForm = false;

    //検索実行
    as_{methodName}(aspit.getFormData(null, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_{methodName}() {
    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_{methodName}(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
{HideCommandButtuns_Load}
    //データエリアをクリア
    $("#dataArea").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#dataArea"
        , name: "as_{methodName}"
        , url: URL_{METHOD_NAME}
        , data: vData
        , success: as_{methodName}_success
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * as_{methodName}の成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_{methodName}_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_{methodName}").val() - 0) {
        case CODE_SUCCESSFUL:
{ShowCommandButtuns_Load}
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

//endregion
