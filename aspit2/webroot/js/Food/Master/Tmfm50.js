/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global scrollForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_MEISAI_FOR_APPEND: false */
/*global URL_UPDATE_INPUT_CATEGORY_SETTINGS: false */
/*global URL_UPDATE_OUTPUT_CATEGORY_SETTINGS: false */
/*global URL_LOAD_LAYER_VIEW_03: false */
/*global URL_LOAD_LAYER_VIEW_05: false */
/*global URL_LOAD_LAYER_VIEW_04: false */
/*global URL_LOAD_LAYER_VIEW_06: false */
/*global URL_INSERT_CATEGORY_MEISAI: false */
/*global URL_INSERT_OUTPUT_CATEGORY_GROUP: false */
/*global layerForm_loadLayerView03: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。

/**
 * 「日報内訳・明細入力マスタ(POS非連動)」画面用JavaScriptファイル
 *
 * @version  Rev 22.9.20  V2A9-306 売上日報入力の機能追加 新規作成 by 川上
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} pageLimit

 * @property {Object} inputSettings
 * @property {Object} outputSettings
 */

//DateObj
//編集フラグ
var isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
var dfd_tenpoCodeList;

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
        //TODO: エラー画面で必要な処理がある場合ここに実装が必要です。
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                if (aspit.isSmartphone()) {
                    asToggleSearchBlock(false);
                } else {
                    asToggleSearchBlock();
                }
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "actionResetCriteria_loadLayerView03":
                //入力リセット（入力カテゴリ設定画面）
                if (confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                    //行追加や行削除の操作を元に戻すため、レイヤを再表示することで入力リセットする
                    asOnClick_loadLayerView03($("#tenpoCode_loadLayerView03").val(), true);
                }
                break;
            case "actionResetCriteria_loadLayerView04":
                //入力リセット（入力カテゴリ明細設定画面）
                if (confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                    asOnClickResetCriteria_loadLayerView04();
                }
                break;
            case "actionResetCriteria_loadLayerView05":
                //入力リセット（営業日報出力設定設定画面）
                if (confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
                    //行追加や行削除の操作を元に戻すため、レイヤを再表示することで入力リセットする
                    asOnClick_loadLayerView05($("#tenpoCode_loadLayerView05").val(), true);
                }
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_loadMeisai();
                break;
            case "loadMeisai_first":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "first");
                break;
            case "loadMeisai_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "prev");
                break;
            case "loadMeisai_next":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "next");
                break;
            case "loadMeisai_last":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "last");
                break;
            case "copyButton_loadLayerView03":
                //複写登録ボタン押下時処理
                asOnClick_copyButton_loadLayerView03();
                break;
            case "copyButton_loadLayerView05":
                //複写登録ボタン押下時処理
                asOnClick_copyButton_loadLayerView05();
                break;
            case "actionRowInsert_loadLayerView03":
                //行追加処理（入力カテゴリ設定画面用）
                asOnClickActionRowInsert_loadLayerView03();
                break;
            case "actionRowInsert_loadLayerView04":
                //行追加処理（入力カテゴリ明細設定画面用）
                asOnClickActionRowInsert_loadLayerView04();
                break;
            case "actionRowInsert_loadLayerView05":
                //行追加処理（出力カテゴリ設定画面用）
                asOnClickActionRowInsert_loadLayerView05();
                break;
            case "actionGroupInsert_loadLayerView06":
                //出力明細追加処理（出力カテゴリ集計設定画面用）
                asOnClickActionGroupInsert_loadLayerView06();
                break;
            case "actionInsert_loadLayerView04":
                //一時保存処理（入力カテゴリ明細設定画面用）
                asOnClick_insertCategoryMeisai();
                break;
            case "actionInsert_loadLayerView03":
                //更新処理（入力カテゴリ設定画面用）
                asOnClick_updateInputCategorySettings();
                break;
            case "actionInsert_loadLayerView06":
                //一時保存処理（出力カテゴリ集計設定画面用）
                asOnClick_insertOutputCategoryGroup();
                break;
            case "actionInsert_loadLayerView05":
                //更新処理（出力カテゴリ設定画面用）
                asOnClick_updateOutputCategorySettings();
                break;

        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });


    /*--------------------
     * DateObj取得
     */
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    var $kigyoCode = $("#kigyoCode");
    //店舗セレクト用
    var tenpoCriteriaFactory = function () {
        if ($kigyoCode.length) {
            return {"kigyoCode": $kigyoCode.val()};
        } else {
            return {"kigyoCode": 0};
        }
    };
    dfd_tenpoCodeList = aspit.createSelectboxDeferred("tenpo", "#tenpoCodeList", "code", "name", tenpoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての店舗"
    }]);
    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpoCodeList", "code", "name", tenpoCriteriaFactory);
    /*--------------------
     * 検索フォームイベント割り当て
     */
    //店舗リストのセレクトボックス
    $("#tenpoCodeList").on("change", function () {
        var tenpoCodeList = $("#tenpoCodeList");
        if (!(tenpoCodeList.find("option.data:selected").val() || tenpoCodeList.find("option.predata:selected").val())) {
            tenpoCodeList.find("option.predata").prop("selected", true);
        }
    });
    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", function () {
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit", function () {
        this.prevValue = this.value;
    });
    //明細部：入力設定ボタン押下時イベント
    $(document).on("click", ".loadLayerView03", function () {
        var tenpoCode = $(this).data("tenpoCode");
        asOnClick_loadLayerView03(tenpoCode, false);
    });
    //明細部：出力設定ボタン押下時イベント
    $(document).on("click", ".loadLayerView05", function () {
        var tenpoCode = $(this).data("tenpoCode");
        asOnClick_loadLayerView05(tenpoCode, false);
    });
    //明細部：入力カテゴリ明細設定ボタン押下時イベント
    $(document).on("click", ".loadLayerView04", function () {
        var tenpoCode = $(this).data("tenpoCode");
        var tenpoName = $(this).data("tenpoName");
        var index = $(this).data("index");
        var createDateTime = $(this).data("createDateTime");
        asOnClick_loadLayerView04(createDateTime, tenpoCode, tenpoName, index);
    });
    //明細部：出力カテゴリ集計設定ボタン押下時イベント
    $(document).on("click", ".loadLayerView06", function () {
        var tenpoCode = $("#tenpoCode_loadLayerView05").val();
        var tenpoName = $("#tenpoName_loadLayerView05").val();
        var index = $(this).data("index");
        var createDateTime = $("#createDateTime_loadLayerView05").val();
        asOnClick_loadLayerView06(tenpoCode, tenpoName, index, createDateTime);
    });
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", function () {
        isModified_meisaiForm = true;
    });
    //明細部：明細種類<select>の変更イベント
    $(document).on("change", ".meisaiType_loadLayerView03", function () {
        asChangeMeisaiType(this);
    });
    //明細部：削除<checkbox>の変更イベント(入力カテゴリ設定画面)
    $(document).on("change", ".delete_loadLayerView03", function () {
        asChangeDelete_loadLayerView03(this);
    });
    //明細部：削除<checkbox>の変更イベント(入力カテゴリ明細設定画面)
    $(document).on("change", ".delete_loadLayerView04", function () {
        asChangeDelete_loadLayerView04(this);
    });
    //明細部：削除<checkbox>の変更イベント(出力カテゴリ設定画面)
    $(document).on("change", ".delete_loadLayerView05", function () {
        asChangeDelete_loadLayerView05(this);
    });
    //明細部：削除<checkbox>の変更イベント(出力カテゴリ集計設定画面)
    $(document).on("change", ".delete_loadLayerView06", function () {
        asChangeDelete_loadLayerView06(this);
    });

    /*--------------------
     * スクロールイベント割り当て
     *
     * ※スマートフォンの場合のみ有効
     */
    if (aspit.isSmartphone()) {
        $(document).scroll(function () {
            asScroll_loadMeisai();

        });
    }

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
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    $(searchForm.inputSettings).val([aspit.loadCookie("inputSettings", 9)]);
    $(searchForm.outputSettings).val([aspit.loadCookie("outputSettings", 9)]);

    //表示制御
    asToggleSearchBlock(true);

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandLoadLayerView03,#commandDummy").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    dfd_tenpoCodeList()
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        })
        .always(aspit.closeLoadingWait);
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "日報内訳・明細入力マスタ(POS非連動)"))) {
            return false;
        }
    }
    return true;
}


/**
 * レイヤを非表示にする前に呼び出される処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @param vLayerLevel レイヤ階層値。１～３。
 * @returns {boolean} レイヤを非表示にする場合true、false時は中断
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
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
//    if (aspit.isSmartphone()) {
//        $("#criteriaArea, #requestAdditionContainer").toggle(vFlg);
//        $("#commandToggleCriteria").toggleClass("display-none", vFlg);
//        if (vFlg) {
//            aspit.scrollTop();
//        }
//    } else {
    aspit.toggleSearchBlock(vFlg);
//    }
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

/**
 * メッセージ表示ブロックに指定メッセージを表示する。(VIEW03)
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage_loadLayerView03(vMessage) {
    $("#messageText_loadLayerView03").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerView03").removeClass("display-none");
    $("#layerForm_loadLayerView03").addClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。(VIEW03)
 */
