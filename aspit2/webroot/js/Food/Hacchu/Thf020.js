/*以下、グローバル変数定義 */
/*global formBackToMenu: false */
/*global searchForm: false */
/*global meisaiForm: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global BUMON_COUNT: false */
/*global BASE_DATE: false */
/*global BUMON_BASE_DATE: false */
/*global URL_HACCHU_CONDITION_SETTING: false */
/*global URL_LOAD_VIEW02: false */
/*global URL_LOAD_VIEW03: false */
/*global URL_LOAD_VIEW04: false */
/*global URL_UPDATE_VIEW03: false */
/*global URL_UPDATE_VIEW04: false */
/*global URL_GET_DB_TIME: false */
/*global URL_UPDATE: false */
/*global URL_GET_TANAOROSHI_DATE: false */
/*global URL_INSERT_ACTION_LOG: false */
/*global TENPO_CODE: false */
/*global HACCHU_BUNRUI_CONTENT_NO_SELECT: false */
/*global HACCHU_BUNRUI_CONTENT_REGISTERED: false */
/*global HACCHU_BUNRUI_CONTENT_UNREGISTERED: false */
/*global HACCHU_BUNRUI_CONTENT_PER_SHIIRESAKI: false */
/*global HACCHU_BUNRUI_CONTENT_PER_BUMON: false */
/*global CREATE_DATE_TIME_OF_THF100: false */
/*global ASP_SESSION_ID: false */
/*global EXIST_BUMON: false */
/*global IS_ZEN_BUMON: false */
/*global AUTO_SEARCH_FLG: false */
/*global KEEP_DISPLAY_CRITERIA_HACCHU_BUNRUI: false */
/*global KEEP_DISPLAY_CRITERIA_SHIIRESAKI: false */
/*global KEEP_DISPLAY_CRITERIA_DELIVERY_PATTERN: false */
/*global KEEP_DISPLAY_CRITERIA_DAIBUNRUI: false */
/*global KEEP_DISPLAY_CRITERIA_CHUBUNRUI: false */
/*global KEEP_DISPLAY_CRITERIA_SHOKUZAI_CODE: false */
/*global KEEP_DISPLAY_CRITERIA_SHOKUZAI_NAME: false */
/*global KEEP_DISPLAY_CRITERIA_HACCHU_POINT: false */
/*global DEFAULT_SAVED_BUMON: false */
/*global DEFAULT_SAVED_HACCHU_BUNRUI: false */
/*global ERROR_CODE_PARAMETER_SHORTNESS: false */
/*global IS_EDGE: false */

/**
 * 「発注入力」画面用JavaScriptファイル
 *
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */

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
 * @property {Object} pagingType
 * @property {Object} useDateKubun
 * @property {Object} tanaoroshiNotInputCheck
 *
 * @typedef {Object} meisaiForm
 * @property {Object} tanaoroshiDate
 * @property {Object} hacchuDate
 *
 * @typedef {Object} shokuzaiForm
 * @typedef {Object} useDateForm
 *
 * @typedef {Object} hacchuNecessaryForm
 * @typedef {Object} frmTransitionTHF10P
 */

