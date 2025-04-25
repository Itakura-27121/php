/*以下、グローバル変数定義 */
/*global URL_UPDATE: false */
/*global URL_PREVIEW: false */
/*global URL_WAIT_PDF: false */
/*global URL_GET_SETTING_LIST: false */
/*global URL_GET_USE_HACCHU_GROUP: false */
// noinspection JSDeprecatedSymbols String.substr()に対する警告を抑止

/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global MIN_YEAR_NOUHIN: false */
/*global MAX_YEAR_NOUHIN: false */
/*global MIN_YEAR_URIAGE: false */
/*global MAX_YEAR_URIAGE: false */
/*global MIN_YEAR_PICKING: false */
/*global MAX_YEAR_PICKING: false */
/*global MIN_YEAR_USEFUL: false */
/*global MAX_YEAR_USEFUL: false */

/*global REQUEST_DATA_IS_MODIFY: false */
/*global REQUEST_DATA_MOTO_PROGRAM_ID: false */
/*global REQUEST_DATA_DENPYO_NUMBER: false */
/*global REQUEST_DATA_DENPYO_KUBUN: false */
/*global TEMP_MOTO_PROGRAM_ID: false */
/*global DEFAULT_KIGYO_CODE: false */
/*global DEFAULT_SHIIRESAKI_CODE: false */
/*global DEFAULT_EIGYOSHO_CODE: false */
/*global DEFAULT_TENPO_CODE: false */
/*global DEFAULT_BUMON_CODE: false */
/*global DEFAULT_KAMOKU_CODE: false */
/*global DEFAULT_JUCHU_SHIIRESAKI_CODE: false */
/*global DEFAULT_JUCHU_EIGYOSHO_CODE: false */
/*global DEFAULT_SHIIRESAKI_DELIVERY_PATTERN_CODE: false */
/*global EDIT_KUBUN: false */
/*global RESULT_MESSAGE_FOR_EDIT_KUBUN: false */
/*global FC_KUBUN: false */
/*global IS_SHOW_TENPO_COLUMN: false */
/*global IS_SOFT_MERIT_USEFUL: false */
/*global USEFUL_DATE_USE_KUBUN: false */
/*global IS_DISABLE_KAMOKU_SELECT: false */
/*global IS_SHOW_ISAN_INFO: false */
/*global isKigyo: false */
/*global isChoai: false */
/*global existHacchuGroup: false */
/*global showChoaiSaki: false */
/*global existAllEigyoshoControlFlg: false */
/*global URL_BLANK: false */
/*global gotoTjf040Form: false */
/*global gotoTjf050Form: false */
/*global gotoTjf060Form: false */

/**
 * 「売上伝票」画面用JavaScriptファイル
 *
 * @version Rev 19.3.11  No.18_015 軽減税率対応 s-57 新規作成 by 村井
 * @version Rev 19.5.9   No.18_015 軽減税率対応 s-57 ロジック実装 by 川村
 * @version Rev 23.5.16  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 * @version Rev 23.12.1  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 吉村
 * @version Rev 24.3.13  V2A9-1008 伝票の複写登録機能（s-1309）by 川上
 * @version Rev 24.4.5   V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11339) by 阿部
 * @version Rev 24.7.19  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 吉村
 * @version Rev 24.9.19  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1332） by 白水
 * @version Rev 24.11.13 V2A9-1065 取扱開始日前の食材が伝票登録されることを防ぐ改修（s-1199） by 伊藤
 * @version Rev 25.1.6   V2A9-1081 トーホー様買掛案件の追加対応2次（s-1343） by 川村
 */

/**
 * 〇データフォームの要素定義
 * @typedef {Object} dataForm
 * @property {Object} oldTaxRateFlag
 * @property {Object} motoDenpyoNumber
 * @property {Object} returnMotoYM
 * @property {Object} nouhinDate
 * @property {Object} uriageDate
 * @property {Object} pickingDate
 * @property {Object} usefulDate
 * @property {Object} taxRateDisplaySwitch
 * @property {Object} remarksList
 * @property {Object} modifyTanka
 *
 * 〇tjf040遷移用フォームの要素定義
 * @typedef {Object} gotoTjf040Form
 *
 * 〇tjf050遷移用フォームの要素定義
 * @typedef {Object} gotoTjf050Form
 *
 * 〇tjf060遷移フォームの要素定義
 * @typedef {Object} gotoTjf060Form
 * @property {Object} motoProgramId
 * @property {Object} isModify
 * @property {Object} kigyoCode
 * @property {Object} denpyoNumber
 * @property {Object} denpyoKubun
 * @property {Object} motoDenpyoNumber
 * @property {Object} popup
 * @property {Object} nouhinDate
 * @property {Object} uriageDate
 * @property {Object} pickingDate
 * @property {Object} usefulDate
 * @property {Object} tenpoCode
 * @property {Object} bumonCode
 * @property {Object} kamokuCode
 * @property {Object} shiiresakiDeliveryPatternCode
 * @property {Object} paymentKubun
 * @property {Object} oldTaxRateFlag
 * @property {Object} eigyoshoCode
 * @property {Object} juchuShiiresakiCode
 * @property {Object} juchuEigyoshoCode
 * @property {Object} denpyoType
 * @property {Object} directDelivery
 * @property {Object} choaiSakiCode
 * @property {Object} meisaiKeepFlag
 *
 * 〇tmfk20ポップアップ用フォームの要素定義
 * @typedef {Object} openTmfk20Form
 * @property {Object} hidStartMode
 */

//DateObj
let nouhinDate;
let uriageDate;
let pickingDate;
let usefulDate;

//編集フラグ
let isModified_dataForm;

//セレクトボックス用のDeferredインタフェース
let dfd_kigyo;
let dfd_tenpo;
let dfd_bumon;
let dfd_kamoku;
let dfd_shiiresakiDeliveryPattern;
let dfd_shiiresaki;
let dfd_eigyosho;
let dfd_eigyoshoCell;
let dfd_juchuShiiresaki;
let dfd_juchuEigyosho;
let dfd_juchuEigyoshoCell;

//伝票種別の管理用
let denpyoTypeObj = {"value": "", "prevValue": ""};

//発注グループを使うかどうか
let dfd_useHacchuGroup;
let useHacchuGroup = false;

// ポップアップウィンドウ
let windowTmfk20;

