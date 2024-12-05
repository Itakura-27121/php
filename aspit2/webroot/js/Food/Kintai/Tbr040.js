/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_LAYER_OUTPUT_LOG: false */
/*global URL_LOAD_LAYER_PDF_PATTERN: false */
/*global URL_INSERT_MEISAI: false */
/*global URL_INSERT_OUTPUT_LOG: false */
/*global URL_INSERT_OUTPUT_DATA: false */
/*global URL_INSERT_KINTAI_RESULT_LIST: false */
/*global URL_UPDATE_PDF_PATTERN: false */
/*global URL_UPDATE_CHECK_OUTPUT_LOG: false */
/*global URL_WAIT_KINTAI_COMMON_BATCH: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global pageMoveToTBR020Form: false */

/*global INITIALIZE_SEARCH_FLAG: false */
/*global IS_RETURN_TO_THIS: false */
/*global INIT_VALUE_DATE_METHOD: false */
/*global INIT_VALUE_TARGET_GETSUDO: false */
/*global INIT_VALUE_TARGET_DATE_FROM: false */
/*global INIT_VALUE_TARGET_DAY_LIST: false */
/*global INIT_VALUE_KIGYO_CODE: false */
/*global INIT_VALUE_TENPO_PKEY: false */

/*global INIT_VALUE_KANRI_CONDITIONS: false */
/*global INIT_VALUE_KANRI_KUBUN1: false */
/*global INIT_VALUE_KANRI_KUBUN2: false */
/*global INIT_VALUE_KANRI_KUBUN3: false */
/*global INIT_VALUE_SHAIN_KUBUN: false */
/*global INIT_VALUE_PERSONAL_COST_WARNING: false */
/*global INIT_VALUE_PERSONAL_COST_KINGAKU_FROM: false */
/*global INIT_VALUE_PERSONAL_COST_KINGAKU_TO: false */
/*global INIT_VALUE_DISPLAY_TARGET_DATA: false */
/*global INIT_VALUE_OUEN: false */
/*global INIT_VALUE_TRAFFIC_COST: false */
/*global INIT_VALUE_COUNT_KINGAKU: false */
/*global INIT_VALUE_SORT_LIST: false */
/*global INIT_VALUE_PDF_FORMAT_LIST: false */
/*global INIT_VALUE_ITEM_LIST1: false */
/*global INIT_VALUE_ITEM_LIST2: false */
/*global INIT_VALUE_ITEM_LIST3: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} dateMethod
 * @property {Object} fcMode
 * @property {Object} workUserType
 * @property {Object} commandType
 * @property {Object} shoriId
 * @property {Object} batchId
 * @property {Object} outputLogClose
 * @property {Object} outputLogFirst
 * @property {Object} newPageKey
 * @property {Object} createDateTime
 * @property {Object} hidShoriId
 * @property {Object} pdfFormatList
 */

/**
 * 明細フォームの要素定義
 *
 * @typedef {Object} meisaiForm
 * @property {Object} buttonType
 * @property {Object} createDateTime
 * @property {Object} aspitID
 * @property {Object} hidShoriId
 * @property {Object} newPageUnit
 */

/**
 * ダウンロードファイルフォームの要素定義
 *
 * @typedef {Object} downloadFileForm
 * @property {Object} fileName
 * @property {Object} isFileServer
 */

/**
 * 帳票出力ﾊﾟﾀｰﾝレイヤフォームの要素定義
 *
 * @typedef {Object} layerForm_loadLayerPdfPattern
 * @property {Object} shoriMode
 */

/**
 * 出力履歴レイヤフォームの要素定義
 *
 * @typedef {Object} layerForm_loadLayerOutputLog
 */

/**
 * 「勤怠集計表(従業員)」画面用JavaScriptファイル
 *
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 * @version Rev 20.1.30  No.19_017 警告機能追加(s-939、s-1006)  警告者一覧への遷移と戻り処理追加 by 力久
 * @version Rev 20.8.27  No.152 PHPバージョンアップ（s-1065） バッチ起動エラー時のリトライ処理修正 by 鈴木
 * @version Rev 22.7.5   V2A9-285 勤怠集計表（従業員）における所属店舗表示の仕様変更 by 松尾
 * @version Rev 22.8.1   V2A9-412 勤怠一覧表の帳票設定・勤怠集計表検索画面での表示設定修正 by 大隈 & 吉村
 * @version Rev 23.2.28  V2A9-419 iOS16・Android12対応（s-1161） by メーダーヴィ
 * @version Rev 23.8.21  【保守対応】V2A9-877 勤怠集計表検索後のダウンロードについて（help-10016） by 松尾
 * @version Rev 24.12.4  V2A9-454 勤怠申請時の通知・表示機能追加（s-1205） by 堺
 */

//DateObj
var dateTargetDateFrom;
//編集フラグ
var isModified_meisaiForm;
var isModified_layerForm_loadLayerPdfPattern;
//セレクトボックス用のDeferredインタフェース
var dfd_kigyo;
var dfd_tenpo;
var dfd_busho;
var dfd_kanriKubun;
var dfd_kanriKubun1;
var dfd_kanriKubun2;
var dfd_kanriKubun3;

var defaultKigyoCode = "0"; //企業CD選択値格納用(初期値とリセット時で中身変更)
var defaultTenpoCode = "0"; //店舗CD選択値格納用(初期値とリセット時で中身変更)
var defaultBushoCode = "0"; //部署CD選択値格納用(初期値とリセット時で中身変更)
var defaultKanriCode = ["0", "0", "0", "0"]; //管理区分選択値格納用(初期値とリセット時で中身変更)
var useInitValue = true; //True：選択値として遷移時の値を使用 False：選択値として"0"を使用

//region 共通定義の上書き関数

