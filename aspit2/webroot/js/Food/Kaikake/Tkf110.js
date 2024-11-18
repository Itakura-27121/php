/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_VIEW02: false */
/*global URL_LOAD_VIEW03: false */
/*global URL_UPDATE: false */
/*global URL_UPDATE_CHECK: false */
/*global popupFormTkf120: false */
/*global URL_BLANK: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} pageLimit
 */

/**
 * 「買掛締」画面用JavaScriptファイル
 *
 * このファイルの修正時はconfig\aspit-global-function.phpを更新すること！！
 *
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 * @version  Rev 20.8.27  No.152 PHPバージョンアップ（s-1065） by 髙橋
 * @version Rev 24.11.15 V2A9-1056 売掛照合と買掛照合のPHP化対応（s-1333） by 高柳
 */

//編集フラグ
var isModified_meisaiForm;

//選択入力チェック用
var selectCount;

// ポップアップウィンドウ
var windowPopupTkf120;

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 * @version Rev 24.11.15 V2A9-1056 売掛照合と買掛照合のPHP化対応（s-1333） by 高柳
 */
function afOnloadOnce() { // jshint ignore:line
    if ($("#waiting").length) {
        setTimeout(function () {
            window.location.reload();
        }, 10000);
        return false;
    }
    if (!$("#criteriaTable").length) {
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button", function () {
        $(".text-button, .image-button").prop("disabled", true);
        switch (this.id) {
            case "commandUpdate":
                //実行（コマンドリスト）
                asOnClickExecute();
                break;
            case "commandKaikakeShogo":
                //買掛照合（コマンドリスト）
                asOnClickKaikakeShogo();
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                $(function () {
                    aspit.toggleSearchBlock();
                });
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
            case "meisai_first":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "first");
                break;
            case "meisai_prev":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "prev");
                break;
            case "meisai_next":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "next");
                break;
            case "meisai_last":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "last");
                break;
            case "selectToggleOn":
                //選択区分全選択（明細部）
                asOnClickSelectAllSelectKubun(true);
                break;
            case "selectToggleOff":
                //選択区分全選択解除（明細部）
                asOnClickSelectAllSelectKubun(false);
                break;
            case "alertToggleOn":
                //通知区分全選択（明細部）
                asOnClickSelectAllAlertKubun(true);
                break;
            case "alertToggleOff":
                //通知区分全選択解除（明細部）
                asOnClickSelectAllAlertKubun(false);
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button").prop("disabled", false);
        }, 100);
    });

    //画面を閉じるときにポップアップも閉じる
    $(window).on("unload", function () {
        if (windowPopupTkf120) {
            windowPopupTkf120.close();
        }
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
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input, #meisaiForm select", function () {
        isModified_meisaiForm = true;
    });
    //選択項目にチェックを付けたレコードの総数をカウントする
    $(document).on("change", ".selectKubun", function () {
        if ($(this).prop("checked") === true) {
            selectCount++;
        } else {
            selectCount--;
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
 * @param vResetFlag リセット時のみtrue
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 */
function asInitialize(vResetFlag) {
    if (vResetFlag) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }

    //クッキー値の適用
    $("#pageLimit").val(aspit.loadCookie("pageLimit", 10));
    //表示制御
    aspit.toggleSearchBlock(true);

    if (!vResetFlag) {
        //コマンドボタンの表示制御
        $("#commandPreviewPdf, #commandInsertNewData, #commandConfigurePdf").removeClass("display-none");
    }
    aspit.closeLoadingWait();
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "買掛締画面"))) {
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
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    return true;
}

//----- 以下、画面固有関数
/**
 * 実行ボタン押下時処理。
 *
 * @version Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 */
