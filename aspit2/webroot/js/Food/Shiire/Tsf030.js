/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global scrollForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_UPDATE_CHECK_ALL: false */
/*global URL_GET_DENPYO_EXISTS: false */
/*global URL_UPDATE_KENPIN: false */
/*global URL_KICK_EXE_DOWNLOAD: false */
/*global URL_WAIT_DOWNLOAD: false */
/*global URL_BLANK: false */
/*global URL_LOAD_MEISAI_FOR_APPEND: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global MEISAI_MAX_COUNT: false */
/*global AUTO_SEARCH_FLAG: false */
/*global gotoTsr140Form: false */

/**
 * 「未検品一覧」画面用JavaScriptファイル
 *
 * @version Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成 by 白水
 * @version Rev 19.4.5   No.18_015 軽減税率対応(s-57) ロジックに合わせて実装追加 by 村井
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} shiireDate_Y
 * @property {Object} shiireDate_M
 * @property {Object} shiireDate_D
 * @property {Object} targetUseDate_Y
 * @property {Object} targetUseDate_M
 * @property {Object} targetUseDate_D
 * @typedef {Object} meisaiForm
 * @property {Object} displayMethod
 * @property {Object} pageLimit
 *
 * @typedef {Object} gotoTsr140Form
 */

//DateObj
var shiireDate;
//編集フラグ
var isModified_meisaiForm;
//非表示中のチェックON数
var hideKenpinCount = 0;
//セレクトボックス用のDeferredインタフェース
var dfd_gyotai;
var dfd_chiku;
var dfd_tenpo;
var dfd_bumon;
var dfd_shiiresaki;
var dfd_deliveryPattern;

