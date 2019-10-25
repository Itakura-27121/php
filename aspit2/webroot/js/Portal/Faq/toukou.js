$(function() {
	//内容確認ボタンクリック
	$('#touroku').on('click', function() {
			//FAQコードチェック
			checkBytes = $('#faqCode').val();
			if (checkBytes.bytes() == 0) {
				alert('ヘルプコードを入力してください。');
				$('#faqCode').focus();
				return false;
			}
			if (checkBytes.bytes() > 40) {
				alert('ヘルプコードは半角英数値の40字数以内で入力してください。');
				$('#faqCode').focus();
				return false;
			}
			if (!isHankakuEisu(checkBytes)) {
				alert('ヘルプコードは半角英数値の40字数以内で入力してください。');
				$('#faqCode').focus();
				return false;
			}

			//表示順チェック
			checkBytes = $('#dispNo').val();
			if (checkBytes.bytes() == 0) {
				alert('表示順を入力してください。');
				$('#dispNo').focus();
				return false;
			}
			if (checkBytes.bytes() > 3) {
				alert('表示順は半角3桁以内で入力してください。');
				$('#dispNo').focus();
				return false;
			}
			if (!isNumeric(checkBytes)) {
				alert('表示順は半角3桁以内で入力してください。');
				$('#dispNo').focus();
				return false;
			}

			//FAQマスタチェック
			var chked = $('input[name="selCategory[]"]:checked').map(function() {
	            return $(this).val();
	        });
			if (chked.length == 0) {
				alert('ヘルプマスタを選択してください。');
				$('input[name="selCategory[]"]')[0].focus();
				return false;
			}

			//タイトルチェック
			checkBytes = $('#txtTitle').val();
			if (checkBytes.bytes() == 0) {
				alert('タイトルを入力してください。');
				$('#txtTitle').focus();
				return false;
			}
			if (checkBytes.bytes() > 100) {
				alert('タイトルは半角100字(全角50字)以内で入力してください。');
				$('#txtTitle').focus();
				return false;
			}

			//検索キーワードチェック
			checkBytes = $('#txtKeyword').val();
			if (checkBytes.bytes() > 100) {
				alert('検索キーワードは半角100字(全角50字)以内で入力してください。');
				$('#txtKeyword').focus();
				return false;
			}

			//内容チェック
			checkBytes = $('#comment').val();
			if (checkBytes.bytes() == 0) {
				alert('内容を入力してください。');
				$('#txtKeyword').focus();
				return false;
			}

			$('input[name="hidfaqCode"]').val($('input[name="faqCode"]').val());
			$('input[name="hiddispNo"]').val($('input[name="dispNo"]').val());
			$('input[name="hidCategory"]').val($('input[name="selCategory"]').val());
			if ($('input[name="dispFlg"]').prop('checked')) {
				$('input[name="hiddispFlg"]').val(1);
			} else {
				$('input[name="hiddispFlg"]').val(0);
			}
			$('input[name="hidtxtTitle"]').val($('input[name="txtTitle"]').val());
			$('input[name="hidtxtKeyword"]').val($('input[name="txtKeyword"]').val());
			$('input[name="hidComment"]').val($('input[name="comment"]').val());

			$('#frmFaqToukou').submit();
	});

	//戻るボタンクリック
	$('#modoru').on('click', function() {
		$('#frmFaqToukou').attr('action', $(this).data('action'));
		$('input[name="hidPhase"]').val(0);
		$('#frmFaqToukou').submit();
	});
});

String.prototype.bytes = function () {
	var length = 0;
	for (var i = 0; i < this.length; i++) {
		var c = this.charCodeAt(i);
		if ((c >= 0x0 && c < 0x81) || (c === 0xf8f0) || (c >= 0xff61 && c < 0xffa0) || (c >= 0xf8f1 && c < 0xf8f4)) {
			length += 1;
		} else {
			length += 2;
		}
	}
	return length;
};

function isHankakuEisu(str){
	str = (str==null)?"":str;
	if(str.match(/^[A-Za-z0-9]*$/)){
		return true;
	}else{
		return false;
	}
}

function isNumeric(str){
	str = (str==null)?"":str;
	if(str.match(/^[0-9]*$/)){
		return true;
	}else{
		return false;
	}
}
