/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global layerForm_loadLayerSeikyuHeader: false */
/*global layerForm_loadLayerSeikyuDetail: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_KICK_EXE_TOP_030: false */
/*global URL_WAIT_TOP_030: false */
/*global URL_LOAD_LAYER_SEIKYU_HEADER: false */
/*global URL_LOAD_LAYER_SEIKYU_DETAIL: false */
/*global URL_DELETE_SEIKYU_DETAIL: false */
/*global URL_UPDATE_SEIKYU_DETAIL: false */
/*global URL_UPDATE_SEIKYU_HEADER: false */
/*global URL_UPDATE_TO_CONFIRMED: false */


/**
 * 「FC請求処理」画面用JavaScriptファイル
 *
 * @version  Rev 23.6.26  V2A9-72 FC請求の適格請求書対応（s-1017） 新規作成 by 吉村
 * @version  Rev 24.1.26  V2A9-862 FC請求の適格請求書対応（２次）（s-1264）by 横尾
 */

//編集フラグ
let isModified_meisaiForm;
let isModified_layerLevel1;
let isModified_layerLevel2;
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
            case "commandKickExeTop030":
                //実行（コマンドリスト）
                asOnClick_kickExeTop030();
                break;
            case "commandUpdateToConfirmed":
                //確定（コマンドリスト）
                asOnClick_updateToConfirmed(1);
                break;
            case "commandUpdateForCancelOfConfirmed":
                //確定解除（コマンドリスト）
                asOnClick_updateToConfirmed(0);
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
            case "loadMeisai_bottom_first":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "first");
                break;
            case "loadMeisai_prev":
            case "loadMeisai_bottom_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "prev");
                break;
            case "loadMeisai_next":
            case "loadMeisai_bottom_next":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "next");
                break;
            case "loadMeisai_last":
            case "loadMeisai_bottom_last":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "last");
                break;
            case "loadMeisai_allToggleOn":
            case "loadMeisai_bottom_allToggleOn":
                //全件選択（明細部）
                asStartPagination_loadMeisai(this, "allToggleOn");
                break;
            case "loadMeisai_allToggleOff":
            case "loadMeisai_bottom_allToggleOff":
                //全件選択解除（明細部）
                asStartPagination_loadMeisai(this, "allToggleOff");
                break;
            case "loadMeisai_toggleOn":
            case "loadMeisai_bottom_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.target-flag").prop("checked", true);
                break;
            case "loadMeisai_toggleOff":
            case "loadMeisai_bottom_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.target-flag").prop("checked", false);
                break;
            case "actionAddDetail_loadLayerSeikyuHeader":
                //請求項目追加（請求項目設定レイヤ）
                asOnClick_loadLayerSeikyuDetail(0);
                break;
            case "actionUpdate_loadLayerSeikyuHeader":
                //更新（請求項目設定レイヤ）
                asOnClick_updateSeikyuHeader();
                break;
            case "actionReset_loadLayerSeikyuDetail":
                //入力リセット（請求項目詳細レイヤ）
                layerForm_loadLayerSeikyuDetail.reset();
                const $seikyu = $("#seikyu_loadLayerSeikyuDetail");
                if ($seikyu.length) {
                    asOnChange_seikyu_loadLayerSeikyuDetail($seikyu.get(0));
                }
                break;
            case "actionInsert_loadLayerSeikyuDetail":
                //設定（請求項目詳細レイヤ）
                asOnClick_updateSeikyuDetail();
                break;
            default:
                if ($(this).hasClass("delete-button")) {
                    //請求項目設定レイヤの削除ボタン
                    asOnClick_deleteSeikyuDetail($(this).data("rowNumber"));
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
    const kigyoCriteriaFactory = () => {
        return {"excludeSelf": 1, "includeOwner": 1};
    };
    dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, "0", false, [{
        value: "0", text: "全ての企業"
    }]);
    const tenpoCriteriaFactory = () => {
        return {"fcSeikyuTenpo": 1, "fcKigyoCode": $("#kigyo").val().join()};
    };
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
        value: "0", text: "全ての店舗"
    }]);
    /*--------------------
     * 検索レイヤ表示用
     */
    //企業検索レイヤ
    aspit.addSearchLayer("kigyo", "#idKigyoSearch", 1, "#kigyo", "code", "name", kigyoCriteriaFactory);
    //店舗検索レイヤ
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "pkey", "name", tenpoCriteriaFactory);

    /*--------------------
     * 企業検索レイヤイベント割り当て
     */
    //企業セレクトの変更イベント
    $(document).on("change", "#kigyo", function () {
        dfd_tenpo();
    });
    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", (event) => {
        //明細上部から明細下部へセレクトボックスの値を同期
        $("#loadMeisai_bottom_page").val($("#loadMeisai_page").val());
        $("#loadMeisai_bottom_limit").val($("#loadMeisai_limit").val());
        asStartPagination_loadMeisai(event.target, event.target.name);
    });
    $(document).on("change", "#loadMeisai_bottom_page, #loadMeisai_bottom_limit", (event) => {
        //明細下部から明細上部へセレクトボックスの値を同期
        $("#loadMeisai_page").val($("#loadMeisai_bottom_page").val());
        $("#loadMeisai_limit").val($("#loadMeisai_bottom_limit").val());
        asStartPagination_loadMeisai(event.target, event.target.name);
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", () => {
        isModified_meisaiForm = true;
    });
    //明細部フォーム：リンク押下
    $(document).on("click", "#detailTable_loadMeisai span.link-text", (event) => {
        asOnClick_loadLayerSeikyuHeader($(event.target).data("row-number"));
    });

    /*--------------------
     * 請求項目設定レイヤイベント割り当て
     */
    //設定レイヤフォーム：リンク押下
    $(document).on("click", "#detailTable_loadLayerSeikyuHeader span.link-text", (event) => {
        asOnClick_loadLayerSeikyuDetail($(event.target).data("row-number"));
    });

    /*--------------------
     * 請求項目詳細レイヤイベント割り当て
     */
    //詳細レイヤフォーム：編集フラグの有効可
    $(document).on("change", "#layerForm_loadLayerSeikyuDetail input, #layerForm_loadLayerSeikyuDetail select", () => {
        isModified_layerLevel2 = true;
    });
    //請求項目：変更
    $(document).on("change", "#seikyu_loadLayerSeikyuDetail", (event) => {
        asOnChange_seikyu_loadLayerSeikyuDetail(event.target);
    });
    //請求金額：フォーカスイベント
    $(document).on("focus", "#seikyuKingaku_loadLayerSeikyuDetail", (event) => {
        const $obj = $(event.target);
        $obj.val(aspit.removeComma($obj.val()));
    });
    $(document).on("blur", "#seikyuKingaku_loadLayerSeikyuDetail", (event) => {
        const $obj = $(event.target);
        if (aspit.isValidNumeric($obj.val())) {
            $obj.val(aspit.numberFormat($obj.val()));
        }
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

    //セレクトボックス全部クリア
    $("#kigyo , #tenpo").empty();
    //セレクトボックス初期化処理
    //企業初期化
    //->企業終了後に店舗初期化
    //->全て終了後に処理待ち画像非表示化
    dfd_kigyo()
        .then(dfd_tenpo)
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "FC請求処理"))) {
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
    switch (vLayerLevel) {
        case 1:
            if (isModified_layerLevel1) {
                if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                    return false;
                }
            }
            isModified_layerLevel1 = false;
            return true;
        case 2:
            if (isModified_layerLevel2) {
                if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                    return false;
                }
            }
            isModified_layerLevel2 = false;
            return true;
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
 * 検索ボタン押下時処理。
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

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //FCジー企業：未選択チェック
    if (!aspit.validateSelected($("#kigyo"), "FCジー企業", [])) {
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
    let xMergeData = null;
    let xPaginatorName = vPaginatorName;
    switch (vPaginatorName) {
        case "allToggleOn":
            //全件選択は「allToggle=on」を渡す指定ページ遷移扱い
            xMergeData = [{"name": "allToggle", "value": "on"}];
            xPaginatorName = "page";
            break;
        case "allToggleOff":
            //全件選択解除は「allToggle=off」を渡す指定ページ遷移扱い
            xMergeData = [{"name": "allToggle", "value": "off"}];
            xPaginatorName = "page";
            break;
    }
    //検索実行
    as_loadMeisai(aspit.getFormData(meisaiForm, xMergeData, xPaginatorName));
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
    $("#commandKickExeTop030,#commandUpdateToConfirmed,#commandUpdateForCancelOfConfirmed").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer",
        name: "as_loadMeisai",
        url: URL_LOAD_MEISAI,
        data: vData,
        success: as_loadMeisai_success,
        error: as_loadMeisai_error,
        complete: as_loadMeisai_complete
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
            $("#commandKickExeTop030,#commandUpdateToConfirmed,#commandUpdateForCancelOfConfirmed").removeClass("display-none");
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

//region kickExeTop030用の関数（請求処理バッチ起動）

/**
 * 実行ボタン押下時処理。
 */
function asOnClick_kickExeTop030() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm("請求処理を実行してよろしいですか？")) {
        return;
    }
    isModified_meisaiForm = false;

    //Exe起動処理要求
    as_kickExeTop030(aspit.getFormData(meisaiForm));
}

