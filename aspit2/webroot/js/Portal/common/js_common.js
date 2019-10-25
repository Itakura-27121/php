/************************************************************************
 *  ファイル名  : js_common.js
 *  機能概要    : 共通処理関数群
 *  備考        : このファイルの修正時はvbs_html.aspのcsIncludeCommonJavascriptHtmlHeaderを更新すること！！
 *  更新履歴    : このファイルでは記録しない
 ************************************************************************/

/************************************************************************
 *  JS関数名    : jQuery.fn.checked
 *  機能概要    : ラジオボタン等にcheckedを追加(jQuery拡張)
 *  引数        : なし
 *  戻り値      : checked属性の値を返却する
 *  備考        :
 ************************************************************************/
jQuery.fn.checked = function(){
	return jQuery(this).attr('checked');
}

/************************************************************************
 *  JS関数名    : jQuery.fn.prop
 *  機能概要    : propが実装されていない場合にattrで代替
 *  引数        : name : 属性名
 *              : value : 属性に設定する値、省略時は取得のみ
 *  戻り値      : 属性の値
 *  備考        : jQuery1.5.1用
 ************************************************************************/
if (!jQuery.fn.prop) {
	jQuery.fn.prop = function(name, value) {
		if (value === undefined) {
			return this.attr(name);
		} else {
			return this.attr(name, value);
		}
	}
}

/************************************************************************
 *  JS関数名    : String.prototype.trim
 *  機能概要    : 文字列にtrimを実装(JavaScript拡張)
 *  引数        : なし
 *  戻り値      : trimされた文字列
 *  備考        : 全角もtrim対象
 ************************************************************************/
if (!String.prototype.trim) {
	String.prototype.trim = function() {
		return this.replace(/^[\s　]+|[\s　]+$/g, '');
	}
}


//----- デバイス判定関数
var G_CON_DEVICE_PC				=   1;
var G_CON_DEVICE_FEATURE_PHONE	=   2;
var G_CON_DEVICE_SMARTPHONE		=   4;
var G_CON_DEVICE_TABLET			=   8;
var G_CON_DEVICE_IOS			=  16;
var G_CON_DEVICE_ANDROID		=  32;
var G_CON_DEVICE_WINMOBILE		=  64;
var G_CON_DEVICE_VX_100			= 128;
var G_CON_DEVICE_IPHONE			=  20;
var G_CON_DEVICE_IPAD			=  24;
var G_CON_DEVICE_ANDROID_PHONE	=  36;
var G_CON_DEVICE_ANDROID_TABLET	=  40;
var G_CON_DEVICE_ANDROID_VX_100	= 168;

/************************************************************************
 *  JS関数名    : cfEqDeviceType
 *  機能概要    : デバイス種別を判定して返却する。
 *  引数        : vDeviceType : デバイス種別定数
 *  戻り値      : デバイスが指定に合致する場合true
 *  備考        : vbs_vbscript_core.aspの同名関数のJavaScript版
 ************************************************************************/
function cfEqDeviceType(vDeviceType) {
var xBitAnd;
	//ビット演算で判定
	xBitAnd = ((vDeviceType - 0) & cfGetDeviceType())
	return ((vDeviceType - 0) == xBitAnd);
}
/************************************************************************
 *  JS関数名    : cfGetDeviceType
 *  機能概要    : デバイス種別を取得する（ユーザエージェントから判定）。
 *  引数        : なし
 *  戻り値      : デバイス種別定数
 *  備考        : vbs_vbscript_core.aspの同名関数のJavaScript版
 *  更新履歴　  : 2015/06/22 Rev 15.6.22 デバイス判定対応 by 樋野
 ************************************************************************/
var agintDeviceType = 0;
function cfGetDeviceType() {

    //ここにあった判定処理はログイン時に実施(Rev 15.6.22)

	return agintDeviceType;
}

/************************************************************************
 *  JS関数名    : cfEqAndroid2
 *  機能概要    : デバイスがAndroid 2.x系か否かを判定する。
 *  引数        : なし
 *  戻り値      : デバイスがAndroid 2.x系の場合True
 *  備考        : vbs_vbscript_core.aspの同名関数のJavaScript版
 ************************************************************************/
function cfEqAndroid2() {
	var xUserAgent = navigator.userAgent;
	if (xUserAgent.indexOf("Android 2") >= 0) {
		return true;
	}else{
		return false;
	}
}

/************************************************************************
 *  JS関数名    : cfEqBrowserType
 *  機能概要    : ブラウザ種類を判定して返却する。
 *  引数        : vDeviceType : ブラウザ種類定数
 *  戻り値      : ブラウザが指定に合致する場合true
 *  備考        :
 ************************************************************************/
var G_CON_BROWSER_IE     = 0;
var G_CON_BROWSER_IE6    = 1;
var G_CON_BROWSER_IE7    = 2;
var G_CON_BROWSER_IE8    = 3;
var G_CON_BROWSER_IE9    = 4;
var G_CON_BROWSER_NOT_IE = 5;
function cfEqBrowserType(vBrowserType){

	var jBrowser = cfGetBrowserType();

	switch (vBrowserType){
		case G_CON_BROWSER_IE:
			if ( jBrowser.indexOf('IE') >= 0 ){return true;}
			break;
		case G_CON_BROWSER_IE6:
			if ( jBrowser.indexOf('IE6') >= 0 ){return true;}
			break;
		case G_CON_BROWSER_IE7:
			if ( jBrowser.indexOf('IE7') >= 0 ){return true;}
			break;
		case G_CON_BROWSER_IE8:
			if ( jBrowser.indexOf('IE8') >= 0 ){return true;}
			break;
		case G_CON_BROWSER_IE9:
			if ( jBrowser.indexOf('IE9') >= 0 ){return true;}
			break;
		case G_CON_BROWSER_NOT_IE:
			if ( jBrowser.indexOf('IE') < 0 ){return true;}
			break;
		default :
			return false;
	}
	return false;
}

/************************************************************************
 *  JS関数名    : cfGetBrowserType
 *  機能概要    : ブラウザ種類を取得
 *  引数        : なし
 *  戻り値      : ブラウザ種類
 *  備考        :
 ************************************************************************/
function cfGetBrowserType(){

	var userAgent = window.navigator.userAgent.toLowerCase();
	var appVersion = window.navigator.appVersion.toLowerCase();

	if (userAgent.indexOf("msie") != -1) {
		if (appVersion.indexOf("msie 6.") != -1) {
			return 'IE6';
		} else if (appVersion.indexOf("msie 7.") != -1) {
			return 'IE7';
		} else if (appVersion.indexOf("msie 8.") != -1) {
			return 'IE8';
		} else if (appVersion.indexOf("msie 9.") != -1) {
			return 'IE9';
		} else {
			return 'IE';
		}
	}else{
		if (userAgent.indexOf("trident") != -1) {
			return 'IE';
		} else {
			return '';
		}
	}
}

//-----
/************************************************************************
 *  JS関数名    : cfIsKeyPressEnter
 *  機能概要    : 押されたキーがEnterか否か判定して返却する。
 *  引数        : vEvt : キーイベント
 *  戻り値      : Enterの場合true
 *  備考        :
 ************************************************************************/
function cfIsKeyPressEnter(vEvt) {
	var keyCode;
	if (vEvt) {
		keyCode = vEvt.keyCode;
	} else {
		keyCode = event.keyCode;
	}
	return (keyCode == 10 || keyCode == 13);
}


//----- レイヤ制御
/************************************************************************
 *  JS関数名    : cfOpenPopup
 *  機能概要    : 指定IDのレイヤを表示する。
 *  引数        : xPopupId : レイヤ用領域のID
 *              : xTop     : 垂直位置
 *              : xLeft    : 水平位置
 *  備考        :
 ************************************************************************/
var agOpenPopupHideIdName = '';
function cfOpenPopup(xPopupId, xTop, xLeft) {

	cfPreOpenPopup(xPopupId, xTop, xLeft);
	// 縦位置指定
	if (xTop != undefined) {
		$("#" + xPopupId).css("top", xTop + "px");
	} else {
		var jTop = ($("body").height() - $("#" + xPopupId).height()) / 2;
		jTop = (jTop > 30) ? 30 : ((jTop < 0) ? 0 : jTop);
		$("#" + xPopupId).css("top", $("body").scrollTop() + jTop);
	}
	// 横位置指定
	if (xLeft != undefined) {
		$("#" + xPopupId).css("left", xLeft + "px");
	}
	// 表示切替
	$("#" + xPopupId).show();
	$(".PopupBackgroundWrapper").show();
	if ($(".PopupBackgroundIFrame").size != 0) {
		// $(".PopupBackgroundIFrame").show();
		$(".PopupBackgroundIFrame").css("display", "block");
	}
	//画面ｻｲｽﾞを設定
	csSetPopupSize();

	if (cfEqDeviceType(G_CON_DEVICE_ANDROID_PHONE) == true){
		//Android SmartPhone の場合のみ
		//指定ID以外のｾﾚｸﾄﾎﾞｯｸｽを無効化
		$("select:not(:disabled)").addClass('FirstDisabled');
		$("#" + xPopupId + " select").removeClass('FirstDisabled');
		$(".FirstDisabled").prop("disabled", true);
	}

	if (cfEqAndroid2()==true){
		if (agOpenPopupHideIdName != ''){
			//Android 2.x系の場合、指定したID名ｵﾌﾞｼﾞｪｸﾄを非表示
			$("#" + agOpenPopupHideIdName).hide();
		}
	}
	cfPostOpenPopup(xPopupId, xTop, xLeft);
}

/************************************************************************
 *  JS関数名    : cfPreOpenPopup
 *  機能概要    : cfOpenPopupの主処理前に呼び出される関数
 *  引数        : xPopupId : レイヤ用領域のID
 *              : xTop     : 垂直位置
 *              : xLeft    : 水平位置
 *  備考        : 上書き用
 ************************************************************************/
function cfPreOpenPopup(xPopupId, xTop, xLeft) {
}

/************************************************************************
 *  JS関数名    : cfPostOpenPopup
 *  機能概要    : cfOpenPopupの主処理後に呼び出される関数
 *  引数        : xPopupId : レイヤ用領域のID
 *              : xTop     : 垂直位置
 *              : xLeft    : 水平位置
 *  備考        : 上書き用
 ************************************************************************/
function cfPostOpenPopup(xPopupId, xTop, xLeft) {
}


/************************************************************************
 *  JS関数名    : cfClosePopup
 *  機能概要    : レイヤを非表示にする。
 *  引数        : なし
 *  備考        :
 ************************************************************************/
function cfClosePopup() {
	if (typeof cfConfirmClosePopup === "function" && !cfConfirmClosePopup()) {
		return;
	}
	cfPreClosePopup();
	$(".PopupWrapper").hide();
	$(".PopupBackgroundWrapper").css("height","100%");
	$(".PopupBackgroundWrapper").css("width","100%");
	$(".PopupBackgroundWrapper").hide();
	if ($(".PopupBackgroundIFrame").size != 0) {
		$(".PopupBackgroundIFrame").css("height","100%");
		$(".PopupBackgroundIFrame").css("width","100%");
		$(".PopupBackgroundIFrame").hide();
	}
	if (cfEqDeviceType(G_CON_DEVICE_ANDROID_PHONE)){
		//Android SmartPhone の場合のみ
		//ｾﾚｸﾄﾎﾞｯｸｽ無効化をﾘｾｯﾄ
		$(".FirstDisabled").prop("disabled", false);
		$(".FirstDisabled").removeClass('FirstDisabled');
	}
	if (cfEqAndroid2()){
		if (agOpenPopupHideIdName != ''){
			//Android 2.x系の場合、指定したID名ｵﾌﾞｼﾞｪｸﾄを表示
			$("#" + agOpenPopupHideIdName).show();
			agOpenPopupHideIdName = '';
		}
	}
	cfPostClosePopup();
}

/************************************************************************
 *  JS関数名    : cfConfirmClosePopup
 *  機能概要    : cfClosePopupの主処理制御用関数
 *  引数        : なし
 *  戻り値      : cfClosePopupの主処理を実行する場合true、false時は中断
 *  備考        : 上書き用
 ************************************************************************/
var cfConfirmClosePopup = function() {
	return true;
};

/************************************************************************
 *  JS関数名    : cfPostOpenPopup
 *  機能概要    : cfClosePopupの主処理前に呼び出される関数
 *  引数        : なし
 *  備考        : 上書き用
 ************************************************************************/
function cfPreClosePopup() {
}

