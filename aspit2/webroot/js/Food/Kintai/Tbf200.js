/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global URL_LOAD_LAYER_DOWNLOAD_HISTORY: false */
/*global URL_LOAD_LAYER_PERIODIC_OUTPUT_HISTORY: false */
/*global URL_INSERT_DOWN_LOAD_LOG: false */
/*global URL_WAIT_BATCH: false */
/*global URL_GET_TARGET_DATA_INFO: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global FC_MODE: false */
/*global IS_POPUP: false */
/*global SYSTEM_NENDO: false */


/**
 * 「勤怠データダウンロード」画面用JavaScriptファイル
 *
 * @version Rev 18.8.27  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 * @version Rev 18.11.1  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 * @version Rev 19.3.22  No.17_089 勤怠大改修PJ_3次（s-682） 六適用区分変換対応 by 吉村
 * @version Rev 19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 適用区分設定(tbf203)追加 by 力久
 * @version Rev 19.10.17 No.19_030 勤怠データダウンロードレスポンス対応の件(s-1000) by 吉村み
 * @version Rev 20.11.16 No.108 勤怠データダウンロードのパターン項目追加（s-1035） by 松尾
 * @version Rev 24.4.24  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 鷺山
 */


/**
 * 検索条件フォームの要素定義
 *
 *
 * @typedef {Object} searchForm
 * @property {Object} dataKubun
 * @property {Object} targetRangeKubun
 * @property {Object} targetDateRange
 * @property {Object} employeeCode_Method
 * @property {Object} dlTarget
 * @property {Object} archiveType
 * @property {Object} employeeKubun_Shain
 * @property {Object} employeeKubun_Part
 * @property {Object} employeeKubun_Arbeit
 * @property {Object} dlTarget_Error
 * @property {Object} dlTarget_Modify
 * @property {Object} dlTarget_NotExistDakoku
 * @property {Object} displayTenpoKubun
 * @property {Object} workUserType
 * @property {Object} shoriId
 */

/**
 * ダウンロードファイルフォーム(ダウンロード実行履歴)の要素定義
 *
 * @typedef {Object} downloadFileForm_DownloadHistory
 * @property {Object} shoriId
 */

/**
 * ダウンロードファイルフォーム(定期出力実行履歴)の要素定義
 *
 * @typedef {Object} downloadFileForm
 * @property {Object} shoriId
 */

