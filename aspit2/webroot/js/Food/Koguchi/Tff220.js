/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_GET_SEARCH_CRITERIA: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_UPDATE_SIMULATOR_DATA: false */
/*global URL_DELETE_SIMULATOR_WORK_DATA: false */
/*global URL_UPDATE_YOSAN: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。

/**
 * 「売上予算シミュレータ」画面用JavaScriptファイル
 *
 * @version Rev 20.1.7   No.19_016 売上予算シミュレーションの開発 新規作成 by 松尾
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} protoCodeFrom
 * @property {Object} protoCodeTo
 * @property {Object} protoCodeList
 * @property {Object} protoCodeMethod
 * @property {Object} pageLimit
 */

//DateObj
//編集フラグ
var isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
var dfd_tenpoPkey;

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
        //TODO: エラー画面で必要な処理がある場合ここに実装が必要です。
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandGotoTff150":
                //画面遷移（コマンドリスト）
                asOnClick_gotoTff150();
                break;
            case "commandUpdateSimulatorData":
                //一時保存（コマンドリスト）
                asOnClick_updateSimulatorData();
                break;
            case "commandUpdateYosan":
                //予算確定（コマンドリスト）
                asOnClick_updateYosan();
                break;
            case "buttonOpenWindowTar200":
                //ポップアップ
                asOnClick_openWindowTar200();
                break;
            case "buttonOpenWindowTar210":
                //ポップアップ
                asOnClick_openWindowTar210();
                break;
            case "buttonOpenWindowTar150":
                //ポップアップ
                asOnClick_openWindowTar150();
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                aspit.toggleSearchBlock();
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
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * TODO: 動作確認のためのダミーボタン用・後で消してください
     */
    $("#dummy_loadMeisai").click(function () {
        asOnClick_loadMeisai();
    });
    $("#dummy_gotoTff150").click(function () {
        asOnClick_gotoTff150();
    });
    $("#dummy_openWindowTar200").click(function () {
        asOnClick_openWindowTar200();
    });
    $("#dummy_openWindowTar210").click(function () {
        asOnClick_openWindowTar210();
    });
    $("#dummy_openWindowTar150").click(function () {
        asOnClick_openWindowTar150();
    });


    /*--------------------
     * DateObj取得
     */
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    if ($("#tenpoPkey").length > 0) {
        //店舗セレクト用
        var tenpoCriteriaFactory = function () {
            return {"kigyoCode": 0};
        };
        dfd_tenpoPkey = aspit.createSelectboxDeferred("tenpo", "#tenpoPkey", "pkey", "name", tenpoCriteriaFactory, "0", false, []);
        //検索レイヤ表示用
        aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpoPkey", "pkey", "name", tenpoCriteriaFactory);
    } else {
        dfd_tenpoPkey = aspit.createDummyDeferred();
    }
    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#tenpoPkey", asChangeTenpoPkey);
    $(document).on("change", "#yosanCalculateYM_Y,#yosanCalculateYM_M,#targetGetsudoFrom,#targetGetsudoRange", asChangeTargetGetsudo);
    $(document).on("change", "input[name='viewPersonalCostTable']", function () {
        $("input[name='personalCostInputType']").prop("disabled", $("input[name='viewPersonalCostTable']:checked").val() === "0")
    });

    /*--------------------
     * 明細部イベント割り当て
     */
    //日別シミュレータヘッダ固定
    $(window).scroll(function () {
        var $xDetailTable = $("#dateDataTable");
        if ($xDetailTable.length > 0) {
            var xDetailTableTop = $xDetailTable.offset().top - 90;
            if (jQuery(window).scrollTop() > xDetailTableTop) {
                $("#dateDataTableHeaderContainer").removeClass("display-none");
            } else {
                $("#dateDataTableHeaderContainer").addClass("display-none");
            }
        }
    });
    //三角形開閉ボタン
    $(document).on("click", "table.detail-table .toggle-triangle-icon", function () {
        asOnClick_DetailTableToggleButton($(this));
    });
    //入力項目切替
    $(document).on("change", "table.detail-table input.radio-input-type", function () {
        asOnChange_InputTypeRadioButton($(this));
    });
    //シミュレータ採用ボタン
    $(document).on("click", "table.detail-table div.using-button", function () {
        asOnClick_UsingSimulatorButton($(this));
    });
    //固定ヘッダのラジオボタンと値連動
    $(document).on("change", "#dateDataTableFixed input.radio-input-type", function () {
        $("#dateDataTable input.radio-input-type").val([$(this).filter(":checked").val()]);
    });
    $(document).on("change", "#dateDataTable input.radio-input-type", function () {
        $("#dateDataTableFixed input.radio-input-type").val([$(this).filter(":checked").val()]);
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", function () {
        isModified_meisaiForm = true;
    });

    return true;
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書き★
 *
 * @param {boolean} vResetFlg リセット時のみtrue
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
    //表示制御
    aspit.toggleSearchBlock(true);

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandGotoTff150,#commandOpenWindowTar200,#commandDummy").removeClass("display-none");
    }
    //セレクトボックス初期化処理（処理待ち画像の非表示化は店舗チェンジイベントに任せる。）
    $("#tenpoPkey").empty();
    dfd_tenpoPkey()
        .done(function () {
            asChangeTenpoPkey();
        })
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            aspit.closeLoadingWait();
        });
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "売上予算シミュレータ"))) {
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
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数（検索条件画面）

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param {string} vMessage 指定メッセージ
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
 * 実績参照期間のラベル表示を変更する。
 */
function asChangeTargetGetsudo() {
    var xLabel;
    var xFromMoment = moment(aspit.getNengetsuByPrefix("yosanCalculateYM"), "YYYY/MM");
    xLabel = xFromMoment.add("months", -$("#targetGetsudoFrom").val()).format("YYYY年MM月度");
    xLabel += " ～ ";
    var xToMoment = moment(xFromMoment.format("YYYY/MM"), "YYYY/MM");
    xLabel += xToMoment.add("months", $("#targetGetsudoRange").val()).format("YYYY年MM月度");
    $("#spanTargetGetsudoRange").text(xLabel);
}

//endregion

//region getSearchCriteria用の関数（検索画面）

/**
 * 店舗セレクタ変更時処理。
 */
function asChangeTenpoPkey() {
    var xTenpoPkey = $("#tenpoPkey").val();
    var xMergeData = [
        {"name": "kigyoCode", "value": parseInt(xTenpoPkey.substr(0, 8), 10)},
        {"name": "tenpoCode", "value": parseInt(xTenpoPkey.substr(8, 4), 10)}
    ];
    as_GetSearchCriteria(aspit.getFormData(null, xMergeData, null));
}

/**
 * 検索条件取得処理。
 *
 * @param {object} vData 送信データ配列
 */
function as_GetSearchCriteria(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asChangeTenpoPkey"
        , url: URL_GET_SEARCH_CRITERIA
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                asSetSearchCriteria(json.searchCriteria);
            } else {
                asShowMainMessage(json.resultMessage);
                aspit.closeLoadingWait();
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 取得した検索条件を画面にセットする。
 *
 * @param {object} vCriteria    取得した検索条件
 */
function asSetSearchCriteria(vCriteria) {
    if (vCriteria["targetGetsudoFrom"]) {
        //検索条件が保存されていた場合のみ
        $("#targetGetsudoFrom").val(vCriteria["targetGetsudoFrom"]);
        $("#targetGetsudoRange").val(vCriteria["targetGetsudoRange"]);
        $("#outputMonthYosanDirectInput").prop("checked", vCriteria["outputMonthYosanDirectInput"] === "1");
        $("#outputByDayOfWeek").prop("checked", vCriteria["outputByDayOfWeek"] === "1");
        $("#outputByWeekdayAndHoliday").prop("checked", vCriteria["outputByWeekdayAndHoliday"] === "1");
        $("#outputByDate").prop("checked", vCriteria["outputByDate"] === "1");
        $("input[name='viewPersonalCostTable']").val([vCriteria["viewPersonalCostTable"]]);
        $("input[name='personalCostInputType']").val([vCriteria["personalCostInputType"]]);
        $("#hasuShoriDigitKubun").val(vCriteria["hasuShoriDigitKubun"]);
        $("input[name='hasuShoriMethodKubun']").val([vCriteria["hasuShoriMethodKubun"]]);
    }
    $("#targetGetsudoRange,input[name='viewPersonalCostTable']").trigger("change");
    aspit.closeLoadingWait();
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

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //コード：コードチェック(最大8桁)・大小比較チェック
    var protoCodeMethod = $(searchForm.protoCodeMethod).filter(":checked").val();
    var $protoCodeFrom = $(searchForm.protoCodeFrom);
    var $protoCodeTo = $(searchForm.protoCodeTo);
    var $protoCodeList = $(searchForm.protoCodeList);
    switch (protoCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($protoCodeFrom, "コード", 8)) {
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.validateNumericCode1($protoCodeFrom, "コード", 8)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($protoCodeFrom, "コード(開始)", 8)) {
                return false;
            }
            if (!aspit.validateNumericCode1($protoCodeTo, "コード(終了)", 8)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($protoCodeFrom, $protoCodeTo, "コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            var protoCodeList = aspit.zenkakuToHankaku($protoCodeList.val());
            var xArray = protoCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $protoCodeList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (var xIdx = 0; xIdx < xArray.length; xIdx++) {
                var xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "コード"));
                        aspit.setFocus($protoCodeList);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, name, 1));
                        aspit.setFocus($protoCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 8)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "半角8文字"));
                        aspit.setFocus($protoCodeList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 200) {
                alert("200件まで指定可能です");
                aspit.setFocus($protoCodeList);
                return false;
            }
            $protoCodeList.val(xArray.join("\n"));
            break;
    }
    var $protoName = $("#protoName");
    if ($protoName.length) {
        //名称：最大長チェック(最大30桁)
        if (!aspit.validateMaxLength($protoName, "名称", 30)) {
            return false;
        }
    }
    //チェックOK
    return true;
}

