/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_LAYER_KINTAI_MASTER: false */
/*global URL_LOAD_LAYER_SHAIN_MASTER: false */
/*global URL_LOAD_LAYER_ISAN_BELONGING: false */
/*global URL_LOAD_LAYER_ISAN_PERSONAL_COST: false */
/*global URL_LOAD_LAYER_ISAN_TRAFFIC_COST: false */
/*global URL_LOAD_LAYER_KINTAI_BASE_DETAIL: false */
/*global URL_LOAD_LAYER_KINTAI_TRAFFIC_COST_DETAIL: false */
/*global URL_LOAD_LAYER_KINTAI_COUNT_TANKA_DETAIL: false */
/*global URL_LOAD_LAYER_KINTAI_TIME_DETAIL: false */
/*global URL_LOAD_LAYER_KINTAI_FIXED_TIME_SETTING_DETAIL: false */
/*global URL_LOAD_LAYER_KINTAI_FIXED_TIME_SETTING_BY_MONTH_DETAIL: false */
/*global URL_LOAD_LAYER_SHAIN_BASE_DETAIL: false */
/*global URL_LOAD_LAYER_SHAIN_TRAFFIC_COST_DETAIL: false */
/*global URL_LOAD_LAYER_SHAIN_FIXED_TIME_SETTING_DETAIL: false */
/*global URL_LOAD_LAYER_RECALCULATE_LOG: false */
/*global URL_UPDATE_RECALCULATION: false */
/*global URL_GET_KINTAI_MASTER_DATA: false */
/*global URL_UPDATE_RECALCULATE_SHORI_STATUS: false */
/*global URL_UPDATE_CHECK_SHORI_STATUS: false */
/*global URL_UPDATE_CHECK_RECALCULATE: false */
/*global URL_BLANK: false */
/*global tmf590Form: false */
/*global tmf610Form: false */
/*global layerForm_loadLayerKintaiMaster: false */
/*global layerForm_loadLayerShainMaster: false */
/*global downloadFileForm: false */
/*global RECALCULATE_MODE_PERSONAL_COST: false */
/*global RECALCULATE_MODE_TRAFFIC_COST: false */
/*global RECALCULATE_MODE_ALL: false */
/*global ISAN_KUBUN_PERSONAL_COST: false */
/*global SHOW_KIGYO_ALL: false */
/*global GET_KINTAI_MASTER: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} pageLimit
 * @property {Object} fcMode
 * @property {Object} workUserType
 * @property {Object} layerClose
 * @property {Object} layerFirst
 */

/**
 * ダウンロードファイルフォームの要素定義
 *
 * @typedef {Object} downloadFileForm
 * @property {Object} shoriId
 */

/**
 * 「違算人件費チェック／再計算」画面用JavaScriptファイル
 *
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */

//DateObj
//編集フラグ
//セレクトボックス用のDeferredインタフェース
var dfd_kigyo;
var dfd_tenpo;
var dfd_busho;

//region 共通定義の上書き関数

