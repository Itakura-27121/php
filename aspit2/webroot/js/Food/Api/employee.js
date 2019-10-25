/*以下、グローバル変数定義 */
/*global searchEmployee_criteriaForm: false */
/*global searchEmployee_meisaiForm: false */
/*global isTenpo: false */

/**
 * 社員検索レイヤ用JavaScript関数ファイル
 *
 * このファイルの修正時は以下の３ファイルを更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\employee.md
 * ・webroot\js\Food\Api\Api.js.history
 * ・webroot\js\Food\aspit_Revision.php
 *
 * @version 別ファイル参照
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchEmployee_criteriaForm
 * @property {Object} codeFrom
 * @property {Object} codeTo
 * @property {Object} name
 */

/**
 * 明細フォームの要素定義
 *
 * @typedef {Object} searchEmployee_meisaiForm
 * @property {Object} currentSelected
 */

// noinspection JSUnusedGlobalSymbols
/**
 * AspitSearchEmployee オブジェクトの取得
 * @returns {AspitSearchEmployee}
 */
function getAspitSearch_employee() { // jshint ignore:line
    return new AspitSearchEmployee();
}

// 検索レイヤ用ライブラリの初期化（初回のみ実行・ココカラ）
if (typeof(window.AspitSearchEmployee) === "undefined") {
    // AspitSearchEmployee オブジェクトのコンストラクタ（何もしない）
    var AspitSearchEmployee = function () {
        return this;
    };
    var _dateBaseDate = null;
    var _dfd_tenpo = null;
    var _dfd_busho = null;

    //----- 初期処理
    // noinspection JSUnusedLocalSymbols
    /**
     * 検索レイヤ用の初期処理。
     *
     * aspitSearchEmployee.initialize(vLayerLevel, vType, vSelector, vValueKey, vTextKey, vCriteriaFactory)
     *
     * @param {number}   vLayerLevel      レイヤ階層値。１～３。
     * @param {string}   vType            検索レイヤの種類（"employee"）
     * @param {string}   vTextSelector    テキストのセレクタ
     * @param {string}   vLabelSelector   ラベルのセレクタ
     * @param {function} vCriteriaFactory 'key:value'形式条件データの生成関数（"fcmode"、"baseDate"、"tenpoKubun"は未定義時設定されるので、最小は空要素返却）
     */
    AspitSearchEmployee.prototype.initialize = function (vLayerLevel, vType, vTextSelector, vLabelSelector, vCriteriaFactory) {
        var xData = vCriteriaFactory();
        var tenpoType = "tenpo";
        if (xData["tenpoType"]) {
            tenpoType = xData["tenpoType"];
        }
        var minYear = 2099;
        var maxYear = 1900;
        $("#searchEmployee_baseDate_Y").find("option").each(function () {
            var year = $(this).val() - 0;
            if (minYear > year) {
                minYear = year;
            }
            if (maxYear < year) {
                maxYear = year;
            }
        });
        /*--------------------
         * DateObj取得
         */
        _dateBaseDate = aspit.getDateObj("searchEmployee_baseDate", "基準日");
        _dateBaseDate.minYear = minYear;
        _dateBaseDate.maxYear = maxYear;
        _dateBaseDate.layerLevel = vLayerLevel + 1;
        /*--------------------
         * セレクトボックスDeferredインタフェース作成
         */
        //店舗セレクト用
        if (isTenpo) {
            _dfd_tenpo = aspit.createDummyDeferred();
        } else {
            var tenpoCriteriaFactory = function () {
                var kigyoCode = 0;
                if (searchEmployee_criteriaForm.kigyoCode) {
                    kigyoCode = searchEmployee_criteriaForm.kigyoCode.value;
                }
                return {
                    "kigyoCode": kigyoCode
                };
            };
            var tenpoPkeyDefault = "0";
            try {
                tenpoPkeyDefault = searchEmployee_criteriaForm.tenpoPkey.value;
            } catch (ignore) {
            }
            _dfd_tenpo = aspit.createSelectboxDeferred(tenpoType, "#searchEmployee_tenpo", "pkey", "name", tenpoCriteriaFactory, tenpoPkeyDefault, false, [{
                value: "0",
                text: "全ての店舗"
            }]);
        }
        //部署セレクト用
        var bushoCriteriaFactory = function () {
            if (isTenpo) {
                return {};
            } else {
                var kigyoCode = 0;
                if (searchEmployee_criteriaForm.kigyoCode) {
                    kigyoCode = searchEmployee_criteriaForm.kigyoCode.value;
                }
                return {
                    "kigyoCode": kigyoCode,
                    "tenpoPKey": $("#searchEmployee_tenpo").val()
                };
            }
        };
        var bushoCodeDefault = "0";
        try {
            bushoCodeDefault = searchEmployee_criteriaForm.bushoCode.value;
        } catch (ignore) {
        }
        _dfd_busho = aspit.createSelectboxDeferred("busho", "#searchEmployee_busho", "code", "name", bushoCriteriaFactory, bushoCodeDefault, false, [{
            value: "0",
            text: "全ての部署"
        }]);
        /*--------------------
         * ローカル変数初期化
         */
        var aspitSearchEmployee = this;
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
        //店舗セレクトの変更イベント
        if (!isTenpo) {
            $("#searchEmployee_tenpo").on("change", function () {
                _dfd_busho();
                AspitSearchEmployee.prototype.changeTenpo();
            });
        }
        //従業員コード指定方法・変更時処理
        $("#searchEmployee_codeMethodContainer").on("change", "input[name=searchEmployee_codeMethod]", AspitSearchEmployee.prototype.changeCodeMethod);
        //基準日・変更時処理
        $("#searchEmployee_baseDateContainer").on("change", "#searchEmployee_baseDate_Y, #searchEmployee_baseDate_M, #searchEmployee_baseDate_D", _dateBaseDate.setWeekName);
        //基準日カレンダーボタン・押下時処理
        $("#img_searchEmployee_baseDate_calender").on("click", function () {
            xLockButtons();
            _dateBaseDate.openCalendar();
            xUnlockButtons();
        });
        //クリアボタン・押下時処理
        $("#searchEmployee_actionClearCriteria").on("click", function () {
            xLockButtons();
            searchEmployee_criteriaForm.reset();
            $("#searchEmployee_tenpo").change();
            AspitSearchEmployee.prototype.changeCodeMethod();
            _dateBaseDate.setWeekName();
            xUnlockButtons();
        });
        //検索ボタン・押下時処理
        $("#searchEmployee_actionSearch").on("click", function () {
            xLockButtons();
            if (aspitSearchEmployee.validateForm()) {
                var xMergeData = [{
                    "name": "search",
                    "value": "1"
                }];
                aspitSearchEmployee.searchMeisai(aspit.getFormData(searchEmployee_criteriaForm, xMergeData, null));
            }
            xUnlockButtons();
        });
        //ページネーションイベント処理
        var $meisaiContainer = $("#searchEmployee_meisaiContainer");
        $meisaiContainer.on("click", "#searchEmployee_paginationArea .pagination-button", function () {
            xLockButtons();
            var xName = "";
            switch (this.id) {
                case "searchEmployee_meisai_first":
                    xName = "first";
                    break;
                case "searchEmployee_meisai_prev":
                    xName = "prev";
                    break;
                case "searchEmployee_meisai_next":
                    xName = "next";
                    break;
                case "searchEmployee_meisai_last":
                    xName = "last";
                    break;
            }
            var xMergeData = [{
                "name": "search",
                "value": "0"
            }];
            aspitSearchEmployee.searchMeisai(aspit.getFormData(searchEmployee_meisaiForm, xMergeData, xName));
            xUnlockButtons();
        });
        $meisaiContainer.on("change", "#searchEmployee_meisai_page", function () {
            xLockButtons();
            aspitSearchEmployee.searchMeisai(aspit.getFormData(searchEmployee_meisaiForm, null, "page"));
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
        //・従業員コード指定方法に応じた初期化
        AspitSearchEmployee.prototype.changeCodeMethod();
        //・基準日の曜日表示
        _dateBaseDate.setWeekName();
        if (isTenpo) {
            AspitSearchEmployee.prototype.changeTenpo();
            //・部署セレクトの初期化
            _dfd_busho().done(function () {
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            });
        } else {
            //・店舗セレクトと部署セレクトの初期化
            _dfd_tenpo().then(function () {
                _dfd_busho().done(function () {
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                });
                AspitSearchEmployee.prototype.changeTenpo();
            });
        }
    };

    //----- イベント処理
    /**
     * 従業員コード指定方法・変更時処理。
     */
    AspitSearchEmployee.prototype.changeCodeMethod = function () {
        var $codeFrom = $("#searchEmployee_codeFrom");
        var $codeTo = $("#searchEmployee_codeTo");
        var codeMethod = $("#searchEmployee_codeMethodContainer").find("input[name=searchEmployee_codeMethod]").filter(":checked").val();
        switch (codeMethod) {
            case "1":
                //値指定
                $codeFrom.prop("disabled", false);
                $codeTo.prop("disabled", true);
                break;
            case "4":
                //範囲指定
                $codeFrom.prop("disabled", false);
                $codeTo.prop("disabled", false);
                break;
        }
    };
    /**
     * 店舗セレクト・変更時処理。
     */
    AspitSearchEmployee.prototype.changeTenpo = function () {
        var $filterType = $("#searchEmployee_filterTypeContainer").find("input[name='searchEmployee_filterType']");
        if ($("#searchEmployee_tenpo").val() === "0") {
            $filterType.not("[value='9']").prop("disabled", true);
            $filterType.val(["9"]);
        } else {
            if ($filterType.filter("[value='0']").prop("disabled")) {
                $filterType.prop("disabled", false).val(["0"]);
            }
        }
    };


    //----- 検索条件検証処理
    /**
     * 検索ボタン押下時の入力条件検証処理。
     *
     * @returns {boolean} 検証結果
     */
    AspitSearchEmployee.prototype.validateForm = function () {
        //従業員コード：半角変換・コードチェック(最大4桁)・大小比較チェック
        var $codeFrom = $("#searchEmployee_codeFrom");
        var $codeTo = $("#searchEmployee_codeTo");
        var codeMethod = $("#searchEmployee_codeMethodContainer").find("input[name=searchEmployee_codeMethod]").filter(":checked").val();
        aspit.modifyZenkakuToHankaku($codeFrom);
        if (!aspit.validateNumericCode1($codeFrom, "従業員コード(開始)", 8)) {
            return false;
        }
        if (codeMethod === "4") {
            aspit.modifyZenkakuToHankaku($codeTo);
            if (!aspit.validateNumericCode1($codeTo, "従業員コード(終了)", 8)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($codeFrom, $codeTo, "従業員コード")) {
                return false;
            }
        }
        //氏名：全角文字数チェック(50)
        var $name = $("#searchEmployee_name");
        if (!aspit.validateMaxLength($name, "氏名", 50)) {
            return false;
        }
        //基準日：妥当性チェック
        if (!aspit.validateDateByPrefix("searchEmployee_baseDate", "基準日")) {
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
    AspitSearchEmployee.prototype.searchMeisai = function (vData) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //明細部をクリア
        $("#searchEmployee_meisaiContainer").empty();
        //Ajax呼び出し
        aspit.load({
            selector: "#searchEmployee_meisaiContainer"
            , name: "aspitSearchEmployee.searchMeisai"
            , url: searchEmployee_criteriaForm.action
            , data: vData
            , success: function () {
                //明細表示＆縦位置調整
                var $xLayerContainer = $("#layerLevel" + searchEmployee_criteriaForm.layerLevel.value + "Container");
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
