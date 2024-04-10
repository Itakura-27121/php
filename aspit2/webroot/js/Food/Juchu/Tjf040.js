/*以下、グローバル変数定義 */
/*global searchForm: false */
/*global meisaiForm: false */
/*global scrollForm: false */
/*global URL_LOAD_MEISAI: false */
/*global URL_LOAD_MEISAI_FOR_APPEND: false */
/*global URL_UPDATE_SHUKKA_FIXED: false */
/*global URL_UPDATE_TANKA: false */
/*global URL_GET_EXIST_DENPYO: false */
/*global MEISAI_MAX_COUNT: false */
/*global MAX_YEAR: false */
/*global MIN_YEAR: false */
/*global isKigyo: false */
/*global isChoai: false */
/*global URL_GET_JUCHU_SHIIRESAKI_JUCHU_EIGYOSHO: false */
/*global userEigyosho: false */

/**
 * 「未出荷一覧」画面用JavaScriptファイル
 *
 * @version Rev 19.3.25  No.18_015 軽減税率対応(s-57) 新規作成 by 白水
 * @version Rev 19.3.25  No.18_015 軽減税率対応(s-57) ロジック実装　by 川村
 * @version Rev 23.5.12 V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 * @version Rev 23.12.28 V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 松本
 * @version Rev 24.4.5  V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11339) by 阿部
 */

/**
 * 〇検索条件フォームの要素定義
 * @typedef {Object} searchForm
 * @property {Object} searchDateMethod
 * @property {Object} dateBaseDate_Y
 * @property {Object} dateBaseDate_M
 * @property {Object} dateBaseDate_D
 * @property {Object} denpyoNoFrom
 * @property {Object} denpyoNoTo
 * @property {Object} denpyoNoList
 * @property {Object} existsRemarks
 * @property {Object} remarksText
 * @property {Object} remarksMethod
 * @property {Object} pageLimit
 * @property {Object} existHacchuKubun
 * @property {Object} existSummaryKubun
 * @property {Object} existRemarksKubun
 * @property {Object} existPickingDate
 * @property {Object} existUseSoftMerit
 * @property {Object} replaceNouhinDate
 *
 * 〇明細フォームの要素定義
 * @typedef {Object} meisaiForm
 * @property {Object} existShukkaFixed
 * @property {Object} createDateTime
 *
 * 〇tjr080納品明細書の要素定義
 * @typedef {Object} gotoTjr080Form
 *
 * 〇tjf060ポップアップ画面の要素定義
 * @typedef {Object} openTjf060Form
 * @property {Object} motoProgramId
 * @property {Object} isModify
 * @property {Object} kigyoCode
 * @property {Object} denpyoNumber
 * @property {Object} denpyoKubun
 * @property {Object} motoDenpyoNumber
 * @property {Object} isChoai
 * @property {Object} juchuShiiresakiCode
 * @property {Object} juchuEigyoshoCode
 *
 * 〇tjf060遷移画面の要素定義
 * @typedef {Object} gotoTjf060Form
 * @property {Object} motoProgramId
 * @property {Object} isModify
 * @property {Object} kigyoCode
 * @property {Object} denpyoNumber
 * @property {Object} denpyoKubun
 * @property {Object} motoDenpyoNumber
 * @property {Object} tenpoCode
 * @property {Object} kamokuCode
 * @property {Object} shiiresakiDeliveryPatternCode
 * @property {Object} targetDate
 * @property {Object} isChoai
 */

