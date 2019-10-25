/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global searchShiiresaki_criteriaForm: false */
/*global searchShiiresaki_meisaiForm: false */
/*global URL_PREVIEW: false */
/*global URL_WAIT_PREVIEW: false */
/*global URL_LOAD_HISTORY_LAYER: false */
/*global URL_LOAD_LAYER_SEARCH_SHIIRESAKI: false */
/*global URL_LOAD_SEARCH_SHIIRESAKI_MEISAI: false */

/**
 * 「請求書・支払通知書発行」画面用JavaScriptファイル
 *
 * @version Rev 19.6.3   No19_006  No.19_006  請求書・支払通知書発行機能_東洋観光要望(s-868) 新規作成 by 村井
 * @version Rev 19.9.20  No19_006  請求書・支払通知書発行機能_東洋観光要望(s-868) by 川村
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @typedef {Object} searchShiiresaki_criteriaForm
 * @typedef {Object} searchShiiresaki_meisaiForm
 */

//DateObj
//セレクトボックス用のDeferredインタフェース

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

        /*--------------------
         * ローカル変数初期化
         */
        switch (this.id) {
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
            case "actionClearCriteria_loadLayerSearchShiire":
                //入力リセット（仕入先検索レイヤー）
                searchShiiresaki_criteriaForm.reset();
                break;
            case "actionSearch_loadLayerSearchShiire":
                //検索（仕入先検索レイヤー）
                asOnClick_loadSearchShiiresakiMeisai();
                break;
            case "searchShiiresaki_meisai_first":
                //ページネーション処理（仕入先検索レイヤー）
                asStartPagination_loadSearchShiiresakiMeisai(this, "first");
                break;
            case "searchShiiresaki_meisai_prev":
                //ページネーション処理（仕入先検索レイヤー）
                asStartPagination_loadSearchShiiresakiMeisai(this, "prev");
                break;
            case "searchShiiresaki_meisai_next":
                //ページネーション処理（仕入先検索レイヤー）
                asStartPagination_loadSearchShiiresakiMeisai(this, "next");
                break;
            case "searchShiiresaki_meisai_last":
                //ページネーション処理（仕入先検索レイヤー）
                asStartPagination_loadSearchShiiresakiMeisai(this, "last");
                break;
        }

        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * DateObj取得
     */
    /*--------------------
     * 検索レイヤ表示用
     */
    //検索レイヤーの表示
    $(document).on("click", "#idShiiresakiSearch_seikyuMoto", function () {
        asOnClick_loadLayerSearchShiiresaki("0");
    });
    $(document).on("click", "#idShiiresakiSearch_paymentSaki", function () {
        asOnClick_loadLayerSearchShiiresaki("1");
    });
    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=reportType]", function () {
        asSwitchSelectBox($("input[name=reportType]:checked").val());
    });
    /*--------------------
     * 出力履歴レイヤーイベント割り当て
     */
    $(document).on("click", "#detailTable_loadHistoryLayer .show-detail", function () {
        asOnClick_loadHistoryLayer_detailLink(this);
    });
    $(document).on("click", "#detailTable_loadHistoryLayer .preview-file", function () {
        var shoriId = $(this).parent().find(".shoriId").val();
        aspit.showPdfByPreviewLog(shoriId, "請求書兼支払通知書");
    });
    /*--------------------
     * 仕入先検索レイヤーイベント割り当て
     */
    //ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#searchShiiresaki_meisai_page", function () {
        /*明細上部から明細下部へセレクトボックスの値を同期*/
        asStartPagination_loadSearchShiiresakiMeisai(this, this.name);
    });
    //チェックボックスの変更イベント
    $(document).on("change", "#searchShiiresaki_meisaiForm .checkbox", function () {
        asCheckboxChange_loadSearchShiiresakiMeisai(this);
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
    //表示制御
    asToggleSearchBlock(true);
    $("#searchForm input[name=reportType]").change();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandPreview, #commandLoadHistoryLayer, #commandConfigurePdf").removeClass("display-none");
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

//region index用の関数（請求書・支払通知書発行）

/**
 * 出力帳票の切り替えに伴うセレクトボックスの表示切替処理。
 *
 * @param select 出力帳票ラジオボタン選択値
 */
function asSwitchSelectBox(select) {
    var $tenpoRow = $("#tenpoRow");
    var $shiiresakiSeikyuMotoRow = $("#shiiresakiSeikyuMotoRow");
    var $shiiresakiPaymentSakiRow = $("#shiiresakiPaymentSakiRow");
    var $meisaiOutputRow = $("#meisaiOutputRow");

    switch (select) {
        case "0":
            $tenpoRow.removeClass("display-none");
            $shiiresakiSeikyuMotoRow.addClass("display-none");
            $shiiresakiPaymentSakiRow.addClass("display-none");
            $meisaiOutputRow.addClass("display-none");
            break;
        case "1":
            $tenpoRow.addClass("display-none");
            $shiiresakiSeikyuMotoRow.removeClass("display-none");
            $shiiresakiPaymentSakiRow.addClass("display-none");
            $meisaiOutputRow.removeClass("display-none");
            break;
        case "2":
            $tenpoRow.addClass("display-none");
            $shiiresakiSeikyuMotoRow.addClass("display-none");
            $shiiresakiPaymentSakiRow.removeClass("display-none");
            $meisaiOutputRow.removeClass("display-none");
            break;
    }
}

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

//region preview用の関数（帳票生成）

/**
 * previewボタン押下時処理。
 *
 * ※waitが定義されていない場合、帳票の内容は確認できません。
 */
function asOnClick_preview() {
    //入力検索条件を検証する
    if (!afValidate_preview()) {
        return;
    }
    asHideMainMessage();

    //hidden値のセット
    var $chiku = $("#chiku");
    if ($chiku.is(":visible")) {
        $("#chikuFirstSelected").val($("#chiku option:selected:first").text());
    } else {
        $chiku.val("0");
        $("#chikuFirstSelected").val("");
    }
    var $shiiresaki_seikyuMoto = $("#shiiresaki_seikyuMoto");
    if ($shiiresaki_seikyuMoto.is(":visible")) {
        $("#shiiresakiSeikyuMotoFirstSelected").val($("#shiiresaki_seikyuMoto option:selected:first").text());
    } else {
        $shiiresaki_seikyuMoto.val("0");
        $("#shiiresakiSeikyuMotoFirstSelected").val("");
    }
    var $shiiresaki_paymentSaki = $("#shiiresaki_paymentSaki");
    if ($shiiresaki_paymentSaki.is(":visible")) {
        $("#shiiresakiPaymentSakiFirstSelected").val($("#shiiresaki_paymentSaki option:selected:first").text());
    } else {
        $shiiresaki_paymentSaki.val("0");
        $("#shiiresakiPaymentSakiFirstSelected").val("");
    }

    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    var xData = aspit.getFormData(searchForm, null, null);
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asOnClick_preview"
        , url: URL_PREVIEW
        , data: xData
        , success: function (jsonOfPdf) { // 正常系処理
            if (jsonOfPdf.resultCode === CODE_SUCCESSFUL) {
                //履歴レイヤを表示
                as_loadHistoryLayer(aspit.getFormData(null, null, null), true);
                // 5秒後に待ち合わせ処理呼び出し
                setTimeout(function () {
                    as_waitPreview(jsonOfPdf);
                }, 5000);
            } else {
                asShowMainMessage(jsonOfPdf.resultMessage);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * previewボタン押下時のバリデーション。
 *
 */
function afValidate_preview() {
    //対象月度：未来年月チェック
    var $target_Y = $("#targetGetsudo_Y");
    var $target_M = $("#targetGetsudo_M");
    if (moment([$target_Y.val() - 0, $target_M.val() - 1, 1]).isAfter(moment(), "month")) {
        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_FUTURE, "対象月度"));
        aspit.setFocus($target_Y);
        return false;
    }

    var $chiku = $("#chiku");
    if ($chiku.is(":visible")) {
        //事業部の選択
        if (!aspit.validateSelected($chiku, "事業部名", [])) {
            return false;
        }
        if ($("#chiku option").length === 1) {
            alert("出力対象の請求書（事業部向け）はありません。");
            return false;
        }
    }

    var $shiiresaki_seikyuMoto = $("#shiiresaki_seikyuMoto");
    if ($shiiresaki_seikyuMoto.is(":visible")) {
        //仕入先の選択（請求書）
        if (!aspit.validateSelected($shiiresaki_seikyuMoto, "仕入先名", [])) {
            return false;
        }
        if ($("#shiiresaki_seikyuMoto option").length === 1) {
            alert("出力対象の請求書（仕入先向け）はありません。");
            return false;
        }
    }

    var $shiiresaki_paymentSaki = $("#shiiresaki_paymentSaki");
    if ($shiiresaki_paymentSaki.is(":visible")) {
        //仕入先の選択（支払通知書）
        if (!aspit.validateSelected($shiiresaki_paymentSaki, "仕入先名", [])) {
            return false;
        }
        if ($("#shiiresaki_paymentSaki option").length === 1) {
            alert("出力対象の支払通知書（仕入先向け）はありません。");
            return false;
        }
    }

    //チェックOK
    return true;
}

//endregion

//region waitPreview用の関数（帳票生成）

/**
 * waitPreviewの処理。
 *
 * ※帳票待ち合わせ。
 *
 * @param {Object} jsonOfPdf
 * @typedef {Object} jsonOfPdf
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} shoriId
 * @property {string} batchId
 */
function as_waitPreview(jsonOfPdf) {
    if (jsonOfPdf.resultCode === CODE_SUCCESSFUL) {
        //待ち合わせ
        var xMergeData = [
            {"name": "shoriId", "value": jsonOfPdf.shoriId}
            ,
            {"name": "batchId", "value": jsonOfPdf.batchId}
        ];
        var xData = aspit.getFormData(null, xMergeData, null);
        aspit.ajaxJSON({
            name: "asWaitPdf"
            , url: URL_WAIT_PREVIEW
            , data: xData
            , success: function (json) { // 正常系処理
                if ($("#layerLevel1Container").css("display") === "block") {
                    if (json.status < 100) {
                        if (json.status > 0) {
                            $("#shoriStatusDownload_" + jsonOfPdf.shoriId).text("処理中(" + json.status + "/5)");
                        }
                        //1秒毎更新チェック
                        setTimeout(function () {
                            as_waitPreview(jsonOfPdf);
                        }, 1000);
                    } else {
                        //履歴レイヤを再表示
                        as_loadHistoryLayer(aspit.getFormData(null, null, null), false);
                    }
                }
            }
            , error: function () { // Ajaxエラー時処理
                //Ajaxエラー
                asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        });
    } else {
        //エラー
        asShowMainMessage(jsonOfPdf.resultMessage);
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    }
}

//endregion

//region loadHistoryLayer用の関数（出力履歴）

/**
 * loadHistoryLayerボタン押下時処理。
 */
function asOnClick_loadHistoryLayer() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //検索実行
    as_loadHistoryLayer(aspit.getFormData(null, null, null), false);
}

/**
 * 出力履歴レイヤー表示処理。
 *
 * @param {object} vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {boolean}   isProcessing 処理中フラグ
 */
function as_loadHistoryLayer(vData, isProcessing) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadHistoryLayer"
        , url: URL_LOAD_HISTORY_LAYER
        , data: vData
        , success: function () {
            var resultCode = $("#resultCode_loadHistoryLayer").val() - 0;
            initialize_loadHistoryLayer(resultCode, isProcessing);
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

// 履歴レイヤを開いた時刻
var openTimestamp_loadHistoryLayer;

/**
 * 履歴レイヤの初期化処理。
 *
 * @param {int} resultCode   結果コード
 * @param {boolean}    isProcessing 処理中フラグ
 */
function initialize_loadHistoryLayer(resultCode, isProcessing) {
    var xLayerLevel = 1;
    switch (resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
            //グローバル変数に格納
            openTimestamp_loadHistoryLayer = $("#openTimestamp_loadHistoryLayer").val();
            var xExistsProcessing = $("#existsProcessing_loadHistoryLayer").val();

            //レイヤを初期化して表示
            var $progressMessage = $("#progressMessage_loadHistoryLayer");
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
                setTimeout(function () {
                    // 出力履歴レイヤを表示し続けているとき
                    if ($("#layerLevel1Container").css("display") === "block" && openTimestamp_loadHistoryLayer === $("#openTimestamp_loadHistoryLayer").val()) {
                        var progress = !$("#progressMessage_loadHistoryLayer").hasClass("display-none");
                        as_loadHistoryLayer(aspit.getFormData(null, null, null), progress);
                    }
                }, 60000);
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
 * @param {object} obj 押下された検索設定参照リンクのオブジェクト
 */
function asOnClick_loadHistoryLayer_detailLink(obj) {
    var $targetRow = $(obj).parents("tr").next();
    if ($targetRow.hasClass("display-none")) {
        $targetRow.removeClass("display-none");
    } else {
        $targetRow.addClass("display-none");
    }
}

//endregion

//region loadLayerSearchShiiresaki用の関数

/**
 * 仕入先検索レイヤー呼び出し処理。
 *
 * @param  {string} shiiresakiClass      仕入先分類 0:請求書（仕入先向け）の対象仕入先　1:支払通知書（仕入先向け）の対象仕入先
 *
 */
function asOnClick_loadLayerSearchShiiresaki(shiiresakiClass) {
    var xMergeData = [
        {"name": "shiiresakiClass", "value": shiiresakiClass}
    ];
    //一番上にスクロールさせる
    aspit.scrollTop();
    //検索実行
    as_loadLayerSearchShiiresaki(aspit.getFormData(null, xMergeData, null));
}

/**
 * 仕入先検索レイヤー表示処理。
 *
 * @param {object} vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerSearchShiiresaki(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerSearchShiiresaki"
        , url: URL_LOAD_LAYER_SEARCH_SHIIRESAKI
        , data: vData
        , success: function () {
            initialize_loadLayerSearchShiiresaki();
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

/**
 * 仕入先検索レイヤーの初期化処理。
 *
 */
function initialize_loadLayerSearchShiiresaki() {
    var xLayerLevel = 1;
    //レイヤを初期化して表示
    aspit.openLayer(xLayerLevel);
}

/**
 * 仕入先検索レイヤーの明細検索時のバリデーション。
 *
 */
function afValidate_loadSearchShiiresakiMeisai() {
    //仕入先CD
    var $shiiresakiCodeFrom = $("#shiiresakiCodeFrom_loadLayerSearchShiire");
    var $shiiresakiCodeTo = $("#shiiresakiCodeTo_loadLayerSearchShiire");
    //範囲指定
    if (!aspit.validateNumericCode1($shiiresakiCodeFrom, "仕入先コード(開始)", 8)) {
        return false;
    }
    if (!aspit.validateNumericCode1($shiiresakiCodeTo, "仕入先コード(終了)", 8)) {
        return false;
    }
    if (!aspit.validateCompareNumeric($shiiresakiCodeFrom, $shiiresakiCodeTo, "仕入先コード")) {
        return false;
    }
    //請求書社名
    var $shiiresakiName = $("#shiiresakiName_loadLayerSearchShiire");
    if (!aspit.validateMaxLength($shiiresakiName, "仕入先名", 30)) {
        return false;
    } // チェックOK

    return true;
}

/**
 * 仕入先検索レイヤーの検索処理。
 *
 */
function asOnClick_loadSearchShiiresakiMeisai() {
    if (afValidate_loadSearchShiiresakiMeisai()) {
        as_loadSearchShiiresakiMeisai(aspit.getFormData(searchShiiresaki_criteriaForm, null, null));
    }
}

/**
 * 仕入先検索レイヤーの明細表示処理。
 *
 * @param {object} vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadSearchShiiresakiMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asMessage_loadSearchShiiresakiMeisai();
    //Ajax呼び出し
    aspit.load({
        selector: "#meisaiContainer_loadLayerSearchShiire"
        , name: "as_loadSearchShiiresakiMeisai"
        , url: URL_LOAD_SEARCH_SHIIRESAKI_MEISAI
        , data: vData
        , success: function () {
            switch ($("#resultCode_loadSearchShiireMeisai").val() - 0) {
                case CODE_SUCCESSFUL:
                    // 仕入先選択の同期
                    asGetAndCheckCurrentSelected();
                    break;
                case CODE_NO_RECORD:
                    asShowMessage_loadSearchShiiresakiMeisai(getAspitMessage(CODE_NO_RECORD));
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowMessage_loadSearchShiiresakiMeisai(getAspitMessage(CODE_SQL_TIMEOUT));
                    break;
                default: //CODE_DB_ERROR
                    asShowMessage_loadSearchShiiresakiMeisai(getAspitMessage(CODE_DB_ERROR));
                    break;
            }
        }
        , error: function () {
            //Ajaxエラー
            asShowMessage_loadSearchShiiresakiMeisai(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 仕入先検索レイヤー明細用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadSearchShiiresakiMeisai(vObj, vPaginatorName) {
    //検索実行
    as_loadSearchShiiresakiMeisai(aspit.getFormData(searchShiiresaki_meisaiForm, null, vPaginatorName));
}

/**
 * 仕入先検索レイヤー明細用のチェックボックス変更時処理。
 *
 * @param vObj
 */
function asCheckboxChange_loadSearchShiiresakiMeisai(vObj) {
    var shiiresakiCode = $(vObj).val();
    var checked = $(vObj).prop("checked");
    var $shiiresaki;
    switch ($("input[name=reportType]:checked").val()) {
        case "1": //請求書（仕入先向け）
            $shiiresaki = $("#shiiresaki_seikyuMoto");
            break;
        case "2": //支払通知書（仕入先向け）
            $shiiresaki = $("#shiiresaki_paymentSaki");
            break;
        default:
            return;
    }
    var selectedArray = $shiiresaki.val();
    if (checked) {
        // 選択する
        selectedArray.push(shiiresakiCode);
    } else {
        // 選択解除
        selectedArray.splice($.inArray(shiiresakiCode, selectedArray), 1);
    }
    // 何か選択をしたときは「全ての仕入先」の選択を外す
    if ($.inArray("0", selectedArray) > -1) {
        selectedArray.splice($.inArray("0", selectedArray), 1);
    }
    // すべての選択を解除したときは「全ての仕入先」を選択状態にする
    if (selectedArray.length === 0) {
        selectedArray = ["0"];
    }

    $shiiresaki.val(selectedArray);
}

/**
 * 仕入先検索レイヤーに選択済仕入先を反映させる処理。
 *
 */
function asGetAndCheckCurrentSelected() {
    var $selectbox;
    switch ($("input[name=reportType]:checked").val()) {
        case "1": //請求書（仕入先向け）
            $selectbox = $("#shiiresaki_seikyuMoto");
            break;
        case "2": //支払通知書（仕入先向け）
            $selectbox = $("#shiiresaki_paymentSaki");
            break;
        default:
            return;
    }
    var selected = $selectbox.val();

    $("#searchShiiresaki_meisaiForm .checkbox").each(function () {
        if ($.inArray($(this).val(), selected) !== -1) {
            $(this).prop("checked", true);
        }
    });
}

/**
 * 仕入先検索レイヤーでのメッセージ表示処理。
 * @param message           表示させるメッセージ
 *
 */
function asShowMessage_loadSearchShiiresakiMeisai(message) {
    $("#messageText_loadLayerSearchShiire").html(aspit.lfToBr(message));
    $("#messageContainer_loadLayerSearchShiire").removeClass("display-none");
}

/**
 * 仕入先検索レイヤーでのメッセージ非表示処理。
 *
 */
function asMessage_loadSearchShiiresakiMeisai() {
    $("#messageContainer_loadLayerSearchShiire").addClass("display-none");
    $("#messageText_loadLayerSearchShiire").empty();
}

//endregion
