/*以下、グローバル変数定義 */
/*global dataForm: false */
/*global URL_KICK_EXE_DOWNLOAD: false */
/*global URL_WAIT_DOWNLOAD: false */
/*global URL_LOAD_HISTORY_LAYER: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */


//TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。

/**
 * 「メニュー別商品情報」画面用JavaScriptファイル
 *
 * @version  Rev 23.9.25  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */

/**
 * データフォームの要素定義
 *
 * @typedef {Object} dataForm
 * @property {Object} enableSearchName
 * @property {Object} minAmount
 * @property {Object} maxAmount
 */

//DateObj
let baseDate;
//セレクトボックス用のDeferredインタフェース
let dfd_gyotai;
let dfd_tenpo;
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
    $(document).on("click", ".text-button, .image-button, .image-icon, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandKickExeDownload":
                //ダウンロード（コマンドリスト）
                asOnClick_kickExeDownload();
                break;
            case "commandLoadHistoryLayer":
                //履歴レイヤ（コマンドリスト）
                asOnClick_loadHistoryLayer();
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "img_baseDate_calender":
                //基準日（抽出条件コンテンツ・カレンダー）
                baseDate.openCalendar();
                break;
            case "allergen_on":
                //アレルゲン情報タブ表示制御（閉じる）
                asDisplayTabControl(true);
                break;
            case "allergen_off":
                //アレルゲン情報タブ表示制御（開く）
                asDisplayTabControl(false);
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

    aspit.setCalenderCallChangeEvent();
    // 取扱食材基準日
    baseDate = aspit.getDateObj("baseDate", "基準日");
    baseDate.minYear = MIN_YEAR;
    baseDate.maxYear = MAX_YEAR;

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    const $gyotai = $("#gyotai");
    const $tenpo = $("#tenpo");

    //業態セレクト用
    let gyotaiCriteriaFactory = function () {
        return {};
    };
    if ($gyotai.length) {
        dfd_gyotai = aspit.createSelectboxDeferred("gyotai", "#gyotai", "code", "name", gyotaiCriteriaFactory, "0", false, [{
            value: "0",
            text: "選択してください"
        }]);
    } else {
        dfd_gyotai = aspit.createDummyDeferred();
    }

    //店舗セレクト用
    let tenpoCriteriaFactory = function () {
        return {};
    };
    if ($tenpo.length) {
        dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "code", "name", tenpoCriteriaFactory, "0", false, [{
            value: "0",
            text: "選択してください"
        }]);
    }

    /*--------------------
     * 検索レイヤ表示用
     */

    //業態検索レイヤ
    aspit.addSearchLayer("gyotai", "#gyotaiLabel", 1, "#gyotai", "code", "name", gyotaiCriteriaFactory);
    //店舗検索レイヤ
    aspit.addSearchLayer("tenpo", "#tenpoLabel", 1, "#tenpo", "code", "name", tenpoCriteriaFactory);

    /*--------------------
     * データフォームイベント割り当て
     */

    //検索フォーム：取扱食材基準日
    $(document).on("change", "#baseDate_Y, #baseDate_M, #baseDate_D", baseDate.setWeekName);

    //メーカーレイヤ実装
    $(document).on("click", "#makerSearch", () => {
        aspit.openSfMakerSearchLayer("makerNameArea", "makerName");
    });

    //JICFSカテゴリ実装
    $(document).on("click", "#jicfsSearch", () => {
        aspit.openSfJicfsSearchLayer("jicfsArea", "jicfsCode", "jicfsName");
    });

    //メーカー名およびJICFSカテゴリの削除ボタン押下時処理
    $(document).on("click", "div.sf-maker-name-area div.delete, div.sf-jicfs-area div.delete", (event) => {
        $(event.target).parent().remove();
    });

    //「アレルゲンコンタミを含む」チェックボックスの表示制御
    $(document).on("change", "#allergenSelect", asControlAllergenContamination);

    //表示単位のラジオボタンによる表示制御
    $(document).on("change","[name=displayKubun]:checked", asControlDisplayKubun);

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
    asControlDisplayKubun();
    asControlAllergenContamination();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandKickExeDownload_Excel,#commandKickExeDownload_csv,#commandLoadHistoryLayer, #allergen_on").removeClass("display-none");
    }
    //セレクトボックス初期化処理
    $("#gyotai, #tenpo").empty();
    jQuery.when(dfd_tenpo(), dfd_gyotai())
        .fail(function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }).always(aspit.closeLoadingWait);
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
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "メニュー別商品情報"))) {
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

/**
 * 表示単位の表示制御
 */
function asControlDisplayKubun() {
    const $gyotaiLabel = $("#gyotaiLabel");
    const $tenpoLabel = $("#tenpoLabel");
    const $gyotaiSelect= $("#gyotaiSelect");
    const $tenpoSelect = $("#tenpoSelect");
    if ($("[name=displayKubun]:checked").val() === "1") {
        $gyotaiLabel.removeClass("display-none");
        $gyotaiSelect.removeClass("display-none");
        $tenpoLabel.addClass("display-none");
        $tenpoSelect.addClass("display-none");
    } else {
        $gyotaiLabel.addClass("display-none");
        $gyotaiSelect.addClass("display-none");
        $tenpoLabel.removeClass("display-none");
        $tenpoSelect.removeClass("display-none");
    }
}

/**
 * アレルゲン情報タブの表示制御
 *
 */
function asDisplayTabControl(vFlg) {
    if (vFlg) {
        $("#allergen_on").addClass("display-none");
        $("#allergen_off").removeClass("display-none");
        $(".allergenContents").addClass("display-none");
    } else {
        $("#allergen_off").addClass("display-none");
        $("#allergen_on").removeClass("display-none");
        $(".allergenContents").removeClass("display-none");
    }
}

/**
 * 「アレルゲンコンタミを含む」チェックボックスの表示制御
 *
 */
function asControlAllergenContamination() {
    const selectVal = $("[name=allergenSelect] option:selected").val();
    const $allergenIncluded = $("[name=allergenIncluded]");
    if (selectVal === "1" || selectVal === "2") {
        $allergenIncluded.prop("disabled", false);
    } else {
        $allergenIncluded.prop("disabled", true);
    }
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

    //TODO: 必要な場合は検索条件の名称を<input type="hidden">に埋め込むと良い

    //ダウンロード用Exe起動処理要求
    as_kickExeDownload(aspit.getFormData(searchForm, null, null));
}

/**
 * ダウンロード用の条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_kickExeDownload() {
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
        name: "as_kickExeDownload"
        , url: URL_KICK_EXE_DOWNLOAD
        , data: vData
        , success: json => { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //履歴レイヤを表示
                as_loadHistoryLayer(aspit.getFormData(null, null, null), "download", true);
                // 待ち合わせ（初回は10秒）
                setTimeout(() => {
                    as_waitDownload(json);
                }, 10000);
            } else {
                asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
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
    const xMergeData = [
        {"name": "shoriId", "value": jsonOfWaiting.shoriId}
        ,
        {"name": "batchId", "value": jsonOfWaiting.batchId}
    ];
    const xData = aspit.getFormData(null, xMergeData, null);
    aspit.ajaxJSON({
        name: "as_waitDownload"
        , url: URL_WAIT_DOWNLOAD
        , data: xData
        , success: json => { // 正常系処理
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
                    var open = $("#tabArea_loadHistoryLayer div.criteria-tab-item-on").data("tabType");
                    as_loadHistoryLayer(aspit.getFormData(null, null, null), open, false);
                }
            }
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

//region loadHistoryLayer用の関数（履歴レイヤ）

/**
 * loadHistoryLayerボタン押下時処理。
 */
function asOnClick_loadHistoryLayer() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_loadHistoryLayer(aspit.getFormData(null, null, null));
}