//DateObj
var dateBaseDate;
//セレクトボックス用のDeferredインタフェース
var dfd_eigyosho;
var dfd_kigyo;
var dfd_tenpo;
var dfd_kamoku;
var dfd_shiiresakiDeliveryPattern;
var dfd_shiiresaki;
// ポップアップウィンドウ
var windowTjf060;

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
            case "commandGotoTjr080":
                //納品明細書（コマンドリスト）
                if (afConfirmForPageClosing()) {
                    gotoTjr080Form.submit();
                }
                break;
            case "commandGotoTjf060UriageDenpyo":
                //売上伝票登録（コマンドリスト）
                asOnClick_commandGotoTjf060(0);
                break;
            case "commandGotoTjf060HenpinDenpyo":
                //返品伝票登録（コマンドリスト）
                asOnClick_commandGotoTjf060(1);
                break;
            case "commandUpdateTankaByMaster":
                //ﾏｽﾀ単価更新（コマンドリスト）
                asOnClick_updateTanka();
                break;
            case "commandUpdateShukkaFixed":
                //出荷確定ﾌﾗｸﾞ更新（コマンドリスト）
                asOnClick_updateShukkaFixed();
                break;
            case "actionSearchOneDenpyo":
                //１伝票を表示する
                asOnClick_actionSearchOneDenpyo(this);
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
            case "img_dateBaseDate_calender":
                //日付指定日（抽出条件コンテンツ・カレンダー）
                dateBaseDate.openCalendar();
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
            case "loadMeisai_toggleOn":
            case "loadMeisai_bottom_toggleOn":
                //ページ内全選択（明細部）
                $(meisaiForm).find("input.check").prop("checked", true);
                break;
            case "loadMeisai_toggleOff":
            case "loadMeisai_bottom_toggleOff":
                //ページ内全選択解除（明細部）
                $(meisaiForm).find("input.check").prop("checked", false);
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
    dateBaseDate = aspit.getDateObj("dateBaseDate", "日付指定", "", MIN_YEAR, MAX_YEAR);

    /*--------------------
     * スマートフォン用：イベント割り当て
     */
    if (aspit.isSmartphone()) {
        /*--------------------
         * 三角アイコン押下による伝票情報表示切替イベント割り当て
         */
        var xGetToggleTarget = function (vObj) {
            return vObj.parents(".denpyo-meisai-table").find(".criteria-cell-label-search").parent();
        };
        aspit.addArrowButtonClickEvent(xGetToggleTarget);

        /*--------------------
        * スクロールイベント割り当て
        */
        $(document).scroll(function () {
            asScroll_loadMeisai();
        });
    }

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    //営業所セレクト用
    var $eigyosho = $("#eigyosho");
    if ($eigyosho.length) {
        const eigyoshoCriteriaFactory = () => {
            return {
                "appendZeroValue": "1", "append9999All": "1", "isChoai": isChoai ? 1 : 0, "defaultValue": userEigyosho
            };
        };
        dfd_eigyosho = aspit.createSelectboxDeferred("eigyosho", "#eigyosho", "code", "name", eigyoshoCriteriaFactory, "9999");
    }
    var $kigyo = $("#kigyo");
    var kigyoCriteriaFactory;
    //企業セレクト用
    if ($kigyo.length) {
        kigyoCriteriaFactory = function () {
            return {
                "kigyoTenpo": KIGYO_TENPO,
                "eigyoshoCode": $eigyosho.val(),
                "fixOnly": ($eigyosho.val() === "9999"),
                "isChoai": isChoai ? 1 : 0,
                "excludeUnavailable": "1"
            };
        };
        dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, "0", false, [{
            value: "0", text: "全ての企業"
        }]);
    }
    //店舗セレクト用
    var $tenpo = $("#tenpo");
    var tenpoCriteriaFactory;
    if ($tenpo.length) {
        tenpoCriteriaFactory = function () {
            return {
                "kigyoTenpo": KIGYO_TENPO,
                "kigyoCode": $kigyo.val(),
                "fixOnly": ($kigyo.val() === "0"),
                "eigyoshoCode": $eigyosho.val(),
                "isChoai": isChoai ? 1 : 0,
                "excludeUnavailable": "1"
            };
        };
        dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "code", "name", tenpoCriteriaFactory, "0", false, [{
            value: "0", text: "全ての店舗"
        }]);
    }
    //科目セレクト用
    var $kamoku = $("#kamoku");
    if ($kamoku.length) {
        var kamokuCriteriaFactory = function () {
            return {
                "kigyoTenpo": KIGYO_TENPO, "kigyoCode": $kigyo.val(), "summaryKubun": "0",       //集計区分 0:集計科目以外
                "displayGyomuKubun": "0",  //表示業務区分 0:全てで使用
                "fixOnly": ($kigyo.val() === "0"),
                "eigyoshoCode": $eigyosho.val(),
                "isChoai": isChoai ? 1 : 0
            };
        };
        dfd_kamoku = aspit.createSelectboxDeferred("kamoku", "#kamoku", "code", "name", kamokuCriteriaFactory, "0", false, [{
            value: "0", text: "全ての科目"
        }]);
    }
    //配送パターンセレクト用
    var $shiiresakiDeliveryPattern = $("#shiiresakiDeliveryPattern");
    if ($shiiresakiDeliveryPattern.length) {
        var shiiresakiDeliveryPatternCriteriaFactory = function () {
            return {
                "kigyoCode": $kigyo.val(),
                "fixOnly": ($kigyo.val() === "0"),
                "requireHacchuControl": 1,
                "eigyoshoCode": $eigyosho.val(),
                "isChoai": isChoai ? 1 : 0
            };
        };
        dfd_shiiresakiDeliveryPattern = aspit.createSelectboxDeferred("shiiresakiDeliveryPattern", "#shiiresakiDeliveryPattern", "code", "name", shiiresakiDeliveryPatternCriteriaFactory, "", false, [{
            value: "-999", text: "全ての配送パターン"
        }]);
    }
    var $shiiresaki = $("#shiiresaki");
    var shiiresakiCriteriaFactory;
    if ($shiiresaki.length) {
        shiiresakiCriteriaFactory = function () {
            return {
                "hasShokuzaiZaiko": 1
            };
        };
        dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresaki", "#shiiresaki", "code", "name", shiiresakiCriteriaFactory, "0", false, [{
            value: "0", text: "全ての仕入先"
        }]);
    }
    /*--------------------
     * 検索レイヤ表示用
     */
    if ($eigyosho.length) {
        //営業所検索レイヤ
        const eigyoshoCriteriaFactory = () => {
            return {
                "appendZeroValue": "0", "append9999All": "1", "isChoai": isChoai ? 1 : 0
            };
        };
        aspit.addSearchLayer("eigyosho", "#idEigyoshoSearch", 1, "#eigyosho", "code", "name", eigyoshoCriteriaFactory);
    }
    if ($kigyo.length) {
        //企業検索レイヤ
        aspit.addSearchLayer("kigyo", "#idKigyoSearch", 1, "#kigyo", "code", "name", kigyoCriteriaFactory);
    }
    if ($tenpo.length) {
        //店舗検索レイヤ
        aspit.addSearchLayer("tenpo", "#idTenpoSearch", 1, "#tenpo", "code", "name", tenpoCriteriaFactory);
    }
    if ($shiiresaki.length) {
        //仕入先検索レイヤ
        aspit.addSearchLayer("shiiresaki", "#shiiresakiSearchContainer", 1, "#shiiresaki", "code", "name", shiiresakiCriteriaFactory);
    }

    /*--------------------
     * 検索フォームイベント割り当て
     */
    //検索フォーム：コード・指定方法
    $(document).on("change", "#searchForm input[name=denpyoNoMethod]", asChangeDenpyoNoSearch);
    $(document).on("change", "#searchForm input[name=hacchuNoMethod]", asChangeHacchuNoSearch);
    $(document).on("change", "#searchForm input[name=searchDateMethod]", asChangeDateSelect);
    $(document).on("change", "#searchForm input[name=hacchuNouhinNoMethod]", asChangeHacchuNouhinNoSearch);
    $(document).on("change", "#searchForm input[name=existsRemarks]", asChangeRemarksMethod);

    //検索フォーム：指定日開始日
    $(document).on("change", "#dateBaseDate_Y, #dateBaseDate_M, #dateBaseDate_D", dateBaseDate.setWeekName);

    if ($("#eigyosho").length) {
        // 営業所セレクトの変更イベント
        $(document).on("change", "#eigyosho", function () {
            // 処理待ち画像表示
            aspit.openLoadingWait();
            // 営業所が変更されたときに企業のセレクトボックスを更新
            dfd_kigyo()
                .then(function () {
                    return jQuery.when(dfd_tenpo(), dfd_kamoku(), dfd_shiiresakiDeliveryPattern());
                })
                .fail(function () {
                    asShowMainMessage(CODE_DB_ERROR);
                })
                .always(aspit.closeLoadingWait);
        });
    }

    if ($kigyo.length) {
        //企業セレクトの変更イベント
        $(document).on("change", "#kigyo", function () {
            //処理待ち画像表示
            aspit.openLoadingWait();
            return jQuery.when(dfd_tenpo(), dfd_kamoku(), dfd_shiiresakiDeliveryPattern()).fail(function () {
                asShowMainMessage(CODE_DB_ERROR);
            }).always(aspit.closeLoadingWait);
        });
    }
    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部：ページ指定・表示件数変更<select>の変更イベント
    $(document).on("change", "#loadMeisai_page, #loadMeisai_limit", function () {
        //明細上部から明細下部へセレクトボックスの値を同期
        $("#loadMeisai_bottom_page").val($("#loadMeisai_page").val());
        $("#loadMeisai_bottom_limit").val($("#loadMeisai_limit").val());
        asStartPagination_loadMeisai(this, this.name);
    });
    $(document).on("change", "#loadMeisai_bottom_page, #loadMeisai_bottom_limit", function () {
        //明細下部から明細上部へセレクトボックスの値を同期
        $("#loadMeisai_page").val($("#loadMeisai_bottom_page").val());
        $("#loadMeisai_limit").val($("#loadMeisai_bottom_limit").val());
        asStartPagination_loadMeisai(this, this.name);
    });
    //明細部：ページ指定・表示件数変更<select>のフォーカス取得時イベント
    $(document).on("focus", "#loadMeisai_page, #loadMeisai_limit, #loadMeisai_bottom_page, #loadMeisai_bottom_limit", function () {
        this.prevValue = this.value;
    });

    //明細部：企業伝票番号押下でTjf060をポップアップ表示する
    $(document).on("click", "span.link-tjf060", function () {
        var xKigyoCode = $(this).data("kigyo-code");
        var xDenpyoNumber = $(this).data("denpyo-no");
        const xJuchuShiiresakiCode = $(this).data("juchu-shiiresaki-code");
        const xJuchuEigyoshoCode = $(this).data("juchu-eigyosho-code");
        openWindowTjf060(xKigyoCode, "", xDenpyoNumber, xJuchuShiiresakiCode, xJuchuEigyoshoCode);
    });

    //Tjf040の画面を閉じるときにTjf060の画面も閉じる
    $(window).on("unload", function () {
        if (windowTjf060) {
            windowTjf060.close();
        }
    });

    /*--------------------
     * 外部サービスの利用
     */
    //fullstar
    fs.clear();fs.show("48452144-e98c-4903-af9c-43ec1ca8c41a", "ユーザーのUUID", { company_name: "ユーザーの会社名", user_name: "ユーザーの氏名", user_email: "ユーザーのEmail", plan_name: "ユーザーのプラン名", tags: "" });fs.tracking();fs.survey();fs.guide();fs.checklist();fs.tooltip();
    //チャットBOT
    (function (c, n, s) {
        if (c[n] === void 0) {
            c["ULObject"] = n;
            c[n] = c[n] || function () {
                (c[n].q = c[n].q || []).push(arguments);
            };
            c[n].l = 1 * new Date();
            var e = document.createElement("script");
            e.async = 1;
            e.src = s + "/chatbot.js";
            var t = document.getElementsByTagName("script")[0];
            t.parentNode.insertBefore(e, t);
        }
    })(window, "ul_widget", "https://support-widget.userlocal.jp");
    ul_widget("init", {"id": "8b8f9609164a451eb206", "lg_id": ""});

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
    $(searchForm.pageLimit).val(aspit.loadCookie("pageLimit", 15));
    $(searchForm.display_taxIncluded).prop("checked", !!aspit.loadCookie("display_taxIncluded", false));
    $(searchForm.display_uchizeiIncluded).prop("checked", !!aspit.loadCookie("display_uchizeiIncluded", true));
    $(searchForm.display_taxExcluded).prop("checked", !!aspit.loadCookie("display_taxExcluded", false));

    //表示制御
    asToggleSearchBlock(true);
    asChangeDateSelect();
    asChangeDenpyoNoSearch();
    asChangeHacchuNoSearch();
    asChangeHacchuNouhinNoSearch();
    asChangeRemarksMethod();
    dateBaseDate.setWeekName();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandGotoTjr080, #commandGotoTjf060UriageDenpyo, #commandGotoTjf060HenpinDenpyo").removeClass("display-none");
    }

    //セレクトボックス初期化処理
    if (isKigyo) {
        $("#shiiresaki").empty();
        dfd_shiiresaki()
            .then(function () {
                if (!vResetFlg && !aspit.isSmartphone()) {
                    //初期表示時、検索実行
                    as_loadMeisai(aspit.getFormData(searchForm, null, null));
                } else {
                    aspit.closeLoadingWait();
                }
            })
            .fail(function () {
                asShowMainMessage(CODE_DB_ERROR);
                aspit.closeLoadingWait();
            });
    } else {
        $("#eigyosho, #kigyo, #tenpo, #kamoku, #shiiresakiDeliveryPattern").empty();
        // 営業所 -> 企業 -> 店舗、科目、配送パターン
        if (dfd_eigyosho) {
            dfd_eigyosho()
                .then(function () {
                    return dfd_kigyo();
                })
                .then(function () {
                    return jQuery.when(dfd_tenpo(), dfd_kamoku(), dfd_shiiresakiDeliveryPattern());
                })
                .then(function () {
                    if (!vResetFlg && !aspit.isSmartphone()) {
                        //初期表示時、検索実行
                        as_loadMeisai(aspit.getFormData(searchForm, null, null));
                    } else {
                        aspit.closeLoadingWait();
                    }
                })
                .fail(function () {
                    asShowMainMessage(CODE_DB_ERROR);
                    aspit.closeLoadingWait();
                });
        } else {
            dfd_kigyo()
                .then(function () {
                    return jQuery.when(dfd_tenpo(), dfd_kamoku(), dfd_shiiresakiDeliveryPattern());
                })
                .then(function () {
                    if (!vResetFlg && !aspit.isSmartphone()) {
                        //初期表示時、検索実行
                        as_loadMeisai(aspit.getFormData(searchForm, null, null));
                    } else {
                        aspit.closeLoadingWait();
                    }
                })
                .fail(function () {
                    asShowMainMessage(CODE_DB_ERROR);
                    aspit.closeLoadingWait();
                });
        }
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
    if (!afValidateExist_checkedShukkaFixed()) {
        return false;
    }
    //チェックOK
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

//region index用の関数（{ActionName}）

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
        //見出し行生成
        FixedMidashi.create();
        aspit.toggleSearchBlock(vFlg);
    }
}

