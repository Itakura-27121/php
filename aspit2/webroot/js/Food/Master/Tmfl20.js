/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global URL_UPDATE: false */
/*global IS_POPUP: false */
/*global DEFAULT_KANRI_KUBUN: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} changeWorkType
 */

/**
 * 「変形労働基本設定」画面用JavaScriptファイル
 *
 * @version Rev 19.1.4  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 * @version Rev 22.2.3  No.298 従業員ごとに変形労働(週・月)を設定したい（s-1137） 新規作成 by 松尾
 */

//DateObj
var dateChangeApplyDateFrom;
var dateChangeApplyDateTo;
//編集フラグ
var isModified_meisaiForm;
//画面遷移用URL文字列
var isPopupUrlString = IS_POPUP ? "?popup=1" : "";
//セレクトボックス用のDeferredインタフェース
var dfd_kanriKubun;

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
            case "commandChangeWorkSetting":
                //変形労働基本設定（コマンドリスト）
                onClickCommandChangeWorkSetting();
                break;
            case "commandChangeWorkPatternSetting":
                //変形労働パターン設定（コマンドリスト）
                onClickCommandChangeWorkPatternSetting();
                break;
            case "commandChangeWorkPatternSelect":
                //変形労働パターン選択（コマンドリスト）
                onClickCommandChangeWorkPatternSelect();
                break;
            case "commandKintaiMaster":
                //勤怠基本マスタ（コマンドリスト）
                onClickCommandKintaiMaster();
                break;
            case "commandWarningSetting":
                //警告設定（コマンドリスト）
                onClickCommandWarningSetting();
                break;
            case "commandUpdate":
                //更新（コマンドリスト）
                asOnClickUpdateData();
                break;
            case "actionResetInput":
                //入力リセット
                asInitialize(true);
                break;
            case "img_changeApplyDateFrom_calender":
                //適用期間From（抽出条件コンテンツ・カレンダー） '%>
                dateChangeApplyDateFrom.openCalendar();
                break;
            case "img_changeApplyDateTo_calender":
                //適用期間To（抽出条件コンテンツ・カレンダー） '%>
                dateChangeApplyDateTo.openCalendar();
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
    dateChangeApplyDateFrom = aspit.getDateObj("changeApplyDateFrom", "適用期間From");
    dateChangeApplyDateFrom.layerLevel = 1;
    dateChangeApplyDateTo = aspit.getDateObj("changeApplyDateTo", "適用期間To");
    dateChangeApplyDateTo.layerLevel = 1;

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //管理区分セレクト用
    var kanriKubunCriteriaFactory = function () {
        return {"kigyoCode": 0};
    };
    var xKanriKubunPreData = [{
        value: "0",
        text: ""
    }];
    dfd_kanriKubun = aspit.createSelectboxDeferred(
        "kanriKubun"
        , "#kanriKubun"
        , "code"
        , "name"
        , kanriKubunCriteriaFactory
        , DEFAULT_KANRI_KUBUN
        , false
        , xKanriKubunPreData
    );

    /*--------------------
     * 入力項目変更イベント割り当て
     */
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#searchForm input, #searchForm select", function () {
        isModified_meisaiForm = true;
    });
    //変形労働種別変更時
    $(document).on("change", "#searchForm input[name=changeWorkType]", function () {
        asCheckChangeWorkType();
    });
    //適用期間From
    $(document).on("change", "#changeApplyDateFrom_Y, #changeApplyDateFrom_M, #changeApplyDateFrom_D", dateChangeApplyDateFrom.setWeekName);
    //適用期間To
    $(document).on("change", "#changeApplyDateTo_Y, #changeApplyDateTo_M, #changeApplyDateTo_D", dateChangeApplyDateTo.setWeekName);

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
    //表示制御
    dateChangeApplyDateFrom.setWeekName();
    dateChangeApplyDateTo.setWeekName();
    //セレクトボックス全部クリア
    $("#kanriKubun").empty();
    //セレクトボックス初期化処理
    dfd_kanriKubun()
        .fail(function () {
            asShowCriticalErrorMessage(CODE_DB_ERROR);
        })
        .always(function () {
            aspit.closeLoadingWait();
        });
    //活性制御
    asSetDisabledForMonthlyLimitTimeSettingKubun($("input[name=changeWorkType]:checked").val());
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "変形労働基本設定"))) {
            return false;
        }
    }
    return true;
}

/**
 * 変形労働種別変更時イベント
 * @returns {boolean}
 *
 */
