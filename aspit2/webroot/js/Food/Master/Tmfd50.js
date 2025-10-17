/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global layerForm_loadLayerFcKanriMaster: false */
/*global layerForm_loadLayerChoiceShiiresaki: false */
/*global layerForm_loadLayerFcTenpoList: false */
/*global layerForm_loadLayerFcKanriMasterFcTenpoConfig: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_UPDATE_FC_KANRI_MASTER: false */
/*global URL_UPDATE_FC_KANRI_MASTER_FC_TENPO_CONFIG: false */
/*global URL_DELETE_FC_KANRI_MASTER_FC_TENPO_CONFIG: false */
/*global URL_LOAD_LAYER_FC_KANRI_MASTER: false */
/*global URL_LOAD_LAYER_FC_TENPO_LIST: false */
/*global URL_LOAD_LAYER_FC_KANRI_MASTER_FC_TENPO_CONFIG: false */
/*global URL_LOAD_LAYER_CHOICE_SHIIRESAKI: false */
/*global URL_GET_SETTING_LIST: false */
/*global URL_LOAD_LAYER_IMAGE: false */
/*global URL_UPLOAD_FILE: false */
/*global URL_DELETE_FILE: false */
/*global LIMIT_FILENAME_LENGTH: false */


/**
 * 「FC管理マスタ」画面用JavaScriptファイル
 *
 * @version  Rev 23.6.16  No.72 FC請求の適格請求書対応（s-1017） 新規作成 by 鷺山
 * @version  Rev 24.1.22  V2A9-862 FC請求の適格請求書対応（２次）（s-1264）by 阿部
 * @version  Rev 25.6.30  V2A9-1188 FC請求書への印影登録（s-1403） by 高柳
 * @version  Rev 25.10.17  help-14650 印影アップロード後に請求書発行エラー by 高柳
 */

/**
 * FC管理マスタメンテレイヤの要素定義
 *
 * @typedef {Object} layerForm_loadLayerFcKanriMaster
 * @property {Object} seikyuOutputUnit
 */


let isModified_layerForm;
let isModified_layerFormFcTenpoConfig;
//セレクトボックス用のDeferredインタフェース
let dfd_bank;
let dfd_bankBranch;
//選択中FCｼﾞｰ企業情報
let fcSeeKigyoCode = 0;
let fcSeeKigyoName = "";
//選択中FCｼﾞｰ店舗情報
let fcSeeTenpoCode = 0;
//企業仕入先マスタ
let isExistSetting = false;     //企業仕入先マスタが存在する場合True。
let selectedCalcMethod = "";    //消費税計算方法区分 : 全て一致しない場合、"-1"。マスタが取得できない場合、""。
let selectedHasuShori = "";     //消費税端数処理区分 : 全て一致しない場合、"-1"。マスタが取得できない場合、""。
let isDenpyoUnit = false;       //消費税計算区分 が 全て1:伝票単位 の場合True。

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
            case "commandUploadSealImpression":
                //画像登録レイヤ表示
                asOnClick_loadImageLayer();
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
            case "actionSearchBank":
            case "actionSearchBankBranch":
                //銀行検索ボタン
                asOnClick_actionSearchBank(this);
                break;
            case "actionOpenLayerFcTenpoList":
                //店舗一覧レイヤ表示
                asOnClick_actionOpenLayerFcTenpoList(this);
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

            case "loadLayerFcTenpoList_first":
                //ページネーション処理（明細部）
                asStartPagination_loadLayerFcTenpoList(this, "first");
                break;
            case "loadLayerFcTenpoList_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadLayerFcTenpoList(this, "prev");
                break;
            case "loadLayerFcTenpoList_next":
                //ページネーション処理（明細部）
                asStartPagination_loadLayerFcTenpoList(this, "next");
                break;
            case "loadLayerFcTenpoList_last":
                //ページネーション処理（明細部）
                asStartPagination_loadLayerFcTenpoList(this, "last");
                break;

            case "actionDelete_loadLayerFcKanriMasterFcTenpoConfig":
                //削除（FC管理マスタ個別請求_店舗設定レイヤ）
                asOnClick_deleteFcKanriMasterFcTenpoConfig();
                break;
            case "actionUpdate_loadLayerFcKanriMasterFcTenpoConfig":
                //更新（FC管理マスタ個別請求_店舗設定レイヤ）
                asOnClick_updateFcKanriMasterFcTenpoConfig();
                break;
            case "actionResetCriteria_loadLayerFcKanriMasterFcTenpoConfig":
                //入力リセット（FC管理マスタ個別請求_店舗設定レイヤ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize_loadLayerFcKanriMasterFcTenpoConfig(true);
                }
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
    $(document).on("change", "#layerForm_loadLayerFcKanriMaster input[name=seikyuOutputUnit]", asOnChange_seikyuOutputUnit);
    //ＦＣ管理マスタ設定レイヤ：残高管理
    $(document).on("change", "#layerForm_loadLayerFcKanriMaster input[name=balanceKanri]", asOnChange_balanceKanri);
    //ＦＣ管理マスタ設定レイヤ：請求書出力方法
    $(document).on("change", "#layerForm_loadLayerFcKanriMaster input[name=outputType]", asToggle_taxCalculateUnit);
    //ＦＣ管理マスタ設定レイヤ：請求消費税計算方法
    $(document).on("change", "#layerForm_loadLayerFcKanriMaster input[name=taxCalculateMethod]", asOnChange_taxCalculateMethod);
    //ＦＣ管理マスタ設定レイヤ：請求消費税端数処理
    $(document).on("change", "#layerForm_loadLayerFcKanriMaster input[name=hasuShori]", asToggle_taxCalculateUnit);

    //ＦＣ管理マスタ設定レイヤ：ロイヤリティ掛率
    $(document).on("change", "#layerForm_loadLayerFcKanriMaster input.text-rate", function () {
        asOnChange_royaltyRate(this);
    });
    //ＦＣ管理マスタ設定レイヤ：ロイヤリティ上限金額、ロイヤリティ上限金額、金額
    $(document).on("change", "#layerForm_loadLayerFcKanriMaster input.text-kingaku", function () {
        asOnChange_kingaku(this);
    });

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
    $(document).on("change", "#layerForm_loadLayerFcKanriMaster input ,#layerForm_loadLayerFcKanriMaster select", function () {
        isModified_layerForm = true;
    });

    //ソフトウェアキーボードの紐付け
    if (!aspit.isPc()) {
        let $label;
        let $hidden;
        $label = $("#fcSeeKigyoCodeFrom_div");
        $hidden = $("#fcSeeKigyoCodeFrom");
        if (!aspit.bindInputNumber($label, $hidden, "FCｼﾞｰ企業ｺｰﾄﾞFrom", 8, 0)) {
            aspit.log("FCｼﾞｰ企業ｺｰﾄﾞFromの紐づけ失敗");
        }
        $label = $("#fcSeeKigyoCodeTo_div");
        $hidden = $("#fcSeeKigyoCodeTo");
        if (!aspit.bindInputNumber($label, $hidden, "FCｼﾞｰ企業ｺｰﾄﾞTo", 8, 0)) {
            aspit.log("FCｼﾞｰ企業ｺｰﾄﾞToの紐づけ失敗");
        }
    }


    /*--------------------
     * 店舗一覧レイヤイベント割り当て
     */

    //明細部：リンク押下でFC管理マスタ設定レイヤを表示する
    $(document).on("click", "#layerForm_loadLayerFcTenpoList span.link-text", function () {
        asOnClick_loadLayerFcKanriMasterFcTenpoConfig(this);
    });
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadLayerFcTenpoList_page, #loadLayerFcTenpoList_limit", function () {
        asStartPagination_loadLayerFcTenpoList(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadLayerFcTenpoList_page, #loadLayerFcTenpoList_limit", function () {
        this.prevValue = this.value;
    });

    /*--------------------
    * FC管理マスタ個別請求_店舗設定レイヤイベント割り当て
    */
    //ＦＣ管理マスタ設定レイヤ：請求書情報設定使用区分
    $(document).on("change", "#layerForm_loadLayerFcKanriMasterFcTenpoConfig input[name=seikyuInfoUseOptions]", asOnChange_seikyuInfoUseOptions);
    //ＦＣ管理マスタ設定レイヤ：ロイヤリティ設定使用区分
    $(document).on("change", "#layerForm_loadLayerFcKanriMasterFcTenpoConfig input[name=royaltyUseOptions]", asOnChange_royaltyUseOptions);
    //ＦＣ管理マスタ設定レイヤ：個別請求設定使用区分
    $(document).on("change", "#layerForm_loadLayerFcKanriMasterFcTenpoConfig input[name=eachSeikyuSettingUseOptions]", asOnChange_eachSeikyuSettingUseOptions);


    //FC管理マスタ個別請求_店舗設定レイヤ：ロイヤリティ掛率
    $(document).on("change", "#layerForm_loadLayerFcKanriMasterFcTenpoConfig input.text-rate", function () {
        asOnChange_royaltyRate(this);
    });
    //FC管理マスタ個別請求_店舗設定レイヤ：ロイヤリティ上限金額、ロイヤリティ上限金額、金額
    $(document).on("change", "#layerForm_loadLayerFcKanriMasterFcTenpoConfig input.text-kingaku", function () {
        asOnChange_kingaku(this);
    });
    $(document).on("change", "#layerForm_loadLayerFcKanriMasterFcTenpoConfig input ,#layerForm_loadLayerFcKanriMasterFcTenpoConfig select", function () {
        isModified_layerFormFcTenpoConfig = true;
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
 * レイヤを非表示にする前に呼び出される処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @param vLayerLevel レイヤ階層値。１～３。
 * @returns {boolean} レイヤを非表示にする場合true、false時は中断
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    if (vLayerLevel === 1) {
        if (isModified_layerForm) {
            if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "FC管理マスタ設定"))) {
                return false;
            }
        }
    }
    if (vLayerLevel === 3) {
        if (isModified_layerFormFcTenpoConfig) {
            if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "FC管理マスタ店舗設定"))) {
                return false;
            }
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
    let $fcSeeKigyoCodeFrom = $(searchForm.fcSeeKigyoCodeFrom);
    let $fcSeeKigyoCodeTo = $(searchForm.fcSeeKigyoCodeTo);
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
    let $fcSeeKigyoName = $(searchForm.fcSeeKigyoName);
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
    let xPrevValue = vObj.prevValue;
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
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * ・loadLayerFcKanriMaster用
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage_loadLayerFcKanriMaster(vMessage) {
    $("#messageText_loadLayerFcKanriMaster").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerFcKanriMaster").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * ・loadLayerFcKanriMaster用
 */
function asHideMainMessage_loadLayerFcKanriMaster() {
    $("#messageText_loadLayerFcKanriMaster").empty();
    $("#messageContainer_loadLayerFcKanriMaster").addClass("display-none");
}

/**
 * loadLayerFcKanriMasterボタン押下時処理。
 *
 * @param {object} vObj 押下オブジェクト
 */
function asOnClick_loadLayerFcKanriMaster(vObj) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    let data = $(vObj).data();
    let xKigyoCode = data.kigyoCode;
    let xKigyoName = data.kigyoName;
    let xMergeData = [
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
    let xLayerLevel = 1;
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
            const resultCode = +$("#resultCode_loadLayerFcKanriMaster").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);
                //初期化処理
                asInitialize_loadLayerFcKanriMaster();
            } else {
                //レイヤをクリア
                aspit.closeLayer(xLayerLevel);
                switch (resultCode) {
                    case CODE_SQL_TIMEOUT:
                        asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
                        break;
                    case CODE_DB_ERROR:
                        asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                        break;
                    case CODE_NO_RECORD:
                        asShowMainMessage("仕入先関連マスタに必要なデータが存在しませんでした。");
                        break;
                }
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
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
 * @param vResetFlg リセット時のみtrue
 */
function asInitialize_loadLayerFcKanriMaster(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネント、セレクトの初期化
        $("#bank").empty();
        $("#bankBranch").empty();
        layerForm_loadLayerFcKanriMaster.reset();
    }

    //表示制御
    asOnChange_seikyuOutputUnit();
    asOnChange_balanceKanri();
    asOnChange_taxCalculateMethod();

    //選択仕入先の企業仕入先マスタを取得する
    let xGetCurrentSelected = function () {
        let currentSelected = $("#shiiresaki_loadLayerFcKanriMaster").val();
        if (currentSelected) {
            return currentSelected.join(",");
        } else {
            return "";
        }
    };
    let xMergeData = [
        {"name": "fcSeeKigyoCode", "value": fcSeeKigyoCode},
        {"name": "currentSelected", "value": xGetCurrentSelected()}
    ];
    asGet_settingList(aspit.getFormData(null, xMergeData, null));

    if (!vResetFlg) {
        //イベント割り当て
        as_addEventListener_loadLayerFcKanriMaster();
        //Deferred生成
        as_createSelectboxDeferred_loadLayerFcKanriMaster();
        //ソフトウェアキーボードの紐付け
        as_bindInputNumber_loadLayerFcKanriMaster();
    }
    isModified_layerForm = false;

    //セレクトボックス初期化処理
    dfd_bank()
        .then(dfd_bankBranch)
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        })
        .always(aspit.closeLoadingWait);
}

