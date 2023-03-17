
//region {methodName}用の関数（{ActionName}）

/**
 * {methodName}ボタン押下時処理。
 *
 * ※wait{methodSuffix}が定義されていない場合、帳票の内容は確認できません。
 */
function asOnClick_{methodName}() {
    asHideMainMessage();
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    const xData = aspit.getFormData(null, null, null);
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asOnClick_{methodName}"
        , url: URL_{METHOD_NAME}
        , data: xData
        , success: function (jsonOfPdf) { // 正常系処理
            if (jsonOfPdf.resultCode === CODE_SUCCESSFUL) {
                // 2秒後に待ち合わせ処理呼び出し
                setTimeout(function () {
                    as_waitPreview{methodSuffix}(jsonOfPdf);
                }, 2000);
            } else {
                asShowMainMessage(jsonOfPdf.resultMessage);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
