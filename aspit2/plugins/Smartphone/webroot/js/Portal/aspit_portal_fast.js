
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
			var scrollTop = $("#Content").scrollTop();
			var scrollLeft = $("#Content").scrollLeft();
			$("#detailHeaderContainer")
					.css(
							'top',
							(scrollTop));
			var detailTableTop = $detailTable.get(0).offsetTop;

			var leftPoint = $('#detailMainContainer').offset().left;
			$('#detailHeader').css({
				"margin-left" : leftPoint
			});

			if (scrollTop > detailTableTop) {
				$("#detailHeaderContainer").show();
			} else {
				$("#detailHeaderContainer").hide();
			}

			/** 列ヘッダ固定のイベント追加 * */
			$("#detailColHeaderContainer")
					.css(
							'left',
							(scrollLeft));
			var detailTableLeft = $detailTable.get(0).offsetLeft;


			$("#detailColHeaderContainer").css('top', $detailTable.get(0).offsetTop);
			if (scrollLeft > detailTableLeft) {
				$("#detailColHeaderContainer").show();
			} else {
				$("#detailColHeaderContainer").hide();
			}
			/** 左上隅の表示制御 */
			
			$("#detailKadoHeaderContainer").css('top', scrollTop).css('left',scrollLeft);
			if (scrollLeft > detailTableLeft && scrollTop > detailTableTop) {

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
				}, 100 ) ;
			}, 16,{trailing: false}));
	// ウィンドウリサイズイベントに処理紐づけ
	$(window).resize(function() {
		$('#Content').trigger('scroll');
	});
	$('#Content').trigger('scroll');
});