/************************************************************************
 *  JS関数名    : cfPostClosePopup
 *  機能概要    : cfClosePopupの主処理後に呼び出される関数
 *  引数        : なし
 *  備考        : 上書き用
 ************************************************************************/
function cfPostClosePopup() {
}


/************************************************************************
 *  JS関数名    : cfOpenPopupSecond
 *  機能概要    : 指定IDの二段目レイヤを表示する。
 *  引数        : xPopupId : レイヤ用領域のID
 *              : xTop     : 垂直位置
 *              : xLeft    : 水平位置
 *  備考        :
 ************************************************************************/
function cfOpenPopupSecond(xPopupId, xTop, xLeft) {
	// 縦位置指定
	if (xTop != undefined) {
		$("#" + xPopupId).css("top", xTop + "px");
	} else {
		var jTop = ($("body").height() - $("#" + xPopupId).height()) / 2;
		jTop = (jTop > 30) ? 30 : ((jTop < 0) ? 0 : jTop);
		$("#" + xPopupId).css("top", $("body").scrollTop() + jTop);
	}
	// 横位置指定
	if (xLeft != undefined) {
		$("#" + xPopupId).css("left", xLeft + "px");
	}
	// 表示切替
	$("#" + xPopupId).show();
	$(".PopupBackgroundWrapperSecond").show();
	if ($(".PopupBackgroundIFrameSecond").size != 0) {
		// $(".PopupBackgroundIFrameSecond").show();
		$(".PopupBackgroundIFrameSecond").css("display", "block");
	}
	//画面ｻｲｽﾞを設定
	csSetPopupSizeSecond();

	if (cfEqDeviceType(G_CON_DEVICE_ANDROID_PHONE)){
		//Android SmartPhone の場合のみ
		//指定ID以外のｾﾚｸﾄﾎﾞｯｸｽを無効化
		$("select:not(:disabled)").addClass('SecondDisabled');
		$("#" + xPopupId + " select").removeClass('SecondDisabled');
		$("#" + xPopupId + " select").prop("disabled", false);
		$(".SecondDisabled").prop("disabled", true);
	}
}


/************************************************************************
 *  JS関数名    : cfClosePopupSecond
 *  機能概要    : 二段目のレイヤを非表示にする。
 *  引数        : なし
 *  備考        :
 ************************************************************************/
function cfClosePopupSecond() {
	if (typeof cfConfirmClosePopup === "function" && !cfConfirmClosePopup()) {
		return;
	}
	$(".PopupWrapperSecond").hide();
	$(".PopupBackgroundWrapperSecond").css("height","100%");
	$(".PopupBackgroundWrapperSecond").css("width","100%");
	$(".PopupBackgroundWrapperSecond").hide();
	if ($(".PopupBackgroundIFrameSecond").size != 0) {
		$(".PopupBackgroundIFrameSecond").css("height","100%");
		$(".PopupBackgroundIFrameSecond").css("width","100%");
		$(".PopupBackgroundIFrameSecond").hide();
	}
	if (cfEqDeviceType(G_CON_DEVICE_ANDROID_PHONE)){
		//Android SmartPhone の場合のみ
		//ｾﾚｸﾄﾎﾞｯｸｽ無効化をﾘｾｯﾄ
		$(".SecondDisabled").prop("disabled", false);
		$(".SecondDisabled").removeClass('SecondDisabled');
	}
}


/************************************************************************
 *  JS関数名    : csSetPopupSize
 *  機能概要    : レイヤブロック画面サイズ設定
 *  引数        : なし
 *  備考        :
 ************************************************************************/
function csSetPopupSize() {
	if (cfEqDeviceType(G_CON_DEVICE_PC) || cfEqDeviceType(G_CON_DEVICE_TABLET)) {
		var jHeight = $(document).height();
		var jWidth = $(document).width();
		if (cfExistScrollHeight()) {
		//縦ｽｸﾛｰﾙが存在
			$(".PopupBackgroundWrapper").css("height",jHeight);
			if ($(".PopupBackgroundIFrame").size != 0) {
				$(".PopupBackgroundIFrame").css("height",jHeight);
			}
		}else{
		//縦ｽｸﾛｰﾙが存在しない
			$(".PopupBackgroundWrapper").css("height","100%");
			if ($(".PopupBackgroundIFrame").size != 0) {
				$(".PopupBackgroundIFrame").css("height","100%");
			}
		}
		if (cfExistScrollWidth()) {
		//横ｽｸﾛｰﾙが存在
			$(".PopupBackgroundWrapper").css("width",jWidth);
			if ($(".PopupBackgroundIFrame").size != 0) {
				$(".PopupBackgroundIFrame").css("width",jWidth);
			}
		}else{
		//横ｽｸﾛｰﾙが存在しない
			$(".PopupBackgroundWrapper").css("width","100%");
			if ($(".PopupBackgroundIFrame").size != 0) {
				$(".PopupBackgroundIFrame").css("width","100%");
			}
		}
	}
	if (cfEqDeviceType(G_CON_DEVICE_SMARTPHONE)) {
		if (cfEqDeviceType(G_CON_DEVICE_IPHONE)){
			//iPhoneの場合は、画面ｻｲｽﾞを設定する
			//Android SmartPhoneだと一度画面ｻｲｽﾞを伸ばすと伸びたままになってしまうので、処理ｽﾙｰ Rev 11.9.16 by 神田
			//iPhone の場合で 自分自身(csSetPopupSize) を読みだす場合があったので、削除 Rev 12.8.23 by tamura
			//iPhone の場合で 高さ・幅の設定にバグがあったので修正 Rev 12.11.30 by tamura
			var jHeightB = $(".PopupBackgroundWrapper").css("height");
			var jWidthB = $(".PopupBackgroundWrapper").css("width");
			var jHeight = $(document).height();
			var jWidth = $(document).width();
			if (((jHeight >= jWidth) && (jHeightB >= jWidthB)) || ((jHeight <= jWidth) && (jHeightB <= jWidthB))) {
				$(".PopupBackgroundWrapper").css("height",jHeight);
				$(".PopupBackgroundWrapper").css("width",jWidth);
			} else {
				//modify-s Rev 12.11.30 by tamura
				//$(".PopupBackgroundWrapper").css("height",(jHeight>=jWidth ? jWidth : jHeight));

				$(".PopupBackgroundWrapper").css("height",(jHeight<jWidth ? jWidth : jHeight));
				//modify-e Rev 12.11.30 by tamura
				$(".PopupBackgroundWrapper").css("width",(jHeight>=jWidth ? jWidth : jHeight));
			}
		}
	}
}

/************************************************************************
 *  JS関数名    : csSetPopupSizeSecond
 *  機能概要    : 二段目レイヤブロック画面サイズ設定
 *  引数        : なし
 *  備考        :
 ************************************************************************/
function csSetPopupSizeSecond(){
	if (cfEqDeviceType(G_CON_DEVICE_PC) || cfEqDeviceType(G_CON_DEVICE_TABLET)) {
		var jHeight = $(document).height();
		var jWidth = $(document).width();
		if (cfExistScrollHeight()) {
		//縦ｽｸﾛｰﾙが存在
			$(".PopupBackgroundWrapperSecond").css("height",jHeight);
			if ($(".PopupBackgroundIFrameSecond").size != 0) {
				$(".PopupBackgroundIFrameSecond").css("height",jHeight);
			}
		}else{
		//縦ｽｸﾛｰﾙが存在しない
			$(".PopupBackgroundWrapperSecond").css("height","100%");
			if ($(".PopupBackgroundIFrameSecond").size != 0) {
				$(".PopupBackgroundIFrameSecond").css("height","100%");
			}
		}
		if (cfExistScrollWidth()) {
		//横ｽｸﾛｰﾙが存在
			$(".PopupBackgroundWrapperSecond").css("width",jWidth);
			if ($(".PopupBackgroundIFrameSecond").size != 0) {
				$(".PopupBackgroundIFrameSecond").css("width",jWidth);
			}
		}else{
		//横ｽｸﾛｰﾙが存在しない
			$(".PopupBackgroundWrapperSecond").css("width","100%");
			if ($(".PopupBackgroundIFrameSecond").size != 0) {
				$(".PopupBackgroundIFrameSecond").css("width","100%");
			}
		}
	}
	if (cfEqDeviceType(G_CON_DEVICE_SMARTPHONE)) {
		if (cfEqDeviceType(G_CON_DEVICE_IPHONE)){
		//iPhoneの場合は、画面ｻｲｽﾞを設定する
		//Android SmartPhoneだと一度画面ｻｲｽﾞを伸ばすと伸びたままになってしまうので、処理ｽﾙｰ Rev 11.9.16 by 神田
			var jHeightB = $(".PopupBackgroundWrapperSecond").css("height");
			var jWidthB = $(".PopupBackgroundWrapperSecond").css("width");
			var jHeight = $(document).height();
			var jWidth = $(document).width();
			if (((jHeight >= jWidth) && (jHeightB >= jWidthB)) || ((jHeight <= jWidth) && (jHeightB <= jWidthB))) {
				$(".PopupBackgroundWrapperSecond").css("height",jHeight);
				$(".PopupBackgroundWrapperSecond").css("width",jWidth);
			} else {
				$(".PopupBackgroundWrapperSecond").css("height",(jHeight>=jWidth ? jWidth : jHeight));
				$(".PopupBackgroundWrapperSecond").css("width",(jHeight>=jWidth ? jWidth : jHeight));
				csSetPopupSize();
			}
		}
	}
}

/************************************************************************
 *  JS関数名    : cfOpenPopupThird
 *  機能概要    : 指定IDの三段目レイヤを表示する。
 *  引数        : xPopupId : レイヤ用領域のID
 *              : xTop     : 垂直位置
 *              : xLeft    : 水平位置
 *  備考        :
 ************************************************************************/
function cfOpenPopupThird(xPopupId, xTop, xLeft) {
	// 縦位置指定
	if (xTop != undefined) {
		$("#" + xPopupId).css("top", xTop + "px");
	} else {
		var jTop = ($("body").height() - $("#" + xPopupId).height()) / 2;
		jTop = (jTop > 30) ? 30 : ((jTop < 0) ? 0 : jTop);
		$("#" + xPopupId).css("top", $("body").scrollTop() + jTop);
	}
	// 横位置指定
	if (xLeft != undefined) {
		$("#" + xPopupId).css("left", xLeft + "px");
	}
	// 表示切替
	$("#" + xPopupId).show();
	$(".PopupBackgroundWrapperThird").show();
	if ($(".PopupBackgroundIFrameThird").size != 0) {
		// $(".PopupBackgroundIFrameThird").show();
		$(".PopupBackgroundIFrameThird").css("display", "block");
	}
	//画面ｻｲｽﾞを設定
	csSetPopupSizeThird();

	if (cfEqDeviceType(G_CON_DEVICE_ANDROID_PHONE)){
		//Android SmartPhone の場合のみ
		//指定ID以外のｾﾚｸﾄﾎﾞｯｸｽを無効化
		$("select:not(:disabled)").addClass('ThirdDisabled');
		$("#" + xPopupId + " select").removeClass('ThirdDisabled');
		$("#" + xPopupId + " select").prop("disabled", false);
		$(".ThirdDisabled").prop("disabled", true);
	}
}


/************************************************************************
 *  JS関数名    : cfClosePopupThird
 *  機能概要    : 三段目のレイヤを非表示にする。
 *  引数        : なし
 *  備考        :
 ************************************************************************/
function cfClosePopupThird() {
	if (typeof cfConfirmClosePopup === "function" && !cfConfirmClosePopup()) {
		return;
	}
	$(".PopupWrapperThird").hide();
	$(".PopupBackgroundWrapperThird").css("height","100%");
	$(".PopupBackgroundWrapperThird").css("width","100%");
	$(".PopupBackgroundWrapperThird").hide();
	if ($(".PopupBackgroundIFrameThird").size != 0) {
		$(".PopupBackgroundIFrameThird").css("height","100%");
		$(".PopupBackgroundIFrameThird").css("width","100%");
		$(".PopupBackgroundIFrameThird").hide();
	}
	if (cfEqDeviceType(G_CON_DEVICE_ANDROID_PHONE)){
		//Android SmartPhone の場合のみ
		//ｾﾚｸﾄﾎﾞｯｸｽ無効化をﾘｾｯﾄ
		$(".ThirdDisabled").prop("disabled", false);
		$(".ThirdDisabled").removeClass('ThirdDisabled');
	}
}


/************************************************************************
 *  JS関数名    : csSetPopupSize
 *  機能概要    : レイヤブロック画面サイズ設定
 *  引数        : なし
 *  備考        :
 ************************************************************************/
