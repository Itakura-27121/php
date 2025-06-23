/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_KICK_EXE_LOAD_MEISAI: false */
/*global URL_WAIT_LOAD_MEISAI: false */
/*global URL_UPDATE_RECORDS: false */
/*global URL_KICK_EXE_DOWNLOAD: false */
/*global URL_WAIT_DOWNLOAD: false */
/*global URL_LOAD_UPLOAD_LAYER: false */
/*global URL_UPLOAD_FORM: false */
/*global UPLOAD_FILE_SIZE_MAX_MB: false */
/*global URL_WAIT_UPLOAD: false */
/*global URL_LOAD_HISTORY_LAYER: false */
/*global URL_LOAD_DOWNLOAD_LAYER: false */
/*global URL_DELETE_DOWNLOAD_HISTORY: false */
/*global WORK_USER_TYPE: false */
/*global WORK_KIGYO_CODE: false */
/*global SHIIRE_MIN_YEAR: false */
/*global SHIIRE_MAX_YEAR: false */
/*global MIN_YEAR_LAST_UPDATE_DATE: false */
/*global MAX_YEAR_LAST_UPDATE_DATE: false */
/*global MIN_YEAR_HANDLING_DATE: false */
/*global LAST_UPDATE_DATE_TO: false */
/*global SHOHIN_CONNECTION: false */
/*global REQUIRED_ITEM: false */
/*global REGISTERED_BY: false */
/*global AUTO_SEARCH: false */

/**
 * 「商品データ照会」画面用JavaScriptファイル
 *
 * @version  Rev 23.8.10  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 * @version  Rev 24.5.20  V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11479) by 阿部
 * @version Rev 24.9.19  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1332） by 白水
 * @version  Rev 25.6.13  V2A9-1090 食の安心情報サービス通知機能追加（s-1329） by 伊藤
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @typedef {Object} meisaiForm
 * @typedef {Object} openWindowFmf020Form
 * @typedef {Object} openWindowFmf051Form
 * @typedef {Object} openWindowFmf100Form
 * @property {Object} pageLimit
 * @property {Object} shokuzaiCodeFrom
 * @property {Object} shokuzaiCodeTo
 * @property {Object} shokuzaiCodeList
 * @property {Object} shokuzaiCodeMethod
 * @property {Object} referenceTarget
 * @property {Object} relationShohinKbn
 * @property {Object} shiireAchievementsKbn
 * @property {Object} makerPrivateCodeFrom
 * @property {Object} makerPrivateCodeTo
 * @property {Object} makerPrivateCodeList
 * @property {Object} makerPrivateCodeMethod
 * @property {Object} commonShohinCodeFrom
 * @property {Object} commonShohinCodeTo
 * @property {Object} commonShohinCodeList
 * @property {Object} commonShohinCodeMethod
 * @property {Object} shohinNameCondition
 * @property {Object} kikakuCondition
 * @property {Object} genzairyoCondition
 * @property {Object} genzairyoGensanchiCondition
 * @property {Object} requiredItemCondition
 * @property {Object} publicationStatusCondition
 * @property {Object} createDateTime
 * @property {Object} mode
 * @property {Object} kigyoCode
 * @property {Object} gyoshaCode
 * @property {Object} makerCode
 * @property {Object} makerPrivateCode
 * @property {Object} commonShohinCode
 * @property {Object} hideQualityFlg
 * @property {Object} hidePriceFlg
 *
 */

//DateObj
let dateHandlingBaseDate;
let dateShiireBaseDateFrom;
let dateShiireBaseDateTo;
let lastUpdateDateFrom;
let lastUpdateDateTo;
let lastConfirmDateFrom;
let lastConfirmDateTo;
//編集フラグ
let isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
let dfd_shiiresaki;
let dfd_kigyo;
let dfd_daibunrui;
let dfd_gyotai;
let dfd_chiku;
let dfd_tenpo;
let dfd_bumon;
//ポップアップウィンドウ
let windowFmf020;
let windowFmf051;
let windowFmf100;

// ユーザータイプ定数
// 利用者区分(仕入先)
const USER_TYPE_SHIIRE = 2;
// 利用者区分(企業本部)
const USER_TYPE_HONBU = 3;
// 利用者区分(企業店舗)
const USER_TYPE_TENPO = 4;
// 利用者区分(メーカー)
const USER_TYPE_MAKER = 6;

