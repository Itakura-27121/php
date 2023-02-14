
$(function(){
   
	$(window).on('resize',function(){
		if(aspit.eqDeviceType(DEVICE_IOS)){
			$('#Content').height(($('body').height() - $("#commandAnchor").height()));
		}else{
			$('#Content').height((window.innerHeight - $("#commandAnchor").height()));
		}
	});
	
	if(aspit.eqDeviceType(DEVICE_IOS)){
		$('html,body').css('height','100%');
	}
	$(window).trigger('resize');
});

/**
*
* 検索画面項目一覧ヘッダ固定用スクリプト
* @returns
*/
$(function() {
	$("#detailHeaderContainer").css('top',
			(parseInt($("#commandAnchor").outerHeight())));
	
	var scrollEndId;
	var ajastHeader =  function (){
		/** 項目一覧ヘッダ固定のイベント追加 * */
		var $detailTable = $("#detailMainContainer");
		if ($detailTable.length) {
			$("#detailHeaderContainer")
					.css(
							'top',
							($("#Content").scrollTop()));
			var detailTableTop = $detailTable.get(0).offsetTop;

			var leftPoint = $('#detailMainContainer').offset().left;
			$('#detailHeader').css({
				"margin-left" : leftPoint
			});

			var offsetWidth = $(this).scrollLeft();
			var scrollTop = $("#Content").scrollTop();
			if ($("#Content").scrollTop() > detailTableTop) {
				$("#detailHeaderContainer").show();
			} else {
				$("#detailHeaderContainer").hide();
			}

			/** 列ヘッダ固定のイベント追加 * */
			$("#detailColHeaderContainer")
					.css(
							'left',
							($("#Content").scrollLeft()));
			var detailTableLeft = $detailTable.get(0).offsetLeft;

			var leftPoint = $('#detailMainContainer').offset().left;
			$('#detailHeader').css({
				"margin-left" : leftPoint
			});

			var offsetWidth = $(this).scrollLeft();
			var scrollTop = $("#Content").scrollLeft();
			$("#detailColHeaderContainer").css('top', $detailTable.get(0).offsetTop);
			if ($("#Content").scrollLeft() > detailTableLeft) {
				$("#detailColHeaderContainer").show();
			} else {
				$("#detailColHeaderContainer").hide();
			}
			/** 左上隅の表示制御 */
			
			$("#detailKadoHeaderContainer").css('top', $("#Content").scrollTop()).css('left',$("#Content").scrollLeft());
			if ($("#Content").scrollLeft() > detailTableLeft && $("#Content").scrollTop() > detailTableTop) {

				$("#detailKadoHeaderContainer").show();
			}else {

				$("#detailKadoHeaderContainer").hide();
			}
		}
	};

	$("#Content")
		.scroll(_.throttle(
			function(evt) {
				ajastHeader();
				clearTimeout( scrollEndId ) ;

				scrollEndId = setTimeout( function () {
					ajastHeader() ;
				}, 500 ) ;
			}, 16,{trailing: false}));
	// ウィンドウリサイズイベントに処理紐づけ
	$(window).resize(function() {
		$('#Content').trigger('scroll');
	});
	$('#Content').trigger('scroll');
});