/**
 * イベント割り当て処理
 *
 * loadLayerFcKanriMaster用
 */
function as_addEventListener_loadLayerFcKanriMaster() {
    if (!aspit.isPc()) {
        /*--------------------
        * ＦＣ管理マスタ設定レイヤイベント割り当て
        */
        //ＦＣ管理マスタ設定レイヤ：仕入先：タップイベント無効
        document.querySelector("#shiiresaki_loadLayerFcKanriMaster").addEventListener("touchstart", function (event) {
            event.preventDefault();
        }, {passive: false});
        document.querySelector("#shiiresaki_loadLayerFcKanriMaster").addEventListener("touchend", function (event) {
            event.preventDefault();
        }, {passive: false});
    }
}

/**
 * セレクト用Deferredの作成処理
 *
 * loadLayerFcKanriMaster用
 */
function as_createSelectboxDeferred_loadLayerFcKanriMaster() {
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    let $bank = $("#bank");
    let $bankBranch = $("#bankBranch");
    //銀行セレクト用
    if ($bank.length) {
        let bankCriteriaFactory = function () {
            return {
                "defaultValue": $bank.data("defaultValue")
            };
        };
        dfd_bank = aspit.createSelectboxDeferred("bank", "#bank", "code", "name", bankCriteriaFactory, "0", false, [{
            value: "0",
            text: "選択なし"
        }]);
    }
    //銀行支店セレクト用
    if ($bankBranch.length) {
        let bankBranchCriteriaFactory = function () {
            return {
                "bankCode": $bank.val(),
                "fixOnly": ($bank.val() === "0"),
                "defaultValue": $bankBranch.data("defaultValue")
            };
        };
        dfd_bankBranch = aspit.createSelectboxDeferred("bankBranch", "#bankBranch", "code", "name", bankBranchCriteriaFactory, "0", false, [{
            value: "0",
            text: "選択なし"
        }]);
    }
}

/**
 * ソフトウェアキーボードの紐付け処理
 *
 * loadLayerFcKanriMaster用
 */
function as_bindInputNumber_loadLayerFcKanriMaster() {
    if (!aspit.isPc()) {
        let $label;
        let $hidden;

        $label = $("#tradeSakiBankText_loadLayerFcKanriMaster_div");
        $hidden = $("#tradeSakiBankText_loadLayerFcKanriMaster");
        if (!aspit.bindInputNumber($label, $hidden, "取引先銀行", 4, 0)) {
            aspit.log("取引先銀行の紐づけ失敗");
        }

        $label = $("#tradeSakiBankBranchText_loadLayerFcKanriMaster_div");
        $hidden = $("#tradeSakiBankBranchText_loadLayerFcKanriMaster");
        if (!aspit.bindInputNumber($label, $hidden, "取引先銀行支店", 4, 0)) {
            aspit.log("取引先銀行支店の紐づけ失敗");
        }

        $label = $("#accountNumber_loadLayerFcKanriMaster_div");
        $hidden = $("#accountNumber_loadLayerFcKanriMaster");
        if (!aspit.bindInputNumber($label, $hidden, "口座番号", 7, 0)) {
            aspit.log("口座番号の紐づけ失敗");
        }

        $label = $("#royaltyRate_loadLayerFcKanriMaster_div");
        $hidden = $("#royaltyRate_loadLayerFcKanriMaster");
        if (!aspit.bindInputNumber($label, $hidden, "ロイヤリティ掛率", 4, 1, false, function () {
            $("#royaltyRate_loadLayerFcKanriMaster").change();
        })) {
            aspit.log("ロイヤリティ掛率の紐づけ失敗");
        }

        $label = $("#royaltyMaxKingaku_loadLayerFcKanriMaster_div");
        $hidden = $("#royaltyMaxKingaku_loadLayerFcKanriMaster");
        if (!aspit.bindInputNumber($label, $hidden, "ロイヤリティ上限金額", 10, 0, false, function () {
            $("#royaltyMaxKingaku_loadLayerFcKanriMaster").change();
        })) {
            aspit.log("ロイヤリティ上限金額の紐づけ失敗");
        }
        //生成関数の中でカンマが除去されてしまうため、一度更新処理を発火する
        $hidden.change();

        $label = $("#royaltyMinKingaku_loadLayerFcKanriMaster_div");
        $hidden = $("#royaltyMinKingaku_loadLayerFcKanriMaster");
        if (!aspit.bindInputNumber($label, $hidden, "ロイヤリティ下限金額", 10, 0, false, function () {
            $("#royaltyMinKingaku_loadLayerFcKanriMaster").change();
        })) {
            aspit.log("ロイヤリティ下限金額の紐づけ失敗");
        }
        //生成関数の中でカンマが除去されてしまうため、一度更新処理を発火する
        $hidden.change();

        //個別請求
        let xBindInputNumber = function (vIdx) {
            $label = $("#kingaku_loadLayerFcKanriMaster_" + vIdx + "_div");
            $hidden = $("#kingaku_loadLayerFcKanriMaster_" + vIdx);
            if (!aspit.bindInputNumber($label, $hidden, "金額" + vIdx, 10, 0, false,
                function () {
                    $("#kingaku_loadLayerFcKanriMaster_" + vIdx).change();
                }
            )) {
                aspit.log("金額" + vIdx + "の紐づけ失敗");
            }
        };
        for (let xIdx = 1; xIdx <= 10; xIdx++) {
            xBindInputNumber(xIdx);
            //生成関数の中でカンマが除去されてしまうため、一度更新処理を発火する
            $hidden.change();
        }
    }
}

