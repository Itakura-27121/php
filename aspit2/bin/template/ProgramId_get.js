
//region {methodName}用の関数（{ActionName}）

/**
 * {methodName}ボタン押下時処理。
 *
 * ※getはボタン押下をトリガーにすることは殆どなく、onChangeやフォーカス移動などのタイミングで、
 *   最新のDB値等をJS処理用に取得する目的で用いる。
 */
function asOnClick_{methodName}() {
    //取得実行
    as_{methodName}(aspit.getFormData(null, null, null));
}

/**
 * 取得実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_{methodName}(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_{methodName}"
        , url: URL_{METHOD_NAME}
        , data: vData
        , success: function (json) { // 正常系処理
            alert("{methodName}の処理が正常終了しました。取得内容は開発者ツールのコンソールログを確認してください。");
            aspit.log("取得データ＝" + JSON.stringify(json), "as_{methodName}");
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
