$(function() {
	//リスト→詳細画面
	
	$('.meisiaButton').on('click', function() {
		window.open('',
				'faqSubWin',
				'width=1165,height=600,'
			    + 'top=' + (screen.availHeight-600) /2
			    + ',left=' + (screen.availWidth - 1165) /2
 			    +',menubar=0,toolbar=0,locatio=0,statu=0,resizable,scrollbars');
		$('input[name="hidToukouNo"]').val($(this).data('value'));
		$('#frmFaqMeisai').submit();
	});
	
	
    $('.btn-info').on('click', function() {

        $(this).prop("disabled", true);
    
	    timer_button = this;
 	
        // ボタン操作不可 1秒後に更新
        setTimeout(function() {
			$(timer_button).prop("disabled", false);
			$(timer_button).closest('form').submit();

        }, 1500);
                   
    });
	
	
	
});
