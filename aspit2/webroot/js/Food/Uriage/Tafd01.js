/*以下、グローバル変数定義 */
/*global meisaiSaleChannelHyo: false */

/**
 * 「販売チャネル別利益管理　販売チャネル設定」画面用JavaScriptファイル
 *
 * @version  Rev 22.8.26  No.293 販売チャネル別利益管理機能の作成について（s-1135） 新規作成 by 白水
 */

/**
 * データフォームの要素定義
 *
 * @typedef {Object} meisaiSaleChannelHyo
 * @property {Object} enableSearchName
 * @property {Object} minAmount
 * @property {Object} maxAmount
 */

//DateObj
//編集フラグ
var isModified_meisaiSaleChannelHyoForm;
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
    if (!$("#saleChannelSettingTable").length) {
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandGotoTafd00":
                //検索に戻る（コマンドリスト）
                asOnClick_gotoTafd00();
                break;
            case "commandGotoTafd02":
                //科目設定（コマンドリスト）
                asOnClick_gotoTafd02();
                break;
            case "commandUpdate":
                //更新ボタン(コマンドリスト)
                asOnClickUpdateData();
                break;
            case "commandAddRow":
                //行追加処理（要求部その他）
                asOnClickCommandAddRow();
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
    /*--------------------
     * 検索レイヤ表示用
     */

    /*--------------------
     * データフォームイベント割り当て
     */
    //データフォーム：編集フラグの有効可
    $(document).on("change", "#meisaiSaleChannelHyo input", function () {
        isModified_meisaiSaleChannelHyoForm = true;
    });
    //データフォーム：削除チェックボックス制御
    $(document).on("change", "#saleChannelSettingTable input[class=sub-deleteCheckbox]", asChangeDeleteCheckbox);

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
        dataForm.reset();
    }
    //表示制御

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandGotoTafd00,#commandGotoTafd02,#commandUpdate").removeClass("display-none");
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
    if (isModified_meisaiSaleChannelHyoForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "販売チャネル別利益管理　販売チャネル設定"))) {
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

/**
 * 行追加ボタン押下時処理(メイン画面用)
 *
 */
function asOnClickCommandAddRow() {
    asHideMainMessage();
    //行追加処理
    var $saleChannelSettingTable = $("#saleChannelSettingTable");
    var $tr = $("#saleChannelSettingSubTable").find("tbody").find("tr").clone();
    var $addCount = $saleChannelSettingTable.find(".sub-saleChannelCode").length;

    //行追加するtrのname、idにindexを付与
    $tr.find(".sub-saleChannelCode").attr({
        "name": "addSaleChannelCode_" + $addCount,
        "id": "addSaleChannelCode_" + $addCount,
    });
    $tr.find(".sub-saleChannelName").attr({
        "name": "addSaleChannelName_" + $addCount,
        "id": "addSaleChannelName_" + $addCount,
    });
    $tr.find(".sub-provisionalSalesCommissionRate").attr({
        "name": " addProvisionalSalesCommissionRate_" + $addCount,
        "id": "addProvisionalSalesCommissionRate_" + $addCount,
        "value": "0.00"
    });
    $tr.find(".sub-deleteCheckbox").attr({
        "name": "addDeleteCheckbox_" + $addCount,
        "id": "addDeleteCheckbox_" + $addCount
    });
    $saleChannelSettingTable.find("tbody").append($tr);
}


//----- 以下、画面固有関数

//region index用の関数（販売チャネル別利益管理　販売チャネル設定）

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageThinContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageThinContainer").addClass("display-none");
}

//endregion

//region gotoTafd00用の関数（Tafd00への画面遷移）

/**
 * gotoTafd00ボタン押下時処理。
 */
function asOnClick_gotoTafd00() {
    if (afConfirmForPageClosing()) {
        gotoTafd00Form.submit();
    }
}

//endregion

//region gotoTafd02用の関数（Tafd02への画面遷移）

/**
 * gotoTafd02ボタン押下時処理。
 */
function asOnClick_gotoTafd02() {
    if (afConfirmForPageClosing()) {
        gotoTafd02Form.submit();
    }
}

//endregion

//region 更新用の関数

/**
 * 更新ボタン押下時処理。
 *
 */
function asOnClickUpdateData() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidateMeisaiSaleChannelHyoForm()) {
        return;
    }
    //更新してよろしいですか？
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    isModified_meisaiSaleChannelHyoForm = false;

    //行追加分のカウント数を追加する
    $("#addRowCount").val($("#saleChannelSettingTable").find(".sub-saleChannelCode").length);

    //更新実行
    asUpdateData(aspit.getFormData(meisaiSaleChannelHyo, null, null));
}

