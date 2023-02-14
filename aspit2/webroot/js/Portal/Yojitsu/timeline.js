//予実一覧画面
$(function () {
	$(document).on("click", ".text-button, .image-button", function () {	
        $(".text-button, .image-button").prop("disabled", true);
        switch (this.id) {
			case "commandClose":
				// 閉じる
				if (!confirm('予実一覧時系列画面を閉じてよろしいですか？')) {
			        break;
				}
				window.open('about:blank','_self').close();
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button").prop("disabled", false);
        }, 100);
    });
	
	// 詳細項目を開く
	$('#deatil').click(function() {
		$(this).data('displayDetail', !$(this).data('displayDetail'));
		if($(this).data('displayDetail')) {
			$('.detailDisp').show();
			$('#tblHeader').width(allWidth);
			$('#detailHeaderContainer').width(allWidth+1);
			$('#tblDetailMain').width(allWidth);
			$('#detailMainContainer').width(allWidth+1);
			$(this).text('詳細項目を閉じる');
		} else {
			$('.detailDisp').hide();
			$('#tblHeader').width(detailExWidth);
			$('#detailHeaderContainer').width(detailExWidth+1);
			$('#tblDetailMain').width(detailExWidth);
			$('#detailMainContainer').width(detailExWidth+1);
			$(this).text('詳細項目を開く');
		}
	});
	// 行列固定開始（引数はサイズ変更時のコールバック関数）
	if(typeof AspitFixedRowCol !== 'undefined'){
		AspitFixedRowCol.init();
	}
});

/**
* リサイズ時にdivの幅を変える
*/
$(window).resize(function() {
	var h = $("#detailMainContainer table.tblDetailMain").outerHeight();
	var w = $("#detailMainContainer table.tblDetailMain").outerWidth();
	$("#detailMainContainer").height(h+1).width(w+1);
	$("#detailColHeaderContainer").height(h+1);
	$("#detailHeaderContainer").width(w+1);
});
