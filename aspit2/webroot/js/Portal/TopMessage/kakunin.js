
$(function() {
//新規登録ボタン
	$('#regist').on('click',function(){
		frmKensaku.action='Topmessage/touroku';
	});

//編集ボタン
	$('.edit').on('click',function(){
		var TKN = $(this).attr('data-toukouNo');
		$("<input>", {
            type: 'hidden',
            name: 'toukouNo',
            value: TKN
      }).appendTo('#kensaku'); //formのid

		frmKensaku.action='TopMessage/touroku';
		frmKensaku.submit();
	});

//削除ボタン
	$('.delete').on('click',function(){
		var TKN = $(this).attr('data-toukouNo');
		$("<input>", {
            type: 'hidden',
            name: 'toukouNo',
            value: TKN
      }).appendTo('#kensaku'); //formのid

		$("<input>", {
            type: 'hidden',
            name: 'hidDelete',
            value: 'True'
      }).appendTo('#kensaku');

		frmKensaku.action='TopMessage/kakunin';
		frmKensaku.submit();
	});

	//ページセレクト
	$('#senipage').change(function(){
		var page = $('#senipage').val();
		$("<input>", {
            type: 'hidden',
            name: 'hidMovePage',
            value: page
      }).appendTo('#kensaku');
		frmKensaku.submit();
	});

});


// 『検索』ボタン押下処理
$(function() {
	$('#kensaku').submit(function(){
		var xDateCompareFlg = 1;
		// ◆ 入力チェック ◆
		// キーワード - SQL不正文字列チェック
		var xValue=document.frmKensaku.apstrKensakuNaiyou.value;

		while(xValue.search("[']")!=-1){
			xValue=xValue.replace("'", "");
		}

		while(xValue.search('["]')!=-1){
			xValue=xValue.replace('"', '');
		}
		document.frmKensaku.apstrKensakuNaiyou.value = xValue;

		// 掲載期間(開始) - 日付妥当性チェック(入力がある場合のみ)
		if ((frmKensaku.apintFromYear.selectedIndex != '') || (frmKensaku.apintFromMonth.selectedIndex != 0) || (frmKensaku.apintFromDay.selectedIndex != 0)) {
			var xYear=frmKensaku.apintFromYear.value;
			var xMonth=frmKensaku.apintFromMonth.value;
			var xDay=frmKensaku.apintFromDay.value;
			var xDate = new Date(xYear,xMonth - 1,xDay);
			var chkMonth

			if (xYear=='' || (xYear - 0) < 1900){
				alert("日付の設定に誤りがあります。");

				if(frmKensaku.apintFromYear.disabled == false){
					frmKensaku.apintFromYear.focus();
				}
				return false;
			}

			chkMonth = xDate.getMonth();
			if (xMonth - 1 != chkMonth){
				alert("日付の設定に誤りがあります。");

				if(frmKensaku.apintFromYear.disabled == false){
					frmKensaku.apintFromYear.focus();
				}
				return false;
			}
		} else {
			xDateCompareFlg = 0
		}
		// 掲載期間(終了) - 日付妥当性チェック(入力がある場合のみ)
		if ((frmKensaku.apintToYear.selectedIndex != 0) || (frmKensaku.apintToMonth.selectedIndex != 0) || (frmKensaku.apintToDay.selectedIndex != 0)) {
			var xYear=frmKensaku.apintToYear.value;
			var xMonth=frmKensaku.apintToMonth.value;
			var xDay=frmKensaku.apintToDay.value;
			var xDate = new Date(xYear,xMonth - 1,xDay);
			var chkMonth

			if (xYear=='' || (xYear - 0) < 1900){
				alert("日付の設定に誤りがあります。");

				if(frmKensaku.apintToYear.disabled == false){
					frmKensaku.apintToYear.focus();
				}
				return false;
			}

			chkMonth = xDate.getMonth();
			if (xMonth - 1 != chkMonth){
				alert("日付の設定に誤りがあります。");

				if(frmKensaku.apintToYear.disabled == false){
					frmKensaku.apintToYear.focus();
				}
				return false;
			}
		} else {
			xDateCompareFlg = 0
		}
		// 掲載期間 - 前後チェック(開始・終了ともに入力がある場合のみ)
		if (xDateCompareFlg == 1) {
			var FromYear=frmKensaku.apintFromYear.value;
			var FromMonth=frmKensaku.apintFromMonth.value;
			var FromDay=frmKensaku.apintFromDay.value;
			var FromDate;
			var ToYear=frmKensaku.apintToYear.value;
			var ToMonth=frmKensaku.apintToMonth.value;
			var ToDay=frmKensaku.apintToDay.value;
			var ToDate;
			var chkstr;
			var i;
			FromDate = FromYear;
			//FromÌtH[}bg
			if (FromMonth.length == 1){
				FromDate = FromDate + "0" + FromMonth;
			}else{
				FromDate = "" + FromDate + FromMonth;
			}
			//FromúÌtH[}bg
			if (FromDay.length == 1){
				FromDate = FromDate + "0" + FromDay;
			}else{
				FromDate = "" + FromDate + FromDay;
			}
			ToDate = ToYear;
			//ToÌtH[}bg
			if (ToMonth.length == 1){
				ToDate = ToDate + "0" + ToMonth;
			}else{
				ToDate = "" + ToDate + ToMonth;
			}
			//ToúÌtH[}bg
			if (ToDay.length == 1){
				ToDate = ToDate + "0" + ToDay;
			}else{
				ToDate = "" + ToDate + ToDay;
			}
			if (eval(FromDate) > eval(ToDate)){
				alert("日付の範囲指定に誤りがあります。");
				return false;
			}
		}
	});
});