/**
 * 更新時入力データを検証する。(メイン画面用)
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisaiSaleChannelHyoForm() {
    //SELECTされた元々登録済みだったデータの入力チェック
    var dataCount = $("#selectCount").val() - 0;
    var arraySaleChannelCode = []; //重複チェック用 行番号配列

    for (var xIdx = 0; xIdx < dataCount; xIdx++) {
        var $saleChannelCode = $("#saleChannelCode_" + xIdx);
        var $saleChannelName = $("#saleChannelName_" + xIdx);
        var $provisionalSalesCommissionRate = $("#provisionalSalesCommissionRate_" + xIdx);
        var $deleteCheckbox = $("#deleteCheckbox_" + xIdx);

        if (!$deleteCheckbox.prop("checked")) {
            //販売チャネル名
            //   ::禁則文字チェック,カンマ除去,必須チェック
            if (!aspit.validateNotEmpty($saleChannelName, "販売チャネル名", {"removeComma": true})) {
                return false;
            }
            //   ::全角文字数チェック
            if (!aspit.validateMaxLength($saleChannelName, "販売チャネル名", 20)) {
                return false;
            }

            //暫定販売手数料率
            //   ::必須チェック
            if (!aspit.validateNotEmpty($provisionalSalesCommissionRate, "暫定販売手数料率")) {
                return false;
            }
            var xProvisionalSalesCommissionRate = $provisionalSalesCommissionRate.val();　//入力値保管
            //   ::数値チェック(整数チェック,正数チェック,桁数チェック,範囲チェック)
            if (!aspit.validateNumeric($provisionalSalesCommissionRate, "暫定販売手数料率", 3, 2, 0, 100)) {
                $provisionalSalesCommissionRate.val(xProvisionalSalesCommissionRate);//入力値を戻す
                return false;
            }
            $provisionalSalesCommissionRate.val(xProvisionalSalesCommissionRate);//入力値を戻す

            //重複チェックのために行追加されたデータを保持
            arraySaleChannelCode.push($saleChannelCode.val());
        }
    }

    //行追加されたデータの入力チェック
    var $addDataCount = $("#saleChannelSettingTable").find(".sub-saleChannelCode").length;
    for (var addIdx = 0; addIdx < $addDataCount; addIdx++) {
        var $addSaleChannelCode = $("#addSaleChannelCode_" + addIdx);
        var $addSaleChannelName = $("#addSaleChannelName_" + addIdx);
        var $addProvisionalSalesCommissionRate = $("#addProvisionalSalesCommissionRate_" + addIdx);
        var $addDeleteCheckbox = $("#addDeleteCheckbox_" + addIdx);

        if (!$addDeleteCheckbox.prop("checked")) {
            //販売チャネルコード
            //   ::必須チェック
            if (!aspit.validateNotEmpty($addSaleChannelCode, "販売チャネルコード")) {
                return false;
            }
            //   ::数値チェック(整数チェック,正数チェック,桁数チェック)
            if (!aspit.validateNumeric($addSaleChannelCode, "販売チャネルコード", 4, 0, 1)) {
                return false;
            }

            $addSaleChannelCode.val($addSaleChannelCode.val() - 0);　//0排除のため
            //  ::重複チェック（同一販売チャネルコードが存在する場合NG）
            if ($.inArray($addSaleChannelCode.val(), arraySaleChannelCode) > -1 && $addSaleChannelCode.val() !== "") {
                alert("販売チャネルコードが重複しています。");
                $addSaleChannelCode.focus();
                return false;
            }
            //  販売チャネルコードの値を重複検査用Arrayに追加
            arraySaleChannelCode.push($addSaleChannelCode.val());

            //販売チャネル名
            //   ::禁則文字チェック,カンマ除去,必須チェック
            if (!aspit.validateNotEmpty($addSaleChannelName, "販売チャネル名", {"removeComma": true})) {
                return false;
            }
            //   ::禁則文字チェック,カンマ除去,全角文字数チェック
            if (!aspit.validateMaxLength($addSaleChannelName, "販売チャネル名", 20)) {
                return false;
            }

            //暫定販売手数料率
            //   ::必須チェック
            if (!aspit.validateNotEmpty($addProvisionalSalesCommissionRate, "暫定販売手数料率")) {
                return false;
            }
            var xAddProvisionalSalesCommissionRate = $addProvisionalSalesCommissionRate.val();　//入力値保管
            //   ::数値チェック(整数チェック,正数チェック,桁数チェック,範囲チェック)
            if (!aspit.validateNumeric($addProvisionalSalesCommissionRate, "暫定販売手数料率", 3, 2, 0, 100)) {
                $addProvisionalSalesCommissionRate.val(xAddProvisionalSalesCommissionRate);//入力値を戻す
                return false;
            }
            $addProvisionalSalesCommissionRate.val(xAddProvisionalSalesCommissionRate);//入力値を戻す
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
function asUpdateData(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・コマンドボタン・メッセージを非表示
    $("#commandUpdate,#commandAddRow,#criteriaGroupContent").addClass("display-none");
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
 * 削除チェックボックスの変更時処理。
 */
function asChangeDeleteCheckbox() {
    //テキストボックスの活性・非活性制御
    if ($(this).prop("checked")) {
        $(this).parent().parent().find(".text-saleChannelHyo").prop("disabled", true);
    } else {
        $(this).parent().parent().find(".text-saleChannelHyo").prop("disabled", false);
    }
}

//endregion
