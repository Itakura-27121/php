/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm_loadUserMeisai: false */
/*global layerForm_loadLayerTenpoSetting: false */
/*global layerForm_loadTenpoSetting: false */
/*global URL_LOAD_USER_MEISAI: false */
/*global URL_LOAD_LAYER_TENPO_SETTING: false */
/*global URL_LOAD_TENPO_SETTING_MEISAI: false */
/*global URL_UPDATE_RECORDS: false */
/*global layerForm_loadLayerTenpoSetting: false */
/*global isChoai: false */
/*global KIGYO_SHIIRESAKI: false */
/*global TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO_WITH_KIGYO_SHIIRESAKI: false */

/**
 * 「仕入先ユーザ参照可能店舗設定」画面用JavaScriptファイル
 *
 * @version  Rev 23.12.12 V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 新規作成 by 山下
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} pageLimit
 */

//DateObj
//編集フラグ
let isModified_meisaiForm;
let isModified_layerHenkanHyoForm;
//セレクトボックス用のDeferredインタフェース
let dfd_kigyo;
let dfd_tenpo;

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
                asOnClick_loadUserMeisai();
                break;
            case "loadUserMeisai_first":
            case "loadUserMeisai_bottom_first":
                //ページネーション処理（明細部）
                asStartPagination_loadUserMeisai(this, "first");
                break;
            case "loadUserMeisai_prev":
            case "loadUserMeisai_bottom_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadUserMeisai(this, "prev");
                break;
            case "loadUserMeisai_next":
            case "loadUserMeisai_bottom_next":
                //ページネーション処理（明細部）
                asStartPagination_loadUserMeisai(this, "next");
                break;
            case "loadUserMeisai_last":
            case "loadUserMeisai_bottom_last":
                //ページネーション処理（明細部）
                asStartPagination_loadUserMeisai(this, "last");
                break;
            case "actionToggleCriteria_loadLayerTenpoSetting":
                //検索条件の開閉（店舗設定レイヤー）
                asToggleSearchBlock_loadLayerTenpoSetting();
                break;
            case "actionResetCriteria_loadLayerTenpoSetting":
                //入力リセット（店舗設定レイヤー）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize_loadLayerTenpoSetting(true);
                }
                break;
            case "actionSearch_loadLayerTenpoSetting":
                //検索（店舗設定レイヤー要求部その他）
                asOnClick_loadTenpoSettingMeisai();
                break;
            case "loadTenpoSettingMeisai_first":
            case "loadTenpoSettingMeisai_bottom_first":
                //ページネーション処理（店舗設定明細部）
                asStartPagination_loadTenpoSettingMeisai(this, "first");
                break;
            case "loadTenpoSettingMeisai_prev":
            case "loadTenpoSettingMeisai_bottom_prev":
                //ページネーション処理（店舗設定明細部）
                asStartPagination_loadTenpoSettingMeisai(this, "prev");
                break;
            case "loadTenpoSettingMeisai_next":
            case "loadTenpoSettingMeisai_bottom_next":
                //ページネーション処理（店舗設定明細部）
                asStartPagination_loadTenpoSettingMeisai(this, "next");
                break;
            case "loadTenpoSettingMeisai_last":
            case "loadTenpoSettingMeisai_bottom_last":
                //ページネーション処理（店舗設定明細部）
                asStartPagination_loadTenpoSettingMeisai(this, "last");
                break;
            case "actionUpdate_loadTenpoSetting":
                //更新（店舗設定明細部）
                asOnClick_updateRecords();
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
    //企業セレクト
    const kigyoCriteriaFactory = () => {
        const $eigyosho = $("#eigyosho");
        return {
            "eigyoshoCode": $eigyosho.val(),
            "isChoai": isChoai ? 1 : 0,
            "kigyoTenpo": $eigyosho.val() === "9999" ? KIGYO_SHIIRESAKI : TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO_WITH_KIGYO_SHIIRESAKI
        };
    };
    dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, "0", false, [{
        value: "0", text: "全ての企業"
    }], null, true);
    //企業セレクト
    const tenpoCriteriaFactory = () => {
        const $kigyo = $("#kigyo");
        const $eigyosho = $("#eigyosho");
        return {
            "kigyoCode": $kigyo.val(),
            "fixOnly": ($kigyo.val() === "0"),
            "eigyoshoCode": $eigyosho.val(),
            "isChoai": isChoai ? 1 : 0,
            "kigyoTenpo": $eigyosho.val() === "9999" ? KIGYO_SHIIRESAKI : TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO_WITH_KIGYO_SHIIRESAKI
        };
    };
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "code", "name", tenpoCriteriaFactory, "0", false, [{
        value: "0", text: "全ての店舗"
    }]);

    /*--------------------
     * 検索レイヤ表示用
     */
    //企業検索レイヤ
    aspit.addSearchLayer("kigyo", "#idKigyoSearch", 2, "#kigyo", "code", "name", kigyoCriteriaFactory);

    //店舗検索レイヤ
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 2, "#tenpo", "code", "name", tenpoCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：会員様コード・指定方法
    $(document).on("change", "#searchForm input[name=userIdMethod]", asChangeUserIdMethod);

    //企業セレクト変更時処理
    $(document).on("change", "#kigyo", function () {
        //処理待ち画像表示
        aspit.openLoadingWait();
        dfd_tenpo()
            .fail(() => asShowMainMessage(CODE_DB_ERROR))
            .always(aspit.closeLoadingWait);
    });

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：会員様コード・ユーザ名押下時
    $(document).on("click", "#detailTable_loadUserMeisai .link-text", function () {
        const userId = $(this).data("userId");
        asOnClick_loadLayerTenpoSetting(userId);
    });
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadUserMeisai_page, #loadUserMeisai_limit", function () {
        //明細上部から明細下部へセレクトボックスの値を同期
        $("#loadUserMeisai_bottom_page").val($("#loadUserMeisai_page").val());
        $("#loadUserMeisai_bottom_limit").val($("#loadUserMeisai_limit").val());
        asStartPagination_loadUserMeisai(this, this.name);
    });
    $(document).on("change", "#loadUserMeisai_bottom_page, #loadUserMeisai_bottom_limit", function () {
        //明細下部から明細上部へセレクトボックスの値を同期
        $("#loadUserMeisai_page").val($("#loadUserMeisai_bottom_page").val());
        $("#loadUserMeisai_limit").val($("#loadUserMeisai_bottom_limit").val());
        asStartPagination_loadUserMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadUserMeisai_page, #loadUserMeisai_limit, #loadUserMeisai_bottom_page, #loadUserMeisai_bottom_limit", function () {
        this.prevValue = this.value;
    });
    /*--------------------
     * 店舗設定レイヤー明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadTenpoSettingMeisai_page, #loadTenpoSettingMeisai_limit", function () {
        //明細上部から明細下部へセレクトボックスの値を同期
        $("#loadTenpoSettingMeisai_bottom_page").val($("#loadTenpoSettingMeisai_page").val());
        $("#loadTenpoSettingMeisai_bottom_limit").val($("#loadTenpoSettingMeisai_limit").val());
        asStartPagination_loadTenpoSettingMeisai(this, this.name);
    });
    $(document).on("change", "#loadTenpoSettingMeisai_bottom_page, #loadTenpoSettingMeisai_bottom_limit", function () {
        //明細下部から明細上部へセレクトボックスの値を同期
        $("#loadTenpoSettingMeisai_page").val($("#loadTenpoSettingMeisai_bottom_page").val());
        $("#loadTenpoSettingMeisai_limit").val($("#loadTenpoSettingMeisai_bottom_limit").val());
        asStartPagination_loadTenpoSettingMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadTenpoSettingMeisai_page, #loadTenpoSettingMeisai_limit, #loadTenpoSettingMeisai_bottom_page, #loadTenpoSettingMeisai_bottom_limit", function () {
        this.prevValue = this.value;
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm_loadUserMeisai input", () => {
        isModified_meisaiForm = true;
    });

    //チェックボックスによる背景色変更
    $(document).on("click", "#layerForm_loadTenpoSetting .check", function () {
        const rowId = $(this).data("rowId");
        const kigyoCode = $(this).data("kigyoCode");
        if (rowId === "row_0") {
            //企業行の場合
            asKigyoCheck_loadTenpoSettingMeisai(this, this.checked, kigyoCode);
        } else {
            // チェックされている場合
            if (this.checked) {
                $("#" + rowId + "_" + kigyoCode).removeClass("tenpo-color").addClass("checked-color");
                $("#row_0_" + kigyoCode).find("input.check").prop("checked", true);
            } else {
                $("#" + rowId + "_" + kigyoCode).removeClass("checked-color").addClass("tenpo-color");
            }
        }
    });

    //レイヤ明細画面の編集フラグ有効(「入力内容が破棄されますがよろしいですか？」)
    $(document).on("change", "#layerForm_loadTenpoSetting input", function () {
        isModified_layerHenkanHyoForm = true;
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

    //表示制御
    asToggleSearchBlock(true);
    asChangeUserIdMethod();

    //編集フラグの初期化
    isModified_layerHenkanHyoForm = false;

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandLoadLayerTenpoSetting").removeClass("display-none");
    }
    aspit.closeLoadingWait();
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "仕入先ユーザ参照可能店舗設定"))) {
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
    if (vLayerLevel === 1) {
        if (isModified_layerHenkanHyoForm) {
            if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                return false;
            }
        }
        isModified_layerHenkanHyoForm = false;
    }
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
}

/**
 * 会員様コード・指定方法の変更時処理。
 */