function csSetPopupSize() {
	if (cfEqDeviceType(G_CON_DEVICE_PC) || cfEqDeviceType(G_CON_DEVICE_TABLET)) {
		var jHeight = $(document).height();
		var jWidth = $(document).width();
		if (cfExistScrollHeight()) {
		//縦ｽｸﾛｰﾙが存在
			$(".PopupBackgroundWrapper").css("height",jHeight);
			if ($(".PopupBackgroundIFrame").size != 0) {
				$(".PopupBackgroundIFrame").css("height",jHeight);
			}
		}else{
		//縦ｽｸﾛｰﾙが存在しない
			$(".PopupBackgroundWrapper").css("height","100%");
			if ($(".PopupBackgroundIFrame").size != 0) {
				$(".PopupBackgroundIFrame").css("height","100%");
			}
		}
		if (cfExistScrollWidth()) {
		//横ｽｸﾛｰﾙが存在
			$(".PopupBackgroundWrapper").css("width",jWidth);
			if ($(".PopupBackgroundIFrame").size != 0) {
				$(".PopupBackgroundIFrame").css("width",jWidth);
			}
		}else{
		//横ｽｸﾛｰﾙが存在しない
			$(".PopupBackgroundWrapper").css("width","100%");
			if ($(".PopupBackgroundIFrame").size != 0) {
				$(".PopupBackgroundIFrame").css("width","100%");
			}
		}
	}
	if (cfEqDeviceType(G_CON_DEVICE_SMARTPHONE)) {
		if (cfEqDeviceType(G_CON_DEVICE_IPHONE)){
			//iPhoneの場合は、画面ｻｲｽﾞを設定する
			//Android SmartPhoneだと一度画面ｻｲｽﾞを伸ばすと伸びたままになってしまうので、処理ｽﾙｰ Rev 11.9.16 by 神田
			//iPhone の場合で 自分自身(csSetPopupSize) を読みだす場合があったので、削除 Rev 12.8.23 by tamura
			//iPhone の場合で 高さ・幅の設定にバグがあったので修正 Rev 12.11.30 by tamura
			var jHeightB = $(".PopupBackgroundWrapper").css("height");
			var jWidthB = $(".PopupBackgroundWrapper").css("width");
			var jHeight = $(document).height();
			var jWidth = $(document).width();
			if (((jHeight >= jWidth) && (jHeightB >= jWidthB)) || ((jHeight <= jWidth) && (jHeightB <= jWidthB))) {
				$(".PopupBackgroundWrapper").css("height",jHeight);
				$(".PopupBackgroundWrapper").css("width",jWidth);
			} else {
				//modify-s Rev 12.11.30 by tamura
				//$(".PopupBackgroundWrapper").css("height",(jHeight>=jWidth ? jWidth : jHeight));

				$(".PopupBackgroundWrapper").css("height",(jHeight<jWidth ? jWidth : jHeight));
				//modify-e Rev 12.11.30 by tamura
				$(".PopupBackgroundWrapper").css("width",(jHeight>=jWidth ? jWidth : jHeight));
			}
		}
	}
}

/************************************************************************
 *  JS関数名    : csSetPopupSizeThird
 *  機能概要    : 三段目レイヤブロック画面サイズ設定
 *  引数        : なし
 *  備考        :
 ************************************************************************/
function csSetPopupSizeThird(){
	if (cfEqDeviceType(G_CON_DEVICE_PC) || cfEqDeviceType(G_CON_DEVICE_TABLET)) {
		var jHeight = $(document).height();
		var jWidth = $(document).width();
		if (cfExistScrollHeight()) {
		//縦ｽｸﾛｰﾙが存在
			$(".PopupBackgroundWrapperThird").css("height",jHeight);
			if ($(".PopupBackgroundIFrameThird").size != 0) {
				$(".PopupBackgroundIFrameThird").css("height",jHeight);
			}
		}else{
		//縦ｽｸﾛｰﾙが存在しない
			$(".PopupBackgroundWrapperThird").css("height","100%");
			if ($(".PopupBackgroundIFrameThird").size != 0) {
				$(".PopupBackgroundIFrameThird").css("height","100%");
			}
		}
		if (cfExistScrollWidth()) {
		//横ｽｸﾛｰﾙが存在
			$(".PopupBackgroundWrapperThird").css("width",jWidth);
			if ($(".PopupBackgroundIFrameThird").size != 0) {
				$(".PopupBackgroundIFrameThird").css("width",jWidth);
			}
		}else{
		//横ｽｸﾛｰﾙが存在しない
			$(".PopupBackgroundWrapperThird").css("width","100%");
			if ($(".PopupBackgroundIFrameThird").size != 0) {
				$(".PopupBackgroundIFrameThird").css("width","100%");
			}
		}
	}
	if (cfEqDeviceType(G_CON_DEVICE_SMARTPHONE)) {
		if (cfEqDeviceType(G_CON_DEVICE_IPHONE)){
		//iPhoneの場合は、画面ｻｲｽﾞを設定する
		//Android SmartPhoneだと一度画面ｻｲｽﾞを伸ばすと伸びたままになってしまうので、処理ｽﾙｰ Rev 11.9.16 by 神田
			var jHeightB = $(".PopupBackgroundWrapperThird").css("height");
			var jWidthB = $(".PopupBackgroundWrapperThird").css("width");
			var jHeight = $(document).height();
			var jWidth = $(document).width();
			if (((jHeight >= jWidth) && (jHeightB >= jWidthB)) || ((jHeight <= jWidth) && (jHeightB <= jWidthB))) {
				$(".PopupBackgroundWrapperThird").css("height",jHeight);
				$(".PopupBackgroundWrapperThird").css("width",jWidth);
			} else {
				$(".PopupBackgroundWrapperThird").css("height",(jHeight>=jWidth ? jWidth : jHeight));
				$(".PopupBackgroundWrapperThird").css("width",(jHeight>=jWidth ? jWidth : jHeight));
				csSetPopupSize();
			}
		}
	}
}


/************************************************************************
 *  JS関数名    : cfOpenPopupFourth
 *  機能概要    : 指定IDの四段目レイヤを表示する。
 *  引数        : xPopupId : レイヤ用領域のID
 *              : xTop     : 垂直位置
 *              : xLeft    : 水平位置
 *  備考        :
 ************************************************************************/
function cfOpenPopupFourth(xPopupId, xTop, xLeft) {
	// 縦位置指定
	if (xTop != undefined) {
		$("#" + xPopupId).css("top", xTop + "px");
	} else {
		var jTop = ($("body").height() - $("#" + xPopupId).height()) / 2;
		jTop = (jTop > 30) ? 30 : ((jTop < 0) ? 0 : jTop);
		$("#" + xPopupId).css("top", $("body").scrollTop() + jTop);
	}
	// 横位置指定
	if (xLeft != undefined) {
		$("#" + xPopupId).css("left", xLeft + "px");
	}
	// 表示切替
	$("#" + xPopupId).show();
	$(".PopupBackgroundWrapperFourth").show();
	if ($(".PopupBackgroundIFrameFourth").size != 0) {
		// $(".PopupBackgroundIFrameFourth").show();
		$(".PopupBackgroundIFrameFourth").css("display", "block");
	}
	//画面ｻｲｽﾞを設定
	csSetPopupSizeFourth();

	if (cfEqDeviceType(G_CON_DEVICE_ANDROID_PHONE)){
		//Android SmartPhone の場合のみ
		//指定ID以外のｾﾚｸﾄﾎﾞｯｸｽを無効化
		$("select:not(:disabled)").addClass('FourthDisabled');
		$("#" + xPopupId + " select").removeClass('FourthDisabled');
		$("#" + xPopupId + " select").prop("disabled", false);
		$(".FourthDisabled").prop("disabled", true);
	}
}


/************************************************************************
 *  JS関数名    : cfClosePopupFourth
 *  機能概要    : 四段目のレイヤを非表示にする。
 *  引数        : なし
 *  備考        :
 ************************************************************************/
function cfClosePopupFourth() {
	if (typeof cfConfirmClosePopup === "function" && !cfConfirmClosePopup()) {
		return;
	}
	$(".PopupWrapperFourth").hide();
	$(".PopupBackgroundWrapperFourth").css("height","100%");
	$(".PopupBackgroundWrapperFourth").css("width","100%");
	$(".PopupBackgroundWrapperFourth").hide();
	if ($(".PopupBackgroundIFrameFourth").size != 0) {
		$(".PopupBackgroundIFrameFourth").css("height","100%");
		$(".PopupBackgroundIFrameFourth").css("width","100%");
		$(".PopupBackgroundIFrameFourth").hide();
	}
	if (cfEqDeviceType(G_CON_DEVICE_ANDROID_PHONE)){
		//Android SmartPhone の場合のみ
		//ｾﾚｸﾄﾎﾞｯｸｽ無効化をﾘｾｯﾄ
		$(".FourthDisabled").prop("disabled", false);
		$(".FourthDisabled").removeClass('FourthDisabled');
	}
}


/************************************************************************
 *  JS関数名    : csSetPopupSize
 *  機能概要    : レイヤブロック画面サイズ設定
 *  引数        : なし
 *  備考        :
 ************************************************************************/
function csSetPopupSize() {
	if (cfEqDeviceType(G_CON_DEVICE_PC) || cfEqDeviceType(G_CON_DEVICE_TABLET)) {
		var jHeight = $(document).height();
		var jWidth = $(document).width();
		if (cfExistScrollHeight()) {
		//縦ｽｸﾛｰﾙが存在
			$(".PopupBackgroundWrapper").css("height",jHeight);
			if ($(".PopupBackgroundIFrame").size != 0) {
				$(".PopupBackgroundIFrame").css("height",jHeight);
			}
		}else{
		//縦ｽｸﾛｰﾙが存在しない
			$(".PopupBackgroundWrapper").css("height","100%");
			if ($(".PopupBackgroundIFrame").size != 0) {
				$(".PopupBackgroundIFrame").css("height","100%");
			}
		}
		if (cfExistScrollWidth()) {
		//横ｽｸﾛｰﾙが存在
			$(".PopupBackgroundWrapper").css("width",jWidth);
			if ($(".PopupBackgroundIFrame").size != 0) {
				$(".PopupBackgroundIFrame").css("width",jWidth);
			}
		}else{
		//横ｽｸﾛｰﾙが存在しない
			$(".PopupBackgroundWrapper").css("width","100%");
			if ($(".PopupBackgroundIFrame").size != 0) {
				$(".PopupBackgroundIFrame").css("width","100%");
			}
		}
	}
	if (cfEqDeviceType(G_CON_DEVICE_SMARTPHONE)) {
		if (cfEqDeviceType(G_CON_DEVICE_IPHONE)){
			//iPhoneの場合は、画面ｻｲｽﾞを設定する
			//Android SmartPhoneだと一度画面ｻｲｽﾞを伸ばすと伸びたままになってしまうので、処理ｽﾙｰ Rev 11.9.16 by 神田
			//iPhone の場合で 自分自身(csSetPopupSize) を読みだす場合があったので、削除 Rev 12.8.23 by tamura
			//iPhone の場合で 高さ・幅の設定にバグがあったので修正 Rev 12.11.30 by tamura
			var jHeightB = $(".PopupBackgroundWrapper").css("height");
			var jWidthB = $(".PopupBackgroundWrapper").css("width");
			var jHeight = $(document).height();
			var jWidth = $(document).width();
			if (((jHeight >= jWidth) && (jHeightB >= jWidthB)) || ((jHeight <= jWidth) && (jHeightB <= jWidthB))) {
				$(".PopupBackgroundWrapper").css("height",jHeight);
				$(".PopupBackgroundWrapper").css("width",jWidth);
			} else {
				//modify-s Rev 12.11.30 by tamura
				//$(".PopupBackgroundWrapper").css("height",(jHeight>=jWidth ? jWidth : jHeight));

				$(".PopupBackgroundWrapper").css("height",(jHeight<jWidth ? jWidth : jHeight));
				//modify-e Rev 12.11.30 by tamura
				$(".PopupBackgroundWrapper").css("width",(jHeight>=jWidth ? jWidth : jHeight));
			}
		}
	}
}

/************************************************************************
 *  JS関数名    : csSetPopupSizeFourth
 *  機能概要    : 四段目レイヤブロック画面サイズ設定
 *  引数        : なし
 *  備考        :
 ************************************************************************/
