/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_UPDATE: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global isTenpo: false */

/**
 * 「日報内訳・明細入力(POS非連動)」画面用JavaScriptファイル
 *
 * @version  Rev 22.10.12 V2A9-306 売上日報入力の機能追加 新規作成 by 村山、吉村
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} tenpoPkey
 */

//DateObj
var dateTargetDate;
//編集フラグ
var isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
var dfd_tenpoPkey;

//region 共通定義の上書き関数

/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 */
function afOnloadOnce() { // jshint ignore:line
    if (!$("#criteriaTable").length) {
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandUpdate":
                //更新（コマンドリスト）
                asOnClick_update();
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                asToggleSearchBlock();
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_loadMeisai();
                break;
            case "img_targetDate_calender":
                //売上日（抽出条件コンテンツ・カレンダー）
                dateTargetDate.openCalendar();
                break;
            default:
                if ($(this).hasClass("action-add-row")) {
                    //行追加ボタン押下時
                    asAddMeisaiRow($(this));
                } else if ($(this).hasClass("action-add-koguchi-denpyo")) {
                    //伝票追加ボタン押下時
                    asAddKoguchiDenpyo($(this));
                } else if ($(this).hasClass("action-add-koguchi-meisai")) {
                    //明細追加ボタン押下時
                    asAddKoguchiMeisai($(this));
                } else if ($(this).hasClass("action-delete-row")) {
                    //行削除ボタン押下時
                    asDeleteRow($(this));
                }
        }

        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * DateObj取得
     */
    aspit.setStandardMinYear(MIN_YEAR);
    aspit.setStandardMaxYear(MAX_YEAR);
    aspit.setCalenderCallChangeEvent();
    dateTargetDate = aspit.getDateObj("targetDate", "売上日");

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //店舗セレクト用
    var tenpoCriteriaFactory = function () {
        return {"kigyoCode": 0};
    };
    dfd_tenpoPkey = aspit.createSelectboxDeferred("tenpo", "#tenpoCode", "code", "name", tenpoCriteriaFactory, "0", false);

    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpoCode", "code", "name", tenpoCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：売上日
    $(document).on("change", "#targetDate_Y, #targetDate_M, #targetDate_D", dateTargetDate.setWeekName);

    /*--------------------
     * 明細部イベント割り当て
     */
    $(document).on("change", ".meisaiCount", function () {
        //合計件数計算処理
        asCaluculateTotalCount($(this));
    });
    $(document).on("change", ".koguchiAmount", function () {
        //合計件数計算処理
        asCaluculateTotalAmount($(this));
    });
    $(document).on("change", ".meisaiPrice", function () {
        //合計金額表示処理
        asCaluculateTotalPrice($(this));
        if (!$(this).closest("table").data("countEditable")) {
            asCaluculateTotalCount($(this));
        }
    });
    $(document).on("change", ".koguchiPrice", function () {
        //合計金額表示処理
        asCaluculateTotalPrice($(this));
    });
    //フォーカス取得でカンマ除去
    $(document).on("focus", ".meisaiCount, .meisaiPrice, .koguchiAmount, .koguchiPrice", function () {
        $(this).val(aspit.removeComma($(this).val()));
    });
    //フォーカスロストでカンマ付与
    $(document).on("blur", ".meisaiCount, .meisaiPrice, .koguchiAmount, .koguchiPrice", function () {
        $(this).val(aspit.numberFormat($(this).val()));
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", function () {
        isModified_meisaiForm = true;
    });

    return true;
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書き★
 *
 * @param vResetFlg リセット時のみtrue
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }

    //表示制御
    asToggleSearchBlock(true);
    dateTargetDate.setWeekName();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandDummy").removeClass("display-none");
    }

    if (isTenpo) {
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    } else {
        //セレクトボックス全部クリア
        $("#tenpoPkey").empty();
        //セレクトボックス初期化処理
        //店舗初期化
        //->全て終了後に処理待ち画像非表示化
        dfd_tenpoPkey()
            .fail(function () {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            })
            .always(aspit.closeLoadingWait);
    }
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "日報内訳・明細入力(POS非連動)"))) {
            return false;
        }
    }
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数（初期表示画面）

