/* このファイルの修正時はvbs_html.aspのcsIncludeCommonJavascriptHtmlHeaderを更新すること！！ */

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
		csFocus($Obj);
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

//機能概要  ファイル名に使用不可の文字を削除して返却
function cfCheckFileName(xValue) {
	xValue = xValue.split("\\").join("");
	xValue = xValue.split("/").join("");
	xValue = xValue.split(":").join("");
	xValue = xValue.split("*").join("");
	xValue = xValue.split("?").join("");
	xValue = xValue.split('"').join("");
	xValue = xValue.split("<").join("");
	xValue = xValue.split(">").join("");
	xValue = xValue.split("|").join("");
	return xValue;
}

//機能概要 ファイル名チェック
function cfValidateFileName_ById(xId) {
	return cfValidateFileName_jQueryObj($("#"+xId));
}
function cfValidateFileName(xObj) {
	return cfValidateFileName_jQueryObj($(xObj));
}
function cfValidateFileName_jQueryObj($Obj) {
	var arrayNgFiles = new Array("CON", "PRN", "AUX", "NUL", "COM1", "COM2", "COM3", "COM4", "COM5", "COM6", "COM7", "COM8", "COM9", "LPT1", "LPT2", "LPT3", "LPT4", "LPT5", "LPT6", "LPT7", "LPT8", "LPT9");
	var xValue = cfCheckFileName($Obj.val());
	$Obj.val(xValue);
	for (i = 0; i < arrayNgFiles.length; i++) {
		if (xValue.toUpperCase() == arrayNgFiles[i]) {
			alert("指定されたファイル名は使用できません。別の名前を指定してください。");
			csFocus($Obj);
			return false;
		}
	}
	return true;
}

//機能概要 中括弧有無チェック
function cfValidateBracket_ById(xId) {
	return cfValidateBracket_jQueryObj($("#"+xId))
}
function cfValidateBracket(xObj) {
	return cfValidateBracket_jQueryObj($(xObj))
}
function cfValidateBracket_jQueryObj($Obj) {
	var xValue=$Obj.val();
	xValue = xValue.split("{").join("");
	xValue = xValue.split("}").join("");
	$Obj.val(xValue);
	return true;
}

//機能概要 カンマチェック
function cfValidateComma_ById(xId) {
	return cfValidateComma_jQueryObj($("#"+xId))
}
function cfValidateComma(xObj) {
	return cfValidateComma_jQueryObj($(xObj))
}
function cfValidateComma_jQueryObj($Obj) {
	var xValue=$Obj.val();
	xValue = xValue.split(",").join("");
	$Obj.val(xValue);
	return true;
}
//機能概要 カンマ入力ＮＧ
function cfValidateRejectComma_ById(xId) {
	return cfValidateRejectComma_jQueryObj($("#"+xId))
}
function cfValidateRejectComma(xObj) {
	return cfValidateRejectComma_jQueryObj($(xObj))
}
function cfValidateRejectComma_jQueryObj($Obj) {
	var xValue = $Obj.val();
	if (xValue.indexOf(",") > -1) {
		alert("半角カンマは使用できません。");
		csFocus($Obj);
		return false;
	}
	return true;
}

//機能概要 コードチェック(数字のみ許可)(xNum:最小値)
function cfValidateIsCode_ById(xId,xNum) {
	return cfValidateIsCode_jQueryObj($("#"+xId),xNum)
}
function cfValidateIsCode(xObj,xNum) {
	return cfValidateIsCode_jQueryObj($(xObj),xNum)
}
function cfValidateIsCode_jQueryObj($Obj,xNum) {
	var xValue = $Obj.val();
	var i=0;
	var xChkNum;
	
	if (typeof(xNum) == "undefined"){
		xChkNum = 1;
	}else{
		xChkNum = xNum;
	}
	//半角全角スペースを削除
	while(xValue.search("[ 　]")!=-1){
		xValue=xValue.replace(" ", "").replace("　", "");
	}
	//NULLはOK
	if (xValue == ""){
		$Obj.val(xValue);
	}else{
		//先頭が"0"なら取り除く
		while (xValue.charAt(i)=="0"){
			xValue = xValue.slice(1,99)
		}
		if (xValue=="" && $Obj.val()!=""){
			xValue = "0";
		}
		for (i=0; i<xValue.length; i++) {
			if ("0123456789".indexOf(xValue.charAt(i),0) < 0){
				alert("正しい数値を入力してください。");
				csFocus($Obj);
				return false;
			}
		}
		$Obj.val(xValue);
		if (xValue < xChkNum){
			alert(xChkNum + "以上の数値を入力してください");
			csFocus($Obj);
			return false;
		}
	}
	return true;
}

