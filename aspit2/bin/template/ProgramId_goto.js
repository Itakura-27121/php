
//region {methodName}用の関数（{ActionName}）

/**
 * {methodName}ボタン押下時処理。
 */
function asOnClick_{methodName}() {
    if (afConfirmForPageClosing()) {
        goto{methodSuffix}Form.submit();
    }
}

//endregion
