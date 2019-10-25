//社内掲示板記事削除確認画面
$(function(){

	//戻るクリック時処理
	$('#Return').on('click', function(){
		$('#frmBbsInt').attr('action', '/' + CLIENT_PHP_BASE + '/portal/bbsint/detail');
		$('#frmBbsInt').submit();
	});
	//戻るクリック時処理
	$('#Itiran').on('click', function(){
		$('#frmBbsInt').submit();
	});


	$('#Delete').on('click', function(){
		if ($('#frmBbsInt input[name=hidAnswerFlg]').val() == 1) {
			alert('既に回答が投稿されているため削除できません。');
			return false;
		}
		$('input[name=hidFlgDel]').val("1");
		$('input[name=hidSeqNo]').val("1");
		$('#frmBbsInt').submit();
	});
});
