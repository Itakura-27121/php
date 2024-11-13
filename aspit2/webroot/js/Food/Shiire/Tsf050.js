/*以下、グローバル変数定義 */
/*global dataForm: false */
/*global URL_GET_SETTING_LIST: false */
/*global URL_UPDATE: false */
/*global URL_PREVIEW: false */
/*global URL_WAIT_PDF: false */
/*global isTenpo: false */

/*global MIN_YEAR: false */
/*global MAX_YEAR: false */
/*global MIN_YEAR_SHIIRE: false */
/*global MAX_YEAR_SHIIRE: false */
/*global MIN_YEAR_SEISAN_SHIIRE: false */
/*global MAX_YEAR_SEISAN_SHIIRE: false */
/*global MIN_YEAR_USEFUL: false */
/*global MAX_YEAR_USEFUL: false */

/*global REQUEST_MODE: false */
/*global IS_MODIFY: false */
/*global KIGYO_CODE: false */
/*global DENPYO_KUBUN: false */
/*global DEFAULT_TENPO_CODE: false */
/*global DEFAULT_BUMON_CODE: false */
/*global DEFAULT_SHIIRESAKI_CODE: false */
/*global DEFAULT_KAMOKU_CODE: false */
/*global IS_EDITABLE_HEADER: false */
/*global IS_EDITABLE_MEISAI: false */
/*global EXIST_EDITABLE_MESSAGE: false */
/*global IS_SHOW_ISAN_INFO: false */
/*global FC_KUBUN: false */
/*global IS_SOFT_MERIT_USEFUL: false */
/*global USEFUL_DATE_USE_KUBUN: false */
/*global DEFAULT_USEFUL_DAY: false */

/**
 * 「仕入伝票」画面用JavaScriptファイル
 *
 * @version Rev 19.6.24  No.18_015 軽減税率対応(s-57) ロジック実装 by 川村
 * @version Rev 24.11.08 V2A9-1065 取扱開始日前の食材が伝票登録されることを防ぐ改修（s-1199） by 伊藤
 */

/**
 * データフォームの要素定義
 *
 * @typedef {Object} dataForm
 * @property {Object} enableSearchName
 * @property {Object} minAmount
 * @property {Object} maxAmount
 *
 * ●tsf040遷移用フォームの要素定義
 * @typedef {Object} gotoTsf040Form
 *
 * ●tsf050遷移フォームの要素定義
 * @typedef {Object} gototsf050Form
 * @property {Object} fcmode
 * @property {Object} kigyoCode
 * @property {Object} denpyoNo
 * @property {Object} requestMode
 * @property {Object} denpyoKubun
 * @property {Object} tenpoCode
 * @property {Object} bumonCode
 * @property {Object} shiiresakiCode
 * @property {Object} kamokuCode
 * @property {Object} shiireDate
 * @property {Object} seisanShiireDate
 * @property {Object} usefulDate
 *
 * ●tmfk20ポップアップ用フォームの要素定義
 * @typedef {Object} openTmfk20Form
 * @property {Object} hidStartMode
 */

//DateObj
var shiireDate;
var seisanShiireDate;
var usefulDate;

//編集フラグ
var isModified_dataForm;

//セレクトボックス用のDeferredインタフェース
var dfd_tenpo;
var dfd_bumon;
var dfd_shiiresaki;
var dfd_kamoku;

// ポップアップウィンドウ
var windowTmfk20;

// マスタ値（企業変更で変動する）
var fcKubun = FC_KUBUN;
var isShowTenpoColumn = (isTenpo || FC_KUBUN === 1);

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
    if (!$("#denpyoHeader1Table").length) {
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandOpenTmfk20":
                //設定状況確認画面（コマンドリスト）
                openWindowTmfk20();
                break;
            case "commandGotoTsf040":
                //仕入伝票一覧（コマンドリスト）
                if (afConfirmForPageClosing()) {
                    gotoTsf040Form.submit();
                }
                break;
            case "commandGotoTsf050_DifferDenpyo":
                //差分伝票登録（コマンドリスト）
                asOnClick_commandGotoTsf050(0);
                break;
            case "commandGotoTsf050_HenpinDenpyo":
                //返品伝票登録（コマンドリスト）
                asOnClick_commandGotoTsf050(1);
                break;
            case "commandGotoTsf050_ShiireDenpyo":
                //仕入伝票登録（コマンドリスト）
                asOnClick_commandGotoTsf050(0);
                break;
            case "commandUpdate":
                //更新（コマンドリスト）
                asOnClick_update();
                break;
            case "actionResetDenpyo":
                //伝票取消
                asOnClick_resetDenpyo();
                break;
            case "actionShowIsanInfo":
                //違算情報表示
                asToggleIsanInfo();
                break;
            case "actionModify_ClearIsan":
                //違算消込
                asOnClick_ClearIsan();
                break;
            case "actionGotoTsf050_ModifyDenpyo":
                //修正を行う
                gotoTsf050_afterUpdated(1);
                break;
            case "actionPreviewPdf":
                //納品明細書を出力する
                asOnClickPreviewPdf();
                break;
            case "actionGotoTsf050_ShiireDenpyoContinue":
                //続けて新規伝票登録を行う
                gotoTsf050_afterUpdated(0);
                break;
            case "actionGoBack":
                //一覧に戻る
                gotoTsf040Form.submit();

                break;
            case "img_shiireDate_calender":
                //仕入日（カレンダー）
                shiireDate.openCalendar();
                break;
            case "img_seisanShiireDate_calender":
                //精算仕入日（カレンダー）
                seisanShiireDate.openCalendar();
                break;
            case "img_usefulDate_calender":
                //使用日（カレンダー）
                usefulDate.openCalendar();
                break;
            default:
                var $button = $(this);
                if ($button.hasClass("image-calender")) {
                    var xFieldPrefix = $button.data("fieldPrefix");
                    var xDefaultDate = $("#" + xFieldPrefix).val();
                    var xChoiceCallback = function (vFieldPrefix, vDate) {
                        $("#" + vFieldPrefix + "_MD").text(moment(vDate, "YYYY/MM/DD").format("MM/DD"));
                    };
                    aspit.openCalendarByPrefix(xFieldPrefix, "実施日", xChoiceCallback, xDefaultDate, MIN_YEAR, MAX_YEAR);
                } else if ($button.hasClass("action-delete-row")) {
                    //行削除（コマンドボタン）
                    asOnClick_deleteRow($button);
                    asChangeUseEndShokuzai();
                }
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
    shiireDate = aspit.getDateObj("shiireDate", "仕入日", "", MIN_YEAR_SHIIRE, MAX_YEAR_SHIIRE);
    seisanShiireDate = aspit.getDateObj("seisanShiireDate", "精算仕入日", "", MIN_YEAR_SEISAN_SHIIRE, MAX_YEAR_SEISAN_SHIIRE);
    usefulDate = aspit.getDateObj("usefulDate", "使用日", "", MIN_YEAR_USEFUL, MAX_YEAR_USEFUL);
    aspit.setCalenderCallChangeEvent();

    /*--------------------
     * 三角アイコン押下による伝票情報表示切替イベント割り当て
     */
    if (aspit.isSmartphone()) {
        var xGetToggleTarget = function (vObj) {
            return $(vObj).parents("table").find(".criteria-cell-label-search").parent("tr:not(.not-show)");
        };
        aspit.addArrowButtonClickEvent(xGetToggleTarget);
    }

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    var $tenpo = $("#tenpo");
    var $bumon = $("#bumon");
    var $shiiresaki = $("#shiiresaki");
    var $kamoku = $("#kamoku");
    //店舗セレクト用
    var tenpoCriteriaFactory;
    if ($tenpo.is("select")) {
        tenpoCriteriaFactory = function () {
            return {
                "kigyoCode": KIGYO_CODE     //ザーログオン時の考慮：選択された企業CDで抽出。
            };
        };
        dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "code", "name", tenpoCriteriaFactory, DEFAULT_TENPO_CODE, false, [{
            value: "0",
            text: "選択無し"
        }]);
    } else {
        dfd_tenpo = aspit.createDummyDeferred();
    }

    //部門セレクト用
    if ($bumon.is("select")) {
        var bumonCriteriaFactory = function () {
            var xTenpoCode = $tenpo.val();
            return {
                "kigyoCode": KIGYO_CODE,    //ザーログオン時の考慮：選択された企業CDで抽出。
                "tenpoCode": xTenpoCode,
                "fixOnly": (xTenpoCode === "0")
            };
        };
        dfd_bumon = aspit.createSelectboxDeferred("bumon", "#bumon", "code", "name", bumonCriteriaFactory, DEFAULT_BUMON_CODE, false, [{
            value: "0",
            text: "選択無し"
        }]);
    } else {
        dfd_bumon = aspit.createDummyDeferred();
    }

    //仕入先セレクト用
    var shiiresakiCriteriaFactory;
    if ($shiiresaki.is("select")) {
        shiiresakiCriteriaFactory = function () {
            var xTenpoCode = $tenpo.val();
            return {
                "kigyoCode": KIGYO_CODE,    //ザーログオン時の考慮：選択された企業CDで抽出。
                "tenpoCode": xTenpoCode,
                "hasAuthorityInsertDenpyo": "1",
                "excludeKenpinTrust": "1",
                "fixOnly": (xTenpoCode === "0")
            };
        };
        dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresaki", "#shiiresaki", "code", "name", shiiresakiCriteriaFactory, DEFAULT_SHIIRESAKI_CODE, false, [{
            value: "0",
            text: "選択無し"
        }]);
    } else {
        dfd_shiiresaki = aspit.createDummyDeferred();
    }

    //科目セレクト用
    if ($kamoku.is("select")) {
        var kamokuCriteriaFactory = function () {
            return {
                "kigyoCode": KIGYO_CODE,    //ザーログオン時の考慮：選択された企業CDで抽出。
                "summaryKubun": "0",        //集計区分 0:集計科目以外
                "costKubun": "9",           //経費区分 9:全て
                "displayGyomuKubun": "0"    //表示業務区分 0:全てで使用
            };
        };
        dfd_kamoku = aspit.createSelectboxDeferred("kamoku", "#kamoku", "code", "name", kamokuCriteriaFactory, DEFAULT_KAMOKU_CODE, false, [{
            value: "0",
            text: "選択無し"
        }]);
    } else {
        dfd_kamoku = aspit.createDummyDeferred();
    }

    /*--------------------
     * 検索レイヤ表示用
     */
    if (!IS_MODIFY) {
        //店舗検索レイヤ
        aspit.addSearchLayer("tenpo", "#tenpoSearchContainer", 1, "#tenpo", "code", "name", tenpoCriteriaFactory);
        //仕入先検索レイヤ
        aspit.addSearchLayer("shiiresaki", "#shiiresakiSearchContainer", 1, "#shiiresaki", "code", "name", shiiresakiCriteriaFactory);
        //食材追加レイヤ
        aspit.addTextSearchLayer("kigyoShokuzai", "#actionAddRow", 1, "#kigyoShokuzai", "#kigyoShokuzaiName", function () {
            var hasBlank = false;
            var $rows = $(".denpyo-meisai-row");
            $rows.each(function () {
                var $row = $(this);
                if ($row.data("addFlag") === "") {
                    hasBlank = true;
                }
            });
            if (!hasBlank) {
                alert("追加できません。");
                return false;
            }
            //・店舗CD
            var tenpoCode = 0;
            if ($tenpo.length) {
                if ($("#tenpo:enabled").length) {
                    tenpoCode = $tenpo.val() - 0;
                }
            }
            if (!tenpoCode) {
                alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "店舗名"));
                aspit.setFocus($tenpo);
                return false;
            }
            //・仕入先CD
            var shiiresakiCode = 0;
            if ($shiiresaki.length) {
                if ($("#shiiresaki:enabled").length) {
                    shiiresakiCode = $shiiresaki.val() - 0;
                }
            }
            if (!shiiresakiCode) {
                alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "仕入先名"));
                aspit.setFocus($shiiresaki);
                return false;
            }
            //・取扱基準日(yyyy/MM/dd)
            if (!aspit.validateDateByPrefix("shiireDate", "仕入日", true, false)) {
                return false;
            }
            var useDate = aspit.getDateByPrefix("shiireDate");
            //・発注不可半製品を除外する場合1
            var excludeHanseihinDisabled = 0;
            //・[M_大分類]が削除された食材を除外する場合1
            var excludeDaibunruiDeleted = 0;
            //・追加済み食材IDの取得
            var addedShokuzaiCodeList = [];
            $rows.each(function () {
                var $row = $(this);
                if ($row.data("addFlag")) {
                    addedShokuzaiCodeList = addedShokuzaiCodeList.concat([$row.data("kigyoShokuzaiCode")]);
                }
            });
            return {
                "kigyoCode": KIGYO_CODE,
                "tenpoCode": tenpoCode,
                "shiiresakiCode": shiiresakiCode,
                "useDate": useDate,
                "excludeHanseihinDisabled": excludeHanseihinDisabled,
                "excludeDaibunruiDeleted": excludeDaibunruiDeleted,
                "addedShokuzaiCodeList": addedShokuzaiCodeList.join(","),
                "repeatAdding": 1,
                "cookiePrefix": "ks_",
                "callback": function (vShokuzai) {
                    //--レイヤ内の『追加』ボタン押下時に呼び出される。
                    // ・明細部の空き行に選択された食材を追加すること
                    // ・明細部に空き行が無くなった場合、レイヤを閉じること
                    var hasBlank = false;
                    var added = false;

                    $rows.each(function () {
                        var $row = $(this);
                        if ($row.data("addFlag") === "") {
                            if (added) {
                                hasBlank = true;
                            } else {
                                if (vShokuzai) {
                                    as_addMeisaiRow(vShokuzai, this);
                                }
                                added = true;
                            }
                        }
                    });
                    if (!hasBlank) {
                        if (vShokuzai) {
                            $("#actionAddRow").addClass("display-none");
                        }
                        aspit.closeLayer(1);
                    }
                }
            };
        });
    }

    /*--------------------
     * ヘッダ部イベント割り当て
     */
    //明細部フォーム：編集フラグの有効可
    $(document).on("change", "#dataForm input[type='text'], #dataForm select", function () {
        isModified_dataForm = true;
    });

    //店舗検索アイコンの押下イベント
    $(document).on("click", "#tenpoSearchContainer", function () {
        dataForm.tenpo.prevValue = dataForm.tenpo.value;
    });
    //店舗セレクトのフォーカスイベント
    $(document).on("focus", "#tenpo", function () {
        this.prevValue = this.value;
    });
    //店舗セレクトの変更イベント
    $(document).on("change", "#tenpo", function () {
        asChange_tenpo(this);
    });

    //仕入先検索アイコンの押下イベント
    $(document).on("click", "#shiiresakiSearchContainer", function () {
        dataForm.shiiresaki.prevValue = dataForm.shiiresaki.value;
    });
    //仕入先セレクトのフォーカスイベント
    $(document).on("focus", "#shiiresaki", function () {
        this.prevValue = this.value;
    });
    //仕入先セレクトの変更イベント
    $(document).on("change", "#shiiresaki", function () {
        asChange_shiiresaki(this);
    });

    //旧税率ﾌﾗｸﾞ
    $(document).on("change", "#dataForm input[name=oldTaxRateFlag]", function () {
        asShowAfterReduceTaxRateColumn();
        calculateKingakuAndTax();
        calculateKingakuAndTax_isanInfo();
        //<body>幅変更
        asChangeBodyWidth();
    });
    //返品元年月
    $(document).on("change", "#henpinMotoYM_Y, #henpinMotoYM_M", function () {
        asShowAfterReduceTaxRateColumn();
        calculateKingakuAndTax();
        calculateKingakuAndTax_isanInfo();
        //<body>幅変更
        asChangeBodyWidth();
    });
    //税率毎に表示
    $(document).on("change", "#dataForm input[name=taxRateDisplaySwitch]", asToggleTaxRateBlock);

    //仕入日
    $(document).on("change", "#shiireDate_Y, #shiireDate_M, #shiireDate_D", asChange_shiireDate);
    //精算仕入日
    $(document).on("change", "#seisanShiireDate_Y, #seisanShiireDate_M, #seisanShiireDate_D", asChange_seisanShiireDate);
    //使用日
    $(document).on("change", "#usefulDate_Y, #usefulDate_M, #usefulDate_D", usefulDate.setWeekName);
    //備考セレクトのフォーカスイベント
    $(document).on("focus", "#remarksList", function () {
        this.prevValue = this.value;
    });
    //備考セレクトの変更イベント
    $(document).on("change", "#remarksList", function () {
        asChange_headerRemarks(this);
    });

    /*--------------------
     * 明細部イベント割り当て
     */
    //明細部フォーム：単価修正切替
    $(document).on("change", "#dataForm input[name=modifyTanka]", function () {
        asCheck_inputTanka();
        asToggleModifyTanka();
        asChangeBodyWidth();
    });
    //明細部フォーム：仕入数量
    $(document).on("change", "#dataForm .shiire-amount input", function () {
        asChange_shiireAmount(this);
        asChangeBodyWidth();
    });
    //明細部フォーム：仕入単価
    $(document).on("change", "#dataForm .honbu-tanka input", function () {
        asChange_honbuTanka(this);
        asChangeBodyWidth();
    });
    //明細部フォーム：店舗単価
    $(document).on("change", "#dataForm .tenpo-tanka input", function () {
        asChange_tenpoTanka(this);
        asChangeBodyWidth();
    });

    //明細部：テキスト移動
    $(document).on("keydown", "#dataForm #denpyoMeisaiTable input[type='text']", function (keyboardEvent) {
        if (keyboardEvent.key === "Enter") {
            /**
             * 次のテキストにフォーカスする処理
             *
             * @param {object} $input 対象テキスト
             */
            var nextFocus = function ($input) {
                var $list = $("#dataForm #denpyoMeisaiTable input[type='text']");
                if (!$input.length) {
                    //存在しないテキスト（末尾テキストで処理実行）の場合、先頭をフォーカス
                    aspit.setFocus($list.eq(0));
                    $list.eq(0).select();
                    return;
                }
                //先頭から末尾のテキストを走査する
                $list.each(function (index) {
                    var $target = $(this);
                    if ($target.is($input)) {
                        //次のテキストにフォーカス
                        var $nextTarget = $list.eq(index + 1);
                        aspit.setFocus($nextTarget);

                        if (!$(":focus").is($nextTarget)) {
                            //フォーカスできなかった場合、次のテキストでエンターキーを押下したとみなす
                            nextFocus($nextTarget); //再帰呼び出し
                        } else {
                            $nextTarget.select();
                        }

                        return false; //処理終了
                    }
                });
            };

            //フォーカス移動処理
            nextFocus($(this));
        }
    });

    //Tsf050の画面を閉じるときにTmfk20の画面も閉じる
    $(window).on("unload", function () {
        if (windowTmfk20) {
            windowTmfk20.close();
        }
    });

    //ソフトウェアキーボード紐付け
    if (!aspit.isPc()) {
        if (IS_EDITABLE_HEADER) {
            if (!aspit.bindInputNumber($("#motoDenpyoNoText"), $("#motoDenpyoNo"), "元伝票番号", 8, 0)) {
                aspit.log("元伝票番号の紐づけ失敗");
            }
        }
        if (IS_EDITABLE_MEISAI) {
            var $rows = $(".denpyo-meisai-row");
            $rows.each(function () {
                var $row = $(this);
                var rowIndex = $row.data("rowIndex");
                if ($row.data("addFlag")) {
                    asInitializeSoftwareKeyboard_shiireAmount(rowIndex);
                    asInitializeSoftwareKeyboard_honbuTanka(rowIndex);
                    asInitializeSoftwareKeyboard_tenpoTanka(rowIndex);
                }
            });
        }
    }
    return true;
}