/**
 * 伝票番号・指定方法の変更時処理。
 */
function asChangeDenpyoNoSearch() {
    var $denpyoNoRangeArea = $("#denpyoNoRangeArea");
    var $denpyoNoListArea = $("#denpyoNoListArea");
    var $oneDenpyoButton = $("#actionSearchOneDenpyo");

    switch ($(searchForm.denpyoNoMethod).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.denpyoNoFrom).prop("disabled", false);
            $(searchForm.denpyoNoTo).prop("disabled", true);
            $(searchForm.denpyoNoList).prop("disabled", true);
            $denpyoNoRangeArea.show();
            $denpyoNoListArea.hide();
            $oneDenpyoButton.show();
            break;
        case "2":
            //複数指定
            $(searchForm.denpyoNoFrom).prop("disabled", true);
            $(searchForm.denpyoNoTo).prop("disabled", true);
            $(searchForm.denpyoNoList).prop("disabled", false);
            $denpyoNoRangeArea.hide();
            $denpyoNoListArea.show();
            $oneDenpyoButton.hide();
            break;
        case "4":
            //範囲指定
            $(searchForm.denpyoNoFrom).prop("disabled", false);
            $(searchForm.denpyoNoTo).prop("disabled", false);
            $(searchForm.denpyoNoList).prop("disabled", true);
            $denpyoNoRangeArea.show();
            $denpyoNoListArea.hide();
            $oneDenpyoButton.hide();
            break;
    }
}

