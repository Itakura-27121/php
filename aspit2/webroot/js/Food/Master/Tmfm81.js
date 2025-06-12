/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_LAYER_INSERT: false */
/*global URL_LOAD_LAYER_DETAIL: false */
/*global URL_INSERT_RECORD: false */
/*global URL_UPDATE_RECORD_STATUS: false */
/*global URL_UPDATE_RECORD_PASSWORD: false */
/*global URL_DELETE_RECORD: false */
/*global layerForm_loadLayerInsert: false */


/**
 * 「APIユーザマスタ」画面用JavaScriptファイル
 *
 * @version  Rev 25.5.27  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） 新規作成 by 高柳
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} protoCodeFrom
 * @property {Object} protoCodeTo
 * @property {Object} protoCodeList
 * @property {Object} protoCodeMethod
 * @property {Object} pageLimit
 */

//DateObj
//編集フラグ
let isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
let dfd_kigyo;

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
            case "commandLoadLayerInsert":
                //レイヤ表示（コマンドリスト）
                asOnClick_loadLayerInsert();
                break;
            case "commandToggleCriteria":
                //条件表示（コマンドリスト）
                asToggleSearchBlock(true);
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
            case "actionResetCriteria_loadLayerInsert":
                //入力リセット（登録レイヤ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize_loadLayerInsert(true);
                }
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_loadMeisai();
                break;
            case "actionInsert_loadLayerInsert":
                //登録処理(loadLayerInsert)
                asOnClick_insertRecord();
                break;
            case "actionUpdateStatus_suspend_loadLayerDetail":
                //利用停止(loadLayerDetail)
                asOnClick_updateRecordStatus($(this).data("user-id"), false);
                break;
            case "actionUpdateStatus_resume_loadLayerDetail":
                //利用再開(loadLayerDetail)
                asOnClick_updateRecordStatus($(this).data("user-id"), true);
                break;
            case "actionUpdatePassword_loadLayerDetail":
                //パスワード再生成(loadLayerDetail)
                asOnClick_updateRecordPassword($(this).data("user-id"));
                break;
            case "actionDelete_loadLayerDetail":
                //削除処理(loadLayerDetail)
                asOnClick_deleteRecord($(this).data("user-id"));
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
            case "copyTextClientId":
                //クライアントIDコピー
                copyToClipboard($(this).data("client-id"));
                break;
            case "copyTextClientSecret":
                //クライアントシークレットコピー
                copyToClipboard($(this).data("client-secret"));
                break;
            case "copyTextApiUserId":
                //ユーザIDコピー
                copyToClipboard($(this).data("api-user-id"));
                break;
            case "copyTextApiUserPassword":
                //パスワードコピー
                copyToClipboard($(this).data("api-user-password"));
                break;
        }
        window.setTimeout(() => {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * DateObj取得
     */
    aspit.setCalenderCallChangeEvent();
    /*

    */
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    const kigyoCriteriaFactory = () => {
        return {
            "uriageModuleFilter": 1,
        };
    };
    dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyoCode", "code", "name", kigyoCriteriaFactory, "0", false, [{
        value: "0",
        text: ""
    }]);

    /*--------------------
     * 検索レイヤ表示用
     */
    //企業検索レイヤ
    aspit.addSearchLayer("kigyo", "#idKigyoSearch", 2, "#kigyoCode", "code", "name", kigyoCriteriaFactory);
    /*--------------------
     * 検索フォームイベント割り当て
     */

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

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", () => {
        isModified_meisaiForm = true;
    });

    //明細部：リンク押下
    $(document).on("click", "#detailTable_loadMeisai span.link-text", (event) => {
        asOnClick_loadLayerDetail($(event.currentTarget).data("user-id"));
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
    $("input[name=status]").val([aspit.loadCookie("status", 9)]);
    //表示制御
    asToggleSearchBlock(true);

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandLoadLayerInsert,#commandDummy").removeClass("display-none");
    }

    aspit.closeLoadingWait();
}

