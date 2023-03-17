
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

    //検索実行
    as_{methodName}(aspit.getFormData(dataForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_{methodName}() {
    //数量最小値：数値チェック(整数8桁)
    const $minAmount = $(dataForm.minAmount);
    if (!aspit.validateNotEmpty($minAmount, "数量最小値")) {
        return false;
    }
    if (!aspit.validateNumeric($minAmount, "数量最小値", 8)) {
        return false;
    }
    //数量最大値：数値チェック(整数8桁)
    const $maxAmount = $(dataForm.maxAmount);
    if (!aspit.validateNotEmpty($maxAmount, "数量最大値")) {
        return false;
    }
    if (!aspit.validateNumeric($maxAmount, "数量最大値", 8)) {
        return false;
    }
    //数量最小値＆数量最大値：大小チェック
    if (!aspit.validateCompareNumeric($minAmount, $maxAmount, "数量最小値と数量最大値")) {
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
function as_{methodName}(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
{HideCommandButtuns_Load}
    //データエリアをクリア・メッセージを非表示
    $("#dataArea").empty();
    asHideMainMessage();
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
{ShowCommandButtuns_LoadConfirm}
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
