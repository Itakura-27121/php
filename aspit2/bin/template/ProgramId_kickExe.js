
//region {methodName}用の関数（{ActionName}）

/**
 * {methodName}ボタン押下時処理。
 */
function asOnClick_{methodName}() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_{methodName}() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 入力内容を検証する
    //if (!afValidate_{methodName}()) {
    //    return;
    //}
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());

    //検索実行
    as_kickExeCreateWork(aspit.getFormData(searchForm));
}

/**
 * {ActionName}。
 *
 * @param {[{name:string, value:*}]} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_{methodName}(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_{methodName}",
        url: URL_{METHOD_NAME},
        data: vData,
        success: (json) => {
            //正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //待ち合わせ（初回は2秒）
                window.setTimeout(() => as_wait{methodSuffix}(json, vData), 2000);
            } else {
                //エラー
                asShowMainMessage(json.resultMessage);
                // 処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        },
        error: () => {
            //Ajaxエラー時処理
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