function asOnClickExecute() {
    //一番上にスクロールさせる
    jQuery(window).scrollTop(0);

    //入力検索条件を検証する
    if (!afValidateMeisaiForm()) {
        return;
    }

    //処理待ち画像表示
    aspit.openLoadingWait();

    var xMessage = "";
    var xShimeKubunName = "";
    var xShoriKubunName = "";

    if ($("#meisai_ShimeKubun").val() === "0") {
        xShimeKubunName = "本";
    } else {
        xShimeKubunName = "仮";
    }
    if ($("#meisai_ShoriKubun").val() === "0") {
        xShoriKubunName = "締処理";
    } else {
        xShoriKubunName = "締解除処理";
    }

    var xData = aspit.getFormData(meisaiForm, null, null);
    //Ajax呼び出し（実行確認）
    aspit.ajaxJSON({
        name: "asOnClickExecute"
        , url: URL_UPDATE_CHECK
        , data: xData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {bool} resultFlag
             * @property {bool} resultCode
             */
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    var objectShimeM = $("#meisai_ShimeM");
                    var xShimeM = objectShimeM.val().length === 1 ? "0" + objectShimeM.val() : objectShimeM.val();
                    var xShimeKubun = $("#meisai_ShimeKubun").val();
                    var xShoriKubun = $("#meisai_ShoriKubun").val();
                    var xDenshiChoboKubun = $("#denshiChoboUseKubun").val();

                    //確認メッセージの生成
                    var isanFlag = json.resultFlag && xShoriKubun === "0";
                    var denshiChoboFlag = xShimeKubun === "0" && xShoriKubun === "0" && xDenshiChoboKubun === "1" && $("#denshiChoboUseStartYM").val() <= ($("#meisai_ShimeY").val() + "/" + xShimeM);
                    if (isanFlag) {
                        xMessage = "違算が残っている仕入先がありますが、\nこのまま" + xShimeKubunName + xShoriKubunName + "を実行してよろしいですか？";
                        if (!confirm(xMessage)) {
                            break;
                        }
                    }
                    if (denshiChoboFlag) {
                        xMessage = "本締処理は解除できません。このまま実行してよろしいですか？";
                        if (!confirm(xMessage)) {
                            break;
                        }
                    }
                    if (!isanFlag && !denshiChoboFlag) {
                        xMessage = xShimeKubunName + xShoriKubunName + "を実行してよろしいですか？";
                        if (!confirm(xMessage)) {
                            break;
                        }
                    }
                    //更新実行
                    asUpdate(xData);
                    break;
                default:
                    //明細・実行ボタンを非表示化
                    $("#resultContainer").hide();
                    $("#commandUpdate").addClass("display-none");
                    asShowMainMessage(getAspitMessage(json.resultCode));
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            aspit.toggleSearchBlock(false);
        }
    });
    isModified_meisaiForm = false;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 20.8.27  No.152 PHPバージョンアップ（s-1065） by 髙橋
 */
function asUpdate(vData) {
    //明細Div・コマンドボタン・検索ボタン・メッセージを非表示
    $("#resultContainer").hide();
    $("#commandUpdate").addClass("display-none");
    $("#actionSearch").addClass("display-none");
    asHideMainMessage();

    //処理待ち画像表示
    aspit.openLoadingWait();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdate"
        , url: URL_UPDATE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {string} shoriId
             * @property {bool} exeStatusFlag
             */
            if (json.exeStatusFlag) {
                window.location.reload();
            } else {
                if (json.resultMessage !== "") {
                    asShowMainMessage(json.resultMessage);
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    //検索ボタン表示
                    $("#actionSearch").removeClass("display-none");
                } else if (json.resultCode === CODE_SUCCESSFUL) {
                    $("#shoriId").val(json.shoriId);
                    $("#meisaiShoriId").val(json.shoriId);
                    $("#batchId").val(json.batchId);
                    setTimeout(function () {
                        asUpdateCheck(vData);
                    }, 1000);
                }
            }
        }
        , error: function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            //検索ボタン表示
            $("#actionSearch").removeClass("display-none");
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            aspit.toggleSearchBlock(false);
            //カウント初期化
            selectCount = 0;
        }
    });
}