// マスタ値（企業変更で変動する）
let fcKubun = FC_KUBUN;
let isShowTenpoColumn = IS_SHOW_TENPO_COLUMN;
let isSoftMeritUseful = IS_SOFT_MERIT_USEFUL;
let usefulDateUseKubun = USEFUL_DATE_USE_KUBUN;
let isDisable_kamokuSelect = IS_DISABLE_KAMOKU_SELECT;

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
    if (!$("#denpyoHeader1Table").length) {
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandOpenTmfk20":
                //設定状況確認画面（コマンドリスト）
                openWindowTmfk20();
                break;
            case "commandGotoTjf040":
                //未出荷一覧（コマンドリスト）
                if (afConfirmForPageClosing()) {
                    gotoTjf040Form.submit();
                }
                break;
            case "commandGotoTjf050":
                //出荷確定一覧（コマンドリスト）
                if (afConfirmForPageClosing()) {
                    gotoTjf050Form.submit();
                }
                break;
            case "commandGotoTjf060_DifferDenpyo":
                //差分伝票登録（コマンドリスト）
                asOnClick_commandGotoTjf060(0);
                break;
            case "commandGotoTjf060_HenpinDenpyo":
                //返品伝票登録（コマンドリスト）
                asOnClick_commandGotoTjf060(1);
                break;
            case "commandGotoTjf060_UriageDenpyo":
                //売上伝票登録（コマンドリスト）
                asOnClick_commandGotoTjf060(0);
                break;
            case "commandUpdate":
                //確定（コマンドリスト）
                asOnClick_update();
                break;
            case "actionGotoTjf060_ModifyDenpyo":
                //修正を行う
                gotoTjf060_afterUpdated(1, 0);
                break;
            case "actionPreviewPdf":
                //納品明細書を出力する
                asOnClickPreviewPdf();
                break;
            case "actionGotoTjf060_UriageDenpyoContinue":
                //続けて新規伝票登録を行う
                gotoTjf060_afterUpdated(0, 0);
                break;
            case "actionGotoTjf060_UriageMeisaiContinue":
                //明細を保持して新規伝票登録を行う
                gotoTjf060_afterUpdated(0, 1);
                break;
            case "actionGoBack":
                //一覧に戻る
                switch (TEMP_MOTO_PROGRAM_ID) {
                    case "tjf040":
                        gotoTjf040Form.submit();
                        break;
                    case "tjf050":
                        gotoTjf050Form.submit();
                        break;
                    default:
                        //本来あり得ない
                        asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
                        break;
                }
                break;
            case "actionUpdateTankaByMaster":
                //マスタ単価更新
                asOnClick_UpdateTankaByMaster();
                break;
            case "actionResetDenpyo":
                //伝票取消
                asOnClick_resetDenpyo();
                break;
            case "actionModify_ClearIsan":
                //違算消込
                asOnClick_ClearIsan();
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
            case "img_nouhinDate_calender":
                //納品日（カレンダー）
                nouhinDate.openCalendar();
                break;
            case "img_uriageDate_calender":
                //売上日（カレンダー）
                uriageDate.openCalendar();
                break;
            case "img_pickingDate_calender":
                //ピッキング日（カレンダー）
                pickingDate.openCalendar();
                break;
            case "img_usefulDate_calender":
                //使用日（カレンダー）
                usefulDate.openCalendar();
                break;
            default:
                const $button = $(this);
                if ($button.hasClass("image-calender")) {
                    const xFieldPrefix = $button.data("fieldPrefix");
                    const xDefaultDate = $("#" + xFieldPrefix).val();
                    const xChoiceCallback = function (vFieldPrefix, vDate) {
                        $("#" + vFieldPrefix + "_MD").text(moment(vDate, "YYYY/MM/DD").format("MM/DD"));
                    };
                    aspit.openCalendarByPrefix(xFieldPrefix, "実施日", xChoiceCallback, xDefaultDate, MIN_YEAR, MAX_YEAR);
                } else if ($button.hasClass("action-delete-row")) {
                    //行削除（ボタン）
                    asOnClick_deleteRow(this);
                    asChangeUseEndShokuzai();
                } else if ($button.hasClass("isan-show-button")) {
                    //違算表示（ボタン）
                    asToggleIsanInfo();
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
    nouhinDate = aspit.getDateObj("nouhinDate", $("#nouhinDateName").text(), "", MIN_YEAR_NOUHIN, MAX_YEAR_NOUHIN);
    uriageDate = aspit.getDateObj("uriageDate", $("#uriageDateName").text(), "", MIN_YEAR_URIAGE, MAX_YEAR_URIAGE);
    pickingDate = aspit.getDateObj("pickingDate", "ﾋﾟｯｷﾝｸﾞ日", "", MIN_YEAR_PICKING, MAX_YEAR_PICKING);
    usefulDate = aspit.getDateObj("usefulDate", "使用日", "", MIN_YEAR_USEFUL, MAX_YEAR_USEFUL);
    aspit.setCalenderCallChangeEvent();

    if (aspit.isSmartphone()) {
        /*--------------------
         * 三角アイコン押下による伝票情報表示切替イベント割り当て
         */
        const xGetToggleTarget = function (vObj) {
            return $(vObj).parents("table").find(".criteria-cell-label-search").parent("tr:not(.not-show)");
        };
        aspit.addArrowButtonClickEvent(xGetToggleTarget);
    }

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    const $kigyo = $("#kigyo");
    const $shiiresaki = $("#shiiresaki");
    const $tenpo = $("#tenpo");
    //企業セレクト用
    let kigyoCriteriaFactory;
    if (isKigyo) {
        dfd_kigyo = aspit.createDummyDeferred();
    } else {
        if (!REQUEST_DATA_IS_MODIFY) {
            kigyoCriteriaFactory = function () {
                return {
                    "isChoai": isChoai ? 1 : 0,
                    "excludeUnavailable": 1,
                    "eigyoshoCode": existAllEigyoshoControlFlg ? "9999" : ""
                };
            };
            dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, DEFAULT_KIGYO_CODE, false, [{
                value: "0", text: "選択無し"
            }]);
        } else {
            dfd_kigyo = aspit.createDummyDeferred();
        }
    }
    //仕入先セレクト用
    let shiiresakiCriteriaFactory;
    if (isKigyo) {
        if (!REQUEST_DATA_IS_MODIFY) {
            shiiresakiCriteriaFactory = function () {
                return {
                    "hasShokuzaiZaiko": 1
                };
            };
            dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresaki", "#shiiresaki", "code", "name", shiiresakiCriteriaFactory, DEFAULT_SHIIRESAKI_CODE, false, [{
                value: "0", text: "選択無し"
            }]);
        } else {
            dfd_shiiresaki = aspit.createDummyDeferred();
        }
    } else {
        dfd_shiiresaki = aspit.createDummyDeferred();
    }
    //店舗セレクト用
    let tenpoCriteriaFactory;
    if (!REQUEST_DATA_IS_MODIFY) {
        if (isKigyo) {
            tenpoCriteriaFactory = function () {
                const xShiiresakiCode = $shiiresaki.val();
                return {
                    "isChoai": isChoai ? 1 : 0,
                    "excludeUnavailable": 1,
                    "shiiresakiFilter": 1,
                    "shiiresakiCode": xShiiresakiCode,
                    "fixOnly": (xShiiresakiCode === "0"),
                };
            };
        } else {
            tenpoCriteriaFactory = function () {
                const xKigyoCode = $kigyo.val();
                return {
                    "isChoai": isChoai ? 1 : 0,
                    "excludeUnavailable": 1,
                    "kigyoCode": xKigyoCode,
                    "fixOnly": (xKigyoCode === "0"),
                    "eigyoshoCode": existAllEigyoshoControlFlg ? "9999" : ""
                };
            };
        }
        dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "code", "name", tenpoCriteriaFactory, DEFAULT_TENPO_CODE, false, [{
            value: "0", text: "選択無し"
        }]);
    } else {
        dfd_tenpo = aspit.createDummyDeferred();
    }
    //受注仕入先セレクト用
    const $juchuShiiresaki = $("#juchuShiiresaki");
    if (isKigyo) {
        dfd_juchuShiiresaki = aspit.createDummyDeferred();
    } else {
        if (isChoai) {
            const juchuShiiresakiCriteriaFactory = function () {
                const xTenpoCode = $tenpo.val();
                return {"isChoai": 1, "kigyoCode": $kigyo.val(), "tenpoCode": xTenpoCode, "fixOnly": (xTenpoCode === "0")};
            };
            dfd_juchuShiiresaki = aspit.createSelectboxDeferred("shiiresaki", "#juchuShiiresaki", "code", "name", juchuShiiresakiCriteriaFactory, DEFAULT_JUCHU_SHIIRESAKI_CODE, false, [{
                value: "0", text: "選択無し"
            }]);
        } else {
            dfd_juchuShiiresaki = aspit.createDummyDeferred();
        }
    }
    //発注グループ利用判定用
    if (isKigyo) {
        dfd_useHacchuGroup = aspit.createDummyDeferred();
    } else {
        if (existHacchuGroup) {
            dfd_useHacchuGroup = () => {
                const dfd = $.Deferred();
                let xMergeData = [
                    {"name": "kigyoCode", "value": $kigyo.val()},
                    {"name": "shiiresakiCode", "value": $juchuShiiresaki.val()},
                    {"name": "isChoai", "value": isChoai ? 1 : 0}
                ];
                const xData = aspit.getFormData(null, xMergeData);
                aspit.log(xData, "getUseHacchuGroup");
                aspit.ajaxJSON({
                    name: "getUseHacchuGroup",
                    url: URL_GET_USE_HACCHU_GROUP,
                    data: xData,
                    success: function (json) {
                        /**
                         * @typedef json
                         * @property useHacchuGroup
                         */
                        if (json.resultCode === CODE_SUCCESSFUL) {
                            useHacchuGroup = json.useHacchuGroup;
                            dfd.resolve();
                        } else {
                            dfd.reject();
                            aspit.log(getAspitMessage(json.resultCode), "getUseHacchuGroup");
                        }
                    },
                    error: function () {
                        dfd.reject();
                    }
                });
                return dfd.promise();
            };
        } else {
            dfd_useHacchuGroup = aspit.createDummyDeferred();
        }
    }
    //営業所セレクト用
    if (isKigyo) {
        dfd_eigyosho = aspit.createDummyDeferred();
    } else {
        if (existHacchuGroup) {
            const eigyoshoCriteriaFactory = function () {
                return {"appendZeroValue": 1};
            };
            dfd_eigyosho = aspit.createSelectboxDeferred("eigyosho", "#eigyosho", "code", "name", eigyoshoCriteriaFactory, DEFAULT_EIGYOSHO_CODE, false, [{
                value: "-1", text: "選択無し"
            }]);
        } else {
            dfd_eigyosho = aspit.createDummyDeferred();
        }
    }
    dfd_eigyoshoCell = () => {
        const $eigyosho = $("#eigyosho");
        const $eigyoshoName = $("#eigyoshoName");
        if ($eigyosho.is("select")) {
            $eigyosho.empty();
            if (useHacchuGroup) {
                $eigyoshoName.addClass("display-none");
                $eigyosho.removeClass("display-none");
                return dfd_eigyosho();
            } else {
                const dfd = $.Deferred();
                $eigyosho.addClass("display-none");
                $eigyoshoName.removeClass("display-none");
                dfd.resolve();
                return dfd.promise();
            }
        } else {
            return true;
        }
    };
    //受注営業所セレクト用
    if (isKigyo) {
        dfd_juchuEigyosho = aspit.createDummyDeferred();
    } else {
        if (isChoai) {
            const juchuEigyoshoCriteriaFactory = function () {
                const xShiiresakiCode = $juchuShiiresaki.val();
                return {"appendZeroValue": 1, "isChoai": 1, "shiiresakiCode": xShiiresakiCode, "fixOnly": (xShiiresakiCode === "0")};
            };
            dfd_juchuEigyosho = aspit.createSelectboxDeferred("eigyosho", "#juchuEigyosho", "code", "name", juchuEigyoshoCriteriaFactory, DEFAULT_JUCHU_EIGYOSHO_CODE, false, [{
                value: "-1", text: "選択無し"
            }]);
        } else {
            dfd_juchuEigyosho = aspit.createDummyDeferred();
        }
    }
    dfd_juchuEigyoshoCell = () => {
        const $juchuEigyosho = $("#juchuEigyosho");
        const $juchuEigyoshoName = $("#juchuEigyoshoName");
        if ($juchuEigyosho.is("select")) {
            if (useHacchuGroup) {
                $juchuEigyoshoName.addClass("display-none");
                $juchuEigyosho.removeClass("display-none");
                return dfd_juchuEigyosho();
            } else {
                const dfd = $.Deferred();
                $juchuEigyosho.addClass("display-none");
                $juchuEigyoshoName.removeClass("display-none");
                dfd.resolve();
                return dfd.promise();
            }
        } else {
            return true;
        }
    };
    if (!REQUEST_DATA_IS_MODIFY) {
        //部門セレクト用
        let bumonCriteriaFactory;
        if (isKigyo) {
            bumonCriteriaFactory = function () {
                const xTenpoCode = $tenpo.val();
                return {
                    "tenpoCode": xTenpoCode, "fixOnly": (xTenpoCode === "0")
                };
            };
        } else {
            bumonCriteriaFactory = function () {
                const xKigyoCode = $kigyo.val();
                const xTenpoCode = $tenpo.val();
                return {
                    "isChoai": isChoai ? 1 : 0,
                    "kigyoCode": xKigyoCode,
                    "tenpoCode": xTenpoCode,
                    "fixOnly": (xKigyoCode === "0" || xTenpoCode === "0"),
                    "eigyoshoCode": existAllEigyoshoControlFlg ? "9999" : ""
                };
            };
        }
        dfd_bumon = aspit.createSelectboxDeferred("bumon", "#bumon", "code", "name", bumonCriteriaFactory, DEFAULT_BUMON_CODE, false, [{
            value: "0", text: "選択無し"
        }]);
    } else {
        dfd_bumon = aspit.createDummyDeferred();
    }
    //科目セレクト用
    if (EDIT_KUBUN === 0 || EDIT_KUBUN === 1) {
        let kamokuCriteriaFactory;
        if (isKigyo) {
            kamokuCriteriaFactory = function () {
                return {
                    "summaryKubun": "0",    //集計区分：  0:集計科目以外
                    "displayGyomuKubun": "0"   //表示業務区分：  0:全てで使用
                };
            };
        } else {
            kamokuCriteriaFactory = function () {
                const xKigyoCode = $kigyo.val();
                return {
                    "isChoai": isChoai ? 1 : 0,
                    "kigyoCode": xKigyoCode, "summaryKubun": "0",    //集計区分：  0:集計科目以外
                    "displayGyomuKubun": "0",   //表示業務区分：  0:全てで使用
                    "fixOnly": (xKigyoCode === "0"),
                    "eigyoshoCode": existAllEigyoshoControlFlg ? "9999" : ""
                };
            };
        }
        dfd_kamoku = aspit.createSelectboxDeferred("kamoku", "#kamoku", "code", "name", kamokuCriteriaFactory, DEFAULT_KAMOKU_CODE, false, [{
            value: "0", text: "選択無し"
        }]);
    } else {
        dfd_kamoku = aspit.createDummyDeferred();
    }
    //配送パターンセレクト用
    if (EDIT_KUBUN === 0 || EDIT_KUBUN === 1) {
        let shiiresakiDeliveryPatternCriteriaFactory;
        if (isKigyo) {
            shiiresakiDeliveryPatternCriteriaFactory = function () {
                const xShiiresakiCode = $shiiresaki.val();
                const xFixOnly = xShiiresakiCode === "0";
                const xCriteria = {
                    "shiiresakiCode": xShiiresakiCode, "fixOnly": xFixOnly
                };
                if (xFixOnly) {
                    xCriteria["preDataValue"] = [{
                        value: "0", text: "基本配送"
                    }];
                }
                return xCriteria;
            };
        } else {
            shiiresakiDeliveryPatternCriteriaFactory = function () {
                const xKigyoCode = $kigyo.val();
                const xFixOnly = xKigyoCode === "0";
                const xCriteria = {
                    "isChoai": isChoai ? 1 : 0,
                    "kigyoCode": xKigyoCode,
                    "fixOnly": xFixOnly,
                    "eigyoshoCode": existAllEigyoshoControlFlg ? "9999" : ""
                };
                if (xFixOnly) {
                    xCriteria["preDataValue"] = [{
                        value: "0", text: "基本配送"
                    }];
                }
                return xCriteria;
            };
        }
        dfd_shiiresakiDeliveryPattern = aspit.createSelectboxDeferred("shiiresakiDeliveryPattern", "#shiiresakiDeliveryPattern", "code", "name", shiiresakiDeliveryPatternCriteriaFactory, DEFAULT_SHIIRESAKI_DELIVERY_PATTERN_CODE, false, []);
    } else {
        dfd_shiiresakiDeliveryPattern = aspit.createDummyDeferred();
    }

    /*--------------------
     * 検索レイヤ表示用
     */
    if (!REQUEST_DATA_IS_MODIFY) {
        if (isKigyo) {
            //仕入先検索レイヤ
            aspit.addSearchLayer("shiiresaki", "#shiiresakiSearchContainer", 1, "#shiiresaki", "code", "name", kigyoCriteriaFactory);
        } else {
            //企業検索レイヤ
            aspit.addSearchLayer("kigyo", "#kigyoSearchContainer", 1, "#kigyo", "code", "name", kigyoCriteriaFactory);
        }
        //店舗検索レイヤ
        aspit.addSearchLayer("tenpo", "#tenpoSearchContainer", 1, "#tenpo", "code", "name", tenpoCriteriaFactory);
        //食材追加レイヤ（※vCriteriaFactoryで"callback"を指定するので、第4引数の"#shiiresakiShokuzai"と第5引数の"#shiiresakiShokuzaiName"はダミー値）
        aspit.addTextSearchLayer("shiiresakiShokuzai", "#actionAddRow", 1, "#shiiresakiShokuzai", "#shiiresakiShokuzaiName", function () {
            let hasBlank = false;
            const $rows = $(".denpyo-meisai-row");
            $rows.each(function () {
                const $row = $(this);
                if ($row.data("addFlag") === "") {
                    hasBlank = true;
                }
            });
            if (!hasBlank) {
                alert("追加できません。");
                return false;
            }
            //・企業CD
            let kigyoCode = 0;
            if (!isKigyo) {
                if ($("#kigyo:enabled").length) {
                    kigyoCode = $kigyo.val() - 0;
                }
                if (!kigyoCode) {
                    alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "企業名"));
                    aspit.setFocus($kigyo);
                    return false;
                }
            }
            //・仕入先CD
            let shiiresakiCode = 0;
            if (isKigyo) {
                if ($("#shiiresaki:enabled").length) {
                    shiiresakiCode = $shiiresaki.val() - 0;
                }
                if (!shiiresakiCode) {
                    alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "仕入先名"));
                    aspit.setFocus($shiiresaki);
                    return false;
                }
            } else {
                if (isChoai) {
                    shiiresakiCode = $juchuShiiresaki.val() - 0;
                    if (!shiiresakiCode) {
                        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "受注仕入先名"));
                        aspit.setFocus($juchuShiiresaki);
                        return false;
                    }
                }
            }
            //・店舗CD
            let tenpoCode = 0;
            if ($tenpo.length) {
                if ($("#tenpo:enabled").length) {
                    tenpoCode = $tenpo.val() - 0;
                }
            }
            if (!tenpoCode) {
                alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "店舗名"));
                aspit.setFocus($tenpo);
                return false;
            }
            //・配送パターンCD（※検索レイヤの初期値）
            let deliveryPatternCode = 0;
            if ($("#shiiresakiDeliveryPattern:enabled").length) {
                deliveryPatternCode = $("#shiiresakiDeliveryPattern").val() - 0;
            }
            //・納品日(yyyy/MM/dd)
            if (!aspit.validateDateByPrefix("nouhinDate", $("#nouhinDateName").text(), true, false)) {
                return false;
            }
            const nouhinDate = aspit.getDateByPrefix("nouhinDate");

            //・[M_大分類]が削除された食材を除外する場合1
            const excludeDaibunruiDeleted = 0;

            //・追加済み食材IDの取得
            let addedShokuzaiIdList = [];
            $rows.each(function () {
                const $row = $(this);
                if ($row.data("addFlag")) {
                    addedShokuzaiIdList = addedShokuzaiIdList.concat([$row.data("shokuzaiId")]);
                }
            });
            return {
                "isChoai": isChoai ? 1 : 0,
                "showChoaiSaki": showChoaiSaki ? 1 : 0,
                "choaiSakiCode": showChoaiSaki ? $("#choaiSakiCode").val() : -1,
                "choaiSakiName": showChoaiSaki ? $("#choaiSakiName").text() : "",
                "isRebate": $("#denpyoTypeRow input[name=denpyoType]:checked").val() === "3" ? 1 : 0,
                "kigyoCode": kigyoCode,
                "shiiresakiCode": shiiresakiCode,
                "tenpoCode": tenpoCode,
                "nouhinDate": nouhinDate,
                "deliveryPatternCode": deliveryPatternCode,
                "excludeDaibunruiDeleted": excludeDaibunruiDeleted,
                "addedShokuzaiIdList": addedShokuzaiIdList.join(","),
                "repeatAdding": 1,
                "cookiePrefix": "ss_",
                "callback": function (vShokuzai) {
                    //--レイヤ内の『追加』ボタン押下時に呼び出される。
                    // ・明細部の空き行に選択された食材を追加すること
                    // ・明細部に空き行が無くなった場合、レイヤを閉じること
                    let hasBlank = false;
                    let added = false;

                    $rows.each(function () {
                        const $row = $(this);
                        if ($row.data("addFlag") === "") {
                            if (added) {
                                hasBlank = true;
                            } else {
                                if (vShokuzai) {
                                    if (!af_addMeisaiRow(vShokuzai, this)) {
                                        //追加できなかった場合、まだ追加できる処理と同等にする
                                        hasBlank = true;
                                    }
                                }
                                added = true;
                            }
                        }
                    });
                    if (!hasBlank) {
                        if (vShokuzai) {
                            $("#actionAddRow").addClass("display-none");
                        }
                        aspit.closeLayer(1);
                    }
                }
            };
        });
    }
    /*--------------------
     * 検索フォームイベント割り当て
     */
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#dataForm input[type='text'], #dataForm select", function () {
        isModified_dataForm = true;
    });

    if (isKigyo) {
        //仕入先検索アイコンの押下イベント
        $(document).on("click", "#shiiresakiSearchContainer", function () {
            dataForm.shiiresaki.prevValue = dataForm.shiiresaki.value;
        });
        //仕入先セレクトのフォーカスイベント
        $(document).on("focus", "#shiiresaki", function () {
            this.prevValue = this.value;
        });
        //仕入先セレクトの変更イベント
        $(document).on("change", "#shiiresaki", function () {
            asChange_shiiresaki(this);
        });
    } else {
        //企業検索アイコンの押下イベント
        $(document).on("click", "#kigyoSearchContainer", function () {
            dataForm.kigyo.prevValue = dataForm.kigyo.value;
        });
        //企業セレクトのフォーカスイベント
        $(document).on("focus", "#kigyo", function () {
            this.prevValue = this.value;
        });
        //企業セレクトの変更イベント
        $(document).on("change", "#kigyo", function () {
            asChange_kigyo(this);
        });
    }

    //店舗検索アイコンの押下イベント
    $(document).on("click", "#tenpoSearchContainer", function () {
        dataForm.tenpo.prevValue = dataForm.tenpo.value;
    });
    //店舗セレクトのフォーカスイベント
    $(document).on("focus", "#tenpo", function () {
        this.prevValue = this.value;
    });
    //店舗セレクトの変更イベント
    $(document).on("change", "#tenpo", function () {
        asChange_tenpo(this);
    });

    //受注仕入先セレクトのフォーカスイベント
    $(document).on("focus", "#juchuShiiresaki", function () {
        this.prevValue = this.value;
    });
    //受注仕入先セレクトの変更イベント
    $(document).on("change", "#juchuShiiresaki", function () {
        asChange_juchuShiiresaki(this);
    });

    //納品日
    $(document).on("change", "#nouhinDate_Y, #nouhinDate_M, #nouhinDate_D", asChange_nouhinDate);
    //売上日
    $(document).on("change", "#uriageDate_Y, #uriageDate_M, #uriageDate_D", asChange_uriageDate);
    //ピッキング日
    $(document).on("change", "#pickingDate_Y, #pickingDate_M, #pickingDate_D", pickingDate.setWeekName);
    //使用日
    $(document).on("change", "#usefulDate_Y, #usefulDate_M, #usefulDate_D", usefulDate.setWeekName);

    //旧税率ﾌﾗｸﾞ
    $(document).on("change", "#dataForm input[name=oldTaxRateFlag]", function () {
        asShowAfterReduceTaxRateColumn();
        calculateKingakuAndTax();
    });
    //返品元年月
    $(document).on("change", "#returnMotoYM_Y, #returnMotoYM_M", function () {
        asShowAfterReduceTaxRateColumn();
        calculateKingakuAndTax();
        //<body>幅変更
        asChangeBodyWidth();
    });
    //各税率の表示切替
    $(document).on("change", "#dataForm input[name=taxRateDisplaySwitch]", asToggleTaxRateBlock);

    //伝票種別の変更イベント
    $(document).on("click", "#denpyoTypeRow input[name=denpyoType]", asOnClickDenpyoType);
    //直送先名セレクトの変更イベント
    $(document).on("change", "#directDeliveryList", asOnChangeDirectDeliveryList);

    //備考セレクトのフォーカスイベント
    $(document).on("focus", "#remarksList", function () {
        this.prevValue = this.value;
    });
    //備考セレクトの変更イベント
    $(document).on("change", "#remarksList", function () {
        asChange_headerRemarks(this);
    });
    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部フォーム：単価修正切替
    $(document).on("change", "#dataForm input[name=modifyTanka]", function () {
        asCheck_inputTanka();
        asToggleModifyTanka();
        asChangeBodyWidth();
    });
    //明細部フォーム：出荷数量
    $(document).on("change", "#dataForm .shukka-amount input", function () {
        asChange_shukkaAmount(this);
        asChangeBodyWidth();
    });
    //明細部フォーム：出荷数量(受注単位)
    $(document).on("change", "#dataForm .shukka-amount-juchu-unit input", function () {
        asChange_shukkaAmountJuchuUnit(this);
        asChangeBodyWidth();
    });
    //明細部フォーム：本部単価
    $(document).on("change", "#dataForm .honbu-tanka input", function () {
        asChange_honbuTanka(this);
        asChangeBodyWidth();
    });
    //明細部フォーム：店舗単価
    $(document).on("change", "#dataForm .tenpo-tanka input", function () {
        asChange_tenpoTanka(this);
        asChangeBodyWidth();
    });
    //明細部フォーム：明細備考
    $(document).on("change", "#dataForm .remarks input", function () {
        asChange_remarks(this);
    });

    //明細部：テキスト移動
    $(document).on("keydown", "#dataForm #denpyoMeisaiTable input[type='text']", function (keyboardEvent) {
        if (keyboardEvent.key === "Enter") {
            /**
             * 次のテキストにフォーカスする処理
             *
             * @param {object} $input 対象テキスト
             */
            const nextFocus = function ($input) {
                const $list = $("#dataForm #denpyoMeisaiTable input[type='text']");
                if (!$input.length) {
                    //存在しないテキスト（末尾テキストで処理実行）の場合、先頭をフォーカス
                    aspit.setFocus($list.eq(0));
                    $list.eq(0).select();
                    return;
                }
                //先頭から末尾のテキストを走査する
                $list.each(function (index) {
                    const $target = $(this);
                    if ($target.is($input)) {
                        //次のテキストにフォーカス
                        const $nextTarget = $list.eq(index + 1);
                        aspit.setFocus($nextTarget);

                        if (!$(":focus").is($nextTarget)) {
                            //フォーカスできなかった場合、次のテキストでエンターキーを押下したとみなす
                            nextFocus($nextTarget); //再帰呼び出し
                        } else {
                            $nextTarget.select();
                        }

                        return false; //処理終了
                    }
                });
            };

            //フォーカス移動処理
            nextFocus($(this));
        }
    });

    //Tjf060の画面を閉じるときにTmfk20の画面も閉じる
    $(window).on("unload", function () {
        if (windowTmfk20) {
            windowTmfk20.close();
        }
    });

    //ソフトウェアキーボード紐付け
    if (!aspit.isPc()) {
        if (EDIT_KUBUN === 0 || EDIT_KUBUN === 1) {
            if (!aspit.bindInputNumber($("#motoDenpyoNumberText"), $("#motoDenpyoNumber"), "元伝票番号", 8, 0)) {
                aspit.log("元伝票番号の紐づけ失敗");
            }
        }
        if (EDIT_KUBUN === 0) {
            const $rows = $(".denpyo-meisai-row");
            $rows.each(function () {
                const $row = $(this);
                const rowIndex = $row.data("rowIndex");
                if ($row.data("addFlag")) {
                    asInitializeSoftwareKeyboard_shukkaAmount(rowIndex);
                    asInitializeSoftwareKeyboard_shukkaAmountJuchuUnit(rowIndex);
                    asInitializeSoftwareKeyboard_honbuTanka(rowIndex);
                    asInitializeSoftwareKeyboard_tenpoTanka(rowIndex);
                }
            });
        }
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
        dataForm.reset();
    }

    if (EDIT_KUBUN !== 0 && EDIT_KUBUN !== 1) {
        //訂正不可の場合、メッセージを表示
        asShowHeaderMessage(RESULT_MESSAGE_FOR_EDIT_KUBUN);
    }

    //表示制御
    asToggleSearchBlock(true);
    asChangeSelectBox_initialize();
    asOnClickDenpyoType();

    //計算処理
    calculateShukkaAmountJuchuUnit();
    calculateKingakuAndTax();

    if (IS_SHOW_ISAN_INFO) {
        //違算情報を表示する場合、違算行も計算する
        calculateKingakuAndTax_isanInfo();
        //差異の判定
        asChangeIsanInfoClass();
    }

    if (!aspit.isSmartphone()) {
        //<body>幅変更
        asChangeBodyWidth();
    }

    //セレクトボックス初期化処理
    $("#kigyo, #shiiresaki, #tenpo, #bumon, #kamoku, #shiiresakiDeliveryPattern, #eigyosho, #juchuShiiresaki, #juchuEigyosho").empty();
    if (isKigyo) {
        // 仕入先 -> 店舗 -> 部門、
        //       -> 仕入先配送パターン、
        // 科目
        jQuery.when(dfd_shiiresaki()
            .then(function () {
                return jQuery.when(dfd_tenpo().then(dfd_bumon), dfd_shiiresakiDeliveryPattern());
            }), dfd_kamoku())
            .fail(function () {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            })
            .always(aspit.closeLoadingWait);
    } else {
        // 企業 -> 店舗 -> 部門、
        //             -> 受注仕入先
        //     -> 科目、
        //     -> 仕入先配送パターン、
        // -> 発注グループ使用判定
        // -> 営業所、受注営業所
        dfd_kigyo()
            .then(() => jQuery.when(
                    dfd_tenpo().then(() => jQuery.when(dfd_bumon(), dfd_juchuShiiresaki())),
                    dfd_kamoku(),
                    dfd_shiiresakiDeliveryPattern()
                )
            )
            .then(dfd_useHacchuGroup)
            .then(() => jQuery.when(dfd_eigyoshoCell(), dfd_juchuEigyoshoCell()))
            .then(() => asGet_settingListByKigyoAndShiiresakiAndTenpo($("#kigyo").get(0))) //企業セレクトを渡して企業セレクト変更時と見なす
            .fail(() => {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            })
            .always(aspit.closeLoadingWait);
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
    if (isModified_dataForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "売上伝票"))) {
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

//region 共通定義の上書き関数から呼ばれている関数

/**
 * ソフトウェアキーボード初期化処理：出荷数量
 *
 * @param {number} vRowIndex 行INDEX
 */
function asInitializeSoftwareKeyboard_shukkaAmount(vRowIndex) {
    const $div = $("#shukkaAmountText_" + vRowIndex);
    const $input = $("#shukkaAmount_" + vRowIndex);
    if (!aspit.bindInputNumber($div, $input, "出荷数量", 7, 3, true, function () {
        isModified_dataForm = true;
        $input.change();
    })) {
        aspit.log("出荷数量の紐づけ失敗");
    }
}

/**
 * ソフトウェアキーボード初期化処理：出荷数量(受注単位)
 *
 * @param {number} vRowIndex 行INDEX
 */
function asInitializeSoftwareKeyboard_shukkaAmountJuchuUnit(vRowIndex) {
    const $div = $("#shukkaAmountJuchuUnitText_" + vRowIndex);
    const $input = $("#shukkaAmountJuchuUnit_" + vRowIndex);
    if (!aspit.bindInputNumber($div, $input, "出荷数量(受注単位)", 7, 3, true, function () {
        isModified_dataForm = true;
        $input.change();
    })) {
        aspit.log("出荷数量(受注単位)の紐づけ失敗");
    }
}

/**
 * ソフトウェアキーボード初期化処理：単価
 *
 * @param {number} vRowIndex 行INDEX
 */
function asInitializeSoftwareKeyboard_honbuTanka(vRowIndex) {
    const $div = $("#textHonbuTankaText_" + vRowIndex);
    const $input = $("#textHonbuTanka_" + vRowIndex);
    if (!aspit.bindInputNumber($div, $input, "単価", 7, 2, false, function () {
        isModified_dataForm = true;
        $input.change();
    })) {
        aspit.log("仕入単価の紐づけ失敗");
    }
}

/**
 * ソフトウェアキーボード初期化処理：店舗単価
 *
 * @param {number} vRowIndex 行INDEX
 */
function asInitializeSoftwareKeyboard_tenpoTanka(vRowIndex) {
    const $div = $("#textTenpoTankaText_" + vRowIndex);
    const $input = $("#textTenpoTanka_" + vRowIndex);
    if (!aspit.bindInputNumber($div, $input, "店舗単価", 7, 2, false, function () {
        isModified_dataForm = true;
        $input.change();
    })) {
        aspit.log("店舗単価の紐づけ失敗");
    }
}

/**
 * セレクト変更イベント一括実行処理。
 *
 * asInitialize()内で呼ばれる。
 */
function asChangeSelectBox_initialize() {
    if (EDIT_KUBUN === 0 || EDIT_KUBUN === 1) {
        // ▼訂正可能時に実行される処理▼
        nouhinDate.setWeekName();
        uriageDate.setWeekName();
        pickingDate.setWeekName();
        usefulDate.setWeekName();
        afValidateNouhinDateUriageDate();
        asShowOldTaxRateFlag();
        asToggleModifyTanka();
        $("#dataForm .remarks input").each(function () {
            asChange_remarks(this);
        });
    } else {
        // ▼訂正不可時に実行される処理▼
    }
    // ▼必ず実行される処理▼
    asShowReturnMotoYM();
    asShowAfterReduceTaxRateColumn();
}

/**
 * <body>タグの幅変更処理。
 *
 * ・明細テーブルが白地背景（requestContainer）をはみ出さないようにするための対策。
 */
function asChangeBodyWidth() {
    if (!aspit.isSmartphone()) {
        const $denpyoMeisaiTable = $("#denpyoMeisaiTable");
        //<body>に明細テーブルの幅を適用する。
        $("body").width($denpyoMeisaiTable.width() + $denpyoMeisaiTable.offset().left * 2.5);
    }
}

//endregion

//region index用の関数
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
 * ヘッダ：伝票合計金額のIDリスト取得処理
 *
 * @return {array} 伝票合計金額のIDリスト
 */
function afGet_headerKingakuIdList() {
    //ヘッダ情報
    return ["kingakuIncludeTax", "kingakuExcludeTax", "tax", "tenpoKingakuIncludeTax", "tenpoKingakuExcludeTax", "tenpoTax", "standard_kingakuIncludeTax", "standard_kingakuExcludeTax", "standard_tax", "standard_tenpoKingakuIncludeTax", "standard_tenpoKingakuExcludeTax", "standard_tenpoTax", "reduced_kingakuIncludeTax", "reduced_kingakuExcludeTax", "reduced_tax", "reduced_tenpoKingakuIncludeTax", "reduced_tenpoKingakuExcludeTax", "reduced_tenpoTax"];
}

/**
 * 違算情報の文字色変更処理（ヘッダ用）
 *
 * ・自社伝票情報と違算情報に差異がある場合、文字色を変更する。
 */
function asChangeIsanInfoClass() {
    const xIdList = afGet_headerKingakuIdList();
    for (let xIdx = 0; xIdx < xIdList.length; xIdx++) {
        const xId = xIdList[xIdx];
        const $jishaInfo = $("#" + xId);
        const $isanInfo = $("#isan_" + xId);
        if ($jishaInfo.text() !== $isanInfo.text()) {
            $isanInfo.addClass("isan-info-difference");
        }
    }
}

/**
 * 納品日と売上日の変更時入力チェック処理。
 *
 * ・初期処理時や選択変更の際に、エラー時メッセージ表示のため。
 *
 * 以下チェックを行う。エラーが出た時点で以降のチェックは行わない。
 * ・買掛締済チェック
 * ・納品日と取扱開始日の整合性チェック
 *
 * @return {boolean} チェックOKの場合true
 */
function afValidateNouhinDateUriageDate() {
    if (!afValidateKaikakeShime()) {
        return false;
    }
    if (!afValidateUseStartShokuzai()) {
        return false;
    }
    //チェックOK
    $("#commandUpdate").removeClass("display-none");
    asHideHeaderMessage();
    return true;
}

/**
 * 買掛締済のチェック処理。
 *
 * ・売上日変更時に呼ばれる。
 *
 * @return {boolean} チェックOKの場合true
 */
function afValidateKaikakeShime() {
    const $uriageName = $("#uriageDateName");
    let xKaikakeShimeDate = $uriageName.data("kaikakeShimeDate");
    const xUriageDate = aspit.getDateByPrefix("uriageDate");
    let xIsAfter = false;
    if (xUriageDate !== "") {
        //売上日：正常
        xIsAfter = xKaikakeShimeDate >= xUriageDate;
    }
    if (xIsAfter) {
        //チェックNG
        if (xKaikakeShimeDate.substr(8, 2) === "99") {
            xKaikakeShimeDate = xKaikakeShimeDate.substr(0, 8) + "末日";
        }
        $("#commandUpdate").addClass("display-none");
        asShowHeaderMessage("買掛済みです。『" + xKaikakeShimeDate + "』以前の" + $uriageName.text() + "の登録および訂正はできません。");
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 取扱開始日と納品日の整合チェック
 *
 * ・納品日セレクト変更時に呼ばれる。
 *
 * @return {boolean} チェックOKの場合true
 */
function afValidateUseStartShokuzai() {
    const xNouhinDate = new Date(REQUEST_DATA_IS_MODIFY ? $("#nouhinDate").val() : aspit.getDateByPrefix("nouhinDate"));
    const $rows = $(".denpyo-meisai-row");
    let useStartDateList = [];
    $rows.each(function () {
        useStartDateList.push(new Date($(this).data("useStartDate")));
    });
    const xValidDateList = useStartDateList.filter(function (item) {
        return !isNaN(Date.parse(item));
    });
    if (xValidDateList.length > 0) {
        const xMaxDate = new Date(Math.max.apply(null, xValidDateList));
        if (xNouhinDate < xMaxDate) {
            asShowHeaderMessage("取扱い開始前の食材が含まれているため納品日の変更はできません。");
            $("#commandUpdate").addClass("display-none");
            return false;
        } else {
            asHideHeaderMessage();
            $("#commandUpdate").removeClass("display-none");
        }
    } else {
        asHideHeaderMessage();
        $("#commandUpdate").removeClass("display-none");
    }
    return true;
}

/**
 * 標準・軽減税率の金額表示切替処理。
 *
 */
function asToggleTaxRateBlock() {
    if (!aspit.isSmartphone()) {
        const xIsCheck = $("input[name=taxRateDisplaySwitch]:checked").val();
        if (xIsCheck) {
            //一度、全行表示
            $(".tax-rate-display-switch").removeClass("display-none");

            if (!isShowTenpoColumn) {
                //店舗行は表示しない
                $(".tenpo-money-line").addClass("display-none");
            }

            if (!$(".isan-show-button").hasClass("isan-showing")) {
                //違算行は表示しない
                $(".tax-rate-display-switch.isan-info-header-row").addClass("display-none");
            }
        } else {
            //先頭行以外表示しない
            $(".tax-rate-display-switch").addClass("display-none");
        }
    } else {
        //スマホでは常時表示なので、旧税率かどうかで判断
        const xIsNotShow = afGet_isOldTaxRateAfterReduceTaxRateStart();

        //標準税率対象、軽減税率対象の表示切替
        $(".tax-rate-display-switch").toggleClass("display-none", xIsNotShow);
        if (!isShowTenpoColumn) {
            //店舗行は表示しない
            $(".tenpo-money-line-top").addClass("display-none");
        }
    }
}

/**
 * 単価初期化確認処理。
 *
 * 「単価修正する」OFF時、変更したテキストがあればアラート表示する。
 */
function asCheck_inputTanka() {
    let $labelHonbuTanka;
    let $textHonbuTanka;
    let $labelTenpoTanka;
    let $textTenpoTanka;

    const $modifyTanka = $("#modifyTanka");
    let xIsCheck = $modifyTanka.prop("checked");
    const $rows = $(".denpyo-meisai-row");
    //差異があるか検証
    if (!xIsCheck) {
        $rows.each(function () {
            const $obj = $(this);
            if ($obj.data("addFlag")) {
                $labelHonbuTanka = $obj.find(".label-honbu-tanka span");
                $textHonbuTanka = $obj.find(".text-honbu-tanka input");
                $labelTenpoTanka = $obj.find(".label-tenpo-tanka span");
                $textTenpoTanka = $obj.find(".text-tenpo-tanka input");
                if (!($textHonbuTanka.data("shokuchi") === 1 && !REQUEST_DATA_IS_MODIFY)) {
                    //テキストとラベルの比較
                    if (!afIsEquals_inputTanka($labelHonbuTanka, $textHonbuTanka)) {
                        return false;
                    } else if (!afIsEquals_inputTanka($labelTenpoTanka, $textTenpoTanka)) {
                        return false;
                    }
                }
            }
        });
    }
    //↑の処理でチェックONになる可能性がある。
    //OFFのままなら、ラベルをテキストに複写する。
    xIsCheck = $modifyTanka.prop("checked");
    if (!xIsCheck) {
        $rows.each(function () {
            const $obj = $(this);
            const data = $obj.data();
            /**
             * @typedef {Object} data
             * @property {boolean} addFlag
             */
            if (data.addFlag) {
                $labelHonbuTanka = $obj.find(".label-honbu-tanka span");
                $textHonbuTanka = $obj.find(".text-honbu-tanka input");
                $labelTenpoTanka = $obj.find(".label-tenpo-tanka span");
                $textTenpoTanka = $obj.find(".text-tenpo-tanka input");
                if (!($textHonbuTanka.data("shokuchi") === 1 && !REQUEST_DATA_IS_MODIFY)) {
                    $textHonbuTanka.val($labelHonbuTanka.text());
                    $textTenpoTanka.val($labelTenpoTanka.text());
                    if (!aspit.isPc()) {
                        //ソフトウェアキーボード用<div>要素にも適用
                        $obj.find(".text-honbu-tanka div.text-honbu-tanka-text").text($textHonbuTanka.val());
                        $obj.find(".text-tenpo-tanka div.text-tenpo-tanka-text").text($textTenpoTanka.val());
                    }
                }
            }
        });
    }

    //伝票金額計算
    calculateKingakuAndTax();
}

/**
 * 入力単価と初期単価の比較処理。
 *
 * @param {object} $label ラベルオブジェクト
 * @param {object} $text  テキストオブジェクト
 * @return {boolean} true：差異なし、false：差異あり
 */
function afIsEquals_inputTanka($label, $text) {
    if ($text.val() !== $label.text()) {
        if (!confirm("元の単価情報に戻りますが、よろしいですか？")) {
            //チェックを押下時前に戻す
            $("#modifyTanka").prop("checked", true);
        }
        return false;
    } else {
        return true;
    }
}

/**
 * チェックボックス：「単価修正する」切替処理。
 */
function asToggleModifyTanka() {
    const xIsCheck = $("#modifyTanka").prop("checked");
    const $rows = $(".denpyo-meisai-row");
    $rows.each(function () {
        const $row = $(this);
        const data = $row.data();
        /**
         * @typedef {Object} data
         * @property {boolean} addFlag
         * @property {number} soubahin
         */
        if (data.addFlag) {
            const xIsShowText = (xIsCheck || data.soubahin === 2 && EDIT_KUBUN === 0);
            $row.find(".label-honbu-tanka").toggleClass("display-none", xIsShowText);
            $row.find(".text-honbu-tanka").toggleClass("display-none", !xIsShowText);
            $row.find(".label-tenpo-tanka").toggleClass("display-none", xIsShowText);
            $row.find(".text-tenpo-tanka").toggleClass("display-none", !xIsShowText);
            if (!aspit.isPc()) {
                //ソフトウェアキーボード用<div>要素にも適用
                $row.find(".text-honbu-tanka div.software-keyboard-area").toggleClass("display-none", !xIsShowText);
                $row.find(".text-tenpo-tanka div.software-keyboard-area").toggleClass("display-none", !xIsShowText);
            }
        }
    });
}

/**
 * 納品日の変更時処理
 */
function asChange_nouhinDate() {
    //・各種表示制御
    asChangeUseEndShokuzai();
    asShowOldTaxRateFlag();
    nouhinDate.setWeekName();
    //・入力チェック
    afValidateNouhinDateUriageDate();
}

/**
 * 売上日の変更時処理
 */
function asChange_uriageDate() {
    //・各種表示制御
    asShowReturnMotoYM();
    asShowAfterReduceTaxRateColumn();
    asShowOldTaxRateFlag();
    uriageDate.setWeekName();
    //・入力チェック
    afValidateNouhinDateUriageDate();
    //伝票金額計算
    calculateKingakuAndTax();
    //<body>幅変更
    asChangeBodyWidth();
}

/**
 * 取扱終了食材の背景色変更処理
 *
 * ・納品日セレクト変更時に呼ばれる。
 */
function asChangeUseEndShokuzai() {
    const xNouhinDate = REQUEST_DATA_IS_MODIFY ? $("#nouhinDate").val() : aspit.getDateByPrefix("nouhinDate");
    const $rows = $(".denpyo-meisai-row");
    $rows.each(function () {
        const $row = $(this);
        const data = $row.data();
        /**
         * @typedef {Object} data
         * @property {boolean} addFlag
         * @property {string} useEndDate
         */
        let xIsEnd = false;

        if (data.addFlag) {
            if (xNouhinDate !== "") {
                //納品日：正常
                if (data.useEndDate !== "9999/99/99") {
                    //取扱終了日 < 納品日
                    xIsEnd = moment(xNouhinDate).isAfter(moment(data.useEndDate), "day");
                }
            }
        }
        $row.find(".shokuzai-name").toggleClass("use-end-date-color", xIsEnd);
    });
}

/**
 * 明細備考の変更時処理。
 *
 * @param {object} vObj 明細備考オブジェクト
 */
function asChange_remarks(vObj) {
    const $remarks = $(vObj);
    if ($remarks.data("required")) {
        const value = aspit.convertByRule($remarks.val());
        $remarks.val(value);
        $remarks.parent().toggleClass("table-cell-error", (value === ""));
    }
}

/**
 * ヘッダ部：旧税率ﾌﾗｸﾞの表示切替処理
 *
 * ・納品日 < 新消費税開始日 <= 売上日の場合、項目を表示する。
 */
function asShowOldTaxRateFlag() {
    const xIsInside = afGet_isNewTaxStartDateBetweenNouhinDateToUriageDate();

    //表示切替
    $(".old-tax-rate-flag").toggleClass("display-none", (REQUEST_DATA_DENPYO_KUBUN === "1" || !xIsInside));
    if (!xIsInside) {
        $(dataForm.oldTaxRateFlag).prop("checked", false);
    }
}

/**
 * ヘッダ部：返品元年月の表示切替処理
 *
 * ・売上日が軽減税率開始日以降の場合、項目を表示する。
 * ・返品登録時のみ表示対象。（元伝票を指定しない登録：セレクト、指定する登録：ラベル）
 */
function asShowReturnMotoYM() {
    const $returnMotoYM = $("td.return-moto-ym");
    const $inputReturnMotoYM = $("input[name=returnMotoYM]");
    const xUriageDate = aspit.getDateByPrefix("uriageDate");

    //売上日 < 軽減税率開始日
    const xIsBefore = afGet_isUriageDateIsBeforeReducedTaxRateStartDate();

    //表示される時点で売上日と同じになるように非表示中は値を更新する。
    if ($returnMotoYM.hasClass("display-none")) {
        const xMoment = moment(xUriageDate);
        $("#returnMotoYM_Y").val(xMoment.format("YYYY"));
        $("#returnMotoYM_M").val(xMoment.format("MM"));
        $inputReturnMotoYM.val(xMoment.format("YYYY/MM"));
    }
    if (xIsBefore) {
        $("#returnMotoYM_Y").val("");
        $("#returnMotoYM_M").val("");
    }

    //表示切替
    $returnMotoYM.toggleClass("display-none", xIsBefore);
    $("#motoDenpyoNumberField").attr("colSpan", xIsBefore || !$returnMotoYM.length ? "3" : "1");

}

/**
 * 軽減税率開始日(月度)以降時の各項目の表示制御処理
 *  - ヘッダ：税率毎に表示（軽減税率開始日）
 *  - ヘッダ：消費税のラベル（軽減税率開始月度）
 *  - 明細：税率区分（軽減税率開始日）
 *
 * （表示条件）
 * 　精算仕入日が軽減税率開始日"以降"の場合、項目を表示する。
 * 　・→ 且つ、返品伝票の場合、返品元年月が軽減税率開始月度"以降"の場合、項目を表示する。
 * 　・→ 且つ、仕入伝票の場合、旧税率ﾌﾗｸﾞがチェックOFFの場合、項目を表示する。
 */
function asShowAfterReduceTaxRateColumn() {
    //表示判定：trueの場合非表示（軽減税率非対応）
    let xIsNotShow;

    //▼軽減税率開始日で判断▼
    xIsNotShow = afGet_isOldTaxRateAfterReduceTaxRateStart();

    //ヘッダ：税率毎に表示の表示切替
    $("#taxRateDisplaySwitchLabel").toggleClass("display-none", xIsNotShow);
    if (xIsNotShow) {
        $(dataForm.taxRateDisplaySwitch).prop("checked", false);
    }
    asToggleTaxRateBlock();

    //明細：税率区分の表示切替
    if (!aspit.isSmartphone()) {
        $("#denpyoMeisaiTable td.tax-rate-name").toggleClass("display-none", xIsNotShow);
    } else {
        const $taxRateName = $("table.denpyo-meisai-row td.tax-rate-name");
        //隠れ項目表示切替の対象外にするクラスを全行追加
        $taxRateName.parent("tr").toggleClass("not-show", xIsNotShow);
        //隠れ項目表示中かどうか一行ずつ検証する
        $taxRateName.each(function () {
            const $tr = $(this).parent("tr");
            if ($tr.parents("table").find("div.arrow-button").hasClass("arrow-down")) {
                //隠れ項目表示中なら表示切替
                $tr.toggleClass("display-none", xIsNotShow);
            }
        });
    }

    //▼軽減税率開始月度で判断▼
    xIsNotShow = afGet_isUriageGetsudoIsBeforeReducedTaxRateStartGetsudo();

    //ヘッダ：消費税のラベル変更
    $("#denpyoHeader2Table tr td.honbu-tax-label").text(xIsNotShow ? "外税消費税" : "消費税");
    $("#denpyoHeader2Table tr td.tenpo-tax-label").text(xIsNotShow ? "店舗外税消費税" : "店舗消費税");

}

/**
 * 売上日が軽減税率開始日"より前"かどうかの判定処理
 *
 * @return {boolean} 売上日が軽減税率開始日"より前"の場合true
 */
function afGet_isUriageDateIsBeforeReducedTaxRateStartDate() {
    let xIsBefore = true;
    const xUriageDate = (EDIT_KUBUN === 0 || EDIT_KUBUN === 1 ? aspit.getDateByPrefix("uriageDate") : $("#uriageDate").val());
    if (xUriageDate !== "") {
        //売上日：正常
        const xReducedTaxRateStartDate = moment($("#oldTaxRateFlag").data("reducedTaxRateStartDate"));

        //売上日 < 軽減税率開始日
        xIsBefore = moment(xUriageDate).isBefore(xReducedTaxRateStartDate, "day");
    }
    //検証結果
    return xIsBefore;
}

/**
 * 納品日が新消費税開始日"より前"かつ、売上日が新消費税開始日"以降"かどうかの判定処理
 *
 * @return {boolean} 納品日が新消費税開始日"より前"かつ、売上日が新消費税開始日"以降"の場合True
 */
function afGet_isNewTaxStartDateBetweenNouhinDateToUriageDate() {
    let xIsInside = false;

    const xNouhinDate = REQUEST_DATA_IS_MODIFY ? $("#nouhinDate").val() : aspit.getDateByPrefix("nouhinDate");
    const xUriageDate = aspit.getDateByPrefix("uriageDate");
    if (xNouhinDate !== "" && xUriageDate !== "") {
        //納品日、売上日：正常
        const xNewTaxStartDate = moment($("#oldTaxRateFlag").data("newTaxStartDate"));

        // 「納品日 < 新消費税開始日 <= 売上日」を満たす
        xIsInside = moment(xNouhinDate).isBefore(xNewTaxStartDate, "day") && !xNewTaxStartDate.isAfter(moment(xUriageDate), "day");
    }
    //検証結果
    return xIsInside;
}

/**
 * 売上月度が軽減税率開始月度"より前"かどうかの判定処理
 *
 * ・金額計算処理（消費税出力時）でも利用。
 *
 * @return {boolean} 売上月度が軽減税率開始月度"より前"の場合true
 */
function afGet_isUriageGetsudoIsBeforeReducedTaxRateStartGetsudo() {
    let xIsBefore = false;
    const xUriageDate = (EDIT_KUBUN === 0 || EDIT_KUBUN === 1 ? aspit.getDateByPrefix("uriageDate") : $("#uriageDate").val());
    if (xUriageDate !== "") {
        //売上日：正常
        const xReducedTaxRateStartGetsudo = $("#oldTaxRateFlag").data("reducedTaxRateStartDate").substr(0, 7);
        const xUriageGetsudo = aspit.getGetsudo(xUriageDate, $("#denpyoMeisaiHeader").data("shimeDay"), 1);

        //売上月度 < 軽減税率開始月度
        xIsBefore = xUriageGetsudo < xReducedTaxRateStartGetsudo;
    }
    //検証結果
    return xIsBefore;
}

/**
 * 軽減税率開始以降時の旧税率判定処理
 * ・仕入伝票：旧税率ﾌﾗｸﾞがONの場合
 * ・返品伝票：返品元年月が軽減税率開始月より前の場合
 *
 * @return {boolean} 旧税率の場合True
 */
function afGet_isOldTaxRateAfterReduceTaxRateStart() {
    const $oldTaxRateFlag = $("#oldTaxRateFlag");
    //売上日 < 軽減税率開始日
    const xIsBefore_date = afGet_isUriageDateIsBeforeReducedTaxRateStartDate();
    let xIsChecked = false;
    let xIsBefore_returnMotoYM = false;
    if (!xIsBefore_date) {
        if (REQUEST_DATA_DENPYO_KUBUN === "1") {
            //返品元年月 < 軽減税率開始年月
            const xReducedTaxRateStartDate = moment($oldTaxRateFlag.data("reducedTaxRateStartDate"));
            if (afGet_returnMotoYM() < xReducedTaxRateStartDate.format("YYYY/MM")) {
                xIsBefore_returnMotoYM = true;
            }
        } else {
            //旧税率ﾌﾗｸﾞ：チェックON
            if (afGet_isNewTaxStartDateBetweenNouhinDateToUriageDate()) {
                xIsChecked = $oldTaxRateFlag.prop("checked");
            }
        }
    }
    //検証結果
    return (xIsBefore_date || xIsBefore_returnMotoYM || xIsChecked);
}

/**
 * 返品元年月の取得処理
 *
 * ・ラベルかセレクトで処理が変わる。
 *
 * @return {string} 返品元年月
 */
function afGet_returnMotoYM() {
    const $inputReturnMotoYM = $("input[name=returnMotoYM]");
    let xReturnMotoYM = "";
    if (!$inputReturnMotoYM.parent().hasClass("display-none")) {
        if (!$inputReturnMotoYM.prev().is("span")) {
            //セレクト表示
            xReturnMotoYM = aspit.getNengetsuByPrefix("returnMotoYM");
        } else {
            //ラベル表示
            xReturnMotoYM = $inputReturnMotoYM.val();
        }
    }
    //取得結果
    return xReturnMotoYM;
}

/**
 * 伝票種別の取得処理。
 *
 * @return {string} 伝票種別
 */
function afGetDenpyoType() {
    if (REQUEST_DATA_IS_MODIFY) {
        return $("#denpyoType").val();
    } else {
        if (!$("#denpyoTypeRow input[name=denpyoType]").prop("disabled")) {
            return $("#denpyoTypeRow input[name=denpyoType]:checked").val();
        }
    }
    return "0";
}

/**
 * 伝票種別の変更イベント
 */
function asOnClickDenpyoType() {
    $("#directDeliveryList, #directDelivery").prop("disabled", true);
    const DENPYO_TYPE_DIRECT_SHIIRESAKI = "2";
    const DENPYO_TYPE_REBATE = "3";
    const denpyoType = afGetDenpyoType();
    denpyoTypeObj.value = denpyoType;
    if (denpyoTypeObj.prevValue !== "") {
        //伝票種別がリベートから非リベートに変わったとき、及びその逆ならば明細初期化処理を行う
        if (((denpyoTypeObj.prevValue === DENPYO_TYPE_REBATE) && (denpyoType !== DENPYO_TYPE_REBATE)) ||
            ((denpyoTypeObj.prevValue !== DENPYO_TYPE_REBATE) && (denpyoType === DENPYO_TYPE_REBATE))) {
            if (!afCheck_resetDenpyo(denpyoTypeObj)) {
                //「伝票詳細情報をクリアします。よろしいですか？」をキャンセルならば中断
                return;
            }
        }
    }
    denpyoTypeObj.prevValue = denpyoType;
    if (denpyoType === DENPYO_TYPE_DIRECT_SHIIRESAKI) {
        //伝票種別が直送（仕入先登録）の場合
        $("#directDeliveryList").prop("disabled", false);
    }
    asOnChangeDirectDeliveryList();
}

/**
 * 直送先名セレクトの変更イベント
 */
function asOnChangeDirectDeliveryList() {
    const $directDeliveryList = $("#directDeliveryList");
    if (!$directDeliveryList.prop("disabled") && $directDeliveryList.val() === "") {
        //直送先名セレクトが空白の場合
        $("#directDelivery").prop("disabled", false);
    } else {
        $("#directDelivery").prop("disabled", true).val("");
    }
}

/**
 * ヘッダ部：備考セレクトの変更時処理
 *
 * @param {object} vObj 備考セレクト
 */
function asChange_headerRemarks(vObj) {
    const $remarksText = $(vObj).next();
    if ($remarksText.val() !== "") {
        const xPrevValue = vObj.prevValue;
        if (!confirm("備考欄が上書きされますが、よろしいですか？")) {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
            return;
        }
    }
    //備考テキストに反映
    $remarksText.val($(vObj).val());
}

/**
 * 違算情報切替ボタン押下時処理。
 *
 */
function asToggleIsanInfo() {
    const $isanShowButton = $(".isan-show-button");
    const $isanShowButtonToggleText = $("#isanShowButtonToggleText");
    const xIsShowIsan = $isanShowButton.hasClass("isan-showing");
    //文言変更
    $isanShowButtonToggleText.text(xIsShowIsan ? "表示" : "非表示");
    //表示中クラスの切替
    $isanShowButton.toggleClass("isan-showing", !xIsShowIsan);
    //違算行の表示切替
    $(".isan-info-header-row, .isan-info-meisai-row").toggleClass("display-none", xIsShowIsan);

    //ヘッダ：違算行の表示制御
    if (!isShowTenpoColumn) {
        //店舗行は表示しない
        $(".tenpo-money-line-top, .tenpo-money-line").addClass("display-none");
    }

    const xIsCheck = $("input[name=taxRateDisplaySwitch]:checked").val();
    if (!xIsCheck) {
        //標準税率・軽減税率行は表示しない
        $(".tax-rate-display-switch").addClass("display-none");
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

/**
 * ヘッダ部：メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowHeaderMessage(vMessage) {
    $("#messageText_header").html(aspit.lfToBr(vMessage));
    $("#messageContainer_header").removeClass("display-none");
}

/**
 * ヘッダ部：メッセージ表示ブロックを非表示にする。
 */
function asHideHeaderMessage() {
    $("#messageText_header").empty();
    $("#messageContainer_header").addClass("display-none");
}

//endregion

//region セレクトボックス変更時処理
/**
 * 企業セレクトの変更時処理
 *
 * @param {object} vObj 企業セレクトオブジェクト
 */
function asChange_kigyo(vObj) {
    if (!afCheck_resetDenpyo(vObj)) {
        return;
    }

    aspit.openLoadingWait();
    // 企業 -> 店舗 -> 部門、
    //             -> 受注仕入先、
    //     -> 科目、
    //     -> 仕入先配送パターン、
    // -> 発注グループ使用判定
    // -> 営業所、受注営業所
    // -> 企業名・仕入先・店舗名変更時処理
    jQuery.when(
        dfd_tenpo().then(() => jQuery.when(dfd_bumon(), dfd_juchuShiiresaki())),
        dfd_kamoku(),
        dfd_shiiresakiDeliveryPattern()
    )
        .then(dfd_useHacchuGroup)
        .then(() => jQuery.when(dfd_eigyoshoCell(), dfd_juchuEigyoshoCell()))
        .then(() => asGet_settingListByKigyoAndShiiresakiAndTenpo(vObj))
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        })
        .always(aspit.closeLoadingWait);
}

/**
 * 仕入先セレクトの変更時処理
 *
 * @param {object} vObj 仕入先セレクトオブジェクト
 */
function asChange_shiiresaki(vObj) {
    if (!afCheck_resetDenpyo(vObj)) {
        return;
    }

    aspit.openLoadingWait();
    // 仕入先 -> 店舗 -> 部門、
    //       -> 仕入先配送パターン
    // ->企業名・仕入先・店舗名変更時処理
    jQuery.when(
        dfd_tenpo().then(dfd_bumon),
        dfd_shiiresakiDeliveryPattern()
    )
        .then(() => asGet_settingListByKigyoAndShiiresakiAndTenpo(vObj))
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        })
        .always(aspit.closeLoadingWait);
}

/**
 * 店舗セレクトの変更時処理
 *
 * @param {object} vObj 店舗セレクトオブジェクト
 */
function asChange_tenpo(vObj) {
    if (!afCheck_resetDenpyo(vObj)) {
        return;
    }

    aspit.openLoadingWait();
    // 店舗 -> 部門、
    //        受注仕入先
    // -> 発注グループ使用判定
    // -> 受注営業所
    // -> 企業名・仕入先・店舗名変更時処理
    jQuery.when(dfd_bumon(), dfd_juchuShiiresaki())
        .then(dfd_useHacchuGroup)
        .then(dfd_juchuEigyoshoCell)
        .then(() => asGet_settingListByKigyoAndShiiresakiAndTenpo(vObj))
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        })
        .always(aspit.closeLoadingWait);
}

