/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_KICK_EXE_PREVIEW: false */
/*global URL_WAIT_PREVIEW: false */
/*global URL_LOAD_HISTORY_LAYER: false */
/*global URL_LOAD_LAYER_DENPYO_DETAILS: false */
/*global layerForm_loadLayerDenpyoDetails: false */
/*global URL_UPDATE_CHECK_ALL: false */
/*global isTenpo: false */
/*global isShiiresaki: false */
/*global REDUCED_TAX_RATE_START_DATE: false */
/*global isEdge: false */
/*global KIGYO_TENPO: false */
/*global userEigyosho: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */


/**
 * 「訂正伝票・削除履歴画面」画面用JavaScriptファイル
 *
 * @version  Rev 24.11.22 V2A9-868 納品明細書の改正電子帳簿保存法対応（s-1257） 新規作成 by 山下
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} pageLimit
 * @property {Object} outputMethod
 * @property {Object} searchConditions
 * @property {Object} shiiresakiNameKubun
 * @property {Object} kingakuFrom
 * @property {Object} kingakuTo
 */

/**
 * ダウンロードファイルフォームの要素定義
 *
 * @typedef {Object} downloadFileForm
 * @property {Object} fileName
 * @property {Object} isFileServer
 */

//DateObj
let targetDateFrom;
let targetDateTo;
//編集フラグ
let isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
let dfd_kigyo;
let dfd_tenpo;
let dfd_shiiresaki;
let dfd_eigyosho;
let dfd_kamoku;
//検索条件の仕入先名称種別の情報
let shiiresakiNameKubun = null;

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
                //プレビューEXE起動（コマンドリスト）
                asOnClick_kickExePreview(3);
                break;
            case "commandLoadHistoryLayer":
                //履歴レイヤ（コマンドリスト）
                asOnClick_loadHistoryLayer();
                break;
            case "commandConfigurePdf":
                //帳票設定（コマンドリスト）
                aspit.openConfigurePdfLayer();
                break;
            case "actionSearchOneDenpyo":
                //１伝票を表示するボタン
                asOnClick_kickExePreview(4);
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
            case "img_targetDateFrom_calender":
                //精算仕入日・売上日（抽出条件コンテンツ・カレンダー）
                targetDateFrom.openCalendar();
                break;
            case "img_targetDateTo_calender":
                //精算仕入日・売上日（抽出条件コンテンツ・カレンダー）
                targetDateTo.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_loadMeisai();
                break;
            case "loadMeisai_preview":
                //データ出力（明細部）
                asOnClick_meisaiPreview();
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
                $(meisaiForm).find("input.is-output").prop("checked", true);
                break;
            case "loadMeisai_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.is-output").prop("checked", false);
                break;
            case "all_toggleOn":
                //全選択（明細部）
                as_updateCheckAll(true);
                break;
            case "all_toggleOff":
                //全選択解除（明細部）
                as_updateCheckAll(false);
                break;
            case "actionHistory":
                //履歴の開閉（伝票詳細履歴レイヤ）
                asToggleDenpyoHistory();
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
    //カレンダーから年月日を取得する
    targetDateFrom = aspit.getDateObj("targetDateFrom", "年月日", "");
    targetDateTo = aspit.getDateObj("targetDateTo", "年月日", "");

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //店舗セレクト用
    const $kigyo = $("#kigyo");
    const $tenpo = $("#tenpo");
    let tenpoCriteriaFactory;
    if (isTenpo) {
        //店舗セレクトを表示しない
        dfd_tenpo = aspit.createDummyDeferred();
    } else {
        //店舗セレクトのための初期化が必要
        tenpoCriteriaFactory = function () {
            let kigyoCode = 0;
            if ($kigyo.length) {
                kigyoCode = $kigyo.val();
            }
            return {
                "kigyoCode": kigyoCode,
                "fixOnly": (kigyoCode === "0"),
                "eigyoshoCode": $eigyosho.val(),
                "excludeUnavailable": 1
            };
        };
        dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
            value: "0", text: "全ての店舗"
        }]);
    }

    //仕入先セレクト用
    let shiiresakiCriteriaFactory;
    if (isShiiresaki) {
        //仕入先セレクトを表示しない
        dfd_shiiresaki = aspit.createDummyDeferred();
    } else {
        //仕入先セレクトのための初期化が必要
        shiiresakiCriteriaFactory = function () {
            let kigyoCode = 0;
            let tenpoCode = 0;
            let tenpoPkey = $tenpo.val() - 0;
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
        };
        dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresaki", "#shiiresaki", "code", "name", shiiresakiCriteriaFactory, "0", false, [{
            value: "0", text: "全ての仕入先"
        }]);
    }

    //営業所セレクト用
    const $eigyosho = $("#eigyosho");
    let eigyoshoCriteriaFactory;
    if (isShiiresaki) {
        eigyoshoCriteriaFactory = function () {
            return {
                "appendZeroValue": "1",
                "append9999All": "1",
                "defaultValue": userEigyosho,
            };
        };
        dfd_eigyosho = aspit.createSelectboxDeferred("eigyosho", "#eigyosho", "code", "name", eigyoshoCriteriaFactory, "9999");
    } else {
        dfd_eigyosho = aspit.createDummyDeferred();
    }

    //企業セレクト用
    let kigyoCriteriaFactory;
    if (isShiiresaki) {
        kigyoCriteriaFactory = function () {
            return {
                "kigyoTenpo": KIGYO_TENPO,
                "eigyoshoCode": $eigyosho.val(),
                "fixOnly": ($eigyosho.val() === "9999"),
                "excludeUnavailable": "1"
            };
        };
        dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, "0", false, [{
            value: "0", text: "全ての企業"
        }]);
    } else {
        dfd_kigyo = aspit.createDummyDeferred();
    }

    //科目セレクト用（集計区分：集計科目以外）
    if (isShiiresaki) {
        let kamokuCriteriaFactory = function () {
            let kigyoCode = "0";
            if ($kigyo.length) {
                kigyoCode = $kigyo.val();
            }
            return {
                "kigyoCode": kigyoCode,
                "fixOnly": kigyoCode === "0",
                "summaryKubun": "0",
                "checkTrueFcKubun": 0
            };
        };
        dfd_kamoku = aspit.createSelectboxDeferred("kamoku", "#kamoku", "pkey", "name", kamokuCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての科目"
        }]);
    } else {
        dfd_kamoku = aspit.createDummyDeferred();
    }
    /*--------------------
     * セレクトボックス連動設定
     */
    if (isShiiresaki) {
        //仕入先ユーザの場合
        if (userEigyosho) {
            // 営業所 -> 企業 -> 店舗、
            //              -> 科目
            // 営業所セレクトの変更イベント
            $(document).on("change", "#eigyosho", function () {
                // 処理待ち画像表示
                aspit.openLoadingWait();
                // 営業所が変更されたときに企業・店舗・科目のセレクトボックスを更新
                dfd_kigyo()
                    .then(() => jQuery.when(
                            dfd_tenpo(),
                            dfd_kamoku()
                        )
                    )
                    .fail(function () {
                        asShowMainMessage(CODE_DB_ERROR);
                    }).always(aspit.closeLoadingWait);
            });
        }
        //企業セレクトの変更イベント
        $(document).on("change", "#kigyo", function () {
            //処理待ち画像表示
            aspit.openLoadingWait();
            // 企業が変更されたときに店舗・科目のセレクトボックスを更新
            jQuery.when(dfd_tenpo(), dfd_kamoku())
                .fail(function () {
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                })
                .always(aspit.closeLoadingWait);
        });
    } else {
        if (isTenpo) {
            //店舗ユーザの場合連動無し
        } else {
            //本部ユーザの場合
            //店舗 -> 仕入先
            //店舗セレクトの変更イベント
            $(document).on("change", "#tenpo", function () {
                //処理待ち画像表示
                aspit.openLoadingWait();
                // 店舗が変更されたときに仕入先のセレクトボックスを更新
                dfd_shiiresaki()
                    .fail(function () {
                        asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                    })
                    .always(aspit.closeLoadingWait);
            });
        }

    }

    /*--------------------
     * 検索レイヤ表示用
     */
    if (isShiiresaki) {
        aspit.addSearchLayer("kigyo", "#idKigyoSearch", 1, "#kigyo", "code", "name", kigyoCriteriaFactory);
        aspit.addSearchLayer("eigyosho", "#idEigyoshoSearch", 1, "#eigyosho", "code", "name", eigyoshoCriteriaFactory);
    } else {
        aspit.addSearchLayer("shiiresaki", "#idShiiresakiSearch", 1, "#shiiresaki", "code", "name", shiiresakiCriteriaFactory);
    }
    if (!isTenpo) {
        aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "pkey", "name", tenpoCriteriaFactory);
    }


    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：出力形式指定の変更時処理
    $(document).on("change", "input[name=outputMethod]", asChangeOutputMethod);
    //検索フォーム：（年度/月度/日付）の変更時処理
    $(document).on("change", "input[name=searchConditions]", asChangeSearchConditions);
    //検索フォーム：伝票番号のコード・指定方法
    $(document).on("change", "#searchForm input[name=denpyoNoMethod]", asChangeDenpyoNoMethod);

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
    //明細部：伝票番号リンク押下(伝票詳細履歴レイヤ表示)
    $(document).on("click", "#detailTable_loadMeisai span.link-text", function () {
        const denpyoNo = $(this).data("denpyoNo");
        const kigyoCode = $(this).data("kigyoCode");
        asOnClick_loadLayerDenpyoDetails(denpyoNo, kigyoCode);
    });
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", () => {
        isModified_meisaiForm = true;
    });

    /*--------------------
     * 伝票詳細履歴レイヤ部イベント割り当て
     */
    //伝票詳細履歴レイヤ部フォーム：プレビューボタン押下
    $(document).on("click", "#layerForm_loadLayerDenpyoDetails_new div.request-action-button ", function () {
        const revisionNo = $(this).data("revisionNo");
        asOnClick_denpyoDetailsPreview(revisionNo, true);
    });
    //伝票詳細履歴レイヤ部フォーム：プレビューボタン押下
    $(document).on("click", "#layerForm_loadLayerDenpyoDetails div.request-action-button ", function () {
        const revisionNo = $(this).data("revisionNo");
        asOnClick_denpyoDetailsPreview(revisionNo, false);
    });

    /*--------------------
     * 履歴レイヤ部イベント割り当て
     */
    //帳票のポップアップ表示処理
    $(document).on("click", "#detailArea_loadHistoryLayer .preview-file", function () {
        previewFile(this);
    });
    //出力履歴の検索設定参照
    $(document).on("click", "#downloadTable_loadHistoryLayer .show-detail, #previewTable_loadHistoryLayer .show-detail", function () {
        asOnClick_loadHistoryLayer_detailLink(this);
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
    $(searchForm.outputMethod).val([aspit.loadCookie("outputMethod", 0)]);
    $(searchForm.searchConditions).val([aspit.loadCookie("searchConditions", 3)]);
    if (!isShiiresaki) {
        $(searchForm.shiiresakiNameKubun).val([aspit.loadCookie("shiiresakiNameKubun", 0)]);
    }
    //表示制御
    asToggleSearchBlock(true);
    asChangeDenpyoNoMethod();
    asChangeOutputMethod();
    asChangeSearchConditions();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandLoadLayerDenpyoDetails,#commandKickExePreview,#commandLoadHistoryLayer,#commandConfigurePdf,#commandDummy").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    if (isShiiresaki) {
        //仕入先ユーザの場合
        if (userEigyosho) {
            $("#eigyosho, #kigyo, #tenpo, #kamoku").empty();
            dfd_eigyosho().then(function () {
                return dfd_kigyo();
            }).then(function () {
                return jQuery.when(dfd_tenpo(), dfd_kamoku());
            }).fail(function () {
                asShowMainMessage(CODE_DB_ERROR);
            })
                .always(aspit.closeLoadingWait);
        } else {
            $("#kigyo, #tenpo, #kamoku").empty();
            dfd_kigyo()
                .then(function () {
                    return jQuery.when(dfd_tenpo(), dfd_kamoku());
                })
                .fail(function () {
                    asShowMainMessage(CODE_DB_ERROR);
                })
                .always(aspit.closeLoadingWait);
        }
    } else {
        if (isTenpo) {
            //店舗ユーザの場合
            $("#shiiresaki").empty();
            dfd_shiiresaki()
                .fail(function () {
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                })
                .always(aspit.closeLoadingWait);
        } else {
            //企業ユーザの場合
            $("#shiiresaki, #tenpo").empty();
            dfd_tenpo()
                .then(dfd_shiiresaki)
                .fail(function () {
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                })
                .always(aspit.closeLoadingWait);
        }
    }
    aspit.closeLoadingWait();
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "訂正伝票・削除履歴画面"))) {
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

    aspit.toggleSearchBlock(vFlg);
}

