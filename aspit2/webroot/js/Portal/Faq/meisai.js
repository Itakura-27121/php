$(function(){
	$('#faqAna').submit(function(){
		if($('textarea[name=txtComment]').val() ==""){
			alert('コメント文を入力してください。');
			return false;
		}
		if(!aspit.validateMaxLength($('textarea[name=txtComment]'), 'コメント文', 500)){
			return false;
		}
	});
});