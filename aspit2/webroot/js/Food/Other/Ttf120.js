/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_UPDATE_RECORDS: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global KIGYO_TENPO: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
//TODO: スマートフォン版が無い場合は、スマートフォン専用処理を削除してください。

/**
 * 「得意先特別条件　承認担当者変更画面」画面用JavaScriptファイル
 *
 * @version  Rev 25.5.30  V2A9-415 得意先特別条件設定を利用したリベート管理機能開発（s-1179） 新規作成 by 山下
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} displayOrder
 * @property {Object} isShowRequestedDateMethod
 * @property {Object} requestedDateFrom_Y
 * @property {Object} requestedDateFrom_M
 * @property {Object} requestedDateFrom_D
 * @property {Object} requestedDateTo_Y
 * @property {Object} requestedDateTo_M
 * @property {Object} requestedDateTo_D
 * @property {Object} isShowResponseDateMethod
 * @property {Object} responseDateFrom_Y
 * @property {Object} responseDateFrom_M
 * @property {Object} responseDateFrom_D
 * @property {Object} responseDateTo_Y
 * @property {Object} responseDateTo_M
 * @property {Object} responseDateTo_D
 * @property {Object} pageLimit
 */

//DateObj
let requestedDateFrom;
let requestedDateTo;
let responseDateFrom;
let responseDateTo;
//編集フラグ
let isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
let dfd_kigyo;
let dfd_tenpo;
let dfd_user;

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
        //TODO: 上記の「.prop("disabled", true)」ボタン連打対応している
        //TODO: ボタン押下イベントを独自で追加すると連打対応がされないため、基本的にボタン押下イベントはここに追加する事
        switch (this.id) {
            case "commandUpdateRecords":
                //更新（コマンドリスト）
                asOnClick_updateRecords();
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
            case "img_requestedDateFrom_calender":
                //依頼日（抽出条件コンテンツ・カレンダー）
                requestedDateFrom.openCalendar();
                break;
            case "img_requestedDateTo_calender":
                //依頼日（抽出条件コンテンツ・カレンダー）
                requestedDateTo.openCalendar();
                break;
            case "img_responseDateFrom_calender":
                //回答希望日（抽出条件コンテンツ・カレンダー）
                responseDateFrom.openCalendar();
                break;
            case "img_responseDateTo_calender":
                //回答希望日（抽出条件コンテンツ・カレンダー）
                responseDateTo.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_loadMeisai();
                break;
            case "loadMeisai_bulkSetShiiresakiRepresentativeBtn":
                //仕入先担当者一括設定（明細部）
                asOnClick_bulkSetShiiresakiRepresentativeBtn();
                break;
            case "loadMeisai_first":
            case "loadMeisai_bottom_first":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai("first");
                break;
            case "loadMeisai_prev":
            case "loadMeisai_bottom_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai("prev");
                break;
            case "loadMeisai_next":
            case "loadMeisai_bottom_next":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai("next");
                break;
            case "loadMeisai_last":
            case "loadMeisai_bottom_last":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai("last");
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
    aspit.setStandardMinYear(MIN_YEAR);
    aspit.setStandardMaxYear(MAX_YEAR);
    //依頼日
    requestedDateFrom = aspit.getDateObj("requestedDateFrom", "依頼日", "");
    requestedDateTo = aspit.getDateObj("requestedDateTo", "依頼日", "");
    //回答希望日
    responseDateFrom = aspit.getDateObj("responseDateFrom", "回答希望日", "");
    responseDateTo = aspit.getDateObj("responseDateTo", "回答希望日", "");
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    const $kigyo = $("#kigyo");
    const $eigyosho = $("#eigyosho");
    //企業セレクトボックス
    const kigyoCriteriaFactory = function () {
        return {
            "kigyoTenpo": KIGYO_TENPO,
            "eigyoshoCode": $eigyosho.val(),
            "fixOnly": ($eigyosho.val() === "9999"),
            "excludeUnavailable": "1"
        };
    };
    dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, null, false, [{
        value: "0",
        text: "全ての企業"
    }]);
    //店舗セレクトボックス
    const tenpoCriteriaFactory = function () {
        let kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        return {
            "kigyoCode": kigyoCode,
            "fixOnly": (kigyoCode === "0"),
            "eigyoshoCode": $eigyosho.val(),
            "excludeUnavailable": 1
        };
    };
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "code", "name", tenpoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての店舗"
    }]);
    //ユーザセレクトボックス
    const userCriteriaFactory = function () {
        return {
            "requireTohoRebateModule": "1",
        };
    };
    dfd_user = aspit.createSelectboxDeferred("user", "#shiiresakiRepresentative", "code", "name", userCriteriaFactory, "0", false, [{
        value: "0",
        text: "全てのユーザ"
    }]);

    /*--------------------
     * セレクトボックス連動設定
     */
    if ($kigyo.length) {
        //企業セレクトの変更イベント
        $(document).on("change", "#kigyo", function () {
            //処理待ち画像表示
            aspit.openLoadingWait();
            return dfd_tenpo()
                .fail(function () {
                    asShowMainMessage(CODE_DB_ERROR);
                })
                .always(aspit.closeLoadingWait);
        });
    }

    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.addSearchLayer("kigyo", "#idKigyoSearch", 1, "#kigyo", "code", "name", kigyoCriteriaFactory);
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "pkey", "name", tenpoCriteriaFactory);
    //TODO:確認（Cannot read properties of undefined (reading 'initialize')エラーになる）
    aspit.addTextSearchLayer("user", "#idShiiresakiRepresentativeSearch", 1, "#shiiresakiRepresentative", "#displayUser", userCriteriaFactory);


    //TODO この行以降にラジオボタンやセレクトボックスの「change」イベントなどを記載する事
    //TODO ！！！ ボタン押下については、連打対応が必要なため「テキストボタン・画像ボタンのアクション呼び出し」に記載する事 ！！！
    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：依頼日・指定
    $(document).on("change", "#searchForm input[name=isShowRequestedDateMethod]", asChangeIsShowRequestedDateMethod);
    //検索フォーム：回答希望日・指定
    $(document).on("change", "#searchForm input[name=isShowResponseDateMethod]", asChangeIsShowResponseDateMethod);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_bottom_page, #loadMeisai_limit", function () {
        asStartPagination_loadMeisai(this.name);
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
    $(searchForm.displayOrder).val([aspit.loadCookie("displayOrder", 1)]);
    //表示制御
    asToggleSearchBlock(true);
    asChangeIsShowRequestedDateMethod();
    asChangeIsShowResponseDateMethod();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandDummy").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    dfd_kigyo()
        .then(dfd_tenpo)
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        })
        .always(aspit.closeLoadingWait);
    dfd_user()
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "得意先特別条件　承認担当者変更画面"))) {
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
 * 依頼日・指定の変更時処理。
 */
function asChangeIsShowRequestedDateMethod() {
    const $img_requestedDateFrom_calender = $("#img_requestedDateFrom_calender");
    const $img_requestedDateTo_calender = $("#img_requestedDateTo_calender");
    if ($(searchForm.isShowRequestedDateMethod).filter(":checked").val() === "0") {
        //指定なし
        $(searchForm.requestedDateFrom_Y).prop("disabled", true);
        $(searchForm.requestedDateFrom_M).prop("disabled", true);
        $(searchForm.requestedDateFrom_D).prop("disabled", true);
        $img_requestedDateFrom_calender.hide();
        $(searchForm.requestedDateTo_Y).prop("disabled", true);
        $(searchForm.requestedDateTo_M).prop("disabled", true);
        $(searchForm.requestedDateTo_D).prop("disabled", true);
        $img_requestedDateTo_calender.hide();
    } else {
        //日付範囲指定
        $(searchForm.requestedDateFrom_Y).prop("disabled", false);
        $(searchForm.requestedDateFrom_M).prop("disabled", false);
        $(searchForm.requestedDateFrom_D).prop("disabled", false);
        $img_requestedDateFrom_calender.show();
        $(searchForm.requestedDateTo_Y).prop("disabled", false);
        $(searchForm.requestedDateTo_M).prop("disabled", false);
        $(searchForm.requestedDateTo_D).prop("disabled", false);
        $img_requestedDateTo_calender.show();
    }
}

/**
 * 回答希望日・指定の変更時処理。
 */
function asChangeIsShowResponseDateMethod() {
    const $img_responseDateFrom_calender = $("#img_responseDateFrom_calender");
    const $img_responseDateTo_calender = $("#img_responseDateTo_calender");
    if ($(searchForm.isShowResponseDateMethod).filter(":checked").val() === "0") {
        //指定なし
        $(searchForm.responseDateFrom_Y).prop("disabled", true);
        $(searchForm.responseDateFrom_M).prop("disabled", true);
        $(searchForm.responseDateFrom_D).prop("disabled", true);
        $img_responseDateFrom_calender.hide();
        $(searchForm.responseDateTo_Y).prop("disabled", true);
        $(searchForm.responseDateTo_M).prop("disabled", true);
        $(searchForm.responseDateTo_D).prop("disabled", true);
        $img_responseDateTo_calender.hide();
    } else {
        //日付範囲指定
        $(searchForm.responseDateFrom_Y).prop("disabled", false);
        $(searchForm.responseDateFrom_M).prop("disabled", false);
        $(searchForm.responseDateFrom_D).prop("disabled", false);
        $img_responseDateFrom_calender.show();
        $(searchForm.responseDateTo_Y).prop("disabled", false);
        $(searchForm.responseDateTo_M).prop("disabled", false);
        $(searchForm.responseDateTo_D).prop("disabled", false);
        $img_responseDateTo_calender.show();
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
    aspit.saveCookie("displayOrder", $(searchForm.displayOrder).filter(":checked").val());

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //依頼日：半角変換処理
    aspit.modifyZenkakuToHankaku($("#requestedDateFrom_Y"));
    aspit.modifyZenkakuToHankaku($("#requestedDateTo_Y"));
    //依頼日：日付妥当性チェック・日付大小チェック
    if ($(searchForm.isShowRequestedDateMethod).filter(":checked").val() !== "0") {
        //日付妥当性チェック
        if (!aspit.validateDateByPrefix("requestedDateFrom", "依頼日", false, false)) {
            return false;
        }
        if (!aspit.validateDateByPrefix("requestedDateTo", "依頼日", false, false)) {
            return false;
        }
        //日付大小チェック
        if (!aspit.validateCompareDateByPrefix("requestedDateFrom", "requestedDateTo", "依頼日")) {
            return false;
        }
    }

    //回答希望日：半角変換処理
    aspit.modifyZenkakuToHankaku($("#responseDateFrom_Y"));
    aspit.modifyZenkakuToHankaku($("#responseDateTo_Y"));
    //回答希望日：日付妥当性チェック・日付大小チェック
    if ($(searchForm.isShowResponseDateMethod).filter(":checked").val() !== "0") {
        //日付妥当性チェック
        if (!aspit.validateDateByPrefix("responseDateFrom", "回答希望日", false, false)) {
            return false;
        }
        if (!aspit.validateDateByPrefix("responseDateTo", "回答希望日", false, false)) {
            return false;
        }
        //日付大小チェック
        if (!aspit.validateCompareDateByPrefix("responseDateFrom", "responseDateTo", "回答希望日")) {
            return false;
        }
    }

    //企業担当者：最大長チェック(最大255文字)
    const $kigyoRepresentative = $("#kigyoRepresentative");
    if ($kigyoRepresentative.length) {
        if (!aspit.validateMaxLength($kigyoRepresentative, "企業担当者", 500)) {
            return false;
        }
    }

    //得意先(コード)：半角変換処理・最大桁数チェック(最大8桁)
    const $regularClientCode = $("#regularClientCode");
    if ($regularClientCode.length) {
        aspit.modifyZenkakuToHankaku($regularClientCode);
        if (!aspit.validateNumeric($regularClientCode, "得意先", 8, 0)) {
            return false;
        }
    }

    //得意先(名称)：最大長チェック(最大50桁)
    const $regularClientName = $("#regularClientName");
    if ($regularClientName.length) {
        if (!aspit.validateMaxLength($regularClientName, "得意先", 50)) {
            return false;
        }
    }

    //商品名(コード)：半角変換処理・最大桁数チェック(最大8桁)
    const $productCode = $("#productCode");
    if ($productCode.length) {
        aspit.modifyZenkakuToHankaku($productCode);
        if (!aspit.validateNumeric($productCode, "商品名", 8, 0)) {
            return false;
        }
    }
    //商品名(名称)：最大長チェック(最大50桁)
    const $productName = $("#productName");
    if ($productName.length) {
        if (!aspit.validateMaxLength($productName, "商品名", 50)) {
            return false;
        }
    }

    //申請No：半角変換処理
    const $applicationNo = $("#applicationNo");
    aspit.modifyZenkakuToHankaku($applicationNo);
    //申請No(コード)：最大桁数チェック(最大8桁)
    if ($applicationNo.length) {
        if (!aspit.validateNumeric($applicationNo, "申請No", 8, 0)) {
            return false;
        }
    }

    //状態：1つ以上チェックがついている事
    if ($("#statusArea").find("input.status-check:checked").length === 0) {
        alert("状態は1つ以上選択してください。");
        return false;
    }

    //チェックOK
    return true;
}

/**
 * loadMeisai用のページネーション開始処理。
 *\
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadMeisai(vPaginatorName) {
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
 * 仕入先担当者一括設定ボタン押下時処理。
 */
function asOnClick_bulkSetShiiresakiRepresentativeBtn() {

    if (!confirm("仕入先担当者を一括設定します。よろしいですか。")) {
        return;
    }
    isModified_meisaiForm = true;

    // 一括設定のセレクトボックスの値を取得
    const bulkValue = $("#bulkSetShiiresakiRepresentativeSelect").val();

    // 各セレクトボックスに一括設定の値を設定
    $("#detailTable_loadMeisai tbody .shiiresakiRepresentativeLoadMeisai").val(bulkValue);
}

//endregion

//region updateRecords用の関数（更新処理）

/**
 * updateRecordsボタン押下時処理。
 */
function asOnClick_updateRecords() {
    asHideMainMessage();

    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    as_updateRecords(aspit.getFormData(meisaiForm, null, null));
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
        name: "as_updateRecords"
        , url: URL_UPDATE_RECORDS
        , data: vData
        , success: json => { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            //検索条件入力部非表示化
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
