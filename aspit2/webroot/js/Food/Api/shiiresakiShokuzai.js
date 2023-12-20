/*以下、グローバル変数定義 */
/*global searchShiiresakiShokuzai_criteriaForm: false */
/*global searchShiiresakiShokuzai_meisaiForm: false */

/**
 * 仕入先食材検索レイヤ（テキスト型検索レイヤ）用JavaScript関数ファイル
 *
 * このファイルの修正時は以下の３ファイルを更新すること！！
 * ・doc\テキスト型の検索レイヤについて\shiiresakiShokuzai.md
 * ・webroot\js\Food\Api\Api.js.history
 * ・webroot\js\Food\aspit_Revision.php
 *
 * @version 別ファイル参照
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchShiiresakiShokuzai_criteriaForm
 * @property {Object} pageLimit
 * @property {Object} searchShiiresakiShokuzai_daibunrui
 * @property {Object} searchShiiresakiShokuzai_chubunrui
 * @property {Object} searchShiiresakiShokuzai_codeFrom
 * @property {Object} searchShiiresakiShokuzai_codeTo
 * @property {Object} searchShiiresakiShokuzai_codeList
 * @property {Object} searchShiiresakiShokuzai_codeMethod
 * @property {Object} searchShiiresakiShokuzai_name
 * @property {Object} searchShiiresakiShokuzai_kikaku
 * @property {Object} searchShiiresakiShokuzai_useFilter
 * @property {Object} searchShiiresakiShokuzai_shiiresakiDeliveryPattern
 * @property {Object} searchShiiresakiShokuzai_orderBookFilter
 * @property {Object} searchShiiresakiShokuzai_futeikan
 * @property {Object} searchShiiresakiShokuzai_denpyoMeisaiInputTargetRequired
 * @property {Object} searchShiiresakiShokuzai_denpyoMeisaiInputTargetOptional
 * @property {Object} searchShiiresakiShokuzai_choaisaki
 */

/**
 * 明細フォームの要素定義
 *
 * @typedef {Object} searchShiiresakiShokuzai_meisaiForm
 * @property {Object} addedShokuzaiIdList
 * @property {Object} disabledShokuzaiIdList
 */

// noinspection JSUnusedGlobalSymbols
/**
 * AspitSearchShiiresakiShokuzai オブジェクトの取得
 * @returns {AspitSearchShiiresakiShokuzai}
 */
function getAspitSearch_shiiresakiShokuzai() { // jshint ignore:line
    return new AspitSearchShiiresakiShokuzai();
}

