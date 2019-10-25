/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ投稿者選択モーダル
'*  機能概要   : ASPITからの重要なお知らせ投稿者選択モーダル
'*  引数       : なし
'*  備考       : 投稿対象の選択ボタンクリックで発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){
	$('#postselect').on('click', function(event){
		toukouTaishou = $('select[name="selToukoutaishou"]').val();
		if (toukouTaishou == 1) return false;
		//投稿先一覧の検索ボタンクリック
		event.preventDefault();
		$('input[name=hidPhase]').val('0');
		$('input[name=hidToukoutaishou]').val(toukouTaishou);
		$.ajax({
			url: $(this).data('url'),
			type: 'post',
			data: $('form[name=frmOshirase]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			$("#responseContainer"+toukouTaishou).html(response);
			$('#modal-postselect'+toukouTaishou).modal();
		}).fail(function(){
			alert("ajax failed");
		});
	});
/* POST後、SELECTの値が変わらない場合に表示できなくなるのでchangeで発火するのをやめる。 2018.03.14 I.Nishiguchi
	$('select[name="selToukoutaishou"]').change(function(){
		var val = "#modal-postselect" + $(this).val();
		$('#postselect').attr('data-target', val);
	});
*/
});

/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ投稿先選択　利用区分選択
'*  機能概要   : ASPITからの重要なお知らせ投稿先選択　利用区分選択
'*  引数       : なし
'*  備考       : 投稿先選択モーダルの利用区分選択で発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){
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
});

/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ投稿先選択　閉じるボタンメッセージ表示
'*  機能概要   : ASPITからの重要なお知らせ投稿先選択　閉じるボタンメッセージ表示
'*  引数       : なし
'*  備考       : 投稿先選択モーダルの閉じるボタンクリックで発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){
	$('#close2').on('click', function(){
		return showMessageClose();
	});
	$('#close3').on('click', function(){
		return showMessageClose();
	});
	$('#close4').on('click', function(){
		return showMessageClose();
	});
	$('#close5').on('click', function(){
		return showMessageClose();
	});
});

function showMessageClose() {
	//プログラム終了確認
	if(frmOshirase.hidChangeFlg.value!=0){
		return confirm("変更内容が設定されていません。中止します。よろしいですか？");
	}else{
		if(frmOshirase.hidSetteiFlg.value==0){
			return confirm("投稿先選択が設定されていません。中止します。よろしいですか？");
		}
	}
}

/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ投稿先選択　検索ボタン処理
'*  機能概要   : ASPITからの重要なお知らせ投稿先選択　検索ボタン処理
'*  引数       : なし
'*  備考       : 投稿先選択モーダルの検索ボタンクリックで発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){

	$(document).on('click', '.kensaku', function(){
		toukouTaishou = $('select[name="selToukoutaishou"]').val();
		event.preventDefault();
		$('input[name=hidPhase]').val('2');
		$('input[name=hidToukoutaishou]').val(toukouTaishou);
		$.ajax({
			url: $(this).data('url'),
			type: 'post',
			data: $('form[name=frmOshirase]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			$("#responseContainer"+toukouTaishou).html(response);
		}).fail(function(){
			alert("ajax failed");
		});
	});
});

/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ投稿先選択　全選択ボタン処理
'*  機能概要   : ASPITからの重要なお知らせ投稿先選択　全選択ボタン処理
'*  引数       : なし
'*  備考       : 投稿先選択モーダルの全選択ボタンクリックで発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){

	$(document).on('click', '.zensentaku', function(){
		toukouTaishou = $('select[name="selToukoutaishou"]').val();
		event.preventDefault();
		$('input[name=hidPhase]').val('20');
		$('input[name=hidToukoutaishou]').val(toukouTaishou);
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
		});
	});
});

/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ投稿先選択　全削除ボタン処理
'*  機能概要   : ASPITからの重要なお知らせ投稿先選択　全削除ボタン処理
'*  引数       : なし
'*  備考       : 投稿先選択モーダルの全削除ボタンクリックで発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){

	$(document).on('click', '.zensakujo', function(){
		toukouTaishou = $('select[name="selToukoutaishou"]').val();
		event.preventDefault();
		$('input[name=hidPhase]').val('10');
		$('input[name=hidToukoutaishou]').val(toukouTaishou);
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
		});
	});
});

