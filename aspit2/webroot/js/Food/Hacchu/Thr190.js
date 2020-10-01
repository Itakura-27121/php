/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_KICK_EXE_CREATE_WORK: false */
/*global URL_WAIT_CREATE_WORK: false */
/*global URL_KICK_EXE_PREVIEW: false */
/*global URL_WAIT_PREVIEW: false */
/*global URL_LOAD_HISTORY_LAYER: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global NOUHIN_DATE_LABEL: false */
/*global EXCLUDE_SHOKUZAI_LIST_STRING: false */
/*global FC_MODE: false */

/**
 * 「入荷予定／発注実績一覧」画面用JavaScriptファイル
 *
 * @version  Rev 20.6.15  No.129 入荷予定／発注実績一覧画面の数量金額一覧表示（s-1059） 新規作成 by 吉村
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} dataKubun
 * @property {Object} showHacchuComment
 * @property {Object} unitKubun
 * @property {Object} showMeisaiCode
 * @property {Object} meisaiDataKubun
 * @property {Object} targetDateFrom
 * @property {Object} targetDateRange
 * @property {Object} kigyo
 * @property {Object} tenpo
 * @property {Object} bumon
 * @property {Object} kamoku
 * @property {Object} shiiresaki
 * @property {Object} sortOrder_normal
 * @property {Object} sortOrder_hacchuComment
 *
 * @typedef {Object} meisaiForm
 */