//DateObj
var dateTargetDateFrom;
var dateTargetDateTo;
//セレクトボックス用のDeferredインタフェース
var dfd_kigyo;
var dfd_tenpo;
var dfd_busho;
var dfd_kanriKubun1;
var dfd_kanriKubun2;
var dfd_kanriKubun3;
//DLパターン情報リスト
var dlPatternDataList = {
    1: {firstFlag: "true"},//勤怠実績
    2: {firstFlag: "true"},//従業員情報
    3: {firstFlag: "true"},//従業員履歴
    4: {firstFlag: "true"},//有休管理表情報
    5: {firstFlag: "true"}//有休履歴一覧情報
};
//定数
//出力タイプ
var OUTPUT_TYPE_DOWNLOAD = "1"; //ダウンロード
var OUTPUT_TYPE_HISTORY = "2";  //ダウンロード実行履歴
//画面遷移用URL文字列
var urlString = FC_MODE === 0 ? "" : "?fcmode=" + FC_MODE;
if (IS_POPUP) {
    urlString += urlString === "" ? "?popup=1" : "&popup=1";
}
// 対象データ：勤怠実績
const DATA_KUBUN_KINTAI = "1";
// 対象データ：従業員情報
const DATA_KUBUN_EMPLOYEE_INFO = "2";
// 対象データ：有休管理表情報
const DATA_KUBUN_PAID_HOLIDAY_MNG = "4";
// 対象データ：有休履歴一覧情報
const DATA_KUBUN_PAID_HOLIDAY_HST = "5";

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
            case "commandSearchCondition":
                //条件設定（コマンドリスト）
                asOpenTBF200();
                break;
            case "commandPattern":
                //ﾊﾟﾀｰﾝ設定（コマンドリスト）
                asOpenTBF201();
                break;
            case "commandConvert":
                //変換表設定（コマンドリスト）
                asOpenTBF202();
                break;
            case "commandApplyKubun":
                //適用区分設定（コマンドリスト）
                asOpenTBF203();
                break;
            case "commandDownload":
                //ダウンロード（コマンドリスト）
                asOnClickDownload(OUTPUT_TYPE_DOWNLOAD);
                break;
            case "commandDownloadHistory":
                //ダウンロード実行履歴（コマンドリスト）
                asOnClickDownload(OUTPUT_TYPE_HISTORY);
                break;
            case "commandFixedTermOutputHistory":
                //定期出力実行履歴（コマンドリスト）
                asOnClickPeriodicOutputHistory();
                break;
            case "commandLayoutDocument":
                //レイアウト資料（コマンドリスト）
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "img_targetDateFrom_calender":
                //対象期間(From)（抽出条件コンテンツ・カレンダー）
                dateTargetDateFrom.openCalendar();
                break;
            case "img_targetDateTo_calender":
                //対象期間(To)（抽出条件コンテンツ・カレンダー）
                dateTargetDateTo.openCalendar();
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
    dateTargetDateFrom = aspit.getDateObj("targetDateFrom", "対象期間(From)");
    dateTargetDateFrom.minYear = MIN_YEAR;
    dateTargetDateFrom.maxYear = MAX_YEAR;
    dateTargetDateFrom.layerLevel = 1;
    dateTargetDateTo = aspit.getDateObj("targetDateTo", "対象期間(To)");
    dateTargetDateTo.minYear = MIN_YEAR;
    dateTargetDateTo.maxYear = MAX_YEAR;
    dateTargetDateTo.layerLevel = 1;

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    var $kigyo = $("#kigyo");
    var $tenpo = $("#tenpo");
    //企業セレクト用
    if ($kigyo.length) {
        const kigyoCriteriaFactory = function () {
            const dataKubun = $(searchForm.dataKubun).filter(":checked").val();
            const patternCode = getDownloadPatternCode(dataKubun);
            return {"defaultValue": dlPatternDataList[dataKubun][patternCode]["kigyo"]};
        };
        dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, null, false, [{
            value: "0",
            text: "全ての企業"
        }]);
    } else {
        dfd_kigyo = aspit.createDummyDeferred();
    }
    //店舗セレクト用
    const tenpoCriteriaFactory = function () {
        const kigyoCode = ($kigyo.length) ? $kigyo.val() : 0;
        const dataKubun = $(searchForm.dataKubun).filter(":checked").val();
        const patternCode = getDownloadPatternCode(dataKubun);
        return {
            "kigyoCode": kigyoCode,
            "defaultValue": dlPatternDataList[dataKubun][patternCode]["tenpo"].split(",")

        };
    };
    if ($tenpo.length) {
        dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての店舗"
        }]);
    } else {
        dfd_tenpo = aspit.createDummyDeferred();
    }
    //部署セレクト用
    const bushoCriteriaFactory = function () {
        const kigyoCode = ($kigyo.length) ? $kigyo.val() : 0;
        let tenpoPKey = $tenpo.val();
        if (tenpoPKey) {
            tenpoPKey = tenpoPKey.join(",");
        } else {
            tenpoPKey = "";
        }
        const dataKubun = $(searchForm.dataKubun).filter(":checked").val();
        const patternCode = getDownloadPatternCode(dataKubun);
        return {
            "kigyoCode": kigyoCode,
            "tenpoPKey": tenpoPKey,
            "defaultValue": dlPatternDataList[dataKubun][patternCode]["busho"].split(",")
        };
    };
    dfd_busho = aspit.createSelectboxDeferred("busho", "#busho", "pkey", "name", bushoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての部署"
    }]);
    //管理区分セレクト用
    const kanriKubun1CriteriaFactory = function () {
        const kigyoCode = ($kigyo.length) ? $kigyo.val() : 0;
        const dataKubun = $(searchForm.dataKubun).filter(":checked").val();
        const patternCode = getDownloadPatternCode(dataKubun);
        return {
            "kigyoCode": kigyoCode,
            "pkey": 1,
            "defaultValue": dlPatternDataList[dataKubun][patternCode]["kanriKubun1"]
        };
    };
    const kanriKubun2CriteriaFactory = function () {
        const kigyoCode = ($kigyo.length) ? $kigyo.val() : 0;
        const dataKubun = $(searchForm.dataKubun).filter(":checked").val();
        const patternCode = getDownloadPatternCode(dataKubun);
        return {
            "kigyoCode": kigyoCode,
            "pkey": 1,
            "defaultValue": dlPatternDataList[dataKubun][patternCode]["kanriKubun2"]
        };
    };
    const kanriKubun3CriteriaFactory = function () {
        const kigyoCode = ($kigyo.length) ? $kigyo.val() : 0;
        const dataKubun = $(searchForm.dataKubun).filter(":checked").val();
        const patternCode = getDownloadPatternCode(dataKubun);
        return {
            "kigyoCode": kigyoCode,
            "pkey": 1,
            "defaultValue": dlPatternDataList[dataKubun][patternCode]["kanriKubun3"]
        };
    };
    var xKanriKubunPreData = [{
        value: "0",
        text: "全ての管理区分"
    }];
    dfd_kanriKubun1 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun1", "pkey", "name", kanriKubun1CriteriaFactory, "0", false, xKanriKubunPreData);
    dfd_kanriKubun2 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun2", "pkey", "name", kanriKubun2CriteriaFactory, "0", false, xKanriKubunPreData);
    dfd_kanriKubun3 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun3", "pkey", "name", kanriKubun3CriteriaFactory, "0", false, xKanriKubunPreData);

    /*--------------------
     * セレクトボックス連動設定
     */
    if ($kigyo.length) {
        //企業セレクトの変更イベント
        $(document).on("change", "#kigyo", function () {
            return jQuery.when(dfd_tenpo().then(function () {
                $tenpo.change();
            }), dfd_kanriKubun1(), dfd_kanriKubun2(), dfd_kanriKubun3());
        });
    }
    //店舗セレクトの変更イベント
    $(document).on("change", "#tenpo", function () {
        dfd_busho();
    });

    /*--------------------
     * 検索レイヤ表示用
     */
    //年度セレクト変更時、有休取得状況チェックボックスの活性状態変更
    $(document).on("change", "#nendo", (event) => {
        $("#filterUnused").prop("disabled", +$(event.currentTarget).val() !== SYSTEM_NENDO);
    });
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "pkey", "name", tenpoCriteriaFactory);
    //従業員検索レイヤ表示
    const employeeCriteriaFactory = () => {
        if ($kigyo.length) {
            if (!aspit.validateSelected($kigyo, "企業")) {
                return false;
            }
        }
        const kigyoCode = ($kigyo.length) ? +$kigyo.val() : 0;
        return {"kigyoCode": kigyoCode};
    };
    aspit.addTextSearchLayer("employee", "#employeeSearchContainer", 1, "#employeeCode", "#displayEmployeeName", employeeCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：対象データ
    $(document).on("change", "#searchForm input[name=dataKubun]", asOnChangeDataKubun);
    //検索フォーム：検索条件
    $(document).on("change", "#searchForm input[name=targetRangeKubun]", () => asChangeTargetRangeKubun());
    //検索フォーム：対象期間
    $(document).on("change", "#searchForm input[name=targetDateRange]", () => asChangeTargetDateRange());
    //検索フォーム：対象期間From
    $(document).on("change", "#targetDateFrom_Y, #targetDateFrom_M, #targetDateFrom_D", dateTargetDateFrom.setWeekName);
    //検索フォーム：対象期間To
    $(document).on("change", "#targetDateTo_Y, #targetDateTo_M, #targetDateTo_D", dateTargetDateTo.setWeekName);
    //検索フォーム：企業
    $(document).on("change", "#kigyo", asOnChangeKigyo);
    //検索フォーム：従業員コード（対象データ=5：有休履歴一覧情報）
    $(document).on("change", "#employeeCode", asOnChangeEmployeeCodeForDataKubun5);
    //検索フォーム：従業員コード(指定方法)
    $(document).on("change", "#searchForm input[name=employeeCode_Method]", asChangeEmployeeCodeMethod);
    //検索フォーム：DL対象
    $(document).on("change", "#searchForm input[name=dlTarget]", asChangeDownloadTarget);
    //検索フォーム：DLパターン
    $(document).on("change", "#downloadPatternEmp, #downloadPatternKin, #downloadPatternPaidHolidayMng, #downloadPatternPaidHolidayHst", asOnChangeDownloadPattern);

    /*--------------------
     * ダウンロード実行履歴レイヤイベント割り当て
     */
    //ダウンロード実行履歴レイヤフォーム：DLファイル名
    $(document).on("click", ".downloadFileName", function () {
        $(downloadFileForm_DownloadHistory.shoriId).val($(this).find(".shoriIdForDownload").val());
        downloadFileForm_DownloadHistory.submit();
    });
    //ダウンロード実行履歴レイヤフォーム：検索設定参照
    $(document).on("click", ".searchConditionReference", function () {
        $("#searchCondition_" + this.id).toggle();
    });

    //▼▼▼ Tbf200, Tbf201, Tbf202で全て同じ ▼▼▼

    /*--------------------
     * 定期出力実行履歴レイヤイベント割り当て
     */
    //定期出力実行履歴レイヤフォーム：ダウンロードパターンリスト
    $(document).on("change", "#downloadPatternList", function () {
        var className = $(this).val();
        var $fixedTermOutputLog = $(".fixed-term-output-log");
        $fixedTermOutputLog.addClass("display-none");
        if (className === "0") {
            //全パターン
            $fixedTermOutputLog.removeClass("display-none");
        } else {
            $("." + className).removeClass("display-none");
        }
    });
    //定期出力実行履歴レイヤフォーム：ダウンロード
    $(document).on("click", ".csv-download-button", function () {
        $(downloadFileForm.shoriId).val($(this).find(".shori-id").val());
        downloadFileForm.submit();
    });

    //▲▲▲ Tbf200, Tbf201, Tbf202で全て同じ ▲▲▲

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
    $("#targetrangekubun-" + aspit.loadCookie("targetRangeKubun", 2)).prop("checked", true);

    if (vResetFlg) {
        //対象データ変更時処理呼び出し
        asOnChangeDataKubun();
    } else {
        //初回はDLパターン情報リストの取得が先
        asGetTargetDataInfo(aspit.getFormData());
    }
}

/**
 * セレクトボックス初期化処理
 */
