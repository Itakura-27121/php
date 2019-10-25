
//掲示板マスタ登録・編修画面
$(function(){
	//カテゴリ名称
	$('#frmtouroku').submit(function(){
		// ◆ 入力チェック ◆
		// キーワード - SQL不正文字列チェック
		var xValue=document.frmsubmit.apstrMeishou.value;

		while(xValue.search("[']")!=-1){
			xValue=xValue.replace("'", "");
		}

		while(xValue.search('["]')!=-1){
			xValue=xValue.replace('"', '');
		}
		document.frmsubmit.apstrMeishou.value = xValue;

		//カテゴリ名称、表示順入力必須チェック
		var meishouCheck = $('#categoryName').val();
		var hyoujiCheck = $('#apintHyoujijun').val();

		if (meishouCheck == ""){
			if($('#frmtouroku').hasClass('cate')){
				alert('掲示板カテゴリ名称を入力してください。');
			}else{
				alert('掲示板名称を入力してください。');
			}
			$('#categoryName').focus();
			return false;
		}else if (meishouCheck.bytes() > 20){
			alert('掲示板カテゴリ名称は半角20字(全角10字)以内で入力してください。');
			$('#categoryName').focus();
			return false;
		}else if (hyoujiCheck == ""){
			alert('表示順を入力してください。');
			$('#apintHyoujijun').focus();
			return false;
		}else if(hyoujiCheck.match( /[^0-9]+/ )){
			alert("表示順は半角3桁以内で入力してください。");
			$('#apintHyoujijun').focus();
			return false;
		}
	});

	//削除ボタン(編修)
	$('#Mdelete').on('click',function(){

		event.preventDefault();
		$.ajax({
			type: 'POST',
			url: $(this).data('url'),
			data: $('#frmtouroku').serializeArray(),
			dataType:'json'
		}).done(function(data){

			if(data.data){
				if($('#Mdelete').hasClass('cate')){
					alert("掲示板マスタが登録されているため削除できません。");
				}else{
					alert("掲示板が投稿されているため削除できません。");
				}
				return false;
			}else{
				//識別フラグ(削除)を付ける
				$("<input>", {
					type: 'hidden',
					name: 'hidDelete',
					value: 1
				}).appendTo('#frmtouroku');
				$('#frmtouroku').submit();
				return false;
			}
		});
	});

	//更新ボタン(編修)
	$('#Mupdate').on('click',function(){
		$('#frmtouroku').submit();
		return false;
	});

	//新規登録ボタン(登録)
	$('#Msubmit').on('click',function(){
	 var codeCheck = $('#apintcode').val();

	 if (codeCheck == "") {
		alert('コードを入力してください。');
		$('#apintcode').focus();
		return false;
	 }else if(codeCheck.match( /[^0-9]+/ )){
		alert("コードは半角4桁以内で入力してください。");
		$('#apintcode').focus();
		return false;
	 }
     var minValue = 1;
     if (codeCheck - 0 < minValue) {
         alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, 'コード', minValue));
			$('#apintcode').focus();
         return false;
     }
		event.preventDefault();
		$.ajax({
			type: 'POST',
			url: $(this).data('url'),
			data: $('#frmtouroku').serializeArray(),
			dataType:'json'
		}).done(function(data){

			if(data.data){
				alert("コードが重複しています。別のコードを入力してください。");
				$('#apintcode').focus();
				return false;
			}else{
				$('#frmtouroku').submit();
				return false;
			}
		});
		return;
	});

});

//Byte計算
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