/**
 * 受注仕入先セレクトの変更時処理
 *
 * @param {object} vObj 受注仕入先セレクトオブジェクト
 */
function asChange_juchuShiiresaki(vObj) {
    if (!afCheck_resetDenpyo(vObj)) {
        return;
    }

    aspit.openLoadingWait();
    // 受注仕入先
    // -> 発注グループ使用判定
    // -> 受注営業所
    // -> 企業名・仕入先・店舗名変更時処理
    dfd_useHacchuGroup()
        .then(dfd_juchuEigyoshoCell)
        .then(() => asGet_settingListByKigyoAndShiiresakiAndTenpo(vObj))
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        })
        .always(aspit.closeLoadingWait);
}

/**
 * 明細初期化処理。
 *
 * ・企業or店舗or受注仕入先セレクト変更時に実行される想定。
 *
 * @param {object} vObj 企業or店舗or受注仕入先セレクトオブジェクト or 伝票種別の管理用オブジェクト
 * @return {boolean} 処理続行時true
 */
function afCheck_resetDenpyo(vObj) {
    const $rows = $(".denpyo-meisai-row");
    let xIsExist = false;
    $rows.each(function () {
        const $row = $(this);
        if ($row.data("addFlag")) {
            xIsExist = true;
            return false;
        }
    });
    if (xIsExist) {
        //一行でも追加済行がある
        const xPrevValue = vObj.prevValue;
        if (!confirm("伝票詳細情報をクリアします。よろしいですか？")) {
            //選択値を変更前にもどす
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
            if (vObj === denpyoTypeObj) {
                $("#denpyoTypeRow input[name=denpyoType]").val([xPrevValue]);
            }
            return false;
        }
        //帳合先名クリア
        $("#choaiSakiCode").val("0");
        $("#choaiSakiName").empty();
        //総計クリア
        $("#denpyoHeader2Table span").empty();
        //明細削除処理
        $rows.each(function () {
            const $row = $(this);
            as_resetTargetRow($row);
        });
        asChangeUseEndShokuzai();

        //・食材追加ボタン表示
        $("#actionAddRow").removeClass("display-none");
        //<body>幅変更
        asChangeBodyWidth();
    }
    return true;
}

