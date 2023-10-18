/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global selectMeisaiForm: false */
/*global scrollForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_MEISAI_FOR_APPEND: false */
/*global URL_UPDATE_RECORDS: false */
/*global URL_DELETE_RECORDS: false */
/*global URL_LOAD_LAYER_SHOHIN_INFO_SELECT: false */
/*global URL_LOAD_LAYER_SHOHIN_REQUEST: false */
/*global URL_KICK_EXE_FMP_080: false */
/*global URL_WAIT_FMP_080: false */
/*global URL_LOAD_LAYER_SHOHIN_INFO_MEISAI: false */
/*global downloadFileCSVForm: false */
/*global layerForm_loadLayerShohinInfoSelect: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。

/**
 * 「商品関連付けマスタ」画面用JavaScriptファイル
 *
 * @version  Rev 23.9.26  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} shiiresakiShokuzaiCodeFrom
 * @property {Object} shiiresakiShokuzaiCodeTo
 * @property {Object} shiiresakiShokuzaiCodeList
 * @property {Object} shiiresakiShokuzaiCodeMethod
 * @property {Object} pageLimit
 */

//DateObj
//編集フラグ
let isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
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
        switch (this.id) {
            case "commandLoadLayerShohinInfoSelect":
                //レイヤ表示（コマンドリスト）
                asOnClick_loadLayerShohinInfoSelect();
                break;
            case "commandKickExeFmp080":
                //EXE起動（コマンドリスト）
                asOnClick_kickExeFmp080();
                break;
            case "commandOpenWindowTmf210":
                //ポップアップ（コマンドリスト）
                asOnClick_openWindowTmf210();
                break;
            case "commandUpdateRecords":
                //更新（コマンドリスト）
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
                $(meisaiForm).find("input.select").prop("checked", false);
                break;
            case "img_updateDate_calender":
                //仕入先食材更新
                targetDate.openCalendar();
                break;
            case "img_updateDate_loadLayerShohinInfoSelect_calender":
                //商品情報選択 最終更新日時
                targetDate_loadLayerShohinInfoSelect.openCalendar();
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
    $("#dummy_loadLayerShohinInfoSelect").click(function () {
        asOnClick_loadLayerShohinInfoSelect();
    });
    $("#dummy_loadLayerShohinRequest").click(function () {
        asOnClick_loadLayerShohinRequest();
    });
    $(document).on("click", "#actionInsert_loadLayerShohinRequest", function () {
        alert("ダミーです");
    });
    $("#dummy_kickExeFmp080").click(function () {
        asOnClick_kickExeFmp080();
    });
    $("#dummy_getShohinInfo").click(function () {
        asOnClick_getShohinInfo();
    });
    $("#dummy_openWindowTmf210").click(function () {
        asOnClick_openWindowTmf210();
    });
    $("#dummy_openWindowFmf020").click(function () {
        asOnClick_openWindowFmf020();
    });


    /*--------------------
     * DateObj取得
     */
    aspit.setCalenderCallChangeEvent();
    aspit.setStandardMinYear(1900);
    aspit.setStandardMaxYear(2999);
    targetDate = aspit.getDateObj("updateDate", "年月日", "");
    targetDate_loadLayerShohinInfoSelect = aspit.getDateObj("updateDate_loadLayerShohinInfoSelect", "年月日", "");
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //企業セレクト用
    const kigyoCriteriaFactory = function () {
        return {"kigyoCode": 0};
    };
    dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyoCode", "pkey", "name", kigyoCriteriaFactory, "0", false, [{
        value: "0", text: "選択無し"
    }]);
    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.addSearchLayer("kigyo", "#idKigyoSearch", 1, "#kigyoCode", "pkey", "name", kigyoCriteriaFactory);
    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=shiiresakiShokuzaiCodeMethod]", asChangeShiiresakiShokuzaiCodeMethod);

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

    //明細部フォーム：現関連商品情報
    $("body").on("click", ".shohinInfo div", function () {
        asOnClick_loadLayerShohinInfoSelect();
    });

    //明細部フォーム：商品関連付け削除
    $("body").on("click", ".delete div", function () {
        let key = $(this).closest("tr").find("input[name='key']").val();
        $("[name='shiiresakiShokuzaiCode']").val($("#shiiresakiShokuzaiCode_" + key).val());
        $("[name='kigyoCode']").val($("#kigyoCode_" + key).val());
        $("[name='fdbFlg']").val($("#fdbFlg_" + key).val());
        asOnClick_deleteRecords();
    });

    /*--------------------
 * 商品情報選択レイヤイベント割り当て
 */
    $(document).on("click", "#actionInsert_loadLayerShohinInfoSelect", function () {
        asOnClick_kickExeFmp080();
    });

    /*--------------------
 * 商品情報選択レイヤ明細イベント割り当て
 */
    $(document).on("change", "#loadLayerShohinInfoMeisai_page, #loadLayerShohinInfoMeisai_limit", function () {
        asStartPagination_layerForm_loadLayerShohinInfoSelect(this, this.name);
    });
    $(document).on("click", "#loadLayerShohinInfoMeisai_first", function () {
        asStartPagination_layerForm_loadLayerShohinInfoSelect(this, "first");
    });
    $(document).on("click", "#loadLayerShohinInfoMeisai_prev", function () {
        asStartPagination_layerForm_loadLayerShohinInfoSelect(this, "prev");
    });
    $(document).on("click", "#loadLayerShohinInfoMeisai_next", function () {
        asStartPagination_layerForm_loadLayerShohinInfoSelect(this, "next");
    });
    $(document).on("click", "#loadLayerShohinInfoMeisai_last", function () {
        asStartPagination_layerForm_loadLayerShohinInfoSelect(this, "last");
    });


    //TODO
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadLayerShohinInfoMeisai_page, #loadLayerShohinInfoMeisai_limit", function () {
        this.prevValue = this.value;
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
    //表示制御
    asToggleSearchBlock(true);
    asChangeShiiresakiShokuzaiCodeMethod();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandLoadLayerShohinInfoSelect,#commandKickExeFmp080,#commandOpenWindowTmf210,#commandDummy").removeClass("display-none");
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
    dfd_kigyo()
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "商品関連付けマスタ"))) {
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
function asChangeShiiresakiShokuzaiCodeMethod() {
    const $shiiresakiShokuzaiCodeRangeArea = $("#shiiresakiShokuzaiCodeRangeArea");
    const $shiiresakiShokuzaiCodeListArea = $("#shiiresakiShokuzaiCodeListArea");
    switch ($(searchForm.shiiresakiShokuzaiCodeMethod).filter(":checked").val()) {
        case "1":
        case "3":
            //値指定 or 前方一致
            $(searchForm.shiiresakiShokuzaiCodeFrom).prop("disabled", false);
            $(searchForm.shiiresakiShokuzaiCodeTo).prop("disabled", true);
            $(searchForm.shiiresakiShokuzaiCodeList).prop("disabled", true);
            $shiiresakiShokuzaiCodeListArea.hide();
            $shiiresakiShokuzaiCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.shiiresakiShokuzaiCodeFrom).prop("disabled", true);
            $(searchForm.shiiresakiShokuzaiCodeTo).prop("disabled", true);
            $(searchForm.shiiresakiShokuzaiCodeList).prop("disabled", false);
            $shiiresakiShokuzaiCodeRangeArea.hide();
            $shiiresakiShokuzaiCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.shiiresakiShokuzaiCodeFrom).prop("disabled", false);
            $(searchForm.shiiresakiShokuzaiCodeTo).prop("disabled", false);
            $(searchForm.shiiresakiShokuzaiCodeList).prop("disabled", true);
            $shiiresakiShokuzaiCodeListArea.hide();
            $shiiresakiShokuzaiCodeRangeArea.show();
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
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //コード：コードチェック(最大13桁)・大小比較チェック
    const shiiresakiShokuzaiCodeMethod = $(searchForm.shiiresakiShokuzaiCodeMethod).filter(":checked").val();
    const $shiiresakiShokuzaiCodeFrom = $(searchForm.shiiresakiShokuzaiCodeFrom);
    const $shiiresakiShokuzaiCodeTo = $(searchForm.shiiresakiShokuzaiCodeTo);
    const $shiiresakiShokuzaiCodeList = $(searchForm.shiiresakiShokuzaiCodeList);
    switch (shiiresakiShokuzaiCodeMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($shiiresakiShokuzaiCodeFrom, "コード", 13)) {
                return false;
            }
            break;
        case "3":
            //前方一致
            if (!aspit.validateNumericCode1($shiiresakiShokuzaiCodeFrom, "コード", 13)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($shiiresakiShokuzaiCodeFrom, "コード(開始)", 13)) {
                return false;
            }
            if (!aspit.validateNumericCode1($shiiresakiShokuzaiCodeTo, "コード(終了)", 13)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($shiiresakiShokuzaiCodeFrom, $shiiresakiShokuzaiCodeTo, "コード")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            const shiiresakiShokuzaiCodeList = aspit.zenkakuToHankaku($shiiresakiShokuzaiCodeList.val());
            let xArray = shiiresakiShokuzaiCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, str => (str !== ""));
            $shiiresakiShokuzaiCodeList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (let xIdx = 0; xIdx < xArray.length; xIdx++) {
                const xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "コード"));
                        aspit.setFocus($shiiresakiShokuzaiCodeList);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, name, 1));
                        aspit.setFocus($shiiresakiShokuzaiCodeList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 13)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "半角13文字"));
                        aspit.setFocus($shiiresakiShokuzaiCodeList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 200) {
                alert("200件まで指定可能です");
                aspit.setFocus($shiiresakiShokuzaiCodeList);
                return false;
            }
            $shiiresakiShokuzaiCodeList.val(xArray.join("\n"));
            break;
    }
    const $protoName = $("#protoName");
    if ($protoName.length) {
        //名称：最大長チェック(最大25桁)
        if (!aspit.validateMaxLength($protoName, "名称", 50)) {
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

//region スマートフォンの場合のみ有効な関数（明細画面）

/**
 * loadMeisai用のスクロール時処理
 */
function asScroll_loadMeisai() {
    if (aspit.isSmartphone()) {
        const $window = $(window);
        if (appendable_loadMeisai) {
            if ($(document).height() - $window.height() <= $window.scrollTop()) {
                //画面下端への到達時
                const randomTimeout = Math.random() * 10 + 1;
                setTimeout(() => {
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
    const $loadingWait = $("#loadingWait_loadMeisai");
    const $endBlock = $("#endBlock_loadMeisai");
    //明細部処理待ち画像表示
    $loadingWait.removeClass("display-none");
    //Ajax呼び出し
    aspit.ajaxHtml({
        name: "as_loadMeisai_forAppend"
        , url: URL_LOAD_MEISAI_FOR_APPEND
        , data: vData
        , success: responseHtml => {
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
        }
        , error: () => {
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

//endregion

//region updateRecords用の関数（関連付け更新）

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

//region deleteRecords用の関数（関連付け削除）

/**
 * deleteRecordsボタン押下時処理。
 */
function asOnClick_deleteRecords() {
    asHideMainMessage();
    //TODO：aspit.scrollTop() と afValidate_deleteRecords() の実行順は設計に合わせて変更してもよい
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 入力内容を検証する
    //if (!afValidate_deleteRecords()) {
    //    return;
    //}
    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }
    isModified_meisaiForm = false;

    //削除実行
    //TODO: ここで指定するフォームは削除対象データを含むフォームの為、本来は「meisaiForm」等
    as_deleteRecords(aspit.getFormData(selectMeisaiForm, null, null));
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_deleteRecords(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //TODO: 必要ならば、コマンドボタンを非表示
    //$("#commandUpdate").addClass("display-none");
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteRecords"
        , url: URL_DELETE_RECORDS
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

//region loadLayerShohinInfoSelect用の関数（商品情報選択）

/**
 * loadLayerShohinInfoSelectボタン押下時処理。
 */
function asOnClick_loadLayerShohinInfoSelect() {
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
    if (!$(".select").is(":checked")) {
        alert("1つ以上選択チェックボックスにチェックを入れてください");
        return;
    }

    //レイヤ表示
    as_loadLayerShohinInfoSelect(aspit.getFormData(null, null, null));
}

/**
 * レイヤフォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadLayerShohinInfoSelect() {
    let $obj;
    //メーカー名：最大長チェック(最大30桁)
    $obj = $("#makerName");
    if (!aspit.validateMaxLength($obj, "メーカー名", 30)) {
        return false;
    }

    //メーカーコード：コードチェック(最大8桁)
    $obj = $("#makerCode_loadLayerShohinInfoSelect");
    if (!aspit.validateNotEmpty($obj, "メーカーコード")) {
        return false;
    }
    if (!aspit.validateNumericCode1($obj, "メーカーコード", 8)) {
        return false;
    }

    //メーカープライベートコード：コードチェック(最大8桁)
    $obj = $("#makerPrivateCode_loadLayerShohinInfoSelect");
    if (!aspit.validateNotEmpty($obj, "メーカープライベートコード")) {
        return false;
    }
    if (!aspit.validateNumericCode1($obj, "メーカープライベートコード", 8)) {
        return false;
    }

    //共通商品コード：コードチェック(最大8桁)
    $obj = $("#janCode_loadLayerShohinInfoSelect");
    if (!aspit.validateNotEmpty($obj, "共通商品コード")) {
        return false;
    }
    if (!aspit.validateNumericCode1($obj, "共通商品コード", 8)) {
        return false;
    }

    //商品名称：最大長チェック(最大100桁)
    $obj = $("#shohinName");
    if (!aspit.validateFileName($obj, "商品名称", 100)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerShohinInfoSelect(vData) {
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
        , name: "as_loadLayerShohinInfoSelect"
        , url: URL_LOAD_LAYER_SHOHIN_INFO_SELECT
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerShohinInfoSelect").val();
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

//region loadLayerShohinRequest用の関数（商品情報登録依頼表）

/**
 * loadLayerShohinRequestボタン押下時処理。
 */
function asOnClick_loadLayerShohinRequest() {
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
    as_loadLayerShohinRequest(aspit.getFormData(null, null, null));
}

/**
 * レイヤフォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadLayerShohinRequest() {
    let $obj;
    //コード：コードチェック(最大8桁)
    $obj = $("#code_loadLayerShohinRequest");
    if (!aspit.validateNotEmpty($obj, "コード")) {
        return false;
    }
    if (!aspit.validateNumericCode1($obj, "コード", 8)) {
        return false;
    }

    //名称：最大長チェック(最大30桁)
    $obj = $("#name_loadLayerShohinRequest");
    if (!aspit.validateMaxLength($obj, "名称", 30)) {
        return false;
    }

    //数量：数値チェック(整数8桁・最小値・最大値)
    $obj = $("#amount_loadLayerShohinRequest");
    if (!aspit.validateNotEmpty($obj, "数量")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "数量", 8, 0, minAmount, maxAmount)) {
        return false;
    }

    //倍率：数値チェック(整数4桁,小数3桁)
    $obj = $("#rate_loadLayerShohinRequest");
    if (!aspit.validateNotEmpty($obj, "倍率")) {
        return false;
    }
    if (!aspit.validateNumeric($obj, "倍率", 4, 3)) {
        return false;
    }

    //ファイル名：最大長チェック(最大100桁)
    $obj = $("#fileName_loadLayerShohinRequest");
    if (!aspit.validateFileName($obj, "ファイル名", 100)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerShohinRequest(vData) {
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
        , name: "as_loadLayerShohinRequest"
        , url: URL_LOAD_LAYER_SHOHIN_REQUEST
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadLayerShohinRequest").val();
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

//region previewFileShohinRequest用の関数（商品情報登録依頼表出力）
/**
 * previewFileShohinRequestの処理。
 *
 * 帳票のダウンロード or ポップアップ表示処理。
 *
 * @param {object} vObj クリックされた対象のdivオブジェクト
 */
function previewFileShohinRequest(vObj) {
    const xShoriId = $(vObj).data("shoriId");
    aspit.showPdfByPreviewLog(xShoriId, "帳票サンプル");
}

//endregion

//region kickExeFmp080用の関数（FMP080起動）

/**
 * kickExeFmp080ボタン押下時処理。
 */
function asOnClick_kickExeFmp080() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //TODO: 入力内容を検証する
    // if (!afValidate_loadLayerShohinInfoSelect()) {
    //     return;
    // }

    //Exe起動処理要求
    as_kickExeFmp080(aspit.getFormData(layerForm_loadLayerShohinInfoSelect, null, null));
}

/**
 * 登録実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_kickExeFmp080(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //検索条件入力部非表示化
    aspit.toggleSearchBlock(false);
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_kickExeFmp080"
        , url: URL_KICK_EXE_FMP_080
        , data: vData
        , success: json => { // 正常系処理
            // 待ち合わせ（初回は10秒）
            setTimeout(() => {
                as_waitFmp080(json);
            }, 10000);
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

//region waitFmp080用の関数（FMP080処理待ち合わせ）

/**
 * waitFmp080の処理。
 *
 * ※帳票待ち合わせのサンプル。
 * ※このサンプルはpreviewFmp080が定義されていない場合、呼び出されません。
 *
 * @param {Object} jsonOfPdf
 * @typedef {Object} jsonOfPdf
 * @property {number} resultCode
 * @property {string} resultMessage
 * @property {string} batchId
 * @property {string} fileName
 */
// function as_waitFmp080(vData) {
//     aspit.ajaxJSON({
//         name: "asWaitPdf"
//         , url: URL_WAIT_FMP_080
//         , data: vData
//         , success: () => {
//             const resultCode = +$("#resultCode_loadMeisai_loadLayerShohinInfoSelect").val();
//             if (resultCode === CODE_SUCCESSFUL) {
//                 //明細Divを表示
//                 $("#resultContainer_loadLayerShohinInfoSelect").show();
//             } else if (resultCode === CODE_PROCESSING) {
//                 window.setTimeout(() => {
//                     as_waitFmp080(vData);
//                 }, 5000);
//             } else {
//                 asShowMainMessage(getAspitMessage(resultCode));
//             }
//         }
//         , error: () => {
//             //Ajaxエラー
//             asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
//         }
//         , complete: () => {
//             //処理待ち画像非表示化
//             aspit.closeLoadingWait();
//         }
//     });
// }

function as_waitFmp080(jsonOfPdf) {
    if (jsonOfPdf.resultCode === CODE_SUCCESSFUL) {
        //待ち合わせ
        const xMergeData = [
            {"name": "batchId", "value": jsonOfPdf.batchId}
            ,
            {"name": "shoriId", "value": jsonOfPdf.shoriId}
            ,
            {"name": "fileName", "value": jsonOfPdf.fileName}
            ,
            {"name": "createDateTime", "value": jsonOfPdf.createDateTime}
            ,
            {"name": "pageLimit", "value": jsonOfPdf.pageLimit}
            ,
            {"name": "waitFmp080Flg", "value": "1"}
        ];
        const xData = aspit.getFormData(null, xMergeData, null);
        aspit.ajaxJSON({
            name: "asWaitPdf"
            , url: URL_WAIT_FMP_080
            , data: xData
            , success: json => { // 正常系処理
                switch (json.resultCode) {
                    case CODE_SUCCESSFUL:
                        as_getShohinInfo(xData);
                        aspit.closeLoadingWait();
                        break;
                    case CODE_PROCESSING:
                        //待ち合わせ続行
                        window.setTimeout(() => {
                            as_waitFmp080(jsonOfPdf);
                        }, 5000);
                        break;
                    default:
                        //エラー
                        asShowMainMessage(json.resultMessage);
                        //処理待ち画像非表示化
                        aspit.closeLoadingWait();
                        break;
                }
            }
            , error: () => { // Ajaxエラー時処理
                //Ajaxエラー
                asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        });
    } else {
        //エラー
        asShowMainMessage(jsonOfPdf.resultMessage);
        //処理待ち画像非表示化
        aspit.closeLoadingWait();
    }
}

//endregion

//region getShohinInfo用の関数（商品情報取得）

/**
 * getShohinInfoボタン押下時処理。
 *
 * ※getはボタン押下をトリガーにすることは殆どなく、onChangeやフォーカス移動などのタイミングで、
 *   最新のDB値等をJS処理用に取得する目的で用いる。
 */
function asOnClick_getShohinInfo() {
    //取得実行
    as_getShohinInfo(aspit.getFormData(layerForm_loadLayerShohinInfoSelect, null, null));
}

/**
 * 取得実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_getShohinInfo(vData) {
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer_loadLayerShohinInfoSelect"
        , name: "as_loadLayerShohinInfoMeisai"
        , url: URL_LOAD_LAYER_SHOHIN_INFO_MEISAI
        , data: vData
        , success: () => {
            const resultCode = +$("#resultCode_loadMeisai_loadLayerShohinInfoSelect").val();
            if (resultCode === CODE_SUCCESSFUL) {
                //明細Divを表示
                $("#resultContainer_loadLayerShohinInfoSelect").show();
            } else if (resultCode === CODE_NO_RECORD) {
                asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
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
 * loadMeisai用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_layerForm_loadLayerShohinInfoSelect(vObj, vPaginatorName) {
    //検索実行
    as_getShohinInfo(aspit.getFormData(meisaiForm_loadLayerShohinInfoMeisai, null, vPaginatorName));
}


//endregion

//region openWindowTmf210用の関数（Tmf210のポップアップ）

// ポップアップウィンドウ
let windowTmf210;

/**
 * openWindowTmf210ボタン押下時処理。
 */
function asOnClick_openWindowTmf210() {
    if (windowTmf210 != null && !windowTmf210.closed) {
        windowTmf210.close();
    }
    windowTmf210 = aspit.openWindow("", "windowTmf210", 1100, 600);

    openWindowTmf210Form.submit();
}

//endregion

//region openWindowFmf020用の関数（Fmf020のポップアップ）

// ポップアップウィンドウ
let windowFmf020;

/**
 * openWindowFmf020ボタン押下時処理。
 */
function asOnClick_openWindowFmf020() {
    if (windowFmf020 != null && !windowFmf020.closed) {
        windowFmf020.close();
    }
    windowFmf020 = aspit.openWindow("", "windowFmf020", 1100, 600);

    openWindowFmf020Form.submit();
}

//endregion

//region downloadFileCSV用の関数（登録依頼CSV）
/**
 * downloadFileCSVの処理。
 *
 * ファイルダウンロード処理。
 *
 * @param {object} vObj クリックされた対象のspanオブジェクト
 */
function downloadFileCSV(vObj) {
    const $this = $(vObj);
    downloadFileCSVForm.sourceType.value = $this.data("sourceType");
    downloadFileCSVForm.shoriId.value = $this.data("shoriId");
    downloadFileCSVForm.submit();
}

//endregion