// バッチ検索実行ステータス定数
// 正常終了
const SEARCH_SUCCESS = 100;
// エラーデータ有り
//const SEARCH_ERROR_DATA = 994;
// タイムアウトエラー
const SEARCH_TIME_OUT = 996;
// データ制限数オーバーエラー
const SEARCH_OVER_DATA = 997;
// 抽出データ無し
const SEARCH_NONE_DATA = 998;
// 異常終了
const SEARCH_ERROR_END = 999;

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
    $(document).on("click", ".text-button, .image-button, .image-icon, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);

        const $allergenCheckBox = $(".allergenCheckBox");
        const $nutritionCheckBox = $(".nutritionCheckBox");

        switch (this.id) {
            case "commandOpenWindowFmf020":
                //ポップアップ（コマンドリスト）
                asOnClick_openWindowFmf020();
                break;
            case "commandOpenWindowFmf051":
                //ポップアップ（コマンドリスト）
                asOnClick_openWindowFmf051();
                break;
            case "commandOpenWindowFmf100":
                //ポップアップ（コマンドリスト）
                asOnClick_openWindowFmf100();
                break;
            case "commandUpdateRecords":
                //更新（コマンドリスト）
                asOnClick_updateRecords();
                break;
            case "commandLoadDownloadLayer":
                //ダウンロード（コマンドリスト）
                asOnClick_loadDownloadLayer();
                break;
            case "commandLoadUploadLayer":
                //アップロード（コマンドリスト）
                asOnClick_loadUploadLayer();
                break;
            case "commandLoadHistoryLayer":
                //履歴レイヤ（コマンドリスト）
                asOnClick_loadHistoryLayer();
                break;
            case "commandToggleCriteria":
                //条件表示（コマンドリスト）
                asToggleSearchBlock(true);
                break;
            case "commandKickExeDownload":
                //ダウンロードレイヤ内ダウンロードボタン
                asOnClick_kickExeDownload();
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
                $("#kensakuFlg").val("0");
                asOnClick_kickExeLoadMeisai();
                break;
            case "loadMeisai_first":
            case "loadMeisaiUnder_first":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "first");
                break;
            case "loadMeisai_prev":
            case "loadMeisaiUnder_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "prev");
                break;
            case "loadMeisai_next":
            case "loadMeisaiUnder_next":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "next");
                break;
            case "loadMeisai_last":
            case "loadMeisaiUnder_last":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "last");
                break;
            case "loadMeisai_toggleOn":
            case "loadMeisaiUnder_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find(".confirmCheckBox").prop("checked", true);
                break;
            case "loadMeisai_toggleOff":
            case "loadMeisaiUnder_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find(".confirmCheckBox").prop("checked", false);
                break;
            case "img_dateHandlingBaseDate_calender":
                //取扱食材基準日（抽出条件コンテンツ・カレンダー）
                dateHandlingBaseDate.openCalendar();
                break;
            case "img_dateShiireBaseDateFrom_calender":
                //仕入実績期間（開始日）（抽出条件コンテンツ・カレンダー）
                dateShiireBaseDateFrom.openCalendar();
                break;
            case "img_dateShiireBaseDateTo_calender":
                //対象期間（抽出条件コンテンツ・カレンダー）
                //値指定の場合はアクションを行わない
                if ($("[name=shiireAchievementsKbn]:checked").val() === "1") {
                    dateShiireBaseDateTo.openCalendar();
                }
                break;
            case "img_lastUpdateDateFrom_calender":
                //最終更新日付（開始日）（抽出条件コンテンツ・カレンダー）
                lastUpdateDateFrom.openCalendar();
                break;
            case "img_lastUpdateDateTo_calender":
                //最終更新日付（終了日）（抽出条件コンテンツ・カレンダー）
                lastUpdateDateTo.openCalendar();
                break;
            case "img_lastConfirmDateFrom_calender":
                //最終確認日付（開始日）（抽出条件コンテンツ・カレンダー）
                lastConfirmDateFrom.openCalendar();
                break;
            case "img_lastConfirmDateTo_calender":
                //最終確認日付（終了日）（抽出条件コンテンツ・カレンダー）
                lastConfirmDateTo.openCalendar();
                break;
            case "selectAll_allergen":
                //アレルゲン情報全選択
                $allergenCheckBox.prop("checked", true);
                break;
            case "removeAll_allergen":
                //アレルゲン情報全選択解除
                $allergenCheckBox.prop("checked", false);
                break;
            case "selectAll_nutrition":
                //栄養成分全選択
                $nutritionCheckBox.prop("checked", true);
                break;
            case "removeAll_nutrition":
                //栄養成分情報全選択解除
                $nutritionCheckBox.prop("checked", false);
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
    // 取扱食材基準日
    dateHandlingBaseDate = aspit.getDateObj("dateHandlingBaseDate", "取扱食材基準日");
    dateHandlingBaseDate.minYear = MIN_YEAR_HANDLING_DATE;
    dateHandlingBaseDate.maxYear = MAX_YEAR_HANDLING_DATE;

    // if (WORK_USER_TYPE === USER_TYPE_HONBU || WORK_USER_TYPE === USER_TYPE_TENPO) {
    // 仕入実績期間（開始日）
    dateShiireBaseDateFrom = aspit.getDateObj("dateShiireBaseDateFrom", "仕入実績期間（開始日）");
    dateShiireBaseDateFrom.minYear = SHIIRE_MIN_YEAR;
    dateShiireBaseDateFrom.maxYear = SHIIRE_MAX_YEAR;
    // 仕入実績期間（終了日）
    dateShiireBaseDateTo = aspit.getDateObj("dateShiireBaseDateTo", "仕入実績期間（終了日）");
    dateShiireBaseDateTo.minYear = SHIIRE_MIN_YEAR;
    dateShiireBaseDateTo.maxYear = SHIIRE_MAX_YEAR;
    // }
    // 最終更新日付（開始日）
    lastUpdateDateFrom = aspit.getDateObj("lastUpdateDateFrom", "最終更新日付（開始日）");
    lastUpdateDateFrom.minYear = MIN_YEAR_LAST_UPDATE_DATE;
    lastUpdateDateFrom.maxYear = MAX_YEAR_LAST_UPDATE_DATE;
    // 最終更新日付（終了日）
    lastUpdateDateTo = aspit.getDateObj("lastUpdateDateTo", "最終更新日付（終了日）");
    lastUpdateDateTo.minYear = MIN_YEAR_LAST_UPDATE_DATE;
    lastUpdateDateTo.maxYear = MAX_YEAR_LAST_UPDATE_DATE;
    // 最終確認日付（開始日）
    lastConfirmDateFrom = aspit.getDateObj("lastConfirmDateFrom", "最終確認日付（開始日）");
    lastConfirmDateFrom.minYear = MIN_YEAR_LAST_UPDATE_DATE;
    lastConfirmDateFrom.maxYear = MAX_YEAR_LAST_UPDATE_DATE;
    // 最終確認日付（終了日）
    lastConfirmDateTo = aspit.getDateObj("lastConfirmDateTo", "最終更新日付（終了日）");
    lastConfirmDateTo.minYear = MIN_YEAR_LAST_UPDATE_DATE;
    lastConfirmDateTo.maxYear = MAX_YEAR_LAST_UPDATE_DATE;

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    const $kigyo = $("#kigyo");
    const $shiiresaki = $("#shiiresaki");
    const $gyotai = $("#gyotai");
    const $chiku = $("#chiku");
    let $tenpo = $("#tenpo");
    const $bumon = $("#bumon");

    //仕入先
    let shiiresakiCriteriaFactory;
    if ($shiiresaki.length) {
        let flagRefineOnlyKigyo;
        if (WORK_USER_TYPE === USER_TYPE_HONBU) {
            //本部ユーザログオン
            flagRefineOnlyKigyo = "1";
        } else {
            //店舗ユーザログオン
            flagRefineOnlyKigyo = "0";
        }
        shiiresakiCriteriaFactory = function () {
            return {
                "flagRefineOnlyKigyo": flagRefineOnlyKigyo,
                "showNotTraded": "1"
            };
        };
        dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresaki", "#shiiresaki", "code", "name", shiiresakiCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての仕入先"
        }]);
    } else {
        dfd_shiiresaki = aspit.createDummyDeferred();
    }

    //企業
    let kigyoCriteriaFactory;
    if ($kigyo.length) {
        kigyoCriteriaFactory = function () {
            return {
                "baseDate": "",
                "useSafety": "1"
            };
        };
        dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての企業"
        }]);
    } else {
        dfd_kigyo = aspit.createDummyDeferred();
    }

    //大分類
    let daibunruiCriteriaFactory = function () {
        return {"kigyoCode": 0};
    };
    dfd_daibunrui = aspit.createSelectboxDeferred("daibunrui", "#daibunrui", "code", "name", daibunruiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての大分類"
    }]);

    //業態セレクト用
    let gyotaiCriteriaFactory = function () {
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

    //地区セレクト用
    let chikuCriteriaFactory = function () {
        return {};
    };

    if ($chiku.length) {
        dfd_chiku = aspit.createSelectboxDeferred("chiku", "#chiku", "code", "name", chikuCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての地区"
        }]);
    }

    //店舗セレクト用
    let tenpoCriteriaFactory = function () {
        //選択業態コードを取得
        let gyotaiList = [];
        if ($gyotai.val()) {
            gyotaiList = $gyotai.val();
        }
        let gyotaiPKey;
        if ($("#gyotai option:selected").val() !== "0" && WORK_USER_TYPE === USER_TYPE_HONBU) {
            //カンマ区切りの文字列に変換
            gyotaiPKey = gyotaiList.join(",");
        } else {
            gyotaiPKey = "";
        }
        //選択地区コードを取得
        let chikuList = [];
        if ($chiku.val()) {
            chikuList = $chiku.val();
        }
        let chikuPKey;
        if ($("#chiku option:selected").val() !== "0" && WORK_USER_TYPE === USER_TYPE_HONBU) {
            //カンマ区切りの文字列に変換
            chikuPKey = chikuList.join(",");
        } else {
            chikuPKey = "";
        }
        return {
            "gyotaiCode": gyotaiPKey,
            "chikuCode": chikuPKey
        };
    };
    if ($tenpo.length) {
        dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "code", "name", tenpoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての店舗"
        }]);
    } else {
        dfd_tenpo = aspit.createDummyDeferred();
    }

    //部門セレクト用
    let bumonCriteriaFactory = function () {
        $tenpo = $("#tenpo");
        let tenpoList = [];
        if ($("#tenpo option:selected").val() === "0") {
            //「全ての店舗」が選択済みになっている場合は。「全ての店舗」以外のoptionが入る
            $("#tenpo .data").each(function (i) {
                tenpoList.push($(this).val());
            });
        } else {
            if ($tenpo.val()) {
                tenpoList = $tenpo.val();
            }
        }
        let tenpoListAddZero = [];
        tenpoListAddZero = tenpoList.map(function (element) {
            return ("00000000" + WORK_KIGYO_CODE).slice(-8) + ("0000" + element).slice(-4);
        });
        let tenpoPKey;
        if (WORK_USER_TYPE === USER_TYPE_HONBU) {
            //カンマ区切りの文字列に変換
            tenpoPKey = tenpoListAddZero.join(",");
        } else {
            tenpoPKey = "";
        }
        let tenpoCode;
        if (tenpoPKey === "" && $("#hidTenpoChangeFlg").val() === "1") {
            //店舗名で「全ての店舗」のみ表示の場合は、部門名が「全ての部門」のみとなる
            tenpoCode = 99999;
        } else {
            tenpoCode = 0;
        }
        return {
            "tenpoPKey": tenpoPKey,
            "tenpoCode": tenpoCode
        };
    };

    if ($bumon.length) {
        dfd_bumon = aspit.createSelectboxDeferred("bumon", "#bumon", "codeName", "name", bumonCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての部門"
        }]);
    } else {
        dfd_bumon = aspit.createDummyDeferred();
    }

    /*--------------------
     * 検索レイヤ表示用
     */

    //仕入先
    aspit.addSearchLayer("shiiresaki", "#shiiresakiLabel", 1, "#shiiresaki", "code", "name", shiiresakiCriteriaFactory);
    //大分類
    aspit.addSearchLayer("daibunrui", "#daibunruiLabel", 1, "#daibunrui", "code", "name", daibunruiCriteriaFactory);
    //企業
    aspit.addSearchLayer("kigyo", "#kigyoLabel", 1, "#kigyo", "code", "name", kigyoCriteriaFactory);
    //業態検索レイヤ
    aspit.addSearchLayer("gyotai", "#gyotaiLabel", 1, "#gyotai", "code", "name", gyotaiCriteriaFactory);
    //地区検索レイヤ
    aspit.addSearchLayer("chiku", "#chikuLabel", 1, "#chiku", "code", "name", chikuCriteriaFactory);
    //店舗検索レイヤ
    aspit.addSearchLayer("tenpo", "#tenpoLabel", 1, "#tenpo", "code", "name", tenpoCriteriaFactory);
    /*--------------------
     * 検索フォームイベント割り当て
     */

    //検索フォーム：食材コード・指定方法
    $(document).on("change", "#searchForm input[name=shokuzaiCodeMethod]", asChangeShokuzaiCodeMethod);
    //検索フォーム：メーカープライベートコード・指定方法
    $(document).on("change", "#searchForm input[name=makerPrivateCodeMethod]", asChangeMakerPrivateCodeMethod);
    //検索フォーム：共通商品コード・指定方法
    $(document).on("change", "#searchForm input[name=commonShohinCodeMethod]", asChangeCommonShohinCodeMethod);

    //タブ切り替え
    $(document).on("click", ".criteria-tab-item-off", function () {
        asOnClick_loadHistoryLayer_tab(this);
    });

    //検索項目表示名の変更（食材コード・食材名称）
    $(document).on("change", "#searchForm input[name=referenceTarget]", asLabelControl);

    //業態セレクトの変更イベント
    $(document).on("change", "#gyotai", function () {
        jQuery.when(dfd_tenpo().then(dfd_bumon))
            .always(aspit.openLoadingWait())
            .fail(function () {
                asShowCriticalErrorMessage(CODE_DB_ERROR);
            })
            .always(aspit.closeLoadingWait);
        $("#hidTenpoChangeFlg").val("1");
    });
    //地区セレクトの変更イベント
    $(document).on("change", "#chiku", function () {
        dfd_tenpo().then(dfd_bumon)
            .always(aspit.openLoadingWait())
            .fail(function () {
                asShowCriticalErrorMessage(CODE_DB_ERROR);
            })
            .always(aspit.closeLoadingWait);
        $("#hidTenpoChangeFlg").val("1");
    });
    //店舗セレクトの変更イベント
    $(document).on("change", "#tenpo", function () {
        dfd_bumon()
            .always(aspit.openLoadingWait())
            .fail(function () {
                asShowCriticalErrorMessage(CODE_DB_ERROR);
            })
            .always(aspit.closeLoadingWait);
        $("#hidTenpoChangeFlg").val("1");
    });

    //検索フォーム：取扱食材基準日
    $(document).on("change", "#dateHandlingBaseDate_Y, #dateHandlingBaseDate_M, #dateHandlingBaseDate_D", dateHandlingBaseDate.setWeekName);
    //検索フォーム：仕入実績期間（開始日）
    $(document).on("change", "#dateShiireBaseDateFrom_Y, #dateShiireBaseDateFrom_M, #dateShiireBaseDateFrom_D", dateShiireBaseDateFrom.setWeekName);
    //検索フォーム：仕入実績期間（終了日）
    $(document).on("change", "#dateShiireBaseDateTo_Y, #dateShiireBaseDateTo_M, #dateShiireBaseDateTo_D", dateShiireBaseDateTo.setWeekName);
    //検索フォーム：最終更新日付（開始日）
    $(document).on("change", "#lastUpdateDateFrom_Y, #lastUpdateDateFrom_M, #lastUpdateDateFrom_D", lastUpdateDateFrom.setWeekName);
    //検索フォーム：最終更新日付（終了日）
    $(document).on("change", "#lastUpdateDateTo_Y, #lastUpdateDateTo_M, #lastUpdateDateTo_D", lastUpdateDateTo.setWeekName);
    //検索フォーム：最終確認日付（開始日）
    $(document).on("change", "#lastConfirmDateFrom_Y, #lastConfirmDateFrom_M, #lastConfirmDateFrom_D", lastConfirmDateFrom.setWeekName);
    //検索フォーム：最終確認日付（終了日）
    $(document).on("change", "#lastConfirmDateTo_Y, #lastConfirmDateTo_M, #lastConfirmDateTo_D", lastConfirmDateTo.setWeekName);

    // 日付指定無しボタンのクリックイベント
    $(document).on("click", ".reset-baseDate", function () {
        const buttonIdName = $(this).attr("id");
        switch (buttonIdName) {
            case "noSelectHandlingBaseDate":
                asClearDateBaseDate("dateHandlingBaseDate", "取扱食材基準日");
                break;
            case "noSelectShiireDate_from":
                asClearDateBaseDate("dateShiireBaseDateFrom", "仕入実績期間（開始日）");
                break;
            case "noSelectShiireDate_to":
                asClearDateBaseDate("dateShiireBaseDateTo", "仕入実績期間（終了日）");
                break;
            case "noSelectUpdateDate_from":
                asClearDateBaseDate("lastUpdateDateFrom", "最終更新日付（開始日）");
                break;
            case "noSelectUpdateDate_to":
                asClearDateBaseDate("lastUpdateDateTo", "最終更新日付（終了日）");
                break;
            case "noSelectConfirmDate_from":
                asClearDateBaseDate("lastConfirmDateFrom", "最終確認日付（開始日）");
                break;
            case "noSelectConfirmDate_to":
                asClearDateBaseDate("lastConfirmDateTo", "最終確認日付（終了日）");
                break;
        }
    });

    //カテゴリ開閉
    $(document).on("click", ".criteria-group-header", function () {
        const xValue = $(this).find("div").attr("id").replace("_header", "");
        const $selector = $("#" + xValue + "_on");
        if ($selector.hasClass("display-none")) {
            $selector.removeClass("display-none");
            $("#" + xValue + "_off").addClass("display-none");
            $("." + xValue + "Contents").removeClass("display-none");
        } else {
            $selector.addClass("display-none");
            $("#" + xValue + "_off").removeClass("display-none");
            $("." + xValue + "Contents").addClass("display-none");
        }
    });

    //「アレルゲンコンタミを含む」チェックボックスの表示制御
    $(document).on("change", "#allergenSelect", asControlAllergenContamination);

    //仕入実績期間のラジオボタンによる表示制御
    $(document).on("change", "[name=shiireAchievementsKbn]:checked", asControlShiireLabel);

    //必須項目絞込のラジオボタンによる表示制御
    $(document).on("change", "[name=requiredItemCondition]:checked", asControlRequiredItemSelect);

    //メーカーポップアップセレクトの実装
    $(document).on("click", "#makerSearch", () => {
        aspit.openSfMakerSearchLayer("makerNameArea", "makerName");
    });

    //JICFSカテゴリの実装
    $(document).on("click", "#jicfsSearch", () => {
        aspit.openSfJicfsSearchLayer("jicfsArea", "jicfsCode", "jicfsName");
    });

    $(document).on("click", "div.sf-maker-name-area div.delete, div.sf-jicfs-area div.delete", (event) => {
        $(event.target).parent().remove();
    });

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", function () {
        /* 明細上部から明細下部へセレクトボックスの値を同期 */
        $("#loadMeisaiUnder_page").val($("#loadMeisai_page").val());
        $("#loadMeisaiUnder_limit").val($("#loadMeisai_limit").val());
        /* 遷移開始 */
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>の変更イベント（明細下部）
    $(document).on("change", "#loadMeisaiUnder_page, #loadMeisaiUnder_limit", function () {
        $("#loadMeisai_page").val($("#loadMeisaiUnder_page").val());
        $("#loadMeisai_limit").val($("#loadMeisaiUnder_limit").val());
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit ,#loadMeisaiUnder_page", function () {
        this.prevValue = this.value;
    });

    //明細部：リンク押下
    $(document).on("click", "#detailTable_loadMeisai span.link-text", function () {
        asOnClick_openWindowFmf020(this);
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", () => {
        isModified_meisaiForm = true;
    });

    /*--------------------
     * ダウンロードレイヤ内イベント割り当て
     */
    //パターンセレクトの表示制御
    $(document).on("change", "[name=downloadPatternCondition]:checked", function () {
        asControlDownloadPattern();
    });

    /*--------------------
    * 履歴レイヤーイベント割り当て
    */
    $(document).on("click", ".show-detail", function () {
        showDetail_layer($(this));
    });

    $(document).on("click", ".download-file", function () {
        asDownloadFile(this);
    });

    //自動ダウンロードキャンセルボタン押下時処理
    $(document).on("click", ".DLCancel-button", function () {
        if (confirm("自動ダウンロードをキャンセルしてもよろしいですか？")) {
            const xMergeData = [
                {"name": "shoriId", "value": $(this).data("number")}
            ];
            const xData = aspit.getFormData(null, xMergeData, null);
            as_deleteDownloadHistory(xData);
        }
    });

    /*--------------------
    * このページを離れる場合にはポップアップウィンドウを閉じる
    */
    $(window).on("unload", function () {
        if (windowFmf020 != null && !windowFmf020.closed) {
            windowFmf020.close();
        }
        if (windowFmf051 != null && !windowFmf051.closed) {
            windowFmf051.close();
        }
        if (windowFmf100 != null && !windowFmf100.closed) {
            windowFmf100.close();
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
        $("#makerNameArea").empty();
        $("#jicfsArea").empty();

        //「アレルゲンコンタミを含む」チェックボックスの表示制御
        asControlAllergenContamination();
    }
    //クッキー値の適用
    asLoadCookie();

    //表示制御
    asToggleSearchBlock(true);
    asChangeShokuzaiCodeMethod();
    asLabelControl();
    asControlShiireLabel();
    asChangeMakerPrivateCodeMethod();
    asChangeCommonShohinCodeMethod();
    asControlRequiredItemSelect();

    //曜日表示リセット
    if (WORK_USER_TYPE !== USER_TYPE_MAKER) {
        dateHandlingBaseDate.setWeekName();
    }
    if (WORK_USER_TYPE === USER_TYPE_HONBU || WORK_USER_TYPE === USER_TYPE_TENPO) {
        dateShiireBaseDateFrom.setWeekName();
        dateShiireBaseDateTo.setWeekName();
    }
    lastUpdateDateFrom.setWeekName();
    lastUpdateDateTo.setWeekName();
    lastConfirmDateFrom.setWeekName();
    lastConfirmDateTo.setWeekName();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#allergen_on,#nutrition_on,#commandOpenWindowFmf020,#commandOpenWindowFmf100,#commandOpenWindowFmf051,#commandLoadDownloadLayer,#commandLoadUploadLayer,#commandLoadHistoryLayer").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    switch (WORK_USER_TYPE) {
        case USER_TYPE_HONBU:
            // 本部ユーザログオン
            $("#shiiresaki, #daibunrui, #gyotai, #chiku, #tenpo, #bumon").empty();
            jQuery.when(dfd_shiiresaki(), dfd_daibunrui(), dfd_gyotai(), dfd_chiku(), dfd_tenpo(), dfd_bumon())
                .fail(function () {
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                }).always(aspit.closeLoadingWait)
                .then(function () {
                    if (AUTO_SEARCH === 1 && !vResetFlg) {
                        asAutoSearchCriteria();
                        $("#kensakuFlg").val("0");
                        asOnClick_kickExeLoadMeisai();
                    }
                }, function () {
                    //セレクトボックス初期化エラー時
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                    aspit.closeLoadingWait();
                });
            break;
        case USER_TYPE_TENPO:
            // 店舗ユーザログオン
            $("#shiiresaki, #daibunrui, #bumon").empty();
            jQuery.when(dfd_shiiresaki(), dfd_daibunrui(), dfd_bumon())
                .fail(function () {
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                }).always(aspit.closeLoadingWait)
                .then(function () {
                    if (AUTO_SEARCH === 1 && !vResetFlg) {
                        asAutoSearchCriteria();
                        $("#kensakuFlg").val("0");
                        asOnClick_kickExeLoadMeisai();
                    }
                }, function () {
                    //セレクトボックス初期化エラー時
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                    aspit.closeLoadingWait();
                });
            break;
        case USER_TYPE_SHIIRE:
            // 仕入先ユーザログオン
            $("#kigyo, #kigyo-requiredItem").empty();
            jQuery.when(dfd_kigyo()).done(asSetKigyoSelectBox).always(aspit.closeLoadingWait)
                .then(function () {
                    if (AUTO_SEARCH === 1 && !vResetFlg) {
                        asAutoSearchCriteria();
                        $("#kensakuFlg").val("0");
                        asOnClick_kickExeLoadMeisai();
                    }
                }, function () {
                    //セレクトボックス初期化エラー時
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                    aspit.closeLoadingWait();
                });
            break;
        case USER_TYPE_MAKER:
            if (AUTO_SEARCH === 1 && !vResetFlg) {
                asAutoSearchCriteria();
                $("#kensakuFlg").val("0");
                asOnClick_kickExeLoadMeisai();
            } else {
                aspit.closeLoadingWait();
            }
            break;
        default:
            aspit.closeLoadingWait();
            break;
    }
}

