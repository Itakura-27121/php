/*以下、グローバル変数定義 */
/*global URL_LOAD_VIEW02: false */
/*global URL_UPDATE_TRAN_BY_WORK: false */

/**
 * メインフォームの要素定義
 *
 * @typedef {Object} formatSettingMeisaiForm
 * @typedef {Object} patternDetailForm

 /**
 * 「売上データアップロード - フォーマット設定」画面用JavaScriptファイル
 *
 * @version Rev 18.3.28  No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */

//編集フラグ
var isModified_formatSettingMeisaiForm;

//登録・更新・削除ボタン押下時 区分け
var CON_SHORI_KUBUN_INSERT = "1";
var CON_SHORI_KUBUN_UPDATE = "2";
var CON_SHORI_KUBUN_DELETE = "3";

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 18.3.28  No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function afOnloadOnce() { // jshint ignore:line
    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button", function () {
        $(".text-button").prop("disabled", true);
        switch (this.id) {
            case "commandUpload":
                //アップロード画面 遷移
                asOnClickCommandUpload();
                break;
            case "commandFormatSetting":
                // フォーマット設定画面 遷移
                asOnClickCommandFormatSetting();
                break;
            case "commandUploadHistory":
                // アップロード履歴レイヤ画面 表示
                asOnClickUploadHistory();
                break;
            case "commandConvertTableSetting":
                // 変換表設定画面 遷移
                asOnClickCommandConvertTableSetting();
                break;
            case "commandBack":
                // 「戻る」ボタン (日別売上予算入力画面 遷移)
                asOnClickCommandBack(isModified_formatSettingMeisaiForm);
                break;
            case "actionSortOrderNumber":
                // 「No順並べ替え」ボタン
                asOnClickActionSortOrder(this.id);
                break;
            case "actionSortOrderRowNumber":
                // 「列番号順並べ替え」ボタン
                asOnClickActionSortOrder(this.id);
                break;
            case "commandInsert":
                // 「登録」ボタン
                asOnClickActionUpdateTran(CON_SHORI_KUBUN_INSERT);
                break;
            case "commandUpdate":
                //「更新」ボタン
                asOnClickActionUpdateTran(CON_SHORI_KUBUN_UPDATE);
                break;
            case "commandDelete":
                // 「削除」ボタン
                asOnClickActionUpdateTran(CON_SHORI_KUBUN_DELETE);
                break;
            case "actionResetUploadMain":
            case "actionResetUploadMain_under":
                //入力リセット
                if (confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                    asInitialize(true);
                }
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * データ種別セレクトイベント割り当て
     */
    //   ::データ種別セレクト変更時
    $(document).on("change", "#dataKindSelect", function () {
        asChangeDataKindSelect(this);
    });

    /*--------------------
     * パターン詳細部フォームイベント割り当て
     */
    //   ::明細ヘッダ行固定処理
    $(window).scroll(function () {
        var $detailTable = $("#detailTable");
        if ($detailTable.length) {
            var detailTableTop = $detailTable.offset().top - 90;
            var offsetWidth = jQuery(window).scrollLeft();
            if (jQuery(window).scrollTop() > detailTableTop) {
                $("#detailHeaderContainer").css({"left": -offsetWidth}).show();
            } else {
                $("#detailHeaderContainer").hide();
            }
        }
    });

    //   ::編集フラグの有効可
    $(document).on("change", "#patternDetailForm input, #patternDetailForm select", function () {
        isModified_formatSettingMeisaiForm = true;
    });

    /*--------------------
     * アップロード履歴レイヤのバインド情報読み込み
     */
    asBindForUpdateHistoryLayer();

    return true;
}

/**
 * アップロードボタン押下時処理(ページリロードを行う)
 *
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asOnClickCommandUpload() {
    asProgramIdPageMove("./tafc20", isModified_formatSettingMeisaiForm);
}

/**
 * フォーマット設定ボタン押下時処理
 *
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asOnClickCommandFormatSetting() {
    asProgramIdPageMove("./tafc21", isModified_formatSettingMeisaiForm);
}

/**
 * 変換表設定ボタン押下時処理
 *
 * @version Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asOnClickCommandConvertTableSetting() {
    asProgramIdPageMove("./tafc22", isModified_formatSettingMeisaiForm);
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書き★
 *
 * @param vResetFlg リセット時のみtrue
 * @version Rev 18.3.28  No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        patternDetailForm.reset();
    }
    // 編集フラグの初期化
    isModified_formatSettingMeisaiForm = false;

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandUpload, #commandFormatSetting, #commandConvertTableSetting, #commandUploadHistory, #commandBack").removeClass("display-none");
    }

    //パターン明細divをロード
    asLoadView02Div(null);
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version Rev 18.3.28  No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_formatSettingMeisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
    }
    return true;
}

//----- 以下、画面固有関数

/**
 * データ種別セレクト変更時処理
 *
 * @param vObj データ種別セレクトのオブジェクト
 * @version Rev 18.3.28  No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asChangeDataKindSelect(vObj) {

    /* 入力内容の破棄確認を実施 */
    if (isModified_formatSettingMeisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            /* セレクトの値を元に戻す処理 */
            $(vObj).val($("#dataKind_patternDetailForm").val());
            return false;
        }
    }
    // 編集フラグの初期化
    isModified_formatSettingMeisaiForm = false;

    $("#sortButtonId").val("");
    asLoadView02Div(null);
}

