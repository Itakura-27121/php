var keypressed = false;

$(window).on('load',function(){
    $('select[name="selCategory"]').focus();
});

function showHideFileButton(){
	$('#file_clear_icon').toggle($('#fileName').val() != "");
	$('#file_select_icon').toggle($('#fileName').val() == "");
	$('label#upFile').text($('#fileName').val() == "" ? '選択されていません' : $('#fileName').val());
}


$(function(){

	/** 投稿対象が「全ての投稿対象」「利用者区分選択投稿」選択の場合のみ入力が可能 **/
	checkboxDisabled();
	$('#displayCount').on('change', function(){
		$('input[name="toukousakiKensu"]').val("");
		checkboxDisabled();
	});
    //フォーム要素のキーボード処理
    $(document).on("keydown", "form[name=frmOshirase] input", function (keyboardEvent) {
    	if (keyboardEvent.key === "Enter" || keyboardEvent.keyCode === 13) {
            return;
        }
    });
    //フォーム要素のキーボード処理
    $(document).on("keypress", "form[name=frmOshirase] input", function (keyboardEvent) {
    	if (keyboardEvent.key === "Enter" || keyboardEvent.keyCode === 13) {
            keypressed = true;
            return;
        }
    });


    //フォーム要素のキーボード処理
    $(document).on("keyup", "form[name=frmOshirase] input", function (keyboardEvent) {
        if (keypressed && (keyboardEvent.key === "Enter" || keyboardEvent.keyCode === 13)) {
            onEnterAction(this);
        }
        keypressed = false;
    });


	 var defaultFileInput = $('.fileInput').clone();
	 showHideFileButton();
/*** 参照ボタン挙動 */
	//アイコンをクリックした場合は、ファイル選択をクリックした挙動とする
	$(document).on('click', '#file_select_icon', function() {
	   $('.fileInput').trigger('click');
	});
	$(document).on('change', '.fileInput', function() {
		if(this.files[0].name = ""){
			alert("添付ファイルが選択されていません。");
			return;
		}
		$('.fileupload-form').find('input[name="hidDelFlg"]').val(this.files[0].name == "" ? 0 : 1);
		$('.fileupload-form').find('input[name="hidFileName"]').val(this.files[0].name);
		$('.fileupload-form').submit();

		showHideFileButton();
	});

	$(document).on('click','#file_clear_icon',function(){
		$('#fileName').val("");
		$('.fileInput').val("");
		//$('.fileInput').replaceWith(defaultFileInput);
		showHideFileButton();
	});

	$('.fileupload-form').on('submit', function() {
		// iframe内にレスポンスが返ってきたとき
		$('.iframe').off().on('load', function() {
			var response = $(this).contents().find("pre").text(); //iframeに読み込んだテキストを取得
            json = JSON.parse(response); //JSON形式に変換

            if(!json.success){
            	alert(json.message);
				showHideFileButton();
            	return;
            }

			$('#fileName').val($('input[type="file"]').prop('files')[0].name);
			showHideFileButton();
		});
	});



	/*
	'***********************************************************************************
	'*  関数名     : ASPITからの重要なお知らせ投稿　一覧へボタン処理
	'*  機能概要   : ASPITからの重要なお知らせ投稿　一覧へボタン処理
	'*  引数       : なし
	'*  備考       : 投稿画面の一覧へボタンクリックで発火
	'*  更新履歴   :
	'***********************************************************************************
	*/
	$('#toIchiran').on('click', function(){
		if (confirm("投稿を中止します。よろしいですか？")) {
			this.disabled=true;
			frmOshirase.hidPhase.value='';
			frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/imp';
			frmOshirase.selCategory.value = frmOshirase.hidHoziCategory.value;
			frmOshirase.selToukoutaishou.value = frmOshirase.hidHoziToukouTaishou.value;
			frmOshirase.submit();
		} else {
			return false;
		}
	});

	/*
	'***********************************************************************************
	'*  関数名     : ASPITからの重要なお知らせ投稿　内容確認ボタン処理
	'*  機能概要   : ASPITからの重要なお知らせ投稿　内容確認ボタン処理
	'*  引数       : なし
	'*  備考       : 投稿画面の内容確認ボタンクリックで発火
	'*  更新履歴   :
	'***********************************************************************************
	*/
	$('#kakunin').on('click', function(){
		//カテゴリチェック
		if ($('select[name="selCategory"]').val() == 0) {
			alert('カテゴリを選択してください。');
			$('select[name="selCategory"]').focus();
			return false;
		}

		// タイトル - SQL不正文字列チェック
		var xValue=$("#txtTitle").val();
		while(xValue.search("[']")!=-1){
			xValue=xValue.replace("'", "");
		}
		while(xValue.search('["]')!=-1){
			xValue=xValue.replace('"', '');
		}
		document.frmOshirase.txtTitle.value = xValue;
		//タイトルチェック
		checkBytes = $('#txtTitle').val();
		if (checkBytes.bytes() == 0) {
			alert('タイトルを入力してください。');
			$('#txtTitle').focus();
			return false;
		}
		if (checkBytes.bytes() > 100) {
			alert('タイトルは半角100字(全角50字)以内で入力してください。');
			$('#txtTitle').focus();
			return false;
		}

		// 概要 - SQL不正文字列チェック
		var xValue=$("#txtGaiyou").val();
		while(xValue.search("[']")!=-1){
			xValue=xValue.replace("'", "");
		}
		while(xValue.search('["]')!=-1){
			xValue=xValue.replace('"', '');
		}
		document.frmOshirase.txtGaiyou.value = xValue;
		//概要チェック
		checkBytes = $('#txtGaiyou').val();
		if (checkBytes.bytes() == 0) {
			alert('概要を入力してください。');
			$('#txtGaiyou').focus();
			return false;
		}
		if (checkBytes.bytes() > 1024) {
			alert('概要は半角1024字(全角512字)以内で入力してください。');
			$('#txtGaiyou').focus();
			return false;
		}

		// 内容 - SQL不正文字列チェック
		var xValue=$("#txtNaiyou").val();
		while(xValue.search("[']")!=-1){
			xValue=xValue.replace("'", "");
		}
		while(xValue.search('["]')!=-1){
			xValue=xValue.replace('"', '');
		}
		document.frmOshirase.txtNaiyou.value = xValue;
		//内容チェック
		checkBytes = $('#txtNaiyou').val();
		if (checkBytes.bytes() == 0) {
			alert('内容を入力してください。');
			$('#txtNaiyou').focus();
			return false;
		}
		if (checkBytes.bytes() > 2048) {
			alert('内容は半角2048字(全角1024字)以内で入力してください。');
			$('#txtNaiyou').focus();
			return false;
		}
		//投稿期間チェック
		fYear = $('#selToukouKikanFrom_Y').val();
		fMonth = $('#selToukouKikanFrom_M').val();
		fDay = $('#selToukouKikanFrom_D').val();
		tYear = $('#selToukouKikanTo_Y').val();
		tMonth = $('#selToukouKikanTo_M').val();
		tDay = $('#selToukouKikanTo_D').val();

		if (fYear == '' || fMonth == '' || fDay == '' || tYear == '' || tMonth == '' || tDay == '') {
			alert('投稿期間を設定してください。');
			$('#selToukouKikanFrom_Y').focus();
			return false;
		}
		if (fYear == '' && fMonth == '' && fDay == '') {
			flg1 = false;
		} else if (fYear != '' && fMonth != '' && fDay != '') {
			if (!isDate(fYear, fMonth, fDay)) {
				alert('投稿期間の設定に誤りがあります。');
				$('#selToukouKikanFrom_Y').focus();
				return false;
			}
			flg1 = true;
		} else {
			alert('投稿期間の設定に誤りがあります。');
			$('#selToukouKikanFrom_Y').focus();
			return false;
		}
		if (tYear == '' && tMonth == '' && tDay == '') {
			flg2 = false;
		} else if (tYear != '' && tMonth != '' && tDay != '') {
			if (!isDate(tYear, tMonth, tDay)) {
				alert('投稿期間の設定に誤りがあります。');
				frmOshirase.elements['selToukouKikanTo_Y'].focus();
				return false;
			}
			flg2 = true;
		} else {
			alert('投稿期間の設定に誤りがあります。');
			frmOshirase.elements['selToukouKikanTo_Y'].focus();
			return false;
		}
		if (flg1 && flg2) {
			fromDate = fYear + fMonth + fDay;
			toDate = tYear + tMonth + tDay;
			if (fromDate > toDate) {
				alert('投稿期間の範囲指定に誤りがあります。');
				frmOshirase.elements['selToukouKikanFrom_Y'].focus();
				return false;
			}
		}
		// E-mail - SQL不正文字列チェック
		var xValue=$("#emailInput").val();
		if(!aspit.validateMailAddress($("#emailInput"), 'E-mail', 50)){
			return false;
		}
		document.frmOshirase.txtEmail.value = xValue;
		//投稿対象チェック
		if ($('select[name="selToukoutaishou"]').val() == 0) {
			alert('投稿対象を選択してください。');
			$('select[name="selToukoutaishou"]').focus();
			return false;
		}
		//投稿先件数チェック
		if ($('select[name="selToukoutaishou"]').val() != 1) {
			if ($('input[name="toukousakiKensu"]').val() < 1) {
				alert('投稿先を選択してください。');
				$('#postselect').focus();
				return false;
			}
		}
		//投稿先の緊急連絡先へメールを送信Alert表示
		if ($('#chkSoushin').prop('checked')) {
			alert('投稿開始日が未来の日付の場合もメールは投稿完了時に送信されますのでご注意ください。');
		}
		this.disabled=true;
		frmOshirase.hidPhase.value='1';
		frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/imp/kakunin';
		frmOshirase.submit();
	});

	$('select[name="selToukoutaishou"]').change(function(){
		frmOshirase.hidSetteiFlg.value = 0;
	});
	/*
	'************************************************************************
	'*  関数名     : ASPITからの重要なお知らせ投稿　クリアボタン処理
	'*  機能概要   : ASPITからの重要なお知らせ投稿　クリアボタン処理
	'*  引数       : なし
	'*  備考       : 投稿画面のクリアボタンクリックで発火
	'*  更新履歴   :
	'************************************************************************
	*/
/*	$('#file_clear_icon').on('click', function(){
		this.disabled=true;
		frmOshirase.fileName.value='';
		frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/imp/toukou';
	});*/

	/*
	'************************************************************************
	'*  関数名     : ASPITからの重要なお知らせ投稿　削除ボタン処理
	'*  機能概要   : ASPITからの重要なお知らせ投稿　削除ボタン処理
	'*  引数       : なし
	'*  備考       : 投稿画面の削除ボタンクリックで発火
	'*  更新履歴   :
	'************************************************************************
	*/
/*	$('#file_delete_icon').on('click', function(){
		this.disabled=true;
		frmOshirase.fileName.value='';
		frmOshirase.hidPhase.value=2;
		frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/imp/toukou';
	});*/

	/*
	'************************************************************************
	'*  関数名     : ASPITからの重要なお知らせ投稿者選択モーダル
	'*  機能概要   : ASPITからの重要なお知らせ投稿者選択モーダル
	'*  引数       : なし
	'*  備考       : 投稿対象の選択ボタンクリックで発火
	'*  更新履歴   :
	'************************************************************************
	*/
	$('#postselect').on('click', function(event){
		toukouTaishou = $('select[name="selToukoutaishou"]').val();
		if (toukouTaishou == 1 || toukouTaishou == 0) return false;
		//投稿先一覧の検索ボタンクリック
		event.preventDefault();
		$('input[name=hidPhase]').val('0');
		$('input[name=hidToukoutaishou]').val(toukouTaishou);
		$("[id^='responseContainer']").empty();

		frmOshirase.hidChangeFlg.value = '0';
		$.ajax({
			url: $(this).data('url'),
			type: 'post',
			data: $('form[name=frmOshirase]').serializeArray(),
			dataType: 'html'
		}).done(function(response){

			$("#responseContainer"+toukouTaishou).html(response);
			var kensuSpan = $("#responseContainer"+toukouTaishou).find('.settei-kensu-span');
			if(kensuSpan){
				var sentakuKensu = $("#responseContainer"+toukouTaishou).find('.settei-kensu-span').data('kensu');

				frmOshirase.hidSetteiFlg.value = sentakuKensu ? 1:0;
				$('input[name="toukousakiKensu"]').val(sentakuKensu);
			}
			$('#modal-postselect'+toukouTaishou).modal();
		}).fail(function(){
			alert("ajax failed");
		});
	});

	/*
	'************************************************************************
	'*  関数名     : ASPITからの重要なお知らせ投稿先選択　利用区分選択
	'*  機能概要   : ASPITからの重要なお知らせ投稿先選択　利用区分選択
	'*  引数       : なし
	'*  備考       : 投稿先選択モーダルの利用区分選択で発火
	'*  更新履歴   :
	'************************************************************************
	*/

	$('#select2check1').on('change', function(){
		frmOshirase.hidChangeFlg.value = '1';
	});
	$('#select2check2').on('change', function(){
		frmOshirase.hidChangeFlg.value = '1';
	});
	$('#select2check3').on('change', function(){
		frmOshirase.hidChangeFlg.value = '1';
	});
	$('#select2check4').on('change', function(){
		frmOshirase.hidChangeFlg.value = '1';
	});
	$('#select2check5').on('change', function(){
		frmOshirase.hidChangeFlg.value = '1';
	});
	$('#select2check6').on('change', function(){
		frmOshirase.hidChangeFlg.value = '1';
	});

	/*
	'************************************************************************
	'*  関数名     : ASPITからの重要なお知らせ投稿先選択　閉じるボタンメッセージ表示
	'*  機能概要   : ASPITからの重要なお知らせ投稿先選択　閉じるボタンメッセージ表示
	'*  引数       : なし
	'*  備考       : 投稿先選択モーダルの閉じるボタンクリックで発火
	'*  更新履歴   :
	'************************************************************************
	*/

	$('.modal').on('hide.bs.modal', function(e){
		if ($('input[name="toukousakiKensu"]').val() > 0){
			return true;
		}
		if (!showMessageClose()) {
			e.preventDefault();
			e.stopImmediatePropagation();
			return false;
		}
	});

	/*
	'************************************************************************
	'*  関数名     : ASPITからの重要なお知らせ投稿先選択　検索ボタン処理
	'*  機能概要   : ASPITからの重要なお知らせ投稿先選択　検索ボタン処理
	'*  引数       : なし
	'*  備考       : 投稿先選択モーダルの検索ボタンクリックで発火
	'*  更新履歴   :
	'************************************************************************
	*/
	$(document).on('click', '.kensaku', function(){
		toukouTaishou = $('select[name="selToukoutaishou"]').val();
		event.preventDefault();
		$('input[name=hidPhase]').val('2');
		$('input[name=hidToukoutaishou]').val(toukouTaishou);
		/** 企業選択時 **/
		if(toukouTaishou == 3){
			if(!$('#serchTarget-input-0').prop('checked') &&
				!$('#serchTarget-input-1').prop('checked') &&
				!$('#serchTarget-input-2').prop('checked')){
				alert("検索対象を選択してください。");
				return false;
			}
		}
		/** メニュー選択時 **/
		if(toukouTaishou == 4){
			if(!$('#serchTarget-input-0').prop('checked') &&
				!$('#serchTarget-input-1').prop('checked') &&
				!$('#serchTarget-input-2').prop('checked') &&
				!$('#serchTarget-input-3').prop('checked')){
				alert("検索対象を選択してください。");
				return false;
			}
		}
		/** ユーザ選択時 **/
		if(toukouTaishou == 5){
			if(!$('#serchTarget-input-0').prop('checked') &&
				!$('#serchTarget-input-1').prop('checked') &&
				!$('#serchTarget-input-2').prop('checked') &&
				!$('#serchTarget-input-3').prop('checked') &&
				!$('#serchTarget-input-4').prop('checked')){
				alert("検索対象を選択してください。");
				return false;
			}
			if($('#keywordInput').val() != ""){
				if(!$('#serchTarget-input-5').prop('checked') &&
					!$('#serchTarget-input-6').prop('checked') &&
					!$('#serchTarget-input-7').prop('checked')){
					alert('キーワード入力時は、キーワード検索対象を選択してください。');
					return false;
				}
			}
		}
		aspit_portal.openLayerLoadingWait(); //ローディングの表示
		$.ajax({
			url: $(this).data('url'),
			type: 'post',
			data: $('form[name=frmOshirase]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			$("#responseContainer"+toukouTaishou).html(response);
		}).fail(function(){
			alert("ajax failed");
		}).always(function(){
			aspit_portal.closeLayerLoadingWait(); //ローディングの停止
		});
	});

	/*
	'************************************************************************
	'*  関数名     : ASPITからの重要なお知らせ投稿先選択　全選択ボタン処理
	'*  機能概要   : ASPITからの重要なお知らせ投稿先選択　全選択ボタン処理
	'*  引数       : なし
	'*  備考       : 投稿先選択モーダルの全選択ボタンクリックで発火
	'*  更新履歴   :
	'************************************************************************
	*/
	$(document).on('click', '.zensentaku', function(){
		toukouTaishou = $('select[name="selToukoutaishou"]').val();
		event.preventDefault();
		$('input[name=hidPhase]').val('20');
		$('input[name=hidToukoutaishou]').val(toukouTaishou);
		aspit_portal.openLayerLoadingWait(); //ローディングの表示
		$.ajax({
			url: $(this).data('url'),
			type: 'post',
			data: $('form[name=frmOshirase]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			$("#responseContainer"+toukouTaishou).html(response);
			$('input[name=hidSetteiFlg]').val('1');
		}).fail(function(){
			alert("ajax failed");
		}).always(function(){
			aspit_portal.closeLayerLoadingWait(); //ローディングの停止
		});
	});

	/*
	'************************************************************************
	'*  関数名     : ASPITからの重要なお知らせ投稿先選択　全削除ボタン処理
	'*  機能概要   : ASPITからの重要なお知らせ投稿先選択　全削除ボタン処理
	'*  引数       : なし
	'*  備考       : 投稿先選択モーダルの全削除ボタンクリックで発火
	'*  更新履歴   :
	'************************************************************************
	*/
	$(document).on('click', '.zensakujo', function(){
		toukouTaishou = $('select[name="selToukoutaishou"]').val();
		event.preventDefault();
		$('input[name=hidPhase]').val('10');
		$('input[name=hidToukoutaishou]').val(toukouTaishou);
		aspit_portal.openLayerLoadingWait(); //ローディングの表示
		$.ajax({
			url: $(this).data('url'),
			type: 'post',
			data: $('form[name=frmOshirase]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			$("#responseContainer"+toukouTaishou).html(response);
			$('input[name=hidSetteiFlg]').val('0');
		}).fail(function(){
			alert("ajax failed");
		}).always(function(){
			aspit_portal.closeLayerLoadingWait(); //ローディングの停止
		});
	});

	/*
	'************************************************************************
	'*  関数名     : ASPITからの重要なお知らせ投稿先選択　選択ボタン処理
	'*  機能概要   : ASPITからの重要なお知らせ投稿先選択　選択ボタン処理
	'*  引数       : なし
	'*  備考       : 投稿先選択モーダルの選択ボタンクリックで発火
	'*  更新履歴   :
	'************************************************************************
	*/
	$(document).on('click', '.sentaku', function(){
		toukouTaishou = $('select[name="selToukoutaishou"]').val();
		event.preventDefault();
		$('input[name=hidPhase]').val('21');
		$('input[name=hidToukoutaishou]').val(toukouTaishou);
		$('input[name=hidTaishouKigyouCd]').val($(this).data('key1'));
		if (toukouTaishou == 5) {
			$('input[name=hidTaishouTenpoCd]').val($(this).data('key3'));
			$('input[name=hidTaishouUserId]').val($(this).data('key4'));
		} else {
			$('input[name=hidTaishouMenuId]').val($(this).data('key1'));
		}
		frmOshirase.hidChangeFlg.value = '1';
		$('input[name=hidTaishouKigyouKbn]').val($(this).data('key2'));
		aspit_portal.openLayerLoadingWait(); //ローディングの表示
		$.ajax({
			url: $(this).data('url'),
			type: 'post',
			data: $('form[name=frmOshirase]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			$("#responseContainer"+toukouTaishou).html(response);
			$('input[name=hidSetteiFlg]').val('1');
		}).fail(function(){
			alert("ajax failed");
		}).always(function(){
			aspit_portal.closeLayerLoadingWait(); //ローディングの停止
		});
	});

	/*
	'************************************************************************
	'*  関数名     : ASPITからの重要なお知らせ投稿先選択　削除ボタン処理
	'*  機能概要   : ASPITからの重要なお知らせ投稿先選択　削除ボタン処理
	'*  引数       : なし
	'*  備考       : 投稿先選択モーダルの削除ボタンクリックで発火
	'*  更新履歴   :
	'************************************************************************
	*/
	$(document).on('click', '.sakujo', function(){
		toukouTaishou = $('select[name="selToukoutaishou"]').val();
		event.preventDefault();
		$('input[name=hidPhase]').val('11');
		$('input[name=hidToukoutaishou]').val(toukouTaishou);
		$('input[name=hidTaishouKigyouCd]').val($(this).data('key1'));
		if (toukouTaishou == 5) {
			$('input[name=hidTaishouTenpoCd]').val($(this).data('key3'));
			$('input[name=hidTaishouUserId]').val($(this).data('key4'));
		} else {
			$('input[name=hidTaishouMenuId]').val($(this).data('key1'));
			$('input[name=hidTaishouKigyouKbn]').val($(this).data('key2'));
		}
		frmOshirase.hidChangeFlg.value = '1';
		aspit_portal.openLayerLoadingWait(); //ローディングの表示
		$.ajax({
			url: $(this).data('url'),
			type: 'post',
			data: $('form[name=frmOshirase]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			$("#responseContainer"+toukouTaishou).html(response);
		}).fail(function(){
			alert("ajax failed");
		}).always(function(){
			aspit_portal.closeLayerLoadingWait(); //ローディングの停止
		});
	});

	/*
	'************************************************************************
	'*  関数名     : ASPITからの重要なお知らせ投稿先選択　設定ボタンメッセージ表示
	'*  機能概要   : ASPITからの重要なお知らせ投稿先選択　設定ボタンメッセージ表示
	'*  引数       : なし
	'*  備考       : 投稿先選択モーダルの設定ボタンクリックで発火
	'*  更新履歴   :
	'************************************************************************
	*/
	$('#settei2').on('click', function(){
		//確認メッセージ
		if (   !$('#select2check1').prop('checked')
			&& !$('#select2check2').prop('checked')
			&& !$('#select2check3').prop('checked')
			&& !$('#select2check4').prop('checked')
			&& !$('#select2check5').prop('checked')
			&& !$('#select2check6').prop('checked')
		) {
			alert("投稿先を選択してください。");
			return false;
		}
		event.preventDefault();
		$('input[name=hidSetteiFlg]').val('1');
		$('input[name=hidPhase]').val('1');
		$('input[name=hidToukoutaishou]').val('2');

		$.ajax({
			url: $(this).data('url'),
			type: 'post',
			data: $('form[name=frmOshirase]').serializeArray(),
			dataType: 'json'
		}).done(function(response){
			alert('投稿先を設定しました。');
			$('input[name=toukousakiKensu]').val(response.toukousakiKensu);
			$('#modal-postselect2').modal('hide');
		}).fail(function(){
			alert("ajax failed");
		});
	});
	$('#settei3').on('click', function(){
		//確認メッセージ：hidSetteiFlg？
		if(frmOshirase.hidSetteiFlg.value==0){
			alert("投稿先を選択してください。");
			return false;
		}
		event.preventDefault();
		$('input[name=hidSetteiFlg]').val('1');
		$('input[name=hidPhase]').val('1');
		$('input[name=hidToukoutaishou]').val('3');
		$.ajax({
			url: $(this).data('url'),
			type: 'post',
			data: $('form[name=frmOshirase]').serializeArray(),
			dataType: 'json'
		}).done(function(response){
			alert('投稿先を設定しました。');
			$('input[name=toukousakiKensu]').val(response.toukousakiKensu);
			$('#modal-postselect'+toukouTaishou).modal('hide');
		}).fail(function(){
			alert("ajax failed");
		});
	});
	$('#settei4').on('click', function(){
		//確認メッセージ
		if(frmOshirase.hidSetteiFlg.value==0){
			alert("投稿先を選択してください。");
			return false;
		}
		event.preventDefault();
		$('input[name=hidSetteiFlg]').val('1');
		$('input[name=hidPhase]').val('1');
		$('input[name=hidToukoutaishou]').val('4');
		$.ajax({
			url: $(this).data('url'),
			type: 'post',
			data: $('form[name=frmOshirase]').serializeArray(),
			dataType: 'json'
		}).done(function(response){
			alert('投稿先を設定しました。');
			$('input[name=toukousakiKensu]').val(response.toukousakiKensu);
			$('#modal-postselect'+toukouTaishou).modal('hide');
		}).fail(function(){
			alert("ajax failed");
		});
	});
	$('#settei5').on('click', function(){
		//確認メッセージ
		if(frmOshirase.hidSetteiFlg.value==0){
			alert("投稿先を選択してください。");
			return false;
		}
		event.preventDefault();
		$('input[name=hidSetteiFlg]').val('1');
		$('input[name=hidPhase]').val('1');
		$('input[name=hidToukoutaishou]').val('5');
		$.ajax({
			url: $(this).data('url'),
			type: 'post',
			data: $('form[name=frmOshirase]').serializeArray(),
			dataType: 'json'
		}).done(function(response){
			alert('投稿先を設定しました。');
			$('input[name=toukousakiKensu]').val(response.toukousakiKensu);
			$('#modal-postselect'+toukouTaishou).modal('hide');
		}).fail(function(){
			alert("ajax failed");
		});
	});
});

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
            case "img_selToukouKikanFrom_calender":
                //更新日付(From)（抽出条件コンテンツ・カレンダー） '%>
                dateUpdateDateFrom.openCalendar();
                break;
            case "img_selToukouKikanTo_calender":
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

	dateUpdateDateFrom = aspit.getDateObj("selToukouKikanFrom", "投稿期間(開始)");
    dateUpdateDateFrom.minYear = MIN_YEAR;
    dateUpdateDateFrom.maxYear = MAX_YEAR;
	dateUpdateDateFrom.layerLevel = 1;
	dateUpdateDateTo = aspit.getDateObj("selToukouKikanTo", "投稿期間(終了)");
    dateUpdateDateTo.minYear = MIN_YEAR;
    dateUpdateDateTo.maxYear = MAX_YEAR;
	dateUpdateDateTo.layerLevel = 1;
	dateUpdateDateFrom.setWeekName();
	dateUpdateDateTo.setWeekName();


    //検索フォーム：更新日付・From～To
    $(document).on("change", "[id^=selToukouKikanFrom]", dateUpdateDateFrom.setWeekName);
    $(document).on("change", "[id^=selToukouKikanTo]", dateUpdateDateTo.setWeekName);

	return true;
}


function checkboxDisabled() {
	if($('#displayCount').val() == 1 || $('#displayCount').val() == 2){
		$('#chkSoushin').prop({'disabled':false});
	} else {
		$('#chkSoushin').prop({'disabled':true});
	}
	if($('#displayCount').val() == 0 || $('#displayCount').val() == 1 ){
		$('#postselect').hide();
	}else{
		$('#postselect').show();
	}
	return true;
}

function showMessageClose() {
	//プログラム終了確認
	if(frmOshirase.hidChangeFlg.value!=0){
		return confirm("投稿先選択を中止します。よろしいですか？");
	}else{
		if(frmOshirase.hidSetteiFlg.value==0){
			return confirm("投稿先選択を中止します。よろしいですか？");
		}
	}
}

function isDate (pYear, pMonth, pDay) {
	  const date = new Date(pYear, pMonth - 1, pDay);
	  if (pYear !== String(date.getFullYear()) || pMonth !== ('0' + (date.getMonth() + 1)).slice(-2) || pDay !== ('0' + date.getDate()).slice(-2)) {
	    return false;
	  } else {
	    return true;
	  }
}
/**
 * フォーム要素でのEnter押下時処理。
 *
 * @param vObj 該当のフォーム要素
 */
function onEnterAction(vObj) {
    switch (vObj.name) {
        case "txtKeyword3":
        case "txtKeyword4":
        case "txtKeyword5":
        	$('.kensaku').click();
            break;
    }
}
