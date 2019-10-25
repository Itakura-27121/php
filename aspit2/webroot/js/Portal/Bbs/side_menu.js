
$(function(){
 	/** パネル内のリンク押下時、パネル開閉イベントを無効化する **/
 	$('.badge').on('click', function(e){
		e.stopPropagation();
	});
});