/**
 * 請求処理バッチ起動処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_kickExeTop030(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //コマンドボタンを非表示
    $("#commandKickExeTop030,#commandUpdateToConfirmed,#commandUpdateForCancelOfConfirmed").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_kickExeTop030", url: URL_KICK_EXE_TOP_030, //請求処理バッチ起動
        data: vData, //送信データ
        success: json => { // 正常系処理
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    // 待ち合わせ（初回は10秒）
                    setTimeout(() => as_wait_kickExeTop030(json), 10000);
                    break;
                case CODE_UPDATE_NO_RECORD:
                    asShowMainMessage("請求処理対象が選択されていません。");
                    //明細Div・コマンドボタンを再表示
                    $("#resultContainer").show();
                    $("#commandKickExeTop030,#commandUpdateToConfirmed,#commandUpdateForCancelOfConfirmed").removeClass("display-none");
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    break;
                default:
                    asShowMainMessage(getAspitMessage(json.resultCode));
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    break;
            }
        }, error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region waitTop030用の関数（請求処理バッチ待ち合わせ）

/**
 * 請求処理バッチ待ち合わせの処理。
 *
 * @param {Object} json
 */
function as_wait_kickExeTop030(json) {
    //待ち合わせ
    const batchId = {"name": "batchId", "value": json.batchId};
    const createDateTime = {"name": "createDateTime", "value": json.createDateTime};
    const xData = aspit.getFormData(null, [batchId, createDateTime], null);
    aspit.ajaxJSON({
        name: "as_wait_kickExeTop030", url: URL_WAIT_TOP_030, //請求処理バッチ待ち合わせ処理
        data: xData, //送信データ
        success: json => { // 正常系処理
            asShowMainMessage(json.resultMessage);
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    //請求処理終了
                    aspit.closeLoadingWait();
                    //結果表示
                    /**
                     * @property {array} json.resultList
                     * @property {string} row.number
                     * @property {string} row.kubun
                     * @property {string} row.kigyo
                     * @property {string} row.tenpo
                     * @property {string} row.seikyuUnit
                     */
                        //請求書出力単位が店舗単位のものが存在するか
                    const $existsTenpoSeikyu = json.resultList.filter((row) => row.seikyuUnit == "1").length;
                    if ($existsTenpoSeikyu) {
                        $table.append("<thead><tr><td>請求書番号</td><td>請求書区分</td><td>請求先企業名称</td><td>請求先店舗名称</td></tr></thead>");
                    } else {
                        $table.append("<thead><tr><td>請求書番号</td><td>請求書区分</td><td>請求先企業名称</td></tr></thead>");
                    }
                    const $tbody = $("<tbody>");
                    json.resultList.forEach((row) => {
                        const $tr = $("<tr>");
                        $tr.append($("<td class='seikyu-sho-number'>").text(row.number));
                        $tr.append($("<td class='seikyu-sho-kubun'>").text(row.kubun));
                        $tr.append($("<td class='kigyo-name'>").text(row.kigyo));
                        if (row.seikyuUnit == "1") {
                            $tr.append($("<td class='tenpo-name'>").text(row.tenpo));
                        } else if ($existsTenpoSeikyu) {
                            $tr.append($("<td class='tenpo-name'>"));
                        }
                        $tbody.append($tr);
                    });
                    $table.append($tbody);
                    $("#resultContainer").empty().append($table).show();
                    break;
                case CODE_PROCESSING:
                    //待ち合わせ続行
                    window.setTimeout(() => as_wait_kickExeTop030(json), 5000);
                    break;
                default:
                    //エラー
                    aspit.closeLoadingWait();
                    break;
            }
        }, error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region updateToConfirmed用の関数（請求書データを確定/確定解除）

/**
 * 確定ボタンまたは確定解除ボタン押下時処理。
 *
 * @param {number} shimeKubun 1:確定、0:確定解除
 */
function asOnClick_updateToConfirmed(shimeKubun) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm((shimeKubun ? "確定" : "確定解除") + "してよろしいですか？")) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    as_updateToConfirmed(aspit.getFormData(meisaiForm, [{"name": "shimeKubun", "value": shimeKubun}]));
}

