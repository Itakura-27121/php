/*global searchForm: false */
/*global meisaiForm: false */
/*global insertForm: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global URL_LOAD_VIEW02: false */
/*global URL_LOAD_VIEW03: false */
/*global URL_GET_OUEN_JSON_DATA: false */
/*global URL_GET_OUEN_TRAFFIC_COST: false */
/*global URL_WAIT_KINTAI_COMMON_BATCH: false */
/*global URL_INSERT: false */
/*global RETRY_MAX_COUNT: false */
/*global INITIALIZE_SEARCH_FLAG: false */
/*global returnToTBF080Form: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} showErrorDataOnly
 * @property {Object} errorData
 * @property {Object} targetGetsudo
 * @property {Object} targetDate
 * @property {Object} targetDateFromTo
 * @property {Object} searchConditions
 * @property {Object} employee
 * @property {Object} pageLimit
 * @typedef {Object} insertForm
 * @property {Object} tempTable
 * @property {Object} shoriMode
 */

/**
 * 「応援入力」画面用JavaScriptファイル
 *
 * @version Rev 18.2.5   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 吉村み
 * @version Rev 20.4.8   No.113 応援用部署セレクト修正（s-1050） 部署セレクトに「ignoreWorkTenpo」オプションの追加 by 吉村
 * @version Rev 20.5.12  No.112 テストデータ作成自動化 by 松尾
 * @version Rev 22.7.7  V2A9-301 iOS15・iPadOS15対応(s-1139) by中間
 * @version Rev 24.8.26  V2A9-1021 バッチ起動連携時のリトライ処理追加（s-1317） by 松本
 * @version Rev 25.4.28  V2A9-1105_スマートフォン_タブレットのandroid14対応（s-1366） by メーダーヴィ
 */

