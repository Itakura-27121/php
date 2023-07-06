/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_KICK_EXE_TOP_030: false */
/*global URL_WAIT_TOP_030: false */
/*global URL_LOAD_LAYER_SEIKYU_HEADER: false */
/*global URL_LOAD_LAYER_SEIKYU_DETAIL: false */
/*global URL_DELETE_SEIKYU_DETAIL: false */
/*global URL_UPDATE_SEIKYU_DETAIL: false */
/*global URL_UPDATE_SEIKYU_HEADER: false */
/*global URL_UPDATE_TO_CONFIRMED: false */
/*global URL_UPDATE_FOR_CANCEL_OF_CONFIRMED: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */

/**
 * 「FC請求処理」画面用JavaScriptファイル
 *
 * @version  Rev 23.6.26  V2A9-72 FC請求の適格請求書対応（s-1017） 新規作成 by 吉村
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
        //TODO: エラー画面で必要な処理がある場合ここに実装が必要です。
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
                asOnClick_updateToConfirmed();
                break;
            case "commandUpdateForCancelOfConfirmed":
                //確定解除（コマンドリスト）
                asOnClick_updateForCancelOfConfirmed();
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
            case "actionInsert_loadLayerSeikyuDetail":
                //設定（請求項目詳細レイヤ）
                asOnClick_updateSeikyuDetail();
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
    aspit.setStandardMinYear(MIN_YEAR);
    aspit.setStandardMaxYear(MAX_YEAR);
    /* TODO: カレンダーから年月日を取得する例
    targetDate = aspit.getDateObj("targetDate", "年月日", "");
    */
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    const kigyoCriteriaFactory = () => {
        return {"excludeSelf": 1, "includeOwner": 1};
    };
    dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, "0", false, [{
        value: "0", text: "全ての企業"
    }]);
    /*--------------------
     * 検索レイヤ表示用
     */
    //企業検索レイヤ
    aspit.addSearchLayer("kigyo", "#idKigyoSearch", 1, "#kigyo", "code", "name", kigyoCriteriaFactory);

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

    //明細部フォーム：リンク押下
    $(document).on("click", "#detailTable_loadMeisai span.link-text", (event) => {
        asOnClick_loadLayerSeikyuHeader($(event.target).data("row-number"));
    });

    //請求項目設定レイヤ：リンク押下
    $(document).on("click", "#detailTable_loadLayerSeikyuHeader span.link-text", (event) => {
        asOnClick_loadLayerSeikyuDetail($(event.target).data("row-number"));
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
    asChangeProtoCodeMethod();

    //セレクトボックス初期化処理
    dfd_kigyo()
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
 * コード・指定方法の変更時処理。
 */
function asChangeProtoCodeMethod() {
    const $protoCodeRangeArea = $("#protoCodeRangeArea");
    const $protoCodeListArea = $("#protoCodeListArea");
    switch ($(searchForm.protoCodeMethod).filter(":checked").val()) {
        case "1":
        case "3":
            //値指定 or 前方一致
            $(searchForm.protoCodeFrom).prop("disabled", false);
            $(searchForm.protoCodeTo).prop("disabled", true);
            $(searchForm.protoCodeList).prop("disabled", true);
            $protoCodeListArea.hide();
            $protoCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.protoCodeFrom).prop("disabled", true);
            $(searchForm.protoCodeTo).prop("disabled", true);
            $(searchForm.protoCodeList).prop("disabled", false);
            $protoCodeRangeArea.hide();
            $protoCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.protoCodeFrom).prop("disabled", false);
            $(searchForm.protoCodeTo).prop("disabled", false);
            $(searchForm.protoCodeList).prop("disabled", true);
            $protoCodeListArea.hide();
            $protoCodeRangeArea.show();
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

//region loadMeisai用の関数（明細画面）

//同時実行抑止のための、明細追加可否フラグ
let appendable_loadMeisai = false;

/**
 * loadMeisaiボタン押下時処理。
 */
function asOnClick_loadMeisai() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_loadMeisai() の実行順は設計に合わせて変更してもよい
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
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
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
            xMergeData = [{"name": "allToggle", "value": "on"}];
            xPaginatorName = "page";
            break;
        case "allToggleOff":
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
    $("#commandUpdateSeikyuDetail").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //スマートフォン用の明細追加可否フラグを初期化
    appendable_loadMeisai = false;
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
            //スマートフォン用の明細追加可否フラグを立てる
            appendable_loadMeisai = true;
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
 * kickExeTop030ボタン押下時処理。
 */
function asOnClick_kickExeTop030() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm("請求処理を実行してよろしいですか？")) {
        return;
    }

    //Exe起動処理要求
    as_kickExeTop030(aspit.getFormData(meisaiForm));
}

/**
 * 登録実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_kickExeTop030(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_kickExeTop030", url: URL_KICK_EXE_TOP_030, //請求処理バッチ起動
        data: vData, success: json => { // 正常系処理
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    // 待ち合わせ（初回は10秒）
                    setTimeout(() => {
                        as_wait_kickExeTop030(json);
                    }, 10000);
                    break;
                case CODE_UPDATE_NO_RECORD:
                    asShowMainMessage("請求処理対象が選択されていません。");
                    break;
                default:
                    asShowMainMessage(getAspitMessage(json.resultCode));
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
 * waitTop030の処理。
 *
 * ※帳票待ち合わせのサンプル。
 * ※このサンプルはpreviewTop030が定義されていない場合、呼び出されません。
 *
 * @param {Object} json
 */
