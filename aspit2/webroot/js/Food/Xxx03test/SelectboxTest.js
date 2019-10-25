/*以下、グローバル変数定義 */
/*global searchOriginal_criteriaForm: false */
/*global isShiiresaki: false */
/*global URL_LOAD_LAYER_ORIGINAL: false */
/*global URL_LOAD_LAYER_ORIGINAL_MEISAI: false */
/*global WORK_TENPO_CODE: false */

/**
 * 「セレクトボックス・検索レイヤのテスト」画面用JavaScriptファイル
 *
 * @version {History}
 */

//セレクトボックス用のDeferredインタフェース
var dfd_kigyo;
var dfd_chiku;
var dfd_gyotai;
var dfd_tenpo;
var dfd_bumon;
var dfd_busho;
var dfd_kanriKubun0;
var dfd_kanriKubun1;
var dfd_kanriKubun2;
var dfd_kanriKubun3;
var dfd_shiiresaki;
var dfd_daibunrui;
var dfd_chubunrui;
var dfd_shiiresakiDeliveryPattern;
var dfd_shiiresakiAndDeliveryBumon;
var dfd_hacchuBunrui;
var dfd_deliveryPattern;
var dfd_eigyosho;
var dfd_deliveryRouteGroup;
var dfd_deliveryRoute;
var dfd_shiwakeGroup;
var dfd_location;
var dfd_kamoku;
var dfd_shokuzaiShoninRoute;
var dfd_shonintanto;

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version {History}
 */
