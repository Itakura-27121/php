/**
 *
 * 検索画面項目一覧ヘッダ固定用スクリプト
 * @returns
 */
$(function(){
	$("#detailHeaderContainer").css('top' ,(parseInt($("#header").outerHeight())));
	
    $("#contents1").scroll(function(evt) {
    	
		/** 項目一覧ヘッダ固定のイベント追加 **/
        var $detailTable = $("#detailTable");
        if ($detailTable.length) {
        	$("#detailHeaderContainer").css('top' ,(parseInt($("#header").outerHeight())));
            var detailTableTop = $detailTable.get( 0 ).offsetTop - $('#header').outerHeight();
            
			var leftPoint = $('#detailTable').offset().left;
			$('#detailHeader').css({"margin-left": leftPoint});

            var offsetWidth = $(this).scrollLeft();
            if ($("#contents1").scrollTop() > detailTableTop) {
                $("#detailHeaderContainer").css({"left": 0}).show();
            } else {
                $("#detailHeaderContainer").hide();
            }
    		if(aspit && aspit.eqDeviceType(DEVICE_IOS)){
    			$("#detailHeaderContainer").css("position","absolute");
    			if($('#buttonContainer.fixed')[0]){
    			}
    		}
        }
    });
    //ウィンドウリサイズイベントに処理紐づけ
    $(window).resize(function () {
		$('#contents1').trigger('scroll');
    });
	$('#contents1').trigger('scroll');
});
