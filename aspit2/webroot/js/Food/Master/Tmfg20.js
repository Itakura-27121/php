/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global layerForm_loadLayerInsertCopy: false */
/*global loadInsertCopyMeisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_LAYER_INSERT: false */
/*global URL_LOAD_LAYER_INSERT_COPY: false */
/*global URL_LOAD_INSERT_COPY_MEISAI: false */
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
/*global MAX_YEAR: false */
/*global MIN_YEAR: false */
/*global SEARCH_RESULT_LIMIT: false */
/*global gotoTmfg21Form: false */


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
 * @typedef {Object} layerForm_loadLayerInsertCopy
 * @property {Object} pageLimitCopy
 * @property {Object} copySettingTani
 * @typedef {Object} loadInsertCopyMeisaiForm
 */

//DateObj
let targetDate_now;
let targetDate_new;
//編集フラグ
let isModified_loadLayerInsert;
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
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        //上記の「.prop("disabled", true)」ボタン連打対応している
        //ボタン押下イベントを独自で追加すると連打対応がされないため、基本的にボタン押下イベントはここに追加する事
        switch (this.id) {
            case "commandLoadLayerInsertCopy":
                //複写登録ボタン（コマンドリスト）
                asOnClick_loadLayerInsertCopy();
                break;
            case "commandGotoTmfg21":
                //画面遷移（コマンドリスト）
                asOnClick_gotoTmfg21();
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
            case "actionResetCriteria_loadLayerInsert":
                //登録レイヤ：入力リセット
                if (confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                    layerForm_loadLayerInsert.reset();
                }
                break;
            case "actionInsert_loadLayerInsert":
                //登録レイヤ：更新ボタン
                asOnClick_insertRecord(this);
                break;
            case "actionDelete_loadLayerInsert":
                //登録レイヤ：削除ボタン
                asOnClick_deleteRecord(this);
                break;
            case "actionToggleCriteriaCopy":
                //検索条件の開閉（複写登録）
                asToggleSearchBlockCopy();
                break;
            case "actionResetCriteriaCopy":
                //複写登録：入力リセット
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    layerForm_loadLayerInsertCopy.reset();
                    //クッキー値の適用
                    $(layerForm_loadLayerInsertCopy.pageLimitCopy).val(aspit.loadCookie("pageLimitCopy", 10));
                    $(layerForm_loadLayerInsertCopy.copySettingTani).val([aspit.loadCookie("copySettingTani", 1)]);
                    asChangeCopySettingTani();
                    // 選択無しオプションを選択
                    $("#fcOwnerCopy" + " option").each(function () {
                        if ($(this).val() === "0") {
                            $(this).prop("selected", true);
                            return false;
                        }
                    });
                    $("#tenpoCopy" + " option").each(function () {
                        if ($(this).val() === "0") {
                            $(this).prop("selected", true);
                            return false;
                        }
                    });
                }
                break;
            case "actionSearchCopy":
                //複写登録：検索（要求部その他）
                asOnClick_loadInsertCopyMeisai(this);
                break;
            case "loadInsertCopyMeisai_first":
                //ページネーション処理（複写登録：明細部）
                asStartPagination_loadInsertCopyMeisai(this, "first");
                break;
            case "loadInsertCopyMeisai_prev":
                //ページネーション処理（複写登録：明細部）
                asStartPagination_loadInsertCopyMeisai(this, "prev");
                break;
            case "loadInsertCopyMeisai_next":
                //ページネーション処理（複写登録：明細部）
                asStartPagination_loadInsertCopyMeisai(this, "next");
                break;
            case "loadInsertCopyMeisai_last":
                //ページネーション処理（複写登録：明細部）
                asStartPagination_loadInsertCopyMeisai(this, "last");
                break;
            case "loadInsertCopyMeisai_toggleOn":
                //ページ内全選択（複写登録：明細部）
                $(loadInsertCopyMeisaiForm).find("input.chkCopyTarget").prop("checked", true);
                break;
            case "loadInsertCopyMeisai_toggleOff":
                //ページ内全選択解除（複写登録：明細部）
                $(loadInsertCopyMeisaiForm).find("input.chkCopyTarget").prop("checked", false);
                break;
            case "actionInsert_loadLayerInsertCopy":
                //複写登録：登録ボタン
                asOnClick_insertRecordCopy(this);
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
     * DateObj取得
     */
    aspit.setCalenderCallChangeEvent();
    aspit.setStandardMinYear(MIN_YEAR);
    aspit.setStandardMaxYear(MAX_YEAR);
    targetDate_now = aspit.getDateObj("reserveDate_now", "年月日");
    targetDate_new = aspit.getDateObj("reserveDate_new", "年月日");
    asChangeReserveDate();


    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //FCｵｰﾅｰ名セレクト用
    const fcOwnerCriteriaFactory = function () {
        return {"fcOwner": 1, "tankaKubunFilter": 1};
    };
    dfd_fcOwner = aspit.createSelectboxDeferred(
        "kigyo",
        "#fcOwner",
        "code",
        "name",
        fcOwnerCriteriaFactory,
        "0",
        false,
        [{value: "0", text: "全てのFCｵｰﾅｰ名"}]
    );
    //店舗セレクト用
    const tenpoCriteriaFactory = function () {
        return {"tenpoKubun": 1, "tankaKubunFilter": 1};
    };
    dfd_tenpo = aspit.createSelectboxDeferred(
        "tenpo",
        "#tenpo",
        "code",
        "name",
        tenpoCriteriaFactory,
        "0",
        false,
        [{value: "0", text: "全ての店舗名"}]
    );
    //仕入先セレクト用
    const shiiresakiCriteriaFactory = function () {
        return {"flagRefineOnlyKigyo": 0};
    };
    dfd_shiiresaki = aspit.createSelectboxDeferred(
        "shiiresaki",
        "#shiiresaki",
        "pkey",
        "name",
        shiiresakiCriteriaFactory,
        "0",
        false,
        [{value: "0", text: "全ての仕入先"}]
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
        [{value: "0", text: "全ての大分類"}]
    );

    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.addSearchLayer("kigyo", "#idFcOwnerSearch", 1, "#fcOwner", "code", "name", fcOwnerCriteriaFactory);
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "code", "name", tenpoCriteriaFactory);
    aspit.addSearchLayer("shiiresaki", "#idShiiresakiSearch", 1, "#shiiresaki", "pkey", "name", shiiresakiCriteriaFactory);
    aspit.addSearchLayer("daibunrui", "#idDaibunruiSearch", 1, "#daibunrui", "code", "name", daibunruiCriteriaFactory);

    //この行以降にラジオボタンやセレクトボックスの「change」イベントなどを記載する事
    //！！！ ボタン押下については、連打対応が必要なため「テキストボタン・画像ボタンのアクション呼び出し」に記載する事 ！！！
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
        asStartPagination_loadMeisai(this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit", function () {
        this.prevValue = this.value;
    });

    //明細部：リンク押下イベント
    $(document).on("click", ".link-loadLayerInsert", function () {
        asOnClick_loadLayerInsert(this);
    });

    /*--------------------
     * 店舗価格登録レイヤイベント割り当て
     */
    //店舗価格登録レイヤ：更新モード ラジオボタンの変更イベント
    $(document).on("change", ".update-mode-radio", function () {
        const selectedValue = $(this).val();
        // 更新ボタンのdata-update-mode属性を更新
        const $updateButton = $("#actionInsert_loadLayerInsert");
        if ($updateButton.length) {
            $updateButton.attr("data-update-mode", selectedValue);

            const hasNewSetting = $updateButton.attr("data-has-new-setting") === "1";

            // 新価格設定がない場合の処理
            if (!hasNewSetting) {
                if (selectedValue === "1") {
                    $(".tableItem1").removeClass("display-none");
                    $(".tableItem2, .tableItem3").addClass("display-none");
                } else {
                    $(".tableItem1").addClass("display-none");
                    $(".tableItem2, .tableItem3").removeClass("display-none");
                }
            }

            // 新価格設定がある場合の処理
            if (hasNewSetting) {
                if (selectedValue === "1") {
                    $(".tableItem3").addClass("display-none");
                    $(".reserveDate_now_input, .settingKubun_now_old_input, .settingKubun_now_new_input, .priceSetting_now_old_input, .priceSetting_now_new_input").removeClass("display-none");
                    $(".reserveDate_now_label, .settingKubun_now_old_label, .settingKubun_now_new_label, .priceSetting_now_old_label, .priceSetting_now_new_label").addClass("display-none");
                } else {
                    $(".tableItem3").removeClass("display-none");
                    $(".reserveDate_now_input, .settingKubun_now_old_input, .settingKubun_now_new_input, .priceSetting_now_old_input, .priceSetting_now_new_input").addClass("display-none");
                    $(".reserveDate_now_label, .settingKubun_now_old_label, .settingKubun_now_new_label, .priceSetting_now_old_label, .priceSetting_now_new_label").removeClass("display-none");
                }
            }
        }
    });

    //店舗価格登録レイヤ：予約日変更イベント
    $(document).on("change", "#reserveDate_now_Y, #reserveDate_now_M, #reserveDate_now_D", asChangeReserveDate);
    $(document).on("change", "#reserveDate_new_Y, #reserveDate_new_M, #reserveDate_new_D", asChangeReserveDate);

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

    //店舗価格登録レイヤ：編集フラグの有効可
    $(document).on("change", "#layerForm_loadLayerInsert input", () => {
        isModified_loadLayerInsert = true;
    });

    /*--------------------
     * 複写登録画面イベント割り当て
     */
    //複写設定単位 セレクト変更イベント
    $(document).on("change", "#layerForm_loadLayerInsertCopy input[name=copySettingTani]", asChangeCopySettingTani);
    //複写登録の明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadInsertCopyMeisai_page, #loadInsertCopyMeisai_limit", function () {
        asStartPagination_loadInsertCopyMeisai(this, this.name);
    });
    //複写登録の明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadInsertCopyMeisai_page, #loadInsertCopyMeisai_limit", function () {
        this.prevValue = this.value;
    });

    /*--------------------
     * その他レイヤ画面イベント割り当て
     */
    $(document).on("click", "#tabArea_loadHistoryLayer .criteria-tab-item-off", function () {
        asOnClick_loadHistoryLayer_tab(this);
    });
    $(document).on("click", "#downloadTable_loadHistoryLayer .show-detail, #previewTable_loadHistoryLayer .show-detail", function () {
        asOnClick_loadHistoryLayer_detailLink(this);
    });
    $(document).on("click", "#detailArea_loadHistoryLayer .download-file", function () {
        downloadFile(this);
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
    $(searchForm.priceSettingTani).val([aspit.loadCookie("priceSettingTani", 1)]);
    $(searchForm.kensakuDisplay_daibunrui).val([aspit.loadCookie("kensakuDisplay_daibunrui", 0)]);
    $(searchForm.kensakuDisplay_shokuzai).val([aspit.loadCookie("kensakuDisplay_shokuzai", 1)]);

    //表示制御
    asToggleSearchBlock(true);
    asChangePriceSettingTani();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandLoadLayerInsertCopy,#commandGotoTmfg21,#commandKickExeDownload,#commandLoadUploadLayer,#commandShowLayerDlUlHistory,#commandDummy").removeClass("display-none");
    }
    //セレクトボックス全部クリア
    $("#fcOwner, #tenpo, #shiiresaki, #daibunrui").empty();
    //セレクトボックス初期化処理
    dfd_fcOwner()
        .then(dfd_tenpo)
        .then(dfd_shiiresaki)
        .then(dfd_daibunrui)
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        })
        .always(aspit.closeLoadingWait);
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
    if (isModified_loadLayerInsert) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
    }
    isModified_loadLayerInsert = false;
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
 * 複写先検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlockCopy(vFlg) {
    const $target = $("#criteriaAreaCopy, #requestAdditionFlexContainerCopy,#actionResetCriteriaCopy");
    const $buttonText = $("#actionToggleCriteriaTextCopy");
    const $buttonSymbol = $("#actionToggleCriteriaSymbolCopy");
    let xSwitch;

    if (typeof vFlg === "boolean") {
        xSwitch = vFlg;
    } else {
        xSwitch = $target.hasClass("display-none");
    }

    // 検索部の表示を切り替え
    if (xSwitch) {
        $target.removeClass("display-none");
    } else {
        $target.addClass("display-none");
    }

    // ボタン部分を切り替え
    $buttonText.text("検索条件" + (xSwitch ? "を閉じる" : "を開く"));
    $buttonSymbol.text(xSwitch ? "▲" : "▼");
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

//region loadMeisai用の関数（明細画面を表示）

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
    aspit.saveCookie("priceSettingTani", $(searchForm.priceSettingTani).filter(":checked").val());
    aspit.saveCookie("kensakuDisplay_daibunrui", $(searchForm.kensakuDisplay_daibunrui).prop("checked") ? 1 : 0);
    aspit.saveCookie("kensakuDisplay_shokuzai", $(searchForm.kensakuDisplay_shokuzai).prop("checked") ? 1 : 0);

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    if ($(searchForm.priceSettingTani).filter(":checked").val() < "3") {
        //FCｵｰﾅｰ名セレクト：必須チェック
        if (!aspit.validateSelected($("#fcOwner"), "FCｵｰﾅｰ名", [])) {
            return false;
        }
    } else {
        //店舗名セレクト：必須チェック
        if (!aspit.validateSelected($("#tenpo"), "店舗名", [])) {
            return false;
        }
    }

    //食材コード：コードチェック(最大13桁)・大小比較チェック
    const $shokuzaiCodeFrom = $(searchForm.shokuzaiCodeFrom);
    const $shokuzaiCodeTo = $(searchForm.shokuzaiCodeTo);
    if (!aspit.validateStringCode($shokuzaiCodeFrom, "食材コード(開始)", 13)) {
        return false;
    }
    if (!aspit.validateStringCode($shokuzaiCodeTo, "食材コード(終了)", 13)) {
        return false;
    }
    if (!aspit.validateCompareString($shokuzaiCodeFrom, $shokuzaiCodeTo, "食材コード")) {
        return false;
    }

    const $shokuzaiName = $("#shokuzaiName");
    if ($shokuzaiName.length) {
        //食材名称：最大長チェック(最大25桁)
        if (!aspit.validateMaxLength($shokuzaiName, "食材名称", 50)) {
            return false;
        }
    }
    //チェックOK
    return true;
}

