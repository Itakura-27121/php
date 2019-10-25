
//region {methodName}用の関数（{ActionName}）
/**
 * {methodName}の処理。
 *
 * ファイルダウンロード処理。
 *
 * @param {object} vObj クリックされた対象のspanオブジェクト
 */
function {methodName}(vObj) {
    var $targetTd = $(vObj).parent();
    {methodName}Form.sourceType.value = $targetTd.find(".sourceType").val();
    {methodName}Form.shoriId.value = $targetTd.find(".shoriId").val();
    {methodName}Form.submit();
}

//endregion
