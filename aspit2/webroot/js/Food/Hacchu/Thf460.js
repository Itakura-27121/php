/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global hacchuNecessaryForm: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global BASE_DATE: false */
/*global URL_LOAD_VIEW02: false */
/*global URL_LOAD_VIEW03: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_GET_DB_TIME: false */
/*global URL_UPDATE: false */
/*global URL_UPDATE_TANAOROSHI_AMOUNT: false */
/*global DIFF_DATE_OF_TANAOROSHI: false */
/*global TENPO_CODE: false */
/*global HACCHU_BUNRUI_CONTENT_NO_SELECT: false */
/*global HACCHU_BUNRUI_CONTENT_REGISTERED: false */
/*global HACCHU_BUNRUI_CONTENT_UNREGISTERED: false */
/*global HACCHU_BUNRUI_CONTENT_PER_SHIIRESAKI: false */
/*global HACCHU_BUNRUI_CONTENT_PER_BUMON: false */
/*global EXIST_BUMON: false */
/*global AUTO_SEARCH_FLG: false */
/*global KEEP_DISPLAY_CRITERIA_HACCHU_BUNRUI: false */
/*global KEEP_DISPLAY_CRITERIA_SHIIRESAKI: false */
/*global KEEP_DISPLAY_CRITERIA_DELIVERY_PATTERN: false */
/*global KEEP_DISPLAY_CRITERIA_DAIBUNRUI: false */
/*global KEEP_DISPLAY_CRITERIA_CHUBUNRUI: false */
/*global KEEP_DISPLAY_CRITERIA_SHOKUZAI_CODE: false */
/*global KEEP_DISPLAY_CRITERIA_SHOKUZAI_NAME: false */
/*global DEFAULT_SAVED_BUMON: false */
/*global DEFAULT_SAVED_HACCHU_BUNRUI: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} bumonCode
 * @property {Object} shokuzaiCodeFrom
 * @property {Object} shokuzaiCodeTo
 * @property {Object} shokuzaiCodeList
 * @property {Object} shokuzaiCodeMethod
 * @property {Object} shokuzaiName
 * @property {Object} pageLimit
 * @property {Object} inputWay
 * @property {Object} tanaoroshiNotInputCheck
 *
 * @typedef {Object} meisaiForm
 * @property {Object} tanaoroshiDate
 * @property {Object} hacchuDate
 *
 * @typedef {Object} hacchuNecessaryForm
 */

/**
 * 「売上予測発注」画面用JavaScriptファイル
 *
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 * @version Rev 18.4.23  No.18_011  棚卸数の原価への反映と食材管理マスタの改修(s-833) 同一発注日・複数納品日に対応 by 吉村
 * @version Rev 22.5.17  V2A9-291 売上予測発注のスマホ・タブレット対応（s-1132） by 横尾
 */

