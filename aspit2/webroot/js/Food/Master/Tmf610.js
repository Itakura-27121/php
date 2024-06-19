/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global URL_LOAD_VIEW02: false */
/*global tmf611Form: false */
/*global URL_BLANK: false */
/*global URL_UPDATE_FOR_APPROVAL: false */
/*global URL_DELETE: false */
/*global URL_INSERT_DOWNLOAD: false */
/*global URL_UPDATE_CHECK_DOWNLOAD: false */
/*global ALL_TENPO_ALL: false */
/*global ALL_TENPO_SHAIN: false */
/*global URL_LOAD_LAYER_DL_UL_HISTORY: false */
/*global URL_LOAD_LAYER_UPLOAD: false */
/*global URL_UPLOAD_FORM: false */
/*global URL_LOAD_HISTORY_LAYER: false */
/*global pageMoveToTbf320Form: false */
/*global URL_WAIT_UPLOAD: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} employeeCodeFrom
 * @property {Object} employeeCodeTo
 * @property {Object} employeeCodeMethod
 * @property {Object} employeeNameMethod
 * @property {Object} ageConditions
 * @property {Object} retireeDisplay
 * @property {Object} approvalResult
 * @property {Object} foreignerDisplay
 * @property {Object} expirationDate_Y
 * @property {Object} expirationDate_M
 * @property {Object} expirationDate_D
 * @property {Object} img_expirationDate_calender
 * @property {Object} kanriKubunConditions
 * @property {Object} displayOrder
 * @property {Object} pageLimit
 * @property {Object} fcmode
 * @property {Object} workUserType
 * @property {Object} appPassword
 */

/**
 * ダウンロードファイルフォームの要素定義
 *
 * @typedef {Object} downloadFileForm
 * @typedef {Object} downloadFileFormDlUlHistory
 * @property {Object} fileName
 * @property {Object} filePath
 */

/**
 * 「従業員マスタ」画面用JavaScriptファイル
 *
 * @version Rev 18.4.9   No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 * @version Rev 18.11.29 No.17_088 勤怠大改修PJ_2次 アップロード、ダウンロード機能追加 by 岩武
 * @version  Rev 21.7.12  No.222 勤怠データ再計算における人件費処理の改修（s-1096） by 倉元
 * @version  Rev 21.9.29  No.243 勤怠シフトアプリ by 川上
 * @version  Rev 24.6.10  V2A9-955 人事労務管理システムとの従業員マスタ連携（s-1254） by 伊藤
 */