/**
 * 三角形開閉ボタン押下時処理。
 *
 * @param {Object} $vThisObject       押下したボタン要素
 */
function asOnClick_DetailTableToggleButton($vThisObject) {
    var xPrefix = $vThisObject.parent().data("prefix");

    var $xTarget;
    if ($vThisObject.parent().data("isFixed")) {
        $xTarget = $($vThisObject.parent().data("targetTableId")).children("thead.simulator-detail-table, tbody.simulator-detail-table");
    } else {
        $xTarget = $vThisObject.parents("table").children("thead.simulator-detail-table, tbody.simulator-detail-table");
    }

    if ($vThisObject.hasClass("toggle-triangle-icon-on")) {
        $("#" + xPrefix + "_on").addClass("display-none");
        $("#" + xPrefix + "_off").removeClass("display-none");
        if ($vThisObject.parent().data("isFixed")) {
            $("#" + xPrefix + "_fixed_on").addClass("display-none");
            $("#" + xPrefix + "_fixed_off").removeClass("display-none");
        }
        $xTarget.removeClass("display-none");
    } else {
        $("#" + xPrefix + "_on").removeClass("display-none");
        $("#" + xPrefix + "_off").addClass("display-none");
        if ($vThisObject.parent().data("isFixed")) {
            $("#" + xPrefix + "_fixed_on").removeClass("display-none");
            $("#" + xPrefix + "_fixed_off").addClass("display-none");
        }
        $xTarget.addClass("display-none");
    }
}