//DateObj
var useDateYMD;
//編集フラグ
var isModified_meisaiForm;
var isModified_meisaiForm_shokuzaiLayer;
//セレクトボックス用のDeferredインタフェース
var dfd_bumon;
var dfd_shiiresaki;
var dfd_deliveryPattern;
var dfd_hacchuBunrui;
var dfd_daibunrui;
var dfd_chubunrui;
//スクロールイベント制御
var scroll_interval;
var scroll_timer;

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function afOnloadOnce() { // jshint ignore:line
    if (!$("#criteriaTable").length) {
        if (ERROR_CODE_PARAMETER_SHORTNESS) {
            // パラメータ不足エラー（画面全体を隠してメニューに戻る or ウィンドウを閉じる）
            $("#mainAreaContainer").hide();
            asOnErrorParameterShortness(getAspitMessage(CODE_FOOD_REDISPLAY_FAILED_GOTO_MENU), getAspitMessage(CODE_FOOD_REDISPLAY_FAILED_CLOSE));
            return false;
        }

        //エラー画面の場合、画面遷移コマンドボタンのイベント割り当て
        $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
            switch (this.id) {
                case "commandHacchuConditionSetting":
                    //発注条件設定（コマンドリスト）
                    if (afConfirmForPageClosing()) {
                        location.href = URL_HACCHU_CONDITION_SETTING;
                    }
                    break;
                case "commandHacchuStatusList":
                    //発注状況一覧（コマンドリスト）
                    if (afConfirmForPageClosing()) {
                        document.charset = "Shift_JIS";
                        frmTransitionTHF10P.submit();
                    }
                    break;
            }
            window.setTimeout(function () {
                //100ミリ秒後にdisabledを解除
                $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
            }, 100);
        });
        return false;
    }
    //ダブルタップ禁止
    aspit.touchScalableNo();

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    var resetMessage;
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                aspit.toggleSearchBlock();
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                resetMessage = getAspitMessage(CODE_CONFIRM_RESET);
                if ($("#detailArea").length) {
                    resetMessage += "\n※明細が表示されている場合、表示がクリアされます。";
                }
                if (confirm(resetMessage)) {
                    asInitialize(true);
                }
                break;
            case "actionResetCriteriaShokuzaiLayer":
                //入力リセット（食材レイヤ）
                $(".summaryNameInputSelect").each(function () {
                    $(this).find("option").prop("selected", false);
                    $(this).find("option[value='" + $(this).parent().find(".hidSummaryNameInputSelect").val() + "']").prop("selected", true);
                });
                $(".summaryMessageInputText").each(function () {
                    $(this).val($(this).parent().find(".hidSummaryMessageInputText").val());
                });
                isModified_meisaiForm_shokuzaiLayer = false;
                break;
            case "actionDisplayAllCriteria":
                //全項目表示処理を行う
                asDisplayAllCriteria();
                break;
            case "img_useDateYMD_calender":
                //使用日（抽出条件コンテンツ・カレンダー） '%>
                useDateYMD.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClickSearchExecute(0);
                break;
            case "commandSearchExecute_Registered":
                //発注入力済検索
                asOnClickSearchExecute(1);
                break;
            case "commandUpdate":
                //更新（コマンドリスト）
                asOnClickUpdateData();
                break;
            case "commandHacchuConditionSetting":
                //発注条件設定（コマンドリスト）
                if (afConfirmForPageClosing()) {
                    asTransition("THF010");
                    location.href = URL_HACCHU_CONDITION_SETTING;
                }
                break;
            case "commandHacchuStatusList":
                //発注状況一覧（コマンドリスト）
                if (afConfirmForPageClosing()) {
                    asTransition("THF100");
                    document.charset = "Shift_JIS";
                    frmTransitionTHF10P.submit();
                }
                break;
            case "actionUpdateShokuzaiLayer":
                //更新（食材レイヤ）
                asOnClickUpdateShokuzaiLayer();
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
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    //Ajaxにてサーバー時刻を取得しセットする
    (function () {
        aspit.ajaxJSON({
            name: "asGetDBServerTimeAjax"
            , url: URL_GET_DB_TIME
            , data: aspit.getFormData(null, null, null)
            , success: function (json) {
                var xMoment = moment(json["databaseTime"]);
                // 現在時刻カウント処理(1秒ごと)
                setInterval(function () {
                    xMoment.add(1, "seconds");
                    $("#nowDateDisplayArea").text(xMoment.format("HH:mm"));
                }, 1000);
            }
            , error: function () {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            }
        });
    })();

    //ウィンドウスクロールイベントの処理・明細部ヘッダ固定のように見える処理
    scroll_timer = null;
    scroll_interval = 25; //スクロールイベントを間引く
    $(window).on("scroll", function () {
        if (scroll_timer !== null) {
            return;
        }
        scroll_timer = setTimeout(function () {
            var $detailTable = $("#detailTable");
            if ($detailTable.length) {
                var header = $("#detailHeaderContainer");
                var detailTableTop = $detailTable.offset().top - (90 + header.height());
                if (jQuery(window).scrollTop() > detailTableTop) {
                    $("#idDetailTableArea").css({"margin-top": header.height() + "px"});
                    var offsetWidth = jQuery(window).scrollLeft();
                    header.css({"position": "fixed", "left": (-offsetWidth + 10) + "px", "transform": "none"});
                } else {
                    $("#idDetailTableArea").css({"margin-top": 0});
                    header.css({"position": "static", "transform": "translate3d(0, 0, 0)"});
                }
            }
            scroll_timer = null;
        }, scroll_interval);
    });

    /*--------------------
     * DateObj取得
     */
    useDateYMD = aspit.getDateObj("useDateYMD", "使用日");
    useDateYMD.minYear = MIN_YEAR;
    useDateYMD.maxYear = MAX_YEAR;
    useDateYMD.layerLevel = 1;
    useDateYMD.choiceCallback = asChangeUseDate;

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
            return {"tenpoCode": TENPO_CODE, "bumonBaseDate": BUMON_BASE_DATE};
        };
        dfd_bumon = aspit.createSelectboxDeferred("bumon", "#bumonCode", "code", "name", bumonCriteriaFactory, DEFAULT_SAVED_BUMON, false, [{
            value: "0",
            text: "部門を選択してください"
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
            "contentNoSelect": 1, //「指定なし」項目はとりあえず表示するで固定（初期化処理、changeイベント処理で表示制御を行う）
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
            "tenpoCode": TENPO_CODE,
            "deliveryType": 9,
            "createDateTimeOfThf100": CREATE_DATE_TIME_OF_THF100,
            "aspSessionID": ASP_SESSION_ID
        };
    };
    if ($("#hidSenimoto").val() !== "THF100_Input") {
        dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresakiAndDeliveryBumon", "#shiiresakiAndDeliveryBumon", "value", "name", shiiresakiCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての仕入先"
        }]);
    } else {
        dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresakiAndDeliveryBumon", "#shiiresakiAndDeliveryBumon", "value", "name", shiiresakiCriteriaFactory, "0", false);
    }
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
            "createDateTimeOfThf100": CREATE_DATE_TIME_OF_THF100,
            "aspSessionID": ASP_SESSION_ID,
            "fixOnly": fixOnly
        };
    };
    dfd_deliveryPattern = aspit.createSelectboxDeferred("deliveryPattern", "#deliveryPatternCode", "code", "name", deliveryPatternCriteriaFactory, "0", false, [{
        value: "",
        text: "全ての配送パターン"
    }]);
    //・食材大分類
    var daibunruiCriteriaFactory = function () {
        return {};
    };
    dfd_daibunrui = aspit.createSelectboxDeferred("daibunrui", "#daiBunruiCode", "code", "name", daibunruiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての大分類"
    }]);
    //・食材中分類
    if ($chuBunrui.length) {
        var chubunruiCriteriaFactory = function () {
            var daibunruiCode = $daibunrui.val();
            return {"daibunruiCode": daibunruiCode, "fixOnly": (daibunruiCode === "0")};
        };
        dfd_chubunrui = aspit.createSelectboxDeferred("chubunrui", "#chuBunruiCode", "code", "name", chubunruiCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての中分類"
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
    if ($("#isShiiresakiSelectbox").val() === "true") {
        aspit.apiSearch["shiiresakiAndDeliveryBumon"] = new AspitSearchShiiresakiAndDeliveryBumon();
        //仕入先（配送部門を含む）検索レイヤ表示
        $(document).on("click", "#idShiiresakiSearch", function () {
            aspit.openSearchLayer(1, "shiiresakiAndDeliveryBumon", "#shiiresakiAndDeliveryBumon", "value", "name", shiiresakiCriteriaFactory);
        });
    }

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
            if (afExistsUnreflectedInput()) {
                var xPrevValue = this.prevValue;
                if (!confirm("入力途中のデータが存在する場合、「更新」を押下してから部門を変更してください。\n" +
                    "このまま部門を切り替えると入力中のデータがクリアされます。\n" +
                    "部門を変更しますか？")) {
                    this.value = xPrevValue;
                    return;
                }
            }
            this.prevValue = this.value;
            //明細Div・更新コマンドボタンを非表示
            $("#resultContainer").empty().addClass("display-none");
            $("#commandUpdate").addClass("display-none");
            isModified_meisaiForm = false;

            if (HACCHU_BUNRUI_CONTENT_PER_BUMON) {
                dfd_hacchuBunrui()
                    .then(function () {
                            //発注分類表示内容_選択なし が 0（表示しない） かつ セレクトボックスに発注分類が存在する場合、「指定なし」要素を削除する
                            asHacchuBunruiSelectBoxContentsCheck();
                        },
                        function () {
                            asShowCriticalErrorMessage(CODE_DB_ERROR);
                        });
            }

            //棚卸差異日数の取得
            asGetTanaoroshiDate(true);
        });
    }

    //検索フォーム：仕入先セレクトの変更イベント
    $(document).on("change", "#shiiresakiAndDeliveryBumon", function () {
        if (HACCHU_BUNRUI_CONTENT_PER_SHIIRESAKI) {
            jQuery.when(dfd_deliveryPattern(), dfd_hacchuBunrui())
                .then(function () {
                    //発注分類表示内容_選択なし が 0（表示しない） かつ セレクトボックスに発注分類が存在する場合、「指定なし」要素を削除する
                    asHacchuBunruiSelectBoxContentsCheck();
                }, function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                });
        } else {
            dfd_deliveryPattern()
                .then(null, function () {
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

    //検索フォーム：使用日区分ラジオボタンの変更イベント
    $(document).on("change", "[name=useDateKubun]", function () {
        asChangeEventForUseDateKubun();
    });

    //検索フォーム：発注点数量パターンセレクトの変更イベント
    $(document).on("change", "#hacchuAmountPattern", function () {
        if ($(this).val() !== "0") {
            $(".hacchu-support-item").removeClass("display-none");
        } else {
            $("#overwriteCheckbox").prop("checked", false);
            $(".hacchu-support-item").addClass("display-none");
        }
    });

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=shokuzaiCodeMethod]", asChangeShokuzaiCodeMethod);
    //検索フォーム：発注想定日
    $(document).on("change", "#useDateYMD_Y, #useDateYMD_M, #useDateYMD_D", asChangeUseDate);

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
    $(document).on("change", "#meisaiForm input", function () {
        isModified_meisaiForm = true;
    });
    //明細部フォーム：編集フラグの有効可（食材レイヤ）
    $(document).on("change", "#shokuzaiForm input", function () {
        isModified_meisaiForm_shokuzaiLayer = true;
    });

    //発注量変更イベント
    $(document).on("change", ".text-box", function () {

        //隠しHTMLのテキストボックスの変更は無視
        if ($(this).attr("name") === "hacchuAmount_---replaceID---") {
            return;
        }
        //入力値の空白除去
        $(this).val(aspit.trim($(this).val()));

        //---------------------------------------------------------
        // 必要情報の収集
        //---------------------------------------------------------
        //オブジェクトの現在位置を取得
        var xCurrentPosition = afGetCurrentPosition($(this));
        //明細行エリアを取得
        var xArea_MeisaiRow = afGetArea_MeisaiRow(xCurrentPosition.rowNo);
        //初期化フラグ（明細表示時の初期処理）
        var initializeFlag = $("#initializeFlag").val();

        //入力チェックフラグを立てる
        $("#validateFlag_" + xCurrentPosition.rowNo).val("1");

        //発注締済量を取得
        var floatHacchuShimezumiValue = 0;
        var hacchuShimezumiAmount = $("#idHacchuShimezumiAmount_" + xCurrentPosition.rowNo);
        if (aspit.trim(hacchuShimezumiAmount.text()) !== "") {
            floatHacchuShimezumiValue = parseFloat(aspit.trim(hacchuShimezumiAmount.text()));
        }
        var temp = $("#idView02HacchuTanka_" + xCurrentPosition.rowNo).val();
        var floatHacchuTanka = temp === "" ? 0 : parseFloat(temp);
        var totalHacchuKingaku = $("#totalHacchuKingaku_" + xCurrentPosition.rowNo);
        temp = aspit.trim(totalHacchuKingaku.text());
        var workFloatHacchuShimeIncomplete = parseFloat(temp === "" ? 0 : aspit.removeComma(temp));

        if (initializeFlag !== "true") {
            //初期化処理でなければ更新フラグを立てる
            $("#updateFlag_" + xCurrentPosition.rowNo_bumonId_kowakeNo).val("1");
        }
        //入力された値が数値でなければマークだけ表示して終了（空文字は除く）
        if (isNaN(parseFloat($(this).val())) && $(this).val() !== "") {
            $("#updateMark_" + xCurrentPosition.rowNo_bumonId_kowakeNo).text("＊");
            return;
        }

        //---------------------------------------------------------
        // 発注数の集計処理
        //---------------------------------------------------------
        var xSumHacchuAmount = floatHacchuShimezumiValue; //対象行の全発注数の集計値（発注締済量含む）
        var xSumHacchuAmount_Kowake = 0;                  //対象行のうち同一小分け行の集計値（部門集計）

        // 対象行の全発注数の集計値を取得
        xArea_MeisaiRow.find(".text-box").each(function () {
            xSumHacchuAmount += $(this).val() === "" ? 0 : parseFloat($(this).val());
        });

        if (IS_ZEN_BUMON) {
            //対象行のうち同一小分け行の集計値（部門集計）を取得 ※全部門発注の場合のみ
            afGetArea_SameRowSameKowake(xCurrentPosition.rowNo, xCurrentPosition.kowakeNo).find(".text-box").each(function () {
                xSumHacchuAmount_Kowake += $(this).val() === "" ? 0 : parseFloat($(this).val());
            });
        }

        //端数処理
        xSumHacchuAmount = aspit.calculateHasuByDigit(xSumHacchuAmount, 1, HASU_SHORI_METHOD_ROUND);
        xSumHacchuAmount_Kowake = aspit.calculateHasuByDigit(xSumHacchuAmount_Kowake, 1, HASU_SHORI_METHOD_ROUND);
        //---------------------------------------------------------
        // 各所の表示を更新
        //---------------------------------------------------------
        //合計発注量の表示更新（集計値が非数値のときは無視）
        if (IS_ZEN_BUMON) {
            //全部門発注の場合：小分け毎に集計値を表示
            if (!isNaN(xSumHacchuAmount_Kowake)) {
                $("#totalHacchuAmount_" + xCurrentPosition.rowNo_kowakeNo).html(xSumHacchuAmount_Kowake);
            }
            //発注締済量も含む全部門合計発注量を表示
            if (!isNaN(xSumHacchuAmount)) {
                $("#idTotalHacchuAmountZenBumon_" + xCurrentPosition.rowNo).html(xSumHacchuAmount);
            }
        } else {
            //部門指定発注の場合：対象行全ての集計値を表示（発注締済み量を含む）
            if (!isNaN(xSumHacchuAmount)) {
                $("#totalHacchuAmount_" + xCurrentPosition.rowNo + "_01").html(xSumHacchuAmount);
            }
        }

        //金額の表示更新（計算結果の端数は切り上げ）
        var floatHacchuKingaku = Math.ceil((xSumHacchuAmount) * floatHacchuTanka);
        if (!isNaN(floatHacchuKingaku)) {
            totalHacchuKingaku.text(aspit.numberFormat(floatHacchuKingaku));
        }

        //発注量が検索時と異なっていたら"＊"マークを表示する
        if ($(this).val() !== $("#hacchuAmountHidden_" + xCurrentPosition.rowNo_bumonId_kowakeNo).val()) {
            $("#updateMark_" + xCurrentPosition.rowNo_bumonId_kowakeNo).text("＊");
        } else {
            $("#updateMark_" + xCurrentPosition.rowNo_bumonId_kowakeNo).text("");
        }

        if (initializeFlag !== "true") {
            //発注合計金額の更新（変更前の金額からの増減分を発注合計金額に加算）
            var hacchuTotalShimeIncomplete = $("#hacchuTotalShimeIncomplete");
            var workFloatHacchuTotalShimeIncomplete = parseFloat(aspit.removeComma(aspit.trim(hacchuTotalShimeIncomplete.text())));
            var totalShimeIncomplete = workFloatHacchuTotalShimeIncomplete + (floatHacchuKingaku - workFloatHacchuShimeIncomplete);
            if (!isNaN(totalShimeIncomplete)) {
                hacchuTotalShimeIncomplete.html(aspit.numberFormat(totalShimeIncomplete));
            }
            $("#displayContentHacchuShimeIncomplete").val(totalShimeIncomplete);
            //発注/締済合計金額（発注合計金額 + 発注締済合計金額）
            var workFloatHacchuShimeComplete = parseFloat(aspit.removeComma(aspit.trim($("#hacchuTotalShimeComplete").text())));
            var totalShimeKingaku = totalShimeIncomplete + workFloatHacchuShimeComplete;
            if (!isNaN(totalShimeKingaku)) {
                $("#hacchuTotalKingaku").html(aspit.numberFormat(totalShimeKingaku));
                $("#displayContentTotalKingaku").val(totalShimeKingaku);
            }
        }
    });

    //発注量Enterキー打鍵イベント
    $(document).on("keydown", ".text-box", function (e) {
        // noinspection JSDeprecatedSymbols
        if (e.key === "Enter" || e.keyCode === 13) {
            //オブジェクトの現在位置を取得
            var xCurrentPosition = afGetCurrentPosition($(this));

            var textBox = $(".text-box");
            var idx = textBox.index(this);
            var lastFlag = false;
            //次の表示されている要素を見つけるまでループ（全部門の場合はtabindexによる探索なのでループを回さない）
            while (!textBox.eq(idx + 1).is(":visible")) {
                if (textBox.eq(idx + 1).parents(".hidden-template").length > 0) {
                    lastFlag = true;
                    break;
                }
                if (IS_ZEN_BUMON) {
                    break;
                }
                idx += 1;
            }
            if (!lastFlag) {
                //Edgeではjs制御でフォーカスが外れてもchangeイベントが発火しない
                if (IS_EDGE) {
                    $(this).trigger("change");
                }
                //次の発注量にフォーカス
                $(this).trigger("blur");
                //全部門でない場合はjQueryのindexで次の要素、全部門のときは割り当てたtabIndexで次の要素を求める
                if (!IS_ZEN_BUMON) {
                    textBox.eq(idx + 1).trigger("focus");
                } else {
                    //tabIndex = 200 * (intA - 1) + 20 * (intB - 1) + intC で求められる
                    //（intA:食材行番号(1～100), intB:小分け行番号(1～10), intC:部門列番号(1～20)）
                    var intA = xCurrentPosition.rowNo;
                    var intB = xCurrentPosition.kowakeNo;
                    var intC = xCurrentPosition.bumonId;
                    var maxRowNumber = parseInt($("#maxRowNumber").val());

                    var targetTextBox;
                    var tabIndex = 0;
                    var i = 1;
                    while (true) {
                        switch (i) {
                            case 1:
                                //次の部門要素を探す
                                tabIndex = 200 * (intA - 1) + 20 * (intB - 1) + (intC + 1);
                                break;
                            case 2:
                                //次の小分け行の先頭の部門要素を探す
                                tabIndex = 200 * (intA - 1) + 20 * intB + 1;
                                break;
                            default:
                                //次の食材行の先頭の部門要素を探す
                                tabIndex = 200 * intA + 1;
                                intA += 1;
                        }
                        i += 1;
                        //要素の有無チェック
                        targetTextBox = $("input[tabIndex=" + tabIndex + "]");
                        if (targetTextBox.length > 0 && targetTextBox.is(":visible")) {
                            break;
                        }
                        //intAが最大行番号を超えていたら探索終了
                        if (intA > maxRowNumber) {
                            lastFlag = true;
                            break;
                        }
                    }
                    if (!lastFlag) {
                        targetTextBox.trigger("focus");
                    }
                }
            }
            if (lastFlag) {
                //最後のテキストボックスだった場合（次のテキストボックスが隠しHTMLの場合）
                var nextPageButonUnder = $(".pagination-symbol-next").eq(2); //eq(0):上部のnext eq(1):上部のlast eq(2):下部のnext
                if (nextPageButonUnder.length > 0) {
                    //次へボタンが表示されていたら次へボタンにフォーカス
                    nextPageButonUnder.prop("tabIndex", "-1");
                    nextPageButonUnder.trigger("focus");
                    //次へボタンのEnterキー打鍵イベントでクリックイベントが発火するように設定
                    nextPageButonUnder.on("keydown", function (e) {
                        // noinspection JSDeprecatedSymbols
                        if (e.key === "Enter" || e.keyCode === 13) {
                            $(this).trigger("click");
                        }
                    });
                    //次へボタンが実行されないようにイベントをキャンセル
                    return false;
                }
            }
        }
    });

    //数値入力レイヤ表示イベント（タブレットのみ）
    if (aspit.isTablet()) {
        $(document).on("click", ".number-label", function () {
            //オブジェクトの現在位置を取得
            var xCurrentPosition = afGetCurrentPosition($(this));
            var $xLabel = $(this);
            var $xField = $("#hacchuAmount_" + xCurrentPosition.rowNo_bumonId_kowakeNo);
            var xCallback = (function (vId) {
                return function () {
                    $("#hacchuAmount_" + vId).trigger("change");
                };
            })(xCurrentPosition.rowNo_bumonId_kowakeNo);
            aspit.openInputNumberLayer($xLabel, $xField, "発注量", 7, 1, false, xCallback);
        });
    }

//小分け行追加/削除ボタンイベント
    $(document).on("click", ".hacchu-amount-cell div.text-button", function () {
        onClickHacchuAmountButton($(this));
    });

//サブ項目表示/非表示ボタンイベント（ボタンのnameから行番号が取れる）
    $(document).on("click", ".meisai-toggle-button", function () {
        var rowNo = $(this).prop("id").replace("meisaiToggleButton_", "");
        if ($(this).hasClass("transform_180")) {
            $(this).addClass("transform_90").removeClass("transform_180");
            $("#subContentsTableArea_" + rowNo).addClass("display-none");
        } else {
            $(this).addClass("transform_180").removeClass("transform_90");
            $("#subContentsTableArea_" + rowNo).removeClass("display-none");
        }
    });

//食材レイヤ表示イベント
    $(document).on("click", ".shokuzai-name-text", function () {
        //サーバに渡すデータの生成
        var rowNo = $(this).prop("id").replace("shokuzaiNameText_", "");
        var xMergeData = [
            {"name": "hidZenBumonFlag", "value": $("#idView02ZenBumonFlag").val()},
            {"name": "createDateTime", "value": $("#idView02CreateDateTime").val()},
            {"name": "tenpoCode", "value": $("#idView02TenpoCode").val()},
            {"name": "bumonCode", "value": $("#idView02BumonCode").val()},
            {"name": "useDateUseKubun", "value": $("#idView02UseDateUseKubun").val()},
            {"name": "nouhinDate", "value": $("#idView02NouhinDate_" + rowNo).val()},
            {"name": "useDate", "value": $("#idView02UseDate_" + rowNo).val()},
            {"name": "meisaiRowNumber", "value": $("#meisaiRowNumber_" + rowNo).val()},
            {"name": "summaryKubun", "value": $("#idView02SummaryKubun_" + rowNo).val()},
            {"name": "shokuzaiCode", "value": $("#idView02ShokuzaiCode_" + rowNo).val()},
            {"name": "shokuzaiName", "value": $("#idView02ShokuzaiName_" + rowNo).val()},
            {"name": "shiiresakiCode", "value": $("#idView02ShiiresakiCode_" + rowNo).val()},
            {"name": "haisouBumonCode", "value": $("#idView02HaisouBumonCode_" + rowNo).val()},
            {"name": "haisouPatternCode", "value": $("#idView02HaisouPatternCode_" + rowNo).val()}
        ];
        asShokuzaiLayer(aspit.getFormData(null, xMergeData, null));
    });

//食材レイヤ摘要CD変更イベント
    $(document).on("change", ".summaryNameInputSelect", function () {
        isModified_meisaiForm_shokuzaiLayer = true;
        //摘要CD変更時、摘要文言のテキストボックスが存在すれば文言をセットする
        if ($(".summaryMessageInputText").length > 0) {
            var summaryMessage = $("#hidSummaryData_" + $(this).val()).val();
            $("#summaryMessage_" + $(this).prop("id").slice(12)).val(summaryMessage);
        }
    });

//使用日選択レイヤ表示イベント
    $(document).on("click", ".use-date-change-text, .use-date-add-button", function () {
        //入力チェック
        if (!afValidateMeisaiForm(false)) {
            return;
        }
        //サーバに渡すデータの生成
        var xId = $(this).prop("id");
        var xMergeData = [];
        if ($(this).hasClass("use-date-change-text")) {
            xMergeData.push({"name": "shoriMode", "value": "change"});
            xId = xId.replace("useDateText_", "");
        } else {
            xMergeData.push({"name": "shoriMode", "value": "add"});
            xId = xId.replace("useDateButton_", "");
        }
        xMergeData.push({"name": "createDateTime", "value": $("#idView02CreateDateTime").val()});
        xMergeData.push({"name": "hidZenBumonFlag", "value": $("#idView02ZenBumonFlag").val()});
        xMergeData.push({"name": "tenpoCode", "value": $("#idView02TenpoCode").val()});
        xMergeData.push({"name": "bumonCode", "value": $("#idView02BumonCode").val()});
        xMergeData.push({"name": "hyojijunSQL", "value": $("#idView02HyojijunSQL").val()});
        xMergeData.push({"name": "shiteiKamokuCode", "value": $("#idView02ShiteiKamokuCD").val()});
        xMergeData.push({"name": "nouhinDate", "value": $("#idView02NouhinDate_" + xId).val()});
        xMergeData.push({"name": "shokuzaiCode", "value": $("#idView02ShokuzaiCode_" + xId).val()});
        xMergeData.push({"name": "shiiresakiCode", "value": $("#idView02ShiiresakiCode_" + xId).val()});
        xMergeData.push({"name": "haisouBumonCode", "value": $("#idView02HaisouBumonCode_" + xId).val()});
        xMergeData.push({"name": "haisouPatternCode", "value": $("#idView02HaisouPatternCode_" + xId).val()});
        xMergeData.push({"name": "shokuzaiName", "value": $("#idView02ShokuzaiName_" + xId).val()});
        xMergeData.push({"name": "useDate", "value": $("#idView02UseDate_" + xId).val()});
        xMergeData.push({"name": "preUseDate", "value": $("#idView02PreUseDate_" + xId).val()});
        xMergeData.push({"name": "kamokuCode", "value": $("#idView02KamokuCode_" + xId).val()});
        asSelectUseDateLayer(aspit.getFormData(null, xMergeData, null));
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
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //明細が表示されている場合は明細をクリアし、検索条件を初期化
        if ($("#detailArea").length) {
            $("#resultContainer").empty().addClass("display-none");
            isModified_meisaiForm = false;
        }
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
        //発注点数量パターンのchangeイベント発火
        $("#hacchuAmountPattern").trigger("change");
    }
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    if (aspit.isTablet()) {
        $(searchForm.pagingType).val([aspit.loadCookie("pagingType", 1)]);
    }
    var useDateKubun = $("#nouhinDateSettingFlag").val() === "true" ? aspit.loadCookie("useDateKubun_set") : aspit.loadCookie("useDateKubun_noSet");
    if (useDateKubun !== "0") {
        $(searchForm.useDateKubun).eq(parseInt(useDateKubun) - 1).prop("checked", true);
    }

    //表示制御
    aspit.toggleSearchBlock(true);
    asChangeShokuzaiCodeMethod();
    useDateYMD.setWeekName();
    asChangeEventForUseDateKubun();

    asChangeUseDate();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandSearchExecute_Registered").removeClass("display-none");
        $("#commandHacchuConditionSetting").removeClass("display-none");
        $("#commandHacchuStatusList").removeClass("display-none");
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
    var selectHacchuBunrui;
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
                        //発注分類表示内容_選択なし が 0（表示しない） かつ セレクトボックスに発注分類が存在する場合、「指定なし」要素を削除する
                        asHacchuBunruiSelectBoxContentsCheck();
                        //棚卸差異日数の取得
                        asGetTanaoroshiDate(false);
                        selectHacchuBunrui = $("#hacchuBunrui").val();
                        if (!vResetFlg && AUTO_SEARCH_FLG &&
                            selectHacchuBunrui !== "0" && selectHacchuBunrui !== "0999998" && selectHacchuBunrui !== "0999999") {
                            asOnClickSearchExecute(0);
                        } else {
                            aspit.closeLoadingWait();
                        }
                    },
                    function () {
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
                        //発注分類表示内容_選択なし が 0（表示しない） かつ セレクトボックスに発注分類が存在する場合、「指定なし」要素を削除する
                        asHacchuBunruiSelectBoxContentsCheck();
                        //棚卸差異日数の取得
                        asGetTanaoroshiDate(false);
                        selectHacchuBunrui = $("#hacchuBunrui").val();
                        if (!vResetFlg && AUTO_SEARCH_FLG &&
                            selectHacchuBunrui !== "0" && selectHacchuBunrui !== "0999998" && selectHacchuBunrui !== "0999999") {
                            asOnClickSearchExecute(0);
                        } else {
                            aspit.closeLoadingWait();
                        }
                    },
                    function () {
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
                return jQuery.when(dfd_hacchuBunrui(), dfd_deliveryPattern())
                    .then(function () {
                        //発注分類表示内容_選択なし が 0（表示しない） かつ セレクトボックスに発注分類が存在する場合、「指定なし」要素を削除する
                        asHacchuBunruiSelectBoxContentsCheck();
                    });
            };
            jQuery.when(dfd_bumon(), dfd_shiiresaki().then(dfd_HacchuBunruiAndDeliveryPattern), dfd_daibunrui().then(dfd_chubunrui))
                .then(function () {
                        //棚卸差異日数の取得
                        asGetTanaoroshiDate(false);
                        selectHacchuBunrui = $("#hacchuBunrui").val();
                        if (!vResetFlg && AUTO_SEARCH_FLG &&
                            selectHacchuBunrui !== "0" && selectHacchuBunrui !== "0999998" && selectHacchuBunrui !== "0999999") {
                            asOnClickSearchExecute(0);
                        } else {
                            aspit.closeLoadingWait();
                        }
                    },
                    function () {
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
                        //棚卸差異日数の取得
                        asGetTanaoroshiDate(false);
                        //発注分類表示内容_選択なし が 0（表示しない） かつ セレクトボックスに発注分類が存在する場合、「指定なし」要素を削除する
                        asHacchuBunruiSelectBoxContentsCheck();
                        selectHacchuBunrui = $("#hacchuBunrui").val();
                        if (!vResetFlg && AUTO_SEARCH_FLG &&
                            selectHacchuBunrui !== "0" && selectHacchuBunrui !== "0999998" && selectHacchuBunrui !== "0999999") {
                            asOnClickSearchExecute(0);
                        } else {
                            aspit.closeLoadingWait();
                        }
                    },
                    function () {
                        asShowCriticalErrorMessage(CODE_DB_ERROR);
                    });
        }
    }
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (afExistsUnreflectedInput()) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "発注入力"))) {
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
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    if (isModified_meisaiForm_shokuzaiLayer) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return false;
        }
    }
    isModified_meisaiForm_shokuzaiLayer = false;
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
 * 画面遷移アクションログ出力
 *
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asTransition(vSenimoto) {
    var xMergeData = [
        {"name": "senisaki", "value": vSenimoto},
        {"name": "isModified", "value": isModified_meisaiForm ? "true" : "false"}
    ];
    aspit.ajaxJSON({
        name: "asTransition",
        url: URL_INSERT_ACTION_LOG,
        data: aspit.getFormData(null, xMergeData, null),
        success: function () {
        }
    });
}

