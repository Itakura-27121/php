/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_UPDATE_RECORDS: false */

/*global MIN_YEAR: false */
/*global MAX_YEAR: false */

/**
 * 「店舗毎単価設定（仕入先食材マスタ）」画面用JavaScriptファイル
 *
 * @version  Rev 23.6.20  V2A9-488 トーホー様買掛システム（1次フェーズ） 新規作成 by 川村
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
let applyStartDate;
let applyEndDate;
let newTankaStartDate;
let dateObj_loadMeisai = [];

//編集フラグ
let isModified_meisaiForm;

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
            case "commandUpdateRecords":
                //更新（コマンドリスト）
                asOnClick_updateRecords();
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                asToggleSearchBlock();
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
            case "loadMeisai_reflect":
                //ページ内全明細一括反映（明細部）
                asOnClick_copyToCurrentPage();
                break;
            case "loadMeisai_reflectAll":
                //全明細一括反映（明細部）
                asOnClick_copyToAllPage();
                break;
            case "img_applyStartDate_calender":
                //適用開始日（カレンダー）
                applyStartDate.openCalendar();
                break;
            case "img_applyEndDate_calender":
                //適用終了日（カレンダー）
                applyEndDate.openCalendar();
                break;
            case "img_newTankaStartDate_calender":
                //新単価開始日（カレンダー）
                newTankaStartDate.openCalendar();
                break;
            default:
                if (!this.id.indexOf("actionAdd")) {
                    //明細：追加
                    asOnClick_addRow(this);
                } else if (!this.id.indexOf("actionCancel")) {
                    //明細：キャンセル
                    asOnClick_cancelRow(this);
                } else if (!this.id.indexOf("actionCopy")) {
                    //明細：反映
                    asOnClick_copyRow(this);
                } else if (!this.id.indexOf("img_applyStartDate")) {
                    //明細：適用開始日（カレンダー）
                    asOnClick_openCalendar_loadMeisai(this);
                } else if (!this.id.indexOf("img_applyEndDate")) {
                    //明細：適用終了日（カレンダー）
                    asOnClick_openCalendar_loadMeisai(this);
                } else if (!this.id.indexOf("img_newTankaStartDate")) {
                    //明細：新単価開始日（カレンダー）
                    asOnClick_openCalendar_loadMeisai(this);
                }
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
    applyStartDate = aspit.getDateObj("applyStartDate", "適用開始日");
    applyEndDate = aspit.getDateObj("applyEndDate", "適用終了日");
    newTankaStartDate = aspit.getDateObj("newTankaStartDate", "新単価開始日");

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=protoCodeMethod]", asChangeProtoCodeMethod);

    //反映情報入力部：取扱開始日
    $(document).on("change", "#applyStartDate_Y, #applyStartDate_M, #applyStartDate_D", applyStartDate.setWeekName);
    //反映情報入力部：取扱終了日
    $(document).on("change", "#applyEndDate_Y, #applyEndDate_M, #applyEndDate_D", applyEndDate.setWeekName);
    //反映情報入力部：新単価開始日
    $(document).on("change", "#newTankaStartDate_Y, #newTankaStartDate_M, #newTankaStartDate_D", newTankaStartDate.setWeekName);
    //反映情報入力部：店舗単価計算
    $(document).on("change", "#honbuTanka, #tenpoTanka, #tenpoTankaKubun", asChange_tenpoTanka);
    //反映情報入力部：新店舗単価計算
    $(document).on("change", "#newHonbuTanka, #newTenpoTanka, #newTenpoTankaKubun", asChange_newTenpoTanka);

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
    //明細部：取扱開始日・取扱終了日・新単価開始日
    $(document).on("change", "#detailTable_loadMeisai .nengappi-year, #detailTable_loadMeisai .nengappi-month, #detailTable_loadMeisai .nengappi-day",
        function () {
            asChange_nengappi_loadMeisai(this);
        });
    //明細部：店舗単価計算
    $(document).on("change", "#detailTable_loadMeisai [id^='honbuTanka_'], #detailTable_loadMeisai [id^='tenpoTanka_'], #detailTable_loadMeisai [id^='tenpoTankaKubun_']",
        function () {
            asChange_tenpoTanka_loadMeisai(this);
        });
    //明細部：新店舗単価計算
    $(document).on("change", "#detailTable_loadMeisai [id^='newHonbuTanka_'], #detailTable_loadMeisai [id^='newTenpoTanka_'], #detailTable_loadMeisai [id^='newTenpoTankaKubun_']",
        function () {
            asChange_newTenpoTanka_loadMeisai(this);
        });
    //明細部：入力チェック
    $(document).on("change", "#detailTable_loadMeisai input:text, #detailTable_loadMeisai select", function () {
        as_validateInput(this);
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
    asChangeProtoCodeMethod();

    //曜日表示
    applyStartDate.setWeekName();
    applyEndDate.setWeekName();
    newTankaStartDate.setWeekName();

    //店舗単価の計算
    asChange_tenpoTanka();
    asChange_newTenpoTanka();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandDummy").removeClass("display-none");
    }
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
    //TODO:     aspit.closeLoadingWait();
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "店舗毎単価設定"))) {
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
    const protoCodeMethod = $(searchForm.protoCodeMethod).filter(":checked").val();
    const $protoCodeFrom = $(searchForm.protoCodeFrom);
    const $protoCodeTo = $(searchForm.protoCodeTo);
    const $protoCodeList = $(searchForm.protoCodeList);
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
            const protoCodeList = aspit.zenkakuToHankaku($protoCodeList.val());
            let xArray = protoCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, str => (str !== ""));
            $protoCodeList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (let xIdx = 0; xIdx < xArray.length; xIdx++) {
                const xTempValue = xArray[xIdx].trim();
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
    const $protoName = $("#protoName");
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
    // let $obj;
    // const detailCount = $("#detailCount").val() - 0;
    // let xIdx;
    // for (xIdx = 0; xIdx < detailCount; xIdx++) {
    //     //名称：最大長チェック(最大30桁)
    //     $obj = $("#name_" + xIdx);
    //     if (!aspit.validateMaxLength($obj, "名称", 30)) {
    //         return false;
    //     }
    //
    //     //数量：数値チェック(整数8桁・最小値・最大値)
    //     $obj = $("#amount_" + xIdx);
    //     if (!aspit.validateNotEmpty($obj, "数量")) {
    //         return false;
    //     }
    //     if (!aspit.validateNumeric($obj, "数量", 8, 0, minAmount, maxAmount)) {
    //         return false;
    //     }
    //
    //     //倍率：数値チェック(整数4桁,小数3桁)
    //     $obj = $("#rate_" + xIdx);
    //     if (!aspit.validateNotEmpty($obj, "倍率")) {
    //         return false;
    //     }
    //     if (!aspit.validateNumeric($obj, "倍率", 4, 3)) {
    //         return false;
    //     }
    //
    //     //ファイル名：最大長チェック(最大100桁)
    //     $obj = $("#fileName_" + xIdx);
    //     if (!aspit.validateFileName($obj, "ファイル名", 100)) {
    //         return false;
    //     }
    // }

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

    //カレンダーオブジェクト用意
    dateObj_loadMeisai = [];
    af_rowPrefixesInCurrentPage().forEach(rowPrefix => {
        //カレンダーオブジェクトを初期化
        dateObj_loadMeisai.push(aspit.getDateObj("applyStartDate_" + rowPrefix, "適用開始日"));
        dateObj_loadMeisai.push(aspit.getDateObj("applyEndDate_" + rowPrefix, "適用終了日"));
        dateObj_loadMeisai.push(aspit.getDateObj("newTankaStartDate_" + rowPrefix, "新単価開始日"));

        //店舗単価の計算
        as_calcTenpoTanka_loadMeisai(rowPrefix);
        as_calcNewTenpoTanka_loadMeisai(rowPrefix);
        as_calcKigyoTenpoTanka_loadMeisai(rowPrefix);
        as_calcKigyoNewTenpoTanka_loadMeisai(rowPrefix);
    });
    //曜日表示
    dateObj_loadMeisai.map(dateObj => dateObj.setWeekName());

    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region 明細画面用の関数
/**
 * ページ内全明細一括反映ボタン押下時の処理。
 * ・入力可能行に反映する
 */