/**
 * クッキー値保存
 *
 */
function asSaveCookie() {
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("shokuzaiCodeMethod", $("[name=shokuzaiCodeMethod]:checked").val());
    aspit.saveCookie("shokuzaiNameCondition", $("[name=shokuzaiNameCondition]:checked").val());
    aspit.saveCookie("referenceTarget", $("[name=referenceTarget]:checked").val());
    aspit.saveCookie("relationShohinKbn", $("[name=relationShohinKbn]:checked").val());
    aspit.saveCookie("shiireAchievementsKbn", $("[name=shiireAchievementsKbn]:checked").val());
    aspit.saveCookie("makerPrivateCodeMethod", $("[name=makerPrivateCodeMethod]:checked").val());
    aspit.saveCookie("commonShohinCodeMethod", $("[name=commonShohinCodeMethod]:checked").val());
    aspit.saveCookie("shohinNameCondition", $("[name=shohinNameCondition]:checked").val());
    aspit.saveCookie("kikakuCondition", $("[name=kikakuCondition]:checked").val());
    aspit.saveCookie("genzairyoCondition", $("[name=genzairyoCondition]:checked").val());
    aspit.saveCookie("genzairyoGensanchiCondition", $("[name=genzairyoGensanchiCondition]:checked").val());
    aspit.saveCookie("requiredItemCondition", $("[name=requiredItemCondition]:checked").val());
    aspit.saveCookie("publicationStatusCondition", $("[name=publicationStatusCondition]:checked").val());
}

