
function csIsNumeric(txtBoxId)
/************************************************************************
  関数名    : Function csIsNumeric() 
  版数      : 001
  機能概要  : 数値チェック
  引数      : txtBoxId : テキストボックスのID
  戻り値    : チェックOK:True、チェックNG:False
  備考      : jqueryインクルード必須
  更新履歴  : 2011/03/29 Ver001 common/javascriptから移植 by 鈴木
'************************************************************************/
{
	var xValue = $("#" + txtBoxId).val();
	var xFugou="";
	var xDotChk=0;
	
	// 半角全角スペースを削除
	while (xValue.search("[ 　]") != -1) {
		xValue=xValue.replace(" ", "").replace("　", "");
	}
	
	// 先頭に符号があるなら一時退避させる
	if (xValue.charAt(0) == "+" || xValue.charAt(0) == "-") {
		xFugou = xValue.charAt(0);
		xValue = xValue.slice(1,99);
	}
	
	// 先頭が"0"なら取り除く
	i = 0;
	while (xValue.charAt(i) == "0") {
		xValue = xValue.slice(1,99)
	}
	if (xValue == "" && $("#" + txtBoxId).val() != "") {
		xValue = "0";
	}
	
	// 先頭が"."なら0を先頭に加える
	if (xValue.charAt(0)=="."){
		xValue = "0" + xValue;
	}
	// 最後が"."なら"."を取り除く
	if (xValue.charAt(xValue.length - 1) == ".") {
		xValue = xValue.slice(0,eval(xValue.length) - 1);
	}
	
	for (i=0; i<xValue.length; i++){
		if ("0123456789.".indexOf(xValue.charAt(i),0) < 0){
			alert("正しい数値を入力してください");
			// ロックされていない場合のみセットフォーカス
			if ($("#" + txtBoxId).attr("disabled") == false) {
				$("#" + txtBoxId).focus();
			}
			return false;
		}
		if (xValue.charAt(i) == "."){
			xDotChk = xDotChk + 1;
		}
		if (xDotChk==2){
			alert("正しい数値を入力してください");
			// ロックされていない場合のみセットフォーカス
			if ($("#" + txtBoxId).attr("disabled") == false) {
				$("#" + txtBoxId).focus();
			}
			return false;
		}
	}
	if (xFugou=="-"){
		$("#" + txtBoxId).val(xFugou + xValue);
	}else{
		$("#" + txtBoxId).val(xValue);
	}
	
	// チェックOK
	return true;
}

function csIsNumeric2(txtBoxId, xNum1, xNum2)
/************************************************************************
  関数名    : Function csIsNumeric2() 
  版数      : 001
  機能概要  : 整数桁指定,小数桁指定を含んだ数値チェック
  引数      : txtBoxId : テキストボックスのID
            : xNum1    : 正数桁数
            : xNum2    : 小数桁数
  戻り値    : チェックOK:True、チェックNG:False
  備考      : jqueryインクルード必須
  更新履歴  : 2011/03/29 Ver001 common/javascriptから移植 by 鈴木
'************************************************************************/
{
	// 数値チェック
	if (csIsNumeric(txtBoxId) == false) {
		return false;
	}
	
	var xValue    = $("#" + txtBoxId).val();
	var xNumSeisu = parseInt(xNum1);
	var xNumSyosu = parseInt(xNum2);
	var xSeisu = 0;
	var xSyosu = 0;
	xSeisu = Math.floor(xValue);
	
	if (("" + xSeisu).length> xNumSeisu){
		alert("規定以上の数値を入力しています");
		// ロックされていない場合のみセットフォーカス
		if ($("#" + txtBoxId).attr("disabled") == false) {
			$("#" + txtBoxId).focus();
		}
		return false;
	}
	
	xSyosu = eval(xValue.length) - eval(("" + xSeisu).length) - 1
	if (xSyosu > xNumSyosu) {
		if (xNumSyosu == 0) {
			alert("小数は入力できません");
		} else {
			alert("小数部分は" + xNumSyosu + "桁以内です");
		}
		// ロックされていない場合のみセットフォーカス
		if ($("#" + txtBoxId).attr("disabled") == false) {
			$("#" + txtBoxId).focus();
		}
		return false;
	}
	
	// チェックOK
	return true;
}