//機能概要 食材コードチェック(xName:項目名,xFlg:null許可フラグ)
function cfValidateIsSyokuzaiCd_ById(xId,xName,xFlg) {
	return cfValidateIsSyokuzaiCd_jQueryObj($("#"+xId),xName,xFlg)
}
function cfValidateIsSyokuzaiCd(xObj,xName,xFlg) {
	return cfValidateIsSyokuzaiCd_jQueryObj($(xObj),xName,xFlg)
}
function cfValidateIsSyokuzaiCd_jQueryObj($Obj,xName,xFlg) {
	var xValue = $Obj.val();
	var ZenByte = "あ".length;
	var zenkaku = "０１２３４５６７８９．－＋＿＠＜＞／＃＄％＆（）＝＊：";
	zenkaku += "ＡＢＣＤＥＦＧＨＩＪＫＬＭＮＯＰＱＲＳＴＵＶＷＸＹＺ";
	zenkaku += "ａｂｃｄｅｆｇｈｉｊｋｌｍｎｏｐｑｒｓｔｕｖｗｘｙｚ";
	var hankaku = "0123456789.-+_@<>/#$%&()=*:";
	hankaku += "ABCDEFGHIJKLMNOPQRSTUVWXYZ";
	hankaku += "abcdefghijklmnopqrstuvwxyz";
	//シングルクォーテーションを削除
	while(xValue.search("[']")!=-1){
		xValue=xValue.replace("'", "");
	}
	//ダブルクォーテーションを削除
	while(xValue.search('["]')!=-1){
		xValue=xValue.replace('"', '');
	}
	//両側半角全角スペースを削除
	while(xValue.charAt(0)==" "||xValue.charAt(0)=="　"){xValue = xValue.slice(1,99)}
	while(xValue.charAt(xValue.length-1)==" "||xValue.charAt(xValue.length-1)=="　"){xValue = xValue.slice(0,xValue.length-1)}
	//ブランクチェック
	if (xFlg == "" || xFlg == false || xFlg == null){
		if (xValue == "") {	
			alert(xName + "を入力してください");
			csFocus($Obj);
			return false;
	}}
	for(cnt=0;cnt<=hankaku.length-1;cnt++){
	  chktarget = zenkaku.substring(cnt*ZenByte,cnt*ZenByte+ZenByte);
	  while(xValue.indexOf(chktarget) >= 0){
	    xValue = xValue.substring(0,xValue.indexOf(chktarget))
	             + hankaku.charAt(cnt)
	             + xValue.substring(xValue.indexOf(chktarget)
	             + ZenByte,xValue.length);
	  }
	}
	//不正文字チェック
	for(cnt=0; cnt<xValue.length; cnt++){ 
		if(hankaku.indexOf(xValue.charAt(cnt),0) == -1){
			alert("不正な文字が使用されています。");
			//ロックされていない場合のみセットフォーカス
			csFocus($Obj);
			return false;
		}
	}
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

//機能概要 半角のチェック
function cfValidateIsHankaku_ById(xId) {
	return cfValidateIsHankaku_jQueryObj($("#"+xId))
}
function cfValidateIsHankaku(xObj) {
	return cfValidateIsHankaku_jQueryObj($(xObj))
}
function cfValidateIsHankaku_jQueryObj($Obj) {
	var xValue = $Obj.val();
	var i;
	for(i=0; i<xValue.length; i++) {
		if (cfGetCharactorLength(xValue.charAt(i)) > 1) {
			// alert("半角で入力してください。");
			alert("半角で入力してください\n※全角英数字、全角スペースとなっていないかご確認ください。");
			csFocus($Obj);
			return false;
		}
	}
	return true;
}

//機能概要 全角文字から半角文字へ変換
function cfConvertToHankaku_ById(xId) {
	return cfConvertToHankaku_jQueryObj($("#"+xId))
}
function cfConvertToHankaku(xObj) {
	return cfConvertToHankaku_jQueryObj($(xObj))
}
function cfConvertToHankaku_jQueryObj($Obj) {
	var xValue = $Obj.val();
	var ZenByte = "あ".length;
	var zenkaku = "０１２３４５６７８９．－：";
	var hankaku = "0123456789.-:";
	
	for(cnt=0;cnt<=hankaku.length-1;cnt++){
	  chktarget = zenkaku.substring(cnt*ZenByte,cnt*ZenByte+ZenByte);
	  while(xValue.indexOf(chktarget) >= 0){
	    xValue = xValue.substring(0,xValue.indexOf(chktarget))
	             + hankaku.charAt(cnt)
	             + xValue.substring(xValue.indexOf(chktarget)
	             + ZenByte,xValue.length);
	  }
	}
	$Obj.val(xValue);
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
		csFocus($Obj);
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
		csFocus($Obj);
		return false;
	}
	return true;
}