function asChangeUserIdMethod() {
    const $IdMethod = $("input[name='userIdMethod']:checked");
    const $IdTo = $("input[name='userIdTo");
    switch ($IdMethod.val()) {
        case "1":
            //値指定
            $IdTo.prop("disabled", true);
            $IdTo.val("");
            break;
        case "4":
            //範囲指定
            $IdTo.prop("disabled", false);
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

//region loadUserMeisai用の関数（ユーザ明細画面）

/**
 * loadUserMeisaiボタン押下時処理。
 */
function asOnClick_loadUserMeisai() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadUserMeisai()) {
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

    //検索実行
    as_loadUserMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadUserMeisai() {
    //会員様CD：コードチェック(8,0)
    let $userIdFrom = $("#userIdFrom");
    let $userIdTo = $("#userIdTo");
    if (!aspit.validateHankaku($userIdFrom, "会員様コード", 8)) {
        return false;
    }
    if ($(searchForm.userIdMethod).filter(":checked").val() === "4") {
        //範囲指定
        if (!aspit.validateHankaku($userIdTo, "会員様コード", 8)) {
            return false;
        }
        //会員様CD：大小比較チェック
        if (!aspit.validateCompareNumeric($userIdFrom, $userIdTo, "会員様コード")) {
            return false;
        }
    }
    //ユーザ名：最大長チェック
    if (!aspit.validateMaxLength($("#userName"), "ユーザ名", 255)) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * loadUserMeisai用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadUserMeisai(vObj, vPaginatorName) {
    //検索実行
    as_loadUserMeisai(aspit.getFormData(meisaiForm_loadUserMeisai, null, vPaginatorName));
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadUserMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer",
        name: "as_loadUserMeisai",
        url: URL_LOAD_USER_MEISAI,
        data: vData,
        success: as_loadUserMeisai_success,
        error: as_loadUserMeisai_error,
        complete: as_loadUserMeisai_complete
    });
}

/**
 * as_loadUserMeisaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadUserMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadUserMeisai").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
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
 * as_loadUserMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadUserMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadUserMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadUserMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region loadLayerTenpoSetting用の関数（店舗設定レイヤー）

/**
 * 店舗設定レイヤー検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock_loadLayerTenpoSetting(vFlg) {
    aspit.toggleTargetBlock($("#layerForm_loadLayerTenpoSetting_search")
        , "検索条件"
        , $("#actionToggleCriteriaText_loadLayerTenpoSetting")
        , $("#actionToggleCriteriaSymbol_loadLayerTenpoSetting")
        , vFlg);
}

/**
 * 店舗設定レイヤ入力リセット処理
 *
 * @param vResetFlg リセット時のみtrue
 */
function asInitialize_loadLayerTenpoSetting(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        layerForm_loadLayerTenpoSetting.reset();
    }
    //クッキー値の適用
    $(layerForm_loadLayerTenpoSetting.pageLimit).val(aspit.loadCookie("pageLimit_layer", 10));

    //表示制御
    asToggleSearchBlock_loadLayerTenpoSetting(true);

    //セレクトボックス初期化処理
    dfd_kigyo()
        .then(dfd_tenpo)
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        })
        .always(aspit.closeLoadingWait);

    //編集フラグの初期化
    isModified_layerHenkanHyoForm = false;
}