//DateObj
var dateHacchuDate;
//編集フラグ
var isModified_meisaiForm;
var isModified_hacchuNecessaryForm;
//セレクトボックス用のDeferredインタフェース
var dfd_bumon;
var dfd_shiiresaki;
var dfd_deliveryPattern;
var dfd_hacchuBunrui;
var dfd_daibunrui;
var dfd_chubunrui;

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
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
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                var resetMessage = getAspitMessage(CODE_CONFIRM_RESET);
                if ($("#detailArea").length) {
                    resetMessage += "\n※明細が表示されている場合、表示がクリアされます。";
                }
                if (confirm(resetMessage)) {
                    asInitialize(true);
                }
                if (aspit.isSmartphone()) {
                    $("#commandUpdate").addClass("display-none");
                }
                break;
            case "actionDisplayAllCriteria":
                //全項目表示処理を行う
                asDisplayAllCriteria();
                break;
            case "img_hacchuDate_calender":
                //発注日（抽出条件コンテンツ・カレンダー） '%>
                dateHacchuDate.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClickSearchExecute(0);
                break;
            case "commandSearchExecute_Registered":
                //発注入力済検索
                asOnClickSearchExecute(1);
                break;
            case "meisai_first":
            case "meisaiUnder_first":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "first");
                break;
            case "meisai_prev":
            case "meisaiUnder_prev":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "prev");
                break;
            case "meisai_next":
            case "meisaiUnder_next":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "next");
                break;
            case "meisai_last":
            case "meisaiUnder_last":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "last");
                break;
            case "actionReflectionHacchuAmountOnlyThisPage":
            case "actionReflectionHacchuAmountOnlyThisPageUnder":
                //このページのみ発注数に反映ボタン（明細部）
                asReflectionHacchuAmountOnlyThisPage();
                break;
            case "actionHacchuNecessaryUpdate":
                //反映ボタン(view03:発注必要数レイヤ)
                asOnClickHacchuNecessaryUpdate();
                break;
            case "commandUpdate":
                //更新（コマンドリスト）
                asOnClickUpdateData();
                break;
            case "commandToggleCriteria":
                //条件表示（コマンドリスト・※スマートフォン画面）
                asToggleSearchBlock(true);
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                if (aspit.isSmartphone()) {
                    asToggleSearchBlock(false);
                } else {
                    aspit.toggleSearchBlock();
                }
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    //Ajaxにてサーバー時刻を取得しセットする
    (function () {
        aspit.ajaxJSON({
            name: "asGetDBServerTimeAjax",
            url: URL_GET_DB_TIME,
            data: aspit.getFormData(null, null, null),
            success: function (json) {
                var xMoment = moment(json["databaseTime"]);
                // 現在時刻カウント処理(1秒ごと)
                setInterval(function () {
                    xMoment.add(1, "seconds");
                    $("#nowDateDisplayArea").text(xMoment.format("HH:mm"));
                }, 1000);
            },
            error: function () {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            }
        });
    })();

    //ウィンドウスクロールイベントの処理・明細部ヘッダ固定のように見える処理
    $(window).scroll(function () {
        var $detailTable = $("#detailTable");
        if ($detailTable.length) {
            var detailTableTop = $detailTable.offset().top - 90;
            var offsetWidth = jQuery(window).scrollLeft();
            if (jQuery(window).scrollTop() > detailTableTop) {
                $("#detailHeaderContainer").css({"left": -offsetWidth}).show();
            } else {
                $("#detailHeaderContainer").hide();
            }
        }
    });

    /*--------------------
     * DateObj取得
     */
    dateHacchuDate = aspit.getDateObj("hacchuDate", "発注日");
    dateHacchuDate.minYear = MIN_YEAR;
    dateHacchuDate.maxYear = MAX_YEAR;
    dateHacchuDate.layerLevel = 1;
    dateHacchuDate.choiceCallback = asChangeHacchuDate;

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     * ・部門
     * ・発注分類
     * ・仕入先（配送部門を含む）
     * ・配送パターン
     * ・食材大分類
     * ・食材中分類
     */
    var $bumon = $("#bumonCode");
    var $hacchuBunrui = $("#hacchuBunrui");
    var $shiiresaki = $("#shiiresakiAndDeliveryBumon");
    //var $deliveryPattern = $("#deliveryPatternCode");
    var $daibunrui = $("#daiBunruiCode");
    var $chuBunrui = $("#chuBunruiCode");
    //・部門
    if ($bumon.length) {
        var bumonCriteriaFactory = function () {
            return {"tenpoCode": TENPO_CODE};
        };
        dfd_bumon = aspit.createSelectboxDeferred("bumon", "#bumonCode", "code", "name", bumonCriteriaFactory, DEFAULT_SAVED_BUMON, false, [{
            value: "0", text: "部門を選択してください"
        }]);
    } else {
        dfd_bumon = function () {
            var dfd = $.Deferred();
            dfd.resolve();
            return dfd.promise();
        };
    }
    //・発注分類
    var hacchuBunruiCriteriaFactory = function () {
        var beforeValue = $hacchuBunrui.val();
        var shiiresakiValue = $shiiresaki.val() + "";
        var deliveryType = shiiresakiValue.substr(0, 1);
        return {
            "outputType": "0",
            "contentNoSelect": HACCHU_BUNRUI_CONTENT_NO_SELECT,
            "contentRegistered": HACCHU_BUNRUI_CONTENT_REGISTERED,
            "contentUnregistered": HACCHU_BUNRUI_CONTENT_UNREGISTERED,
            "contentPerShiiresaki": HACCHU_BUNRUI_CONTENT_PER_SHIIRESAKI,
            "contentPerBumon": HACCHU_BUNRUI_CONTENT_PER_BUMON,
            "defaultValue": "",
            "beforeValue": beforeValue,
            "defaultSavedValue": DEFAULT_SAVED_HACCHU_BUNRUI,
            "tenpoCode": TENPO_CODE,
            "bumonCode": $bumon.val(),
            "shiiresakiCode": (deliveryType === "1") ? shiiresakiValue.slice(-8) - 0 : 0,
            "deliveryType": deliveryType

        };
    };
    dfd_hacchuBunrui = aspit.createSelectboxDeferred("hacchuBunrui", "#hacchuBunrui", "value", "name", hacchuBunruiCriteriaFactory);
    //・仕入先（配送部門を含む）
    var shiiresakiCriteriaFactory = function () {
        return {
            "tenpoCode": TENPO_CODE, "deliveryType": 9, "createDateTimeOfThf100": ""
        };
    };
    dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresakiAndDeliveryBumon", "#shiiresakiAndDeliveryBumon", "value", "name", shiiresakiCriteriaFactory, "0", false, [{
        value: "0", text: "全ての仕入先"
    }]);
    //・配送パターン
    var deliveryPatternCriteriaFactory = function () {
        var shiiresakiValue = $shiiresaki.val();
        var deliveryType = shiiresakiValue.substr(0, 1);
        var shiiresakiCode, deliveryBumonCode, fixOnly;
        switch (deliveryType) {
            case "1":
                shiiresakiCode = shiiresakiValue.slice(-8) - 0;
                deliveryBumonCode = 0;
                fixOnly = false;
                break;
            case "2":
                shiiresakiCode = 0;
                deliveryBumonCode = shiiresakiValue.slice(-4) - 0;
                fixOnly = false;
                break;
            default:
                shiiresakiCode = 0;
                deliveryBumonCode = 0;
                fixOnly = true;
                break;
        }
        return {
            "tenpoCode": TENPO_CODE,
            "deliveryType": deliveryType,
            "shiiresakiCode": shiiresakiCode,
            "deliveryBumonCode": deliveryBumonCode,
            "createDateTimeOfThf100": "",
            "fixOnly": fixOnly
        };
    };
    dfd_deliveryPattern = aspit.createSelectboxDeferred("deliveryPattern", "#deliveryPatternCode", "code", "name", deliveryPatternCriteriaFactory, "0", false, [{
        value: "", text: "全ての配送パターン"
    }]);
    //・食材大分類
    var daibunruiCriteriaFactory = function () {
        return {};
    };
    dfd_daibunrui = aspit.createSelectboxDeferred("daibunrui", "#daiBunruiCode", "code", "name", daibunruiCriteriaFactory, "0", false, [{
        value: "0", text: "全ての大分類"
    }]);
    //・食材中分類
    if ($chuBunrui.length) {
        var chubunruiCriteriaFactory = function () {
            var daibunruiCode = $daibunrui.val();
            return {"daibunruiCode": daibunruiCode, "fixOnly": (daibunruiCode === "0")};
        };
        dfd_chubunrui = aspit.createSelectboxDeferred("chubunrui", "#chuBunruiCode", "code", "name", chubunruiCriteriaFactory, "0", false, [{
            value: "0", text: "全ての中分類"
        }]);
    } else {
        dfd_chubunrui = function () {
            var dfd = $.Deferred();
            dfd.resolve();
            return dfd.promise();
        };
    }

    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.apiSearch["shiiresakiAndDeliveryBumon"] = new AspitSearchShiiresakiAndDeliveryBumon();
    //仕入先（配送部門を含む）検索レイヤ表示
    $(document).on("click", "#idShiiresakiSearch", function () {
        aspit.openSearchLayer(1, "shiiresakiAndDeliveryBumon", "#shiiresakiAndDeliveryBumon", "value", "name", shiiresakiCriteriaFactory);
    });

    /*--------------------
     * セレクトボックス・変更イベント
     * ・部門 → 入力有無チェック → 発注分類（※[発注分類表示制御使用ﾌﾗｸﾞ_部門]が1の時）
     * ・仕入先（配送部門を含む） → 配送パターン
     * ・仕入先（配送部門を含む） → 発注分類（※[発注分類表示制御使用ﾌﾗｸﾞ_仕入先]が1の時）
     * ・食材大分類 → 食材中分類
     */
    //検索フォーム：部門セレクトの変更イベント
    if ($bumon.length) {
        $(document).on("change", "#bumonCode", function () {
            if (isModified_meisaiForm) {
                var xPrevValue = this.prevValue;
                if (!confirm("入力途中のデータが存在する場合、「更新」を押下してから部門を変更してください。\n" + "このまま部門を切り替えると入力中のデータがクリアされます。\n" + "部門を変更しますか？")) {
                    this.value = xPrevValue;
                    return;
                }
            }
            this.prevValue = this.value;
            //明細Div・更新コマンドボタンを非表示
            $("#resultContainer").empty().hide();
            $("#commandUpdate").addClass("display-none");
            isModified_meisaiForm = false;

            if (HACCHU_BUNRUI_CONTENT_PER_BUMON) {
                dfd_hacchuBunrui()
                    .fail(function () {
                        asShowCriticalErrorMessage(CODE_DB_ERROR);
                    });
            }
        });
    }

    //検索フォーム：仕入先セレクトの変更イベント
    $(document).on("change", "#shiiresakiAndDeliveryBumon", function () {
        if (HACCHU_BUNRUI_CONTENT_PER_SHIIRESAKI) {
            jQuery.when(dfd_deliveryPattern(), dfd_hacchuBunrui())
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                });
        } else {
            dfd_deliveryPattern()
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                });
        }
    });

    //検索フォーム：大分類セレクトの変更イベント
    if ($chuBunrui.length) {
        $(document).on("change", "#daiBunruiCode", function () {
            dfd_chubunrui()
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                });
        });
    }


    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=shokuzaiCodeMethod]", asChangeShokuzaiCodeMethod);
    //検索フォーム：発注想定日
    $(document).on("change", "#hacchuDate_Y, #hacchuDate_M, #hacchuDate_D", asChangeHacchuDate);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント(明細上部)
    $(document).on("change", "#meisai_page, #meisai_limit", function () {
        /* 明細上部から明細下部へセレクトボックスの値を同期 */
        $("#meisaiUnder_page").val($("#meisai_page").val());
        $("#meisaiUnder_limit").val($("#meisai_limit").val());
        /* 遷移開始 */
        asStartMeisaiPagination(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>の変更イベント(明細下部)
    $(document).on("change", "#meisaiUnder_page, #meisaiUnder_limit", function () {
        /* 明細下部から明細上部へセレクトボックスの値を同期 */
        $("#meisai_page").val($("#meisaiUnder_page").val());
        $("#meisai_limit").val($("#meisaiUnder_limit").val());
        /* 遷移開始 */
        asStartMeisaiPagination(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#meisai_page, #meisai_limit , #meisaiUnder_page, #meisaiUnder_limit", function () {
        this.prevValue = this.value;
    });
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input, #meisaiForm select", function () {
        isModified_meisaiForm = true;
    });

    //明細テキスト要素のキーボード処理
    $(document).on("keydown", ".tanaoroshi-amount", function (keyboardEvent) {
        if (keyboardEvent.key === "Enter") {
            asSetFocusNextTextMeisai(this, "tanaoroshiAmount");
            return false;
        }
    });
    $(document).on("keydown", ".hacchu-amount", function (keyboardEvent) {
        if (keyboardEvent.key === "Enter") {
            asSetFocusNextTextMeisai(this, "hacchuAmount");
            return false;
        }
    });

    //明細部フォーム：棚卸数変更時処理
    $(document).on("change", ".tanaoroshi-amount", function () {
        // *マークの表示制御
        asSetAmountModifyMark(this);
        //棚卸テキストchange時 入力チェック処理（棚卸数テキスト・発注数ラベル）
        if (!afValidateTanaoroshiTextChange_Tanaoroshi(this)) {
            $(this).parent().addClass("cell-error-red-marker");
            return;
        }
        $(this).parent().removeClass("cell-error-red-marker");

        // 棚卸数入力後の自動計算処理
        asCalculateTanaoroshiTextChange(this);
    });

    //明細部フォーム：発注数変更時処理
    $(document).on("change", ".hacchu-amount", function () {
        // [発注数] *マークの表示制御
        asSetAmountModifyMark(this);
        // 発注数テキストChange時 自動計算処理
        asCalculateHacchuAmountTextChange(this);
        // 発注金額(合計)表示ラベル制御
        asCalculateHacchuTotalKingaku();
    });

    //明細部フォーム：確認ボタン押下時処理
    $(document).on("click", ".open-layer-hacchu-required-amount", function () {
        // 確認ボタン押下時処理
        asOnClickOpenLayerHacchuRequiredAmount(this);
    });

    /*--------------------
     * loadView03(発注必要数レイヤ)イベント割り当て
     */

    //発注必要数レイヤ内フォーム：棚卸数変更時処理
    $(document).on("change", ".tanaoroshi-amount-view03", function () {
        //検索時棚卸数 <> 空白　かつ　棚卸数テキスト入力値 = 空白 の場合、棚卸数テキストに0をセット
        if ($("#tanaoroshiAmountWhenSearchView03").val() !== "" && $(this).val() === "") {
            $(this).val("0");
        }
        // 棚卸数入力後の自動計算処理
        asCalculateTanaoroshiTextChange_View03();
        //レイヤ内変更フラグの設定
        asSetHacchuNecessaryLayerModifyFlg(this);
    });

    //発注必要数レイヤ内フォーム：発注数変更時処理
    $(document).on("change", ".hacchu-amount-view03", function () {
        //レイヤ内変更フラグの設定
        asSetHacchuNecessaryLayerModifyFlg(this);
    });

    //発注必要数レイヤ内フォーム：Enter遷移
    $(document).on("keydown", "#tanaoroshiAmountView03", function (keyboardEvent) {
        if (keyboardEvent.key === "Enter") {
            $("#view03HacchuAmount").focus();
        }
    });


    /*--------------------
     * 三角アイコン押下による伝票情報表示切替イベント割り当て
     */
    var xGetToggleTarget = function (vObj) {
        var xKey = $(vObj).data("key");
        return $("#criteriaTable_" + xKey).find("tbody tr.detail-item-row");
    };
    aspit.addArrowButtonClickEvent(xGetToggleTarget);

    return true;

}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書き★
 *
 * @param vResetFlg リセット時のみtrue
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //明細が表示されている場合は明細をクリアし、検索条件を初期化
        if ($("#detailArea").length) {
            asDisplayAllCriteria();
            $("#resultContainer").empty().hide();
            isModified_meisaiForm = false;
        }
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    $(searchForm.inputWay).val([aspit.loadCookie("inputWay", 0)]);
    $(searchForm.tanaoroshiNotInputCheck).prop("checked", aspit.loadCookie("tanaoroshiNotInputCheck", false));
    //表示制御
    asToggleSearchBlock(true);

    asChangeShokuzaiCodeMethod();
    dateHacchuDate.setWeekName();

    asChangeHacchuDate();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandSearchExecute_Registered").removeClass("display-none");
    }
    //セレクトボックス全部クリア
    $("#bumonCode , #hacchuBunrui , #shiiresakiAndDeliveryBumon , #deliveryPatternCode , #daiBunruiCode , #chuBunruiCode").empty();

    /*--------------------
     * セレクトボックス初期化処理
     * ・部門
     * ・発注分類
     * ・仕入先（配送部門を含む）
     * ・配送パターン
     * ・食材大分類
     * ・食材中分類
     * （条件要素）
     * ・[発注分類表示制御使用ﾌﾗｸﾞ_部門]
     * ・[発注分類表示制御使用ﾌﾗｸﾞ_仕入先]
     */
    var promiseShiiresaki;
    if (HACCHU_BUNRUI_CONTENT_PER_BUMON) {
        if (HACCHU_BUNRUI_CONTENT_PER_SHIIRESAKI) {
            /*--------------------
             * パターン１
             * ・部門 → 発注分類
             * ・仕入先 → 発注分類
             * ・仕入先 → 配送パターン
             * ・食材大分類 → 食材中分類
             */
            promiseShiiresaki = dfd_shiiresaki();
            jQuery.when(jQuery.when(dfd_bumon(), promiseShiiresaki).then(dfd_hacchuBunrui), promiseShiiresaki.then(dfd_deliveryPattern), dfd_daibunrui().then(dfd_chubunrui))
                .then(function () {
                    if (!vResetFlg && AUTO_SEARCH_FLG) {
                        asSearchMeisai(aspit.getFormData(searchForm, null, null), true);
                    } else {
                        aspit.closeLoadingWait();
                    }
                })
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                });
        } else {
            /*--------------------
             * パターン２
             * ・部門 → 発注分類
             * ・仕入先 → 配送パターン
             * ・食材大分類 → 食材中分類
             */
            jQuery.when(dfd_bumon().then(dfd_hacchuBunrui), dfd_shiiresaki().then(dfd_deliveryPattern), dfd_daibunrui().then(dfd_chubunrui))
                .then(function () {
                    if (!vResetFlg && AUTO_SEARCH_FLG) {
                        asSearchMeisai(aspit.getFormData(searchForm, null, null), true);
                    } else {
                        aspit.closeLoadingWait();
                    }
                })
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                });
        }
    } else {
        if (HACCHU_BUNRUI_CONTENT_PER_SHIIRESAKI) {
            /*--------------------
             * パターン３
             * ・仕入先 → 発注分類
             * ・仕入先 → 配送パターン
             * ・食材大分類 → 食材中分類
             */
            var dfd_HacchuBunruiAndDeliveryPattern = function () {
                return jQuery.when(dfd_hacchuBunrui(), dfd_deliveryPattern());
            };
            jQuery.when(dfd_bumon(), dfd_shiiresaki().then(dfd_HacchuBunruiAndDeliveryPattern), dfd_daibunrui().then(dfd_chubunrui))
                .then(function () {
                    if (!vResetFlg && AUTO_SEARCH_FLG) {
                        asSearchMeisai(aspit.getFormData(searchForm, null, null), true);
                    } else {
                        aspit.closeLoadingWait();
                    }
                })
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                });
        } else {
            /*--------------------
             * パターン４
             * ・仕入先 → 配送パターン
             * ・食材大分類 → 食材中分類
             */
            jQuery.when(dfd_bumon(), dfd_hacchuBunrui(), dfd_shiiresaki().then(dfd_deliveryPattern), dfd_daibunrui().then(dfd_chubunrui))
                .then(function () {
                    if (!vResetFlg && AUTO_SEARCH_FLG) {
                        asSearchMeisai(aspit.getFormData(searchForm, null, null), true);
                    } else {
                        aspit.closeLoadingWait();
                    }
                })
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                });
        }
    }
}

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
        aspit.toggleSearchBlock(vFlg);
    }

}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "売上予測発注"))) {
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
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    if (isModified_hacchuNecessaryForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
    }
    return true;
}