/**
 * 伝票番号のコード・指定方法の変更時処理。
 */
function asChangeDenpyoNoMethod() {
    const $denpyoNoRangeArea = $("#denpyoNoRangeArea");
    const $denpyoNoListArea = $("#denpyoNoListArea");
    const $actionSearchOneDenpyo = $("#actionSearchOneDenpyo");
    switch ($(searchForm.denpyoNoMethod).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.denpyoNoFrom).prop("disabled", false);
            $(searchForm.denpyoNoTo).prop("disabled", true);
            $(searchForm.denpyoNoList).prop("disabled", true);
            $denpyoNoListArea.hide();
            $denpyoNoRangeArea.show();
            $actionSearchOneDenpyo.show();
            break;
        case "2":
            //複数指定
            $(searchForm.denpyoNoFrom).prop("disabled", true);
            $(searchForm.denpyoNoTo).prop("disabled", true);
            $(searchForm.denpyoNoList).prop("disabled", false);
            $denpyoNoRangeArea.hide();
            $denpyoNoListArea.show();
            $actionSearchOneDenpyo.hide();
            break;
        case "4":
            //範囲指定
            $(searchForm.denpyoNoFrom).prop("disabled", false);
            $(searchForm.denpyoNoTo).prop("disabled", false);
            $(searchForm.denpyoNoList).prop("disabled", true);
            $denpyoNoListArea.hide();
            $denpyoNoRangeArea.show();
            $actionSearchOneDenpyo.hide();
            break;
    }
}