function afOnloadOnce() { // jshint ignore:line

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button", function () {
        $(".text-button, .image-button").prop("disabled", true);
        switch (this.id) {
            case "commandInitializeSelectbox":
                //セレクトボックス初期化（コマンドリスト）
                asInitializeSelectbox();
                break;
            case "commandReset":
                asResetSelectbox();
                break;
            case "searchOriginal_actionClearCriteria":
                //クリアボタン（オリジナルの検索レイヤ）
                searchOriginal_criteriaForm.reset();
                break;
            case "searchOriginal_actionSearch":
                //検索ボタン（オリジナルの検索レイヤ）
                asOnClickSearchOriginal();
                break;
            case "searchOriginal_meisai_first":
                //先頭ページ（オリジナルの検索レイヤ）
                asSearchOriginalMeisai(aspit.getFormData(searchOriginal_criteriaForm, null, "first"));
                break;
            case "searchShiiresaki_meisai_prev":
                //前ページ（オリジナルの検索レイヤ）
                asSearchOriginalMeisai(aspit.getFormData(searchOriginal_criteriaForm, null, "prev"));
                break;
            case "searchShiiresaki_meisai_next":
                //次ページ（オリジナルの検索レイヤ）
                asSearchOriginalMeisai(aspit.getFormData(searchOriginal_criteriaForm, null, "next"));
                break;
            case "searchShiiresaki_meisai_last":
                //最終ページ（オリジナルの検索レイヤ）
                asSearchOriginalMeisai(aspit.getFormData(searchOriginal_criteriaForm, null, "last"));
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     * セレクトボックス連動設定
     * 検索レイヤ表示用
     *
     * ★ふつうは直接記述するところだが、テスト用であまりにも多いので関数化する。
     */
    if (isShiiresaki) {
        afOnloadOnce_Shiiresaki();
    } else {
        afOnloadOnce_Kigyo();
    }

    /*--------------------
     * 未チェックの要素はdisabledにする
     */
    $("input.use-check").change(function () {
        $(this.dataset.selector).prop("disabled", !$(this).prop("checked"));
    });

    return true;
}

/**
 * afOnloadOnce() の処理のうち、以下の３つ（企業ログオン用）
 *
 * ・セレクトボックスDeferredインタフェース作成
 * ・セレクトボックス連動設定
 * ・検索レイヤ表示用
 */
function afOnloadOnce_Kigyo() {
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    var $kigyo = $("#kigyo");
    var $tenpo = $("#tenpo");
    var $shiiresakiAndDeliveryBumon = $("#shiiresakiAndDeliveryBumon");
    var $deliveryPattern = $("#deliveryPattern");
    var kigyoCriteriaFactory;
    //企業セレクト用
    if ($kigyo.length) {
        kigyoCriteriaFactory = function () {
            return {};
        };
        dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, null, false);
    } else {
        dfd_kigyo = aspit.createDummyDeferred();
    }
    //地区セレクト用
    var chikuCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        return {
            "kigyoCode": kigyoCode
        };
    };
    dfd_chiku = aspit.createSelectboxDeferred("chiku", "#chiku", "pkey", "name", chikuCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての地区"
    }]);
    //業態セレクト用
    var gyotaiCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        return {
            "kigyoCode": kigyoCode
        };
    };
    dfd_gyotai = aspit.createSelectboxDeferred("gyotai", "#gyotai", "pkey", "name", gyotaiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての業態"
    }]);
    //店舗セレクト用
    var tenpoCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        return {
            "kigyoCode": kigyoCode
        };
    };
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての店舗"
    }]);
    //部署セレクト用
    var bushoCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        var tenpoPKey = $tenpo.val();
        if (tenpoPKey) {
            tenpoPKey = tenpoPKey.join(",");
        } else {
            tenpoPKey = "";
        }
        return {
            "kigyoCode": kigyoCode,
            "tenpoPKey": tenpoPKey
        };
    };
    dfd_busho = aspit.createSelectboxDeferred("busho", "#busho", "pkey", "name", bushoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての部署"
    }]);
    //管理区分セレクト用
    var kanriKubunCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        return {"kigyoCode": kigyoCode};
    };
    var xKanriKubunPreData = [{
        value: "0",
        text: "全ての管理区分"
    }];
    dfd_kanriKubun0 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun0", "code", "name", kanriKubunCriteriaFactory, "0", false, xKanriKubunPreData);
    dfd_kanriKubun1 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun1", "code", "name", kanriKubunCriteriaFactory, "0", false, xKanriKubunPreData);
    dfd_kanriKubun2 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun2", "code", "name", kanriKubunCriteriaFactory, "0", false, xKanriKubunPreData);
    dfd_kanriKubun3 = aspit.createSelectboxDeferred("kanriKubun", "#kanriKubun3", "code", "name", kanriKubunCriteriaFactory, "0", false, xKanriKubunPreData);
    //仕入先セレクト用
    var shiiresakiCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        //店舗CDは下四桁
        var tenpoCode = ($tenpo.val() - 0) % 10000;
        return {
            "kigyoCode": kigyoCode,
            "tenpoCode": tenpoCode
        };
    };
    dfd_shiiresaki = aspit.createSelectboxDeferred("shiiresaki", "#shiiresaki", "code", "name", shiiresakiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての仕入先"
    }]);

    //大分類セレクト用
    var daibunruiCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        return {
            "kigyoCode": kigyoCode
        };
    };
    dfd_daibunrui = aspit.createSelectboxDeferred("daibunrui", "#daibunrui", "pkey", "name", daibunruiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての大分類"
    }]);

    //中分類セレクト用
    var chubunruiCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        //大分類CDは下四桁
        var daibunruiCode = ($daibunrui.val() - 0) % 10000;
        return {
            "kigyoCode": kigyoCode,
            "daibunruiCode": daibunruiCode
        };
    };
    dfd_chubunrui = aspit.createSelectboxDeferred("chubunrui", "#chubunrui", "pkey", "name", chubunruiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての中分類"
    }]);

    //仕入先＋配送部門セレクト用
    if ($shiiresakiAndDeliveryBumon.length) {
        var shiiresakiAndDeliveryBumonCriteriaFactory = function () {
            return {
                "tenpoCode": WORK_TENPO_CODE,
                "deliveryType": 9,
                "codeFrom": 0,
                "codeTo": 99999999,
                "name": "",
                "shiiresakiGroup": 0,
                "createDateTimeOfThf100": ""

            };
        };
        dfd_shiiresakiAndDeliveryBumon = aspit.createSelectboxDeferred("shiiresakiAndDeliveryBumon", "#shiiresakiAndDeliveryBumon", "value", "name", shiiresakiAndDeliveryBumonCriteriaFactory, "0", false, [{
            value: "0",
            text: "全ての仕入先＋配送部門"
        }]);
    } else {
        dfd_shiiresakiAndDeliveryBumon = aspit.createDummyDeferred();
    }

    //発注分類セレクト用
    var $hacchuBunrui = $("#hacchuBunrui");
    if ($hacchuBunrui.length) {
        var hacchuBunruiCriteriaFactory = function () {
            var beforeValue = $hacchuBunrui.val();
            return {
                "outputType": "0",
                "contentNoSelect": "1",
                "contentRegistered": "1",
                "contentUnregistered": "1",
                "contentPerShiiresaki": "0",
                "contentPerBumon": "0",
                "defaultValue": "",
                "beforeValue": beforeValue,
                "defaultSavedValue": "",
                "tenpoCode": WORK_TENPO_CODE,
                "bumonCode": "0",
                "shiiresakiCode": 0,
                "deliveryType": 9

            };
        };
        dfd_hacchuBunrui = aspit.createSelectboxDeferred("hacchuBunrui", "#hacchuBunrui", "value", "name", hacchuBunruiCriteriaFactory, "0", true);
    } else {
        dfd_hacchuBunrui = aspit.createDummyDeferred();
    }

    //配送パターンセレクト用
    if ($deliveryPattern.length) {
        var deliveryPatternCriteriaFactory = function () {
            var shiiresakiAndDeliveryBumon = $shiiresakiAndDeliveryBumon.val();
            var deliveryType, shiiresakiCode, deliveryBumonCode, fixOnly;
            switch (shiiresakiAndDeliveryBumon.substr(0, 1)) {
                case "1":
                    deliveryType = 1;
                    shiiresakiCode = shiiresakiAndDeliveryBumon.substr(1) - 0;
                    deliveryBumonCode = 0;
                    fixOnly = false;
                    break;
                case "2":
                    deliveryType = 2;
                    shiiresakiCode = 0;
                    deliveryBumonCode = shiiresakiAndDeliveryBumon.substr(1) - 0;
                    fixOnly = false;
                    break;
                default:
                    deliveryType = 9;
                    shiiresakiCode = 0;
                    deliveryBumonCode = 0;
                    fixOnly = true;
                    break;
            }
            return {
                "tenpoCode": WORK_TENPO_CODE,
                "deliveryType": deliveryType,
                "shiiresakiCode": shiiresakiCode,
                "deliveryBumonCode": deliveryBumonCode,
                "hacchuSouteiDate": "",
                "createDateTimeOfThf100": "",
                "fixOnly": fixOnly
            };
        };
        dfd_deliveryPattern = aspit.createSelectboxDeferred("deliveryPattern", "#deliveryPattern", "code", "name", deliveryPatternCriteriaFactory, "", false, [{
            value: "",
            text: "全ての配送パターン"
        }]);
    } else {
        dfd_deliveryPattern = aspit.createDummyDeferred();
    }

    //食材承認ルートセレクト用
    if (FC_MODE === 3) {
        dfd_shokuzaiShoninRoute = aspit.createDummyDeferred();
    } else {
        var shokuzaiShoninRouteFactory = function () {
            var kigyoCode = 0;
            if ($kigyo.length) {
                kigyoCode = $kigyo.val();
            }
            return {
                "kigyoCode": kigyoCode,
                "masterDefault": "pkey"
            };

        };
        dfd_shokuzaiShoninRoute = aspit.createSelectboxDeferred("shokuzaiShoninRoute", "#shokuzaiShoninRoute", "pkey", "name", shokuzaiShoninRouteFactory, "", false, [{
            value: "0",
            text: "全ての承認ルート"
        }]);
    }

    //食材承認担当セレクト用
    var shonintantoFactory = function () {
        var kigyoCode = $kigyo.val();
        return {
            "kigyoCode": kigyoCode
        };
    };
    dfd_shonintanto = aspit.createSelectboxDeferred("shonintanto", "#shonintanto", "pkey", "name", shonintantoFactory, "", false, [{
        value: "0",
        text: "全ての食材承認担当"
    }]);

    //科目セレクト用
    var kamokuCriteriaFactory = function () {
        var kigyoCode = $kigyo.val();
        return {
            "kigyoCode": kigyoCode,
            "summaryKubun": "9",     // 集計区分：全て
            "costKubun": "9",        // 経費区分：全て
            "displayGyomuKubun": "9" // 表示業務区分：全て
        };
    };
    dfd_kamoku = aspit.createSelectboxDeferred("kamoku", "#kamoku", "pkey", "name", kamokuCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての科目"
    }]);


    /*--------------------
     * セレクトボックス連動設定
     */
    if ($kigyo.length) {
        //企業セレクトの変更イベント
        $(document).on("change", "#kigyo", function () {
            //disabled制御があるので、初期化前にDefferedをラップ
            //（※通常はやらない）
            var xDfd_Dummy = aspit.createDummyDeferred();
            var xDfd_chiku = function () {
                if ($("#chiku:enabled").length) {
                    return dfd_chiku();
                } else {
                    return xDfd_Dummy();
                }
            };
            var xDfd_gyotai = function () {
                if ($("#gyotai:enabled").length) {
                    return dfd_gyotai();
                } else {
                    return xDfd_Dummy();
                }
            };
            var xDfd_tenpo = function () {
                if ($("#tenpo:enabled").length) {
                    return dfd_tenpo();
                } else {
                    return xDfd_Dummy();
                }
            };
            var xDfd_daibunrui = function () {
                if ($("#daibunrui:enabled").length) {
                    return dfd_daibunrui();
                } else {
                    return xDfd_Dummy();
                }
            };
            var xDfd_chubunrui = function () {
                if ($("#chubunrui:enabled").length) {
                    return dfd_chubunrui();
                } else {
                    return xDfd_Dummy();
                }
            };
            var xDfd_kanriKubun0 = function () {
                if ($("#kanriKubun0:enabled").length) {
                    return dfd_kanriKubun0();
                } else {
                    return xDfd_Dummy();
                }
            };
            var xDfd_kanriKubun1 = function () {
                if ($("#kanriKubun1:enabled").length) {
                    return dfd_kanriKubun1();
                } else {
                    return xDfd_Dummy();
                }
            };
            var xDfd_kanriKubun2 = function () {
                if ($("#kanriKubun2:enabled").length) {
                    return dfd_kanriKubun2();
                } else {
                    return xDfd_Dummy();
                }
            };
            var xDfd_kanriKubun3 = function () {
                if ($("#kanriKubun3:enabled").length) {
                    return dfd_kanriKubun3();
                } else {
                    return xDfd_Dummy();
                }
            };
            var xDfd_shokuzaiShoninRoute = function () {
                if ($("#shokuzaiShoninRoute:enabled").length) {
                    return dfd_shokuzaiShoninRoute();
                } else {
                    return xDfd_Dummy();
                }
            };
            var xDfd_shonintanto = function () {
                if ($("#shonintanto:enabled").length) {
                    return dfd_shonintanto();
                } else {
                    return xDfd_Dummy();
                }
            };
            var xDfd_kamoku = function () {
                if ($("#kamoku:enabled").length) {
                    return dfd_kamoku();
                } else {
                    return xDfd_Dummy();
                }
            };

            xDfd_chiku();
            xDfd_gyotai();
            return jQuery.when(xDfd_tenpo().then(function () {
                    $tenpo.change();
                })
                , xDfd_daibunrui().then(xDfd_chubunrui)
                , xDfd_kanriKubun0()
                , xDfd_kanriKubun1()
                , xDfd_kanriKubun2()
                , xDfd_kanriKubun3()
                , xDfd_shokuzaiShoninRoute()
                , xDfd_shonintanto()
                , xDfd_kamoku()
            );
        });
    }
    //店舗セレクトの変更イベント
    $(document).on("change", "#tenpo", function () {
        if ($("#shiiresaki:enabled").length) {
            dfd_shiiresaki();
        }
        if ($("#busho:enabled").length) {
            dfd_busho();
        }
    });
    if ($shiiresakiAndDeliveryBumon.length) {
        //仕入先＋配送部門セレクトの変更イベント
        if ($("#deliveryPattern:enabled").length) {
            $(document).on("change", "#shiiresakiAndDeliveryBumon", function () {
                return dfd_deliveryPattern();
            });
        }
    }

    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.addSearchLayer("tenpo", "#tenpoSearchContainer", 1, "#tenpo", "pkey", "name", tenpoCriteriaFactory);
    aspit.addSearchLayer("shiiresaki", "#shiiresakiSearchContainer", 1, "#shiiresaki", "code", "name", shiiresakiCriteriaFactory);
    aspit.addSearchLayer("daibunrui", "#daibunruiSearchContainer", 1, "#daibunrui", "code", "name", daibunruiCriteriaFactory);
    aspit.addSearchLayer("chubunrui", "#chubunruiSearchContainer", 1, "#chubunrui", "code", "name", chubunruiCriteriaFactory);
    aspit.addSearchLayer("kamoku", "#kamokuSearchContainer", 1, "#kamoku", "pkey", "name", kamokuCriteriaFactory);

    /*--------------------
     * 企業食材検索レイヤ表示用
     */
    aspit.addTextSearchLayer("kigyoShokuzai", "#kigyoShokuzaiSearchContainer", 1, "#kigyoShokuzai", "#kigyoShokuzaiName", function () {
        //・企業CD
        var kigyoCode = 0;
        if ($kigyo.length) {
            if ($("#kigyo:enabled").length) {
                kigyoCode = $kigyo.val();
            }
            if (!kigyoCode) {
                alert("企業を単一指定してください。");
                return false;
            }
        }
        //・店舗CD
        var tenpoCode = 0;
        if ($tenpo.length) {
            if ($("#tenpo:enabled").length) {
                tenpoCode = ($tenpo.val() - 0) % 10000;
            }
        }
        //・仕入先CD(カンマ区切り複数指定可)
        var shiiresakiCode = "";
        if ($("#shiiresaki:enabled").length) {
            var shiiresakiCodeList = $("#shiiresaki").val();
            if (shiiresakiCodeList.length > 0 && _.indexOf(shiiresakiCodeList, "0", true) === -1) {
                shiiresakiCode = shiiresakiCodeList.join(",");
            }
        }
        //・取扱基準日(yyyy/MM/dd)
        var useDate = BASE_DATE;
        //・発注不可半製品を除外する場合1
        var excludeHanseihinDisabled = 0;
        //・[M_大分類]が削除された食材を除外する場合1
        var excludeDaibunruiDeleted = 0;
        return {
            "kigyoCode": kigyoCode,
            "tenpoCode": tenpoCode,
            "shiiresakiCode": shiiresakiCode,
            "useDate": useDate,
            "excludeHanseihinDisabled": excludeHanseihinDisabled,
            "excludeDaibunruiDeleted": excludeDaibunruiDeleted
        };
    });
    aspit.addTextSearchLayer("kigyoShokuzai", "#kigyoShokuzaiAddContainer", 1, "#kigyoShokuzai", "#kigyoShokuzaiName", function () {
        var hasBlank = false;
        for (var xIdx = 1; xIdx <= 6; xIdx++) {
            var $text = $("#kigyoShokuzai_" + xIdx);
            if ($text.val() === "") {
                hasBlank = true;
            }
        }
        if (!hasBlank) {
            alert("追加できません。");
            return false;
        }
        //・企業CD
        var kigyoCode = 0;
        if ($kigyo.length) {
            if ($("#kigyo:enabled").length) {
                kigyoCode = $kigyo.val();
            }
            if (!kigyoCode) {
                alert("企業を単一指定してください。");
                return false;
            }
        }
        //・店舗CD
        var tenpoCode = 0;
        if ($tenpo.length) {
            if ($("#tenpo:enabled").length) {
                tenpoCode = ($tenpo.val() - 0) % 10000;
            }
            if (!tenpoCode) {
                alert("店舗を単一指定してください。");
                return false;
            }
        }
        //・仕入先CD(カンマ区切り複数指定可)
        var shiiresakiCode = "";
        if ($("#shiiresaki:enabled").length) {
            var shiiresakiCodeList = $("#shiiresaki").val();
            if (shiiresakiCodeList.length > 0 && _.indexOf(shiiresakiCodeList, "0", true) === -1) {
                shiiresakiCode = shiiresakiCodeList.join(",");
            }
        }
        //・取扱基準日(yyyy/MM/dd)
        var useDate = BASE_DATE;
        //・発注不可半製品を除外する場合1
        var excludeHanseihinDisabled = 0;
        //・[M_大分類]が削除された食材を除外する場合1
        var excludeDaibunruiDeleted = 0;
        return {
            "kigyoCode": kigyoCode,
            "tenpoCode": tenpoCode,
            "shiiresakiCode": shiiresakiCode,
            "useDate": useDate,
            "excludeHanseihinDisabled": excludeHanseihinDisabled,
            "excludeDaibunruiDeleted": excludeDaibunruiDeleted,
            "callback": function (vShokuzai) {
                var hasBlank = false;
                var added = false;
                for (var xIdx = 1; xIdx <= 6; xIdx++) {
                    var $text = $("#kigyoShokuzai_" + xIdx);
                    if ($text.val() === "") {
                        if (added) {
                            hasBlank = true;
                        } else {
                            $text.val(JSON.stringify(vShokuzai));
                            added = true;
                        }
                    }
                }
                if (!hasBlank) {
                    aspit.closeLayer(1);
                }
            }
        };
    });

    /*--------------------
     * 従業員検索レイヤ表示用
     */
    aspit.addTextSearchLayer("employee", "#employeeSearchContainer", 1, "#employee", "#employeeName", function () {
        var kigyoCode = 0;
        var tenpoPkey = 0;
        var bushoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val() - 0;
            if (kigyoCode === 0) {
                //企業CDは必須選択
                alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "企業"));
                return false;
            }
        }
        if ($tenpo.length) {
            tenpoPkey = $tenpo.val();
            if (Array.isArray(tenpoPkey)) {
                tenpoPkey = tenpoPkey[0];
            }
        }
        var $busho = $("#busho");
        if ($busho.length) {
            var bushoPkey = $busho.val();
            if (Array.isArray(bushoPkey)) {
                if (bushoPkey) {
                    bushoCode = bushoPkey[0].substr(-4) - 0;
                }
            } else {
                if (bushoPkey) {
                    bushoCode = bushoPkey.substr(-4) - 0;
                }
            }
        }
        return {
            "tenpoPkey": tenpoPkey,
            "bushoCode": bushoCode
        };
    });

    /*--------------------
     * 単位検索レイヤ表示用
     */
    aspit.addTextSearchLayer("unit", "#unitSearchContainer", 1, "#unit", "#unitName", function () {
        return {};
    });

    /*--------------------
     * ユーザ検索レイヤ表示用
     */
    aspit.addTextSearchLayer("user", "#userSearchContainer", 1, "#user", "#userName", function () {
        return {
            "searchUserType": 3
        };
    });

    //オリジナルの検索レイヤ表示
    $(document).on("click", "#originalSearchContainer", function () {
        aspit.openSearchLayerSpecial(1, URL_LOAD_LAYER_ORIGINAL, "#original");
    });
    //オリジナルの検索レイヤのページ移動
    $(document).on("change", "#searchShiiresaki_meisai_page", function () {
        asSearchOriginalMeisai(aspit.getFormData(searchOriginal_criteriaForm, null, "page"));
    });
    var $selectbox = $("#original");
    if ($selectbox.prop("multiple")) {
        //オリジナルの検索レイヤのチェックボックス押下時処理
        $(document).on("click", "#searchOriginal_meisaiContainer input.checkbox", function () {
            var xValue = $(this).parent().parent().find("input.record-value").val();
            if (this.checked) {
                $selectbox.find("option[value='" + xValue + "']").prop("selected", true);
            } else {
                $selectbox.find("option[value='" + xValue + "']").prop("selected", false);
            }
            if ($selectbox.find("option.data:selected").length > 0) {
                $selectbox.find("option.predata").prop("selected", false);
            } else {
                $selectbox.find("option.predata").prop("selected", true);
            }
            $selectbox.trigger("change");
        });
    } else {
        //オリジナルの検索レイヤのリンク押下時処理
        $(document).on("click", "#searchOriginal_meisaiContainer span.link-text", function () {
            var xValue = $(this).parent().parent().find("input.record-value").val();
            $selectbox.val(xValue).trigger("change");
            aspit.closeLayer(1);
        });
    }
}