//----- 以下、画面固有関数

/**
 * 致命的エラーの表示処理。
 *
 * @param vCode エラーコード。
 */
function asShowCriticalErrorMessage(vCode) {
    //各種ボタンを無効化してメッセージを表示する
    $("#commandSearchExecute_Registered, #commandInsertNewData, #actionToggleCriteria, #criteriaArea, #requestAdditionContainer").addClass("display-none");
    asShowMainMessage(getAspitMessage(vCode));
    aspit.closeLoadingWait();
}

/**
 * 検索条件「発注日」変更時処理
 *
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asChangeHacchuDate() {
    //発注日の曜日セット処理
    dateHacchuDate.setWeekName();

    //棚卸日ラベルセット処理
    //   -->現在の発注想定日セレクトから日付を取得
    var xMoment = moment(aspit.getDateByPrefix("hacchuDate"), "YYYY/MM/DD");
    //   -->発注想定日 - 棚卸差異日数
    xMoment.subtract(DIFF_DATE_OF_TANAOROSHI, "days");

    var xTanaoroshiDateString = (xMoment.isValid() ? xMoment.format("YYYY/MM/DD") : "");

    //棚卸日ラベルとhidden値にそれぞれセット
    $(".tanaoroshi-date-main").text(xTanaoroshiDateString);
    $("#tanaoroshiDate").val(xTanaoroshiDateString);
}

/**
 * 検索実行ボタン押下時処理。
 *
 * @param vIsRegistered 1:発注入力済み検索、0:通常
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asOnClickSearchExecute(vIsRegistered) {
    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);

    //入力検索条件を検証する
    if (!afValidateSearchForm()) {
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
    aspit.saveCookie("inputWay", $(searchForm.inputWay).filter(":checked").val());
    aspit.saveCookie("tanaoroshiNotInputCheck", $(searchForm.tanaoroshiNotInputCheck).filter(":checked").val());

    //検索実行
    asSearchMeisai(aspit.getFormData(searchForm, [{"name": "isRegistered", "value": vIsRegistered}], null), true);
}

/**
 * 「発注合計金額」の金額合計計算＋表示処理
 *
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asCalculateHacchuTotalKingaku() {
    // 発注金額表示ラベル制御
    var xMainDisplayKingakuSum = $("#totalHacchuKingakuHidPage").val() - 0;

    $("#detailArea").find(".hacchuKingaku").each(function () {
        xMainDisplayKingakuSum += $(this).val() - 0;
    });

    $("#hacchuTotalKingakuText").text(aspit.numberFormat(xMainDisplayKingakuSum));
}

/**
 * 「このページのみ発注数に反映」ボタン押下時処理
 *
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 * @version Rev 18.4.23  No.18_011  棚卸数の原価への反映と食材管理マスタの改修(s-833) 同一発注日・複数納品日に対応 by 吉村
 */
function asReflectionHacchuAmountOnlyThisPage() {
    //このページのみ発注数に反映ボタン（現表示ページの発注数テキストに必要数データをセットする)

    //表示ページ内の発注数テキストに値が入っているものがないかチェックし、存在している場合は、確認メッセージを表示する。
    if ($(".hacchu-amount-group1").filter(function () {
        return ($(this).val() !== "");
    }).length > 0) {
        if (!confirm("入力済みの発注数が存在します。上書きしてよろしいですか？")) {
            return true;
        }
    }

    $(".necessary-amount").each(function () {
        var $targetTrObj = $(this).parent().parent();

        if (aspit.isSmartphone()) {
            //発注数divにも値をセットする
            var $hacchuAmountDiv = $targetTrObj.find(".hacchu-amount-no-group1");
            if ($hacchuAmountDiv.length > 0) {
                $hacchuAmountDiv.text($(this).val());
            }
            var totalKingaku = 0;

            for (var key = 0; key < $(searchForm.pageLimit).val(); key++) {
                // [発注数] *マークの表示制御
                asSetAmountModifyMark($("#hacchuAmount_" + key));
                var kingaku = 0;
                // 発注数テキストChange時 自動計算処理
                if ($("#nouhinDateTanka_" + key).val() != undefined && $("#hacchuAmount_" + key).val() != "") {
                    kingaku += aspit.calculateHasuByDigit($("#nouhinDateTanka_" + key).val() * $("#hacchuAmount_" + key).val() * $("#irisu_" + key).val(), 0, HASU_SHORI_METHOD_CEILING);
                    totalKingaku += kingaku;
                }
                // 発注金額表示ラベル制御
                $("#hacchuKingaku_" + key).val(aspit.numberFormat(kingaku));
                $("#hacchuKingakuLabel_" + key).text(aspit.numberFormat(kingaku));

            }
            //表示ページ内の発注数テキストに、必要数ラベルの値をセット
            $targetTrObj.find(".hacchu-amount").val($(this).val());
            // 発注金額(合計)表示ラベル制御
            $("#hacchuTotalKingakuText").text(aspit.numberFormat(totalKingaku));
        } else {

            //表示ページ内の発注数テキストに、必要数ラベルの値をセットし、Changeのイベント発火まで行う
            $targetTrObj.find(".hacchu-amount").val($(this).val()).change();
            var $hacchuAmountText = $targetTrObj.find(".hacchu-amount-text");
            //発注数ラベルがある場合は発注数テキストにも値をセットする
            if ($hacchuAmountText.length > 0) {
                $hacchuAmountText.text($(this).val());
            }
        }
    });
}