/**
 * 請求書出力単位変更時処理。
 *
 * ・店舗設定ボタンの表示制御
 * ・残高管理の表示制御
 * ・合計出力単位の表示制御
 * ・改頁条件の表示制御
 * ・発生単位の表示制御
 */
function asOnChange_seikyuOutputUnit() {
    const $actionOpenLayerFcTenpoList = $("#actionOpenLayerFcTenpoList");
    const $balanceKanri = $("#layerForm_loadLayerFcKanriMaster input[name='balanceKanri']");
    const $sumOutputUnitTenpo = $("#layerForm_loadLayerFcKanriMaster input[name='sumOutputUnit_tenpo']");
    const $pageBreakTenpo = $("#layerForm_loadLayerFcKanriMaster input[name='pageBreak_tenpo']");
    const $seikyuOutputUnit = $("#layerForm_loadLayerFcKanriMaster input[name='seikyuOutputUnit']");

    switch ($seikyuOutputUnit.filter(":checked").val()) {
        case "0":
            //企業単位
            //店舗設定ボタン
            $actionOpenLayerFcTenpoList.prop("disabled", true);
            //残高管理
            $balanceKanri.prop("disabled", false);
            //合計出力単位_店舗
            $sumOutputUnitTenpo.prop("disabled", false);
            //改頁条件_店舗
            $pageBreakTenpo.prop("disabled", false);
            //発生単位
            asSelect_OccurUnit($seikyuOutputUnit.filter(":checked").val());

            break;
        case "1":
            //店舗単位
            $actionOpenLayerFcTenpoList.prop("disabled", false);
            //残高管理
            $balanceKanri.eq(0).prop("disabled", true);
            $balanceKanri.eq(1).prop("checked", true);
            //合計出力単位_店舗
            $sumOutputUnitTenpo.prop("disabled", true);
            $sumOutputUnitTenpo.prop("checked", false);
            //改頁条件_店舗
            $pageBreakTenpo.prop("disabled", true);
            $pageBreakTenpo.prop("checked", false);

            $("#criteriaTable_loadLayerFcKanriMaster .occur-unit").each(function (index, element) {
                if ($(element).val() === "1" || $(element).val() === "3") {
                    if (confirm("企業単位設定で\n" +
                        "個別請求が設定されています。\n" +
                        "「日」「月」単位で設定された請求項目は\n" +
                        "削除されますが、よろしいでしょうか？")) {

                        //「日」「月」単位で設定された請求項目のクリア
                        asDelete_KigyoSeikyu();
                        //発生単位
                        asSelect_OccurUnit($seikyuOutputUnit.filter(":checked").val());

                        return false;
                    } else {
                        //請求書出力単位
                        $seikyuOutputUnit.eq(0).prop("checked", true);
                        $seikyuOutputUnit.change();
                        return false;
                    }
                }
            });
            //発生単位
            asSelect_OccurUnit($seikyuOutputUnit.filter(":checked").val());

            break;
    }
}

/**
 * 発生単位が「日」「月」単位で設定された請求項目のクリア
 */
function asDelete_KigyoSeikyu() {
    for (let i = 1; i <= 10; i++) {
        let $occurUnit = $("#occurUnit_loadLayerFcKanriMaster_" + i).val();
        if ($occurUnit === "1" || $occurUnit === "3") {
            $("#columnName_loadLayerFcKanriMaster_" + i).val("");
            $("#kingaku_loadLayerFcKanriMaster_" + i).val("");
            $("#seikyuKubun_loadLayerFcKanriMaster_" + i).val("0");
            $("#meisaiKubun_loadLayerFcKanriMaster_" + i).val("0");
            $("#taxRateKubun_loadLayerFcKanriMaster_" + i).val("0");
        }
    }
}

/**
 * 請求書出力単位によって発生単位セレクトボックスの値を変更する
 *
 * @param {string} vSeikyuOutputUnit 請求書出力単位の選択値
 */