/**
 * 発注NO・指定方法の変更時処理。
 */
function asChangeHacchuNoSearch() {
    var $hacchuNoRangeArea = $("#hacchuNoRangeArea");
    var $hacchuNoListArea = $("#hacchuNoListArea");

    switch ($(searchForm.hacchuNoMethod).filter(":checked").val()) {
        case "1":
            //値指定
            $(searchForm.hacchuNoFrom).prop("disabled", false);
            $(searchForm.hacchuNoTo).prop("disabled", true);
            $(searchForm.hacchuNoList).prop("disabled", true);
            $hacchuNoRangeArea.show();
            $hacchuNoListArea.hide();
            break;
        case "2":
            //複数指定
            $(searchForm.hacchuNoFrom).prop("disabled", true);
            $(searchForm.hacchuNoTo).prop("disabled", true);
            $(searchForm.hacchuNoList).prop("disabled", false);
            $hacchuNoRangeArea.hide();
            $hacchuNoListArea.show();
            break;
        case "4":
            //範囲指定
            $(searchForm.hacchuNoFrom).prop("disabled", false);
            $(searchForm.hacchuNoTo).prop("disabled", false);
            $(searchForm.hacchuNoList).prop("disabled", true);
            $hacchuNoRangeArea.show();
            $hacchuNoListArea.hide();
            break;
    }
}

/**
 * 日付指定の変更時処理。
 */
function asChangeDateSelect() {
    var $unspecifiedLabel = $("#unspecifiedLabel");
    var $juchuDateLabel = $("#juchuDateLabel");
    var $nouhinDateLabel = $("#nouhinDateLabel");
    var $pickingDateLabel = $("#pickingDateLabel");
    var $img_dateBaseDate_calender = $("#img_dateBaseDate_calender");
    var $img_dateBaseDate_calender_off = $("#img_dateBaseDate_calender_off");

    //年月日のセレクトタグを活性化する
    $(searchForm.dateBaseDate_Y).prop("disabled", false);
    $(searchForm.dateBaseDate_M).prop("disabled", false);
    $(searchForm.dateBaseDate_D).prop("disabled", false);
    $unspecifiedLabel.addClass("display-none");
    $juchuDateLabel.addClass("display-none");
    $nouhinDateLabel.addClass("display-none");
    $pickingDateLabel.addClass("display-none");
    $img_dateBaseDate_calender.show();
    $img_dateBaseDate_calender_off.hide();

    switch ($(searchForm.searchDateMethod).filter(":checked").val()) {
        case "0":
            //指定なし
            $unspecifiedLabel.removeClass("display-none");
            $(searchForm.dateBaseDate_Y).prop("disabled", true);
            $(searchForm.dateBaseDate_M).prop("disabled", true);
            $(searchForm.dateBaseDate_D).prop("disabled", true);
            $img_dateBaseDate_calender.hide();
            $img_dateBaseDate_calender_off.show();
            break;
        case "1":
            //受注日
            $juchuDateLabel.removeClass("display-none");
            dateBaseDate.name = $juchuDateLabel.text();
            break;
        case "2":
            //納品日指定
            $nouhinDateLabel.removeClass("display-none");
            dateBaseDate.name = $nouhinDateLabel.text();
            break;
        case "3":
            //ピッキング日指定
            $pickingDateLabel.removeClass("display-none");
            dateBaseDate.name = $pickingDateLabel.text();
            break;
    }
}


/**
 * 発注書兼納品書番号・指定方法の変更時処理。
 */
function asChangeHacchuNouhinNoSearch() {
    var $rangeArea = $("#hacchuNouhinNoRangeArea");
    var $listArea = $("#hacchuNouhinNoListArea");

    switch ($("[name='hacchuNouhinNoMethod']:checked").val()) {
        case "1":
            //値指定
            $listArea.hide();
            $rangeArea.show();
            break;
        case "2":
            //複数指定
            $rangeArea.hide();
            $listArea.show();
            break;
    }
}

/**
 * 備考の変更時処理。
 */
