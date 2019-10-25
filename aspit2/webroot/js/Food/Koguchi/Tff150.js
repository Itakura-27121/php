/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_INDEX_POPUP: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_NENDO_GOAL: false */
/*global URL_UPDATE: false */
/*global openTff160Form: false */

/**
 * 「経費売上予算入力」画面用JavaScriptファイル
 *
 * @version Rev 19.1.17  No.18_057  Be BLOOM様開発案件 新規作成 by 松尾み
 * @version Rev 19.1.30  No.18_057  Be BLOOM様開発案件 by 川村
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} periodMethod
 * @property {Object} kubunMethod
 * @property {Object} pageLimit
 *
 * @typedef {Object} openTff160Form
 * @property {Object} hidCreateDateTime
 * @property {Object} hidAspitId
 * @property {Object} hidKigyoCode
 * @property {Object} hidChikuCode
 * @property {Object} hidTenpoCode
 * @property {Object} hidNengetsu
 */

//DateObj
//編集フラグ
var isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
var dfd_chiku;
var dfd_tenpo;
// ポップアップウィンドウ
var windowNendoGoal;
var windowTff160;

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
                asOnClick_loadMeisai();
                break;
            case "commandNendoGoal":
                //年度目標をポップアップ表示
                if (windowNendoGoal && !windowNendoGoal.closed) {
                    windowNendoGoal.close();
                }
                windowNendoGoal = aspit.openWindow(URL_INDEX_POPUP, "年度目標入力画面", 1050, 600);
                break;
            case "commandReflect":
                //確定（年度目標入力画面）
                asOnClick_update();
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
            case "loadMeisai_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.check").prop("checked", true);
                break;
            case "loadMeisai_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.check").prop("checked", false);
                break;
            //-- 以下、年度目標入力画面用  ------------------//
            case "commandLastYear":
                //左の年
                asOnClick_loadNendoGoal(this.id, "lastYear");
                break;
            case "commandThisYear":
                //真ん中の年
                asOnClick_loadNendoGoal(this.id, "thisYear");
                break;
            case "commandNextYear":
                //右の年
                asOnClick_loadNendoGoal(this.id, "nextYear");
                break;

        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    if (!$("#isTenpo").val()) {
        //本部・SVRログオン時
        /*--------------------
         * セレクトボックスDeferredインタフェース作成
         */
        //地区セレクト用
        var chikuCriteriaFactory = function () {
            return {};
        };
        dfd_chiku = aspit.createSelectboxDeferred("chiku", "#chikuPKey", "pkey", "name", chikuCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての地区"
        }]);
        //店舗セレクト用
        var tenpoCriteriaFactory = function () {
            return {};
        };
        dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpoPKey", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての店舗"
        }]);
        /*--------------------
         * 検索レイヤ表示用
         */
        //店舗検索レイヤ
        aspit.addSearchLayer("chiku", "#idChikuSearch", 1, "#chikuPKey", "pkey", "name", chikuCriteriaFactory);
        aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpoPKey", "pkey", "name", tenpoCriteriaFactory);

        /*--------------------
         * 検索フォームイベント割り当て
         */
        //検索フォーム：対象期間の表示制御
        $(document).on("change", "#searchForm input[name=periodMethod]", asChangPeriodMethod);
        //検索フォーム：対象期間年度<select>の変更イベント(連動)
        $(document).on("change", "#nendoSelect, #nengetsuSelect_Y", function () {
            $("#nengetsuSelect_Y").val(this.value);
            $("#nendoSelect").val(this.value);
        });

        //検索フォーム：表示対象
        $(document).on("change", "#searchForm input[name=kubunMethod]", asChangKubunMethod);
    }
    /*--------------------
     * 明細部イベント割り当て
     */
    //明細ヘッダー部：地区<select>の変更イベント
    $(document).on("change", "#headerArea_loadMeisai #chikuSelect", asChangeChikuSelect_loadMeisai);
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", function () {
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit", function () {
        this.prevValue = this.value;
    });
    //明細部：年度利益目標の変更イベント
    $(document).on("blur", "#meisaiForm .text-nendo-goal", function () {
        //入力チェック
        afValidate_loadNendoGoal($(this));
        //ヘッダの更新
        asCalculateProfitGoal();
    });
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm .text-nendo-goal", function () {
        isModified_meisaiForm = true;
    });

    //明細部：月度／店舗／地区押下でTff160をポップアップ表示する
    $(document).on("click", "span.link-tff160", function () {
        openWindowTff160(this);
    });

    //Tff150の画面を閉じるときに年度目標入力画面とTff160の画面も閉じる
    $(window).on("unload", function () {
        if (windowNendoGoal) {
            windowNendoGoal.close();
        }
        if (windowTff160) {
            windowTff160.close();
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
    if ($("#hidPopup").val() > 0) {
        // 年度目標入力画面用の初期表示処理
        asInitialize_nendoGoal();
    } else {
        // 経費売上予算入力画面用の初期表示処理
        asInitialize_main(vResetFlg);
    }
}

/**
 * 経費売上予算入力画面用の初期表示処理。
 *
 * @param vResetFlg リセット時のみtrue
 */
function asInitialize_main(vResetFlg) {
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
    asChangPeriodMethod();
    asChangKubunMethod();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandDummy").removeClass("display-none");
    }

    if (!$("#isTenpo").val()) {
        //本部・SVRログオン時
        //セレクトボックス初期化処理
        //　地区 -> 店舗
        jQuery.when(
            dfd_chiku()
            , dfd_tenpo()
        ).fail(function () {
            asShowMainMessage(CODE_DB_ERROR);
        }).always(aspit.closeLoadingWait);
    } else {
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    }
}

/**
 * 年度目標入力画面用の初期表示処理。
 *
 */
function asInitialize_nendoGoal() {
    // 初期表示は現在年
    var xMergeData = [
        {"name": "buttonId", "value": "commandThisYear"}
        ,
        {"name": "fcMode", "value": $("#fcMode").val()}
        ,
        {"name": "baseDate", "value": $("#baseDate").val()}
    ];
    // 不要な部品を削除
    $("#actionToggleCriteria, #criteriaArea, #requestAdditionContainer").remove();

    as_loadNendoGoal(aspit.getFormData(null, xMergeData, null));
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "経費売上予算入力"))) {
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

//region index用の関数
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
function asChangPeriodMethod() {
    var $commandNendoGoal = $("#commandNendoGoal");
    var $pageLimitArea = $("#pageLimitArea");
    var $nendoPeriod = $("#nendoPeriod");
    var $getsudoPeriod = $("#getsudoPeriod");
    switch ($(searchForm.periodMethod).filter(":checked").val()) {
        case "0":
            //年度で表示
            $commandNendoGoal.show();
            $pageLimitArea.hide();
            $nendoPeriod.show();
            $getsudoPeriod.hide();
            break;
        case "1":
            //月度で表示
            $commandNendoGoal.hide();
            $pageLimitArea.show();
            $nendoPeriod.hide();
            $getsudoPeriod.show();
            break;
    }
}

/**
 * 表示対象の変更時処理。
 */
function asChangKubunMethod() {
    var $tenpoListBoxArea = $("#tenpoListBoxArea");
    switch ($(searchForm.kubunMethod).filter(":checked").val()) {
        case "0":
            //地区
            $tenpoListBoxArea.hide();
            break;
        case "1":
            //店舗
            $tenpoListBoxArea.show();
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

//region loadMeisai用の関数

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

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, afCreateMergeData(), null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //地区・店舗セレクト：必須チェック
    var $chiku = $("#chikuPKey");
    if ($chiku.length && $chiku.val() === null) {
        alert("地区名を選択してください");
        $chiku.focus();
        return false;
    }
    var $tenpo = $("#tenpoPKey");
    if ($tenpo.length && $tenpo.val() === null) {
        if ($(searchForm.kubunMethod).filter(":checked").val() === "1") {
            alert("店舗名を選択してください");
            $tenpo.focus();
            return false;
        }
    }
    //チェックOK
    return true;
}

/**
 * 送信データ用のマージデータを生成する。
 *
 * @returns {array} マージデータ
 */
function afCreateMergeData() {
    var xMergeData = null;
    if ($("#tenpoPKey").length) {
        //選択地区をセレクト生成用に整形
        var xChikuSelectName = "";
        var xChikuSelectCode = "";
        var xChikuDefaultName = "";
        var xChikuDefaultCode = "";
        var xChikuSelectOption = $("#chikuPKey option:selected");
        var xChikuAllOption = $("#chikuPKey option");
        if (xChikuSelectOption.val() !== "0") {
            //「全ての地区」を選択していない -> 選択分
            xChikuSelectName += $(xChikuSelectOption[0]).text();
            xChikuSelectCode += $(xChikuSelectOption[0]).val();
            xChikuSelectOption.each(function (xIdx) {
                if (xIdx > 0) {
                    xChikuSelectName += "," + $(this).text();
                    xChikuSelectCode += "," + $(this).val();
                }
            });
            //初期表示の地区名設定
            xChikuDefaultName = $(xChikuSelectOption[0]).text();
            xChikuDefaultCode = $(xChikuSelectOption[0]).val();
        } else {
            //「全ての地区」を選択した -> 全ての地区以外を結合
            xChikuSelectName += $(xChikuAllOption[1]).text();
            xChikuSelectCode += $(xChikuAllOption[1]).val();
            xChikuAllOption.each(function (xIdx) {
                if (xIdx > 1) {
                    xChikuSelectName += "," + $(this).text();
                    xChikuSelectCode += "," + $(this).val();
                }
            });
            //初期表示の設定
            xChikuDefaultName = $(xChikuAllOption[1]).text();
            xChikuDefaultCode = $(xChikuAllOption[1]).val();
        }

        //初期表示店舗
        var xTenpoDefaultCode = "";
        var xTenpoSelectOption = $("#tenpoPKey option:selected");
        if (xTenpoSelectOption.val() !== "0") {
            //初期表示の店舗名設定
            xTenpoDefaultCode = $(xTenpoSelectOption[0]).val();
        }

        xMergeData = [
            {"name": "chikuNameList", "value": xChikuSelectName}
            ,
            {"name": "chikuCodeList", "value": xChikuSelectCode}
            ,
            {"name": "selectChikuName", "value": xChikuDefaultName}
            ,
            {"name": "selectChikuCode", "value": xChikuDefaultCode}
            ,
            {"name": "selectTenpoCode", "value": xTenpoDefaultCode}
        ];
    }
    return xMergeData;
}

/**
 * loadMeisai用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadMeisai(vObj, vPaginatorName) {
    var xMergeData = null;
    if ($(meisaiForm.periodMethod).val() === "1") {
        //対象期間：月度
        var xPrevValue = vObj.prevValue;
        //入力明細データを検証する
        if (!afValidateMeisaiForm()) {
            if (vObj.tagName.toLowerCase() === "select") {
                vObj.value = xPrevValue;
                vObj.prevValue = xPrevValue;
            }
            return;
        }
    } else {
        //対象期間：年度
        var xOption = $("#loadMeisai_page option");
        var xSelected = $("#loadMeisai_page option:selected");
        var xTenpoName = "";
        var xTenpoCode = "";
        //選択店舗名を決定
        switch (vPaginatorName) {
            case "first":
                xTenpoName = $(xOption[0]).text();
                xTenpoCode = $(xOption[0]).val();
                break;
            case "prev":
                //前ページに戻る
                xTenpoName = xSelected.prev().text();
                xTenpoCode = xSelected.prev().val();
                break;
            case "next":
                //次ページに進む
                xTenpoName = xSelected.next().text();
                xTenpoCode = xSelected.next().val();
                break;
            case "last":
                //最終ページに進む
                xTenpoName = $(xOption[xOption.length - 1]).text();
                xTenpoCode = $(xOption[xOption.length - 1]).val();
                break;
            default:
                //"page":ページ指定
                xTenpoName = xSelected.text();
                xTenpoCode = xSelected.val();
                break;
        }
        xMergeData = [
            {"name": "selectTenpoName", "value": xTenpoName}
            ,
            {"name": "selectTenpoCode", "value": xTenpoCode}
        ];
    }
    //検索実行
    as_loadMeisai(aspit.getFormData(meisaiForm, xMergeData, vPaginatorName));
}

/**
 * loadMeisai用の地区セレクト変更処理。
 *
 */
function asChangeChikuSelect_loadMeisai() {
    var xSelected = $("#chikuSelect option:selected");
    var xMergeData = [
        {"name": "selectChikuName", "value": xSelected.text()}
        ,
        {"name": "selectChikuCode", "value": xSelected.val()}
    ];
    //検索実行
    as_loadMeisai(aspit.getFormData(meisaiForm, xMergeData, null));
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisaiForm() {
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
    var $resultContainer = $("#resultContainer");
    switch ($("#resultCode_loadMeisai").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $resultContainer.show();
            break;
        case CODE_NO_RECORD:
            $resultContainer.show();
            $("#messageText_loadMeisai").html(aspit.lfToBr(getAspitMessage(CODE_NO_RECORD)));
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

/**
 * 経費売上予算入力画面(Tff160)をポップアップ起動する処理。
 *
 * @param vObj 押下リンクオブジェクト
 */
function openWindowTff160(vObj) {

    if (windowTff160 != null && !windowTff160.closed) {
        windowTff160.close();
    }
    windowTff160 = aspit.openWindow(URL_BLANK, "windowTff160", 1250, 750);
    openTff160Form.reset();
    var key = $(vObj).attr("data-key");
    var $div = $("#link-parameter-" + key);
    openTff160Form.hidCreateDateTime.value = $div.find(".createDateTime").val();
    openTff160Form.hidAspitId.value = $div.find(".aspitId").val();
    openTff160Form.hidKigyoCode.value = $div.find(".kigyoCode").val();
    openTff160Form.hidChikuCode.value = $div.find(".chikuCode").val();
    openTff160Form.hidTenpoCode.value = $div.find(".tenpoCode").val();
    openTff160Form.hidNengetsu.value = $div.find(".nengetsu").val();
    openTff160Form.submit();
}

//endregion

//region loadNendoGoal用の関数
/**
 * 年度目標入力画面表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadNendoGoal(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadNendoGoal"
        , url: URL_LOAD_NENDO_GOAL
        , data: vData
        , success: as_loadNendoGoal_success
        , error: as_loadNendoGoal_error
        , complete: as_loadNendoGoal_complete
    });
}

/**
 * 年度ボタン押下時処理。
 *
 * @param vButtonId 押下ボタンのid
 * @param vFieldId  対象年度の値を持つid
 */
function asOnClick_loadNendoGoal(vButtonId, vFieldId) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    // 押下ボタンのidを保存
    $("#buttonId").val(vButtonId);
    // 対象年度をマージ（明細表示用）
    var mergeData = [
        {"name": "selectNendo", "value": $("#" + vFieldId).val()}
    ];

    //検索実行
    as_loadNendoGoal(aspit.getFormData(meisaiForm, mergeData, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadNendoGoal(vObj) {
    //年度利益目標の入力チェック
    //スペースの除去
    var xValue = aspit.trim(vObj.val());

    //入力データ格納用
    var $hidProfitGoal = vObj.next();
    //カンマ除去
    $hidProfitGoal.val(aspit.removeComma(xValue));

    //数値チェック、正数チェック
    if (!aspit.validateNumeric($hidProfitGoal, "年度利益目標", 12, 0, 0)) {
        vObj.val("0");
        $hidProfitGoal.val("0");
        return false;
    }

    //空文字は"0"
    if (vObj.val() === "") {
        vObj.val("0");
    }

    //チェックOK
    //数値変換
    xValue = $hidProfitGoal.val() - 0;
    $hidProfitGoal.val(xValue);
    //カンマ区切りで表示
    vObj.val(aspit.numberFormat(xValue, 0));
    return true;
}

/**
 * ヘッダの年度目標額を更新する。
 *
 */
function asCalculateProfitGoal() {
    var xSum = 0;
    $("#detailTable_loadNendoGoal input.text-nendo-goal").each(function (idx) {
        var $profitGoal = $("#hidProfitGoal_" + idx);
        xSum += $profitGoal.val() - 0;
    });
    $("#sumProfitGoal").text(aspit.numberFormat(xSum, 0));
}

/**
 * as_loadNendoGoalの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadNendoGoal_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadNendoGoal").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();

            //保存idの年度ボタンの色変更、使用不可
            var $buttonId = $("#" + $("#buttonId").val());
            $buttonId.addClass("selected-year-color");
            $buttonId.prop("disabled", true);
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
 * as_loadNendoGoalのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadNendoGoal_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadNendoGoalの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadNendoGoal_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 確定ボタン押下時処理。
 *
 */
function asOnClick_update() {

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        // 更新中断
        return false;
    }

    isModified_meisaiForm = false;

    as_updateNendoGoal(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 年度利益目標更新処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateNendoGoal(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateNendoGoal"
        , url: URL_UPDATE
        , data: vData
        , success: function (json) { // 正常系処理
            asShowMainMessage(getAspitMessage(json.resultCode));
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            $("#commandReflect").addClass("display-none");
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