/**
 * 明細テキストフォーカス遷移処理
 *
 * @param vObj           現在フォーカス中のテキスト
 * @param vFocusTextType テキストの列属性(tanaoroshiAmount:棚卸数 ,  HacchuAmount:発注数)
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asSetFocusNextTextMeisai(vObj, vFocusTextType) {
    //現在フォーカス中テキストの[キー],[プレフィックス]を取得し、次のフォーカスすべきテキストを決定する
    var xCurrentKey = $(vObj).parent().find(".focus-control-key").val() - 0;
    var $xNextFocusObj = $("#" + vFocusTextType + "_" + (xCurrentKey + 1));

    //次へフォーカス。次が無ければ、カレントが「棚卸数」の場合に限り、発注数へとフォーカス遷移する。
    if ($xNextFocusObj.length > 0) {
        $xNextFocusObj.focus();
    } else if (vFocusTextType === "tanaoroshiAmount" && $("#hacchuAmount_0[type=text]").length !== 0) {
        $("#hacchuAmount_0").focus();
    } else {
        //MEMO：次ページボタンへ遷移するかどうかは当面保留
    }
}

/**
 * 棚卸数テキスト変更時 棚卸金額 更新処理
 *
 * @param vObj           変更した棚卸数テキスト
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 * @version Rev 18.4.23  No.18_011  棚卸数の原価への反映と食材管理マスタの改修(s-833) 棚卸入力単位を参照して棚卸金額を計算するように修正 by 吉村
 */
function asChangeTanaoroshiKingakuFromTanaoroshiAmountText(vObj) {
    var tanaoroshiAmount = $(vObj).val() - 0;
    var rate;
    if ($(vObj).parent().parent().find(".unit-of-input-tanaoroshi").val() - 0 === 1) {
        rate = 1;
    } else {
        rate = $(vObj).parent().parent().find(".irisu").val() - 0;
    }
    var tanka = $(vObj).parent().find(".tanaoroshi-date-tanka").val() - 0;

    //※棚卸金額 = 棚卸テキスト値 × 入数(発注単位の場合) × 棚卸日の単価（端数は四捨五入）
    var tanaoroshiKingaku = aspit.calculateHasuByDigit(tanaoroshiAmount * rate * tanka, 0, HASU_SHORI_METHOD_CEILING);
    $(vObj).parent().find(".tanaoroshi-kingaku").val(tanaoroshiKingaku);
}

/**
 * 棚卸数テキスト変更時 入力チェック処理（棚卸数/棚卸金額)
 *
 * @param vObj           変更した棚卸数テキスト
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function afValidateTanaoroshiTextChange_Tanaoroshi(vObj) {
    var tanaoroshiAmount = $(vObj).val();
    // 棚卸数桁(7,3)0以上チェック
    if (!aspit.isValidNumeric(tanaoroshiAmount)) {
        return false;
    }
    if (tanaoroshiAmount < 0) {
        return false;
    }
    if (tanaoroshiAmount >= 10000000) {
        return false;
    }
    var numericData = aspit.getNumericData(tanaoroshiAmount);
    if (numericData["decDigit"] > 3) {
        return false;
    }
    // 棚卸金額の更新
    asChangeTanaoroshiKingakuFromTanaoroshiAmountText(vObj);
    //棚卸金額 < 100000000 未満チェック
    var $tanaoroshiKingaku = $(vObj).parent().find(".tanaoroshi-kingaku");
    if ($tanaoroshiKingaku.val() - 0 >= 100000000) {
        return false;
    }

    //検索時棚卸数 <> 空白　かつ　棚卸数テキスト入力値 = 空白 の場合、棚卸数テキストに0をセット
    if ($(vObj).parent().find(".tanaoroshi-amount-when-search").val() !== "" && tanaoroshiAmount === "") {
        $(vObj).val("0");
    }
    //チェックOK
    return true;
}

/**
 * 棚卸数テキスト変更時 入力チェック処理（発注数/発注金額）
 *
 * @param vObj           変更した棚卸数テキスト
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function afValidateTanaoroshiTextChange_Hacchu(vObj) {
    if ($("#meisaiForm").find("input[name=inputWay]").val() === "1") {
        var $targetTrObj = $(vObj).parent().parent();
        //発注数7桁チェック
        if ($targetTrObj.find(".hacchu-amount").val() - 0 >= 10000000) {
            return false;
        }
        //発注金額(ﾗﾍﾞﾙ値*入数*単価) < 10000000 未満（8桁以上はNG）
        if (($targetTrObj.find(".hacchuKingaku").val() - 0) >= 10000000) {
            return false;
        }
    }
    return true;
}

/**
 * 棚卸数テキスト変更時 自動計算処理
 *
 * @param vObj           変更した棚卸数テキスト
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asCalculateTanaoroshiTextChange(vObj) {
    //対象の棚卸数テキストのAjaxローディングフラグを立てる
    $(vObj).parent().find(".flg-tanaoroshi-loading-ajax").val("1");
    aspit.ajaxJSON({
        name: "asCalculateTanaoroshiTextChange",
        url: URL_UPDATE_TANAOROSHI_AMOUNT,
        data: afGetFormData_MeisaiOneRowInfoByTanaoroshiTextObj(vObj),
        success: asCalculateTanaoroshiTextChange_success(vObj, meisaiForm),
        error: function () {
            //明細Div・コマンドボタン・メッセージを非表示
            $("#resultContainer").empty().hide();
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            isModified_meisaiForm = false;
        }
    });
}

/**
 * 明細の対象行1行分に関しての送信パラメータを生成
 *
 * URL_UPDATE_TANAOROSHI_AMOUNT 向けパラメータと、URL_LOAD_VIEW03 向けパラメータを兼ねる。
 * URL_UPDATE_TANAOROSHI_AMOUNT 向けの修正はafGetFormData_MeisaiOneRowInfoAtUpdate()との同期に注意。
 *
 * @param vTextObj 対象行の棚卸数テキスト
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 * @version Rev 18.4.23  No.18_011  棚卸数の原価への反映と食材管理マスタの改修(s-833) 棚卸入力単位を引き渡すように修正 by 吉村
 */
function afGetFormData_MeisaiOneRowInfoByTanaoroshiTextObj(vTextObj) {
    var $targetObj = $(vTextObj).parent().parent();

    var xFormData = [];
    xFormData.push({"name": "createDateTime", "value": $(meisaiForm.createDateTime).val()});
    xFormData.push({"name": "rowIndex", "value": $targetObj.find(".row-index").val()});
    xFormData.push({"name": "keyIndex", "value": $targetObj.find(".key-index").val()});
    xFormData.push({"name": "hacchuAmount", "value": $targetObj.find(".hacchu-amount").val()});
    xFormData.push({"name": "tanaoroshiAmount", "value": $targetObj.find(".tanaoroshi-amount").val()});
    xFormData.push({
        "name": "tanaoroshiAmountWhenSearch", "value": $targetObj.find(".tanaoroshi-amount-when-search").val()
    });
    xFormData.push({"name": "inputWay", "value": $(meisaiForm.inputWay).val()});
    xFormData.push({"name": "irisu", "value": $targetObj.find(".irisu").val()});
    xFormData.push({"name": "unitOfInputTanaoroshi", "value": $targetObj.find(".unit-of-input-tanaoroshi").val()});
    xFormData.push({"name": "tanaoroshiDateTanka", "value": $targetObj.find(".tanaoroshi-date-tanka").val()});
    xFormData.push({"name": "tanaoroshiKingaku", "value": $targetObj.find(".tanaoroshi-kingaku").val()});
    xFormData.push({"name": "nouhinDateTanka", "value": $targetObj.find(".nouhinDateTanka").val()});
    xFormData.push({"name": "hacchuKingaku", "value": $targetObj.find(".hacchu-kingaku").val()});

    xFormData.push({"name": "企業食材名", "value": $targetObj.find(".kigyo-shokuzai-name").val()});
    xFormData.push({"name": "規格", "value": $targetObj.find(".kikaku-name").val()});
    xFormData.push({"name": "入数", "value": $targetObj.find(".irisu").val()});
    xFormData.push({"name": "指定発注日", "value": $(meisaiForm.hacchuDate).val()});
    xFormData.push({"name": "棚卸日", "value": $(meisaiForm.tanaoroshiDate).val()});
    xFormData.push({"name": "棚卸数", "value": $targetObj.find(".tanaoroshi-amount").val()});
    xFormData.push({"name": "棚卸単位", "value": $targetObj.find(".tanaoroshi-unit").val()});
    xFormData.push({"name": "基準売上金額", "value": $targetObj.find(".base-uriage-kingaku").val()});
    xFormData.push({"name": "単価単位必要数", "value": $targetObj.find(".tanka-unit-necessary-amount").val()});
    xFormData.push({"name": "単価単位", "value": $targetObj.find(".tanka-unit").val()});
    xFormData.push({"name": "発注単位必要数", "value": $targetObj.find(".hacchu-unit-necessary-amount").val()});
    xFormData.push({"name": "発注単位", "value": $targetObj.find(".hacchu-unit").val()});
    xFormData.push({"name": "納品日", "value": $targetObj.find(".nouhinDate").val()});
    xFormData.push({"name": "発注数", "value": $targetObj.find(".hacchu-amount").val()});
    xFormData.push({"name": "小数発注", "value": $targetObj.find(".decimalHacchu").val()});

    return aspit.getFormData(null, xFormData, null);
}