function initializeSelectbox() {
    //セレクトボックスクリア
    $("#kigyo, #tenpo, #busho, #kanriKubun1, #kanriKubun2, #kanriKubun3").empty();
    //セレクトボックス初期化処理
    // 企業 -> 店舗 -> 部署
    //      -> 管理区分1
    //      -> 管理区分2
    //      -> 管理区分3
    //      -> 企業変更時処理
    dfd_kigyo()
        .then(() => jQuery.when(
                dfd_tenpo().then(dfd_busho),
                dfd_kanriKubun1(),
                dfd_kanriKubun2(),
                dfd_kanriKubun3(),
                () => {
                    if ($("#kigyo").length) {
                        asOnChangeKigyo();
                    }
                }
            )
        )
        .fail(() => {
            asShowCriticalErrorMessage(CODE_DB_ERROR);
        })
        .always(aspit.closeLoadingWait());
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 */
function afConfirmForPageClosing() { // jshint ignore:line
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
    //出力履歴を閉じる(再表示させない)ための制御
    $("#downloadLayerClose").val("1");
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数

/**
 * 致命的エラーの表示処理。
 *
 * @param vCode エラーコード。
 */
function asShowCriticalErrorMessage(vCode) {
    //各種ボタンを無効化してメッセージを表示する
    $("#commandInsertNewData, #actionToggleCriteria, #criteriaArea, #requestAdditionContainer").addClass("display-none");
    asShowMainMessage(getAspitMessage(vCode));
}

/**
 * ダウンロードパターンのパターンコード取得。
 *
 * @param {string} dataKubun 対象データの区分値
 */
function getDownloadPatternCode(dataKubun) {
    let $downloadPattern;
    switch (dataKubun) {
        case DATA_KUBUN_KINTAI: //対象データ：勤怠実績
            $downloadPattern = $("#downloadPatternKin");
            break;
        case DATA_KUBUN_PAID_HOLIDAY_MNG:// 対象データ：有休管理表情報
            $downloadPattern = $("#downloadPatternPaidHolidayMng");
            break;
        case DATA_KUBUN_PAID_HOLIDAY_HST:// 対象データ：有休管理表情報
            $downloadPattern = $("#downloadPatternPaidHolidayHst");
            break;
        default:// 対象データ：従業員情報、従業員履歴
            $downloadPattern = $("#downloadPatternEmp");
            break;
    }
    return $downloadPattern.val().substring(0, 4) - 0;
}

/**
 * 対象データの変更時処理。
 *
 */
function asOnChangeDataKubun() {
    asSetCriteria(false);
    asChangeDataKubun();
    initializeSelectbox();
}

/**
 * ダウンロードパターンセレクト変更時処理
 */
function asOnChangeDownloadPattern() {
    asOnChangeEmployeeCodeForDataKubun5();
    asSetCriteria(true);
    asChangeDownloadPattern();
}

/**
 * 対象データの変更時処理。
 *
 */
function asChangeDataKubun() {

    // 対象データの取得
    const dataKubun = $(searchForm.dataKubun).filter(":checked").val();

    //ダウンロードパターンの表示制御
    const $downloadFileNameLabel = $("#downloadFileNameLabel");
    $("#downloadPatternEmp, #downloadPatternKin, #downloadPatternPaidHolidayMng, #downloadPatternPaidHolidayHst").addClass("display-none");

    switch (dataKubun) {
        case DATA_KUBUN_KINTAI: // 勤怠実績
            const $downloadPatternKin = $("#downloadPatternKin");
            $downloadPatternKin.removeClass("display-none");
            $downloadFileNameLabel.text($downloadPatternKin.children(":selected").text());
            break;
        case DATA_KUBUN_PAID_HOLIDAY_MNG: //有休管理表情報
            $("#downloadPatternPaidHolidayMng").removeClass("display-none");
            $downloadFileNameLabel.text("有休管理表情報");
            break;
        case DATA_KUBUN_PAID_HOLIDAY_HST: //有休履歴一覧情報
            $("#downloadPatternPaidHolidayHst").removeClass("display-none");
            $downloadFileNameLabel.text("有休履歴一覧情報");
            break;
        default: //２：従業員情報,３：従業員履歴
            $("#downloadPatternEmp").removeClass("display-none");
            $downloadFileNameLabel.text("従業員情報");
            break;
    }
    //ダウンロードパターンの変更時処理を呼び、DLファイル名・表示対象データ・部署名・勤怠実績なし・DL対象の表示制御を行う
    asChangeDownloadPattern();

    // 検索条件,対象期間の表示制御
    // ■　検索条件
    const $targetRangeKubunRadioArea = $("#targetRangeKubun_radioArea");
    const $targetRangeKubun = $("#targetRangeKubun_radioArea input[name=targetRangeKubun]");
    const $targetRangeKubunLabelDate = $("#targetRangeKubun_labelDate");
    //　■　対象期間
    const $tr_notNendo = $("#criteriaTable .tr_notNendo");
    const $targetDateRangeRadioArea = $("#targetDateRange_radioArea");
    const $targetDateRange = $("#targetDateRange_radioArea input[name=targetDateRange]");
    const $targetDateRangeLabelRange = $("#targetDateRange_labelRange");
    const $imgTargetDateCalender = $("#img_targetDateFrom_calender, #img_targetDateTo_calender");
    const $imgTargetDateCalenderOff = $("#img_targetDateFrom_calender_off, #img_targetDateTo_calender_off");

    if (dataKubun === DATA_KUBUN_PAID_HOLIDAY_MNG) {
        // 有休管理表情報の場合：年度固定（通常の月度・日付などを非表示）
        // ・検索条件：年度以外を非表示・ラジオボタンを編集不可
        $("#targetRangeKubun_radioArea, #targetRangeKubun_labelDate").addClass("display-none");
        $targetRangeKubun.prop("disabled", true);
        // ・対象期間：年度以外を非表示・セレクトボックスなどを編集不可
        $tr_notNendo.addClass("display-none");
        $tr_notNendo.find("input, select").prop("disabled", true);
        // ・検索条件：年度を表示
        $("#targetRangeKubun_labelNendo").removeClass("display-none");
        // ・対象期間：年度を表示・セレクトボックスを編集可にする
        $("#tr_Nendo").removeClass("display-none");
        $("#nendo").prop("disabled", false);
    } else {
        // 年度を非表示にし、編集不可にする
        // ・検索条件：年度を非表示
        $("#targetRangeKubun_labelNendo").addClass("display-none");
        // ・対象期間：年度を非表示・セレクトボックスを編集不可にする
        $("#tr_Nendo").addClass("display-none");
        $("#nendo").prop("disabled", true);
        // ・検索条件：どれを表示するか、後続処理で判断
        // ・対象期間：ひとまず、年度以外を表示・編集可否は後続処理で判断
        $tr_notNendo.removeClass("display-none");

        switch (dataKubun) {
            case DATA_KUBUN_EMPLOYEE_INFO:
                // 従業員情報の場合：検索条件＆対象期間は編集不可。対象期間の表示はラジオボタンを表示
                // ・検索条件：日付ラベルを非表示、ラジオボタンを表示、ラジオボタンを編集不可
                $targetRangeKubunLabelDate.addClass("display-none");
                $targetRangeKubunRadioArea.removeClass("display-none");
                $targetRangeKubun.prop("disabled", true);
                // ・対象期間：ラジオボタン、セレクトボックスを編集不可にする
                $tr_notNendo.find("input, select").prop("disabled", true);
                $imgTargetDateCalender.addClass("display-none");
                $imgTargetDateCalenderOff.removeClass("display-none");
                break;
            case DATA_KUBUN_PAID_HOLIDAY_HST:
                // 有休履歴一覧情報の場合：日付固定・範囲指定固定
                // ・検索条件：ラジオボタンを非表示、ラジオボタンを日付固定、日付ラベルを表示
                $targetRangeKubunRadioArea.addClass("display-none");
                $targetRangeKubun.val(["2"]).prop("disabled", true);
                $targetRangeKubunLabelDate.removeClass("display-none");
                // ・対象期間：ラジオボタンを非表示、ラジオボタンを範囲指定固定、範囲指定ラベルを表示
                $targetDateRangeRadioArea.addClass("display-none");
                $targetDateRange.val(["2"]).prop("disabled", true);
                $targetDateRangeLabelRange.removeClass("display-none");
                // ・セレクトボックス対象期間：編集可
                $tr_notNendo.find("input, select").prop("disabled", false);
                $imgTargetDateCalender.removeClass("display-none");
                $imgTargetDateCalenderOff.addClass("display-none");
                // 検索条件変更時処理
                asChangeTargetRangeKubun("2");
                // 対象期間変更時処理
                asChangeTargetDateRange("2");
                break;
            default:
                // その他（勤怠実績／従業員履歴）の場合：ラジオボタンを表示
                // ・検索条件：日付ラベルを非表示、ラジオボタンを表示、ラジオボタンを編集可
                $targetRangeKubunLabelDate.addClass("display-none");
                $targetRangeKubunRadioArea.removeClass("display-none");
                $targetRangeKubun.prop("disabled", false);
                // ・対象期間：範囲指定ラベルを非表示、ラジオボタンを表示、セレクトボックス・ラジオボタンを編集可
                $targetDateRangeLabelRange.addClass("display-none");
                $targetDateRangeRadioArea.removeClass("display-none");
                $tr_notNendo.find("input, select").prop("disabled", false);
                $imgTargetDateCalender.removeClass("display-none");
                $imgTargetDateCalenderOff.addClass("display-none");
                // 検索条件変更時処理
                asChangeTargetRangeKubun();
                // 対象期間変更時処理
                asChangeTargetDateRange();
                break;
        }
    }

    const $hideForKubun5 = $("#criteriaTable tr.hide-for-kubun-5");
    const $showForKubun5 = $("#criteriaTable tr.show-for-kubun-5");
    if (dataKubun === DATA_KUBUN_PAID_HOLIDAY_HST) {
        // 有休履歴一覧情報の場合：従業員を単一指定（必須）として他を非表示にする
        // ・店舗名、従業員区分、退職者、管理区分、従業員コード、氏名：非表示＆編集不可
        $hideForKubun5.addClass("display-none");
        $hideForKubun5.find("input, select").prop("disabled", true);
        // ・従業員コード（検索）：表示＆編集可
        $showForKubun5.removeClass("display-none");
        $showForKubun5.find("input, select").prop("disabled", false);
    } else {
        // 有休履歴一覧情報でない場合は、基本的に逆
        // ・店舗名、従業員区分、退職者、管理区分、従業員コード、氏名：表示＆編集可
        $hideForKubun5.removeClass("display-none");
        $hideForKubun5.find("input, select").prop("disabled", false);
        // ・従業員コード（検索）：非表示＆編集不可
        $showForKubun5.addClass("display-none");
        $showForKubun5.find("input, select").prop("disabled", true);
        // ・従業員コード(指定方法)変更時処理
        asChangeEmployeeCodeMethod();
    }
    // 有休取得状況の表示制御
    if (dataKubun === DATA_KUBUN_PAID_HOLIDAY_MNG) {
        // 有休管理表情報の場合：表示、編集可（選択された「年度」が当年度の場合のみ）
        $("#tr_filterUnused").removeClass("display-none");
        $("#filterUnused").prop("disabled", +$("#nendo").val() !== SYSTEM_NENDO);
    } else {
        // 有休管理表情報でない場合は逆：非表示、編集不可
        $("#tr_filterUnused").addClass("display-none");
        $("#filterUnused").prop("disabled", true);
    }
}

/**
 * 検索条件の変更時処理。
 *
 * @param {string} targetRangeKubun 検索条件の選択値・省略時は画面から取得する
 */
function asChangeTargetRangeKubun(targetRangeKubun) {
    const xTargetRangeKubun = targetRangeKubun ? targetRangeKubun : $(searchForm.targetRangeKubun).filter(":checked").val();
    var $targetDateFromArea = $("#targetDateFromArea");
    var $targetDateToArea = $("#targetDateToArea");
    var $targetYmFromArea = $("#targetYmFromArea");
    var $targetYmToArea = $("#targetYmToArea");
    var targetDateSingle = "#targetdaterange-1"; //※警告回避の為別変数に取り出し
    var $parent = $(targetDateSingle).parent();
    var parentHtml = $parent.html();
    var tempTargetDateRange = $(searchForm.targetDateRange).filter(":checked").val();
    switch (xTargetRangeKubun) {
        case "1":
            //月度
            $targetDateFromArea.addClass("display-none");
            $targetDateToArea.addClass("display-none");
            $targetYmFromArea.removeClass("display-none");
            $targetYmToArea.removeClass("display-none");
            $parent.html(parentHtml.replace("単日", "単月"));
            break;
        case "2":
            //日付
            $targetDateFromArea.removeClass("display-none");
            $targetDateToArea.removeClass("display-none");
            $targetYmFromArea.addClass("display-none");
            $targetYmToArea.addClass("display-none");
            $parent.html(parentHtml.replace("単月", "単日"));
            dateTargetDateFrom.setWeekName();
            dateTargetDateTo.setWeekName();
            break;
    }
    $("#targetdaterange-" + tempTargetDateRange).prop("checked", true);
}

/**
 * 対象期間の変更時処理。
 *
 * @param {string} targetDateRange 対象期間の選択値・省略時は画面から取得する
 */
function asChangeTargetDateRange(targetDateRange) {
    if ($(searchForm.dataKubun).filter(":checked").val() === "2") {
        //対象データ＝２:従業員情報の場合は何もしない
        return;
    }
    const xTargetDateRange = targetDateRange ? targetDateRange : $(searchForm.targetDateRange).filter(":checked").val();
    var $targetDateTo_Y = $("#targetDateTo_Y");
    var $targetDateTo_M = $("#targetDateTo_M");
    var $targetDateTo_D = $("#targetDateTo_D");
    var $img_targetDateTo_calender = $("#img_targetDateTo_calender");
    var $img_targetDateTo_calender_off = $("#img_targetDateTo_calender_off");
    var $targetYmTo_Y = $("#targetYmTo_Y");
    var $targetYmTo_M = $("#targetYmTo_M");

    switch (xTargetDateRange) {
        case "1":
            //単日(月)指定
            $targetDateTo_Y.prop("disabled", true);
            $targetDateTo_M.prop("disabled", true);
            $targetDateTo_D.prop("disabled", true);
            $img_targetDateTo_calender.addClass("display-none");
            $img_targetDateTo_calender_off.removeClass("display-none");
            $targetYmTo_Y.prop("disabled", true);
            $targetYmTo_M.prop("disabled", true);
            dateTargetDateFrom = aspit.getDateObj("targetDateFrom", "対象期間");
            break;
        case "2"://範囲指定
            $targetDateTo_Y.prop("disabled", false);
            $targetDateTo_M.prop("disabled", false);
            $targetDateTo_D.prop("disabled", false);
            $img_targetDateTo_calender.removeClass("display-none");
            $img_targetDateTo_calender_off.addClass("display-none");
            $targetYmTo_Y.prop("disabled", false);
            $targetYmTo_M.prop("disabled", false);
            dateTargetDateFrom = aspit.getDateObj("targetDateFrom", "対象期間(From)");
            break;
    }
}

/**
 * 企業セレクト変更時処理
 */
function asOnChangeKigyo() {
    $("#employeeCode").val("");
    $("#displayEmployeeName").text("");
}

/**
 * 従業員コード(対象データ=5：有休履歴一覧情報)の変更時処理。
 *
 */
function asOnChangeEmployeeCodeForDataKubun5() {
    $("#displayEmployeeName").text("");
}

/**
 * 従業員コード(指定方法)の変更時処理。
 *
 */
function asChangeEmployeeCodeMethod() {
    var $employeeCodeTo = $("#employeeCode_To");

    switch ($(searchForm.employeeCode_Method).filter(":checked").val()) {
        case "1":
            //値指定
            $employeeCodeTo.val("");
            $employeeCodeTo.prop("disabled", true);
            break;
        case "4":
            //範囲指定
            $employeeCodeTo.prop("disabled", false);
            break;
    }
}

/**
 * DL対象の変更時処理。
 *
 */
function asChangeDownloadTarget() {
    var $downloadTarget_error = $("#dlTarget_Error");
    var $downloadTarget_modify = $("#dlTarget_Modify");
    var $downloadTarget_dakoku = $("#dlTarget_NotExistDakoku");

    switch ($(searchForm.dlTarget).filter(":checked").val()) {
        case "0":
            //全て
            $downloadTarget_error.prop("disabled", true);
            $downloadTarget_modify.prop("disabled", true);
            $downloadTarget_dakoku.prop("disabled", true);
            break;
        case "1":
            //絞り込む
            $downloadTarget_error.prop("disabled", false);
            $downloadTarget_modify.prop("disabled", false);
            $downloadTarget_dakoku.prop("disabled", false);
            break;
    }
}

/**
 * DLパターンの変更時処理。
 *
 */
function asChangeDownloadPattern() {
    var $displayTenpoKubunArea = $("#displayTenpoKubunArea");
    var $displayTenpoKubunText = $("#displayTenpoKubunText");
    const $trBusho = $("#tr_busho");
    var $tr_downloadTarget = $(".tr_downloadTarget");
    var $hidDownloadTarget = $("#hidDownloadTarget");
    var $outputNoWork = $("#tr_outputNoWork");

    // 対象データにより対応するダウンロードパターンセレクタからパターンコードを取得
    // DLファイル名の表示制御
    const xDataKubun = $(searchForm.dataKubun).filter(":checked").val();
    let $downloadPattern;
    let $downloadPatternHid;
    switch (xDataKubun) {
        case "1": //対象データ：勤怠実績
            $downloadPattern = $("#downloadPatternKin");
            $downloadPatternHid = $("#downloadPatternKinHid");
            break;
        case "4":// 対象データ：有休管理表情報
            $downloadPattern = $("#downloadPatternPaidHolidayMng");
            $downloadPatternHid = $("#downloadPatternPaidHolidayMngHid");
            break;
        case "5":// 対象データ：有休管理表情報
            $downloadPattern = $("#downloadPatternPaidHolidayHst");
            $downloadPatternHid = $("#downloadPatternPaidHolidayHstHid");
            break;
        default:// 対象データ：従業員情報、従業員履歴
            $downloadPattern = $("#downloadPatternEmp");
            $downloadPatternHid = $("#downloadPatternEmpHid");
            break;
    }
    const xKintaiPattern = $downloadPattern.val().substring(4, 6) - 0;
    $downloadPatternHid.val($downloadPattern.val());
    $("#downloadFileNameLabel").text($downloadPatternHid.children(":selected").text());

    // 表示対象データの表示切替
    switch (xKintaiPattern) {
        case 2:// 勤怠パターン：勤怠実績_勤怠集計
        case 3:// 勤怠パターン：勤怠実績_勤怠集計_年月
        case 7:// 勤怠パターン：勤怠実績_勤怠集計_六適用区分
        case 8:// 勤怠パターン：勤怠実績_勤怠集計_六適用区分まとめ
        case 9:// 勤怠パターン：勤怠実績_勤怠集計_算出残業時間
        case 11:// 勤怠パターン：勤怠実績_勤怠集計_六適用区分変換まとめ
        case 12:// 勤怠パターン：有休管理表情報
        case 13:// 勤怠パターン：有休履歴一覧情報
            // 「現在の所属店舗」固定
            $displayTenpoKubunArea.addClass("display-none");
            $displayTenpoKubunText.removeClass("display-none");
            break;
        default:
            $displayTenpoKubunArea.removeClass("display-none");
            $displayTenpoKubunText.addClass("display-none");
            break;
    }

    // 部署名の表示・非表示、活性・非活性切替
    switch (xKintaiPattern) {
        case 10:// 勤怠パターン：勤怠_応援店舗別集計 → 表示＆非活性
            $trBusho.removeClass("display-none");
            $trBusho.find("select").prop("disabled", true);
            break;
        case 13:// 勤怠パターン：有休履歴一覧情報 → 非表示＆非活性
            $trBusho.addClass("display-none");
            $trBusho.find("select").prop("disabled", true);
            break;
        default:// 勤怠パターン：その他 → 表示＆活性
            $trBusho.removeClass("display-none");
            $trBusho.find("select").prop("disabled", false);
            break;
    }

    // 勤怠実績なしの表示切替
    switch (xKintaiPattern) {
        case 1:// 勤怠パターン：勤怠
        case 6:// 勤怠パターン：勤怠_乖離時間
        case 10:// 勤怠パターン：勤怠_応援店舗別集計
            $outputNoWork.removeClass("display-none");
            break;
        default:
            $outputNoWork.addClass("display-none");
            break;
    }

    //DL対象の表示切替
    if (xKintaiPattern === 1 || xKintaiPattern === 6) {
        //勤怠ﾊﾟﾀｰﾝが勤怠、勤怠_乖離時間の場合は、DL対象を表示
        $tr_downloadTarget.removeClass("display-none");
        $hidDownloadTarget.val("1");
        asChangeDownloadTarget();
    } else {
        $tr_downloadTarget.addClass("display-none");
        $hidDownloadTarget.val("0");
    }
}

/**
 * ダウンロード(実行履歴)ボタン押下時処理。
 *
 * @param vOutputType 出力タイプ(1:ダウンロード、2:ダウンロード実行履歴)
 */
function asOnClickDownload(vOutputType) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (vOutputType === OUTPUT_TYPE_DOWNLOAD) {
        //入力検索条件を検証する
        if (!afValidateSearchForm()) {
            return;
        }
        //クッキー値保存
        aspit.saveCookie("targetRangeKubun", $("input[name=targetRangeKubun]:checked").val());
    }

    //ダウンロードパターン
    let $downloadPattern;
    switch ($(searchForm.dataKubun).filter(":checked").val()) {
        case "1":// 対象データ：勤怠実績
            $downloadPattern = $("#downloadPatternKin");
            break;
        case "4":// 対象データ：有休管理表情報
            $downloadPattern = $("#downloadPatternPaidHolidayMng");
            break;
        case "5":// 対象データ：有休履歴一覧情報
            $downloadPattern = $("#downloadPatternPaidHolidayHst");
            break;
        default:// 対象データ：従業員情報、従業員履歴
            $downloadPattern = $("#downloadPatternEmp");
            break;
    }
    const xDownloadPatternName = $downloadPattern.children(":selected").text();
    //企業CD
    const $kigyoCode = $("#kigyo");
    const xKigyoName = ($kigyoCode.length) ? $kigyoCode.children(":selected").text() : "";
    //マージデータ
    const xMergeData = [
        {"name": "downloadPatternName", "value": xDownloadPatternName},
        {"name": "downloadFileNameLabel", "value": $("#downloadFileNameLabel").html()},
        {"name": "kigyoName", "value": xKigyoName}
    ];

    //処理IDをクリア
    $(searchForm.shoriId).val("");
    //出力履歴を閉じない(再表示させる)ための制御
    $("#downloadLayerClose").val("0");
    //初回の再表示は通常よりも早く行うための制御
    $("#downloadLayerFirst").val("1");
    //リトライカウントをクリア
    $("#retryCount").val("0");
    //レイヤ表示処理
    as_openDownloadHistoryLayer(aspit.getFormData(searchForm, xMergeData, null), vOutputType);
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateSearchForm() {
    var xKintaiPattern;
    var xKintaiSummaryFlag;
    var $targetYmFrom_Y = $("#targetYmFrom_Y");
    var $targetYmFrom_M = $("#targetYmFrom_M");
    var $targetYmTo_Y = $("#targetYmTo_Y");
    var $targetYmTo_M = $("#targetYmTo_M");
    var $kigyoCode = $("#kigyo");
    var $employeeCodeFrom = $("#employeeCode_From");
    var $employeeCodeTo = $("#employeeCode_To");
    const $employeeCode = $("#employeeCode");
    var $employeeName = $("#employeeName");
    var $downloadFileName = $("#downloadFileName");
    var $downloadPattern;

    //ダウンロードパターンの選択必須チェック
    const dataKubun = $(searchForm.dataKubun).filter(":checked").val();
    switch (dataKubun) {
        case DATA_KUBUN_KINTAI: //対象データ：勤怠実績
            $downloadPattern = $("#downloadPatternKin");
            break;
        case DATA_KUBUN_PAID_HOLIDAY_MNG: //対象データ：有休管理表情報
            $downloadPattern = $("#downloadPatternPaidHolidayMng");
            break;
        case DATA_KUBUN_PAID_HOLIDAY_HST: //対象データ：有休履歴一覧情報
            $downloadPattern = $("#downloadPatternPaidHolidayHst");
            break;
        default: //対象データ：従業員情報、従業員履歴
            $downloadPattern = $("#downloadPatternEmp");
            break;
    }
    if ($downloadPattern.children(":selected").val() === "0") {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "ダウンロードパターン"));
        $downloadPattern.focus();
        return false;
    }
    //ダウンロードファイル名：最大長チェック
    if (!aspit.validateFileName($downloadFileName, "ダウンロードファイル名", 50)) {
        return false;
    }
    if ($("#downloadFileNameLabel").text() === "") {
        //ダウンロードファイル名：必須チェック
        if (!aspit.validateNotEmpty($downloadFileName, "ダウンロードファイル名")) {
            return false;
        }
    }

    //検索条件チェック(対象Viewテーブル名に「勤怠集計」を含む場合は、月度選択のみ可能)
    const downloadPattern = $downloadPattern.val();
    xKintaiPattern = downloadPattern.substring(4, 6) - 0;
    switch (dataKubun) {
        case DATA_KUBUN_PAID_HOLIDAY_MNG: //対象データ：有休管理表情報
        case DATA_KUBUN_PAID_HOLIDAY_HST: //対象データ：有休履歴一覧情報
            xKintaiSummaryFlag = 0;
            break;
        case DATA_KUBUN_KINTAI: //対象データ：勤怠実績
            xKintaiSummaryFlag = $("#kintaiSummaryFlagKin_" + downloadPattern).val();
            break;
        default: //対象データ：従業員情報、従業員履歴
            xKintaiSummaryFlag = $("#kintaiSummaryFlagEmp_" + downloadPattern).val();
            break;
    }
    if (xKintaiSummaryFlag === "1") {
        if ($(searchForm.targetRangeKubun).filter(":checked").val() !== "1") {
            alert("月度単位のデータの為、検索条件は月度を選択してください。");
            $(searchForm.targetRangeKubun).focus();
            return false;
        }
    }

    //対象日付チェック(従業員情報、有休管理表情報 以外の場合のみ行う)
    if (dataKubun !== DATA_KUBUN_EMPLOYEE_INFO && dataKubun !== DATA_KUBUN_PAID_HOLIDAY_MNG) {
        //対象日付From
        switch ($(searchForm.targetRangeKubun).filter(":checked").val()) {
            case "1": //月度
                //数値チェック
                if (!aspit.validateNumericCode1($targetYmFrom_Y, "対象期間", 4)) {
                    return false;
                }
                //桁数チェック
                if ($targetYmFrom_Y.val() - 0 < 1000) {
                    alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "対象期間"));
                    $targetYmFrom_Y.focus();
                    return false;
                }
                //月度かつFC店舗設定=0の場合、企業選択は必須
                if ($("#hidRequireKigyoFlg").val() === "1") {
                    if ($kigyoCode.val() === "0") {
                        alert("月度を選択する場合は企業を選択してください。");
                        $kigyoCode.focus();
                        return false;
                    }
                }
                break;
            case "2": //日付
                //妥当性チェック
                if (!aspit.validateDateByPrefix("targetDateFrom", "対象期間")) {
                    return false;
                }
                break;
        }

        //範囲指定の場合は対象日付Toと大小もチェック
        if ($(searchForm.targetDateRange).filter(":checked").val() === "2") {
            switch ($(searchForm.targetRangeKubun).filter(":checked").val()) {
                case "1": //月度
                    //数値チェック
                    if (!aspit.validateNumericCode1($targetYmTo_Y, "対象期間", 4)) {
                        return false;
                    }
                    //桁数チェック
                    if ($targetYmTo_Y.val() - 0 < 1000) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "対象期間"));
                        $targetYmTo_Y.focus();
                        return false;
                    }
                    //大小チェック
                    if ($targetYmFrom_Y.val() + $targetYmFrom_M.val() > $targetYmTo_Y.val() + $targetYmTo_M.val()) {
                        alert(getAspitMessage(CODE_VALIDATE_REVERSE_DATE, "対象期間"));
                        $targetYmFrom_Y.focus();
                        return false;
                    }
                    break;
                case "2": //日付
                    //妥当性チェック
                    if (!aspit.validateDateByPrefix("targetDateTo", "対象期間")) {
                        return false;
                    }
                    //大小チェック
                    if (!aspit.validateCompareDateByPrefix("targetDateFrom", "targetDateTo", "対象期間")) {
                        return false;
                    }
                    break;
            }
        }
    }
    //企業セレクト未選択チェック
    if (dataKubun === DATA_KUBUN_PAID_HOLIDAY_HST) {
        //有休履歴一覧情報の場合、必須チェック（「全ての企業」を許容しない）
        if ($kigyoCode.length) {
            if (!aspit.validateSelected($kigyoCode, "企業名(R)")) {
                return false;
            }
        }
    } else {
        //店舗セレクト未選択チェック
        const $tenpo = $("#tenpo");
        if ($tenpo.length) {
            if (!aspit.validateSelected($tenpo, "店舗", [])) {
                return false;
            }
        }
        //部署セレクト未選択チェック
        const $busho = $("#busho");
        if ($busho.length) {
            if (!aspit.validateSelected($busho, "部署", [])) {
                return false;
            }
        }
    }

    if (dataKubun !== DATA_KUBUN_PAID_HOLIDAY_HST) {
        // 有休履歴一覧情報以外の場合
        //従業員区分チェック
        if (!$(searchForm.employeeKubun_Shain).filter(":checked").val() && !$(searchForm.employeeKubun_Part).filter(":checked").val() && !$(searchForm.employeeKubun_Arbeit).filter(":checked").val()) {
            alert("従業員区分が未選択です");
            $(searchForm.employeeKubun_Shain).focus();
            return false;
        }
    }
    //従業員CD
    if (dataKubun === DATA_KUBUN_PAID_HOLIDAY_HST) {
        //有休履歴一覧情報の場合、必須チェック
        if (!aspit.validateNotEmpty($employeeCode, "従業員コード")) {
            return false;
        }
        //数値チェック(8,0)
        if (!aspit.validateNumericCode1($employeeCode, "従業員コード", 8)) {
            return false;
        }
    } else {
        //数値チェック(8,0)
        if (!aspit.validateNumericCode1($employeeCodeFrom, "従業員コード(From)", 8)) {
            return false;
        }
        if (!aspit.validateNumericCode1($employeeCodeTo, "従業員コード(To)", 8)) {
            return false;
        }
        //大小比較チェック
        if (!aspit.validateCompareNumeric($employeeCodeFrom, $employeeCodeTo, "従業員コード")) {
            return false;
        }
    }
    //氏名：最大長チェック
    if (!aspit.validateMaxLength($employeeName, "氏名", 20)) {
        return false;
    }
    //ダウンロード対象チェック
    if ((xKintaiPattern === 1 || xKintaiPattern === 6) && $(searchForm.dlTarget).filter(":checked").val() === "1") {
        if (!$(searchForm.dlTarget_Error).filter(":checked").val() && !$(searchForm.dlTarget_Modify).filter(":checked").val() && !$(searchForm.dlTarget_NotExistDakoku).filter(":checked").val()) {
            alert("ダウンロード対象の絞り込み項目が未選択です");
            $(searchForm.dlTarget_Error).focus();
            return false;
        }
    }

    //チェックOK
    return true;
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
 *
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