/**
 * 登録レイヤ入力リセット処理。
 *
 *
 * @param vResetFlg リセット時のみtrue
 */
function asInitialize_loadLayerInsert(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        layerForm_loadLayerInsert.reset();
    }
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));

    //セレクトボックス初期化処理
    dfd_kigyo()
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        })
        .always(aspit.closeLoadingWait);
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "APIユーザマスタ"))) {
            return false;
        }
    }
    return true;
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
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数（検索条件画面）

/**
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock(vFlg) {
    aspit.toggleSearchBlock(vFlg);
//    }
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

//region loadMeisai用の関数（明細画面）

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
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("status", $("input[name=status]:checked").val());

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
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
    const xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisai_loadMeisai()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
        }
        return;
    }
    //検索実行
    as_loadMeisai(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisai_loadMeisai() {
    //チェックOK
    return true;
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
    $("#commandUpdateRecord").addClass("display-none");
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
            $("#commandUpdateRecord").removeClass("display-none");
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

//region loadLayerInsert用の関数（新規登録レイヤ）

/**
 * loadLayerInsertボタン押下時処理。
 */
function asOnClick_loadLayerInsert() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_loadLayerInsert(aspit.getFormData(searchForm, null));
}

/**
 * レイヤフォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadLayerInsert() {
    let $obj;
    //企業:必須チェック
    $obj = $("#kigyoCode");
    if (!aspit.validateSelected($obj, "企業")) {
        return false;
    }

    //チェックOK
    return true;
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
                //企業セレクトボックス初期化
                asInitialize_loadLayerInsert(true);
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);
                if (navigator.clipboard) {
                    //クリップボード機能無効なのでコピーボタン非表示
                    $("#copyTextClientId").removeClass("display-none");
                    $("#copyTextClientSecret").removeClass("display-none");
                    $("#copyTextApiUserId").removeClass("display-none");
                    $("#copyTextApiUserPassword").removeClass("display-none");
                }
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

//region loadLayerDetail用の関数（詳細レイヤ）

/**
 * loadLayerDetailボタン押下時処理。
 */
function asOnClick_loadLayerDetail(vUserId) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    const xMergeData = [{"name": "userId", "value": vUserId}];
    as_loadLayerDetail(aspit.getFormData(searchForm, xMergeData));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerDetail(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerDetail"
        , url: URL_LOAD_LAYER_DETAIL
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerDetail").val();
            if (resultCode === CODE_SUCCESSFUL) {
                if (!navigator.clipboard) {
                    //クリップボード機能無効なのでコピーボタン非表示
                    $("#copyTextClientId").addClass("display-none");
                    $("#copyTextClientSecret").addClass("display-none");
                    $("#copyTextApiUserId").addClass("display-none");
                    $("#copyTextApiUserPassword").addClass("display-none");
                }
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);
            } else {
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);
                if (resultCode === CODE_NO_RECORD) {
                    asShowLayerMessageDetailLayer("ユーザIDが存在しませんでした。");
                } else {
                    asShowLayerMessageDetailLayer(getAspitMessage(resultCode));
                }
            }
        }
        , error: () => {
            //Ajaxエラー
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            asShowLayerMessageDetailLayer(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region insertRecord用の関数（登録処理）

/**
 * insertRecordボタン押下時処理。
 */
function asOnClick_insertRecord() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!afValidate_insertRecord()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_INSERT))) {
        return;
    }
    isModified_meisaiForm = false;

    //登録実行
    as_insertRecord(aspit.getFormData(layerForm_loadLayerInsert, null, null));
}

