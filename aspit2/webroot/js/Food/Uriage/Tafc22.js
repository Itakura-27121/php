/*以下、グローバル変数定義 */
/*global meisaiHenkanHyoForm: false */
/*global layerHenkanHyoForm: false */
/*global URL_LOAD_VIEW02: false */
/*global URL_INSERT: false */
/*global URL_UPDATE: false */
/*global URL_DELETE: false */

/**
 * 明細表示フォームの要素定義
 *
 * @typedef  {Object} meisaiHenkanHyoForm
 * @typedef  {Object} layerHenkanHyoForm
 *
 */

//編集フラグ
var isModified_meisaiHenkanHyoForm;
var isModified_layerHenkanHyoForm;

/**
 * 「売上データアップロード変換表設定」画面用JavaScriptファイル
 *
 * @version Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
function afOnloadOnce() { // jshint ignore:line
    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button", function () {
        $(".text-button").prop("disabled", true);
        switch (this.id) {
            case "commandUpload":
                //アップロード画面 遷移
                asOnClickCommandUpload();
                break;
            case "commandFormatSetting":
                // フォーマット設定画面 遷移
                asOnClickCommandFormatSetting();
                break;
            case "commandUploadHistory":
                // アップロード履歴レイヤ画面 表示
                asOnClickUploadHistory();
                break;
            case "commandConvertTableSetting":
                // 変換表設定画面 遷移
                asOnClickCommandConvertTableSetting();
                break;
            case "commandBack":
                // 「戻る」ボタン (日別売上予算入力画面 遷移)
                asOnClickCommandBack(isModified_meisaiHenkanHyoForm);
                break;
            case "commandUpdate":
                //更新ボタン(変換表設定画面)
                asOnClickUpdateData();
                break;
            case "commandDelete":
                //削除ボタン(変換表設定画面)
                asOnClickDeleteData();
                break;
            case "commandAddRow":
                //行追加処理（要求部その他）
                asOnClickCommandAddRow();
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button").prop("disabled", false);
        }, 100);
    });

    if (!$("#henkanHyoMainTable").length) {
        $("#commandUpload,#commandFormatSetting,#commandConvertTableSetting,#commandUploadHistory,#commandBackToMenu,#commandBack").removeClass("display-none");
        return false;
    }

    /*--------------------
     * 明細部イベント割り当て
     */
    //売上データアップロード変換表設定画面（明細）レイヤフォーム：明細確認/設定リンク
    $(document).on("click", ".link-meisai-setting", function () {
        asOnClickHenkanHyoMeisaiLink(this);
    });

    /*--------------------
     * レイヤ部イベント割り当て
     */
    //売上データアップロード変換表設定画面（明細）レイヤフォーム内：行追加ボタン
    $(document).on("click", "#actionAddRow", function () {
        asOnClickActionAddRow(this);
    });

    //売上データアップロード変換表設定画面（明細）レイヤフォーム内：保存ボタン
    $(document).on("click", "#actionUpLoad", function () {
        asOnClickActionUpLoad(this);
    });

    //メイン明細画面の編集フラグ有効(「入力内容が破棄されますがよろしいですか？」)
    $(document).on("change", "#meisaiHenkanHyoForm input", function () {
        isModified_meisaiHenkanHyoForm = true;
    });

    //レイヤ明細画面の編集フラグ有効(「入力内容が破棄されますがよろしいですか？」)
    $(document).on("change", "#henkanHyoView02Layer input", function () {
        isModified_layerHenkanHyoForm = true;
    });

    //   ::明細ヘッダ行固定処理
    $(window).scroll(function () {
        var $detailTable = $("#henkanHyoMainTable");
        if ($detailTable.length) {
            var detailTableTop = $detailTable.offset().top - 90;
            var offsetWidth = jQuery(window).scrollLeft();
            if (jQuery(window).scrollTop() > detailTableTop) {
                $("#detailHeaderContainer").css({"left": -offsetWidth}).show();
            } else {
                $("#detailHeaderContainer").hide();
            }
        }
    });

    /*--------------------
    * アップロード履歴レイヤのバインド情報読み込み
    */
    asBindForUpdateHistoryLayer();

    return true;
}