//endregion

//region loadLayerDownloadHistory用の関数

/**
 * ダウンロード実行履歴レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vOutputType 出力タイプ(1:ダウンロード、2:ダウンロード実行履歴)
 */
function as_openDownloadHistoryLayer(vData, vOutputType) {
    if ($("#downloadLayerClose").val() === "1") {
        return;
    }
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    if (vOutputType === OUTPUT_TYPE_DOWNLOAD) {
        asHideMainMessage();
        $("#resultContainer").empty().hide();
    }
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_openDownloadHistoryLayer"
        , url: URL_LOAD_LAYER_DOWNLOAD_HISTORY
        , data: vData
        , success: function () {
            asInitializeDownloadHistoryLayer(vOutputType, "0");
            if (vOutputType === OUTPUT_TYPE_DOWNLOAD) {
                as_insertDownLoadLog(vData, vOutputType);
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
 * ダウンロード実行履歴レイヤ表示処理。(EXE実行完了後の最後の再表示)
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vOutputType 出力タイプ(1:ダウンロード、2:ダウンロード実行履歴)
 */
function as_openDownloadHistoryLayer_last(vData, vOutputType) {
    if ($("#downloadLayerClose").val() === "1") {
        return;
    }
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_openDownloadHistoryLayer_last"
        , url: URL_LOAD_LAYER_DOWNLOAD_HISTORY
        , data: vData
        , success: function () {
            asInitializeDownloadHistoryLayer(vOutputType, "1");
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
 * ダウンロード実行履歴レイヤ初期化処理。
 *
 * @param vOutputType 出力タイプ(1:ダウンロード、2:ダウンロード実行履歴)
 * @param vLastFlg 最後の表示(バッチ処理終了)かどうか
 */
function asInitializeDownloadHistoryLayer(vOutputType, vLastFlg) {
    var $resultCodeLoadLayerDownloadHistory = $("#resultCode_loadLayerDownloadHistory");
    switch ($resultCodeLoadLayerDownloadHistory.val() - 0) {
        case CODE_SUCCESSFUL:
            if (vOutputType === OUTPUT_TYPE_DOWNLOAD && vLastFlg === "0") {
                //最後の表示(バッチ処理終了)でなければメッセージ表示
                $("#downloadMessage").removeClass("display-none");
            }
            $("#periodMessage").removeClass("display-none");
            aspit.openLayer(1);
            break;
        case CODE_NO_RECORD:
            aspit.openLayer(1);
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
 * 登録処理(ダウンロード)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vOutputType 出力タイプ(1:ダウンロード、2:ダウンロード実行履歴)
 */
function as_insertDownLoadLog(vData, vOutputType) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_insertDownLoadLog"
        , url: URL_INSERT_DOWN_LOAD_LOG
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {string} shoriId
             * @property {string} batchId
             */
            if (json.resultMessage !== "") {
                aspit.closeLayer(1);
                asShowMainMessage(json.resultMessage);
            } else {
                $(searchForm.shoriId).val(json.shoriId);
                $("#batchId").val(json.batchId);
                window.setTimeout(function () {
                    var xMergeData = [
                        {"name": "shoriId", "value": json.shoriId}
                    ];
                    as_updateCheckDownLoadLog(aspit.getFormData(searchForm, xMergeData, null), vOutputType);
                }, 1000);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            aspit.closeLayer(1);
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 処理ステータス更新チェック処理(ダウンロード)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vOutputType 出力タイプ(1:ダウンロード、2:ダウンロード実行履歴)
 */
function as_updateCheckDownLoadLog(vData, vOutputType) {
    var $downloadLayerClose = $("#downloadLayerClose");
    var $downloadLayerFirst = $("#downloadLayerFirst");
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateCheckDownLoadLog"
        , url: URL_WAIT_BATCH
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
                            as_updateCheckDownLoadLog(vData, vOutputType);
                        }, 1000);
                    }
                }
                //出力履歴を閉じる(再表示させない)ための制御
                $downloadLayerClose.val("1");
                aspit.closeLayer(1);
                asShowMainMessage(json.resultMessage);
            } else if (json.resultCode === 0) {
                var waitTime;
                if ($downloadLayerFirst.val() === "1") {
                    waitTime = 500;
                } else {
                    waitTime = 60000;
                }
                if ($downloadLayerClose.val() === "0") {
                    if (json.isRedisplay) {
                        setTimeout(function () {
                            as_openDownloadHistoryLayer(vData, vOutputType);
                        }, waitTime);
                    } else {
                        setTimeout(function () {
                            as_openDownloadHistoryLayer_last(vData, vOutputType);
                        }, waitTime);
                    }
                }
                $downloadLayerFirst.val("0");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            aspit.closeLayer(1);
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadLayerPeriodicOutputHistory用の関数

//▼▼▼ Tbf200, Tbf201, Tbf202で全て同じ ▼▼▼

/**
 * 定期出力実行履歴ボタン押下時処理。
 *
 */
function asOnClickPeriodicOutputHistory() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示処理
    as_openPeriodicOutputHistoryLayer(aspit.getFormData(null, null, null));
}

/**
 * 定期出力実行履歴レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_openPeriodicOutputHistoryLayer(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    $("#layerLevel1Container").empty();
    //メッセージをクリア
    asHidePeriodicOutputHistoryMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_openPeriodicOutputHistoryLayer"
        , url: URL_LOAD_LAYER_PERIODIC_OUTPUT_HISTORY
        , data: vData
        , success: function () {
            aspit.openLayer(xLayerLevel);
            switch ($("#resultCode_loadLayerPeriodicOutputHistory").val() - 0) {
                case CODE_SUCCESSFUL:
                    break;
                case CODE_NO_RECORD:
                    asShowPeriodicOutputHistoryMessage("定期出力実行履歴はありません。");
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowPeriodicOutputHistoryMessage(getAspitMessage(CODE_SQL_TIMEOUT));
                    break;
                default: //CODE_DB_ERROR
                    asShowPeriodicOutputHistoryMessage(getAspitMessage(CODE_DB_ERROR));
                    break;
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
 * 定期出力実行履歴レイヤのメッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.2.5   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 吉村み
 */
function asShowPeriodicOutputHistoryMessage(vMessage) {
    $("#messageText_loadLayerPeriodicOutputHistory").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerPeriodicOutputHistory").removeClass("display-none");
}

/**
 * 定期出力実行履歴レイヤのメッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.2.5   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 吉村み
 */
function asHidePeriodicOutputHistoryMessage() {
    $("#messageText_loadLayerPeriodicOutputHistory").empty();
    $("#messageContainer_loadLayerPeriodicOutputHistory").addClass("display-none");
}

//▲▲▲ Tbf200, Tbf201, Tbf202で全て同じ ▲▲▲

//endregion

/**
 * DLパターン情報リストの取得処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asGetTargetDataInfo(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    //Ajax呼び出し
    aspit.ajaxJSON({
        selector: "#layerLevel1Container"
        , name: "asGetTargetDataInfo"
        , url: URL_GET_TARGET_DATA_INFO
        , data: vData
        , success: function (jsonData) {
            dlPatternDataList = jsonData["dlPatternDataList"];
            // 対象データ変更時処理
            asOnChangeDataKubun();
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 対象データとパターンCDに応じた抽出条件セット処理。
 *
 * @param vBoolean セレクトボックスの値を...True：セットする ／ False：セットしない
 */
function asSetCriteria(vBoolean) {
    var dataKubun = $(searchForm.dataKubun).filter(":checked").val();
    let $downloadPattern;
    switch (dataKubun) {
        case DATA_KUBUN_KINTAI: //対象データ：勤怠実績
            $downloadPattern = $("#downloadPatternKin");
            break;
        case DATA_KUBUN_PAID_HOLIDAY_MNG:// 対象データ：有休管理表情報
            $downloadPattern = $("#downloadPatternPaidHolidayMng");
            break;
        case DATA_KUBUN_PAID_HOLIDAY_HST:// 対象データ：有休管理表情報
            $downloadPattern = $("#downloadPatternPaidHolidayHst");
            break;
        default:// 対象データ：従業員情報、従業員履歴
            $downloadPattern = $("#downloadPatternEmp");
            break;
    }
    const patternCode = $downloadPattern.val().substring(0, 4) - 0;
    //ダウンロードファイル名
    $("#downloadFileNameLabel").html(dlPatternDataList[dataKubun][patternCode]["downloadFileName"]);
    $("#downloadFileName").val("");
    //圧縮形式
    $("#archivetype-" + dlPatternDataList[dataKubun][patternCode]["archiveType"]).prop("checked", true);
    if (vBoolean) {
        //企業
        var $kigyo = $("#kigyo");
        if ($kigyo.length) {
            $kigyo.val(dlPatternDataList[dataKubun][patternCode]["kigyo"]);
        }
        //店舗
        var tenpo = dlPatternDataList[dataKubun][patternCode]["tenpo"].split(",");
        var $tenpo = $("#tenpo");
        $tenpo.find("option").prop("selected", false);
        $.each(tenpo, function (i, val) {
            $tenpo.find("option[value='" + val + "']").prop("selected", true);
        });
    }
    //表示対象データ
    $("#displaytenpokubun-" + dlPatternDataList[dataKubun][patternCode]["displayTenpoKubun"]).prop("checked", true);
    if (vBoolean) {
        //部署
        var busho = dlPatternDataList[dataKubun][patternCode]["busho"].split(",");
        var $busho = $("#busho");
        $busho.find("option").prop("selected", false);
        $.each(busho, function (i, val) {
            $busho.find("option[value='" + val + "']").prop("selected", true);
        });
    }
    // 従業員区分
    if (dlPatternDataList[dataKubun][patternCode]["employeeKubun_Shain"] === "1") {
        $("#employeeKubun_Shain").prop("checked", true);
    } else {
        $("#employeeKubun_Shain").prop("checked", false);
    }
    if (dlPatternDataList[dataKubun][patternCode]["employeeKubun_Part"] === "1") {
        $("#employeeKubun_Part").prop("checked", true);
    } else {
        $("#employeeKubun_Part").prop("checked", false);
    }
    if (dlPatternDataList[dataKubun][patternCode]["employeeKubun_Arbeit"] === "1") {
        $("#employeeKubun_Arbeit").prop("checked", true);
    } else {
        $("#employeeKubun_Arbeit").prop("checked", false);
    }
    // 退職者
    $("#retireedisplay-" + dlPatternDataList[dataKubun][patternCode]["retireeDisplay"]).prop("checked", true);
    if (vBoolean) {
        //管理区分
        $("#kanriKubun1").val(dlPatternDataList[dataKubun][patternCode]["kanriKubun1"]);
        $("#kanriKubun2").val(dlPatternDataList[dataKubun][patternCode]["kanriKubun2"]);
        $("#kanriKubun3").val(dlPatternDataList[dataKubun][patternCode]["kanriKubun3"]);
    }
    //従業員コード
    $("#employeeCode_From").val(dlPatternDataList[dataKubun][patternCode]["employeeCode_From"]);
    $("#employeeCode_To").val(dlPatternDataList[dataKubun][patternCode]["employeeCode_To"]);
    //従業員コード（対象データ=5：有休履歴一覧情報）
    $("#employeeCode").val(dlPatternDataList[dataKubun][patternCode]["employeeCode_From"]);
    $("#employeecode-method-" + dlPatternDataList[dataKubun][patternCode]["employeeCode_Method"]).prop("checked", true);
    //氏名
    $("#employeeName").val(dlPatternDataList[dataKubun][patternCode]["employeeName"]);
    $("#employeename-method-" + dlPatternDataList[dataKubun][patternCode]["employeeName_Method"]).prop("checked", true);
    //勤怠実績なし
    $("#outputnowork-" + dlPatternDataList[dataKubun][patternCode]["outputNoWork"]).prop("checked", true);
    //ダウンロード対象
    $("#dltarget-" + dlPatternDataList[dataKubun][patternCode]["dlTarget"]).prop("checked", true);
    if (dlPatternDataList[dataKubun][patternCode]["dlTarget_Error"] === "1") {
        $("#dlTarget_Error").prop("checked", true);
    } else {
        $("#dlTarget_Error").prop("checked", false);
    }
    if (dlPatternDataList[dataKubun][patternCode]["dlTarget_Modify"] === "1") {
        $("#dlTarget_Modify").prop("checked", true);
    } else {
        $("#dlTarget_Modify").prop("checked", false);
    }
    if (dlPatternDataList[dataKubun][patternCode]["dlTarget_NotExistDakoku"] === "1") {
        $("#dlTarget_NotExistDakoku").prop("checked", true);
    } else {
        $("#dlTarget_NotExistDakoku").prop("checked", false);
    }
    // 有休取得状況
    if (dlPatternDataList[dataKubun][patternCode]["filterUnused"] === "1") {
        $("#filterUnused").prop("checked", true);
    } else {
        $("#filterUnused").prop("checked", false);
    }
}

//region 画面遷移用の関数

/**
 * 条件設定ボタン押下時処理。
 *
 */
function asOpenTBF200() {
    searchForm.action = "../kintai/tbf200" + urlString;
    searchForm.submit();
}

/**
 * パターン設定ボタン押下時処理。
 *
 */
function asOpenTBF201() {
    searchForm.action = "../kintai/tbf201" + urlString;
    searchForm.submit();
}

/**
 * 変換表設定ボタン押下時処理。
 *
 */
function asOpenTBF202() {
    searchForm.action = "../kintai/tbf202" + urlString;
    searchForm.submit();
}

/**
 * 適用区分設定ボタン押下時処理。
 *
 */
function asOpenTBF203() {
    searchForm.action = "../kintai/tbf203" + urlString;
    searchForm.submit();
}

//endregion
