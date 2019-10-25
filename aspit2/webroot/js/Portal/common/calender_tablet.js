/* Rev 11.6.12 */

/******cssの読込*********************************************/
var cs = document.createElement("link");
cs.rel="stylesheet";
cs.href="../../common/calender_tablet.css";
cs.type="text/css";
document.getElementsByTagName('head')[0].appendChild(cs);
/************************************************************/


/******カレンダー関数****************************************************

【使用方法】
  各aspにて
  ①<head>～</head>内に
    <script src="../../common/javascript/jquery.js"></script>
    <script src="../../common/javascript/calender.js"></script>
    を記述し、
    food/common/javascript/jquery.js , food/common/javascript/calender.js を読み込む
    
  ②カレンダー背景を表示する<div id='divCalenderBack' ・・></div>と
    カレンダーを表示する<div id='divCalender' ・・></div>を追加する【参考ページ:food/gh/ghf010/meisai_ipad.asp】

  ③カレンダー画像onclick時イベントで
    csSetCalender(vTxtId,vDefaultDate,vCallBackFnc,vStartDate,vEndDate)を呼び出す

【説明】
  'vTxtId'は入力必須
  'vTxtId'は出力するテキストボックスID名
  'vTxtId'に入力値があれば、その値がカレンダー初期値
  'vTxtId'入力値の日付が妥当でない場合、システム日付が初期値
  'vTxtId'が入力されていない場合、'vDefaultDate'が初期値
  'vTxtId'、'vDefaultDate'ともに入力されて無い場合、システム日付が初期値

  'vCallBackFnc'は、日付選択後に処理させたい関数
  
  'vStartDate','vEndDate'は「年」を入力
  'vStartDate'が入力されている場合、'vStartDate'より過去の日付は非表示
  'vEndDate'が入力されている場合、'vEndDate'より未来の日付は非表示

*************************************************************************/

/*固定値*/
var agweek   = new Array('日','月','火','水','木','金','土');

/*初期値　現在はとりあえずシステム日付*/
var agnow    = new Date()
/*可変値*/
var agnowdate  = agnow.getDate()
var agnowmonth = agnow.getMonth() + 1
var agnowyear  = agnow.getFullYear()
var agholiday  = new Array();
var agIdTxt
var agCallBackFunc = null;
var agStartFullDate = null;
var agStartYear = null;
var agStartMonth= null;
var agStartDate = null;
var agEndFullDate = null;
var agEndYear   = null;
var agEndMonth  = null;
var agEndDate   = null;
var agSpanErrFlg = true;