/**
 * 確定/確定解除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateToConfirmed(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //コマンドボタンを非表示
    $("#commandKickExeTop030,#commandUpdateToConfirmed,#commandUpdateForCancelOfConfirmed").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateToConfirmed", url: URL_UPDATE_TO_CONFIRMED, //請求書データを確定/確定解除
        data: vData, //送信データ
        success: json => { // 正常系処理
            if (json.resultCode === CODE_UPDATE_NO_RECORD) {
                //明細Div・コマンドボタンを再表示
                $("#resultContainer").show();
                $("#commandKickExeTop030,#commandUpdateToConfirmed,#commandUpdateForCancelOfConfirmed").removeClass("display-none");
            } else {
                if (json.resultCode === CODE_SUCCESSFUL) {
                    //結果表示
                    /**
                     * @property {array} json.resultList
                     * @property {string} row.number
                     * @property {string} row.kubun
                     * @property {string} row.kigyo
                     * @property {string} row.tenpo
                     * @property {string} row.seikyuUnit
                     */
                    const $table = $("<table id='resultTable' class='detail-table'>");
                    //請求書出力単位が店舗単位のものが存在するか
                    const $existsTenpoSeikyu = json.resultList.filter((row) => row.seikyuUnit == "1").length;
                    if ($existsTenpoSeikyu) {
                        $table.append("<thead><tr><td>請求書番号</td><td>請求書区分</td><td>請求先企業名称</td><td>請求先店舗名称</td></tr></thead>");
                    } else {
                        $table.append("<thead><tr><td>請求書番号</td><td>請求書区分</td><td>請求先企業名称</td></tr></thead>");
                    }
                    const $tbody = $("<tbody>");
                    json.resultList.forEach((row) => {
                        const $tr = $("<tr>");
                        $tr.append($("<td class='seikyu-sho-number'>").text(row.number));
                        $tr.append($("<td class='seikyu-sho-kubun'>").text(row.kubun));
                        $tr.append($("<td class='kigyo-name'>").text(row.kigyo));
                        if (row.seikyuUnit == "1") {
                            $tr.append($("<td class='tenpo-name'>").text(row.tenpo));
                        } else if ($existsTenpoSeikyu) {
                            $tr.append($("<td class='tenpo-name'>"));
                        }
                        $tbody.append($tr);
                    });
                    $table.append($tbody);
                    $("#resultContainer").empty().append($table).show();
                } else {
                    //明細Divをクリア
                    $("#resultContainer").empty();
                }
            }
            asShowMainMessage(json.resultMessage);
        }, error: () => asShowMainMessage(getAspitMessage(CODE_DB_ERROR)), // Ajaxエラー時処理
        complete: () => aspit.closeLoadingWait() // 共通後処理
    });
}