// ポップアップウィンドウ
var windowTsf050;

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
            case "commandKickExeDownload":
            case "commandKickExeDownload_meisaiArea":
                //データ出力（コマンドリスト）
                as_kickExeDownload(aspit.getFormData(null, null, null));
                break;
            case "commandGoToTsr140":
                //納品/返品明細書（コマンドリスト）
                if (afConfirmForPageClosing()) {
                    gotoTsr140Form.submit();
                }
                break;
            case "commandUpdateKenpin":
                //検品処理（コマンドリスト）
                asOnClick_updateKenpin();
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
            case "actionSearchOneDenpyo":
                //１伝票を表示する
                asOnClick_searchOneDenpyo();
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
            case "loadMeisai_toggleOn":
            case "loadMeisai_bottom_toggleOn":
                //全選択（明細部）
                if (confirm("全明細を検品指定選択しますが、よろしいですか？")) {
                    as_updateCheckAll(true);
                }
                break;
            case "loadMeisai_toggleOff":
            case "loadMeisai_bottom_toggleOff":
                //全選択解除（明細部）
                if (confirm("全明細を検品指定選択解除しますが、よろしいですか？")) {
                    as_updateCheckAll(false);
                    $(meisaiForm.existCheck).val("");
                }
                break;
            case "img_shiireDate_calender":
                //仕入れ日From（カレンダー）
                shiireDate.openCalendar();
                break;
            default:
                var $button = $(this);
                if ($button.hasClass("image-calender")) {
                    var xFieldPrefix = $button.data("fieldPrefix");
                    var xDefaultDate = $("#" + xFieldPrefix).val();
                    var xChoiceCallback = function (vFieldPrefix, vDate) {
                        $("#" + vFieldPrefix + "_MD").text(moment(vDate, "YYYY/MM/DD").format("MM/DD"));
                        isModified_meisaiForm = true;
                    };
                    aspit.openCalendarByPrefix(xFieldPrefix, "実施日", xChoiceCallback, xDefaultDate);
                }
                if ($button.hasClass("click-question-icon")) {
                    // ヘルプレイヤーの表示。
                    aspit.openLayerById("layerInformationContainer", 1, 100);
                }
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    //画面を閉じるときにポップアップも閉じる
    $(window).on("unload", function () {
        if (windowTsf050) {
            windowTsf050.close();
        }
    });

    /*--------------------
     * DateObj取得
     */
    aspit.setStandardMinYear(MIN_YEAR);
    aspit.setStandardMaxYear(MAX_YEAR);
    aspit.setCalenderCallChangeEvent();
    shiireDate = aspit.getDateObj("shiireDate", "仕入日");
    /*--------------------
     * 三角アイコン押下による伝票情報表示切替イベント割り当て
     */
    var xGetToggleTarget = function (vObj) {
        var xKey = $(vObj).data("key");
        return $("#denpyoMeisaiTable_" + xKey).find("tbody tr.detail-item-row");
    };
    aspit.addArrowButtonClickEvent(xGetToggleTarget);
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    var $gyotai = $("#gyotai");
    var $chiku = $("#chiku");
    var $tenpo = $("#tenpo");
    var $shiiresaki = $("#shiiresaki");

    //業態セレクト用
    var gyotaiCriteriaFactory = function () {
        return {};
    };
    if ($gyotai.length) {
        dfd_gyotai = aspit.createSelectboxDeferred("gyotai", "#gyotai", "code", "name", gyotaiCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての業態"
        }]);
    } else {
        dfd_gyotai = aspit.createDummyDeferred();
    }
    //地区セレクト
    var chikuCriteriaFactory = function () {
        return {};
    };
    if ($chiku.length) {
        dfd_chiku = aspit.createSelectboxDeferred("chiku", "#chiku", "code", "name", chikuCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての地区"
        }]);
    } else {
        dfd_chiku = aspit.createDummyDeferred();
    }
    //店舗セレクト用
    var tenpoCriteriaFactory = function () {
        return {
            "gyotaiCode": $gyotai.val(),
            "chikuCode": $chiku.val()
        };
    };
    if ($tenpo.length) {
        dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "code", "name", tenpoCriteriaFactory, "", false, [{
            value: "0",
            text: "全ての店舗"
        }]);
    } else {
        dfd_tenpo = aspit.createDummyDeferred();
    }
    //部門セレクト用

    var bumonCriteriaFactory = function () {
        var tenpoCode;
        if ($tenpo.length) {
            tenpoCode = $tenpo.val();
        } else {
            tenpoCode = 0;
        }
        return {
            "tenpoCode": tenpoCode,
            "nameOnly": 1
        };
    };
    dfd_bumon = aspit.createSelectboxDeferred("bumon", "#bumon", "code", "name", bumonCriteriaFactory, "0", false, [{
        value: "",
        text: "全ての部門"
    }]);
    //仕入先セレクト用
    var shiiresakiCriteriaFactory = function () {
        var tenpoCode;
        if ($tenpo.length) {
            tenpoCode = $tenpo.val();
        } else {
            tenpoCode = 0;
        }
        return {
            "tenpoCode": tenpoCode,
            "excludeKenpinTrust": "1"
        };
    };
    dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresaki", "#shiiresaki", "code", "name", shiiresakiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての仕入先"
    }]);
    //配送パターンセレクト用
    if ($("#shiiresakiDeliveryPattern").length) {
        var deliveryPatternCriteriaFactory = function () {
            if ($shiiresaki.val() !== "0") {
                return {
                    "shiiresakiCode": $shiiresaki.val(),
                    "fixOnly": false
                };
            } else {
                return {
                    "shiiresakiCode": $shiiresaki.val(),
                    "fixOnly": true
                };
            }
        };
        dfd_deliveryPattern = aspit.createSelectboxDeferred("shiiresakiDeliveryPattern", "#shiiresakiDeliveryPattern", "code", "name", deliveryPatternCriteriaFactory, "", false, [{
            value: "",
            text: "全ての配送パターン"
        }]);
    } else {
        dfd_deliveryPattern = aspit.createDummyDeferred();
    }
    /*--------------------
     * 検索レイヤ表示用
     */
    //業態検索レイヤ
    aspit.addSearchLayer("gyotai", "#idGyotaiSearch", 1, "#gyotai", "code", "name", gyotaiCriteriaFactory);
    //地区検索レイヤ
    aspit.addSearchLayer("chiku", "#idChikuSearch", 1, "#chiku", "code", "name", chikuCriteriaFactory);
    //店舗検索レイヤ
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "code", "name", tenpoCriteriaFactory);
    //仕入先検索レイヤ
    aspit.addSearchLayer("shiiresaki", "#idShiiresakiSearch", 1, "#shiiresaki", "code", "name", shiiresakiCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //業態セレクトの変更イベント
    $(document).on("change", "#gyotai", function () {
        jQuery.when(dfd_tenpo().then(dfd_bumon), dfd_shiiresaki().then(dfd_deliveryPattern)).always(aspit.closeLoadingWait);
    });
    //地区セレクトの変更イベント
    $(document).on("change", "#chiku", function () {
        jQuery.when(dfd_tenpo().then(dfd_bumon), dfd_shiiresaki().then(dfd_deliveryPattern)).always(aspit.closeLoadingWait);
    });
    //店舗セレクトの変更イベント
    $(document).on("change", "#tenpo", function () {
        jQuery.when(dfd_bumon(), dfd_shiiresaki().then(dfd_deliveryPattern)).always(aspit.closeLoadingWait);
    });
    //仕入先セレクトの変更イベント
    $(document).on("change", "#shiiresaki", function () {
        jQuery.when(dfd_deliveryPattern()).always(aspit.closeLoadingWait);
    });
    //伝票番号ラジオボタン
    $(document).on("change", "#searchForm input[name=denpyoNoMethod]", asChangeDenpyoNoMethod);
    //発注書兼納品書番号ラジオボタン
    $(document).on("change", "#searchForm input[name=hacchuNouhinNoMethod]", asChangeHacchuNouhinNoMethod);
    //指定なしボタン
    $(document).on("click", "#actionUnspecified", asOnClick_dateClear);
    //表示方法変更ラジオボタン
    $(document).on("change", "#searchForm input[name=displayMethod]", asChangeDisplayMethod);
    //仕入日
    $(document).on("change", "#shiireDate_Y, #shiireDate_M, #shiireDate_D", shiireDate.setWeekName);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit, #loadMeisai_bottom_page, #loadMeisai_bottom_limit", function () {
        this.prevValue = this.value;
    });
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", function () {
        /*明細上部から明細下部へセレクトボックスの値を同期*/
        $("#loadMeisai_bottom_page").val($("#loadMeisai_page").val());
        $("#loadMeisai_bottom_limit").val($("#loadMeisai_limit").val());
        /*遷移開始*/
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>の変更イベント(明細下部)
    $(document).on("change", "#loadMeisai_bottom_page, #loadMeisai_bottom_limit", function () {
        /*明細下部から明細上部へセレクトボックスの値を同期*/
        $("#loadMeisai_page").val($("#loadMeisai_bottom_page").val());
        $("#loadMeisai_limit").val($("#loadMeisai_bottom_limit").val());
        /*遷移開始*/
        asStartPagination_loadMeisai(this, this.name);
    });

    //明細部：伝票リンククリック時イベント
    $(document).on("click", "#detailArea_loadMeisai .action-goto-tsf050", function () {
        var denpyoNo = $(this).data("number");
        as_gotoTsf050(denpyoNo);
    });
    //明細部：仕入数量/発注数量の変更時イベント
    $(document).on("blur", "#detailArea_loadMeisai_soft_merit_meisai .quantity", function () {
        as_calcKingaku_loadMeisai($(this));
        $(this).val(aspit.removeComma(aspit.numberFormat(aspit.calculateHasuByDigit(aspit.removeComma($(this).val()) - 0, 3, 0), 3)));
    });
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm .updateValue", function () {
        isModified_meisaiForm = true;
    });

    /*--------------------
     * スクロールイベント割り当て
     *
     * ※スマートフォンの場合のみ有効
     */
    if (aspit.isSmartphone()) {
        $(document).scroll(function () {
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
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 15));
    $("input[name=displayMethod]").val([aspit.loadCookie("displayMethod", 1)]);
    $("input[name=amountDisplay]").val([aspit.loadCookie("amountDisplay", 1)]);
    $("input[name=display_taxIncluded]").val([aspit.loadCookie("display_taxIncluded", 0)]);
    $("input[name=display_uchizeiIncluded]").val([aspit.loadCookie("display_uchizeiIncluded", 1)]);
    $("input[name=display_taxExcluded]").val([aspit.loadCookie("display_taxExcluded", 0)]);

    //表示制御
    asToggleSearchBlock(true);
    asChangeDenpyoNoMethod();
    asChangeHacchuNouhinNoMethod();
    asChangeDisplayMethod();
    //違算リスト表示を初期化
    resetIsanList();
    // 曜日の表示
    shiireDate.setWeekName();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandKickExeDownload").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    jQuery.when(dfd_gyotai(), dfd_chiku())
        .then(function () {
            return jQuery.when(dfd_tenpo().then(dfd_bumon, dfd_shiiresaki().then(dfd_deliveryPattern)));
        })
        .then(function () {
            // 自動検索フラグtrueの場合、初期画面表示時に自動で検索を実行する
            if (!vResetFlg && AUTO_SEARCH_FLAG === 1) {
                asOnClick_loadMeisai();
            } else {
                aspit.closeLoadingWait();
            }
        })
        .fail(function () {
            asShowMainMessage(CODE_DB_ERROR);
            aspit.closeLoadingWait();
        });
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if ($("#meisaiForm").length > 0) {
        if ($(meisaiForm.displayMethod).val() === "2") {
            // ソフメリ使用・明細単位表示の場合
            if (isModified_meisaiForm || afValidateExists_Kenpin()) {
                if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "未検品一覧"))) {
                    return false;
                }
            }
        } else if (aspit.isSmartphone()) {
            // スマートフォンの場合
            if (isModified_meisaiForm || afValidateExists_Kenpin()) {
                if (!confirm("検品指定されているデータがありますが、キャンセルしてよろしいですか？")) {
                    return false;
                }
            }
        } else {
            if (afValidateExists_Kenpin()) {
                if (!confirm("検品指定されているデータがありますが、キャンセルしてよろしいですか？")) {
                    return false;
                }
            }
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
    if (aspit.isSmartphone()) {
        $("#criteriaArea, #requestAdditionContainer").toggle(vFlg);
        $("#commandToggleCriteria").toggleClass("display-none", vFlg);
        if (vFlg) {
            aspit.scrollTop();
        }
    } else {
        //見出し行生成
        FixedMidashi.create();
        aspit.toggleSearchBlock(vFlg);
    }
}

