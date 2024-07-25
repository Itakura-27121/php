/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_LAYER_INSERT: false */
/*global URL_INSERT_RECORD: false */
/*global URL_DELETE_RECORD: false */
/*global layerForm_loadLayerInsert: false */
/*global gotoTmfg20Form: false */


/**
 * 「端数設定画面」画面用JavaScriptファイル
 *
 * @version  Rev 24.5.24  V2A9-984 店舗価格マスタの機能追加（s-1291） 新規作成 by 川上
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} pageLimit
 * @property {Object} hasuSettingTani
 * @property {Object} fcOwner
 * @property {Object} hasuSettingExists
 */

//DateObj
//編集フラグ
let isModified_layer;
//セレクトボックス用のDeferredインタフェース
let dfd_fcOwner;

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
        //上記の「.prop("disabled", true)」ボタン連打対応している
        //ボタン押下イベントを独自で追加すると連打対応がされないため、基本的にボタン押下イベントはここに追加する事
        switch (this.id) {
            case "commandGotoTmfg20":
                //画面遷移（コマンドリスト）
                asOnClick_gotoTmfg20();
                break;
            case "commandToggleCriteria":
                //条件表示（コマンドリスト）
                asToggleSearchBlock(true);
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                asToggleSearchBlock();
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_loadMeisai();
                break;
            case "loadMeisai_first":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "first");
                break;
            case "loadMeisai_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "prev");
                break;
            case "loadMeisai_next":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "next");
                break;
            case "loadMeisai_last":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "last");
                break;
            case "actionInsert_loadLayerInsert":
                //更新（登録レイヤ画面）
                const fcOwnerCodeForInsert = $(this).data("fcOwnerCode");
                asOnClick_insertRecord(fcOwnerCodeForInsert);
                break;
            case "actionDelete_loadLayerInsert":
                //更新（登録レイヤ画面）
                const fcOwnerCodeForDelete = $(this).data("fcOwnerCode");
                asOnClick_deleteRecord(fcOwnerCodeForDelete);
                break;
            case "actionResetCriteria_loadLayerInsert":
                //入力リセット（登録レイヤ画面）
                if (isModified_layer) {
                    if (confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                        layerForm_loadLayerInsert.reset();
                    }
                }
                break;

        }
        window.setTimeout(() => {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //FCｵｰﾅｰ名セレクト用
    const fcOwnerCriteriaFactory = function () {
        return {"fcOwner": 1, "tankaKubunFilter": 1};
    };
    dfd_fcOwner = aspit.createSelectboxDeferred(
        "kigyo",
        "#fcOwner",
        "code",
        "name",
        fcOwnerCriteriaFactory,
        "0",
        false,
        [{value: "0", text: "全てのFCｵｰﾅｰ名"}]
    );

    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.addSearchLayer("kigyo", "#idFcOwnerSearch", 1, "#fcOwner", "code", "name", fcOwnerCriteriaFactory);

    //この行以降にラジオボタンやセレクトボックスの「change」イベントなどを記載する事
    //！！！ ボタン押下については、連打対応が必要なため「テキストボタン・画像ボタンのアクション呼び出し」に記載する事 ！！！
    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=hasuSettingTani]", asChangeHasuSettingTani);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", function () {
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit", function () {
        this.prevValue = this.value;
    });
    //明細部：名称リンク押下時イベント
    $(document).on("click", ".link-text", function () {
        const hasuSettingTani = $(this).data("hasuSettingTani");
        const name = $(this).data("name");
        const fcOwnerCode = $(this).data("fcOwnerCode");
        asOnClick_loadLayerInsert(hasuSettingTani, name, fcOwnerCode);
    });

    //レイヤフォーム：編集フラグの有効可
    $(document).on("change", "#layerForm_loadLayerInsert input", function () {
        isModified_layer = true;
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
        searchForm.reset();
    }
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    $(searchForm.hasuSettingTani).val([aspit.loadCookie("hasuSettingTani", 1)]);
    //表示制御
    asToggleSearchBlock(true);
    asChangeHasuSettingTani();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandLoadLayerInsert,#commandGotoTmfg20,#commandDummy").removeClass("display-none");
    }
    //セレクトボックスクリア
    $("#fcOwner").empty();
    //セレクトボックス初期化処理
    dfd_fcOwner()
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        })
        .always(aspit.closeLoadingWait);

}

/**
 * レイヤを非表示にする前に呼び出される処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @param vLayerLevel レイヤ階層値。１～３。
 * @returns {boolean} レイヤを非表示にする場合true、false時は中断
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    if (isModified_layer) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "端数登録画面"))) {
            return false;
        }
    }
    isModified_layer = false;
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数（端数設定検索画面）

/**
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock(vFlg) {
    aspit.toggleSearchBlock(vFlg);
}

/**
 * 端数設定単位の変更時処理。
 */