function csSetPopupSizeFourth(){
	if (cfEqDeviceType(G_CON_DEVICE_PC) || cfEqDeviceType(G_CON_DEVICE_TABLET)) {
		var jHeight = $(document).height();
		var jWidth = $(document).width();
		if (cfExistScrollHeight()) {
		//縦ｽｸﾛｰﾙが存在
			$(".PopupBackgroundWrapperFourth").css("height",jHeight);
			if ($(".PopupBackgroundIFrameFourth").size != 0) {
				$(".PopupBackgroundIFrameFourth").css("height",jHeight);
			}
		}else{
		//縦ｽｸﾛｰﾙが存在しない
			$(".PopupBackgroundWrapperFourth").css("height","100%");
			if ($(".PopupBackgroundIFrameFourth").size != 0) {
				$(".PopupBackgroundIFrameFourth").css("height","100%");
			}
		}
		if (cfExistScrollWidth()) {
		//横ｽｸﾛｰﾙが存在
			$(".PopupBackgroundWrapperFourth").css("width",jWidth);
			if ($(".PopupBackgroundIFrameFourth").size != 0) {
				$(".PopupBackgroundIFrameFourth").css("width",jWidth);
			}
		}else{
		//横ｽｸﾛｰﾙが存在しない
			$(".PopupBackgroundWrapperFourth").css("width","100%");
			if ($(".PopupBackgroundIFrameFourth").size != 0) {
				$(".PopupBackgroundIFrameFourth").css("width","100%");
			}
		}
	}
	if (cfEqDeviceType(G_CON_DEVICE_SMARTPHONE)) {
		if (cfEqDeviceType(G_CON_DEVICE_IPHONE)){
		//iPhoneの場合は、画面ｻｲｽﾞを設定する
		//Android SmartPhoneだと一度画面ｻｲｽﾞを伸ばすと伸びたままになってしまうので、処理ｽﾙｰ Rev 11.9.16 by 神田
			var jHeightB = $(".PopupBackgroundWrapperFourth").css("height");
			var jWidthB = $(".PopupBackgroundWrapperFourth").css("width");
			var jHeight = $(document).height();
			var jWidth = $(document).width();
			if (((jHeight >= jWidth) && (jHeightB >= jWidthB)) || ((jHeight <= jWidth) && (jHeightB <= jWidthB))) {
				$(".PopupBackgroundWrapperFourth").css("height",jHeight);
				$(".PopupBackgroundWrapperFourth").css("width",jWidth);
			} else {
				$(".PopupBackgroundWrapperFourth").css("height",(jHeight>=jWidth ? jWidth : jHeight));
				$(".PopupBackgroundWrapperFourth").css("width",(jHeight>=jWidth ? jWidth : jHeight));
				csSetPopupSize();
			}
		}
	}
}




//----- 画面判定
/************************************************************************
 *  JS関数名    : cfExistScrollHeight
 *  機能概要    : 縦スクロールの存在判定
 *  引数        : なし
 *  戻り値      : 縦スクロールの存在する場合true
 *  備考        :
 ************************************************************************/
function cfExistScrollHeight() {
	if (cfEqDeviceType(G_CON_DEVICE_PC)) {
		//改善版ロジック(PC以外で使えるかは未検証)
		try {
			var cHeight = document.body.clientHeight;
			var sHeight = document.body.scrollHeight;
			if (isFinite(cHeight) && isFinite(sHeight)) {
				return (cHeight != sHeight);
			}
		} catch (e) {
		}
	}
	//既存ロジック
	try {
		return ($("body").prop('clientHeight') != $("body").prop('scrollHeight'));
	} catch (e) {
	}
	return false;
}
/************************************************************************
 *  JS関数名    : cfExistScrollWidth
 *  機能概要    : 横スクロールの存在判定
 *  引数        : なし
 *  戻り値      : 横スクロールの存在する場合true
 *  備考        :
 ************************************************************************/
function cfExistScrollWidth() {
	if (cfEqDeviceType(G_CON_DEVICE_PC)) {
		//改善版ロジック(PC以外で使えるかは未検証)
		try {
			var cWidth = document.body.clientWidth;
			var sWidth = document.body.scrollWidth;
			if (isFinite(cWidth) && isFinite(sWidth)) {
				return (cWidth != sWidth);
			}
		} catch (e) {
		}
	}
	//既存ロジック
	try {
		return ($("body").prop('scrollWidth') != $("body").prop('clientWidth'));
	} catch (e) {
	}
	return false;
}
/************************************************************************
 *  JS関数名    : cfIsSelectBox
 *  機能概要    : 指定IDがセレクトボックスかどうかを判別
 *  引数        : xId : 検査対象のID
 *  戻り値      : セレクトボックスの場合true
 *  備考        :
 ************************************************************************/
function cfIsSelectBox(xId) {
	// 存在するかどうか
	if ($("#" + xId).size() == 0) { return false; }
	// セレクトボックスかどうか
	return ($("#" + xId)[0].nodeName.toLowerCase() == "select");
}
/************************************************************************
 *  JS関数名    : cfIsSingleSelectBox
 *  機能概要    : 指定IDがシングルセレクトボックスかどうかを判別
 *  引数        : xId : 検査対象のID
 *  戻り値      : シングルセレクトボックスの場合true
 *  備考        :
 ************************************************************************/
function cfIsSingleSelectBox(xId) {
	// 存在するかどうか
	if ($("#" + xId).size() == 0) { return false; }
	// セレクトボックスかどうか
	if ($("#" + xId)[0].nodeName.toLowerCase() != "select") { return false; }
	// シングルかどうか
	return (!$("#" + xId).prop("multiple"))
}
/************************************************************************
 *  JS関数名    : cfIsMultchSelectBox
 *  機能概要    : 指定IDがマルチセレクトボックスかどうかを判別
 *  引数        : xId : 検査対象のID
 *  戻り値      : セレクトボックスの場合true
 *  備考        :
 ************************************************************************/
function cfIsMultchSelectBox(xId) {
	// 存在するかどうか
	if ($("#" + xId).size() == 0) { return false; }
	// セレクトボックスかどうか
	if ($("#" + xId)[0].nodeName.toLowerCase() != "select") { return false; }
	// マルチかどうか
	return $("#" + xId).prop("multiple")
}
/************************************************************************
 *  JS関数名    : cfIsMultchSelectBox
 *  機能概要    : 指定IDが単一選択フォームアイテムかどうかを判別(マルチセレクトはNG)
 *  引数        : xId : 検査対象のID
 *  戻り値      : 単一選択フォームアイテムの場合true
 *  備考        :
 ************************************************************************/
function cfIsSingleFormItem(xId) {
	if ($("#" + xId).size() == 1) {
		switch ($("#" + xId)[0].nodeName.toLowerCase()) {
		case "input":
			return true;
		case "select":
			return (!$("#" + xId).prop("multiple"))
		default:
			return false;

		}
	} else {
		return false;
	}
}

/************************************************************************
 *  JS関数名    : csjHelp
 *  機能概要    : ヘルプボタン押下時動作
 *  引数        : xId : 検査対象のID
 *  備考        : 初期処理の$(function(){}はvbs_html.aspへ移動しました
 ************************************************************************/
var agHelpURL;
function csjHelp() {

	if (agHelpURL == "" || agHelpURL == null || agHelpURL == undefined) {
		agHelpURL = "../../../food/common_t/help/default.asp"
	} else {
		if (cfEqDeviceType(G_CON_DEVICE_ANDROID)) {
			if (agHelpURL != "../../../food/common_t/help/default.asp"){
				agHelpURL = "../../../food/common_t/vbs_pdfForAndroid.asp?hidUrl=http://docs.google.com/gview?url="+document.getElementById("idHelpUrl").href;
			}
		}
	}
	var xFrom = agHelpURL.lastIndexOf("/") + 1;
	var xTo = agHelpURL.indexOf("." , xFrom);
	var name = "";
	if (xFrom != -1 && xTo != - 1 && xFrom < xTo) {
		name = agHelpURL.substring(xFrom, xTo);
	}

	var style = "toolbar=no,menubar=no,scrollbar=no,status=no,location=no,resizable=yes";
	var xPopupWin = window.open(agHelpURL, name, style);
	return true;
}

//----- クッキー
/************************************************************************
 *  JS関数名    : csSaveCookie
 *  機能概要    : クッキー保存
 *  引数        : vKey   : キー
 *              : vValue : 保存する値
 *  備考        :
 ************************************************************************/
function csSaveCookie(vKey, vValue) {
	var xTmp = vKey+"="+escape(vValue)+ ";expires=Fri, 31-Dec-2030 23:59:59;";
	document.cookie=xTmp;
}
/************************************************************************
 *  JS関数名    : csLoadCookie
 *  機能概要    : クッキー読込
 *  引数        : vKey   : キー
 *              : vDefault : デフォルト値
 *  戻り値      : クッキー読込んだ値、またはデフォルト値
 *  備考        :
 ************************************************************************/
function csLoadCookie(vKey, vDefault) {
	var xValue = "";
	var xTmp = document.cookie+";";
	var xIdx = xTmp.indexOf(vKey,0);
	if (xIdx != -1) {
		xTmp = xTmp.substring(xIdx, xTmp.length);
		var xFrom = xTmp.indexOf("=",0) + 1;
		var xTo = xTmp.indexOf(";",xFrom);
		xValue = (unescape(xTmp.substring(xFrom,xTo)));
	}
	if (xValue == "" || xValue == "undefined") {
		if (vDefault) {
			return vDefault;
		} else {
			return "";
		}
	} else {
		return xValue;
	}
}

//----- PDF設定画面関数
/************************************************************************
 *  JS関数名    : csGetPdfCookie
 *  機能概要    : 初期値設定(クッキー取得)
 *  引数        : なし
 *  備考        : PDF設定画面関数
 ************************************************************************/
function csGetPdfCookie(){
	var hidPage = csLoadCookie("hidPage");
	var hidDate = csLoadCookie("hidDate");
	var hidTime = csLoadCookie("hidTime");

	frmRpt.hidPage.value = hidPage;
	frmRpt.hidDate.value = hidDate;
	frmRpt.hidTime.value = hidTime;
	/* ページ表示パターン */
	switch (hidPage){
	case '0':
		frmRpt.rdoPage[0].checked=true;
		break;
	case '1':
		frmRpt.rdoPage[1].checked=true;
		break;
	default :
		frmRpt.rdoPage[2].checked=true;
	}
	/* 日付表示パターン */
	switch (hidDate){
	case '0':
		frmRpt.rdoDate[0].checked=true;
		break;
	case '1':
		frmRpt.rdoDate[1].checked=true;
		break;
	case '2':
		frmRpt.rdoDate[2].checked=true;
		break;
	case '4':
		frmRpt.rdoDate[4].checked=true;
		break;
	default :
		frmRpt.rdoDate[3].checked=true;
	}
	/* 時間表示パターン */
	switch (hidTime){
	case '0':
		frmRpt.rdoTime[0].checked=true;
		break;
	case '2':
		frmRpt.rdoTime[2].checked=true;
		break;
	default :
		frmRpt.rdoTime[1].checked=true;
	}
}
/************************************************************************
 *  JS関数名    : csSetPdfCookie
 *  機能概要    : 設定処理(クッキー保存)
 *  引数        : なし
 *  備考        : PDF設定画面関数
 ************************************************************************/
function csSetPdfCookie(){
	csSaveCookie('hidPage',frmRpt.hidPage.value);
	csSaveCookie('hidDate',frmRpt.hidDate.value);
	csSaveCookie('hidTime',frmRpt.hidTime.value);
}
/************************************************************************
 *  JS関数名    : csMakePdfDisplay
 *  機能概要    : 画面作成
 *  引数        : なし
 *  備考        : PDF設定画面関数
 ************************************************************************/