/**
 * 明細フォームの未更新データ有無確認
 *
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function afExistsUnreflectedInput() {
    //true：未更新データあり or false：未更新データ無し
    return isModified_meisaiForm;
}

/**
 * 検索条件「使用日」変更時処理
 *
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asChangeUseDate() {
    //発注日の曜日セット処理
    useDateYMD.setWeekName();
}

/**
 * 発注分類セレクトボックスの「指定なし」項目表示制御
 *
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asHacchuBunruiSelectBoxContentsCheck() {
    var hacchuBunruiSelectBox = $("#hacchuBunrui");
    if (HACCHU_BUNRUI_CONTENT_NO_SELECT === 0 && hacchuBunruiSelectBox.find("option:not([value=0])").length > 0) {
        hacchuBunruiSelectBox.find("option[value=0]").remove();
    }
}

/**
 * 初期表示におけるパラメータ不足時の後処理
 *
 * @param vMessageBackToMenu  :メニューへ遷移時用メッセージ
 * @param vMessageWindowClose :ウィンドウ閉じる用メッセージ
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asOnErrorParameterShortness(vMessageBackToMenu, vMessageWindowClose) {
    if (aspit.isPc()) {
        if ($("#backToMenuPathExistsFlag").val() === "1") {
            alert(vMessageBackToMenu);
            //メニューへ遷移
            formBackToMenu.submit();
        } else {
            alert(vMessageWindowClose);
            //ウィンドウ閉じる
            window.close();
        }
    } else {
        alert(vMessageBackToMenu);
        var form = document.createElement("form");
        form.action = $("#backToMenuPath").val();
        form.method = "post";
        form.submit();
    }
}

/**
 * 棚卸日取得処理
 *
 * @param vLoadingWaitFlag :部門セレクト変更イベントの場合のみtrue（他のケースでは外の処理で表示制御を行う）
 *
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asGetTanaoroshiDate(vLoadingWaitFlag) {
    if (vLoadingWaitFlag) {
        //処理待ち画像を表示する。
        aspit.openLoadingWait();
    }
    //パラメータ取得
    var xMergeData = [
        {"name": "hidTenpoCD", "value": $("#tenpoCode").val()},
        {"name": "hidBumonCD", "value": $("#bumonCode").val()},
        {"name": "hidHatchuSoteibi", "value": $("#hacchuSouteiDate").val()}
    ];

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asGetTanaoroshiDate"
        , url: URL_GET_TANAOROSHI_DATE
        , data: aspit.getFormData(null, xMergeData, null)
        , success: function (json) {
            /**
             * @typedef {Object} json
             * @property {string} dayCount_Fact
             * @property {string} dayCount_Master
             * @property {string} tanaoroshiDate
             */
            if (json.resultCode === CODE_SUCCESSFUL) {
                $("#dayCount_Fact").val(json.dayCount_Fact);
                $("#dayCount_Master").val(json.dayCount_Master);
                $("#tanaoroshiDate").val(json.tanaoroshiDate);
            } else {
                asShowMainMessage(getAspitMessage(json.resultCode));
            }
        }
        , error: asSearchMeisai_error
        , complete: function () {
            if (vLoadingWaitFlag) {
                //処理待ち画像を非表示にする。
                aspit.closeLoadingWait();
            }
        }
    });
}

