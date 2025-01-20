/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global pageMoveToTbf010Form: false */
/*global pageMoveToTbf011Form: false */
/*global pageMoveToTbf050Form: false */
/*global pageMoveToTbf051Form: false */
/*global URL_LOAD_VIEW02: false */
/*global URL_LOAD_VIEW03: false */
/*global URL_INSERT_VIEW02_SHIME: false */
/*global URL_UPDATE_VIEW02_CHECK_CANCEL: false */
/*global URL_LOAD_CHECK_VIEW03: false */
/*global URL_INSERT_VIEW03: false */
/*global URL_UPDATE_CHECK_VIEW03: false */
/*global INITIALIZE_SEARCH_FLAG: false */
/*global RETURN_KIGYO_CODE: false */

/**
 * 「勤怠締」画面用JavaScriptファイル
 *
 * @version Rev 18.6.22  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 * @version Rev 21.7.29  No.243 勤怠シフトアプリの開発 by 吉村
 * @version Rev 22.10.5 V2A9-317 勤怠締めの改修2件 by 大隈、村山
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} shoriKubun
 * @property {Object} shimeTani
 */

/**
 * 明細出力フォームの要素定義
 *
 * @typedef {Object} meisaiForm
 */

/**
 * 勤怠データ再計算フォームの要素定義
 *
 * @typedef {Object} reCalculationForm
 */

/**
 * 応援入力遷移用フォームの要素定義
 *
 * @typedef {Object} pageMoveToTbf010Form
 * @property {Object} targetDateFrom
 * @property {Object} targetDateTo
 * @property {Object} kigyoCode
 */

/**
 * 応援入力(ｼﾞｰ)遷移用フォームの要素定義
 *
 * @typedef {Object} pageMoveToTbf011Form
 * @property {Object} targetDateFrom
 * @property {Object} targetDateTo
 * @property {Object} kigyoCode
 */

/**
 * 勤怠入力遷移用フォームの要素定義
 *
 * @typedef {Object} pageMoveToTbf050Form
 * @property {Object} targetDateFrom
 * @property {Object} targetDateTo
 * @property {Object} kigyoCode
 * @property {Object} unknown
 */

/**
 * 勤怠入力(ｼﾞｰ)遷移用フォームの要素定義
 *
 * @typedef {Object} pageMoveToTbf051Form
 * @property {Object} targetDateFrom
 * @property {Object} targetDateTo
 * @property {Object} kigyoCode
 * @property {Object} unknown
 */

//DateObj
//セレクトボックス用のDeferredインタフェース
var dfd_kigyoCode;