function csSetCalender(vTxtId,vDefaultDate,vCallBackFnc,vStartDate,vEndDate)
/************************************************************************
  関数名    : function csSetCalender()
  版数      : 001
  機能概要  : カレンダーの初期値を設定
  引数      : vTxtId       : 出力するテキストボックスID名
            : vDefaultDate : 初期値の日付(yyyy/mm/dd形式で表記すること)
                             入力されてない場合はシステム日付が初期値。
            : vCallBackFnc : 日付選択時に実行する関数
            : vStartDate   : 指定範囲日付(始まりの年)
            : vEndDate     : 指定範囲日付(終わりの年)
  戻り値    : 無し
  備考      :
  更新履歴  : 2011/03/14 Ver001 新規作成 by 神田
'************************************************************************/
{
	//コールバック関数セット
	agCallBackFunc = vCallBackFnc

	//指定範囲日付のセット
	if (vStartDate){
		agStartFullDate = new Date(vStartDate,0,1)
		agStartDate  = agStartFullDate.getDate()
		agStartMonth = agStartFullDate.getMonth() + 1
		agStartYear  = agStartFullDate.getFullYear()
	}
	if (vEndDate){
		var jNextYear  = parseInt(vEndDate) + 1
		agEndFullDate = new Date(jNextYear,0,0)
		agEndDate  = agEndFullDate.getDate()
		agEndMonth = agEndFullDate.getMonth() + 1
		agEndYear  = agEndFullDate.getFullYear()
	}

	//値の初期化
	agStartFullDate = null;
	agStartYear = null;
	agStartMonth= null;
	agStartDate = null;
	agEndFullDate = null;
	agEndYear   = null;
	agEndMonth  = null;
	agEndDate   = null;

	//出力するテキスト設定
	if (vTxtId != ''){
		agIdTxt = vTxtId
	}
	
	//初期日付の設定
	var txtvalue = $("#" + agIdTxt).val()
	if (txtvalue != ''){
		//txtboxの入力値が優先
		if (txtvalue.indexOf('/',0) == -1){
		/*  yyyymmdd形式 */
			agnowyear  = txtvalue.substr(0,4)
			agnowmonth = txtvalue.substr(4,2)
			agnowdate  = txtvalue.substr(6,2)
		}else{
		/*  yyyy/mm/dd形式 */
			txtvalue = txtvalue.split('/')
			agnowyear  = txtvalue[0]
			agnowmonth = txtvalue[1]
			agnowdate  = txtvalue[2]
		}
		agnow = new Date(agnowyear,agnowmonth-1,agnowdate)
		
		//日付妥当性ﾁｪｯｸ
		agSpanErrFlg = true;
		var jChkFlg = true

		if (txtvalue[0] == ''){jChkFlg = false;}
		if (agnowmonth-1 != agnow.getMonth()){jChkFlg = false}
		if (jChkFlg == true){
			//txtbox入力値
			agnowdate  = agnow.getDate()
			agnowmonth = agnow.getMonth() + 1
			agnowyear  = agnow.getFullYear()
			if (agStartFullDate){
				if (agnow < agStartFullDate){
					//指定範囲日付外の場合、システム日付
					agnow    = new Date()
					agnowdate  = agnow.getDate()
					agnowmonth = agnow.getMonth() + 1
					agnowyear  = agnow.getFullYear()
					agSpanErrFlg = false;
				}
			}
			if (agEndFullDate){
				if (agEndFullDate < agnow){
					//指定範囲日付外の場合、システム日付
					agnow    = new Date()
					agnowdate  = agnow.getDate()
					agnowmonth = agnow.getMonth() + 1
					agnowyear  = agnow.getFullYear()
					agSpanErrFlg = false;
				}
			}
		}else{
			//日付が妥当でない場合、システム日付
			agnow    = new Date()
			agnowdate  = agnow.getDate()
			agnowmonth = agnow.getMonth() + 1
			agnowyear  = agnow.getFullYear()
		}
	}else{
		if (vDefaultDate){
			var array = vDefaultDate.split('/')
			agnowyear  = array[0]
			agnowmonth = array[1]
			agnowdate  = array[2]
			agnow      = new Date(agnowyear,agnowmonth-1,agnowdate)
			agnowdate  = agnow.getDate()
			agnowmonth = agnow.getMonth() + 1
			agnowyear  = agnow.getFullYear()
		}else{
			agnow    = new Date()
			agnowdate  = agnow.getDate()
			agnowmonth = agnow.getMonth() + 1
			agnowyear  = agnow.getFullYear()
		}
	}

	csCalender();

}

