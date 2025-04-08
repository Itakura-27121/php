/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global tbf320Form: false */
/*global paidHolidayKanriForm: false */
/*global URL_LOAD_VIEW02: false */
/*global URL_LOAD_VIEW03: false */
/*global URL_LOAD_LAYER_PAID_HOLIDAY_KANRI: false */
/*global URL_LOAD_LAYER_PAID_HOLIDAY_HISTORY: false */
/*global URL_INSERT: false */
/*global URL_UPDATE: false */
/*global URL_LOAD_VIEW04: false */
/*global URL_LOAD_VIEW05: false */
/*global URL_LOAD_VIEW06: false */
/*global URL_LOAD_VIEW07: false */
/*global URL_DELETE_PAID_HOLIDAY_DATA: false */
/*global URL_UPDATE_PAID_HOLIDAY_DATA: false */
/*global WARNING_MESSAGE: false */
/*global PAID_HOLIDAY_KANRI_MODE_ADD: false */
/*global PAID_HOLIDAY_KANRI_MODE_MODIFY: false */
/*global PAID_HOLIDAY_KANRI_UNUSED: false */
/*global PAID_HOLIDAY_KANRI_FLAG: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} protoCodeFrom
 * @property {Object} protoCodeTo
 * @property {Object} protoCodeList
 * @property {Object} protoCodeMethod
 * @property {Object} fcMode
 * @property {Object} workUserType
 * @property {Object} salaryKubun
 * @property {Object} trafficCostKubun
 * @property {Object} trainingTankaKubun
 * @property {Object} trainingTanka
 * @property {Object} trainingSalaryOfHour
 * @property {Object} trainingSalaryOfDay
 * @property {Object} tenpoCodeMethod
 * @property {Object} tenpoCodeTo
 * @property {Object} tenpoKubun
 * @property {Object} workBrcCode
 */

/**
 * 明細フォームの要素定義
 *
 * @typedef {Object} meisaiForm
 */

/**
 * 有休管理レイヤフォームの要素定義
 *
 * @typedef {Object} paidHolidayKanriForm
 * @property {Object} kigyoCode
 * @property {Object} shainCode
 * @property {Object} automaticAddFlag
 * @property {Object} paidHolidayKanriStartFlag
 * @property {Object} paidHolidayKanriMode
 * @property {Object} hidPaidHolidayStartDate
 * @property {Object} hidUpdateDate
 */

/**
 * 「従業員マスタ」画面用JavaScriptファイル
 *
 * @version Rev 18.4.18  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 * @version Rev 19.2.1   No.17_089 勤怠大改修PJ_3次（s-682） 有休対応 by 吉村み
 * @version Rev 20.5.12  No.112 テストデータ作成自動化 by 松尾
 * @version Rev 20.10.29 【保守】No.201 【新勤怠】従業員マスタの「新規登録」押下後の遷移が遅い by 松尾
 * @version Rev 21.7.12  No.222 勤怠データ再計算における人件費処理の改修（s-1096） by 倉元
 * @version Rev 22.3.10  No.349 【保守】有給管理機能 残日数について（help-7463） by 松尾
 * @version Rev 23.5.9  V2A9-443 勤務設定時間単位の細分化（s-1174） by 吉田
 * @version  Rev 23.5.22  V2A9-741 従業員マスタ半角カンマチェック追加対応 (help-9385) by 吉田
 * @version  Rev 24.3.27  V2A9-980 従業員マスタ 勤務承認設定の複写仕様変更 (s-1299) by 鶴丸
 * @version  Rev 25.4.4   V2A9-1100 所属店舗変更時の注意喚起対応（s-1356） by 山下
 */

//DateObj
var dateHireDate;
var dateRetireeDate;
var dateNewTenpoStartDate;
var dateBirthday;
var dateNewTankaStartDate;
var dateNewTrafficCostStartDate;
var dateTrainingCompletionDate;
var datePassportDateFrom;
var datePassportDateTo;
var dateVisaDateFrom;
var dateVisaDateTo;
var dateStayDateFrom;
var dateStayDateTo;
var datePaidHolidayStartDate;
var datePaidHolidayAddDate;
//編集フラグ
var isModified_meisaiForm;     //検索部にある設定項目用
var isModified_meisaiOuenForm; //従業員別応援店舗用
var isModified_paidHolidayKanriForm; //有休管理レイヤ用
//セレクトボックス用のDeferredインタフェース
var dfd_kigyo;
var dfd_chiku;
var dfd_gyotai;
var dfd_tenpo;
var dfd_newTenpo;
var dfd_busho;
var dfd_newBusho;
var dfd_kanriKubun1;
var dfd_kanriKubun2;
var dfd_kanriKubun3;