function asCheckChangeWorkType() {
    var $hidBeforeWorkType = $("#hidBeforeWorkType");
    var $changeWorkType = $("input[name=changeWorkType]");
    if ($("#hidChangeWorkPatternCount").val() - 0 > 0 && $("input[name='changeWorkType']:checked").val() !== $hidBeforeWorkType.val()) {
        //[M_変形労働ﾊﾟﾀｰﾝ]が1件以上あって、なおかつ変更された値がDB上に登録されている値と違うとき
        if (!confirm("変形労働の種別を変更してもよろしいですか？")) {
            $changeWorkType.val([$hidBeforeWorkType.val()]);
        }
    }
    asSetDisabledForMonthlyLimitTimeSettingKubun($changeWorkType.filter(":checked").val());
}

/**
 * 月所定時間設定区分の活性制御
 * @param vChangeWorkType 変形労働種別（1:変形労働なし、2:週変形、3:月変形）
 * @returns {boolean}
 *
 */
function asSetDisabledForMonthlyLimitTimeSettingKubun(vChangeWorkType) {
    //月所定時間設定区分の活性制御（月変形の場合のみ活性化）
    $("input[name=MonthlyLimitTimeSettingKubun]").prop("disabled", vChangeWorkType !== "3");
}

/**
 * 更新時入力チェック
 * @returns {boolean}
 *
 */
function afValidateUpdate() {
    //適用期間From：日付妥当性チェック（※変形労働種別が週変形または月変形の場合は必須）
    if (!aspit.validateDateByPrefix("changeApplyDateFrom", "適用期間From", ($(searchForm.changeWorkType).filter(":checked").val() !== "1"))) {
        return false;
    }
    //適用期間To：日付妥当性チェック
    if (!aspit.validateDateByPrefix("changeApplyDateTo", "適用期間To")) {
        return false;
    }
    //適用期間：大小比較チェック
    if (!aspit.validateCompareDateByPrefix("changeApplyDateFrom", "changeApplyDateTo", "適用期間")) {
        return false;
    }
    //留意事項の確認チェック
    if ($("input[name='changeWorkType']:checked").val() !== "1" && !$("#confirmFlag").prop("checked")) {
        alert("更新の際は留意事項の確認にチェックを行ってください。");
        return false;
    }
    // チェックOK
    return true;
}

/**
 * 更新ボタン押下時処理。
 *
 */
function asOnClickUpdateData() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    // 入力値を検証する
    if (!afValidateUpdate()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    //更新実行
    asUpdateData(aspit.getFormData(searchForm, null, null));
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
    $("#resultContainer").empty().hide();
    $("#commandUpdate").addClass("display-none");
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateData"
        , url: URL_UPDATE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
            $("#resultContainer").hide();
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            isModified_meisaiForm = false;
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
    if (vMessage !== "") {
        $("#messageText").html(aspit.lfToBr(vMessage));
    }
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
 * 変形労働基本設定コマンドボタン押下時処理
 */
function onClickCommandChangeWorkSetting() {
    if (isModified_meisaiForm) {
        if (!confirm("変形労働基本設定がクリアされますが、よろしいですか？")) {
            return false;
        }
    }
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmfl20" + isPopupUrlString);
    $movePageForm.submit();
}

/**
 * 変形労働パターン設定コマンドボタン押下時処理
 */
function onClickCommandChangeWorkPatternSetting() {
    if (isModified_meisaiForm) {
        if (!confirm("変形労働基本設定がクリアされますが、よろしいですか？")) {
            return false;
        }
    }
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmfl21" + isPopupUrlString);
    $movePageForm.submit();
}

/**
 * 変形労働パターン選択コマンドボタン押下時処理
 */
function onClickCommandChangeWorkPatternSelect() {
    if (isModified_meisaiForm) {
        if (!confirm("変形労働基本設定がクリアされますが、よろしいですか？")) {
            return false;
        }
    }
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmfl22" + isPopupUrlString);
    $movePageForm.submit();
}

/**
 * 勤怠基本マスタコマンドボタン押下時処理。
 *
 */
function onClickCommandKintaiMaster() {
    if (isModified_meisaiForm) {
        if (!confirm("変形労働基本設定がクリアされますが、よろしいですか？")) {
            return false;
        }
    }
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmf590" + isPopupUrlString);
    $movePageForm.submit();
}

/**
 * 警告設定コマンドボタン押下時処理。
 *
 */
function onClickCommandWarningSetting() {
    if (isModified_meisaiForm) {
        if (!confirm("変形労働基本設定がクリアされますが、よろしいですか？")) {
            return false;
        }
    }
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmfl30" + isPopupUrlString);
    $movePageForm.submit();
}