/**
 * afOnloadOnce() の処理のうち、以下の３つ（仕入先ログオン用）
 *
 * ・セレクトボックスDeferredインタフェース作成
 * ・セレクトボックス連動設定
 * ・検索レイヤ表示用
 */
function afOnloadOnce_Shiiresaki() {
    /*--------------------
     * セレクトボックスDeferredインタフェース作成
     */
    var $kigyo = $("#kigyo");
    var $tenpo = $("#tenpo");
    var $daibunrui = $("#daibunrui");
    var $eigyosho = $("#eigyosho");
    var $deliveryRouteGroup = $("#deliveryRouteGroup");
    //企業セレクト用
    var kigyoCriteriaFactory = function () {
        return {};
    };
    dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#kigyo", "code", "name", kigyoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての企業"
    }]);
    //店舗セレクト用
    var tenpoCriteriaFactory = function () {
        var kigyoCode = $kigyo.val();
        return {
            "kigyoCode": kigyoCode
        };
    };
    dfd_tenpo = aspit.createSelectboxDeferred("tenpo", "#tenpo", "pkey", "name", tenpoCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての店舗"
    }]);
    //部門セレクト用
    var bumonCriteriaFactory = function () {
        var kigyoCode = $kigyo.val();
        var tenpoPKey = $tenpo.val();
        if (tenpoPKey) {
            tenpoPKey = tenpoPKey.join(",");
        } else {
            tenpoPKey = "";
        }
        return {
            "kigyoCode": kigyoCode,
            "tenpoPKey": tenpoPKey,
            "nameOnly": 1
        };
    };
    dfd_bumon = aspit.createSelectboxDeferred("bumon", "#bumon", "name", "name", bumonCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての部門"
    }]);

    //大分類セレクト用
    var daibunruiCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        return {
            "kigyoCode": kigyoCode
        };
    };
    dfd_daibunrui = aspit.createSelectboxDeferred("daibunrui", "#daibunrui", "pkey", "name", daibunruiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての大分類"
    }]);

    //中分類セレクト用
    var chubunruiCriteriaFactory = function () {
        var kigyoCode = 0;
        if ($kigyo.length) {
            kigyoCode = $kigyo.val();
        }
        //大分類CDは下四桁
        var daibunruiCode = ($daibunrui.val() - 0) % 10000;
        return {
            "kigyoCode": kigyoCode,
            "daibunruiCode": daibunruiCode
        };
    };
    dfd_chubunrui = aspit.createSelectboxDeferred("chubunrui", "#chubunrui", "pkey", "name", chubunruiCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての中分類"
    }]);

    //仕入先配送パターンセレクト用
    var shiiresakiDeliveryPatternCriteriaFactory = function () {
        var kigyoCode = $kigyo.val();
        return {
            "kigyoCode": kigyoCode,
            "requireHacchuControl": 1
        };
    };
    dfd_shiiresakiDeliveryPattern = aspit.createSelectboxDeferred("shiiresakiDeliveryPattern", "#shiiresakiDeliveryPattern", "code", "name", shiiresakiDeliveryPatternCriteriaFactory, "", false,
        [{
            value: "",
            text: "全ての仕入先配送パターン"
        }, {
            value: "0",
            text: "基本配送"
        }]);

    //営業所セレクト用
    var eigyoshoCriteriaFactory = function () {
        return {};
    };
    dfd_eigyosho = aspit.createSelectboxDeferred("eigyosho", "#eigyosho", "pkey", "name", eigyoshoCriteriaFactory, "", false, [{
        value: "9999",
        text: "営業所未設定"
    }]);

    //配送ルートグループセレクト用
    var deliveryRouteGroupCriteriaFactory = function () {
        var eigyoshoCode = 0;
        if ($eigyosho.length) {
            eigyoshoCode = $eigyosho.val() - 0;
            //営業所未設定の場合以外では、営業所CDは下三桁
            if (eigyoshoCode !== 9999) {
                eigyoshoCode = eigyoshoCode % 1000;
            }
        }
        return {
            "eigyoshoCode": eigyoshoCode
        };
    };
    dfd_deliveryRouteGroup = aspit.createSelectboxDeferred("deliveryRouteGroup", "#deliveryRouteGroup", "pkey", "name", deliveryRouteGroupCriteriaFactory, "", false, [{
        value: "0",
        text: "全ての配送ルートグループ"
    }], [{
        value: "99999",
        text: "未設定"
    }]);

    //配送ルートセレクト用
    var deliveryRouteCriteriaFactory = function () {
        var eigyoshoCode = 0;
        if ($eigyosho.length) {
            eigyoshoCode = $eigyosho.val() - 0;
            //営業所未設定の場合以外では、営業所CDは下三桁
            if (eigyoshoCode !== 9999) {
                eigyoshoCode = eigyoshoCode % 1000;
            }
        }
        var deliveryRouteGroupCode = 0;
        if ($deliveryRouteGroup.length) {
            deliveryRouteGroupCode = $deliveryRouteGroup.val() - 0;
            //配送ルートグループ未設定の場合以外では、営業所CDは下四桁
            if (deliveryRouteGroupCode !== 99999) {
                deliveryRouteGroupCode = deliveryRouteGroupCode % 10000;
            }
        }
        return {
            "eigyoshoCode": eigyoshoCode,
            "deliveryRouteGroupCode": deliveryRouteGroupCode
        };
    };
    dfd_deliveryRoute = aspit.createSelectboxDeferred("deliveryRoute", "#deliveryRoute", "pkey", "name", deliveryRouteCriteriaFactory, "", false, [{
        value: "0",
        text: "全ての配送ルート"
    }], [{
        value: "99999",
        text: "配送ルート未設定店舗"
    }]);

    //仕分グループセレクト用
    var shiwakeGroupCriteriaFactory = function () {
        var eigyoshoCode = 0;
        if ($eigyosho.length) {
            eigyoshoCode = $eigyosho.val() - 0;
            //営業所未設定の場合以外では、営業所CDは下三桁
            if (eigyoshoCode !== 9999) {
                eigyoshoCode = eigyoshoCode % 1000;
            }
        }
        return {
            "eigyoshoCode": eigyoshoCode
        };
    };
    dfd_shiwakeGroup = aspit.createSelectboxDeferred("shiwakeGroup", "#shiwakeGroup", "pkey", "name", shiwakeGroupCriteriaFactory, "", false, [{
        value: "0",
        text: "全ての仕分グループ"
    }]);

    //ロケーションセレクト用
    var locationCriteriaFactory = function () {
        var eigyoshoCode = 0;
        if ($eigyosho.length) {
            eigyoshoCode = $eigyosho.val() - 0;
            //営業所未設定の場合以外では、営業所CDは下三桁
            if (eigyoshoCode !== 9999) {
                eigyoshoCode = eigyoshoCode % 1000;
            }
        }
        return {
            "eigyoshoCode": eigyoshoCode
        };
    };
    dfd_location = aspit.createSelectboxDeferred("location", "#location", "pkey", "name", locationCriteriaFactory, "", false, [{
        value: "0",
        text: "全てのロケーション"
    }]);

    //科目セレクト用
    var kamokuCriteriaFactory = function () {
        var kigyoCode = $kigyo.val();
        return {
            "kigyoCode": kigyoCode,
            "summaryKubun": "9",     // 集計区分：全て
            "costKubun": "9",        // 経費区分：全て
            "displayGyomuKubun": "9" // 表示業務区分：全て
        };
    };
    dfd_kamoku = aspit.createSelectboxDeferred("kamoku", "#kamoku", "pkey", "name", kamokuCriteriaFactory, "0", false, [{
        value: "0",
        text: "全ての科目"
    }]);

    //食材承認ルートセレクト用
    var shokuzaiShoninRouteFactory = function () {
        var kigyoCode = $kigyo.val();
        return {
            "kigyoCode": kigyoCode,
            "masterDefault": "pkey",
            "fixOnly": (kigyoCode === "0")
        };
    };
    dfd_shokuzaiShoninRoute = aspit.createSelectboxDeferred("shokuzaiShoninRoute", "#shokuzaiShoninRoute", "pkey", "name", shokuzaiShoninRouteFactory, "", false, [{
        value: "0",
        text: "全ての承認ルート"
    }]);

    /*--------------------
     * セレクトボックス連動設定
     */
    //企業セレクトの変更イベント
    $(document).on("change", "#kigyo", function () {
        //disabled制御があるので、初期化前にDefferedをラップ
        //（※通常はやらない）
        var xDfd_Dummy = aspit.createDummyDeferred();
        var xDfd_tenpo = function () {
            if ($("#tenpo:enabled").length) {
                return dfd_tenpo();
            } else {
                return xDfd_Dummy();
            }
        };
        var xDfd_bumon = function () {
            if ($("#bumon:enabled").length) {
                return dfd_bumon();
            } else {
                return xDfd_Dummy();
            }
        };
        var xDfd_daibunrui = function () {
            if ($("#daibunrui:enabled").length) {
                return dfd_daibunrui();
            } else {
                return xDfd_Dummy();
            }
        };
        var xDfd_chubunrui = function () {
            if ($("#chubunrui:enabled").length) {
                return dfd_chubunrui();
            } else {
                return xDfd_Dummy();
            }
        };
        var xDfd_shiiresakiDeliveryPattern = function () {
            if ($("#shiiresakiDeliveryPattern:enabled").length) {
                return dfd_shiiresakiDeliveryPattern();
            } else {
                return xDfd_Dummy();
            }
        };
        var xDfd_kamoku = function () {
            if ($("#kamoku:enabled").length) {
                return dfd_kamoku();
            } else {
                return xDfd_Dummy();
            }
        };
        var xDfd_shokuzaiShoninRoute = function () {
            if ($("#shokuzaiShoninRoute:enabled").length) {
                return dfd_shokuzaiShoninRoute();
            } else {
                return xDfd_Dummy();
            }
        };
        return jQuery.when(
            xDfd_tenpo().then(xDfd_bumon)
            , xDfd_daibunrui().then(xDfd_chubunrui)
            , xDfd_shiiresakiDeliveryPattern()
            , xDfd_kamoku()
            , xDfd_shokuzaiShoninRoute());
    });
    //店舗セレクトの変更イベント
    $(document).on("change", "#tenpo", function () {
        if ($("#bumon:enabled").length) {
            dfd_bumon();
        }
    });
    //大分類セレクトの変更イベント
    $(document).on("change", "#daibunrui", function () {
        if ($("#chubunrui:enabled").length) {
            dfd_chubunrui();
        }
    });
    //営業所セレクトの変更イベント
    $(document).on("change", "#eigyosho", function () {
        if ($("#deliveryRouteGroup:enabled").length) {
            dfd_deliveryRouteGroup().then(dfd_deliveryRoute);
            dfd_shiwakeGroup();
            dfd_location();
        }
    });
    //配送ルートグループセレクトの変更イベント
    $(document).on("change", "#deliveryRouteGroup", function () {
        if ($("#deliveryRoute:enabled").length) {
            dfd_deliveryRoute();
        }
    });

    /*--------------------
     * 検索レイヤ表示用
     */
    aspit.addSearchLayer("kigyo", "#kigyoSearchContainer", 1, "#kigyo", "code", "name", kigyoCriteriaFactory);
    aspit.addSearchLayer("tenpo", "#tenpoSearchContainer", 1, "#tenpo", "pkey", "name", tenpoCriteriaFactory);
    aspit.addSearchLayer("daibunrui", "#daibunruiSearchContainer", 1, "#daibunrui", "pkey", "name", daibunruiCriteriaFactory);
    aspit.addSearchLayer("chubunrui", "#chubunruiSearchContainer", 1, "#chubunrui", "pkey", "name", chubunruiCriteriaFactory);
    aspit.addSearchLayer("eigyosho", "#eigyoshoSearchContainer", 1, "#eigyosho", "pkey", "name", eigyoshoCriteriaFactory);
    aspit.addSearchLayer("kamoku", "#kamokuSearchContainer", 1, "#kamoku", "pkey", "name", kamokuCriteriaFactory);

    /*--------------------
     * 仕入先食材検索レイヤ表示用
     */
    aspit.addTextSearchLayer("shiiresakiShokuzai", "#shiiresakiShokuzaiSearchContainer", 1, "#shiiresakiShokuzai", "#shiiresakiShokuzaiName", function () {
        //・企業CD
        var kigyoCode = 0;
        if ($("#kigyo:enabled").length) {
            kigyoCode = $kigyo.val() - 0;
        }
        if (!kigyoCode) {
            alert("企業を単一指定してください。");
            return false;
        }
        //・店舗CD
        var tenpoCode = 0;
        if ($tenpo.length) {
            if ($("#tenpo:enabled").length) {
                tenpoCode = ($tenpo.val() - 0) % 10000;
            }
        }
        //・配送パターンCD（※検索レイヤの初期値）
        var deliveryPatternCode = 0;
        if ($("#shiiresakiDeliveryPattern:enabled").length) {
            var deliveryPatternCodeList = $("#shiiresakiDeliveryPattern").val();
            if (deliveryPatternCodeList.length > 0 && _.indexOf(deliveryPatternCodeList, "0", true) === -1) {
                deliveryPatternCode = deliveryPatternCodeList[0];
            }
        }
        //・[M_大分類]が削除された食材を除外する場合1
        var excludeDaibunruiDeleted = 0;
        //・choiceモードで食材名称ラベルに「（食材CD）」を含めて取得する場合True
        var labelType = $("#labelType").val();
        return {
            "kigyoCode": kigyoCode,
            "tenpoCode": tenpoCode,
            "deliveryPatternCode": deliveryPatternCode,
            "excludeDaibunruiDeleted": excludeDaibunruiDeleted,
            "labelType": labelType
        };
    });
    aspit.addTextSearchLayer("shiiresakiShokuzai", "#shiiresakiShokuzaiAddContainer", 1, "#shiiresakiShokuzai", "#shiiresakiShokuzaiName", function () {
        var hasBlank = false;
        for (var xIdx = 1; xIdx <= 6; xIdx++) {
            var $text = $("#shiiresakiShokuzai_" + xIdx);
            if ($text.val() === "") {
                hasBlank = true;
            }
        }
        if (!hasBlank) {
            alert("追加できません。");
            return false;
        }
        //・企業CD
        var kigyoCode = 0;
        if ($("#kigyo:enabled").length) {
            kigyoCode = $kigyo.val() - 0;
        }
        if (!kigyoCode) {
            alert("企業を単一指定してください。");
            return false;
        }
        //・店舗CD
        var tenpoCode = 0;
        if ($tenpo.length) {
            if ($("#tenpo:enabled").length) {
                tenpoCode = ($tenpo.val() - 0) % 10000;
            }
        }
        if (!tenpoCode) {
            alert("店舗を単一指定してください。");
            return false;
        }
        //・配送パターンCD（※検索レイヤの初期値）
        var deliveryPatternCode = 0;
        if ($("#shiiresakiDeliveryPattern:enabled").length) {
            var deliveryPatternCodeList = $("#shiiresakiDeliveryPattern").val();
            if (deliveryPatternCodeList.length > 0 && _.indexOf(deliveryPatternCodeList, "0", true) === -1) {
                deliveryPatternCode = deliveryPatternCodeList[0];
            }
        }
        //・[M_大分類]が削除された食材を除外する場合1
        var excludeDaibunruiDeleted = 0;
        return {
            "kigyoCode": kigyoCode,
            "tenpoCode": tenpoCode,
            "deliveryPatternCode": deliveryPatternCode,
            "excludeDaibunruiDeleted": excludeDaibunruiDeleted,
            "callback": function (vShokuzai) {
                var hasBlank = false;
                var added = false;
                for (var xIdx = 1; xIdx <= 6; xIdx++) {
                    var $text = $("#shiiresakiShokuzai_" + xIdx);
                    if ($text.val() === "") {
                        if (added) {
                            hasBlank = true;
                        } else {
                            $text.val(JSON.stringify(vShokuzai));
                            added = true;
                        }
                    }
                }
                if (!hasBlank) {
                    aspit.closeLayer(1);
                }
            },
            "repeatAdding": 1
        };
    });

    /*--------------------
     * 単位検索レイヤ表示用
     */
    aspit.addTextSearchLayer("unit", "#unitSearchContainer", 1, "#unit", "#unitName", function () {
        return {};
    });
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @param vResetFlg リセット時のみtrue
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version {History}
 */