//DateObj
var dateAgeBaseDate;
var dateExpirationDate;
//編集フラグ
var isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
var dfd_kigyo;
var dfd_tenpo;
var dfd_busho;
var dfd_kanriKubun;
var dfd_kanriKubun1;
var dfd_kanriKubun2;
var dfd_kanriKubun3;
//TMF611の画面
var windowTMF611;
// レイヤを開いた時刻
let openTimestamp;
//定数
const $iframeUpload = $("#iframeUpload");
//アップロードファイル名
const UPLOAD_FILE_NAME_JUGYOIN = "jugyoin.csv";
const UPLOAD_FILE_NAME_YUKYU = "yukyu.csv";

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
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandInsert":
                //新規登録（コマンドリスト）
                // 引数：企業CD
                $("#kigyoCode").val("");
                // 引数：社員CD
                $("#shainCode").val("");
                asOpenWindow();
                break;
            case "commandUpload":
                //アップロード（コマンドリスト）
                asOnClick_loadLayerUpload();
                break;
            case "commandDownload":
                //ダウンロード（コマンドリスト）
                asOnClickDownload();
                break;
            case "commandApprove":
                //承認（コマンドリスト）
                asOnClickApproveData();
                break;
            case "commandDelete":
                //削除（コマンドリスト）
                asOnClickDeleteData();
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
            case "img_ageBaseDate_calender":
                //年齢（抽出条件コンテンツ・カレンダー） '%>
                dateAgeBaseDate.openCalendar();
                break;
            case "img_expirationDate_calender":
                //有効期限（抽出条件コンテンツ・カレンダー） '%>
                dateExpirationDate.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClickSearchExecute();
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
            case "commandShowLayerDlUlHistory":
                //ダウンロード/アップロード履歴（コマンドリスト）
                asOnClick_loadLayerDlUlHistory();
                break;
            case "commandLoadHistoryLayer":
                //有休情報アップロード履歴レイヤ（コマンドリスト）
                asOnClick_loadHistoryLayer();
                break;
            case "commandTemplateLoadHistoryLayer":
                //有休情報アップロードテンプレートレイヤ（コマンドリスト）
                asOnClick_loadTemplateHistoryLayer();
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
    dateAgeBaseDate = aspit.getDateObj("ageBaseDate", "年齢");
    dateAgeBaseDate.minYear = MIN_YEAR;
    dateAgeBaseDate.maxYear = MAX_YEAR;
    dateAgeBaseDate.layerLevel = 1;
    dateExpirationDate = aspit.getDateObj("expirationDate", "有効期限");
    dateExpirationDate.minYear = MIN_YEAR;
    dateExpirationDate.maxYear = MAX_YEAR;
    dateExpirationDate.layerLevel = 1;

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
        dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, null, false, [{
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
        return {
            "kigyoCode": kigyoCode
        };
    };
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
        value: ALL_TENPO_ALL,
        text: "全ての店舗（全員）"
    }, {
        value: ALL_TENPO_SHAIN,
        text: "全ての店舗（社員）"
    }]);
    //部署セレクト用
    var bushoCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        var tenpoPKey = $tenpo.val();
        if (!tenpoPKey || tenpoPKey === ALL_TENPO_ALL || tenpoPKey === ALL_TENPO_SHAIN) {
            //店舗が「全ての店舗（全員）」または「全ての店舗（社員）」の場合、「全ての店舗」扱いとする
            tenpoPKey = "";
        }
        return {
            "kigyoCode": kigyoCode,
            "tenpoPKey": tenpoPKey
        };
    };
    dfd_busho = aspit.createSelectboxDeferred("busho", "#busho", "pkey", "name", bushoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての部署"
    }]);
    //管理区分セレクト用
    var kanriKubunCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        return {
            "kigyoCode": kigyoCode
            , "pkey": 1
        };
    };
    var xKanriKubunPreData = [{
        value: "0",
        text: "全ての管理区分"
    }];
    dfd_kanriKubun = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun", "pkey", "name", kanriKubunCriteriaFactory, "0", false, xKanriKubunPreData);
    dfd_kanriKubun1 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun1", "pkey", "name", kanriKubunCriteriaFactory, "0", false, xKanriKubunPreData);
    dfd_kanriKubun2 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun2", "pkey", "name", kanriKubunCriteriaFactory, "0", false, xKanriKubunPreData);
    dfd_kanriKubun3 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun3", "pkey", "name", kanriKubunCriteriaFactory, "0", false, xKanriKubunPreData);

    /*--------------------
     * セレクトボックス連動設定
     */
    if ($kigyo.length) {
        //企業セレクトの変更イベント
        $(document).on("change", "#kigyo", function () {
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
    //検索フォーム：従業員コード・指定方法
    $(document).on("change", "#searchForm input[name=employeeCodeMethod]", asChangeEmployeeCodeMethod);
    //検索フォーム：外国人表示
    $(document).on("change", "#searchForm input[name=foreignerDisplay]", asChangeForeignerDisplay);
    //検索フォーム：管理区分条件
    $(document).on("change", "#searchForm input[name=kanriKubunConditions]", asChangeKanriKubunConditions);
    //検索フォーム：年齢
    $(document).on("change", "#ageBaseDate_Y, #ageBaseDate_M, #ageBaseDate_D", dateAgeBaseDate.setWeekName);
    //検索フォーム：有効期限
    $(document).on("change", "#expirationDate_Y, #expirationDate_M, #expirationDate_D", dateExpirationDate.setWeekName);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#meisai_page, #meisai_limit", function () {
        /*明細上部から明細下部へセレクトボックスの値を同期*/
        $("#meisaiUnder_page").val($("#meisai_page").val());
        $("#meisaiUnder_limit").val($("#meisai_limit").val());
        /*遷移開始*/
        asStartMeisaiPagination(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>の変更イベント(明細下部)
    $(document).on("change", "#meisaiUnder_page, #meisaiUnder_limit", function () {
        /*明細下部から明細上部へセレクトボックスの値を同期*/
        $("#meisai_page").val($("#meisaiUnder_page").val());
        $("#meisai_limit").val($("#meisaiUnder_limit").val());
        /*遷移開始*/
        asStartMeisaiPagination(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#meisai_page, #meisai_limit, #meisaiUnder_page, #meisaiUnder_limit", function () {
        this.prevValue = this.value;
    });
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#detailArea input, #detailArea select", function () {
        isModified_meisaiForm = true;
    });
    //明細部：「従業員コード」/「氏名」リンク押下
    $(document).on("click", ".link-to-tmf611", function () {
        // 引数：企業CD
        $("#kigyoCode").val($(this).find(".kigyo-code").val());
        // 引数：社員CD
        $("#shainCode").val($(this).find(".shain-code").val());
        asOpenWindow();
    });
    //TMF610の画面を閉じるときにTMF611の画面も閉じる
    $(window).on("unload", function () {
        if (windowTMF611) {
            windowTMF611.close();
        }
    });
    //明細部：承認チェックボックスの変更イベント
    $(document).on("change", ".approveFlag", function () {
        var key = $(this).parent().find(":hidden").val();
        if ($(this).prop("checked")) {
            $("#approve_" + key).val("approve");
        } else {
            var checkFlag = false;
            $("." + key).each(function () {
                if ($(this).parent().find(".approveFlag").prop("checked")) {
                    //同一社員CDでチェック有り
                    checkFlag = true;
                    return false;
                }
            });
            if (!checkFlag) {
                $("#approve_" + key).val("notApprove");
            }
        }
    });
    //明細部：削除チェックボックスの変更イベント
    $(document).on("change", ".deleteFlag", function () {
        var key = $(this).parent().find(":hidden").val();
        if ($(this).prop("checked")) {
            $("#delete_" + key).val("delete");
        } else {
            var checkFlag = false;
            $("." + key).each(function () {
                if ($(this).parent().find(".deleteFlag").prop("checked")) {
                    //同一社員CDでチェック有り
                    checkFlag = true;
                    return false;
                }
            });
            if (!checkFlag) {
                $("#delete_" + key).val("notDelete");
            }
        }
    });

    /*--------------------
     * DL/UL履歴レイヤーイベント割り当て
     */
    $(document).on("click", ".show-detail", function () {
        showDetail_downloadUploadHistoryLayer($(this));
    });
    $(document).on("click", "#detailTable_loadLayerDlHistory .download-file, #detailTable_loadLayerUlHistory .download-file", function () {
        asDownloadFile_downloadUploadHistoryLayer(this);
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
    $("#kanrikubunconditions-" + aspit.loadCookie("kanriKubunConditions", 1)).prop("checked", true);
    $("#employeecodemethod-" + aspit.loadCookie("employeeCodeMethod", 1)).prop("checked", true);
    $("#employeenamemethod-" + aspit.loadCookie("employeeNameMethod", 1)).prop("checked", true);
    $("#ageconditions-" + aspit.loadCookie("ageConditions", 1)).prop("checked", true);
    $("#retireedisplay-" + aspit.loadCookie("retireeDisplay", 0)).prop("checked", true);
    $("#approvalresult-" + aspit.loadCookie("approvalResult", 1)).prop("checked", true);
    $("#foreignerdisplay-" + aspit.loadCookie("foreignerDisplay", 3)).prop("checked", true);
    $("#displayorder-" + aspit.loadCookie("displayOrder", $("#hidDisplayOrder").val() - 0)).prop("checked", true);
    $("#apppassword-" + aspit.loadCookie("appPassword", 2)).prop("checked", true);

    //表示制御
    asToggleSearchBlock(true);
    asChangeEmployeeCodeMethod();
    asChangeForeignerDisplay();
    asChangeKanriKubunConditions();
    dateAgeBaseDate.setWeekName();
    dateExpirationDate.setWeekName();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandInsert").removeClass("display-none");
    }
    //セレクトボックス全部クリア
    $("#kigyo, #tenpo, #busho, #kanriKubun").empty();
    //セレクトボックス初期化処理
    if ($(searchForm.fcmode).val() === "1") {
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
            .always(aspit.closeLoadingWait);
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
                .always(aspit.closeLoadingWait);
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
                .always(aspit.closeLoadingWait);
        }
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
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("kanriKubunConditions", $("input[name=kanriKubunConditions]:checked").val());
    aspit.saveCookie("employeeCodeMethod", $("input[name=employeeCodeMethod]:checked").val());
    aspit.saveCookie("employeeNameMethod", $("input[name=employeeNameMethod]:checked").val());
    aspit.saveCookie("ageConditions", $("input[name=ageConditions]:checked").val());
    aspit.saveCookie("retireeDisplay", $("input[name=retireeDisplay]:checked").val());
    aspit.saveCookie("approvalResult", $("input[name=approvalResult]:checked").val());
    aspit.saveCookie("foreignerDisplay", $("input[name=foreignerDisplay]:checked").val());
    aspit.saveCookie("displayOrder", $("input[name=displayOrder]:checked").val());
    aspit.saveCookie("appPassword", $("input[name=appPassword]:checked").val());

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
    //部署リスト表示チェック
    var $busho = $("#busho");
    if ($busho.val() === null) {
        alert("部署リストが読み込まれていないため、検索できません。");
        return false;
    }
    //部署名選択チェック
    if ($busho.length && !$busho.val()) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "部署名"));
        return;
    }
    if ($(searchForm.kanriKubunConditions).filter(":checked").val() === "0") {
        //管理区分条件：OR
        //管理区分リスト表示チェック
        var $kanriKubun = $("#kanriKubun");
        if ($kanriKubun.val() === null) {
            alert("管理区分リストが読み込まれていないため、検索できません。");
            return false;
        }
        //管理区分選択チェック
        if ($kanriKubun.length && !$kanriKubun.val()) {
            alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "管理区分"));
            return;
        }
    }
    //従業員CD：数値チェック(8,0)
    var $employeeCodeFrom = $("#employeeCodeFrom");
    var $employeeCodeTo = $("#employeeCodeTo");
    if (!aspit.validateNumericCode1($employeeCodeFrom, "従業員コード(From)", 8)) {
        return false;
    }
    if ($(searchForm.employeeCodeMethod).filter(":checked").val() === "4") {
        //範囲指定
        if (!aspit.validateNumericCode1($employeeCodeTo, "従業員コード(To)", 8)) {
            return false;
        }
        //従業員CD：大小比較チェック
        if (!aspit.validateCompareNumeric($employeeCodeFrom, $employeeCodeTo, "従業員コード")) {
            return false;
        }
    }
    //氏名：最大長チェック
    if (!aspit.validateMaxLength($("#employeeName"), "氏名", 20)) {
        return false;
    }
    //年齢：日付妥当性チェック
    if (!aspit.validateDateByPrefix("ageBaseDate", "年齢")) {
        return false;
    }
    //年齢：数値チェック(3,0)
    var $age = $("#age");
    if (!aspit.validateNumericCode0($age, "年齢", 3)) {
        return false;
    }
    //年齢：必須チェック
    var $ageBaseDateY = $("#ageBaseDate_Y");
    if ($ageBaseDateY.val() !== "") {
        //日付が入力有の場合、年齢の入力必須
        if (!aspit.validateNotEmpty($age, "年齢")) {
            return false;
        }
    }
    if ($age.val() !== "") {
        //年齢が入力有の場合、日付の入力必須
        if (!aspit.validateNotEmpty($ageBaseDateY, "日付")) {
            return false;
        }
    }
    //勤務実績：数値チェック(2,0)
    if (!aspit.validateNumericCode1($("#kintaiDataMonth"), "勤務実績", 2)) {
        return false;
    }
    //有効期限：日付妥当性チェック
    if (!aspit.validateDateByPrefix("expirationDate", "有効期限")) {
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
    $("#commandDelete").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    console.log(URL_LOAD_VIEW02);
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
    switch ($("#resultCode").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Div・コマンドボタンを表示
            $("#resultContainer").show();
            $("#commandDelete").removeClass("display-none");
            if ($(".approve-flag").length) {
                $("#commandApprove").removeClass("display-none");
            } else {
                $("#commandApprove").addClass("display-none");
            }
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
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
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
 * 新規登録ボタン または 従業員リンク押下時処理。
 *
 */
function asOpenWindow() {
    var xOption = "scrollbars=1,resizable=1";
    windowTMF611 = window.open(URL_BLANK, "TMF611", xOption);
    tmf611Form.submit();
}

/**
 * 承認ボタン押下時処理。
 *
 */
function asOnClickApproveData() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //承認チェックボックスにチェックは入っているか確認
    var checkNG = true;
    $(".approve-list").each(function () {
        if ($(this).val() === "approve") {
            //チェックOK
            checkNG = false;
            return false;
        }
    });
    if (checkNG) {
        //チェックNG
        alert("承認対象をチェックしてください。");
        return false;
    }
    isModified_meisaiForm = false;

    //承認実行
    asApproveData(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 承認実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asApproveData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#commandApprove").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asApproveData"
        , url: URL_UPDATE_FOR_APPROVAL
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 削除ボタン押下時処理。
 *
 */
function asOnClickDeleteData() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //削除チェックボックスにチェックは入っているか確認
    var checkNG = true;
    $(".delete-list").each(function () {
        if ($(this).val() === "delete") {
            //チェックOK
            checkNG = false;
            return false;
        }
    });
    if (checkNG) {
        //チェックNG
        alert("削除対象をチェックしてください。");
        return false;
    }

    if (!confirm("従業員情報を削除します。よろしいですか？")) {
        return;
    }
    isModified_meisaiForm = false;

    //削除実行
    asDeleteData(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asDeleteData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#commandDelete").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asDeleteData"
        , url: URL_DELETE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 従業員コード・指定方法の変更時処理。
 *
 */
function asChangeEmployeeCodeMethod() {
    switch ($(searchForm.employeeCodeMethod).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.employeeCodeTo).prop("disabled", true);
            break;
        case "4":
            //範囲指定
            $(searchForm.employeeCodeTo).prop("disabled", false);
            break;
    }
}

/**
 * 外国人表示の変更時処理。
 *
 */
function asChangeForeignerDisplay() {
    switch ($(searchForm.foreignerDisplay).filter(":checked").val()) {
        case "1":
            //登録あり
            $(searchForm.expirationDate_Y).prop("disabled", false);
            $(searchForm.expirationDate_M).prop("disabled", false);
            $(searchForm.expirationDate_D).prop("disabled", false);
            $(searchForm.img_expirationDate_calender).show();
            break;
        case "2":
        case "3":
            //登録なし
            //全員
            $(searchForm.expirationDate_Y).prop("disabled", true);
            $(searchForm.expirationDate_M).prop("disabled", true);
            $(searchForm.expirationDate_D).prop("disabled", true);
            $(searchForm.img_expirationDate_calender).hide();
            break;
    }
}

/**
 * 管理区分条件の変更時処理。
 *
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
 * ダウンロードボタン押下時処理。
 */
function asOnClickDownload() {
    //一番上にスクロールさせる
    aspit.scrollTop();

    //リトライカウント初期化
    $("#retryCount").val("0");

    const xMergeData = [
        {"name": "employeeCodeList", "value": $("#employeeCodeList").val()},
        {"name": "kigyoName", "value": $("#kigyo").find("option:selected").text()},
        {"name": "tenpoName", "value": $("#tenpo").find("option:selected").text()},
        {"name": "bushoName", "value": $("#busho").find("option:selected").text()},
        {"name": "kanriKubunName", "value": $("#kanriKubun").find("option:selected").text()},
        {"name": "kanriKubunName1", "value": $("#kanriKubun1").find("option:selected").text()},
        {"name": "kanriKubunName2", "value": $("#kanriKubun2").find("option:selected").text()},
        {"name": "kanriKubunName3", "value": $("#kanriKubun3").find("option:selected").text()},
        {"name": "pageLimit", "value": $("#pageLimit").find("option:selected").text()},
    ];
    //データ登録
    asInsertDownload(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 登録実行処理(ダウンロード)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asInsertDownload(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタン・メッセージを非表示
    $("#commandUpload, #commandDownload").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asInsertDownload"
        , url: URL_INSERT_DOWNLOAD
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
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            } else {
                var xMergeData = [
                    {"name": "shoriId", "value": json.shoriId}
                    ,
                    {"name": "batchId", "value": json.batchId}
                ];
                window.setTimeout(function () {
                    asUpdateDownload(aspit.getFormData(searchForm, xMergeData, null));
                }, 1000);
            }
            if (json.resultCode === CODE_SUCCESSFUL) {
                //レイヤ表示
                as_loadLayerDlUlHistory(aspit.getFormData(null, null, null), "download", true);
                // 待ち合わせ（初回は10秒）
                setTimeout(function () {
                    as_waitDownload(json);
                }, 10000);
            } else {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                asToggleSearchBlock(false);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
        , complete: function () { // 共通後処理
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
        , success: function (json) { // 正常系処理
            if ($("#layerLevel1Container").css("display") === "block") {
                if (json.status < 100) {
                    setTimeout(function () {
                        //毎秒更新チェック
                        as_waitDownload(jsonOfWaiting);
                    }, 1000);
                } else {
                    //レイヤ再表示
                    const open = ($("#criteriaTabContent_download").hasClass("display-none")) ? "upload" : "download";
                    as_loadLayerDlUlHistory(aspit.getFormData(null, null, null), open, false);
                }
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
 * 処理ステータス更新チェック処理(ダウンロード)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asUpdateDownload(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateDownload"
        , url: URL_UPDATE_CHECK_DOWNLOAD
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {string} exeStatusFlag
             * @property {string} fileName
             * @property {string} filePath
             */
            if (json.exeStatusFlag === "success") {
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
                //コマンドボタンを表示
                $("#commandUpload, #commandDownload").removeClass("display-none");
                //CSVダウンロード
                asDownloadFile(json.fileName, json.filePath);
            } else if (json.exeStatusFlag === "process") {
                setTimeout(function () {
                    asUpdateDownload(vData);
                }, 5000);
            } else if (json.exeStatusFlag === "retry") {
                //バッチ起動チェックエラー（1秒後リトライ）
                var objRetryCount = $("#retryCount");
                var numRetryCount = parseInt(objRetryCount.val(), 10) + 1;
                objRetryCount.val(numRetryCount);
                if (objRetryCount.val() >= 3) {
                    asShowMainMessage(json.resultMessage);
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    //明細Divを非表示
                    $("#resultContainer").empty().hide();
                    //コマンドボタンを表示
                    $("#commandUpload, #commandDownload").removeClass("display-none");
                } else {
                    setTimeout(function () {
                        asUpdateDownload(vData);
                    }, 1000);
                }
            } else {
                asShowMainMessage(json.resultMessage);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
                //明細Divを非表示
                $("#resultContainer").empty().hide();
                //コマンドボタンを表示
                $("#commandUpload, #commandDownload").removeClass("display-none");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
        , complete: function () { // 共通後処理
        }
    });
}

/**
 * ダウンロードファイルを取得する。
 *
 * @param vFileName 対象ファイル名
 * @param vFilePath 対象ファイル保存先
 */
function asDownloadFile(vFileName, vFilePath) {
    $(downloadFileForm.fileName).prop("value", vFileName);
    $(downloadFileForm.filePath).prop("value", vFilePath);
    downloadFileForm.submit();
}

/**
 * ダウンロード/アップロード履歴ボタン押下時処理。
 *
 */
function asOnClick_loadLayerDlUlHistory() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_loadLayerDlUlHistory(aspit.getFormData(null, null, null), "download", false);
}

/**
 * ダウンロード/アップロード履歴レイヤ表示処理。
 *
 * @param {object} vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {string} open         初期表示タブ
 * @param {bool}   isProcessing 処理中フラグ
 * @param {bool}   isUploadComp アップロード完了フラグ
 */
function as_loadLayerDlUlHistory(vData, open, isProcessing, isUploadComp = false) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerDlUlHistory"
        , url: URL_LOAD_LAYER_DL_UL_HISTORY
        , data: vData
        , success: function () {
            const resultCode = $("#resultCode_loadLayerDlUlHistory").val() - 0;
            initializeDlUlHistoryLayer(resultCode, open, isProcessing, isUploadComp);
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
 * DL/UL履歴レイヤーの初期化処理。
 *
 * @param {numeric} resultCode   結果コード
 * @param {string}  open         初期表示タブ
 * @param {bool}    isProcessing 処理中フラグ
 * @param {bool}   isUploadComp アップロード完了フラグ
 */
function initializeDlUlHistoryLayer(resultCode, open, isProcessing, isUploadComp) {
    const xLayerLevel = 1;
    switch (resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
            //グローバル変数に格納
            openTimestamp = $("#openTimestamp_loadLayerDlUlHistory").val();
            const xExistsProcessing = $("#existsProcessing_loadLayerDlUlHistory").val();

            //アップロード後、「違算人件費チェック/再計算へ」ボタン表示
            if (isUploadComp) {
                $("#uploadCompMessage_loadLayerDlUlHistory").removeClass("display-none");
                const $actionMoveToTbf320 = $("#actionMoveToTbf320");
                //・違算人件費チェック/再計算へ
                $actionMoveToTbf320.on("click", () => {
                    $actionMoveToTbf320.prop("disabled", true);
                    pageMoveToTbf320Form.submit();
                    window.setTimeout(() => {
                        $actionMoveToTbf320.prop("disabled", false);
                    }, 100);
                });
            } else {
                $("#uploadCompMessage_loadLayerDlUlHistory").addClass("display-none");
            }

            //レイヤを初期化して表示
            const $progressMessage = $("#progressMessage_loadLayerDlUlHistory");
            if (isProcessing) {
                $progressMessage.html(aspit.lfToBr("この画面を閉じても処理は継続されます。\n" +
                    "条件によっては処理に時間がかかりますので、「閉じる」を押してしばらくしてから「ダウンロード/アップロード履歴」画面から状況をご確認ください。"));
                $progressMessage.removeClass("display-none");
            } else {
                $progressMessage.empty().addClass("display-none");
            }
            aspit.openLayer(xLayerLevel);
            //初期表示タブを指定
            asOnClickTab(open);

            // 処理中データが存在するとき再表示
            if (xExistsProcessing) {
                setTimeout(function () {
                    // 出力履歴レイヤを表示し続けているとき
                    if ($("#layerLevel1Container").css("display") === "block" && openTimestamp === $("#openTimestamp_loadLayerDlUlHistory").val()) {
                        const open = ($("#criteriaTabContent_download").hasClass("display-none")) ? "upload" : "download";
                        const progress = !$("#progressMessage_loadLayerDlUlHistory").hasClass("display-none");
                        as_loadLayerDlUlHistory(aspit.getFormData(null, null, null), open, progress);
                    }
                }, 60000);
            }
            break;
        default:
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
    }
}

/**
 * タブ切替処理。
 *
 * @param {object} obj 押下されたタブのオブジェクト
 */
$(document).on("click", ".criteria-tab-item-off", function () {
    let open = "";
    switch (this.id) {
        case "criteriaTab_download":
            open = "download";
            break;
        case "criteriaTab_upload":
            open = "upload";
            break;
    }
    asOnClickTab(open);
});

function asOnClickTab(open) {
    let $criteriaTab_download = $("#criteriaTab_download");
    let $criteriaTab_upload = $("#criteriaTab_upload");
    let $criteriaTabContent_download = $("#criteriaTabContent_download");
    let $criteriaTabContent_upload = $("#criteriaTabContent_upload");
    switch (open) {
        case "download":
            //ダウンロード
            $criteriaTab_download.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_upload.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_download.removeClass("display-none");
            $criteriaTabContent_upload.addClass("display-none");
            break;
        case "upload":
            //アップロード
            $criteriaTab_upload.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_download.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_upload.removeClass("display-none");
            $criteriaTabContent_download.addClass("display-none");
            break;
    }
}

//region loadLayerUpload用の関数
/**
 * loadLayerUploadボタン押下時処理。
 *
 */
function asOnClick_loadLayerUpload() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_loadLayerUpload(aspit.getFormData(null, null, null));
}

/**
 * アップロードレイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerUpload(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerUpload"
        , url: URL_LOAD_LAYER_UPLOAD
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            // アップロードメインフォームのロード完了後にバインド
            const iFrame = document.getElementById("iframeUpload");
            $iframeUpload.attr("src", URL_UPLOAD_FORM + `?fcmode=${FC_MODE}`);
            if (iFrame) {
                //アップロード用<iframe>の内の初期化
                asInitialize_iFrameUpload(iFrame);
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
 * アップロード用<iframe>の内の初期化処理。
 *
 * @param {object} iFrame アップロード用<iframe>
 */
function asInitialize_iFrameUpload(iFrame) {
    const xLayerLevel = 1;
    const FILE_NAME_MAX = 60;
    // <iframe>ロード時の処理をバインドする
    iFrame.onload = function () {
        // フレーム内部の要素についてグローバル変数に格納
        $iFrameContents = $("#iframeUpload").contents();
        switch ($iFrameContents.find("#uploadMode").val()) {
            case "uploadForm":
                //アップロードフォーム内の要素に処理をバインドする。
                const $fileSelectButton = $iFrameContents.find("#fileSelectButton");
                const $fileCancelButton = $iFrameContents.find("#fileCancelButton");
                const $actionUploadFile = $iFrameContents.find("#actionUploadFile");
                const $uploadFile = $iFrameContents.find("#uploadFile");
                const $fileNameLabel = $iFrameContents.find("#fileNameLabel");
                const $actionResetCriteria = $iFrameContents.find("#actionResetCriteria");
                //・ファイル選択ボタン
                $fileSelectButton.on("click", function () {
                    $fileSelectButton.prop("disabled", true);
                    //ファイル選択→<input type=file>の押下扱い
                    $uploadFile.trigger("click");
                    window.setTimeout(function () {
                        $fileSelectButton.prop("disabled", false);
                    }, 100);
                });
                //・ファイル選択解除ボタン
                $fileCancelButton.on("click", function () {
                    $fileCancelButton.prop("disabled", true);
                    //ファイル選択をクリアして、ボタンを入れ替え
                    $uploadFile.val("");
                    $fileNameLabel.text("選択されていません");
                    $fileSelectButton.removeClass("display-none");
                    $fileCancelButton.addClass("display-none");
                    window.setTimeout(function () {
                        $fileCancelButton.prop("disabled", false);
                    }, 100);
                });
                //・送信ボタン
                $actionUploadFile.on("click", function () {
                    $actionUploadFile.prop("disabled", true);
                    uploadFile_uploadForm($iFrameContents);
                    window.setTimeout(function () {
                        $actionUploadFile.prop("disabled", false);
                    }, 100);
                });
                //・<input type=file>のファイル選択
                $uploadFile.on("change", function () {
                    const fileInfo = this.files[0];
                    if (fileInfo != null) {
                        //ファイル名表示は60文字を限界としそれ以上は切捨てて表示する(ファイル名が改行することで「送信」ボタンが隠れるのを防ぐため)
                        let fileName = aspit.getSubstrByStringCount(fileInfo.name, 0, FILE_NAME_MAX);
                        if (aspit.getStringCount(fileInfo.name) > FILE_NAME_MAX) {
                            fileName += "  ...";
                        }
                        $fileNameLabel.text(fileName);
                        $fileSelectButton.addClass("display-none");
                        $fileCancelButton.removeClass("display-none");
                    }
                });
                //・入力リセットボタン
                $actionResetCriteria.on("click", () => {
                    //ファイル選択をクリアして、ボタンを入れ替え
                    $uploadFile.val("");
                    $fileNameLabel.text("選択されていません");
                    $fileCancelButton.addClass("display-none");
                    $fileSelectButton.removeClass("display-none");
                    //データ種別をデフォルト値に設定
                    $iFrameContents.find("input[name=dataType]:first").prop("checked", true);
                    window.setTimeout(() => {
                        $fileCancelButton.prop("disabled", false);
                    }, 100);
                });

                break;
            case "uploadFile":
                //ファイルアップロード後画面
                if ($iFrameContents.find("#resultCode").val() - 0 === CODE_SUCCESSFUL) {
                    //アップロード成功＝＞このレイヤを閉じて、履歴レイヤを表示する。
                    aspit.closeLayer(xLayerLevel);
                    const dataType = $iFrameContents.find("#dataType").val() - 0;
                    const uploadBatchId = $iFrameContents.find("#uploadBatchId").val();
                    const uploadShoriId = $iFrameContents.find("#uploadShoriId").val();
                    const jsonOfWaiting = {
                        "batchId": uploadBatchId,
                        "shoriId": uploadShoriId,
                        "dataType": dataType
                    };
                    switch (dataType) {
                        case 2: //有休情報
                            //履歴レイヤを表示する
                            as_loadHistoryLayer(aspit.getFormData(null, null, null), "upload", true);
                            // 待ち合わせ（初回は10秒）
                            setTimeout(() => {
                                as_waitUpload(jsonOfWaiting);
                            }, 10000);
                            $iframeUpload.attr("src", URL_UPLOAD_FORM);
                            break;
                        default://従業員マスタ、データ種別非表示
                            //DL/UL履歴レイヤを表示する
                            as_loadLayerDlUlHistory(aspit.getFormData(null, null, null), "upload", true, true);
                            // 待ち合わせ（初回は10秒）
                            setTimeout(() => {
                                as_waitUpload(jsonOfWaiting);
                            }, 10000);
                            break;
                    }
                } else {
                    //結果画面にてエラーメッセージ表示
                }
                break;
        }
    };

    // <iframe>の中へアップロードフォームをロードする
    $(document).ready(function () {
        $("#iframeUpload").attr("src", URL_UPLOAD_FORM);
    });
}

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
    const fileInfo = $uploadFile[0].files[0];
    //ファイルが選択されていない場合エラーを返す
    if (!fileInfo) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "ファイル名"));
        return false;
    }

    //ファイル名チェック(上限全角100文字・ファイルが設定されていてもそのファイルがCSVファイルでなければエラー)
    const FILE_NAME_LIMIT = 200;
    if (aspit.getStringCount(fileInfo.name) > FILE_NAME_LIMIT) {
        alert("ファイル名が全角100文字以内のファイルを選択してください");
        return false;
    }
    const dotSplit = fileInfo.name.split(".");
    if (dotSplit[dotSplit.length - 1].toLowerCase() !== "csv") {
        alert("ファイル名が***.csvではありません");
        return false;
    }

    //送信ファイル名チェック
    const dataType = $iFrameContents.find("input[name=dataType]:checked").val() - 0;
    switch (dataType) {
        case 2:
            const index2 = $uploadFile.val().indexOf(UPLOAD_FILE_NAME_YUKYU);
            if (index2 === -1) {
                alert("送信ファイルは「" + UPLOAD_FILE_NAME_YUKYU + "」のみ設定可能です。");
                $uploadFile.focus();
                return false;
            }
            break;
        default:
            const index = $uploadFile.val().indexOf(UPLOAD_FILE_NAME_JUGYOIN);
            if (index === -1) {
                alert("送信ファイルは「" + UPLOAD_FILE_NAME_JUGYOIN + "」のみ設定可能です。");
                $uploadFile.focus();
                return false;
            }
            break;
    }

    //ファイルサイズチェック（０＜fileInfo.size・上限は一応なし）
    if (fileInfo.size === 0) {
        alert(fileInfo.name + "は空のファイルです。別のファイルを指定してください。");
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
        ,
        {"name": "dataType", "value": jsonOfWaiting.dataType}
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
                    //履歴レイヤを再表示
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

//region loadHistoryLayer用の関数（有休情報履歴レイヤ）

/**
 * loadTemplateHistoryLayerボタン押下時処理。
 */
function asOnClick_loadTemplateHistoryLayer() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_loadHistoryLayer(aspit.getFormData(), "template");
}

/**
 * loadHistoryLayerボタン押下時処理。
 */
function asOnClick_loadHistoryLayer() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_loadHistoryLayer(aspit.getFormData(), "upload");
}

/**
 * 有給情報履歴レイヤ表示処理。
 *
 * @param {object} vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {string} open         初期表示タブ
 * @param {bool}   isProcessing 処理中フラグ
 */
function as_loadHistoryLayer(vData, open, isProcessing) {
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
            initialize_loadHistoryLayer(resultCode, open, isProcessing);
            $(document).on("click", "#tabArea_loadHistoryLayer .criteria-tab-item-off", function () {
                asOnClick_loadHistoryLayer_tab(this);
            });

            /*--------------------
             * アップロード履歴レイヤイベント割り当て
             */
            $(document).on("click", "#detailArea_loadHistoryLayer .download-file", function () {
                downloadFile(this);
            });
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
 * @param {numeric} resultCode   結果コード
 * @param {string}  open         初期表示タブ
 * @param {bool}    isProcessing 処理中フラグ
 */
function initialize_loadHistoryLayer(resultCode, open, isProcessing) {
    const xLayerLevel = 1;
    switch (resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
            //グローバル変数に格納
            const xExistsProcessing = $("#existsProcessing_loadHistoryLayer").val();

            //レイヤを初期化して表示
            const $progressMessage = $("#progressMessage_loadHistoryLayer");
            if (isProcessing) {
                $progressMessage.html(aspit.lfToBr("この画面を閉じても処理は継続されます。\n" +
                    "条件によっては処理に時間がかかりますので、「閉じる」を押してしばらくしてから履歴画面から状況をご確認ください。"));
                $progressMessage.removeClass("display-none");
            } else {
                $progressMessage.empty().addClass("display-none");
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
 * @param {string} open "template" or "upload"
 */
function asSwitch_loadHistoryLayer_tab(open) {
    const $criteriaTab_template = $("#criteriaTab_template");
    const $criteriaTab_upload = $("#criteriaTab_upload");
    const $criteriaTabContent_template = $("#criteriaTabContent_template");
    const $criteriaTabContent_upload = $("#criteriaTabContent_upload");
    switch (open) {
        case "template":
            //ダウンロード
            $criteriaTab_template.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_upload.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_template.removeClass("display-none");
            $criteriaTabContent_upload.addClass("display-none");
            break;
        case "upload":
            //アップロード
            $criteriaTab_upload.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_template.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_upload.removeClass("display-none");
            $criteriaTabContent_template.addClass("display-none");
            break;
    }
}

//region downloadFile用の関数（指定ファイルのダウンロード）
/**
 * downloadFileの処理。
 *
 * 有給情報履歴レイヤファイルダウンロード処理。
 *
 * @param {object} vObj クリックされた対象のspanオブジェクト
 */
function downloadFile(vObj) {
    const $this = $(vObj);
    downloadFileForm.sourceType.value = $this.data("sourceType");
    downloadFileForm.shoriId.value = $this.data("shoriId");
    downloadFileForm.submit();
}

/**
 * DL/UL履歴レイヤファイルダウンロード処理
 *
 * @param vObj クリックされた対象のspanオブジェクト
 */
function asDownloadFile_downloadUploadHistoryLayer(vObj) {
    const $this = $(vObj).parent();
    downloadFileFormDlUlHistory.sourceType.value = $this.find(".sourceType").val();
    downloadFileFormDlUlHistory.shoriId.value = $this.find(".shoriId").val();
    downloadFileFormDlUlHistory.submit();
}

//endregion

//endregion

/**
 * 詳細の表示/非表示
 *
 * @param {object} $Obj 押下されたオブジェクト
 */
function showDetail_downloadUploadHistoryLayer($Obj) {
    const $targetRow = $Obj.parents("tr").next();
    if ($targetRow.hasClass("display-none")) {
        $targetRow.removeClass("display-none");
    } else {
        $targetRow.addClass("display-none");
    }
}