function csCalender()
/************************************************************************
  関数名    : function csCalender()
  版数      : 001
  機能概要  : カレンダーを表示する
  引数      : 無し
  戻り値    : 無し
  備考      :
  更新履歴  : 2011/03/14 Ver001 新規作成 by 神田
'************************************************************************/
{
var jIdx
var jDateIdx
var jEndFlg

var html
var firstdate = new Date(agnowyear, agnowmonth-1, 1);
var firstday = firstdate.getDay();
var lastdate = new Date(agnowyear, agnowmonth, 0);
var lastdate = lastdate.getDate()

	//祝日を取得
	asjHoliday(agnowyear,agnowmonth);


// カレンダー構築用HTML
	html = '';
	html += '<table width="90%" border="0">'
	html += '<tr><td align="right">'
	html += '    <img src="../images/tablet/calender/mark_close.gif" class="CalenderClose" onclick="csCloseCalender();">'
	html += '</td></tr>'
	html += '<tr><td align="center">'
	html += '<table width="100%" class="tbl_radius tbl_shadow tbl_border TblCalender">';

	//Year
	html += '  <tr class="TrBody">';
	html += '    <td nowrap colspan=7 align="center">';
	html += '    <table width="80%" align="center">'
	html += '    <tr>'
	if (agnowyear == agStartYear || (agnowyear == agStartYear+1 && agnowmonth < agStartMonth)){
		//前へボタン押下不可
		html += '      <td align="left">'
		html += '        <img src="../images/tablet/calender/mark_dblback.gif" style="visibility: hidden;" width="20px" height="20px">'
		html += '      </td>'
	}else{
		html += '      <td align="left" onclick="csYearSet(0);">'
		html += '        <img src="../images/tablet/calender/mark_dblback.gif" width="20px" height="20px">'
		html += '      </td>'
	}
	html += '      <td align="center">'
	html +=          agnowyear + '年';
	html += '      </td>'
	if (agnowyear == agEndYear || (agnowyear == agEndYear-1 && agEndMonth < agnowmonth)){
		//次へボタン押下不可
		html += '      <td align="right">'
		html += '        <img src="../images/tablet/calender/mark_dblnext.gif" style="visibility: hidden;" width="20px" height="20px">'
		html += '      </td>'
	}else{
		html += '      <td align="right" onclick="csYearSet(1);">'
		html += '        <img src="../images/tablet/calender/mark_dblnext.gif" width="20px" height="20px">'
		html += '      </td>'
	}
	html += '    </tr>'
	html += '    </table>'
	html += '    </td>';
	html += '  </tr>';

	//Month
	html += '  <tr class="TrBody">';
	html += '    <td nowrap colspan=7 align="center">';
	html += '    <table width="80%" align="center">'
	html += '    <tr>'
	if (agnowyear == agStartYear && agnowmonth == agStartMonth){
		//前へボタン押下不可
		html += '      <td align="left">'
		html += '        <img src="../images/tablet/calender/mark_back.gif" style="visibility: hidden;" width="20px" height="20px">'
		html += '      </td>'
	}else{
		html += '      <td align="left" onclick="csMonthSet(0);">'
		html += '        <img src="../images/tablet/calender/mark_back.gif" width="20px" height="20px">'
		html += '      </td>'
	}
	html += '      <td align="center">'
	html +=          agnowmonth + '月';
	html += '      </td>'
	if (agnowyear == agEndYear && agnowmonth == agEndMonth){
		//次へボタン押下不可
		html += '      <td align="right">'
		html += '        <img src="../images/tablet/calender/mark_next.gif" style="visibility: hidden;" width="20px" height="20px">'
		html += '      </td>'
	}else{
		html += '      <td align="right" onclick="csMonthSet(1);">'
		html += '        <img src="../images/tablet/calender/mark_next.gif" width="20px" height="20px">'
		html += '      </td>'
	}
	html += '    </tr>'
	html += '    </table>'
	html += '    </td>';
	html += '  </tr>';

	// Today
	html += '  <tr class="TrBody">';
	html += '    <td nowrap colspan=7 align="center">';
	html += '      <font onclick="csDefaultDay();">';
	html +=          'リセット';
	html += '      </font>';
	html += '    </td>';
	html += '  </tr>';

	// Week
	html += '  <tr>';
	for (jIdx=0; jIdx<7; jIdx++){
		switch (jIdx){
			case 0:
				html += '    <td align="center" class="sunday">';
				break;
			case 6:
				html += '    <td align="center" class="saturday">';
				break;
			default:
				html += '    <td align="center" class="weekday">';
		}
		html += '      <font>';
		html +=          agweek[jIdx];
		html += '      </font>';
		html += '    </td>';
	}
	html += '  </tr>';

	// Date
	html += '  <tr class="TrDate">';
	jDateIdx = 1;
	jEndFlg = 0;
	for (jIdx=1; jIdx<43; jIdx++){
		if (jEndFlg == 0){
			if (jIdx < firstday+1 || jDateIdx >  lastdate){
				//空白列の作成
				html += '<td class="noneday">&nbsp;</td>';
			}else{
				if (agnowyear == agnow.getFullYear() && agnowmonth == agnow.getMonth() + 1 && jDateIdx == agnow.getDate() && $("#" + agIdTxt).val() != '' && agSpanErrFlg == true){
					//今日(選択日)
					html += '<td align="center" class="today" onclick="csSetDateToDocument(' + jDateIdx + ')">';
					html += '<font>' + jDateIdx + '</font></td>';
				}else{
					//祝日判定
					if (agholiday.indexOf(jDateIdx) != -1){
						html += '<td align="center" class="holiday" onclick="csSetDateToDocument(' + jDateIdx + ')">';
						html += '<font>' + jDateIdx + '</font></td>';
					}else{
					
						switch (jIdx % 7){
							case 0:
								//土曜
								html += '<td align="center" class="saturday" onclick="csSetDateToDocument(' + jDateIdx + ')">';
								html += '<font>' + jDateIdx + '</font></td>';
								break;
							case 1:
								//日曜
								html += '<td align="center" class="sunday" onclick="csSetDateToDocument(' + jDateIdx + ')">';
								html += '<font>' + jDateIdx + '</font></td>';
								break;
							default:
								//平日
								html += '<td align="center" class="weekday" onclick="csSetDateToDocument(' + jDateIdx + ')">';
								html += jDateIdx + '</td>';
						}
					}
				}
				//日にちｶｳﾝﾄ
				jDateIdx = jDateIdx + 1;
			}
					
			if (jIdx % 7 == 0){
				//改行
				if (jDateIdx <= lastdate){
					html += '</tr><tr align="center" class="TrDate">';
				}else{
					html += '</tr>';
					jEndFlg = 1;
				}
			}
		}
	}
	html += '</table>';
	html += '</td></tr>'
	html += '</table>'

	document.getElementById("divCalender").innerHTML = html
	
	csSetPosition();

}