//endregion

//region loadLayerSeikyuHeader用の関数（請求項目設定レイヤ）

/**
 * 明細部フォームのリンク押下時処理。
 *
 * @param {number} rowNumber 行番号
 */
function asOnClick_loadLayerSeikyuHeader(rowNumber) {
    aspit.log(rowNumber, "asOnClick_loadLayerSeikyuHeader");
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    const xMergeData = [{"name": "rowNumber", "value": rowNumber}];
    as_loadLayerSeikyuHeader(aspit.getFormData(meisaiForm, xMergeData));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerSeikyuHeader(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container", //レイヤレベル１
        name: "as_loadLayerSeikyuHeader", url: URL_LOAD_LAYER_SEIKYU_HEADER, //請求項目設定レイヤ表示
        data: vData, //送信データ
        success: () => {
            const resultCode = +$("#resultCode_loadLayerSeikyuHeader").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //請求項目設定レイヤを初期化して表示
                isModified_layerLevel1 = false;
                aspit.openLayer(xLayerLevel);
            } else {
                asShowMainMessage(getAspitMessage(resultCode));
            }
        }, error: () => asShowMainMessage(getAspitMessage(CODE_DB_ERROR)), //Ajaxエラー
        complete: () => aspit.closeLoadingWait() //処理待ち画像非表示化
    });
}