/**
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock(vFlg) {
    aspit.toggleSearchBlock(vFlg);
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

//endregion

//region loadMeisai用の関数（明細画面）

/**
 * loadMeisaiボタン押下時処理。
 */
function asOnClick_loadMeisai() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadMeisai()) {
        return;
    }

    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //売上日：日付妥当性チェック
    if (!aspit.validateDateByPrefix("targetDate", "売上日")) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 検索実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdate").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //スマートフォン用の明細追加可否フラグを初期化
    appendable_loadMeisai = false;
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer",
        name: "as_loadMeisai",
        url: URL_LOAD_MEISAI,
        data: vData,
        success: as_loadMeisai_success,
        error: as_loadMeisai_error,
        complete: as_loadMeisai_complete
    });
}

/**
 * as_loadMeisaiの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisai").val() - 0) {
        case CODE_SUCCESSFUL:
            if (aspit.isTablet()) {
                var blankToSetZero = function ($field, $label) {
                    if ($field.val() === "") {
                        $field.val(0);
                        $label.text(0);
                    }
                };
                //ソフトウェアキーボード（明細件数・明細金額・小口数量・小口金額）
                $("#meisaiForm .meisai-count-hidden").each(function () {
                    var $countField = $(this);
                    var $countLabel = $("#" + $countField.data("hidden"));
                    var countCallback = function () {
                        blankToSetZero($countField, $countLabel);
                        asCaluculateTotalCount($countField);
                    };
                    if (!aspit.bindInputNumber($countLabel, $countField, "明細件数", 7, 0, false, countCallback)) {
                        aspit.log("明細件数の紐づけ失敗", "as_loadMeisai_success");
                    }
                });
                $("#meisaiForm .meisai-price-hidden").each(function () {
                    var $priceField = $(this);
                    var $priceLabel = $("#" + $priceField.data("hidden"));
                    var countEditable = $priceField.closest("table").data("countEditable");
                    var priceCallback = function () {
                        blankToSetZero($priceField, $priceLabel);
                        asCaluculateTotalPrice($priceField);
                        if (!countEditable) {
                            asCaluculateTotalCount($priceField);
                        }
                    };
                    if (!aspit.bindInputNumber($priceLabel, $priceField, "明細金額", 10, 0, false, priceCallback)) {
                        aspit.log("明細金額の紐づけ失敗", "as_loadMeisai_success");
                    }
                });
                $("#meisaiForm .koguchi-amount-hidden").each(function () {
                    var $amountField = $(this);
                    var $amountLabel = $("#" + $amountField.data("hidden"));
                    var countCallback = function () {
                        blankToSetZero($amountField, $amountLabel);
                        asCaluculateTotalAmount($amountField);
                    };
                    if (!aspit.bindInputNumber($amountLabel, $amountField, "数量", 6, 0, false, countCallback)) {
                        aspit.log("数量の紐づけ失敗", "as_loadMeisai_success");
                    }
                });
                $("#meisaiForm .koguchi-price-hidden").each(function () {
                    var $priceField = $(this);
                    var $priceLabel = $("#" + $priceField.data("hidden"));
                    var priceCallback = function () {
                        blankToSetZero($priceField, $priceLabel);
                        asCaluculateTotalPrice($priceField);
                    };
                    if (!aspit.bindInputNumber($priceLabel, $priceField, "金額", 8, 0, false, priceCallback)) {
                        aspit.log("金額の紐づけ失敗", "as_loadMeisai_success");
                    }
                });
            }

            //合計件数表示
            $(".table-category").each(function () {
                //合計件数＆合計金額計算処理
                var $table = $(this);
                if ($table.data("meisaiKubun") === 1) {
                    asCaluculateTotalAmount($table);
                } else {
                    asCaluculateTotalCount($table);
                }
                asCaluculateTotalPrice($table);
            });
            //明細Divを表示
            $("#resultContainer").show();
            //コマンドボタンを表示
            $("#commandUpdate").removeClass("display-none");
            break;
        case 999:
            asShowMainMessage("日報内訳・明細入力マスタに複数の小口明細設定が存在します。\n小口明細設定は１つまでです。");
            break;
        case CODE_MASTER_IS_NOT_REGISTERED:
            asShowMainMessage(getAspitMessage(CODE_MASTER_IS_NOT_REGISTERED, "日報内訳・明細入力"));
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }
}

/**
 * as_loadMeisaiのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadMeisaiの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisai_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region 行追加関連の関数

/**
 * 「明細種区分＝0:明細行追加」用の行追加ボタン押下時処理。
 *
 * @param {object} $button 行追加ボタンのjQueryオブジェクト
 */