//初期日付に戻る
function csDefaultDay()
/************************************************************************
  関数名    : function csDefaultDay()
  版数      : 001
  機能概要  : カレンダーを表示する
  引数      : 無し
  戻り値    : 無し
  備考      :
  更新履歴  : 2011/03/14 Ver001 新規作成 by 神田
'************************************************************************/
{
	agnowdate  = agnow.getDate();
	agnowmonth = agnow.getMonth() + 1;
	agnowyear  = agnow.getFullYear();
	//カレンダーの再読込
	csCalender();
}

function csMonthSet(vFlg)
/************************************************************************
  関数名    : function csMonthSet()
  版数      : 001
  機能概要  : 月のプラスマイナス
  引数      : vFlg : 0=マイナス; 1=プラス;
  戻り値    : 無し
  備考      :
  更新履歴  : 2011/03/14 Ver001 新規作成 by 神田
'************************************************************************/
{
	//月を設定
	if (vFlg == 0){
		if (parseInt(agnowmonth)==1){
			agnowmonth = 12;
			agnowyear = agnowyear -1;
		}else{
			agnowmonth = parseInt(agnowmonth)-1;
		}
	}else{
		if (parseInt(agnowmonth)==12){
			agnowmonth = 1;
			agnowyear = agnowyear + 1;
		}else{
			agnowmonth = parseInt(agnowmonth)+1;
		}
	}
	//カレンダーの再読込
	csCalender();
}

