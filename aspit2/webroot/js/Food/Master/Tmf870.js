/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global layerForm_loadLayerShimeTime: false */
/*global layerForm_loadLayerHaisou: false */
/*global gotoTmrc00Form: false */
/*global gotoTmf871Form: false */
/*global gotoTmf880Form: false */

/*global URL_LOAD_MEISAI: false */
/*global URL_GET_VALIDATION_RESULT_SHIME_TIME: false */
/*global URL_GET_VALIDATION_RESULT_HAISOU: false */
/*global URL_UPDATE_HAISOU: false */
/*global URL_UPDATE_SHIME_TIME: false */
/*global URL_DELETE_HAISOU: false */
/*global URL_DELETE_SHIME_TIME: false */
/*global URL_LOAD_LAYER_HAISOU: false */
/*global URL_LOAD_LAYER_SHIME_TIME: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
//TODO: スマートフォン版が無い場合は、スマートフォン専用処理を削除してください。

/**
 * 「配送・締時間設定(基本)」画面用JavaScriptファイル
 *
 * @version  Rev 24.7.4   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} customOnly
 * @property {Object} overwriteWithParent
 * @property {Object} activeTenpoOnly
 */

/**
 * 明細フォームの要素定義
 *
 * @typedef {Object} meisaiForm
 * @property {Object} searchType
 */

/**
 * 締時間設定レイヤフォームの要素定義
 *
 * @typedef {Object} layerForm_loadLayerShimeTime
 */

/**
 * 配送設定レイヤフォームの要素定義
 *
 * @typedef {Object} layerForm_loadLayerHaisou
 * @property {Object} isModifyButton
 * @property {Object} isNormalJuchu
 */

