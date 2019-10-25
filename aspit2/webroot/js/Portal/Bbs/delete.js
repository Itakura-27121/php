//社内掲示板記事削除確認画面
$(function(){

	//戻るクリック時処理
	$('#Return').on('click', function(){
		$('#frmBBS').attr('action', '/' + CLIENT_PHP_BASE + '/portal/bbs/detail');
		$('#frmBBS').submit();
	});
	

	//戻るクリック時処理
	$('#Itiran').on('click', function(){
		$('#frmBBS').submit();
	});

	$('#Delete').on('click', function(){
		if ($('input[name=hidAnswerFlg]').val() == 1) {
			alert('既に回答が投稿されているため削除できません。');
			return false;
		}
		$('input[name=hidFlgDel]').val("1");
		$('input[name=hidSeqNo]').val("1");
		$('#frmBBS').submit();
	});
});
