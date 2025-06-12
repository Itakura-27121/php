/*以下、グローバル変数定義 */
/*global isTenpo: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global searchForm: false */
/*global meisaiForm: false */
/*global scrollForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_MEISAI_FOR_APPEND: false */
/*global URL_UPDATE_RECORDS: false */
/*global URL_LOAD_LAYER_DETAILS: false */
/*global URL_LOAD_HISTORY_LAYER: false */
/*global URL_KICK_EXE_PREVIEW: false */
/*global URL_KICK_EXE_DOWNLOAD: false */
/*global URL_WAIT_PREVIEW: false */
/*global URL_WAIT_DOWNLOAD: false */
/*global downloadFileForm: false */
/*global layerForm_loadLayerDetails: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
//TODO: スマートフォン版が無い場合は、スマートフォン専用処理を削除してください。

/**
 * 「得意先特別条件承認・確認画面」画面用JavaScriptファイル
 *
 * @version  Rev 25.5.19  V2A9-415 得意先特別条件設定を利用したリベート管理機能開発（s-1179） 新規作成 by 山下
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} displayOrder
 * @property {Object} isShowRequestedDateMethod
 * @property {Object} requestedDateFrom_Y
 * @property {Object} requestedDateFrom_M
 * @property {Object} requestedDateFrom_D
 * @property {Object} requestedDateTo_Y
 * @property {Object} requestedDateTo_M
 * @property {Object} requestedDateTo_D
 * @property {Object} isShowResponseDateMethod
 * @property {Object} responseDateFrom_Y
 * @property {Object} responseDateFrom_M
 * @property {Object} responseDateFrom_D
 * @property {Object} responseDateTo_Y
 * @property {Object} responseDateTo_M
 * @property {Object} responseDateTo_D
 * @property {Object} isShowBeginDateMethod
 * @property {Object} beginDateFrom_Y
 * @property {Object} beginDateFrom_M
 * @property {Object} beginDateFrom_D
 * @property {Object} beginDateTo_Y
 * @property {Object} beginDateTo_M
 * @property {Object} beginDateTo_D
 * @property {Object} isShowEndDateMethod
 * @property {Object} endDateFrom_Y
 * @property {Object} endDateFrom_M
 * @property {Object} endDateFrom_D
 * @property {Object} endDateTo_Y
 * @property {Object} endDateTo_M
 * @property {Object} endDateTo_D
 * @property {Object} isCompletedMethod
 * @property {Object} notChecked
 * @property {Object} checking
 * @property {Object} waitingApproval
 * @property {Object} noAssignee
 * @property {Object} pageLimit
 */

