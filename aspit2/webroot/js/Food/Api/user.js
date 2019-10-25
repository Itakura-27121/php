/*以下、グローバル変数定義 */
/*global searchUser_criteriaForm: false */
/*global searchUser_meisaiForm: false */

/**
 * ユーザ検索レイヤ（テキスト型検索レイヤ）用JavaScript関数ファイル
 *
 * このファイルの修正時は以下の３ファイルを更新すること！！
 * ・doc\テキスト型の検索レイヤについて\user.md
 * ・webroot\js\Food\Api\Api.js.history
 * ・webroot\js\Food\aspit_Revision.php
 *
 * @version 別ファイル参照
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchUser_criteriaForm
 */

/**
 * 明細フォームの要素定義
 *
 * @typedef {Object} searchUser_meisaiForm
 * @property {Object} currentSelected
 */

// noinspection JSUnusedGlobalSymbols
/**
 * AspitSearchUser オブジェクトの取得
 * @returns {AspitSearchUser}
 */
function getAspitSearch_user() { // jshint ignore:line
    return new AspitSearchUser();
}

// 検索レイヤ用ライブラリの初期化（初回のみ実行・ココカラ）
if (typeof(window.AspitSearchUser) === "undefined") {
    // AspitSearchUser オブジェクトのコンストラクタ（何もしない）
    var AspitSearchUser = function () {
        return this;
    };

    //----- 初期処理
    // noinspection JSUnusedLocalSymbols
    /**
     * 検索レイヤ用の初期処理。
     *
     * aspitSearchUser.initialize(vLayerLevel, vType, vTextSelector, vLabelSelector, vCriteriaFactory)
     *
     * @param {number}   vLayerLevel      レイヤ階層値。１～３。
     * @param {string}   vType            検索レイヤの種類（"employee"）
     * @param {string}   vTextSelector    テキストのセレクタ
     * @param {string}   vLabelSelector   ラベルのセレクタ
     * @param {function} vCriteriaFactory 'key:value'形式条件データの生成関数（"fcmode"、"baseDate"、"tenpoKubun"は未定義時設定されるので、最小は空要素返却）
     */
    AspitSearchUser.prototype.initialize = function (vLayerLevel, vType, vTextSelector, vLabelSelector, vCriteriaFactory) {
        /*--------------------
         * ローカル変数初期化
         */
        var aspitSearchUser = this;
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
        //クリアボタン・押下時処理
        $("#searchUser_actionClearCriteria").on("click", function () {
            xLockButtons();
            searchUser_criteriaForm.reset();
            xUnlockButtons();
        });
        //検索ボタン・押下時処理
        $("#searchUser_actionSearch").on("click", function () {
            xLockButtons();
            if (aspitSearchUser.validateForm()) {
                var xMergeData = [{
                    "name": "search",
                    "value": "1"
                }];
                aspitSearchUser.searchMeisai(aspit.getFormData(searchUser_criteriaForm, xMergeData, null));
            }
            xUnlockButtons();
        });
        //ページネーションイベント処理
        var $meisaiContainer = $("#searchUser_meisaiContainer");
        $meisaiContainer.on("click", "#searchUser_paginationArea .pagination-button", function () {
            xLockButtons();
            var xName = "";
            switch (this.id) {
                case "searchUser_meisai_first":
                    xName = "first";
                    break;
                case "searchUser_meisai_prev":
                    xName = "prev";
                    break;
                case "searchUser_meisai_next":
                    xName = "next";
                    break;
                case "searchUser_meisai_last":
                    xName = "last";
                    break;
            }
            var xMergeData = [{
                "name": "search",
                "value": "0"
            }];
            aspitSearchUser.searchMeisai(aspit.getFormData(searchUser_meisaiForm, xMergeData, xName));
            xUnlockButtons();
        });
        $meisaiContainer.on("change", "#searchUser_meisai_page", function () {
            xLockButtons();
            aspitSearchUser.searchMeisai(aspit.getFormData(searchUser_meisaiForm, null, "page"));
            xUnlockButtons();
        });
        //リンク押下時処理
        $meisaiContainer.on("click", "span.link-text", function () {
            var $row = $(this).parent().parent();
            $text.val($row.find("input.record-value").val());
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
    AspitSearchUser.prototype.validateForm = function () {
        //ユーザID：半角変換・コードチェック(最大8桁)
        var $userId = $("#searchUser_userId");
        aspit.modifyZenkakuToHankaku($userId);
        if (!aspit.validateStringCode($userId, "ユーザID", 8)) {
            return false;
        }
        //ユーザ名：全角文字数チェック(50)
        var $userName = $("#searchUser_userName");
        if (!aspit.validateMaxLength($userName, "ユーザ名", 50)) {
            return false;
        }
        //本部・店舗名：全角文字数チェック(50)
        var $belongName = $("#searchUser_belongName");
        if (!aspit.validateMaxLength($belongName, "本部・店舗名", 50)) {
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
    AspitSearchUser.prototype.searchMeisai = function (vData) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //明細部をクリア
        $("#searchUser_meisaiContainer").empty();
        //Ajax呼び出し
        aspit.load({
            selector: "#searchUser_meisaiContainer"
            , name: "aspitSearchUser.searchMeisai"
            , url: searchUser_criteriaForm.action
            , data: vData
            , success: function () {
                //明細表示＆縦位置調整
                var $xLayerContainer = $("#layerLevel" + searchUser_criteriaForm.layerLevel.value + "Container");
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
