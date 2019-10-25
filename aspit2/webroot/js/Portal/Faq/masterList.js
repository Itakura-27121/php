$(function(){
	$('.linkButton').on('click', function() {
		$('input[name="faqMasterNo"]').val($(this).data('value'));
		$('#frmMasterList').submit();
	});
});
