/*以下、グローバル変数定義 */
/*global KIGYO_TENPO: false */
/*global BASE_DATE: false */
/*global TENPO_KUBUN: false */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_GET_SHOKUZAI_INFO_FOR_ADD_MEISAI: false */
/*global URL_UPDATE_TO_DEFAULT_TANKA: false */
/*global URL_UPDATE_TO_MASTER_TANKA: false */
/*global URL_UPDATE_REMARKS: false */
/*global URL_KICK_EXE_UPDATE: false */
/*global URL_WAIT_UPDATE: false */
/*global URL_LOAD_HISTORY_LAYER: false */
/*global URL_LOAD_LAYER_CHOICE_TENPO_BUMON: false */
/*global URL_LOAD_CHOICE_TENPO_BUMON_MEISAI: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global RECORD_LIMIT_COUNT: false */
/*global downloadFileForm: false */
/*global layerChoiceTenpoBumon: false */
/*global layerChoiceTenpoBumon_meisaiForm: false */


/**
 * 「食材別/店舗別出荷入力」画面用JavaScriptファイル
 *
 * @version Rev 19.4.12  No.18_044  食材別出荷入力の機能追加(s-858) 新規作成 by 吉村
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} pageLimit
 * @property {Object} criteriaKubun
 * @property {Object} perShiwakeGroup
 * @property {Object} perLocation
 * @property {Object} perDaibunrui
 * @property {Object} perDenpyoNo
 * @property {Object} perDate
 * @property {Object} dateKubun
 * @property {Object} dateMethod
 * @property {Object} targetDateFrom
 * @property {Object} targetDateTo
 * @property {Object} eigyosho
 * @property {Object} deliveryRouteGroup
 * @property {Object} deliveryRoute
 * @property {Object} shiwakeGroup
 * @property {Object} location
 * @property {Object} kigyo
 * @property {Object} shiiresakiShokuzai
 * @property {Object} daibunrui
 * @property {Object} chubunrui
 * @property {Object} shokuzaiCodeFrom
 * @property {Object} shokuzaiCodeTo
 * @property {Object} shokuzaiCodeList
 * @property {Object} shokuzaiCodeMethod
 * @property {Object} shokuzaiName
 * @property {Object} kikaku
 * @property {Object} futeikan
 * @property {Object} denpyoMeisaiInputTargetRequired
 * @property {Object} denpyoMeisaiInputTargetOptional
 * @property {Object} tenpo
 * @property {Object} bumon
 * @property {Object} kamoku
 * @property {Object} shiiresakiDeliveryPattern
 * @property {Object} denpyoNoKubun
 * @property {Object} denpyoNoFrom
 * @property {Object} denpyoNoTo
 * @property {Object} denpyoNoList
 * @property {Object} denpyoNoMethod
 * @property {Object} shukkaFixedFilter
 * @property {Object} remarks
 */

/**
 * 明細フォームの要素定義
 *
 * @typedef {Object} meisaiForm
 * @property {Object} page
 * @property {Object} limit
 * @property {Object} detailCount
 */

/**
 * 店舗部門選択レイヤフォームの要素定義
 *
 * @typedef {Object} layerChoiceTenpoBumon
 * @property {Object} choice
 * @property {Object} tenpoCodeFrom
 * @property {Object} tenpoCodeTo
 * @property {Object} tenpoName
 * @property {Object} bumonCodeFrom
 * @property {Object} bumonCodeTo
 * @property {Object} bumonName
 */

/**
 * ファイルダウンロードフォームの要素定義
 *
 * @typedef {Object} downloadFileForm
 * @property {Object} sourceType
 * @property {Object} shoriId
 */