//----- 共通定義の上書き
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
        //エラー画面では、閉じるボタンのみ有効
        $("#commandClose").click(function () {
            window.close();
        });
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        var $default = $("#defaultArea");
        var $modify = $("#modifyPaidHolidayArea");
        var $add = $("#addPaidHolidayArea");
        var $paidHolidayKanriMode = $("#paidHolidayKanriMode");
        var xMergeData = [];
        switch (this.id) {
            case "commandCopy":
                //複写登録（コマンドリスト）
                asOnClickCommandCopy();
                break;
            case "commandUpdate":
                //更新（コマンドリスト）
                if ($("#fixedTimeSettingsTab").val() !== "push") {
                    //所定時間設定タブを押下していない場合、所定時間設定を取得する
                    if ($("#fixedTimeSelect_lastYear").val() !== "" || $("#fixedTimeSelect_thisYear").val() !== "" || $("#fixedTimeSelect_nextYear").val() !== "") {
                        //新店舗チェック
                        var $newTenpo = $("#newTenpo");
                        if ($newTenpo.is(":disabled") || $newTenpo.val() !== "0") {
                            var sendArray = $(".fixed-time-select").toArray();
                            asRewriteFixedTimeSettings(aspit.getFormData(null, sendArray, null));
                        }
                    }
                }
                asOnClickUpdateData();
                break;
            case "commandClose":
                // 閉じる（コマンドリスト）
                if (isModified_meisaiForm || isModified_meisaiOuenForm) {
                    if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                        break;
                    }
                }
                window.close();
                break;
            case "commandToggleCriteria":
                //条件表示（コマンドリスト）
                asToggleSearchBlock(true);
                break;
            case "actionShowFinalEmployeeCodeSearchLayer":
                //最終番号検索レイヤ表示（抽出条件コンテンツ）
                asOnClickShowFinalEmployeeCodeSearchLayer();
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                var message = "";
                $(".criteria-tab-content").each(function () {
                    if (!$(this).hasClass("display-none")) {
                        switch ($(this).attr("id")) {
                            case "criteriaTabContent_base":
                                //基本
                                message = "人件費情報・研修警告情報・勤務設定情報・所定時間設定情報・応援設定情報";
                                break;
                            case "criteriaTabContent_personalCost":
                                //人件費
                                message = "従業員情報・研修警告情報・勤務設定情報・所定時間設定情報・応援設定情報";
                                break;
                            case "criteriaTabContent_otherwise":
                                //研修・警告
                                message = "従業員情報・人件費情報・勤務設定情報・所定時間設定情報・応援設定情報";
                                break;
                            case "criteriaTabContent_workSettings":
                                //勤務設定
                                message = "従業員情報・人件費情報・研修警告情報・所定時間設定情報・応援設定情報";
                                break;
                            case "criteriaTabContent_fixedTimeSettings":
                                //所定時間・日数
                                message = "従業員情報・人件費情報・研修警告情報・勤務設定情報・応援設定情報";
                                break;
                            case "criteriaTabContent_ouenSakiSettings":
                                //応援設定
                                message = "従業員情報・人件費情報・研修警告情報・勤務設定情報・所定時間設定情報";
                                break;
                        }
                    }
                });
                if (confirm(message + "もﾘｾｯﾄされますがよろしいですか？")) {
                    asInitialize(true);
                }
                break;
            case "criteriaTab_base":
            case "criteriaTab_personalCost":
            case "criteriaTab_otherwise":
            case "criteriaTab_workSettings":
            case "criteriaTab_fixedTimeSettings":
            case "criteriaTab_ouenSakiSettings":
                //タブの切替（抽出条件コンテンツ）
                asOnClickTab(this);
                break;
            case "img_hireDate_calender":
                //入社年月日（抽出条件コンテンツ・カレンダー） '%>
                dateHireDate.openCalendar();
                break;
            case "img_retireeDate_calender":
                //退社年月日（抽出条件コンテンツ・カレンダー） '%>
                dateRetireeDate.openCalendar();
                break;
            case "img_newTenpoStartDate_calender":
                //新店開始日（抽出条件コンテンツ・カレンダー） '%>
                dateNewTenpoStartDate.openCalendar();
                break;
            case "img_birthday_calender":
                //生年月日（抽出条件コンテンツ・カレンダー） '%>
                dateBirthday.openCalendar();
                break;
            case "img_newTankaStartDate_calender":
                //新単価開始日（抽出条件コンテンツ・カレンダー） '%>
                dateNewTankaStartDate.openCalendar();
                break;
            case "img_newTrafficCostStartDate_calender":
                //新交通費開始日（抽出条件コンテンツ・カレンダー） '%>
                dateNewTrafficCostStartDate.openCalendar();
                break;
            case "img_trainingCompletionDate_calender":
                //研修完了日（抽出条件コンテンツ・カレンダー） '%>
                dateTrainingCompletionDate.openCalendar();
                break;
            case "img_passportDateFrom_calender":
                //旅券（パスポート）From（抽出条件コンテンツ・カレンダー） '%>
                datePassportDateFrom.openCalendar();
                break;
            case "img_passportDateTo_calender":
                //旅券（パスポート）To（抽出条件コンテンツ・カレンダー） '%>
                datePassportDateTo.openCalendar();
                break;
            case "img_visaDateFrom_calender":
                //入国査証（ビザ）From（抽出条件コンテンツ・カレンダー） '%>
                dateVisaDateFrom.openCalendar();
                break;
            case "img_visaDateTo_calender":
                //入国査証（ビザ）To（抽出条件コンテンツ・カレンダー） '%>
                dateVisaDateTo.openCalendar();
                break;
            case "img_stayDateFrom_calender":
                //在留期間From（抽出条件コンテンツ・カレンダー） '%>
                dateStayDateFrom.openCalendar();
                break;
            case "img_stayDateTo_calender":
                //在留期間To（抽出条件コンテンツ・カレンダー） '%>
                dateStayDateTo.openCalendar();
                break;
            case "img_paidHolidayStartDate_calender":
                //開始年月日（抽出条件コンテンツ・カレンダー） '%>
                datePaidHolidayStartDate.openCalendar();
                break;
            case "img_paidHolidayAddDate_calender":
                //付与年月日（抽出条件コンテンツ・カレンダー） '%>
                datePaidHolidayAddDate.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClickSearchExecute();
                break;
            case "linkToTBF320":
                //違算人件費チェック/再計算へ
                tbf320Form.submit();
                break;
            case "paidHolidayKanri":
                //有休管理
                if ($("#paidHolidayKanriFlag").val() === PAID_HOLIDAY_KANRI_UNUSED) {
                    //有休管理設定ﾌﾗｸﾞ：管理しない
                    alert("現在のマスタ設定では、本機能は使用できません");
                } else {
                    asOnClickPaidHolidayKanri();
                }
                break;
            case "addPaidHoliday":
                //有休の付与（有休管理レイヤ）
                $("#modifyPaidHolidayDayCount").removeClass("light-color");
                $default.addClass("display-none");
                $modify.addClass("display-none");
                $add.addClass("display-none");
                if ($(this).hasClass("light-color")) {
                    //初期表示
                    $(this).removeClass("light-color");
                    $default.removeClass("display-none");
                    $paidHolidayKanriMode.val("");
                } else {
                    //有休の付与
                    $(this).addClass("light-color");
                    $add.removeClass("display-none");
                    $paidHolidayKanriMode.val(PAID_HOLIDAY_KANRI_MODE_ADD);
                }
                break;
            case "modifyPaidHolidayDayCount":
                //残日数調整（有休管理レイヤ）
                $("#addPaidHoliday").removeClass("light-color");
                $default.addClass("display-none");
                $modify.addClass("display-none");
                $add.addClass("display-none");
                if ($(this).hasClass("light-color")) {
                    //初期表示
                    $(this).removeClass("light-color");
                    $default.removeClass("display-none");
                    $paidHolidayKanriMode.val("");
                } else {
                    //残日数調整
                    $(this).addClass("light-color");
                    $modify.removeClass("display-none");
                    $paidHolidayKanriMode.val(PAID_HOLIDAY_KANRI_MODE_MODIFY);
                }
                break;
            case "paidHolidayHistory":
                //有休履歴一覧（有休管理レイヤ）
                asOnClickPaidHolidayHistory();
                break;
            case "actionDelete":
                //削除（有休管理レイヤ）
                asOnClickDeletePaidHolidayData();
                break;
            case "actionUpdate_paidHolidayKanriStart":
                //保存：運用開始時（有休管理レイヤ）
                asOnClickUpdatePaidHolidayData(aspit.getFormData(paidHolidayKanriForm, null, null));
                break;
            case "actionUpdate_default":
                //保存：運用開始後の初期表示（有休管理レイヤ）
                xMergeData = [
                    {"name": "paidHolidayPattern", "value": $default.find("#paidHolidayPattern").val()},
                    {"name": "kigyoCode", "value": $(paidHolidayKanriForm.kigyoCode).val()},
                    {"name": "shainCode", "value": $(paidHolidayKanriForm.shainCode).val()},
                    {"name": "automaticAddFlag", "value": $(paidHolidayKanriForm.automaticAddFlag).val()},
                    {
                        "name": "paidHolidayKanriStartFlag",
                        "value": $(paidHolidayKanriForm.paidHolidayKanriStartFlag).val()
                    },
                    {"name": "hidPaidHolidayStartDate", "value": $(paidHolidayKanriForm.hidPaidHolidayStartDate).val()},
                    {"name": "hidUpdateDate", "value": $(paidHolidayKanriForm.hidUpdateDate).val()},
                    {"name": "paidHolidayKanriMode", "value": $paidHolidayKanriMode.val()}
                ];
                asOnClickUpdatePaidHolidayData(aspit.getFormData(null, xMergeData, null));
                break;
            case "actionUpdate_addPaidHoliday":
                //保存：有休の付与（有休管理レイヤ）
                xMergeData = [
                    {"name": "paidHolidayHaveDayCount", "value": $add.find("#paidHolidayHaveDayCount").val()},
                    {"name": "paidHolidayAddDate_Y", "value": $add.find("#paidHolidayAddDate_Y").val()},
                    {"name": "paidHolidayAddDate_M", "value": $add.find("#paidHolidayAddDate_M").val()},
                    {"name": "paidHolidayAddDate_D", "value": $add.find("#paidHolidayAddDate_D").val()},
                    {"name": "paidHolidayAddDayCount", "value": $add.find("#paidHolidayAddDayCount").val()},
                    {"name": "paidHolidayTransferDayCount", "value": $add.find("#paidHolidayTransferDayCount").val()},
                    {
                        "name": "paidHolidayHaveDayCountBeforeAdd",
                        "value": $add.find("#paidHolidayHaveDayCountBeforeAdd").val()
                    },
                    {"name": "paidHolidayAddDayCountPrev", "value": $add.find("#paidHolidayAddDayCountPrev").val()},
                    {"name": "paidHolidayAddCountPrev", "value": $add.find("#paidHolidayAddCountPrev").val()},
                    {"name": "kigyoCode", "value": $(paidHolidayKanriForm.kigyoCode).val()},
                    {"name": "shainCode", "value": $(paidHolidayKanriForm.shainCode).val()},
                    {"name": "automaticAddFlag", "value": $(paidHolidayKanriForm.automaticAddFlag).val()},
                    {
                        "name": "paidHolidayKanriStartFlag",
                        "value": $(paidHolidayKanriForm.paidHolidayKanriStartFlag).val()
                    },
                    {"name": "hidPaidHolidayStartDate", "value": $(paidHolidayKanriForm.hidPaidHolidayStartDate).val()},
                    {"name": "hidUpdateDate", "value": $(paidHolidayKanriForm.hidUpdateDate).val()},
                    {"name": "paidHolidayKanriMode", "value": $paidHolidayKanriMode.val()}
                ];
                asOnClickUpdatePaidHolidayData(aspit.getFormData(null, xMergeData, null));
                break;
            case "actionUpdate_modifyPaidHoliday":
                //保存：残日数調整（有休管理レイヤ）
                xMergeData = [
                    {"name": "paidHolidayHaveDayCount", "value": $modify.find("#paidHolidayHaveDayCount").val()},
                    {"name": "paidHolidayHaveDayCountNow", "value": $modify.find("#paidHolidayHaveDayCountNow").val()},
                    {"name": "kigyoCode", "value": $(paidHolidayKanriForm.kigyoCode).val()},
                    {"name": "shainCode", "value": $(paidHolidayKanriForm.shainCode).val()},
                    {"name": "automaticAddFlag", "value": $(paidHolidayKanriForm.automaticAddFlag).val()},
                    {
                        "name": "paidHolidayKanriStartFlag",
                        "value": $(paidHolidayKanriForm.paidHolidayKanriStartFlag).val()
                    },
                    {"name": "hidPaidHolidayStartDate", "value": $(paidHolidayKanriForm.hidPaidHolidayStartDate).val()},
                    {"name": "hidUpdateDate", "value": $(paidHolidayKanriForm.hidUpdateDate).val()},
                    {"name": "paidHolidayKanriMode", "value": $paidHolidayKanriMode.val()}
                ];
                asOnClickUpdatePaidHolidayData(aspit.getFormData(null, xMergeData, null));
                break;
            case "changeTenpoDisplay":
                //所属店舗変更ボタン
                asOnClickChangeTenpoDisplay(false);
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
    dateHireDate = aspit.getDateObj("hireDate", "入社年月日");
    dateHireDate.layerLevel = 1;
    dateRetireeDate = aspit.getDateObj("retireeDate", "退社年月日");
    dateRetireeDate.layerLevel = 1;
    dateNewTenpoStartDate = aspit.getDateObj("newTenpoStartDate", "新店開始日");
    dateNewTenpoStartDate.layerLevel = 1;
    dateBirthday = aspit.getDateObj("birthday", "生年月日");
    dateBirthday.layerLevel = 1;
    dateNewTankaStartDate = aspit.getDateObj("newTankaStartDate", "新単価開始日");
    dateNewTankaStartDate.layerLevel = 1;
    dateNewTrafficCostStartDate = aspit.getDateObj("newTrafficCostStartDate", "新交通費開始日");
    dateNewTrafficCostStartDate.layerLevel = 1;
    dateTrainingCompletionDate = aspit.getDateObj("trainingCompletionDate", "研修完了日");
    dateTrainingCompletionDate.layerLevel = 1;
    datePassportDateFrom = aspit.getDateObj("passportDateFrom", "旅券（パスポート）From");
    datePassportDateFrom.layerLevel = 1;
    datePassportDateTo = aspit.getDateObj("passportDateTo", "旅券（パスポート）To");
    datePassportDateTo.layerLevel = 1;
    dateVisaDateFrom = aspit.getDateObj("visaDateFrom", "入国査証（ビザ）From");
    dateVisaDateFrom.layerLevel = 1;
    dateVisaDateTo = aspit.getDateObj("visaDateTo", "入国査証（ビザ）To");
    dateVisaDateTo.layerLevel = 1;
    dateStayDateFrom = aspit.getDateObj("stayDateFrom", "在留期間From");
    dateStayDateFrom.layerLevel = 1;
    dateStayDateTo = aspit.getDateObj("stayDateTo", "在留期間To");
    dateStayDateTo.layerLevel = 1;
    datePaidHolidayStartDate = aspit.getDateObj("paidHolidayStartDate", "開始年月日");
    datePaidHolidayStartDate.layerLevel = 2;
    datePaidHolidayAddDate = aspit.getDateObj("paidHolidayAddDate", "付与年月日");
    datePaidHolidayAddDate.layerLevel = 2;

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    var $kigyo = $("#kigyo");
    var $tenpo = $("#tenpo");
    //企業セレクト用
    if ($kigyo.length) {
        var kigyoCriteriaFactory = function () {
            return {};
        };
        dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, null, false);
    } else {
        dfd_kigyo = aspit.createDummyDeferred();
    }
    //地区セレクト用
    var chikuCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            if ($("#shoriMode").val() === "update") {
                kigyoCode = $("#argument_kigyoCode").val();
            } else {
                kigyoCode = $kigyo.val();
            }
        }
        return {
            "kigyoCode": kigyoCode
        };
    };
    dfd_chiku = aspit.createSelectboxDeferred("chiku", "#chiku", "pkey", "name", chikuCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての地区"
    }]);
    //業態セレクト用
    var gyotaiCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            if ($("#shoriMode").val() === "update") {
                kigyoCode = $("#argument_kigyoCode").val();
            } else {
                kigyoCode = $kigyo.val();
            }
        }
        return {
            "kigyoCode": kigyoCode
        };
    };
    dfd_gyotai = aspit.createSelectboxDeferred("gyotai", "#gyotai", "pkey", "name", gyotaiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての業態"
    }]);
    //店舗セレクト用
    var tenpoCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            if ($("#shoriMode").val() === "update") {
                kigyoCode = $("#argument_kigyoCode").val();
            } else {
                kigyoCode = $kigyo.val();
            }
        }
        return {
            "kigyoCode": kigyoCode
        };
    };
    var hidTenpo = $("#hidTenpo").val();
    var hidNewTenpo = $("#hidNewTenpo").val();
    var xTenpoPreData = [];
    var xNewTenpoPreData = [];
    var $closeTenpoName = $("#closeTenpoName");
    var $closeNewTenpoName = $("#closeNewTenpoName");
    if ($closeTenpoName.val() !== "") {
        xTenpoPreData = [{
            value: $("#closeTenpoCode").val(),
            text: $closeTenpoName.val()
        }];
    }
    if ($closeNewTenpoName.val() !== "") {
        xNewTenpoPreData = [{
            value: $("#closeNewTenpoCode").val(),
            text: $closeNewTenpoName.val()
        }];
    }
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, hidTenpo, false, [], xTenpoPreData);
    dfd_newTenpo = aspit.createSelectboxDeferred("tenpo", "#newTenpo", "pkey", "name", tenpoCriteriaFactory, hidNewTenpo, false, [{
        value: "0",
        text: ""
    }], xNewTenpoPreData);
    //部署セレクト用
    var bushoCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            if ($("#shoriMode").val() === "update") {
                kigyoCode = $("#argument_kigyoCode").val();
            } else {
                kigyoCode = $kigyo.val();
            }
        }
        var tenpoPKey = $tenpo.val();
        if (!tenpoPKey) {
            tenpoPKey = "";
        } else {
            if ($closeTenpoName.val() !== "") {
                if (tenpoPKey === $("#closeTenpoCode").val()) {
                    //閉店店舗の場合、部署を絞り込まない
                    tenpoPKey = "";
                }
            }
        }
        return {
            "kigyoCode": kigyoCode,
            "tenpoPKey": tenpoPKey,
            "ignoreWorkTenpo": 1
        };
    };
    var hidBusho = $("#hidBusho").val();
    dfd_busho = aspit.createSelectboxDeferred("busho", "#busho", "pkey", "name", bushoCriteriaFactory, hidBusho, false, undefined, undefined, true);
    //新部署セレクト用
    var newBushoCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            if ($("#shoriMode").val() === "update") {
                kigyoCode = $("#argument_kigyoCode").val();
            } else {
                kigyoCode = $kigyo.val();
            }
        }
        var tenpoPKey = $("#newTenpo").val();
        if (!tenpoPKey) {
            tenpoPKey = "";
        } else {
            if ($closeNewTenpoName.val() !== "") {
                if (tenpoPKey === $("#closeNewTenpoCode").val()) {
                    //閉店店舗の場合、部署を絞り込まない
                    tenpoPKey = "";
                }
            }
        }
        return {
            "kigyoCode": kigyoCode,
            "tenpoPKey": tenpoPKey,
            "ignoreWorkTenpo": 1
        };
    };
    var hidNewBusho = $("#hidNewBusho").val();
    dfd_newBusho = aspit.createSelectboxDeferred("busho", "#newBusho", "pkey", "name", newBushoCriteriaFactory, hidNewBusho, false, [{
        value: "0",
        text: ""
    }]);
    //管理区分セレクト用
    var kanriKubunCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            if ($("#shoriMode").val() === "update") {
                kigyoCode = $("#argument_kigyoCode").val();
            } else {
                kigyoCode = $kigyo.val();
            }
        }
        return {
            "kigyoCode": kigyoCode
            , "pkey": 1
        };
    };
    var xKanriKubunPreData = [{
        value: "0",
        text: "選択なし"
    }];
    var hidKanriKubun1 = $("#hidKanriKubun1").val();
    var hidKanriKubun2 = $("#hidKanriKubun2").val();
    var hidKanriKubun3 = $("#hidKanriKubun3").val();
    dfd_kanriKubun1 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun1", "pkey", "name", kanriKubunCriteriaFactory, hidKanriKubun1, false, xKanriKubunPreData);
    dfd_kanriKubun2 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun2", "pkey", "name", kanriKubunCriteriaFactory, hidKanriKubun2, false, xKanriKubunPreData);
    dfd_kanriKubun3 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun3", "pkey", "name", kanriKubunCriteriaFactory, hidKanriKubun3, false, xKanriKubunPreData);

    /*--------------------
     * セレクトボックス連動設定
     */
    if ($kigyo.length) {
        //企業セレクトの変更イベント
        $(document).on("change", "#kigyo", function () {
            //検索実行(応援設定データを取得)
            $("#initializeFlag").val("1");
            asSearchMeisai(aspit.getFormData(searchForm, null, null));
            asjChangeKigyoCd();
            jQuery.when(
                dfd_chiku(),
                dfd_gyotai(),
                dfd_tenpo().then(() => jQuery.when(dfd_busho, () => $tenpo.change())),
                dfd_newTenpo().then(() => jQuery.when(dfd_newBusho, () => $("#newTenpo").change())),
                dfd_kanriKubun1(),
                dfd_kanriKubun2(),
                dfd_kanriKubun3()
            ).then(() => {
                asAjax_WorkWarningSettingsSelect();
                asLoadShiftPattern();
            }).fail(() => {
                asShowMainMessage(CODE_DB_ERROR);
                aspit.closeLoadingWait();
            }).always(aspit.closeLoadingWait);
        });
    }

    //店舗セレクトの変更イベント
    $(document).on("change", "#tenpo", function () {
        dfd_busho();
    });
    //新店舗セレクトの変更イベント
    $(document).on("change", "#newTenpo", function () {
        dfd_newBusho();
    });

    /*--------------------
     * 検索レイヤ表示用
     */

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //＜基本タブ＞
    //検索フォーム：入社年月日
    $(document).on("change", "#hireDate_Y, #hireDate_M, #hireDate_D", function () {
        dateHireDate.setWeekName();
        //入社年月日の編集ﾌﾗｸﾞをオンにする
        $("#hidShainHireDateEditFlag").val("1");
    });
    //検索フォーム：退社年月日
    $(document).on("change", "#retireeDate_Y, #retireeDate_M, #retireeDate_D", dateRetireeDate.setWeekName);
    //検索フォーム：新店開始日
    $(document).on("change", "#newTenpoStartDate_Y, #newTenpoStartDate_M, #newTenpoStartDate_D", function () {
        dateNewTenpoStartDate.setWeekName();
        asjCheckTenpoStart();
        asTenpoLblDisplayInit();
    });
    //検索フォーム：生年月日
    $(document).on("change", "#birthday_Y, #birthday_M, #birthday_D", dateBirthday.setWeekName);
    //検索フォーム：従業員コードフォーカスロスト
    $(document).on("blur", "#employeeCode", function () {
        $("#employeeCode_personalCost").html($(this).val());
        $("#employeeCode_otherwise").html($(this).val());
        $("#employeeCode_workSettings").html($(this).val());
        $("#employeeCode_fixedTimeSettings").html($(this).val());
        $("#employeeCode_ouenSakiSettings").html($(this).val());
        $("#employeeCode_paidHolidayKanri").html($(this).val());
    });
    //検索フォーム：従業員区分フォーカスロスト
    $(document).on("blur", "#employeeKubun", function () {
        var $employeeKubun = jQuery("#employeeKubun").children(":selected");
        $("#employeeKubun_personalCost").html($employeeKubun.text());
        $("#employeeKubun_otherwise").html($employeeKubun.text());
        $("#employeeKubun_workSettings").html($employeeKubun.text());
        $("#employeeKubun_fixedTimeSettings").html($employeeKubun.text());
        $("#employeeKubun_ouenSakiSettings").html($employeeKubun.text());
        $("#employeeKubun_paidHolidayKanri").html($employeeKubun.text());
    });
    //検索フォーム：氏名フォーカスロスト
    $(document).on("blur", "#employeeName", function () {
        $("#employeeName_personalCost").html($(this).val());
        $("#employeeName_otherwise").html($(this).val());
        $("#employeeName_workSettings").html($(this).val());
        $("#employeeName_fixedTimeSettings").html($(this).val());
        $("#employeeName_ouenSakiSettings").html($(this).val());
        $("#employeeName_paidHolidayKanri").html($(this).val());
    });
    //検索フォーム：店舗名フォーカスロスト
    $(document).on("blur", "#tenpo", function () {
        $("#tenpoName").html(jQuery("#tenpo").children(":selected").text());
    });
    //検索フォーム：新店舗名フォーカスロスト
    $(document).on("blur", "#newTenpo", function () {
        $("#newTenpoName").html(jQuery("#newTenpo").children(":selected").text());
    });
    //検索フォーム：従業員コード変更ボタン
    $(document).on("click", "#changeEmployeeCode", function () {
        var $employeeCode = $("#employeeCode");
        var $lblEmployeeCode = $("#lblEmployeeCode");
        $employeeCode.val($lblEmployeeCode.text());
        $lblEmployeeCode.text("");
        $employeeCode.removeClass("display-none");
        $lblEmployeeCode.addClass("display-none");
        $("#requiredIcon").removeClass("display-none");
    });
    //従業員区分値変更時処理
    $(document).on("change", "#employeeKubun", function () {
        asjDisplayWarningMassage();
        //従業員区分or給与区分or所属店舗の編集ﾌﾗｸﾞをオンにする
        $("#hidShainBaseInfoEditFlag").val("1");
        asAjax_KintaiBaseHidden(0);
        //従業員区分による所定時間を取得するためにhidden値にセット
        //※所定時間タブ押下時、以下のhidden値の年度の分の所定時間を取得する
        $("#fixedTimeSelect_lastYear").val($("#hidLastYear").val());
        $("#fixedTimeSelect_thisYear").val($("#hidThisYear").val());
        $("#fixedTimeSelect_nextYear").val($("#hidNextYear").val());
    });
    //所属店舗変更時処理
    $(document).on("change", "#tenpo", function () {
        $("#hidShainBaseInfoEditFlag").val("1");
        //勤怠基本マスタの研修情報を再取得する（引数１：確認アラートを表示させる）
        asAjax_KintaiBaseHidden(1);
        //労働時間警告管理設定の研修情報を再取得する
        asAjax_WorkWarningSettingsSelect();
        //勤怠基本マスタ情報を取得する（応援可能先タブの制御用）
        asOnchangeTenpo_GetKintaiBaseInfo();
        asLoadShiftPattern();
        //応援設定タブ押下時、応援設定再取得
        $("#selectOuenSakiSettings").val("1");
    });
    //新所属店舗変更時処理
    $(document).on("change", "#newTenpo", function () {
        //店舗・新店舗変更時の確認メッセージ表示（"以下内容を確認してください"）
        asTabInfoConfirmAlert();
        asLoadShiftPattern(true);
        //応援設定タブ押下時、応援設定再取得
        $("#selectOuenSakiSettings").val("1");
    });
    //応援可否変更時処理
    $(document).on("change", "#ouenPropriety", function () {
        //勤怠基本マスタ情報を取得する（応援可能先タブの制御用）
        asOnchangeTenpo_GetKintaiBaseInfo();
    });
    //カレンダーレイヤの日付選択時処理
    $("#layerCalenderContainer").find("table.calendar-main>tbody>tr>td").on("click", function () {
        var xDate = $(this).find(".calendar-date").val();
        if (xDate) {
            switch ($(this).parent().parent().parent().parent().find("#layerCalender_labelCalendarTitle").text()) {
                case "新店開始日":
                    asjCheckTenpoStart();
                    break;
                case"新単価開始日":
                    asjCheckNewTankaStartDate();
                    break;
                case"新交通費開始日":
                    asjCheckNewTrafficCostStartDate();
                    break;
            }
        }
    });

    //＜人件費タブ＞
    //検索フォーム：新単価開始日
    $(document).on("change", "#newTankaStartDate_Y, #newTankaStartDate_M, #newTankaStartDate_D", function () {
        dateNewTankaStartDate.setWeekName();
        asjCheckNewTankaStartDate();
    });
    //検索フォーム：新交通費開始日
    $(document).on("change", "#newTrafficCostStartDate_Y, #newTrafficCostStartDate_M, #newTrafficCostStartDate_D", function () {
        dateNewTrafficCostStartDate.setWeekName();
        asjCheckNewTrafficCostStartDate();
    });
    //給与区分値変更時処理
    $(document).on("change", "#searchForm input[name=salaryKubun]", function () {
        asChangeSalaryKubun();
        asjDisplayWarningMassage();
        //表示制御処理
        asTraineeControl();
        //従業員区分or給与区分or所属店舗の編集ﾌﾗｸﾞをオンにする
        $("#hidShainBaseInfoEditFlag").val("1");
    });
    //検索フォーム：交通費適用区分
    $(document).on("change", "#searchForm input[name=trafficCostKubun]", asChangeTrafficCostKubun);
    //検索フォーム：交通費支給区分
    $(document).on("change", "#trafficCostSupplyKubun", asChangeTrafficCostSupplyKubun);

    //＜研修・警告タブ＞
    //検索フォーム：研修完了日
    $(document).on("change", "#trainingCompletionDate_Y, #trainingCompletionDate_M, #trainingCompletionDate_D", dateTrainingCompletionDate.setWeekName);
    //検索フォーム：旅券（パスポート）From
    $(document).on("change", "#passportDateFrom_Y, #passportDateFrom_M, #passportDateFrom_D", datePassportDateFrom.setWeekName);
    //検索フォーム：旅券（パスポート）To
    $(document).on("change", "#passportDateTo_Y, #passportDateTo_M, #passportDateTo_D", datePassportDateTo.setWeekName);
    //検索フォーム：入国査証（ビザ）From
    $(document).on("change", "#visaDateFrom_Y, #visaDateFrom_M, #visaDateFrom_D", dateVisaDateFrom.setWeekName);
    //検索フォーム：入国査証（ビザ）To
    $(document).on("change", "#visaDateTo_Y, #visaDateTo_M, #visaDateTo_D", dateVisaDateTo.setWeekName);
    //検索フォーム：在留期間From
    $(document).on("change", "#stayDateFrom_Y, #stayDateFrom_M, #stayDateFrom_D", dateStayDateFrom.setWeekName);
    //検索フォーム：在留期間To
    $(document).on("change", "#stayDateTo_Y, #stayDateTo_M, #stayDateTo_D", dateStayDateTo.setWeekName);

    //研修情報修正ボタン押下時
    $("#trainingInfoModify").click(function () {
        $("#hidTraineeInfoModifiedBtnClickedFlag").val("1");
        asjTraineeKubunEdit_YESNO(1);
        asjTrainingPeriodSettingsEdit_YESNO(1);
        asjTrainingTankaEdit_YESNO(1);
        asjPrivateAreaEdit_YESNO(1);
        asjTrainingPeriodEdit_YESNO(1);
        asjChangeTrainingPeriodSettings();
        if ($("input[name=traineeKubun]:checked").val() === "1") {
            //研修者である：研修完了編集ロック
            asjTrainingCompletionDateEdit_YESNO(0);
            asTrainingPeriodDetailAreaDisplay(1);
        } else {
            //研修者ではない：研修完了日編集可
            asjTrainingCompletionDateEdit_YESNO(1);
            asTrainingPeriodDetailAreaDisplay(0);
        }
        $("#trainingInfoModify").hide();
        if ($("#hidTrainingPeriod_FromBaseM_" + afStrEmployeeKubunName()).val() === "0") {
            //基本設定が存在しない場合、研修期間設定区分は非表示
            asjUseOrLockTrainingPeriodSettings("0");
        }
    });

    //研修者設定区分ラジオボタン押下時
    $("input[name=traineeKubun]").click(function () {
        if ($("input[name=traineeKubun]:checked").val() === "1") {
            //研修者である：研修完了編集ロック
            asjTrainingCompletionDateEdit_YESNO(0);
            asTrainingPeriodDetailAreaDisplay(1);
        } else {
            //研修者ではない：研修完了日編集可
            asjTrainingCompletionDateEdit_YESNO(1);
            asTrainingPeriodDetailAreaDisplay(0);
        }
    });

    //勤怠基本マスタに準拠/個人設定 ラジオボタン 変更時処理
    $("input[name=trainingPeriodSettings]").click(function () {
        asjChangeTrainingPeriodSettings();
    });

    //期間種ラジオボタン押下時
    $("input[name=trainingPeriodKubun]").click(function () {
        asjChangeTrainingPeriod($("input[name=trainingPeriodKubun]:checked").val());
    });

    //月日ラジオボタン押下時
    $("input[name=enrollmentKubun]").click(function () {
        asjChangeMonthDayKubun($("input[name=enrollmentKubun]:checked").val());
    });

    //研修期間テキスト変更時処理（末尾のラベル日付を更新）
    $("#trainingPeriod").change(function () {
        //テキストの内容をhidden値に保存
        asjRegisterTrainingEditInfoToHidden();
        //在籍期間ラジオボタン選択時、かつテキストに数値が入力されてあるときのみ、末尾のラベル日付を更新
        if ($("input[name=trainingPeriodKubun]:checked").val() === "0") {
            //在籍期間
            asjReCalcTrainingEndDate();
        }
    });
    //検索フォーム：研修単価区分
    $(document).on("change", "#searchForm input[name=trainingTankaKubun]", asChangeTrainingTankaKubun);
    $(document).on("change", "#searchForm input[name=trainingTanka]", asChangeTrainingTanka);

    //＜勤務設定タブ＞
    //ｼﾌﾄ時間（出勤時間・休憩時間）変更時
    $(document).on("change", ".work-time", function () {
        $("#isModified_workTime_" + this.name.split("_")[1]).val("1");
    });
    //シフトパターンリスト変更時処理
    $(document).on("change", ".shift-pattern", function () {
        asjOnchangeShiftPattern($(this).attr("id").split("_")[1]);
    });
    //検索フォーム：設定ボタン
    $(document).on("click", "#restSettings", function () {
        asjRestTimeSupport();
    });

    //＜所定時間・日数タブ＞
    //検索フォーム：年ボタン
    $(document).on("click", "#lastYear, #thisYear, #nextYear", function () {
        asOnClickYearButton(this.id);
    });

    //＜応援設定タブ＞
    //検索フォーム：店舗コード・指定方法
    $(document).on("change", "#searchForm input[name=tenpoCodeMethod]", asChangeTenpoCodeMethod);
    //検索フォーム：全店舗応援
    $(document).on("click", "#allTenpoOuen", function () {
        asSetDisable_OuenTenpo();
    });
    //検索フォーム：応援可否
    $(document).on("click", ".ouen-flag", function () {
        asSetDisabled_OuenTrafficCost($(this));
    });
    //検索フォーム：全選択解除
    $(document).on("click", "#selectAllCancel", function () {
        asSetClear_OuenTenpo();
    });
    //検索フォーム：クリアボタン
    $(document).on("click", "#actionResetCriteria_ouenSakiSettings", function () {
        $("#chiku").val("0");
        $("#gyotai").val("0");
        $("#tenpoCodeFrom").val("");
        $("#tenpoCodeTo").val("");
        $("input[name=tenpoCodeMethod]").val(["1"]);
        asChangeTenpoCodeMethod();
        $("#tenpoName_ouenSakiSettings").val("");
        $("input[name=tenpoNameMethod]").val(["1"]);
    });
    //検索フォーム：検索条件の開閉
    $(document).on("click", "#actionToggleCriteria_ouenSakiSettings", function () {
        asToggleSearchBlock_ouenSakiSettings();
    });

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#meisai_page, #meisai_limit", function () {
        asStartMeisaiPagination(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#meisai_page, #meisai_limit", function () {
        this.prevValue = this.value;
    });
    //明細応援部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input, #meisaiForm select", function () {
        isModified_meisaiOuenForm = true;
    });
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#searchForm input,#searchForm select", function () {
        isModified_meisaiForm = true;
    });

    /*--------------------
     * 最終番号検索レイヤイベント割り当て
     */
    //最終番号検索レイヤフォーム：店舗リストの変更イベント
    $(document).on("change", ".final-employee-code-tenpo-list", function () {
        var kigyo_tenpo = $(this).val();
        var kigyo = kigyo_tenpo.split("_")[0];
        var tenpoData = $("#" + kigyo_tenpo).val();
        var tenpoShain = tenpoData.split(",")[0];
        var tenpoPA = tenpoData.split(",")[1];
        $("#tenpoShain_" + kigyo).text(tenpoShain);
        $("#tenpoPA_" + kigyo).text(tenpoPA);
    });

    /*--------------------
     * 有休管理レイヤイベント割り当て
     */
    //有休管理レイヤフォーム：編集フラグの有効可
    $(document).on("change", "#paidHolidayKanriForm input, #paidHolidayKanriForm select", function () {
        isModified_paidHolidayKanriForm = true;
    });
    //有休管理レイヤフォーム：開始年月日
    $(document).on("change", "#paidHolidayStartDate_Y, #paidHolidayStartDate_M, #paidHolidayStartDate_D", datePaidHolidayStartDate.setWeekName);
    //有休管理レイヤフォーム：付与年月日
    $(document).on("change", "#paidHolidayAddDate_Y, #paidHolidayAddDate_M, #paidHolidayAddDate_D", datePaidHolidayAddDate.setWeekName);
    //有休管理レイヤフォーム：有休付与回数リストの変更イベント
    $(document).on("change", "#paidHolidayAddCount", function () {
        asChangePaidHolidayAddCount();
    });
    //有休管理レイヤフォーム：今期付与日数、前期からの繰越日数の変更イベント
    $(document).on("change", "#paidHolidayAddDayCount, #paidHolidayTransferDayCount", function () {
        asChangePaidHolidayAddDayCount();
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
        meisaiForm.reset();
        asSetDisable_OuenTenpo();
        isModified_meisaiOuenForm = false;
        isModified_meisaiForm = false;
        isModified_paidHolidayKanriForm = false;
    }
    //表示制御
    asToggleSearchBlock(true);
    asToggleSearchBlock_ouenSakiSettings(false);
    asChangeSalaryKubun();
    asChangeTrafficCostKubun();
    asChangeTrafficCostSupplyKubun();
    asChangeTrainingTankaKubun();
    asOnClickYearButton("thisYear");
    asChangeTenpoCodeMethod();
    dateHireDate.setWeekName();
    dateRetireeDate.setWeekName();
    dateNewTenpoStartDate.setWeekName();
    dateBirthday.setWeekName();
    dateNewTankaStartDate.setWeekName();
    dateNewTrafficCostStartDate.setWeekName();
    dateTrainingCompletionDate.setWeekName();
    datePassportDateFrom.setWeekName();
    datePassportDateTo.setWeekName();
    dateVisaDateFrom.setWeekName();
    dateVisaDateTo.setWeekName();
    dateStayDateFrom.setWeekName();
    dateStayDateTo.setWeekName();

    if ($("#shoriMode").val() === "insert") {
        //新規登録
        $("#employeeCode").removeClass("display-none");
        $("#requiredIcon").removeClass("display-none");
        $("#kigyo").removeClass("display-none");
        $("#changeEmployeeCode").hide();
    } else {
        //更新
        $("#lblEmployeeCode").removeClass("display-none");
        $("#kigyoName").removeClass("display-none");
        $("#paidHolidayKanri").removeClass("display-none");
        $("#commandCopy").removeClass("display-none");
        $("#commandUpdate").removeClass("display-none");
    }

    //新単価開始日判断
    asjCheckNewTankaStartDate();
    //新交通費開始日判断
    asjCheckNewTrafficCostStartDate();
    //研修情報の設定
    asjSetTraineeInfo(1);

    //「有休管理フラグ」が「管理しない」の場合、有休管理ボタンを非表示に
    var $paidHolidayKanriFlag = $("#paidHolidayKanriFlag");
    if ($paidHolidayKanriFlag.val() === PAID_HOLIDAY_KANRI_UNUSED) {
        $("#paidHolidayKanri").addClass("display-none");
    }

    //締済みの場合、所定時間・日数を非活性にする
    $(".disabled-true").prop("disabled", true);

    if (vResetFlg) {
    } else {
        //検索実行
        asSearchMeisai(aspit.getFormData(searchForm, null, null));
    }

    //セレクトボックス全部クリア
    $("#kigyo, #tenpo, #newTenpo, #busho, #newBusho, #kanriKubun1, #kanriKubun2, #kanriKubun3").empty();
    //セレクトボックス初期化処理
    //企業初期化
    //->地区初期化、
    //   業態初期化、
    //   店舗初期化->部署初期化、
    //   新店舗初期化->新部署初期化、
    //   管理区分1初期化、
    //   管理区分2初期化、
    //   管理区分3初期化
    //->asAjax_WorkWarningSettingsSelect()
    //   asLoadShiftPattern()
    //   asTenpoLblDisplayInit()
    //   asjCheckTenpoStart()
    //   asOnClickChangeTenpoDisplay()
    //->処理待ち画像非表示化
    dfd_kigyo()
        .then(() => {
            return jQuery.when(
                dfd_chiku(),
                dfd_gyotai(),
                dfd_tenpo().then(dfd_busho),
                dfd_newTenpo().then(dfd_newBusho),
                dfd_kanriKubun1(),
                dfd_kanriKubun2(),
                dfd_kanriKubun3()
            );
        })
        .then(() => {
            asAjax_WorkWarningSettingsSelect();
            asLoadShiftPattern();
            asTenpoLblDisplayInit();
            asjCheckTenpoStart();
            asOnClickChangeTenpoDisplay(vResetFlg);
        })
        .fail(() => {
            asShowMainMessage(CODE_DB_ERROR);
            aspit.closeLoadingWait();
        }).always(aspit.closeLoadingWait);
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_meisaiForm || isModified_meisaiOuenForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "従業員マスタ"))) {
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
    if (isModified_paidHolidayKanriForm && vLayerLevel === 1) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
    }
    return true;
}

//----- 以下、画面固有関数

/**
 * 検索実行ボタン押下時処理。
 *
 */
function asOnClickSearchExecute() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidateSearchForm()) {
        return;
    }
    if (isModified_meisaiOuenForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiOuenForm = false;

    //検索実行
    asSearchMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 明細部のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartMeisaiPagination(vObj, vPaginatorName) {
    var xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisaiForm()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
        }
        return;
    }
    //検索実行
    asSearchMeisai(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateSearchForm() {
    //地区セレクトチェック
    var $chiku = $("#chiku");
    if ($chiku.length && !$chiku.val()) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "地区"));
        $chiku.focus();
        return false;
    }
    //業態セレクトチェック
    var $gyotai = $("#gyotai");
    if ($gyotai.length && !$gyotai.val()) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "業態"));
        $gyotai.focus();
        return false;
    }
    var $tenpoCodeFrom = $("#tenpoCodeFrom");
    var $tenpoCodeTo = $("#tenpoCodeTo");
    //店舗コード：数値チェック(4,0)
    if (!aspit.validateNumericCode1($tenpoCodeFrom, "店舗コード(From)", 4)) {
        return false;
    }
    if ($(searchForm.tenpoCodeMethod).filter(":checked").val() === "4") {
        //範囲指定
        if (!aspit.validateNumericCode1($tenpoCodeTo, "店舗コード(To)", 4)) {
            return false;
        }
        //店舗コード：大小比較チェック
        if (!aspit.validateCompareNumeric($tenpoCodeFrom, $tenpoCodeTo, "店舗コード")) {
            return false;
        }
    }
    //店舗名：最大長チェック
    if (!aspit.validateMaxLength($("#tenpoName_ouenSakiSettings"), "店舗名", 50)) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisaiForm() {
    //基本タブの入力内容チェック
    if (!asjCheckInput("criteriaTabContent_base")) {
        return false;
    }
    //人件費タブの入力内容チェック
    if (!asjCheckInput("criteriaTabContent_personalCost")) {
        return false;
    }
    //研修・警告タブの入力内容チェック
    if (!asjCheckInput("criteriaTabContent_otherwise")) {
        return false;
    }
    //勤務設定タブの入力内容チェック
    if (!asjCheckInput("criteriaTabContent_workSettings")) {
        return false;
    }
    //所定時間・日数タブの入力内容チェック
    if (!asjCheckInput("criteriaTabContent_fixedTimeSettings")) {
        return false;
    }
    // 従業員設定画面＆勤務設定画面の相関チェック
    if (!asjCheckWorkStartWorkEnd()) {
        return false;
    }
    var message = "研修者に退職年月日の設定がされています。\n退職者を研修者一覧で表示しないようにするためには\n研修者区分を 研修者でない に設定してください。";
    if ($("input[name=traineeKubun]:checked").val() === "1" && $("#retireeDate_Y").val() !== "" && $("#trainingBaseInfoExist").val() === "1") {
        if (!confirm(message)) {
            return false;
        }
    }
    //応援交通費チェック
    var checkNG = false;
    var $ouenFlag = $(".ouen-flag");
    $ouenFlag.each(function () {
        if ($(this).prop("checked")) {
            var $thisOuenTrafficCost = $(this).parent().parent().find(".ouen-traffic-cost").find("input[type='text']");
            if ($thisOuenTrafficCost.val() === "") {
                $thisOuenTrafficCost.val(0);
            }
            //応援交通費：全角文字を半角文字に変換
            $thisOuenTrafficCost.val(aspit.zenkakuToHankaku($thisOuenTrafficCost.val()));
            //応援交通費：数値チェック(5,0)
            if (!aspit.validateNumericCode0($thisOuenTrafficCost, "応援交通費", 5)) {
                checkNG = true;
                return false;
            }
            var $thisTankaUpSettings = $(this).parent().parent().find(".tanka-up-settings");
            if ($thisTankaUpSettings.find("input[type='text']").val() === "") {
                $thisTankaUpSettings.find("input[type='text']").val(0);
            }
            //単価UP設定：全角文字を半角文字に変換
            $thisTankaUpSettings.find("input[type='text']").val(aspit.zenkakuToHankaku($thisTankaUpSettings.find("input[type='text']").val()));
            switch ($thisTankaUpSettings.find("select").val()) {
                case "0":
                    //円UP
                    //単価UP設定：数値チェック(6,0)
                    if (!aspit.validateNumericCode0($thisTankaUpSettings.find("input[type='text']"), "単価UP設定", 6)) {
                        checkNG = true;
                        return false;
                    }
                    break;
                case "1":
                    //％UP
                    //単価UP設定：数値チェック(3,0)
                    if (!aspit.validateNumericCode0($thisTankaUpSettings.find("input[type='text']"), "単価UP設定", 3)) {
                        checkNG = true;
                        return false;
                    }
                    break;
            }
        }
    });
    if (checkNG) {
        return false;
    }

    //チェックOK
    return true;
}


