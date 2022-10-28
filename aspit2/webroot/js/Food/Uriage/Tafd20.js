/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global scrollForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_MEISAI_FOR_APPEND: false */
/*global URL_UPDATE: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。

/**
 * 「日報内訳・明細入力(POS非連動)」画面用JavaScriptファイル
 *
 * @version  Rev 22.10.12 V2A9-306 売上日報入力の機能追加 新規作成 by 村山
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} protoCodeFrom
 * @property {Object} protoCodeTo
 * @property {Object} protoCodeList
 * @property {Object} protoCodeMethod
 * @property {Object} pageLimit
 */

//DateObj
var dateTargetDate;
//編集フラグ
var isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
var dfd_tenpoPkey;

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

    //店舗セレクト用
    var tenpoCriteriaFactory = function () {
        return {"kigyoCode": 0};
    };
    dfd_tenpoPkey = aspit.createSelectboxDeferred("tenpo", "#tenpoPkey", "pkey", "name", tenpoCriteriaFactory, "0", false);
// //店舗セレクトの変更イベント
//     $(document).on("change", "#tenpoPkey");

    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpoPkey", "pkey", "name", tenpoCriteriaFactory);

    if (!$("#criteriaTable").length) {
        //TODO: エラー画面で必要な処理がある場合ここに実装が必要です。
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
                asOnClick_update();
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
                $(meisaiForm).find("input.delete").prop("checked", true);
                break;
            case "loadMeisai_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.delete").prop("checked", false);
                break;
            case "img_targetDate_calender":
                //売上日（抽出条件コンテンツ・カレンダー） '%>
                dateTargetDate.openCalendar();
                //aspit.choiceDate(vDate);
                break;
            default:
                if ($(this).hasClass("action-add-koguchi-denpyo")) {
                    asAddKoguchiDenpyo($(this));
                } else if ($(this).hasClass("action-add-koguchi-meisai")) {
                    asAddKoguchiMeisai($(this));
                }
        }

        //行削除ボタン押下時
        if ($(this).hasClass('deleteRowButton')) {
            //行を非表示にする
            $(this).closest("tr").addClass('display-none');
            //合計件数表示処理
            asChangeTotalKensu($(this));
            //合計件数計算処理
            asCaluculateTotalAmount($(this));
            //合計金額表示処理
            asCaluculateTotalPrice($(this));
        }

        //行追加ボタン押下時
        if ($(this).hasClass('addRowButton')) {
            //行追加処理
            asOnClickAddRowButton($(this));
            //合計件数計算処理
            asCaluculateTotalAmount($(this));
            //合計件数表示処理
            asChangeTotalKensu($(this));
        }

        $(this).change(function() {
            //合計件数表示処理
            asChangeTotalKensu($(this));
            //合計金額表示処理
            asCaluculateTotalPrice($(this));
        });

        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });


    /*--------------------
 * テキストボックスの値が変更されたとき
 */
    $(document).on("change", ".meisaiAmount", function () {
        //合計件数計算処理
        asCaluculateTotalAmount($(this));
    });
    $(document).on("change", ".meisaiPrice", function () {
        //合計金額表示処理
        asCaluculateTotalPrice($(this));
    });

    $(document).on("change", ".kensuInput", function () {
        //合計金額表示処理
        asChangeTotalKensu($(this));
    });

    /*--------------------
     * TODO: 動作確認のためのダミーボタン用・後で消してください
     */
    $("#dummy_loadMeisai").click(function () {
        asOnClick_loadMeisai();
    });


    /*--------------------
     * DateObj取得
     */
    dateTargetDate = aspit.getDateObj("targetDate", "売上日");
    // dateTargetDate.minYear = MIN_YEAR;
    // dateTargetDate.maxYear = MAX_YEAR;
    dateTargetDate.layerLevel = 1;
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    /*--------------------
     * 検索レイヤ表示用
     */

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=protoCodeMethod]", asChangeProtoCodeMethod);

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
    $(document).on("change", "#meisaiForm input", function () {
        isModified_meisaiForm = true;
    });

    /*--------------------
     * スクロールイベント割り当て
     *
     * ※スマートフォンの場合のみ有効
     */
    if (aspit.isSmartphone()) {
            $(document).scroll(function () {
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
    //$(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    $(searchForm.uriageDate).val([aspit.loadCookie("uriageDate", 10)]);
    //$(searchForm.tenpo).val([aspit.loadCookie("tenpo", 10)]);

    //表示制御
    asToggleSearchBlock(true);
    asChangeProtoCodeMethod();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandDummy").removeClass("display-none");
    }

    //セレクトボックス全部クリア
    $("#tenpoPkey").empty();
    //  $("#tenpoPkey, #shiiresakiCode, #daibunruiCode").empty();
    //セレクトボックス初期化処理
    //店舗＆大分類初期化
    //->店舗終了後に仕入先初期化
    //->全て終了後に処理待ち画像非表示化
    jQuery.when(dfd_tenpoPkey())
        .always(aspit.closeLoadingWait);

    //セレクトボックス初期化処理
    //TODO: 下記の例のように、aspit.closeLoadingWait()が初期処理の最後にどこかで呼び出されるように実装する必要があります。
    //TODO: 例１）セレクトボックスがある場合(通常)
    //TODO:       →下記のように.then()でメソッドチェーン。
    //TODO:     dfd_kigyo()
    //TODO:         .then(dfd_tenpo)
    //TODO:         .then(dfd_bumon)
    //TODO:         .fail(function () {
    //TODO:             asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    //TODO:         })
    //TODO:         .always(aspit.closeLoadingWait);
    //TODO: 例２）セレクトボックス初期化後に検索処理を走らせる場合
    //TODO:       →done()で検索処理を呼び、そっちで待ち合わせ画像を非表示化。
    //TODO:     dfd_kigyo()
    //TODO:         .then(dfd_tenpo)
    //TODO:         .then(dfd_bumon)
    //TODO:         .done(function () {
    //TODO:             if (INITIALIZE_SEARCH_FLAG && !vResetFlg) {
    //TODO:                 asInitialize_loadMeisai();
    //TODO:             } else {
    //TODO:                 aspit.closeLoadingWait();
    //TODO:             }
    //TODO:         })
    //TODO:         .fail(function () {
    //TODO:             asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    //TODO:             aspit.closeLoadingWait();
    //TODO:         });
    //TODO: 例３）セレクトボックスが無い場合
    //TODO:       →セレクトボックス初期化は無いので、直で待ち合わせ画像非表示化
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "日報内訳・明細入力(POS非連動)"))) {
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

//region index用の関数（初期表示画面）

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
 * 表内の行追加処理
 * @param {object} vObj イベントの起点のオブジェクト
 */
function asOnClickAddRowButton(vObj) {

    //var meisaiKubun = vObj.closest("table").data('meisaikubun');
    var categoryId = vObj.closest("table").data('caregoryId');

    var $tr = $("#sub_meisaiAddRowTable_" + categoryId).find("tbody").find("tr").clone();
    var index = vObj.closest("table").find(".meisaiPrice").length;

    //行追加するtrのname、idにindexを付与
    $tr.find(".meisaiName").attr({
        "name": "meisaiAddRowName_" + categoryId + '_' + index,
        "id": "meisaiAddRowName_" + categoryId + '_' + index
    });
    $tr.find(".meisaiKensu").attr({
        "name": "meisaiAddRowKensu_" + categoryId + '_' + index,
        "id": "meisaiAddRowKensu_" + categoryId + '_' + index
    });

    $tr.find(".meisaiPrice").attr({
        "name": "meisaiAddRowPrice_" + categoryId + '_' + index,
        "id": "meisaiAddRowPrice_" + categoryId + '_' + index
    });
    $tr.find(".meisaiBikou").attr({
        "name": "meisaiAddRowBikou_" + categoryId + '_' + index,
        "id": "meisaiAddRowBikou_" + categoryId + '_' + index
    });

    vObj.closest("table").find("tbody").append($tr);
}

/**
 * 表内の合計件数計算処理
 * @param {object} $vObj イベントの起点のjQueryオブジェクト
 */
function asCaluculateTotalAmount($vObj) {
    var $table = $vObj.closest("table");   //親テーブルをもってきておく
    var xAmountSum = 0;
    if ($table.data("amountEditable")) {
        $table.find("tbody").find("tr:not(.display-none)").find(".meisaiAmount").each(function() {    //非表示行を除く明細金額を取得してjQueryのeach()で繰り返し処理
            var xAmount = $(this).val();
            if (aspit.isValidNumeric(xAmount)) {
                xAmountSum += (xAmount - 0);
            }
        });
    } else {
        xAmountSum = $table.find("tbody").find("tr:not(.display-none)").find(".deleteRowButton").length
    }
    $table.find("tfoot").find(".total-amount").text(aspit.numberFormat(xAmountSum));
}

/**
 * 表内の合計金額計算処理
 * @param {object} vObj イベントの起点のオブジェクト
 */
function asCaluculateTotalPrice(vObj) {
    var $table = vObj.closest("table");   //親テーブルをもってきておく
    var xPriceSum = 0;
    $table.find("tbody").find("tr:not(.display-none)").find(".meisaiPrice").each(function() {    //非表示行を除く明細金額を取得してjQueryのeach()で繰り返し処理
        var xPrice = $(this).val();
        if (aspit.isValidNumeric(xPrice)) {
            xPriceSum += (xPrice - 0);
        }
    });
    $table.find("tfoot").find(".total-price").text(aspit.numberFormat(xPriceSum));
}

// //todo:ソフトウェアキーボード
// function asOnchangeTest() {
//     if (!aspit.bindInputNumber($("#test01"), $("#test02"), "明細金額", 11)) {
//         aspit.log("総売上の紐づけ失敗？", "明細表示？");
//         alert("0001");
//     }
// }

/**
 * 表内の合計件数計算処理
 * @param {object} vButton イベントの起点のオブジェクト
 */
function asChangeTotalKensu(vButton) {
    var $table = vButton.closest("table");
    asTotalKensu($table);
}
/**
 * 表内の合計件数計算処理
 * @param {object} vTable イベントの起点のオブジェクト
 */
function asTotalKensu(vTable) {
    var meisaiRowLength = vTable.find("tr:not(.display-none)").find('.kensuInput');

    if (meisaiRowLength.length === 0) {
        var xMeisaiTotal = vTable.find("tbody").find("tr:not(.display-none)").find(".meisaiPrice").length;
        if (xMeisaiTotal !== 0) {
            vTable.find(".total-kensu").text(aspit.numberFormat(xMeisaiTotal));
        } else {
            vTable.find(".total-kensu").text(aspit.numberFormat(1));
        }
    } else {
        var xKensuSum = 0;
        vTable.find("tbody").find("tr:not(.display-none)").find(".kensuInput").each(function() {    //非表示行を除く明細金額を取得してjQueryのeach()で繰り返し処理
            var xKensu = $(this).val();
            if (aspit.isValidNumeric(xKensu)) {
                xKensuSum += (xKensu - 0);
            }
        });
        vTable.find("tfoot").find(".total-kensu").text(aspit.numberFormat(xKensuSum));
    }
}

/**
 * コード・指定方法の変更時処理。
 */
function asChangeProtoCodeMethod() {  /*
    var $protoCodeRangeArea = $("#protoCodeRangeArea");
    var $protoCodeListArea = $("#protoCodeListArea");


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
     */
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
    //TODO:今のところ使わない検証ばかり
    /*
    if (!afValidate_loadMeisai()) {
        return;
    }
    */

    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());

    aspit.saveCookie("UriageDate", $(searchForm.UriageDate).val());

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
    var protoCodeMethod = $(searchForm.protoCodeMethod).filter(":checked").val();
    var $protoCodeFrom = $(searchForm.protoCodeFrom);
    var $protoCodeTo = $(searchForm.protoCodeTo);
    var $protoCodeList = $(searchForm.protoCodeList);
    switch (protoCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($protoCodeFrom, "コード", 8)) {
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.validateNumericCode1($protoCodeFrom, "コード", 8)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($protoCodeFrom, "コード(開始)", 8)) {
                return false;
            }
            if (!aspit.validateNumericCode1($protoCodeTo, "コード(終了)", 8)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($protoCodeFrom, $protoCodeTo, "コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            var protoCodeList = aspit.zenkakuToHankaku($protoCodeList.val());
            var xArray = protoCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $protoCodeList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (var xIdx = 0; xIdx < xArray.length; xIdx++) {
                var xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "コード"));
                        aspit.setFocus($protoCodeList);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, name, 1));
                        aspit.setFocus($protoCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 8)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "半角8文字"));
                        aspit.setFocus($protoCodeList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 200) {
                alert("200件まで指定可能です");
                aspit.setFocus($protoCodeList);
                return false;
            }
            $protoCodeList.val(xArray.join("\n"));
            break;
    }
    var $protoName = $("#protoName");
    if ($protoName.length) {
        //名称：最大長チェック(最大30桁)
        if (!aspit.validateMaxLength($protoName, "名称", 30)) {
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
    var xPrevValue = vObj.prevValue;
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
//TODO:日付チェックは必要
function afValidateMeisai_loadMeisai() {
    var $obj;
    var detailCount = $("#detailCount").val() - 0;
    var xIdx;
    for (xIdx = 0; xIdx < detailCount; xIdx++) {
        //名称：最大長チェック(最大30桁)
        $obj = $("#name_" + xIdx);
        if (!aspit.validateMaxLength($obj, "名称", 30)) {
            return false;
        }

        //数量：数値チェック(整数8桁・最小値・最大値)
        $obj = $("#amount_" + xIdx);
        if (!aspit.validateNotEmpty($obj, "数量")) {
            return false;
        }
        if (!aspit.validateNumeric($obj, "数量", 8, 0, minAmount, maxAmount)) {
            return false;
        }

        //倍率：数値チェック(整数4桁,小数3桁)
        $obj = $("#rate_" + xIdx);
        if (!aspit.validateNotEmpty($obj, "倍率")) {
            return false;
        }
        if (!aspit.validateNumeric($obj, "倍率", 4, 3)) {
            return false;
        }

        //ファイル名：最大長チェック(最大100桁)
        $obj = $("#fileName_" + xIdx);
        if (!aspit.validateFileName($obj, "ファイル名", 100)) {
            return false;
        }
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
    //コマンドボタンを非表示
    $("#commandUpdate").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //スマートフォン用の明細追加可否フラグを初期化
    appendable_loadMeisai = false;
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
            //スマートフォン用の明細追加可否フラグを立てる
            appendable_loadMeisai = true;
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

    //合計件数表示
    $(".table-category").each(function() {
        //合計件数
        asTotalKensu($(this));
        //合計件数計算処理
        asCaluculateTotalAmount($(this));
        //合計金額
        asCaluculateTotalPrice($(this));
    });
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

//region スマートフォンの場合のみ有効な関数（明細画面）

//同時実行抑止のための、明細追加可否フラグ
var appendable_loadMeisai = false;

/**
 * loadMeisai用のスクロール時処理
 */
function asScroll_loadMeisai() {
    if (aspit.isSmartphone()) {
        var $window = $(window);
        if (appendable_loadMeisai) {
            if ($(document).height() - $window.height() <= $window.scrollTop()) {
                //画面下端への到達時
                var randomTimeout = Math.random() * 10 + 1;
                setTimeout(function () {
                    if (appendable_loadMeisai) {
                        if ($(scrollForm).length) {
                            appendable_loadMeisai = false;
                            //明細データの追加処理呼び出し
                            as_loadMeisai_forAppend(aspit.getFormData(scrollForm, null, "next"));
                        }
                    }
                }, randomTimeout);
            }
        }
        //ボタン領域の表示位置制御
        $("#buttonArea_loadMeisai").toggleClass("bottom-fixed", $window.scrollTop() > 40);
    }
}

/**
 * loadMeisai用の明細データの追加処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadMeisai_forAppend(vData) {
    var $loadingWait = $("#loadingWait_loadMeisai");
    var $endBlock = $("#endBlock_loadMeisai");
    //明細部処理待ち画像表示
    $loadingWait.removeClass("display-none");
    //Ajax呼び出し
    aspit.ajaxHtml({
        name: "as_loadMeisai_forAppend"
        , url: URL_LOAD_MEISAI_FOR_APPEND
        , data: vData
        , success: function (responseHtml) {
            var $temp = $("<div>").append(responseHtml);
            var resultCode = $temp.find(".resultCode").val() - 0;
            var page = $temp.find(".page").val() - 0;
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
        }
        , error: function () {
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
    var message = getAspitMessage(code);
    asShowMainMessage(message);
    asToggleSearchBlock(false);
}

//endregion

//endregion

//region 行追加関連の関数

/**
 * 小口伝票用の伝票追加ボタン押下時の処理
 *
 * @param {object} $button 伝票追加ボタンのjQueryオブジェクト
 */
function asAddKoguchiDenpyo($button) {
    var $table = $button.closest("table");
    var $tr = $("#tbodyAddDenpyoBase").find("tr").clone();
    var index = $button.data("index") + 1;

    //行追加対象に識別情報設定
    $tr.addClass("koguchi-denpyo-add-" + index);
    $tr.find(".koguchiBuyFrom").attr({
        "name": "koguchiAddBuyFrom_" + index,
        "id": "koguchiAddBuyFrom_" + index
    });

    $table.find("tbody").append($tr);
    $button.data("index", index);
}

/**
 * 小口伝票用の明細追加ボタン押下時の処理
 *
 * @param {object} $button 明細追加ボタンのjQueryオブジェクト
 */
function asAddKoguchiMeisai($button) {
    var $table = $button.closest("table");
    var baseClass = $button.closest("tr").attr("class");
    var $tr = $("#tbodyAddMeisaiBase").find("tr").clone();
    var index = $table.find("tr." + baseClass).length;
    //行追加対象に識別情報設定
    $tr.addClass(baseClass);
    $tr.find(".meisaiKamoku").attr({
        "name": "koguchiAddKamoku_" + index,
        "id": "koguchiAddKamoku_" + index
    });
    $tr.find(".meisaiAmount").attr({
        "name": "koguchiAddAmount_" + index,
        "id": "koguchiAddAmount_" + index
    });
    $tr.find(".meisaiPrice").attr({
        "name": "koguchiAddPrice_" + index,
        "id": "koguchiAddPrice_" + index
    });
    $tr.find(".meisaiItem").attr({
        "name": "koguchiAddItem_" + index,
        "id": "koguchiAddItem_" + index
    });
    $table.find("tr." + baseClass + ":last").after($tr);
    //合計件数計算処理
    asCaluculateTotalAmount($button);
}

//endregion

//region update用の関数（明細登録処理）

/**
 * updateボタン押下時処理。
 */
function asOnClick_update() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_update() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_update()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;



    //更新実行
    as_update(aspit.getFormData(meisaiForm, null, null));
}


/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_update() {
    if (!afValidateMeisai_loadMeisai()) {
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
function as_update(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdate").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_update"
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
            asToggleSearchBlock(false);
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