function asOnClick_copyToCurrentPage() {
    af_rowPrefixesInCurrentPage().forEach(rowPrefix => {
        if (af_isUpdateRow(rowPrefix)) {
            //複写
            as_copyRow(rowPrefix);
            //店舗単価の計算
            as_calcTenpoTanka_loadMeisai(rowPrefix);
            as_calcNewTenpoTanka_loadMeisai(rowPrefix);
        }
    });
}

/**
 * 全明細一括反映ボタン押下時の処理。
 */
function asOnClick_copyToAllPage() {
    // TODO: ajax 更新処理
    // TODO: 反映情報入力部 を送信
    // TODO: ワークテーブル全体に更新かける
    console.log("asOnClick_copyToAllPage");
}

/**
 * 追加ボタン押下時の処理。
 *
 * @param {object} obj 押下ボタンオブジェクト
 */
function asOnClick_addRow(obj) {
    const rowPrefix = $(obj).data("rowPrefix");
    $(".row-disabled-" + rowPrefix).addClass("display-none");
    $(".row-enabled-" + rowPrefix).removeClass("display-none");
}

/**
 * キャンセルボタン押下時の処理。
 *
 * @param {object} obj 押下ボタンオブジェクト
 */
function asOnClick_cancelRow(obj) {
    const rowPrefix = $(obj).data("rowPrefix");
    $(".row-disabled-" + rowPrefix).removeClass("display-none");
    $(".row-enabled-" + rowPrefix).addClass("display-none");

    as_clearRow(rowPrefix);
}

