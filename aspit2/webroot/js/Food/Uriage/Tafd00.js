/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global scrollForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_MEISAI_FOR_APPEND: false */
/*global URL_KICK_EXE_PREVIEW: false */
/*global URL_WAIT_PREVIEW: false */
/*global URL_LOAD_HISTORY_LAYER: false */


/**
 * 「販売チャネル別利益管理」画面用JavaScriptファイル
 *
 * @version  Rev 22.8.26  No.293 販売チャネル別利益管理機能の作成について（s-1135） 新規作成 by 白水
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} pageLimit
 * @property {Object} dateMethod
 * @property {Object} tenpo
 * @property {Object} reportType
 * @property {Object} hiwariType */

//DateObj
var dateTargetDateFrom;
var dateTargetDateTo;
//セレクトボックス用のDeferredインタフェース
var dfd_tenpo;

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
            case "commandKickExePreview":
                //プレビュー（コマンドリスト）
                asOnClick_kickExe("preview");
                break;
            case "commandGotoTafd01":
                //販売チャネル設定（コマンドリスト）
                asOnClick_gotoTafd01();
                break;
            case "commandGotoTafd02":
                //科目設定（コマンドリスト）
                asOnClick_gotoTafd02();
                break;
            case "commandConfigurePdf":
                //帳票設定（コマンドリスト）
                aspit.openConfigurePdfLayer();
                break;
            case "commandLoadHistoryLayer":
                //出力履歴（コマンドリスト）
                asOnClick_loadHistoryLayer();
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
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_kickExe("createWork");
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
            case "img_targetDateFrom_calender":
                //日付範囲(From)（抽出条件コンテンツ・カレンダー） '%>
                dateTargetDateFrom.openCalendar();
                break;
            case "img_targetDateTo_calender":
                //日付範囲(To)（抽出条件コンテンツ・カレンダー） '%>
                dateTargetDateTo.openCalendar();
                break;
            case "previewAll_loadMeisai":
                //プレビューEXE起動（明細部）
                asOnClick_kickExePreviewByWork("all");
                break;
            case "previewPage_loadMeisai":
                //プレビューEXE起動（明細部）
                asOnClick_kickExePreviewByWork("page");
                break;

        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    $(document).on("click", "#detailArea_loadHistoryLayer .preview-file", function () {
        previewFile(this);
    });


    /*--------------------
     * DateObj取得
     */
    dateTargetDateFrom = aspit.getDateObj("targetDateFrom", "対象期間(From)");
    dateTargetDateFrom.minYear = MIN_YEAR;
    dateTargetDateFrom.maxYear = MAX_YEAR;
    dateTargetDateTo = aspit.getDateObj("targetDateTo", "対象期間(To)");
    dateTargetDateTo.minYear = MIN_YEAR;
    dateTargetDateTo.maxYear = MAX_YEAR;

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //店舗セレクト用
    var tenpoCriteriaFactory = function () {
        return {
            "kigyoCode": 0
        };
    };
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "code", "name", tenpoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての店舗"
    }]);

    /*--------------------
     * 検索レイヤ表示用
     */
    //店舗検索レイヤ
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "code", "name", tenpoCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    // 検索フォーム：日付範囲
    $(document).on("change", "#targetDateFrom_Y, #targetDateFrom_M, #targetDateFrom_D", function () {
        dateTargetDateFrom.setWeekName();
    });
    $(document).on("change", "#targetDateTo_Y, #targetDateTo_M, #targetDateTo_D", function () {
        dateTargetDateTo.setWeekName();
    });
    //検索フォーム：対象期間・指定方法
    $(document).on("change", "#searchForm input[name=dateMethod]", asChangDateMethod);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page", function () {
        asStartPagination_loadMeisai('page');
    });
    $(document).on("click", "#downloadTable_loadHistoryLayer .show-detail, #previewTable_loadHistoryLayer .show-detail", function () {
        asOnClick_loadHistoryLayer_detailLink(this);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit", function () {
        this.prevValue = this.value;
    });

    /*--------------------
     * スクロールイベント割り当て
     *
     * ※スマートフォンの場合のみ有効
     */
    if (aspit.isSmartphone()) {
        /*--------------------
         * 三角アイコン押下による詳細情報表示切替イベント割り当て
         */
        var xGetToggleTarget = function (vObj) {
            var xKey = $(vObj).data("key");
            var xTarget = $(vObj).data("target");
            var xClass = "";
            if (xTarget === "tenpo") {
                xClass = ".detail-item-row";
            } else {
                var xid = $(vObj).data("id");
                xClass = ".detail-item-" + xKey + "-" + xid;
            }

            return $("#detailTable_loadMeisai_smartphone_" + xKey).find(xClass);
        };
        aspit.addArrowButtonClickEvent(xGetToggleTarget);

        $(document).scroll(function () {
            asScroll_loadMeisai();

        });
    }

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
    //曜日セット
    dateTargetDateFrom.setWeekName();
    dateTargetDateTo.setWeekName();
    //クッキー値の適用
    asLoadCookie();
    //表示制御
    asToggleSearchBlock(true);
    asChangDateMethod();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandKickExePreview,#commandGotoTafd01,#commandGotoTafd02,#commandLoadHistoryLayer,#commandConfigurePdf").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    $("#tenpo").empty();
    if (isTenpo) {
        aspit.closeLoadingWait();
    } else {
        //セレクトボックス初期化処理
        dfd_tenpo()
            .fail(function () {
                asShowCriticalErrorMessage(CODE_DB_ERROR);
            })
            .always(function () {
                aspit.closeLoadingWait();
            });
    }
}

