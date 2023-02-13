/*以下、グローバル変数定義 */
/*global formBackToMenu: false */
/*global formPortalTop: false */
/*global formSelectbox: false */
/*global formSearchLayer: false */
/*global formAspitFood: false */
/*global URL_ERROR: false */
/*global URL_DESCRIPTION: false */
/*global URL_SHOW_PDF: false */
/*global PROGRAMID: false */
/*global BASE_DATE: false */
/*global FC_MODE: false */
/*global TENPO_KUBUN: false */
/*global CLIENT_DEVICE_NUMBER: false */
/*global isDebug: false */
/*global Decimal: false */

/**
 * ページネーションフォームの要素定義
 *
 * @typedef {Object} paginatorForm
 * @property {int} page
 * @property {int} limit
 */

/**
 * moment.jsの警告対策
 *
 * @typedef {Object} MomentObj
 * @property {function} isValid  http://momentjs.com/docs/#/parsing/is-valid/
 * @property {function} year     http://momentjs.com/docs/#/get-set/year/
 * @property {function} month    http://momentjs.com/docs/#/get-set/month/
 * @property {function} date     http://momentjs.com/docs/#/get-set/date/
 * @property {function} day      http://momentjs.com/docs/#/get-set/day/
 * @property {function} add      http://momentjs.com/docs/#/manipulating/add/
 * @property {function} subtract http://momentjs.com/docs/#/manipulating/subtract/
 * @property {function} format   http://momentjs.com/docs/#/displaying/format/
 */

/**
 * Aspit業務基盤共通処理JavaScript関数群。
 *
 * このファイルの修正時はsrc\View\AspitFoodView.phpを更新すること！！
 * このファイルの一番最後に「画面ロード時の初期処理」があるので注意。
 *
 * @version 別ファイル参照
 */


//----- デバイス定数
var DEVICE_PC = 1; // jshint ignore:line
// noinspection JSUnusedGlobalSymbols
var DEVICE_FEATURE_PHONE = 2; // jshint ignore:line
var DEVICE_SMARTPHONE = 4; // jshint ignore:line
var DEVICE_TABLET = 8; // jshint ignore:line
// noinspection JSUnusedGlobalSymbols
var DEVICE_IOS = 16; // jshint ignore:line
var DEVICE_ANDROID = 32; // jshint ignore:line
// noinspection JSUnusedGlobalSymbols
var DEVICE_WINMOBILE = 64; // jshint ignore:line
// noinspection JSUnusedGlobalSymbols
var DEVICE_VX_100 = 128; // jshint ignore:line
// noinspection JSUnusedGlobalSymbols
var DEVICE_IPHONE = 20; // jshint ignore:line
// noinspection JSUnusedGlobalSymbols
var DEVICE_IPAD = 24; // jshint ignore:line
// noinspection JSUnusedGlobalSymbols
var DEVICE_ANDROID_PHONE = 36; // jshint ignore:line
// noinspection JSUnusedGlobalSymbols
var DEVICE_ANDROID_TABLET = 40; // jshint ignore:line
// noinspection JSUnusedGlobalSymbols
var DEVICE_ANDROID_VX_100 = 168; // jshint ignore:line

//----- 端数処理方法の定数
var HASU_SHORI_METHOD_FLOOR = 0;
var HASU_SHORI_METHOD_ROUND = 1;
var HASU_SHORI_METHOD_CEILING = 2;


//----- aspitグローバルオブジェクト
var aspit;

//----- グローバル初期処理
_.mixin(_.str.exports());
// moment.jsに日本語の曜日を設定
moment.lang("ja", {
    weekdays: ["日曜日", "月曜日", "火曜日", "水曜日", "木曜日", "金曜日", "土曜日"],
    weekdaysShort: ["日", "月", "火", "水", "木", "金", "土"]
});

//----- 上書き用関数にデフォルト実装をセット
if (typeof(afOnloadOnce) === "undefined") {
    /**
     * 画面個別の画面ロード時処理。
     *
     * 上書き用。
     * ボタン以外の画面個別処理紐づけなどの実装用。
     *
     * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
     */
    afOnloadOnce = function () {
        return true;
    };
}
if (typeof(asInitialize) === "undefined") {
    /**
     * 表示初期処理。
     *
     * 上書き用。
     * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
     */
    asInitialize = function () {
        aspit.closeLoadingWait();
    };
}
if (typeof(afConfirmForPageClosing) === "undefined") {
    /**
     * ページ移動前確認処理。
     *
     * 上書き用。
     *
     * @returns {boolean} ページ移動する場合true、false時は中断
     */
    afConfirmForPageClosing = function () {
        return true;
    };
}
if (typeof(afConfirmCloseLayer) === "undefined") {
    // noinspection JSUnusedLocalSymbols
    /**
     * レイヤを非表示にする前に呼び出される処理。
     *
     * 上書き用。
     *
     * @param vLayerLevel レイヤ階層値。１～３。
     * @returns {boolean} レイヤを非表示にする場合true、false時は中断
     */
    afConfirmCloseLayer = function (vLayerLevel) {
        return true;
    };
}