/**
 * 反映ボタン押下時の処理。
 *
 * @param {object} obj 押下ボタンオブジェクト
 */
function asOnClick_copyRow(obj) {
    const rowPrefix = $(obj).data("rowPrefix");
    //複写
    as_copyRow(rowPrefix);
    //店舗単価の計算
    as_calcTenpoTanka_loadMeisai(rowPrefix);
    as_calcNewTenpoTanka_loadMeisai(rowPrefix);
}

/**
 * 明細のカレンダーを表示
 *
 * @param {object} obj 押下ボタンオブジェクト
 */
function asOnClick_openCalendar_loadMeisai(obj) {
    const fieldPrefix = $(obj).data("fieldPrefix");
    const calendar = dateObj_loadMeisai.find(dateObj => dateObj["idPrefix"] === fieldPrefix);
    if (calendar) {
        calendar.openCalendar();
    }
}

/**
 * 明細の年月日セレクトの変更時処理
 *
 * @param {object} obj 押下ボタンオブジェクト
 */
function asChange_nengappi_loadMeisai(obj) {
    const calendar = dateObj_loadMeisai.find(dateObj => {
        return dateObj["idPrefix"] + "_Y" === obj.id ||
            dateObj["idPrefix"] + "_M" === obj.id ||
            dateObj["idPrefix"] + "_D" === obj.id;
    });
    if (calendar) {
        calendar.setWeekName();
    }
}

/**
 * 店舗単価の変更時処理（反映情報入力部）
 */
function asChange_tenpoTanka() {
    const honbuTanka = $("#honbuTanka").val();
    const tenpoTanka = $("#tenpoTanka").val();
    const tenpoTankaKubun = $("#tenpoTankaKubun").val();
    const $calcTenpoTanka = $("#calcTenpoTanka");
    as_calcTenpoTanka(honbuTanka, tenpoTanka, tenpoTankaKubun, $calcTenpoTanka);
}

/**
 * 新店舗単価の変更時処理（反映情報入力部）
 */
function asChange_newTenpoTanka() {
    const honbuTanka = $("#newHonbuTanka").val();
    const tenpoTanka = $("#newTenpoTanka").val();
    const tenpoTankaKubun = $("#newTenpoTankaKubun").val();
    const $calcTenpoTanka = $("#calcNewTenpoTanka");
    as_calcTenpoTanka(honbuTanka, tenpoTanka, tenpoTankaKubun, $calcTenpoTanka);
}

