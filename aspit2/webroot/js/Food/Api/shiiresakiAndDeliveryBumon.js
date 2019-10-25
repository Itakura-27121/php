/*以下、グローバル変数定義 */
/*global searchShiiresakiAndDeliveryBumon_criteriaForm: false */
/*global searchShiiresakiAndDeliveryBumon_meisaiForm: false */

/**
 * 仕入先＋配送部門検索レイヤ用JavaScript関数ファイル
 *
 * このファイルの修正時は以下の３ファイルを更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\shiiresakiAndDeliveryBumon.md
 * ・webroot\js\Food\Api\Api.js.history
 * ・webroot\js\Food\aspit_Revision.php
 *
 * @version 別ファイル参照
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchShiiresakiAndDeliveryBumon_criteriaForm
 * @property {Object} dataType
 * @property {Object} codeFrom
 * @property {Object} codeTo
 * @property {Object} name
 */

/**
 * 明細フォームの要素定義
 *
 * @typedef {Object} searchShiiresakiAndDeliveryBumon_meisaiForm
 * @property {Object} currentSelected
 */

// noinspection JSUnusedGlobalSymbols
/**
 * AspitSearchShiiresakiAndDeliveryBumon オブジェクトの取得
 * @returns {AspitSearchShiiresakiAndDeliveryBumon}
 */
function getAspitSearch_shiiresakiAndDeliveryBumon() { // jshint ignore:line
    return new AspitSearchShiiresakiAndDeliveryBumon();
}