/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asSearchMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "asSearchMeisai"
        , url: URL_LOAD_VIEW02
        , data: vData
        , success: asSearchMeisai_success
        , error: asSearchMeisai_error
        , complete: asSearchMeisai_complete
    });
}

/**
 * asSearchMeisaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function asSearchMeisai_success(responseText, textStatus, jqXHR) {
    var $commandUpdate = $("#commandUpdate");
    switch ($("#resultCode").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Div・コマンドボタンを表示
            $("#resultContainer").show();
            $commandUpdate.removeClass("display-none");
            if ($("#shoriMode").val() === "update") {
                $("#commandCopy").removeClass("display-none");
            }
            //従業員別応援先店舗にてcheckboxのdisabled制御
            asSetDisable_OuenTenpo();
            break;
        case CODE_NO_RECORD:
            $commandUpdate.addClass("display-none");
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            $commandUpdate.addClass("display-none");
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            $commandUpdate.addClass("display-none");
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

/**
 * asSearchMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function asSearchMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * asSearchMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function asSearchMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化(応援設定タブ)
    asToggleSearchBlock_ouenSakiSettings(false);
    var $initializeFlag = $("#initializeFlag");
    if ($initializeFlag.val() === "1") {
        //初回検索の場合、明細部を非表示
        $initializeFlag.val("0");
        $("#resultContainer").hide();
    } else {
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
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
 * 検索条件の表示切替処理(応援設定タブ)。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock_ouenSakiSettings(vFlg) {
    aspit.toggleTargetBlock($("#searchArea"), "検索条件", $("#actionToggleCriteriaText"), $("#actionToggleCriteriaSymbol"), vFlg);
}

/**
 * 複写登録ボタン押下時処理。
 *
 */
function asOnClickCommandCopy() {
    $("#commandCopy").addClass("display-none");
    //登録モードにする
    $("#shoriMode").val("insert");
    $("#insertMode").val("copy");
    //従業員コードをテキストにする
    var $employeeCode = $("#employeeCode");
    var $lblEmployeeCode = $("#lblEmployeeCode");
    $employeeCode.val($lblEmployeeCode.text());
    $lblEmployeeCode.text("");
    $employeeCode.removeClass("display-none");
    $lblEmployeeCode.addClass("display-none");
    $("#requiredIcon").removeClass("display-none");
    $("#changeEmployeeCode").hide();
    $("#paidHolidayKanri").addClass("display-none");
    $("#tenpo").removeClass("display-none");
    $("#lblTenpoName").addClass("display-none");
    $("#changeTenpoDisplay").addClass("display-none");
    //研修者準拠が出来ない場合に強制的に個人設定になっているものをもとに戻す
    if (afMasterTargetDataNone()) {
        $("input[name=trainingPeriodSettings]").val([0]);
    }
    if ($(searchForm.fcMode).val() === "1") {
        //企業セレクトを表示する
        var $kigyo = $("#kigyo");
        var $hidKigyoCode = $("#hidKigyoCode");
        $kigyo.removeClass("display-none");
        $kigyo.val($hidKigyoCode.val());
        $hidKigyoCode.val("");
        $("#kigyoName").addClass("display-none");
    }
    //ﾊﾟｽﾜｰﾄﾞを未設定にする
    $("#password").text("未設定");
    $("#timeRecorderPW").hide();
    $("#lblTimeRecorderPW").hide();

    //勤怠承認設定を店舗ユーザによる承認不可にする
    $("#kintaiSyoninSettei").text("店舗ユーザによる承認不可");
}

/**
 * 最終番号検索ボタン押下時処理。
 *
 */
function asOnClickShowFinalEmployeeCodeSearchLayer() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //最終番号検索レイヤ表示
    var sendArray = $(searchForm.fcMode).toArray();
    asOpenView03Layer(aspit.getFormData(null, sendArray, null));
}

/**
 * 有休管理ボタン押下時処理。
 *
 */
function asOnClickPaidHolidayKanri() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //有休管理レイヤ表示
    var xMergeData = [
        {"name": "shainKubunName", "value": jQuery("#employeeKubun").children(":selected").text()}
    ];
    isModified_paidHolidayKanriForm = false;
    asOpenPaidHolidayKanriLayer(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 有休履歴一覧ボタン押下時処理。
 *
 */
function asOnClickPaidHolidayHistory() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //有休履歴一覧レイヤ表示
    var xMergeData = [
        {"name": "kigyoCode", "value": $(paidHolidayKanriForm.kigyoCode).val()},
        {"name": "shainCode", "value": $(paidHolidayKanriForm.shainCode).val()}
    ];
    asOpenPaidHolidayHistoryLayer(aspit.getFormData(null, xMergeData, null));
}

/**
 * 更新ボタン押下時処理。
 *
 */
