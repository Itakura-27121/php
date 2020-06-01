/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global layerForm_loadLayerFcKanriMaster: false */
/*global layerForm_loadLayerChoiceShiiresaki: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_UPDATE_FC_KANRI_MASTER: false */
/*global URL_LOAD_LAYER_FC_KANRI_MASTER: false */
/*global URL_LOAD_LAYER_CHOICE_SHIIRESAKI: false */
/*global URL_GET_SETTING_LIST: false */


/**
 * 「FC管理マスタ」画面用JavaScriptファイル
 *
 * @version  Rev 20.5.21  No.72 FC請求の適格請求書対応（s-1017） 新規作成 by 川村
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} fcSeeKigyoCodeFrom
 * @property {Object} fcSeeKigyoCodeTo
 * @property {Object} fcSeeKigyoName
 * @property {Object} pageLimit
 */

//DateObj
//ＦＣ管理マスタ設定レイヤ編集フラグ
var isModified_layerForm;
//セレクトボックス用のDeferredインタフェース
var dfd_bank;
var dfd_bankBranch;
//選択中FCｼﾞｰ企業情報
var fcSeeKigyoCode = 0;
var fcSeeKigyoName = "";
//企業仕入先マスタ
var isExistSetting = false;
var selectedCalcMethod = "";    //消費税計算方法区分 : 全て一致しない場合、"-1"。マスタが取得できない場合、""。
var selectedHasuShori = "";     //消費税端数処理区分 : 全て一致しない場合、"-1"。マスタが取得できない場合、""。
var isDenpyoUnit = false;       //消費税計算区分 が 全て1:伝票単位 の場合true。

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
            /*--------------------
             * index用アクション呼び出し
             */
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

            /*--------------------
             * loadLayerFcKanriMaster用アクション呼び出し
             */
            case "actionUpdate_loadLayerFcKanriMaster":
                //更新
                asOnClick_updateFcKanriMaster();
                break;
            case "actionResetCriteria_loadLayerFcKanriMaster":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize_loadLayerFcKanriMaster(true);
                }
                break;
            case "actionOpenLayerChoiceShiiresaki":
                //仕入先選択レイヤ表示
                asOnClick_actionOpenLayerChoiceShiiresaki();
                break;

            /*--------------------
             * loadLayerChoiceShiiresaki用アクション呼び出し
             */
            case "actionSelect_loadLayerChoiceShiiresaki":
                //設定
                asOnClick_settingButton();
                break;
            case "loadLayerChoiceShiiresaki_toggleOn":
                //ページ内全選択
                $(layerForm_loadLayerChoiceShiiresaki).find("input.check").prop("checked", true);
                break;
            case "loadLayerChoiceShiiresaki_toggleOff":
                //ページ内全選択解除
                $(layerForm_loadLayerChoiceShiiresaki).find("input.check").prop("checked", false);
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", function () {
        //明細上部から明細下部へセレクトボックスの値を同期
        $("#loadMeisai_bottom_page").val($("#loadMeisai_page").val());
        $("#loadMeisai_bottom_limit").val($("#loadMeisai_limit").val());
        asStartPagination_loadMeisai(this, this.name);
    });
    $(document).on("change", "#loadMeisai_bottom_page, #loadMeisai_bottom_limit", function () {
        //明細下部から明細上部へセレクトボックスの値を同期
        $("#loadMeisai_page").val($("#loadMeisai_bottom_page").val());
        $("#loadMeisai_limit").val($("#loadMeisai_bottom_limit").val());
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit, #loadMeisai_bottom_page, #loadMeisai_bottom_limit", function () {
        this.prevValue = this.value;
    });

    //明細部：リンク押下でFC管理マスタ設定レイヤを表示する
    $(document).on("click", "#meisaiForm span.link-text", function () {
        asOnClick_loadLayerFcKanriMaster(this);
    });

    /*--------------------
     * ＦＣ管理マスタ設定レイヤイベント割り当て
     */
    //ＦＣ管理マスタ設定レイヤ：残高管理
    $(document).on("change", "#layerForm_loadLayerFcKanriMaster input[name=balanceKanri]", asOnChange_balanceKanri);
    //ＦＣ管理マスタ設定レイヤ：請求書出力方法
    $(document).on("change", "#layerForm_loadLayerFcKanriMaster input[name=outputType]", asToggle_taxCalculateUnit);
    //ＦＣ管理マスタ設定レイヤ：請求消費税計算方法
    $(document).on("change", "#layerForm_loadLayerFcKanriMaster input[name=taxCalculateMethod]", asOnChange_taxCalculateMethod);
    //ＦＣ管理マスタ設定レイヤ：請求消費税端数処理
    $(document).on("change", "#layerForm_loadLayerFcKanriMaster input[name=hasuShori]", asToggle_taxCalculateUnit);

    //ＦＣ管理マスタ設定レイヤ：銀行<select>の変更イベント
    $(document).on("change", "#bank", function () {
        aspit.openLoadingWait();
        dfd_bankBranch()
            .fail(function () {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            })
            .always(aspit.closeLoadingWait);
    });

    //ＦＣ管理マスタ設定レイヤ：課金対象仕入先のマウス、キー選択不可
    $(document).on("mousedown mousemove keydown", "#shiiresaki_loadLayerFcKanriMaster", function (event) {
        event.preventDefault();
    });


    //ＦＣ管理マスタ設定レイヤ：編集フラグの有効可
    $(document).on("change", "#layerForm_loadLayerFcKanriMaster input", function () {
        isModified_layerForm = true;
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

    if (!vResetFlg) {
        //検索実行 - 明細表示後に処理待ち画像が非表示になる
        as_loadMeisai(aspit.getFormData(searchForm, null, null));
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
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "FC管理マスタ"))) {
        return false;
    }
    //チェックOK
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
    if (vLayerLevel !== 1) {
        //レイヤが閉じられる前に選択仕入先情報を格納する
        asSet_checkedShiiresaki();
        return true;
    } else if (isModified_layerForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "FC管理マスタ設定"))) {
            return false;
        }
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
    //FCｼﾞｰ企業ｺｰﾄﾞ：コードチェック(最大8桁)・大小比較チェック
    var $fcSeeKigyoCodeFrom = $(searchForm.fcSeeKigyoCodeFrom);
    var $fcSeeKigyoCodeTo = $(searchForm.fcSeeKigyoCodeTo);
    if (!aspit.validateNumericCode1($fcSeeKigyoCodeFrom, "FCｼﾞｰ企業ｺｰﾄﾞ(開始)", 8)) {
        return false;
    }
    if (!aspit.validateNumericCode1($fcSeeKigyoCodeTo, "FCｼﾞｰ企業ｺｰﾄﾞ(終了)", 8)) {
        return false;
    }
    if (!aspit.validateCompareNumeric($fcSeeKigyoCodeFrom, $fcSeeKigyoCodeTo, "FCｼﾞｰ企業ｺｰﾄﾞ")) {
        return false;
    }

    //FCｼﾞｰ企業名称：最大長チェック(最大50桁)
    var $fcSeeKigyoName = $(searchForm.fcSeeKigyoName);
    if ($fcSeeKigyoName.length) {
        if (!aspit.validateMaxLength($fcSeeKigyoName, "FCｼﾞｰ企業名称 ", 50)) {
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
    //コマンドボタンを非表示
    $("#commandUpdateFcKanriMaster").addClass("display-none");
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
            //明細Divを表示
            $("#resultContainer").show();
            //コマンドボタンを表示
            $("#commandUpdateFcKanriMaster").removeClass("display-none");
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

//region loadLayerFcKanriMaster用の関数（FC管理マスタメンテレイヤ）

/**
 * loadLayerFcKanriMasterボタン押下時処理。
 *
 * @param {object} vObj 押下リンクオブジェクト
 */
function asOnClick_loadLayerFcKanriMaster(vObj) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    var data = $(vObj).data();
    var xKigyoCode = data.kigyoCode;
    var xKigyoName = data.kigyoName;
    var xMergeData = [
        {"name": "fcSeeKigyoCode", "value": xKigyoCode},
        {"name": "fcSeeKigyoName", "value": xKigyoName}
    ];

    //グローバル変数に保存
    fcSeeKigyoCode = xKigyoCode;
    fcSeeKigyoName = xKigyoName;

    //レイヤ表示
    as_loadLayerFcKanriMaster(aspit.getFormData(null, xMergeData, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerFcKanriMaster(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerFcKanriMaster"
        , url: URL_LOAD_LAYER_FC_KANRI_MASTER
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            //初期化処理
            asInitialize_loadLayerFcKanriMaster();
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 表示初期処理。
 *
 * TODO:仮実装　後々整備します。
 *
 * @param vResetFlg リセット時のみtrue
 */
function asInitialize_loadLayerFcKanriMaster(vResetFlg) {
    var $bank = $("#bank");
    var $bankBranch = $("#bankBranch");
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネント、セレクトの初期化
        $bank.empty();
        $bankBranch.empty();
        layerForm_loadLayerFcKanriMaster.reset();
    }
    isModified_layerForm = false;

    //クッキー値の適用

    //表示制御
    asOnChange_balanceKanri();
    asOnChange_taxCalculateMethod();
    //選択仕入先の企業仕入先マスタを取得する
    var xGetCurrentSelected = function () {
        var currentSelected = $("#shiiresaki_loadLayerFcKanriMaster").val();
        if (currentSelected) {
            return currentSelected.join(",");
        } else {
            return "";
        }
    };
    var xMergeData = [
        {"name": "fcSeeKigyoCode", "value": fcSeeKigyoCode},
        {"name": "currentSelected", "value": xGetCurrentSelected()}
    ];
    asGet_settingList(aspit.getFormData(null, xMergeData, null));

    if (!vResetFlg) {
        /*--------------------
         * セレクトボックスDeferredインタフェース作成
         */
        //銀行セレクト用
        if ($bank.length) {
            var bankCriteriaFactory = function () {
                return {
                    "defaultValue": $bank.data("defaultValue")
                };
            };
            dfd_bank = aspit.createSelectboxDeferred("bank", "#bank", "code", "name", bankCriteriaFactory, "0", true, [{
                value: "0",
                text: "選択なし"
            }]);
        }
        //銀行支店セレクト用
        if ($bankBranch.length) {
            var bankBranchCriteriaFactory = function () {
                return {
                    "bankCode": $bank.val(),
                    "fixOnly": ($bank.val() === "0"),
                    "defaultValue": $bankBranch.data("defaultValue")
                };
            };
            dfd_bankBranch = aspit.createSelectboxDeferred("bankBranch", "#bankBranch", "code", "name", bankBranchCriteriaFactory, "0", true, [{
                value: "0",
                text: "選択なし"
            }]);
        }
    }

    //セレクトボックス初期化処理
    dfd_bank()
        .then(dfd_bankBranch)
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        })
        .always(aspit.closeLoadingWait);
}

/**
 * 残高管理変更時処理。
 *
 * ・請求書出力方法の表示制御
 *     無 -> どちらも選択可。
 *     有 -> 仕入分とその他を分割して出力を非活性。
 *           一括出力を選択。
 */
function asOnChange_balanceKanri() {
    var $outputType = $("#layerForm_loadLayerFcKanriMaster input[name='outputType']");
    switch ($(layerForm_loadLayerFcKanriMaster.balanceKanri).filter(":checked").val()) {
        case "0":
            //無
            $outputType.eq(1).prop("disabled", false);
            break;
        case "1":
            //有
            $outputType.eq(1).prop("disabled", true);
            $outputType.eq(0).prop("checked", true);
            break;

    }
}

/**
 * 仕入分消費税計算単位の表示制御処理。
 *
 * ・仕入分消費税計算単位の表示制御
 *   以下の条件を全て満たす場合、「伝票単位」を選択可とする。
 *    1.請求対象の全仕入先の『消費税計算方法区分』が、画面：請求消費税計算方法 と一致する
 *    2.請求対象の全仕入先の『消費税端数処理』が、画面：請求消費税端数処理 と一致する
 *    3.請求対象の全仕入先の『消費税計算区分』が、全て"伝票単位"である
 *    4.画面：請求書出力方法 が"仕入分とその他を分割して出力"を選択している
 *
 *   ※請求対象の全仕入先のマスタがない場合、上記の4のみ加味する。
 */
function asToggle_taxCalculateUnit() {
    var $taxCalculateUnit = $("#layerForm_loadLayerFcKanriMaster input[name='taxCalculateUnit']");
    switch ($(layerForm_loadLayerFcKanriMaster.outputType).filter(":checked").val()) {
        case "1":
            //一括出力
            $taxCalculateUnit.eq(1).prop("disabled", true);
            $taxCalculateUnit.eq(0).prop("checked", true);
            break;
        case "2":
            //仕入分とその他を分割して出力
            if (!isExistSetting ||
                isDenpyoUnit &&
                selectedCalcMethod === $(layerForm_loadLayerFcKanriMaster.taxCalculateMethod).filter(":checked").val() &&
                selectedHasuShori === $(layerForm_loadLayerFcKanriMaster.hasuShori).filter(":checked").val()) {
                $taxCalculateUnit.eq(1).prop("disabled", false);
            } else {
                $taxCalculateUnit.eq(1).prop("disabled", true);
                $taxCalculateUnit.eq(0).prop("checked", true);
            }
            break;
    }
}

/**
 * 請求消費税計算方法変更時処理。
 *
 * ・文言「税抜」「税抜」の表示切り替え
 *     ロイヤリティ上限金額
 *     ロイヤリティ下限金額
 *     個別請求->金額
 */
function asOnChange_taxCalculateMethod() {
    var $royaltyMaxKingakuLabel = $("#royaltyMaxKingakuLabel");
    var $royaltyMinKingakuLabel = $("#royaltyMinKingakuLabel");
    var $kingakuLabel = $("#kingakuLabel");
    switch ($(layerForm_loadLayerFcKanriMaster.taxCalculateMethod).filter(":checked").val()) {
        case "1":
            //税抜金額の積み上げ
            $royaltyMaxKingakuLabel.text("(税抜)");
            $royaltyMinKingakuLabel.text("(税抜)");
            $kingakuLabel.text("税抜");
            break;
        case "2":
            //税込金額の積み上げ
            $royaltyMaxKingakuLabel.text("(税込)");
            $royaltyMinKingakuLabel.text("(税込)");
            $kingakuLabel.text("税込");
            break;
    }
    //仕入分消費税計算単位の表示制御
    asToggle_taxCalculateUnit();
}

/**
 * 設定変更ボタン押下時処理。
 */
function asOnClick_actionOpenLayerChoiceShiiresaki() {
    var xGetCurrentSelected = function () {
        var currentSelected = $("#shiiresaki_loadLayerFcKanriMaster").val();
        if (currentSelected) {
            return currentSelected.join(",");
        } else {
            return "";
        }
    };
    var xMergeData = [
        {"name": "fcSeeKigyoCode", "value": fcSeeKigyoCode},
        {"name": "fcSeeKigyoName", "value": fcSeeKigyoName},
        {"name": "currentSelected", "value": xGetCurrentSelected()}
    ];
    //仕入先選択レイヤ表示
    as_actionOpenLayerChoiceShiiresaki(aspit.getFormData(null, xMergeData, null));
}

/**
 * 課金対象仕入先選択レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_actionOpenLayerChoiceShiiresaki(vData) {
    var xLayerLevel = 2;
    //処理待ち画像表示
    aspit.openLoadingWait();
    $("#layerLevel2Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container"
        , name: "as_actionOpenLayerChoiceShiiresaki"
        , url: URL_LOAD_LAYER_CHOICE_SHIIRESAKI
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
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

//endregion

//region updateFcKanriMaster用の関数（更新処理）

/**
 * updateFcKanriMasterボタン押下時処理。
 */
function asOnClick_updateFcKanriMaster() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateFcKanriMaster()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_layerForm = false;

    //未選択仕入先の取得
    var xGetCurrentNotSelected = function () {
        var $select = $("#shiiresaki_loadLayerFcKanriMaster");
        var xSelected = $select.val();
        var xNotSelected = [];
        $select.find("option").each(function () {
            if ($.inArray(this.value, xSelected) < 0) {
                xNotSelected.push(this.value);
            }
        });
        if (xNotSelected) {
            return xNotSelected.join(",");
        } else {
            return "";
        }
    };
    var xMergeData = [
        {"name": "fcOwnerKigyoCode", "value": fcSeeKigyoCode},
        {"name": "currentNotSelected", "value": xGetCurrentNotSelected}
    ];
    //更新実行
    as_updateFcKanriMaster(aspit.getFormData(layerForm_loadLayerFcKanriMaster, xMergeData, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateFcKanriMaster() {
    if (!afValidate_loadLayerFcKanriMaster()) {
        return false;
    }
    //チェックOK
    return true;
}


/**
 * レイヤフォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadLayerFcKanriMaster() {
    //var $obj;
    // //コード：コードチェック(最大8桁)
    // $obj = $("#code_loadLayerFcKanriMaster");
    // if (!aspit.validateNotEmpty($obj, "コード")) {
    //     return false;
    // }
    // if (!aspit.validateNumericCode1($obj, "コード", 8)) {
    //     return false;
    // }
    //
    // //名称：最大長チェック(最大30桁)
    // $obj = $("#name_loadLayerFcKanriMaster");
    // if (!aspit.validateMaxLength($obj, "名称", 30)) {
    //     return false;
    // }
    //
    // //数量：数値チェック(整数8桁・最小値・最大値)
    // $obj = $("#amount_loadLayerFcKanriMaster");
    // if (!aspit.validateNotEmpty($obj, "数量")) {
    //     return false;
    // }
    // if (!aspit.validateNumeric($obj, "数量", 8, 0, minAmount, maxAmount)) {
    //     return false;
    // }
    //
    // //倍率：数値チェック(整数4桁,小数3桁)
    // $obj = $("#rate_loadLayerFcKanriMaster");
    // if (!aspit.validateNotEmpty($obj, "倍率")) {
    //     return false;
    // }
    // if (!aspit.validateNumeric($obj, "倍率", 4, 3)) {
    //     return false;
    // }
    //
    // //ファイル名：最大長チェック(最大100桁)
    // $obj = $("#fileName_loadLayerFcKanriMaster");
    // if (!aspit.validateFileName($obj, "ファイル名", 100)) {
    //     return false;
    // }

    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateFcKanriMaster(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateFcKanriMaster").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateFcKanriMaster"
        , url: URL_UPDATE_FC_KANRI_MASTER
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadLayerChoiceShiiresaki用の関数
//選択／未選択仕入先情報
var checkedList = [];

/**
 * 選択仕入先情報の格納処理
 *
 */
function asSet_checkedShiiresaki() {
    checkedList = [];
    $("#layerForm_loadLayerChoiceShiiresaki input.check").each(function () {
        if (this.checked) {
            checkedList.push($(this).data("shiiresakiCode"));
        }
    });
}

/**
 * 設定ボタン押下時処理
 *
 */
function asOnClick_settingButton() {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //選択仕入先のセレクト
    var $option = $("#shiiresaki_loadLayerFcKanriMaster option");
    $option.each(function () {
        var $this = $(this);
        var xValue = +$this.val();
        if (this.selected) {
            if (jQuery.inArray(xValue, checkedList) < 0) {
                $this.prop("selected", false);
            }
        } else {
            if (jQuery.inArray(xValue, checkedList) > -1) {
                $this.prop("selected", true);
            }
        }
    });
    isModified_layerForm = true;

    //選択仕入先の企業仕入先マスタを取得する
    var xGetCurrentSelected = function () {
        if (checkedList) {
            return checkedList.join(",");
        } else {
            return "";
        }
    };
    var xMergeData = [
        {"name": "fcSeeKigyoCode", "value": fcSeeKigyoCode},
        {"name": "currentSelected", "value": xGetCurrentSelected()}
    ];
    asGet_settingList(aspit.getFormData(null, xMergeData, null));
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 設定リスト取得処理。
 *
 */
function asGet_settingList(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asGet_settingList"
        , url: URL_GET_SETTING_LIST
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {bool} isExistSetting
             * @property {string} calcMethod
             * @property {string} hasuShori
             * @property {bool} isDenpyoUnit
             */
            asShowMainMessage(json.resultMessage);
            isExistSetting = json.isExistSetting;
            selectedCalcMethod = json.calcMethod;
            selectedHasuShori = json.hasuShori;
            isDenpyoUnit = json.isDenpyoUnit;
            //仕入分消費税計算単位の表示制御
            asToggle_taxCalculateUnit();
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
        }
    });
}

//endregion