//DateObj
var dateTargetDateFrom;
//セレクトボックス用のDeferredインタフェース
var dfd_kigyo;
var dfd_tenpo;
var dfd_bumon;
var dfd_kamoku;
var dfd_shiiresaki;
//
var EXCLUDE_SHOKUZAI_LIST = EXCLUDE_SHOKUZAI_LIST_STRING.split(",");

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
            case "commandLoadHistoryLayer":
                //履歴レイヤ（コマンドリスト）
                asOnClick_loadHistoryLayer();
                break;
            case "commandConfigurePdf":
                //帳票設定（コマンドリスト）
                aspit.openConfigurePdfLayer();
                break;

            case "commandToggleCriteria":
                //条件表示（コマンドリスト・※スマートフォン画面）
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
            case "img_targetDateFrom_calender":
                //基点納品日（抽出条件コンテンツ・カレンダー）
                dateTargetDateFrom.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_kickExe("createWork");
                break;
            case "loadMeisai_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai("prev");
                break;
            case "loadMeisai_next":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai("next");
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

    /*--------------------
     * DateObj取得
     */
    aspit.setCalenderCallChangeEvent();
    aspit.setStandardMinYear(MIN_YEAR);
    aspit.setStandardMaxYear(MAX_YEAR);
    dateTargetDateFrom = aspit.getDateObj("targetDateFrom", "基点" + NOUHIN_DATE_LABEL);

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //企業セレクト用
    var $kigyo = $("#kigyo");
    var kigyoCriteriaFactory;
    if ($kigyo.length) {
        kigyoCriteriaFactory = function () {
            return {
                "checkTrueFcKubun": 0
            };
        };
        dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, null, false, [{
            value: "0",
            text: "全ての企業"
        }]);
    } else {
        dfd_kigyo = aspit.createDummyDeferred();
    }
    //店舗セレクト用
    var $tenpo = $("#tenpo");
    var tenpoCriteriaFactory;
    if ($tenpo.length) {
        tenpoCriteriaFactory = function () {
            var kigyoCode = 0;
            if ($kigyo.length) {
                kigyoCode = $kigyo.val();
            }
            return {
                "kigyoCode": kigyoCode,
                "checkTrueFcKubun": 0
            };
        };
        dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての店舗"
        }]);
    } else {
        dfd_tenpo = aspit.createDummyDeferred();
    }
    //部門セレクト用
    var bumonCriteriaFactory = function () {
        var kigyoCode = 0;
        var tenpoCode = 0;
        var tenpoPkey = $tenpo.val() - 0;
        if (tenpoPkey) {
            //企業CDは上八桁
            kigyoCode = Math.floor(tenpoPkey / 10000);
            //店舗CDは下四桁
            tenpoCode = tenpoPkey % 10000;
        } else {
            if ($kigyo.length) {
                kigyoCode = $kigyo.val();
            }
        }
        return {
            "kigyoCode": kigyoCode,
            "tenpoCode": tenpoCode,
            "fixOnly": tenpoCode === 0,
            "checkTrueFcKubun": 0
        };
    };
    dfd_bumon = aspit.createSelectboxDeferred("bumon", "#bumon", "code", "name", bumonCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての部門"
    }]);
    //科目セレクト用（集計区分：集計科目以外）
    var kamokuCriteriaFactory = function () {
        if (FC_MODE === 0) {
            return {
                "summaryKubun": "0"
            };
        } else {
            var kigyoCode = 0;
            var tenpoPkey = $tenpo.val() - 0;
            if (tenpoPkey) {
                //企業CDは上八桁
                kigyoCode = Math.floor(tenpoPkey / 10000);
            } else {
                if ($kigyo.length) {
                    kigyoCode = $kigyo.val();
                }
            }
            return {
                "kigyoCode": kigyoCode,
                "fixOnly": kigyoCode === 0,
                "summaryKubun": "0",
                "checkTrueFcKubun": 0
            };
        }
    };
    dfd_kamoku = aspit.createSelectboxDeferred("kamoku", "#kamoku", "pkey", "name", kamokuCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての科目"
    }]);
    //仕入先セレクト用
    var shiiresakiCriteriaFactory = function () {
        if (FC_MODE === 0) {
            return {};
        } else {
            var kigyoCode = 0;
            var tenpoCode = 0;
            var tenpoPkey = $tenpo.val() - 0;
            if (tenpoPkey) {
                //企業CDは上八桁
                kigyoCode = Math.floor(tenpoPkey / 10000);
                //店舗CDは下四桁
                tenpoCode = tenpoPkey % 10000;
            } else {
                if ($kigyo.length) {
                    kigyoCode = $kigyo.val();
                }
            }
            return {
                "kigyoCode": kigyoCode,
                "tenpoCode": tenpoCode,
                "checkTrueFcKubun": 0
            };
        }
    };
    dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresakiAndDeliveryBumon", "#shiiresaki", "value", "name", shiiresakiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての仕入先"
    }]);
    /*--------------------
     * セレクトボックス連動設定
     */
    if ($kigyo.length) {
        //企業セレクトの変更イベント
        $(document).on("change", "#kigyo", function () {
            //処理待ち画像表示
            aspit.openLoadingWait();
            dfd_tenpo()
                .then(jQuery.when(dfd_bumon(), dfd_kamoku(), dfd_shiiresaki()))
                .fail(function () {
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                })
                .always(aspit.closeLoadingWait);
        });
    }
    if ($tenpo.length) {
        //店舗セレクトの変更イベント
        $(document).on("change", "#tenpo", function () {
            //処理待ち画像表示
            aspit.openLoadingWait();
            if (FC_MODE === 0) {
                dfd_bumon()
                    .fail(function () {
                        asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                    })
                    .always(aspit.closeLoadingWait);
            } else {
                jQuery.when(dfd_bumon(), dfd_kamoku(), dfd_shiiresaki())
                    .fail(function () {
                        asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                    })
                    .always(aspit.closeLoadingWait);
            }
        });
    }
    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.addSearchLayer("tenpo", "#tenpoSearchContainer", 1, "#tenpo", "pkey", "name", tenpoCriteriaFactory);
    aspit.addSearchLayer("shiiresakiAndDeliveryBumon", "#shiiresakiSearchContainer", 1, "#shiiresaki", "value", "name", shiiresakiCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：発注コメント表示
    $(document).on("change", "#searchForm input[name=showHacchuComment]", asChangeShowHacchuComment);
    //検索フォーム：基点納品日
    $(document).on("change", "#targetDateFrom_Y, #targetDateFrom_M, #targetDateFrom_D", dateTargetDateFrom.setWeekName);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ<select>の変更イベント
    $(document).on("change", "#loadMeisai_page", function () {
        asStartPagination_loadMeisai("page");
    });
    if (aspit.isSmartphone()) {
        //明細部：食材行の押下時
        $(document).on("click", "#detailTable_loadMeisai .shokuzai-header", function () {
            var key = $(this).data("key");
            var $toggleOn = $("#" + key + "_on");
            var $toggleOff = $("#" + key + "_off");
            var $shokuzaiDetail = $("#detailTable_loadMeisai .shokuzai-detail-" + key);
            if ($toggleOn.hasClass("display-none")) {
                $toggleOn.removeClass("display-none");
                $toggleOff.addClass("display-none");
                $shokuzaiDetail.addClass("display-none");
            } else {
                $toggleOn.addClass("display-none");
                $toggleOff.removeClass("display-none");
                $shokuzaiDetail.removeClass("display-none");
            }
        });
    }


    /*--------------------
     * 履歴レイヤイベント割り当て
     */
    $(document).on("click", "#previewTable_loadHistoryLayer .show-detail", function () {
        asOnClick_loadHistoryLayer_detailLink(this);
    });
    $(document).on("click", "#detailArea_loadHistoryLayer .preview-file", function () {
        previewFile(this);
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
    $(searchForm.dataKubun).val([aspit.loadCookie("dataKubun", 1)]);
    $(searchForm.showHacchuComment).prop("checked", aspit.loadCookie("showHacchuComment", 0));
    $(searchForm.unitKubun).val([aspit.loadCookie("unitKubun", 1)]);
    $(searchForm.showMeisaiCode).val([aspit.loadCookie("showMeisaiCode", 0)]);
    $(searchForm.meisaiDataKubun).val([aspit.loadCookie("meisaiDataKubun", 1)]);
    $(searchForm.targetDateRange).val(aspit.loadCookie("targetDateRange", 7));
    //表示制御
    asToggleSearchBlock(true);
    asChangeShowHacchuComment();
    dateTargetDateFrom.setWeekName();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandKickExePreview, #commandLoadHistoryLayer, #commandConfigurePdf").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    dfd_kigyo()
        .then(dfd_tenpo)
        .then(jQuery.when(dfd_bumon(), dfd_kamoku(), dfd_shiiresaki()))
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
    if (aspit.isSmartphone()) {
        $("#criteriaArea, #requestAdditionContainer").toggle(vFlg);
        $("#commandToggleCriteria").toggleClass("display-none", vFlg);
        if (vFlg) {
            aspit.scrollTop();
        }
    } else {
        aspit.toggleSearchBlock(vFlg);
    }
    //固定見出しを再作成
    FixedMidashi.create();
}

/**
 * 発注コメント表示の変更時処理。
 */
function asChangeShowHacchuComment() {
    if ($(searchForm.showHacchuComment).is(":checked")) {
        //表示内容：数量以外を選択不可に、出力順：発注コメント表示用に表示差し替え
        $(searchForm.meisaiDataKubun).val([1]);
        $(searchForm.meisaiDataKubun).filter(":not([value=1])").prop("disabled", true);
        $(searchForm.sortOrder_normal).addClass("display-none").prop("disabled", true);
        $(searchForm.sortOrder_hacchuComment).removeClass("display-none").prop("disabled", false);
    } else {
        $(searchForm.meisaiDataKubun).prop("disabled", false);
        $(searchForm.sortOrder_normal).removeClass("display-none").prop("disabled", false);
        $(searchForm.sortOrder_hacchuComment).addClass("display-none").prop("disabled", true);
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
    if (!afValidate_kickExe()) {
        return;
    }

    //クッキー値保存
    aspit.saveCookie("dataKubun", $(searchForm.dataKubun).filter(":checked").val());
    aspit.saveCookie("showHacchuComment", $(searchForm.showHacchuComment).is(":checked") ? 1 : 0);
    aspit.saveCookie("unitKubun", $(searchForm.unitKubun).filter(":checked").val());
    aspit.saveCookie("showMeisaiCode", $(searchForm.showMeisaiCode).filter(":checked").val());
    aspit.saveCookie("meisaiDataKubun", $(searchForm.meisaiDataKubun).filter(":checked").val());
    aspit.saveCookie("targetDateRange", $(searchForm.targetDateRange).val());

    //名称格納
    var $kigyo = $("#kigyo");
    if ($kigyo) {
        $("#kigyoName").val($kigyo.find("option:selected").text());
    }
    var $tenpo = $("#tenpo");
    if ($tenpo) {
        $("#tenpoName").val($tenpo.find("option:selected").text());
    }
    var $bumon = $("#bumon");
    if ($bumon) {
        $("#bumonName").val($bumon.find("option:selected").text());
    }
    var $kamoku = $("#kamoku");
    if ($kamoku) {
        $("#kamokuName").val($kamoku.find("option:selected").text());
    }
    var $shiiresaki = $("#shiiresaki");
    if ($shiiresaki) {
        $("#shiiresakiName").val($shiiresaki.find("option:selected").text());
    }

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

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_kickExe() {
    //基点納品日：日付妥当性チェック
    if (!aspit.validateDateByPrefix("targetDateFrom", "基点" + NOUHIN_DATE_LABEL, true)) {
        return false;
    }
    //出力順チェック：数量または数量／金額の場合「食材コード」必須
    var meisaiDataKubun = $(searchForm.meisaiDataKubun).filter(":checked").val();
    if (meisaiDataKubun === "1" || meisaiDataKubun === "3") {
        var sortOrder;
        if ($(searchForm.showHacchuComment).is(":checked")) {
            sortOrder = $(searchForm.sortOrder_hacchuComment).val();
        } else {
            sortOrder = $(searchForm.sortOrder_normal).val();
        }
        if (EXCLUDE_SHOKUZAI_LIST.indexOf(sortOrder) >= 0) {
            if (meisaiDataKubun === "3") {
                alert("表示内容が数量／金額の場合、\n食材コードを含む出力順を選択してください。");
            } else {
                alert("表示内容が数量の場合、\n食材コードを含む出力順を選択してください。");
            }
            return false;
        }
    }
    //チェックOK
    return true;
}

//endregion

//region loadMeisai用の関数（明細画面）

/**
 * loadMeisai用のページネーション開始処理。
 *
 * @param vPaginatorName ページネーションのname
 */
function asStartPagination_loadMeisai(vPaginatorName) {
    var $page = $("#loadMeisai_page");
    var xMergeData = [];
    switch (vPaginatorName) {
        case "prev":
            xMergeData.push({"name": "pageCode", "value": $page.find("option:selected").prev().val()});
            break;
        case "next":
            xMergeData.push({"name": "pageCode", "value": $page.find("option:selected").next().val()});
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
            //テーブルの縦横固定が必要なため、固定見出しを作成
            FixedMidashi.create();
            if (aspit.isSmartphone()) {
                $("#detailTable_loadMeisai .toggle-triangle-icon-on").removeClass("display-none");
            }
            //明細Divを表示
            aspit.log("明細表示", "as_loadMeisai_success");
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

//region kickExePreview用の関数（帳票生成用Exe起動）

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
            xMergeData.push({"name": "pageName", "value": ""});
            break;
        case "page":
            xMergeData.push({"name": "pageCode", "value": $page.val()});
            xMergeData.push({"name": "pageName", "value": $page.find("option:selected").text()});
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
                as_loadHistoryLayer(aspit.getFormData(null, null, null), true);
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
                    if (json.status > 0) {
                        $("#shoriStatusPreview_" + jsonOfWaiting.shoriId).text("処理中(" + json.status + "/5)");
                    }
                    //毎秒更新チェック
                    setTimeout(function () {
                        as_waitPreview(jsonOfWaiting);
                    }, 1000);
                } else {
                    //履歴レイヤを表示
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
 * @param {object}  vData         送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {bool}   [isProcessing] 処理中フラグ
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


/**
 * 履歴レイヤの初期化処理。
 *
 * @param {numeric} resultCode   結果コード
 * @param {bool}    isProcessing 処理中フラグ
 */
function initialize_loadHistoryLayer(resultCode, isProcessing) {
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
                            var progress = !$("#progressMessage_loadHistoryLayer").hasClass("display-none");
                            as_loadHistoryLayer(aspit.getFormData(null, null, null), progress);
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
    aspit.showPdfByPreviewLog(xShoriId, "入荷予定／発注実績一覧");
}

//endregion