//DateObj
var targetDateFrom;
var targetDateTo;
//編集フラグ
var isModified_meisaiForm;
//ページングフラグ
var pagingFlag;
//セレクトボックス用のDeferredインタフェース
var dfd_eigyosho;
var dfd_deliveryRouteGroup;
var dfd_deliveryRoute;
var dfd_shiwakeGroup;
var dfd_location;
var dfd_kigyo;
var dfd_daibunrui;
var dfd_chubunrui;
var dfd_tenpo;
var dfd_bumon;
var dfd_kamoku;
var dfd_shiiresakiDeliveryPattern;
//Deferredインタフェースの組み合わせのDeferredインタフェース
var dfd_onchange_kigyo;
var dfd_onchange_eigyosho;
//明細帳の追加処理用の食材情報
var shokuzaiInfoForAddMeisai = null;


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
            case "commandKickExeUpdate":
                //更新（コマンドリスト）
                asOnClick_kickExeUpdate();
                break;
            case "commandGotoTjf040":
                //未出荷一覧（コマンドリスト）
                asOnClick_gotoTjf040();
                break;
            case "commandGotoTjf050":
                //出荷確定一覧（コマンドリスト）
                asOnClick_gotoTjf050();
                break;
            case "commandGotoTjr080":
                //納品明細書（コマンドリスト）
                asOnClick_gotoTjr080();
                break;
            case "commandGotoTjf060Standard":
                //伝票登録（コマンドリスト）
                asOnClick_gotoTjf060(0);
                break;
            case "commandGotoTjf060Henpin":
                //返品伝票登録（コマンドリスト）
                asOnClick_gotoTjf060(1);
                break;
            case "commandLoadHistoryLayer":
                //実行履歴（コマンドリスト）
                asOnClick_loadHistoryLayer();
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
            case "actionClearShiiresakiShokuzai":
                //クリア（抽出条件コンテンツ）
                $("#shiiresakiShokuzai").val("");
                $("#shiiresakiShokuzaiName").empty();
                break;
            case "img_targetDateFrom_calender":
                //日付指定(From)（抽出条件コンテンツ・カレンダー）
                targetDateFrom.openCalendar();
                break;
            case "img_targetDateTo_calender":
                //日付指定(To)（抽出条件コンテンツ・カレンダー）
                targetDateTo.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_loadMeisai();
                break;
            case "actionAddMeisai":
                //明細追加（明細部）
                asOnClick_addMeisai(this);
                break;
            case "actionUpdateTanka_page":
                //マスタ単価反映（ページ内）
                asOnClick_updateToMasterTanka_Page();
                break;
            case "actionUpdateTanka_all":
                //マスタ単価反映（全ページ）
                asOnClick_updateToMasterTanka();
                break;
            case "actionModifyRemarks_page":
                //ページ内一括反映
                asOnClick_updateRemarks_Page();
                break;
            case "actionModifyRemarks_all":
                //全ページ一括反映
                asOnClick_updateRemarks();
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
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.check").prop("checked", true);
                break;
            case "loadMeisai_toggleOff":
            case "loadMeisai_bottom_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.check").prop("checked", false);
                break;
            case "loadLayerChoiceTenpoBumon_actionSearch":
                //検索（店舗部門選択レイヤ）
                asOnClick_loadChoiceTenpoBumonMeisai();
                break;
            case "loadLayerChoiceTenpoBumon_actionClearCriteria":
                //クリア（店舗部門選択レイヤ）
                layerChoiceTenpoBumon.reset();
                break;
            case "loadChoiceTenpoBumonMeisai_first":
                //ページネーション処理（店舗部門選択レイヤ）
                asStartPagination_loadChoiceTenpoBumonMeisai(this, "first");
                break;
            case "loadChoiceTenpoBumonMeisai_prev":
                //ページネーション処理（店舗部門選択レイヤ）
                asStartPagination_loadChoiceTenpoBumonMeisai(this, "prev");
                break;
            case "loadChoiceTenpoBumonMeisai_next":
                //ページネーション処理（店舗部門選択レイヤ）
                asStartPagination_loadChoiceTenpoBumonMeisai(this, "next");
                break;
            case "loadChoiceTenpoBumonMeisai_last":
                //ページネーション処理（店舗部門選択レイヤ）
                asStartPagination_loadChoiceTenpoBumonMeisai(this, "last");
                break;
            default:
                if ($(this).hasClass("action-add-tenpo-bumon")) {
                    asOnClick_Add_TenpoBumon(this);
                } else if ($(this).hasClass("action-add-tenpo")) {
                    asOnClick_Add_Tenpo(this);
                } else if ($(this).hasClass("action-add-bumon")) {
                    asOnClick_Add_Bumon(this);
                } else if ($(this).hasClass("action-delete-row")) {
                    asOnClick_DeleteRow(this);
                } else if ($(this).hasClass("action-add-henpin")) {
                    asOnClick_addHenpinRow(this);
                } else if ($(this).hasClass("description-question-icon")) {
                    aspit.openLayerByContainerAndBackground($("#description_questionIcon"), $("#layerLevel3Background"));
                }
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * DateObj取得
     */
    targetDateFrom = aspit.getDateObj("targetDateFrom", "納品日(From)", "", MIN_YEAR, MAX_YEAR);
    targetDateTo = aspit.getDateObj("targetDateTo", "納品日(To)", "", MIN_YEAR, MAX_YEAR);
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    var eigyoshoSpecificCriteriaFactory = function () {
        var eigyoshoCode = "";
        var $eigyosho = $("#eigyosho:enabled");
        if ($eigyosho.length) {
            eigyoshoCode = $eigyosho.val();
        }
        return {
            "eigyoshoCode": eigyoshoCode
        };
    };

    //・営業所
    var $eigyosho = $("#eigyosho:enabled");
    if ($eigyosho.length) {
        var eigyoshoCriteriaFactory = function () {
            //「0:営業所未設定」を追加＆企業店舗選択の指定マスタを参照して企業店舗が必須
            return {
                "appendZeroValue": 1,
                "kigyoTenpoMode": "2"
            };
        };
        dfd_eigyosho = aspit.createSelectboxDeferred("eigyosho", "#eigyosho", "code", "name", eigyoshoCriteriaFactory, "0");
    } else {
        dfd_eigyosho = aspit.createDummyDeferred();
    }

    //・配送ルートグループ
    var $deliveryRouteGroup = $("#deliveryRouteGroup:enabled");
    if ($deliveryRouteGroup.length) {
        dfd_deliveryRouteGroup = aspit.createSelectboxDeferred("deliveryRouteGroup", "#deliveryRouteGroup", "code", "name", eigyoshoSpecificCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての配送ルートグループ"
        }], [{
            value: "99999",
            text: "未設定"
        }]);
    } else {
        dfd_deliveryRouteGroup = aspit.createDummyDeferred();
    }

    //・配送ルート
    if ($("#deliveryRoute:enabled").length) {
        var deliveryRouteCriteriaFactory = function () {
            var eigyoshoCode = "";
            if ($eigyosho.length) {
                eigyoshoCode = $eigyosho.val();
            }
            var deliveryRouteGroupCode = "0";
            if ($deliveryRouteGroup.length) {
                deliveryRouteGroupCode = $deliveryRouteGroup.val();
            }
            var fixOnly = deliveryRouteGroupCode === "0";
            var preDataValue;
            var postDataValue;
            if (fixOnly) {
                preDataValue = [{
                    value: "0",
                    text: "全ての配送ルート"
                }];
                postDataValue = [];
            } else {
                preDataValue = [];
                postDataValue = [{
                    value: "99999",
                    text: "配送ルート未設定店舗"
                }];
            }
            return {
                "eigyoshoCode": eigyoshoCode,
                "deliveryRouteGroupCode": deliveryRouteGroupCode,
                "fixOnly": fixOnly,
                "preDataValue": preDataValue,
                "postDataValue": postDataValue
            };
        };
        dfd_deliveryRoute = aspit.createSelectboxDeferred("deliveryRoute", "#deliveryRoute", "code", "name", deliveryRouteCriteriaFactory, "0");
    } else {
        dfd_deliveryRoute = aspit.createDummyDeferred();
    }

    //・仕分グループ
    if ($("#shiwakeGroup:enabled").length) {
        dfd_shiwakeGroup = aspit.createSelectboxDeferred("shiwakeGroup", "#shiwakeGroup", "pkey", "name", eigyoshoSpecificCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての仕分グループ"
        }]);
    } else {
        dfd_shiwakeGroup = aspit.createDummyDeferred();
    }

    //・ロケーション
    if ($("#location:enabled").length) {
        dfd_location = aspit.createSelectboxDeferred("location", "#location", "code", "name", eigyoshoSpecificCriteriaFactory, "0", false, [{
            value: "0",
            text: "全てのロケーション"
        }]);
    } else {
        dfd_location = aspit.createDummyDeferred();
    }

    //・企業
    var kigyoCriteriaFactory = function () {
        var eigyoshoCode = "";
        var $eigyosho = $("#eigyosho:enabled");
        if ($eigyosho.length) {
            eigyoshoCode = $eigyosho.val();
        }
        return {
            "eigyoshoCode": eigyoshoCode,
            "excludeSoftMerit": 1
        };
    };
    dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory);

    //・食材大分類
    var daibunruiCriteriaFactory = function () {
        var eigyoshoCode = "";
        var $eigyosho = $("#eigyosho:enabled");
        if ($eigyosho.length) {
            eigyoshoCode = $eigyosho.val();
        }
        var kigyoCode = $("#kigyo").val();
        return {
            "eigyoshoCode": eigyoshoCode,
            "kigyoCode": kigyoCode
        };
    };
    dfd_daibunrui = aspit.createSelectboxDeferred("daibunrui", "#daibunrui", "code", "name", daibunruiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての大分類"
    }]);

    //・食材中分類
    var chubunruiCriteriaFactory = function () {
        var eigyoshoCode = "";
        var $eigyosho = $("#eigyosho:enabled");
        if ($eigyosho.length) {
            eigyoshoCode = $eigyosho.val();
        }
        var kigyoCode = $("#kigyo").val();
        var daibunruiCode = $("#daibunrui").val();
        return {
            "eigyoshoCode": eigyoshoCode,
            "kigyoCode": kigyoCode,
            "daibunruiCode": daibunruiCode,
            "fixOnly": (daibunruiCode === "0")
        };
    };
    dfd_chubunrui = aspit.createSelectboxDeferred("chubunrui", "#chubunrui", "code", "name", chubunruiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての中分類"
    }]);

    //・店舗
    var tenpoCriteriaFactory = function () {
        var eigyoshoCode = "";
        var $eigyosho = $("#eigyosho:enabled");
        if ($eigyosho.length) {
            eigyoshoCode = $eigyosho.val();
        }
        var kigyoCode = $("#kigyo").val();
        return {
            "eigyoshoCode": eigyoshoCode,
            "kigyoCode": kigyoCode
        };
    };
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "code", "name", tenpoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての店舗"
    }]);

    //・部門
    var bumonCriteriaFactory = function () {
        var eigyoshoCode = "";
        var $eigyosho = $("#eigyosho:enabled");
        if ($eigyosho.length) {
            eigyoshoCode = $eigyosho.val();
        }
        var kigyoCode = $("#kigyo").val();
        var tenpoCode = $("#tenpo").val();
        return {
            "eigyoshoCode": eigyoshoCode,
            "kigyoCode": kigyoCode,
            "tenpoCode": tenpoCode,
            "fixOnly": (tenpoCode === "0")
        };
    };
    dfd_bumon = aspit.createSelectboxDeferred("bumon", "#bumon", "code", "name", bumonCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての部門"
    }]);

    //・科目
    var kamokuCriteriaFactory = function () {
        var eigyoshoCode = "";
        var $eigyosho = $("#eigyosho:enabled");
        if ($eigyosho.length) {
            eigyoshoCode = $eigyosho.val();
        }
        var kigyoCode = $("#kigyo").val();
        return {
            "eigyoshoCode": eigyoshoCode,
            "kigyoCode": kigyoCode,
            "summaryKubun": "9",     // 集計区分：全て
            "costKubun": "9",        // 経費区分：全て
            "displayGyomuKubun": "9" // 表示業務区分：全て
        };
    };
    dfd_kamoku = aspit.createSelectboxDeferred("kamoku", "#kamoku", "code", "name", kamokuCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての科目"
    }]);

    //・配送パターン
    var shiiresakiDeliveryPatternCriteriaFactory = function () {
        var eigyoshoCode = "";
        var $eigyosho = $("#eigyosho:enabled");
        if ($eigyosho.length) {
            eigyoshoCode = $eigyosho.val();
        }
        var kigyoCode = $("#kigyo").val();
        return {
            "eigyoshoCode": eigyoshoCode,
            "kigyoCode": kigyoCode
        };
    };
    dfd_shiiresakiDeliveryPattern = aspit.createSelectboxDeferred("shiiresakiDeliveryPattern", "#shiiresakiDeliveryPattern", "code", "name", shiiresakiDeliveryPatternCriteriaFactory, "", false,
        [{
            value: "",
            text: "全ての配送パターン"
        }]
    );

    /*--------------------
     * セレクトボックス連動設定
     *
     * 営業所
     *   ＝＞配送ルートグループ
     *        ＝＞配送ルート
     *   ＝＞仕分グループ
     *   ＝＞ロケーション
     *   ＝＞企業
     *        ＝＞食材大分類
     *             ＝＞食材中分類
     *        ＝＞店舗
     *             ＝＞部門
     *        ＝＞科目
     *        ＝＞配送パターン
     */
    dfd_onchange_kigyo = function () {
        return jQuery.when(
            dfd_daibunrui().then(dfd_chubunrui)
            , dfd_tenpo().then(dfd_bumon)
            , dfd_kamoku()
            , dfd_shiiresakiDeliveryPattern()
            , (function () {
                $("#shiiresakiShokuzai").val("");
                $("#shiiresakiShokuzaiName").empty();
            })()
        );
    };
    dfd_onchange_eigyosho = function () {
        return jQuery.when(
            dfd_deliveryRouteGroup().then(dfd_deliveryRoute)
            , dfd_shiwakeGroup()
            , dfd_location()
            , dfd_kigyo().then(dfd_onchange_kigyo)
        );
    };
    //・営業所セレクトの変更イベント＝＞配送ルートグループ＆仕分グループ＆ロケーション＆企業
    if ($eigyosho.length) {
        $(document).on("change", "#eigyosho", dfd_onchange_eigyosho);
    }

    //・配送ルートグループセレクトの変更イベント＝＞配送ルート
    if ($deliveryRouteGroup.length) {
        $(document).on("change", "#deliveryRouteGroup", function () {
            dfd_deliveryRoute();
        });
    }

    //・企業セレクトの変更イベント＝＞食材大分類＆店舗＆科目＆配送パターン
    $(document).on("change", "#kigyo", dfd_onchange_kigyo);

    //・食材大分類セレクトの変更イベント＝＞食材中分類
    $(document).on("change", "#daibunrui", function () {
        dfd_chubunrui();
    });

    //・店舗セレクトの変更イベント＝＞部門
    $(document).on("change", "#tenpo", function () {
        dfd_bumon();
    });

    /*--------------------
     * 検索レイヤ表示用
     */
    //・企業
    aspit.addSearchLayer("kigyo", "#kigyoSearchContainer", 1, "#kigyo", "code", "name", kigyoCriteriaFactory);
    //・仕入先食材
    aspit.addTextSearchLayer("shiiresakiShokuzai", "#shiiresakiShokuzaiSearchContainer", 1, "#shiiresakiShokuzai", "#shiiresakiShokuzaiName", function () {
        var eigyoshoCode = "";
        var $eigyosho = $("#eigyosho:enabled");
        if ($eigyosho.length) {
            eigyoshoCode = $eigyosho.val();
        }
        var kigyoCode = $("#kigyo").val() - 0;
        var deliveryPatternCode = $("#shiiresakiDeliveryPattern").val();
        var deliveryPatternName = $("#shiiresakiDeliveryPattern>option:selected").text();
        return {
            "eigyoshoCode": eigyoshoCode,
            "kigyoCode": kigyoCode,
            "deliveryPatternFixed": deliveryPatternCode > "",
            "deliveryPatternCode": deliveryPatternCode,
            "deliveryPatternName": deliveryPatternName,
            "labelType": "codeNameKikaku"
        };
    });
    //・店舗
    aspit.addSearchLayer("tenpo", "#tenpoSearchContainer", 1, "#tenpo", "code", "name", tenpoCriteriaFactory);


    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：検索条件
    $(document).on("change", "#searchForm input[name=criteriaKubun]", asChangeCriteriaKubun);
    //検索フォーム：日付指定・区分
    $(document).on("change", "#searchForm input[name=dateKubun]", asChangeDateKubun);
    //検索フォーム：日付指定・範囲
    $(document).on("change", "#searchForm input[name=dateMethod]", asChangeDateMethod);
    //検索フォーム：日付指定・From～To
    $(document).on("change", "#targetDateFrom_Y, #targetDateFrom_M, #targetDateFrom_D", targetDateFrom.setWeekName);
    $(document).on("change", "#targetDateTo_Y, #targetDateTo_M, #targetDateTo_D", targetDateTo.setWeekName);
    //検索フォーム：＜食材の絞込条件＞
    $(document).on("click", "#cellGroupingCriteria_Shokuzai", asToggleRowGroup_Shokuzai);
    //検索フォーム：＜店舗(部門)の絞込条件＞
    $(document).on("click", "#cellGroupingCriteria_Tenpo", asToggleRowGroup_Tenpo);
    //検索フォーム：＜伝票ヘッダの絞込条件＞
    $(document).on("click", "#cellGroupingCriteria_DenpyoHeader", asToggleRowGroup_DenpyoHeader);
    //検索フォーム：＜伝票明細の絞込条件＞
    $(document).on("click", "#cellGroupingCriteria_DenpyoMeisai", asToggleRowGroup_DenpyoMeisai);
    //検索フォーム：食材コード・指定方法
    $(document).on("change", "#searchForm input[name=shokuzaiCodeMethod]", asChangeShokuzaiCodeMethod);
    //検索フォーム：伝票番号・指定方法
    $(document).on("change", "#searchForm input[name=denpyoNoMethod]", asChangeDenpyoNoMethod);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit, #loadMeisai_bottom_page, #loadMeisai_bottom_limit", function () {
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit, #loadMeisai_bottom_page, #loadMeisai_bottom_limit", function () {
        this.prevValue = this.value;
    });
    //明細部：単価を修正するチェックボックスの押下時イベント
    $(document).on("change", "#toggleModifyTanka", function () {
        var checked = this.checked;
        if (!checked) {
            if (!confirm("元の単価情報に戻りますが、よろしいですか？")) {
                this.checked = true;
                return;
            } else {
                as_updateToDefaultTanka();
            }
        }
        var $detailTable = $("#detailTable_loadMeisai");
        $detailTable.find("input.honbu-tanka").each(function () {
            asToggleModifyTanka($(this), $("#labelTanka_" + $(this).data("rowIndex")), checked);
        });
        $detailTable.find("input.tenpo-tanka").each(function () {
            asToggleModifyTanka($(this), $("#labelTenpoTanka_" + $(this).data("rowIndex")), checked);
        });
        $detailTable.find("input.honbu-tanka-add").each(function () {
            asToggleModifyTanka($(this), $("#labelTankaAdd_" + $(this).data("addIndex")), checked);
        });
        $detailTable.find("input.tenpo-tanka-add").each(function () {
            asToggleModifyTanka($(this), $("#labelTenpoTankaAdd_" + $(this).data("addIndex")), checked);
        });
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", function () {
        isModified_meisaiForm = true;
    });

    //明細部フォーム：出荷数量
    $(document).on("change", "#meisaiForm input.shukka-amount", function () {
        var rowIndex = $(this).data("rowIndex");
        asModifyHonbuKingaku($("#tanka_" + rowIndex), $(this), $("#kingaku_" + rowIndex));
        asModifyTenpoKingaku($("#tenpoTanka_" + rowIndex), $(this), $("#tenpoKingaku_" + rowIndex));
        asModifyShukkaTotalAmount();
    });

    //明細部フォーム：出荷数量（追加）
    $(document).on("change", "#meisaiForm input.shukka-amount-add", function () {
        var addIndex = $(this).data("addIndex");
        asModifyHonbuKingaku($("#tanka_add_" + addIndex), $(this), $("#kingaku_add_" + addIndex));
        asModifyTenpoKingaku($("#tenpoTanka_add_" + addIndex), $(this), $("#tenpoKingaku_add_" + addIndex));
        asModifyShukkaTotalAmount();
    });

    //明細部フォーム：本部単価
    $(document).on("change", "#meisaiForm input.honbu-tanka", function () {
        var rowIndex = $(this).data("rowIndex");
        var $tenpoTanka = $("#tenpoTanka_" + rowIndex);
        var $shukkaAmount = $("#shukkaAmount_" + rowIndex);
        asModifyTenpoTanka($(this), $tenpoTanka);
        asModifyDiff($(this), $tenpoTanka, $("#diff_" + rowIndex));
        asModifyHonbuKingaku($(this), $shukkaAmount, $("#kingaku_" + rowIndex));
        asModifyTenpoKingaku($(this), $shukkaAmount, $("#tenpoKingaku_" + rowIndex));
    });

    //明細部フォーム：本部単価（追加）
    $(document).on("change", "#meisaiForm input.honbu-tanka-add", function () {
        var addIndex = $(this).data("addIndex");
        var $tenpoTanka = $("#tenpoTanka_add_" + addIndex);
        var $shukkaAmount = $("#shukkaAmount_add_" + addIndex);
        asModifyTenpoTanka($(this), $tenpoTanka);
        asModifyDiff($(this), $tenpoTanka, $("#diff_add_" + addIndex));
        asModifyHonbuKingaku($(this), $shukkaAmount, $("#kingaku_add_" + addIndex));
        asModifyTenpoKingaku($(this), $shukkaAmount, $("#tenpoKingaku_add_" + addIndex));
    });

    //明細部フォーム：店舗単価
    $(document).on("change", "#meisaiForm input.tenpo-tanka", function () {
        var rowIndex = $(this).data("rowIndex");
        asModifyDiff($("#tanka_" + rowIndex), $(this), $("#diff_" + rowIndex));
        asModifyTenpoKingaku($(this), $("#shukkaAmount_" + rowIndex), $("#tenpoKingaku_" + rowIndex));
    });

    //明細部フォーム：店舗単価（追加）
    $(document).on("change", "#meisaiForm input.tenpo-tanka-add", function () {
        var addIndex = $(this).data("addIndex");
        asModifyDiff($("#tanka_add_" + addIndex), $(this), $("#diff_add_" + addIndex));
        asModifyTenpoKingaku($(this), $("#shukkaAmount_add_" + addIndex), $("#tenpoKingaku_add_" + addIndex));
    });

    //明細部フォーム：明細備考
    $(document).on("change", "#meisaiForm input.remarks, #meisaiForm input.remarks-add", function () {
        asOnChange_remarks(this);
    });

    /*--------------------
     * 店舗部門選択レイヤイベント割り当て
     */
    //店舗部門選択レイヤ：ページ指定<select>の変更イベント
    $(document).on("change", "#loadChoiceTenpoBumonMeisai_page", function () {
        asStartPagination_loadChoiceTenpoBumonMeisai(this, this.name);
    });
    //店舗部門選択レイヤ：ページ指定<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadChoiceTenpoBumonMeisai_page", function () {
        this.prevValue = this.value;
    });

    /*--------------------
     * 履歴レイヤイベント割り当て
     */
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
        $("#shiiresakiShokuzai").val("");
        $("#shiiresakiShokuzaiName").empty();
    }
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    $(searchForm.criteriaKubun).val([aspit.loadCookie("criteriaKubun", 1)]);
    //表示制御
    asToggleSearchBlock(true);
    asChangeCriteriaKubun();
    asChangeDateKubun();
    targetDateFrom.setWeekName();
    targetDateTo.setWeekName();
    asChangeShokuzaiCodeMethod();
    asChangeDenpyoNoMethod();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandGotoTjf040,#commandGotoTjf050,#commandGotoTjr080,#commandGotoTjf060Standard,#commandGotoTjf060Henpin,#commandLoadHistoryLayer").removeClass("display-none");
        //伝票ヘッダの絞込条件・伝票明細の絞込条件は初期閉じておく
        asToggleRowGroup_DenpyoHeader(false);
        asToggleRowGroup_DenpyoMeisai(false);
    }
    //セレクトボックス初期化処理
    dfd_eigyosho()
        .then(dfd_onchange_eigyosho)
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "食材別/店舗別出荷入力"))) {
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
 * @param {number} vLayerLevel レイヤ階層値。１～３。
 * @returns {boolean} レイヤを非表示にする場合true、false時は中断
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    if (pagingFlag && vLayerLevel === 1) {
        as_loadMeisai(aspit.getFormData(meisaiForm, null, "first"));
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
    //固定見出しを再作成
    FixedMidashi.create();
}

/**
 * 検索条件の変更時処理。
 */
function asChangeCriteriaKubun() {
    $("#perShiwakeGroup, #perLocation, #perDaibunrui, #perDenpyoNo, #perDate").prop("disabled", true);
    switch ($(searchForm.criteriaKubun).filter(":checked").val()) {
        case "1":
            asToggleRowGroup_Shokuzai(true);
            asToggleRowGroup_Tenpo(false);
            break;
        case "2":
            $("#perShiwakeGroup, #perLocation, #perDaibunrui").prop("disabled", false);
            asToggleRowGroup_Shokuzai(true);
            asToggleRowGroup_Tenpo(false);
            break;
        case "3":
            $("#perShiwakeGroup, #perLocation, #perDaibunrui, #perDenpyoNo").prop("disabled", false);
            asToggleRowGroup_Shokuzai(false);
            asToggleRowGroup_Tenpo(true);
            break;
    }
    asChangeDateMethod();
}

/**
 * 日付指定・区分の変更時処理。
 */
function asChangeDateKubun() {
    switch ($(searchForm.dateKubun).filter(":checked").val()) {
        case "1":
            //受注日指定
            targetDateFrom.name = "受注日(From)";
            targetDateTo.name = "受注日(To)";
            break;
        case "2":
            //納品日指定
            targetDateFrom.name = "納品日(From)";
            targetDateTo.name = "納品日(To)";
            break;
        case "3":
            //ピッキング日指定
            targetDateFrom.name = "ピッキング日(From)";
            targetDateTo.name = "ピッキング日(To)";
            break;
    }
}

/**
 * 日付指定・範囲の変更時処理。
 */
function asChangeDateMethod() {
    var $perDate = $("#perDate");
    var $targetDateToArea = $("#targetDateToArea");
    switch ($(searchForm.dateMethod).filter(":checked").val()) {
        case "1":
            //単日指定
            $perDate.prop("disabled", true);
            $targetDateToArea.addClass("display-none");
            break;
        case "4":
            //範囲指定
            $perDate.prop("disabled", false);
            $targetDateToArea.removeClass("display-none");
            break;
    }
}

/**
 * 食材の絞込条件の表示切替処理。
 *
 * @param {boolean} [vFlg] true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleRowGroup_Shokuzai(vFlg) {
    var $target = $("tr.row-criteria-shokuzai");
    asToggleTargetRowGroup($target, "criteriaShokuzai", vFlg);
    var criteriaKubun = $(searchForm.criteriaKubun).filter(":checked").val();
    $target.not("tr.row-criteria-kubun-" + criteriaKubun).addClass("display-none");
}

/**
 * 店舗(部門)の絞込条件の表示切替処理。
 *
 * @param {boolean} [vFlg] true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleRowGroup_Tenpo(vFlg) {
    asToggleTargetRowGroup($("tr.row-criteria-tenpo"), "criteriaTenpo", vFlg);
}

/**
 * 伝票ヘッダの絞込条件の表示切替処理。
 *
 * @param {boolean} [vFlg] true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleRowGroup_DenpyoHeader(vFlg) {
    asToggleTargetRowGroup($("tr.row-criteria-denpyo-header"), "criteriaDenpyoHeader", vFlg);
}

/**
 * 伝票明細の絞込条件の表示切替処理。
 *
 * @param {boolean} [vFlg] true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleRowGroup_DenpyoMeisai(vFlg) {
    asToggleTargetRowGroup($("tr.row-criteria-denpyo-meisai"), "criteriaDenpyoMeisai", vFlg);
}


/**
 * 絞込条件行の表示切替処理。
 *
 * @param {object}  $target
 * @param {string}  iconPrefix アイコンのプレフィックス
 * @param {boolean} [vFlg]     true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleTargetRowGroup($target, iconPrefix, vFlg) {
    var xSwitch;
    if (typeof vFlg === "boolean") {
        xSwitch = vFlg;
    } else {
        xSwitch = $("#" + iconPrefix + "_on").hasClass("display-none");
    }
    //検索部の表示を切り替え
    if (xSwitch) {
        $target.removeClass("display-none");
        $("#" + iconPrefix + "_on").removeClass("display-none");
        $("#" + iconPrefix + "_off").addClass("display-none");
    } else {
        $target.addClass("display-none");
        $("#" + iconPrefix + "_on").addClass("display-none");
        $("#" + iconPrefix + "_off").removeClass("display-none");
    }
    //固定見出しを再作成
    FixedMidashi.create();
}

/**
 * 食材コード・指定方法の変更時処理。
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
 * 伝票番号・指定方法の変更時処理。
 */
function asChangeDenpyoNoMethod() {
    var $denpyoNoRangeArea = $("#denpyoNoRangeArea");
    var $denpyoNoListArea = $("#denpyoNoListArea");
    switch ($(searchForm.denpyoNoMethod).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.denpyoNoFrom).prop("disabled", false);
            $(searchForm.denpyoNoTo).prop("disabled", true);
            $(searchForm.denpyoNoList).prop("disabled", true);
            $denpyoNoListArea.hide();
            $denpyoNoRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.denpyoNoFrom).prop("disabled", true);
            $(searchForm.denpyoNoTo).prop("disabled", true);
            $(searchForm.denpyoNoList).prop("disabled", false);
            $denpyoNoRangeArea.hide();
            $denpyoNoListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.denpyoNoFrom).prop("disabled", false);
            $(searchForm.denpyoNoTo).prop("disabled", false);
            $(searchForm.denpyoNoList).prop("disabled", true);
            $denpyoNoListArea.hide();
            $denpyoNoRangeArea.show();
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
    shokuzaiInfoForAddMeisai = null;

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("criteriaKubun", $(searchForm.criteriaKubun).filter(":checked").val());

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    var denpyoNoMethod = $(searchForm.denpyoNoMethod).filter(":checked").val();
    var $denpyoNoFrom = $(searchForm.denpyoNoFrom);
    var $denpyoNoTo = $(searchForm.denpyoNoTo);
    var $denpyoNoList = $(searchForm.denpyoNoList);
    var xIdx, xTempValue, xArray;

    //日付指定：日付妥当性チェック・大小比較チェック・範囲チェック（１か月）
    switch ($(searchForm.dateMethod).filter(":checked").val()) {
        case "1":
            //単日指定
            if (!aspit.validateDateByPrefix("targetDateFrom", "日付指定(開始)", true)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateDateByPrefix("targetDateFrom", "日付指定(開始)", true)) {
                return false;
            }
            if (!aspit.validateDateByPrefix("targetDateTo", "日付指定(終了)", true)) {
                return false;
            }
            if (!aspit.validateCompareDateByPrefix("targetDateFrom", "targetDateTo", "日付指定")) {
                return false;
            }
            if (!aspit.validateRangeDateByPrefix("targetDateFrom", "targetDateTo", 1, "months", "日付指定")) {
                return false;
            }
            break;
    }

    if ($(searchForm.criteriaKubun).filter(":checked").val() === "1") {
        //食材指定・必須チェック
        var value = aspit.convertByRule($("#shiiresakiShokuzai").val());
        if (!aspit.notEmpty(value)) {
            alert("食材を指定してください。");
            return false;
        }
    } else {
        //食材コード：食材コードチェック(最大13桁)・大小比較チェック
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
                xArray = shokuzaiCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
                xArray = _.filter(xArray, function (str) {
                    return (str !== "");
                });
                $shokuzaiCodeList.val(xArray.join("\n"));
                //次に配列要素を順番に入力値検証
                for (xIdx = 0; xIdx < xArray.length; xIdx++) {
                    xTempValue = xArray[xIdx].trim();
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

        var $shokuzaiName = $("#shokuzaiName");
        //食材名称：最大長チェック(最大50桁)
        if (!aspit.validateMaxLength($shokuzaiName, "食材名称", 50)) {
            return false;
        }

        var $kikaku = $("#kikaku");
        //規格：最大長チェック(最大20桁)
        if (!aspit.validateMaxLength($kikaku, "規格", 20)) {
            return false;
        }
        var $tenpo = $(searchForm.tenpo);
        if ($tenpo.val() === "0") {
            //「全ての店舗」選択時
            var isNg = true;
            if (isNg) {
                switch (denpyoNoMethod) {
                    case "1":
                    case "3":
                        if ($denpyoNoFrom.val() > "") {
                            isNg = false;
                        }
                        break;
                    case "4":
                        if ($denpyoNoFrom.val() > "" || $denpyoNoTo.val() > "") {
                            isNg = false;
                        }
                        break;
                    case "2":
                        if ($denpyoNoList.val() > "") {
                            isNg = false;
                        }
                        break;
                }
            }
            if (isNg) {
                if ($(searchForm.daibunrui).val() > "0") {
                    isNg = false;
                }
            }
            if (isNg) {
                if ($(searchForm.chubunrui).val() > "0") {
                    isNg = false;
                }
            }
            if (isNg) {
                switch (shokuzaiCodeMethod) {
                    case "1":
                    case "3":
                        if ($shokuzaiCodeFrom.val() > "") {
                            isNg = false;
                        }
                        break;
                    case "4":
                        if ($shokuzaiCodeFrom.val() > "" || $shokuzaiCodeTo.val() > "") {
                            isNg = false;
                        }
                        break;
                    case "2":
                        if ($shokuzaiCodeList.val() > "") {
                            isNg = false;
                        }
                        break;
                }
            }
            if (isNg) {
                if ($shokuzaiName.val() > "") {
                    isNg = false;
                }
            }
            if (isNg) {
                if ($kikaku.val() > "") {
                    isNg = false;
                }
            }
            if (isNg) {
                if ($(searchForm.futeikan).prop("checked") ||
                    $(searchForm.denpyoMeisaiInputTargetRequired).prop("checked") ||
                    $(searchForm.denpyoMeisaiInputTargetOptional).prop("checked")) {
                    isNg = false;
                }
            }
            if (isNg) {
                if ($(searchForm.remarks).val() > "") {
                    isNg = false;
                }
            }
            if (isNg) {
                alert("全ての店舗指定時は、伝票番号・食材コード・食材名・規格・明細備考・食材の絞込みのうち、１つ以上選択してください。");
                asToggleRowGroup_Tenpo(true);
                aspit.setFocus($tenpo);
                return false;
            }
        }
    }

    //伝票番号：コードチェック(最大8桁)・大小比較チェック
    switch (denpyoNoMethod) {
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
                    var minValue = 1;
                    if (xTempValue - 0 < minValue) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, "伝票番号", minValue));
                        aspit.setFocus($denpyoNoList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 8)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "伝票番号", "数字8文字"));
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

    var $remarks = $("#remarks");
    //明細備考：最大長チェック(最大20桁)
    if (!aspit.validateMaxLength($remarks, "明細備考", 20)) {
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
    var xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisai_loadMeisai()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
        }
        return;
    }
    switch (vPaginatorName) {
        case "page":
            //表示件数変更
            meisaiForm.page.value = vObj.value;
            break;

        case "limit":
            //表示件数変更
            meisaiForm.limit.value = vObj.value;
            break;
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
    //念のため、FixedMidashiのコピー要素ではなく、元テーブルを取る
    var $detailTable = $("#detailTable_loadMeisai");
    $detailTable.each(function () {
        if (!FixedMidashi.isFixedElement(this)) {
            $detailTable = $(this);
            return false;
        }
    });

    //グループ行以外を取得し、行毎に入力チェックを実施する
    var $rows = $detailTable.find("tbody > tr:not(.table-row-group)");
    var rowCount = $rows.length;
    var xIdx;
    var data;
    var tankaList;
    for (xIdx = 0; xIdx < rowCount; xIdx++) {
        var $row = $rows.eq(xIdx);
        var isNew = $row.hasClass("is-new");

        //出荷数量：数値チェック(整数7桁,小数3桁)
        var $amount = $row.find((isNew ? ".shukka-amount-add" : ".shukka-amount"));
        var amount;
        if ($amount.length) {
            if ($amount.is(":visible")) {
                if (!aspit.validateNotEmpty($amount, "出荷数量")) {
                    return false;
                }
                if (!aspit.validateNumeric($amount, "出荷数量", 7, 3)) {
                    return false;
                }
            }
            amount = +aspit.removeComma($amount.val());
            $amount.val(aspit.numberFormat(amount, 3, true));
        }

        //単価：必須チェック・数値チェック(整数7桁,小数2桁,最小値0)・マスタ単価チェック
        var $honbuTanka = $row.find((isNew ? ".honbu-tanka-add" : ".honbu-tanka"));
        var honbuTanka;
        if ($honbuTanka.length) {
            honbuTanka = +aspit.removeComma($honbuTanka.val());
            if ($honbuTanka.is(":visible")) {
                if (!aspit.validateNotEmpty($honbuTanka, "単価")) {
                    return false;
                }

                data = $honbuTanka.data();
                if (!aspit.validateNumeric($honbuTanka, "単価", 7, 2, 0)) {
                    return false;
                }

                if (!data.soubahin) {
                    tankaList = [];
                    tankaList.push(data["default"]);
                    tankaList.push(data["master"]);
                    tankaList.push(data.honbuBaikaOldKigyo);
                    tankaList.push(data.honbuBaikaNewKigyo);
                    tankaList.push(data.honbuBaikaOldGyosha);
                    tankaList.push(data.honbuBaikaNewGyosha);
                    tankaList.push(data.honbuBaikaOldKigyoBefore);
                    tankaList.push(data.honbuBaikaNewKigyoBefore);
                    tankaList.push(data.honbuBaikaOldGyoshaBefore);
                    tankaList.push(data.honbuBaikaNewGyoshaBefore);
                    if (!afValidateCompareTankaList($honbuTanka, "単価", tankaList)) {
                        return false;
                    }
                }
            }
            $honbuTanka.val(aspit.numberFormat(honbuTanka, 2, true));
        }

        //金額：7桁以下
        if ($amount.length && $honbuTanka.length) {
            var kingaku = aspit.calculateHasuByDigit(honbuTanka * amount, 0, HASU_SHORI_METHOD_ROUND);
            if (kingaku > 9999999) {
                alert(getAspitMessage(CODE_MEISAI_KINGAKU_LIMIT_OVER));
                aspit.setFocus($amount);
                return false;
            }
        }

        //店舗単価：必須チェック・数値チェック(整数7桁,小数2桁,最小値0)・マスタ単価チェック
        var $tenpoTanka = $row.find((isNew ? ".tenpo-tanka-add" : ".tenpo-tanka") + ":visible");
        var tenpoTanka;
        if ($tenpoTanka.length) {
            tenpoTanka = +aspit.removeComma($tenpoTanka.val());
            if ($tenpoTanka.is(":visible")) {
                if (!aspit.validateNotEmpty($tenpoTanka, "店舗単価")) {
                    return false;
                }
                data = $tenpoTanka.data();
                if (!aspit.validateNumeric($tenpoTanka, "店舗単価", 7, 2, 0)) {
                    return false;
                }
                if (!data.soubahin) {
                    tankaList = [];
                    tankaList.push(data["default"]);
                    tankaList.push(data["master"]);
                    tankaList.push(calculateTenpoTanka(honbuTanka, data.tenpoTankaKubunOldKigyo, +aspit.removeComma(data.tenpoBaikaOldKigyo), data));
                    tankaList.push(calculateTenpoTanka(honbuTanka, data.tenpoTankaKubunNewKigyo, +aspit.removeComma(data.tenpoBaikaNewKigyo), data));
                    tankaList.push(calculateTenpoTanka(honbuTanka, data.tenpoTankaKubunOldGyosha, +aspit.removeComma(data.tenpoBaikaOldGyosha), data));
                    tankaList.push(calculateTenpoTanka(honbuTanka, data.tenpoTankaKubunNewGyosha, +aspit.removeComma(data.tenpoBaikaNewGyosha), data));
                    tankaList.push(data.tenpoBaikaOldKigyoBefore);
                    tankaList.push(data.tenpoBaikaNewKigyoBefore);
                    tankaList.push(data.tenpoBaikaOldGyoshaBefore);
                    tankaList.push(data.tenpoBaikaNewGyoshaBefore);
                    if (!afValidateCompareTankaList($tenpoTanka, "店舗単価", tankaList)) {
                        return false;
                    }
                }
            }

            $tenpoTanka.val(aspit.numberFormat(tenpoTanka, 2, true));
        }

        //店舗金額：7桁以下
        if ($amount.length && $tenpoTanka.length) {
            var tenpoKingaku = aspit.calculateHasuByDigit(tenpoTanka * amount, 0, HASU_SHORI_METHOD_ROUND);
            if (tenpoKingaku > 9999999) {
                alert(getAspitMessage(CODE_MEISAI_KINGAKU_LIMIT_OVER));
                aspit.setFocus($amount);
                return false;
            }
        }

        //明細備考：条件付き必須チェック・最大長チェック(最大20桁)
        var $remarks = $row.find((isNew ? ".remarks-add" : ".remarks") + ":visible");
        if ($remarks.length) {
            if ($remarks.data("required")) {
                if (!aspit.validateNotEmpty($remarks, "明細備考")) {
                    return false;
                }
            }
            if (!aspit.validateMaxLength($remarks, "明細備考", 20)) {
                return false;
            }
        }
    }

    //チェックOK
    return true;
}