/**
 * 店舗単価の変更時処理（明細部）
 *
 * @param {object} obj 押下ボタンオブジェクト
 */
function asChange_tenpoTanka_loadMeisai(obj) {
    as_calcTenpoTanka_loadMeisai($(obj).data("rowPrefix"));
}

/**
 * 新店舗単価の変更時処理（明細部）
 *
 * @param {object} obj 押下ボタンオブジェクト
 */
function asChange_newTenpoTanka_loadMeisai(obj) {
    as_calcNewTenpoTanka_loadMeisai($(obj).data("rowPrefix"));
}

/**
 * 現在ページの行プレフィックスを全て取得する
 *
 * @return {array} 行プレフィックスリスト
 */
function af_rowPrefixesInCurrentPage() {
    const p = [];
    const $rowPrefixes = $("[id^='rowPrefix_']");
    for (let i = 0; i < $rowPrefixes.length; i++) {
        p.push($rowPrefixes.eq(i).val());
    }
    return p;
}

/**
 * 指定の行が更新対象かどうか判定する
 *
 * @param {string} rowPrefix 行プレフィックス
 * @return {boolean} 更新対象のときtrue
 */
function af_isUpdateRow(rowPrefix) {
    return !$(".row-enabled-" + rowPrefix).eq(0).hasClass("display-none");
}

/**
 * 指定の行をクリアする
 *
 * @param {string} rowPrefix 行プレフィックス
 */
function as_clearRow(rowPrefix) {
    // TODO: 空欄ではなく初期値をセットさせるべき
    $("#applyStartDate_" + rowPrefix + "_Y").val("");
    $("#applyStartDate_" + rowPrefix + "_M").val("");
    $("#applyStartDate_" + rowPrefix + "_D").val("");
    $("#applyEndDate_" + rowPrefix + "_Y").val("");
    $("#applyEndDate_" + rowPrefix + "_M").val("");
    $("#applyEndDate_" + rowPrefix + "_D").val("");
    $("#honbuTanka_" + rowPrefix).val("");
    $("#tenpoTanka_" + rowPrefix).val("");
    $("#tenpoTankaKubun_" + rowPrefix).val("");
    $("#newTankaStartDate_" + rowPrefix + "_Y").val("");
    $("#newTankaStartDate_" + rowPrefix + "_M").val("");
    $("#newTankaStartDate_" + rowPrefix + "_D").val("");
    $("#newHonbuTanka_" + rowPrefix).val("");
    $("#newTenpoTanka_" + rowPrefix).val("");
    $("#newTenpoTankaKubun_" + rowPrefix).val("");
}

/**
 * 指定の行に反映情報を入力する
 * ※不正な日付でも複写したいので aspit.getDateByPrefix(vFieldPrefix) は使わない。
 *
 * @param {string} rowPrefix 行プレフィックス
 */
