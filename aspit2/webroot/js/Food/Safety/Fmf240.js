/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI_SHONIN: false */
/*global URL_LOAD_MEISAI_HISTORY: false */
/*global URL_KICK_EXE_DOWNLOAD: false */
/*global URL_WAIT_DOWNLOAD: false */
/*global URL_LOAD_HISTORY_LAYER_DL: false */
/*global downloadCsvForm: false */
/*global URL_LOAD_HISTORY_LAYER_SHONIN: false */
/*global USER_TYPE: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */

/**
 * 「承認情報承認一覧」画面用JavaScriptファイル
 *
 * @version  Rev 23.8.7   V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} shoninStatus
 * @property {Object} radioShoninUser
 * @property {Object} makerPrivateCodeFrom
 * @property {Object} makerPrivateCodeTo
 * @property {Object} makerPrivateCodeList
 * @property {Object} makerPrivateCodeMethod
 * @property {Object} commonShohinCodeFrom
 * @property {Object} commonShohinCodeTo
 * @property {Object} commonShohinCodeList
 * @property {Object} commonShohinCodeMethod
 * @property {Object} sequence
 * @property {Object} pageLimit
 */

//DateObj
//編集フラグ
let isModified_meisaiForm;
//セレクトボックス用のDeferredインタフェース
let dfd_com;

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
            case "actionShonin":
                //承認（コマンドリスト）
                asOnClick_shonin();
                break;
            case "commandKickExeDownload":
                //ダウンロード（コマンドリスト）
                asOnClick_kickExeDownload();
                break;
            case "commandLoadHistoryLayerDl":
                //ダウンロード履歴（コマンドリスト）
                asOnClick_loadHistoryLayerDl();
                break;
            case "commandLoadHistoryLayerShonin":
                //承認実行履歴（コマンドリスト）
                asOnClick_loadHistoryLayerShonin();
                break;
            case "commandToggleCriteria":
                //条件表示（コマンドリスト）
                asToggleSearchBlock(true);
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                asToggleSearchBlock();
                break;
            case "noSelectDateBaseDate":
                //開始日の指定なし
                clearDateBaseDate();
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "img_dateBaseDateFrom_calender":
                //対象期間（抽出条件コンテンツ・カレンダー）
                dateBaseDateFrom.openCalendar();
                break;
            case "img_dateBaseDateTo_calender":
                //対象期間（抽出条件コンテンツ・カレンダー）
                dateBaseDateTo.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                asOnClick_loadMeisai();
                break;
            case "loadMeisaiShonin_first":
            case "loadMeisaiShonin_bottom_first":
                //ページネーション処理（承認-明細部）
                asStartPagination_loadMeisaiShonin(this, "first");
                break;
            case "loadMeisaiShonin_prev":
            case "loadMeisaiShonin_bottom_prev":
                //ページネーション処理（承認-明細部）
                asStartPagination_loadMeisaiShonin(this, "prev");
                break;
            case "loadMeisaiShonin_next":
            case "loadMeisaiShonin_bottom_next":
                //ページネーション処理（承認-明細部）
                asStartPagination_loadMeisaiShonin(this, "next");
                break;
            case "loadMeisaiShonin_last":
            case "loadMeisaiShonin_bottom_last":
                //ページネーション処理（承認-明細部）
                asStartPagination_loadMeisaiShonin(this, "last");
                break;
            case "loadMeisaiShonin_toggleOn":
            case "loadMeisaiShonin_bottom_toggleOn":
                //ページ内全選択（承認-明細部）
                $(meisaiForm).find("input.shonin").prop("checked", true);
                break;
            case "loadMeisaiShonin_toggleOff":
            case "loadMeisaiShonin_bottom_toggleOff":
                //ページ内全選択解除（承認-明細部）
                $(meisaiForm).find("input.shonin").prop("checked", false);
                break;
            case "loadMeisaiHistory_first":
            case "loadMeisaiHistory_bottom_first":
                //ページネーション処理（履歴-明細部）
                asStartPagination_loadMeisaiHistory(this, "first");
                break;
            case "loadMeisaiHistory_prev":
            case "loadMeisaiHistory_bottom_prev":
                //ページネーション処理（履歴-明細部）
                asStartPagination_loadMeisaiHistory(this, "prev");
                break;
            case "loadMeisaiHistory_next":
            case "loadMeisaiHistory_bottom_next":
                //ページネーション処理（履歴-明細部）
                asStartPagination_loadMeisaiHistory(this, "next");
                break;
            case "loadMeisaiHistory_last":
            case "loadMeisaiHistory_bottom_last":
                //ページネーション処理（履歴-明細部）
                asStartPagination_loadMeisaiHistory(this, "last");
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
    $("#dummy_loadMeisaiHistory").click(function () {
        asOnClick_loadMeisaiHistory();
    });
    $("#dummy_kickExeDownload").click(function () {
        asOnClick_kickExeDownload();
    });
    $("#dummy_loadHistoryLayerDl").click(function () {
        asOnClick_loadHistoryLayerDl();
    });
    $(document).on("click", "#tabArea_loadHistoryLayerDl .criteria-tab-item-off", function () {
        asOnClick_loadHistoryLayerDl_tab(this);
    });
    $(document).on("click", "#downloadTable_loadHistoryLayerDl .show-detail, #previewTable_loadHistoryLayerDl .show-detail", function () {
        asOnClick_loadHistoryLayerDl_detailLink(this);
    });
    $(document).on("click", "#detailArea_loadHistoryLayerDl .download-file", function () {
        downloadCsv(this);
    });
    $("#dummy_loadHistoryLayerShonin").click(function () {
        asOnClick_loadHistoryLayerShonin();
    });
    $(document).on("click", "#tabArea_loadHistoryLayerShonin .criteria-tab-item-off", function () {
        asOnClick_loadHistoryLayerShonin_tab(this);
    });
    $(document).on("click", "#downloadTable_loadHistoryLayerShonin .show-detail, #previewTable_loadHistoryLayerShonin .show-detail", function () {
        asOnClick_loadHistoryLayerShonin_detailLink(this);
    });
    $(document).on("click", "#detailArea_loadHistoryLayerShonin .download-file", function () {
        downloadCsv(this);
    });

    /*--------------------
     * DateObj取得
     */
    dateBaseDateFrom = aspit.getDateObj("dateBaseDateFrom", "対象期間（開始日）");
    dateBaseDateFrom.minYear = MIN_YEAR;
    dateBaseDateFrom.maxYear = MAX_YEAR;
    dateBaseDateFrom.layerLevel = 1;
    dateBaseDateFrom.choiceCallback = function () {
        //カレンダでの日付決定後は日付セレクトのどれか(今回は年)のchangeイベントを発火させる
        $("#dateBaseDateFrom_Y").change();
    };
    dateBaseDateTo = aspit.getDateObj("dateBaseDateTo", "対象期間（終了日）");
    dateBaseDateTo.minYear = MIN_YEAR;
    dateBaseDateTo.maxYear = MAX_YEAR;
    dateBaseDateTo.layerLevel = 1;
    dateBaseDateTo.choiceCallback = function () {
        //カレンダでの日付決定後は日付セレクトのどれか(今回は年)のchangeイベントを発火させる
        $("#dateBaseDateTo_Y").change();
    };
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    let comCriteriaFactory = function () {
        return {
            "flagRefineOnlyKigyo": "1"
        };
    };

    if (USER_TYPE === "3") {
        //企業本部ログオン時、仕入先セレクトボックスの設定
        dfd_com = aspit.createSelectboxDeferred("shiiresaki", "#shiiresaki", "code", "name", comCriteriaFactory, "0", false, [{
            value: "0", text: "全ての仕入先"
        }]);
        //検索レイヤ
        aspit.addSearchLayer("shiiresaki", "#comLabel", 1, "#shiiresaki", "pkey", "name", comCriteriaFactory);

    } else if (USER_TYPE === "2") {
        //仕入先ログオン時、メーカーセレクトボックスの設定
        dfd_com = createMakerSelectboxDeferred("maker", "#maker", "code", "name", comCriteriaFactory, "0", false, [{
            value: "0", text: "全てのメーカー"
        }]);
        //検索レイヤ
    }

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=makerPrivateCodeMethod]", asChangeMakerPrivateCodeMethod);
    $(document).on("change", "#searchForm input[name=commonShohinCodeMethod]", asChangeCommonShohinCodeMethod);
    $(document).on("change", "#searchForm #selectShoninRoute", asChangeSelectShoninRoute);

    //タブ切り替え
    $(document).on("click", ".criteria-tab-item-off", function () {
        asOnClickTab(this);
    });

    /*--------------------
     * 明細部イベント割り当て
     */
    //承認-明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisaiShonin_page, #loadMeisaiShonin_limit", function () {
        asStartPagination_loadMeisaiShonin(this, this.name);
    });
    //承認-明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisaiShonin_page, #loadMeisaiShonin_limit", function () {
        this.prevValue = this.value;
    });
    //履歴-明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisaiHistory_page, #loadMeisaiHistory_limit", function () {
        asStartPagination_loadMeisaiHistory(this, this.name);
    });
    //履歴-明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisaiHistory_page, #loadMeisaiHistory_limit", function () {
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
    $(searchForm.notShonin).val([aspit.loadCookie("notShonin", 1)]);
    $(searchForm.shoninStatus).val([aspit.loadCookie("shoninStatus", 1)]);
    $(searchForm.radioShoninUser).val([aspit.loadCookie("radioShoninUser", 0)]);
    $(searchForm.sequence).val([aspit.loadCookie("sequence", 2)]);

    //表示制御
    asToggleSearchBlock(true);
    asChangeMakerPrivateCodeMethod();
    asChangeCommonShohinCodeMethod();
    asChangeSelectShoninRoute();
    //メーカープライベートコード・共通商品コードの表示初期化
    asOnClickTab($("#criteriaTab_shonin").get(0));

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandKickExeDownload,#commandLoadHistoryLayerDl,#commandLoadHistoryLayerShonin").removeClass("display-none");
        $("#actionShonin").addClass("display-none");
    }

    //タブ表示の初期化
    asInitializeTabAndItem();

    //セレクトボックス初期化処理
    $("#shiiresaki").empty();
    $("#maker").empty();
    //セレクトボックス初期化処理
    //->処理待ち画像非表示化
    jQuery.when(dfd_com()).always(aspit.closeLoadingWait);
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "承認情報承認一覧"))) {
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
//region セレクトボックス・検索レイヤ関連
/**
 * セレクトボックス用のDeferredインタフェース作成処理。
 *
 * aspit.createSelectboxDeferred(vType, vSelector, vValueKey, vTextKey, vCriteriaFactory, vKeepSelected, vPreData, vPostData)
 *
 * vCriteriaFactory について：
 * ・生成されたデータにキー:"fixOnly"、値:trueを設定した場合、DBへの問い合わせを行わずに固定項目だけでセレクトボックスの<option>を構築する。
 * ・生成されたデータにキー:"defaultValue"で有効な値を設定した場合、第６引数vDefaultの代わりに使用される。
 * ・生成されたデータにキー:"preDataValue"で有効な配列値を設定した場合、第８引数vPreDataの代わりに使用される。
 * ・生成されたデータにキー:"postDataValue"で有効な配列値を設定した場合、第９引数vPostDataの代わりに使用される。
 *
 * @param {string}        vType            セレクトボックスの種類（"kigyo", "tenpo", など）
 * @param {string}        vSelector        セレクトボックスのセレクタ
 * @param {string}        vValueKey        <option>のvalue属性用の識別用キー（"pkey", "code"）
 * @param {string}        vTextKey         <option>のテキスト用の識別用キー（"name"）
 * @param {function}      vCriteriaFactory 'key:value'形式条件データの生成関数（"fcmode"、"baseDate"、"tenpoKubun"は未定義時設定されるので、最小は空要素返却）
 * @param {string|array} [vDefault]        初期選択値。multipleの場合は配列とすること。
 * @param {boolean}      [vKeepSelected]   true指定時は、可能な場合選択項目を引き継ぐ。
 * @param {object}       [vPreData]        先頭追加項目の指定。省略可。選択無しなどの指定用。
 * @param {object}       [vPostData]       末尾追加項目の指定。省略可。
 * @param {boolean}      [vIgnoreEmpty]    true指定時は、要素無しをエラー扱いとしない。省略した場合はfalse。
 * @returns {*} セレクトボックス用のDeferredインタフェース
 */
function createMakerSelectboxDeferred(vType, vSelector, vValueKey, vTextKey, vCriteriaFactory, vDefault, vKeepSelected, vPreData, vPostData, vIgnoreEmpty) {
    if (!vSelector) {
        return new Error("vSelector is not specified.");
    }
    return function () {
        let $selectbox = jQuery(vSelector);
        let dfd = $.Deferred();
        let xData = vCriteriaFactory();
        if (!("fcmode" in xData)) {
            xData["fcmode"] = FC_MODE;
        }
        if (!("kigyoTenpo" in xData)) {
            xData["kigyoTenpo"] = KIGYO_TENPO;
        }
        if (!("baseDate" in xData)) {
            xData["baseDate"] = BASE_DATE;
        }
        if (!("tenpoKubun" in xData)) {
            xData["tenpoKubun"] = TENPO_KUBUN;
        }
        xData["type"] = vType;
        xData["_csrfToken"] = formSelectbox._csrfToken.value;
        if (!("programid" in xData)) {
            xData["programid"] = PROGRAMID;
        }
        let xDefault;
        if ($selectbox.children().length) {
            if (vKeepSelected) {
                xDefault = $selectbox.val();
            } else {
                xDefault = null;
            }
        } else {
            if (xData["defaultValue"]) {
                xDefault = xData["defaultValue"];
            } else {
                xDefault = vDefault;
            }
        }
        // noinspection JSIncompatibleTypesComparison
        if (xDefault === null || xDefault === undefined) {
            xDefault = [];
        }
        if (!$.isArray(xDefault)) {
            xDefault = [xDefault];
        }
        let xPreData;
        if (xData["preDataValue"] && Array.isArray(xData["preDataValue"])) {
            xPreData = xData["preDataValue"];
        } else {
            xPreData = vPreData;
        }
        let xPostData;
        if (xData["postDataValue"] && Array.isArray(xData["postDataValue"])) {
            xPostData = xData["postDataValue"];
        } else {
            xPostData = vPostData;
        }
        let xIgnoreEmpty = vIgnoreEmpty === true;

        /**
         * セレクトボックスの<option>を構築。
         *
         * @param preData     先頭追加項目。選択無しなどの指定用。
         * @param mainData    メイン項目。
         * @param postData    末尾追加項目。
         * @param defaultList デフォルト値のリスト。
         * @return boolean 成否
         */
        let createSelectboxContents = function (preData, mainData, postData, defaultList) {
            let xIdx;
            try {
                $selectbox.empty();
                if (preData && Array.isArray(preData)) {
                    for (xIdx = 0; xIdx < preData.length; xIdx++) {
                        $("<option>").attr("value", preData[xIdx].value).addClass("predata").text(preData[xIdx].text).appendTo($selectbox);
                    }
                }
                if (mainData && Array.isArray(mainData)) {
                    for (xIdx = 0; xIdx < mainData.length; xIdx++) {
                        $("<option>").attr("value", mainData[xIdx][vValueKey]).addClass("data").text(mainData[xIdx][vTextKey]).appendTo($selectbox);
                    }
                }
                if (postData && Array.isArray(postData)) {
                    for (xIdx = 0; xIdx < postData.length; xIdx++) {
                        $("<option>").attr("value", postData[xIdx].value).addClass("postdata").text(postData[xIdx].text).appendTo($selectbox);
                    }
                }
                if ($selectbox.children().length) {
                    for (xIdx = 0; xIdx < defaultList.length; xIdx++) {
                        $selectbox.children("option[value=" + defaultList[xIdx] + "]").prop("selected", true);
                    }
                    if (!$selectbox.children("option:selected").length) {
                        $selectbox.children("option:first").prop("selected", true);
                    }
                    aspit.log(vSelector + "初期化");
                    return true;
                } else {
                    aspit.log(vSelector + "のoption無し", "createSelectboxContents");
                    return xIgnoreEmpty;
                }
            } catch (e) {
                aspit.log(e, "createSelectboxContents:" + vSelector);
                return false;
            }
        };

        if (("fixOnly" in xData) && xData["fixOnly"] === true) {
            //DBへの問い合わせを行わず、固定項目だけでセレクトボックスの<option>を構築する。
            if (createSelectboxContents(xPreData, null, xPostData, xDefault)) {
                dfd.resolve();
            } else {
                dfd.reject();
            }
        } else {
            $selectbox.empty();
            //DBへの問い合わせ
            aspit.ajaxJSON({
                name: "getList(" + vType + ")", url: formSelectbox.action, data: xData, success: function (json) {
                    if (json.resultCode === CODE_SUCCESSFUL) {
                        let xDefaultList = xDefault;
                        if (json.defaultValue !== "null") {
                            xDefaultList = json.defaultValue.split(",");
                        }
                        //セレクトボックスの<option>を構築
                        if (createSelectboxContents(xPreData, json.data, xPostData, xDefaultList)) {
                            dfd.resolve();
                        } else {
                            dfd.reject();
                        }
                    } else {
                        dfd.reject();
                        aspit.log(getAspitMessage(json.resultCode), "createSelectboxContents");
                    }
                }, error: function () {
                    dfd.reject();
                }
            });
        }

        return dfd.promise();
    };
}

//endregion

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
 * タブ切り替え
 *
 * @param obj クリックしたタブのオブジェクト
 */
function asOnClickTab(obj) {
    let $shoninObjects = $(".title-list, .itemShonin");
    let $historyObjects = $(".title-history, .itemHistory");
    let $makerPrivateCodeObjects = $("#makerPrivateCodeMethodArea > label");
    let $commonShohinCodeObjects = $("#commonShohinCodeMethodArea > label");
    let $sequence = $("#sequenceMethodArea > label");
    let $criteriaArea = $(".criteria-tab-area");
    let $searchType = $("#searchType");
    let $shoninWait = $("#shoninWaitArea > label");
    $criteriaArea.find(".criteria-tab-content").addClass("display-none");
    $criteriaArea.find(".criteria-tab-item-on").addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
    $(obj).addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");

    switch (obj.id) {
        case "criteriaTab_shonin":
            $shoninObjects.removeClass("display-none");
            $historyObjects.addClass("display-none");
            //メーカープライベートコード、共通商品コードはタブで表示内容が変化するため
            $makerPrivateCodeObjects.slice(1, 3).addClass("display-none");
            $commonShohinCodeObjects.slice(1, 3).addClass("display-none");
            $sequence.eq(0).addClass("display-none");
            $searchType.val("0");
            //表示順が処理日時（承認履歴タブにのみ存在）の場合、メーカープライベートを選択
            if ($("input:radio[name='sequence']:checked").val() === "1") {
                $("input:radio[name='sequence']").val(["2"]);
            }
            //承認ルートの選択値によって承認待ちチェックボックスを非表示
            asChangeSelectShoninRoute();
            break;
        case "criteriaTab_history":
            $shoninObjects.addClass("display-none");
            $historyObjects.removeClass("display-none");
            //メーカープライベートコード、共通商品コードはタブで表示内容が変化するため
            $makerPrivateCodeObjects.slice(1, 3).removeClass("display-none");
            $commonShohinCodeObjects.slice(1, 3).removeClass("display-none");
            $sequence.eq(0).removeClass("display-none");
            $searchType.val("1");
            //承認待ちチェックボックスをすべて表示
            $shoninWait.removeClass("display-none");
            break;
    }
}

/**
 * タブとアイテムの初期表示
 */
function asInitializeTabAndItem() {
    let $criteriaTab_shonin = $("#criteriaTab_shonin");
    let $criteriaTab_history = $("#criteriaTab_history");
    let $itemShonin = $(".itemShonin");
    let $itemHistory = $(".itemHistory");
    let $searchType = $("#searchType");
    switch ($searchType.val()) {
        case "0":
            $criteriaTab_shonin.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_history.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $itemShonin.removeClass("display-none");
            $itemHistory.addClass("display-none");
            $searchType.val("0");
            break;
        case "1":
            $criteriaTab_shonin.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_history.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $itemHistory.removeClass("display-none");
            $itemShonin.addClass("display-none");
            $searchType.val("1");
            break;
    }
}

/**
 * 開始日指定なしボタン
 */
function clearDateBaseDate() {
    $("#dateBaseDateFrom_Y").val("");
    $("#dateBaseDateFrom_M").val("");
    $("#dateBaseDateFrom_D").val("");
    dateBaseDateFrom.setWeekName();
}

/**
 * コード・指定方法の変更時処理。makerPrivateCode
 */
function asChangeMakerPrivateCodeMethod() {
    const $makerPrivateCodeRangeArea = $("#makerPrivateCodeRangeArea");
    const $makerPrivateCodeListArea = $("#makerPrivateCodeListArea");

    switch ($(searchForm.makerPrivateCodeMethod).filter(":checked").val()) {
        case "1":
        case "3":
            //値指定 or 前方一致
            $(searchForm.makerPrivateCodeFrom).prop("disabled", false);
            $(searchForm.makerPrivateCodeTo).prop("disabled", true);
            $(searchForm.makerPrivateCodeList).prop("disabled", true);
            $makerPrivateCodeListArea.hide();
            $makerPrivateCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.makerPrivateCodeFrom).prop("disabled", true);
            $(searchForm.makerPrivateCodeTo).prop("disabled", true);
            $(searchForm.makerPrivateCodeList).prop("disabled", false);
            $makerPrivateCodeRangeArea.hide();
            $makerPrivateCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.makerPrivateCodeFrom).prop("disabled", false);
            $(searchForm.makerPrivateCodeTo).prop("disabled", false);
            $(searchForm.makerPrivateCodeList).prop("disabled", true);
            $makerPrivateCodeListArea.hide();
            $makerPrivateCodeRangeArea.show();
            break;
    }
}

