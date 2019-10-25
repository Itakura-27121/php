/*以下、グローバル変数定義 */
/*global searchFcOwnerTenpo_criteriaForm: false */
/*global searchFcOwnerTenpo_meisaiForm: false */

/**
 * FCオーナー管理店舗検索レイヤ用JavaScript関数ファイル
 *
 * このファイルの修正時は以下の３ファイルを更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\fcOwnerTenpo.md
 * ・webroot\js\Food\Api\Api.js.history
 * ・webroot\js\Food\aspit_Revision.php
 *
 * @version 別ファイル参照
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchFcOwnerTenpo_criteriaForm
 * @property {Object} codeFrom
 * @property {Object} codeTo
 * @property {Object} name
 */

/**
 * 明細フォームの要素定義
 *
 * @typedef {Object} searchFcOwnerTenpo_meisaiForm
 * @property {Object} currentSelected
 */


// noinspection JSUnusedGlobalSymbols
/**
 * AspitSearchFcOwnerTenpo オブジェクトの取得
 * @returns {AspitSearchFcOwnerTenpo}
 */
function getAspitSearch_fcOwnerTenpo() { // jshint ignore:line
    return new AspitSearchFcOwnerTenpo();
}

// 検索レイヤ用ライブラリの初期化（初回のみ実行・ココカラ）
if (typeof(window.AspitSearchFcOwnerTenpo) === "undefined") {
    // AspitSearchFcOwnerTenpo オブジェクトのコンストラクタ（何もしない）
    var AspitSearchFcOwnerTenpo = function () {
        return this;
    };

    //----- 初期処理
    // noinspection JSUnusedLocalSymbols
    /**
     * 検索レイヤ用の初期処理。
     *
     * aspitSearchFcOwnerTenpo.initialize(vLayerLevel, vType, vSelector, vValueKey, vTextKey, vCriteriaFactory)
     *
     * @param vLayerLevel レイヤ階層値。１～３。
     * @param vType       検索レイヤの種類（"fcOwnerTenpo"）
     * @param vSelector   セレクトボックスのセレクタ
     * @param vValueKey   <option>のvalue属性用の識別用キー（"pkey", "code"）
     * @param vTextKey    <option>のvalue属性用の識別用キー（"name"）
     * @param vCriteriaFactory 'key:value'形式条件データの生成関数（"fcmode"、"baseDate"、"tenpoKubun"は未定義時設定されるので、最小は空要素返却）
     */
    AspitSearchFcOwnerTenpo.prototype.initialize = function (vLayerLevel, vType, vSelector, vValueKey, vTextKey, vCriteriaFactory) {
        /*--------------------
         * ローカル変数初期化
         */
        var aspitSearchFcOwnerTenpo = this;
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
        //クリアボタン押下時処理
        $("#searchFcOwnerTenpo_actionClearCriteria").on("click", function () {
            xLockButtons();
            searchFcOwnerTenpo_criteriaForm.reset();
            xUnlockButtons();
        });
        //検索ボタン押下時処理
        $("#searchFcOwnerTenpo_actionSearch").on("click", function () {
            xLockButtons();
            if (aspitSearchFcOwnerTenpo.validateForm()) {
                var xMergeData = [{"name": "currentSelected", "value": xGetCurrentSelected()}];
                aspitSearchFcOwnerTenpo.searchMeisai(aspit.getFormData(searchFcOwnerTenpo_criteriaForm, xMergeData, null));
            }
            xUnlockButtons();
        });
        //ページネーションイベント処理
        var $meisaiContainer = $("#searchFcOwnerTenpo_meisaiContainer");
        $meisaiContainer.on("click", "#searchFcOwnerTenpo_paginationArea .pagination-button", function () {
            xLockButtons();
            searchFcOwnerTenpo_meisaiForm.currentSelected.value = xGetCurrentSelected();
            var xName = "";
            switch (this.id) {
                case "searchFcOwnerTenpo_meisai_first":
                    xName = "first";
                    break;
                case "searchFcOwnerTenpo_meisai_prev":
                    xName = "prev";
                    break;
                case "searchFcOwnerTenpo_meisai_next":
                    xName = "next";
                    break;
                case "searchFcOwnerTenpo_meisai_last":
                    xName = "last";
                    break;
            }
            aspitSearchFcOwnerTenpo.searchMeisai(aspit.getFormData(searchFcOwnerTenpo_meisaiForm, null, xName));
            xUnlockButtons();
        });
        $meisaiContainer.on("change", "#searchFcOwnerTenpo_meisai_page", function () {
            xLockButtons();
            searchFcOwnerTenpo_meisaiForm.currentSelected.value = xGetCurrentSelected();
            aspitSearchFcOwnerTenpo.searchMeisai(aspit.getFormData(searchFcOwnerTenpo_meisaiForm, null, "page"));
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
    AspitSearchFcOwnerTenpo.prototype.validateForm = function () {
        //コード：半角変換・コードチェック(最大4桁)・大小比較チェック
        var $codeFrom = $(searchFcOwnerTenpo_criteriaForm.codeFrom);
        var $codeTo = $(searchFcOwnerTenpo_criteriaForm.codeTo);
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
        var $name = $(searchFcOwnerTenpo_criteriaForm.name);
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
    AspitSearchFcOwnerTenpo.prototype.searchMeisai = function (vData) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //明細部をクリア
        $("#searchFcOwnerTenpo_meisaiContainer").empty();
        //Ajax呼び出し
        aspit.load({
            selector: "#searchFcOwnerTenpo_meisaiContainer"
            , name: "aspitSearchFcOwnerTenpo.searchMeisai"
            , url: searchFcOwnerTenpo_criteriaForm.action
            , data: vData
            , success: function () {
                //明細表示＆縦位置調整
                var $xLayerContainer = $("#layerLevel" + searchFcOwnerTenpo_criteriaForm.layerLevel.value + "Container");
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