//DateObj
//編集フラグ
let isModified_meisaiForm;
let isModified_layerForm;
//セレクトボックス用のDeferredインタフェース
let dfd_eigyosho;
let dfd_kigyo;
let dfd_tenpo;
let dfd_haisouPattern;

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
            case "commandGotoTmrc00":
                //配送確認カレンダ（コマンドリスト）
                asOnClick_gotoTmrc00();
                break;
            case "commandGotoTmf871":
                //配送・締時間設定(臨時)（コマンドリスト）
                alert("TODO 未実装");
                //TODO asOnClick_gotoTmf880();
                break;
            case "commandToggleCriteria":
                //条件表示（コマンドリスト）
                asToggleSearchBlock(true);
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
                //明細：ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "first");
                break;
            case "loadMeisai_prev":
                //明細：ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "prev");
                break;
            case "loadMeisai_next":
                //明細：ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "next");
                break;
            case "loadMeisai_last":
                //明細：ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "last");
                break;
            case "actionCopyParent_loadLayerShimeTime":
                //締時間設定レイヤ：上位設定反映
                asOnClick_parentCopyButton_loadLayerShimeTime();
                break;
            case "actionCopyAll_loadLayerShimeTime":
                //締時間設定レイヤ：一括反映
                asOnClick_allCopyButton_loadLayerShimeTime();
                break;
            case "actionReset_loadLayerShimeTime":
                //締時間設定レイヤ：入力リセット
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize_loadLayerShimeTime(true);
                }
                break;
            case "actionCopy_loadLayerShimeTime":
                //締時間設定レイヤ：複写
                asOnClick_gotoTmf871();
                break;
            case "actionUpdate_loadLayerShimeTime":
                //締時間設定レイヤ：更新
                asOnClick_updateShimeTime();
                break;
            case "actionDelete_loadLayerShimeTime":
                //締時間設定レイヤ：個別設定削除
                asOnClick_deleteShimeTime();
                break;
            case "actionCopyParent_loadLayerHaisou":
                //配送設定レイヤ：上位設定反映
                asOnClick_parentCopyButton_loadLayerHaisou();
                break;
            case "actionCopyAll_loadLayerHaisou":
                //配送設定レイヤ：一括反映
                asOnClick_allCopyButton_loadLayerHaisou();
                break;
            case "actionReset_loadLayerHaisou":
                //配送設定レイヤ：入力リセット
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize_loadLayerHaisou(true);
                }
                break;
            case "actionCopy_loadLayerHaisou":
                //配送設定レイヤ：複写
                asOnClick_gotoTmf871();
                break;
            case "actionUpdate_loadLayerHaisou":
                //配送設定レイヤ：更新
                asOnClick_updateHaisou();
                break;
            case "actionDelete_loadLayerHaisou":
                //配送設定レイヤ：個別設定削除
                asOnClick_deleteHaisou();
                break;
            default:
                //・class指定でイベント発火
                switch (true) {
                    case this.classList.contains("entry-button"):
                        //個別設定（明細部）
                        asOnClick_entryButton(this);
                        break;
                    case this.classList.contains("modify-button"):
                        //設定修正（明細部）
                        asOnClick_modifyButton(this);
                        break;
                }
        }
        window.setTimeout(() => {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //営業所セレクト用
    const eigyoshoCriteriaFactory = () => {
        return {};
    };
    dfd_eigyosho = aspit.createSelectboxDeferred("eigyosho", "#idEigyosho", "code", "name", eigyoshoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての営業所",
    }]);
    //企業セレクト用
    const kigyoCriteriaFactory = () => {
        return {};
    };
    dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#idKigyo", "code", "name", kigyoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての企業",
    }]);
    //店舗セレクト用
    const tenpoCriteriaFactory = () => {
        return {
            kigyoCode: $("#idKigyo").val(),
        };
    };
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#idTenpo", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての店舗",
    }]);
    //配送パターンセレクト用
    const haisouPatternCriteriaFactory = () => {
        const xKigyoCode = $("#idKigyo").val();
        const xFixOnly = (xKigyoCode === "0");
        return {
            fixOnly: xFixOnly,  // preDataValue のみ表示するために必要
            kigyoCode: xKigyoCode,
            preDataValue: xFixOnly ? [{value: "0", text: "基本配送"}] : [],
        };
    };
    dfd_haisouPattern = aspit.createSelectboxDeferred("shiiresakiDeliveryPattern", "#idHaisouPattern", "code", "name", haisouPatternCriteriaFactory, "", false);

    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.addSearchLayer("eigyosho", "#idEigyoshoSearch", 1, "#idEigyosho", "code", "name", eigyoshoCriteriaFactory);
    aspit.addSearchLayer("kigyo", "#idKigyoSearch", 1, "#idKigyo", "code", "name", kigyoCriteriaFactory);
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#idTenpo", "pkey", "name", tenpoCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //変更イベント：企業セレクト
    $(document).on("change", "#idKigyo", () => {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //店舗、配送パターンを初期化
        jQuery.when(
            dfd_tenpo(),
            dfd_haisouPattern()
        ).fail(() => {
            asToggleSearchBlock(false);
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }).always(aspit.closeLoadingWait);
    });
    //変更イベント：表示条件１行目
    $(document).on("change", "#searchForm input[name=customOnly]", asChangeCustomOnly);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", () => {
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit", () => {
        this.prevValue = this.value;
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", () => {
        isModified_meisaiForm = true;
    });

    /*--------------------
     * 締時間設定レイヤイベント割り当て
     */
    //レイヤ部フォーム：編集フラグの有効可
    $(document).on("change", "#layerForm_loadLayerShimeTime input, #layerForm_loadLayerShimeTime select", () => {
        isModified_layerForm = true;
    });

    /*--------------------
     * 配送設定レイヤイベント割り当て
     */
    //変更イベント：リードタイム
    $(document).on("change", "#detailTable_loadLayerHaisou select[name^=leadTime]", function () {
        asChangeLeadTime($(this).val(), this.id.split("_")[1]);
    });

    //レイヤ部フォーム：編集フラグの有効可
    $(document).on("change", "#layerForm_loadLayerHaisou input, #layerForm_loadLayerHaisou select", () => {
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
    $(searchForm.customOnly).val([aspit.loadCookie("customOnly", 9)]);
    $(searchForm.overwriteWithParent).val([aspit.loadCookie("overwriteWithParent", 0)]);
    $(searchForm.activeTenpoOnly).val([aspit.loadCookie("activeTenpoOnly", 9)]);
    //表示制御
    asToggleSearchBlock(true);
    asChangeCustomOnly();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandGotoTmf871,#commandGotoTmrc00").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    jQuery.when(
        dfd_eigyosho(),
        dfd_kigyo().then(() => jQuery.when(dfd_tenpo(), dfd_haisouPattern()))
    ).fail(() => {
        asToggleSearchBlock(false);
        asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    }).always(aspit.closeLoadingWait);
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "配送・締時間設定(基本)"))) {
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
    if (isModified_layerForm && vLayerLevel === 1) {
        //TODO メッセージの精査
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "配送締時間設定レイヤ"))) {
            return false;
        }
        isModified_layerForm = false;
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
 * 表示条件１行目の変更時処理
 * - "個別設定の登録データのみ表示"選択時、表示条件２行目を非活性にする。
 */
