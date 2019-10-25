$(function (){

	// セレクトボックスのイベント
	// valueのリンクに遷移する
	// TODO 確認メッセージ
	$('#HeadUserSelect').change(function(){
		if($(this).val() == '#'){
			return;
		}
		if(!confirmUser($(this).find('option:selected').data('message'))){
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