/**
 * 日付のクリア処理。
 */
function asOnClick_dateClear() {
    $(searchForm.shiireDate_Y).val("");
    $(searchForm.shiireDate_M).val("");
    $(searchForm.shiireDate_D).val("");
    shiireDate.setWeekName();
}

/**
 * 伝票番号・指定方法の変更時処理。
 */
function asChangeDenpyoNoMethod() {
    var $denpyoNoRangeArea = $("#denpyoNoRangeArea");
    var $denpyoNoListArea = $("#denpyoNoListArea");
    var $oneDenpyoButton = $("#actionSearchOneDenpyo");

    switch ($(searchForm.denpyoNoMethod).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.denpyoNoFrom).prop("disabled", false);
            $(searchForm.denpyoNoTo).prop("disabled", true);
            $(searchForm.denpyoNoList).prop("disabled", true);
            $denpyoNoListArea.hide();
            $denpyoNoRangeArea.show();
            $oneDenpyoButton.show();
            break;
        case "2":
            //複数指定
            $(searchForm.denpyoNoFrom).prop("disabled", true);
            $(searchForm.denpyoNoTo).prop("disabled", true);
            $(searchForm.denpyoNoList).prop("disabled", false);
            $denpyoNoRangeArea.hide();
            $oneDenpyoButton.hide();
            $denpyoNoListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.denpyoNoFrom).prop("disabled", false);
            $(searchForm.denpyoNoTo).prop("disabled", false);
            $(searchForm.denpyoNoList).prop("disabled", true);
            $denpyoNoListArea.hide();
            $denpyoNoRangeArea.show();
            $oneDenpyoButton.hide();
            break;
    }
}