//DateObj
var dateTargetDate;
var dateTargetDateFrom;
var dateTargetDateTo;
//編集フラグ
var isModified_meisaiForm;
var isModified_insertForm;
//セレクトボックス用のDeferredインタフェース
var dfd_kigyoCode;
var dfd_tenpoPkey;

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
            case "commandInsertNewData":
                //新規登録（コマンドリスト）
                if ($(searchForm.showErrorDataOnly).filter(":checked").size() === 1) {
                    alert("エラーデータのみ表示時は登録はできません。");
                } else {
                    asOpenView03Layer(aspit.getFormData(searchForm, null, null));
                }
                break;
            case "commandReturnToTBF080":
                //勤怠締に戻る（コマンドリスト）
                returnToTBF080Form.submit();
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                aspit.toggleSearchBlock();
                break;
            case "actionToggleOptionCriteria":
                //検索オプションの開閉（抽出条件コンテンツ）
                aspit.toggleTargetBlock($("#optionCriteria"), "検索オプション", $("#actionToggleOptionCriteriaText"), $("#actionToggleOptionCriteriaSymbol"));
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "img_targetDate_calender":
                //対象期間（抽出条件コンテンツ・カレンダー） '%>
                dateTargetDate.openCalendar();
                break;
            case "img_targetDateFrom_calender":
                //対象期間(From)（抽出条件コンテンツ・カレンダー） '%>
                dateTargetDateFrom.openCalendar();
                break;
            case "img_targetDateTo_calender":
                //対象期間(To)（抽出条件コンテンツ・カレンダー） '%>
                dateTargetDateTo.openCalendar();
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
            case "actionInsert":
                //保存（応援設定レイヤ）
                $(insertForm.shoriMode).val("insert");
                asOnClickInsertData();
                break;
            case "actionDelete":
                //削除（応援設定レイヤ）
                $(insertForm.shoriMode).val("delete");
                asOnClickInsertData();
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
    dateTargetDate = aspit.getDateObj("targetDate", "対象期間");
    dateTargetDate.minYear = MIN_YEAR;
    dateTargetDate.maxYear = MAX_YEAR;
    dateTargetDate.layerLevel = 1;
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
    var $kigyoCode = $("#kigyoCode");
    var $tenpoPkey = $("#tenpoPkey");
    //店舗セレクト用
    if ($tenpoPkey.length) {
        var tenpoCriteriaFactory = function () {
            if ($kigyoCode.length) {
                return {"kigyoCode": $kigyoCode.val()};
            } else {
                return {"kigyoCode": 0};
            }
        };
        dfd_tenpoPkey = aspit.createSelectboxDeferred("tenpo", "#tenpoPkey", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての店舗"
        }]);
    }
    //企業セレクト用
    if ($kigyoCode.length) {
        var kigyoCriteriaFactory = function () {
            return {};
        };
        dfd_kigyoCode = aspit.createSelectboxDeferred("kigyo", "#kigyoCode", "code", "name", kigyoCriteriaFactory, $("#hidKigyoCode").val(), false);

        //検索フォーム：企業セレクトの変更イベント
        $(document).on("change", "#kigyoCode", function () {
            dfd_tenpoPkey()
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                });
        });
    }

    /*--------------------
     * 検索レイヤ表示用
     */
    if ($tenpoPkey.length) {
        aspit.apiSearch["tenpo"] = new AspitSearchTenpo();
        //店舗検索レイヤ表示
        $(document).on("click", "#idTenpoSearch", function () {
            aspit.openSearchLayer(1, "tenpo", "#tenpoPkey", "pkey", "name", tenpoCriteriaFactory);
        });
    }

    //従業員検索レイヤ表示
    aspit.addTextSearchLayer("employee", "#idShainSearch", 1, "#employeeCode", "#employeeName", function () {
        var kigyoCode = 0;
        if ($kigyoCode.length) {
            kigyoCode = $kigyoCode.val() - 0;
            if (kigyoCode === 0) {
                //企業CDは必須選択
                alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "企業"));
                return false;
            }
        }
        return {
            "kigyoCode": kigyoCode,
            "tenpoPkey": $tenpoPkey.val() - 0
        };
    });

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：対象期間
    $(document).on("change", "#targetDate_Y, #targetDate_M, #targetDate_D", dateTargetDate.setWeekName);
    //検索フォーム：対象期間・From～To
    $(document).on("change", "#targetDateFrom_Y, #targetDateFrom_M, #targetDateFrom_D", dateTargetDateFrom.setWeekName);
    $(document).on("change", "#targetDateTo_Y, #targetDateTo_M, #targetDateTo_D", dateTargetDateTo.setWeekName);
    //検索フォーム：エラーデータのみ表示チェックボックス
    $(document).on("change", "input[name=showErrorDataOnly]", asChangeShowErrorDataOnly);
    //検索フォーム：応援先部署不明エラーデータ（含む/含まない）
    $(document).on("change", "input[name=errorData]", asChangeErrorData);
    //検索フォーム：検索条件（月度/日付）
    $(document).on("change", "input[name=searchConditions]", asChangeSearchConditions);
    //検索フォーム：従業員名
    $(document).on("blur", "#employeeCode", function () {
        if ($("#employeeCode").val() === "") {
            $("#employeeName").html("");
        }
    });
    //検索フォーム：数値入力レイヤ（※タブレットの場合のみ）
    if ($("#device").val() === "tablet") {
        var $employeeCode = $("#employeeCode");
        if (!aspit.bindInputNumber($employeeCode, $employeeCode, "従業員コード", 8)) {
            alert("数値入力の紐づけ失敗");
        }
        $employeeCode.attr("readonly", true);
        $employeeCode.on("focus", function () {
            $employeeCode.blur();
        });
    }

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
    $(document).on("focus", "#meisai_page, #meisai_limit", function () {
        this.prevValue = this.value;
    });
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#detailArea input, #detailArea select", function () {
        isModified_meisaiForm = true;
    });
    //明細部フォーム：日付クリック時イベント
    $(document).on("click", ".ouenSettingLayerOpen", function () {
        var sendArray = $(this).find(".ouenSettingsInfo").toArray();
        asOpenView03Layer(aspit.getFormData(null, sendArray, null));
    });

    /*--------------------
     * 応援設定レイヤイベント割り当て
     */
    //応援設定レイヤフォーム：編集フラグの有効可 応援設定 + 自店交通費
    $(document).on("change", "#insertTable_2 input, #insertTable_2 select, #displayTrafficCost", function () {
        isModified_insertForm = true;
    });
    //応援設定レイヤフォーム：対象日リストの変更イベント
    $(document).on("change", "#targetDateList", function () {
        var sendArray = $("#employeeKubun, .ouenRewriteInfo:not(#employee)").toArray();
        asRewriteView03Layer(aspit.getFormData(null, sendArray, null));
    });
    //応援設定レイヤフォーム：応援元店舗リストの変更イベント
    $(document).on("change", "#ouenMotoTenpoList", function () {
        var sendArray = $("#employeeKubun, #ouenMotoTenpoList, .ouenRewriteInfo:not(#employee)").toArray();
        asRewriteView03Layer(aspit.getFormData(null, sendArray, null));
    });
    //応援設定レイヤフォーム：従業員リストの変更イベント
    $(document).on("change", "#employeeList", function () {
        var sendArray = $("#ouenMotoTenpoList, #employeeList > select, .ouenRewriteInfo").toArray();
        asRewriteView03Layer(aspit.getFormData(null, sendArray, null));
    });
    //応援設定レイヤフォーム：クリアボタン
    $(document).on("click", ".clear-button", function () {
        asOnClickClear($(this).parent());
    });
    //応援設定レイヤフォーム：応援先追加ボタン
    $(document).on("click", "#actionRowInsert", function () {
        asOnClickRowInsert();
    });
    //応援設定レイヤフォーム：応援先店舗リストの変更イベント
    $(document).on("change", ".ouen-saki-tenpo", function () {
        var xIdx = $(this).find("select").attr("id").split("_")[1];
        //応援先部署リストを作成する
        asCreateBushoList(xIdx);
        //応援交通費を取得する
        asGetOuenTrafficCost(xIdx);
    });
    //応援設定レイヤフォーム：自店交通費フォーカス
    $(document).on("focus", "#displayTrafficCost", function () {
        $(this).val(aspit.removeComma($(this).val()));
    });
    //応援設定レイヤフォーム：自店交通費フォーカスロスト
    $(document).on("blur", "#displayTrafficCost", function () {
        $(this).val(aspit.removeComma($(this).val()));
        if ($.isNumeric($(this).val())) {
            $(this).val(aspit.numberFormat($(this).val() - 0));
        } else {
            $(this).val(0);
        }
        $("#trafficCost").val(aspit.removeComma($(this).val()));
    });
    //応援設定レイヤフォーム：応援交通費フォーカス
    $(document).on("focus", ".ouen-traffic-cost input", function () {
        jQuery(this).val(aspit.removeComma(jQuery(this).val()));
    });
    //応援設定レイヤフォーム：応援交通費フォーカスロスト
    $(document).on("blur", ".ouen-traffic-cost input", function () {
        jQuery(this).val(aspit.removeComma(jQuery(this).val()));
        if ($.isNumeric(jQuery(this).val())) {
            jQuery(this).val(aspit.numberFormat(jQuery(this).val() - 0));
        } else {
            jQuery(this).val(0);
        }
        jQuery(this).parent().find("input[type='hidden']").val(aspit.removeComma(jQuery(this).val()));
    });
    //応援設定レイヤフォーム：開始時刻フォーカスロスト
    $(document).on("blur", ".work-start", function () {
        if (!aspit.validateTime(jQuery(this).children(), "開始時刻", $("#workStartRoundUnit").val() - 0, 0)) {
            jQuery(this).children().val("");
            return false;
        }
    });
    //応援設定レイヤフォーム：終了時刻フォーカスロスト
    $(document).on("blur", ".work-end", function () {
        if (!aspit.validateTime(jQuery(this).children(), "終了時刻", $("#workEndRoundUnit").val() - 0, 1)) {
            jQuery(this).children().val("");
            return false;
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
        $("#employeeName").text("");
    }
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    //表示制御
    aspit.toggleSearchBlock(true);
    asChangeSearchConditions();
    asChangeShowErrorDataOnly();
    dateTargetDate.setWeekName();
    dateTargetDateFrom.setWeekName();
    dateTargetDateTo.setWeekName();
    //コマンドボタンの表示制御
    var webModifyKubun = $("#webModifyKubun").val();
    if ((webModifyKubun === "1" && $("input[name=employee]:checked").val() !== "1") || webModifyKubun === "2") {
        //WEB修正区分：修正不可のため、非表示
    } else {
        $("#commandInsertNewData").removeClass("display-none");
    }
    //セレクトボックス全部クリア
    $("#kigyoCode, #tenpoPkey").empty();
    //セレクトボックス初期化処理
    if (dfd_kigyoCode) {
        //企業初期化
        //->店舗初期化
        //->処理待ち画像非表示化
        dfd_kigyoCode()
            .then(dfd_tenpoPkey)
            .fail(function () {
                asShowCriticalErrorMessage(CODE_DB_ERROR);
            })
            .always(function () {
                if (INITIALIZE_SEARCH_FLAG) {
                    //初期検索処理
                    asSearchMeisai(aspit.getFormData(searchForm, null, null));
                } else {
                    aspit.closeLoadingWait();
                }
            });
    } else {
        if (dfd_tenpoPkey) {
            //店舗初期化
            //->処理待ち画像非表示化
            dfd_tenpoPkey()
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                })
                .always(function () {
                    if (INITIALIZE_SEARCH_FLAG) {
                        //初期検索処理
                        asSearchMeisai(aspit.getFormData(searchForm, null, null));
                    } else {
                        aspit.closeLoadingWait();
                    }
                });
        } else {
            if (INITIALIZE_SEARCH_FLAG) {
                //初期検索処理
                asSearchMeisai(aspit.getFormData(searchForm, null, null));
            } else {
                aspit.closeLoadingWait();
            }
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "応援入力"))) {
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
    if (isModified_insertForm && vLayerLevel === 1) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
        isModified_insertForm = false;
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
    $("#commandInsertNewData, #actionToggleCriteria, #criteriaArea, #requestAdditionContainer").addClass("display-none");
    asShowMainMessage(getAspitMessage(vCode));
}