//『登録・更新』ボタン押下処理
$(function() {


	$('#submit').on('click',function(){

		// 内容 - SQL不正文字列チェック
		var xValue = document.frmsubmit.apstrTourokuNaiyou1.value ;
		var x2Value = document.frmsubmit.apstrTourokuNaiyou2.value ;
		while(xValue.search("[']")!=-1){
			xValue=xValue.replace("'", "");
			x2Value=x2Value.replace("'", "");
		}

		while(xValue.search('["]')!=-1){
			xValue=xValue.replace('"', '');
			x2Value=x2Value.replace('"', '');
		}
		document.frmsubmit.apstrTourokuNaiyou1.value = xValue;
		document.frmsubmit.apstrTourokuNaiyou2.value = x2Value;

		//内容チェック
		var checkBytes = $('#txtNaiyou1').val();
		if (checkBytes == "") {
			alert('内容を入力してください。');
			$('#txtNaiyou1').focus();
			return false;
		}
		// 掲載期間(開始) - 日付妥当性チェック(入力がある場合のみ)
		var xDateCompareFlg = 1;
		var DatevalchkFrom = $('#fromYear').val() + $('#fromMonth').val() + $('#fromDay').val();
		var DatevalchkTo = $('#toYear').val() + $('#toMonth').val() + $('#toDay').val();

		if (DatevalchkFrom == "" || DatevalchkTo == ""){
			alert("日付を入力してください。");
			return false;
		}

		if ((frmsubmit.apintTKFromYear.selectedIndex != '') || (frmsubmit.apintTKFromMonth.selectedIndex != 0) || (frmsubmit.apintTKFromDay.selectedIndex != 0)) {
			var xYear=$('#fromYear').val();
			var xMonth=$('#fromMonth').val();
			var xDay=$('#fromDay').val();
			var xDate = new Date(xYear,xMonth - 1,xDay);
			var chkMonth

			if (xYear=='' || (xYear - 0) < 1900){
				alert("日付の設定に誤りがあります。");

				if(frmsubmit.apintTKFromYear.disabled == false){
					frmsubmit.apintTKFromYear.focus();
				}
				return false;
			}

			chkMonth = xDate.getMonth();
			if (xMonth - 1 != chkMonth){
				alert("日付の設定に誤りがあります。");

				if(frmsubmit.apintTKFromYear.disabled == false){
					frmsubmit.apintTKFromYear.focus();
				}
				return false;
			}
		} else {
			xDateCompareFlg = 0
		}
		// 掲載期間(終了) - 日付妥当性チェック(入力がある場合のみ)
		if ((frmsubmit.apintTKToYear.selectedIndex != 0) || (frmsubmit.apintTKToMonth.selectedIndex != 0) || (frmsubmit.apintTKToDay.selectedIndex != 0)) {
			var xYear=$('#toYear').val();
			var xMonth=$('#toMonth').val();
			var xDay=$('#toDay').val();
			var xDate = new Date(xYear,xMonth - 1,xDay);
			var chkMonth

			if (xYear=='' || (xYear - 0) < 1900){
				alert("日付の設定に誤りがあります。");

				if(frmsubmit.apintTKToYear.disabled == false){
					frmsubmit.apintTKToYear.focus();
				}
				return false;
			}

			chkMonth = xDate.getMonth();
			if (xMonth - 1 != chkMonth){
				alert("日付の設定に誤りがあります。");

				if(frmsubmit.apintTKToYear.disabled == false){
					frmsubmit.apintTKToYear.focus();
				}
				return false;
			}
		} else {
			xDateCompareFlg = 0
		}
		// 掲載期間 - 前後チェック(開始・終了ともに入力がある場合のみ)
		if (xDateCompareFlg == 1) {
			var FromYear=$('#fromYear').val();
			var FromMonth=$('#fromMonth').val();
			var FromDay=$('#fromDay').val();
			var FromDate;
			var ToYear=$('#toYear').val();
			var ToMonth=$('#toMonth').val();
			var ToDay=$('#toDay').val();
			var ToDate;
			var chkstr;
			var i;
			FromDate = FromYear;

			//FromÌtH[}bg
			if (FromMonth.length == 1){
				FromDate = FromDate + "0" + FromMonth;
			}else{
				FromDate = "" + FromDate + FromMonth;
			}
			//FromúÌtH[}bg
			if (FromDay.length == 1){
				FromDate = FromDate + "0" + FromDay;
			}else{
				FromDate = "" + FromDate + FromDay;
			}
			ToDate = ToYear;
			//ToÌtH[}bg
			if (ToMonth.length == 1){
				ToDate = ToDate + "0" + ToMonth;
			}else{
				ToDate = "" + ToDate + ToMonth;
			}
			//ToúÌtH[}bg
			if (ToDay.length == 1){
				ToDate = ToDate + "0" + ToDay;
			}else{
				ToDate = "" + ToDate + ToDay;
			}
			if (eval(FromDate) > eval(ToDate)){
				alert("日付の範囲指定に誤りがあります。");
				return false;
			}
		}
	});
});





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