function csMakePdfDisplay(){

var jHtml = "";
	jHtml = jHtml + "<form name=frmRpt>"
	jHtml = jHtml + "<table width=100% border=0 >"
	jHtml = jHtml + "<tr>"
	jHtml = jHtml + "<td width=700px  rowspan=3 align='center'>"
	jHtml = jHtml + "	<table width=100% class='tbl_radius tbl_shadow tbl_border'>"
	jHtml = jHtml + "    <tr>"
	jHtml = jHtml + "		<td class='cell_header'>ページ番号</td>"
	jHtml = jHtml + "		<td class='cell_field'>"
	jHtml = jHtml + "			<table width=100%>"
	jHtml = jHtml + "			<tr>"
	jHtml = jHtml + "				<td width=20% nowrap>"
	jHtml = jHtml + "					<input type=radio name=rdoPage onclick='frmRpt.hidPage.value=0'>無し"
	jHtml = jHtml + "				</td>"
	jHtml = jHtml + "				<td width=20% nowrap>"
	jHtml = jHtml + "					<input type=radio name=rdoPage onclick='frmRpt.hidPage.value=1'>n"
	jHtml = jHtml + "				</td>"
	jHtml = jHtml + "				<td width=20% nowrap>"
	jHtml = jHtml + "					<input type=radio name=rdoPage onclick='frmRpt.hidPage.value=2'>n/m"
	jHtml = jHtml + "				</td>"
	jHtml = jHtml + "				<td width=20% nowrap>&nbsp;</td>"
	jHtml = jHtml + "				<td width=20% nowrap>&nbsp;</td>"
	jHtml = jHtml + "			</tr>"
	jHtml = jHtml + "			</table>"
	jHtml = jHtml + "		</td>"
	jHtml = jHtml + "	</tr>"
	jHtml = jHtml + "	<tr>"
	jHtml = jHtml + "		<td nowrap class='cell_header'>出力日付</td>"
	jHtml = jHtml + "		<td class='cell_field'>"
	jHtml = jHtml + "			<table width=100%>"
	jHtml = jHtml + "			<tr>"
	jHtml = jHtml + "				<td width=20% nowrap>"
	jHtml = jHtml + "					<input type=radio name=rdoDate onclick='frmRpt.hidDate.value=0'>無し"
	jHtml = jHtml + "				</td>"
	jHtml = jHtml + "				<td width=20% nowrap>"
	jHtml = jHtml + "					<input type=radio name=rdoDate onclick='frmRpt.hidDate.value=1'>yyyy/mm/dd"
	jHtml = jHtml + "				</td>"
	jHtml = jHtml + "				<td width=20% nowrap>"
	jHtml = jHtml + "					<input type=radio name=rdoDate onclick='frmRpt.hidDate.value=2'>yy/mm/dd"
	jHtml = jHtml + "				</td>"
	jHtml = jHtml + "				<td width=20% nowrap>"
	jHtml = jHtml + "					<input type=radio name=rdoDate onclick='frmRpt.hidDate.value=3'>yyyy年mm月dd日"
	jHtml = jHtml + "				</td>"
	jHtml = jHtml + "				<td width=20% nowrap>"
	jHtml = jHtml + "					<input type=radio name=rdoDate onclick='frmRpt.hidDate.value=4'>yy年mm月dd日"
	jHtml = jHtml + "				</td>"
	jHtml = jHtml + "			</tr>"
	jHtml = jHtml + "			</table>"
	jHtml = jHtml + "		</td>"
	jHtml = jHtml + "	</tr>"
	jHtml = jHtml + "	<tr>"
	jHtml = jHtml + "		<td nowrap class='cell_header'>出力時間</td>"
	jHtml = jHtml + "		<td nowrap class='cell_field'>"
	jHtml = jHtml + "			<table width=100%>"
	jHtml = jHtml + "			<tr>"
	jHtml = jHtml + "				<td width=20% nowrap>"
	jHtml = jHtml + "					<input type=radio name=rdoTime onclick='frmRpt.hidTime.value=0'>無し"
	jHtml = jHtml + "				</td>"
	jHtml = jHtml + "				<td width=20% nowrap>"
	jHtml = jHtml + "					<input type=radio name=rdoTime onclick='frmRpt.hidTime.value=1'>hh24:mm"
	jHtml = jHtml + "				</td>"
	jHtml = jHtml + "				<td width=20% nowrap>"
	jHtml = jHtml + "					<input type=radio name=rdoTime onclick='frmRpt.hidTime.value=2'>AM/PM hh:mm"
	jHtml = jHtml + "				</td>"
	jHtml = jHtml + "				<td width=20% nowrap>&nbsp;</td>"
	jHtml = jHtml + "				<td width=20% nowrap>&nbsp;</td>"
	jHtml = jHtml + "			</tr>"
	jHtml = jHtml + "			</table>"
	jHtml = jHtml + "		</td>"
	jHtml = jHtml + "	</tr>"
	jHtml = jHtml + "	</table>"
	jHtml = jHtml + "</td>"
	jHtml = jHtml + "<td width=1% nowrap><img src='../../common_t/images/button/PdfSettei.gif' alt='設定' title='設定' onclick='csSetPdfCookie();cfClosePopup();' style='cursor:pointer;'></td>"
	jHtml = jHtml + "</tr>"
	jHtml = jHtml + "<tr>"
	jHtml = jHtml + "<td width=1% nowrap><img src='../../common_t/images/button/PdfClear.gif' alt='クリア' title='クリア' onclick='csGetPdfCookie();' style='cursor:pointer;'></td>"
	jHtml = jHtml + "</tr>"
	jHtml = jHtml + "<tr>"
	jHtml = jHtml + "<td width=1% nowrap><img src='../../common_t/images/button/PdfClose.gif' alt='閉じる' title='閉じる' onclick='cfClosePopup();' style='cursor:pointer;'></td>"
	jHtml = jHtml + "</tr>"
	jHtml = jHtml + "</table>"
	jHtml = jHtml + "<input type=hidden name=hidPage  value=''>"
	jHtml = jHtml + "<input type=hidden name=hidDate  value=''>"
	jHtml = jHtml + "<input type=hidden name=hidTime  value=''>"
	jHtml = jHtml + "<input type=hidden name=hidRev   value=''>"
	jHtml = jHtml + "</form>"
	/* html設定 */
	document.getElementById('divPDF').innerHTML = jHtml;
	/* html表示 */
	cfOpenPopup('divPDF');
}

//----- セッション・画面利用制御
/************************************************************************
 *  JS関数名    : csSessionCheck_Ajax
 *  機能概要    : Ajax用セッションタイムアウトチェック
 *  引数        : xText : Ajax呼出結果テキスト
 *  戻り値      : true:正常時、false:異常時
 *  備考        :
 ************************************************************************/
function csSessionCheck_Ajax(xText){
	if (xText != null && xText != undefined) {
		if (xText.indexOf("errormsg.asp?errorCd=0") >= 0) {
			top.window.location.href = "../../../food/common/errormsg.asp?errorCd=0";
			return false;
		}
		if (xText.indexOf("errormsg.asp?errorCd=4") >= 0) {
			top.window.location.href = "../../../food/common/errormsg.asp?errorCd=4";
			return false;
		}
	}
	return true;
}

//----- 画面制御
/************************************************************************
 *  JS関数名    : csSetCommandWidth
 *  機能概要    : コマンド部Widthの設定処理
 *  引数        : なし
 *  備考        :
 ************************************************************************/
function csSetCommandWidth(){
	var windoWidth = 0;
	var imageWidth = 0;

	//ｳｨﾝﾄﾞｳｻｲｽﾞ取得
	windoWidth = $(window).width();

	//ｺﾏﾝﾄﾞﾎﾞﾀﾝの横幅の和を取得
	$("div.divCommand .img_button").each(function(){
		if ($(this).css("display") != "none") {
			imageWidth += parseInt($(this).css("width").replace("px",""));
		}
	});

	if (imageWidth < (windoWidth - 40)) {
		// ウィンドウサイズに収まっている場合
		$("div.divCommand").width(windoWidth - 20);
	} else {
		// ウィンドウサイズより大きい場合
		$("div.divCommand").width(imageWidth + 100);
	}

}
/************************************************************************
 *  JS関数名    : csSetPositionAjaxWaitImage
 *  機能概要    : Ajax待機中画像の位置設定処理
 *  引数        : なし
 *  備考        : 共通処理用関数
 ************************************************************************/
function csSetPositionAjaxWaitImage(){
	var jWinWidth;
	var jWinHeight;
	var jImgWidth;
	var jImgHeight;
	var jWidth;
	var jHeight;
	//ｳｨﾝﾄﾞｳｻｲｽﾞ取得
	jWinWidth  = $(window).width();
	jWinHeight = $(window).height();

	//画像ｻｲｽﾞ取得
	jImgWidth  = $("#Ajax_divWait").width();
	jImgHeight = $("#Ajax_divWait").height();
	//位置の設定
	jWidth  = (jWinWidth - jImgWidth) / 2;
	jHeight = (jWinHeight - jImgHeight) / 2;
	//ｺﾏﾝﾄﾞ部のwidth設定
	$("#Ajax_divWait").css("left",jWidth);
	$("#Ajax_divWait").css("top",jHeight)
}
/************************************************************************
 *  JS関数名    : DelayExecute
 *  機能概要    : 共通セレクトボックスが読み込み完了してから処理を実行する
 *  引数        : jFunctionName : 関数呼び出しのJavaScript文字列
 *  備考        : ※実装に問題あり
 ************************************************************************/
function DelayExecute(jFunctionName){
	if ($("#hidDelayExecuteFunctionName").val()==""){
		$("#hidDelayExecuteFunctionName").val(jFunctionName);
		$("#hidDelayExecuteID").val(setInterval('DelayExecute("")',1));
		return;
	}
	if ($("#idKigyoSelector").prop("disabled")){
		return;
	}
	if ($("#idTenpoSelector").prop("disabled")){
		return;
	}
	if ($("#idBushoSelector").prop("disabled")){
		return;
	}
	if ($("#idChikuSelector").prop("disabled")){
		return;
	}
	if ($("#idGyotaiSelector").prop("disabled")){
		return;
	}
	if ($("#idMenuGroupSelector").prop("disabled")){
		return;
	}
	clearInterval($("#hidDelayExecuteID").val());
	setTimeout($("#hidDelayExecuteFunctionName").val(),1);
	$("#hidDelayExecuteFunctionName").val("");
	$("#hidDelayExecuteID").val("");
}

//----- 項目説明
/************************************************************************
 *  JS関数名    : cfShowDescription
 *  機能概要    : 項目説明の表示
 *  引数        : vObj   : 起動元の<span>オブジェクト
 *              : vKeyId : 項目説明識別用の文字列
 *  備考        :
 ************************************************************************/
function cfShowDescription(vObj, vKeyId) {
	cfShowDescriptionSub(vObj, vKeyId, false);
}
/************************************************************************
 *  JS関数名    : cfShowDescriptionSecond
 *  機能概要    : 項目説明の表示(二段目のレイヤ用)
 *  引数        : vObj   : 起動元の<span>オブジェクト
 *              : vKeyId : 項目説明識別用の文字列
 *  備考        :
 ************************************************************************/
function cfShowDescriptionSecond(vObj, vKeyId) {
	cfShowDescriptionSub(vObj, vKeyId, true);
}
/************************************************************************
 *  JS関数名    : cfShowDescriptionSub
 *  機能概要    : 項目説明の表示
 *  引数        : vObj      : 起動元の<span>オブジェクト
 *              : vKeyId    : 項目説明識別用の文字列
 *              : vIsSecond : 二段目のレイヤの場合true
 *  備考        : 共通関数内部用
 ************************************************************************/
