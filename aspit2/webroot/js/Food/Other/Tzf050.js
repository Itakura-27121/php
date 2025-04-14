/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_KICK_EXE_DOWNLOAD: false */
/*global URL_WAIT_DOWNLOAD: false */
/*global URL_LOAD_LAYER_DOWNLOAD: false */
/*global URL_UPDATE_CHECK_ALL: false */
/*global downloadFileForm: false */

/**
 * 「ASPIT使用状況測定データダウンロード」画面用JavaScriptファイル
 *
 * @version  Rev 24.10.8  V2A9-1052 ASPIT使用状況測定データのダウンロード機能 (s-1331) 新規作成 by 横尾
 * @version  Rev 24.03.10 V2A9-1052 ASPIT使用状況測定データのダウンロード機能 (s-1331) リリース後修正 by 廣瀬
 * @version  Rev 25.4.8 V2A9-1052 ASPIT使用状況測定データのダウンロード機能 (s-1331) リリース後修正 by 高柳
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} kigyoCode
 * @property {Object} kigyoName
 * @property {Object} kigyoCodeList
 * @property {Object} kigyoCodeMethod
 * @property {Object} pageLimit
 */

//DateObj
//編集フラグ
let isModified_meisaiForm;
//表示中明細以外の出力選択数
let hideOutputCount = 0;
//セレクトボックス用のDeferredインタフェース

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
            case "commandKickExeDownload":
                //ダウンロード（コマンドリスト）
                asOnClick_kickExeDownload();
                break;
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
            case "loadMeisai_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.output").prop("checked", true);
                break;
            case "loadMeisai_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.output").prop("checked", false);
                break;
            case "all_toggleOn":
                //全選択（明細部）
                as_updateCheckAll(true);
                break;
            case "all_toggleOff":
                //全選択解除（明細部）
                as_updateCheckAll(false);
                break;
            case "allOutputTarget_toggleOn":
                //全選択（明細ヘッダ部）
                $(meisaiForm).find("input.outputTarget").prop("checked", true);
                break;
            case "allOutputTarget_toggleOff":
                //全選択解除（明細ヘッダ部）
                $(meisaiForm).find("input.outputTarget").prop("checked", false);
                break;
        }
        window.setTimeout(() => {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=kigyoCodeMethod]", asChangeKigyoCodeMethod);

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
    $(document).on("change", "#meisaiForm input", () => {
        isModified_meisaiForm = true;
    });

    /*--------------------
     * ダウンロードレイヤイベント割り当て
     */
    $(document).on("click", "#detailTable_loadLayerDownload .download-file", function () {
        downloadFile(this);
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
    asChangeKigyoCodeMethod();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandLoadLayerDownload,#commandDummy").removeClass("display-none");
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "ASPIT使用状況測定データダウンロード"))) {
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
 * コード・指定方法の変更時処理。
 */
function asChangeKigyoCodeMethod() {
    const $kigyoCodeRangeArea = $("#kigyoCodeRangeArea");
    const $kigyoCodeListArea = $("#kigyoCodeListArea");
    switch ($(searchForm.kigyoCodeMethod).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.kigyoCode).prop("disabled", false);
            $(searchForm.kigyoCodeList).prop("disabled", true);
            $kigyoCodeListArea.hide();
            $kigyoCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.kigyoCode).prop("disabled", true);
            $(searchForm.kigyoCodeList).prop("disabled", false);
            $kigyoCodeRangeArea.hide();
            $kigyoCodeListArea.show();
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
    hideOutputCount = 0;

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
    //コード：コードチェック(最大8桁)・大小比較チェック
    const kigyoCodeMethod = $(searchForm.kigyoCodeMethod).filter(":checked").val();
    const $kigyoCode = $(searchForm.kigyoCode);
    const $kigyoCodeList = $(searchForm.kigyoCodeList);
    switch (kigyoCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($kigyoCode, "企業コード", 8)) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            const kigyoCodeList = aspit.zenkakuToHankaku($kigyoCodeList.val());
            let xArray = kigyoCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/).filter(str => (str > ""));
            $kigyoCodeList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (let xIdx = 0; xIdx < xArray.length; xIdx++) {
                const xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "企業コード"));
                        aspit.setFocus($kigyoCodeList);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, "企業コード", 1));
                        aspit.setFocus($kigyoCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 8)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "企業コード", "半角8文字"));
                        aspit.setFocus($kigyoCodeList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 200) {
                alert("200件まで指定可能です");
                aspit.setFocus($kigyoCodeList);
                return false;
            }
            $kigyoCodeList.val(xArray.join("\n"));
            break;
    }
    const $kigyoName = $("#kigyoName");
    if ($kigyoName.length) {
        //名称：最大長チェック(最大30桁)
        if (!aspit.validateMaxLength($kigyoName, "企業名称", 50)) {
            return false;
        }
    }
    const $targetGetsudo_Y = $("#targetGetsudo_Y");
    //数値チェック
    if (!aspit.validateNumericCode1($targetGetsudo_Y, "対象月度", 4)) {
        return false;
    }
    //桁数チェック
    if ($targetGetsudo_Y.val() - 0 < 1000) {
        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "対象月度"));
        $targetGetsudo_Y.focus();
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
    console.log(aspit.getFormData(meisaiForm, null, vPaginatorName));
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
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    //コマンドボタンの表示制御
    $("#commandKickExeDownload").addClass("display-none");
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
            //表示中明細以外の出力選択数
            hideOutputCount = Number($(meisaiForm.hideOutputCount).val());
            //コマンドボタンの表示制御
            $("#commandKickExeDownload").removeClass("display-none");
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
 * 全選択・全選択解除処理
 *
 * @param {boolean} checked true:全選択押下時、false:全選択解除押下時
 */