function csYearSet(vFlg)
/************************************************************************
  関数名    : function csYearSet()
  版数      : 001
  機能概要  : 月のプラスマイナス
  引数      : vFlg : 0=マイナス; 1=プラス;
  戻り値    : 無し
  備考      :
  更新履歴  : 2011/03/14 Ver001 新規作成 by 神田
'************************************************************************/
{
	//月を設定
	if (vFlg == 0){
		agnowyear = parseInt(agnowyear)-1;
	}else{
		agnowyear = parseInt(agnowyear)+1;
	}
	//カレンダーの再読込
	csCalender();
}

function csSetDateToDocument(vDate)
/************************************************************************
  関数名    : function csSetDateToDocument()
  版数      : 001
  機能概要  : 選択した日付をテキストボックスに入力
  引数      : vDate : 選択した日付
  戻り値    : 無し
  備考      :
  更新履歴  : 2011/03/14 Ver001 新規作成 by 神田
            : 2011/04/15 Rev11.4.15 処理順序修正 by 吉村
'************************************************************************/
{
var jInputTxt = ''

	jInputTxt  = cfRight("000" + agnowyear,4);
	jInputTxt += '/';
	jInputTxt += cfRight("0" + agnowmonth,2);
	jInputTxt += '/';
	jInputTxt += cfRight("0" + vDate,2);
	document.getElementById(agIdTxt).focus();
	document.getElementById(agIdTxt).value = jInputTxt;
	document.getElementById(agIdTxt).blur();
	
	// コールバック関数呼出
	if (agCallBackFunc != null) {
		agCallBackFunc();
	}
	
	csCloseCalender();
}

function csCloseCalender()
/************************************************************************
  関数名    : function csCloseCalender()
  版数      : 001
  機能概要  : カレンダークローズ処理
  引数      : 無し
  戻り値    : 無し
  備考      :
  更新履歴  : 2011/03/14 Ver001 新規作成 by 神田
'************************************************************************/
{
	document.getElementById("divCalender").innerHTML = "";
	$("#divCalenderBack").css("display","none");
}

function csSetPosition()
/************************************************************************
  関数名    : function csSetPosition()
  版数      : 001
  機能概要  : カレンダー背景色/位置設定
  引数      : 無し
  戻り値    : 無し
  備考      :
  更新履歴  : 2011/03/14 Ver001 新規作成 by 神田
'************************************************************************/
{
	//背景ｾｯﾄ
    var width  = $(document).width();
    var height = $(document).height();
	$("#divCalenderBack").css("height",height);
	$("#divCalenderBack").css("display","block");

	//ｽｸﾛｰﾙ処理
	height = $("#" + agIdTxt).offset().top;	
	$('html,body').animate({ scrollTop: height }, 'slow');
	$("#divCalender").css("top", height + 30);
}

function csSetWeekDayName(vTextId,vWeekId)
/************************************************************************
  関数名    : function csSetWeekDayName()
  版数      : 001
  機能概要  : カレンダー日付から曜日名を表示
  引数      : vText   : 日付のID名
            : vWeekId : 表示するID名
  戻り値    : 無し
  備考      :
  更新履歴  : 2011/04/01 Ver001 新規作成 by 神田
'************************************************************************/
{
var jYear
var jMonth
var jDate
var jArray = document.getElementById(vTextId).value

	if (jArray.indexOf('/',0) == -1){
	/*  yyyymmdd形式 */
		jYear  = jArray.substr(0,4)
		jMonth = jArray.substr(4,2)
		jDate  = jArray.substr(6,2)
	}else{
	/*  yyyy/mm/dd形式 */
		jArray = jArray.split('/')
		jYear  = jArray[0]
		jMonth = jArray[1]
		jDate  = jArray[2]
	}

	cfSetCalenderDayName(jYear,jMonth,jDate,vWeekId);
}