/**
 * loadLayerTenpoSettingボタン押下時処理。
 */
function asOnClick_loadLayerTenpoSetting(userId) {
    asHideMainMessage_loadLayerTenpoSetting();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ編集フラグ初期化
    isModified_layerHenkanHyoForm = false;

    //レイヤ表示
    const xMergeData = [{"name": "userId", "value": userId}];
    as_loadLayerTenpoSetting(aspit.getFormData(meisaiForm_loadUserMeisai, xMergeData, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerTenpoSetting(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage_loadLayerTenpoSetting();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container", name: "as_loadLayerTenpoSetting", url: URL_LOAD_LAYER_TENPO_SETTING, data: vData, success: () => {
            const resultCode = +$("#resultCode_loadLayerTenpoSetting").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //企業・店舗セレクトボックス初期化
                asInitialize_loadLayerTenpoSetting(false);
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel, 50);
            } else {
                asShowMainMessage(getAspitMessage(resultCode));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }, error: () => {
            //Ajaxエラー
            asShowMainMessage_loadLayerTenpoSetting(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }, complete: () => {

        }
    });
}

/**
 * 店舗設定レイヤメッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage_loadLayerTenpoSetting(vMessage) {
    $("#messageText_loadLayerTenpoSetting").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerTenpoSetting").removeClass("display-none");
}

/**
 * 店舗設定レイヤメッセージ表示ブロックを非表示にする。
 */