function as_copyRow(rowPrefix) {
    //反映元
    const applyStartDate_Y = $("#applyStartDate_Y").val();
    const applyStartDate_M = $("#applyStartDate_M").val();
    const applyStartDate_D = $("#applyStartDate_D").val();
    const applyEndDate_Y = $("#applyEndDate_Y").val();
    const applyEndDate_M = $("#applyEndDate_M").val();
    const applyEndDate_D = $("#applyEndDate_D").val();
    const honbuTanka = $("#honbuTanka").val();
    const tenpoTanka = $("#tenpoTanka").val();
    const tenpoTankaKubun = $("#tenpoTankaKubun").val();
    const newTankaStartDate_Y = $("#newTankaStartDate_Y").val();
    const newTankaStartDate_M = $("#newTankaStartDate_M").val();
    const newTankaStartDate_D = $("#newTankaStartDate_D").val();
    const newHonbuTanka = $("#newHonbuTanka").val();
    const newTenpoTanka = $("#newTenpoTanka").val();
    const newTenpoTankaKubun = $("#newTenpoTankaKubun").val();
    //反映先
    $("#applyStartDate_" + rowPrefix + "_Y").val(applyStartDate_Y);
    $("#applyStartDate_" + rowPrefix + "_M").val(applyStartDate_M);
    $("#applyStartDate_" + rowPrefix + "_D").val(applyStartDate_D);
    $("#applyEndDate_" + rowPrefix + "_Y").val(applyEndDate_Y);
    $("#applyEndDate_" + rowPrefix + "_M").val(applyEndDate_M);
    $("#applyEndDate_" + rowPrefix + "_D").val(applyEndDate_D);
    $("#honbuTanka_" + rowPrefix).val(honbuTanka);
    $("#tenpoTanka_" + rowPrefix).val(tenpoTanka);
    $("#tenpoTankaKubun_" + rowPrefix).val(tenpoTankaKubun);
    $("#newTankaStartDate_" + rowPrefix + "_Y").val(newTankaStartDate_Y);
    $("#newTankaStartDate_" + rowPrefix + "_M").val(newTankaStartDate_M);
    $("#newTankaStartDate_" + rowPrefix + "_D").val(newTankaStartDate_D);
    $("#newHonbuTanka_" + rowPrefix).val(newHonbuTanka);
    $("#newTenpoTanka_" + rowPrefix).val(newTenpoTanka);
    $("#newTenpoTankaKubun_" + rowPrefix).val(newTenpoTankaKubun);
}

/**
 * 業者店舗旧単価の計算（明細部）
 *
 * @param {string} rowPrefix 行プレフィックス
 */
function as_calcTenpoTanka_loadMeisai(rowPrefix) {
    const honbuTanka = $("#honbuTanka_" + rowPrefix).val();
    const tenpoTanka = $("#tenpoTanka_" + rowPrefix).val();
    const tenpoTankaKubun = $("#tenpoTankaKubun_" + rowPrefix).val();
    const $calcTenpoTanka = $("#calcTenpoTanka_" + rowPrefix);
    as_calcTenpoTanka(honbuTanka, tenpoTanka, tenpoTankaKubun, $calcTenpoTanka);
}

/**
 * 業者店舗新単価の計算（明細部）
 *
 * @param {string} rowPrefix 行プレフィックス
 */
function as_calcNewTenpoTanka_loadMeisai(rowPrefix) {
    const honbuTanka = $("#newHonbuTanka_" + rowPrefix).val();
    const tenpoTanka = $("#newTenpoTanka_" + rowPrefix).val();
    const tenpoTankaKubun = $("#newTenpoTankaKubun_" + rowPrefix).val();
    const $calcTenpoTanka = $("#calcNewTenpoTanka_" + rowPrefix);
    as_calcTenpoTanka(honbuTanka, tenpoTanka, tenpoTankaKubun, $calcTenpoTanka);
}

/**
 * 企業店舗旧単価の計算（明細部）
 *
 * @param {string} rowPrefix 行プレフィックス
 */
function as_calcKigyoTenpoTanka_loadMeisai(rowPrefix) {
    const honbuTanka = $("#kigyoHonbuTanka_" + rowPrefix).val();
    const tenpoTanka = $("#kigyoTenpoTanka_" + rowPrefix).val();
    const tenpoTankaKubun = $("#kigyoTenpoTankaKubun_" + rowPrefix).val();
    const $calcTenpoTanka = $("#calcKigyoTenpoTanka_" + rowPrefix);
    as_calcTenpoTanka(honbuTanka, tenpoTanka, tenpoTankaKubun, $calcTenpoTanka);
}

/**
 * 企業店舗新単価の計算（明細部）
 *
 * @param {string} rowPrefix 行プレフィックス
 */
