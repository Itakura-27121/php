/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global scrollForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_MEISAI_FOR_APPEND: false */
/*global URL_LOAD_LAYER_DETAIL: false */
/*global URL_UPDATE_RECORDS: false */
/*global URL_GET_SEISAN_SHIIRE_DAY: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global FC_MODE: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
//TODO: スマートフォン版が無い場合は、スマートフォン専用処理を削除してください。

/**
 * 「買掛照合」画面用JavaScriptファイル
 *
 * @version  Rev 24.10.10 V2A9-1056 売掛照合と買掛照合のPHP化対応（s-1333） 新規作成 by 森口・高柳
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
// ポップアップウィンドウ
let windowTsf050;
//編集フラグ
let isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
let dfd_kigyo;
let dfd_shiiresaki;
let dfd_tenpo;
//精算仕入日用
let seisanShiireGetsudo;
let seisanShiireDayFrom;
let seisanShiireDayTo;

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
        //TODO: エラー画面で必要な処理がある場合ここに実装が必要です。
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        //TODO: 上記の「.prop("disabled", true)」ボタン連打対応している
        //TODO: ボタン押下イベントを独自で追加すると連打対応がされないため、基本的にボタン押下イベントはここに追加する事
        switch (this.id) {
            case "commandLoadLayerDetail":
                //レイヤ表示（コマンドリスト）
                asOnClick_loadLayerDetail();
                break;
            case "commandGotoTsf050_loadLayerDetail":
                //画面遷移（コマンドリスト）
                asOnClick_gotoTsf050();
                break;
            case "commandUpdateRecords":
                //更新（コマンドリスト）
                asOnClick_updateRecords();
                break;

            case "commandDummy":
                //ダミー（コマンドリスト）
                alert("コマンド部のダミーです");
                break;
            case "commandUpdate":
                //更新ダミー（コマンドリスト）
                alert("コマンド部の更新ダミーです");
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
                asOnClick_loadMeisai();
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
            case "img_targetDateFrom_calender":
                //精算仕入日（開始日）（抽出条件コンテンツ・カレンダー）
                targetDateFrom.openCalendar();
                break;
            case "img_targetDateTo_calender":
                //精算仕入日（終了日）（抽出条件コンテンツ・カレンダー）
                targetDateTo.openCalendar();
                break;


        }
        window.setTimeout(() => {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * TODO: 動作確認のためのダミーボタン用・後で消してください
     */
    $("#dummy_loadMeisai").click(function () {
        asOnClick_loadMeisai();
    });
    $("#dummy_loadLayerDetail").click(function () {
        asOnClick_loadLayerDetail();
    });
    $(document).on("click", "#actionInsert_loadLayerDetail", function () {
        alert("ダミーです");
    });
    $("#dummy_gotoTsf050").click(function () {
        asOnClick_gotoTsf050();
    });


    /*--------------------
     * DateObj取得
     */
    aspit.setCalenderCallChangeEvent();
    aspit.setStandardMinYear(MIN_YEAR);
    aspit.setStandardMaxYear(MAX_YEAR);

    // 精算仕入日（開始日,終了日）
    targetDateFrom = aspit.getDateObj("targetDateFrom", "精算仕入日（開始日）");
    targetDateTo = aspit.getDateObj("targetDateTo", "精算仕入日（終了日）");
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //企業セレクト用
    let $kigyo = $("#kigyo");
    let kigyoCriteriaFactory;
    if ($kigyo.length) {
        kigyoCriteriaFactory = function () {
            return {
                "checkTrueFcKubun": 0,
            };
        };
        dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての企業"
        }]);
        //検索フォーム：企業セレクトの変更イベント
        $(document).on("change", "#kigyo", function () {
            //処理待ち画像表示
            aspit.openLoadingWait();
            dfd_shiiresaki()
                .then(dfd_tenpo)
                .then(() => asChangeSelectBoxKigyoOrShiiresaki())
                .fail(function () {
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                })
                .always(aspit.closeLoadingWait);
        });
    } else {
        dfd_kigyo = aspit.createDummyDeferred();
    }
    //仕入先セレクト用
    let $shiiresaki = $("#shiiresaki");
    let shiiresakiCriteriaFactory;
    if ($shiiresaki.length) {
        shiiresakiCriteriaFactory = function () {
            const fixOnly = ($kigyo.val() === "0");
            return {
                "fcmode": FC_MODE,
                "kigyoCode": $kigyo.val(),
                "filterAspitShiiresakiOnly": 1,
                "fixOnly": fixOnly,
            };
        };
        dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresaki", "#shiiresaki", "code", "name", shiiresakiCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての仕入先"
        }]);
        //検索フォーム：仕入先セレクトの変更イベント
        $(document).on("change", "#shiiresaki", function () {
            //処理待ち画像表示
            aspit.openLoadingWait();
            dfd_tenpo()
                .then(() => asChangeSelectBoxKigyoOrShiiresaki())
                .fail(function () {
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                })
                .always(aspit.closeLoadingWait);
        });
    } else {
        dfd_shiiresaki = aspit.createDummyDeferred();
    }
    //店舗セレクト用
    let $tenpo = $("#tenpo");
    let tenpoCriteriaFactory;
    if ($tenpo.length) {
        tenpoCriteriaFactory = function () {
            const fixOnly = ($kigyo.val() === "0") || ($shiiresaki.val() === "0");
            return {
                "fcmode": FC_MODE,
                "kigyoCode": $kigyo.val(),
                "shiiresakiCode": $shiiresaki.val(),
                "shiiresakiFilter": 1,
                "checkTrueFcKubun": 0,
                "fixOnly": fixOnly,
            };
        };
        dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "code", "name", tenpoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての店舗"
        }]);
    } else {
        dfd_tenpo = aspit.createDummyDeferred();
    }
    /*--------------------
     * 検索レイヤ表示用
     */
    //企業検索レイヤ
    aspit.addSearchLayer("kigyo", "#idKigyoSearch", 1, "#kigyo", "code", "name", kigyoCriteriaFactory);
    //仕入先検索レイヤ
    aspit.addSearchLayer("shiiresaki", "#idShiiresakiSearch", 1, "#shiiresaki", "code", "name", shiiresakiCriteriaFactory);
    //店舗検索レイヤ
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "code", "name", tenpoCriteriaFactory);
    //TODO この行以降にラジオボタンやセレクトボックスの「change」イベントなどを記載する事
    //TODO ！！！ ボタン押下については、連打対応が必要なため「テキストボタン・画像ボタンのアクション呼び出し」に記載する事 ！！！
    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：精算仕入日(radio)の変更イベント
    $(document).on("change", "#searchConditions input[name=searchConditions]", asChangeSearchConditions);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", function () {
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit", function () {
        this.prevValue = this.value;
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", () => {
        isModified_meisaiForm = true;
    });

    //明細部：リンク押下
    $(document).on("click", "#detailTable_loadMeisai span.link-text", (event) => {
        asOnClick_loadLayerDetail($(event.currentTarget).data("row-number"));
    });

    /*--------------------
     * スクロールイベント割り当て
     *
     * ※スマートフォンの場合のみ有効
     */
    if (aspit.isSmartphone()) {
        $(document).scroll(() => {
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
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    $("input[name=kingakuDisplayKubun]").val([aspit.loadCookie("kingakuDisplayKubun", 0)]);
    //表示制御
    asToggleSearchBlock(true);
    asChangeSearchConditions();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandLoadLayerDetail,#commandGotoTsf050,#commandDummy").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    // 仕入先
    dfd_kigyo()
        .then(dfd_shiiresaki)
        .then(dfd_tenpo)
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
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "買掛照合"))) {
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

//region index用の関数（検索条件画面）

/**
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock(vFlg) {
//    if (aspit.isSmartphone()) {
//        $("#criteriaArea, #requestAdditionContainer").toggle(vFlg);
//        $("#commandToggleCriteria").toggleClass("display-none", vFlg);
//        if (vFlg) {
//            aspit.scrollTop();
//        }
//    } else {
    aspit.toggleSearchBlock(vFlg);
//    }
}

/**
 * 検索条件（月度/日付）の変更時処理。
 *
 */
function asChangeSearchConditions() {
    const $targetGetsudoArea = $("#targetGetsudo");
    const $targetDateFromToArea = $("#targetDateFromTo");
    const $targetDateToArea = $("#targetDateTo select");
    const $img_targetDateTo_calender = $("#img_targetDateTo_calender");
    const $img_targetDateTo_calender_off = $("#img_targetDateTo_calender_off");
    switch ($(searchForm.searchConditions).filter(":checked").val()) {
        case "1":
            //月度指定
            $targetGetsudoArea.show();
            $targetDateFromToArea.hide();
            break;
        case "2":
            //単日指定
            $targetGetsudoArea.hide();
            $targetDateFromToArea.show();
            $targetDateToArea.prop("disabled", true);
            $img_targetDateTo_calender.hide();
            $img_targetDateTo_calender_off.show();
            break;
        case "3":
            //範囲指定
            $targetGetsudoArea.hide();
            $targetDateFromToArea.show();
            $targetDateToArea.prop("disabled", false);
            $img_targetDateTo_calender.show();
            $img_targetDateTo_calender_off.hide();
            break;
    }
}

/**
 * 企業・仕入先セレクトボックス変更時処理。
 *
 * 選択企業・仕入先から月度,月度開始日,月度終了日を求めて精算仕入日にセットする
 *
 */
function asChangeSelectBoxKigyoOrShiiresaki() {

    const dfd = $.Deferred();
    let xMergeData = [
        {"name": "kigyoCode", "value": $("#kigyo").val()},
        {"name": "shiiresakiCode", "value": $("#shiiresaki").val()},
        {"name": "fcmode", "value": FC_MODE},
    ];
    const xData = aspit.getFormData(null, xMergeData);
    aspit.log(xData, "asChangeSelectBoxKigyoOrShiiresaki");
    aspit.ajaxJSON({
        name: "asChangeSelectBoxKigyoOrShiiresaki",
        url: URL_GET_SEISAN_SHIIRE_DAY,
        data: xData,
        success: function (json) {
            /**
             * @typedef json
             * @property seisanShiireGetsudo
             * @property seisanShiireDayFrom
             * @property seisanShiireDayTo
             */
            if (json.resultCode === CODE_SUCCESSFUL) {
                seisanShiireGetsudo = json.seisanShiireGetsudo;
                seisanShiireDayFrom = json.seisanShiireDayFrom;
                seisanShiireDayTo = json.seisanShiireDayTo;
                $("#targetGetsudo_Y").val(seisanShiireGetsudo.substring(0, 4));
                $("#targetGetsudo_M").val(seisanShiireGetsudo.substring(5, 7));
                $("#targetDateFrom_Y").val(seisanShiireDayFrom.substring(0, 4));
                $("#targetDateFrom_M").val(seisanShiireDayFrom.substring(5, 7));
                $("#targetDateFrom_D").val(seisanShiireDayFrom.substring(8, 10));
                $("#targetDateTo_Y").val(seisanShiireDayTo.substring(0, 4));
                $("#targetDateTo_M").val(seisanShiireDayTo.substring(5, 7));
                $("#targetDateTo_D").val(seisanShiireDayTo.substring(8, 10));
                dfd.resolve();
            } else {
                dfd.reject();
                aspit.log(getAspitMessage(json.resultCode), "asChangeSelectBoxKigyoOrShiiresaki");
            }
        },
        error: function () {
            dfd.reject();
        },
        complete: aspit.closeLoadingWait
    });
    return dfd.promise();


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

//同時実行抑止のための、明細追加可否フラグ
let appendable_loadMeisai = false;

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
    aspit.saveCookie("kingakuDisplayKubun", $("input[name=kingakuDisplayKubun]:checked").val());

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    let searchConditions = $(searchForm.searchConditions).filter(":checked").val();
    switch (searchConditions) {
        case "1"://月度指定
            break;
        case "2"://単日指定
            //日付妥当性チェック
            if (!aspit.validateDateByPrefix("targetDateFrom", "売上日", false, true)) {
                return false;
            }
            break;
        case "3"://範囲指定
            //日付妥当性チェック
            if (!aspit.validateDateByPrefix("targetDateFrom", "売上日(開始日)", false, true)) {
                return false;
            }
            if (!aspit.validateDateByPrefix("targetDateTo", "売上日(終了日)", false, true)) {
                return false;
            }
            //大小比較チェック
            if (!aspit.validateCompareDateByPrefix("targetDateFrom", "targetDateTo", "売上日")) {
                return false;
            }
            //範囲チェック
            if (!aspit.validateRangeDateByPrefix("targetDateFrom", "targetDateTo", 1, "years", "売上日")) {
                return false;
            }
            break;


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
    $("#commandUpdateRecords").addClass("display-none");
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

/**
 * loadMeisai用のスクロール時処理
 */
function asScroll_loadMeisai() {
    if (aspit.isSmartphone()) {
        const $window = $(window);
        if (appendable_loadMeisai) {
            if ($(document).height() - $window.height() <= $window.scrollTop()) {
                //画面下端への到達時
                const randomTimeout = Math.random() * 10 + 1;
                setTimeout(() => {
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
    const $loadingWait = $("#loadingWait_loadMeisai");
    const $endBlock = $("#endBlock_loadMeisai");
    //明細部処理待ち画像表示
    $loadingWait.removeClass("display-none");
    //Ajax呼び出し
    aspit.ajaxHtml({
        name: "as_loadMeisai_forAppend"
        , url: URL_LOAD_MEISAI_FOR_APPEND
        , data: vData
        , success: responseHtml => {
            const $temp = $("<div>").append(responseHtml);
            const resultCode = $temp.find(".resultCode").val() - 0;
            const page = $temp.find(".page").val() - 0;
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
        , error: () => {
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
    const message = getAspitMessage(code);
    asShowMainMessage(message);
    asToggleSearchBlock(false);
}

//endregion

//endregion

//region loadLayerDetail用の関数（詳細レイヤ）

/**
 * loadLayerDetailボタン押下時処理。
 */
function asOnClick_loadLayerDetail(rowNumber) {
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

    //レイヤ表示
    const xMergeData = [{"name": "rowNumber", "value": rowNumber}];
    as_loadLayerDetail(aspit.getFormData(meisaiForm, xMergeData));
}

/**
 * レイヤフォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadLayerDetail() {
    let $obj;
    //コード：コードチェック(最大8桁)
    $obj = $("#code_loadLayerDetail");
    if (!aspit.validateNotEmpty($obj, "コード")) {
        return false;
    }
    if (!aspit.validateNumericCode1($obj, "コード", 8)) {
        return false;
    }

    //名称：最大長チェック(最大30桁)
    $obj = $("#name_loadLayerDetail");
    if (!aspit.validateMaxLength($obj, "名称", 30)) {
        return false;
    }

    //数量：数値チェック(整数8桁・最小値・最大値)
    $obj = $("#amount_loadLayerDetail");
    if (!aspit.validateNotEmpty($obj, "数量")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "数量", 8, 0, minAmount, maxAmount)) {
        return false;
    }

    //倍率：数値チェック(整数4桁,小数3桁)
    $obj = $("#rate_loadLayerDetail");
    if (!aspit.validateNotEmpty($obj, "倍率")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "倍率", 4, 3)) {
        return false;
    }

    //ファイル名：最大長チェック(最大100桁)
    $obj = $("#fileName_loadLayerDetail");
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
function as_loadLayerDetail(vData) {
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
        , name: "as_loadLayerDetail"
        , url: URL_LOAD_LAYER_DETAIL
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerDetail").val();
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

//region updateRecords用の関数（違算消込処理）

/**
 * updateRecordsボタン押下時処理。
 */
function asOnClick_updateRecords() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_updateRecords() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateRecords()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    as_updateRecords(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateRecords() {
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
function as_updateRecords(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateRecords").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateRecords"
        , url: URL_UPDATE_RECORDS
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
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

//region gotoTsf050用の関数（TSF050への画面遷移）

/**
 * gotoTsf050ボタン押下時処理。
 */
function asOnClick_gotoTsf050() {
    if (afConfirmForPageClosing()) {
        //ポップアップ表示
        windowTsf050 = aspit.openWindow(URL_BLANK, "windowTsf050", 1250, 750);
        $("#tsf050Form").submit();
    }
}

//endregion