/**
 * 登録対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_insertRecord() {
    if (!afValidate_loadLayerInsert()) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 登録実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_insertRecord(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#detailArea_loadLayerInsert").empty().hide();
    //メッセージを非表示
    asHideLayerMessageInsertLayer();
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
            asShowLayerMessageInsertLayer(json.resultMessage);
            if (json.resultCode === CODE_SUCCESSFUL) {
                $("#result_clientName_loadLayer").text(json.resultData["clientName"]);
                $("#result_clientId_loadLayer").text(json.resultData["clientId"]);
                $("#copyTextClientId").data("clientId", json.resultData["clientId"]);
                $("#result_clientSecret_loadLayer").text(json.resultData["clientSecret"]);
                $("#copyTextClientSecret").data("clientSecret", json.resultData["clientSecret"]);
                $("#result_kigyoName_loadLayer").text(json.resultData["comName"]);
                $("#result_fcMode_loadLayer").text(json.resultData["fcMode"]);
                $("#result_apiUserId_loadLayer").text(json.resultData["apiUserId"]);
                $("#copyTextApiUserId").data("apiUserId", json.resultData["apiUserId"]);
                $("#result_apiUserPassword_loadLayer").text(json.resultData["apiUserPassword"]);
                $("#copyTextApiUserPassword").data("apiUserPassword", json.resultData["apiUserPassword"]);
                $("#result_detailArea_loadLayerInsert").removeClass("display-none");
            }
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowLayerMessageInsertLayer(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowLayerMessageInsertLayer(vMessage) {
    $("#messageText_loadLayerInsert").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerInsert").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 */
function asHideLayerMessageInsertLayer() {
    $("#messageText_loadLayerInsert").empty();
    $("#messageContainer_loadLayerInsert").addClass("display-none");
}

//endregion

//region updateRecordStatus用の関数（更新処理）
/**
 * updateRecordStatusボタン押下時処理。
 * @param vUserId ユーザID
 * @param isSuspend  true:利用停止中 false:利用中
 */
function asOnClick_updateRecordStatus(vUserId, isSuspend) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    const xMergeData = [{"name": "userId", "value": vUserId}, {"name": "isSuspend", "value": isSuspend}];
    as_updateOrDeleteRecord(aspit.getFormData(meisaiForm, xMergeData), URL_UPDATE_RECORD_STATUS);
}

//endregion

//region updateRecordPassword用の関数（更新処理）
/**
 * updateRecordStatusボタン押下時処理。
 * @param vUserId ユーザID
 */
function asOnClick_updateRecordPassword(vUserId) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm("パスワード再生成を実行すると、現在のパスワードは即時無効となりますがよろしいですか？")) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    const xMergeData = [{"name": "userId", "value": vUserId}];
    as_updateOrDeleteRecord(aspit.getFormData(meisaiForm, xMergeData), URL_UPDATE_RECORD_PASSWORD);
}

//endregion

//region deleteRecord用の関数（削除処理）

/**
 * deleteRecordボタン押下時処理。
 * @param vUserId ユーザID
 */
function asOnClick_deleteRecord(vUserId) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    const xMergeData = [{"name": "userId", "value": vUserId}];
    as_updateOrDeleteRecord(aspit.getFormData(meisaiForm, xMergeData), URL_DELETE_RECORD);
}

//endregion

//region loadlayerDetailの更新/削除処理で使う関数
/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vUrl 送信先のurl
 */
function as_updateOrDeleteRecord(vData, vUrl) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#detailArea_loadLayerDetail").empty().hide();
    //メッセージを非表示
    asHideLayerMessageDetailLayer();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateRecordStatus"
        , url: vUrl
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            //メッセージ表示
            asShowLayerMessageDetailLayer(json.resultMessage);
            asOnClick_loadMeisai();
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            //メッセージ表示
            asShowLayerMessageDetailLayer(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowLayerMessageDetailLayer(vMessage) {
    $("#messageText_loadLayerDetail").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerDetail").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 */
function asHideLayerMessageDetailLayer() {
    $("#messageText_loadLayerDetail").empty();
    $("#messageContainer_loadLayerDetail").addClass("display-none");
}

//endregion

//region その他
/**
 * クリップボードにコピー
 */
function copyToClipboard($text) {
    //初回起動時必ず失敗になるため、1度空文字をコピー
    navigator.clipboard.writeText("");
    navigator.clipboard.writeText($text).then(() => {
        alert("コピーしました");
    }).catch(err => {
        alert("コピーに失敗しました");
    });

}

//endregion