/**
 * コード・指定方法の変更時処理。commonShohinCodeMethod
 */
function asChangeCommonShohinCodeMethod() {
    const $commonShohinCodeRangeArea = $("#commonShohinCodeRangeArea");
    const $commonShohinCodeListArea = $("#commonShohinCodeListArea");
    switch ($(searchForm.commonShohinCodeMethod).filter(":checked").val()) {
        case "1":
        case "3":
            //値指定 or 前方一致
            $(searchForm.commonShohinCodeFrom).prop("disabled", false);
            $(searchForm.commonShohinCodeTo).prop("disabled", true);
            $(searchForm.commonShohinCodeList).prop("disabled", true);
            $commonShohinCodeListArea.hide();
            $commonShohinCodeRangeArea.show();
            break;
        case "2":
            //複数指定
            $(searchForm.commonShohinCodeFrom).prop("disabled", true);
            $(searchForm.commonShohinCodeTo).prop("disabled", true);
            $(searchForm.commonShohinCodeList).prop("disabled", false);
            $commonShohinCodeRangeArea.hide();
            $commonShohinCodeListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.commonShohinCodeFrom).prop("disabled", false);
            $(searchForm.commonShohinCodeTo).prop("disabled", false);
            $(searchForm.commonShohinCodeList).prop("disabled", true);
            $commonShohinCodeListArea.hide();
            $commonShohinCodeRangeArea.show();
            break;
    }
}