function asChangeRemarksMethod() {
    switch ($(searchForm.existsRemarks).filter(":checked").val()) {
        case "0":
        case "9":
            //無・全て
            $(searchForm.remarksText).prop("disabled", true);
            $(searchForm.remarksMethod).prop("disabled", true);
            break;
        case "1":
            //有
            $(searchForm.remarksText).prop("disabled", false);
            $(searchForm.remarksMethod).prop("disabled", false);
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

//region loadMeisai用の関数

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

    //出荷確定チェックONの存在チェック
    if (!afValidateExist_checkedShukkaFixed()) {
        return;
    }

    //クッキー値保存
    aspit.saveCookie("pageLimit", $(searchForm.pageLimit).val());
    aspit.saveCookie("display_taxIncluded", $(searchForm.display_taxIncluded).prop("checked") ? 1 : 0);
    aspit.saveCookie("display_uchizeiIncluded", $(searchForm.display_uchizeiIncluded).prop("checked") ? 1 : 0);
    aspit.saveCookie("display_taxExcluded", $(searchForm.display_taxExcluded).prop("checked") ? 1 : 0);

    //検索実行
    as_loadMeisai(aspit.getFormData(searchForm, null, null));
}

/**
 * 出荷確定キャンセルの確認処理。
 *
 * ・出荷確定がチェックONのデータが存在する場合、確認アラートを表示する。
 *
 * @return {bool} 処理続行OKの場合true
 */
function afValidateExist_checkedShukkaFixed() {
    if (afExistShukkaFixed()) {
        if (!confirm("出荷確定項目にチェックが入っていますが、キャンセルしてよろしいですか？")) {
            return false;
        }
    }
    return true;
}

/**
 * 出荷確定対象存在チェック処理
 *
 * @return {bool} チェックONが存在する場合true
 */
function afExistShukkaFixed() {
    if (!$("#meisaiForm").length) {
        //明細表示中が前提
        return false;
    }
    var xShowExist = $(meisaiForm).find("input.check:checked").length > 0;
    var xHideExist = !!$(meisaiForm.existShukkaFixed).val();
    return xShowExist || xHideExist;
}

/**
 * 入力検索条件を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_loadMeisai() {
    //半角変換処理
    aspit.modifyZenkakuToHankaku($("#dateBaseDate_Y"));
    // 日付指定日：日付妥当性チェック
    if ($(searchForm.searchDateMethod).filter(":checked").val() !== "0") {
        if (!aspit.validateDateByPrefix("dateBaseDate", "日付指定日", false, false)) {
            return false;
        }
    }

    var xIdx = 0;
    var xTempValue = "";
    var xArray = [];
    // - 伝票番号：コードチェック(最大8桁)・大小比較チェック
    var xDenpyoNoMethod = $(searchForm.denpyoNoMethod).filter(":checked").val();
    var $denpyoNoFrom = $(searchForm.denpyoNoFrom);
    var $denpyoNoTo = $(searchForm.denpyoNoTo);
    var $denpyoNoList = $(searchForm.denpyoNoList);
    //半角変換
    aspit.modifyZenkakuToHankaku($denpyoNoFrom);
    aspit.modifyZenkakuToHankaku($denpyoNoTo);
    aspit.modifyZenkakuToHankaku($denpyoNoList);
    switch (xDenpyoNoMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($denpyoNoFrom, "伝票番号", 8)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($denpyoNoFrom, "伝票番号(開始)", 8)) {
                return false;
            }
            if (!aspit.validateNumericCode1($denpyoNoTo, "伝票番号(終了)", 8)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($denpyoNoFrom, $denpyoNoTo, "伝票番号")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            var xDenpyoNoList = aspit.zenkakuToHankaku($denpyoNoList.val());
            xArray = xDenpyoNoList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $denpyoNoList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (xIdx = 0; xIdx < xArray.length; xIdx++) {
                xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "伝票番号"));
                        aspit.setFocus($denpyoNoList);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, "伝票番号", 1));
                        aspit.setFocus($denpyoNoList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 8)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "伝票番号", "半角8文字"));
                        aspit.setFocus($denpyoNoList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 500) {
                alert("500件まで指定可能です");
                aspit.setFocus($denpyoNoList);
                return false;
            }
            $denpyoNoList.val(xArray.join("\n"));
            break;
    }
    // - 発注NO：コードチェック(最大6桁)・大小比較チェック
    var xHacchuNoMethod = $(searchForm.hacchuNoMethod).filter(":checked").val();
    var $hacchuNoFrom = $(searchForm.hacchuNoFrom);
    var $hacchuNoTo = $(searchForm.hacchuNoTo);
    var $hacchuNoList = $(searchForm.hacchuNoList);
    //半角変換
    aspit.modifyZenkakuToHankaku($hacchuNoFrom);
    aspit.modifyZenkakuToHankaku($hacchuNoTo);
    aspit.modifyZenkakuToHankaku($hacchuNoList);
    switch (xHacchuNoMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($hacchuNoFrom, "発注NO", 6)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($hacchuNoFrom, "発注NO(開始)", 6)) {
                return false;
            }
            if (!aspit.validateNumericCode1($hacchuNoTo, "発注NO(終了)", 6)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($hacchuNoFrom, $hacchuNoTo, "発注NO")) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            var xHacchuNoList = aspit.zenkakuToHankaku($hacchuNoList.val());
            xArray = xHacchuNoList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $hacchuNoList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (xIdx = 0; xIdx < xArray.length; xIdx++) {
                xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "発注NO"));
                        aspit.setFocus($hacchuNoList);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, "発注NO", 1));
                        aspit.setFocus($hacchuNoList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 6)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "発注NO", "半角6文字"));
                        aspit.setFocus($hacchuNoList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 500) {
                alert("500件まで指定可能です");
                aspit.setFocus($hacchuNoList);
                return false;
            }
            $hacchuNoList.val(xArray.join("\n"));
            break;
    }
    // - 発注書兼納品書No.
    var xHacchuNouhinNoMethod = $(searchForm.hacchuNouhinNoMethod).filter(":checked").val();
    var $hacchuNouhinNo = $(searchForm.hacchuNouhinNo);
    var $hacchuNouhinNoList = $(searchForm.hacchuNouhinNoList);
    //半角変換
    if ($hacchuNouhinNo.length) {
        aspit.modifyZenkakuToHankaku($hacchuNouhinNo);
    }
    if ($hacchuNouhinNoList.length) {
        aspit.modifyZenkakuToHankaku($hacchuNouhinNoList);
    }
    switch (xHacchuNouhinNoMethod) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($hacchuNouhinNo, "発注書兼納品書No.", 12)) {
                return false;
            }
            break;
        case "2":
            //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
            var xHacchuNouhinNoList = aspit.zenkakuToHankaku($hacchuNouhinNoList.val());
            xArray = xHacchuNouhinNoList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
            xArray = _.filter(xArray, function (str) {
                return (str !== "");
            });
            $hacchuNouhinNoList.val(xArray.join("\n"));
            //次に配列要素を順番に入力値検証
            for (xIdx = 0; xIdx < xArray.length; xIdx++) {
                xTempValue = xArray[xIdx].trim();
                if (xTempValue !== "") {
                    if (!aspit.isValidNumericCode(xTempValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, "発注書兼納品書No."));
                        aspit.setFocus($hacchuNouhinNoList);
                        return false;
                    }
                    if (xTempValue - 0 < 1) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MIN_VALUE, "発注書兼納品書No.", 1));
                        aspit.setFocus($hacchuNouhinNoList);
                        return false;
                    }
                    if (!aspit.isValidMaxLength(xTempValue, 12)) {
                        alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "発注書兼納品書No.", "半角12文字"));
                        aspit.setFocus($hacchuNouhinNoList);
                        return false;
                    }
                } else {
                    xArray.splice(xIdx, 1);
                }
            }
            if (xArray.length > 500) {
                alert("500件まで指定可能です");
                aspit.setFocus($hacchuNouhinNoList);
                return false;
            }
            $hacchuNouhinNoList.val(xArray.join("\n"));
            break;
    }

    if (!aspit.isSmartphone() && $(searchForm.existRemarksKubun).val() === "1") {
        // 備考：最大長チェック（100）
        var $remarksText = $("#remarksText");
        if (!aspit.validateMaxLength($remarksText, "備考", 100)) {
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
    //明細Div・メッセージを非表示
    $("#resultContainer").empty().hide();
    asHideMainMessage();
    //スマートフォン用の明細追加可否フラグを立てる
    appendable_loadMeisai = true;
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
    var xResultCode = $("#resultCode_loadMeisai").val() - 0;
    switch (xResultCode) {
        case CODE_SUCCESSFUL:
            //明細Divを表示
            $("#resultContainer").show();
            //コマンドボタンを表示
            $("#commandUpdateShukkaFixed, #commandUpdateTankaByMaster").removeClass("display-none");
            break;
        case CODE_NO_RECORD:
            asShowMainMessage(getAspitMessage(CODE_NO_RECORD));
            break;
        case CODE_SQL_TIMEOUT:
            asShowMainMessage(getAspitMessage(CODE_SQL_TIMEOUT));
            break;
        case CODE_SEARCHED_RECORD_LIMIT_OVER:
            asShowMainMessage(getAspitMessage(CODE_SEARCHED_RECORD_LIMIT_OVER, MEISAI_MAX_COUNT));
            break;
        default: //CODE_DB_ERROR
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
            break;
    }
    //コマンドボタンの表示切替
    $("#commandUpdateTankaByMaster, #commandUpdateShukkaFixed").toggleClass("display-none", (xResultCode !== CODE_SUCCESSFUL));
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

//region updateShukkaFixed用の関数
/**
 * 出荷確定ボタン押下時処理。
 */
function asOnClick_updateShukkaFixed() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateShukkaFixed()) {
        return;
    }

    //更新実行
    as_updateShukkaFixed(aspit.getFormData(meisaiForm, null, null));
}