function asAddMeisaiRow($button) {
    var $table = $button.closest("table");
    var $tr = $("#tbodyAddRowBase").find("tr").clone();
    var categoryId = $table.data("categoryId");
    var index = $button.data("index") + 1;

    //行追加対象に識別情報設定
    $tr.addClass("meisai-add-" + categoryId);
    $tr.find(".meisaiId").attr("name", "meisaiId_" + categoryId + "[]").val(index);
    if ($table.data("nameEditable")) {
        $tr.find(".meisaiName").attr({
            "name": "meisaiName_" + categoryId + "_" + index, "id": "meisaiName_" + categoryId + "_" + index
        });
    } else {
        $tr.find(".meisai-name-container").html("");
    }
    if ($table.data("countEditable")) {
        if (aspit.isTablet()) {
            $tr.find(".meisai-count-text").attr({
                "id": "meisaiCountText_" + categoryId + "_" + index
            });
            $tr.find(".meisaiCount").attr({
                "name": "meisaiCount_" + categoryId + "_" + index,
                "id": "meisaiCount_" + categoryId + "_" + index,
                "data-hidden": "meisaiCountText_" + categoryId + "_" + index
            });
        } else {
            $tr.find(".meisaiCount").attr({
                "name": "meisaiCount_" + categoryId + "_" + index, "id": "meisaiCount_" + categoryId + "_" + index
            });
        }
    } else {
        $tr.find(".meisai-count-container").html("");
    }
    if ($table.data("priceEditable")) {
        if (aspit.isTablet()) {
            $tr.find(".meisai-price-text").attr({
                "id": "meisaiPriceText_" + categoryId + "_" + index
            });
            $tr.find(".meisaiPrice").attr({
                "name": "meisaiPrice_" + categoryId + "_" + index,
                "id": "meisaiPrice_" + categoryId + "_" + index,
                "data-hidden": "meisaiPriceText_" + categoryId + "_" + index
            });
        } else {
            $tr.find(".meisaiPrice").attr({
                "name": "meisaiPrice_" + categoryId + "_" + index, "id": "meisaiPrice_" + categoryId + "_" + index
            });
        }
    } else {
        $tr.find(".meisai-price-container").html("");
    }
    $tr.find(".meisaiRemarks").attr({
        "name": "meisaiRemarks_" + categoryId + "_" + index, "id": "meisaiRemarks_" + categoryId + "_" + index
    });
    $table.find("tbody").append($tr);
    $button.data("index", index);
    if (aspit.isTablet()) {
        if ($table.data("countEditable")) {
            var $countLabel = $("#meisaiCountText_" + categoryId + "_" + index);
            var $countField = $("#meisaiCount_" + categoryId + "_" + index);
            var countCallback = function () {
                if ($countField.val() === "") {
                    $countField.val(0);
                    $countLabel.text(0);
                }
                asCaluculateTotalCount($countField);
            };
            if (!aspit.bindInputNumber($countLabel, $countField, "明細件数", 10, 0, false, countCallback)) {
                aspit.log("明細金額の紐づけ失敗", "as_loadMeisai_success");
            }
        }
        if ($table.data("priceEditable")) {
            var $priceLabel = $("#meisaiPriceText_" + categoryId + "_" + index);
            var $priceField = $("#meisaiPrice_" + categoryId + "_" + index);
            var priceCallback = function () {
                if ($priceField.val() === "") {
                    $priceField.val(0);
                    $priceLabel.text(0);
                }
                asCaluculateTotalPrice($priceField);
                if (!$table.data("countEditable")) {
                    asCaluculateTotalCount($priceField);
                }
            };
            if (!aspit.bindInputNumber($priceLabel, $priceField, "明細金額", 10, 0, false, priceCallback)) {
                aspit.log("明細金額の紐づけ失敗", "as_loadMeisai_success");
            }
        }
    }

    //合計件数＆合計金額計算処理
    asCaluculateTotalCount($table);
    asCaluculateTotalPrice($table);
}

