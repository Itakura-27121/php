/* Rev 11.6.12 */

/******cssの読込*********************************************/
var cs = document.createElement("link");
cs.rel="stylesheet";
cs.href="../../common/calender.css";
cs.type="text/css";
document.getElementsByTagName('head')[0].appendChild(cs);
/************************************************************/


/******カレンダー関数 PC版****************************************************

【使用方法】
  各aspにて
  ①<head>～</head>内に
    <script src="../../common/javascript/jquery.js"></script>
    <script src="../../common/javascript/calender.js"></script>
    を記述し、
    food/common/javascript/jquery.js , food/common/javascript/calender.js を読み込む
    
  ②カレンダー背景を表示する<div id='divCalenderBack' ・・></div>と
    カレンダーを表示する<div id='divCalender' ・・></div>を追加する【参考ページ:food/gh/ghf010/meisai.asp】

  ③カレンダー画像onclick時イベントで
    csSetCalender(vSelYear,vSelMonth,vSelDate,vTitle,vDefaultDate,vCallBackFnc,vStartDate,vEndDate,vTop,vLeft)を呼び出す

  ※オプション
  ≪カレンダー閉じた後に関数を処理させたい場合≫
    ・カレンダー画像onclick時イベントで
      csSetCloseCalender(vCallBackFnc)を呼び出す
      ただし、csSetCalenderの後に呼び出すこと(csSetCalenderにて値の初期化を行っているため)

【説明】
  'vSelYear','vSelMonth','vSelDate'は入力必須
  'vSelYear','vSelMonth','vSelDate'は出力するセレクトボックスID名
  'vSelYear','vSelMonth','vSelDate'に入力値があれば、その値がカレンダー初期値
  'vSelYear','vSelMonth','vSelDate'入力値の日付が妥当でない場合、システム日付が初期値
  'vSelYear','vSelMonth','vSelDate'が入力されていない場合、'vDefaultDate'が初期値
  'vSelYear','vSelMonth','vSelDate'のvalue値、'vDefaultDate'ともに入力されて無い場合、システム日付が初期値
  
  'vTitle'は入力する項目名
  
  'vCallBackFnc'は、日付選択後に処理させたい関数
  
  'vStartDate','vEndDate'は「年」を入力
  'vStartDate'が入力されている場合、'vStartDate'より過去の日付は非表示
  'vEndDate'が入力されている場合、'vEndDate'より未来の日付は非表示

  'vTop','vLeft'はカレンダーを表示する位置
  'vTop','vLeft'それぞれ入力されていない場合は、top:0px; left:0px; で表示される
  
【注意点】
  ※起動元のセレクトボックスのvalue値は、数値型でなくテキスト型でセットするように。
      1→'01'で作成するようにして下さい。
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
var agIdSelYear
var agIdSelMonth
var agIdSelDate
var agTitle
var agCallBackFunc = null;
var agStartFullDate = null;
var agStartYear = null;
var agStartMonth= null;
var agStartDate = null;
var agEndFullDate = null;
var agEndYear   = null;
var agEndMonth  = null;
var agEndDate   = null;
var agSpanErrFlg= true;
var agNullErrFlg= true;
var agTopPosition  = 0;
var agLeftPosition = 0;
var agCloseCallBackFnc = null;

function csSetCalender(vSelYear,vSelMonth,vSelDate,vTitle,vDefaultDate,vCallBackFnc,vStartDate,vEndDate,vTop,vLeft)
/************************************************************************
  関数名    : function csSetCalender()
  版数      : 001
  機能概要  : カレンダーの初期値を設定
  引数      : vSelYear     : 出力するセレクトボックスID名(年)
            : vSelMonth    : 出力するセレクトボックスID名(月)
            : vSelDate     : 出力するセレクトボックスID名(日)
            : vTitle       : タイトル名(項目名)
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

	//出力セレクトボックス設定
	agIdSelYear  = vSelYear
	agIdSelMonth = vSelMonth
	agIdSelDate  = vSelDate
	
	//ポジションセット
	agTopPosition  = 0;
	agLeftPosition = 0;
	if (vTop){
		agTopPosition = vTop
	}
	if (vLeft){
		agLeftPosition = vLeft
	}

	//値の初期化
	agCloseCallBackFnc = null;
	agStartFullDate = null;
	agStartYear = null;
	agStartMonth= null;
	agStartDate = null;
	agEndFullDate = null;
	agEndYear   = null;
	agEndMonth  = null;
	agEndDate   = null;

	//指定範囲日付のセット
	if (vStartDate){
		agStartFullDate = new Date(vStartDate,0,1)
		agStartDate  = agStartFullDate.getDate()
		agStartMonth = agStartFullDate.getMonth() + 1
		agStartYear  = agStartFullDate.getFullYear()
	}
	if (vEndDate){
		var jNextYear  = parseInt(vEndDate,10) + 1
		agEndFullDate = new Date(jNextYear,0,0)
		agEndDate  = agEndFullDate.getDate()
		agEndMonth = agEndFullDate.getMonth() + 1
		agEndYear  = agEndFullDate.getFullYear()
	}

	//初期日付の設定
	agnowyear  = $("#" + agIdSelYear).val()
	agnowmonth = $("#" + agIdSelMonth).val()
	agnowdate  = $("#" + agIdSelDate).val()

	agNullErrFlg = true;
	if (parseInt(agnowyear,10) != 0 && parseInt(agnowmonth,10) != 0 && parseInt(agnowdate,10) != 0){
		agnow = new Date(agnowyear,agnowmonth-1,agnowdate)
		//日付妥当性ﾁｪｯｸ
		agSpanErrFlg = true;
		var jChkFlg = true
		if (agnowmonth-1 != agnow.getMonth()){jChkFlg = false}
		if (jChkFlg == true){
			//selectbox入力値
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
			agNullErrFlg = false;
			agnow    = new Date()
			agnowdate  = agnow.getDate()
			agnowmonth = agnow.getMonth() + 1
			agnowyear  = agnow.getFullYear()
		}
	}else{
	agNullErrFlg = false;
		if (vDefaultDate){
			var array = vDefaultDate.split('/')
			agnowyear  = array[0]
			agnowmonth = array[1]
			agnowdate  = array[2]
			agnow    = new Date(agnowyear,agnowmonth-1,agnowdate)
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

	//Title名の設定
	agTitle = vTitle

	//CalenderHtmlの作成
	csCalender();

}

function csSetCloseCalender(vCallBackFnc)
/************************************************************************
  関数名    : function csSetCalender()
  版数      : 001
  機能概要  : カレンダーClose後の関数を設定
  引数      : vCallBackFnc : カレンダーClose後に実行する関数
  戻り値    : 無し
  備考      :
  更新履歴  : 2011/03/26 Ver001 新規作成 by 神田
'************************************************************************/
{
	agCloseCallBackFnc = vCallBackFnc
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
	html += '<center>'
	html += '<table width="95%" height="100%" border="0" align="center" cellpadding="0" cellspacint="0">'

	//** CloseButton ***
	html += '<tr>'
	html += '<td align="center">'
	html += '  <table width="100%">'
	html += '  <tr>'
	html += '  <td nowrap align="left">'
	html += '    <table height="100%"><tr><td class="titleBgColor">'
	html += '    &nbsp;&nbsp;' + agTitle + '&nbsp;&nbsp;'
	html += '    </td></tr></table>'
	html += '  </td>'
	html += '  <td align="right" width="*">'
	html += '    <img src="../images/tablet/calender/mark_close.gif" class="CalenderClose point" onclick="csCloseCalender();">'
	html += '  </td>'
	html += '  </tr>'
	html += '  </table>'
	html += '</td>'
	html += '</tr>'

	//** Calender ***
	html += '<tr><td align="center">'
	html += '<table width="100%" class="TblCalender">';

	//Year & Month & ResetButton
	html += '  <tr style="font-size:9pt;">';
	html += '    <td nowrap colspan=7 align="center" class="TrBody">';
	html += '    <table width="90%" align="center">'
	html += '    <tr>'
	//Year
	html += '      <td align="center">'
	html += '      <table>'
	html += '        <tr>'
	if (agnowyear == agStartYear || (agnowyear == agStartYear+1 && agnowmonth < agStartMonth)){
		//前へボタン押下不可
		html += '        <td align="left">'
		html += '          <img src="../images/tablet/calender/mark_dblback.gif" style="visibility: hidden;" class="CalenderNext">'
		html += '        </td>'
	}else{
		html += '        <td align="left" class="btnColor point" onclick="csYearSet(0);">'
		html += '          <img src="../images/tablet/calender/mark_dblback.gif" class="CalenderNext">'
		html += '        </td>'
	}
	html += '        <td align="center" style="font-weight:bold;">&nbsp;'
	html +=            agnowyear + '年&nbsp;';
	html += '        </td>'
	if (agnowyear == agEndYear || (agnowyear == agEndYear-1 && agEndMonth < agnowmonth)){
		//次へボタン押下不可
		html += '        <td align="right">'
		html += '          <img src="../images/tablet/calender/mark_dblnext.gif" style="visibility: hidden;" class="CalenderNext">'
		html += '        </td>'
	}else{
		html += '        <td align="right" class="btnColor point" onclick="csYearSet(1);">'
		html += '          <img src="../images/tablet/calender/mark_dblnext.gif" class="CalenderNext">'
		html += '        </td>'
	}
	html += '        </tr>'
	html += '      </table>'
	html += '      </td>'
	//Month
	html += '      <td align="center">'
	html += '      <table>'
	html += '        <tr>'
	if (agnowyear == agStartYear && agnowmonth == agStartMonth){
		//前へボタン押下不可
		html += '        <td align="left">'
		html += '          <img src="../images/tablet/calender/mark_back.gif" style="visibility: hidden;" class="CalenderNext">'
		html += '        </td>'
	}else{
		html += '        <td align="left" class="btnColor point" onclick="csMonthSet(0);">'
		html += '          <img src="../images/tablet/calender/mark_back.gif" class="CalenderNext">'
		html += '        </td>'
	}
	html += '        <td align="center" style="font-weight:bold;">&nbsp;'
	html +=            agnowmonth + '月&nbsp;';
	html += '        </td>'
	if (agnowyear == agEndYear && agnowmonth == agEndMonth){
		//次へボタン押下不可
		html += '        <td align="right">'
		html += '          <img src="../images/tablet/calender/mark_next.gif" style="visibility: hidden;" class="CalenderNext">'
		html += '        </td>'
	}else{
		html += '        <td align="right" class="btnColor point" onclick="csMonthSet(1);">'
		html += '          <img src="../images/tablet/calender/mark_next.gif" class="CalenderNext">'
		html += '        </td>'
	}
	html += '        </tr>'
	html += '      </table>'
	html += '      </td>'
	//ResetButton
	html += '      <td nowrap align="center" class="btnColor point">';
	html += '        <font color="white" onclick="csDefaultDay();">';
	html +=            'リセット';
	html += '        </font>';
	html += '      </td>';
	html += '    </tr>'
	html += '    </table>'
	html += '    </td>';
	html += '  </tr>';

	// Week
	html += '  <tr style="font-size:9pt;">';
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
		html += '      <font style="font-size:8pt;">';
		html +=          agweek[jIdx];
		html += '      </font>';
		html += '    </td>';
	}
	html += '  </tr>';

	// Date
	html += '  <tr>';
	jDateIdx = 1;
	jEndFlg = 0;
	for (jIdx=1; jIdx<43; jIdx++){
		if (jEndFlg == 0){
			if (jIdx < firstday+1 || jDateIdx >  lastdate){
				//空白列の作成
				html += '<td class="noneday">&nbsp;</td>';
			}else{
				if (agnowyear == agnow.getFullYear() && agnowmonth == agnow.getMonth() + 1 && jDateIdx == agnow.getDate() && agNullErrFlg == true && agSpanErrFlg == true){
					//今日(選択日)
					html += '<td align="center" class="today point" onclick="csSetDateToDocument(' + jDateIdx + ')">';
					html += '<font style="font-size:9pt;">' + jDateIdx + '</font></td>';
				}else{
					//祝日判定
//					if (agholiday.indexOf(jDateIdx) != -1){
					if (csIndexOf(agholiday,jDateIdx) == true){
						html += '<td align="center" class="holiday point" onclick="csSetDateToDocument(' + jDateIdx + ')">';
						html += '<font style="font-size:9pt;">' + jDateIdx + '</font></td>';
					}else{
						switch (jIdx % 7){
							case 0:
								//土曜
								html += '<td align="center" class="saturday point" onclick="csSetDateToDocument(' + jDateIdx + ')">';
								html += '<font style="font-size:9pt;">' + jDateIdx + '</font></td>';
								break;
							case 1:
								//日曜
								html += '<td align="center" class="sunday point" onclick="csSetDateToDocument(' + jDateIdx + ')">';
								html += '<font style="font-size:9pt;">' + jDateIdx + '</font></td>';
								break;
							default:
								//平日
								html += '<td align="center" class="weekday point" onclick="csSetDateToDocument(' + jDateIdx + ')" style="font-size:9pt;">';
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
	html += '</center>'

	document.getElementById('divCalender').innerHTML = html;
	
	csSetPosition();

}

function csIndexOf(vArray,vText)
/************************************************************************
  関数名    : function csIndexOf()
  版数      : 001
  機能概要  : 配列の中から、指定文字を検索
  引数      : vArray:配列; vText:検索する文字;
  戻り値    : True:存在する; False:存在しない;
  備考      : IEのみ使用(indexOfが使えないため)
  更新履歴  : 2011/03/29 Ver001 新規作成 by 神田
'************************************************************************/
{
var jIdx

	for (jIdx=0; jIdx<vArray.length; jIdx++){
		if (vArray[jIdx] == vText){
			return true;
		}
	}
	return false;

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
  機能概要  : 選択した日付をセレクトボックスに入力
  引数      : vDate : 選択した日付
  戻り値    : 無し
  備考      :
  更新履歴  : 2011/03/14 Ver001 新規作成 by 神田
'************************************************************************/
{
	document.getElementById(agIdSelYear).value  = cfRight("000" + agnowyear,4);
	document.getElementById(agIdSelMonth).value = cfRight("0" + agnowmonth,2);
	document.getElementById(agIdSelDate).value  = cfRight("0" + vDate,2);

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
	$("#divCalender").css("display","none");
	$("#divCalenderBack").css("display","none");

	//SelectBoxを可視に
	$("select").css("display","inline");

	//クローズ後呼び出し関数
	if (agCloseCallBackFnc != null){
		agCloseCallBackFnc();
	}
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
var jIdx

	//SelectBoxを不可視に
	$("select").css("display","none");

	//カレンダー画面を可視に
	$("#divCalender").css("display","block");
	//カレンダーの位置を設定
	$("#divCalender").css("top",agTopPosition)
    $("#divCalender").css("left",agLeftPosition);

	//背景ｾｯﾄ
	$("#divCalenderBack").css("height", $("body").attr('scrollHeight'));
	$("#divCalenderBack").css("width", $("body").attr('scrollWidth'));
	$("#divCalenderBack").css("display","block");
	csCalenderBackReSize();
}
function csCalenderBackReSize() {
	var width  = $(document).width();
	var height = $(document).height();
	if ($("body").attr('clientHeight') < $("body").attr('scrollHeight')) {
		$("#divCalenderBack").css("height", height);
	} else {
		if ($("body").attr('clientWidth') < $("body").attr('scrollWidth')) {
			$("#divCalenderBack").css("height", $("body").attr('clientHeight'));
		} else {
			$("#divCalenderBack").css("height","100%");
		}
	}
	if ($("body").attr('clientWidth') < $("body").attr('scrollWidth')) {
		$("#divCalenderBack").css("width", width);
	} else {
		if ($("body").attr('clientHeight') < $("body").attr('scrollHeight')) {
			$("#divCalenderBack").css("width", $("body").attr('clientWidth'));
		} else {
			$("#divCalenderBack").css("width","100%");
		}
	}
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
  関数名    : function cfRight()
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