//機能概要 数値チェック
function cfValidateIsNumeric_ById(xId) {
	return cfValidateIsNumeric_jQueryObj($("#"+xId))
}
function cfValidateIsNumeric(xObj) {
	return cfValidateIsNumeric_jQueryObj($(xObj))
}
function cfValidateIsNumeric_jQueryObj($Obj) {
	var xValue=$Obj.val();
	var xFugou="";
	var xDotChk=0;
	
	while(xValue.search("[ 　]")!=-1){
		xValue=xValue.replace(" ", "").replace("　", "");
	}
	if (xValue.charAt(0)=="+"||xValue.charAt(0)=="-"){
		xFugou = xValue.charAt(0);
		xValue = xValue.slice(1,99);
	}
	i=0;
	while (xValue.charAt(i)=="0"){
		xValue = xValue.slice(1,99)
	}
	if (xValue=="" && $Obj.val()!=""){
		xValue = "0";
	}
	if (xValue.charAt(0)=="."){
		xValue = "0" + xValue;
	}
	if (xValue.charAt(xValue.length - 1)=="."){
		xValue = xValue.slice(0,eval(xValue.length) - 1);
	}
	
	for (i=0; i<xValue.length; i++){
		if ("0123456789.".indexOf(xValue.charAt(i),0) < 0){
			alert("正しい数値を入力してください。");
			csFocus($Obj);
			return false;
		}
		if (xValue.charAt(i)=="."){
			xDotChk = xDotChk + 1;
		}
		if (xDotChk==2){
			alert("正しい数値を入力してください。");
			csFocus($Obj);
			return false;
		}
	}
	if (xFugou=="-"){
		$Obj.val(xFugou + xValue);
	}else{
		$Obj.val(xValue);
	}
	return true;
}

//機能概要 整数桁指定,小数桁指定を含んだ数値チェック(xNumSeisu:整数部桁数,xNumShosu:小数部桁数)
function cfValidateIsNumeric2_ById(xId,xNumSeisu,xNumShosu) {
	return cfValidateIsNumeric2_jQueryObj($("#"+xId),xNumSeisu,xNumShosu)
}
function cfValidateIsNumeric2(xObj,xNumSeisu,xNumShosu) {
	return cfValidateIsNumeric2_jQueryObj($(xObj),xNumSeisu,xNumShosu)
}
function cfValidateIsNumeric2_jQueryObj($Obj,xNumSeisu,xNumShosu) {
	var xValue=$Obj.val();
	var xFugou="";
	var xDotChk=0;
	var xSeisu=0;
	var xSyosu=0;
	while(xValue.search("[ 　]")!=-1){
		xValue=xValue.replace(" ", "").replace("　", "");
	}
	if (xValue.charAt(0)=="+"||xValue.charAt(0)=="-"){
		xFugou = xValue.charAt(0);
		xValue = xValue.slice(1,99);
	}
	i=0;
	while (xValue.charAt(i)=="0"){
		xValue = xValue.slice(1,99)
	}
	if (xValue=="" && $Obj.val()!=""){
		xValue = "0";
	}
	if (xValue.charAt(0)=="."){
		xValue = "0" + xValue;
	}
	if (xValue.charAt(xValue.length)=="."){
		xValue = xValue.slice(1,eval(xValue.length) - 1);
	}
	
	for (i=0; i<xValue.length; i++){
		if ("0123456789.".indexOf(xValue.charAt(i),0) < 0){
			alert("正しい数値を入力してください。");
			csFocus($Obj);
			return false;
		}
		if (xValue.charAt(i)=="."){
			xDotChk = xDotChk + 1;
		}
		if (xDotChk==2){
			alert("正しい数値を入力してください。");
			csFocus($Obj);
			return false;
		}
	}
	if (xFugou=="-"){
		$Obj.val(xFugou + xValue);
	}else{
		$Obj.val(xValue);
	}
	
	xSeisu = Math.floor(xValue)
	if (("" + xSeisu).length>xNumSeisu){
		alert("規定以上の数値を入力しています。");
		csFocus($Obj);
		return false;
	}
	xSyosu = eval(xValue.length) - eval(("" + xSeisu).length) - 1
	if (xSyosu>xNumShosu){
		if (xNumShosu==0){
			alert("小数は入力できません。");
		}else{
			alert("小数部分は" + xNumShosu + "桁以内です。");
		}
		csFocus($Obj);
		return false;
	}
	return true;
}