/**
 * 企業名・仕入先・店舗名変更時処理。
 *
 * 選択企業・仕入先・店舗のマスタ設定値を取得する。
 *
 * @param {object} vObj 企業or仕入先or店舗or受注仕入先セレクト
 * @return {object} DeferredのPromise object
 */
function asGet_settingListByKigyoAndShiiresakiAndTenpo(vObj) {
    const dfd = $.Deferred();
    const xKigyoCode = isKigyo ? "0" : $("#kigyo").val();
    const xShiiresakiCode = isKigyo ? $("#shiiresaki").val() : (isChoai ? $("#juchuShiiresaki").val() : "0");
    const xTenpoCode = $("#tenpo").val();
    aspit.log(`xKigyoCode=${xKigyoCode},xShiiresakiCode=${xShiiresakiCode},xTenpoCode=${xTenpoCode},vObj=${vObj.id}`, "asGet_settingListByKigyoAndShiiresakiAndTenpo");
    const xMergeData = [
        {"name": "kigyoCode", "value": xKigyoCode},
        {"name": "shiiresakiCode", "value": xShiiresakiCode},
        {"name": "tenpoCode", "value": xTenpoCode},
        {"name": "isModify", "value": REQUEST_DATA_IS_MODIFY},
        {"name": "isChoai", "value": isChoai ? 1 : 0}
    ];
    aspit.ajaxJSON({
        name: "asGet_settingListByKigyoAndTenpo",
        url: URL_GET_SETTING_LIST,
        data: aspit.getFormData(null, xMergeData, null),
        success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {number} resultCode
             * @property {string} resultMessage
             * @property {array} variableSettingList
             */
            if (json.resultCode === CODE_SUCCESSFUL) {
                asShowCriteria(json.variableSettingList, vObj);
            } else {
                asShowMainMessage(json.resultMessage);
            }
            dfd.resolve();
        },
        error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            dfd.reject();
        },
        complete: aspit.closeLoadingWait
    });
    return dfd.promise();
}

/**
 * 選択企業・店舗のマスタ設定値反映処理。
 *
 * ・取得データの格納、ヘッダ・明細の表示切替を行う。
 *
 * @param {array} vSettingList 設定リスト
 * @param {object} vObj        企業or仕入先or店舗セレクト
 */
function asShowCriteria(vSettingList, vObj) {
    let xObj;
    let xArrValue;
    let xArrKey;

    let xNoDisplayFlag;
    if (vObj.id === "kigyo" || vObj.id === "shiiresaki") {
        //企業セレクト変更時の処理
        //設定値の格納
        const $denpyoMeisaiHeader = $("#denpyoMeisaiHeader");
        $denpyoMeisaiHeader.data("masterTankaAutoReflectKubun", vSettingList["masterTankaAutoReflectKubun"]);
        $denpyoMeisaiHeader.data("existHacchuControl", vSettingList["existHacchuControl"]);
        $denpyoMeisaiHeader.data("shimeDay", vSettingList["shimeDay"]);
        $denpyoMeisaiHeader.data("sumHasuShori", vSettingList["sumHasuShori"]);
        $denpyoMeisaiHeader.data("sumHasuDigit", vSettingList["sumHasuDigit"]);
        $denpyoMeisaiHeader.data("taxHasuShori", vSettingList["taxHasuShori"]);
        $denpyoMeisaiHeader.data("taxHasuDigit", vSettingList["taxHasuDigit"]);
        $denpyoMeisaiHeader.data("taxCalculateMethod", vSettingList["taxCalculateMethod"]);
        $denpyoMeisaiHeader.data("taxCalculateSwitchGetsudo", vSettingList["taxCalculateSwitchGetsudo"]);

        $("#uriageDateName").data("kaikakeShimeDate", vSettingList["kaikakeShimeDate"]);

        isSoftMeritUseful = (vSettingList["isSoftMeritUseful"] === "1");
        usefulDateUseKubun = +vSettingList["usefulDateUseKubun"];

        //備考の表示切替
        xNoDisplayFlag = (vSettingList["remarksUseKubun"] === "0");
        $("#denpyoHeader3Table").toggleClass("display-none", xNoDisplayFlag);
        $("#header_remarks").val("");

        //備考セレクトの再構築・表示切替
        xNoDisplayFlag = (vSettingList["remarksList"].length === 0);
        //--セレクトの中身を初期化
        $("#remarksList option").remove();
        const $select = $("#remarksList");
        if (!xNoDisplayFlag) {
            //オブジェクトで返ってくるので、キーとデータを配列化
            xObj = vSettingList["remarksList"];
            xArrValue = _.values(xObj);
            xArrKey = _.keys(xObj);
            //初期化：先頭は空白をセット
            xArrValue.unshift("");
            xArrKey.unshift("");
            for (let xIdx = 0; xIdx < xArrKey.length; xIdx++) {
                const xKey = xArrKey[xIdx];
                const xText = xArrValue[xIdx];
                $("<option>").attr("value", xKey).addClass("data").text(xText).appendTo($select);
            }
        }
        $select.toggleClass("display-none", xNoDisplayFlag);

        //使用日の表示切替
        xNoDisplayFlag = (usefulDateUseKubun === 0);
        $(".useful-date").toggleClass("display-none", xNoDisplayFlag);
        $(".dummy-useful-date").toggleClass("display-none", !xNoDisplayFlag);
        const $usefulDate_Y = $("#usefulDate_Y");
        const $usefulDate_M = $("#usefulDate_M");
        const $usefulDate_D = $("#usefulDate_D");
        if (vSettingList["default_usefulDay"] === "") {
            //初期値：指定なし
            $usefulDate_Y.val("");
            $usefulDate_M.val("");
            $usefulDate_D.val("");
        } else {
            //初期値：納品日 + 使用日初期値
            const xNouhinDate = moment(aspit.getDateByPrefix("nouhinDate"));
            const xUsefulDate = xNouhinDate.add(+vSettingList["default_usefulDay"], "day");
            $usefulDate_Y.val(xUsefulDate.format("YYYY"));
            $usefulDate_M.val(xUsefulDate.format("MM"));
            $usefulDate_D.val(xUsefulDate.format("DD"));
        }
        usefulDate.setWeekName();

        //ソフメリ対象企業用項目の表示切替
        $(".soft-merit-column").toggleClass("display-none", !isSoftMeritUseful);

        //科目の使用可否設定
        isDisable_kamokuSelect = (vSettingList["isDisable_kamokuSelect"] === "1");
        $("#kamoku").prop("disabled", isDisable_kamokuSelect);

        //提供時間セレクトの再構築
        if (isSoftMeritUseful) {
            //オブジェクトで返ってくるので、キーとデータを配列化
            xObj = vSettingList["provideTimeList"];
            xArrValue = _.values(xObj);
            xArrKey = _.keys(xObj);
            const $rows = $(".denpyo-meisai-row");
            $rows.each(function () {
                const $row = $(this);
                const $select = $row.find(".provide-time select");
                for (let xIdx = 0; xIdx < xArrKey.length; xIdx++) {
                    const xKey = xArrKey[xIdx];
                    const xText = xArrValue[xIdx];
                    $("<option>").attr("value", xKey).addClass("data").text(xText).appendTo($select);
                }
            });
        } else {
            $(".provide-time select option").remove();
        }
    }
    if (!useHacchuGroup) {
        $("#juchuEigyosho").val(vSettingList["juchuEigyoshoCode"]);
        $("#juchuEigyoshoName").text(vSettingList["juchuEigyoshoName"]);
    }
    //伝票種別の活性制御
    if (isChoai) {
        $("#denpyoTypeRow input[name=denpyoType]").prop("disabled", false);
    } else {
        $("#denpyoTypeRow input[name=denpyoType]").prop("disabled", !vSettingList["isTohoTradeKigyo"]);
    }
    //直送先名のリスト更新
    const $directDeliveryList = $("#directDeliveryList");
    $directDeliveryList.empty().append("<option value=''></option>");
    vSettingList["directDeliveryList"].forEach((name) => {
        $directDeliveryList.append(`<option value='${name}'>${name}</option>`);
    });
    //変更イベント起動
    asOnClickDenpyoType();

    //設定値の格納
    fcKubun = +vSettingList["fcKubun"];
    isShowTenpoColumn = (vSettingList["isShowTenpoColumn"] === "1");

    //店舗合計金額行の表示切替／明細行の店舗項目の表示切替
    xNoDisplayFlag = !isShowTenpoColumn;
    $(".tenpo-money-line-top").toggleClass("display-none", xNoDisplayFlag);
    $(".tenpo-column").toggleClass("display-none", xNoDisplayFlag);

    asToggleTaxRateBlock();
    afValidateNouhinDateUriageDate();
    asShowAfterReduceTaxRateColumn();

    if (!aspit.isSmartphone()) {
        //幅の変更
        asChangeBodyWidth();
    }
}

//endregion

//region 食材追加用の関数
/**
 * 明細行の追加処理。
 *
 * @param {object} vSelectedData 選択されたデータ
 * @param {object} vObj 追加対象行オブジェクト
 * @return {boolean} 追加できた場合true
 * @typedef {Object} vSelectedData
 * @property {string} taxKubunForSwitch
 * @property {string} hacchuIrisu
 * @property {string} decimalHacchu
 * @property {number} shokuchiKubun
 * @property {string} honbuBaika
 * @property {string} tenpoBaika
 * @property {string} gyoshaShokuzaiCode
 * @property {string} kamokuName
 */
function af_addMeisaiRow(vSelectedData, vObj) {
    aspit.log(vSelectedData, "as_addMeisaiRow");
    const $targetRow = $(vObj);
    const fromShokuzaiSearch = ("shokuzaiId" in vSelectedData);
    let xDataForAddMeisai = [];
    if (fromShokuzaiSearch) {
        //食材選択レイヤ由来のデータをベースにキー名変換など
        xDataForAddMeisai = vSelectedData;
        xDataForAddMeisai["taxKubun"] = vSelectedData.taxKubunForSwitch - 0;
        xDataForAddMeisai["irisu"] = vSelectedData.hacchuIrisu - 0;
        xDataForAddMeisai["decimalHacchu"] = vSelectedData.decimalHacchu - 0;
        xDataForAddMeisai["honbuTanka"] = vSelectedData.shokuchiKubun === 1 ? "" : aspit.numberFormat(vSelectedData.honbuBaika, 2);
        xDataForAddMeisai["tenpoTanka"] = vSelectedData.shokuchiKubun === 1 ? "" : aspit.numberFormat(vSelectedData.tenpoBaika, 2);
    }
    xDataForAddMeisai["shukkaAmountValue"] = "";
    xDataForAddMeisai["shukkaAmountJuchuUnitValue"] = "";
    xDataForAddMeisai["honbuKingaku"] = "0";
    xDataForAddMeisai["tenpoKingaku"] = "0";
    xDataForAddMeisai["juchuAmount"] = "0";
    xDataForAddMeisai["remarks"] = "";

    if (showChoaiSaki && "choaiSakiCode" in vSelectedData && "choaiSakiName" in vSelectedData) {
        $("#choaiSakiCode").val(vSelectedData["choaiSakiCode"]);
        $("#choaiSakiName").text(vSelectedData["choaiSakiName"] || "帳合先無し");
    }

    //科目違い伝票登録否認区分 = 1 (認めない）のとき・・・科目CDのチェックを行う
    if (isDisable_kamokuSelect) {
        const $rows = $(".denpyo-meisai-row");
        const $firstRow = $rows.filter(":first");
        if ($firstRow.data("rowIndex") !== $targetRow.data("rowIndex")) {
            //１行目の科目と選択食材の科目が違う場合はメッセージ出力して終了
            if ($firstRow.data("kamokuCode") !== xDataForAddMeisai.kamokuCode) {
                const xMessage = "選択した食材ＣＤ " + xDataForAddMeisai.gyoshaShokuzaiCode + " は科目が１行目と異なります。\n（１行目：" + $firstRow.data("kamokuName") + "　" + ($rows.index(vObj) + 1) + "行目：" + xDataForAddMeisai.kamokuName + "）\n伝票には１行目と同じ科目の食材のみ登録できます。\n" + xDataForAddMeisai.kamokuName + "は別伝票で登録して下さい。";
                $("#" + xDataForAddMeisai["stateId"]).addClass("display-none");
                alert(xMessage);
                //追加NG
                return false;
            }
        }
    }

    //-- <tr>オブジェクトdataのセット --//
    $targetRow.data("addFlag", 1);
    $targetRow.data("shokuzaiId", xDataForAddMeisai.shokuzaiId);
    $targetRow.data("soubahin", xDataForAddMeisai.soubahinKubun);
    $targetRow.data("useStartDate", xDataForAddMeisai.useStartDate);
    $targetRow.data("useEndDate", xDataForAddMeisai.useEndDate);
    $targetRow.data("kamokuCode", xDataForAddMeisai.kamokuCode);
    $targetRow.data("kamokuName", xDataForAddMeisai.kamokuName);
    //列情報の取得
    const xColList = as_addMeisaiRow_createColList();
    for (let xIdx = 0; xIdx < xColList.length; xIdx++) {
        const xColDef = xColList[xIdx];
        as_addMeisaiRow_insertData(xDataForAddMeisai, xColDef, $targetRow);
    }
    isModified_dataForm = true;

    //各変更イベントを実行
    asToggleModifyTanka();
    asChangeUseEndShokuzai();

    //金額計算
    calculateKingakuAndTax();

    //<body>幅変更
    asChangeBodyWidth();

    //追加OK
    return true;
}

/**
 * 明細行の追加処理用の列情報リスト取得処理。
 *
 * @return {array} 列情報リスト
 */
function as_addMeisaiRow_createColList() {
    return ["食材名", "規格", "出荷数量", "出荷単位", "単価", "金額", "店舗単価", "店舗金額", "入数", "出荷数量(受注単位)", "受注数", "受注単位", "税率区分", "食材ｺｰﾄﾞ", "出荷明細備考", "実施日", "提供時間", "食種", "料理名", "行削除"];
}