//定数
//再表示インターバル
var INTERVAL_NORMAL = 5000;    //通常
var INTERVAL_IMMEDIATE = 1000; //勤怠データ再計算の実行直後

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
            case "commandReCalculate":
                //勤怠データ再計算（コマンドリスト）
                asOnClickReCalculate();
                break;
            case "commandShime":
                //締実行（コマンドリスト）
                asOnClickShime("0");
                break;
            case "commandShimeCancel":
                //締実行(解除)（コマンドリスト）
                asOnClickShime("1");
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
                asOnClickSearchExecute();
                break;
            case "actionExecute":
                //実行（勤怠データ再計算レイヤ）
                asOnClickReCalculateExecute();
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
    if ($("#fcmode").val() === "1") {
        //Deferredの初期値を設定
        var xKigyoCode = "0";
        if (INITIALIZE_SEARCH_FLAG) {
            xKigyoCode = RETURN_KIGYO_CODE;
        }

        var $kigyoCode = $("#kigyoCode");
        //企業セレクト用
        if ($kigyoCode.length) {
            var kigyoCriteriaFactory = function () {
                return {};
            };
            dfd_kigyoCode = aspit.createSelectboxDeferred("kigyo", "#kigyoCode", "code", "name", kigyoCriteriaFactory, xKigyoCode, false, [{
                value: "0",
                text: "全ての企業"
            }]);
        }
    }

    /*--------------------
     * 検索レイヤ表示用
     */

    /*--------------------
     * 検索フォームイベント割り当て
     */

    //検索フォーム：処理区分
    $(document).on("change", "#searchForm input[name=shoriKubun]", asChangeShoriKubun);
    //検索フォーム：締単位
    $(document).on("change", "#searchForm input[name=shimeTani]", asChangeShimeTani);
    //検索フォーム：企業名
    $(document).on("change", "#kigyoCode", function () {
        asChangeKigyoCode();
    });

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細レイヤフォーム：解除ボタン
    $(document).on("click", ".tenpoCancel-button", function () {
        var xIdx = this.id.split("_")[1];
        asOnClickCheckCancel("0", xIdx);
    });
    //明細フォーム：社員解除ボタン
    $(document).on("click", ".shainCancel-button", function () {
        var xIdx = this.id.split("_")[1];
        asOnClickCheckCancel("1", xIdx);
    });
    //明細レイヤフォーム：PA解除ボタン
    $(document).on("click", ".paCancel-button", function () {
        var xIdx = this.id.split("_")[1];
        asOnClickCheckCancel("2", xIdx);
    });
    //明細部：応援入力リンク
    $(document).on("click", ".linkToTBF010", function () {
        if ($(this).find("input[name=hidShainKubun]").val() === "0") {
            $(pageMoveToTbf010Form.targetDateFrom).val($(this).find("input[name=hidShimeDateFrom]").val());
            $(pageMoveToTbf010Form.targetDateTo).val($(this).find("input[name=hidShimeDateTo]").val());
        } else {
            $(pageMoveToTbf010Form.targetDateFrom).val($(this).find("input[name=hidShimeDatePaFrom]").val());
            $(pageMoveToTbf010Form.targetDateTo).val($(this).find("input[name=hidShimeDatePaTo]").val());
        }
        $(pageMoveToTbf010Form.kigyoCode).val($(this).find("input[name=hidKigyoCode]").val());
        pageMoveToTbf010Form.submit();
    });
    //明細部：応援入力(ｼﾞｰ)リンク
    $(document).on("click", ".linkToTBF011", function () {
        if ($(this).find("input[name=hidShainKubun]").val() === "0") {
            $(pageMoveToTbf011Form.targetDateFrom).val($(this).find("input[name=hidShimeDateFrom]").val());
            $(pageMoveToTbf011Form.targetDateTo).val($(this).find("input[name=hidShimeDateTo]").val());
        } else {
            $(pageMoveToTbf011Form.targetDateFrom).val($(this).find("input[name=hidShimeDatePaFrom]").val());
            $(pageMoveToTbf011Form.targetDateTo).val($(this).find("input[name=hidShimeDatePaTo]").val());
        }
        $(pageMoveToTbf011Form.kigyoCode).val($(this).find("input[name=hidKigyoCode]").val());
        pageMoveToTbf011Form.submit();
    });
    //明細部：勤怠入力リンク
    $(document).on("click", ".linkToTBF050", function () {
        if ($(this).find("input[name=hidShainKubun]").val() === "0") {
            $(pageMoveToTbf050Form.targetDateFrom).val($(this).find("input[name=hidShimeDateFrom]").val());
            $(pageMoveToTbf050Form.targetDateTo).val($(this).find("input[name=hidShimeDateTo]").val());
        } else {
            $(pageMoveToTbf050Form.targetDateFrom).val($(this).find("input[name=hidShimeDatePaFrom]").val());
            $(pageMoveToTbf050Form.targetDateTo).val($(this).find("input[name=hidShimeDatePaTo]").val());
        }
        $(pageMoveToTbf050Form.kigyoCode).val($(this).find("input[name=hidKigyoCode]").val());
        $(pageMoveToTbf050Form.unknown).val($(this).find("input[name=hidUnknown]").val());
        pageMoveToTbf050Form.submit();
    });
    //明細部：勤怠入力(ｼﾞｰ)リンク
    $(document).on("click", ".linkToTBF051", function () {
        if ($(this).find("input[name=hidShainKubun]").val() === "0") {
            $(pageMoveToTbf051Form.targetDateFrom).val($(this).find("input[name=hidShimeDateFrom]").val());
            $(pageMoveToTbf051Form.targetDateTo).val($(this).find("input[name=hidShimeDateTo]").val());
        } else {
            $(pageMoveToTbf051Form.targetDateFrom).val($(this).find("input[name=hidShimeDatePaFrom]").val());
            $(pageMoveToTbf051Form.targetDateTo).val($(this).find("input[name=hidShimeDatePaTo]").val());
        }
        $(pageMoveToTbf051Form.kigyoCode).val($(this).find("input[name=hidKigyoCode]").val());
        $(pageMoveToTbf050Form.unknown).val($(this).find("input[name=hidUnknown]").val());
        pageMoveToTbf051Form.submit();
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
    var $fcmode = $("#fcmode");

    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }
    //表示制御
    asToggleSearchBlock(true);
    asChangeShoriKubun();
    asChangeShimeTani();
    asChangeKigyoCode();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandShowLayer").removeClass("display-none");
        $("#commandReCalculate").removeClass("display-none");
    }

    if ($fcmode.val() === "1") {
        //セレクトボックスクリア
        $("#kigyoCode").empty();
        //セレクトボックス初期化処理
        if (dfd_kigyoCode) {
            //企業初期化
            //->処理待ち画像非表示化
            dfd_kigyoCode()
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                })
                .always(function () {
                    if (INITIALIZE_SEARCH_FLAG && !vResetFlg) {
                        //初期検索処理
                        asOnClickSearchExecute();
                    } else {
                        //初期処理終わり
                        aspit.closeLoadingWait();
                    }
                });
        }
    } else {
        if (INITIALIZE_SEARCH_FLAG && !vResetFlg) {
            //初期検索処理
            asOnClickSearchExecute();
        } else {
            //初期処理終わり
            aspit.closeLoadingWait();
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

    //検索実行
    asSearchMeisai(aspit.getFormData(searchForm, null, null));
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
    $("#commandShime, #commandShimeCancel").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "asSearchMeisai"
        , url: URL_LOAD_VIEW02
        , data: vData
        , success: function () {
            asSearchMeisai_success();
            var xShoriFlg = false;
            for (var xIdx = 0; xIdx < $("#hidKigyoSettingCount").val() - 0; xIdx++) {
                if ($("#hidShoriFlg_" + xIdx).val() - 0 > 0 || $("#hidShoriFlgPa_" + xIdx).val() - 0 > 0) {
                    xShoriFlg = true;
                    break;
                }
            }
            if (xShoriFlg === true) {
                $("#actionSearch").addClass("display-none");
                $("#commandReCalculate").addClass("display-none");
                window.setTimeout(function () {
                    asSearchMeisai(vData);
                }, INTERVAL_NORMAL);
            } else {
                $("#actionSearch").removeClass("display-none");
                $("#commandReCalculate").removeClass("display-none");
            }
        }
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
            asSetShimeDis($(searchForm.shoriKubun).filter(":checked").val());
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

    //研修者存在判断＆未承認存在判断
    var xCount = $("#hidKigyoSettingCount").val() - 0;
    var xExistTraining = false;
    var xExistNotApproved = false;
    let xExistIsanPersonalCost = false;
    for (var xIdx = 0; xIdx < xCount; xIdx++) {
        if ($("#hidTrainingExistMeisaiFlgShain_" + xIdx).val() === "1") {
            xExistTraining = true;
        }
        if ($("#hidTrainingExistMeisaiFlgPa_" + xIdx).val() === "1") {
            xExistTraining = true;
        }
        if ($("#hidNotApprovedExistMeisaiFlgShain_" + xIdx).val() === "1") {
            xExistNotApproved = true;
        }
        if ($("#hidNotApprovedExistMeisaiFlgPa_" + xIdx).val() === "1") {
            xExistNotApproved = true;
        }
        if ($("#hidIsanPersonalCostExistMeisaiFlgShain_" + xIdx).val() === "1") {
            xExistIsanPersonalCost = true;
        }
        if ($("#hidIsanPersonalCostExistMeisaiFlgPa_" + xIdx).val() === "1") {
            xExistIsanPersonalCost = true;
        }
        if (xExistTraining && xExistNotApproved && xExistIsanPersonalCost) {
            break;
        }
    }
    // 研修者存在時の警告文表示
    if (xExistTraining) {
        $("#trainingExistMessage").text($("#hidTargetYm").val() + "月度の従業員に研修者が存在します。研修者一覧を確認してください。");
    } else {
        $("#trainingExistMessage").text("");
    }
    // 未承認存在時の警告文表示
    if (xExistNotApproved) {
        $("#notApprovedExistMessage").text($("#hidTargetYm").val() + "月度に未承認の勤怠データが存在します。勤怠承認を確認してください。");
    } else {
        $("#notApprovedExistMessage").text("");
    }
    // 違算人件費/再計算対象存在時の警告文表示
    if (xExistIsanPersonalCost) {
        $("#isanPersonalCostExistMessage").text($("#hidTargetYm").val() + "月度の従業員に人件費再計算対象のデータが存在します。「違算人件費チェック／再計算」を確認してください。");
    } else {
        $("#isanPersonalCostExistMessage").text("");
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
 * 勤怠データ再計算ボタン押下時処理。
 *
 */
function asOnClickReCalculate() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //処理中データ存在チェック
    asCheckPreOpenView03Layer(aspit.getFormData(searchForm, null, null));
}

/**
 * 締実行(解除)ボタン押下時処理。
 *
 * @param vKbn 処理区分(0:締処理、1:締解除)
 */
function asOnClickShime(vKbn) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //研修者存在判断(チェックボックスONが対象)
    var xCount = $("#hidKigyoSettingCount").val() - 0;
    var xExistTraining = false;
    var xExistNotApproved = false;
    var xIsTouGetsudo = false;
    var xIsTouGetsudoPa = false;
    let xExistIsanPersonalCost = false;
    for (var xIdx = 0; xIdx < xCount; xIdx++) {
        if ($("#chkShain_" + xIdx).prop("checked")) {
            if ($("#hidTrainingExistMeisaiFlgShain_" + xIdx).val() === "1") {
                xExistTraining = true;
            }
            if ($("#hidNotApprovedExistMeisaiFlgShain_" + xIdx).val() === "1") {
                xExistNotApproved = true;
            }
            if ($("#hidShimeDayEnabled_" + xIdx).val() === "1") {
                xIsTouGetsudo = true;
            }
            if ($("#hidIsanPersonalCostExistMeisaiFlgShain_" + xIdx).val() === "1") {
                xExistIsanPersonalCost = true;
            }
        }
        if ($("#chkPa_" + xIdx).prop("checked")) {
            if ($("#hidTrainingExistMeisaiFlgPa_" + xIdx).val() === "1") {
                xExistTraining = true;
            }
            if ($("#hidNotApprovedExistMeisaiFlgPa_" + xIdx).val() === "1") {
                xExistNotApproved = true;
            }
            if ($("#hidShimeDayEnabledPa_" + xIdx).val() === "1") {
                xIsTouGetsudoPa = true;
            }
            if ($("#hidIsanPersonalCostExistMeisaiFlgPa_" + xIdx).val() === "1") {
                xExistIsanPersonalCost = true;
            }
        }
        if (xExistTraining && xExistNotApproved && (xIsTouGetsudo || xIsTouGetsudoPa) && xExistIsanPersonalCost) {
            break;
        }
    }

    //確認メッセージ(研修者ﾌﾗｸﾞがONの場合は、その警告も加味)
    var xMessage = "";
    if (vKbn === "0") {
        if (xExistTraining) {
            xMessage += "・研修者が存在\n";
        }
        if (xExistNotApproved) {
            xMessage += "・未承認の勤怠データが存在\n";
        }
        if (xIsTouGetsudo || xIsTouGetsudoPa) {
            xMessage += "・対象月度が当月\n";
        }
        if (xExistIsanPersonalCost) {
            xMessage += "・「違算人件費チェック／再計算」対象となるデータが存在\n";
        }
        if (xExistTraining || xExistNotApproved || xIsTouGetsudo || xIsTouGetsudoPa) {
            xMessage += "となりますが、締処理を実行してよろしいですか？";
        } else {
            xMessage = "締処理を実行します。よろしいですか？";
        }
    } else {
        xMessage = "勤怠締を解除すると、\n従業員マスタの情報が前回の勤怠締処理時の状態に戻ります。\n\n締解除してよろしいですか？";
    }
    if (!confirm(xMessage)) {
        return;
    }

    //処理区分(0:締処理、1:締解除)を設定
    $("#hidShoriKbn").val(vKbn);
    //更新実行
    asInsertDataView02_Shime(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asInsertDataView02_Shime(vData) {
    var xKigyoSettingCount = $("#hidKigyoSettingCount").val();
    var xChkShain = "";
    var xChkPa = "";
    for (var idx = 0; idx < xKigyoSettingCount; idx++) {
        if (idx > 0) {
            xChkShain += ",";
            xChkPa += ",";
        }
        xChkShain += $("#chkShain_" + idx).prop("checked");
        xChkPa += $("#chkPa_" + idx).prop("checked");
    }

    var xMergeData = [
        {"name": "chkShain", "value": xChkShain}
        ,
        {"name": "chkPa", "value": xChkPa}
    ];
    var xData = aspit.getFormData(meisaiForm, xMergeData, null);

    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#resultContainer").empty().hide();
    $("#commandShime, #commandShimeCancel, #commandReCalculate, #actionSearch").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asInsertDataView02_Shime"
        , url: URL_INSERT_VIEW02_SHIME
        , data: xData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage !== "") {
                asShowMainMessage(json.resultMessage);
            } else {
                //検索実行
                asSearchMeisai(aspit.getFormData(searchForm, null, null));
            }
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
 * 勤怠データ再計算レイヤ表示前処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asCheckPreOpenView03Layer(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asCheckPreOpenView03Layer"
        , url: URL_LOAD_CHECK_VIEW03
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {string} isProcessing
             * @property {string} shoriId
             * @property {string} shoriYm
             */
            if (json.resultMessage !== "") {
                asShowMainMessage(json.resultMessage);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            } else {
                var xMergeData = [
                    {"name": "isProcessing", "value": json.isProcessing}
                    ,
                    {"name": "shoriYm", "value": json.shoriYm}
                ];
                //勤怠データ再計算レイヤ表示
                asOpenView03Layer(aspit.getFormData(searchForm, xMergeData, null));

                if (json.isProcessing === "1") {
                    xMergeData = [
                        {"name": "shoriId", "value": json.shoriId}
                    ];
                    //処理状況チェック
                    window.setTimeout(function () {
                        asUpdateCheckView03(aspit.getFormData(null, xMergeData, null));
                    }, INTERVAL_IMMEDIATE);
                }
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
 * 勤怠データ再計算レイヤ表示処理。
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
 * 処理区分の変更時処理
 *
 */
function asChangeShoriKubun() {
    var $jugyoinMaster = $("[name=jugyoinMaster]");
    console.log($jugyoinMaster);
    if ($jugyoinMaster.length) {
        switch ($(searchForm.shoriKubun).filter(":checked").val()) {
            case "0": //締処理
                $jugyoinMaster.prop("disabled", false);
                break;
            case "1": //勤怠解除
                $jugyoinMaster.prop("disabled", true);
                break;
        }
    }
}

/**
 * 締単位の変更時処理。
 *
 */
function asChangeShimeTani() {
    var $kigyoCode = $("#kigyoCode");
    console.log($kigyoCode);
    if ($kigyoCode.length) {
        switch ($(searchForm.shimeTani).filter(":checked").val()) {
            case "0": //企業
                $kigyoCode.prop("disabled", true);
                $kigyoCode.val("0");
                break;
            case "1": //直営/FC
                $kigyoCode.prop("disabled", false);
                break;
        }
        asChangeKigyoCode();
    }
}

/**
 * 締実行ﾎﾞﾀﾝdisabled制御処理。
 * 企業単位分ﾁｪｯｸﾎﾞｯｸｽを確認し、一つでもﾁｪｯｸがONであれば、締実行、締解除ﾎﾞﾀﾝを表示する。
 *
 * @param vKbn 処理区分(0:締処理、1:締解除)
 */
function asSetShimeDis(vKbn) {

    var sumCount;
    var chkShainCount = $("input[class=chkShain]:checked:enabled").length;
    var chkPaCount = $("input[class=chkPa]:checked:enabled").length;
    var xShoriFlg = false;

    for (var xIdx = 0; xIdx < $("#hidKigyoSettingCount").val() - 0; xIdx++) {
        if ($("#hidShoriFlg_" + xIdx).val() - 0 > 0 || $("#hidShoriFlgPa_" + xIdx).val() - 0 > 0) {
            xShoriFlg = true;
            break;
        }
    }

    if (xShoriFlg === true) {
        //処理中は非表示
        $("#commandShime").addClass("display-none");
        $("#commandShimeCancel").addClass("display-none");
    } else {
        sumCount = chkShainCount + chkPaCount;
        if (sumCount > 0) {
            if (vKbn - 0 === 1) {
                $("#commandShime").addClass("display-none");
                $("#commandShimeCancel").removeClass("display-none");
            } else {
                $("#commandShime").removeClass("display-none");
                $("#commandShimeCancel").addClass("display-none");
            }
        } else {
            $("#commandShime").addClass("display-none");
            $("#commandShimeCancel").addClass("display-none");
        }
    }

    if (vKbn - 0 === 1) {
        $(".description-text-shimeCancel").removeClass("display-none");
    } else {
        $(".description-text-shimeCancel").addClass("display-none");
    }
}

/**
 * 企業名の変更時処理。
 *
 */
function asChangeKigyoCode() {
    $("#hidKigyoName").val($("#kigyoCode option:selected").text());
}

/**
 * (明細画面)確認解除ボタン押下時処理。
 *
 * @param vKbn 確認区分(0:店舗、1:社員、2:PA)
 * @param vIdx 行インデックス
 */
function asOnClickCheckCancel(vKbn, vIdx) {
    if (!confirm("勤怠確認の解除処理を行います。よろしいですか？")) {
        return;
    }
    //押下されたボタン種類に応じて確認区分を設定
    $("#hidCheckKubun").val(vKbn);
    //押下された行インデックスを設定
    $("#hidSelectedRow").val(vIdx);
    //更新処理
    asUpdateDataView02_CheckCancel(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 更新処理(確認解除)。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */

function asUpdateDataView02_CheckCancel(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateDataView02_CheckCancel"
        , url: URL_UPDATE_VIEW02_CHECK_CANCEL
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultMessage !== "") {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                //明細を非表示
                $("#view02Meisai").hide();
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            } else {
                //明細を再表示
                asSearchMeisai(aspit.getFormData(searchForm, null, null));
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //明細を非表示
            $("#view02Meisai").hide();
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
        , complete: function () { // 共通後処理
        }
    });
}

/**
 * 実行ボタン(勤怠データ再計算)押下時処理。
 *
 */
function asOnClickReCalculateExecute() {
    //一番上にスクロールさせる
    aspit.scrollTop();

    var xSysdate = new Date();
    var xYear = xSysdate.getFullYear();
    var xMonth = ("00" + (xSysdate.getMonth() + 1)).slice(-2);
    var xSysYm = xYear + "/" + xMonth;
    if (xSysYm < $("#CalculationYm_Y").val() + "/" + $("#CalculationYm_M").val()) {
        alert("翌月以降は指定できません。");
        return;
    }

    if (!confirm("勤怠データ再計算を行います。よろしいですか？")) {
        return;
    }

    //更新実行
    asInsertDataView03(aspit.getFormData(reCalculationForm, null, null));
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asInsertDataView03(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //実行ボタン・メッセージを非表示
    $("#actionExecute").addClass("display-none");
    asHideMainMessageView03();
    //処理ステータスを初期化
    $("#shoriStatusName").html("");
    $("#shoriStatus1").removeClass("shoriStatus-normal shoriStatus-error");
    $("#shoriStatus2").removeClass("shoriStatus-normal shoriStatus-error");
    $("#shoriStatus3").removeClass("shoriStatus-normal shoriStatus-error");
    $("#shoriStatus4").removeClass("shoriStatus-normal shoriStatus-error");
    $("#shoriStatus5").removeClass("shoriStatus-normal shoriStatus-error");
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asInsertDataView03"
        , url: URL_INSERT_VIEW03
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {string} shoriId
             */
            if (json.resultMessage !== "") {
                asShowMainMessageView03(json.resultMessage);
                //実行ボタンを表示
                $("#actionExecute").removeClass("display-none");
            } else {
                var xMergeData = [
                    {"name": "shoriId", "value": json.shoriId}
                ];
                //処理状況チェック
                window.setTimeout(function () {
                    asUpdateCheckView03(aspit.getFormData(null, xMergeData, null));
                }, INTERVAL_IMMEDIATE);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessageView03(getAspitMessage(CODE_DB_ERROR));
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
 */
function asUpdateCheckView03(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateCheckView03"
        , url: URL_UPDATE_CHECK_VIEW03
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {bool} isRedisplay
             * @property {Object} shoriStatus
             * @property {string} exeStatusFlag
             */
            if (json.resultMessage !== "") {
                asShowMainMessageView03(json.resultMessage);
            } else {
                //処理ステータスを画面に反映
                $("#shoriStatusName").html(json.shoriStatus["処理ｽﾃｰﾀｽ名称"]);
                if (json.shoriStatus["処理ｽﾃｰﾀｽ"] - 0 === 1) {
                    $("#shoriStatus1").addClass("shoriStatus-normal");
                } else if (json.shoriStatus["処理ｽﾃｰﾀｽ"] - 0 === 2) {
                    $("#shoriStatus1").addClass("shoriStatus-normal");
                    $("#shoriStatus2").addClass("shoriStatus-normal");
                } else if (json.shoriStatus["処理ｽﾃｰﾀｽ"] - 0 === 3) {
                    $("#shoriStatus1").addClass("shoriStatus-normal");
                    $("#shoriStatus2").addClass("shoriStatus-normal");
                    $("#shoriStatus3").addClass("shoriStatus-normal");
                } else if (json.shoriStatus["処理ｽﾃｰﾀｽ"] - 0 === 4) {
                    $("#shoriStatus1").addClass("shoriStatus-normal");
                    $("#shoriStatus2").addClass("shoriStatus-normal");
                    $("#shoriStatus3").addClass("shoriStatus-normal");
                    $("#shoriStatus4").addClass("shoriStatus-normal");
                } else if (json.shoriStatus["処理ｽﾃｰﾀｽ"] - 0 >= 100 && json.shoriStatus["処理ｽﾃｰﾀｽ"] - 0 <= 998) {
                    $("#shoriStatus1").addClass("shoriStatus-normal");
                    $("#shoriStatus2").addClass("shoriStatus-normal");
                    $("#shoriStatus3").addClass("shoriStatus-normal");
                    $("#shoriStatus4").addClass("shoriStatus-normal");
                    $("#shoriStatus5").addClass("shoriStatus-normal");
                } else if (json.shoriStatus["処理ｽﾃｰﾀｽ"] - 0 === 999) {
                    $("#shoriStatus1").addClass("shoriStatus-error");
                    $("#shoriStatus2").addClass("shoriStatus-error");
                    $("#shoriStatus3").addClass("shoriStatus-error");
                    $("#shoriStatus4").addClass("shoriStatus-error");
                    $("#shoriStatus5").addClass("shoriStatus-error");
                }

                if (json.isRedisplay) {
                    window.setTimeout(function () {
                        asUpdateCheckView03(aspit.getFormData(null, vData, null));
                    }, INTERVAL_NORMAL);
                } else {
                    //実行ボタン・メッセージを表示
                    $("#actionExecute").removeClass("display-none");
                    if (json.exeStatusFlag === "success") {
                        asShowMainMessageView03(getAspitMessage(CODE_SUCCESSFUL));
                    } else {
                        asShowMainMessageView03("エラーが発生しました。再度処理を実行してください。");
                    }
                }
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowView03Message(getAspitMessage(CODE_DB_ERROR));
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
function asShowMainMessageView03(vMessage) {
    $("#view03MessageText").html(aspit.lfToBr(vMessage));
    $("#view03MessageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 */
function asHideMainMessageView03() {
    $("#view03MessageText").empty();
    $("#view03MessageContainer").addClass("display-none");
}