/**
 * セレクトボックスの変更時処理。selectShoninRoute
 */
function asChangeSelectShoninRoute() {
    let step = $("#selectShoninRoute option:selected").data("step");
    const $shoninWait = $("#shoninWaitArea > label");
    //初期化
    $shoninWait.addClass("display-none");
    //承認ルートで設定された承認段階の最大値までチェックボックスを表示
    for (let i = 1; i <= step; i++) {
        $shoninWait.eq(i - 1).removeClass("display-none");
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

//loadMeisai--------------------
//region loadMeisai用の関数（商品情報承認一覧 明細画面）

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
    aspit.saveCookie("notShonin", $(searchForm.notShonin).val());
    aspit.saveCookie("radioShoninUser", $(searchForm.radioShoninUser).val());
    aspit.saveCookie("sequence", $(searchForm.sequence).val());

    //検索実行
    if ($(searchForm.searchType).val() === "0") {
        //商品情報承認タブ
        as_loadMeisaiShonin(aspit.getFormData(searchForm, null, null));
    } else {
        //承認履歴タブ
        as_loadMeisaiHistory(aspit.getFormData(searchForm, null, null));
    }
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
 * loadMeisaiShonin用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadMeisaiShonin(vObj, vPaginatorName) {
    const xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisai_loadMeisaiShonin()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
        }
        return;
    }
    //検索実行
    as_loadMeisaiShonin(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisai_loadMeisaiShonin() {
    let $obj;
    const detailCount = $("#detailCount").val() - 0;
    let xIdx;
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
function as_loadMeisaiShonin(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer",
        name: "as_loadShoninMeisai",
        url: URL_LOAD_MEISAI_SHONIN,
        data: vData,
        success: as_loadMeisaiShonin_success,
        error: as_loadMeisaiShonin_error,
        complete: as_loadMeisaiShonin_complete
    });
}

/**
 * as_loadMeisaiShoninの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiShonin_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisaiShonin").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            //承認ボタンを表示
            $("#actionShonin").removeClass("display-none");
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
 * as_loadMeisaiShoninのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiShonin_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * loadMeisaiShonin用の承認実行処理
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */

function as_loadMeisaiShonin_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 承認実行処理。
 *
 */
function asOnClick_shonin() {
    // 画面上のチェックボックスを確認
    if ($("#detailTable_loadMeisaiShonin input[type=checkbox]:checked").size() === 0) {
        alert("対象が選択されていません。\n検索結果より、承認する商品を選択してください。\n（複数選択可）");
        return false;
    }

    /*
    // 別ページのチェックボックス状態を確認
    let existCheck = ($("#existCheck").val() !== "");
    */

    //承認実行バッチ

}

//endregion

//loadMeisaiHistory--------------------
//region loadMeisaiHistory用の関数（商品情報承認履歴 明細画面）

//同時実行抑止のための、明細追加可否フラグ
let appendable_loadMeisaiHistory = false;

/**
 * loadMeisaiHistoryボタン押下時処理。
 */
function asOnClick_loadMeisaiHistory() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadMeisaiHistory()) {
        return;
    }
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_SEARCH))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //クッキー値保存
    aspit.saveCookie("shoninStatus", $(searchForm.shoninStatus).val());
    aspit.saveCookie("radioShoninUser", $(searchForm.radioShoninUser).val());
    aspit.saveCookie("sequence", $(searchForm.sequence).val());

    //検索実行
    as_loadMeisaiHistory(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisaiHistory() {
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
 * loadMeisaiHistory用のページネーション開始処理。
 *
 * @param vObj           押下ボタン<img> or 選択変更<select>
 * @param vPaginatorName ページネーションのname（※vForm内にページネーションが無ければならない）
 */
function asStartPagination_loadMeisaiHistory(vObj, vPaginatorName) {
    const xPrevValue = vObj.prevValue;
    //入力明細データを検証する
    if (!afValidateMeisai_loadMeisaiHistory()) {
        if (vObj.tagName.toLowerCase() === "select") {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
        }
        return;
    }
    //検索実行
    as_loadMeisaiHistory(aspit.getFormData(meisaiForm, null, vPaginatorName));
}

/**
 * 明細フォーム入力データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateMeisai_loadMeisaiHistory() {
    let $obj;
    const detailCount = $("#detailCount").val() - 0;
    let xIdx;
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
function as_loadMeisaiHistory(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //スマートフォン用の明細追加可否フラグを初期化
    appendable_loadMeisaiHistory = false;
    //Ajax呼び出し
    aspit.load({
        selector: "#resultContainer",
        name: "as_loadMeisaiHistory",
        url: URL_LOAD_MEISAI_HISTORY,
        data: vData,
        success: as_loadMeisaiHistory_success,
        error: as_loadMeisaiHistory_error,
        complete: as_loadMeisaiHistory_complete
    });
}

/**
 * as_loadMeisaiHistoryの成功時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiHistory_success(responseText, textStatus, jqXHR) {
    switch ($("#resultCode_loadMeisaiHistory").val() - 0) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            //スマートフォン用の明細追加可否フラグを立てる
            appendable_loadMeisaiHistory = true;
            //承認ボタンを非表示
            $("#actionShonin").addClass("display-none");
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
 * as_loadMeisaiHistoryのエラー時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiHistory_error(responseText, textStatus, jqXHR) {
    //Ajaxエラー
    asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
}

/**
 * as_loadMeisaiHistoryの完了時処理。
 *
 * @param responseText レスポンステキスト
 * @param textStatus ステータス
 * @param jqXHR jQuery XHRオブジェクト
 */
function as_loadMeisaiHistory_complete(responseText, textStatus, jqXHR) {
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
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

    //ダウンロード用Exe起動処理要求
    as_kickExeDownload(aspit.getFormData(searchForm, null, null));
}

/**
 * ダウンロード用の条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_kickExeDownload() {
    if (!afValidate_loadMeisai()) {
        return false;
    }
    //チェックOK
    return true;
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
        name: "as_kickExeDownload", url: URL_KICK_EXE_DOWNLOAD, data: vData, success: json => { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //履歴レイヤを表示
                as_loadHistoryLayerDl(aspit.getFormData(null, null, null), "download", true);
                // 待ち合わせ（初回は10秒）
                setTimeout(() => {
                    as_waitDownload(json);
                }, 10000);
            } else {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }, error: () => { // Ajaxエラー時処理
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
 * ※このサンプルはkickExeDownloadが定義されていない場合、呼び出されません。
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
    const xMergeData = [{"name": "shoriId", "value": jsonOfWaiting.shoriId}, {"name": "batchId", "value": jsonOfWaiting.batchId}];
    const xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitDownload", url: URL_WAIT_DOWNLOAD, data: xData, success: json => { // 正常系処理
            if ($("#layerLevel1Container").css("display") === "block") {
                if (json.status < 100) {
                    //TODO: 必要ならば処理ステータス表示の更新
                    if (json.status > 0) {
                        $("#shoriStatusDownload_" + jsonOfWaiting.shoriId).text("処理中(" + json.status + "/5)");
                    }
                    //毎秒更新チェック
                    setTimeout(() => {
                        as_waitDownload(jsonOfWaiting);
                    }, 1000);
                } else {
                    //履歴レイヤを表示
                    let open = $("#tabArea_loadHistoryLayerDl div.criteria-tab-item-on").data("tabType");
                    as_loadHistoryLayerDl(aspit.getFormData(null, null, null), open, false);
                }
            }
        }, error: () => { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region loadHistoryLayerDl用の関数（ダウンロード履歴レイヤ）

/**
 * loadDlHistoryLayerボタン押下時処理。
 */
function asOnClick_loadHistoryLayerDl() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //確認メッセージ表示
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //レイヤ表示
    as_loadHistoryLayerDl(aspit.getFormData(null, null, null));
}

/**
 * 履歴レイヤ表示処理。
 *
 * @param {object} vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {string} open         初期表示タブ
 * @param {bool}   isProcessing 処理中フラグ
 */
function as_loadHistoryLayerDl(vData, open, isProcessing) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container", name: "as_loadHistoryLayerDl", url: URL_LOAD_HISTORY_LAYER_DL, data: vData, success: () => {
            const resultCode = $("#resultCode_loadHistoryLayerDl").val() - 0;
            initialize_loadHistoryLayerDl(resultCode, open, isProcessing);
        }, error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}


