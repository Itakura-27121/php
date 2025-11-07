/*以下、グローバル変数定義 */
/*global formBackToMenu: false */
/*global formPortalTop: false */
/*global formSelectbox: false */
/*global formSearchLayer: false */
/*global formConfigurePdf: false */
/*global formConfigurePdfLayer: false */
/*global formDownloadPdf: false */
/*global formAspitFood: false */
/*global URL_BLANK: false */
/*global URL_ERROR: false */
/*global URL_DESCRIPTION: false */
/*global URL_SHOW_PDF: false */
/*global PROGRAMID: false */
/*global BASE_DATE: false */
/*global FC_MODE: false */
/*global KIGYO_TENPO: false */
/*global TENPO_KUBUN: false */
/*global CLIENT_DEVICE_NUMBER: false */
/*global isDebug: false */
/*global Decimal: false */
/*global useChatbot: false */
/*global useFullstar: false */
/*global CHATBOT_ID: false */
/*global CHATBOT_LG_ID: false */
/*global FULLSTAR_ID: false */
/*global FULLSTAR_USER_UUID: false */
/*global FULLSTAR_COMPANY_NAME: false */
/*global FULLSTAR_USER_NAME: false */
/*global FULLSTAR_USER_EMAIL: false */
/*global FULLSTAR_PLAN_NAME: false */
/*global FULLSTAR_TAG: false */
/*global ul_widget: false */
/*global fs: false */
// noinspection JSPotentiallyInvalidConstructorUsage

/**
 * Aspit業務基盤共通処理JavaScript関数群。
 *
 * このファイルの修正時は以下の２ファイルを更新すること！！
 * ・webroot\js\Food\aspit_Food.js.history
 * ・webroot\js\Food\aspit_Revision.php
 *
 * ★注意事項★
 * このファイルの一番最後に「画面ロード時の初期処理」があるので注意。
 *
 * @version 別ファイル参照
 */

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
 * @constructor moment
 *
 * @typedef {Object} MomentObj
 * @property {function} isValid  https://momentjs.com/docs/#/parsing/is-valid/
 * @property {function} year     https://momentjs.com/docs/#/get-set/year/
 * @property {function} month    https://momentjs.com/docs/#/get-set/month/
 * @property {function} date     https://momentjs.com/docs/#/get-set/date/
 * @property {function} day      https://momentjs.com/docs/#/get-set/day/
 * @property {function} add      https://momentjs.com/docs/#/manipulating/add/
 * @property {function} subtract https://momentjs.com/docs/#/manipulating/subtract/
 * @property {function} format   https://momentjs.com/docs/#/displaying/format/
 * @property {function} diff     https://momentjs.com/docs/#/displaying/difference/
 * @property {function} startOf  https://momentjs.com/docs/#/manipulating/start-of/
 * @property {function} isAfter  https://momentjs.com/docs/#/query/is-after/
 */

/**
 * decimal.jsの警告対策
 *
 * @typedef {Object} Decimal
 * @property {function} times
 * @property {function} dividedBy
 * @property {function} toNumber
 * @property {number} ROUND_DOWN
 * @property {number} ROUND_HALF_UP
 * @property {number} ROUND_UP
 */

/**
 * underscore.jsの警告対策
 *
 * @typedef {Object} _
 * @property {function} mixin
 * @property {object} str
 */

/**
 * fullstarの警告対策
 * @typedef {Object} fs
 * @property {function} clear
 * @property {function} show
 * @property {function} tracking
 * @property {function} survey
 * @property {function} guide
 * @property {function} checklist
 * @property {function} tooltip
 */

//----- デバイス定数
const DEVICE_PC = 1; // jshint ignore:line
// noinspection JSUnusedGlobalSymbols
const DEVICE_FEATURE_PHONE = 2; // jshint ignore:line
const DEVICE_SMARTPHONE = 4; // jshint ignore:line
const DEVICE_TABLET = 8; // jshint ignore:line
// noinspection JSUnusedGlobalSymbols
const DEVICE_IOS = 16; // jshint ignore:line
// noinspection JSUnusedGlobalSymbols
const DEVICE_ANDROID = 32; // jshint ignore:line
// noinspection JSUnusedGlobalSymbols
const DEVICE_WINMOBILE = 64; // jshint ignore:line
// noinspection JSUnusedGlobalSymbols
const DEVICE_VX_100 = 128; // jshint ignore:line
// noinspection JSUnusedGlobalSymbols
const DEVICE_IPHONE = 20; // jshint ignore:line
// noinspection JSUnusedGlobalSymbols
const DEVICE_IPAD = 24; // jshint ignore:line
// noinspection JSUnusedGlobalSymbols
const DEVICE_ANDROID_PHONE = 36; // jshint ignore:line
// noinspection JSUnusedGlobalSymbols
const DEVICE_ANDROID_TABLET = 40; // jshint ignore:line
// noinspection JSUnusedGlobalSymbols
const DEVICE_ANDROID_VX_100 = 168; // jshint ignore:line

//----- 端数処理方法の定数
const HASU_SHORI_METHOD_FLOOR = 0;
const HASU_SHORI_METHOD_ROUND = 1;
const HASU_SHORI_METHOD_CEILING = 2;


//----- グローバル初期処理
history.forward();
_.mixin(_.str.exports());
// moment.jsに日本語の曜日を設定
moment.lang("ja", {
    weekdays: ["日曜日", "月曜日", "火曜日", "水曜日", "木曜日", "金曜日", "土曜日"],
    weekdaysShort: ["日", "月", "火", "水", "木", "金", "土"]
});

