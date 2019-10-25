/************************************************************************
 *  ファイル名  : js_input_number.js
 *  機能概要    : 数値入力用JavaScript
 *  備考        : 関数毎更新履歴は省略
 *  更新履歴    : Rev 15.3.6   新規作成 by 吉村
 *              : Rev 15.5.27  Enterボタン追加 by 安田
 ************************************************************************/


/****** 【設定方法】 ****************************************************
★jquery-1.11.0以降 or jquery-2.1.0以降が必要な為、Edge対応が前提です★

○ＨＴＭＬ
１．表示ラベルdivと値格納用Hiddenフィールドを用意。
<div id="lblAmount" class="numberArea" style="float:right; width:100px"></div>
<input type="hidden" id="intAmount" value="" />
※表示ラベルdivにはclassに"numberArea"を指定

○JavaScript
１．グローバル変数を用意。
var apInputNumber;

２．画面初期処理で数値入力用オブジェクト取得。
apInputNumber = new InputNumber();

３．表示ラベルdivを紐付。オプションで値格納用フィールド、整数部桁数、小数部桁数、マイナス可否、名称を指定。
apInputNumber.addInput("lblAmount", {"fieldId": "intAmount", "intlength":9, "declength":3, "AllowNegative":false, "name":"棚卸数量"});

４．表示ラベルdivの紐付を解除
apInputNumber.removeInput("lblAmount");

５．紐付を全て解除
apInputNumber.clearInput();

******* 【利用方法】 ****************************************************
１．紐付されている表示ラベルdivをタップすると、
    数値入力用レイヤが表示されます。
    "top"、"left"を指定すると、表示位置を調整できます。

２．数字ボタン・小数点ボタンを押下するとレイヤ上のラベルに反映されます。

３．小数点ボタンは１回しか押せません。

４．最大桁以上は入力できません。デフォルトでは12桁です。

５．+/-ボタンを押下するとプラスマイナスが切り替わります。

６．ｃボタンを押下するとクリアされます。

７．Enterボタンを押下すると表示ラベルdiv、値格納用フィールドに反映されます。

８．×ボタンを押下するとレイヤを閉じます。
    ※Enterボタン押下しない場合、入力は警告なく失われます
    "validate"で関数を指定すると、閉じる前に指定した関数を実行します。

******* 【オプション詳細】 **********************************************
 "fieldId"      : 値を反映させるフィールドのID。通常<input type="hidden">
 "intlength"    : 整数部桁数。省略時、最大値は後述の※参照。
 "declength"    : 小数部桁数。省略時0、最大値9。
 "AllowNegative": true:マイナス値可能、false:マイナス値不可
 "name"         : 数値入力用レイヤの上部に表示するラベル
 "top"          : 画面上部からの垂直方向表示位置。省略時は中央表示。
 "left"         : 画面左部からの水平方向表示位置。省略時は中央表示。
 "validate"     : 閉じる前に呼び出される関数を指定できる。関数以外は無効。
 
 ※:初期表示のフォントサイズ20ptでの数値文字列の最大長は12文字。
    入力可能な数値文字列の最大長は50文字。
    これは小数点やマイナス記号を含む。
    整数部桁数の省略時は、12-小数部桁数-小数点文字数-マイナス記号文字数。
    整数部桁数の最大値は、50-小数部桁数-小数点文字数-マイナス記号文字数。

*************************************************************************/

/************************************************************************
 *  JS関数名    : InputNumber
 *  機能概要    : 数値入力用オブジェクトのコンストラクタ
 *  引数        : 無し
 *  戻り値      : 数値入力用オブジェクト
 *  備考        : 「new」を使用して呼び出すこと。
 ************************************************************************/
