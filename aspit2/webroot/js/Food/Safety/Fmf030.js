/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global meisaiForm_loadLayerShohinInfoMeisai: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_UPDATE_RECORDS: false */
/*global URL_LOAD_AUTO_RELATION_RESULT: false */
/*global URL_UPDATE_RELATION_REQUEST: false */
/*global URL_DELETE_RECORDS: false */
/*global URL_LOAD_LAYER_SHOHIN_INFO_SELECT: false */
/*global URL_LOAD_LAYER_SHOHIN_REQUEST: false */
/*global URL_KICK_EXE_FMP_080: false */
/*global URL_WAIT_FMP_080: false */
/*global URL_LOAD_LAYER_SHOHIN_INFO_MEISAI: false */
/*global URL_LOAD_LAYER_ITF_CODE_SELECT: false */
/*global URL_DOWNLOAD_PDF: false */
/*global URL_WAIT_PDF: false */
/*global URL_DOWNLOAD_FILE_CSV: false */
/*global layerForm_loadLayerShohinInfoSelect: false */
/*global URL_BLANK: false */
/*global MAX_YEAR_HANDLING_DATE: false */
/*global MIN_YEAR_HANDLING_DATE: false */

/**
 * 「商品関連付けマスタ」画面用JavaScriptファイル
 *
 * @version  Rev 23.9.26  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} shokuzaiCodeFrom
 * @property {Object} shokuzaiCodeTo
 * @property {Object} shokuzaiCodeList
 * @property {Object} shokuzaiCodeMethod
 * @property {Object} pageLimit
 * @property {Object} shokuzaiKbn
 * @property {Object} shohinUmu
 * @property {Object} shohinRequest
 */

/**
 * 商品情報選択フォームの要素定義
 *
 * @typedef {Object} layerForm_loadLayerShohinInfoSelect
 * @property {Object} pageLimit_loadLayerShohinInfoSelect
 */

/**
 * Tmf210フォームの要素定義
 *
 * @typedef {Object} openWindowTmf210Form
 * @property {Object} defaultShokuzaiCode
 * @property {Object} defaultShokuzaiName
 * @property {Object} selectedKigyoCode
 */

/**
 * Fmf020フォームの要素定義
 *
 * @typedef {Object} openWindowFmf020Form
 * @property {Object} mode
 * @property {Object} gyoshaCode
 * @property {Object} kigyoCode
 * @property {Object} makerCode
 * @property {Object} makerPrivateCode
 * @property {Object} commonShohinCode
 * @property {Object} itfCode
 * @property {Object} hideQualityFlg
 * @property {Object} hidePriceFlg
 */

//DateObj
let targetDate;
let targetDate_loadLayerShohinInfoSelect;

