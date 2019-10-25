/*以下、グローバル変数定義 */
/*global searchUnit_criteriaForm: false */
/*global searchUnit_meisaiForm: false */

/**
 * 単位検索レイヤ（テキスト型検索レイヤ）用JavaScript関数ファイル
 *
 * このファイルの修正時は以下の３ファイルを更新すること！！
 * ・doc\テキスト型の検索レイヤについて\unit.md
 * ・webroot\js\Food\Api\Api.js.history
 * ・webroot\js\Food\aspit_Revision.php
 *
 * @version 別ファイル参照
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchUnit_criteriaForm
 * @property {Object} codeFrom
 * @property {Object} codeTo
 * @property {Object} name
 */

/**
 * 明細フォームの要素定義
 *
 * @typedef {Object} searchUnit_meisaiForm
 * @property {Object} currentSelected
 */

// noinspection JSUnusedGlobalSymbols
/**
 * AspitSearchUnit オブジェクトの取得
 * @returns {AspitSearchUnit}
 */
function getAspitSearch_unit() { // jshint ignore:line
    return new AspitSearchUnit();
}

// 検索レイヤ用ライブラリの初期化（初回のみ実行・ココカラ）
if (typeof(window.AspitSearchUnit) === "undefined") {
    // AspitSearchUnit オブジェクトのコンストラクタ（何もしない）
    var AspitSearchUnit = function () {
        return this;
    };

    //----- 初期処理
    // noinspection JSUnusedLocalSymbols
    /**
     * 検索レイヤ用の初期処理。
     *
     * aspitSearchUnit.initialize(vLayerLevel, vType, vTextSelector, vLabelSelector, vCriteriaFactory)
     *
     * @param {number}   vLayerLevel      レイヤ階層値。１～３。
     * @param {string}   vType            検索レイヤの種類（"employee"）
     * @param {string}   vTextSelector    テキストのセレクタ
     * @param {string}   vLabelSelector   ラベルのセレクタ
     * @param vCriteriaFactory 'key:value'形式条件データの生成関数（"fcmode"、"baseDate"、"tenpoKubun"は未定義時設定されるので、最小は空要素返却）
     */
    AspitSearchUnit.prototype.initialize = function (vLayerLevel, vType, vTextSelector, vLabelSelector, vCriteriaFactory) {
        /*--------------------
         * ローカル変数初期化
         */
        var aspitSearchUnit = this;
        var $text = jQuery(vTextSelector);
        var $label = jQuery(vLabelSelector);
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
        //クリアボタン押下時処理
        $("#searchUnit_actionClearCriteria").on("click", function () {
            xLockButtons();
            searchUnit_criteriaForm.reset();
            xUnlockButtons();
        });
        //検索ボタン押下時処理
        $("#searchUnit_actionSearch").on("click", function () {
            xLockButtons();
            if (aspitSearchUnit.validateForm()) {
                var xMergeData = [{
                    "name": "search",
                    "value": "1"
                }];
                aspitSearchUnit.searchMeisai(aspit.getFormData(searchUnit_criteriaForm, xMergeData, null));
            }
            xUnlockButtons();
        });
        //ページネーションイベント処理
        var $meisaiContainer = $("#searchUnit_meisaiContainer");
        $meisaiContainer.on("click", "#searchUnit_paginationArea .pagination-button", function () {
            xLockButtons();
            var xName = "";
            switch (this.id) {
                case "searchUnit_meisai_first":
                    xName = "first";
                    break;
                case "searchUnit_meisai_prev":
                    xName = "prev";
                    break;
                case "searchUnit_meisai_next":
                    xName = "next";
                    break;
                case "searchUnit_meisai_last":
                    xName = "last";
                    break;
            }
            var xMergeData = [{
                "name": "search",
                "value": "0"
            }];
            aspitSearchUnit.searchMeisai(aspit.getFormData(searchUnit_meisaiForm, xMergeData, xName));
            xUnlockButtons();
        });
        $meisaiContainer.on("change", "#searchUnit_meisai_page", function () {
            xLockButtons();
            aspitSearchUnit.searchMeisai(aspit.getFormData(searchUnit_meisaiForm, null, "page"));
            xUnlockButtons();
        });
        //リンク押下時処理
        $meisaiContainer.on("click", "span.link-text", function () {
            var $row = $(this).parent().parent();
            $text.val($row.find("input.record-value").val()).trigger("change");
            $label.text($row.find("input.record-text").val());
            aspit.closeLayer(vLayerLevel);
        });

        //レイヤ画面初期処理
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    };

    //----- 検索条件検証処理
    /**
     * 検索ボタン押下時の入力条件検証処理。
     *
     * @returns {boolean} 検証結果
     */
    AspitSearchUnit.prototype.validateForm = function () {
        //コード：半角変換・コードチェック(最大4桁)・大小比較チェック
        var $codeFrom = $(searchUnit_criteriaForm.codeFrom);
        var $codeTo = $(searchUnit_criteriaForm.codeTo);
        aspit.modifyZenkakuToHankaku($codeFrom);
        aspit.modifyZenkakuToHankaku($codeTo);
        if (!aspit.validateNumericCode0($codeFrom, "コード(開始)", 4)) {
            return false;
        }
        if (!aspit.validateNumericCode0($codeTo, "コード(終了)", 4)) {
            return false;
        }
        if (!aspit.validateCompareNumeric($codeFrom, $codeTo, "コード")) {
            return false;
        }
        //名称：全角文字数チェック(8)
        var $name = $(searchUnit_criteriaForm.name);
        if (!aspit.validateMaxLength($name, "名称", 8)) {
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
    AspitSearchUnit.prototype.searchMeisai = function (vData) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //明細部をクリア
        $("#searchUnit_meisaiContainer").empty();
        //Ajax呼び出し
        aspit.load({
            selector: "#searchUnit_meisaiContainer"
            , name: "aspitSearchUnit.searchMeisai"
            , url: searchUnit_criteriaForm.action
            , data: vData
            , success: function () {
                //明細表示＆縦位置調整
                var $xLayerContainer = $("#layerLevel" + searchUnit_criteriaForm.layerLevel.value + "Container");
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
