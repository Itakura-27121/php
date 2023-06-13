/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global URL_PREVIEW: false */
/*global URL_LOAD_LAYER_OUTPUT_HISTORY: false */
/*global URL_UPDATE_PDF_KUBUN: false */
/*global downloadPdfForm: false */
/*global URL_LOAD_LAYER_OUTPUT_DETAIL: false */
/*global WORK_TENPO_CODE: false */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} selectNouhinBi
 * @property {Object} miShimeFlag
 * @property {Object} selectKigyoCode
 * @property {Object} selectKigyo
 * @property {Object} kigyoCodeList
 * @property {Object} selectTenpoCode
 * @property {Object} selectTenpo
 * @property {Object} selectBumon
 * @property {Object} selectShiiresakiCode
 * @property {Object} selectShiiresaki
 * @property {Object} blnDisplayBeforeHacchuShime
 */

/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} downloadPdfForm
 * @property {Object} fileName
 * @property {Object} isFileServer
 */

/**
 * 「検収記録表」画面用JavaScriptファイル
 *
 * @version Rev 18.7.6   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 川村
 * @version  Rev 23.5.16  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 */

//DateObj
var targetDate;
//編集フラグ
var isModified_meisaiForm;
// 閉じたフラグ
var isClose_layer;

//セレクトボックス用のDeferredインタフェース
var dfd_eigyosho;
var dfd_kigyoCode;
var dfd_tenpoCode;
var dfd_bumonPkey;
var dfd_shiiresakiPkey;

var $userType = $("#idUserType");
// ユーザータイプ定数
var USER_TYPE_SHIIRE = "2";
var USER_TYPE_KIGYO = "3";
var USER_TYPE_TENPO = "4";

// 企業店舗選択定数
var TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO = 4;

//region 共通定義の上書き関数