function as_wait_kickExeTop030(json) {
    if (json.resultCode === CODE_SUCCESSFUL) {
        //待ち合わせ
        const xMergeData = [{"name": "batchId", "value": json.batchId}, {"name": "createDateTime", "value": json.createDateTime}];
        const xData = aspit.getFormData(null, xMergeData, null);
        aspit.ajaxJSON({
            name: "as_wait_kickExeTop030", url: URL_WAIT_TOP_030, data: xData, success: json => { // 正常系処理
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
                         */
                        const $table = $("<table id='resultTable' class='detail-table'>");
                        $table.append("<thead><tr><td>請求書番号</td><td>請求書区分</td><td>請求先企業名称</td></tr></thead>");
                        const $tbody = $("<tbody>");
                        json.resultList.forEach((row) => {
                            const $tr = $("<tr>");
                            const $number = $("<td class='seikyu-sho-number'>");
                            $number.text(row.number);
                            const $kubun = $("<td class='seikyu-sho-kubun'>");
                            $kubun.text(row.kubun);
                            const $kigyo = $("<td class='kigyo-name'>");
                            $kigyo.text(row.kigyo);
                            $tr.append($number).append($kubun).append($kigyo);
                            $tbody.append($tr);
                        });
                        $table.append($tbody);
                        $("#resultContainer").append($table).show();
                        break;
                    case CODE_PROCESSING:
                        //待ち合わせ続行
                        window.setTimeout(() => {
                            as_wait_kickExeTop030(json);
                        }, 5000);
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
    } else {
        //エラー
        asShowMainMessage(json.resultMessage);
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    }
}

//endregion

//region loadLayerSeikyuHeader用の関数（請求項目設定レイヤ）

/**
 * loadLayerSeikyuHeaderボタン押下時処理。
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
    as_loadLayerSeikyuHeader(aspit.getFormData(null, xMergeData));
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
        data: vData, success: () => aspit.openLayer(xLayerLevel), //レイヤを初期化して表示
        error: () => asShowMainMessage(getAspitMessage(CODE_DB_ERROR)), //Ajaxエラー
        complete: () => aspit.closeLoadingWait() //処理待ち画像非表示化
    });
}

//endregion

//region loadLayerSeikyuDetail用の関数（請求項目詳細レイヤ）

/**
 * loadLayerSeikyuDetailボタン押下時処理。
 *
 * @param {number} rowNumber 行番号
 */
function asOnClick_loadLayerSeikyuDetail(rowNumber) {
    aspit.log(rowNumber, "asOnClick_loadLayerSeikyuDetail");
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    const xMergeData = [{"name": "rowNumber", "value": rowNumber}];
    as_loadLayerSeikyuDetail(aspit.getFormData(null, xMergeData));
}

/**
 * レイヤ表示処理。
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
        data: vData, success: () => aspit.openLayer(xLayerLevel), //レイヤを初期化して表示
        error: () => asShowMainMessage(getAspitMessage(CODE_DB_ERROR)), //Ajaxエラー
        complete: () => aspit.closeLoadingWait() //処理待ち画像非表示化
    });
}

//endregion

//region deleteSeikyuDetail用の関数（請求明細削除処理）

/**
 * deleteSeikyuDetailボタン押下時処理。
 */
function asOnClick_deleteSeikyuDetail() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_deleteSeikyuDetail() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 入力内容を検証する
    //if (!afValidate_deleteSeikyuDetail()) {
    //    return;
    //}
    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    isModified_meisaiForm = false;

    //削除実行
    //TODO: ここで指定するフォームは削除対象データを含むフォームの為、本来は「meisaiForm」等
    as_deleteSeikyuDetail(aspit.getFormData(searchForm, null, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteSeikyuDetail(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteSeikyuDetail", url: URL_DELETE_SEIKYU_DETAIL, data: vData, success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
        }, error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region updateSeikyuDetail用の関数（請求明細更新処理）

/**
 * updateSeikyuDetailボタン押下時処理。
 */
function asOnClick_updateSeikyuDetail() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_updateSeikyuDetail() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateSeikyuDetail()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    as_updateSeikyuDetail(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateSeikyuDetail() {
    //TODO: 実装する
    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateSeikyuDetail(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateSeikyuDetail").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateSeikyuDetail", url: URL_UPDATE_SEIKYU_DETAIL, data: vData, success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
        }, error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: () => { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region updateSeikyuHeader用の関数（請求書更新処理）

/**
 * updateSeikyuHeaderボタン押下時処理。
 */
function asOnClick_updateSeikyuHeader() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_updateSeikyuHeader() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateSeikyuHeader()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    as_updateSeikyuHeader(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateSeikyuHeader() {
    //TODO: 実装する
    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateSeikyuHeader(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateSeikyuDetail").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateSeikyuHeader", url: URL_UPDATE_SEIKYU_HEADER, data: vData, success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
        }, error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: () => { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region updateToConfirmed用の関数（請求書データを確定）

/**
 * updateToConfirmedボタン押下時処理。
 */
function asOnClick_updateToConfirmed() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_updateToConfirmed() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateToConfirmed()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    as_updateToConfirmed(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateToConfirmed() {
    //TODO: 実装する
    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateToConfirmed(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateSeikyuDetail").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateToConfirmed", url: URL_UPDATE_TO_CONFIRMED, data: vData, success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
        }, error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: () => { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region updateForCancelOfConfirmed用の関数（請求書データを確定解除）

/**
 * updateForCancelOfConfirmedボタン押下時処理。
 */
function asOnClick_updateForCancelOfConfirmed() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_updateForCancelOfConfirmed() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateForCancelOfConfirmed()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    as_updateForCancelOfConfirmed(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateForCancelOfConfirmed() {
    //TODO: 実装する
    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateForCancelOfConfirmed(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateSeikyuDetail").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateForCancelOfConfirmed", url: URL_UPDATE_FOR_CANCEL_OF_CONFIRMED, data: vData, success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
        }, error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: () => { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