//セレクトボックス用のDeferredインタフェース
let dfd_kigyo;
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
        return false;
    }
    if ($("#fromTransName").val() !== "0") {
        asOnClick_loadLayerShohinInfoSelect("");
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandInsertShohinInfoRequest":
                //商品情報登録依頼（コマンドリスト）
                asOnClick_loadLayerShohinRequest();
                break;
            case "commandInsertRequestCsv":
                //登録依頼CSV（コマンドリスト）
                downloadFileCSV();
                break;
            case "commandUpdateRelationRequest":
                //関連付け依頼確認（コマンドリスト）
                asOnClick_updateRelationRequest();
                break;
            case "commandUpdateAutoRelation":
                //自動関連付け（コマンドリスト）
                if ($("input[name='selectFlag']:checked").not("#newDataRow *").length === 0) {
                    alert("1つ以上選択チェックボックスにチェックを入れてください");
                    break;
                }
                asOnClick_UpdateAutoRelation();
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
            case "loadMeisai_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.select").prop("checked", true);
                break;
            case "loadMeisai_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.select").prop("checked", false);
                break;
            case "img_updateDate_calender":
                //仕入先食材更新
                targetDate.openCalendar();
                break;
            case "img_updateDate_loadLayerShohinInfoSelect_calender":
                //商品情報選択 最終更新日時
                targetDate_loadLayerShohinInfoSelect.openCalendar();
                break;
            case "noDate":
                $("#updateDate_Y").val("");
                $("#updateDate_M").val("");
                $("#updateDate_D").val("");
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
    targetDate = aspit.getDateObj("updateDate", "年月日");
    targetDate.minYear = MIN_YEAR_HANDLING_DATE;
    targetDate.maxYear = MAX_YEAR_HANDLING_DATE;
    targetDate_loadLayerShohinInfoSelect = aspit.getDateObj("updateDate_loadLayerShohinInfoSelect", "年月日");
    targetDate_loadLayerShohinInfoSelect.minYear = MIN_YEAR_HANDLING_DATE;
    targetDate_loadLayerShohinInfoSelect.maxYear = MAX_YEAR_HANDLING_DATE;

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //企業セレクト用
    const kigyoCriteriaFactory = function () {
        return {
            "baseDate": "",
            "useSafety": "1"
        };
    };
    dfd_kigyo = aspit.createSelectboxDeferred(
        "kigyo",
        "#kigyoCode",
        "pkey",
        "name",
        kigyoCriteriaFactory,
        "0",
        false,
        [{value: "0", text: "全ての企業"}]
    );
    //仕入先セレクト用
    const shiiresakiCriteriaFactory = function () {
        return {
            "flagRefineOnlyKigyo": 0,
            "showNotTraded": "1"
        };
    };
    dfd_shiiresaki = aspit.createSelectboxDeferred(
        "shiiresaki",
        "#shiiresakiCode",
        "pkey",
        "name",
        shiiresakiCriteriaFactory,
        "0",
        false,
        [{value: "0", text: "全ての仕入先"}]
    );
    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.addSearchLayer("kigyo", "#idKigyoSearch", 1, "#kigyoCode", "pkey", "name", kigyoCriteriaFactory);
    aspit.addSearchLayer("shiiresaki", "#idShiiresakiSearch", 1, "#shiiresakiCode", "pkey", "name", shiiresakiCriteriaFactory);
    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=shokuzaiCodeMethod]", asChangeShiiresakiShokuzaiCodeMethod);

    //検索フォーム：食材区分
    $(document).on("change", "input[type=radio][name='shokuzaiKbn']", function () {
        if (this.value === "0") {
            $("#kigyoCode").prop("disabled", false);
            $("input[type=radio][name='shohinRequest']").prop("disabled", false);
            $(".shokuzai-update span").text("仕入先食材更新");
        } else if (this.value === "1") {
            $("#kigyoCode").prop("disabled", true);
            $("input[type=radio][name='shohinRequest']").prop("disabled", true);
            $(".shokuzai-update span").text("自社管理食材更新");
        }
    });
    //検索フォーム：仕入先食材更新
    $(document).on("change", "#updateDate_Y, #updateDate_M, #updateDate_D", targetDate.setWeekName);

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

    //明細部フォーム：関連付けor食材登録押下
    $(document).on("click", ".shohinInfo div", function () {
        if ($(this).text() === "食材登録") {
            asOnClick_openWindowTmf210($(this));
        } else {
            const titleKey = $(this).closest("tr").find("input[name='titleKey']").val();
            asOnClick_loadLayerShohinInfoSelect(titleKey);
        }
    });

    //明細部フォーム：現関連商品情報
    $(document).on("click", ".relation span.link-text", function () {
        const makerCode = $(this).closest("tr").find("input[name='makerCode']").val();
        const makerPrivateCode = $(this).closest("tr").find("input[name='makerPrivateCode']").val();
        const janCode = $(this).closest("tr").find("input[name='janCode']").val();
        const itfCode = $(this).closest("tr").find("input[name='itfCode']").val();
        const fdbFlg = $(this).closest("tr").find("input[name='fdbFlg']").val();
        const tblFlg = $(this).closest("tr").find("input[name='tblFlg']").val();
        const shohinInfoGyoshaCode = $(this).closest("tr").find("input[name='shohinInfoGyoshaCode']").val();

        const xData = {
            "makerCode": makerCode,
            "makerPrivateCode": makerPrivateCode,
            "commonShohinCode": janCode,
            "itfCode": itfCode,
            "fdbFlg": fdbFlg,
            "hideQualityFlg": "",
            "hidePriceFlg": "",
            "tblFlg": tblFlg,
            "shohinInfoGyoshaCode": shohinInfoGyoshaCode,
        };

        asOnClick_openWindowFmf020(xData);
    });

    //明細部フォーム：商品関連付け削除
    $(document).on("click", ".delete div", function () {
        asOnClick_deleteRecords($(this));
    });

    /*--------------------
     * 商品情報選択レイヤイベント割り当て
     */
    $(document).on("click", "#actionInsert_loadLayerShohinInfoSelect", function () {
        asOnClick_kickExeFmp080();
    });
    $(document).on("click", "#actionResetCriteria_loadLayerShohinInfoSelect", function () {
        if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
            layerForm_loadLayerShohinInfoSelect.reset();
            //クッキー値の適用
            $(layerForm_loadLayerShohinInfoSelect.pageLimit_loadLayerShohinInfoSelect).val(aspit.loadCookie("pageLimit_loadLayerShohinInfoSelect", 10));
        }
    });

    //検索フォーム：最終更新日付
    $(document).on("change", "#updateDate_loadLayerShohinInfoSelect_Y, #updateDate_loadLayerShohinInfoSelect_M, #updateDate_loadLayerShohinInfoSelect_D", targetDate_loadLayerShohinInfoSelect.setWeekName);

    $(document).on("click", "#noDate_loadLayerShohinInfoSelect", function () {
        $("#updateDate_loadLayerShohinInfoSelect_Y").val("");
        $("#updateDate_loadLayerShohinInfoSelect_M").val("");
        $("#updateDate_loadLayerShohinInfoSelect_D").val("");
    });

    /*--------------------
     * 商品情報選択レイヤ明細イベント割り当て
     */
    $(document).on("change", "#loadLayerShohinInfoMeisai_page, #loadLayerShohinInfoMeisai_limit", function () {
        asStartPagination_layerForm_loadLayerShohinInfoSelect(this, this.name);
    });
    $(document).on("click", "#loadLayerShohinInfoMeisai_first", function () {
        asStartPagination_layerForm_loadLayerShohinInfoSelect(this, "first");
    });
    $(document).on("click", "#loadLayerShohinInfoMeisai_prev", function () {
        asStartPagination_layerForm_loadLayerShohinInfoSelect(this, "prev");
    });
    $(document).on("click", "#loadLayerShohinInfoMeisai_next", function () {
        asStartPagination_layerForm_loadLayerShohinInfoSelect(this, "next");
    });
    $(document).on("click", "#loadLayerShohinInfoMeisai_last", function () {
        asStartPagination_layerForm_loadLayerShohinInfoSelect(this, "last");
    });

    //関連付け処理開始
    $(document).on("click", "#detailTable_loadLayerShohinInfoMeisai span.link-text,#actionInsert_loadLayerItfCodeSelect", function (event) {
        const titleKey = $("#titleKey_loadLayerShohinInfoSelect").val();
        const shokuzaiKbn = $("input[type=hidden][name='shokuzaiKbn']").val();

        let key;
        let itfCode;
        if (event.target.id === "actionInsert_loadLayerItfCodeSelect") {
            key = $("#key_loadLayerItfCodeSelect").val();
            itfCode = $("select[name='itfCode_loadLayerItfCodeSelect']").val();
        } else {
            key = $(this).closest("tr").find("input[name='key_loadLayerShohinInfoSelect']").val();
            itfCode = $("#itfCode_loadLayerShohinInfoSelect_" + key).val();
        }
        const shohinName = $("#shohinName_" + key).val();
        const makerCode = $("#makerCode_" + key).val();
        const makerPrivateCode = $("#makerPrivateCode_" + key).val();
        const janCode = $("#janCode_" + key).val();
        const fdbFlg = $("#fdbFlg_loadLayerShohinInfoSelect_" + key).val();
        const tblFlg = $("#tblFlg_loadLayerShohinInfoSelect_" + key).val();
        const itfCodeList = itfCode.split(",");
        if (itfCodeList.length > 1) {
            const xMergeData = [
                {"name": "itfCode", "value": itfCode}
                ,
                {"name": "itfName", "value": $("#itfName_loadLayerShohinInfoSelect_" + key).val()}
                ,
                {"name": "key", "value": key}
            ];
            as_loadLayerItfCodeSelect(aspit.getFormData(null, xMergeData, null));
            return;
        }

        if ($("#fromTransName").val() !== "0") {
            const xData = {
                "shohinName": shohinName,
                "makerCode": makerCode,
                "makerPrivateCode": makerPrivateCode,
                "commonShohinCode": janCode,
                "itfCode": itfCode,
                "fdbFlg": fdbFlg,
            };
            asOnClick_returnTrans(xData);
        } else {
            const targetTr = $("input[name='titleKey']").filter(function () {
                return $(this).val() === titleKey;
            }).closest("tr");

            const kigyoCodeArray = [];
            targetTr.each(function () {
                if ($(this).find("input[name='selectFlag']").is(":checked")) {
                    let kigyoCode = $(this).find("input[name='kigyoCode']").val();
                    kigyoCodeArray.push(kigyoCode);
                }
            });
            const shokuzaiCode = targetTr.find("input[name='shokuzaiCode']").val();

            const xMergeData = [
                {"name": "makerCode", "value": makerCode}
                ,
                {"name": "makerPrivateCode", "value": makerPrivateCode}
                ,
                {"name": "janCode", "value": janCode}
                ,
                {"name": "fdbFlg", "value": fdbFlg}
                ,
                {"name": "kigyoCode", "value": kigyoCodeArray}
                ,
                {"name": "shokuzaiCode", "value": shokuzaiCode}
                ,
                {"name": "itfCode", "value": itfCode}
                ,
                {"name": "shokuzaiKbn", "value": shokuzaiKbn}
                ,
                {"name": "tblFlg", "value": tblFlg}
            ];

            asOnClick_updateRecords(xMergeData);
        }
    });

    // 商品情報選択明細の詳細ボタン押下
    $(document).on("click", "#detailTable_loadLayerShohinInfoMeisai div.input-button", function () {
        const key = $(this).closest("tr").find("input[name='key_loadLayerShohinInfoSelect']").val();
        const makerCode = $("#makerCode_" + key).val();
        const makerPrivateCode = $("#makerPrivateCode_" + key).val();
        const janCode = $("#janCode_" + key).val();
        const itfCode = $("#itfCode_loadLayerShohinInfoSelect_" + key).val();
        const fdbFlg = $("#fdbFlg_loadLayerShohinInfoSelect_" + key).val();
        const hideQualityFlg = $("#hideQualityFlg_" + key).val();
        const hidePriceFlg = $("#hidePriceFlg_" + key).val();
        const shohinInfoGyoshaCode = $("#shohinInfoGyoshaCode_" + key).val();
        const tblFlg = $("#tblFlg_loadLayerShohinInfoSelect_" + key).val();

        const xData = {
            "makerCode": makerCode,
            "makerPrivateCode": makerPrivateCode,
            "commonShohinCode": janCode,
            "itfCode": itfCode,
            "fdbFlg": fdbFlg,
            "hideQualityFlg": hideQualityFlg,
            "hidePriceFlg": hidePriceFlg,
            "shohinInfoGyoshaCode": shohinInfoGyoshaCode,
            "tblFlg": tblFlg,
        };

        asOnClick_openWindowFmf020(xData);
    });

    /*--------------------
    * 自動関連付け結果画面イベント割り当て
    */
    $(document).on("click", "#actionSearch_ReSearch", function () {
        asOnClick_ReSearch();
    });

    /*--------------------
    * 商品情報登録依頼レイヤイベント割り当て
    */
    $(document).on("click", "#actionDownloadPdf", function () {
        downloadPDF();
    });

    /*--------------------
    * このページを離れる場合にはポップアップウィンドウを閉じる
    */
    $(window).on("unload", function () {
        if (windowTmf210 != null && !windowTmf210.closed) {
            windowTmf210.close();
        }
        if (windowFmf020 != null && !windowFmf020.closed) {
            windowFmf020.close();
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
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    $(searchForm.shokuzaiKbn).val([aspit.loadCookie("shokuzaiKbn", 0)]);
    $(searchForm.shokuzaiCodeMethod).val([aspit.loadCookie("shokuzaiCodeMethod", 1)]);
    $(searchForm.shokuzaiNameCondition).val([aspit.loadCookie("shokuzaiNameCondition", 0)]);
    $(searchForm.shohinUmu).val([aspit.loadCookie("shohinUmu", 0)]);
    $(searchForm.shohinRequest).val([aspit.loadCookie("shohinRequest", 0)]);

    //表示制御
    asToggleSearchBlock(true);
    asChangeShiiresakiShokuzaiCodeMethod();

    //セレクトボックス初期化処理
    if ($("table[data-role]").data("role") === "shiire") {
        dfd_kigyo()
            .fail(function () {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            })
            .always(aspit.closeLoadingWait);
    } else {
        dfd_shiiresaki()
            .fail(function () {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            })
            .always(aspit.closeLoadingWait);
    }

    //食材区分による表示初期化
    if (searchForm.shokuzaiKbn.value === "0") {
        $("#kigyoCode").prop("disabled", false);
        $("input[type=radio][name='shohinRequest']").prop("disabled", false);
        $(".shokuzai-update span").text("仕入先食材更新");
    } else if (this.value === "1") {
        $("#kigyoCode").prop("disabled", true);
        $("input[type=radio][name='shohinRequest']").prop("disabled", true);
        $(".shokuzai-update span").text("自社管理食材更新");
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
    return confirm("商品関連付けマスタを終了してよろしいですか？");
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
    return !($("#fromTransName").val() !== "0" && vLayerLevel === 1);
}

//endregion

//----- 以下、画面固有関数

//region index用の関数（FDB商品業者食材情報 検索条件画面）

/**
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock(vFlg) {
    aspit.toggleSearchBlock(vFlg);
}

/**
 * コード・指定方法の変更時処理。
 */
function asChangeShiiresakiShokuzaiCodeMethod() {
    const $shokuzaiCodeRangeArea = $("#shokuzaiCodeRangeArea");
    const $shokuzaiCodeListArea = $("#shokuzaiCodeListArea");
    switch ($(searchForm.shokuzaiCodeMethod).filter(":checked").val()) {
        case "1":
        case "3":
            //値指定 or 前方一致
            $(searchForm.shokuzaiCodeFrom).prop("disabled", false);
            $(searchForm.shokuzaiCodeTo).prop("disabled", true);
            $(searchForm.shokuzaiCodeList).prop("disabled", true);
            $shokuzaiCodeListArea.hide();
            $shokuzaiCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.shokuzaiCodeFrom).prop("disabled", true);
            $(searchForm.shokuzaiCodeTo).prop("disabled", true);
            $(searchForm.shokuzaiCodeList).prop("disabled", false);
            $shokuzaiCodeRangeArea.hide();
            $shokuzaiCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.shokuzaiCodeFrom).prop("disabled", false);
            $(searchForm.shokuzaiCodeTo).prop("disabled", false);
            $(searchForm.shokuzaiCodeList).prop("disabled", true);
            $shokuzaiCodeListArea.hide();
            $shokuzaiCodeRangeArea.show();
            break;
    }

    if ($("input[type=radio][name='shokuzaiKbn']").filter(":checked").val() === "1") {
        $("#kigyoCode").prop("disabled", true);
        $("input[type=radio][name='shohinRequest']").prop("disabled", true);
        $(".shokuzai-update span").text("自社管理食材更新");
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

//region loadMeisai用の関数（FDB商品業者食材情報 明細画面）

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

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("shokuzaiKbn", $(searchForm.shokuzaiKbn).filter(":checked").val());
    aspit.saveCookie("shokuzaiCodeMethod", $(searchForm.shokuzaiCodeMethod).filter(":checked").val());
    aspit.saveCookie("shokuzaiNameCondition", $(searchForm.shokuzaiNameCondition).filter(":checked").val());
    aspit.saveCookie("shohinUmu", $(searchForm.shohinUmu).filter(":checked").val());
    aspit.saveCookie("shohinRequest", $(searchForm.shohinRequest).filter(":checked").val());

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //コード：コードチェック(最大13桁)・大小比較チェック
    const shokuzaiCodeMethod = $(searchForm.shokuzaiCodeMethod).filter(":checked").val();
    const $shokuzaiCodeFrom = $(searchForm.shokuzaiCodeFrom);
    const $shokuzaiCodeTo = $(searchForm.shokuzaiCodeTo);
    const $shokuzaiCodeList = $(searchForm.shokuzaiCodeList);
    switch (shokuzaiCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateStringCode($shokuzaiCodeFrom, "仕入先食材コード", 13)) {
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.validateStringCode($shokuzaiCodeFrom, "仕入先食材コード", 13)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateStringCode($shokuzaiCodeFrom, "仕入先食材コード(開始)", 13)) {
                return false;
            }
            if (!aspit.validateStringCode($shokuzaiCodeTo, "仕入先食材コード(終了)", 13)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($shokuzaiCodeFrom, $shokuzaiCodeTo, "仕入先食材コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            const shokuzaiCodeList = aspit.zenkakuToHankaku($shokuzaiCodeList.val());
            let xArray = shokuzaiCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, str => (str !== ""));
            $shokuzaiCodeList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (let xIdx = 0; xIdx < xArray.length; xIdx++) {
                const xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidStringCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "仕入先食材コード"));
                        aspit.setFocus($shokuzaiCodeList);
                        return false;
                    }
                    if (xTempValue - 0 < 0) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, "仕入先食材コード", 0));
                        aspit.setFocus($shokuzaiCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 13)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "半角13文字"));
                        aspit.setFocus($shokuzaiCodeList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 200) {
                alert("200件まで指定可能です");
                aspit.setFocus($shokuzaiCodeList);
                return false;
            }
            $shokuzaiCodeList.val(xArray.join("\n"));
            break;
    }
    const $shokuzaiName = $("#shokuzaiName");
    if ($shokuzaiName.length) {
        //名称：最大長チェック(全角50文字)
        if (!aspit.validateMaxLength($shokuzaiName, "仕入先食材名称", 100)) {
            return false;
        }
    }
    // 日付妥当性チェック
    if (!aspit.validateDateByPrefix("updateDate", "仕入先食材更新", false, false)) {
        return false;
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
    $("#commandInsertShohinInfoRequest").addClass("display-none");
    $("#commandInsertRequestCsv").addClass("display-none");
    $("#commandUpdateRelationRequest").addClass("display-none");
    $("#commandUpdateAutoRelation").addClass("display-none");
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
            if ($("input[type=hidden][name='shokuzaiKbn']").val() === "0") {
                $("#commandInsertShohinInfoRequest").removeClass("display-none");
                $("#commandUpdateRelationRequest").removeClass("display-none");
            }
            $("#commandInsertRequestCsv").removeClass("display-none");
            $("#commandUpdateAutoRelation").removeClass("display-none");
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

//region updateRelationRequest用の関数（関連付け依頼確認）

/**
 * updateRecordsボタン押下時処理。
 */
function asOnClick_updateRelationRequest() {
    const checked = $("input[name='selectFlag']:checked");
    if (checked.length === 0) {
        alert("1つ以上選択チェックボックスにチェックを入れてください");
        return;
    } else if (!confirm("チェックされた商品の関連付け依頼を確認済みにしますか？")) {
        return;
    }

    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    let kigyoCodeArray = [];
    let shokuzaiCodeArray = [];
    let shokuzaiNameArray = [];
    checked.closest("tr").find("input[name='kigyoCode']").each(function () {
        kigyoCodeArray.push($(this).val());
    });
    checked.closest("tr").find("input[name='shokuzaiCode']").each(function () {
        shokuzaiCodeArray.push($(this).val());
    });
    checked.closest("tr").find("input[name='shokuzaiName']").each(function () {
        shokuzaiNameArray.push($(this).val());
    });
    let xMergeData = [
        {"name": "kigyoCode", "value": kigyoCodeArray}
        ,
        {"name": "shokuzaiCode", "value": shokuzaiCodeArray}
        ,
        {"name": "shokuzaiName", "value": shokuzaiNameArray}
        ,
    ];

    //更新実行
    as_updateRelationRequest(aspit.getFormData(null, xMergeData, null));
}

/**
 * 関連付け依頼確認処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateRelationRequest(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandInsertShohinInfoRequest").addClass("display-none");
    $("#commandInsertRequestCsv").addClass("display-none");
    $("#commandUpdateRelationRequest").addClass("display-none");
    $("#commandUpdateAutoRelation").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //レイヤ非表示化
    aspit.closeLayer(1);
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateRelationRequest"
        , url: URL_UPDATE_RELATION_REQUEST
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
            if (json.resultCode === 0 || json.resultCode === 2042) {
                //再検索
                asOnClick_loadMeisai();
            } else {
                aspit.closeLoadingWait();
            }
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

//region deleteRecords用の関数（関連付け削除）

/**
 * deleteRecordsボタン押下時処理。
 */
function asOnClick_deleteRecords(obj) {
    //削除確認
    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }

    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    const shokuzaiKbn = $("input[type=hidden][name='shokuzaiKbn']").val();
    const kigyoCode = obj.closest("tr").find("input[name='kigyoCode']").val();
    const shokuzaiCode = obj.closest("tr").find("input[name='shokuzaiCode']").val();
    const fdbFlg = obj.closest("tr").find("input[name='fdbFlg']").val();
    const xMergeData = [
        {"name": "kigyoCode", "value": kigyoCode}
        ,
        {"name": "shokuzaiCode", "value": shokuzaiCode}
        ,
        {"name": "fdbFlg", "value": fdbFlg}
        ,
        {"name": "shokuzaiKbn", "value": shokuzaiKbn}
    ];

    //削除実行
    as_deleteRecords(aspit.getFormData(null, xMergeData, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteRecords(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteRecords"
        , url: URL_DELETE_RECORDS
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
            asOnClick_loadMeisai();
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

//region UpdateAutoRelation用の関数(自動関連付け)
/**
 * 自動関連付けボタン押下時処理。
 */
function asOnClick_UpdateAutoRelation() {
    if (!confirm("自動で関連付けしますか？")) {
        return;
    }
    //一番上にスクロールさせる
    aspit.scrollTop();

    //Exe起動処理要求
    as_kickExeFmp080_UpdateAutoRelation(aspit.getFormData(null, null, null));
}

/**
 * 登録実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_kickExeFmp080_UpdateAutoRelation(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //コマンドボタンを非表示
    $("#commandInsertShohinInfoRequest").addClass("display-none");
    $("#commandInsertRequestCsv").addClass("display-none");
    $("#commandUpdateRelationRequest").addClass("display-none");
    $("#commandUpdateAutoRelation").addClass("display-none");
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_kickExeFmp080_UpdateAutoRelation"
        , url: URL_KICK_EXE_FMP_080
        , data: vData
        , success: json => { // 正常系処理
            // 待ち合わせ（初回5秒）
            setTimeout(() => {
                as_waitFmp080_UpdateAutoRelation(json);
            }, 5000);
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * waitFmp080の処理。
 *
 */
function as_waitFmp080_UpdateAutoRelation(jsonFmp080) {
    if (jsonFmp080.resultCode === CODE_SUCCESSFUL) {
        //待ち合わせ
        let xMergeData = [
            {"name": "batchId", "value": jsonFmp080.batchId}
            ,
            {"name": "shoriId", "value": jsonFmp080.shoriId}
            ,
            {"name": "createDateTime", "value": jsonFmp080.createDateTime}
        ];
        let xData = aspit.getFormData(null, xMergeData, null);
        aspit.ajaxJSON({
            name: "asWaitPdf"
            , url: URL_WAIT_FMP_080
            , data: xData
            , success: json => { // 正常系処理
                switch (json.resultCode) {
                    case CODE_SUCCESSFUL:
                        as_UpdateAutoRelation(xMergeData);
                        break;
                    case CODE_PROCESSING:
                        //待ち合わせ続行
                        window.setTimeout(() => {
                            as_waitFmp080_UpdateAutoRelation(jsonFmp080);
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
            , error: () => { // Ajaxエラー時処理
                //Ajaxエラー
                asShowMainMessage_loadLayerShohinInfoSelect(getAspitMessage(CODE_COMMAND_ERROR));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        });
    } else {
        //エラー
        asShowMainMessage_loadLayerShohinInfoSelect(jsonFmp080.resultMessage);
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    }
}

/**
 * 自動関連付け実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_UpdateAutoRelation(vData) {
    //Ajax呼び出し
    const checkedArrays = [];
    $("input[name='selectFlag']:checked").not("#newDataRow *").closest("tr").each(function (index) {
        const shokuzaiKbn = $("input[type=hidden][name='shokuzaiKbn']").val();
        const kigyoCode = $(this).find("input[name='kigyoCode']").val();
        const kigyoName = $(this).find("input[name='kigyoName']").val();
        const shokuzaiCode = $(this).find("input[name='shokuzaiCode']").val();
        const shokuzaiName = $(this).find("input[name='shokuzaiName']").val();
        const shiiresakiKigyoShokuzaiJanCode = $(this).find("input[name='shiiresakiKigyoShokuzaiJanCode']").val();
        checkedArrays[index] = [shokuzaiKbn, kigyoCode, kigyoName, shokuzaiCode, shokuzaiName, shiiresakiKigyoShokuzaiJanCode];
    });

    let xMergeData = checkedArrays.map((checkedArray, index) => {
        return {"name": "resultArray" + index, "value": checkedArray};
    });
    xMergeData = [...vData, ...xMergeData];

    const xData = aspit.getFormData(null, xMergeData, null);
    aspit.load({
        selector: "#resultContainer"
        , name: "as_UpdateAutoRelation"
        , url: URL_LOAD_AUTO_RELATION_RESULT
        , data: xData
        , success: () => {
            const resultCode = +$("#resultCode_loadAutoRelationResult").val();
            $("#messageText_AutoRelationResult").html(aspit.lfToBr(getAspitMessage(resultCode)));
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
 * 自動関連付け失敗食材再検索ボタン押下時処理。
 */
function asOnClick_ReSearch() {
    //一番上にスクロールさせる
    aspit.scrollTop();
    const shokuzaiKbn = $("input[type=hidden][name='shokuzaiKbn']").val();
    const xMergeDataArray = [{"name": "shokuzaiKbn", "value": shokuzaiKbn}];
    const xPageLimitData = {"name": "pageLimit", "value": aspit.loadCookie("pageLimit", 10)};
    xMergeDataArray.push(xPageLimitData);
    $("#detailArea_noJanCode tbody tr,#detailArea_noShohin tbody tr,#detailArea_multipleShohin tbody tr,#detailArea_multipleItfCode tbody tr").each(function (index) {
        const kigyoCode = $(this).find("input[name='kigyoCode']").val();
        const shokuzaiCode = $(this).find("input[name='shokuzaiCode']").val();
        const shokuzaiName = $(this).find("input[name='shokuzaiName']").val();
        const shiiresakiKigyoShokuzaiJanCode = $(this).find("input[name='janCode']").val();
        const xArray = [kigyoCode, shokuzaiCode, shokuzaiName, shiiresakiKigyoShokuzaiJanCode];
        const xMergeData = {"name": "resultArray" + index, "value": xArray};
        xMergeDataArray.push(xMergeData);
    });

    //検索処理要求
    as_loadMeisai(aspit.getFormData(null, xMergeDataArray, null));
}

//endregion

//region loadLayerShohinInfoSelect用の関数（商品情報選択）

/**
 * loadLayerShohinInfoSelectボタン押下時処理。
 */
function asOnClick_loadLayerShohinInfoSelect(titleKey) {
    asHideMainMessage_loadLayerShohinInfoSelect();

    let targetTr = $("input[name='titleKey']").filter(function () {
        return $(this).val() === titleKey;
    }).closest("tr");

    if (!targetTr.find("input[name='selectFlag']").is(":checked") && $("#fromTransName").val() === "0") {
        alert("1つ以上選択チェックボックスにチェックを入れてください");
        return;
    }
    //一番上にスクロールさせる
    aspit.scrollTop();

    const xMergeData = [
        {"name": "titleKey", "value": titleKey}
    ];

    //レイヤ表示
    as_loadLayerShohinInfoSelect(aspit.getFormData(null, xMergeData, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerShohinInfoSelect(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage_loadLayerShohinInfoSelect();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerShohinInfoSelect"
        , url: URL_LOAD_LAYER_SHOHIN_INFO_SELECT
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerShohinInfoSelect").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);
                //クッキー値の適用
                $(layerForm_loadLayerShohinInfoSelect.pageLimit_loadLayerShohinInfoSelect).val(aspit.loadCookie("pageLimit_loadLayerShohinInfoSelect", 10));
                if ($("#fromTransName").val() !== "0") {
                    $("#actionCloseLayer_loadLayerShohinInfoSelect").attr("id", "commandWindowClose");
                }
            } else {
                asShowMainMessage_loadLayerShohinInfoSelect(getAspitMessage(resultCode));
            }
        }
        , error: () => {
            //Ajaxエラー
            asShowMainMessage_loadLayerShohinInfoSelect(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage_loadLayerShohinInfoSelect(vMessage) {
    $("#messageText_loadLayerShohinInfoSelect").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerShohinInfoSelect").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 */
function asHideMainMessage_loadLayerShohinInfoSelect() {
    $("#messageText_loadLayerShohinInfoSelect").empty();
    $("#messageContainer_loadLayerShohinInfoSelect").addClass("display-none");
}


//endregion

//region kickExeFmp080用の関数（FMP080起動）

/**
 * kickExeFmp080ボタン押下時処理。
 */
function asOnClick_kickExeFmp080() {
    asHideMainMessage_loadLayerShohinInfoSelect();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!afValidate_loadLayerShohinInfoSelect()) {
        return;
    }
    aspit.saveCookie("pageLimit_loadLayerShohinInfoSelect", $(layerForm_loadLayerShohinInfoSelect.pageLimit_loadLayerShohinInfoSelect).val());

    //Exe起動処理要求
    as_kickExeFmp080(aspit.getFormData(layerForm_loadLayerShohinInfoSelect, null, null));
}

/**
 * レイヤフォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadLayerShohinInfoSelect() {
    let $obj;
    //メーカー名：最大長チェック(全角25文字)
    $obj = $("#makerName");
    if (!aspit.validateMaxLength($obj, "メーカー名", 50)) {
        return false;
    }

    //メーカーコード：コードチェック(最大10桁)
    $obj = $("#makerCode_loadLayerShohinInfoSelect");
    if (!aspit.validateStringCode($obj, "メーカーコード", 10)) {
        return false;
    }

    //メーカープライベートコード：コードチェック(最大13桁)
    $obj = $("#makerPrivateCode_loadLayerShohinInfoSelect");
    if (!aspit.validateStringCode($obj, "メーカープライベートコード", 13)) {
        return false;
    }

    //共通商品コード：コードチェック(最大13桁)
    $obj = $("#janCode_loadLayerShohinInfoSelect");
    if (!aspit.validateStringCode($obj, "共通商品コード", 13)) {
        return false;
    }

    //商品名称：最大長チェック(全角50文字)
    $obj = $("#shohinName");
    if (!aspit.validateFileName($obj, "商品名称", 100)) {
        return false;
    }
    // 日付妥当性チェック
    if (!aspit.validateDateByPrefix("updateDate_loadLayerShohinInfoSelect", "最終更新日付", false, false)) {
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
function as_kickExeFmp080(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //メッセージを非表示
    asHideMainMessage_loadLayerShohinInfoSelect();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_kickExeFmp080"
        , url: URL_KICK_EXE_FMP_080
        , data: vData
        , success: json => { // 正常系処理
            // 待ち合わせ（初回5秒）
            setTimeout(() => {
                as_waitFmp080(json);
            }, 5000);
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerShohinInfoSelect(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region waitFmp080用の関数（FMP080処理待ち合わせ）

/**
 * waitFmp080の処理。
 *
 */
function as_waitFmp080(jsonFmp080) {
    if (jsonFmp080.resultCode === CODE_SUCCESSFUL) {
        //待ち合わせ
        let xMergeData = [
            {"name": "batchId", "value": jsonFmp080.batchId}
            ,
            {"name": "shoriId", "value": jsonFmp080.shoriId}
            ,
            {"name": "createDateTime", "value": jsonFmp080.createDateTime}
            ,
            {"name": "pageLimit", "value": jsonFmp080.pageLimit}
        ];
        const xData = aspit.getFormData(null, xMergeData, null);
        aspit.ajaxJSON({
            name: "as_waitFmp080"
            , url: URL_WAIT_FMP_080
            , data: xData
            , success: json => { // 正常系処理
                switch (json.resultCode) {
                    case CODE_SUCCESSFUL:
                        as_loadLayerShohinInfoMeisai(xData);
                        break;
                    case CODE_PROCESSING:
                        //待ち合わせ続行
                        window.setTimeout(() => {
                            as_waitFmp080(jsonFmp080);
                        }, 5000);
                        break;
                    default:
                        //エラー
                        asShowMainMessage_loadLayerShohinInfoSelect(json.resultMessage);
                        //処理待ち画像非表示化
                        aspit.closeLoadingWait();
                        break;
                }
            }
            , error: () => { // Ajaxエラー時処理
                //Ajaxエラー
                asShowMainMessage_loadLayerShohinInfoSelect(getAspitMessage(CODE_COMMAND_ERROR));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        });
    } else {
        //エラー
        asShowMainMessage_loadLayerShohinInfoSelect(jsonFmp080.resultMessage);
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    }
}

//endregion

//region loadLayerShohinInfoMeisai用の関数（商品情報取得）
/**
 * 取得実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerShohinInfoMeisai(vData) {
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer_loadLayerShohinInfoSelect"
        , name: "as_loadLayerShohinInfoMeisai"
        , url: URL_LOAD_LAYER_SHOHIN_INFO_MEISAI
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadMeisai_loadLayerShohinInfoSelect").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //明細Divを表示
                $("#resultContainer_loadLayerShohinInfoSelect").show();
            } else if (resultCode === CODE_NO_RECORD) {
                asShowMainMessage_loadLayerShohinInfoSelect(getAspitMessage(CODE_NO_RECORD));
            } else {
                asShowMainMessage_loadLayerShohinInfoSelect(getAspitMessage(resultCode));
            }
        }
        , error: () => {
            //Ajaxエラー
            asShowMainMessage_loadLayerShohinInfoSelect(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}


/**
 * loadLayerShohinInfoMeisai用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_layerForm_loadLayerShohinInfoSelect(vObj, vPaginatorName) {
    //検索実行
    as_loadLayerShohinInfoMeisai(aspit.getFormData(meisaiForm_loadLayerShohinInfoMeisai, null, vPaginatorName));
}


//endregion

//region updateRecords用の関数（関連付け更新）
/**
 * ITFコード選択レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerItfCodeSelect(vData) {
    const xLayerLevel = 2;
    //処理待ち画像表示
    aspit.openLoadingWait();
    $("#layerLevel2Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container"
        , name: "as_loadLayerItfCodeSelect"
        , url: URL_LOAD_LAYER_ITF_CODE_SELECT
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerItfCodeSelect").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);
            } else {
                asShowMainMessage_loadLayerShohinInfoSelect(getAspitMessage(resultCode));
            }
        }
        , error: () => {
            //Ajaxエラー
            asShowMainMessage_loadLayerShohinInfoSelect(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * updateRecordsボタン押下時処理。
 */
function asOnClick_updateRecords(vMergeData) {
    if (!confirm("関連付けしますか？")) {
        return;
    }
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //更新実行
    as_updateRecords(aspit.getFormData(null, vMergeData, null));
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
    $("#commandInsertShohinInfoRequest").addClass("display-none");
    $("#commandInsertRequestCsv").addClass("display-none");
    $("#commandUpdateRelationRequest").addClass("display-none");
    $("#commandUpdateAutoRelation").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //レイヤ非表示化
    aspit.closeLayer(1);
    aspit.closeLayer(2);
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
            asOnClick_loadMeisai();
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

//region openWindowTmf210用の関数（Tmf210のポップアップ）

// ポップアップウィンドウ
let windowTmf210;

/**
 * openWindowTmf210ボタン押下時処理。
 */
function asOnClick_openWindowTmf210(obj) {

    const shokuzaiCode = obj.closest("tr").find("input[name='shokuzaiCode']").val();
    const shokuzaiName = obj.closest("tr").find("input[name='shokuzaiName']").val();
    const kigyoCode = obj.closest("tr").find("input[name='kigyoCode']").val();

    const xData = {
        "shokuzaiCode": shokuzaiCode,
        "shokuzaiName": shokuzaiName,
        "kigyoShokuzaiName": shokuzaiName,
        "kigyoCode": kigyoCode,
    };

    if (windowTmf210 != null && !windowTmf210.closed) {
        windowTmf210.close();
    }
    windowTmf210 = aspit.openWindow(URL_BLANK, "windowTmf210", 1100, 600);
    openWindowTmf210Form.reset();
    openWindowTmf210Form.defaultShokuzaiCode.value = xData.shokuzaiCode;
    openWindowTmf210Form.defaultShokuzaiName.value = xData.shokuzaiName;
    openWindowTmf210Form.selectedKigyoCode.value = xData.kigyoCode;
    openWindowTmf210Form.submit();
}

/**
 * 遷移元画面に食材名を返却
 */
function asOnClick_returnTrans(vData) {
    /**
     * ★ポップアップ元画面の関数が見つからない警告を抑止する★
     * @typedef {Object} window.opener.inputForm
     * @property {Object} txtShohinName
     * @property {Object} hidShohinName
     * @property {Object} hidMakerCd
     * @property {Object} hidMakerPCd
     * @property {Object} hidCoShohin
     * @property {Object} hidFDBFLG
     * @property {Object} hidITFCode
     * @property {function} asSetKigyoShokuzaiName
     * @property {function} asSetKigyoShokuzaiKanaName
     *
     */
    window.opener.inputForm.txtShohinName.value = vData.shohinName;
    window.opener.inputForm.hidShohinName.value = vData.shohinName;
    window.opener.inputForm.hidMakerCd.value = vData.makerCode;
    window.opener.inputForm.hidMakerPCd.value = vData.makerPrivateCode;
    window.opener.inputForm.hidCoShohin.value = vData.commonShohinCode;
    window.opener.inputForm.hidFDBFLG.value = vData.fdbFlg;
    window.opener.inputForm.hidITFCode.value = vData.itfCode;
    if ($("#fromTransName").val() === "tmf210") {
        window.opener.asSetKigyoShokuzaiName();
        window.opener.asSetKigyoShokuzaiKanaName();
    }
    window.close();
}

//endregion

//region openWindowFmf020用の関数（Fmf020のポップアップ）

// ポップアップウィンドウ
let windowFmf020;

/**
 * openWindowFmf020ボタン押下時処理。
 */
function asOnClick_openWindowFmf020(vData) {
    if (windowFmf020 != null && !windowFmf020.closed) {
        windowFmf020.close();
    }
    windowFmf020 = aspit.openWindow("", "windowFmf020", 1100, 600);
    openWindowFmf020Form.reset();
    //商品リンク遷移
    openWindowFmf020Form.mode.value = "2"; //Fmf020Define MODE_REFER
    openWindowFmf020Form.makerCode.value = vData.makerCode;
    openWindowFmf020Form.makerPrivateCode.value = vData.makerPrivateCode;
    openWindowFmf020Form.commonShohinCode.value = vData.commonShohinCode;
    if (vData.itfCode.split(",").length === 1) {
        openWindowFmf020Form.itfCode.value = vData.itfCode;
    }
    openWindowFmf020Form.hideQualityFlg.value = vData.hideQualityFlg;
    openWindowFmf020Form.hidePriceFlg.value = vData.hidePriceFlg;

    if (vData.tblFlg === "1") {
        // 企業登録商品
        openWindowFmf020Form.kigyoCode.value = vData.shohinInfoGyoshaCode;
        openWindowFmf020Form.gyoshaCode.value = 0;
    } else {
        // メーカーor業者登録商品
        openWindowFmf020Form.gyoshaCode.value = vData.shohinInfoGyoshaCode;
        openWindowFmf020Form.kigyoCode.value = 0;
    }

    openWindowFmf020Form.submit();
}

//endregion

//region loadLayerShohinRequest用の関数（商品情報登録依頼表）

/**
 * loadLayerShohinRequestボタン押下時処理。
 */
function asOnClick_loadLayerShohinRequest() {
    if ($("input[name='selectFlag']:checked").length === 0) {
        alert("1つ以上選択チェックボックスにチェックを入れてください");
        return;
    }

    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    let xMergeData = [{"name": "createDateTime_shohinRequest", "value": $("#createDateTime_shohinRequest").val()}];

    //レイヤ表示
    as_loadLayerShohinRequest(aspit.getFormData(null, xMergeData, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerShohinRequest(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerShohinRequest"
        , url: URL_LOAD_LAYER_SHOHIN_REQUEST
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerShohinRequest").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);
                $("#createDateTime_shohinRequest").val($("#createDateTime_loadLayerShohinRequest").val());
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
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_downloadPDF() {
    const address = $("#address");
    const comment = $("#comment");
    const sender = $("#sender");

    if (address.length) {
        // 送信先：最大長チェック(全角125文字)
        if (!aspit.validateMaxLength(address, "送信先", 250)) {
            return false;
        }
    }
    if (comment.length) {
        // コメント：最大長チェック(全角100文字)
        if (!aspit.validateMaxLength(comment, "コメント", 200)) {
            return false;
        }
    }
    if (sender.length) {
        // 発信元：最大長チェック(全角125文字)
        if (!aspit.validateMaxLength(sender, "発信元", 250)) {
            return false;
        }
    }
    // チェックOK
    return true;
}

/**
 * downloadPDFの処理。
 *
 * ファイルダウンロード処理。
 */
function downloadPDF() {
    if (!afValidate_downloadPDF()) {
        return;
    }
    aspit.openLoadingWait();
    let address = $("#address").val();
    let comment = $("#comment").val();
    let sender = $("#sender").val();
    let createDateTime = $("input[name='createDateTime']").val();
    let createDateTimeShohinRequest = $("#createDateTime_shohinRequest").val();
    let xMergeData = [
        {"name": "address", "value": address}
        ,
        {"name": "comment", "value": comment}
        ,
        {"name": "sender", "value": sender}
        ,
        {"name": "createDateTime", "value": createDateTime}
        ,
        {"name": "createDateTimeShohinRequest", "value": createDateTimeShohinRequest}
        ,
    ];

    let checkedArrays = [];
    $("input[name='selectFlag']:checked").closest("tr").each(function (index) {
        let kigyoCode = $(this).find("input[name='kigyoCode']").val();
        let shokuzaiCode = $(this).find("input[name='shokuzaiCode']").val();
        checkedArrays[index] = [kigyoCode, shokuzaiCode];
    });

    xMergeData = xMergeData.concat(checkedArrays.map((checkedArray, index) => {
        return {"name": "resultArray" + index, "value": checkedArray};
    }));

    let xData = aspit.getFormData(null, xMergeData, null);

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "downloadPDF",
        url: URL_DOWNLOAD_PDF,
        data: xData,
        success: function (jsonOfPdf) { // 正常系処理
            if (jsonOfPdf.resultCode === CODE_SUCCESSFUL) {
                const xWaitData = aspit.getFormData(null, [{"name": "batchId", "value": jsonOfPdf.batchId}, {
                    "name": "fileName",
                    "value": jsonOfPdf.fileName
                }, {"name": "shoriId", "value": jsonOfPdf.shoriId}, {"name": "createDateTime", "value": jsonOfPdf.createDateTime}], null);
                const xParameterMap = {
                    name: "asWaitPreviewPdf", url: URL_WAIT_PDF, interval: 5000, data: xWaitData, success: function (json) {
                        aspit.showPdfByPreviewLog(json.shoriId, "商品情報登録依頼表", undefined, undefined, undefined, false);
                        //処理待ち画像非表示化
                        aspit.closeLoadingWait();
                    }, error: function (json) {
                        asShowMainMessage(json.resultMessage);
                        aspit.closeLayer(1);
                        //処理待ち画像非表示化
                        aspit.closeLoadingWait();
                    }
                };
                aspit.waitProcessing(xParameterMap);
            } else {
                //エラー処理
                asShowMainMessage(jsonOfPdf.resultMessage);
                aspit.closeLayer(1);
                aspit.closeLoadingWait();
            }
        },
        error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
    });
}

//endregion

//region downloadFileCSV用の関数（登録依頼CSV）
/**
 * downloadFileCSVの処理。
 *
 * ファイルダウンロード処理。
 */
function downloadFileCSV() {

    const createDateTime = $("input[name='createDateTime']").val();
    let xMergeData = [{"name": "createDateTime", "value": createDateTime}];

    const checkedArrays = [];
    $("input[name='selectFlag']:checked").closest("tr").each(function (index) {
        const kigyoCode = $(this).find("input[name='kigyoCode']").val();
        const shokuzaiCode = $(this).find("input[name='shokuzaiCode']").val();
        checkedArrays[index] = [kigyoCode, shokuzaiCode];
    });

    xMergeData = xMergeData.concat(checkedArrays.map((checkedArray, index) => {
        return {"name": "resultArray" + index, "value": checkedArray};
    }));

    let xData = aspit.getFormData(null, xMergeData, null);

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "downloadFileCSV",
        url: URL_DOWNLOAD_FILE_CSV,
        data: xData,
        success: function (response) {
            /**
             * @typedef {Object} response
             * @property {Object} csvData
             */
            const data = response.csvData;
            //Excel文字化け対策
            const bom = new Uint8Array([0xef, 0xbb, 0xbf]);
            const link = document.createElement("a");
            link.href = URL.createObjectURL(new Blob([bom, data], {type: "text/csv"}));
            link.download = "FDB登録依頼.csv";
            link.click();
        },
        error: () => {
            // エラー処理（詳細は省略）
        }
    });
}

//endregion