/**
 * クッキーを保存する。
 *
 * ・金額表示（本部金額／店舗金額）
 */
function asSaveCookie() {
    aspit.saveCookie("dateMethod", $(searchForm.dateMethod).filter(":checked").val());
    aspit.saveCookie("reportType", $(searchForm.reportType).filter(":checked").val());
    aspit.saveCookie("hiwariType", $(searchForm.hiwariType).filter(":checked").val());

}

/**
 * クッキーを読み込む。
 *
 * ・金額表示選択（本部金額／店舗金額）
 */
function asLoadCookie() {
    $(searchForm.dateMethod).filter("[value=" + aspit.loadCookie("dateMethod", "1") + "]").prop("checked", true);
    $(searchForm.reportType).filter("[value=" + aspit.loadCookie("reportType", "3") + "]").prop("checked", true);
    $(searchForm.hiwariType).filter("[value=" + aspit.loadCookie("hiwariType", "1") + "]").prop("checked", true);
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
 * 致命的エラーの表示処理。
 *
 * @param vCode エラーコード。
 */
function asShowCriticalErrorMessage(vCode) {
    //各種ボタンを無効化してメッセージを表示する
    $("#commandKickExePreview,#commandGotoTafd01,#commandGotoTafd02,#commandLoadHistoryLayer,#commandConfigurePdf, #actionToggleCriteria, #criteriaArea, #requestAdditionContainer").addClass("display-none");
    asShowMainMessage(getAspitMessage(vCode));
}

/**
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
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

/**
 * 対象期間の変更時処理。
 */
function asChangDateMethod() {
    var $nendoArea = $("#targetNendo");
    var $targetGetsudoArea = $("#targetGetsudo");
    var $targetRengeArea = $("#targetRangeDate");
    var $fixedCostPerDiemArea = $("#fixedCostPerDiemArea");

    switch ($(searchForm.dateMethod).filter(":checked").val()) {
        case "0":
            //年度指定で表示
            $nendoArea.show();
            $targetGetsudoArea.hide();
            $targetRengeArea.hide();
            $fixedCostPerDiemArea.hide();
            break;
        case "1":
            //月度指定で表示
            $nendoArea.hide();
            $targetGetsudoArea.show();
            $targetRengeArea.hide();
            $fixedCostPerDiemArea.hide();
            break;
        case "2":
            //範囲指定で表示
            $nendoArea.hide();
            $targetGetsudoArea.hide();
            $targetRengeArea.show();
            $fixedCostPerDiemArea.show();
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

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateSearchForm() {
    //変数初期化
    var targetdateFromPrefix = "";
    var targetdateToPrefix = "";

    //対象期間：日付妥当性チェック・大小比較チェック
    var targetdateMethod = $(searchForm.dateMethod).filter(":checked").val();
    switch (targetdateMethod) {
        case "0":
            //管理者のみ
            if (isAspit) {
                //年度指定
                targetdateFromPrefix = "targetYear";
                if (!aspit.validateDateByPrefix(targetdateFromPrefix, "対象期間")) {
                    return false;
                }
            }
            break;
        case "1":
            //月度指定
            targetdateFromPrefix = "targetMonthFrom";
            targetdateToPrefix = "targetMonthTo";
            if (!aspit.validateDateByPrefix(targetdateFromPrefix, "対象期間(開始)")) {
                return false;
            }
            if (!aspit.validateDateByPrefix(targetdateToPrefix, "対象期間(終了)")) {
                return false;
            }
            if (!aspit.validateCompareDateByPrefix(targetdateFromPrefix, targetdateToPrefix, "対象期間")) {
                return false;
            }
            break;
        case "2":
            //範囲指定
            targetdateFromPrefix = "targetDateFrom";
            targetdateToPrefix = "targetDateTo";

            if (!aspit.validateDateByPrefix(targetdateFromPrefix, "対象期間(開始)")) {
                return false;
            }
            if (!aspit.validateDateByPrefix(targetdateToPrefix, "対象期間(終了)")) {
                return false;
            }
            if (!aspit.validateCompareDateByPrefix(targetdateFromPrefix, targetdateToPrefix, "対象期間")) {
                return false;
            }
            break;
    }
    //対象期間：範囲チェック
    if (targetdateMethod == "1" || targetdateMethod == "2") {
        var momentFrom = moment(aspit.getDateByPrefix(targetdateFromPrefix));
        var momentTo = moment(aspit.getDateByPrefix(targetdateToPrefix));
        if (momentTo.diff(momentFrom, "years", true) > 1) {
            alert("対象期間は1年以内で入力してください。");
            return false;
        }
    }

    return true;
}

/**
 * loadMeisai用のページネーション開始処理。
 *
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadMeisai(vPaginatorName) {
    var $page = $("#loadMeisai_page");
    var xMergeData = [];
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
    //スマートフォン用の明細追加可否フラグを初期化
    appendable_loadMeisai = false;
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
            //スマートフォン用の明細追加可否フラグを立てる
            appendable_loadMeisai = true;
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

//region スマートフォンの場合のみ有効な関数（明細画面）

//同時実行抑止のための、明細追加可否フラグ
var appendable_loadMeisai = false;

/**
 * loadMeisai用のスクロール時処理
 */
function asScroll_loadMeisai() {
    if (aspit.isSmartphone()) {
        var $window = $(window);
        if (appendable_loadMeisai) {
            if (($(".list-area").height() * $(scrollForm.limit).val()) - $window.height() <= $window.scrollTop()) {
                //画面下端への到達時
                var randomTimeout = Math.random() * 10 + 1;
                setTimeout(function () {
                    if (appendable_loadMeisai) {
                        if ($(scrollForm).length) {
                            appendable_loadMeisai = false;
                            //明細データの追加処理呼び出し
                            as_loadMeisai_forAppend(aspit.getFormData(scrollForm, null, "next"));
                        }
                    }
                }, randomTimeout);
            }
        }
        //ボタン領域の表示位置制御
        $("#buttonArea_loadMeisai").toggleClass("bottom-fixed", $window.scrollTop() > 40);
    }
}

/**
 * loadMeisai用の明細データの追加処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisai_forAppend(vData) {
    var $loadingWait = $("#loadingWait_loadMeisai");
    var $endBlock = $("#endBlock_loadMeisai");
    //明細部処理待ち画像表示
    $loadingWait.removeClass("display-none");
    //Ajax呼び出し
    aspit.ajaxHtml({
        name: "as_loadMeisai_forAppend"
        , url: URL_LOAD_MEISAI_FOR_APPEND
        , data: vData
        , success: function (responseHtml) {
            var $temp = $("<div>").append(responseHtml);
            var resultCode = $temp.find(".resultCode").val() - 0;
            var page = $temp.find(".page").val() - 0;
            switch (resultCode) {
                case CODE_SUCCESSFUL:
                    //読込HTMLを追加
                    $loadingWait.before(responseHtml);
                    //ページを更新
                    $(scrollForm.page).val(page);
                    //明細部処理待ち画像非表示
                    $loadingWait.addClass("display-none");
                    //明細追加可否フラグを追加可に戻す
                    appendable_loadMeisai = true;
                    break;
                case CODE_NO_RECORD:
                    // データ無し：スクロール処理の終了
                    //終了ブロックを表示
                    $endBlock.removeClass("display-none");
                    //明細部処理待ち画像非表示
                    $loadingWait.addClass("display-none");
                    break;
                default:
                    // エラー時
                    as_loadMeisai_forAppend_error(resultCode);
                    break;
            }
        }
        , error: function () {
            as_loadMeisai_forAppend_error(CODE_DB_ERROR);
        }
    });
}

/**
 * as_loadMeisai_forAppendのエラー時処理。
 *
 * @param code エラーメッセージのコード
 */
function as_loadMeisai_forAppend_error(code) {
    $("#resultContainer").empty().hide();
    var message = getAspitMessage(code);
    asShowMainMessage(message);
    asToggleSearchBlock(false);
}

//endregion

//endregion

//region kickExe用の関数
/**
 * 検索ボタン or プレビューボタン押下時処理。
 *
 * @param {string} vExec "createWork" or "preview"
 */
function asOnClick_kickExe(vExec) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidateSearchForm()) {
        return;
    }

    //セレクトボックスの選択値のテキストを取得しhidden値のセット
    $("#tenpoFirstSelected").val($("#tenpo").find("option:selected:first").text());

    //クッキー値保存
    asSaveCookie();

    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();

    switch (vExec) {
        case "createWork":
            //検索実行
            as_kickExeCreateWork(aspit.getFormData(searchForm, null, null));
            break;
        case "preview":
            //プレビュー用Exe起動処理要求
            as_kickExePreview(aspit.getFormData(searchForm, null, null));
            break;
    }
}

//endregion

//region kickExeCreateWork用の関数（ワーク生成用Exe起動）

/**
 * ワーク生成用Exe起動処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_kickExeCreateWork(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_kickExeCreateWork"
        , url: URL_KICK_EXE_CREATE_WORK
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                // 待ち合わせ（初回は2秒）
                setTimeout(function () {
                    as_waitCreateWork(json, vData);
                }, 2000);
            } else {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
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
 * waitCreateWorkの処理。
 *
 * @param {Object} jsonOfWaiting
 * @param {array}  vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @typedef {Object} jsonOfWaiting
 * @property {number} resultCode
 * @property {string} shoriId
 * @property {string} batchId
 */
function as_waitCreateWork(jsonOfWaiting, vData) {
    //待ち合わせ
    var xMergeData = [{"name": "batchId", "value": jsonOfWaiting.batchId}];
    var xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitCreateWork"
        , url: URL_WAIT_CREATE_WORK
        , data: xData
        , success: function (json) { // 正常系処理
            if (json.status < 100 || json.resultCode === CODE_PROCESSING) {
                //毎秒更新チェック
                setTimeout(function () {
                    as_waitCreateWork(jsonOfWaiting, vData);
                }, 1000);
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
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region kickExePreview用の関数（帳票生成処理）
/**
 * データ出力系ボタン押下時処理。
 *
 * @param {string} vTarget "all" or "page"
 */
function asOnClick_kickExePreviewByWork(vTarget) {
    var $page = $("#loadMeisai_page");
    var xMergeData = [];
    switch (vTarget) {
        case "all":
            xMergeData.push({"name": "pageCode", "value": "0"});
            break;
        case "page":
            xMergeData.push({"name": "pageCode", "value": $page.val()});
            break;
    }
    //プレビュー用Exe起動処理要求
    as_kickExePreview(aspit.getFormData(meisaiForm, xMergeData, null));
}

/**
 * プレビュー用Exe起動処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_kickExePreview(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_kickExePreview"
        , url: URL_KICK_EXE_PREVIEW
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //履歴レイヤを表示
                as_loadHistoryLayer(aspit.getFormData(null, null, null), "preview", true);
                // 待ち合わせ（初回は2秒）
                setTimeout(function () {
                    as_waitPreview(json);
                }, 2000);
            } else {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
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

//endregion

//region waitPreview用の関数（帳票生成待ち合わせ処理）

/**
 * waitPreviewの処理。
 *
 * @param {Object} jsonOfWaiting
 * @typedef {Object} jsonOfWaiting
 * @property {number} resultCode
 * @property {string} shoriId
 * @property {string} batchId
 */
function as_waitPreview(jsonOfWaiting) {
    //待ち合わせ
    var xMergeData = [
        {"name": "shoriId", "value": jsonOfWaiting.shoriId}
        ,
        {"name": "batchId", "value": jsonOfWaiting.batchId}
    ];
    var xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitPreview"
        , url: URL_WAIT_PREVIEW
        , data: xData
        , success: function (json) { // 正常系処理
            if ($("#layerLevel1Container").css("display") === "block") {
                if (json.status < 100) {
                    //毎秒更新チェック
                    setTimeout(function () {
                        as_waitPreview(jsonOfWaiting);
                    }, 1000);
                } else {
                    //履歴レイヤを表示
                    var open = $("#tabArea_loadHistoryLayer div.criteria-tab-item-on").data("tabType");
                    as_loadHistoryLayer(aspit.getFormData(null, null, null), open, false);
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
}

//endregion

//region loadHistoryLayer用の関数（履歴レイヤ）

/**
 * loadHistoryLayerボタン押下時処理。
 */
function asOnClick_loadHistoryLayer() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_loadHistoryLayer(aspit.getFormData(null, null, null));
}

/**
 * 履歴レイヤ表示処理。
 *
 * @param {object} vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {string} open         初期表示タブ
 * @param {bool}   isProcessing 処理中フラグ
 */
function as_loadHistoryLayer(vData, open, isProcessing) {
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
            initialize_loadHistoryLayer(resultCode, open, isProcessing);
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
 * 履歴レイヤの初期化処理。
 *
 * @param {numeric} resultCode   結果コード
 * @param {string}  open         初期表示タブ
 * @param {bool}    isProcessing 処理中フラグ
 */
function initialize_loadHistoryLayer(resultCode, open, isProcessing) {
    var xLayerLevel = 1;
    switch (resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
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
                var openTimestamp = $("#openTimestamp_loadHistoryLayer").val();
                setTimeout((function (vTimeStamp) {
                    return function () {
                        // 出力履歴レイヤを表示し続けているとき（TimeStampが履歴レイヤ初期化時から更新されていない時）
                        if ($("#layerLevel1Container").css("display") === "block" && vTimeStamp === $("#openTimestamp_loadHistoryLayer").val()) {
                            var open = $("#tabArea_loadHistoryLayer div.criteria-tab-item-on").data("tabType");
                            var progress = !$("#progressMessage_loadHistoryLayer").hasClass("display-none");
                            as_loadHistoryLayer(aspit.getFormData(null, null, null), open, progress);
                        }
                    };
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
    var $targetRow = $(obj).parents("tr").next();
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
    var xShoriId = $(vObj).data("shoriId");
    aspit.showPdfByPreviewLog(xShoriId, "販売チャネル別利益管理");
}

//endregion

//region gotoTafd01用の関数（Tafd01への画面遷移）

/**
 * gotoTafd01ボタン押下時処理。
 */
function asOnClick_gotoTafd01() {
    gotoTafd01Form.submit();
}

//endregion

//region gotoTafd02用の関数（Tafd02への画面遷移）

/**
 * gotoTafd02ボタン押下時処理。
 */
function asOnClick_gotoTafd02() {
    gotoTafd02Form.submit();
}

//endregion