/**
 * asCalculateTanaoroshiTextChangeの成功時処理。
 *
 * @param vTextObj 変更した棚卸数テキスト
 * @param vMeisaiForm 明細画面のフォームオブジェクト
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asCalculateTanaoroshiTextChange_success(vTextObj, vMeisaiForm) {
    return function (json) {
        //対象の棚卸数テキストのAjaxローディングフラグを降ろす
        $(vTextObj).parent().find(".flg-tanaoroshi-loading-ajax").val("0");
        if (json["resultCode"] === CODE_SUCCESSFUL) {
            var $xCurrentTrObj = $(vTextObj).parent().parent();
            var necessaryAmount = (json["necessaryAmount"] !== "" ? (json["necessaryAmount"] - 0).toFixed($xCurrentTrObj.find(".decimalHacchu").val()) : "");
            if ($(vMeisaiForm.inputWay).val() === "1") {
                //検索画面.入力方法＝棚卸数のみ の場合、以下情報もセット
                //現在の発注数ラベル値＝現在の必要数 の場合のみ
                if ($xCurrentTrObj.find(".hacchu-amount").val() - 0 === $xCurrentTrObj.find(".necessary-amount").val() - 0) {
                    //発注数ラベル -->（２）の＠使用想定期間の必要数
                    $xCurrentTrObj.find(".hacchu-amount-text").text(necessaryAmount);
                    $xCurrentTrObj.find(".hacchu-amount").val(necessaryAmount);
                    $xCurrentTrObj.find(".hacchu-kingaku-text").text(json["hacchuKingaku"]);
                    $xCurrentTrObj.find(".hacchuKingaku").val(json["hacchuKingaku"]);
                }
            }
            $xCurrentTrObj.find(".zaiko-amount-before-text").text(json["zaikoAmountBefore"]);
            $xCurrentTrObj.find(".necessary-amount-text").text(necessaryAmount);
            $xCurrentTrObj.find(".necessary-amount").val(necessaryAmount);
            $xCurrentTrObj.find(".hacchu-amount").change();
            if (!afValidateTanaoroshiTextChange_Hacchu(vTextObj)) {
                $(vTextObj).parent().addClass("cell-error-red-marker");
            }
        } else {
            //明細Div・コマンドボタン・メッセージを非表示
            $("#resultContainer").empty().hide();
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            isModified_meisaiForm = false;
        }
    };
}

/**
 * 棚卸数/発注数テキスト変更時 *マーク表示制御
 *
 * @param vObj           変更した棚卸数テキスト
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asSetAmountModifyMark(vObj) {
    var $markObj = $(vObj).parent().find(".AmountModifyMark");
    var xBeforeValue = $(vObj).parent().find(".workTableKeepValue").val() - 0;
    var xAfterValue = $(vObj).val() - 0;
    //ワーク保持値と現在値を比較し、違っていたら＊マークを付ける
    $markObj.text((xBeforeValue !== xAfterValue ? "＊" : "　"));
    if (xBeforeValue !== xAfterValue) {
        isModified_meisaiForm = true;
    }
}

/**
 * 発注数テキスト変更時 自動計算処理
 *
 * @param vObj           変更した棚卸数テキスト
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asCalculateHacchuAmountTextChange(vObj) {
    // 発注数テキストchange時 自動計算処理 *(CTRL09)*
    // ・発注金額 = 発注数テキスト値 × 入数 × 納品日の単価（端数は四捨五入）
    var $xTargetTr = $(vObj).parent().parent();
    var xHacchuAmount = $(vObj).val() - 0;
    var xIrisu = $xTargetTr.find(".irisu").val() - 0;
    var xTanka = $xTargetTr.find(".nouhinDateTanka").val() - 0;

    var xTotalKingaku = 0;
    if (!isNaN(xHacchuAmount)) {
        xTotalKingaku = aspit.calculateHasuByDigit(xHacchuAmount * xIrisu * xTanka, 0, HASU_SHORI_METHOD_CEILING);
    }

    $xTargetTr.find(".hacchu-kingaku-text").text(aspit.numberFormat(xTotalKingaku));
    $xTargetTr.find(".hacchuKingaku").val(xTotalKingaku);
}

/**
 * 明細部のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asStartMeisaiPagination(vObj, vPaginatorName) {
    var xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisaiForm(false)) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            /* 明細上部もしくは上部のセレクトボックスの内容も同期する */
            if (vObj.id.indexOf("meisaiUnder_") >= 0) {
                /* 下部-->上部 */
                $("#meisai_" + vPaginatorName).val(xPrevValue);
            } else {
                /* 上部-->下部 */
                $("#meisaiUnder_" + vPaginatorName).val(xPrevValue);
            }
            vObj.blur();
        }
        return;
    }

    aspit.openLoadingWait();
    //タイムアウト秒数を30秒に設定し、フラグ確認後検索実行
    asExecuteAjaxWaitForOtherAjax(function () {
        asSearchMeisai(aspit.getFormData(meisaiForm, null, vPaginatorName), false);
    }, moment().add("seconds", 30));
}

/**
 * 棚卸数テキストのAjaxが走っていないことを確認しUpdate or Searchを行う
 *
 * @param vAjaxFunc 確認後に実行したいページ遷移/更新のFunction
 * @param vTimeoutMoment  確認のタイムアウト時刻(Momentオブジェクト)
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asExecuteAjaxWaitForOtherAjax(vAjaxFunc, vTimeoutMoment) {
    if ($("input[class=flg-tanaoroshi-loading-ajax][value='1']").length === 0) {
        // 棚卸数テキストAjaxが1件も実行されていなければAjax実行可
        vAjaxFunc();
    } else {
        // 棚卸数テキストAjaxが1件でもあった場合は基本的に待機する（ただし、vTimeoutMomentで指定した時刻以降になったらタイムアウトとする）
        if (moment().isBefore(vTimeoutMoment)) {
            window.setTimeout(function () {
                asExecuteAjaxWaitForOtherAjax(vAjaxFunc, vTimeoutMoment);
            }, 1000);
        } else {
            //タイムアウトエラー
            $("#resultContainer").empty().hide();
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            isModified_meisaiForm = false;
            aspit.closeLoadingWait();
        }
    }
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function afValidateSearchForm() {
    //発注日・日付妥当性チェック・過去日入力不可チェック
    if (!aspit.validateDateByPrefix("hacchuDate", "発注日")) {
        return false;
    }
    var hacchuDate = aspit.getDateByPrefix("hacchuDate");
    if (BASE_DATE > hacchuDate) {
        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_PAST_DATE, "発注日"));
        aspit.setFocus($("#hacchuDate_Y"));
        return false;
    }

    //部門名・必須チェック
    if (EXIST_BUMON) {
        if (!aspit.validateSelected($("#bumonCode"), "部門名")) {
            return false;
        }
    }

    //食材コードチェック(最大13桁)・大小比較チェック
    var shokuzaiCodeMethod = $(searchForm.shokuzaiCodeMethod).filter(":checked").val();
    var $shokuzaiCodeFrom = $(searchForm.shokuzaiCodeFrom);
    var $shokuzaiCodeTo = $(searchForm.shokuzaiCodeTo);
    var $shokuzaiCodeList = $(searchForm.shokuzaiCodeList);
    switch (shokuzaiCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateStringCode($shokuzaiCodeFrom, "食材コード", 13)) {
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.validateStringCode($shokuzaiCodeFrom, "食材コード", 13)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateStringCode($shokuzaiCodeFrom, "食材コード(開始)", 13)) {
                return false;
            }
            if (!aspit.validateStringCode($shokuzaiCodeTo, "食材コード(終了)", 13)) {
                return false;
            }
            if (!aspit.validateCompareString($shokuzaiCodeFrom, $shokuzaiCodeTo, "食材コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            var shokuzaiCodeList = aspit.zenkakuToHankaku($shokuzaiCodeList.val());
            var xArray = shokuzaiCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $shokuzaiCodeList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (var xIdx = 0; xIdx < xArray.length; xIdx++) {
                var xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidStringCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "食材コード"));
                        aspit.setFocus($shokuzaiCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 13)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "食材コード", "半角13文字"));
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
    //食材名称：全角文字数チェック(50)
    var $shokuzaiName = $(searchForm.shokuzaiName);
    if (!aspit.validateMaxLength($shokuzaiName, "名称", 50)) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @param {boolean} vUpdateFlg  :: true:更新ボタン押下時、false:ページ遷移時
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function afValidateMeisaiForm(vUpdateFlg) {
    var detailCount = $("#detailCount").val() - 0;
    var tanaoroshiNotInputFlg = false;
    var $hacchuAmount;
    var $tanaoroshiAmount;
    for (var xIdx = 0; xIdx < detailCount; xIdx++) {
        $hacchuAmount = $("#hacchuAmount_" + xIdx);
        $tanaoroshiAmount = $("#tanaoroshiAmount_" + xIdx);
        //発注数：数値チェック(7,[小数発注桁])
        if (!aspit.validateNumeric($hacchuAmount, "発注数", 7, $("#decimalHacchu_" + xIdx).val() - 0, 0)) {
            return false;
        }
        //発注金額(ﾗﾍﾞﾙ値*入数*単価) < 10000000 未満（8桁以上はNG）
        if (!aspit.validateNumeric($("#hacchuKingaku_" + xIdx), "発注金額", 7, 0)) {
            if ($(meisaiForm.inputWay).val() === "1") {
                aspit.setFocus($tanaoroshiAmount);
            } else {
                aspit.setFocus($hacchuAmount);
            }
            return false;
        }
        if ($tanaoroshiAmount.val() === "") {
            tanaoroshiNotInputFlg = true;
        }
    }

    //棚卸数テキストにエラー赤マーカがついている場合は、エラーメッセージを表示し、エラー先頭のテキストにフォーカスセット
    var redMarkTd = $(".cell-error-red-marker");
    if (redMarkTd.length > 0) {
        alert("棚卸数に誤りがあります。\n(詳細は、棚卸数項目のリンクを押下し確認してください)");
        $(redMarkTd[0]).find("input[type=text]").focus();
        return false;
    }

    var IsCheckTanaoroshiNotInput = ($("#meisaiForm").find("input[name=tanaoroshiNotInputCheck]").val() === "1");
    /* 各種アラートの出力 */
    if (vUpdateFlg) {
        /* 更新時の場合、未入力チェック実施かつ、[画面上の棚卸未入力あり もしくは 画面で見えてないワーク上の棚卸未入力あり]の場合に特定の確認メッセージを表示（それ以外は通常確認メッセージ） */
        if (IsCheckTanaoroshiNotInput && (tanaoroshiNotInputFlg || $("#existTanaoroshiNotInputOutOfPage").val() === "1")) {
            if (!confirm("棚卸数が未入力の食材があります。このまま更新してよろしいですか？")) {
                return false;
            }
        } else {
            if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
                return false;
            }
        }
    } else {
        /* 更新以外(ページ遷移時)の場合、未入力チェック実施かつ、画面上の棚卸未入力ありの場合に確認メッセージを表示 */
        if (IsCheckTanaoroshiNotInput && tanaoroshiNotInputFlg) {
            if (!confirm("棚卸数が未入力の食材がありますがよろしいですか？")) {
                return false;
            }
        }
    }

    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vFirstSearchFlg 検索初回の場合 true , それ以外 false
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asSearchMeisai(vData, vFirstSearchFlg) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //部門セレクトがある場合はprevValueに現在の値を保持
    if (vFirstSearchFlg) {
        if (searchForm.bumonCode) {
            searchForm.bumonCode.prevValue = searchForm.bumonCode.value;
        }
    }
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#commandUpdate").addClass("display-none");
    asHideMainMessage();

    var xurl;
    if (aspit.isSmartphone()) {
        xurl = URL_LOAD_MEISAI;
    } else {
        xurl = URL_LOAD_VIEW02;
    }
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer",
        name: "asSearchMeisai",
        url: xurl,
        data: vData,
        success: asSearchMeisai_success(vFirstSearchFlg),
        error: asSearchMeisai_error,
        complete: asSearchMeisai_complete
    });
}