function asHideMainMessage_loadLayerTenpoSetting() {
    $("#messageText_loadLayerTenpoSetting").empty();
    $("#messageContainer_loadLayerTenpoSetting").addClass("display-none");
}

//endregion

//region loadTenpoSettingMeisai用の関数（店舗設定レイヤー明細）

/**
 * loadTenpoSettingMeisaiボタン押下時処理。
 */
function asOnClick_loadTenpoSettingMeisai() {
    asHideMainMessage_loadLayerTenpoSetting();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //クッキー値保存
    aspit.saveCookie("pageLimit_layer", $(layerForm_loadLayerTenpoSetting.pageLimit).val());

    //検索実行

    const xMergeData = [{"name": "isChoai", "value": isChoai ? 1 : 0}];
    as_loadTenpoSettingMeisai(aspit.getFormData(layerForm_loadLayerTenpoSetting, xMergeData, null));
}

/**
 * loadTenpoSettingMeisai用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadTenpoSettingMeisai(vObj, vPaginatorName) {

    const xMergeData = [{"name": "updateFlg", "value": 1},];
    //検索実行
    as_loadTenpoSettingMeisai(aspit.getFormData(layerForm_loadTenpoSetting, xMergeData, vPaginatorName));
}

/**
 * loadTenpoSettingMeisai用の企業行チェック処理開始。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vChecked       チェックの有無
 * @param vKigyoCode     企業CD
 */
function asKigyoCheck_loadTenpoSettingMeisai(vObj, vChecked, vKigyoCode) {
    const xMergeData = [
        {"name": "checkKigyo", "value": vChecked ? 1 : 0},
        {"name": "kigyoCode", "value": vKigyoCode},
        {"name": "updateFlg", "value": 0},
    ];
    //検索実行
    as_loadTenpoSettingMeisai(aspit.getFormData(layerForm_loadTenpoSetting, xMergeData, null));
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadTenpoSettingMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#meisaiContainer_loadLayerTenpoSetting").empty().hide();
    asHideMainMessage_loadLayerTenpoSetting();
    //Ajax呼び出し
    aspit.load({
        selector: "#meisaiContainer_loadLayerTenpoSetting",
        name: "as_loadTenpoSettingMeisai",
        url: URL_LOAD_TENPO_SETTING_MEISAI,
        data: vData,
        success: as_loadTenpoSettingMeisai_success,
        error: as_loadTenpoSettingMeisai_error,
        complete: as_loadTenpoSettingMeisai_complete
    });
}

/**
 * as_loadTenpoSettingMeisaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadTenpoSettingMeisai_success(responseText, textStatus, jqXHR) {
    const xLayerLevel = 1;
    //縦位置調整
    aspit.adjustLayerVerticalPosition($("#layerLevel1Container"));
    switch ($("#resultCode_loadTenpoSettingMeisai").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#meisaiContainer_loadLayerTenpoSetting").show();
            //ページ推移でレイヤ位置がずれないように、レイヤ再表示
            aspit.openLayer(xLayerLevel, 50);
            break;
        case CODE_NO_RECORD:
            asShowMainMessage_loadLayerTenpoSetting(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage_loadLayerTenpoSetting(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage_loadLayerTenpoSetting(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

/**
 * as_loadTenpoSettingMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadTenpoSettingMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage_loadLayerTenpoSetting(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadTenpoSettingMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadTenpoSettingMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock_loadLayerTenpoSetting(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region updateRecords用の関数（更新処理）

/**
 * updateRecordsボタン押下時処理。
 */
function asOnClick_updateRecords() {
    asHideMainMessage_loadLayerTenpoSetting();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_layerHenkanHyoForm = false;

    const xMergeData = [{"name": "updateFlg", "value": 1},];
    //更新実行
    as_updateRecords(aspit.getFormData(layerForm_loadTenpoSetting, xMergeData, null));
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateRecords(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#meisaiContainer_loadLayerTenpoSetting").empty().hide();
    asHideMainMessage_loadLayerTenpoSetting();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateRecords", url: URL_UPDATE_RECORDS, data: vData, success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage_loadLayerTenpoSetting(json.resultMessage);
        }, error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerTenpoSetting(getAspitMessage(CODE_DB_ERROR));
        }, complete: () => { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock_loadLayerTenpoSetting(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
