var dateUpdateDateFrom;
var dateUpdateDateTo;

var timer = false;
$(window).resize(function() {
    if (timer !== false) {
        clearTimeout(timer);
    }
    timer = setTimeout(function() {
        $('#buttonContainer').css("top", $('#header').height());
    }, 200);
});


$(function(){
	/*
	'************************************************************************
	'*  関数名     : ASPITからのお知らせ一覧　投稿ボタン処理
	'*  機能概要   : ASPITからのお知らせ一覧　投稿ボタン処理
	'*  引数       : なし
	'*  備考       : 一覧画面の投稿ボタンクリックで発火
	'*  更新履歴   :
	'************************************************************************
	*/
	$('#toukou').on('click', function(){
		this.disabled=true;
		frmOshirase.hidPhase.value='';
		frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/inf/toukou';
		frmOshirase.hidHoziCategory.value = frmOshirase.selCategory.value;
		frmOshirase.hidHoziToukouTaishou.value = frmOshirase.selToukoutaishou.value;
		frmOshirase.selCategory.value='';
		frmOshirase.selToukoutaishou.value='';
		frmOshirase.submit();
	});

	/*
	'************************************************************************
	'*  関数名     : ASPITからのお知らせ一覧　検索ボタン処理
	'*  機能概要   : ASPITからのお知らせ一覧　検索ボタン処理
	'*  引数       : なし
	'*  備考       : 一覧画面の検索ボタンクリックで発火
	'*  更新履歴   :
	'************************************************************************
	*/
	$('.kensaku').on('click', function(){
		$('#searchForm').submit();
	});
	

	$('#searchForm').submit(function(){
		fYear = $("#selKeisaiFrom_Y").val();
		fMonth = $("#selKeisaiFrom_M").val();
		fDay = $("#selKeisaiFrom_D").val();
		tYear = $("#selKeisaiTo_Y").val();
		tMonth = $("#selKeisaiTo_M").val();
		tDay = $("#selKeisaiTo_D").val();
		if (fYear == '' && fMonth == '' && fDay == '') {
			flg1 = false;
		} else if (fYear != '' && fMonth != '' && fDay != '') {
			if (!isDate(fYear, fMonth, fDay)) {
				alert('正しい日付を入力してください。');
				frmOshirase.elements['selKeisaiFrom_Y'].focus();
				return false;
			}
			flg1 = true;
		} else {
			alert('正しい日付を入力してください。');
			frmOshirase.elements['selKeisaiFrom_Y'].focus();
			return false;
		}
		if (tYear == '' && tMonth == '' && tDay == '') {
			flg2 = false;
		} else if (tYear != '' && tMonth != '' && tDay != '') {
			if (!isDate(tYear, tMonth, tDay)) {
				alert('正しい日付を入力してください。');
				frmOshirase.elements['selKeisaiTo_Y'].focus();
				return false;
			}
			flg2 = true;
		} else {
			alert('正しい日付を入力してください。');
			frmOshirase.elements['selKeisaiTo_Y'].focus();
			return false;
		}
		if (flg1 && flg2) {
			fromDate = fYear + fMonth + fDay;
			toDate = tYear + tMonth + tDay;
			if (fromDate > toDate) {
				alert('投稿期間の設定に誤りがあります。');
				frmOshirase.elements['selKeisaiFrom_Y'].focus();
				return false;
			}
		}
		// キーワード - SQL不正文字列チェック
		var xValue=$("#searchKeyword").val();
		while(xValue.search("[']")!=-1){
			xValue=xValue.replace("'", "");
		}
		while(xValue.search('["]')!=-1){
			xValue=xValue.replace('"', '');
		}
		document.frmOshirase.txtKeyword.value = xValue;
		if($("#chkTitle").is(':checked')==false && $("#chkNaiyou").is(':checked')==false
				&& $("#searchKeyword").val()!=''){
				alert("検索ワード入力時は、「タイトル」「内容」どちらかの検索対象にチェックを入れてください。");
				//$("#chkTitle").focus();
				return false;
		}
		frmOshirase.hidHoziKensu.value=$('.selHyoujiKensuList').val();
		//frmOshirase.hidHoziKensu.value=frmOshirase.selHyoujiKensuList.value;
		frmOshirase.hidRcdNumber.value=0;
	});


	/*
	'************************************************************************
	'*  関数名     : ASPITからのお知らせ一覧　最初のページ処理
	'*  機能概要   : ASPITからのお知らせ一覧　最初のページ処理
	'*  引数       : なし
	'*  備考       : 一覧画面の最初のページボタンクリックで発火
	'*  更新履歴   :
	'************************************************************************
	*/
	$('.firstPage').on('click', function(){
		//↓↓↓ページ遷移時は検索条件が変更されていても元の状態に戻す↓↓↓
		frmOshirase.selHyoujiKensuList.value=frmOshirase.hidHoziKensu.value;
		frmOshirase.selCategory.value=frmOshirase.hidHoziCategory.value;
		if(frmOshirase.hidHoziToukouTaishou.value > 0){
			frmOshirase.selToukoutaishou.value=frmOshirase.hidHoziToukouTaishou.value;
		}
		frmOshirase.txtKeyword.value=frmOshirase.hidHoziKeyword.value;
		$('input[name=rdoAndOr]').val([$('input[name=hidHoziAndOr]').val()]);
		$('input[name=chkTitle]').val([$('input[name=hidHoziTitle]').val()]);
		$('input[name=chkNaiyou]').val([$('input[name=hidHoziNaiyou]').val()]);
		frmOshirase.elements['selKeisaiFrom_Y'].value=frmOshirase.hidHoziDateFromY.value;
		frmOshirase.elements['selKeisaiFrom_M'].value=frmOshirase.hidHoziDateFromM.value;
		frmOshirase.elements['selKeisaiFrom_D'].value=frmOshirase.hidHoziDateFromD.value;
		frmOshirase.elements['selKeisaiTo_Y'].value=frmOshirase.hidHoziDateToY.value;
		frmOshirase.elements['selKeisaiTo_M'].value=frmOshirase.hidHoziDateToM.value;
		frmOshirase.elements['selKeisaiTo_D'].value=frmOshirase.hidHoziDateToD.value;
		$('input[name=rdoTemp]').val([$('input[name=hidHoziTemp]').val()]);
		$('input[name=chkJuyo]').val([$('input[name=hidHoziJuyo]').val()]);
		//↑↑↑ページ遷移時は検索条件が変更されていても元の状態に戻す↑↑↑
		frmOshirase.hidRcdNumber.value=0;
		frmOshirase.submit();
	});


	/*
	'************************************************************************
	'*  関数名     : ASPITからのお知らせ一覧　前のXX件処理
	'*  機能概要   : ASPITからのお知らせ一覧　前のXX件処理
	'*  引数       : なし
	'*  備考       : 一覧画面の前のXX件クリックで発火
	'*  更新履歴   :
	'************************************************************************
	*/
	$('.prevPage').on('click', function(){
		//↓↓↓ページ遷移時は検索条件が変更されていても元の状態に戻す↓↓↓
		frmOshirase.selHyoujiKensuList.value=frmOshirase.hidHoziKensu.value;
		frmOshirase.selCategory.value=frmOshirase.hidHoziCategory.value;
		if(frmOshirase.hidHoziToukouTaishou.value > 0){
			frmOshirase.selToukoutaishou.value=frmOshirase.hidHoziToukouTaishou.value;
		}
		frmOshirase.txtKeyword.value=frmOshirase.hidHoziKeyword.value;
		$('input[name=rdoAndOr]').val([$('input[name=hidHoziAndOr]').val()]);
		$('input[name=chkTitle]').val([$('input[name=hidHoziTitle]').val()]);
		$('input[name=chkNaiyou]').val([$('input[name=hidHoziNaiyou]').val()]);
		frmOshirase.elements['selKeisaiFrom_Y'].value=frmOshirase.hidHoziDateFromY.value;
		frmOshirase.elements['selKeisaiFrom_M'].value=frmOshirase.hidHoziDateFromM.value;
		frmOshirase.elements['selKeisaiFrom_D'].value=frmOshirase.hidHoziDateFromD.value;
		frmOshirase.elements['selKeisaiTo_Y'].value=frmOshirase.hidHoziDateToY.value;
		frmOshirase.elements['selKeisaiTo_M'].value=frmOshirase.hidHoziDateToM.value;
		frmOshirase.elements['selKeisaiTo_D'].value=frmOshirase.hidHoziDateToD.value;
		$('input[name=rdoTemp]').val([$('input[name=hidHoziTemp]').val()]);
		$('input[name=chkJuyo]').val([$('input[name=hidHoziJuyo]').val()]);
		//↑↑↑ページ遷移時は検索条件が変更されていても元の状態に戻す↑↑↑
//		frmOshirase.hidRcdNumber.value=((frmOshirase.hidNowPage.value - 1) * frmOshirase.hidHoziKensu.value - frmOshirase.hidHoziKensu.value);
		frmOshirase.hidRcdNumber.value=(($(".pageSelect").val() - 1) * frmOshirase.hidHoziKensu.value - frmOshirase.hidHoziKensu.value);
		frmOshirase.submit();
	});

	/*
	'************************************************************************
	'*  関数名     : ASPITからのお知らせ一覧　次のXX件処理
	'*  機能概要   : ASPITからのお知らせ一覧　次のXX件処理
	'*  引数       : なし
	'*  備考       : 一覧画面の次のXX件クリックで発火
	'*  更新履歴   :
	'************************************************************************
	*/
	$('.nextPage').on('click', function(){
		//↓↓↓ページ遷移時は検索条件が変更されていても元の状態に戻す↓↓↓
		frmOshirase.selHyoujiKensuList.value=frmOshirase.hidHoziKensu.value;
		frmOshirase.selCategory.value=frmOshirase.hidHoziCategory.value;
		if(frmOshirase.hidHoziToukouTaishou.value > 0){
			frmOshirase.selToukoutaishou.value=frmOshirase.hidHoziToukouTaishou.value;
		}
		frmOshirase.txtKeyword.value=frmOshirase.hidHoziKeyword.value;
		$('input[name=rdoAndOr]').val([$('input[name=hidHoziAndOr]').val()]);
		$('input[name=chkTitle]').val([$('input[name=hidHoziTitle]').val()]);
		$('input[name=chkNaiyou]').val([$('input[name=hidHoziNaiyou]').val()]);
		frmOshirase.elements['selKeisaiFrom_Y'].value=frmOshirase.hidHoziDateFromY.value;
		frmOshirase.elements['selKeisaiFrom_M'].value=frmOshirase.hidHoziDateFromM.value;
		frmOshirase.elements['selKeisaiFrom_D'].value=frmOshirase.hidHoziDateFromD.value;
		frmOshirase.elements['selKeisaiTo_Y'].value=frmOshirase.hidHoziDateToY.value;
		frmOshirase.elements['selKeisaiTo_M'].value=frmOshirase.hidHoziDateToM.value;
		frmOshirase.elements['selKeisaiTo_D'].value=frmOshirase.hidHoziDateToD.value;
		$('input[name=rdoTemp]').val([$('input[name=hidHoziTemp]').val()]);
		$('input[name=chkJuyo]').val([$('input[name=hidHoziJuyo]').val()]);
		//↑↑↑ページ遷移時は検索条件が変更されていても元の状態に戻す↑↑↑
		frmOshirase.submit();
	});

	/*
	'************************************************************************
	'*  関数名     : ASPITからのお知らせ一覧　最後のページ処理
	'*  機能概要   : ASPITからのお知らせ一覧　最後のページ処理
	'*  引数       : なし
	'*  備考       : 一覧画面の最後のページボタンクリックで発火
	'*  更新履歴   :
	'************************************************************************
	*/
	$('.lastPage').on('click', function(){
		//↓↓↓ページ遷移時は検索条件が変更されていても元の状態に戻す↓↓↓
		frmOshirase.selHyoujiKensuList.value=frmOshirase.hidHoziKensu.value;
		frmOshirase.selCategory.value=frmOshirase.hidHoziCategory.value;
		if(frmOshirase.hidHoziToukouTaishou.value > 0){
			frmOshirase.selToukoutaishou.value=frmOshirase.hidHoziToukouTaishou.value;
		}
		frmOshirase.txtKeyword.value=frmOshirase.hidHoziKeyword.value;
		$('input[name=rdoAndOr]').val([$('input[name=hidHoziAndOr]').val()]);
		$('input[name=chkTitle]').val([$('input[name=hidHoziTitle]').val()]);
		$('input[name=chkNaiyou]').val([$('input[name=hidHoziNaiyou]').val()]);
		frmOshirase.elements['selKeisaiFrom_Y'].value=frmOshirase.hidHoziDateFromY.value;
		frmOshirase.elements['selKeisaiFrom_M'].value=frmOshirase.hidHoziDateFromM.value;
		frmOshirase.elements['selKeisaiFrom_D'].value=frmOshirase.hidHoziDateFromD.value;
		frmOshirase.elements['selKeisaiTo_Y'].value=frmOshirase.hidHoziDateToY.value;
		frmOshirase.elements['selKeisaiTo_M'].value=frmOshirase.hidHoziDateToM.value;
		frmOshirase.elements['selKeisaiTo_D'].value=frmOshirase.hidHoziDateToD.value;
		$('input[name=rdoTemp]').val([$('input[name=hidHoziTemp]').val()]);
		$('input[name=chkJuyo]').val([$('input[name=hidHoziJuyo]').val()]);
		//↑↑↑ページ遷移時は検索条件が変更されていても元の状態に戻す↑↑↑
//		frmOshirase.hidRcdNumber.value=frmOshirase.lastPage.value;
		frmOshirase.hidRcdNumber.value=($(".lastPageNo").val() - 1) * frmOshirase.hidHoziKensu.value;
		frmOshirase.submit();
	});

	/*
	'************************************************************************
	'*  関数名     : ASPITからのお知らせ一覧　ページSELECT処理
	'*  機能概要   : ASPITからのお知らせ一覧　ページSELECT処理
	'*  引数       : なし
	'*  備考       : 一覧画面のページSELECT変更で発火
	'*  更新履歴   :
	'************************************************************************
	*/
	$('.pageSelect').on('change', function(){
		//↓↓↓ページ遷移時は検索条件が変更されていても元の状態に戻す↓↓↓
		frmOshirase.selHyoujiKensuList.value=frmOshirase.hidHoziKensu.value;
		frmOshirase.selCategory.value=frmOshirase.hidHoziCategory.value;
		if(frmOshirase.hidHoziToukouTaishou.value > 0){
			frmOshirase.selToukoutaishou.value=frmOshirase.hidHoziToukouTaishou.value;
		}
		frmOshirase.txtKeyword.value=frmOshirase.hidHoziKeyword.value;
		$('input[name=rdoAndOr]').val([$('input[name=hidHoziAndOr]').val()]);
		$('input[name=chkTitle]').val([$('input[name=hidHoziTitle]').val()]);
		$('input[name=chkNaiyou]').val([$('input[name=hidHoziNaiyou]').val()]);
		frmOshirase.elements['selKeisaiFrom_Y'].value=frmOshirase.hidHoziDateFromY.value;
		frmOshirase.elements['selKeisaiFrom_M'].value=frmOshirase.hidHoziDateFromM.value;
		frmOshirase.elements['selKeisaiFrom_D'].value=frmOshirase.hidHoziDateFromD.value;
		frmOshirase.elements['selKeisaiTo_Y'].value=frmOshirase.hidHoziDateToY.value;
		frmOshirase.elements['selKeisaiTo_M'].value=frmOshirase.hidHoziDateToM.value;
		frmOshirase.elements['selKeisaiTo_D'].value=frmOshirase.hidHoziDateToD.value;
		$('input[name=rdoTemp]').val([$('input[name=hidHoziTemp]').val()]);
		$('input[name=chkJuyo]').val([$('input[name=hidHoziJuyo]').val()]);
		//↑↑↑ページ遷移時は検索条件が変更されていても元の状態に戻す↑↑↑
//		frmOshirase.hidRcdNumber.value=(frmOshirase.page.value - 1) * frmOshirase.hidHoziKensu.value;
		frmOshirase.hidRcdNumber.value=($(this).val() - 1) * frmOshirase.hidHoziKensu.value;
		frmOshirase.submit();
	});

	/*
	'************************************************************************
	'*  関数名     : ASPITからのお知らせ一覧　件数変更処理
	'*  機能概要   : ASPITからのお知らせ一覧　件数変更処理
	'*  引数       : なし
	'*  備考       : 一覧画面の表示件数変更で発火
	'*  更新履歴   :
	'************************************************************************
	*/
	$('.countSelect').on('change', function(){
		//↓↓↓ページ遷移時は検索条件が変更されていても元の状態に戻す↓↓↓hidHoziKensu
		frmOshirase.selHyoujiKensuList.value=$(this).val();
		frmOshirase.hidHoziKensu.value=$(this).val();
		frmOshirase.selCategory.value=frmOshirase.hidHoziCategory.value;
		if(frmOshirase.hidHoziToukouTaishou.value > 0){
			frmOshirase.selToukoutaishou.value=frmOshirase.hidHoziToukouTaishou.value;
		}
		frmOshirase.txtKeyword.value=frmOshirase.hidHoziKeyword.value;
		$('input[name=rdoAndOr]').val([$('input[name=hidHoziAndOr]').val()]);
		$('input[name=chkTitle]').val([$('input[name=hidHoziTitle]').val()]);
		$('input[name=chkNaiyou]').val([$('input[name=hidHoziNaiyou]').val()]);
		frmOshirase.elements['selKeisaiFrom_Y'].value=frmOshirase.hidHoziDateFromY.value;
		frmOshirase.elements['selKeisaiFrom_M'].value=frmOshirase.hidHoziDateFromM.value;
		frmOshirase.elements['selKeisaiFrom_D'].value=frmOshirase.hidHoziDateFromD.value;
		frmOshirase.elements['selKeisaiTo_Y'].value=frmOshirase.hidHoziDateToY.value;
		frmOshirase.elements['selKeisaiTo_M'].value=frmOshirase.hidHoziDateToM.value;
		frmOshirase.elements['selKeisaiTo_D'].value=frmOshirase.hidHoziDateToD.value;
		$('input[name=rdoTemp]').val([$('input[name=hidHoziTemp]').val()]);
		$('input[name=chkJuyo]').val([$('input[name=hidHoziJuyo]').val()]);
		//↑↑↑ページ遷移時は検索条件が変更されていても元の状態に戻す↑↑↑
		frmOshirase.hidRcdNumber.value=0;
		frmOshirase.submit();
	});
});