/**
 * 検索実行ボタン押下時処理。
 *
 */
function asOnClickSearchExecute() {
    //一番上にスクロールさせる
    // noinspection JSValidateTypes
    $(window).scrollTop(0);
    $("#employeeName").text("");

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
    //検索実行
    asSearchMeisai(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateSearchForm() {
    //従業員CD：数値チェック(8,0)
    var $employeeCode = $("#employeeCode");
    if (!aspit.validateNumericCode1($employeeCode, "従業員名", 8)) {
        return false;
    }
    //対象期間：日付妥当性チェック・未来日チェック・大小比較チェック
    if ($(searchForm.showErrorDataOnly).filter(":checked").size() === 1) {
        //範囲指定
        if (!aspit.validateDateByPrefix("targetDateFrom", "対象期間(開始)", false, true)) {
            return false;
        }
        if (!aspit.validateDateByPrefix("targetDateTo", "対象期間(終了)", false, true)) {
            return false;
        }
        if (!aspit.validateCompareDateByPrefix("targetDateFrom", "targetDateTo", "対象期間")) {
            return false;
        }
    } else {
        if ($(searchForm.searchConditions).filter(":checked").val() === "2") {
            //単日指定
            if (!aspit.validateDateByPrefix("targetDate", "対象期間", false, true)) {
                return false;
            }
        }
    }
    return true;
}

/**
 * 応援設定レイヤフォーム入力データを検証する。（登録処理）
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateInsertForm_insert() {
    var $trafficCost = $("#trafficCost");
    var trafficCostAdditionKubun = $("#trafficCostAdditionKubun").val();
    var trafficCostKubun = $("#trafficCostKubun").val();
    var meisaiCount = $("#meisaiCount").val() - 0;
    //自店交通費が表示されている場合のみ以下のチェックを実施
    if (!$trafficCost.parent().hasClass("display-none")) {
        //自店交通費：数値チェック
        if (!aspit.validateNumericCode0($trafficCost, "自店交通費", 5)) {
            return false;
        }
        if (trafficCostAdditionKubun !== "1") {
            //交通費加算区分が0(自店交通費を加算しない)の場合
            if (trafficCostKubun === "1" || trafficCostKubun === "2") {
                //交通費区分が日単位か日単位(上限あり)の場合
                //所属店舗への応援があるかチェックする
                var clearTrafficCost = true;
                for (var i = 0; i < meisaiCount; i++) {
                    if ($("#ouenMotoTenpo").val() - 0 === $("#ouenSakiTenpo_" + i).val() - 0) {
                        clearTrafficCost = false;
                        break;
                    }
                }
                if (clearTrafficCost) {
                    //他店への応援のみの場合、自店交通費をクリアするか確認する
                    if ($trafficCost.val().replace(/,/g, "") - 0 > 0) {
                        if (confirm(getAspitMessage(CODE_FOOD_CONFIRM_CLEAR_TRAFFIC_COST))) {
                            $trafficCost.val(0);
                            $("#displayTrafficCost").val(0);
                        }
                    }
                }
            }
        }
    }
    var checkNG = false;
    $("#insertTable_2").find("tbody").find("tr").each(function () {
        var $ouenSakiTenpo = $(this).find(".ouen-saki-tenpo").find("select");
        var $ouenSakiBusho = $(this).find(".ouen-saki-busho").find("select");
        var $workStart = $(this).find(".work-start").find("input[type='text']");
        var $workEnd = $(this).find(".work-end").find("input[type='text']");
        var $ouenTrafficCost = $(this).find(".ouen-traffic-cost").find("input[type='hidden']");

        //所属店舗＆所属部署への応援データはNG
        if ($ouenSakiTenpo.val() - 0 === $("#ouenMotoTenpo").val() - 0 && $ouenSakiBusho.val() - 0 === $("#ouenMotoBusho").val() - 0) {
            alert(getAspitMessage(CODE_FOOD_DISABLED_SELF_OUEN));
            aspit.setFocus($ouenSakiTenpo);
            checkNG = true;
            return false;
        }
        //応援先店舗名,応援先部署名,開始時刻,終了時刻,応援交通費：必須チェック（いずれかの入力があれば、応援交通費以外は必須）
        if ($ouenSakiTenpo.val() - 0 === 0 && $ouenSakiBusho.val() - 0 === 0 && $workStart.val() === "" && $workEnd.val() === "") {
            if ($ouenTrafficCost.val() !== "") {
                alert(getAspitMessage(CODE_FOOD_VALIDATE_ILLEGAL_OUEN));
                aspit.setFocus($ouenSakiTenpo);
                checkNG = true;
                return false;
            }
        } else {
            if ($ouenSakiTenpo.val() - 0 === 0 || $ouenSakiBusho.val() - 0 === 0 || $workStart.val() === "" || $workEnd.val() === "") {
                alert(getAspitMessage(CODE_FOOD_VALIDATE_ILLEGAL_OUEN));
                if ($ouenSakiTenpo.val() - 0 === 0) {
                    aspit.setFocus($ouenSakiTenpo);
                } else if ($ouenSakiBusho.val() - 0 === 0) {
                    aspit.setFocus($ouenSakiBusho);
                } else if ($workStart.val() === "") {
                    aspit.setFocus($workStart);
                } else {
                    aspit.setFocus($workEnd);
                }
                checkNG = true;
                return false;
            }
        }
        //応援交通費：数値チェック
        if (!aspit.validateNumericCode0($ouenTrafficCost, "応援交通費", 5)) {
            checkNG = true;
            return false;
        }
        //ｶｳﾝﾄ1～5：数値チェック
        $(this).find(".count-name").each(function () {
            var $count = $(this).find("input[type='text']");
            if (!aspit.validateNumericCode0($count, "ｶｳﾝﾄ", 2)) {
                checkNG = true;
                return false;
            }
        });
        if (checkNG) {
            return false;
        }
    });
    if (checkNG) {
        return false;
    }

    //応援時間：勤怠時間内チェック
    var kintaiStart = $("#workStart").text();
    var kintaiEnd = $("#workEnd").text();
    var displayKintaiEnd = kintaiEnd;
    var ouenStart;
    var ouenEnd;
    var xHour;
    var xMinute;
    if (kintaiStart > kintaiEnd) {
        xHour = kintaiEnd.split(":")[0];
        xMinute = kintaiEnd.split(":")[1];
        kintaiEnd = String(Number(xHour) + 24) + ":" + xMinute;
    }
    for (var j = 0; j < meisaiCount; j++) {
        var $ouenStart = $("input[name=workStart_" + j + "]");
        var $ouenEnd = $("input[name=workEnd_" + j + "]");
        ouenStart = $ouenStart.val();
        ouenEnd = $ouenEnd.val();
        //このとき、応援時間の必須チェックはOKのはずなので、「ouenStart」が空白の場合、処理をスキップする
        if (ouenStart !== "") {
            if (kintaiStart > ouenStart) {
                xHour = ouenStart.split(":")[0];
                xMinute = ouenStart.split(":")[1];
                ouenStart = String(Number(xHour) + 24) + ":" + xMinute;
            }
            if (kintaiStart > ouenEnd) {
                xHour = ouenEnd.split(":")[0];
                xMinute = ouenEnd.split(":")[1];
                ouenEnd = String(Number(xHour) + 24) + ":" + xMinute;
            }
            if ((kintaiStart > ouenStart) || (kintaiEnd < ouenStart) || (kintaiStart > ouenEnd) || (kintaiEnd < ouenEnd) || (ouenStart >= ouenEnd)) {
                alert(getAspitMessage(CODE_FOOD_VALIDATE_OVERLAP_OUEN_WORK, kintaiStart, displayKintaiEnd));
                aspit.setFocus($ouenStart);
                return false;
            }
        }
    }

    //応援時間：重複チェック
    if (meisaiCount > 1) {
        for (var xIdx1 = 0; xIdx1 < meisaiCount - 1; xIdx1++) {
            for (var xIdx2 = xIdx1 + 1; xIdx2 < meisaiCount; xIdx2++) {
                var $workStart_1 = $("input[name=workStart_" + xIdx1 + "]");
                var $workEnd_1 = $("input[name=workEnd_" + xIdx1 + "]");
                var $workStart_2 = $("input[name=workStart_" + xIdx2 + "]");
                var $workEnd_2 = $("input[name=workEnd_" + xIdx2 + "]");
                if (afDuplicateOuenTime($workStart_1.val(), $workEnd_1.val(), $workStart_2.val(), $workEnd_2.val())) {
                    alert(getAspitMessage(CODE_FOOD_VALIDATE_OVERLAP_OUEN));
                    aspit.setFocus($workStart_1);
                    return false;
                }
            }
            xIdx2 = 1;
        }
    }

    //チェックOK
    return true;
}

/**
 * 応援設定レイヤフォーム入力データを検証する。（削除処理）
 *
 */
function asValidateInsertForm_delete() {
    var $trafficCost = $("#trafficCost");
    var trafficCostAdditionKubun = $("#trafficCostAdditionKubun").val();
    var trafficCostKubun = $("#trafficCostKubun").val();
    //自店交通費が表示されている場合のみ以下のチェックを実施
    if (!$trafficCost.parent().hasClass("display-none")) {
        if (trafficCostAdditionKubun !== "1") {
            //交通費加算区分が0(自店交通費を加算しない)の場合
            if (trafficCostKubun === "1" || trafficCostKubun === "2") {
                //交通費区分が日単位か日単位(上限あり)の場合
                if ($trafficCost.val().replace(/,/g, "") === "0") {
                    //自店交通費 = 0 の場合
                    if (confirm(getAspitMessage(CODE_FOOD_CONFIRM_LOAD_TRAFFIC_COST))) {
                        $trafficCost.val($("#shainTrafficCost").val());
                    }
                }
            }
        }
    }
}

/**
 * 応援時間の重複チェック処理。
 *
 * @param vTime1From 開始時間1
 * @param vTime1To 終了時間1
 * @param vTime2From 開始時間2
 * @param vTime2To 終了時間2
 * @returns {boolean} true:重複している、false:重複していない
 */
function afDuplicateOuenTime(vTime1From, vTime1To, vTime2From, vTime2To) {
    var duplicateFlag = false;
    var HH1 = 0;
    var HH2 = 0;

    if (vTime1From === "" && vTime1To === "" && vTime2From === "" && vTime2To === "") {
        return duplicateFlag;
    }
    //開始時間 > 終了時間の場合、終了時間に + 24時間
    if (vTime1From > vTime1To) {
        HH1 = Number(vTime1To.substr(0, 2)) + 24;
        vTime1To = HH1 + vTime1To.substr(2, 3);
        if (vTime1From > vTime2To) {
            HH2 = Number(vTime2From.substr(0, 2)) + 24;
            vTime2From = HH2 + vTime2From.substr(2, 3);
            HH2 = Number(vTime2To.substr(0, 2)) + 24;
            vTime2To = HH2 + vTime2To.substr(2, 3);
        }
    }
    if (vTime2From > vTime2To) {
        HH2 = Number(vTime2To.substr(0, 2)) + 24;
        vTime2To = HH2 + vTime2To.substr(2, 3);
        if (vTime2From > vTime1To) {
            HH2 = Number(vTime1From.substr(0, 2)) + 24;
            vTime1From = HH2 + vTime1From.substr(2, 3);
            HH2 = Number(vTime1To.substr(0, 2)) + 24;
            vTime1To = HH2 + vTime1To.substr(2, 3);
        }
    }
    //応援時間の重複チェック
    if ((vTime2From <= vTime1From && vTime1From < vTime2To) || (vTime2From < vTime1To && vTime1To < vTime2To) || (vTime1From <= vTime2From && vTime2To <= vTime1To)) {
        //重複している
        duplicateFlag = true;
    }
    return duplicateFlag;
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
    switch ($("#resultCode").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Div・コマンドボタンを表示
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
    aspit.toggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 応援設定レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asOpenView03Layer(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asOpenView03Layer"
        , url: URL_LOAD_VIEW03
        , data: vData
        , success: function () {
            asInitialize_View03(null);
            aspit.openLayer(xLayerLevel);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
    });
}

/**
 * 応援設定レイヤ書き換え処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asRewriteView03Layer(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    //Ajax呼び出し
    aspit.ajaxJSON({
        selector: "#layerLevel1Container"
        , name: "asRewriteView03Layer"
        , url: URL_GET_OUEN_JSON_DATA
        , data: vData
        , success: function (jsonData) {
            asInitialize_View03(jsonData);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //共通処理
            isModified_insertForm = false;
        }

    });
}

/**
 * 応援設定レイヤ初期化処理。
 *
 * @param {object} vData  応援設定レイヤ書き換え用のデータ。レイヤ初期表示時はnull。
 */
function asInitialize_View03(vData) {
    var $insertTable2 = $("#insertTable_2");
    var $meisaiCount = $("#meisaiCount");
    var $trafficCost = $("#trafficCost");
    var $displayTrafficCost = $("#displayTrafficCost");
    var resultMessage;
    if (vData === null) {
        //・レイヤ初期表示
        resultMessage = $("#resultMessage").val();
        if (resultMessage !== "") {
            //レイヤにメッセージを表示して、処理を終了する
            asShowView03Message(resultMessage);
            aspit.closeLoadingWait();
            return false;
        }
        //フォームコンポーネントの初期化
        insertForm.reset();
        isModified_insertForm = false;
    } else {
        //・レイヤ書き換え
        resultMessage = vData["resultMessage"];
        if (resultMessage !== "") {
            //レイヤにメッセージを表示して、処理を終了する
            asShowView03Message(resultMessage);
            aspit.closeLoadingWait();
            return false;
        }
        //＜勤怠データ＞
        var kintaiData = vData["kintaiData"];
        //従業員コード
        $("#shainCode").html(kintaiData["表示用社員コード"]);
        //従業員リスト
        var employeeList = vData["employeeList"];
        if (employeeList.length > 0) {
            var $employee = jQuery("select[name=employee]");
            $employee.empty();
            for (var i = 0; i < employeeList.length; i++) {
                var employee = employeeList[i];
                $("<option>").attr("value", employee["code"]).text(employee["name"]).appendTo($employee);
            }
            $employee.children("option:first").prop("selected", true);
        }
        //出勤
        $("#workStart").html(kintaiData["出勤時間"]);
        //退勤
        $("#workEnd").html(kintaiData["退勤時間"]);
        //自店交通費
        $displayTrafficCost.val(kintaiData["自店交通費"]);
        $trafficCost.val(kintaiData["自店交通費"]);
        //所属店舗名リスト
        var ouenMotoTenpoList = vData["ouenMotoTenpoList"];
        if (ouenMotoTenpoList.length > 0) {
            var $ouenMotoTenpoList = jQuery("select[name=ouenMotoTenpoList]");
            $ouenMotoTenpoList.empty();
            for (var idx = 0; idx < ouenMotoTenpoList.length; idx++) {
                var ouenMotoTenpo = ouenMotoTenpoList[idx];
                $("<option>").attr("value", ouenMotoTenpo["code"]).text(ouenMotoTenpo["name"]).appendTo($ouenMotoTenpoList);
            }
            $ouenMotoTenpoList.children("option:first").prop("selected", true);
        }
        //所属部署名
        $("#ouenMotoBushoName").html(kintaiData["応援元部署名"]);
        //管理区分1
        $("#kanriKubunName1").html(kintaiData["管理区分名称1"]);
        //管理区分2
        $("#kanriKubunName2").html(kintaiData["管理区分名称2"]);
        //管理区分3
        $("#kanriKubunName3").html(kintaiData["管理区分名称3"]);
        //備考
        $("#remarks").html(kintaiData["備考"]);

        //＜応援データ＞
        $insertTable2.find("tbody").empty();
        //応援先店舗リスト
        var ouenSakiTenpoList = vData["ouenSakiTenpoList"];
        if (ouenSakiTenpoList.length > 0) {
            var $ouenSakiTenpo = jQuery("select[name=ouenSakiTenpo]");
            $ouenSakiTenpo.empty();
            for (var index = 0; index < ouenSakiTenpoList.length; index++) {
                var ouenSakiTenpo = ouenSakiTenpoList[index];
                $("<option>").attr("value", ouenSakiTenpo["code"]).text(ouenSakiTenpo["name"]).appendTo($ouenSakiTenpo);
            }
        }
        for (var j = 0; j < Object.keys(vData["ouenDataList"]).length; j++) {
            //取得データをもとにHTML生成
            var ouenData = vData["ouenDataList"][j];

            //応援データ表示用のテンプレートをコピーする
            var $tr = $("#ouenDataTemplateTable").find("tbody").find("tr").clone();
            //name属性名を変更する
            asRename($tr, j, ouenData["応援先店舗コード"]);

            //応援先店舗名
            $tr.find("#ouenSakiTenpo_" + j).val(ouenData["応援先店舗コード"]);
            //応援開始時間
            $tr.find("input[name=workStart_" + j + "]").val(ouenData["応援開始時間"]);
            //応援終了時間
            $tr.find("input[name=workEnd_" + j + "]").val(ouenData["応援終了時間"]);
            //応援交通費
            $tr.find("input[name=displayOuenTrafficCost_" + j + "]").val(ouenData["表示用応援交通費"]);
            $tr.find("input[name=ouenTrafficCost_" + j + "]").val(ouenData["応援交通費"]);
            //交通費支払元
            $tr.find("input[name=trafficCostPaymentMoto_" + j + "]").val([ouenData["交通費支払元"]]);
            //ｶｳﾝﾄ1～5
            for (var countIdx = 1; countIdx <= 5; countIdx++) {
                if (ouenData["ｶｳﾝﾄ" + countIdx] === "0") {
                    ouenData["ｶｳﾝﾄ" + countIdx] = "";
                }
                $tr.find("input[name=count" + countIdx + "_" + j + "]").val(ouenData["ｶｳﾝﾄ" + countIdx]);
            }
            //＜応援先部署リスト用のhidden値＞
            //応援先店舗CD
            $tr.find("input[name=ouenSakiTenpoDefault_" + j + "]").val(ouenData["応援先店舗コード"]);
            //応援先部署CD
            $tr.find("input[name=ouenSakiBushoDefault_" + j + "]").val(ouenData["応援先部署コード"]);
            $tr.find("#ouenSakiBushoCode_" + j).val(ouenData["応援先部署コード"]);
            $tr.find("#ouenSakiBushoName_" + j).val(ouenData["応援先部署名"]);
            //＜変更フラグ用のhidden値＞
            //応援交通費
            $tr.find("input[name=ouenTrafficCostDefault_" + j + "]").val(ouenData["応援交通費"]);
            //交通費支払元
            $tr.find("input[name=trafficCostPaymentMotoDefault_" + j + "]").val(ouenData["交通費支払元"]);

            //応援データをレイヤの明細部に追加する
            $insertTable2.find("tbody").append($tr);
        }
        //＜レイヤのhidden値＞
        //明細カウント
        $meisaiCount.val(Object.keys(vData["ouenDataList"]).length);
        //自店交通費
        $("#trafficCostDefault").val(kintaiData["自店交通費"]);
        //交通費区分
        $("#trafficCostKubun").val(kintaiData["交通費区分"]);
        //社員交通費
        $("#shainTrafficCost").val(kintaiData["社員交通費"]);
        //応援元店舗CD
        $("#ouenMotoTenpo").val(kintaiData["応援元店舗コード"]);
        //応援元部署CD
        $("#ouenMotoBusho").val(kintaiData["応援元部署コード"]);
        //＜自店交通費の表示制御＞
        $(".traffic-cost").removeClass("display-none").addClass(kintaiData["表示用自店交通費クラス名"]);
        //社員区分
        $("#shainKubun").val(kintaiData["社員区分"]);
    }
    //自店交通費のカンマを除去
    $trafficCost.val(aspit.removeComma($trafficCost.val()));

    //レイヤの幅の初期化
    var $view03LayerContainer = $("#view03LayerContainer");
    var width = $insertTable2.find("thead").find(".count-name").length * 70;
    $view03LayerContainer.width(1190);
    $view03LayerContainer.width($view03LayerContainer.width() + width);

    //レイヤの高さの初期化
    $view03LayerContainer.height(480);

    var meisaiCount = $meisaiCount.val() - 0;
    if (meisaiCount) {
        for (var xIdx = 0; xIdx < meisaiCount; xIdx++) {
            //レイヤの高さを増加する
            var height = $view03LayerContainer.height();
            $view03LayerContainer.height(height + 20);
            //応援先部署リストの初期化
            asCreateBushoList(xIdx);
            //応援交通費支払元ラジオボタンの表示制御
            asDisplayControlTrafficCostPaymentMoto(xIdx);
        }
    } else {
        aspit.closeLoadingWait();
    }
}

/**
 * 部署セレクト作成処理。
 *
 * @param vIdx インデックス
 */
function asCreateBushoList(vIdx) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    var fixOnlyFlag = false;
    var $ouenSakiTenpo = $("#ouenSakiTenpo_" + vIdx);
    if ($ouenSakiTenpo.val() - 0 === 0) {
        fixOnlyFlag = true;
    }
    var bushoCriteriaFactory = function () {
        return {
            "kigyoCode": $("#kigyoCode").val(),
            "tenpoCode": $("#ouenSakiTenpo_" + vIdx).val(),
            "ignoreWorkTenpo": 1,
            "fixOnly": fixOnlyFlag
        };
    };
    var bushoCode = $("input[name=ouenSakiBushoDefault_" + vIdx + "]").val();
    var dfd_busho = aspit.createSelectboxDeferred("busho", "#ouenSakiBusho_" + vIdx, "code", "name", bushoCriteriaFactory, bushoCode, false, []);

    if ($("#device").val() === "tablet") {
        if ($("input[name=displayOuenTrafficCost_" + vIdx + "]").val() !== undefined) {
            //タブレットかつ入力項目が存在する場合（＝勤怠締前）のみ、数値入力レイヤ作成
            asCreateInputNumberLayer(vIdx);
        }
    }

    dfd_busho().always(function () {
        var $ouenSakiBusho = $("#ouenSakiBusho_" + vIdx);
        if ($ouenSakiBusho.children("option").length === 0) {
            //部署セレクトが空 ⇒ FC店舗以外の店舗に対する応援実績が存在するため、FC店舗でない店舗が選択されているので応援実績から部署情報を追加する
            var xCreatedBushoCode = [];
            $("input[name=ouenSakiBushoCode_" + $ouenSakiTenpo.val() + "]").each(function () {
                var xBushoId = $(this).data("id");
                var xBushoCode = $("#ouenSakiBushoCode_" + xBushoId).val();
                var xBushoName = $("#ouenSakiBushoName_" + xBushoId).val();
                if (xCreatedBushoCode.indexOf(xBushoCode) === -1) {
                    $ouenSakiBusho.append($("<option>").attr("value", xBushoCode).text(xBushoName));
                    xCreatedBushoCode.push(xBushoCode);
                }
            });
            if (xCreatedBushoCode.indexOf(bushoCode) > -1) {
                $ouenSakiBusho.val(bushoCode);
            }
        }
        //部署セレクト初期化の１秒後に処理待ち画像非表示化（※暫定対応。本来はasGetOuenTrafficCostをDeferred化して、両方の完了後に処理待ち画像を非表示化する必要がある）
        window.setTimeout(aspit.closeLoadingWait, 1000);
    });
}

/**
 * 数値入力レイヤ作成処理。
 *
 * @param vIdx インデックス
 */
function asCreateInputNumberLayer(vIdx) {
    //自店交通費
    var $trafficCost = $("#displayTrafficCost");
    if ($trafficCost.length) {
        if (!aspit.bindInputNumber($trafficCost, $trafficCost, "自店交通費", 5)) {
            alert("数値入力の紐づけ失敗");
        }
        $trafficCost.attr("readonly", true);
        $trafficCost.on("focus", function () {
            $trafficCost.blur();
        });
    }
    //応援交通費
    var $ouenTrafficCost = $("input[name=displayOuenTrafficCost_" + vIdx + "]");
    if (!aspit.bindInputNumber($ouenTrafficCost, $ouenTrafficCost, "応援交通費", 5, 0, false, function () {
        $ouenTrafficCost.blur();
        isModified_insertForm = true;
    })) {
        alert("数値入力の紐づけ失敗");
    }
    $ouenTrafficCost.attr("readonly", true);
    $ouenTrafficCost.on("focus", function () {
        $ouenTrafficCost.blur();
    });
    //ｶｳﾝﾄ1～5
    for (var $i = 1; $i <= 5; $i++) {
        var $inputCount = $("input[name=count" + $i + "_" + vIdx + "]");
        var $countName = $("#countName" + $i);
        if ($countName.length) {
            if (!aspit.bindInputNumber($inputCount, $inputCount, $countName.val(), 2, 0, false, function () {
                isModified_insertForm = true;
            })) {
                alert("数値入力の紐づけ失敗");
            }
            $inputCount.attr("readonly", true);
        }
    }
    $(".input-count").on("focus", function () {
        $(".input-count").blur();
    });
}

/**
 * 応援交通費の取得処理。
 *
 * @param vIdx インデックス
 */
function asGetOuenTrafficCost(vIdx) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    //応援先店舗CDを取得する
    var $ouenSakiTenpo = $("#ouenSakiTenpo_" + vIdx);
    var ouenSakiTenpoCode = $ouenSakiTenpo.val() - 0;
    if (ouenSakiTenpoCode === 0) {
        //応援先店舗リストが空白の場合、応援交通費は0とする
        $("input[name=displayOuenTrafficCost_" + vIdx + "]").val(0);
        $("input[name=ouenTrafficCost_" + vIdx + "]").val(0);
        aspit.closeLoadingWait();
        return true;
    }
    //応援先店舗のnameのインデックスを外す
    $ouenSakiTenpo.attr("name", "ouenSakiTenpo");
    var sendArray = $("#ouenSakiTenpo_" + vIdx + ", #employee, #kigyoCode, #fcMode, #targetDate").toArray();
    var data = aspit.getFormData(null, sendArray, null);

    //Ajax呼び出し
    aspit.ajaxJSON({
        selector: "#layerLevel1Container"
        , name: "asGetOuenTrafficCost"
        , url: URL_GET_OUEN_TRAFFIC_COST
        , data: data
        , success: function (jsonData) {
            var resultMessage = jsonData["resultMessage"];
            if (resultMessage !== "") {
                //レイヤにメッセージを表示して、処理を終了する
                asShowView03Message(resultMessage);
            } else {
                //応援交通費を書き換える
                var $displayOuenTrafficCost = $("input[name=displayOuenTrafficCost_" + vIdx + "]");
                var $ouenTrafficCost = $("input[name=ouenTrafficCost_" + vIdx + "]");
                if (jsonData["ouenSakiTenpoData"]["表示用応援交通費"]) {
                    //応援交通費
                    $displayOuenTrafficCost.val(jsonData["ouenSakiTenpoData"]["表示用応援交通費"]);
                    $ouenTrafficCost.val(jsonData["ouenSakiTenpoData"]["応援交通費"]);
                    //交通費支払元
                    $("input[name=trafficCostPaymentMoto_" + vIdx + "]").val([jsonData["ouenSakiTenpoData"]["交通費支払元"]]);
                } else {
                    //設定なしの場合、初期値をセット
                    //応援交通費
                    $displayOuenTrafficCost.val(0);
                    $ouenTrafficCost.val(0);
                    //交通費支払元
                    $("input[name=trafficCostPaymentMoto_" + vIdx + "]").val([0]);
                }
            }
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //応援先店舗のnameにインデックスを付与する
            $ouenSakiTenpo.attr("name", "ouenSakiTenpo_" + vIdx);
            //応援交通費支払元ラジオボタンの表示制御
            asDisplayControlTrafficCostPaymentMoto(vIdx);
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 応援先追加ボタン押下時処理。
 *
 */
function asOnClickRowInsert() {
    //レイヤの明細の行数を取得する
    var $insertTable2 = $("#insertTable_2");
    var xIdx = $insertTable2.find("tbody").find("tr").length;
    //応援データ表示用のテンプレートをコピーする
    var $tr = $("#ouenDataTemplateTable").find("tbody").find("tr").clone();
    //交通費支払元の初期値は「応援元」とする
    $tr.find(".trafficCostPaymentMoto").val(["0"]);
    //name属性名を変更する
    asRename($tr, xIdx);
    //レイヤの明細部に行を追加する
    $insertTable2.find("tbody").append($tr);
    //レイヤの高さを増加する
    var $view03LayerContainer = $("#view03LayerContainer");
    var height = $view03LayerContainer.height();
    $view03LayerContainer.height(height + 30);

    //応援先部署リスト作成
    asCreateBushoList(xIdx);
    //応援交通費支払元ラジオボタンの表示制御
    asDisplayControlTrafficCostPaymentMoto(xIdx);
}

/**
 * name属性名変更処理。
 *
 * @param $tr 対象レコード
 * @param vIdx インデックス
 * @param vTenpoCode 応援先店舗CD（応援実績取得済みの場合のみ）
 */
function asRename($tr, vIdx, vTenpoCode) {
    var xTenpoCode = vTenpoCode > 0 ? vTenpoCode : $tr.find(".ouenSakiTenpo").val();
    $tr.find(".ouenSakiTenpo").attr({"name": "ouenSakiTenpo_" + vIdx, "id": "ouenSakiTenpo_" + vIdx});
    $tr.find(".ouenSakiBusho").attr({"name": "ouenSakiBusho_" + vIdx, "id": "ouenSakiBusho_" + vIdx});
    $tr.find(".ouenSakiBushoCode").attr({
        "name": "ouenSakiBushoCode_" + xTenpoCode,
        "id": "ouenSakiBushoCode_" + vIdx,
        "data-id": vIdx
    });
    $tr.find(".ouenSakiBushoName").attr({"name": "ouenSakiBushoName_" + xTenpoCode, "id": "ouenSakiBushoName_" + vIdx});
    $tr.find(".workStart").attr("name", "workStart_" + vIdx);
    $tr.find(".workEnd").attr("name", "workEnd_" + vIdx);
    $tr.find(".displayOuenTrafficCost").attr("name", "displayOuenTrafficCost_" + vIdx);
    $tr.find(".ouenTrafficCost").attr("name", "ouenTrafficCost_" + vIdx);
    $tr.find(".trafficCostPaymentMoto").attr("name", "trafficCostPaymentMoto_" + vIdx);
    $tr.find(".trafficCostPaymentMoto").each(function () {
        $(this).attr("id", "trafficCostPaymentMoto-" + vIdx + "-" + $(this).val());
        $(this).parent().attr("for", "trafficCostPaymentMoto-" + vIdx + "-" + $(this).val());
    });
    $tr.find(".count1").attr("name", "count1_" + vIdx);
    $tr.find(".count2").attr("name", "count2_" + vIdx);
    $tr.find(".count3").attr("name", "count3_" + vIdx);
    $tr.find(".count4").attr("name", "count4_" + vIdx);
    $tr.find(".count5").attr("name", "count5_" + vIdx);
    $tr.find(".ouenSakiTenpoDefault").attr("name", "ouenSakiTenpoDefault_" + vIdx);
    $tr.find(".ouenSakiBushoDefault").attr("name", "ouenSakiBushoDefault_" + vIdx);
    $tr.find(".ouenTrafficCostDefault").attr("name", "ouenTrafficCostDefault_" + vIdx);
    $tr.find(".trafficCostPaymentMotoDefault").attr("name", "trafficCostPaymentMotoDefault_" + vIdx);
}

/**
 * クリアボタン押下時処理。
 *
 * @param vObject
 */
function asOnClickClear(vObject) {
    vObject.find("input[type='text']").val("");
    vObject.find("input[type='radio']").val(["0"]);
    vObject.find("input[type='hidden']").val("");
    var $ouenSakiTenpo = vObject.find(".ouen-saki-tenpo").find("select");
    var $ouenSakiBusho = vObject.find(".ouen-saki-busho").find("select");
    if ($ouenSakiTenpo.length) {
        $ouenSakiBusho.empty().append($("<option>").attr("value", "0").text(""));
        $ouenSakiTenpo.find("option:first").prop("selected", true).change();
    } else {
        $ouenSakiBusho.find("option:first").prop("selected", true).change();
    }
}

/**
 * 登録ボタン押下時処理。
 *
 */
function asOnClickInsertData() {
    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);

    var allClear = false;
    var $insertTable2 = $("#insertTable_2");
    var $meisaiCount = $("#meisaiCount");
    //レイヤの明細行数を取得する
    $meisaiCount.val($insertTable2.find("tbody").find("tr").length);

    if ($(insertForm.shoriMode).val() === "insert") {
        //入力データを検証する（登録処理）
        if (!afValidateInsertForm_insert()) {
            return;
        }
        if ($insertTable2.find(".ouen-saki-tenpo > select option[value=0]:selected").size() === $meisaiCount.val() - 0) {
            //応援先店舗リストが全て空白の場合、削除扱いとする
            allClear = true;
        }
    }
    if ($(insertForm.shoriMode).val() === "delete" || allClear) {
        //入力データを検証する（削除処理）
        asValidateInsertForm_delete();
    }

    var messageCode;
    if ($(insertForm.shoriMode).val() === "insert") {
        messageCode = CODE_CONFIRM_UPDATE;
    } else {
        messageCode = CODE_CONFIRM_DELETE;
    }
    if (!confirm(getAspitMessage(messageCode))) {
        return;
    }

    //登録実行
    const xMergeData = [{name: "retryCount", value: 0}];
    asInsertData(aspit.getFormData(insertForm, xMergeData, null), 0);
}

/**
 * 登録実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vRetryCount リトライ回数
 */
function asInsertData(vData, vRetryCount) {
    vData.push({"name": "retryCount", "value": vRetryCount});
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージをクリア
    asHideView03Message();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asInsertData"
        , url: URL_INSERT
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultMessage !== "") {
                $("#view03Meisai").hide();
                asShowView03Message(json.resultMessage);
                aspit.closeLoadingWait();
            } else {
                if (json.resultCode === CODE_COMMAND_ERROR && vRetryCount < RETRY_MAX_COUNT) {
                    //リトライ
                    asInsertData(vData, vRetryCount + 1);
                } else {
                    const xMergeData = [
                        {"name": "shoriId", "value": json.shoriId}
                        ,
                        {"name": "batchId", "value": json.batchId}
                        ,
                        {"name": "updateDateTime", "value": json.requestData["updateDateTime"]}
                        ,
                        {"name": "shoriMode", "value": json.requestData["shoriMode"]}
                        ,
                        {"name": "shainKubun", "value": json.requestData["shainKubun"]}
                        ,
                        {"name": "kintaiShimeDay", "value": json["kintaiShimeDay"]}
                    ];
                    window.setTimeout(function () {
                        //2000ミリ秒後にチェック処理実行
                        const xData = aspit.getFormData(null, xMergeData, null);
                        const xParameterMap = {
                            name: "asLoadCommonFunctionKintaiBatch"
                            , url: URL_WAIT_KINTAI_COMMON_BATCH
                            , interval: 2000
                            , data: xData
                            , success: asLoadCommonFunctionKintaiBatch_success
                            , error: asLoadCommonFunctionKintaiBatch_error
                            , complete: asLoadCommonFunctionKintaiBatch_complete
                        };
                        //Batch終了確認関数
                        Aspit.prototype.waitProcessing(xParameterMap, 2000);
                    }, 2000);
                }
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowView03Message(getAspitMessage(CODE_DB_ERROR));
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
 */
function asLoadCommonFunctionKintaiBatch_success(jsonOfWait) {
    //レイヤ明細Divを非表示
    asShowView03Message(jsonOfWait.resultMessage);
    $("#view03Meisai").hide().then(aspit.closeLoadingWait());
    aspit.log(jsonOfWait, "asLoadCommonFunctionKintaiBatch_success");
}

/**
 * asLoadCommonFunctionKintaiBatchのエラー時処理。
 *
 * @param jsonOfWait
 */
function asLoadCommonFunctionKintaiBatch_error(jsonOfWait) {
    //レイヤ明細Divを非表示
    asShowView03Message(jsonOfWait.resultMessage);
    $("#view03Meisai").hide().then(aspit.closeLoadingWait());
    aspit.log(jsonOfWait, "asLoadCommonFunctionKintaiBatch_error");
}

/**
 * asLoadCommonFunctionKintaiBatchの完了時処理。
 *
 * @param jsonOfWait
 */
function asLoadCommonFunctionKintaiBatch_complete(jsonOfWait) {
    aspit.log(jsonOfWait, "asLoadCommonFunctionKintaiBatch_complete");
}

/**
 * 検索条件（月度/日付）の変更時処理。
 *
 */
function asChangeSearchConditions() {
    var $targetGetsudoArea = $("#targetGetsudo");
    var $targetDateArea = $("#targetDate");
    var $targetDateFromToArea = $("#targetDateFromTo");
    switch ($(searchForm.searchConditions).filter(":checked").val()) {
        case "1":
            //月度
            $targetGetsudoArea.show();
            $targetDateArea.hide();
            break;
        case "2":
            //日付
            $targetGetsudoArea.hide();
            $targetDateArea.show();
            break;
    }
    $targetDateFromToArea.hide();
}

/**
 * エラーデータのみ表示チェックボックスの変更時処理。
 *
 */
function asChangeShowErrorDataOnly() {
    var $targetGetsudoArea = $("#targetGetsudo");
    var $targetDateArea = $("#targetDate");
    var $targetDateFromToArea = $("#targetDateFromTo");
    var $searchConditionsArea = $("#searchConditions");
    var $employeeArea = $("#employee");
    switch ($(searchForm.showErrorDataOnly).filter(":checked").size()) {
        case 0:
            //チェックOFF
            asChangeSearchConditions();
            $searchConditionsArea.show();
            $employeeArea.show();
            $(searchForm.errorData).prop("disabled", true);
            break;
        case 1:
            //チェックON
            $targetGetsudoArea.hide();
            $targetDateArea.hide();
            $targetDateFromToArea.show();
            $searchConditionsArea.hide();
            $employeeArea.hide();
            $(searchForm.errorData).prop("disabled", false);
            asChangeErrorData();
            break;
    }
}

/**
 * 応援先部署不明エラーデータ（含む/含まない）の変更時処理。
 *
 */
function asChangeErrorData() {
    var $targetGetsudoArea = $("#targetGetsudo");
    var $targetDateArea = $("#targetDate");
    var $targetDateFromToArea = $("#targetDateFromTo");
    switch ($(searchForm.errorData).filter(":checked").val()) {
        case "1":
            //含む
            $targetDateFromToArea.show();
            break;
        case "2":
            //含まない
            $targetDateFromToArea.hide();
            break;
    }
    $targetGetsudoArea.hide();
    $targetDateArea.hide();
}

/**
 * 応援交通費支払元ラジオボタンの表示制御。
 *
 * @param vIdx インデックス
 */
function asDisplayControlTrafficCostPaymentMoto(vIdx) {
    //応援先店舗CDを取得する
    var ouenSakiTenpoCode = $("#ouenSakiTenpo_" + vIdx).val() - 0;
    //応援元店舗CDを取得する
    var ouenMotoTenpoCode = $("#ouenMotoTenpo").val() - 0;
    var $trafficCostPaymentMoto = $("input[name=trafficCostPaymentMoto_" + vIdx + "]");
    if (ouenSakiTenpoCode === 0) {
        //応援先店舗リストが空白の場合、「応援元」をセットし、非活性にする
        $trafficCostPaymentMoto.val(["0"]).prop("disabled", true);
    } else {
        if (ouenSakiTenpoCode === ouenMotoTenpoCode) {
            //「応援元」をセットし、非活性にする
            $trafficCostPaymentMoto.val(["0"]).prop("disabled", true);
        } else {
            //活性にする
            $trafficCostPaymentMoto.prop("disabled", false);
        }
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
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowView03Message(vMessage) {
    $("#view03MessageText").html(aspit.lfToBr(vMessage));
    $("#view03MessageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 */
function asHideView03Message() {
    $("#view03MessageText").empty();
    $("#view03MessageContainer").addClass("display-none");
}
