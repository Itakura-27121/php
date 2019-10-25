/*以下、グローバル変数定義 */
/*global searchKigyoShokuzai_criteriaForm: false */
/*global searchKigyoShokuzai_meisaiForm: false */

/**
 * 企業食材検索レイヤ（テキスト型検索レイヤ）用JavaScript関数ファイル
 *
 * このファイルの修正時は以下の３ファイルを更新すること！！
 * ・doc\テキスト型の検索レイヤについて\kigyoShokuzai.md
 * ・webroot\js\Food\Api\Api.js.history
 * ・webroot\js\Food\aspit_Revision.php
 *
 * @version 別ファイル参照
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchKigyoShokuzai_criteriaForm
 * @property {Object} pageLimit
 * @property {Object} searchKigyoShokuzai_daibunrui
 * @property {Object} searchKigyoShokuzai_chubunrui
 * @property {Object} searchKigyoShokuzai_codeFrom
 * @property {Object} searchKigyoShokuzai_codeTo
 * @property {Object} searchKigyoShokuzai_codeList
 * @property {Object} searchKigyoShokuzai_codeMethod
 * @property {Object} searchKigyoShokuzai_name
 * @property {Object} searchKigyoShokuzai_kikaku
 * @property {Object} searchKigyoShokuzai_useFilter
 * @property {Object} searchKigyoShokuzai_orderBookFilter
 */

/**
 * 明細フォームの要素定義
 *
 * @typedef {Object} searchKigyoShokuzai_meisaiForm
 * @property {Object} addedShokuzaiCodeList
 * @property {Object} disabledShokuzaiCodeList
 */

// noinspection JSUnusedGlobalSymbols
/**
 * AspitSearchKigyoShokuzai オブジェクトの取得
 * @returns {AspitSearchKigyoShokuzai}
 */
function getAspitSearch_kigyoShokuzai() { // jshint ignore:line
    return new AspitSearchKigyoShokuzai();
}