/**
 * 検索実行ボタン押下時処理。
 *
 * @param vIsRegistered 1:発注入力済み検索、0:通常
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asOnClickSearchExecute(vIsRegistered) {
    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);

    //入力検索条件を検証する
    if (!afValidateSearchForm()) {
        return;
    }
    if (afExistsUnreflectedInput()) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    if (aspit.isTablet()) {
        aspit.saveCookie("pagingType", $(searchForm.pagingType).filter(":checked").val());
    }
    if ($("#nouhinDateSettingFlag").val() === "true") {
        aspit.saveCookie("useDateKubun_set", $(searchForm.useDateKubun).filter(":checked").val());
    } else {
        aspit.saveCookie("useDateKubun_noSet", $(searchForm.useDateKubun).filter(":checked").val());
    }

    var hacchuBunrui = $("#hacchuBunrui");
    var shiiresaki = $("#shiiresakiAndDeliveryBumon");
    var xMergeData = [];
    //仕入先セレクトのValueを分割
    var shiiresakiCode = "0";
    var deliveryBumonCode = "0";
    switch (shiiresaki.val().substr(0, 1)) {
        case "1":
            shiiresakiCode = shiiresaki.val().substr(1, 9);
            break;
        case "2":
            deliveryBumonCode = shiiresaki.val().substr(1, 9);
    }
    //発注分類セレクトのValueを分割
    if (hacchuBunrui.val() !== "0") {
        xMergeData.push({"name": "tenGyoKubunOfHacchuBunrui", "value": hacchuBunrui.val().substr(0, 1)});
        xMergeData.push({"name": "hacchuBunruiOrderBookControlKubun", "value": hacchuBunrui.val().substr(1, 2)});
        xMergeData.push({"name": "hacchuBunruiCode", "value": hacchuBunrui.val().substr(2)});
        xMergeData.push({"name": "hacchuBunruiName", "value": hacchuBunrui.find("option:selected").text()});
    } else {
        xMergeData.push({"name": "tenGyoKubunOfHacchuBunrui", "value": "0"});
        xMergeData.push({"name": "hacchuBunruiOrderBookControlKubun", "value": "0"});
        xMergeData.push({"name": "hacchuBunruiCode", "value": "0"});
        xMergeData.push({"name": "hacchuBunruiName", "value": ""});
    }
    //仕入先セレクトのValueを分割
    xMergeData.push({"name": "shiiresakiCode", "value": shiiresakiCode});
    xMergeData.push({"name": "deliveryBumonCode", "value": deliveryBumonCode});
    //入力済検索かどうか
    xMergeData.push({"name": "isRegistered", "value": vIsRegistered});
    //発注点数量パターン名称のセット
    var hacchuAmountPatternName = $("#hacchuAmountPatternName");
    if (hacchuAmountPatternName.length) {
        hacchuAmountPatternName.val($("#hacchuAmountPattern").find("option:selected").text());
    }

    //検索実行
    asSearchMeisai(aspit.getFormData(searchForm, xMergeData, null), true);
}

/**
 * 登録ボタン押下時処理。（食材レイヤ）
 *
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asOnClickUpdateShokuzaiLayer() {
    // 入力チェック
    if (!afValidateShokuzaiForm()) {
        return;
    }
    //登録してよろしいですか？
    if (!confirm(getAspitMessage(CODE_CONFIRM_INSERT))) {
        return;
    }
    // ajaxWait画像を表示
    aspit.openLoadingWait();
    isModified_meisaiForm_shokuzaiLayer = false;

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asOnClickUpdateShokuzaiLayer",
        url: URL_UPDATE_VIEW03,
        data: aspit.getFormData(shokuzaiForm, null, null),
        /**
         * @typedef {Object} json
         * @property {string} summaryUpdateFlag
         */
        success: function (json) {
            $("#criteriaAreaShokuzaiLayer").addClass("display-none");
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    //編集フラグを立てる
                    isModified_meisaiForm = true;
                    //摘要項目内容の更新
                    var summaryTarget = $(".summary-cell").eq(parseInt($("#meisaiRowNumber").val()));
                    if (json.summaryUpdateFlag === "1") {
                        summaryTarget.text("有");
                    } else {
                        summaryTarget.text("");
                    }
                    asShowMainMessageShokuzaiLayer(getAspitMessage(CODE_INSERT_SUCCESSFUL));
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowMainMessageShokuzaiLayer(getAspitMessage(CODE_SQL_TIMEOUT));
                    break;
                default: //CODE_DB_ERROR
                    asShowMainMessageShokuzaiLayer(getAspitMessage(CODE_DB_ERROR));
            }
        },
        error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        },
        complete: function () {
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 入力検索条件を検証する。（食材レイヤ）
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function afValidateShokuzaiForm() {
    var xValidate = true;

    $(".summaryMessageInputText").each(function () {
        //クォートの除去
        $(this).val(aspit.removeQuote($(this).val()));
        //半角カンマチェック
        if ($(this).val().indexOf(",") !== -1) {
            alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_COMMA, "摘要文言"));
            $(this).trigger("focus");
            xValidate = false;
            return false;
        }
        //文字数チェック（全角30文字以内）
        if (!aspit.validateMaxLength($(this), "摘要文言", 60)) {
            xValidate = false;
            return false;
        }
    });
    //チェックOK
    return xValidate;
}