/**
 * クッキー値の適用
 *
 */
function asLoadCookie() {
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    $(searchForm.shokuzaiCodeMethod).val([aspit.loadCookie("shokuzaiCodeMethod", 1)]);
    $(searchForm.shokuzaiNameCondition).val([aspit.loadCookie("shokuzaiNameCondition", 1)]);
    $(searchForm.referenceTarget).val([aspit.loadCookie("referenceTarget", 0)]);
    $(searchForm.relationShohinKbn).val([aspit.loadCookie("relationShohinKbn", 2)]);
    $(searchForm.shiireAchievementsKbn).val([aspit.loadCookie("shiireAchievementsKbn", 1)]);
    $(searchForm.makerPrivateCodeMethod).val([aspit.loadCookie("makerPrivateCodeMethod", 1)]);
    $(searchForm.commonShohinCodeMethod).val([aspit.loadCookie("commonShohinCodeMethod", 1)]);
    $(searchForm.shohinNameCondition).val([aspit.loadCookie("shohinNameCondition", 1)]);
    $(searchForm.kikakuCondition).val([aspit.loadCookie("kikakuCondition", 1)]);
    $(searchForm.genzairyoCondition).val([aspit.loadCookie("genzairyoCondition", 1)]);
    $(searchForm.genzairyoGensanchiCondition).val([aspit.loadCookie("genzairyoGensanchiCondition", 1)]);
    $(searchForm.requiredItemCondition).val([aspit.loadCookie("requiredItemCondition", 0)]);
    $(searchForm.publicationStatusCondition).val([aspit.loadCookie("publicationStatusCondition", 0)]);
}

/**
 * 食材コード・指定方法の変更時処理。
 */
function asChangeShokuzaiCodeMethod() {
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
}

/**
 * メーカープライベートコード・指定方法の変更時処理。
 */
function asChangeMakerPrivateCodeMethod() {
    const $makerPrivateCodeRangeArea = $("#makerPrivateCodeRangeArea");
    const $makerPrivateCodeListArea = $("#makerPrivateCodeListArea");
    switch ($(searchForm.makerPrivateCodeMethod).filter(":checked").val()) {
        case "1":
        case "3":
            //値指定 or 前方一致
            $(searchForm.makerPrivateCodeFrom).prop("disabled", false);
            $(searchForm.makerPrivateCodeTo).prop("disabled", true);
            $(searchForm.makerPrivateCodeList).prop("disabled", true);
            $makerPrivateCodeListArea.hide();
            $makerPrivateCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.makerPrivateCodeFrom).prop("disabled", true);
            $(searchForm.makerPrivateCodeTo).prop("disabled", true);
            $(searchForm.makerPrivateCodeList).prop("disabled", false);
            $makerPrivateCodeRangeArea.hide();
            $makerPrivateCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.makerPrivateCodeFrom).prop("disabled", false);
            $(searchForm.makerPrivateCodeTo).prop("disabled", false);
            $(searchForm.makerPrivateCodeList).prop("disabled", true);
            $makerPrivateCodeListArea.hide();
            $makerPrivateCodeRangeArea.show();
            break;
    }
}

/**
 * 共通商品コード・指定方法の変更時処理。
 */
function asChangeCommonShohinCodeMethod() {
    const $commonShohinCodeRangeArea = $("#commonShohinCodeRangeArea");
    const $commonShohinCodeListArea = $("#commonShohinCodeListArea");
    switch ($(searchForm.commonShohinCodeMethod).filter(":checked").val()) {
        case "1":
        case "3":
            //値指定 or 前方一致
            $(searchForm.commonShohinCodeFrom).prop("disabled", false);
            $(searchForm.commonShohinCodeTo).prop("disabled", true);
            $(searchForm.commonShohinCodeList).prop("disabled", true);
            $commonShohinCodeListArea.hide();
            $commonShohinCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.commonShohinCodeFrom).prop("disabled", true);
            $(searchForm.commonShohinCodeTo).prop("disabled", true);
            $(searchForm.commonShohinCodeList).prop("disabled", false);
            $commonShohinCodeRangeArea.hide();
            $commonShohinCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.commonShohinCodeFrom).prop("disabled", false);
            $(searchForm.commonShohinCodeTo).prop("disabled", false);
            $(searchForm.commonShohinCodeList).prop("disabled", true);
            $commonShohinCodeListArea.hide();
            $commonShohinCodeRangeArea.show();
            break;
    }
}

/**
 * 食材コード・食材名称のラベル表示制御
 */
function asLabelControl() {
    const $shokuzaiCodeLabel = $("#shokuzaiCodeLabel");
    const $shokuzaiNameLabel = $("#shokuzaiNameLabel");
    const kubun = $("input:radio[name=referenceTarget]:checked").val();
    if (kubun === "2") {
        $shokuzaiCodeLabel.text("自社管理食材コード");
        $shokuzaiNameLabel.text("自社管理食材名称");
    } else {
        if (WORK_USER_TYPE === USER_TYPE_SHIIRE) {
            $shokuzaiCodeLabel.text("仕入先食材コード");
            $shokuzaiNameLabel.text("仕入先食材名称");
        } else {
            $shokuzaiCodeLabel.text("企業食材コード");
            $shokuzaiNameLabel.text("企業食材名称");
        }
    }
}

/**
 * 仕入実績期間のラベル表示制御
 */