/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 * @version Rev 24.12.4  V2A9-454 勤怠申請時の通知・表示機能追加（s-1205） by 堺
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
            case "commandPreview":
                //プレビュー（コマンドリスト）
                asOnClickOutputLog("preview");
                break;
            case "commandDownload":
                //ダウンロード（コマンドリスト）
                asOnClickOutputLog("download");
                break;
            case "commandOutputLog":
                //出力履歴（コマンドリスト）
                asOnClickOutputLog("outputLog");
                break;
            case "commandConfigurePdf":
                //帳票設定（コマンドリスト）
                aspit.openConfigurePdfLayer();
                break;
            case "commandToggleCriteria":
                //条件表示（コマンドリスト）
                asToggleSearchBlock(true);
                break;
            case "commandBack":
                //戻る（コマンドリスト）
                //勤怠集計表以外から遷移時の戻る押下時
                backToPrePageForm.submit();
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
            case "img_targetDateFrom_calender":
                //対象期間From（抽出条件コンテンツ・カレンダー） '%>
                dateTargetDateFrom.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_loadMeisai();
                break;
            case "pagePrev":
                //前のデータ（明細部）
                asOnClickPagePrev();
                break;
            case "pageNext":
                //次のデータ（明細部）
                asOnClickPageNext();
                break;
            case "actionUpdate_loadLayerPdfPattern":
                //更新（帳票出力ﾊﾟﾀｰﾝレイヤ）
                $(layerForm_loadLayerPdfPattern.shoriMode).val("update");
                asOnClickInsertData();
                break;
            case "actionDelete_loadLayerPdfPattern":
                //削除（帳票出力ﾊﾟﾀｰﾝレイヤ）
                $(layerForm_loadLayerPdfPattern.shoriMode).val("delete");
                asOnClickInsertData();
                break;
            default:
                if ($(this).hasClass("command-csv")) {
                    //CSVＤＬ
                    asDownloadFile($(this).find(".fileName-csv").val());
                } else if ($(this).hasClass("command-pdf")) {
                    if ($("#isEdge").val() === "true") {
                        //PDFＤＬ
                        asDownloadFile($(this).find(".fileName-pdf").val());
                    } else {
                        //PDF表示
                        asPreviewPdf($(this).find(".fileName-pdf").val(), "勤怠集計表(従業員)");
                    }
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
    dateTargetDateFrom = aspit.getDateObj("targetDateFrom", "対象期間From");
    dateTargetDateFrom.minYear = MIN_YEAR;
    dateTargetDateFrom.maxYear = MAX_YEAR;
    dateTargetDateFrom.layerLevel = 1;

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    var $kigyo = $("#kigyo");
    var $tenpo = $("#tenpo");
    //企業セレクト用
    if ($kigyo.length) {
        var kigyoCriteriaFactory = function () {
            if (useInitValue) {
                defaultKigyoCode = INIT_VALUE_KIGYO_CODE;
            } else {
                defaultKigyoCode = "0";
            }
            return {
                "defaultValue": defaultKigyoCode
            };
        };
        dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての企業"
        }]);
    } else {
        dfd_kigyo = aspit.createDummyDeferred();
    }
    //店舗セレクト用
    var tenpoCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        if (useInitValue) {
            defaultTenpoCode = INIT_VALUE_TENPO_PKEY.split(",");
        } else {
            defaultTenpoCode = "0";
        }
        return {
            "kigyoCode": kigyoCode,
            "defaultValue": defaultTenpoCode
        };
    };
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての店舗"
    }]);
    //部署セレクト用
    var bushoCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        var tenpoPKey = $tenpo.val();
        if (tenpoPKey) {
            tenpoPKey = tenpoPKey.join(",");
        } else {
            tenpoPKey = "";
        }
        if (useInitValue) {
            defaultBushoCode = INIT_VALUE_BUSHO_PKEY.split(",");
        } else {
            defaultBushoCode = "0";
        }
        return {
            "kigyoCode": kigyoCode,
            "tenpoPKey": tenpoPKey,
            "defaultValue": defaultBushoCode
        };

    };
    dfd_busho = aspit.createSelectboxDeferred("busho", "#busho", "pkey", "name", bushoCriteriaFactory, $("#hidBusho").val().split(","), false, [{
        value: "0",
        text: "全ての部署"
    }]);
    //管理区分セレクト用
    var kanriKubunCriteriaFactoryAll = function (vMode) {
        return function () {
            var kigyoCode = 0;
            if ($kigyo.length) {
                kigyoCode = $kigyo.val();
            }
            if (useInitValue) {
                switch (vMode) {
                    case 0:
                        defaultKanriCode[vMode] = INIT_VALUE_KANRI_KUBUN.split(",");
                        break;
                    case 1:
                        defaultKanriCode[vMode] = INIT_VALUE_KANRI_KUBUN1;
                        break;
                    case 2:
                        defaultKanriCode[vMode] = INIT_VALUE_KANRI_KUBUN2;
                        break;
                    case 3:
                        defaultKanriCode[vMode] = INIT_VALUE_KANRI_KUBUN3;
                        break;
                }
            } else {
                defaultKanriCode[vMode] = "0";
            }

            return {
                "kigyoCode": kigyoCode,
                "pkey": 1,
                "defaultValue": defaultKanriCode[vMode]
            };
        };
    };
    var kanriKubunCriteriaFactory0 = kanriKubunCriteriaFactoryAll(0);
    var kanriKubunCriteriaFactory1 = kanriKubunCriteriaFactoryAll(1);
    var kanriKubunCriteriaFactory2 = kanriKubunCriteriaFactoryAll(2);
    var kanriKubunCriteriaFactory3 = kanriKubunCriteriaFactoryAll(3);
    var xKanriKubunPreData = [{
        value: "0",
        text: "全ての管理区分"
    }];
    dfd_kanriKubun = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun", "pkey", "name", kanriKubunCriteriaFactory0, "0", false, xKanriKubunPreData);
    dfd_kanriKubun1 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun1", "pkey", "name", kanriKubunCriteriaFactory1, "0", false, xKanriKubunPreData);
    dfd_kanriKubun2 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun2", "pkey", "name", kanriKubunCriteriaFactory2, "0", false, xKanriKubunPreData);
    dfd_kanriKubun3 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun3", "pkey", "name", kanriKubunCriteriaFactory3, "0", false, xKanriKubunPreData);

    /*--------------------
     * セレクトボックス連動設定
     */
    if ($kigyo.length) {
        //企業セレクトの変更イベント
        $(document).on("change", "#kigyo", function () {
            $("#kigyoName").val(jQuery("#kigyo").children(":selected").text());
            return jQuery.when(dfd_tenpo().then(function () {
                $tenpo.change();
            }), dfd_kanriKubun(), dfd_kanriKubun1(), dfd_kanriKubun2(), dfd_kanriKubun3());
        });
    }
    //店舗セレクトの変更イベント
    $(document).on("change", "#tenpo", function () {
        dfd_busho();
    });

    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "pkey", "name", tenpoCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：対象期間From
    $(document).on("change", "#targetDateFrom_Y, #targetDateFrom_M, #targetDateFrom_D", dateTargetDateFrom.setWeekName);
    //検索フォーム：日付指定
    $(document).on("change", "input[name=dateMethod]", asChangeDateMethod);
    //検索フォーム：管理区分条件
    $(document).on("change", "#searchForm input[name=kanriKubunConditions]", asChangeKanriKubunConditions);
    //検索フォーム：対象期間
    $(document).on("change", "#targetDateFrom_Y, #targetDateFrom_M, #targetDateFrom_D, #dayList", asChangeTargetDate);
    //検索フォーム：対象期間カレンダー
    $(document).on("click", ".calendar-main > tbody > tr", asChangeTargetDate);
    //検索フォーム：帳票出力フォーマットリスト
    $(document).on("change", "#pdfFormatList", function () {
        asChangePdfFormatList();
        asjSetPatternForSearch($(this).val());
    });
    //検索フォーム：帳票出力フォーマットリンク
    $(document).on("click", "#pdfFormatPattern", asOnClick_loadLayerPdfPattern);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部フォーム：全項目表示ボタン
    $(document).on("click", "#showAllItem", function () {
        $("#detailTable_loadMeisai").find(".show-item").removeClass("display-none");
        //クッキー値削除
        aspit.saveCookie("tanka1", "targetNone");
        aspit.saveCookie("tanka2", "targetNone");
        aspit.saveCookie("tanka3", "targetNone");
        aspit.saveCookie("tanka4", "targetNone");
        aspit.saveCookie("earlyShift", "targetNone");
        aspit.saveCookie("overtime", "targetNone");
        aspit.saveCookie("nightShift", "targetNone");
        aspit.saveCookie("nightShiftOvertime", "targetNone");
        aspit.saveCookie("lateEarly", "targetNone");
        aspit.saveCookie("dayCount", "targetNone");
        aspit.saveCookie("count1", "targetNone");
        aspit.saveCookie("count2", "targetNone");
        aspit.saveCookie("count3", "targetNone");
        aspit.saveCookie("count4", "targetNone");
        aspit.saveCookie("count5", "targetNone");
        aspit.saveCookie("countKingakuTotal", "targetNone");
        aspit.saveCookie("trafficCost", "targetNone");
        aspit.saveCookie("personalCost", "targetNone");
        aspit.saveCookie("personalCostTotal", "targetNone");
        aspit.saveCookie("warning", "targetNone");
        aspit.saveCookie("kintaiShinsei", "targetNone");
    });
    //明細部フォーム：明細閉じるボタン
    $(document).on("click", ".hide-item", function () {
        var className = this.id;
        $("#detailTable_loadMeisai").find("." + className).addClass("display-none");
        //クッキー値保存
        aspit.saveCookie(className, className);
    });
    //明細部フォーム：改ページ単位変更<select>の変更イベント
    $(document).on("change", "#newPageUnit", function () {
        asChangeNewPageUnit(this);
    });
    //明細部フォーム：勤怠一覧表リンク
    $(document).on("click", "#linkToTBR020", function () {
        pageMoveToTBR020Form.submit();
    });
    //明細部フォーム：全データ出力 or 選択データ出力
    $(document).on("click", "#allDataOutput, #selectDataOutput", function () {
        asOnClickDataOutput(this.id);
    });
    //明細部フォーム：氏名リンク
    $(document).on("click", ".open-kintai-result-list", function () {
        var sendArray = $(this).find(".kintai-result-list-info").toArray();
        asOnClickShainName(sendArray);
    });

    /*--------------------
     * 帳票出力ﾊﾟﾀｰﾝレイヤイベント割り当て
     */
    //帳票出力ﾊﾟﾀｰﾝレイヤフォーム：編集フラグの有効可
    $(document).on("change", "#layerForm_loadLayerPdfPattern input", function () {
        isModified_layerForm_loadLayerPdfPattern = true;
    });
    //帳票出力ﾊﾟﾀｰﾝレイヤフォーム：帳票出力フォーマットリスト
    $(document).on("change", "#patternList", function () {
        asjSetPatternForPattern($(this).val());
    });

    /*--------------------
     * 出力履歴レイヤイベント割り当て
     */
    //出力履歴レイヤフォーム：検索設定参照
    $(document).on("click", ".link-text", function () {
        $("#searchCondition_" + this.id).toggle();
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
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }


    //クッキー値の適用(※戻るボタン(勤怠一覧表)により遷移時以外のみ)
    var xDataMethod = aspit.loadCookie("dateMethod", 0);
    var xShainKubun = aspit.loadCookie("shainKubun", 2);
    var xPersonalCostWarning = aspit.loadCookie("personalCostWarning", 1);
    var xDisplayTargetData = aspit.loadCookie("displayTargetData", 1);
    var xOuen = aspit.loadCookie("ouen", 2);
    var xIncludeTrafficCost = aspit.loadCookie("includeTrafficCost", 0);
    var xCountKingaku = aspit.loadCookie("countKingaku", 0);

    if (INITIALIZE_SEARCH_FLAG && (!vResetFlg || !IS_RETURN_TO_THIS)) {
        //初期値の取得（画面遷移時）
        //検索条件
        xDataMethod = INIT_VALUE_DATE_METHOD;
        //対象期間
        switch (INIT_VALUE_DATE_METHOD) {
            case "0": //対象月度指定
                var $targetGetsudo_Y = $("#targetGetsudo_Y");
                var $targetGetsudo_M = $("#targetGetsudo_M");
                $targetGetsudo_Y.val(INIT_VALUE_TARGET_GETSUDO.substring(0, 4));
                $targetGetsudo_M.val(INIT_VALUE_TARGET_GETSUDO.substring(5, 7));
                break;
            case "1": //日付範囲指定
                var $targetDateFrom_Y = $("#targetDateFrom_Y");
                var $targetDateFrom_M = $("#targetDateFrom_M");
                var $targetDateFrom_D = $("#targetDateFrom_D");
                var $dayList = $("#dayList");
                $targetDateFrom_Y.val(INIT_VALUE_TARGET_DATE_FROM.substring(0, 4));
                $targetDateFrom_M.val(INIT_VALUE_TARGET_DATE_FROM.substring(5, 7));
                $targetDateFrom_D.val(INIT_VALUE_TARGET_DATE_FROM.substring(8, 10));
                $dayList.val(INIT_VALUE_TARGET_DAY_LIST);
                break;
        }

        //従業員区分
        xShainKubun = INIT_VALUE_SHAIN_KUBUN;
        //人件費警告
        xPersonalCostWarning = INIT_VALUE_PERSONAL_COST_WARNING;
        //表示対象データ
        xDisplayTargetData = INIT_VALUE_DISPLAY_TARGET_DATA;
        //応援
        xOuen = INIT_VALUE_OUEN;
        //交通費
        xIncludeTrafficCost = INIT_VALUE_TRAFFIC_COST;
        //カウント金額
        xCountKingaku = INIT_VALUE_COUNT_KINGAKU;

        $("input[name=kanriKubunConditions]").val([INIT_VALUE_KANRI_CONDITIONS]);
        $("input[name=kanriKubun1]").val(INIT_VALUE_KANRI_KUBUN1);
        $("input[name=kanriKubun2]").val(INIT_VALUE_KANRI_KUBUN2);
        $("input[name=kanriKubun3]").val(INIT_VALUE_KANRI_KUBUN3);
        $("input[name=personalCostKingakuFrom]").val(INIT_VALUE_PERSONAL_COST_KINGAKU_FROM);
        $("input[name=personalCostKingakuTo]").val(INIT_VALUE_PERSONAL_COST_KINGAKU_TO);
        $("#sortList").val(INIT_VALUE_SORT_LIST);
        $("#pdfFormatList").val(INIT_VALUE_PDF_FORMAT_LIST);
        $("#itemList1").val(INIT_VALUE_ITEM_LIST1);
        $("#itemList2").val(INIT_VALUE_ITEM_LIST2);
        $("#itemList3").val(INIT_VALUE_ITEM_LIST3);
    }
    //初期値の適用
    $("input[name=dateMethod]").val([xDataMethod]);
    $("input[name=shainKubun]").val([xShainKubun]);
    $("input[name=personalCostWarning]").val([xPersonalCostWarning]);
    $("input[name=displayTargetData]").val([xDisplayTargetData]);
    $("input[name=ouen]").val([xOuen]);
    $("input[name=trafficCost]").val([xIncludeTrafficCost]);
    $("input[name=countKingaku]").val([xCountKingaku]);

    //表示制御
    asToggleSearchBlock(true);
    asChangeDateMethod();
    asChangeKanriKubunConditions();
    asChangeTargetDate();
    asChangePdfFormatList();
    dateTargetDateFrom.setWeekName();

    useInitValue = (!vResetFlg || !IS_RETURN_TO_THIS); //セレクトボックスの初期値使用フラグ設定
    //セレクトボックス全部クリア
    $("#kigyo, #tenpo, #busho, #kanriKubun").empty();
    //セレクトボックス初期化処理
    if ($(searchForm.fcMode).val() === "1" || $(searchForm.fcMode).val() === "2") {
        //企業初期化
        //->店舗＆管理区分初期化
        //->部署初期化
        //->処理待ち画像非表示化
        dfd_kigyo()
            .then(function () {
                return jQuery.when(dfd_tenpo().then(function () {
                    return jQuery.when(dfd_busho());
                }), dfd_kanriKubun(), dfd_kanriKubun1(), dfd_kanriKubun2(), dfd_kanriKubun3());
            })
            .fail(function () {
                asShowCriticalErrorMessage(CODE_DB_ERROR);
            })
            .always(function () {
                if (INITIALIZE_SEARCH_FLAG && !vResetFlg) {
                    //初期検索処理
                    if (IS_RETURN_TO_THIS) {
                        //ワーク取得のみ
                        as_loadMeisai(aspit.getFormData(searchForm, null, null));
                    } else {
                        //ワーク作成から
                        asOnClick_loadMeisai();
                    }
                } else {
                    aspit.closeLoadingWait();
                }
            });
    } else {
        if ($(searchForm.workUserType).val() !== "4") {
            //店舗初期化
            //->管理区分初期化
            //->部署初期化
            //->処理待ち画像非表示化
            dfd_tenpo()
                .then(function () {
                    return jQuery.when(dfd_busho().then(function () {
                    }), dfd_kanriKubun(), dfd_kanriKubun1(), dfd_kanriKubun2(), dfd_kanriKubun3());
                })
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                })
                .always(function () {
                    if (INITIALIZE_SEARCH_FLAG && !vResetFlg) {
                        //初期検索処理
                        if (IS_RETURN_TO_THIS) {
                            //ワーク取得のみ
                            as_loadMeisai(aspit.getFormData(searchForm, null, null));
                        } else {
                            //ワーク作成から
                            asOnClick_loadMeisai();
                        }
                    } else {
                        aspit.closeLoadingWait();
                    }
                });
        } else {
            //管理区分初期化
            //->部署初期化
            //->処理待ち画像非表示化
            dfd_busho()
                .then(function () {
                    return jQuery.when(dfd_kanriKubun(), dfd_kanriKubun1(), dfd_kanriKubun2(), dfd_kanriKubun3());
                })
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                })
                .always(function () {
                    if (INITIALIZE_SEARCH_FLAG && !vResetFlg) {
                        if (IS_RETURN_TO_THIS) {
                            //ワーク取得のみ
                            as_loadMeisai(aspit.getFormData(searchForm, null, null));
                        } else {
                            //ワーク作成から
                            asOnClick_loadMeisai();
                        }
                    } else {
                        aspit.closeLoadingWait();
                    }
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
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "勤怠集計表(従業員)"))) {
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
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    if (isModified_layerForm_loadLayerPdfPattern) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
    }
    return true;
}

