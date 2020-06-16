/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global scrollForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_MEISAI_FOR_APPEND: false */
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


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。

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
 * @property {Object} showShokuzaiCode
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
                asOnClick_kickExePreview();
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
                asOnClick_loadMeisai();
                break;
            case "loadMeisai_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "prev");
                break;
            case "loadMeisai_next":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "next");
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
            return {};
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
                "kigyoCode": kigyoCode
            };
        };
        dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての店舗"
        }]);
    } else {
        dfd_kigyo = aspit.createDummyDeferred();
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
            "fixOnly": tenpoCode === 0
        };
    };
    dfd_bumon = aspit.createSelectboxDeferred("bumon", "#bumon", "name", "name", bumonCriteriaFactory, "0", false, [{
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
                "summaryKubun": "0"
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
                "tenpoCode": tenpoCode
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
    //明細部：？？？？？<select>の変更イベント
    // $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", function () {
    //     asStartPagination_loadMeisai(this, this.name);
    // });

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
    $(searchForm.showShokuzaiCode).val([aspit.loadCookie("showShokuzaiCode", 0)]);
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

    //クッキー値保存
    aspit.saveCookie("dataKubun", $(searchForm.dataKubun).filter(":checked").val());
    aspit.saveCookie("showHacchuComment", $(searchForm.showHacchuComment).is(":checked") ? 1: 0);
    aspit.saveCookie("unitKubun", $(searchForm.unitKubun).filter(":checked").val());
    aspit.saveCookie("showShokuzaiCode", $(searchForm.showShokuzaiCode).filter(":checked").val());
    aspit.saveCookie("meisaiDataKubun", $(searchForm.meisaiDataKubun).filter(":checked").val());
    aspit.saveCookie("targetDateRange", $(searchForm.targetDateRange).val());

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //基点納品日：日付妥当性チェック
    if (!aspit.validateDateByPrefix("targetDateFrom", "基点" + NOUHIN_DATE_LABEL, true)) {
        return false;
    }
    //出力順チェック：数量の場合「食材コード」必須
    if ($(searchForm.meisaiDataKubun).val() === "1" && !$(searchForm.showHacchuComment).is(":checked")) {
        if (EXCLUDE_SHOKUZAI_LIST.indexOf($(searchForm.sortOrder_normal).val()) >= 0){
            alert("表示内容が数量の場合、\n食材コードを含む出力順を選択してください。");
            return false;
        }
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
    var xPrevValue = vObj.prevValue;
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
    var $obj;
    var detailCount = $("#detailCount").val() - 0;
    var xIdx;
    for (xIdx = 0; xIdx < detailCount; xIdx++) {
        //名称：最大長チェック(最大30桁)
        $obj = $("#name_" + xIdx);
        if (!aspit.validateMaxLength($obj, "名称", 30)) {
            return false;
        }

        //数量：数値チェック(整数8桁・最小値・最大値)
        $obj = $("#amount_" + xIdx);
        if (!aspit.validateNotEmpty($obj, "数量")) {
            return false;
        }
        if (!aspit.validateNumeric($obj, "数量", 8, 0, minAmount, maxAmount)) {
            return false;
        }

        //倍率：数値チェック(整数4桁,小数3桁)
        $obj = $("#rate_" + xIdx);
        if (!aspit.validateNotEmpty($obj, "倍率")) {
            return false;
        }
        if (!aspit.validateNumeric($obj, "倍率", 4, 3)) {
            return false;
        }

        //ファイル名：最大長チェック(最大100桁)
        $obj = $("#fileName_" + xIdx);
        if (!aspit.validateFileName($obj, "ファイル名", 100)) {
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
 */
function as_loadMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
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
            //TODO: 必要ならば、コマンドボタンを表示
            //$("#commandUpdate").removeClass("display-none");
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
            if ($(document).height() - $window.height() <= $window.scrollTop()) {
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

//region kickExeCreateWork用の関数（ワーク生成用Exe起動）

/**
 * kickExeCreateWorkボタン押下時処理。
 */
function asOnClick_kickExeCreateWork() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_kickExeCreateWork() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 入力内容を検証する
    //if (!afValidate_kickExeCreateWork()) {
    //    return;
    //}
    if (!confirm(getAspitMessage(CODE_CONFIRM_INSERT))) {
        return;
    }

    //Exe起動処理要求
    as_kickExeCreateWork(aspit.getFormData(searchForm, null, null));
}

/**
 * 登録実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_kickExeCreateWork(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_kickExeCreateWork"
        , url: URL_KICK_EXE_CREATE_WORK
        , data: vData
        , success: function (json) { // 正常系処理
            //履歴レイヤ表示
            as_loadHistoryLayer(aspit.getFormData(null, null, null), true);
            // 待ち合わせ（初回は10秒）
            setTimeout(function () {
                as_wait_kickExeCreateWork(json);
            }, 10000);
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

//region waitCreateWork用の関数（ワーク生成待ち合わせ処理）

/**
 * waitCreateWorkの処理。
 *
 * ※帳票待ち合わせのサンプル。
 * ※このサンプルはpreviewCreateWorkが定義されていない場合、呼び出されません。
 *
 * @param {Object} jsonOfPdf
 * @typedef {Object} jsonOfPdf
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} batchId
 * @property {string} fileName
 */
function as_waitCreateWork(jsonOfPdf) {
    if (jsonOfPdf.resultCode === CODE_SUCCESSFUL) {
        //待ち合わせ
        var xMergeData = [
            {"name": "batchId", "value": jsonOfPdf.batchId}
            ,
            {"name": "fileName", "value": jsonOfPdf.fileName}
        ];
        var xData = aspit.getFormData(null, xMergeData, null);
        aspit.ajaxJSON({
            name: "asWaitPdf"
            , url: URL_WAIT_CREATE_WORK
            , data: xData
            , success: function (json) { // 正常系処理
                switch (json.resultCode) {
                    case CODE_SUCCESSFUL:
                        aspit.showPdf(jsonOfPdf.fileName, "納品明細書");
                        aspit.closeLoadingWait();
                        break;
                    case CODE_PROCESSING:
                        //待ち合わせ続行
                        window.setTimeout(function () {
                            as_waitCreateWork(jsonOfPdf);
                        }, 5000);
                        break;
                    default:
                        //エラー
                        asShowMainMessage(json.resultMessage);
                        //処理待ち画像非表示化
                        aspit.closeLoadingWait();
                        break;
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

//region kickExePreview用の関数（帳票生成用Exe起動）

/**
 * kickExePreviewボタン押下時処理。
 */
function asOnClick_kickExePreview() {
    //入力内容を検証する
    if (!afValidate_kickExePreview()) {
        return;
    }

    //TODO: 必要な場合は検索条件の名称を<input type="hidden">に埋め込むと良い

    //プレビュー用Exe起動処理要求
    as_kickExePreview(aspit.getFormData(searchForm, null, null));
}

/**
 * プレビュー用の条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_kickExePreview() {
    if (!afValidate_loadMeisai()) {
        return false;
    }
    //チェックOK
    return true;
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
 * ※このサンプルはkickExePreviewが定義されていない場合、呼び出されません。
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
                    //TODO: 必要ならば処理ステータス表示の更新
                    if (json.status > 0) {
                        $("#shoriStatusPreview_" + jsonOfWaiting.shoriId).text("処理中(" + json.status + "/5)");
                    }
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
    //TODO: 以下はレイヤレベル１の場合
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
            //初期表示タブを指定
            asSwitch_loadHistoryLayer_tab(open);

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
 * 履歴レイヤのタブ押下時処理。
 *
 * @param {object} obj 押下されたタブのオブジェクト
 */
function asOnClick_loadHistoryLayer_tab(obj) {
    asSwitch_loadHistoryLayer_tab($(obj).data("tabType"));
}

/**
 * 履歴レイヤのタブ切り替え処理。
 *
 * @param {string} open "download" or "upload" or "preview"
 */
function asSwitch_loadHistoryLayer_tab(open) {
    var $criteriaTab_download = $("#criteriaTab_download");
    var $criteriaTab_upload = $("#criteriaTab_upload");
    var $criteriaTab_preview = $("#criteriaTab_preview");
    var $criteriaTabContent_download = $("#criteriaTabContent_download");
    var $criteriaTabContent_upload = $("#criteriaTabContent_upload");
    var $criteriaTabContent_preview = $("#criteriaTabContent_preview");
    switch (open) {
        case "download":
            //ダウンロード
            $criteriaTab_download.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_upload.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_preview.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_download.removeClass("display-none");
            $criteriaTabContent_upload.addClass("display-none");
            $criteriaTabContent_preview.addClass("display-none");
            break;
        case "upload":
            //アップロード
            $criteriaTab_upload.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_download.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_preview.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_upload.removeClass("display-none");
            $criteriaTabContent_download.addClass("display-none");
            $criteriaTabContent_preview.addClass("display-none");
            break;
        case "preview":
            //帳票
            $criteriaTab_preview.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_upload.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_download.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_preview.removeClass("display-none");
            $criteriaTabContent_upload.addClass("display-none");
            $criteriaTabContent_download.addClass("display-none");
            break;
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