// 検索レイヤ用ライブラリの初期化（初回のみ実行・ココカラ）
if (typeof (window.AspitSearchShiiresakiShokuzai) === "undefined") {
    // AspitSearchShiiresakiShokuzai オブジェクトのコンストラクタ（何もしない）
    var AspitSearchShiiresakiShokuzai = function () {
        return this;
    };
    var _dfd_daibunrui = null;
    var _dfd_chubunrui = null;
    var _dfd_shiiresakiDeliveryPattern = null;
    var _dfd_choaisaki = null;

    //----- グローバル変数
    /**
     * 表示件数の初期値
     * @type {string}
     */
    AspitSearchShiiresakiShokuzai.prototype.pageLimit = "10";
    /**
     * 食材コード指定方法の初期値
     * @type {string}
     */
    AspitSearchShiiresakiShokuzai.prototype.codeMethod = "1";

    //----- 初期処理
    // noinspection JSUnusedLocalSymbols
    /**
     * 検索レイヤ用の初期処理。
     *
     * aspitSearchShiiresakiShokuzai.initialize(vLayerLevel, vType, vTextSelector, vLabelSelector, vCriteriaFactory)
     *
     * @param {number}   vLayerLevel      レイヤ階層値。１～３。
     * @param {string}   vType            検索レイヤの種類（"employee"）
     * @param {string}   vTextSelector    テキストのセレクタ
     * @param {string}   vLabelSelector   ラベルのセレクタ
     * @param {function} vCriteriaFactory 'key:value'形式条件データの生成関数（"fcmode"、"baseDate"、"tenpoKubun"は未定義時設定されるので、最小は空要素返却）
     */
    AspitSearchShiiresakiShokuzai.prototype.initialize = function (vLayerLevel, vType, vTextSelector, vLabelSelector, vCriteriaFactory) {
        /*--------------------
         * ローカル変数初期化
         */
        var aspitSearchShiiresakiShokuzai = this;
        var $text = jQuery(vTextSelector);
        var $label = jQuery(vLabelSelector);
        var xData = vCriteriaFactory();
        var xCallback = null;
        var xRepeatAdding = false;
        var xCookiePrefix = "";
        var windowTmfk20 = null;
        var choaiSakiCode = "0";
        var showChoaiSaki = 0;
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
        if ("choaiSakiCode" in xData) {
            choaiSakiCode = xData["choaiSakiCode"];
        }
        if ("showChoaiSaki" in xData) {
            showChoaiSaki = xData["showChoaiSaki"];
        }
        var xUnlockButtons = function () {
            window.setTimeout(function () {
                //100ミリ秒後にdisabledを解除
                $(".text-button, .image-button").prop("disabled", false);
            }, 100);
        };
        /*--------------------
         * セレクトボックスDeferredインタフェース作成
         */
        //大分類セレクト用
        var daibunruiCriteriaFactory = function () {
            var xData = {"kigyoCode": 0};
            if (searchShiiresakiShokuzai_criteriaForm.eigyoshoCode) {
                xData["eigyoshoCode"] = searchShiiresakiShokuzai_criteriaForm.eigyoshoCode.value;
            }
            if (searchShiiresakiShokuzai_criteriaForm.kigyoCode) {
                xData["kigyoCode"] = searchShiiresakiShokuzai_criteriaForm.kigyoCode.value;
            }
            return xData;
        };
        _dfd_daibunrui = aspit.createSelectboxDeferred("daibunrui", "#searchShiiresakiShokuzai_daibunrui", "code", "name", daibunruiCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての大分類"
        }]);
        //中分類セレクト用
        var chubunruiCriteriaFactory = function () {
            var xData = {"kigyoCode": 0};
            if (searchShiiresakiShokuzai_criteriaForm.eigyoshoCode) {
                xData["eigyoshoCode"] = searchShiiresakiShokuzai_criteriaForm.eigyoshoCode.value;
            }
            if (searchShiiresakiShokuzai_criteriaForm.kigyoCode) {
                xData["kigyoCode"] = searchShiiresakiShokuzai_criteriaForm.kigyoCode.value;
            }
            xData["daibunruiCode"] = $("#searchShiiresakiShokuzai_daibunrui").val();
            xData["fixOnly"] = (xData["daibunruiCode"] === "0");
            return xData;
        };
        _dfd_chubunrui = aspit.createSelectboxDeferred("chubunrui", "#searchShiiresakiShokuzai_chubunrui", "code", "name", chubunruiCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての中分類"
        }]);
        var deliveryPatternCode = "";
        if (searchShiiresakiShokuzai_criteriaForm.deliveryPatternCode) {
            deliveryPatternCode = searchShiiresakiShokuzai_criteriaForm.deliveryPatternCode.value;
        }
        if ($("#searchShiiresakiShokuzai_shiiresakiDeliveryPattern").is("select")) {
            var shiiresakiDeliveryPatternCriteriaFactory = function () {
                var xData = {"kigyoCode": 0, "requireHacchuControl": 1};
                if (searchShiiresakiShokuzai_criteriaForm.eigyoshoCode) {
                    xData["eigyoshoCode"] = searchShiiresakiShokuzai_criteriaForm.eigyoshoCode.value;
                }
                if (searchShiiresakiShokuzai_criteriaForm.kigyoCode) {
                    xData["kigyoCode"] = searchShiiresakiShokuzai_criteriaForm.kigyoCode.value;
                }
                return xData;
            };
            _dfd_shiiresakiDeliveryPattern = aspit.createSelectboxDeferred("shiiresakiDeliveryPattern", "#searchShiiresakiShokuzai_shiiresakiDeliveryPattern", "code", "name", shiiresakiDeliveryPatternCriteriaFactory, deliveryPatternCode, false, [{
                value: "",
                text: "全ての配送パターン"
            }]);
        } else {
            _dfd_shiiresakiDeliveryPattern = aspit.createDummyDeferred();
        }
        //帳合先セレクト用
        if ($("#searchShiiresakiShokuzai_choaisaki").is("select")) {
            var shiiresakiChoaisakiCriteriaFactory = function () {
                var xData = {"kigyoCode": 0, "tenpoCode": 0, "isSelectboxChoai": 1};
                if (searchShiiresakiShokuzai_criteriaForm) {
                    xData["kigyoCode"] = searchShiiresakiShokuzai_criteriaForm.kigyoCode.value;
                    xData["tenpoCode"] = searchShiiresakiShokuzai_criteriaForm.tenpoCode.value;
                }
                return xData;
            };
            _dfd_choaisaki = aspit.createSelectboxDeferred("shiiresaki", "#searchShiiresakiShokuzai_choaisaki", "code", "name", shiiresakiChoaisakiCriteriaFactory, "0", false, [
                {value: "0", text: "選択無し"}
                , {value: "-1", text: "帳合先無し"}
            ]);
        } else {
            _dfd_choaisaki = aspit.createDummyDeferred();
        }
        /*--------------------
         * イベントのアクション割り当て
         */
        //大分類セレクトの変更イベント
        $("#searchShiiresakiShokuzai_daibunrui").on("change", function () {
            _dfd_chubunrui();
        });
        //検索条件の開閉
        $("#searchShiiresakiShokuzai_actionToggleCriteria").on("click", function () {
            xLockButtons();
            aspitSearchShiiresakiShokuzai.toggleSearchBlock();
            xUnlockButtons();
        });
        //食材コード・指定方法の変更
        $(searchShiiresakiShokuzai_criteriaForm.searchShiiresakiShokuzai_codeMethod).on("change", aspitSearchShiiresakiShokuzai.changeCodeMethod);
        //クリアボタン・押下時処理
        $("#searchShiiresakiShokuzai_actionClearCriteria").on("click", function () {
            xLockButtons();
            searchShiiresakiShokuzai_criteriaForm.reset();
            $(searchShiiresakiShokuzai_criteriaForm.pageLimit).val(aspitSearchShiiresakiShokuzai.pageLimit);
            $(searchShiiresakiShokuzai_criteriaForm.searchShiiresakiShokuzai_codeMethod).val([aspitSearchShiiresakiShokuzai.codeMethod]);
            aspitSearchShiiresakiShokuzai.changeCodeMethod();
            _dfd_chubunrui();
            xUnlockButtons();
        });
        //検索ボタン・押下時処理
        $("#searchShiiresakiShokuzai_actionSearch").on("click", function () {
            xLockButtons();
            if (aspitSearchShiiresakiShokuzai.validateForm()) {
                aspitSearchShiiresakiShokuzai.pageLimit = $(searchShiiresakiShokuzai_criteriaForm.pageLimit).val();
                aspitSearchShiiresakiShokuzai.codeMethod = $(searchShiiresakiShokuzai_criteriaForm.searchShiiresakiShokuzai_codeMethod).filter(":checked").val();
                if (xCookiePrefix) {
                    aspit.saveCookie(xCookiePrefix + "pageLimit", aspitSearchShiiresakiShokuzai.pageLimit);
                    aspit.saveCookie(xCookiePrefix + "codeMethod", aspitSearchShiiresakiShokuzai.codeMethod);
                }
                var xMergeData = [{
                    "name": "search",
                    "value": "1"
                }];
                aspitSearchShiiresakiShokuzai.searchMeisai(aspit.getFormData(searchShiiresakiShokuzai_criteriaForm, xMergeData, null));
            }
            xUnlockButtons();
        });
        //ページネーションイベント処理
        var $meisaiContainer = $("#searchShiiresakiShokuzai_meisaiContainer");
        $meisaiContainer.on("click", "#searchShiiresakiShokuzai_paginationArea .pagination-button", function () {
            xLockButtons();
            var xName = "";
            switch (this.id) {
                case "searchShiiresakiShokuzai_meisai_first":
                    xName = "first";
                    break;
                case "searchShiiresakiShokuzai_meisai_prev":
                    xName = "prev";
                    break;
                case "searchShiiresakiShokuzai_meisai_next":
                    xName = "next";
                    break;
                case "searchShiiresakiShokuzai_meisai_last":
                    xName = "last";
                    break;
            }
            var xMergeData = [{
                "name": "search",
                "value": "0"
            }];
            aspitSearchShiiresakiShokuzai.searchMeisai(aspit.getFormData(searchShiiresakiShokuzai_meisaiForm, xMergeData, xName));
            xUnlockButtons();
        });
        $meisaiContainer.on("change", "#searchShiiresakiShokuzai_meisai_page", function () {
            xLockButtons();
            aspitSearchShiiresakiShokuzai.searchMeisai(aspit.getFormData(searchShiiresakiShokuzai_meisaiForm, null, "page"));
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
                var shokuzaiId = xShokuzaiData["shokuzaiId"];
                //帳合先が異なる食材は追加できない
                if (showChoaiSaki) {
                    if (choaiSakiCode !== "0") {
                        if (xShokuzaiData["choaiSakiCode"] != choaiSakiCode) {
                            alert("帳合先が異なる食材は追加できません。");
                            xUnlockButtons();
                            return;
                        }
                    } else {
                        choaiSakiCode = xShokuzaiData["choaiSakiCode"];
                    }
                }
                //追加済みにする
                $("#" + xShokuzaiData["stateId"]).removeClass("display-none");
                var $addedShokuzaiIdList = $(searchShiiresakiShokuzai_meisaiForm.addedShokuzaiIdList);
                var addedShokuzaiIdList = $addedShokuzaiIdList.val().split(",");
                addedShokuzaiIdList.push(shokuzaiId);
                addedShokuzaiIdList = _.filter(_.uniq(addedShokuzaiIdList), function (str) {
                    return (str !== "");
                });
                $addedShokuzaiIdList.val(addedShokuzaiIdList.join(","));
                if (!xRepeatAdding) {
                    //追加ボタンを非表示
                    var $disabledShokuzaiIdList = $(searchShiiresakiShokuzai_meisaiForm.disabledShokuzaiIdList);
                    var disabledShokuzaiIdList = $disabledShokuzaiIdList.val().split(",");
                    disabledShokuzaiIdList.push(shokuzaiId);
                    disabledShokuzaiIdList = _.filter(_.uniq(disabledShokuzaiIdList), function (str) {
                        return (str !== "");
                    });
                    $disabledShokuzaiIdList.val(disabledShokuzaiIdList.join(","));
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
            var xUrl = $("#searchShiiresakiShokuzai_urlOfTmfk20").val();
            windowTmfk20 = aspit.openWindow(xUrl, "windowTmfk20", 1050, 600);
        });

        //レイヤ画面初期処理
        if (xCookiePrefix) {
            aspitSearchShiiresakiShokuzai.pageLimit = aspit.loadCookie(xCookiePrefix + "pageLimit", aspitSearchShiiresakiShokuzai.pageLimit);
            aspitSearchShiiresakiShokuzai.codeMethod = aspit.loadCookie(xCookiePrefix + "codeMethod", aspitSearchShiiresakiShokuzai.codeMethod);
        }
        $(searchShiiresakiShokuzai_criteriaForm.pageLimit).val(aspitSearchShiiresakiShokuzai.pageLimit);
        $(searchShiiresakiShokuzai_criteriaForm.searchShiiresakiShokuzai_codeMethod).val([aspitSearchShiiresakiShokuzai.codeMethod]);
        aspitSearchShiiresakiShokuzai.changeCodeMethod();
        //・大分類セレクトと中分類セレクトと仕入先配送パターンセレクトの初期化
        jQuery.when(
            _dfd_daibunrui().done(_dfd_chubunrui)
            , _dfd_shiiresakiDeliveryPattern()
            , _dfd_choaisaki()
        ).always(
            function () {
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            });
    };

    //----- 検索条件表示切替処理
    /**
     * 検索条件の表示切替処理。
     *
     * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
     */
    AspitSearchShiiresakiShokuzai.prototype.toggleSearchBlock = function (vFlg) {
        aspit.toggleTargetBlock($("#searchShiiresakiShokuzai_criteriaForm")
            , "検索条件"
            , $("#searchShiiresakiShokuzai_actionToggleCriteriaText")
            , $("#searchShiiresakiShokuzai_actionToggleCriteriaSymbol")
            , vFlg);
    };

    //----- 検索条件表示切替処理
    /**
     * 食材コード・指定方法の変更時処理。
     */
    AspitSearchShiiresakiShokuzai.prototype.changeCodeMethod = function () {
        var $codeRangeArea = $("#searchShiiresakiShokuzai_codeRangeArea");
        var $codeListArea = $("#searchShiiresakiShokuzai_codeListArea");
        var $codeFrom = $(searchShiiresakiShokuzai_criteriaForm.searchShiiresakiShokuzai_codeFrom);
        var $codeTo = $(searchShiiresakiShokuzai_criteriaForm.searchShiiresakiShokuzai_codeTo);
        var $codeList = $(searchShiiresakiShokuzai_criteriaForm.searchShiiresakiShokuzai_codeList);
        var $codeMethod = $(searchShiiresakiShokuzai_criteriaForm.searchShiiresakiShokuzai_codeMethod);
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
    AspitSearchShiiresakiShokuzai.prototype.validateForm = function () {
        //食材コード：半角変換・食材コードチェック(最大13桁)・大小比較チェック
        var $codeFrom = $(searchShiiresakiShokuzai_criteriaForm.searchShiiresakiShokuzai_codeFrom);
        var $codeTo = $(searchShiiresakiShokuzai_criteriaForm.searchShiiresakiShokuzai_codeTo);
        var $codeList = $(searchShiiresakiShokuzai_criteriaForm.searchShiiresakiShokuzai_codeList);
        var $codeMethod = $(searchShiiresakiShokuzai_criteriaForm.searchShiiresakiShokuzai_codeMethod);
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
                            alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "食材コード", "半角13文字"));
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
        var $name = $(searchShiiresakiShokuzai_criteriaForm.searchShiiresakiShokuzai_name);
        if (!aspit.validateMaxLength($name, "食材名称", 50)) {
            return false;
        }
        //規格：全角文字数チェック(20)
        var $kikaku = $(searchShiiresakiShokuzai_criteriaForm.searchShiiresakiShokuzai_kikaku);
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
    AspitSearchShiiresakiShokuzai.prototype.searchMeisai = function (vData) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //明細部をクリア
        $("#searchShiiresakiShokuzai_meisaiContainer").empty();
        //Ajax呼び出し
        aspit.load({
            selector: "#searchShiiresakiShokuzai_meisaiContainer"
            , name: "aspitSearchShiiresakiShokuzai.searchMeisai"
            , url: searchShiiresakiShokuzai_criteriaForm.action
            , data: vData
            , success: function () {
                //明細表示＆縦位置調整
                var $xLayerContainer = $("#layerLevel" + searchShiiresakiShokuzai_criteriaForm.layerLevel.value + "Container");
                aspit.adjustLayerVerticalPosition($xLayerContainer, vData["layerTop"]);
            }
            , error: function (responseText) {
                //Ajaxエラー
                $("body").empty().append(responseText);
            }
            , complete: function () {
                //検索部を閉じる
                aspit.apiSearch["shiiresakiShokuzai"].toggleSearchBlock(false);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        });

    };
}
// 検索レイヤ用ライブラリの初期化（初回のみ実行・ココマデ）
