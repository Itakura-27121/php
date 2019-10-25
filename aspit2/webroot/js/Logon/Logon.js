/*global logonForm: false */
/*global backForm: false */

/**
 * ログオンフォームの要素定義
 *
 * @typedef {Object} logonForm
 * @property {Object} KigyoCD
 * @property {Object} UserID
 * @property {Object} Password
 */

/**
 * 「ログオン」画面用JavaScriptファイル。
 *
 * このファイルの修正時はconfig\aspit-global-function.phpを更新すること！！
 *
 * @version Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version Rev 18.2.28  No.17_034 PHP共通処理 連打対応 by 吉村
 */

//----- グローバル変数
var waitFlag = false;

//----- グローバル初期処理


//----- 画面ロード時の初期処理
$(function () {
    if (!navigator.cookieEnabled) {
        //クッキー無効の場合、エラー表示
        $("#divCookieDisabled").removeClass("display-none");
        return;
    }
    //フォーム要素のキーボード処理
    $(document).on("keyup", "#divLogon input", function (keyboardEvent) {
        if (keyboardEvent.key === "Enter" || keyboardEvent.keyCode === 13) {
            onEnterAction(this);
        }
    });
    //画像ボタン押下時処理
    $(document).on("click", "#imgLogon", function () {
        logon();
    });
    $(document).on("click", "#imgBack", function () {
        backForm.submit();
    });

    //画像ボタンのロールオーバー処理
    var srcOfLogon_default = $("#imgLogon_default").attr("src");
    var srcOfLogon_hover = $("#imgLogon_hover").attr("src");
    var srcOfBack_default = $("#imgBack_default").attr("src");
    var srcOfBack_hover = $("#imgBack_hover").attr("src");
    $("#imgLogon").hover(function () {
        $(this).attr("src", srcOfLogon_hover);
    }, function () {
        $(this).attr("src", srcOfLogon_default);
    });
    $("#imgBack").hover(function () {
        $(this).attr("src", srcOfBack_hover);
    }, function () {
        $(this).attr("src", srcOfBack_default);
    });


    //ログオン用ブロック表示
    $("#divLogon").removeClass("display-none");

    if (logonForm.KigyoCD) {
        //フォーカス移動
        if (!logonForm.KigyoCD.value) {
            logonForm.KigyoCD.focus();
        } else if (!logonForm.UserID.value) {
            logonForm.UserID.focus();
        } else {
            logonForm.Password.focus();
        }
    }
});

/**
 * フォーム要素でのEnter押下時処理。
 *
 * @param vObj 該当のフォーム要素
 * @version Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 */
function onEnterAction(vObj) {
    switch (vObj.name) {
        case "KigyoCD":
            logonForm.UserID.focus();
            break;
        case "UserID":
            logonForm.Password.focus();
            break;
        case "Password":
            if (logonForm.KigyoCD.value && logonForm.UserID.value && logonForm.Password.value) {
                logon();
            } else {
                logonForm.KigyoCD.focus();
            }
            break;
    }
}

/**
 * ログオン処理。
 *
 * @version Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version Rev 18.2.28  No.17_034 PHP共通処理 連打対応 by 吉村
 */
function logon() {
    if (waitFlag) {
        return false;
    }
    waitFlag = true;
    //入力チェック
    if (!logonForm.KigyoCD.value) {
        alert("企業コードを入力してください。");
        logonForm.KigyoCD.focus();
        waitFlag = false;
        return;
    }
    if (/\D/.test(logonForm.KigyoCD.value)) {
        alert("企業コードは半角数字で入力してください。");
        logonForm.KigyoCD.focus();
        waitFlag = false;
        return;
    }
    if (!logonForm.UserID.value) {
        alert("会員様コードを入力してください。");
        logonForm.UserID.focus();
        waitFlag = false;
        return;
    }
    if (/[^0-9a-zA-Z_]+/.test(logonForm.UserID.value)) {
        alert("会員様コードは半角英数字で入力してください。");
        logonForm.UserID.focus();
        waitFlag = false;
        return;
    }
    if (!logonForm.Password.value) {
        alert("パスワードを入力してください。");
        logonForm.Password.focus();
        waitFlag = false;
        return;
    }
    //非推奨ブラウザ使用時に警告表示
    if ($("#supported").val() !== "1") {
        if (!confirm("お使いのブラウザ及びバージョンは動作保証のブラウザではありません。\n誤ったデータが作成され、正しく反映されない恐れがありますがよろしいですか？")) {
            waitFlag = false;
            return;
        }
    }
    window.setTimeout(function() {
        waitFlag = false;
    }, 5000);
    logonForm.submit();
}

var touch = 'ontouchstart' in document.documentElement
|| navigator.maxTouchPoints > 0
|| navigator.msMaxTouchPoints > 0;

if (touch) { // remove all :hover stylesheets
	try { // prevent exception on browsers not supporting DOM styleSheets properly
		for (var si in document.styleSheets) {
			var styleSheet = document.styleSheets[si];
			if (!styleSheet.rules) continue;

			for (var ri = styleSheet.rules.length - 1; ri >= 0; ri--) {
				if (!styleSheet.rules[ri].selectorText) continue;

				if (styleSheet.rules[ri].selectorText.match(':hover')) {
					styleSheet.deleteRule(ri);
				}
			}
		}
	} catch (ex) {}
}