/**
 * 「明細種区分＝1:小口明細」用の伝票追加ボタン押下時の処理
 *
 * @param {object} $button 伝票追加ボタンのjQueryオブジェクト
 */
function asAddKoguchiDenpyo($button) {
    if ($button.data("kamokuCount") === 0) {
        alert(getAspitMessage(CODE_MASTER_IS_NOT_REGISTERED, "小口現金科目") + "伝票を追加出来ません。");
        return;
    }
    var $table = $button.closest("table");
    var $tr = $("#tbodyAddDenpyoBase").find("tr").clone();
    var index = $button.data("index") + 1;

    //行追加対象に識別情報設定
    $tr.addClass("koguchi-denpyo-add-" + index);
    $tr.attr("data-selector", "koguchi-denpyo-add-" + index);
    $tr.attr("data-index", index);
    $tr.find(".denpyoAdd").val(index);
    $tr.find(".koguchiBuyFrom").attr({
        "name": "koguchiAddBuyFrom_" + index, "id": "koguchiAddBuyFrom_" + index
    });
    $tr.find(".action-add-koguchi-meisai").attr("data-denpyo-index", index);

    $table.find("tbody").append($tr);
    $button.data("index", index);
}

/**
 * 「明細種区分＝1:小口明細」用の明細追加ボタン押下時の処理
 *
 * @param {object} $button 明細追加ボタンのjQueryオブジェクト
 */