function asChangeCustomOnly() {
    $("input[name=overwriteWithParent]").prop("disabled", ($(searchForm.customOnly).filter(":checked").val() === "1"));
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
    aspit.saveCookie("customOnly", $(searchForm.customOnly).filter(":checked").val());
    aspit.saveCookie("overwriteWithParent", $(searchForm.overwriteWithParent).filter(":checked").val());
    aspit.saveCookie("activeTenpoOnly", $(searchForm.activeTenpoOnly).filter(":checked").val());

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //TODO 入力チェック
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
    const xPrevValue = vObj.prevValue;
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
    //TODO 入力チェック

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
    $("#commandUpdateHaisou").addClass("display-none");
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
            $("#commandUpdateHaisou").removeClass("display-none");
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

//region レイヤ用の押下処理・変更処理

/**
 * 締時間設定レイヤの表示初期処理。
 *
 * @param vResetFlg リセット時のみtrue
 */
function asInitialize_loadLayerShimeTime(vResetFlg) {
    if (vResetFlg) {
        //フォームコンポーネントの初期化
        layerForm_loadLayerShimeTime.reset();
    }
}

/**
 * 配送設定レイヤの表示初期処理。
 *
 * @param vResetFlg リセット時のみtrue
 */
function asInitialize_loadLayerHaisou(vResetFlg) {
    if (vResetFlg) {
        //フォームコンポーネントの初期化
        layerForm_loadLayerHaisou.reset();
    }
    $("select[name^=leadTime]").each(function () {
        asChangeLeadTime($(this).val(), this.id.split("_")[1]);
    });
}

/**
 * 個別設定ボタン押下時処理。
 *
 * @param {Object} vObj 対象オブジェクト
 */
function asOnClick_entryButton(vObj) {
    if ($(meisaiForm.searchType).val() === "1") {
        //配送
        asOnClick_loadLayerHaisou(vObj, false);
    } else {
        //締時間
        asOnClick_loadLayerShimeTime(vObj, false);
    }
}

/**
 * 設定修正ボタン押下時処理。
 *
 * @param {Object} vObj 対象オブジェクト
 */
function asOnClick_modifyButton(vObj) {
    if ($(meisaiForm.searchType).val() === "1") {
        //配送
        asOnClick_loadLayerHaisou(vObj, true);
    } else {
        //締時間
        asOnClick_loadLayerShimeTime(vObj, true);
    }
}

/**
 * 締時間設定レイヤ：上位設定反映ボタン押下時処理。
 */
function asOnClick_parentCopyButton_loadLayerShimeTime() {
    //・締時間
    for (let xIdx = 1; xIdx <= 7; xIdx++) {
        $(`#shimeTime_${xIdx}`).val($(`#parentShimeTime_${xIdx}`).val());
    }
}

/**
 * 配送設定レイヤ：上位設定反映ボタン押下時処理。
 */
function asOnClick_parentCopyButton_loadLayerHaisou() {
    //・リードタイム
    for (let xIdx = 1; xIdx <= 7; xIdx++) {
        const $parent = $(`#parentLeadTime_${xIdx}`);
        if ($parent.val() < 0 || $parent.val() > 14) {
            $(`#leadTime_${xIdx}`).val(-1);
        } else {
            $(`#leadTime_${xIdx}`).val($parent.val());
        }
        asChangeLeadTime($parent.val(), xIdx);
    }
    //・ピッキング日
    for (let xIdx = 1; xIdx <= 7; xIdx++) {
        $(`#picking_${xIdx}`).val($(`#parentPicking_${xIdx}`).val());
    }
    //通常受注の場合
    if (+$(layerForm_loadLayerHaisou.isNormalJuchu).val()) {
        //・特殊休日設定
        //2文字ずつに分割し、1文字目を「第何曜日」、2文字目を「曜日」として解釈し、該当のチェックボックスを選択状態にする
        const xHolidays = $("#parentSpecialHoliday").val().match(/.{2}/g);
        $("input[name^=specialHoliday]").prop("checked", false);
        if (xHolidays) {
            xHolidays.forEach((value) => {
                $(`input[name=specialHoliday_${value.split("")[0]}_${value.split("")[1]}]`).prop("checked", true);
            });
        }
        //・祝祭日休業設定
        $("input[name=publicHoliday]").val([$("#parentPublicHoliday").val()]);
    }
}

/**
 * リードタイム変更時処理。
 *
 * - 締時間の表示制御を行う。
 * - ピッキング日の表示制御を行う。締時間が設定されてない場合、非表示にする。
 *
 * @param {number} vLeadTime 選択値
 * @param {number} vWeekday 曜日(1:日～7:土）
 */
function asChangeLeadTime(vLeadTime, vWeekday) {
    const $shimeTime = $(`#shimeTimeText_${vWeekday}`);
    const $picking = $(`#picking_${vWeekday}`);
    if (+vLeadTime === -1) {
        $shimeTime.text("");
        $picking.val(-1);
        $picking.addClass("display-none");
    } else {
        //・選択曜日の締時間を表示
        const xShimeTime = $(`#shimeTime_${(vWeekday - vLeadTime % 7 + 6) % 7 + 1}`).val();
        $shimeTime.text(xShimeTime);
        if (xShimeTime === "") {
            $picking.val(-1);
            $picking.addClass("display-none");
        } else {
            $picking.removeClass("display-none");
        }
    }
}

/**
 * 締時間設定レイヤ：一括反映ボタン押下時処理。
 */
function asOnClick_allCopyButton_loadLayerShimeTime() {
    const $shimeTime = $("#shimeTimeSource");
    //・締時間の一括反映
    if ($shimeTime.val() > "") {
        $("select[name^=shimeTime]").each(function () {
            $(this).val($shimeTime.val());
        });
    } else {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "締時間"));
        $shimeTime.focus();
    }
}