/**
 * 請求項目設定レイヤのメッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowLayerMessage_SeikyuHeader(vMessage) {
    $("#messageText_loadLayerSeikyuHeader").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerSeikyuHeader").removeClass("display-none");
}

/**
 * 請求項目設定レイヤのメッセージ表示ブロックを非表示にする。
 */
function asHideLayerMessage_SeikyuHeader() {
    $("#messageText_loadLayerSeikyuHeader").empty();
    $("#messageContainer_loadLayerSeikyuHeader").addClass("display-none");
}

//endregion

//region loadLayerSeikyuDetail用の関数（請求項目詳細レイヤ）

/**
 * 請求項目追加ボタンまたは、設定レイヤフォームのリンク押下時処理。
 *
 * @param {number} rowNumber 行番号
 */
function asOnClick_loadLayerSeikyuDetail(rowNumber) {
    asHideLayerMessage_SeikyuHeader();
    aspit.log(rowNumber, "asOnClick_loadLayerSeikyuDetail");

    //レイヤ表示
    const xMergeData = [{"name": "rowNumber", "value": rowNumber}];
    as_loadLayerSeikyuDetail(aspit.getFormData(layerForm_loadLayerSeikyuHeader, xMergeData));
}

/**
 * 請求項目詳細レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerSeikyuDetail(vData) {
    const xLayerLevel = 2;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel2Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container", //レイヤレベル２
        name: "as_loadLayerSeikyuDetail", url: URL_LOAD_LAYER_SEIKYU_DETAIL, //請求項目詳細レイヤ表示
        data: vData, //送信データ
        success: () => {
            const resultCode = +$("#resultCode_loadLayerSeikyuDetail").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //請求項目詳細レイヤを初期化して表示
                isModified_layerLevel2 = false;
                aspit.openLayer(xLayerLevel);
            } else {
                asShowLayerMessage_SeikyuHeader(getAspitMessage(resultCode));
            }
        }, error: () => asShowLayerMessage_SeikyuHeader(getAspitMessage(CODE_DB_ERROR)), //Ajaxエラー
        complete: () => aspit.closeLoadingWait() //処理待ち画像非表示化
    });
}

/**
 * 請求項目セレクトボックスの変更時処理
 *
 * @param {object} obj 請求項目セレクトボックス
 */
function asOnChange_seikyu_loadLayerSeikyuDetail(obj) {
    const $obj = $(obj).find("option:selected");
    if ($obj.val() > 0) {
        $("#seikyuItem_loadLayerSeikyuDetail").val($obj.data("item"));
        $("#seikyuKingaku_loadLayerSeikyuDetail").val(aspit.numberFormat($obj.data("kingaku")));
        $("#criteriaTable_loadLayerSeikyuDetail input.meisai-kubun").val([$obj.data("meisaiKubun")]);
        $("#criteriaTable_loadLayerSeikyuDetail input.tax-rate-kubun").val([$obj.data("taxRate")]).prop("disabled", true);
        $("#criteriaTable_loadLayerSeikyuDetail input.tax-rate-kubun:checked").prop("disabled", false);
    } else {
        $("#criteriaTable_loadLayerSeikyuDetail input.tax-rate-kubun").prop("disabled", false);
    }
}