function cfShowDescriptionSub(vObj, vKeyId, vIsSecond) {
	var xId = "divDescription_" + vKeyId + "_" + (vIsSecond ? 2 : 1);
	var $divDescription = $("#" + xId);
	if ($divDescription.length === 1) {
		cfShowDescriptionSub_Show(vObj, xId, vIsSecond);
		return;
	} else if ($divDescription.length > 1) {
		$divDescription.remove();
	}
	var xOptions = {
		  url		: "../../../food/common_t/vbs_html_description.asp"
		, cache		: false
		, data		: { strKeyId : vKeyId, strSecond : (vIsSecond ? "Second" : "") }
		, timeout	: 10000
		, type		: "POST"
	};
	if ($.fn.jquery === "1.5.1") {
		$.ajax(xOptions)
		.success(function(text) {
			cfShowDescriptionSub_Done(text, vObj, vKeyId, vIsSecond);
		})
		.error(function(text) {
			cfShowDescriptionSub_Fail(text, vObj, vKeyId, vIsSecond);
		});
	} else {
		$.ajax(xOptions)
		.done(function(text) {
			cfShowDescriptionSub_Done(text, vObj, vKeyId, vIsSecond);
		})
		.fail(function(text) {
			cfShowDescriptionSub_Fail(text, vObj, vKeyId, vIsSecond);
		});
	}
}
//コールバック関数
function cfShowDescriptionSub_Done(text, vObj, vKeyId, vIsSecond) {
	if (text === "") {
		return;
	}
	var xId = "divDescription_" + vKeyId + "_" + (vIsSecond ? 2 : 1);
	var xContent;
	if (vIsSecond) {
		xContent = "<div id='" + xId + "' class='PopupWrapperSecond divLayerBase'>" + text + "</div>";
	} else {
		xContent = "<div id='" + xId + "' class='PopupWrapper divLayerBase'>" + text + "</div>";
	}
	$("#idPopupBackgroundWrapper").after(xContent);
	cfShowDescriptionSub_Show(vObj, xId, vIsSecond);
}
function cfShowDescriptionSub_Fail(text, vObj, vKeyId, vIsSecond) {
	if (window.console) {
		window.console.log("KeyId=" + vKeyId);
		window.console.log(text);
	}
}
function cfShowDescriptionSub_Show(vObj, vId, vIsSecond) {
	var $divDescription = $("#" + vId);
	if ($divDescription.length !== 1) {
		return;
	}
	var xBounds = vObj.getBoundingClientRect();
	var xTop = (xBounds.top + $("body").scrollTop() - 10);
	var xLeft = ($(window).scrollLeft() + 20);
	if ($divDescription.children(".LayerHeight").size() === 1) {
		xTop = xTop - $divDescription.children(".LayerHeight").val();
		if (cfEqDeviceType(G_CON_DEVICE_TABLET)) {
			xTop = xTop - 40;
		}
	}
	if (vIsSecond) {
		cfOpenPopupSecond(vId, xTop, xLeft);
		$divDescription.find("img.PopupCloserSecond").click(cfClosePopupSecond);
	} else {
		cfOpenPopup(vId, xTop, xLeft);
		$divDescription.find("img.PopupCloser").click(cfClosePopup);
	}
	var xWidth = $divDescription.width();
	var xHeight = $divDescription.height();
	if (isFinite(xWidth) && isFinite(xHeight)) {
		$divDescription.css("top", "50%");
		$divDescription.css("left", "50%");
		$divDescription.css("margin-left", ($("body").scrollLeft() - (xWidth / 2)) + "px");
		$divDescription.css("margin-top", ($("body").scrollTop() - (xHeight / 2)) + "px");
	} else {
		var xLeftMinLimit = ($(window).scrollLeft() + 20);
		var xLeftMaxLimit = ($(window).scrollLeft() + $(window).width() - 20 - $divDescription.attr("offsetWidth"));
		var xNewLeft = xBounds.left + 5;
		if (xNewLeft < xLeftMinLimit) { xNewLeft = xLeftMinLimit }
		if (xNewLeft > xLeftMaxLimit) { xNewLeft = xLeftMaxLimit }
		$divDescription.css("left", xNewLeft + "px");
	}
}

//----- 変換操作
/************************************************************************
 *  JS関数名    : cfNullToDefault
 *  機能概要    : vValueがundefinedまたは""の場合にvDefaultを返却する
 *  引数        : vValue   : 元の値
 *              : vDefault : デフォルト値
 *  戻り値      : 元の値、またはデフォルト値
 *  備考        :
 ************************************************************************/
function cfNullToDefault(vValue, vDefault) {
	return (vValue == undefined || vValue == "") ? vDefault : vValue;
}
/************************************************************************
 *  JS関数名    : cfNumericToCommaString
 *  機能概要    : 数値→カンマ編集文字列
 *  引数        : vNum       : 数値
 *              : vShosuKeta : 小数部桁数
 *  戻り値      : カンマ編集文字列
 *  備考        : (例：-12,345.6789)非数値はNaN
 ************************************************************************/
function cfNumericToCommaString(vNum, vShosuKeta) {
	var xStr = "" + vNum;
	if (vShosuKeta != undefined && vShosuKeta != "") {
		if (vShosuKeta > 0) {
			xStr = "" + Math.round(vNum * Math.pow(10, vShosuKeta)) / Math.pow(10, vShosuKeta)
		}
	}
	var xIndex = xStr.indexOf(".");
	if (xIndex < 0) {
		xIndex = xStr.length;
	}
	var xResult = xStr.substring(xIndex, xStr.length);
	for (var xIdx = 0; xIdx < xIndex; xIdx++) {
		var xChar = xStr.substring(xIndex - 1 - xIdx, xIndex - 1 - xIdx + 1);
		if (xChar < "0" || xChar > "9") {
			xResult = xStr.substring(0, xIndex - xIdx) + xResult;
			break;
		}
		if (xIdx > 0 && xIdx % 3 == 0) {
			xResult = "," + xResult;
		}
		xResult = xChar + xResult;
	}
	if (vShosuKeta != undefined && vShosuKeta != "" && xResult != "NaN") {
		if (vShosuKeta > 0) {
			xIndex = xResult.indexOf(".");
			if (xIndex < 0) {
				xResult = xResult + ".";
				xIndex = xResult.indexOf(".");
			}
			for (var xIdx = 0; xIdx < vShosuKeta; xIdx++) {
				xResult = xResult + "0";
			}
			xResult = xResult.substring(0, xIndex + vShosuKeta + 1);
		}
	}
	return xResult;
}


//----- 文字列操作
/************************************************************************
 *  JS関数名    : cfRight
 *  機能概要    : Right関数
 *  引数        : vValue  : 文字列
 *              : vLength : 長さ
 *  戻り値      : 右端からの文字列
 *  備考        :
 ************************************************************************/
function cfRight(vValue, vLength){
	var jLength = vValue.length;
	return ( vValue.substring(jLength-vLength,jLength) );
}

//----- 日時操作(moment.jsの活用を推奨)
/************************************************************************
 *  JS関数名    : cfTimeAdd
 *  機能概要    : 時間の足し算処理
 *  引数        : vInterval : 'h'→時間 'n'→分 's'→秒
 *              : vNum      : 加算する値
 *              : vDate     : 日時
 *  戻り値      : 加算後のyyyy/MM/dd HH:mm:ss文字列
 *  備考        :
 ************************************************************************/
function cfTimeAdd(vInterval, vNum, vDate){
	var jBaseDate = new Date(vDate);
	var jBaseSec  = jBaseDate.getTime();
	var jAddSec = 0;
	switch (vInterval){
		case 'h':
			jAddSec = Number(vNum) * 60 * 60 * 1000;
			break;
		case 'n':
			jAddSec = Number(vNum) * 60 * 1000;
			break;
		case 's':
			jAddSec = Number(vNum) * 1000;
			break;
	}
	var jTargetSec = jBaseSec + jAddSec;
	jBaseDate.setTime(jTargetSec);

	var jYear   = jBaseDate.getFullYear();
	var jMonth  = jBaseDate.getMonth() + 1;
	var jDate   = jBaseDate.getDate();
	var jHour   = jBaseDate.getHours();
	var jMinute = jBaseDate.getMinutes();
	var jSecond = jBaseDate.getSeconds();
	var jReturn = jYear + '/' + cfRight('0' + jMonth, 2) + '/' + cfRight('0' + jDate, 2) + ' ' +
	              cfRight('0' + jHour, 2) + ':' + cfRight('0' + jMinute, 2) + ':' + cfRight('0' + jSecond, 2)
	return jReturn;
}
/************************************************************************
 *  JS関数名    : cfDateAdd
 *  機能概要    : 年月日の足し算処理
 *  引数        : vInterval : 'y'→年 'm'→月 'd'→日
 *              : vNum      : 加算する値
 *              : vDate     : 日時
 *  戻り値      : 加算後のyyyy/MM/dd HH:mm:ss文字列
 *  備考        :
 ************************************************************************/
function cfDateAdd(vInterval, vNum, vDate){
	var jBaseDate = new Date(vDate);
	var jBaseSec  = jBaseDate.getTime();
	var jAddSec = 0;
	switch (vInterval){
		case 'y':
			var jCompDate = new Date( jBaseDate.getFullYear(), jBaseDate.getMonth(), 1,
			                          jBaseDate.getHours(), jBaseDate.getMinutes(), jBaseDate.getSeconds() )
			jBaseDate = new Date( jBaseDate.getFullYear() + Number(vNum), jBaseDate.getMonth(), jBaseDate.getDate(),
			                      jBaseDate.getHours(), jBaseDate.getMinutes(), jBaseDate.getSeconds() );
			if (jBaseDate.getMonth() != jCompDate.getMonth()){
				jBaseDate.setDate( 1 );
				jBaseDate.setTime( jBaseDate.getTime() - (24 * 60 * 60 * 1000) );
			}
			break;
		case 'm':
			var jCompDate = new Date( jBaseDate.getFullYear(), jBaseDate.getMonth() + Number(vNum), 1,
			                          jBaseDate.getHours(), jBaseDate.getMinutes(), jBaseDate.getSeconds() )
			jBaseDate = new Date( jBaseDate.getFullYear(), jBaseDate.getMonth() + Number(vNum), jBaseDate.getDate(),
			                      jBaseDate.getHours(), jBaseDate.getMinutes(), jBaseDate.getSeconds() );
			if (jBaseDate.getMonth() != jCompDate.getMonth()){
				jBaseDate.setDate( 1 );
				jBaseDate.setTime( jBaseDate.getTime() - (24 * 60 * 60 * 1000) );
			}
			break;
		case 'd':
			jAddSec = Number(vNum) * 24 * 60 * 60 * 1000;
			var jTargetSec = jBaseSec + jAddSec;
			jBaseDate.setTime(jTargetSec);
			break;
	}

	var jYear   = jBaseDate.getFullYear();
	var jMonth  = jBaseDate.getMonth() + 1;
	var jDate   = jBaseDate.getDate();
	var jHour   = jBaseDate.getHours();
	var jMinute = jBaseDate.getMinutes();
	var jSecond = jBaseDate.getSeconds();
	var jReturn = jYear + '/' + cfRight('0' + jMonth, 2) + '/' + cfRight('0' + jDate, 2) + ' ' +
	              cfRight('0' + jHour, 2) + ':' + cfRight('0' + jMinute, 2) + ':' + cfRight('0' + jSecond, 2)
	return jReturn;
}
/************************************************************************
 *  JS関数名    : cfGetDayOfMonth
 *  機能概要    : 月の日数を返す
 *  引数        : vYear  : 年
 *              : vMonth : 月
 *  戻り値      : 月の日数
 *  備考        : moment.jsならばmoment().daysInMonth();
 ************************************************************************/
function cfGetDayOfMonth(vYear, vMonth) {
	var dt = new Date(vYear, vMonth, 0);
	return dt.getDate();
}

//----- 月度操作
/************************************************************************
 *  JS関数名    : cfGetGetudo
 *  機能概要    : 月度を返す
 *  引数        : vYear  : 年
 *              : vMonth : 月
 *              : vDay   : 日
 *              : vShime : 締日
 *              : vFlg   : 月度フラグ
 *  戻り値      : 月度
 *  備考        :
 ************************************************************************/
function cfGetGetudo(vYear, vMonth, vDay, vShime, vFlg) {
	vYear = vYear - 0;
	vMonth = vMonth - 0;
	vDay = vDay - 0;
	vShime = vShime - 0;
	vFlg = vFlg - 0;

	var xGetudo;
	if (vFlg == 1) {
		if (vDay <= vShime) {
			xGetudo = vYear + "/" + cfRight("0" + vMonth, 2);
		} else {
			if (vMonth < 12) {
				xGetudo = vYear + "/" + cfRight("0" + (vMonth + 1), 2);
			} else {
				xGetudo = (vYear + 1) + "/01";
			}
		}
	} else {
		if (vDay > vShime || vShime == 99) {
			xGetudo = vYear + "/" + cfRight("0" + vMonth, 2);
		} else {
			if (vMonth == 1) {
				xGetudo = (vYear - 1) + "/12";
			} else {
				xGetudo = vYear + "/" + cfRight("0" + (vMonth - 1), 2);
			}
		}
	}
	return xGetudo;
}
/************************************************************************
 *  JS関数名    : cfGetGetudoDate
 *  機能概要    : 月度開始日+終了日の取得
 *  引数        : vDate  : 年月日
 *              : vShime : 締日
 *              : vFlg   : 月度フラグ
 *  戻り値      : 月度開始日+終了日(YYYY/MM/DDYYYY/MM/DDの20文字)
 *  備考        :
 ************************************************************************/