function asOnClickUpdateData() {
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidateMeisaiForm()) {
        return;
    }

    var $shoriMode = $("#shoriMode");
    var message;
    if ($shoriMode.val() === "insert") {
        message = "従業員情報を登録します。よろしいですか？";
    } else {
        message = "従業員情報を更新します。よろしいですか？";
    }
    if (!confirm(message)) {
        return;
    }
    isModified_meisaiForm = false;
    isModified_meisaiOuenForm = false;

    //研修者情報枠の登録のため、ロックを外す
    asjUseOrLockTrainingPeriodKubun("1");
    asjUseOrLockTrainingPeriodSettings("1");

    var xMeisaiData = aspit.getFormData(meisaiForm, null, null);
    var xUpdateData = aspit.getFormData(searchForm, xMeisaiData, null);
    //更新実行
    asUpdateData(xUpdateData);
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asUpdateData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#commandUpdate").addClass("display-none");
    $("#commandCopy").addClass("display-none");
    asHideMainMessage();
    var url;
    if ($("#shoriMode").val() === "insert") {
        //登録処理
        url = URL_INSERT;
    } else {
        //更新処理
        url = URL_UPDATE;
    }
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateData"
        , url: url
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
            if (json["recalculationFlag"] === "1") {
                //再計算の必要がある場合、「違算人件費チェック/再計算へ」ボタンを表示
                $("#linkToTBF320").removeClass("display-none");
            }
            if (json.resultCode - 0 === CODE_SUCCESSFUL) {
                //検索条件入力部非表示化
                asToggleSearchBlock(false);
                $("#resultContainer").hide();
                $("#paidHolidayKanri").removeClass("display-none");
                if ($("#shoriMode").val() === "insert") {
                    //有休管理レイヤを表示するために登録した社員の企業CDと社員CDをセット
                    $("#argument_kigyoCode").val(json["kigyoCode"]);
                    $("#argument_shainCode").val(json["shainCode"]);
                }
            } else {
                $("#commandUpdate").removeClass("display-none");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 最終番号検索結果レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asOpenView03Layer(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタン・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asOpenView03Layer"
        , url: URL_LOAD_VIEW03
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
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
 * 有休管理レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asOpenPaidHolidayKanriLayer(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタン・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asOpenPaidHolidayKanriLayer"
        , url: URL_LOAD_LAYER_PAID_HOLIDAY_KANRI
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            datePaidHolidayStartDate.setWeekName();
            datePaidHolidayAddDate.setWeekName();
            asChangePaidHolidayAddCount();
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
 * 有休履歴一覧レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asOpenPaidHolidayHistoryLayer(vData) {
    var xLayerLevel = 2;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタン・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel2Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container"
        , name: "asOpenPaidHolidayKanriLayer"
        , url: URL_LOAD_LAYER_PAID_HOLIDAY_HISTORY
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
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
 * 所定時間設定タブ書き換え処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asRewriteFixedTimeSettings(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    //Ajax呼び出し
    aspit.ajaxJSON({
        selector: "#layerLevel1Container"
        , name: "asRewriteFixedTimeSettings"
        , url: URL_LOAD_VIEW07
        , data: vData
        , success: function (jsonData) {
            var i;
            var fixedTime_lastYear = jsonData["fixedTime_lastYear"];
            var fixedTime_thisYear = jsonData["fixedTime_thisYear"];
            var fixedTime_nextYear = jsonData["fixedTime_nextYear"];
            if (fixedTime_lastYear.length) {
                if (fixedTime_lastYear[0]["月所定時間"] !== "") {
                    for (i = 0; i < 12; i++) {
                        $("#getsudo_lastYear_" + i).text(fixedTime_lastYear[i]["月度"] + "(" + fixedTime_lastYear[i]["開始年月日"] + "～" + fixedTime_lastYear[i]["終了年月日"] + ")");
                        $("#dayCount_lastYear_" + i).text(fixedTime_lastYear[i]["日数"]);
                        var $fixedTime_lastYear = $("#fixedTime_lastYear_" + i);
                        $fixedTime_lastYear.val(fixedTime_lastYear[i]["月所定時間"]);
                        var $fixedDayCount_lastYear = $("#fixedDayCount_lastYear_" + i);
                        $fixedDayCount_lastYear.val(fixedTime_lastYear[i]["月所定日数"]);
                        $("#month_lastYear_" + i).val(fixedTime_lastYear[i]["月度"].split("月")[0]);
                        if (fixedTime_lastYear[i]["非活性判定クラス名"] === "") {
                            $fixedTime_lastYear.prop("disabled", false);
                            $fixedDayCount_lastYear.prop("disabled", false);
                        } else {
                            $fixedTime_lastYear.prop("disabled", true);
                            $fixedDayCount_lastYear.prop("disabled", true);
                        }
                    }
                }
            }
            if (fixedTime_thisYear.length) {
                if (fixedTime_thisYear[0]["月所定時間"] !== "") {
                    for (i = 0; i < 12; i++) {
                        $("#getsudo_thisYear_" + i).text(fixedTime_thisYear[i]["月度"] + "(" + fixedTime_thisYear[i]["開始年月日"] + "～" + fixedTime_thisYear[i]["終了年月日"] + ")");
                        $("#dayCount_thisYear_" + i).text(fixedTime_thisYear[i]["日数"]);
                        var $fixedTime_thisYear = $("#fixedTime_thisYear_" + i);
                        $fixedTime_thisYear.val(fixedTime_thisYear[i]["月所定時間"]);
                        var $fixedDayCount_thisYear = $("#fixedDayCount_thisYear_" + i);
                        $fixedDayCount_thisYear.val(fixedTime_thisYear[i]["月所定日数"]);
                        $("#month_thisYear_" + i).val(fixedTime_thisYear[i]["月度"].split("月")[0]);
                        if (fixedTime_thisYear[i]["非活性判定クラス名"] === "") {
                            $fixedTime_thisYear.prop("disabled", false);
                            $fixedDayCount_thisYear.prop("disabled", false);
                        } else {
                            $fixedTime_thisYear.prop("disabled", true);
                            $fixedDayCount_thisYear.prop("disabled", true);
                        }
                    }
                }
            }
            if (fixedTime_nextYear.length) {
                if (fixedTime_nextYear[0]["月所定時間"] !== "") {
                    for (i = 0; i < 12; i++) {
                        $("#getsudo_nextYear_" + i).text(fixedTime_nextYear[i]["月度"] + "(" + fixedTime_nextYear[i]["開始年月日"] + "～" + fixedTime_nextYear[i]["終了年月日"] + ")");
                        $("#dayCount_nextYear_" + i).text(fixedTime_nextYear[i]["日数"]);
                        var $fixedTime_nextYear = $("#fixedTime_nextYear_" + i);
                        $fixedTime_nextYear.val(fixedTime_nextYear[i]["月所定時間"]);
                        var $fixedDayCount_nextYear = $("#fixedDayCount_nextYear_" + i);
                        $fixedDayCount_nextYear.val(fixedTime_nextYear[i]["月所定日数"]);
                        $("#month_nextYear_" + i).val(fixedTime_nextYear[i]["月度"].split("月")[0]);
                        if (fixedTime_nextYear[i]["非活性判定クラス名"] === "") {
                            $fixedTime_nextYear.prop("disabled", false);
                            $fixedDayCount_nextYear.prop("disabled", false);
                        } else {
                            $fixedTime_nextYear.prop("disabled", true);
                            $fixedDayCount_nextYear.prop("disabled", true);
                        }
                    }
                }
            }
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * タブ切替処理。
 *
 * @param {object} vObj 押下されたタブのオブジェクト
 */
function asOnClickTab(vObj) {
    var checkNG = false;
    $(".criteria-tab-content").each(function () {
        if (!$(this).hasClass("display-none")) {
            var displayTab = $(this).attr("id");
            //表示画面の入力内容チェック
            if (!asjCheckInput(displayTab)) {
                checkNG = true;
                return false;
            }
            if (vObj.id === "criteriaTab_ouenSakiSettings") {
                //応援可否：有 の場合のみ応援設定タブに遷移できる
                var $ouenPropriety = $("#ouenPropriety");
                if ($ouenPropriety.val() !== "1") {
                    alert("応援者でない場合は、応援先店舗の設定は出来ません。");
                    if (displayTab === "criteriaTabContent_base") {
                        aspit.setFocus($ouenPropriety);
                    }
                    checkNG = true;
                    return false;
                }
            }
        }
    });
    if (checkNG) {
        return false;
    }

    var $criteriaArea = $("#criteriaArea");
    $criteriaArea.find(".criteria-tab-content").addClass("display-none");
    $criteriaArea.find(".criteria-tab-item-on").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $(vObj).addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
    var $resultContainer = $("#resultContainer");
    switch (vObj.id) {
        case "criteriaTab_base":
            //基本
            $("#criteriaTabContent_base").removeClass("display-none");
            $resultContainer.hide();
            break;
        case "criteriaTab_personalCost":
            //人件費
            $("#criteriaTabContent_personalCost").removeClass("display-none");
            $resultContainer.hide();
            break;
        case "criteriaTab_otherwise":
            //研修・警告
            $("#criteriaTabContent_otherwise").removeClass("display-none");
            $resultContainer.hide();
            if ($("#trainingBaseInfoExist").val() === "0") {
                //研修者設定が存在しない場合、研修者情報は非表示
                asTrainingInfoDisplay(0);
            }
            if ($("#hidRdoTrainingPeriodSettings_FromShainM").val() === "0") {
                //勤怠基本マスタに準拠
                if ($("#hidTrainingPeriod_FromBaseM_" + afStrEmployeeKubunName()).val() === "0") {
                    $(".trainingPeriod_Exist").hide();
                    $("#trainingPeriod_noExist").show();
                } else {
                    $("#trainingPeriod_noExist").hide();
                    $(".trainingPeriod_Exist").show();
                }
            }
            break;
        case "criteriaTab_workSettings":
            //勤務設定
            $("#criteriaTabContent_workSettings").removeClass("display-none");
            $resultContainer.hide();
            break;
        case "criteriaTab_fixedTimeSettings":
            //所定時間・日数
            $("#criteriaTabContent_fixedTimeSettings").removeClass("display-none");
            $resultContainer.hide();
            ///所定時間・日数タブ押下判断
            $("#fixedTimeSettingsTab").val("push");
            if ($("#fixedTimeSelect_lastYear").val() !== "" || $("#fixedTimeSelect_thisYear").val() !== "" || $("#fixedTimeSelect_nextYear").val() !== "") {
                //従業員設定がない場合、所定時間設定を取得する
                var sendArray = $(".fixed-time-select").toArray();
                asRewriteFixedTimeSettings(aspit.getFormData(null, sendArray, null));
            }
            break;
        case "criteriaTab_ouenSakiSettings":
            //応援設定
            $("#criteriaTabContent_ouenSakiSettings").removeClass("display-none");
            $resultContainer.show();
            //応援設定タブ押下判断
            $("#ouenSakiSettingsTab").val("push");
            var $selectOuenSakiSettings = $("#selectOuenSakiSettings");
            if ($selectOuenSakiSettings.val() === "1") {
                //応援設定再取得(※店舗変更時のみ)
                asSearchMeisai(aspit.getFormData(searchForm, null, null));
                $selectOuenSakiSettings.val("0");
            }
            break;
    }
}

/**
 * 警告メッセージ表示。
 *
 */
function asjDisplayWarningMassage() {
    // 更新モード時のみ警告メッセージ表示
    if ($("#shoriMode").val() === "update") {
        alert(WARNING_MESSAGE);
    }
}

/**
 * [店舗変更時処理] Ajaxにて勤怠基本マスタの研修情報を再取得する。
 *
 * @param {object} messageFlag 研修者確認＋ｼﾌﾄ確認アラートを出すかどうかのﾌﾗｸﾞ
 */
function asAjax_KintaiBaseHidden(messageFlag) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    var sendArray = $("#tenpo, #employeeKubun, #hidTraineeInfoModifiedBtnClickedFlag, #trainingBaseInfoExist, #fcMode").toArray();
    var data = aspit.getFormData(null, sendArray, null);

    //Ajax呼び出し
    aspit.ajaxJSON({
        selector: "#KintaiBase_hidden"
        , name: "asAjax_KintaiBaseHidden"
        , url: URL_LOAD_VIEW04
        , data: data
        , success: function (jsonData) { // 正常系処理
            asCreateHTML(jsonData);
        }
        , error: function () { // Ajaxエラー時処理
            $("#trainingBaseInfoExist").val("0");
            $("#hidTraineeInfoModifiedBtnClickedFlag").val("0");
        }
        , complete: function () { // 共通後処理
            $("#hidShainBaseInfoEditFlag").val("1");
            //再取得したデータを反映させるために初期化処理を行う(値はそのまま)
            asjSetTraineeInfo(0);
            //表示制御処理
            asTraineeControl();
            //研修者情報を確認してください、メッセージ
            if (messageFlag === 1) {
                asTabInfoConfirmAlert();
            } else {
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
    });
}

/**
 * 結果HTML返却処理。
 *
 * @param {object} vData  応援設定レイヤ書き換え用のデータ。レイヤ初期表示時はnull。
 */
function asCreateHTML(vData) {
    var traineeData = vData["traineeData"];
    $("#hidRdoTrainingPeriodKubun_FromBaseM_shain").val(traineeData["社員研修期間区分"]);
    $("#hidRdoTrainingPeriodMonthDayKubun_FromBaseM_shain").val(traineeData["社員研修在籍期間月日区分"]);
    $("#hidTrainingPeriod_FromBaseM_shain").val(traineeData["社員研修期間"]);
    $("#hidRdoTrainingPeriodKubun_FromBaseM_part").val(traineeData["ﾊﾟｰﾄ研修期間区分"]);
    $("#hidRdoTrainingPeriodMonthDayKubun_FromBaseM_part").val(traineeData["ﾊﾟｰﾄ研修在籍期間月日区分"]);
    $("#hidTrainingPeriod_FromBaseM_part").val(traineeData["ﾊﾟｰﾄ研修期間"]);
    $("#hidRdoTrainingPeriodKubun_FromBaseM_arbeit").val(traineeData["ｱﾙﾊﾞｲﾄ研修期間区分"]);
    $("#hidRdoTrainingPeriodMonthDayKubun_FromBaseM_arbeit").val(traineeData["ｱﾙﾊﾞｲﾄ研修在籍期間月日区分"]);
    $("#hidTrainingPeriod_FromBaseM_arbeit").val(traineeData["ｱﾙﾊﾞｲﾄ研修期間"]);
    if (traineeData["社員研修期間"] !== "0" || traineeData["ﾊﾟｰﾄ研修期間"] !== "0" || traineeData["ｱﾙﾊﾞｲﾄ研修期間"] !== "0") {
        $("#trainingBaseInfoExist").val("1");
        $("#BfrTrainingBaseInfoExist").val("1");
    } else {
        $("#trainingBaseInfoExist").val("0");
        $("#BfrTrainingBaseInfoExist").val("0");
    }
    var $paidHolidayKanriFlag = $("#paidHolidayKanriFlag");
    $paidHolidayKanriFlag.val(traineeData["有休管理設定ﾌﾗｸﾞ"]);
    if ($paidHolidayKanriFlag.val() === PAID_HOLIDAY_KANRI_UNUSED) {
        $("#paidHolidayKanri").addClass("display-none");
    }
}

/**
 * 研修情報のセット（研修・警告情報タブ）
 *
 * @param {object} ValueInitializeFlg
 */
function asjSetTraineeInfo(ValueInitializeFlg) {
    var $hidTrainingCompletionDate_FromShainM = $("#hidTrainingCompletionDate_FromShainM");
    //初期値の設定
    var $trainingPeriod = $("#trainingPeriod");
    if (ValueInitializeFlg === 1) {
        //研修者区分
        $("input[name=traineeKubun]").val([$("#hidRdoTraineeYesNo_FromShainM").val()]);
        //研修完了日
        if ($hidTrainingCompletionDate_FromShainM.val() !== "9999/99/99") {
            //年
            $("#trainingCompletionDate_Y").val($hidTrainingCompletionDate_FromShainM.val().slice(0, 4));
            //月
            $("#trainingCompletionDate_M").val($hidTrainingCompletionDate_FromShainM.val().slice(5, 7));
            //日
            $("#trainingCompletionDate_D").val($hidTrainingCompletionDate_FromShainM.val().slice(8, 10));
        } else {
            //年
            $("#trainingCompletionDate_Y").val("");
            //月
            $("#trainingCompletionDate_M").val("");
            //日
            $("#trainingCompletionDate_D").val("");
        }
        //研修期間設定
        $("input[name=trainingPeriodSettings]").val([$("#hidRdoTrainingPeriodSettings_FromShainM").val()]);
        //研修期間区分
        $("input[name=trainingPeriodKubun]").val([$("#hidRdoTrainingPeriodKubun_FromShainM").val()]);
        //月日区分
        $("input[name=enrollmentKubun]").val([$("#hidRdoTrainingPeriodMonthDayKubun_FromShainM").val()]);
        //研修期間
        $trainingPeriod.val($("#hidRdoTrainingPeriod_FromShainM").val());
    }

    //基本マスタのデータが存在したら、それをもとに研修完了日を計算
    var $trainingBaseInfoExist = $("#trainingBaseInfoExist");
    if ($trainingBaseInfoExist.val() - 0 === 1) {
        asTrainingInfoDisplay(1);
        asjCalcTrainingEnd_FromBaseM();
    } else {
        asTrainingInfoDisplay(0);
    }

    //研修修正ボタンの表示・非表示の設定
    var $trainingInfoModify = $("#trainingInfoModify");
    $trainingInfoModify.hide();
    var $hidTraineeInfoModifiedBtnClickedFlag = $("#hidTraineeInfoModifiedBtnClickedFlag");
    if ($hidTraineeInfoModifiedBtnClickedFlag.val() === "0") {
        if ($trainingBaseInfoExist.val() - 0 === 1) {
            if ($("#hidRdoTraineeYesNo_FromShainM").val() === "1") {
                $trainingInfoModify.show();
            } else if ($hidTrainingCompletionDate_FromShainM.val() !== "" && $hidTrainingCompletionDate_FromShainM.val() < "9999/99/99") {
                $trainingInfoModify.show();
            } else {
                //画像ボタン押下ﾌﾗｸﾞを立てておく
                $hidTraineeInfoModifiedBtnClickedFlag.val("1");
            }
        } else {
            $hidTraineeInfoModifiedBtnClickedFlag.val("1");
        }
    }
    //画像が非表示になったら、クリックされた時の処理を行っておく
    if ($hidTraineeInfoModifiedBtnClickedFlag.val() === "1") {
        asjTraineeKubunEdit_YESNO(1);
        asjTrainingPeriodSettingsEdit_YESNO(1);
        asjTrainingTankaEdit_YESNO(1);
        asjPrivateAreaEdit_YESNO(1);
        asjTrainingPeriodEdit_YESNO(1);
    }
    //研修期間テキストの初期値に０がセットされていたら、空白に戻す
    if ($trainingPeriod.val() === "0") {
        $trainingPeriod.val("");
    }
    asjRegisterTrainingEditInfoToHidden(); //研修textの保存領域初期化
    asjChangeTrainingPeriodSettings();
    //研修完了日編集可・不可の設定
    if ($("input[name=traineeKubun]:checked").val() === "1") {
        //研修者である
        asjTrainingCompletionDateEdit_YESNO(0);
        asTrainingPeriodDetailAreaDisplay(1);
    } else {
        //研修者ではない
        asjTrainingCompletionDateEdit_YESNO(1);
        asTrainingPeriodDetailAreaDisplay(0);
    }
    asjChangeTrainingPeriod($("input[name=trainingPeriodKubun]:checked").val());

    //表示制御処理
    asTraineeControl();
}

/**
 * 研修者の表示制御
 *
 */
function asTraineeControl() {
    //基本マスタのデータが存在したら、それをもとに研修完了日を再計算
    if ($("#hidTrainingPeriod_FromBaseM_" + afStrEmployeeKubunName()).val() !== "0") {
        asjCalcTrainingEnd_FromBaseM();
    }
    //研修枠のラジオボタンの使用制限
    asjTrainingRdoLockControl();

    //末尾部分の研修終了予定の再計算をする(研修期間ラジオボタン押下イベントで対応)
    asjChangeTrainingPeriod($("input[name=trainingPeriodKubun]:checked").val());

    //従業員区分or給与区分or所属店舗の編集ﾌﾗｸﾞを切る
    $("#hidShainBaseInfoEditFlag").val("0");
    //入社日の編集ﾌﾗｸﾞを切る
    $("#hidShainHireDateEditFlag").val("0");
}

/**
 * 店舗・新店舗変更時にメッセージを表示
 *
 */
function asTabInfoConfirmAlert() {
    var xMessage = "以下内容を確認してください\n";
    var xMsgCnt = 0;
    if (asTabInfoConfirmAlert_Etc()) {
        xMessage = xMessage + "・研修情報（研修・警告情報）\n";
        xMsgCnt++;
    }
    if ($("#workWarningKanriSettings").val() - 0 >= 0) {
        xMessage = xMessage + "・労働時間警告管理設定（研修・警告情報）\n";
        xMsgCnt++;
    }
    if (asTabInfoConfirmAlert_Work()) {
        xMessage = xMessage + "・シフトパターンの設定（勤務設定）\n";
        xMsgCnt++;
    }
    if ($("#shoriMode").val() === "insert" && $("#fixedTimeSettingsTab").val() === "push") {
        //新規登録で所定時間設定タブを１回以上押下している場合
        xMessage = xMessage + "・所定時間・日数の設定（所定時間・日数）\n";
        xMsgCnt++;
    }
    if (PAID_HOLIDAY_KANRI_FLAG) {
        //MAX(有休管理設定ﾌﾗｸﾞ)が管理する(自動付与あり)の場合
        xMessage = xMessage + "・有休管理\n";
        xMsgCnt++;
    }
    if (xMsgCnt > 0) {
        alert(xMessage);
    }
}

/**
 * 研修情報の表示・非表示
 *
 */
function asTrainingInfoDisplay(vFlg) {
    if (vFlg === 1) {
        $(".trainingInfoExist_No").hide();
        $(".trainingInfoExist_Yes").show();
    } else {
        $(".trainingInfoExist_Yes").hide();
        $(".trainingInfoExist_No").show();
    }
}

/**
 * 研修者区分のラジオボタン（編集可）・研修者区分ラベル(編集不可）のどちらかを表示
 *
 */
function asjTraineeKubunEdit_YESNO(EditFlg) {
    if (EditFlg === 1) {
        $("#rdoTraineeYesNo_noEdit").hide();
        $("#rdoTraineeYesNo_edit").show();
    } else {
        $("#rdoTraineeYesNo_edit").hide();
        $("#rdoTraineeYesNo_noEdit").show();
    }
}

/**
 * 研修期間設定区分のラジオボタン（編集可）・研修期間設定区分ラベル(編集不可) のどちらかを表示
 *
 */
function asjTrainingPeriodSettingsEdit_YESNO(EditFlg) {
    if (EditFlg === 1) {
        $("#rdoTrainingPeriodSettings_noEdit").hide();
        $("#rdoTrainingPeriodSettings_edit").show();
    } else {
        $("#rdoTrainingPeriodSettings_edit").hide();
        $("#rdoTrainingPeriodSettings_noEdit").show();
    }
}

/**
 * 研修期間区分のラジオボタン（編集可）・研修期間区分ラベル(編集不可) のどちらかを表示
 *
 */
function asjPrivateAreaEdit_YESNO(EditFlg) {
    if (EditFlg === 1) {
        $("#privateArea_noEdit").hide();
        $("#privateArea_edit").show();
    } else {
        $("#privateArea_edit").hide();
        $("#privateArea_noEdit").show();
    }
}

/**
 * 研修期間テキストボックス（編集可）・研修期間ラベル(編集不可) のどちらかを表示
 *
 */
function asjTrainingPeriodEdit_YESNO(EditFlg) {
    if (EditFlg === 1) {
        $("#trainingPeriod_noEdit").hide();
        if ($("input[name=trainingPeriodKubun]:checked").val() === "0") {
            //在籍期間
            $("#monthDayKubun").show();
        }
        $("#trainingPeriod").show();
    } else {
        $("#trainingPeriod").hide();
        $("#monthDayKubun").hide();
        $("#trainingPeriod_noEdit").show();
    }
}

/**
 * 研修単価ラジオボタン、テキストボックス（編集可）・研修単価ラベル(編集不可) のどちらかを表示
 *
 */
function asjTrainingTankaEdit_YESNO(EditFlg) {
    if (EditFlg === 1) {
        $(".trainingTanka_noEdit").hide();
        $(".trainingTanka_edit").show();
    } else {
        $(".trainingTanka_edit").hide();
        $(".trainingTanka_noEdit").show();
    }
}

/**
 * 研修情報hidden部分へ、現在の入力情報を保存
 *
 */
function asjRegisterTrainingEditInfoToHidden() {
    var $trainingPeriod = $("#trainingPeriod");
    switch ($("input[name=trainingPeriodKubun]:checked").val()) {
        case "0":
            //在籍期間
            switch ($("input[name=enrollmentKubun]:checked").val()) {
                case "0":
                    //月
                    $("#hidTrainingPeriod_1").val($trainingPeriod.val());
                    break;
                case "1":
                    //日
                    $("#hidTrainingPeriod_2").val($trainingPeriod.val());
                    break;
            }
            break;
        case "1":
            //勤務日数
            $("#hidTrainingPeriod_3").val($trainingPeriod.val());
            break;
        case "2":
            //勤務時間
            $("#hidTrainingPeriod_4").val($trainingPeriod.val());
            break;
    }
}

/**
 * (個人設定)勤怠マスタに準拠/個人設定　ラジオボタン切り替え時のイベント
 *
 */
function asjChangeTrainingPeriodSettings() {
    if ($("input[name=trainingPeriodSettings]:checked").val() === "0") {
        //勤怠基本マスタに準拠
        $("#privateArea").hide();
        $("#privateArea > *").hide();
        $("#masterArea").show();
        $("#masterArea > *").show();
        if ($("#hidTrainingPeriod_FromBaseM_" + afStrEmployeeKubunName()).val() === "0") {
            $(".trainingPeriod_Exist").hide();
            $("#trainingPeriod_noExist").show();
        } else {
            $("#trainingPeriod_noExist").hide();
            $(".trainingPeriod_Exist").show();
        }
    } else {
        //個人設定
        $("#masterArea").hide();
        $("#masterArea > *").hide();
        $("#privateArea").show();
        $("#privateArea > *").show();
        $("#privateArea_noEdit").hide();
    }
    asjChangeTrainingPeriod($("input[name=trainingPeriodKubun]:checked").val());
}

/**
 * 雇用形態のvalue値を引数として、"Shain"か"Part"か"Arbeit"かを判断し、文字列にて返す。
 *
 */
function afStrEmployeeKubunName() {
    var $employeeKubun = $("#employeeKubun");
    if ($employeeKubun.val() === "0") {
        return "shain";
    } else if ($employeeKubun.val() === "1") {
        return "part";
    } else {
        return "arbeit";
    }
}

/**
 * (個人設定)研修期間種ラジオボタン切り替え時のイベント
 *
 */
function asjChangeTrainingPeriod(xRdoValue) {
    var hireDate = $("#hireDate_Y").val() + "/" + ("0" + $("#hireDate_M").val()).slice(-2) + "/" + ("0" + $("#hireDate_D").val()).slice(-2);
    var $LabelOfNYUUSYABIYORI = $("#Label_Of_NYUUSYABIYORI");
    var $monthDayKubun = $("#monthDayKubun");
    var $trainingPeriodLabel_month_day = $("#trainingPeriodLabel_month_day");
    var $trainingPeriodLabel_period = $("#trainingPeriodLabel_period");
    var $trainingPeriod = $("#trainingPeriod");
    switch (xRdoValue) {
        case "0":
            //在籍期間
            if ($("#hidTraineeInfoModifiedBtnClickedFlag").val() === "1") {
                $monthDayKubun.show();
            }
            $LabelOfNYUUSYABIYORI.text("入社日(" + hireDate + ")より");
            asjChangeMonthDayKubun($("input[name=enrollmentKubun]:checked").val());
            break;
        case "1":
            //勤務日数
            $monthDayKubun.hide();
            $LabelOfNYUUSYABIYORI.text("");
            $trainingPeriodLabel_month_day.text("日（実労働日数）");
            $trainingPeriodLabel_period.text("");
            $trainingPeriodLabel_month_day.css("width", "120px");
            $trainingPeriod.attr("maxLength", 3);
            $trainingPeriod.val($("#hidTrainingPeriod_3").val());
            break;
        case "2":
            //勤務時間
            $monthDayKubun.hide();
            $LabelOfNYUUSYABIYORI.text("");
            $trainingPeriodLabel_month_day.text("時間（実労働時間）");
            $trainingPeriodLabel_period.text("");
            $trainingPeriodLabel_month_day.css("width", "120px");
            $trainingPeriod.attr("maxLength", 3);
            $trainingPeriod.val($("#hidTrainingPeriod_4").val());
            break;
    }
}

/**
 * (個人設定)研修期間単位（月or日）ラジオボタン切り替え時のイベント
 *
 */
function asjChangeMonthDayKubun(xRdoValue) {
    var $trainingPeriod = $("#trainingPeriod");
    switch (xRdoValue) {
        case "0":
            //月
            $trainingPeriod.attr("maxLength", 2);
            $trainingPeriod.val($("#hidTrainingPeriod_1").val());
            break;
        case "1":
            //日
            $trainingPeriod.attr("maxLength", 3);
            $trainingPeriod.val($("#hidTrainingPeriod_2").val());
            break;
    }
    asjReCalcTrainingEndDate();
}

/**
 * 研修完了日のテキストボックス（編集可）・研修完了日ラベル(修正状態なら空白){(編集不可} のどちらかを表示
 *
 */
function asjTrainingCompletionDateEdit_YESNO(EditFlg) {
    var $trainingCompletionDateArea_noEdit = $("#trainingCompletionDateArea_noEdit");
    if (EditFlg === 1) {
        $trainingCompletionDateArea_noEdit.hide();
        $("#trainingCompletionDateArea_edit").show();
        $(".training-tanka").hide();
    } else {
        $("#trainingCompletionDateArea_edit").hide();
        $(".training-tanka").show();
        if ($("input[name=traineeKubun]:checked").val() === "1") {
            //研修者である場合は、研修完了日を空白にする
            $trainingCompletionDateArea_noEdit.text("");
        }
        $trainingCompletionDateArea_noEdit.show();
    }
}

/**
 * 研修情報の研修期間部分の表示・非表示を制御する（研修者である・研修者でない  によって切り替える）
 *
 */
function asTrainingPeriodDetailAreaDisplay(vFlg) {
    if (vFlg === 0) {
        $("#masterArea").hide();
        $("#privateArea").hide();
        $("#trainingPeriod_top").hide();
    } else {
        if ($("#hidRdoTrainingPeriodSettings_FromShainM").val() === "1") {
            //勤怠基本マスタに準拠
            $("#masterArea").show();
        } else {
            //個人設定
            $("#privateArea").show();
        }
        asjChangeTrainingPeriodSettings(); //#masterAreaと#privateArea内の表示を制御する
        $("#trainingPeriod_top").show();
    }
}

/**
 * (勤怠基本マスタに準拠)研修予定完了日の計算・表示
 *
 */
function asjCalcTrainingEnd_FromBaseM() {
    var employeeKubunName;
    var hireDate = $("#hireDate_Y").val() + "/" + ("0" + $("#hireDate_M").val()).slice(-2) + "/" + ("0" + $("#hireDate_D").val()).slice(-2);
    var traineeEndDate = new Date(hireDate);
    var strTraineeEndDate;
    //従業員区分名を取得
    employeeKubunName = afStrEmployeeKubunName();

    var $hidRdoTrainingPeriodKubun_FromBaseM = $("#hidRdoTrainingPeriodKubun_FromBaseM_" + employeeKubunName);
    var $hidTrainingPeriod_FromBaseM = $("#hidTrainingPeriod_FromBaseM_" + employeeKubunName);
    if ($hidRdoTrainingPeriodKubun_FromBaseM.val() === "0") {
        //在籍期間
        //勤怠基本データより、在籍期間計算での研修終了日の計算
        $("#trainingPeriodKubunLabel").text("在籍期間");
        if ($("#hidRdoTrainingPeriodMonthDayKubun_FromBaseM_" + employeeKubunName).val() === "0") {
            //月単位
            traineeEndDate.setMonth(traineeEndDate.getMonth() + ($hidTrainingPeriod_FromBaseM.val() - 0));
            traineeEndDate.setDate(traineeEndDate.getDate() - 1);
            strTraineeEndDate = traineeEndDate.getFullYear() + "/" + ("0" + (traineeEndDate.getMonth() + 1)).slice(-2) + "/" + ("0" + traineeEndDate.getDate()).slice(-2);
            $("#trainingPeriodLabel_base").text("入社日(" + hireDate + ")より" + $hidTrainingPeriod_FromBaseM.val() + "ヶ月[" + strTraineeEndDate + "まで]");
        } else {
            //日単位
            traineeEndDate.setDate(traineeEndDate.getDate() + ($hidTrainingPeriod_FromBaseM.val() - 0));
            traineeEndDate.setDate(traineeEndDate.getDate() - 1);
            strTraineeEndDate = traineeEndDate.getFullYear() + "/" + ("0" + (traineeEndDate.getMonth() + 1)).slice(-2) + "/" + ("0" + traineeEndDate.getDate()).slice(-2);
            $("#trainingPeriodLabel_base").text("入社日(" + hireDate + ")より" + $hidTrainingPeriod_FromBaseM.val() + "日[" + strTraineeEndDate + "まで]");
        }
    } else if ($hidRdoTrainingPeriodKubun_FromBaseM.val() === "1") {
        //勤務日数
        //勤怠基本データより、勤務日数計算での研修終了日の計算
        traineeEndDate.setMonth(traineeEndDate.getMonth() + ($hidTrainingPeriod_FromBaseM.val() - 0));
        traineeEndDate.setDate(traineeEndDate.getDate() - 1);
        $("#trainingPeriodKubunLabel").text("勤務日数");
        $("#trainingPeriodLabel_base").text($hidTrainingPeriod_FromBaseM.val() + "日（実労働日数）");
    } else {
        $("#trainingPeriodKubunLabel").text("勤務時間");
        $("#trainingPeriodLabel_base").text($hidTrainingPeriod_FromBaseM.val() + "時間（実労働時間）");
    }
    $("#trainingPeriod_noExist").hide();
    $(".trainingPeriod_Exist").show();
}

/**
 * 給与情報と従業員区分（基本情報タブ）より、研修者情報のラジオボタンの使用制限を行う
 *
 */
function asjTrainingRdoLockControl() {
    //基本マスタに研修情報が登録されていて、なおかつ、従業員区分・給与区分・所属店舗について変更があること
    if ($("#trainingBaseInfoExist").val() === "1") {
        if ($("#hidTrainingPeriod_FromBaseM_" + afStrEmployeeKubunName()).val() !== "0") {	//勤怠基本マスタ研修情報の該当社員区分の設定あり
            asjTrainingRdoLock(0);
        } else {
            //勤怠基本マスタ研修情報の該当社員区分の設定なし
            //準拠/個人ラジオボタンだけロック
            asjTrainingRdoLock(3);
            if (afMasterTargetDataNone()) {
                //基本マスタに準拠できませんの表示
                $("#masterArea").show();
                $("#privateArea").hide();
                $(".trainingPeriod_Exist").hide();
                $("#privateArea_noEdit").hide();
                $("#trainingPeriod_noExist").show();
            }
        }
    }
}

/**
 * 各ラジオボタンのロック制御（ロック・復元）を行う
 *
 * @param   LockFlg  →  2:研修ラジオボタン全ロック　(上下ロック)
 *                        1:研修期間設定区分ラジオボタンのみロック,他は復元(上解除・下ロック)
 *                        3:研修期間区分ラジオボタンのみロック，他は復元(上ロック・下解除)
 *                        0:全復元(上下解除)
 */
function asjTrainingRdoLock(LockFlg) {
    //研修期間設定区分：個人設定
    var PRIVATE = "1";
    //研修期間区分：在籍期間
    var ENROLLMENT = "0";
    if (LockFlg === 2) {
        //個人設定にして、イベント処理を通し、ロック
        $("input[name=trainingPeriodSettings]").val(["1"]);
        asjChangeTrainingPeriodSettings();
        asjUseOrLockTrainingPeriodSettings("0");
        $("#trainingperiodsettings-" + PRIVATE).prop("disabled", false); //個人設定のみ活性
        //在籍期間にして、イベント処理を通し、ロック
        $("input[name=trainingPeriodKubun]").val(["0"]);
        asjChangeTrainingPeriod($("input[name=trainingPeriodKubun]:checked").val());
        asjUseOrLockTrainingPeriodKubun("0");
        $("#trainingperiodkubun-" + ENROLLMENT).prop("disabled", false); //在籍期間のみ活性
    } else if (LockFlg === 1) {
        //準拠or個人設定ラジオボタンのロックは解除し、復元
        asjUseOrLockTrainingPeriodSettings("1");
        $("input[name=trainingPeriodSettings]").val([$("#hidRdoTrainingPeriodSettings_FromShainM").val()]);
        asjChangeTrainingPeriodSettings();
        //在籍期間にして、イベント処理を通し、ロック
        $("input[name=trainingPeriodKubun]").val(["0"]);
        asjChangeTrainingPeriod($("input[name=trainingPeriodKubun]:checked").val());
        asjUseOrLockTrainingPeriodKubun("0");
        $("#trainingperiodkubun-" + ENROLLMENT).prop("disabled", false); //在籍期間のみ活性
        //在籍期間のみ活性
    } else if (LockFlg === 0) {
        //ロックを外す
        asjUseOrLockTrainingPeriodKubun("1");
        asjUseOrLockTrainingPeriodSettings("1");
        if ($("#trainingPeriod").val() === "") {
            //社員マスタの研修期間設定区分で、初期化
            $("input[name=trainingPeriodSettings]").val([$("#hidRdoTrainingPeriodSettings_FromShainM").val()]);
            //社員マスタの研修期間区分で初期化
            $("input[name=trainingPeriodKubun]").val([$("#hidRdoTrainingPeriodKubun_FromShainM").val()]);
        }
        //イベント処理を通す
        asjChangeTrainingPeriodSettings();
        asjChangeTrainingPeriod($("input[name=trainingPeriodKubun]:checked").val());
    } else {	//LockFlg=3の場合
        //個人設定にして、イベント処理を通し、ロック
        $("input[name=trainingPeriodSettings]").val(["1"]);
        asjChangeTrainingPeriodSettings();
        asjUseOrLockTrainingPeriodSettings("0");
        $("#trainingperiodsettings-" + PRIVATE).prop("disabled", false); //個人設定のみ活性
        //在籍期間など下のラジオボタンのロックは解除し、復元
        asjUseOrLockTrainingPeriodKubun("1");
        $("input[name=trainingPeriodKubun]").val([$("#hidRdoTrainingPeriodKubun_FromShainM").val()]);
        asjChangeTrainingPeriod($("input[name=trainingPeriodKubun]:checked").val());
    }

    //研修期間部（研修情報の詳細）を表示するかどうかの判断
    if ($("input[name=traineeKubun]:checked").val() === "1") {
        //研修者である
        asTrainingPeriodDetailAreaDisplay(1);
    } else {
        //研修者ではない
        asTrainingPeriodDetailAreaDisplay(0);
    }
    //｢研修修正ボタン」が押された状態かどうかを判別し、研修情報の編集可か編集不可かを切り替える
    if ($("#hidTraineeInfoModifiedBtnClickedFlag").val() === "1") {
        asjTraineeKubunEdit_YESNO(1);
        asjTrainingPeriodSettingsEdit_YESNO(1);
        asjTrainingTankaEdit_YESNO(1);
        asjPrivateAreaEdit_YESNO(1);
        asjTrainingPeriodEdit_YESNO(1);
    } else {
        asjTraineeKubunEdit_YESNO(0);
        asjTrainingPeriodSettingsEdit_YESNO(0);
        asjTrainingTankaEdit_YESNO(0);
        asjPrivateAreaEdit_YESNO(0);
        asjTrainingPeriodEdit_YESNO(0);
    }
}

/**
 * (個人設定)研修期間設定2種のロック・アンロック
 *
 */
function asjUseOrLockTrainingPeriodSettings(UseFlg) {
    if (UseFlg === "0") {
        $("input[name=trainingPeriodSettings]").prop("disabled", true);
    } else {
        $("input[name=trainingPeriodSettings]").prop("disabled", false);
    }
}

/**
 * (個人設定)研修期間3種のロック・アンロック
 *
 */
function asjUseOrLockTrainingPeriodKubun(UseFlg) {
    if (UseFlg === "0") {
        $("input[name=trainingPeriodKubun]").prop("disabled", true);
    } else {
        $("input[name=trainingPeriodKubun]").prop("disabled", false);
    }
}

/**
 * 店舗・新店舗変更時の研修情報確認アラートを出すかどうかを返す
 *
 */
function asTabInfoConfirmAlert_Etc() {
    //条件(研修・警告タブ)：研修者である＆
    //        勤怠基本マスタ研修情報の存在（＝赤文字警告以外）＆
    //            旧店舗＜＞新店舗
    var $trainingBaseInfoExist = $("#trainingBaseInfoExist");
    if ($("input[name=traineeKubun]:checked").val() === "1") {
        //研修者である
        if ($trainingBaseInfoExist.val() === "1") {
            return true;
        }
    }
    //条件：研修情報使用 可・不可が変わったとき
    var $BfrTrainingBaseInfoExist = $("#BfrTrainingBaseInfoExist");
    if ($BfrTrainingBaseInfoExist.val() !== $trainingBaseInfoExist.val()) {
        $BfrTrainingBaseInfoExist.val($trainingBaseInfoExist.val());
        return true;
    }

    return false;
}

/**
 * 店舗・新店舗変更時の勤務設定タブ確認アラートを出すかどうかを返す
 *
 */
function asTabInfoConfirmAlert_Work() {
    var xIdx;
    var xId;
    for (xIdx = 0; xIdx <= 7; xIdx++) {
        xId = String(xIdx);
        if ($("#shiftPattern_" + xId).val() !== "-1") {
            return true;
        }
    }
    return false;
}

/**
 * [企業変更時処理] Ajaxにて労働時間警告管理設定の研修情報を再取得する。
 *
 */
function asAjax_WorkWarningSettingsSelect() {
	aspit.log("asAjax_WorkWarningSettingsSelect：開始");
    //処理待ち画像表示
    aspit.openLoadingWait();
    var sendArray = $("#tenpo").toArray();
    var data = aspit.getFormData(null, sendArray, null);

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asAjax_WorkWarningSettingsSelect"
        , url: URL_LOAD_VIEW05
        , data: data
        , success: function (jsonData) { // 正常系処理
            //労働時間警告管理設定セレクトの書き換え処理
            asRewriteWorkWarningKanriSettingsList(jsonData);
        }
    });
}

/**
 * 労働時間警告管理設定セレクト書き換え処理。
 *
 * @param vData jsonデータ
 */
function asRewriteWorkWarningKanriSettingsList(vData) {
    var kigyoChangePatternList = vData["kigyoChangePatternList"];
    if (kigyoChangePatternList) {
        var $workWarningKanriSettings = jQuery("#workWarningKanriSettings");
        $workWarningKanriSettings.empty();
        $("<option>").attr("value", "-1").text("").appendTo($workWarningKanriSettings);
        for (var i = 0; i < kigyoChangePatternList.length; i++) {
            var kigyoChangePattern = kigyoChangePatternList[i];
            $("<option>").attr("value", kigyoChangePattern["code"]).text(kigyoChangePattern["name"]).appendTo($workWarningKanriSettings);
        }
        $workWarningKanriSettings.children("option[value=" + $("#hidWorkWarningKanriSettings").val() + "]").prop("selected", true);
        if (!$workWarningKanriSettings.children("option:selected").length) {
            $workWarningKanriSettings.children("option:first").prop("selected", true);
        }
    }
}

/**
 * 勤怠基本マスタ情報を取得する（応援可能先タブの制御用）。
 *
 */
function asOnchangeTenpo_GetKintaiBaseInfo() {
    //処理待ち画像表示
    aspit.openLoadingWait();
    var sendArray = $("#tenpo").toArray();
    var data = aspit.getFormData(null, sendArray, null);

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asOnchangeTenpo_GetKintaiBaseInfo"
        , url: URL_LOAD_VIEW06
        , data: data
        , success: function (jsonData) { // 正常系処理
            //勤怠基本マスタ情報を元に、応援可能先タブの制御を行う
            //交通費支払元を設定
            $(".ouen-flag").each(function () {
                if ($(this).prop("checked")) {
                    $(this).parent().parent().find(".traffic-cost-payment-moto").val([jsonData["trafficCostPaymentMoto"]]);
                }
            });
        }
        , error: function () { // Ajaxエラー時処理
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * シフトパターンリスト作成。
 *
 * @param {boolean} vNeedCloseLoadingWait 処理待ち画像非表示化が必要ならTrue（不要のときは未指定 or False）
 */
function asLoadShiftPattern(vNeedCloseLoadingWait) {
	aspit.log("asLoadShiftPattern：開始");
    //処理待ち画像表示
    aspit.openLoadingWait();

    if ($("#shoriMode").val() === "insert") {
        if ($(searchForm.fcMode).val() === "1") {
            //ジー
            $("#kigyoCode_getList").val($("#kigyo").val());
        } else {
            //本部
            $("#kigyoCode_getList").val($("#workComCode").val());
        }
    } else {
        $("#kigyoCode_getList").val($("#argument_kigyoCode").val());
    }
    $("#tenpoCode").val($("#tenpo").val().slice(-4));
    $("#newTenpoCode").val($("#newTenpo").val().slice(-4));
    var $formShiftPattern = $("#formShiftPatternGetList");
    var data = aspit.getFormData($formShiftPattern, null, null);

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asLoadShiftPattern"
        , url: $formShiftPattern.prop("action")
        , data: data
        , success: function (jsonData) { // 正常系処理
            asRewriteShiftPattern(jsonData);
        }
        , error: function () { // Ajaxエラー時処理
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            if (vNeedCloseLoadingWait) {
                aspit.closeLoadingWait();
            }
        }
    });
}

/**
 * シフトパターンリスト書き換え処理。
 *
 * @param vData jsonデータ
 */
function asRewriteShiftPattern(vData) {
    var shiftPatternList = vData["list"];
    for (var idx = 0; idx <= 7; idx++) {
        var $shiftPattern = jQuery("#shiftPattern_" + idx);
        $shiftPattern.empty();
        $("<option>").attr("value", "-1").text("設定なし").appendTo($shiftPattern);
        $("<option>").attr("value", "0").text("自由設定").appendTo($shiftPattern);
        if (shiftPatternList) {
            for (var i = 0; i < shiftPatternList.length; i++) {
                var shiftPattern = shiftPatternList[i];
                $("<option>").attr("value", shiftPattern["ﾊﾟﾀｰﾝｺｰﾄﾞ"]).text(shiftPattern["ﾊﾟﾀｰﾝ名称"]).appendTo($shiftPattern);
            }
            var $hidShiftPattern = jQuery("#hidShiftPattern_" + idx);
            $shiftPattern.children("option[value=" + $hidShiftPattern.val() + "]").prop("selected", true);
            if ($hidShiftPattern.val() !== $shiftPattern.val()) {
                //前回登録したシフトパターンがセレクトボックスになければ、「自由設定」にする
                $shiftPattern.children("option[value=0]").prop("selected", true);
            }
        }
        asjOnchangeWorkStartKubun(idx);
    }
}

/**
 * (個人設定)末尾ラベル部分の日付の再計算
 *
 */
function asjReCalcTrainingEndDate() {
    var hireDate = $("#hireDate_Y").val() + "/" + ("0" + $("#hireDate_M").val()).slice(-2) + "/" + ("0" + $("#hireDate_D").val()).slice(-2);
    var traineeEndDate = new Date(hireDate);
    var strTraineeEndDate;
    var $trainingPeriodLabel_month_day = $("#trainingPeriodLabel_month_day");
    $trainingPeriodLabel_month_day.css("width", "30px");
    var $trainingPeriod = $("#trainingPeriod");
    var $hidShainHireDateEditFlag = $("#hidShainHireDateEditFlag");
    switch ($("input[name=enrollmentKubun]:checked").val()) {
        case "0":
            //月
            $trainingPeriodLabel_month_day.text("ヶ月");
            if (($trainingPeriod.val() - 0 > 0 && isNaN($trainingPeriod.val() - 0) === false) || $hidShainHireDateEditFlag.val() === 1) {	//研修期間テキストが入力されているか、入社日が変更されていたら、それをもとに再計算
                traineeEndDate.setMonth(traineeEndDate.getMonth() + ($trainingPeriod.val() - 0));
                traineeEndDate.setDate(traineeEndDate.getDate() - 1);
                strTraineeEndDate = traineeEndDate.getFullYear() + "/" + ("0" + (traineeEndDate.getMonth() + 1)).slice(-2) + "/" + ("0" + traineeEndDate.getDate()).slice(-2);
                if (strTraineeEndDate < hireDate) {
                    strTraineeEndDate = hireDate;
                }
                $("#trainingPeriodLabel_period").text("[" + strTraineeEndDate + "まで]");
            } else {
                $("#trainingPeriodLabel_period").text("");
            }
            break;
        case "1":
            //日
            $trainingPeriodLabel_month_day.text("日");
            if (($trainingPeriod.val() - 0 > 0 && isNaN($trainingPeriod.val() - 0) === false) || $hidShainHireDateEditFlag.val() === 1) {	//研修期間テキストが入力されているか、入社日が変更されていたら、それをもとに再計算
                traineeEndDate.setDate(traineeEndDate.getDate() + ($trainingPeriod.val() - 0));
                traineeEndDate.setDate(traineeEndDate.getDate() - 1);
                strTraineeEndDate = traineeEndDate.getFullYear() + "/" + ("0" + (traineeEndDate.getMonth() + 1)).slice(-2) + "/" + ("0" + traineeEndDate.getDate()).slice(-2);
                if (strTraineeEndDate < hireDate) {
                    strTraineeEndDate = hireDate;
                }
                $("#trainingPeriodLabel_period").text("[" + strTraineeEndDate + "まで]");
            } else {
                $("#trainingPeriodLabel_period").text("");
            }
            break;
    }
}

/**
 * 新店開始日の日付妥当性判断と新店舗/新部署の操作可否制御とｼﾌﾄﾊﾟﾀｰﾝﾘｽﾄの変更
 *
 */
function asjCheckTenpoStart() {
    var xYear = $("#newTenpoStartDate_Y").val();
    var xMonth = $("#newTenpoStartDate_M").val();
    var xDay = $("#newTenpoStartDate_D").val();
    var xDate = new Date(xYear, xMonth - 1, xDay);
    var xDisabled = false;
    if (xYear === "") {
        xDisabled = true;
    }
    if (xMonth - 1 !== xDate.getMonth()) {
        xDisabled = true;
    }
    if (xDisabled) {
        $("#newTenpo").prop("disabled", true);
        $("#newBusho").prop("disabled", true);
    } else {
        $("#newTenpo").prop("disabled", false);
        $("#newBusho").prop("disabled", false);
    }
    if ($("#initializeFlag").val() === "0") {
        asLoadShiftPattern(true);
    }
}

/**
 * 新店開始日の日付妥当性判断と新店舗/新部署の操作可否制御
 *
 */
function asjCheckNewTankaStartDate() {
    var xYear = $("#newTankaStartDate_Y").val();
    var xMonth = $("#newTankaStartDate_M").val();
    var xDay = $("#newTankaStartDate_D").val();
    var xDate = new Date(xYear, xMonth - 1, xDay);
    var xDisabled = false;
    if (xYear === "") {
        xDisabled = true;
    }
    if (xMonth - 1 !== xDate.getMonth()) {
        xDisabled = true;
    }
    if (xDisabled) {
        $("#newBaseTanka").prop("disabled", true);
        $("#newTanka1").prop("disabled", true);
        $("#newTanka2").prop("disabled", true);
        $("#newTanka3").prop("disabled", true);
        $("#newTanka4").prop("disabled", true);
        $("#newTankaUpKubun").prop("disabled", true);
        $("#newSalaryOfDay").prop("disabled", true);
        $("#newSalaryOfMonth").prop("disabled", true);
    } else {
        $("#newBaseTanka").prop("disabled", false);
        $("#newTanka1").prop("disabled", false);
        $("#newTanka2").prop("disabled", false);
        $("#newTanka3").prop("disabled", false);
        $("#newTanka4").prop("disabled", false);
        $("#newTankaUpKubun").prop("disabled", false);
        $("#newSalaryOfDay").prop("disabled", false);
        $("#newSalaryOfMonth").prop("disabled", false);
    }
}

/**
 * 新交通費開始日の日付妥当性判断と新交通費の操作可否制御
 *
 */
function asjCheckNewTrafficCostStartDate() {

    var xYear = $("#newTrafficCostStartDate_Y").val();
    var xMonth = $("#newTrafficCostStartDate_M").val();
    var xDay = $("#newTrafficCostStartDate_D").val();

    var xDate = new Date(xYear, xMonth - 1, xDay);

    var xDisabled = false;
    if (xYear === "") {
        xDisabled = true;
    }

    if (xMonth - 1 !== xDate.getMonth()) {
        xDisabled = true;
    }

    if (xDisabled) {
        $("#newTrafficCost").prop("disabled", true);
    } else {
        $("#newTrafficCost").prop("disabled", false);
    }
}

/**
 * 全店舗応援チェックのdisabled制御
 *
 */
function asSetDisable_OuenTenpo() {
    var $ouenTrafficCost = $(".ouen-traffic-cost");
    var $ouenFlag = $(".ouen-flag");
    var $tankaUpSettings = $(".tanka-up-settings");
    var $selectAllCancel = $("#selectAllCancel");
    if ($("#allTenpoOuen").prop("checked")) {
        //全店舗応援チェックの場合
        $ouenFlag.prop("disabled", true);
        $ouenTrafficCost.find("input[type='text']").prop("disabled", true);
        $ouenTrafficCost.find("input[type='radio']").prop("disabled", true);
        $ouenTrafficCost.css("color", "gray");
        $tankaUpSettings.find("input[type='text']").prop("disabled", true);
        $tankaUpSettings.find("select").prop("disabled", true);
        $selectAllCancel.css("color", "gray");
        $selectAllCancel.prop("disabled", true);
    } else {
        //全店舗応援チェック解除の場合
        $ouenFlag.prop("disabled", false);
        $ouenFlag.each(function () {
            var $thisOuenTrafficCost = $(this).parent().parent().find(".ouen-traffic-cost");
            var $thisTankaUpSettings = $(this).parent().parent().find(".tanka-up-settings");
            if ($(this).prop("checked")) {
                $thisOuenTrafficCost.find("input[type='text']").prop("disabled", false);
                $thisOuenTrafficCost.find("input[type='radio']").prop("disabled", false);
                $thisOuenTrafficCost.css("color", "black");
                $thisTankaUpSettings.find("input[type='text']").prop("disabled", false);
                $thisTankaUpSettings.find("select").prop("disabled", false);
            } else {
                $thisOuenTrafficCost.find("input[type='text']").prop("disabled", true);
                $thisOuenTrafficCost.find("input[type='radio']").prop("disabled", true);
                $thisOuenTrafficCost.css("color", "gray");
                $thisTankaUpSettings.find("input[type='text']").prop("disabled", true);
                $thisTankaUpSettings.find("select").prop("disabled", true);
            }
        });
        $selectAllCancel.css("color", "black");
        $selectAllCancel.prop("disabled", false);
    }
}

/**
 * 選択応援店舗チェックのdisabled制御
 *
 * @param vObject
 */
function asSetDisabled_OuenTrafficCost(vObject) {
    var $ouenTrafficCost = vObject.parent().parent().find(".ouen-traffic-cost");
    var $tankaUpSettings = vObject.parent().parent().find(".tanka-up-settings");
    if (vObject.prop("checked")) {
        //選択応援店舗チェックの場合
        $ouenTrafficCost.find("input[type='text']").prop("disabled", false);
        $ouenTrafficCost.find("input[type='radio']").prop("disabled", false);
        $ouenTrafficCost.css("color", "black");
        $tankaUpSettings.find("input[type='text']").prop("disabled", false);
        $tankaUpSettings.find("select").prop("disabled", false);
    } else {
        //選択応援店舗チェック解除の場合
        $ouenTrafficCost.find("input[type='text']").prop("disabled", true);
        $ouenTrafficCost.find("input[type='radio']").prop("disabled", true);
        $ouenTrafficCost.css("color", "gray");
        $tankaUpSettings.find("input[type='text']").prop("disabled", true);
        $tankaUpSettings.find("select").prop("disabled", true);
    }
}

/**
 * 応援店舗チェックの全選択解除
 *
 */
function asSetClear_OuenTenpo() {
    var $ouenTrafficCost = $(".ouen-traffic-cost");
    var $tankaUpSettings = $(".tanka-up-settings");
    if (confirm("全ての店舗選択を解除してもよろしいですか？")) {
        $(".ouen-flag").prop("checked", false);
        $ouenTrafficCost.find("input[type='text']").prop("disabled", true);
        $ouenTrafficCost.find("input[type='radio']").prop("disabled", true);
        $ouenTrafficCost.css("color", "gray");
        $tankaUpSettings.find("input[type='text']").prop("disabled", true);
        $tankaUpSettings.find("select").prop("disabled", true);
        isModified_meisaiOuenForm = true;
    }
}

/**
 * 店舗・新店舗変更時に店舗名表示部（ラベル）初期化
 *
 */
function asTenpoLblDisplayInit() {
    $("#tenpoName").html(jQuery("#tenpo").children(":selected").text());
    if (!$("#newTenpo").attr("disabled")) {
        $("#newTenpoName").html(jQuery("#newTenpo").children(":selected").text());
    } else {
        $("#newTenpoName").html("");
    }
}

/**
 * 給与区分の変更時処理。
 *
 */
function asChangeSalaryKubun() {
    //未入力項目の初期化
    var salaryObjectId = "#salaryOfMonth,#newSalaryOfMonth,#changeTankaExcludedMoney";  //月給
    salaryObjectId += ",#salaryOfDay,#newSalaryOfDay";  //日給
    salaryObjectId += ",#baseTanka,#tanka1,#tanka2,#tanka3,#tanka4,#newBaseTanka,#newTanka1,#newTanka2,#newTanka3,#newTanka4";  //時給
    var $salaryObject = $(salaryObjectId);
    $salaryObject.each(function () {
        if ($(this).val() === "") {
            $(this).val("0");
        }
    });
    var $salaryOfHour = $(".salary-of-hour");
    var $salaryOfDay = $(".salary-of-day");
    var $salaryOfMonth = $(".salary-of-month");
    switch ($(searchForm.salaryKubun).filter(":checked").val()) {
        case "0":
            //月給
            $salaryOfHour.hide();
            $salaryOfDay.hide();
            $salaryOfMonth.show();
            break;
        case "1":
            //日給
            $salaryOfHour.hide();
            $salaryOfDay.show();
            $salaryOfMonth.hide();
            break;
        case "2":
            //時給
            $salaryOfHour.show();
            $salaryOfDay.hide();
            $salaryOfMonth.hide();
            break;
    }
}

/**
 * 交通費適用区分の変更時処理。
 *
 */
function asChangeTrafficCostKubun() {
    //未入力項目の初期化
    var trafficCostObjectId = "#trafficCost,#newTrafficCost";  //交通費
    trafficCostObjectId += ",#myCarDistance";  //マイカー通勤
    var $trafficCostObject = $(trafficCostObjectId);
    $trafficCostObject.each(function () {
        if ($(this).val() === "") {
            $(this).val("0");
        }
    });
    var $myCar = $(".my-car");
    var $trafficCost = $(".traffic-cost");
    var $trafficCostSupplyKubun = jQuery("#trafficCostSupplyKubun");
    $trafficCostSupplyKubun.children().remove();
    switch ($(searchForm.trafficCostKubun).filter(":checked").val()) {
        case "1":
            //交通費
            $myCar.hide();
            $trafficCost.show();
            $trafficCostSupplyKubun.append($("<option>").html("月単位").val("0"));
            break;
        case "2":
            //マイカー通勤
            $myCar.show();
            $trafficCost.hide();
            break;
    }
    $trafficCostSupplyKubun.append($("<option>").html("日単位").val("1"));
    $trafficCostSupplyKubun.append($("<option>").html("日単位(上限あり)").val("2"));
    var $hidTrafficCostSupplyKubun = $("#hidTrafficCostSupplyKubun");
    if ($hidTrafficCostSupplyKubun.val() !== "") {
        //更新時の初期表示のみ値を指定する
        $trafficCostSupplyKubun.val($hidTrafficCostSupplyKubun.val());
    }
    $hidTrafficCostSupplyKubun.val("");
    asChangeTrafficCostSupplyKubun();
}

/**
 * 交通費支給区分の変更時処理。
 *
 */
function asChangeTrafficCostSupplyKubun() {
    var $maxTrafficCost = $("#maxTrafficCost");
    switch ($("#trafficCostSupplyKubun").val()) {
        case "0":
        //月単位
        case "1":
            //日単位
            $maxTrafficCost.prop("disabled", true);
            break;
        case "2":
            //日単位(上限あり)
            $maxTrafficCost.prop("disabled", false);
            break;
    }
}

/**
 * 研修単価区分の変更時処理。
 *
 */
function asChangeTrainingTankaKubun() {
    switch ($(searchForm.trainingTankaKubun).filter(":checked").val()) {
        case "1":
            //使用しない
            $(searchForm.trainingTanka).prop("disabled", true);
            $(searchForm.trainingSalaryOfHour).prop("disabled", true);
            $(searchForm.trainingSalaryOfDay).prop("disabled", true);
            break;
        case "2":
            //使用する
            $(searchForm.trainingTanka).prop("disabled", false);
            asChangeTrainingTanka();
            break;
    }
}

/**
 * 使用する研修単価区分の変更時処理。
 *
 */
function asChangeTrainingTanka() {
    switch ($(searchForm.trainingTanka).filter(":checked").val()) {
        case "2":
            //時給
            $(searchForm.trainingSalaryOfHour).prop("disabled", false);
            $(searchForm.trainingSalaryOfDay).prop("disabled", true);
            break;
        case "3":
            //日給
            $(searchForm.trainingSalaryOfHour).prop("disabled", true);
            $(searchForm.trainingSalaryOfDay).prop("disabled", false);
            break;
    }
}

/**
 * 休憩時間一括設定処理
 *
 */
function asjRestTimeSupport() {
    if (confirm("休憩時間の一括設定を行いますか？")) {
        var $restStartHour = $("#restStartHour");
        var $restStartMinute = $("#restStartMinute");
        var $restEndHour = $("#restEndHour");
        var $restEndMinute = $("#restEndMinute");
        switch ($("input[name=restTimeSettings]:checked").val()) {
            case "1":
                //休憩時間１の日～祝日に一括設定
                $(".rest1-start-hour").val($restStartHour.val());
                $(".rest1-start-minute").val($restStartMinute.val());
                $(".rest1-end-hour").val($restEndHour.val());
                $(".rest1-end-minute").val($restEndMinute.val());
                break;
            case "2":
                //休憩時間２の日～祝日に一括設定
                $(".rest2-start-hour").val($restStartHour.val());
                $(".rest2-start-minute").val($restStartMinute.val());
                $(".rest2-end-hour").val($restEndHour.val());
                $(".rest2-end-minute").val($restEndMinute.val());
                break;
            case "3":
                //休憩時間３の日～祝日に一括設定
                $(".rest3-start-hour").val($restStartHour.val());
                $(".rest3-start-minute").val($restStartMinute.val());
                $(".rest3-end-hour").val($restEndHour.val());
                $(".rest3-end-minute").val($restEndMinute.val());
                break;
        }
    }
}

/**
 * 年ボタン押下時処理。
 *
 * @param vObj 押下ボタン
 */
function asOnClickYearButton(vObj) {
    var $lastYearArea = $("#lastYearArea");
    var $thisYearArea = $("#thisYearArea");
    var $nextYearArea = $("#nextYearArea");
    var $lastYear = $("#lastYear");
    var $thisYear = $("#thisYear");
    var $nextYear = $("#nextYear");

    //所定時間設定を検証する
    if (!afValidateFixedTimeSettings()) {
        return false;
    }

    switch (vObj) {
        case "lastYear":
            //昨年度
            $lastYear.css("color", "black");
            $thisYear.css("color", "gray");
            $nextYear.css("color", "gray");
            $lastYearArea.show();
            $thisYearArea.hide();
            $nextYearArea.hide();
            break;
        case "thisYear":
            //今年度
            $lastYear.css("color", "gray");
            $thisYear.css("color", "black");
            $nextYear.css("color", "gray");
            $lastYearArea.hide();
            $thisYearArea.show();
            $nextYearArea.hide();
            break;
        case "nextYear":
            //来年度
            $lastYear.css("color", "gray");
            $thisYear.css("color", "gray");
            $nextYear.css("color", "black");
            $lastYearArea.hide();
            $thisYearArea.hide();
            $nextYearArea.show();
            break;
    }
}

/**
 * 店舗コード・指定方法の変更時処理。
 *
 */
function asChangeTenpoCodeMethod() {
    switch ($(searchForm.tenpoCodeMethod).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.tenpoCodeTo).prop("disabled", true);
            break;
        case "4":
            //範囲指定
            $(searchForm.tenpoCodeTo).prop("disabled", false);
            break;
    }
}

/**
 * シフトパターンリスト変更時処理
 *
 * @param xId (日～祝祭)
 */
function asjOnchangeShiftPattern(xId) {
    var $isModified_workTime = $("#isModified_workTime_" + xId);
    var $shiftPattern = $("#shiftPattern_" + xId);
    var $hidShiftPattern = $("#hidShiftPattern_" + xId);
    if ($isModified_workTime.val() === "1") {
        if (!confirm("ｼﾌﾄﾊﾟﾀｰﾝが変更されますがよろしいですか？")) {
            //キャンセル時は、ｼﾌﾄﾊﾟﾀｰﾝのセレクトボックスも元に戻す
            $shiftPattern.val($hidShiftPattern.val());
            //元の設定値が現在のセレクトに存在しない場合は、自由設定とする
            if ($shiftPattern.val() !== $hidShiftPattern.val()) {
                $shiftPattern.val("0");
            }
            return false;
        }
    }
    asjOnchangeWorkStartKubun(xId);
    if ($shiftPattern.val() !== "0" && $shiftPattern.val() !== "-1") {
        //処理待ち画像表示
        aspit.openLoadingWait();

        if ($("#shoriMode").val() === "insert") {
            if ($(searchForm.fcMode).val() === "1") {
                //ジー
                $("#kigyoCode_getData").val($("#kigyo").val());
            } else {
                //本部
                $("#kigyoCode_getData").val($("#workComCode").val());
            }
        } else {
            $("#kigyoCode_getData").val($("#argument_kigyoCode").val());
        }
        $("#patternCode").val($shiftPattern.val());
        var $formShiftPattern = $("#formShiftPatternGetData");
        var data = aspit.getFormData($formShiftPattern, null, null);

        //Ajax呼び出し
        aspit.ajaxJSON({
            name: "asLoadShiftPattern"
            , url: $formShiftPattern.prop("action")
            , data: data
            , success: function (jsonData) { // 正常系処理
                $("#workStartHour_" + xId).val(jsonData["data"]["開始時刻"].substr(0, 2));
                $("#workStartMinute_" + xId).val(jsonData["data"]["開始時刻"].substr(3, 2));
                $("#workEndHour_" + xId).val(jsonData["data"]["終了時刻"].substr(0, 2));
                $("#workEndMinute_" + xId).val(jsonData["data"]["終了時刻"].substr(3, 2));
                $("#rest1StartHour_" + xId).val(jsonData["data"]["休憩開始時刻1"].substr(0, 2));
                $("#rest1StartMinute_" + xId).val(jsonData["data"]["休憩開始時刻1"].substr(3, 2));
                $("#rest1EndHour_" + xId).val(jsonData["data"]["休憩終了時刻1"].substr(0, 2));
                $("#rest1EndMinute_" + xId).val(jsonData["data"]["休憩終了時刻1"].substr(3, 2));
                $("#rest2StartHour_" + xId).val(jsonData["data"]["休憩開始時刻2"].substr(0, 2));
                $("#rest2StartMinute_" + xId).val(jsonData["data"]["休憩開始時刻2"].substr(3, 2));
                $("#rest2EndHour_" + xId).val(jsonData["data"]["休憩終了時刻2"].substr(0, 2));
                $("#rest2EndMinute_" + xId).val(jsonData["data"]["休憩終了時刻2"].substr(3, 2));
                $("#rest3StartHour_" + xId).val(jsonData["data"]["休憩開始時刻3"].substr(0, 2));
                $("#rest3StartMinute_" + xId).val(jsonData["data"]["休憩開始時刻3"].substr(3, 2));
                $("#rest3EndHour_" + xId).val(jsonData["data"]["休憩終了時刻3"].substr(0, 2));
                $("#rest3EndMinute_" + xId).val(jsonData["data"]["休憩終了時刻3"].substr(3, 2));
                $hidShiftPattern.val($shiftPattern.val());
                $isModified_workTime.val("0");
            }
            , error: function () { // Ajaxエラー時処理
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            }
            , complete: function () { // 共通後処理
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        });
    } else {
        $hidShiftPattern.val($shiftPattern.val());
        $isModified_workTime.val("0");
    }
}

/**
 * 出勤区分チェック変更処理
 *
 * @param xId (日～祝祭)
 */
function asjOnchangeWorkStartKubun(xId) {
    if ($("#shiftPattern_" + xId).val() !== "-1") {
        //0:出勤(ｼﾌﾄﾊﾟﾀｰﾝ設定あり)
        $("#workStartKubun_" + xId).val(0);
        $(".work_" + xId).prop("disabled", false);
    } else {
        //1:公休(ｼﾌﾄﾊﾟﾀｰﾝ設定なし)
        $("#workStartKubun_" + xId).val(1);
        $(".work_" + xId).prop("disabled", true);
    }
}

/**
 * 有休付与回数リストの変更時処理。
 *
 */
function asChangePaidHolidayAddCount() {
    var $paidHolidayHaveDayCount = $("#paidHolidayHaveDayCount");
    var $paidHolidayAddDayCount = $("#paidHolidayAddDayCount");
    var $paidHolidayTransferDayCount = $("#paidHolidayTransferDayCount");
    var paidHolidayAddCount = $("#paidHolidayAddCount").val();

    //いったんすべて表示
    $paidHolidayHaveDayCount.prop("disabled", false);
    $paidHolidayAddDayCount.prop("disabled", false);
    $paidHolidayTransferDayCount.prop("disabled", false);
    if ($("#automaticAddFlag").val() === "1") {
        if (paidHolidayAddCount === "0") {
            //「自動付与する」かつ選択値が「付与前」の場合、「有休残日数」、「今期付与日数」、「前期からの繰越日数」を非活性化する
            $paidHolidayHaveDayCount.prop("disabled", true);
            $paidHolidayAddDayCount.prop("disabled", true);
            $paidHolidayTransferDayCount.prop("disabled", true);
        } else if (paidHolidayAddCount === "1") {
            //「自動付与する」かつ選択値が「初回」の場合、「前期からの繰越日数」のみ非活性化する
            $paidHolidayTransferDayCount.prop("disabled", true);
        }
    }
}

/**
 * 今期付与日数、前期からの繰越日数の変更時処理。
 *
 */
function asChangePaidHolidayAddDayCount() {
    var $lblPaidHolidayHaveDayCount = $("#lblPaidHolidayHaveDayCount");
    if ($lblPaidHolidayHaveDayCount.length) {
        var paidHolidayHaveDayCount;
        var paidHolidayAddDayCount = $("#paidHolidayAddDayCount").val();
        var paidHolidayTransferDayCount = $("#paidHolidayTransferDayCount").val();
        if (paidHolidayAddDayCount === "") {
            paidHolidayAddDayCount = "0.0";
        }
        if (paidHolidayTransferDayCount === "") {
            paidHolidayTransferDayCount = "0.0";
        }
        if (!$.isNumeric(paidHolidayAddDayCount) || !$.isNumeric(paidHolidayTransferDayCount)) {
            paidHolidayHaveDayCount = "0.0";
        } else {
            paidHolidayHaveDayCount = parseFloat(paidHolidayAddDayCount) + parseFloat(paidHolidayTransferDayCount);
        }
        paidHolidayHaveDayCount = parseFloat(paidHolidayHaveDayCount).toFixed(1);
        $lblPaidHolidayHaveDayCount.text(paidHolidayHaveDayCount);
        $("#paidHolidayHaveDayCount").val(paidHolidayHaveDayCount);
    }
}

/**
 * 所属店舗変更ボタン押下処理。
 *
 * @param vResetFlg リセット時のみtrue
 */
function asOnClickChangeTenpoDisplay(vResetFlg) {
    if ($("#shoriMode").val() === "update") {
        const $tenpo = $("#tenpo");
        const $tenpoCode = $("#hidTenpo");
        const $lblTenpoName = $("#lblTenpoName");
        if (vResetFlg || $lblTenpoName.text() === "") {
            //セレクトボックス表示→ラベル表示
            $tenpoCode.val($tenpo.val());
            $lblTenpoName.text($tenpo.find("option:selected").text());
            $tenpo.addClass("display-none");
            $lblTenpoName.removeClass("display-none");
        } else {
            //ラベル表示→セレクトボックス表示
            if (confirm("所属店舗を変更する場合は、新所属情報(新店舗開始日、新店舗、新部署)から登録してください。\n" +
                "現在の所属(店舗)を運用途中で変更するとデータの不整合が発生する場合がある為、" +
                "変更後に＜勤怠入力＞で対象従業員の強制更新を実施して人件費の再計算を行う必要があります。\n" +
                "店舗の変更を行いますか？")) {
                $lblTenpoName.text("");
                $tenpo.removeClass("display-none");
                $lblTenpoName.addClass("display-none");
            }
        }
    }
}

/**
 * 指定されたタブの入力内容チェック処理
 *
 * @param xKey 指定されたタブ
 * @return {boolean} true:チェックOK、false:チェックNG
 */
function asjCheckInput(xKey) {
    switch (xKey) {
        case "criteriaTabContent_base":
            //＜基本タブ＞
            var $employeeCode = $("#employeeCode");
            if (!$employeeCode.hasClass("display-none")) {
                //従業員コード：必須チェック
                if (!aspit.validateNotEmpty($employeeCode, "従業員コード")) {
                    return false;
                }
                //従業員コード：全角文字を半角文字に変換
                $employeeCode.val(aspit.zenkakuToHankaku($employeeCode.val()));
                //従業員コード：数値チェック(8,0)
                if (!aspit.validateNumericCode1($employeeCode, "従業員コード", 8)) {
                    return false;
                }
                $("#hidEmployeeCode").val($employeeCode.val());
            }
            //氏名：シングルクォート「'」、ダブルクォート「"」を除去
            var $employeeName = $("#employeeName");
            $employeeName.val(aspit.removeQuote($employeeName.val()));
            //氏名：必須チェック
            if (!aspit.validateNotEmpty($employeeName, "氏名")) {
                return false;
            }
            //氏名：最大長チェック
            if (!aspit.validateMaxLength($employeeName, "氏名", 20)) {
                return false;
            }
            //氏名：半角カンマチェック
            if ($employeeName.val().indexOf(",") !== -1) {
                alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_COMMA, "氏名"));
                aspit.setFocus($employeeName);
                return false;
            }
            //ｶﾅ氏名：シングルクォート「'」、ダブルクォート「"」を除去
            var $employeeKanaName = $("#employeeKanaName");
            $employeeKanaName.val(aspit.removeQuote($employeeKanaName.val()));
            //ｶﾅ氏名：必須チェック
            if (!aspit.validateNotEmpty($employeeKanaName, "ｶﾅ氏名")) {
                return false;
            }
            //ｶﾅ氏名：半角チェック
            if (!aspit.isValidHankaku($employeeKanaName.val())) {
                alert("半角で入力してください");
                aspit.setFocus($employeeKanaName);
                return false;
            }
            //ｶﾅ氏名：最大長チェック
            if (!aspit.validateMaxLength($employeeKanaName, "ｶﾅ氏名", 20)) {
                return false;
            }
            //ｶﾅ氏名：半角カンマチェック
            if ($employeeKanaName.val().indexOf(",") !== -1) {
                alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_COMMA, "ｶﾅ氏名"));
                aspit.setFocus($employeeKanaName);
                return false;
            }
            var $birthdayY = $("#birthday_Y");
            if ($birthdayY.length) {
                //生年月日：日付妥当性チェック
                if (!aspit.validateDateByPrefix("birthday", "生年月日", false, true)) {
                    return false;
                }
                //郵便番号：全角文字を半角文字に変換
                var $postalCode = $("#postalCode");
                $postalCode.val(aspit.zenkakuToHankaku($postalCode.val()));
                //郵便番号：英数字と一部の記号チェック
                if (!aspit.validateStringCode($postalCode, "郵便番号", 8)) {
                    return false;
                }
                //住所１：シングルクォート「'」、ダブルクォート「"」を除去
                var $address1 = $("#address1");
                $address1.val(aspit.removeQuote($address1.val()));
                //住所１：最大長チェック
                if (!aspit.validateMaxLength($address1, "住所１", 50)) {
                    return false;
                }
                //住所１：半角カンマチェック
                if ($address1.val().indexOf(",") !== -1) {
                    alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_COMMA, "住所１"));
                    aspit.setFocus($address1);
                    return false;
                }
                //住所２：シングルクォート「'」、ダブルクォート「"」を除去
                var $address2 = $("#address2");
                $address2.val(aspit.removeQuote($address2.val()));
                //住所２：最大長チェック
                if (!aspit.validateMaxLength($address2, "住所２", 50)) {
                    return false;
                }
                //住所２：半角カンマチェック
                if ($address2.val().indexOf(",") !== -1) {
                    alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_COMMA, "住所２"));
                    aspit.setFocus($address2);
                    return false;
                }
                //電話番号：全角文字を半角文字に変換
                var $phoneNumber = $("#phoneNumber");
                $phoneNumber.val(aspit.zenkakuToHankaku($phoneNumber.val()));
                //電話番号：英数字と一部の記号チェック
                if (!aspit.validateStringCode($phoneNumber, "電話番号", 12)) {
                    return false;
                }
                //携帯番号：全角文字を半角文字に変換
                var $cellphoneNumber = $("#cellphoneNumber");
                $cellphoneNumber.val(aspit.zenkakuToHankaku($cellphoneNumber.val()));
                //携帯番号：英数字と一部の記号チェック
                if (!aspit.validateStringCode($cellphoneNumber, "携帯番号", 13)) {
                    return false;
                }
            }
            //ﾒｰﾙｱﾄﾞﾚｽ：全角文字を半角文字に変換
            var $emailAddress = $("#emailAddress");
            $emailAddress.val(aspit.zenkakuToHankaku($emailAddress.val()));
            //ﾒｰﾙｱﾄﾞﾚｽ：英数字と一部の記号チェック
            if (!aspit.validateMailAddress($emailAddress, "ﾒｰﾙｱﾄﾞﾚｽ", 50)) {
                return false;
            }
            //ﾒｰﾙｱﾄﾞﾚｽ：半角カンマチェック
            if ($emailAddress.val().indexOf(",") !== -1) {
                alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_COMMA, "ﾒｰﾙｱﾄﾞﾚｽ"));
                aspit.setFocus($emailAddress);
                return false;
            }
            //入社年月日：日付妥当性チェック
            if (!aspit.validateDateByPrefix("hireDate", "入社年月日", true, false)) {
                return false;
            }
            //入社年月日：大小比較チェック
            if ($birthdayY.length) {
                if ($birthdayY.val() !== "") {
                    if (!aspit.validateCompareDateByPrefix("birthday", "hireDate", "生年月日と入社年月日")) {
                        return false;
                    }
                }
            }
            //退社年月日：日付妥当性チェック
            if (!aspit.validateDateByPrefix("retireeDate", "退社年月日", false, false)) {
                return false;
            }
            //退社年月日：大小比較チェック
            if (!aspit.validateCompareDateByPrefix("hireDate", "retireeDate", "入社年月日と退社年月日")) {
                return false;
            }
            //新店開始日：日付妥当性チェック
            if (!aspit.validateDateByPrefix("newTenpoStartDate", "新店開始日", false, false)) {
                return false;
            }
            //新店開始日：大小比較チェック
            if (!aspit.validateCompareDateByPrefix("hireDate", "newTenpoStartDate", "入社年月日と新店舗開始日")) {
                return false;
            }
            if (!aspit.validateCompareDateByPrefix("newTenpoStartDate", "retireeDate", "新店舗開始日と退社年月日")) {
                return false;
            }
            //退社年月日：大小比較チェック
            var $retireeDateY = $("#retireeDate_Y");
            if ($retireeDateY.val() !== "") {
                var retireeDate = $retireeDateY.val() + "/" + ("0" + $("#retireeDate_M").val()).slice(-2) + "/" + ("0" + $("#retireeDate_D").val()).slice(-2);
                var kintaiResultMaxDate = $("#kintaiResultMaxDate").val();
                if (retireeDate < kintaiResultMaxDate) {
                    //退社年月日 < 対象従業員の勤怠実績のMAX（年月日）※公休日以外（勤務区分<>2）
                    var day_Y = kintaiResultMaxDate.substr(0, 4);
                    var day_M = String(kintaiResultMaxDate.substr(5, 2) - 0);
                    var day_D = String(kintaiResultMaxDate.substr(8, 2) - 0);
                    alert(day_Y + "年" + day_M + "月" + day_D + "日に勤怠実績が存在します。退社年月日を" + day_Y + "年" + day_M + "月" + day_D + "日以降に変更してください。");
                    aspit.setFocus($retireeDateY);
                    return false;
                }
            }
            //店舗部署＆新店舗新部署チェック
            var $tenpo = $("#tenpo");
            var $newTenpo = $("#newTenpo");
            var $busho = $("#busho");
            var $newBusho = $("#newBusho");
            if ($tenpo.val() === $newTenpo.val() && $busho.val() === $newBusho.val()) {
                alert("店舗,部署と新店舗,新部署が同じものは入力できません。");
                aspit.setFocus($newTenpo);
                return false;
            }
            //店舗名称チェック
            var workBrcCode = "0000" + $(searchForm.workBrcCode).val();
            if ($(searchForm.tenpoKubun).val() !== "1" && $(searchForm.fcMode).val() !== "1") {
                if ($tenpo.val().slice(-4) !== workBrcCode.slice(-4) && $newTenpo.val().slice(-4) !== workBrcCode.slice(-4)) {
                    alert("店舗、新店舗のいずれかに自店舗を設定して下さい。");
                    aspit.setFocus($tenpo);
                    return false;
                }
            }
            if ($busho.val() === null) {
                alert(getAspitMessage(CODE_MASTER_IS_NOT_REGISTERED, "部署"));
                aspit.setFocus($busho);
                return false;
            }
            //新店舗チェック
            if (!$newTenpo.is(":disabled")) {
                if ($newTenpo.val() === "0") {
                    alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "新店舗"));
                    aspit.setFocus($newTenpo);
                    return false;
                }
            }
            //新部署チェック
            if (!$newBusho.is(":disabled")) {
                if ($newBusho.val() === "0") {
                    alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "新部署"));
                    aspit.setFocus($newBusho);
                    return false;
                }
            }
            var $remarks = $("#remarks");
            if ($remarks.val() !== "") {
                //備考：半角カンマチェック
                if ($remarks.val().indexOf(",") !== -1) {
                    alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_COMMA, "備考"));
                    aspit.setFocus($remarks);
                    return false;
                }
                //備考：シングルクォート「'」、ダブルクォート「"」を除去
                $remarks.val(aspit.removeQuote($remarks.val()));
                var remarks = $remarks.val();
                $remarks.val(remarks);
                //備考：最大長チェック
                if (!aspit.validateMaxLength($remarks, "備考", 100)) {
                    return false;
                }
            }
            var $evaluation = $("#evaluation");
            if ($evaluation.val() !== "") {
                //評価：半角カンマチェック
                if ($evaluation.val().indexOf(",") !== -1) {
                    alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_COMMA, "評価"));
                    aspit.setFocus($evaluation);
                    return false;
                }
                //評価：シングルクォート「'」、ダブルクォート「"」を除去
                $evaluation.val(aspit.removeQuote($evaluation.val()));
                var evaluation = $evaluation.val();
                $evaluation.val(evaluation);
                //評価：最大長チェック
                if (!aspit.validateMaxLength($evaluation, "評価", 20)) {
                    return false;
                }
            }
            break;
        case "criteriaTabContent_personalCost":
            //＜人件費タブ＞
            //新単価開始日：日付妥当性チェック
            if (!aspit.validateDateByPrefix("newTankaStartDate", "新単価開始日", false, false)) {
                return false;
            }
            //新単価開始日：大小比較チェック
            if (!aspit.validateCompareDateByPrefix("hireDate", "newTankaStartDate", "入社年月日と新単価開始日")) {
                return false;
            }
            if (!aspit.validateCompareDateByPrefix("newTankaStartDate", "retireeDate", "新単価開始日と退社年月日")) {
                return false;
            }
            switch ($(searchForm.salaryKubun).filter(":checked").val()) {
                case "0":
                    //月給
                    var $salaryOfMonth = $("#salaryOfMonth");
                    var $newSalaryOfMonth = $("#newSalaryOfMonth");
                    if ($salaryOfMonth.val() === "") {
                        $salaryOfMonth.val(0);
                    }
                    //月給：必須チェック
                    if (!aspit.validateNotEmpty($salaryOfMonth, "月給")) {
                        return false;
                    }
                    //月給：全角文字を半角文字に変換
                    $salaryOfMonth.val(aspit.zenkakuToHankaku($salaryOfMonth.val()));
                    //月給：数値チェック(7,0)
                    if (!aspit.validateNumericCode0($salaryOfMonth, "月給", 7)) {
                        return false;
                    }
                    if (!$newSalaryOfMonth.is(":disabled")) {
                        if ($newSalaryOfMonth.val() === "") {
                            $newSalaryOfMonth.val(0);
                        }
                        //新月給：必須チェック
                        if (!aspit.validateNotEmpty($newSalaryOfMonth, "新月給")) {
                            return false;
                        }
                        //新月給：全角文字を半角文字に変換
                        $newSalaryOfMonth.val(aspit.zenkakuToHankaku($newSalaryOfMonth.val()));
                        //新月給：数値チェック(7,0)
                        if (!aspit.validateNumericCode0($newSalaryOfMonth, "新月給", 7)) {
                            return false;
                        }
                    } else {
                        $newSalaryOfMonth.val(0);
                    }
                    var $changeTankaExcludedMoney = $("#changeTankaExcludedMoney");
                    if ($changeTankaExcludedMoney.val() === "") {
                        $changeTankaExcludedMoney.val(0);
                    }
                    //うち変動単価対象外金額：必須チェック
                    if (!aspit.validateNotEmpty($changeTankaExcludedMoney, "うち変動単価対象外金額")) {
                        return false;
                    }
                    //うち変動単価対象外金額：全角文字を半角文字に変換
                    $changeTankaExcludedMoney.val(aspit.zenkakuToHankaku($changeTankaExcludedMoney.val()));
                    //うち変動単価対象外金額：数値チェック(7,0)
                    if (!aspit.validateNumericCode0($changeTankaExcludedMoney, "うち変動単価対象外金額", 7)) {
                        return false;
                    }
                    break;
                case "1":
                    //日給
                    var $salaryOfDay = $("#salaryOfDay");
                    var $newSalaryOfDay = $("#newSalaryOfDay");
                    if ($salaryOfDay.val() === "") {
                        $salaryOfDay.val(0);
                    }
                    //日給：必須チェック
                    if (!aspit.validateNotEmpty($salaryOfDay, "日給")) {
                        return false;
                    }
                    //日給：全角文字を半角文字に変換
                    $salaryOfDay.val(aspit.zenkakuToHankaku($salaryOfDay.val()));
                    //日給：数値チェック(5,0)
                    if (!aspit.validateNumericCode0($salaryOfDay, "日給", 5)) {
                        return false;
                    }
                    if (!$newSalaryOfDay.is(":disabled")) {
                        if ($newSalaryOfDay.val() === "") {
                            $newSalaryOfDay.val(0);
                        }
                        //新日給：必須チェック
                        if (!aspit.validateNotEmpty($newSalaryOfDay, "新日給")) {
                            return false;
                        }
                        //新日給：全角文字を半角文字に変換
                        $newSalaryOfDay.val(aspit.zenkakuToHankaku($newSalaryOfDay.val()));
                        //新日給：数値チェック(5,0)
                        if (!aspit.validateNumericCode0($newSalaryOfDay, "新日給", 5)) {
                            return false;
                        }
                    } else {
                        $newSalaryOfDay.val(0);
                    }
                    break;
                case "2":
                    //時給
                    var $baseTanka = $("#baseTanka");
                    var $tanka1 = $("#tanka1");
                    var $tanka2 = $("#tanka2");
                    var $tanka3 = $("#tanka3");
                    var $tanka4 = $("#tanka4");
                    var $newBaseTanka = $("#newBaseTanka");
                    var $newTanka1 = $("#newTanka1");
                    var $newTanka2 = $("#newTanka2");
                    var $newTanka3 = $("#newTanka3");
                    var $newTanka4 = $("#newTanka4");
                    if ($baseTanka.val() === "") {
                        $baseTanka.val(0);
                    }
                    //基本単価：必須チェック
                    if (!aspit.validateNotEmpty($baseTanka, "基本単価")) {
                        return false;
                    }
                    //基本単価：全角文字を半角文字に変換
                    $baseTanka.val(aspit.zenkakuToHankaku($baseTanka.val()));
                    //基本単価：数値チェック(5,0)
                    if (!aspit.validateNumericCode0($baseTanka, "基本単価", 5)) {
                        return false;
                    }
                    if ($tanka1.val() === "") {
                        $tanka1.val(0);
                    }
                    //単価１：必須チェック
                    if (!aspit.validateNotEmpty($tanka1, "単価１")) {
                        return false;
                    }
                    //単価１：全角文字を半角文字に変換
                    $tanka1.val(aspit.zenkakuToHankaku($tanka1.val()));
                    //単価１：数値チェック(5,0)
                    if (!aspit.validateNumericCode0($tanka1, "単価１", 5)) {
                        return false;
                    }
                    if ($tanka2.val() === "") {
                        $tanka2.val(0);
                    }
                    //単価２：必須チェック
                    if (!aspit.validateNotEmpty($tanka2, "単価２")) {
                        return false;
                    }
                    //単価２：全角文字を半角文字に変換
                    $tanka2.val(aspit.zenkakuToHankaku($tanka2.val()));
                    //単価２：数値チェック(5,0)
                    if (!aspit.validateNumericCode0($tanka2, "単価２", 5)) {
                        return false;
                    }
                    if ($tanka3.val() === "") {
                        $tanka3.val(0);
                    }
                    //単価３：必須チェック
                    if (!aspit.validateNotEmpty($tanka3, "単価３")) {
                        return false;
                    }
                    //単価３：全角文字を半角文字に変換
                    $tanka3.val(aspit.zenkakuToHankaku($tanka3.val()));
                    //単価３：数値チェック(5,0)
                    if (!aspit.validateNumericCode0($tanka3, "単価３", 5)) {
                        return false;
                    }
                    if ($tanka4.val() === "") {
                        $tanka4.val(0);
                    }
                    //単価４：必須チェック
                    if (!aspit.validateNotEmpty($tanka4, "単価４")) {
                        return false;
                    }
                    //単価４：全角文字を半角文字に変換
                    $tanka4.val(aspit.zenkakuToHankaku($tanka4.val()));
                    //単価４：数値チェック(5,0)
                    if (!aspit.validateNumericCode0($tanka4, "単価４", 5)) {
                        return false;
                    }
                    if (!$newTanka1.is(":disabled")) {
                        if ($newBaseTanka.val() === "") {
                            $newBaseTanka.val(0);
                        }
                        //新基本単価：必須チェック
                        if (!aspit.validateNotEmpty($newBaseTanka, "新基本単価")) {
                            return false;
                        }
                        //新基本単価：全角文字を半角文字に変換
                        $newBaseTanka.val(aspit.zenkakuToHankaku($newBaseTanka.val()));
                        //新基本単価：数値チェック(5,0)
                        if (!aspit.validateNumericCode0($newBaseTanka, "新基本単価", 5)) {
                            return false;
                        }
                        if ($newTanka1.val() === "") {
                            $newTanka1.val(0);
                        }
                        //新単価１：必須チェック
                        if (!aspit.validateNotEmpty($newTanka1, "新単価１")) {
                            return false;
                        }
                        //新単価１：全角文字を半角文字に変換
                        $newTanka1.val(aspit.zenkakuToHankaku($newTanka1.val()));
                        //新単価１：数値チェック(5,0)
                        if (!aspit.validateNumericCode0($newTanka1, "新単価１", 5)) {
                            return false;
                        }
                        if ($newTanka2.val() === "") {
                            $newTanka2.val(0);
                        }
                        //新単価２：必須チェック
                        if (!aspit.validateNotEmpty($newTanka2, "新単価２")) {
                            return false;
                        }
                        //新単価２：全角文字を半角文字に変換
                        $newTanka2.val(aspit.zenkakuToHankaku($newTanka2.val()));
                        //新単価２：数値チェック(5,0)
                        if (!aspit.validateNumericCode0($newTanka2, "新単価２", 5)) {
                            return false;
                        }
                        if ($newTanka3.val() === "") {
                            $newTanka3.val(0);
                        }
                        //新単価３：必須チェック
                        if (!aspit.validateNotEmpty($newTanka3, "新単価３")) {
                            return false;
                        }
                        //新単価３：全角文字を半角文字に変換
                        $newTanka3.val(aspit.zenkakuToHankaku($newTanka3.val()));
                        //新単価３：数値チェック(5,0)
                        if (!aspit.validateNumericCode0($newTanka3, "新単価３", 5)) {
                            return false;
                        }
                        if ($newTanka4.val() === "") {
                            $newTanka4.val(0);
                        }
                        //新単価４：必須チェック
                        if (!aspit.validateNotEmpty($newTanka4, "新単価４")) {
                            return false;
                        }
                        //新単価４：全角文字を半角文字に変換
                        $newTanka4.val(aspit.zenkakuToHankaku($newTanka4.val()));
                        //新単価４：数値チェック(5,0)
                        if (!aspit.validateNumericCode0($newTanka4, "新単価４", 5)) {
                            return false;
                        }
                    } else {
                        $newBaseTanka.val(0);
                        $newTanka1.val(0);
                        $newTanka1.val(0);
                        $newTanka1.val(0);
                        $newTanka1.val(0);
                        $("#newTankaUpKubun").val(0);
                    }
                    break;
            }
            var $fixedOvertimeWorkMoney = $("#fixedOvertimeWorkMoney");
            if ($fixedOvertimeWorkMoney.length) {
                if ($fixedOvertimeWorkMoney.val() === "") {
                    $fixedOvertimeWorkMoney.val(0);
                }
                //定額残業金額／月：必須チェック
                if (!aspit.validateNotEmpty($fixedOvertimeWorkMoney, "定額残業金額／月")) {
                    return false;
                }
                //定額残業金額／月：全角文字を半角文字に変換
                $fixedOvertimeWorkMoney.val(aspit.zenkakuToHankaku($fixedOvertimeWorkMoney.val()));
                //定額残業金額／月：数値チェック(7,0)
                if (!aspit.validateNumericCode0($fixedOvertimeWorkMoney, "定額残業金額／月", 7)) {
                    return false;
                }
            }
            var $fixedOvertimeWorkHour = $("#fixedOvertimeWorkHour");
            if ($fixedOvertimeWorkHour.length) {
                if ($fixedOvertimeWorkHour.val() === "") {
                    $fixedOvertimeWorkHour.val(0);
                }
                //定額残業時間／月：必須チェック
                if (!aspit.validateNotEmpty($fixedOvertimeWorkHour, "定額残業時間／月")) {
                    return false;
                }
                //定額残業時間／月：全角文字を半角文字に変換
                $fixedOvertimeWorkHour.val(aspit.zenkakuToHankaku($fixedOvertimeWorkHour.val()));
                //定額残業時間／月：数値チェック(3,0)
                if (!aspit.validateNumericCode0($fixedOvertimeWorkHour, "定額残業時間／月", 3)) {
                    return false;
                }
            }
            var $teate1 = $("#teate1");
            if ($teate1.val() === "") {
                $teate1.val(0);
            }
            //手当１：必須チェック
            if (!aspit.validateNotEmpty($teate1, "手当１")) {
                return false;
            }
            //手当１：全角文字を半角文字に変換
            $teate1.val(aspit.zenkakuToHankaku($teate1.val()));
            //手当１：数値チェック(7,0)
            if (!aspit.validateNumericCode0($teate1, "手当１", 7)) {
                return false;
            }
            var $teate2 = $("#teate2");
            if ($teate2.val() === "") {
                $teate2.val(0);
            }
            //手当２：必須チェック
            if (!aspit.validateNotEmpty($teate2, "手当２")) {
                return false;
            }
            //手当２：全角文字を半角文字に変換
            $teate2.val(aspit.zenkakuToHankaku($teate2.val()));
            //手当２：数値チェック(7,0)
            if (!aspit.validateNumericCode0($teate2, "手当２", 7)) {
                return false;
            }
            var $teate3 = $("#teate3");
            if ($teate3.val() === "") {
                $teate3.val(0);
            }
            //手当３：必須チェック
            if (!aspit.validateNotEmpty($teate3, "手当３")) {
                return false;
            }
            //手当３：全角文字を半角文字に変換
            $teate3.val(aspit.zenkakuToHankaku($teate3.val()));
            //手当３：数値チェック(7,0)
            if (!aspit.validateNumericCode0($teate3, "手当３", 7)) {
                return false;
            }
            var $teate4 = $("#teate4");
            if ($teate4.val() === "") {
                $teate4.val(0);
            }
            //手当４：必須チェック
            if (!aspit.validateNotEmpty($teate4, "手当４")) {
                return false;
            }
            //手当４：全角文字を半角文字に変換
            $teate4.val(aspit.zenkakuToHankaku($teate4.val()));
            //手当４：数値チェック(7,0)
            if (!aspit.validateNumericCode0($teate4, "手当４", 7)) {
                return false;
            }
            var $teate5 = $("#teate5");
            if ($teate5.val() === "") {
                $teate5.val(0);
            }
            //手当５：必須チェック
            if (!aspit.validateNotEmpty($teate5, "手当５")) {
                return false;
            }
            //手当５：全角文字を半角文字に変換
            $teate5.val(aspit.zenkakuToHankaku($teate5.val()));
            //手当５：数値チェック(7,0)
            if (!aspit.validateNumericCode0($teate5, "手当５", 7)) {
                return false;
            }
            var $koujo1 = $("#koujo1");
            if ($koujo1.val() === "") {
                $koujo1.val(0);
            }
            //控除１：必須チェック
            if (!aspit.validateNotEmpty($koujo1, "控除１")) {
                return false;
            }
            //控除１：全角文字を半角文字に変換
            $koujo1.val(aspit.zenkakuToHankaku($koujo1.val()));
            //控除１：数値チェック(7,0)
            if (!aspit.validateNumericCode0($koujo1, "控除１", 7)) {
                return false;
            }
            var $koujo2 = $("#koujo2");
            if ($koujo2.val() === "") {
                $koujo2.val(0);
            }
            //控除２：必須チェック
            if (!aspit.validateNotEmpty($koujo2, "控除２")) {
                return false;
            }
            //控除２：全角文字を半角文字に変換
            $koujo2.val(aspit.zenkakuToHankaku($koujo2.val()));
            //控除２：数値チェック(7,0)
            if (!aspit.validateNumericCode0($koujo2, "控除２", 7)) {
                return false;
            }
            var $koujo3 = $("#koujo3");
            if ($koujo3.val() === "") {
                $koujo3.val(0);
            }
            //控除３：必須チェック
            if (!aspit.validateNotEmpty($koujo3, "控除３")) {
                return false;
            }
            //控除３：全角文字を半角文字に変換
            $koujo3.val(aspit.zenkakuToHankaku($koujo3.val()));
            //控除３：数値チェック(7,0)
            if (!aspit.validateNumericCode0($koujo3, "控除３", 7)) {
                return false;
            }
            var $koujo4 = $("#koujo4");
            if ($koujo4.val() === "") {
                $koujo4.val(0);
            }
            //控除４：必須チェック
            if (!aspit.validateNotEmpty($koujo4, "控除４")) {
                return false;
            }
            //控除４：全角文字を半角文字に変換
            $koujo4.val(aspit.zenkakuToHankaku($koujo4.val()));
            //控除４：数値チェック(7,0)
            if (!aspit.validateNumericCode0($koujo4, "控除４", 7)) {
                return false;
            }
            var $koujo5 = $("#koujo5");
            if ($koujo5.val() === "") {
                $koujo5.val(0);
            }
            //控除５：必須チェック
            if (!aspit.validateNotEmpty($koujo5, "控除５")) {
                return false;
            }
            //控除５：全角文字を半角文字に変換
            $koujo5.val(aspit.zenkakuToHankaku($koujo5.val()));
            //控除５：数値チェック(7,0)
            if (!aspit.validateNumericCode0($koujo5, "控除５", 7)) {
                return false;
            }
            switch ($(searchForm.trafficCostKubun).filter(":checked").val()) {
                case "1":
                    //交通費
                    //新交通費開始日：日付妥当性チェック
                    if (!aspit.validateDateByPrefix("newTrafficCostStartDate", "新交通費開始日", false, false)) {
                        return false;
                    }
                    //新交通費開始日：大小比較チェック
                    if (!aspit.validateCompareDateByPrefix("hireDate", "newTrafficCostStartDate", "入社年月日と新交通費開始日")) {
                        return false;
                    }
                    if (!aspit.validateCompareDateByPrefix("newTrafficCostStartDate", "retireeDate", "新交通費開始日と退社年月日")) {
                        return false;
                    }
                    var $trafficCost = $("#trafficCost");
                    if ($trafficCost.val() === "") {
                        $trafficCost.val(0);
                    }
                    //交通費：必須チェック
                    if (!aspit.validateNotEmpty($trafficCost, "交通費")) {
                        return false;
                    }
                    //交通費：全角文字を半角文字に変換
                    $trafficCost.val(aspit.zenkakuToHankaku($trafficCost.val()));
                    //交通費：数値チェック(5,0)
                    if (!aspit.validateNumericCode0($trafficCost, "交通費", 5)) {
                        return false;
                    }
                    var $newTrafficCost = $("#newTrafficCost");
                    if (!$newTrafficCost.is(":disabled")) {
                        if ($newTrafficCost.val() === "") {
                            $newTrafficCost.val(0);
                        }
                        //新交通費：必須チェック
                        if (!aspit.validateNotEmpty($newTrafficCost, "新交通費")) {
                            return false;
                        }
                        //新交通費：全角文字を半角文字に変換
                        $newTrafficCost.val(aspit.zenkakuToHankaku($newTrafficCost.val()));
                        //新交通費：数値チェック(5,0)
                        if (!aspit.validateNumericCode0($newTrafficCost, "新交通費", 5)) {
                            return false;
                        }
                    }
                    break;
                case "2":
                    //マイカー通勤
                    var $myCarDistance = $("#myCarDistance");
                    if ($myCarDistance.val() === "") {
                        $myCarDistance.val(0);
                    }
                    //マイカー通勤距離：必須チェック
                    if (!aspit.validateNotEmpty($myCarDistance, "マイカー通勤距離")) {
                        return false;
                    }
                    //マイカー通勤距離：全角文字を半角文字に変換
                    $myCarDistance.val(aspit.zenkakuToHankaku($myCarDistance.val()));
                    //マイカー通勤距離：数値チェック(3,1)
                    if (parseFloat($myCarDistance.val()) <= 0) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "マイカー通勤距離"));
                        aspit.setFocus($myCarDistance);
                        return false;
                    }
                    if (!aspit.validateNumeric($myCarDistance, "マイカー通勤距離", 3, 1)) {
                        return false;
                    }
                    $myCarDistance.val(parseFloat($myCarDistance.val()).toFixed(1));
                    break;
            }
            var $maxTrafficCost = $("#maxTrafficCost");
            if ($maxTrafficCost.val() === "") {
                $maxTrafficCost.val(0);
            }
            //交通費上限：必須チェック
            if (!aspit.validateNotEmpty($maxTrafficCost, "交通費上限")) {
                return false;
            }
            //交通費上限：全角文字を半角文字に変換
            $maxTrafficCost.val(aspit.zenkakuToHankaku($maxTrafficCost.val()));
            //交通費上限：数値チェック(6,0)
            if (!aspit.validateNumericCode0($maxTrafficCost, "交通費上限", 6)) {
                return false;
            }
            break;
        case "criteriaTabContent_otherwise":
            //＜研修・警告タブ＞
            var $traineeKubunChecked = $("input[name=traineeKubun]:checked");
            if ($("#trainingBaseInfoExist").val() === "1") {
                if ($traineeKubunChecked.val() === "0") {
                    //研修完了日：日付妥当性チェック
                    if (!aspit.validateDateByPrefix("trainingCompletionDate", "研修完了日", false, false)) {
                        return false;
                    }
                    //研修完了日：大小比較チェック
                    if (!aspit.validateCompareDateByPrefix("hireDate", "trainingCompletionDate", "入社年月日と研修完了日")) {
                        return false;
                    }
                }
                //研修期間テキスト入力チェック（研修者であるを選択、かつ、個人設定を選択の場合）
                if ($traineeKubunChecked.val() === "1") {
                    if ($("input[name=trainingPeriodSettings]:checked").val() === "1") {
                        var $trainingPeriod = $("#trainingPeriod");
                        if ($("#trainingPeriodSettings").is(":disabled") && $("#hidTraineeInfoModifiedBtnClickedFlag").val() === "0" && $trainingPeriod.val() === "") {
                            alert("研修期間の設定が正しくありません。確認してください。");
                            aspit.setFocus($trainingPeriod);
                            return false;
                        } else if (!aspit.validateNotEmpty($trainingPeriod, "研修期間")) {
                            //研修期間入力なし
                            return false;
                        } else if (!aspit.validateNumericCode1($trainingPeriod, "研修期間", 3)) {
                            //1以上を入力
                            return false;
                        }
                    }
                }
            }
            if ($(searchForm.trainingTankaKubun).filter(":checked").val() === "2") {
                //研修単価区分：使用する
                switch ($(searchForm.trainingTanka).filter(":checked").val()) {
                    case "2":
                        //時給
                        var $trainingSalaryOfHour = $("#trainingSalaryOfHour");
                        if ($trainingSalaryOfHour.val() === "") {
                            $trainingSalaryOfHour.val(0);
                        }
                        //研修時給：必須チェック
                        if (!aspit.validateNotEmpty($trainingSalaryOfHour, "研修時給")) {
                            return false;
                        }
                        //研修時給：全角文字を半角文字に変換
                        $trainingSalaryOfHour.val(aspit.zenkakuToHankaku($trainingSalaryOfHour.val()));
                        //研修時給：数値チェック(5,0)
                        if (!aspit.validateNumericCode0($trainingSalaryOfHour, "研修時給", 5)) {
                            return false;
                        }
                        break;
                    case "3":
                        //日給
                        var $trainingSalaryOfDay = $("#trainingSalaryOfDay");
                        if ($trainingSalaryOfDay.val() === "") {
                            $trainingSalaryOfDay.val(0);
                        }
                        //研修日給：必須チェック
                        if (!aspit.validateNotEmpty($trainingSalaryOfDay, "研修日給")) {
                            return false;
                        }
                        //研修日給：全角文字を半角文字に変換
                        $trainingSalaryOfDay.val(aspit.zenkakuToHankaku($trainingSalaryOfDay.val()));
                        //研修日給：数値チェック(5,0)
                        if (!aspit.validateNumericCode0($trainingSalaryOfDay, "研修日給", 5)) {
                            return false;
                        }
                        break;
                }
            }
            var $warningPersonalCost = $("#warningPersonalCost");
            if ($warningPersonalCost.val() !== "") {
                //人件費警告全額：数値チェック(4,0)
                if (!aspit.validateNumericCode0($warningPersonalCost, "人件費警告金額", 4)) {
                    return false;
                }
            }
            //旅券（パスポート）：必須チェック
            if (!afCheckValidityPeriodSettingForeigner("旅券（パスポート）", "passportDateFrom_Y", "passportDateFrom_M", "passportDateFrom_D", "passportDateTo_Y", "passportDateTo_M", "passportDateTo_D")) {
                return false;
            }
            //旅券（パスポート）From：日付妥当性チェック
            if (!aspit.validateDateByPrefix("passportDateFrom", "旅券（パスポート）From", false, false)) {
                return false;
            }
            //旅券（パスポート）To：日付妥当性チェック
            if (!aspit.validateDateByPrefix("passportDateTo", "旅券（パスポート）To", false, false)) {
                return false;
            }
            //旅券（パスポート）：大小比較チェック
            if (!aspit.validateCompareDateByPrefix("passportDateFrom", "passportDateTo", "旅券（パスポート）")) {
                return false;
            }
            //入国査証（ビザ）：必須チェック
            if (!afCheckValidityPeriodSettingForeigner("入国査証（ビザ）", "visaDateFrom_Y", "visaDateFrom_M", "visaDateFrom_D", "visaDateTo_Y", "visaDateTo_M", "visaDateTo_D")) {
                return false;
            }
            //入国査証（ビザ）From：日付妥当性チェック
            if (!aspit.validateDateByPrefix("visaDateFrom", "入国査証（ビザ）From", false, false)) {
                return false;
            }
            //入国査証（ビザ）To：日付妥当性チェック
            if (!aspit.validateDateByPrefix("visaDateTo", "入国査証（ビザ）To", false, false)) {
                return false;
            }
            //入国査証（ビザ）：大小比較チェック
            if (!aspit.validateCompareDateByPrefix("visaDateFrom", "visaDateTo", "入国査証（ビザ）")) {
                return false;
            }
            //在留期間：必須チェック
            if (!afCheckValidityPeriodSettingForeigner("在留期間", "stayDateFrom_Y", "stayDateFrom_M", "stayDateFrom_D", "stayDateTo_Y", "stayDateTo_M", "stayDateTo_D")) {
                return false;
            }
            //在留期間From：日付妥当性チェック
            if (!aspit.validateDateByPrefix("stayDateFrom", "在留期間From", false, false)) {
                return false;
            }
            //在留期間To：日付妥当性チェック
            if (!aspit.validateDateByPrefix("stayDateTo", "在留期間To", false, false)) {
                return false;
            }
            //在留期間：大小比較チェック
            if (!aspit.validateCompareDateByPrefix("stayDateFrom", "stayDateTo", "在留期間")) {
                return false;
            }
            break;
        case "criteriaTabContent_workSettings":
            //＜勤務設定タブ＞
            var xIdx;
            var xId;
            for (xIdx = 0; xIdx <= 7; xIdx++) {
                xId = String(xIdx);
                // 超過時間の範囲チェック
                if (!asFuncOverTimeRangeChk(xId)) {
                    return false;
                }
                // 休憩時間1～3の必須チェック
                if (!asFuncRestItemChk(xId)) {
                    return false;
                }
                //シフトパターンが設定されていたら、チェック開始
                if ($("#shiftPattern_" + xId).val() !== "-1") {
                    // ｼﾌﾄ時間と休憩時間1～3の大小チェック
                    if (!asFuncCompareShiftTimeAndRestTime(xId)) {
                        return false;
                    }
                    //休憩時間の時系列チェック
                    if (!asFuncRestTimeSeriesChk(xId)) {
                        return false;
                    }
                }
            }
            break;
        case "criteriaTabContent_fixedTimeSettings":
            //＜所定時間・日数タブ＞
            if (!afValidateFixedTimeSettings()) {
                return false;
            }
            break;
        case "criteriaTabContent_ouenSakiSettings":
            //＜応援設定タブ＞
            var checkNG = false;
            var $ouenFlag = $(".ouen-flag");
            $ouenFlag.each(function () {
                if ($(this).prop("checked")) {
                    var $thisOuenTrafficCost = $(this).parent().parent().find(".ouen-traffic-cost").find("input[type='text']");
                    if ($thisOuenTrafficCost.val() === "") {
                        $thisOuenTrafficCost.val(0);
                    }
                    //応援交通費：全角文字を半角文字に変換
                    $thisOuenTrafficCost.val(aspit.zenkakuToHankaku($thisOuenTrafficCost.val()));
                    //応援交通費：数値チェック(5,0)
                    if (!aspit.validateNumericCode0($thisOuenTrafficCost, "応援交通費", 5)) {
                        checkNG = true;
                        return false;
                    }
                    var $thisTankaUpSettings = $(this).parent().parent().find(".tanka-up-settings");
                    if ($thisTankaUpSettings.find("input[type='text']").val() === "") {
                        $thisTankaUpSettings.find("input[type='text']").val(0);
                    }
                    //単価UP設定：全角文字を半角文字に変換
                    $thisTankaUpSettings.find("input[type='text']").val(aspit.zenkakuToHankaku($thisTankaUpSettings.find("input[type='text']").val()));
                    switch ($thisTankaUpSettings.find("select").val()) {
                        case "0":
                            //円UP
                            //単価UP設定：数値チェック(6,0)
                            if (!aspit.validateNumericCode0($thisTankaUpSettings.find("input[type='text']"), "単価UP設定", 6)) {
                                checkNG = true;
                                return false;
                            }
                            break;
                        case "1":
                            //％UP
                            //単価UP設定：数値チェック(3,0)
                            if (!aspit.validateNumericCode0($thisTankaUpSettings.find("input[type='text']"), "単価UP設定", 3)) {
                                checkNG = true;
                                return false;
                            }
                            break;
                    }
                }
            });
            if (checkNG) {
                return false;
            }
            break;
    }
    return true;
}