/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ投稿先選択　選択ボタン処理
'*  機能概要   : ASPITからの重要なお知らせ投稿先選択　選択ボタン処理
'*  引数       : なし
'*  備考       : 投稿先選択モーダルの選択ボタンクリックで発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){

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
		$('input[name=hidTaishouKigyouKbn]').val($(this).data('key2'));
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
		});
	});
});

/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ投稿先選択　削除ボタン処理
'*  機能概要   : ASPITからの重要なお知らせ投稿先選択　削除ボタン処理
'*  引数       : なし
'*  備考       : 投稿先選択モーダルの削除ボタンクリックで発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){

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
		$.ajax({
			url: $(this).data('url'),
			type: 'post',
			data: $('form[name=frmOshirase]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			$("#responseContainer"+toukouTaishou).html(response);
		}).fail(function(){
			alert("ajax failed");
		});
	});
});

/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ投稿先選択　設定ボタンメッセージ表示
'*  機能概要   : ASPITからの重要なお知らせ投稿先選択　設定ボタンメッセージ表示
'*  引数       : なし
'*  備考       : 投稿先選択モーダルの設定ボタンクリックで発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){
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
		$('input[name=hidPhase]').val('1');
		$('input[name=hidToukoutaishou]').val('2');
		$.ajax({
			url: $(this).data('url'),
			type: 'post',
			data: $('form[name=frmOshirase]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			alert('投稿先を設定しました。');
			$('#modal-postselect2').modal('hide');
		}).fail(function(){
			alert("ajax failed");
		});
	});
	$('#settei3').on('click', function(){
		//確認メッセージ
		if(frmOshirase.hidSetteiFlg.value==0){
			alert("投稿先を選択してください。");
			return false;
		}
		event.preventDefault();
		$('input[name=hidPhase]').val('1');
		$('input[name=hidToukoutaishou]').val('3');
		$.ajax({
			url: $(this).data('url'),
			type: 'post',
			data: $('form[name=frmOshirase]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			alert('投稿先を設定しました。');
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
		$('input[name=hidPhase]').val('1');
		$('input[name=hidToukoutaishou]').val('4');
		$.ajax({
			url: $(this).data('url'),
			type: 'post',
			data: $('form[name=frmOshirase]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			alert('投稿先を設定しました。');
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
		$('input[name=hidPhase]').val('1');
		$('input[name=hidToukoutaishou]').val('5');
		$.ajax({
			url: $(this).data('url'),
			type: 'post',
			data: $('form[name=frmOshirase]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			alert('投稿先を設定しました。');
			$('#modal-postselect'+toukouTaishou).modal('hide');
		}).fail(function(){
			alert("ajax failed");
		});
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
$(function(){
	$('#toIchiran').on('click', function(){
		if (confirm("投稿を中止します。よろしいですか？")) {
			this.disabled=true;
			frmOshirase.hidPhase.value='';
			frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/imp';
			frmOshirase.selCategory.value = frmOshirase.hidHoziCategory.value;
			frmOshirase.selToukoutaishou.value = frmOshirase.hidHoziToukouTaishou.value;
		} else {
			return false;
		}
	});
});

/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ一覧　投稿ボタン処理
'*  機能概要   : ASPITからの重要なお知らせ一覧　投稿ボタン処理
'*  引数       : なし
'*  備考       : 一覧画面の投稿ボタンクリックで発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){
	$('#toukou').on('click', function(){
		this.disabled=true;
		frmOshirase.hidPhase.value='';
		frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/imp/toukou';
		frmOshirase.hidHoziCategory.value = frmOshirase.selCategory.value;
		frmOshirase.hidHoziToukouTaishou.value = frmOshirase.selToukoutaishou.value;
		frmOshirase.selCategory.value='';
		frmOshirase.selToukoutaishou.value='';
	});
});

/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ明細　削除ボタン処理
'*  機能概要   : ASPITからの重要なお知らせ明細　削除ボタン処理
'*  引数       : なし
'*  備考       : 明細画面の削除ボタンクリックで発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){
	$('#dataDelete').on('click', function(){
		this.disabled=true;
		frmOshirase.hidPhase.value='2';
		return confirm('削除します。よろしいですか？');
	});
});

/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ明細　修正ボタン処理
'*  機能概要   : ASPITからの重要なお知らせ明細　修正ボタン処理
'*  引数       : なし
'*  備考       : 明細画面の修正ボタンクリックで発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){
	$('#dataModify').on('click', function(){
		this.disabled=true;
		frmOshirase.selCategory.value=frmOshirase.hidCategory.value;
		frmOshirase.selToukoutaishou.value=frmOshirase.hidToukoutaishou.value;
		frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/imp/toukou';
	});
});

/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ明細　複写ボタン処理
'*  機能概要   : ASPITからの重要なお知らせ明細　複写ボタン処理
'*  引数       : なし
'*  備考       : 明細画面の複写ボタンクリックで発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){
	$('#dataCopy').on('click', function(){
		this.disabled=true;
		frmOshirase.hidPhase.value='6';
		frmOshirase.hidToukouNo.value='';
		frmOshirase.selCategory.value=frmOshirase.hidCategory.value;
		frmOshirase.selToukoutaishou.value=frmOshirase.hidToukoutaishou.value;
		frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/imp/toukou';
	});
});

/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ明細　一覧へボタン処理
'*  機能概要   : ASPITからの重要なお知らせ明細　一覧へボタン処理
'*  引数       : なし
'*  備考       : 明細画面の一覧へボタンクリックで発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){
	$('#toIchiranMeisai').on('click', function(){
		this.disabled=true;
		frmOshirase.hidPhase.value='';
		frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/imp';
		frmOshirase.selCategory.value = frmOshirase.hidHoziCategory.value;
		frmOshirase.selToukoutaishou.value = frmOshirase.hidHoziToukouTaishou.value;
	});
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
$(function(){
	$('#kakunin').on('click', function(){
		//カテゴリチェック
		if ($('select[name="selCategory"]').val() == 0) {
			alert('カテゴリを選択してください。');
			$('select[name="selCategory"]').focus();
			return false;
		}
		//タイトルチェック
		checkBytes = $('#txtTitle').val();
		if (checkBytes.bytes() == 0) {
			alert('タイトルを入力してください。');
			$('#txtTitle').focus();
			return false;
		}
		if (checkBytes.bytes() > 100) {
			alert('タイトルは全角50文字または半角100文字以内で入力してください。');
			$('#txtTitle').focus();
			return false;
		}
		//概要チェック
		checkBytes = $('#txtGaiyou').val();
		if (checkBytes.bytes() == 0) {
			alert('概要を入力してください。');
			$('#txtGaiyou').focus();
			return false;
		}
		if (checkBytes.bytes() > 1024) {
			alert('概要は全角512文字または半角1024文字以内で入力してください。');
			$('#txtGaiyou').focus();
			return false;
		}
		//内容チェック
		checkBytes = $('#txtNaiyou').val();
		if (checkBytes.bytes() == 0) {
			alert('内容を入力してください。');
			$('#txtNaiyou').focus();
			return false;
		}
		if (checkBytes.bytes() > 2048) {
			alert('内容は全角1024文字または半角2048文字以内で入力してください。');
			$('#txtNaiyou').focus();
			return false;
		}
		//投稿期間チェック
		fYear = frmOshirase.elements['selToukouKikanYFrom[year]'].value;
		fMonth = frmOshirase.elements['selToukouKikanMFrom[month]'].value;
		fDay = frmOshirase.elements['selToukouKikanDFrom[day]'].value;
		tYear = frmOshirase.elements['selToukouKikanYTo[year]'].value;
		tMonth = frmOshirase.elements['selToukouKikanMTo[month]'].value;
		tDay = frmOshirase.elements['selToukouKikanDTo[day]'].value;
		if (fYear == '' && fMonth == '' && fDay == '') {
			flg1 = false;
		} else if (fYear != '' && fMonth != '' && fDay != '') {
			if (!isDate(fYear, fMonth, fDay)) {
				alert('日付の設定に誤りがあります。');
				frmOshirase.elements['selToukouKikanYFrom[year]'].focus();
				return false;
			}
			flg1 = true;
		} else {
			alert('日付の設定に誤りがあります。');
			frmOshirase.elements['selToukouKikanYFrom[year]'].focus();
			return false;
		}
		if (tYear == '' && tMonth == '' && tDay == '') {
			flg2 = false;
		} else if (tYear != '' && tMonth != '' && tDay != '') {
			if (!isDate(tYear, tMonth, tDay)) {
				alert('日付の設定に誤りがあります。');
				frmOshirase.elements['selToukouKikanYTo[year]'].focus();
				return false;
			}
			flg2 = true;
		} else {
			alert('日付の設定に誤りがあります。');
			frmOshirase.elements['selToukouKikanYTo[year]'].focus();
			return false;
		}
		if (flg1 && flg2) {
			fromDate = fYear + fMonth + fDay;
			toDate = tYear + tMonth + tDay;
			if (fromDate > toDate) {
				alert('日付の範囲指定に誤りがあります。');
				frmOshirase.elements['selToukouKikanYFrom[year]'].focus();
				return false;
			}
		}
		//添付ファイルチェック
		if ($('input[name="fileName"]')[0]) {
			//入力域が存在する場合のみチェック実施
			fileName = $('input[name="fileName"]').val().toUpperCase();
			if (fileName.length > 0) {
				ext = ["JPG","GIF","BMP","PDF"];
				arr = fileName.split(".");
				if (arr.length == 0) {
					//拡張子なしもエラー
					alert('ファイルアップロードはできません。');
					$('input[name="fileName"]').focus();
					return false;
				} else {
					if (ext.indexOf(arr[arr.length-1]) < 0) {
						//指定拡張子以外はエラー
						alert('ファイルアップロードはできません。');
						$('input[name="fileName"]').focus();
						return false;
					}
				}
			}
		}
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
		if ($('input[name="chkSoushin"]').prop('checked')) {
			alert('投稿期間にかかわらず、メールは送信されますのでご注意ください。');
		}
		this.disabled=true;
		frmOshirase.hidPhase.value='1';
		frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/imp/kakunin';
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

/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ一覧　検索ボタン処理
'*  機能概要   : ASPITからの重要なお知らせ一覧　検索ボタン処理
'*  引数       : なし
'*  備考       : 一覧画面の検索ボタンクリックで発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){
	$('#kensaku').on('click', function(){
		fYear = frmOshirase.elements['selKeisaiYFrom[year]'].value;
		fMonth = frmOshirase.elements['selKeisaiMFrom[month]'].value;
		fDay = frmOshirase.elements['selKeisaiDFrom[day]'].value;
		tYear = frmOshirase.elements['selKeisaiYTo[year]'].value;
		tMonth = frmOshirase.elements['selKeisaiMTo[month]'].value;
		tDay = frmOshirase.elements['selKeisaiDTo[day]'].value;
		if (fYear == '' && fMonth == '' && fDay == '') {
			flg1 = false;
		} else if (fYear != '' && fMonth != '' && fDay != '') {
			if (!isDate(fYear, fMonth, fDay)) {
				alert('日付の設定に誤りがあります。');
				frmOshirase.elements['selKeisaiYFrom[year]'].focus();
				return false;
			}
			flg1 = true;
		} else {
			alert('日付の設定に誤りがあります。');
			frmOshirase.elements['selKeisaiYFrom[year]'].focus();
			return false;
		}
		if (tYear == '' && tMonth == '' && tDay == '') {
			flg2 = false;
		} else if (tYear != '' && tMonth != '' && tDay != '') {
			if (!isDate(tYear, tMonth, tDay)) {
				alert('日付の設定に誤りがあります。');
				frmOshirase.elements['selKeisaiYTo[year]'].focus();
				return false;
			}
			flg2 = true;
		} else {
			alert('日付の設定に誤りがあります。');
			frmOshirase.elements['selKeisaiYTo[year]'].focus();
			return false;
		}
		if (flg1 && flg2) {
			fromDate = fYear + fMonth + fDay;
			toDate = tYear + tMonth + tDay;
			if (fromDate > toDate) {
				alert('日付の範囲指定に誤りがあります。');
				frmOshirase.elements['selKeisaiYFrom[year]'].focus();
				return false;
			}
		}
		this.disabled=true;
		frmOshirase.hidHoziKensu.value=frmOshirase.selHyoujiKensuList.value;
		frmOshirase.hidRcdNumber.value=0;
	});
});

function isDate (pYear, pMonth, pDay) {
	  const date = new Date(pYear, pMonth - 1, pDay);
	  if (pYear !== String(date.getFullYear()) || pMonth !== ('0' + (date.getMonth() + 1)).slice(-2) || pDay !== ('0' + date.getDate()).slice(-2)) {
	    return false;
	  } else {
	    return true;
	  }
}

/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ投稿結果　戻るボタン処理
'*  機能概要   : ASPITからの重要なお知らせ投稿結果　戻るボタン処理
'*  引数       : なし
'*  備考       : 投稿結果画面の戻るボタンクリックで発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){
	$('#Return').on('click', function(){
		this.disabled=true;
		frmOshirase.hidPhase.value='5';
		frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/imp/toukou';
	});
});

/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ投稿結果　書き込むボタン処理
'*  機能概要   : ASPITからの重要なお知らせ投稿結果　書き込むボタン処理
'*  引数       : なし
'*  備考       : 投稿結果画面の書き込むボタンクリックで発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){
	$('#Write').on('click', function(){
		this.disabled=true;
		if (frmOshirase.hidToukouNo.value == '') {
			frmOshirase.hidPhase.value='2';
		} else {
			frmOshirase.hidPhase.value='3';
		}
		frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/imp/kakunin';
	});
});