/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 18.7.6   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 川村
 * @version  Rev 23.5.16  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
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
            case "commandPreview":
                //プレビュー（コマンドリスト）
                if ($userType.val() !== USER_TYPE_SHIIRE) {
                    asCookieSave();
                }
                asOnClick_preview();
                break;
            case "commandOutputHistory":
                //出力履歴（コマンドリスト）
                as_loadLayerOutputHistory();
                break;
            case "commandConfigurePdf":
                //帳票設定（コマンドリスト）
                aspit.openConfigurePdfLayer();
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
            case "img_targetDate_calender":
                //更新日付(単日指定)（抽出条件コンテンツ・カレンダー）
                targetDate.openCalendar();
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * load_layer_output_historyのイベント
     */
    // pdf押下時
    $(document).on("click", ".pdf-button, .pdf-gray-button", function () {
        $(".pdf-button, .pdf-gray-button").prop("disabled", true);
        // 処理IDを取得する
        var $shoriId = $(this).find("#shoriId");
        // クリックされた該当ファイル名を取得する
        var $fileName = $(this).find("#pdf_fileName");

        //ファイル名を渡して表示
        if ($("#isEdge").val() === "true") {
            //Edge時ダウンロード
            asOnClick_downloadPdf($fileName.val());
        } else {
            // PDFポップアップ　
            asOnClick_previewPdf($fileName.val());
        }

        // クリックされたPDF有無区分をUPDATE
        if ($shoriId.val()) {
            asOnClick_updatePdfKubun($shoriId.val(), this.id);
            //一度だけ実行されるように
            $shoriId.val(null);
        }
        // 画像を変更する
        $(this).find("#pdfImage").addClass("display-none");
        $(this).find("#pdfGrayImage").removeClass("display-none");
        // クラスを変更する
        $(this).addClass("pdf-gray-button");
        $(this).removeClass("pdf-button");

        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".pdf-button, .pdf-gray-button").prop("disabled", false);
        }, 100);
    });

    // 出力対象押下時
    $(document).on("click", "#detailOutput", function () {
        // クリックされた行の処理IDを渡す
        as_loadLayerOutputDetail($(this).find("#shoriId").val());
    });

    /*--------------------
     * DateObj取得
     */
    // カレンダーのﾀｲﾄﾙ "納品日"
    targetDate = aspit.getDateObj("targetDate", "納品日", null, $("#idMinYear").val(), $("#idMaxYear").val());

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    var $eigyosho = $("#eigyosho");
    var $kigyoCode = $("#kigyoCode");
    var $tenpoCode = $("#tenpoCode");
    var $shiiresakiPkey = $("#shiiresakiPkey");

    var eigyoshoCriteriaFactory;
    var kigyoCriteriaFactory;
    var tenpoCriteriaFactory;
    var bumonCriteriaFactory;
    var shiiresakiCriteriaFactory;

    //営業所セレクト用
    if ($eigyosho.length) {
        eigyoshoCriteriaFactory = function () {
            return {
                "appendZeroValue": "1", "append9999All": "1"
            };
        };
        dfd_eigyosho = aspit.createSelectboxDeferred("eigyosho", "#eigyosho", "code", "name", eigyoshoCriteriaFactory, "9999");
    }

    // 企業セレクト用
    if ($userType.val() === USER_TYPE_SHIIRE) {
        kigyoCriteriaFactory = function () {
            return {
                "kigyoTenpo": TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO, "eigyoshoCode": $eigyosho.val()
            };
        };
        dfd_kigyoCode = aspit.createSelectboxDeferred("kigyo", "#kigyoCode", "code", "name", kigyoCriteriaFactory, "0", false, [{
            value: "0", text: "全ての企業"
        }]);
    }

    // 店舗セレクト用
    if ($userType.val() !== USER_TYPE_TENPO) {
        tenpoCriteriaFactory = function () {
            var kigyoCode = 0;
            if ($userType.val() === USER_TYPE_SHIIRE) {
                kigyoCode = $kigyoCode.val();
            }
            return {
                "kigyoTenpo": TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO, "kigyoCode": kigyoCode, "eigyoshoCode": $eigyosho.val()
            };
        };
        dfd_tenpoCode = aspit.createSelectboxDeferred("tenpo", "#tenpoCode", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
            value: "0", text: "全ての店舗"
        }]);
    }

    // 部門セレクト用
    bumonCriteriaFactory = function () {
        var kigyoCode = 0;
        var tenpoCode = 0;
        switch ($userType.val()) {
            case USER_TYPE_SHIIRE:
                kigyoCode = $kigyoCode.val();
                tenpoCode = $tenpoCode.val().substr(8, 4);
                break;
            case USER_TYPE_KIGYO:
                tenpoCode = $tenpoCode.val().substr(8, 4);
                break;
            case USER_TYPE_TENPO:
                tenpoCode = WORK_TENPO_CODE;
                break;
        }
        return {
            "kigyoTenpo": TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO,
            "kigyoCode": kigyoCode,
            "tenpoCode": tenpoCode,
            "eigyoshoCode": $eigyosho.val(),
            "nameOnly": 1
        };
    };
    dfd_bumonPkey = aspit.createSelectboxDeferred("bumon", "#bumonPkey", "pkey", "name", bumonCriteriaFactory, "0", false, [{
        value: "0", text: "全ての部門"
    }]);

    //仕入先セレクト用
    if ($userType.val() !== USER_TYPE_SHIIRE) {
        shiiresakiCriteriaFactory = function () {
            var tenpoCode = 0;
            if ($userType.val() === USER_TYPE_TENPO) {
                tenpoCode = WORK_TENPO_CODE;
            } else {
                tenpoCode = $tenpoCode.val().substr(8, 4);
            }
            return {
                "tenpoCode": tenpoCode
            };
        };
        dfd_shiiresakiPkey = aspit.createSelectboxDeferred("shiiresaki", "#shiiresakiPkey", "pkey", "name", shiiresakiCriteriaFactory, "0", false, [{
            value: "0", text: "全ての仕入先"
        }]);

    }

    //検索フォーム：セレクトの変更イベント（店舗ログイン時実装の必要無し）
    if ($userType.val() !== USER_TYPE_TENPO) {
        if ($userType.val() === USER_TYPE_SHIIRE) {
            if ($("#eigyosho").length) {
                //検索フォーム：営業所セレクトの変更イベント（企業->店舗->部門）
                $(document).on("change", "#eigyosho", function () {
                    dfd_kigyoCode()
                        .then(dfd_tenpoCode)
                        .then(dfd_bumonPkey)
                        .fail(function () {
                            asShowCriticalErrorMessage(CODE_DB_ERROR);
                        });
                });
            }
            //検索フォーム：企業セレクトの変更イベント（店舗->部門）
            $(document).on("change", "#kigyoCode", function () {
                dfd_tenpoCode()
                    .then(dfd_bumonPkey)
                    .fail(function () {
                        asShowCriticalErrorMessage(CODE_DB_ERROR);
                    });
            });
        } else {
            //検索フォーム：店舗セレクトの変更イベント（仕入先）
            $(document).on("change", "#tenpoCode", function () {
                dfd_shiiresakiPkey()
                    .fail(function () {
                        asShowCriticalErrorMessage(CODE_DB_ERROR);
                    });
            });
        }
        //検索フォーム：店舗セレクトの変更イベント（部門）
        $(document).on("change", "#tenpoCode", function () {
            dfd_bumonPkey()
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                });
        });
    }

    /*--------------------
     * 検索レイヤ表示用
     */
    if ($eigyosho.length) {
        //営業所検索レイヤ
        aspit.addSearchLayer("eigyosho", "#idEigyoshoSearch", 1, "#eigyosho", "code", "name", eigyoshoCriteriaFactory);
    }

    // 企業検索レイヤ表示
    if ($kigyoCode.length) {
        aspit.apiSearch["kigyo"] = new AspitSearchKigyo();
        $(document).on("click", "#idKigyoSearch", function () {
            aspit.openSearchLayer(1, "kigyo", "#kigyoCode", "code", "name", kigyoCriteriaFactory);
        });
    }

    // 店舗検索レイヤ表示
    if ($tenpoCode.length) {
        // 企業ログイン時
        aspit.apiSearch["tenpo"] = new AspitSearchTenpo();
        $(document).on("click", "#idTenpoSearch", function () {
            aspit.openSearchLayer(1, "tenpo", "#tenpoCode", "pkey", "name", tenpoCriteriaFactory);
        });
    }

    // 仕入検索レイヤ表示
    if ($shiiresakiPkey.length) {
        aspit.apiSearch["shiiresaki"] = new AspitSearchShiiresaki();
        $(document).on("click", "#idShiiresakiSearch", function () {
            aspit.openSearchLayer(1, "shiiresaki", "#shiiresakiPkey", "pkey", "name", shiiresakiCriteriaFactory);
        });
    }

    /*--------------------
     * 検索フォームイベント割り当て
     */
    // 日時更新イベント
    $(document).on("change", "#targetDate_Y, #targetDate_M, #targetDate_D", targetDate.setWeekName);

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#meisaiForm input, #meisaiForm select", function () {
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
 * @version Rev 18.7.6   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 川村
 * @version Rev 23.5.16  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 */