/**
 * 出力形式指定の変更時処理。
 */
function asChangeOutputMethod() {
    const $outputListCondition = $("#outputListCondition");
    const $outputSingleCondition = $("#outputSingleCondition");
    switch ($(searchForm.outputMethod).filter(":checked").val()) {
        case "0":
            //単票(6行明細)選択
            //表示条件を非表示
            $outputListCondition.addClass("display-none");
            //科目セレクトボックスを非表示
            $outputSingleCondition.removeClass("display-none");
            break;
        case "1":
            //一覧(6行明細×4伝票)選択
            //表示条件を表示
            $outputListCondition.removeClass("display-none");
            //科目セレクトボックスを非表示
            $outputSingleCondition.addClass("display-none");
            break;
    }
}

/**
 * 検索条件（年度/月度/日付）の変更時処理。
 *
 */
function asChangeSearchConditions() {
    let $targetNendoArea = $("#targetNendo");
    let $targetGetsudoArea = $("#targetGetsudo");
    let $targetDateFromToArea = $("#targetDateFromTo");
    let $img_targetDateTo_calender = $("#img_targetDateTo_calender");
    let $img_targetDateTo_calender_off = $("#img_targetDateTo_calender_off");
    switch ($(searchForm.searchConditions).filter(":checked").val()) {
        case "1":
            //年度指定
            $targetNendoArea.show();
            $targetGetsudoArea.hide();
            $targetDateFromToArea.hide();
            break;
        case "2":
            //月度指定
            $targetNendoArea.hide();
            $targetGetsudoArea.show();
            $targetDateFromToArea.hide();
            break;
        case "3":
            //範囲指定
            $targetNendoArea.hide();
            $targetGetsudoArea.hide();
            $targetDateFromToArea.show();
            $img_targetDateTo_calender.show();
            $img_targetDateTo_calender_off.hide();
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

//region loadMeisai用の関数（明細画面）

/**
 * loadMeisaiボタン押下時処理。
 */
function asOnClick_loadMeisai() {
    asHideMainMessage();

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
    aspit.saveCookie("outputMethod", $(searchForm.outputMethod).filter(":checked").val());
    aspit.saveCookie("searchConditions", $(searchForm.searchConditions).filter(":checked").val());
    if (!isShiiresaki) {
        aspit.saveCookie("shiiresakiNameKubun", $(searchForm.shiiresakiNameKubun).filter(":checked").val());
    }

    //名称格納
    if (isShiiresaki) {
        if (userEigyosho) {
            const $eigyosho = $("#eigyosho");
            if ($eigyosho) {
                $("#eigyoshoName").val($eigyosho.find("option:selected").text());
            }
        }
        const $kigyo = $("#kigyo");
        if ($kigyo) {
            $("#kigyoName").val($kigyo.find("option:selected").text());
        }
        const $tenpo = $("#tenpo")[0];
        if ($tenpo) {
            const selectedOptions = Array.from($tenpo.selectedOptions);
            const selectedValues = selectedOptions.map(option => option.value);
            const selectedTexts = selectedOptions.map(option => option.text);
            if (selectedValues.includes("0")) {
                $("#tenpoName").val("全ての店舗");
            } else {
                const displayText = selectedTexts[0] + " ほか、" + selectedTexts.length + "件";
                $("#tenpoName").val(displayText);
            }
        }
        const $kamoku = $("#kamoku");
        if ($kamoku) {
            $("#kamokuName").val($kamoku.find("option:selected").text());
        }
    } else {
        const $tenpo = $("#tenpo");
        if ($tenpo) {
            $("#tenpoName").val($tenpo.find("option:selected").text());
        }
        const $shiiresaki = $("#shiiresaki");
        if ($shiiresaki) {
            $("#shiiresakiName").val($shiiresaki.find("option:selected").text());
        }
        $("#shiiresakiNameKubun").val($("input[name='shiiresakiNameKubun']:checked").val());
    }

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {

    //精算仕入日：日付妥当性チェック
    if (!aspit.validateDateByPrefix("targetDateFrom", isShiiresaki ? "売上日" : "精算仕入日", true)) {
        return false;
    }
    //精算仕入日：大小比較チェック
    if (!aspit.validateCompareDateByPrefix("targetDateFrom", "targetDateTo", isShiiresaki ? "売上日" : "精算仕入日")) {
        return false;
    }
    //精算仕入日：大小比較チェック(軽減税率対応)
    if (aspit.getDateByPrefix("targetDateTo") < REDUCED_TAX_RATE_START_DATE) {
        alert("軽減税率対応以降の日付を選択してください");
        aspit.setFocus($("#targetDateTo_Y"));
        return false;
    }

    //コード：コードチェック(最大8桁)・大小比較チェック
    const $denpyoNoMethod = $(searchForm.denpyoNoMethod).filter(":checked").val();
    const $denpyoNoFrom = $(searchForm.denpyoNoFrom);
    const $denpyoNoTo = $(searchForm.denpyoNoTo);
    const $denpyoNoList = $(searchForm.denpyoNoList);
    switch ($denpyoNoMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($denpyoNoFrom, "伝票番号", 8)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($denpyoNoFrom, "伝票番号(開始)", 8)) {
                return false;
            }
            if (!aspit.validateNumericCode1($denpyoNoTo, "伝票番号(終了)", 8)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($denpyoNoFrom, $denpyoNoTo, "伝票番号")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            const denpyoNoList = aspit.zenkakuToHankaku($denpyoNoList.val());
            let xArray = denpyoNoList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/).filter(str => (str > ""));
            $denpyoNoList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (let xIdx = 0; xIdx < xArray.length; xIdx++) {
                const xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "伝票番号"));
                        aspit.setFocus($denpyoNoList);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, name, 1));
                        aspit.setFocus($denpyoNoList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 8)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "半角8文字"));
                        aspit.setFocus($denpyoNoList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 200) {
                alert("200件まで指定可能です");
                aspit.setFocus($denpyoNoList);
                return false;
            }
            $denpyoNoList.val(xArray.join("\n"));
            break;
    }
    //仕入金額：数値チェック
    const $kingakuFrom = $(searchForm.kingakuFrom);
    const $kingakuTo = $(searchForm.kingakuTo);
    if (!aspit.validateNumeric($kingakuFrom, isShiiresaki ? "出荷金額(開始)" : "仕入金額(開始)", 8)) {
        return false;
    }
    if (!aspit.validateNumeric($kingakuTo, isShiiresaki ? "出荷金額(終了)" : "仕入金額(終了)", 8)) {
        return false;
    }
    //仕入金額：大小比較チェック
    if (!aspit.validateCompareNumeric($kingakuFrom, $kingakuTo, isShiiresaki ? "出荷金額" : "仕入金額")) {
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
 * 全選択・全選択解除処理
 *
 * @param {boolean} checked true:全選択押下時、false:全選択解除押下時
 */
function as_updateCheckAll(checked) {

    //処理待ち画像表示
    aspit.openLoadingWait();

    $(meisaiForm).find("input.is-output").prop("checked", checked);

    const xMergeData = [
        {"name": "checked", "value": checked ? "1" : "0"},
        {"name": "createDateTime", "value": $("#createDateTime").val()}
    ];

    const vData = aspit.getFormData(null, xMergeData, null);
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "update_check_all"
        , url: URL_UPDATE_CHECK_ALL
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage !== "") {
                //サーバーエラー
                //明細Div・メッセージを非表示
                $("#resultContainer").empty().hide();
                asShowMainMessage(json.resultMessage);
                //検索条件入力部非表示化
                asToggleSearchBlock(false);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            //明細Div・メッセージを非表示
            $("#resultContainer").empty().hide();
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
        }
        , complete: aspit.closeLoadingWait
    });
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
        selector: "#resultContainer",
        name: "as_loadMeisai",
        url: URL_LOAD_MEISAI,
        data: vData,
        success: as_loadMeisai_success,
        error: as_loadMeisai_error,
        complete: as_loadMeisai_complete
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
            //検索条件の仕入先名称種別情報を保持しておく
            shiiresakiNameKubun = $("#shiiresakiNameKubun").val();
            //明細Divを表示
            $("#resultContainer").show();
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