function asHideMainMessage_loadLayerView03() {
    $("#messageText_loadLayerView03").empty();
    $("#messageContainer_loadLayerView03").addClass("display-none");
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。(VIEW04)
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage_loadLayerView04(vMessage) {
    $("#messageText_loadLayerView04").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerView04").removeClass("display-none");
    $("#layerForm_loadLayerView04").addClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。(VIEW04)
 */
function asHideMainMessage_loadLayerView04() {
    $("#messageText_loadLayerView04").empty();
    $("#messageContainer_loadLayerView04").addClass("display-none");
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。(VIEW05)
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage_loadLayerView05(vMessage) {
    $("#messageText_loadLayerView05").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerView05").removeClass("display-none");
    $("#layerForm_loadLayerView05").addClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。(VIEW05)
 */
function asHideMainMessage_loadLayerView05() {
    $("#messageText_loadLayerView05").empty();
    $("#messageContainer_loadLayerView05").addClass("display-none");
}


/**
 * メッセージ表示ブロックに指定メッセージを表示する。(VIEW06)
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage_loadLayerView06(vMessage) {
    $("#messageText_loadLayerView06").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerView06").removeClass("display-none");
    $("#layerForm_loadLayerView06").addClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。(VIEW06)
 */
function asHideMainMessage_loadLayerView06() {
    $("#messageText_loadLayerView06").empty();
    $("#messageContainer_loadLayerView06").addClass("display-none");
}

//endregion

//region loadMeisai用の関数（明細表示処理）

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

    isModified_meisaiForm = false;

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("inputSettings", $(searchForm.inputSettings).filter(":checked").val());
    aspit.saveCookie("outputSettings", $(searchForm.outputSettings).filter(":checked").val());

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //店舗名：必須チェック
    if (!aspit.validateSelected($("#tenpoCodeList"), "店舗名", [])) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * loadMeisai用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadMeisai(vObj, vPaginatorName) {
    //検索実行
    as_loadMeisai(aspit.getFormData(meisaiForm, null, vPaginatorName));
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
    $("#commandUpdateCategorySettings").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer"
        , name: "as_loadMeisai"
        , url: URL_LOAD_MEISAI
        , data: vData
        , success: as_loadMeisai_success
        , error: as_loadMeisai_error
        , complete: as_loadMeisai_complete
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
            //明細Divを表示
            $("#resultContainer").show();
            //スマートフォン用の明細追加可否フラグを立てる
            appendable_loadMeisai = true;
            //コマンドボタンを表示
            $("#commandUpdateCategorySettings").removeClass("display-none");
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

//region スマートフォンの場合のみ有効な関数（明細表示処理）

//同時実行抑止のための、明細追加可否フラグ
var appendable_loadMeisai = false;

/**
 * loadMeisai用のスクロール時処理
 */
function asScroll_loadMeisai() {
    if (aspit.isSmartphone()) {
        var $window = $(window);
        if (appendable_loadMeisai) {
            if ($(document).height() - $window.height() <= $window.scrollTop()) {
                //画面下端への到達時
                var randomTimeout = Math.random() * 10 + 1;
                setTimeout(function () {
                    if (appendable_loadMeisai) {
                        if ($(scrollForm).length) {
                            appendable_loadMeisai = false;
                            //明細データの追加処理呼び出し
                            as_loadMeisai_forAppend(aspit.getFormData(scrollForm, null, "next"));
                        }
                    }
                }, randomTimeout);
            }
        }
        //ボタン領域の表示位置制御
        $("#buttonArea_loadMeisai").toggleClass("bottom-fixed", $window.scrollTop() > 40);
    }
}

/**
 * loadMeisai用の明細データの追加処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisai_forAppend(vData) {
    var $loadingWait = $("#loadingWait_loadMeisai");
    var $endBlock = $("#endBlock_loadMeisai");
    //明細部処理待ち画像表示
    $loadingWait.removeClass("display-none");
    //Ajax呼び出し
    aspit.ajaxHtml({
        name: "as_loadMeisai_forAppend"
        , url: URL_LOAD_MEISAI_FOR_APPEND
        , data: vData
        , success: function (responseHtml) {
            var $temp = $("<div>").append(responseHtml);
            var resultCode = $temp.find(".resultCode").val() - 0;
            var page = $temp.find(".page").val() - 0;
            switch (resultCode) {
                case CODE_SUCCESSFUL:
                    //読込HTMLを追加
                    $loadingWait.before(responseHtml);
                    //ページを更新
                    $(scrollForm.page).val(page);
                    //明細部処理待ち画像非表示
                    $loadingWait.addClass("display-none");
                    //明細追加可否フラグを追加可に戻す
                    appendable_loadMeisai = true;
                    break;
                case CODE_NO_RECORD:
                    // データ無し：スクロール処理の終了
                    //終了ブロックを表示
                    $endBlock.removeClass("display-none");
                    //明細部処理待ち画像非表示
                    $loadingWait.addClass("display-none");
                    break;
                default:
                    // エラー時
                    as_loadMeisai_forAppend_error(resultCode);
                    break;
            }
        }
        , error: function () {
            as_loadMeisai_forAppend_error(CODE_DB_ERROR);
        }
    });
}

/**
 * as_loadMeisai_forAppendのエラー時処理。
 *
 * @param code エラーメッセージのコード
 */
function as_loadMeisai_forAppend_error(code) {
    $("#resultContainer").empty().hide();
    var message = getAspitMessage(code);
    asShowMainMessage(message);
    asToggleSearchBlock(false);
}

//endregion

//endregion


//region updateInputCategorySettings用の関数（入力設定更新処理）

/**
 * updateInputCategorySettings用の関数 更新ボタン押下時処理。（入力カテゴリ設定画面）
 */
function asOnClick_updateInputCategorySettings() {
    asHideMainMessage_loadLayerView03();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateInputCategorySettings()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;


    var xInsertFlag = $(".delete_loadLayerView03:not(:checked)").not(".sub-delete").length;
    var xCopyFlag = ($("#settingTargetArea_loadLayerView03").hasClass("display-none")) ? 1 : 0;

    var xMergeData = [];
    xMergeData.push(
        {"name": "insertFlag", "value": xInsertFlag},
        {"name": "copyFlag", "value": xCopyFlag}
    );

    //更新実行
    as_updateInputCategorySettings(aspit.getFormData(layerForm_loadLayerView03, xMergeData, null));
}

/**
 * VIEW03入力データを検証する。①
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateInputCategorySettings() {
    var xIdx;
    var detailCount = $("#detailCount_loadLayerView03").val();
    var xCategoryCodeList = [];
    var xMeisaiTypeList = [];

    /*
        //入力種類：小口明細は1個以下
        $(".meisaiType_loadLayerView03").each(function () {
            xMeisaiTypeList.push($(this).val());
        });
        xMeisaiTypeList = xMeisaiTypeList.filter(function(value) {
            return value === "1";
        });
        if(afHasDuplicate(xMeisaiTypeList)){
            alert("日報内訳・明細入力マスタに複数の小口明細設定が存在します。小口明細設定は１つまでです。");
            return false;
        }
    */

    //行数分ループ
    for (xIdx = 0; xIdx < detailCount; xIdx++) {
        var $deleteIndex = $("#delete_loadLayerView03_" + xIdx);
        if (!$deleteIndex.prop("checked")) {
            //削除にチェックがない行をチェック
            if (afValidate_updateloadLayerView03(xIdx)) {
                xCategoryCodeList.push($("#categoryCode_loadLayerView03_" + xIdx).val());
            } else {
                return false;
            }
            xMeisaiTypeList.push($("#meisaiType_" + xIdx).val());
        }
    }
    //カテゴリコード重複チェック
    if (afHasDuplicate(xCategoryCodeList)) {
        alert("カテゴリコードが重複しています。");
        return false;
    }
    //入力種類：小口明細は1個以下
    xMeisaiTypeList = xMeisaiTypeList.filter(function (value) {
        return value === "1";
    });
    if (afHasDuplicate(xMeisaiTypeList)) {
        alert("日報内訳・明細入力マスタに複数の小口明細設定が存在します。小口明細設定は１つまでです。");
        return false;
    }

    //チェックOK
    return true;
}

/**
 * VIEW03入力データを検証する。②
 *
 * @param {number} vIdx   行番号
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateloadLayerView03(vIdx) {

    var $categoryCode = $("#categoryCode_loadLayerView03_" + vIdx);
    if ($categoryCode.hasClass("sub-categoryCode")) {
        //カテゴリコードチェック(必須・最大4桁)
        if (!aspit.validateNotEmpty($categoryCode, "カテゴリコード")) {
            return false;
        }
        if (!aspit.validateNumericCode1($categoryCode, "カテゴリコード", 4)) {
            return false;
        }
    }

    //カテゴリ名称チェック(必須・最大全角20桁)
    var $categoryName = $("#categoryName_loadLayerView03_" + vIdx);
    if (!aspit.validateNotEmpty($categoryName, "カテゴリ名称")) {
        return false;
    }
    if (!aspit.validateMaxLength($categoryName, "カテゴリ名称", 40)) {
        return false;
    }

    //入力項目チェック
    var $meisaiType = $("#meisaiType_" + vIdx);
    if ($meisaiType.val() === "0") {
        //明細種類が明細行追加の時、どれかチェック必須
        if (!$("#displayItemName_" + vIdx).prop("checked") && !$("#displayItemCount_" + vIdx).prop("checked") && !$("#displayItemPrice_" + vIdx).prop("checked")) {
            alert("入力項目を設定してください。");
            aspit.setFocus($meisaiType);
            return false;
        }
    } else if ($meisaiType.val() === "2") {
        //明細種類が事前明細項目設定の時、事前明細項目設定必須
        if ($("#meisaiCount_" + vIdx).text() === "") {
            alert("明細の設定を行ってください。");
            aspit.setFocus($meisaiType);
            return false;
        }
    }

    //表示順チェック(最大2桁)
    if (!aspit.validateNumericCode0($("#displayOrder_loadLayerView03_" + vIdx), "表示順", 2)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * 入力カテゴリ設定更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateInputCategorySettings(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage_loadLayerView03();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateInputCategorySettings"
        , url: URL_UPDATE_INPUT_CATEGORY_SETTINGS
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {boolean} existInputSettings
             * @property {string} tenpoCode
             */
            asShowMainMessage_loadLayerView03(json.resultMessage);
            asUpdateloadLayerView03Button(json.existInputSettings, json.tenpoCode);

        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerView03(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region updateOutputCategorySettings用の関数（出力設定更新処理）

/**
 * 出力設定更新ボタン押下時処理。
 */
function asOnClick_updateOutputCategorySettings() {
    asHideMainMessage_loadLayerView05();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateOutputCategorySettings()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    var xInsertFlag = $(".delete_loadLayerView05:not(:checked)").not(".sub-delete").length;
    var xCopyFlag = 0;
    if ($("#settingTargetArea_loadLayerView05").hasClass("display-none")) {
        xCopyFlag = 1;
    }
    var xMergeData = [];
    xMergeData.push(
        {"name": "insertFlag", "value": xInsertFlag},
        {"name": "copyFlag", "value": xCopyFlag}
    );
    //更新実行
    as_updateOutputCategorySettings(aspit.getFormData(layerForm_loadLayerView05, xMergeData, null));
}

/**
 * VIEW05入力データを検証する。①
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateOutputCategorySettings() {
    //行数分ループ
    var xIdx;
    var detailCount = $("#detailCount_loadLayerView05").val();
    var xOutputCategoryCodeList = [];
    for (xIdx = 0; xIdx < detailCount; xIdx++) {
        var $deleteIndex = $("#delete_loadLayerView05_" + xIdx);
        if (!$deleteIndex.prop("checked")) {
            //削除にチェックがない行をチェック
            if (afValidate_updateloadLayerView05(xIdx)) {
                xOutputCategoryCodeList.push($("#outputCategoryCode_loadLayerView05_" + xIdx).val());
            } else {
                return false;
            }
        }
    }
    //出力カテゴリコード重複チェック
    if (afHasDuplicate(xOutputCategoryCodeList)) {
        alert("出力カテゴリコードが重複しています。");
        return false;
    }

    //チェックOK
    return true;
}

/**
 * VIEW05入力データを検証する。②
 *
 * @param {number} vIdx   行番号
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateloadLayerView05(vIdx) {

    var $outputCategoryCode = $("#outputCategoryCode_loadLayerView05_" + vIdx);
    if ($outputCategoryCode.hasClass("sub-outputCategoryCode")) {
        //出力カテゴリコードチェック(必須・最大２桁)
        if (!aspit.validateNotEmpty($outputCategoryCode, "出力カテゴリコード")) {
            return false;
        }
        if (!aspit.validateNumericCode1($outputCategoryCode, "出力カテゴリコード", 2)) {
            return false;
        }
    }

    //POSデータまたはカテゴリの設定必須チェック
    var $posData = $("#posData_" + vIdx);
    if ($posData.val() === "0" && $("#meisaiName_loadLayerView05_" + vIdx).data("count") === 0) {
        alert("POSデータまたはカテゴリの設定を行ってください。");
        aspit.setFocus($posData);
        return false;
    }

    //表示順チェック(最大2桁)
    if (!aspit.validateNumericCode0($("#displayOrder_loadLayerView05_" + vIdx), "表示順", 2)) {
        return false;
    }

    //チェックOK
    return true;
}


/**
 * 出力設定更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateOutputCategorySettings(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage_loadLayerView05();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateOutputCategorySettings"
        , url: URL_UPDATE_OUTPUT_CATEGORY_SETTINGS
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {boolean} existOutputSettings
             * @property {string} tenpoCode
             */
            asShowMainMessage_loadLayerView05(json.resultMessage);
            asUpdateloadLayerView05Button(json.existOutputSettings, json.tenpoCode);
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerView05(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadLayerView03用の関数（入力設定登録用レイヤ）

/**
 * loadLayerView03ボタン押下時処理。
 */
function asOnClick_loadLayerView03(vTenpoCode, vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        layerForm_loadLayerView03.reset();
    }
    asHideMainMessage_loadLayerView03();
    //一番上にスクロールさせる
    aspit.scrollTop();
    isModified_meisaiForm = false;
    var xMergeData = [];
    xMergeData.push({"name": "tenpoCode", "value": vTenpoCode});
    //レイヤ表示
    as_loadLayerView03(aspit.getFormData(meisaiForm, xMergeData, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerView03(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage_loadLayerView03();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerView03"
        , url: URL_LOAD_LAYER_VIEW_03
        , data: vData
        , success: function () {
            as_softwareKeyboard_loadLayerView03();
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage_loadLayerView03(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * View03のソフトウェアキーボード紐づけ
 *
 */
function as_softwareKeyboard_loadLayerView03() {
    if (aspit.isTablet()) {
        //ソフトウェアキーボード(追加分のカテゴリコード・表示順)
        $("#layerForm_loadLayerView03 .category-code-hidden").each(function () {
            var $categoryCodeField = $(this);
            var $categoryCodeLabel = $("#" + $categoryCodeField.data("hidden"));
            if (!aspit.bindInputNumber($categoryCodeLabel, $categoryCodeField, "カテゴリコード", 4)) {
                aspit.log("カテゴリコードの紐づけ失敗", "View03");
            }
        });
        $("#layerForm_loadLayerView03 .display-order-hidden").each(function () {
            var $displayOrderField = $(this);
            var $displayOrderLabel = $("#" + $displayOrderField.data("hidden"));
            if (!aspit.bindInputNumber($displayOrderLabel, $displayOrderField, "表示順", 2)) {
                aspit.log("表示順の紐づけ失敗", "View03");
            }
        });
    }
}

//endregion

//region loadLayerView05用の関数（出力設定登録用レイヤ）

/**
 * loadLayerView05ボタン押下時処理。
 */
function asOnClick_loadLayerView05(vTenpoCode, vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        layerForm_loadLayerView05.reset();
    }
    asHideMainMessage_loadLayerView05();
    //一番上にスクロールさせる
    aspit.scrollTop();
    isModified_meisaiForm = false;
    var xMergeData = [];
    xMergeData.push({"name": "tenpoCode", "value": vTenpoCode});
    //レイヤ表示
    as_loadLayerView05(aspit.getFormData(null, xMergeData, null));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerView05(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage_loadLayerView05();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerView05"
        , url: URL_LOAD_LAYER_VIEW_05
        , data: vData
        , success: function () {
            as_softwareKeyboard_loadLayerView05();
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage_loadLayerView05(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * View05のソフトウェアキーボード紐づけ
 *
 */
function as_softwareKeyboard_loadLayerView05() {
    if (aspit.isTablet()) {
        //ソフトウェアキーボード(追加分の出力カテゴリコード・表示順)
        $("#layerForm_loadLayerView05 .output-category-code-hidden").each(function () {
            var $outputCategoryCodeField = $(this);
            var $outputCategoryCodeLabel = $("#" + $outputCategoryCodeField.data("hidden"));
            if (!aspit.bindInputNumber($outputCategoryCodeLabel, $outputCategoryCodeField, "出力カテゴリコード", 2)) {
                aspit.log("出力カテゴリコードの紐づけ失敗", "View05");
            }
        });
        $("#layerForm_loadLayerView05 .display-order-hidden").each(function () {
            var $displayOrderField = $(this);
            var $displayOrderLabel = $("#" + $displayOrderField.data("hidden"));
            if (!aspit.bindInputNumber($displayOrderLabel, $displayOrderField, "表示順", 2)) {
                aspit.log("表示順の紐づけ失敗", "View05");
            }
        });
    }
}


//endregion

//region loadLayerView04用の関数（事前明細項目登録用レイヤ）

/**
 * loadLayerView04ボタン押下時処理。
 *
 * @param vCreateDateTime 作成日時
 * @param vTenpoCode 店舗コード
 * @param vTenpoName 店舗名称
 * @param vIndex 押下したボタンのインデックス
 *
 */
function asOnClick_loadLayerView04(vCreateDateTime, vTenpoCode, vTenpoName, vIndex) {
    //カテゴリコード、カテゴリ名称の入力チェック
    var $categoryCode_loadLayerView03 = $("#categoryCode_loadLayerView03_" + vIndex);
    var xCategryCode = $categoryCode_loadLayerView03.val();
    var $categoryName_loadLayerView03 = $("#categoryName_loadLayerView03_" + vIndex);
    if (!afValidate_loadLayerView04($categoryCode_loadLayerView03, $categoryName_loadLayerView03, vIndex)) {
        return;
    }
    asHideMainMessage_loadLayerView04();
    //一番上にスクロールさせる
    aspit.scrollTop();
    isModified_meisaiForm = false;
    var xMergeData = [];
    xMergeData.push(
        {"name": "createDateTime", "value": vCreateDateTime},
        {"name": "tenpoCode", "value": vTenpoCode},
        {"name": "tenpoName", "value": vTenpoName},
        {"name": "index", "value": vIndex},
        {"name": "categoryCode", "value": xCategryCode},
        {"name": "categoryName", "value": $categoryName_loadLayerView03.val()}
    );
    //レイヤ表示
    as_loadLayerView04(aspit.getFormData(null, xMergeData, null));
}

/**
 * loadLayerView04入力リセットボタン押下時処理。
 *
 *
 */
function asOnClickResetCriteria_loadLayerView04() {
    /*TODOkawakami データ属性の方が良い・・？
    var tenpoCode = $(vButton).data("tenpoCode");
    var tenpoName = $(vButton).data("tenpoName");
    var index = $(vButton).data("index");
    var createDateTime = $(vButton).data("createDateTime");
     */

    //処理待ち画像表示
    aspit.openLoadingWait();
    //フォームコンポーネントの初期化
    layerForm_loadLayerView04.reset();

    var xMergeData = [];
    xMergeData.push(
        {"name": "createDateTime", "value": $("#createDateTime_loadLayerView04").val()},
        {"name": "tenpoCode", "value": $("#tenpoCode_loadLayerView04").val()},
        {"name": "tenpoName", "value": $("#tenpoName_loadLayerView04").val()},
        {"name": "index", "value": $("#index_loadLayerView04").val()},
        {"name": "categoryCode", "value": $("#categoryCode_loadLayerView04").val()},
        {"name": "categoryName", "value": $("#categoryName_loadLayerView04").val()}
    );

    //レイヤ表示
    as_loadLayerView04(aspit.getFormData(null, xMergeData, null));
}

/**
 * レイヤフォーム入力データを検証する。(VIEW04表示前チェック)
 *
 * @param {Object} $categoryCode カテゴリCDオブジェクト
 * @param {Object} $categoryName カテゴリ名称オブジェクト
 * @param {number} vIndex 押下したボタンのインデックス
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadLayerView04($categoryCode, $categoryName, vIndex) {

    //カテゴリコードチェック(必須・最大４桁・重複不可)
    if ($categoryCode.hasClass("sub-categoryCode")) {
        if (!aspit.validateNotEmpty($categoryCode, "カテゴリコード")) {
            return false;
        }
        if (!aspit.validateNumericCode1($categoryCode, "カテゴリコード", 4)) {
            return false;
        }

        var detailCount = $("#detailCount_loadLayerView03").val();
        for (xIdx = 0; xIdx < detailCount; xIdx++) {
            var $deleteIndex = $("#delete_loadLayerView03_" + xIdx);
            if (xIdx !== vIndex && $deleteIndex.prop("checked") === false) {
                var $categoryCode2 = $("#categoryCode_loadLayerView03_" + xIdx);
                var xCategoryCode2 = $categoryCode2.val();
                if ($categoryCode.val() === xCategoryCode2) {
                    alert("カテゴリコードが重複しています。");
                    aspit.setFocus($categoryCode);
                    return false;
                }
            }
        }
    }

    //カテゴリ名称チェック(必須、最大全角20桁)
    if (!aspit.validateNotEmpty($categoryName, "カテゴリ名称")) {
        return false;
    }
    if (!aspit.validateMaxLength($categoryName, "カテゴリ名称", 40)) {
        return false;
    }

    //チェックOK
    return true;
}


/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerView04(vData) {
    var xLayerLevel = 2;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage_loadLayerView04();
    $("#layerLevel2Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container"
        , name: "as_loadLayerView04"
        , url: URL_LOAD_LAYER_VIEW_04
        , data: vData
        , success: function () {
            as_softwareKeyboard_loadLayerView04();
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage_loadLayerView04(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * View04のソフトウェアキーボード紐づけ
 *
 */
function as_softwareKeyboard_loadLayerView04() {
    if (aspit.isTablet()) {
        //ソフトウェアキーボード(追加分のカテゴリコード・表示順)
        $("#layerForm_loadLayerView04 .meisai-code-hidden").each(function () {
            var $meisaiCodeField = $(this);
            var $meisaiCodeLabel = $("#" + $meisaiCodeField.data("hidden"));
            if (!aspit.bindInputNumber($meisaiCodeLabel, $meisaiCodeField, "明細コード", 4)) {
                aspit.log("明細コードの紐づけ失敗", "View04");
            }
        });
        $("#layerForm_loadLayerView04 .display-order-hidden").each(function () {
            var $displayOrderField = $(this);
            var $displayOrderLabel = $("#" + $displayOrderField.data("hidden"));
            if (!aspit.bindInputNumber($displayOrderLabel, $displayOrderField, "表示順", 2)) {
                aspit.log("表示順の紐づけ失敗", "View04");
            }
        });
    }
}


//endregion

//region loadLayerView06用の関数（カテゴリ集計設定登録用レイヤ）

/**
 * loadLayerView06ボタン押下時処理。
 *
 * @param vTenpoCode 店舗コード
 * @param vTenpoName 店舗名称
 * @param vIndex 押下したボタンのインデックス
 * @param vCreateDateTime 作成日時
 */
function asOnClick_loadLayerView06(vTenpoCode, vTenpoName, vIndex, vCreateDateTime) {
    //出力カテゴリコードチェック
    var $outputCategoryCode = $("#outputCategoryCode_loadLayerView05_" + vIndex);
    var xOutputCategryCode = $outputCategoryCode.val();
    //入力チェック
    if (!afValidate_loadLayerView06($outputCategoryCode, vIndex)) {
        return;
    }
    asHideMainMessage_loadLayerView06();
    //一番上にスクロールさせる
    aspit.scrollTop();
    isModified_meisaiForm = false;

    var xMergeData = [];
    xMergeData.push(
        {"name": "createDateTime", "value": vCreateDateTime},
        {"name": "tenpoCode", "value": vTenpoCode},
        {"name": "tenpoName", "value": vTenpoName},
        {"name": "index", "value": vIndex},
        {"name": "outputCategryCode", "value": xOutputCategryCode}
    );

    //レイヤ表示
    as_loadLayerView06(aspit.getFormData(null, xMergeData, null));
}

/**
 * レイヤフォーム入力データを検証する。(View06表示前チェック)
 *
 * @param {Object} $outputCategoryCode 出力カテゴリCDオブジェクト
 * @param {number} vIndex 押下したボタンのインデックス
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadLayerView06($outputCategoryCode, vIndex) {
    //出力カテゴリコードチェック(必須・最大2桁・重複不可)
    if ($outputCategoryCode.hasClass("sub-outputCategoryCode")) {
        if (!aspit.validateNotEmpty($outputCategoryCode, "出力カテゴリコード")) {
            return false;
        }
        if (!aspit.validateNumericCode1($outputCategoryCode, "出力カテゴリコード", 2)) {
            return false;
        }

        var detailCount = $("#detailCount_loadLayerView05").val();
        for (xIdx = 0; xIdx < detailCount; xIdx++) {
            if (xIdx !== vIndex && $("#delete_loadLayerView05_" + xIdx).prop("checked") === false) {
                var xOutputCategoryCode2 = $("#outputCategoryCode_loadLayerView05_" + xIdx).val();
                if ($outputCategoryCode.val() === xOutputCategoryCode2) {
                    alert("出力カテゴリコードが重複しています。");
                    aspit.setFocus($outputCategoryCode);
                    return false;
                }
            }
        }
    }

    //チェックOK
    return true;
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerView06(vData) {
    //TODO: 以下はレイヤレベル１の場合
    var xLayerLevel = 2;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
    //TODO: 必要ならば、明細Divをクリア・非表示
    //$("#resultContainer").empty().hide();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage_loadLayerView06();
    $("#layerLevel2Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container"
        , name: "as_loadLayerView06"
        , url: URL_LOAD_LAYER_VIEW_06
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage_loadLayerView06(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region insertCategoryMeisai用の関数（事前明細項目一時保存処理）

/**
 * insertCategoryMeisai 一時保存ボタン押下時処理。（入力カテゴリ明細設定画面）
 */
function asOnClick_insertCategoryMeisai() {
    asHideMainMessage_loadLayerView04();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力チェック
    if (!afValidate_insertCategoryMeisai()) {
        return;
    }
    if (!confirm("一時保存してよろしいですか？")) {
        return;
    }
    isModified_meisaiForm = false;


    var xInsertFlag = $(".delete_loadLayerView04:not(:checked)").not(".sub-delete").length;

    //登録実行
    as_insertCategoryMeisai(aspit.getFormData(layerForm_loadLayerView04, [{
        "name": "insertFlag",
        "value": xInsertFlag
    }], null));
}

/**
 * VIEW04入力データを検証する。①
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_insertCategoryMeisai() {
    //行数分ループ
    var xIdx;
    var detailCount = $("#detailCount_loadLayerView04").val();
    var xMeisaiCodeList = [];
    for (xIdx = 0; xIdx < detailCount; xIdx++) {
        var $deleteIndex = $("#delete_loadLayerView04_" + xIdx);
        if (!$deleteIndex.prop("checked")) {
            //削除にチェックない行をチェック
            var $meisaiCode = $("#meisaiCode_loadLayerView04_" + xIdx);
            var $meisaiName = $("#meisaiName_loadLayerView04_" + xIdx);
            var $displayOrder = $("#displayOrder_loadLayerView04_" + xIdx);
            if (!afValidate_insertloadLayerView04($meisaiCode, $meisaiName, $displayOrder)) {
                return false;
            }
            xMeisaiCodeList.push($meisaiCode.val());


        }
    }
    //明細コード重複チェック
    if (afHasDuplicate(xMeisaiCodeList)) {
        alert("明細コードが重複しています。");
        return false;
    }

    //チェックOK
    return true;
}

/**
 * VIEW04入力データを検証する。②
 *
 * @param {Object} $meisaiCode   明細CDオブジェクト
 * @param {Object} $meisaiName   明細名称オブジェクト
 * @param {Object} $displayOrder 表示順オブジェクト
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_insertloadLayerView04($meisaiCode, $meisaiName, $displayOrder) {

    if ($meisaiCode.hasClass("sub-meisaiCode")) {
        //明細コードチェック(必須・最大4桁)
        if (!aspit.validateNotEmpty($meisaiCode, "明細コード")) {
            return false;
        }
        if (!aspit.validateNumericCode1($meisaiCode, "明細コード", 4)) {
            return false;
        }
    }

    //明細名称チェック(必須・最大全角20桁)
    if (!aspit.validateNotEmpty($meisaiName, "明細名称")) {
        return false;
    }
    if (!aspit.validateMaxLength($meisaiName, "明細名称", 40)) {
        return false;
    }

    //表示順チェック(最大2桁)
    if (!aspit.validateNumericCode1($displayOrder, "表示順", 2)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * 入力カテゴリ明細一時保存実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_insertCategoryMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage_loadLayerView04();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_insertCategoryMeisai"
        , url: URL_INSERT_CATEGORY_MEISAI
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {number} meisaiCount
             */
            asShowMainMessage_loadLayerView04(json.resultMessage);
            asUpdateMeisaiCount(json.meisaiCount);

        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerView04(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region insertOutputCategoryGroup用の関数（カテゴリ集計設定一時保存処理）

/**
 * insertOutputCategoryGroup 一時保存ボタン押下時処理。（出力カテゴリ集計設定画面）
 */
function asOnClick_insertOutputCategoryGroup() {
    asHideMainMessage_loadLayerView06();
    //一番上にスクロールさせる
    aspit.scrollTop();
    //入力チェック
    if (!afValidate_insertOutputCategoryGroup()) {
        return;
    }
    if (!confirm("一時保存してよろしいですか？")) {
        return;
    }
    isModified_meisaiForm = false;


    var xInsertFlag = $(".delete_loadLayerView06:not(:checked)").not(".sub-delete").length;

    //登録実行
    as_insertOutputCategoryGroup(aspit.getFormData(layerForm_loadLayerView06, [{
        "name": "insertFlag",
        "value": xInsertFlag
    }], null));
}

/**
 * VIEW06入力データを検証する。①
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_insertOutputCategoryGroup() {
    var result = true;

    //入力チェック
    $(".meisaiGroupName_loadLayerView06:enabled").each(function () {
        var $this = $(this);
        if (!afValidate_insertloadLayerView06($($this))) {
            result = false;
            return false;
        }
        var xGroupNumber = $this.data("group");
        //集計対象チェック必須
        if (!$(".setting_loadLayerView06.delete_" + xGroupNumber + ":checked").length) {
            alert("集計対象を選択してください。");
            result = false;
            return false;
        }
    });

    //チェックOK
    return result;
}

/**
 * VIEW06入力データを検証する。②
 *
 * @param {Object} $meisaiGroupName   集計明細名称オブジェクト
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_insertloadLayerView06($meisaiGroupName) {

    //集計明細名称チェック(必須・最大全角20桁)
    if (!aspit.validateNotEmpty($meisaiGroupName, "集計明細名称", {"removeFileSpecial": true})) {
        return false;
    }
    if (!aspit.validateMaxLength($meisaiGroupName, "集計明細名称", 40)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * 出力カテゴリ集計設定一時保存実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_insertOutputCategoryGroup(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage_loadLayerView06();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_insertOutputCategoryGroup"
        , url: URL_INSERT_OUTPUT_CATEGORY_GROUP
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {array} meisaiGroupNameList
             */
            asShowMainMessage_loadLayerView06(json.resultMessage);
            asUpdateMeisaiName_loadLayerView05(json.meisaiGroupNameList);

        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_loadLayerView06(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
/**
 * 複写登録ボタン押下時処理。(loadLayerView03)
 *
 */
function asOnClick_copyButton_loadLayerView03() {
    $("#settingTargetArea_loadLayerView03").addClass(" display-none");
    $("#copyTargetArea_loadLayerView03").removeClass(" display-none");
}

/**
 * 複写登録ボタン押下時処理。(loadLayerView05)
 *
 */
function asOnClick_copyButton_loadLayerView05() {
    $("#settingTargetArea_loadLayerView05").addClass("display-none");
    $("#copyTargetArea_loadLayerView05").removeClass("display-none");
}

/**
 * 明細種類セレクトの変更時処理。
 * @param vObj           選択変更<select>
 *
 */
function asChangeMeisaiType(vObj) {
    var xIndex = $(vObj).data("index");
    var xMeisaiType = $(vObj).val() - 0;
    $(".displayItem_" + xIndex).addClass("display-none");
    $("#displayItem" + xMeisaiType + "_loadLayerView03_" + xIndex).removeClass("display-none");

}

/**
 * 行追加ボタン押下時処理(入力カテゴリ設定画面用)
 *
 */
function asOnClickActionRowInsert_loadLayerView03() {
    asHideMainMessage_loadLayerView03();
    //行追加処理
    var $criteriaTable_loadLayerView03 = $("#criteriaTable_loadLayerView03");
    var $detailCount_loadLayerView03 = $("#detailCount_loadLayerView03");
    var $tr = $("#subTable_loadLayerView03").find("tbody").find("tr").clone();
    var index = $criteriaTable_loadLayerView03.find(".sub-categoryCode").length;

    //行追加するtrのname、id、classにindexを付与
    $tr.find(".sub-categoryName").attr({
        "name": "categoryName_loadLayerView03_" + index,
        "id": "categoryName_loadLayerView03_" + index
    });
    $tr.find(".sub-meisaiType").attr({
        "name": "meisaiType_" + index,
        "id": "meisaiType_" + index,
        "data-index": index
    });
    $tr.find(".sub-displayItem0").attr({
        "name": "displayItem0_loadLayerView03_" + index,
        "id": "displayItem0_loadLayerView03_" + index
    });
    $tr.find(".sub-displayItem0").addClass("displayItem_" + index);
    $tr.find(".sub-displayItemName").attr({
        "name": "displayItemName_" + index,
        "id": "displayItemName_" + index
    });
    $tr.find(".sub-displayItemCount").attr({
        "name": "displayItemCount_" + index,
        "id": "displayItemCount_" + index
    });
    $tr.find(".sub-displayItemPrice").attr({
        "name": "displayItemPrice_" + index,
        "id": "displayItemPrice_" + index
    });
    $tr.find(".sub-displayItem1").attr({
        "name": "displayItem1_loadLayerView03_" + index,
        "id": "displayItem1_loadLayerView03_" + index
    });
    $tr.find(".sub-displayItem1").addClass("displayItem_" + index);
    $tr.find(".sub-displayItem2").attr({
        "name": "displayItem2_loadLayerView03_" + index,
        "id": "displayItem2_loadLayerView03_" + index
    });
    $tr.find(".sub-displayItem2").addClass("displayItem_" + index);
    $tr.find(".sub-meisaiCount").attr({
        "name": "meisaiCount_" + index,
        "id": "meisaiCount_" + index
    });
    $tr.find(".sub-loadLayerView04").attr({
        "name": "loadLayerView04_" + index,
        "id": "loadLayerView04_" + index,
        "data-tenpo-code": $("#tenpoCode_loadLayerView03").val(),
        "data-tenpo-name": $("#tenpoName_loadLayerView03").val(),
        "data-index": index,
        "data-create-date-time": $("#createDateTime_loadLayerView03").val()
    });
    $tr.find(".sub-displayControl").attr({
        "name": "displayControl_loadLayerView03_" + index,
        "id": "displayControl_loadLayerView03_" + index
    });
    $tr.find(".sub-delete").attr({
        "name": "delete_loadLayerView03_" + index,
        "id": "delete_loadLayerView03_" + index,
        "data-index": index
    });
    $tr.find(".sub-delete").removeClass("sub-delete");
    if (aspit.isTablet()) {
        //カテゴリコード
        $tr.find(".category-code-text").attr({
            "id": "categoryCodeText_loadLayerView03_" + index
        });
        $tr.find(".category-code-text-disabled").attr({
            "id": "categoryCodeText_loadLayerView03_" + index + "_disabled"
        });
        $tr.find(".category-code-text-disabled").addClass("category-code-text");
        $tr.find(".category-code-text-disabled").removeClass("category-code-text-disabled");
        $tr.find(".category-code-hidden").attr({
            "name": "categoryCode_loadLayerView03_" + index,
            "id": "categoryCode_loadLayerView03_" + index,
            "data-hidden": "categoryCodeText_loadLayerView03_" + index
        });
        //表示順
        $tr.find(".display-order-text").attr({
            "id": "displayOrderText_loadLayerView03_" + index
        });
        $tr.find(".display-order-text-disabled").attr({
            "id": "displayOrderText_loadLayerView03_" + index + "_disabled"
        });
        $tr.find(".display-order-text-disabled").addClass("display-order-text");
        $tr.find(".display-order-text-disabled").removeClass("display-order-text-disabled");
        $tr.find(".display-order-hidden").attr({
            "name": "displayOrder_loadLayerView03_" + index,
            "id": "displayOrder_loadLayerView03_" + index,
            "data-hidden": "displayOrderText_loadLayerView03_" + index
        });
    } else {
        //カテゴリコード
        $tr.find(".sub-categoryCode").attr({
            "name": "categoryCode_loadLayerView03_" + index,
            "id": "categoryCode_loadLayerView03_" + index
        });
        //表示順
        $tr.find(".sub-displayOrder").attr({
            "name": "displayOrder_loadLayerView03_" + index,
            "id": "displayOrder_loadLayerView03_" + index
        });
    }
    $criteriaTable_loadLayerView03.find("tbody").append($tr);
    $detailCount_loadLayerView03.val($detailCount_loadLayerView03.val() - 0 + 1);
    as_softwareKeyboard_loadLayerView03();
}

/**
 * 行追加ボタン押下時処理(入力カテゴリ明細設定画面用)
 *
 */
function asOnClickActionRowInsert_loadLayerView04() {
    asHideMainMessage_loadLayerView04();
    //行追加処理
    var $criteriaTable_loadLayerView04 = $("#criteriaTable_loadLayerView04");
    var $detailCount_loadLayerView04 = $("#detailCount_loadLayerView04");
    var $tr = $("#subTable_loadLayerView04").find("tbody").find("tr").clone();
    var index = $criteriaTable_loadLayerView04.find(".sub-meisaiCode").length;

    //行追加するtrのname、idにindexを付与
    $tr.find(".sub-meisaiName").attr({
        "name": "meisaiName_loadLayerView04_" + index,
        "id": "meisaiName_loadLayerView04_" + index
    });

    $tr.find(".sub-displayControl").attr({
        "name": "displayControl_loadLayerView04_" + index,
        "id": "displayControl_loadLayerView04_" + index
    });
    $tr.find(".sub-delete").attr({
        "name": "delete_loadLayerView04_" + index,
        "id": "delete_loadLayerView04_" + index,
        "data-index": index
    });
    $tr.find(".sub-delete").removeClass("sub-delete");
    if (aspit.isTablet()) {
        //明細コード
        $tr.find(".meisai-code-text").attr({
            "id": "meisaiCodeText_loadLayerView04_" + index
        });
        $tr.find(".meisai-code-text-disabled").attr({
            "id": "meisaiCodeText_loadLayerView04_" + index + "_disabled"
        });
        $tr.find(".meisai-code-text-disabled").addClass("meisai-code-text");
        $tr.find(".meisai-code-text-disabled").removeClass("meisai-code-text-disabled");
        $tr.find(".meisai-code-hidden").attr({
            "name": "meisaiCode_loadLayerView04_" + index,
            "id": "meisaiCode_loadLayerView04_" + index,
            "data-hidden": "meisaiCodeText_loadLayerView04_" + index
        });
        //表示順
        $tr.find(".display-order-text").attr({
            "id": "displayOrderText_loadLayerView04_" + index
        });
        $tr.find(".display-order-text-disabled").attr({
            "id": "displayOrderText_loadLayerView04_" + index + "_disabled"
        });
        $tr.find(".display-order-text-disabled").addClass("display-order-text");
        $tr.find(".display-order-text-disabled").removeClass("display-order-text-disabled");
        $tr.find(".display-order-hidden").attr({
            "name": "displayOrder_loadLayerView04_" + index,
            "id": "displayOrder_loadLayerView04_" + index,
            "data-hidden": "displayOrderText_loadLayerView04_" + index
        });
    } else {
        //明細コード
        $tr.find(".sub-meisaiCode").attr({
            "name": "meisaiCode_loadLayerView04_" + index,
            "id": "meisaiCode_loadLayerView04_" + index
        });
        //表示順
        $tr.find(".sub-displayOrder").attr({
            "name": "displayOrder_loadLayerView04_" + index,
            "id": "displayOrder_loadLayerView04_" + index
        });
    }
    $criteriaTable_loadLayerView04.find("tbody").append($tr);
    $detailCount_loadLayerView04.val($detailCount_loadLayerView04.val() - 0 + 1);
    as_softwareKeyboard_loadLayerView04();
}

/**
 * 行追加ボタン押下時処理(出力カテゴリ設定画面用)
 *
 */
function asOnClickActionRowInsert_loadLayerView05() {
    asHideMainMessage_loadLayerView05();
    //行追加処理
    var $criteriaTable_loadLayerView05 = $("#criteriaTable_loadLayerView05");
    var $detailCount_loadLayerView05 = $("#detailCount_loadLayerView05");
    var $tr = $("#subTable_loadLayerView05").find("tbody").find("tr").clone();
    var index = $criteriaTable_loadLayerView05.find(".sub-outputCategoryCode").length;

    //行追加するtrのname、idにindexを付与
    $tr.find(".sub-posData").attr({
        "name": "posData_" + index,
        "id": "posData_" + index
    });

    $tr.find(".sub-meisaiName").attr({
        "name": "meisaiName_loadLayerView05_" + index,
        "id": "meisaiName_loadLayerView05_" + index
    });
    $tr.find(".sub-loadLayerView06").attr({
        "name": "loadLayerView06_" + index,
        "id": "loadLayerView06_" + index,
        "data-index": index
    });
    $tr.find(".sub-delete").attr({
        "name": "delete_loadLayerView05_" + index,
        "id": "delete_loadLayerView05_" + index,
        "data-index": index
    });
    $tr.find(".sub-delete").removeClass("sub-delete");
    if (aspit.isTablet()) {
        //出力カテゴリコード
        $tr.find(".output-category-code-text").attr({
            "id": "outputCategoryCodeText_loadLayerView05_" + index
        });
        $tr.find(".output-category-code-text-disabled").attr({
            "id": "outputCategoryCodeText_loadLayerView05_" + index + "_disabled"
        });
        $tr.find(".output-category-code-text-disabled").addClass("output-category-code-text");
        $tr.find(".output-category-code-text-disabled").removeClass("output-category-code-text-disabled");
        $tr.find(".output-category-code-hidden").attr({
            "name": "outputCategoryCode_loadLayerView05_" + index,
            "id": "outputCategoryCode_loadLayerView05_" + index,
            "data-hidden": "outputCategoryCodeText_loadLayerView05_" + index
        });
        //表示順
        $tr.find(".display-order-text").attr({
            "id": "displayOrderText_loadLayerView05_" + index
        });
        $tr.find(".display-order-text-disabled").attr({
            "id": "displayOrderText_loadLayerView05_" + index + "_disabled"
        });
        $tr.find(".display-order-text-disabled").addClass("display-order-text");
        $tr.find(".display-order-text-disabled").removeClass("display-order-text-disabled");
        $tr.find(".display-order-hidden").attr({
            "name": "displayOrder_loadLayerView05_" + index,
            "id": "displayOrder_loadLayerView05_" + index,
            "data-hidden": "displayOrderText_loadLayerView05_" + index
        });
    } else {
        //出力カテゴリコード
        $tr.find(".sub-outputCategoryCode").attr({
            "name": "outputCategoryCode_loadLayerView05_" + index,
            "id": "outputCategoryCode_loadLayerView05_" + index
        });
        //表示順
        $tr.find(".sub-displayOrder").attr({
            "name": "displayOrder_loadLayerView05_" + index,
            "id": "displayOrder_loadLayerView05_" + index
        });
    }
    $criteriaTable_loadLayerView05.find("tbody").append($tr);
    $detailCount_loadLayerView05.val($detailCount_loadLayerView05.val() - 0 + 1);
    as_softwareKeyboard_loadLayerView05();
}

/**
 * 出力明細追加ボタン押下時処理(出力カテゴリ集計設定画面用)
 *
 */
function asOnClickActionGroupInsert_loadLayerView06() {
    asHideMainMessage_loadLayerView06();
    //出力明細追加
    var $detailArea = $("#detailArea_loadLayerView06");
    var $groupCount = $("#groupCount_loadLayerView06");
    var xCategoryListCount = $("#categoryListCount_loadLayerView06").val();
    var $table = $("#subDiv_loadLayerView06").find("table").clone();
    var xIndex = $(".sub-index_loadLayerView06").length;
    $groupCount.val($groupCount.val() - 0 + 1);
    var xGroupCount = $groupCount.val();

    //出力明細追加するtrのname、idにindexを付与
    var $subMeisaiGroupCode = $table.find(".sub-meisaiGroupCode");
    $subMeisaiGroupCode.attr({
        "name": "meisaiGroupCode_" + xGroupCount,
        "id": "meisaiGroupCode_" + xGroupCount
    });
    $subMeisaiGroupCode.text("明細" + xGroupCount);
    var $subMeisaiGroupName_loadLayerView06 = $table.find(".sub-meisaiGroupName_loadLayerView06");
    $subMeisaiGroupName_loadLayerView06.attr({
        "name": "meisaiGroupName_loadLayerView06_" + xGroupCount,
        "id": "meisaiGroupName_loadLayerView06_" + xGroupCount,
        "data-group": xGroupCount
    });
    $subMeisaiGroupName_loadLayerView06.addClass("delete_" + xGroupCount);
    $subMeisaiGroupName_loadLayerView06.addClass("meisaiGroupName_loadLayerView06");
    var $subDelete = $table.find(".sub-delete");
    $subDelete.attr({
        "name": "delete_loadLayerView06_" + xGroupCount,
        "id": "delete_loadLayerView06_" + xGroupCount,
        "data-group": xGroupCount
    });
    $subDelete.removeClass("sub-delete");

    for (xIdx = 0; xIdx < xCategoryListCount; xIdx++) {
        var $subSetting = $table.find(".sub-setting_" + xIdx);
        $subSetting.attr({
            "name": "setting_loadLayerView06_" + xGroupCount + "_" + xIdx,
            "id": "setting_loadLayerView06_" + xGroupCount + "_" + xIdx
        });
        $subSetting.addClass("delete_" + xGroupCount);
        var $subCategoryCode = $table.find(".sub-categoryCode_" + xIdx);
        $subCategoryCode.attr({
            "name": "categoryCode_loadLayerView06_" + xGroupCount + "_" + xIdx,
            "id": "categoryCode_loadLayerView06_" + xGroupCount + "_" + xIdx
        });
        $subCategoryCode.addClass("sub-index_loadLayerView06");
        $table.find(".sub-categoryName_" + xIdx).attr({
            "name": "categoryName_loadLayerView06_" + xGroupCount + "_" + xIdx,
            "id": "categoryName_loadLayerView06_" + xGroupCount + "_" + xIdx
        });
        xIndex++;
    }
    $detailArea.append($table);
}

/**
 * 削除チェックしたときの処理(入力カテゴリ設定画面用)
 *
 *@param vObj 選択変更(checkbox)
 */
function asChangeDelete_loadLayerView03(vObj) {
    asHideMainMessage_loadLayerView03();
    var index = $(vObj).data("index");
    var $categoryCodeText;
    var $categoryCodeText_disabled;
    var $displayOrderText;
    var $displayOrderText_disabled;
    if ($(vObj).prop("checked")) {
        //チェックした場合
        $("#categoryName_loadLayerView03_" + index).prop("disabled", true);
        $("#meisaiType_" + index).prop("disabled", true);
        $("#displayItemName_" + index).prop("disabled", true);
        $("#displayItemCount_" + index).prop("disabled", true);
        $("#displayItemPrice_" + index).prop("disabled", true);
        $("#meisaiCount_" + index).addClass("display-none");
        $("#loadLayerView04_" + index).addClass("display-none");
        $("#displayControl_loadLayerView03_" + index).prop("disabled", true);
        if (aspit.isTablet()) {
            //カテゴリコード
            $categoryCodeText = $("#categoryCodeText_loadLayerView03_" + index);
            $categoryCodeText_disabled = $("#categoryCodeText_loadLayerView03_" + index + "_disabled");
            $categoryCodeText.removeClass("number-text");
            $categoryCodeText.addClass("display-none");
            $categoryCodeText_disabled.removeClass("display-none");
            $categoryCodeText_disabled.addClass("number-text_disabled");
            //表示順
            $displayOrderText = $("#displayOrderText_loadLayerView03_" + index);
            $displayOrderText_disabled = $("#displayOrderText_loadLayerView03_" + index + "_disabled");
            $displayOrderText.removeClass("number-text");
            $displayOrderText.addClass("display-none");
            $displayOrderText_disabled.removeClass("display-none");
            $displayOrderText_disabled.addClass("number-text_disabled");
        } else {
            $("#categoryCode_loadLayerView03_" + index).prop("disabled", true);
            $("#displayOrder_loadLayerView03_" + index).attr("disabled", "disabled");
        }
    } else {
        //チェックを外した場合
        $("#categoryName_loadLayerView03_" + index).prop("disabled", false);
        $("#meisaiType_" + index).prop("disabled", false);
        $("#displayItemName_" + index).prop("disabled", false);
        $("#displayItemCount_" + index).prop("disabled", false);
        $("#displayItemPrice_" + index).prop("disabled", false);
        $("#meisaiCount_" + index).removeClass("display-none");
        $("#loadLayerView04_" + index).removeClass("display-none");
        $("#displayControl_loadLayerView03_" + index).prop("disabled", false);
        if (aspit.isTablet()) {
            //カテゴリコード
            $categoryCodeText = $("#categoryCodeText_loadLayerView03_" + index);
            $categoryCodeText_disabled = $("#categoryCodeText_loadLayerView03_" + index + "_disabled");
            $categoryCodeText.addClass("number-text");
            $categoryCodeText.removeClass("display-none");
            $categoryCodeText_disabled.addClass("display-none");
            $categoryCodeText_disabled.removeClass("number-text_disabled");
            //表示順
            $displayOrderText = $("#displayOrderText_loadLayerView03_" + index);
            $displayOrderText_disabled = $("#displayOrderText_loadLayerView03_" + index + "_disabled");
            $displayOrderText.addClass("number-text");
            $displayOrderText.removeClass("display-none");
            $displayOrderText_disabled.addClass("display-none");
            $displayOrderText_disabled.removeClass("number-text_disabled");
        } else {
            $("#categoryCode_loadLayerView03_" + index).prop("disabled", false);
            $("#displayOrder_loadLayerView03_" + index).prop("disabled", false);
        }
    }
}

/**
 * 削除チェックしたときの処理(入力カテゴリ明細設定画面用)
 *
 *@param vObj 選択変更(checkbox)
 */
function asChangeDelete_loadLayerView04(vObj) {
    asHideMainMessage_loadLayerView04();
    var index = $(vObj).data("index");
    var $meisaiCodeText;
    var $meisaiCodeText_disabled;
    var $displayOrderText;
    var $displayOrderText_disabled;

    if ($(vObj).prop("checked")) {
        //チェックした場合
        $("#meisaiName_loadLayerView04_" + index).prop("disabled", true);
        $("#displayControl_loadLayerView04_" + index).prop("disabled", true);
        if (aspit.isTablet()) {
            //明細コード
            $meisaiCodeText = $("#meisaiCodeText_loadLayerView04_" + index);
            $meisaiCodeText_disabled = $("#meisaiyCodeText_loadLayerView04_" + index + "_disabled");
            $meisaiCodeText.removeClass("number-text");
            $meisaiCodeText.addClass("display-none");
            $meisaiCodeText_disabled.removeClass("display-none");
            $meisaiCodeText_disabled.addClass("number-text_disabled");
            //表示順
            $displayOrderText = $("#displayOrderText_loadLayerView04_" + index);
            $displayOrderText_disabled = $("#displayOrderText_loadLayerView04_" + index + "_disabled");
            $displayOrderText.removeClass("number-text");
            $displayOrderText.addClass("display-none");
            $displayOrderText_disabled.removeClass("display-none");
            $displayOrderText_disabled.addClass("number-text_disabled");
        } else {
            $("#meisaiCode_loadLayerView04_" + index).prop("disabled", true);
            $("#displayOrder_loadLayerView04_" + index).prop("disabled", true);
        }
    } else {
        //チェックを外した場合
        $("#meisaiName_loadLayerView04_" + index).prop("disabled", false);
        $("#displayControl_loadLayerView04_" + index).prop("disabled", false);
        if (aspit.isTablet()) {
            //明細コード
            $meisaiCodeText = $("#meisaiCodeText_loadLayerView04_" + index);
            $meisaiCodeText_disabled = $("#meisaiCodeText_loadLayerView04_" + index + "_disabled");
            $meisaiCodeText.addClass("number-text");
            $meisaiCodeText.removeClass("display-none");
            $meisaiCodeText_disabled.addClass("display-none");
            $meisaiCodeText_disabled.removeClass("number-text_disabled");
            //表示順
            $displayOrderText = $("#displayOrderText_loadLayerView04_" + index);
            $displayOrderText_disabled = $("#displayOrderText_loadLayerView04_" + index + "_disabled");
            $displayOrderText.addClass("number-text");
            $displayOrderText.removeClass("display-none");
            $displayOrderText_disabled.addClass("display-none");
            $displayOrderText_disabled.removeClass("number-text_disabled");
        } else {
            $("#meisaiCode_loadLayerView04_" + index).prop("disabled", false);
            $("#displayOrder_loadLayerView04_" + index).prop("disabled", false);
        }
    }
}

/**
 * 削除チェックしたときの処理(出力カテゴリ設定画面用)
 *
 *@param vObj 選択変更(checkbox)
 */
function asChangeDelete_loadLayerView05(vObj) {
    asHideMainMessage_loadLayerView05();
    var index = $(vObj).data("index");
    var $outputCategoryCodeText;
    var $outputCategoryCodeText_disabled;
    var $displayOrderText;
    var $displayOrderText_disabled;
    if ($(vObj).prop("checked")) {
        //チェックした場合
        $("#posData_" + index).prop("disabled", true);
        $("#meisaiName_loadLayerView05_" + index).addClass("display-none");
        $("#loadLayerView06_" + index).addClass("display-none");
        if (aspit.isTablet()) {
            //出力カテゴリコード
            $outputCategoryCodeText = $("#outputCategoryCodeText_loadLayerView05_" + index);
            $outputCategoryCodeText_disabled = $("#outputCategoryCodeText_loadLayerView05_" + index + "_disabled");
            $outputCategoryCodeText.removeClass("number-text");
            $outputCategoryCodeText.addClass("display-none");
            $outputCategoryCodeText_disabled.removeClass("display-none");
            $outputCategoryCodeText_disabled.addClass("number-text_disabled");
            //表示順
            $displayOrderText = $("#displayOrderText_loadLayerView05_" + index);
            $displayOrderText_disabled = $("#displayOrderText_loadLayerView05_" + index + "_disabled");
            $displayOrderText.removeClass("number-text");
            $displayOrderText.addClass("display-none");
            $displayOrderText_disabled.removeClass("display-none");
            $displayOrderText_disabled.addClass("number-text_disabled");
        } else {
            $("#outputCategoryCode_loadLayerView05_" + index).prop("disabled", true);
            $("#displayOrder_loadLayerView05_" + index).attr("disabled", "disabled");
        }
    } else {
        //チェックを外した場合
        $("#posData_" + index).prop("disabled", false);
        $("#meisaiName_loadLayerView05_" + index).removeClass("display-none");
        $("#loadLayerView06_" + index).removeClass("display-none");
        if (aspit.isTablet()) {
            //出力カテゴリコード
            $outputCategoryCodeText = $("#outputCategoryCodeText_loadLayerView05_" + index);
            $outputCategoryCodeText_disabled = $("#outputCategoryCodeText_loadLayerView05_" + index + "_disabled");
            $outputCategoryCodeText.addClass("number-text");
            $outputCategoryCodeText.removeClass("display-none");
            $outputCategoryCodeText_disabled.addClass("display-none");
            $outputCategoryCodeText_disabled.removeClass("number-text_disabled");
            //表示順
            $displayOrderText = $("#displayOrderText_loadLayerView05_" + index);
            $displayOrderText_disabled = $("#displayOrderText_loadLayerView05_" + index + "_disabled");
            $displayOrderText.addClass("number-text");
            $displayOrderText.removeClass("display-none");
            $displayOrderText_disabled.addClass("display-none");
            $displayOrderText_disabled.removeClass("number-text_disabled");
        } else {
            $("#outputCategoryCode_loadLayerView05_" + index).prop("disabled", false);
            $("#displayOrder_loadLayerView05_" + index).prop("disabled", false);
        }
    }
}

/**
 * 削除チェックしたときの処理(出力カテゴリ集計設定画面用)
 *
 *@param vObj 選択変更(checkbox)
 */
function asChangeDelete_loadLayerView06(vObj) {
    asHideMainMessage_loadLayerView06();
    var xGroup = $(vObj).data("group");
    if ($(vObj).prop("checked")) {
        //チェックした場合
        $(".delete_" + xGroup).prop("disabled", true);
    } else {
        //チェックを外した場合
        $(".delete_" + xGroup).prop("disabled", false);
    }
}

/**
 * 配列の重複チェック。
 *
 * @param {array} vArray 配列
 * @return {boolean} true:重複あり、false:重複無し
 */
function afHasDuplicate(vArray) {
    var xSet = new Set(vArray);
    return xSet.size !== vArray.length;
}

/**
 * VIEW03の明細数表示を更新する
 *
 * @param {number} vMeisaiCount 最新の明細数
 */
function asUpdateMeisaiCount(vMeisaiCount) {
    var xIndex = $("#index_loadLayerView04").val();
    var $meisaiCount = $("#meisaiCount_" + xIndex);
    if (vMeisaiCount) {
        $meisaiCount.text(vMeisaiCount + "明細");
    } else {
        $meisaiCount.text("");
    }
}

/**
 * VIEW05の集計明細名称表示を更新する
 *
 * @param {array} vMeisaiGroupNameList 最新の集計明細名称
 */
function asUpdateMeisaiName_loadLayerView05(vMeisaiGroupNameList) {
    var xIndex = $("#index_loadLayerView06").val();
    var $meisaiName = $("#meisaiName_loadLayerView05_" + xIndex);
    $meisaiName.text("");
    for (xIdx = 1; xIdx < Object.keys(vMeisaiGroupNameList).length + 1; xIdx++) {
        $div = $("<div>").text(vMeisaiGroupNameList[xIdx]);
        $meisaiName.append($div);
    }
    $meisaiName.data("count", Object.keys(vMeisaiGroupNameList).length);
}

/**
 * VIEW02の入力設定ボタンを更新する
 *
 * @param {boolean} vExistInputSettings 入力設定の有無
 * @param {string} vTenpoCode 更新した店舗の店舗CD
 */
function asUpdateloadLayerView03Button(vExistInputSettings, vTenpoCode) {
    var $loadLayerView03Button = $("#loadLayerView03_" + vTenpoCode);
    if (vExistInputSettings) {
        $loadLayerView03Button.text("設定有");
    } else {
        $loadLayerView03Button.text("設定無");
    }
}

/**
 * VIEW02の出力設定ボタンを更新する
 *
 * @param {boolean} vExistOutputSettings 出力設定の有無
 * @param {string} vTenpoCode 更新した店舗の店舗CD
 */
function asUpdateloadLayerView05Button(vExistOutputSettings, vTenpoCode) {
    var $loadLayerView05Button = $("#loadLayerView05_" + vTenpoCode);
    if (vExistOutputSettings) {
        $loadLayerView05Button.text("設定有");
    } else {
        $loadLayerView05Button.text("設定無");
    }
}