/**
 * 出荷確定対象データを検証する。
 *
 * ・マスタ単価反映時の検証でも利用。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateShukkaFixed() {
    if (!afExistShukkaFixed()) {
        alert("1件以上出荷確定をチェックしてください");
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 出荷確定処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateShukkaFixed(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateShukkaFixed", url: URL_UPDATE_SHUKKA_FIXED, data: vData, success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {number} resultCode
             * @property {string} resultMessage
             */
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    //作成日時をリセット
                    $(meisaiForm.createDateTime).val("");
                    //再検索：表示件数を保持
                    if (!aspit.isSmartphone()) {
                        $(meisaiForm.pageLimit).val($("#loadMeisai_limit").val());
                    }
                    as_loadMeisai(aspit.getFormData(meisaiForm, null, null));
                    break;
                case CODE_NO_RECORD:
                    as_update_showMessage(json.resultMessage);
                    break;
                case CODE_SQL_TIMEOUT:
                    as_update_showMessage(getAspitMessage(CODE_SQL_TIMEOUT));
                    break;
                case CODE_COMMAND_ERROR:
                    as_update_showMessage(getAspitMessage(CODE_COMMAND_ERROR));
                    break;
                default: //CODE_DB_ERROR
                    as_update_showMessage(getAspitMessage(CODE_DB_ERROR));
                    break;
            }
        }, error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            as_update_showMessage(getAspitMessage(CODE_DB_ERROR));
        }
    });
}

/**
 * 更新処理後のメッセージ表示処理。
 *
 * 出荷確定・マスタ単価反映で利用。
 *
 * @param {string} vMessage 指定メッセージ
 */
function as_update_showMessage(vMessage) {
    //チェック状態：全てOFF
    $(meisaiForm).find("input.check").prop("checked", false);
    //コマンドボタン非表示
    $("#commandUpdateTankaByMaster, #commandUpdateShukkaFixed").addClass("display-none");
    //メッセージ表示
    asShowMainMessage(vMessage);
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region updateTanka用の関数

/**
 * マスタ単価反映ボタン押下時処理。
 */
function asOnClick_updateTanka() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力内容を検証する
    if (!afValidate_updateTanka()) {
        return;
    }

    if (!confirm("ﾏｽﾀ単価反映後、出荷確定しますがよろしいですか？")) {
        return;
    }

    //更新実行
    as_updateTanka(aspit.getFormData(meisaiForm, null, null));
}

