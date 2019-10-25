/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global returnToTest1Form: false */
/*global pageMoveToTest1Form: false */
/*global INITIALIZE_SEARCH_FLAG: false */
/*global URL_LOAD_VIEW02: false */

/**
 * 「画面遷移のテスト（画面２）」画面用JavaScriptファイル
 *
 * @version {History}
 */

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version {History}
 */
function afOnloadOnce() { // jshint ignore:line

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button", function () {
        $(".text-button, .image-button").prop("disabled", true);
        switch (this.id) {
            case "commandReturnToTest1":
                // TODO: 「戻る」遷移はフォームsubmit()だけで遷移可能。
                //呼び出し元に戻る（コマンドリスト）
                returnToTest1Form.submit();
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                if (aspit.isSmartphone()) {
                    asToggleSearchBlock(false);
                } else {
                    asToggleSearchBlock();
                }
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "actionSearch":
                //検索条件設定（要求部その他）
                asOnClickSearchExecute();
                break;
            case "actionPageMove":
                //画面遷移（明細部）
                // TODO: 画面遷移はフォームsubmit()だけで遷移可能。
                pageMoveToTest1Form.submit();
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button").prop("disabled", false);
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
 * @version {History}
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }
    //表示制御
    asToggleSearchBlock(true);

    if (INITIALIZE_SEARCH_FLAG) {
        //初期検索処理
        asOnClickSearchExecute();
    } else {
        //初期処理終わり
        aspit.closeLoadingWait();
    }
}

//----- 以下、画面固有関数

/**
 * 検索実行ボタン押下時処理。
 *
 * @version {History}
 */
function asOnClickSearchExecute() {
    //一番上にスクロールさせる
    aspit.scrollTop();

    //検索実行
    asSearchMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version {History}
 */
function asSearchMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    $("#resultContainer").empty().hide();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "asSearchMeisai"
        , url: URL_LOAD_VIEW02
        , data: vData
        , success: function () {
            $("#resultContainer").show();
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            aspit.log(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 * @version {History}
 */
function asToggleSearchBlock(vFlg) {
    if (aspit.isSmartphone()) {
        $("#criteriaArea, #requestAdditionContainer").toggle(vFlg);
        $("#commandToggleCriteria").toggleClass("display-none", vFlg);
        if (vFlg) {
            aspit.scrollTop();
        }
    } else {
        aspit.toggleSearchBlock(vFlg);
    }
}

