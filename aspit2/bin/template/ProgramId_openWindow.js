
//region {methodName}用の関数（{ActionName}）

// ポップアップウィンドウ
let window{methodSuffix};

/**
 * {methodName}ボタン押下時処理。
 */
function asOnClick_{methodName}() {
    if (window{methodSuffix} != null && !window{methodSuffix}.closed) {
        window{methodSuffix}.close();
    }
    window{methodSuffix} = aspit.openWindow("", "window{methodSuffix}", 1100, 600);

    openWindow{methodSuffix}Form.submit();
}

//endregion
