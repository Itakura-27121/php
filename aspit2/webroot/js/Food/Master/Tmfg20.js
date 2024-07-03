/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global scrollForm: false */
/*global URL_GET_DATABASE_TIME: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_MEISAI_FOR_APPEND: false */
/*global URL_UPDATE_RECORDS: false */
/*global URL_LOAD_LAYER_INSERT: false */
/*global URL_LOAD_LAYER_INSERT_COPY: false */
/*global URL_LOAD_INSERT_COPY_MEISAI: false */
/*global URL_LOAD_INSERT_COPY_MEISAI_FOR_APPEND: false */
/*global URL_INSERT_RECORD_COPY: false */
/*global URL_INSERT_RECORD: false */
/*global URL_DELETE_RECORD: false */
/*global URL_KICK_EXE_DOWNLOAD: false */
/*global URL_WAIT_DOWNLOAD: false */
/*global URL_LOAD_UPLOAD_LAYER: false */
/*global URL_UPLOAD_FORM: false */
/*global UPLOAD_FILE_SIZE_MAX_MB: false */
/*global URL_WAIT_UPLOAD: false */
/*global URL_LOAD_HISTORY_LAYER: false */
/*global downloadFileForm: false */
/*global layerForm_loadLayerInsert: false */
/*global MAX_YEAR_HANDLING_DATE: false */
/*global MIN_YEAR_HANDLING_DATE: false */
/*global gotoTmfg21Form: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
//TODO: スマートフォン版が無い場合は、スマートフォン専用処理を削除してください。

/**
 * 「店舗価格マスタ」画面用JavaScriptファイル
 *
 * @version  Rev 24.5.24  V2A9-984 店舗価格マスタの機能追加（s-1291） 新規作成 by 川上
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} pageLimit
 * @property {Object} priceSettingTani
 * @property {Object} fcOwner
 * @property {Object} tenpo
 * @property {Object} shiiresaki
 * @property {Object} daibunrui
 * @property {Object} shokuzaiCodeFrom
 * @property {Object} shokuzaiCodeTo
 * @property {Object} shokuzaiName
 * @property {Object} priceSettingExists
 * @property {Object} kensakuDisplay_daibunrui
 * @property {Object} kensakuDisplay_shokuzai
 * @property {Object} handingEnd
 */

