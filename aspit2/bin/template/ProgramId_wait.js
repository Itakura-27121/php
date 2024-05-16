
//region {methodName}用の関数（{ActionName}）

/**
 * {methodName}の処理。
 * 
 * ※ワーク作成待ち合わせのサンプル。
 * ※このサンプルはkickExe{methodSuffix}が定義されていない場合、呼び出されません。
 *
 * @typedef {Object} jsonOfWaiting
 * @property {string} batchId
 * @property {string} createDateTime
 *
 * @param {jsonOfWaiting}            jsonOfWaiting 待ち合わせ用情報
 * @param {[{name:string, value:*}]} vData         送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_{methodName}(jsonOfWaiting, vData) {
    //待ち合わせ
    const xData = aspit.getFormData(null, [{"name": "batchId", "value": jsonOfWaiting.batchId}]);
    aspit.ajaxJSON({
        name: "as_{methodName}",
        url: URL_{METHOD_NAME},
        data: xData,
        success: (json) => {
            //正常系処理
            if (json.status < 100 || json.resultCode === CODE_PROCESSING) {
                //毎秒更新チェック
                window.setTimeout(() => as_wait{methodSuffix}(jsonOfWaiting, vData), 1000);
            } else if (json.status === 100) {
                //成功
                const limit = vData.filter(vObj => vObj["name"] === "pageLimit").map(vObj => vObj["value"])[0];
                vData.push({"name": "createDateTime", "value": jsonOfWaiting.createDateTime});
                vData.push({"name": "page", "value": 1});
                vData.push({"name": "limit", "value": limit});
                //TODO: loadMeisaiが定義されている場合、以下のメソッドを呼び、aspit.closeLoadingWait()を呼ばないこと
                //as_loadMeisai(vData);
                asShowMainMessage("as_loadMeisai(vData)を呼ぶように要修正");
                aspit.closeLoadingWait();
            } else {
                //エラー
                asShowMainMessage(json.resultMessage);
                //処理待ち画像非表示化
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