/**
 * 明細行への選択データ追加処理。
 *
 * @param {object}  vDataForAddMeisaiRow 明細行追加用データ
 * @param {string}  colDef               列情報文字列
 * @param {object}  $targetRow              　 追加対象行オブジェクト
 * @typedef {Object} vDataForAddMeisaiRow
 * @property {number} shokuchi
 * @property {string} gyoshaShokuzaiName
 * @property {string} tankaUnitName
 * @property {string} honbuBaikaOldKigyo
 * @property {string} honbuBaikaNewKigyo
 * @property {string} honbuBaikaOldGyosha
 * @property {string} honbuBaikaNewGyosha
 * @property {string} honbuBaikaOldKigyoBefore
 * @property {string} honbuBaikaNewKigyoBefore
 * @property {string} honbuBaikaOldGyoshaBefore
 * @property {string} honbuBaikaNewGyoshaBefore
 * @property {string} tenpoTankaKubunOldKigyo
 * @property {string} tenpoTankaKubunNewKigyo
 * @property {string} tenpoTankaKubunOldGyosha
 * @property {string} tenpoTankaKubunNewGyosha
 * @property {string} tenpoBaikaOldKigyo
 * @property {string} tenpoBaikaNewKigyo
 * @property {string} tenpoBaikaOldGyosha
 * @property {string} tenpoBaikaNewGyosha
 * @property {string} tenpoBaikaOldKigyoBefore
 * @property {string} tenpoBaikaNewKigyoBefore
 * @property {string} tenpoBaikaOldGyoshaBefore
 * @property {string} tenpoBaikaNewGyoshaBefore
 * @property {string} useVmTanka
 * @property {string} upRate
 * @property {string} upKingaku
 * @property {string} tenpoBaikaForCalculate
 * @property {string} tenpoTankaKubunForCalculate
 * @property {string} hacchuUnitName
 */
function as_addMeisaiRow_insertData(vDataForAddMeisaiRow, colDef, $targetRow) {
    const rowIndex = $targetRow.data("rowIndex");
    let $input;
    let $div;
    let $td;
    switch (colDef) {
        case "食材名":
            $td = $targetRow.find(".shokuzai-name");
            $td.find("span").text(vDataForAddMeisaiRow.gyoshaShokuzaiName);
            $td.find("input.update-gyosha-shokuzai-code").val(vDataForAddMeisaiRow.gyoshaShokuzaiCode);
            $td.find("input.update-gyosha-shokuzai-name").val(vDataForAddMeisaiRow.gyoshaShokuzaiName);
            break;
        case "規格":
            $targetRow.find(".kikaku").text(vDataForAddMeisaiRow.kikaku);
            break;
        case "出荷数量":
            if (aspit.isPc()) {
                $input = $targetRow.find(".shukka-amount input");
                $input.removeClass("display-none");
                $input.val(vDataForAddMeisaiRow.shukkaAmountValue);
            } else {
                //スマホ・タブレット：ソフトウェアキーボード使用
                asInitializeSoftwareKeyboard_shukkaAmount(rowIndex);
                $div = $targetRow.find(".shukka-amount div.software-keyboard-area");
                $div.removeClass("display-none");
                $div.find("div").text(vDataForAddMeisaiRow.shukkaAmountValue);
                $div.find("input").val(vDataForAddMeisaiRow.shukkaAmountValue);
            }
            break;
        case "出荷単位":
            $targetRow.find(".tanka-unit-name").text(vDataForAddMeisaiRow.tankaUnitName);
            break;
        case "単価":
            if (aspit.isPc()) {
                $input = $targetRow.find(".text-honbu-tanka input");
            } else {
                //スマホ・タブレット：ソフトウェアキーボード
                asInitializeSoftwareKeyboard_honbuTanka(rowIndex);
                $div = $targetRow.find(".text-honbu-tanka div.software-keyboard-area");
                $div.find("div").text(vDataForAddMeisaiRow.honbuTanka);
                $input = $div.find("input");
            }
            //・共通部分
            $targetRow.find(".label-honbu-tanka span").text(vDataForAddMeisaiRow.honbuTanka);
            $input.val(vDataForAddMeisaiRow.honbuTanka);
            $input.data("defaultValue", vDataForAddMeisaiRow.honbuTanka);
            $input.data("masterValue", vDataForAddMeisaiRow.honbuTanka);
            $input.data("soubahin", vDataForAddMeisaiRow.soubahinKubun);
            $input.data("shokuchi", vDataForAddMeisaiRow.shokuchiKubun);
            $input.data("taxRate", vDataForAddMeisaiRow.taxRateKubun);
            $input.data("tax", vDataForAddMeisaiRow.taxKubun);
            $input.data("honbuBaikaOldKigyo", vDataForAddMeisaiRow.honbuBaikaOldKigyo);
            $input.data("honbuBaikaNewKigyo", vDataForAddMeisaiRow.honbuBaikaNewKigyo);
            $input.data("honbuBaikaOldGyosha", vDataForAddMeisaiRow.honbuBaikaOldGyosha);
            $input.data("honbuBaikaNewGyosha", vDataForAddMeisaiRow.honbuBaikaNewGyosha);
            $input.data("honbuBaikaOldKigyoBefore", vDataForAddMeisaiRow.honbuBaikaOldKigyoBefore);
            $input.data("honbuBaikaNewKigyoBefore", vDataForAddMeisaiRow.honbuBaikaNewKigyoBefore);
            $input.data("honbuBaikaOldGyoshaBefore", vDataForAddMeisaiRow.honbuBaikaOldGyoshaBefore);
            $input.data("honbuBaikaNewGyoshaBefore", vDataForAddMeisaiRow.honbuBaikaNewGyoshaBefore);
            break;
        case "金額":
            $targetRow.find(".honbu-kingaku span").text(vDataForAddMeisaiRow.honbuKingaku);
            break;
        case "店舗単価":
            if (aspit.isPc()) {
                $input = $targetRow.find(".text-tenpo-tanka input");
            } else {
                //スマホ・タブレット：ソフトウェアキーボード
                asInitializeSoftwareKeyboard_tenpoTanka(rowIndex);
                $div = $targetRow.find(".text-tenpo-tanka div.software-keyboard-area");
                $div.find("div").text(vDataForAddMeisaiRow.tenpoTanka);
                $input = $div.find("input");
            }
            //・共通部分
            $targetRow.find(".label-tenpo-tanka span").text(vDataForAddMeisaiRow.tenpoTanka);
            $input.val(vDataForAddMeisaiRow.tenpoTanka);
            $input.data("defaultValue", vDataForAddMeisaiRow.tenpoTanka);
            $input.data("masterValue", vDataForAddMeisaiRow.tenpoTanka);
            $input.data("shiireValue", vDataForAddMeisaiRow.tenpoTanka);
            $input.data("soubahin", vDataForAddMeisaiRow.soubahinKubun);
            $input.data("tenpoTankaKubunOldKigyo", vDataForAddMeisaiRow.tenpoTankaKubunOldKigyo);
            $input.data("tenpoTankaKubunNewKigyo", vDataForAddMeisaiRow.tenpoTankaKubunNewKigyo);
            $input.data("tenpoTankaKubunOldGyosha", vDataForAddMeisaiRow.tenpoTankaKubunOldGyosha);
            $input.data("tenpoTankaKubunNewGyosha", vDataForAddMeisaiRow.tenpoTankaKubunNewGyosha);
            $input.data("tenpoBaikaOldKigyo", vDataForAddMeisaiRow.tenpoBaikaOldKigyo);
            $input.data("tenpoBaikaNewKigyo", vDataForAddMeisaiRow.tenpoBaikaNewKigyo);
            $input.data("tenpoBaikaOldGyosha", vDataForAddMeisaiRow.tenpoBaikaOldGyosha);
            $input.data("tenpoBaikaNewGyosha", vDataForAddMeisaiRow.tenpoBaikaNewGyosha);
            $input.data("tenpoBaikaOldKigyoBefore", vDataForAddMeisaiRow.tenpoBaikaOldKigyoBefore);
            $input.data("tenpoBaikaNewKigyoBefore", vDataForAddMeisaiRow.tenpoBaikaNewKigyoBefore);
            $input.data("tenpoBaikaOldGyoshaBefore", vDataForAddMeisaiRow.tenpoBaikaOldGyoshaBefore);
            $input.data("tenpoBaikaNewGyoshaBefore", vDataForAddMeisaiRow.tenpoBaikaNewGyoshaBefore);
            $input.data("useVmTanka", vDataForAddMeisaiRow.useVmTanka);
            $input.data("upRate", vDataForAddMeisaiRow.upRate);
            $input.data("upKingaku", vDataForAddMeisaiRow.upKingaku);
            $input.data("hasuMethod", vDataForAddMeisaiRow.hasuMethod);
            $input.data("hasuDigit", vDataForAddMeisaiRow.hasuDigit);
            $input.data("tenpoBaikaForCalculate", vDataForAddMeisaiRow.tenpoBaikaForCalculate);
            $input.data("tenpoTankaKubunForCalculate", vDataForAddMeisaiRow.tenpoTankaKubunForCalculate);
            break;
        case "店舗金額":
            $targetRow.find(".tenpo-kingaku span").text(vDataForAddMeisaiRow.tenpoKingaku);
            break;
        case "入数":
            $targetRow.find(".irisu").text(vDataForAddMeisaiRow.irisu);
            break;
        case "出荷数量(受注単位)":
            const xIsHide = vDataForAddMeisaiRow.irisu === 1;
            if (aspit.isPc()) {
                $input = $targetRow.find(".shukka-amount-juchu-unit input").toggleClass("display-none", xIsHide);
            } else {
                //スマホ・タブレット：ソフトウェアキーボード使用
                asInitializeSoftwareKeyboard_shukkaAmountJuchuUnit(rowIndex);
                $div = $targetRow.find(".shukka-amount-juchu-unit div.software-keyboard-area");
                if (aspit.isTablet()) {
                    //タブレット：テキストの表示
                    $div.toggleClass("display-none", xIsHide);
                } else {
                    //スマホ：行の表示
                    if ($targetRow.find("div.arrow-button").hasClass("arrow-down")) {
                        //隠れ項目表示中なら表示切替
                        $div.closest("tr").toggleClass("display-none", xIsHide);
                    }
                    //三角アイコン押下による表示制御の対象／対象外にする
                    $div.closest("tr").toggleClass("not-show", xIsHide);
                }
                $div.find("div").text(vDataForAddMeisaiRow.shukkaAmountJuchuUnitValue);
                $input = $div.find("input");
            }
            //・共通部分
            $input.val(vDataForAddMeisaiRow.shukkaAmountJuchuUnitValue);
            $input.data("irisu", vDataForAddMeisaiRow.irisu);
            $input.data("decimalHacchu", vDataForAddMeisaiRow.decimalHacchu);
            break;
        case "受注数":
            $targetRow.find(".juchu").text(vDataForAddMeisaiRow.juchuAmount);
            break;
        case "受注単位":
            $targetRow.find(".juchu-unit-name").text(vDataForAddMeisaiRow.hacchuUnitName);
            break;
        case "税率区分":
            $targetRow.find(".tax-rate-name").text(vDataForAddMeisaiRow.taxKubun !== 2 && vDataForAddMeisaiRow.taxRateKubun === 0 ? "軽減" : "");
            break;
        case "食材ｺｰﾄﾞ":
            $targetRow.find(".shokuzai-code").text(vDataForAddMeisaiRow.gyoshaShokuzaiCode);
            break;
        case "出荷明細備考":
            const $remarks = $targetRow.find(".remarks");
            $input = $remarks.find("input");
            $input.data("required", 0).val(vDataForAddMeisaiRow.remarks);
            if (vDataForAddMeisaiRow.denpyoMeisaiInputTargetKubun > 0) {
                $input.removeClass("display-none");
                if (vDataForAddMeisaiRow.denpyoMeisaiInputTargetKubun === 1) {
                    $input.data("required", 1);
                    if (vDataForAddMeisaiRow.remarks === "") {
                        $remarks.addClass("table-cell-error");
                    }
                }
            } else {
                $remarks.find("span").removeClass("display-none");
                $remarks.find("span").text(vDataForAddMeisaiRow.remarks);
            }
            break;
        case "実施日":
            //初期値はヘッダの納品日
            $div = $targetRow.find(".conduct-date div");
            const xNouhinDate = moment(aspit.getDateByPrefix("nouhinDate"));
            $div.find("span").text(xNouhinDate.format("MM/DD"));
            $div.find("input").val(xNouhinDate.format("YYYY/MM/DD"));
            $div.removeClass("display-none");
            break;
        case "提供時間":
            $targetRow.find(".provide-time select").removeClass("display-none");
            break;
        case "食種":
            $targetRow.find(".food-type-name input").removeClass("display-none");
            break;
        case "料理名":
            $targetRow.find(".cooking-name input").removeClass("display-none");
            break;
    }
}

/**
 * 行削除ボタン押下時の処理。
 *
 * ・選択行を初期化して明細の最終行に移動させる。
 *
 * @param {object} obj       押下ボタンオブジェクト
 */
function asOnClick_deleteRow(obj) {
    const rowIndex = $(obj).data("rowIndex");
    const $targetRow = $("#denpyoMeisaiRow_" + rowIndex);
    if ($targetRow.data("addFlag")) {
        if (!confirm("明細行を削除します。よろしいですか？")) {
            return;
        }
    } else {
        //追加済みでない行は削除処理を実行しない。
        return;
    }

    //・選択行のコピー
    const $cloneRow = $targetRow.clone();
    //・選択行の削除
    $targetRow.remove();
    //・コピー行の初期化・追加
    $(".denpyo-meisai-row:last").after(as_resetTargetRow($cloneRow));
    //・食材追加ボタン表示
    $("#actionAddRow").removeClass("display-none");
    //帳合先名のクリア
    if (showChoaiSaki) {
        let isEmpty = true;
        $("#denpyoMeisaiBody tr").each((index, element) => {
            if ($(element).data("addFlag")) {
                isEmpty = false;
                return false;
            }
        });
        if (isEmpty) {
            $("#choaiSakiCode").val(0);
            $("#choaiSakiName").empty();
        }
    }
    //伝票金額計算
    calculateKingakuAndTax();
    //<body>幅変更
    asChangeBodyWidth();
    //・入力チェック
    afValidateNouhinDateUriageDate();
}

/**
 * 行削除押下時の選択行を初期化する処理。
 *
 * @param {object} $row 行（<tr>）のjQueryオブジェクト
 * @return {object} 初期化済（<tr>）のjQueryオブジェクト
 */
function as_resetTargetRow($row) {
    let $input;
    let $td;
    $row.data("addFlag", "").data("shokuzaiId", "").data("soubahin", "").data("useStartDate", "").data("useEndDate", "").data("kamokuCode", "").data("kamokuName", "");
    //食材名
    $td = $row.find(".shokuzai-name");
    $td.find("span").text("");
    $td.find("input.update-gyosha-shokuzai-code").val("");
    if (aspit.isSmartphone()) {
        //隠れ項目を非表示にする
        $td.find("div.arrow-button").removeClass("arrow-down").addClass("arrow-right");
        $td.parents("table").find(".criteria-cell-label-search").parent("tr").addClass("display-none");
    }
    //規格
    $row.find(".kikaku").text("");
    //出荷数量
    if (aspit.isPc()) {
        $row.find(".shukka-amount input").addClass("display-none").val("");
    } else {
        const $div = $row.find(".shukka-amount div.software-keyboard-area");
        $div.addClass("display-none");
        $div.find("div").text("");
        $div.find("input").val("");
    }
    //出荷単位
    $row.find(".tanka-unit-name").text("");
    //単価(本部)
    if (aspit.isPc()) {
        $input = $row.find(".text-honbu-tanka input");
    } else {
        const $div = $row.find(".text-honbu-tanka div.software-keyboard-area");
        $div.addClass("display-none");
        $div.find("div").text("");
        $input = $div.find("input");
    }
    //・共通部分
    $row.find(".label-honbu-tanka span").text("");
    $row.find(".invoice-honbu-tanka span").text("");
    $row.find(".text-honbu-tanka").addClass("display-none");
    $input.val("");
    $input.data("defaultValue", "");
    $input.data("masterValue", "");
    $input.data("soubahin", "");
    $input.data("shokuchi", "");
    $input.data("taxRate", "");
    $input.data("tax", "");
    $input.data("honbuBaikaOldKigyo", "");
    $input.data("honbuBaikaNewKigyo", "");
    $input.data("honbuBaikaOldGyosha", "");
    $input.data("honbuBaikaNewGyosha", "");
    $input.data("honbuBaikaOldKigyoBefore", "");
    $input.data("honbuBaikaNewKigyoBefore", "");
    $input.data("honbuBaikaOldGyoshaBefore", "");
    $input.data("honbuBaikaNewGyoshaBefore", "");
    //金額(本部)
    $row.find(".honbu-kingaku span").text("");
    //店舗単価
    if (aspit.isPc()) {
        $input = $row.find(".text-tenpo-tanka input");
    } else {
        const $div = $row.find(".text-tenpo-tanka div.software-keyboard-area");
        $div.addClass("display-none");
        $div.find("div").text("");
        $input = $div.find("input");
    }
    //・共通部分
    $row.find(".label-tenpo-tanka span").text("");
    $row.find(".invoice-tenpo-tanka span").text("");
    $row.find(".text-tenpo-tanka").addClass("display-none");
    $input.val("");
    $input.data("defaultValue", "");
    $input.data("masterValue", "");
    $input.data("shiireValue", "");
    $input.data("soubahin", "");
    $input.data("tenpoTankaKubunOldKigyo", "");
    $input.data("tenpoTankaKubunNewKigyo", "");
    $input.data("tenpoTankaKubunOldGyosha", "");
    $input.data("tenpoTankaKubunNewGyosha", "");
    $input.data("tenpoBaikaOldKigyo", "");
    $input.data("tenpoBaikaNewKigyo", "");
    $input.data("tenpoBaikaOldGyosha", "");
    $input.data("tenpoBaikaNewGyosha", "");
    $input.data("tenpoBaikaOldKigyoBefore", "");
    $input.data("tenpoBaikaNewKigyoBefore", "");
    $input.data("tenpoBaikaOldGyoshaBefore", "");
    $input.data("tenpoBaikaNewGyoshaBefore", "");
    $input.data("useVmTanka", "");
    $input.data("upRate", "");
    $input.data("upKingaku", "");
    $input.data("hasuMethod", "");
    $input.data("hasuDigit", "");
    $input.data("tenpoBaikaForCalculate", "");
    $input.data("tenpoTankaKubunForCalculate", "");
    //店舗金額
    $row.find(".tenpo-kingaku span").text("");
    //入数
    $row.find(".irisu").text("");
    //出荷数量(受注単位)
    if (aspit.isPc()) {
        $input = $row.find(".shukka-amount-juchu-unit input").addClass("display-none");
    } else {
        const $div = $row.find(".shukka-amount-juchu-unit div.software-keyboard-area");
        if (aspit.isTablet()) {
            $div.addClass("display-none");
        } else {
            $div.closest("tr").addClass("display-none not-show");
        }
        $div.find("div").text("");
        $input = $div.find("input");
    }
    //・共通部分
    $input.val("");
    $input.data("irisu", "");
    $input.data("decimalHacchu", "");
    //受注数
    $row.find(".juchu").text("");
    //受注単位
    $row.find(".juchu-unit-name").text("");
    //税率区分
    $row.find(".tax-rate-name").text("");
    //食材ｺｰﾄﾞ
    $row.find(".shokuzai-code").text("");
    //備考
    $td = $row.find(".remarks");
    $td.removeClass("table-cell-error");
    $td.find("span").addClass("display-none").text("");
    $input = $td.find("input");
    $input.addClass("display-none").val("");
    $input.data("required", 0);
    //実施日
    const $div = $row.find(".conduct-date div");
    $div.addClass("display-none");
    $div.find("span").text("");
    $div.find("input").val("");
    //提供時間
    $row.find(".provide-time select").addClass("display-none").val("0");
    //食種
    $row.find(".food-type-name input").addClass("display-none").val("");
    //料理名
    $row.find(".cooking-name input").addClass("display-none").val("");

    return $row;
}

//endregion

//region 単価計算用の関数
/**
 * マスタ単価反映押下時処理。
 */
function asOnClick_UpdateTankaByMaster() {
    //確認メッセージ
    if (!confirm("現在の明細にマスタ単価を反映します。よろしいですか？")) {
        return;
    }
    isModified_dataForm = true;

    const $rows = $(".denpyo-meisai-row");
    $rows.each(function () {
        const $row = $(this);
        const data = $row.data();
        if (data.addFlag && data.soubahin !== 2) {
            let $span;
            let $input;
            //本部マスタ単価の比較、反映
            $span = $row.find(".label-honbu-tanka span");
            $input = $row.find(".text-honbu-tanka input");
            asCopy_masterTanka($span, $input);
            //店舗マスタ単価の比較、反映
            $span = $row.find(".label-tenpo-tanka span");
            $input = $row.find(".text-tenpo-tanka input");
            asCopy_masterTanka($span, $input);
        }
    });

    //伝票金額計算
    calculateKingakuAndTax();
}

/**
 * 単価：入力値とマスタ値の比較処理。
 *
 * ・差異がある場合、マスタ値を表示し、文字を赤色にする。
 * ・差異がない場合、文字を黒色にする。
 *
 * @param {object} $span <span>オブジェクト
 * @param {object} $input <input>オブジェクト
 */
