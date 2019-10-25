/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global layerForm_loadLayerProgramSetting: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_LAYER_PROGRAM_SETTING: false */
/*global URL_UPDATE_PASSWORD: false */
/*global URL_UPDATE_PROGRAM_SETTING: false */

/**
 * 「セキュリティ設定（画面使用権限管理）」画面用JavaScriptファイル
 *
 * @version Rev 19.3.20  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 */

//編集フラグ
var isModified_meisaiForm;
var isModified_loadLayerProgramSetting;
//セレクトボックス用のDeferredインタフェース
var dfd_kigyo;
var dfd_tenpo;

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
                asOnClick_updatePassword();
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
            case "actionUpdate":
                //一時保存（機能設定レイヤ）
                asOnClick_updateProgramSetting(aspit.getFormData(layerForm_loadLayerProgramSetting, null, null), this.id);
                break;
            case "actionDelete":
                //削除（機能設定レイヤ）
                var keyInfo = $("#layerForm_loadLayerProgramSetting").find(".key-info").toArray();
                asOnClick_updateProgramSetting(aspit.getFormData(null, keyInfo, null), this.id);
                break;
            default:
                if ($(this).hasClass("action-setting")) {
                    //設定（明細部）
                    var programSettingInfo = $(this).find(".program-setting-info").toArray();
                    asOnClick_loadLayerProgramSetting(programSettingInfo);
                }
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    var $kigyo = $("#kigyo");
    //企業セレクト用
    if ($kigyo.length) {
        var kigyoCriteriaFactory = function () {
            return {};
        };
        dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, null, false, []);
    } else {
        dfd_kigyo = aspit.createDummyDeferred();
    }
    //店舗セレクト用
    var tenpoCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        return {
            "kigyoCode": kigyoCode,
            "tenpoKubun": TENPO_KUBUN
        };
    };
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, null, false, [{
        value: "0",
        text: "全ての店舗"
    }]);

    /*--------------------
     * セレクトボックス連動設定
     */
    if ($kigyo.length) {
        //企業セレクトの変更イベント
        $(document).on("change", "#kigyo", function () {
            dfd_tenpo();
        });
    }

    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "pkey", "name", tenpoCriteriaFactory);

    /*--------------------
     * 検索フォームイベント割り当て
     */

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
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#detailArea_loadMeisai input, #detailArea_loadMeisai select", function () {
        isModified_meisaiForm = true;
    });

    /*--------------------
     * 機能設定レイヤイベント割り当て
     */
    //機能設定レイヤフォーム：編集フラグの有効可
    $(document).on("change", "#layerForm_loadLayerProgramSetting input, #layerForm_loadLayerProgramSetting select", function () {
        isModified_loadLayerProgramSetting = true;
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
    $("#pageLimit").val(aspit.loadCookie("pageLimit", 10));
    $("#existsfilter-password-" + aspit.loadCookie("existsFilter_Password", 9)).prop("checked", true);
    $("#existsfilter-program-" + aspit.loadCookie("existsFilter_Program", 9)).prop("checked", true);
    //表示制御
    asToggleSearchBlock(true);
    //セレクトボックス全部クリア
    $("#kigyo, #tenpo").empty();
    //セレクトボックス初期化処理
    if (FC_MODE === 1 || FC_MODE === 2) {
        //企業初期化
        //->店舗初期化
        //->処理待ち画像非表示化
        dfd_kigyo()
            .then(function () {
                dfd_tenpo();
            })
            .fail(function () {
                asShowCriticalErrorMessage(CODE_DB_ERROR);
            })
            .always(function () {
                aspit.closeLoadingWait();
            });
    } else {
        //店舗初期化
        //->処理待ち画像非表示化
        dfd_tenpo()
            .fail(function () {
                asShowCriticalErrorMessage(CODE_DB_ERROR);
            })
            .always(function () {
                aspit.closeLoadingWait();
            });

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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "セキュリティ設定"))) {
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
    if (isModified_loadLayerProgramSetting) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "セキュリティ設定"))) {
            return false;
        }
    }
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数

