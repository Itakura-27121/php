/*以下、グローバル変数定義 */
/*global dataForm: false */
/*global URL_UPDATE: false */

/**
 * 「サンプル画面(明細無し)」画面用JavaScriptファイル
 *
 * @version Rev YY.M.D   No.YY_nnn ＸＸＸＸＸ 新規作成 by ＸＸ
 */

/**
 * データフォームの要素定義
 *
 * @typedef {Object} dataForm
 */


//region 共通定義の上書き関数

/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 */
function afOnloadOnce() { // jshint ignore:line
    if (!$("#criteriaTable").length) {
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandUpdate":
                //更新（コマンドリスト）
                asOnClick_update();
                break;

            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    return true;
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書き★
 *
 * @param vResetFlg リセット時のみtrue
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        dataForm.reset();
    }
    aspit.closeLoadingWait();
}


//endregion

//----- 以下、画面固有関数

//region index用の関数（サンプル画面）

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageThinContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageThinContainer").addClass("display-none");
}

//endregion

//region update用の関数（更新処理）

/**
 * updateRecordボタン押下時処理。
 */
function asOnClick_update() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //チェックボックスのチェック値取得
    let checkbox = [];
    for (let idx = 1; idx < 9; idx++) {
        if ($(`#checkbox_${idx}`).prop("checked")) {
            checkbox.push(`${idx}`);
        }
    }
    const selectbox = $("#selectbox").val();
    let xData = [
        {"name": "checkbox", "value": checkbox},
        {"name": "selectbox", "value": selectbox}
    ];
    xData.push({"name": "checkboxList", "value": ""});
    for (const val of checkbox) {
        aspit.log(val, "checkbox");
        xData.push({"name": "checkboxList[]", "value": val});
    }
    xData.push({"name": "selectboxList", "value": ""});
    for (const val of selectbox) {
        aspit.log(val, "selectbox");
        xData.push({"name": "selectboxList[]", "value": val});
    }
    xData = xData.concat([
        {"name": "directList", "value": ""},
        {"name": "directList[]", "value": "2"},
        {"name": "directList[]", "value": "3"},
        {"name": "directList[]", "value": "5"},
        {"name": "directList[]", "value": "7"}
    ]);
    aspit.log(xData, "xData");

    //更新実行
    as_update(aspit.getFormData().concat(xData));
}


/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_update(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_update"
        , url: URL_UPDATE
        , data: vData
        , success: function (json) { // 正常系処理
            aspit.log(json, "json");
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