/**
 * 発注書兼納品書No.・指定方法の変更時処理。
 */
function asChangeHacchuNouhinNoMethod() {
    var $rangeArea = $("#hacchuNouhinNoRangeArea");
    var $listArea = $("#hacchuNouhinNoListArea");

    switch ($("[name='hacchuNouhinNoMethod']:checked").val()) {
        case "1":
            //値指定
            $listArea.hide();
            $rangeArea.show();
            break;
        case "2":
            //複数指定
            $rangeArea.hide();
            $listArea.show();
            break;
    }
}

/**
 * 金額表示選択の表示・非表示処理。
 */
function asChangeDisplayMethod() {
    var $amountDisplay = $("[name='amountDisplay']");
    var $displayKingakuRow = $("#displayKingakuRow");

    switch ($("[name='displayMethod']:checked").val()) {
        case "1":
            //発注書兼納品書No単位
            $amountDisplay.prop("disabled", true);
            $displayKingakuRow.find("input[type=checkbox]").prop("disabled", false);
            break;
        case "2":
            //明細単位
            $amountDisplay.prop("disabled", false);
            $displayKingakuRow.find("input[type=checkbox]").prop("disabled", true);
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
    //違算リスト表示を初期化
    resetIsanList();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadMeisai()) {
        return;
    }

    var displayMethod = $("input[name=displayMethod]:checked").val();
    if (displayMethod === "2") {
        // ソフメリ使用・明細単位表示の場合
        if (isModified_meisaiForm || afValidateExists_Kenpin()) {
            if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH, "未検品一覧"))) {
                return false;
            }
        }
    } else if (aspit.isSmartphone()) {
        // スマートフォンの場合
        if (isModified_meisaiForm || afValidateExists_Kenpin()) {
            if (!confirm("検品指定されているデータがありますが、キャンセルしてよろしいですか？")) {
                return false;
            }
        }
    } else {
        if (afValidateExists_Kenpin()) {
            if (!confirm("検品指定されているデータがありますが、キャンセルしてよろしいですか？")) {
                return false;
            }
        }
    }

    isModified_meisaiForm = false;
    hideKenpinCount = 0;

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("displayMethod", displayMethod);
    aspit.saveCookie("amountDisplay", $("input[name=amountDisplay]:checked").val());
    aspit.saveCookie("display_taxIncluded", $("input[name=display_taxIncluded]").prop("checked") ? 1 : 0);
    aspit.saveCookie("display_uchizeiIncluded", $("input[name=display_uchizeiIncluded]").prop("checked") ? 1 : 0);
    aspit.saveCookie("display_taxExcluded", $("input[name=display_taxExcluded]").prop("checked") ? 1 : 0);

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    var xArray;
    var xIdx;
    var xTempValue;

    // 年入力を全角→半角に
    var $shiireDate_Y = $("#shiireDate_Y");
    $shiireDate_Y.val(aspit.zenkakuToHankaku($shiireDate_Y.val()));

    //仕入年月日 日付の妥当性チェック
    if (!aspit.validateDateByPrefix("shiireDate", "仕入日", false, false, MIN_YEAR, MAX_YEAR)) {
        return false;
    }

    //伝票番号チェック(最大8桁)・大小比較チェック
    var denpyoNoMethod = $(searchForm.denpyoNoMethod).filter(":checked").val();
    var $denpyoNoFrom = $(searchForm.denpyoNoFrom);
    var $denpyoNoTo = $(searchForm.denpyoNoTo);
    var $denpyoNoList = $(searchForm.denpyoNoList);
    if ($denpyoNoFrom.length !== 0) {
        aspit.modifyZenkakuToHankaku($denpyoNoFrom);
    }
    if ($denpyoNoTo.length !== 0) {
        aspit.modifyZenkakuToHankaku($denpyoNoTo);
    }
    switch (denpyoNoMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($denpyoNoFrom, "伝票番号", 8)) {
                return false;
            }
            break;
        case "3":
            //前方一致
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
            var denpyoNoList = aspit.zenkakuToHankaku($denpyoNoList.val());
            xArray = denpyoNoList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $denpyoNoList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (xIdx = 0; xIdx < xArray.length; xIdx++) {
                xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "伝票番号"));
                        aspit.setFocus($denpyoNoList);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, "伝票番号", 1));
                        aspit.setFocus($denpyoNoList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 8)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "伝票番号", "半角8文字"));
                        aspit.setFocus($denpyoNoList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 500) {
                alert("500件まで指定可能です");
                aspit.setFocus($denpyoNoList);
                return false;
            }
            $denpyoNoList.val(xArray.join("\n"));
            break;
    }

    //発注書兼納品書No.
    var $hacchuNouhinNoMethod = $(searchForm.hacchuNouhinNoMethod);
    var hacchuNouhinNoMethod = $hacchuNouhinNoMethod.filter(":checked").val();
    var $hacchuNouhinNo = $(searchForm.hacchuNouhinNo);
    var $hacchuNouhinNoList = $(searchForm.hacchuNouhinNoList);
    if ($hacchuNouhinNoMethod.length) {
        switch (hacchuNouhinNoMethod) {
            case "1":
                //値指定
                aspit.modifyZenkakuToHankaku($hacchuNouhinNo);
                if (!aspit.validateNumericCode1($hacchuNouhinNo, "発注書兼納品書番号", 12)) {
                    return false;
                }
                break;
            case "2":
                //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
                var hacchuNouhinNoList = aspit.zenkakuToHankaku($hacchuNouhinNoList.val());
                xArray = hacchuNouhinNoList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
                xArray = _.filter(xArray, function (str) {
                    return (str !== "");
                });
                $hacchuNouhinNoList.val(xArray.join("\n"));
                //次に配列要素を順番に入力値検証
                for (xIdx = 0; xIdx < xArray.length; xIdx++) {
                    xTempValue = xArray[xIdx].trim();
                    if (xTempValue !== "") {
                        if (!aspit.isValidNumericCode(xTempValue)) {
                            alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "発注書兼納品書番号"));
                            aspit.setFocus($hacchuNouhinNoList);
                            return false;
                        }
                        if (xTempValue - 0 < 1) {
                            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, "発注書兼納品書番号", 1));
                            aspit.setFocus($hacchuNouhinNoList);
                            return false;
                        }
                        if (!aspit.isValidMaxLength(xTempValue, 12)) {
                            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "発注書兼納品書番号", "半角12文字"));
                            aspit.setFocus($hacchuNouhinNoList);
                            return false;
                        }
                    } else {
                        xArray.splice(xIdx, 1);
                    }
                }
                if (xArray.length > 500) {
                    alert("500件まで指定可能です");
                    aspit.setFocus($hacchuNouhinNoList);
                    return false;
                }
                $denpyoNoList.val(xArray.join("\n"));
                break;
        }
    }

    //備考
    var $remarks = $("#remarksText");
    if ($remarks.length) {
        if ($remarks.val() !== "") {
            //備考：最大長チェック
            if (!aspit.validateMaxLength($remarks, "備考", 100)) {
                return false;
            }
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
    var validateFlag = true;
    $("#detailTable_loadMeisai_softMerit input[type=checkbox]").each(function () {
        var isCheck = $(this).prop("checked");
        if (!isCheck) {
            return true;
        }

        var $obj;
        var key = $(this).parents("tr").find("input[name=key]").val();

        // 仕入数量
        $obj = $("#shiireQuantity_" + key);
        if ($obj.length && $obj.attr("type") !== "hidden") {
            if ($obj.val() === null || $obj.val() === "") {
                $obj.val("0");
            }
            if (!aspit.validateNumeric($obj, "仕入数量", 7, 3)) {
                validateFlag = false;
                return false;
            }
            if ($("#denpyoKubun_" + key).val() === "1" && $obj.val() - 0 < 0) {
                alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_MINUS, "仕入数量"));
                aspit.setFocus($obj);
                validateFlag = false;
                return false;
            }
        }
        // 発注数量
        $obj = $("#hacchuQuantity_" + key);
        if ($obj.length && $obj.attr("type") !== "hidden") {
            if ($obj.val() === null || $obj.val() === "") {
                $obj.val("0");
            }
            if (!aspit.validateNumeric($obj, "発注数量", 7, 3)) {
                validateFlag = false;
                return false;
            }
            if ($("#denpyoKubun_" + key).val() === "1" && $obj.val() - 0 < 0) {
                alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_MINUS, "発注数量"));
                aspit.setFocus($obj);
                validateFlag = false;
                return false;
            }
        }
        // 実施日
        $obj = $("#targetUseDate_" + key);
        if ($obj.length && $obj.attr("type") !== "hidden") {
            if (!aspit.validateDateByPrefix("targetUseDate_" + key, "実施日", false, true)) {
                validateFlag = false;
                return false;
            }
        }
        // 食種名
        $obj = $("#foodKindName_" + key);
        if ($obj.length && $obj.attr("type") !== "hidden") {
            if (!aspit.validateMaxLength($obj, "食種", 30)) {
                validateFlag = false;
                return false;
            }
        }
        // 料理名
        $obj = $("#menuName_" + key);
        if ($obj.length && $obj.attr("type") !== "hidden") {
            if (!aspit.validateMaxLength($obj, "料理名", 60)) {
                validateFlag = false;
                return false;
            }
        }
    });

    return validateFlag;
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
    $("#commandUpdateKenpin").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //スマートフォン用の明細追加可否フラグを立てる
    appendable_loadMeisai = true;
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
            $("#commandUpdateKenpin").removeClass("display-none");
            //全件から表示中チェックON分引く
            hideKenpinCount = hideKenpinCount - $(meisaiForm).find("input.check:checked").length;
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        case CODE_SEARCHED_RECORD_LIMIT_OVER:
            asShowMainMessage(getAspitMessage(CODE_SEARCHED_RECORD_LIMIT_OVER, MEISAI_MAX_COUNT));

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