function asChangeHasuSettingTani() {
    const $fcOwnerSelectArea = $("#fcOwnerSelectArea");
    switch ($(searchForm.hasuSettingTani).filter(":checked").val()) {
        case "1":
            //企業
            $fcOwnerSelectArea.hide();
            break;
        case "2":
            //FC
            $fcOwnerSelectArea.show();
            break;
    }
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

//endregion

//region loadMeisai用の関数（端数設定明細画面）

/**
 * loadMeisaiボタン押下時処理。
 */
function asOnClick_loadMeisai() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadMeisai()) {
        return;
    }

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("hasuSettingTani", $(searchForm.hasuSettingTani).filter(":checked").val());

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //FCｵｰﾅｰ名セレクト：必須チェック
    if (!aspit.validateSelected($("#fcOwner"), "FCｵｰﾅｰ名", [])) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * loadMeisai用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadMeisai(vObj, vPaginatorName) {

    //検索実行
    as_loadMeisai(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateRecords").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadMeisai"
        , url: URL_LOAD_MEISAI
        , data: vData
        , success: as_loadMeisai_success
        , error: as_loadMeisai_error
        , complete: as_loadMeisai_complete
    });
}

/**
 * as_loadMeisaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisai").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            //コマンドボタンを表示
            $("#commandUpdateRecords").removeClass("display-none");
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

/**
 * as_loadMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region loadLayerInsert用の関数（端数設定登録レイヤ）

/**
 * loadLayerInsertボタン押下時処理。
 *
 * @param vHasuSettingTani 端数設定単位
 * @param vName 企業名もしくはFCｵｰﾅｰ名
 * @param vFcOwnerCode FCｵｰﾅｰ企業CD
 */
function asOnClick_loadLayerInsert(vHasuSettingTani, vName, vFcOwnerCode) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    isModified_layer = false;
    let xMergeData = [];
    xMergeData.push(
        {"name": "hasuSettingTani", "value": vHasuSettingTani},
        {"name": "name", "value": vName},
        {"name": "fcOwnerCode", "value": vFcOwnerCode}
    );

    //レイヤ表示
    as_loadLayerInsert(aspit.getFormData(null, xMergeData, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerInsert(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerInsert"
        , url: URL_LOAD_LAYER_INSERT
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerInsert").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);
            } else {
                asShowMainMessage(getAspitMessage(resultCode));
            }
        }
        , error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region insertRecord用の関数（端数設定登録処理）

/**
 * insertRecordボタン押下時処理。
 *
 * @param vFcOwnerCode FCｵｰﾅｰ企業CD
 */
function asOnClick_insertRecord(vFcOwnerCode) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_INSERT))) {
        return;
    }
    isModified_layer = false;

    let xMergeData = [];
    xMergeData.push(
        {"name": "fcOwnerCode", "value": vFcOwnerCode}
    );

    //登録実行
    as_insertRecord(aspit.getFormData(layerForm_loadLayerInsert, xMergeData, null));
}

/**
 * 登録実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_insertRecord(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_insertRecord"
        , url: URL_INSERT_RECORD
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultCode === CODE_SUCCESSFUL) {
                //明細リロード
                asStartPagination_loadMeisai();
            } else {
                asShowMainMessage(json.resultMessage);
            }
            aspit.closeLayer(xLayerLevel);
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //明細表示を待ってから処理待ち画像非表示化
            setTimeout(() => {
                aspit.closeLoadingWait();
            }, 3000);
        }
    });
}

//endregion

//region deleteRecord用の関数（端数設定削除処理）

/**
 * deleteRecordボタン押下時処理。
 *
 * @param vFcOwnerCode FCｵｰﾅｰ企業CD
 */
function asOnClick_deleteRecord(vFcOwnerCode) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    isModified_layer = false;

    let xMergeData = [];
    xMergeData.push(
        {"name": "fcOwnerCode", "value": vFcOwnerCode}
    );

    //削除実行
    as_deleteRecord(aspit.getFormData(null, xMergeData, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteRecord(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteRecord"
        , url: URL_DELETE_RECORD
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultCode === CODE_SUCCESSFUL) {
                //明細リロード
                asStartPagination_loadMeisai();
            } else {
                asShowMainMessage(json.resultMessage);
            }
            aspit.closeLayer(xLayerLevel);
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //明細表示を待ってから処理待ち画像非表示化
            setTimeout(() => {
                aspit.closeLoadingWait();
            }, 3000);
        }
    });
}

//endregion

//region gotoTmfg20用の関数（tmfg20への画面遷移）

/**
 * gotoTmfg20ボタン押下時処理。
 */
function asOnClick_gotoTmfg20() {
    gotoTmfg20Form.submit();
}

//endregion