function asAddKoguchiMeisai($button) {
    var $table = $button.closest("table");
    var baseClass = $button.closest("tr").data("selector");
    var $tr = $("#tbodyAddMeisaiBase").find("tr").clone();
    var denpyoIndex = $button.data("denpyoIndex");
    var prefix = $button.data("isAdd") ? "koguchiAdd" : "koguchi";
    var index = $table.find("tr." + baseClass).length;

    //行追加対象に識別情報設定
    $tr.addClass(baseClass);
    $tr.find(".koguchiIndex").attr("name", prefix + "Index_" + denpyoIndex + "[]").val(index);
    $tr.find(".koguchiKamoku").attr({
        "name": prefix + "Kamoku_" + denpyoIndex + "_" + index, "id": prefix + "Kamoku_" + denpyoIndex + "_" + index
    });
    if (aspit.isTablet()) {
        $tr.find(".koguchi-amount-text").attr({
            "id": prefix + "AmountText_" + denpyoIndex + "_" + index
        });
        $tr.find(".koguchiAmount").attr({
            "name": prefix + "Amount_" + denpyoIndex + "_" + index,
            "id": prefix + "Amount_" + denpyoIndex + "_" + index,
            "data-hidden": prefix + "AmountText_" + denpyoIndex + "_" + index
        });
        $tr.find(".koguchi-price-text").attr({
            "id": prefix + "PriceText_" + denpyoIndex + "_" + index
        });
        $tr.find(".koguchiPrice").attr({
            "name": prefix + "Price_" + denpyoIndex + "_" + index,
            "id": prefix + "Price_" + denpyoIndex + "_" + index,
            "data-hidden": prefix + "PriceText_" + denpyoIndex + "_" + index
        });
    } else {
        $tr.find(".koguchiAmount").attr({
            "name": prefix + "Amount_" + denpyoIndex + "_" + index, "id": prefix + "Amount_" + denpyoIndex + "_" + index
        });
        $tr.find(".koguchiPrice").attr({
            "name": prefix + "Price_" + denpyoIndex + "_" + index, "id": prefix + "Price_" + denpyoIndex + "_" + index
        });
    }
    $tr.find(".koguchiItem").attr({
        "name": prefix + "Item_" + denpyoIndex + "_" + index, "id": prefix + "Item_" + denpyoIndex + "_" + index
    });
    $table.find("tr." + baseClass + ":last").after($tr);
    if (aspit.isTablet()) {
        var $amountLabel = $("#" + prefix + "AmountText_" + denpyoIndex + "_" + index);
        var $amountField = $("#" + prefix + "Amount_" + denpyoIndex + "_" + index);
        var countCallback = function () {
            if ($amountField.val() === "") {
                $amountField.val(0);
                $amountLabel.text(0);
            }
            asCaluculateTotalAmount($amountField);
        };
        if (!aspit.bindInputNumber($amountLabel, $amountField, "数量", 7, 0, false, countCallback)) {
            aspit.log("数量の紐づけ失敗", "as_loadMeisai_success");
        }
        var $priceLabel = $("#" + prefix + "PriceText_" + denpyoIndex + "_" + index);
        var $priceField = $("#" + prefix + "Price_" + denpyoIndex + "_" + index);
        var priceCallback = function () {
            if ($priceField.val() === "") {
                $priceField.val(0);
                $priceLabel.text(0);
            }
            asCaluculateTotalPrice($priceField);
        };
        if (!aspit.bindInputNumber($priceLabel, $priceField, "金額", 10, 0, false, priceCallback)) {
            aspit.log("金額の紐づけ失敗", "as_loadMeisai_success");
        }
    }

    //合計件数＆合計金額計算処理
    asCaluculateTotalAmount($table);
    asCaluculateTotalPrice($table);
}


/**
 * 行削除ボタン押下時の処理
 *
 * @param {object} $button 行削除ボタンのjQueryオブジェクト
 */
function asDeleteRow($button) {
    var $tr = $button.closest("tr");
    $tr.addClass("display-none");
    $tr.find("input, select").prop("disabled", true);

    //合計件数＆合計金額計算処理
    if ($tr.closest("table").data("meisaiKubun") === 1) {
        asCaluculateTotalAmount($tr);
    } else {
        asCaluculateTotalCount($tr);
    }
    asCaluculateTotalPrice($tr);
}

//endregion

//region 明細内の計算処理関連関数

/**
 * 「明細種区分＝0:明細行追加」「明細種区分＝2:事前明細項目設定」用の合計件数計算処理。
 *
 * @param {object} $vObj イベントの起点のjQueryオブジェクト
 */