function cfSetCalenderDayName(vYear,vMonth,vDate,vIdName)
/************************************************************************
  関数名    : function cfSetCalenderDayName()
  版数      : 001
  機能概要  : カレンダー日付から曜日名を取得
  引数      : vYear   :取得する年
            : vMonth  :取得する月
            : vDate   :取得する日
            : vIdName :表示するID名
  戻り値    : true:日付は妥当  false:日付が妥当でない
  備考      : 引数には値そのものを入れる。objectの場合はcsGetDayname()を用いる
  更新履歴  : 2011/03/14 Ver001 新規作成 by 神田
'************************************************************************/
{
var jIdObject = document.getElementById(vIdName);
	if(vYear =='' || vYear =='0' || vYear =='9999'){jIdObject.innerText="    ";return false;}
	if(vMonth=='' || vMonth=='0' || vMonth=='99')  {jIdObject.innerText="    ";return false;}
	if(vDate =='' || vDate =='0' || vDate =='99')  {jIdObject.innerText="    ";return false;}

	var chkDate  = new Date(vYear,vMonth - 1,vDate);
	var chkMonth = chkDate.getMonth();
	var daynum   = chkDate.getDay();

	if (vMonth - 1 != chkMonth){
		jIdObject.innerText=" ";
		return false;
	}

	switch(daynum){
		case 0:
			jIdObject.innerText="(日)";
			return true;
			break;
		
		case 1:
			jIdObject.innerText="(月)";
			return true;
			break;
		
		case 2:
			jIdObject.innerText="(火)";
			return true;
			break;
		
		case 3:
			jIdObject.innerText="(水)";
			return true;
			break;
		
		case 4:
			jIdObject.innerText="(木)";
			return true;
			break;
			
		case 5:
			jIdObject.innerText="(金)";
			return true;
			break;

		case 6:
			jIdObject.innerText="(土)";
			return true;
			break;
	}
}

//Right関数
function cfRight(vObject,vLength)
/************************************************************************
  関数名    : function csSetPosition()
  版数      : 001
  機能概要  : Right関数
  引数      : vObject:オブジェクト; vLength:取得する文字数;
  戻り値    : 取得する文字列
  備考      :
  更新履歴  : 2011/03/14 Ver001 新規作成 by 神田
'************************************************************************/
{
var jLength = vObject.length;

	return ( vObject.substring(jLength-vLength,jLength) );
}


/*↓祝日取得に関する関数↓↓↓↓↓↓↓↓↓*/