function asControlShiireLabel() {
    const $year = $("#dateShiireBaseDateTo_Y");
    const $month = $("#dateShiireBaseDateTo_M");
    const $day = $("#dateShiireBaseDateTo_D");
    if ($("[name=shiireAchievementsKbn]:checked").val() === "0") {
        $year.prop("disabled", true);
        $month.prop("disabled", true);
        $day.prop("disabled", true);
    } else {
        $year.prop("disabled", false);
        $month.prop("disabled", false);
        $day.prop("disabled", false);
    }
}

/**
 * 日付指定なしボタン
 */
function asClearDateBaseDate(vPrefix, vName) {
    $("#" + vPrefix + "_Y").val("");
    $("#" + vPrefix + "_M").val("");
    $("#" + vPrefix + "_D").val("");
    const $obj = aspit.getDateObj(vPrefix, vName);
    $obj.setWeekName();
}

/**
 * 「アレルゲンコンタミを含む」チェックボックスの表示制御
 *
 */
function asControlAllergenContamination() {
    const selectVal = $("[name=allergenSelect] option:selected").val();
    const $allergenIncluded = $("[name=allergenIncluded]");
    if (selectVal === "1" || selectVal === "2") {
        $allergenIncluded.prop("disabled", false);
    } else {
        $allergenIncluded.prop("disabled", true);
    }
}

/**
 * 必須項目の企業セレクトボックス制御(企業セレクトボックスの複製)
 *
 */
function asSetKigyoSelectBox() {
    let xOption = "<option value=\"*\">自社</option>";
    $("#kigyo-requiredItem").append(xOption);
    $("#kigyo option").each(function () {
        xOption = "<option value=\"" + $(this).val() + "\">" + $(this).text() + "</option>";
        $("#kigyo-requiredItem").append(xOption);
    });
}

/**
 * 必須項目の企業セレクトボックス活性制御
 *
 */