function asCopy_masterTanka($span, $input) {
    const masterValue = +aspit.removeComma($input.data("masterValue"));
    const xText = +aspit.removeComma($span.text());
    const xValue = +aspit.removeComma($input.val());
    //ラベルとマスタ単価を比較
    if (xText !== masterValue) {
        $span.addClass("master-tanka-difference");
    } else {
        $span.removeClass("master-tanka-difference");
    }
    //テキストとマスタ単価を比較
    if (xValue !== masterValue) {
        if (aspit.isPc()) {
            $input.addClass("master-tanka-difference");
        } else {
            //ソフトウェアキーボード用<div>要素に適用
            $input.prev().addClass("master-tanka-difference");
        }
    } else {
        if (aspit.isPc()) {
            $input.removeClass("master-tanka-difference");
        } else {
            //ソフトウェアキーボード用<div>要素に適用
            $input.prev().removeClass("master-tanka-difference");
        }
    }
    //マスタ単価を反映
    const xTemp = aspit.numberFormat(masterValue, 2);
    $span.text(xTemp);
    $input.val(xTemp);
    if (!aspit.isPc()) {
        //ソフトウェアキーボード用<div>要素にも適用
        $input.prev().text(xTemp);
    }
}

/**
 * 伝票取消ボタン押下時処理。
 */
function asOnClick_resetDenpyo() {
    //確認メッセージ
    if (!confirm("数量に0が設定されますが、よろしいですか？")) {
        return;
    }
    isModified_dataForm = true;

    //追加済行のみ処理を行う
    const $rows = $(".denpyo-meisai-row");
    $rows.each(function () {
        const $row = $(this);
        if ($row.data("addFlag")) {
            //数量に0セット
            $row.find(".shukka-amount input").val("0.000");
            $row.find(".shukka-amount-juchu-unit input").val("0.000");
            if (!aspit.isPc()) {
                //ソフトウェアキーボード用<div>要素にも適用
                $row.find(".shukka-amount div.shukka-amount-text").text("0.000");
                $row.find(".shukka-amount-juchu-unit div.shukka-amount-juchu-unit-text").text("0.000");
            }
        }
    });

    //伝票金額計算
    calculateKingakuAndTax();
}

/**
 * 違算消込ボタン押下時処理
 */
function asOnClick_ClearIsan() {
    //確認メッセージ
    let xColList = ["売上日"];
    if (REQUEST_DATA_DENPYO_KUBUN === "1") {
        if (!afGet_isUriageDateIsBeforeReducedTaxRateStartDate()) {
            xColList = xColList.concat(["返品元年月"]);
        }
    } else {
        if (afGet_isNewTaxStartDateBetweenNouhinDateToUriageDate()) {
            xColList = xColList.concat(["旧税率ﾌﾗｸﾞ"]);
        }
    }
    xColList = xColList.concat(["出荷数量", "単価"]);
    if (isShowTenpoColumn) {
        xColList = xColList.concat(["店舗単価"]);
    }
    if (!confirm(xColList.join("、") + "に\n企業情報が設定されますが、よろしいですか？")) {
        return;
    }
    isModified_dataForm = true;

    //違算消込済みフラグ
    $("#isIsanClearing").val("1");

    //〇違算情報で上書きする
    //売上日：精算仕入日を表示
    //・S_仕入伝票HF.精算仕入日がセレクトにない年で登録されている場合、年の変更は行わない（登録値としてあり得ない？）
    const xSeisanShiireDate = moment($("#uriageDateName").data("seisanShiireDate"));
    const $yearOption = $("#uriageDate_Y option[value=" + xSeisanShiireDate.format("YYYY") + "]");
    if ($yearOption.length) {
        $yearOption.prop("selected", true);
    }
    $("#uriageDate_M").val(xSeisanShiireDate.format("MM"));
    $("#uriageDate_D").val(xSeisanShiireDate.format("DD"));
    $("#uriageDate_Y").change();

    //科目CD
    const $kamoku = $("#kamoku");
    $kamoku.val($kamoku.data("shiireKamokuCode"));

    if (REQUEST_DATA_DENPYO_KUBUN === "1") {
        const $inputReturnMotoYM = $("input[name=returnMotoYM]");
        //違算情報で更新した値で判定
        if (!afGet_isUriageDateIsBeforeReducedTaxRateStartDate()) {
            //返品元年月
            const xShiireYM = moment($("#shiire_returnMotoYM").val() + "/01");
            //セレクト表示の場合
            $("#henpinMotoYM_Y").val(xShiireYM.format("YYYY"));
            $("#henpinMotoYM_M").val(xShiireYM.format("MM"));
            $inputReturnMotoYM.val(xShiireYM.format("YYYY/MM"));
        }
    } else {
        //違算情報で更新した値で判定
        if (afGet_isNewTaxStartDateBetweenNouhinDateToUriageDate()) {
            //旧税率ﾌﾗｸﾞ
            const $oldTaxRateFlag = $("#oldTaxRateFlag");
            $oldTaxRateFlag.prop("checked", (+$oldTaxRateFlag.data("shiireVal") === 1));
        }
    }

    //へッダ：合計金額
    const xIdList = afGet_headerKingakuIdList();
    for (let xIdx = 0; xIdx < xIdList.length; xIdx++) {
        const xId = xIdList[xIdx];
        const $shukkaInfo = $("#" + xId);
        const $isanInfo = $("#isan_" + xId);
        $shukkaInfo.text($isanInfo.text());
    }

    //明細：数量、単価、店舗単価
    const $rows = $(".denpyo-meisai-row");
    const $isan_rows = $(".isan-info-meisai-row");
    const rowCount = $rows.length;
    for (let xIdx = 0; xIdx < rowCount; xIdx++) {
        const $row = $rows.eq(xIdx);
        const $isan_row = $isan_rows.eq(xIdx);
        if ($row.data("addFlag")) {
            const $shukkaAmount = $row.find(".shukka-amount input");
            const $textHonbuTanka = $row.find(".text-honbu-tanka input");
            const $textTenpoTanka = $row.find(".text-tenpo-tanka input");
            $shukkaAmount.val($isan_row.find(".shukka-amount span").text().trim());
            $textHonbuTanka.val($isan_row.find(".honbu-tanka span").text().trim());
            $textTenpoTanka.val($isan_row.find(".tenpo-tanka span").text().trim());
            $row.find(".label-honbu-tanka span").text($isan_row.find(".honbu-tanka span").text());
            $row.find(".label-tenpo-tanka span").text($isan_row.find(".tenpo-tanka span").text());
            $row.find(".honbu-kingaku span").text($isan_row.find(".honbu-kingaku span").text());
            $row.find(".tenpo-kingaku span").text($isan_row.find(".tenpo-kingaku span").text());
            if (!aspit.isPc()) {
                //ソフトウェアキーボード用<div>要素にも適用
                $row.find(".shukka-amount div.shukka-amount-text").text($shukkaAmount.val());
                $row.find(".text-honbu-tanka div.text-honbu-tanka-text").text($textHonbuTanka.val());
                $row.find(".text-tenpo-tanka div.text-tenpo-tanka-text").text($textTenpoTanka.val());
            }
            //出荷数量(受注単位)計算
            calculateShukkaAmountJuchuUnit($shukkaAmount.get());
        }
    }
}

/**
 * 出荷数量の変更時処理。
 *
 * @param {object} vObj テキストオブジェクト
 */
function asChange_shukkaAmount(vObj) {
    //出荷数量(受注単位)計算
    calculateShukkaAmountJuchuUnit(vObj);

    const rowIndex = $(vObj).data("rowIndex");
    //出荷数量、本部単価、店舗単価のフォーマット
    afFormat_shukkaAmount(rowIndex);
    afFormat_tanka(rowIndex);
    if (!afFormat_tenpoTanka(rowIndex)) {
        const $textTenpoTanka = $("#textTenpoTanka_" + rowIndex);
        $textTenpoTanka.val($textTenpoTanka.data("defaultValue"));
    }
    //伝票金額計算
    calculateKingakuAndTax();
}

/**
 * 出荷数量(受注単位)の変更時処理。
 *
 * @param {object} vObj テキストオブジェクト
 */
function asChange_shukkaAmountJuchuUnit(vObj) {
    //出荷数量計算
    calculateShukkaAmount(vObj);

    const rowIndex = $(vObj).data("rowIndex");
    //出荷数量(受注単位)、本部単価、店舗単価のフォーマット
    afFormat_shukkaAmountJuchuUnit(rowIndex);
    afFormat_tanka(rowIndex);
    if (!afFormat_tenpoTanka(rowIndex)) {
        const $textTenpoTanka = $("#textTenpoTanka_" + rowIndex);
        $textTenpoTanka.val($textTenpoTanka.data("defaultValue"));
    }
    //伝票金額計算
    calculateKingakuAndTax();
}

/**
 * 本部単価の変更時処理
 *
 * @param {object} vObj テキストオブジェクト
 */
function asChange_honbuTanka(vObj) {
    const data = $(vObj).data();
    const rowIndex = data.rowIndex;
    //出荷数量、本部単価、店舗単価のフォーマット
    afFormat_shukkaAmount(rowIndex);
    if (afFormat_tanka(rowIndex)) {
        const $textTenpoTanka = $("#textTenpoTanka_" + rowIndex);
        const tenpoData = $textTenpoTanka.data();
        const xHonbuBaika = $(vObj).val();

        if (data.shokuchi === 1) {
            //店舗単価テキストに同値をセットするための処理
            tenpoData.defaultValue = xHonbuBaika;
        }

        //・店舗売価の設定：店舗適用区分 = 2 の場合、店舗単価の初期値が返却されるようにする。calculateTenpoTanka()参照。
        const xTenpoBaika = aspit.removeComma(+tenpoData.tenpoTankaKubunForCalculate < 2 ? tenpoData.tenpoBaikaForCalculate : tenpoData.defaultValue);

        //店舗単価の再計算
        $textTenpoTanka.val(calculateTenpoTanka(xHonbuBaika, tenpoData.tenpoTankaKubunForCalculate, xTenpoBaika, tenpoData));
    }
    afFormat_tenpoTanka(rowIndex);
    //伝票金額計算
    calculateKingakuAndTax();
}

/**
 * 店舗単価の変更時処理
 *
 * @param {object} vObj テキストオブジェクト
 */
function asChange_tenpoTanka(vObj) {
    const rowIndex = $(vObj).data("rowIndex");
    //出荷数量、店舗単価のフォーマット処理
    afFormat_tanka(rowIndex);
    afFormat_tenpoTanka(rowIndex);
    afFormat_shukkaAmount(rowIndex);
    //伝票金額計算
    calculateKingakuAndTax();
}

/**
 * 計算処理：出荷数量
 *
 * ・出荷数量 = 出荷数量(受注単位) * 入数
 *
 * @param {object} vObj テキストオブジェクト（出荷数量(受注単位)）
 */
function calculateShukkaAmount(vObj) {
    const rowIndex = $(vObj).data("rowIndex");
    const xShukkaAmountJuchuUnit = aspit.convertByRule($(vObj).val(), {"removeComma": true});
    const xIrisu = +$(vObj).data("irisu");

    let xValue = "";
    if (aspit.isValidNumeric(xShukkaAmountJuchuUnit) && xShukkaAmountJuchuUnit !== "") {
        //出荷数量(受注単位)に数値が入力されている場合
        if (aspit.isValidNumeric(xIrisu)) {
            const xCalcValue = parseFloat(xShukkaAmountJuchuUnit * xIrisu);
            if (aspit.isValidNumeric(xCalcValue)) {
                xValue = aspit.numberFormat(xCalcValue, 3);
            }
        }
    }
    $("#shukkaAmount_" + rowIndex).val(xValue);
    if (!aspit.isPc()) {
        //ソフトウェアキーボード用
        $("#shukkaAmountText_" + rowIndex).text(xValue);
    }
}

/**
 * 計算処理：出荷数量(受注単位)
 *
 * ・引数無しの場合、全行を計算する
 * ・出荷数量(受注単位) = 出荷数量 / 入数
 * ・小数発注不可の食材かつ上記の計算結果が小数ありの場合、空文字にする。
 *
 * @param {object} vObj テキストオブジェクト（出荷数量）
 */
function calculateShukkaAmountJuchuUnit(vObj) {
    //出荷数量テキストボックスの取得
    let $list;
    if (vObj && $(vObj).is(".shukka-amount input")) {
        $list = Array.from($(vObj));
    } else {
        $list = $(".shukka-amount input").toArray();
    }
    //計算処理
    $list.forEach(function (elem) {
        const rowIndex = $(elem).data("rowIndex");
        const xShukkaAmount = aspit.convertByRule($(elem).val(), {"removeComma": true});
        const $shukkaAmountJuchuUnit = $("#shukkaAmountJuchuUnit_" + rowIndex);
        if ($shukkaAmountJuchuUnit.length) {
            const xIrisu = +$shukkaAmountJuchuUnit.data("irisu");
            const xDecimalHacchu = String($shukkaAmountJuchuUnit.data("decimalHacchu"));

            let xValue = "";
            if (aspit.isValidNumeric(xShukkaAmount) && xShukkaAmount !== "") {
                //出荷数量に数値が入力されている場合
                if (aspit.isValidNumeric(xIrisu) && +xIrisu !== 1 && +xIrisu !== 0) {
                    //入数が1または0以外の場合
                    const xCalcValue = parseFloat(xShukkaAmount / xIrisu);
                    if (aspit.isValidNumeric(xCalcValue) && (xCalcValue % 1 === 0 || xDecimalHacchu !== "0")) {
                        //計算結果が整数または小数発注可の場合、計算処理をセット
                        xValue = aspit.numberFormat(xCalcValue, 3);
                    }
                }
            }
            $shukkaAmountJuchuUnit.val(xValue);
            if (!aspit.isPc()) {
                //ソフトウェアキーボード用
                $("#shukkaAmountJuchuUnitText_" + rowIndex).text(xValue);
            }
        }
    });
}

/**
 * 消費税計算処理：自社伝票情報用
 */
function calculateKingakuAndTax() {
    const $rows = $(".denpyo-meisai-row");

    const xParameterMap = afCreateParameterMapForHeader();
    /**
     * @typedef {object} xParameterMap
     * @property {string} taxCalcMethodSwitchGetsudo
     * @property {string} shimeDay
     * @property {string} baseDate
     */

    xParameterMap.meisai = [];
    $rows.each(function () {
        const $row = $(this);
        const data = $row.data();
        if (data.addFlag) {
            const rowIndex = data.rowIndex;
            const xMeisai = {};
            const $textHonbuTanka = $("#textHonbuTanka_" + rowIndex);
            xMeisai.shiireAmount = afForceConvertToNumber($("#shukkaAmount_" + rowIndex).val());
            xMeisai.tanka = afForceConvertToNumber($textHonbuTanka.val());
            xMeisai.tenpoTanka = afForceConvertToNumber($("#textTenpoTanka_" + rowIndex).val());
            xMeisai.taxRateKubun = $textHonbuTanka.data("taxRate");
            xMeisai.taxKubun = $textHonbuTanka.data("tax");
            xParameterMap.meisai.push(xMeisai);
        }
    });

    //==============================================================================
    // 〇金額計算処理
    // ※詳しい計算式については、『Caluclator.js -> aspit.calculateTax()』参照。
    //==============================================================================
    const xResultData = aspit.calculateTax(xParameterMap);

    //表示中の金額をクリア
    $("#denpyoHeader2Table tr:not(.isan-info-header-row) span").empty();

    //売上月度 < 軽減税率開始月度
    const xIsBefore = afGet_isUriageGetsudoIsBeforeReducedTaxRateStartGetsudo();

    //出力結果（HF）
    $("#kingakuExcludeTax").text(aspit.numberFormat(xResultData.kingakuExcludeTax));
    $("#tax").text(aspit.numberFormat(xIsBefore ? xResultData.tax_sotozeiTarget : xResultData.tax));
    $("#kingakuIncludeTax").text(aspit.numberFormat(xResultData.kingakuIncludeTax));
    $("#tenpoKingakuExcludeTax").text(aspit.numberFormat(xResultData.tenpoKingakuExcludeTax));
    $("#tenpoTax").text(aspit.numberFormat(xIsBefore ? xResultData.tenpoTax_sotozeiTarget : xResultData.tenpoTax));
    $("#tenpoKingakuIncludeTax").text(aspit.numberFormat(xResultData.tenpoKingakuIncludeTax));
    if (xResultData.standard) {
        $("#standard_kingakuExcludeTax").text(aspit.numberFormat(xResultData.standard.kingakuExcludeTax_sotozeiTarget + xResultData.standard.kingakuExcludeTax_uchizeiTarget));
        $("#standard_tax").text(aspit.numberFormat(xResultData.standard.tax));
        $("#standard_kingakuIncludeTax").text(aspit.numberFormat(xResultData.standard.kingakuIncludeTax_sotozeiTarget + xResultData.standard.kingakuIncludeTax_uchizeiTarget));
        $("#standard_tenpoKingakuExcludeTax").text(aspit.numberFormat(xResultData.standard.tenpoKingakuExcludeTax_sotozeiTarget + xResultData.standard.tenpoKingakuExcludeTax_uchizeiTarget));
        $("#standard_tenpoTax").text(aspit.numberFormat(xResultData.standard.tenpoTax));
        $("#standard_tenpoKingakuIncludeTax").text(aspit.numberFormat(xResultData.standard.tenpoKingakuIncludeTax_sotozeiTarget + xResultData.standard.tenpoKingakuIncludeTax_uchizeiTarget));
    }
    if (xResultData.reduced) {
        $("#reduced_kingakuExcludeTax").text(aspit.numberFormat(xResultData.reduced.kingakuExcludeTax_sotozeiTarget + xResultData.reduced.kingakuExcludeTax_uchizeiTarget));
        $("#reduced_tax").text(aspit.numberFormat(xResultData.reduced.tax));
        $("#reduced_kingakuIncludeTax").text(aspit.numberFormat(xResultData.reduced.kingakuIncludeTax_sotozeiTarget + xResultData.reduced.kingakuIncludeTax_uchizeiTarget));
        $("#reduced_tenpoKingakuExcludeTax").text(aspit.numberFormat(xResultData.reduced.tenpoKingakuExcludeTax_sotozeiTarget + xResultData.reduced.tenpoKingakuExcludeTax_uchizeiTarget));
        $("#reduced_tenpoTax").text(aspit.numberFormat(xResultData.reduced.tenpoTax));
        $("#reduced_tenpoKingakuIncludeTax").text(aspit.numberFormat(xResultData.reduced.tenpoKingakuIncludeTax_sotozeiTarget + xResultData.reduced.tenpoKingakuIncludeTax_uchizeiTarget));
    }

    //・ヘッダ：標準 or 軽減税率合計を空白表示するかのチェック
    // - 明細上に標準税率の食材が一つもない → 標準税率対象行を空白表示
    // - 明細上に軽減税率の食材が一つもない → 軽減税率対象行を空白表示
    let xShowStandard = false;
    let xShowReduced = false;
    $rows.each(function () {
        const $row = $(this);
        const data = $row.data();
        if (data.addFlag) {
            const rowIndex = data.rowIndex;
            const $textHonbuTanka = $("#textHonbuTanka_" + rowIndex);
            if (+$textHonbuTanka.data("tax") !== 2) {
                switch (+$textHonbuTanka.data("taxRate")) {
                    case 0:
                        xShowReduced = true;
                        break;
                    case 1:
                        xShowStandard = true;
                        break;
                    default:
                        //現在その他の税率は存在しない
                        break;
                }
            }
        }
    });
    /**
     * 指定した税率金額行を空白にする。
     * @param {string} vTaxRateName
     */
    const xDeleteKingaku = function (vTaxRateName) {
        const xIdList = ["kingakuIncludeTax", "kingakuExcludeTax", "tax", "tenpoKingakuIncludeTax", "tenpoKingakuExcludeTax", "tenpoTax"];
        for (let xIdx = 0; xIdx < xIdList.length; xIdx++) {
            $("#" + vTaxRateName + "_" + xIdList[xIdx]).text("");
        }
    };
    if (!xShowStandard) {
        xDeleteKingaku("standard");
    }
    if (!xShowReduced) {
        xDeleteKingaku("reduced");
    }

    //出力結果（MF）
    //消費税計算方法切替月度から月度開始日（終了日）を取得する
    const xTaxCalcMethodSwitchGetsudo = aspit.getGetsudoDate(xParameterMap.taxCalcMethodSwitchGetsudo, xParameterMap.shimeDay, 1);
    const baseDate = new moment(xParameterMap.baseDate);
    const taxCalcMethodSwitchDate = new moment(xTaxCalcMethodSwitchGetsudo["from"]);
    const xIsInvoice = !baseDate.isBefore(taxCalcMethodSwitchDate);
    const denpyoMeisaiHeaderData = $("#denpyoMeisaiHeader").data();
    /**
     * @typedef {object} denpyoMeisaiHeaderData
     * @property {string} taxCalculateMethod
     */

    let xIdx = 0;
    $rows.each(function () {
        const $row = $(this);
        const data = $row.data();
        if (data.addFlag) {
            const $textHonbuTanka = $row.find(".honbu-tanka input");
            const $invoiceHonbuTanka = $row.find(".invoice-honbu-tanka span");
            const $invoiceTenpoTanka = $row.find(".invoice-tenpo-tanka span");
            $invoiceHonbuTanka.text("");
            $invoiceTenpoTanka.text("");
            if (xIsInvoice) {
                //インボイス対応後の売上日の場合、税込・税抜単価を表示する
                switch (+denpyoMeisaiHeaderData.taxCalculateMethod) {
                    case 1: //1:税抜金額の積上げ
                        if ($textHonbuTanka.data("tax") === 1) {
                            //消費税区分：内税　税抜単価を表示
                            $invoiceHonbuTanka.text("（税抜）" + aspit.numberFormat(xResultData.meisai[xIdx].tankaExcludeTax, 2));
                            $invoiceTenpoTanka.text("（税抜）" + aspit.numberFormat(xResultData.meisai[xIdx].tenpoTankaExcludeTax, 2));
                        }
                        break;
                    case 2: // 2:税込金額の積上げ
                        if ($textHonbuTanka.data("tax") === 0) {
                            //消費税区分：外税　税込単価を表示
                            $invoiceHonbuTanka.text("（税込）" + (aspit.numberFormat(xResultData.meisai[xIdx].tankaTax + xResultData.meisai[xIdx].tankaExcludeTax, 2)));
                            $invoiceTenpoTanka.text("（税込）" + (aspit.numberFormat(xResultData.meisai[xIdx].tenpoTankaTax + xResultData.meisai[xIdx].tenpoTankaExcludeTax, 2)));
                        }
                        break;
                }
            }
            //金額表示
            $row.find(".honbu-kingaku span").text(aspit.numberFormat(xResultData.meisai[xIdx].kingaku));
            $row.find(".tenpo-kingaku span").text(aspit.numberFormat(xResultData.meisai[xIdx].tenpoKingaku));

            xIdx++;
        }
    });
}