/**
 * ソフトウェアキーボード初期化処理：仕入数量
 *
 * @param {number} vRowIndex 行INDEX
 */
function asInitializeSoftwareKeyboard_shiireAmount(vRowIndex) {
    var $div = $("#shiireAmountText_" + vRowIndex);
    var $input = $("#shiireAmount_" + vRowIndex);
    if (!aspit.bindInputNumber($div, $input, "仕入数量", 7, 3, true, function () {
        isModified_dataForm = true;
        $input.change();
    })) {
        aspit.log("仕入数量の紐づけ失敗");
    }
}

/**
 * ソフトウェアキーボード初期化処理：仕入単価
 *
 * @param {number} vRowIndex 行INDEX
 */
function asInitializeSoftwareKeyboard_honbuTanka(vRowIndex) {
    var $div = $("#textHonbuTankaText_" + vRowIndex);
    var $input = $("#textHonbuTanka_" + vRowIndex);
    if (!aspit.bindInputNumber($div, $input, "仕入単価", 7, 2, false, function () {
        isModified_dataForm = true;
        $input.change();
    })) {
        aspit.log("仕入単価の紐づけ失敗");
    }
}

/**
 * ソフトウェアキーボード初期化処理：店舗単価
 *
 * @param {number} vRowIndex 行INDEX
 */
