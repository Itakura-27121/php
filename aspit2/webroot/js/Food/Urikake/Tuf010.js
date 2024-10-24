/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_LAYER_DETAIL: false */
/*global URL_UPDATE_RECORDS: false */
/*global layerForm_loadLayerDetail: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global isChoai: false */
/*global KIGYO_SHIIRESAKI: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
//TODO: スマートフォン版が無い場合は、スマートフォン専用処理を削除してください。

/**
 * 「売掛照合」画面用JavaScriptファイル
 *
 * @version  Rev 24.10.10 V2A9-1056 売掛照合と買掛照合のPHP化対応（s-1333） 新規作成 by 森口・高柳
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} targetGetsudo
 * @property {Object} targetDateFromTo
 * @property {Object} protoCodeFrom
 * @property {Object} protoCodeTo
 * @property {Object} protoCodeList
 * @property {Object} protoCodeMethod
 * @property {Object} pageLimit
 */

// ポップアップウィンドウ
let windowTjf060;

//DateObj
let targetDateFrom;
let targetDateTo;
//編集フラグ
let isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
let dfd_eigyosho;
let dfd_kigyo;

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
            case "commandLoadLayerDetail":
                //レイヤ表示（コマンドリスト）
                asOnClick_loadLayerDetail();
                break;
            case "commandGotoTjf060_loadLayerDetail":
                //tjf060_売上伝票画面遷移（コマンドリスト）
                asOnClick_gotoTjf060();
                break;
            case "commandIsanClearing_loadLayerDetail":
                //違算消込（コマンドリスト）
                asOnClick_updateRecords();
                break;

            case "commandDummy":
                //ダミー（コマンドリスト）
                alert("コマンド部のダミーです");
                break;
            case "commandUpdate":
                //更新ダミー（コマンドリスト）
                alert("コマンド部の更新ダミーです");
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
            case "loadMeisai_preview":
                //データ出力（明細部）
                //TODO: 明細部の帳票出力実装時、以下のような感じのメソッドで呼ぶこと
                //asOnClick_meisaiPreview();
                asShowMainMessage("データ出力を使う場合、asOnClick_meisaiPreview()のようなメソッドを呼ぶように要修正");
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
            case "img_targetDateFrom_calender":
                //仕入実績期間（開始日）（抽出条件コンテンツ・カレンダー）
                targetDateFrom.openCalendar();
                break;
            case "img_targetDateTo_calender":
                //対象期間（抽出条件コンテンツ・カレンダー）
                targetDateTo.openCalendar();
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
    $("#dummy_loadLayerDetail").click(function () {
        asOnClick_loadLayerDetail();
    });
    $(document).on("click", "#actionInsert_loadLayerDetail", function () {
        alert("ダミーです");
    });
    $("#dummy_gotoTjf060").click(function () {
        asOnClick_gotoTjf060();
    });


    /*--------------------
     * DateObj取得
     */
    aspit.setCalenderCallChangeEvent();
    /*

    TODO: カレンダーを扱う場合、基本的に「aspit.setCalenderCallChangeEvent()」「aspit.setStandardMinYear()」「aspit.setStandardMaxYear()」を記載する事
    TODO: この３メソッドの後に「aspit.getDateObj()」を記載する事
    aspit.setStandardMinYear(MIN_YEAR);
    aspit.setStandardMaxYear(MAX_YEAR);
    TODO: カレンダーから年月日を取得する例
    targetDate = aspit.getDateObj("targetDate", "年月日", "");
    */
    // 売上日（開始日）
    targetDateFrom = aspit.getDateObj("targetDateFrom", "売上日（開始日）");
    targetDateFrom.minYear = MIN_YEAR;
    targetDateFrom.maxYear = MAX_YEAR;
    // 売上日（終了日）
    targetDateTo = aspit.getDateObj("targetDateTo", "売上日（終了日）");
    targetDateTo.minYear = MIN_YEAR;
    targetDateTo.maxYear = MAX_YEAR;
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    let $eigyosho = $("#eigyosho");
    let eigyoshoCriteriaFactory;
    if ($eigyosho.length) {
        eigyoshoCriteriaFactory = function () {
            return {
                "appendZeroValue": 1,
            };
        };
        dfd_eigyosho = aspit.createSelectboxDeferred("eigyosho", "#eigyosho", "code", "name", eigyoshoCriteriaFactory, "9999",
            false,
            [{
                value: "9999",
                text: "全ての営業所"
            }]);
    }

    let $kigyo = $("#kigyo");
    let kigyoCriteriaFactory;
    if ($kigyo.length) {
        kigyoCriteriaFactory = function () {
            return {
                "isChoai": isChoai ? 1 : 0,
                "kigyoTenpo": KIGYO_SHIIRESAKI
            };
        };
        dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての企業"
        }]);
    }
    /*--------------------
     * 検索レイヤ表示用
     */
    //営業所検索レイヤ
    aspit.addSearchLayer("eigyosho", "#idEigyoshoSearch", 1, "#eigyosho", "code", "name", eigyoshoCriteriaFactory);
    //企業
    aspit.addSearchLayer("kigyo", "#idKigyoSearch", 1, "#kigyo", "code", "name", kigyoCriteriaFactory);

    //TODO この行以降にラジオボタンやセレクトボックスの「change」イベントなどを記載する事
    //TODO ！！！ ボタン押下については、連打対応が必要なため「テキストボタン・画像ボタンのアクション呼び出し」に記載する事 ！！！
    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：検索条件の変更
    $(document).on("change", "input[name=searchConditions]", asChangeSearchConditions);
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=protoCodeMethod]", asChangeProtoCodeMethod);

    $(document).on("change", "#kigyo", asChangeKigyo);

    //検索フォーム：仕入実績期間（開始日）
    $(document).on("change", "#targetDateFrom_Y, #targetDateFrom_M, #targetDateFrom_D", targetDateFrom.setWeekName);
    //検索フォーム：仕入実績期間（終了日）
    $(document).on("change", "#targetDateTo_Y, #targetDateTo_M, #targetDateTo_D", targetDateTo.setWeekName);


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

    //明細部：リンク押下
    $(document).on("click", "#detailTable_loadMeisai span.link-text", (event) => {
        asOnClick_loadLayerDetail($(event.target).data("row-number"));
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
    $("input[name=kingakuDisplayKubun]").val([aspit.loadCookie("kingakuDisplayKubun", 0)]);
    //表示制御
    asToggleSearchBlock(true);
    asChangeProtoCodeMethod();
    asChangeSearchConditions();
    targetDateFrom.setWeekName();
    targetDateTo.setWeekName();
    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandLoadLayerDetail,#commandGotoTjf060,#commandDummy").removeClass("display-none");
    }
    $("#eigyosho, #kigyo").empty();
    dfd_eigyosho()
        .then(dfd_kigyo())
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "売掛照合"))) {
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
 * コード・指定方法の変更時処理。
 */
function asChangeProtoCodeMethod() {
    const $protoCodeRangeArea = $("#protoCodeRangeArea");
    const $protoCodeListArea = $("#protoCodeListArea");
    switch ($(searchForm.protoCodeMethod).filter(":checked").val()) {
        case "1":
        case "3":
            //値指定 or 前方一致
            $(searchForm.protoCodeFrom).prop("disabled", false);
            $(searchForm.protoCodeTo).prop("disabled", true);
            $(searchForm.protoCodeList).prop("disabled", true);
            $protoCodeListArea.hide();
            $protoCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.protoCodeFrom).prop("disabled", true);
            $(searchForm.protoCodeTo).prop("disabled", true);
            $(searchForm.protoCodeList).prop("disabled", false);
            $protoCodeRangeArea.hide();
            $protoCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.protoCodeFrom).prop("disabled", false);
            $(searchForm.protoCodeTo).prop("disabled", false);
            $(searchForm.protoCodeList).prop("disabled", true);
            $protoCodeListArea.hide();
            $protoCodeRangeArea.show();
            break;
    }
}