//endregion

//----- 以下、画面固有関数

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
 * 日付指定の変更時処理。
 *
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asChangeDateMethod() {
    var $targetGetsudoArea = $("#targetGetsudo");
    var $targetDateArea = $("#targetDate");
    switch ($(searchForm.dateMethod).filter(":checked").val()) {
        case "0":
            //月度指定
            $targetGetsudoArea.show();
            $targetDateArea.hide();
            break;
        case "1":
            //日付範囲指定
            $targetGetsudoArea.hide();
            $targetDateArea.show();
            break;
    }
}

/**
 * 管理区分条件の変更時処理。
 *
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asChangeKanriKubunConditions() {
    var $kanriKubunConditionsOr = $("#kanriKubunConditionsOr");
    var $kanriKubunConditionsAnd = $("#kanriKubunConditionsAnd");
    switch ($(searchForm.kanriKubunConditions).filter(":checked").val()) {
        case "0":
            //OR
            $kanriKubunConditionsOr.show();
            $kanriKubunConditionsAnd.hide();
            break;
        case "1":
            //AND
            $kanriKubunConditionsAnd.show();
            $kanriKubunConditionsOr.hide();
            break;
    }
}

/**
 * 対象期間の変更時処理。
 *
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asChangeTargetDate() {
    var targetDateFrom = $("#targetDateFrom_Y").val() + "/" + ("0" + $("#targetDateFrom_M").val()).slice(-2) + "/" + ("0" + $("#targetDateFrom_D").val()).slice(-2);
    var date = new Date(targetDateFrom);
    date.setDate(date.getDate() + ($("#dayList").val() - 0));
    date.setDate(date.getDate() - 1);
    var weekdayList = ["日", "月", "火", "水", "木", "金", "土"];
    var weekday = "(" + weekdayList[date.getDay()] + ")";
    var lblTargetDateTo = date.getFullYear() + "年" + ("0" + (date.getMonth() + 1)).slice(-2) + "月" + ("0" + date.getDate()).slice(-2) + "日" + weekday;
    var targetDateTo = date.getFullYear() + "/" + ("0" + (date.getMonth() + 1)).slice(-2) + "/" + ("0" + date.getDate()).slice(-2);
    $("#lblTargetDateTo").text(lblTargetDateTo);
    $("#targetDateTo").val(targetDateTo);
}

/**
 * 帳票出力フォーマットの変更時処理。
 *
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asChangePdfFormatList() {
    if ($("#pdfFormatList").val() === "0") {
        //帳票出力フォーマット：固定出力項目
        $("#itemList").hide();
    } else {
        $("#itemList").show();
    }
}

/**
 * ﾊﾟﾀｰﾝ名ﾌﾟﾙﾀﾞｳﾝ変更時(検索画面)
 *
 * @param xSelVal
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asjSetPatternForSearch(xSelVal) {
    var xVal;

    //各ﾌﾟﾙﾀﾞｳﾝ選択値設定
    if (xSelVal !== "0" && xSelVal !== "999") {
        //固定出力項目でない かつ 項目選択でない
        xVal = $("#hidPatternForSearch_" + xSelVal).val().split(",");
        $("#itemList1").val([xVal[0]]);
        $("#itemList2").val([xVal[1]]);
        $("#itemList3").val([xVal[2]]);
    } else if (xSelVal === "999") {
        //項目選択
        $("#itemList1").val(0);
        $("#itemList2").val(0);
        $("#itemList3").val(0);
    }
}

/**
 * ﾊﾟﾀｰﾝ名ﾌﾟﾙﾀﾞｳﾝ変更時(帳票出力ﾊﾟﾀｰﾝ設定画面)
 *
 * @param xSelVal
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asjSetPatternForPattern(xSelVal) {
    var xVal;

    //新規作成以外選択
    if (xSelVal !== "0") {
        //ﾃｷｽﾄﾎﾞｯｸｽ反映
        $("#patternName").val(jQuery("#patternList").children(":selected").text());
        xVal = $("#hidPatternForPattern_" + xSelVal).val().split(",");
        //ﾗｼﾞｵﾎﾞﾀﾝ選択
        $("input[name='item1']").val([xVal[0]]);
        $("input[name='item2']").val([xVal[1]]);
        $("input[name='item3']").val([xVal[2]]);
        $("#actionDelete_loadLayerPdfPattern").show();
    } else {
        //ﾃｷｽﾄﾎﾞｯｸｽ反映
        $("#patternName").val("");
        //ﾗｼﾞｵﾎﾞﾀﾝ選択
        $("input[name='item1']").val([0]);
        $("input[name='item2']").val([0]);
        $("input[name='item3']").val([0]);
        //削除ﾎﾞﾀﾝ非表示
        $("#actionDelete_loadLayerPdfPattern").hide();
    }
}

/**
 * 登録ボタン押下時処理。
 *
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asOnClickInsertData() {
    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);

    var messageCode;
    if ($(layerForm_loadLayerPdfPattern.shoriMode).val() === "update") {
        //入力データを検証する
        if (!afValidate_loadLayerPdfPattern()) {
            return;
        }
        messageCode = CODE_CONFIRM_UPDATE;
    } else {
        messageCode = CODE_CONFIRM_DELETE;
    }
    if (!confirm(getAspitMessage(messageCode))) {
        return;
    }

    //登録実行
    asInsertData(aspit.getFormData(layerForm_loadLayerPdfPattern, null, null));
}

/**
 * 登録実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asInsertData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //レイヤ明細Divを非表示
    $("#detailArea_loadLayerPdfPattern").hide();
    //メッセージをクリア
    asHidePdfPatternMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asInsertData"
        , url: URL_UPDATE_PDF_PATTERN
        , data: vData
        , success: function (json) { // 正常系処理
            asShowPdfPatternMessage(json.resultMessage);
            location.reload();
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowPdfPatternMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //編集フラグのクリア
            isModified_layerForm_loadLayerPdfPattern = false;
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 入力検索条件を検証する(帳票出力ﾊﾟﾀｰﾝレイヤ)。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function afValidate_loadLayerPdfPattern() {
    //パターン名：シングルクォート「'」、ダブルクォート「"」を除去
    var $patternName = $("#patternName");
    $patternName.val(aspit.removeQuote($patternName.val()));
    //パターン名：必須チェック
    if (!aspit.validateNotEmpty($patternName, "パターン名")) {
        return false;
    }
    //パターン名：最大長チェック
    if (!aspit.validateMaxLength($patternName, "パターン名", 30)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * 出力履歴、プレビュー、ダウンロードボタン押下時処理。
 *
 * @param vOutputType 出力タイプ(preview:プレビュー、download:ダウンロード、outputLog:出力履歴)
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asOnClickOutputLog(vOutputType) {
    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);

    if (vOutputType === "preview" || vOutputType === "download") {
        //入力検索条件を検証する
        if (!afValidate_loadMeisai()) {
            return;
        }
        //クッキー値保存
        aspit.saveCookie("dateMethod", $("input[name=dateMethod]:checked").val());
        aspit.saveCookie("shainKubun", $("input[name=shainKubun]:checked").val());
        aspit.saveCookie("personalCostWarning", $("input[name=personalCostWarning]:checked").val());
        aspit.saveCookie("displayTargetData", $("input[name=displayTargetData]:checked").val());
        aspit.saveCookie("ouen", $("input[name=ouen]:checked").val());
        aspit.saveCookie("includeTrafficCost", $("input[name=trafficCost]:checked").val());
        aspit.saveCookie("countKingaku", $("input[name=countKingaku]:checked").val());
    }

    // 押下されたボタン(出力履歴、プレビュー、ダウンロード)の種類をセット
    $(searchForm.commandType).prop("value", vOutputType);
    // 処理IDをクリア
    $(searchForm.shoriId).prop("value", "");
    // 出力履歴を閉じない(再表示させる)ための制御
    $(searchForm.outputLogClose).prop("value", "0");
    // 初回の再表示は通常よりも早く行うための制御
    $(searchForm.outputLogFirst).prop("value", "1");
    //出力履歴レイヤ表示
    $("#retryCount").val(0);
    asOpenOutputLogLayer(aspit.getFormData(searchForm, null, null), vOutputType);
    //編集フラグのクリア
    isModified_layerForm_loadLayerPdfPattern = false;
}

/**
 * 出力履歴レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vOutputType 出力タイプ(preview:プレビュー、download:ダウンロード、outputLog:出力履歴)
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asOpenOutputLogLayer(vData, vOutputType) {
    if ($(searchForm.outputLogClose).val() === "1") {
        return;
    }

    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideOutputLogMessage();
    if (vOutputType === "preview" || vOutputType === "download") {
        asHideMainMessage();
        $("#resultContainer").empty().hide();
    }
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asOpenOutputLogLayer"
        , url: URL_LOAD_LAYER_OUTPUT_LOG
        , data: vData
        , success: function () {
            asInitialize_OutputLog();
            aspit.openLayer(xLayerLevel);
            if ($(searchForm.commandType).val() === "preview" || $(searchForm.commandType).val() === "download") {
                asInsertDataOutputLog(vData);
            }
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
 * 出力履歴レイヤ表示処理(最終)。
 *
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asOpenOutputLogLayer_last(vData) {
    if ($(searchForm.outputLogClose).val() === "1") {
        return;
    }
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideOutputLogMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asOpenOutputLogLayer_last"
        , url: URL_LOAD_LAYER_OUTPUT_LOG
        , data: vData
        , success: function () {
            asInitialize_OutputLog();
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
 * 出力履歴レイヤ初期化処理。
 *
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asInitialize_OutputLog() {
    switch ($("#resultCode_loadLayerOutputLog").val() - 0) {
        case CODE_SUCCESSFUL:
            asHideOutputLogMessage();
            break;
        case CODE_NO_RECORD_OUTPUT_HISTORY:
            asShowOutputLogMessage(getAspitMessage(CODE_NO_RECORD_OUTPUT_HISTORY));
            break;
        case CODE_SQL_TIMEOUT:
            asShowOutputLogMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            asShowOutputLogMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

/**
 * 登録実行処理(出力履歴レイヤ)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asInsertDataOutputLog(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asInsertDataOutputLog"
        , url: URL_INSERT_OUTPUT_LOG
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {string} shoriId
             * @property {string} batchId
             */
            if (json.resultMessage !== "") {
                asShowMainMessage(json.resultMessage);
            } else if (json.resultCode === 0) {
                $(searchForm.shoriId).val(json.shoriId);
                $(searchForm.batchId).val(json.batchId);
                $(searchForm.createDateTime).val(json.createDateTime);
                window.setTimeout(function () {
                    var xMergeData = [
                        {"name": "shoriId", "value": json.shoriId},
                        {"name": "batchId", "value": json.batchId}
                    ];
                    asUpdateCheckOutputLog(aspit.getFormData(searchForm, xMergeData, null));
                }, 1000);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowOutputLogMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 処理ステータス更新チェック処理(出力履歴レイヤ)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 * @version Rev 20.8.27  No.152 PHPバージョンアップ（s-1065） asUpdateCheckOutputLogの再帰実行指示後に処理を終了 by 鈴木
 */
function asUpdateCheckOutputLog(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateCheckOutputLog"
        , url: URL_UPDATE_CHECK_OUTPUT_LOG
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {bool} isRedisplay
             * @property {bool} isBatchErr
             */
            if (json.resultMessage !== "") {
                if (json.isBatchErr) {
                    //バッチ起動チェックエラー（1秒後リトライ）
                    var objRetryCount = $("#retryCount");
                    var numRetryCount = parseInt(objRetryCount.val()) + 1;
                    objRetryCount.val(numRetryCount);
                    if (objRetryCount.val() < 3) {
                        setTimeout(function () {
                            asUpdateCheckOutputLog(vData);
                        }, 1000);
                        return;
                    }
                }
                //出力履歴を閉じる(再表示させない)ための制御
                $(searchForm.outputLogClose).val("1");
                aspit.closeLayer(1);
                //検索条件入力部非表示化
                aspit.toggleSearchBlock(false);
                asShowMainMessage(json.resultMessage);
            } else if (json.resultCode === 0) {
                var waitTime;
                if ($(searchForm.outputLogFirst).val() === "1") {
                    waitTime = 500;
                } else {
                    waitTime = 5000;
                }
                if ($(searchForm.outputLogClose).val() === "0") {
                    if (json.isRedisplay) {
                        setTimeout(function () {
                            asOpenOutputLogLayer(vData);
                        }, waitTime);
                    } else {
                        setTimeout(function () {
                            asOpenOutputLogLayer_last(vData);
                        }, waitTime);
                    }
                }
                $(searchForm.outputLogFirst).prop("value", "0");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowOutputLogMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する(出力履歴レイヤ)。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asShowOutputLogMessage(vMessage) {
    $("#messageText_loadLayerOutputLog").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerOutputLog").removeClass("display-none");
    $("#messageContainer_loadLayerOutputLogProcess").addClass("display-none");
    $("#detailArea_loadLayerOutputLog").addClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする(出力履歴レイヤ)。
 *
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asHideOutputLogMessage() {
    $("#messageText_loadLayerOutputLog").empty();
    $("#messageContainer_loadLayerOutputLog").addClass("display-none");
    $("#messageContainer_loadLayerOutputLogProcess").removeClass("display-none");
    $("#detailArea_loadLayerOutputLog").removeClass("display-none");
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する(帳票出力ﾊﾟﾀｰﾝレイヤ)。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asShowPdfPatternMessage(vMessage) {
    $("#messageText_loadLayerPdfPattern").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerPdfPattern").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする(帳票出力ﾊﾟﾀｰﾝレイヤ)。
 *
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asHidePdfPatternMessage() {
    $("#messageText_loadLayerPdfPattern").empty();
    $("#messageContainer_loadLayerPdfPattern").addClass("display-none");
}

/**
 * 検索実行ボタン押下時処理。
 *
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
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

    //クッキー値保存
    aspit.saveCookie("dateMethod", $("input[name=dateMethod]:checked").val());
    aspit.saveCookie("shainKubun", $("input[name=shainKubun]:checked").val());
    aspit.saveCookie("personalCostWarning", $("input[name=personalCostWarning]:checked").val());
    aspit.saveCookie("displayTargetData", $("input[name=displayTargetData]:checked").val());
    aspit.saveCookie("ouen", $("input[name=ouen]:checked").val());
    aspit.saveCookie("includeTrafficCost", $("input[name=trafficCost]:checked").val());
    aspit.saveCookie("countKingaku", $("input[name=countKingaku]:checked").val());

    // 押下されたボタン(検索実行)の種類をセット
    $(searchForm.commandType).prop("value", "searchExecute");

    //明細Divを非表示
    asHideMainMessage();
    $("#resultContainer").empty().hide();

    //検索実行
    $("#retryCount").val(0);
    asInsertDataMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 登録実行処理(明細)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asInsertDataMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asInsertDataMeisai"
        , url: URL_INSERT_MEISAI
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultMessage !== "") {
                asShowMainMessage(json.resultMessage);
                aspit.closeLoadingWait();
            } else if (json.resultCode === 0) {
                var xMergeData = [
                    {"name": "shoriId", "value": json.shoriId}
                    ,
                    {"name": "batchId", "value": json.batchId}
                    ,
                    {"name": "programId", "value": "TBP040"}
                ];
                window.setTimeout(function () {
                    //5000ミリ秒後にチェック処理実行
                    var xData = aspit.getFormData(null, xMergeData, null);
                    var xParameterMap = {
                        name: "asLoadCommonFunctionKintaiBatch"
                        , url: URL_WAIT_KINTAI_COMMON_BATCH
                        , interval: 5000
                        , data: xData
                        , success: asLoadCommonFunctionKintaiBatch_success
                        , error: asLoadCommonFunctionKintaiBatch_error
                    };
                    //Batch終了確認関数
                    Aspit.prototype.waitProcessing(xParameterMap, 2000);
                }, 5000);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //編集フラグのクリア
            isModified_insertForm = false;
        }
    });
}

/**
 * asLoadCommonFunctionKintaiBatchの成功時処理。
 *
 * @param jsonOfWait
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asLoadCommonFunctionKintaiBatch_success(jsonOfWait) {
    aspit.log(jsonOfWait, "asLoadCommonFunctionKintaiBatch_success");
    if (jsonOfWait.resultMessage === "") {
        $(searchForm.newPageKey).val("");
        $(searchForm.createDateTime).val(jsonOfWait.createDateTime);
        $(searchForm.hidShoriId).val(jsonOfWait.shoriId);
        //明細表示
        as_loadMeisai(aspit.getFormData(searchForm, null, null));
    } else {
        asShowMainMessage(jsonOfWait.resultMessage);
        //検索条件入力部非表示化
        asToggleSearchBlock(false);
        aspit.closeLoadingWait();
    }
}

/**
 * asLoadCommonFunctionKintaiBatchのエラー時処理。
 *
 * @param jsonOfWait
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asLoadCommonFunctionKintaiBatch_error(jsonOfWait) {
    aspit.log(jsonOfWait, "asLoadCommonFunctionKintaiBatch_error");
    asShowMainMessage(jsonOfWait.resultMessage);
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    aspit.closeLoadingWait();
}

/**
 * asLoadCommonFunctionKintaiBatchの完了時処理。
 *
 * @param jsonOfWait
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asLoadCommonFunctionKintaiBatch_complete(jsonOfWait) {
    aspit.log(jsonOfWait, "asLoadCommonFunctionKintaiBatch_complete");
    aspit.closeLoadingWait();
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function afValidate_loadMeisai() {
    //対象期間
    switch ($(searchForm.dateMethod).filter(":checked").val()) {
        case "0":
            //月度指定
            //日付妥当性チェック
            if (!aspit.validateDateByPrefix("targetGetsudo", "対象期間", false)) {
                return false;
            }
            break;
        case "1":
            //日付範囲指定
            //日付妥当性チェック
            if (!aspit.validateDateByPrefix("targetDateFrom", "対象期間From", false)) {
                return false;
            }
            break;
    }
    //店舗名：必須チェック
    const $searchForm = $("#searchForm");
    const $tenpo = $searchForm.find("#tenpo");
    if ($tenpo.length > 0 && $tenpo.find("option:selected").length === 0) {
        aspit.setFocus($tenpo);
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "店舗"));
        return false;
    }
    //部署名：必須チェック
    const $busho = $searchForm.find("#busho");
    if ($busho.length > 0 && $busho.find("option:selected").length === 0) {
        aspit.setFocus($busho);
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "部署"));
        return false;
    }
    //管理区分：必須チェック
    const $kanriKubun = $searchForm.find("#kanriKubun");
    if ($kanriKubun.length > 0 && $kanriKubun.find("option:selected").length === 0) {
        aspit.setFocus($kanriKubun);
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "管理区分"));
        return false;
    }

    //人件費累計金額：数値チェック(4,0)
    var $personalCostKingakuFrom = $("#personalCostKingakuFrom");
    var $personalCostKingakuTo = $("#personalCostKingakuTo");
    if (!aspit.validateNumericCode0($personalCostKingakuFrom, "人件費累計金額(From)", 4)) {
        return false;
    }
    if (!aspit.validateNumericCode0($personalCostKingakuTo, "人件費累計金額(To)", 4)) {
        return false;
    }
    //人件費累計金額：大小比較チェック
    if (!aspit.validateCompareNumeric($personalCostKingakuFrom, $personalCostKingakuTo, "人件費累計金額")) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function as_loadMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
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
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 * @version Rev 24.12.4  V2A9-454 勤怠申請時の通知・表示機能追加（s-1205） by 堺
 */
function as_loadMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisai").val() - 0) {
        case CODE_SUCCESSFUL:
            //クッキー値の適用
            var $detailTableLoadMeisai = $("#detailTable_loadMeisai");
            $detailTableLoadMeisai.find("." + aspit.loadCookie("tanka1", "targetNone")).addClass("display-none");
            $detailTableLoadMeisai.find("." + aspit.loadCookie("tanka2", "targetNone")).addClass("display-none");
            $detailTableLoadMeisai.find("." + aspit.loadCookie("tanka3", "targetNone")).addClass("display-none");
            $detailTableLoadMeisai.find("." + aspit.loadCookie("tanka4", "targetNone")).addClass("display-none");
            $detailTableLoadMeisai.find("." + aspit.loadCookie("earlyShift", "targetNone")).addClass("display-none");
            $detailTableLoadMeisai.find("." + aspit.loadCookie("overtime", "targetNone")).addClass("display-none");
            $detailTableLoadMeisai.find("." + aspit.loadCookie("nightShift", "targetNone")).addClass("display-none");
            $detailTableLoadMeisai.find("." + aspit.loadCookie("nightShiftOvertime", "targetNone")).addClass("display-none");
            $detailTableLoadMeisai.find("." + aspit.loadCookie("lateEarly", "targetNone")).addClass("display-none");
            $detailTableLoadMeisai.find("." + aspit.loadCookie("dayCount", "targetNone")).addClass("display-none");
            $detailTableLoadMeisai.find("." + aspit.loadCookie("count1", "targetNone")).addClass("display-none");
            $detailTableLoadMeisai.find("." + aspit.loadCookie("count2", "targetNone")).addClass("display-none");
            $detailTableLoadMeisai.find("." + aspit.loadCookie("count3", "targetNone")).addClass("display-none");
            $detailTableLoadMeisai.find("." + aspit.loadCookie("count4", "targetNone")).addClass("display-none");
            $detailTableLoadMeisai.find("." + aspit.loadCookie("count5", "targetNone")).addClass("display-none");
            $detailTableLoadMeisai.find("." + aspit.loadCookie("countKingakuTotal", "targetNone")).addClass("display-none");
            $detailTableLoadMeisai.find("." + aspit.loadCookie("trafficCost", "targetNone")).addClass("display-none");
            $detailTableLoadMeisai.find("." + aspit.loadCookie("personalCost", "targetNone")).addClass("display-none");
            $detailTableLoadMeisai.find("." + aspit.loadCookie("personalCostTotal", "targetNone")).addClass("display-none");
            $detailTableLoadMeisai.find("." + aspit.loadCookie("warning", "targetNone")).addClass("display-none");
            $detailTableLoadMeisai.find("." + aspit.loadCookie("kintaiShinsei", "targetNone")).addClass("display-none");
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
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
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
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function as_loadMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 全データ出力 or 選択データ出力ボタン押下時処理。
 *
 * @param vButtonType 全データ出力 or 選択データ出力
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asOnClickDataOutput(vButtonType) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //検索条件入力部非表示化
    asToggleSearchBlock(false);

    // 押下されたボタン(全データ出力 or 選択データ出力)の種類をセット
    $(meisaiForm.buttonType).prop("value", vButtonType);

    //登録実行
    asInsertDataOutputData(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 登録実行処理(出力データ)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asInsertDataOutputData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asInsertDataOutputData"
        , url: URL_INSERT_OUTPUT_DATA
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultMessage !== "") {
                asShowMainMessage(json.resultMessage);
                aspit.closeLoadingWait();
            } else if (json.resultCode === 0) {
                var xMergeData = [
                    {"name": "shoriId", "value": json.shoriId}
                    ,
                    {"name": "batchId", "value": json.batchId}
                    ,
                    {"name": "programId", "value": "TBP040"}
                ];
                window.setTimeout(function () {
                    //5000ミリ秒後にチェック処理実行
                    var xData = aspit.getFormData(null, xMergeData, null);
                    var xParameterMap = {
                        name: "asLoadCommonFunctionKintaiBatch"
                        , url: URL_WAIT_KINTAI_COMMON_BATCH
                        , interval: 5000
                        , data: xData
                        , success: asLoadCommonFunctionKintaiBatch_preview_success
                        , error: asLoadCommonFunctionKintaiBatch_error
                        , complete: asLoadCommonFunctionKintaiBatch_complete
                    };
                    //Batch終了確認関数
                    Aspit.prototype.waitProcessing(xParameterMap, 2000);
                }, 5000);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //編集フラグのクリア
            isModified_insertForm = false;
        }
    });
}

/**
 * asLoadCommonFunctionKintaiBatchの成功時処理。
 *
 * @param jsonOfWait
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asLoadCommonFunctionKintaiBatch_preview_success(jsonOfWait) {
    aspit.log(jsonOfWait, "asLoadCommonFunctionKintaiBatch_preview_success");
    if (jsonOfWait.resultMessage === "") {
        //PDF表示
        asPreviewPdf(jsonOfWait.fileName, "勤怠集計表(従業員)");
    } else {
        asShowMainMessage(jsonOfWait.resultMessage);
        //検索条件入力部非表示化
        asToggleSearchBlock(false);
    }
}

/**
 * 氏名リンク押下時処理。
 *
 * @param vData 勤怠一覧表に必要なデータ
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asOnClickShainName(vData) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //検索条件入力部非表示化
    asToggleSearchBlock(false);

    //登録実行
    asInsertDataKintaiResultList(aspit.getFormData(null, vData, null));
}

/**
 * 登録実行処理(勤怠一覧表)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asInsertDataKintaiResultList(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asInsertDataKintaiResultList"
        , url: URL_INSERT_KINTAI_RESULT_LIST
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultMessage !== "") {
                asShowMainMessage(json.resultMessage);
                aspit.closeLoadingWait();
            } else if (json.resultCode === 0) {
                var xMergeData = [
                    {"name": "shoriId", "value": json.shoriId}
                    ,
                    {"name": "batchId", "value": json.batchId}
                    ,
                    {"name": "programId", "value": "TBP020"}
                ];
                window.setTimeout(function () {
                    //5000ミリ秒後にチェック処理実行
                    var xData = aspit.getFormData(null, xMergeData, null);
                    var xParameterMap = {
                        name: "asLoadCommonFunctionKintaiBatch"
                        , url: URL_WAIT_KINTAI_COMMON_BATCH
                        , interval: 5000
                        , data: xData
                        , success: asLoadCommonFunctionKintaiBatch_previewKintaiResult_success
                        , error: asLoadCommonFunctionKintaiBatch_error
                        , complete: asLoadCommonFunctionKintaiBatch_complete
                    };
                    //Batch終了確認関数
                    Aspit.prototype.waitProcessing(xParameterMap, 2000);
                }, 5000);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //編集フラグのクリア
            isModified_insertForm = false;
        }
    });
}

/**
 * asLoadCommonFunctionKintaiBatchの成功時処理。
 *
 * @param jsonOfWait
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asLoadCommonFunctionKintaiBatch_previewKintaiResult_success(jsonOfWait) {
    aspit.log(jsonOfWait, "asLoadCommonFunctionKintaiBatch_previewKintaiResult_success");
    if (jsonOfWait.resultMessage === "") {
        //PDF表示
        asPreviewPdf(jsonOfWait.fileName, "勤怠一覧表");
    } else {
        asShowMainMessage(jsonOfWait.resultMessage);
        //検索条件入力部非表示化
        asToggleSearchBlock(false);
    }
}

/**
 * 帳票出力フォーマットリンク押下時処理。
 *
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asOnClick_loadLayerPdfPattern() {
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
    as_loadLayerPdfPattern(aspit.getFormData(null, null, null));
}

/**
 * 帳票出力ﾊﾟﾀｰﾝレイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function as_loadLayerPdfPattern(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerPdfPattern"
        , url: URL_LOAD_LAYER_PDF_PATTERN
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            asjSetPatternForPattern("0");
            isModified_layerForm_loadLayerPdfPattern = false;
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
 * 明細部の改ページ単位変更時処理。
 *
 * @param vObj 選択変更<select>
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asChangeNewPageUnit(vObj) {
    searchForm.newPageKey.value = vObj.value;
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 前のデータボタン押下時処理。
 *
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asOnClickPagePrev() {
    searchForm.newPageKey.value = jQuery("#newPageUnit").children(":selected").prev().val();
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 次のデータボタン押下時処理。
 *
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asOnClickPageNext() {
    searchForm.newPageKey.value = jQuery("#newPageUnit").children(":selected").next().val();
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * ダウンロードファイルを取得する。
 *
 * @param vFileName 対象ファイル名
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asDownloadFile(vFileName) {
    $(downloadFileForm.fileName).prop("value", vFileName);
    downloadFileForm.isFileServer.value = 1;
    downloadFileForm.submit();
}

/**
 * PDFファイルを表示する。
 *
 * @param vFileName 対象ファイル名
 * @param vTitle    タイトル
 * @version Rev 18.7.10  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
function asPreviewPdf(vFileName, vTitle) {
    aspit.showFileServerPdf(vFileName, vTitle);
}