function asInitializeSoftwareKeyboard_tenpoTanka(vRowIndex) {
    var $div = $("#textTenpoTankaText_" + vRowIndex);
    var $input = $("#textTenpoTanka_" + vRowIndex);
    if (!aspit.bindInputNumber($div, $input, (isTenpo ? "仕入単価" : "店舗単価"), 7, 2, false, function () {
        isModified_dataForm = true;
        $input.change();
    })) {
        aspit.log("店舗単価の紐づけ失敗");
    }
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 *  ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 */
function asInitialize() {// jshint ignore:line
    //処理待ち画像表示
    aspit.openLoadingWait();
    //フォームコンポーネントの初期化
    dataForm.reset();

    //表示制御
    shiireDate.setWeekName();
    seisanShiireDate.setWeekName();
    usefulDate.setWeekName();
    asShowOldTaxRateFlag();
    asShowHenpinMotoYM();
    asShowAfterReduceTaxRateColumn();
    asToggleModifyTanka();

    //メッセージを表示
    if (EXIST_EDITABLE_MESSAGE) {
        $("#messageContainer_header").removeClass("display-none");
    } else {
        afValidateShiireDateSeisanShiireDate();
    }

    //伝票金額計算
    calculateKingakuAndTax();
    if (IS_SHOW_ISAN_INFO) {
        //違算情報を表示する場合、違算行も計算する
        calculateKingakuAndTax_isanInfo();
        //差異の判定
        asChangeIsanInfoClass();
    }

    if (!aspit.isSmartphone()) {
        //<body>幅変更
        asChangeBodyWidth();
    }

    //セレクトボックス初期化処理
    jQuery.when(
        dfd_tenpo()
            .then(function () {
                return jQuery.when(
                    dfd_bumon()
                    , dfd_shiiresaki()
                );
            })
        , dfd_kamoku()
    ).fail(function () {
        asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
    }).always(aspit.closeLoadingWait);
}

/**
 * <body>タグの幅変更処理。
 *
 * ・明細テーブルが白地背景（requestContainar）をはみ出さないようにするための対策。
 */
function asChangeBodyWidth() {
    if (!aspit.isSmartphone()) {
        var $denpyoMeisaiTable = $("#denpyoMeisaiTable");
        //<body>に明細テーブルの幅を適用する。
        $("body").width($denpyoMeisaiTable.width() + $denpyoMeisaiTable.offset().left * 2.5);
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
    if (isModified_dataForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "仕入伝票"))) {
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

//region index用の関数（伝票登録画面）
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
 * ヘッダ：伝票合計金額のIDリスト取得処理
 *
 * @return {array} 伝票合計金額のIDリスト
 */
function afGet_headerKingakuIdList() {
    //ヘッダ情報
    return [
        "kingakuIncludeTax",
        "kingakuExcludeTax",
        "tax",
        "tenpoKingakuIncludeTax",
        "tenpoKingakuExcludeTax",
        "tenpoTax",
        "standard_kingakuIncludeTax",
        "standard_kingakuExcludeTax",
        "standard_tax",
        "standard_tenpoKingakuIncludeTax",
        "standard_tenpoKingakuExcludeTax",
        "standard_tenpoTax",
        "reduced_kingakuIncludeTax",
        "reduced_kingakuExcludeTax",
        "reduced_tax",
        "reduced_tenpoKingakuIncludeTax",
        "reduced_tenpoKingakuExcludeTax",
        "reduced_tenpoTax"
    ];
}

/**
 * 違算情報金額の文字色変更処理。
 *
 * ・仕入伝票情報と違算情報に差異がある場合、文字色を変更する。
 */
function asChangeIsanInfoClass() {
    var xIdx;
    var xValidateDiffValue = function ($shiireObj, $isanObj) {
        if ($shiireObj.text() !== $isanObj.text()) {
            $isanObj.addClass("isan-info-difference");
        }
    };
    //ヘッダ情報
    var xIdList = afGet_headerKingakuIdList();
    for (xIdx = 0; xIdx < xIdList.length; xIdx++) {
        var xId = xIdList[xIdx];
        var $shiireInfo = $("#" + xId);
        var $isanInfo = $("#isan_" + xId);
        xValidateDiffValue($shiireInfo, $isanInfo);
    }

    //明細情報
    var $rows = $(".denpyo-meisai-row");
    var $isan_rows = $(".isan-info-meisai-row");
    var rowCount = $rows.length;
    for (xIdx = 0; xIdx < rowCount; xIdx++) {
        var $row = $rows.eq(xIdx);
        var $isan_row = $isan_rows.eq(xIdx);
        if ($row.data("addFlag")) {
            xValidateDiffValue($row.find(".honbu-kingaku span"), $isan_row.find(".honbu-kingaku span"));
            xValidateDiffValue($row.find(".tenpo-kingaku span"), $isan_row.find(".tenpo-kingaku span"));
        }
    }
}

/**
 * 仕入日の変更時処理
 */
function asChange_shiireDate() {
    //・各種表示制御
    asChangeUseEndShokuzai();
    asShowOldTaxRateFlag();
    shiireDate.setWeekName();
    //・入力チェック
    afValidateShiireDateSeisanShiireDate();
}

/**
 * 精算仕入日の変更時処理
 */
function asChange_seisanShiireDate() {
    //・各種表示制御
    asShowHenpinMotoYM();
    asShowOldTaxRateFlag();
    asShowAfterReduceTaxRateColumn();
    seisanShiireDate.setWeekName();
    //・入力チェック
    afValidateShiireDateSeisanShiireDate();
    //伝票金額計算は、精算仕入日が正常な場合のみ行いたいので再判断。
    if (afValidateDate_seisanShiireDate()) {
        calculateKingakuAndTax();
        calculateKingakuAndTax_isanInfo();
    }
    //<body>幅変更
    asChangeBodyWidth();
}

/**
 * ヘッダ部：旧税率ﾌﾗｸﾞの表示切替処理
 *
 * ・仕入日 < 新消費税開始日 <= 精算仕入日 の場合、項目を表示する。
 */
function asShowOldTaxRateFlag() {
    var xIsInside = afGet_isNewTaxStartDateBetweenShiireDateToSeisanShiireDate();

    //表示切替
    $(".old-tax-rate-flag").toggleClass("display-none", (DENPYO_KUBUN === 1 || !xIsInside));
    if (!xIsInside) {
        $(dataForm.oldTaxRateFlag).prop("checked", false);
    }
}

/**
 * ヘッダ部：返品元年月の表示切替処理
 *
 * ・伝票登録の場合、表示切り替え可能。
 * ・精算仕入日が軽減税率開始日"以降"の場合、項目を表示する。
 */
function asShowHenpinMotoYM() {
    var $henpinMotoYM = $("td.henpin-moto-ym");
    var $inputHenpinMotoYM = $("input[name=henpinMotoYM]");
    var xSeisanShiireDate = (IS_EDITABLE_HEADER ? aspit.getDateByPrefix("seisanShiireDate") : $("#seisanShiireDate").val());

    //精算仕入日 < 軽減税率開始日
    var xIsBefore = afGet_isSeisanShiireDateIsBeforeReducedTaxRateStartDate();

    //表示される時点で精算仕入日と同じになるように非表示中は値を更新する。
    if ($henpinMotoYM.hasClass("display-none")) {
        var xMoment = moment(xSeisanShiireDate);
        $("#henpinMotoYM_Y").val(xMoment.format("YYYY"));
        $("#henpinMotoYM_M").val(xMoment.format("MM"));
        $inputHenpinMotoYM.val(xMoment.format("YYYY/MM"));
    }
    if (xIsBefore) {
        $("#henpinMotoYM_Y").val("");
        $("#henpinMotoYM_M").val("");
    }

    //表示切替
    $henpinMotoYM.toggleClass("display-none", xIsBefore);
    $("#motoDenpyoNoField").attr("colSpan", xIsBefore || !$henpinMotoYM.length ? "3" : "1");

}

/**
 * 軽減税率開始日(月度)以降時の各項目の表示制御処理
 *  - ヘッダ：税率毎に表示（軽減税率開始日）
 *  - ヘッダ：消費税のラベル（軽減税率開始月度）
 *  - 明細：税率区分（軽減税率開始日）
 *
 * （表示条件）
 * 　精算仕入日が軽減税率開始日"以降"の場合、項目を表示する。
 * 　・→ 且つ、返品伝票の場合、返品元年月が軽減税率開始月度"以降"の場合、項目を表示する。
 * 　・→ 且つ、仕入伝票の場合、旧税率ﾌﾗｸﾞがチェックOFFの場合、項目を表示する。
 */
function asShowAfterReduceTaxRateColumn() {
    //表示判定：trueの場合非表示（軽減税率非対応）
    var xIsNotShow;

    //▼軽減税率開始日で判断▼
    xIsNotShow = afGet_isOldTaxRateAfterReduceTaxRateStart();

    //ヘッダ：税率毎に表示の表示切替
    $("#taxRateDisplaySwitchLabel").toggleClass("display-none", xIsNotShow);
    if (xIsNotShow) {
        $(dataForm.taxRateDisplaySwitch).prop("checked", false);
    }
    asToggleTaxRateBlock();

    //明細：税率区分の表示切替
    if (!aspit.isSmartphone()) {
        $("#denpyoMeisaiTable td.tax-rate-name").toggleClass("display-none", xIsNotShow);
    } else {
        var $taxRateName = $("table.denpyo-meisai-row td.tax-rate-name");
        //隠れ項目表示切替の対象外にするクラスを全行追加
        $taxRateName.parent("tr").toggleClass("not-show", xIsNotShow);
        //隠れ項目表示中かどうか一行ずつ検証する
        $taxRateName.each(function () {
            var $tr = $(this).parent("tr");
            if ($tr.parents("table").find("div.arrow-button").hasClass("arrow-down")) {
                //隠れ項目表示中なら表示切替
                $tr.toggleClass("display-none", xIsNotShow);
            }
        });
    }

    //▼軽減税率開始月度で判断▼
    xIsNotShow = afGet_isSeisanShiireGetsudoIsBeforeReducedTaxRateStartGetsudo();

    //ヘッダ：消費税のラベル変更
    $("#denpyoHeader2Table tr td.honbu-tax-label").text(xIsNotShow ? "外税消費税" : "消費税");
    $("#denpyoHeader2Table tr td.tenpo-tax-label").text((isTenpo ? "" : "店舗") + (xIsNotShow ? "外税消費税" : "消費税"));
}

/**
 * 仕入日が新消費税開始日"より前"かつ、精算仕入日が新消費税開始日"以降"かどうかの判定処理
 *
 * @return {bool} 仕入日が新消費税開始日"より前"かつ、精算仕入日が新消費税開始日"以降"の場合True
 */
function afGet_isNewTaxStartDateBetweenShiireDateToSeisanShiireDate() {
    var xIsInside = false;

    var xShiireDate = (!IS_MODIFY ? aspit.getDateByPrefix("shiireDate") : $("#shiireDate").val());
    var xSeisanShiireDate = (IS_EDITABLE_HEADER ? aspit.getDateByPrefix("seisanShiireDate") : $("#seisanShiireDate").val());
    if (xShiireDate !== "" && xSeisanShiireDate !== "") {
        // 仕入日、精算仕入日：正常
        var xNewTaxStartDate = moment($("#oldTaxRateFlag").data("newTaxStartDate"));

        // 仕入日 < 軽減税率開始日 <= 精算仕入日
        xIsInside = moment(xShiireDate).isBefore(xNewTaxStartDate, "day") && !xNewTaxStartDate.isAfter(moment(xSeisanShiireDate), "day");
    }
    //検証結果
    return xIsInside;
}

/**
 * 精算仕入日が軽減税率開始日"より前"かどうかの判定処理
 *
 * @return {bool} 精算仕入日が軽減税率開始日"より前"の場合true
 */
function afGet_isSeisanShiireDateIsBeforeReducedTaxRateStartDate() {
    var xIsBefore = true;
    var xSeisanShiireDate = (IS_EDITABLE_HEADER ? aspit.getDateByPrefix("seisanShiireDate") : $("#seisanShiireDate").val());
    if (xSeisanShiireDate !== "") {
        //精算仕入日：正常
        var xReducedTaxRateStartDate = moment($("#oldTaxRateFlag").data("reducedTaxRateStartDate"));

        //精算仕入日 < 軽減税率開始日
        xIsBefore = moment(xSeisanShiireDate).isBefore(xReducedTaxRateStartDate, "day");
    }
    //検証結果
    return xIsBefore;
}

/**
 * 精算仕入月度が軽減税率開始月度"より前"かどうかの判定処理
 *
 * ・金額計算処理（消費税出力時）でも利用。
 *
 * @return {bool} 精算仕入日が軽減税率開始日"より前"の場合true
 */
function afGet_isSeisanShiireGetsudoIsBeforeReducedTaxRateStartGetsudo() {
    var xIsBefore = false;
    var xSeisanShiireDate = (IS_EDITABLE_HEADER ? aspit.getDateByPrefix("seisanShiireDate") : $("#seisanShiireDate").val());
    if (xSeisanShiireDate !== "") {
        //精算仕入日：正常
        var xReducedTaxRateStartGetsudo = $("#oldTaxRateFlag").data("reducedTaxRateStartDate").substr(0, 7);
        var xSeisanShiireGetsudo = aspit.getGetsudo(xSeisanShiireDate, $("#denpyoMeisaiHeader").data("shimeDay"), 1);

        //精算仕入月度 < 軽減税率開始月度
        xIsBefore = xSeisanShiireGetsudo < xReducedTaxRateStartGetsudo;

    }
    //検証結果
    return xIsBefore;
}

/**
 * 軽減税率開始以降時の旧税率判定処理
 * ・仕入伝票：旧税率ﾌﾗｸﾞがONの場合
 * ・返品伝票：返品元年月が軽減税率開始月より前の場合
 *
 * @return {bool} 旧税率の場合True
 */
function afGet_isOldTaxRateAfterReduceTaxRateStart() {
    var $oldTaxRateFlag = $("#oldTaxRateFlag");

    //精算仕入日 < 軽減税率開始日
    var xIsBefore_date = afGet_isSeisanShiireDateIsBeforeReducedTaxRateStartDate();
    var xIsChecked = false;
    var xIsBefore_henpinMotoYM = false;
    if (!xIsBefore_date) {
        if (DENPYO_KUBUN === 1) {
            //返品元年月 < 軽減税率開始年月
            var xReducedTaxRateStartDate = moment($oldTaxRateFlag.data("reducedTaxRateStartDate"));
            if (afGet_henpinMotoYM() < xReducedTaxRateStartDate.format("YYYY/MM")) {
                xIsBefore_henpinMotoYM = true;
            }
        } else {
            //旧税率ﾌﾗｸﾞ：チェックON
            if (afGet_isNewTaxStartDateBetweenShiireDateToSeisanShiireDate()) {
                xIsChecked = $oldTaxRateFlag.prop("checked");
            }
        }
    }

    //検証結果
    return (xIsBefore_date || xIsBefore_henpinMotoYM || xIsChecked);
}

/**
 * 返品元年月の取得処理
 *
 * ・ラベルかセレクトで処理が変わる。
 *
 * @return {string} 返品元年月
 */
function afGet_henpinMotoYM() {
    var $inputHenpinMotoYM = $("input[name=henpinMotoYM]");
    var xHenpinMotoYM = "";
    if (!$inputHenpinMotoYM.parent().hasClass("display-none")) {
        if (!$inputHenpinMotoYM.prev().is("span")) {
            //セレクト表示
            xHenpinMotoYM = aspit.getNengetsuByPrefix("henpinMotoYM");
        } else {
            //ラベル表示
            xHenpinMotoYM = $inputHenpinMotoYM.val();
        }
    }
    //取得結果
    return xHenpinMotoYM;
}

/**
 * 仕入日と精算仕入日の変更時入力チェック処理。
 *
 * ・初期処理時や選択変更の際に、エラー時メッセージ表示のため。
 *
 * 以下チェックを行う。エラーが出た時点で以降のチェックは行わない。
 * ・精算仕入日の日付妥当性チェック
 * ・在庫締済チェック
 * ・買掛締済チェック
 * ・仕入日と取扱開始日の整合性チェック
 *
 * @return {boolean} チェックOKの場合true
 */
function afValidateShiireDateSeisanShiireDate() {
    if (!afValidateDate_seisanShiireDate()) {
        return false;
    }
    if (!afValidateZaikoShime()) {
        return false;
    }
    if (!afValidateKaikakeShime()) {
        return false;
    }
    if (!afValidateUseStartShokuzai()) {
        return false;
    }
    //チェックOK
    $("#commandUpdate").removeClass("display-none");
    asHideHeaderMessage();
    return true;
}

/**
 * 精算仕入日の日付妥当性チェック
 *
 * @return {bool} チェックOKの場合true
 */
function afValidateDate_seisanShiireDate() {
    var xSeisanShiireDate = (IS_EDITABLE_HEADER ? aspit.getDateByPrefix("seisanShiireDate") : $("#seisanShiireDate").val());
    if (xSeisanShiireDate === "") {
        $("#commandUpdate").addClass("display-none");
        asShowHeaderMessage("精算仕入日の設定が誤っています。");
        return false;
    }
    //チェックOK
    return true;
}


/**
 * 在庫締チェック処理。
 *
 * ・精算仕入日変更時に呼ばれる。
 *
 * @return {bool} チェックOKの場合true
 */
function afValidateZaikoShime() {
    var xMessage = "";
    var xIsOutside = false;

    var data = $("#seisanShiireDateField").data();
    var xSeisanShiireDate = (IS_EDITABLE_HEADER ? aspit.getDateByPrefix("seisanShiireDate") : $("#seisanShiireDate").val());
    if (xSeisanShiireDate !== "") {
        //精算仕入日：正常
        if (data.zaikoShimeGetsudo !== "") {
            //[M_在庫ｺﾝﾄﾛｰﾙ].[締年月]：取得OK
            var xSeisanShiireGetsudo = aspit.getGetsudo(xSeisanShiireDate, data.kessanDay, data.getsudoFlag);
            xIsOutside = (data.zaikoShimeGetsudo >= xSeisanShiireGetsudo);
            if (xIsOutside) {
                xMessage = "在庫締が行われているため伝票の登録および訂正は行えません。\n";
            }
        }
        if (data.zaikoShimeDateFrom !== "" && data.zaikoShimeDateTo !== "") {
            //在庫締開始日・在庫締終了日：取得OK
            var xSeisanShiireMoment = moment(xSeisanShiireDate);
            xIsOutside = (xSeisanShiireMoment.isBefore(moment(data.zaikoShimeDateFrom), "day") || xSeisanShiireMoment.isAfter(moment(data.zaikoShimeDateTo), "day"));
            if (xIsOutside) {
                xMessage += data.zaikoShimeDateFrom + " ～ " + data.zaikoShimeDateTo + "のデータのみ登録および訂正可能です。";
            }
        }

        if (xMessage !== "") {
            //チェックNG
            $("#commandUpdate").addClass("display-none");
            asShowHeaderMessage(xMessage);
            return false;
        }
    }
    //チェックOK
    return true;
}

/**
 * 買掛締済のチェック処理。
 *
 * ・精算仕入日変更時に呼ばれる。
 *
 * @return {bool} チェックOKの場合true
 */
function afValidateKaikakeShime() {
    var xIsBefore = false;

    var xKaikakeShimeDate = $("#seisanShiireDateField").data("kaikakeShimeDate");
    var xSeisanShiireDate = (IS_EDITABLE_HEADER ? aspit.getDateByPrefix("seisanShiireDate") : $("#seisanShiireDate").val());
    if (xSeisanShiireDate !== "" && xKaikakeShimeDate !== "") {
        //精算仕入日：正常／買掛締日：正常
        //精算仕入日 <= 買掛締日
        xIsBefore = !moment(xSeisanShiireDate).isAfter(moment(xKaikakeShimeDate), "day");
    }
    if (xIsBefore) {
        //チェックNG
        $("#commandUpdate").addClass("display-none");
        asShowHeaderMessage("買掛済みです。『" + xKaikakeShimeDate + "』以前の精算仕入日の登録および訂正はできません。");
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 標準・軽減税率の金額表示切替処理。
 *
 */
function asToggleTaxRateBlock() {
    if (!aspit.isSmartphone()) {
        var xIsCheck = $("input[name=taxRateDisplaySwitch]:checked").val();
        if (xIsCheck) {
            //一度、全行表示
            $(".tax-rate-display-switch").removeClass("display-none");

            if (!isShowTenpoColumn) {
                //店舗行は表示しない
                $(".tenpo-kingaku-line").addClass("display-none");
            }

            if (!$("#actionShowIsanInfo").hasClass("isan-showing")) {
                //違算行は表示しない
                $(".tax-rate-display-switch.isan-info-header-row").addClass("display-none");
            }
        } else {
            //先頭行以外表示しない
            $(".tax-rate-display-switch").addClass("display-none");
        }
    } else {
        //スマホでは常時表示なので、旧税率かどうかで判断
        var xIsNotShow = afGet_isOldTaxRateAfterReduceTaxRateStart();

        //標準税率対象、軽減税率対象の表示切替
        $(".tax-rate-display-switch").toggleClass("display-none", xIsNotShow);
        if (!isShowTenpoColumn) {
            //店舗行は表示しない
            $(".tenpo-kingaku-line-top").addClass("display-none");
        }
    }
}

/**
 * ヘッダ部：備考セレクトの変更時処理
 *
 * @param {object} vObj 備考セレクト
 */
function asChange_headerRemarks(vObj) {
    var $remarksText = $(vObj).next();
    if ($remarksText.val() !== "") {
        var xPrevValue = vObj.prevValue;
        if (!confirm("備考欄が上書きされますが、よろしいですか？")) {
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
            return;
        }
    }
    //備考テキストに反映
    $remarksText.val($(vObj).val());
}

/**
 * 違算情報切替ボタン押下時処理。
 *
 */
function asToggleIsanInfo() {
    var $actionShowIsanInfo = $("#actionShowIsanInfo");
    var $isanShowButtonToggleText = $("#isanShowButtonToggleText");
    var xIsShowIsan = $actionShowIsanInfo.hasClass("isan-showing");
    //文言変更
    $isanShowButtonToggleText.text(xIsShowIsan ? "表示" : "非表示");
    //表示中クラスの切替
    $actionShowIsanInfo.toggleClass("isan-showing", !xIsShowIsan);
    //違算行の表示切替（表示 → 非表示）
    $(".isan-info-header-row, .isan-info-meisai-row").toggleClass("display-none", xIsShowIsan);

    if (!isShowTenpoColumn) {
        //店舗行は表示しない
        $(".tenpo-kingaku-line-top, .tenpo-kingaku-line").addClass("display-none");
    }

    //ヘッダ：標準税率・軽減税率行の表示制御
    var xIsCheck = $("input[name=taxRateDisplaySwitch]:checked").val();
    if (!xIsCheck) {
        //標準税率・軽減税率行は表示しない
        $(".tax-rate-display-switch").addClass("display-none");
    }
}

/**
 * チェックボックス：「単価修正する」切替処理。
 *
 * 以下の条件でラベル／テキストの表示制御を行う。
 * ・明細部が編集不可の場合、ラベル表示
 * ・単価修正チェック有の場合、テキスト表示
 * ・単価修正チェック有無に依らず、以下の場合はテキスト表示
 *   -- 諸口かつ相場品の場合
 *   -- 店舗ログオンに限り、諸口区分食材の場合、または相場品食材かつ店舗単価を適用しない場合
 * ・上記以外、ラベル表示
 */
function asToggleModifyTanka() {
    var xIsCheck = $("#modifyTanka").prop("checked");
    var $rows = $(".denpyo-meisai-row");
    $rows.each(function () {
        var $row = $(this);
        var data = $row.data();
        if (data.addFlag) {
            var xIsShowText;    // false：ラベル表示 ／ true：テキスト表示
            switch (true) {
                case !IS_EDITABLE_MEISAI:
                    xIsShowText = false;
                    break;
                case xIsCheck:
                case data.shokuchi === 1 && data.soubahin === 2:
                case isTenpo && (data.shokuchi === 1 || data.soubahin === 2 && fcKubun === 0):
                    xIsShowText = true;
                    break;
                default:
                    xIsShowText = false;
                    break;
            }

            //表示制御：ラベル、テキスト、ソフトウェアキーボード
            $row.find(".label-honbu-tanka").toggleClass("display-none", xIsShowText);
            $row.find(".text-honbu-tanka").toggleClass("display-none", !xIsShowText);
            $row.find(".label-tenpo-tanka").toggleClass("display-none", xIsShowText);
            $row.find(".text-tenpo-tanka").toggleClass("display-none", !xIsShowText);
            if (!aspit.isPc()) {
                //ソフトウェアキーボード用<div>要素にも適用
                $row.find(".text-honbu-tanka div.software-keyboard-area").toggleClass("display-none", !xIsShowText);
                $row.find(".text-tenpo-tanka div.software-keyboard-area").toggleClass("display-none", !xIsShowText);
            }
        }
    });
}

/**
 * 単価初期化確認処理。
 *
 * 「単価修正する」OFF時、変更したテキストがあればアラート表示する。
 */
function asCheck_inputTanka() {
    var $labelHonbuTanka;
    var $textHonbuTanka;
    var $labelTenpoTanka;
    var $textTenpoTanka;

    var $modifyTanka = $("#modifyTanka");
    var xIsCheck = $modifyTanka.prop("checked");
    var $rows = $(".denpyo-meisai-row");
    //差異があるか検証
    if (!xIsCheck) {
        $rows.each(function () {
            var $obj = $(this);
            if ($obj.data("addFlag")) {
                $labelHonbuTanka = $obj.find(".label-honbu-tanka span");
                $textHonbuTanka = $obj.find(".text-honbu-tanka input");
                $labelTenpoTanka = $obj.find(".label-tenpo-tanka span");
                $textTenpoTanka = $obj.find(".text-tenpo-tanka input");
                if ($textHonbuTanka.data("shokuchi") !== 1 || IS_MODIFY) {
                    //テキストとラベルの比較
                    if (!afIsEquals_inputTanka($labelHonbuTanka, $textHonbuTanka)) {
                        return false;
                    } else if (!afIsEquals_inputTanka($labelTenpoTanka, $textTenpoTanka)) {
                        return false;
                    }
                }
            }
        });
    }
    //↑の処理でチェックONになる可能性がある。
    //OFFのままなら、ラベルをテキストに複写する。
    xIsCheck = $modifyTanka.prop("checked");
    if (!xIsCheck) {
        $rows.each(function () {
            var $obj = $(this);
            var data = $obj.data();
            if (data.addFlag) {
                $labelHonbuTanka = $obj.find(".label-honbu-tanka span");
                $textHonbuTanka = $obj.find(".text-honbu-tanka input");
                $labelTenpoTanka = $obj.find(".label-tenpo-tanka span");
                $textTenpoTanka = $obj.find(".text-tenpo-tanka input");
                if ($textHonbuTanka.data("shokuchi") !== 1 || IS_MODIFY) {
                    $textHonbuTanka.val($labelHonbuTanka.text());
                    $textTenpoTanka.val($labelTenpoTanka.text());
                    if (!aspit.isPc()) {
                        //ソフトウェアキーボード用<div>要素にも適用
                        $obj.find(".text-honbu-tanka div.text-honbu-tanka-text").text($textHonbuTanka.val());
                        $obj.find(".text-tenpo-tanka div.text-tenpo-tanka-text").text($textTenpoTanka.val());
                    }
                }
            }
        });
    }

    //伝票金額計算
    calculateKingakuAndTax();
}

/**
 * 入力単価と初期単価の比較処理。
 *
 * @param {object} $label ラベルオブジェクト
 * @param {object} $text  テキストオブジェクト
 * @return {boolean} true：差異なし、false：差異あり
 */
function afIsEquals_inputTanka($label, $text) {
    if ($text.val() !== $label.text()) {
        if (!confirm("元の単価情報に戻りますが、よろしいですか？")) {
            //チェックを押下時前に戻す
            $("#modifyTanka").prop("checked", true);
        }
        return false;
    } else {
        return true;
    }
}

/**
 * 伝票取消ボタン押下時処理。
 */
function asOnClick_resetDenpyo() {
    //確認メッセージ
    if (!confirm("仕入数量に0が設定されますが、よろしいですか？")) {
        return;
    }
    isModified_dataForm = true;

    //追加済行のみ処理を行う
    var $rows = $(".denpyo-meisai-row");
    $rows.each(function () {
        var $row = $(this);
        if ($row.data("addFlag")) {
            var $shiireAmount = $row.find(".shiire-amount input");
            //数量に0セット
            $shiireAmount.val("0.000");
            if (!aspit.isPc()) {
                //ソフトウェアキーボード用<div>要素にも適用
                $row.find(".shiire-amount div.shiire-amount-text").text($shiireAmount.val());
            }
        }
    });

    //伝票金額計算
    calculateKingakuAndTax();
}

/**
 * 違算消込ボタン押下時処理
 */
function asOnClick_ClearIsan() {
    //確認メッセージ
    var xColList = ["精算仕入日"];
    if (DENPYO_KUBUN === 1) {
        if (!afGet_isSeisanShiireDateIsBeforeReducedTaxRateStartDate()) {
            xColList = xColList.concat(["返品元年月"]);
        }
    } else {
        if (afGet_isNewTaxStartDateBetweenShiireDateToSeisanShiireDate()) {
            xColList = xColList.concat(["旧税率ﾌﾗｸﾞ"]);
        }
    }
    xColList = xColList.concat(["仕入数量", "仕入単価"]);
    if (!isTenpo && fcKubun === 1) {
        xColList = xColList.concat(["店舗単価"]);
    }
    if (!confirm(xColList.join("、") + "に\n出荷情報が設定されますが、よろしいですか？")) {
        return;
    }
    isModified_dataForm = true;

    //違算消込済みフラグ
    $("#isIsanClearing").val("1");

    //〇違算情報で上書きする
    //仕入日：納品日を表示
    var $shiireDateField = $("#shiireDateField");
    var xNouhinDate = moment($shiireDateField.data("nouhinDate"));
    if (!aspit.isSmartphone()) {
        $shiireDateField.find("div.year-label").text(xNouhinDate.format("YYYY"));
        $shiireDateField.find("div.month-label").text(xNouhinDate.format("M"));
        $shiireDateField.find("div.day-label").text(xNouhinDate.format("D"));
        $shiireDateField.find("div.week-label").text(xNouhinDate.format("(ddd)"));
    } else {
        $shiireDateField.find("span").text(xNouhinDate.format("YYYY年M月D日（ddd）"));
    }
    $("#shiireDate").val(xNouhinDate.format("YYYY/MM/DD"));

    //精算仕入日：売上日を表示
    //・S_売上伝票HF.売上日がセレクトにない年で登録されている場合、年の変更は行わない
    var xUriageDate = moment($("#seisanShiireDateField").data("uriageDate"));
    var $yearOption = $("#seisanShiireDate_Y option[value=" + xUriageDate.format("YYYY") + "]");
    if ($yearOption.length) {
        $yearOption.prop("selected", true);
    }
    $("#seisanShiireDate_M").val(xUriageDate.format("MM"));
    $("#seisanShiireDate_D").val(xUriageDate.format("DD"));
    $("#seisanShiireDate_Y").change();

    if (DENPYO_KUBUN === 1) {
        var $inputHenpinMotoYM = $("input[name=henpinMotoYM]");
        //違算情報で更新した値で判定
        if (!afGet_isSeisanShiireDateIsBeforeReducedTaxRateStartDate()) {
            //返品元年月
            var xUriageYM = moment($("#uriage_henpinMotoYM").val() + "/01");
            $("#henpinMotoYM_Y").val(xUriageYM.format("YYYY"));
            $("#henpinMotoYM_M").val(xUriageYM.format("MM"));
            $inputHenpinMotoYM.val(xUriageYM.format("YYYY/MM"));
        }
    } else {
        //違算情報で更新した値で判定
        if (afGet_isNewTaxStartDateBetweenShiireDateToSeisanShiireDate()) {
            //旧税率ﾌﾗｸﾞ
            var $oldTaxRateFlag = $("#oldTaxRateFlag");
            $oldTaxRateFlag.prop("checked", (+$oldTaxRateFlag.data("uriageVal") === 1));
        }
    }
    //へッダ：合計金額
    var xIdList = afGet_headerKingakuIdList();
    for (xIdx = 0; xIdx < xIdList.length; xIdx++) {
        var xId = xIdList[xIdx];
        var $shiireInfo = $("#" + xId);
        var $isanInfo = $("#isan_" + xId);
        $shiireInfo.text($isanInfo.text());
    }

    //明細：数量、単価、金額、店舗単価、店舗金額
    var $rows = $(".denpyo-meisai-row");
    var $isan_rows = $(".isan-info-meisai-row");
    var rowCount = $rows.length;
    for (var xIdx = 0; xIdx < rowCount; xIdx++) {
        var $row = $rows.eq(xIdx);
        var $isan_row = $isan_rows.eq(xIdx);
        if ($row.data("addFlag")) {
            var $shiireAmount = $row.find(".shiire-amount input");
            var $textHonbuTanka = $row.find(".text-honbu-tanka input");
            var $textTenpoTanka = $row.find(".text-tenpo-tanka input");
            $shiireAmount.val($isan_row.find(".shiire-amount span").text());
            $textHonbuTanka.val($isan_row.find(".honbu-tanka span").text());
            $textTenpoTanka.val($isan_row.find(".tenpo-tanka span").text());
            $row.find(".label-honbu-tanka span").text($isan_row.find(".honbu-tanka span").text());
            $row.find(".label-tenpo-tanka span").text($isan_row.find(".tenpo-tanka span").text());
            $row.find(".honbu-kingaku span").text($isan_row.find(".honbu-kingaku span").text());
            $row.find(".tenpo-kingaku span").text($isan_row.find(".tenpo-kingaku span").text());
            if (!aspit.isPc()) {
                //ソフトウェアキーボード用<div>要素にも適用
                $row.find(".shiire-amount div.shiire-amount-text").text($shiireAmount.val());
                $row.find(".text-honbu-tanka div.text-honbu-tanka-text").text($textHonbuTanka.val());
                $row.find(".text-tenpo-tanka div.text-tenpo-tanka-text").text($textTenpoTanka.val());
            }
        }
    }
}

/**
 * 取扱開始日と仕入日の整合チェック
 *
 * ・仕入日セレクト変更時に呼ばれる。
 *
 * @return {boolean} チェックOKの場合true
 */
function afValidateUseStartShokuzai() {
    const xShiireDate = new Date(!IS_MODIFY ? aspit.getDateByPrefix("shiireDate") : $("#shiireDate").val());
    const $rows = $(".denpyo-meisai-row");
    let useStartDateList = [];
    $rows.each(function () {
        useStartDateList.push(new Date($(this).data("useStartDate")));
    });
    const xValidDateList = useStartDateList.filter(function (item) {
        return !isNaN(Date.parse(item));
    });
    if (xValidDateList.length > 0) {
        const xMaxDate = new Date(Math.max.apply(null, xValidDateList));
        if (xShiireDate < xMaxDate) {
            asShowHeaderMessage("取扱い開始前の食材が含まれているため仕入日の変更はできません。");
            $("#commandUpdate").addClass("display-none");
            return false;
        } else {
            asHideHeaderMessage();
            $("#commandUpdate").removeClass("display-none");
        }
    } else {
        asHideHeaderMessage();
        $("#commandUpdate").removeClass("display-none");
    }
    return true;
}

/**
 * 取扱終了食材の背景色変更処理
 *
 * ・仕入日セレクト変更時に呼ばれる。
 */
function asChangeUseEndShokuzai() {
    var xShiireDate = (!IS_MODIFY ? aspit.getDateByPrefix("shiireDate") : $("#shiireDate").val());
    var $rows = $(".denpyo-meisai-row");
    $rows.each(function () {
        var $row = $(this);
        var data = $row.data();
        var xIsEnd = false;

        if (data.addFlag) {
            if (xShiireDate !== "") {
                //仕入日：正常
                if (data.useEndDate !== "9999/99/99") {
                    //取扱終了日 < 仕入日
                    xIsEnd = moment(xShiireDate).isAfter(moment(data.useEndDate), "day");
                }
            }
        }
        $row.find(".shokuzai-name").toggleClass("use-end-date-color", xIsEnd);
    });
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

/**
 * メッセージ表示ブロック（詳細部）に指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowInfoMessage(vMessage) {
    $("#messageText_info").html(aspit.lfToBr(vMessage));
}

/**
 * メッセージ表示ブロック（詳細部）を非表示にする。
 */
function asHideInfoMessage() {
    $("#messageText_info").empty();
}

/**
 * ヘッダ部：メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowHeaderMessage(vMessage) {
    $("#messageText_header").html(aspit.lfToBr(vMessage));
    $("#messageContainer_header").removeClass("display-none");
}

/**
 * ヘッダ部：メッセージ表示ブロックを非表示にする。
 */
function asHideHeaderMessage() {
    $("#messageText_header").empty();
    $("#messageContainer_header").addClass("display-none");
}

//endregion

//region セレクトボックス変更時処理
/**
 * 店舗セレクトの変更時処理
 *
 * @param {object} vObj 店舗セレクトオブジェクト
 */
function asChange_tenpo(vObj) {
    if (!afCheck_resetDenpyo(vObj)) {
        return;
    }

    aspit.openLoadingWait();
    var $shiiresaki = $("#shiiresaki");
    var $tenpo = $(vObj);
    jQuery.when(
        dfd_bumon()
        , dfd_shiiresaki().then(function () {
            asGet_settingList($tenpo.val(), $shiiresaki.val(), vObj);
        })
    ).fail(function () {
        asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        aspit.closeLoadingWait();
    });
}

/**
 * 仕入先セレクトの変更時処理
 *
 * @param {object} vObj 仕入先セレクトオブジェクト
 */
function asChange_shiiresaki(vObj) {
    if (!afCheck_resetDenpyo(vObj)) {
        return;
    }

    aspit.openLoadingWait();
    var $shiiresaki = $(vObj);
    var $tenpo = $("#tenpo");
    jQuery.when(
        asGet_settingList($tenpo.val(), $shiiresaki.val(), vObj)
    ).fail(function () {
        asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        aspit.closeLoadingWait();
    });
}

/**
 * 明細初期化処理。
 *
 * ・店舗or仕入先セレクト変更時に実行される想定。
 *
 * @param {object} vObj 店舗or仕入先セレクトオブジェクト
 * @return {bool} 処理続行時true
 */
function afCheck_resetDenpyo(vObj) {
    var $rows = $(".denpyo-meisai-row");
    var xIsExist = false;
    $rows.each(function () {
        var $row = $(this);
        if ($row.data("addFlag")) {
            xIsExist = true;
            return false;
        }
    });
    if (xIsExist) {
        //一行でも追加済行がある
        var xPrevValue = vObj.prevValue;
        if (!confirm("伝票詳細情報をクリアします。よろしいですか？")) {
            //選択値を変更前にもどす
            vObj.value = xPrevValue;
            vObj.prevValue = xPrevValue;
            return false;
        }
        //総計クリア
        $("#denpyoHeader2Table span").empty();
        //明細削除処理
        $rows.each(function () {
            var $row = $(this);
            as_resetTargetRow($row);
        });
        asChangeUseEndShokuzai();

        //・食材追加ボタン表示
        $("#actionAddRow").removeClass("display-none");

        //<body>幅変更
        asChangeBodyWidth();
    }
    return true;
}

/**
 * 店舗名・仕入先名変更時処理。
 *
 * ・選択店舗、選択仕入先のマスタ設定値を取得する。
 *
 * @param {string} vTenpoCode 選択店舗CD
 * @param {string} vShiiresakiCode 選択仕入先CD
 * @param {object} vObj 店舗or仕入先セレクト
 */
function asGet_settingList(vTenpoCode, vShiiresakiCode, vObj) {
    var xMergeData = [
        {"name": "kigyoCode", "value": KIGYO_CODE},
        {"name": "tenpoCode", "value": vTenpoCode},
        {"name": "shiiresakiCode", "value": vShiiresakiCode},
        {"name": "isModify", "value": IS_MODIFY ? 1 : 0},
        {"name": "isSoftMeritUseful", "value": IS_SOFT_MERIT_USEFUL ? 1 : 0}
    ];
    aspit.ajaxJSON({
        name: "asGet_settingList"
        , url: URL_GET_SETTING_LIST
        , data: aspit.getFormData(null, xMergeData, null)
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {number} resultCode
             * @property {string} resultMessage
             * @property {array} variableSettingList
             */
            if (json.resultCode === CODE_SUCCESSFUL) {
                asSetSettingList(json.variableSettingList, vObj);
            } else {
                asShowMainMessage(json.resultMessage);
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: aspit.closeLoadingWait
    });
}

/**
 * 選択企業・店舗のマスタ設定値反映処理。
 *
 * ・取得データの格納、ヘッダ・明細の表示切替を行う。
 *
 * @param {array} vSettingList 設定リスト
 * @param {object} vObj 店舗or仕入先セレクト
 */
function asSetSettingList(vSettingList, vObj) {
    var xNoDisplayFlag;
    //設定値の保持
    var $denpyoMeisaiHeader = $("#denpyoMeisaiHeader");
    $denpyoMeisaiHeader.data("shimeDay", vSettingList["shimeDay"]);
    $denpyoMeisaiHeader.data("sumHasuShori", vSettingList["sumHasuShori"]);
    $denpyoMeisaiHeader.data("sumHasuDigit", vSettingList["sumHasuDigit"]);
    $denpyoMeisaiHeader.data("taxHasuShori", vSettingList["taxHasuShori"]);
    $denpyoMeisaiHeader.data("taxHasuDigit", vSettingList["taxHasuDigit"]);
    $denpyoMeisaiHeader.data("taxCalculateMethod", vSettingList["taxCalculateMethod"]);
    $denpyoMeisaiHeader.data("taxCalculateSwitchGetsudo", vSettingList["taxCalculateSwitchGetsudo"]);

    //買掛日
    $("#seisanShiireDateField").data("kaikakeShimeDate", vSettingList["kaikakeShimeDate"]);

    //備考の表示切替
    xNoDisplayFlag = (vSettingList["remarksUseKubun"] === "0" && !IS_SOFT_MERIT_USEFUL);
    $("#denpyoHeader3Table").toggleClass("display-none", xNoDisplayFlag);

    //使用日の再設定
    if (vObj.id === "shiiresaki") {
        if (USEFUL_DATE_USE_KUBUN !== 0 && DEFAULT_USEFUL_DAY !== "") {
            var xShiireDate = moment(aspit.getDateByPrefix("shiireDate")).add(+DEFAULT_USEFUL_DAY, "day");
            $("#usefulDate_Y").val(xShiireDate.format("YYYY"));
            $("#usefulDate_M").val(xShiireDate.format("MM"));
            $("#usefulDate_D").val(xShiireDate.format("DD"));
            usefulDate.setWeekName();
        }
    }

    //店舗合計金額行の表示切替／明細行の店舗項目の表示切替
    fcKubun = +vSettingList["fcKubun"];
    isShowTenpoColumn = (isTenpo || fcKubun === 1);
    xNoDisplayFlag = !isShowTenpoColumn;
    $(".tenpo-kingaku-line-top").toggleClass("display-none", xNoDisplayFlag);
    $(".tenpo-column").toggleClass("display-none", xNoDisplayFlag);

    //各セレクト変更処理
    asToggleTaxRateBlock();
    afValidateShiireDateSeisanShiireDate();
    asShowAfterReduceTaxRateColumn();

    //幅の変更
    asChangeBodyWidth();
}

//endregion
//region 消費税計算関連処理
/**
 * 仕入数量の変更時処理。
 *
 * @param {object} vObj テキストオブジェクト
 */
function asChange_shiireAmount(vObj) {
    var rowIndex = $(vObj).data("rowIndex");
    //仕入数量、仕入単価、店舗単価のフォーマット
    if (afFormat_shiireAmount(rowIndex)) {
        if (afFormat_honbuTanka(rowIndex)) {
            if (afFormat_tenpoTanka(rowIndex)) {
                //伝票金額計算
                calculateKingakuAndTax();
            }
        }
    }
}

/**
 * 仕入単価の変更時処理
 *
 * @param {object} vObj テキストオブジェクト
 */
function asChange_honbuTanka(vObj) {
    var data = $(vObj).data();
    var rowIndex = data.rowIndex;
    //仕入単価 → 店舗単価 → 仕入数量 のフォーマット
    if (afFormat_honbuTanka(rowIndex)) {
        //店舗単価再計算
        asCalculateForTenpoTanka(rowIndex);
        if (afFormat_tenpoTanka(rowIndex)) {
            if (afFormat_shiireAmount(rowIndex)) {
                //伝票金額計算
                calculateKingakuAndTax();
            }
        }
    }
}

/**
 * 店舗単価の変更時処理
 *
 * @param {object} vObj テキストオブジェクト
 */
function asChange_tenpoTanka(vObj) {
    var rowIndex = $(vObj).data("rowIndex");
    //仕入単価 → 店舗単価 → 仕入数量 のフォーマット
    if (afFormat_honbuTanka(rowIndex)) {
        if (afFormat_tenpoTanka(rowIndex)) {
            if (afFormat_shiireAmount(rowIndex)) {
                //伝票金額計算
                calculateKingakuAndTax();
            }
        }
    }
}

/**
 * 店舗単価の再計算処理
 *
 * ・本部単価変更時に呼ばれる
 *
 * @param {number} vIdx 対象INDEX
 */
function asCalculateForTenpoTanka(vIdx) {
    var $textTenpoTanka = $("#textTenpoTanka_" + vIdx);
    var tenpoData = $textTenpoTanka.data();
    var xHonbuBaika = $("#textHonbuTanka_" + vIdx).val();
    var xValue;

    //・店舗売価の設定：店舗適用区分 = 2 の場合、店舗単価の初期値が返却されるようにする。calculateTenpoTanka()参照。
    var xTenpoBaika = aspit.removeComma(+tenpoData.tenpoTankaKubunForCalculate < 2 ? tenpoData.tenpoBaikaForCalculate : tenpoData.defaultValue);

    //店舗単価の再計算
    xValue = aspit.numberFormat(calculateTenpoTanka(xHonbuBaika, tenpoData.tenpoTankaKubunForCalculate, xTenpoBaika, tenpoData), 2);
    $textTenpoTanka.val(xValue);
    if (!aspit.isPc()) {
        //ソフトウェアキーボード用
        $("#textTenpoTankaText_" + vIdx).text(xValue);
    }
}

/**
 * 仕入数量のフォーマット処理。
 *
 * ・明細のテキストが変更されたとき呼ばれる想定。
 *
 * @param {number} vIdx 対象INDEX
 * @return {boolean} true:フォーマット成功、false:失敗
 */
function afFormat_shiireAmount(vIdx) {
    var $shiireAmount = $("#shiireAmount_" + vIdx);
    var xTemp = aspit.convertByRule($shiireAmount.val(), {"removeComma": true});
    var xValue = aspit.numberFormat(xTemp, 3);
    if (xTemp === "") {
        //空欄はNG
        return false;
    }
    if (xValue === "NaN" || xValue.length > 13) {
        //更新しない
        return false;
    }
    $shiireAmount.val(xValue);
    if (!aspit.isPc()) {
        //ソフトウェアキーボード用
        $("#shiireAmountText_" + vIdx).text(xValue);
    }
    return true;
}

/**
 * 単価のフォーマット処理。
 *
 * ・明細のテキストが変更されたとき呼ばれる想定。
 *
 * @param {number} vIdx 対象INDEX
 * @return {boolean} true:フォーマット成功、false:失敗
 */
function afFormat_honbuTanka(vIdx) {
    var $honbuTanka = $("#textHonbuTanka_" + vIdx);
    if (isTenpo && fcKubun === 0) {
        //店舗単価を使用しない場合、店舗単価と同等
        $honbuTanka.val($("#textTenpoTanka_" + vIdx).val());
    }

    var xTemp = aspit.convertByRule($honbuTanka.val(), {"removeComma": true});
    var xValue = "";
    var xIsCheck = $("#modifyTanka").prop("checked");
    if (!isTenpo && xTemp === "") {
        //本部ログオン時、空欄はNG
        // - 店舗ログオン時の諸口食材の考慮（afFormat_tenpoTanka()内で本部単価のセット）
        return false;
    }
    if (xIsCheck || $honbuTanka.data("soubahin") === 2) {
        xValue = aspit.numberFormat(xTemp, 2);
        if (xValue === "NaN" || xValue.length > 12) {
            //更新しない
            return false;
        }
        $honbuTanka.val(xValue);
    }
    if (!aspit.isPc()) {
        //ソフトウェアキーボード用
        $("#textHonbuTankaText_" + vIdx).text(xValue);
    }
    return true;
}

/**
 * 店舗単価のフォーマット処理。
 *
 * ・明細のテキストが変更されたとき呼ばれる想定。
 *
 * @param {number} vIdx 対象INDEX
 * @return {boolean} true:フォーマット成功、false:失敗
 */
function afFormat_tenpoTanka(vIdx) {
    var $tenpoTanka = $("#textTenpoTanka_" + vIdx);
    if (!isTenpo && fcKubun === 0) {
        //店舗単価を使用しない場合、本部単価と同等
        $tenpoTanka.val($("#textHonbuTanka_" + vIdx).val());
    }

    var xTemp = aspit.convertByRule($tenpoTanka.val(), {"removeComma": true});
    var xValue = "";
    var xIsCheck = $("#modifyTanka").prop("checked");
    if (xTemp === "") {
        //空欄はNG
        return false;
    }
    if (xIsCheck || $tenpoTanka.data("soubahin") === 2) {
        xValue = aspit.numberFormat(xTemp, 2);
        if (xValue === "NaN" || xValue.length > 12) {
            //更新しない
            return false;
        }
        $tenpoTanka.val(xValue);
        if (!($tenpoTanka.data("useVmTanka") === 1 && $tenpoTanka.data("upRate") === 0)) {
            $tenpoTanka.data("defaultValue", xValue);
        }
    }
    if (!aspit.isPc()) {
        //ソフトウェアキーボード用
        $("#textTenpoTankaText_" + vIdx).text(xValue);
    }
    if (isTenpo && $tenpoTanka.data("shokuchi") === 1) {
        //店舗ログオン時、諸口区分食材なら本部単価に複写
        $("#textHonbuTanka_" + vIdx).val($tenpoTanka.val());
    }

    return true;
}

/**
 * 店舗単価の計算処理（記述短縮版）。
 *
 * @param {number}  honbuBaika      本部売価
 * @param {number}  tenpoTankaKubun 店舗単価適用区分
 * @param {number}  tenpoBaika      店舗売価
 * @param {object}  data            VM単価の使用判断～端数桁数の格納オブジェクト
 * @return {number} 店舗単価
 */
function calculateTenpoTanka(honbuBaika, tenpoTankaKubun, tenpoBaika, data) {
    var xHonbuBaika = aspit.removeComma(honbuBaika);
    var xTenpoBaika = aspit.removeComma(tenpoBaika);
    return aspit.calculateTenpoTanka(xHonbuBaika, tenpoTankaKubun, xTenpoBaika, data.useVmTanka, data.upRate, data.upKingaku, data.hasuDigit, data.hasuMethod);
}

/**
 * 消費税計算処理：仕入伝票情報用
 */
function calculateKingakuAndTax() {
    var $rows = $(".denpyo-meisai-row");

    var xParameterMap = afCreateParameterMapForHeader();

    xParameterMap.meisai = [];
    $rows.each(function () {
        var $row = $(this);
        var data = $row.data();
        if (data.addFlag) {
            var rowIndex = data.rowIndex;
            var xMeisai = {};
            var $textHonbuTanka = $("#textHonbuTanka_" + rowIndex);
            xMeisai.shiireAmount = afForceConvertToNumber($("#shiireAmount_" + rowIndex).val());
            xMeisai.tanka = afForceConvertToNumber($textHonbuTanka.val());
            xMeisai.tenpoTanka = afForceConvertToNumber($("#textTenpoTanka_" + rowIndex).val());
            xMeisai.taxRateKubun = $textHonbuTanka.data("taxRate");
            xMeisai.taxKubun = $textHonbuTanka.data("tax");
            xParameterMap.meisai.push(xMeisai);
        }
    });

    //金額計算処理
    var xResultData = aspit.calculateTax(xParameterMap);
    $("#denpyoHeader2Table tr:not(.isan-info-header-row) span").empty();

    //精算仕入月度 < 軽減税率開始月度
    var xIsBefore = afGet_isSeisanShiireGetsudoIsBeforeReducedTaxRateStartGetsudo();

    //出力結果（HF）
    $("#kingakuExcludeTax").text(aspit.numberFormat(xResultData.kingakuExcludeTax));
    $("#tax").text(aspit.numberFormat(xIsBefore ? xResultData.tax_sotozeiTarget : xResultData.tax));
    $("#kingakuIncludeTax").text(aspit.numberFormat(xResultData.kingakuIncludeTax));
    $("#tenpoKingakuExcludeTax").text(aspit.numberFormat(xResultData.tenpoKingakuExcludeTax));
    $("#tenpoTax").text(aspit.numberFormat(xIsBefore ? xResultData.tenpoTax_sotozeiTarget : xResultData.tenpoTax));
    $("#tenpoKingakuIncludeTax").text(aspit.numberFormat(xResultData.tenpoKingakuIncludeTax));
    if (xResultData.standard) {
        $("#standard_kingakuExcludeTax").text(aspit.numberFormat(xResultData.standard.kingakuExcludeTax_sotozeiTarget + xResultData.standard.kingakuExcludeTax_uchizeiTarget));
        $("#standard_tax").text(aspit.numberFormat(xResultData.standard.tax));
        $("#standard_kingakuIncludeTax").text(aspit.numberFormat(xResultData.standard.kingakuIncludeTax_sotozeiTarget + xResultData.standard.kingakuIncludeTax_uchizeiTarget));
        $("#standard_tenpoKingakuExcludeTax").text(aspit.numberFormat(xResultData.standard.tenpoKingakuExcludeTax_sotozeiTarget + xResultData.standard.tenpoKingakuExcludeTax_uchizeiTarget));
        $("#standard_tenpoTax").text(aspit.numberFormat(xResultData.standard.tenpoTax));
        $("#standard_tenpoKingakuIncludeTax").text(aspit.numberFormat(xResultData.standard.tenpoKingakuIncludeTax_sotozeiTarget + xResultData.standard.tenpoKingakuIncludeTax_uchizeiTarget));
    }
    if (xResultData.reduced) {
        $("#reduced_kingakuExcludeTax").text(aspit.numberFormat(xResultData.reduced.kingakuExcludeTax_sotozeiTarget + xResultData.reduced.kingakuExcludeTax_uchizeiTarget));
        $("#reduced_tax").text(aspit.numberFormat(xResultData.reduced.tax));
        $("#reduced_kingakuIncludeTax").text(aspit.numberFormat(xResultData.reduced.kingakuIncludeTax_sotozeiTarget + xResultData.reduced.kingakuIncludeTax_uchizeiTarget));
        $("#reduced_tenpoKingakuExcludeTax").text(aspit.numberFormat(xResultData.reduced.tenpoKingakuExcludeTax_sotozeiTarget + xResultData.reduced.tenpoKingakuExcludeTax_uchizeiTarget));
        $("#reduced_tenpoTax").text(aspit.numberFormat(xResultData.reduced.tenpoTax));
        $("#reduced_tenpoKingakuIncludeTax").text(aspit.numberFormat(xResultData.reduced.tenpoKingakuIncludeTax_sotozeiTarget + xResultData.reduced.tenpoKingakuIncludeTax_uchizeiTarget));
    }

    //・ヘッダ：標準 or 軽減税率合計を空白表示するかのチェック
    // - 明細上に標準税率の食材が一つもない → 標準税率対象行を空白表示
    // - 明細上に軽減税率の食材が一つもない → 軽減税率対象行を空白表示
    var xShowStandard = false;
    var xShowReduced = false;
    $rows.each(function () {
        var $row = $(this);
        var data = $row.data();
        if (data.addFlag) {
            var rowIndex = data.rowIndex;
            var $textHonbuTanka = $("#textHonbuTanka_" + rowIndex);
            if (+$textHonbuTanka.data("tax") !== 2) {
                switch (+$textHonbuTanka.data("taxRate")) {
                    case 0:
                        xShowReduced = true;
                        break;
                    case 1:
                        xShowStandard = true;
                        break;
                    default:
                        //現在その他の税率は存在しない
                        break;
                }
            }
        }
    });
    /**
     * 指定した税率金額行を空白にする。
     * @param {string} vTaxRateName
     */
    var xDeleteKingaku = function (vTaxRateName) {
        var xIdList = [
            "kingakuIncludeTax",
            "kingakuExcludeTax",
            "tax",
            "tenpoKingakuIncludeTax",
            "tenpoKingakuExcludeTax",
            "tenpoTax"
        ];
        for (var xIdx = 0; xIdx < xIdList.length; xIdx++) {
            $("#" + vTaxRateName + "_" + xIdList[xIdx]).text("");
        }
    };
    if (!xShowStandard) {
        xDeleteKingaku("standard");
    }
    if (!xShowReduced) {
        xDeleteKingaku("reduced");
    }

    //出力結果（MF）
    //消費税計算方法切替月度から月度開始日（終了日）を取得する
    var xTaxCalcMethodSwitchGetsudo = aspit.getGetsudoDate(xParameterMap.taxCalcMethodSwitchGetsudo, xParameterMap.shimeDay, 1);
    var baseDate = new moment(xParameterMap.baseDate);
    var taxCalcMethodSwitchDate = new moment(xTaxCalcMethodSwitchGetsudo["from"]);
    var xIsInvoice = !baseDate.isBefore(taxCalcMethodSwitchDate);
    var denpyoMeisaiHeaderData = $("#denpyoMeisaiHeader").data();

    var xIdx = 0;
    $rows.each(function () {
        var $row = $(this);
        var data = $row.data();
        if (data.addFlag) {
            var $textHonbuTanka = $row.find(".honbu-tanka input");
            var $invoiceHonbuTanka = $row.find(".invoice-honbu-tanka span");
            var $invoiceTenpoTanka = $row.find(".invoice-tenpo-tanka span");
            $invoiceHonbuTanka.text("");
            $invoiceTenpoTanka.text("");
            if (xIsInvoice) {
                //インボイス対応後の売上日の場合、税込・税抜単価を表示する
                switch (+denpyoMeisaiHeaderData.taxCalculateMethod) {
                    case 1: //1:税抜金額の積上げ
                        if ($textHonbuTanka.data("tax") === 1) {
                            //消費税区分：内税　税抜単価を表示
                            $invoiceHonbuTanka.text("（税抜）" + aspit.numberFormat(xResultData.meisai[xIdx].tankaExcludeTax, 2));
                            $invoiceTenpoTanka.text("（税抜）" + aspit.numberFormat(xResultData.meisai[xIdx].tenpoTankaExcludeTax, 2));
                        }
                        break;
                    case 2: // 2:税込金額の積上げ
                        if ($textHonbuTanka.data("tax") === 0) {
                            //消費税区分：外税　税込単価を表示
                            $invoiceHonbuTanka.text("（税込）" + (aspit.numberFormat(xResultData.meisai[xIdx].tankaTax + xResultData.meisai[xIdx].tankaExcludeTax, 2)));
                            $invoiceTenpoTanka.text("（税込）" + (aspit.numberFormat(xResultData.meisai[xIdx].tenpoTankaTax + xResultData.meisai[xIdx].tenpoTankaExcludeTax, 2)));
                        }
                        break;
                }
            }
            //金額表示
            $row.find(".honbu-kingaku span").text(aspit.numberFormat(xResultData.meisai[xIdx].kingaku));
            $row.find(".tenpo-kingaku span").text(aspit.numberFormat(xResultData.meisai[xIdx].tenpoKingaku));

            xIdx++;
        }
    });
}

/**
 * 消費税計算処理：違算情報用
 */
function calculateKingakuAndTax_isanInfo() {
    var $rows = $(".isan-info-meisai-row");

    var xParameterMap = afCreateParameterMapForHeader();

    //売上伝票の旧税率ﾌﾗｸﾞで判断
    xParameterMap.oldTaxRateFlag = $("#oldTaxRateFlag").data("uriageVal").toString();
    //売上伝票の返品元年月で判断
    xParameterMap.henpinMotoNengetsu = $("#uriage_henpinMotoYM").val();

    xParameterMap.meisai = [];
    $rows.each(function () {
        var $row = $(this);
        var data = $row.data();
        var xMeisai = {};
        xMeisai.shiireAmount = afForceConvertToNumber($row.find(".shiire-amount span").text());
        xMeisai.tanka = afForceConvertToNumber($row.find(".honbu-tanka span").text());
        xMeisai.tenpoTanka = afForceConvertToNumber($row.find(".tenpo-tanka span").text());
        xMeisai.taxRateKubun = data.taxRate;
        xMeisai.taxKubun = data.tax;
        xParameterMap.meisai.push(xMeisai);
    });

    //==============================================================================
    // 〇金額計算処理
    // ※詳しい計算式については、『Caluclator.js -> aspit.calculateTax()』参照。
    //==============================================================================
    var xResultData = aspit.calculateTax(xParameterMap);
    $("#denpyoHeader2Table tr.isan-info-header-row span").empty();

    //精算仕入月度 < 軽減税率開始月度
    var xIsBefore = afGet_isSeisanShiireGetsudoIsBeforeReducedTaxRateStartGetsudo();

    //出力結果（HF）
    $("#isan_kingakuExcludeTax").text(aspit.numberFormat(xResultData.kingakuExcludeTax));
    $("#isan_tax").text(aspit.numberFormat(xIsBefore ? xResultData.tax_sotozeiTarget : xResultData.tax));
    $("#isan_kingakuIncludeTax").text(aspit.numberFormat(xResultData.kingakuIncludeTax));
    $("#isan_tenpoKingakuExcludeTax").text(aspit.numberFormat(xResultData.tenpoKingakuExcludeTax));
    $("#isan_tenpoTax").text(aspit.numberFormat(xIsBefore ? xResultData.tenpoTax_sotozeiTarget : xResultData.tenpoTax));
    $("#isan_tenpoKingakuIncludeTax").text(aspit.numberFormat(xResultData.tenpoKingakuIncludeTax));
    if (xResultData.standard) {
        $("#isan_standard_kingakuExcludeTax").text(aspit.numberFormat(xResultData.standard.kingakuExcludeTax_sotozeiTarget + xResultData.standard.kingakuExcludeTax_uchizeiTarget));
        $("#isan_standard_tax").text(aspit.numberFormat(xResultData.standard.tax));
        $("#isan_standard_kingakuIncludeTax").text(aspit.numberFormat(xResultData.standard.kingakuIncludeTax_sotozeiTarget + xResultData.standard.kingakuIncludeTax_uchizeiTarget));
        $("#isan_standard_tenpoKingakuExcludeTax").text(aspit.numberFormat(xResultData.standard.tenpoKingakuExcludeTax_sotozeiTarget + xResultData.standard.tenpoKingakuExcludeTax_uchizeiTarget));
        $("#isan_standard_tenpoTax").text(aspit.numberFormat(xResultData.standard.tenpoTax));
        $("#isan_standard_tenpoKingakuIncludeTax").text(aspit.numberFormat(xResultData.standard.tenpoKingakuIncludeTax_sotozeiTarget + xResultData.standard.tenpoKingakuIncludeTax_uchizeiTarget));
    }
    if (xResultData.reduced) {
        $("#isan_reduced_kingakuExcludeTax").text(aspit.numberFormat(xResultData.reduced.kingakuExcludeTax_sotozeiTarget + xResultData.reduced.kingakuExcludeTax_uchizeiTarget));
        $("#isan_reduced_tax").text(aspit.numberFormat(xResultData.reduced.tax));
        $("#isan_reduced_kingakuIncludeTax").text(aspit.numberFormat(xResultData.reduced.kingakuIncludeTax_sotozeiTarget + xResultData.reduced.kingakuIncludeTax_uchizeiTarget));
        $("#isan_reduced_tenpoKingakuExcludeTax").text(aspit.numberFormat(xResultData.reduced.tenpoKingakuExcludeTax_sotozeiTarget + xResultData.reduced.tenpoKingakuExcludeTax_uchizeiTarget));
        $("#isan_reduced_tenpoTax").text(aspit.numberFormat(xResultData.reduced.tenpoTax));
        $("#isan_reduced_tenpoKingakuIncludeTax").text(aspit.numberFormat(xResultData.reduced.tenpoKingakuIncludeTax_sotozeiTarget + xResultData.reduced.tenpoKingakuIncludeTax_uchizeiTarget));
    }
    var xIdx = 0;
    $rows.each(function () {
        var $row = $(this);
        //金額表示
        $row.find(".honbu-kingaku span").text(aspit.numberFormat(xResultData.meisai[xIdx].kingaku));
        $row.find(".tenpo-kingaku span").text(aspit.numberFormat(xResultData.meisai[xIdx].tenpoKingaku));

        xIdx++;
    });
}

/**
 * aspit.calculateTax()用のオブジェクト生成処理（ヘッダ部分のみ）
 *
 * @return {object} 生成後のオブジェクト
 */
function afCreateParameterMapForHeader() {
    var xSeisanShiireDate = (IS_EDITABLE_HEADER ? aspit.getDateByPrefix("seisanShiireDate") : $("#seisanShiireDate").val());
    var $oldTaxRateFlag = $("#oldTaxRateFlag");
    var oldTaxRateFlagData = $oldTaxRateFlag.data();
    var denpyoMeisaiHeaderData = $("#denpyoMeisaiHeader").data();

    var xParameterMap = {};
    xParameterMap.taxCalc_hasuShoriDigitKubun = denpyoMeisaiHeaderData.taxHasuDigit;
    xParameterMap.taxCalc_hasuShoriMethod = denpyoMeisaiHeaderData.taxHasuShori;
    xParameterMap.summary_hasuShoriDigitKubun = denpyoMeisaiHeaderData.sumHasuDigit;
    xParameterMap.summary_hasuShoriMethod = denpyoMeisaiHeaderData.sumHasuShori;
    xParameterMap.denpyoKubun = DENPYO_KUBUN;
    xParameterMap.shimeDay = denpyoMeisaiHeaderData.shimeDay;
    xParameterMap.baseDate = xSeisanShiireDate;
    xParameterMap.henpinMotoNengetsu = afGet_henpinMotoYM();
    xParameterMap.reducedTaxRateStartDate = oldTaxRateFlagData.reducedTaxRateStartDate;
    xParameterMap.taxCalcMethodSwitchGetsudo = denpyoMeisaiHeaderData.taxCalculateSwitchGetsudo;
    xParameterMap.taxCalcMethod = denpyoMeisaiHeaderData.taxCalculateMethod;
    xParameterMap.oldTaxRateFlag = ($oldTaxRateFlag.prop("checked") ? "1" : "0");
    //消費税率・標準税率の制御
    var xReducedTaxRateStartDate = moment(xParameterMap.reducedTaxRateStartDate);
    var xNewTaxStartDate = moment(oldTaxRateFlagData.newTaxStartDate);
    xSeisanShiireDate = moment(xSeisanShiireDate);
    if (xSeisanShiireDate.isBefore(xReducedTaxRateStartDate)) {
        xParameterMap.reducedTaxRate = oldTaxRateFlagData.oldReducedTaxRate;
    } else {
        xParameterMap.reducedTaxRate = oldTaxRateFlagData.newReducedTaxRate;
    }
    if (xSeisanShiireDate.isBefore(xNewTaxStartDate)) {
        xParameterMap.standardTaxRate = oldTaxRateFlagData.oldTaxRate;
    } else {
        xParameterMap.standardTaxRate = oldTaxRateFlagData.newTaxRate;
    }

    return xParameterMap;
}

/**
 * 数値に変換する。
 *
 * ・数値に変換できない文字列の場合、0を返す。
 *
 * @param {string} vValue
 * @return {number} 変換後の数値
 */
function afForceConvertToNumber(vValue) {
    var xValue = aspit.removeComma(vValue);
    if (isFinite(xValue)) {
        return +xValue;
    } else {
        return 0;
    }
}

//endregion

//region 食材追加用の関数
/**
 * 明細行の追加処理。
 *
 * @param {object} vSelectedData 選択されたデータ
 * @param {object} vObj 追加対象行オブジェクト
 * @property {string} useStartDate
 */
function as_addMeisaiRow(vSelectedData, vObj) {
    aspit.log(vSelectedData, "as_addMeisaiRow");
    var $targetRow = $(vObj);
    var fromShokuzaiSearch = ("shokuzaiId" in vSelectedData);
    var xDataForAddMeisai = [];
    if (fromShokuzaiSearch) {
        //食材選択レイヤ由来のデータをベースにキー名変換など
        xDataForAddMeisai = vSelectedData;
        xDataForAddMeisai["taxKubun"] = vSelectedData.taxKubunForSwitch - 0;
        xDataForAddMeisai["irisuAmount"] = vSelectedData.hacchuIrisu - 0;
        xDataForAddMeisai["shiireUnitName"] = vSelectedData.tankaUnitName;
        xDataForAddMeisai["honbuTanka"] = vSelectedData.shokuchiKubun === 1 ? "" : aspit.numberFormat(vSelectedData.honbuBaika, 2);
        xDataForAddMeisai["tenpoTanka"] = vSelectedData.shokuchiKubun === 1 ? "" : aspit.numberFormat(vSelectedData.tenpoBaika, 2);
    }
    xDataForAddMeisai["shiireAmount"] = "";
    xDataForAddMeisai["honbuKingaku"] = "0";
    xDataForAddMeisai["tenpoKingaku"] = "0";
    xDataForAddMeisai["hacchuAmount"] = "0";
    xDataForAddMeisai["remarks"] = "";

    //-- <tr>オブジェクトdataのセット --//
    $targetRow.data("addFlag", 1);
    $targetRow.data("kigyoShokuzaiCode", xDataForAddMeisai.kigyoShokuzaiCode);
    $targetRow.data("soubahin", xDataForAddMeisai.soubahinKubun);
    $targetRow.data("useStartDate", xDataForAddMeisai.useStartDate);
    $targetRow.data("useEndDate", xDataForAddMeisai.useEndDate);
    $targetRow.data("shokuchi", xDataForAddMeisai.shokuchiKubun);
    //列情報の取得
    const xColList = as_addMeisaiRow_createColList();
    for (let xIdx = 0; xIdx < xColList.length; xIdx++) {
        const xColDef = xColList[xIdx];
        as_addMeisaiRow_insertData(xDataForAddMeisai, xColDef, $targetRow);
    }
    isModified_dataForm = true;

    //各変更イベントを実行
    asToggleModifyTanka();
    asChangeUseEndShokuzai();

    //金額計算
    calculateKingakuAndTax();

    //幅変更
    asChangeBodyWidth();
}

/**
 * 明細行の追加処理用の列情報リスト取得処理。
 *
 * @return {array} 列情報リスト
 */
function as_addMeisaiRow_createColList() {
    var xColList = [
        "食材名",
        "規格",
        "仕入数量",
        "仕入単位",
        "仕入単価",
        "金額",
        "店舗単価",
        "店舗金額",
        "入数",
        "発注数",
        "発注単位",
        "税率区分",
        "食材コード",
        "出荷明細備考"
    ];
    if (IS_SOFT_MERIT_USEFUL) {
        xColList = xColList.concat([
            "実施日",
            "提供時間",
            "食種",
            "料理名"
        ]);
    }
    xColList = xColList.concat(["行削除"]);
    return xColList;
}

/**
 * 明細行への選択データ追加処理。
 *
 * @param {object}  vDataForAddMeisaiRow 明細行追加用データ
 * @param {string}  colDef               列情報文字列
 * @param {object}  $targetRow           追加対象行オブジェクト
 */
function as_addMeisaiRow_insertData(vDataForAddMeisaiRow, colDef, $targetRow) {
    var rowIndex = $targetRow.data("rowIndex");
    var $input;
    var $div;
    var $td;
    switch (colDef) {
        case "食材名":
            $td = $targetRow.find(".shokuzai-name");
            $td.find("span").text(vDataForAddMeisaiRow.kigyoShokuzaiName);
            $td.find("input.update-kigyo-shokuzai-code").val(vDataForAddMeisaiRow.kigyoShokuzaiCode);
            $td.find("input.update-kigyo-shokuzai-name").val(vDataForAddMeisaiRow.kigyoShokuzaiName);
            break;
        case "規格":
            $targetRow.find(".kikaku").text(vDataForAddMeisaiRow.kikaku);
            break;
        case "仕入数量":
            if (aspit.isPc()) {
                $input = $targetRow.find(".shiire-amount input");
                $input.removeClass("display-none");
                $input.val(vDataForAddMeisaiRow.shiireAmount);
            } else {
                //スマホ・タブレット：ソフトウェアキーボード
                asInitializeSoftwareKeyboard_shiireAmount(rowIndex);
                $div = $targetRow.find(".shiire-amount div.software-keyboard-area");
                $targetRow.find(".shiire-amount div.software-keyboard-area").removeClass("display-none");
                $div.find("div").text(vDataForAddMeisaiRow.shiireAmount);
                $div.find("input").val(vDataForAddMeisaiRow.shiireAmount);
            }
            break;
        case "仕入単位":
            $targetRow.find(".shiire-unit-name").text(vDataForAddMeisaiRow.shiireUnitName);
            break;
        case "仕入単価":
            if (aspit.isPc()) {
                $input = $targetRow.find(".text-honbu-tanka input");
            } else {
                //スマホ・タブレット：ソフトウェアキーボード
                asInitializeSoftwareKeyboard_honbuTanka(rowIndex);
                $div = $targetRow.find(".text-honbu-tanka div.software-keyboard-area");
                $div.find("div").text(vDataForAddMeisaiRow.honbuTanka);
                $input = $div.find("input");
            }
            //・共通部分
            $targetRow.find(".label-honbu-tanka span").text(vDataForAddMeisaiRow.honbuTanka);
            $input.val(vDataForAddMeisaiRow.honbuTanka);
            $input.data("defaultValue", vDataForAddMeisaiRow.honbuTanka);
            $input.data("masterValue", vDataForAddMeisaiRow.honbuTanka);
            $input.data("soubahin", vDataForAddMeisaiRow.soubahinKubun);
            $input.data("shokuchi", vDataForAddMeisaiRow.shokuchiKubun);
            $input.data("taxRate", vDataForAddMeisaiRow.taxRateKubun);
            $input.data("tax", vDataForAddMeisaiRow.taxKubun);
            break;
        case "金額":
            $targetRow.find(".honbu-kingaku span").text(vDataForAddMeisaiRow.honbuKingaku);
            break;
        case "店舗単価":
            if (aspit.isPc()) {
                $input = $targetRow.find(".text-tenpo-tanka input");
            } else {
                //スマホ・タブレット：ソフトウェアキーボード
                asInitializeSoftwareKeyboard_tenpoTanka(rowIndex);
                $div = $targetRow.find(".text-tenpo-tanka div.software-keyboard-area");
                $div.find("div").text(vDataForAddMeisaiRow.tenpoTanka);
                $input = $div.find("input");
            }
            //・共通部分
            $targetRow.find(".label-tenpo-tanka span").text(vDataForAddMeisaiRow.tenpoTanka);
            $input.val(vDataForAddMeisaiRow.tenpoTanka);
            $input.data("defaultValue", vDataForAddMeisaiRow.tenpoTanka);
            $input.data("masterValue", vDataForAddMeisaiRow.tenpoTanka);
            $input.data("soubahin", vDataForAddMeisaiRow.soubahinKubun);
            $input.data("shokuchi", vDataForAddMeisaiRow.shokuchiKubun);
            $input.data("useVmTanka", vDataForAddMeisaiRow.useVmTanka);
            $input.data("upRate", vDataForAddMeisaiRow.upRate);
            $input.data("upKingaku", vDataForAddMeisaiRow.upKingaku);
            $input.data("hasuMethod", vDataForAddMeisaiRow.hasuMethod);
            $input.data("hasuDigit", vDataForAddMeisaiRow.hasuDigit);
            $input.data("tenpoBaikaForCalculate", vDataForAddMeisaiRow.tenpoBaikaForCalculate);
            $input.data("tenpoTankaKubunForCalculate", vDataForAddMeisaiRow.tenpoTankaKubunForCalculate);
            break;
        case "店舗金額":
            $targetRow.find(".tenpo-kingaku span").text(vDataForAddMeisaiRow.tenpoKingaku);
            break;
        case "入数":
            $targetRow.find(".irisu-amount").text(vDataForAddMeisaiRow.irisuAmount);
            break;
        case "発注数":
            $targetRow.find(".hacchu-amount").text(vDataForAddMeisaiRow.hacchuAmount);
            break;
        case "発注単位":
            $targetRow.find(".hacchu-unit-name").text(vDataForAddMeisaiRow.hacchuUnitName);
            break;
        case "税率区分":
            $targetRow.find(".tax-rate-name").text(vDataForAddMeisaiRow.taxKubun !== 2 && vDataForAddMeisaiRow.taxRateKubun === 0 ? "軽減" : "");
            break;
        case "食材コード":
            $targetRow.find(".shokuzai-code").text(vDataForAddMeisaiRow.kigyoShokuzaiCode);
            break;
        case "出荷明細備考":
            $targetRow.find(".remarks").text(vDataForAddMeisaiRow.remarks);
            break;
        case "実施日":
            //初期値を仕入日から取得
            $div = $targetRow.find(".conduct-date div");
            var xShiireDate = moment(aspit.getDateByPrefix("shiireDate"));
            $div.find("span").text(xShiireDate.format("MM/DD"));
            $div.find("input").val(xShiireDate.format("YYYY/MM/DD"));
            $div.removeClass("display-none");
            break;
        case "提供時間":
            $targetRow.find(".provide-time select").removeClass("display-none");
            break;
        case "食種":
            $targetRow.find(".food-type-name input").removeClass("display-none");
            break;
        case "料理名":
            $targetRow.find(".cooking-name input").removeClass("display-none");
            break;
    }
}

/**
 * 行削除ボタン押下時の処理。
 *
 * ・選択行を初期化して明細の最終行に移動させる。
 *
 * @param {object} $obj     押下ボタンjQueryオブジェクト
 */
function asOnClick_deleteRow($obj) {
    var rowIndex = $obj.data("rowIndex");
    var $targetRow = $("#denpyoMeisaiRow_" + rowIndex);
    if ($targetRow.data("addFlag")) {
        if (!confirm("明細行を削除します。よろしいですか？")) {
            return;
        }
    } else {
        //追加済みでない行は削除処理を実行しない。
        return;
    }

    //・選択行のコピー
    var $cloneRow = $targetRow.clone();
    //・選択行の削除
    $targetRow.remove();
    //・コピー行の初期化・追加
    $(".denpyo-meisai-row:last").after(as_resetTargetRow($cloneRow));
    //・食材追加ボタン表示
    $("#actionAddRow").removeClass("display-none");
    //伝票金額計算
    calculateKingakuAndTax();
    //<body>幅変更
    asChangeBodyWidth();
    //・入力チェック
    afValidateShiireDateSeisanShiireDate();
}

/**
 * 行削除押下時の選択行を初期化する処理。
 *
 * @param {object} $row 行（<tr>）のjQueryオブジェクト
 * @return {object} 初期化済（<tr>）のjQueryオブジェクト
 */
function as_resetTargetRow($row) {
    let $input;
    let $td;
    $row.data("addFlag", "").data("kigyoShokuzaiCode", "").data("soubahin", "").data("useStartDate", "").data("useEndDate", "9999/99/99").data("shokuchi", "");
    //食材名
    $td = $row.find(".shokuzai-name");
    $td.find("span").text("");
    $td.find("input.update-kigyo-shokuzai-code").val("");
    $td.find("input.update-kigyo-shokuzai-name").val("");
    if (aspit.isSmartphone()) {
        //隠れ項目を非表示にする
        $td.find("div.arrow-button").removeClass("arrow-down").addClass("arrow-right");
        $td.parents("table").find(".criteria-cell-label-search").parent("tr").addClass("display-none");
    }
    //規格
    $row.find(".kikaku").text("");
    //仕入数量
    if (aspit.isPc()) {
        $row.find(".shiire-amount input").addClass("display-none").val("");
    } else {
        $div = $row.find(".shiire-amount div.software-keyboard-area");
        $div.addClass("display-none");
        $div.find("div").text("");
        $div.find("input").val("");
    }
    //仕入単位
    $row.find(".shiire-unit-name").text("");
    //仕入単価
    if (aspit.isPc()) {
        $input = $row.find(".text-honbu-tanka input");
    } else {
        $div = $row.find(".text-honbu-tanka div.software-keyboard-area");
        $div.addClass("display-none");
        $div.find("div").text("");
        $input = $div.find("input");
    }
    //・共通部分
    $row.find(".label-honbu-tanka span").text("");
    $row.find(".invoice-honbu-tanka span").text("");
    $row.find(".text-honbu-tanka").addClass("display-none");
    $input.val("");
    $input.data("defaultValue", "");
    $input.data("masterValue", "");
    $input.data("soubahin", "");
    $input.data("shokuchi", "");
    $input.data("taxRate", "");
    $input.data("tax", "");
    //金額
    $row.find(".honbu-kingaku span").text("");
    //店舗単価
    if (aspit.isPc()) {
        $input = $row.find(".text-tenpo-tanka input");
    } else {
        $div = $row.find(".text-tenpo-tanka div.software-keyboard-area");
        $div.addClass("display-none");
        $div.find("div").text("");
        $input = $div.find("input");
    }
    //・共通部分
    $row.find(".label-tenpo-tanka span").text("");
    $row.find(".invoice-tenpo-tanka span").text("");
    $row.find(".text-tenpo-tanka").addClass("display-none");
    $input.val("");
    $input.data("defaultValue", "");
    $input.data("masterValue", "");
    $input.data("soubahin", "");
    $input.data("shokuchi", "");
    $input.data("useVmTanka", "");
    $input.data("upRate", "");
    $input.data("upKingaku", "");
    $input.data("hasuMethod", "");
    $input.data("hasuDigit", "");
    $input.data("tenpoBaikaForCalculate", "");
    $input.data("tenpoTankaKubunForCalculate", "");
    //店舗金額
    $row.find(".tenpo-kingaku span").text("");
    //入数
    $row.find(".irisu-amount").text("");
    //発注数
    $row.find(".hacchu-amount").text("");
    //発注単位
    $row.find(".hacchu-unit-name").text("");
    //税率区分
    $row.find(".tax-rate-name").text("");
    //食材ｺｰﾄﾞ
    $row.find(".shokuzai-code").text("");
    //備考
    $row.find(".remarks").text("");
    //実施日
    var $div = $row.find(".conduct-date div");
    $div.addClass("display-none");
    $div.find("span").text("");
    $div.find("input").val("");
    //提供時間
    $row.find(".provide-time select").addClass("display-none").val("0");
    //食種
    $row.find(".food-type-name input").addClass("display-none").val("");
    //料理名
    $row.find(".cooking-name input").addClass("display-none").val("");

    return $row;
}

//endregion

//region update用の関数（確定処理）
/**
 * 確定コマンドボタン押下時処理。
 */
function asOnClick_update() {
    asHideMainMessage();
    asHideInfoMessage();

    //入力チェック
    if (!afValidate_update()) {
        return;
    }

    //更新確認
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }

    //一番上にスクロールさせる
    aspit.scrollTop();

    var xShiireDate = (!IS_MODIFY ? aspit.getDateByPrefix("shiireDate") : $("#shiireDate").val());
    if (xShiireDate !== aspit.getDateByPrefix("seisanShiireDate")) {
        if (!confirm("精算仕入日と仕入日が異なります。よろしいですか？")) {
            return;
        }
    }
    var $oldTaxRateFlag = $("#oldTaxRateFlag");
    if (DENPYO_KUBUN === 0 && $oldTaxRateFlag.prop("checked")) {
        //日付は、[M_ｺﾝﾄﾛｰﾙ].[新消費税開始日]の前日
        if (!confirm($oldTaxRateFlag.data("newTaxStartDatePrevDay") + "以前の消費税率を適用します。よろしいですか？")) {
            return;
        }
    }
    isModified_dataForm = false;

    //更新実行
    as_update(aspit.getFormData(dataForm, null, null));
}

/**
 * 更新対象データを検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_update() {
    var $obj;
    var xKingaku;
    //---------------------------------------------------
    // ヘッダー部
    //---------------------------------------------------
    if (!IS_MODIFY) {
        $obj = $("#tenpo");
        if ($obj.is("select")) {
            //・店舗名：必須チェック
            if (!aspit.validateSelected($obj, "店舗名")) {
                return false;
            }
        }
        //・部門名：必須チェック
        $obj = $("#bumon");
        if ($obj.find("option.data").length > 0) {
            if (!aspit.validateSelected($obj, "部門名")) {
                return false;
            }
        }
        //・仕入先名：必須チェック
        $obj = $("#shiiresaki");
        if (!aspit.validateSelected($obj, "仕入先名")) {
            return false;
        }
    }
    //・科目名：必須チェック
    $obj = $("#kamoku");
    if ($obj.is("select")) {
        if (!aspit.validateSelected($obj, "科目名")) {
            return false;
        }
    }

    if (!IS_MODIFY) {
        //・元伝票番号：数値チェック
        $obj = $("#motoDenpyoNo");
        if (!aspit.validateNumericCode1($obj, "元伝票番号", 8)) {
            return false;
        }

        //・仕入日：日付妥当性チェック
        if (!aspit.validateDateByPrefix("shiireDate", "仕入日", true, false)) {
            return false;
        }
    }

    //・精算仕入日：日付妥当性チェック
    if (!aspit.validateDateByPrefix("seisanShiireDate", "精算仕入日", true, false)) {
        return false;
    }

    //-【使用日】-----------------------------------------
    if (USEFUL_DATE_USE_KUBUN !== 0) {
        var xIsRequired = (USEFUL_DATE_USE_KUBUN === 2);
        if (!aspit.validateDateByPrefix("usefulDate", "使用日", xIsRequired, false)) {
            return false;
        }
        //仕入日以降の設定かチェック
        var xShiireDate = moment(!IS_MODIFY ? aspit.getDateByPrefix("shiireDate") : $("#shiireDate").val());
        var xUsefulDate = moment(aspit.getDateByPrefix("usefulDate"));
        if (xUsefulDate.isBefore(xShiireDate, "day")) {
            alert("使用日には仕入日以降を設定してください。");
            aspit.setFocus($("#usefulDate_Y"));
            return false;
        }
    }

    //・ヘッダ備考：最大長チェック（100）
    if (!$("#denpyoHeader3Table").hasClass("display-none")) {
        var $headerRemarks = $("#header_remarks");
        if (!aspit.validateMaxLength($headerRemarks, "備考", 100)) {
            return false;
        }
    }

    //・伝票合計金額(税込)：範囲チェック
    xKingaku = $("#kingakuIncludeTax").text();
    if (!afValidateRangeKingaku(xKingaku, true)) {
        return false;
    }

    //・店舗伝票合計金額(税込)：範囲チェック
    xKingaku = $("#tenpoKingakuIncludeTax").text();
    if (!afValidateRangeKingaku(xKingaku, false)) {
        return false;
    }

    //---------------------------------------------------
    // 明細部
    //---------------------------------------------------
    var data;
    var xValue;
    var xTemp;
    var minValue;

    var xExistFlag = false;
    var xIsNotAllZero = false;

    var $rows = $(".denpyo-meisai-row");
    var rowCount = $rows.length;
    for (var xIdx = 0; xIdx < rowCount; xIdx++) {
        var $row = $rows.eq(xIdx);              //仕入伝票情報

        if ($row.data("addFlag")) {
            xExistFlag = true;

            //仕入数量：数値チェック(整数7桁,小数3桁)
            $obj = $row.find(".shiire-amount input");
            if (!aspit.validateNotEmpty($obj, "仕入数量")) {
                return false;
            }

            //カンマを除去して数値チェック
            xValue = $obj.val();
            xTemp = aspit.removeComma(xValue);
            $obj.val(xTemp);
            if (!aspit.validateNumeric($obj, "仕入数量", 7, 3)) {
                return false;
            }
            $obj.val(aspit.numberFormat($obj.val(), 3));

            //--(返品伝票時)
            if (DENPYO_KUBUN === 1) {
                //マイナスチェック
                if ($obj.val().charAt(0) === "-") {
                    alert("返品伝票登録時、数量の－（マイナス）入力は不可です。");
                    aspit.setFocus($obj);
                    return false;
                }
            }

            //--(ALL0は登録不可)
            if (!IS_MODIFY) {
                xValue = +aspit.removeComma($obj.val());
                if (xValue !== 0) {
                    xIsNotAllZero = true;
                }
            } else {
                //訂正時は、ALL0で修正可能
                xIsNotAllZero = true;
            }

            //仕入単価：必須チェック・数値チェック(整数7桁,小数2桁)
            $obj = $row.find(".honbu-tanka input");
            if (!$obj.parent().hasClass("display-none")) {
                if (!aspit.validateNotEmpty($obj, "仕入単価")) {
                    return false;
                }
                data = $obj.data();
                minValue = (data.soubahin ? 0 : 0.01);

                //カンマを除去して数値チェック
                xValue = $obj.val();
                xTemp = aspit.removeComma(xValue);
                $obj.val(xTemp);
                if (!aspit.validateNumeric($obj, "仕入単価", 7, 2, minValue)) {
                    $obj.val(xValue);
                    return false;
                }

                $obj.val(aspit.numberFormat($obj.val(), 2));
            }

            //金額：範囲チェック
            $obj = $row.find("td.honbu-kingaku span");
            xKingaku = $obj.text();
            if (!afValidateRangeKingaku(xKingaku, true)) {
                return false;
            }
            $obj.text(aspit.numberFormat(xKingaku, 0));

            if (isShowTenpoColumn) {
                //店舗単価：数値チェック(整数7桁,小数2桁)
                $obj = $row.find(".tenpo-tanka input");
                if (!$obj.parent().hasClass("display-none")) {
                    var xName = (!isTenpo ? "店舗単価" : "仕入単価");
                    if (!aspit.validateNotEmpty($obj, xName)) {
                        return false;
                    }
                    data = $obj.data();
                    minValue = (data.soubahin ? 0 : 0.01);

                    //カンマを除去して数値チェック
                    xValue = $obj.val();
                    xTemp = aspit.removeComma(xValue);
                    $obj.val(xTemp);
                    if (!aspit.validateNumeric($obj, xName, 7, 2, minValue)) {
                        $obj.val(xValue);
                        return false;
                    }

                    $obj.val(aspit.numberFormat($obj.val(), 2));
                }

                //店舗金額：範囲チェック
                $obj = $row.find("td.tenpo-kingaku span");
                xKingaku = $obj.text();
                if (!afValidateRangeKingaku(xKingaku, false)) {
                    return false;
                }
                $obj.text(aspit.numberFormat(xKingaku, 0));
            }

            if (!aspit.isSmartphone() && !IS_MODIFY) {
                if (IS_SOFT_MERIT_USEFUL) {
                    //食種：最大長チェック(最大30桁)
                    $obj = $row.find(".food-type-name input");
                    if (!aspit.validateMaxLength($obj, "食種", 30)) {
                        return false;
                    }
                    //料理名：最大長チェック(最大60桁)
                    $obj = $row.find(".cooking-name input");
                    if (!aspit.validateMaxLength($obj, "料理名", 60)) {
                        return false;
                    }
                }
            }
        }
    }
    if (!xExistFlag) {
        alert("明細を入力してください。");
        return false;
    }
    if (!xIsNotAllZero) {
        alert("仕入数量が0以外の明細を入力してください。");
        return false;
    }
    return true;
}

/**
 * 金額の許容範囲チェック処理。
 *
 * @param {number} vKingaku 金額
 * @param {bool} vIsHonbuSum 本部合計である場合true
 */
function afValidateRangeKingaku(vKingaku, vIsHonbuSum) {
    var xKingaku = aspit.removeComma(vKingaku) - 0;
    if ((xKingaku > 99999999) || (xKingaku < -99999999)) {
        alert(getAspitMessage(CODE_MEISAI_KINGAKU_LIMIT_OVER) + (vIsHonbuSum && isTenpo ? "\n食材の単価設定を確認してください。" : ""));
        return false;
    }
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
    //メッセージの非表示
    asHideHeaderMessage();
    asHideMainMessage();
    asHideInfoMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_update"
        , url: URL_UPDATE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultType
             * @property {string} resultMessage
             * @property {string} updatedInfoMessage
             * @property {number} denpyoNo
             */
            var xResultType = json.resultType;
            switch (xResultType) {
                case "back":
                    //----------------------------------------------
                    // 入力データ次第で再度、更新処理が可能なエラー
                    //----------------------------------------------
                    //ヘッダ部にメッセージ表示
                    asShowHeaderMessage(json.resultMessage);
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    break;
                case "error":
                    //----------------------------------------------
                    // 再更新が不可能なエラー
                    //----------------------------------------------
                    as_update_showMessage(json.resultMessage);
                    if (json.updatedInfoMessage) {
                        asShowInfoMessage(json.updatedInfoMessage);
                    }
                    break;
                case "success":
                    //----------------------------------------------
                    // 正常終了
                    //----------------------------------------------
                    //更新後用遷移ボタン表示
                    $("#continueButtonContainer").removeClass("display-none");

                    //修正・帳票出力を行う場合のために伝票番号のセット
                    $("#denpyoNo").val(json.denpyoNo);
                    gotoTsf050Form.denpyoNo.value = json.denpyoNo;

                    //未検品一覧をリロード（表示ページ維持）
                    if (REQUEST_MODE === 1) { //未検品一覧から伝票訂正の遷移
                        if (parent.opener) {
                            if (!aspit.isSmartphone()) {
                                parent.opener.meisaiForm.createDateTime.value = "";
                                parent.opener.asStartPagination_loadMeisai(parent.opener.meisaiForm.page, "page");
                            } else {
                                parent.opener.asOnClick_loadMeisai();
                            }
                        }
                    }

                    //メッセージ表示
                    as_update_showMessage(json.resultMessage);
                    asShowInfoMessage(json.updatedInfoMessage);
                    break;
                default:
                    as_update_showMessage(getAspitMessage(CODE_DB_ERROR));
                    break;
            }
        }
        , error: function () { // Ajaxエラー時処理
            as_update_showMessage(getAspitMessage(CODE_DB_ERROR));
        }
    });
}

/**
 * 更新処理後のメッセージ表示処理。
 *
 * @param {string} vMessage 指定メッセージ
 */
function as_update_showMessage(vMessage) {
    //コマンドリスト非表示化
    $("#commandGotoTsf040,#commandGotoTsf050_DifferDenpyo, #commandGotoTsf050_HenpinDenpyo, #commandGotoTsf050_ShiireDenpyo, #commandUpdate").remove();
    //メッセージ表示
    asShowMainMessage(vMessage);
    //検索条件入力部非表示化
    asToggleSearchBlock(false);
    //<body>幅を元に戻す
    $("body").width("100%");
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

//endregion

//region 画面遷移用関数群
/**
 * 仕入伝票登録、差分・返品伝票登録ボタン押下時処理
 *
 * @param {number} vDenpyoKubun 伝票区分
 */
function asOnClick_commandGotoTsf050(vDenpyoKubun) {
    if (afConfirmForPageClosing()) {
        gotoTsf050(vDenpyoKubun);
    }
}

/**
 * Tsf050に遷移する処理。
 *
 * @param {number} vDenpyoKubun 伝票区分
 */
function gotoTsf050(vDenpyoKubun) {
    gotoTsf050Form.reset();
    //次画面に渡す引継値を制御
    switch (REQUEST_MODE) {
        case 0:
            //●仕入伝票一覧から伝票訂正 -> 差分・返品伝票登録押下
            gotoTsf050Form.requestMode.value = "4";
            break;
        case 1:
            //●未検品一覧から伝票訂正 -> 差分・返品伝票登録押下
            gotoTsf050Form.requestMode.value = "2";
            break;
        case 3:
            //●新規伝票登録：選択値を引き継ぐ
            //・店舗名、部門名、仕入先名、科目名、仕入日、精算仕入日、使用日
            gotoTsf050Form.tenpoCode.value = $("#tenpo").val();
            gotoTsf050Form.bumonCode.value = $("#bumon").val();
            gotoTsf050Form.shiiresakiCode.value = $("#shiiresaki").val();
            gotoTsf050Form.kamokuCode.value = $("#kamoku").val();
            gotoTsf050Form.shiireDate.value = aspit.getDateByPrefix("shiireDate");
            gotoTsf050Form.seisanShiireDate.value = aspit.getDateByPrefix("seisanShiireDate");
            gotoTsf050Form.usefulDate.value = aspit.getDateByPrefix("usefulDate");
            break;
        default:
            //本来ここには来ない
            break;
    }
    gotoTsf050Form.denpyoKubun.value = vDenpyoKubun;
    gotoTsf050Form.submit();
}

/**
 * 更新後の遷移ボタン押下時処理
 *
 * @param {number} vIsModify 修正を行うの場合true
 */
function gotoTsf050_afterUpdated(vIsModify) {
    gotoTsf050Form.reset();
    if (!vIsModify) {
        //続けて新規伝票登録を行う
        //・セレクトボックス：仕入日、精算仕入日、使用日、店舗名、部門名、仕入先名、科目名
        gotoTsf050Form.shiireDate.value = (!IS_MODIFY ? aspit.getDateByPrefix("shiireDate") : $("#shiireDate").val());
        gotoTsf050Form.seisanShiireDate.value = aspit.getDateByPrefix("seisanShiireDate");
        gotoTsf050Form.usefulDate.value = aspit.getDateByPrefix("usefulDate");
        gotoTsf050Form.tenpoCode.value = $("#tenpo").val();
        gotoTsf050Form.bumonCode.value = $("#bumon").val();
        gotoTsf050Form.shiiresakiCode.value = $("#shiiresaki").val();
        gotoTsf050Form.kamokuCode.value = $("#kamoku").val();
        gotoTsf050Form.requestMode.value = "3";
        gotoTsf050Form.denpyoNo.value = "0";
        gotoTsf050Form.paymentKubun.value = $("#paymentKubun").val();
        gotoTsf050Form.oldTaxRateFlag.value = $("#oldTaxRateFlag").prop("checked") ? "1" : "0";
    } else {
        // 修正を行う
        gotoTsf050Form.requestMode.value = "0";  //検品したので、仕入伝票から参照できるようにする。
    }
    gotoTsf050Form.denpyoKubun.value = DENPYO_KUBUN;
    gotoTsf050Form.kigyoCode.value = KIGYO_CODE;
    gotoTsf050Form.isShiireNew.value = "0";
    gotoTsf050Form.submit();
}

/**
 * 食材設定状況確認（tmfk20）をポップアップ起動する処理。
 *
 */
function openWindowTmfk20() {
    if (windowTmfk20 != null && !windowTmfk20.closed) {
        windowTmfk20.close();
    }

    windowTmfk20 = aspit.openWindow(URL_BLANK, "windowTmfk20", 900, 600);
    openTmfk20Form.submit();
}

//endregion

//region その他の関数群
/**
 * 「納品明細書を出力する」ボタン押下時処理
 */
function asOnClickPreviewPdf() {
    //処理待ち画像表示
    aspit.openLoadingWait();

    var xMergeData = [
        {"name": "kigyoCode", "value": $("#kigyoCode").val()},
        {"name": "tenpoCode", "value": $("#tenpo").val()},
        {"name": "shiiresakiCode", "value": $("#shiiresaki").val()},
        {"name": "denpyoNo", "value": $("#denpyoNo").val()},
        {"name": "seisanShiireDate", "value": aspit.getDateByPrefix("seisanShiireDate")}
    ];
    var xData = aspit.getFormData(null, xMergeData, null);
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asOnClickPreviewPdf"
        , url: URL_PREVIEW
        , data: xData
        , success: function (jsonOfPdf) { // 正常系処理
            /**
             * @typedef {Object} jsonOfPdf
             * @property {number} resultCode
             * @property {string} resultMessage
             * @property {number} batchId
             * @property {string} fileName
             * @property {string} createDateTime
             */
            if (jsonOfPdf.resultCode === CODE_SUCCESSFUL) {
                var xWaitData = aspit.getFormData(null, [
                    {"name": "batchId", "value": jsonOfPdf.batchId},
                    {"name": "fileName", "value": jsonOfPdf.fileName},
                    {"name": "shoriId", "value": jsonOfPdf.shoriId},
                    {"name": "createDateTime", "value": jsonOfPdf.createDateTime}
                ], null);
                var xParameterMap = {
                    name: "asWaitPreviewPdf"
                    , url: URL_WAIT_PDF
                    , interval: 5000
                    , data: xWaitData
                    , success: function (json) {
                        aspit.showPdfByPreviewLog(json.shoriId, "納品明細書", undefined, undefined, undefined, false);
                        //処理待ち画像非表示化
                        aspit.closeLoadingWait();
                    }
                    , error: function (jsonOfPdf) {
                        asShowMainMessage(jsonOfPdf.resultMessage);
                        //処理待ち画像非表示化
                        aspit.closeLoadingWait();
                    }
                };
                aspit.waitProcessing(xParameterMap);
            } else {
                asShowMainMessage(jsonOfPdf.resultMessage);
                aspit.closeLoadingWait();
            }
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_COMMAND_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion
