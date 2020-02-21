/*以下、グローバル変数定義 */
/*global URL_UPDATE: false */
/*global FC_MODE: false */
/*global IS_POPUP: false */

/**
 * 「警告設定」画面用JavaScriptファイル
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 * @version Rev 19.12.17 No.19_017  警告機能追加(s-939、s-1006) by 川浪
 */

var isModified_meisaiForm;
var dateWarningStartDate;
//画面遷移用URL文字列
var urlString = FC_MODE === 0 ? "" : "?fcmode=" + FC_MODE;
if (IS_POPUP) {
    urlString += urlString === "" ? "?popup=1" : "&popup=1";
}

//セレクトボックス用のDeferredインタフェース
var dfd_kanriKubunPkey;

// 定数宣言
var IS_CHECKED_TRUE = "1"; // チェックあり

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 * @version Rev 19.12.17 No.17_001 No.19_017  警告機能追加(s-939、s-1006) by 川浪
 */
function afOnloadOnce() { // jshint ignore:line
    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandUpdate":
                //更新（コマンドリスト）
                asOnClickUpdateData();
                break;
            case "commandWarning":
                //警告設定（コマンドリスト）
                onClickCommandWarning();
                break;
            case "commandWarningSetting":
                //警告詳細設定（コマンドリスト）
                onClickCommandWarningSetting();
                break;
            case "commandWarningSelect":
                //警告詳細選択（コマンドリスト）
                onClickCommandWarningSelect();
                break;
            case "actionResetInput":
                //入力リセット
                asInitialize(true);
                break;
            case "img_warningStartDate_calender":
                //年齢（抽出条件コンテンツ・カレンダー） '%>
                dateWarningStartDate.openCalendar();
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
    dateWarningStartDate = aspit.getDateObj("warningStartDate", "警告使用開始日");
    dateWarningStartDate.layerLevel = 1;
    dateWarningStartDate.setWeekName();

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //店舗セレクト用
    var kanriKubunCriteriaFactory = function () {
        return {"kigyoCode": 0};
    };
    dfd_kanriKubunPkey = aspit.createSelectboxDeferred(
        "kanriKubun"
        , "#kanriKubunPkey"
        , "code"
        , "name"
        , kanriKubunCriteriaFactory
        , $("#hidSelectedKanriKubun").val()
        , false
        , [{
            value: "0",
            text: ""
        }]
    );


    /*--------------------
     * 入力項目変更イベント割り当て
     */
    // 変形労働種別変更時
    $(document).on("change", ".change-work-type", function () {
        asCheckChangeWorkType();
    });

    // 警告使用開始日変更時
    $(document).on("change", "#warningStartDate_Y, #warningStartDate_M, #warningStartDate_D", function () {
        asChangeWarningStartDate();
    });

    // 警告チェックボックス使用制御
    $(document).on("change", ".warningCheckYesNo", function () {
        if (asRadioAtLeastEitherOneOfYes()) {
            $(".warningCategoryCheck").prop("disabled", false);
        } else {
            $(".warningCategoryCheck").prop("disabled", true);
        }
        asAllChkWarningCategoryDisableControl(false);
    });

    // TODO : warningCategoryCheckではなくwarning-select-checkboxへ変更
    // 警告選択チェックボックス変更時
    $(document).on("change", ".warningCategoryCheck", function () {
        asAllChkWarningCategoryDisableControl(false);
    });

    // 警告選択(詳細)チェックボックス変更時
    $(document).on("change", ".warning-detail-checkbox", function () {
        asSetLabel_CategorySettingExistsLabel(this);
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#warningSettingForm input, #warningSettingForm select", function () {
        isModified_meisaiForm = true;
    });


    //送信タイミングラジオ押下時の制御
    $(document).on("change", "input[name=warningMailTiming]:checked", function () {
        asMailSendTiming();
    });

    //項目詳細開閉ボタンを押下際の制御
    $(document).on("click", ".toggle-triangle-icon-on, .toggle-triangle-icon-off", function () {
        asToggleRow(this);
    });


    // 表示初期処理
    asInitialize(false);

    //項目詳細開閉ボタン表示
    $(".toggle-triangle-icon-off").removeClass("display-none");


    return true;
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書き★
 *
 * @param vResetFlg リセット時のみtrue
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();

        // フォームリセット
        warningSettingForm.reset();

        // チェックボックスの活性状態の判断
        if (asRadioAtLeastEitherOneOfYes()) {
            $(".warningCategoryCheck").prop("disabled", false);
        } else {
            $(".warningCategoryCheck").prop("disabled", true);
        }
    }
    // 警告使用開始日 初期化
    asChangeWarningStartDate();

    //表示制御
    asAllChkWarningCategoryDisableControl(true);

    //送信タイミング表示制御
    asMailSendTiming();

    //セレクトボックス全部クリア
    $("#kanriKubunPkey").empty();


    //セレクトボックス初期化処理
    jQuery.when(dfd_kanriKubunPkey())
        .always(aspit.closeLoadingWait);

    // マスタ設定による使用NGメッセージ
    if ($("#useWarningFlg").val() !== IS_CHECKED_TRUE) {
        asShowMainMessage("");
    }

    // 編集ﾌﾗｸﾞ
    isModified_meisaiForm = false;

    aspit.closeLoadingWait();
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "警告設定"))) {
            return false;
        }
    }
    return true;
}