/**
 * 明細部のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asStartMeisaiPagination(vObj, vPaginatorName) {
    var xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisaiForm(false)) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            /* 明細上部もしくは下部のセレクトボックスの内容も同期する */
            if (vObj.id.indexOf("meisaiUnder_") >= 0) {
                /* 下部-->上部 */
                $("#meisai_" + vPaginatorName).val(xPrevValue);
            } else {
                /* 上部-->下部 */
                $("#meisaiUnder_" + vPaginatorName).val(xPrevValue);
            }
            vObj.trigger("blur");
        }
        return;
    }
    //表示中の明細行数を取得
    var xMergeData = [
        {"name": "meisaiRowCount", "value": $("#detailTable").find("tbody").find("tr.detail-table-row").length},
        {"name": "preLimit", "value": $("#preLimit").val()}
    ];
    aspit.openLoadingWait();
    //ページ遷移処理
    asSearchMeisai(aspit.getFormData(meisaiForm, xMergeData, vPaginatorName), false);
}

/**
 * 入力中の明細データをワークに反映する（現在ページに遷移し直す）
 *
 * @param vCallBack     ワークの更新処理後に実行するコールバック関数
 * @param vData         明細フォームデータ
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asUpdateWorkByMeisaiInput(vCallBack, vData) {
    aspit.openLoadingWait();
    //初期化フラグをtrueにする（明細初期表示で合計金額が加算されないように）
    $("#initializeFlag").val("true");

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateWorkByMeisaiInput"
        , url: URL_LOAD_VIEW02
        , data: vData
        /**
         * @typedef {Object} json
         * @property {string} searchResultCount
         */
        , success: function (json) {
            if (json.resultCode === CODE_SUCCESSFUL) {
                //データ件数を更新してコールバック処理
                $("#idView02SearchResultCount").val(json.searchResultCount);
                vCallBack();
            } else {
                //明細Div・コマンドボタンを非表示、エラーメッセージ表示
                $("#resultContainer").empty().addClass("display-none");
                $("#commandUpdate").addClass("display-none");
                asShowMainMessage(json.resultMessage);
                isModified_meisaiForm = false;
                //レイヤを全て閉じる
                aspit.closeLayer(1);
                aspit.closeLayer(2);
                aspit.closeLayer(3);
                aspit.closeLoadingWait();
            }
        }
        , error: asPreSearchMeisai_error
    });
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function afValidateSearchForm() {
    if ($("[name=useDateKubun]:checked").val() === "2") {
        //使用日・日付妥当性チェック・過去日入力不可チェック
        if (!aspit.validateDateByPrefix("useDateYMD", "使用日")) {
            return false;
        }
        var useDate = aspit.getDateByPrefix("useDateYMD");
        if (BASE_DATE > useDate) {
            alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_PAST_DATE, "使用日"));
            aspit.setFocus($("#useDateYMD_Y"));
            return false;
        }
    }

    //発注分類
    var hacchuBunrui = $("#hacchuBunrui");
    if (hacchuBunrui.val() == null) {
        alert(getAspitMessage(CODE_FOOD_NO_HACCHU_BUNRUI_USE_SHIIRESAKI, "発注入力"));
        hacchuBunrui.trigger("focus");
        return false;
    }

    //部門名・必須チェック
    if (EXIST_BUMON) {
        if (!IS_ZEN_BUMON) {
            if (!aspit.validateSelected($("#bumonCode"), "部門")) {
                return false;
            }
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
    //発注棚卸差異日数
    var hacchuAmountPattern = $("#hacchuAmountPattern");
    var intFact = parseInt($("#dayCount_Fact").val());
    var intMaster = parseInt($("#dayCount_Master").val());
    if ($("#useHacchuSupportFlag").val() === "1" && hacchuAmountPattern.val() !== "0") {
        if (intFact > intMaster) {
            if (!confirm("棚卸日と発注日に" + intFact + "日の差異があります。\n自動計算を実行してよろしいですか？")) {
                hacchuAmountPattern.trigger("focus");
                return false;
            }
        }
    }
    //チェックOK
    return true;
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @param {boolean} vUpdateFlg  :: true:更新ボタン押下時、false:ページ遷移時
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function afValidateMeisaiForm(vUpdateFlg) {
    var validateValueTextBox = $("#validateValueTextBox");
    var hacchuAmountLimit = "0";
    var floatValue = 0;

    var maxRowNumber = parseInt($("#maxRowNumber").val());
    var minRowNumber = parseInt($("#minRowNumber").val());
    var xKey_row_bumon_kowake = "";
    var xKey_row_kowake = "";

    var thisTextbox = null;
    var checkDigitType_Bumon = null;
    var checkDigitType_AddRow = null;
    var validateFlag = null;

    /*／‾‾‾‾‾‾‾‾‾‾‾‾‾‾‾[ 明細行ごとのループ ]‾‾‾‾‾‾‾‾‾‾‾‾‾‾‾＼*/
    for (var rowNo = minRowNumber; rowNo <= maxRowNumber; rowNo++) {
        //入力チェックが必要な要素か？
        validateFlag = $("#validateFlag_" + rowNo);
        if (validateFlag.val() !== "0") {
            var kowakeRowCount = $("#rowCount_" + rowNo).val();
            /*／‾‾‾‾‾‾‾‾‾‾‾‾‾‾‾[ 小分け行ごとのループ ]‾‾‾‾‾‾‾‾‾‾‾‾‾‾‾＼*/
            for (var kowakeNo = 1; kowakeNo <= kowakeRowCount; kowakeNo++) {
                xKey_row_kowake = rowNo + "_" + ("0" + kowakeNo).slice(-2);
                /*／‾‾‾‾‾‾‾‾‾‾‾‾‾‾‾[ 部門ごとのループ ]‾‾‾‾‾‾‾‾‾‾‾‾‾‾‾＼*/
                for (var bumonId = 1; bumonId <= BUMON_COUNT; bumonId++) {
                    xKey_row_bumon_kowake = rowNo + "_" + bumonId + "_" + ("0" + kowakeNo).slice(-2);
                    //部門、小分け行ごとのDiv要素
                    thisTextbox = $("#hacchuAmount_" + xKey_row_bumon_kowake);

                    //小数発注ﾌﾗｸﾞ、発注量制限数の取得（ダミー項目は値が取れないので無視）
                    checkDigitType_Bumon = $("#checkDigitType_Bumon_" + rowNo).val();
                    checkDigitType_AddRow = $("#checkDigitType_AddRow_" + rowNo).val();
                    hacchuAmountLimit = Number($("#hacchuAmountLimit_" + rowNo).val());

                    //部門指定の場合、小数発注ﾌﾗｸﾞは項目単位と部門集計単位とで厳しい方（小さい方）を利用する
                    if (!IS_ZEN_BUMON) {
                        checkDigitType_AddRow = "" + Math.min(checkDigitType_AddRow, checkDigitType_Bumon);
                    }

                    floatValue = Number(thisTextbox.val());
                    if (thisTextbox.val() !== "") {
                        //半角スペースの除去
                        $(thisTextbox).val(aspit.trim(thisTextbox.val()));
                        //判定用テキストボックスに値をセットして妥当性チェック
                        validateValueTextBox.val(thisTextbox.val());
                        if (!aspit.validateNumeric(validateValueTextBox, "発注量", 7, checkDigitType_AddRow === "1" ? 1 : 0, 0)) {
                            asCheckNGEvent(xKey_row_bumon_kowake);
                            return false;
                        }
                        //金額チェック
                        validateValueTextBox.val(Math.ceil(parseFloat(thisTextbox.val()) * parseInt($("#idView02HacchuTanka_" + rowNo).val())));
                        if (!aspit.validateNumeric(validateValueTextBox, "金額", 7, 0)) {
                            asCheckNGEvent(xKey_row_bumon_kowake);
                            return false;
                        }
                        //発注量制限数チェック
                        if (hacchuAmountLimit !== 0) {
                            //発注量制限数 <> 0 の場合、「入力数 <= WH_発注入力更新2014．発注量制限数」であること
                            if (floatValue > hacchuAmountLimit) {
                                alert("発注数量は " + hacchuAmountLimit + " 以内で入力してください");
                                asCheckNGEvent(xKey_row_bumon_kowake);
                                return false;
                            }
                        }
                    }
                }
                /*＼_______________[ 部門ごとのループ ]_______________／*/
                //全部門の場合、小分け行ブレイクごとに部門集計チェック
                if (IS_ZEN_BUMON) {
                    //部門集計チェック（判定用テキストボックスに値をセットして妥当性チェック）
                    validateValueTextBox.val(aspit.removeComma(aspit.trim($("#totalHacchuAmount_" + xKey_row_kowake).text())));
                    if (!aspit.validateNumeric(validateValueTextBox, "部門集計", 7, checkDigitType_Bumon === "1" ? 1 : 0)) {
                        //NGだった場合は入力チェック用のフラグを立ててフォーカス移動
                        asCheckNGEvent(rowNo + "_1_" + ("0" + kowakeNo).slice(-2));
                        return false;
                    }
                }
            }
            /*＼_______________[ 小分け行ごとのループ ]_______________／*/
        }
        //入力チェック完了
        validateFlag.val("0");
    }
    /*＼_______________[ 明細行ごとのループ ]_______________／*/

    //チェックOK)
    return true;
}

/**
 * 入力チェックNGのときのイベント発火処理
 *
 * @param vKey 明細行番号_部門ID_小分け行番号
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asCheckNGEvent(vKey) {
    if (aspit.isTablet()) {
        //タブレットの場合はテキストボックスではなくDiv要素
        var hacchuAmount = $("#hacchuAmount_" + vKey + "_Div");
        jQuery(window).scrollTop(hacchuAmount.offset().top - ($(window).height() / 2));
        hacchuAmount.trigger("click");
    } else {
        $("#hacchuAmount_" + vKey).trigger("focus");
    }
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vFirstSearchFlg 検索初回の場合 true , それ以外 false
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asSearchMeisai(vData, vFirstSearchFlg) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().addClass("display-none");
    $("#commandUpdate").addClass("display-none");
    asHideMainMessage();
    //初期化フラグをtrueにする（明細初期表示で合計金額が加算されないように）
    $("#initializeFlag").val("true");

    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "asSearchMeisai"
        , url: URL_LOAD_VIEW02
        , data: vData
        , success: asSearchMeisai_success(vFirstSearchFlg)
        , error: asSearchMeisai_error
        , complete: asSearchMeisai_complete
    });
}

/**
 * asSearchMeisaiの成功時処理。
 *
 * @param vFirstSearchFlg 検索初回の場合 true , それ以外 false
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asSearchMeisai_success(vFirstSearchFlg) {
    return function () {
        var resultCode = $("#resultCode").val() - 0;
        var resultMessage = $("#view02ResultMessage").val();
        if (resultCode !== CODE_SUCCESSFUL || resultMessage !== "") {
            //エラー時は変更フラグをfalseに
            isModified_meisaiForm = false;
        }
        switch (resultCode) {
            case CODE_SUCCESSFUL:
                //パラメータ不足エラー
                if ($("#parameterShortnessFlag").val() === "1") {
                    $("#mainAreaContainer").hide();
                    asOnErrorParameterShortness(getAspitMessage(CODE_FOOD_REDISPLAY_FAILED_GOTO_MENU), getAspitMessage(CODE_FOOD_REDISPLAY_FAILED_CLOSE));
                }
                //resultMessageが空でなければエラー表示
                if (resultMessage) {
                    asShowMainMessage(resultMessage);
                    return;
                }

                //明細Div・コマンドボタンを表示
                $("#resultContainer").removeClass("display-none");
                $("#commandUpdate").removeClass("display-none");

                //明細テーブルのヘッダのwidthを明細部のwidthに合わせる（positionを切り替えたときにwidthが % 指定だと変わってしまう？）
                var header = $("#detailHeaderContainer");
                var body = $("#idDetailTableArea");
                header.css({"width": body.width() + "px"});

                if (IS_ZEN_BUMON) {
                    //全部門の場合はtabIndexを変更する（parseIntの中身が空文字になることは無いのでnoinspection指定）
                    $(document).find(".text-box:not(.display-none)").each(function () {
                        //オブジェクトの現在位置を取得
                        var xCurrentPosition = afGetCurrentPosition($(this));
                        var intRowNumber = xCurrentPosition.rowNo;
                        var intAddRowNumber = xCurrentPosition.kowakeNo;
                        var intBumonId = xCurrentPosition.bumonId;
                        $(this).prop("tabIndex", intBumonId + ((intAddRowNumber - 1) * 20) + ((intRowNumber - 1) * 200));
                    });
                }

                //idInitialExistWorkAreaの中身をidInitialExistAreaに移動
                var workArea = $(".initial-exist-work-area").last();
                $("#idInitialExistArea").append(workArea.find(".initial-exist-load").html());
                workArea.html("");

                var textBox = $(".text-box");
                //発注量フォーカス時にテキスト選択（PC時のみ）
                if (aspit.isPc()) {
                    textBox.on("focus", function () {
                        $(this).trigger("select");
                    });
                }

                //先頭の発注量テキストボックスにフォーカス
                if (aspit.isPc()) {
                    textBox.eq(0).trigger("focus");
                }
                //合計金額を初期化して初期化フラグをfalseにする
                $("#initializeFlag").val("false");

                //スクロールイベント発火（ヘッダ固定表示のため）
                $(window).trigger("scroll");

                //スクロールイベント（スワイプによる読み込み）
                if (aspit.isTablet() && $("#pagingType").val() === "2" && $("#page").val() === "1") {
                    $(window).on("scroll", function () {
                        var nextPage = $("#nextPage");
                        var nextPageVal = nextPage.val();
                        //既に最終行まで読み込んでいたら処理を行わない
                        if (parseInt(nextPageVal) <= parseInt($("#maxpage").val())) {
                            var scrollBottom = jQuery(window).scrollTop() + $(window).innerHeight();
                            var scrollEventPosition = 1000;
                            var notVisibleDetailArea = $("#idNotVisibleDetailTableArea");
                            $("#page").val(nextPageVal);
                            if (scrollBottom > $(document).height() - scrollEventPosition &&
                                !notVisibleDetailArea.html().match(/loading/)) {
                                notVisibleDetailArea.html("loading");
                                var xMergeData = [{
                                    "name": "meisaiRowCount",
                                    "value": $("#detailTable").find("tbody").find("tr.detail-table-row").length
                                }];
                                //Ajax呼び出し
                                aspit.load({
                                    selector: "#idNotVisibleDetailTableArea"
                                    , name: "asSearchMeisai_success"
                                    , url: URL_LOAD_VIEW02
                                    , data: aspit.getFormData(meisaiForm, xMergeData, null)
                                    , success: function () {
                                        if (!notVisibleDetailArea.html().match(/loading/)) {
                                            var nextPage = $("#nextPage");
                                            var nextPageVal = nextPage.val();
                                            var notVisibleDetailTableArea = $("#idNotVisibleDetailTableArea");
                                            //idInitialExistAreaの更新
                                            var target = $("#idInitialExistArea");
                                            var workLoad = notVisibleDetailTableArea.find(".initial-exist-load");
                                            target.append(workLoad.html());
                                            var workInsert = notVisibleDetailTableArea.find(".initial-exist-insert");
                                            target.append(workInsert.html());
                                            var workDelete = notVisibleDetailTableArea.find(".initial-exist-delete");
                                            workDelete.find("input").each(function () {
                                                target.find("#kowakeRowArea_" + $(this).val()).remove();
                                            });
                                            notVisibleDetailTableArea.find(".initial-exist-work-area").html("");
                                            //読み込んだ明細データを表示領域に移動
                                            $("#idDetailTbody").append(notVisibleDetailArea.find(".detail-tbody").html());
                                            notVisibleDetailTableArea.html("");
                                            //ページ情報の更新
                                            $("#page").val(nextPageVal);
                                            nextPage.val(parseInt(nextPageVal) + 1);
                                            //最終行情報の更新
                                            $("#maxRowNumber").val($(".detail-table-row").length);
                                        }
                                    }
                                    , error: asSearchMeisai_error
                                    , complete: asSearchMeisai_complete
                                });
                            }
                        }
                    });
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
            //未更新データがあれば編集フラグを立てる
            isModified_meisaiForm = $("#existsInputData").val() === "1";
        }
    };
}

/**
 * 小分け行追加/削除ボタンの押下時処理
 *
 * @param targetObject クリックされたオブジェクト
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function onClickHacchuAmountButton(targetObject) {
    //現在の位置情報を取得
    var xCurrentPosition = afGetCurrentPosition(targetObject);
    //明細行エリアを取得
    var xArea_MeisaiRow = afGetArea_MeisaiRow(xCurrentPosition.rowNo);
    //発注量エリアを取得（配下に小分け追加ボタンを含む）
    var xArea_HacchuAmout = afGetAreaHacchuAmount_PerRow(xCurrentPosition.rowNo);
    //小分け行エリアを取得
    var xArea_KowakeButton = afGetAreaHacchuAmount_PerRow_PerKowake(xCurrentPosition.rowNo, xCurrentPosition.kowakeNo);

    //削除ボタン押下時の処理に使用するテキストボックスのリスト（ここでは宣言のみ）
    var textBoxList;
    //小分け追加行数を保持するhidden要素
    var rowCount = $("#rowCount_" + xCurrentPosition.rowNo);

    if (targetObject.text().match(/追加/)) {
        /*-------------------------------------------------
         * ▼ 追加ボタン押下時
         *-------------------------------------------------*/
        //追記用のテンプレート取得
        var tempHtml = aspit.trim($("#additionalRowTemplate").html());
        var tempBumonHtml = aspit.trim($("#additionalRowTemplate_Bumon").html());
        //追加行の小分け行番号取得
        var nextAddRowNumber = ("0" + (xCurrentPosition.kowakeNo + 1)).slice(-2);

        //テンプレートの ID などを書き換えて要素に追加する
        var newId_row_kowake = xCurrentPosition.rowNo + "_" + nextAddRowNumber;
        var newId_row_bumon_kowake = xCurrentPosition.rowNo + "_" + xCurrentPosition.bumonId + "_" + nextAddRowNumber;
        tempHtml = tempHtml.split("---hacchuAmountCell_id---").join(newId_row_kowake);
        tempHtml = tempHtml.split("---replaceID---").join(xCurrentPosition.rowNo + "_" + "1" + "_" + nextAddRowNumber);
        xArea_HacchuAmout.append(tempHtml);

        //追加ボタンの表示制御
        //自身を非表示
        var newObject = $("#kowakeRowArea_" + newId_row_kowake);
        targetObject.addClass("visibility-hidden");
        //追加要素の表示（10件に達したら表示しない）
        if (nextAddRowNumber === "10") {
            newObject.find(".add-button").addClass("visibility-hidden");
        }

        //削除後すぐに追加した場合、元々あった追加行のワークを更新ﾌﾗｸﾞ 0 のレコードで上書きするため、更新ﾌﾗｸﾞを 2 としておく
        $("#updateFlag_" + newId_row_bumon_kowake).val("2");
        //全部門のときは部門項目にテキストボックスを追加する
        if (IS_ZEN_BUMON) {
            tempBumonHtml = tempBumonHtml.split("---hacchuAmountCellBumonName---").join("bumon_" + newId_row_kowake);
            for (var idx = 1; idx <= BUMON_COUNT; idx++) {
                var newId_row_newBumon_newKowake = xCurrentPosition.rowNo + "_" + idx + "_" + nextAddRowNumber;
                var workBumonHtml = tempBumonHtml.split("---replaceID---").join(newId_row_newBumon_newKowake);
                //部門CDは小分け行番号 = 1 の要素から取ってくる
                workBumonHtml = workBumonHtml.split("---bumonCode---").join($("#bumonCode_" + newId_row_newBumon_newKowake.slice(0, -2) + "01").val());
                xArea_MeisaiRow.find(".hacchu-amount-data-bumon-" + idx).append(workBumonHtml);
            }
            newObject = $("div[name=bumon_" + newId_row_kowake + "]");
            //削除後すぐに追加した場合、新しい行がUPDATE対象とならないことを防ぐために更新ﾌﾗｸﾞを 2 としておく
            newObject.find(".update-flag").val("2");
        }
        //作成したテキストボックスの発注量フォーカス時にテキスト選択（PC時のみ）
        var newObjectTextBox = newObject.find(".text-box");
        if (aspit.isPc()) {
            newObjectTextBox.on("focus", function () {
                $(this).trigger("select");
            });
        }
        //追加後の小分け行数をhidden値の rowCount にセット
        rowCount.val(parseInt(rowCount.val()) + 1);
    } else {
        /*-------------------------------------------------
         * ▼ 削除ボタン押下時
         *-------------------------------------------------*/
        //確認メッセージの表示
        if (IS_ZEN_BUMON) {
            var inputValueBumon = "";
            textBoxList = $("div[name=bumon_" + xCurrentPosition.rowNo_kowakeNo + "]").find(".text-box");
            textBoxList.each(function () {
                inputValueBumon += $(this).val();
            });
            if (inputValueBumon !== "") {
                if (!confirm("入力が存在します削除してもよろしいですか。")) {
                    return;
                }
            }
        } else {
            if (xArea_KowakeButton.find(".text-box").val() !== "") {
                if (!confirm("入力が存在します削除してもよろしいですか。")) {
                    return;
                }
            }
        }
        //表示する追加ボタン要素の取得・表示
        var showAddButton = afGetShowAddButton(xCurrentPosition, xArea_HacchuAmout);
        if (showAddButton) {
            showAddButton.removeClass("visibility-hidden");
        }

        //全部門のときは部門項目のテキストボックスも削除
        if (IS_ZEN_BUMON) {
            //削除の前に合計金額などを初期化するため、0をセットしてチェンジイベント発火してから削除
            xArea_MeisaiRow.find("div[name=bumon_" + xCurrentPosition.rowNo_kowakeNo + "]").find(".text-box").val(0).trigger("change");
            xArea_MeisaiRow.find("div[name=bumon_" + xCurrentPosition.rowNo_kowakeNo + "]").remove();
        }
        //削除する小分け行より下の小分け行に対して小分け行番号を更新し、更新フラグを立てる
        xArea_MeisaiRow.find(".id-include-kowake").each(function () {
            var thisKowakeNo = parseInt($(this).prop("id").substr(-2));
            if (thisKowakeNo > xCurrentPosition.kowakeNo) {
                // name属性に小分け行番号を含んでいれば、それを更新する
                if ($(this).hasClass("name-include-kowake")) {
                    $(this).attr("name", $(this).attr("name").slice(0, -2) + ("0" + (thisKowakeNo - 1)).substr(-2));
                }
                // id属性に含まれる小分け行番号を更新する
                $(this).prop("id", $(this).prop("id").slice(0, -2) + ("0" + (thisKowakeNo - 1)).substr(-2));

                if ($(this).hasClass("update-flag")) {
                    $(this).val("1");
                }
            }
        });

        //合計金額などを初期化するため、0をセットしてチェンジイベント発火してから削除する
        xArea_KowakeButton.find(".text-box").val(0).trigger("change");
        xArea_KowakeButton.remove();
        //削除後の小分け行数をhidden値の rowCount にセット
        rowCount.val(parseInt(rowCount.val()) - 1);
    }
    //追加/削除後のオブジェクトを取得し直す
    xArea_MeisaiRow = afGetArea_MeisaiRow(xCurrentPosition.rowNo);

    if (IS_ZEN_BUMON) {
        //全部門の場合はtabIndexを変更する（parseIntの中身が空文字になることは無いのでnoinspection指定）
        xArea_MeisaiRow.find(".text-box:not(.display-none)").each(function () {
            //オブジェクトの現在位置を取得
            var xCurrentPosition = afGetCurrentPosition($(this));
            var intRowNumber = xCurrentPosition.rowNo;
            var intAddRowNumber = xCurrentPosition.kowakeNo;
            var intBumonId = xCurrentPosition.bumonId;
            $(this).prop("tabIndex", intBumonId + ((intAddRowNumber - 1) * 20) + ((intRowNumber - 1) * 200));
        });
    }
}