function asjHoliday(vYear,vMonth)
/************************************************************************
  関数名    : function asjHoliday()
  版数      : 001
  機能概要  : 祝日を取得する
  引数      : vYear  :取得する年
            : vMonth :取得する月
  戻り値    : 無し
  備考      :
  更新履歴  : 2011/03/14 Ver001 新規作成 by 神田
'************************************************************************/
{
var jIdx = 0

	agholiday = new Array();

	switch (vMonth){
	
		case 1:
			//元日
			agholiday[jIdx] = 1;
			jIdx = jIdx + 1;
			
			if (new Date(vYear,vMonth-1,1).getDay() == 0){
				agholiday[jIdx] = 2;
				jIdx = jIdx + 1;
			}

			//成人の日
			if (vYear >= 2000){
				//第二月曜
				agholiday[jIdx] = csjWeekDay(vYear,vMonth,2,1);
				jIdx = jIdx + 1;
			}else{
				agholiday[jIdx] = 15;
				jIdx = jIdx + 1;
				if (new Date(vYear,vMonth-1,15).getDay() == 0){
					agholiday[jIdx] = 16;
					jIdx = jIdx + 1;
				}
			}
			break;

		case 2:
			//建国記念日
			agholiday[jIdx] = 11;
			jIdx = jIdx + 1;
			
			if (new Date(vYear,vMonth-1,11).getDay() == 0){
				agholiday[jIdx] = 12;
				jIdx = jIdx + 1;
			}
			break;

		case 3:
			//春分の日
			agholiday[jIdx] = csjSpringDate(vYear);
			if (new Date(vYear,vMonth-1,agholiday[jIdx]).getDay() == 0){
				agholiday[jIdx + 1] = agholiday[jIdx] + 1;
				jIdx = jIdx + 1;
			}
			break;

		case 4:
			//昭和の日
			agholiday[jIdx] = 29;
			jIdx = jIdx + 1;
			
			if (new Date(vYear,vMonth-1,29).getDay() == 0){
				agholiday[jIdx] = 30;
				jIdx = jIdx + 1;
			}
			break;

		case 5:
			//憲法記念日
			agholiday[jIdx] = 3;
			jIdx = jIdx + 1;
			
			//みどりの日
			agholiday[jIdx] = 4;
			jIdx = jIdx + 1;
			
			//こどもの日
			agholiday[jIdx] = 5;
			jIdx = jIdx + 1;
			
			if (new Date(vYear,vMonth-1,5).getDay() == 0){
				agholiday[jIdx] = 6;
				jIdx = jIdx + 1;
			}else{
				if (vYear >= 2007){
					//3日 or 4日が日曜の場合、6日も祝日
					if (new Date(vYear,vMonth-1,3).getDay() == 0 || new Date(vYear,vMonth-1,4).getDay() == 0){
						agholiday[jIdx] = 6;
						jIdx = jIdx + 1;
					}
				}
			}
			break;
		
		case 6:
			break;

		case 7:
			//うみの日
			if (vYear >= 2003){
				//第三月曜
				agholiday[jIdx] = csjWeekDay(vYear,vMonth,3,1);
				jIdx = jIdx + 1;
			}else{
				if (vYear >= 1996 && vYear <= 2002){
					agholiday[jIdx] = 20;
					jIdx = jIdx + 1;
					if (new Date(vYear,vMonth-1,20).getDay() == 0){
						agholiday[jIdx] = 21;
						jIdx = jIdx + 1;
					}
				}
			}
			break;
		
		case 8:
			break;

		case 9:
			//秋分の日
			agholiday[jIdx] = csjAutumDate(vYear);
			var jAutumDate = agholiday[jIdx]
			jIdx = jIdx + 1;
			if (new Date(vYear,vMonth-1,jAutumDate).getDay() == 0){
				agholiday[jIdx] = jAutumDate + 1;
				jIdx = jIdx + 1;
			}

			//敬老の日
			if (vYear >= 2003){
				//第三月曜
				agholiday[jIdx] = csjWeekDay(vYear,vMonth,3,1);
				var jKeirouDate = agholiday[jIdx]
				jIdx = jIdx + 1;
				//振替(国民の休日)があるかどうか
				if (jAutumDate-jKeirouDate == 2){
					agholiday[jIdx] = jKeirouDate + 1;
					jIdx = jIdx + 1;
				}
			}else{
				if (vYear >= 1966 && vYear <= 2002){
					agholiday[jIdx] = 15;
					jIdx = jIdx + 1;
					if (new Date(vYear,vMonth-1,15).getDay() == 0){
						agholiday[jIdx] = 16;
						jIdx = jIdx + 1;
					}
				}
			}
			

			
			//振替があるかﾁｪｯｸ
			
			break;

		case 10:
			//体育の日
			if (vYear >= 2000){
				//第二月曜
				agholiday[jIdx] = csjWeekDay(vYear,vMonth,2,1);
				jIdx = jIdx + 1;
			}else{
				if (vYear >= 1966 && vYear <= 1999){
					agholiday[jIdx] = 10;
					jIdx = jIdx + 1;
					if (new Date(vYear,vMonth-1,10).getDay() == 0){
						agholiday[jIdx] = 11;
						jIdx = jIdx + 1;
					}
				}
			}
			break;

		case 11:
			//文化の日
			agholiday[jIdx] = 3;
			jIdx = jIdx + 1;
			
			if (new Date(vYear,vMonth-1,3).getDay() == 0){
				agholiday[jIdx] = 4;
				jIdx = jIdx + 1;
			}

			//勤労感謝の日
			agholiday[jIdx] = 23;
			jIdx = jIdx + 1;
			
			if (new Date(vYear,vMonth-1,23).getDay() == 0){
				agholiday[jIdx] = 24;
				jIdx = jIdx + 1;
			}
			break;

		case 12:
			//天皇誕生日
			agholiday[jIdx] = 23;
			jIdx = jIdx + 1;
			
			if (new Date(vYear,vMonth-1,23).getDay() == 0){
				agholiday[jIdx] = 24;
				jIdx = jIdx + 1;
			}
			break;
	}
}