//region kickExePreview用の関数（帳票生成処理）

/**
 * kickExePreviewボタン押下時処理。
 *
 * @param vPreviewType  3:プレビューコマンド押下 , 4:1伝票を表示するボタン押下
 */
function asOnClick_kickExePreview(vPreviewType) {

    //入力内容を検証する
    if (!afValidate_kickExePreview(vPreviewType)) {
        return;
    }

    //名称格納
    if (isShiiresaki) {
        if (userEigyosho) {
            const $eigyosho = $("#eigyosho");
            if ($eigyosho) {
                $("#eigyoshoName").val($eigyosho.find("option:selected").text());
            }
        }
        const $kigyo = $("#kigyo");
        if ($kigyo) {
            $("#kigyoName").val($kigyo.find("option:selected").text());
        }
        const $tenpo = $("#tenpo")[0];
        if ($tenpo) {
            const selectedOptions = Array.from($tenpo.selectedOptions);
            const selectedValues = selectedOptions.map(option => option.value);
            const selectedTexts = selectedOptions.map(option => option.text);
            if (selectedValues.includes("0")) {
                $("#tenpoName").val("全ての店舗");
            } else {
                const displayText = selectedTexts[0] + " ほか、" + selectedTexts.length + "件";
                $("#tenpoName").val(displayText);
            }
        }
        const $kamoku = $("#kamoku");
        if ($kamoku) {
            $("#kamokuName").val($kamoku.find("option:selected").text());
        }
    } else {
        if (vPreviewType === "3") {
            const $tenpo = $("#tenpo");
            if ($tenpo) {
                $("#tenpoName").val($tenpo.find("option:selected").text());
            }
            const $shiiresaki = $("#shiiresaki");
            if ($shiiresaki) {
                $("#shiiresakiName").val($shiiresaki.find("option:selected").text());
            }
            $("#shiiresakiNameKubun").val($("input[name='shiiresakiNameKubun']:checked").val());
        }
    }

    const xMergeData = [
        //previewType  1:伝票詳細履歴レイヤのプレビュー押下 , 2:選択データ出力押下 , 3:プレビューコマンド押下 , 4:1伝票を表示するボタン押下
        {"name": "previewType", "value": vPreviewType},
    ];
    //プレビュー用Exe起動処理要求
    as_kickExePreview(aspit.getFormData(searchForm, xMergeData));
}