/**
 * 配送設定レイヤ：一括反映ボタン押下時処理。
 */
function asOnClick_allCopyButton_loadLayerHaisou() {
    const $leadTime = $("#leadTimeSource");
    const $picking = $("#pickingSource");
    //・リードタイムの一括反映
    if ($leadTime.val() > -1) {
        $("select[name^=leadTime]").each(function () {
            $(this).val($leadTime.val());
            asChangeLeadTime($leadTime.val(), this.id.split("_")[1]);
        });
    } else {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "リードタイム"));
        $leadTime.focus();
        return;
    }
    //・ピッキング日の一括反映
    if ($picking.val() > -1) {
        $("select[name^=picking]").each(function () {
            if ($(this).is(":visible")) {
                $(this).val($picking.val());
            }
        });
    } else {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "ピッキング日"));
        $picking.focus();
    }
}

//endregion

//region loadLayerHaisou用の関数（配送設定レイヤ）

/**
 * loadLayerHaisouボタン押下時処理。
 *
 * @param {Object} vObj 対象オブジェクト
 * @param {boolean} vIsModify true：設定修正ボタン、false：個別設定ボタン
 */
function asOnClick_loadLayerHaisou(vObj, vIsModify) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 必要ならば、確認メッセージ表示
    //if (isModified_meisaiForm) {
    //    if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
    //        return;
    //    }
    //}
    //isModified_meisaiForm = false;

    //TODO
    const xData = $(vObj).data();
    const xMergeData = [
        {"name": "createDateTime", "value": 0},
        {"name": "rowNumber", "value": 0},
        {"name": "isModifyButton", "value": vIsModify ? 1 : 0},
        {"name": "isNormalJuchu", "value": $(vObj).data("juchuType") === 1 ? 1 : 0},
    ];

    //レイヤ表示
    as_loadLayerHaisou(aspit.getFormData(null, xMergeData, null));
}