/**
 * アップロードボタン押下時処理(ページリロードを行う)
 *
 * @version Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
function asOnClickCommandUpload() {
    asProgramIdPageMove("./tafc20", isModified_meisaiHenkanHyoForm);
}

/**
 * フォーマット設定ボタン押下時処理
 *
 * @version Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
function asOnClickCommandFormatSetting() {
    asProgramIdPageMove("./tafc21", isModified_meisaiHenkanHyoForm);
}

/**
 * 変換表設定ボタン押下時処理
 *
 * @version Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
function asOnClickCommandConvertTableSetting() {
    asProgramIdPageMove("./tafc22", isModified_meisaiHenkanHyoForm);
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書き★
 *
 * @param vResetFlg リセット時のみtrue(今回はリセット処理なしのためFalseのみ)
 * @version Rev 18.3.15   No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
function asInitialize(vResetFlg) {// jshint ignore:line
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
    }
    //編集フラグの初期化
    isModified_layerHenkanHyoForm = false;
    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandUpload,#commandFormatSetting,#commandConvertTableSetting,#commandUpdate,#commandDelete,#commandUploadHistory,#commandBackToMenu,#commandBack").removeClass("display-none");
    }
    aspit.closeLoadingWait();
}


/**
 * レイヤを非表示にする前に呼び出される処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @param vLayerLevel レイヤ階層値。１～３。
 * @returns {boolean} レイヤを非表示にする場合true、false時は中断
 * @version Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    if (isModified_layerHenkanHyoForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
    }
    isModified_layerHenkanHyoForm = false;
    return true;
}

//----- 以下、画面固有関数

/**
 * 行追加ボタン押下時処理(メイン画面用)
 *
 * @version Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
function asOnClickCommandAddRow() {
    asHideMainMessage();
    //行追加処理
    var $henkanHyoMainTable = $("#henkanHyoMainTable");
    var $tr = $("#henkanHyoSubTable").find("tbody").find("tr").clone();
    var $addCount = $henkanHyoMainTable.find(".henkan-sub-kubun").length;

    //行追加するtrのname、idにindexを付与
    $tr.find(".henkan-sub-kubun").attr({
        "name": "addHenkanKubun_" + $addCount,
        "id": "addHenkanKubun_" + $addCount
    });
    $tr.find(".henkan-sub-kubun-name").attr({
        "name": "addHenkanKubunName_" + $addCount,
        "id": "addHenkanKubunName_" + $addCount
    });
    $henkanHyoMainTable.find("tbody").append($tr);
}

/**
 * 更新ボタン押下時処理。
 *
 * @version Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
function asOnClickUpdateData() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidateMeisaiHenkanHyoForm()) {
        return;
    }

    isModified_meisaiHenkanHyoForm = false;

    //行追加分のカウント数を追加する
    $("#addRowCount").val($("#henkanHyoMainTable").find(".henkan-sub-kubun").length);

    //更新実行
    asUpdateData(aspit.getFormData(meisaiHenkanHyoForm, null, null));
}

/**
 * 更新時入力データを検証する。(メイン画面用)
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
function afValidateMeisaiHenkanHyoForm() {
    //SELECTされた元々登録済みだったデータの入力チェック
    var $dataCount = parseInt($("#selectCount").val());
    var $convertKubunArray = [];
    for (var xIdx = 0; xIdx < $dataCount; xIdx++) {
        var $henkanKubunName = $("#henkanKubunName_" + xIdx);
        var $henkanKubun = $("#henkanKubun_" + xIdx).val();
        //変換区分が「店舗CD-自社店舗CD変換」の場合はチェックを行わない
        if ($henkanKubun !== "99999") {
            //変換区分名：全角文字数チェック(30)
            if (!aspit.validateMaxLength($henkanKubunName, "変換区分名", 30)) {
                return false;
            }
            //変換区分名：必須チェック
            if (!aspit.validateNotEmpty($henkanKubunName, "変換区分名")) {
                return false;
            }
        }
        //重複チェックのためにSELECTされたデータを保持
        $convertKubunArray.push($henkanKubun);
    }

    //行追加されたデータの入力チェック
    var $addDataCount = $("#henkanHyoMainTable").find(".henkan-sub-kubun").length;
    for (var addIdx = 0; addIdx < $addDataCount; addIdx++) {
        var $addHenkanKubun = $("#addHenkanKubun_" + addIdx);
        var $addHenkanKubunName = $("#addHenkanKubunName_" + addIdx);
        //変換区分：半角チェック(4,0)
        if (!aspit.validateHankaku($addHenkanKubun, "変換区分", 4)) {
            return false;
        }
        //変換区分：必須チェック
        if ($addHenkanKubun.val() === "" && $addHenkanKubunName.val() !== "") {
            alert("変換区分を入力して下さい。");
            aspit.setFocus($addHenkanKubun);
            return false;
        }
        //変換区分：重複チェック
        if ($addHenkanKubun.val().length > 0) {
            if ($.inArray($addHenkanKubun.val(), $convertKubunArray) > -1) {
                alert("変換区分が重複しています。");
                aspit.setFocus($addHenkanKubun);
                return false;
            }
            //重複チェックのために行追加されたデータを保持
            $convertKubunArray.push($addHenkanKubun.val());
        }
        //変換区分名：文字数チェック(30)
        if (!aspit.validateMaxLength($addHenkanKubunName, "変換区分名", 30)) {
            return false;
        }
        //変換区分名：必須チェック
        if ($addHenkanKubun.val() !== "" && $addHenkanKubunName.val() === "") {
            alert("変換区分名を入力して下さい。");
            aspit.setFocus($addHenkanKubunName);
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
 * @version Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
function asUpdateData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#commandUpdate,#commandDelete,#commandAddRow,#criteria-group-content").addClass("display-none");
    //メッセージをクリア
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateData"
        , url: URL_UPDATE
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
            aspit.toggleSearchBlock(false);

            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 削除ボタン押下時処理。
 *
 * @version Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
function asOnClickDeleteData() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //削除チェックボックスにチェックは入っているか確認
    if ($(".delete-checkbox").find("input[type='checkbox']:checked").size() === 0) {
        alert("削除する場合、チェックボックスに1つ以上チェックしてください。");
        return false;
    }

    //編集フラグの初期化
    isModified_meisaiHenkanHyoForm = false;

    //削除実行
    asDeleteData(aspit.getFormData(meisaiHenkanHyoForm, null, null));
    return true;
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
function asDeleteData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#commandUpdate,#commandDelete,#commandAddRow,#criteria-group-content").addClass("display-none");
    //メッセージをクリア
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asDeleteData"
        , url: URL_DELETE
        , data: vData
        , success: function (json) { // 正常系処理
            asShowMainMessage(json.resultMessage);
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //検索条件入力部非表示化
            aspit.toggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 明細確認/設定リンク押下時処理。
 *
 * @version {History}
 */