/**
 * 仕入数量/発注数量変更時の計算処理
 *
 */
function as_calcKingaku_loadMeisai($obj) {
    var key = $obj.attr("id").replace("hacchuQuantity_", "").replace("shiireQuantity_", "");
    var isShiire = $obj.attr("id").indexOf("shiireQuantity_") !== -1;
    var $shiireQuantity = $("#shiireQuantity_" + key);
    // 入力チェック
    if (!aspit.isValidNumeric($obj.val())) {
        return false;
    }

    var shiireQuantity;
    if (!isShiire) {
        // 仕入数量の計算
        shiireQuantity = (aspit.removeComma($obj.val()) - 0) * (aspit.removeComma($("#irisu_" + key).val()) - 0);
        $shiireQuantity.val(shiireQuantity);
        $("#label_shiireQuantity_" + key).text(aspit.numberFormat(aspit.calculateHasuByDigit(shiireQuantity), 3));
    } else {
        shiireQuantity = aspit.removeComma($shiireQuantity.val()) - 0;
    }

    // ヘッダー行の特定
    var summaryKey;
    for (var i = key; i >= 0; i--) {
        if ($("#summaryTotalKingaku_" + i).length) {
            summaryKey = i;
            break;
        }
    }

    // 金額、店舗金額を計算
    var $denpyoTotalKingaku = $("#denpyoTotalKingaku");
    var $summaryTotalKingaku = $("#summaryTotalKingaku_" + summaryKey);
    var $summaryTotalTenpoKingaku = $("#summaryTotalTenpoKingaku_" + summaryKey);
    var $shiireKingaku = $("#shiireKingaku_" + key);
    var $tenpoShiireKingaku = $("#tenpoShiireKingaku_" + key);
    var tmp_denpyoTotalKingaku = (aspit.removeComma($denpyoTotalKingaku.text()) - 0) - (aspit.removeComma($shiireKingaku.text()) - 0);
    var tmp_summaryTotalKingaku = (aspit.removeComma($summaryTotalKingaku.text()) - 0) - (aspit.removeComma($shiireKingaku.text()) - 0);
    var tmp_summaryTotalTenpoKingaku = (aspit.removeComma($summaryTotalTenpoKingaku.text()) - 0) - (aspit.removeComma($tenpoShiireKingaku.text()) - 0);

    var sign = $("#denpyoKubun_" + key).val() !== 1 ? 1 : -1;
    var totalRoundingNumber = 0;
    switch ($("#totalRoundingNumber_" + key).val()) {
        case "1":
            totalRoundingNumber = 0;
            break;
        case "2":
            totalRoundingNumber = -1;
            break;
        case "3":
            totalRoundingNumber = -2;
            break;
    }
    var totalRoundingKubun = $("#totalRoundingKubun_" + key).val() - 0;
    var kingaku = shiireQuantity * (aspit.removeComma($("#shiireUnitKingaku_" + key).val()) - 0) * sign;
    kingaku = aspit.calculateHasuByDigit(kingaku, totalRoundingNumber, totalRoundingKubun);
    var tenpoKingaku = shiireQuantity * (aspit.removeComma($("#tenpoShiireUnitKingaku_" + key).val()) - 0) * sign;
    tenpoKingaku = aspit.calculateHasuByDigit(tenpoKingaku, totalRoundingNumber, totalRoundingKubun);

    $shiireKingaku.text(aspit.numberFormat(kingaku));
    $tenpoShiireKingaku.text(aspit.numberFormat(tenpoKingaku));
    $denpyoTotalKingaku.text(aspit.numberFormat(tmp_denpyoTotalKingaku + kingaku));
    $("#denpyoTotalKingaku_changed").val(tmp_denpyoTotalKingaku + kingaku);
    $summaryTotalKingaku.text(aspit.numberFormat(tmp_summaryTotalKingaku + kingaku));
    $summaryTotalTenpoKingaku.text(aspit.numberFormat(tmp_summaryTotalTenpoKingaku + tenpoKingaku));
}

