
//region {methodName}用の関数（{ActionName}）
/**
 * {methodName}の処理。
 *
 * ファイルダウンロード処理。
 *
 * @param {object} vObj クリックされた対象のspanオブジェクト
 */
function {methodName}(vObj) {
    var $this = $(vObj);
    {methodName}Form.sourceType.value = $this.data("sourceType");
    {methodName}Form.shoriId.value = $this.data("shoriId");
    {methodName}Form.submit();
}

//endregion