function csjWeekDay(vYear,vMonth,vWeek,vDay)
/************************************************************************
  関数名    : function asjHoliday()
  版数      : 001
  機能概要  : 第○週×曜日の日にちを取得する
  引数      : vYear  :取得する年
            : vMonth :取得する月
            : vWeek  :第○週
            : vDay   :×曜日(ただし曜日番号で入力⇒日:0～土:6)
  戻り値    : 第○週×曜日の日にち
  備考      :
  更新履歴  : 2011/03/14 Ver001 新規作成 by 神田
'************************************************************************/
{

var jdate = new Date(vYear, vMonth-1, -vDay);
var jyoubi = jdate.getDay();
var jmotomeru = new Date(vYear, vMonth-1, vWeek*7-jyoubi)
	//日にちのみを返す
	return jmotomeru.getDate();
}

function csjSpringDate(vYear)
/************************************************************************
  関数名    : function csjSpringDate()
  版数      : 001
  機能概要  : 春分の日を取得する
  引数      : vYear  :取得する年
  戻り値    : 春分の日
  備考      :
  更新履歴  : 2011/03/14 Ver001 新規作成 by 神田
'************************************************************************/
{
var jvalue = ""
	if (vYear >= 1851 && vYear <= 1899){
		jvalue = parseInt(19.8277+0.242194*(vYear-1980)-parseInt((vYear-1983)/4))
	}

	if (vYear >= 1900 && vYear <= 1979){
		jvalue = parseInt(20.8357+0.242194*(vYear-1980)-parseInt((vYear-1983)/4))
	}

	if (vYear >= 1980 && vYear <= 2099){
		jvalue = parseInt(20.8431+0.242194*(vYear-1980)-parseInt((vYear-1980)/4))
	}
	
	if (vYear >= 2100 && vYear <= 2150){
		jvalue = parseInt(21.8510+0.242194*(vYear-1980)-parseInt((vYear-1980)/4))
	}
	return jvalue
}

function csjAutumDate(vYear)
/************************************************************************
  関数名    : function csjAutumDate()
  版数      : 001
  機能概要  : 秋分の日を取得する
  引数      : vYear  :取得する年
  戻り値    : 秋分の日
  備考      :
  更新履歴  : 2011/03/14 Ver001 新規作成 by 神田
'************************************************************************/
{
var jvalue = ""
	if (vYear >= 1851 && vYear <= 1899){
		jvalue = parseInt(22.2588+0.242194*(vYear-1980)-parseInt((vYear-1983)/4))
	}

	if (vYear >= 1900 && vYear <= 1979){
		jvalue = parseInt(23.2588+0.242194*(vYear-1980)-parseInt((vYear-1983)/4))
	}

	if (vYear >= 1980 && vYear <= 2099){
		jvalue = parseInt(23.2488+0.242194*(vYear-1980)-parseInt((vYear-1980)/4))
	}
	
	if (vYear >= 2100 && vYear <= 2150){
		jvalue = parseInt(24.2488+0.242194*(vYear-1980)-parseInt((vYear-1980)/4))
	}
	return jvalue
}

/*↑祝日取得に関する関数↑↑↑↑↑↑↑↑↑*/