/**
 * プレビュー用の条件を検証する。
 *
 * @param vPreviewType  1:伝票詳細履歴レイヤのプレビュー押下 , 2:選択データ出力押下 , 3:プレビューコマンド押下 , 4:1伝票を表示するボタン押下
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_kickExePreview(vPreviewType) {
    switch (vPreviewType) {
        case 3:
            if (!afValidate_loadMeisai()) {
                return false;
            }
            break;
        case 4:
            if (!afValidate_singleDenpyo()) {
                return false;
            }
            break;
    }
    //チェックOK
    return true;
}

/**
 * 入力検索条件を検証する。
 * 1伝票を表示する押下時
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_singleDenpyo() {

    //精算仕入日：日付妥当性チェック
    if (!aspit.validateDateByPrefix("targetDateFrom", "精算仕入日", true)) {
        return false;
    }
    //精算仕入日：大小比較チェック
    if (!aspit.validateCompareDateByPrefix("targetDateFrom", "targetDateTo", "精算仕入日")) {
        return false;
    }
    //精算仕入日：大小比較チェック(軽減税率対応)
    if (aspit.getDateByPrefix("targetDateTo") < REDUCED_TAX_RATE_START_DATE) {
        alert("軽減税率対応以降の日付を選択してください");
        aspit.setFocus($("#targetDateTo_Y"));
        return false;
    }

    //伝票番号
    const $denpyoNoMethod = $(searchForm.denpyoNoMethod).filter(":checked").val();
    const $denpyoNoFrom = $(searchForm.denpyoNoFrom);
    if ($denpyoNoMethod === "1") {
        //値指定
        //伝票番号：必須チェック
        if (!aspit.validateNotEmpty($denpyoNoFrom, "伝票番号")) {
            return false;
        }
        //伝票番号：コードチェック(最大8桁)・大小比較チェック
        if (!aspit.validateNumericCode1($denpyoNoFrom, "伝票番号", 8)) {
            return false;
        }
    } else {
        //範囲指定・複数指定
        //画面制御するため起こりえない
        alert("１伝票を表示する場合は値指定を選択してください");
    }

    //チェックOK
    return true;
}

/**
 * loadMeisai_previewボタン押下時処理。
 */
