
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

		//コード、カテゴリ名称、表示順入力必須チェック
		var codeCheck = $('#apintcode').val();
		var meishouCheck = $('#bbsName').val();
		var hyoujiCheck = $('#apintHyoujijun').val();

		if (codeCheck != undefined) {
			if (codeCheck == "" || codeCheck.match( /[^0-9]+/ ) || codeCheck.bytes() > 4){
				alert('コードは半角4桁以内で入力してください。');
				$('#apintcode').focus();
				return false;
			}

	        var minValue = 1;
	        if (codeCheck - 0 < minValue) {
	            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, 'コード', minValue));
				$('#apintcode').focus();
	            return false;
	        }
		}
		if (meishouCheck == "" || meishouCheck.bytes() > 20){
			alert('掲示板マスタ名称は半角20字(全角10字)以内で入力してください。');
			$('#bbsName').focus();
			return false;
		}

		if (hyoujiCheck == "" || hyoujiCheck.match( /[^0-9]+/ ) || hyoujiCheck.bytes() > 3){
			alert('表示順は半角3桁以内で入力してください。');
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
				alert("すでに投稿されているため削除できません。");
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

// バリデーション処理
//機能概要 ブランクチェック及びSQL文チェック
function cfValidateIsBlank_ById(xId,xName) {
	return cfValidateIsBlank_jQueryObj($("#"+xId),xName)
}
function cfValidateIsBlank(xObj,xName) {
	return cfValidateIsBlank_jQueryObj($(xObj),xName)
}
function cfValidateIsBlank_jQueryObj($Obj,xName) {
	cfValidateSQL_jQueryObj($Obj);
	var xValue=$Obj.val();

	//両側半角全角スペースを削除
	while(xValue.charAt(0)==" "||xValue.charAt(0)=="　"){xValue = xValue.slice(1,99)}
	while(xValue.charAt(xValue.length-1)==" "||xValue.charAt(xValue.length-1)=="　"){xValue = xValue.slice(0,xValue.length-1)}
	$Obj.val(xValue)

	if (xValue == "") {
		alert(xName + "を入力してください");
		$Obj.focus();
		return false;
	}
	return true;
}

//機能概要 SQL文チェック
function cfValidateSQL_ById(xId) {
	return cfValidateSQL_jQueryObj($("#"+xId))
}
function cfValidateSQL(xObj) {
	return cfValidateSQL_jQueryObj($(xObj))
}
function cfValidateSQL_jQueryObj($Obj) {
	var xValue=$Obj.val();
	xValue = xValue.split('"').join("");
	xValue = xValue.split("'").join("");
	$Obj.val(xValue);
	return true;
}

//機能概要 メールアドレスチェック
function cfValidateIsMailAddress_ById(xId,xName) {
	return cfValidateIsMailAddress_jQueryObj($("#"+xId),xName)
}
function cfValidateIsMailAddress(xObj,xName) {
	return cfValidateIsMailAddress_jQueryObj($(xObj),xName)
}
function cfValidateIsMailAddress_jQueryObj($Obj,xName) {
	var xValue=$Obj.val();
	if(!xValue.match(/.*@.*\..*/i)){
		alert(xName + "が不正です。もう一度確認してください。");
		return false;
	}
	return true;
}

//機能概要 半角文字数チェック（全角はエラー・文字数超過はエラー）
function cfValidateHankakuLength_ById(xId,maxLength) {
	return cfValidateHankakuLength_jQueryObj($("#"+xId),maxLength)
}
function cfValidateHankakuLength(xObj,maxLength) {
	return cfValidateHankakuLength_jQueryObj($(xObj),maxLength)
}
function cfValidateHankakuLength_jQueryObj($Obj,maxLength) {
	if (!cfValidateIsHankaku_jQueryObj($Obj)) {
		return false;
	}
	if ($Obj.val().length > maxLength) {
		alert("半角"+maxLength + "文字以内で入力してください。");
		$Obj.focus();
		return false;
	}
	return true;
}

//機能概要 全角文字数チェック（全角は2文字・文字数超過はエラー）
function cfValidateZenkakuLength_ById(xId,maxLength) {
	return cfValidateZenkakuLength_jQueryObj($("#"+xId),maxLength)
}
function cfValidateZenkakuLength(xObj,maxLength) {
	return cfValidateZenkakuLength_jQueryObj($(xObj),maxLength)
}
function cfValidateZenkakuLength_jQueryObj($Obj,maxLength) {
	var xValue=$Obj.val();
	var cnt = 0;
	for(var i=0; i<xValue.length; i++){
		cnt += cfGetCharactorLength(xValue.charAt(i));
	}
	if (cnt > maxLength){
		alert("全角"+parseInt(maxLength / 2) + "文字以内で入力してください。");
		$Obj.focus();
		return false;
	}
	return true;
}

//機能概要 日付妥当性チェック
function cfValidateIsDate_ById(xIdYear,xIdMonth,xIdDay) {
	return cfValidateIsDate_jQueryObj($("#"+xIdYear), $("#"+xIdMonth), $("#"+xIdDay));
}
function cfValidateIsDate(xObjYear,xObjMonth,xObjDay) {
	return cfValidateIsDate_jQueryObj($(xObjYear), $(xObjMonth), $(xObjDay));
}

function cfValidateIsDate_jQueryObj($ObjYear,$ObjMonth,$ObjDay) {
	var xYear=$ObjYear.val();
	var xMonth=$ObjMonth.val();
	var xDay=$ObjDay.val();
	var xDate = new Date(xYear,xMonth - 1,xDay);
	var chkMonth

	if (xYear==''){
		alert("日付の設定に誤りがあります。");
		$ObjYear.focus();
		return false;
	}
	chkMonth = xDate.getMonth();
	if (xMonth - 1 != chkMonth){
		alert("日付の設定に誤りがあります。");
		$ObjYear.focus();
		return false;
	}
	return true;
}

//機能概要 日付大小比較チェック(From<To)
function cfValidateDateCompare_ById(xIdFromYear,xIdFromMonth,xIdFromDay,xIdToYear,xIdToMonth,xIdToDay) {
	return cfValidateDateCompare_jQueryObj($("#"+xIdFromYear),$("#"+xIdFromMonth),$("#"+xIdFromDay),$("#"+xIdToYear),$("#"+xIdToMonth),$("#"+xIdToDay));
}
function cfValidateDateCompare(xObjFromYear,xObjFromMonth,xObjFromDay,xObjToYear,xObjToMonth,xObjToDay) {
	return cfValidateDateCompare_jQueryObj($(xObjFromYear), $(xObjFromMonth), $(xObjFromDay),$(xObjToYear), $(xObjToMonth), $(xObjToDay));
}
function cfValidateDateCompare_jQueryObj($ObjFromYear,$ObjFromMonth,$ObjFromDay,$ObjToYear,$ObjToMonth,$ObjToDay) {
	if (!cfValidateDateCompare_ByVal($ObjFromYear.val(),$ObjFromMonth.val(),$ObjFromDay.val(),$ObjToYear.val(),$ObjToMonth.val(),$ObjToDay.val())) {
		alert("日付の範囲指定に誤りがあります。");
		$ObjFromYear.focus();
		return false;
	}
	return true;
}
function cfValidateDateCompare_ByVal(FromYear,FromMonth,FromDay,ToYear,ToMonth,ToDay) {
	var xFromDate;
	var xToDate;
	var chkstr;
	var i;
	xFromDate = FromYear;
	//From月のフォーマット
	if (FromMonth.length == 1){
		xFromDate = xFromDate + "0" + FromMonth;
	}else{
		xFromDate = "" + xFromDate + FromMonth;
	}
	//From日のフォーマット
	if (FromDay.length == 1){
		xFromDate = xFromDate + "0" + FromDay;
	}else{
		xFromDate = "" + xFromDate + FromDay;
	}
	xToDate = ToYear;
	//To月のフォーマット
	if (ToMonth.length == 1){
		xToDate = xToDate + "0" + ToMonth;
	}else{
		xToDate = "" + xToDate + ToMonth;
	}
	//To日のフォーマット
	if (ToDay.length == 1){
		xToDate = xToDate + "0" + ToDay;
	}else{
		xToDate = "" + xToDate + ToDay;
	}
	//数値として比較
	if (eval(xFromDate) > eval(xToDate)){
		return false;
	}
	return true;
}

//文字の長さを返却する(2文字以上を引数に渡さないこと)
function cfGetCharactorLength(xChar) {
	if (escape(xChar).length >= 4) {
		return ("ｱｲｳｴｵｶｷｸｹｺｻｼｽｾｿﾀﾁﾂﾃﾄﾅﾆﾇﾈﾉﾊﾋﾌﾍﾎﾏﾐﾑﾒﾓﾔﾕﾖﾗﾘﾙﾚﾛﾜｦﾝｧｨｩｪｫｯｬｭｮｰ､｡｢｣ﾞﾟ･".indexOf(xChar) == -1) ? 2 : 1;
	} else {
		return ("´¨±×÷°§¶".indexOf(xChar) == -1) ? 1 : 2;
	}
}