/**
 * 企業セレクトボックス変更時処理。
 */
//TODO: ▼▼▼controllerに移して、値を入れるだけに修正▼▼▼
function asChangeKigyo() {
    const xKigyoCode = $("#kigyo").val();
    const xTodayYMD = $("#shimeDay-0").val();
    const xShimeYMD = $("#shimeDay-" + xKigyoCode).val();
    let xShimeD = (xShimeYMD.substring(8, 10)) - 0;
    let xShimeGetsudo = "";
    let targetDateFrom = "";
    let targetDateTo = "";
    let kigyoSelectResetFlag = false;
    let kaikakeShimeFlag = false;

    //全ての企業
    if (xKigyoCode === "0") {
        kigyoSelectResetFlag = true;
    }
    //買掛締データがない場合、システム年/システム月と企業締日で判断する
    if (xShimeD === 0) {
        xShimeGetsudo = xTodayYMD.substring(0, 4) + "/" + xTodayYMD.substring(5, 7);
        xShimeD = Number(xShimeYMD);
        if (xShimeD === 99) {
            kigyoSelectResetFlag = true;
        }
        kaikakeShimeFlag = true;
    } else {
        xShimeGetsudo = xShimeYMD.substring(0, 4) + "/" + xShimeYMD.substring(5, 7);
    }


    if (kigyoSelectResetFlag === false) {
        //買掛締めデータがないとき (締日が99の時は全ての企業選択時と同じ処理)
        if (kaikakeShimeFlag) {
            if (xShimeD > xTodayYMD.substring(8, 10)) {
                targetDateFrom = new moment(xShimeGetsudo + "/" + xShimeD).add("days", 1).subtract("months", 2).format("YYYY/MM/DD");
                targetDateTo = new moment(xShimeGetsudo + "/01").subtract("days", 1).format("YYYY/MM/DD");
            } else {
                targetDateFrom = new moment(xShimeGetsudo + "/" + xShimeD).add("days", 1).subtract("months", 1).format("YYYY/MM/DD");
                targetDateTo = new moment(xShimeGetsudo + "/" + xShimeD).format("YYYY/MM/DD");
            }

            //買掛締めデータがあるとき
        } else {
            if (xShimeD === 99) {
                targetDateFrom = new moment(xShimeGetsudo + "/01").add("months", 1).format("YYYY/MM/DD");
                targetDateTo = new moment(xShimeGetsudo + "/01").add("months", 2).subtract("days", 1).format("YYYY/MM/DD");
            } else {
                targetDateFrom = new moment(xShimeGetsudo + "/" + xShimeD).add("months", 1).add("days", 1).format("YYYY/MM/DD");
                targetDateTo = new moment(xShimeGetsudo + "/" + xShimeD).add("months", 1).format("YYYY/MM/DD");
            }
        }
    }

    //fromが参照範囲外の時
    if ((Number(xTodayYMD.substring(0, 4)) - 2) > Number(targetDateFrom.substring(0, 4))) {
        kigyoSelectResetFlag = true;
    }

    //全ての企業選択時・参照範囲外の時・買掛締めデータが存在せず企業締日が99の時
    if (kigyoSelectResetFlag) {
        targetDateFrom = new moment(xTodayYMD.substring(0, 4) + "/" + xTodayYMD.substring(5, 7) + "/01").subtract("months", 1).format("YYYY/MM/DD");
        targetDateTo = new moment(xTodayYMD).format("YYYY/MM/DD");
    }

    $("#targetGetsudo_Y").val(targetDateTo.substring(0, 4));
    $("#targetGetsudo_M").val(targetDateTo.substring(5, 7));
    $("#targetDateFrom_Y").val(targetDateFrom.substring(0, 4));
    $("#targetDateFrom_M").val(targetDateFrom.substring(5, 7));
    $("#targetDateFrom_D").val(targetDateFrom.substring(8, 10));
    $("#targetDateTo_Y").val(targetDateTo.substring(0, 4));
    $("#targetDateTo_M").val(targetDateTo.substring(5, 7));
    $("#targetDateTo_D").val(targetDateTo.substring(8, 10));
}
//TODO: ▲▲▲controllerに移して、値を入れるだけに修正▲▲▲

