
//region {methodName}用の関数（{ActionName}）

/**
 * {methodName}ボタン押下時処理。
 */
function asOnClick_{methodName}() {
    //入力内容を検証する
    if (!afValidate_{methodName}()) {
        return;
    }

    //TODO: 必要な場合は検索条件の名称を<input type="hidden">に埋め込むと良い

    //プレビュー用Exe起動処理要求
    as_{methodName}(aspit.getFormData(searchForm));
}

/**
 * プレビュー用の条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_{methodName}() {
{validateLoadFunction}
    return true;
}

/**
 * loadMeisai_previewボタン押下時処理。
 */
function asOnClick_meisaiPreview() {
    //プレビュー用Exe起動処理要求
    as_{methodName}(aspit.getFormData(meisaiForm));
}

/**
 * プレビュー用Exe起動処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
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
        name: "as_{methodName}"
        , url: URL_{METHOD_NAME}
        , data: vData
        , success: json => { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
{loadHistoryLayerMethodFunction}
                // 待ち合わせ（初回は2秒）
                setTimeout(() => {
                    as_waitPreview{methodSuffix}(json);
                }, 2000);
            } else {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