/**
 * マスタ単価反映対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateTanka() {
    if (!afValidate_updateShukkaFixed()) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * マスタ単価反映処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateTanka(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細Div・メッセージを非表示
    $("#resultContainer").hide();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateTanka", url: URL_UPDATE_TANKA, data: vData, success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {number} resultCode
             * @property {string} resultMessage
             * @property {boolean} existIsanData
             */
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    //作成日時をリセット
                    $(meisaiForm.createDateTime).val("");
                    if (!aspit.isSmartphone()) {
                        //再検索：表示件数を保持
                        $(meisaiForm.pageLimit).val($("#loadMeisai_limit").val());
                    }
                    var xMergeData = [{"name": "existIsanData", "value": json.existIsanData ? 1 : 0}];
                    as_loadMeisai(aspit.getFormData(meisaiForm, xMergeData, null));
                    break;
                case CODE_NO_RECORD:
                    as_update_showMessage(json.resultMessage);
                    break;
                case CODE_SQL_TIMEOUT:
                    as_update_showMessage(getAspitMessage(CODE_SQL_TIMEOUT));
                    break;
                case CODE_COMMAND_ERROR:
                    as_update_showMessage(getAspitMessage(CODE_COMMAND_ERROR));
                    break;
                default: //CODE_DB_ERROR
                    as_update_showMessage(getAspitMessage(CODE_DB_ERROR));
                    break;
            }
        }, error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            as_update_showMessage(getAspitMessage(CODE_DB_ERROR));
        }
    });
}

//endregion

//region tjf060画面遷移用の関数
/**
 * １伝票表示するボタン押下時処理
 *
 * @param vObj 押下リンクオブジェクト
 */
function asOnClick_actionSearchOneDenpyo(vObj) {
    //入力チェック
    if (!afValidate_actionSearchOneDenpyo()) {
        return;
    }

    //伝票存在チェック
    asExistDenpyoData_actionSearchOneDenpyo(vObj);
}

/**
 * 入力検索条件を検証する。
 *
 * １伝票表示するボタン押下時の入力チェック
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_actionSearchOneDenpyo() {
    // - 企業CD：必須チェック
    var $kigyo = $("#kigyo");
    if ($kigyo.val() === "0") {
        alert("伝票表示時は企業名を選択してください。");
        aspit.setFocus($kigyo);
        return false;
    }

    // - 企業伝票番号：必須チェック・数値チェック
    var $denpyoNoFrom = $("#denpyoNoFrom");
    if (!aspit.validateNotEmpty($denpyoNoFrom, "伝票番号")) {
        return false;
    }
    if (!aspit.validateNumericCode1($denpyoNoFrom, "伝票番号", 8)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * 伝票存在チェック
 *
 * ・１伝票表示するボタン押下時に実行される想定。
 *
 * @param {object} vObj 押下リンクオブジェクト
 */
function asExistDenpyoData_actionSearchOneDenpyo(vObj) {
    const xIsAllEigyoshoControlable = $("input[name='isAllEigyoshoControlable']").val();
    var xKigyoCode = isKigyo ? "" : $("#kigyo").val();
    var xShiiresakiCode = isKigyo ? $("#shiiresaki").val() : "";
    var xDenpyoNumber = $("#denpyoNoFrom").val();

    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    var xMergeData = [{"name": "isAllEigyoshoControlable", "value": xIsAllEigyoshoControlable},
        {"name": "kigyoCode", "value": xKigyoCode},
        {"name": "shiiresakiCode", "value": xShiiresakiCode},
        {"name": "denpyoNumber", "value": xDenpyoNumber},
        {"name": "isChoai", "value": isChoai ? 1 : 0}];
    aspit.ajaxJSON({
        name: "as_existDenpyoNumber", url: URL_GET_EXIST_DENPYO, data: aspit.getFormData(null, xMergeData, null), success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {number} resultCode
             * @property {string} resultMessage
             */
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    if (isChoai) {
                        //帳合仕入先の場合、受注仕入先と受注営業所を取得後にTjf060をポップアップ起動
                        asGetJuchuShiiresakiJuchuEigyosho(xKigyoCode, xDenpyoNumber, function (vJuchuShiiresaki, vJuchuEigyosho) {
                            openWindowTjf060(xKigyoCode, xShiiresakiCode, xDenpyoNumber, vJuchuShiiresaki, vJuchuEigyosho);
                        });
                    } else {
                        //メーカー仕入先の場合、そのままTjf060をポップアップ起動
                        openWindowTjf060(xKigyoCode, xShiiresakiCode, xDenpyoNumber, "", "");
                    }

                    break;
                case CODE_NO_RECORD:
                    alert(json.resultMessage);
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    break;
                case CODE_SQL_TIMEOUT:
                    as_update_showMessage(getAspitMessage(CODE_DB_ERROR));
                    break;
                default: //CODE_DB_ERROR
                    as_update_showMessage(getAspitMessage(CODE_DB_ERROR));
                    break;
            }
        }, error: function () { // Ajaxエラー時処理
            as_update_showMessage(getAspitMessage(CODE_DB_ERROR));
        }
    });
}

/**
 * Tjf060をポップアップ起動する処理。
 *
 * @param {number} vKigyoCode      企業CD
 * @param {string} vShiiresakiCode 仕入先CD
 * @param {number} vDenpyoNumber   伝票番号
 * @param {number} vJuchuShiiresaki 受注仕入先CD
 * @param {number} vJuchuEigyosho 受注営業所CD
 */
function openWindowTjf060(vKigyoCode, vShiiresakiCode, vDenpyoNumber, vJuchuShiiresaki, vJuchuEigyosho) {
    openTjf060Form.reset();
    if (windowTjf060 != null && !windowTjf060.closed) {
        windowTjf060.close();
    }
    //ポップアップ表示
    windowTjf060 = aspit.openWindow(URL_BLANK, "windowTjf060", 1250, 750);
    openTjf060Form.kigyoCode.value = vKigyoCode;
    openTjf060Form.shiiresakiCode.value = vShiiresakiCode;
    openTjf060Form.denpyoNumber.value = vDenpyoNumber;
    openTjf060Form.isChoai.value = isChoai ? 1 : 0;
    if (isChoai) {
        openTjf060Form.juchuShiiresakiCode.value = vJuchuShiiresaki;
        openTjf060Form.juchuEigyoshoCode.value = vJuchuEigyosho;
    }
    openTjf060Form.submit();
}