/**
 * レイヤフォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadLayerHaisou() {
    let $obj;
    //コード：コードチェック(最大8桁)
    $obj = $("#code_loadLayerHaisou");
    if (!aspit.validateNotEmpty($obj, "コード")) {
        return false;
    }
    if (!aspit.validateNumericCode1($obj, "コード", 8)) {
        return false;
    }

    //名称：最大長チェック(最大30桁)
    $obj = $("#name_loadLayerHaisou");
    if (!aspit.validateMaxLength($obj, "名称", 30)) {
        return false;
    }

    //数量：数値チェック(整数8桁・最小値・最大値)
    $obj = $("#amount_loadLayerHaisou");
    if (!aspit.validateNotEmpty($obj, "数量")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "数量", 8, 0, minAmount, maxAmount)) {
        return false;
    }

    //倍率：数値チェック(整数4桁,小数3桁)
    $obj = $("#rate_loadLayerHaisou");
    if (!aspit.validateNotEmpty($obj, "倍率")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "倍率", 4, 3)) {
        return false;
    }

    //ファイル名：最大長チェック(最大100桁)
    $obj = $("#fileName_loadLayerHaisou");
    if (!aspit.validateFileName($obj, "ファイル名", 100)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerHaisou(vData) {
    //TODO: 以下はレイヤレベル１の場合
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
    //TODO: 必要ならば、明細Divをクリア・非表示
    //$("#resultContainer").empty().hide();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerHaisou"
        , url: URL_LOAD_LAYER_HAISOU
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerHaisou").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);
                asInitialize_loadLayerHaisou();
            } else {
                asShowMainMessage(getAspitMessage(resultCode));
            }
        }
        , error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadLayerShimeTime用の関数（締時間設定レイヤ）

/**
 * loadLayerShimeTimeボタン押下時処理。
 *
 * @param {Object} vObj 対象オブジェクト
 * @param {boolean} vIsModify true：設定修正ボタン、false：個別設定ボタン
 */
function asOnClick_loadLayerShimeTime(vObj, vIsModify) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 必要ならば、確認メッセージ表示
    //if (isModified_meisaiForm) {
    //    if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
    //        return;
    //    }
    //}
    //isModified_meisaiForm = false;

    //TODO
    const xData = $(vObj).data();
    const xMergeData = [
        {"name": "createDateTime", "value": 0},
        {"name": "rowNumber", "value": 0},
        {"name": "isModifyButton", "value": vIsModify ? 1 : 0},
        {"name": "isNormalJuchu", "value": $(vObj).data("juchuType") === 1 ? 1 : 0},
    ];

    //レイヤ表示
    as_loadLayerShimeTime(aspit.getFormData(null, xMergeData, null));
}