/**
 * 履歴レイヤの初期化処理。
 *
 * @param {numeric} resultCode   結果コード
 * @param {string}  open         初期表示タブ
 * @param {bool}    isProcessing 処理中フラグ
 */
function initialize_loadHistoryLayerDl(resultCode, open, isProcessing) {
    //TODO: 以下はレイヤレベル１の場合
    const xLayerLevel = 1;
    switch (resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
            const xExistsProcessing = $("#existsProcessing_loadHistoryLayerDl").val();

            //レイヤを初期化して表示
            const $progressMessage = $("#progressMessage_loadHistoryLayerDl");
            if (isProcessing) {
                $progressMessage.html(aspit.lfToBr("この画面を閉じても処理は継続されます。\n" + "条件によっては処理に時間がかかりますので、「閉じる」を押してしばらくしてから履歴画面から状況をご確認ください。"));
                $progressMessage.removeClass("display-none");
            } else {
                $progressMessage.empty().addClass("display-none");
            }
            aspit.openLayer(xLayerLevel);
            //初期表示タブを指定
            asSwitch_loadHistoryLayerDl_tab(open);

            // 処理中データが存在する場合１分毎に再表示
            if (xExistsProcessing) {
                const openTimestamp = $("#openTimestamp_loadHistoryLayerDl").val();
                setTimeout((vTimeStamp => () => {
                    // 出力履歴レイヤを表示し続けているとき（TimeStampが履歴レイヤ初期化時から更新されていない時）
                    if ($("#layerLevel1Container").css("display") === "block" && vTimeStamp === $("#openTimestamp_loadHistoryLayerDl").val()) {
                        const open = $("#tabArea_loadHistoryLayerDl div.criteria-tab-item-on").data("tabType");
                        const progress = !$("#progressMessage_loadHistoryLayerDl").hasClass("display-none");
                        as_loadHistoryLayerDl(aspit.getFormData(null, null, null), open, progress);
                    }
                })(openTimestamp), 60000);
            }
            break;
        default:
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
    }
}