/**
 * 消費税計算処理：違算情報用
 */
function calculateKingakuAndTax_isanInfo() {
    const $rows = $(".isan-info-meisai-row");

    const xParameterMap = afCreateParameterMapForHeader();

    //仕入伝票の旧税率ﾌﾗｸﾞで判断
    xParameterMap.oldTaxRateFlag = $("#oldTaxRateFlag").data("shiireVal").toString();
    //仕入伝票の返品元年月で判断
    xParameterMap.henpinMotoNengetsu = $("#shiire_returnMotoYM").val();

    xParameterMap.meisai = [];
    $rows.each(function () {
        const $row = $(this);
        const data = $row.data();
        const xMeisai = {};
        xMeisai.shiireAmount = afForceConvertToNumber($row.find(".shukka-amount span").text());
        xMeisai.tanka = afForceConvertToNumber($row.find(".honbu-tanka span").text());
        xMeisai.tenpoTanka = afForceConvertToNumber($row.find(".tenpo-tanka span").text());
        xMeisai.taxRateKubun = data.taxRate;
        xMeisai.taxKubun = data.tax;
        xParameterMap.meisai.push(xMeisai);
    });

    //金額計算処理
    const xResultData = aspit.calculateTax(xParameterMap);
    $("#denpyoHeader2Table tr.isan-info-header-row span").empty();

    //売上月度 < 軽減税率開始月度
    const xIsBefore = afGet_isUriageGetsudoIsBeforeReducedTaxRateStartGetsudo();

    //出力結果（HF）
    $("#isan_kingakuExcludeTax").text(aspit.numberFormat(xResultData.kingakuExcludeTax));
    $("#isan_tax").text(aspit.numberFormat(xIsBefore ? xResultData.tax_sotozeiTarget : xResultData.tax));
    $("#isan_kingakuIncludeTax").text(aspit.numberFormat(xResultData.kingakuIncludeTax));
    $("#isan_tenpoKingakuExcludeTax").text(aspit.numberFormat(xResultData.tenpoKingakuExcludeTax));
    $("#isan_tenpoTax").text(aspit.numberFormat(xIsBefore ? xResultData.tenpoTax_sotozeiTarget : xResultData.tenpoTax));
    $("#isan_tenpoKingakuIncludeTax").text(aspit.numberFormat(xResultData.tenpoKingakuIncludeTax));
    if (xResultData.standard) {
        $("#isan_standard_kingakuExcludeTax").text(aspit.numberFormat(xResultData.standard.kingakuExcludeTax_sotozeiTarget + xResultData.standard.kingakuExcludeTax_uchizeiTarget));
        $("#isan_standard_tax").text(aspit.numberFormat(xResultData.standard.tax));
        $("#isan_standard_kingakuIncludeTax").text(aspit.numberFormat(xResultData.standard.kingakuIncludeTax_sotozeiTarget + xResultData.standard.kingakuIncludeTax_uchizeiTarget));
        $("#isan_standard_tenpoKingakuExcludeTax").text(aspit.numberFormat(xResultData.standard.tenpoKingakuExcludeTax_sotozeiTarget + xResultData.standard.tenpoKingakuExcludeTax_uchizeiTarget));
        $("#isan_standard_tenpoTax").text(aspit.numberFormat(xResultData.standard.tenpoTax));
        $("#isan_standard_tenpoKingakuIncludeTax").text(aspit.numberFormat(xResultData.standard.tenpoKingakuIncludeTax_sotozeiTarget + xResultData.standard.tenpoKingakuIncludeTax_uchizeiTarget));
    }
    if (xResultData.reduced) {
        $("#isan_reduced_kingakuExcludeTax").text(aspit.numberFormat(xResultData.reduced.kingakuExcludeTax_sotozeiTarget + xResultData.reduced.kingakuExcludeTax_uchizeiTarget));
        $("#isan_reduced_tax").text(aspit.numberFormat(xResultData.reduced.tax));
        $("#isan_reduced_kingakuIncludeTax").text(aspit.numberFormat(xResultData.reduced.kingakuIncludeTax_sotozeiTarget + xResultData.reduced.kingakuIncludeTax_uchizeiTarget));
        $("#isan_reduced_tenpoKingakuExcludeTax").text(aspit.numberFormat(xResultData.reduced.tenpoKingakuExcludeTax_sotozeiTarget + xResultData.reduced.tenpoKingakuExcludeTax_uchizeiTarget));
        $("#isan_reduced_tenpoTax").text(aspit.numberFormat(xResultData.reduced.tenpoTax));
        $("#isan_reduced_tenpoKingakuIncludeTax").text(aspit.numberFormat(xResultData.reduced.tenpoKingakuIncludeTax_sotozeiTarget + xResultData.reduced.tenpoKingakuIncludeTax_uchizeiTarget));
    }
    let xIdx = 0;
    $rows.each(function () {
        const $row = $(this);
        //金額表示
        $row.find(".honbu-kingaku span").text(aspit.numberFormat(xResultData.meisai[xIdx].kingaku));
        $row.find(".tenpo-kingaku span").text(aspit.numberFormat(xResultData.meisai[xIdx].tenpoKingaku));

        xIdx++;
    });
}

/**
 * aspit.calculateTax()用のオブジェクト生成処理（ヘッダ部分のみ）
 *
 * @return 生成後のオブジェクト
 */
function afCreateParameterMapForHeader() {
    let xUriageDate = (EDIT_KUBUN === 0 || EDIT_KUBUN === 1 ? aspit.getDateByPrefix("uriageDate") : $("#uriageDate").val());
    const $oldTaxRateFlag = $("#oldTaxRateFlag");
    const oldTaxRateFlagData = $oldTaxRateFlag.data();
    const denpyoMeisaiHeaderData = $("#denpyoMeisaiHeader").data();
    /**
     * @typedef {object} denpyoMeisaiHeaderData
     * @property {number} taxHasuDigit
     * @property {number} taxHasuShori
     * @property {number} sumHasuDigit
     * @property {number} sumHasuShori
     * @property {string} taxCalculateSwitchGetsudo
     * @property {string} newTaxStartDate
     * @property {number} oldReducedTaxRate
     * @property {number} newReducedTaxRate
     * @property {number} oldTaxRate
     * @property {number} newTaxRate
     */

    const xParameterMap = {};
    xParameterMap.taxCalc_hasuShoriDigitKubun = denpyoMeisaiHeaderData.taxHasuDigit;
    xParameterMap.taxCalc_hasuShoriMethod = denpyoMeisaiHeaderData.taxHasuShori;
    xParameterMap.summary_hasuShoriDigitKubun = denpyoMeisaiHeaderData.sumHasuDigit;
    xParameterMap.summary_hasuShoriMethod = denpyoMeisaiHeaderData.sumHasuShori;
    xParameterMap.denpyoKubun = REQUEST_DATA_DENPYO_KUBUN;
    xParameterMap.shimeDay = denpyoMeisaiHeaderData.shimeDay;
    xParameterMap.baseDate = xUriageDate;
    xParameterMap.henpinMotoNengetsu = afGet_returnMotoYM();
    xParameterMap.reducedTaxRateStartDate = oldTaxRateFlagData.reducedTaxRateStartDate;
    xParameterMap.taxCalcMethodSwitchGetsudo = denpyoMeisaiHeaderData.taxCalculateSwitchGetsudo;
    xParameterMap.taxCalcMethod = denpyoMeisaiHeaderData.taxCalculateMethod;
    xParameterMap.oldTaxRateFlag = ($oldTaxRateFlag.prop("checked") ? "1" : "0");
    //消費税率・標準税率の制御
    const xReducedTaxRateStartDate = moment(xParameterMap.reducedTaxRateStartDate);
    const xNewTaxStartDate = moment(oldTaxRateFlagData.newTaxStartDate);
    xUriageDate = moment(xUriageDate);
    if (xUriageDate.isBefore(xReducedTaxRateStartDate)) {
        xParameterMap.reducedTaxRate = oldTaxRateFlagData.oldReducedTaxRate;
    } else {
        xParameterMap.reducedTaxRate = oldTaxRateFlagData.newReducedTaxRate;
    }
    if (xUriageDate.isBefore(xNewTaxStartDate)) {
        xParameterMap.standardTaxRate = oldTaxRateFlagData.oldTaxRate;
    } else {
        xParameterMap.standardTaxRate = oldTaxRateFlagData.newTaxRate;
    }

    return xParameterMap;
}

/**
 * 数値に変換する。
 *
 * ・数値に変換できない文字列の場合、0を返す。
 *
 * @param {string} vValue
 * @return {number} 変換後の数値
 */
function afForceConvertToNumber(vValue) {
    const xValue = aspit.removeComma(vValue);
    if (isFinite(xValue)) {
        return +xValue;
    } else {
        return 0;
    }
}

/**
 * 出荷数量のフォーマット処理。
 *
 * ・明細のテキストが変更されたとき呼ばれる想定。
 *
 * @param {number} vIdx 対象INDEX
 * @return {boolean} true:フォーマット成功、false:失敗
 */
function afFormat_shukkaAmount(vIdx) {
    const $shukkaAmount = $("#shukkaAmount_" + vIdx);
    const xTemp = aspit.convertByRule($shukkaAmount.val(), {"removeComma": true});
    const xValue = aspit.numberFormat(xTemp, 3);
    if (xValue === "NaN" || xTemp === "") {
        //更新しない
        return false;
    }
    $shukkaAmount.val(xValue);
    if (!aspit.isPc()) {
        //ソフトウェアキーボード用
        $("#shukkaAmountText_" + vIdx).text(xValue);
    }
    return true;
}

/**
 * 出荷数量(受注単位)のフォーマット処理。
 *
 * ・明細のテキストが変更されたとき呼ばれる想定。
 *
 * @param {number} vIdx 対象INDEX
 * @return {boolean} true:フォーマット成功、false:失敗
 */
function afFormat_shukkaAmountJuchuUnit(vIdx) {
    const $shukkaAmountJuchuUnit = $("#shukkaAmountJuchuUnit_" + vIdx);
    const xTemp = aspit.convertByRule($shukkaAmountJuchuUnit.val(), {"removeComma": true});
    const xValue = aspit.numberFormat(xTemp, 3);
    if (xValue === "NaN" || xTemp === "") {
        //更新しない
        return false;
    }
    $shukkaAmountJuchuUnit.val(xValue);
    if (!aspit.isPc()) {
        //ソフトウェアキーボード用
        $("#shukkaAmountJuchuUnitText_" + vIdx).text(xValue);
    }
    return true;
}

/**
 * 単価のフォーマット処理。
 *
 * ・明細のテキストが変更されたとき呼ばれる想定。
 *
 * @param {number} vIdx 対象INDEX
 * @return {boolean} true:フォーマット成功、false:失敗
 */
function afFormat_tanka(vIdx) {
    const $honbuTanka = $("#textHonbuTanka_" + vIdx);
    let xTemp = aspit.convertByRule($honbuTanka.val(), {"removeComma": true});
    let xValue = "";
    const xIsCheck = $("#modifyTanka").prop("checked");
    if (xIsCheck || $honbuTanka.data("soubahin") === 2) {
        if (aspit.isPc() && xTemp === "") {
            xTemp = $honbuTanka.data("defaultValue");
        }
        xValue = aspit.numberFormat(xTemp, 2);
        if (xValue === "NaN" || xTemp === "") {
            //更新しない
            return false;
        }
        $honbuTanka.val(xValue);
    }
    if (!aspit.isPc()) {
        //ソフトウェアキーボード用
        $("#textHonbuTankaText_" + vIdx).text(xValue);
    }
    return true;
}

/**
 * 店舗単価のフォーマット処理。
 *
 * ・明細のテキストが変更されたとき呼ばれる想定。
 *
 * @param {number} vIdx 対象INDEX
 * @return {boolean} true:フォーマット成功、false:失敗
 */
function afFormat_tenpoTanka(vIdx) {
    const $tenpoTanka = $("#textTenpoTanka_" + vIdx);
    if (fcKubun === 0) {
        //店舗単価を使用しない場合、本部単価と同等
        $tenpoTanka.val($("#textHonbuTanka_" + vIdx).val());
    }

    const xTemp = aspit.convertByRule($tenpoTanka.val(), {"removeComma": true});
    let xValue = "";
    const xIsCheck = $("#modifyTanka").prop("checked");
    if (xIsCheck || $tenpoTanka.data("soubahin") === 2) {
        xValue = aspit.numberFormat(xTemp, 2);
        if (xValue === "NaN" || xTemp === "") {
            //更新しない
            return false;
        }
        $tenpoTanka.val(xValue);
        if (!($tenpoTanka.data("useVmTanka") === 1 && $tenpoTanka.data("upRate") === 0)) {
            $tenpoTanka.data("defaultValue", xValue);
        }
    }
    if (!aspit.isPc()) {
        //ソフトウェアキーボード用
        $("#textTenpoTankaText_" + vIdx).text(xValue);
    }
    return true;
}

//endregion

//region update用の関数
/**
 * 確定コマンドボタン押下時処理。
 */
function asOnClick_update() {
    asHideMainMessage();

    //入力チェック
    if (!afValidate_update()) {
        return;
    }

    //更新確認
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    //一番上にスクロールさせる
    aspit.scrollTop();

    const xNouhinDate = REQUEST_DATA_IS_MODIFY ? $("#nouhinDate").val() : aspit.getDateByPrefix("nouhinDate");
    if (xNouhinDate !== aspit.getDateByPrefix("uriageDate")) {
        if (!confirm($("#nouhinDateName").text() + "と" + $("#uriageDateName").text() + "が異なりますがよろしいですか？")) {
            return;
        }
    }

    const $oldTaxRateFlag = $("#oldTaxRateFlag");
    if (REQUEST_DATA_DENPYO_KUBUN === "0" && $oldTaxRateFlag.prop("checked")) {
        //日付は、[M_ｺﾝﾄﾛｰﾙ].[新消費税開始日]の前日
        if (!confirm($oldTaxRateFlag.data("newTaxStartDatePrevDay") + "以前の消費税率を適用します。よろしいですか？")) {
            return;
        }
    }

    isModified_dataForm = false;

    //更新実行
    as_update(aspit.getFormData(dataForm, null, null));
}

/**
 * 確定コマンドボタン押下時の入力チェック
 */