/**
 * loadMeisai用のページネーション開始処理。
 *
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadMeisai(vPaginatorName) {
    //検索実行
    as_loadMeisai(aspit.getFormData(meisaiForm, null, vPaginatorName));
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
            $("#commandUpdateRecords").removeClass("display-none");
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        case CODE_SEARCHED_RECORD_LIMIT_OVER:
            asShowMainMessage(getAspitMessage(CODE_SEARCHED_RECORD_LIMIT_OVER, SEARCH_RESULT_LIMIT));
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

//region loadLayerInsert用の関数（店舗価格登録レイヤを表示）

/**
 * loadLayerInsertボタン押下時処理。
 *
 * @param {object} obj 押下ボタンのオブジェクト
 */
function asOnClick_loadLayerInsert(obj) {
    const $obj = $(obj);
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    const xMergeData = [
        {"name": "priceSettingTani", "value": $obj.data("priceSettingTani")},
        {"name": "taniCode", "value": $obj.data("taniCode")},
        {"name": "fcOwnerCode", "value": $obj.data("fcOwnerCode")},
        {"name": "tenpoCode", "value": $obj.data("tenpoCode")},
        {"name": "name", "value": $obj.data("name")},
        {"name": "shiiresakiCode", "value": $obj.data("shiiresakiCode")},
        {"name": "daibunruiCode", "value": $obj.data("daibunruiCode")},
        {"name": "shokuzaiCode", "value": $obj.data("shokuzaiCode")},
        {"name": "fcTenpoName", "value": $obj.data("fcTenpoName")},
        {"name": "shiiresakiName", "value": $obj.data("shiiresakiName")},
        {"name": "handingStart", "value": $obj.data("handingStart")}
    ];

    isModified_loadLayerInsert = false;

    //レイヤ表示
    as_loadLayerInsert(aspit.getFormData(null, xMergeData, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerInsert(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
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
                asChangeReserveDate();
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

/**
 * 予約日の変更時処理。
 */
function asChangeReserveDate() {
    targetDate_now.setWeekName();
    targetDate_new.setWeekName();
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

//endregion

//region loadLayerInsertCopy用の関数（複写登録レイヤを表示）

/**
 * loadLayerInsertCopyボタン押下時処理。
 */
function asOnClick_loadLayerInsertCopy() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadLayerInsertCopy()) {
        return;
    }

    //レイヤ表示
    as_loadLayerInsertCopy(aspit.getFormData(searchForm, null, null));
}

/**
 * 複写登録レイヤ表示条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadLayerInsertCopy() {
    if ($(searchForm.priceSettingTani).filter(":checked").val() < "3") {
        const $fcOwner = $("#fcOwner");
        const fcOwnerSelect = $fcOwner.find("option:selected");
        //FCｵｰﾅｰ名セレクト：必須チェック
        if (!aspit.validateSelected($fcOwner, "FCｵｰﾅｰ", [])) {
            return false;
        }
        //FCｵｰﾅｰ名セレクト：選択無しチェック
        if (fcOwnerSelect.first().val() === "0") {
            alert("FCｵｰﾅｰが「選択なし」の場合、複写登録はできません。");
            return;
        }
        //FCｵｰﾅｰ名セレクト：複数選択チェック
        if (fcOwnerSelect.length > 1) {
            alert("FCｵｰﾅｰが複数選択されている場合、複写登録はできません。");
            return;
        }
    } else {
        const $tenpo = $("#tenpo");
        const tenpoSelect = $tenpo.find("option:selected");
        //店舗名セレクト：必須チェック
        if (!aspit.validateSelected($tenpo, "店舗", [])) {
            return false;
        }
        //店舗名セレクト：選択無しチェック
        if (tenpoSelect.first().val() === "0") {
            alert("店舗が「選択なし」の場合、複写登録はできません。");
            return;
        }
        //店舗名セレクト：複数選択チェック
        if (tenpoSelect.length > 1) {
            alert("店舗が複数選択されている場合、複写登録はできません。");
            return;
        }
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
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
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
                getInsertCopyLayerSelectOption();
                //クッキー値の適用
                $(layerForm_loadLayerInsertCopy.pageLimitCopy).val(aspit.loadCookie("pageLimitCopy", 10));
                $(layerForm_loadLayerInsertCopy.copySettingTani).val([aspit.loadCookie("copySettingTani", 1)]);
                asChangeCopySettingTani();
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

/**
 * 検索条件のセレクトボックスから複写登録レイヤのセレクトボックスのオプションをクローンで取得する。
 */
function getInsertCopyLayerSelectOption() {
    // 各セレクトボックスのID
    const fcOwnerId = "#fcOwner";
    const fcOwnerCopyId = "#fcOwnerCopy";
    const tenpoId = "#tenpo";
    const tenpoCopyId = "#tenpoCopy";
    // 現在選択されている価格設定単位を取得
    const selectedPriceSettingTani = $("input[name='priceSettingTani']:checked").val();

    let fcOwnerOptions;
    let tenpoOptions;

    if (selectedPriceSettingTani === "1" || selectedPriceSettingTani === "2") {
        // FC選択
        // FC：元のセレクトボックスから選択されていない要素のみをクローン
        // 店舗：それ以外の場合は全てのオプションをクローン
        fcOwnerOptions = $(fcOwnerId + " option:not(:selected)").clone();
        tenpoOptions = $(tenpoId + " option").clone();
    } else {
        // 店舗選択
        // FC：それ以外の場合は全てのオプションをクローン
        // 店舗：元のセレクトボックスから選択されていない要素のみをクローン
        fcOwnerOptions = $(fcOwnerId + " option").clone();
        tenpoOptions = $(tenpoId + " option:not(:selected)").clone();
    }
    // レイヤのセレクトボックスを空にし、クローンした要素を追加
    $(fcOwnerCopyId).empty().append(fcOwnerOptions);
    $(tenpoCopyId).empty().append(tenpoOptions);

    // 選択無しオプションを選択
    $(fcOwnerCopyId + " option").each(function () {
        if ($(this).val() === "0") {
            $(this).prop("selected", true);
            return false;
        }
    });
    $(tenpoCopyId + " option").each(function () {
        if ($(this).val() === "0") {
            $(this).prop("selected", true);
            return false;
        }
    });
}

/**
 * 複写設定単位の変更時処理。
 */
function asChangeCopySettingTani() {
    const $fcOwnerSelectAreaCopy = $("#fcOwnerSelectAreaCopy");
    const $tenpoSelectAreaCopy = $("#tenpoSelectAreaCopy");
    switch ($(layerForm_loadLayerInsertCopy.copySettingTani).filter(":checked").val()) {
        case "1":
            //FC
            $tenpoSelectAreaCopy.hide();
            $fcOwnerSelectAreaCopy.show();
            break;
        case "2":
            //店舗
            $fcOwnerSelectAreaCopy.hide();
            $tenpoSelectAreaCopy.show();
            break;
    }
}

//endregion

//region loadInsertCopyMeisai用の関数（複写レイヤ明細画面を表示）

/**
 * loadInsertCopyMeisaiボタン押下時処理。
 *
 * @param {object} obj 押下ボタンのオブジェクト
 */
function asOnClick_loadInsertCopyMeisai(obj) {
    const $obj = $(obj);
    asHideMainMessageActionSearchCopy();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadInsertCopyMeisai()) {
        return;
    }

    //複写先セレクト
    let selectList = [];
    if ($(layerForm_loadLayerInsertCopy.copySettingTani).filter(":checked").val() === "1") {
        //FC
        if ($("#fcOwnerCopy>option:selected[value=0]")[0]) {
            //「選択なし」あり
            $("#fcOwnerCopy>option").each(function () {
                if ($(this).val() !== "0") {
                    selectList.push($(this).val());
                }
            });
            if (selectList.length === 0) {
                //セレクトボックスに「選択なし」のみの場合
                alert("FCｵｰﾅｰ名を選択してください");
                return;
            }
        }
    } else {
        //店舗
        if ($("#tenpoCopy>option:selected[value=0]")[0]) {
            //「選択なし」あり
            $("#tenpoCopy>option").each(function () {
                if ($(this).val() !== "0") {
                    selectList.push($(this).val());
                }
            });
            if (selectList.length === 0) {
                //セレクトボックスに「選択なし」のみの場合
                alert("店舗名を選択してください");
                return;
            }
        }
    }

    const xMergeData = [
        //selectListの各要素を展開
        ...selectList.map((value, index) => ({
            name: `selectList[${index}]`,
            value: value
        })),
        {"name": "handingEnd", "value": $obj.data("handingEnd")},
        {"name": "priceSettingTani", "value": $obj.data("priceSettingTani")},
        {"name": "copyMotoCode", "value": $obj.data("copyMotoCode")}
    ];

    //クッキー値保存
    aspit.saveCookie("pageLimitCopy", $(layerForm_loadLayerInsertCopy.pageLimitCopy).val());
    aspit.saveCookie("copySettingTani", $(layerForm_loadLayerInsertCopy.copySettingTani).filter(":checked").val());

    //検索実行
    as_loadInsertCopyMeisai(aspit.getFormData(layerForm_loadLayerInsertCopy, xMergeData, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadInsertCopyMeisai() {

    //入力チェック（複写レイヤの検索実行時）
    if ($(layerForm_loadLayerInsertCopy.copySettingTani).filter(":checked").val() === "1") {
        //FCｵｰﾅｰ名セレクト：必須チェック
        if (!aspit.validateSelected($("#fcOwnerCopy"), "FCｵｰﾅｰ名", [])) {
            return false;
        }
    } else {
        //店舗名セレクト：必須チェック
        if (!aspit.validateSelected($("#tenpoCopy"), "店舗名", [])) {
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

    //検索条件に「選択無し」が含まれる場合は複写先セレクトリストを用意
    let selectList = [];
    if ($(layerForm_loadLayerInsertCopy.copySettingTani).filter(":checked").val() === "1") {
        //FC
        if ($("#fcOwnerCopy>option:selected[value=0]")[0]) {
            $("#fcOwnerCopy>option").each(function () {
                if ($(this).val() !== "0") {
                    selectList.push($(this).val());
                }
            });
        }
    } else {
        //店舗
        if ($("#tenpoCopy>option:selected[value=0]")[0]) {
            $("#tenpoCopy>option").each(function () {
                if ($(this).val() !== "0") {
                    selectList.push($(this).val());
                }
            });
        }
    }

    //検索実行
    as_loadInsertCopyMeisai(aspit.getFormData(loadInsertCopyMeisaiForm, null, vPaginatorName));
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
    asHideMainMessageActionSearchCopy();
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
            //コマンドボタンを表示
            $("#commandUpdateRecords").removeClass("display-none");
            break;
        case CODE_NO_RECORD:
            asShowMainMessageActionSearchCopy(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessageActionSearchCopy(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            asShowMainMessageActionSearchCopy(getAspitMessage(CODE_DB_ERROR));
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
    asShowMainMessageActionSearchCopy(getAspitMessage(CODE_DB_ERROR));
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
    asToggleSearchBlockCopy(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。(複写レイヤ検索実行時)
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessageActionSearchCopy(vMessage) {
    $("#messageText_actionSearchCopy").html(aspit.lfToBr(vMessage));
    $("#messageContainer_actionSearchCopy").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。(複写レイヤ検索実行時)
 */
function asHideMainMessageActionSearchCopy() {
    $("#messageText_actionSearchCopy").empty();
    $("#messageContainer_actionSearchCopy").addClass("display-none");
}


//endregion


//region insertRecord用の関数（登録処理）

/**
 * insertRecordボタン押下時処理。
 *
 * @param {object} obj 押下ボタンのオブジェクト
 */
function asOnClick_insertRecord(obj) {
    const $obj = $(obj);

    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    const baseDate = new Date($obj.data("baseDate"));
    const reserveDate = new Date(aspit.getDateByPrefix("reserveDate_now"));

    let updateMode;

    // 1. フォーム内のデフォルト値取得
    const defaultUpdateMode = $("#defaultUpdateMode").val();

    // 2. ラジオボタンの選択値を確認
    const radioSelected = $(".update-mode-radio:checked").val();

    // 3. 条件分岐に基づく判定
    if (baseDate < reserveDate) {
        updateMode = "1"; // データ修正モード
    } else if (radioSelected !== undefined) {
        updateMode = radioSelected; // ラジオボタンで選択した値
    } else if (defaultUpdateMode !== undefined) {
        updateMode = defaultUpdateMode; // フォーム内のデフォルト値
    }

    const hasOldSetting = $obj.data("hasOldSetting");
    const hasNewSetting = $obj.data("hasNewSetting");
    const taniCode = $obj.data("taniCode");
    const handingStart = $obj.data("handingStart");

    //入力内容を検証する
    if (!afValidate_insertRecord(updateMode, hasOldSetting, hasNewSetting, taniCode, handingStart)) {
        return;
    }

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    const xMergeData = [
        {"name": "updateMode", "value": updateMode},
        {"name": "hasOldSetting", "value": hasOldSetting},
        {"name": "hasNewSetting", "value": hasNewSetting},
        {"name": "fcOwnerCode", "value": $obj.data("fcOwnerCode")},
        {"name": "tenpoCode", "value": $obj.data("tenpoCode")},
        {"name": "shiiresakiCode", "value": $obj.data("shiiresakiCode")},
        {"name": "daibunruiCode", "value": $obj.data("daibunruiCode")},
        {"name": "shokuzaiCode", "value": $obj.data("shokuzaiCode")}
    ];

    isModified_loadLayerInsert = false;

    //登録実行
    as_insertRecord(aspit.getFormData(layerForm_loadLayerInsert, xMergeData, null));
}

/**
 * 登録対象データを検証する。
 *
 * @param vUpdateMode 更新モード
 * @param vHasOldSetting 現設定の有無
 * @param vHasNewSetting 新設定の有無
 * @param vTaniCode 単位NO
 * @param vHandingStart 食材マスタ.取扱開始日
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_insertRecord(vUpdateMode, vHasOldSetting, vHasNewSetting, vTaniCode, vHandingStart) {

    let $obj;
    const handingStartDate = new Date(vHandingStart);

    //パターン毎に必要なチェックを実施
    if (!vHasOldSetting) {
        //新規登録
        //価格設定：店舗価格未設定の場合：必須・桁数チェック
        $obj = $("#priceSetting_now");
        if (!aspit.validateNotEmpty($obj, "価格設定")) {
            return false;
        }
        //「UP率(％)」の場合は正数３桁・小数１桁、それ以外は正数５桁・小数２桁
        if ($("#settingKubun_now").val() === "0") {
            if (!validatePriceSettingNumeric($obj, "価格設定", 3, 1, 0)) {
                return false;
            }
        } else {
            if (!validatePriceSettingNumeric($obj, "価格設定", 5, 2, 0)) {
                return false;
            }
        }
    } else if (!vHasNewSetting) {
        //現情報があり、新情報がない場合
        if (vUpdateMode === "0") {
            //更新モード：新価格登録
            //価格設定：店舗価格設定済の場合：新情報の新設定：必須・桁数チェック
            $obj = $("#priceSetting_new_new");
            if (!aspit.validateNotEmpty($obj, "価格設定")) {
                return false;
            }
            //「UP率(％)」の場合は正数３桁・小数１桁、それ以外は正数５桁・小数２桁
            if ($("#settingKubun_new_new").val() === "0") {
                if (!validatePriceSettingNumeric($obj, "価格設定", 3, 1, 0)) {
                    return false;
                }
            } else {
                if (!validatePriceSettingNumeric($obj, "価格設定", 5, 2, 0)) {
                    return false;
                }
            }
            //予約日：日付妥当性チェック
            if (!aspit.validateDateByPrefix("reserveDate_new", "予約日", true)) {
                return false;
            }
            if (vTaniCode === 5) {
                //食材単位で設定する場合、取扱開始日以降のチェック
                const reserveDate_new = new Date(aspit.getDateByPrefix("reserveDate_new"));
                if (handingStartDate > reserveDate_new) {
                    alert("食材取扱開始日以降の日付を入力してください。");
                    aspit.setFocus($("#reserveDate_new_Y"));
                    return false;
                }
            }
        } else {
            //更新モード：データ修正
            //価格設定：店舗価格未設定の場合：必須・桁数チェック
            $obj = $("#priceSetting_now");
            if (!aspit.validateNotEmpty($obj, "価格設定")) {
                return false;
            }
            //「UP率(％)」の場合は正数３桁・小数１桁、それ以外は正数５桁・小数２桁
            if ($("#settingKubun_now").val() === "0") {
                if (!validatePriceSettingNumeric($obj, "価格設定", 3, 1, 0)) {
                    return false;
                }
            } else {
                if (!validatePriceSettingNumeric($obj, "価格設定", 5, 2, 0)) {
                    return false;
                }
            }
        }
    } else {
        //現情報があり、新情報もある場合
        if (vUpdateMode === "0") {
            //更新モード：新価格登録
            //価格設定：店舗価格設定済の場合：新情報の新設定：必須・桁数チェック
            $obj = $("#priceSetting_new_new");
            if (!aspit.validateNotEmpty($obj, "価格設定")) {
                return false;
            }
            //「UP率(％)」の場合は正数３桁・小数１桁、それ以外は正数５桁・小数２桁
            if ($("#settingKubun_new_new").val() === "0") {
                if (!validatePriceSettingNumeric($obj, "価格設定", 3, 1, 0)) {
                    return false;
                }
            } else {
                if (!validatePriceSettingNumeric($obj, "価格設定", 5, 2, 0)) {
                    return false;
                }
            }
            //予約日：日付妥当性チェック・大小比較チェック
            if (!aspit.validateDateByPrefix("reserveDate_new", "予約日", true)) {
                return false;
            }
            const reserveDate_now = new Date(aspit.getDateByPrefix("reserveDate_now"));
            const reserveDate_new = new Date(aspit.getDateByPrefix("reserveDate_new"));
            if (reserveDate_now >= reserveDate_new) {
                alert("現在の設定日より未来日を入力してください。");
                aspit.setFocus($("#reserveDate_new_Y"));
                return false;
            }
            if (vTaniCode === 5) {
                //食材単位で設定する場合、食材取扱開始日以降のチェック
                if (handingStartDate > reserveDate_new) {
                    alert("食材取扱開始日以降の日付を入力してください。");
                    aspit.setFocus($("#reserveDate_new_Y"));
                    return false;
                }
            }
        } else {
            //更新モード：データ修正
            //価格設定：店舗価格設定済の場合：現情報の旧設定：必須・桁数チェック(最大8桁)
            $obj = $("#priceSetting_now_old");
            if (!aspit.validateNotEmpty($obj, "価格設定")) {
                return false;
            }
            //「UP率(％)」の場合は正数３桁・小数１桁、それ以外は正数５桁・小数２桁
            if ($("#settingKubun_now_old").val() === "0") {
                if (!validatePriceSettingNumeric($obj, "価格設定", 3, 1, 0)) {
                    return false;
                }
            } else {
                if (!validatePriceSettingNumeric($obj, "価格設定", 5, 2, 0)) {
                    return false;
                }
            }
            $obj = $("#priceSetting_now_new");
            if (!aspit.validateNotEmpty($obj, "価格設定")) {
                return false;
            }
            //「UP率(％)」の場合は正数３桁・小数１桁、それ以外は正数５桁・小数２桁
            if ($("#settingKubun_now_new").val() === "0") {
                if (!validatePriceSettingNumeric($obj, "価格設定", 3, 1, 0)) {
                    return false;
                }
            } else {
                if (!validatePriceSettingNumeric($obj, "価格設定", 5, 2, 0)) {
                    return false;
                }
            }
            //予約日：日付妥当性チェック
            if (!aspit.validateDateByPrefix("reserveDate_now", "予約日", true)) {
                return false;
            }
            if (vTaniCode === 5) {
                //食材単位で設定する場合、食材取扱開始日以降のチェック
                const reserveDate_now = new Date(aspit.getDateByPrefix("reserveDate_now"));
                if (handingStartDate > reserveDate_now) {
                    alert("食材取扱開始日以降の日付を入力してください。");
                    aspit.setFocus($("#reserveDate_now_Y"));
                    return false;
                }
            }
        }
    }

    //チェックOK
    return true;
}

/**
 * 入力された価格設定の数値判定+桁数判定を行う。
 * 整数桁数チェックのNGメッセージをULバッチと合わせるため、aspit.validateNumericを元に実装
 *
 * @param {object} $target    判定対象のテキスト要素。
 * @param {string} name       判定対象の名称。
 * @param {number} intDigit   整数部桁数。
 * @param {number} [decDigit] 小数部桁数。
 * @param {number} [minValue] 最小値。
 * @param {number} [maxValue] 最大長。
 * @returns {boolean} 妥当な場合true
 */
function validatePriceSettingNumeric($target, name, intDigit, decDigit, minValue, maxValue) {
    const value = $target.val();
    if (value === "") {
        return true;
    }
    if (!aspit.isValidNumeric(value)) {
        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, name));
        aspit.setFocus($target);
        return false;
    }
    const numericData = aspit.getNumericData(value);
    $target.val(numericData["value"]);
    if (typeof intDigit === "number" && isFinite(intDigit)) {
        if (numericData["intDigit"] > intDigit) {
            //整数部桁数オーバー
            alert(`${name}の整数部は${intDigit}桁以内です。`);
            aspit.setFocus($target);
            return false;
        }
    }
    decDigit = (typeof decDigit === "number" && isFinite(decDigit)) ? decDigit : 0;
    if (numericData["decDigit"] > decDigit) {
        //小数部桁数オーバー
        if (decDigit === 0) {
            alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_DECIMAL, name));
        } else {
            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_DEC_DIGIT, name, decDigit));
        }
        aspit.setFocus($target);
        return false;
    }
    if (typeof minValue === "number" && isFinite(minValue)) {
        if (value - 0 < minValue) {
            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, name, minValue));
            aspit.setFocus($target);
            return false;
        }
    }
    if (typeof maxValue === "number" && isFinite(maxValue)) {
        if (value - 0 > maxValue) {
            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_VALUE, name, maxValue));
            aspit.setFocus($target);
            return false;
        }
    }
    //OK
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
            if (json.resultCode === CODE_SUCCESSFUL) {
                //明細リロード
                asStartPagination_loadMeisai();
            } else {
                aspit.closeLoadingWait();
                asShowMainMessage(json.resultMessage);
            }
            aspit.closeLayer(xLayerLevel);
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
        }
    });
}

