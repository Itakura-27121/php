/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_LAYER_FACE_IMAGE: false */
/*global URL_DELETE_MASTER_FACE_IMAGE: false */
/*global MIN_YEAR: false */
/*global MAX_YEAR: false */


/**
 * 「マスタ／認証時画像照会」画面用JavaScriptファイル
 *
 * @version  Rev 22.6.14  No.196 (株)トリプルアイズ顔認証システム連携機能追加（s-1083） 新規作成 by 吉村
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} pageLimit
 * @property {Object} identifyResult
 */

//DateObj
var dateTargetDateFrom;
var dateTargetDateTo;
//セレクトボックス用のDeferredインタフェース
var dfd_tenpo;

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
            case "loadMeisai_bottom_first":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "first");
                break;
            case "loadMeisai_prev":
            case "loadMeisai_bottom_prev":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "prev");
                break;
            case "loadMeisai_next":
            case "loadMeisai_bottom_next":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "next");
                break;
            case "loadMeisai_last":
            case "loadMeisai_bottom_last":
                //ページネーション処理（明細部）
                asStartPagination_loadMeisai(this, "last");
                break;
            case "img_targetDateFrom_calender":
                //対象期間(From)（抽出条件コンテンツ・カレンダー）
                dateTargetDateFrom.openCalendar();
                break;
            case "img_targetDateTo_calender":
                //対象期間(To)（抽出条件コンテンツ・カレンダー）
                dateTargetDateTo.openCalendar();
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
    aspit.setStandardMinYear(MIN_YEAR);
    aspit.setStandardMaxYear(MAX_YEAR);
    aspit.setCalenderCallChangeEvent();
    dateTargetDateFrom = aspit.getDateObj("targetDateFrom", "対象期間(From)");
    dateTargetDateTo = aspit.getDateObj("targetDateTo", "対象期間(To)");
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //店舗セレクト用
    var tenpoCriteriaFactory = function () {
        return {"kigyoCode": 0};
    };
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "code", "name", tenpoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての店舗"
    }]);
    /*--------------------
     * 検索レイヤ表示用
     */
    //店舗検索レイヤ
    aspit.addSearchLayer("tenpo", "#tenpoSearchContainer", 1, "#tenpo", "code", "name", tenpoCriteriaFactory);
    //従業員検索レイヤ
    aspit.addTextSearchLayer("employee", "#employeeSearchContainer", 1, "#employeeCode", "#employeeName", function () {
        return {};
    });

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：検索対象
    $(document).on("change", "#searchForm input.image-type", asChangeImageType);
    //検索フォーム：対象期間
    $(document).on("change", "#searchForm input.target-date-range", asChangeTargetDateRange);
    //検索フォーム：対象期間・From～To
    $(document).on("change", "#targetDateFrom_Y, #targetDateFrom_M, #targetDateFrom_D", dateTargetDateFrom.setWeekName);
    $(document).on("change", "#targetDateTo_Y, #targetDateTo_M, #targetDateTo_D", dateTargetDateTo.setWeekName);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", function () {
        $("#loadMeisai_bottom_page").val($("#loadMeisai_page").val());
        $("#loadMeisai_bottom_limit").val($("#loadMeisai_limit").val());
        asStartPagination_loadMeisai(this, this.name);
    });
    $(document).on("change", "#loadMeisai_bottom_page, #loadMeisai_bottom_limit", function () {
        $("#loadMeisai_page").val($("#loadMeisai_bottom_page").val());
        $("#loadMeisai_limit").val($("#loadMeisai_bottom_limit").val());
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：リンクテキストの押下イベント
    $(document).on("click", "#detailTable_loadMeisai span.link-text", function () {
        asOnClick_loadLayerFaceImage($(this).data("rowNumber"));
    });

    /*--------------------
     * レイヤイベント割り当て
     */
    //削除ボタン押下イベント
    $(document).on("click", "#layerContainer_loadLayerFaceImage div.delete-master-face-image", function () {
        asOnClick_deleteMasterFaceImage($(this).data("kigyoCode"), $(this).data("shainCode"), $(this).data("patternId"));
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
    $("#employeeName").text("");
    //クッキー値の適用
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 10));
    $(searchForm.identifyResult).val([aspit.loadCookie("identifyResult", 1)]);
    //表示制御
    asToggleSearchBlock(true);
    asChangeImageType();
    asChangeTargetDateRange();
    dateTargetDateFrom.setWeekName();
    dateTargetDateTo.setWeekName();

    //セレクトボックス初期化処理
    dfd_tenpo()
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
 * 検索対象の変更時処理。
 */
function asChangeImageType() {
    aspit.log("asChangeImageType()");
    if ($("#searchForm input.image-type").filter(":checked").val() === "identify") {
        //認証時顔画像
        $("#searchForm .only-identify input, #searchForm .only-identify select").prop("disabled", false);
        $("#img_targetDateFrom_calender").removeClass("display-none");
        $("#img_targetDateFrom_calender_off").addClass("display-none");
        asChangeTargetDateRange();
    } else {
        //マスタ顔画像
        $("#searchForm .only-identify input, #searchForm .only-identify select").prop("disabled", true);
        $("#img_targetDateFrom_calender, #img_targetDateTo_calender").addClass("display-none");
        $("#img_targetDateFrom_calender_off, #img_targetDateTo_calender_off").removeClass("display-none");
    }
}

/**
 * 検索対象の変更時処理。
 */
function asChangeTargetDateRange() {
    aspit.log("asChangeTargetDateRange()");
    if ($("#searchForm .target-date-range").filter(":checked").val() === "4") {
        //範囲指定
        $("#targetDateToArea select").prop("disabled", false);
        $("#img_targetDateTo_calender").removeClass("display-none");
        $("#img_targetDateTo_calender_off").addClass("display-none");
    } else {
        //単日指定
        $("#targetDateToArea select").prop("disabled", true);
        $("#img_targetDateTo_calender").addClass("display-none");
        $("#img_targetDateTo_calender_off").removeClass("display-none");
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
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_loadMeisai()) {
        return;
    }

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("identifyResult", $(searchForm.identifyResult).filter(":checked").val());

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //店舗名：必須チェック
    if (!aspit.validateSelected($("#tenpo"), "店舗名", [])) {
        return false;
    }

    //従業員：コードチェック(最大8桁)
    if (!aspit.validateNumericCode1($("#employeeCode"), "コード", 8)) {
        return false;
    }

    if ($("#searchForm input.image-type").filter(":checked").val() === "identify") {
        //対象期間：日付チェック・大小チェック・１か月以内
        if (!aspit.validateDateByPrefix("targetDateFrom", "対象期間(開始)", true, false, MIN_YEAR, MAX_YEAR)) {
            return false;
        }
        if ($("#searchForm .target-date-range").filter(":checked").val() === "4") {
            if (!aspit.validateDateByPrefix("targetDateTo", "対象期間(終了)", true, false, MIN_YEAR, MAX_YEAR)) {
                return false;
            }
            if (!aspit.validateCompareDateByPrefix("targetDateFrom", "targetDateTo", "対象期間")) {
                return false;
            }
            var borderDate = moment(aspit.getDateByPrefix("targetDateFrom")).add(1, "months").format("YYYY/MM/DD");
            if (borderDate <= aspit.getDateByPrefix("targetDateTo")) {
                alert("対象期間は１か月以内で入力してください。");
                aspit.setFocus($("#targetDateFrom_Y"));
                return false;
            }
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

//region loadLayerFaceImage用の関数（顔画像照会レイヤ）

/**
 * loadLayerFaceImageボタン押下時処理。
 *
 * @param {int} rowNumber 行番号
 */
function asOnClick_loadLayerFaceImage(rowNumber) {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //レイヤ表示
    as_loadLayerFaceImage(aspit.getFormData(meisaiForm, [{"name": "rowNumber", "value": rowNumber}]));
}

/**
 * レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadLayerFaceImage(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //メッセージを非表示・レイヤラッパーをクリア
    asHideMainMessage();
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadLayerFaceImage"
        , url: URL_LOAD_LAYER_FACE_IMAGE
        , data: vData
        , success: function () {
            $("#detailArea_loadLayerFaceImage img").each(function() {
                var $img = $(this);
                aspit.ajaxJSON({
                    name: "as_loadLayerFaceImage_loadImage"
                    , url: $img.data("url")
                    , type: "GET"
                    , success: function (json) {
                        if (json["result"]) {
                            $img.attr("src", json["fileUrl"]);
                        } else {
                            $img.after(json["resultMessage"]);
                            $img.remove();
                        }
                    }
                });
            });
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel, 50);
        }
        , error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region deleteMasterFaceImage用の関数（マスタ顔画像を削除する）

/**
 * deleteMasterFaceImageボタン押下時処理。
 *
 * @param kigyoCode 企業CD
 * @param shainCode 社員CD
 * @param patternId パターンID
 */
function asOnClick_deleteMasterFaceImage(kigyoCode, shainCode, patternId) {
    $("#messageText_loadLayerFaceImage").empty();
    $("#messageContainer_loadLayerFaceImage").addClass("display-none");
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm("マスタ顔画像を削除してよいですか？")) {
        return;
    }

    //削除実行
    var xMergeData = [
        {"name": "kigyoCode", "value": kigyoCode},
        {"name": "shainCode", "value": shainCode},
        {"name": "patternId", "value": patternId}
    ];
    as_deleteMasterFaceImage(aspit.getFormData(null, xMergeData), patternId);
}

/**
 * 削除実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param patternId パターンID
 */
function as_deleteMasterFaceImage(vData, patternId) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_deleteMasterFaceImage"
        , url: URL_DELETE_MASTER_FACE_IMAGE
        , data: vData
        , success: function (json) { // 正常系処理
            if (json["result"]) {
                //削除成功
                $("#faceImageContainer_" + patternId).remove();
                if ($("#detailArea_loadLayerFaceImage div.face-image-container").length === 0) {
                    $("#messageText_loadLayerFaceImage").html("マスタ顔画像が登録されていません");
                } else {
                    $("#messageText_loadLayerFaceImage").html(getAspitMessage(CODE_DELETE_SUCCESSFUL));
                }
                $("#messageContainer_loadLayerFaceImage").removeClass("display-none");
            } else {
                //削除エラー
                switch (json.errorCode) {
                    case 2:
                        alert("サーバ処理エラーが発生しました。時間をおいて再度実行してください。");
                        break;
                    default:
                        alert("サーバ処理エラーが発生しました。問題が解決しない場合は、お手数ですがアスピットまでお問い合わせください。");
                        break;
                }
                aspit.log(json["resultMessage"], "as_deleteMasterFaceImage");
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            $("#messageText_loadLayerFaceImage").html(aspit.lfToBr(getAspitMessage(CODE_DB_ERROR)));
            $("#messageContainer_loadLayerFaceImage").removeClass("display-none");
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
