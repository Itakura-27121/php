isSlide = true;

$(function() {
	// セレクトボックスのイベント
	// valueのリンクに遷移する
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

	// アプリケーションメニュー表示処理
	$('.carousel[data-type="multi"] .item').each(function() {
		var next = $(this).next();
		if (!next.length) {
			next = $(this).siblings(':first');
		}
		next.children(':first-child').clone().appendTo($(this));

		for (var i = 0; i < 6; i++) {
			next = next.next();
			if (!next.length) {
				next = $(this).siblings(':first');
			}

			next.children(':first-child').clone().appendTo($(this));
		}
	});

	// アプリケーションメニュー前へ
	$('.carousel-prev:enabled').mousedown(function(event){
		$('#gyomuCarousel .item').first().before($('#gyomuCarousel .item').last());
	});
	// アプリケーションメニュー次へ
	$('.carousel-next:enabled').mousedown(function(event){
		$('#gyomuCarousel .item').last().after($('#gyomuCarousel .item').first());

	});

	// アプリケーションメニュークリック時の確認処理
	$('#gyomuCarousel .item button').on('click', function () {
		if($(this).data('confirm') && isConfirmMove() && !confirmMove($(this).data('confirm-name'))){
			return;
		}

		window.open($(this).data('url'), $(this).data('target'));
	});

	// リンクをクリックした場合の確認処理
	$('a[data-confirm=1]').on('click',function(){
		if(isConfirmMove() && !confirmMove($(this).data('confirm-name'))){
			return false;
		}
		return true;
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


/**
 * 親フレームに移動確認用メソッドがあるか
 * @returns
 */
function isConfirmMove(){/*
	if(){

	}*/

	if(typeof parent.afExistsUnreflectedInput == 'function'){
		return parent.afExistsUnreflectedInput();
	}
	return true;
}