//DateObj
let requestedDateFrom;
let requestedDateTo;
let responseDateFrom;
let responseDateTo;
let beginDateFrom;
let beginDateTo;
let endDateFrom;
let endDateTo;
//TODO:後で消す
const isShiiresaki = true;
//編集フラグ
let isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
let dfd_kigyo;
let dfd_tenpo;
let dfd_shiiresaki;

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
            case "commandLoadLayerDetails":
                //レイヤ表示（コマンドリスト）
                asOnClick_loadLayerDetails();
                break;
            case "commandKickExePreview":
                //プレビューEXE起動（コマンドリスト）
                asOnClick_kickExePreview();
                break;
            case "commandUpdateRecords":
                //更新（コマンドリスト）
                asOnClick_updateRecords();
                break;
            case "commandKickExeDownload":
                //ダウンロード（コマンドリスト）
                asOnClick_kickExeDownload();
                break;
            case "commandLoadHistoryLayer":
                //履歴レイヤ（コマンドリスト）
                asOnClick_loadHistoryLayer();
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
            case "img_requestedDateFrom_calender":
                //依頼日（抽出条件コンテンツ・カレンダー）
                requestedDateFrom.openCalendar();
                break;
            case "img_requestedDateTo_calender":
                //依頼日（抽出条件コンテンツ・カレンダー）
                requestedDateTo.openCalendar();
                break;
            case "img_responseDateFrom_calender":
                //回答希望日（抽出条件コンテンツ・カレンダー）
                responseDateFrom.openCalendar();
                break;
            case "img_responseDateTo_calender":
                //回答希望日（抽出条件コンテンツ・カレンダー）
                responseDateTo.openCalendar();
                break;
            case "img_beginDateFrom_calender":
                //開始日（抽出条件コンテンツ・カレンダー）
                beginDateFrom.openCalendar();
                break;
            case "img_beginDateTo_calender":
                //開始日（抽出条件コンテンツ・カレンダー）
                beginDateTo.openCalendar();
                break;
            case "img_endDateFrom_calender":
                //終了日（抽出条件コンテンツ・カレンダー）
                endDateFrom.openCalendar();
                break;
            case "img_endDateTo_calender":
                //終了日（抽出条件コンテンツ・カレンダー）
                endDateTo.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_loadMeisai();
                break;
            case "loadMeisai_preview":
                //データ出力（明細部）
                //TODO: 明細部の帳票出力実装時、以下のような感じのメソッドで呼ぶこと
                //asOnClick_meisaiPreview();
                asShowMainMessage("データ出力を使う場合、asOnClick_meisaiPreview()のようなメソッドを呼ぶように要修正");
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
                $(meisaiForm).find("input.delete").prop("checked", true);
                break;
            case "loadMeisai_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.delete").prop("checked", false);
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
    $("#dummy_loadLayerDetails").click(function () {
        asOnClick_loadLayerDetails();
    });
    $(document).on("click", "#actionInsert_loadLayerDetails", function () {
        alert("ダミーです");
    });
    $("#dummy_loadHistoryLayer").click(function () {
        asOnClick_loadHistoryLayer();
    });
    $(document).on("click", "#tabArea_loadHistoryLayer .criteria-tab-item-off", function () {
        asOnClick_loadHistoryLayer_tab(this);
    });
    $(document).on("click", "#downloadTable_loadHistoryLayer .show-detail, #previewTable_loadHistoryLayer .show-detail", function () {
        asOnClick_loadHistoryLayer_detailLink(this);
    });
    $(document).on("click", "#detailArea_loadHistoryLayer .download-file", function () {
        downloadFile(this);
    });
    $(document).on("click", "#detailArea_loadHistoryLayer .preview-file", function () {
        previewFile(this);
    });
    $("#dummy_kickExePreview").click(function () {
        asOnClick_kickExePreview();
    });
    $("#dummy_kickExeDownload").click(function () {
        asOnClick_kickExeDownload();
    });


    /*--------------------
     * DateObj取得
     */
    aspit.setCalenderCallChangeEvent();
    aspit.setStandardMinYear("2023");
    aspit.setStandardMaxYear("2027");
    // aspit.setStandardMinYear(MIN_YEAR);
    // aspit.setStandardMaxYear(MAX_YEAR);
    //依頼日
    requestedDateFrom = aspit.getDateObj("requestedDateFrom", "依頼日", "");
    requestedDateTo = aspit.getDateObj("requestedDateTo", "依頼日", "");
    //回答希望日
    responseDateFrom = aspit.getDateObj("responseDateFrom", "回答希望日", "");
    responseDateTo = aspit.getDateObj("responseDateTo", "回答希望日", "");
    //開始日
    beginDateFrom = aspit.getDateObj("beginDateFrom", "開始日", "");
    beginDateTo = aspit.getDateObj("beginDateTo", "開始日", "");
    //終了日
    endDateFrom = aspit.getDateObj("endDateFrom", "終了日", "");
    endDateTo = aspit.getDateObj("endDateTo", "終了日", "");

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    let kigyoCriteriaFactory;
    let tenpoCriteriaFactory;
    let shiiresakiCriteriaFactory;
    if (isShiiresaki) {
        dfd_shiiresaki = aspit.createDummyDeferred();
        const $kigyo = $("#kigyo");
        //企業セレクトボックス
        kigyoCriteriaFactory = function () {
            return {
                "checkTrueFcKubun": 0
            };
        };
        dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, null, false, [{
            value: "0",
            text: "全ての企業"
        }]);
        //店舗セレクトボックス
        tenpoCriteriaFactory = function () {
            let kigyoCode = 0;
            if ($kigyo.length) {
                kigyoCode = $kigyo.val();
            }
            return {
                "kigyoCode": kigyoCode,
            };
        };
        dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての店舗"
        }]);
    } else {
        dfd_kigyo = aspit.createDummyDeferred();
        const $kigyo = $("#kigyo");
        const $tenpo = $("#tenpo");
        //仕入先セレクトボックス
        shiiresakiCriteriaFactory = function () {
            let kigyoCode = 0;
            let tenpoCode = 0;
            const tenpoPkey = $tenpo.val() - 0;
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
            };
        };
        dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresakiAndDeliveryBumon", "#shiiresaki", "value", "name", shiiresakiCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての仕入先"
        }]);

        if (isTenpo) {
            dfd_tenpo = aspit.createDummyDeferred();
        } else {
            //店舗セレクトボックス
            tenpoCriteriaFactory = function () {
                let kigyoCode = 0;
                if ($kigyo.length) {
                    kigyoCode = $kigyo.val();
                }
                return {
                    "kigyoCode": kigyoCode,
                };
            };
            dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
                value: "0",
                text: "全ての店舗"
            }]);
        }
    }
    /*--------------------
     * 検索レイヤ表示用
     */
    if (isShiiresaki) {
        aspit.addSearchLayer("kigyo", "#idKigyoSearch", 1, "#kigyo", "code", "name", kigyoCriteriaFactory);
        aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "pkey", "name", tenpoCriteriaFactory);
    } else {
        aspit.addSearchLayer("shiiresaki", "#idShiiresakiSearch", 1, "#shiiresaki", "code", "name", shiiresakiCriteriaFactory);
        if (!isTenpo) {
            aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "pkey", "name", tenpoCriteriaFactory);
        }
    }

    //TODO この行以降にラジオボタンやセレクトボックスの「change」イベントなどを記載する事
    //TODO ！！！ ボタン押下については、連打対応が必要なため「テキストボタン・画像ボタンのアクション呼び出し」に記載する事 ！！！
    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：依頼日・指定
    $(document).on("change", "#searchForm input[name=isShowRequestedDateMethod]", asChangeIsShowRequestedDateMethod);
    //検索フォーム：回答希望日・指定
    $(document).on("change", "#searchForm input[name=isShowResponseDateMethod]", asChangeIsShowResponseDateMethod);
    //検索フォーム：開始日・指定
    $(document).on("change", "#searchForm input[name=isShowBeginDateMethod]", asChangeIsShowBeginDateMethod);
    //検索フォーム：終了日・指定
    $(document).on("change", "#searchForm input[name=isShowEndDateMethod]", asChangeIsShowEndDateMethod);
    //検索フォーム：状態・指定
    $(document).on("change", "#searchForm input[name=isCompletedMethod]", asChangeIsCompletedMethod);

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
    $(searchForm.displayOrder).prop("checked", aspit.loadCookie("displayOrder", 0));
    //表示制御
    asToggleSearchBlock(true);
    asChangeIsShowRequestedDateMethod();
    asChangeIsShowResponseDateMethod();
    asChangeIsShowBeginDateMethod();
    asChangeIsShowEndDateMethod();
    asChangeIsCompletedMethod();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandLoadLayerDetails,#commandKickExePreview,#commandKickExeDownload,#commandLoadHistoryLayer,#commandDummy").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    if (isShiiresaki) {
        dfd_kigyo()
            .then(dfd_tenpo)
            .fail(function () {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            })
            .always(aspit.closeLoadingWait);
    } else {
        if (isTenpo) {
            dfd_shiiresaki()
                .fail(function () {
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                })
                .always(aspit.closeLoadingWait);
        } else {
            dfd_shiiresaki()
                .then(dfd_tenpo)
                .fail(function () {
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                })
                .always(aspit.closeLoadingWait);
        }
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
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "得意先特別条件承認・確認画面"))) {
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
 * 依頼日・指定の変更時処理。
 */
function asChangeIsShowRequestedDateMethod() {
    const $img_requestedDateFrom_calender = $("#img_requestedDateFrom_calender");
    const $img_requestedDateTo_calender = $("#img_requestedDateTo_calender");
    if ($(searchForm.isShowRequestedDateMethod).filter(":checked").val() === "0") {
        //指定なし
        $(searchForm.requestedDateFrom_Y).prop("disabled", true);
        $(searchForm.requestedDateFrom_M).prop("disabled", true);
        $(searchForm.requestedDateFrom_D).prop("disabled", true);
        $img_requestedDateFrom_calender.hide();
        $(searchForm.requestedDateTo_Y).prop("disabled", true);
        $(searchForm.requestedDateTo_M).prop("disabled", true);
        $(searchForm.requestedDateTo_D).prop("disabled", true);
        $img_requestedDateTo_calender.hide();
    } else {
        //日付範囲指定
        $(searchForm.requestedDateFrom_Y).prop("disabled", false);
        $(searchForm.requestedDateFrom_M).prop("disabled", false);
        $(searchForm.requestedDateFrom_D).prop("disabled", false);
        $img_requestedDateFrom_calender.show();
        $(searchForm.requestedDateTo_Y).prop("disabled", false);
        $(searchForm.requestedDateTo_M).prop("disabled", false);
        $(searchForm.requestedDateTo_D).prop("disabled", false);
        $img_requestedDateTo_calender.show();
    }
}

/**
 * 回答希望日・指定の変更時処理。
 */
function asChangeIsShowResponseDateMethod() {
    const $img_responseDateFrom_calender = $("#img_responseDateFrom_calender");
    const $img_responseDateTo_calender = $("#img_responseDateTo_calender");
    if ($(searchForm.isShowResponseDateMethod).filter(":checked").val() === "0") {
        //指定なし
        $(searchForm.responseDateFrom_Y).prop("disabled", true);
        $(searchForm.responseDateFrom_M).prop("disabled", true);
        $(searchForm.responseDateFrom_D).prop("disabled", true);
        $img_responseDateFrom_calender.hide();
        $(searchForm.responseDateTo_Y).prop("disabled", true);
        $(searchForm.responseDateTo_M).prop("disabled", true);
        $(searchForm.responseDateTo_D).prop("disabled", true);
        $img_responseDateTo_calender.hide();
    } else {
        //日付範囲指定
        $(searchForm.responseDateFrom_Y).prop("disabled", false);
        $(searchForm.responseDateFrom_M).prop("disabled", false);
        $(searchForm.responseDateFrom_D).prop("disabled", false);
        $img_responseDateFrom_calender.show();
        $(searchForm.responseDateTo_Y).prop("disabled", false);
        $(searchForm.responseDateTo_M).prop("disabled", false);
        $(searchForm.responseDateTo_D).prop("disabled", false);
        $img_responseDateTo_calender.show();
    }
}

/**
 * 開始日・指定の変更時処理。
 */
function asChangeIsShowBeginDateMethod() {
    const $img_beginDateFrom_calender = $("#img_beginDateFrom_calender");
    const $img_beginDateTo_calender = $("#img_beginDateTo_calender");
    if ($(searchForm.isShowBeginDateMethod).filter(":checked").val() === "0") {
        //指定なし
        $(searchForm.beginDateFrom_Y).prop("disabled", true);
        $(searchForm.beginDateFrom_M).prop("disabled", true);
        $(searchForm.beginDateFrom_D).prop("disabled", true);
        $img_beginDateFrom_calender.hide();
        $(searchForm.beginDateTo_Y).prop("disabled", true);
        $(searchForm.beginDateTo_M).prop("disabled", true);
        $(searchForm.beginDateTo_D).prop("disabled", true);
        $img_beginDateTo_calender.hide();
    } else {
        //日付範囲指定
        $(searchForm.beginDateFrom_Y).prop("disabled", false);
        $(searchForm.beginDateFrom_M).prop("disabled", false);
        $(searchForm.beginDateFrom_D).prop("disabled", false);
        $img_beginDateFrom_calender.show();
        $(searchForm.beginDateTo_Y).prop("disabled", false);
        $(searchForm.beginDateTo_M).prop("disabled", false);
        $(searchForm.beginDateTo_D).prop("disabled", false);
        $img_beginDateTo_calender.show();
    }
}

/**
 * 終了日・指定の変更時処理。
 */
function asChangeIsShowEndDateMethod() {
    const $img_endDateFrom_calender = $("#img_endDateFrom_calender");
    const $img_endDateTo_calender = $("#img_endDateTo_calender");
    if ($(searchForm.isShowEndDateMethod).filter(":checked").val() === "0") {
        //指定なし
        $(searchForm.endDateFrom_Y).prop("disabled", true);
        $(searchForm.endDateFrom_M).prop("disabled", true);
        $(searchForm.endDateFrom_D).prop("disabled", true);
        $img_endDateFrom_calender.hide();
        $(searchForm.endDateTo_Y).prop("disabled", true);
        $(searchForm.endDateTo_M).prop("disabled", true);
        $(searchForm.endDateTo_D).prop("disabled", true);
        $img_endDateTo_calender.hide();
    } else {
        //日付範囲指定
        $(searchForm.endDateFrom_Y).prop("disabled", false);
        $(searchForm.endDateFrom_M).prop("disabled", false);
        $(searchForm.endDateFrom_D).prop("disabled", false);
        $img_endDateFrom_calender.show();
        $(searchForm.endDateTo_Y).prop("disabled", false);
        $(searchForm.endDateTo_M).prop("disabled", false);
        $(searchForm.endDateTo_D).prop("disabled", false);
        $img_endDateTo_calender.show();
    }
}

/**
 * 終了日・指定の変更時処理。
 */
function asChangeIsCompletedMethod() {
    if ($(searchForm.isCompletedMethod).filter(":checked").val() === "0") {
        //完了以外
        $(searchForm.notChecked).prop("disabled", false);
        $(searchForm.checking).prop("disabled", false);
        $(searchForm.waitingApproval).prop("disabled", false);
        if (!isShiiresaki) {
            $(searchForm.noAssignee).prop("disabled", false);
        }
    } else {
        //完了
        $(searchForm.notChecked).prop("disabled", true);
        $(searchForm.checking).prop("disabled", true);
        $(searchForm.waitingApproval).prop("disabled", true);
        if (!isShiiresaki) {
            $(searchForm.noAssignee).prop("disabled", true);
        }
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

//同時実行抑止のための、明細追加可否フラグ
let appendable_loadMeisai = false;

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

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //コード：コードチェック(最大8桁)・大小比較チェック
    const protoCodeMethod = $(searchForm.protoCodeMethod).filter(":checked").val();
    const $protoCodeFrom = $(searchForm.protoCodeFrom);
    const $protoCodeTo = $(searchForm.protoCodeTo);
    const $protoCodeList = $(searchForm.protoCodeList);
    switch (protoCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($protoCodeFrom, "コード", 8)) {
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.validateNumericCode1($protoCodeFrom, "コード", 8)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($protoCodeFrom, "コード(開始)", 8)) {
                return false;
            }
            if (!aspit.validateNumericCode1($protoCodeTo, "コード(終了)", 8)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($protoCodeFrom, $protoCodeTo, "コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            const protoCodeList = aspit.zenkakuToHankaku($protoCodeList.val());
            let xArray = protoCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/).filter(str => (str > ""));
            $protoCodeList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (let xIdx = 0; xIdx < xArray.length; xIdx++) {
                const xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "コード"));
                        aspit.setFocus($protoCodeList);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, name, 1));
                        aspit.setFocus($protoCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 8)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "半角8文字"));
                        aspit.setFocus($protoCodeList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 200) {
                alert("200件まで指定可能です");
                aspit.setFocus($protoCodeList);
                return false;
            }
            $protoCodeList.val(xArray.join("\n"));
            break;
    }
    const $protoName = $("#protoName");
    if ($protoName.length) {
        //名称：最大長チェック(最大30桁)
        if (!aspit.validateMaxLength($protoName, "名称", 30)) {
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
    let $obj;
    const detailCount = $("#detailCount").val() - 0;
    let xIdx;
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

//region updateRecords用の関数（更新処理）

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

//region loadLayerDetails用の関数（詳細レイヤ画面）

/**
 * loadLayerDetailsボタン押下時処理。
 */
function asOnClick_loadLayerDetails() {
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
    as_loadLayerDetails(aspit.getFormData(null, null, null));
}

/**
 * レイヤフォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadLayerDetails() {
    let $obj;
    //コード：コードチェック(最大8桁)
    $obj = $("#code_loadLayerDetails");
    if (!aspit.validateNotEmpty($obj, "コード")) {
        return false;
    }
    if (!aspit.validateNumericCode1($obj, "コード", 8)) {
        return false;
    }

    //名称：最大長チェック(最大30桁)
    $obj = $("#name_loadLayerDetails");
    if (!aspit.validateMaxLength($obj, "名称", 30)) {
        return false;
    }

    //数量：数値チェック(整数8桁・最小値・最大値)
    $obj = $("#amount_loadLayerDetails");
    if (!aspit.validateNotEmpty($obj, "数量")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "数量", 8, 0, minAmount, maxAmount)) {
        return false;
    }

    //倍率：数値チェック(整数4桁,小数3桁)
    $obj = $("#rate_loadLayerDetails");
    if (!aspit.validateNotEmpty($obj, "倍率")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "倍率", 4, 3)) {
        return false;
    }

    //ファイル名：最大長チェック(最大100桁)
    $obj = $("#fileName_loadLayerDetails");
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
function as_loadLayerDetails(vData) {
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
        , name: "as_loadLayerDetails"
        , url: URL_LOAD_LAYER_DETAILS
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerDetails").val();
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

//region loadHistoryLayer用の関数（出力履歴レイヤ）

/**
 * loadHistoryLayerボタン押下時処理。
 */
function asOnClick_loadHistoryLayer() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //確認メッセージ表示
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //レイヤ表示
    as_loadHistoryLayer(aspit.getFormData(null, null, null));
}

/**
 * 履歴レイヤ表示処理。
 *
 * @param {object}  vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {string}  open         初期表示タブ
 * @param {boolean} isProcessing 処理中フラグ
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
        , success: () => {
            const resultCode = $("#resultCode_loadHistoryLayer").val() - 0;
            initialize_loadHistoryLayer(resultCode, open, isProcessing);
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


/**
 * 履歴レイヤの初期化処理。
 *
 * @param {numeric} resultCode   結果コード
 * @param {string}  open         初期表示タブ
 * @param {boolean} isProcessing 処理中フラグ
 */
function initialize_loadHistoryLayer(resultCode, open, isProcessing) {
    //TODO: 以下はレイヤレベル１の場合
    const xLayerLevel = 1;
    switch (resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
            const xExistsProcessing = $("#existsProcessing_loadHistoryLayer").val();

            //レイヤを初期化して表示
            const $progressMessage = $("#progressMessage_loadHistoryLayer");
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
                const openTimestamp = $("#openTimestamp_loadHistoryLayer").val();
                setTimeout((vTimeStamp => () => {
                    // 出力履歴レイヤを表示し続けているとき（TimeStampが履歴レイヤ初期化時から更新されていない時）
                    if ($("#layerLevel1Container").css("display") === "block" && vTimeStamp === $("#openTimestamp_loadHistoryLayer").val()) {
                        const open = $("#tabArea_loadHistoryLayer div.criteria-tab-item-on").data("tabType");
                        const progress = !$("#progressMessage_loadHistoryLayer").hasClass("display-none");
                        as_loadHistoryLayer(aspit.getFormData(null, null, null), open, progress);
                    }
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
    const $criteriaTab_download = $("#criteriaTab_download");
    const $criteriaTab_upload = $("#criteriaTab_upload");
    const $criteriaTab_preview = $("#criteriaTab_preview");
    const $criteriaTabContent_download = $("#criteriaTabContent_download");
    const $criteriaTabContent_upload = $("#criteriaTabContent_upload");
    const $criteriaTabContent_preview = $("#criteriaTabContent_preview");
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
    const $targetRow = $(obj).parents("tr").next();
    if ($targetRow.hasClass("display-none")) {
        $targetRow.removeClass("display-none");
    } else {
        $targetRow.addClass("display-none");
    }
}

//endregion

//region kickExePreview用の関数（帳票生成処理）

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
    as_kickExePreview(aspit.getFormData(searchForm));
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
 * loadMeisai_previewボタン押下時処理。
 */
function asOnClick_meisaiPreview() {
    //プレビュー用Exe起動処理要求
    as_kickExePreview(aspit.getFormData(meisaiForm));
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
        , success: json => { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //履歴レイヤを表示
                as_loadHistoryLayer(aspit.getFormData(null, null, null), "preview", true);
                // 待ち合わせ（初回は2秒）
                setTimeout(() => {
                    as_waitPreview(json);
                }, 2000);
            } else {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region kickExeDownload用の関数（ダウンロード開始処理）

/**
 * kickExeDownloadボタン押下時処理。
 */
function asOnClick_kickExeDownload() {
    //入力内容を検証する
    if (!afValidate_kickExeDownload()) {
        return;
    }

    //TODO: 必要な場合は検索条件の名称を<input type="hidden">に埋め込むと良い

    //ダウンロード用Exe起動処理要求
    as_kickExeDownload(aspit.getFormData(searchForm, null, null));
}

/**
 * ダウンロード用の条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_kickExeDownload() {
    if (!afValidate_loadMeisai()) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * ダウンロード用Exe起動処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_kickExeDownload(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_kickExeDownload"
        , url: URL_KICK_EXE_DOWNLOAD
        , data: vData
        , success: json => { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //履歴レイヤを表示
                as_loadHistoryLayer(aspit.getFormData(null, null, null), "download", true);
                // 待ち合わせ（初回は10秒）
                setTimeout(() => {
                    as_waitDownload(json);
                }, 10000);
            } else {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: () => { // Ajaxエラー時処理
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
    const xMergeData = [
        {"name": "shoriId", "value": jsonOfWaiting.shoriId}
        ,
        {"name": "batchId", "value": jsonOfWaiting.batchId}
    ];
    const xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitPreview"
        , url: URL_WAIT_PREVIEW
        , data: xData
        , success: json => { // 正常系処理
            if ($("#layerLevel1Container").css("display") === "block") {
                if (json.status < 100) {
                    //TODO: 必要ならば処理ステータス表示の更新
                    if (json.status > 0) {
                        $("#shoriStatusPreview_" + jsonOfWaiting.shoriId).text("処理中(" + json.status + "/5)");
                    }
                    //毎秒更新チェック
                    setTimeout(() => {
                        as_waitPreview(jsonOfWaiting);
                    }, 1000);
                } else {
                    //履歴レイヤを表示
                    const open = $("#tabArea_loadHistoryLayer div.criteria-tab-item-on").data("tabType");
                    as_loadHistoryLayer(aspit.getFormData(null, null, null), open, false);
                }
            }
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region waitDownload用の関数（ダウンロード待ち合わせ処理）

/**
 * waitDownloadの処理。
 *
 * ※このサンプルはkickExeDownloadが定義されていない場合、呼び出されません。
 *
 * @param {Object} jsonOfWaiting
 * @typedef {Object} jsonOfWaiting
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} shoriId
 * @property {string} batchId
 */
function as_waitDownload(jsonOfWaiting) {
    //待ち合わせ
    const xMergeData = [
        {"name": "shoriId", "value": jsonOfWaiting.shoriId}
        ,
        {"name": "batchId", "value": jsonOfWaiting.batchId}
    ];
    const xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitDownload"
        , url: URL_WAIT_DOWNLOAD
        , data: xData
        , success: json => { // 正常系処理
            if ($("#layerLevel1Container").css("display") === "block") {
                if (json.status < 100) {
                    //TODO: 必要ならば処理ステータス表示の更新
                    if (json.status > 0) {
                        $("#shoriStatusDownload_" + jsonOfWaiting.shoriId).text("処理中(" + json.status + "/5)");
                    }
                    //毎秒更新チェック
                    setTimeout(() => {
                        as_waitDownload(jsonOfWaiting);
                    }, 1000);
                } else {
                    //履歴レイヤを表示
                    const open = $("#tabArea_loadHistoryLayer div.criteria-tab-item-on").data("tabType");
                    as_loadHistoryLayer(aspit.getFormData(null, null, null), open, false);
                }
            }
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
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
    const xShoriId = $(vObj).data("shoriId");
    aspit.showPdfByPreviewLog(xShoriId, "帳票サンプル");
}

//endregion

//region downloadFile用の関数（指定ファイルのダウンロード）
/**
 * downloadFileの処理。
 *
 * ファイルダウンロード処理。
 *
 * @param {object} vObj クリックされた対象のspanオブジェクト
 */
function downloadFile(vObj) {
    const $this = $(vObj);
    downloadFileForm.sourceType.value = $this.data("sourceType");
    downloadFileForm.shoriId.value = $this.data("shoriId");
    downloadFileForm.submit();
}

//endregion