/**
 * 研修・警告タブの外国人の就労における必要書類の有効期間設定の入力チェック
 *
 * @param xStrPeriodName
 * @param xID_From_Y
 * @param xID_From_M
 * @param xID_From_D
 * @param xID_To_Y
 * @param xID_To_M
 * @param xID_To_D
 */
function afCheckValidityPeriodSettingForeigner(xStrPeriodName, xID_From_Y, xID_From_M, xID_From_D, xID_To_Y, xID_To_M, xID_To_D) {
    var $xFromY = $("#" + xID_From_Y);
    var $xFromM = $("#" + xID_From_M);
    var $xFromD = $("#" + xID_From_D);
    var $xToY = $("#" + xID_To_Y);
    var $xToM = $("#" + xID_To_M);
    var $xToD = $("#" + xID_To_D);
    //入力必須チェック
    if ($xFromY.val() !== "" || $xFromM.val() !== "" || $xFromD.val() !== "" || $xToY.val() !== "" || $xToM.val() !== "" || $xToD.val() !== "") {
        if (!aspit.validateNotEmpty($xFromY, xStrPeriodName + "(FROM・年)")) {
            return false;
        } else if (!aspit.validateNotEmpty($xFromM, xStrPeriodName + "(FROM・月)")) {
            return false;
        } else if (!aspit.validateNotEmpty($xFromD, xStrPeriodName + "(FROM・日)")) {
            return false;
        } else if (!aspit.validateNotEmpty($xToY, xStrPeriodName + "(TO・年)")) {
            return false;
        } else if (!aspit.validateNotEmpty($xToM, xStrPeriodName + "(TO・月)")) {
            return false;
        } else if (!aspit.validateNotEmpty($xToD, xStrPeriodName + "(TO・日)")) {
            return false;
        }
    }
    return true;
}