//機能概要 マイナスチェック
function cfValidateMinus_ById(xId) {
	return cfValidateMinus_jQueryObj($("#"+xId))
}
function cfValidateMinus(xObj) {
	return cfValidateMinus_jQueryObj($(xObj))
}
function cfValidateMinus_jQueryObj($Obj) {
	if ($Obj.val().charAt(0)=="-") {
		alert("正数を入力してください。");
		csFocus($Obj);
		return false;
	}
	return true;
}

//機能概要 数値大小比較チェック
function cfValidateNumCompare_ById(xId1,xId2) {
	return cfValidateNumCompare_jQueryObj($("#"+xId1), $("#"+xId2))
}
function cfValidateNumCompare(xObj1,xObj2) {
	return cfValidateNumCompare_jQueryObj($(xObj1), $(xObj2))
}
function cfValidateNumCompare_jQueryObj($Obj1, $Obj2) {

	var xValue1=$Obj1.val();
	var xValue2=$Obj2.val();
	if (xValue1!="" && xValue2!=""){
		if (parseInt(xValue1) > parseInt(xValue2)){
			alert("範囲指定に誤りがあります。");
			csFocus($Obj1);
			return false;
		}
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
		csFocus($ObjYear);
		return false;
	}
	chkMonth = xDate.getMonth();
	if (xMonth - 1 != chkMonth){
		alert("日付の設定に誤りがあります。");
		csFocus($ObjYear);
		return false;
	}
	if (!cfValidateYearRange_jQueryObj($ObjYear)) {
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
		csFocus($ObjFromYear);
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

//機能概要 未来日チェック(システム日付までOK)
function cfValidateNotFutureDate_ById(xIdYear,xIdMonth,xIdDay) {
	return cfValidateNotFutureDate_jQueryObj($("#"+xIdYear), $("#"+xIdMonth), $("#"+xIdDay));
}
function cfValidateNotFutureDate(xObjYear,xObjMonth,xObjDay) {
	return cfValidateNotFutureDate_jQueryObj($(xObjYear), $(xObjMonth), $(xObjDay));
}
function cfValidateNotFutureDate_jQueryObj($ObjYear,$ObjMonth,$ObjDay) {
	if (!cfValidateNotFutureDate_ByVal($ObjYear.val(),$ObjMonth.val(),$ObjDay.val())) {
		alert("未来日は入力できません。");
		csFocus($ObjYear);
		return false;
	}
	return true;
}
function cfValidateNotFutureDate_ByVal(xYear,xMonth,xDay) {
	var now = new Date();
	var yy;
	if (now.getFullYear) {
		yy = now.getFullYear();
	} else {
		yy = now.getYear();
		if (yy < 1900) yy += 1900;
		if (yy < 1950) yy += 100;
	}
	var mm = now.getMonth() + 1;
	if (mm < 10) {
		mm = "0" + mm;
	}
	var dd = now.getDate();
	if (dd < 10) {
		dd = "0" + dd;
	}
	return cfValidateDateCompare_ByVal(xYear, xMonth, xDay, yy, mm, dd)
}


//機能概要 曜日名設定(xIdTarget:曜日を設定するタグのID)
function cfSetWeekdayName_ById(xIdYear,xIdMonth,xIdDay,xIdTarget) {
	return cfSetWeekdayName_jQueryObj($("#"+xIdYear),$("#"+xIdMonth),$("#"+xIdDay),$("#"+xIdTarget));
}
function cfSetWeekdayName(xObjYear,xObjMonth,xObjDay,xObjTarget) {
	return cfSetWeekdayName_jQueryObj($(xObjYear),$(xObjMonth),$(xObjDay),$(xObjTarget));
}
function cfSetWeekdayName_jQueryObj($ObjYear,$ObjMonth,$ObjDay,$ObjTarget) {
	xYear =$ObjYear.val();
	xMonth=$ObjMonth.val();
	xDay  =$ObjDay.val();
	
	if(xYear=='' || xYear=='0' || xYear=='9999'){$ObjTarget.text("　　");return false;}
	if(xMonth=='' || xMonth=='0' || xMonth=='99'){$ObjTarget.text("　　");return false;}
	if(xDay=='' || xDay=='0' || xDay=='99'){$ObjTarget.text("　　");return false;}
	
	var chkDate = new Date(xYear,xMonth - 1,xDay);
	var chkMonth
	var daynum
	
	chkMonth = chkDate.getMonth();
	if (xMonth - 1 != chkMonth){
		$ObjTarget.text("　　");
		return false;
	}
	daynum = chkDate.getDay();
	if (daynum == 0){
		$ObjTarget.text("(日)");
		return true;
	}
	if (daynum == 1){
		$ObjTarget.text("(月)");
		return true;
	}
	if (daynum == 2){
		$ObjTarget.text("(火)");
		return true;
	}
	if (daynum == 3){
		$ObjTarget.text("(水)");
		return true;
	}
	if (daynum == 4){
		$ObjTarget.text("(木)");
		return true;
	}
	if (daynum == 5){
		$ObjTarget.text("(金)");
		return true;
	}
	if (daynum == 6){
		$ObjTarget.text("(土)");
		return true;
	}
}

//機能概要 最小年・最大年のチェック
function cfValidateYearRange_ById(xId) {
	return cfValidateYearRange_jQueryObj($("#"+xId));
}
function cfValidateYearRange(xObj) {
	return cfValidateYearRange_jQueryObj($(xObj));
}
function cfValidateYearRange_jQueryObj($Obj) {
	var J_MIN_YEAR = 1900;
	var J_MAX_YEAR = 2999;
	var xValue = $Obj.val();
	if (xValue < J_MIN_YEAR || J_MAX_YEAR < xValue) {
		alert(MSG_ERR012);
		csFocus($Obj);
		return false;
	}
	return true;
}

//機能概要 時刻妥当性チェック(HH:MM)
function cfValidateIsTime_ById(xId) {
	return cfValidateIsTime_jQueryObj($("#"+xId))
}
function cfValidateIsTime(xObj) {
	return cfValidateIsTime_jQueryObj($(xObj))
}
function cfValidateIsTime_jQueryObj($Obj) {
	if (!cfValidateIsTime_ByVal($Obj.val())) {
		alert("正しい時間を入力してください。");
		csFocus($Obj);
		return false;
	}
	return true;
}
function cfValidateIsTime_ByVal(xTime) {
var xTmpTimeArr;
	if (xTime==""){
		return true
	}
	xTmpTimeArr = cfSplitTime(xTime);
	if (xTmpTimeArr[0] > 23){
		return false;
	}
	return true;
}
function cfSplitTime(xTime) {
var xTmpH;
var xTmpM;
var xTmpTimeArr = new Array(2);
	xTmpTimeArr[0] = 99;
	xTmpTimeArr[1] = 99;
	if (xTime.search(":")!=-1){
		var tmpTime = xTime.split(":");
		xTmpH=tmpTime[0];
		xTmpM=tmpTime[1];}
	else{
		switch (xTime.length){
		case 1:
			xTmpH=xTime;
			xTmpM=0;
			break;
		case 2:
			xTmpH=xTime;
			xTmpM=0;
			break;
		case 3:
			xTmpH=xTime.substr(0,1);
			xTmpM=xTime.substr(1,2);
			break;
		case 4:
			xTmpH=xTime.substr(0,2);
			xTmpM=xTime.substr(2,2);
			break;
		default :
			return xTmpTimeArr;
		}
	}
	if (isNaN(xTmpH) || isNaN(xTmpM)){
		return xTmpTimeArr;
	}
	if (Number(xTmpH)<0 || Number(xTmpH)>23){
		return xTmpTimeArr;
	}
	if (Number(xTmpM)<0 || Number(xTmpM)>59){
		return xTmpTimeArr;
	}
	xTmpTimeArr[0] = xTmpH - 0;
	xTmpTimeArr[1] = xTmpM - 0;
	return xTmpTimeArr;
}

//機能概要 時刻妥当性チェック丸め処理あり(xRoundTime:丸め単位,xRoundFlg:0:切り上げ,1:切り捨て)
function cfValidateIsTime2_ById(xId, xRoundTime, xRoundFlg) {
	return cfValidateIsTime2_jQueryObj($("#"+xId), xRoundTime, xRoundFlg)
}
function cfValidateIsTime2(xObj, xRoundTime, xRoundFlg) {
	return cfValidateIsTime2_jQueryObj($(xObj), xRoundTime, xRoundFlg)
}
function cfValidateIsTime2_jQueryObj($Obj, xRoundTime, xRoundFlg) {
	if (!cfValidateIsTime_jQueryObj($Obj)) {
		$Obj.val("");
		return false;
	}
	$Obj.val(cfRoundTime($Obj.val(), xRoundTime, xRoundFlg));
	return true;
}

//機能概要 時刻丸め処理(xTime:時刻文字列,xRoundTime:丸め単位,xRoundFlg:0:切り上げ,1:切り捨て)
function cfRoundTime(xTime, xRoundTime, xRoundFlg) {
var xTmpTimeArr;
	if (xTime==""){
		return "";
	}
	if (!cfValidateIsTime_ByVal(xTime)) {
		return "";
	}
	xTmpTimeArr = cfSplitTime(xTime);
	if (xRoundFlg == 1) {
		xTmpTimeArr[1] = xRoundTime * Math.floor(xTmpTimeArr[1] / xRoundTime);
	} else {
		xTmpTimeArr[1] = xRoundTime * Math.ceil(xTmpTimeArr[1] / xRoundTime);
		if (xTmpTimeArr[1] == 60) {
			xTmpTimeArr[0] += 1;
			xTmpTimeArr[1] = 0;
			if (xTmpTimeArr[0] == 24) {
				xTmpTimeArr[0] = 0;
			}
		}
	}
	xTmpTimeArr[0] = "0" + String(xTmpTimeArr[0])
	xTmpTimeArr[1] = "0" + String(xTmpTimeArr[1]);
	return xTmpTimeArr[0].substr(xTmpTimeArr[0].length-2,2) + ":" + xTmpTimeArr[1].substr(xTmpTimeArr[1].length-2,2);
}

// 文字の長さを返却する(2文字以上を引数に渡さないこと)
function cfGetCharactorLength(xChar) {
	if (escape(xChar).length >= 4) {
		return ("ｱｲｳｴｵｶｷｸｹｺｻｼｽｾｿﾀﾁﾂﾃﾄﾅﾆﾇﾈﾉﾊﾋﾌﾍﾎﾏﾐﾑﾒﾓﾔﾕﾖﾗﾘﾙﾚﾛﾜｦﾝｧｨｩｪｫｯｬｭｮｰ､｡｢｣ﾞﾟ･".indexOf(xChar) == -1) ? 2 : 1;
	} else {
		return ("´¨±×÷°§¶".indexOf(xChar) == -1) ? 1 : 2;
	}
}
// フォーカス設定
function csFocus($Obj) {
	if(!$Obj.prop("disabled")){
		if (cfEqDeviceType(G_CON_DEVICE_ANDROID)){
			//Android無限ループ対応
			setTimeout(function(){$Obj.focus();}, 600);
		}else{
			$Obj.focus();
		}
	}
}

//↓旧型

//旧型につき、今後は使用しないこと。
function cfValidateLength_ById(xId,maxLength) {
	return cfValidateLength($("#"+xId).get()[0],maxLength)
}
function cfValidateLength(xObj,maxLength) {
	var xValue=xObj.value;
	var cnt = 0;
	for(var i=0; i<xValue.length; i++){ 
		cnt += cfGetCharactorLength(xValue.charAt(i));
	}
	if (cnt > maxLength){
		alert(maxLength + "字数以内で入力してください(全角文字の文字数は２で数える)");
		if(xObj.disabled == false){
			if (cfEqDeviceType(G_CON_DEVICE_ANDROID)){
				//Android無限ループ対応
				setTimeout(function(){$(xObj).focus();}, 600);
			}else{
				$(xObj).focus();
			}
		}
		return false;
	}
	return true;
}