/**
 * 入力項目ラジオボタン変更時処理。
 *
 * @param {Object} $vThisObject       押下したボタン要素
 */
function asOnChange_InputTypeRadioButton($vThisObject) {
    var xInputType = $("input[name=" + $vThisObject.prop("name") + "]:checked").val();
    var $xInputCustomerCount = $vThisObject.parents("table").find("tbody tr td div.input-customer-count");
    var $xLabelCustomerCount = $vThisObject.parents("table").find("tbody tr td div.label-customer-count");
    var $xInputCustomerTanka = $vThisObject.parents("table").find("tbody tr td div.input-customer-tanka");
    var $xLabelCustomerTanka = $vThisObject.parents("table").find("tbody tr td div.label-customer-tanka");
    var $xInputKingaku = $vThisObject.parents("table").find("tbody tr td div.input-kingaku");
    var $xLabelKingaku = $vThisObject.parents("table").find("tbody tr td div.label-kingaku");
    switch (xInputType) {
        case "1":
            $xInputCustomerCount.removeClass("display-none");
            $xLabelCustomerCount.addClass("display-none");
            $xInputCustomerTanka.addClass("display-none");
            $xLabelCustomerTanka.removeClass("display-none");
            $xInputKingaku.removeClass("display-none");
            $xLabelKingaku.addClass("display-none");
            break;
        case "2":
            $xInputCustomerCount.addClass("display-none");
            $xLabelCustomerCount.removeClass("display-none");
            $xInputCustomerTanka.removeClass("display-none");
            $xLabelCustomerTanka.addClass("display-none");
            $xInputKingaku.removeClass("display-none");
            $xLabelKingaku.addClass("display-none");
            break;
        default:
            $xInputCustomerCount.removeClass("display-none");
            $xLabelCustomerCount.addClass("display-none");
            $xInputCustomerTanka.removeClass("display-none");
            $xLabelCustomerTanka.addClass("display-none");
            $xInputKingaku.addClass("display-none");
            $xLabelKingaku.removeClass("display-none");
    }
}

