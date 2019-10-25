/**
 * 社内掲示板トップページ
 *
 */

jQuery.fn.hasScrollBar = function() {
    return this.get(0) ? this.get(0).scrollHeight > this.innerHeight() : false;
}

//社内掲示板トップ画面
$(function() {
	/**
	 * 無限スクロール
	 */
	// 4番目以降ループで非表示（4番目は仮）
	$('.toukouList').each(function(i, elem){
		if(i < 3){
			return true;
		} else {
			$(this).hide();
		}
	});
	
	console.log( $('.MainPane').attr('scrollHeight'));
	// サイドメニューより下になるまで表示
	while($('.toukouList:hidden').length
		&& ($('.MainPane').offset().top + $('.MainPane').outerHeight() <= $('#side').offset().top + $('#side').outerHeight()
			|| !$('#contents1').hasScrollBar()
		)){
		$('.toukouList:hidden:first').show();
	}

	$("#contents1").bottom({proximity: 0.1});
 	$("#contents1").bind("bottom", function() {
		var obj = $(this);
		if (!obj.data("loading")) {
			obj.data("loading", true);

			setTimeout(function() {
				// 4番目以降ループで表示
				$('.toukouList').each(function(i){
					if(i < 3){
						return true;
					}
				});
				// 4番目以降3件ずつ表示させる
				$('.toukouList:hidden:first').show();
				$('.toukouList:hidden:first').show();
				$('.toukouList:hidden:first').show();
				obj.data("loading", false);
			}, 1500);
		}
	});
 	/** パネル内のリンク押下時、パネル開閉イベントを無効化する **/
 	$('.panel-heading a, .panel-heading p').on('click', function(e){
		e.stopPropagation();
	});
});