//endregion

//region deleteRecord用の関数（削除処理）

/**
 * deleteRecordボタン押下時処理。
 *
 * @param {object} obj 押下ボタンのオブジェクト
 */
function asOnClick_deleteRecord(obj) {
    const $obj = $(obj);
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }

    const xMergeData = [
        {"name": "fcOwnerCode", "value": $obj.data("fcOwnerCode")},
        {"name": "tenpoCode", "value": $obj.data("tenpoCode")},
        {"name": "shiiresakiCode", "value": $obj.data("shiiresakiCode")},
        {"name": "daibunruiCode", "value": $obj.data("daibunruiCode")},
        {"name": "shokuzaiCode", "value": $obj.data("shokuzaiCode")}
    ];

    isModified_loadLayerInsert = false;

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
            if (json.resultCode === CODE_SUCCESSFUL) {
                //明細リロード
                asStartPagination_loadMeisai();
            } else {
                aspit.closeLoadingWait();
                asShowMainMessage(json.resultMessage);
            }
            aspit.closeLayer(xLayerLevel);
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


//region insertRecordCopy用の関数（複写登録処理）

/**
 * insertRecordCopyボタン押下時処理。
 *
 * @param {object} obj 押下ボタンのオブジェクト
 */
function asOnClick_insertRecordCopy(obj) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    const $obj = $(obj);

    // 入力内容を検証する
    if (!afValidate_insertRecordCopy()) {
        return;
    }

    if (!confirm(getAspitMessage(CODE_CONFIRM_INSERT))) {
        return;
    }

    const xMergeData = [
        {"name": "priceSettingTani", "value": $obj.data("priceSettingTani")},
        {"name": "copyMotoCode", "value": $obj.data("copyMotoCode")},
        {"name": "handingEnd", "value": $obj.data("handingEnd")},
        {"name": "copySettingTani", "value": $obj.data("copySettingTani")}
    ];

    //登録実行
    as_insertRecordCopy(aspit.getFormData(loadInsertCopyMeisaiForm, xMergeData, null));
}