/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ投稿　クリアボタン処理
'*  機能概要   : ASPITからの重要なお知らせ投稿　クリアボタン処理
'*  引数       : なし
'*  備考       : 投稿画面のクリアボタンクリックで発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){
	$('#file_clear_icon').on('click', function(){
		this.disabled=true;
		frmOshirase.fileName.value='';
		frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/imp/toukou';
	});
});

/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ投稿　削除ボタン処理
'*  機能概要   : ASPITからの重要なお知らせ投稿　削除ボタン処理
'*  引数       : なし
'*  備考       : 投稿画面の削除ボタンクリックで発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){
	$('#file_delete_icon').on('click', function(){
		this.disabled=true;
		frmOshirase.fileName.value='';
		frmOshirase.hidPhase.value=2;
		frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/imp/toukou';
	});
});

/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ一覧　前のXX件処理
'*  機能概要   : ASPITからの重要なお知らせ一覧　前のXX件処理
'*  引数       : なし
'*  備考       : 一覧画面の前のXX件クリックで発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){
	$('#prevPage').on('click', function(){
		//↓↓↓ページ遷移時は検索条件が変更されていても元の状態に戻す↓↓↓
		frmOshirase.selHyoujiKensuList.value=frmOshirase.hidHoziKensu.value;
		frmOshirase.selCategory.value=frmOshirase.hidHoziCategory.value;
		frmOshirase.selToukoutaishou.value=frmOshirase.hidHoziToukouTaishou.value;
		frmOshirase.txtKeyword.value=frmOshirase.hidHoziKeyword.value;
		$('input[name=rdoAndOr]').val([$('input[name=hidHoziAndOr]').val()]);
		$('input[name=chkTitle]').val([$('input[name=hidHoziTitle]').val()]);
		$('input[name=chkNaiyou]').val([$('input[name=hidHoziNaiyou]').val()]);
		frmOshirase.elements['selKeisaiYFrom[year]'].value=frmOshirase.hidHoziDateFromY.value;
		frmOshirase.elements['selKeisaiMFrom[month]'].value=frmOshirase.hidHoziDateFromM.value;
		frmOshirase.elements['selKeisaiDFrom[day]'].value=frmOshirase.hidHoziDateFromD.value;
		frmOshirase.elements['selKeisaiYTo[year]'].value=frmOshirase.hidHoziDateToY.value;
		frmOshirase.elements['selKeisaiMTo[month]'].value=frmOshirase.hidHoziDateToM.value;
		frmOshirase.elements['selKeisaiDTo[day]'].value=frmOshirase.hidHoziDateToD.value;
		$('input[name=rdoTemp]').val([$('input[name=hidHoziTemp]').val()]);
		//↑↑↑ページ遷移時は検索条件が変更されていても元の状態に戻す↑↑↑
		frmOshirase.hidRcdNumber.value=((frmOshirase.hidNowPage.value - 1) * frmOshirase.hidHoziKensu.value - frmOshirase.hidHoziKensu.value);
		frmOshirase.submit();
	});
});