/**
 * 更新実行処理。
 *
 * @version Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 */
function asUpdateCheck() {
    var xData = aspit.getFormData(meisaiForm, null, null);
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.load({
        selector: "#exeStatusMessageContainer"
        , name: "asExecuteCheck"
        , url: URL_LOAD_VIEW03
        , data: xData
        , success: function () {
            asUpdateCheck_success(xData);
        }
        , error: asSearchMeisai_error
        , complete: asSearchMeisai_complete
    });
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 */
function asUpdateCheck_success(vData) {
    var view03Check = $("#view03Check");
    if (view03Check.val() === "success") {
        aspit.closeLoadingWait();
        //検索ボタン表示
        $("#actionSearch").removeClass("display-none");
        //処理完了（再検索）
        $("#idSearchAgainFlag").val("true");
        asSearchMeisai(aspit.getFormData(searchForm, null, null));
    } else if (view03Check.val() === "process") {
        aspit.closeLoadingWait();
        //処理中（10秒おきに再チェック）
        $("#exeStatusMessageContainer").show();
        setTimeout(function () {
            asUpdateCheck(vData);
        }, 10000);
    } else if (view03Check.val() === "retry") {
        //バッチ起動チェックエラー（1秒後リトライ）
        var objRetryCount = $("#retryCount");
        var numRetryCount = parseInt(objRetryCount.val()) + 1;
        objRetryCount.val(numRetryCount);
        setTimeout(function () {
            asUpdateCheck(vData);
        }, 1000);
    } else {
        aspit.closeLoadingWait();
        //検索ボタン表示
        $("#actionSearch").removeClass("display-none");
        //処理中エラー
        asShowMainMessage($("#view03CheckErrorMessage").val());
        $("#exeStatusMessageContainer").hide();
    }
}

/**
 * 検索実行ボタン押下時処理。
 *
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 */
function asOnClickSearchExecute() {
    //一番上にスクロールさせる
    // noinspection JSValidateTypes
    $(window).scrollTop(0);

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

    //検索条件をhidden値にセット
    asSetSearchDataToHidden();

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());

    //検索実行
    selectCount = 0;
    $("#idSearchAgainFlag").val("false");
    asSearchMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 検索条件をhidden値にセットする
 *
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 */
function asSetSearchDataToHidden() {
    var $searchForm = $("#searchForm");
    $("#search_PageLimit").val($searchForm.find("[name=pageLimit_input]").val());
    $("#search_ShoriKubun").val($searchForm.find("[name=shoriKubun_input]:checked").val());
    $("#search_ShimeY").val($searchForm.find("[name=shimeY_input]").val());
    $("#search_ShimeM").val($searchForm.find("[name=shimeM_input]").val());
    $("#search_ShimeD").val($searchForm.find("[id=shimeD_input]").val());
    if ($("#isKariShimeKigyo").length === 0) {
        $("#search_ShimeKubun").val($searchForm.find("[name=shimeKubun_input]:checked").val());
    }
}

/**
 * 買掛照合ボタン押下時処理。
 *
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 * @version  Rev 20.9.3   No.152 PHPバージョンアップ（s-1065） by 吉村み
 * @version Rev 24.11.15 V2A9-1056 売掛照合と買掛照合のPHP化対応（s-1333） by 高柳
 */
function asOnClickKaikakeShogo() {
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "買掛締画面"))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    if (windowPopupTkf120 && !windowPopupTkf120.closed) {
        windowPopupTkf120.close();
    }
    windowPopupTkf120 = aspit.openWindow(URL_BLANK, "popupTkf120", 900, 800);
    popupFormTkf120.submit();
}


/**
 * 明細部のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 */
