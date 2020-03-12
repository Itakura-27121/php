
//region {methodName}用の関数（{ActionName}）

/**
 * {methodName}ボタン押下時処理。
 */
function asOnClick_{methodName}() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 必要ならば、確認メッセージ表示
    //if (isModified_meisaiForm) {
    //    if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
    //        return;
    //    }
    //}
    //isModified_meisaiForm = false;

    //レイヤ表示
    as_{methodName}(aspit.getFormData(null, null, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_{methodName}(vData) {
    //TODO: 以下はレイヤレベル１の場合
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
    //TODO: 必要ならば、明細Divをクリア・非表示
    //$("#resultContainer").empty().hide();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_{methodName}"
        , url: URL_{METHOD_NAME}
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
