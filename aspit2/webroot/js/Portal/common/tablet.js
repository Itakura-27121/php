
function cfArrowBoxFill(canvas, width, height, arrowOffset, radious, vector)
/************************************************************************
  関数名    : Function cfArrowBoxFill() 
  版数      : 001
  機能概要  : 矢印ボックスの塗りつぶし
  引数      : canvas      : 描画対象キャンバスのID名
            : width       : ボックスの横幅(px)
            : height      : ボックスの縦幅(px)
            : arrowOffset : 矢印の鋭さ(px)
            : radious     : 角丸(px)
            : vector      : 矢印の向き(top, left, bottom, right)
  戻り値    : 無し
  備考      :
  更新履歴  : 2011/03/02 Ver001 新規作成 by 鈴木
'************************************************************************/
{
    var canvas = document.getElementById(canvas);
    var context = canvas.getContext("2d");
    var gradient = context.createLinearGradient((width/2), 0, (width/2), height) ;
    gradient.addColorStop(0  , "#f5f5f5") ;
    gradient.addColorStop(0.5, "#bababa") ;
    gradient.addColorStop(0.5, "#a9a9a9") ;
    gradient.addColorStop(1  , "#696969") ;
    context.fillStyle = gradient;
    context.beginPath();
    switch (vector)
    {
        case "left":
            context.moveTo(0            , (height/2));
            context.lineTo(arrowOffset  , height);
            context.lineTo(width-radious, height);
            context.quadraticCurveTo(width, height, width, height-radious);
            context.lineTo(width        , radious);
            context.quadraticCurveTo(width, 0, width-radious, 0);
            context.lineTo(arrowOffset  , 0);
            break;
        case "top":
            context.moveTo((width/2) , 0);
            context.lineTo(width     , arrowOffset);
            context.lineTo(width     , height-radious);
            context.quadraticCurveTo(width, height, width-radious, height);
            context.lineTo(radious   , height);
            context.quadraticCurveTo(0, height, 0, height-radious);
            context.lineTo(0         , arrowOffset);
            break;
        case "bottom":
            context.moveTo(0             , radious);
            context.quadraticCurveTo(0, 0, radious, 0);
            context.lineTo(width-radious , 0);
            context.quadraticCurveTo(width, 0, width, radious);
            context.lineTo(width         , height-arrowOffset);
            context.lineTo((width/2)     , height);
            context.lineTo(0             , height-arrowOffset);
            break;
        case "right":
            context.moveTo(0                 , height-radious);
            context.quadraticCurveTo(0, height, radious, height);
            context.lineTo(width-arrowOffset , height);
            context.lineTo(width             , (height/2));
            context.lineTo(width-arrowOffset , 0);
            context.lineTo(radious           , 0);
            context.quadraticCurveTo(0, 0, 0, radious);
            break;
    }
    context.closePath();
    context.fill();
}

function cfArrowBoxStroke(canvas, width, height, arrowOffset, radious, vector, color)
/************************************************************************
  関数名    : Function cfArrowBoxFill() 
  版数      : 001
  機能概要  : 矢印ボックスの線を引く
  引数      : canvas      : 描画対象キャンバスのID名
            : width       : ボックスの横幅(px)
            : height      : ボックスの縦幅(px)
            : arrowOffset : 矢印の鋭さ(px)
            : radious     : 角丸(px)
            : vector      : 矢印の向き(top, left, bottom, right)
            ; color       : 線の色
  戻り値    : 無し
  備考      :
  更新履歴  : 2011/03/02 Ver001 新規作成 by 鈴木
'************************************************************************/
{
    var canvas = document.getElementById(canvas);
    var context = canvas.getContext("2d");
    context.strokeStyle = color;
    context.beginPath();
    switch (vector)
    {
        case "left":
            context.moveTo(0            , (height/2));
            context.lineTo(arrowOffset  , height);
            context.lineTo(width-radious, height);
            context.quadraticCurveTo(width, height, width, height-radious);
            context.lineTo(width        , radious);
            context.quadraticCurveTo(width, 0, width-radious, 0);
            context.lineTo(arrowOffset  , 0);
            break;
        case "top":
            context.moveTo((width/2) , 0);
            context.lineTo(width     , arrowOffset);
            context.lineTo(width     , height-radious);
            context.quadraticCurveTo(width, height, width-radious, height);
            context.lineTo(radious   , height);
            context.quadraticCurveTo(0, height, 0, height-radious);
            context.lineTo(0         , arrowOffset);
            break;
        case "bottom":
            context.moveTo(0             , radious);
            context.quadraticCurveTo(0, 0, radious, 0);
            context.lineTo(width-radious , 0);
            context.quadraticCurveTo(width, 0, width, radious);
            context.lineTo(width         , height-arrowOffset);
            context.lineTo((width/2)     , height);
            context.lineTo(0             , height-arrowOffset);
            break;
        case "right":
            context.moveTo(0                 , height-radious);
            context.quadraticCurveTo(0, height, radious, height);
            context.lineTo(width-arrowOffset , height);
            context.lineTo(width             , (height/2));
            context.lineTo(width-arrowOffset , 0);
            context.lineTo(radious           , 0);
            context.quadraticCurveTo(0, 0, 0, radious);
            break;
    }
    context.closePath();
    context.stroke();
}