/**
 * asSearchMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asSearchMeisai_error(responseText, textStatus, jqXHR) {
    isModified_meisaiForm = false;
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * asSearchMeisaiのエラー時処理（更新処理の前処理のとき）。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asPreSearchMeisai_error(responseText, textStatus, jqXHR) {
    isModified_meisaiForm = false;
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    aspit.closeLoadingWait();
    aspit.closeLayer(1);
    aspit.closeLayer(2);
    aspit.closeLayer(3);
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * asSearchMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asSearchMeisai_complete(responseText, textStatus, jqXHR) {
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 検索完了時の検索条件部 常時表示項目の制御
 *
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asControlCriteriaDisplay() {
    //ひとつでも常時表示項目フラグがTrueであれば、検索条件の表示絞り込み制御を行う
    if (KEEP_DISPLAY_CRITERIA_HACCHU_BUNRUI ||
        KEEP_DISPLAY_CRITERIA_SHIIRESAKI ||
        KEEP_DISPLAY_CRITERIA_DELIVERY_PATTERN ||
        KEEP_DISPLAY_CRITERIA_DAIBUNRUI ||
        KEEP_DISPLAY_CRITERIA_CHUBUNRUI ||
        KEEP_DISPLAY_CRITERIA_SHOKUZAI_CODE ||
        KEEP_DISPLAY_CRITERIA_SHOKUZAI_NAME ||
        KEEP_DISPLAY_CRITERIA_HACCHU_POINT) {
        $("#criteriaTable").addClass("alwaysDisplayRowPartExistMode");
        $("#actionDisplayAllCriteria").removeClass("display-none");
        aspit.toggleSearchBlock(true);
        //発注日・使用日・部門名は常に表示する
        $("#criteriaRowHacchuDate").addClass("alwaysDisplayRow");
        $("#criteriaRowBumon").addClass("alwaysDisplayRow");
        $("#criteriaRowUseDate").addClass("alwaysDisplayRow");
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
    if (KEEP_DISPLAY_CRITERIA_HACCHU_POINT) {
        $("#criteriaRowHacchuPoint").addClass("alwaysDisplayRow");
    }
}

/**
 * 検索完了時の検索条件部 全項目表示ボタン押下時処理
 *
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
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
 * 食材レイヤ表示処理。
 *
 * @param vData
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asShokuzaiLayer(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    var xLayerLevel = 1;
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asShokuzaiLayer"
        , url: URL_LOAD_VIEW03
        , data: vData
        , success: function () {
            var resultMessage = $("#resultMessageShokuzaiLayer").val();
            if (resultMessage !== "") {
                //DBエラー
                asShowMainMessageShokuzaiLayer(resultMessage);
            }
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

/**
 * 使用日選択レイヤ表示処理。
 *
 * @param vData
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asSelectUseDateLayer(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    var xLayerLevel = 1;
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asSelectUseDateLayer"
        , url: URL_LOAD_VIEW04
        , data: vData
        , success: function () {
            var resultMessage = $("#resultMessageUseDateLayer").val();
            if (resultMessage !== "") {
                //DBエラー
                asShowMainMessageUseDateSelectLayer(resultMessage);
            }
            //使用日選択レイヤ更新イベント
            $(".use-date-cell.link-text").on("click", function () {
                //サーバに渡すデータの生成
                var xMergeData = [{"name": "selectDate", "value": $(this).prop("id")}];
                if ($("#idView04ShoriMode").val() === "add") {
                    $("#isUseDateAdd").val("1");
                }
                asUpdateUseDateLayer(xMergeData, xLayerLevel);
            });
            //レイヤ表示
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

/**
 * 更新処理。（使用日選択レイヤ）
 *
 * @param vMergeData
 * @param vLayerLevel
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asUpdateUseDateLayer(vMergeData, vLayerLevel) {
    //登録してよろしいですか？
    if (!confirm(getAspitMessage(CODE_CONFIRM_INSERT))) {
        return;
    }
    // ajaxWait画像を表示
    aspit.openLoadingWait();

    //Ajax呼び出し処理をコールバック用にセット
    var xCallBack = function () {
        aspit.ajaxJSON({
            name: "asUpdateUseDateLayer",
            url: URL_UPDATE_VIEW04,
            data: aspit.getFormData(useDateForm, vMergeData, null),
            success: function (json) {
                $("#useDateSelectTableArea").addClass("display-none");
                switch (json.resultCode) {
                    case CODE_SUCCESSFUL:
                        //編集フラグを立てる
                        isModified_meisaiForm = true;
                        //レイヤーを閉じる
                        aspit.closeLayer(vLayerLevel);
                        var pagingType = $("#pagingType").val();
                        var rowCount = $("#detailTable").find("tbody").find("tr.detail-table-row").length;
                        var xMergeData = [
                            {
                                "name": "meisaiRowCount",
                                "value": rowCount
                            },
                            {"name": "reloadFlag", "value": "true"}];
                        //明細再表示
                        if (aspit.isTablet() && pagingType === "2") {
                            xMergeData.push({"name": "scrollLoadFlag", "value": "true"});
                        }
                        asSearchMeisai(aspit.getFormData(meisaiForm, xMergeData, null), false);
                        break;
                    case CODE_SQL_TIMEOUT:
                        asShowMainMessageUseDateSelectLayer(getAspitMessage(CODE_SQL_TIMEOUT));
                        aspit.closeLoadingWait();
                        break;
                    default: //CODE_DB_ERROR
                        asShowMainMessageUseDateSelectLayer(getAspitMessage(CODE_DB_ERROR));
                        aspit.closeLoadingWait();
                }
            },
            error: function () {
                //Ajaxエラー
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                aspit.closeLoadingWait();
            }
        });
    };

    //入力中の明細情報をワークに反映して、使用日の更新処理を行う
    var xMergeData = [
        {"name": "meisaiRowCount", "value": $("#detailTable").find("tbody").find("tr.detail-table-row").length},
        {"name": "jsonFlag", "value": "true"}
    ];
    var xData = aspit.getFormData(meisaiForm, xMergeData, "select");
    asUpdateWorkByMeisaiInput(xCallBack, xData);
}

/**
 * コード・指定方法の変更時処理。
 *
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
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
            $shokuzaiCodeListArea.addClass("display-none");
            $shokuzaiCodeRangeArea.removeClass("display-none");
            break;
        case "2":
            //複数指定
            $(searchForm.shokuzaiCodeFrom).prop("disabled", true);
            $(searchForm.shokuzaiCodeTo).prop("disabled", true);
            $(searchForm.shokuzaiCodeList).prop("disabled", false);
            $shokuzaiCodeRangeArea.addClass("display-none");
            $shokuzaiCodeListArea.removeClass("display-none");
            break;
        case "4":
            //範囲指定
            $(searchForm.shokuzaiCodeFrom).prop("disabled", false);
            $(searchForm.shokuzaiCodeTo).prop("disabled", false);
            $(searchForm.shokuzaiCodeList).prop("disabled", true);
            $shokuzaiCodeListArea.addClass("display-none");
            $shokuzaiCodeRangeArea.removeClass("display-none");
            break;
    }
}

/**
 * 更新ボタン押下時処理。
 *
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asOnClickUpdateData() {
    //入力明細データを検証する
    if (!afValidateMeisaiForm(false)) {
        return;
    }

    //更新してよろしいですか？
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    asHideMainMessage();
    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);

    isModified_meisaiForm = false;

    //現在の明細入力内容をワークに登録して、更新処理を実行する
    var xMergeDataRowCount = [
        {"name": "meisaiRowCount", "value": $("#detailTable").find("tbody").find("tr.detail-table-row").length},
        {"name": "jsonFlag", "value": "true"}
    ];
    var xData = aspit.getFormData(meisaiForm, xMergeDataRowCount, "select");
    var xCallBack = function () {
        //データのセット
        var xMergeData = [
            {"name": "createDateTime", "value": $("#idView02CreateDateTime").val()},
            {"name": "hidZenBumonFlag", "value": $("#idView02ZenBumonFlag").val()},
            {"name": "tenpoCode", "value": $("#idView02TenpoCode").val()},
            {"name": "bumonCode", "value": $("#idView02BumonCode").val()},
            {"name": "searchResultCount", "value": $("#idView02SearchResultCount").val()}
        ];
        asUpdateData(aspit.getFormData(null, xMergeData, null));
    };
    asUpdateWorkByMeisaiInput(xCallBack, xData);
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asUpdateData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().addClass("display-none");
    $("#commandUpdate").addClass("display-none");
    asHideMainMessage();
    isModified_meisaiForm = false;

    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer",
        name: "asUpdateData",
        url: URL_UPDATE,
        data: vData,
        success: function () {
            //パラメータ不足エラー
            if ($("#parameterShortnessFlag").val() === "1") {
                $("#mainAreaContainer").hide();
                asOnErrorParameterShortness(getAspitMessage(CODE_FOOD_REDISPLAY_FAILED_GOTO_MENU), getAspitMessage(CODE_FOOD_REDISPLAY_FAILED_CLOSE));
            }
            //明細Div・コマンドボタンを表示
            $("#resultContainer").removeClass("display-none");
        },
        error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        },
        complete: function () {
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。（食材レイヤ）
 *
 * @param vMessage 指定メッセージ
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asShowMainMessageShokuzaiLayer(vMessage) {
    $("#messageTextShokuzaiLayer").html(aspit.lfToBr(vMessage));
    $("#messageContainerShokuzaiLayer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。（使用日選択レイヤ）
 *
 * @param vMessage 指定メッセージ
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asShowMainMessageUseDateSelectLayer(vMessage) {
    $("#messageTextUseDateSelectLayer").html(aspit.lfToBr(vMessage));
    $("#messageContainerUseDateSelectLayer").removeClass("display-none");
}

/**
 * 使用日区分の変更イベント
 *
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
function asChangeEventForUseDateKubun() {
    var kubun = $("[name=useDateKubun]:checked").val();
    var useDateKubun_All = $("#idUseDateKubun_All");
    var useDateKubun_Date = $("#idUseDateKubun_Date");
    var useDateKubun_Sub = $("#idUseDateKubun_Sub");
    switch (kubun) {
        case "1":
            useDateKubun_All.removeClass("display-none");
            useDateKubun_Date.addClass("display-none");
            useDateKubun_Sub.addClass("display-none");
            break;
        case "2":
            useDateKubun_All.addClass("display-none");
            useDateKubun_Date.removeClass("display-none");
            useDateKubun_Sub.addClass("display-none");
            break;
        case "3":
            useDateKubun_All.addClass("display-none");
            useDateKubun_Date.addClass("display-none");
            useDateKubun_Sub.removeClass("display-none");
    }
}

/**
 * オブジェクトの現在位置情報を取得
 */