// 検索レイヤ用ライブラリの初期化（初回のみ実行・ココカラ）
if (typeof (window.AspitSearchKigyoShokuzai) === "undefined") {
    // AspitSearchKigyoShokuzai オブジェクトのコンストラクタ（何もしない）
    var AspitSearchKigyoShokuzai = function () {
        return this;
    };
    var _dfd_daibunrui = null;
    var _dfd_chubunrui = null;

    //----- グローバル変数
    /**
     * 表示件数の値（初期値10）
     * @type {string}
     */
    AspitSearchKigyoShokuzai.prototype.pageLimit = "10";
    /**
     * 食材コード指定方法の値（初期値1:値指定）
     * @type {string}
     */
    AspitSearchKigyoShokuzai.prototype.codeMethod = "1";
    /**
     * 取扱食材の値（初期値1:取扱中）
     * @type {string}
     */
    AspitSearchKigyoShokuzai.prototype.useFilter = "1";
    /**
     * オーダーブック登録状況の値（初期値9:全て）
     * @type {string}
     */
    AspitSearchKigyoShokuzai.prototype.orderBookFilter = "9";

    //----- 初期処理
    // noinspection JSUnusedLocalSymbols
    /**
     * 検索レイヤ用の初期処理。
     *
     * aspitSearchKigyoShokuzai.initialize(vLayerLevel, vType, vTextSelector, vLabelSelector, vCriteriaFactory)
     *
     * @param {number}   vLayerLevel      レイヤ階層値。１～３。
     * @param {string}   vType            検索レイヤの種類（"employee"）
     * @param {string}   vTextSelector    テキストのセレクタ
     * @param {string}   vLabelSelector   ラベルのセレクタ
     * @param {function} vCriteriaFactory 'key:value'形式条件データの生成関数（"fcmode"、"baseDate"、"tenpoKubun"は未定義時設定されるので、最小は空要素返却）
     */
    AspitSearchKigyoShokuzai.prototype.initialize = function (vLayerLevel, vType, vTextSelector, vLabelSelector, vCriteriaFactory) {
        /*--------------------
         * セレクトボックスDeferredインタフェース作成
         */
        //大分類セレクト用
        var daibunruiCriteriaFactory = function () {
            var kigyoCode = 0;
            if (searchKigyoShokuzai_criteriaForm.kigyoCode) {
                kigyoCode = searchKigyoShokuzai_criteriaForm.kigyoCode.value;
            }
            return {
                "kigyoCode": kigyoCode
            };
        };
        _dfd_daibunrui = aspit.createSelectboxDeferred("daibunrui", "#searchKigyoShokuzai_daibunrui", "code", "name", daibunruiCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての大分類"
        }]);
        //中分類セレクト用
        var chubunruiCriteriaFactory = function () {
            var kigyoCode = 0;
            if (searchKigyoShokuzai_criteriaForm.kigyoCode) {
                kigyoCode = searchKigyoShokuzai_criteriaForm.kigyoCode.value;
            }
            var daibunruiCode = $("#searchKigyoShokuzai_daibunrui").val();
            return {
                "kigyoCode": kigyoCode,
                "daibunruiCode": daibunruiCode,
                "fixOnly": daibunruiCode === "0"
            };
        };
        _dfd_chubunrui = aspit.createSelectboxDeferred("chubunrui", "#searchKigyoShokuzai_chubunrui", "code", "name", chubunruiCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての中分類"
        }]);
        /*--------------------
         * ローカル変数初期化
         */
        var aspitSearchKigyoShokuzai = this;
        var $text = jQuery(vTextSelector);
        var $label = jQuery(vLabelSelector);
        var xData = vCriteriaFactory();
        var xCallback = null;
        var xRepeatAdding = false;
        var xCookiePrefix = "";
        var windowTmfk20 = null;
        if ("callback" in xData) {
            xCallback = xData["callback"];
        }
        if ("repeatAdding" in xData) {
            xRepeatAdding = xData["repeatAdding"];
        }
        if ("cookiePrefix" in xData) {
            xCookiePrefix = xData["cookiePrefix"];
        }
        var xLockButtons = function () {
            $(".text-button, .image-button").prop("disabled", true);
        };
        var xUnlockButtons = function () {
            window.setTimeout(function () {
                //100ミリ秒後にdisabledを解除
                $(".text-button, .image-button").prop("disabled", false);
            }, 100);
        };
        /*--------------------
         * イベントのアクション割り当て
         */
        //大分類セレクトの変更イベント
        $("#searchKigyoShokuzai_daibunrui").on("change", function () {
            _dfd_chubunrui();
        });
        //検索条件の開閉
        $("#searchKigyoShokuzai_actionToggleCriteria").on("click", function () {
            xLockButtons();
            aspitSearchKigyoShokuzai.toggleSearchBlock();
            if ($("#searchKigyoShokuzai_meisaiContainer").html()) {
                //明細部が空でない場合縦位置調整
                var $xLayerContainer = $("#layerLevel" + searchKigyoShokuzai_criteriaForm.layerLevel.value + "Container");
                aspit.adjustLayerVerticalPosition($xLayerContainer, xData["layerTop"]);
            }
            xUnlockButtons();
        });
        //食材コード・指定方法の変更
        $(searchKigyoShokuzai_criteriaForm.searchKigyoShokuzai_codeMethod).on("change", aspitSearchKigyoShokuzai.changeCodeMethod);
        //クリアボタン・押下時処理
        $("#searchKigyoShokuzai_actionClearCriteria").on("click", function () {
            xLockButtons();
            searchKigyoShokuzai_criteriaForm.reset();
            aspitSearchKigyoShokuzai.changeCodeMethod();
            _dfd_chubunrui();
            xUnlockButtons();
        });
        //検索ボタン・押下時処理
        $("#searchKigyoShokuzai_actionSearch").on("click", function () {
            xLockButtons();
            if (aspitSearchKigyoShokuzai.validateForm()) {
                aspitSearchKigyoShokuzai.pageLimit = $(searchKigyoShokuzai_criteriaForm.pageLimit).val();
                aspitSearchKigyoShokuzai.codeMethod = $(searchKigyoShokuzai_criteriaForm.searchKigyoShokuzai_codeMethod).filter(":checked").val();
                aspitSearchKigyoShokuzai.useFilter = $(searchKigyoShokuzai_criteriaForm.searchKigyoShokuzai_useFilter).filter(":checked").val();
                aspitSearchKigyoShokuzai.orderBookFilter = $(searchKigyoShokuzai_criteriaForm.searchKigyoShokuzai_orderBookFilter).filter(":checked").val();
                if (xCookiePrefix) {
                    aspit.saveCookie(xCookiePrefix + "pageLimit", aspitSearchKigyoShokuzai.pageLimit);
                    aspit.saveCookie(xCookiePrefix + "codeMethod", aspitSearchKigyoShokuzai.codeMethod);
                    aspit.saveCookie(xCookiePrefix + "useFilter", aspitSearchKigyoShokuzai.useFilter);
                    aspit.saveCookie(xCookiePrefix + "orderBookFilter", aspitSearchKigyoShokuzai.orderBookFilter);
                }
                var xMergeData = [{
                    "name": "search",
                    "value": "1"
                }];
                aspitSearchKigyoShokuzai.searchMeisai(aspit.getFormData(searchKigyoShokuzai_criteriaForm, xMergeData, null));
            }
            xUnlockButtons();
        });
        //ページネーションイベント処理
        var $meisaiContainer = $("#searchKigyoShokuzai_meisaiContainer");
        $meisaiContainer.on("click", "#searchKigyoShokuzai_paginationArea .pagination-button", function () {
            xLockButtons();
            var xName = "";
            switch (this.id) {
                case "searchKigyoShokuzai_meisai_first":
                    xName = "first";
                    break;
                case "searchKigyoShokuzai_meisai_prev":
                    xName = "prev";
                    break;
                case "searchKigyoShokuzai_meisai_next":
                    xName = "next";
                    break;
                case "searchKigyoShokuzai_meisai_last":
                    xName = "last";
                    break;
            }
            var xMergeData = [{
                "name": "search",
                "value": "0"
            }];
            aspitSearchKigyoShokuzai.searchMeisai(aspit.getFormData(searchKigyoShokuzai_meisaiForm, xMergeData, xName));
            xUnlockButtons();
        });
        $meisaiContainer.on("change", "#searchKigyoShokuzai_meisai_page", function () {
            xLockButtons();
            aspitSearchKigyoShokuzai.searchMeisai(aspit.getFormData(searchKigyoShokuzai_meisaiForm, null, "page"));
            xUnlockButtons();
        });
        //リンク押下時処理
        $meisaiContainer.on("click", "span.link-text", function () {
            var $row = $(this).parent().parent();
            $text.val($row.find("input.record-value").val());
            $label.text($row.find("input.record-text").val());
            aspit.closeLayer(vLayerLevel);
        });
        if (xCallback) {
            //追加ボタン押下時処理
            $meisaiContainer.on("click", "div.action-add-shokuzai", function () {
                xLockButtons();
                var xShokuzaiData = $(this).data();
                var kigyoShokuzaiCode = xShokuzaiData["kigyoShokuzaiCode"];
                //追加済みにする
                if (aspit.isSmartphone()) {
                    $(this).parent().parent().next().find("span.state-added").removeClass("display-none");
                } else {
                    $(this).parent().parent().find("span.state-added").removeClass("display-none");
                }
                var $addedShokuzaiCodeList = $(searchKigyoShokuzai_meisaiForm.addedShokuzaiCodeList);
                var addedShokuzaiCodeList = $addedShokuzaiCodeList.val().split(",");
                addedShokuzaiCodeList.push(kigyoShokuzaiCode);
                addedShokuzaiCodeList = _.filter(_.uniq(addedShokuzaiCodeList), function (str) {
                    return (str !== "");
                });
                $addedShokuzaiCodeList.val(addedShokuzaiCodeList.join(","));
                if (!xRepeatAdding) {
                    //追加ボタンを非表示
                    var $disabledShokuzaiCodeList = $(searchKigyoShokuzai_meisaiForm.disabledShokuzaiCodeList);
                    var disabledShokuzaiCodeList = $disabledShokuzaiCodeList.val().split(",");
                    disabledShokuzaiCodeList.push(kigyoShokuzaiCode);
                    disabledShokuzaiCodeList = _.filter(_.uniq(disabledShokuzaiCodeList), function (str) {
                        return (str !== "");
                    });
                    $disabledShokuzaiCodeList.val(disabledShokuzaiCodeList.join(","));
                    $(this).addClass("display-none");
                }
                //コールバックを呼び出し
                xCallback(xShokuzaiData);
                xUnlockButtons();
            });
        }
        //設定状況確認押下時処理
        $meisaiContainer.on("click", "div.command-confirm-setting", function () {
            if (windowTmfk20 != null && !windowTmfk20.closed) {
                windowTmfk20.close();
            }
            var xUrl = $("#searchKigyoShokuzai_urlOfTmfk20").val();
            windowTmfk20 = aspit.openWindow(xUrl, "windowTmfk20", 1050, 600);
        });

        //レイヤ画面初期処理
        if (xCookiePrefix) {
            aspitSearchKigyoShokuzai.pageLimit = aspit.loadCookie(xCookiePrefix + "pageLimit", aspitSearchKigyoShokuzai.pageLimit);
            aspitSearchKigyoShokuzai.codeMethod = aspit.loadCookie(xCookiePrefix + "codeMethod", aspitSearchKigyoShokuzai.codeMethod);
            aspitSearchKigyoShokuzai.useFilter = aspit.loadCookie(xCookiePrefix + "useFilter", aspitSearchKigyoShokuzai.useFilter);
            aspitSearchKigyoShokuzai.orderBookFilter = aspit.loadCookie(xCookiePrefix + "orderBookFilter", aspitSearchKigyoShokuzai.orderBookFilter);
        }
        $(searchKigyoShokuzai_criteriaForm.pageLimit).val(aspitSearchKigyoShokuzai.pageLimit);
        $(searchKigyoShokuzai_criteriaForm.searchKigyoShokuzai_codeMethod).val([aspitSearchKigyoShokuzai.codeMethod]);
        $(searchKigyoShokuzai_criteriaForm.searchKigyoShokuzai_useFilter).val([aspitSearchKigyoShokuzai.useFilter]);
        $(searchKigyoShokuzai_criteriaForm.searchKigyoShokuzai_orderBookFilter).val([aspitSearchKigyoShokuzai.orderBookFilter]);
        aspitSearchKigyoShokuzai.changeCodeMethod();
        //・大分類セレクトと中分類セレクトの初期化
        _dfd_daibunrui()
            .then(_dfd_chubunrui)
            .done(function () {
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                }
            );
    };

    //----- 検索条件表示切替処理
    /**
     * 検索条件の表示切替処理。
     *
     * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
     */
    AspitSearchKigyoShokuzai.prototype.toggleSearchBlock = function (vFlg) {
        aspit.toggleTargetBlock($("#searchKigyoShokuzai_criteriaForm")
            , "検索条件"
            , $("#searchKigyoShokuzai_actionToggleCriteriaText")
            , $("#searchKigyoShokuzai_actionToggleCriteriaSymbol")
            , vFlg);
    };

    //----- 検索条件表示切替処理
    /**
     * 食材コード・指定方法の変更時処理。
     */
    AspitSearchKigyoShokuzai.prototype.changeCodeMethod = function () {
        var $codeRangeArea = $("#searchKigyoShokuzai_codeRangeArea");
        var $codeListArea = $("#searchKigyoShokuzai_codeListArea");
        var $codeFrom = $(searchKigyoShokuzai_criteriaForm.searchKigyoShokuzai_codeFrom);
        var $codeTo = $(searchKigyoShokuzai_criteriaForm.searchKigyoShokuzai_codeTo);
        var $codeList = $(searchKigyoShokuzai_criteriaForm.searchKigyoShokuzai_codeList);
        var $codeMethod = $(searchKigyoShokuzai_criteriaForm.searchKigyoShokuzai_codeMethod);
        switch ($codeMethod.filter(":checked").val()) {
            case "1":
            case "3":
                //値指定 or 前方一致
                $codeFrom.prop("disabled", false);
                $codeTo.prop("disabled", true);
                $codeList.prop("disabled", true);
                $codeListArea.hide();
                $codeRangeArea.show();
                break;
            case "2":
                //複数指定
                $codeFrom.prop("disabled", true);
                $codeTo.prop("disabled", true);
                $codeList.prop("disabled", false);
                $codeRangeArea.hide();
                $codeListArea.show();
                break;
            case "4":
                //範囲指定
                $codeFrom.prop("disabled", false);
                $codeTo.prop("disabled", false);
                $codeList.prop("disabled", true);
                $codeListArea.hide();
                $codeRangeArea.show();
                break;
        }
    };

    //----- 検索条件検証処理
    /**
     * 検索ボタン押下時の入力条件検証処理。
     *
     * @returns {boolean} 検証結果
     */
    AspitSearchKigyoShokuzai.prototype.validateForm = function () {
        //食材コード：半角変換・食材コードチェック(最大13桁)・大小比較チェック
        var $codeFrom = $(searchKigyoShokuzai_criteriaForm.searchKigyoShokuzai_codeFrom);
        var $codeTo = $(searchKigyoShokuzai_criteriaForm.searchKigyoShokuzai_codeTo);
        var $codeList = $(searchKigyoShokuzai_criteriaForm.searchKigyoShokuzai_codeList);
        var $codeMethod = $(searchKigyoShokuzai_criteriaForm.searchKigyoShokuzai_codeMethod);
        aspit.modifyZenkakuToHankaku($codeFrom);
        aspit.modifyZenkakuToHankaku($codeTo);
        switch ($codeMethod.filter(":checked").val()) {
            case "1":
                //値指定
                if (!aspit.validateStringCode($codeFrom, "食材コード", 13)) {
                    return false;
                }
                break;
            case "3":
                //前方一致
                if (!aspit.validateStringCode($codeFrom, "食材コード", 13)) {
                    return false;
                }
                break;
            case "4":
                //範囲指定
                if (!aspit.validateStringCode($codeFrom, "食材コード(開始)", 13)) {
                    return false;
                }
                if (!aspit.validateStringCode($codeTo, "食材コード(終了)", 13)) {
                    return false;
                }
                if (!aspit.validateCompareString($codeFrom, $codeTo, "食材コード")) {
                    return false;
                }
                break;
            case "2":
                //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
                var codeList = aspit.zenkakuToHankaku($codeList.val());
                var xArray = codeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
                xArray = _.filter(xArray, function (str) {
                    return (str !== "");
                });
                $codeList.val(xArray.join("\n"));
                //次に配列要素を順番に入力値検証
                for (var xIdx = 0; xIdx < xArray.length; xIdx++) {
                    var xTempValue = aspit.convertByRule(xArray[xIdx]);
                    if (xTempValue !== "") {
                        if (!aspit.isValidStringCode(xTempValue)) {
                            alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, "食材コード"));
                            aspit.setFocus($codeList);
                            return false;
                        }
                        if (!aspit.isValidMaxLength(xTempValue, 13)) {
                            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "半角13文字"));
                            aspit.setFocus($codeList);
                            return false;
                        }
                    } else {
                        xArray.splice(xIdx, 1);
                    }
                }
                if (xArray.length > 200) {
                    alert("200件まで指定可能です");
                    aspit.setFocus($codeList);
                    return false;
                }
                $codeList.val(xArray.join("\n"));
                break;
        }
        //食材名称：全角文字数チェック(50)
        var $name = $(searchKigyoShokuzai_criteriaForm.searchKigyoShokuzai_name);
        if (!aspit.validateMaxLength($name, "食材名称", 50)) {
            return false;
        }
        //規格：全角文字数チェック(20)
        var $kikaku = $(searchKigyoShokuzai_criteriaForm.searchKigyoShokuzai_kikaku);
        if (!aspit.validateMaxLength($kikaku, "規格", 20)) {
            return false;
        }
        //OK
        return true;
    };

    //----- 検索処理
    /**
     * 検索ボタン押下時処理（入力条件検証済）。
     *
     * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
     */
    AspitSearchKigyoShokuzai.prototype.searchMeisai = function (vData) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //明細部をクリア
        $("#searchKigyoShokuzai_meisaiContainer").empty();
        //Ajax呼び出し
        aspit.load({
            selector: "#searchKigyoShokuzai_meisaiContainer"
            , name: "aspitSearchKigyoShokuzai.searchMeisai"
            , url: searchKigyoShokuzai_criteriaForm.action
            , data: vData
            , success: function () {
                //明細表示＆検索部を閉じる＆縦位置調整
                aspit.apiSearch["kigyoShokuzai"].toggleSearchBlock(false);
                var $xLayerContainer = $("#layerLevel" + searchKigyoShokuzai_criteriaForm.layerLevel.value + "Container");
                aspit.adjustLayerVerticalPosition($xLayerContainer, vData["layerTop"]);
            }
            , error: function (responseText) {
                //Ajaxエラー
                $("body").empty().append(responseText);
            }
            , complete: function () {
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        });

    };
}
// 検索レイヤ用ライブラリの初期化（初回のみ実行・ココマデ）