/**
 * レイヤフォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadLayerShimeTime() {
    let $obj;
    //コード：コードチェック(最大8桁)
    $obj = $("#code_loadLayerShimeTime");
    if (!aspit.validateNotEmpty($obj, "コード")) {
        return false;
    }
    if (!aspit.validateNumericCode1($obj, "コード", 8)) {
        return false;
    }

    //名称：最大長チェック(最大30桁)
    $obj = $("#name_loadLayerShimeTime");
    if (!aspit.validateMaxLength($obj, "名称", 30)) {
        return false;
    }

    //数量：数値チェック(整数8桁・最小値・最大値)
    $obj = $("#amount_loadLayerShimeTime");
    if (!aspit.validateNotEmpty($obj, "数量")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "数量", 8, 0, minAmount, maxAmount)) {
        return false;
    }

    //倍率：数値チェック(整数4桁,小数3桁)
    $obj = $("#rate_loadLayerShimeTime");
    if (!aspit.validateNotEmpty($obj, "倍率")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "倍率", 4, 3)) {
        return false;
    }

    //ファイル名：最大長チェック(最大100桁)
    $obj = $("#fileName_loadLayerShimeTime");
    if (!aspit.validateFileName($obj, "ファイル名", 100)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerShimeTime(vData) {
    //TODO: 以下はレイヤレベル１の場合
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
    //TODO: 必要ならば、明細Divをクリア・非表示
    //$("#resultContainer").empty().hide();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerShimeTime"
        , url: URL_LOAD_LAYER_SHIME_TIME
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerShimeTime").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);
            } else {
                asShowMainMessage(getAspitMessage(resultCode));
            }
        }
        , error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region getValidationResultShimeTime用の関数（締時間更新前チェック結果取得）

/**
 * getValidationResultShimeTimeボタン押下時処理。
 *
 * ※getはボタン押下をトリガーにすることは殆どなく、onChangeやフォーカス移動などのタイミングで、
 *   最新のDB値等をJS処理用に取得する目的で用いる。
 */
function asOnClick_getValidationResultShimeTime() {
    //取得実行
    as_getValidationResultShimeTime(aspit.getFormData(null, null, null));
}

/**
 * 取得実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_getValidationResultShimeTime(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getValidationResultShimeTime"
        , url: URL_GET_VALIDATION_RESULT_SHIME_TIME
        , data: vData
        , success: json => { // 正常系処理
            alert("getValidationResultShimeTimeの処理が正常終了しました。取得内容は開発者ツールのコンソールログを確認してください。");
            aspit.log("取得データ＝" + JSON.stringify(json), "as_getValidationResultShimeTime");
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region getValidationResultHaisou用の関数（配送更新前チェック結果取得）

/**
 * getValidationResultHaisouボタン押下時処理。
 *
 * ※getはボタン押下をトリガーにすることは殆どなく、onChangeやフォーカス移動などのタイミングで、
 *   最新のDB値等をJS処理用に取得する目的で用いる。
 */
function asOnClick_getValidationResultHaisou() {
    //取得実行
    as_getValidationResultHaisou(aspit.getFormData(null, null, null));
}

/**
 * 取得実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_getValidationResultHaisou(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getValidationResultHaisou"
        , url: URL_GET_VALIDATION_RESULT_HAISOU
        , data: vData
        , success: json => { // 正常系処理
            alert("getValidationResultHaisouの処理が正常終了しました。取得内容は開発者ツールのコンソールログを確認してください。");
            aspit.log("取得データ＝" + JSON.stringify(json), "as_getValidationResultHaisou");
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region updateHaisou用の関数（配送更新処理）

/**
 * updateHaisouボタン押下時処理。
 */