/**
 * 履歴レイヤのタブ押下時処理。
 *
 * @param {object} obj 押下されたタブのオブジェクト
 */
function asOnClick_loadHistoryLayerDl_tab(obj) {
    asSwitch_loadHistoryLayerDl_tab($(obj).data("tabType"));
}

/**
 * 履歴レイヤのタブ切り替え処理。
 *
 * @param {string} open "download" or "upload" or "preview"
 */
function asSwitch_loadHistoryLayerDl_tab(open) {
    const $criteriaTab_download = $("#criteriaTab_download");
    const $criteriaTab_upload = $("#criteriaTab_upload");
    const $criteriaTab_preview = $("#criteriaTab_preview");
    const $criteriaTabContent_download = $("#criteriaTabContent_download");
    const $criteriaTabContent_upload = $("#criteriaTabContent_upload");
    const $criteriaTabContent_preview = $("#criteriaTabContent_preview");
    switch (open) {
        case "download":
            //ダウンロード
            $criteriaTab_download.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_upload.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_preview.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_download.removeClass("display-none");
            $criteriaTabContent_upload.addClass("display-none");
            $criteriaTabContent_preview.addClass("display-none");
            break;
        case "upload":
            //アップロード
            $criteriaTab_upload.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_download.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_preview.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_upload.removeClass("display-none");
            $criteriaTabContent_download.addClass("display-none");
            $criteriaTabContent_preview.addClass("display-none");
            break;
        case "preview":
            //帳票
            $criteriaTab_preview.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_upload.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_download.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_preview.removeClass("display-none");
            $criteriaTabContent_upload.addClass("display-none");
            $criteriaTabContent_download.addClass("display-none");
            break;
    }
}