function afOnloadOnce() {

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
            case "img_selKeisaiFrom_calender":
                //更新日付(From)（抽出条件コンテンツ・カレンダー） '%>
                dateUpdateDateFrom.openCalendar();
                break;
            case "img_selKeisaiTo_calender":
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


	dateUpdateDateFrom = aspit.getDateObj("selKeisaiFrom", "掲載日(開始)");
    dateUpdateDateFrom.minYear = MIN_YEAR;
    dateUpdateDateFrom.maxYear = MAX_YEAR;
	dateUpdateDateFrom.layerLevel = 1;
	dateUpdateDateTo = aspit.getDateObj("selKeisaiTo", "掲載日(終了)");
    dateUpdateDateTo.minYear = MIN_YEAR;
    dateUpdateDateTo.maxYear = MAX_YEAR;
	dateUpdateDateTo.layerLevel = 1;

	//検索フォーム：更新日付・From～To
	$(document).on("change", "[id^=selKeisaiFrom]", dateUpdateDateFrom.setWeekName);
	$(document).on("change", "[id^=selKeisaiTo]", dateUpdateDateTo.setWeekName);


	dateUpdateDateFrom.setWeekName();
	dateUpdateDateTo.setWeekName();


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
    //表示制御

    if (!vResetFlag) {
        //コマンドボタンの表示制御
        $("#commandPreviewPdf, #commandInsertNewData, #commandConfigurePdf").removeClass("display-none");
    }
    aspit.closeLoadingWait();
}



function isDate (pYear, pMonth, pDay) {
	  const date = new Date(pYear, pMonth - 1, pDay);
	  if (pYear !== String(date.getFullYear()) || pMonth !== ('0' + (date.getMonth() + 1)).slice(-2) || pDay !== ('0' + date.getDate()).slice(-2)) {
	    return false;
	  } else {
	    return true;
	  }
}
