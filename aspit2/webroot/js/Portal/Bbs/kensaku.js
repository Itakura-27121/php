/*global searchForm: false */
/*global searchForm: false */
/*global URL_LOAD_VIEW02: false */
/*global URL_LOAD_VIEW03: false */
/*global URL_UPDATE: false */
/*global URL_UPDATE_CHECK: false */


var dateUpdateDateFrom;
var dateUpdateDateTo;
/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} pageLimit
 */


//編集フラグ
var isModified_searchForm;

//選択入力チェック用
var selectCount;

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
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
            case "img_apintFrom_calender":
                //更新日付(From)（抽出条件コンテンツ・カレンダー） '%>
                dateUpdateDateFrom.openCalendar();
                break;
            case "img_apintTo_calender":
                //更新日付(To)（抽出条件コンテンツ・カレンダー） '%>
                dateUpdateDateTo.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                $(this).parents('form').submit()
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button").prop("disabled", false);
        }, 100);
    });

    dateUpdateDateFrom = aspit.getDateObj("apintFrom", "掲載日(開始)");
    dateUpdateDateFrom.minYear = MIN_YEAR;
    dateUpdateDateFrom.maxYear = MAX_YEAR;
    dateUpdateDateFrom.layerLevel = 1;
    dateUpdateDateTo = aspit.getDateObj("apintTo", "掲載日(終了)");
    dateUpdateDateTo.minYear = MIN_YEAR;
    dateUpdateDateTo.maxYear = MAX_YEAR;
    dateUpdateDateTo.layerLevel = 1;

    //検索フォーム：更新日付・From～To
    $(document).on("change", "[id^=apintFrom]", dateUpdateDateFrom.setWeekName);
  	$(document).on("change", "[id^=apintTo]", dateUpdateDateTo.setWeekName);

    dateUpdateDateFrom.setWeekName();
    dateUpdateDateTo.setWeekName();


	$('select[name="apintCategoryCd"], select[name="selCategory"]').change(function(){
		$('#keiziban').load('/' + CLIENT_PHP_BASE + '/portal/bbsint/getKeizibanSelect/'+$(this).val());
	});

	$('#searchForm').submit(function(){
		return afValidateSearchForm();
	});

    return true;
}

function afValidateSearchForm(){
	if($('#searchKeyword').val() != ''
		&& $('input[name="apblnKeywordChkTitle"],input[name="apblnKeywordChkNaiyou"],input[name="apblnKeywordChkToukou"]').filter(":checked").length == 0){
		alert('検索ワード入力時は、「タイトル」「内容」「投稿者」のいずれかの検索対象にチェックを入れてください。');
		return false;
	}

    //名称：全角文字数チェック(30)
    var $protoName = $('#searchKeyword');
    var value = aspit.convertByRule($protoName.val(), false);
    $protoName.val(value);
    if (value !== "" && !aspit.isValidMaxLength(value, 40)) {
    	alert('検索ワードは半角40字(全角20字)以内で入力してください。');
        return false;
    }

    //更新日付：日付妥当性チェック・大小比較チェック
    //範囲指定
    if (!aspit.validateDateByPrefix("apintFrom", "掲載日(開始)")) {
        return false;
    }
    if (!aspit.validateDateByPrefix("apintTo", "掲載日(終了)")) {
        return false;
    }
    if (!aspit.validateCompareDateByPrefix("apintFrom", "apintTo", "投稿期間")) {
        return false;
    }
    //チェックOK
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
    }else{
        //表示制御
        initSearchBlock();
    }

    //クッキー値の適用
    $("#pageLimit").val(aspit.loadCookie("pageLimit", 10));

    if (!vResetFlag) {
        //コマンドボタンの表示制御
        $("#commandPreviewPdf, #commandInsertNewData, #commandConfigurePdf").removeClass("display-none");
    }
    aspit.closeLoadingWait();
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
    if (!afValidatesearchForm()) {
        return;
    }

    isModified_searchForm = false;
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

function isDate (pYear, pMonth, pDay) {
	  const date = new Date(pYear, pMonth - 1, pDay);
	  if (pYear !== String(date.getFullYear()) || pMonth !== ('0' + (date.getMonth() + 1)).slice(-2) || pDay !== ('0' + date.getDate()).slice(-2)) {
	    return false;
	  } else {
	    return true;
	  }
}