/**
 * 勤怠実績チェック/シフトチェック/基本チェック/個別時間チェックのいずれかにチェックがはいっているか？
 * @returns {boolean}
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asRadioAtLeastEitherOneOfYes() {
    if ($("input[name=performanceCheck]:checked").val() === IS_CHECKED_TRUE) {
        return true;
    }
    if ($("input[name=shiftCheck]:checked").val() === IS_CHECKED_TRUE) {
        return true;
    }
    if ($("input[name=commonCheck]:checked").val() === IS_CHECKED_TRUE) {
        return true;
    }
    if ($("input[name=workTimeCheck]:checked").val() === IS_CHECKED_TRUE) {
        return true;
    }
    /* チェックNG */
    return false;
}

/**
 * 「警告チェックの内容を選択する」のチェックボックス全て一括のDisable制御
 * @param vIsInit 初期化時表示判定（True：初期化時、False：初期化時でない）
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 * @version Rev 19.12.17 No.19_017  警告機能追加(s-939、s-1006) by 藤本
 */
function asAllChkWarningCategoryDisableControl(vIsInit) {

    var $warningCheckBox = $(".warningCategoryCheck");
    var $mailCheckBox = $(".warning-mail-checkbox");
    // 警告チェック使用可否によってチェックボックスの状態を変更
    if (!asRadioAtLeastEitherOneOfYes()) {
        // 警告チェック使用不可の場合についての活性/チェック制御は以下の通り
        // ・警告チェックボックス、警告メールチェックボックスともに非活性
        // ・初期表示時の場合は警告チェックボックス、警告メールチェックボックスともにチェックONとする。
        //　 (↑警告チェック使用開始(使用不可→使用可)にした際のデフォルトを「全警告内容対象」にしたいため)
        $warningCheckBox.prop("disabled", true);
        $mailCheckBox.prop("disabled", true);
        if (vIsInit) {
            $warningCheckBox.prop("checked", true);
            $mailCheckBox.prop("checked", true);
        }
    } else {
        // 警告チェック使用可能の場合についての活性制御は以下の通り
        // ・警告チェックボックスは活性
        // ・警告メールチェックボックスは上記チェックボックスがONで活性、OFFなら非活性
        $warningCheckBox.each(function () {
            $mailCheckBox = $(this).parent().parent().find(".warning-mail-checkbox");
            if ($(this).is(":checked")) {
                $mailCheckBox.prop("disabled", false);
            } else {
                $mailCheckBox.prop("disabled", true);
            }
        });
    }

    // カテゴリ開閉エリアに関して、"設定有"・"設定無"のラベルセットを行う
    $(".warning-select-checkbox.warning-detail-checkbox").each(function () {
        asSetLabel_CategorySettingExistsLabel(this);
    });
}


/**
 * カテゴリ単位設定有無ラベル更新処理
 * @param vObj 押下されたチェックボックス
 *
 */
function asSetLabel_CategorySettingExistsLabel(vObj) {
    var categoryCode = $(vObj).parent().find(".warning-checkbox-category-code").val();

    // 警告チェック選択のチェックボックスがカテゴリ単位で1つ以上ON（かつ活性）になっていたらカテゴリ単位を「設定有」とする
    if ($(".toggle-row-" + categoryCode + " .warning-select-checkbox.warning-detail-checkbox").filter(":checked:not(:disabled)").length > 0) {
        $("#spanWarningSettingsExistsLabel_" + categoryCode).text("設定有");
    } else {
        $("#spanWarningSettingsExistsLabel_" + categoryCode).text("設定無");
    }
    // 警告メール選択のチェックボックスがカテゴリ単位で1つ以上ON（かつ活性）になっていたらカテゴリ単位を「設定有」とする
    if ($(".toggle-row-" + categoryCode + " .warning-mail-checkbox.warning-detail-checkbox").filter(":checked:not(:disabled)").length > 0) {
        $("#spanWarningMailSettingsExistsFlg_" + categoryCode).text("設定有");
    } else {
        $("#spanWarningMailSettingsExistsFlg_" + categoryCode).text("設定無");
    }
}

/**
 * 変形労働種別変更時イベント
 * @returns {boolean}
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asCheckChangeWorkType() {
    var $targetRow = $("#hidBeforeWorkType");
    if ($("#hidKigyoChangeWorkPatternCount").val() - 0 > 0 && $("input[name='changeWorkType']:checked").val() !== $targetRow.val()) {
        //企業変形詳細パターンが１件以上あって、なおかつ変更された値がDB上に登録されている値と違うとき
        if (!confirm("変形労働の種別を変更してもよろしいですか？")) {
            $("input[name='changeWorkType']").val([$targetRow.val()]);
            return false;
        }
    }
}

/**
 * 警告使用開始日 日付部品 値変更時イベント
 * (曜日ラベル更新)
 */