function as_updateCheckAll(checked) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    //チェックボックスのON／OFF
    $(meisaiForm).find("input.output").prop("checked", checked);

    let xMergeData = [
        {"name": "checked", "value": checked ? "1" : "0"}
        ,
        {"name": "createDateTime", "value": $("input[name=createDateTime]").val()}
    ];

    let vData = aspit.getFormData(null, xMergeData, null);
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "update_check_all"
        , url: URL_UPDATE_CHECK_ALL
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             * @property {number} outputCount
             */
            if (json.resultMessage !== "") {
                //サーバーエラー
                //明細Div・メッセージを非表示
                $("#resultContainer").empty().hide();
                asShowMainMessage(json.resultMessage);
                //検索条件入力部非表示化
                asToggleSearchBlock(false);
            } else {
                //全件から表示中選択数分引く
                hideOutputCount = checked ? json.outputCount - $(meisaiForm).find("input.output:checked").length : 0;
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            //明細Div・メッセージを非表示
            $("#resultContainer").empty().hide();
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
        }
        , complete: aspit.closeLoadingWait
    });
}

//endregion

//region kickExeDownload用の関数（ダウンロード開始処理）

/**
 * kickExeDownloadボタン押下時処理。
 */
function asOnClick_kickExeDownload() {
    //入力内容を検証する
    if (!afValidate_kickExeDownload()) {
        return;
    }
    let outputTargetList = [];
    let outputTargetNameList = [];

    $(".outputTarget:checked").each(function () {
        outputTargetList.push($(this).val()); // 配列に値を追加
        let label = $("label[for=" + $(this).val() + "]").text();
        outputTargetNameList.push(label.trim());
    });
    let xMergeData = [
        {"name": "outputTargetList", "value": outputTargetList}
        , {"name": "outputTargetNameList", "value": outputTargetNameList}
    ];

    isModified_meisaiForm = false;

    //ダウンロード用Exe起動処理要求
    as_kickExeDownload(aspit.getFormData(meisaiForm, xMergeData, null));
}

/**
 * ダウンロード用の条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_kickExeDownload() {
    // 出力対象チェックボックスが一件も選択されていない場合
    if (!$(".outputTarget").is(":checked")) {
        alert("出力対象を選択してください。");
        return false;
    }
    // 出力チェックボックスが一件も選択されていない場合
    if (afValidateCount_output() === 0) {
        alert("企業を選択してください。");
        return false;
    }
    // 出力チェックボックスが50件を超えて選択されている場合
    if (afValidateCount_output() > 50) {
        alert("一度に出力できる件数は50件までです。");
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 出力チェック選択数カウント
 *
 * @return int 出力チェック選択数
 */
function afValidateCount_output() {
    if (!$("#meisaiForm").length) {
        return false;
    }
    let xShowCount = $(meisaiForm).find("input.output:checked").length;
    return xShowCount + hideOutputCount;
}

/**
 * ダウンロード用Exe起動処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_kickExeDownload(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_kickExeDownload"
        , url: URL_KICK_EXE_DOWNLOAD
        , data: vData
        , success: json => { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                const xMergeData = [
                    {"name": "shoriId", "value": json.shoriId}
                    ,
                    {"name": "batchId", "value": json.batchId}
                    ,
                    {"name": "userId", "value": json.userId}
                ];
                as_loadLayerDownload(aspit.getFormData(null, xMergeData, null));
                // 待ち合わせ（初回は10秒）
                setTimeout(() => {
                    as_waitDownload(json);
                }, 10000);
            } else {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region waitDownload用の関数（ダウンロード待ち合わせ処理）

/**
 * waitDownloadの処理。
 *
 * @param {Object} jsonOfWaiting
 * @typedef {Object} jsonOfWaiting
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} shoriId
 * @property {string} batchId
 */
function as_waitDownload(jsonOfWaiting) {
    //待ち合わせ
    const xMergeData = [
        {"name": "shoriId", "value": jsonOfWaiting.shoriId}
        ,
        {"name": "batchId", "value": jsonOfWaiting.batchId}
        ,
        {"name": "userId", "value": jsonOfWaiting.userId}
    ];
    const xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitDownload"
        , url: URL_WAIT_DOWNLOAD
        , data: xData
        , success: json => { // 正常系処理
            if ($("#layerLevel1Container").css("display") === "block") {
                if (json.status < 100) {
                    if (json.status > 0) {
                        $("#shoriStatusDownload_" + jsonOfWaiting.shoriId).text("処理中(" + json.status + "/5)");
                    }
                    //毎秒更新チェック
                    setTimeout(() => {
                        as_waitDownload(jsonOfWaiting);
                    }, 1000);
                } else {
                    as_loadLayerDownload(aspit.getFormData(xData));
                }
            }
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadLayerDownload用の関数（ダウンロードレイヤ）

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerDownload(vData) {
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerDownload"
        , url: URL_LOAD_LAYER_DOWNLOAD
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerDownload").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);
            } else {
                asShowMainMessage(getAspitMessage(resultCode));
            }
        }
        , error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region downloadFile用の関数（指定ファイルのダウンロード）
/**
 * downloadFileの処理。
 *
 * ファイルダウンロード処理。
 *
 * @param {object} vObj クリックされた対象のspanオブジェクト
 */
function downloadFile(vObj) {
    const $this = $(vObj);
    downloadFileForm.sourceType.value = $this.data("sourceType");
    downloadFileForm.shoriId.value = $this.data("shoriId");
    downloadFileForm.submit();
}

//endregion
