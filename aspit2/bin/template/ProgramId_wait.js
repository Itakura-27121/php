
//region {methodName}用の関数（{ActionName}）

/**
 * {methodName}の処理。
 * 
 * ※帳票待ち合わせのサンプル。
 * ※このサンプルはpreview{methodSuffix}が定義されていない場合、呼び出されません。
 *
 * @param {Object} jsonOfPdf
 * @typedef {Object} jsonOfPdf
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} batchId
 * @property {string} fileName
 */
function as_{methodName}(jsonOfPdf) {
    if (jsonOfPdf.resultCode === CODE_SUCCESSFUL) {
        //待ち合わせ
        var xMergeData = [
            {"name": "batchId", "value": jsonOfPdf.batchId}
            ,
            {"name": "fileName", "value": jsonOfPdf.fileName}
        ];
        var xData = aspit.getFormData(null, xMergeData, null);
        aspit.ajaxJSON({
            name: "asWaitPdf"
            , url: URL_{METHOD_NAME}
            , data: xData
            , success: function (json) { // 正常系処理
                switch (json.resultCode) {
                    case CODE_SUCCESSFUL:
                        aspit.showPdf(jsonOfPdf.fileName, "納品明細書");
                        aspit.closeLoadingWait();
                        break;
                    case CODE_PROCESSING:
                        //待ち合わせ続行
                        window.setTimeout(function () {
                            as_{methodName}(jsonOfPdf);
                        }, 5000);
                        break;
                    default:
                        //エラー
                        asShowMainMessage(json.resultMessage);
                        //処理待ち画像非表示化
                        aspit.closeLoadingWait();
                        break;
                }
            }
            , error: function () { // Ajaxエラー時処理
                //Ajaxエラー
                asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        });
    } else {
        //エラー
        asShowMainMessage(jsonOfPdf.resultMessage);
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    }
}

//endregion