/**
 * asSearchMeisaiの成功時処理。
 *
 * @param vFirstSearchFlg 検索初回の場合 true , それ以外 false
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asSearchMeisai_success(vFirstSearchFlg) {
    return function () {
        var resultCode = $("#resultCode").val() - 0;
        switch (resultCode) {
            case CODE_SUCCESSFUL:
                //明細Div・コマンドボタンを表示
                $("#resultContainer").show();
                $("#commandUpdate").removeClass("display-none");
                //表示されている[取扱終了有無]列にフラグが立っているレコードが１つもなかったら列自体と説明文を非表示にする
                if ($("input[class=handling-end-shokuzai-flg][value='1']").length === 0) {
                    $(".td-handling-end-shokuzai-mark , .handling-end-mark-description").addClass("display-none");
                }
                //入力方法=[棚卸数のみ入力する]だった場合、「このページのみ発注数に反映」ボタンを非表示
                if ($(meisaiForm.inputWay).val() === "1") {
                    if (aspit.isSmartphone()) {
                        $(".reflection-only-this-page-smartphone").addClass("display-none");

                    } else {
                        $(".reflection-only-this-page").addClass("display-none");
                    }
                }
                //ソフトウェアキーボード紐付け
                if (aspit.isSmartphone()) {

                    //確定後にする処理
                    var tanaoroshiCallback = function () {
                        for (var key = 0; key < $(searchForm.pageLimit).val(); key++) {
                            // *マークの表示制御
                            asSetAmountModifyMark($("#tanaoroshiAmount_" + key));

                            // 棚卸数が登録されている場合、クリア時に0にする
                            var xBeforeValue = $("#tanaoroshiAmount_" + key).parent().find(".workTableKeepValue").val() - 0;
                            var xAfterValue = $("#tanaoroshiAmount_" + key).val() - 0;

                            if (xBeforeValue != 0 && xAfterValue == 0) {
                                $("#tanaoroshiAmountNo_" + key).text(0);
                            }

                            //棚卸テキストchange時 入力チェック処理（棚卸数テキスト・発注数ラベル）
                            if (!afValidateTanaoroshiTextChange_Tanaoroshi($("#tanaoroshiAmount_" + key))) {
                                $("#tanaoroshiAmount_" + key).parent().addClass("cell-error-red-marker");
                                $("#tanaoroshiAmount_" + key).parent().removeClass("cell-plain");
                                return;
                            }
                            $("#tanaoroshiAmount_" + key).parent().removeClass("cell-error-red-marker");
                            $("#tanaoroshiAmount_" + key).parent().addClass("cell-plain");

                            // 棚卸数入力後の自動計算処理
                            asCalculateTanaoroshiTextChange($("#tanaoroshiAmount_" + key));
                        }
                    };
                    //確定後にする処理
                    var hacchuCallback = function () {

                        var totalKingaku = 0;

                        for (var key = 0; key < $(searchForm.pageLimit).val(); key++) {
                            var kingaku = 0;
                            // [発注数] *マークの表示制御
                            asSetAmountModifyMark($("#hacchuAmount_" + key));
                            // 発注数テキストChange時 自動計算処理
                            if ($("#nouhinDateTanka_" + key).val() != undefined && $("#hacchuAmount_" + key).val() != "") {
                                kingaku += aspit.calculateHasuByDigit($("#nouhinDateTanka_" + key).val() * $("#hacchuAmount_" + key).val() * $("#irisu_" + key).val(), 0, HASU_SHORI_METHOD_CEILING);
                                totalKingaku += kingaku;
                            }
                            // 発注金額表示ラベル制御
                            $("#hacchuKingaku_" + key).val(kingaku);
                            $("#hacchuKingakuLabel_" + key).text(aspit.numberFormat(kingaku));

                        }
                        // 発注金額(合計)表示ラベル制御
                        $("#hacchuTotalKingakuText").text(aspit.numberFormat(totalKingaku));
                    };

                    for (var key = 0; key < $(searchForm.pageLimit).val(); key++) {
                        if (!aspit.bindInputNumber($("#tanaoroshiAmountNo_" + key), $("#tanaoroshiAmount_" + key), "棚卸数", 11, 3, null, tanaoroshiCallback, null, null, null)) {
                            aspit.log("棚卸数の紐づけ失敗");
                        }
                        if (!aspit.bindInputNumber($("#hacchuAmountNo_" + key), $("#hacchuAmount_" + key), "発注数", 9, 1, null, hacchuCallback, null, null, null)) {
                            aspit.log("発注数の紐づけ失敗");
                        }
                    }

                }
                break;
            case CODE_NO_RECORD:
                asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
                break;
            case CODE_SEARCHED_RECORD_LIMIT_OVER:
                asShowMainMessage(getAspitMessage(CODE_SEARCHED_RECORD_LIMIT_OVER, $("#searchRecordLimitNumber").val()));
                break;
            case CODE_SQL_TIMEOUT:
                asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
                break;
            case CODE_FOOD_HACCHU_DATE_OVER:
                asShowMainMessage("入力した発注日を過ぎました。発注条件設定からやり直してください。");
                break;
            default: //CODE_DB_ERROR
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                break;
        }
        //検索項目固定表示処理(全項目表示ボタンが押下されていない場合)
        if (vFirstSearchFlg) {
            asControlCriteriaDisplay();
        }
        if (resultCode === CODE_SUCCESSFUL) {
            //発注合計金額 初期計算
            asCalculateHacchuTotalKingaku();
        } else {
            isModified_meisaiForm = false;
        }
    };
}

/**
 * asSearchMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asSearchMeisai_error(responseText, textStatus, jqXHR) {
    isModified_meisaiForm = false;
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * asSearchMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asSearchMeisai_complete(responseText, textStatus, jqXHR) {
    if (aspit.isSmartphone()) {
        //検索条件入力部非表示化
        asToggleSearchBlock(false);
    }
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 検索完了時の検索条件部 常時表示項目の制御
 *
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asControlCriteriaDisplay() {
    //ひとつでも常時表示項目フラグがTrueであれば、検索条件の表示絞り込み制御を行う
    if (KEEP_DISPLAY_CRITERIA_HACCHU_BUNRUI || KEEP_DISPLAY_CRITERIA_SHIIRESAKI || KEEP_DISPLAY_CRITERIA_DELIVERY_PATTERN || KEEP_DISPLAY_CRITERIA_DAIBUNRUI || KEEP_DISPLAY_CRITERIA_CHUBUNRUI || KEEP_DISPLAY_CRITERIA_SHOKUZAI_CODE || KEEP_DISPLAY_CRITERIA_SHOKUZAI_NAME) {
        $("#criteriaTable").addClass("alwaysDisplayRowPartExistMode");
        $("#actionDisplayAllCriteria").removeClass("display-none");
        aspit.toggleSearchBlock(true);
        //発注日・部門名・入力方法は常に表示する
        $("#criteriaRowHacchuDate").addClass("alwaysDisplayRow");
        $("#criteriaRowBumon").addClass("alwaysDisplayRow");
        $("#criteriaRowInputWay").addClass("alwaysDisplayRow");
    } else {
        aspit.toggleSearchBlock(false);
    }

    if (KEEP_DISPLAY_CRITERIA_HACCHU_BUNRUI) {
        $("#criteriaRowHacchuBunrui").addClass("alwaysDisplayRow");
    }
    if (KEEP_DISPLAY_CRITERIA_SHIIRESAKI) {
        $("#criteriaRowShiiresaki").addClass("alwaysDisplayRow");
    }
    if (KEEP_DISPLAY_CRITERIA_DELIVERY_PATTERN) {
        $("#criteriaRowDeliveryPattern").addClass("alwaysDisplayRow");
    }
    if (KEEP_DISPLAY_CRITERIA_DAIBUNRUI) {
        $("#criteriaRowShokuzaiDaibunrui").addClass("alwaysDisplayRow");
    }
    if (KEEP_DISPLAY_CRITERIA_CHUBUNRUI) {
        $("#criteriaRowShokuzaiChubunrui").addClass("alwaysDisplayRow");
    }
    if (KEEP_DISPLAY_CRITERIA_SHOKUZAI_CODE) {
        $("#criteriaRowShokuzaiCode").addClass("alwaysDisplayRow");
    }
    if (KEEP_DISPLAY_CRITERIA_SHOKUZAI_NAME) {
        $("#criteriaRowShokuzaiName").addClass("alwaysDisplayRow");
    }
}

/**
 * 検索完了時の検索条件部 全項目表示ボタン押下時処理
 *
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asDisplayAllCriteria() {
    //検索条件の表示絞り込み制御用クラスを削除する
    var $criteriaTable = $("#criteriaTable");
    $criteriaTable.removeClass("alwaysDisplayRowPartExistMode");
    $criteriaTable.find("tr").removeClass("alwaysDisplayRow");
    //全項目表示ボタン自体を非表示にする
    $("#actionDisplayAllCriteria").addClass("display-none");
}

/**
 * コード・指定方法の変更時処理。
 *
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asChangeShokuzaiCodeMethod() {
    var $shokuzaiCodeRangeArea = $("#shokuzaiCodeRangeArea");
    var $shokuzaiCodeListArea = $("#shokuzaiCodeListArea");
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
}

/**
 * 発注必要数レイヤ表示処理。
 *
 * @param vObj           クリックされた確認ボタンのオブジェクト
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asOnClickOpenLayerHacchuRequiredAmount(vObj) {
    //確認ボタン押下時処理(発注必要数レイヤを表示する： *CTRL06* )
    //発注必要数レイヤ表示
    asOpenView03Layer(afGetFormData_MeisaiOneRowInfoByTanaoroshiTextObj(vObj));
}

/**
 * 発注必要数レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asOpenView03Layer(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージをクリア
    asHideView03Message();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container",
        name: "asOpenView03Layer",
        url: URL_LOAD_VIEW03,
        data: vData,
        success: function () {
            asInitialize_View03();
            aspit.openLayer(xLayerLevel);
        },
        error: function () {
            //Ajaxエラー
            asShowView03Message(getAspitMessage(CODE_DB_ERROR));
        },
        complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 発注必要数レイヤ初期化処理。
 *
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asInitialize_View03() {
    var resultCode = $("#resultCode_view03").val() - 0;
    if (resultCode === CODE_SUCCESSFUL) {
        //フォームコンポーネントの初期化
        hacchuNecessaryForm.reset();
        isModified_hacchuNecessaryForm = false;
        // 棚卸数入力後の自動計算処理
        asCalculateTanaoroshiTextChange_View03();
        // 画面表示時の合計必要数をhidden値にセット
        $("#view03MeisaiNecessaryAmountSum_InitValue").val($("#view03MeisaiNecessaryAmountSum").val());
    } else {
        //明細Div・コマンドボタン・メッセージを非表示
        $("#view03Meisai").empty().hide();
        asShowView03Message(getAspitMessage(resultCode));
    }
}

/**
 * View03 - 棚卸数テキスト変更時 入力チェック処理（棚卸数/棚卸金額)
 *
 * @param vObj           変更した棚卸数テキスト
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function afValidateTanaoroshiTextChange_View03(vObj) {
    if (!aspit.validateNumeric($(vObj), "棚卸数", 7, 3, 0)) {
        return false;
    }

    // 棚卸金額の更新
    asChangeTanaoroshiKingakuFromTanaoroshiAmountText(vObj);

    //棚卸金額 < 100000000 未満チェック
    var $tanaoroshiKingaku = $(vObj).parent().find(".tanaoroshi-kingaku");
    if ($tanaoroshiKingaku.val() - 0 >= 100000000) {
        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_DIGIT, "棚卸金額"));
        aspit.setFocus($(vObj));
        return false;
    }

    //チェックOK
    return true;
}

/**
 * View03 レイヤ内変更フラグのセット処理
 *
 * @param vObj           変更したテキスト
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asSetHacchuNecessaryLayerModifyFlg(vObj) {
    if (!isModified_hacchuNecessaryForm) {
        if ($(vObj).parent().find(".workTableKeepValue").val() !== $(vObj).val()) {
            isModified_hacchuNecessaryForm = true;
        }
    }
}

/**
 * View03 棚卸数テキスト変更時 自動計算処理
 *
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asCalculateTanaoroshiTextChange_View03() {
    //明細について1行ずつ再計算＋表示処理を実施する
    for (var xIdx = 0; xIdx < $("#view03MeisaiCount").val() - 0; xIdx++) {
        asReCalculationNecessaryAmountEachOneDay(xIdx);
    }
    // 必要数(不足数) 合計値計算処理
    asReCalculationNecessaryAmountAllDaySum();
}

/**
 * View03 - 明細テーブル1行単位の必要数再計算処理
 *
 * @param vIdx           処理対象のRowインデックス
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 * @version Rev 18.4.23  No.18_011  棚卸数の原価への反映と食材管理マスタの改修(s-833) 棚卸入力単位を参照して入数を加味するように修正 by 吉村
 */