/**
 * 履歴レイヤ表示処理。
 *
 * @param {object} vData        送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {string} open         初期表示タブ
 * @param {bool}   isProcessing 処理中フラグ
 */
function as_loadHistoryLayer(vData, open, isProcessing) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadHistoryLayer"
        , url: URL_LOAD_HISTORY_LAYER
        , data: vData
        , success: () => {
            const resultCode = $("#resultCode_loadHistoryLayer").val() - 0;
            initialize_loadHistoryLayer(resultCode, open, isProcessing);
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
 * 履歴レイヤの初期化処理。
 *
 * @param {numeric} resultCode   結果コード
 * @param {string}  open         初期表示タブ
 * @param {bool}    isProcessing 処理中フラグ
 */
function initialize_loadHistoryLayer(resultCode, open, isProcessing) {
    //TODO: 以下はレイヤレベル１の場合
    const xLayerLevel = 1;
    switch (resultCode) {
        case CODE_SUCCESSFUL:
        case CODE_PROCESSING:
            const xExistsProcessing = $("#existsProcessing_loadHistoryLayer").val();

            //レイヤを初期化して表示
            const $progressMessage = $("#progressMessage_loadHistoryLayer");
            if (isProcessing) {
                $progressMessage.html(aspit.lfToBr("この画面を閉じても処理は継続されます。\n" +
                    "条件によっては処理に時間がかかりますので、「閉じる」を押してしばらくしてから履歴画面から状況をご確認ください。"));
                $progressMessage.removeClass("display-none");
            } else {
                $progressMessage.empty().addClass("display-none");
            }
            aspit.openLayer(xLayerLevel);
            //初期表示タブを指定
            asSwitch_loadHistoryLayer_tab(open);

            // 処理中データが存在する場合１分毎に再表示
            if (xExistsProcessing) {
                const openTimestamp = $("#openTimestamp_loadHistoryLayer").val();
                setTimeout((vTimeStamp => () => {
                    // 出力履歴レイヤを表示し続けているとき（TimeStampが履歴レイヤ初期化時から更新されていない時）
                    if ($("#layerLevel1Container").css("display") === "block" && vTimeStamp === $("#openTimestamp_loadHistoryLayer").val()) {
                        const open = $("#tabArea_loadHistoryLayer div.criteria-tab-item-on").data("tabType");
                        const progress = !$("#progressMessage_loadHistoryLayer").hasClass("display-none");
                        as_loadHistoryLayer(aspit.getFormData(null, null, null), open, progress);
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
function asOnClick_loadHistoryLayer_tab(obj) {
    asSwitch_loadHistoryLayer_tab($(obj).data("tabType"));
}

/**
 * 履歴レイヤのタブ切り替え処理。
 *
 * @param {string} open "download" or "upload" or "preview"
 */
function asSwitch_loadHistoryLayer_tab(open) {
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
function asOnClick_loadHistoryLayer_detailLink(obj) {
    const $targetRow = $(obj).parents("tr").next();
    if ($targetRow.hasClass("display-none")) {
        $targetRow.removeClass("display-none");
    } else {
        $targetRow.addClass("display-none");
    }
}

//endregion