function asInitialize(vResetFlg) { // jshint ignore:line
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        searchForm.reset();
    }
    $("input.use-check").trigger("change");

    //★チェック数が2個以下ならば、セレクトボックスを初期化する。
    //  そうでない場合は後回し。
    if ($("input.use-check:checked").length <= 2) {
        asInitializeSelectbox();
    } else {
        //「セレクトボックス初期化」は後回しで待ち画像を非表示化。
        aspit.closeLoadingWait();
    }
}


/**
 * 「セレクトボックス初期化」押下時処理
 */
function asInitializeSelectbox() {
    if (isShiiresaki) {
        asInitializeSelectbox_Shiiresaki();
    } else {
        asInitializeSelectbox_Kigyo();
    }
    $("input.use-check").prop("disabled", true);
    $("input.use-check:not(:checked)").parent().parent().addClass("display-none");
    $("#commandInitializeSelectbox").addClass("display-none");
    $("#commandReset").removeClass("display-none");
}

/**
 * 「リセット」押下時処理
 */
function asResetSelectbox() {
    $("select:not(#original)").empty();
    $("input.use-check").prop("disabled", false).prop("checked", false).trigger("change");
    $("tr.display-none").removeClass("display-none");
    $("#commandReset").addClass("display-none");
    $("#commandInitializeSelectbox").removeClass("display-none");
}