//DateObj
let targetDate_now;
let targetDate_new;
//編集フラグ
let isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
let dfd_fcOwner;
let dfd_tenpo;
let dfd_shiiresaki;
let dfd_daibunrui;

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
            case "commandLoadLayerInsert":
                //レイヤ表示（コマンドリスト）
                asOnClick_loadLayerInsert();
                break;
            case "commandGotoTmfg21":
                //画面遷移（コマンドリスト）
                asOnClick_gotoTmfg21();
                break;
            case "commandUpdateRecords":
                //更新（コマンドリスト）
                asOnClick_updateRecords();
                break;
            case "commandKickExeDownload":
                //ダウンロード（コマンドリスト）
                asOnClick_kickExeDownload();
                break;
            case "commandLoadUploadLayer":
                //アップロード（コマンドリスト）
                asOnClick_loadUploadLayer();
                break;
            case "commandShowLayerDlUlHistory":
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
            case "actionSearchCopy":
                //検索（要求部その他）
                asOnClick_loadInsertCopyMeisai();
                break;
            case "loadInsertCopyMeisai_first":
                //ページネーション処理（明細部）
                asStartPagination_loadInsertCopyMeisai(this, "first");
                break;
            case "loadInsertCopyMeisai_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadInsertCopyMeisai(this, "prev");
                break;
            case "loadInsertCopyMeisai_next":
                //ページネーション処理（明細部）
                asStartPagination_loadInsertCopyMeisai(this, "next");
                break;
            case "loadInsertCopyMeisai_last":
                //ページネーション処理（明細部）
                asStartPagination_loadInsertCopyMeisai(this, "last");
                break;
            case "loadInsertCopyMeisai_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.delete").prop("checked", true);
                break;
            case "loadInsertCopyMeisai_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.delete").prop("checked", false);
                break;
            case "img_reserveDate_now_calender":
                targetDate_now.openCalendar();
                break;
            case "img_reserveDate_new_calender":
                targetDate_new.openCalendar();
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
    $("#dummy_getDatabaseTime").click(function () {
        asOnClick_getDatabaseTime();
    });
    $(document).on("click", ".link-text", function () {
        const priceSettingTani = $(this).data("priceSettingTani");
        const taniCode = $(this).data("taniCode");
        const fcOwnerCode = $(this).data("fcOwnerCode");
        const tenpoCode = $(this).data("tenpoCode");
        const name = $(this).data("name");
        const shiiresakiCode = $(this).data("shiiresakiCode");
        const daibunruiCode = $(this).data("daibunruiCode");
        const shokuzaiCode = $(this).data("shokuzaiCode");
        asOnClick_loadLayerInsert(priceSettingTani, taniCode, fcOwnerCode, tenpoCode, name, shiiresakiCode, daibunruiCode, shokuzaiCode);
    });
    $(document).on("click", "#actionInsert_loadLayerInsert", function () {
        const updateMode = $(".updateMode").attr("data-update-mode");
        const hasOldSetting = $(this).data("hasOldSetting");
        const hasNewSetting = $(this).data("hasNewSetting");
        const fcOwnerCode = $(this).data("fcOwnerCode");
        const tenpoCode = $(this).data("tenpoCode");
        const shiiresakiCode = $(this).data("shiiresakiCode");
        const daibunruiCode = $(this).data("daibunruiCode");
        const shokuzaiCode = $(this).data("shokuzaiCode");
        asOnClick_insertRecord(updateMode, hasOldSetting, hasNewSetting, fcOwnerCode, tenpoCode, shiiresakiCode, daibunruiCode, shokuzaiCode);
    });
    $(document).on("click", "#actionDelete_loadLayerInsert", function () {
        const fcOwnerCode = $(this).data("fcOwnerCode");
        const tenpoCode = $(this).data("tenpoCode");
        const shiiresakiCode = $(this).data("shiiresakiCode");
        const daibunruiCode = $(this).data("daibunruiCode");
        const shokuzaiCode = $(this).data("shokuzaiCode");
        asOnClick_deleteRecord(fcOwnerCode, tenpoCode, shiiresakiCode, daibunruiCode, shokuzaiCode);
    });
    $("#dummy_loadLayerInsertCopy").click(function () {
        asOnClick_loadLayerInsertCopy();
    });
    $(document).on("click", "#actionInsert_loadLayerInsertCopy", function () {
        asOnClick_insertRecordCopy();
    });
    $("#dummy_loadInsertCopyMeisai").click(function () {
        asOnClick_loadInsertCopyMeisai();
    });
    $("#dummy_kickExeDownload").click(function () {
        asOnClick_kickExeDownload();
    });
    $("#dummy_loadUploadLayer").click(function () {
        asOnClick_loadUploadLayer();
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
        alert("帳票出力は未実装です");
    });
    $("#dummy_gotoTmfg21").click(function () {
        asOnClick_gotoTmfg21();
    });


    /*--------------------
     * DateObj取得
     */
    aspit.setCalenderCallChangeEvent();
    // TODO カレンダーの選択範囲について現行を確認
    aspit.setStandardMinYear(2023);
    aspit.setStandardMaxYear(2026);
    targetDate_now = aspit.getDateObj("reserveDate_now", "年月日");
    targetDate_new = aspit.getDateObj("reserveDate_new", "年月日");
    // TODO 参考元の処理を一旦置いている
    // targetDate.minYear = MIN_YEAR_HANDLING_DATE;
    // targetDate.maxYear = MAX_YEAR_HANDLING_DATE;
    /*
    TODO: カレンダーを扱う場合、基本的に「aspit.setCalenderCallChangeEvent()」「aspit.setStandardMinYear()」「aspit.setStandardMaxYear()」を記載する事
    TODO: この３メソッドの後に「aspit.getDateObj()」を記載する事
    aspit.setStandardMinYear(MIN_YEAR);
    aspit.setStandardMaxYear(MAX_YEAR);
    TODO: カレンダーから年月日を取得する例
    targetDate = aspit.getDateObj("targetDate", "年月日", "");
    */
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //FCｵｰﾅｰ名セレクト用
    const fcOwnerCriteriaFactory = function () {
        return {};
        //TODO:条件不十分
    };
    // TODO：fcOwnerKigyoは使用禁止になる予定。kigyoセレクトを改修後に置き換える
    dfd_fcOwner = aspit.createSelectboxDeferred(
        "fcOwnerKigyo",
        "#fcOwner",
        "code",
        "name",
        fcOwnerCriteriaFactory,
        "0",
        false,
        [{value: "0", text: "選択無し"}]
    );
    //店舗セレクト用
    const tenpoCriteriaFactory = function () {
        return {"tankaKubunFilter": 1};
    };
    dfd_tenpo = aspit.createSelectboxDeferred(
        "tenpo",
        "#tenpo",
        "code",
        "name",
        tenpoCriteriaFactory,
        "0",
        false,
        [{value: "0", text: "選択無し"}]
    );
    //仕入先セレクト用
    const shiiresakiCriteriaFactory = function () {
        return {"flagRefineOnlyKigyo": 0};
        //TODO:条件不十分
    };
    dfd_shiiresaki = aspit.createSelectboxDeferred(
        "shiiresaki",
        "#shiiresaki",
        "pkey",
        "name",
        shiiresakiCriteriaFactory,
        "0",
        false,
        [{value: "0", text: "選択無し"}]
    );
    //大分類セレクト用
    const daibunruiCriteriaFactory = function () {
        return {"kigyoCode": 0};
    };
    dfd_daibunrui = aspit.createSelectboxDeferred(
        "daibunrui",
        "#daibunrui",
        "code",
        "name",
        daibunruiCriteriaFactory,
        "0",
        false,
        [{value: "0", text: "選択無し"}]
    );
    // //複写登録画面のFCｵｰﾅｰ名セレクト用
    // const fcOwnerCopyCriteriaFactory = function () {
    //     return {};
    //     //TODO:条件不十分
    // };
    // // TODO：fcOwnerKigyoは使用禁止になる予定。kigyoセレクトを改修後に置き換える
    // dfd_fcOwner = aspit.createSelectboxDeferred(
    //     "fcOwnerKigyo",
    //     "#fcOwnerCopy",
    //     "code",
    //     "name",
    //     fcOwnerCopyCriteriaFactory,
    //     "0",
    //     false,
    //     [{value: "0", text: "選択無し"}]
    // );

    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.addSearchLayer("fcOwnerKigyo", "#idFcOwnerSearch", 1, "#fcOwner", "code", "name", fcOwnerCriteriaFactory);
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "code", "name", tenpoCriteriaFactory);
    aspit.addSearchLayer("shiiresaki", "#idShiiresakiSearch", 1, "#shiiresaki", "pkey", "name", shiiresakiCriteriaFactory);
    aspit.addSearchLayer("daibunrui", "#idDaibunruiSearch", 1, "#daibunrui", "code", "name", daibunruiCriteriaFactory);

    //TODO この行以降にラジオボタンやセレクトボックスの「change」イベントなどを記載する事
    //TODO ！！！ ボタン押下については、連打対応が必要なため「テキストボタン・画像ボタンのアクション呼び出し」に記載する事 ！！！
    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=priceSettingTani]", asChangePriceSettingTani);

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
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadInsertCopyMeisai_page, #loadInsertCopyMeisai_limit", function () {
        asStartPagination_loadInsertCopyMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadInsertCopyMeisai_page, #loadInsertCopyMeisai_limit", function () {
        this.prevValue = this.value;
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", () => {
        isModified_meisaiForm = true;
    });

    /*--------------------
     * 店舗価格登録レイヤイベント割り当て
     */
    //店舗価格登録レイヤ：更新モード ラジオボタンの変更イベント
    $(document).on("change", ".update-mode-radio", function () {
        const selectedValue = $(this).val();
        // 親要素のdata-update-mode属性を更新
        const $updateMode = $(this).closest(".updateMode");
        if ($updateMode.length) {
            $updateMode.attr("data-update-mode", selectedValue);

            // 新価格設定がない場合の処理
            if ($updateMode.attr("data-has-new-setting") === "0") {
                if (selectedValue === "1") {
                    $(".tableItem1").removeClass("display-none");
                    $(".tableItem2").addClass("display-none");
                    $(".tableItem3").addClass("display-none");
                } else {
                    $(".tableItem1").addClass("display-none");
                    $(".tableItem2").removeClass("display-none");
                    $(".tableItem3").removeClass("display-none");
                }
            }

            // 新価格設定がある場合の処理
            if ($updateMode.attr("data-has-new-setting") === "1") {
                if (selectedValue === "1") {
                    $(".tableItem3").addClass("display-none");
                    $(".reserveDate_now_input").removeClass("display-none");
                    $(".reserveDate_now_label").addClass("display-none");
                    $(".settingKubun_now_old_input").removeClass("display-none");
                    $(".settingKubun_now_old_label").addClass("display-none");
                    $(".settingKubun_now_new_input").removeClass("display-none");
                    $(".settingKubun_now_new_label").addClass("display-none");
                    $(".priceSetting_now_old_input").removeClass("display-none");
                    $(".priceSetting_now_old_label").addClass("display-none");
                    $(".priceSetting_now_new_input").removeClass("display-none");
                    $(".priceSetting_now_new_label").addClass("display-none");
                } else {
                    $(".tableItem3").removeClass("display-none");
                    $(".reserveDate_now_input").addClass("display-none");
                    $(".reserveDate_now_label").removeClass("display-none");
                    $(".settingKubun_now_old_input").addClass("display-none");
                    $(".settingKubun_now_old_label").removeClass("display-none");
                    $(".settingKubun_now_new_input").addClass("display-none");
                    $(".settingKubun_now_new_label").removeClass("display-none");
                    $(".priceSetting_now_old_input").addClass("display-none");
                    $(".priceSetting_now_old_label").removeClass("display-none");
                    $(".priceSetting_now_new_input").addClass("display-none");
                    $(".priceSetting_now_new_label").removeClass("display-none");
                }
            }
        }
    });

    //店舗価格登録レイヤ：設定区分 セレクト変更イベント
    //tableItem1
    $(document).on("change", "#settingKubun_now", () => {
        asChangeSettingKubun("now");
    });
    //tableItem2
    $(document).on("change", "#settingKubun_now_old", () => {
        asChangeSettingKubun("now_old");
    });
    $(document).on("change", "#settingKubun_now_new", () => {
        asChangeSettingKubun("now_new");
    });
    //tableItem3
    $(document).on("change", "#settingKubun_new_new", () => {
        asChangeSettingKubun("new_new");
    });


    /*--------------------
     * スクロールイベント割り当て
     *
     * ※スマートフォンの場合のみ有効
     */
    if (aspit.isSmartphone()) {
        $(document).scroll(() => {
            asScroll_loadMeisai();
            asScroll_loadInsertCopyMeisai();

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
    //表示制御
    asToggleSearchBlock(true);
    asChangePriceSettingTani();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandLoadLayerInsert,#commandGotoTmfg21,#commandKickExeDownload,#commandLoadUploadLayer,#commandShowLayerDlUlHistory,#commandDummy").removeClass("display-none");
    }
    //セレクトボックス全部クリア
    $("#fcOwner, #tenpo, #shiiresaki, #daibunrui").empty();
    //セレクトボックス初期化処理
    //TODO: 下記の例のように、aspit.closeLoadingWait()が初期処理の最後にどこかで呼び出されるように実装する必要があります。
    //TODO: 例１）セレクトボックスがある場合(通常)
    //TODO:       →下記のように.then()でメソッドチェーン。
    //TODO:     dfd_kigyo()
    //TODO:         .then(dfd_tenpo)
    //TODO:         .then(dfd_bumon)
    //TODO:         .fail(function () {
    //TODO:             asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    //TODO:         })
    //TODO:         .always(aspit.closeLoadingWait);
    dfd_fcOwner()
        .then(dfd_tenpo)
        .then(dfd_shiiresaki)
        .then(dfd_daibunrui)
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        })
        .always(aspit.closeLoadingWait);
    //TODO: 例２）セレクトボックス初期化後に検索処理を走らせる場合
    //TODO:       →done()で検索処理を呼び、そっちで待ち合わせ画像を非表示化。
    //TODO:     dfd_kigyo()
    //TODO:         .then(dfd_tenpo)
    //TODO:         .then(dfd_bumon)
    //TODO:         .done(function () {
    //TODO:             if (INITIALIZE_SEARCH_FLAG && !vResetFlg) {
    //TODO:                 asInitialize_loadMeisai();
    //TODO:             } else {
    //TODO:                 aspit.closeLoadingWait();
    //TODO:             }
    //TODO:         })
    //TODO:         .fail(function () {
    //TODO:             asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    //TODO:             aspit.closeLoadingWait();
    //TODO:         });
    //TODO: 例３）セレクトボックスが無い場合
    //TODO:       →セレクトボックス初期化は無いので、直で待ち合わせ画像非表示化
    //TODO:     aspit.closeLoadingWait();
    //aspit.closeLoadingWait();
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "店舗価格マスタ"))) {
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
 * 価格設定単位の変更時処理。
 */
function asChangePriceSettingTani() {
    const $fcOwnerSelectArea = $("#fcOwnerSelectArea");
    const $tenpoSelectArea = $("#tenpoSelectArea");
    switch ($(searchForm.priceSettingTani).filter(":checked").val()) {
        case "1":
        case "2":
            //FC or FC+仕入先
            $tenpoSelectArea.hide();
            $fcOwnerSelectArea.show();
            break;
        case "3":
        case "4":
            //店舗 or 店舗+仕入先
            $fcOwnerSelectArea.hide();
            $tenpoSelectArea.show();
            break;
    }
}

/**
 * 設定区分の変更時処理。
 * @param {string} pattern パターンの文字列（"now" or "now_old" or "now_new" or "new_new"）
 */
function asChangeSettingKubun(pattern) {
    const $priceSetting = $(`#priceSetting_${pattern}_suffix`);
    switch ($(`#settingKubun_${pattern}`).val()) {
        case "0":
            //UP率
            $priceSetting.text("％UP　（例）10％UP");
            break;
        case "1":
            //UP額
            $priceSetting.text("円UP　（例）50円UP");
            break;
        case "2":
            //金額
            $priceSetting.text("円　（例）9999.99円");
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

//region getDatabaseTime用の関数（現在日時取得処理）

/**
 * getDatabaseTimeボタン押下時処理。
 *
 * ※getはボタン押下をトリガーにすることは殆どなく、onChangeやフォーカス移動などのタイミングで、
 *   最新のDB値等をJS処理用に取得する目的で用いる。
 */
function asOnClick_getDatabaseTime() {
    //取得実行
    as_getDatabaseTime(aspit.getFormData(null, null, null));
}

/**
 * 取得実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_getDatabaseTime(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getDatabaseTime"
        , url: URL_GET_DATABASE_TIME
        , data: vData
        , success: json => { // 正常系処理
            alert("getDatabaseTimeの処理が正常終了しました。取得内容は開発者ツールのコンソールログを確認してください。");
            aspit.log("取得データ＝" + JSON.stringify(json), "as_getDatabaseTime");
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
        //TODO:後回し
        return;
    }

    /**
     * TODO：明細画面で値変更は無いので要らない？
     if (isModified_meisaiForm) {
     if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
     return;
     }
     }
     isModified_meisaiForm = false;
     */

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("priceSettingTani", $(searchForm.priceSettingTani).val());
    aspit.saveCookie("kensakuDisplay_daibunrui", $(searchForm.kensakuDisplay_daibunrui).val());
    aspit.saveCookie("kensakuDisplay_shokuzai", $(searchForm.kensakuDisplay_shokuzai).val());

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
    //スマートフォン用の明細追加可否フラグを初期化　TODO：必要？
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

//region updateRecords用の関数（店舗価格更新処理）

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

//region loadLayerInsert用の関数（店舗価格登録レイヤ）

/**
 * loadLayerInsertボタン押下時処理。
 *
 * @param vPriceSettingTani 価格設定単位
 * @param vTaniCode 設定単位CD
 * @param vFcOwnerCode FCｵｰﾅｰ企業CD
 * @param vTenpoCode 店舗CD
 * @param vName 名称
 * @param vShiiresakiCode 仕入先CD
 * @param vDaibunruiCode 大分類CD
 * @param vShokuzaiCode 企業食材CD
 */
function asOnClick_loadLayerInsert(vPriceSettingTani, vTaniCode, vFcOwnerCode, vTenpoCode, vName, vShiiresakiCode, vDaibunruiCode, vShokuzaiCode) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    let xMergeData = [];
    xMergeData.push(
        {"name": "priceSettingTani", "value": vPriceSettingTani},
        {"name": "taniCode", "value": vTaniCode},
        {"name": "fcOwnerCode", "value": vFcOwnerCode},
        {"name": "tenpoCode", "value": vTenpoCode},
        {"name": "name", "value": vName},
        {"name": "shiiresakiCode", "value": vShiiresakiCode},
        {"name": "daibunruiCode", "value": vDaibunruiCode},
        {"name": "shokuzaiCode", "value": vShokuzaiCode}
    );
    //レイヤ表示
    as_loadLayerInsert(aspit.getFormData(null, xMergeData, null));
}

/**
 * レイヤフォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadLayerInsert() {
    let $obj;
    //コード：コードチェック(最大8桁)
    $obj = $("#code_loadLayerInsert");
    if (!aspit.validateNotEmpty($obj, "コード")) {
        return false;
    }
    if (!aspit.validateNumericCode1($obj, "コード", 8)) {
        return false;
    }

    //名称：最大長チェック(最大30桁)
    $obj = $("#name_loadLayerInsert");
    if (!aspit.validateMaxLength($obj, "名称", 30)) {
        return false;
    }

    //数量：数値チェック(整数8桁・最小値・最大値)
    $obj = $("#amount_loadLayerInsert");
    if (!aspit.validateNotEmpty($obj, "数量")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "数量", 8, 0, minAmount, maxAmount)) {
        return false;
    }

    //倍率：数値チェック(整数4桁,小数3桁)
    $obj = $("#rate_loadLayerInsert");
    if (!aspit.validateNotEmpty($obj, "倍率")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "倍率", 4, 3)) {
        return false;
    }

    //ファイル名：最大長チェック(最大100桁)
    $obj = $("#fileName_loadLayerInsert");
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
function as_loadLayerInsert(vData) {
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
        , name: "as_loadLayerInsert"
        , url: URL_LOAD_LAYER_INSERT
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerInsert").val();
            if (resultCode === CODE_SUCCESSFUL) {
                asChangeSettingKubun("now");
                asChangeSettingKubun("now_old");
                asChangeSettingKubun("now_new");
                asChangeSettingKubun("new_new");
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

//region loadLayerInsertCopy用の関数（複写登録レイヤ）

/**
 * loadLayerInsertCopyボタン押下時処理。
 */
function asOnClick_loadLayerInsertCopy() {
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
    as_loadLayerInsertCopy(aspit.getFormData(null, null, null));
}

/**
 * レイヤフォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadLayerInsertCopy() {
    let $obj;
    //コード：コードチェック(最大8桁)
    $obj = $("#code_loadLayerInsertCopy");
    if (!aspit.validateNotEmpty($obj, "コード")) {
        return false;
    }
    if (!aspit.validateNumericCode1($obj, "コード", 8)) {
        return false;
    }

    //名称：最大長チェック(最大30桁)
    $obj = $("#name_loadLayerInsertCopy");
    if (!aspit.validateMaxLength($obj, "名称", 30)) {
        return false;
    }

    //数量：数値チェック(整数8桁・最小値・最大値)
    $obj = $("#amount_loadLayerInsertCopy");
    if (!aspit.validateNotEmpty($obj, "数量")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "数量", 8, 0, minAmount, maxAmount)) {
        return false;
    }

    //倍率：数値チェック(整数4桁,小数3桁)
    $obj = $("#rate_loadLayerInsertCopy");
    if (!aspit.validateNotEmpty($obj, "倍率")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "倍率", 4, 3)) {
        return false;
    }

    //ファイル名：最大長チェック(最大100桁)
    $obj = $("#fileName_loadLayerInsertCopy");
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
function as_loadLayerInsertCopy(vData) {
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
        , name: "as_loadLayerInsertCopy"
        , url: URL_LOAD_LAYER_INSERT_COPY
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerInsertCopy").val();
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

//region loadInsertCopyMeisai用の関数（複写登録明細画面）

//同時実行抑止のための、明細追加可否フラグ
let appendable_loadInsertCopyMeisai = false;

/**
 * loadInsertCopyMeisaiボタン押下時処理。
 */
function asOnClick_loadInsertCopyMeisai() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_loadInsertCopyMeisai() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadInsertCopyMeisai()) {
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
    as_loadInsertCopyMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadInsertCopyMeisai() {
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
 * loadInsertCopyMeisai用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadInsertCopyMeisai(vObj, vPaginatorName) {
    const xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisai_loadInsertCopyMeisai()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
        }
        return;
    }
    //検索実行
    as_loadInsertCopyMeisai(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisai_loadInsertCopyMeisai() {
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
function as_loadInsertCopyMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateRecords").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //スマートフォン用の明細追加可否フラグを初期化
    appendable_loadInsertCopyMeisai = false;
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainerCopy"
        , name: "as_loadInsertCopyMeisai"
        , url: URL_LOAD_INSERT_COPY_MEISAI
        , data: vData
        , success: as_loadInsertCopyMeisai_success
        , error: as_loadInsertCopyMeisai_error
        , complete: as_loadInsertCopyMeisai_complete
    });
}

/**
 * as_loadInsertCopyMeisaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadInsertCopyMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadInsertCopyMeisai").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainerCopy").show();
            //スマートフォン用の明細追加可否フラグを立てる
            appendable_loadInsertCopyMeisai = true;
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
 * as_loadInsertCopyMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadInsertCopyMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadInsertCopyMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadInsertCopyMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//region スマートフォンの場合のみ有効な関数（複写登録明細画面）

/**
 * loadInsertCopyMeisai用のスクロール時処理
 */
function asScroll_loadInsertCopyMeisai() {
    if (aspit.isSmartphone()) {
        const $window = $(window);
        if (appendable_loadInsertCopyMeisai) {
            if ($(document).height() - $window.height() <= $window.scrollTop()) {
                //画面下端への到達時
                const randomTimeout = Math.random() * 10 + 1;
                setTimeout(() => {
                    if (appendable_loadInsertCopyMeisai) {
                        if ($(scrollForm).length) {
                            appendable_loadInsertCopyMeisai = false;
                            //明細データの追加処理呼び出し
                            as_loadInsertCopyMeisai_forAppend(aspit.getFormData(scrollForm, null, "next"));
                        }
                    }
                }, randomTimeout);
            }
        }
        //ボタン領域の表示位置制御
        $("#buttonArea_loadInsertCopyMeisai").toggleClass("bottom-fixed", $window.scrollTop() > 40);
    }
}

/**
 * loadInsertCopyMeisai用の明細データの追加処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadInsertCopyMeisai_forAppend(vData) {
    const $loadingWait = $("#loadingWait_loadInsertCopyMeisai");
    const $endBlock = $("#endBlock_loadInsertCopyMeisai");
    //明細部処理待ち画像表示
    $loadingWait.removeClass("display-none");
    //Ajax呼び出し
    aspit.ajaxHtml({
        name: "as_loadInsertCopyMeisai_forAppend"
        , url: URL_LOAD_INSERT_COPY_MEISAI_FOR_APPEND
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
                    appendable_loadInsertCopyMeisai = true;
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
                    as_loadInsertCopyMeisai_forAppend_error(resultCode);
                    break;
            }
        }
        , error: () => {
            as_loadInsertCopyMeisai_forAppend_error(CODE_DB_ERROR);
        }
    });
}

/**
 * as_loadInsertCopyMeisai_forAppendのエラー時処理。
 *
 * @param code エラーメッセージのコード
 */
function as_loadInsertCopyMeisai_forAppend_error(code) {
    $("#resultContainer").empty().hide();
    const message = getAspitMessage(code);
    asShowMainMessage(message);
    asToggleSearchBlock(false);
}

//endregion

//endregion

//region insertRecordCopy用の関数（店舗価格複写登録処理）

/**
 * insertRecordCopyボタン押下時処理。
 */
function asOnClick_insertRecordCopy() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_insertRecordCopy() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 入力内容を検証する
    if (!afValidate_insertRecordCopy()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_INSERT))) {
        return;
    }
    isModified_meisaiForm = false;

    //登録実行
    //TODO: このサンプルではレイヤのフォーム情報を送信する
    as_insertRecordCopy(aspit.getFormData(layerForm_loadLayerInsert, null, null));
}