function asCaluculateTotalCount($vObj) {
    var $table = $vObj.closest("table");   //親テーブルをもってきておく
    var xCountSum = 0;
    if ($table.data("countEditable")) {
        $table.find("tbody").find("tr:not(.display-none)").find(".meisaiCount").each(function () {    //非表示行を除く明細金額を取得してjQueryのeach()で繰り返し処理
            var xCount = aspit.removeComma($(this).val());
            if (aspit.isValidNumeric(xCount)) {
                xCountSum += (xCount - 0);
            }
        });
    } else if ($table.data("priceEditable")) {
        xCountSum = $table.find("tbody").find("tr:not(.display-none)").find(".meisaiPrice").filter(function () {
            return aspit.removeComma($(this).val()) - 0 > 0;
        }).length;
    } else {
        xCountSum = $table.find("tbody").find("tr:not(.display-none)").length;
    }
    if (aspit.isTablet()) {
        //カンマ編集
        $table.find("tbody").find("tr:not(.display-none)").find(".meisaiCount").each(function () {
            $("#" + $(this).data("hidden")).text(aspit.numberFormat(aspit.removeComma($(this).val())));
        });
    }
    $table.find("tfoot").find(".total-count").text(aspit.numberFormat(xCountSum));
}

/**
 * 「明細種区分＝1:小口明細」用の合計件数計算処理。
 *
 * @param {object} $vObj イベントの起点のjQueryオブジェクト
 */
function asCaluculateTotalAmount($vObj) {
    var $table = $vObj.closest("table");   //親テーブルをもってきておく
    var xAmountSum = 0;
    $table.find("tbody").find("tr:not(.display-none)").find(".koguchiAmount").each(function () {    //非表示行を除く明細金額を取得してjQueryのeach()で繰り返し処理
        var xAmount = aspit.removeComma($(this).val());
        if (aspit.isTablet()) {
            $("#" + $(this).data("hidden")).text(aspit.numberFormat(xAmount));
        }
        if (aspit.isValidNumeric(xAmount)) {
            xAmountSum += (xAmount - 0);
        }
    });
    if (aspit.isTablet()) {
        //カンマ編集
        $table.find("tbody").find("tr:not(.display-none)").find(".koguchiAmount").each(function () {
            $("#" + $(this).data("hidden")).text(aspit.numberFormat(aspit.removeComma($(this).val())));
        });
    }
    $table.find("tfoot").find(".total-amount").text(aspit.numberFormat(xAmountSum));
}

/**
 * 合計金額計算処理。
 *
 * @param {object} vObj イベントの起点のオブジェクト
 */
function asCaluculateTotalPrice(vObj) {
    var $table = vObj.closest("table");   //親テーブルをもってきておく
    var xPriceSelector = ($table.data("meisaiKubun") === 1) ? ".koguchiPrice" : ".meisaiPrice";
    var xPriceSum = 0;
    $table.find("tbody").find("tr:not(.display-none)").find(xPriceSelector).each(function () {    //非表示行を除く明細金額を取得してjQueryのeach()で繰り返し処理
        var xPrice = aspit.removeComma($(this).val());
        if (aspit.isValidNumeric(xPrice)) {
            xPriceSum += (xPrice - 0);
        }
    });
    if (aspit.isTablet()) {
        //カンマ編集
        $table.find("tbody").find("tr:not(.display-none)").find(xPriceSelector).each(function () {
            $("#" + $(this).data("hidden")).text(aspit.numberFormat(aspit.removeComma($(this).val())));
        });
    }
    $table.find("tfoot").find(".total-price").text(aspit.numberFormat(xPriceSum));
}

//endregion

//region update用の関数（明細登録処理）

/**
 * updateボタン押下時処理。
 */
function asOnClick_update() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    var $numberList = $(".meisaiCount, .meisaiPrice, .koguchiAmount, .koguchiPrice");
    $numberList.each(function () {
        $(this).val(aspit.removeComma($(this).val()));
    });
    if (!afValidate_update()) {
        $numberList.each(function () {
            $(this).val(aspit.numberFormat($(this).val()));
        });
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        $numberList.each(function () {
            $(this).val(aspit.numberFormat($(this).val()));
        });
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    as_update(aspit.getFormData(meisaiForm, null, null));
}