/**
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock(vFlg) {
    if (aspit.isSmartphone()) {
        $("#criteriaArea, #requestAdditionContainer").toggle(vFlg);
        $("#commandToggleCriteria").toggleClass("display-none", vFlg);
        if (vFlg) {
            aspit.scrollTop();
        }
    } else {
        aspit.toggleSearchBlock(vFlg);
    }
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

//region loadMeisai用の関数

/**
 * 検索実行ボタン押下時処理。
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

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("existsFilter_Password", $("input[name=existsFilter_Password]:checked").val());
    aspit.saveCookie("existsFilter_Program", $("input[name=existsFilter_Program]:checked").val());

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //店舗セレクトチェック
    var $tenpo = $("#tenpo");
    if ($tenpo.length && !$tenpo.val()) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "店舗"));
        $tenpo.focus();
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
    var xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidate_updatePassword()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
        }
        return;
    }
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
    $("#commandUpdate").addClass("display-none");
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
            //コマンドボタンを表示
            $("#commandUpdate").removeClass("display-none");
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

//region loadLayerProgramSetting用の関数

/**
 * 設定ボタン押下時処理。
 *
 * @param vData
 */
function asOnClick_loadLayerProgramSetting(vData) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    //機能設定レイヤ表示
    as_loadLayerProgramSetting(aspit.getFormData(null, vData, null));
}

/**
 * 機能設定レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerProgramSetting(vData) {
    isModified_loadLayerProgramSetting = false;
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    asHideProgramSettingLayerMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerProgramSetting"
        , url: URL_LOAD_LAYER_PROGRAM_SETTING
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
            switch ($("#resultCode_loadLayerProgramSetting").val() - 0) {
                case CODE_SUCCESSFUL:
                    break;
                case CODE_NO_RECORD:
                    asShowProgramSettingLayerMessage(getAspitMessage(CODE_NO_RECORD));
                    break;
                case CODE_SQL_TIMEOUT:
                    asShowProgramSettingLayerMessage(getAspitMessage(CODE_SQL_TIMEOUT));
                    break;
                default: //CODE_DB_ERROR
                    asShowProgramSettingLayerMessage(getAspitMessage(CODE_DB_ERROR));
                    break;
            }
        }
        , error: function () {
            //Ajaxエラー
            asShowProgramSettingLayerMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region updatePassword用の関数

/**
 * 更新ボタン押下時処理。
 */
function asOnClick_updatePassword() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    //入力内容を検証する
    if (!afValidate_updatePassword()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;
    //更新実行
    as_updatePassword(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updatePassword() {
    var message = "パスワードには半角20文字以内で入力してください";
    for (var xIdx = 0; xIdx < $("#detailCount").val() - 0; xIdx++) {
        var $password = $("#password_" + xIdx);
        //パスワード：半角チェック
        if (!aspit.isValidHankaku($password.val())) {
            alert(message);
            aspit.setFocus($password);
            return false;
        }
        //パスワード：最大長チェック
        if (!aspit.isValidMaxLength($password.val(), 20)) {
            alert(message);
            aspit.setFocus($password);
            return false;
        }
    }
    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updatePassword(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdate").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updatePassword"
        , url: URL_UPDATE_PASSWORD
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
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

//region updateProgramSetting用の関数

/**
 * 一時保存・削除ボタン押下時処理。
 *
 * @param vData
 * @param vShoriMode
 */
function asOnClick_updateProgramSetting(vData, vShoriMode) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    if (vShoriMode === "actionUpdate") {
        //入力内容を検証する
        if (!afValidate_updateProgramSetting()) {
            return;
        }
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_loadLayerProgramSetting = false;
    //更新実行
    as_updateProgramSetting(vData);
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateProgramSetting() {
    //選択機能：必須チェック
    if ($("#detailTable_loadLayerProgramSetting").find("input[type='checkbox']:checked").size() === 0) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "機能"));
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateProgramSetting(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    asHideProgramSettingLayerMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateProgramSetting"
        , url: URL_UPDATE_PROGRAM_SETTING
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowProgramSettingLayerMessage(json.resultMessage);
            $("#detailArea_loadLayerProgramSetting").hide();
            $("#actionArea").hide();
            //明細部の機能設定を書き換える
            $("#programSetting_" + json["key"]).text(json["status"]);
            isModified_meisaiForm = true;
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowProgramSettingLayerMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowProgramSettingLayerMessage(vMessage) {
    $("#messageText_loadLayerProgramSetting").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerProgramSetting").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 */
function asHideProgramSettingLayerMessage() {
    $("#messageText_loadLayerProgramSetting").empty();
    $("#messageContainer_loadLayerProgramSetting").addClass("display-none");
}

//endregion