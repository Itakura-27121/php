//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 */
/*global URL_SHIFT: false */
/*global URL_KINTAI: false */

/*global URL_KINTAI_BATCH: false */

/*global URL_WAIT_KINTAI_COMMON_BATCH: false */

function afOnloadOnce() {// jshint ignore:line
    $("#btnKintai").on("click", function () {
        asLoadCommonFunctionKintai();
    });
    $("#btnKintaiBatch").on("click", function () {
        asLoadCommonFunctionKintaiBatch();
    });
    $("#btnShift").on("click", function () {
        asLoadCommonFunctionShift();
    });
    $("#btnTimeRecorder").on("click", function () {
        alert("未実装！！！");
    });
    $("#btnSetTest1").on("click", function () {
        $("#createDateTime").val("2018/06/27 10:10:17");
        $("#sessionID").val("$2y$10$9z3SHTtfk0e7Ilm01v25U.BkUIMqxpp/MEVf.WLX2Vr8xmnKat5C6");
        $("#aspitID").val("$2y$10$9z3SHTtfk0e7Ilm01v25U.BkUIMqxpp/MEVf.WLX2Vr8xmnKat5C6");
        $("#kigyoCode").val(2132);
        $("#nengappi").val("2018/06/10");
    });
}

function asLoadCommonFunctionKintai() {
    var xMergeData = [
        {"name": "createDateTime", "value": $("#createDateTime").val()}
        ,
        {"name": "aspitID", "value": $("#aspitID").val()}
        ,
        {"name": "kigyoCode", "value": $("#kigyoCode").val()}
        ,
        {"name": "shainCode", "value": $("#shainCode").val()}
        ,
        {"name": "nengappi", "value": $("#nengappi").val()}
        ,
        {"name": "stampKubun", "value": $("#stampKubun").val()}
        ,
        {"name": "stampTime", "value": $("#stampTime").val()}
        ,
        {"name": "roundTime", "value": $("#roundTime").val()}
        ,
        {"name": "count", "value": $("#count").val()}
        ,
        {"name": "tenpoCode", "value": $("#tenpoCode").val()}
        ,
        {"name": "sessionID", "value": $("#sessionID").val()}
    ];

    var xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "asLoadCommonFunctionKintai"
        , url: URL_KINTAI
        , data: xData
        , success: function (json) {
            // 正常系処理
            alert(json.resultMessage);
        }
        , error: function () { // Ajaxエラー時処理
            alert("失敗");
        }
        , complete: function () { // 共通後処理
        }
    });

}

function asLoadCommonFunctionKintaiBatch() {
    aspit.openLoadingWait();
    var xMergeData = [
        {"name": "createDateTime", "value": $("#createDateTime").val()}
        ,
        {"name": "aspitID", "value": $("#aspitID").val()}
        ,
        {"name": "kigyoCode", "value": $("#kigyoCode").val()}
        ,
        {"name": "shainCode", "value": $("#shainCode").val()}
        ,
        {"name": "nengappi", "value": $("#nengappi").val()}
        ,
        {"name": "stampKubun", "value": $("#stampKubun").val()}
        ,
        {"name": "stampTime", "value": $("#stampTime").val()}
        ,
        {"name": "roundTime", "value": $("#roundTime").val()}
        ,
        {"name": "count", "value": $("#count").val()}
        ,
        {"name": "tenpoCode", "value": $("#tenpoCode").val()}
        ,
        {"name": "sessionID", "value": $("#sessionID").val()}
        ,
        {"name": "exeStartKubun", "value": 1}
    ];

    var xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "asLoadCommonFunctionKintaiBatch"
        , url: URL_KINTAI_BATCH
        , data: xData
        , success: function (json) {
            // 正常系処理
            var xMergeData = [
                {"name": "shoriId", "value": json.shoriId}
                ,
                {"name": "batchId", "value": json.batchId}
            ];

            window.setTimeout(function () {
                //2000ミリ秒後にチェック処理実行
                //afCheckBatchFinish(xMergeData);
                var xData = aspit.getFormData(null, xMergeData, null);
                var xParameterMap = {
                    name: "asLoadCommonFunctionKintaiBatch"
                    , url: URL_WAIT_KINTAI_COMMON_BATCH
                    , interval: 2000
                    , data: xData
                    , success: asLoadCommonFunctionKintaiBatch_Success
                    , error: asLoadCommonFunctionKintaiBatch_Failed
                };
                //Batch終了確認関数
                Aspit.prototype.waitProcessing (xParameterMap);
            }, 2000);


        }
        , error: function () { // Ajaxエラー時処理
            alert("失敗");
        }
    });

}

/**
 *
 * @param jsonOfWait
 */
function asLoadCommonFunctionKintaiBatch_Success(jsonOfWait) {
    alert(jsonOfWait.resultMessage);
    aspit.log(jsonOfWait, "asLoadCommonFunctionKintaiBatch_Success");
    aspit.closeLoadingWait();
    alert("成功");
}

function asLoadCommonFunctionKintaiBatch_Failed(jsonOfWait) {
    aspit.log(jsonOfWait, "asLoadCommonFunctionKintaiBatch_Failed");
    aspit.closeLoadingWait();
    alert("失敗");
}

// function afCheckBatchFinish(vMergeData){
//
//         var xData = aspit.getFormData(null, vMergeData, null);
//         aspit.ajaxJSON({
//             name: "asLoadCommonFunctionKintaiBatch"
//             , url: URL_WAIT_KINTAI_COMMON_BATCH
//             , data: xData
//             , success: function (json) {
//                 // 正常系処理
//                 switch (json.resultCode) {
//                     case CODE_SUCCESSFUL:
//                         alert("成功");
//                         //処理待ち画像非表示化
//                         aspit.closeLoadingWait();
//                         break;
//                     case CODE_PROCESSING:
//                         //待ち合わせ続行
//                         window.setTimeout(function () {
//                             //2000ミリ秒後にチェック処理実行
//                             afCheckBatchFinish(vMergeData);
//                         }, 2000);
//                         break;
//                     default:
//                         alert("失敗");
//                         //処理待ち画像非表示化
//                         aspit.closeLoadingWait();
//                         break;
//                 }
//
//             }
//             , error: function () { // Ajaxエラー時処理
//                 alert("失敗");
//                 //処理待ち画像非表示化
//                 aspit.closeLoadingWait();
//             }
//         });
// }

function asLoadCommonFunctionShift() {
    var xMergeData = [
        {"name": "createDate", "value": $("#createDate").val()}
        ,
        {"name": "aspitID", "value": $("#aspitID").val()}
        ,
        {"name": "kigyoCode", "value": $("#kigyoCode").val()}
        ,
        {"name": "shainCode", "value": $("#shainCode").val()}
        ,
        {"name": "nengappi", "value": $("#nengappi").val()}
        ,
        {"name": "stampKubun", "value": $("#stampKubun").val()}
        ,
        {"name": "stampTime", "value": $("#stampTime").val()}
        ,
        {"name": "roundTime", "value": $("#roundTime").val()}
        ,
        {"name": "count", "value": $("#count").val()}
        ,
        {"name": "tenpoCode", "value": $("#tenpoCode").val()}
    ];

    var xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "asLoadCommonFunctionShift"
        , url: URL_SHIFT
        , data: xData
        , success: function (json) {
            // 正常系処理
            alert(json.resultMessage);
        }
        , error: function () { // Ajaxエラー時処理
            alert("失敗");
        }
        , complete: function () { // 共通後処理
        }
    });

}