function afValidate_update() {
    let $obj;
    let xKingaku;
    //---------------------------------------------------
    // ヘッダー部
    //---------------------------------------------------
    if (!REQUEST_DATA_IS_MODIFY) {
        if (isKigyo) {
            //▼【仕入先】「選択なし」項目選択
            $obj = $("#shiiresaki");
            if (!aspit.validateSelected($obj, "仕入先")) {
                return false;
            }
        } else {
            //▼【企業名】「選択なし」項目選択
            $obj = $("#kigyo");
            if (!aspit.validateSelected($obj, "企業名")) {
                return false;
            }
        }
        //▼【店舗】「選択なし」項目選択
        $obj = $("#tenpo");
        if (!aspit.validateSelected($obj, "店舗名")) {
            return false;
        }
        //▼【部門】「選択なし」項目選択
        $obj = $("#bumon");
        if ($obj.find("option.data").length > 0) {
            if (!aspit.validateSelected($obj, "部門名")) {
                return false;
            }
        }

        //-【元伝票番号】-----------------------------------------
        $obj = $("#motoDenpyoNumber");
        if (!aspit.validateNumericCode1($obj, "元伝票番号", 8)) {
            return false;
        }

        //-【納品日】日付妥当性チェック
        if (!aspit.validateDateByPrefix("nouhinDate", $("#nouhinDateName").text(), true, false)) {
            return false;
        }
    }
    //-【売上日】日付妥当性チェック
    if (!aspit.validateDateByPrefix("uriageDate", $("#uriageDateName").text(), true, false)) {
        return false;
    }
    //-【ﾋﾟｯｷﾝｸﾞ日】日付妥当性チェック
    if (!aspit.validateDateByPrefix("pickingDate", "ﾋﾟｯｷﾝｸﾞ日", false, false)) {
        return false;
    }

    //-【使用日】-----------------------------------------
    if (usefulDateUseKubun !== 0) {
        const xIsRequired = (usefulDateUseKubun === 2);
        if (!aspit.validateDateByPrefix("usefulDate", "使用日", xIsRequired, false)) {
            return false;
        }
        //納品日以降の設定かチェック
        const xNouhinDate = moment(REQUEST_DATA_IS_MODIFY ? $("#nouhinDate").val() : aspit.getDateByPrefix("nouhinDate"));
        const xUsefulDate = moment(aspit.getDateByPrefix("usefulDate"));
        if (xUsefulDate.isBefore(xNouhinDate, "day")) {
            alert("使用日には納品日以降を設定してください。");
            return false;
        }
    }

    if (!isKigyo) {
        //【営業所名】：必須チェック
        if (existHacchuGroup) {
            $obj = $("#eigyosho");
            if ($obj.is("select") && !$obj.hasClass("display-none")) {
                if (!aspit.validateSelected($obj, "営業所", ["-1"])) {
                    return false;
                }
            }
        }

        //【受注仕入先名】：必須チェック
        if (isChoai && !REQUEST_DATA_IS_MODIFY) {
            $obj = $("#juchuShiiresaki");
            if (!aspit.validateSelected($obj, "受注仕入先")) {
                return false;
            }
        }

        //【受注営業所名】：必須チェック
        if (isChoai) {
            $obj = $("#juchuEigyosho");
            if ($obj.is("select") && !$obj.hasClass("display-none")) {
                if (!aspit.validateSelected($obj, "受注営業所", ["-1"])) {
                    return false;
                }
            }
        }

        //【直送先名】：必須チェック、最大長チェック（54）
        const DENPYO_TYPE_DIRECT_SHIIRESAKI = "2";
        if (afGetDenpyoType() === DENPYO_TYPE_DIRECT_SHIIRESAKI) {
            $obj = $("#directDeliveryList");
            if (!aspit.isSelected($obj, [""])) {
                $obj = $("#directDelivery");
                if (!aspit.validateNotEmpty($obj, "直送先名")) {
                    return false;
                }
                if (!aspit.validateMaxLength($obj, "直送先名", 54)) {
                    return false;
                }
            }
        }
    }

    //・ヘッダ備考：最大長チェック（100）
    if (!$("#denpyoHeader3Table").hasClass("display-none")) {
        const $headerRemarks = $("#header_remarks");
        if (!aspit.validateMaxLength($headerRemarks, "備考", 100)) {
            return false;
        }
    }

    //-【伝票合計金額(税込)】-----------------------------------------
    xKingaku = $("#kingakuIncludeTax").text();
    if (!afValidateRangeKingaku(xKingaku)) {
        return false;
    }

    //-【店舗伝票合計金額(税込)】-----------------------------------------
    xKingaku = $("#tenpoKingakuIncludeTax").text();
    if (!afValidateRangeKingaku(xKingaku)) {
        return false;
    }

    //---------------------------------------------------
    // 明細部
    //---------------------------------------------------
    const denpyoMeisaiHeaderData = $("#denpyoMeisaiHeader").data();
    /**
     * @typedef {object} denpyoMeisaiHeaderData
     * @property {boolean} existHacchuControl
     * @property {number} masterTankaAutoReflectKubun
     * @property {object} shiireValue
     */
    let data;
    let xValue;
    let xTemp;
    let honbuTanka;
    let tankaList;
    let minValue;

    let xExistFlag = false;
    let xIsNotAllZero = false;

    const $rows = $(".denpyo-meisai-row");
    const $rows_isan = $(".isan-info-meisai-row");
    const rowCount = $rows.length;
    for (let xIdx = 0; xIdx < rowCount; xIdx++) {
        const $row = $rows.eq(xIdx);              //自社伝票情報
        const $row_isan = $rows_isan.eq(xIdx);    //企業検品情報
        if ($row.data("addFlag")) {
            xExistFlag = true;

            //出荷数量：数値チェック(整数7桁,小数3桁)
            $obj = $row.find(".shukka-amount input");
            if (!aspit.validateNotEmpty($obj, "出荷数量")) {
                return false;
            }

            //カンマを除去して数値チェック
            xValue = $obj.val();
            xTemp = aspit.removeComma(xValue);
            $obj.val(xTemp);
            if (!aspit.validateNumeric($obj, "出荷数量", 7, 3)) {
                return false;
            }
            $obj.val(aspit.numberFormat($obj.val(), 3));

            //--(返品伝票時)
            if (REQUEST_DATA_DENPYO_KUBUN === "1") {
                //マイナスチェック
                if ($obj.val().charAt(0) === "-") {
                    alert("返品伝票登録時、数量の－（マイナス）入力は不可です。");
                    aspit.setFocus($obj);
                    return false;
                }
            }

            //--(ALL0は登録不可)
            if (!REQUEST_DATA_IS_MODIFY) {
                xValue = +aspit.removeComma($obj.val());
                if (xValue !== 0) {
                    xIsNotAllZero = true;
                }
            } else {
                //訂正時は、ALL0で修正可能
                xIsNotAllZero = true;
            }

            //出荷数量(受注単位)：小数許容チェック
            $obj = $row.find(".shukka-amount-juchu-unit input");
            if ($obj.length && +$obj.data("irisu") !== 1) {
                //入数が1以外の場合
                xValue = aspit.convertByRule($obj.val(), {"removeComma": true});
                if (aspit.isValidNumeric(xValue) && xValue !== "") {
                    //数値が入力されている場合
                    if (xValue % 1 !== 0 && String($obj.data("decimalHacchu")) === "0") {
                        alert("受注単位の数量に小数は入力できません。");
                        aspit.setFocus($obj);
                        return false;
                    }
                }
            }

            //単価：必須チェック・数値チェック(整数7桁,小数2桁)・マスタ単価チェック
            $obj = $row.find(".honbu-tanka input");
            if (!$obj.parent().hasClass("display-none")) {
                if (!aspit.validateNotEmpty($obj, "単価")) {
                    return false;
                }
                data = $obj.data();
                minValue = (data.soubahin || denpyoMeisaiHeaderData.existHacchuControl ? 0 : 0.01);

                //カンマを除去して数値チェック
                xValue = $obj.val();
                xTemp = aspit.removeComma(xValue);
                $obj.val(xTemp);
                if (!aspit.validateNumeric($obj, "単価", 7, 2, minValue)) {
                    $obj.val(xValue);
                    return false;
                }
                $obj.val(xValue);

                if (!data.soubahin) {
                    tankaList = [];
                    tankaList.push(data.honbuBaikaOldKigyo);
                    tankaList.push(data.honbuBaikaNewKigyo);
                    tankaList.push(data.honbuBaikaOldGyosha);
                    tankaList.push(data.honbuBaikaNewGyosha);
                    tankaList.push(data.honbuBaikaOldKigyoBefore);
                    tankaList.push(data.honbuBaikaNewKigyoBefore);
                    tankaList.push(data.honbuBaikaOldGyoshaBefore);
                    tankaList.push(data.honbuBaikaNewGyoshaBefore);
                    if ($("#isIsanClearing").val() === "1") {
                        //違算消込時は、仕入伝票に登録されている単価も許可する
                        tankaList.push($row_isan.find(".honbu-tanka span").text());
                    }
                    if (!afValidateCompareTankaList($obj, "単価", tankaList)) {
                        $obj.val(xValue);
                        return false;
                    }
                }
                honbuTanka = xValue;
                $obj.val(aspit.numberFormat(xTemp, 2));
            }

            //本部金額：範囲チェック
            $obj = $row.find("td.honbu-kingaku span");
            xKingaku = $obj.text();
            if (!afValidateRangeKingaku(xKingaku)) {
                return false;
            }
            $obj.text(aspit.numberFormat(xKingaku, 0));

            if (isShowTenpoColumn) {
                //店舗単価：数値チェック(整数7桁,小数2桁)・マスタ単価チェック
                $obj = $row.find(".tenpo-tanka input");
                if (!$obj.parent().hasClass("display-none")) {
                    if (!aspit.validateNotEmpty($obj, "店舗単価")) {
                        return false;
                    }
                    data = $obj.data();
                    minValue = (data.soubahin || denpyoMeisaiHeaderData.existHacchuControl ? 0 : 0.01);

                    //カンマを除去して数値チェック
                    xValue = $obj.val();
                    xTemp = aspit.removeComma(xValue);
                    $obj.val(xTemp);
                    if (!aspit.validateNumeric($obj, "店舗単価", 7, 2, minValue)) {
                        $obj.val(xValue);
                        return false;
                    }
                    $obj.val(xValue);

                    if (!data.soubahin) {
                        tankaList = [];
                        tankaList.push(calculateTenpoTanka(honbuTanka, data.tenpoTankaKubunOldKigyo, data.tenpoBaikaOldKigyo, data));
                        tankaList.push(calculateTenpoTanka(honbuTanka, data.tenpoTankaKubunNewKigyo, data.tenpoBaikaNewKigyo, data));
                        tankaList.push(calculateTenpoTanka(honbuTanka, data.tenpoTankaKubunOldGyosha, data.tenpoBaikaOldGyosha, data));
                        tankaList.push(calculateTenpoTanka(honbuTanka, data.tenpoTankaKubunNewGyosha, data.tenpoBaikaNewGyosha, data));
                        tankaList.push(data.tenpoBaikaOldKigyoBefore);
                        tankaList.push(data.tenpoBaikaNewKigyoBefore);
                        tankaList.push(data.tenpoBaikaOldGyoshaBefore);
                        tankaList.push(data.tenpoBaikaNewGyoshaBefore);
                        if ($("#isIsanClearing").val() === "1") {
                            //違算消込時は、仕入伝票に登録されている店舗単価も許可する
                            tankaList.push($row_isan.find(".tenpo-tanka span").text());
                        }
                        if (denpyoMeisaiHeaderData.masterTankaAutoReflectKubun === 1) {
                            //ﾏｽﾀ単価自動反映区分1の場合、仕入伝票・入出荷予定伝票の店舗単価も許可する
                            tankaList.push(data.shiireValue);
                        }

                        if (!afValidateCompareTankaList($obj, "店舗単価", tankaList)) {
                            $obj.val(xValue);
                            return false;
                        }
                    }
                    $obj.val(aspit.numberFormat(xTemp, 2));
                }

                //店舗金額：範囲チェック
                $obj = $row.find("td.tenpo-kingaku span");
                xKingaku = $obj.text();
                if (!afValidateRangeKingaku(xKingaku)) {
                    return false;
                }
                $obj.text(aspit.numberFormat(xKingaku, 0));
            }

            //明細備考：最大長チェック(最大20桁)
            $obj = $row.find(".remarks input");
            if ($obj.length) {
                if ($obj.data("required")) {
                    if (!aspit.validateNotEmpty($obj, "明細備考")) {
                        return false;
                    }
                }
                if (!aspit.validateMaxLength($obj, "明細備考", 20)) {
                    return false;
                }
            }

            if (!aspit.isSmartphone()) {
                if (!REQUEST_DATA_IS_MODIFY) {
                    if (isSoftMeritUseful) {
                        //食種：最大長チェック(最大30桁)
                        $obj = $row.find(".food-type-name input");
                        if (!aspit.validateMaxLength($obj, "食種", 30)) {
                            return false;
                        }
                        //料理名：最大長チェック(最大60桁)
                        $obj = $row.find(".cooking-name input");
                        if (!aspit.validateMaxLength($obj, "料理名", 60)) {
                            return false;
                        }
                    }
                }
            }
        }
    }
    if (!xExistFlag) {
        alert("明細を入力してください。");
        return false;
    }
    if (!xIsNotAllZero) {
        alert("出荷数量が0以外の明細を入力してください。");
        aspit.setFocus($rows.eq(0).find(".shukka-amount input"));
        return false;
    }
    return true;
}

/**
 * 金額の許容範囲チェック処理。
 *
 * @param {number} vKingaku 金額
 */
function afValidateRangeKingaku(vKingaku) {
    const xKingaku = aspit.removeComma(vKingaku) - 0;
    if ((xKingaku > 99999999) || (xKingaku < -99999999)) {
        alert(getAspitMessage(CODE_MEISAI_KINGAKU_LIMIT_OVER));
        return false;
    }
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
    const textTanka = +aspit.removeComma($obj.val());
    let exists = false;
    for (let key in tankaList) {
        const tanka = +aspit.removeComma(tankaList[key]);
        if (textTanka === tanka) {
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
    const xHonbuBaika = aspit.removeComma(honbuBaika);
    const xTenpoBaika = aspit.removeComma(tenpoBaika);
    return aspit.calculateTenpoTanka(xHonbuBaika, tenpoTankaKubun, xTenpoBaika, data.useVmTanka, data.upRate, data.upKingaku, data.hasuDigit, data.hasuMethod);
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_update(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージの非表示
    asHideHeaderMessage();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_update", url: URL_UPDATE, data: vData, success: function (json) { // 正常系処理
            const xResultType = json.resultType;
            switch (xResultType) {
                case "alert":
                    //---------------------------------------------
                    // 科目比較チェックで差異があった場合
                    //---------------------------------------------
                    if (!confirm(json.resultMessage)) {
                        //更新中断
                        //処理待ち画像非表示化
                        aspit.closeLoadingWait();
                        return;
                    } else {
                        //更新続行（科目チェック済み）
                        const xMergeData = [{"name": "kamokuCheckedFlag", "value": "1"}];
                        as_update(aspit.getFormData(dataForm, xMergeData, null));
                    }
                    break;
                case "back":
                    //----------------------------------------------
                    // 入力データ次第で再度、更新処理が可能なエラー
                    //----------------------------------------------
                    //ヘッダ部にメッセージ表示
                    asShowHeaderMessage(json.resultMessage);
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    break;
                case "error":
                    //----------------------------------------------
                    // 再更新が不可能なエラー
                    //----------------------------------------------
                    as_update_showMessage(json.resultMessage);
                    break;
                case "success":
                    //----------------------------------------------
                    // 正常終了
                    //----------------------------------------------
                    //更新後用遷移ボタン表示
                    $("#continueButtonContainer").removeClass("display-none");

                    //修正・帳票出力を行う場合のために伝票番号のセット
                    $("#denpyoNumber").val(json.denpyoNumber);
                    gotoTjf060Form.denpyoNumber.value = json.denpyoNumber;

                    //未出荷一覧をリロード（表示ページ維持）
                    if (REQUEST_DATA_MOTO_PROGRAM_ID === "tjf040" && REQUEST_DATA_IS_MODIFY) {
                        if (parent.opener) {
                            /**
                             * @typedef {object} parent.opener
                             * @property {function} asStartPagination_loadMeisai
                             * @property {function} asOnClick_loadMeisai
                             */
                            if (!aspit.isSmartphone()) {
                                parent.opener.meisaiForm.createDateTime.value = "";
                                parent.opener.asStartPagination_loadMeisai(parent.opener.meisaiForm.page, "page");
                            } else {
                                parent.opener.asOnClick_loadMeisai();
                            }
                        }
                    }
                    //メッセージ表示
                    as_update_showMessage(json.resultMessage);
                    break;
                default:
                    as_update_showMessage(getAspitMessage(CODE_DB_ERROR));
                    break;
            }
        }, error: function () { // Ajaxエラー時処理
            as_update_showMessage(getAspitMessage(CODE_DB_ERROR));
        }
    });
}

/**
 * 更新処理後のメッセージ表示処理。
 *
 * @param {string} vMessage 指定メッセージ
 */
function as_update_showMessage(vMessage) {
    //コマンドリスト非表示化
    $("#commandOpenTmfk20, #commandGotoTjf040, #commandGotoTjf050 ,#commandGotoTjf060_DifferDenpyo, #commandGotoTjf060_HenpinDenpyo, #commandGotoTjf060_UriageDenpyo, #commandUpdate").remove();
    //メッセージ表示
    asShowMainMessage(vMessage);
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //<body>幅を元に戻す
    $("body").width("100%");
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region 画面遷移用関数群
/**
 * 売上伝票登録、返品伝票登録ボタン押下時処理
 *
 * @param {number} vDenpyoKubun 伝票区分
 */
function asOnClick_commandGotoTjf060(vDenpyoKubun) {
    if (afConfirmForPageClosing()) {
        gotoTjf060(vDenpyoKubun);
    }
}

/**
 * Tjf060に遷移する処理。
 *
 * @param {number} vDenpyoKubun 伝票区分
 */
function gotoTjf060(vDenpyoKubun) {
    gotoTjf060Form.reset();
    if (REQUEST_DATA_MOTO_PROGRAM_ID === "") {
        //メニューより遷移した場合、デフォルト値を引き継ぐ
    } else {
        //他機能画面より遷移した場合、選択値を引き継ぐ
        if (REQUEST_DATA_IS_MODIFY) {
            //●訂正モード
            gotoTjf060Form.motoDenpyoNumber.value = REQUEST_DATA_DENPYO_NUMBER;
            const $eigyosho = $("#eigyosho");
            if ($eigyosho.length) {
                gotoTjf060Form.eigyoshoCode.value = $eigyosho.val();
            } else {
                gotoTjf060Form.eigyoshoCode.value = "-1";
            }
            const $juchuShiiresaki = $("#juchuShiiresaki");
            if ($juchuShiiresaki.length) {
                gotoTjf060Form.juchuShiiresakiCode.value = $juchuShiiresaki.val();
            } else {
                gotoTjf060Form.juchuShiiresakiCode.value = "0";
            }
            const $juchuEigyosho = $("#juchuEigyosho");
            if ($juchuEigyosho.length) {
                gotoTjf060Form.juchuEigyoshoCode.value = $juchuEigyosho.val();
            } else {
                gotoTjf060Form.juchuEigyoshoCode.value = "-1";
            }
        } else {
            //●登録モード
            //・セレクトボックス：納品日、売上日、ﾋﾟｯｷﾝｸﾞ日、使用日、企業名、店舗名、部門名、科目名、配送ﾊﾟﾀｰﾝ
            gotoTjf060Form.nouhinDate.value = aspit.getDateByPrefix("nouhinDate");
            gotoTjf060Form.uriageDate.value = aspit.getDateByPrefix("uriageDate");
            gotoTjf060Form.pickingDate.value = aspit.getDateByPrefix("pickingDate");
            gotoTjf060Form.usefulDate.value = aspit.getDateByPrefix("usefulDate");
            if (isKigyo) {
                gotoTjf060Form.kigyoCode.value = "0";
                gotoTjf060Form.shiiresakiCode.value = $("#shiiresaki").val();
            } else {
                gotoTjf060Form.kigyoCode.value = $("#kigyo").val();
                gotoTjf060Form.shiiresakiCode.value = "0";
            }
            gotoTjf060Form.tenpoCode.value = $("#tenpo").val();
            gotoTjf060Form.bumonCode.value = $("#bumon").val();
            gotoTjf060Form.kamokuCode.value = $("#kamoku").val();
            gotoTjf060Form.shiiresakiDeliveryPatternCode.value = $("#shiiresakiDeliveryPattern").val();
        }
    }
    gotoTjf060Form.denpyoKubun.value = vDenpyoKubun;
    gotoTjf060Form.submit();
}

/**
 * 更新後の遷移ボタン押下時処理
 *
 * @param {number} vIsModify 訂正モードの場合true
 * @param {number} vMeisaiKeepFlag 「明細を保持して新規伝票登録を行う」の場合true
 */
function gotoTjf060_afterUpdated(vIsModify, vMeisaiKeepFlag) {
    gotoTjf060Form.reset();
    if (!vIsModify) {
        //続けて新規伝票登録を行う
        //明細を保持して新規伝票登録を行う
        //・納品日、売上日、ピッキング日、使用日、仕入先、企業名、店舗名、部門名、科目名、配送パターン
        // 営業所名、受注仕入先名、受注営業所名、伝票種別、直送先名
        gotoTjf060Form.nouhinDate.value = REQUEST_DATA_IS_MODIFY ? $("#nouhinDate").val() : aspit.getDateByPrefix("nouhinDate");
        gotoTjf060Form.uriageDate.value = aspit.getDateByPrefix("uriageDate");
        gotoTjf060Form.pickingDate.value = aspit.getDateByPrefix("pickingDate");
        gotoTjf060Form.usefulDate.value = aspit.getDateByPrefix("usefulDate");
        gotoTjf060Form.tenpoCode.value = $("#tenpo").val();
        gotoTjf060Form.bumonCode.value = $("#bumon").val();
        gotoTjf060Form.kamokuCode.value = $("#kamoku").val();
        gotoTjf060Form.shiiresakiDeliveryPatternCode.value = $("#shiiresakiDeliveryPattern").val();
        const denpyoType = afGetDenpyoType();
        const DENPYO_TYPE_DIRECT_KIGYO = "1";
        const DENPYO_TYPE_DIRECT_SHIIRESAKI = "2";
        if (denpyoType === DENPYO_TYPE_DIRECT_KIGYO) {
            gotoTjf060Form.denpyoType.value = DENPYO_TYPE_DIRECT_SHIIRESAKI;
            gotoTjf060Form.directDelivery.value = $("#directDelivery").val();
        } else {
            gotoTjf060Form.denpyoType.value = denpyoType;
            if (denpyoType === DENPYO_TYPE_DIRECT_SHIIRESAKI) {
                const $directDeliveryList = $("#directDeliveryList");
                if (aspit.isSelected($directDeliveryList, [""])) {
                    gotoTjf060Form.directDelivery.value = $directDeliveryList.val();
                } else {
                    gotoTjf060Form.directDelivery.value = $("#directDelivery").val();
                }
            }
        }
        if (!vMeisaiKeepFlag) {
            //続けて新規伝票登録を行う
            gotoTjf060Form.denpyoNumber.value = "0";
        } else if (showChoaiSaki) {
            //明細を保持して新規伝票登録を行うかつ帳合先の設定がある
            //帳合先
            gotoTjf060Form.choaiSakiCode.value = $("#choaiSakiCode").val();
        }
        gotoTjf060Form.paymentKubun.value = $("#paymentKubun").val();
        gotoTjf060Form.oldTaxRateFlag.value = $("#oldTaxRateFlag").prop("checked") ? "1" : "0";
    } else {
        // 修正を行う
        gotoTjf060Form.motoProgramId.value = "tjf050"; //出荷確定したので、売上伝票を参照できるようにする。
    }
    //↓共通
    gotoTjf060Form.denpyoKubun.value = REQUEST_DATA_DENPYO_KUBUN;
    if (isKigyo) {
        gotoTjf060Form.kigyoCode.value = "0";
        gotoTjf060Form.shiiresakiCode.value = $("#shiiresaki").val();
    } else {
        gotoTjf060Form.kigyoCode.value = $("#kigyo").val();
        gotoTjf060Form.shiiresakiCode.value = "0";
        const $eigyosho = $("#eigyosho");
        if ($eigyosho.length && !$eigyosho.hasClass("display-none")) {
            gotoTjf060Form.eigyoshoCode.value = $eigyosho.val();
        } else {
            gotoTjf060Form.eigyoshoCode.value = "-1";
        }
        const $juchuShiiresaki = $("#juchuShiiresaki");
        if ($juchuShiiresaki.length) {
            gotoTjf060Form.juchuShiiresakiCode.value = $juchuShiiresaki.val();
        } else {
            gotoTjf060Form.juchuShiiresakiCode.value = "0";
        }
        const $juchuEigyosho = $("#juchuEigyosho");
        if ($juchuEigyosho.length && !$juchuEigyosho.hasClass("display-none")) {
            gotoTjf060Form.juchuEigyoshoCode.value = $juchuEigyosho.val();
        } else {
            gotoTjf060Form.juchuEigyoshoCode.value = "-1";
        }
    }
    gotoTjf060Form.isModify.value = vIsModify;
    gotoTjf060Form.meisaiKeepFlag.value = vMeisaiKeepFlag;
    gotoTjf060Form.submit();
}

/**
 * 食材設定状況確認（tmfk20）をポップアップ起動する処理。
 *
 */
function openWindowTmfk20() {
    if (windowTmfk20 != null && !windowTmfk20.closed) {
        windowTmfk20.close();
    }
    windowTmfk20 = aspit.openWindow(URL_BLANK, "windowTmfk20", 900, 600);
    openTmfk20Form.submit();
}

//endregion

//region その他の関数群
/**
 * 「納品明細書を出力する」ボタン押下時処理
 */
function asOnClickPreviewPdf() {
    //処理待ち画像表示
    aspit.openLoadingWait();

    const xMergeData = [{"name": "kigyoCode", "value": isKigyo ? "" : $("#kigyo").val()}, {
        "name": "shiiresakiCode",
        "value": isKigyo ? $("#shiiresaki").val() : ""
    }, {"name": "denpyoNumber", "value": $("#denpyoNumber").val()}, {"name": "uriageDate", "value": aspit.getDateByPrefix("uriageDate")}];
    const xData = aspit.getFormData(null, xMergeData, null);
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asOnClickPreviewPdf", url: URL_PREVIEW, data: xData, success: function (jsonOfPdf) { // 正常系処理
            const xWaitData = aspit.getFormData(null, [{"name": "batchId", "value": jsonOfPdf.batchId}, {
                "name": "fileName",
                "value": jsonOfPdf.fileName
            }, {"name": "shoriId", "value": jsonOfPdf.shoriId}, {"name": "createDateTime", "value": jsonOfPdf.createDateTime}], null);
            const xParameterMap = {
                name: "asWaitPreviewPdf", url: URL_WAIT_PDF, interval: 5000, data: xWaitData, success: function (json) {
                    aspit.showPdfByPreviewLog(json.shoriId, "納品明細書", undefined, undefined, undefined, false);
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                }, error: function (json) {
                    asShowMainMessage(json.resultMessage);
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                }
            };
            aspit.waitProcessing(xParameterMap);
        }, error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
