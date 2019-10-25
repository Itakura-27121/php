/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global formBackToMenu: false */
/*global URL_LOAD_VIEW02: false */
/*global URL_LOAD_VIEW03: false */
/*global URL_PREVIEW: false */
/*global URL_WAIT_PDF: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} protoCodeFrom
 * @property {Object} protoCodeTo
 * @property {Object} protoCodeList
 * @property {Object} protoCodeMethod
 * @property {Object} pageLimit
 * @typedef {Object} downloadFileForm
 * @property {Object} fileName
 * @property {Object} isFileServer
 */

/**
 * 「分類別仕入実績表」画面用JavaScriptファイル
 *
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */

//PagingObj
var pagingType;
//DateObj
var targetDate;
var targetRangeDateFrom;
var targetRangeDateTo;
//セレクトボックス用のDeferredインタフェース
var dfd_tenpoPkey;
var dfd_kigyoCode;
//定数
var OUTPUT_UNIT_CHIKU = "1";
var OUTPUT_UNIT_GYOTAI = "2";

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function afOnloadOnce() { // jshint ignore:line
    if (!$("#criteriaTable").length) {
        return false;
    }
    var userType = $("#idUserType");

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandPreview":
                //プレビュー（コマンドリスト）
                asOnClickCommandPreview();
                break;
            case "commandOutputHistory":
                //出力履歴（コマンドリスト）
                asPreview(aspit.getFormData(searchForm, null, null));
                break;
            case "commandConfigurePdf":
                //帳票設定（コマンドリスト）
                aspit.openConfigurePdfLayer();
                break;
            case "commandBackToMenu":
                //メニューに戻る（コマンドリスト）
                if (aspit.isFunction(afConfirmForPageClosing) && !afConfirmForPageClosing()) {
                    break;
                }
                formBackToMenu.submit();
                break;
            case "commandShowCriteria":
                //条件表示（コマンドリスト）
                showSearchBlock();
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                toggleSearchBlock();
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "img_targetDate_calender":
                //更新日付(単日指定)（抽出条件コンテンツ・カレンダー）
                targetDate.openCalendar();
                break;
            case "img_targetRangeDateFrom_calender":
                //更新日付(From)（抽出条件コンテンツ・カレンダー）
                targetRangeDateFrom.openCalendar();
                break;
            case "img_targetRangeDateTo_calender":
                //更新日付(To)（抽出条件コンテンツ・カレンダー）
                targetRangeDateTo.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClickSearchExecute();
                break;
            case "pageFirst":
                //ページネーション処理（明細部）
                pagingType.val("first");
                asLoadView02(aspit.getFormData(meisaiForm, null, null));
                break;
            case "pagePrev":
                //ページネーション処理（明細部）
                pagingType.val("prev");
                asLoadView02(aspit.getFormData(meisaiForm, null, null));
                break;
            case "pageNext":
                //ページネーション処理（明細部）
                pagingType.val("next");
                asLoadView02(aspit.getFormData(meisaiForm, null, null));
                break;
            case "pageLast":
                //ページネーション処理（明細部）
                pagingType.val("last");
                asLoadView02(aspit.getFormData(meisaiForm, null, null));
                break;
            case "meisai_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.deleteFlag").prop("checked", true);
                break;
            case "meisai_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.deleteFlag").prop("checked", false);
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
    var shiireDateLabel = $("#idShiireDateLabel").val();
    targetDate = aspit.getDateObj("targetDate", shiireDateLabel);
    targetDate.minYear = MIN_YEAR;
    targetDate.maxYear = MAX_YEAR;
    targetDate.layerLevel = 1;
    targetRangeDateFrom = aspit.getDateObj("targetRangeDateFrom", shiireDateLabel + "(From)");
    targetRangeDateFrom.minYear = MIN_YEAR;
    targetRangeDateFrom.maxYear = MAX_YEAR;
    targetRangeDateFrom.layerLevel = 1;
    targetRangeDateTo = aspit.getDateObj("targetRangeDateTo", shiireDateLabel + "(To)");
    targetRangeDateTo.minYear = MIN_YEAR;
    targetRangeDateTo.maxYear = MAX_YEAR;
    targetRangeDateTo.layerLevel = 1;

    if (userType.val() !== "4") {
        /*--------------------
         * セレクトボックスDeferredインタフェース作成
         */
        var $kigyoCode = $("#kigyoCode");
        //店舗セレクト用
        var tenpoCriteriaFactory = function () {
            if ($kigyoCode.length) {
                return {"kigyoCode": $kigyoCode.val()};
            } else {
                return {"kigyoCode": 0};
            }
        };
        dfd_tenpoPkey = aspit.createSelectboxDeferred("tenpo", "#tenpoPkey", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての店舗"
        }]);
        //企業セレクト用
        if ($kigyoCode.length) {
            var kigyoCriteriaFactory = function () {
                return {};
            };
            dfd_kigyoCode = aspit.createSelectboxDeferred("kigyo", "#kigyoCode", "code", "name", kigyoCriteriaFactory, null, false, [{
                value: "0",
                text: ""
            }]);

            //検索フォーム：企業セレクトの変更イベント
            $(document).on("change", "#kigyoCode", function () {
                dfd_tenpoPkey()
                    .fail(function () {
                        asShowCriticalErrorMessage(CODE_DB_ERROR);
                    });
            });
        }
        /*--------------------
         * 検索レイヤ表示用
         */
        if (userType.val() !== "4") {
            aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpoPkey", "pkey", "name", tenpoCriteriaFactory);
        }
    }

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=protoCodeMethod]", asChangeProtoCodeMethod);
    //対象期間指定区分の切替
    $("input[name='targetRangeDateKubun']:radio").on("change", function () {
        asOnClickTargetRangeDateKubun();
    });
    //出力単位の切替によるラベルの変更
    $("input[name='outputUnit']:radio").on("change", function () {
        asOnClickOutputUnitKubun();
    });
    //店舗リストのセレクトボックス
    $("#tenpoPkey").on("change", function () {
        var tenpoPkey = $("#tenpoPkey");
        if (!(tenpoPkey.find("option.data:selected").val() || tenpoPkey.find("option.predata:selected").val())) {
            tenpoPkey.find("option.predata").prop("selected", true);
        }
    });
    //検索フォーム：対象期間
    $(document).on("change", "#targetDate_Y, #targetDate_M, #targetDate_D", targetDate.setWeekName);
    $(document).on("change", "#targetRangeDateFrom_Y, #targetRangeDateFrom_M, #targetRangeDateFrom_D", targetRangeDateFrom.setWeekName);
    $(document).on("change", "#targetRangeDateTo_Y, #targetRangeDateTo_M, #targetRangeDateTo_D", targetRangeDateTo.setWeekName);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#meisai_page, #meisai_limit", function () {
        asStartMeisaiPagination(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#meisai_page, #meisai_limit", function () {
        this.prevValue = this.value;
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
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }
    //表示制御
    aspit.toggleSearchBlock(true);
    asChangeProtoCodeMethod();
    targetDate.setWeekName();
    targetRangeDateFrom.setWeekName();
    targetRangeDateTo.setWeekName();
    //対象期間指定区分の切替
    asOnClickTargetRangeDateKubun();
    //出力単位の切替によるラベルの変更
    asOnClickOutputUnitKubun();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandPreview, #commandOutputHistory, #commandConfigurePdf, #commandBackToMenu, #commandBackToTop").removeClass("display-none");
    }
    if ($("#idUserType").val() !== "4") {
        //セレクトボックス全部クリア
        $("#kigyoCode, #tenpoPkey").empty();
        //セレクトボックス初期化処理
        if (dfd_kigyoCode) {
            //企業初期化
            //->店舗初期化
            //->処理待ち画像非表示化
            dfd_kigyoCode()
                .then(dfd_tenpoPkey)
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                })
                .always(aspit.closeLoadingWait);
        } else {
            //店舗初期化
            //->処理待ち画像非表示化
            dfd_tenpoPkey()
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                })
                .always(aspit.closeLoadingWait);
        }
    } else {
        aspit.closeLoadingWait();
    }
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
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
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    return true;
}