function cfSlidePage(divIdFrom, divIdTo, direction)
{
/************************************************************************
  関数名    : Function cfSlidePage() 
  版数      : 001
  機能概要  : div出括ったページをスライド表示する
  引数      : divIdFrom : 現在表示中のDIVのID名
            : divIdTo   : 次に表示するDIVのID名
            : direction : スライドの方向
  戻り値    : 無し
  備考      :
  更新履歴  : 2011/03/08 Ver001 新規作成 by 鈴木
'************************************************************************/
    var winWidth = window.innerWidth;
    switch (direction)
    {
        case "left":
            $("#" + divIdFrom).animate({left: (winWidth * -1) + "px"}, 0, function() { $(this).removeClass("activepage") });
            $("#" + divIdTo).css("left", winWidth).addClass("activepage").animate({left: 0}, 0);
            break;
        case "right":
            $("#" + divIdFrom).animate({left: winWidth + "px"}, 0, function() { $(this).removeClass("activepage") });
            $("#" + divIdTo).css("right", 0).addClass("activepage").animate({left: 0}, 0);
            break;
    }
}

function cfChkCalenderDate(vTxtId)
/************************************************************************
  関数名    : function cfChkCalenderDate()
  版数      : 001
  機能概要  : カレンダー用日付妥当性チェック
  引数      : vIdName :テキストID名
  戻り値    : true:日付は妥当  false:日付が妥当でない
  備考      : 
  更新履歴  : 2011/03/14 Ver001 新規作成 by 神田
'************************************************************************/
{
var jTxtObj = document.getElementById(vTxtId)
var jTxtValue = jTxtObj.value
var jYear
var jMonth
var jDate

	//年・月・日をセット
	if (jTxtValue.indexOf('/',0) == -1){
	  /*  yyyymmdd形式 */
		jYear  = jTxtValue.substr(0,4)
		jMonth = jTxtValue.substr(4,2)
		jDate  = jTxtValue.substr(6,2)
	}else{
	  /*  yyyy/mm/dd形式 */
		var jArray = jTxtValue.split('/')
		jYear  = jArray[0]
		jMonth = jArray[1]
		jDate  = jArray[2]
	}

var jFullDate = new Date(jYear,jMonth - 1,jDate);
var chkMonth  = jFullDate.getMonth();

	if (jYear==''){
		alert("日付の設定が誤っています");
		//ロックされていない場合のみセットフォーカス
		if (jTxtObj.disabled == false){
			jTxtObj.focus();
		}
		return false;
	}
	
	if (jMonth - 1 != chkMonth){
		alert("日付の設定が誤っています");
		//ロックされていない場合のみセットフォーカス
		if (jTxtObj.disabled == false){
			jTxtObj.focus();
		}
		return false;
	}
	
	//テキストの文字列をyyyy/mm/dd形式に変換
	jTxtObj.value = jYear + "/" + ("00" + jMonth).slice(-2) + "/" + ("00" + jDate).slice(-2)
	
	return true;
}