function asOnClick_meisaiPreview() {
    const xMergeData = [
        //previewType  1:伝票詳細履歴レイヤのプレビュー押下 , 2:選択データ出力押下 , 3:プレビューコマンド押下 , 4:1伝票を表示するボタン押下
        {"name": "previewType", "value": 2},
        {"name": "revisionNo", "value": null},
    ];
    //プレビュー用Exe起動処理要求
    as_kickExePreview(aspit.getFormData(meisaiForm, xMergeData));
}

/**
 * 伝票詳細履歴レイヤのプレビューボタン押下時処理。
 *
 * @param vRevisionNo   選択改訂番号（伝票詳細履歴レイヤのプレビュー押下以外はNULL）
 * @param vIsNew        伝票の新旧判定(True:最新伝票,False:履歴伝票)
 */
function asOnClick_denpyoDetailsPreview(vRevisionNo, vIsNew) {

    const xMergeData = [
        //previewType  1:伝票詳細履歴レイヤのプレビュー押下 , 2:選択データ出力押下 , 3:プレビューコマンド押下 , 4:1伝票を表示するボタン押下
        {"name": "previewType", "value": 1},
        {"name": "revisionNo", "value": vRevisionNo},
        {"name": "isNew", "value": vIsNew ? 1 : 0},
        {"name": "shiiresakiNameKubun", "value": shiiresakiNameKubun},
    ];
    //プレビュー用Exe起動処理要求
    as_kickExePreview(aspit.getFormData(layerForm_loadLayerDenpyoDetails, xMergeData));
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
        name: "as_kickExePreview", url: URL_KICK_EXE_PREVIEW, data: vData, success: json => { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //履歴レイヤを表示
                as_loadHistoryLayer(aspit.getFormData(null, null, null), true);
                // 待ち合わせ（初回は2秒）
                setTimeout(() => {
                    as_waitPreview(json);
                }, 2000);
            } else {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }, error: () => { // Ajaxエラー時処理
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
    const xMergeData = [{"name": "shoriId", "value": jsonOfWaiting.shoriId}, {"name": "batchId", "value": jsonOfWaiting.batchId}];
    const xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitPreview", url: URL_WAIT_PREVIEW, data: xData, success: json => { // 正常系処理
            if ($("#layerLevel1Container").css("display") === "block") {
                if (json.status < 100) {
                    if (json.status > 0) {
                        $("#shoriStatusPreview_" + jsonOfWaiting.shoriId).text("処理中(" + json.status + "/5)");
                    }
                    //毎秒更新チェック
                    setTimeout(() => {
                        as_waitPreview(jsonOfWaiting);
                    }, 1000);
                } else {
                    //履歴レイヤを表示
                    as_loadHistoryLayer(aspit.getFormData(null, null, null), false);
                }
            }
        }, error: () => { // Ajaxエラー時処理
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
 * @param {object}  vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {boolean} isProcessing 処理中フラグ
 */
function as_loadHistoryLayer(vData, isProcessing) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container", name: "as_loadHistoryLayer", url: URL_LOAD_HISTORY_LAYER, data: vData, success: () => {
            const resultCode = $("#resultCode_loadHistoryLayer").val() - 0;
            initialize_loadHistoryLayer(resultCode, isProcessing);
        }, error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}