// 検索レイヤ用ライブラリの初期化（初回のみ実行・ココカラ）
if ( typeof(window.AspitSearchShiiresakiAndDeliveryBumon) === "undefined" ) {
    // AspitSearchShiiresakiAndDeliveryBumon オブジェクトのコンストラクタ（何もしない）
    var AspitSearchShiiresakiAndDeliveryBumon = function () {
        return this;
    };
    
    //----- 初期処理
    // noinspection JSUnusedLocalSymbols
    /**
     * 検索レイヤ用の初期処理。
     *
     * aspitSearchShiiresakiAndDeliveryBumon.initialize(vLayerLevel, vType, vSelector, vValueKey, vTextKey, vCriteriaFactory)
     *
     * @param vLayerLevel レイヤ階層値。１～３。
     * @param vType       検索レイヤの種類（"shiiresakiAndDeliveryBumon"）
     * @param vSelector   セレクトボックスのセレクタ
     * @param vValueKey   <option>のvalue属性用の識別用キー（"pkey", "code"）
     * @param vTextKey    <option>のvalue属性用の識別用キー（"name"）
     * @param vCriteriaFactory 'key:value'形式条件データの生成関数（"fcmode"、"baseDate"、"tenpoKubun"は未定義時設定されるので、最小は空要素返却）
     */
    AspitSearchShiiresakiAndDeliveryBumon.prototype.initialize = function (vLayerLevel, vType, vSelector, vValueKey, vTextKey, vCriteriaFactory) {
        /*--------------------
         * ローカル変数初期化
         */
        var aspitSearchShiiresakiAndDeliveryBumon = this;
        var $selectbox = $(vSelector);
        var xGetCurrentSelected = function() {
            if ($selectbox.prop("multiple")) {
                var currentSelected = $selectbox.val();
                if (currentSelected) {
                    return currentSelected.join(",");
                } else {
                    return "";
                }
            } else {
                return "";
            }
        };
        var xLockButtons = function() {
            $(".text-button, .image-button").prop("disabled", true);
        };
        var xUnlockButtons = function() {
            window.setTimeout(function () {
                //100ミリ秒後にdisabledを解除
                $(".text-button, .image-button").prop("disabled", false);
            }, 100);
        };
        /*--------------------
         * イベントのアクション割り当て
         */
        //クリアボタン押下時処理
        $("#searchShiiresakiAndDeliveryBumon_actionClearCriteria").on("click", function() {
            xLockButtons();
            searchShiiresakiAndDeliveryBumon_criteriaForm.reset();
            xUnlockButtons();
        });
        //検索ボタン押下時処理
        $("#searchShiiresakiAndDeliveryBumon_actionSearch").on("click", function() {
            xLockButtons();
            if (aspitSearchShiiresakiAndDeliveryBumon.validateForm()) {
                var xMergeData = [{"name": "currentSelected", "value": xGetCurrentSelected()}];
                aspitSearchShiiresakiAndDeliveryBumon.searchMeisai(aspit.getFormData(searchShiiresakiAndDeliveryBumon_criteriaForm, xMergeData, null));
            }
            xUnlockButtons();
        });
        //ページネーションイベント処理
        var $meisaiContainer = $("#searchShiiresakiAndDeliveryBumon_meisaiContainer");
        $meisaiContainer.on("click", "#searchShiiresakiAndDeliveryBumon_paginationArea .pagination-button", function() {
            xLockButtons();
            searchShiiresakiAndDeliveryBumon_meisaiForm.currentSelected.value = xGetCurrentSelected();
            var xName = "";
            switch (this.id) {
                case "searchShiiresakiAndDeliveryBumon_meisai_first":
                    xName = "first";
                    break;
                case "searchShiiresakiAndDeliveryBumon_meisai_prev":
                    xName = "prev";
                    break;
                case "searchShiiresakiAndDeliveryBumon_meisai_next":
                    xName = "next";
                    break;
                case "searchShiiresakiAndDeliveryBumon_meisai_last":
                    xName = "last";
                    break;
            }
            aspitSearchShiiresakiAndDeliveryBumon.searchMeisai(aspit.getFormData(searchShiiresakiAndDeliveryBumon_meisaiForm, null, xName));
            xUnlockButtons();
        });
        $meisaiContainer.on("change", "#searchShiiresakiAndDeliveryBumon_meisai_page", function() {
            xLockButtons();
            searchShiiresakiAndDeliveryBumon_meisaiForm.currentSelected.value = xGetCurrentSelected();
            aspitSearchShiiresakiAndDeliveryBumon.searchMeisai(aspit.getFormData(searchShiiresakiAndDeliveryBumon_meisaiForm, null, "page"));
            xUnlockButtons();
        });
        if ($selectbox.prop("multiple")) {
            //チェックボックス押下時処理
            $meisaiContainer.on("click", "input.checkbox", function() {
                var xValue = $(this).parent().parent().find("input.record-value").val();
                if (this.checked) {
                    $selectbox.find("option[value='" + xValue + "']").prop("selected", true);
                } else {
                    $selectbox.find("option[value='" + xValue + "']").prop("selected", false);
                }
                if ($selectbox.find("option.data:selected").length > 0) {
                    $selectbox.find("option.predata").prop("selected", false);
                } else {
                    $selectbox.find("option.predata").prop("selected", true);
                }
                $selectbox.trigger("change");
            });
        } else {
            //リンク押下時処理
            $meisaiContainer.on("click", "span.link-text", function() {
                var xValue = $(this).parent().parent().find("input.record-value").val();
                $selectbox.val(xValue).trigger("change");
                aspit.closeLayer(vLayerLevel);
            });
        }
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    };
    
    //----- 検索条件検証処理
    /**
     * 検索ボタン押下時の入力条件検証処理。
     *
     * @returns {boolean} 検証結果
     */
    AspitSearchShiiresakiAndDeliveryBumon.prototype.validateForm = function () {
        //コード：半角変換・コードチェック(最大8桁)・大小比較チェック
        var $codeFrom = $(searchShiiresakiAndDeliveryBumon_criteriaForm.codeFrom);
        var $codeTo = $(searchShiiresakiAndDeliveryBumon_criteriaForm.codeTo);
        aspit.modifyZenkakuToHankaku($codeFrom);
        aspit.modifyZenkakuToHankaku($codeTo);
        if (!aspit.validateNumericCode1($codeFrom, "コード(開始)", 8)) {
            return false;
        }
        if (!aspit.validateNumericCode1($codeTo, "コード(終了)", 8)) {
            return false;
        }
        if (!aspit.validateCompareNumeric($codeFrom, $codeTo, "コード")) {
            return false;
        }
        //名称：全角文字数チェック(30)
        var $name = $(searchShiiresakiAndDeliveryBumon_criteriaForm.name);
        if (!aspit.validateMaxLength($name, "名称", 30)) {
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
    AspitSearchShiiresakiAndDeliveryBumon.prototype.searchMeisai = function (vData) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //明細部をクリア
        $("#searchShiiresakiAndDeliveryBumon_meisaiContainer").empty();
        //Ajax呼び出し
        aspit.load({
             selector   : "#searchShiiresakiAndDeliveryBumon_meisaiContainer"
            ,name       : "aspitSearchShiiresakiAndDeliveryBumon.searchMeisai"
            ,url        : searchShiiresakiAndDeliveryBumon_criteriaForm.action
            ,data       : vData
            ,success    : function() {
                //明細表示＆縦位置調整
                var $xLayerContainer = $("#layerLevel" + searchShiiresakiAndDeliveryBumon_criteriaForm.layerLevel.value + "Container");
                aspit.adjustLayerVerticalPosition($xLayerContainer, vData["layerTop"]);
            }
            ,error      : function(responseText) {
                //Ajaxエラー
                $("body").empty().append(responseText);
            }
            ,complete   : function() {
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        });

    };
}
// 検索レイヤ用ライブラリの初期化（初回のみ実行・ココマデ）