//----- 上書き用関数にデフォルト実装をセット
if (typeof (afOnloadOnce) === "undefined") {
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
if (typeof (asInitialize) === "undefined") {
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
if (typeof (afConfirmForPageClosing) === "undefined") {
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
if (typeof (afConfirmCloseLayer) === "undefined") {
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
let Aspit;
if (typeof (window.Aspit) === "undefined") {
    // Aspit オブジェクトのコンストラクタ（何もしない）
    Aspit = function () {
        return this;
    };

    //ローカル変数（実質定数）
    const _COOKIE_NAME = "KEY=";
    //ローカル変数（getDateObj用）
    let _STANDARD_MIN_YEAR = 1900;
    let _STANDARD_MAX_YEAR = 2999;
    let _CALENDAR_CALL_CHANGE_EVENT = false;
    //ローカル変数（カレンダー関連）
    let _DefaultYear, _DefaultMonth, _DefaultDay, _CurrentDateObj, _CurrentYear, _CurrentMonth;
    //ローカル変数（数値入力レイヤ関連）
    let _InputNumber = null;
    let _InputNumberLayerInitialized = false;
    //ローカル変数（１回だけ呼び出すためのフラグ）
    let _touchScalableNo_First = true;

    //region ローカル関数
    /**
     * document.cookieを取得して、JSONオブジェクトにして返却する。
     *
     * @returns {{}} document.cookieのオブジェクト
     * @private
     */
    const _getCookieToJson = function () {
        let xText;
        const allCookies = document.cookie + ";";
        const position = allCookies.indexOf(_COOKIE_NAME);
        if (position !== -1) {
            const startIndex = position + _COOKIE_NAME.length;
            const endIndex = allCookies.indexOf(";", startIndex);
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
    /**
     * レイヤラッパーを取得して返却する。
     *
     * @param vLayerLevel      レイヤ階層値。１～３。
     * @return {*} レイヤラッパー
     * @private
     */
    const _getLayerWrapper = function (vLayerLevel) {
        switch (vLayerLevel - 0) {
            case 1:
                return $("#layerLevel1Container");
            case 2:
                return $("#layerLevel2Container");
            case 3:
                return $("#layerLevel3Container");
            default:
                aspit.log("vLayerLevelが不正です＝[" + vLayerLevel + "]", "_getLayerWrapper");
                return null;
        }
    };
    //endregion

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

    //region 画面初期表示処理系
    /**
     * 共通系のイベント割り当て処理。
     *
     * aspit.bindAction()
     */
    Aspit.prototype.bindAction = function () {
        const $idScrollBlock = $("#idScrollBlock");

        let clickEvent = "click";
        if (aspit.isSmartphone() || aspit.isTablet()) {
            clickEvent = "touchend";
        }
        //メニューに戻るの割り当て
        $(document).on(clickEvent, "#commandBackToMenu", function () {
            $("#commandBackToMenu").prop("disabled", true);
            //メニューに戻る（コマンドリスト）
            if (aspit.isFunction(afConfirmForPageClosing) && !afConfirmForPageClosing()) {
                window.setTimeout(function () {
                    //100ミリ秒後にdisabledを解除
                    $("#commandBackToMenu").prop("disabled", false);
                }, 100);
                return;
            }
            formBackToMenu.submit();
            window.setTimeout(function () {
                //100ミリ秒後にdisabledを解除
                $("#commandBackToMenu").prop("disabled", false);
            }, 100);
        });
        //ＴＯＰに戻るの割り当て
        $(document).on("click", "#commandBackToTop", function () {
            $("#commandBackToTop").prop("disabled", true);
            //ＴＯＰに戻る（コマンドリスト）
            if (aspit.isFunction(afConfirmForPageClosing) && !afConfirmForPageClosing()) {
                window.setTimeout(function () {
                    //100ミリ秒後にdisabledを解除
                    $("#commandBackToTop").prop("disabled", false);
                }, 100);
                return;
            }
            formPortalTop.submit();
            window.setTimeout(function () {
                //100ミリ秒後にdisabledを解除
                $("#commandBackToTop").prop("disabled", false);
            }, 100);
        });
        //（ウィンドウを）閉じるの割り当て
        $(document).on("click", "#commandWindowClose", function () {
            $("#commandWindowClose").prop("disabled", true);
            //閉じる（コマンドリスト）
            if (aspit.isFunction(afConfirmForPageClosing) && !afConfirmForPageClosing()) {
                window.setTimeout(function () {
                    //100ミリ秒後にdisabledを解除
                    $("#commandWindowClose").prop("disabled", false);
                }, 100);
                return;
            }
            window.close();
            window.setTimeout(function () {
                //（念のため）100ミリ秒後にdisabledを解除
                $("#commandWindowClose").prop("disabled", false);
            }, 100);
        });
        //帳票設定レイヤのボタンの割り当て
        $(document).on("click", "#configurePdf_actionClear", function () {
            $("#configurePdf_actionClear").prop("disabled", true);
            //クリアボタン（※実質リセット）
            formConfigurePdf.reset();
            window.setTimeout(function () {
                //100ミリ秒後にdisabledを解除
                $("#configurePdf_actionClear").prop("disabled", false);
            }, 100);
        });
        $(document).on("click", "#configurePdf_actionUpdate", function () {
            $("#configurePdf_actionUpdate").prop("disabled", true);
            //設定ボタン
            aspit.updateConfigurePdfLayer();
            window.setTimeout(function () {
                //100ミリ秒後にdisabledを解除
                $("#configurePdf_actionUpdate").prop("disabled", false);
            }, 100);
        });

        //項目説明レイヤの表示用
        $(document).on("click", ".description", function () {
            const xDescriptionId = $(this).find(".id").val();
            let $xLayerContainer = $("#" + xDescriptionId);
            if ($xLayerContainer.length === 0) {
                const xMergeData = [{"name": "descriptionId", "value": xDescriptionId}];
                const xData = aspit.getFormData(null, xMergeData, null);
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
        $("#layerLevel1Background").click(function () {
            aspit.closeLayer(1);
        });
        $("#layerLevel2Background").click(function () {
            aspit.closeLayer(2);
        });
        $("#layerLevel3Background").click(function () {
            aspit.closeLayer(3);
        });
        $(document).on(clickEvent, ".layer-closer-1", function () {
            aspit.closeLayer(1);
            return false;
        });
        $(document).on(clickEvent, ".layer-closer-2", function () {
            aspit.closeLayer(2);
            return false;
        });
        $(document).on(clickEvent, ".layer-closer-3, .layer-closer-description", function () {
            aspit.closeLayer(3);
            return false;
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
            const xDate = $(this).find(".calendar-date").val();
            if (xDate) {
                aspit.choiceDate(xDate);
            }
        });

        //ウィンドウスクロールイベントに処理紐づけ
        // MEMO：コマンド部は当面固定する。
        const $commandAnchor = $("#commandAnchor");
        $commandAnchor.addClass("fixed");
        // var commandAnchorTop = $commandAnchor.offset().top;
        $(window).scroll(function () {
            const scrollTop = jQuery(window).scrollTop();
            // if (scrollTop > commandAnchorTop) {
            //     $commandAnchor.addClass("fixed");
            // } else {
            //     $commandAnchor.removeClass("fixed");
            // }
            if (scrollTop <= 0) {
                $idScrollBlock.css("display", "none");
            } else {
                $idScrollBlock.css("display", "block");
            }
        });

        //スクロール用<div>押下時、一番上にスクロールさせる
        $idScrollBlock.on("click", function () {
            window.scrollTo(0, 0);
        });

        try {
            if (useChatbot) {
                //チャットボットの初期化を行う
                (function (c, n, s) {
                    if (c[n] === void 0) {
                        c["ULObject"] = n;
                        c[n] = c[n] || function () {
                            (c[n].q = c[n].q || []).push(arguments);
                        };
                        c[n].l = 1 * new Date();
                        const e = document.createElement("script");
                        e.async = 1;
                        e.src = s + "/chatbot.js";
                        const t = document.getElementsByTagName("script")[0];
                        t.parentNode.insertBefore(e, t);
                    }
                })(window, "ul_widget", "https://support-widget.userlocal.jp");
                ul_widget("init", {"id": CHATBOT_ID, "lg_id": CHATBOT_LG_ID});
            }
        } catch (e) {
            aspit.log(e, "aspit.bindAction()でエラー");
        }
        try {
            if (useFullstar) {
                //fullstarの初期化を行う
                fs.clear();
                fs.show(FULLSTAR_ID, FULLSTAR_USER_UUID, {
                    company_name: FULLSTAR_COMPANY_NAME,
                    user_name: FULLSTAR_USER_NAME,
                    user_email: FULLSTAR_USER_EMAIL,
                    plan_name: FULLSTAR_PLAN_NAME,
                    tags: FULLSTAR_TAG
                });
                fs.tracking();
                fs.survey();
                fs.guide();
                fs.checklist();
                fs.tooltip();
            }
        } catch (e) {
            aspit.log(e, "aspit.bindAction()でエラー");
        }
    };
    //endregion

    //region アクション関連
    /**
     * 検索条件の表示切替処理。
     *
     * aspit.toggleSearchBlock()
     *
     * @param {boolean} [vFlg] true:表示する、false:非表示にする、それ以外(省略含む):切替
     */
    Aspit.prototype.toggleSearchBlock = function (vFlg) {
        aspit.toggleTargetBlock($("#criteriaArea, #requestAdditionContainer"), "検索条件", $("#actionToggleCriteriaText"), $("#actionToggleCriteriaSymbol"), vFlg);
    };
    /**
     * ブロックの表示切替処理。
     *
     * aspit.toggleTargetBlock($target, buttonName, $buttonText, $buttonSymbol, vFlg)
     *
     * @param {object}  $target
     * @param {string}  buttonName    切替ボタン用の名称
     * @param {object}  $buttonText   切替ボタンのテキスト部のjQueryオブジェクト
     * @param {object}  $buttonSymbol 切替ボタンの「▲」「▼」部のjQueryオブジェクト
     * @param {boolean} [vFlg]        true:表示する、false:非表示にする、それ以外(省略含む):切替
     */
    Aspit.prototype.toggleTargetBlock = function ($target, buttonName, $buttonText, $buttonSymbol, vFlg) {
        let xSwitch;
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
    /**
     * 三角アイコン押下時の表示切替処理割り当て。
     *
     * aspit.addArrowButtonClickEvent(vArrowButtonSelector, vToggleTargetSelector)
     *
     * @param {function} vGetToggleTarget 表示切替対象要素のjQueryオブジェクトを返却する関数
     *
     * vGetToggleTargetの引数には押下された三角アイコン要素のjQueryオブジェクトが渡される
     * 例：ボタン、表示切替要素のIDの末尾に対応する 0埋め3桁 のIDを振っている場合
     *     vGetToggleTarget = function (vObj) {
     *         return $("#toggleTarget_" + substr(vObj.prop("id"), -3));
     *     }
     */
    Aspit.prototype.addArrowButtonClickEvent = function (vGetToggleTarget) {
        //スマホ以外は未サポート
        if (aspit.isSmartphone()) {
            $(document).on("touchend", ".arrow-button", function () {
                const $xToggleTarget = vGetToggleTarget($(this));
                if ($(this).hasClass("arrow-right")) {
                    //対象要素を表示
                    $xToggleTarget.removeClass("display-none");
                    $(this).addClass("arrow-down").removeClass("arrow-right");
                } else {
                    //対象要素を非表示化
                    $xToggleTarget.addClass("display-none");
                    $(this).addClass("arrow-right").removeClass("arrow-down");
                }
            });
        }
    };
    //endregion

    //region レイヤ等画面表示関連
    /**
     * 処理待ち画像を表示する。
     *
     * aspit.openLoadingWait()
     */
    Aspit.prototype.openLoadingWait = function () {
        $("#imageLoadingWait").show();
        $("#layerLoadingWaitBackground").show();
    };
    /**
     * 処理待ち画像を非表示にする。
     *
     * aspit.closeLoadingWait()
     */
    Aspit.prototype.closeLoadingWait = function () {
        $("#imageLoadingWait").hide();
        $("#layerLoadingWaitBackground").hide();
    };
    /**
     * 何もしない。互換の為、メソッド定義は残置する。
     */
    Aspit.prototype.resizeLoadingWait = function () {
    };
    /**
     * 指定階層レベルで標準レイヤを表示する。
     *
     * aspit.openLayer(vLayerLevel, vLayerTop, vLayerLeft)
     *
     * @param {*}       vLayerLevel  レイヤ階層値。１～３。
     * @param {number} [vLayerTop]   レイヤのTOP位置。省略可。
     * @param {number} [vLayerLeft]  レイヤのLEFT位置。省略可。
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
        const $xLayerContainer = $("#" + vLayerContainerId);
        let $xLayerBackground;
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
        let $xLayerContainer;
        let $xLayerWrapper;
        let $xLayerBackground;
        switch (vLayerLevel) {
            case 1:
                $xLayerContainer = $("#layerLevel1Container");
                $xLayerWrapper = $(".layer-container-1");
                $xLayerBackground = $("#layerLevel1Background");
                break;
            case 2:
                $xLayerContainer = $("#layerLevel2Container");
                $xLayerWrapper = $(".layer-container-2");
                $xLayerBackground = $("#layerLevel2Background");
                break;
            case 3:
                $xLayerContainer = $("#layerLevel3Container");
                $xLayerWrapper = $(".layer-container-3, .layer-description");
                $xLayerBackground = $("#layerLevel3Background");
                break;
            default:
                aspit.log("vLayerLevelが不正です＝[" + vLayerLevel + "]", "closeLayer");
                return;
        }
        //1ミリ秒後にレイヤを非表示にする
        window.setTimeout(() => {
            $xLayerContainer.empty();
            $xLayerWrapper.hide();
            $xLayerBackground.hide().removeAttr("style");
        }, 1);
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
        const $xPosition = jQuery(document);
        // 縦位置指定
        let xLayerTop = vLayerTop;
        if (xLayerTop || xLayerTop === 0) {
            $vLayerContainer.css("top", xLayerTop + "px");
        } else {
            xLayerTop = ($(window).height() - $vLayerContainer.outerHeight()) / 2;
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
        const $xPosition = jQuery(document);
        // 横位置指定
        let xLayerLeft = vLayerLeft;
        if (xLayerLeft || xLayerLeft === 0) {
            $vLayerContainer.css("left", xLayerLeft + "px");
        } else {
            xLayerLeft = ($(window).width() - $vLayerContainer.outerWidth()) / 2;
            if (xLayerLeft < 0) {
                xLayerLeft = 10;
            }
            $vLayerContainer.css("left", $xPosition.scrollLeft() + xLayerLeft);
        }
    };
    /**
     * 何もしない。互換の為、メソッド定義は残置する。
     */
    Aspit.prototype.resizeLayerBackground = function () {
    };
    //endregion

    //region クッキー処理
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
        const xJson = _getCookieToJson();
        xJson[vKey] = vValue;
        document.cookie = _COOKIE_NAME + encodeURIComponent(JSON.stringify(xJson)) + ";expires=Fri, 31-Dec-2030 23:59:59;";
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
        const xJson = _getCookieToJson();
        if (typeof xJson[vKey] !== "undefined") {
            return xJson[vKey];
        } else {
            return ((typeof vDefault !== "undefined") ? vDefault : "");
        }
    };
    //endregion

    //region 文字列関連ユーティリティ
    /**
     * 文字列の長さを、半角は1、全角は2、改行は2としてカウントする。
     *
     * aspit.getStringCount(value)
     *
     * @param {string} value カウント対象文字列。
     * @returns {number} カウント結果。
     */
    Aspit.prototype.getStringCount = function (value) {
        //改行をCrLfに統一
        const xValue = value.replace(/\r\n/g, "\n").replace(/\n/g, "\r\n");
        let count = 0;
        const length = xValue.length;
        for (let idx = 0; idx < length; idx++) {
            const char = xValue.charCodeAt(idx);
            if ((char >= 0x0 && char < 0x81) || (char === 0xf8f0) || (char >= 0xff61 && char < 0xffa0) || (char >= 0xf8f1 && char < 0xf8f4)) {
                count += 1;
            } else {
                count += 2;
            }
        }
        return count;
    };
    /**
     * 文字列の長さを、半角は1、全角は2、改行(\n)は1としてカウントする。
     * 改行を LF(\n) 基準でカウントする。
     * getStringCount() を参考にした実装。
     *
     * aspit.getStringCountByLf(value)
     *
     * @param {string} value カウント対象文字列。
     * @returns {number} カウント結果。
     */
    Aspit.prototype.getStringCountByLf = function (value) {
        // 改行を \n に統一（\r\n → \n）
        // 単独の \r も \n に統一（getStringCount() では未処理だが、本関数では新規で処理）
        const xValue = value.replace(/\r\n/g, "\n").replace(/\r/g, "\n");
        let count = 0;
        const length = xValue.length;
        for (let idx = 0; idx < length; idx++) {
            const char = xValue.charCodeAt(idx);
            if ((char >= 0x0 && char < 0x81) || (char === 0xf8f0) || (char >= 0xff61 && char < 0xffa0) || (char >= 0xf8f1 && char < 0xf8f4)) {
                count += 1;  // 半角（改行 \n も含む）
            } else {
                count += 2;  // 全角
            }
        }
        return count;
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 文字列内における文字を、指定した位置から指定した数以下だけ返す。ただし、半角は1、全角は2としてカウントする。
     *
     * aspit.getSubstrByStringCount(value, start[, length])
     *
     * startが負の数の場合、String.prototype.substr()とは異なり、エラーとなる。
     * lengthが０以下の場合、空の文字列を返す。
     * lengthの省略時は、start から文字列の最後までの文字を返す。
     *
     * 最初の端数の文字は含み、最後の端数の文字は含まない。
     * 例えば、aspit.getSubstrByStringCount("あいabうえお", 3, 7) → "いabう"
     *
     * @param {string}       value   切り出し対象文字列。
     * @param {number}       start   切り出し開始位置（０～）。
     * @param {null|number} [length] 取り出す文字の数。
     * @returns {string} 切り出した文字列
     */
    Aspit.prototype.getSubstrByStringCount = function (value, start, length) {
        if (start < 0) {
            throw "start is negative";
        }
        if (length < 0 || length === 0) {
            return "";
        }
        let count = 0;
        let result = "";
        let resultCount = 0;
        const limit = value.length;
        for (let idx = 0; idx < limit; idx++) {
            const char = value.charCodeAt(idx);
            let charCount;
            if ((char >= 0x0 && char < 0x81) || (char === 0xf8f0) || (char >= 0xff61 && char < 0xffa0) || (char >= 0xf8f1 && char < 0xf8f4)) {
                count += 1;
                charCount = 1;
            } else {
                count += 2;
                charCount = 2;
            }
            if (count > start) {
                if (length > 0 && resultCount + charCount > length) {
                    break;
                }
                result += value.charAt(idx);
                resultCount += charCount;
                if (resultCount >= length) {
                    break;
                }
            }
        }
        return result;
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
        let sign = value.charAt(0);
        let absoluteValue;
        if (sign === "-") {
            absoluteValue = value.substring(1);
        } else if (sign === "+") {
            sign = "";
            absoluteValue = value.substring(1);
        } else {
            sign = "";
            absoluteValue = value;
        }
        const position = absoluteValue.indexOf(".");
        let intString, decString;
        if (position === -1) {
            intString = absoluteValue;
            decString = "";
        } else {
            intString = absoluteValue.substring(0, position);
            decString = absoluteValue.substring(position + 1);
            if (intString === "") {
                intString = "0";
            }
            absoluteValue = intString + "." + decString;
            absoluteValue = absoluteValue.replace(/\.?0+$/, "");
        }
        return {"intDigit": intString.length, "decDigit": decString.length, "value": sign + absoluteValue};
    };
    /**
     * 時刻文字列の情報を取得する。
     *
     * aspit.getTimeData(value)
     *
     * @param {string} value 時刻文字列。時刻妥当性検証は行われない。
     * @returns {{hour: number, minute: number}} 時刻文字列の情報。
     */
    Aspit.prototype.getTimeData = function (value) {
        let hour;
        let minute;
        const position = value.indexOf(":");
        if (position === -1) {
            switch (value.length) {
                case 1:
                case 2:
                    hour = value - 0;
                    minute = 0;
                    break;
                case 3:
                    hour = value.substring(0, 1) - 0;
                    minute = value.substring(1) - 0;
                    break;
                case 4:
                    hour = value.substring(0, 2) - 0;
                    minute = value.substring(2) - 0;
                    break;
                default:
                    hour = NaN;
                    minute = NaN;
            }
        } else {
            const xArray = value.split(":");
            hour = xArray[0] - 0;
            minute = xArray[1] - 0;
        }
        return {"hour": hour, "minute": minute};
    };
    //endregion

    //region 日付関連ユーティリティ
    /**
     * 月度(yyyy/MM)の取得処理。
     *
     * aspit.getGetsudo(date, shimeDay, getsudoFlag)
     *
     * GetsudoTrait.php の getGetsudo() を基に実装。
     *
     * @param {string} date        入力日付。JS版は必ず"yyyy/MM/dd"形式で指定すること
     * @param {number} shimeDay    締日（1～28:指定日、99:月末日）。
     * @param {number} getsudoFlag 月度フラグ（0:開始月 1:終了月）。
     * @returns {string} 月度(yyyy/MM)。
     */
    Aspit.prototype.getGetsudo = function (date, shimeDay, getsudoFlag) {
        /** @var MomentObj */
        const xMoment = moment(date, "YYYY/MM/DD");
        if (+shimeDay === 99) {
            return xMoment.format("YYYY/MM");
        } else {
            if (+getsudoFlag === 1) {
                if (xMoment.date() <= +shimeDay) {
                    return xMoment.format("YYYY/MM");
                } else {
                    return xMoment.startOf("month").add(1, "month").format("YYYY/MM");
                }
            } else {
                if (xMoment.date() <= +shimeDay) {
                    return xMoment.startOf("month").subtract(1, "month").format("YYYY/MM");
                } else {
                    return xMoment.format("YYYY/MM");
                }
            }
        }
    };
    /**
     * 月度開始日、月度終了日(yyyy/MM/dd)の取得処理。
     *
     * aspit.getGetsudoDate(getsudo, shimeDay, getsudoFlag)
     *
     * GetsudoTrait.php の getGetsudoDate() を基に実装。
     *
     * @param {string} getsudo     入力月度(yyyy/MM)。
     * @param {number} shimeDay    締日（1～28:指定日、99:月末日）。
     * @param {number} getsudoFlag 月度フラグ（0:開始月 1:終了月）。
     * @returns {array} ['from': 月度開始日(yyyy/MM/dd), 'to': 月度終了日(yyyy/MM/dd)]。
     */
    Aspit.prototype.getGetsudoDate = function (getsudo, shimeDay, getsudoFlag) {
        if (+shimeDay === 99) {
            return {
                "from": new moment(getsudo + "/01").format("YYYY/MM/DD")
                , "to": new moment(getsudo + "/01").add("months", 1).subtract("days", 1).format("YYYY/MM/DD")
            };
        } else {
            if (+getsudoFlag === 1) {
                //指定年月の前月～当月
                return {
                    "from": new moment(getsudo + "/" + shimeDay).subtract("months", 1).add("days", 1).format("YYYY/MM/DD")
                    , "to": new moment(getsudo + "/" + shimeDay).format("YYYY/MM/DD")
                };
            } else {
                //指定年月の当月～翌月
                return {
                    "from": new moment(getsudo + "/" + shimeDay).add("days", 1).format("YYYY/MM/DD")
                    , "to": new moment(getsudo + "/" + shimeDay).add("months", 1).format("YYYY/MM/DD")
                };
            }
        }
    };
    /**
     * 指定日付に対する、月度開始日、月度終了日(yyyy/MM/dd)の取得処理。
     *
     * aspit.getGetsudo(date, shimeDay)
     *
     * GetsudoTrait.php の getGetsudoDateByDate() を基に実装。
     *
     * @param {string} date        入力日付。"today"でシステム日付。
     * @param {number} shimeDay    締日（1～28:指定日、99:月末日）。
     * @returns {array} ['from': 月度開始日(yyyy/MM/dd), 'to': 月度終了日(yyyy/MM/dd)]。
     */
    Aspit.prototype.getGetsudoDateByDate = function (date, shimeDay) {
        //No.18_015 2019/06/05 時点で未使用のため未実装。必ずエラーとする。
        //実装が必要になった場合は GetsudoTrait.php の getgetsudoDateByDate() を基に実装すること。
        throw new Error("aspit.getGetsudoDateByDate(" + date + ", " + shimeDay + ")：未実装です。");
    };
    //endregion

    //region 数値関連ユーティリティ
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

        //一度誤差丸めを行う
        // noinspection JSClosureCompilerSyntax
        let xDecValue = new Decimal(value);
        xDecValue = xDecValue.times(Math.pow(10, digit + 3));
        //端数桁数＋３桁で四捨五入しておく
        Decimal.set({rounding: Decimal.ROUND_HALF_UP});
        xDecValue = xDecValue.round();

        //目的の端数桁数に合わせる
        xDecValue = xDecValue.dividedBy(1000);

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
        return xDecValue.dividedBy(Math.pow(10, digit)).toNumber();
    };

    // noinspection JSUnusedGlobalSymbols
    /**
     * 店舗単価の計算処理を行う。
     *
     * aspit.calculateTenpoTanka(honbuBaika, tenpoTankaKubun, tenpoBaika, useVmTanka, upRate, upKingaku, hasuDigit, hasuMethod)
     *
     * 端数処理方法・端数桁数 が[M_店舗仕入単価端数設定]の[端数処理区分]、[端数桁数]とは異なることに注意。
     *
     * @param {string|number}  honbuBaika      本部売価
     * @param {string|number}  tenpoTankaKubun 店舗単価適用区分
     * @param {string|number}  tenpoBaika      店舗売価
     * @param {number|boolean} useVmTanka      VM単価の使用判断
     * @param {string|number}  upRate          UP率
     * @param {string|number}  upKingaku       UP額
     * @param {string|number}  hasuDigit       端数処理方法（0(Floor):切捨て、1(Round):四捨五入、2(Ceiling): 切上げ）
     * @param {string|number}  hasuMethod      端数桁数（0:1の位まで有効、1:小数第1位まで有効、2:小数第2位まで有効）
     * @return {number}
     */
    Aspit.prototype.calculateTenpoTanka = function (honbuBaika, tenpoTankaKubun, tenpoBaika, useVmTanka, upRate, upKingaku, hasuDigit, hasuMethod) {
        if (useVmTanka) {
            //「本部売価 × UP率 ＋ UP額」を端数処理
            return aspit.calculateHasuByDigit(((+honbuBaika) * (+upRate) + (+upKingaku)), +hasuDigit, +hasuMethod);
        } else {
            switch (+tenpoTankaKubun) {
                case 0:
                    //0:UP率(%)＝＞「本部売価 × ( 1 + (店舗売価 / 100))」＝＞「(本部売価) + (本部売価 * 店舗売価 / 100)」
                    return aspit.calculateHasuByDigit(((+honbuBaika) + ((+honbuBaika) * (+tenpoBaika) / 100)), 2, HASU_SHORI_METHOD_ROUND);
                case 1:
                    //1:UP金額＝＞「本部売価 + 店舗売価」
                    return (+honbuBaika) + (+tenpoBaika);
                default:
                    //2:金額
                    return (+tenpoBaika);
            }
        }
    };

    /**
     * 数値→カンマ編集文字列
     *
     * aspit.numberFormat(value[, digit[, noComma]])
     *
     * @param {number}   value    計算対象数値
     * @param {number}  [digit]   小数部桁数（未指定時は整数）
     * @param {boolean} [noComma] 小数部桁数の正規化のみでカンマを付加しない場合true
     * @return {string} カンマ編集文字列（例：-12,345.6789・非数値の場合NaN）
     */
    Aspit.prototype.numberFormat = function (value, digit, noComma) {
        let xStr = "" + value;
        if (digit) {
            if (digit > 0) {
                xStr = "" + Math.round(value * Math.pow(10, digit)) / Math.pow(10, digit);
            }
        }
        let xIndexOfPoint = xStr.indexOf(".");
        if (xIndexOfPoint < 0) {
            xIndexOfPoint = xStr.length;
        }
        let xIdx;
        let xResult = xStr.substring(xIndexOfPoint, xStr.length);
        for (xIdx = 0; xIdx < xIndexOfPoint; xIdx++) {
            const xChar = xStr.substring(xIndexOfPoint - 1 - xIdx, xIndexOfPoint - 1 - xIdx + 1);
            if (xChar < "0" || xChar > "9") {
                xResult = xStr.substring(0, xIndexOfPoint - xIdx) + xResult;
                break;
            }
            if (!noComma) {
                if (xIdx > 0 && xIdx % 3 === 0) {
                    xResult = "," + xResult;
                }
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

    // noinspection JSUnusedGlobalSymbols
    /**
     * 数値入力レイヤ（ソフトウェアキーボード）表示用の紐づけ処理。
     *
     * aspit.bindInputNumber($vLabel, $vField, vName, vIntDigit[, vDecDigit[, vAllowNegative[, vCallback[, vLayerLevel[, vLayerTop[, vLayerLeft]]]]]])
     *
     * @param {object}    $vLabel         表示ラベルのjQueryオブジェクト。通常<div class="number-text">
     * @param {object}    $vField         値格納用フィールドのjQueryオブジェクト。通常<input type="hidden">
     * @param {string}    vName           名称
     * @param {number}    vIntDigit       整数部桁数。最大値40。
     * @param {number}   [vDecDigit]      小数部桁数。省略時0、最大値9。
     * @param {boolean}  [vAllowNegative] マイナス可否。true:マイナス値可能。
     * @param {function} [vCallback]      確定ボタン押下後に呼び出されるコールバック処理
     * @param {number}   [vLayerLevel]    数値入力レイヤ階層値（省略時3）
     * @param {number}   [vLayerTop]      レイヤのTOP位置。省略可。
     * @param {number}   [vLayerLeft]     レイヤのLEFT位置。省略可。
     * @return {boolean} 紐づけ成否
     */
    Aspit.prototype.bindInputNumber = function ($vLabel, $vField, vName, vIntDigit, vDecDigit, vAllowNegative, vCallback, vLayerLevel, vLayerTop, vLayerLeft) {
        //パラメータチェック兼xOptions初期化
        const xOptions = aspit.initializeInputNumberOptions($vLabel, $vField, vName, vIntDigit, vDecDigit, vAllowNegative, vCallback, vLayerLevel, vLayerTop, vLayerLeft);
        if (!xOptions) {
            return false;
        }

        /**
         * 表示ラベルdivの押下時、数値入力用レイヤを表示する
         */
        xOptions.$label.on("click", function () {
            //数値入力レイヤの表示前処理
            _InputNumber = xOptions;
            _InputNumber.overWritable = true;
            const xText = aspit.removeComma(aspit.trim(xOptions.$label.text()));
            if (xText !== "" && isFinite(xText)) {
                aspit.updateInputNumberValue(xText, false);
            } else {
                aspit.updateInputNumberValue("0", true);
            }
            $("#inputNumber_nameLabel").text(_InputNumber.name);
            $("#inputNumber_inputMinus").css("opacity", (_InputNumber.allowNegative ? "1.0" : "0.4"));
            $("#inputNumber_inputDecimal").css("opacity", ((_InputNumber.decDigit > 0) ? "1.0" : "0.4"));
            _InputNumber.$label.addClass("number-text-current");
            const xOriginalFunc = afConfirmCloseLayer;
            // noinspection JSUndeclaredVariable
            afConfirmCloseLayer = function () {
                _InputNumber.$label.removeClass("number-text-current");
                const xResult = xOriginalFunc();
                // noinspection JSUndeclaredVariable
                afConfirmCloseLayer = xOriginalFunc;
                return xResult;
            };
            //数値入力レイヤの表示
            aspit.openLayerById("layerInputNumberContainer", _InputNumber.layerLevel, _InputNumber.layerTop, _InputNumber.layerLeft);
        });
        return true;
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 数値入力レイヤ（ソフトウェアキーボード）の直接表示処理。
     *
     * aspit.bindInputNumber() と比べると画面側の使い方に注意が必要な代わり、初期化処理の性能が有利。
     * $vLabel、$vFieldの指定が低速にならないように注意すること。
     *
     * aspit.openInputNumberLayer($vLabel, $vField, vName, vIntDigit[, vDecDigit[, vAllowNegative[, vCallback[, vLayerLevel[, vLayerTop[, vLayerLeft]]]]]])
     *
     * @param {object}    $vLabel         表示ラベルのjQueryオブジェクト。通常<div class="number-text">
     * @param {object}    $vField         値格納用フィールドのjQueryオブジェクト。通常<input type="hidden">
     * @param {string}    vName           名称
     * @param {number}    vIntDigit       整数部桁数。最大値40。
     * @param {number}   [vDecDigit]      小数部桁数。省略時0、最大値9。
     * @param {boolean}  [vAllowNegative] マイナス可否。true:マイナス値可能。
     * @param {function} [vCallback]      確定ボタン押下後に呼び出されるコールバック処理
     * @param {number}   [vLayerLevel]    数値入力レイヤ階層値（省略時3）
     * @param {number}   [vLayerTop]      レイヤのTOP位置。省略可。
     * @param {number}   [vLayerLeft]     レイヤのLEFT位置。省略可。
     * @return {boolean} レイヤ表示成否
     */
    Aspit.prototype.openInputNumberLayer = function ($vLabel, $vField, vName, vIntDigit, vDecDigit, vAllowNegative, vCallback, vLayerLevel, vLayerTop, vLayerLeft) {
        //パラメータチェック兼xOptions初期化
        const xOptions = aspit.initializeInputNumberOptions($vLabel, $vField, vName, vIntDigit, vDecDigit, vAllowNegative, vCallback, vLayerLevel, vLayerTop, vLayerLeft);
        if (!xOptions) {
            return false;
        }
        //数値入力レイヤの表示前処理
        _InputNumber = xOptions;
        _InputNumber.overWritable = true;
        const xText = aspit.removeComma(aspit.trim(xOptions.$label.text()));
        if (xText !== "" && isFinite(xText)) {
            aspit.updateInputNumberValue(xText, false);
        } else {
            aspit.updateInputNumberValue("0", true);
        }
        $("#inputNumber_nameLabel").text(_InputNumber.name);
        $("#inputNumber_inputMinus").css("opacity", (_InputNumber.allowNegative ? "1.0" : "0.4"));
        $("#inputNumber_inputDecimal").css("opacity", ((_InputNumber.decDigit > 0) ? "1.0" : "0.4"));
        _InputNumber.$label.addClass("number-text-current");
        const xOriginalFunc = afConfirmCloseLayer;
        // noinspection JSUndeclaredVariable
        afConfirmCloseLayer = function () {
            _InputNumber.$label.removeClass("number-text-current");
            const xResult = xOriginalFunc();
            // noinspection JSUndeclaredVariable
            afConfirmCloseLayer = xOriginalFunc;
            return xResult;
        };
        //数値入力レイヤの表示
        aspit.openLayerById("layerInputNumberContainer", _InputNumber.layerLevel, _InputNumber.layerTop, _InputNumber.layerLeft);
    };
    /**
     * 数値入力レイヤ（ソフトウェアキーボード）の初期化処理（内部用関数）。
     *
     * aspit.initializeInputNumberOptions($vLabel, $vField, vName, vIntDigit[, vDecDigit[, vAllowNegative[, vCallback[, vLayerLevel[, vLayerTop[, vLayerLeft]]]]]])
     *
     * @param {object}    $vLabel         表示ラベルのjQueryオブジェクト。通常<div class="number-text">
     * @param {object}    $vField         値格納用フィールドのjQueryオブジェクト。通常<input type="hidden">
     * @param {string}    vName           名称
     * @param {number}    vIntDigit       整数部桁数。最大値40。
     * @param {number}   [vDecDigit]      小数部桁数。省略時0、最大値9。
     * @param {boolean}  [vAllowNegative] マイナス可否。true:マイナス値可能。
     * @param {function} [vCallback]      確定ボタン押下後に呼び出されるコールバック処理
     * @param {number}   [vLayerLevel]    数値入力レイヤ階層値（省略時3）
     * @param {number}   [vLayerTop]      レイヤのTOP位置。省略可。
     * @param {number}   [vLayerLeft]     レイヤのLEFT位置。省略可。
     * @return {null|object} 内部用オブジェクト
     */
    Aspit.prototype.initializeInputNumberOptions = function ($vLabel, $vField, vName, vIntDigit, vDecDigit, vAllowNegative, vCallback, vLayerLevel, vLayerTop, vLayerLeft) {
        //パラメータチェック兼xOptions初期化
        const xOptions = {
            "$label": null,
            "$field": null,
            "name": "",
            "intDigit": 50,
            "decDigit": 0,
            "allowNegative": false,
            "callback": null,
            "layerLevel": 3,
            "layerTop": null,
            "layerLeft": null,
            "clearFlag": false,
            "overWritable": true,
            "value": ""
        };
        if ($vLabel && $vLabel.length === 1) {
            $vLabel.text(aspit.removeComma(aspit.trim($vLabel.text())));
            xOptions.$label = $vLabel;
            const xText = xOptions.$label.text();
            if (xText !== "" && isFinite(xText)) {
                xOptions.value = xText;
                xOptions.clearFlag = false;
            } else {
                xOptions.value = "0";
                xOptions.clearFlag = true;
            }
        } else {
            return null;
        }
        if ($vField && $vField.length === 1) {
            xOptions.$field = $vField;
        } else {
            return null;
        }
        if (vName) {
            xOptions.name = vName;
        } else {
            return null;
        }
        if (isFinite(vIntDigit) && vIntDigit >= 0 && vIntDigit <= 40) {
            xOptions.intDigit = vIntDigit;
        } else {
            return null;
        }
        if (isFinite(vDecDigit) && vDecDigit >= 0 && vDecDigit <= 9) {
            xOptions.decDigit = vDecDigit;
        }
        if (vAllowNegative) {
            xOptions.allowNegative = true;
        }
        if (aspit.isFunction(vCallback)) {
            xOptions.callback = vCallback;
        }
        if (vLayerLevel) {
            switch (vLayerLevel) {
                case 1:
                case 2:
                case 3:
                    xOptions.layerLevel = vLayerLevel;
                    break;
                default:
                    return null;
            }
        }
        if (isFinite(vLayerTop) && vLayerTop >= 0) {
            xOptions.layerTop = vLayerTop;
        }
        if (isFinite(vLayerLeft) && vLayerLeft >= 0) {
            xOptions.layerLeft = vLayerLeft;
        }

        if (!_InputNumberLayerInitialized) {
            /**
             * 初期化処理の初回に数値入力用レイヤの初期化を行う
             * ・閉じるボタン押下時：レイヤを閉じる。
             * ・クリアボタン押下時："0"を設定する。
             * ・マイナスボタン押下時：現在が"0"ならば"-"を設定する。
             * ・小数点ボタン：まだ小数点が未設定ならば小数点を追加する。
             * ・数字ボタン：現在が"0"ならば、選択された数字に置き換える。そうでないならば数字を追加する。
             * ・確定ボタン：表示ラベルdivと値格納用フィールドに現在の入力値を設定してレイヤを閉じる。
             */
            //・閉じるボタン
            $("#inputNumber_actionClose").on({
                "click": function () {
                    aspit.closeLayer(_InputNumber.layerLevel);
                }
            });
            //・クリアボタン
            $("#inputNumber_actionClear").on({
                "touchstart": function () {
                    $(this).addClass("light-color");
                },
                "touchend": function () {
                    $(this).removeClass("light-color");
                    //"0"にする
                    aspit.updateInputNumberValue("0", true);
                    _InputNumber.overWritable = true;
                }
            });
            //・マイナスボタン
            $("#inputNumber_inputMinus").on({
                "touchstart": function () {
                    if (_InputNumber.allowNegative) {
                        $(this).addClass("light-color");
                    }
                },
                "touchend": function () {
                    if (_InputNumber.allowNegative) {
                        $(this).removeClass("light-color");
                        if (_InputNumber.overWritable || _InputNumber.value === "0") {
                            //"-"にする
                            aspit.updateInputNumberValue("-", false);
                            _InputNumber.overWritable = false;
                        }
                    }
                }
            });
            //・小数点ボタン
            $("#inputNumber_inputDecimal").on({
                "touchstart": function () {
                    if (_InputNumber.decDigit > 0) {
                        $(this).addClass("light-color");
                    }
                },
                "touchend": function () {
                    if (_InputNumber.decDigit > 0) {
                        $(this).removeClass("light-color");
                        if (_InputNumber.overWritable) {
                            aspit.updateInputNumberValue("0.", false);
                        } else {
                            if (_InputNumber.value.indexOf(".") === -1) {
                                //"."を追加する
                                aspit.updateInputNumberValue(_InputNumber.value + ".", false);
                            }
                        }
                        _InputNumber.overWritable = false;
                    }
                }
            });
            //・数字ボタン
            $("#inputNumber_panel").find("div.input-number-button-number").on({
                "touchstart": function () {
                    $(this).addClass("light-color");
                },
                "touchend": function () {
                    $(this).removeClass("light-color");
                    const xInputValue = $(this).text() + "";
                    if (_InputNumber.overWritable || _InputNumber.value === "0") {
                        //置き換える
                        aspit.updateInputNumberValue(xInputValue, false);
                    } else {
                        //追加する
                        const xValue = _InputNumber.value + xInputValue;
                        const xNumericData = aspit.getNumericData(xValue);
                        if (xNumericData["intDigit"] <= _InputNumber.intDigit && xNumericData["decDigit"] <= _InputNumber.decDigit) {
                            aspit.updateInputNumberValue(xValue, false);
                        }
                    }
                    _InputNumber.overWritable = false;
                }
            });
            //・確定ボタン
            $("#inputNumber_actionSave").on({
                "touchstart": function () {
                    $(this).addClass("light-color");
                },
                "touchend": function () {
                    $(this).removeClass("light-color");
                },
                "click": function () {
                    //数値判定
                    const value = _InputNumber.value;
                    if (!aspit.isValidNumeric(value)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, _InputNumber.name));
                        aspit.updateInputNumberValue("0", true);
                        return;
                    }
                    const numericData = aspit.getNumericData(value);
                    if (numericData["intDigit"] > _InputNumber.intDigit) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_DIGIT, _InputNumber.name, _InputNumber.intDigit));
                        return;
                    }
                    if (numericData["decDigit"] > _InputNumber.decDigit) {
                        if (_InputNumber.decDigit === 0) {
                            alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_DECIMAL, _InputNumber.name));
                        } else {
                            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_DEC_DIGIT, _InputNumber.name, _InputNumber.intDigit));
                        }
                        return;
                    }
                    //判定ＯＫ－＞起動元に反映＆レイヤを閉じる
                    if (_InputNumber.clearFlag) {
                        _InputNumber.$label.text("");
                        _InputNumber.$field.val("");
                    } else {
                        _InputNumber.$label.text(numericData.value);
                        _InputNumber.$field.val(numericData.value);
                    }
                    if (aspit.isFunction(_InputNumber.callback)) {
                        _InputNumber.callback();
                    }
                    aspit.closeLayer(_InputNumber.layerLevel);
                }
            });
            _InputNumberLayerInitialized = true;
            /**
             * 数値入力用レイヤの初期化・・・ココマデ
             */
        }
        if (_touchScalableNo_First) {
            aspit.touchScalableNo();
        }

        return xOptions;
    };
    /**
     * 数値入力レイヤ（ソフトウェアキーボード）の表示数値の更新処理（内部用関数）。
     *
     * aspit.updateInputNumberValue(vValue, vClearFlag)
     *
     * @param {string}  vValue     更新用の値
     * @param {boolean} vClearFlag クリア処理かどうか
     */
    Aspit.prototype.updateInputNumberValue = function (vValue, vClearFlag) {
        _InputNumber.value = vValue;
        _InputNumber.clearFlag = vClearFlag;
        const $numberField = $("#inputNumber_numberField");
        $numberField.text(_InputNumber.value);
        const xLen = _InputNumber.value.length;
        let xFontSize;
        if (xLen > 17) {
            xFontSize = "10pt";
        } else if (xLen > 14) {
            xFontSize = "14pt";
        } else if (xLen > 12) {
            xFontSize = "17pt";
        } else {
            xFontSize = "20pt";
        }
        $numberField.css("fontSize", xFontSize);
    };
    //endregion

    //region 変換系ユーティリティ
    /**
     * 文字列「\n」を文字列「<br>」に変換する。
     *
     * aspit.lfToBr(value)
     *
     * @param {string} value 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.lfToBr = function (value) {
        if (typeof value !== "string") {
            value = "" + value;
        }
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
     * @param {string} value 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.zenkakuToHankaku = function (value) {
        if (typeof value !== "string") {
            value = "" + value;
        }
        //文字コードシフトで変換
        let xValue = value.replace(/[！-～]/g, function (vStr) {
            return String.fromCharCode(vStr.charCodeAt(0) - 0xFEE0);
        });
        //個別対応記号を変換
        const patternMapList = [
            {"pattern": /”/g, "replacement": "\""},
            {"pattern": /’/g, "replacement": "'"},
            {"pattern": /‘/g, "replacement": "`"},
            {"pattern": /￥/g, "replacement": "\\"},
            {"pattern": /　/g, "replacement": " "},
            {"pattern": /〜/g, "replacement": "~"}
        ];
        for (let xIdx = 0; xIdx < patternMapList.length; xIdx++) {
            xValue = xValue.replace(patternMapList[xIdx].pattern, patternMapList[xIdx].replacement);
        }
        return xValue;
    };
    /**
     * 検索文字列を置換文字列に置き換える。
     * （通常のreplaceでは先頭一つ目しか置換されないが、この関数では全て置換される。）
     *
     * aspit.replace(value)
     *
     * @param {string} search 検索文字列。
     * @param {string} replace 置換文字列。
     * @param {string} value 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.replace = function (search, replace, value) {
        if (typeof search !== "string") {
            search = "" + search;
        }
        if (typeof replace !== "string") {
            replace = "" + replace;
        }
        if (typeof value !== "string") {
            value = "" + value;
        }
        return value.replace(new RegExp(search, "g"), replace);
    };
    /**
     * 先頭および末尾の連続する「半角空白・タブ文字・全角空白」を除去する。
     *
     * aspit.trim(value)
     *
     * @param {string} value 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.trim = function (value) {
        if (typeof value !== "string") {
            value = "" + value;
        }
        return value.replace(/^[\s　]+|[\s　]+$/g, "");
    };
    /**
     * シングルクォート「'」、ダブルクォート「"」を除去する。
     *
     * aspit.removeQuote(value)
     *
     * @param {string} value 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.removeQuote = function (value) {
        if (typeof value !== "string") {
            value = "" + value;
        }
        return value.replace(/['"]/g, "");//'
    };
    /**
     * カンマ「,」を除去する。
     *
     * aspit.removeComma(value)
     *
     * @param {string} value 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.removeComma = function (value) {
        if (typeof value !== "string") {
            value = "" + value;
        }
        return value.replace(/,/g, "");
    };
    /**
     * 中括弧「{」、「}」を除去する。
     *
     * aspit.removeBracket(value)
     *
     * @param {string} value 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.removeBracket = function (value) {
        if (typeof value !== "string") {
            value = "" + value;
        }
        return value.replace(/[{}]/g, "");
    };
    /**
     * ファイル名に使用不可の文字「\/:*?"<>|」を除去する。
     *
     * aspit.removeFileSpecial(value)
     *
     * @param {string} value 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.removeFileSpecial = function (value) {
        if (typeof value !== "string") {
            value = "" + value;
        }
        return value.replace(/[\\/:*?"<>|]/g, "");//"
    };
    /**
     * サロゲートペア文字を除去する。
     *
     * aspit.removeSurrogatePair(value)
     *
     * @param {string} value 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.removeSurrogatePair = function (value) {
        let result = "";
        for (let idx = 0; idx < value.length; idx++) {
            const xCharCode1 = value.charCodeAt(idx);
            let xCharCode2 = 0;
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
     * @param {string} value  変換元文字列。
     * @param {object} [rule] 変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {string} 変換後のvalue。
     */
    Aspit.prototype.convertByRule = function (value, rule) {
        if (!rule) {
            rule = {};
        }
        const trim = ("trim" in rule) ? rule["trim"] : aspit.defaultConvertRule["trim"];
        const removeQuote = ("removeQuote" in rule) ? rule["removeQuote"] : aspit.defaultConvertRule["removeQuote"];
        const removeComma = ("removeComma" in rule) ? rule["removeComma"] : aspit.defaultConvertRule["removeComma"];
        const removeBracket = ("removeBracket" in rule) ? rule["removeBracket"] : aspit.defaultConvertRule["removeBracket"];
        const removeFileSpecial = ("removeFileSpecial" in rule) ? rule["removeFileSpecial"] : aspit.defaultConvertRule["removeFileSpecial"];
        const removeSurrogatePair = ("removeSurrogatePair" in rule) ? rule["removeSurrogatePair"] : aspit.defaultConvertRule["removeSurrogatePair"];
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
    //endregion

    //region 判断系ユーティリティ
    /**
     * 入力有無判定。
     *
     * aspit.notEmpty(value[, rule])
     *
     * @param {string} value  判定対象文字列。
     * @param {object} [rule] 変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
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
     * @param {string} value 判定対象文字列。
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
     * @param {string} value 判定対象文字列。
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
     * @param {string} value 判定対象文字列。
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
     * @param {string} value 判定対象文字列。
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
     * @param {string} value 判定対象文字列。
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
     * @param {string} value     判定対象文字列。
     * @param {number} maxLength 最大長（※全角文字を2文字で数える）。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidMaxLength = function (value, maxLength) {
        return (aspit.getStringCount(value) <= maxLength);
    };
    /**
     * 文字列の最大長チェック（改行を1文字としてカウント）。
     * isValidMaxLength() を参考にした実装。
     *
     * aspit.isValidMaxLengthByLf(value, maxLength)
     *
     * @param {string} value     判定対象文字列。
     * @param {number} maxLength 最大長（※全角文字を2文字、改行を1文字で数える）。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidMaxLengthByLf = function (value, maxLength) {
        return (aspit.getStringCountByLf(value) <= maxLength);
    };
    /**
     * 数値判定。
     *
     * aspit.isValidNumeric(value)
     *
     * @param {string} value 判定対象文字列。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidNumeric = function (value) {
        value = aspit.trim(value);
        if (value === "") {
            return true;
        }
        if (/^[+-].+/.test(value)) {
            //先頭に符号が含まれていた場合取り除く
            value = value.substring(1);
        }
        const matchOfPoint = value.match(/\./g);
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
     * @param {string}  year        判定対象文字列・年。
     * @param {string}  month       判定対象文字列・月。
     * @param {string}  day         判定対象文字列・日。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidDate = function (year, month, day) {
        if (year === "" && month === "" && day === "") {
            return true;
        }
        if (year === "" || month === "" || day === "") {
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
     * @param {string}  value     判定対象文字列。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidTime = function (value) {
        value = aspit.trim(value);
        if (value === "") {
            return true;
        }
        const timeData = aspit.getTimeData(value);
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
     * @param {object} $target  判定対象のセレクトボックス要素。
     * @param {array}  [ngList] 未選択扱いとする値の配列。省略時は["0"]。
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
                    const list = $target.val();
                    for (let idx = 0; idx < list.length; idx++) {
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
     * @param {*} vObj 判断対象のオブジェクト
     * @returns {boolean} vObjが関数の場合true
     */
    Aspit.prototype.isFunction = function (vObj) {
        return (typeof (vObj) === "function");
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
     * @param {*} vDeviceType デバイス種別定数
     * @returns {boolean} デバイスが指定に合致する場合true
     */
    Aspit.prototype.eqDeviceType = function (vDeviceType) {
        const xBitAnd = ((vDeviceType - 0) & CLIENT_DEVICE_NUMBER);
        return ((vDeviceType - 0) === xBitAnd);
    };
    /**
     * ブラウザ判定（Edgeか否か）。
     *
     * aspit.isEdge()
     *
     * @returns {boolean} Edgeブラウザーの場合true
     */
    Aspit.prototype.isEdge = function () {
        const userAgent = window.navigator.userAgent.toLowerCase();
        return (userAgent.indexOf("edge") !== -1);
    };
    //endregion

    //region 変換系ユーティリティの中でも入力値チェック処理でよく使われるもの
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素の全角文字（の一部）を半角文字に変換する。
     *
     * aspit.modifyZenkakuToHankaku($target)
     *
     * @param {object} $target 操作対象のテキスト要素。
     */
    Aspit.prototype.modifyZenkakuToHankaku = function ($target) {
        $target.val(aspit.zenkakuToHankaku($target.val()));
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたテキスト要素の先頭および末尾に連続する空白系文字がある場合除去する。
     *
     * aspit.modifyTrim($target)
     *
     * @param {object} $target 操作対象のテキスト要素。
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
     * @param {object} $target 操作対象のテキスト要素。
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
     * @param {object} $target 操作対象のテキスト要素。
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
     * @param {object} $target 操作対象のテキスト要素。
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
     * @param {object} $target 操作対象のテキスト要素。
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
     * @param {object} $target 操作対象のテキスト要素。
     */
    Aspit.prototype.modifySurrogatePair = function ($target) {
        $target.val(aspit.removeSurrogatePair($target.val()));
    };
    //endregion

    //region 判断系ユーティリティの中でも入力値チェック処理でよく使われるもの
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定されたセレクトボックス要素の選択済み判定を行う。
     *
     * aspit.validateSelected($target, name[, ngList])
     *
     * @param {object} $target  判定対象のセレクトボックス要素。
     * @param {string} name     判定対象の名称。
     * @param {array}  [ngList] 未選択扱いとする値の配列。省略時は["0"]。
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
     * @param {object} $target 判定対象のテキスト要素。
     * @param {string} name    判定対象の名称。
     * @param {object} [rule]  変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateNotEmpty = function ($target, name, rule) {
        const value = aspit.convertByRule($target.val(), rule);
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
     * @param {object} $target   判定対象のテキスト要素。
     * @param {string} name      判定対象の名称。
     * @param {number} maxLength 最大長（※全角文字を2文字で数える）。
     * @param {object} [rule]    変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateNumericCode0 = function ($target, name, maxLength, rule) {
        const value = aspit.convertByRule($target.val(), rule);
        $target.val(value);
        if (value === "") {
            return true;
        }
        if (!aspit.isValidNumericCode(value)) {
            alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, name));
            aspit.setFocus($target);
            return false;
        }
        const minValue = 0;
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
     * @param {object} $target   判定対象のテキスト要素。
     * @param {string} name      判定対象の名称。
     * @param {number} maxLength 最大長（※全角文字を2文字で数える）。
     * @param {object} [rule]    変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateNumericCode1 = function ($target, name, maxLength, rule) {
        const value = aspit.convertByRule($target.val(), rule);
        $target.val(value);
        if (value === "") {
            return true;
        }
        if (!aspit.isValidNumericCode(value)) {
            alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, name));
            aspit.setFocus($target);
            return false;
        }
        const minValue = 1;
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
     * @param {object} $target   判定対象のテキスト要素。
     * @param {string} name      判定対象の名称。
     * @param {number} maxLength 最大長（※全角文字を2文字で数える）。
     * @param {object} [rule]    変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateStringCode = function ($target, name, maxLength, rule) {
        const value = aspit.convertByRule($target.val(), rule);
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
     * @param {object} $target   判定対象のテキスト要素。
     * @param {string} name      判定対象の名称。
     * @param {number} maxLength 最大長（※全角文字を2文字で数える）。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateFileName = function ($target, name, maxLength) {
        const value = aspit.convertByRule($target.val(), {"removeFileSpecial": true});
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
     * @param {object} $target   判定対象のテキスト要素。
     * @param {string} name      判定対象の名称。
     * @param {number} maxLength 最大長（※全角文字を2文字で数える）。
     * @param {object} [rule]    変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateMailAddress = function ($target, name, maxLength, rule) {
        const value = aspit.convertByRule($target.val(), rule);
        $target.val(value);
        if (value === "") {
            return true;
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
     * @param {object} $target   判定対象のテキスト要素。
     * @param {string} name      判定対象の名称。
     * @param {number} maxLength 最大長。
     * @param {object} [rule]    変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateHankaku = function ($target, name, maxLength, rule) {
        const value = aspit.convertByRule($target.val(), rule);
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
     * @param {object} $target   判定対象のテキスト要素。
     * @param {string} name      判定対象の名称。
     * @param {number} maxLength 最大長（※全角文字を2文字で数える）。
     * @param {object} [rule]    変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateMaxLength = function ($target, name, maxLength, rule) {
        const value = aspit.convertByRule($target.val(), rule);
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
    /**
     * 指定されたテキスト要素の最大長チェックを行う。（改行を1文字としてカウント）
     *
     * aspit.validateMaxLengthByLf($target, name, maxLength[, rule])
     *
     * @param {object} $target   判定対象のテキスト要素。
     * @param {string} name      判定対象の名称。
     * @param {number} maxLength 最大長（※全角文字を2文字で数える）。
     * @param {object} [rule]    変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateMaxLengthByLf = function ($target, name, maxLength, rule) {
        const value = aspit.convertByRule($target.val(), rule);
        $target.val(value);
        if (value === "") {
            return true;
        }
        if (!aspit.isValidMaxLengthByLf(value, maxLength)) {
            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, name, "全角" + ~~(maxLength / 2) + "文字"));
            aspit.setFocus($target);
            return false;
        }
        //OK
        return true;
    };
    /**
     * 指定されたテキスト要素の大小比較（辞書順）を行う。
     *
     * aspit.validateCompareString($target1, $target2, name)
     *
     * @param {object}  $target1 判定対象のテキスト要素１。
     * @param {object}  $target2 判定対象のテキスト要素２。
     * @param {string}  name     判定対象の名称。
     * @returns {boolean} 妥当な場合true。いずれかが未入力の場合もtrue。
     */
    Aspit.prototype.validateCompareString = function ($target1, $target2, name) {
        const value1 = $target1.val();
        const value2 = $target2.val();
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
     * @param {object} $target    判定対象のテキスト要素。
     * @param {string} name       判定対象の名称。
     * @param {number} intDigit   整数部桁数。
     * @param {number} [decDigit] 小数部桁数。
     * @param {number} [minValue] 最小値。
     * @param {number} [maxValue] 最大長。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateNumeric = function ($target, name, intDigit, decDigit, minValue, maxValue) {
        const value = $target.val();
        if (value === "") {
            return true;
        }
        if (!aspit.isValidNumeric(value)) {
            alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, name));
            aspit.setFocus($target);
            return false;
        }
        const numericData = aspit.getNumericData(value);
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
     * @param {object}  $target1 判定対象のテキスト要素１。
     * @param {object}  $target2 判定対象のテキスト要素２。
     * @param {string}  name     判定対象の名称。
     * @returns {boolean} 妥当な場合true。いずれかが未入力の場合もtrue。
     */
    Aspit.prototype.validateCompareNumeric = function ($target1, $target2, name) {
        const value1 = $target1.val();
        const value2 = $target2.val();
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
     * 指定された日付入力要素の日付判定を行う。
     *
     * aspit.validateDate($target_Y, $target_M, $target_D, name[, rejectEmpty[, rejectFuture[, minYear[, maxYear]]]])
     *
     * @param {object}  $target_Y      判定対象の日付入力要素・年。
     * @param {object}  $target_M      判定対象の日付入力要素・月。
     * @param {object}  $target_D      判定対象の日付入力要素・日。
     * @param {string}  name           判定対象の名称。
     * @param {boolean} [rejectEmpty]  未入力ＮＧの場合true。
     * @param {boolean} [rejectFuture] 未来日ＮＧの場合true。
     * @param {number}  [minYear]      最小年（デフォルトはSTANDARD_MIN_YEAR・通常1900）。
     * @param {number}  [maxYear]      最大年（デフォルトはSTANDARD_MAX_YEAR・通常2999）。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateDate = function ($target_Y, $target_M, $target_D, name, rejectEmpty, rejectFuture, minYear, maxYear) {
        const year = $target_Y.val();
        const month = $target_M.val();
        const day = $target_D.val();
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
        minYear = isFinite(minYear) ? minYear : _STANDARD_MIN_YEAR;
        maxYear = isFinite(maxYear) ? maxYear : _STANDARD_MAX_YEAR;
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
     * 指定された日付入力要素（idプレフィックス指定）の日付判定を行う。
     *
     * aspit.validateDateByPrefix(idPrefix, name[, rejectEmpty[, rejectFuture[, minYear[, maxYear]]]])
     *
     * @param {string}  idPrefix       年・月・日のidの共通プレフィックス。
     * @param {string}  name           判定対象の名称。
     * @param {boolean} [rejectEmpty]  未入力ＮＧの場合true。
     * @param {boolean} [rejectFuture] 未来日ＮＧの場合true。
     * @param {number}  [minYear]      最小年（デフォルトはSTANDARD_MIN_YEAR・通常1900）。
     * @param {number}  [maxYear]      最大年（デフォルトはSTANDARD_MAX_YEAR・通常2999）。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateDateByPrefix = function (idPrefix, name, rejectEmpty, rejectFuture, minYear, maxYear) {
        return aspit.validateDate($("#" + idPrefix + "_Y"), $("#" + idPrefix + "_M"), $("#" + idPrefix + "_D"), name, rejectEmpty, rejectFuture, minYear, maxYear);
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定された日付入力要素の大小比較（日付順）を行う（※日付妥当性チェックは行わない）。
     *
     * aspit.validateCompareDate($target1_Y, $target1_M, $target1_D, $target2_Y, $target2_M, $target2_D, name)
     *
     * @param {object}  $target1_Y 判定対象の日付入力要素１・年。
     * @param {object}  $target1_M 判定対象の日付入力要素１・月。
     * @param {object}  $target1_D 判定対象の日付入力要素１・日。
     * @param {object}  $target2_Y 判定対象の日付入力要素２・年。
     * @param {object}  $target2_M 判定対象の日付入力要素２・月。
     * @param {object}  $target2_D 判定対象の日付入力要素２・日。
     * @param {string}  name       判定対象の名称。
     * @returns {boolean} 妥当な場合true。いずれかが未入力の場合もtrue。
     */
    Aspit.prototype.validateCompareDate = function ($target1_Y, $target1_M, $target1_D, $target2_Y, $target2_M, $target2_D, name) {
        const value1_Y = $target1_Y.val();
        const value1_M = $target1_M.val();
        const value1_D = $target1_D.val();
        const value2_Y = $target2_Y.val();
        const value2_M = $target2_M.val();
        const value2_D = $target2_D.val();
        if ((value1_Y === "" && value1_M === "" && value1_D === "") || (value2_Y === "" && value2_M === "" && value2_D === "")) {
            return true;
        }
        const moment1 = moment([value1_Y - 0, value1_M - 1, value1_D - 0]);
        const moment2 = moment([value2_Y - 0, value2_M - 1, value2_D - 0]);
        if (moment1.isAfter(moment2, "day")) {
            alert(getAspitMessage(CODE_VALIDATE_REVERSE_DATE, name));
            aspit.setFocus($target1_Y);
            return false;
        }
        return true;
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定された日付入力要素（idプレフィックス指定）の大小比較（日付順）を行う（※日付妥当性チェックは行わない）。
     *
     * aspit.validateCompareDateByPrefix(idPrefix1, idPrefix2, name)
     *
     * @param {string}  idPrefix1 年・月・日のidの共通プレフィックス。
     * @param {string}  idPrefix2 年・月・日のidの共通プレフィックス。
     * @param {string}  name      判定対象の名称。
     * @returns {boolean} 妥当な場合true。いずれかが未入力の場合もtrue。
     */
    Aspit.prototype.validateCompareDateByPrefix = function (idPrefix1, idPrefix2, name) {
        return aspit.validateCompareDate($("#" + idPrefix1 + "_Y"), $("#" + idPrefix1 + "_M"), $("#" + idPrefix1 + "_D"), $("#" + idPrefix2 + "_Y"), $("#" + idPrefix2 + "_M"), $("#" + idPrefix2 + "_D"), name);
    };
    /**
     * 指定された日付入力要素の範囲検証を行う（※日付妥当性チェックは行わない）。
     *
     * aspit.validateRangeDate($target1_Y, $target1_M, $target1_D, $target2_Y, $target2_M, $target2_D, range, type, name)
     *
     * @param {object}  $target1_Y 判定対象の日付入力要素１・年。
     * @param {object}  $target1_M 判定対象の日付入力要素１・月。
     * @param {object}  $target1_D 判定対象の日付入力要素１・日。
     * @param {object}  $target2_Y 判定対象の日付入力要素２・年。
     * @param {object}  $target2_M 判定対象の日付入力要素２・月。
     * @param {object}  $target2_D 判定対象の日付入力要素２・日。
     * @param {number}  range      範囲の数値。1か月なら「1」。
     * @param {string}  type       範囲の種類。"days" or "months" or "years"。
     * @param {string}  name       判定対象の名称。
     * @returns {boolean} 妥当な場合true。いずれかが未入力の場合もtrue。
     */
    Aspit.prototype.validateRangeDate = function ($target1_Y, $target1_M, $target1_D, $target2_Y, $target2_M, $target2_D, range, type, name) {
        if (range > 0) {
            const value1_Y = $target1_Y.val();
            const value1_M = $target1_M.val();
            const value1_D = $target1_D.val();
            const value2_Y = $target2_Y.val();
            const value2_M = $target2_M.val();
            const value2_D = $target2_D.val();
            if ((value1_Y === "" && value1_M === "" && value1_D === "") || (value2_Y === "" && value2_M === "" && value2_D === "")) {
                return true;
            }
            const moment1 = moment([value1_Y - 0, value1_M - 1, value1_D - 0]);
            const moment2 = moment([value2_Y - 0, value2_M - 1, value2_D - 0]).add(1, "days");
            switch (type) {
                case "days":
                    if (moment2.diff(moment1, "days", true) > range) {
                        alert(getAspitMessage(CODE_VALIDATE_RANGE_DATE, name, range + "日"));
                        aspit.setFocus($target2_D);
                        return false;
                    }
                    break;
                case "months":
                    if (moment2.diff(moment1, "months", true) > range) {
                        alert(getAspitMessage(CODE_VALIDATE_RANGE_DATE, name, range + "か月"));
                        aspit.setFocus($target2_M);
                        return false;
                    }
                    break;
                case "years":
                    if (moment2.diff(moment1, "years", true) > range) {
                        alert(getAspitMessage(CODE_VALIDATE_RANGE_DATE, name, range + "年"));
                        aspit.setFocus($target2_Y);
                        return false;
                    }
                    break;
                default:
                    aspit.log("type is wrong：" + type, "validateRangeDate");
                    alert(getAspitMessage(CODE_UNEXPECTED_ERROR));
                    aspit.setFocus($target1_Y);
                    return false;
            }
            return true;
        } else {
            aspit.log("range is wrong：" + range, "validateRangeDate");
            alert(getAspitMessage(CODE_UNEXPECTED_ERROR));
            aspit.setFocus($target1_Y);
            return false;
        }
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定された日付入力要素（idプレフィックス指定）の範囲検証を行う（※日付妥当性チェックは行わない）。
     *
     * aspit.validateRangeDateByPrefix(idPrefix1, idPrefix2, range, type, name)
     *
     * @param {string}  idPrefix1 年・月・日のidの共通プレフィックス。
     * @param {string}  idPrefix2 年・月・日のidの共通プレフィックス。
     * @param {number}  range     範囲の数値。1か月なら「1」。
     * @param {string}  type      範囲の種類。"days" or "months" or "years"。
     * @param {string}  name      判定対象の名称。
     * @returns {boolean} 妥当な場合true。いずれかが未入力の場合もtrue。
     */
    Aspit.prototype.validateRangeDateByPrefix = function (idPrefix1, idPrefix2, range, type, name) {
        return aspit.validateRangeDate($("#" + idPrefix1 + "_Y"), $("#" + idPrefix1 + "_M"), $("#" + idPrefix1 + "_D"), $("#" + idPrefix2 + "_Y"), $("#" + idPrefix2 + "_M"), $("#" + idPrefix2 + "_D"), range, type, name);
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * 指定された時刻入力要素の時刻判定+丸め処理を行う。
     *
     * aspit.validateTime($target, name[, roundUnit, roundType])
     *
     * @param {object} $target   判定対象の時刻入力要素。
     * @param {string} name      判定対象の名称。
     * @param {number} roundUnit 丸め単位（0、1の場合丸め無し）。
     * @param {number} roundType 丸め種別（0:切上げ、1:切捨て）。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateTime = function ($target, name, roundUnit, roundType) {
        const value = aspit.trim($target.val());
        if (value === "") {
            return true;
        }
        if (!aspit.isValidTime(value)) {
            alert(getAspitMessage(CODE_VALIDATE_NOT_A_TIME, name));
            aspit.setFocus($target);
            return false;
        }
        const timeData = aspit.getTimeData(value);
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
     * 指定された時刻入力要素の大小比較（時刻順）を行う（※時刻妥当性チェックは行わない）。
     *
     * aspit.validateCompareTime($target1, $target2, name[, switchTime])
     *
     * @param {object}  $target1     判定対象の時刻入力要素１。
     * @param {object}  $target2     判定対象の時刻入力要素２。
     * @param {string}  name         判定対象の名称。
     * @param {string}  [switchTime] 日付切替時刻（HH:MM形式文字列）。
     * @returns {boolean} 妥当な場合true。いずれかが未入力の場合もtrue。
     */
    Aspit.prototype.validateCompareTime = function ($target1, $target2, name, switchTime) {
        const value1 = $target1.val();
        const value2 = $target2.val();
        if (value1 === "" || value2 === "") {
            return true;
        }
        const timeData1 = aspit.getTimeData(aspit.trim(value1));
        const timeData2 = aspit.getTimeData(aspit.trim(value2));
        const timeDataS = aspit.getTimeData(switchTime);
        let time1 = timeData1["hour"] * 60 + timeData1["minute"];
        let time2 = timeData2["hour"] * 60 + timeData2["minute"];
        let timeS = timeDataS["hour"] * 60 + timeDataS["minute"];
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
    //endregion

    //region 画面操作系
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
     * @param {object} obj オブジェクトまたは、jQueryオブジェクト
     */
    Aspit.prototype.setFocus = function (obj) {
        if (obj && obj.focus) {
            let $obj;
            if (obj instanceof jQuery) {
                $obj = obj;
            } else {
                $obj = $(obj);
            }
            if (!$obj.is(":disabled")) {
                if (!aspit.eqDeviceType(DEVICE_PC)) {
                    //Android無限ループ対応
                    //iOSタブレットのアラートを閉じる操作でフォーカスをあてたセレクトボックスが閉じる現象に対応
                    setTimeout(function () {
                        $obj.focus();
                    }, 600);
                } else {
                    $obj.focus();
                }
            }
        }
    };
    /**
     * タブレット、スマホでダブルタップによる拡大を禁止。
     * （注意）ハックなのでOSアップデートにより無効化される可能性あり。必要な場合のみ呼出し
     *
     * aspit.touchScalableNo()
     */
    Aspit.prototype.touchScalableNo = function () {
        //ピンチイン/アウトの禁止
        document.documentElement.addEventListener("touchstart", function (event) {
            if (event.touches.length > 1) {
                event.preventDefault();
            }
        }, false);
        //ダブルタップの禁止
        let lastTouchEnd = 0;
        document.documentElement.addEventListener("touchend", function (event) {
            const now = (new Date()).getTime();
            if (now - lastTouchEnd <= 500) {
                event.preventDefault();
            }
            lastTouchEnd = now;
        }, false);
        _touchScalableNo_First = false;
    };
    //endregion

    //region コンソールログ出力
    /**
     * F12開発者ツールのコンソールにログを出力する。
     *
     * aspit.log(vObj, vTitle)
     *
     * @param {object}  vObj    メッセージ
     * @param {string} [vTitle] タイトル(任意)
     */
    Aspit.prototype.log = function (vObj, vTitle) {
        if (window.console) {
            if (window.console.log) {
                const xTime = "[" + (+new Date()) + "]";
                if (vTitle) {
                    window.console.log(xTime, vTitle, vObj);
                } else {
                    window.console.log(xTime, vObj);
                }
            }
        }
    };
    //endregion

    //region セレクトボックス・検索レイヤ関連
    /**
     * セレクトボックス用のDeferredインタフェース作成処理。
     *
     * aspit.createSelectboxDeferred(vType, vSelector, vValueKey, vTextKey, vCriteriaFactory, vKeepSelected, vPreData, vPostData)
     *
     * vCriteriaFactory について：
     * ・生成されたデータにキー:"fixOnly"、値:trueを設定した場合、DBへの問い合わせを行わずに固定項目だけでセレクトボックスの<option>を構築する。
     * ・生成されたデータにキー:"defaultValue"で有効な値を設定した場合、第６引数vDefaultの代わりに使用される。
     * ・生成されたデータにキー:"preDataValue"で有効な配列値を設定した場合、第８引数vPreDataの代わりに使用される。
     * ・生成されたデータにキー:"postDataValue"で有効な配列値を設定した場合、第９引数vPostDataの代わりに使用される。
     *
     * @param {string}        vType            セレクトボックスの種類（"kigyo", "tenpo", など）
     * @param {string}        vSelector        セレクトボックスのセレクタ
     * @param {string}        vValueKey        <option>のvalue属性用の識別用キー（"pkey", "code"）
     * @param {string}        vTextKey         <option>のテキスト用の識別用キー（"name"）
     * @param {function}      vCriteriaFactory 「key:value」形式条件データの生成関数（"fcmode"、"baseDate"、"tenpoKubun"は未定義時設定されるので、最小は空要素返却）
     * @param {string|array} [vDefault]        初期選択値。multipleの場合は配列とすること。
     * @param {boolean}      [vKeepSelected]   true指定時は、可能な場合選択項目を引き継ぐ。
     * @param {object}       [vPreData]        先頭追加項目の指定。省略可。選択無しなどの指定用。
     * @param {object}       [vPostData]       末尾追加項目の指定。省略可。
     * @param {boolean}      [vIgnoreEmpty]    true指定時は、要素無しをエラー扱いとしない。省略した場合はfalse。
     * @returns {*} セレクトボックス用のDeferredインタフェース
     */
    Aspit.prototype.createSelectboxDeferred = function (vType, vSelector, vValueKey, vTextKey, vCriteriaFactory, vDefault, vKeepSelected, vPreData, vPostData, vIgnoreEmpty) {
        if (!vSelector) {
            return new Error("vSelector is not specified.");
        }
        return function () {
            const $selectbox = jQuery(vSelector);
            //aspit.log(vSelector + "開始", "createSelectboxContents");
            const dfd = $.Deferred();
            const xData = vCriteriaFactory();
            if (!("fcmode" in xData)) {
                xData["fcmode"] = FC_MODE;
            }
            if (!("kigyoTenpo" in xData)) {
                xData["kigyoTenpo"] = KIGYO_TENPO;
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
            let xDefault;
            if ($selectbox.children().length) {
                if (vKeepSelected) {
                    xDefault = $selectbox.val();
                } else {
                    xDefault = null;
                }
            } else {
                if (xData["defaultValue"]) {
                    xDefault = xData["defaultValue"];
                } else {
                    xDefault = vDefault;
                }
            }
            // noinspection JSIncompatibleTypesComparison
            if (xDefault === null || xDefault === undefined) {
                xDefault = [];
            }
            if (!$.isArray(xDefault)) {
                xDefault = [xDefault];
            }
            let xPreData;
            if (xData["preDataValue"] && Array.isArray(xData["preDataValue"])) {
                xPreData = xData["preDataValue"];
            } else {
                xPreData = vPreData;
            }
            let xPostData;
            if (xData["postDataValue"] && Array.isArray(xData["postDataValue"])) {
                xPostData = xData["postDataValue"];
            } else {
                xPostData = vPostData;
            }
            const xIgnoreEmpty = vIgnoreEmpty === true;

            /**
             * セレクトボックスの<option>を構築。
             *
             * @param preData     先頭追加項目。選択無しなどの指定用。
             * @param mainData    メイン項目。
             * @param postData    末尾追加項目。
             * @param defaultList デフォルト値のリスト。
             * @return boolean 成否
             */
            const createSelectboxContents = function (preData, mainData, postData, defaultList) {
                let xIdx;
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
                        return xIgnoreEmpty;
                    }
                } catch (e) {
                    aspit.log(e, "createSelectboxContents:" + vSelector);
                    return false;
                }
            };

            if (("fixOnly" in xData) && xData["fixOnly"] === true) {
                //DBへの問い合わせを行わず、固定項目だけでセレクトボックスの<option>を構築する。
                if (createSelectboxContents(xPreData, null, xPostData, xDefault)) {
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
                            let xDefaultList = xDefault;
                            if (json.defaultValue !== "null") {
                                xDefaultList = json.defaultValue.split(",");
                            }
                            //セレクトボックスの<option>を構築
                            if (createSelectboxContents(xPreData, json.data, xPostData, xDefaultList)) {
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
     * aspit.createSelectboxDeferred()の代わりに使えるダミーのDeferredインタフェース作成処理。
     *
     * aspit.createDummyDeferred()
     *
     * 常に dfd.resolve() なPromiseを返却する。
     *
     * @returns {*} セレクトボックス用のDeferredインタフェース
     */
    Aspit.prototype.createDummyDeferred = function () {
        return function () {
            const dfd = $.Deferred();
            dfd.resolve();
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
     * @param {function} vCriteriaFactory 「key:value」形式条件データの生成関数（"fcmode"、"baseDate"、"tenpoKubun"は未定義時設定されるので、最小は空要素返却）
     */
    Aspit.prototype.addSearchLayer = function (vType, vTriggerSelector, vLayerLevel, vSelector, vValueKey, vTextKey, vCriteriaFactory) {
        if (!aspit.apiSearch[vType]) {
            //aspit.apiSearchに登録
            const method = window[("getAspitSearch_" + vType)];
            if (method) {
                aspit.apiSearch[vType] = method();
            }
        }
        const handler = function () {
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
     * @param vCriteriaFactory 「key:value」形式条件データの生成関数（"fcmode"、"baseDate"、"tenpoKubun"は未定義時設定されるので、最小は空要素返却）
     */
    Aspit.prototype.openSearchLayer = function (vLayerLevel, vType, vSelector, vValueKey, vTextKey, vCriteriaFactory) {
        const $xLayerWrapper = _getLayerWrapper(vLayerLevel);
        if (!$xLayerWrapper) {
            return;
        }
        const $selectbox = jQuery(vSelector);
        if ($selectbox.length === 0 || $selectbox.children().length === 0) {
            //セレクトボックスの異常時は検索レイヤを表示しない。
            return;
        }
        const xData = vCriteriaFactory();
        if (xData === false) {
            //レイヤ表示の中断
            return;
        }
        if (!("fcmode" in xData)) {
            xData["fcmode"] = FC_MODE;
        }
        if (!("kigyoTenpo" in xData)) {
            xData["kigyoTenpo"] = KIGYO_TENPO;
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
        const $xLayerWrapper = _getLayerWrapper(vLayerLevel);
        if (!$xLayerWrapper) {
            return;
        }
        const $selectbox = jQuery(vSelector);
        if ($selectbox.length === 0 || $selectbox.children().length === 0) {
            //セレクトボックスの異常時は検索レイヤを表示しない。
            return;
        }
        const xMergeData = [
            {"name": "selector", "value": vSelector},
            {"name": "layerLevel", "value": vLayerLevel},
            {"name": "multiple", "value": $selectbox.prop("multiple") ? 1 : 0}
        ];
        const xData = aspit.getFormData(null, xMergeData, null);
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
    /**
     * テキスト型の検索レイヤ表示登録処理。
     *
     * aspit.addTextSearchLayer(vType, vTriggerSelector, vLayerLevel, vTextSelector, vLabelSelector, vCriteriaFactory)
     *
     * @param {string} vType              検索レイヤの種類（"employee", など）
     * @param {string} vTriggerSelector   押下時にレイヤを表示する箇所を示すセレクタ
     * @param {number} vLayerLevel        レイヤ階層値。１～３。
     * @param {string} vTextSelector      テキストのセレクタ
     * @param {string} vLabelSelector     ラベルのセレクタ
     * @param {function} vCriteriaFactory 「key:value」形式条件データの生成関数（"fcmode"、"baseDate"、"tenpoKubun"は未定義時設定されるので、最小は空要素返却）
     */
    Aspit.prototype.addTextSearchLayer = function (vType, vTriggerSelector, vLayerLevel, vTextSelector, vLabelSelector, vCriteriaFactory) {
        if (!aspit.apiSearch[vType]) {
            //aspit.apiSearchに登録
            const method = window[("getAspitSearch_" + vType)];
            if (method) {
                aspit.apiSearch[vType] = method();
            }
        }
        const handler = function () {
            const $xLayerWrapper = _getLayerWrapper(vLayerLevel);
            if (!$xLayerWrapper) {
                return;
            }
            const $text = jQuery(vTextSelector);
            const $label = jQuery(vLabelSelector);
            if ($text.length === 0 || $label.length === 0) {
                //テキストまたはラベルの異常時は検索レイヤを表示しない。
                return;
            }
            const xData = vCriteriaFactory();
            if (xData === false) {
                //レイヤ表示の中断
                return;
            }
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
            xData["textSelector"] = vTextSelector;
            xData["labelSelector"] = vLabelSelector;
            xData["_csrfToken"] = formSearchLayer._csrfToken.value;
            xData["layerLevel"] = vLayerLevel;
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
                name: "openTextSearchLayer",
                url: formSearchLayer.action,
                data: xData,
                success: function () {
                    aspit.apiSearch[vType].initialize(vLayerLevel, vType, vTextSelector, vLabelSelector, vCriteriaFactory);
                    aspit.openLayer(vLayerLevel);
                },
                error: function (responseText) {
                    //Ajaxエラー
                    $("body").empty().append(responseText);
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                }
            });
        };
        //検索レイヤ表示
        $(document).on("click", vTriggerSelector, handler);
    };
    //endregion

    //region カレンダー関連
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
        const $y = $("#" + vFieldPrefix + "_Y");
        const $m = $("#" + vFieldPrefix + "_M");
        let xNengetsu = "";
        if ($y && $m) {
            const y = $y.val();
            const m = $m.val();
            if (y && m && y < 9999 && m < 99) {
                /** @var MomentObj */
                const xMoment = moment(y + "/" + m + "/01", "YYYY/MM/DD");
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
        const $y = $("#" + vFieldPrefix + "_Y");
        const $m = $("#" + vFieldPrefix + "_M");
        const $d = $("#" + vFieldPrefix + "_D");
        let xDate = "";
        if ($y && $m && $d) {
            const y = $y.val();
            const m = $m.val();
            const d = $d.val();
            if (y && m && d && y < 9999 && m < 99 && d < 99) {
                /** @var MomentObj */
                const xMoment = moment(y + "/" + m + "/" + d, "YYYY/MM/DD");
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
        let xWeekName = "　　";
        const xMoment = moment(Aspit.prototype.getDateByPrefix(vFieldPrefix), "YYYY/MM/DD");

        if (xMoment.isValid()) {
            xWeekName = xMoment.format("(ddd)");
        }
        $("#" + vFieldPrefix + "_W").text(xWeekName);
        return xWeekName;
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * プレフィックス指定でのカレンダー表示処理。
     *
     * aspit.openCalendarByPrefix(vFieldPrefix, vName, vChoiceCallback, vDefaultDate, vMinYear, vMaxYear, vLayerLevel, vLayerTop, vLayerLeft)
     *
     * AspitFoodHelper->hiddenNengappi()と組み合わせるのが前提の為、基本的にvChoiceCallbackにて後処理を指定する必要がある。
     *
     * @param {string}   vFieldPrefix      フィールド名プレフィックス。
     * @param {string}   vName             日付項目の名称。
     * @param {callback} vChoiceCallback   選択時のコールバック処理。function(vFieldPrefix, vDate)で呼ばれる。
     * @param {string}   [vDefaultDate]    年月日初期値。
     * @param {number}   [vMinYear]        年の最小値（省略時はSTANDARD_MIN_YEAR・通常1900）。
     * @param {number}   [vMaxYear]        年の最大値（省略時はSTANDARD_MAX_YEAR・通常2999）。
     * @param {number}   [vLayerLevel]     カレンダーレイヤ階層値（省略時3）。
     * @param {number}   [vLayerTop]       カレンダーレイヤのTOP位置。省略可。
     * @param {number}   [vLayerLeft]      カレンダーレイヤのLEFT位置。省略可。
     * @returns {Object} カレンダー表示用オブジェクト。
     */
    Aspit.prototype.openCalendarByPrefix = function (vFieldPrefix, vName, vChoiceCallback, vDefaultDate, vMinYear, vMaxYear, vLayerLevel, vLayerTop, vLayerLeft) {
        aspit.openCalendarByDateObj(aspit.getDateObj(vFieldPrefix, vName, vDefaultDate, vMinYear, vMaxYear, vLayerLevel, vLayerTop, vLayerLeft, vChoiceCallback));
    };
    /**
     * カレンダーの表示処理。
     *
     * aspit.openCalendarByDateObj(vDateObj)
     *
     * @param {Object} vDateObj カレンダー表示用オブジェクト。
     */
    Aspit.prototype.openCalendarByDateObj = function (vDateObj) {
        switch (vDateObj.layerLevel) {
            case 1:
            case 2:
            case 3:
                break;
            default:
                aspit.log("vLayerLevelが不正です＝[" + vDateObj.layerLevel + "]", "openCalendar");
                return;
        }
        //初期日付の取得
        let xDefaultDate = aspit.getDateByPrefix(vDateObj.idPrefix);
        let xMoment;
        if (!xDefaultDate) {
            if (vDateObj.defaultDate) {
                xMoment = moment(vDateObj.defaultDate, "YYYY/MM/DD");
                if (xMoment.isValid() && xMoment.year() >= vDateObj.minYear && xMoment.year() <= vDateObj.maxYear) {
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
        if (_DefaultYear < vDateObj.minYear || vDateObj.maxYear < _DefaultYear) {
            const message = "年が範囲外です。" + vDateObj.minYear + "年～" + vDateObj.maxYear + "年を指定してください。";
            aspit.log(message);
            alert(message);
            return;
        }
        _CurrentDateObj = vDateObj;
        aspit.setCalendarData(_DefaultYear, _DefaultMonth);
        //Androidの場合、処理待ち画像を200ミリ秒表示
        if (aspit.eqDeviceType(DEVICE_ANDROID)) {
            aspit.openLoadingWait();
            window.setTimeout(aspit.closeLoadingWait, 200);
        }
        //カレンダーレイヤ表示
        aspit.openLayerById("layerCalenderContainer", vDateObj.layerLevel, vDateObj.layerTop, vDateObj.layerLeft);
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * STANDARD_MIN_YEARへの設定処理。
     *
     * aspit.startCalenderPagination(vType)
     *
     * @param {string} vMinYear STANDARD_MIN_YEARに設定する値。1900以上、STANDARD_MAX_YEAR以下。
     */
    Aspit.prototype.setStandardMinYear = function (vMinYear) {
        if (vMinYear >= 1900 && vMinYear <= _STANDARD_MAX_YEAR) {
            _STANDARD_MIN_YEAR = vMinYear;
        }
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * STANDARD_MAX_YEARへの設定処理。
     *
     * aspit.startCalenderPagination(vType)
     *
     * @param {string} vMaxYear STANDARD_MAX_YEARに設定する値。STANDARD_MIN_YEAR以上、2999以下。
     */
    Aspit.prototype.setStandardMaxYear = function (vMaxYear) {
        if (vMaxYear >= _STANDARD_MIN_YEAR && vMaxYear <= 2999) {
            _STANDARD_MAX_YEAR = vMaxYear;
        }
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * カレンダーで日付を選んだ際に、年のセレクトボックスのchangeイベントを呼び出すようにする。
     *
     * aspit.setCalenderCallChangeEvent()
     */
    Aspit.prototype.setCalenderCallChangeEvent = function () {
        _CALENDAR_CALL_CHANGE_EVENT = true;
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
     * @param {number}   [vMinYear]        年の最小値（省略時はSTANDARD_MIN_YEAR・通常1900）。
     * @param {number}   [vMaxYear]        年の最大値（省略時はSTANDARD_MAX_YEAR・通常2999）。
     * @param {number}   [vLayerLevel]     カレンダーレイヤ階層値（省略時3）。
     * @param {number}   [vLayerTop]       カレンダーレイヤのTOP位置。省略可。
     * @param {number}   [vLayerLeft]      カレンダーレイヤのLEFT位置。省略可。
     * @param {callback} [vChoiceCallback] 選択時のコールバック処理。function(vFieldPrefix, vDate)で呼ばれる（省略時は呼び出し無し）。
     * @returns {Object} カレンダー表示用オブジェクト。
     */
    Aspit.prototype.getDateObj = function (vFieldPrefix, vName, vDefaultDate, vMinYear, vMaxYear, vLayerLevel, vLayerTop, vLayerLeft, vChoiceCallback) {
        if (typeof vFieldPrefix !== "string") {
            throw vFieldPrefix + " is not a string";
        }
        const _Obj = {};
        _Obj.idPrefix = vFieldPrefix;
        _Obj.name = "";
        _Obj.defaultValue = "";
        _Obj.minYear = _STANDARD_MIN_YEAR;
        _Obj.maxYear = _STANDARD_MAX_YEAR;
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
            aspit.openCalendarByDateObj(_Obj);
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
            const xMoment = moment().year(_CurrentYear).month(_CurrentMonth - 1).date(1);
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
        $("#" + _CurrentDateObj.idPrefix).val(vDate);
        const xMoment = moment(vDate, "YYYY/MM/DD");
        const $date_Y = $("#" + _CurrentDateObj.idPrefix + "_Y");
        const $date_M = $("#" + _CurrentDateObj.idPrefix + "_M");
        const $date_D = $("#" + _CurrentDateObj.idPrefix + "_D");
        $date_Y.val(xMoment.format("YYYY"));
        $date_M.val(xMoment.format("MM"));
        $date_D.val(xMoment.format("DD"));
        if (_CALENDAR_CALL_CHANGE_EVENT) {
            $date_Y.change();
        }
        aspit.setWeekNameByPrefix(_CurrentDateObj.idPrefix);

        if (_CurrentDateObj.choiceCallback) {
            _CurrentDateObj.choiceCallback(_CurrentDateObj.idPrefix, vDate);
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
        const prevYear = (vYear > _CurrentDateObj.minYear);
        const nextYear = (vYear < _CurrentDateObj.maxYear);
        const prevMonth = (vYear > _CurrentDateObj.minYear || vMonth > 1);
        const nextMonth = (vYear < _CurrentDateObj.maxYear || vMonth < 12);
        $("#layerCalender_actionCalendarPrevYear").toggleClass("calendar-button", prevYear).text(prevYear ? "＜" : "");
        $("#layerCalender_actionCalendarNextYear").toggleClass("calendar-button", nextYear).text(nextYear ? "＞" : "");
        $("#layerCalender_actionCalendarPrevMonth").toggleClass("calendar-button", prevMonth).text(prevMonth ? "＜" : "");
        $("#layerCalender_actionCalendarNextMonth").toggleClass("calendar-button", nextMonth).text(nextMonth ? "＞" : "");
        //カレンダーの本体
        const $layerCalenderContainer = $("#layerCalenderContainer");
        $layerCalenderContainer.find("table.calendar-main>tbody>tr").removeClass();
        $layerCalenderContainer.find("table.calendar-main>tbody>tr>td").removeClass();
        //1日から曜日の数値をマイナスすると、第一週の日曜日の日付になる
        const xMoment = moment().year(vYear).month(vMonth - 1).date(1);
        xMoment.subtract(xMoment.day(), "days");
        //本体部の値設定
        for (let row = 0; row < 6; row++) {
            for (let col = 0; col < 7; col++) {
                const $day = $("#layerCalender_day_" + row + "_" + col);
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
                const day = xMoment.date();
                if (xMoment.year() >= _CurrentDateObj.minYear && xMoment.year() <= _CurrentDateObj.maxYear) {
                    if (xMoment.year() === _DefaultYear && xMoment.month() === (_DefaultMonth - 1) && day === _DefaultDay) {
                        //選択日付
                        $day.find(".calendar-text").addClass("calendar-selected").text(day);
                    } else {
                        $day.find(".calendar-text").removeClass("calendar-selected").text(day);
                    }
                    $day.find(".calendar-date").val(xMoment.format("YYYY/MM/DD"));
                } else {
                    $day.find(".calendar-text").removeClass("calendar-selected").text("");
                    $day.find(".calendar-date").val("");
                }
                xMoment.add(1, "days");
            }
        }
    };
    //endregion

    //region <form>データ取得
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
        let xData;
        let xIdx;
        if (vForm) {
            const $form = $(vForm);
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
            for (let xIdxMerge = 0; xIdxMerge < vMergeData.length; xIdxMerge++) {
                let xMerged = false;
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
            let xPage = vForm.page.value - 0;
            const xLimit = vForm.limit.value - 0;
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
    //endregion

    //region Ajax関連処理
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
        const xOptions = {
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
     * jQuery.ajaxメソッドの代替処理（HTML）
     *
     * aspit.ajaxHtml(vParameterMap)
     * jQueryの処理に以下の処理を追加。
     * ・カスタムエラー画面(セッションタイムアウト含む)受信時の処理
     *
     * @param vParameterMap 以下の要素を持つオブジェクト
     *         {name        : 処理名（省略可）
     *         ,timeoutmsec : タイムアウトミリ秒
     *         ,url         : リクエストを送信する先のURL
     *         ,data        : サーバに送信する値
     *         ,success     : 通信が成功したときの処理（第一引数がHTML）
     *         ,error       : エラー時(タイムアウト含む)の処理（省略可）
     *         ,complete    : 通信が完了したときの処理（省略可）
     *         }
     */
    Aspit.prototype.ajaxHtml = function (vParameterMap) {
        const xOptions = {
            url: vParameterMap.url,
            data: vParameterMap.data,
            type: (vParameterMap.type ? vParameterMap.type : "POST"),
            timeout: (vParameterMap["timeoutmsec"] ? vParameterMap["timeoutmsec"] : 0),
            cache: false,
            dataType: "html"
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
                if (jqXHR.responseText.indexOf("__ASPIT_CUSTOM_ERROR__") > -1) {
                    //画面全体を受信したカスタムエラーページに置換
                    const $error_main = $(jqXHR.responseText).filter("#error_main");
                    if ($error_main.length) {
                        $("body").empty().addClass("error").append($error_main);
                    } else {
                        $("body").empty().append(jqXHR.responseText);
                    }
                    const title = "" + $(jqXHR.responseText).filter("title").text();
                    if (title) {
                        document.title = title;
                    }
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
     *         ,success     : 通信が成功したときの処理（第一引数がHTML）
     *         ,error       : エラー時(タイムアウト含む)の処理（省略可）
     *         ,complete    : 通信が完了したときの処理（省略可）
     *         }
     */
    Aspit.prototype.load = function (vParameterMap) {
        const xFunc = (function (vName, vFuncSuccess, vFuncError, vFuncComplete) {
            return function (responseText, textStatus, jqXHR) {
                if (responseText && (jqXHR.responseText.indexOf("__ASPIT_CUSTOM_ERROR__") > -1)) {
                    //画面全体を受信したカスタムエラーページに置換
                    const $error_main = $(responseText).filter("#error_main");
                    if ($error_main.length) {
                        $("body").empty().addClass("error").append($error_main);
                    } else {
                        $("body").empty().append(responseText);
                    }
                    const title = "" + $(responseText).filter("title").text();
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
     * バッチ処理呼出などの待ち合わせ処理
     *
     * aspit.waitProcessing(vParameterMap)
     * この処理では指定URLの戻りデータがキー「resultCode」の要素を持つJSONとなっている必要がある。
     * resultCodeの値は以下のいずれか。
     * ・CODE_SUCCESSFUL：正常終了
     * ・CODE_PROCESSING：待ち合わせ続行
     * ・その他のコード   ：エラー
     *
     * @param vParameterMap 以下の要素を持つオブジェクト
     *         {name        : 処理名（省略可）
     *         ,timeoutmsec : タイムアウトミリ秒
     *         ,url         : リクエストを送信する先のURL
     *         ,interval    : 待ち合わせ間隔（ミリ秒）
     *         ,data        : サーバに送信する値
     *         ,success     : 通信が成功したときの処理（第一引数がJSONオブジェクト）
     *         ,error       : エラー時(タイムアウト含む)の処理（省略可）
     *         ,complete    : 通信が完了したときの処理（省略可）
     *         }
     * @param {null|number} vFirstWait 初回の待ち合わせミリ秒数（推奨：5000以上(※５秒)）
     */
    Aspit.prototype.waitProcessing = function (vParameterMap, vFirstWait) {
        const xFuncOfSuccess = aspit.isFunction(vParameterMap.success) ? vParameterMap.success : null;
        const xParameterMap = vParameterMap;
        xParameterMap.name = vParameterMap.name ? vParameterMap.name : "waitProcessing";
        xParameterMap.success = function (json) {
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    //正常終了
                    if (xFuncOfSuccess) {
                        xFuncOfSuccess(json);
                    }
                    break;
                case CODE_PROCESSING:
                    //待ち合わせ続行
                    window.setTimeout(function () {
                        aspit.waitProcessing(vParameterMap, null);
                    }, (vParameterMap.interval ? vParameterMap.interval : 1000));
                    break;
                default:
                    //エラー
                    if (aspit.isFunction(vParameterMap.error)) {
                        vParameterMap.error(json);
                    }
                    break;
            }
        };
        window.setTimeout(function () {
            aspit.ajaxJSON(xParameterMap);
        }, (vFirstWait ? vFirstWait : (vParameterMap.interval ? vParameterMap.interval : 1000)));
    };
    //endregion

    //region 帳票関連処理
    /**
     * 帳票表示設定レイヤ表示PDFの表示処理
     *
     * aspit.openConfigurePdfLayer()
     */
    Aspit.prototype.openConfigurePdfLayer = function () {
        const xLayerLevel = 1;
        const $xLayerWrapper = _getLayerWrapper(xLayerLevel);
        const xData = aspit.getFormData(formConfigurePdfLayer, null, null);
        //レイヤラッパーをクリア
        $xLayerWrapper.empty();
        //Ajax呼び出し
        aspit.load({
            selector: $xLayerWrapper.selector,
            name: "openConfigurePdfLayer",
            url: formConfigurePdfLayer.action,
            data: xData,
            success: function () {
                aspit.openLayer(xLayerLevel);
            },
            error: function (responseText) {
                //Ajaxエラー
                $("body").empty().append(responseText);
            }
        });
    };
    /**
     * 帳票表示設定レイヤ表示PDFの更新処理
     *
     * aspit.updateConfigurePdfLayer()
     */
    Aspit.prototype.updateConfigurePdfLayer = function () {
        const xLayerLevel = 1;
        //処理待ち画像表示
        aspit.openLoadingWait();
        //送信データ配列取得
        const xData = aspit.getFormData(formConfigurePdf, null, null);
        //Ajax呼び出し
        aspit.ajaxJSON({
            name: "updateConfigurePdfLayer",
            url: formConfigurePdf.action,
            data: xData,
            success: function () {
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
                aspit.closeLayer(xLayerLevel);
            },
            error: function () {
                //Ajaxエラー
                top.window.location.href = URL_ERROR;
            },
            complete: function () { // 共通後処理
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        });
    };
    // noinspection JSUnusedGlobalSymbols
    /**
     * [L_プレビューログF]を元にPDFを表示orダウンロード
     *
     * aspit.showPdfByPreviewLog(vShoriId, vTitle[, vWidth[, vHeight[, vOptions]]])
     *
     * @param {string} vShoriId   L_プレビューログF.処理ID
     * @param {string} vTitle     タイトル
     * @param {number} [vWidth]   幅（省略可）
     * @param {number} [vHeight]  高さ（省略可）
     * @param {object} [vOptions] その他のポップアップオプション（省略可）
     * @param {boolean} [vIsFileServer] ファイルサーバのPDFを表示の場合true（規定値：true）
     */
    Aspit.prototype.showPdfByPreviewLog = function (vShoriId, vTitle, vWidth, vHeight, vOptions, vIsFileServer) {
        if (aspit.isEdge()) {
            //帳票ファイルダウンロード
            formDownloadPdf.shoriId.value = vShoriId;
            formDownloadPdf.submit();
        } else {
            let xFileServer = "1";
            if (vIsFileServer !== undefined && !vIsFileServer) {
                xFileServer = "0";
            }
            //ポップアップ
            const xUrl = URL_SHOW_PDF + "?shoriId=" + vShoriId + "&fcmode=" + FC_MODE + "&programId=" + PROGRAMID + "&title=" + vTitle + "&fileServer=" + xFileServer;
            aspit.openWindow(xUrl, "", vWidth, vHeight, vOptions);
        }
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
     * @param {object}  [vOptions]      その他のオプション（省略可）
     * @param {boolean} [vIsFileServer] ファイルサーバのPDFを表示の場合true（規定値：false）
     */
    Aspit.prototype.showPdf = function (vFile, vTitle, vWidth, vHeight, vOptions, vIsFileServer) {
        let xFileServer = "0";
        if (vIsFileServer) {
            xFileServer = "1";
        }
        const xUrl = URL_SHOW_PDF + "?file=" + vFile + "&title=" + vTitle + "&fileServer=" + xFileServer;
        let xOptionMap = vOptions;
        if (xOptionMap) {
            if ("scrollbars" in vOptions) {
                //指定を優先;
            } else {
                //aspit.openWindow()の導入前互換
                xOptionMap["scrollbars"] = "no";
            }
        } else {
            //aspit.openWindow()の導入前互換
            xOptionMap = {"scrollbars": "no"};
        }
        aspit.openWindow(xUrl, "", vWidth, vHeight, xOptionMap);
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
     * @param {object} [vOptions] その他のオプション（省略可）
     */
    Aspit.prototype.showFileServerPdf = function (vFile, vTitle, vWidth, vHeight, vOptions) {
        aspit.showPdf(vFile, vTitle, vWidth, vHeight, vOptions, true);
    };
    //endregion

    /**
     * ポップアップウィンドウの表示処理
     *
     * aspit.openWindow([vUrl[, vName[, vWidth[, vHeight[, vOptions]]]]])
     *
     * @param {string} [vUrl]     URL（省略時、後からPOSTするために使うURL_BLANK）
     * @param {string} [vName]    ウィンドウ名（省略可）
     * @param {number} [vWidth]   幅（省略可）
     * @param {number} [vHeight]  高さ（省略可）
     * @param {object} [vOptions] その他のオプション（省略可）
     * @return {object} ウィンドウオブジェクト
     */
    Aspit.prototype.openWindow = function (vUrl, vName, vWidth, vHeight, vOptions) {
        let xUrl = URL_BLANK;
        if (vUrl) {
            xUrl = vUrl;
        }
        let xName = "";
        if (vName) {
            xName = vName;
        }
        const xOptionMap = {
            "width": 900,
            "height": 600,
            "left": 50,
            "top": 50,
            "menubar": "no",
            "toolbar": "no",
            "location": "no",
            "status": "no",
            "resizable": "yes",
            "scrollbars": "yes"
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
        let xOption = "";
        _.each(xOptionMap, function (val, key) {
            if (xOption) {
                xOption += ",";
            }
            xOption += key + "=" + val;
        });
        return window.open(xUrl, xName, xOption);
    };
}
// ASPIT共通ライブラリの初期化（初回のみ実行・ココマデ）

//----- aspitグローバルオブジェクト
let aspit;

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