/**
 * 履歴レイヤの初期化処理。
 *
 * @param {numeric} resultCode   結果コード
 * @param {boolean} isProcessing 処理中フラグ
 */
function initialize_loadHistoryLayer(resultCode, isProcessing) {
    const xLayerLevel = 1;
    switch (resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
            const xExistsProcessing = $("#existsProcessing_loadHistoryLayer").val();

            //レイヤを初期化して表示
            const $progressMessage = $("#progressMessage_loadHistoryLayer");
            if (isProcessing) {
                $progressMessage.html(aspit.lfToBr("この画面を閉じても処理は継続されます。\n" + "条件によっては処理に時間がかかりますので、「閉じる」を押してしばらくしてから履歴画面から状況をご確認ください。"));
                $progressMessage.removeClass("display-none");
            } else {
                $progressMessage.empty().addClass("display-none");
            }
            aspit.openLayer(xLayerLevel);

            // 処理中データが存在する場合１分毎に再表示
            if (xExistsProcessing) {
                const openTimestamp = $("#openTimestamp_loadHistoryLayer").val();
                setTimeout((vTimeStamp => () => {
                    // 出力履歴レイヤを表示し続けているとき（TimeStampが履歴レイヤ初期化時から更新されていない時）
                    if ($("#layerLevel1Container").css("display") === "block" && vTimeStamp === $("#openTimestamp_loadHistoryLayer").val()) {
                        const progress = !$("#progressMessage_loadHistoryLayer").hasClass("display-none");
                        as_loadHistoryLayer(aspit.getFormData(null, null, null), progress);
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

//region previewFile用の関数（指定ファイルのプレビュー）
/**
 * previewFileの処理。
 *
 * 帳票のポップアップ表示処理。
 *
 * @param {object} vObj クリックされた対象のdivオブジェクト
 */
function previewFile(vObj) {
    const xFileNamePdf = $(vObj).data("fileNamePdf");
    if (isEdge) {
        //PDFＤＬ
        $(downloadFileForm.fileName).val(xFileNamePdf);
        downloadFileForm.submit();
    } else {
        //PDF表示
        aspit.showFileServerPdf(xFileNamePdf, "納品明細書電子帳簿");
    }
}

//endregion

//region loadLayerDenpyoDetails用の関数（伝票詳細履歴レイヤ）

/**
 * loadLayerDenpyoDetailsボタン押下時処理。
 *
 * @param {object} vDenpyoNo クリックされた対象の伝票番号
 * @param {object} kigyoCode クリックされた対象の企業CD
 */
function asOnClick_loadLayerDenpyoDetails(vDenpyoNo, kigyoCode) {
    asHideMainMessage();

    const xMergeData = [
        {"name": "denpyoNo", "value": vDenpyoNo},
        {"name": "kigyoCode", "value": kigyoCode},
    ];
    //レイヤ表示
    as_loadLayerDenpyoDetails(aspit.getFormData(meisaiForm, xMergeData, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerDenpyoDetails(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container", name: "as_loadLayerDenpyoDetails", url: URL_LOAD_LAYER_DENPYO_DETAILS, data: vData, success: () => {
            const resultCode = +$("#resultCode_loadLayerDenpyoDetails").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);
            } else {
                asShowMainMessage(getAspitMessage(resultCode));
            }
        }, error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}


/**
 * 履歴を表示ボタン押下時のトグル処理。
 *
 */
function asToggleDenpyoHistory() {

    const targetObj = $("#historyDenpyo");

    //トグルテキストを切り替える( 開く <--> 閉じる )
    aspit.toggleTargetBlock(targetObj, "履歴", $("#actionHistory_loadLayerDenpyoDetails"), $("#actionToggleCriteriaSymbol_loadLayerDenpyoDetails"));

}

//endregion
