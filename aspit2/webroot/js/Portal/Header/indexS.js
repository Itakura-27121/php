$(function (){

	// セレクトボックスのイベント
	// valueのリンクに遷移する
	// TODO 確認メッセージ
	$('#HeadUserSelect').change(function(){
		if($(this).val() == '#'){
			return;
		}
		if($(this).find('option:selected').data("isSwhitch")){
			//スイッチング処理
			
			
			//ユーザ名またはユーザIDを入れて確認アラート
			if($(this).find('option:selected').data("userName")){
				if(!confirmSwitchUser($(this).find('option:selected').data('userName'))){
					$(this).find('option').first().prop('selected', true);
					return;
				}
			}else{
				if(!confirmSwitchUser($(this).find('option:selected').data('userId'))){
					$(this).find('option').first().prop('selected', true);
					return;
				}
			}

			//hiddenにselectのdataを入れる
			$("#kigyoCd").val($(this).find('option:selected').data("kigyoCd"));
			$("#userId").val($(this).find('option:selected').data("userId"));
			$("#kubun").val($(this).find('option:selected').data("kubun"));
			
			//ポータルトップURLを退避
			var pturl = $(this).find('option:selected').val();
			
			$(this).blur();
			$.ajax({
				type: 'POST',
				url: $(this).find('option:selected').data('url'),
				data: $('#HeadUserSelectForm').serializeArray(),
				dataType:'json'
				
			})
			.done(function(data){

				if(data.data){
					//ポータルトップに遷移
					parent.location.href = pturl;
					return false;
				}else{
				   //失敗処理
					alert('ユーザーの切替に失敗しました');
					parent.location.href = pturl;
					return false;
				}
				
			})
			.fail(function(message){
				alert('ユーザーの切替に失敗しました');
					parent.location.href = pturl;
					return false;
			});

			return;
			
			
		}else if($(this).find('option:selected').data("isSwhitchEnd")){
			//スイッチング終了処理
			if(!confirmUser($(this).find('option:selected').data('message'))){
					$(this).find('option').first().prop('selected', true);
					return;
			}
			
			//ポータルトップURLを退避
			var pturl = $(this).find('option:selected').val();
			
			$.ajax({
				type: 'POST',
				url: $(this).find('option:selected').data('url'),
				data: $('#HeadUserSelectForm').serializeArray(),
				dataType:'json'
				
			})
			.done(function(data){

				if(data.data){
					//ポータルトップに遷移
					parent.location.href = pturl;
					return false;
				}else{
				   //失敗処理
					alert('ユーザーの切替に失敗しました');
					return false;
				}
			})
			
			.fail(function(message){
				alert('ユーザーの切替に失敗しました');
					parent.location.href = pturl;
					return false;
				
			});
			
			return;
			
		}else if(!confirmUser($(this).find('option:selected').data('message'))){
			$(this).find('option').first().prop('selected', true);
			return;
		}
		
		
		form = $('#HeadUserSelectForm');
		form.attr('action', $(this).val());
		form.submit();
	});

	// ハンバーガーメニュークリック時にメニューを開閉する
	$('[data-toggle="offcanvas"]').click(function () {
		$('.row-offcanvas').toggleClass('active')
	});

	// FAQポップアップ処理
	$('#PopUpFaq').click(function(){
		window.open($(this).data('url'),
				'お問い合わせ',
				'width=1165,height=600,'
			    + 'top=' + (screen.availHeight-600) /2
			    + ',left=' + (screen.availWidth - 1165) /2
 			    +',menubar=0,toolbar=0,locatio=0,statu=0,resizable,scrollbars');
	});

	// tppロゴクリック時の動作
	$('#TopLogo').click(function(){
		if($(this).data('confirm') == 1 && !confirmMove($(this).data('confirm-name'))){
			return false;
		}
		window.open($(this).data('url'),$(this).data('target'));
	});

	// ホームボタンクリック時の動作
	$('#MoveHome').click(function(){
		if($(this).data('confirm') == 1 && !confirmMove($(this).data('confirm-name'))){
			return false;
		}
		parent.location.href=$(this).data('url');
	});
});


/**
 * 移動時の確認メソッド。
 * @param pageName
 * @returns
 */
function confirmMove(pageName){
	return confirmUser(pageName + 'ページに移動');
}
function confirmUser(message){
	return window.confirm(message + 'します。よろしいですか？');
}
function confirmSwitchUser(userid){
	return window.confirm(userid + 'へユーザー切替を行いますか？');
}
