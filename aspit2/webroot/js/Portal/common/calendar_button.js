$(function(){
	$('.show-calendar').click(function(){
		$('#divCalender').remove();

		var year = $(this).data('year-id');
		var month = $(this).data('month-id');
		var day = $(this).data('day-id');

		var startYear = $(this).data('start-year');
		var endYear = $(this).data('end-year');
		var title = $(this).data('title');

		$('#' + year).parent().append('<div id="divCalender" class="PopupWrapper"></div>');

		csSetCalender(year, month, day, title,null,null,startYear,endYear, $('#' + year).parent().height(), $('#' + year).parent().position().left);
	});

	$('#idPopupBackgroundWrapper').click(function(){
		cfClosePopup();
	});
});

