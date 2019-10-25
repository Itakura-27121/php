/************************************************************************
 *  ファイル名  : js_common_SingleKeyCookie.js
 *  機能概要    : 共通処理関数群
 *  備考        : このファイルの修正時はvbs_html.aspのcsIncludeCommonJavascriptHtmlHeaderを更新すること！！
 *  更新履歴    : このファイルでは記録しない
 ************************************************************************/

var G_CON_SEPARATOR_KEY         = "::";
var G_CON_SEPARATOR_VAL         = ",,";
var G_CON_COOKIE_SINGLEKEY      = "fixKey";

//----- クッキー
/************************************************************************
 *  JS関数名    : csSaveCookie
 *  機能概要    : クッキー保存
 *  引数        : vKey   : キー
 *              : vValue : 保存する値
 *  備考        : 
 ************************************************************************/
function csSaveCookie(vKey, vValue) {
    csSaveSingleKeyCookie(vKey, vValue);
}

/************************************************************************
 *  JS関数名    : csLoadCookie
 *  機能概要    : クッキー読込
 *  引数        : vKey   : キー
 *              : vDefault : デフォルト値
 *  戻り値      : クッキー読込んだ値、またはデフォルト値
 *  備考        : 
 ************************************************************************/
function csLoadCookieOriginal(vKey, vDefault) {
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

/************************************************************************
 *  JS関数名    : csLoadCookie
 *  機能概要    : クッキー読込
 *  引数        : vKey   : キー
 *              : vDefault : デフォルト値
 *  戻り値      : クッキー読込んだ値、またはデフォルト値
 *  備考        : 
 ************************************************************************/
function csLoadCookie(vKey, vDefault) {
    var xTmp = csLoadSingleKeyCookie(vKey, vDefault);
    return xTmp;
}

/************************************************************************
 *  JS関数名    : csSaveSingleKeyCookie
 *  機能概要    : １サイトごとに１keyにまとめてクッキーを保存
 *  引数        : vKey   : キー
 *              : vValue : 保存する値
 *  備考        : 
 ************************************************************************/
function csSaveSingleKeyCookie(vKey, vValue) {

    /* 固定キーをもとにCookie値取得 */
    var xCookieValSite = csLoadCookieOriginal(G_CON_COOKIE_SINGLEKEY, "");

    /* 取得したvalueを、画面が指定した個別のKeyごとに分割 */
    var xKeyAndValue = xCookieValSite.split(G_CON_SEPARATOR_VAL);
    var i;
    var xAllCookies = "";
    for (i = 0; i < xKeyAndValue.length; i++) {
        /* １つの「Key=Value」の組み合わせを、KeyとValueに分割 */
        var xtmpSplit = xKeyAndValue[i].split(G_CON_SEPARATOR_KEY);
        
        /* 指定したKeyと異なるものであれば、そのまま残す */
        if (xtmpSplit[0] != vKey && xtmpSplit[0] != "expires" && xtmpSplit[0] != "undefined" && xtmpSplit[0] != ""){
            xAllCookies += xtmpSplit[0] + G_CON_SEPARATOR_KEY + xtmpSplit[1] + G_CON_SEPARATOR_VAL;
        }
    }
    
    /* 指定したKeyは入れ直し */
    xAllCookies += vKey + G_CON_SEPARATOR_KEY + escape(vValue) + G_CON_SEPARATOR_VAL;
    
    /* 出来上がった文字列を固定Keyに紐づけてCookie作成 */
    xAllCookies = G_CON_COOKIE_SINGLEKEY + "=" + xAllCookies;

    /* 期限情報の付加 */
    var xTmp = xAllCookies + ";expires=Fri, 31-Dec-2030 23:59:59;";
    
    /* Cookie保存 */
    document.cookie=xTmp;
}
/************************************************************************
 *  JS関数名    : csLoadSingleKeyCookie
 *  機能概要    : １サイトごとに１keyにまとめたクッキーをばらして読込
 *  引数        : vKey   : キー
 *              : vDefault : デフォルト値
 *  戻り値      : クッキー読込んだ値、またはデフォルト値
 *  備考        : 
 ************************************************************************/
function csLoadSingleKeyCookie(vKey, vDefault) {

    /* 固定キーをもとにCookie値取得 */
    var xCookieValSite = csLoadCookieOriginal(G_CON_COOKIE_SINGLEKEY, "");

    /* 取得したvalueを、画面が指定した個別のKeyごとに分割 */
    var xKeyAndValue = xCookieValSite.split(G_CON_SEPARATOR_VAL);
    var i;
    var xReturnValue = "";
    for (i = 0; i < xKeyAndValue.length; i++) {
        /* １つの「Key=Value」の組み合わせを、KeyとValueに分割 */
        var xtmp = xKeyAndValue[i].split(G_CON_SEPARATOR_KEY);
        if (xtmp[0] == vKey){
            /* 一致したKeyがあればValueを取得 */
            xReturnValue += unescape(xtmp[1]);
        }
    }
    
    /* 結果返却 */
    if (xReturnValue == "" || xReturnValue == "undefined") {
        if (vDefault) {
            return vDefault;
        } else {
            return "";
        }
    } else {
        return xReturnValue;
    }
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
				csSaveSingleKeyCookie(_key, _value);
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