function InputNumber() {
	this.inputMap = {};
	this.isFirstLayer = ($("#divInputNumber").attr("class").indexOf("PopupWrapperSecond",0) == -1);
	this.$display = $("#inputNumber_DisplayField");
	this.current = "";
	this.isPositive = true;
	this.hasDot = false;
	this.intLen = 1;
	this.decLen = 0;
	this.savedValue = ""
	/************************************************************************
	 *  JS関数名    : addInput
	 *  機能概要    : 表示ラベルdivを紐付する
	 *  引数        : vLabelId : 表示ラベルdivのID
	 *  	        : vOptions : オプション
	 *  備考        : 
	 ************************************************************************/
	this.addInput = function(vLabelId, vOptions) {
		if (!vLabelId) {
			return;
		}
		//オプションについて
		var xOptions = (vOptions ? vOptions : {});
		if (xOptions.declength) {
			xOptions.declength -= 0;
			if (xOptions.declength > 9) {
				xOptions.declength = 9;
			}
		} else {
			xOptions.declength = 0;
		}
		var xCount = 0;
		if (xOptions.declength > 0) {
			xCount += (xOptions.declength + 1);
		}
		if (xOptions.AllowNegative) {
			xCount += 1;
		}
		if (xOptions.intlength) {
			xOptions.intlength -= 0;
			if (xOptions.intlength > (50 - xCount)) {
				xOptions.intlength = (50 - xCount);
			}
		} else {
			xOptions.intlength = 12 - xCount;
		}
		if (!xOptions.name) {
			xOptions.name = "数値入力";
		}
		//紐付けを保持
		this.inputMap[vLabelId] = xOptions;
		// 表示ラベルdivの押下時、数値入力用レイヤを表示する
		$("#" + vLabelId).on("click", (function(vInputNumber) {
				return function() {
					vInputNumber.current = this.id;
					$(this).addClass("numberAreaCurrent");
					var xText = $(this).text();
					if (xText != "" && isFinite(xText)) {
						xText = xText - 0 + "";
						vInputNumber.setValue(xText);
					} else {
						vInputNumber.$display.css("fontSize", "20pt");
						vInputNumber.$display.text("0");
						vInputNumber.savedValue = ""
					}
					vInputNumber.resetStatus();
					$("#inputNumber_NameLabel").text(vInputNumber.inputMap[vInputNumber.current].name);
					$("#inputNumber_btnMinus").css("opacity", (vInputNumber.inputMap[vInputNumber.current].AllowNegative ? "1.0" : "0.4"));
					$("#inputNumber_btnDot").css("opacity", (vInputNumber.inputMap[vInputNumber.current].declength > 0 ? "1.0" : "0.4"));
					var xTop;
					var xLeft;
					if (vInputNumber.inputMap[vInputNumber.current].top) {
						xTop = vInputNumber.inputMap[vInputNumber.current].top;
					} else {
						xTop = 0;
					}
					if (vInputNumber.inputMap[vInputNumber.current].left) {
						xLeft = vInputNumber.inputMap[vInputNumber.current].left;
					} else {
						xLeft = 0;
					}
					if (vInputNumber.isFirstLayer) {
						cfOpenPopup("divInputNumber", xTop, xLeft);
					} else {
						cfOpenPopupSecond("divInputNumber", xTop, xLeft);
					}
					var $divInputNumber = $("#divInputNumber");
					var xCss = {};
					if (xTop == 0) {
						xCss["top"] = "50%";
						xCss["margin-top"] = ($("body").scrollTop() - ($divInputNumber.height() / 2)) + "px";
					}
					if (xLeft == 0) {
						xCss["left"] = "50%";
						xCss["margin-left"] = ($("body").scrollLeft() - ($divInputNumber.width() / 2)) + "px";
					}
					if (xCss) {
						$divInputNumber.css(xCss);
					}
					
					cfConfirmClosePopup = (function(vInputNumber){
						return function() {
							if (typeof vInputNumber.inputMap[vInputNumber.current].validate == "function") {
								if (!vInputNumber.inputMap[vInputNumber.current].validate()) {
									return false;
								}
							}
							$("#" + vInputNumber.current).removeClass("numberAreaCurrent");
							vInputNumber.current = "";
							cfConfirmClosePopup = function(){return true;};
							return true;
						}
					})(vInputNumber);
				};
			})(this)
		);
	}
	/************************************************************************
	 *  JS関数名    : removeInput
	 *  機能概要    : 表示ラベルdivの紐付を解除する
	 *  引数        : vLabelId : 表示ラベルdivのID
	 *  備考        : 
	 ************************************************************************/
	this.removeInput = function(vLabelId) {
		if (this.inputMap[vLabelId]) {
			$("#" + vLabelId).off("click");
			delete this.inputMap[vLabelId];
		}
	}
	/************************************************************************
	 *  JS関数名    : clearInput
	 *  機能概要    : 紐付を全て解除する
	 *  引数        : 無し
	 *  備考        : 
	 ************************************************************************/
	this.clearInput = function() {
		for (var xLabelId in this.inputMap) {
			$("#" + xLabelId).off("click");
		}
		this.inputMap = {};
	}
	/************************************************************************
	 *  JS関数名    : resetStatus
	 *  機能概要    : 内部用関数・状態値再セット処理
	 *  引数        : 無し
	 *  備考        : 
	 ************************************************************************/
	this.resetStatus = function() {
		var xText = this.$display.text();
		this.isPositive = (xText.charAt(0) != "-");
		this.hasDot = (xText.indexOf(".") > -1);
		if (!this.isPositive) {
			xText = xText.substring(1);
		}
		this.intLen = (this.hasDot ? xText.indexOf(".") : xText.length);
		this.decLen = (this.hasDot ? xText.length - xText.indexOf(".") - 1 : 0);
	}
	/************************************************************************
	 *  JS関数名    : setValue
	 *  機能概要    : 内部用関数・レイヤ上のラベルに値を設定する
	 *  引数        : vText : レイヤ上のラベルに設定するテキスト
	 *  備考        : 
	 ************************************************************************/
	this.setValue = function(vText) {
		var xLen = vText.length;
		var xFontSize;
		if (xLen > 17) {
			xFontSize = "10pt";
		} else if (xLen > 14) {
			xFontSize = "14pt";
		} else if (xLen > 12) {
			xFontSize = "17pt";
		} else {
			xFontSize = "20pt";
		}
		this.$display.css("fontSize", xFontSize);
		this.$display.text(vText);
		
		this.savedValue = vText
	}
	/************************************************************************
	 *  JS関数名    : reflectSavedValue
	 *  機能概要    : 内部用関数・保持している値を表示ラベル、値格納用フィールドに反映する
	 *  引数        : vText : 表示ラベル、値格納用フィールドに設定するテキスト
	 *  備考        : 
	 ************************************************************************/
	this.reflectSavedValue = function() {
		
		var xText = this.savedValue;
		
		if (xText != "") {
			xText = xText-0;
		}
		var $label = $("#" + this.current);
		if ($label) {
			$label.text(xText);
		}
		var $field = $("#" + this.inputMap[this.current].fieldId);
		if ($field) {
			$field.val(xText);
		}
	}
	
	/************************************************************************
	 *  以下、無名関数
	 ************************************************************************/
	//閉じるボタンの押下時
	$("#inputNumber_btnClose").on({
		"click": function() {
			if (this.isFirstLayer) {
				cfClosePopup();
			} else {
				cfClosePopupSecond();
			}
		}
	});
	//クリアボタンのタッチ時
	$("#inputNumber_btnClear").on({
		"touchstart": function() {
			$(this).addClass("numberButtonTouch");
		},
		"touchend": (function(vInputNumber) {
			return function() {
				$(this).removeClass("numberButtonTouch");
				vInputNumber.setValue("");
				vInputNumber.$display.text("0");
				vInputNumber.resetStatus();
			};
		})(this)
	});
	
	//Enterボタンのタッチ時
	$("#inputNumber_btnEnter").on({
		"click": (function(vInputNumber) {
			return function() {
				$(this).removeClass("numberButtonTouch");
				vInputNumber.reflectSavedValue();
			
				if (this.isFirstLayer) {
					cfClosePopup();
				} else {
					cfClosePopupSecond();
				}
			};
		})(this)
	});
	
	//数字ボタン・小数点ボタン・+/-ボタンのタッチ時
	$("#inputNumber_Panel div.numberButton, #inputNumber_btnNumber_0, #inputNumber_btnMinus").on({
		"touchstart": (function(vInputNumber) {
			return function() {
				var xVal = $(this).text();
				if (xVal == ".") {
					if (vInputNumber.inputMap[vInputNumber.current].declength > 0) {
						$(this).addClass("numberButtonTouch");
					}
				} else if (xVal == "＋/－") {
					if (vInputNumber.inputMap[vInputNumber.current].AllowNegative) {
						$(this).addClass("numberButtonTouch");
					}
				} else {
					$(this).addClass("numberButtonTouch");
				}
			};
		})(this),
		"touchend": (function(vInputNumber) {
			return function() {
				$(this).removeClass("numberButtonTouch");
				var xVal = $(this).text();
				var xNumberText = vInputNumber.$display.text();
				if (xVal == ".") {
					if (vInputNumber.inputMap[vInputNumber.current].declength > 0 && !vInputNumber.hasDot) {
						xNumberText = xNumberText + ".";
						vInputNumber.hasDot = true;
					}
				} else if (xVal == "＋/－") {
					if (vInputNumber.inputMap[vInputNumber.current].AllowNegative && xNumberText != "0") {
						if (vInputNumber.isPositive) {
							xNumberText = "-" + xNumberText;
						} else {
							xNumberText = xNumberText.substr(1);
						}
						vInputNumber.isPositive = !vInputNumber.isPositive;
					}
				} else {
					if (xNumberText == "0") {
						xNumberText = xVal;
					} else {
						if (vInputNumber.hasDot) {
							if (vInputNumber.decLen < vInputNumber.inputMap[vInputNumber.current].declength) {
								xNumberText = xNumberText + xVal;
								vInputNumber.decLen++;
							}
						} else {
							if (vInputNumber.intLen < vInputNumber.inputMap[vInputNumber.current].intlength) {
								xNumberText = xNumberText + xVal;
								vInputNumber.intLen++;
							}
						}
					}
				}
				vInputNumber.setValue(xNumberText);
			};
		})(this)
	});
}