//region スマートフォンの場合のみ有効な関数

//同時実行抑止のための、明細追加可否フラグ
var appendable_loadMeisai = false;

/**
 * loadMeisai用のスクロール時処理
 */
function asScroll_loadMeisai() {
    if (aspit.isSmartphone()) {
        var $window = $(window);
        if (appendable_loadMeisai && $(scrollForm).length) {
            if ($(document).height() - screen.height < $window.scrollTop()) {
                //画面下端への到達時
                var randomTimeout = Math.random() * 10 + 1;
                setTimeout(function () {
                    if (appendable_loadMeisai) {
                        appendable_loadMeisai = false;
                        //明細データの追加処理呼び出し
                        as_loadMeisai_forAppend(aspit.getFormData(scrollForm, null, "next"));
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

//region 「１伝票を表示する」用の関数

/**
 * actionSearchOneDenpyoのボタン押下時処理
 *
 */
function asOnClick_searchOneDenpyo() {
    //入力検索条件を検証する
    if (!afValidate_searchOneDenpyo()) {
        return;
    }
    //　検索処理
    as_searchOneDenpyo($("#denpyoNoFrom").val());
}

/**
 * actionSearchOneDenpyoのボタン押下時のバリデーション処理
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_searchOneDenpyo() {
    //伝票番号
    // 必須チェック
    var $denpyoNoFrom = $(searchForm.denpyoNoFrom);
    aspit.modifyZenkakuToHankaku($denpyoNoFrom);
    if (!aspit.validateNotEmpty($denpyoNoFrom, "伝票番号")) {
        return false;
    }
    // 数値チェック
    if (!aspit.validateNumericCode1($denpyoNoFrom, "伝票番号", 8)) {
        return false;
    } // チェックOK

    return true;
}

/**
 * 一伝票の取得
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function as_searchOneDenpyo(denpyoNo) {
    //一番上にスクロールさせる
    aspit.scrollTop();
    //処理待ち画像表示
    aspit.openLoadingWait();
    // 伝票存在チェック
    var xMergeData = [
        {"name": "denpyoNo", "value": denpyoNo}
    ];
    var xData = aspit.getFormData(null, xMergeData, null);

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "dfd_getKigyoData"
        , url: URL_GET_DENPYO_EXISTS //tsf030/getDenpyoExists
        , data: xData
        , success: function (json) {
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    // 伝票データありの場合
                    as_gotoTsf050(denpyoNo);
                    break;
                case CODE_NO_RECORD:
                    // 伝票データなしの場合
                    alert("対象伝票がありません。再度検索してください。");
                    aspit.setFocus($("#denpyoNoFrom"));
                    break;
                default:
                    //エラー
                    asShowMainMessage(json.resultMessage);
                    break;
            }
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            // 共通後処理
            aspit.closeLoadingWait();
        }
    });

}

/**
 * 伝票表示画面への遷移
 * tsf050 へ遷移
 *
 * @param denpyoNo 伝票番号
 */
function as_gotoTsf050(denpyoNo) {
    //パラメーターのセット
    $(gotoTsf050Form.denpyoNo).val(denpyoNo);
    // 表示されているポップアップがあれば閉じる
    if (windowTsf050 && !windowTsf050.closed) {
        windowTsf050.close();
    }
    windowTsf050 = aspit.openWindow(URL_BLANK, "popupTsf050", 1000, 680);
    gotoTsf050Form.submit();

}

//endregion

//region updateCheckAll用の関数（全選択・全選択解除）

/**
 * 全選択・全選択解除処理
 *
 * @param {boolean} checked true:全選択押下時、false:全選択解除押下時
 */
function as_updateCheckAll(checked) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    //チェックボックスのON／OFF
    $(meisaiForm).find("input.check").prop("checked", checked);

    var xMergeData = [
        {"name": "checked", "value": checked ? "1" : "0"}
        ,
        {"name": "createDateTime", "value": $("input[name=createDateTime]").val()}
        ,
        {"name": "displayMethod", "value": $(meisaiForm.displayMethod).val()}
    ];

    var vData = aspit.getFormData(null, xMergeData, null);
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "update_check_all"
        , url: URL_UPDATE_CHECK_ALL
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {number} kenpinCount
             */
            if (json.resultMessage !== "") {
                //サーバーエラー
                //明細Div・メッセージを非表示
                $("#resultContainer").empty().hide();
                asShowMainMessage(json.resultMessage);
                //検索条件入力部非表示化
                asToggleSearchBlock(false);
            } else {
                //全件から表示中チェックON分引く
                hideKenpinCount = checked ? json.kenpinCount - $(meisaiForm).find("input.check:checked").length : 0;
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

//endregion

//region updateKenpin用の関数（検品処理）

/**
 * updateKenpinボタン押下時処理。
 */
function asOnClick_updateKenpin() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    // チェック確認
    if (!afValidateExists_Kenpin()) {
        alert("1件以上検品指定をチェックしてください");
        return;
    }
    //入力明細データを検証する
    if (!afValidateMeisai_loadMeisai()) {
        return;
    }

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;
    hideKenpinCount = 0;

    //検品実行
    as_updateKenpin(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateKenpin(vData) {
    //違算リスト表示を初期化
    resetIsanList();
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateKenpin").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateKenpin"
        , url: URL_UPDATE_KENPIN
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {array} isanDenpyoList
             */
            if (json.resultCode === CODE_SUCCESSFUL) {
                var xMergeData;
                if (json.isanDenpyoList.length > 0) {
                    // 違算が存在する場合
                    var xArray = [];
                    for (var key in json.isanDenpyoList) {
                        var item = json.isanDenpyoList[key];
                        var $isanResultTable = $("#isanResultTable");
                        var $row = $isanResultTable.find("tr:first").clone();
                        $row.find(".hacchuNouhinNo").text(item["hacchuNouhinNo"]);
                        $row.find(".denpyoNo").text(item["denpyoNo"]);
                        $isanResultTable.append($row.removeClass("display-none"));
                        xArray.push(item["denpyoNo"]);
                    }
                    xMergeData = [
                        {"name": "isanDenpyoNoCSV", "value": xArray.join(",")}
                    ];

                    $("#isanResultContainer").removeClass("display-none");
                }

                $(meisaiForm.createDateTime).val("");
                as_loadMeisai(aspit.getFormData(meisaiForm, xMergeData, null));
            } else {
                //明細Div・メッセージを非表示
                $("#resultContainer").empty().hide();
                asShowMainMessage(json.resultMessage);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
        }
    });
}

/**
 * 検品チェックが存在するかを確認
 *
 * @return boolean true 存在する
 */
function afValidateExists_Kenpin() {
    if (!$("#meisaiForm").length) {
        return false;
    }
    var xShowExist = $(meisaiForm).find("input.check:checked").length > 0;
    var xHideExist = !!$(meisaiForm.existCheck).val();
    return xShowExist || xHideExist || hideKenpinCount > 0;
}

//endregion

//region 違算リスト表示の制御関数

/**
 * 違算リスト表示の初期化
 */
function resetIsanList() {
    $("#isanResultContainer").addClass("display-none");
    var $isanResultTable = $("#isanResultTable");
    var $row = $isanResultTable.find("tr:first").clone();
    $isanResultTable.find("tr").remove();
    $isanResultTable.append($row);
}

//endregion

//region kickExeDownload用の関数（データ出力処理）

/**
 * ダウンロード用Exe起動処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_kickExeDownload(vData) {
    //一番上にスクロールさせる
    aspit.scrollTop();
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_kickExeDownload"
        , url: URL_KICK_EXE_DOWNLOAD
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                if (!aspit.isSmartphone()) {
                    var $statusMessage = $("#statusMessage");
                    $statusMessage.removeClass("text-alert");
                    $statusMessage.addClass("text-normal");
                    $statusMessage.html("～現在データ出力中～　処理終了までしばらくお待ち下さい"); // メッセージ初期化
                    aspit.closeLoadingWait();
                    aspit.openLayerById("layerDownloadContainer", 2);
                }
                // 待ち合わせ（初回は10秒）
                setTimeout(function () {
                    as_waitDownload(json);
                }, 10000);
            } else {
                asShowMainMessage(json.resultMessage);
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

/**
 * waitDownloadの処理。
 *
 * @param {Object} jsonOfWaiting
 * @typedef {Object} jsonOfPdf
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} batchId
 * @property {string} fileName
 */
function as_waitDownload(jsonOfWaiting) {
    //待ち合わせ
    var xMergeData = [
        {"name": "shoriId", "value": jsonOfWaiting.shoriId}
        ,
        {"name": "batchId", "value": jsonOfWaiting.batchId}
    ];

    var xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitDownload"
        , url: URL_WAIT_DOWNLOAD
        , data: xData
        , success: function (json) { // 正常系処理
            // ステータスによるメッセージを取得
            var vMessage = "";
            var colorClass = "";
            switch (json.status) {
                case "0":
                    vMessage = "～現在データ出力中～　処理終了までしばらくお待ち下さい";
                    colorClass = "text-normal";
                    break;
                case "100":
                    vMessage = "データ出力が完了しました。";
                    colorClass = "text-alert";
                    break;
                case "800":
                    vMessage = "FTP送信に失敗しました。\n再送信を自動で行いますので、しばらくお待ち下さい。";
                    colorClass = "text-alert";
                    break;
                case "998":
                    vMessage = "対象データは存在しませんでした";
                    colorClass = "text-normal";
                    break;
                case "999":
                    vMessage = getAspitMessage(CODE_DB_ERROR);
                    colorClass = "text-alert";
                    break;
                case CODE_SQL_TIMEOUT:
                    vMessage = getAspitMessage(CODE_SQL_TIMEOUT);
                    colorClass = "text-alert";
                    break;
                case CODE_DB_ERROR:
                    vMessage = getAspitMessage(CODE_DB_ERROR);
                    colorClass = "text-alert";
                    break;
            }

            if (!aspit.isSmartphone()) {
                var $statusMessage = $("#statusMessage");
                $statusMessage.removeClass("text-normal, text-alert");
                $statusMessage.addClass(colorClass);
                $statusMessage.html(aspit.lfToBr(vMessage));
            } else {
                alert(vMessage);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }

            if (json.status < 100) {
                setTimeout(function () {
                    //毎秒更新チェック
                    as_waitDownload(jsonOfWaiting);
                }, 5000);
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
