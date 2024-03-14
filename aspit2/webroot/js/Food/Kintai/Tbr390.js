/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_KICK_EXE_CREATE_WORK: false */
/*global URL_WAIT_CREATE_WORK: false */
/*global URL_KICK_EXE_PREVIEW: false */
/*global URL_WAIT_PREVIEW: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_LAYER_PAID_HOLIDAY_HISTORY: false */
/*global URL_LOAD_HISTORY_LAYER: false */
/*global SYSTEM_NENDO: false */
/*global SORT_ORDER_BUSHO_EMPLOYEE: false */

/**
 * 「有休管理表」画面用JavaScriptファイル
 *
 * @version  Rev 23.8.18  V2A9-276 有休管理新機能の追加（s-1106） 新規作成 by 吉村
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
//セレクトボックス用のDeferredインタフェース
let dfd_kigyo;
let dfd_tenpo;
let dfd_busho;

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
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", (event) => {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (event.currentTarget.id) {
            case "commandPreview":
                //プレビュー（コマンドリスト）
                asOnClick_preview();
                break;
            case "commandLoadHistoryLayer":
                //履歴レイヤ（コマンドリスト）
                asOnClick_loadHistoryLayer();
                break;
            case "commandConfigurePdf":
                //帳票設定（コマンドリスト）
                aspit.openConfigurePdfLayer();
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
                asOnClick_search();
                break;
            case "previewAll_loadMeisai":
                //全データ出力 or データ出力（明細部）
                asOnClick_previewXxxMeisai("all");
                break;
            case "previewPage_loadMeisai":
                //選択データ出力（明細部）
                asOnClick_previewXxxMeisai("page");
                break;
            case "loadMeisai_first":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai("first");
                break;
            case "loadMeisai_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai("prev");
                break;
            case "loadMeisai_next":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai("next");
                break;
            case "loadMeisai_last":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai("last");
                break;
            case "loadMeisai_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.delete").prop("checked", true);
                break;
            case "loadMeisai_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.delete").prop("checked", false);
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
    const $kigyo = $("#kigyo");
    const $tenpo = $("#tenpo");
    //企業セレクト用
    const kigyoCriteriaFactory = () => {
        return {};
    };
    if ($kigyo.length) {
        dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての企業"
        }]);
    } else {
        dfd_kigyo = aspit.createDummyDeferred();
    }
    //店舗セレクト用
    const tenpoCriteriaFactory = () => {
        const kigyoCode = ($kigyo.length) ? +$kigyo.val() : 0;
        return {"kigyoCode": kigyoCode};
    };
    if ($tenpo.length) {
        dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての店舗"
        }]);
    } else {
        dfd_tenpo = aspit.createDummyDeferred();
    }
    //部署セレクト用
    const bushoCriteriaFactory = () => {
        const kigyoCode = ($kigyo.length) ? +$kigyo.val() : 0;
        const tenpoKey = $tenpo.val();
        return {"kigyoCode": kigyoCode, "tenpoPkey": ((tenpoKey) ? tenpoKey.join(",") : "")};
    };
    dfd_busho = aspit.createSelectboxDeferred("busho", "#busho", "pkey", "name", bushoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての部署"
    }]);
    /*--------------------
     * 検索レイヤ表示用
     */
    //店舗検索レイヤ表示
    if ($tenpo.length) {
        aspit.apiSearch["tenpo"] = new AspitSearchTenpo();
        $(document).on("click", "#tenpoSearchContainer", () => {
            aspit.openSearchLayer(1, "tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory);
        });
    }
    //従業員検索レイヤ表示
    const employeeCriteriaFactory = () => {
        const kigyoCode = ($kigyo.length) ? +$kigyo.val() : 0;
        if (($kigyo.length) && kigyoCode === 0) {
            //企業CDは必須選択
            alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "企業"));
            return false;
        }
        return {"kigyoCode": kigyoCode};
    };
    aspit.addTextSearchLayer("employee", "#employeeSearchContainer", 1, "#employeeCode", "#displayEmployeeName", employeeCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //年度セレクト変更時、有休取得状況チェックボックスの活性状態変更
    $(document).on("change", "#nendo", (event) => {
        $("#filterUnused").prop("disabled", +$(event.currentTarget).val() !== SYSTEM_NENDO);
    });
    if ($kigyo.length) {
        //企業セレクト変更時、店舗セレクトと部署セレクトを更新
        $kigyo.change(() => {
            aspit.openLoadingWait();
            $("#kigyoName").val($kigyo.find("option:selected").text());
            $("#displayEmployeeName").empty();
            dfd_tenpo()
                .then(dfd_busho)
                .fail(() => {
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                })
                .always(aspit.closeLoadingWait);
        });
    }
    if ($tenpo.length) {
        //店舗セレクトの変更イベント
        $(document).on("change", "#tenpo", dfd_busho);
    }
    //表示順セレクト変更時、出力単位チェックボックスの活性状態変更
    $(document).on("change", "#sortOrder", (event) => {
        $("#outputBusho").prop("disabled", +$(event.currentTarget).val() !== SORT_ORDER_BUSHO_EMPLOYEE);
    });

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：部署名セレクトの変更イベント
    $(document).on("change", "#bushoCode_loadMeisai", (event) => {
        const bushoCode = $(event.currentTarget).val();
        if (bushoCode > 0) {
            $("#detailTable_loadMeisai > tbody > tr").addClass("display-none").filter(`.busho-${bushoCode}`).removeClass("display-none");
        } else {
            $("#detailTable_loadMeisai > tbody > tr").removeClass("display-none");
        }
    });
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#pageCode_loadMeisai", () => {
        asStartPagination_loadMeisai("page");
    });
    //明細部：明細部のリンクテキストの押下時イベント
    $(document).on("click", "#detailTable_loadMeisai .link-text", (event) => {
        asOnClick_linkText(event.currentTarget);
    });

    /*--------------------
     * 出力履歴レイヤイベント割り当て
     */
    $(document).on("click", "#previewTable_loadHistoryLayer .show-detail", (event) => {
        asOnClick_loadHistoryLayer_detailLink(event.currentTarget);
    });
    $(document).on("click", "#detailArea_loadHistoryLayer .preview-file", (event) => {
        previewFile(event.currentTarget);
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
        //従業員名のクリア
        $("#displayEmployeeName").empty();
    }
    //表示制御
    asToggleSearchBlock(true);
    $("#sortOrder").change();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandPreview,#commandLoadHistoryLayer,#commandConfigurePdf").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    dfd_kigyo()
        .then(dfd_tenpo)
        .then(dfd_busho)
        .then(() => {
            $("#kigyoName").val($("#kigyo").find("option:selected").text());
        })
        .fail(() => {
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
    if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "有休管理表"))) {
        return false;
    }
    //OK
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
function asOnClick_search() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_search()) {
        return;
    }

    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    //セレクトボックスの選択値のテキストを取得しhidden値のセット
    $("#tenpoFirstSelected").val($("#tenpo").find("option:selected:first").text());
    $("#bushoFirstSelected").val($("#busho").find("option:selected:first").text());

    //検索実行
    as_kickExeCreateWork(aspit.getFormData(searchForm));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_search() {
    //店舗名：必須選択チェック（※"selected"０個をNGとする）
    const $tenpo = $("#tenpo");
    if ($tenpo.length) {
        if (!aspit.validateSelected($tenpo, "店舗名", [])) {
            return false;
        }
    }
    //部署名：必須選択チェック（※"selected"０個をNGとする）
    const $busho = $("#busho");
    if ($busho.length) {
        if (!aspit.validateSelected($busho, "部署名", [])) {
            return false;
        }
    }
    //従業員：コードチェック
    const $employeeCode = $("#employeeCode");
    if (!aspit.validateNumericCode1($employeeCode, "従業員", 8)) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * ワーク生成用Exe起動処理。
 *
 * @param {[{name:string, value:*}]} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_kickExeCreateWork(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //メッセージを非表示
    asHideMainMessage();
    aspit.ajaxJSON({
        name: "as_kickExeCreateWork",
        url: URL_KICK_EXE_CREATE_WORK,
        data: vData,
        success: (json) => {
            //正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //待ち合わせ（初回は2秒）
                window.setTimeout(() => as_waitCreateWork(json, vData), 2000);
            } else {
                //エラー
                asShowMainMessage(json.resultMessage);
                // 処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        },
        error: () => {
            //Ajaxエラー時処理
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * @typedef {Object} jsonOfWaiting
 * @property {string} batchId
 * @property {string} createDateTime
 */
/**
 * waitCreateWorkの処理。
 *
 * @param {jsonOfWaiting}            jsonOfWaiting 待ち合わせ用情報
 * @param {[{name:string, value:*}]} vData         送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_waitCreateWork(jsonOfWaiting, vData) {
    //待ち合わせ
    const xData = aspit.getFormData(null, [{"name": "batchId", "value": jsonOfWaiting.batchId}]);
    aspit.ajaxJSON({
        name: "as_waitCreateWork",
        url: URL_WAIT_CREATE_WORK,
        data: xData,
        success: (json) => {
            //正常系処理
            if (json.status < 100 || json.resultCode === CODE_PROCESSING) {
                //毎秒更新チェック
                window.setTimeout(() => as_waitCreateWork(jsonOfWaiting, vData), 1000);
            } else if (json.status === 100) {
                //成功
                vData.push({"name": "createDateTime", "value": jsonOfWaiting.createDateTime});
                as_loadMeisai(vData);
            } else {
                //エラー
                asShowMainMessage(json.resultMessage);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        },
        error: () => {
            //Ajaxエラー時処理
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * loadMeisai用のページネーション開始処理。
 *
 * ※データ件数ではなく店舗単位ページネーション
 *
 * @param {string} vPaginatorName ページネーションのname
 */
function asStartPagination_loadMeisai(vPaginatorName) {
    const $page = $("#pageCode_loadMeisai");
    let xMergeData = [];
    switch (vPaginatorName) {
        case "first":
            xMergeData.push({"name": "pageCode", "value": $page.find("option:first-child").val()});
            break;
        case "prev":
            xMergeData.push({"name": "pageCode", "value": $page.find("option:selected").prev().val()});
            break;
        case "next":
            xMergeData.push({"name": "pageCode", "value": $page.find("option:selected").next().val()});
            break;
        case "last":
            xMergeData.push({"name": "pageCode", "value": $page.find("option:last-child").val()});
            break;
        case "page":
            xMergeData.push({"name": "pageCode", "value": $page.val()});
            break;
    }
    //検索実行
    as_loadMeisai(aspit.getFormData(meisaiForm, xMergeData));
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer",
        name: "as_loadMeisai",
        url: URL_LOAD_MEISAI,
        data: vData,
        success: () => {
            switch ($("#resultCode_loadMeisai").val() - 0) {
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
        },
        error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        },
        complete: () => {
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 明細部のリンクテキスト押下時処理。
 *
 * @param {object} vObj 押下オブジェクト
 */
function asOnClick_linkText(vObj) {
    //有休履歴一覧をポップアップ表示する
    const xLayerLevel = 2;
    const $obj = $(vObj);
    const xData = aspit.getFormData(null, [
        {"name": "kigyoCode", "value": $obj.data("kigyoCode")},
        {"name": "shainCode", "value": $obj.data("shainCode")},
        {"name": "nendo", "value": $obj.data("nendo")}
    ]);
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel2Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container",
        name: "asOnClick_linkText",
        url: URL_LOAD_LAYER_PAID_HOLIDAY_HISTORY,
        data: xData,
        success: () => {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
        },
        error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        },
        complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region preview用の関数（プレビュー）

/**
 * previewボタン押下時処理。
 */
function asOnClick_preview() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_search()) {
        return;
    }

    //セレクトボックスの選択値のテキストを取得しhidden値のセット
    $("#tenpoFirstSelected").val($("#tenpo").find("option:selected:first").text());
    $("#bushoFirstSelected").val($("#busho").find("option:selected:first").text());

    //帳票作成実行
    as_kickExePreview(aspit.getFormData(searchForm));
}

/**
 * 明細部の「全データ出力」「選択データ出力」「データ出力」ボタン押下時処理。
 *
 * @param {string} vTarget 処理識別用（"all" or "page"）
 */
function asOnClick_previewXxxMeisai(vTarget) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    let xMergeData = [];
    switch (vTarget) {
        case "all":
            xMergeData.push({"name": "selectedPageCode", "value": "0"});
            xMergeData.push({"name": "selectedTenpoName", "value": ""});
            xMergeData.push({"name": "selectedBushoCode", "value": "0"});
            xMergeData.push({"name": "selectedBushoName", "value": ""});
            break;
        case "page":
            const $pageCodeLoadMeisai = $("#pageCode_loadMeisai");
            const $bushoCodeLoadMeisai = $("#bushoCode_loadMeisai");
            const pageCode = $pageCodeLoadMeisai.val();
            const bushoCode = $bushoCodeLoadMeisai.val();
            const tenpoName = $pageCodeLoadMeisai.find("option:selected").text();
            const bushoName = $bushoCodeLoadMeisai.find("option:selected").text();
            xMergeData.push({"name": "selectedPageCode", "value": pageCode ? pageCode : "0"});
            xMergeData.push({"name": "selectedTenpoName", "value": pageCode ? tenpoName : ""});
            xMergeData.push({"name": "selectedBushoCode", "value": bushoCode ? bushoCode : "0"});
            xMergeData.push({"name": "selectedBushoName", "value": bushoCode ? bushoName : ""});
            break;
    }

    //帳票作成実行
    as_kickExePreview(aspit.getFormData(meisaiForm, xMergeData));
}

/**
 * preview用Exe起動処理。
 *
 * @param {[{name:string, value:*}]} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_kickExePreview(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //メッセージを非表示
    asHideMainMessage();
    aspit.ajaxJSON({
        name: "as_kickExePreview",
        url: URL_KICK_EXE_PREVIEW,
        data: vData,
        success: (json) => {
            //正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //履歴レイヤを表示
                as_loadHistoryLayer(aspit.getFormData(), true);
                //待ち合わせ（初回は2秒）
                window.setTimeout(() => as_waitPreview(json), 2000);
            } else {
                //エラー
                asShowMainMessage(json.resultMessage);
                // 処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        },
        error: () => {
            //Ajaxエラー時処理
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });

}

/**
 * @typedef {Object} jsonOfPreviewWaiting
 * @property {string} shoriId
 * @property {string} batchId
 * @property {string} createDateTime
 */
/**
 * waitPreviewの処理。
 *
 * @param {jsonOfPreviewWaiting} jsonOfWaiting 待ち合わせ用情報
 */
function as_waitPreview(jsonOfWaiting) {
    //待ち合わせ
    const xData = aspit.getFormData(null, [
        {"name": "shoriId", "value": jsonOfWaiting.shoriId},
        {"name": "batchId", "value": jsonOfWaiting.batchId}
    ]);
    aspit.ajaxJSON({
        name: "as_waitPreview",
        url: URL_WAIT_PREVIEW,
        data: xData,
        success: (json) => {
            //正常系処理
            if ($("#layerLevel1Container").css("display") === "block") {
                if (json.status < 100) {
                    //毎秒更新チェック
                    window.setTimeout(() => as_waitPreview(jsonOfWaiting), 1000);
                } else {
                    //履歴レイヤを再表示
                    as_loadHistoryLayer(aspit.getFormData(), false);
                }
            }
        },
        error: () => {
            //Ajaxエラー時処理
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadHistoryLayer用の関数（出力履歴レイヤ）

/**
 * loadHistoryLayerボタン押下時処理。
 */
function asOnClick_loadHistoryLayer() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_loadHistoryLayer(aspit.getFormData());
}

/**
 * 履歴レイヤ表示処理。
 *
 * @param {[{name:string, value:*}]} vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {bool}                     isProcessing 処理中フラグ
 */
function as_loadHistoryLayer(vData, isProcessing) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container",
        name: "as_loadHistoryLayer",
        url: URL_LOAD_HISTORY_LAYER,
        data: vData,
        success: () => {
            const resultCode = $("#resultCode_loadHistoryLayer").val() - 0;
            initialize_loadHistoryLayer(resultCode, isProcessing);
        },
        error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        },
        complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}


/**
 * 履歴レイヤの初期化処理。
 *
 * @param {numeric} resultCode   結果コード
 * @param {bool}    isProcessing 処理中フラグ
 */
function initialize_loadHistoryLayer(resultCode, isProcessing) {
    const xLayerLevel = 1;
    switch (resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
            const xExistsProcessing = $("#existsProcessing_loadHistoryLayer").val();

            //レイヤを初期化して表示
            const $progressMessage = $("#progressMessage_loadHistoryLayer");
            if (isProcessing) {
                $progressMessage.html(aspit.lfToBr("この画面を閉じても処理は継続されます。\n" +
                    "条件によっては処理に時間がかかりますので、「閉じる」を押してしばらくしてから履歴画面から状況をご確認ください。"));
                $progressMessage.removeClass("display-none");
            } else {
                $progressMessage.empty().addClass("display-none");
            }
            aspit.openLayer(xLayerLevel);

            // 処理中データが存在する場合１分毎に再表示
            if (xExistsProcessing) {
                const openTimestamp = $("#openTimestamp_loadHistoryLayer").val();
                setTimeout((vTimeStamp => () => {
                    // 出力履歴レイヤを表示し続けているとき（TimeStampが履歴レイヤ初期化時から更新されていない時）
                    if ($("#layerLevel1Container").css("display") === "block" && vTimeStamp === $("#openTimestamp_loadHistoryLayer").val()) {
                        const progress = !$("#progressMessage_loadHistoryLayer").hasClass("display-none");
                        as_loadHistoryLayer(aspit.getFormData(null, null, null), progress);
                    }
                })(openTimestamp), 60000);
            }
            break;
        default:
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
    }
}

/**
 * 履歴レイヤの詳細表示切り替え処理。
 *
 * @param {object} obj 押下された"検索設定参照"の<span>オブジェクト
 */
function asOnClick_loadHistoryLayer_detailLink(obj) {
    const $targetRow = $(obj).parents("tr").next();
    if ($targetRow.hasClass("display-none")) {
        $targetRow.removeClass("display-none");
    } else {
        $targetRow.addClass("display-none");
    }
}

//endregion

//region previewFile用の関数（指定ファイルのプレビュー）
/**
 * previewFileの処理。
 *
 * 帳票のダウンロード or ポップアップ表示処理。
 *
 * @param {object} vObj クリックされた対象のdivオブジェクト
 */
function previewFile(vObj) {
    const xShoriId = $(vObj).data("shoriId");
    aspit.showPdfByPreviewLog(xShoriId, "有休管理表");
}

//endregion
