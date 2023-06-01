/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_SEARCH_LAYER_KIGYO: false */
/*global URL_LOAD_SEARCH_LAYER_MEISAI_KIGYO: false */
/*global URL_LOAD_SEARCH_LAYER_SHIIRESAKI: false */
/*global URL_LOAD_SEARCH_LAYER_MEISAI_SHIIRESAKI: false */
/*global URL_LOAD_LAYER_DELETE_SETTING: false */
/*global URL_INDEX_REDISPLAY: false */
/*global URL_INSERT_UPDATE: false */
/*global URL_DELETE: false */
/*global kigyo_criteriaForm: false */
/*global shiiresaki_criteriaForm: false */


/**
 * 「食材マスタ削除条件設定」画面用JavaScriptファイル
 *
 * @version  Rev 22.6.1   V2A9-104 食材マスタ自動削除プログラム構築（s-859） by 横尾
 * @version  Rev 23.2.14   V2A9-104 食材マスタ自動削除プログラム構築（s-859） by 川上
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} pageLimit
 * @property {Object} kigyoCode
 * @property {Object} shiiresakiCode
 * @property {Object} setting
 */

// ポップアップウィンドウ

//region 共通定義の上書き関数
//セレクトボックス用のDeferredインタフェース
var isModified_insertForm;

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
            case "commandToggleCriteria":
                //条件表示（コマンドリスト）
                asToggleSearchBlock(true);
                break;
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
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_loadMeisai();
                break;
            case "kigyo_actionSearch":
                //検索ボタン（企業検索レイヤ）
                asOnClickSearchTargetKigyo();
                break;
            case "shiiresaki_actionSearch":
                //検索ボタン（仕入先検索レイヤ）
                asOnClickSearchTargetShiiresaki(null);
                break;
            case "meisai_first":
            case "meisaiUnder_first":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "first");
                break;
            case "meisai_prev":
            case "meisaiUnder_prev":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "prev");
                break;
            case "meisai_next":
            case "meisaiUnder_next":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "next");
                break;
            case "meisai_last":
            case "meisaiUnder_last":
                //ページネーション処理（明細部）
                asStartMeisaiPagination(this, "last");
                break;
            case "kigyo_meisai_first":
                //先頭ページ（企業検索レイヤ）
                asSearchTargetMeisaiKigyo(aspit.getFormData(kigyo_meisaiForm, null, "first"));
                break;
            case "kigyo_meisai_prev":
                //前ページ（企業検索レイヤ）
                asSearchTargetMeisaiKigyo(aspit.getFormData(kigyo_meisaiForm, null, "prev"));
                break;
            case "kigyo_meisai_next":
                //次ページ（企業検索レイヤ）
                asSearchTargetMeisaiKigyo(aspit.getFormData(kigyo_meisaiForm, null, "next"));
                break;
            case "kigyo_meisai_last":
                //最終ページ（企業検索レイヤ）
                asSearchTargetMeisaiKigyo(aspit.getFormData(kigyo_meisaiForm, null, "last"));
                break;
            case "kigyo_actionClearCriteria":
                //クリアボタン（企業検索レイヤ）
                kigyo_criteriaForm.reset();
                break;
            case "shiiresaki_meisai_first":
                //先頭ページ（仕入先検索レイヤ）
                asStartMeisaiShiiresakiPagination(this, "first");
                break;
            case "shiiresaki_meisai_prev":
                //前ページ（仕入先検索レイヤ）
                asStartMeisaiShiiresakiPagination(this, "prev");
                break;
            case "shiiresaki_meisai_next":
                //次ページ（仕入先検索レイヤ）
                asStartMeisaiShiiresakiPagination(this, "next");
                break;
            case "shiiresaki_meisai_last":
                //最終ページ（仕入先検索レイヤ）
                asStartMeisaiShiiresakiPagination(this, "last");
                break;
            case "shiiresaki_actionClearCriteria":
                //クリアボタン（仕入先検索レイヤ）
                shiiresaki_criteriaForm.reset();
                break;
            case "loadLayer_update":
                //削除条件設定レイヤ　更新
                asOnClickUpdateData();
                break;
            case "loadLayer_delete":
                //削除条件設定レイヤ　削除
                asOnClickDeleteData();
                break;

        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * 検索フォームイベント割り当て
     */

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#meisai_page, #meisai_limit", function () {
        /*明細上部から明細下部へセレクトボックスの値を同期*/
        $("#meisaiUnder_page").val($("#meisai_page").val());
        $("#meisaiUnder_limit").val($("#meisai_limit").val());
        /*遷移開始*/
        asStartMeisaiPagination(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>の変更イベント(明細下部)
    $(document).on("change", "#meisaiUnder_page, #meisaiUnder_limit", function () {
        /*明細下部から明細上部へセレクトボックスの値を同期*/
        $("#meisai_page").val($("#meisaiUnder_page").val());
        $("#meisai_limit").val($("#meisaiUnder_limit").val());
        /*遷移開始*/
        asStartMeisaiPagination(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#meisai_page, #meisai_limit, #meisaiUnder_page, #meisaiUnder_limit", function () {
        this.prevValue = this.value;
    });

    /*--------------------
     * 企業検索レイヤイベント割り当て
     */
    //企業検索レイヤ表示
    $(document).on("click", "#kigyoLabel", function () {
        aspit.openSearchLayerSpecial(1, URL_LOAD_SEARCH_LAYER_KIGYO, "#kigyoSelectBox");
    });
    //企業検索レイヤのリンク押下時処理
    var $selectbox = $("#kigyoSelectBox");
    $(document).on("click", "#searchTarget_meisaiContainer span.link-text", function () {
        var xValue = $(this).parent().parent().find("input.record-value").val();
        $selectbox.val(xValue).trigger("change");
        aspit.closeLayer(1);
    });
    //企業セレクトの変更イベント
    $(document).on("change", "#kigyoSelectBox", function () {
        var xMergeData = [{"name": "shiiresakiFlg", "value": 1}];
        asChangeShiiresaki(aspit.getFormData(searchForm, xMergeData, null));
    });
    //明細部：ページ指定<select>の変更イベント(明細下部) 企業検索レイヤ
    $(document).on("change", "#kigyo_meisai_page", function () {
        /*遷移開始*/
        asSearchTargetMeisaiKigyo(aspit.getFormData(kigyo_meisaiForm, null, this.name));
    });

    /*--------------------
    * 仕入先検索レイヤイベント割り当て
    */
    //仕入先検索レイヤ表示
    $(document).on("click", "#shiiresakiLabel", function () {
        aspit.openSearchLayerSpecial(1, URL_LOAD_SEARCH_LAYER_SHIIRESAKI, "#shiiresakiSelectBox");
    });
    //仕入検索レイヤのチェックボックス選択時処理
    var $checkbox = $("#shiiresakiSelectBox");
    $(document).on("change", "#searchTarget_meisaiContainer input.checkbox", function () {
        var xValue = [];
        $("#searchTarget_meisaiContainer input.checkbox").filter(":checked").each(function () {
            xValue.push($(this).parent().parent().find("input.record-value").val());
        });
        $checkbox.val(xValue).trigger("change");
    });
    //明細リンク押下時処理
    $(document).on("click", ".link-text-setting-layer", function () {
        //仕入先CD取得
        var str = $(this).parent().parent().find("input.record-value").val();
        var xValue = str.split(",");
        asOnClick_loadLayerDeleteSetting(xValue);
    });
    //明細部：ページ指定<select>の変更イベント(明細下部)
    $(document).on("change", "#shiiresaki_meisai_page", function () {
        /*遷移開始*/
        asStartMeisaiShiiresakiPagination(this, this.name);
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
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    $("#setting-" + aspit.loadCookie("setting", 2)).prop("checked", true);

    var xMergeData = [{"name": "shiiresakiFlg", "value": 1}];
    asChangeShiiresaki(aspit.getFormData(searchForm, xMergeData, null));

    $("#shiiresakiSelectBox").val(0).trigger("change");

    //表示制御
    asToggleSearchBlock(true);

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandOpenWindowTmfm21,#commandDummy").removeClass("display-none");
    }

    //セレクトボックス初期化処理
    aspit.closeLoadingWait();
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

/**
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock(vFlg) {
    aspit.toggleSearchBlock(vFlg);
}

/**
 * 明細部のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartMeisaiPagination(vObj, vPaginatorName) {

    var xMergeData = [{"name": "shiiresakiFlg", "value": 0}];
    //検索実行
    as_loadMeisai(aspit.getFormData(meisaiForm, xMergeData, vPaginatorName));
}

/**
 * 明細部のページネーション開始処理(仕入先検索レイヤー)。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartMeisaiShiiresakiPagination(vObj, vPaginatorName) {

    var xMergeData = [{"name": "codeFrom", "value": $("#codeFrom_shiiresaki").val()}];
    xMergeData.push({"name": "codeTo", "value": $("#codeTo_shiiresaki").val()});
    xMergeData.push({"name": "name", "value": $("#name_shiiresaki").val()});
    xMergeData.push({"name": "pageLimit", "value": $("#pageLimit_shiiresaki").val()});
    xMergeData.push({"name": "kigyoSelectBox", "value": $("#kigyoSelectBox").val()});
    xMergeData.push({"name": "shiiresakiSelectBox[]", "value": $("#shiiresakiSelectBox").val()});
    //検索実行
    asSearchTargetMeisaiShiiresaki(aspit.getFormData(shiiresaki_meisaiForm, xMergeData, vPaginatorName));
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

    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("setting", $("input[name=setting]:checked").val());

    //検索実行
    var xMergeData = [{"name": "shiiresakiFlg", "value": 0}];
    as_loadMeisai(aspit.getFormData(searchForm, xMergeData, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    var $shiiresaki = $("#shiiresakiSelectBox");
    //仕入先名必須チェック
    if (!aspit.validateSelected($shiiresaki, "仕入先", [])) {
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
    var showMeisaiFlag; //明細表示フラグ
    switch ($("#resultCode_loadMeisai").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            showMeisaiFlag = true;
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            showMeisaiFlag = false;
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            showMeisaiFlag = false;
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            showMeisaiFlag = false;
            break;
    }
    $("#showMeisaiFlag").val(showMeisaiFlag);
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


/**
 * 検索ボタン（企業検索レイヤ）押下時処理。
 */
function asOnClickSearchTargetKigyo() {
    //入力検索条件を検証する
    if (!afValidateSearchTarget(kigyo_criteriaForm)) {
        return;
    }
    asSearchTargetMeisaiKigyo(aspit.getFormData(kigyo_criteriaForm, null, null));
}

/**
 * 検索ボタン（仕入先検索レイヤ）押下時処理。
 */
function asOnClickSearchTargetShiiresaki(vObj, vPaginatorName) {

    //入力検索条件を検証する
    if (!afValidateSearchTarget(shiiresaki_criteriaForm)) {
        return;
    }
    var xMergeData = [{"name": "codeFrom", "value": $("#codeFrom_shiiresaki").val()}];
    xMergeData.push({"name": "codeTo", "value": $("#codeTo_shiiresaki").val()});
    xMergeData.push({"name": "name", "value": $("#name_shiiresaki").val()});
    xMergeData.push({"name": "pageLimit", "value": $("#pageLimit_shiiresaki").val()});
    asSearchTargetMeisaiShiiresaki(aspit.getFormData(searchForm, xMergeData, vPaginatorName));
}

/**
 * 入力検索条件（オリジナルの検索レイヤ）を検証する。
 * @param {string} vFormName フォーム名称
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateSearchTarget(vFormName) {
    //コード：半角変換・コードチェック(最大8桁)・大小比較チェック
    var $codeFrom = $(vFormName.codeFrom);
    var $codeTo = $(vFormName.codeTo);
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
    var $name = $(vFormName.name);
    if (!aspit.validateMaxLength($name, "名称", 30)) {
        return false;
    }
    //OK
    return true;
}

/**
 * 検索ボタン（企業検索レイヤ）押下時処理（入力条件検証済）。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asSearchTargetMeisaiKigyo(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細部をクリア
    $("#searchTarget_meisaiContainer").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#searchTarget_meisaiContainer"
        , name: "asSearchTargetMeisaiKigyo"
        , url: URL_LOAD_SEARCH_LAYER_MEISAI_KIGYO
        , data: vData
        , success: function () {
            //明細表示＆縦位置調整
            var $xLayerContainer = $("#layerLevel1Container");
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
}

/**
 * 検索ボタン（仕入先検索レイヤ）押下時処理（入力条件検証済）。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asSearchTargetMeisaiShiiresaki(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細部をクリア
    $("#searchTarget_meisaiContainer").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#searchTarget_meisaiContainer"
        , name: "asSearchTargetMeisaiShiiresaki"
        , url: URL_LOAD_SEARCH_LAYER_MEISAI_SHIIRESAKI
        , data: vData
        , success: function () {
            //明細表示＆縦位置調整
            var $xLayerContainer = $("#layerLevel1Container");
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
}


/**
 * 削除条件設定レイヤー表示
 *
 */
function asOnClick_loadLayerDeleteSetting(vValue) {
    //一番上にスクロールさせる
    aspit.scrollTop();

    var xMergeData = [];
    xMergeData.push({"name": "kigyoCode", "value": vValue[0]});
    xMergeData.push({"name": "kigyoName", "value": vValue[1]});
    xMergeData.push({"name": "shiiresakiCode", "value": vValue[2]});
    xMergeData.push({"name": "shiiresakiName", "value": vValue[3]});
    xMergeData.push({"name": "deletePlanMonthCountUsableDateTo", "value": vValue[4]});
    xMergeData.push({"name": "deletePlanMonthCountLastUpdateDate", "value": vValue[5]});
    xMergeData.push({"name": "deleteReprieveMonthCount", "value": vValue[6]});

    var vData = aspit.getFormData(null, xMergeData, null);

    //レイヤ表示
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asOnClick_loadLayerDeleteSetting"
        , url: URL_LOAD_LAYER_DELETE_SETTING
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 更新ボタン押下時処理。
 *
 */
function asOnClickUpdateData() {
    //入力値を検証する
    if (!afValidate_loadLayerUpdate()) {
        return;
    }

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    //編集ﾌﾗｸﾞ false
    isModified_insertForm = false;

    var xKigyoCode = $("#layerFormDeleteSetting_kigyoCode").val();
    var xShiiresakiCode = $("#layerFormDeleteSetting_shiiresakiCode").val();
    var xMergeData = [];
    xMergeData.push({"name": "kigyoCode", "value": xKigyoCode}, {"name": "shiiresakiCode", "value": xShiiresakiCode});
    var xUpdateData = aspit.getFormData(layerFormDeleteSetting, xMergeData, null);

    asUpdateData(xUpdateData);
}

/**
 * 入力(削除条件設定レイヤ)を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadLayerUpdate() {
    //削除期間必須チェック
    var $deletePlanMonthCountUsableDateTo = $("#deletePlanMonthCountUsableDateTo");
    if ($deletePlanMonthCountUsableDateTo.val() === "0" && $("#deletePlanMonthCountLastUpdateDate").val() === "0") {
        alert("削除期間（取扱終了日）、削除期間（最終更新日）いずれかの設定を行ってください。");
        aspit.setFocus($deletePlanMonthCountUsableDateTo);
        return false;
    }
    //チェックOK
    return true;
}


/**
 * 削除ボタン押下時処理。
 *
 */
function asOnClickDeleteData() {

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }

    //編集ﾌﾗｸﾞ false
    isModified_insertForm = false;

    var xKigyoCode = $("#layerFormDeleteSetting_kigyoCode").val();
    var xShiiresakiCode = $("#layerFormDeleteSetting_shiiresakiCode").val();
    var xMergeData = [];
    xMergeData.push({"name": "kigyoCode", "value": xKigyoCode}, {"name": "shiiresakiCode", "value": xShiiresakiCode});
    var xUpdateData = aspit.getFormData(layerFormDeleteSetting, xMergeData, null);

    asDeleteData(xUpdateData);
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asUpdateData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateData"
        , url: URL_INSERT_UPDATE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage === "") {
                asStartMeisaiPagination(this, "page");
                asShowMainMessage_messageText_loadLayerDeleteSettingControl(getAspitMessage(CODE_UPDATE_SUCCESSFUL));
            } else {
                asShowMainMessage_messageText_loadLayerDeleteSettingControl(json.resultMessage);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_messageText_loadLayerDeleteSettingControl(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asDeleteData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    asHideMainMessage();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asDeleteData"
        , url: URL_DELETE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            if (json.resultMessage === "") {
                asStartMeisaiPagination(this, "page");
                asShowMainMessage_messageText_loadLayerDeleteSettingControl(getAspitMessage(CODE_DELETE_SUCCESSFUL));
            } else {
                asShowMainMessage_messageText_loadLayerDeleteSettingControl(json.resultMessage);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_messageText_loadLayerDeleteSettingControl(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 企業変更時、仕入先再表示。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asChangeShiiresaki(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asChangeShiiresaki"
        , url: URL_INDEX_REDISPLAY
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {array} targetShiiresakiList

             */
            $("#shiiresakiSelectBox option").remove();

            for (var key in json.targetShiiresakiList) {
                var plist = $("<option>").html(json.targetShiiresakiList[key]).val(key);
                $("#shiiresakiSelectBox").append(plist);
            }
            $("#shiiresakiSelectBox option[value='0']").prop("selected", true);

        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage_messageText_loadLayerDeleteSettingControl(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            aspit.closeLoadingWait();
        }
    });
}


/**
 * メッセージ表示ブロックに指定メッセージを表示する(削除条件設定レイヤ用)。
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage_messageText_loadLayerDeleteSettingControl(vMessage) {
    $("#messageText_loadLayerDeleteSettingControl").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerDeleteSettingControl").removeClass("display-none");
    $("#layerFormDeleteSetting").addClass("display-none");
}

//endregion