function asOnClickHenkanHyoMeisaiLink(vObj) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();
    //レイヤ編集フラグ初期化
    isModified_layerHenkanHyoForm = false;
    //押されたリンクのインデックス(キー番号)を取得する
    var xRow = $(vObj).parent().find(".row-number-set").val();

    //aspit.getFormData()用Margeデータの取得
    var xLinkClickHenkanKubunData = [{
        "name": "linkTargetHenkanKubun",
        "value": $("#henkanKubun_" + xRow).val()
    }, {
        "name": "linkTargetHenkanKubunName",
        "value": $("#henkanKubunName_" + xRow).val()
    }, {
        "name": "linkTargetRecordKey",
        "value": xRow
    }];

    //売上データアップロード変換表設定画面（明細）レイヤ表示
    asOpenView02Layer(aspit.getFormData(null, xLinkClickHenkanKubunData, null));
}

/**
 * 売上データアップロード変換表設定画面（明細）レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version {History}
 */
function asOpenView02Layer(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asOpenView02Layer"
        , url: URL_LOAD_VIEW02
        , data: vData
        , success: function () {
            aspit.openLayer(xLayerLevel);
            var $xMessage = $("#resultMessage_View02").val();
            if ($xMessage !== "") {
                asShowView02Message($xMessage);
            }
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
 * 行追加ボタン押下時処理(レイヤ画面用)
 *
 * @version Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
function asOnClickActionAddRow() {
    asHideMainMessage();
    //行追加処理
    var $view02MeisaiTable = $("#view02MeisaiTable");
    var $tr = $("#view02MeisaiSubTable").find("tbody").find("tr").clone();
    var $addCount = $view02MeisaiTable.find(".henkan-moto-sub-code").length;

    //行追加するtrのname、idにindexを付与
    $tr.find(".henkan-moto-sub-code").attr({
        "name": "addHenkanMotoCode_" + $addCount,
        "id": "addHenkanMotoCode_" + $addCount
    });
    $tr.find(".henkan-saki-sub-code").attr({
        "name": "addHenkanSakiCode_" + $addCount,
        "id": "addHenkanSakiCode_" + $addCount
    });
    $view02MeisaiTable.find("tbody").append($tr);
}


/**
 * 保存ボタン押下時処理。(レイヤ画面用)
 *
 * @version Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
function asOnClickActionUpLoad() {
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力データを検証する
    if (!afValidateLayerHenkanHyoForm()) {
        return;
    }
    //行追加分のカウント数を追加する
    $("#layerAddRowCount").val($("#view02MeisaiTable").find(".henkan-moto-sub-code").length);

    //登録実行
    asInsertLayerData(aspit.getFormData(layerHenkanHyoForm, null, null));
}

/**
 * 更新時入力データを検証する。(レイヤ画面用)
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
function afValidateLayerHenkanHyoForm() {
    //SELECTされた元々登録済みだったデータの入力チェック
    var $dataCount = parseInt($("#LayerSelectCount").val());
    var $convertKubunArray = [];
    for (var xIdx = 0; xIdx < $dataCount; xIdx++) {
        var $henkanSakiCode = $("#henkanSakiCode_" + xIdx);
        var $henkanMotoCode = $("#henkanMotoCode_" + xIdx).val();
        //ＡＳＰＩＴコード：全角文字数チェック(30)
        if (!aspit.validateMaxLength($henkanSakiCode, "ＡＳＰＩＴコード", 30)) {
            return false;
        }
        //ＡＳＰＩＴコード：必須チェック
        if (!aspit.validateNotEmpty($henkanSakiCode, "ＡＳＰＩＴコード")) {
            return false;
        }
        //重複チェックのためにSELECTされたデータを保持
        $convertKubunArray.push($henkanMotoCode);
    }

    //行追加されたデータの入力チェック
    var $addDataCount = $("#view02MeisaiTable").find(".henkan-moto-sub-code").length;
    for (var addIdx = 0; addIdx < $addDataCount; addIdx++) {
        var $addHenkanMotoCode = $("#addHenkanMotoCode_" + addIdx);
        var $addHenkanSakiCode = $("#addHenkanSakiCode_" + addIdx);
        //入力コード・名称：文字数チェック(30)
        if (!aspit.validateMaxLength($addHenkanMotoCode, "入力コード・名称", 30)) {
            return false;
        }
        //入力コード・名称：必須チェック
        if ($addHenkanMotoCode.val() === "" && $addHenkanSakiCode.val() !== "") {
            alert("入力コード・名称を入力して下さい。");
            aspit.setFocus($addHenkanMotoCode);
            return false;
        }
        //入力コード・名称：重複チェック
        if ($addHenkanMotoCode.val().length > 0) {
            var $addHenkanMotoCodeValue = $addHenkanMotoCode.val();
            //全角→半角に変換
            $addHenkanMotoCodeValue = aspit.zenkakuToHankaku($addHenkanMotoCodeValue);
            $addHenkanMotoCodeValue = $addHenkanMotoCodeValue.toLowerCase();
            for (var i in $convertKubunArray) {
                $convertKubunArray[i] = aspit.zenkakuToHankaku($convertKubunArray[i]);
                $convertKubunArray[i] = $convertKubunArray[i].toLowerCase();
                if ($addHenkanMotoCodeValue === $convertKubunArray[i]) {
                    alert("入力コード・名称が重複しています。");
                    aspit.setFocus($addHenkanMotoCode);
                    return false;
                }
            }
            //重複チェックのために行追加されたデータを保持
            $convertKubunArray.push($addHenkanMotoCode.val());
        }
        //ＡＳＰＩＴコード：文字数チェック(30)
        if (!aspit.validateMaxLength($addHenkanSakiCode, "ＡＳＰＩＴコード", 30)) {
            return false;
        }
        //ＡＳＰＩＴコード：必須チェック
        if ($addHenkanMotoCode.val() !== "" && $addHenkanSakiCode.val() === "") {
            alert("ＡＳＰＩＴコードを入力して下さい。");
            aspit.setFocus($addHenkanSakiCode);
            return false;
        }
    }
    //チェックOK
    return true;
}

/**
 * 登録実行処理。(レイヤ画面用)
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
function asInsertLayerData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //レイヤ明細Divを非表示
    $("#view02HenkanHyoMeisai,#actionAddRow,#actionUpLoad").hide();
    //メッセージをクリア
    asHideView02Message();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asInsertLayerData"
        , url: URL_INSERT
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultHenkanKubunKey
             * @property {string} resultCount
             */
            asShowView02Message(json.resultMessage);
            var xResultHenkanKubunIndex = json.resultHenkanKubunKey;
            var xResultCount = json.resultCount;
            if (xResultCount >= 0) {
                $("#linkMeisaiSetting_" + xResultHenkanKubunIndex).text("明細設定(" + xResultCount + "件)");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowView02Message(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //編集フラグのクリア
            isModified_layerHenkanHyoForm = false;
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
function asShowView02Message(vMessage) {
    $("#view02MessageText").html(aspit.lfToBr(vMessage));
    $("#view02MessageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
function asHideView02Message() {
    $("#view02MessageText").empty();
    $("#view02MessageContainer").addClass("display-none");
}