/**
 * 登録対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_insertRecordCopy() {
    if (!afValidate_loadLayerInsert()) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 登録実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_insertRecordCopy(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
    //TODO: 必要ならば、明細Divをクリア・非表示
    //$("#resultContainer").empty().hide();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_insertRecordCopy"
        , url: URL_INSERT_RECORD_COPY
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
            aspit.closeLayer(xLayerLevel);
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

//region insertRecord用の関数（店舗価格登録処理）

/**
 * insertRecordボタン押下時処理。
 *
 * @param vUpdateMode 更新モード
 * @param vHasOldSetting 現情報あり でTrue
 * @param vHasNewSetting 新情報あり でTrue
 * @param vFcOwnerCode FCｵｰﾅｰ企業CD
 * @param vTenpoCode 店舗CD
 * @param vShiiresakiCode 仕入先CD
 * @param vDaibunruiCode 大分類CD
 * @param vShokuzaiCode 企業食材CD
 */
function asOnClick_insertRecord(vUpdateMode, vHasOldSetting, vHasNewSetting, vFcOwnerCode, vTenpoCode, vShiiresakiCode, vDaibunruiCode, vShokuzaiCode) {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_insertRecord() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 入力内容を検証する
    // if (!afValidate_insertRecord()) {
    //     return;
    // }
    if (!confirm(getAspitMessage(CODE_CONFIRM_INSERT))) {
        return;
    }

    let xMergeData = [];
    xMergeData.push(
        {"name": "updateMode", "value": vUpdateMode},
        {"name": "hasOldSetting", "value": vHasOldSetting},
        {"name": "hasNewSetting", "value": vHasNewSetting},
        {"name": "fcOwnerCode", "value": vFcOwnerCode},
        {"name": "tenpoCode", "value": vTenpoCode},
        {"name": "shiiresakiCode", "value": vShiiresakiCode},
        {"name": "daibunruiCode", "value": vDaibunruiCode},
        {"name": "shokuzaiCode", "value": vShokuzaiCode}
    );

    isModified_meisaiForm = false;

    //登録実行
    as_insertRecord(aspit.getFormData(layerForm_loadLayerInsert, xMergeData, null));
}