/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ一覧　次のXX件処理
'*  機能概要   : ASPITからの重要なお知らせ一覧　次のXX件処理
'*  引数       : なし
'*  備考       : 一覧画面の次のXX件クリックで発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){
	$('#nextPage').on('click', function(){
		//↓↓↓ページ遷移時は検索条件が変更されていても元の状態に戻す↓↓↓
		frmOshirase.selHyoujiKensuList.value=frmOshirase.hidHoziKensu.value;
		frmOshirase.selCategory.value=frmOshirase.hidHoziCategory.value;
		frmOshirase.selToukoutaishou.value=frmOshirase.hidHoziToukouTaishou.value;
		frmOshirase.txtKeyword.value=frmOshirase.hidHoziKeyword.value;
		$('input[name=rdoAndOr]').val([$('input[name=hidHoziAndOr]').val()]);
		$('input[name=chkTitle]').val([$('input[name=hidHoziTitle]').val()]);
		$('input[name=chkNaiyou]').val([$('input[name=hidHoziNaiyou]').val()]);
		frmOshirase.elements['selKeisaiYFrom[year]'].value=frmOshirase.hidHoziDateFromY.value;
		frmOshirase.elements['selKeisaiMFrom[month]'].value=frmOshirase.hidHoziDateFromM.value;
		frmOshirase.elements['selKeisaiDFrom[day]'].value=frmOshirase.hidHoziDateFromD.value;
		frmOshirase.elements['selKeisaiYTo[year]'].value=frmOshirase.hidHoziDateToY.value;
		frmOshirase.elements['selKeisaiMTo[month]'].value=frmOshirase.hidHoziDateToM.value;
		frmOshirase.elements['selKeisaiDTo[day]'].value=frmOshirase.hidHoziDateToD.value;
		$('input[name=rdoTemp]').val([$('input[name=hidHoziTemp]').val()]);
		//↑↑↑ページ遷移時は検索条件が変更されていても元の状態に戻す↑↑↑
		frmOshirase.submit();
	});
});