/**
 * 履歴レイヤの詳細表示切り替え処理。
 *
 * @param {object} obj 押下された"検索設定参照"の<span>オブジェクト
 */
function asOnClick_loadHistoryLayerDl_detailLink(obj) {
    const $targetRow = $(obj).parents("tr").next();
    if ($targetRow.hasClass("display-none")) {
        $targetRow.removeClass("display-none");
    } else {
        $targetRow.addClass("display-none");
    }
}

//endregion

//region downloadCsv用の関数（指定ファイルのダウンロード）
/**
 * downloadCsvの処理。
 *
 * ファイルダウンロード処理。
 *
 * @param {object} vObj クリックされた対象のspanオブジェクト
 */
function downloadCsv(vObj) {
    const $this = $(vObj);
    downloadCsvForm.sourceType.value = $this.data("sourceType");
    downloadCsvForm.shoriId.value = $this.data("shoriId");
    downloadCsvForm.submit();
}

//endregion

//region loadHistoryLayerShonin用の関数（承認実行履歴レイヤ）

/**
 * loadHistoryLayerShoninボタン押下時処理。
 */
function asOnClick_loadHistoryLayerShonin() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //確認メッセージ表示
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return;
        }
    }
    isModified_meisaiForm = false;

    //レイヤ表示
    as_loadHistoryLayerShonin(aspit.getFormData(null, null, null));
}