/**
 * 受注仕入先受注営業所取得処理
 *
 * @param {number} vKigyoCode      企業CD
 * @param {number} vDenpyoNumber   伝票番号
 * @param {function} vCallback   コールバック関数
 */
function asGetJuchuShiiresakiJuchuEigyosho(vKigyoCode, vDenpyoNumber, vCallback) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    const xMergeData = [
        {"name": "kigyoCode", "value": vKigyoCode}
        , {"name": "denpyoNumber", "value": vDenpyoNumber}
    ];
    aspit.ajaxJSON({
        name: "afGetJuchuShiiresakiJuchuEigyosho",
        url: URL_GET_JUCHU_SHIIRESAKI_JUCHU_EIGYOSHO,
        data: aspit.getFormData(null, xMergeData, null),
        success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {number} juchuShiiresaki
             * @property {number} juchuEigyosho
             * @property {number} resultCode
             * @property {string} resultMessage
             */
            switch (json.resultCode) {
                case CODE_SUCCESSFUL:
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    vCallback(json.juchuShiiresaki, json.juchuEigyosho);
                    break;
                case CODE_NO_RECORD:
                    //事前に存在チェックがあるため普通は到達しない
                    alert(json.resultMessage);
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    break;
                case CODE_SQL_TIMEOUT:
                    as_update_showMessage(getAspitMessage(CODE_DB_ERROR));
                    break;
                default: //CODE_DB_ERROR
                    as_update_showMessage(getAspitMessage(CODE_DB_ERROR));
                    break;
            }
        },
        error: function () { // Ajaxエラー時処理
            as_update_showMessage(getAspitMessage(CODE_DB_ERROR));
        }
    });
}

/**
 * 売上伝票登録、返品伝票登録ボタン押下時処理
 *
 * @param {number} vDenpyoKubun 伝票区分
 */
function asOnClick_commandGotoTjf060(vDenpyoKubun) {
    if (!afValidate_commandGotoTjf060()) {
        return;
    }
    if (afConfirmForPageClosing()) {
        gotoWindowTjf060(vDenpyoKubun);
    }
}

/**
 * 入力検索条件を検証する。
 *
 * 売上伝票登録、返品伝票登録ボタン押下時の入力チェック
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_commandGotoTjf060() {
    if ($(searchForm.searchDateMethod).filter(":checked").val() === "2") {
        //納品日：日付チェック
        if (!aspit.validateDateByPrefix("dateBaseDate", "日付指定日", false, false)) {
            return false;
        }
    }
    return true;
}

/**
 * Tjf060に遷移する処理。
 *
 * @param {number} vDenpyoKubun 伝票区分
 */
function gotoWindowTjf060(vDenpyoKubun) {
    var $kigyo = $("#kigyo");
    var $shiiresaki = $("#shiiresaki");
    var $tenpo = $("#tenpo");
    var $kamoku = $("#kamoku");
    var $shiiresakiDeliveryPattern = $("#shiiresakiDeliveryPattern");
    gotoTjf060Form.reset();
    gotoTjf060Form.kigyoCode.value = $kigyo.length ? $kigyo.val() : "0";
    gotoTjf060Form.shiiresakiCode.value = $shiiresaki.length ? $shiiresaki.val() : "0";
    gotoTjf060Form.denpyoKubun.value = vDenpyoKubun;
    gotoTjf060Form.denpyoNumber.value = "0";
    gotoTjf060Form.tenpoCode.value = $tenpo.length ? $tenpo.val() : "0";
    gotoTjf060Form.kamokuCode.value = $kamoku.length ? $kamoku.val() : "0";
    gotoTjf060Form.shiiresakiDeliveryPatternCode.value = $shiiresakiDeliveryPattern.length ? $shiiresakiDeliveryPattern.val() : "0";
    if ($(searchForm.searchDateMethod).filter(":checked").val() === "2") {
        //納品日を引き継ぐ
        gotoTjf060Form.targetDate.value = aspit.getDateByPrefix("dateBaseDate");
    } else {
        gotoTjf060Form.targetDate.value = "";
    }
    gotoTjf060Form.isChoai.value = isChoai ? 1 : 0;
    gotoTjf060Form.submit();
}

//endregion

//region スマホ専用の関数

//同時実行抑止のための、明細追加可否フラグ
var appendable_loadMeisai = false;

/**
 * スマートフォン用：スクロール下部に到達すると新規の行を表示
 *
 */
function asScroll_loadMeisai() {
    if (aspit.isSmartphone()) {
        var $window = $(window);
        if (appendable_loadMeisai && $(scrollForm).length) {
            if ($(document).height() - screen.height < $window.scrollTop()) {
                //画面下端への到達時
                var randomTimeout = Math.random() * 10 + 1;
                setTimeout(function () {
                    if (appendable_loadMeisai) {
                        appendable_loadMeisai = false;
                        //明細データの追加処理呼び出し
                        as_loadMeisai_forAppend(aspit.getFormData(scrollForm, null, "next"));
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
        name: "as_loadMeisai_forAppend", url: URL_LOAD_MEISAI_FOR_APPEND, data: vData, success: function (responseHtml) {
            var $temp = $("<div>").append(responseHtml);
            var resultCode = $temp.find(".resultCode").val() - 0;
            var page = $temp.find(".page").val() - 0;
            switch (resultCode) {
                case CODE_SUCCESSFUL:
                    //読込HTMLを追加
                    $loadingWait.before(responseHtml);
                    //ページを更新
                    $(scrollForm.page).val(page);
                    //表示ページ * 表示件数
                    $(meisaiForm.detailCount).val(+$(scrollForm.limit).val() * +$(scrollForm.page).val());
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
        }, error: function () {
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