function asInitialize(vResetFlg) {
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }
    if ($userType.val() !== USER_TYPE_SHIIRE) {
        //クッキー値の適用
        asCookieLoad();
    }
    //表示制御
    asToggleSearchBlock(true);

    // 曜日のセット
    targetDate.setWeekName();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandPreview, #commandOutputHistory, #commandConfigurePdf").removeClass("display-none");
    }

    switch ($userType.val()) {
        case USER_TYPE_SHIIRE:
            // 仕入先ログイン時
            //セレクトボックス全部クリア
            $("#eigyosho, #kigyoCode, #tenpoCode,#bumonPkey").empty();
            if (dfd_eigyosho) {
                dfd_eigyosho()
                    .then(dfd_kigyoCode)
                    .then(dfd_tenpoCode)
                    .then(dfd_bumonPkey)
                    .fail(function () {
                        asShowCriticalErrorMessage(CODE_DB_ERROR);
                    })
                    .always(aspit.closeLoadingWait);
            } else {
                //->企業-->店舗-->部門の順に初期化し、最後に処理待ち画像非表示化
                dfd_kigyoCode()
                    .then(dfd_tenpoCode)
                    .then(dfd_bumonPkey)
                    .fail(function () {
                        asShowCriticalErrorMessage(CODE_DB_ERROR);
                    })
                    .always(aspit.closeLoadingWait);
            }
            break;

        case USER_TYPE_KIGYO:
            // 企業ログイン時
            //セレクトボックス全部クリア
            $("#tenpoCode, #bumonPkey, #shiiresakiPkey").empty();
            //->店舗-->部門／仕入先の順に初期化し、最後に処理待ち画像非表示化
            dfd_tenpoCode()
                .then(dfd_bumonPkey)
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                });
            dfd_tenpoCode()
                .then(dfd_shiiresakiPkey)
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                })
                .always(aspit.closeLoadingWait);
            break;

        case USER_TYPE_TENPO:
            // 店舗ログイン時
            //セレクトボックス全部クリア
            $("#bumonPkey, #shiiresakiPkey").empty();
            //->部門／仕入先を初期化し、最後に処理待ち画像非表示化
            dfd_bumonPkey()
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
                });
            dfd_shiiresakiPkey()
                .fail(function () {
                    asShowCriticalErrorMessage(CODE_DB_ERROR);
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
 * @version Rev 18.7.6   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 川村
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_meisaiForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "検収記録表"))) {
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
 * @version Rev 18.7.6   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 川村
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    isClose_layer = true;
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数

/**
 * 検索条件の表示切替処理。
 *
 * @param vFlg true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleSearchBlock(vFlg) {
    if (aspit.isSmartphone()) {
        $("#criteriaArea, #requestAdditionContainer").toggle(vFlg);
        $("#commandToggleCriteria").toggleClass("display-none", vFlg);
        if (vFlg) {
            aspit.scrollTop();
        }
    } else {
        aspit.toggleSearchBlock(vFlg);
    }
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.7.6   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 川村
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 *
 * @version Rev 18.7.6   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 川村
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 * @version Rev 18.7.6   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 川村
 */
function afValidateSearchForm() {
    //日付：日付妥当性チェック
    return aspit.validateDateByPrefix("targetDate", "納品日", true, false);
}

/**
 * クッキーを保存する。
 *
 * @version Rev 18.7.6   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 川村
 */
function asCookieSave() {
    // チェックボックス：発注締前のデータも表示する　のクッキーを保存する。
    aspit.saveCookie("blnDisplayBeforeHacchuShime", $(searchForm.blnDisplayBeforeHacchuShime).filter(":checked").val());
}

/**
 * クッキーを読み込む。
 *
 * @version Rev 18.7.6   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 川村
 */
function asCookieLoad() {
    // チェックボックス：発注締前のデータも表示する　のクッキーを読み込む。
    $(searchForm.blnDisplayBeforeHacchuShime).prop("checked", aspit.loadCookie("blnDisplayBeforeHacchuShime"));
}

//endregion

//region プレビュー用の関数

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.7.6   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 川村
 */
function asShowLoadLayerOutputHistoryMessage(vMessage) {

    $("#messageText_loadLayerOutputHistory").html(aspit.lfToBr(vMessage));
    $("#detailArea_loadLayerOutputHistory").addClass("display-none");
    $("#messageContainer_loadLayerOutputHistory").removeClass("display-none");
}

/**
 * hidden値のセット
 *
 * @version Rev 18.7.6   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 川村
 * @version Rev 23.5.16  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 */
function asSetHidden() {
    var $eigyoshoCode = $("#eigyosho");
    var $kigyoCode = $("#kigyoCode");
    var $tenpoCode = $("#tenpoCode");
    var $bumonPkey = $("#bumonPkey");
    var $shiiresakiPkey = $("#shiiresakiPkey");

    $("#selectNouhinBi").val($("#targetDate_Y").val() + "/" + $("#targetDate_M").val() + "/" + $("#targetDate_D").val());
    $("#miShimeFlag").val($(searchForm.blnDisplayBeforeHacchuShime).filter(":checked").val() === "1" ? 1 : 0);
    // 企業コードリスト連結
    if ($kigyoCode.length) {
        var kigyoCodeList = [];
        $("#kigyoCode option").each(function () {
            if (this.value !== "0") {
                kigyoCodeList.push(this.value);
            }
        });
        $("#kigyoCodeList").val(kigyoCodeList.join(","));
    }

    $("#selectEigyoshoCode").val($eigyoshoCode.length ? $eigyoshoCode.val() : -1);
    $("#selectEigyosho").val($eigyoshoCode.length ? $eigyoshoCode.find("option:selected").text() : "");
    $("#selectKigyoCode").val($kigyoCode.length ? $kigyoCode.val() : -1);
    $("#selectKigyo").val($kigyoCode.length ? $kigyoCode.find("option:selected").text() : "");
    $("#selectTenpoCode").val($tenpoCode.length ? $tenpoCode.val() : -1);
    $("#selectTenpo").val($tenpoCode.length ? $tenpoCode.find("option:selected").text() : "");

    if ($kigyoCode.val() === "0" && $tenpoCode.val() !== "0") {
        $("#selectKigyoCode").val($tenpoCode.val().substr(0, 8));
    }

    if ($tenpoCode.val() !== "0" && $tenpoCode.length) {
        $("#selectTenpoCode").val($tenpoCode.val().substr(8, 4));
    }

    $("#selectBumon").val($bumonPkey.val() === "0" ? "" : $bumonPkey.find("option:selected").text());
    $("#selectShiiresakiCode").val($shiiresakiPkey.length ? $shiiresakiPkey.val() : -1);
    $("#selectShiiresaki").val($shiiresakiPkey.length ? $shiiresakiPkey.find("option:selected").text() : "");
}

/**
 * プレビューボタン押下時処理。
 *
 * ※waitが定義されていない場合、帳票の内容は確認できません。
 *
 * @version Rev 18.7.6   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 川村
 */
function asOnClick_preview() {
    // 日付妥当性チェック
    if (!afValidateSearchForm()) {
        return;
    }
    //処理待ち画像表示
    aspit.openLoadingWait();
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    // hidden値のセット
    asSetHidden();

    var xData = aspit.getFormData(searchForm, null, null);
    // 検索条件部の内容を実行履歴ログテーブルに登録する（Ajax）
    // 選択企業情報をワークテーブルに登録する（Ajax）
    //Ajax呼び出し
    /**
     * @typedef {Object} json
     * @property {bool} resultCode
     * @property {string} resultMessage
     * @property {string} shoriId
     */
    aspit.ajaxJSON({
        name: "asOnClick_preview", url: URL_PREVIEW, data: xData, success: function (json) {
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    // 出力履歴レイヤを表示する
                    as_loadLayerOutputHistory(json.shoriId);
                    break;
                default:
                    //Ajaxエラー
                    asShowMainMessage(getAspitMessage(json.resultCode));
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
            }
        }, error: function () {
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * レイヤ表示処理。
 *
 * @param  vShoriId 処理ID　指定なし => -1
 * @version Rev 18.7.6   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 川村
 */
function as_loadLayerOutputHistory(vShoriId) {

    var xLayerLevel = 1;
    //処理待ち画像表示
    var shoriId = vShoriId ? vShoriId : -1;

    aspit.openLoadingWait();

    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    $("#resultContainer").empty().hide();
    asHideMainMessage();

    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container",
        name: "as_loadLayerOutputHistory",
        url: URL_LOAD_LAYER_OUTPUT_HISTORY,
        data: aspit.getFormData(null, null, null),
        success: function () {
            var $resultCode = $("#resultCode_loadLayerOutputHistory");
            var $resultMessage = $("#resultMessage_loadLayerOutputHistory");

            if (shoriId > -1) {
                switch ($resultCode.val() - 0) {
                    case CODE_SUCCESSFUL:
                    case CODE_PROCESSING:
                        $("#meisaiMassage").removeClass("display-none");
                        //レイヤを初期化して表示
                        aspit.openLayer(xLayerLevel);

                        isClose_layer = false;

                        //処理ステータスが100未満なら再表示
                        if ($("#status").val() < 100) {
                            setTimeout(function () {
                                // 5秒ごとにレイヤ表示中且つ閉じられていないとき再表示
                                if ($("#layerLevel1Container").css("display") === "block" && !isClose_layer) {
                                    as_loadLayerOutputHistory(shoriId);
                                }
                            }, 5000);
                        }
                        break;
                    default:
                        // レイヤを閉じる
                        afConfirmCloseLayer(xLayerLevel);
                        asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
                }
            } else {
                switch ($resultCode.val() - 0) {
                    case CODE_SUCCESSFUL:
                    case CODE_PROCESSING:
                        break;
                    default:
                        asShowLoadLayerOutputHistoryMessage($resultMessage.val());
                }
                //レイヤを初期化して表示
                aspit.openLayer(xLayerLevel);
            }
        },
        error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        },
        complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * PDF有無区分の更新処理。
 *
 * @param vShoriId
 * @param vPdfButtonKubun
 * @version Rev 18.7.6   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 川村
 */
function asOnClick_updatePdfKubun(vShoriId, vPdfButtonKubun) {
    var xMergeData = [{"name": "shoriId", "value": vShoriId}, {"name": "pdfButtonKubun", "value": vPdfButtonKubun}];

    aspit.ajaxJSON({
        name: "asOnClick_updatePdfKubun", url: URL_UPDATE_PDF_KUBUN, data: aspit.getFormData(null, xMergeData, null), success: function (json) { // 正常系処理
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    break;
                default: //CODE_DB_ERROR
                    asShowLoadLayerOutputHistoryMessage(getAspitMessage(json.resultCode));
            }
        }, error: function () { // Ajaxエラー時処理
            asShowLoadLayerOutputHistoryMessage(getAspitMessage(CODE_COMMAND_ERROR));
        }
    });
}

//endregion

//region loadLayerOutputDetail用の関数

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 * @version Rev 18.7.6   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 川村
 */
function asShowLoadLayerOutputDetailMessage(vMessage) {

    $("#messageText_loadLayerOutputDetail").html(aspit.lfToBr(vMessage));
    $("#detailArea_loadLayerOutputDetail").addClass("display-none");
    $("#messageContainer_loadLayerOutputDetail").removeClass("display-none");
}

/**
 * 出力対象レイヤ表示処理。
 *
 * @param vShoriId 処理ID
 * @version Rev 18.7.6   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 川村
 */
function as_loadLayerOutputDetail(vShoriId) {

    var xLayerLevel = 2;

    var xMergeData = [{"name": "shoriId", "value": vShoriId}];
    aspit.openLoadingWait();

    //明細Div・メッセージを非表示・レイヤラッパーをクリア
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    $("#layerLevel2Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container",
        name: "as_loadLayerOutputDetail",
        url: URL_LOAD_LAYER_OUTPUT_DETAIL,
        data: aspit.getFormData(null, xMergeData, null),
        success: function () {
            var $resultCode = $("#resultCode_loadLayerOutputDetail");
            var $resultMessage = $("#resultMessage_loadLayerOutputDetail");
            switch ($resultCode.val() - 0) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    break;
                default:
                    asShowLoadLayerOutputDetailMessage($resultMessage.val());
            }
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel);
        },
        error: function () {
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        },
        complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region downloadPdf用の関数

/**
 *  帳票出力ボタン押下時処理。
 *
 * @param vFileName     ファイル名
 * @version Rev 18.7.6   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 川村
 */
function asOnClick_downloadPdf(vFileName) {

    downloadPdfForm.fileName.value = vFileName;
    downloadPdfForm.isFileServer.value = 1;
    downloadPdfForm.submit();
}

/**
 * 帳票出力ボタン押下時処理。
 *
 * @param vFileName     ファイル名
 * @version Rev 18.7.6   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 川村
 */
function asOnClick_previewPdf(vFileName) {

    aspit.showFileServerPdf(vFileName, "検収記録表");
}

//endregion
