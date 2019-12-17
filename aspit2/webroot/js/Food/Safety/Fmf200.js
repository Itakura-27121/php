/*以下、グローバル変数定義 */
/*global dataForm: false */
/*global URL_UPDATE_RECORD: false */
/*global IS_CONFIRM: false */


/**
 * 「商品情報アップロード比較確認」画面用JavaScriptファイル
 *
 * @version Rev 19.12.10 No.19_040  食の安心項目アップロード(s-980) 新規作成 by 川村
 */

/**
 * データフォームの要素定義
 *
 * @typedef {Object} dataForm
 * @property {Object} shoriId
 * @property {Object} makerCode
 * @property {Object} makerPrivateCode
 * @property {Object} commonShohinCode
 */

//編集フラグ
var isModified_dataForm;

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
            case "commandUpdateRecord":
                //更新（コマンドリスト）
                asOnClick_updateRecord();
                break;

            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * データフォームイベント割り当て
     */
    //絞り込み設定：変更イベント
    $(document).on("change", "[name=filterMethod]", asOnChangeFilterMethod);
    //タブ：押下イベント
    $(document).on("click", "#criteriaTabArea .criteria-tab-item-off", function () {
        var xName = "";
        switch (this.id) {
            case "criteriaTab_shohin":
                xName = "shohin";
                break;
            case "criteriaTab_itf":
                xName = "itf";
                break;
            case "criteriaTab_uchiwake":
                xName = "uchiwake";
                break;
            case "criteriaTab_image":
                xName = "image";
                break;
        }
        asOnClickTab(xName);
    });
    //ITFコード：変更イベント
    $(document).on("change", "#itfCode", asOnChangeITFCode);
    //内訳商品のメーカープライベートコード：変更イベント
    $(document).on("change", "#uchiwakeCode", asOnChangeUchiwakeCode);
    //画像区分：変更イベント
    $(document).on("change", "#imageCode", asOnChangeImageCode);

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
    //・表示制御
    //絞り込み設定・各セレクト：イベント発火
    asOnChangeFilterMethod();
    asOnChangeITFCode();
    asOnChangeUchiwakeCode();
    asOnChangeImageCode();
    //タブ：一番左を選択
    $("#criteriaTabArea div").eq(0).click();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandUpdateRecord").removeClass("display-none");

        //未確認の場合、確認アラートを表示
        if (!IS_CONFIRM) {
            isModified_dataForm = true;
        }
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
    if (isModified_dataForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "商品情報アップロード比較確認"))) {
            return false;
        }
    }
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数（比較画面）

/**
 * 絞り込み設定変更イベント
 *
 * ・選択値と各行が持つフラグを照らし合わせて項目を表示切替を行う。
 * ・固定表示する項目は判定から除外する。
 * ・セレクトの選択値が表示対象でない場合、判定から除外する。
 *
 */
function asOnChangeFilterMethod() {
    var $tr = $("#detailArea table.criteria-table tbody tr");

    switch ($("[name=filterMethod]").filter(":checked").val()) {
        case "0":   //変更項目で絞り込み
            $tr.each(function () {
                var $this = $(this);
                var xData = $this.data();
                if (xData.required) {
                    return true;
                }
                if (xData.diff) {
                    $this.removeClass("filter-no");
                    if (!$this.hasClass("select-no")) {
                        //セレクトの選択値以外は非表示のまま
                        $this.removeClass("display-none");
                    }
                } else {
                    $this.addClass("filter-no").addClass("display-none");
                }
            });
            break;
        case "1":   //アップロード項目で絞り込み
            $tr.each(function () {
                var $this = $(this);
                var xData = $this.data();
                if (xData.required) {
                    return true;
                }
                if (xData.exist) {
                    $this.removeClass("filter-no");
                    if (!$this.hasClass("select-no")) {
                        //セレクトの選択値以外は非表示のまま
                        $this.removeClass("display-none");
                    }
                } else {
                    $this.addClass("filter-no").addClass("display-none");
                }
            });
            break;
        case "9":   //全項目
            $tr.each(function () {
                var $this = $(this);
                $this.removeClass("filter-no");
                if (!$this.hasClass("select-no")) {
                    //セレクトの選択値以外は非表示のまま
                    $this.removeClass("display-none");
                }
            });
            break;
    }
}

/**
 * タブ切替処理。
 *
 * @param {string} vName 押下されたタブの識別文字列
 */
