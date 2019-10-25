
$(function(){
	/**
	 * �����X�N���[��
	 */
/*	$("#contents1").bottom({proximity: 0.1});
 	$("#contents1").bind("bottom", function() {
		var obj = $(this);
		if (!obj.data("loading")) {
			obj.data("loading", true);

			$("#accordion1").append("<li>Loading...</li>");
			$("#accordion2").hide();
			$("#accordion3").hide();

			setTimeout(function() {
				$('#accordion1 li:last').remove();
				$("#accordion2").show();
				$("#accordion3").show();
				$("#accordion1").html(htmlStr).trigger("create");

				obj.data("loading", false);
			}, 1500);
		}
	});
    $('html,body').animate({ scrollTop: 0 }, '1');*/

	/**
	 * �����X�N���[��
	 */
	// 4�Ԗڈȍ~���[�v�Ŕ�\���i4�Ԗڂ͉��j
	$('.toukouList').each(function(i, elem){
		if(i < 3){
			return true;
		} else {
			$(this).hide();
		}
	});

	$("#contents1").bottom({proximity: 0.1});
 	$("#contents1").bind("bottom", function() {
		var obj = $(this);
		if (!obj.data("loading")) {
			obj.data("loading", true);

			setTimeout(function() {
				// 4�Ԗڈȍ~���[�v�ŕ\��
				$('.toukouList').each(function(i){
					if(i < 3){
						return true;
					}
				});
				// 4�Ԗڈȍ~3�����\��������
				$('.toukouList:hidden:first').show();
				$('.toukouList:hidden:first').show();
				$('.toukouList:hidden:first').show();
				obj.data("loading", false);
			}, 1500);
		}
	});



 	/** �p�l�����̃����N�������A�p�l���J�C�x���g�𖳌������� **/
 	$('.panel-heading a, .panel-heading a').on('click', function(e){
		e.stopPropagation();
	});
});