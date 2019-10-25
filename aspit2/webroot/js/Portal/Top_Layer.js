
//処理中表示
function afAjaxWaitShow() {
	$("#imgAjaxWait").show();
	$("#idAjaxWaitBlock").show();
	$("#idAjaxWaitBlockIFrame").css("display", "block");
}

//処理中非表示
function afAjaxWaitHide() {
	$("#imgAjaxWait").hide();
	$("#idAjaxWaitBlock").hide();
	$("#idAjaxWaitBlockIFrame").css("display", "none");
}


//ポータル設定
// アイコンをクリックした場合は、ファイル選択をクリックした挙動とする
$(function() {
    $('#file_select_icon').on('click', function() {
        $('#file_select').trigger('click');
    });
});

//ファイル名取得、表示
$(function(){
	$('#file_select').change(function() {
		$('#file_name').val($(this).val());
		$('#file_name').val($(this).prop('files')[0].name);
	});
});

//タブコントロール

$(function() {
	$('.Tabbox span').click(function() {

		var index = $('.Tabbox span').index(this);

		$('.content').css('display','none');

		$('.content').eq(index).css('display','block');

		$('.Tabbox span').removeClass('select');

		$(this).addClass('select')
	});
});