/**
 * 超過時間の範囲チェック
 *
 * @param xId 曜日
 */
function asFuncOverTimeRangeChk(xId) {
    var xTemp;
    var $overtimeHour = $("#overtimeHour_" + xId);
    xTemp = ($overtimeHour.val() - 0) + ($("#overtimeMinute_" + xId).val() - 0) / 60;
    if (xTemp === 0 || xTemp > 24) {
        alert("超過時間は00時間05分～24時間00分の範囲で入力してください。");
        aspit.setFocus($overtimeHour);
        return false;
    }
    return true;
}

/**
 * 休憩時間の項目必須チェック（全て空白か全て記入済みならOK）
 *
 * @param xId 曜日
 */
function asFuncRestItemChk(xId) {
    var xRestNum;
    var xF_Hour;
    var xF_Minute;
    var xT_Hour;
    var xT_Minute;
    var xInputBlankFlg = 0;
    var message = "休憩時間１から順に入力してください。";
    for (xRestNum = 1; xRestNum <= 3; xRestNum++) {
        var $restStartHour = $("#rest" + xRestNum + "StartHour_" + xId);
        var $restStartMinute = $("#rest" + xRestNum + "StartMinute_" + xId);
        var $restEndHour = $("#rest" + xRestNum + "EndHour_" + xId);
        var $restEndMinute = $("#rest" + xRestNum + "EndMinute_" + xId);
        xF_Hour = $restStartHour.val();
        xF_Minute = $restStartMinute.val();
        xT_Hour = $restEndHour.val();
        xT_Minute = $restEndMinute.val();
        if (xF_Hour === "" && xF_Minute === "" && xT_Hour === "" && xT_Minute === "") {
            // 全て空白はOK
            xInputBlankFlg = 1;
        } else if (xF_Hour !== "" && xF_Minute !== "" && xT_Hour !== "" && xT_Minute !== "") {
            // 全て入力済はチェック継続
            //前に空白の入力項目があれば、歯抜けのためエラー
            if (xInputBlankFlg === 1) {
                alert(message);
                aspit.setFocus($restStartHour);
                return false;
            }
        } else {
            if (xInputBlankFlg === 1) {
                alert(message);
                if (xT_Minute !== "") {
                    aspit.setFocus($restEndMinute);
                } else if (xT_Hour !== "") {
                    aspit.setFocus($restEndHour);
                } else if (xF_Minute !== "") {
                    aspit.setFocus($restStartMinute);
                } else {
                    aspit.setFocus($restStartHour);
                }
                return false;
            } else {
                alert("休憩時間を入力する際は開始時間と終了時間を全て入力してください。");
                if (xF_Hour === "") {
                    aspit.setFocus($restStartHour);
                } else if (xF_Minute === "") {
                    aspit.setFocus($restStartMinute);
                } else if (xT_Hour === "") {
                    aspit.setFocus($restEndHour);
                } else {
                    aspit.setFocus($restEndMinute);
                }
            }
            return false;
        }
    }
    return true;
}