function as_calcKigyoNewTenpoTanka_loadMeisai(rowPrefix) {
    const honbuTanka = $("#kigyoNewHonbuTanka_" + rowPrefix).val();
    const tenpoTanka = $("#kigyoNewTenpoTanka_" + rowPrefix).val();
    const tenpoTankaKubun = $("#kigyoNewTenpoTankaKubun_" + rowPrefix).val();
    const $calcTenpoTanka = $("#calcKigyoNewTenpoTanka_" + rowPrefix);
    as_calcTenpoTanka(honbuTanka, tenpoTanka, tenpoTankaKubun, $calcTenpoTanka);
}

/**
 * 店舗単価の計算を行う
 *
 * @param {string} honbuTanka 本部単価
 * @param {string} tenpoTanka 店舗単価
 * @param {string} tenpoTankaKubun 店舗単価適用区分
 * @param {Object} targetObj 表示対象オブジェクト
 */
function as_calcTenpoTanka(honbuTanka, tenpoTanka, tenpoTankaKubun, targetObj) {
    const value = aspit.calculateTenpoTanka(honbuTanka, tenpoTankaKubun, tenpoTanka, false);
    targetObj.text("(" + aspit.numberFormat(isNaN(value) ? 0 : value, 2) + ")");
}

/**
 * 入力値の検証
 *
 * @param {Object} obj 検証対象
 */