/**
 * 「セレクトボックス初期化」押下時に呼ばれてセレクトボックスを初期化する（企業ログオン用）
 */
function asInitializeSelectbox_Kigyo() {
    aspit.openLoadingWait();
    //セレクトボックス全部クリア
    $("#kigyo, #chiku, #gyotai, #tenpo, #busho, #kanriKubun0, #kanriKubun1, #kanriKubun2, #kanriKubun3, #shiiresaki, #daibunrui, #chubunrui, #shiiresakiAndDeliveryBumon, #hacchuBunrui, #deliveryPattern, #shokuzaiShoninRoute, #shonintanto, #kamoku").empty();

    //disabled制御があるので、初期化前にDefferedをラップ
    //（※通常はやらない）
    var xDfd_Dummy = aspit.createDummyDeferred();
    var xDfd_kigyo = function () {
        if ($("#kigyo:enabled").length) {
            return dfd_kigyo();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_chiku = function () {
        if ($("#chiku:enabled").length) {
            return dfd_chiku();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_gyotai = function () {
        if ($("#gyotai:enabled").length) {
            return dfd_gyotai();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_tenpo = function () {
        if ($("#tenpo:enabled").length) {
            return dfd_tenpo();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_shiiresaki = function () {
        if ($("#shiiresaki:enabled").length) {
            return dfd_shiiresaki();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_busho = function () {
        if ($("#busho:enabled").length) {
            return dfd_busho();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_daibunrui = function () {
        if ($("#daibunrui:enabled").length) {
            return dfd_daibunrui();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_chubunrui = function () {
        if ($("#chubunrui:enabled").length) {
            return dfd_chubunrui();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_kanriKubun0 = function () {
        if ($("#kanriKubun0:enabled").length) {
            return dfd_kanriKubun0();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_kanriKubun1 = function () {
        if ($("#kanriKubun1:enabled").length) {
            return dfd_kanriKubun1();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_kanriKubun2 = function () {
        if ($("#kanriKubun2:enabled").length) {
            return dfd_kanriKubun2();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_kanriKubun3 = function () {
        if ($("#kanriKubun3:enabled").length) {
            return dfd_kanriKubun3();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_shokuzaiShoninRoute = function () {
        if ($("#shokuzaiShoninRoute:enabled").length) {
            return dfd_shokuzaiShoninRoute();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_shonintanto = function () {
        if ($("#shonintanto:enabled").length) {
            return dfd_shonintanto();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_kamoku = function () {
        if ($("#kamoku:enabled").length) {
            return dfd_kamoku();
        } else {
            return xDfd_Dummy();
        }
    };

    //セレクトボックス初期化処理
    xDfd_kigyo()
        .then(function () {
            xDfd_chiku();
            xDfd_gyotai();
            return jQuery.when(xDfd_tenpo().then(function () {
                    return jQuery.when(xDfd_shiiresaki(), xDfd_busho());
                })
                , xDfd_daibunrui().then(xDfd_chubunrui)
                , xDfd_kanriKubun0()
                , xDfd_kanriKubun1()
                , xDfd_kanriKubun2()
                , xDfd_kanriKubun3()
                , xDfd_shokuzaiShoninRoute()
                , xDfd_shonintanto()
                , xDfd_kamoku()
            );
        })
        .fail(function () {
            alert("初期化エラー");
        })
        .always(aspit.closeLoadingWait);
}

/**
 * 「セレクトボックス初期化」押下時に呼ばれてセレクトボックスを初期化する（仕入先ログオン用）
 */
function asInitializeSelectbox_Shiiresaki() {
    aspit.openLoadingWait();
    //セレクトボックス全部クリア
    $("#kigyo, #tenpo, #bumon, #daibunrui, #chubunrui, #shiiresakiDeliveryPattern, #eigyosho, #kamoku, #shokuzaiShoninRoute").empty();

    //disabled制御があるので、初期化前にDefferedをラップ
    //（※通常はやらない）
    var xDfd_Dummy = aspit.createDummyDeferred();
    var xDfd_kigyo = function () {
        if ($("#kigyo:enabled").length) {
            return dfd_kigyo();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_tenpo = function () {
        if ($("#tenpo:enabled").length) {
            return dfd_tenpo();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_bumon = function () {
        if ($("#bumon:enabled").length) {
            return dfd_bumon();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_daibunrui = function () {
        if ($("#daibunrui:enabled").length) {
            return dfd_daibunrui();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_chubunrui = function () {
        if ($("#chubunrui:enabled").length) {
            return dfd_chubunrui();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_shiiresakiDeliveryPattern = function () {
        if ($("#shiiresakiDeliveryPattern:enabled").length) {
            return dfd_shiiresakiDeliveryPattern();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_kamoku = function () {
        if ($("#kamoku:enabled").length) {
            return dfd_kamoku();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_shokuzaiShoninRoute = function () {
        if ($("#shokuzaiShoninRoute:enabled").length) {
            return dfd_shokuzaiShoninRoute();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_eigyosho = function () {
        if ($("#eigyosho:enabled").length) {
            return dfd_eigyosho();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_deliveryRouteGroup = function () {
        if ($("#deliveryRouteGroup:enabled").length) {
            return dfd_deliveryRouteGroup();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_deliveryRoute = function () {
        if ($("#deliveryRoute:enabled").length) {
            return dfd_deliveryRoute();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_shiwakeGroup = function () {
        if ($("#shiwakeGroup:enabled").length) {
            return dfd_shiwakeGroup();
        } else {
            return xDfd_Dummy();
        }
    };
    var xDfd_location = function () {
        if ($("#location:enabled").length) {
            return dfd_location();
        } else {
            return xDfd_Dummy();
        }
    };

    //セレクトボックス初期化処理
    jQuery.when(
        xDfd_kigyo()
            .then(function () {
                return jQuery.when(
                    xDfd_tenpo().then(xDfd_bumon)
                    , xDfd_daibunrui().then(xDfd_chubunrui)
                    , xDfd_shiiresakiDeliveryPattern()
                    , xDfd_kamoku()
                    , xDfd_shokuzaiShoninRoute()
                );
            })
        , xDfd_eigyosho().then(function () {
            return jQuery.when(
                xDfd_deliveryRouteGroup().then(xDfd_deliveryRoute)
                , xDfd_shiwakeGroup()
                , xDfd_location()
            );
        })
    )
        .fail(function () {
            alert("初期化エラー");
        })
        .always(aspit.closeLoadingWait);
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version {History}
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
 * @version {History}
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    return true;
}

/**
 * 検索ボタン（オリジナルの検索レイヤ）押下時処理。
 */
function asOnClickSearchOriginal() {

    //入力検索条件を検証する
    if (!afValidateSearchOriginal()) {
        return;
    }
    var xMergeData = [{"name": "currentSelected", "value": $("#idOriginal").val()}];
    asSearchOriginalMeisai(aspit.getFormData(searchOriginal_criteriaForm, xMergeData, null));
}

/**
 * 入力検索条件（オリジナルの検索レイヤ）を検証する。
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidateSearchOriginal() {
    //コード：半角変換・コードチェック(最大8桁)・大小比較チェック
    var $codeFrom = $(searchOriginal_criteriaForm.codeFrom);
    var $codeTo = $(searchOriginal_criteriaForm.codeTo);
    aspit.modifyZenkakuToHankaku($codeFrom);
    aspit.modifyZenkakuToHankaku($codeTo);
    if (!aspit.validateNumericCode1($codeFrom, "コード(開始)", 8)) {
        return false;
    }
    if (!aspit.validateNumericCode1($codeTo, "コード(終了)", 8)) {
        return false;
    }
    if (!aspit.validateCompareNumeric($codeFrom, $codeTo, "コード")) {
        return false;
    }
    //名称：全角文字数チェック(30)
    var $name = $(searchOriginal_criteriaForm.name);
    if (!aspit.validateMaxLength($name, "名称", 30)) {
        return false;
    }
    //OK
    return true;
}

/**
 * 検索ボタン（オリジナルの検索レイヤ）押下時処理（入力条件検証済）。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asSearchOriginalMeisai(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //明細部をクリア
    $("#searchOriginal_meisaiContainer").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#searchOriginal_meisaiContainer"
        , name: "asSearchOriginalMeisai"
        , url: URL_LOAD_LAYER_ORIGINAL_MEISAI
        , data: vData
        , success: function () {
            //明細表示＆縦位置調整
            var $xLayerContainer = $("#layerLevel1Container");
            aspit.adjustLayerVerticalPosition($xLayerContainer, vData["layerTop"]);
        }
        , error: function (responseText) {
            //Ajaxエラー
            $("body").empty().append(responseText);
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });

}