/**
 * 履歴レイヤ表示処理。
 *
 * @param {object} vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {string} open         初期表示タブ
 * @param {bool}   isProcessing 処理中フラグ
 */
function as_loadHistoryLayerShonin(vData, open, isProcessing) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container", name: "as_loadHistoryLayerShonin", url: URL_LOAD_HISTORY_LAYER_SHONIN, data: vData, success: () => {
            const resultCode = $("#resultCode_loadHistoryLayerShonin").val() - 0;
            initialize_loadHistoryLayerShonin(resultCode, open, isProcessing);
        }, error: () => {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }, complete: () => {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}


/**
 * 履歴レイヤの初期化処理。
 *
 * @param {numeric} resultCode   結果コード
 * @param {string}  open         初期表示タブ
 * @param {bool}    isProcessing 処理中フラグ
 */
function initialize_loadHistoryLayerShonin(resultCode, open, isProcessing) {
    //TODO: 以下はレイヤレベル１の場合
    const xLayerLevel = 1;
    switch (resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
            const xExistsProcessing = $("#existsProcessing_loadHistoryLayerShonin").val();

            //レイヤを初期化して表示
            const $progressMessage = $("#progressMessage_loadHistoryLayerShonin");
            if (isProcessing) {
                $progressMessage.html(aspit.lfToBr("この画面を閉じても処理は継続されます。\n" + "条件によっては処理に時間がかかりますので、「閉じる」を押してしばらくしてから履歴画面から状況をご確認ください。"));
                $progressMessage.removeClass("display-none");
            } else {
                $progressMessage.empty().addClass("display-none");
            }
            aspit.openLayer(xLayerLevel);
            //初期表示タブを指定
            asSwitch_loadHistoryLayerShonin_tab(open);

            // 処理中データが存在する場合１分毎に再表示
            if (xExistsProcessing) {
                const openTimestamp = $("#openTimestamp_loadHistoryLayerShonin").val();
                setTimeout((vTimeStamp => () => {
                    // 出力履歴レイヤを表示し続けているとき（TimeStampが履歴レイヤ初期化時から更新されていない時）
                    if ($("#layerLevel1Container").css("display") === "block" && vTimeStamp === $("#openTimestamp_loadHistoryLayerShonin").val()) {
                        const open = $("#tabArea_loadHistoryLayerShonin div.criteria-tab-item-on").data("tabType");
                        const progress = !$("#progressMessage_loadHistoryLayerShonin").hasClass("display-none");
                        as_loadHistoryLayerShonin(aspit.getFormData(null, null, null), open, progress);
                    }
                })(openTimestamp), 60000);
            }
            break;
        default:
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
    }
}