/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_update() {
    var result = true;
    //★上から順にチェック処理実施★
    $("#meisaiForm .table-category").each(function () {
        var $table = $(this);
        //★行単位にチェック処理実施★
        if ($table.data("meisaiKubun") === 1) {
            //「明細種区分＝1:小口明細」
            $table.find("tbody tr:not(.display-none)").each(function () {
                var $tr = $(this);
                var $obj;
                if ($tr.hasClass("koguchi-denpyo-row")) {
                    if (!$tr.data("isAdd") || $table.find("tbody tr." + $tr.data("selector") + ":not(.display-none)").length > 1) {
                        // 購入先名（必須チェック、全角50文字チェック）
                        $obj = $tr.find(".koguchiBuyFrom");
                        if ($obj.length) {
                            if (!aspit.validateNotEmpty($obj, "購入先名")) {
                                result = false;
                                return false;
                            }
                            if (!aspit.validateMaxLength($obj, "購入先名", 100)) {
                                result = false;
                                return false;
                            }
                        }
                    }
                } else {
                    // 数量（必須チェック、整数６桁チェック最小０）
                    $obj = $tr.find(".koguchiAmount");
                    if ($obj.length) {
                        if (!aspit.validateNotEmpty($obj, "数量")) {
                            result = false;
                            return false;
                        }
                        if (!aspit.validateNumeric($obj, "数量", 6, 0, 0)) {
                            result = false;
                            return false;
                        }
                    }
                    // 金額（必須チェック、整数８桁チェック最小０）
                    $obj = $tr.find(".koguchiPrice");
                    if ($obj.length) {
                        if (!aspit.validateNotEmpty($obj, "金額")) {
                            result = false;
                            return false;
                        }
                        if (!aspit.validateNumeric($obj, "金額", 8, 0, 0)) {
                            result = false;
                            return false;
                        }
                    }
                    // 品目（必須チェック、全角50文字チェック）
                    $obj = $tr.find(".koguchiItem");
                    if ($obj.length) {
                        if (!aspit.validateNotEmpty($obj, "品目")) {
                            result = false;
                            return false;
                        }
                        if (!aspit.validateMaxLength($obj, "品目", 100)) {
                            result = false;
                            return false;
                        }
                    }
                }
            });
        } else {
            //「明細種区分＝0:明細行追加」「明細種区分＝2:事前明細項目設定」
            $table.find("tbody tr:not(.display-none)").each(function () {
                var $tr = $(this);
                var $obj;
                // 名称（必須チェック、全角20文字チェック）
                $obj = $tr.find(".meisaiName");
                if ($obj.length) {
                    if (!aspit.validateNotEmpty($obj, "名称")) {
                        result = false;
                        return false;
                    }
                    if (!aspit.validateMaxLength($obj, "名称", 40)) {
                        result = false;
                        return false;
                    }
                }
                // 件数（必須チェック、整数７桁チェック最小０）
                $obj = $tr.find(".meisaiCount");
                if ($obj.length) {
                    if (!aspit.validateNotEmpty($obj, "件数")) {
                        result = false;
                        return false;
                    }
                    if (!aspit.validateNumeric($obj, "件数", 7, 0, 0)) {
                        result = false;
                        return false;
                    }
                }
                // 金額（必須チェック、整数10桁チェック最小０）
                $obj = $tr.find(".meisaiPrice");
                if ($obj.length) {
                    if (!aspit.validateNotEmpty($obj, "金額")) {
                        result = false;
                        return false;
                    }
                    if (!aspit.validateNumeric($obj, "金額", 10, 0, 0)) {
                        result = false;
                        return false;
                    }
                }
                // 備考（全角50文字チェック）
                $obj = $tr.find(".meisaiRemarks");
                if ($obj.length) {
                    if (!aspit.validateMaxLength($obj, "備考", 100)) {
                        result = false;
                        return false;
                    }
                }
                return true;
            });
        }
        if (!result) {
            return false;
        }
    });
    //チェックOK
    return result;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_update(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdate").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_update", url: URL_UPDATE, data: vData, success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
        }, error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