function asControlRequiredItemSelect() {
    const $select = $("#kigyo-requiredItem");
    const xValue = $("[name=requiredItemCondition]:checked").val();
    if (xValue === "0") {
        // 指定無し
        $select.prop("disabled", true);
    } else {
        $select.prop("disabled", false);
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "商品データ照会"))) {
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
 * 自動検索時の検索条件を設定。
 */
function asAutoSearchCriteria() {
    if (SHOHIN_CONNECTION) {
        // 商品関連有無
        $("#relationshohinkbn-0").prop("checked", true);
    }

    if (LAST_UPDATE_DATE_TO) {
        const dateParts = LAST_UPDATE_DATE_TO.split("/");
        // 最終更新日付To
        $("#lastUpdateDateTo_Y").val(dateParts[0]);
        $("#lastUpdateDateTo_M").val(dateParts[1]);
        $("#lastUpdateDateTo_D").val(dateParts[2]);
        $("[name^=lastUpdateDateTo_]").change();
        // 最終確認日付To
        $("#lastConfirmDateTo_Y").val(dateParts[0]);
        $("#lastConfirmDateTo_M").val(dateParts[1]);
        $("#lastConfirmDateTo_D").val(dateParts[2]);
        $("[name^=lastConfirmDateTo_]").change();
    }

    // 必須項目絞込
    $("#requireditemcondition-" + REQUIRED_ITEM).prop("checked", true);
    // 必須項目絞込の非活性制御
    asControlRequiredItemSelect();

    // 商品登録元
    const $kigyo = $("[name=registeredByKigyo]");
    const $shiiresaki = $("[name=registeredByShiiresaki]");
    const $maker = $("[name=registeredByMaker]");
    switch (WORK_USER_TYPE) {
        case USER_TYPE_HONBU:
        case USER_TYPE_TENPO:
            switch (REGISTERED_BY) {
                case USER_TYPE_HONBU:
                    $shiiresaki.prop("checked", false);
                    $maker.prop("checked", false);
                    break;
                case USER_TYPE_SHIIRE:
                    $kigyo.prop("checked", false);
                    $maker.prop("checked", false);
                    break;
                case USER_TYPE_MAKER:
                    $kigyo.prop("checked", false);
                    $shiiresaki.prop("checked", false);
                    break;
            }
            break;
        case USER_TYPE_SHIIRE:
            switch (REGISTERED_BY) {
                case USER_TYPE_SHIIRE:
                    $maker.prop("checked", false);
                    break;
                case USER_TYPE_MAKER:
                    $shiiresaki.prop("checked", false);
                    break;
            }
            break;
    }
}

//endregion

/**
 * 入力検索条件を検証する。
 *
 * @param {boolean} vFlg true:検索実行時 false:ダウンロード実行時
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai(vFlg) {
    //食材コード：コードチェック(最大13桁)・大小比較チェック
    const shokuzaiCodeMethod = $(searchForm.shokuzaiCodeMethod).filter(":checked").val();
    const $shokuzaiCodeFrom = $(searchForm.shokuzaiCodeFrom);
    const $shokuzaiCodeTo = $(searchForm.shokuzaiCodeTo);
    const $shokuzaiCodeList = $(searchForm.shokuzaiCodeList);

    const referenceTarget = $("[name=referenceTarget]:checked").val();
    let shokuzaiCodeLabel;
    let shokuzaiNameLabel;
    switch (WORK_USER_TYPE) {
        case USER_TYPE_HONBU:
        case USER_TYPE_TENPO:
            shokuzaiCodeLabel = "企業食材コード";
            shokuzaiNameLabel = "企業食材名称";
            break;
        case USER_TYPE_SHIIRE:
            if (referenceTarget === "2") {
                shokuzaiCodeLabel = "自社管理食材コード";
                shokuzaiNameLabel = "自社管理食材名称";
            } else {
                shokuzaiCodeLabel = "仕入先食材コード";
                shokuzaiNameLabel = "仕入先食材名称";
            }
            break;
    }

    if (WORK_USER_TYPE !== USER_TYPE_MAKER) {
        switch (shokuzaiCodeMethod) {
            case "1":
                //値指定
                if (!aspit.validateStringCode($shokuzaiCodeFrom, shokuzaiCodeLabel, 13)) {
                    return false;
                }
                break;
            case "3":
                //前方一致
                if (!aspit.validateStringCode($shokuzaiCodeFrom, shokuzaiCodeLabel, 13)) {
                    return false;
                }
                break;
            case "4":
                //範囲指定
                if (!aspit.validateStringCode($shokuzaiCodeFrom, shokuzaiCodeLabel + "(開始)", 13)) {
                    return false;
                }
                if (!aspit.validateStringCode($shokuzaiCodeTo, shokuzaiCodeLabel + "(終了)", 13)) {
                    return false;
                }
                if (!aspit.validateCompareString($shokuzaiCodeFrom, $shokuzaiCodeTo, shokuzaiCodeLabel)) {
                    return false;
                }
                break;
            case "2":
                //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
                const shokuzaiCodeList = aspit.zenkakuToHankaku($shokuzaiCodeList.val());
                let xArray = shokuzaiCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
                xArray = _.filter(xArray, function (str) {
                    return (str !== "");
                });
                $shokuzaiCodeList.val(xArray.join("\n"));
                //次に配列要素を順番に入力値検証
                for (let xIdx = 0; xIdx < xArray.length; xIdx++) {
                    const xTempValue = xArray[xIdx].trim();
                    if (xTempValue !== "") {
                        if (!aspit.isValidStringCode(xTempValue)) {
                            alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, shokuzaiCodeLabel));
                            aspit.setFocus($shokuzaiCodeList);
                            return false;
                        }
                        if (!aspit.isValidMaxLength(xTempValue, 13)) {
                            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, shokuzaiCodeLabel, "半角13文字"));
                            aspit.setFocus($shokuzaiCodeList);
                            return false;
                        }
                    } else {
                        xArray.splice(xIdx, 1);
                    }
                }
                if (xArray.length > 500) {
                    alert("500件まで指定可能です");
                    aspit.setFocus($shokuzaiCodeList);
                    return false;
                }
                $shokuzaiCodeList.val(xArray.join("\n"));
                break;
        }

        //食材名称：全角文字数チェック(50)
        const $shokuzaiName = $(searchForm.shokuzaiName);
        if (!aspit.validateMaxLength($shokuzaiName, shokuzaiNameLabel, 50)) {
            return false;
        }

    }

    //メーカープライベートコード：コードチェック(最大13桁)・大小比較チェック
    const makerPrivateCodeMethod = $(searchForm.makerPrivateCodeMethod).filter(":checked").val();
    const $makerPrivateCodeFrom = $(searchForm.makerPrivateCodeFrom);
    const $makerPrivateCodeTo = $(searchForm.makerPrivateCodeTo);
    const $makerPrivateCodeList = $(searchForm.makerPrivateCodeList);

    switch (makerPrivateCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateStringCode($makerPrivateCodeFrom, "メーカープライベートコード", 13)) {
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.validateStringCode($makerPrivateCodeFrom, "メーカープライベートコード", 13)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateStringCode($makerPrivateCodeFrom, "メーカープライベートコード(開始)", 13)) {
                return false;
            }
            if (!aspit.validateStringCode($makerPrivateCodeTo, "メーカープライベートコード(終了)", 13)) {
                return false;
            }
            if (!aspit.validateCompareString($makerPrivateCodeFrom, $makerPrivateCodeTo, "メーカープライベートコード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            const makerPrivateCodeList = aspit.zenkakuToHankaku($makerPrivateCodeList.val());
            let xArray_2 = makerPrivateCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray_2 = _.filter(xArray_2, function (str) {
                return (str !== "");
            });
            $makerPrivateCodeList.val(xArray_2.join("\n"));
            //次に配列要素を順番に入力値検証
            for (let xIdx = 0; xIdx < xArray_2.length; xIdx++) {
                const xTempValue = xArray_2[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidStringCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "メーカープライベートコード"));
                        aspit.setFocus($makerPrivateCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 13)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "メーカープライベートコード", "半角13文字"));
                        aspit.setFocus($makerPrivateCodeList);
                        return false;
                    }
                } else {
                    xArray_2.splice(xIdx, 1);
                }
            }
            if (xArray_2.length > 500) {
                alert("500件まで指定可能です");
                aspit.setFocus($makerPrivateCodeList);
                return false;
            }
            $makerPrivateCodeList.val(xArray_2.join("\n"));
            break;
    }

    //共通商品コード：コードチェック(最大13桁)・大小比較チェック
    const commonShohinCodeMethod = $(searchForm.commonShohinCodeMethod).filter(":checked").val();
    const $commonShohinCodeFrom = $(searchForm.commonShohinCodeFrom);
    const $commonShohinCodeTo = $(searchForm.commonShohinCodeTo);
    const $commonShohinCodeList = $(searchForm.commonShohinCodeList);

    switch (commonShohinCodeMethod) {
        case "1":
            //値指定
            if (!aspit.isValidNumericCode($commonShohinCodeFrom.val())) {
                alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "共通商品コード"));
                return false;
            }
            if (!aspit.isValidMaxLength($commonShohinCodeFrom.val(), 13)) {
                alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "共通商品コード", "半角" + "13文字"));
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.isValidNumericCode($commonShohinCodeFrom.val())) {
                alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "共通商品コード"));
                return false;
            }
            if (!aspit.isValidMaxLength($commonShohinCodeFrom.val(), 13)) {
                alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "共通商品コード", "半角" + "13文字"));
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.isValidNumericCode($commonShohinCodeFrom.val())) {
                alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "共通商品コード(開始)"));
                return false;
            }
            if (!aspit.isValidNumericCode($commonShohinCodeTo.val())) {
                alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "共通商品コード(終了)"));
                return false;
            }
            if (!aspit.validateCompareString($commonShohinCodeFrom, $commonShohinCodeTo, "共通商品コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            const commonShohinCodeList = aspit.zenkakuToHankaku($commonShohinCodeList.val());
            let xArray_3 = commonShohinCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray_3 = _.filter(xArray_3, function (str) {
                return (str !== "");
            });
            $commonShohinCodeList.val(xArray_3.join("\n"));
            //次に配列要素を順番に入力値検証
            for (let xIdx = 0; xIdx < xArray_3.length; xIdx++) {
                const xTempValue = xArray_3[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidStringCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "共通商品コード"));
                        aspit.setFocus($commonShohinCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 13)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "共通商品コード", "半角13文字"));
                        aspit.setFocus($commonShohinCodeList);
                        return false;
                    }
                } else {
                    xArray_3.splice(xIdx, 1);
                }
            }
            if (xArray_3.length > 500) {
                alert("500件まで指定可能です");
                aspit.setFocus($commonShohinCodeList);
                return false;
            }
            $commonShohinCodeList.val(xArray_3.join("\n"));
            break;
    }

    //全角文字数チェック
    const maxLengthArray = [
        ["#shohinName", "商品名称", 100],
        ["#kikaku", "規格", 100],
        ["#gensankokuInput", "原産国", 500],
        ["#genzairyo", "原材料", 500],
        ["#genzairyoGensanchi", "原材料原産地", 500],
        ["#shohinName", "商品名称", 100],
    ];
    for (let i in maxLengthArray) {
        if (!aspit.validateMaxLength($(maxLengthArray[i][0]), maxLengthArray[i][1], maxLengthArray[i][2])) {
            return false;
        }
    }

    // 日付妥当性チェック
    let dateArray = [
        ["lastUpdateDateFrom", "最終更新日付（開始日）", true],
        ["lastUpdateDateTo", "最終更新日付（終了日）", true],
        ["lastConfirmDateFrom", "最終確認日付（開始日）", true],
        ["lastConfirmDateTo", "最終確認日付（終了日）", true]
    ];

    if (WORK_USER_TYPE === USER_TYPE_HONBU || WORK_USER_TYPE === USER_TYPE_TENPO) {
        dateArray.push(["dateShiireBaseDateFrom", "仕入実績期間（開始日）", false]);
        dateArray.push(["dateShiireBaseDateTo", "仕入実績期間（終了日）", false]);
    }

    if (WORK_USER_TYPE !== USER_TYPE_MAKER) {
        dateArray.push(["dateHandlingBaseDate", "取扱食材基準日", false]);
    }


    for (let i in dateArray) {
        if (!aspit.validateDateByPrefix(dateArray[i][0], dateArray[i][1], false, dateArray[i][2])) {
            return false;
        }
    }

    if (WORK_USER_TYPE === USER_TYPE_HONBU || WORK_USER_TYPE === USER_TYPE_TENPO) {
        // 仕入実績期間：大小比較チェック
        if (!aspit.validateCompareDateByPrefix("dateShiireBaseDateFrom", "dateShiireBaseDateTo", "仕入実績期間")) {
            return false;
        }
        // 仕入実績期間：終了日指定かつ開始日未指定チェック
        const $shiireBaseDateFrom = $("#dateShiireBaseDateFrom_Y");
        const $shiireBaseDateTo = $("#dateShiireBaseDateTo_Y");
        if ($shiireBaseDateFrom.val() === "" && $shiireBaseDateTo.val() !== "") {
            alert("仕入実績期間（終了日）で絞込みをする場合、仕入実績期間（開始日）の入力が必須となっています。");
            aspit.setFocus($shiireBaseDateFrom);
            return false;
        }

        const dayFrom = $("#dateShiireBaseDateFrom_D").val();
        const gyotaiVal = $("#gyotai option:selected").val();
        const chikuVal = $("#chiku option:selected").val();
        const tenpoVal = $("#tenpo option:selected").val();
        const bumonVal = $("#bumon option:selected").val();

        // 仕入実績期間無しで業態名・地区名・店舗名・部門名を選択することはできない
        if (WORK_USER_TYPE === USER_TYPE_HONBU) {
            if (dayFrom === "" && !(gyotaiVal === "0" && chikuVal === "0" && tenpoVal === "0" && bumonVal === "0")) {
                alert("仕入実績で絞込みをする場合、期間の入力が必須です。");
                aspit.setFocus($shiireBaseDateFrom);
                return false;
            }
        } else {
            if (dayFrom === "" && bumonVal !== "0") {
                alert("仕入実績で絞込みをする場合、期間の入力が必須です。");
                aspit.setFocus($shiireBaseDateFrom);
                return false;
            }
        }
    }

    // 最終更新日付：大小比較チェック
    if (!aspit.validateCompareDateByPrefix("lastUpdateDateFrom", "lastUpdateDateTo", "最終更新日付")) {
        return false;
    }

    // 最終確認日付：大小比較チェック
    if (!aspit.validateCompareDateByPrefix("lastConfirmDateFrom", "lastConfirmDateTo", "最終確認日付")) {
        return false;
    }

    // 検索実行不可パターンの確認
    if (WORK_USER_TYPE === USER_TYPE_SHIIRE && vFlg) {
        if (referenceTarget === "1") {
            alert("参照対象に「企業食材マスタ登録分」を選択できるのはダウンロードの場合のみとなっています。");
            return false;
        }
    }

    //チェックOK

    return true;
}

/**
 * 検索条件ワークに登録の際に使用するデータを操作する。
 */
function asPrepareRegistration() {

    //アレルゲン情報のチェックボックスの確認
    const allergenChecked = $(".allergenCheckBox:checked").not(":disabled").length;
    if ($("#allergenSelect :selected").val() !== "9" && 0 < allergenChecked) {
        $("#hidAllergenChecked").val("1");
    } else {
        $("#hidAllergenChecked").val("0");
    }

    //栄養成分のチェックボックスの確認
    const nutritionChecked = $(".nutritionCheckBox:checked").not(":disabled").length;
    if ($("#nutritionSelect :selected").val() !== "9" && 0 < nutritionChecked) {
        $("#hidNutritionChecked").val("1");
    } else {
        $("#hidNutritionChecked").val("0");
    }
}

/**
 * ダウンロードパターンのセレクトボックスを操作する。
 */
function asControlDownloadPattern() {
    const value = $("[name=downloadPatternCondition]:checked").val();
    const $basic = $("#basicPatternSetting");
    const $jishaRegistered = $("#jishaPatternSetting");
    const $common = $("#commonPatternSetting");
    const $uploadFormat = $("#uploadFormatPatternSetting");
    switch (value) {
        case "1":
            $basic.removeClass("display-none");
            $jishaRegistered.addClass("display-none");
            $common.addClass("display-none");
            $uploadFormat.addClass("display-none");
            break;
        case "2":
            $basic.addClass("display-none");
            $jishaRegistered.removeClass("display-none");
            $common.addClass("display-none");
            $uploadFormat.addClass("display-none");
            break;
        case "3":
            $basic.addClass("display-none");
            $jishaRegistered.addClass("display-none");
            $common.removeClass("display-none");
            $uploadFormat.addClass("display-none");
            break;
        case "4":
            $basic.addClass("display-none");
            $jishaRegistered.addClass("display-none");
            $common.addClass("display-none");
            $uploadFormat.removeClass("display-none");
            break;
    }
}

//region 履歴レイヤ共通の関数
/**
 * 詳細の表示/非表示
 *
 * @param {object} $Obj 押下されたオブジェクト
 *
 */
function showDetail_layer($Obj) {
    const $targetRow = $Obj.parents("tr").next();
    if ($targetRow.hasClass("display-none")) {
        $targetRow.removeClass("display-none");
    } else {
        $targetRow.addClass("display-none");
    }
}

/**
 * ファイルダウンロード処理
 *
 * @param vObj クリックされた対象のspanオブジェクト
 */
function asDownloadFile(vObj) {
    const $targetTd = $(vObj).parent();
    downloadFileForm.sourceType.value = $targetTd.find(".sourceType").val();
    downloadFileForm.shoriId.value = $targetTd.find(".shoriId").val();
    downloadFileForm.submit();
}

//endregion


/**
 * loadMeisai用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadMeisai(vObj, vPaginatorName) {
    const $kensakuFlg = $("#kensakuFlg").val("1");

    const xMergeData = [
        {"name": "createDateTime", "value": $("[name=createDateTime]").val()},
        {"name": "limit", "value": $("#loadMeisai_limit option:selected").val()},
        {"name": "page", "value": $("#loadMeisai_page option:selected").val()},
        {"name": "kensakuFlg", "value": $kensakuFlg.val()},
    ];

    //検索実行
    as_loadMeisai(aspit.getFormData(meisaiForm, xMergeData, vPaginatorName));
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
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }

    const $div = $("#divSearchFrame>*").clone();
    const $div2 = $("#divSearchFrame2");

    $div2.append($div);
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

//region kickExeLoadMeisai用の関数（商品情報抽出バッチ開始処理）

/**
 * 検索実行ボタン押下時処理。
 */
function asOnClick_kickExeLoadMeisai() {
    //入力検索条件を検証する
    if (!afValidate_loadMeisai(true)) {
        return;
    }

    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //クッキー値保存
    asSaveCookie();
    //検索条件ワーク登録用の処理
    asPrepareRegistration();

    //商品情報ワーク登録用Exe起動処理要求
    as_kickExeLoadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 商品情報ワーク登録用Exe起動処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_kickExeLoadMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_kickExeLoadMeisai"
        , url: URL_KICK_EXE_LOAD_MEISAI
        , data: vData
        , success: json => { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                // 待ち合わせ（初回は5秒）
                setTimeout(() => {
                    as_waitLoadMeisai(json);
                }, 5000);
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

//region waitLoadMeisai用の関数（loadMeisai待ち合わせ処理）

/**
 * waitLoadMeisaiの処理。
 *
 *
 * @param {Object} jsonOfWaiting
 * @typedef {Object} jsonOfWaiting
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} shoriId
 * @property {string} batchId
 */
function as_waitLoadMeisai(jsonOfWaiting) {
    //待ち合わせ
    const xMergeData = [
        {"name": "shoriId", "value": jsonOfWaiting.shoriId},
        {"name": "batchId", "value": jsonOfWaiting.batchId},
        {"name": "createDateTime", "value": jsonOfWaiting.createDateTime},
    ];
    const xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitLoadMeisai"
        , url: URL_WAIT_LOAD_MEISAI
        , data: xData
        , success: json => { // 正常系処理
            if (json.status - 0 < 100) {
                //処理ｽﾃｰﾀｽ < 100 の場合は処理中
                setTimeout(() => {
                    as_waitLoadMeisai(jsonOfWaiting);
                }, 1000);
            } else {
                const $resultContainer = $("#resultContainer");
                switch (json.status - 0) {
                    case SEARCH_SUCCESS:
                        const xMergeData = [
                            {"name": "createDateTime", "value": jsonOfWaiting.createDateTime},
                            {"name": "kensakuFlg", "value": $("#kensakuFlg").val()},
                            {"name": "pageLimit", "value": $("#pageLimit option:selected").val()},
                        ];
                        //検索実行
                        as_loadMeisai(aspit.getFormData(searchForm, xMergeData, null));
                        break;
                    case SEARCH_TIME_OUT:
                        asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
                        $resultContainer.empty();
                        aspit.closeLoadingWait();
                        break;
                    case SEARCH_NONE_DATA:
                        asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
                        $resultContainer.empty();
                        aspit.closeLoadingWait();
                        break;
                    case SEARCH_OVER_DATA:
                        asShowMainMessage("データ制限数を超えたため、検索条件を見直して再度検索を実行してください。");
                        $resultContainer.empty();
                        aspit.closeLoadingWait();
                        break;
                    case SEARCH_ERROR_END:
                        $resultContainer.empty();
                        asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
                        aspit.closeLoadingWait();
                        break;
                    default:
                        asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                        $resultContainer.empty();
                        aspit.closeLoadingWait();
                        break;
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

//endregion

//region updateRecords用の関数（更新処理）

/**
 * updateRecordsボタン押下時処理。
 */
function asOnClick_updateRecords() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateRecords()) {
        return;
    }
    if (!confirm("選択された商品情報の最新確認日付を更新します。よろしいですか？")) {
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

    let checkedFlg = false;
    $(".confirmCheckBox").each(function (i, element) {
        if ($(element).prop("checked") === true) {
            checkedFlg = true;
        }
    });

    if (!(checkedFlg || $("#hidCheckedRecordFlg").val() === "1")) {
        alert("対象が選択されていません。\n検索結果より、確認対象の商品を選択してください。");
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

//region kickExeDownload用の関数（ダウンロード開始処理）

/**
 * kickExeDownloadボタン押下時処理。
 */
function asOnClick_kickExeDownload() {

    //検索条件ワーク登録用の処理
    asPrepareRegistration();

    //検索条件（企業名）
    let kigyoName = "";
    switch (WORK_USER_TYPE) {
        case USER_TYPE_HONBU:
        case USER_TYPE_TENPO:
            kigyoName = $("#shiiresaki option:selected").text();
            break;
        case USER_TYPE_SHIIRE:
            kigyoName = $("#kigyo option:selected").text();
            break;
        default: //メーカー
            break;
    }

    //検索条件（大分類名）
    let daibunruiName = "";
    if (WORK_USER_TYPE === USER_TYPE_HONBU || WORK_USER_TYPE === USER_TYPE_TENPO) {
        daibunruiName = $("#daibunrui option:selected").text();
    }

    //検索条件（原産国）
    const gensankoku = $("[name=gensankokuSelect] option:selected").text();

    //検索条件（主原料の遺伝子組換）
    const geneticRecombination = $("[name=geneticRecombination] option:selected").text();

    //検索条件（最初にチェックが入っているアレルゲン名）
    let allergenName;
    const allergenVal = $(".allergenCheckBox:checked").val();
    if (allergenVal !== null) {
        allergenName = allergenVal;
    }

    //検索条件（最初にチェックが入っている栄養成分名）
    const $nutrition = $(".nutritionCheckBox:checked");
    let nutritionName = "";
    if ($nutrition.length) {
        nutritionName = $nutrition.eq(0).next().text();
    }

    // 企業ログイン時の必須項目絞込のチェックボックス名取得
    const requiredKigyoLabel = (WORK_USER_TYPE === USER_TYPE_SHIIRE || WORK_USER_TYPE === USER_TYPE_MAKER) ?
        $("#kigyo-requiredItem option:selected").text() : "";

    let patternId = "";
    let patternName = "";
    const $basic = $("#basicPatternSetting option:selected");
    const $jisha = $("#jishaPatternSetting option:selected");
    const $common = $("#commonPatternSetting option:selected");
    const $upload = $("#uploadFormatPatternSetting option:selected");

    const downloadPatternCondition = $("[name=downloadPatternCondition]:checked").val();
    switch (downloadPatternCondition) {
        case "1":
            patternId = $basic.val();
            patternName = $basic.text();
            break;
        case "2":
            patternId = $jisha.val();
            patternName = $jisha.text();
            break;
        case "3":
            patternId = $common.val();
            patternName = $common.text();
            break;
        case "4":
            patternId = $upload.val();
            patternName = $upload.text();
            break;
    }

    const gyotai = $("#gyotai option:selected:eq(0)").text();
    const chiku = $("#chiku option:selected:eq(0)").text();
    const tenpo = $("#tenpo option:selected:eq(0)").text();
    const bumon = $("#bumon option:selected:eq(0)").text();

    const xMergeData = [
        {"name": "kigyoName", "value": kigyoName},
        {"name": "daibunruiName", "value": daibunruiName},
        {"name": "patternId", "value": patternId},
        {"name": "patternName", "value": patternName},
        {"name": "downloadPatternCondition", "value": downloadPatternCondition},
        {"name": "gyotaiName", "value": gyotai},
        {"name": "chikuName", "value": chiku},
        {"name": "tenpoName", "value": tenpo},
        {"name": "bumonName", "value": bumon},
        {"name": "gensankokuName", "value": gensankoku},
        {"name": "geneticRecombinationName", "value": geneticRecombination},
        {"name": "allergenFirstName", "value": allergenName},
        {"name": "nutritionFirstName", "value": nutritionName},
        {"name": "requiredKigyoLabel", "value": requiredKigyoLabel},
    ];

    //ダウンロード用Exe起動処理要求
    as_kickExeDownload(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * ダウンロード用の条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_kickExeDownload() {
    if (!afValidate_loadMeisai(false)) {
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
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    //履歴レイヤを表示
                    as_loadHistoryLayer(aspit.getFormData(null, null, null), "download", true);
                    // 待ち合わせ（初回は10秒）
                    setTimeout(() => {
                        as_waitDownload(json);
                    }, 10000);
                    break;
                case CODE_INSERT_SUCCESSFUL:
                    //メッセージ表示用にレイヤ表示(自動DLメッセージ)
                    const xMergeData = [
                        {"name": "displayMassageFlg", "value": "1"},
                        {"name": "outputDateTime", "value": json.outputDateTime},
                    ];
                    as_loadDownloadLayer(aspit.getFormData(null, xMergeData, null));
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
                    aspit.closeLayer(1);
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    break;
                default: //CODE_DB_ERROR
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                    aspit.closeLayer(1);
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    break;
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
    const selectValue = $iFrameContents.find("#approveRouteSelect").val();
    const fileInfo = $uploadFile[0].files[0];

    if (selectValue === "") {
        alert("承認ルートを選択してください。");
        return false;
    }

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
    if (dotSplit[dotSplit.length - 1].toLowerCase() !== "zip") {
        alert("ファイル名が***.zipではありません");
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

//region loadHistoryLayer用の関数（UL／DL履歴レイヤ）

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
 * @param {object} vData            送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {string} open             初期表示タブ
 * @param {bool}   isProcessing     処理中フラグ
 * @param {bool}   isCanceling      自動ダウンロードキャンセルボタン押下後フラグ
 */
function as_loadHistoryLayer(vData, open, isProcessing, isCanceling = false) {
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
            initialize_loadHistoryLayer(resultCode, open, isProcessing, isCanceling);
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
 * @param {numeric} resultCode      結果コード
 * @param {string}  open            初期表示タブ
 * @param {bool}    isProcessing    処理中フラグ
 * @param {bool}    isCanceling     自動ダウンロードキャンセルボタン押下後フラグ
 */
function initialize_loadHistoryLayer(resultCode, open, isProcessing, isCanceling) {
    const xLayerLevel = 1;
    switch (resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
            const xExistsProcessing = $("#existsProcessing_loadHistoryLayer").val();

            //レイヤを初期化して表示
            const $progressMessage = $("#progressMessage_loadHistoryLayer");
            if (isProcessing) {
                $progressMessage.html(aspit.lfToBr("この画面を閉じても処理は継続されます。\n" +
                    "条件によっては処理に時間がかかりますので、「閉じる」を押してしばらくしてから「ダウンロード/アップロード履歴」画面から状況をご確認ください。"));
                $progressMessage.removeClass("display-none");
            } else {
                $progressMessage.empty().addClass("display-none");
            }
            if (isCanceling) {
                $progressMessage.html(aspit.lfToBr("自動ダウンロードをキャンセルしました。"));
                $progressMessage.removeClass("display-none");
                $progressMessage.addClass("notice-message");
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
    }
}

//endregion

/**
 * loadDownloadLayerボタン押下時処理。
 */
function asOnClick_loadDownloadLayer() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_kickExeDownload()) {
        return;
    }

    //レイヤ表示
    as_loadDownloadLayer(aspit.getFormData(null, null, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadDownloadLayer(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadDownloadLayer"
        , url: URL_LOAD_DOWNLOAD_LAYER
        , data: vData
        , success: () => {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            asControlDownloadPattern();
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
 * 自動ダウンロードキャンセル処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @property {Object} rowCount
 */
function as_deleteDownloadHistory(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteDownloadHistory"
        , url: URL_DELETE_DOWNLOAD_HISTORY
        , data: vData
        , success: json => {
            //履歴レイヤを表示
            as_loadHistoryLayer(aspit.getFormData(null, null, null), "download", false, true);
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

//region openWindowFmf020用の関数（fmf020のポップアップ）

/**
 * 新規登録ボタン or 商品リンク押下時処理。
 *
 * @param obj 新規登録ボタン押下時はNULL、リンク押下時は押下リンクオブジェクト
 */
function asOnClick_openWindowFmf020(obj) {
    if (windowFmf100 != null && !windowFmf100.closed) {
        windowFmf100.close();
    }
    if (windowFmf020 != null && !windowFmf020.closed) {
        windowFmf020.close();
    }
    if (windowFmf051 != null && !windowFmf051.closed) {
        windowFmf051.close();
    }
    windowFmf020 = aspit.openWindow(URL_BLANK, "windowFmf020", 1250, 550);
    openWindowFmf020Form.reset();
    if (obj) {
        //商品リンク遷移
        const xKey = $(obj).attr("data-key");
        const $div = $("#link-parameter-" + xKey);
        const xKigyoFlg = $div.find(".kigyoFlg").val();
        asChangeDisabledParameters(false);
        if (xKigyoFlg === "1") {
            // [M_FDB商品情報_商品基本他_企業]の商品情報への遷移
            $(openWindowFmf020Form.gyoshaCode).prop("disabled", true);
            openWindowFmf020Form.kigyoCode.value = $div.find(".kigyoCode").val();
        } else {
            // [M_FDB商品情報_商品基本他]の商品情報への遷移
            $(openWindowFmf020Form.kigyoCode).prop("disabled", true);
            openWindowFmf020Form.gyoshaCode.value = $div.find(".gyoshaCode").val();
        }
        openWindowFmf020Form.mode.value = $div.find(".mode").val();
        openWindowFmf020Form.shiiresakiCode.value = $div.find(".shiiresakiCode").val();
        openWindowFmf020Form.makerCode.value = $div.find(".makerCode").val();
        openWindowFmf020Form.makerPrivateCode.value = $div.find(".makerPrivateCode").val();
        openWindowFmf020Form.commonShohinCode.value = $div.find(".commonShohinCode").val();
        openWindowFmf020Form.hideQualityFlg.value = $div.find(".hideQualityFlg").val();
        openWindowFmf020Form.hidePriceFlg.value = $div.find(".hidePriceFlg").val();
    } else {
        asChangeDisabledParameters(true);
        //新規登録コマンド
        openWindowFmf020Form.mode.value = "1"; // 通常モード(=1)で固定
    }
    openWindowFmf020Form.submit();
}

/**
 * openWindowFmf020内のパラメータ制御処理。
 */
function asChangeDisabledParameters(vFlg) {
    $(openWindowFmf020Form.kigyoCode).prop("disabled", vFlg);
    $(openWindowFmf020Form.gyoshaCode).prop("disabled", vFlg);
    $(openWindowFmf020Form.shiiresakiCode).prop("disabled", vFlg);
    $(openWindowFmf020Form.makerCode).prop("disabled", vFlg);
    $(openWindowFmf020Form.makerPrivateCode).prop("disabled", vFlg);
    $(openWindowFmf020Form.commonShohinCode).prop("disabled", vFlg);
    $(openWindowFmf020Form.hideQualityFlg).prop("disabled", vFlg);
    $(openWindowFmf020Form.hidePriceFlg).prop("disabled", vFlg);
    //リセット処理
    openWindowFmf020Form.kigyoCode.value = "";
    openWindowFmf020Form.gyoshaCode.value = "";
    openWindowFmf020Form.shiiresakiCode.value = "";
    openWindowFmf020Form.mode.value = "";
    openWindowFmf020Form.makerCode.value = "";
    openWindowFmf020Form.makerPrivateCode.value = "";
    openWindowFmf020Form.commonShohinCode.value = "";
    openWindowFmf020Form.hideQualityFlg.value = "";
    openWindowFmf020Form.hidePriceFlg.value = "";
}

//endregion

//region openWindowFmf100用の関数（fmf100のポップアップ）

/**
 * openWindowFmf100ボタン押下時処理。
 */
function asOnClick_openWindowFmf100() {
    if (windowFmf100 != null && !windowFmf100.closed) {
        windowFmf100.close();
    }
    if (windowFmf020 != null && !windowFmf020.closed) {
        windowFmf020.close();
    }
    if (windowFmf051 != null && !windowFmf051.closed) {
        windowFmf051.close();
    }
    //店舗ユーザログオン時用のウィンドウ横幅調整
    const width = WORK_USER_TYPE !== USER_TYPE_TENPO ? 1250 : 600;
    windowFmf100 = aspit.openWindow("", "windowFmf100", width, 550);
    openWindowFmf100Form.submit();
}

//endregion

//region openWindowFmf051用の関数（fmf051のポップアップ）

/**
 * openWindowFmf051ボタン押下時処理。
 */
function asOnClick_openWindowFmf051() {
    if (windowFmf100 != null && !windowFmf100.closed) {
        windowFmf100.close();
    }
    if (windowFmf020 != null && !windowFmf020.closed) {
        windowFmf020.close();
    }
    if (windowFmf051 != null && !windowFmf051.closed) {
        windowFmf051.close();
    }
    windowFmf051 = aspit.openWindow("", "windowFmf051", 1250, 550);
    openWindowFmf051Form.submit();
}

//endregion