/**
 * マスタ単価チェック処理。
 *
 * @param {object} $obj      チェック対象の単価のjQueryObject
 * @param {string} name      項目名
 * @param {array}  tankaList マスタ単価リスト
 * @return {boolean} ＯＫの場合true
 */
function afValidateCompareTankaList($obj, name, tankaList) {
    var tanka = $obj.val() - 0;
    var exists = false;
    for (var key in tankaList) {
        var masterTanka = +aspit.removeComma(tankaList[key]);
        if (tanka === masterTanka) {
            exists = true;
            break;
        }
    }
    if (!exists) {
        alert("マスタに登録されていない" + name + "は入力できません");
        aspit.setFocus($obj);
        return false;
    }
    return true;
}

/**
 * 店舗単価の計算処理（記述短縮版）。
 *
 * @param {number}  honbuBaika      本部売価
 * @param {number}  tenpoTankaKubun 店舗単価適用区分
 * @param {number}  tenpoBaika      店舗売価
 * @param {object}  data            VM単価の使用判断～端数桁数の格納オブジェクト
 * @return {number} 店舗単価
 */
function calculateTenpoTanka(honbuBaika, tenpoTankaKubun, tenpoBaika, data) {
    return aspit.calculateTenpoTanka(honbuBaika, tenpoTankaKubun, tenpoBaika, data.useVmTanka, data.upRate, data.upKingaku, data.hasuDigit, data.hasuMethod);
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
    $("#commandKickExeUpdate").addClass("display-none");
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
            //テーブルの縦横固定が必要なため、固定見出しを作成
            FixedMidashi.create();
            //明細Divを表示
            $("#resultContainer").show();
            //コマンドボタンを表示
            $("#commandKickExeUpdate").removeClass("display-none");
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SEARCHED_RECORD_LIMIT_OVER:
            asShowMainMessage(getAspitMessage(CODE_SEARCHED_RECORD_LIMIT_OVER, RECORD_LIMIT_COUNT));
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
    pagingFlag = false;
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region 明細画面用の関数
/**
 * 単価を修正するチェックボックスの押下時処理。
 *
 * @param {object}  $input 単価テキストのjQueryオブジェクト
 * @param {object}  $label 単価ラベルのjQueryオブジェクト
 * @param {boolean} vFlg   修正可にする場合true
 */
function asToggleModifyTanka($input, $label, vFlg) {
    if ($label.length) {
        if (vFlg) {
            $label.addClass("display-none");
            $input.removeClass("display-none");
        } else {
            var defaultTanka = +aspit.removeComma($input.data("default"));
            $label.removeClass("display-none").text(aspit.numberFormat(defaultTanka, 2));
            $input.addClass("display-none").val(aspit.numberFormat(defaultTanka, 2, true));
            $input.change();
        }
    }
}

/**
 * 「店舗単価」の再設定処理。
 *
 * @param {object} $honbuTanka 本部単価テキストのjQueryオブジェクト
 * @param {object} $tenpoTanka 店舗単価テキストのjQueryオブジェクト
 */
function asModifyTenpoTanka($honbuTanka, $tenpoTanka) {
    if ($tenpoTanka.length) {
        var honbuTanka = +aspit.removeComma($honbuTanka.val());
        var data = $tenpoTanka.data();
        var xTenpoBaika = aspit.removeComma(+data.tenpoTankaKubunForCalculate < 2 ? data.tenpoBaikaForCalculate : data.default);
        var tenpoTanka = calculateTenpoTanka(honbuTanka, data.tenpoTankaKubunForCalculate, xTenpoBaika, data);
        $tenpoTanka.val(toData_Tanka(tenpoTanka));
    }
}

/**
 * 「金額」の修正処理。
 *
 * @param {object} $honbuTanka   本部単価テキストのjQueryオブジェクト
 * @param {object} $amount       出荷数量テキストのjQueryオブジェクト
 * @param {object} $honbuKingaku 本部金額<span>のjQueryオブジェクト
 */
function asModifyHonbuKingaku($honbuTanka, $amount, $honbuKingaku) {
    var honbuTanka = +aspit.removeComma($honbuTanka.val());
    var amount = +aspit.removeComma($amount.val());
    var kingaku = aspit.calculateHasuByDigit(honbuTanka * amount, 0, HASU_SHORI_METHOD_ROUND);
    $honbuKingaku.text(aspit.numberFormat(kingaku));
}

/**
 * 「店舗金額」の修正処理。
 *
 * @param {object} $tenpoTanka   店舗単価テキストのjQueryオブジェクト
 * @param {object} $amount       出荷数量テキストのjQueryオブジェクト
 * @param {object} $tenpoKingaku 店舗金額<span>のjQueryオブジェクト
 */
function asModifyTenpoKingaku($tenpoTanka, $amount, $tenpoKingaku) {
    if ($tenpoTanka.length) {
        var tenpoTanka = +aspit.removeComma($tenpoTanka.val());
        var amount = +aspit.removeComma($amount.val());
        var kingaku = aspit.calculateHasuByDigit(tenpoTanka * amount, 0, HASU_SHORI_METHOD_ROUND);
        $tenpoKingaku.text(aspit.numberFormat(kingaku));
    }
}

/**
 * 「マスタとの単価差異」の修正処理。
 *
 * @param {object} $honbuTanka 本部単価テキストのjQueryオブジェクト
 * @param {object} $tenpoTanka 店舗単価テキストのjQueryオブジェクト
 * @param {object} $diff       マスタとの単価差異<span>のjQueryオブジェクト
 */
function asModifyDiff($honbuTanka, $tenpoTanka, $diff) {
    if (+aspit.removeComma($honbuTanka.val()) === +aspit.removeComma($honbuTanka.data("master"))) {
        if ($tenpoTanka.length === 0) {
            $diff.text("");
        } else {
            if (+aspit.removeComma($tenpoTanka.val()) === +aspit.removeComma($tenpoTanka.data("master"))) {
                $diff.text("");
            } else {
                $diff.text("有");
            }
        }
    } else {
        $diff.text("有");
    }
}

/**
 * 「出荷数合計」の表示更新処理。
 */
function asModifyShukkaTotalAmount() {
    var shukkaTotalAmount = $("#shukkaTotalAmount_OutOfPage").val() - 0;
    $("#meisaiForm").find("input.shukka-amount, input.shukka-amount-add").each(function () {
        var shukkaAmount = $(this).val() - 0;
        if ($(this).data("henpin")) {
            shukkaTotalAmount -= shukkaAmount;
        } else {
            shukkaTotalAmount += shukkaAmount;
        }
    });
    $("#shukkaTotalAmount").text(aspit.numberFormat(shukkaTotalAmount, 3));
}

/**
 * 明細レコードの有無チェック。
 *
 * @return {boolean} 明細レコード有無。
 */
function afValidateExistMeisai() {
    if ($("#detailTable_loadMeisai>tbody>tr:not(.table-row-group)").length) {
        return true;
    } else {
        alert("対象の明細がありません。");
        return false;
    }
}

/**
 * 「マスタ単価反映（ページ内）」ボタン押下時処理。
 */
function asOnClick_updateToMasterTanka_Page() {
    if (!afValidateExistMeisai()) {
        return;
    }
    if (!confirm("表示ページ内の単価・店舗単価にマスタ単価を反映します。 よろしいですか？")) {
        return;
    }
    asUpdateToMasterTanka_Page();
}

/**
 * マスタ単価反映（ページ内）の処理。
 */
function asUpdateToMasterTanka_Page() {
    var $detailTable = $("#detailTable_loadMeisai");
    $detailTable.find("input.honbu-tanka").each(function () {
        asUpdateToMasterTanka_Item($(this), $("#labelTanka_" + $(this).data("rowIndex")));
    });
    $detailTable.find("input.tenpo-tanka").each(function () {
        asUpdateToMasterTanka_Item($(this), $("#labelTenpoTanka_" + $(this).data("rowIndex")));
    });
    $detailTable.find("input.honbu-tanka-add").each(function () {
        asUpdateToMasterTanka_Item($(this), $("#labelTankaAdd_" + $(this).data("addIndex")));
    });
    $detailTable.find("input.tenpo-tanka-add").each(function () {
        asUpdateToMasterTanka_Item($(this), $("#labelTenpoTankaAdd_" + $(this).data("addIndex")));
    });
    isModified_meisaiForm = true;
}

/**
 * マスタ単価反映の項目単位の処理。
 *
 * ・マスタ単価をラベルに反映
 * ・マスタ単価をテキストとテキストの"data-default"に反映
 * ・変更イベントを起動
 *
 * @param {object} $input 単価テキストのjQueryオブジェクト
 * @param {object} $label 単価ラベルのjQueryオブジェクト
 */
function asUpdateToMasterTanka_Item($input, $label) {
    if (!$input.data("soubahin")) {
        var masterTanka = +aspit.removeComma($input.data("master"));
        $label.text(aspit.numberFormat(masterTanka, 2));
        $input.val(aspit.numberFormat(masterTanka, 2, true));
        $input.data("default", aspit.numberFormat(masterTanka, 2, true));
        $input.change();
    }
}

/**
 * 明細備考の変更時処理。
 *
 * @param {object} vObj 明細備考オブジェクト
 */
function asOnChange_remarks(vObj) {
    var $remarks = $(vObj);
    if ($remarks.data("required")) {
        var value = aspit.convertByRule($remarks.val());
        $remarks.val(value);
        $remarks.parent().toggleClass("table-cell-error", (value === ""));
    }
}

/**
 * 「明細備考のページ内一括反映」ボタン押下時処理。
 */
function asOnClick_updateRemarks_Page() {
    if (!afValidateExistMeisai()) {
        return;
    }
    //入力内容を検証する
    if (!afValidate_updateRemarks()) {
        return;
    }
    if (!confirm("表示ページ内の明細備考テキストに、入力値を反映します。 よろしいですか？")) {
        return;
    }
    asModifyRemarks_Page();
}

/**
 * 明細備考のページ内一括反映の処理。
 */
function asModifyRemarks_Page() {
    $("#detailTable_loadMeisai").find("input.remarks, input.remarks-add").val($("#meisaiRemarksText").val()).each(function () {
        asOnChange_remarks(this);
    });
    isModified_meisaiForm = true;
}

/**
 * 行削除ボタン押下時の処理。
 *
 * @param {object} obj 押下ボタンオブジェクト
 */
function asOnClick_DeleteRow(obj) {
    var $row = $(obj).parent().parent();
    var data = $(obj).data();
    if (data.addIndex >= 0) {
        $row.remove();
    } else {
        $row.addClass("display-none");
        $("#deleteFlag_" + data.rowIndex).val("1");
        $("#shukkaAmount_" + data.rowIndex).val("0");
    }
    if (data.motoRowIndex >= 0) {
        $("#actionAddHenpin_" + data.motoRowIndex).removeClass("display-none");
    }
    asModifyShukkaTotalAmount();
    FixedMidashi.create();
}

/**
 * 明細画面の操作エラー時処理。
 * 明細部をクリアしてエラーメッセージを表示。
 *
 * @param {string} vMessage エラーメッセージ
 */
function as_errorLogic_forMeisaiAction(vMessage) {
    $("#resultContainer").empty().hide();
    asShowMainMessage(vMessage);
    asToggleSearchBlock(false);
    aspit.closeLoadingWait();
}

//endregion

//region updateToDefaultTanka用の関数（元の単価に戻す）

/**
 * 元の単価に戻す実行処理。
 */
function as_updateToDefaultTanka() {
    var xMergeData = [{"name": "createDateTime", "value": meisaiForm.createDateTime.value}];
    var xData = aspit.getFormData(null, xMergeData, null);
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateToDefaultTanka"
        , url: URL_UPDATE_TO_DEFAULT_TANKA
        , data: xData
        , success: function (json) { // 正常系処理
            if (json.resultCode !== CODE_SUCCESSFUL) {
                as_errorLogic_forMeisaiAction("元の単価に戻す処理が失敗しました。\n検索処理から再度行ってください。");
            }
        }
        , error: function () { // Ajaxエラー時処理
            as_errorLogic_forMeisaiAction("元の単価に戻す処理が失敗しました。\n検索処理から再度行ってください。");
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region updateToMasterTanka用の関数（マスタ単価反映（全ページ））

/**
 * 「マスタ単価反映（全ページ）」ボタン押下時処理。
 */
function asOnClick_updateToMasterTanka() {
    if (!afValidateExistMeisai()) {
        return;
    }
    if (!confirm("全ページの単価・店舗単価にマスタ単価を反映します。 よろしいですか？")) {
        return;
    }

    //まずページ内を反映
    asUpdateToMasterTanka_Page();
    //全ページ更新実行
    var xMergeData = [{"name": "createDateTime", "value": meisaiForm.createDateTime.value}];
    as_updateToMasterTanka(aspit.getFormData(null, xMergeData, null));
}

/**
 * マスタ単価反映（全ページ）実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateToMasterTanka(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateToMasterTanka"
        , url: URL_UPDATE_TO_MASTER_TANKA
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultCode !== CODE_SUCCESSFUL) {
                as_errorLogic_forMeisaiAction("マスタ単価反映に失敗しました。\n検索処理から再度行ってください。");
            }
        }
        , error: function () { // Ajaxエラー時処理
            as_errorLogic_forMeisaiAction("マスタ単価反映に失敗しました。\n検索処理から再度行ってください。");
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region updateRemarks用の関数（明細備考更新（全ページ））

/**
 * 「全ページ一括反映」ボタン押下時処理。
 */
function asOnClick_updateRemarks() {
    if (!afValidateExistMeisai()) {
        return;
    }
    //入力内容を検証する
    if (!afValidate_updateRemarks()) {
        return;
    }
    if (!confirm("全ページの明細備考テキストに、入力値を反映します。 よろしいですか？")) {
        return;
    }

    //まずページ内を反映
    asModifyRemarks_Page();
    //全ページ更新実行
    var xMergeData = [
        {"name": "createDateTime", "value": meisaiForm.createDateTime.value}
        ,
        {"name": "meisaiRemarks", "value": $("#meisaiRemarksText").val()}
    ];
    as_updateRemarks(aspit.getFormData(null, xMergeData, null));
}

/**
 * 明細備考データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateRemarks() {
    //明細備考：必須チェック・最大長チェック(最大20桁)
    var $obj = $("#meisaiRemarksText");
    if (!aspit.validateNotEmpty($obj, "明細備考")) {
        return false;
    }
    if (!aspit.validateMaxLength($obj, "明細備考", 20)) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 明細備考更新（全ページ）処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateRemarks(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateRemarks"
        , url: URL_UPDATE_REMARKS
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultCode !== CODE_SUCCESSFUL) {
                as_errorLogic_forMeisaiAction("明細備考一括反映に失敗しました。\n検索処理から再度行ってください。");
            }
        }
        , error: function () { // Ajaxエラー時処理
            as_errorLogic_forMeisaiAction("明細備考一括反映に失敗しました。\n検索処理から再度行ってください。");
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region kickExeUpdate用の関数（更新処理）

/**
 * 更新ボタン押下時処理。
 */
function asOnClick_kickExeUpdate() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if ($("#loadMeisai_page > option").length <= 1) {
        var rowCount = $("#detailTable_loadMeisai").find("tbody > tr:visible:not(.table-row-group)").length;
        if (rowCount === 0) {
            alert(getAspitMessage(CODE_UPDATE_NO_RECORD));
            return;
        }
    }
    if (!afValidateMeisai_loadMeisai()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    //Exe起動処理要求
    as_kickExeUpdate(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 更新Exe起動リクエスト処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_kickExeUpdate(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //コマンドボタンを非表示
    $("#commandKickExeUpdate").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_kickExeUpdate"
        , url: URL_KICK_EXE_UPDATE
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //履歴レイヤ表示
                as_loadHistoryLayer(aspit.getFormData(null, null, null), true);
                // 待ち合わせ（初回は10秒）
                setTimeout(function () {
                    as_waitUpdate(json);
                }, 10000);
            } else {
                //サーバ処理エラー
                as_kickExeUpdate_error(json.resultMessage);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            as_kickExeUpdate_error(getAspitMessage(CODE_COMMAND_ERROR));
        }
    });
}

/**
 * as_kickExeUpdateのエラー時処理
 *
 * @param vMessage エラーメッセージ
 */
function as_kickExeUpdate_error(vMessage) {
    //Ajaxエラー
    asShowMainMessage(vMessage);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region waitUpdate用の関数（更新待ち合わせ処理）

/**
 * waitUpdateの処理。
 *
 * @param {Object} jsonOfWaiting
 * @typedef {Object} jsonOfWaiting
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} shoriId
 * @property {string} batchId
 */
function as_waitUpdate(jsonOfWaiting) {
    //待ち合わせ
    var xMergeData = [
        {"name": "shoriId", "value": jsonOfWaiting.shoriId}
        ,
        {"name": "batchId", "value": jsonOfWaiting.batchId}
    ];
    var xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitUpdate"
        , url: URL_WAIT_UPDATE
        , data: xData
        , success: function (json) { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                if ($("#layerLevel1Container").css("display") === "block") {
                    if (json.status < 100) {
                        //・処理ステータス表示の更新
                        if (json.status > 0) {
                            $("#shoriStatusExecute_" + jsonOfWaiting.shoriId).text("処理中(" + json.status + "/5)");
                        }
                        //毎秒更新チェック
                        setTimeout(function () {
                            as_waitUpdate(jsonOfWaiting);
                        }, 1000);
                    } else {
                        //履歴レイヤを再表示
                        as_loadHistoryLayer(aspit.getFormData(null, null, null), false);
                    }
                } else {
                    aspit.closeLoadingWait();
                }
            } else {
                //サーバ処理エラー
                as_waitUpdate_error(json.resultMessage);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            as_waitUpdate_error(getAspitMessage(CODE_COMMAND_ERROR));
        }
    });
}

/**
 * as_waitUpdateのエラー時処理
 *
 * @param vMessage エラーメッセージ
 */
function as_waitUpdate_error(vMessage) {
    //Ajaxエラー
    aspit.closeLayer(1);
    asShowMainMessage(vMessage);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region loadHistoryLayer用の関数（実行履歴レイヤ）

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
 * @param {object}  vData         送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {bool}   [isProcessing] 処理中フラグ
 */
function as_loadHistoryLayer(vData, isProcessing) {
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
        , success: function () {
            var resultCode = $("#resultCode_loadHistoryLayer").val() - 0;
            initialize_loadHistoryLayer(resultCode, isProcessing);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            if (!isProcessing) {
                //処理中以外は処理待ち画像非表示化
                //※この画面では、更新ボタン押下後完了するまで操作をさせない
                aspit.closeLoadingWait();
            }
        }
    });
}