/**
 * 登録対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_insertRecord() {
    if (!afValidate_loadLayerInsert()) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 登録実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_insertRecord(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
    //TODO: 必要ならば、明細Divをクリア・非表示
    //$("#resultContainer").empty().hide();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_insertRecord"
        , url: URL_INSERT_RECORD
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
            aspit.closeLayer(xLayerLevel);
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

//region deleteRecord用の関数（店舗価格削除処理）

/**
 * deleteRecordボタン押下時処理。
 *
 * @param vFcOwnerCode FCｵｰﾅｰ企業CD
 * @param vTenpoCode 店舗CD
 * @param vShiiresakiCode 仕入先CD
 * @param vDaibunruiCode 大分類CD
 * @param vShokuzaiCode 企業食材CD
 */
function asOnClick_deleteRecord(vFcOwnerCode, vTenpoCode, vShiiresakiCode, vDaibunruiCode, vShokuzaiCode) {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_deleteRecord() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }

    let xMergeData = [];
    xMergeData.push(
        {"name": "fcOwnerCode", "value": vFcOwnerCode},
        {"name": "tenpoCode", "value": vTenpoCode},
        {"name": "shiiresakiCode", "value": vShiiresakiCode},
        {"name": "daibunruiCode", "value": vDaibunruiCode},
        {"name": "shokuzaiCode", "value": vShokuzaiCode}
    );

    isModified_meisaiForm = false;

    //削除実行
    as_deleteRecord(aspit.getFormData(null, xMergeData, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteRecord(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteRecord"
        , url: URL_DELETE_RECORD
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
            aspit.closeLayer(xLayerLevel);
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

//region loadUploadLayer用の関数（アップロードレイヤ）

/**
 * loadUploadLayerボタン押下時処理。
 */
function asOnClick_loadUploadLayer() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_loadUploadLayer(aspit.getFormData(null, null, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadUploadLayer(vData) {
    //TODO: 以下はレイヤレベル１の場合
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadUploadLayer"
        , url: URL_LOAD_UPLOAD_LAYER
        , data: vData
        , success: () => {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            const iFrame = document.getElementById("iframeUpload");
            if (iFrame) {
                //アップロード用<iframe>の内の初期化
                asInitialize_iFrame_loadUploadLayer(iFrame);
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

/**
 * アップロード用<iframe>の内の初期化処理。
 *
 * @param {object} iFrame アップロード用<iframe>
 */
function asInitialize_iFrame_loadUploadLayer(iFrame) {
    const xLayerLevel = 1;
    const FILE_NAME_MAX = 60;
    // <iframe>ロード時の処理をバインドする
    iFrame.onload = function () {
        const $iFrameContents = $(iFrame).contents();
        const uploadMode = $iFrameContents.find("#uploadMode").val();
        if (uploadMode === "uploadForm") {
            //アップロードフォーム画面
            const $fileSelectButton = $iFrameContents.find("#fileSelectButton");
            const $fileCancelButton = $iFrameContents.find("#fileCancelButton");
            const $actionUploadFile = $iFrameContents.find("#actionUploadFile");
            const $uploadFile = $iFrameContents.find("#uploadFile");
            const $fileNameLabel = $iFrameContents.find("#fileNameLabel");

            //・ファイル選択ボタン：<input type=file>の押下扱い
            $fileSelectButton.on("click", function () {
                $fileSelectButton.prop("disabled", true);
                $uploadFile.trigger("click");
                window.setTimeout(() => {
                    $fileSelectButton.prop("disabled", false);
                }, 100);
            });

            //・ファイル選択解除ボタン：ファイル選択をクリアして、ボタンを入れ替え
            $fileCancelButton.on("click", function () {
                $fileCancelButton.prop("disabled", true);
                $uploadFile.val("");
                $fileNameLabel.text("選択されていません");
                $fileCancelButton.addClass("display-none");
                $fileSelectButton.removeClass("display-none");
                asToggleFileSelectImage(this, true);
                window.setTimeout(() => {
                    $fileCancelButton.prop("disabled", false);
                }, 100);
            });

            //・送信ボタン
            $actionUploadFile.on("click", function () {
                $actionUploadFile.prop("disabled", true);
                uploadFile_uploadForm($iFrameContents);
                window.setTimeout(() => {
                    $actionUploadFile.prop("disabled", false);
                }, 100);
            });

            //・<input type=file>のファイル選択：ラベルにファイル名(最大60文字)を設定して、ボタンを入れ替え
            $uploadFile.on("change", function () {
                const fileInfo = this.files[0];
                if (fileInfo != null) {
                    //※ファイル名の改行防止・「送信」ボタンが隠れるのを防ぐ
                    let fileName = aspit.getSubstrByStringCount(fileInfo.name, 0, FILE_NAME_MAX);
                    if (aspit.getStringCount(fileInfo.name) > FILE_NAME_MAX) {
                        fileName += "  ...";
                    }
                    $fileNameLabel.text(fileName);
                    $fileSelectButton.addClass("display-none");
                    $fileCancelButton.removeClass("display-none");
                }
            });
        } else if (uploadMode === "uploadFile") {
            //ファイルアップロード後画面
            if ($iFrameContents.find("#resultCode").val() - 0 === CODE_SUCCESSFUL) {
                //アップロード成功＝＞このレイヤを閉じて、履歴レイヤを表示する。
                aspit.closeLayer(xLayerLevel);
                //履歴レイヤを表示
                as_loadHistoryLayer(aspit.getFormData(null, null, null), "upload", true);
                const uploadBatchId = $iFrameContents.find("#uploadBatchId").val();
                const uploadShoriId = $iFrameContents.find("#uploadShoriId").val();
                const jsonOfWaiting = {
                    "batchId": uploadBatchId,
                    "shoriId": uploadShoriId
                };
                // 待ち合わせ（初回は10秒）
                setTimeout(() => {
                    as_waitUpload(jsonOfWaiting);
                }, 10000);
            } else {
                //結果画面にてエラーメッセージ表示
            }
        }
    };

    // <iframe>の中へアップロードフォームをロードする
    $(document).ready(function () {
        $("#iframeUpload").attr("src", URL_UPLOAD_FORM);
    });
}

//endregion

//region uploadForm用の関数（アップロードフォーム）

/**
 * uploadFormの処理。
 *
 * ファイルアップロードレイヤの送信ボタン押下時処理。
 *
 * @param {object} $iFrameContents <iframe>内のコンテンツのjQueryオブジェクト
 */
function uploadFile_uploadForm($iFrameContents) {
    const $uploadFile = $iFrameContents.find("#uploadFile");
    $uploadFile.prop("disabled", true);

    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_uploadForm() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力ファイルを検証する
    if (!afValidate_uploadForm($iFrameContents)) {
        $uploadFile.prop("disabled", false);
        return;
    }

    $uploadFile.prop("disabled", false);

    $iFrameContents.find("#uploadForm").submit();
}

/**
 * 入力ファイルを検証する。
 *
 * @param {object} $iFrameContents <iframe>内のコンテンツのjQueryオブジェクト
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_uploadForm($iFrameContents) {
    const $uploadFile = $iFrameContents.find("#uploadFile");
    const fileInfo = $uploadFile[0].files[0];
    //ファイルが選択されていない場合エラーを返す
    if (!fileInfo) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "ファイル"));
        return false;
    }

    //ファイル名チェック(上限全角100文字・ファイルが設定されていてもそのファイルがCSVファイルでなければエラー)
    const FILE_NAME_LIMIT = 200;
    if (aspit.getStringCount(fileInfo.name) > FILE_NAME_LIMIT) {
        alert("ファイル名が全角100文字以内のファイルを選択してください");
        return false;
    }
    const dotSplit = fileInfo.name.split(".");
    if (dotSplit[dotSplit.length - 1].toLowerCase() !== "csv") {
        alert("ファイル名が***.csvではありません");
        return false;
    }

    //ファイルサイズチェック（０＜fileInfo.size≦５ＭＢならＯＫ）
    if (fileInfo.size === 0) {
        alert(fileInfo.name + "は空のファイルです。別のファイルを指定してください。");
        return false;
    }
    const xLimitSize = UPLOAD_FILE_SIZE_MAX_MB * 1024 * 1024;
    if (fileInfo.size > xLimitSize) {
        alert(fileInfo.name + "はファイルサイズが大きいため、アップロードできません。");
        return false;
    }

    return true;
}

//endregion


//region waitUpload用の関数（アップロード待ち合わせ処理）

/**
 * waitUploadの処理。
 *
 * ※このサンプルはloadUploadまたは、loadUploadLayerが定義されていない場合、呼び出されません。
 *
 * @param {Object} jsonOfWaiting
 * @typedef {Object} jsonOfWaiting
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} shoriId
 * @property {string} batchId
 */
function as_waitUpload(jsonOfWaiting) {
    //待ち合わせ
    const xMergeData = [
        {"name": "shoriId", "value": jsonOfWaiting.shoriId}
        ,
        {"name": "batchId", "value": jsonOfWaiting.batchId}
    ];
    const xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitUpload"
        , url: URL_WAIT_UPLOAD
        , data: xData
        , success: json => { // 正常系処理
            if ($("#layerLevel1Container").css("display") === "block") {
                if (json.status < 100) {
                    //TODO: 必要ならば処理ステータス表示の更新
                    if (json.status > 0) {
                        $("#shoriStatusUpload_" + jsonOfWaiting.shoriId).text("処理中(" + json.status + "/5)");
                    }
                    //毎秒更新チェック
                    setTimeout(() => {
                        as_waitUpload(jsonOfWaiting);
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

//region loadHistoryLayer用の関数（履歴レイヤ）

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

//region gotoTmfg21用の関数（tmfg21への画面遷移）

/**
 * gotoTmfg21ボタン押下時処理。
 */
function asOnClick_gotoTmfg21() {
    if (afConfirmForPageClosing()) {
        gotoTmfg21Form.submit();
    }
}

//endregion