/**
 * 登録対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_insertRecordCopy() {
    //複写先の選択必須チェック

    //チェック済み確認
    //ページ遷移前の状態と表示中チェックボックスの状態を確認
    let hasCheckedItem;
    hasCheckedItem = $("#existsSelected_loadInsertCopyMeisai").val() === "1";
    if (!hasCheckedItem) {
        $(".chkCopyTarget").each(function () {
            if ($(this).prop("checked")) {
                hasCheckedItem = true;
                return false;
            }
        });
    }
    if (!(hasCheckedItem)) {
        alert("チェックボックスに１つ以上チェックしてください。");
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 登録実行処理。(複写)
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_insertRecordCopy(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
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
            if (json.resultCode === CODE_SUCCESSFUL) {
                alert("複写登録が正常に終了しました");
                aspit.closeLayer(xLayerLevel);
            } else {
                asShowMainMessageActionSearchCopy(json.resultMessage);
            }
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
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
    if (!afValidate_loadMeisai()) {
        return;
    }

    //セレクトボックスの名称
    $("#fcOwnerName").val($("#fcOwner").find("option:selected:first").text());
    $("#tenpoName").val($("#tenpo").find("option:selected:first").text());
    $("#shiiresakiName").val($("#shiiresaki").find("option:selected").text());
    $("#daibunruiName").val($("#daibunrui").find("option:selected").text());

    //ダウンロード用Exe起動処理要求
    as_kickExeDownload(aspit.getFormData(searchForm, null, null));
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

//region loadUploadLayer用の関数（アップロードレイヤ表示）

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

//region uploadForm用の関数（アップロード）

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

//region loadHistoryLayer用の関数（履歴レイヤ表示）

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
    gotoTmfg21Form.submit();
}

//endregion