/**
 * シミュレータ採用ボタン押下時処理。
 *
 * @param {Object} $vThisObject       押下したボタン要素
 */
function asOnClick_UsingSimulatorButton($vThisObject) {
    var $xUsingSimulatorName = $("#usingSimulatorName");
    var xCurrentSimulatorTableId = "#" + $xUsingSimulatorName.val() + "DataTable";
    var xNewSimulatorName = $vThisObject.prop("id").replace("Using", "").replace("Fixed", "");
    var xNewSimulatorTableId = "#" + xNewSimulatorName + "DataTable";
    var $xCurrentUsingSimulator = $(xCurrentSimulatorTableId + " thead tr td div.table-title," + xCurrentSimulatorTableId + "Fixed thead tr td div.table-title");
    var $xNewUsingSimulator = $(xNewSimulatorTableId + " thead tr td div.table-title," + xNewSimulatorTableId + "Fixed thead tr td div.table-title");
    $xCurrentUsingSimulator.removeClass("using-simulator");
    $xCurrentUsingSimulator.children("span.using-label").addClass("display-none");
    $xNewUsingSimulator.addClass("using-simulator");
    $xNewUsingSimulator.children("span.using-label").removeClass("display-none");
    $xUsingSimulatorName.val(xNewSimulatorName);
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisai_loadMeisai() {
    var $obj;
    var detailCount = $("#detailCount").val() - 0;
    var xIdx;
    for (xIdx = 0; xIdx < detailCount; xIdx++) {
        //名称：最大長チェック(最大30桁)
        $obj = $("#name_" + xIdx);
        if (!aspit.validateMaxLength($obj, "名称", 30)) {
            return false;
        }

        //数量：数値チェック(整数8桁・最小値・最大値)
        $obj = $("#amount_" + xIdx);
        if (!aspit.validateNotEmpty($obj, "数量")) {
            return false;
        }
        if (!aspit.validateNumeric($obj, "数量", 8, 0, minAmount, maxAmount)) {
            return false;
        }

        //倍率：数値チェック(整数4桁,小数3桁)
        $obj = $("#rate_" + xIdx);
        if (!aspit.validateNotEmpty($obj, "倍率")) {
            return false;
        }
        if (!aspit.validateNumeric($obj, "倍率", 4, 3)) {
            return false;
        }

        //ファイル名：最大長チェック(最大100桁)
        $obj = $("#fileName_" + xIdx);
        if (!aspit.validateFileName($obj, "ファイル名", 100)) {
            return false;
        }
    }

    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param {Object} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateSimulatorData,#commandUpdateYosan").addClass("display-none");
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
            //明細部について、テキストボックス or ラベル表示の制御
            asToggleTextBoxOrLabelForDetailTable();
            //三角形開閉ボタンの表示制御
            $("table.detail-table .toggle-triangle-icon-off").removeClass("display-none");
            //入力項目の表示制御
            $("input.radio-input-type").each(function () {
                asOnChange_InputTypeRadioButton($(this));
            });
            //TODO：採用中シミュレータの初期化（DB値からの値？）
            $("usingSimulator").val("monthYosanDirectInput");   //TODO：仮置き
            asOnClick_UsingSimulatorButton($("#monthYosanDirectInputUsing"));
            //明細Divを表示
            $("#resultContainer").show();
            //コマンドボタンを表示
            $("#commandUpdateSimulatorData,#commandUpdateYosan").removeClass("display-none");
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
 * 明細部のテキストボックス/ラベル表示制御
 */
function asToggleTextBoxOrLabelForDetailTable() {
    //TODO：ラジオボタンの選択による表示切替
    //客数
    $("table.detail-table tr td div.input-customer-count").removeClass("display-none");
    $("table.detail-table tr td div.label-customer-count").addClass("display-none");
    //客単価
    $("table.detail-table tr td div.input-customer-tanka").addClass("display-none");
    $("table.detail-table tr td div.label-customer-tanka").removeClass("display-none");
    //金額
    $("table.detail-table tr td div.input-kingaku").removeClass("display-none");
    $("table.detail-table tr td div.label-kingaku").addClass("display-none");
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
    aspit.toggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region updateSimulatorData用の関数（シミュレータ結果更新処理）

/**
 * updateSimulatorDataボタン押下時処理。
 */
function asOnClick_updateSimulatorData() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateSimulatorData()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    as_updateSimulatorData(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateSimulatorData() {
    if (!afValidateMeisai_loadMeisai()) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param {Object} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateSimulatorData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateSimulatorData,#commandUpdateYosan").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateSimulatorData"
        , url: URL_UPDATE_SIMULATOR_DATA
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
            aspit.toggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region deleteSimulatorWorkData用の関数（シミュレータ結果ワーク削除処理）

/**
 * deleteSimulatorWorkDataボタン押下時処理。
 */
function asOnClick_deleteSimulatorWorkData() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 入力内容を検証する
    //if (!afValidate_deleteSimulatorWorkData()) {
    //    return;
    //}
    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    isModified_meisaiForm = false;

    //削除実行
    //TODO: ここで指定するフォームは削除対象データを含むフォームの為、本来は「meisaiForm」等
    as_deleteSimulatorWorkData(aspit.getFormData(searchForm, null, null));
}

/**
 * 削除実行処理。
 *
 * @param {Object} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteSimulatorWorkData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteSimulatorWorkData"
        , url: URL_DELETE_SIMULATOR_WORK_DATA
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
            aspit.toggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region updateYosan用の関数（予算確定処理）

/**
 * updateYosanボタン押下時処理。
 */
function asOnClick_updateYosan() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateYosan()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    as_updateYosan(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateYosan() {
    if (!afValidateMeisai_loadMeisai()) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param {Object} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateYosan(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateSimulatorData,#commandUpdateYosan").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateYosan"
        , url: URL_UPDATE_YOSAN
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
            aspit.toggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region gotoTff150用の関数（売上経費予算入力（TFF160）への画面遷移）

/**
 * gotoTff150ボタン押下時処理。
 */
function asOnClick_gotoTff150() {
    if (afConfirmForPageClosing()) {
        gotoTff150Form.submit();
    }
}

//endregion

//region openWindowTar200用の関数（予算実績表（曜日別）(TAR200)へのポップアップ）

// ポップアップウィンドウ
var windowTar200;

/**
 * openWindowTar200ボタン押下時処理。
 */
function asOnClick_openWindowTar200() {
    if (windowTar200 != null && !windowTar200.closed) {
        windowTar200.close();
    }
    windowTar200 = aspit.openWindow("", "windowTar200", 1100, 600);

    openWindowTar200Form.submit();
}

//endregion

//region openWindowTar210用の関数（予算実績表（月別）(TAR210)へのポップアップ）

// ポップアップウィンドウ
var windowTar210;

/**
 * openWindowTar210ボタン押下時処理。
 */
function asOnClick_openWindowTar210() {
    if (windowTar210 != null && !windowTar210.closed) {
        windowTar210.close();
    }
    windowTar210 = aspit.openWindow("", "windowTar210", 1100, 600);

    openWindowTar210Form.submit();
}

//endregion

//region openWindowTar150用の関数（客層別売上(TAR150)へのポップアップ）

// ポップアップウィンドウ
var windowTar150;

/**
 * openWindowTar150ボタン押下時処理。
 */
function asOnClick_openWindowTar150() {
    if (windowTar150 != null && !windowTar150.closed) {
        windowTar150.close();
    }
    windowTar150 = aspit.openWindow("", "windowTar150", 1100, 600);

    openWindowTar150Form.submit();
}

//endregion