/**
 * 履歴レイヤのタブ押下時処理。
 *
 * @param {object} obj 押下されたタブのオブジェクト
 */
function asOnClick_loadHistoryLayerShonin_tab(obj) {
    asSwitch_loadHistoryLayerShonin_tab($(obj).data("tabType"));
}

/**
 * 履歴レイヤのタブ切り替え処理。
 *
 * @param {string} open "download" or "upload" or "preview"
 */
function asSwitch_loadHistoryLayerShonin_tab(open) {
    const $criteriaTab_download = $("#criteriaTab_download");
    const $criteriaTab_upload = $("#criteriaTab_upload");
    const $criteriaTab_preview = $("#criteriaTab_preview");
    const $criteriaTabContent_download = $("#criteriaTabContent_download");
    const $criteriaTabContent_upload = $("#criteriaTabContent_upload");
    const $criteriaTabContent_preview = $("#criteriaTabContent_preview");
    switch (open) {
        case "download":
            //ダウンロード
            $criteriaTab_download.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_upload.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_preview.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_download.removeClass("display-none");
            $criteriaTabContent_upload.addClass("display-none");
            $criteriaTabContent_preview.addClass("display-none");
            break;
        case "upload":
            //アップロード
            $criteriaTab_upload.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_download.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_preview.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_upload.removeClass("display-none");
            $criteriaTabContent_download.addClass("display-none");
            $criteriaTabContent_preview.addClass("display-none");
            break;
        case "preview":
            //帳票
            $criteriaTab_preview.addClass("criteria-tab-item-on").removeClass("criteria-tab-item-off");
            $criteriaTab_upload.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTab_download.addClass("criteria-tab-item-off").removeClass("criteria-tab-item-on");
            $criteriaTabContent_preview.removeClass("display-none");
            $criteriaTabContent_upload.addClass("display-none");
            $criteriaTabContent_download.addClass("display-none");
            break;
    }
}

/**
 * 履歴レイヤの詳細表示切り替え処理。
 *
 * @param {object} obj 押下された"検索設定参照"の<span>オブジェクト
 */
function asOnClick_loadHistoryLayerShonin_detailLink(obj) {
    const $targetRow = $(obj).parents("tr").next();
    if ($targetRow.hasClass("display-none")) {
        $targetRow.removeClass("display-none");
    } else {
        $targetRow.addClass("display-none");
    }
}

//endregion
