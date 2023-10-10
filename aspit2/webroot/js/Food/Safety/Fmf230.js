/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */

/**
 * 「サンプル画面(明細あり)」画面用JavaScriptファイル
 *
 * @version  Rev 23.8.13  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} contactCodeFrom
 * @property {Object} contactCodeTo
 * @property {Object} contactCodeList
 * @property {Object} contactCodeMethod
 * @property {Object} pageLimit
 * @property {Object} tantoshaMethod
 */

//DateObj
//編集フラグ
let isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
let dfd_shiiresaki;
let dfd_maker;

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
            case "commandOpenWindowFmf231":
                //ポップアップ（コマンドリスト）
                $("[name='insertFlag']").val(1);
                asOnClick_openWindowFmf231();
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

        }
        window.setTimeout(() => {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * DateObj取得
     */
    aspit.setCalenderCallChangeEvent();
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //仕入先セレクト用
    const shiiresakiCriteriaFactory = function () {
        return {"kigyoCode": 0};
    };
    dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresaki", "#torihikisakiCode", "pkey", "name", shiiresakiCriteriaFactory, "0", false, [{
        value: "0", text: "全ての仕入先"
    }]);

    //メーカーセレクト用
    const makerCriteriaFactory = function () {
        return {};
    };
    dfd_maker = aspit.createSelectboxDeferred("maker", "#torihikisakiCode", "pkey", "name", makerCriteriaFactory, "0", false, [{
        value: "0", text: "全てのメーカー"
    }]);

    /*--------------------
     * 検索レイヤ表示用
     */
    if ($("tr[data-role]").data("role") === "shiiresaki") {
        aspit.addSearchLayer("shiiresaki", "#idTorihikisakiSearch", 1, "#torihikisakiCode", "pkey", "name", shiiresakiCriteriaFactory);
    } else if ($("tr[data-role]").data("role") === "maker") {
        aspit.addSearchLayer("maker", "#idTorihikisakiSearch", 1, "#torihikisakiCode", "pkey", "name", makerCriteriaFactory);
    }
    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=contactCodeMethod]", asChangeContactCodeMethod);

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
    //明細部：クリックイベント
    $(document).on("click", "#detailTable_loadMeisai span.link-text", function () {
        let key = $(this).closest("tr").find("input[name='key']").val();
        $("[name='insertFlag']").val("");
        $("[name='torihikisakiCodePopup']").val($("#torihikisakiCode_" + key).val());
        $("[name='contactCode']").val($("#contactCode_" + key).val());
        asOnClick_openWindowFmf231();
    });

    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input", () => {
        isModified_meisaiForm = true;
    });

    /*--------------------
     * スクロールイベント割り当て
     *
     * ※スマートフォンの場合のみ有効
     */
    if (aspit.isSmartphone()) {
        $(document).scroll(() => {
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
    $(searchForm.tantoshaMethod).val([aspit.loadCookie("tantoshaMethod", 1)]);
    //表示制御
    asToggleSearchBlock(true);
    asChangeContactCodeMethod();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandOpenWindowFmf231").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    $("#torihikisakiCode").empty();
    if ($("tr[data-role]").data("role") === "shiiresaki") {
        dfd_shiiresaki()
            .fail(function () {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            })
            .always(aspit.closeLoadingWait);
    } else if ($("tr[data-role]").data("role") === "maker") {
        dfd_maker()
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "サンプル画面(明細あり)"))) {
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
 * 連絡先コード・指定方法の変更時処理。
 */
function asChangeContactCodeMethod() {
    const $contactCodeRangeArea = $("#contactCodeRangeArea");
    const $contactCodeListArea = $("#contactCodeListArea");
    switch ($(searchForm.contactCodeMethod).filter(":checked").val()) {
        case "1":
        case "3":
            //値指定 or 前方一致
            $(searchForm.contactCodeFrom).prop("disabled", false);
            $(searchForm.contactCodeTo).prop("disabled", true);
            $(searchForm.contactCodeList).prop("disabled", true);
            $contactCodeListArea.hide();
            $contactCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.contactCodeFrom).prop("disabled", true);
            $(searchForm.contactCodeTo).prop("disabled", true);
            $(searchForm.contactCodeList).prop("disabled", false);
            $contactCodeRangeArea.hide();
            $contactCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.contactCodeFrom).prop("disabled", false);
            $(searchForm.contactCodeTo).prop("disabled", false);
            $(searchForm.contactCodeList).prop("disabled", true);
            $contactCodeListArea.hide();
            $contactCodeRangeArea.show();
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

//region loadMeisai用の関数（サンプル明細画面）

//同時実行抑止のための、明細追加可否フラグ
let appendable_loadMeisai = false;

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

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("tantoshaMethod", $(searchForm.tantoshaMethod).filter(":checked").val());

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
    const contactCodeMethod = $(searchForm.contactCodeMethod).filter(":checked").val();
    const $contactCodeFrom = $(searchForm.contactCodeFrom);
    const $contactCodeTo = $(searchForm.contactCodeTo);
    const $contactCodeList = $(searchForm.contactCodeList);
    switch (contactCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($contactCodeFrom, "連絡先コード", 8)) {
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.validateNumericCode1($contactCodeFrom, "連絡先コード", 8)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($contactCodeFrom, "連絡先コード(開始)", 8)) {
                return false;
            }
            if (!aspit.validateNumericCode1($contactCodeTo, "連絡先コード(終了)", 8)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($contactCodeFrom, $contactCodeTo, "連絡先コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            const contactCodeList = aspit.zenkakuToHankaku($contactCodeList.val());
            let xArray = contactCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, str => (str !== ""));
            $contactCodeList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (let xIdx = 0; xIdx < xArray.length; xIdx++) {
                const xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "連絡先コード"));
                        aspit.setFocus($contactCodeList);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, name, 1));
                        aspit.setFocus($contactCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 4)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "半角4文字"));
                        aspit.setFocus($contactCodeList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 200) {
                alert("200件まで指定可能です");
                aspit.setFocus($contactCodeList);
                return false;
            }
            $contactCodeList.val(xArray.join("\n"));
            break;
    }
    const $tantoshaName = $("#tantoshaName");
    if ($tantoshaName.length) {
        //名称：最大長チェック(最大25桁)
        if (!aspit.validateMaxLength($tantoshaName, "担当者名", 50)) {
            return false;
        }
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
            //明細Divを表示
            $("#resultContainer").show();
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

//region openWindowFmf231用の関数（Fmf231のポップアップ）

// ポップアップウィンドウ
let windowFmf231;

/**
 * openWindowFmf231ボタン押下時処理。
 */
function asOnClick_openWindowFmf231(kbn) {
    if (windowFmf231 != null && !windowFmf231.closed) {
        windowFmf231.close();
    }
    windowFmf231 = aspit.openWindow("", "windowFmf231", 1100, 600);
    openWindowFmf231Form.submit();
}

//endregion