// 履歴レイヤを開いた時刻
var openTimestamp_loadHistoryLayer;

/**
 * 履歴レイヤの初期化処理。
 *
 * @param {numeric}  resultCode    結果コード
 * @param {bool}    [isProcessing] 処理中フラグ
 */
function initialize_loadHistoryLayer(resultCode, isProcessing) {
    var xLayerLevel = 1;
    switch (resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
            //グローバル変数に格納
            openTimestamp_loadHistoryLayer = $("#openTimestamp_loadHistoryLayer").val();
            var xExistsProcessing = $("#existsProcessing_loadHistoryLayer").val();

            //レイヤを初期化して表示
            var $progressMessage = $("#progressMessage_loadHistoryLayer");
            if (isProcessing) {
                $progressMessage.html(aspit.lfToBr("更新処理中です。処理完了までしばらくお待ちください。"));
                $progressMessage.removeClass("display-none");
            } else {
                $progressMessage.empty().addClass("display-none");
            }
            aspit.openLayer(xLayerLevel);

            // 処理中データが存在する場合１分毎に再表示
            if (xExistsProcessing) {
                setTimeout(function () {
                    // 出力履歴レイヤを表示し続けているとき
                    if ($("#layerLevel1Container").css("display") === "block" && openTimestamp_loadHistoryLayer === $("#openTimestamp_loadHistoryLayer").val()) {
                        if ($("#existsProcessing_loadHistoryLayer").val()) {
                            var progress = !$("#progressMessage_loadHistoryLayer").hasClass("display-none");
                            as_loadHistoryLayer(aspit.getFormData(null, null, null), progress);
                        }
                    }
                }, 60000);
            }
            break;
        default:
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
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
    var $targetTd = $(vObj).parent();
    downloadFileForm.sourceType.value = $targetTd.find(".sourceType").val();
    downloadFileForm.shoriId.value = $targetTd.find(".shoriId").val();
    downloadFileForm.submit();
}

//endregion

//region 明細追加用の関数
/**
 * 明細追加ボタン押下時処理。
 *
 * @param {object} vObj 明細追加ボタンオブジェクト
 */
function asOnClick_addMeisai(vObj) {
    if (!afValidateMeisai_loadMeisai()) {
        return;
    }
    var xEigyoshoCode = $(meisaiForm.eigyosho).val();
    var xKigyoCode = $(vObj).data("kigyoCode");
    var xTenpoCode = $(vObj).data("tenpoCode");
    var xTenpoName = $(vObj).data("tenpoName");
    var xBumonCode = $(vObj).data("bumonCode");
    var xBumonName = $(vObj).data("bumonName");
    var xShokuzaiCode = $(vObj).data("shokuzaiCode");
    var xTargetDateFrom = $(meisaiForm.targetDateFrom).val();
    var xMergeData = [
        {"name": "kigyoTenpo", "value": KIGYO_TENPO},
        {"name": "baseDate", "value": BASE_DATE},
        {"name": "tenpoKubun", "value": TENPO_KUBUN},
        {"name": "eigyoshoCode", "value": xEigyoshoCode},
        {"name": "kigyoCode", "value": xKigyoCode},
        {"name": "tenpoCode", "value": xTenpoCode},
        {"name": "bumonCode", "value": xBumonCode},
        {"name": "shokuzaiCode", "value": xShokuzaiCode},
        {"name": "targetDateFrom", "value": xTargetDateFrom}
    ];
    var xSelectedData = {
        "kigyoCode": xKigyoCode,
        "tenpoCode": xTenpoCode,
        "tenpoName": xTenpoName,
        "bumonCode": xBumonCode,
        "bumonName": xBumonName,
        "shokuzaiCode": xShokuzaiCode
    };
    if (xTenpoCode) {
        if (xBumonCode) {
            if (xShokuzaiCode) {
                //明細行を新規追加
                as_addMeisaiRow(xSelectedData);
            } else {
                //食材追加レイヤを表示
                as_loadLayer_shiiresakiShokuzaiSearch(xSelectedData, 1);
            }
        } else {
            //部門選択レイヤを表示（部門なし店舗の場合、コールバックで後続判定へ）
            as_loadLayerChoiceTenpoBumon(aspit.getFormData(null, xMergeData, null), xSelectedData);
        }
    } else {
        //店舗(部門)選択レイヤ表示
        as_loadLayerChoiceTenpoBumon(aspit.getFormData(null, xMergeData, null), xSelectedData);
    }
}

/**
 * 返品ボタン押下時の処理。
 *
 * @param {object} obj 押下ボタンオブジェクト
 */
function asOnClick_addHenpinRow(obj) {
    var $addCount = $("#addCount");
    var addIndex = $addCount.val() - 0;
    var xDataForAddHenpin = $(obj).data();
    xDataForAddHenpin["shukkaAmountValue"] = $("#shukkaAmount_" + xDataForAddHenpin.rowIndex).val();
    xDataForAddHenpin["honbuTankaCurrent"] = $("#tanka_" + xDataForAddHenpin.rowIndex).val();
    xDataForAddHenpin["honbuKingaku"] = $("#kingaku_" + xDataForAddHenpin.rowIndex).text();
    xDataForAddHenpin["tenpoTankaCurrent"] = $("#tenpoTanka_" + xDataForAddHenpin.rowIndex).val();
    xDataForAddHenpin["tenpoKingaku"] = $("#tenpoKingaku_" + xDataForAddHenpin.rowIndex).text();
    xDataForAddHenpin["tankaDiff"] = $("#diff_" + xDataForAddHenpin.rowIndex).text();
    xDataForAddHenpin["remarks"] = $("#remarks_" + xDataForAddHenpin.rowIndex).val();
    var $row = $("<tr>").addClass("new-added is-new");
    var colList = as_addMeisaiRow_createColList();
    var modifyTanka = $("#toggleModifyTanka").prop("checked");
    for (var xIdx = 0; xIdx < colList.length; xIdx++) {
        var colDef = colList[xIdx];
        var $cell = as_addMeisaiRow_createCell(xDataForAddHenpin, colDef, modifyTanka, addIndex);
        $row.append($cell);
    }
    $(obj).parent().parent().after($row);
    $addCount.val(addIndex + 1);
    $(obj).addClass("display-none");
    FixedMidashi.create();
    isModified_meisaiForm = true;
    asModifyShukkaTotalAmount();
}

/**
 * 明細行の追加処理。
 *
 * @param {object} vSelectedData 選択されたデータ
 */
function as_addMeisaiRow(vSelectedData) {
    aspit.log(vSelectedData, "as_addMeisaiRow");
    var fromShokuzaiSearch = ("shokuzaiId" in vSelectedData);
    if (fromShokuzaiSearch || shokuzaiInfoForAddMeisai) {
        //食材情報準備ＯＫ
    } else {
        //食材情報を取得してから再呼び出し
        aspit.openLoadingWait();
        var xMergeData = [
            {"name": "kigyoCode", "value": vSelectedData.kigyoCode},
            {"name": "tenpoCode", "value": vSelectedData.tenpoCode},
            {"name": "shokuzaiCode", "value": vSelectedData.shokuzaiCode},
            {"name": "targetDate", "value": meisaiForm.targetDateFrom.value}
        ];
        var xData = aspit.getFormData(null, xMergeData, null);
        aspit.ajaxJSON({
            name: "getShokuzaiInfoForAddMeisai"
            , url: URL_GET_SHOKUZAI_INFO_FOR_ADD_MEISAI
            , data: xData
            , success: function (json) { // 正常系処理
                if (json.resultCode === CODE_SUCCESSFUL) {
                    shokuzaiInfoForAddMeisai = json.shokuzaiInfo;
                    shokuzaiInfoForAddMeisai.denpyoMeisaiInputTargetKubun -= 0;
                    shokuzaiInfoForAddMeisai.enabledTenpoTanka -= 0;
                    shokuzaiInfoForAddMeisai.hasuDigit -= 0;
                    shokuzaiInfoForAddMeisai.hasuMethod -= 0;
                    shokuzaiInfoForAddMeisai.soubahinKubun -= 0;
                    as_addMeisaiRow(vSelectedData);
                } else {
                    as_errorLogic_forMeisaiAction("明細追加に失敗しました。\n検索処理から再度行ってください。");
                }
            }
            , error: function () { // Ajaxエラー時処理
                as_errorLogic_forMeisaiAction("明細追加に失敗しました。\n検索処理から再度行ってください。");
            }
        });

        return;
    }

    var $addCount = $("#addCount");
    var addIndex = $addCount.val() - 0;
    var $row = $("<tr>").addClass("new-added is-new add-row-group");
    var xDataForAddMeisai;
    if (fromShokuzaiSearch) {
        //食材選択レイヤ由来のデータをベースにキー名変換など
        xDataForAddMeisai = vSelectedData;
        xDataForAddMeisai["shokuzaiCode"] = vSelectedData.gyoshaShokuzaiCode;
        xDataForAddMeisai["shokuzaiName"] = vSelectedData.gyoshaShokuzaiName;
        xDataForAddMeisai["irisu"] = vSelectedData.hacchuIrisu;
        xDataForAddMeisai["enabledTenpoTanka"] -= 0;
        xDataForAddMeisai["honbuTanka"] = vSelectedData.honbuBaika;
        xDataForAddMeisai["tenpoTanka"] = vSelectedData.tenpoBaika;
    } else {
        //指定済み食材のデータをベースに選択データ追加
        xDataForAddMeisai = shokuzaiInfoForAddMeisai;
        xDataForAddMeisai["tenpoCode"] = vSelectedData.tenpoCode;
        xDataForAddMeisai["bumonCode"] = vSelectedData.bumonCode;
        xDataForAddMeisai["bumonName"] = vSelectedData.bumonName;
    }
    xDataForAddMeisai["henpin"] = 0;
    xDataForAddMeisai["tenpoBumonName"] = vSelectedData.tenpoName + (vSelectedData.bumonName > "" ? " （" + vSelectedData.bumonName + "）" : "");
    xDataForAddMeisai["nouhinDate"] = new moment(meisaiForm.targetDateFrom.value).format("MM/DD");
    xDataForAddMeisai["honbuTankaCurrent"] = xDataForAddMeisai["honbuTanka"];
    xDataForAddMeisai["tenpoTankaCurrent"] = xDataForAddMeisai["tenpoTanka"];
    xDataForAddMeisai["shukkaAmountValue"] = "0.000";
    xDataForAddMeisai["honbuKingaku"] = "0";
    xDataForAddMeisai["tenpoKingaku"] = "0";
    xDataForAddMeisai["tankaDiff"] = "";
    xDataForAddMeisai["remarks"] = "";
    var colList = as_addMeisaiRow_createColList();
    var modifyTanka = $("#toggleModifyTanka").prop("checked");
    for (var xIdx = 0; xIdx < colList.length; xIdx++) {
        var colDef = colList[xIdx];
        var $cell = as_addMeisaiRow_createCell(xDataForAddMeisai, colDef, modifyTanka, addIndex);
        $row.append($cell);
    }
    var $addedRows = $("#detailTable_loadMeisai>tbody>tr.add-row-group:last");
    if ($addedRows.length) {
        $addedRows.after($row);
        $addCount.val(addIndex + 1);
    } else {
        $("#detailTable_loadMeisai>tbody").prepend($row);
        $addCount.val(addIndex + 1);
    }
    FixedMidashi.create();
    isModified_meisaiForm = true;

    if ($("#layerLevel1Container").css("display") === "block") {
        pagingFlag = true;
    }

    if (!pagingFlag && $("#loadMeisai_page").val() > 1) {
        //レイヤが非表示かつ先頭ページでない場合は先頭ページへ移動
        as_loadMeisai(aspit.getFormData(meisaiForm, null, "first"));
    } else {
        //待ち画像の非表示化
        aspit.closeLoadingWait();
    }
}

/**
 * 明細行の追加処理用の列情報リスト取得処理。
 *
 * @return {array} 列情報リスト
 */
function as_addMeisaiRow_createColList() {
    var colList = ["checkbox"];
    switch (meisaiForm.criteriaKubun.value) {
        case "1":
        case "2":
            colList = colList.concat(["店舗CD", "店舗部門名称", "納品日", "企業伝票番号", "区分", "受注数"]);
            break;
        case "3":
            if ($("#existsBumon").val() === "1") {
                colList = colList.concat(["部門名称"]);
            }
            colList = colList.concat(["納品日", "食材CD", "食材名称", "企業伝票番号", "区分", "受注数"]);
            break;
    }
    colList = colList.concat(["受注単位", "出荷数量", "出荷単位", "仕入単価", "本部マスタ単価", "仕入金額"]);
    if ($("#showTenpoTanka").val() === "1") {
        colList = colList.concat(["店舗仕入単価", "店舗マスタ単価", "店舗仕入金額"]);
    }
    colList = colList.concat(["発注入数", "マスタ単価差異", "明細備考"]);
    if ($("#showSummary").val() === "1") {
        colList = colList.concat(["摘要名称", "摘要文言"]);
    }
    colList = colList.concat(["ボタン"]);
    return colList;
}

/**
 * 明細行の追加処理用のセルjQueryオブジェクト作成処理。
 *
 * @param {object} vDataForAddMeisaiRow 明細行追加用データ
 * @param {string} colDef               列情報文字列
 * @param {boolean} modifyTanka         「単価を修正する」チェックボックスのチェック状態
 * @param {number} addIndex             追加行INDEX
 * @return {object} セル（<td>）のjQueryオブジェクト
 */
function as_addMeisaiRow_createCell(vDataForAddMeisaiRow, colDef, modifyTanka, addIndex) {
    var $cell = $("<td>");
    switch (colDef) {
        case "checkbox":
            //※このチェックボックスはダミーの為name無し
            var $checkbox = $("<input type=\"checkbox\">").prop("checked", true).prop("disabled", true);
            var $henpin = $("<input type=\"hidden\">").attr("name", "henpin_add_" + addIndex).val(vDataForAddMeisaiRow.henpin);
            $cell.addClass("checkbox").append($checkbox).append($henpin);
            switch (vDataForAddMeisaiRow.henpin) {
                case 0:
                    var $tenpoCode = $("<input type=\"hidden\">").attr("name", "tenpoCode_add_" + addIndex).val(vDataForAddMeisaiRow.tenpoCode);
                    var $bumonCode = $("<input type=\"hidden\">").attr("name", "bumonCode_add_" + addIndex).val(vDataForAddMeisaiRow.bumonCode);
                    var $shokuzaiCode = $("<input type=\"hidden\">").attr("name", "shokuzaiCode_add_" + addIndex).val(vDataForAddMeisaiRow.shokuzaiCode);
                    $cell.append($tenpoCode).append($bumonCode).append($shokuzaiCode);
                    break;
                case 1:
                    var $workRowNumber = $("<input type=\"hidden\">").attr("name", "workRowNumber_add_" + addIndex).val(vDataForAddMeisaiRow.workRowNumber);
                    $cell.append($workRowNumber);
                    break;
            }
            break;
        case "店舗CD":
            $cell.addClass("code").text(vDataForAddMeisaiRow.tenpoCode);
            break;
        case "店舗部門名称":
            $cell.addClass("tenpo-name").text(vDataForAddMeisaiRow.tenpoBumonName);
            break;
        case "部門名称":
            $cell.addClass("bumon-name").text(vDataForAddMeisaiRow.bumonName);
            break;
        case "食材CD":
            $cell.addClass("shokuzai-code").text(vDataForAddMeisaiRow.shokuzaiCode);
            break;
        case "食材名称":
            $cell.addClass("shokuzai-name").text(vDataForAddMeisaiRow.shokuzaiName);
            break;
        case "納品日":
            $cell.addClass("date").text(vDataForAddMeisaiRow.nouhinDate);
            break;
        case "企業伝票番号":
            $cell.addClass("denpyo-no");
            break;
        case "区分":
            $cell.addClass("kubun").text(vDataForAddMeisaiRow.henpin === 1 ? "返品" : "");
            break;
        case "受注数":
            $cell.addClass("amount");
            break;
        case "受注単位":
            $cell.addClass("unit").text(vDataForAddMeisaiRow.hacchuUnitName);
            break;
        case "出荷数量":
            var idShukkaAmount = "shukkaAmount_add_" + addIndex;
            var $shukkaAmount = $("<input type=\"text\">").attr("name", idShukkaAmount).attr("id", idShukkaAmount);
            $shukkaAmount.attr("maxlength", 11).addClass("numeric-11 shukka-amount-add");
            $shukkaAmount.data("henpin", vDataForAddMeisaiRow.henpin).data("addIndex", addIndex);
            $shukkaAmount.val(toData_ShukkaAmount(vDataForAddMeisaiRow.shukkaAmountValue));
            $cell.addClass("amount-input").append($shukkaAmount);
            break;
        case "出荷単位":
            $cell.addClass("unit").text(vDataForAddMeisaiRow.tankaUnitName);
            break;
        case "仕入単価":
            var idHonbuTanka = "tanka_add_" + addIndex;
            var $honbuTanka = $("<input type=\"text\">").attr("name", idHonbuTanka).attr("id", idHonbuTanka);
            $honbuTanka.attr("maxlength", 10).val(toData_Tanka(vDataForAddMeisaiRow.honbuTankaCurrent));
            $honbuTanka.addClass("numeric-10 honbu-tanka-add" + (modifyTanka || vDataForAddMeisaiRow.soubahinKubun > 0 ? "" : " display-none"));
            $honbuTanka.data("default", toData_Tanka(vDataForAddMeisaiRow.honbuTankaCurrent));
            $honbuTanka.data("master", toData_Tanka(vDataForAddMeisaiRow.honbuTanka));
            $honbuTanka.data("soubahin", (vDataForAddMeisaiRow.soubahinKubun > 0));
            $honbuTanka.data("honbuBaikaOldKigyo", toData_Tanka(vDataForAddMeisaiRow.honbuBaikaOldKigyo));
            $honbuTanka.data("honbuBaikaNewKigyo", toData_Tanka(vDataForAddMeisaiRow.honbuBaikaNewKigyo));
            $honbuTanka.data("honbuBaikaOldGyosha", toData_Tanka(vDataForAddMeisaiRow.honbuBaikaOldGyosha));
            $honbuTanka.data("honbuBaikaNewGyosha", toData_Tanka(vDataForAddMeisaiRow.honbuBaikaNewGyosha));
            $honbuTanka.data("honbuBaikaOldKigyoBefore", toData_Tanka(vDataForAddMeisaiRow.honbuBaikaOldKigyoBefore));
            $honbuTanka.data("honbuBaikaNewKigyoBefore", toData_Tanka(vDataForAddMeisaiRow.honbuBaikaNewKigyoBefore));
            $honbuTanka.data("honbuBaikaOldGyoshaBefore", toData_Tanka(vDataForAddMeisaiRow.honbuBaikaOldGyoshaBefore));
            $honbuTanka.data("honbuBaikaNewGyoshaBefore", toData_Tanka(vDataForAddMeisaiRow.honbuBaikaNewGyoshaBefore));
            $honbuTanka.data("addIndex", addIndex);
            $cell.addClass("tanka-input").append($honbuTanka);
            if (vDataForAddMeisaiRow.soubahinKubun === 0) {
                var $labelHonbuTanka = $("<span>").attr("id", "labelTankaAdd_" + addIndex).text(format_Tanka(vDataForAddMeisaiRow.honbuTankaCurrent));
                if (modifyTanka) {
                    $labelHonbuTanka.addClass("display-none");
                }
                $cell.append($labelHonbuTanka);
            }
            break;
        case "本部マスタ単価":
            $cell.addClass("tanka").text(format_Tanka(vDataForAddMeisaiRow.honbuTanka));
            break;
        case "仕入金額":
            var $honbuKingaku = $("<span>").attr("id", "kingaku_add_" + addIndex).text(vDataForAddMeisaiRow.honbuKingaku);
            $cell.addClass("kingaku").append($honbuKingaku);
            break;
        case "店舗仕入単価":
            if (vDataForAddMeisaiRow.enabledTenpoTanka) {
                var idTenpoTanka = "tenpoTanka_add_" + addIndex;
                var $tenpoTanka = $("<input type=\"text\">").attr("name", idTenpoTanka).attr("id", idTenpoTanka);
                $tenpoTanka.attr("maxlength", 10).val(toData_Tanka(vDataForAddMeisaiRow.tenpoTankaCurrent));
                $tenpoTanka.addClass("numeric-10 tenpo-tanka-add" + (modifyTanka || vDataForAddMeisaiRow.soubahinKubun > 0 ? "" : " display-none"));
                $tenpoTanka.data("default", toData_Tanka(vDataForAddMeisaiRow.tenpoTankaCurrent));
                $tenpoTanka.data("master", toData_Tanka(vDataForAddMeisaiRow.tenpoTanka));
                $tenpoTanka.data("soubahin", (vDataForAddMeisaiRow.soubahinKubun > 0));
                $tenpoTanka.data("tenpoTankaKubunOldKigyo", toData_Tanka(vDataForAddMeisaiRow.tenpoTankaKubunOldKigyo));
                $tenpoTanka.data("tenpoTankaKubunNewKigyo", toData_Tanka(vDataForAddMeisaiRow.tenpoTankaKubunNewKigyo));
                $tenpoTanka.data("tenpoTankaKubunOldGyosha", toData_Tanka(vDataForAddMeisaiRow.tenpoTankaKubunOldGyosha));
                $tenpoTanka.data("tenpoTankaKubunNewGyosha", toData_Tanka(vDataForAddMeisaiRow.tenpoTankaKubunNewGyosha));
                $tenpoTanka.data("tenpoBaikaOldKigyo", toData_Tanka(vDataForAddMeisaiRow.tenpoBaikaOldKigyo));
                $tenpoTanka.data("tenpoBaikaNewKigyo", toData_Tanka(vDataForAddMeisaiRow.tenpoBaikaNewKigyo));
                $tenpoTanka.data("tenpoBaikaOldGyosha", toData_Tanka(vDataForAddMeisaiRow.tenpoBaikaOldGyosha));
                $tenpoTanka.data("tenpoBaikaNewGyosha", toData_Tanka(vDataForAddMeisaiRow.tenpoBaikaNewGyosha));
                $tenpoTanka.data("tenpoBaikaOldKigyoBefore", toData_Tanka(vDataForAddMeisaiRow.tenpoBaikaOldKigyoBefore));
                $tenpoTanka.data("tenpoBaikaNewKigyoBefore", toData_Tanka(vDataForAddMeisaiRow.tenpoBaikaNewKigyoBefore));
                $tenpoTanka.data("tenpoBaikaOldGyoshaBefore", toData_Tanka(vDataForAddMeisaiRow.tenpoBaikaOldGyoshaBefore));
                $tenpoTanka.data("tenpoBaikaNewGyoshaBefore", toData_Tanka(vDataForAddMeisaiRow.tenpoBaikaNewGyoshaBefore));
                $tenpoTanka.data("useVmTanka", vDataForAddMeisaiRow.useVmTanka);
                $tenpoTanka.data("upRate", vDataForAddMeisaiRow.upRate);
                $tenpoTanka.data("upKingaku", vDataForAddMeisaiRow.upKingaku);
                $tenpoTanka.data("hasuMethod", vDataForAddMeisaiRow.hasuMethod);
                $tenpoTanka.data("hasuDigit", vDataForAddMeisaiRow.hasuDigit);
                $tenpoTanka.data("tenpoBaikaForCalculate", vDataForAddMeisaiRow.tenpoBaikaForCalculate);
                $tenpoTanka.data("tenpoTankaKubunForCalculate", vDataForAddMeisaiRow.tenpoTankaKubunForCalculate);
                $tenpoTanka.data("addIndex", addIndex);
                $cell.addClass("tanka-input").append($tenpoTanka);
                if (vDataForAddMeisaiRow.soubahinKubun === 0) {
                    var $labelTenpoTanka = $("<span>").attr("id", "labelTenpoTankaAdd_" + addIndex).text(format_Tanka(vDataForAddMeisaiRow.tenpoTankaCurrent));
                    if (modifyTanka) {
                        $labelTenpoTanka.addClass("display-none");
                    }
                    $cell.append($labelTenpoTanka);
                }
            }
            break;
        case "店舗マスタ単価":
            if (vDataForAddMeisaiRow.enabledTenpoTanka) {
                $cell.addClass("tanka").text(format_Tanka(vDataForAddMeisaiRow.tenpoTanka));
            }
            break;
        case "店舗仕入金額":
            if (vDataForAddMeisaiRow.enabledTenpoTanka) {
                var $tenpoKingaku = $("<span>").attr("id", "tenpoKingaku_add_" + addIndex).text(vDataForAddMeisaiRow.tenpoKingaku);
                $cell.addClass("kingaku").append($tenpoKingaku);
            }
            break;
        case "発注入数":
            $cell.addClass("irisu").text(format_Irisu(vDataForAddMeisaiRow.irisu));
            break;
        case "マスタ単価差異":
            var $diff = $("<span>").attr("id", "diff_add_" + addIndex).text(vDataForAddMeisaiRow.tankaDiff);
            $cell.addClass("diff").append($diff);
            break;
        case "明細備考":
            var $remarks;
            if (vDataForAddMeisaiRow.denpyoMeisaiInputTargetKubun > 0) {
                $remarks = $("<input type=\"text\">").attr("name", "remarks_add_" + addIndex);
                $remarks.attr("maxlength", 20).val(vDataForAddMeisaiRow.remarks);
                $remarks.addClass("width-full remarks-add");
                if (vDataForAddMeisaiRow.denpyoMeisaiInputTargetKubun === 1) {
                    $remarks.data("required", 1);
                    if (vDataForAddMeisaiRow.remarks === "") {
                        $cell.addClass("table-cell-error");
                    }
                } else {
                    $remarks.data("required", 0);
                }
            } else {
                $remarks = $("<span>").text(vDataForAddMeisaiRow.remarks);
            }
            $cell.addClass("text").append($remarks);
            break;
        case "摘要名称":
            $cell.addClass("text");
            break;
        case "摘要文言":
            $cell.addClass("text");
            break;
        case "ボタン":
            var $button = $("<div>").text("行削除");
            $button.addClass("text-button action-button action-delete-row").data("addIndex", addIndex);
            if (vDataForAddMeisaiRow.henpin === 1) {
                $button.data("motoRowIndex", vDataForAddMeisaiRow.rowIndex);
            }
            $cell.addClass("button").append($button);
            break;
    }
    return $cell;
}

//endregion

//region 明細部のフォーマット用の関数

/**
 * 売価文字列の小数部２桁のフォーマット処理（カンマ区切りする）。
 *
 * @param {string} value 売価文字列
 * @return {string} フォーマット済み文字列
 */
function format_Tanka(value) {
    return aspit.numberFormat(aspit.removeComma(value), 2);
}

/**
 * 入数文字列の小数部３桁のフォーマット処理（カンマ区切りする）。
 *
 * @param {string} value 入数文字列
 * @return {string} フォーマット済み文字列
 */
function format_Irisu(value) {
    return aspit.numberFormat(aspit.removeComma(value), 3);
}

/**
 * 出荷数量文字列の小数部３桁のフォーマット処理（カンマ区切りしない）。
 *
 * @param {string} value 売価文字列
 * @return {string} フォーマット済み文字列
 */
function toData_ShukkaAmount(value) {
    return aspit.numberFormat(aspit.removeComma(value), 3, true);
}

/**
 * 売価文字列の小数部２桁のフォーマット処理（カンマ区切りしない）。
 *
 * @param {string} value 売価文字列
 * @return {string} フォーマット済み文字列
 */
function toData_Tanka(value) {
    return aspit.numberFormat(aspit.removeComma(value), 2, true);
}

//endregion

//region loadLayerChoiceTenpoBumon用の関数（店舗部門選択レイヤ）

/**
 * レイヤ表示処理。
 *
 * @param {object} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {object} vSelectedData ここまでの選択されたデータ
 */
function as_loadLayerChoiceTenpoBumon(vData, vSelectedData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerChoiceTenpoBumon"
        , url: URL_LOAD_LAYER_CHOICE_TENPO_BUMON
        , data: vData
        , success: function () {
            var resultCode = $("#resultCode_loadLayerChoiceTenpoBumon").val() - 0;
            switch (resultCode) {
                case CODE_SUCCESSFUL:
                    //レイヤを初期化して表示
                    aspit.openLayer(xLayerLevel);
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    break;
                case CODE_NO_RECORD:
                    if (vSelectedData["shokuzaiCode"]) {
                        as_addMeisaiRow(vSelectedData);
                    } else {
                        as_loadLayer_shiiresakiShokuzaiSearch(vSelectedData, 1);
                    }
                    break;
                default:
                    as_errorLogic_forMeisaiAction("明細追加に失敗しました。\n検索処理から再度行ってください。");
                    break;
            }
        }
        , error: function () {
            as_errorLogic_forMeisaiAction("明細追加に失敗しました。\n検索処理から再度行ってください。");
        }
    });
}

