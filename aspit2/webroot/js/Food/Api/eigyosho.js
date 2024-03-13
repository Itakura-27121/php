/*以下、グローバル変数定義 */
/*global searchEigyosho_criteriaForm: false */
/*global searchEigyosho_meisaiForm: false */

/**
 * 営業所検索レイヤ用JavaScript関数ファイル
 *
 * このファイルの修正時は以下の３ファイルを更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\eigyosho.md
 * ・webroot\js\Food\Api\Api.js.history
 * ・webroot\js\Food\aspit_Revision.php
 *
 * @version 別ファイル参照
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchEigyosho_criteriaForm
 * @property {Object} codeFrom
 * @property {Object} codeTo
 * @property {Object} name
 */

/**
 * 明細フォームの要素定義
 *
 * @typedef {Object} searchEigyosho_meisaiForm
 * @property {Object} currentSelected
 */

// noinspection JSUnusedGlobalSymbols
/**
 * AspitSearchEigyosho オブジェクトの取得
 * @returns {AspitSearchEigyosho}
 */
function getAspitSearch_eigyosho() { // jshint ignore:line
    return new AspitSearchEigyosho();
}

// 検索レイヤ用ライブラリの初期化（初回のみ実行・ココカラ）
if (typeof(window.AspitSearchEigyosho) === "undefined") {
    // AspitSearchEigyosho オブジェクトのコンストラクタ（何もしない）
    var AspitSearchEigyosho = function () {
        return this;
    };

    //----- 初期処理
    // noinspection JSUnusedLocalSymbols
    /**
     * 検索レイヤ用の初期処理。
     *
     * aspitSearchEigyosho.initialize(vLayerLevel, vType, vSelector, vValueKey, vTextKey, vCriteriaFactory)
     *
     * @param vLayerLevel レイヤ階層値。１～３。
     * @param vType       検索レイヤの種類（"eigyosho"）
     * @param vSelector   セレクトボックスのセレクタ
     * @param vValueKey   <option>のvalue属性用の識別用キー（"pkey", "code"）
     * @param vTextKey    <option>のvalue属性用の識別用キー（"name"）
     * @param vCriteriaFactory 'key:value'形式条件データの生成関数（"fcmode"、"baseDate"、"tenpoKubun"は未定義時設定されるので、最小は空要素返却）
     */
    AspitSearchEigyosho.prototype.initialize = function (vLayerLevel, vType, vSelector, vValueKey, vTextKey, vCriteriaFactory) {
        /*--------------------
         * ローカル変数初期化
         */
        var aspitSearchEigyosho = this;
        var $selectbox = $(vSelector);
        var xGetCurrentSelected = function () {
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
        //閉じるボタン押下時処理
        $("#searchEigyosho_actionClose").on("click", function() {
            aspit.closeLayer(vLayerLevel);
        });
        //クリアボタン押下時処理
        $("#searchEigyosho_actionClearCriteria").on("click", function () {
            xLockButtons();
            searchEigyosho_criteriaForm.reset();
            xUnlockButtons();
        });
        //検索ボタン押下時処理
        $("#searchEigyosho_actionSearch").on("click", function () {
            xLockButtons();
            if (aspitSearchEigyosho.validateForm()) {
                var xMergeData = [{"name": "currentSelected", "value": xGetCurrentSelected()}];
                aspitSearchEigyosho.searchMeisai(aspit.getFormData(searchEigyosho_criteriaForm, xMergeData, null));
            }
            xUnlockButtons();
        });
        //ページネーションイベント処理
        var $meisaiContainer = $("#searchEigyosho_meisaiContainer");
        $meisaiContainer.on("click", "#searchEigyosho_paginationArea .pagination-button", function () {
            xLockButtons();
            searchEigyosho_meisaiForm.currentSelected.value = xGetCurrentSelected();
            var xName = "";
            switch (this.id) {
                case "searchEigyosho_meisai_first":
                    xName = "first";
                    break;
                case "searchEigyosho_meisai_prev":
                    xName = "prev";
                    break;
                case "searchEigyosho_meisai_next":
                    xName = "next";
                    break;
                case "searchEigyosho_meisai_last":
                    xName = "last";
                    break;
            }
            aspitSearchEigyosho.searchMeisai(aspit.getFormData(searchEigyosho_meisaiForm, null, xName));
            xUnlockButtons();
        });
        $meisaiContainer.on("change", "#searchEigyosho_meisai_page", function () {
            xLockButtons();
            searchEigyosho_meisaiForm.currentSelected.value = xGetCurrentSelected();
            aspitSearchEigyosho.searchMeisai(aspit.getFormData(searchEigyosho_meisaiForm, null, "page"));
            xUnlockButtons();
        });
        if ($selectbox.prop("multiple")) {
            //チェックボックス押下時処理
            $meisaiContainer.on("click", "input.checkbox", function () {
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
            $meisaiContainer.on("click", "span.link-text", function () {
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
    AspitSearchEigyosho.prototype.validateForm = function () {
        //コード：半角変換・コードチェック(最大3桁)・大小比較チェック
        var $codeFrom = $(searchEigyosho_criteriaForm.codeFrom);
        var $codeTo = $(searchEigyosho_criteriaForm.codeTo);
        aspit.modifyZenkakuToHankaku($codeFrom);
        aspit.modifyZenkakuToHankaku($codeTo);
        if (!aspit.validateNumericCode1($codeFrom, "コード(開始)", 3)) {
            return false;
        }
        if (!aspit.validateNumericCode1($codeTo, "コード(終了)", 3)) {
            return false;
        }
        if (!aspit.validateCompareNumeric($codeFrom, $codeTo, "コード")) {
            return false;
        }
        //名称：全角文字数チェック(30)
        var $name = $(searchEigyosho_criteriaForm.name);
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
    AspitSearchEigyosho.prototype.searchMeisai = function (vData) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //明細部をクリア
        $("#searchEigyosho_meisaiContainer").empty();
        //Ajax呼び出し
        aspit.load({
            selector: "#searchEigyosho_meisaiContainer"
            , name: "aspitSearchEigyosho.searchMeisai"
            , url: searchEigyosho_criteriaForm.action
            , data: vData
            , success: function () {
                //明細表示＆縦位置調整
                var $xLayerContainer = $("#layerLevel" + searchEigyosho_criteriaForm.layerLevel.value + "Container");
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