function cfGetGetudoDate(vDate, vShime, vFlg) {
	var xTmpDate = new Date(vDate);
	var xFromDate;
	var xFromY;
	var xFromM;
	var xFromD;
	var xToDate;
	var xToY;
	var xToM;
	var xToD;
	if (vShime == 99) {
		xFromY = xTmpDate.getFullYear();
		xFromM = xTmpDate.getMonth() + 1;
		xFromD = 1;
		xToY = xTmpDate.getFullYear();
		xToM = xTmpDate.getMonth() + 1;
		xToD = cfGetDayOfMonth(xToY, xToM)
	} else {
		xTmpDate.setDate(vShime);
		xFromDate = xTmpDate;
		xToDate = xTmpDate;
		if (vFlg == 0) {
			xFromDate = new Date(cfDateAdd("d", 1, xFromDate));
			xToDate = new Date(cfDateAdd("m", 1, xToDate));
		} else {
			xFromDate = new Date(cfDateAdd("m", -1, xFromDate));
			xFromDate = new Date(cfDateAdd("d", 1, xFromDate));
		}
		xFromY = xFromDate.getFullYear();
		xFromM = xFromDate.getMonth() + 1;
		xFromD = xFromDate.getDate();
		xToY = xToDate.getFullYear();
		xToM = xToDate.getMonth() + 1;
		xToD = xToDate.getDate();
	}
	return xFromY + '/' + cfRight('0' + xFromM, 2) + '/' + cfRight('0' + xFromD, 2) + xToY + '/' + cfRight('0' + xToM, 2) + '/' + cfRight('0' + xToD, 2);
}
/************************************************************************
 *  JS関数名    : cfCreateDateObj
 *  機能概要    : prefixが統一された日付項目用の関数を得るための準備
 *  引数        : vIdPrefix    : プレフィックス
 *              : vName        : 日付項目の名称
 *              : vDefaultDate : 年月日初期値
 *              : vMinYear     : 年の最小値（省略時1900）
 *              : vMaxYear     : 年の最大値（省略時2999）
 *              : vTop         : カレンダーの垂直位置
 *              : vLeft        : カレンダーの水平位置
 *  戻り値      : 日付項目用の関数を扱うためのDateObj
 *  備考        : 年・月・日・曜日のプレフィックスがそれぞれ、
 *              : "_Y"・"_M"・"_D"・"_W"であること。
 ************************************************************************/
var cfCreateDateObj = function(vIdPrefix, vName, vDefaultDate, vMinYear, vMaxYear, vTop, vLeft) {
	if (typeof vIdPrefix != "string") {
		throw vIdPrefix + " is not a string";
	}
	var _Obj = {};
	_Obj.idPrefix = vIdPrefix;
	_Obj.name = "";
	_Obj.defaultValue = "";
	_Obj.minYear = "1900";
	_Obj.maxYear = "2999";
	_Obj.top = "100";
	_Obj.left = "100";
	_Obj.idYear = vIdPrefix + "_Y";
	_Obj.idMonth = vIdPrefix + "_M";
	_Obj.idDay = vIdPrefix + "_D";
	_Obj.idWeek = vIdPrefix + "_W";
	if (vName) {
		_Obj.name = vName;
	}
	if (vDefaultDate) {
		_Obj.defaultDate = vDefaultDate;
	}
	if (vMinYear) {
		_Obj.minYear = vMinYear;
	}
	if (vMaxYear) {
		_Obj.maxYear = vMaxYear;
	}
	if (vTop) {
		_Obj.top = vTop;
	}
	if (vLeft) {
		_Obj.left = vLeft;
	}
	/************************************************************************
	 *  JS関数名    : DateObj.setWeekName
	 *  機能概要    : 曜日の設定処理
	 *  引数        : なし
	 *  備考        :
	 ************************************************************************/
	_Obj.setWeekName = function () {
		cfSetWeekdayName_ById(_Obj.idYear,_Obj.idMonth,_Obj.idDay,_Obj.idWeek);
	};
	/************************************************************************
	 *  JS関数名    : DateObj.showCalendar
	 *  機能概要    : カレンダーの表示処理
	 *  引数        : なし
	 *  備考        :
	 ************************************************************************/
	_Obj.showCalendar = function () {
		csSetCalender(_Obj.idYear, _Obj.idMonth, _Obj.idDay, _Obj.name, _Obj.defaultDate, _Obj.setWeekName, _Obj.minYear, _Obj.maxYear, _Obj.top, _Obj.left)
	};
	return _Obj;
}

/************************************************************************
 *  JS関数名    : cfGetDateByKey
 *  機能概要    : prefixが統一された日付項目から日付型文字列を取得する
 *  引数        : vKey : プレフィックス
 *  戻り値      : yyyy/MM/dd文字列
 *  備考        : 通常の日付以外の形式になった場合空文字
 ************************************************************************/
var cfGetDateByKey = function(vKey) {
	var $y = $("#" + vKey + "_Y");
	var $m = $("#" + vKey + "_M");
	var $d = $("#" + vKey + "_D");
	var xDate = "";
	if ($y && $m && $d) {
		xDate = $y.val() + "/" + $m.val() + "/" + $d.val();
		if (xDate === "//" || xDate === "/99/99" || xDate === "9999/99/99") {
			xDate = "";
		}
	}
	return xDate;
}
/************************************************************************
 *  JS関数名    : cfCreateParameterObj
 *  機能概要    : 指定ID配下のフォームオブジェクトを連想配列で取得するための準備
 *  引数        : vId : ID
 *  戻り値      : パラメータ取得のためのParameterObj
 *  備考        : 引数省略時は空のParameterObjを返却する
 *              : 引数指定時は指定ID配下のフォームオブジェクト一覧を初期化する。
 ************************************************************************/
var cfCreateParameterObj = function(vId) {
	var xSelector = "";
	if (typeof vId == "string") {
		if (vId !== "") {
			xSelector = "#" + vId;
		}
	} else {
		if (typeof vId != "undefined") {
			throw vId + " is not a string";
		}
	}
	var _ParameterObj = {};
	var _getFormType = function(vFormObj) {
		var _type = "";
		switch (vFormObj.tagName.toLowerCase()) {
		case "select":
			_type = "select";
			break;
		case "textarea":
			_type = "textarea";
			break;
		case "input":
			switch (vFormObj.type.toLowerCase()) {
			case "text":
				_type = "text";
				break;
			case "hidden":
				_type = "hidden";
				break;
			case "checkbox":
				_type = "checkbox";
				break;
			case "radio":
				if (vFormObj.name) {
					_type = "radio";
					break;
				}
				break;
            case "file":
                _type = "file";
                break;
			case "password":
				_type = "password";
				break;
			}
			break;
		}
		if (_type !== "") {
			if (vFormObj.aspitdate || vFormObj.getAttribute("aspitdate")) {
				_type = "date";
			}
		}
		return _type;
	}

	//↓以下、公開関数定義↓
	/************************************************************************
	 *  JS関数名    : ParameterObj.initialize
	 *  機能概要    : 定義情報をクリアする
	 *  引数        : なし
	 *  備考        :
	 ************************************************************************/
	_ParameterObj.initialize = function() {
		_ParameterObj._keyList = [];
		_ParameterObj._formDefineMap = {};
		_ParameterObj._cookieDefineList = [];
		_ParameterObj._validatorDefineMap = {};
	}
	/************************************************************************
	 *  JS関数名    : ParameterObj.getValue
	 *  機能概要    : 定義ID配下の指定キーの値を取得する
	 *  引数        : vKey : キー（ラジオボタンはname、それ以外はid）
	 *  戻り値      : キーから取得された値
	 *  備考        : 不明なキーの場合undefinedを返却する
	 ************************************************************************/
	_ParameterObj.getValue = function(vKey) {
		var _type = _ParameterObj._formDefineMap[vKey];
		switch (_type) {
		case "select":
			var _value = $("#" + vKey).val();
			if (_value == null) {
				return "";
			} else {
				if (_value instanceof Array) {
					return _value.join(",");
				} else {
					return _value;
				}
			}
		case "textarea":
		case "text":
		case "password":
		case "hidden":
		case "file":
		    return afAjaxSearch_EscapeSJIS($("#" + vKey).val());
		case "checkbox":
			return $("#" + vKey).prop("checked") ? 1 : 0;
		case "radio":
			return $("input[name=" + vKey + "]:checked").val();
		case "date":
			return cfGetDateByKey(vKey);
		}
		return undefined;
	};
	/************************************************************************
	 *  JS関数名    : ParameterObj.getDataMap
	 *  機能概要    : 定義ID配下のフォームオブジェクトのDataMapを取得する
	 *  引数        : なし
	 *  戻り値      : DataMap（キー:フォームオブジェクトのidまたはname、値:対応する値）
	 *  備考        : Ajax送信用
	 ************************************************************************/
	_ParameterObj.getDataMap = function() {
		var _DataMap = {};
		var _length = _ParameterObj._keyList.length
		var $strLogName = $("#strLogName");
		if ($strLogName) {
			_DataMap["strLogName"] = afAjaxSearch_EscapeSJIS($strLogName.val());
		}
		for (var i = 0; i < _length; i++) {
			var _key = _ParameterObj._keyList[i];
			var _value = _ParameterObj.getValue(_key);
			if (_value !== undefined) {
				_DataMap[_key] = _value;
			}
		}
		return _DataMap;
	};
	/************************************************************************
	 *  JS関数名    : ParameterObj.saveCookie
	 *  機能概要    : 指定ID配下のフォームオブジェクトのクッキー保存を実施する
	 *  引数        : なし
	 *  備考        : 後述のaddCookieDefで定義したものに限る
	 ************************************************************************/
	_ParameterObj.saveCookie = function() {
		var _length = _ParameterObj._cookieDefineList.length
		for (var i = 0; i < _length; i++) {
			var _key = _ParameterObj._cookieDefineList[i];
			var _value = _ParameterObj.getValue(_key);
			if (_value !== undefined) {
				csSaveCookie(_key, _value);
			}
		}
	};
	/************************************************************************
	 *  JS関数名    : ParameterObj.addFormDefById
	 *  機能概要    : フォーム定義の追加
	 *  引数        : vId : フォーム要素のID
	 *  備考        : 手動追加用
	 ************************************************************************/
	_ParameterObj.addFormDefById = function(vId) {
		if (typeof vId == "string" && vId !== "") {
			var $obj = $("#" + vId);
			if ($obj) {
				_ParameterObj.addFormObj($obj.get(0));
			}
		}
	}
	/************************************************************************
	 *  JS関数名    : ParameterObj.addFormObj
	 *  機能概要    : フォーム定義の追加
	 *  引数        : vFormObj : フォーム要素オブジェクト
	 *  備考        : 手動追加用
	 ************************************************************************/
	_ParameterObj.addFormObj = function(vFormObj) {
		var _type = _getFormType(vFormObj);
		if (_type) {
			var _key = vFormObj.id;
			if (_type === "date") {
				_key = _key.substring(0, _key.length - 2);
			}
			if (_type === "radio") {
				_key = vFormObj.name;
			}
			if ($.inArray(_key, _ParameterObj._keyList) < 0) {
				_ParameterObj._keyList.push(_key);
			}
			_ParameterObj._formDefineMap[_key] = _type;
		}
	};
	/************************************************************************
	 *  JS関数名    : ParameterObj.removeFormDef
	 *  機能概要    : フォーム定義の削除
	 *  引数        : vKey : キー（ラジオボタンはname、それ以外はid）
	 *  備考        : 手動削除用
	 ************************************************************************/
	_ParameterObj.removeFormDef = function(vKey) {
		_ParameterObj._keyList.splice($.inArray(vKey, _ParameterObj._keyList), 1);
		delete _ParameterObj._formDefineMap[vKey];
	};
	/************************************************************************
	 *  JS関数名    : ParameterObj.removeFormObj
	 *  機能概要    : フォーム定義の削除
	 *  引数        : vFormObj : フォーム要素オブジェクト
	 *  備考        : 手動削除用
	 ************************************************************************/
	_ParameterObj.removeFormObj = function(vFormObj) {
		var _key = (_getFormType(vFormObj) === "radio") ? vFormObj.name : vFormObj.id;
		if (vFormObj.aspitdate || vFormObj.getAttribute("aspitdate")) {
			_key = _key.substring(0, _key.length - 2);
		}
		_ParameterObj.removeFormDef(_key);
	};
	/************************************************************************
	 *  JS関数名    : ParameterObj.addCookieDef
	 *  機能概要    : クッキー定義の追加
	 *  引数        : vKey : キー（ラジオボタンはname、それ以外はid）
	 *  備考        :
	 ************************************************************************/
	_ParameterObj.addCookieDef = function(vKey) {
		if (typeof vKey == "string") {
			if ($.inArray(vKey, _ParameterObj._cookieDefineList) < 0) {
				_ParameterObj._cookieDefineList.push(vKey);
			}
		}
	}
	/************************************************************************
	 *  JS関数名    : ParameterObj.removeCookieDef
	 *  機能概要    : クッキー定義の削除
	 *  引数        : vKey : キー（ラジオボタンはname、それ以外はid）
	 *  備考        :
	 ************************************************************************/
	_ParameterObj.removeCookieDef = function(vKey) {
		if (typeof vKey == "string") {
			if ($.inArray(vKey, _ParameterObj._cookieDefineList) < 0) {
				_ParameterObj._cookieDefineList.splice($.inArray(vKey, _ParameterObj._cookieDefineList), 1);
			}
		}
	}
	//↑関数定義ここまで↑

	//初期処理部
	_ParameterObj.initialize();
	if (xSelector !== "") {
		$(xSelector).find("input[id],textarea[id],select[id]").not("[aspitignore]").each(function() {
			_ParameterObj.addFormObj(this);
		});
	}
	return _ParameterObj;
};
var G_CON_CUSTOM_ERROR_KEYWORD = "__ASPIT_CUSTOM_ERROR__";