function asChangeWarningStartDate() {
    dateWarningStartDate.setWeekName();
}

/**
 * 更新時入力チェック
 * @returns {boolean}
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function afValidateUpdate() {

    var MIN_YEAR = 1900;
    var MAX_YEAR = 2999;

    //■日付の妥当性チェック
    if (!aspit.validateDateByPrefix("warningStartDate", "警告使用開始日", true, false, MIN_YEAR, MAX_YEAR)) {
        return false;
    }

    // 警告チェックボックス選択必須チェック
    var categoryMailCheckCount = 0;
    var $categoryMail;
    if (asRadioAtLeastEitherOneOfYes()) {
        var categoryCheckCount = 0;
        var $warningCategoryCheck = $(".warningCategoryCheck");
        $warningCategoryCheck.each(function () {
            if ($(this).is(":checked")) {
                categoryCheckCount++;
            }
            $categoryMail = $("input[name=" + $(this).attr("name") + "_mail" + "]");
            if ($categoryMail.is(":checked") && $categoryMail.prop("disabled") === false) {
                categoryMailCheckCount++;
            }
        });
        if (categoryCheckCount <= 0) {
            alert("警告チェックを行う場合、警告チェックの内容を１つ以上選択してください。");
            return false;
        }
    }

    // 有効期限 日付 入力チェック
    // パスポート
    if (!aspit.validateNumericCode0($("input[name='warningLimit_passport']"), "警告設定日数", 3)) {
        return false;
    }

    // ビザ
    if (!aspit.validateNumericCode0($("input[name='warningLimit_visa']"), "警告設定日数", 3)) {
        return false;
    }

    // 在留期間
    if (!aspit.validateNumericCode0($("input[name='warningLimit_stay']"), "警告設定日数", 3)) {
        return false;
    }

    // メール設定
    var mailAddressInputFlg = false;
    var mailResult = true;
    $(".send-mail-address").each(function () {
        $(this).val(aspit.trim($(this).val()));
        if ($(this).val() !== "") {
            mailAddressInputFlg = true;
            if (!aspit.isValidMailAddress($(this).val())) {
                alert("警告メール送信先が不正です。もう一度確認して下さい。");
                $(this).focus();
                mailResult = false;
                return false;
            }
        }
    });
    if (!mailResult) {
        return false;
    }

    //警告メール送信対象選択チェックボックスと送信メールアドレステキストのどちらか片方のみ設定されている場合の警告
    if (categoryMailCheckCount > 0 && mailAddressInputFlg) {
        if (!confirm("警告メールの対象選択と警告メール送信先の設定がいずれかのみの場合メールは送信されません。よろしいでしょうか？")) {
            return false;
        }
    }

    // チェックOK
    return true;
}

/**
 * 更新ボタン押下時処理。
 *
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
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
    asUpdateData(aspit.getFormData(warningSettingForm, null, null));
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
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
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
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
 * @version Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

/**
 * 警告設定コマンドボタン押下時処理
 */
function onClickCommandWarning() {
    if (isModified_meisaiForm) {
        if (!confirm("警告設定がクリアされますが、よろしいですか？")) {
            return false;
        }
    }
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmfl30" + urlString);
    $movePageForm.submit();
}

/**
 * 警告詳細設定コマンドボタン押下時処理
 */
function onClickCommandWarningSetting() {
    if (isModified_meisaiForm) {
        if (!confirm("警告設定がクリアされますが、よろしいですか？")) {
            return false;
        }
    }
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmfl31" + urlString);
    $movePageForm.submit();
}

/**
 * 警告詳細選択コマンドボタン押下時処理
 */
function onClickCommandWarningSelect() {
    if (isModified_meisaiForm) {
        if (!confirm("警告設定がクリアされますが、よろしいですか？")) {
            return false;
        }
    }
    var $movePageForm = $("#movePageForm");
    $movePageForm.attr("action", "./tmfl32" + urlString);
    $movePageForm.submit();
}

/**
 * (警告チェック詳細・SVRメール送信先・店舗メール送信先)内トグルボタン押下時処理。
 */
function asToggleRow(vClickedObj) {
    var rowSuffix = $(vClickedObj).parent().parent().find(".row-suffix").val();
    var $toggleOnIcon = $(vClickedObj).parent().find(".toggle-triangle-icon-on");
    var $toggleOffIcon = $(vClickedObj).parent().find(".toggle-triangle-icon-off");
    var $targetRow = $(".toggle-row-" + rowSuffix);
    if ($targetRow.hasClass("display-none")) {
        $toggleOnIcon.removeClass("display-none");
        $toggleOffIcon.addClass("display-none");
        $targetRow.removeClass("display-none");
    } else {
        $toggleOnIcon.addClass("display-none");
        $toggleOffIcon.removeClass("display-none");
        $targetRow.addClass("display-none");
    }
}

/**
 * 警告メール設定エリアの「送信タイミング」ラジオボタン押下時処理
 */
function asMailSendTiming() {
    if ($("input[name=warningMailTiming]:checked").val() === "0") {
        $(".warningMailDay").prop("disabled", true);
    } else {
        $(".warningMailDay").prop("disabled", false);
    }
}