function afGetCurrentPosition(obj) {
    var objId = obj.prop("id");
    var currentPosition = {
        "rowNo": 1,
        "bumonId": 1,
        "kowakeNo": 1,
        "rowNo_kowakeNo": 1,
        "rowNo_bumonId_kowakeNo": 1
    };

    var xTemp;
    if (obj.hasClass("number-label")) {
        //数値入力ラベル
        xTemp = obj.prop("id").split("_");
        currentPosition.rowNo = parseInt(xTemp[1]);
        currentPosition.bumonId = parseInt(xTemp[2]);
        currentPosition.kowakeNo = parseInt(xTemp[3]);
    } else if (objId.indexOf("hacchuAmount_") === 0) {
        //発注数テキストボクス
        if (IS_ZEN_BUMON) {
            xTemp = obj.parents(".hacchu-amount-cell-bumon").prop("id").split("_");
            currentPosition.rowNo = parseInt(xTemp[1]);
            currentPosition.bumonId = parseInt(xTemp[2]);
            currentPosition.kowakeNo = parseInt(xTemp[3]);
        } else {
            xTemp = obj.parents(".hacchu-amount-cell").prop("id").split("_");
            currentPosition.rowNo = parseInt(xTemp[1]);
            currentPosition.kowakeNo = parseInt(xTemp[2]);
        }
    } else if (obj.hasClass("add-button") || obj.hasClass("delete-button")) {
        //小分け行追加・削除ボタン
        xTemp = obj.parents(".hacchu-amount-cell").prop("id").split("_");
        currentPosition.rowNo = parseInt(xTemp[1]);
        currentPosition.kowakeNo = parseInt(xTemp[2]);
    }

    currentPosition.rowNo_kowakeNo = currentPosition.rowNo + "_" + ("0" + currentPosition.kowakeNo).slice(-2);
    currentPosition.rowNo_bumonId_kowakeNo = currentPosition.rowNo + "_" + currentPosition.bumonId + "_" + ("0" + currentPosition.kowakeNo).slice(-2);

    return currentPosition;
}

