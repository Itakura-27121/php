$(function() {
	//内容確認ボタンクリック
	$('#Touroku').on('click', function() {
		$('input[name="hidSubmit"]').val(1);
		$('#meisai-modoru').remove();
		$('#frmFaqToukou').attr('action', $(this).data('action'));
		$('#frmFaqToukou').submit();
	});

	//戻るボタンクリック
	$('#Return').on('click', function() {
		$('input[name="hidPhase"]:not(#meisai-modoru)').val(3);
		$('#frmFaqToukou').attr('action', $(this).data('action'));
		$('#frmFaqToukou').submit();
	});
});