/**
 * 並び替えボタン押下時処理
 *
 * @param vId 押されたボタンのID
 * @version Rev 18.3.28  No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asOnClickActionSortOrder(vId) {
    if (!afValidatePatternDetailForm()) {
        return false;
    }

    $("#sortButtonId").val(vId);
    asLoadView02Div(patternDetailForm);
}

/**
 * パターン詳細(URL_LOAD_VIEW02)の読み込み処理。
 *
 * @version Rev 18.3.28  No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asLoadView02Div(vForm) {
    //Ajax呼び出し
    aspit.openLoadingWait();
    asHideMainMessage();

    var xMergeData = [
        {"name": "dataKind", "value": $("#dataKindSelect").val()}
        , {"name": "sortButtonId", "value": $("#sortButtonId").val()}
    ];

    aspit.load({
        selector: "#resultContainer"
        , name: "asLoadView02Div"
        , url: URL_LOAD_VIEW02
        , data: aspit.getFormData(vForm, xMergeData, null)
        , success: asLoadView02Div_success
        , error: asLoadView02Div_error
        , complete: asLoadView02Div_complete
    });
}

/**
 * asLoadView02Divの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.3.28  No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asLoadView02Div_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();

            if($("#flgKigyoSettingsNotExist").val() === "1"){
                $("#commandInsert").removeClass("display-none");
                $("#commandUpdate , #commandDelete").addClass("display-none");
            }else{
                $("#commandInsert").addClass("display-none");
                $("#commandUpdate , #commandDelete").removeClass("display-none");
            }

            /* 「省略時説明表示区分」をもとに備考上部の説明の表示切替を行う */
            if($("#descriptionDisplayFlg_" + $("#dataKindSelect").val()).val() === "1"){
                $(".biko-label").css("display","");
            }else{
                $(".biko-label").css("display","none");
            }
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
 * asLoadView02Divのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.3.28  No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asLoadView02Div_error(responseText, textStatus, jqXHR) {
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * asLoadView02Divの終了処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version Rev 18.3.28  No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asLoadView02Div_complete(responseText, textStatus, jqXHR) {
    aspit.closeLoadingWait();
}

/**
 * パターン詳細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.3.28  No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function afValidatePatternDetailForm() {
    var requireFlg;     //必須フラグ
    var $rowNumberObj;  //列番号Object
    var arrayRowNumber = []; //重複チェック用 行番号配列

    var detailCount = $("#detailCount").val() - 0;
    for (var xIdx = 0; xIdx < detailCount; xIdx++) {
        //必須フラグを設定
        requireFlg = ($("#requiredFlg_" + xIdx).val() === "1");

        //ﾍｯﾀﾞ項目名
        //   ::禁則文字チェック,カンマ除去,全角文字数チェック
        if (!aspit.validateMaxLength($("#headerItemName_" + xIdx), "ヘッダ項目名", 50, {
                "trim": true,
                "removeQuote": true,
                "removeComma": true
            })) {
            return false;
        }

        //列番号
        //   ::必須チェック
        $rowNumberObj = $("#rowNumber_" + xIdx);
        if (requireFlg) {
            if (!aspit.validateNotEmpty($rowNumberObj, "列番号")) {
                return false;
            }
        }
        //   ::数値チェック(整数チェック,正数チェック,桁数チェック)
        if (!aspit.validateNumeric($rowNumberObj, "列番号", 3, 0, 1)) {
            return false;
        }

        //  ::重複チェック（表示明細に同一列番号が存在する場合NG）
        if ($.inArray($rowNumberObj.val(), arrayRowNumber) > -1 && $rowNumberObj.val() !== "") {
            alert("列番号が重複しています。");
            $rowNumberObj.focus();
            return false;
        }
        //  列番号の値を重複検査用Arrayに追加
        arrayRowNumber.push($rowNumberObj.val());
    }

    //チェックOK
    return true;
}

/**
 * 「登録」「更新」「削除」ボタン押下時処理。
 *
 * @param vShoriKubun   CON_SHORI_KUBUN_DELETE : 削除
 *                       CON_SHORI_KUBUN_INSERT : 登録
 *                       CON_SHORI_KUBUN_UPDATE : 更新
 * @version Rev 18.3.28  No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asOnClickActionUpdateTran(vShoriKubun) {

    /* 登録・更新を行う場合は明細チェックを行う */
    if (vShoriKubun === CON_SHORI_KUBUN_INSERT || vShoriKubun === CON_SHORI_KUBUN_UPDATE) {
        if (!afValidatePatternDetailForm()) {
            return false;
        }
    }

    var xConfirmMessage = "";
    switch (vShoriKubun) {
        case CON_SHORI_KUBUN_DELETE:
            xConfirmMessage = getAspitMessage(CODE_CONFIRM_DELETE);
            break;
        case CON_SHORI_KUBUN_INSERT:
            xConfirmMessage = getAspitMessage(CODE_CONFIRM_INSERT);
            break;
        default:
            xConfirmMessage = getAspitMessage(CODE_CONFIRM_UPDATE);
            break;
    }

    if (!confirm(xConfirmMessage)) {
        return;
    }

    /* 送信パラメータに、登録・更新・削除を区分けする値を追加 */
    var $dataKindSelect = $("#dataKindSelect");
    var xMergeData = [
        {"name": "shoriKubun", "value": vShoriKubun}
        , {"name": "dataKind", "value": $dataKindSelect.val()}
        , {"name": "dataKindName", "value": $dataKindSelect.find(":selected").text()}
    ];

    asUpdateTranByWork(aspit.getFormData(patternDetailForm, xMergeData, null));
}

/**
 * [ajax(json)]登録・更新・削除の本処理(ajax)を実施
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.3.28  No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asUpdateTranByWork(vData) {

    //パターン詳細の明細画面を非表示にする
    $("#resultContainer").hide();

    asHideMainMessage();
    //処理待ち画像表示
    aspit.openLoadingWait();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateTranByWork"
        , url: URL_UPDATE_TRAN_BY_WORK
        , data: vData
        , success: function (json) { // 正常系処理
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    //パターン明細divを再ロード
                    asLoadView02Div(null);
                    //更新結果メッセージを表示
                    asShowMainMessage(json.resultMessage);
                    break;
                default: //CODE_DB_ERROR
                    //更新結果メッセージを表示
                    asShowMainMessage(json.resultMessage);
                    aspit.closeLoadingWait();
                    break;
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
        , complete: function () { // Ajax終了時処理
            isModified_formatSettingMeisaiForm = false;
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.3.28  No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 藤本
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}
