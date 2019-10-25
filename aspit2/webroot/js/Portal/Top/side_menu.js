$(function(){

	// 衛生管理情報ポップアップ処理
	$('#EiseiKanri').click(function(){
		window.open($(this).attr('href'),
				'衛生管理情報サービス',
				'width=1065,height=600,'
			    + 'top=' + (screen.availHeight-600) /2
			    + ',left=' + (screen.availWidth - 1065) /2
 			    +',menubar=0,toolbar=0,locatio=0,statu=0,resizable,scrollbars');
		return false;
	});
	
});