function asStartMeisaiPagination(vObj, vPaginatorName) {
    //検索実行
    asSearchMeisai(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 選択区分全選択 / 全選択解除ボタン押下処理
 *
 * @param vSelectOrCancel （true:全選択  false:全選択解除）
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 */
function asOnClickSelectAllSelectKubun(vSelectOrCancel) {
    /* 全選択 / 全選択解除 */
    $(meisaiForm).find("input.selectKubun").prop("checked", vSelectOrCancel);
    //ボタン押下情報を付与して明細更新処理
    if (vSelectOrCancel) {
        var xNumberOfRow = parseInt($("#idNumberOfRow").val());
        if (xNumberOfRow !== 0) {
            //選択チェックボックスが一つでも存在すれば全選択処理
            isModified_meisaiForm = true;
            selectCount = xNumberOfRow;
            $("#selectKubunAllCheck").val("add");
        }
    } else {
        selectCount = 0;
        $("#selectKubunAllCheck").val("remove");
    }
    asStartMeisaiPagination(this, "");
}

/**
 * 通知区分全選択 / 全選択解除ボタン押下処理
 *
 * @param vSelectOrCancel （true:全選択  false:全選択解除）
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 */
function asOnClickSelectAllAlertKubun(vSelectOrCancel) {
    /* 全選択 / 全選択解除 */
    $(meisaiForm).find("input.alertKubun").prop("checked", vSelectOrCancel);
    //ボタン押下情報を付与して明細更新処理
    if (vSelectOrCancel) {
        var xNumberOfRow = parseInt($("#idNumberOfRow").val());
        if (xNumberOfRow !== 0) {
            //選択チェックボックスが一つでも存在すれば全選択処理
            isModified_meisaiForm = true;
            $("#alertKubunAllCheck").val("add");
        }
    } else {
        $("#alertKubunAllCheck").val("remove");
    }
    asStartMeisaiPagination(this, "");
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 */
function afValidateSearchForm() {
    /* 締日の入力チェック */
    if (!$("#shimeD_input").val()) {
        alert("締日を選択してください。");
        return false;
    }

    return true;
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 */
function afValidateMeisaiForm() {
    if (selectCount <= 0) {
        alert("「選択」項目を１つ以上選択してください");
        return false;
    }
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 */
function asSearchMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    asHideMainMessage();
    if ($("#selectKubunAllCheck").val() === "false" && $("#alertKubunAllCheck").val() === "false") {
        //明細Div・コマンドボタン・メッセージを非表示
        $("#commandUpdate").addClass("display-none");
        $("#resultContainer").empty().hide();
    }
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
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 */
function asSearchMeisai_success(responseText, textStatus, jqXHR) {
    var resultMode = $("#hidResultMode").val();
    var resultMessage = $("#hidResultMessage").val();
    var validateDenshiChoboData = $("#validateDenshiChoboData").val();
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
    switch (resultMode) {
        case "":
            if (validateDenshiChoboData === "false") {
                alert("電子帳簿保存データが存在するため本締解除処理は行えません。");
            } else {
                //明細Div・コマンドボタンを表示
                $("#resultContainer").show();
                $("#commandUpdate").removeClass("display-none");
            }
            break;
        case "again":
            if (validateDenshiChoboData === "false") {
                alert("電子帳簿保存データが存在するため本締解除処理は行えません。");
            } else {
                //明細Div・コマンドボタンを表示
                $("#resultContainer").show();
                $("#commandUpdate").removeClass("display-none");
                asShowMainMessage(resultMessage);
            }
            break;
        case "waiting":
            if ($("#waiting").val().length > 0) {
                window.location.reload();
            }
            break;
        default:
            asShowMainMessage(resultMessage);
    }
}

/**
 * asSearchMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 */
function asSearchMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
    //検索ボタン表示
    $("#actionSearch").removeClass("display-none");
}

/**
 * asSearchMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 */
function asSearchMeisai_complete(responseText, textStatus, jqXHR) {
    if ($("#validateDenshiChoboData").val() !== "false") {
        //検索条件入力部非表示化
        aspit.toggleSearchBlock(false);
    }
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}