//endregion

//region deleteSeikyuDetail用の関数（請求明細削除処理）

/**
 * 請求項目設定レイヤの削除ボタン押下時処理。
 *
 * @param {number} rowNumber 行番号
 */
function asOnClick_deleteSeikyuDetail(rowNumber) {
    asHideLayerMessage_SeikyuHeader();
    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    //削除実行
    const xMergeData = [{"name": "rowNumber", "value": rowNumber}];
    as_deleteSeikyuDetail(aspit.getFormData(layerForm_loadLayerSeikyuHeader, xMergeData));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteSeikyuDetail(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteSeikyuDetail", url: URL_DELETE_SEIKYU_DETAIL, //請求明細削除処理
        data: vData, //送信データ
        success: (json) => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {number} seikyuKingaku
             * @property {number} seikyuTax
             * @property {number} seikyuKingakuIncludeTax
             * @property {number} rowNumber
             */
            asShowLayerMessage_SeikyuHeader(json.resultMessage);
            if (json.resultCode === CODE_SUCCESSFUL) {
                //・請求項目設定レイヤの請求額・消費税額・税込請求額を更新
                $("#seikyuKingaku_loadLayerSeikyuHeader").text(aspit.numberFormat(json.seikyuKingaku));
                $("#seikyuTax_loadLayerSeikyuHeader").text(aspit.numberFormat(json.seikyuTax));
                $("#seikyuKingakuIncludeTax_loadLayerSeikyuHeader").text(aspit.numberFormat(json.seikyuKingakuIncludeTax));
                //・請求項目設定レイヤの明細部を編集
                $("#detailRow_" + json.rowNumber + "_loadLayerSeikyuHeader").remove();
                isModified_layerLevel1 = true;
            }
        }, error: () => asShowLayerMessage_SeikyuHeader(getAspitMessage(CODE_DB_ERROR)), // Ajaxエラー時処理
        complete: () => aspit.closeLoadingWait() //処理待ち画像非表示化
    });
}

//endregion

//region updateSeikyuDetail用の関数（請求明細更新処理）

/**
 * 請求項目詳細レイヤの設定ボタン押下時処理。
 */