/**
 * 検索条件（月度/日付）の変更時処理。
 *
 */
function asChangeSearchConditions() {
    let $targetGetsudoArea = $("#targetGetsudo");
    let $targetDateFromToArea = $("#targetDateFromTo");
    let $targetDateToArea = $("#targetDateTo select");
    let $img_targetDateTo_calender = $("#img_targetDateTo_calender");
    let $img_targetDateTo_calender_off = $("#img_targetDateTo_calender_off");
    switch ($(searchForm.searchConditions).filter(":checked").val()) {
        case "1":
            //月度指定
            $targetGetsudoArea.show();
            $targetDateFromToArea.hide();
            break;
        case "2":
            //単日指定
            $targetGetsudoArea.hide();
            $targetDateFromToArea.show();
            $targetDateToArea.prop("disabled", true);
            $img_targetDateTo_calender.hide();
            $img_targetDateTo_calender_off.show();
            break;
        case "3":
            //範囲指定
            $targetGetsudoArea.hide();
            $targetDateFromToArea.show();
            $targetDateToArea.prop("disabled", false);
            $img_targetDateTo_calender.show();
            $img_targetDateTo_calender_off.hide();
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
    aspit.saveCookie("kingakuDisplayKubun", $("input[name=kingakuDisplayKubun]:checked").val());

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    let searchConditions = $(searchForm.searchConditions).filter(":checked").val();
    switch (searchConditions) {
        case "1"://月度指定
            break;
        case "2"://単日指定
            //日付妥当性チェック
            if (!aspit.validateDateByPrefix("targetDateFrom", "売上日", false, true)) {
                return false;
            }
            break;
        case "3"://範囲指定
            //日付妥当性チェック
            if (!aspit.validateDateByPrefix("targetDateFrom", "売上日(開始日)", false, true)) {
                return false;
            }
            if (!aspit.validateDateByPrefix("targetDateTo", "売上日(終了日)", false, true)) {
                return false;
            }
            //大小比較チェック
            if (!aspit.validateCompareDateByPrefix("targetDateFrom", "targetDateTo", "売上日")) {
                return false;
            }
            //範囲チェック
            if (!aspit.validateRangeDateByPrefix("targetDateFrom", "targetDateTo", 1, "years", "売上日")) {
                return false;
            }
            break;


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
    const xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisai_loadMeisai()) {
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
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisai_loadMeisai() {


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

//endregion

//region loadLayerDetail用の関数（詳細レイヤ）

/**
 * loadLayerDetailボタン押下時処理。
 */
function asOnClick_loadLayerDetail(rowNumber) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 必要ならば、確認メッセージ表示
    //if (isModified_meisaiForm) {
    //    if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
    //        return;
    //    }
    //}
    //isModified_meisaiForm = false;

    //レイヤ表示
    const xMergeData = [{"name": "rowNumber", "value": rowNumber}];
    as_loadLayerDetail(aspit.getFormData(meisaiForm, xMergeData));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerDetail(vData) {
    //TODO: 以下はレイヤレベル１の場合
    const xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
    //TODO: 必要ならば、明細Divをクリア・非表示
    //$("#resultContainer").empty().hide();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerDetail"
        , url: URL_LOAD_LAYER_DETAIL
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerDetail").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);
                asChangeDifferenceInfoClass();
                asAddComma();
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

/**
 * 差異あり項目の背景色変更処理
 *
 * ・出荷情報と買掛情報に差異がある場合、背景色を変更する。
 */
function asChangeDifferenceInfoClass() {
    const xShukkaIdList = ["shukkaKingaku_", "shukkaAmount_", "shukkaTanka_", "shukkaTax_", "shukkaTaxRate_"];
    const xKaikakeIdList = ["kaikakeKingaku_", "kaikakeAmount_", "kaikakeTanka_", "kaikakeTax_", "kaikakeTaxRate_"];

    let rowCount = $("#detailTable_loadLayerDetail>tbody>tr").length;
    // 2行で1データのため
    rowCount = Math.floor(rowCount / 2);

    for (let xRow = 0; xRow < rowCount; xRow++) {
        for (let xIdx = 0; xIdx < 5; xIdx++) {
            const xShukkaId = xShukkaIdList[xIdx] + xRow;
            const xKaikakeId = xKaikakeIdList[xIdx] + xRow;
            const $shukkaInfo = $("#" + xShukkaId);
            const $kaikakeInfo = $("#" + xKaikakeId);
            if ($shukkaInfo.text() !== $kaikakeInfo.text()) {
                $shukkaInfo.addClass("difference-item");
                $kaikakeInfo.addClass("difference-item");
            }
        }
    }
}

/**
 * カンマ付与処理
 */
function asAddComma() {
    // 差異税抜金額
    const differenceTaxExcluded = $("#differenceTaxExcluded");
    if (!isNaN(parseInt(differenceTaxExcluded.text()))) {
        differenceTaxExcluded.text(aspit.numberFormat(parseInt(differenceTaxExcluded.text())));
    }

    // 差異消費税
    const differenceTax = $("#differenceTax");
    if (!isNaN(parseInt(differenceTax.text()))) {
        differenceTax.text(aspit.numberFormat(parseInt(differenceTax.text())));
    }

    // 明細データ
    let rowCount = $("#detailTable_loadLayerDetail>tbody>tr").length;
    // 2行で1データのため
    rowCount = Math.floor(rowCount / 2);
    for (let xRow = 0; xRow < rowCount; xRow++) {

        let shukkaKingaku = $("#shukkaKingaku_" + xRow);
        let differenceKingaku = $("#differenceKingaku_" + xRow);
        let shukkaAmount = $("#shukkaAmount_" + xRow);
        let irisu = $("#irisu_" + xRow);
        let shukkaTanka = $("#shukkaTanka_" + xRow);
        let kaikakeKingaku = $("#kaikakeKingaku_" + xRow);
        let kaikakeAmount = $("#kaikakeAmount_" + xRow);
        let kaikakeTanka = $("#kaikakeTanka_" + xRow);
        // 出荷金額
        if (!isNaN(parseInt(shukkaKingaku.text()))) {
            shukkaKingaku.text(aspit.numberFormat(parseInt(shukkaKingaku.text())));
        }
        // 差異金額
        if (!isNaN(parseInt(differenceKingaku.text()))) {
            differenceKingaku.text(aspit.numberFormat(parseInt(differenceKingaku.text())));
        }
        // 出荷量
        shukkaAmount.text(aspit.numberFormat(parseInt(shukkaAmount.text()), 3));
        // 入数
        irisu.text(aspit.numberFormat(parseInt(irisu.text()), 3));
        // 出荷単価
        if (!isNaN(parseInt(shukkaTanka.text()))) {
            shukkaTanka.text(aspit.numberFormat(parseInt(shukkaTanka.text()), 2));
        }
        // 買掛金額
        if (!isNaN(parseInt(kaikakeKingaku.text()))) {
            kaikakeKingaku.text(aspit.numberFormat(parseInt(kaikakeKingaku.text())));
        }
        // 買掛量
        kaikakeAmount.text(aspit.numberFormat(parseInt(kaikakeAmount.text()), 3));
        // 買掛単価
        if (!isNaN(parseInt(kaikakeTanka.text()))) {
            kaikakeTanka.text(aspit.numberFormat(parseInt(kaikakeTanka.text()), 2));
        }
    }
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowLayerMessage(vMessage) {
    $("#messageText_loadLayerDetail").html(aspit.lfToBr(vMessage));
    $("#messageContainer_loadLayerDetail").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 */
function asHideLayerMessage() {
    $("#messageText_loadLayerDetail").empty();
    $("#messageContainer_loadLayerDetail").addClass("display-none");
}

//endregion

//region updateRecords用の関数（違算消込処理）

/**
 * updateRecordsボタン押下時処理。
 */
function asOnClick_updateRecords() {
    asHideLayerMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    const xMessage = "精算仕入日・買掛量・買掛単価に合わせて、売上日・出荷量・出荷単価を訂正します";
    if (!confirm(xMessage)) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    as_updateRecords(aspit.getFormData(layerForm_loadLayerDetail, null, null));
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
    $("#detailArea_loadLayerDetail").empty().hide();
    asHideLayerMessage();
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
            asShowLayerMessage(json.resultMessage);
        }
        , error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowLayerMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: () => { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region gotoTjf060用の関数（TJF060への画面遷移）

/**
 * gotoTjf060ボタン押下時処理。
 */
function asOnClick_gotoTjf060() {
    if (afConfirmForPageClosing()) {
        //ポップアップ表示
        windowTjf060 = aspit.openWindow(URL_BLANK, "windowTjf060", 1250, 750);
        $("#tjf060Form").submit();
    }
}

//endregion