function asOnClick_updateHaisou() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_updateHaisou() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 入力内容を検証する
    // if (!afValidate_deleteShimeTime()) {
    //     return;
    // }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    as_updateHaisou(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateHaisou() {
    if (!afValidateMeisai_loadMeisai()) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateHaisou(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateHaisou").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateHaisou"
        , url: URL_UPDATE_HAISOU
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            //TODO メッセージはレイヤ上
            $("#messageText_loadLayerHaisou").html(aspit.lfToBr(json.resultMessage));
            $("#messageContainer_loadLayerHaisou").removeClass("display-none");
            $("#detailArea_loadLayerHaisou").empty();

            //asShowMainMessage(json.resultMessage);
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region updateShimeTime用の関数（締時間更新処理）

/**
 * updateShimeTimeボタン押下時処理。
 */
function asOnClick_updateShimeTime() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_updateShimeTime() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 入力内容を検証する
    // if (!afValidate_updateShimeTime()) {
    //     return;
    // }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    as_updateShimeTime(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateShimeTime() {
    if (!afValidateMeisai_loadMeisai()) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateShimeTime(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateHaisou").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateShimeTime"
        , url: URL_UPDATE_SHIME_TIME
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            //TODO メッセージはレイヤ上
            $("#messageText_loadLayerShimeTime").html(aspit.lfToBr(json.resultMessage));
            $("#messageContainer_loadLayerShimeTime").removeClass("display-none");
            $("#detailArea_loadLayerShimeTime").empty();

            //asShowMainMessage(json.resultMessage);
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region deleteHaisou用の関数（配送削除処理）

/**
 * deleteHaisouボタン押下時処理。
 */
function asOnClick_deleteHaisou() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_deleteHaisou() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 入力内容を検証する
    //if (!afValidate_deleteHaisou()) {
    //    return;
    //}
    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    isModified_meisaiForm = false;

    //削除実行
    //TODO: ここで指定するフォームは削除対象データを含むフォームの為、本来は「meisaiForm」等
    as_deleteHaisou(aspit.getFormData(searchForm, null, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteHaisou(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteHaisou"
        , url: URL_DELETE_HAISOU
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            //TODO メッセージはレイヤ上
            $("#messageText_loadLayerHaisou").html(aspit.lfToBr(json.resultMessage));
            $("#messageContainer_loadLayerHaisou").removeClass("display-none");
            $("#detailArea_loadLayerHaisou").empty();

            //asShowMainMessage(json.resultMessage);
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

//region deleteShimeTime用の関数（締時間削除処理）

/**
 * deleteShimeTimeボタン押下時処理。
 */
function asOnClick_deleteShimeTime() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_deleteShimeTime() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 入力内容を検証する
    //if (!afValidate_deleteShimeTime()) {
    //    return;
    //}
    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    isModified_meisaiForm = false;

    //削除実行
    //TODO: ここで指定するフォームは削除対象データを含むフォームの為、本来は「meisaiForm」等
    as_deleteShimeTime(aspit.getFormData(searchForm, null, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteShimeTime(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteShimeTime"
        , url: URL_DELETE_SHIME_TIME
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            //TODO メッセージはレイヤ上
            $("#messageText_loadLayerShimeTime").html(aspit.lfToBr(json.resultMessage));
            $("#messageContainer_loadLayerShimeTime").removeClass("display-none");
            $("#detailArea_loadLayerShimeTime").empty();

            //asShowMainMessage(json.resultMessage);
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

//region gotoTmrc00用の関数（Tmrc00への画面遷移）

/**
 * 「配送確認カレンダ」コマンドボタン押下時処理。
 */
function asOnClick_gotoTmrc00() {
    if (afConfirmForPageClosing()) {
        gotoTmrc00Form.submit();
    }
}

//endregion

//region gotoTmf871用の関数（Tmf871への画面遷移）

/**
 * 「複写」ボタン押下時処理。
 */
function asOnClick_gotoTmf871() {
    if (afConfirmCloseLayer(1)) {
        //TODO 引継ぎ値
        gotoTmf871Form.submit();
    }
}

//endregion

//region gotoTmf880用の関数（Tmf880への画面遷移）

/**
 * 「配送・締時間設定(臨時)」コマンドボタン押下時処理。
 */
function asOnClick_gotoTmf880() {
    if (afConfirmForPageClosing()) {
        gotoTmf880Form.submit();
    }
}

//endregion
