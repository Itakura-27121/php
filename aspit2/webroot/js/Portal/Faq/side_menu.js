$(function(){
	$('aside .selected').toggleClass('active', true);
	$( 'input[name="selCategory"]:radio' ).change(function(){
		$(this).parents('form').submit();
	});
	$( 'label.faq-nav-default.active' ).click(function(){
		$( 'input[name="selCategory"]:radio' ).trigger('change');
	});
	
	$('#createFaq').on('click', function(){
		window.open($(this).data('url'),
				'faqSubWin',
				'width=1165,height=600,'
			    + 'top=' + (screen.availHeight-600) /2
			    + ',left=' + (screen.availWidth - 1165) /2
 			    +',menubar=0,toolbar=0,locatio=0,statu=0,resizable,scrollbars');
	});
	
	
});