function asReCalculationNecessaryAmountEachOneDay(vIdx) {
    /* 想定在庫数ラベル・hidden */
    var $estimatedZaikoHidden = $("#view03MeisaiRowEstimatedZaikoAmount_" + vIdx);
    var $estimatedZaikoLabel = $("#view03MeisaiRowEstimatedZaikoAmountText_" + vIdx);
    /* 不足数ラベル・hidden */
    var $necessaryAmountHidden = $("#view03MeisaiRowNecessaryAmount_" + vIdx);
    var $necessaryAmountLabel = $("#view03MeisaiRowNecessaryAmountText_" + vIdx);

    //前日在庫数
    var xBeforeZaikoAmount;
    if (vIdx !== 0) {
        //前日の想定在庫数をセット
        xBeforeZaikoAmount = $("#view03MeisaiRowEstimatedZaikoAmount_" + (vIdx - 1)).val();
    } else {
        //前日がもってこれない時(最初の行の場合)は、実在庫数テキストから値をセット
        xBeforeZaikoAmount = $("#tanaoroshiAmountView03").val();
    }

    //入荷予定数
    var xNyuukaYoteiAmount = $("#view03MeisaiRowNyuukaYoteiAmount_" + vIdx).val() - 0;

    //使用予測数
    var xEstimatedUseAmount = $("#view03MeisaiRowEstimatedUseAmount_" + vIdx).val();

    /* 前日在庫数が数値では無いまたは前日在庫数または使用予測数が空白の場合は、想定在庫数/不足数ともに空白をセットし計算処理スキップ */
    if (!aspit.isValidNumeric(xBeforeZaikoAmount) || xBeforeZaikoAmount === "" || xEstimatedUseAmount === "") {
        $estimatedZaikoHidden.val("");
        $estimatedZaikoLabel.text("");
        $necessaryAmountHidden.val("");
        $necessaryAmountLabel.text("");
        return;
    }
    /* 後の計算のため数値に直しておく */
    xBeforeZaikoAmount -= 0;
    xEstimatedUseAmount -= 0;

    if (vIdx === 0) {
        //入数加味
        if ($("#unitOfInputTanaoroshiView03").val() - 0 === 1) {
            xBeforeZaikoAmount /= $("#irisuView03").val() - 0;
        }
    }


    //想定在庫数
    var xSouteiZaikoAmount = (xBeforeZaikoAmount + xNyuukaYoteiAmount - xEstimatedUseAmount).toFixed(3);

    //想定在庫数のhidden値と表示spanへ計算結果をセット(計算結果がマイナスであれば固定で0とする)
    $estimatedZaikoHidden.val((xSouteiZaikoAmount > 0 ? xSouteiZaikoAmount : "0"));
    $estimatedZaikoLabel.text((xSouteiZaikoAmount > 0 ? xSouteiZaikoAmount : "0.000"));

    //不足数 (使用予測数-(前日在庫数+入荷予定数))  (-->不足数は納品日以降の日付分についてのみ表示)
    if ($("#view03MeisaiRow_Date_" + vIdx).val() >= $("#view03NouhinDate").val()) {
        var xNecessaryAmount;
        xNecessaryAmount = (xEstimatedUseAmount - (xBeforeZaikoAmount + xNyuukaYoteiAmount)).toFixed(3);
        //不足数のhidden値と表示spanへ計算結果をセット(不足数が正数である場合)
        $necessaryAmountHidden.val((xNecessaryAmount > 0 ? xNecessaryAmount : "0"));
        $necessaryAmountLabel.text((xNecessaryAmount > 0 ? xNecessaryAmount : "0"));
    } else {
        $necessaryAmountHidden.val("0");
        $necessaryAmountLabel.text("");
    }
}