/**
 * ｼﾌﾄ時間と休憩時間1～3の大小チェック
 *
 * @param xId 曜日
 */
function asFuncCompareShiftTimeAndRestTime(xId) {
    var xRestNum;
    var x_HourMinute_WorkStart_F = $("#workStartHour_" + xId).val() + $("#workStartMinute_" + xId).val() - 0;
    var x_HourMinute_WorkStart_T = $("#workEndHour_" + xId).val() + $("#workEndMinute_" + xId).val() - 0;
    var x_HourMinute_Rest_F;
    var x_HourMinute_Rest_T;
    var message = "休憩時間は出退勤時間外の入力はできません。\n（※「出勤＝休憩開始」「退勤＝休憩終了」は無効です）";
    //24時間ｼﾌﾄ（朝９時から翌朝９時まで、など）を考慮
    if (x_HourMinute_WorkStart_F >= x_HourMinute_WorkStart_T) {
        x_HourMinute_WorkStart_T = x_HourMinute_WorkStart_T + 2400;
    }
    for (xRestNum = 1; xRestNum <= 3; xRestNum++) {
        //入力済みかどうか
        var $restStartHour = $("#rest" + xRestNum + "StartHour_" + xId);
        var $restStartMinute = $("#rest" + xRestNum + "StartMinute_" + xId);
        var $restEndHour = $("#rest" + xRestNum + "EndHour_" + xId);
        var $restEndMinute = $("#rest" + xRestNum + "EndMinute_" + xId);
        if ($restStartHour.val() + $restStartMinute.val() !== "" && $restEndHour.val() + $restEndMinute.val() !== "") {
            x_HourMinute_Rest_F = $restStartHour.val() + $restStartMinute.val() - 0;
            x_HourMinute_Rest_T = $restEndHour.val() + $restEndMinute.val() - 0;
            //出勤時間が日付またぎかどうか
            if (x_HourMinute_WorkStart_T < 2400) {
                //日付またぎ　無し
            } else {
                //日付またぎ　有り
                if (x_HourMinute_Rest_F < x_HourMinute_WorkStart_F) {
                    x_HourMinute_Rest_F = x_HourMinute_Rest_F + 2400;
                }
                if (x_HourMinute_Rest_T < x_HourMinute_WorkStart_F) {
                    x_HourMinute_Rest_T = x_HourMinute_Rest_T + 2400;
                }
            }
            if (x_HourMinute_WorkStart_F >= x_HourMinute_Rest_F) {
                alert(message);
                aspit.setFocus($restStartHour);
                return false;
            } else if (x_HourMinute_Rest_F >= x_HourMinute_Rest_T) {
                alert(message);
                aspit.setFocus($restStartHour);
                return false;
            } else if (x_HourMinute_Rest_T >= x_HourMinute_WorkStart_T) {
                alert(message);
                aspit.setFocus($restEndHour);
                return false;
            }
        }
    }
    return true;
}