/************************************************************************
 *  JS関数名    : csAspitAjax
 *  機能概要    : jQuery.ajaxメソッドの代替処理（汎用）
 *  引数        : vParameterMap : 以下の要素を持つオブジェクト
 *              :   {name        : 処理名（省略可）
 *              :   ,timeoutmsec : タイムアウトミリ秒
 *              :   ,url         : リクエストを送信する先のURL
 *              :   ,data        : サーバに送信する値
 *              :   ,success     : 通信が成功したときの処理
 *              :   ,timeout     : 通信がタイムアウトエラー時の処理
 *              :   ,complete    : 通信が完了したときの処理（省略可）
 *              :   }
 *  備考        : jQueryの処理に以下の処理を追加
 *              : ・カスタムエラー画面受信時の処理
 *              : ・セッションタイムアウトのチェック処理
 *  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
 ************************************************************************/
function csAspitAjax(vParameterMap) {
	var xOptions = {
		 url  : vParameterMap.url
		,data : vParameterMap.data
		,type : (vParameterMap.type ? vParameterMap.type : "POST")
		,cache: false
	};
	if (vParameterMap.timeoutmsec) {
		xOptions["timeout"] = vParameterMap.timeoutmsec;
	}
	xOptions["success"] = (function(vName, vFunc) {
		return function(data, textStatus, jqXHR) {
			csConsoleLog(data, vName);
			if (data && data.indexOf(G_CON_CUSTOM_ERROR_KEYWORD) > -1) {
				//画面全体を受信したカスタムエラーページに置換
				$("body").empty().append(data);
				return;
			}
			vFunc(data, textStatus, jqXHR);
		};
	})(vParameterMap.name, vParameterMap.success);

	xOptions["error"] = (function(vName, vFunc) {
		return function(jqXHR, textStatus, errorThrown) {
			csConsoleLog(jqXHR, vName);
			csConsoleLog(errorThrown);
			if (jqXHR.responseText && jqXHR.responseText.indexOf(G_CON_CUSTOM_ERROR_KEYWORD) > -1) {
				//画面全体を受信したカスタムエラーページに置換
				$("body").empty().append(jqXHR.responseText);
				return;
			}
			if (vFunc)
				vFunc(jqXHR, textStatus, errorThrown);
		};
	})(vParameterMap.name, vParameterMap.timeout);

	xOptions["complete"] = (function(vFunc) {
		return function(jqXHR, textStatus) {
			csSessionCheck_Ajax(jqXHR.responseText);
			if (vFunc) {
				vFunc(jqXHR, textStatus);
			}
		};
	})(vParameterMap.complete);
	$.ajax(xOptions)
}

/************************************************************************
 *  JS関数名    : csAspitAjaxJSON
 *  機能概要    : jQuery.ajaxメソッドの代替処理（JSON利用）
 *  引数        : vParameterMap : 以下の要素を持つオブジェクト
 *              :   {name        : 処理名（省略可）
 *              :   ,timeoutmsec : タイムアウトミリ秒
 *              :   ,url         : リクエストを送信する先のURL
 *              :   ,data        : サーバに送信する値
 *              :   ,success     : 通信が成功したときの処理（第一引数がJSONオブジェクト）
 *              :   ,timeout     : 通信がタイムアウトエラー時の処理
 *              :   ,complete    : 通信が完了したときの処理（省略可）
 *              :   }
 *  備考        : jQueryの処理に以下の処理を追加
 *              : ・カスタムエラー画面受信時の処理
 *              : ・セッションタイムアウトのチェック処理
 *              : ・JSON文字列のパース
 *  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
 ************************************************************************/
function csAspitAjaxJSON(vParameterMap) {
	var xOptions = {
		 url  : vParameterMap.url
		,data : vParameterMap.data
		,type : (vParameterMap.type ? vParameterMap.type : "POST")
		,cache: false
	};
	if (vParameterMap.timeoutmsec) {
		xOptions["timeout"] = vParameterMap.timeoutmsec;
	}
	xOptions["success"] = (function(vName, vFuncSuccess, vFuncError) {
		return function(data, textStatus, jqXHR) {
			csConsoleLog(data, vName);
			if (data && data.indexOf(G_CON_CUSTOM_ERROR_KEYWORD) > -1) {
				//画面全体を受信したカスタムエラーページに置換
				$("body").empty().append(data);
				return;
			}
			var xJSON;
			try {
				xJSON = $.parseJSON(data);
			} catch (e) {
				asConsoleLog(e, vName);
				if (vFuncError) {
					vFuncError(jqXHR, textStatus, e);
				}
				return;
			}
			vFuncSuccess(xJSON, textStatus, jqXHR);
		};
	})(vParameterMap.name, vParameterMap.success, vParameterMap.timeout);

	xOptions["error"] = (function(vName, vFunc) {
		return function(jqXHR, textStatus, errorThrown) {
			csConsoleLog(jqXHR, vName);
			csConsoleLog(errorThrown);
			if (jqXHR.responseText && jqXHR.responseText.indexOf(G_CON_CUSTOM_ERROR_KEYWORD) > -1) {
				//画面全体を受信したカスタムエラーページに置換
				$("body").empty().append(jqXHR.responseText);
				return;
			}
			if (vFunc)
				vFunc(jqXHR, textStatus, errorThrown);
		};
	})(vParameterMap.name, vParameterMap.timeout);

	xOptions["complete"] = (function(vFunc) {
		return function(jqXHR, textStatus) {
			csSessionCheck_Ajax(jqXHR.responseText);
			if (vFunc) {
				vFunc(jqXHR, textStatus);
			}
		};
	})(vParameterMap.complete);
	$.ajax(xOptions)
}

/************************************************************************
 *  JS関数名    : csAspitLoad
 *  機能概要    : jQuery.loadメソッドの代替処理
 *  引数        : vParameterMap : 以下の要素を持つオブジェクト
 *              :   {selector    : 処理対象のセレクタ（例："#divMeisai"）
 *              :   ,name        : 処理名（省略可）
 *              :   ,timeoutmsec : タイムアウトミリ秒
 *              :   ,url         : リクエストを送信する先のURL
 *              :   ,data        : サーバに送信する値
 *              :   ,success     : 通信が成功したときの処理（第一引数が受信HTML文字列・省略可）
 *              :   ,timeout     : 通信がタイムアウトエラー時の処理
 *              :   ,complete    : 通信が完了したときの処理（省略可）
 *              :   }
 *  備考        : jQueryの処理に以下の処理を追加
 *              : ・カスタムエラー画面受信時の処理
 *              : ・セッションタイムアウトのチェック処理
 *              : ・JSON文字列のパース
 *  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
 ************************************************************************/
function csAspitLoad(vParameterMap) {
    var xFunc = (function(vName, vFuncSuccess, vFuncTimeout, vFuncComplete) {
		return function(responseText, textStatus, jqXHR) {
			if (!csSessionCheck_Ajax(responseText)) {return;}
			if (responseText && responseText.indexOf(G_CON_CUSTOM_ERROR_KEYWORD) > -1) {
				//画面全体を受信したカスタムエラーページに置換
				$("body").empty().append(responseText);
				return;
			}
			if (textStatus === "success") {
				vFuncSuccess(responseText, textStatus, jqXHR);
			} else {
				csConsoleLog(responseText, vName);
				if (vFuncTimeout) {
					vFuncTimeout(responseText, textStatus, jqXHR);
				}
			}
			if (vFuncComplete) {
				vFuncComplete(responseText, textStatus, jqXHR);
			}
		};
	})(vParameterMap.name, vParameterMap.success, vParameterMap.timeout, vParameterMap.complete);
	csConsoleLog(vParameterMap.data, vParameterMap.name);
	$.ajaxSetup({timeout:(vParameterMap.timeoutmsec ? vParameterMap.timeoutmsec : 0), type:"POST", cache: false});
	$(vParameterMap.selector).load
		( vParameterMap.url
		, vParameterMap.data
		, xFunc
		);
}
/*
'************************************************************************
'*  JS関数名    : csConsoleLog
'*  機能概要    : F12開発者ツールのコンソールにログを出力する
'*  引数        : vObj   : メッセージ
'*              : vTitle : タイトル(任意)
'*  備考        :
 *  更新履歴    : Rev 15.8.27  No.15_050 エラー検知、操作ログ取得 新規作成 by 吉村
'************************************************************************
*/
function csConsoleLog(vObj, vTitle) {
	if (window.console) {
		if (window.console.log) {
			var xTime = "[" + (+new Date()) + "]";
			if (vTitle) {
				window.console.log(xTime, vTitle, vObj);
			} else {
				window.console.log(xTime, vObj);
			}
		}
	}
}
/*
'************************************************************************
'*  JS関数名    : なし
'*  機能概要    : 画面上部に遷移する
'*  引数        : なし
'*  備考        :
 *  更新履歴    :
'************************************************************************
*/
//トップページボタン
$(function() {
  var topBtn = $('#page-top');
  topBtn.hide();
  $(window).scroll(function() {
    if ($(this).scrollTop() > 100) {
      topBtn.fadeIn();
    } else {
      topBtn.fadeOut();
    }
  });
  topBtn.click(function() {
    $('body,html').animate({
      scrollTop: 0
    }, 300);
    return false;
  });
});


/*
'************************************************************************
'*  JS関数名    : なし
'*  機能概要    : ASPITからのお知らせ投稿者選択モーダル
'*  引数        : なし
'*  備考        :
 *  更新履歴    :
'************************************************************************
*/

$(function(){
	$('select[name="selToukoutaishou"]').change(function(){
		var val = "#modal-postselect" + $(this).val();
		$('#postselect').attr('data-target', val);
	});
});

/*
'************************************************************************
'*  JS関数名    : なし
'*  機能概要    : アコーディオン部分のアイコン
'*  引数        : なし
'*  備考        :
 *  更新履歴    :
'************************************************************************
*/

$(function() {
	var $chdHeader = $(".Child-header");
	$($chdHeader.attr('href')).on('show.bs.collapse', function () {
		var elms=$chdHeader.children("span").children("img");
		elms[0].setAttribute("src","/" + CLIENT_PHP_BASE + "/img/Portal/common/閉じる(グレー).png")
		$chdHeader[0].setAttribute("aria-expanded", "true");
	});
	$($chdHeader.attr('href')).on('hide.bs.collapse', function () {
		var elms=$chdHeader.children("span").children("img");
		elms[0].setAttribute("src","/" + CLIENT_PHP_BASE + "/img/Portal/common/開く(グレー).png")
		$chdHeader[0].setAttribute("aria-expanded", "false");
	});

	var $accHeader = $(".Parent-header,.panel-heading");
	$accHeader.each(function() {
		var header = this;
		$($(this).attr('href')).on('show.bs.collapse', function () {
			if($(this).css('height') == '0px') {
				if($(header).find("span").find("glyphicon-minus").length > 0) {
					$(header).find("span").removeClass("glyphicon-plus")
						.addClass("glyphicon glyphicon-minus");
				}
				else {
					var elms=$(header).find("img");
					elms[0].setAttribute("src","/" + CLIENT_PHP_BASE + "/img/Portal/common/close_white.png")
				}
				$(header)[0].setAttribute("aria-expanded", "true");
			}
		});
		$($(this).attr('href')).on('hidden.bs.collapse', function () {
			if($(this).css('height') == '0px') {
				if($(header).find("span").find("glyphicon-minus").length > 0) {
					$(header).find("span").removeClass("glyphicon-minus")
						.addClass("glyphicon glyphicon-plus");
				}
				else {
					var elms=$(header).find("img");
					elms[0].setAttribute("src","/" + CLIENT_PHP_BASE + "/img/Portal/common/open.png")
				}
				$(header)[0].setAttribute("aria-expanded", "false");
			}
		});
	});
});
