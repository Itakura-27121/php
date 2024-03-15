/*以下、グローバル変数定義 */
/*global searchTenpo_criteriaForm: false */
/*global searchTenpo_meisaiForm: false */

/**
 * 店舗検索レイヤ用JavaScript関数ファイル
 *
 * このファイルの修正時は以下の３ファイルを更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\tenpo.md
 * ・webroot\js\Food\Api\Api.js.history
 * ・webroot\js\Food\aspit_Revision.php
 *
 * @version 別ファイル参照
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchTenpo_criteriaForm
 * @property {Object} codeFrom
 * @property {Object} codeTo
 * @property {Object} name
 */

/**
 * 明細フォームの要素定義
 *
 * @typedef {Object} searchTenpo_meisaiForm
 * @property {Object} currentSelected
 */

// noinspection JSUnusedGlobalSymbols
/**
 * AspitSearchTenpo オブジェクトの取得
 * @returns {AspitSearchTenpo}
 */
function getAspitSearch_tenpo() { // jshint ignore:line
    return new AspitSearchTenpo();
}

// 検索レイヤ用ライブラリの初期化（初回のみ実行・ココカラ）
if ( typeof(window.AspitSearchTenpo) === "undefined" ) {
    // AspitSearchTenpo オブジェクトのコンストラクタ（何もしない）
    var AspitSearchTenpo = function () {
        return this;
    };
    
    //----- 初期処理
    // noinspection JSUnusedLocalSymbols
    /**
     * 検索レイヤ用の初期処理。
     *
     * aspitSearchTenpo.initialize(vLayerLevel, vType, vSelector, vValueKey, vTextKey, vCriteriaFactory)
     *
     * @param vLayerLevel レイヤ階層値。１～３。
     * @param vType       検索レイヤの種類（"tenpo"）
     * @param vSelector   セレクトボックスのセレクタ
     * @param vValueKey   <option>のvalue属性用の識別用キー（"pkey", "code"）
     * @param vTextKey    <option>のvalue属性用の識別用キー（"name"）
     * @param vCriteriaFactory 'key:value'形式条件データの生成関数（"fcmode"、"baseDate"、"tenpoKubun"は未定義時設定されるので、最小は空要素返却）
     */
    AspitSearchTenpo.prototype.initialize = function (vLayerLevel, vType, vSelector, vValueKey, vTextKey, vCriteriaFactory) {
        /*--------------------
         * ローカル変数初期化
         */
        var aspitSearchTenpo = this;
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
        //閉じるボタン押下時処理
        $("#searchTenpo_actionClose").on("click", function() {
            aspit.closeLayer(vLayerLevel);
        });
        //クリアボタン押下時処理
        $("#searchTenpo_actionClearCriteria").on("click", function() {
            xLockButtons();
            searchTenpo_criteriaForm.reset();
            xUnlockButtons();
        });
        //検索ボタン押下時処理
        $("#searchTenpo_actionSearch").on("click", function() {
            xLockButtons();
            if (aspitSearchTenpo.validateForm()) {
                var xMergeData = [{"name": "currentSelected", "value": xGetCurrentSelected()}];
                aspitSearchTenpo.searchMeisai(aspit.getFormData(searchTenpo_criteriaForm, xMergeData, null));
            }
            xUnlockButtons();
        });
        //ページネーションイベント処理
        var $meisaiContainer = $("#searchTenpo_meisaiContainer");
        $meisaiContainer.on("click", "#searchTenpo_paginationArea .pagination-button", function() {
            xLockButtons();
            searchTenpo_meisaiForm.currentSelected.value = xGetCurrentSelected();
            var xName = "";
            switch (this.id) {
                case "searchTenpo_meisai_first":
                    xName = "first";
                    break;
                case "searchTenpo_meisai_prev":
                    xName = "prev";
                    break;
                case "searchTenpo_meisai_next":
                    xName = "next";
                    break;
                case "searchTenpo_meisai_last":
                    xName = "last";
                    break;
            }
            aspitSearchTenpo.searchMeisai(aspit.getFormData(searchTenpo_meisaiForm, null, xName));
            xUnlockButtons();
        });
        $meisaiContainer.on("change", "#searchTenpo_meisai_page", function() {
            xLockButtons();
            searchTenpo_meisaiForm.currentSelected.value = xGetCurrentSelected();
            aspitSearchTenpo.searchMeisai(aspit.getFormData(searchTenpo_meisaiForm, null, "page"));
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
    AspitSearchTenpo.prototype.validateForm = function () {
        //コード：半角変換・コードチェック(最大4桁)・大小比較チェック
        var $codeFrom = $(searchTenpo_criteriaForm.codeFrom);
        var $codeTo = $(searchTenpo_criteriaForm.codeTo);
        aspit.modifyZenkakuToHankaku($codeFrom);
        aspit.modifyZenkakuToHankaku($codeTo);
        if (!aspit.validateNumericCode1($codeFrom, "コード(開始)", 4)) {
            return false;
        }
        if (!aspit.validateNumericCode1($codeTo, "コード(終了)", 4)) {
            return false;
        }
        if (!aspit.validateCompareNumeric($codeFrom, $codeTo, "コード")) {
            return false;
        }
        //名称：全角文字数チェック(30)
        var $name = $(searchTenpo_criteriaForm.name);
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
    AspitSearchTenpo.prototype.searchMeisai = function (vData) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //明細部をクリア
        $("#searchTenpo_meisaiContainer").empty();
        //Ajax呼び出し
        aspit.load({
             selector   : "#searchTenpo_meisaiContainer"
            ,name       : "aspitSearchTenpo.searchMeisai"
            ,url        : searchTenpo_criteriaForm.action
            ,data       : vData
            ,success    : function() {
                //明細表示＆縦位置調整
                var $xLayerContainer = $("#layerLevel" + searchTenpo_criteriaForm.layerLevel.value + "Container");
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