function asOnClickTab(vName) {
    var $criteriaTab_shohin = $("#criteriaTab_shohin");
    var $criteriaTab_itf = $("#criteriaTab_itf");
    var $criteriaTab_uchiwake = $("#criteriaTab_uchiwake");
    var $criteriaTab_image = $("#criteriaTab_image");
    var $criteriaTabContent_shohin = $("#criteriaTabContent_shohin");
    var $criteriaTabContent_itf = $("#criteriaTabContent_itf");
    var $criteriaTabContent_uchiwake = $("#criteriaTabContent_uchiwake");
    var $criteriaTabContent_image = $("#criteriaTabContent_image");
    switch (vName) {
        case "shohin":
            //商品情報
            $criteriaTab_shohin.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_itf.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_uchiwake.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_image.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_shohin.removeClass("display-none");
            $criteriaTabContent_itf.addClass("display-none");
            $criteriaTabContent_uchiwake.addClass("display-none");
            $criteriaTabContent_image.addClass("display-none");
            break;
        case "itf":
            //ITF情報
            $criteriaTab_shohin.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_itf.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_uchiwake.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_image.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_shohin.addClass("display-none");
            $criteriaTabContent_itf.removeClass("display-none");
            $criteriaTabContent_uchiwake.addClass("display-none");
            $criteriaTabContent_image.addClass("display-none");
            break;
        case "uchiwake":
            //内訳情報
            $criteriaTab_shohin.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_itf.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_uchiwake.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_image.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_shohin.addClass("display-none");
            $criteriaTabContent_itf.addClass("display-none");
            $criteriaTabContent_uchiwake.removeClass("display-none");
            $criteriaTabContent_image.addClass("display-none");
            break;
        case "image":
            //画像情報
            $criteriaTab_shohin.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_itf.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_uchiwake.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_image.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTabContent_shohin.addClass("display-none");
            $criteriaTabContent_itf.addClass("display-none");
            $criteriaTabContent_uchiwake.addClass("display-none");
            $criteriaTabContent_image.removeClass("display-none");
            break;
    }
}

/**
 * ITFコードセレクトの変更時処理
 *
 * ・セレクト選択値がOPTION値と同じなら表示、異なるなら非表示。
 * ・絞り込み設定によって表示対象でないなら表示しない。
 *
 */
function asOnChangeITFCode() {
    var xTargetCode = $("#itfCode").val();
    var $tr = $("#criteriaTabContent_itf table tbody tr");
    $tr.each(function () {
        var $this = $(this);
        if ($this.data("required")) {
            return true;
        }
        if ($this.hasClass("itf-code-" + xTargetCode)) {
            $this.removeClass("select-no");
            if (!$this.hasClass("filter-no")) {
                //絞り込み設定の対象行以外は非表示のまま
                $this.removeClass("display-none");
            }
        } else {
            $this.addClass("select-no").addClass("display-none");
        }
    });
}

/**
 * 内訳商品のメーカープライベートコードセレクトの変更時処理
 *
 * ・セレクト選択値がOPTION値と同じなら表示、異なるなら非表示。
 * ・絞り込み設定によって表示対象でないなら表示しない。
 *
 */
function asOnChangeUchiwakeCode() {
    var xTargetCode = $("#uchiwakeCode").val();
    var $tr = $("#criteriaTabContent_uchiwake table tbody tr");
    $tr.each(function () {
        var $this = $(this);
        if ($this.data("required")) {
            return true;
        }
        if ($this.hasClass("uchiwake-code-" + xTargetCode)) {
            $this.removeClass("select-no");
            if (!$this.hasClass("filter-no")) {
                //絞り込み設定の対象行以外は非表示のまま
                $this.removeClass("display-none");
            }
        } else {
            $this.addClass("select-no").addClass("display-none");
        }
    });
}

/**
 * 画像区分セレクトの変更時処理
 *
 * ・セレクト選択値がOPTION値と同じなら表示、異なるなら非表示。
 * ・絞り込み設定によって表示対象でないなら表示しない。
 *
 */
function asOnChangeImageCode() {
    var xTargetCode = $("#imageCode").val();
    var $tr = $("#criteriaTabContent_image table tbody tr");
    $tr.each(function () {
        var $this = $(this);
        if ($this.data("required")) {
            return true;
        }
        if ($this.hasClass("image-code-" + xTargetCode)) {
            $this.removeClass("select-no");
            if (!$this.hasClass("filter-no")) {
                //絞り込み設定の対象行以外は非表示のまま
                $this.removeClass("display-none");
            }
        } else {
            $this.addClass("select-no").addClass("display-none");
        }
    });
}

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

//region updateRecord用の関数（更新処理）
/**
 * updateRecordボタン押下時処理。
 */
function asOnClick_updateRecord() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_dataForm = false;

    //更新実行
    as_updateRecord(aspit.getFormData(dataForm, null, null));
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateRecord(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdateRecord").addClass("display-none");
    //データエリアをクリア
    $("#dataArea").empty();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateRecord"
        , url: URL_UPDATE_RECORD
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {number} resultCode
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_NO_RECORD:
                    //TODO:商品情報アップロード結果一覧をリロード（表示ページ維持）
                    //  　商品履歴UL明細 を表示している場合のみ　の考慮も必要。
                    // if (parent.opener) {
                    //     parent.opener.meisaiForm.createDateTime.value = "";
                    //     parent.opener.asStartPagination_loadMeisai(parent.opener.meisaiForm.page, "page");
                    // }
                    break;
                default:
                    break;
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