// ASPIT共通ライブラリの初期化（初回のみ実行・ココカラ）
if (typeof(window.Aspit) !== "undefined") {
} else {
    // Aspit オブジェクトのコンストラクタ（何もしない）
    var Aspit = function () {
        return this;
    };

    //ローカル変数（実質定数）
    var _COOKIE_NAME = "PORTAL_KEY=";
    //ローカル変数（カレンダー関連）
    var _DefaultYear, _DefaultMonth, _DefaultDay, _CurrentDateObj, _CurrentYear, _CurrentMonth;
    //ローカル変数（画面の上部にスクロール用）
    var _scrollBlockOffset = null;

    //ローカル関数
    /**
     * document.cookieを取得して、JSONオブジェクトにして返却する。
     *
     * @returns {{}} document.cookieのオブジェクト
     * @private
     */
    var _getCookieToJson = function () {
        var xText;
        var allCookies = document.cookie + ";";
        var position = allCookies.indexOf(_COOKIE_NAME);
        if (position !== -1) {
            var startIndex = position + _COOKIE_NAME.length;
            var endIndex = allCookies.indexOf(";", startIndex);
            xText = decodeURIComponent(allCookies.substring(startIndex, endIndex));
        }
        if (typeof xText !== "undefined") {
            try {
                return JSON.parse(xText);
            } catch (ignore) {
                return {};
            }
        } else {
            return {};
        }
    };

    // Aspit オブジェクトのプロパティ（デフォルト値）
    /**
     * 変換ルールのデフォルト値。
     * この値を書き換えることで、画面単位でデフォルト処理方法の書き換えが可能。
     * {"trim":true,                -- 先頭および末尾の連続する空白系文字を除去する。
     *  "removeQuote":true,         -- シングルクォート「'」、ダブルクォート「"」を除去する
     *  "removeComma":false,        -- カンマ「,」を除去しない
     *  "removeBracket":false,      -- 中括弧「{」、「}」を除去しない
     *  "removeFileSpecial":false,  -- ファイル名に使用不可の文字「\/:*?"<>|」を除去しない
     *  "removeSurrogatePair":true  -- サロゲートペア文字を除去する
     * }
     *
     * @type {Object}
     */
    Aspit.prototype.defaultConvertRule = {
        "trim": true,
        "removeQuote": true,
        "removeComma": false,
        "removeBracket": false,
        "removeFileSpecial": false,
        "removeSurrogatePair": true
    };
    /**
     * 検索レイヤ用
     * @type {Array}
     */
    Aspit.prototype.apiSearch = [];

    //----- 画面初期表示処理系
    /**
     * 共通系のイベント割り当て処理。
     *
     * aspit.bindAction()
     */
    Aspit.prototype.bindAction = function () {
        var $idScrollBlock = $("#idScrollBlock");

        //メニューに戻るの割り当て
        $(document).on("click", "#commandBackToMenu", function () {
            $("#commandBackToMenu").prop("disabled", true);
            //メニューに戻る（コマンドリスト）
            if (aspit.isFunction(afConfirmForPageClosing) && !afConfirmForPageClosing()) {
                return;
            }
            formBackToMenu.submit();
            window.setTimeout(function () {
                //100ミリ秒後にdisabledを解除
                $("#commandBackToMenu").prop("disabled", false);
            }, 100);
        });
        $(document).on("click", "#commandBackToTop", function () {
            $("#commandBackToTop").prop("disabled", true);
            //ＴＯＰに戻る（コマンドリスト）
            if (aspit.isFunction(afConfirmForPageClosing) && !afConfirmForPageClosing()) {
                return;
            }
            formPortalTop.submit();
            window.setTimeout(function () {
                //100ミリ秒後にdisabledを解除
                $("#commandBackToTop").prop("disabled", false);
            }, 100);
        });

        //項目説明レイヤの表示用
        $(document).on("click", ".description", function () {
            var xDescriptionId = $(this).find(".id").val();
            var $xLayerContainer = $("#" + xDescriptionId);
            if ($xLayerContainer.length === 0) {
                var xMergeData = [{"name": "descriptionId", "value": xDescriptionId}];
                var xData = aspit.getFormData(null, xMergeData, null);
                $.ajax({
                    url: URL_DESCRIPTION,
                    data: xData,
                    type: "POST",
                    timeout: 0,
                    cache: false,
                    dataType: "text",
                    success: function (data) {
                        aspit.log(data, "showDescription");
                        $("#layerDescriptions").append(data);
                        $xLayerContainer = $("#" + xDescriptionId);
                        aspit.openLayerByContainerAndBackground($xLayerContainer, $("#layerLevel3Background"));
                    },
                    error: function (jqXHR, textStatus, errorThrown) {
                        aspit.log(jqXHR, "showDescription");
                        aspit.log(errorThrown);
                        if (jqXHR.responseText && (isDebug || jqXHR.responseText.indexOf("__ASPIT_CUSTOM_ERROR__") > -1)) {
                            //画面全体を受信したページに置換
                            $("html").empty().append(jqXHR.responseText);
                        }
                    }
                });
            } else {
                if (!$xLayerContainer.hasClass("layer-description")) {
                    $xLayerContainer.addClass("layer-description");
                }
                aspit.openLayerByContainerAndBackground($xLayerContainer, $("#layerLevel3Background"));
            }
        });

        //レイヤ関連の処理紐づけ
        $(document).on("click", "#layerLevel1Background, .layer-closer-1", function () {
            aspit.closeLayer(1);
        });
        $(document).on("click", "#layerLevel2Background, .layer-closer-2", function () {
            aspit.closeLayer(2);
        });
        $(document).on("click", "#layerLevel3Background, .layer-closer-3, .layer-closer-description", function () {
            aspit.closeLayer(3);
        });

        //カレンダーレイヤ関連の処理紐づけ
        $("#layerCalender_actionClose").on("click", function () {
            aspit.closeLayer(_CurrentDateObj.layerLevel);
        });
        $("#layerCalender_actionCalendarPrevYear").on("click", function () {
            if ($(this).hasClass("calendar-button")) {
                aspit.startCalenderPagination("PrevYear");
            }
        });
        $("#layerCalender_actionCalendarNextYear").on("click", function () {
            if ($(this).hasClass("calendar-button")) {
                aspit.startCalenderPagination("NextYear");
            }
        });
        $("#layerCalender_actionCalendarPrevMonth").on("click", function () {
            if ($(this).hasClass("calendar-button")) {
                aspit.startCalenderPagination("PrevMonth");
            }
        });
        $("#layerCalender_actionCalendarNextMonth").on("click", function () {
            if ($(this).hasClass("calendar-button")) {
                aspit.startCalenderPagination("NextMonth");
            }
        });
        $("#layerCalender_actionReset").on("click", function () {
            aspit.startCalenderPagination("Reset");
        });
        $("#layerCalenderContainer").find("table.calendar-main>tbody>tr>td").on("click", function () {
            var xDate = $(this).find(".calendar-date").val();
            if (xDate) {
                aspit.choiceDate(xDate);
            }
        });

        //ウィンドウスクロールイベントに処理紐づけ
        // MEMO：コマンド部は当面固定する。
        var $commandAnchor = $("#commandAnchor");
        // var commandAnchorTop = $commandAnchor.offset().top;
        $("#contents1").scroll(function(evt) {
            var scrollTop = jQuery("#contents1").scrollTop();
            // if (scrollTop > commandAnchorTop) {
            //     $commandAnchor.addClass("fixed");
            // } else {
            //     $commandAnchor.removeClass("fixed");
            // }
            if (_scrollBlockOffset) {
                if (scrollTop <= 0) {
                    $idScrollBlock.hide();
                    _scrollBlockOffset = null;
                }
            } else {
                if (scrollTop > 0) {
                    _scrollBlockOffset = {
                        top: $(window).height() - $idScrollBlock.height() - 15,
                        left: $(window).width() - $idScrollBlock.width() - 20
                    };
                    $idScrollBlock.css(_scrollBlockOffset).show();
                }
            }
        });
        $("#contents2").scroll(function(evt) {
            var scrollTop = jQuery("#contents2").scrollTop();
            // if (scrollTop > commandAnchorTop) {
            //     $commandAnchor.addClass("fixed");
            // } else {
            //     $commandAnchor.removeClass("fixed");
            // }
            if (_scrollBlockOffset) {
                if (scrollTop <= 0) {
                    $idScrollBlock.hide();
                    _scrollBlockOffset = null;
                }
            } else {
                if (scrollTop > 0) {
                    _scrollBlockOffset = {
                        top: $(window).height() - $idScrollBlock.height() - 15,
                        left: $(window).width() - $idScrollBlock.width()
                    };
                    $idScrollBlock.css(_scrollBlockOffset).show();
                }
            }
        });
        $("#contents3").scroll(function(evt) {
            var scrollTop = jQuery("#contents3").scrollTop();
            // if (scrollTop > commandAnchorTop) {
            //     $commandAnchor.addClass("fixed");
            // } else {
            //     $commandAnchor.removeClass("fixed");
            // }
            if (_scrollBlockOffset) {
                if (scrollTop <= 0) {
                    $idScrollBlock.hide();
                    _scrollBlockOffset = null;
                }
            } else {
                if (scrollTop > 0) {
                    _scrollBlockOffset = {
                        top: $(window).height() - $idScrollBlock.height() - 15,
                        left: $(window).width() - $idScrollBlock.width()
                    };
                    $idScrollBlock.css(_scrollBlockOffset).show();
                }
            }
        });
        $("#Content").scroll(function(evt) {
            var scrollTop = jQuery("#Content").scrollTop();
            // if (scrollTop > commandAnchorTop) {
            //     $commandAnchor.addClass("fixed");
            // } else {
            //     $commandAnchor.removeClass("fixed");
            // }
            if (_scrollBlockOffset) {
                if (scrollTop <= 0) {
                    $idScrollBlock.hide();
                    _scrollBlockOffset = null;
                }
            } else {
                if (scrollTop > 0) {
                    _scrollBlockOffset = {
                        top: $(window).height() - $idScrollBlock.height() - 15,
                        left: $(window).width() - $idScrollBlock.width() - 15
                    };
                    $idScrollBlock.css(_scrollBlockOffset).show();
                }
            }
        });
        $(window).scroll(function () {
            var scrollTop = jQuery(window).scrollTop();
            // if (scrollTop > commandAnchorTop) {
            //     $commandAnchor.addClass("fixed");
            // } else {
            //     $commandAnchor.removeClass("fixed");
            // }
            if (_scrollBlockOffset) {
                if (scrollTop <= 0) {
                    $idScrollBlock.hide();
                    _scrollBlockOffset = null;
                }
            } else {
                if (scrollTop > 0) {
                    _scrollBlockOffset = {
                        top: window.innerHeight - $idScrollBlock.height() -15,
                        left: $(window).width() - $idScrollBlock.width() -15
                    };
                    $idScrollBlock.css(_scrollBlockOffset).show();
                }
            }
        });

        //ウィンドウリサイズイベントに処理紐づけ
        $(window).resize(function () {
            aspit.adjustScrollBlockPosition();
        });

        //スクロール用<div>押下時、一番上にスクロールさせる
        $idScrollBlock.on("click", function () {
            if($("#contents1").length){
                contents1.scrollTop = 0;
                contents1.scrollLeft = 0;
            }
            if($("#contents2").length){
                contents2.scrollTop = 0;
                contents2.scrollLeft = 0;
            }
            if($("#contents3").length){
                contents3.scrollTop = 0;
                contents3.scrollLeft = 0;
            }
            if($("#Content").length){
            	Content.scrollTop = 0;
            	Content.scrollLeft = 0;
            }
            $('body,html').scrollTop(0);
            $('body,html').scrollLeft(0);
        });
    };

    //----- アクション関連
    /**
     * 検索条件の表示切替処理。
     *
     * aspit.toggleSearchBlock()
     *
     * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
     */
    Aspit.prototype.toggleSearchBlock = function (vFlg) {
        aspit.toggleTargetBlock($("#criteriaArea, #requestAdditionContainer"), "検索条件", $("#actionToggleCriteriaText"), $("#actionToggleCriteriaSymbol"), vFlg);
        aspit.saveCookie('portal_search_is_show', $("#criteriaArea, #requestAdditionContainer").css("display") == "block" ? 1 : 0);
    };
    /**
     * ブロックの表示切替処理。
     *
     * aspit.toggleTargetBlock($target, buttonName, $buttonText, $buttonSymbol, vFlg)
     *
     * @param {object} $target
     * @param {string} buttonName    切替ボタン用の名称
     * @param {object} $buttonText   切替ボタンのテキスト部のjQueryオブジェクト
     * @param {object} $buttonSymbol 切替ボタンの「▲」「▼」部のjQueryオブジェクト
     * @param {*}      [vFlg]  true:表示する、false:非表示にする、それ以外(省略含む):切替
     */
    Aspit.prototype.toggleTargetBlock = function ($target, buttonName, $buttonText, $buttonSymbol, vFlg) {
        var xSwitch;
        if (typeof vFlg === "boolean") {
            xSwitch = vFlg;
        } else {
            xSwitch = ($target.css("display") !== "block");
        }
        //検索部の表示を切り替え
        $target.toggle(xSwitch);
        //ボタン部分を切り替え
        $buttonText.text(buttonName + (xSwitch ? "を閉じる" : "を開く"));
        $buttonSymbol.text(xSwitch ? "▲" : "▼");
    };

    //----- レイヤ等画面表示関連
    /**
     * 画面の上部にスクロールの位置調整。
     *
     * aspit.adjustScrollBlockPosition()
     */
    Aspit.prototype.adjustScrollBlockPosition = function () {
        var $idScrollBlock = $("#idScrollBlock");
        if (_scrollBlockOffset) {
            _scrollBlockOffset = {
                top: $(window).height() - $idScrollBlock.height(),
                left: $(window).width() - $idScrollBlock.width()
            };
            $idScrollBlock.css(_scrollBlockOffset);
        }
    };
    /**
     * 処理待ち画像を表示する。
     *
     * aspit.openLoadingWait()
     */
    Aspit.prototype.openLoadingWait = function () {
        $("#imageLoadingWait").show();
        $("#layerLoadingWaitBackground").show();
        aspit.resizeLoadingWait();
    };
    /**
     * 処理待ち画像を非表示にする。
     *
     * aspit.closeLoadingWait()
     */
    Aspit.prototype.closeLoadingWait = function () {
        $("#imageLoadingWait").hide();
        $("#layerLoadingWaitBackground").hide();
        aspit.adjustScrollBlockPosition();
    };
    /**
     * 処理待ち画像背景のサイズ設定処理。
     *
     * aspit.resizeLoadingWait()
     */
    Aspit.prototype.resizeLoadingWait = function () {
        $("#layerLoadingWaitBackground").width($(document).width()).height($(document).height());
    };
    /**
     * 指定階層レベルで標準レイヤを表示する。
     *
     * aspit.openLayer(vLayerLevel, vLayerTop, vLayerLeft)
     *
     * @param vLayerLevel レイヤ階層値。１～３。
     * @param vLayerTop   レイヤのTOP位置。省略可。
     * @param vLayerLeft  レイヤのLEFT位置。省略可。
     */
    Aspit.prototype.openLayer = function (vLayerLevel, vLayerTop, vLayerLeft) {
        switch (vLayerLevel - 0) {
            case 1:
                aspit.openLayerByContainerAndBackground($("#layerLevel1Container"), $("#layerLevel1Background"), vLayerTop, vLayerLeft);
                break;
            case 2:
                aspit.openLayerByContainerAndBackground($("#layerLevel2Container"), $("#layerLevel2Background"), vLayerTop, vLayerLeft);
                break;
            case 3:
                aspit.openLayerByContainerAndBackground($("#layerLevel3Container"), $("#layerLevel3Background"), vLayerTop, vLayerLeft);
                break;
            default:
                aspit.log("vLayerLevelが不正です＝[" + vLayerLevel + "]", "openLayer");
                return;
        }
    };
    /**
     * 指定階層レベルで指定IDをレイヤを表示する。
     *
     * aspit.openLayerById(vLayerWrapperId, vLayerLevel[, vLayerTop[, vLayerLeft]])
     *
     * @param {string} vLayerContainerId レイヤ用領域のID
     * @param {number} vLayerLevel       レイヤ階層値。１～３。
     * @param {number} [vLayerTop]       レイヤのTOP位置。省略可。
     * @param {number} [vLayerLeft]      レイヤのLEFT位置。省略可。
     */
    Aspit.prototype.openLayerById = function (vLayerContainerId, vLayerLevel, vLayerTop, vLayerLeft) {
        var $xLayerContainer = $("#" + vLayerContainerId);
        var $xLayerBackground;
        switch (vLayerLevel) {
            case 1:
                $xLayerContainer.removeClass("layer-container-2 layer-container-3").addClass("layer-container-1");
                $xLayerBackground = $("#layerLevel1Background");
                break;
            case 2:
                $xLayerContainer.removeClass("layer-container-1 layer-container-3").addClass("layer-container-2");
                $xLayerBackground = $("#layerLevel2Background");
                break;
            case 3:
                $xLayerContainer.removeClass("layer-container-1 layer-container-2").addClass("layer-container-3");
                $xLayerBackground = $("#layerLevel3Background");
                break;
            default:
                aspit.log("vLayerLevelが不正です＝[" + vLayerLevel + "]", "openLayer");
                return;
        }
        aspit.openLayerByContainerAndBackground($xLayerContainer, $xLayerBackground, vLayerTop, vLayerLeft);
    };
    /**
     * 指定レイヤ外枠＆レイヤ背景でレイヤを表示する（※内部処理）。
     *
     * aspit.openLayerByContainerAndBackground($vLayerContainer, $vLayerBackground[, vLayerTop[, vLayerLeft]])
     *
     * @param {object} $vLayerContainer  レイヤ外枠のjQueryオブジェクト。
     * @param {object} $vLayerBackground レイヤ背景のjQueryオブジェクト。
     * @param {number} [vLayerTop]       レイヤのTOP位置。省略可。
     * @param {number} [vLayerLeft]      レイヤのLEFT位置。省略可。
     */
    Aspit.prototype.openLayerByContainerAndBackground = function ($vLayerContainer, $vLayerBackground, vLayerTop, vLayerLeft) {
        // 縦位置指定
        aspit.adjustLayerVerticalPosition($vLayerContainer, vLayerTop);
        // 横位置指定
        aspit.adjustLayerHorizontalPosition($vLayerContainer, vLayerLeft);
        // 表示切替
        $vLayerContainer.show();
        $vLayerBackground.show();
        //画面サイズを設定
        aspit.resizeLayerBackground($vLayerBackground);
    };
    /**
     * 指定階層レベルのレイヤを非表示にする。
     *
     * aspit.closeLayer(vLayerLevel)
     *
     * @param {number} vLayerLevel レイヤ階層値。１～３。
     */
    Aspit.prototype.closeLayer = function (vLayerLevel) {
        if (aspit.isFunction(afConfirmCloseLayer) && !afConfirmCloseLayer(vLayerLevel)) {
            return;
        }
        // 階層レベル別パラメータの取得
        var $xLayerWrapper;
        var $xLayerBackground;
        switch (vLayerLevel) {
            case 1:
                $xLayerWrapper = $(".layer-container-1");
                $xLayerBackground = $("#layerLevel1Background");
                break;
            case 2:
                $xLayerWrapper = $(".layer-container-2");
                $xLayerBackground = $("#layerLevel2Background");
                break;
            case 3:
                $xLayerWrapper = $(".layer-container-3, .layer-description");
                $xLayerBackground = $("#layerLevel3Background");
                break;
            default:
                aspit.log("vLayerLevelが不正です＝[" + vLayerLevel + "]", "closeLayer");
                return;
        }
        $xLayerWrapper.hide();
        $xLayerBackground.removeAttr("style");
    };
    /**
     * レイヤの垂直位置調整処理（※内部処理）。
     *
     * aspit.adjustLayerVerticalPosition($vLayerContainer[, xLayerTop])
     *
     * @param {object} $vLayerContainer  レイヤ外枠のjQueryオブジェクト。
     * @param {number} [vLayerTop]       レイヤのTOP位置。省略可。
     */
    Aspit.prototype.adjustLayerVerticalPosition = function ($vLayerContainer, vLayerTop) {
        var $xPosition = jQuery(document);
        // 縦位置指定
        var xLayerTop = vLayerTop;
        if (xLayerTop || xLayerTop === 0) {
            $vLayerContainer.css("top", xLayerTop + "px");
        } else {
            xLayerTop = ($(window).height() - $vLayerContainer.height()) / 2;
            if (xLayerTop < 0) {
                xLayerTop = 10;
            }
            $vLayerContainer.css("top", $xPosition.scrollTop() + xLayerTop);
        }
    };
    /**
     * レイヤの水平位置調整処理（※内部処理）。
     *
     * aspit.adjustLayerHorizontalPosition($vLayerContainer[, vLayerLeft])
     *
     * @param {object} $vLayerContainer  レイヤ外枠のjQueryオブジェクト。
     * @param {number} [vLayerLeft]      レイヤのLEFT位置。省略可。
     */
    Aspit.prototype.adjustLayerHorizontalPosition = function ($vLayerContainer, vLayerLeft) {
        var $xPosition = jQuery(document);
        // 横位置指定
        var xLayerLeft = vLayerLeft;
        if (xLayerLeft || xLayerLeft === 0) {
            $vLayerContainer.css("left", xLayerLeft + "px");
        } else {
            xLayerLeft = ($(window).width() - $vLayerContainer.width()) / 2;
            if (xLayerLeft < 0) {
                xLayerLeft = 10;
            }
            $vLayerContainer.css("left", $xPosition.scrollLeft() + xLayerLeft);
        }
    };
    /**
     * 指定レイヤ背景のサイズ設定処理（※内部処理）。
     *
     * aspit.resizeLayerBackground($vLayerBackground)
     *
     * @param {object} $vLayerBackground レイヤ背景のjQueryオブジェクト。
     */
    Aspit.prototype.resizeLayerBackground = function ($vLayerBackground) {
        if (aspit.isPc() || aspit.isTablet()) {
            if (aspit.existScrollVertical()) {
                //縦スクロールあり
                $vLayerBackground.css("height", $(document).height());
            } else {
                //縦スクロール無し
                $vLayerBackground.css("height", "100%");
            }
            if (aspit.existScrollHorizontal()) {
                //横スクロールあり
                $vLayerBackground.css("width", $(document).width());
            } else {
                //横スクロール無し
                $vLayerBackground.css("width", "100%");
            }
        }
    };

    //----- クッキー処理
    /**
     * クッキー保存処理。
     *
     * aspit.saveCookie(vKey, vValue)
     * 内部的に固定のキー「KEY」で保存する。
     *
     * @param {string} vKey   キー
     * @param {*}      vValue 保存する値
     */
    Aspit.prototype.saveCookie = function (vKey, vValue) {
        var xJson = _getCookieToJson();
        xJson[vKey] = vValue;
        document.cookie = _COOKIE_NAME + encodeURIComponent(JSON.stringify(xJson)) + ";expires=Fri, 31-Dec-2030 23:59:59;path=/;";
    };
    /**
     * クッキー読込処理。
     *
     * aspit.loadCookie(vKey[, vDefault])
     * 内部的に固定のキー「KEY」で保存されている前提。
     *
     * @param {string} vKey       キー
     * @param {*}      [vDefault] デフォルト値
     * @returns {string} クッキーから読込んだ値、またはデフォルト値（vDefaultが未定義の場合、空文字）。
     */
    Aspit.prototype.loadCookie = function (vKey, vDefault) {
        var xJson = _getCookieToJson();
        if (typeof xJson[vKey] !== "undefined") {
            return xJson[vKey];
        } else {
            return ((typeof vDefault !== "undefined") ? vDefault : "");
        }
    };

    //----- 文字列関連ユーティリティ
    /**
     * 文字列の長さを、半角は1、全角は2としてカウントする。
     *
     * aspit.getStringCount(value)
     *
     * @param {string} value : カウント対象文字列。
     * @returns {number} カウント結果。
     */
    Aspit.prototype.getStringCount = function (value) {
        var count = 0;
        for (var idx = 0, length = value.length; idx < length; idx++) {
            var char = value.charCodeAt(idx);
            if ((char >= 0x0 && char < 0x81) || (char === 0xf8f0) || (char >= 0xff61 && char < 0xffa0) || (char >= 0xf8f1 && char < 0xf8f4)) {
                count += 1;
            } else {
                count += 2;
            }
        }
        return count;
    };
    /**
     * 数値文字列の情報を取得する。
     *
     * aspit.getNumericData(value)
     *
     * @param {string} value 数値文字列。数値妥当性検証は行われない。
     * @returns {{intDigit: number, decDigit: number, value: string}} 数値文字列の情報。
     */
    Aspit.prototype.getNumericData = function (value) {
        var sign = value.charAt(0);
        var absoluteValue;
        if (sign === "-") {
            absoluteValue = value.substr(1);
        } else if (sign === "+") {
            sign = "";
            absoluteValue = value.substr(1);
        } else {
            sign = "";
            absoluteValue = value;
        }
        var position = absoluteValue.indexOf(".");
        var intString, decString;
        if (position === -1) {
            intString = absoluteValue;
            decString = "";
        } else {
            intString = absoluteValue.substr(0, position);
            decString = absoluteValue.substr(position + 1);
            if (intString === "") {
                intString = "0";
            }
            absoluteValue = intString + "." + decString;
        }
        return {"intDigit": intString.length, "decDigit": decString.length, "value": sign + absoluteValue};
    };
    /**
     * 時刻文字列の情報を取得する。
     *
     * aspit.getTimeData(value)
     *
     * @param value 時刻文字列。時刻妥当性検証は行われない。
     * @returns {{hour: number, minute: number}} 時刻文字列の情報。
     */
    Aspit.prototype.getTimeData = function (value) {
        var hour = NaN;
        var minute = NaN;
        var position = value.indexOf(":");
        if (position === -1) {
            switch (value.length) {
                case 1:
                case 2:
                    hour = value - 0;
                    minute = 0;
                    break;
                case 3:
                    hour = value.substr(0, 1) - 0;
                    minute = value.substr(1, 2) - 0;
                    break;
                case 4:
                    hour = value.substr(0, 2) - 0;
                    minute = value.substr(2, 2) - 0;
                    break;
                default:
                    hour = NaN;
                    minute = NaN;
            }
        } else {
            var xArray = value.split(":");
            hour = xArray[0] - 0;
            minute = xArray[1] - 0;
        }
        return {"hour": hour, "minute": minute};
    };

    //----- 数値関連ユーティリティ
    // noinspection JSUnusedGlobalSymbols
    /**
     * 端数計算処理を行う。
     *
     * aspit.calculateHasuByDigit(value, digit, method)
     *
     * VB.NetのCalculateHasuByDigitに引数を合わせて実装。
     * 端数桁数の使い方例：
     * aspit.calculateHasuByDigit(123.4567, 0, HASU_SHORI_METHOD_FLOOR) = 123
     * aspit.calculateHasuByDigit(123.4567, 3, HASU_SHORI_METHOD_FLOOR) = 123.456
     * aspit.calculateHasuByDigit(123.4567, -2, HASU_SHORI_METHOD_FLOOR) = 100
     *
     * @param {number} value  計算対象数値
     * @param {number} digit  端数桁数（0:1の位まで有効、1:小数第1位まで有効、2:小数第2位まで有効…、-1:10の位まで有効、-2:100の位まで有効…）
     * @param {number} method 端数処理方法（0(Floor):切捨て、1(Round):四捨五入、2(Ceiling): 切上げ）
     * @returns {number} 端数処理結果
     */
    Aspit.prototype.calculateHasuByDigit = function (value, digit, method) {
        switch (method) {
            case HASU_SHORI_METHOD_FLOOR:
            case HASU_SHORI_METHOD_ROUND:
            case HASU_SHORI_METHOD_CEILING:
                //端数処理する
                break;
            default:
                //端数処理なし
                return value;
        }

        //丸め位置を第一小数に移動（decimal.js を使用）
        // noinspection JSClosureCompilerSyntax
        var xDecValue = new Decimal(value);
        var xTemp = 1;
        if (digit >= 0) {
            xTemp = Math.pow(10, digit);
            xDecValue = xDecValue.times(xTemp);
        } else {
            xTemp = Math.pow(10, 0 - digit);
            xDecValue = xDecValue.dividedBy(xTemp);
        }

        //丸めを実行
        switch (method) {
            case HASU_SHORI_METHOD_FLOOR:
                //０に向かって丸める
                Decimal.set({rounding: Decimal.ROUND_DOWN});
                break;
            case HASU_SHORI_METHOD_ROUND:
                //近い整数に丸める・等距離の場合０から離れるように丸める
                Decimal.set({rounding: Decimal.ROUND_HALF_UP});
                break;
            case HASU_SHORI_METHOD_CEILING:
                //０から離れるように丸める
                Decimal.set({rounding: Decimal.ROUND_UP});
                break;
        }
        xDecValue = xDecValue.round();


        //移動した丸め位置を元に戻す
        if (digit >= 0) {
            return xDecValue.dividedBy(xTemp).toNumber();
        } else {
            return xDecValue.times(xTemp).toNumber();
        }
    };
    /**
     * 数値→カンマ編集文字列
     *
     * aspit.numberFormat(value[, digit])
     *
     * @param {number} value   計算対象数値
     * @param {number} [digit] 小数部桁数（未指定時は整数）
     * @return {string} カンマ編集文字列（例：-12,345.6789・非数値の場合NaN）
     */
    Aspit.prototype.numberFormat = function (value, digit) {
        var xStr = "" + value;
        if (digit) {
            if (digit > 0) {
                xStr = "" + Math.round(value * Math.pow(10, digit)) / Math.pow(10, digit);
            }
        }
        var xIndexOfPoint = xStr.indexOf(".");
        if (xIndexOfPoint < 0) {
            xIndexOfPoint = xStr.length;
        }
        var xIdx;
        var xResult = xStr.substring(xIndexOfPoint, xStr.length);
        for (xIdx = 0; xIdx < xIndexOfPoint; xIdx++) {
            var xChar = xStr.substring(xIndexOfPoint - 1 - xIdx, xIndexOfPoint - 1 - xIdx + 1);
            if (xChar < "0" || xChar > "9") {
                xResult = xStr.substring(0, xIndexOfPoint - xIdx) + xResult;
                break;
            }
            if (xIdx > 0 && xIdx % 3 === 0) {
                xResult = "," + xResult;
            }
            xResult = xChar + xResult;
        }
        if (digit && xResult !== "NaN") {
            if (digit > 0) {
                xIndexOfPoint = xResult.indexOf(".");
                if (xIndexOfPoint < 0) {
                    xResult = xResult + ".";
                    xIndexOfPoint = xResult.indexOf(".");
                }
                for (xIdx = 0; xIdx < digit; xIdx++) {
                    xResult = xResult + "0";
                }
                xResult = xResult.substring(0, xIndexOfPoint + digit + 1);
            }
        }
        return xResult;
    };
    // noinspection JSUnusedGlobalSymbols

    /**
     * numberFormat()に追加で、小数部末尾の0を消す。
     *
     * 整数の場合小数点も消す。
     *
     * aspit.numberFormatTrimZero(value[, digit])
     *
     * @param {number} value   計算対象数値
     * @param {number} [digit] 小数部桁数（未指定時は整数）
     * @return {string} カンマ編集文字列（例：-12,345.6789・非数値の場合NaN）
     */
    Aspit.prototype.numberFormatTrimZero = function (value, digit) {
        return aspit.numberFormat(value, digit).replace(/\.?0+$/, "");
    };

    //----- 変換系ユーティリティ
    /**
     * 文字列「\n」を文字列「<br>」に変換する。
     *
     * aspit.lfToBr(value)
     *
     * @param {string} value : 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.lfToBr = function (value) {
        return value.replace(/\n/g, "<br>");
    };
    /**
     * 全角文字（の一部）を半角文字に変換する。
     *
     * aspit.zenkakuToHankaku(value)
     *
     * 変換対象は英数字と一部の記号（U+FF01～U+FF5E）。
     * カタカナは対象外。
     * 旧は"０１２３４５６７８９．－："だけが対象だった。
     *
     * @param {string} value : 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.zenkakuToHankaku = function (value) {
        //文字コードシフトで変換
        var xValue = value.replace(/[！-～]/g, function (vStr) {
            return String.fromCharCode(vStr.charCodeAt(0) - 0xFEE0);
        });
        //個別対応記号を変換
        var patternMapList = [
            {"pattern": /”/g, "replacement": "\""},
            {"pattern": /’/g, "replacement": "'"},
            {"pattern": /‘/g, "replacement": "`"},
            {"pattern": /￥/g, "replacement": "\\"},
            {"pattern": /　/g, "replacement": " "},
            {"pattern": /〜/g, "replacement": "~"}
        ];
        for (var xIdx = 0; xIdx < patternMapList.length; xIdx++) {
            xValue = xValue.replace(patternMapList[xIdx].pattern, patternMapList[xIdx].replacement);
        }
        return xValue;
    };
    /**
     * 先頭および末尾の連続する「半角空白・タブ文字・全角空白」を除去する。
     *
     * aspit.trim(value)
     *
     * @param {string} value : 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.trim = function (value) {
        return value.replace(/^[\s　]+|[\s　]+$/g, "");
    };
    /**
     * シングルクォート「'」、ダブルクォート「"」を除去する。
     *
     * aspit.removeQuote(value)
     *
     * @param {string} value : 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.removeQuote = function (value) {
        return value.replace(/['"]/g, "");//'
    };
    /**
     * カンマ「,」を除去する。
     *
     * aspit.removeComma(value)
     *
     * @param {string} value : 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.removeComma = function (value) {
        return value.replace(/[,]/g, "");
    };
    /**
     * 中括弧「{」、「}」を除去する。
     *
     * aspit.removeBracket(value)
     *
     * @param {string} value : 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.removeBracket = function (value) {
        return value.replace(/[{}]/g, "");
    };
    /**
     * ファイル名に使用不可の文字「\/:*?"<>|」を除去する。
     *
     * aspit.removeFileSpecial(value)
     *
     * @param {string} value : 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.removeFileSpecial = function (value) {
        return value.replace(/[\\/:*?"<>|]/g, "");//"
    };
    /**
     * サロゲートペア文字を除去する。
     *
     * aspit.removeSurrogatePair(value)
     *
     * @param {string} value : 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.removeSurrogatePair = function (value) {
        var result = "";
        for (var idx = 0; idx < value.length; idx++) {
            var xCharCode1 = value.charCodeAt(idx);
            var xCharCode2 = 0;
            if (idx < value.length - 1) {
                xCharCode2 = value.charCodeAt(idx + 1);
            }
            if (xCharCode1 > 256) {
                if (aspit.isSurrogatePairCharacter(xCharCode1, xCharCode2)) {
                    idx++;
                    continue;
                }
            }
            result += String.fromCharCode(xCharCode1);
        }
        return result;
    };
    /**
     * ruleに基づいた変換処理。
     *
     * aspit.convertByRule(value[, rule])
     *
     * @param {string} value  : 変換元文字列。
     * @param {object} [rule] : 変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {string} 変換後のvalue。
     */
    Aspit.prototype.convertByRule = function (value, rule) {
        if (!rule) {
            rule = {};
        }
        var trim = ("trim" in rule) ? rule["trim"] : aspit.defaultConvertRule["trim"];
        var removeQuote = ("removeQuote" in rule) ? rule["removeQuote"] : aspit.defaultConvertRule["removeQuote"];
        var removeComma = ("removeComma" in rule) ? rule["removeComma"] : aspit.defaultConvertRule["removeComma"];
        var removeBracket = ("removeBracket" in rule) ? rule["removeBracket"] : aspit.defaultConvertRule["removeBracket"];
        var removeFileSpecial = ("removeFileSpecial" in rule) ? rule["removeFileSpecial"] : aspit.defaultConvertRule["removeFileSpecial"];
        var removeSurrogatePair = ("removeSurrogatePair" in rule) ? rule["removeSurrogatePair"] : aspit.defaultConvertRule["removeSurrogatePair"];
        if (removeQuote) {
            value = aspit.removeQuote(value);
        }
        if (removeComma) {
            value = aspit.removeComma(value);
        }
        if (removeBracket) {
            value = aspit.removeBracket(value);
        }
        if (removeFileSpecial) {
            value = aspit.removeFileSpecial(value);
        }
        if (removeSurrogatePair) {
            value = aspit.removeSurrogatePair(value);
        }
        if (trim) {
            value = aspit.trim(value);
        }
        return value;
    };

    //----- 判断系ユーティリティ
    /**
     * 入力有無判定。
     *
     * aspit.notEmpty(value[, rule])
     *
     * @param {string} value  : 判定対象文字列。
     * @param {object} [rule] : 変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.notEmpty = function (value, rule) {
        value = aspit.convertByRule(value, rule);
        return (value !== "");
    };
    /**
     * コード判定（整数・数字以外不可）。
     *
     * aspit.isValidNumericCode(value)
     *
     * @param {string} value : 判定対象文字列。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidNumericCode = function (value) {
        value = value.replace(/^0+/, "");
        if (value === "") {
            return true;
        }
        if (/[^0-9]+/.test(value)) {
            //「0-9の数字」以外の文字列が含まれていたらＮＧ
            return false;
        }
        //OK
        return true;
    };
    /**
     * 食材コード判定（英数字と一部の記号）。
     *
     * aspit.isValidStringCode(value)
     *
     * @param {string} value : 判定対象文字列。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidStringCode = function (value) {
        if (/[^A-Za-z0-9.\-+_@<>\/#$%&()=*]+/.test(value)) {
            //「英数字と.-+_@<>/#$%&()=*」以外の文字列が含まれていたらＮＧ
            return false;
        }
        //OK
        return true;
    };
    /**
     * ファイル名文字列判定。
     *
     * aspit.isValidFileName(value)
     *
     * @param {string} value : 判定対象文字列。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidFileName = function (value) {
        value = aspit.removeFileSpecial(value);
        if (jQuery.inArray(value.toUpperCase(), ["CON", "PRN", "AUX", "NUL", "COM1", "COM2", "COM3", "COM4", "COM5", "COM6", "COM7", "COM8", "COM9", "LPT1", "LPT2", "LPT3", "LPT4", "LPT5", "LPT6", "LPT7", "LPT8", "LPT9"]) >= 0) {
            //ファイルに使えない名前の場合ＮＧ
            return false;
        }
        //OK
        return true;
    };
    /**
     * メールアドレス文字列判定。
     *
     * aspit.isValidMailAddress(value)
     *
     * @param {string} value : 判定対象文字列。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidMailAddress = function (value) {
        value = aspit.trim(value);
        if (value === "") {
            return true;
        }
        if (!/.+@.+\..+/i.test(value)) {
            //"xxx@xxx.xxx"形式でない場合ＮＧ
            return false;
        }
        //OK
        return true;
    };
    /**
     * 半角文字列判定。
     *
     * aspit.isValidHankaku(value)
     *
     * @param {string} value : 判定対象文字列。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidHankaku = function (value) {
        if (/[^\x20-\x7E｡-ﾟ]+/.test(value)) {
            //「0x20～0x7E(英数字記号)と｡～ﾟ(半角カナ＆『｡｢｣､･ﾞﾟ』)」以外の文字列が含まれていたらＮＧ
            return false;
        }
        //OK
        return true;
    };
    /**
     * 文字列の最大長チェック。
     *
     * aspit.isValidMaxLength(value, maxLength)
     *
     * @param {string} value     : 判定対象文字列。
     * @param {number} maxLength : 最大長（※全角文字を2文字で数える）。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidMaxLength = function (value, maxLength) {
        return (aspit.getStringCount(value) <= maxLength);
    };
    /**
     * 数値判定。
     *
     * aspit.isValidNumeric(value)
     *
     * @param {string} value : 判定対象文字列。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidNumeric = function (value) {
        value = aspit.trim(value);
        if (value === "") {
            return true;
        }
        if (/^[+-].+/.test(value)) {
            //先頭に符号が含まれていた場合取り除く
            value = value.substr(1);
        }
        var matchOfPoint = value.match(/\./g);
        if (!matchOfPoint) {
            if (/[^0-9]+/.test(value)) {
                //「0-9の数字」以外の文字列が含まれていたらＮＧ
                return false;
            }
        } else if (matchOfPoint.length === 1) {
            if (/[^0-9.]+/.test(value)) {
                //「0-9の数字と小数点」以外の文字列が含まれていたらＮＧ
                return false;
            }
            if (!/[0-9]+\.[0-9]+/.test(value)) {
                //「0-9の数字」「小数点」「0-9の数字」のパターンでないならＮＧ
                return false;
            }
        } else {
            //小数点が２つ以上あったらＮＧ
            return false;
        }
        //OK
        return true;
    };
    /**
     * 日付判定。
     *
     * aspit.isValidDate(year, month, day)
     *
     * @param {string}  year        : 判定対象文字列・年。
     * @param {string}  month       : 判定対象文字列・月。
     * @param {string}  day         : 判定対象文字列・日。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidDate = function (year, month, day) {
        if (year === "" && month === "" && day === "") {
            return true;
        }
        if (year === "" || month === "" || day === "") {
            return false;
        }
        if (year == undefined || month == undefined || day == undefined) {
            return false;
        }
        if (!moment([year - 0, month - 1, day - 0]).isValid()) {
            return false;
        }
        //OK
        return true;
    };
    /**
     * 時刻判定。
     *
     * aspit.isValidTime(value)
     *
     * @param {string}  value     : 判定対象文字列。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidTime = function (value) {
        value = aspit.trim(value);
        if (value === "") {
            return true;
        }
        var timeData = aspit.getTimeData(value);
        if (!isFinite(timeData["hour"]) || timeData["hour"] < 0 || timeData["hour"] > 23) {
            return false;
        }
        if (!isFinite(timeData["minute"]) || timeData["minute"] < 0 || timeData["minute"] > 59) {
            return false;
        }
        //OK
        return true;
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたセレクトボックスが選択済みであるかどうか調べる。
     *
     * aspit.isSelected($target[, ngList])
     *
     * @param {object} $target  : 判定対象のセレクトボックス要素。
     * @param {array}  [ngList] : 未選択扱いとする値の配列。省略時は["0"]。
     * @returns {boolean} 選択済みの場合true
     */
    Aspit.prototype.isSelected = function ($target, ngList) {
        if ($target.children().length === 0) {
            return false;
        }
        if ($target.find(":selected").length === 0) {
            return false;
        }
        if (ngList !== []) {
            if (!ngList) {
                ngList = ["0"];
            }
            if (jQuery.isArray(ngList)) {
                if ($target.prop("multiple")) {
                    var list = $target.val();
                    for (var idx = 0; idx < list.length; idx++) {
                        if (jQuery.inArray(list[idx], ngList) >= 0) {
                            return false;
                        }
                    }
                } else {
                    if (jQuery.inArray($target.val(), ngList) >= 0) {
                        return false;
                    }
                }
            }
        }
        //OK
        return true;
    };
    /**
     * 指定された文字コードの組みがサロゲートペア文字であるか否か調べる。
     *
     * aspit.isSurrogatePairCharacter(vCharCode1, vCharCode2)
     *
     * @param {number} vCharCode1 文字コード1
     * @param {number} vCharCode2 文字コード2
     * @returns {boolean} サロゲートペア文字の場合true
     */
    Aspit.prototype.isSurrogatePairCharacter = function (vCharCode1, vCharCode2) {
        // 上位サロゲート「0xD800～0xDBFF」・ 下位サロゲート「0xDC00～0xDFFF」
        return (vCharCode1 >= 0xD800 && vCharCode1 <= 0xDBFF && (vCharCode2 >= 0xDC00 && vCharCode2 <= 0xDFFF));
    };
    /**
     * 引数に指定されたオブジェクトが関数かどうか調べる。
     *
     * aspit.isFunction()
     *
     * @param vObj 判断対象のオブジェクト
     * @returns {boolean} vObjが関数の場合true
     */
    Aspit.prototype.isFunction = function (vObj) {
        return (typeof(vObj) === "function");
    };
    /**
     * デバイス判定（aspit.eqDeviceType(DEVICE_PC)の省略形）。
     *
     * aspit.isPc()
     *
     * @returns {boolean} PCの場合true
     */
    Aspit.prototype.isPc = function () {
        return aspit.eqDeviceType(DEVICE_PC);
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * デバイス判定（aspit.eqDeviceType(DEVICE_SMARTPHONE)の省略形）。
     *
     * aspit.isSmartphone()
     *
     * @returns {boolean} スマートフォンの場合true
     */
    Aspit.prototype.isSmartphone = function () {
        return aspit.eqDeviceType(DEVICE_SMARTPHONE);
    };
    /**
     * デバイス判定（aspit.eqDeviceType(DEVICE_TABLET)の省略形）。
     *
     * aspit.isTablet()
     *
     * @returns {boolean} タブレットの場合true
     */
    Aspit.prototype.isTablet = function () {
        return aspit.eqDeviceType(DEVICE_TABLET);
    };
    /**
     * デバイス判定。
     *
     * aspit.eqDeviceType(vDeviceType)
     *
     * @param vDeviceType デバイス種別定数
     * @returns {boolean} デバイスが指定に合致する場合true
     */
    Aspit.prototype.eqDeviceType = function (vDeviceType) {
        var xBitAnd = ((vDeviceType - 0) & CLIENT_DEVICE_NUMBER);
        return ((vDeviceType - 0) === xBitAnd);
    };
    /**
     * 縦スクロールの存在判定処理。
     *
     * aspit.existScrollVertical()
     *
     * @returns {boolean} 縦スクロールが存在する場合true
     */
    Aspit.prototype.existScrollVertical = function () {
        var $body = $("body");
        if (aspit.isPc()) {
            try {
                var cHeight = document.body.clientHeight;
                var sHeight = document.body.scrollHeight;
                if (isFinite(cHeight) && isFinite(sHeight)) {
                    if (cHeight !== sHeight) {
                        return true;
                    }
                }
            } catch (e) {
            }
        }
        try {
            return ($body.prop("clientHeight") !== $body.prop("scrollHeight"));
        } catch (e) {
        }
        return false;
    };
    /**
     * 横スクロールの存在判定処理。
     *
     * aspit.existScrollHorizontal()
     *
     * @returns {boolean} 横スクロールが存在する場合true
     */
    Aspit.prototype.existScrollHorizontal = function () {
        var $body = $("body");
        if (aspit.isPc()) {
            try {
                var cWidth = document.body.clientWidth;
                var sWidth = document.body.scrollWidth;
                if (isFinite(cWidth) && isFinite(sWidth)) {
                    return (cWidth !== sWidth);
                }
            } catch (e) {
            }
        }
        try {
            return ($body.prop("scrollWidth") !== $body.prop("clientWidth"));
        } catch (e) {
        }
        return false;
    };


    //----- 変換系ユーティリティの中でも入力値チェック処理でよく使われるもの
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素の全角文字（の一部）を半角文字に変換する。
     *
     * aspit.modifyZenkakuToHankaku($target)
     *
     * @param {object} $target : 操作対象のテキスト要素。
     */
    Aspit.prototype.modifyZenkakuToHankaku = function ($target) {
        $target.val(aspit.zenkakuToHankaku($target.val()));
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素の先頭および末尾の連続する空白系文字を除去する。
     *
     * aspit.modifyTrim($target)
     *
     * @param {object} $target : 操作対象のテキスト要素。
     */
    Aspit.prototype.modifyTrim = function ($target) {
        $target.val(aspit.trim($target.val()));
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素のシングルクォート「'」、ダブルクォート「"」を除去する。
     *
     * aspit.modifyQuote($target)
     *
     * @param {object} $target : 操作対象のテキスト要素。
     */
    Aspit.prototype.modifyQuote = function ($target) {
        $target.val(aspit.removeQuote($target.val()));
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素のカンマ「,」を除去する。
     *
     * aspit.modifyComma($target)
     *
     * @param {object} $target : 操作対象のテキスト要素。
     */
    Aspit.prototype.modifyComma = function ($target) {
        $target.val(aspit.removeComma($target.val()));
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素の中括弧「{」、「}」を除去する。
     *
     * aspit.modifyBracket($target)
     *
     * @param {object} $target : 操作対象のテキスト要素。
     */
    Aspit.prototype.modifyBracket = function ($target) {
        $target.val(aspit.removeBracket($target.val()));
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素のファイル名に使用不可の文字「\/:*?"<>|」を除去する。
     *
     * aspit.modifyFileSpecial($target)
     *
     * @param {object} $target : 操作対象のテキスト要素。
     */
    Aspit.prototype.modifyFileSpecial = function ($target) {
        $target.val(aspit.removeFileSpecial($target.val()));
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素のサロゲートペア文字を除去する。
     *
     * aspit.modifySurrogatePair($target)
     *
     * @param {object} $target : 操作対象のテキスト要素。
     */
    Aspit.prototype.modifySurrogatePair = function ($target) {
        $target.val(aspit.removeSurrogatePair($target.val()));
    };

    //----- 判断系ユーティリティの中でも入力値チェック処理でよく使われるもの
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたセレクトボックス要素の選択済み判定を行う。
     *
     * aspit.validateSelected($target, name[, ngList])
     *
     * @param {object} $target  : 判定対象のセレクトボックス要素。
     * @param {string} name     : 判定対象の名称。
     * @param {array}  [ngList] : 未選択扱いとする値の配列。省略時は["0"]。
     * @returns {boolean} 選択済みの場合true
     */
    Aspit.prototype.validateSelected = function ($target, name, ngList) {
        if (!aspit.isSelected($target, ngList)) {
            alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, name));
            aspit.setFocus($target);
            return false;
        }
        //OK
        return true;
    };
    /**
     * 指定されたテキスト要素の入力有無判定を行う。
     *
     * aspit.validateNotEmpty($target, name[, rule])
     *
     * @param {object} $target : 判定対象のテキスト要素。
     * @param {string} name    : 判定対象の名称。
     * @param {object} [rule]  : 変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateNotEmpty = function ($target, name, rule) {
        var value = aspit.convertByRule($target.val(), rule);
        $target.val(value);
        if (!aspit.notEmpty(value, rule)) {
            alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, name));
            aspit.setFocus($target);
            return false;
        }
        //OK
        return true;
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素のコード判定（0以上の整数）を行う。
     *
     * aspit.validateNumericCode0($target, name, maxLength[, rule])
     *
     * @param {object} $target   : 判定対象のテキスト要素。
     * @param {string} name      : 判定対象の名称。
     * @param {number} maxLength : 最大長（※全角文字を2文字で数える）。
     * @param {object} [rule]    : 変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateNumericCode0 = function ($target, name, maxLength, rule) {
        var value = aspit.convertByRule($target.val(), rule);
        $target.val(value);
        if (value === "") {
            return true;
        }
        if (!aspit.isValidNumericCode(value)) {
            alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, name));
            aspit.setFocus($target);
            return false;
        }
        var minValue = 0;
        if (value - 0 < minValue) {
            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, name, minValue));
            aspit.setFocus($target);
            return false;
        }
        if (!aspit.isValidMaxLength(value, maxLength)) {
            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, name, "数字" + maxLength + "文字"));
            aspit.setFocus($target);
            return false;
        }
        //OK
        return true;
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素のコード判定（1以上の整数）を行う。
     *
     * aspit.validateNumericCode1($target, name, maxLength[, rule])
     *
     * @param {object} $target   : 判定対象のテキスト要素。
     * @param {string} name      : 判定対象の名称。
     * @param {number} maxLength : 最大長（※全角文字を2文字で数える）。
     * @param {object} [rule]    : 変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateNumericCode1 = function ($target, name, maxLength, rule) {
        var value = aspit.convertByRule($target.val(), rule);
        $target.val(value);
        if (value === "") {
            return true;
        }
        if (!aspit.isValidNumericCode(value)) {
            alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, name));
            aspit.setFocus($target);
            return false;
        }
        var minValue = 1;
        if (value - 0 < minValue) {
            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, name, minValue));
            aspit.setFocus($target);
            return false;
        }
        if (!aspit.isValidMaxLength(value, maxLength)) {
            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, name, "数字" + maxLength + "文字"));
            aspit.setFocus($target);
            return false;
        }
        //OK
        return true;
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素の食材コード判定（英数字と一部の記号）を行う。
     *
     * aspit.validateStringCode($target, name, maxLength[, rule])
     *
     * @param {object} $target   : 判定対象のテキスト要素。
     * @param {string} name      : 判定対象の名称。
     * @param {number} maxLength : 最大長（※全角文字を2文字で数える）。
     * @param {object} [rule]    : 変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateStringCode = function ($target, name, maxLength, rule) {
        var value = aspit.convertByRule($target.val(), rule);
        $target.val(value);
        if (value === "") {
            return true;
        }
        if (!aspit.isValidStringCode(value)) {
            alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, name));
            aspit.setFocus($target);
            return false;
        }
        if (!aspit.isValidMaxLength(value, maxLength)) {
            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, name, "半角" + maxLength + "文字"));
            aspit.setFocus($target);
            return false;
        }
        //OK
        return true;
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素のファイル名文字列判定を行う。
     *
     * aspit.validateFileName($target, name, maxLength)
     *
     * @param {object} $target   : 判定対象のテキスト要素。
     * @param {string} name      : 判定対象の名称。
     * @param {number} maxLength : 最大長（※全角文字を2文字で数える）。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateFileName = function ($target, name, maxLength) {
        var value = aspit.convertByRule($target.val(), {"removeFileSpecial": true});
        $target.val(value);
        if (value === "") {
            return true;
        }
        if (!aspit.isValidFileName(value)) {
            alert(getAspitMessage(CODE_VALIDATE_NOT_A_FILE, name));
            aspit.setFocus($target);
            return false;
        }
        if (!aspit.isValidMaxLength(value, maxLength)) {
            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, name, "全角" + ~~(maxLength / 2) + "文字"));
            aspit.setFocus($target);
            return false;
        }
        //OK
        return true;
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素のメールアドレス文字列判定を行う。
     *
     * aspit.validateMailAddress($target, name, maxLength[, rule])
     *
     * @param {object} $target   : 判定対象のテキスト要素。
     * @param {string} name      : 判定対象の名称。
     * @param {number} maxLength : 最大長（※全角文字を2文字で数える）。
     * @param {object} [rule]    : 変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateMailAddress = function ($target, name, maxLength, rule) {
        var value = aspit.convertByRule($target.val(), rule);
        $target.val(value);
        if (value === "") {
            return true;
        }
        if (!aspit.validateHankaku($target, name, maxLength, rule)) {
            return false;
        }
        if (!aspit.isValidMailAddress(value)) {
            alert(getAspitMessage(CODE_VALIDATE_INVALID_FORMAT, name));
            aspit.setFocus($target);
            return false;
        }
        if (!aspit.isValidMaxLength(value, maxLength)) {
            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, name, "半角" + maxLength + "文字"));
            aspit.setFocus($target);
            return false;
        }
        //OK
        return true;
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素の半角文字列判定を行う。
     *
     * aspit.validateHankaku($target, name, maxLength[, rule])
     *
     * @param {object} $target   : 判定対象のテキスト要素。
     * @param {string} name      : 判定対象の名称。
     * @param {number} maxLength : 最大長。
     * @param {object} [rule]    : 変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateHankaku = function ($target, name, maxLength, rule) {
        var value = aspit.convertByRule($target.val(), rule);
        $target.val(value);
        if (value === "") {
            return true;
        }
        if (!aspit.isValidHankaku(value)) {
            alert(getAspitMessage(CODE_VALIDATE_NOT_HANKAKU, name));
            aspit.setFocus($target);
            return false;
        }
        if (!aspit.isValidMaxLength(value, maxLength)) {
            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, name, "半角" + maxLength + "文字"));
            aspit.setFocus($target);
            return false;
        }
        //OK
        return true;
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素の最大長チェックを行う。
     *
     * aspit.validateMaxLength($target, name, maxLength[, rule])
     *
     * @param {object} $target   : 判定対象のテキスト要素。
     * @param {string} name      : 判定対象の名称。
     * @param {number} maxLength : 最大長（※全角文字を2文字で数える）。
     * @param {object} [rule]    : 変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateMaxLength = function ($target, name, maxLength, rule) {
        var value = aspit.convertByRule($target.val(), rule);
        $target.val(value);
        if (value === "") {
            return true;
        }
        if (!aspit.isValidMaxLength(value, maxLength)) {
            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, name, "全角" + ~~(maxLength / 2) + "文字"));
            aspit.setFocus($target);
            return false;
        }
        //OK
        return true;
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素の大小比較（辞書順）を行う。
     *
     * aspit.validateCompareString($target1, $target2, name)
     *
     * @param {object}  $target1 : 判定対象のテキスト要素１。
     * @param {object}  $target2 : 判定対象のテキスト要素２。
     * @param {string}  name     : 判定対象の名称。
     * @returns {boolean} 妥当な場合true。いずれかが未入力の場合もtrue。
     */
    Aspit.prototype.validateCompareString = function ($target1, $target2, name) {
        var value1 = $target1.val();
        var value2 = $target2.val();
        if (value1 === "" || value2 === "") {
            return true;
        }
        if (value1 > value2) {
            alert(getAspitMessage(CODE_VALIDATE_REVERSE, name));
            aspit.setFocus($target1);
            return false;
        }
        return true;
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素の数値判定+桁数判定を行う。
     *
     * aspit.validateNumeric($target, name, intDigit[, decDigit[, minValue[, maxValue]]])
     *
     * @param {object} $target    : 判定対象のテキスト要素。
     * @param {string} name       : 判定対象の名称。
     * @param {number} intDigit   : 整数部桁数。
     * @param {number} [decDigit] : 小数部桁数。
     * @param {number} [minValue] : 最小値。
     * @param {number} [maxValue] : 最大長。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateNumeric = function ($target, name, intDigit, decDigit, minValue, maxValue) {
        var value = $target.val();
        if (value === "") {
            return true;
        }
        if (!aspit.isValidNumeric(value)) {
            alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, name));
            aspit.setFocus($target);
            return false;
        }
        var numericData = aspit.getNumericData(value);
        $target.val(numericData["value"]);
        if (typeof intDigit === "number" && isFinite(intDigit)) {
            if (numericData["intDigit"] > intDigit) {
                //整数部桁数オーバー
                alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_DIGIT, name, intDigit));
                aspit.setFocus($target);
                return false;
            }
        }
        decDigit = (typeof decDigit === "number" && isFinite(decDigit)) ? decDigit : 0;
        if (numericData["decDigit"] > decDigit) {
            //小数部桁数オーバー
            if (decDigit === 0) {
                alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_DECIMAL, name));
            } else {
                alert(getAspitMessage(CODE_VALIDATE_OUT_OF_DEC_DIGIT, name, decDigit));
            }
            aspit.setFocus($target);
            return false;
        }
        if (typeof minValue === "number" && isFinite(minValue)) {
            if (value - 0 < minValue) {
                alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, name, minValue));
                aspit.setFocus($target);
                return false;
            }
        }
        if (typeof maxValue === "number" && isFinite(maxValue)) {
            if (value - 0 > maxValue) {
                alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_VALUE, name, maxValue));
                aspit.setFocus($target);
                return false;
            }
        }
        //OK
        return true;
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素の大小比較（数値順）を行う（※数値妥当性チェックは行わない）。
     *
     * aspit.validateCompareNumeric($target1, $target2, name)
     *
     * @param {object}  $target1 : 判定対象のテキスト要素１。
     * @param {object}  $target2 : 判定対象のテキスト要素２。
     * @param {string}  name     : 判定対象の名称。
     * @returns {boolean} 妥当な場合true。いずれかが未入力の場合もtrue。
     */
    Aspit.prototype.validateCompareNumeric = function ($target1, $target2, name) {
        var value1 = $target1.val();
        var value2 = $target2.val();
        if (value1 === "" || value2 === "") {
            return true;
        }
        if (value1 - 0 > value2 - 0) {
            alert(getAspitMessage(CODE_VALIDATE_REVERSE, name));
            aspit.setFocus($target1);
            return false;
        }
        return true;
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素の日付判定を行う。
     *
     * aspit.validateDate($target_Y, $target_M, $target_D, name[, rejectEmpty[, rejectFuture[, minYear[, maxYear]]]])
     *
     * @param {object}  $target_Y      : 判定対象のテキスト要素・年。
     * @param {object}  $target_M      : 判定対象のテキスト要素・月。
     * @param {object}  $target_D      : 判定対象のテキスト要素・日。
     * @param {string}  name           : 判定対象の名称。
     * @param {boolean} [rejectEmpty]  : 未入力ＮＧの場合true。
     * @param {boolean} [rejectFuture] : 未来日ＮＧの場合true。
     * @param {number} [minYear]      : 最小年（デフォルト1900）。
     * @param {number} [maxYear]      : 最大年（デフォルト2999）。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateDate = function ($target_Y, $target_M, $target_D, name, rejectEmpty, rejectFuture, minYear, maxYear) {
        var year = $target_Y.val();
        var month = $target_M.val();
        var day = $target_D.val();
        if (year === "" && month === "" && day === "") {
            if (rejectEmpty === true) {
                alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, name));
                aspit.setFocus($target_Y);
                return false;
            } else {
                return true;
            }
        }
        if (!aspit.isValidDate(year, month, day)) {
            alert(getAspitMessage(CODE_VALIDATE_NOT_A_DATE, name));
            aspit.setFocus($target_Y);
            return false;
        }
        if (rejectFuture) {
            //未来日チェック
            if (moment([year - 0, month - 1, day - 0]).isAfter(moment(), "day")) {
                alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_FUTURE, name));
                aspit.setFocus($target_Y);
                return false;
            }
        }
        //最小年・最大年チェック
        minYear = isFinite(minYear) ? minYear : 1900;
        maxYear = isFinite(maxYear) ? maxYear : 2999;
        if (year - 0 < minYear || year - 0 > maxYear) {
            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_YEAR_RANGE, name, minYear, maxYear));
            aspit.setFocus($target_Y);
            return false;
        }
        //OK
        return true;
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素（idプレフィックス指定）の日付判定を行う。
     *
     * aspit.validateDateByPrefix(idPrefix, name[, rejectEmpty[, rejectFuture[, minYear[, maxYear]]]])
     *
     * @param {string}  idPrefix       : 年・月・日のidの共通プレフィックス。
     * @param {string}  name           : 判定対象の名称。
     * @param {boolean} [rejectEmpty]  : 未入力ＮＧの場合true。
     * @param {boolean} [rejectFuture] : 未来日ＮＧの場合true。
     * @param {number}  [minYear]      : 最小年（デフォルト1900）。
     * @param {number}  [maxYear]      : 最大年（デフォルト2999）。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateDateByPrefix = function (idPrefix, name, rejectEmpty, rejectFuture, minYear, maxYear) {
        return aspit.validateDate($("#" + idPrefix + "_Y"), $("#" + idPrefix + "_M"), $("#" + idPrefix + "_D"), name, rejectEmpty, rejectFuture, minYear, maxYear);
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素の大小比較（日付順）を行う（※日付妥当性チェックは行わない）。
     *
     * aspit.validateCompareDate($target1_Y, $target1_M, $target1_D, $target2_Y, $target2_M, $target2_D, name)
     *
     * @param {object}  $target1_Y : 判定対象のテキスト要素１・年。
     * @param {object}  $target1_M : 判定対象のテキスト要素１・月。
     * @param {object}  $target1_D : 判定対象のテキスト要素１・日。
     * @param {object}  $target2_Y : 判定対象のテキスト要素２・年。
     * @param {object}  $target2_M : 判定対象のテキスト要素２・月。
     * @param {object}  $target2_D : 判定対象のテキスト要素２・日。
     * @param {string}  name       : 判定対象の名称。
     * @returns {boolean} 妥当な場合true。いずれかが未入力の場合もtrue。
     */
    Aspit.prototype.validateCompareDate = function ($target1_Y, $target1_M, $target1_D, $target2_Y, $target2_M, $target2_D, name) {
        var value1_Y = $target1_Y.val();
        var value1_M = $target1_M.val();
        var value1_D = $target1_D.val();
        var value2_Y = $target2_Y.val();
        var value2_M = $target2_M.val();
        var value2_D = $target2_D.val();
        if ((value1_Y === "" && value1_M === "" && value1_D === "") || (value2_Y === "" && value2_M === "" && value2_D === "")) {
            return true;
        }
        var moment1 = moment([value1_Y - 0, value1_M - 1, value1_D - 0]);
        var moment2 = moment([value2_Y - 0, value2_M - 1, value2_D - 0]);
        if (moment1.isAfter(moment2, "day")) {
            alert(getAspitMessage(CODE_VALIDATE_REVERSE_DATE, name));
            aspit.setFocus($target1_Y);
            return false;
        }
        return true;
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素（idプレフィックス指定）の大小比較（日付順）を行う（※日付妥当性チェックは行わない）。
     *
     * aspit.validateCompareDateByPrefix(idPrefix1, idPrefix2, name)
     *
     * @param {string}  idPrefix1 : 年・月・日のidの共通プレフィックス。
     * @param {string}  idPrefix2 : 年・月・日のidの共通プレフィックス。
     * @param {string}  name      : 判定対象の名称。
     * @returns {boolean} 妥当な場合true。いずれかが未入力の場合もtrue。
     */
    Aspit.prototype.validateCompareDateByPrefix = function (idPrefix1, idPrefix2, name) {
        return aspit.validateCompareDate($("#" + idPrefix1 + "_Y"), $("#" + idPrefix1 + "_M"), $("#" + idPrefix1 + "_D"), $("#" + idPrefix2 + "_Y"), $("#" + idPrefix2 + "_M"), $("#" + idPrefix2 + "_D"), name);
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素の時刻判定+丸め処理を行う。
     *
     * aspit.validateTime($target, name[, roundUnit, roundType])
     *
     * @param {object}  $target   : 判定対象のテキスト要素。
     * @param {string}  name      : 判定対象の名称。
     * @param {number} roundUnit : 丸め単位（0、1の場合丸め無し）。
     * @param {number} roundType : 丸め種別（0:切上げ、1:切捨て）。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateTime = function ($target, name, roundUnit, roundType) {
        var value = aspit.trim($target.val());
        if (value === "") {
            return true;
        }
        if (!aspit.isValidTime(value)) {
            alert(getAspitMessage(CODE_VALIDATE_NOT_A_TIME, name));
            aspit.setFocus($target);
            return false;
        }
        var timeData = aspit.getTimeData(value);
        if (roundUnit > 1) {
            switch (roundType) {
                case 0:
                    //切上げ
                    timeData["minute"] = roundUnit * Math.ceil(timeData["minute"] / roundUnit);
                    if (timeData["minute"] === 60) {
                        timeData["hour"] += 1;
                        timeData["minute"] = 0;
                        if (timeData["hour"] === 24) {
                            timeData["hour"] = 0;
                        }
                    }
                    break;
                case 1:
                    //切捨て
                    timeData["minute"] = roundUnit * Math.floor(timeData["minute"] / roundUnit);
                    break;
            }
        }
        $target.val(("0" + timeData["hour"]).slice(-2) + ":" + ("0" + timeData["minute"]).slice(-2));
        //OK
        return true;
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素の大小比較（時刻順）を行う（※時刻妥当性チェックは行わない）。
     *
     * aspit.validateCompareTime($target1, $target2, name[, switchTime])
     *
     * @param {object}  $target1     : 判定対象のテキスト要素１。
     * @param {object}  $target2     : 判定対象のテキスト要素２。
     * @param {string}  name         : 判定対象の名称。
     * @param {string}  [switchTime] : 日付切替時刻（HH:MM形式文字列）。
     * @returns {boolean} 妥当な場合true。いずれかが未入力の場合もtrue。
     */
    Aspit.prototype.validateCompareTime = function ($target1, $target2, name, switchTime) {
        var value1 = $target1.val();
        var value2 = $target2.val();
        if (value1 === "" || value2 === "") {
            return true;
        }
        var timeData1 = aspit.getTimeData(aspit.trim(value1));
        var timeData2 = aspit.getTimeData(aspit.trim(value2));
        var timeDataS = aspit.getTimeData(switchTime);
        var time1 = timeData1["hour"] * 60 + timeData1["minute"];
        var time2 = timeData2["hour"] * 60 + timeData2["minute"];
        var timeS = timeDataS["hour"] * 60 + timeDataS["minute"];
        if (isNaN(timeS)) {
            timeS = 0;
        }
        if (time1 < timeS) {
            time1 += 1440;
        }
        if (time2 < timeS) {
            time2 += 1440;
        }
        if (time1 > time2) {
            alert(getAspitMessage(CODE_VALIDATE_REVERSE, name));
            aspit.setFocus($target1);
            return false;
        }
        return true;
    };

    //----- 画面操作系
    /**
     * 一番上にスクロールさせる処理。
     *
     * aspit.scrollTop()
     */
    Aspit.prototype.scrollTop = function () {
        jQuery(window).scrollTop(0);
    };
    /**
     * フォーカス設定処理。
     *
     * aspit.setFocus(obj)
     *
     * @param obj オブジェクトまたは、jQueryオブジェクト
     */
    Aspit.prototype.setFocus = function (obj) {
        if (obj && obj.focus) {
            var $obj;
            if (obj instanceof jQuery) {
                $obj = obj;
            } else {
                $obj = $(obj);
            }
            if (!$obj.is(":disabled")) {
                if (aspit.eqDeviceType(DEVICE_ANDROID)) {
                    //Android無限ループ対応
                    setTimeout(function () {
                        $obj.focus();
                    }, 600);
                } else {
                    $obj.focus();
                }
            }
        }
    };

    //----- コンソールログ出力
    /**
     * F12開発者ツールのコンソールにログを出力する。
     *
     * aspit.log(vObj, vTitle)
     *
     * @param vObj   メッセージ
     * @param vTitle タイトル(任意)
     */
    Aspit.prototype.log = function (vObj, vTitle) {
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
    };

    //----- セレクトボックス・検索レイヤ関連
    /**
     * セレクトボックス用のDeferredインタフェース作成処理。
     *
     * aspit.createSelectboxDeferred(vType, vSelector, vValueKey, vTextKey, vCriteriaFactory, vKeepSelected, vPreData, vPostData)
     *
     * vCriteriaFactory について：生成されたデータにキー:"fixOnly"、値:trueを設定した場合、
     * DBへの問い合わせを行わず、固定項目のvPreDataとvPostDataだけでセレクトボックスの<option>を構築する。
     *
     * @param vType            セレクトボックスの種類（"kigyo", "tenpo", など）
     * @param vSelector        セレクトボックスのセレクタ
     * @param vValueKey        <option>のvalue属性用の識別用キー（"pkey", "code"）
     * @param vTextKey         <option>のテキスト用の識別用キー（"name"）
     * @param vCriteriaFactory 'key:value'形式条件データの生成関数（"fcmode"、"baseDate"、"tenpoKubun"は未定義時設定されるので、最小は空要素返却）
     * @param vDefault         初期選択値。multipleの場合は配列とすること。
     * @param vKeepSelected    true指定時は、可能な場合選択項目を引き継ぐ。
     * @param vPreData         先頭追加項目の指定。省略可。選択無しなどの指定用。
     * @param vPostData        末尾追加項目の指定。省略可。
     * @returns {*} セレクトボックス用のDeferredインタフェース
     */
    Aspit.prototype.createSelectboxDeferred = function (vType, vSelector, vValueKey, vTextKey, vCriteriaFactory, vDefault, vKeepSelected, vPreData, vPostData) {
        if (!vSelector) {
            return new Error("vSelector is not specified.");
        }
        var $selectbox = jQuery(vSelector);
        return function () {
            //aspit.log(vSelector + "開始", "createSelectboxContents");
            var dfd = $.Deferred();
            var xData = vCriteriaFactory();
            if (!("fcmode" in xData)) {
                xData["fcmode"] = FC_MODE;
            }
            if (!("baseDate" in xData)) {
                xData["baseDate"] = BASE_DATE;
            }
            if (!("tenpoKubun" in xData)) {
                xData["tenpoKubun"] = TENPO_KUBUN;
            }
            xData["type"] = vType;
            xData["_csrfToken"] = formSelectbox._csrfToken.value;
            if (!("programid" in xData)) {
                xData["programid"] = PROGRAMID;
            }
            var xDefault;
            if ($selectbox.children().length) {
                if (vKeepSelected) {
                    xDefault = $selectbox.val();
                } else {
                    xDefault = null;
                }
            } else {
                xDefault = vDefault;
            }
            if (xDefault === null || xDefault === undefined) {
                xDefault = [];
            }
            if (!$.isArray(xDefault)) {
                xDefault = [xDefault];
            }

            /**
             * セレクトボックスの<option>を構築。
             *
             * @param preData     先頭追加項目。選択無しなどの指定用。
             * @param mainData    メイン項目。
             * @param postData    末尾追加項目。
             * @param defaultList デフォルト値のリスト。
             * @return boolean 成否
             */
            var createSelectboxContents = function (preData, mainData, postData, defaultList) {
                var xIdx;
                try {
                    $selectbox.empty();
                    if (preData && Array.isArray(preData)) {
                        for (xIdx = 0; xIdx < preData.length; xIdx++) {
                            $("<option>").attr("value", preData[xIdx].value).addClass("predata").text(preData[xIdx].text).appendTo($selectbox);
                        }
                    }
                    if (mainData && Array.isArray(mainData)) {
                        for (xIdx = 0; xIdx < mainData.length; xIdx++) {
                            $("<option>").attr("value", mainData[xIdx][vValueKey]).addClass("data").text(mainData[xIdx][vTextKey]).appendTo($selectbox);
                        }
                    }
                    if (postData && Array.isArray(postData)) {
                        for (xIdx = 0; xIdx < postData.length; xIdx++) {
                            $("<option>").attr("value", postData[xIdx].value).addClass("postdata").text(postData[xIdx].text).appendTo($selectbox);
                        }
                    }
                    if ($selectbox.children().length) {
                        for (xIdx = 0; xIdx < defaultList.length; xIdx++) {
                            $selectbox.children("option[value=" + defaultList[xIdx] + "]").prop("selected", true);
                        }
                        if (!$selectbox.children("option:selected").length) {
                            $selectbox.children("option:first").prop("selected", true);
                        }
                        aspit.log(vSelector + "初期化");
                        return true;
                    } else {
                        aspit.log(vSelector + "のoption無し", "createSelectboxContents");
                        return false;
                    }
                } catch (e) {
                    aspit.log(e, "createSelectboxContents:" + vSelector);
                    return false;
                }
            };

            if (("fixOnly" in xData) && xData["fixOnly"] === true) {
                //DBへの問い合わせを行わず、固定項目のvPreDataとvPostDataだけでセレクトボックスの<option>を構築する。
                if (createSelectboxContents(vPreData, null, vPostData, xDefault)) {
                    dfd.resolve();
                } else {
                    dfd.reject();
                }
            } else {
                $selectbox.empty();
                //DBへの問い合わせ
                aspit.ajaxJSON({
                    name: "getList(" + vType + ")",
                    url: formSelectbox.action,
                    data: xData,
                    success: function (json) {
                        if (json.resultCode === CODE_SUCCESSFUL) {
                            var xDefaultList = xDefault;
                            if (json.defaultValue !== "null") {
                                xDefaultList = json.defaultValue.split(",");
                            }
                            //セレクトボックスの<option>を構築
                            if (createSelectboxContents(vPreData, json.data, vPostData, xDefaultList)) {
                                dfd.resolve();
                            } else {
                                dfd.reject();
                            }
                        } else {
                            dfd.reject();
                            aspit.log(getAspitMessage(json.resultCode), "createSelectboxContents");
                        }
                    },
                    error: function () {
                        dfd.reject();
                    }
                });
            }

            return dfd.promise();
        };
    };
    /**
     * 検索レイヤ表示登録処理。
     *
     * aspit.addSearchLayer(vType, vTriggerSelector, vLayerLevel, vSelector, vValueKey, vTextKey, vCriteriaFactory)
     *
     * @param {string} vType              セレクトボックスの種類（"kigyo", "tenpo", など）
     * @param {string} vTriggerSelector   押下時にレイヤを表示する箇所を示すセレクタ
     * @param {number} vLayerLevel        レイヤ階層値。１～３。
     * @param {string} vSelector          セレクトボックスのセレクタ
     * @param {string} vValueKey          <option>のvalue属性用の識別用キー（"pkey", "code"）
     * @param {string} vTextKey           <option>のテキスト用の識別用キー（"name"）
     * @param {function} vCriteriaFactory 'key:value'形式条件データの生成関数（"fcmode"、"baseDate"、"tenpoKubun"は未定義時設定されるので、最小は空要素返却）
     */
    Aspit.prototype.addSearchLayer = function (vType, vTriggerSelector, vLayerLevel, vSelector, vValueKey, vTextKey, vCriteriaFactory) {
        if (!aspit.apiSearch[vType]) {
            //aspit.apiSearchに登録
            var method = window[("getAspitSearch_" + vType)];
            if (method) {
                aspit.apiSearch[vType] = method();
            }
        }
        var handler = function () {
            aspit.openSearchLayer(vLayerLevel, vType, vSelector, vValueKey, vTextKey, vCriteriaFactory);
        };
        //検索レイヤ表示
        $(document).on("click", vTriggerSelector, handler);
    };
    /**
     * 検索レイヤ表示処理。
     *
     * aspit.openSearchLayer(vLayerLevel, vType, vSelector, vValueKey, vTextKey, vCriteriaFactory)
     *
     * @param vLayerLevel      レイヤ階層値。１～３。
     * @param vType            セレクトボックスの種類（"kigyo", "tenpo", など）
     * @param vSelector        セレクトボックスのセレクタ
     * @param vValueKey        <option>のvalue属性用の識別用キー（"pkey", "code"）
     * @param vTextKey         <option>のテキスト用の識別用キー（"name"）
     * @param vCriteriaFactory 'key:value'形式条件データの生成関数（"fcmode"、"baseDate"、"tenpoKubun"は未定義時設定されるので、最小は空要素返却）
     */
    Aspit.prototype.openSearchLayer = function (vLayerLevel, vType, vSelector, vValueKey, vTextKey, vCriteriaFactory) {
        var $xLayerWrapper;
        switch (vLayerLevel - 0) {
            case 1:
                $xLayerWrapper = $("#layerLevel1Container");
                break;
            case 2:
                $xLayerWrapper = $("#layerLevel2Container");
                break;
            case 3:
                $xLayerWrapper = $("#layerLevel3Container");
                break;
            default:
                aspit.log("vLayerLevelが不正です＝[" + vLayerLevel + "]", "openSearchLayer");
                return;
        }
        var $selectbox = jQuery(vSelector);
        if ($selectbox.length === 0 || $selectbox.children().length === 0) {
            //セレクトボックスの異常時は検索レイヤを表示しない。
            return;
        }
        var xData = vCriteriaFactory();
        if (!("fcmode" in xData)) {
            xData["fcmode"] = FC_MODE;
        }
        if (!("baseDate" in xData)) {
            xData["baseDate"] = BASE_DATE;
        }
        if (!("tenpoKubun" in xData)) {
            xData["tenpoKubun"] = TENPO_KUBUN;
        }
        xData["type"] = vType;
        xData["selector"] = vSelector;
        xData["valueKey"] = vValueKey;
        xData["textKey"] = vTextKey;
        xData["_csrfToken"] = formSearchLayer._csrfToken.value;
        xData["layerLevel"] = vLayerLevel;
        xData["multiple"] = $selectbox.prop("multiple") ? 1 : 0;
        if (!("programid" in xData)) {
            xData["programid"] = PROGRAMID;
        }
        //処理待ち画像表示
        aspit.openLoadingWait();
        //明細Div・レイヤラッパーをクリア
        $xLayerWrapper.empty();
        //Ajax呼び出し
        aspit.load({
            selector: $xLayerWrapper.selector,
            name: "openSearchLayer",
            url: formSearchLayer.action,
            data: xData,
            success: function () {
                aspit.apiSearch[vType].initialize(vLayerLevel, vType, vSelector, vValueKey, vTextKey, vCriteriaFactory);
                aspit.openLayer(vLayerLevel);
            },
            error: function (responseText) {
                //Ajaxエラー
                $("body").empty().append(responseText);
            },
            complete: function () {
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        });
    };
    /**
     * 画面固有の検索レイヤ表示処理。
     *
     * aspit.openSearchLayerSpecial(vLayerLevel, vUrl, vSelector)
     *
     * @param vLayerLevel      レイヤ階層値。１～３。
     * @param vUrl             レイヤ用URL。
     * @param vSelector        セレクトボックスのセレクタ
     */
    Aspit.prototype.openSearchLayerSpecial = function (vLayerLevel, vUrl, vSelector) {
        var $xLayerWrapper;
        switch (vLayerLevel - 0) {
            case 1:
                $xLayerWrapper = $("#layerLevel1Container");
                break;
            case 2:
                $xLayerWrapper = $("#layerLevel2Container");
                break;
            case 3:
                $xLayerWrapper = $("#layerLevel3Container");
                break;
            default:
                aspit.log("vLayerLevelが不正です＝[" + vLayerLevel + "]", "openSearchLayer");
                return;
        }
        var $selectbox = jQuery(vSelector);
        if ($selectbox.length === 0 || $selectbox.children().length === 0) {
            //セレクトボックスの異常時は検索レイヤを表示しない。
            return;
        }
        var xMergeData = [
            {"name": "selector", "value": vSelector},
            {"name": "layerLevel", "value": vLayerLevel},
            {"name": "multiple", "value": $selectbox.prop("multiple") ? 1 : 0}
        ];
        var xData = aspit.getFormData(null, xMergeData, null);
        //処理待ち画像表示
        aspit.openLoadingWait();
        //明細Div・レイヤラッパーをクリア
        $xLayerWrapper.empty();
        //Ajax呼び出し
        aspit.load({
            selector: $xLayerWrapper.selector,
            name: "openSearchLayerSpecial",
            url: vUrl,
            data: xData,
            success: function () {
                aspit.openLayer(vLayerLevel);
            },
            error: function (responseText) {
                //Ajaxエラー
                $("body").empty().append(responseText);
            },
            complete: function () {
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        });

    };

    //----- カレンダー関連
    /**
     * 年月<select>要素から年月を取得して返却する。
     *
     * aspit.getNengetsuByPrefix(vFieldPrefix)
     * それぞれIDが、年："(vFieldPrefix)_Y"、月："(vFieldPrefix)_M" でなければならない。
     *
     * @param vFieldPrefix フィールド名プレフィックス。
     * @returns {string} yyyy/MM文字列。通常の年月以外の形式になった場合、空文字列。
     */
    Aspit.prototype.getNengetsuByPrefix = function (vFieldPrefix) {
        var $y = $("#" + vFieldPrefix + "_Y");
        var $m = $("#" + vFieldPrefix + "_M");
        var xNengetsu = "";
        if ($y && $m) {
            var y = $y.val();
            var m = $m.val();
            if (y && m && y < 9999 && m < 99) {
                /** @var MomentObj */
                var xMoment = moment(y + "/" + m + "/01", "YYYY/MM/DD");
                if (xMoment.isValid()) {
                    xNengetsu = xMoment.format("YYYY/MM");
                }
            }
        }
        return xNengetsu;
    };
    /**
     * 年月日<select>要素から年月日を取得して返却する。
     *
     * aspit.getDateByPrefix(vFieldPrefix)
     * それぞれIDが、年："(vFieldPrefix)_Y"、月："(vFieldPrefix)_M"、日："(vFieldPrefix)_D" でなければならない。
     *
     * @param vFieldPrefix フィールド名プレフィックス。
     * @returns {string} yyyy/MM/dd文字列。通常の日付以外の形式になった場合、空文字列。
     */
    Aspit.prototype.getDateByPrefix = function (vFieldPrefix) {
        var $y = $("#" + vFieldPrefix + "_Y");
        var $m = $("#" + vFieldPrefix + "_M");
        var $d = $("#" + vFieldPrefix + "_D");
        var xDate = "";
        if ($y && $m && $d) {
            var y = $y.val();
            var m = $m.val();
            var d = $d.val();
            if (y && m && d && y < 9999 && m < 99 && d < 99) {
                /** @var MomentObj */
                var xMoment = moment(y + "/" + m + "/" + d, "YYYY/MM/DD");
                if (xMoment.isValid()) {
                    xDate = xMoment.format("YYYY/MM/DD");
                }
            }
        }
        return xDate;
    };
    /**
     * 年月日<select>要素から曜日情報を取得してラベルに設定する。
     *
     * aspit.setWeekNameByPrefix(vFieldPrefix)
     * それぞれIDが、年："(vFieldPrefix)_Y"、月："(vFieldPrefix)_M"、日："(vFieldPrefix)_D"、曜日："(vFieldPrefix)_W" でなければならない。
     *
     * @param vFieldPrefix フィールド名プレフィックス。
     * @returns {string} 設定した曜日名。
     */
    Aspit.prototype.setWeekNameByPrefix = function (vFieldPrefix) {
        var xWeekName = "　　";
        var xMoment = moment(Aspit.prototype.getDateByPrefix(vFieldPrefix), "YYYY/MM/DD");

        if (xMoment.isValid()) {
            xWeekName = xMoment.format("(ddd)");
        }
        $("#" + vFieldPrefix + "_W").text(xWeekName);
        return xWeekName;
    };
    /**
     * カレンダー表示用オブジェクトを取得する。
     *
     * aspit.getDateObj(vFieldPrefix, vName, vDefaultDate, vMinYear, vMaxYear, vLayerLevel, vLayerTop, vLayerLeft, vChoiceCallback)
     * それぞれIDが、年："(vFieldPrefix)_Y"、月："(vFieldPrefix)_M"、日："(vFieldPrefix)_D"、曜日："(vFieldPrefix)_W" でなければならない。
     *
     * @param {string}   vFieldPrefix      フィールド名プレフィックス。
     * @param {string}   vName             日付項目の名称。
     * @param {string}   [vDefaultDate]    年月日初期値。
     * @param {number}   [vMinYear]        年の最小値（省略時1900）。
     * @param {number}   [vMaxYear]        年の最大値（省略時2999）。
     * @param {number}   [vLayerLevel]     カレンダーレイヤ階層値（省略時3）。
     * @param {number}   [vLayerTop]       カレンダーレイヤのTOP位置。省略可。
     * @param {number}   [vLayerLeft]      カレンダーレイヤのLEFT位置。省略可。
     * @param {callback} [vChoiceCallback] 選択時のコールバック処理（省略時null）。
     * @returns {Object} カレンダー表示用オブジェクト。
     */
    Aspit.prototype.getDateObj = function (vFieldPrefix, vName, vDefaultDate, vMinYear, vMaxYear, vLayerLevel, vLayerTop, vLayerLeft, vChoiceCallback) {
        if (typeof vFieldPrefix !== "string") {
            throw vFieldPrefix + " is not a string";
        }
        var _Obj = {};
        _Obj.idPrefix = vFieldPrefix;
        _Obj.name = "";
        _Obj.defaultValue = "";
        _Obj.minYear = 1900;
        _Obj.maxYear = 2999;
        _Obj.layerLevel = 3;
        _Obj.layerTop = null;
        _Obj.layerLeft = null;
        _Obj.choiceCallback = null;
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
        if (vLayerLevel) {
            _Obj.layerLevel = vLayerLevel;
        }
        if (vLayerTop) {
            _Obj.layerTop = vLayerTop;
        }
        if (vLayerLeft) {
            _Obj.layerLeft = vLayerLeft;
        }
        if (vChoiceCallback) {
            _Obj.choiceCallback = vChoiceCallback;
        }
        /**
         * 曜日の設定処理。
         *
         * DateObj.setWeekName()
         *
         * @returns {string} 設定した曜日名。
         */
        _Obj.setWeekName = function () {
            return aspit.setWeekNameByPrefix(_Obj.idPrefix);
        };
        /**
         * カレンダーの表示処理。
         *
         * DateObj.openCalendar()
         */
        _Obj.openCalendar = function () {
            switch (_Obj.layerLevel) {
                case 1:
                case 2:
                case 3:
                    break;
                default:
                    aspit.log("vLayerLevelが不正です＝[" + _Obj.layerLevel + "]", "openCalendar");
                    return;
            }
            //初期日付の取得
            var xDefaultDate = aspit.getDateByPrefix(_Obj.idPrefix);
            var xMoment;
            if (!xDefaultDate) {
                if (_Obj.defaultDate) {
                    xMoment = moment(_Obj.defaultDate, "YYYY/MM/DD");
                    if (xMoment.isValid() && xMoment.year() >= _Obj.minYear && xMoment.year() <= _Obj.maxYear) {
                        xDefaultDate = xMoment.format("YYYY/MM/DD");
                    }
                }
            }
            if (xDefaultDate) {
                xMoment = moment(xDefaultDate, "YYYY/MM/DD");
                _DefaultYear = xMoment.year();
                _DefaultMonth = xMoment.month() + 1;
                _DefaultDay = xMoment.date();
            } else {
                xMoment = moment();
                _DefaultYear = xMoment.year();
                _DefaultMonth = xMoment.month() + 1;
                _DefaultDay = 0;
            }
            _CurrentDateObj = _Obj;
            aspit.setCalendarData(_DefaultYear, _DefaultMonth);
            //カレンダーレイヤ表示
            aspit.openLayerById("layerCalenderContainer", _Obj.layerLevel, _Obj.layerTop, _Obj.layerLeft);
        };
        return _Obj;
    };
    /**
     * カレンダーレイヤのページネーション処理。
     *
     * aspit.startCalenderPagination(vType)
     *
     * @param vType ページネーション種別（"PrevYear", "NextYear", "PrevMonth", "NextMonth", "Reset"）
     */
    Aspit.prototype.startCalenderPagination = function (vType) {
        if (vType === "Reset") {
            aspit.setCalendarData(_DefaultYear, _DefaultMonth);
        } else {
            var xMoment = moment().year(_CurrentYear).month(_CurrentMonth - 1).date(1);
            switch (vType) {
                case "PrevYear":
                    xMoment.subtract(1, "years");
                    break;
                case "NextYear":
                    xMoment.add(1, "years");
                    break;
                case "PrevMonth":
                    xMoment.subtract(1, "months");
                    break;
                case "NextMonth":
                    xMoment.add(1, "months");
                    break;
            }
            aspit.setCalendarData(xMoment.year(), xMoment.month() + 1);
        }
    };
    /**
     * カレンダーレイヤの日付選択時処理。
     *
     * aspit.choiceDate(vDate)
     *
     * @param vDate 年月日（yyyy/MM/dd）。
     */
    Aspit.prototype.choiceDate = function (vDate) {
        var xMoment = moment(vDate, "YYYY/MM/DD");
        $("#" + _CurrentDateObj.idPrefix + "_Y").val(xMoment.format("YYYY"));
        $("#" + _CurrentDateObj.idPrefix + "_M").val(xMoment.format("MM"));
        $("#" + _CurrentDateObj.idPrefix + "_D").val(xMoment.format("DD"));
        aspit.setWeekNameByPrefix(_CurrentDateObj.idPrefix);
        if (_CurrentDateObj.choiceCallback) {
            _CurrentDateObj.choiceCallback();
        }
        aspit.closeLayer(_CurrentDateObj.layerLevel);
    };
    /**
     * カレンダーレイヤ領域に年月日情報を設定する処理。
     *
     * aspit.setCalendarData(vYear, vMonth)
     *
     * @param vYear       年。
     * @param vMonth      月(1-12)。
     */
    Aspit.prototype.setCalendarData = function (vYear, vMonth) {
        //aspit.log("vYear=" + vYear + ",vMonth=" + vMonth + ", "setCalendarData");
        _CurrentYear = vYear;
        _CurrentMonth = vMonth;
        //タイトルなど
        $("#layerCalender_labelCalendarTitle").text(_CurrentDateObj.name);
        $("#layerCalender_labelCalendarYear").text(vYear + "年");
        $("#layerCalender_labelCalendarMonth").text(vMonth + "月");
        //ボタンの表示制御
        var prevYear = (vYear > _CurrentDateObj.minYear);
        var nextYear = (vYear < _CurrentDateObj.maxYear);
        var prevMonth = (vYear > _CurrentDateObj.minYear || vMonth > 1);
        var nextMonth = (vYear < _CurrentDateObj.maxYear || vMonth < 12);
        $("#layerCalender_actionCalendarPrevYear").toggleClass("calendar-button", prevYear).text(prevYear ? "＜" : "");
        $("#layerCalender_actionCalendarNextYear").toggleClass("calendar-button", nextYear).text(nextYear ? "＞" : "");
        $("#layerCalender_actionCalendarPrevMonth").toggleClass("calendar-button", prevMonth).text(prevMonth ? "＜" : "");
        $("#layerCalender_actionCalendarNextMonth").toggleClass("calendar-button", nextMonth).text(nextMonth ? "＞" : "");
        //カレンダーの本体
        var $layerCalenderContainer = $("#layerCalenderContainer");
        $layerCalenderContainer.find("table.calendar-main>tbody>tr").removeClass();
        $layerCalenderContainer.find("table.calendar-main>tbody>tr>td").removeClass();
        //1日から曜日の数値をマイナスすると、第一週の日曜日の日付になる
        var xMoment = moment().year(vYear).month(vMonth - 1).date(1);
        xMoment.subtract(xMoment.day(), "days");
        //本体部の値設定
        for (var row = 0; row < 6; row++) {
            for (var col = 0; col < 7; col++) {
                var $day = $("#layerCalender_day_" + row + "_" + col);
                //表示判定・日付の設定
                if (xMoment.year() === vYear && xMoment.month() === (vMonth - 1)) {
                    if ($.inArray(xMoment.format("YYYY/MM/DD"), holidays) >= 0) {
                        //祝祭日
                        $day.addClass("calendar-weekday-7");
                    } else {
                        $day.addClass("calendar-weekday-" + col);
                    }
                } else {
                    $day.addClass("calendar-none");
                }
                var day = xMoment.date();
                if (xMoment.year() === _DefaultYear && xMoment.month() === (_DefaultMonth - 1) && day === _DefaultDay) {
                    //選択日付
                    $day.find(".calendar-text").addClass("calendar-selected").text(day);
                } else {
                    $day.find(".calendar-text").removeClass("calendar-selected").text(day);
                }
                $day.find(".calendar-date").val(xMoment.format("YYYY/MM/DD"));
                xMoment.add(1, "days");
            }
        }
    };

    //----- <form>データ取得
    /**
     * Ajax送信用の<form>データを取得する。
     *
     * aspit.getFormData([vForm[, vMergeData[, vPaginatorName]]])
     *
     * @param {null|paginatorForm} [vForm]          <form>オブジェクト
     * @param {null|Object}        [vMergeData]     マージ対象データ（{"name":"データ名称", "value":"データ値"}オブジェクトの配列）
     * @param {null|string}        [vPaginatorName] ページネーションのname（※vForm内にページネーションが無ければならない）
     * @returns {*} Ajax送信用データ（{"name":"データ名称", "value":"データ値"}オブジェクトの配列）
     */
    Aspit.prototype.getFormData = function (vForm, vMergeData, vPaginatorName) {
        var xData;
        var xIdx;
        if (vForm) {
            var $form = $(vForm);
            $form.find(".aspit-nengappi").each(function () {
                this.value = aspit.getDateByPrefix(this.name);
            });
            $form.find(".aspit-nengetsu").each(function () {
                this.value = aspit.getNengetsuByPrefix(this.name);
            });
            xData = $form.serializeArray();
        } else {
            xData = $(formAspitFood).serializeArray();
        }
        if (vMergeData && $.isArray(vMergeData)) {
            for (var xIdxMerge = 0; xIdxMerge < vMergeData.length; xIdxMerge++) {
                var xMerged = false;
                for (xIdx = 0; xIdx < xData.length; xIdx++) {
                    if (xData[xIdx].name === vMergeData[xIdxMerge].name) {
                        xData[xIdx].value = vMergeData[xIdxMerge].value;
                        xMerged = true;
                        break;
                    }
                }
                if (!xMerged) {
                    xData.push(vMergeData[xIdxMerge]);
                }
            }
        }
        if (vPaginatorName) {
            var xPage = vForm.page.value - 0;
            var xLimit = vForm.limit.value - 0;
            switch (vPaginatorName) {
                case "first":
                    //先頭ページに戻る
                    xPage = 1;
                    break;
                case "prev":
                    //前ページに戻る
                    xPage--;
                    break;
                case "next":
                    //次ページに進む
                    xPage++;
                    break;
                case "last":
                    //最終ページに進む
                    xPage = vForm.page.options[vForm.page.length - 1].value - 0;
                    break;
                case "limit":
                    //表示件数変更
                    xPage = 1;
                    break;
                default:
                    //"page":ページ指定
                    break;
            }
            for (xIdx = 0; xIdx < xData.length; xIdx++) {
                if (xData[xIdx].name === "page") {
                    xData[xIdx].value = xPage;
                } else if (xData[xIdx].name === "limit") {
                    xData[xIdx].value = xLimit;
                }
            }
        }
        return xData;
    };

    //----- Ajax関連処理
    /**
     * jQuery.ajaxメソッドの代替処理（JSON利用）
     *
     * aspit.ajaxJSON(vParameterMap)
     * jQueryの処理に以下の処理を追加。
     * ・カスタムエラー画面(セッションタイムアウト含む)受信時の処理
     *
     * @param vParameterMap 以下の要素を持つオブジェクト
     *         {name        : 処理名（省略可）
     *         ,timeoutmsec : タイムアウトミリ秒
     *         ,url         : リクエストを送信する先のURL
     *         ,data        : サーバに送信する値
     *         ,success     : 通信が成功したときの処理（第一引数がJSONオブジェクト）
     *         ,error       : エラー時(タイムアウト含む)の処理（省略可）
     *         ,complete    : 通信が完了したときの処理（省略可）
     *         }
     */
    Aspit.prototype.ajaxJSON = function (vParameterMap) {
        var xOptions = {
            url: vParameterMap.url,
            data: vParameterMap.data,
            type: (vParameterMap.type ? vParameterMap.type : "POST"),
            timeout: (vParameterMap["timeoutmsec"] ? vParameterMap["timeoutmsec"] : 0),
            cache: false,
            dataType: "json"
        };
        xOptions["success"] = (function (vName, vFuncSuccess) {
            return function (data, textStatus, jqXHR) {
                aspit.log(data, vName);
                vFuncSuccess(data, textStatus, jqXHR);
            };
        })(vParameterMap.name, vParameterMap.success);

        xOptions["error"] = (function (vName, vFuncError) {
            return function (jqXHR, textStatus, errorThrown) {
                aspit.log(jqXHR, vName);
                aspit.log(errorThrown);
                if (jqXHR["responseJSON"] && ("spCode" in jqXHR["responseJSON"])) {
                    top.window.location.href = URL_ERROR + jqXHR["responseJSON"]["spCode"];
                    return;
                }
                if (jqXHR.responseText && (isDebug || jqXHR.responseText.indexOf("__ASPIT_CUSTOM_ERROR__") > -1)) {
                    //画面全体を受信したページに置換
                    $("html").empty().append(jqXHR.responseText);
                    return;
                }
                if (aspit.isFunction(vFuncError)) {
                    vFuncError(jqXHR, textStatus, errorThrown);
                }
            };
        })(vParameterMap.name, vParameterMap.error);

        xOptions["complete"] = (function (vFuncComplete) {
            return function (jqXHR, textStatus) {
                if (aspit.isFunction(vFuncComplete)) {
                    vFuncComplete(jqXHR, textStatus);
                }
            };
        })(vParameterMap.complete);
        $.ajax(xOptions);
    };
    /**
     * jQuery.loadメソッドの代替処理
     *
     * aspit.load(vParameterMap)
     * jQueryの処理に以下の処理を追加。
     * ・カスタムエラー画面(セッションタイムアウト含む)受信時の処理
     *
     * @param vParameterMap 以下の要素を持つオブジェクト
     *         {selector    : 処理対象のセレクタ（例："#divMeisai"）
     *         ,name        : 処理名（省略可）
     *         ,timeoutmsec : タイムアウトミリ秒
     *         ,url         : リクエストを送信する先のURL
     *         ,data        : サーバに送信する値
     *         ,success     : 通信が成功したときの処理（第一引数がJSONオブジェクト）
     *         ,error       : エラー時(タイムアウト含む)の処理（省略可）
     *         ,complete    : 通信が完了したときの処理（省略可）
     *         }
     */
    Aspit.prototype.load = function (vParameterMap) {
        var xFunc = (function (vName, vFuncSuccess, vFuncError, vFuncComplete) {
            return function (responseText, textStatus, jqXHR) {
                if (responseText && (jqXHR.responseText.indexOf("__ASPIT_CUSTOM_ERROR__") > -1)) {
                    //画面全体を受信したカスタムエラーページに置換
                    var $error_main = $(responseText).filter("#error_main");
                    if ($error_main.length) {
                        $("body").empty().addClass("error").append($error_main);
                    } else {
                        $("body").empty().append(responseText);
                    }
                    var title = "" + $(responseText).filter("title").text();
                    if (title) {
                        document.title = title;
                    }
                    return;
                }
                if (textStatus === "success") {
                    vFuncSuccess(responseText, textStatus, jqXHR);
                } else {
                    aspit.log(responseText, vName);
                    if (aspit.isFunction(vFuncError)) {
                        vFuncError(responseText, textStatus, jqXHR);
                    }
                }
                if (aspit.isFunction(vFuncComplete)) {
                    vFuncComplete(responseText, textStatus, jqXHR);
                }
            };
        })(vParameterMap.name, vParameterMap.success, vParameterMap.error, vParameterMap.complete);
        aspit.log(vParameterMap.data, vParameterMap.name);
        $.ajaxSetup({
            timeout: (vParameterMap["timeoutmsec"] ? vParameterMap["timeoutmsec"] : 0),
            type: "POST",
            cache: false
        });
        $(vParameterMap.selector).load
        (vParameterMap.url
            , vParameterMap.data
            , xFunc
        );
    };
    /**
     * PDFの表示処理
     *
     * aspit.showPdf(vFile, vTitle[, vWidth[, vHeight[, vOptions[, vIsFileServer]]]])
     *
     * @param {string}  vFile           ファイル名
     * @param {string}  vTitle          タイトル
     * @param {number}  [vWidth]        幅（省略可）
     * @param {number}  [vHeight]       高さ（省略可）
     * @param {object}  [vOptions]      その他のオプションさ（省略可）
     * @param {boolean} [vIsFileServer] ファイルサーバのPDFを表示の場合true
     */
    Aspit.prototype.showPdf = function (vFile, vTitle, vWidth, vHeight, vOptions, vIsFileServer) {
        var xFileServer = "0";
        if (vIsFileServer) {
            xFileServer = "1";
        }
        var xUrl = URL_SHOW_PDF + "?file=" + vFile + "&title=" + vTitle + "&fileServer=" + xFileServer;
        var xOptionMap = {
            "width": 900,
            "height": 600,
            "left": 50,
            "top": 50,
            "menubar": "no",
            "toolbar": "no",
            "location": "no",
            "status": "no",
            "resizable": "yes",
            "scrollbars": "no"
        };
        if (vWidth) {
            xOptionMap["width"] = vWidth;
        }
        if (vHeight) {
            xOptionMap["height"] = vHeight;
        }
        if (vOptions) {
            if ("left" in vOptions) {
                xOptionMap["left"] = vOptions["left"];
            }
            if ("top" in vOptions) {
                xOptionMap["top"] = vOptions["top"];
            }
            if ("menubar" in vOptions) {
                xOptionMap["menubar"] = vOptions["menubar"];
            }
            if ("toolbar" in vOptions) {
                xOptionMap["toolbar"] = vOptions["toolbar"];
            }
            if ("location" in vOptions) {
                xOptionMap["location"] = vOptions["location"];
            }
            if ("status" in vOptions) {
                xOptionMap["status"] = vOptions["status"];
            }
            if ("resizable" in vOptions) {
                xOptionMap["resizable"] = vOptions["resizable"];
            }
            if ("scrollbars" in vOptions) {
                xOptionMap["scrollbars"] = vOptions["scrollbars"];
            }
        }
        var xOption = "";
        _.each(xOptionMap, function (val, key) {
            if (xOption) {
                xOption += ",";
            }
            xOption += key + "=" + val;
        });
        window.open(xUrl, "", xOption);
    };
    /**
     * PDFの表示処理（ファイルサーバ用）
     *
     * aspit.showFileServerPdf(vFile, vTitle[, vWidth[, vHeight[, vOptions]]])
     *
     * @param {string} vFile      ファイル名
     * @param {string} vTitle     タイトル
     * @param {number} [vWidth]   幅（省略可）
     * @param {number} [vHeight]  高さ（省略可）
     * @param {object} [vOptions] その他のオプションさ（省略可）
     */
    Aspit.prototype.showFileServerPdf = function (vFile, vTitle, vWidth, vHeight, vOptions) {
        aspit.showPdf(vFile, vTitle, vWidth, vHeight, vOptions, true);
    };
}
// ASPIT共通ライブラリの初期化（初回のみ実行・ココマデ）


//----- 画面ロード時の初期処理
$(function () {
    //aspitグローバルオブジェクトの初期化
    aspit = new Aspit();

    //初期化完了まで処理待ち画像を表示
    aspit.openLoadingWait();

    //共通系のイベント割り当て処理
    aspit.bindAction();

    //画面個別の画面ロード時処理呼び出し
    if (aspit.isFunction(afOnloadOnce) && !afOnloadOnce()) {
        aspit.closeLoadingWait();
        return;
    }

    //画面個別の表示初期処理
    if (aspit.isFunction(asInitialize)) {
        asInitialize();
    } else {
        aspit.closeLoadingWait();
    }
});