/**
 * 休憩時間(休憩1～3)の時系列チェック
 *
 * @param xId 曜日
 */
function asFuncRestTimeSeriesChk(xId) {
    var PrvTime_F;
    var PrvTime_T;
    var NxtTime_F;
    var NxtTime_T;
    var x_HourMinute_WorkStart_F = $("#workStartHour_" + xId).val() + $("#workStartMinute_" + xId).val() - 0;
    var message = "休憩時間が重複しています。";
    for (var xIdx = 1; xIdx < 3; xIdx++) {
        var $restStartHour = $("#rest" + xIdx + "StartHour_" + xId);
        var $restStartMinute = $("#rest" + xIdx + "StartMinute_" + xId);
        var $restEndHour = $("#rest" + xIdx + "EndHour_" + xId);
        var $restEndMinute = $("#rest" + xIdx + "EndMinute_" + xId);
        var $nextRestStartHour = $("#rest" + (xIdx + 1) + "StartHour_" + xId);
        var $nextRestStartMinute = $("#rest" + (xIdx + 1) + "StartMinute_" + xId);
        var $nextRestEndHour = $("#rest" + (xIdx + 1) + "EndHour_" + xId);
        var $nextRestEndMinute = $("#rest" + (xIdx + 1) + "EndMinute_" + xId);
        //ToとNextのFromが入力済みであること
        if ($restEndHour.val() + $restEndMinute.val() !== "" && $nextRestStartHour.val() + $nextRestStartMinute.val() !== "") {
            //終了時間と次の開始時間で、かぶらないこと
            PrvTime_F = $restStartHour.val() + $restStartMinute.val() - 0;
            PrvTime_T = $restEndHour.val() + $restEndMinute.val() - 0;
            NxtTime_F = $nextRestStartHour.val() + $nextRestStartMinute.val() - 0;
            NxtTime_T = $nextRestEndHour.val() + $nextRestEndMinute.val() - 0;

            //日付またぎの調整
            if (x_HourMinute_WorkStart_F > PrvTime_F) {
                PrvTime_F = PrvTime_F + 2400;
            }
            if (x_HourMinute_WorkStart_F > PrvTime_T) {
                PrvTime_T = PrvTime_T + 2400;
            }
            if (x_HourMinute_WorkStart_F > NxtTime_F) {
                NxtTime_F = NxtTime_F + 2400;
            }
            if (x_HourMinute_WorkStart_F > NxtTime_T) {
                NxtTime_T = NxtTime_T + 2400;
            }

            if (PrvTime_F > NxtTime_F && PrvTime_F > NxtTime_T) {
                //入力順不正
                //                | prvF ---- prvT
                // nxtF ---- nxtT |
                alert("休憩時間の入力順が不正です。");
                aspit.setFocus($nextRestStartHour);
                return false;
            } else if (PrvTime_F <= NxtTime_T && NxtTime_T <= PrvTime_T) {
                //prvF < nxtT < prvT(重複 -- nxtT )
                //                 prvF ---- prvT
                //           nxtF ---- nxtT
                alert(message);
                aspit.setFocus($nextRestEndHour);
                return false;
            } else if (NxtTime_F <= PrvTime_F && PrvTime_T <= NxtTime_T) {
                //                 prvF ---- prvT
                //           nxtF --------------- nxtT
                alert(message);
                aspit.setFocus($nextRestStartHour);
                return false;
            } else if (PrvTime_F <= NxtTime_F && NxtTime_F <= PrvTime_T) {
                //prvF < nxtF < prvT(重複 -- nxtF )
                //                 prvF ---- prvT
                //                      nxtF ---- nxtT
                alert(message);
                aspit.setFocus($nextRestStartHour);
                return false;
            }
        }
    }
    return true;
}

/**
 * 所定時間設定を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateFixedTimeSettings() {
    var checkFlag = true;
    $(".year-area").each(function () {
        if ($(this).css("display") === "block") {
            $(this).find(".fixed-time").each(function () {
                var $fixedDayCount = $(this).parent().parent().find(".fixed-day-count");
                if ($(this).val() !== "" || $fixedDayCount.val() !== "") {
                    //所定時間：必須チェック
                    if (!aspit.validateNotEmpty($(this), "所定時間")) {
                        checkFlag = false;
                        return false;
                    }
                    //所定時間：全角文字を半角文字に変換
                    $(this).val(aspit.zenkakuToHankaku($(this).val()));
                    //所定時間：数値チェック(3,2)
                    if (parseFloat($(this).val()) <= 0) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "所定時間"));
                        aspit.setFocus($(this));
                        checkFlag = false;
                        return false;
                    }
                    if (!aspit.validateNumeric($(this), "所定時間", 3, 2)) {
                        checkFlag = false;
                        return false;
                    }
                    $(this).val(parseFloat($(this).val()).toFixed(2));
                    //所定日数：必須チェック
                    if (!aspit.validateNotEmpty($fixedDayCount, "所定日数")) {
                        checkFlag = false;
                        return false;
                    }
                    //所定日数：全角文字を半角文字に変換
                    $fixedDayCount.val(aspit.zenkakuToHankaku($fixedDayCount.val()));
                    //所定日数：数値チェック(2,0)
                    if (!aspit.validateNumericCode1($fixedDayCount, "所定日数", 2)) {
                        checkFlag = false;
                        return false;
                    }
                }
            });
        }
    });
    return checkFlag;
}

/**
 * 従業員設定画面＆勤務設定画面の相関チェック(出退勤区分に応じたチェック)
 *
 * @return {boolean} true:チェック結果がOK、false:チェック結果がNG
 */
function asjCheckWorkStartWorkEnd() {
    var xBase_F;
    var xBase_T;
    var xRest_F;
    var xRest_T;
    var xIdx;
    var xIdx_rest;
    var xId;
    var message = "出勤管理の場合、基本勤務時間内に休憩時間をおさめて下さい。";
    if ($("#workStartKanriKubun").val() === "1") {
        //出勤管理区分が出勤管理の場合、基本勤務時間内に休憩はおさまらなければならない
        for (xIdx = 0; xIdx < 8; xIdx++) {
            xId = String(xIdx);

            //シフトパターンが設定されていたら、チェック開始
            if ($("#shiftPattern_" + xId).val() !== "-1") {
                for (xIdx_rest = 1; xIdx_rest <= 3; xIdx_rest++) {
                    var $restStartHour = $("#rest" + xIdx_rest + "StartHour_" + xId);
                    xBase_F = asjDateToInt($("#baseStartHour_" + xId).val(), $("#baseStartMinute_" + xId).val());
                    xBase_T = asjDateToInt($("#baseEndHour_" + xId).val(), $("#baseEndMinute_" + xId).val());
                    xRest_F = asjDateToInt($restStartHour.val(), $("#rest" + xIdx_rest + "StartMinute_" + xId).val());
                    xRest_T = asjDateToInt($("#rest" + xIdx_rest + "EndHour_" + xId).val(), $("#rest" + xIdx_rest + "EndMinute_" + xId).val());

                    //休憩開始時間が無しではない時(開始時間が入った時点で終了時間は入っている)
                    if ($restStartHour.val() !== "") {
                        //勤務時間のパターンによって、時間調整は異なる
                        if (xBase_F === xBase_T) {
                            //①勤務時間開始 = 勤務時間終了の場合(24時間勤務とする)
                            //大小関係：休憩開始 ＜ 勤務開始 ＜ 休憩終了 だと不正
                            if (xRest_F < xBase_F && xBase_F < xRest_T) {
                                alert(message);
                                asjSetFocusWorkStartWorkEnd("rest" + xIdx_rest + "StartHour_" + xId);
                                return false;
                            }
                            //大小関係：休憩開始 ＜ 勤務終了 ＜ 休憩終了 だと不正
                            xBase_T = xBase_T + 2400;
                            if (xRest_F > xRest_T) {
                                //休憩終了を＋24Hour（日またぎ）
                                xRest_T = xRest_T + 2400;
                            }
                            if (xRest_F < xBase_T && xBase_T < xRest_T) {
                                alert(message);
                                asjSetFocusWorkStartWorkEnd("rest" + xIdx_rest + "EndHour_" + xId);
                                return false;
                            }
                        } else {
                            if (xBase_F > xBase_T) {
                                //②勤務時間開始 > 勤務時間終了の場合(日跨ぎの場合)
                                xBase_T = xBase_T + 2400;
                                if (xRest_F > xRest_T) {
                                    //休憩時間が日またぎの場合
                                    xRest_T = xRest_T + 2400;
                                } else if (xBase_F > xRest_T) {
                                    //勤務終了時間 > 休憩終了時間
                                    xRest_F = xRest_F + 2400;
                                    xRest_T = xRest_T + 2400;
                                }
                            } else {
                                //③勤務時間開始 < 勤務時間終了の場合(通常)
                            }

                            //大小関係：勤務開始 <= 休憩開始 < 休憩終了 <= 勤務終了 であるべき
                            //　　　　⇒
                            //　　　　　休憩開始 < 勤務開始 Or 勤務終了 < 休憩終了 だと不正
                            if (xRest_F < xBase_F) {
                                //休憩開始 < 勤務開始 のとき、休憩開始が不正
                                alert(message);
                                asjSetFocusWorkStartWorkEnd("rest" + xIdx_rest + "StartHour_" + xId);
                                return false;
                            }
                            if (xBase_T < xRest_T) {
                                //勤務終了 <= 休憩終了 のとき、休憩終了が不正
                                alert(message);
                                asjSetFocusWorkStartWorkEnd("rest" + xIdx_rest + "EndHour_" + xId);
                                return false;
                            }
                        }
                    }
                }
            }
        }
    }
    return true;
}

/**
 * 時間をInt化
 *
 * @param jHour 時
 * @param jMin 分
 * @return Int化した値
 */
function asjDateToInt(jHour, jMin) {
    if (jHour !== 0) {
        jHour = jHour * 100;
    } else {
        jHour = 0;
    }
    if (jMin !== 0) {
        jMin = jMin * 1;
    } else {
        jMin = 0;
    }
    return jHour + jMin;
}

/**
 * エラー時のフォーカス設定処理。
 *
 * @param xIdWork 勤務設定の際にフォーカス設定するID
 */
function asjSetFocusWorkStartWorkEnd(xIdWork) {
    $(".criteria-tab-content").each(function () {
        if (!$(this).hasClass("display-none")) {
            if ($(this).attr("id") === "criteriaTabContent_base") {
                $("#workStartKanriKubun").focus();
            } else {
                $("#" + xIdWork).focus();
            }
        }
    });
}

/**
 * 勤怠基本マスタに準拠できない不正パターンかどうかを返す
 *
 * @return {boolean} true:不正パターンである、false:不正パターンでない
 */
function afMasterTargetDataNone() {
    if ($("#hidTraineeInfoModifiedBtnClickedFlag").val() === "0") {
        if ($("input[name=trainingPeriodSettings]:checked").val() === "1") {
            //研修期間設定区分：個人設定
            if ($("#trainingPeriod").val() === "") {
                if ($("input[name=traineeKubun]:checked").val() === "1") {
                    //研修者区分：研修者である
                    return true;
                }
            }
        }
    }
    return false;
}

/**
 * 企業名変更時の処理
 *
 */
function asjChangeKigyoCd() {
    $("#hidShainBaseInfoEditFlag").val("1");
    if ($("#shoriMode").val() === "insert") {
        //企業名変更時→引数１：確認アラート表示
        asAjax_KintaiBaseHidden(1);
    }
    //店舗名表示部（ラベル）初期化
    asTenpoLblDisplayInit();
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

/**
 * 削除ボタン押下時処理。
 *
 */
function asOnClickDeletePaidHolidayData() {
    asHidePaidHolidayKanriMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    isModified_paidHolidayKanriForm = false;

    var xMergeData = [
        {"name": "kigyoCode", "value": $(paidHolidayKanriForm.kigyoCode).val()},
        {"name": "shainCode", "value": $(paidHolidayKanriForm.shainCode).val()}
    ];
    //削除実行
    asDeletePaidHolidayData(aspit.getFormData(null, xMergeData, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asDeletePaidHolidayData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHidePaidHolidayKanriMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asDeletePaidHolidayData"
        , url: URL_DELETE_PAID_HOLIDAY_DATA
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            //メッセージ表示
            $("#paidHolidayKanriMeisai").hide();
            asShowPaidHolidayKanriMessage(json.resultMessage);
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowPaidHolidayKanriMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 保存ボタン押下時処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asOnClickUpdatePaidHolidayData(vData) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidatePaidHolidayKanriForm()) {
        return;
    }

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_paidHolidayKanriForm = false;

    //更新実行
    asUpdatePaidHolidayData(vData);
}

/**
 *更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asUpdatePaidHolidayData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdatePaidHolidayData"
        , url: URL_UPDATE_PAID_HOLIDAY_DATA
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            //メッセージ表示
            $("#paidHolidayKanriMeisai").hide();
            asShowPaidHolidayKanriMessage(json.resultMessage);
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowPaidHolidayKanriMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 有休管理レイヤフォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidatePaidHolidayKanriForm() {
    if ($("#paidHolidayKanriStartFlag").val() === "1") {
        //「運用開始時」の場合
        var $paidHolidayHaveDayCount = $("#paidHolidayHaveDayCount");
        if (!$paidHolidayHaveDayCount.is(":disabled")) {
            //有休残日数：必須チェック
            if (!aspit.validateNotEmpty($paidHolidayHaveDayCount, "有休残日数")) {
                return false;
            }
            //有休残日数：数値チェック
            if (!aspit.validateNumeric($paidHolidayHaveDayCount, "有休残日数", 2, 1, 0, "")) {
                return false;
            }
            if (!afValidatePaidHolidayKanriForm_decimal($paidHolidayHaveDayCount, "有休残日数")) {
                return false;
            }
        }
        //開始年月日：日付妥当性チェック（※自動付与しない場合のみ未来日NG）
        if (!aspit.validateDateByPrefix("paidHolidayStartDate", "開始年月日", true, ($("#automaticAddFlag").val() === "0"))) {
            return false;
        }
        //開始年月日：大小比較チェック
        if (!aspit.validateCompareDateByPrefix("hidHireDate", "paidHolidayStartDate", "入社年月日と開始年月日")) {
            return false;
        }
        var $paidHolidayAddDayCount = $("#paidHolidayAddDayCount");
        if (!$paidHolidayAddDayCount.is(":disabled")) {
            //今期付与日数：必須チェック
            if (!aspit.validateNotEmpty($paidHolidayAddDayCount, "今期付与日数")) {
                return false;
            }
            //今期付与日数：数値チェック
            if (!aspit.validateNumeric($paidHolidayAddDayCount, "今期付与日数", 2, 1, 0, "")) {
                return false;
            }
            if (!afValidatePaidHolidayKanriForm_decimal($paidHolidayAddDayCount, "今期付与日数")) {
                return false;
            }
        }
        var $paidHolidayTransferDayCount = $("#paidHolidayTransferDayCount");
        if (!$paidHolidayTransferDayCount.is(":disabled")) {
            //前期からの繰越日数：必須チェック
            if (!aspit.validateNotEmpty($paidHolidayTransferDayCount, "前期からの繰越日数")) {
                return false;
            }
            //前期からの繰越日数：数値チェック
            if (!aspit.validateNumeric($paidHolidayTransferDayCount, "前期からの繰越日数", 2, 1, 0, "")) {
                return false;
            }
            if (!afValidatePaidHolidayKanriForm_decimal($paidHolidayTransferDayCount, "前期からの繰越日数")) {
                return false;
            }
        }
        //有休残日数は、今期付与日数と前期からの繰越日数の合計値より少ない日数とする
        if (!$paidHolidayHaveDayCount.is(":disabled") && !$paidHolidayAddDayCount.is(":disabled")) {
            var paidHolidayHaveDayCount;
            var alertMessage;
            if (!$paidHolidayTransferDayCount.is(":disabled")) {
                paidHolidayHaveDayCount = parseFloat($paidHolidayAddDayCount.val()) + parseFloat($paidHolidayTransferDayCount.val());
                alertMessage = "有休残日数は、今期付与日数と前期からの繰越日数の合計値より少ない日数を入力してください。";
            } else {
                //付与回数が「初回」のとき、前期からの繰越日数は非活性化状態
                paidHolidayHaveDayCount = parseFloat($paidHolidayAddDayCount.val());
                alertMessage = "有休残日数は、今期付与日数より少ない日数を入力してください。";
            }
            if (parseFloat($paidHolidayHaveDayCount.val()) > paidHolidayHaveDayCount) {
                alert(alertMessage);
                aspit.setFocus($paidHolidayHaveDayCount);
                return false;
            }
        }
    } else {
        switch ($("#paidHolidayKanriMode").val()) {
            case PAID_HOLIDAY_KANRI_MODE_ADD:
                //「有休の付与」の場合
                var $addPaidHolidayArea = $("#addPaidHolidayArea");
                //付与年月日：日付妥当性チェック（※自動付与しない場合のみ未来日NG）
                if (!aspit.validateDateByPrefix("paidHolidayAddDate", "付与年月日", true, ($("#automaticAddFlag").val() === "0"))) {
                    return false;
                }
                //付与年月日：大小比較チェック
                if (!aspit.validateCompareDateByPrefix("hidHireDate", "paidHolidayAddDate", "入社年月日と付与年月日")) {
                    return false;
                }
                //今期付与日数：必須チェック
                var $paidHolidayAddDayCount_add = $addPaidHolidayArea.find("#paidHolidayAddDayCount");
                if (!aspit.validateNotEmpty($paidHolidayAddDayCount_add, "今期付与日数")) {
                    return false;
                }
                //今期付与日数：数値チェック
                if (!aspit.validateNumeric($paidHolidayAddDayCount_add, "今期付与日数", 2, 1, 0, "")) {
                    return false;
                }
                if (!afValidatePaidHolidayKanriForm_decimal($paidHolidayAddDayCount_add, "今期付与日数")) {
                    return false;
                }
                //前期からの繰越日数：必須チェック
                var $paidHolidayTransferDayCount_add = $addPaidHolidayArea.find("#paidHolidayTransferDayCount");
                if (!aspit.validateNotEmpty($paidHolidayTransferDayCount_add, "前期からの繰越日数")) {
                    return false;
                }
                //前期からの繰越日数：数値チェック
                if (!aspit.validateNumeric($paidHolidayTransferDayCount_add, "前期からの繰越日数", 2, 1, 0, "")) {
                    return false;
                }
                if (!afValidatePaidHolidayKanriForm_decimal($paidHolidayTransferDayCount_add, "前期からの繰越日数")) {
                    return false;
                }
                break;
            case PAID_HOLIDAY_KANRI_MODE_MODIFY:
                //「残日数調整」の場合
                //有休残日数：必須チェック
                var $modifyPaidHolidayArea = $("#modifyPaidHolidayArea");
                var $paidHolidayHaveDayCount_modify = $modifyPaidHolidayArea.find("#paidHolidayHaveDayCount");
                if (!aspit.validateNotEmpty($paidHolidayHaveDayCount_modify, "有休残日数")) {
                    return false;
                }
                //有休残日数：数値チェック
                if (!aspit.validateNumeric($paidHolidayHaveDayCount_modify, "有休残日数", 2, 1, 0, "")) {
                    return false;
                }
                if (!afValidatePaidHolidayKanriForm_decimal($paidHolidayHaveDayCount_modify, "有休残日数")) {
                    return false;
                }
                break;
        }
    }

    //チェックOK
    return true;
}

/**
 * 有休管理レイヤフォーム入力データの小数部分を検証する。
 *
 * @param {object} $target    : 判定対象のテキスト要素。
 * @param {string} name       : 判定対象の名称。
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidatePaidHolidayKanriForm_decimal($target, name) {
    if (aspit.getNumericData($target.val())["decDigit"] > 0) {
        var decimal = $target.val().split(".")[1];
        if (decimal !== "0" && decimal !== "5") {
            alert(name + "の小数部分に5以外の数値は入力できません。");
            aspit.setFocus($target);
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
function asShowPaidHolidayKanriMessage(vMessage) {
    $("#paidHolidayKanriMessageText").html(aspit.lfToBr(vMessage));
    $("#paidHolidayKanriMessageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 */
function asHidePaidHolidayKanriMessage() {
    $("#paidHolidayKanriMessageText").empty();
    $("#paidHolidayKanriMessageContainer").addClass("display-none");
}