/**
 * loadChoiceTenpoBumonMeisaiボタン押下時処理。
 */
function asOnClick_loadChoiceTenpoBumonMeisai() {
    //入力検索条件を検証する
    if (!afValidate_loadChoiceTenpoBumonMeisai()) {
        return;
    }
    var xMergeData = [{
        "name": "search",
        "value": "1"
    }];

    //検索実行
    as_loadChoiceTenpoBumonMeisai(aspit.getFormData(layerChoiceTenpoBumon, xMergeData, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadChoiceTenpoBumonMeisai() {
    var choice = $(layerChoiceTenpoBumon.choice).val();
    var $codeFrom, $codeTo, $name;
    if (choice === "tenpo" || choice === "tenpo_bumon") {
        //店舗コード：コードチェック(最大4桁)・大小比較チェック
        $codeFrom = $(layerChoiceTenpoBumon.tenpoCodeFrom);
        $codeTo = $(layerChoiceTenpoBumon.tenpoCodeTo);
        if (!aspit.validateNumericCode1($codeFrom, "店舗コード(開始)", 4)) {
            return false;
        }
        if (!aspit.validateNumericCode1($codeTo, "店舗コード(終了)", 4)) {
            return false;
        }
        if (!aspit.validateCompareNumeric($codeFrom, $codeTo, "店舗コード")) {
            return false;
        }

        //店舗名：最大長チェック(最大50桁)
        $name = $(layerChoiceTenpoBumon.tenpoName);
        if (!aspit.validateMaxLength($name, "店舗名", 50)) {
            return false;
        }
    }

    if (choice === "bumon" || choice === "tenpo_bumon") {
        //部門コード：コードチェック(最大4桁)・大小比較チェック
        $codeFrom = $(layerChoiceTenpoBumon.bumonCodeFrom);
        $codeTo = $(layerChoiceTenpoBumon.bumonCodeTo);
        if (!aspit.validateNumericCode1($codeFrom, "部門コード(開始)", 4)) {
            return false;
        }
        if (!aspit.validateNumericCode1($codeTo, "部門コード(終了)", 4)) {
            return false;
        }
        if (!aspit.validateCompareNumeric($codeFrom, $codeTo, "部門コード")) {
            return false;
        }

        //部門名：最大長チェック(最大50桁)
        $name = $(layerChoiceTenpoBumon.bumonName);
        if (!aspit.validateMaxLength($name, "部門名", 50)) {
            return false;
        }
    }

    //チェックOK
    return true;
}

/**
 * loadChoiceTenpoBumonMeisai用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadChoiceTenpoBumonMeisai(vObj, vPaginatorName) {
    //検索実行
    as_loadChoiceTenpoBumonMeisai(aspit.getFormData(layerChoiceTenpoBumon_meisaiForm, null, vPaginatorName));
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadChoiceTenpoBumonMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Divをクリア
    $("#loadLayerChoiceTenpoBumon_meisaiContainer").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#loadLayerChoiceTenpoBumon_meisaiContainer"
        , name: "as_loadChoiceTenpoBumonMeisai"
        , url: URL_LOAD_CHOICE_TENPO_BUMON_MEISAI
        , data: vData
        , success: function () {
            //明細表示＆縦位置調整
            aspit.adjustLayerVerticalPosition($("#layerLevel1Container"));
        }
        , error: function (responseText) {
            //Ajaxエラー
            $("body").empty().append(responseText);
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 店舗選択レイヤの追加ボタン押下時処理
 *
 * @param {object} vObj 押下された追加ボタンオブジェクト
 */
function asOnClick_Add_Tenpo(vObj) {
    aspit.log(vObj, "asOnClick_Add_Tenpo");
    var $actionAddMeisai = $("#actionAddMeisai");
    var xKigyoCode = $actionAddMeisai.data("kigyoCode");
    var xTenpoCode = $(vObj).data("tenpoCode");
    var xTenpoName = $(vObj).data("tenpoName");
    var xBumonCode = $actionAddMeisai.data("bumonCode");
    var xBumonName = $actionAddMeisai.data("bumonName");
    var xShokuzaiCode = $actionAddMeisai.data("shokuzaiCode");
    var xSelectedData = {
        "kigyoCode": xKigyoCode,
        "tenpoCode": xTenpoCode,
        "tenpoName": xTenpoName,
        "bumonCode": xBumonCode,
        "bumonName": xBumonName,
        "shokuzaiCode": xShokuzaiCode
    };
    var $addedTenpoBumonList = $(layerChoiceTenpoBumon_meisaiForm.addedTenpoBumonList);
    var addedTenpoBumonList = $addedTenpoBumonList.val().split(",");
    addedTenpoBumonList.push(xTenpoCode);
    addedTenpoBumonList = _.filter(_.uniq(addedTenpoBumonList), function (str) {
        return (str !== "");
    });
    $addedTenpoBumonList.val(addedTenpoBumonList.join(","));
    $(vObj).parent().text("追加済");
    if (xShokuzaiCode) {
        as_addMeisaiRow(xSelectedData);
    } else {
        //食材追加レイヤを表示
        as_loadLayer_shiiresakiShokuzaiSearch(xSelectedData, 2);
    }
}

/**
 * 店舗部門選択レイヤの追加ボタン押下時処理
 *
 * @param {object} vObj 押下された追加ボタンオブジェクト
 */
function asOnClick_Add_TenpoBumon(vObj) {
    aspit.log(vObj, "asOnClick_Add_TenpoBumon");
    var $actionAddMeisai = $("#actionAddMeisai");
    var xKigyoCode = $actionAddMeisai.data("kigyoCode");
    var xTenpoCode = $(vObj).data("tenpoCode");
    var xTenpoName = $(vObj).data("tenpoName");
    var xBumonCode = $(vObj).data("bumonCode");
    var xBumonName = $(vObj).data("bumonName");
    var xShokuzaiCode = $actionAddMeisai.data("shokuzaiCode");
    var xSelectedData = {
        "kigyoCode": xKigyoCode,
        "tenpoCode": xTenpoCode,
        "tenpoName": xTenpoName,
        "bumonCode": xBumonCode,
        "bumonName": xBumonName,
        "shokuzaiCode": xShokuzaiCode
    };
    var $addedTenpoBumonList = $(layerChoiceTenpoBumon_meisaiForm.addedTenpoBumonList);
    var addedTenpoBumonList = $addedTenpoBumonList.val().split(",");
    addedTenpoBumonList.push(xTenpoCode * 1000 + xBumonCode);
    addedTenpoBumonList = _.filter(_.uniq(addedTenpoBumonList), function (str) {
        return (str !== "");
    });
    $addedTenpoBumonList.val(addedTenpoBumonList.join(","));
    $(vObj).parent().text("追加済");
    if (xShokuzaiCode) {
        as_addMeisaiRow(xSelectedData);
    } else {
        //食材追加レイヤを表示
        as_loadLayer_shiiresakiShokuzaiSearch(xSelectedData, 2);
    }
}

/**
 * 部門選択レイヤの追加ボタン押下時処理
 *
 * @param {object} vObj 押下された追加ボタンオブジェクト
 */
function asOnClick_Add_Bumon(vObj) {
    aspit.log(vObj, "asOnClick_Add_Bumon");
    var $actionAddMeisai = $("#actionAddMeisai");
    var xKigyoCode = $actionAddMeisai.data("kigyoCode");
    var xTenpoCode = $actionAddMeisai.data("tenpoCode");
    var xTenpoName = $actionAddMeisai.data("tenpoName");
    var xBumonCode = $(vObj).data("bumonCode");
    var xBumonName = $(vObj).data("bumonName");
    var xShokuzaiCode = $actionAddMeisai.data("shokuzaiCode");
    var xSelectedData = {
        "kigyoCode": xKigyoCode,
        "tenpoCode": xTenpoCode,
        "tenpoName": xTenpoName,
        "bumonCode": xBumonCode,
        "bumonName": xBumonName,
        "shokuzaiCode": xShokuzaiCode
    };
    var $addedTenpoBumonList = $(layerChoiceTenpoBumon_meisaiForm.addedTenpoBumonList);
    var addedTenpoBumonList = $addedTenpoBumonList.val().split(",");
    addedTenpoBumonList.push(xBumonCode);
    addedTenpoBumonList = _.filter(_.uniq(addedTenpoBumonList), function (str) {
        return (str !== "");
    });
    $addedTenpoBumonList.val(addedTenpoBumonList.join(","));
    $(vObj).parent().text("追加済");
    if (xShokuzaiCode) {
        as_addMeisaiRow(xSelectedData);
    } else {
        //食材追加レイヤを表示
        as_loadLayer_shiiresakiShokuzaiSearch(xSelectedData, 2);
    }
}

//endregion

//region 食材追加レイヤ表示用の関数（通常のaspit.addTextSearchLayer()では都合が悪いため）

/**
 * 食材追加レイヤ表示要求処理
 *
 * @param {object} vSelectedData ここまでの選択されたデータ
 * @param {number} vLayerLevel   レイヤ階層値。1 or 2。
 */
function as_loadLayer_shiiresakiShokuzaiSearch(vSelectedData, vLayerLevel) {
    var xType = "shiiresakiShokuzai";
    var xTextSelector = "";
    var xLabelSelector = "";
    var xCriteriaFactory = function () {
        var eigyoshoCode = "";
        if (meisaiForm.eigyosho) {
            eigyoshoCode = $(meisaiForm.eigyosho).val();
        }
        var deliveryPatternCode = $(meisaiForm.shiiresakiDeliveryPattern).val();
        var deliveryPatternName = $("#shiiresakiDeliveryPattern>option[value=" + deliveryPatternCode + "]").text();
        var nouhinDate = $(meisaiForm.targetDateFrom).val();
        var callback = function (vShokuzai) {
            if (vShokuzai) {
                vShokuzai["kigyoCode"] = vSelectedData["kigyoCode"];
                vShokuzai["tenpoCode"] = vSelectedData["tenpoCode"];
                vShokuzai["tenpoName"] = vSelectedData["tenpoName"];
                vShokuzai["bumonCode"] = vSelectedData["bumonCode"];
                vShokuzai["bumonName"] = vSelectedData["bumonName"];
                as_addMeisaiRow(vShokuzai);
            }
        };
        return {
            "eigyoshoCode": eigyoshoCode,
            "kigyoCode": vSelectedData["kigyoCode"],
            "tenpoCode": vSelectedData["tenpoCode"],
            "nouhinDate": nouhinDate,
            "deliveryPatternFixed": deliveryPatternCode > "",
            "deliveryPatternCode": deliveryPatternCode,
            "deliveryPatternName": deliveryPatternName,
            "callback": callback,
            "disableAddedDelivery": 1,
            "repeatAdding": 0
        };
    };
    var $xLayerWrapper = $("#layerLevel" + vLayerLevel + "Container");
    var xData = xCriteriaFactory();
    xData["fcmode"] = FC_MODE;
    xData["baseDate"] = BASE_DATE;
    xData["tenpoKubun"] = TENPO_KUBUN;
    xData["type"] = xType;
    xData["textSelector"] = xTextSelector;
    xData["labelSelector"] = xLabelSelector;
    xData["_csrfToken"] = formSearchLayer._csrfToken.value;
    xData["layerLevel"] = vLayerLevel;
    xData["programid"] = PROGRAMID;
    //明細Div・レイヤラッパーをクリア
    $xLayerWrapper.empty();
    //Ajax呼び出し
    aspit.load({
        selector: $xLayerWrapper.selector,
        name: "openTextSearchLayer",
        url: formSearchLayer.action,
        data: xData,
        success: function () {
            aspit.apiSearch[xType].initialize(vLayerLevel, xType, xTextSelector, xLabelSelector, xCriteriaFactory);
            aspit.openLayer(vLayerLevel);
            //３秒後に処理待ち画像非表示化（通常はレイヤ側のinitialize()）で非表示化
            window.setTimeout(function () {
                aspit.closeLoadingWait();
            }, 3000);
        },
        error: function (responseText) {
            //Ajaxエラー
            $("body").empty().append(responseText);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });

}

//endregion

//region gotoTjf040用の関数（未出荷一覧への画面遷移）

/**
 * gotoTjf040ボタン押下時処理。
 */
function asOnClick_gotoTjf040() {
    if (afConfirmForPageClosing()) {
        gotoTjf040Form.submit();
    }
}

//endregion

//region gotoTjf050用の関数（出荷確定一覧への画面遷移）

/**
 * gotoTjf050ボタン押下時処理。
 */
function asOnClick_gotoTjf050() {
    if (afConfirmForPageClosing()) {
        gotoTjf050Form.submit();
    }
}

//endregion

//region gotoTjr080用の関数（納品明細書への画面遷移）

/**
 * gotoTjr080ボタン押下時処理。
 */
function asOnClick_gotoTjr080() {
    if (afConfirmForPageClosing()) {
        gotoTjr080Form.submit();
    }
}

//endregion

//region gotoTjf060用の関数（売上伝票への画面遷移）

/**
 * gotoTjf060ボタン押下時処理。
 *
 * @param {number} vDenpyoKubun 伝票区分
 */
function asOnClick_gotoTjf060(vDenpyoKubun) {
    if (afConfirmForPageClosing()) {
        gotoTjf060Form.denpyoKubun.value = vDenpyoKubun;
        gotoTjf060Form.submit();
    }
}

//endregion