/**
 * 明細行エリアを取得
 */
function afGetArea_MeisaiRow(vRowNo) {
    return $("#meisaiRow_" + vRowNo);
}

/**
 * 同一行、同一小分けエリアを取得（全部門入力専用・とびとび）
 */
function afGetArea_SameRowSameKowake(vRowNo, vKowakeNo) {
    return $("div[name=bumon_" + vRowNo + "_" + ("0" + vKowakeNo).slice(-2) + "]");
}

/**
 * 『発注量』エリアを取得（全小分け）
 *   ・内部に小分け行追加、削除ボタンあり
 *   ・全部門入力の場合は『合計発注量』（テキストボックスは無し、数量表示のみ）
 */
function afGetAreaHacchuAmount_PerRow(vRowNo) {
    return $("#idTdHacchuAmount_" + vRowNo);
}

/**
 * 『発注量』エリアを取得（小分け毎）
 *   ・内部に小分け行追加、削除ボタンあり
 *   ・全部門入力の場合は『合計発注量』（テキストボックスは無し、数量表示のみ）
 */
function afGetAreaHacchuAmount_PerRow_PerKowake(vRowNo, vKowakeNo) {
    return $("#kowakeRowArea_" + vRowNo + "_" + ("0" + vKowakeNo).slice(-2));
}

/**
 * 削除ボタン押下時、追加ボタンの表示制御対象となる追加ボタン要素を取得
 *   ・押下した削除ボタンが最後の小分け行要素だった場合、その一つ上の追加ボタン要素
 *   ・上記以外の場合、小分け行が10件表示されていて追加ボタンが非表示の場合のみ、最終行の追加ボタン要素
 */
function afGetShowAddButton(vCurrentPosition, vArea_HacchuAmount) {
    //最後の小分け行要素
    var lastDiv = vArea_HacchuAmount.find(".hacchu-amount-cell").last();
    if ("kowakeRowArea_" + vCurrentPosition.rowNo_kowakeNo === lastDiv.prop("id")) {
        //最後の小分け行要素だった場合
        return lastDiv.prev().find(".add-button");
    } else {
        if (lastDiv.prop("id").slice(-2) === "10") {
            return lastDiv.find(".add-button");
        }
    }
    return null;
}
