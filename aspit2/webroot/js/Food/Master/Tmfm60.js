/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global scrollForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_MEISAI_FOR_APPEND: false */
/*global URL_UPDATE_RECORDS: false */
/*global URL_LOAD_LAYER_INSERT: false */
/*global URL_INSERT_RECORD: false */
/*global layerForm_loadLayerInsert: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。

/**
 * 「仕入先ユーザ情報」画面用JavaScriptファイル
 *
 * @version  Rev 23.11.20 V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 新規作成 by 山下
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} pageLimit
 * @property {Object} userIdFrom
 * @property {Object} userIdTo
 * @property {Object} userIdMethod
 *
 *
 * 〇明細フォームの要素定義
 * @typedef {Object} meisaiForm
 * @property {Object} existCheckFlag
 *
 */

//DateObj
//編集フラグ
let isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
var dfd_eigyosho;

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
            case "commandLoadLayerInsert":
                //レイヤ表示（コマンドリスト）
                asOnClick_loadLayerInsert_1();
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
            case "actionUseStart":
                //利用開始（明細部）
                asOnClick_updateRecords(true);
                break;
            case "actionUseStop":
                //利用停止（明細部）
                asOnClick_updateRecords(false);
                break;
        }
        window.setTimeout(() => {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * TODO: 動作確認のためのダミーボタン用・後で消してください
     */
    $("#dummy_loadMeisai").click(function () {
        asOnClick_loadMeisai();
    });
    $("#dummy_loadLayerInsert").click(function () {
        asOnClick_loadLayerInsert_1();
    });
    $(document).on("click", "#actionInsert_loadLayerInsert", function () {
        const isUpdate = $(this).data("isUpdate");
        asOnClick_insertRecord(isUpdate);
    });

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //営業所セレクト
    const eigyoshoCriteriaFactory = () => {
        return {
            "appendZeroValue": "1",
            "zeroValueText": "営業所なし"
        };
    };
    dfd_eigyosho = aspit.createSelectboxDeferred("eigyosho", "#eigyosho", "code", "name", eigyoshoCriteriaFactory, "0");


    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：会員様コード・指定方法
    $(document).on("change", "#searchForm input[name=userIdMethod]", asChangeUserIdMethod);
    //検索フォーム：パスワード日数・指定方法
    $(document).on("change", "#layerForm_loadLayerInsert input[name=passDayMethod]", asChangePassDayMethod);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：会員様コード・ユーザ名押下時
    $(document).on("click", "#detailTable_loadMeisai .link-text", function () {
        const userId = $(this).data("userId");
        asOnClick_loadLayerInsert_2(userId);
    });
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", function () {
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit", function () {
        this.prevValue = this.value;
    });
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", () => {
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
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    //表示制御
    asToggleSearchBlock(true);

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandLoadLayerInsert,#commandDummy").removeClass("display-none");
    }
    aspit.closeLoadingWait();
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "仕入先ユーザ情報"))) {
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

//region index用の関数（検索条件画面）

/**
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock(vFlg) {
    aspit.toggleSearchBlock(vFlg);
}

/**
 * 会員様コード・指定方法の変更時処理。
 */
function asChangeUserIdMethod() {
    const $IdMethod = $("input[name='userIdMethod']:checked");
    const $IdTo = $("input[name='userIdTo");
    switch ($IdMethod.val()) {
        case "1":
            //値指定
            $IdTo.prop("disabled", true);
            break;
        case "4":
            //範囲指定
            $IdTo.prop("disabled", false);
            break;
    }
    aspit.toggleSearchBlock(vFlg);
}

/**
 * パスワード日数・指定方法の変更時処理。
 */
function asChangePassDayMethod() {
    const $passDayMethod = $("input[name='passDayMethod']:checked");
    const $passDay = $("input[name='passDay");
    switch ($passDayMethod.val()) {
        case "1":
            //無期限
            $passDay.prop("disabled", true);
            break;
        case "2":
            //有効期限設定
            $passDay.prop("disabled", false);
            break;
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

//region loadMeisai用の関数（ユーザ明細画面）

//同時実行抑止のための、明細追加可否フラグ
let appendable_loadMeisai = false;

/**
 * loadMeisaiボタン押下時処理。
 */
function asOnClick_loadMeisai() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_loadMeisai() の実行順は設計に合わせて変更してもよい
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

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //会員様CD：数値チェック(8,0)
    var $userIdFrom = $("#userIdFrom");
    var $userIdTo = $("#userIdTo");
    if (!aspit.validateMaxLength($userIdFrom, "会員様コード(From)", 8)) {
        return false;
    }
    if ($(searchForm.userIdMethod).filter(":checked").val() === "4") {
        //範囲指定
        if (!aspit.validateMaxLength($userIdTo, "会員様コード(To)", 8)) {
            return false;
        }
        //会員様CD：大小比較チェック
        if (!aspit.validateCompareNumeric($userIdFrom, $userIdTo, "会員様コード")) {
            return false;
        }
    }
    //ユーザ名：最大長チェック
    if (!aspit.validateMaxLength($("#UserName"), "ユーザ名", 225)) {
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
    $("#commandUpdateRecords").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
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
            //明細Divを表示
            $("#resultContainer").show();
            //スマートフォン用の明細追加可否フラグを立てる
            appendable_loadMeisai = true;
            //コマンドボタンを表示
            $("#commandUpdateRecords").removeClass("display-none");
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

/**
 * loadMeisai用の明細データの追加処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisai_forAppend(vData) {
    const $loadingWait = $("#loadingWait_loadMeisai");
    const $endBlock = $("#endBlock_loadMeisai");
    //明細部処理待ち画像表示
    $loadingWait.removeClass("display-none");
    //Ajax呼び出し
    aspit.ajaxHtml({
        name: "as_loadMeisai_forAppend", url: URL_LOAD_MEISAI_FOR_APPEND, data: vData, success: responseHtml => {
            const $temp = $("<div>").append(responseHtml);
            const resultCode = $temp.find(".resultCode").val() - 0;
            const page = $temp.find(".page").val() - 0;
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
        }, error: () => {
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
    const message = getAspitMessage(code);
    asShowMainMessage(message);
    asToggleSearchBlock(false);
}

//endregion

//region updateRecords用の関数（ユーザの利用可否切り替え更新処理）

/**
 * updateRecordsボタン押下時処理。
 *
 * @param    isStart {boolean} true：利用開始の場合、false：利用停止の場合
 */
function asOnClick_updateRecords(vIsStart) {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_updateRecords() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateRecords(vIsStart)) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    const xMergeData = [{"name": "isStart", "value": vIsStart}];
    as_updateRecords(aspit.getFormData(meisaiForm, xMergeData, null));
}

/**
 * 更新対象データを検証する。
 *
 * @param    isStart {boolean} true：利用開始の場合、false：利用停止の場合
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateRecords(vIsStart) {
    let xCheckExist = $(meisaiForm).find("input.check:checked").length > 0;
    let xHideExist = !!$(meisaiForm.existCheckFlag).val();
    if (!(xHideExist || xCheckExist)) {
        alert("ユーザが選択されていません。");
        return false;
    }

    // 更新確認
    const xActionName = vIsStart ? "利用開始処理" : "利用停止処理";
    if (!confirm(`選択ユーザがあります。${xActionName}を行いますか。`)) {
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
function as_updateRecords(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateRecords").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateRecords", url: URL_UPDATE_RECORDS, data: vData, success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    asShowMainMessage(json.resultMessage);
                    as_loadMeisai(aspit.getFormData(searchForm, null, null));
                    break;
            }
        }, error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: () => { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadLayerInsert_1用の関数（登録用レイヤ）

/**
 * loadLayerInsert_1ボタン押下時処理(新規登録コマンド押下)。
 */
function asOnClick_loadLayerInsert_1() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_loadLayerInsert(aspit.getFormData(null, null, null));
}

//endregion

//region loadLayerInsert_2用の関数（更新用レイヤ）

/**
 * loadLayerInsert_2ボタン押下時処理(リンクを押下)。
 */
function asOnClick_loadLayerInsert_2(userId) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    const xMergeData = [{"name": "userId", "value": userId}];
    as_loadLayerInsert(aspit.getFormData(meisaiForm, xMergeData));
}

//endregion

/**
 * レイヤフォーム入力データを検証する。
 *
 * @param {boolean}  isUpdate  true:更新処理、false:登録処理
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadLayerInsert(isUpdate) {
    let $obj;
    if (!isUpdate) {
        //会員様コード：コードチェック(最大8桁)
        $obj = $("#userId_loadLayerInsert");
        //会員様コード：シングルクォート「'」、ダブルクォート「"」を除去
        $obj.val(aspit.removeQuote($obj.val()));
        if (!aspit.validateNotEmpty($obj, "会員様コード")) {
            return false;
        }
        if (!aspit.validateMaxLength($obj, "会員様コード", 8)) {
            return false;
        }
        //パスワード：最小最大長チェック(6~8桁)
        $obj = $("#password_loadLayerInsert");
        if (!aspit.validateHankaku($obj, "パスワード", 8)) {
            return false;
        }
        if (aspit.getStringCount($obj.val()) < 6) {
            alert("パスワードには半角6文字以上で入力してください");
            aspit.setFocus($obj);
            return false;
        }

        if ($("#validateNumericCode1_loadLayerInsert") == "2") {
            //パスワード日数：最大長チェック(最大3桁)
            $obj = $("#pass-day_loadLayerInsert");
            if (!aspit.validateNotEmpty($obj, "パスワード日数")) {
                return false;
            }
            if (!aspit.validateNumeric($obj, "パスワード日数", 3)) {
                return false;
            }
        }
    }

    //ユーザ名：コードチェック(最大225桁)
    $obj = $("#username_loadLayerInsert");
    //会員様コード：シングルクォート「'」、ダブルクォート「"」を除去
    $obj.val(aspit.removeQuote($obj.val()));
    if (!aspit.validateMaxLength($obj, "ユーザ名", 225)) {
        return false;
    }

    //E_mail：メールアドレス文字列チェック
    $obj = $("#e_mail_loadLayerInsert");
    if ($obj.length > 0) {
        if (!aspit.validateMailAddress($obj)) {
            return false;
        }
        if (!aspit.validateMaxLength($obj, "E_mail", 50)) {
            return false;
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
function as_loadLayerInsert(vData) {
    //TODO: 以下はレイヤレベル１の場合
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container", name: "as_loadLayerInsert", url: URL_LOAD_LAYER_INSERT, data: vData, success: () => {
            const resultCode = +$("#resultCode_loadLayerInsert").val();
            if (resultCode === CODE_SUCCESSFUL) {
                dfd_eigyosho();
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);
            } else {
                asShowMainMessage(getAspitMessage(resultCode));
            }
        }, error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region insertRecord用の関数（ユーザの登録/更新処理）

/**
 * insertRecordボタン押下時処理。
 *
 * @param {boolean}  isUpdate  true:更新処理、false:登録処理
 */
function asOnClick_insertRecord(isUpdate) {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_insertRecord() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!afValidate_insertRecord(isUpdate)) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_INSERT))) {
        return;
    }
    isModified_meisaiForm = false;

    //登録更新実行
    const xMergeData = [{"name": "isUpdate", "value": isUpdate}];
    as_insertRecord(aspit.getFormData(layerForm_loadLayerInsert, xMergeData, null));
}

/**
 * 登録更新対象データを検証する。
 *
 * @param {boolean}  isUpdate  true:更新処理、false:登録処理
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_insertRecord(isUpdate) {
    if (!afValidate_loadLayerInsert(isUpdate)) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 登録実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_insertRecord(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_insertRecord", url: URL_INSERT_RECORD, data: vData, success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    asShowMainMessage(json.resultMessage);
                    aspit.closeLayer(xLayerLevel);
                    as_loadMeisai(aspit.getFormData(searchForm, null, null));
                    break;
            }
        }, error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: () => { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