//----- 以下、画面固有関数

/**
 * 致命的エラーの表示処理。
 *
 * @param vCode エラーコード。
 */
function asShowCriticalErrorMessage(vCode) {
    //各種ボタンを無効化してメッセージを表示する
    $("#commandPreviewPdf, #commandPreviewFileServerPdf, #commandDownloadPdf, #commandDownloadFileServerPdf, #commandInsertNewData, #commandDownloadFile, #commandConfigurePdf, #actionToggleCriteria, #criteriaArea, #requestAdditionContainer").addClass("display-none");
    asShowMainMessage(getAspitMessage(vCode));
}

/**
 * 検索条件の開閉処理。
 *
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function toggleSearchBlock() {
    if (aspit.isSmartphone()) {
        //条件表示ボタン表示
        $("#commandShowCriteria").removeClass("display-none");
        //検索条件を非表示化
        aspit.toggleSearchBlock(false);
    } else {
        //検索条件の開閉
        aspit.toggleSearchBlock();
    }
}

/**
 * 検索条件を開く（スマホ専用）。
 *
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function showSearchBlock() {
    //条件表示ボタン非表示
    $("#commandShowCriteria").addClass("display-none");
    //検索条件を表示
    aspit.toggleSearchBlock(true);
    //一番上までスクロール
    aspit.scrollTop();
}

/**
 * 対象期間の入力方法変更処理。
 *
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function asOnClickTargetRangeDateKubun() {
    if ($("input[name='targetRangeDateKubun']:eq(0)").prop("checked")) {
        $("#idRangeDate").addClass("display-none");
        $("#idGetsudo").removeClass("display-none");
    } else {
        $("#idGetsudo").addClass("display-none");
        $("#idRangeDate").removeClass("display-none");
    }
}

/**
 * 出力単位の変更によるラベルの切替。
 *
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function asOnClickOutputUnitKubun() {
    var chikuOrGyotaiLabel = $("#idChikuOrGyotaiLabel");
    switch ($("[name=outputUnit]:checked").val()) {
        case OUTPUT_UNIT_CHIKU:
            chikuOrGyotaiLabel.html("地区計");
            break;
        case OUTPUT_UNIT_GYOTAI:
            chikuOrGyotaiLabel.html("業態計");
    }
}

/**
 * プレビューボタン押下時処理。
 *
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function asOnClickCommandPreview() {
    //入力検索条件を検証する
    if (!afValidateSearchForm()) {
        return;
    }
    //hidden値のセット
    asSetHidden();
    $("#idOutputType").val("preview");
    //メッセージ部の非表示化
    asHideMainMessage();
    //処理待ち画像表示
    aspit.openLoadingWait();

    //Ajax呼び出し
    /**
     * @typedef {Object} json
     * @property {bool} resultCode
     * @property {string} previewShoriId
     * @property {string} previewCreateDateTime
     * @property {string} previewSessionId
     * @property {string} PDFWorkTableShoriId
     * @property {string} recalculateFlag
     */
    aspit.ajaxJSON({
        name: "asOnClickCommandPreview"
        , url: URL_PREVIEW
        , data: aspit.getFormData(searchForm, null, null)
        , success: function (json) {
            if (json.resultCode !== CODE_SUCCESSFUL) {
                //Ajaxエラー
                asShowMainMessage(getAspitMessage(json.resultCode));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            } else {
                if (json.recalculateFlag === "1") {
                    alert("指定された検索範囲には再計算が必要な過去データが含まれています。\n再計算後のデータを表示するにはしばらくしてから再度表示してください。");
                }
                $("#idPreviewShoriId_search").val(json.previewShoriId);
                $("#idPreviewCreateDateTime_search").val(json.previewCreateDateTime);
                $("#idPreviewSessionId_search").val(json.previewSessionId);
                $("#idPDFWorkTableShoriId_search").val(json.PDFWorkTableShoriId);
                $("#idBatchIdSearch").val(json.batchId);
                setTimeout(function () {
                    asPreview(aspit.getFormData(searchForm, null, null));
                }, 1000);
            }
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 全データ出力/選択データ出力ボタン押下時処理。
 *
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function asOnClickOutputMeisaiData(vOutputType) {
    //入力検索条件を検証する
    if (!afValidateSearchForm()) {
        return;
    }
    var xMergeData = [
        {"name": "pageCode", "value": $("#idPageCode").val()}
    ];
    //hidden値のセット
    asSetHidden();
    $("#idOutputType").val(vOutputType);
    $("#tempSelectTenpoList").val($("#selectTenpoList").val());
    //処理待ち画像表示
    aspit.openLoadingWait();

    //Ajax呼び出し
    /**
     * @typedef {Object} json
     * @property {bool} resultCode
     * @property {string} previewShoriId
     * @property {string} previewCreateDateTime
     * @property {string} previewSessionId
     * @property {string} PDFWorkTableShoriId
     */
    aspit.ajaxJSON({
        name: "asOnClickOutputMeisaiData"
        , url: URL_PREVIEW
        , data: aspit.getFormData(searchForm, xMergeData, null)
        , success: function (json) {
            if (json.resultCode !== CODE_SUCCESSFUL) {
                //Ajaxエラー
                asShowMainMessage(getAspitMessage(json.resultCode));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            } else {
                $("#idPreviewShoriId_meisai").val(json.previewShoriId);
                $("#idPreviewCreateDateTime_meisai").val(json.previewCreateDateTime);
                $("#idPreviewSessionId_meisai").val(json.previewSessionId);
                $("#idPDFWorkTableShoriId_meisai").val(json.PDFWorkTableShoriId);
                $("#idBatchIdMeisai").val(json.batchId);
                setTimeout(function () {
                    asWaitPdf(aspit.getFormData(meisaiForm, null, null));
                }, 1000);
            }
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 検索実行ボタン押下時処理。
 *
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function asOnClickSearchExecute() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidateSearchForm()) {
        return;
    }

    //hidden値のセット
    asSetHidden();
    $("#idOutputType").val("search");
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asSearchMeisai"
        , url: URL_PREVIEW
        , data: aspit.getFormData(searchForm, null, null)
        , success: function (json) {
            if (json.resultCode !== CODE_SUCCESSFUL) {
                //Ajaxエラー
                asShowMainMessage(getAspitMessage(json.resultCode));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            } else {
                if (json.recalculateFlag === "1") {
                    alert("指定された検索範囲には再計算が必要な過去データが含まれています。\n再計算後のデータを表示するにはしばらくしてから再度表示してください。");
                }
                $("#idPreviewShoriId_search").val(json.previewShoriId);
                $("#idPreviewCreateDateTime_search").val(json.previewCreateDateTime);
                $("#idPreviewSessionId_search").val(json.previewSessionId);
                $("#idPDFWorkTableShoriId_search").val(json.PDFWorkTableShoriId);
                $("#idBatchIdSearch").val(json.batchId);
                setTimeout(function () {
                    asLoadView02(aspit.getFormData(searchForm, null, null));
                }, 1000);
            }
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * hidden値のセット
 *
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function asSetHidden() {
    var tenpoPkey = $("#tenpoPkey");
    var selectedTenpo = $("#selectedTenpo");
    $("#stringKigyoName").val($("#kigyoCode").find("option:selected").text());
    if (aspit.isSmartphone()){
        //スマホ時はシングルセレクト
        selectedTenpo.val(tenpoPkey.val() === "0" ? "0" : "1");
    }else {
        //PC、タブレット時はマルチセレクト
        selectedTenpo.val($.inArray("0", tenpoPkey.val()) !== -1 ? "0" : "1");
    }
    var objTenpoPkeyList = tenpoPkey.find("option.data");
    var valTenpoPkeyList = "";
    for (var loop = 0; loop < objTenpoPkeyList.length; loop++) {
        valTenpoPkeyList += valTenpoPkeyList !== "" ? "," : "";
        valTenpoPkeyList += objTenpoPkeyList.eq(loop).val();
    }
    $("#tenpoPkeyList").val(valTenpoPkeyList);
}

/**
 * 検索結果画面の描画。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function asLoadView02(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "asLoadView02"
        , url: URL_LOAD_VIEW02
        , data: vData
        , success: function () {
            if (($("#resultCode").val() - 0) === CODE_PROCESSING) {
                setTimeout(function () {
                    asLoadView02(vData);
                }, 5000);
            } else {
                asLoadView02_success();
            }
        }
        , error: asLoadView02_error
        , complete: asLoadView02_complete
    });
}

/**
 * asSearchMeisaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function asLoadView02_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            //ページングオブジェクトのセット
            pagingType = $("#idPagingType");
            /*--------------------
             * イベントの割り当て
             */
            if (!aspit.isSmartphone()) {
                //企業リストのセレクトボックス
                $("#selectKigyoList").on("change", function () {
                    pagingType.val("kigyo");
                    asLoadView02(aspit.getFormData(meisaiForm, null, null));
                });
                //ページネーションのセレクトボックス
                $("#selectPagingList").on("change", function () {
                    pagingType.val("select");
                    asLoadView02(aspit.getFormData(meisaiForm, null, null));
                });
                //店舗リストのセレクトボックス
                $("#selectTenpoList").on("change", function () {
                    pagingType.val("tenpo");
                    asLoadView02(aspit.getFormData(meisaiForm, null, null));
                });
                //全データ出力ボタン
                $("#idMeisaiOutputAll").on("click", function () {
                    asOnClickOutputMeisaiData("all");
                });
                //選択データ出力ボタン
                $("#idMeisaiOutputSelected").on("click", function () {
                    asOnClickOutputMeisaiData("selected");
                });
            }
            if (aspit.isSmartphone()) {
                //開閉イベントの割り当て
                asAttachToggleButtonEvent();
                //スクロールイベント
                $(window).on("scroll", function () {
                    var scrollBottom = jQuery(window).scrollTop() + $(window).innerHeight();
                    var scrollEventPosition = 1000;
                    var detailArea = $("#detailArea");
                    var notVisibleDetailArea = $("#notVisibleDetailArea");
                    if (scrollBottom > $(document).height() - scrollEventPosition &&
                        !notVisibleDetailArea.html().match(/loading/)) {
                        notVisibleDetailArea.html("loading");
                        //Ajax呼び出し
                        aspit.load({
                            selector: "#notVisibleDetailArea"
                            , name: "asLoadView02_success"
                            , url: URL_LOAD_VIEW02
                            , data: aspit.getFormData(meisaiForm, null, null)
                            , success: function () {
                                if (!notVisibleDetailArea.html().match(/loading/)) {
                                    detailArea.append(notVisibleDetailArea.html());
                                    notVisibleDetailArea.html("");
                                    asAttachToggleButtonEvent();
                                }
                            }
                            , error: asPreview_error
                            , complete: asPreview_complete
                        });
                    }
                });
            }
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
 * asSearchMeisaiのエラー時処理。
 *
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function asAttachToggleButtonEvent() {
    var meisaiToggleButton = $(".meisai-toggle-button");
    var chikuMeisaiToggleButton = $(".chiku-meisai-toggle-button");

    meisaiToggleButton.off("click");
    chikuMeisaiToggleButton.off("click");
    //明細開閉ボタン
    meisaiToggleButton.on("click", function () {
        if ($(this).hasClass("transform_180")) {
            $(this).addClass("transform_90").removeClass("transform_180");
            $(this).parents(".header").find(".meisai").addClass("display-none");
        } else {
            $(this).addClass("transform_180").removeClass("transform_90");
            $(this).parents(".header").find(".meisai").removeClass("display-none");
        }
        //開閉後、必要なら地区明細開閉ボタンの変更
        if ($(this).parents(".chiku-detail-area").find(".meisai").hasClass("display-none")) {
            $(this).parents(".chiku-detail-area").find(".content_minus").addClass("content_plus").removeClass("content_minus");
        } else {
            $(this).parents(".chiku-detail-area").find(".content_plus").addClass("content_minus").removeClass("content_plus");
        }
        //スクロールイベント発火
        $(window).trigger("scroll");
    });
    //地区明細開閉ボタン
    chikuMeisaiToggleButton.on("click", function () {
        var tableChikuIdClassName = ".table-" + $(this)[0].className.split(" ")[0];
        if ($(this).find("span").hasClass("content_minus")) {
            $(this).find("span").addClass("content_plus").removeClass("content_minus");
            $(this).parents("#detailArea").find(tableChikuIdClassName).find(".meisai").addClass("display-none");
            $(this).parents("#detailArea").find(tableChikuIdClassName).find(".transform_180").addClass("transform_90").removeClass("transform_180");
        } else {
            $(this).find("span").addClass("content_minus").removeClass("content_plus");
            $(this).parents("#detailArea").find(tableChikuIdClassName).find(".meisai").removeClass("display-none");
            $(this).parents("#detailArea").find(tableChikuIdClassName).find(".transform_90").addClass("transform_180").removeClass("transform_90");
        }
        //スクロールイベント発火
        $(window).trigger("scroll");
    });
}

/**
 * asSearchMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function asLoadView02_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * asSearchMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function asLoadView02_complete(responseText, textStatus, jqXHR) {
    if (($("#resultCode").val() - 0) !== CODE_PROCESSING) {
        if (aspit.isSmartphone()) {
            //条件表示ボタン表示
            $("#commandShowCriteria").removeClass("display-none");
        }
        //検索条件入力部非表示化
        aspit.toggleSearchBlock(false);
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    }
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function afValidateSearchForm() {
    //表示単位のチェック
    if ($("[name=meisaiUnit]:checked").val() === "4" && $("[name=summaryOnOff]:checked").val() === "2" &&
        $("[name=totalOnOff]:checked").val() === "2") {
        alert("表示単位は全て無は選択できません");
        return false;
    }
    //日付：日付妥当性チェック・大小比較チェック
    var shiireDateLabel = $("#idShiireDateLabel").val();
    if ($("[name=targetRangeDateKubun]:checked").val() === "1") {
        if (!aspit.validateDateByPrefix("targetRangeDateFrom", shiireDateLabel + "(From)", true, false)) {
            return false;
        }
        if (!aspit.validateDateByPrefix("targetRangeDateTo", shiireDateLabel + "(To)", true, false)) {
            return false;
        }
        if (!aspit.validateCompareDateByPrefix("targetRangeDateFrom", "targetRangeDateTo", shiireDateLabel)) {
            return false;
        }
        //日付：範囲チェック
        var momentFrom = moment(aspit.getDateByPrefix("targetRangeDateFrom"));
        var momentTo = moment(aspit.getDateByPrefix("targetRangeDateTo"));
        if (momentTo.diff(momentFrom, "years", true) > 1) {
            alert("対象期間は1年以内で入力してください。");
            return false;
        }
    } else {
        if (!aspit.validateDateByPrefix("targetDate", shiireDateLabel, true, false)) {
            return false;
        }
    }

    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function asPreview(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asOnClickCommandPreview"
        , url: URL_LOAD_VIEW03
        , data: vData
        , success: asPreview_success
        , error: asPreview_error
        , complete: asPreview_complete
    });
}

/**
 * 帳票待ち合わせ処理。
 *
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function asWaitPdf() {
    //待ち合わせ
    var xMergeData = [
        {"name": "shoriId", "value": $("#idPreviewShoriId_meisai").val()}
    ];
    var xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "asWaitPdf"
        , url: URL_WAIT_PDF
        , data: xData
        , success: function (json) { // 正常系処理
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    var xFileName = json.fileName;
                    if ($("#isEdge").val() === "true") {
                        //Edgeのときはダウンロードになる
                        downloadFileForm.fileName.value = xFileName;
                        downloadFileForm.isFileServer.value = 1;
                        downloadFileForm.submit();
                    } else {
                        aspit.showFileServerPdf(xFileName, "分類別仕入実績表");
                    }
                    aspit.closeLoadingWait();
                    break;
                case CODE_PROCESSING:
                    //待ち合わせ続行
                    window.setTimeout(function () {
                        asWaitPdf();
                    }, 5000);
                    break;
                default:
                    //処理待ち画像非表示化
                    asShowMainMessage(json.resultMessage);
                    aspit.closeLoadingWait();
                    break;
            }
        }
        , error: function () { // Ajaxエラー時処理
            //処理待ち画像非表示化
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            aspit.closeLoadingWait();
        }
    });
}

/**
 * asSearchMeisaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function asPreview_success(responseText, textStatus, jqXHR) {
    //検索設定参照のクリックイベント
    $(".moreInformation").on("click", function () {
        $("#searchConditionInformation_" + $(this).attr("id").slice(18)).toggleClass("display-none");
    });
    //PDFプレビューのクリックイベント
    var xFileName;
    if ($("#isEdge").val() === "true") {
        //Edgeのときはダウンロードになる
        $(".previewDownloadButton").on("click", function () {
            xFileName = $("#idDownloadFileName_" + $(this).attr("id").slice(24)).val();
            downloadFileForm.fileName.value = xFileName;
            downloadFileForm.isFileServer.value = 1;
            downloadFileForm.submit();
        });
    } else {
        $(".previewDownloadButton").on("click", function () {
            xFileName = $("#idDownloadFileName_" + $(this).attr("id").slice(24)).val();
            aspit.showFileServerPdf(xFileName, "分類別仕入実績表");
        });
    }
    var meisaiMessage = $("#meisaiMassage");
    meisaiMessage.addClass("display-none");
    switch ($("#resultCode").val() - 0) {
        case CODE_SUCCESSFUL:
            aspit.openLayer(1);
            if ($("#idShoriStatus").val() === "process") {
                meisaiMessage.removeClass("display-none");
                var timerId = window.setTimeout(function () {
                    if ($("#layerLevel1Container").css("display") !== "none") {
                        asPreview(aspit.getFormData(searchForm, null, null));
                    } else {
                        clearTimeout(timerId);
                    }
                }, 5000);
            }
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
 * asSearchMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function asPreview_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * asSearchMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function asPreview_complete(responseText, textStatus, jqXHR) {
    if (aspit.isSmartphone()) {
        //条件表示ボタン表示
        $("#commandShowCriteria").removeClass("display-none");
    }
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * コード・指定方法の変更時処理。
 *
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function asChangeProtoCodeMethod() {
    var $protoCodeRangeArea = $("#protoCodeRangeArea");
    var $protoCodeListArea = $("#protoCodeListArea");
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
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function asShowMainMessage(vMessage) {
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //条件表示ボタン表示
    $("#commandShowCriteria").removeClass("display-none");
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.4.6   No.18_009  分類別仕入実績スマホ対応 新規作成 by 松尾
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}