function as_validateInput(obj) {
    const $obj = $(obj);
    const rowPrefix = $obj.data("rowPrefix");

    /**
     * エラーメッセージ要素を取得する
     *
     * @param {string} message    メッセージ
     * @returns {string} メッセージdiv要素
     */
    const getDivValidateAlert = (message) => {
        return message === "" ? "" : "<div class='validate-alert'>" + message + "</div>";
    };

    /**
     * エラーメッセージ要素を削除する
     *
     * @param {object} $target 対象オブジェクト
     */
    const removeDivValidateAlert = ($target) => {
        $target.parents("td").find(".validate-alert").remove();
    };

    /**
     * 数値の妥当性チェック
     *
     * @param {object} $target 対象オブジェクト
     * @param {number} intDigit 整数部桁数
     * @param {number} decDigit 小数部桁数
     * @returns {boolean} 妥当な場合true
     */
    const validateNumeric = ($target, intDigit, decDigit) => {
        let valid = true;
        let xValue = aspit.convertByRule($target.val(), {"removeComma": true});
        $target.val(xValue);

        if (xValue === "") {
            //空文字はOK
            return true;
        }
        //数値チェック
        if (!aspit.isValidNumeric(xValue)) {
            $target.parents("td").append(getDivValidateAlert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "").slice(1)));
            valid = false;
        }
        //正数チェック
        if (xValue < 0) {
            $target.parents("td").append(getDivValidateAlert("正数を入力してください。"));
            valid = false;
        }

        if (valid) {
            const numericData = aspit.getNumericData("" + (xValue - 0));
            if (numericData["intDigit"] > intDigit) {
                //整数部桁数オーバー
                $target.parents("td").append(getDivValidateAlert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_DIGIT, "").slice(1)));
                valid = false;
            }
            if (numericData["decDigit"] > decDigit) {
                //小数部桁数オーバー
                $target.parents("td").append(getDivValidateAlert(getAspitMessage(CODE_VALIDATE_OUT_OF_DEC_DIGIT, "", decDigit).slice(1)));
                valid = false;
            }

            if (valid) {
                //小数以下はゼロ埋めする TODO
                for (let idx = numericData["decDigit"]; idx < decDigit; idx++) {
                    if (("" + numericData["value"]).indexOf(".") === -1) {
                        numericData["value"] += ".0";
                    } else {
                        numericData["value"] += "0";
                    }
                }
                $target.val(numericData["value"]);
            }
        }

        return valid;
    };

    /**
     * 日付の妥当性チェック
     *
     * @param {object} $target 対象オブジェクト
     * @param {string} y 年
     * @param {string} m 月
     * @param {string} d 日
     * @returns {boolean} 妥当な場合true
     */
    const validateDate = ($target, y, m, d) => {
        let valid = true;
        //妥当性チェック（全空欄はOK）
        if (!aspit.isValidDate(y, m, d)) {
            $target.parents("td").append(getDivValidateAlert(getAspitMessage(CODE_VALIDATE_NOT_A_DATE, "").slice(1)));
            valid = false;
        }
        //範囲チェック
        if ((y < MIN_YEAR || y > MAX_YEAR) && y !== "") {
            $target.parents("td").append(getDivValidateAlert(getAspitMessage(CODE_VALIDATE_OUT_OF_YEAR_RANGE, "", MIN_YEAR, MAX_YEAR).slice(2)));
            valid = false;
        }
        return valid;
    };

    /**
     * 適用開始日の妥当性チェック
     */
    const validateApplyStartDate = () => {
        const $y = $("#applyStartDate_" + rowPrefix + "_Y");
        const $m = $("#applyStartDate_" + rowPrefix + "_M");
        const $d = $("#applyStartDate_" + rowPrefix + "_D");
        removeDivValidateAlert($y);
        //日付チェック
        validateDate($y, $y.val(), $m.val(), $d.val());
    };

    /**
     * 適用終了日の妥当性チェック
     */
    const validateApplyEndDate = () => {
        const $y = $("#applyEndDate_" + rowPrefix + "_Y");
        const $m = $("#applyEndDate_" + rowPrefix + "_M");
        const $d = $("#applyEndDate_" + rowPrefix + "_D");
        const xApplyStartDate = aspit.getDateByPrefix("applyStartDate_" + rowPrefix);
        const xApplyEndDate = aspit.getDateByPrefix("applyEndDate_" + rowPrefix);
        removeDivValidateAlert($y);
        //日付チェック
        if (!validateDate($y, $y.val(), $m.val(), $d.val())) {
            return;
        }
        //相関チェック：適用開始日＜＝適用終了日
        if (xApplyStartDate !== "" && xApplyEndDate !== "") {
            if (moment(xApplyStartDate).isAfter(moment(xApplyEndDate), "day")) {
                $y.parents("td").append(getDivValidateAlert(getAspitMessage(CODE_VALIDATE_REVERSE_DATE, "").slice(1)));
            }
        }
    };

    /**
     * 本部単価の妥当性チェック
     */
    const validateHonbuTanka = () => {
        const $honbuTanka = $("#honbuTanka_" + rowPrefix);
        removeDivValidateAlert($honbuTanka);
        //入力チェック
        if (!validateNumeric($honbuTanka, 7, 2)) {
            aspit.setFocus($honbuTanka);
        }
    };

    /**
     * 店舗単価の妥当性チェック
     */
    const validateTenpoTanka = () => {
        const $tenpoTanka = $("#tenpoTanka_" + rowPrefix);
        const isUpRate = $("#tenpoTankaKubun_" + rowPrefix).val() === "0";
        removeDivValidateAlert($tenpoTanka);
        //入力チェック
        if (!validateNumeric($tenpoTanka, isUpRate ? 3 : 7, 2)) {
            aspit.setFocus($tenpoTanka);
        }
    };

    /**
     * 新単価開始日の妥当性チェック
     */
    const validateNewTankaStartDate = () => {
        const $y = $("#newTankaStartDate_" + rowPrefix + "_Y");
        const $m = $("#newTankaStartDate_" + rowPrefix + "_M");
        const $d = $("#newTankaStartDate_" + rowPrefix + "_D");
        const xApplyStartDate = aspit.getDateByPrefix("applyStartDate_" + rowPrefix);
        const xNewTankaStartDate = aspit.getDateByPrefix("newTankaStartDate_" + rowPrefix);
        removeDivValidateAlert($y);
        //日付チェック
        if (!validateDate($y, $y.val(), $m.val(), $d.val())) {
            return;
        }
        //相関チェック：新単価開始日が必須
        if (+$("#newHonbuTanka_" + rowPrefix).val() > 0 || +$("#newTenpoTanka_" + rowPrefix).val() > 0) {
            if ($y.val() === "" && $m.val() === "" && $d.val() === "") {
                $y.parents("td").append(getDivValidateAlert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "").slice(1)));
            }
        }
        //相関チェック：新単価開始日＞＝取扱開始日
        if (xApplyStartDate !== "" && xNewTankaStartDate !== "") {
            if (moment(xApplyStartDate).isAfter(moment(xNewTankaStartDate), "day")) {
                $y.parents("td").append(getDivValidateAlert("取扱開始日以降の日付を入力してください。"));
            }
        }
    };

    /**
     * 新本部単価の妥当性チェック
     */
    const validateNewHonbuTanka = () => {
        const $newHonbuTanka = $("#newHonbuTanka_" + rowPrefix);
        removeDivValidateAlert($newHonbuTanka);
        //入力チェック
        if (!validateNumeric($newHonbuTanka, 7, 2)) {
            aspit.setFocus($newHonbuTanka);
            return;
        }
        //相関チェック：新単価が必須
        validateNewTanka($newHonbuTanka);
    };

    /**
     * 新店舗単価の妥当性チェック
     */
    const validateNewTenpoTanka = () => {
        const $newTenpoTanka = $("#newTenpoTanka_" + rowPrefix);
        const isUpRate = $("#newTenpoTankaKubun_" + rowPrefix).val() === "0";
        removeDivValidateAlert($newTenpoTanka);
        //入力チェック
        if (!validateNumeric($newTenpoTanka, isUpRate ? 3 : 7, 2)) {
            aspit.setFocus($newTenpoTanka);
            return;
        }
        //相関チェック：新単価が必須
        validateNewTanka($newTenpoTanka);
    };

    /**
     * 新単価の必須チェック
     *
     * @param {object} $target 対象オブジェクト
     */
    const validateNewTanka = ($target) => {
        //相関チェック：新単価が必須
        if (aspit.getDateByPrefix("newTankaStartDate_" + rowPrefix) !== "") {
            if ($target.val() === "") {
                $target.parents("td").append(getDivValidateAlert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "").slice(1)));
            }
        }
    };

    switch (obj.id) {
        case "applyStartDate_" + rowPrefix + "_Y":
        case "applyStartDate_" + rowPrefix + "_M":
        case "applyStartDate_" + rowPrefix + "_D":
            //相関チェック：適用開始日
            validateApplyStartDate();
            //相関チェック：適用終了日
            validateApplyEndDate();
            //相関チェック：新単価開始日
            validateNewTankaStartDate();
            break;
        case "applyEndDate_" + rowPrefix + "_Y":
        case "applyEndDate_" + rowPrefix + "_M":
        case "applyEndDate_" + rowPrefix + "_D":
            //相関チェック：適用終了日
            validateApplyEndDate();
            break;
        case "honbuTanka_" + rowPrefix:
            //相関チェック：本部単価
            validateHonbuTanka();
            break;
        case "tenpoTanka_" + rowPrefix:
        case "tenpoTankaKubun_" + rowPrefix:
            //相関チェック：店舗単価
            validateTenpoTanka();
            break;
        case "newTankaStartDate_" + rowPrefix + "_Y":
        case "newTankaStartDate_" + rowPrefix + "_M":
        case "newTankaStartDate_" + rowPrefix + "_D":
            //相関チェック：新単価開始日
            validateNewTankaStartDate();
            //相関チェック：新本部単価
            validateNewHonbuTanka();
            //相関チェック：新店舗単価
            validateNewTenpoTanka();
            break;
        case "newHonbuTanka_" + rowPrefix:
            //相関チェック：新単価開始日
            validateNewTankaStartDate();
            //相関チェック：新本部単価
            validateNewHonbuTanka();
            break;
        case "newTenpoTanka_" + rowPrefix:
        case "newTenpoTankaKubun_" + rowPrefix:
            //相関チェック：新単価開始日
            validateNewTankaStartDate();
            //相関チェック：新店舗単価
            validateNewTenpoTanka();
            break;
    }
}

//endregion

//region updateRecords用の関数（更新処理）

/**
 * updateRecordsボタン押下時処理。
 */
function asOnClick_updateRecords() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_updateRecords() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateRecords()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_meisaiForm = false;

    //更新実行
    as_updateRecords(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateRecords() {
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