function asOnClick_updateSeikyuDetail() {
    asHideLayerMessage_SeikyuHeader();
    //入力内容を検証する
    if (!afValidate_updateSeikyuDetail()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    //更新実行
    as_updateSeikyuDetail(aspit.getFormData(layerForm_loadLayerSeikyuDetail));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateSeikyuDetail() {
    //請求項目：必須チェック
    const $seikyuItem = $("#seikyuItem_loadLayerSeikyuDetail");
    if ($seikyuItem.length) {
        if (!aspit.validateNotEmpty($seikyuItem, "請求項目")) {
            return false;
        }
    }
    //請求金額：数値チェック
    const $seikyuKingaku = $("#seikyuKingaku_loadLayerSeikyuDetail");
    $seikyuKingaku.val(aspit.removeComma($seikyuKingaku.val()));
    if (!aspit.validateNotEmpty($seikyuKingaku, $seikyuKingaku.data("name"))) {
        return false;
    }
    if (!aspit.validateNumeric($seikyuKingaku, $seikyuKingaku.data("name"), 8, 0, 0)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * 請求明細更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateSeikyuDetail(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //レイヤ明細Div・メッセージを非表示
    $("#detailArea_loadLayerSeikyuDetail").empty().hide();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateSeikyuDetail", url: URL_UPDATE_SEIKYU_DETAIL,//請求明細更新処理
        data: vData, //送信データ
        success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {number} seikyuKingaku
             * @property {number} seikyuTax
             * @property {number} seikyuKingakuIncludeTax
             * @property {number} rowNumber
             * @property {string} item
             * @property {number} kingaku
             * @property {string} targetDate
             * @property {string} tenpoName
             * @property {string} meisaiKubunName
             * @property {string} taxRateKubunName
             */
            asShowLayerMessage_SeikyuHeader(json.resultMessage);
            if (json.resultCode === CODE_SUCCESSFUL) {
                //・請求項目設定レイヤの請求額・消費税額・税込請求額を更新
                $("#seikyuKingaku_loadLayerSeikyuHeader").text(aspit.numberFormat(json.seikyuKingaku));
                $("#seikyuTax_loadLayerSeikyuHeader").text(aspit.numberFormat(json.seikyuTax));
                $("#seikyuKingakuIncludeTax_loadLayerSeikyuHeader").text(aspit.numberFormat(json.seikyuKingakuIncludeTax));
                //・請求項目設定レイヤの明細部を編集
                let $tr = $("#detailRow_" + json.rowNumber + "_loadLayerSeikyuHeader");
                if ($tr.length) {
                    //請求金額・日付・店舗名称・明細区分名称を更新
                    $tr.find("td.seikyu-kingaku > span.link-text").text(aspit.numberFormat(json.kingaku));
                    $tr.find("td.target-date").text(json.targetDate);
                    //請求書出力単位が企業単位の場合のみ
                    if ($("#seikyuUnit").val() == 0) {
                        $tr.find("td.tenpo-name").text(json.tenpoName);
                    }
                    $tr.find("td.meisai-kubun").text(json.meisaiKubunName);
                } else {
                    //行追加
                    $tr = $("<tr id='detailRow_" + json.rowNumber + "_loadLayerSeikyuHeader'>");
                    //請求項目
                    $tr.append($("<td class='seikyu-item'>").append($("<span class='link-text' data-row-number='" + json.rowNumber + "'>").text(json.item)));
                    //請求金額
                    $tr.append($("<td class='seikyu-kingaku'>").append($("<span class='link-text' data-row-number='" + json.rowNumber + "'>").text(aspit.numberFormat(json.kingaku))));
                    //日付
                    $tr.append($("<td class='target-date'>").text(json.targetDate));
                    //請求書出力単位が企業単位の場合のみ
                    if ($("#seikyuUnit").val() == 0) {
                        $tr.append($("<td class='tenpo-name'>").text(json.tenpoName));
                    }
                    //明細区分名称
                    $tr.append($("<td class='meisai-kubun'>").text(json.meisaiKubunName));
                    //税率区分名称
                    $tr.append($("<td class='tax-rate-kubun'>").text(json.taxRateKubunName));
                    //削除ボタン
                    $tr.append($("<td class='button'>").append($("<div class='text-button normal-button delete-button' data-row-number='" + json.rowNumber + "'>").text("削除")));
                    $("#detailTable_loadLayerSeikyuHeader > tbody").append($tr);
                }
                isModified_layerLevel1 = true;
            }
        }, error: () => asShowLayerMessage_SeikyuHeader(getAspitMessage(CODE_DB_ERROR)), //Ajaxエラー
        complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            //レイヤを閉じる
            aspit.scrollTop();
            isModified_layerLevel2 = false;
            aspit.closeLayer(2);
        }
    });
}

//endregion

//region updateSeikyuHeader用の関数（請求書更新処理）

/**
 * 請求項目設定レイヤの更新ボタン押下時処理。
 */
function asOnClick_updateSeikyuHeader() {
    asHideLayerMessage_SeikyuHeader();
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_layerLevel1 = false;

    //更新実行
    as_updateSeikyuHeader(aspit.getFormData(layerForm_loadLayerSeikyuHeader));
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateSeikyuHeader(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //コマンドボタンを非表示
    $("#commandKickExeTop030,#commandUpdateToConfirmed,#commandUpdateForCancelOfConfirmed").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //レイヤを閉じる
    aspit.scrollTop();
    isModified_layerLevel1 = false;
    aspit.closeLayer(1);
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateSeikyuHeader", url: URL_UPDATE_SEIKYU_HEADER, //請求書更新処理
        data: vData, //送信データ
        success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
        }, error: () => asShowMainMessage(getAspitMessage(CODE_DB_ERROR)), // Ajaxエラー時処理
        complete: () => aspit.closeLoadingWait() //処理待ち画像非表示化
    });
}

//endregion