function asSelect_OccurUnit(vSeikyuOutputUnit) {
    if (vSeikyuOutputUnit === "0") {
        //企業単位
        //発生単位セレクトボックステンプレートから企業単位の値を取得
        $("#criteriaTable_loadLayerFcKanriMaster .occur-unit").each(function (index, element) {
            const $element = $(element);
            const xSelectValue = $element.val();
            $element.empty();
            //セレクトボックスの値をテンプレートからコピー
            $("#occurUnitTemplate > option").clone(false).appendTo($element);
            $element.val(xSelectValue);
        });
    } else {
        //店舗単位
        //発生単位セレクトボックステンプレートから店舗用の値を取得
        $("#criteriaTable_loadLayerFcKanriMaster .occur-unit").each(function (index, element) {
            const $element = $(element);
            const xSelectValue = $element.val();
            $element.empty();
            //セレクトボックスの値をテンプレートからコピー
            $("#occurUnitTenpoTemplate > option").clone(false).appendTo($element);
            if (xSelectValue === "1" || xSelectValue === "3") {
                $element.val("0");
            } else {
                $element.val(xSelectValue);
            }
        });
    }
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
    let $outputType = $("#layerForm_loadLayerFcKanriMaster input[name='outputType']");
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
    //仕入分消費税計算単位の表示制御
    asToggle_taxCalculateUnit();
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
    let $taxCalculateUnit = $("#layerForm_loadLayerFcKanriMaster input[name='taxCalculateUnit']");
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
    let $royaltyMaxKingakuLabel = $("#royaltyMaxKingakuLabel");
    let $royaltyMinKingakuLabel = $("#royaltyMinKingakuLabel");
    let $kingakuLabel = $("#kingakuLabel");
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
 * ロイヤリティ掛率変更時処理。
 *
 * ・数値フォーマット 整数4桁, 小数1桁
 *
 * @param {object} vObj 押下オブジェクト
 */
function asOnChange_royaltyRate(vObj) {
    let $obj = $(vObj);
    let xValue = aspit.removeComma(aspit.zenkakuToHankaku($obj.val()));
    if (aspit.isValidNumeric(xValue)) {
        xValue = aspit.numberFormat(+xValue, 1, true);
        $obj.val(xValue);
        if (!aspit.isPc()) {
            //ソフトウェアキーボード<div>要素用
            $("#" + vObj.id + "_div").text(xValue);
        }
    }
}

/**
 * 金額変更時処理。
 *
 * ・数値フォーマット 整数9桁, 小数0桁, カンマ区切り
 *
 * ロイヤリティ上限金額
 * ロイヤリティ下限金額
 * 個別請求- > 金額
 *
 * @param {object} vObj 押下オブジェクト
 */
function asOnChange_kingaku(vObj) {
    let $obj = $(vObj);
    let xValue = aspit.removeComma(aspit.zenkakuToHankaku($obj.val()));
    if (xValue === "") {
        //カンマだけなら空文字に置き換え
        $obj.val("");
        return;
    }
    if (aspit.isValidNumeric(xValue)) {
        xValue = aspit.numberFormat(+xValue, 0, false);
        $obj.val(xValue);
        if (!aspit.isPc()) {
            //ソフトウェアキーボード<div>要素用
            $("#" + vObj.id + "_div").text(xValue);
        }
    }
}

/**
 * 検索ボタン押下時処理
 *
 * ・取引先銀行
 * ・取引先銀行支店
 *
 * @param {object} vObj 押下オブジェクト
 */
function asOnClick_actionSearchBank(vObj) {
    let $obj = $(vObj);
    let $input = $obj.parent().find("input");
    let $select = $obj.parent().find("select");
    let xId = $select.prop("id");
    if ($input.val() === "") {
        //テキストが空文字なら検索しない
        return false;
    }
    //テキスト：数値チェック
    $input.val(aspit.zenkakuToHankaku($input.val()));
    if (!aspit.validateNumeric($input, "取引先銀行" + (xId === "bankBranch" ? "支店" : ""), 4, 0, 0)) {
        return false;
    }
    $select.val($input.val());
    $input.val(+$input.val());

    if (xId === "bank") {
        if ($select.find("option:selected").text() !== "") {
            //存在する銀行なら支店を抽出
            $select.change();
        }
    }

}

/**
 * 店舗設定ボタン押下時処理。
 */
function asOnClick_actionOpenLayerFcTenpoList() {

    const xfcKanri2023RegisterFlg = $("#fcKanri2023RegisterFlg").val();
    if (xfcKanri2023RegisterFlg === "0") {
        alert("先に企業設定を登録してください");
        return;
    }

    const xMergeData = [
        {"name": "fcSeeKigyoCode", "value": fcSeeKigyoCode},
    ];
    //店舗一覧レイヤ表示
    as_actionOpenLayerFcTenpoList(aspit.getFormData(null, xMergeData, null));
}

/**
 * loadLayerFcTenpoList用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadLayerFcTenpoList(vObj, vPaginatorName) {
    const xMergeData = [
        {"name": "fcSeeKigyoCode", "value": fcSeeKigyoCode},
    ];

    //検索実行
    as_actionOpenLayerFcTenpoList(aspit.getFormData(layerForm_loadLayerFcTenpoList, xMergeData, vPaginatorName));
}

/**
 * 店舗一覧レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_actionOpenLayerFcTenpoList(vData) {
    let xLayerLevel = 2;
    //処理待ち画像表示
    aspit.openLoadingWait();
    $("#layerLevel2Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container"
        , name: "as_actionOpenLayerFcTenpoList"
        , url: URL_LOAD_LAYER_FC_TENPO_LIST
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            const resultCode = +$("#resultCode_loadLayerFcTenpoList").val();
            switch (resultCode) {
                case CODE_NO_RECORD:
                    asShowMainMessage_loadLayerFcTenpoList("店舗データが存在しません。");
                    break;
            }
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage_loadLayerFcTenpoList(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * ・loadLayerFcKanriMasterFcTenpoConfig用
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage_loadLayerFcKanriMasterFcTenpoConfig(vMessage) {
    $("#messageText_loadLayerFcKanriMasterFcTenpoConfig").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerFcKanriMasterFcTenpoConfig").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * ・loadLayerFcKanriMasterFcTenpoConfig用
 */
function asHideMainMessage_loadLayerFcKanriMasterFcTenpoConfig() {
    $("#messageText_loadLayerFcKanriMasterFcTenpoConfig").empty();
    $("#messageContainer_loadLayerFcKanriMasterFcTenpoConfig").addClass("display-none");
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * ・loadLayerFcTenpoList用
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage_loadLayerFcTenpoList(vMessage) {
    $("#messageText_loadLayerFcTenpoList").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerFcTenpoList").removeClass("display-none");
}

/**
 * loadLayerFcKanriMasterFcTenpoConfigリンク押下時処理。
 *
 * @param {object} vObj 押下オブジェクト
 */
function asOnClick_loadLayerFcKanriMasterFcTenpoConfig(vObj) {
    asHideMainMessage_loadLayerFcKanriMaster();
    //一番上にスクロールさせる
    aspit.scrollTop();

    const data = $(vObj).data();
    const xMergeData = [
        {"name": "fcSeeKigyoCode", "value": fcSeeKigyoCode},
        {"name": "fcSeeKigyoName", "value": fcSeeKigyoName},
        {"name": "tenpoCode", "value": data.tenpoCode},
        {"name": "tenpoName", "value": data.tenpoName}
    ];

    //グローバル変数に保存
    fcSeeTenpoCode = data.tenpoCode;

    //レイヤ表示
    as_loadLayerFcKanriMasterFcTenpoConfig(aspit.getFormData(layerForm_loadLayerFcKanriMaster, xMergeData, null));
}

/**
 * FC管理マスタ 個別請求_店舗設定レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerFcKanriMasterFcTenpoConfig(vData) {
    let xLayerLevel = 3;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage_loadLayerFcKanriMaster();
    $("#layerLevel3Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel3Container"
        , name: "as_loadLayerFcKanriMasterFcTenpoConfig"
        , url: URL_LOAD_LAYER_FC_KANRI_MASTER_FC_TENPO_CONFIG
        , data: vData
        , success: function () {
            const resultCode = +$("#resultCode_loadLayerFcKanriMasterFcTenpoConfig").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);
                //初期化処理
                asInitialize_loadLayerFcKanriMasterFcTenpoConfig();
            } else {
                //レイヤをクリア
                aspit.closeLayer(xLayerLevel);
                switch (resultCode) {
                    case CODE_SQL_TIMEOUT:
                        asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
                        break;
                    case CODE_DB_ERROR:
                        asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                        break;
                }
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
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
 * FC管理マスタ個別請求_店舗設定レイヤ 表示初期処理。
 *
 * @param vResetFlg リセット時のみtrue
 */
function asInitialize_loadLayerFcKanriMasterFcTenpoConfig(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネント、セレクトの初期化
        layerForm_loadLayerFcKanriMasterFcTenpoConfig.reset();
    }

    //表示制御
    asOnChange_seikyuInfoUseOptions();
    asOnChange_royaltyUseOptions();
    asOnChange_eachSeikyuSettingUseOptions();

    if (!vResetFlg) {
        asOnChange_taxCalculateMethodFcTenpoConfig();
    }
    isModified_layerFormFcTenpoConfig = false;

    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 請求書情報設定使用区分変更時処理
 */
function asOnChange_seikyuInfoUseOptions() {
    //請求書情報設定使用区分変更時、請求書情報設定入力部の活性/非活性を切り替える
    const $seikyuInfoUseOptions = $("#layerForm_loadLayerFcKanriMasterFcTenpoConfig input[name='seikyuInfoUseOptions']");
    const $seikyuName = $("#seikyuName_loadLayerFcKanriMasterFcTenpoConfig");
    const $seikyuSakiPostalCode = $("#seikyuSakiPostalCode_loadLayerFcKanriMasterFcTenpoConfig");
    const $seikyuSakiAddress1 = $("#seikyuSakiAddress1_loadLayerFcKanriMasterFcTenpoConfig");
    const $seikyuSakiAddress2 = $("#seikyuSakiAddress2_loadLayerFcKanriMasterFcTenpoConfig");
    const $seikyuSakiStaff = $("#seikyuSakiStaff_loadLayerFcKanriMasterFcTenpoConfig");
    const $seikyuSakiTel = $("#seikyuSakiTel_loadLayerFcKanriMasterFcTenpoConfig");
    const $seikyuSakiFax = $("#seikyuSakiFax_loadLayerFcKanriMasterFcTenpoConfig");

    switch ($seikyuInfoUseOptions.filter(":checked").val()) {
        case "0":
            $seikyuName.prop("disabled", true);
            $seikyuSakiPostalCode.prop("disabled", true);
            $seikyuSakiAddress1.prop("disabled", true);
            $seikyuSakiAddress2.prop("disabled", true);
            $seikyuSakiStaff.prop("disabled", true);
            $seikyuSakiTel.prop("disabled", true);
            $seikyuSakiFax.prop("disabled", true);

            break;
        case "1":
            $seikyuName.prop("disabled", false);
            $seikyuSakiPostalCode.prop("disabled", false);
            $seikyuSakiAddress1.prop("disabled", false);
            $seikyuSakiAddress2.prop("disabled", false);
            $seikyuSakiStaff.prop("disabled", false);
            $seikyuSakiTel.prop("disabled", false);
            $seikyuSakiFax.prop("disabled", false);
            break;
    }
}

/**
 * ロイヤリティ設定使用区分変更時処理
 */
function asOnChange_royaltyUseOptions() {
    //ロイヤリティ設定使用区分変更時、ロイヤリティ設定入力部の活性/非活性を切り替える
    const $royaltyUseOptions = $("#layerForm_loadLayerFcKanriMasterFcTenpoConfig input[name='royaltyUseOptions']");
    const $royaltyRate = $("#royaltyRate_loadLayerFcKanriMasterFcTenpoConfig");
    const $royaltyMaxKingaku = $("#royaltyMaxKingaku_loadLayerFcKanriMasterFcTenpoConfig");
    const $royaltyMinKingaku = $("#royaltyMinKingaku_loadLayerFcKanriMasterFcTenpoConfig");
    const $royaltyGetsudo = $("#royaltyGetsudo_loadLayerFcKanriMasterFcTenpoConfig");
    const $royaltyUriage = $("#layerForm_loadLayerFcKanriMasterFcTenpoConfig input[name='royaltyUriage_loadLayerFcKanriMasterFcTenpoConfig']");
    const $royaltyHasuDigit = $("#layerForm_loadLayerFcKanriMasterFcTenpoConfig input[name='royaltyHasuDigit_loadLayerFcKanriMasterFcTenpoConfig']");
    const $royaltyHasuShori = $("#layerForm_loadLayerFcKanriMasterFcTenpoConfig input[name='royaltyHasuShori_loadLayerFcKanriMasterFcTenpoConfig']");

    switch ($royaltyUseOptions.filter(":checked").val()) {
        case "0":
            $royaltyRate.prop("disabled", true);
            $royaltyMaxKingaku.prop("disabled", true);
            $royaltyMinKingaku.prop("disabled", true);
            $royaltyGetsudo.prop("disabled", true);
            $royaltyUriage.prop("disabled", true);
            $royaltyHasuDigit.prop("disabled", true);
            $royaltyHasuShori.prop("disabled", true);

            break;
        case "1":
            $royaltyRate.prop("disabled", false);
            $royaltyMaxKingaku.prop("disabled", false);
            $royaltyMinKingaku.prop("disabled", false);
            $royaltyGetsudo.prop("disabled", false);
            $royaltyUriage.prop("disabled", false);
            $royaltyHasuDigit.prop("disabled", false);
            $royaltyHasuShori.prop("disabled", false);
            break;
    }
}

/**
 * 個別請求設定使用区分変更時処理
 */
function asOnChange_eachSeikyuSettingUseOptions() {
    //個別請求設定使用区分変更時、個別請求設定入力部の活性/非活性を切り替える
    const $eachSeikyuSettingUseOptions = $("#layerForm_loadLayerFcKanriMasterFcTenpoConfig input[name='eachSeikyuSettingUseOptions']");

    switch ($eachSeikyuSettingUseOptions.filter(":checked").val()) {
        case "0":
            for (let i = 1; i <= 10; i++) {
                $("#occurUnit_loadLayerFcKanriMasterFcTenpoConfig_" + i).prop("disabled", true);
                $("#columnName_loadLayerFcKanriMasterFcTenpoConfig_" + i).prop("disabled", true);
                $("#kingaku_loadLayerFcKanriMasterFcTenpoConfig_" + i).prop("disabled", true);
                $("#seikyuKubun_loadLayerFcKanriMasterFcTenpoConfig_" + i).prop("disabled", true);
                $("#meisaiKubun_loadLayerFcKanriMasterFcTenpoConfig_" + i).prop("disabled", true);
                $("#taxRateKubun_loadLayerFcKanriMasterFcTenpoConfig_" + i).prop("disabled", true);
            }

            break;
        case "1":
            for (let i = 1; i <= 10; i++) {
                $("#occurUnit_loadLayerFcKanriMasterFcTenpoConfig_" + i).prop("disabled", false);
                $("#columnName_loadLayerFcKanriMasterFcTenpoConfig_" + i).prop("disabled", false);
                $("#kingaku_loadLayerFcKanriMasterFcTenpoConfig_" + i).prop("disabled", false);
                $("#seikyuKubun_loadLayerFcKanriMasterFcTenpoConfig_" + i).prop("disabled", false);
                $("#meisaiKubun_loadLayerFcKanriMasterFcTenpoConfig_" + i).prop("disabled", false);
                $("#taxRateKubun_loadLayerFcKanriMasterFcTenpoConfig_" + i).prop("disabled", false);
            }
            break;
    }
}

/**
 * FC管理マスタメンテレイヤの請求消費税計算方法に応じてラベル内容を変更する処理。
 *
 * ・文言「税抜」「税抜」の表示切り替え
 *     ロイヤリティ上限金額
 *     ロイヤリティ下限金額
 *     個別請求->金額
 */
function asOnChange_taxCalculateMethodFcTenpoConfig() {
    let $royaltyMaxKingakuLabel = $("#royaltyMaxKingakuLabelFcTenpoConfig");
    let $royaltyMinKingakuLabel = $("#royaltyMinKingakuLabelFcTenpoConfig");
    let $kingakuLabel = $("#kingakuLabelFcTenpoConfig");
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
}

/**
 * 設定変更ボタン押下時処理。
 */
function asOnClick_actionOpenLayerChoiceShiiresaki() {
    let xGetCurrentSelected = function () {
        let currentSelected = $("#shiiresaki_loadLayerFcKanriMaster").val();
        if (currentSelected) {
            return currentSelected.join(",");
        } else {
            return "";
        }
    };
    let xMergeData = [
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
    let xLayerLevel = 2;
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
    asHideMainMessage_loadLayerFcKanriMaster();

    //入力内容を検証する
    if (!afValidate_updateFcKanriMaster()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    //一番上にスクロールさせる
    aspit.scrollTop();

    isModified_layerForm = false;

    //未選択仕入先の取得
    let xGetCurrentNotSelected = function () {
        let $select = $("#shiiresaki_loadLayerFcKanriMaster");
        let xSelected = $select.val();
        let xNotSelected = [];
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
    let xMergeData = [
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
    let $obj;
    let $obj1;
    let $obj2;
    let $obj3;
    let xValue;
    //請求書名称：最大長チェック(最大50桁)
    $obj = $("#seikyuName_loadLayerFcKanriMaster");
    if (!aspit.validateMaxLength($obj, "請求書名称", 50)) {
        return false;
    }
    //請求先郵便番号：最大長チェック(最大8桁)
    $obj = $("#seikyuSakiPostalCode_loadLayerFcKanriMaster");
    $obj.val(aspit.zenkakuToHankaku($obj.val()));
    if (!aspit.validateStringCode($obj, "請求先郵便番号", 8)) {
        return false;
    }
    //請求先住所１：最大長チェック(最大50桁)
    $obj = $("#seikyuSakiAddress1_loadLayerFcKanriMaster");
    if (!aspit.validateMaxLength($obj, "請求先住所１", 50)) {
        return false;
    }
    //請求先住所２：最大長チェック(最大50桁)
    $obj = $("#seikyuSakiAddress2_loadLayerFcKanriMaster");
    if (!aspit.validateMaxLength($obj, "請求先住所２", 50)) {
        return false;
    }
    //請求先担当者：最大長チェック(最大50桁)
    $obj = $("#seikyuSakiStaff_loadLayerFcKanriMaster");
    if (!aspit.validateMaxLength($obj, "請求先担当者", 50)) {
        return false;
    }
    //請求先電話番号：最大長チェック(最大13桁)
    $obj = $("#seikyuSakiTel_loadLayerFcKanriMaster");
    $obj.val(aspit.zenkakuToHankaku($obj.val()));
    if (!aspit.validateMaxLength($obj, "請求先電話番号", 13)) {
        return false;
    }
    //請求先FAX番号：最大長チェック(最大13桁)
    $obj = $("#seikyuSakiFax_loadLayerFcKanriMaster");
    $obj.val(aspit.zenkakuToHankaku($obj.val()));
    if (!aspit.validateMaxLength($obj, "請求先FAX番号", 13)) {
        return false;
    }
    //請求元情報１：最大長チェック(最大50桁)
    $obj = $("#seikyuMotoInfo1_loadLayerFcKanriMaster");
    if (!aspit.validateMaxLength($obj, "請求元情報１", 50)) {
        return false;
    }
    //請求元情報２：最大長チェック(最大50桁)
    $obj = $("#seikyuMotoInfo2_loadLayerFcKanriMaster");
    if (!aspit.validateMaxLength($obj, "請求元情報２", 50)) {
        return false;
    }
    //請求元情報３：最大長チェック(最大50桁)
    $obj = $("#seikyuMotoInfo3_loadLayerFcKanriMaster");
    if (!aspit.validateMaxLength($obj, "請求元情報３", 50)) {
        return false;
    }
    //取引先銀行：未入力チェック
    $obj = $("#bank");
    //取引先銀行支店、預金種別、口座番号
    $obj1 = $("#bankBranch");
    $obj2 = $("#depositType_loadLayerFcKanriMaster");
    $obj3 = $("#accountNumber_loadLayerFcKanriMaster");
    $obj3.val(aspit.zenkakuToHankaku($obj3.val()));
    if ($obj.val() !== "0") {
        if ($obj1.find("option:selected").text() === "") {
            //空文字状態
            if (!aspit.validateSelected($obj1, "取引先銀行支店")) {
                return false;
            }
        } else if ($obj1.val() !== "0" || $obj1.children().length === 1) {
            //・取引先銀行（支店）が設定済または取引先銀行（支店）が存在しない
            //・預金種別が未設定
            if (!aspit.validateSelected($obj2, "預金種別", ["9"])) {
                return false;
            }
            //・預金種別が設定済、口座番号が未設定
            if (!aspit.validateNotEmpty($obj3, "口座番号")) {
                return false;
            }
            if (!aspit.validateNumeric($obj3, "口座番号", 7)) {
                return false;
            }
        } else {
            //・取引先銀行（支店）が未設定、預金種別が設定済
            if ($obj2.val() !== "9") {
                if (!aspit.validateSelected($obj1, "取引先銀行支店")) {
                    return false;
                }
            }
            //・取引先銀行（支店）が未設定、預金種別が未設定、口座番号が設定済
            if ($obj3.val() !== "") {
                if (!aspit.validateSelected($obj1, "取引先銀行支店")) {
                    return false;
                }
            }
        }
    } else {
        //・取引先銀行が「選択なし」
        if ($obj1.val() !== "0" || $obj2.val() !== "9" || $obj3.val() !== "") {
            //・取引先銀行（支店）、口座情報のいずれかが設定済
            if (!aspit.validateSelected($obj, "取引先銀行")) {
                return false;
            }
        }
    }

    //課金対象仕入先：必須1件以上
    $obj = $("#shiiresaki_loadLayerFcKanriMaster");
    if (!aspit.isSelected($obj)) {
        //※フォーカスしたくないので、validateSelectedは使わない
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "課金対象仕入先"));
        return false;
    }

    //ロイヤリティ掛率：必須　数値チェック(整数4桁・小数1桁・最小値0)
    $obj = $("#royaltyRate_loadLayerFcKanriMaster");
    $obj.val(aspit.zenkakuToHankaku($obj.val()));
    if (!aspit.validateNotEmpty($obj, "ロイヤリティ掛率")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "ロイヤリティ掛率", 4, 1, 0)) {
        return false;
    }
    //ロイヤリティ上限金額：数値チェック(整数10桁・最小値0)
    $obj = $("#royaltyMaxKingaku_loadLayerFcKanriMaster");
    xValue = aspit.zenkakuToHankaku($obj.val());
    $obj.val(aspit.removeComma(xValue));
    if (!aspit.validateNumeric($obj, "ロイヤリティ上限金額", 10, 0, 0)) {
        $obj.val(xValue);
        return false;
    }
    $obj.val(xValue);
    //ロイヤリティ下限金額：数値チェック(整数10桁・最小値0)
    $obj1 = $("#royaltyMinKingaku_loadLayerFcKanriMaster");
    xValue = aspit.zenkakuToHankaku($obj1.val());
    $obj1.val(aspit.removeComma(xValue));
    if (!aspit.validateNumeric($obj1, "ロイヤリティ下限金額", 10, 0, 0)) {
        $obj1.val(xValue);
        return false;
    }
    //大小比較
    if (!aspit.validateCompareNumeric($obj1, $obj, "ロイヤリティ下限金額")) {
        return false;
    }
    $obj1.val(xValue);

    //個別請求
    let xIsNotRegister = false;
    for (let xIdx = 1; xIdx <= 10; xIdx++) {
        //・個別請求．項目名が未設定、個別請求．金額が設定済
        //・個別請求．項目名が設定済、個別請求．金額が未設定
        $obj = $("#columnName_loadLayerFcKanriMaster_" + xIdx);
        $obj2 = $("#kingaku_loadLayerFcKanriMaster_" + xIdx);
        $obj3 = $("#taxRateKubun_loadLayerFcKanriMaster_" + xIdx);
        $obj2.val(aspit.zenkakuToHankaku($obj2.val()));
        if ($obj.val() !== "") {
            //項目名：最大長チェック(最大50桁)
            if (!aspit.validateMaxLength($obj, "項目名", 50)) {
                return false;
            }
            if (!aspit.validateNotEmpty($obj2, "金額")) {
                return false;
            }
            //金額：数値チェック(整数10桁・最小値0)
            xValue = aspit.zenkakuToHankaku($obj2.val());
            $obj2.val(aspit.removeComma(xValue));
            if (!aspit.validateNumeric($obj2, "金額", 10, 0, 0)) {
                $obj2.val(xValue);
                return false;
            }
            $obj2.val(xValue);
            //税率区分：必須
            if (!aspit.validateSelected($obj3, "税率区分")) {
                return false;
            }
        } else if ($obj2.val() !== "") {
            xIsNotRegister = true;
        }
    }
    if (xIsNotRegister) {
        if (!confirm("項目名が未設定の項目は登録されませんがよろしいですか？")) {
            return false;
        }
    }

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
    asHideMainMessage_loadLayerFcKanriMaster();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateFcKanriMaster"
        , url: URL_UPDATE_FC_KANRI_MASTER
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {int} resultCode
             * @property {string} resultMessage
             */
            //メッセージを表示
            asShowMainMessage_loadLayerFcKanriMaster(json.resultMessage);
            if (json.resultCode === CODE_SUCCESSFUL) {
                //入力フォームを初期化
                $("#detailArea_loadLayerFcKanriMaster").empty().hide();
                //明細再表示
                meisaiForm.createDateTime.value = "";
                asStartPagination_loadMeisai(meisaiForm.page.value, "page");
            } else {
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerFcKanriMaster(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region updateFcKanriMasterFcTenpoConfig用の関数（更新処理）
/**
 * updateFcKanriMasterFcTenpoConfigボタン押下時処理。
 */
function asOnClick_updateFcKanriMasterFcTenpoConfig() {
    asHideMainMessage_loadLayerFcKanriMasterFcTenpoConfig();

    //入力内容を検証する
    if (!afValidate_updateFcKanriMasterFcTenpoConfig()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    //一番上にスクロールさせる
    aspit.scrollTop();

    isModified_layerFormFcTenpoConfig = false;

    const xMergeData = [
        {"name": "fcOwnerKigyoCode", "value": fcSeeKigyoCode},
        {"name": "tenpoCode", "value": fcSeeTenpoCode},
    ];
    //更新実行
    as_updateFcKanriMasterFcTenpoConfig(aspit.getFormData(layerForm_loadLayerFcKanriMasterFcTenpoConfig, xMergeData, null));
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateFcKanriMasterFcTenpoConfig(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    asHideMainMessage_loadLayerFcKanriMasterFcTenpoConfig();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateFcKanriMasterFcTenpoConfig"
        , url: URL_UPDATE_FC_KANRI_MASTER_FC_TENPO_CONFIG
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {int} resultCode
             * @property {string} resultMessage
             */
            //メッセージを表示
            asShowMainMessage_loadLayerFcKanriMasterFcTenpoConfig(json.resultMessage);
            if (json.resultCode === CODE_SUCCESSFUL) {
                //入力フォームを初期化
                $("#detailArea_loadLayerFcKanriMasterFcTenpoConfig").empty().hide();
                //店舗一覧レイヤの再表示
                asStartPagination_loadLayerFcTenpoList(layerForm_loadLayerFcTenpoList.page.value, "page");
            } else {
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerFcKanriMasterFcTenpoConfig(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateFcKanriMasterFcTenpoConfig() {
    let $obj;
    let xValue;

    const $seikyuInfoUseOptions = $("#layerForm_loadLayerFcKanriMasterFcTenpoConfig input[name='seikyuInfoUseOptions']");
    const $royaltyUseOptions = $("#layerForm_loadLayerFcKanriMasterFcTenpoConfig input[name='royaltyUseOptions']");
    const $eachSeikyuSettingUseOptions = $("#layerForm_loadLayerFcKanriMasterFcTenpoConfig input[name='eachSeikyuSettingUseOptions']");
    //請求書情報設定・ロイヤリティ設定・個別請求設定 全てが企業設定使用の場合更新させない
    if ($seikyuInfoUseOptions.filter(":checked").val() === "0" &&
        $royaltyUseOptions.filter(":checked").val() === "0" &&
        $eachSeikyuSettingUseOptions.filter(":checked").val() === "0") {
        alert("設定使用区分に店舗単位のデータが存在しないため、更新できません。");
        return false;
    }

    //請求書名称：最大長チェック(最大50桁)
    $obj = $("#seikyuName_loadLayerFcKanriMasterFcTenpoConfig");
    if (!aspit.validateMaxLength($obj, "請求書名称", 50)) {
        return false;
    }
    //請求先郵便番号：最大長チェック(最大8桁)
    $obj = $("#seikyuSakiPostalCode_loadLayerFcKanriMasterFcTenpoConfig");
    $obj.val(aspit.zenkakuToHankaku($obj.val()));
    if (!aspit.validateStringCode($obj, "請求先郵便番号", 8)) {
        return false;
    }
    //請求先住所１：最大長チェック(最大50桁)
    $obj = $("#seikyuSakiAddress1_loadLayerFcKanriMasterFcTenpoConfig");
    if (!aspit.validateMaxLength($obj, "請求先住所１", 50)) {
        return false;
    }
    //請求先住所２：最大長チェック(最大50桁)
    $obj = $("#seikyuSakiAddress2_loadLayerFcKanriMasterFcTenpoConfig");
    if (!aspit.validateMaxLength($obj, "請求先住所２", 50)) {
        return false;
    }
    //請求先担当者：最大長チェック(最大50桁)
    $obj = $("#seikyuSakiStaff_loadLayerFcKanriMasterFcTenpoConfig");
    if (!aspit.validateMaxLength($obj, "請求先担当者", 50)) {
        return false;
    }
    //請求先電話番号：最大長チェック(最大13桁)
    $obj = $("#seikyuSakiTel_loadLayerFcKanriMasterFcTenpoConfig");
    $obj.val(aspit.zenkakuToHankaku($obj.val()));
    if (!aspit.validateMaxLength($obj, "請求先電話番号", 13)) {
        return false;
    }
    //請求先FAX番号：最大長チェック(最大13桁)
    $obj = $("#seikyuSakiFax_loadLayerFcKanriMasterFcTenpoConfig");
    $obj.val(aspit.zenkakuToHankaku($obj.val()));
    if (!aspit.validateMaxLength($obj, "請求先FAX番号", 13)) {
        return false;
    }

    //ロイヤリティ掛率：必須　数値チェック(整数4桁・小数1桁・最小値0)
    $obj = $("#royaltyRate_loadLayerFcKanriMasterFcTenpoConfig");
    $obj.val(aspit.zenkakuToHankaku($obj.val()));
    if (!aspit.validateNotEmpty($obj, "ロイヤリティ掛率")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "ロイヤリティ掛率", 4, 1, 0)) {
        return false;
    }
    //ロイヤリティ上限金額：数値チェック(整数10桁・最小値0)
    $obj = $("#royaltyMaxKingaku_loadLayerFcKanriMasterFcTenpoConfig");
    xValue = aspit.zenkakuToHankaku($obj.val());
    $obj.val(aspit.removeComma(xValue));
    if (!aspit.validateNumeric($obj, "ロイヤリティ上限金額", 10, 0, 0)) {
        $obj.val(xValue);
        return false;
    }
    $obj.val(xValue);
    //ロイヤリティ下限金額：数値チェック(整数10桁・最小値0)
    const $royaltyMinKingaku = $("#royaltyMinKingaku_loadLayerFcKanriMasterFcTenpoConfig");
    xValue = aspit.zenkakuToHankaku($royaltyMinKingaku.val());
    $royaltyMinKingaku.val(aspit.removeComma(xValue));
    if (!aspit.validateNumeric($royaltyMinKingaku, "ロイヤリティ下限金額", 10, 0, 0)) {
        $royaltyMinKingaku.val(xValue);
        return false;
    }
    //大小比較
    if (!aspit.validateCompareNumeric($royaltyMinKingaku, $obj, "ロイヤリティ下限金額")) {
        return false;
    }
    $royaltyMinKingaku.val(xValue);

    //個別請求
    let xIsNotRegister = false;
    for (let xIdx = 1; xIdx <= 10; xIdx++) {
        //・個別請求．項目名が未設定、個別請求．金額が設定済
        //・個別請求．項目名が設定済、個別請求．金額が未設定
        const $columnName = $("#columnName_loadLayerFcKanriMasterFcTenpoConfig_" + xIdx);
        const $kingaku = $("#kingaku_loadLayerFcKanriMasterFcTenpoConfig_" + xIdx);
        const $taxRateKubun = $("#taxRateKubun_loadLayerFcKanriMasterFcTenpoConfig_" + xIdx);
        $kingaku.val(aspit.zenkakuToHankaku($kingaku.val()));
        if ($columnName.val() !== "") {
            //項目名：最大長チェック(最大50桁)
            if (!aspit.validateMaxLength($columnName, "項目名", 50)) {
                return false;
            }
            if (!aspit.validateNotEmpty($kingaku, "金額")) {
                return false;
            }
            //金額：数値チェック(整数10桁・最小値0)
            xValue = aspit.zenkakuToHankaku($kingaku.val());
            $kingaku.val(aspit.removeComma(xValue));
            if (!aspit.validateNumeric($kingaku, "金額", 10, 0, 0)) {
                $kingaku.val(xValue);
                return false;
            }
            $kingaku.val(xValue);
            //税率区分：必須
            if (!aspit.validateSelected($taxRateKubun, "税率区分")) {
                return false;
            }
        } else if ($kingaku.val() !== "") {
            xIsNotRegister = true;
        }
    }
    if (xIsNotRegister) {
        if (!confirm("項目名が未設定の項目は登録されませんがよろしいですか？")) {
            return false;
        }
    }

    //チェックOK
    return true;
}

//endregion

//region deleteFcKanriMasterFcTenpoConfig用の関数（更新処理）
/**
 * deleteFcKanriMasterFcTenpoConfigボタン押下時処理。
 */
function asOnClick_deleteFcKanriMasterFcTenpoConfig() {
    asHideMainMessage_loadLayerFcKanriMasterFcTenpoConfig();

    //「店舗設定を削除してよろしいですか？」のメッセージを表示
    if (!confirm("店舗設定を" + getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }

    //一番上にスクロールさせる
    aspit.scrollTop();

    isModified_layerFormFcTenpoConfig = false;

    const xMergeData = [
        {"name": "fcOwnerKigyoCode", "value": fcSeeKigyoCode},
        {"name": "tenpoCode", "value": fcSeeTenpoCode},
    ];
    //更新実行
    as_deleteFcKanriMasterFcTenpoConfig(aspit.getFormData(layerForm_loadLayerFcKanriMasterFcTenpoConfig, xMergeData, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteFcKanriMasterFcTenpoConfig(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    asHideMainMessage_loadLayerFcKanriMasterFcTenpoConfig();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteFcKanriMasterFcTenpoConfig"
        , url: URL_DELETE_FC_KANRI_MASTER_FC_TENPO_CONFIG
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {int} resultCode
             * @property {string} resultMessage
             */
            //メッセージを表示
            asShowMainMessage_loadLayerFcKanriMasterFcTenpoConfig(json.resultMessage);
            if (json.resultCode === CODE_SUCCESSFUL) {
                //入力フォームを初期化
                $("#detailArea_loadLayerFcKanriMasterFcTenpoConfig").empty().hide();
                //店舗一覧レイヤの再表示
                asStartPagination_loadLayerFcTenpoList(layerForm_loadLayerFcTenpoList.page.value, "page");
            } else {
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerFcKanriMasterFcTenpoConfig(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadLayerChoiceShiiresaki用の関数
/**
 * 設定ボタン押下時処理
 *
 */
function asOnClick_settingButton() {
    //処理待ち画像表示
    aspit.openLoadingWait();

    //選択仕入先情報を格納する
    let checkedList = [];
    $("#layerForm_loadLayerChoiceShiiresaki input.check").each(function () {
        if (this.checked) {
            checkedList.push($(this).data("shiiresakiCode"));
        }
    });

    //選択仕入先のセレクト
    let $option = $("#shiiresaki_loadLayerFcKanriMaster option");
    $option.each(function () {
        let $this = $(this);
        let xValue = +$this.val();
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
    let xGetCurrentSelected = function () {
        if (checkedList) {
            return checkedList.join(",");
        } else {
            return "";
        }
    };
    let xMergeData = [
        {"name": "fcSeeKigyoCode", "value": fcSeeKigyoCode},
        {"name": "currentSelected", "value": xGetCurrentSelected()}
    ];
    asGet_settingList(aspit.getFormData(null, xMergeData, null));

    //レイヤを閉じる
    aspit.closeLayer(2);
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
             * @property {int} resultCode
             * @property {string} resultMessage
             * @property {bool} isExistSetting
             * @property {string} calcMethod
             * @property {string} hasuShori
             * @property {bool} isDenpyoUnit
             */
            if (json.resultCode === CODE_SUCCESSFUL) {
                isExistSetting = json.isExistSetting;
                selectedCalcMethod = json.calcMethod;
                selectedHasuShori = json.hasuShori;
                isDenpyoUnit = json.isDenpyoUnit;
                //仕入分消費税計算単位の表示制御
                asToggle_taxCalculateUnit();
            } else {
                asShowMainMessage_loadLayerFcKanriMaster(json.resultMessage);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerFcKanriMaster(getAspitMessage(CODE_DB_ERROR));
        }
    });
}

//endregion

//region 画像アップロード機能

/**
 * loadImageLayerボタン押下時処理。
 *
 * @param {object} vObj 押下されたボタンのオブジェクト
 */
function asOnClick_loadImageLayer(vObj) {
    asHideMainMessage();

    const xMergeData = [
        {"name": "createDateTime", "value": null},
        {"name": "numberKey", "value": null},
        {"name": "imageKubun", "value": null},
        {"name": "fileCode", "value": null},
    ];
    //レイヤ表示
    as_loadImageLayer(aspit.getFormData(null, xMergeData, null));
}

/**
 * 画像登録レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadImageLayer(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadImageLayer"
        , url: URL_LOAD_LAYER_IMAGE
        , data: vData
        , success: function () {
            const resultCode = +$("#resultCode_loadImageLayer").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //レイヤ初期化処理
                asInitialize_loadImageLayer();
            } else {
                //メッセージ表示
                $("#fileUpload_messageContainer").removeClass("display-none");
            }
            //・レイヤを表示
            aspit.openLayer(xLayerLevel);
        }
        , error: function () {
            //メッセージ表示
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => aspit.closeLoadingWait() //処理待ち画像非表示化
    });
}

/**
 * 画像登録レイヤ初期化処理。
 *
 * ・ShokuzaiFileUpload.js をほぼコピー。（単一画像用に改修）
 * ・そのため、 load_layer_image.ctp の内容も ShokuzaiFileUpload/load_layer.ctp に合わせている。
 * ・upload時の処理を独自実装するため個別対応
 */
function asInitialize_loadImageLayer() {

    const $fileImage = $("#fileUpload_fileImage");
    const $fileName = $("#fileUpload_fileName");
    const $fileSelect = $("#fileUpload_fileSelect");
    const $fileCancel = $("#fileUpload_fileCancel");
    const $file = $("#fileUpload_file");
    const $upload = $("#fileUpload_upload");
    const $delete = $("#fileUpload_delete");
    const $messageContainer = $("#fileUpload_messageContainer");


    let xModifyFlag = false;
    let xSelectedFile = null;

    /**
     * ファイル選択処理。
     *
     * @param {File} vFile ファイル情報
     * @private
     */
    const _selectFile = function (vFile) {
        if (!vFile) {
            return false;
        }
        //ファイル名のファイル拡張子を確認
        const extensionList = $file.attr("accept").replace(/\./g, "").split(",");
        const extension = vFile.name.split(".").pop().toLowerCase();

        if (extensionList.indexOf(extension) === -1) {
            $fileName.html("このファイルは登録できません。（" + vFile.name + "）");
            return false;
        }
        //ファイル名称の長さをチェック
        if (!aspit.isValidMaxLength(vFile.name, LIMIT_FILENAME_LENGTH)) {
            $fileName.html("ファイル名称は全角" + LIMIT_FILENAME_LENGTH + "文字までです。全角" + LIMIT_FILENAME_LENGTH + "文字以内で登録してください。");
            return false;
        }
        //ファイルサイズをチェック
        const LIMIT_SIZE_MB = $("#LIMIT_SIZE_MB").val();
        const xLimitSize = LIMIT_SIZE_MB * 1024 * 1024;
        if (xLimitSize < vFile.size) {
            $fileName.html("登録できるファイルのファイルサイズは" + LIMIT_SIZE_MB + "MBまでです。\n" + LIMIT_SIZE_MB + "MB以内で登録してください。");
            return false;
        }
        // OK、ファイル情報取得
        if (vFile.type.match(/image.*/)) {
            const xFileReader = new FileReader();
            xFileReader.onloadend = function () {
                _loadImageByUrl(xFileReader.result, $fileImage);
            };
            xFileReader.readAsDataURL(vFile);
        } else {
            $fileImage.attr("src", "");
        }
        xModifyFlag = true;
        xSelectedFile = vFile;
        _setFileName(vFile.name);
    };

    /**
     * ファイル名の設定処理。
     *
     * @param {string} vFileName ファイル名
     * @private
     */
    const _setFileName = function (vFileName) {
        // ファイル名表示は120文字を限界としそれ以上は切捨てて表示する
        const maxStringLength = 120;
        let displayFileName = aspit.getSubstrByStringCount(vFileName, 0, maxStringLength);
        if (aspit.getStringCount(vFileName) > maxStringLength) {
            displayFileName += "  ...";
        }
        $fileName.text(displayFileName);
        $fileSelect.addClass("display-none");
        $fileCancel.removeClass("display-none");
    };

    /**
     * ファイル名のクリア処理。
     *
     * @param {string} vMessage メッセージ
     * @private
     */
    const _clearFileName = function (vMessage) {
        //ファイルのクリア、画像のクリア、ファイル名＝vMessage、選択ボタン表示、キャンセルボタン非表示
        xModifyFlag = true;
        xSelectedFile = null;
        $file.val("");
        $fileImage.attr("src", "");
        $fileName.text(vMessage);
        $fileSelect.removeClass("display-none");
        $fileCancel.addClass("display-none");
    };

    /**
     * 画像ロード元URLから$imageへの画像ロード処理。
     *
     * @param {string} vUrl   画像ロード元URL
     * @param {object} $vImage 読み込み先<img>のjQueryオブジェクト
     */
    const _loadImageByUrl = function (vUrl, $vImage) {
        const xImage = new Image();
        xImage.onload = function () {
            const xCanvas = $("#fileUpload_workCanvas").get(0);
            const xMaxWidth = 480;
            const xMaxHeight = 80;
            const xContext = xCanvas.getContext("2d");
            let xWidth, xHeight;
            try {
                xContext.clearRect(0, 0, xCanvas.width, xCanvas.height);
                if (xMaxWidth < xImage.width || xMaxHeight < xImage.height) {
                    if ((xImage.width / xMaxWidth) > (xImage.height / xMaxHeight)) {
                        xWidth = xMaxWidth;
                        xHeight = Math.floor(xImage.height * xMaxWidth / xImage.width);
                    } else {
                        xWidth = Math.floor(xImage.width * xMaxHeight / xImage.height);
                        xHeight = xMaxHeight;
                    }
                } else {
                    xWidth = xImage.width;
                    xHeight = xImage.height;
                }
                xCanvas.width = xWidth;
                xCanvas.height = xHeight;
            } catch (e) {
                aspit.log(e, "_loadImageByUrl");
            }
            try {
                xContext.drawImage(xImage, 0, 0, xWidth, xHeight);
            } catch (e) {
                //画像ではないファイルの拡張子偽装
                aspit.log(e, "_loadImageByUrl");
                return;
            }
            try {
                $vImage.attr("src", xCanvas.toDataURL());
            } catch (e) {
                aspit.log(e, "_loadImageByUrl");
            }
        };
        xImage.onerror = function () {
        };
        try {
            xImage.src = vUrl;
        } catch (e) {
            aspit.log(e, "_loadImageByUrl");
            alert(e);
        }
    };

    /**
     * ファイルアップロード処理。
     *
     * @private
     */
    const _uploadFile = function () {
        if ((xSelectedFile && !xModifyFlag) || (!xSelectedFile && $fileImage.attr("src") !== "")) {
            //編集していない場合
            $messageContainer.removeClass("display-none");
            $("#fileUpload_messageText").text("登録済みのファイルが選択されています。");
            return;
        } else if (!xSelectedFile) {
            //非選択の場合
            $messageContainer.removeClass("display-none");
            $("#fileUpload_messageText").text("ファイルが選択されていません。");
            return;
        }
        _updateOrDeleteFile(URL_UPLOAD_FILE);
    };

    /**
     * ファイル削除処理。
     *
     * @private
     */
    const _deleteFile = function () {
        _updateOrDeleteFile(URL_DELETE_FILE);
    };

    /**
     * ファイルアップロード・削除の実行処理。
     *
     * @param {string} vUrl 送信先のurl
     * @private
     */
    const _updateOrDeleteFile = function (vUrl) {
        const xFormData = new FormData($("#fileUpload_criteriaForm")[0]);
        xFormData.append("fileUpload_file", xSelectedFile);
        //処理待ち画像表示化
        aspit.openLoadingWait();
        //メッセージ非表示
        $messageContainer.addClass("display-none");
        aspit.log(xFormData, "_updateOrDeleteFile");
        const xData = {
            method: "POST"
            , dataType: "json"
            , url: vUrl
            , data: xFormData
            , processData: false
            , contentType: false
            , success: json => {
                aspit.log(json, "_updateOrDeleteFile");
                if (json.resultCode === CODE_SUCCESSFUL) {
                    if (vUrl === URL_DELETE_FILE) {
                        _clearFileName("選択されていません");
                    }
                    xModifyFlag = false;
                } else if (json.resultCode === CODE_DB_ERROR) {
                    xModifyFlag = false;
                    $("#fileUpload_criteriaForm").empty();
                }
                $messageContainer.removeClass("display-none");
                $("#fileUpload_messageText").html(json.resultMessage.replace(/\n/g, "<br>"));
            }
            , error: (xhr, status, error) => {
                aspit.log(xhr, "_updateOrDeleteFile");
                aspit.log(error, "_updateOrDeleteFile");
                $messageContainer.removeClass("display-none");
                $("#fileUpload_messageText").text(json.resultMessage);
            }
            , complete: () => aspit.closeLoadingWait() //処理待ち画像非表示化
        };
        $.ajax(xData);
    };

    //登録済みの画像を表示
    const xFileName = $("#fileUpload_fileIdName").val();
    if (xFileName) {
        _setFileName(xFileName);
    }

    //イベント割り当て
    //・レイヤ内でのドラッグ＆ドロップ時=>デフォルト処理無効
    $("#fileUpload_container").on("dragenter", function (event) {
        event.preventDefault();
    }).on("dragover", function (event) {
        event.preventDefault();
    }).on("dragleave", function (event) {
        event.preventDefault();
    }).on("drop", function (event) {
        event.stopPropagation();
        event.preventDefault();
    });

    //・ドラッグ要素がドロップ要素に入った時=>領域の色を変える＆デフォルト処理無効
    //・ドラッグ要素がドロップ要素中にある間=>デフォルト処理無効
    //・ドラッグ要素がドロップ要素から出た処理=>領域の色を戻す＆デフォルト処理無効
    //・ドロップ時=>ファイル選択処理を起動する
    $("#fileUpload_fileContainer").on("dragenter", function (event) {
        event.stopPropagation();
        event.preventDefault();
        $(this).addClass("dragover");
    }).on("dragover", function (event) {
        event.stopPropagation();
        event.preventDefault();
    }).on("dragleave", function (event) {
        event.stopPropagation();
        event.preventDefault();
        $(this).addClass("dragover");
    }).on("drop", (function (selectFile, confirm) {
        return function (event) {
            event.stopPropagation();
            event.preventDefault();
            const xData = event.originalEvent.dataTransfer;
            const xFiles = xData.files;
            if (xFiles) {
                if ($fileImage.attr("src") !== "") {
                    if (!confirm("ファイルの選択を上書きしてよろしいですか？")) {
                        return;
                    }
                }
                //ファイル選択処理呼び出し
                selectFile(xFiles[0]);
            }
        };
    })(_selectFile, confirm));


    //・ファイル選択ボタン押下時=>隠しフォームの<input type="file">の押下時処理を起動する=>ファイル選択処理へ
    $fileSelect.on("click", function () {
        $fileSelect.prop("disabled", true);
        $file.trigger("click");
        window.setTimeout(() => {
            $fileSelect.prop("disabled", false);
        }, 100);
    });

    //・ファイルキャンセルボタン押下時=>選択したファイルを取り消す
    $fileCancel.on("click", (function (confirm, clearFileName) {
        return function () {
            if ($fileImage.attr("src") !== "") {
                if (!confirm("ファイルの選択を取り消してよろしいですか？")) {
                    return;
                }
            }
            //ファイルのクリア、画像のクリア、ファイル名＝「選択されていません」、選択ボタン表示、キャンセルボタン非表示
            clearFileName("選択されていません");
        };
    })(confirm, _clearFileName));

    //・隠しフォームの<input type="file">の変更時=>ファイル選択処理を起動する
    $file.on("change", function () {
        if (this.files && this.files.length > 0) {
            _selectFile(this.files[0]);
        }
    });

    //・登録ボタン押下時=>アップロード処理起動
    $upload.on("click", function () {
        if (!confirm("選択したファイルを登録します。\nよろしいですか？")) {
            return;
        }
        $upload.prop("disabled", true);
        _uploadFile();
        window.setTimeout(() => {
            $upload.prop("disabled", false);
        }, 100);
    });

    //・削除ボタン押下時=>削除処理起動
    $delete.on("click", function () {
        if (!confirm("ファイルを削除します。よろしいですか？")) {
            return;
        }
        $delete.prop("disabled", true);
        _deleteFile();
        window.setTimeout(() => {
            $delete.prop("disabled", false);
        }, 100);
    });

    //・レイヤを閉じる場合に確認処理を入れる
    const xBackupFunction = afConfirmCloseLayer;
    afConfirmCloseLayer = function (vLayerLevel) { // jshint ignore:line
        if (xModifyFlag) {
            //入力内容が破棄されますが、よろしいですか？
            if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                return false;
            }
        }
        afConfirmCloseLayer = xBackupFunction; // jshint ignore:line
        return true;
    };
}

//endregion