/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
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
        var $recalculateMode = $("#recalculateMode");
        var message = "再計算対象データが選択されていません";
        switch (this.id) {
            case "commandKintaiMaster":
                //勤怠基本マスタへ（コマンドリスト）
                asOpenWindowTMF590();
                break;
            case "commandShainMaster":
                //従業員マスタへ（コマンドリスト）
                asOpenWindowTMF610();
                break;
            case "commandRecalculatePersonalCost":
                //人件費のみ再計算（コマンドリスト）
                if (!afCheckSelectMeisai()) {
                    alert(message);
                    break;
                }
                //再計算実行
                $recalculateMode.val(RECALCULATE_MODE_PERSONAL_COST);
                asOnClick_updateRecalculation();
                break;
            case "commandRecalculateTrafficCost":
                //交通費のみ再計算（コマンドリスト）
                if (!afCheckSelectMeisai()) {
                    alert(message);
                    break;
                }
                //再計算実行
                $recalculateMode.val(RECALCULATE_MODE_TRAFFIC_COST);
                asOnClick_updateRecalculation();
                break;
            case "commandRecalculateAll":
                //全て再計算（コマンドリスト）
                if (!afCheckSelectMeisai()) {
                    alert(message);
                    break;
                }
                //再計算実行
                $recalculateMode.val(RECALCULATE_MODE_ALL);
                asOnClick_updateRecalculation();
                break;
            case "commandRecalculateLog":
                //再計算実行履歴（コマンドリスト）
                var sendArray = $(searchForm.fcMode).toArray();
                asOnClick_loadLayerRecalculateLog(sendArray);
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
            case "loadMeisai_first":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "first");
                break;
            case "loadMeisai_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "prev");
                break;
            case "loadMeisai_next":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "next");
                break;
            case "loadMeisai_last":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "last");
                break;
            case "loadMeisai_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.selectFlag").prop("checked", true);
                break;
            case "loadMeisai_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.selectFlag").prop("checked", false);
                break;
            case "checkKintaiBaseLogAll":
                //全ての変更履歴を確認（勤怠基本_基本設定）
                asOnClick_loadLayerKintaiBaseDetail();
                break;
            case "checkKintaiTrafficCostLogAll":
                //全ての変更履歴を確認（勤怠基本_交通費上限）
                asOnClick_loadLayerKintaiTrafficCostDetail();
                break;
            case "checkKintaiCountTankaLogAll":
            case "checkKintaiFcTenpoLogAll":
                //全ての変更履歴を確認（勤怠基本_カウント単価設定）
                //全ての変更履歴を確認（勤怠基本_FC店舗設定）
                asOnClick_loadLayerKintaiCountTankaDetail();
                break;
            case "checkKintaiTimeLogAll":
                //全ての変更履歴を確認（勤怠基本_時間帯設定）
                asOnClick_loadLayerKintaiTimeDetail();
                break;
            case "checkKintaiFixedTimeSettingLogAll":
                //全ての変更履歴を確認（勤怠基本_所定時間所定日数設定）
                asOnClick_loadLayerKintaiFixedTimeSettingDetail();
                break;
            case "checkKintaiFixedTimeSettingDataByMonthLogAll":
                //全ての変更履歴を確認（勤怠基本_月所定時間所定日数設定）
                asOnClick_loadLayerKintaiFixedTimeSettingByMonthDetail();
                break;
            case "checkShainBaseLogAll":
                //全ての変更履歴を確認（社員_基本情報）
                asOnClick_loadLayerShainBaseDetail();
                break;
            case "checkShainTrafficCostLogAll":
                //全ての変更履歴を確認（社員_応援交通費）
                asOnClick_loadLayerShainTrafficCostDetail();
                break;
            case "checkShainFixedTimeSettingLogAll":
                //全ての変更履歴を確認（社員_月所定時間所定日数設定）
                asOnClick_loadLayerShainFixedTimeSettingDetail();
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
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    var $kigyo = $("#kigyo");
    var $tenpo = $("#tenpo");
    var kigyoType;
    var tenpoType;
    var preData = [];
    if ($(searchForm.fcMode).val() === "0") {
        //本部
        kigyoType = "fcOwnerKigyo";
        tenpoType = "fcOwnerTenpo";
        if (SHOW_KIGYO_ALL) {
            preData = [{
                value: "",
                text: "全て"
            }, {
                value: "0",
                text: "直営店のみ"
            }];
        } else {
            preData = [{
                value: "0",
                text: "直営店のみ"
            }];
        }
    } else {
        //ジー
        kigyoType = "kigyo";
        tenpoType = "tenpo";
    }
    //企業セレクト用
    if ($kigyo.length) {
        var kigyoCriteriaFactory = function () {
            return {};
        };
        dfd_kigyo = aspit.createSelectboxDeferred(kigyoType, "#kigyo", "code", "name", kigyoCriteriaFactory, $("#hidKigyo").val(), false, preData);
    } else {
        dfd_kigyo = aspit.createDummyDeferred();
    }
    //店舗セレクト用
    var tenpoCriteriaFactory = function () {
        var kigyoCode = "";
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        return {
            "kigyoCode": kigyoCode
        };
    };
    dfd_tenpo = aspit.createSelectboxDeferred(tenpoType, "#tenpo", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての店舗"
    }]);
    //部署セレクト用
    var bushoCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            if ($(searchForm.fcMode).val() === "0") {
                //本部
                kigyoCode = $("#workComCode").val();
            } else {
                //ジー
                kigyoCode = $kigyo.val();
            }
        }
        var tenpoPKey = $tenpo.val();
        if (tenpoPKey) {
            tenpoPKey = tenpoPKey.join(",");
        } else {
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

    /*--------------------
     * セレクトボックス連動設定
     */
    if ($kigyo.length) {
        //企業セレクトの変更イベント
        $(document).on("change", "#kigyo", function () {
            if (GET_KINTAI_MASTER) {
                //勤怠基本連動する
                var sendArray = $("#kigyo, #fcMode").toArray();
                asGetKintaiMasterData(aspit.getFormData(null, sendArray, null));
            }
            return jQuery.when(dfd_tenpo().then(function () {
                $tenpo.change();
            }));
        });
    }
    //店舗セレクトの変更イベント
    $(document).on("change", "#tenpo", function () {
        dfd_busho();
    });

    /*--------------------
     * 検索レイヤ表示用
     */
    //店舗検索レイヤ
    aspit.addSearchLayer(tenpoType, "#idTenpoSearch", 1, "#tenpo", "pkey", "name", tenpoCriteriaFactory);
    //従業員検索レイヤ
    aspit.addTextSearchLayer("employee", "#idShainSearch", 1, "#employeeCode", "#employeeName", function () {
        var kigyoCode = "";
        if ($kigyo.length) {
            if ($kigyo.val() !== "") {
                kigyoCode = $kigyo.val() - 0;
            }
        }
        return {
            "kigyoCode": kigyoCode,
            "tenpoType": tenpoType,
            "tenpoPkey": $tenpo.val() - 0
        };
    });

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", function () {
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit", function () {
        this.prevValue = this.value;
    });
    //明細部フォーム：再表示ボタン
    $(document).on("click", "#redisplay", function () {
        if (!confirm("現在の選択内容が破棄されますがよろしいですか？")) {
            return false;
        }
        asStartPagination_loadMeisai(this, "first");
    });
    //明細部フォーム：勤怠基本マスタ変更状況リンク
    $(document).on("click", ".open-kintai-master-log", function () {
        var sendArray = $(this).find(".kintai-master-log-info").toArray();
        asOnClick_loadLayerKintaiMaster(sendArray);
    });
    //明細部フォーム：従業員マスタ変更状況リンク
    $(document).on("click", ".open-shain-master-log", function () {
        var sendArray = $(this).find(".shain-master-log-info").toArray();
        asOnClick_loadLayerShainMaster(sendArray);
    });
    //明細部フォーム：所属変更違算状況リンク
    $(document).on("click", ".open-isan-belonging-log", function () {
        var sendArray = $(this).find(".isan-belonging-log-info").toArray();
        asOnClick_loadLayerIsanBelonging(sendArray);
    });
    //明細部フォーム：人件費違算状況リンク
    $(document).on("click", ".open-isan-personal-cost-log", function () {
        var sendArray = $(this).find(".isan-personal-cost-log-info").toArray();
        asOnClick_loadLayerIsanPersonalCost(sendArray);
    });
    //明細部フォーム：交通費違算状況リンク
    $(document).on("click", ".open-isan-traffic-cost-log", function () {
        var sendArray = $(this).find(".isan-traffic-cost-log-info").toArray();
        asOnClick_loadLayerIsanTrafficCost(sendArray);
    });

    /*--------------------
     * 再計算実行履歴レイヤイベント割り当て
     */
    //再計算実行履歴レイヤフォーム：csv出力ボタン
    $(document).on("click", ".csv-download-button", function () {
        downloadFileForm.shoriId.value = $(this).find(".shoriId").val();
        downloadFileForm.submit();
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
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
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
    $("#displayorder-" + aspit.loadCookie("displayOrder", 1)).prop("checked", true);

    //表示制御
    asToggleSearchBlock(true);

    //セレクトボックス全部クリア
    $("#kigyo, #tenpo, #busho").empty();
    //セレクトボックス初期化処理
    if ($(searchForm.workUserType).val() !== "4") {
        //企業初期化
        //->店舗＆管理区分初期化
        //->部署初期化
        //->処理待ち画像非表示化
        dfd_kigyo()
            .then(function () {
                return jQuery.when(dfd_tenpo().then(function () {
                    return jQuery.when(dfd_busho());
                }));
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
            .fail(function () {
                asShowCriticalErrorMessage(CODE_DB_ERROR);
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
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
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
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    return true;
}

//endregion

//----- 以下、画面固有関数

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
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @param vId      id名
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asShowMainMessage(vMessage, vId) {
    var id = vId || "";
    $("#messageText" + id).html(aspit.lfToBr(vMessage));
    $("#messageContainer" + id).removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @param vId id名
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asHideMainMessage(vId) {
    var id = vId || "";
    $("#messageText" + id).empty();
    $("#messageContainer" + id).addClass("display-none");
}

/**
 * 検索実行ボタン押下時処理。
 *
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asOnClick_loadMeisai() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    $("#employeeName").text("");

    //入力検索条件を検証する
    if (!afValidate_loadMeisai()) {
        return;
    }

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("displayOrder", $("input[name=displayOrder]:checked").val());

    var tenpoList = [];
    jQuery("#tenpo").children(":selected").each(function () {
        tenpoList.push($(this).text());
    });
    var bushoList = [];
    jQuery("#busho").children(":selected").each(function () {
        bushoList.push($(this).text());
    });
    $("#hidKigyoName").val(jQuery("#kigyo").children(":selected").text());
    $("#hidTenpoName").val(tenpoList.join(","));
    $("#hidBushoName").val(bushoList.join(","));

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function afValidate_loadMeisai() {
    //従業員区分チェック
    var $employeeCode = $("#employeeCode");
    if ($employeeCode.val() === "") {
        if ($("input[name=shainKubun]:checked").val() === "3") {
            //従業員区分：全員
            var $shimeDay = $("#shimeDay");
            var $shimeDayPA = $("#shimeDayPA");
            if ($shimeDay.val() !== "99" || $shimeDayPA.val() !== "99") {
                if ($("#getsudoFlag").val() !== $("#getsudoFlagPA").val() || $shimeDay.val() !== $shimeDayPA.val()) {
                    alert("社員とPAの締設定が異なります\n社員かPAかいずれかを選択してください。");
                    return false;
                }
            }
        }
    }
    //企業セレクトチェック（ジー機能のみ）
    if ($(searchForm.fcMode).val() === "1") {
        var $kigyo = $("#kigyo");
        if ($kigyo.val() === "0") {
            alert("企業を選択してください。");
            aspit.setFocus($kigyo);
            return false;
        }
    }
    //店舗セレクトチェック
    var $tenpo = $("#tenpo");
    if ($tenpo.length && !$tenpo.val()) {
        alert("店舗を選択してください。");
        $tenpo.focus();
        return false;
    }
    //部署セレクトチェック
    var $busho = $("#busho");
    if ($busho.length && !$busho.val()) {
        alert("部署を選択してください。");
        $busho.focus();
        return false;
    }
    //従業員チェック
    if ($employeeCode.val() === "") {
        $("#employeeName").text("");
    }
    //従業員CD：数値チェック(8,0)
    if (!aspit.validateNumericCode1($employeeCode, "従業員", 8)) {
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
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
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
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function afValidateMeisai_loadMeisai() {
    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_loadMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandKintaiMaster").addClass("display-none");
    $("#commandShainMaster").addClass("display-none");
    $("#commandRecalculatePersonalCost").addClass("display-none");
    $("#commandRecalculateTrafficCost").addClass("display-none");
    $("#commandRecalculateAll").addClass("display-none");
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
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_loadMeisai_success(responseText, textStatus, jqXHR) {
    var $errorMessage = $("#errorMessage");
    switch ($("#resultCode_loadMeisai").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            //コマンドボタンを表示
            $("#commandKintaiMaster").removeClass("display-none");
            $("#commandShainMaster").removeClass("display-none");
            $("#commandRecalculatePersonalCost").removeClass("display-none");
            $("#commandRecalculateTrafficCost").removeClass("display-none");
            $("#commandRecalculateAll").removeClass("display-none");
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            if ($errorMessage.val() === "") {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            } else {
                alert($errorMessage.val());
            }
            break;
    }
    if ($errorMessage.val() === "") {
        //検索条件入力部非表示化
        asToggleSearchBlock(false);
    }
}

/**
 * as_loadMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_loadMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
}

/**
 * as_loadMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_loadMeisai_complete(responseText, textStatus, jqXHR) {
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 勤怠基本マスタ変更状況リンク押下時処理。
 *
 * @param vData 勤怠基本マスタ変更履歴レイヤに必要なデータ
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asOnClick_loadLayerKintaiMaster(vData) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //勤怠基本マスタ変更履歴レイヤ表示
    as_loadLayerKintaiMaster(aspit.getFormData(null, vData, null));
}

/**
 * 勤怠基本マスタ変更履歴レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_loadLayerKintaiMaster(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerKintaiMaster"
        , url: URL_LOAD_LAYER_KINTAI_MASTER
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
 * 全ての変更履歴を確認（勤怠基本_基本設定）ボタン押下時処理。
 *
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asOnClick_loadLayerKintaiBaseDetail() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //勤怠基本マスタ（基本情報）変更履歴詳細レイヤ表示
    as_loadLayerKintaiBaseDetail(aspit.getFormData(layerForm_loadLayerKintaiMaster, null, null));
}

/**
 * 勤怠基本マスタ（基本情報）変更履歴詳細レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_loadLayerKintaiBaseDetail(vData) {
    var xLayerLevel = 2;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage("_loadLayerKintaiBaseDetail");
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container"
        , name: "as_loadLayerKintaiBaseDetail"
        , url: URL_LOAD_LAYER_KINTAI_BASE_DETAIL
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            switch ($("#resultCode_loadLayerKintaiBaseDetail").val() - 0) {
                case CODE_SUCCESSFUL:
                    break;
                case CODE_NO_RECORD:
                    asShowMainMessage(getAspitMessage(CODE_NO_RECORD), "_loadLayerKintaiBaseDetail");
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT), "_loadLayerKintaiBaseDetail");
                    break;
                default: //CODE_DB_ERROR
                    var $resultMessageLoadLayerKintaiBaseDetail = $("#resultMessage_loadLayerKintaiBaseDetail");
                    if ($resultMessageLoadLayerKintaiBaseDetail.val() === "") {
                        asShowMainMessage(getAspitMessage(CODE_DB_ERROR), "_loadLayerKintaiBaseDetail");
                    } else {
                        asShowMainMessage($resultMessageLoadLayerKintaiBaseDetail.val(), "_loadLayerKintaiBaseDetail");
                    }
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
 * 全ての変更履歴を確認（勤怠基本_交通費上限）ボタン押下時処理。
 *
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asOnClick_loadLayerKintaiTrafficCostDetail() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //勤怠基本マスタ（交通費上限）変更履歴詳細レイヤ表示
    as_loadLayerKintaiTrafficCostDetail(aspit.getFormData(layerForm_loadLayerKintaiMaster, null, null));
}

/**
 * 勤怠基本マスタ（交通費上限）変更履歴詳細レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_loadLayerKintaiTrafficCostDetail(vData) {
    var xLayerLevel = 2;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage("_loadLayerKintaiTrafficCostDetail");
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container"
        , name: "as_loadLayerKintaiTrafficCostDetail"
        , url: URL_LOAD_LAYER_KINTAI_TRAFFIC_COST_DETAIL
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            switch ($("#resultCode_loadLayerKintaiTrafficCostDetail").val() - 0) {
                case CODE_SUCCESSFUL:
                    break;
                case CODE_NO_RECORD:
                    asShowMainMessage(getAspitMessage(CODE_NO_RECORD), "_loadLayerKintaiTrafficCostDetail");
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT), "_loadLayerKintaiTrafficCostDetail");
                    break;
                default: //CODE_DB_ERROR
                    var $resultMessageLoadLayerKintaiTrafficCostDetail = $("#resultMessage_loadLayerKintaiTrafficCostDetail");
                    if ($resultMessageLoadLayerKintaiTrafficCostDetail.val() === "") {
                        asShowMainMessage(getAspitMessage(CODE_DB_ERROR), "_loadLayerKintaiTrafficCostDetail");
                    } else {
                        asShowMainMessage($resultMessageLoadLayerKintaiTrafficCostDetail.val(), "_loadLayerKintaiTrafficCostDetail");
                    }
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
 * 全ての変更履歴を確認（勤怠基本_カウント単価設定）ボタン押下時処理。
 *
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asOnClick_loadLayerKintaiCountTankaDetail() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //勤怠基本マスタ（カウント単価設定）変更履歴詳細レイヤ表示
    as_loadLayerKintaiCountTankaDetail(aspit.getFormData(layerForm_loadLayerKintaiMaster, null, null));
}

/**
 * 勤怠基本マスタ（カウント単価設定）変更履歴詳細レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_loadLayerKintaiCountTankaDetail(vData) {
    var xLayerLevel = 2;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage("_loadLayerKintaiCountTankaDetail");
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container"
        , name: "as_loadLayerKintaiCountTankaDetail"
        , url: URL_LOAD_LAYER_KINTAI_COUNT_TANKA_DETAIL
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            switch ($("#resultCode_loadLayerKintaiCountTankaDetail").val() - 0) {
                case CODE_SUCCESSFUL:
                    break;
                case CODE_NO_RECORD:
                    asShowMainMessage(getAspitMessage(CODE_NO_RECORD), "_loadLayerKintaiCountTankaDetail");
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT), "_loadLayerKintaiCountTankaDetail");
                    break;
                default: //CODE_DB_ERROR
                    var $resultMessageLoadLayerKintaiCountTankaDetail = $("#resultMessage_loadLayerKintaiCountTankaDetail");
                    if ($resultMessageLoadLayerKintaiCountTankaDetail.val() === "") {
                        asShowMainMessage(getAspitMessage(CODE_DB_ERROR), "_loadLayerKintaiCountTankaDetail");
                    } else {
                        asShowMainMessage($resultMessageLoadLayerKintaiCountTankaDetail.val(), "_loadLayerKintaiCountTankaDetail");
                    }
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
 * 全ての変更履歴を確認（勤怠基本_時間帯設定）ボタン押下時処理。
 *
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asOnClick_loadLayerKintaiTimeDetail() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //勤怠基本マスタ（時間帯設定）変更履歴詳細レイヤ表示
    as_loadLayerKintaiTimeDetail(aspit.getFormData(layerForm_loadLayerKintaiMaster, null, null));
}

/**
 * 勤怠基本マスタ（時間帯設定）変更履歴詳細レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_loadLayerKintaiTimeDetail(vData) {
    var xLayerLevel = 2;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage("_loadLayerKintaiTimeDetail");
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container"
        , name: "as_loadLayerKintaiTimeDetail"
        , url: URL_LOAD_LAYER_KINTAI_TIME_DETAIL
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            switch ($("#resultCode_loadLayerKintaiTimeDetail").val() - 0) {
                case CODE_SUCCESSFUL:
                    break;
                case CODE_NO_RECORD:
                    asShowMainMessage(getAspitMessage(CODE_NO_RECORD), "_loadLayerKintaiTimeDetail");
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT), "_loadLayerKintaiTimeDetail");
                    break;
                default: //CODE_DB_ERROR
                    var $resultMessageLoadLayerKintaiTimeDetail = $("#resultMessage_loadLayerKintaiTimeDetail");
                    if ($resultMessageLoadLayerKintaiTimeDetail.val() === "") {
                        asShowMainMessage(getAspitMessage(CODE_DB_ERROR), "_loadLayerKintaiTimeDetail");
                    } else {
                        asShowMainMessage($resultMessageLoadLayerKintaiTimeDetail.val(), "_loadLayerKintaiTimeDetail");
                    }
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
 * 全ての変更履歴を確認（勤怠基本_所定時間所定日数設定）ボタン押下時処理。
 *
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asOnClick_loadLayerKintaiFixedTimeSettingDetail() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //勤怠基本マスタ（所定時間所定日数設定）変更履歴詳細レイヤ表示
    as_loadLayerKintaiFixedTimeSettingDetail(aspit.getFormData(layerForm_loadLayerKintaiMaster, null, null));
}

/**
 * 勤怠基本マスタ（所定時間所定日数設定）変更履歴詳細レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_loadLayerKintaiFixedTimeSettingDetail(vData) {
    var xLayerLevel = 2;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage("_loadLayerKintaiFixedTimeSettingDetail");
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container"
        , name: "as_loadLayerKintaiFixedTimeSettingDetail"
        , url: URL_LOAD_LAYER_KINTAI_FIXED_TIME_SETTING_DETAIL
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            switch ($("#resultCode_loadLayerKintaiFixedTimeSettingDetail").val() - 0) {
                case CODE_SUCCESSFUL:
                    break;
                case CODE_NO_RECORD:
                    asShowMainMessage(getAspitMessage(CODE_NO_RECORD), "_loadLayerKintaiFixedTimeSettingDetail");
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT), "_loadLayerKintaiFixedTimeSettingDetail");
                    break;
                default: //CODE_DB_ERROR
                    var $resultMessageLoadLayerKintaiTimeDetail = $("#resultMessage_loadLayerKintaiFixedTimeSettingDetail");
                    if ($resultMessageLoadLayerKintaiTimeDetail.val() === "") {
                        asShowMainMessage(getAspitMessage(CODE_DB_ERROR), "_loadLayerKintaiFixedTimeSettingDetail");
                    } else {
                        asShowMainMessage($resultMessageLoadLayerKintaiTimeDetail.val(), "_loadLayerKintaiFixedTimeSettingDetail");
                    }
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
 * 全ての変更履歴を確認（勤怠基本_月所定時間所定日数設定）ボタン押下時処理。
 *
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asOnClick_loadLayerKintaiFixedTimeSettingByMonthDetail() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //勤怠基本マスタ（月所定時間所定日数設定）変更履歴詳細レイヤ表示
    as_loadLayerKintaiFixedTimeSettingByMonthDetail(aspit.getFormData(layerForm_loadLayerKintaiMaster, null, null));
}

/**
 * 勤怠基本マスタ（月所定時間所定日数設定）変更履歴詳細レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_loadLayerKintaiFixedTimeSettingByMonthDetail(vData) {
    var xLayerLevel = 2;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage("_loadLayerKintaiFixedTimeSettingByMonthDetail");
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container"
        , name: "as_loadLayerKintaiFixedTimeSettingByMonthDetail"
        , url: URL_LOAD_LAYER_KINTAI_FIXED_TIME_SETTING_BY_MONTH_DETAIL
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            switch ($("#resultCode_loadLayerKintaiFixedTimeSettingByMonthDetail").val() - 0) {
                case CODE_SUCCESSFUL:
                    break;
                case CODE_NO_RECORD:
                    asShowMainMessage(getAspitMessage(CODE_NO_RECORD), "_loadLayerKintaiFixedTimeSettingByMonthDetail");
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT), "_loadLayerKintaiFixedTimeSettingByMonthDetail");
                    break;
                default: //CODE_DB_ERROR
                    var $resultMessageLoadLayerKintaiTimeDetail = $("#resultMessage_loadLayerKintaiFixedTimeSettingByMonthDetail");
                    if ($resultMessageLoadLayerKintaiTimeDetail.val() === "") {
                        asShowMainMessage(getAspitMessage(CODE_DB_ERROR), "_loadLayerKintaiFixedTimeSettingByMonthDetail");
                    } else {
                        asShowMainMessage($resultMessageLoadLayerKintaiTimeDetail.val(), "_loadLayerKintaiFixedTimeSettingByMonthDetail");
                    }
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
 * 従業員マスタ変更状況リンク押下時処理。
 *
 * @param vData 従業員マスタ変更履歴レイヤに必要なデータ
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asOnClick_loadLayerShainMaster(vData) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //従業員マスタ変更履歴レイヤ表示
    as_loadLayerShainMaster(aspit.getFormData(null, vData, null));
}

/**
 * 従業員マスタ変更履歴レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_loadLayerShainMaster(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerShainMaster"
        , url: URL_LOAD_LAYER_SHAIN_MASTER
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
 * 全ての変更履歴を確認（社員_基本情報）ボタン押下時処理。
 *
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asOnClick_loadLayerShainBaseDetail() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //従業員マスタ（基本設定）変更履歴詳細レイヤ表示
    as_loadLayerShainBaseDetail(aspit.getFormData(layerForm_loadLayerShainMaster, null, null));
}

/**
 * 従業員マスタ（基本設定）変更履歴詳細レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_loadLayerShainBaseDetail(vData) {
    var xLayerLevel = 2;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage("_loadLayerShainBaseDetail");
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container"
        , name: "as_loadLayerShainBaseDetail"
        , url: URL_LOAD_LAYER_SHAIN_BASE_DETAIL
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            switch ($("#resultCode_loadLayerShainBaseDetail").val() - 0) {
                case CODE_SUCCESSFUL:
                    break;
                case CODE_NO_RECORD:
                    asShowMainMessage(getAspitMessage(CODE_NO_RECORD), "_loadLayerShainBaseDetail");
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT), "_loadLayerShainBaseDetail");
                    break;
                default: //CODE_DB_ERROR
                    var $resultMessageLoadLayerShainBaseDetail = $("#resultMessage_loadLayerShainBaseDetail");
                    if ($resultMessageLoadLayerShainBaseDetail.val() === "") {
                        asShowMainMessage(getAspitMessage(CODE_DB_ERROR), "_loadLayerShainBaseDetail");
                    } else {
                        asShowMainMessage($resultMessageLoadLayerShainBaseDetail.val(), "_loadLayerShainBaseDetail");
                    }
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
 * 全ての変更履歴を確認（社員_応援交通費）ボタン押下時処理。
 *
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asOnClick_loadLayerShainTrafficCostDetail() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //従業員マスタ（応援交通費）変更履歴詳細レイヤ表示
    as_loadLayerShainTrafficCostDetail(aspit.getFormData(layerForm_loadLayerShainMaster, null, null));
}

/**
 * 従業員マスタ（応援交通費）変更履歴詳細レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_loadLayerShainTrafficCostDetail(vData) {
    var xLayerLevel = 2;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage("_loadLayerShainTrafficCostDetail");
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container"
        , name: "as_loadLayerShainTrafficCostDetail"
        , url: URL_LOAD_LAYER_SHAIN_TRAFFIC_COST_DETAIL
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            switch ($("#resultCode_loadLayerShainTrafficCostDetail").val() - 0) {
                case CODE_SUCCESSFUL:
                    break;
                case CODE_NO_RECORD:
                    asShowMainMessage(getAspitMessage(CODE_NO_RECORD), "_loadLayerShainTrafficCostDetail");
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT), "_loadLayerShainTrafficCostDetail");
                    break;
                default: //CODE_DB_ERROR
                    var $resultMessageLoadLayerShainTrafficCostDetail = $("#resultMessage_loadLayerShainTrafficCostDetail");
                    if ($resultMessageLoadLayerShainTrafficCostDetail.val() === "") {
                        asShowMainMessage(getAspitMessage(CODE_DB_ERROR), "_loadLayerShainTrafficCostDetail");
                    } else {
                        asShowMainMessage($resultMessageLoadLayerShainTrafficCostDetail.val(), "_loadLayerShainTrafficCostDetail");
                    }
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
 * 全ての変更履歴を確認（社員_月所定時間所定日数設定）ボタン押下時処理。
 *
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asOnClick_loadLayerShainFixedTimeSettingDetail() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //従業員マスタ（所定時間所定日数設定）変更履歴詳細レイヤ表示
    as_loadLayerShainFixedTimeSettingDetail(aspit.getFormData(layerForm_loadLayerShainMaster, null, null));
}

/**
 * 従業員マスタ（所定時間所定日数設定）変更履歴詳細レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_loadLayerShainFixedTimeSettingDetail(vData) {
    var xLayerLevel = 2;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage("_loadLayerShainFixedTimeSettingDetail");
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container"
        , name: "as_loadLayerShainFixedTimeSettingDetail"
        , url: URL_LOAD_LAYER_SHAIN_FIXED_TIME_SETTING_DETAIL
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            switch ($("#resultCode_loadLayerShainFixedTimeSettingDetail").val() - 0) {
                case CODE_SUCCESSFUL:
                    break;
                case CODE_NO_RECORD:
                    asShowMainMessage(getAspitMessage(CODE_NO_RECORD), "_loadLayerShainFixedTimeSettingDetail");
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT), "_loadLayerShainFixedTimeSettingDetail");
                    break;
                default: //CODE_DB_ERROR
                    var $resultMessageLoadLayerShainFixedTimeSettingDetail = $("#resultMessage_loadLayerShainFixedTimeSettingDetail");
                    if ($resultMessageLoadLayerShainFixedTimeSettingDetail.val() === "") {
                        asShowMainMessage(getAspitMessage(CODE_DB_ERROR), "_loadLayerShainFixedTimeSettingDetail");
                    } else {
                        asShowMainMessage($resultMessageLoadLayerShainFixedTimeSettingDetail.val(), "_loadLayerShainFixedTimeSettingDetail");
                    }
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
 * 所属変更違算状況リンク押下時処理。
 *
 * @param vData 所属変更詳細レイヤに必要なデータ
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asOnClick_loadLayerIsanBelonging(vData) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //所属変更詳細レイヤ表示
    as_loadLayerIsanBelonging(aspit.getFormData(null, vData, null));
}

/**
 * 所属変更詳細レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_loadLayerIsanBelonging(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerIsanBelonging"
        , url: URL_LOAD_LAYER_ISAN_BELONGING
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
 * 人件費違算状況リンク押下時処理。
 *
 * @param vData 人件費違算詳細レイヤに必要なデータ
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asOnClick_loadLayerIsanPersonalCost(vData) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤを閉じない(再表示させる)ための制御
    $(searchForm.layerClose).prop("value", "0");
    //初回の再表示は通常よりも早く行うための制御
    $(searchForm.layerFirst).prop("value", "1");
    //レイヤ表示
    $("#retryCount").val(0);

    //人件費違算詳細レイヤ表示
    as_loadLayerIsanPersonalCost(aspit.getFormData(null, vData, null));
}

/**
 * 人件費違算詳細レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_loadLayerIsanPersonalCost(vData) {
    if ($(searchForm.layerClose).val() === "1") {
        return;
    }
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerIsanPersonalCost"
        , url: URL_LOAD_LAYER_ISAN_PERSONAL_COST
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            asUpdateRecalculateShoriStatus(vData);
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
 * 人件費違算詳細レイヤ表示処理(最終)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_loadLayerIsanPersonalCost_last(vData) {
    if ($(searchForm.layerClose).val() === "1") {
        return;
    }
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerIsanPersonalCost_last"
        , url: URL_LOAD_LAYER_ISAN_PERSONAL_COST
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
 * 再計算処理ｽﾃｰﾀｽの更新処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asUpdateRecalculateShoriStatus(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateRecalculateShoriStatus"
        , url: URL_UPDATE_RECALCULATE_SHORI_STATUS
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultMessage !== "") {
                asShowMainMessage(json.resultMessage);
            } else if (json.resultCode === 0) {
                var xMergeData = [];
                var temp = {};
                temp.name = "batchId";
                temp.value = json.batchId;
                xMergeData.push(temp);
                $.each(json["requestData"], function (i, val) {
                    temp = {};
                    temp.name = i;
                    temp.value = val;
                    xMergeData.push(temp);
                });
                asUpdateCheckShoriStatus(aspit.getFormData(null, xMergeData, null));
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
 * 処理ステータス更新チェック処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asUpdateCheckShoriStatus(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateCheckShoriStatus"
        , url: URL_UPDATE_CHECK_SHORI_STATUS
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {string} isanKubun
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
                            asUpdateCheckShoriStatus(vData);
                        }, 1000);
                    }
                }
                //レイヤを閉じる(再表示させない)ための制御
                $(searchForm.layerClose).val("1");
                aspit.closeLayer(1);
                //検索条件入力部非表示化
                aspit.toggleSearchBlock(false);
                asShowMainMessage(json.resultMessage);
            } else if (json.resultCode === 0) {
                var waitTime;
                if ($(searchForm.layerFirst).val() === "1") {
                    waitTime = 500;
                } else {
                    waitTime = 5000;
                }
                if ($(searchForm.layerClose).val() === "0") {
                    var xData = [];
                    if (json.isRedisplay) {
                        //再計算結果非表示
                        xData.name = "recalculateEndFlag";
                        xData.value = "0";
                        vData.push(xData);
                        setTimeout(function () {
                            if (json.isanKubun === ISAN_KUBUN_PERSONAL_COST) {
                                //違算区分：人件費
                                as_loadLayerIsanPersonalCost(vData);
                            } else {
                                //違算区分：交通費
                                as_loadLayerIsanTrafficCost(vData);
                            }
                        }, waitTime);
                    } else {
                        //再計算結果表示
                        xData.name = "recalculateEndFlag";
                        xData.value = "1";
                        vData.push(xData);
                        setTimeout(function () {
                            if (json.isanKubun === ISAN_KUBUN_PERSONAL_COST) {
                                //違算区分：人件費
                                as_loadLayerIsanPersonalCost_last(vData);
                            } else {
                                //違算区分：交通費
                                as_loadLayerIsanTrafficCost_last(vData);
                            }
                        }, waitTime);
                    }
                }
                $(searchForm.layerFirst).prop("value", "0");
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
 * 交通費違算状況リンク押下時処理。
 *
 * @param vData 交通費違算詳細レイヤに必要なデータ
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asOnClick_loadLayerIsanTrafficCost(vData) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤを閉じない(再表示させる)ための制御
    $(searchForm.layerClose).prop("value", "0");
    //初回の再表示は通常よりも早く行うための制御
    $(searchForm.layerFirst).prop("value", "1");
    //レイヤ表示
    $("#retryCount").val(0);

    //交通費違算詳細レイヤ表示
    as_loadLayerIsanTrafficCost(aspit.getFormData(null, vData, null));
}

/**
 * 交通費違算詳細レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_loadLayerIsanTrafficCost(vData) {
    if ($(searchForm.layerClose).val() === "1") {
        return;
    }
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerIsanTrafficCost"
        , url: URL_LOAD_LAYER_ISAN_TRAFFIC_COST
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            asUpdateRecalculateShoriStatus(vData);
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
 * 交通費違算詳細レイヤ表示処理(最終)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_loadLayerIsanTrafficCost_last(vData) {
    if ($(searchForm.layerClose).val() === "1") {
        return;
    }
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerIsanTrafficCost"
        , url: URL_LOAD_LAYER_ISAN_TRAFFIC_COST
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
 * 再計算ボタン押下時処理。
 *
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asOnClick_updateRecalculation() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm("再計算を実行しますか？")) {
        return false;
    }
    //コマンドボタンを非表示
    $("#commandKintaiMaster").addClass("display-none");
    $("#commandShainMaster").addClass("display-none");
    $("#commandRecalculatePersonalCost").addClass("display-none");
    $("#commandRecalculateTrafficCost").addClass("display-none");
    $("#commandRecalculateAll").addClass("display-none");

    //再計算実行
    as_updateRecalculation(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 再計算実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_updateRecalculation(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateRecalculation"
        , url: URL_UPDATE_RECALCULATION
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultMessage !== "") {
                asShowMainMessage(json.resultMessage);
                aspit.closeLoadingWait();
            } else {
                var xMergeData = [
                    {"name": "shoriId", "value": json.shoriId}
                    ,
                    {"name": "batchId", "value": json.batchId}
                ];
                window.setTimeout(function () {
                    //2000ミリ秒後にチェック処理実行
                    var xData = aspit.getFormData(null, xMergeData, null);
                    asUpdateCheckRecalculate(xData);
                }, 2000);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            aspit.closeLoadingWait();
        }
        , complete: function () { // 共通後処理
            //編集フラグのクリア
            isModified_insertForm = false;
        }
    });
}

/**
 * 処理ステータス更新チェック処理(再計算)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asUpdateCheckRecalculate(vData) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateCheckRecalculate"
        , url: URL_UPDATE_CHECK_RECALCULATE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {string} exeStatusFlag
             * @property {string} fileName
             */
            if (json.exeStatusFlag === "retry") {
                //バッチ起動チェックエラー（1秒後リトライ）
                var objRetryCount = $("#retryCount");
                var numRetryCount = parseInt(objRetryCount.val()) + 1;
                objRetryCount.val(numRetryCount);
                if (objRetryCount.val() >= 3) {
                    asShowMainMessage(json.resultMessage);
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                } else {
                    setTimeout(function () {
                        asUpdateCheckRecalculate(vData);
                    }, 1000);
                }
            } else {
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
        }
    });
}

/**
 * 再計算実行履歴ボタン押下時処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asOnClick_loadLayerRecalculateLog(vData) {
    //一番上にスクロールさせる
    aspit.scrollTop();

    //再計算実行履歴レイヤ表示
    as_loadLayerRecalculateLog(aspit.getFormData(null, vData, null));
}

/**
 * 再計算実行履歴レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function as_loadLayerRecalculateLog(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage("_loadLayerRecalculateLog");
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerRecalculateLog"
        , url: URL_LOAD_LAYER_RECALCULATE_LOG
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            switch ($("#resultCode_loadLayerRecalculateLog").val() - 0) {
                case CODE_SUCCESSFUL:
                    if ($("#reDisplayFlag").val() === "1") {
                        //処理中の場合、再表示する
                        var objRetryCount = $("#reDisplayCount");
                        var numRetryCount = objRetryCount.val() - 0 + 1;
                        objRetryCount.val(numRetryCount);
                        if (objRetryCount.val() <= 20) {
                            setTimeout(function () {
                                as_loadLayerRecalculateLog(vData);
                            }, 5000);
                        } else {
                            objRetryCount.val("0");
                        }
                    }
                    break;
                case CODE_NO_RECORD:
                    asShowMainMessage(getAspitMessage(CODE_NO_RECORD), "_loadLayerRecalculateLog");
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT), "_loadLayerRecalculateLog");
                    break;
                default: //CODE_DB_ERROR
                    asShowMainMessage(getAspitMessage(CODE_DB_ERROR), "_loadLayerRecalculateLog");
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
 * 勤怠基本マスタ情報取得処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asGetKintaiMasterData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    //Ajax呼び出し
    aspit.ajaxJSON({
        selector: "#layerLevel1Container"
        , name: "asGetKintaiMasterData"
        , url: URL_GET_KINTAI_MASTER_DATA
        , data: vData
        , success: function (jsonData) {
            var kintaiData = jsonData["kintaiData"];
            if (kintaiData["shimeDay"]) {
                $("#shimeDay").val(kintaiData["shimeDay"]);
                $("#shimeDayPA").val(kintaiData["shimeDayPA"]);
                $("#getsudoFlag").val(kintaiData["getsudoFlag"]);
                $("#getsudoFlagPA").val(kintaiData["getsudoFlagPA"]);
                $("#getsudo").val(kintaiData["getsudo"]);
                $("#getsudoPA").val(kintaiData["getsudoPA"]);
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
 * 再計算押下時入力チェック処理。
 *
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function afCheckSelectMeisai() {
    if ($("#meisaiCheckCount").val() - 0 > 0) {
        return true;
    }
    return ($("#detailTable_loadMeisai").find("input[type='checkbox']:checked").size() > 0);
}

/**
 * 「勤怠基本マスタへ」ボタン押下時処理。
 *
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asOpenWindowTMF590() {
    var xOption = "channelmode=1,scrollbars=1,resizable=1";
    window.open(URL_BLANK, "TMF590", xOption);
    tmf590Form.submit();
}

/**
 * 「従業員マスタへ」ボタン押下時処理。
 *
 * @version Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 */
function asOpenWindowTMF610() {
    var xOption = "channelmode=1,scrollbars=1,resizable=1";
    window.open(URL_BLANK, "TMF610", xOption);
    tmf610Form.submit();
}