/**
 * View03 - 明細テーブル全体の必要数(不足数)合計値 再計算処理
 *
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asReCalculationNecessaryAmountAllDaySum() {
    /* 不足数合計値ラベル・hidden */
    var $necessaryAmountSumHidden = $("#view03MeisaiNecessaryAmountSum");
    var $necessaryAmountSumLabel = $("#view03MeisaiNecessaryAmountSumText");

    //必要数(不足数) 合計処理
    var xSum = 0;
    var xAmount;
    for (var xIdx = 0; xIdx < $("#view03MeisaiCount").val() - 0; xIdx++) {
        /* 不足数が空白の行が存在する場合は、合計値に空白をセットし合計計算処理を終了する */
        xAmount = $("#view03MeisaiRowNecessaryAmount_" + xIdx).val();
        if (xAmount === "") {
            $necessaryAmountSumHidden.val("");
            $necessaryAmountSumLabel.text("");
            return;
        }
        xSum += xAmount - 0;
    }
    //合計値を切り上げ（小数発注に0以外が指定されている場合は、その桁数まで小数を許容）
    var decimalHacchuValue = $("#view03DecimalHacchu").val() - 0;
    xSum = aspit.calculateHasuByDigit(xSum, decimalHacchuValue, HASU_SHORI_METHOD_CEILING).toFixed(decimalHacchuValue);

    //発注数テキストへ合計必要数をセットする
    //(発注数テキストが空白 もしくは 発注数テキストの値 = 現在の合計必要数 だった場合)
    var $xHacchuAmountObj = $("#view03HacchuAmount");
    if ($xHacchuAmountObj.val() === "" || $xHacchuAmountObj.val() === $necessaryAmountSumHidden.val()) {
        $xHacchuAmountObj.val(xSum);
    }

    //合計値をラベルとhidden値にセット
    $necessaryAmountSumHidden.val(xSum);
    $necessaryAmountSumLabel.text(xSum);
}

/**
 * View03 - 発注数テキスト変更時 入力チェック処理（発注数/発注金額)
 *
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function afValidateHacchuTextChange_View03() {

    var $xTargetObj = $("#view03HacchuAmount");

    // 発注数テキスト numeric(7,[小数発注])
    if (!aspit.validateNumeric($xTargetObj, "発注数", 7, $("#view03DecimalHacchu").val() - 0, 0)) {
        return false;
    }

    // 発注数テキストchange時 自動計算処理
    asCalculateHacchuAmountTextChange($xTargetObj);

    //発注金額(ﾗﾍﾞﾙ値*入数*単価) < 10000000 未満（8桁以上はNG）
    if (!aspit.validateNumeric($("#view03LayerContainer").find(".hacchuKingaku"), "発注金額", 7, 0)) {
        aspit.setFocus($xTargetObj);
        return false;
    }

    //チェックOK
    return true;
}

/**
 * (view03:発注必要数レイヤ)反映ボタン押下時処理。
 *
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asOnClickHacchuNecessaryUpdate() {
    var xLayerLevel = 1;
    //入力検索条件を検証する
    if (!afValidateHacchuNecessaryForm()) {
        return false;
    }

    isModified_hacchuNecessaryForm = false;
    // 更新実行
    aspit.ajaxJSON({
        name: "asCalculateTanaoroshiTextChange",
        url: URL_UPDATE_TANAOROSHI_AMOUNT,
        data: afGetFormData_MeisaiOneRowInfoAtUpdate(),
        success: function (json) {
            var resultCode = json["resultCode"] - 0;
            if (resultCode === CODE_SUCCESSFUL) {
                // 発注数・棚卸数セット処理
                var xSetKey = $("#meisaiKeyIndex_View03").val();
                var $xTargetTanaoroshiObj = $("#tanaoroshiAmount_" + xSetKey);
                $xTargetTanaoroshiObj.val($("#tanaoroshiAmountView03").val());
                asSetAmountModifyMark($xTargetTanaoroshiObj);
                //棚卸テキストchange時 入力チェック処理（棚卸数テキスト・発注数ラベル）
                if (!afValidateTanaoroshiTextChange_Tanaoroshi($xTargetTanaoroshiObj)) {
                    $($xTargetTanaoroshiObj).parent().addClass("cell-error-red-marker");
                } else {
                    $($xTargetTanaoroshiObj).parent().removeClass("cell-error-red-marker");
                }

                var xHacchuAmount = $("#view03HacchuAmount").val();
                $("#hacchuAmount_" + xSetKey).val(xHacchuAmount);
                $("#hacchuAmountText_" + xSetKey).text(xHacchuAmount);

                // 棚卸数入力後の自動計算処理
                asCalculateTanaoroshiTextChange_success($xTargetTanaoroshiObj, meisaiForm)(json);
                aspit.closeLayer(xLayerLevel);
            } else {
                $("#view03Meisai").empty().hide();
                asShowView03Message(getAspitMessage(resultCode));
            }
        },
        error: function () {
            //明細Div・コマンドボタン・メッセージを非表示
            $("#resultContainer").empty().hide();
            asShowView03Message(getAspitMessage(CODE_DB_ERROR));
            isModified_meisaiForm = false;
        }
    });

}

/**
 * 明細の対象行1行分に関しての送信パラメータを生成（View03「反映ボタン」押下時）
 *
 * URL_UPDATE_TANAOROSHI_AMOUNT 向けパラメータ。
 * afGetFormData_MeisaiOneRowInfoByTanaoroshiTextObj()との同期に注意。
 *
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 * @version Rev 18.4.23  No.18_011  棚卸数の原価への反映と食材管理マスタの改修(s-833) 棚卸入力単位を引き渡すように修正 by 吉村
 */
function afGetFormData_MeisaiOneRowInfoAtUpdate() {

    var $targetObj = $("#tanaoroshiAmount_" + $("#meisaiKeyIndex_View03").val()).parent().parent();

    var xFormData = [];
    xFormData.push({"name": "createDateTime", "value": $(meisaiForm.createDateTime).val()});
    xFormData.push({"name": "rowIndex", "value": $targetObj.find(".row-index").val()});
    xFormData.push({"name": "hacchuAmount", "value": $("#view03HacchuAmount").val()});
    xFormData.push({"name": "tanaoroshiAmount", "value": $("#tanaoroshiAmountView03").val()});
    xFormData.push({"name": "inputWay", "value": $(meisaiForm.inputWay).val()});
    xFormData.push({"name": "unitOfInputTanaoroshi", "value": $targetObj.find(".unit-of-input-tanaoroshi").val()});

    return aspit.getFormData(null, xFormData, null);
}

/**
 * (view03:発注必要数レイヤ)入力チェック処理
 *
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function afValidateHacchuNecessaryForm() {

    var $tanaoroshiAmountView03 = $("#tanaoroshiAmountView03");
    if (!afValidateTanaoroshiTextChange_View03($tanaoroshiAmountView03)) {
        return false;
    }

    //発注数テキストの入力チェックを行う(発注数が自動でセットされている場合を考慮)
    if (!afValidateHacchuTextChange_View03()) {
        return false;
    }

    //棚卸数未入力チェック
    if ($("#meisaiForm").find("input[name=tanaoroshiNotInputCheck]").val() === "1") {
        if ($("#view03LayerContainer").find(".tanaoroshi-amount-view03").val() === "") {
            if (!confirm("棚卸数が未入力ですがよろしいですか？")) {
                return false;
            }
        }
    }

    //検索時棚卸数 <> 空白　かつ　棚卸数テキスト入力値 = 空白 の場合、棚卸数テキストに0をセット
    if ($("#tanaoroshiAmountWhenSearchView03").val() !== "" && $tanaoroshiAmountView03.val() === "") {
        $tanaoroshiAmountView03.val("0");
    }

    //チェックOK
    return true;
}


/**
 * 更新ボタン押下時処理。
 *
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asOnClickUpdateData() {
    asHideMainMessage();
    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);

    //入力検索条件を検証する
    if (!afValidateMeisaiForm(true)) {
        return;
    }
    isModified_meisaiForm = false;

    aspit.openLoadingWait();
    //タイムアウト秒数を30秒に設定し、フラグ確認後更新実行
    asExecuteAjaxWaitForOtherAjax(function () {
        asUpdateData(aspit.getFormData(meisaiForm, null, null));
    }, moment().add("seconds", 30));
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asUpdateData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#commandUpdate").addClass("display-none");
    isModified_meisaiForm = false;
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer",
        name: "asUpdateData",
        url: URL_UPDATE,
        data: vData,
        success: asUpdateData_success,
        error: asUpdateData_error,
        complete: asUpdateData_complete
    });
}

/**
 * asUpdateDataの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asUpdateData_success(responseText, textStatus, jqXHR) { // 正常系処理
    //明細Divを表示
    $("#resultContainer").show();
}

/**
 * asUpdateDataのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asUpdateData_error(responseText, textStatus, jqXHR) { // 異常系処理
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * asUpdateDataの終了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asUpdateData_complete(responseText, textStatus, jqXHR) { // 終了処理
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asShowView03Message(vMessage) {
    $("#view03MessageText").html(aspit.lfToBr(vMessage));
    $("#view03MessageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asHideView03Message() {
    $("#view03MessageText").empty();
    $("#view03MessageContainer").addClass("display-none");
}