/*
'***********************************************************************************
'*  関数名     : ASPITからの重要なお知らせ一覧　ページSELECT処理
'*  機能概要   : ASPITからの重要なお知らせ一覧　ページSELECT処理
'*  引数       : なし
'*  備考       : 一覧画面のページSELECT変更で発火
'*  更新履歴   :
'***********************************************************************************
*/
$(function(){
	$('#pageSelect').on('change', function(){
		//↓↓↓ページ遷移時は検索条件が変更されていても元の状態に戻す↓↓↓
		frmOshirase.selHyoujiKensuList.value=frmOshirase.hidHoziKensu.value;
		frmOshirase.selCategory.value=frmOshirase.hidHoziCategory.value;
		frmOshirase.selToukoutaishou.value=frmOshirase.hidHoziToukouTaishou.value;
		frmOshirase.txtKeyword.value=frmOshirase.hidHoziKeyword.value;
		$('input[name=rdoAndOr]').val([$('input[name=hidHoziAndOr]').val()]);
		$('input[name=chkTitle]').val([$('input[name=hidHoziTitle]').val()]);
		$('input[name=chkNaiyou]').val([$('input[name=hidHoziNaiyou]').val()]);
		frmOshirase.elements['selKeisaiYFrom[year]'].value=frmOshirase.hidHoziDateFromY.value;
		frmOshirase.elements['selKeisaiMFrom[month]'].value=frmOshirase.hidHoziDateFromM.value;
		frmOshirase.elements['selKeisaiDFrom[day]'].value=frmOshirase.hidHoziDateFromD.value;
		frmOshirase.elements['selKeisaiYTo[year]'].value=frmOshirase.hidHoziDateToY.value;
		frmOshirase.elements['selKeisaiMTo[month]'].value=frmOshirase.hidHoziDateToM.value;
		frmOshirase.elements['selKeisaiDTo[day]'].value=frmOshirase.hidHoziDateToD.value;
		$('input[name=rdoTemp]').val([$('input[name=hidHoziTemp]').val()]);
		//↑↑↑ページ遷移時は検索条件が変更されていても元の状態に戻す↑↑↑
		frmOshirase.hidRcdNumber.value=(frmOshirase.page.value - 1) * frmOshirase.hidHoziKensu.value;
		frmOshirase.submit();
	});
});
