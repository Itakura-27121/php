/*global formBackToMenu: false */
/*global searchForm: false */
/*global downloadFileForm: false */
/*global meisaiForm: false */
/*global insertForm: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global URL_LOAD_VIEW02: false */
/*global URL_LOAD_VIEW03: false */
/*global URL_UPDATE: false */
/*global URL_INSERT: false */
/*global URL_PREVIEW: false */
/*global URL_WAIT_PDF: false */

//TODO: 各プログラムではプロトタイプの処理の残骸が残らないようにしてください。

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} protoCodeFrom
 * @property {Object} protoCodeTo
 * @property {Object} protoCodeList
 * @property {Object} protoCodeMethod
 * @property {Object} protoName
 * @property {Object} protoAmount
 * @property {Object} rangeOfUpdateDate
 * @property {Object} pageLimit
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} downloadFileForm
 * @property {Object} fileName
 * @property {Object} isFileServer
 */

/**
 * 「プロトタイプ」画面用JavaScriptファイル
 *
 * @version {History}
 */

//DateObj
var dateUpdateDateFrom;
var dateUpdateDateTo;
var dateRangeDateFrom;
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
 * @version {History}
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
            case "commandPreviewPdf":
                //プレビュー（コマンドリスト）
                asOnClickPreviewPdf(false);
                break;
            case "commandDownloadFileServerPdf":
                //履歴<br>PDFのDL（コマンドリスト）
                downloadFileForm.fileName.value = "Dummy.pdf";
                downloadFileForm.isFileServer.value = 1;
                downloadFileForm.submit();
                break;
            case "commandDownloadFile":
                //ファイルＤＬ（コマンドリスト）
                downloadFileForm.fileName.value = "";
                downloadFileForm.isFileServer.value = 0;
                downloadFileForm.submit();
                break;
            case "commandUpdate":
                //更新（コマンドリスト）
                asOnClickUpdateData();
                break;
            case "commandConfigurePdf":
                //帳票設定（コマンドリスト）
                alert("帳票設定。");
                break;
            case "commandBackToMenu":
                //メニューに戻る（コマンドリスト）
                if (aspit.isFunction(afConfirmForPageClosing) && !afConfirmForPageClosing()) {
                    break;
                }
                formBackToMenu.submit();
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                aspit.toggleSearchBlock();
                break;
            case "actionToggleOptionCriteria":
                //検索オプションの開閉（抽出条件コンテンツ）
                aspit.toggleTargetBlock($("#optionCriteria"), "検索オプション", $("#actionToggleOptionCriteriaText"), $("#actionToggleOptionCriteriaSymbol"));
                break;
            case "img_updateDateFrom_calender":
                //更新日付(From)（抽出条件コンテンツ・カレンダー） '%>
                dateUpdateDateFrom.openCalendar();
                break;
            case "img_updateDateTo_calender":
                //更新日付(To)（抽出条件コンテンツ・カレンダー） '%>
                dateUpdateDateTo.openCalendar();
                break;
            case "img_rangeDateFrom_calender":
                //日付範囲(From)（抽出条件コンテンツ・カレンダー） '%>
                dateRangeDateFrom.openCalendar();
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
            case "meisai_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.deleteFlag").prop("checked", true);
                break;
            case "meisai_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.deleteFlag").prop("checked", false);
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;

        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    return true;
}


/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version {History}
 */
function afConfirmForPageClosing() { // jshint ignore:line
    return true;
}

//掲示板マスタ検索一覧画面
$(function(){

	$('#masterkensaku').on('click',function(){
		// ◆ 入力チェック ◆
		// キーワード - SQL不正文字列チェック
		var xValue=document.frmKensaku.apstrKeyword.value;
		var codeCheck = $('#CodeFrom').val() + $('#CodeTo').val();

		while(xValue.search("[']")!=-1){
			xValue=xValue.replace("'", "");
		}

		while(xValue.search('["]')!=-1){
			xValue=xValue.replace('"', '');
		}
		document.frmKensaku.apstrKeyword.value = xValue;
		//コード入力チェック
		if(codeCheck.match( /[^0-9]+/ )){
			alert("コードは半角4桁以内で入力してください。");
			$('#CodeFrom').focus();
			return false;
		}
		//コード範囲チェック
		if($('#CodeFrom').val() != "" && $('#CodeTo').val() != ""){
			if($('#CodeFrom').val() - 0 > $('#CodeTo').val() - 0){
				alert("コードの範囲指定に誤りがあります。");
				$('#CodeFrom').focus();
				return false;
			}
		}
		if (xValue != "" && $('#bbsName').val().bytes() > 20){
			alert('掲示板名称は半角20字(全角10字)以内で入力してください。');
			$('#bbsName').focus();
			return false;
		}
		frmKensaku.submit();
	});

	  //ページセレクト
	$('.senipage').change(function(){
		var page = $(this).val();

		$("<input>", {
			type: 'hidden',
			name: 'hidMovePage2',
			value: page
		}).appendTo('#hidform');
		//ページング用フォームをサブミット
		hidform.submit();
	});

	//表示件数
	$('.kensu').change(function(){
		var kensu = $(this).val();

		//検索条件部とのリンク
		$('#pagelimit').val(kensu);

		$("<input>", {
			type: 'hidden',
			name: 'hidDispNum2',
			value: kensu
		}).appendTo('#hidform');

		//ページングリセット用
		$("<input>", {
			type: 'hidden',
			name: 'hidMovePage2',
			value: 1
		}).appendTo('#hidform');

		//ページング用フォーム(引継ぎデータetc)をサブミット
		hidform.submit();
	});

});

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
        frmKensaku.reset();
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

window.addEventListener("message", receiveSize, false);
function receiveSize(e, id) {
	document.getElementById("header1").style.height = e.data + "px";
	$('#contents2,#contents1').height((window.innerHeight - document.getElementById("header").clientHeight));
	if ($('#buttonContainer').offset().top > 100) {
		$('#detailHeaderContainer').css("top", $('#header').height() + $('#buttonContainer').height() + $('#side').height());
	} else {
		$('#detailHeaderContainer').css("top", $('#header').height() + $('#buttonContainer').height());
	}

}
//Byte計算
String.prototype.bytes = function () {
	var length = 0;
	for (var i = 0; i < this.length; i++) {
		var c = this.charCodeAt(i);
		if ((c >= 0x0 && c < 0x81) || (c === 0xf8f0) || (c >= 0xff61 && c < 0xffa0) || (c >= 0xf8f1 && c < 0xf8f4)) {
			length += 1;
		} else {
			length += 2;
		}
	}
	return length;
};
