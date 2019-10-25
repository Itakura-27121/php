/*以下、グローバル変数定義・・・現在のところナシ */


//----- 伝票区分の定数
var DENPYO_KUBUN_SHIIRE = 0;
var DENPYO_KUBUN_HENPIN = 1;
var DENPYO_KUBUN_CHOSEI = 2;
//----- 税区分の定数
var TAX_KUBUN_SOTOZEI = 0;
var TAX_KUBUN_UCHIZEI = 1;
var TAX_KUBUN_HIKAZEI = 2;
//----- 税率の定数
var TAX_RATE_KUBUN_REDUCED = 0;
var TAX_RATE_KUBUN_STANDARD = 1;

/**
 * 消費税などの計算用JavaScript関数ファイル
 * （Juchu配下に配置しているが、受注機能以外から呼ばれることもある。）
 *
 * このファイルの修正時は webroot/js/Food/aspit_Revision.php を更新すること！！
 *
 * ※このJSファイルではaspitグローバルオブジェクトに直接以下の関数を追加する。
 * ・aspit.calculateTax(vParameterMap)
 * ・aspit.calculateHasuByDecimal(kingaku, digitKubun, method)
 * ・aspit.calculateHasuByInteger(kingaku, digitKubun, method)
 * ・aspit.calculateGetTax(baseDate, calcMethodSwitchDate, kingaku, taxRate, taxKubun, method, digitKubun)
 * ・aspit.calculateGetTankaTax(tanka, taxRate, taxKubun, method)
 *
 * @version 別ファイル参照
 */

// noinspection JSUnusedGlobalSymbols
/**
 * 消費税計算処理。
 *
 * aspit.calculateTax(vParameterMap)
 *
 * @param vParameterMap 以下の要素を持つオブジェクト
 *                      {
 *                          'taxCalc_hasuShoriDigitKubun' => '消費税計算端数桁数（1:1円 2:10円 3:100円）',
 *                          'taxCalc_hasuShoriMethod'     => '消費税計算端数処理区分',
 *                          'summary_hasuShoriDigitKubun' => '合計端数桁数（1:1円 2:10円 3:100円）',
 *                          'summary_hasuShoriMethod'     => '合計端数処理区分',
 *                          'denpyoKubun'                 => '伝票区分（0:仕入 1:返品 2:消費税調整）'
 *                          'shimeDay'                    => '締日',
 *                          'baseDate'                    => '基準日',
 *                          'henpinMotoNengetsu'          => '返品元年月（省略、または日付以外を指定時 '9999/99'）'
 *                          'reducedTaxRateStartDate'     => '軽減税率開始日',
 *                          'taxCalcMethodSwitchGetsudo'  => '消費税計算方法切替月度',
 *                          'taxCalcMethod'               => '消費税計算方法',
 *                          'oldTaxRateFlag'              => '旧税率フラグ（1:旧税率を利用 0:それ以外）',
 *                          'reducedTaxRate'              => '軽減税率',
 *                          'standardTaxRate'             => '標準税率',
 *                          'meisai' => [
 *                              {
 *                                  'shiireAmount' => '仕入数量',
 *                                  'tanka'        => 'マスタ単価（画面入力単価）',
 *                                  'tenpoTanka'   => 'マスタ店舗単価（画面入力単価）',
 *                                  'taxRateKubun' => '税率区分（0:軽減税率 1:標準税率）',
 *                                  'taxKubun'     => '税区分（0:外税 1:内税 2:非課税）',
 *                              },
 *                              …………（最大6個想定）…………
 *                          ],
 *                      }
 * @return 以下の要素を持つオブジェクト
 *         {
 *             'kingakuExcludeTax'                    => '税抜金額',
 *             'kingakuExcludeTax_sotozeiTarget'      => '税抜金額_外税対象',
 *             'kingakuExcludeTax_uchizeiTarget'      => '税抜金額_内税対象',
 *             'tax'                                  => '消費税額',
 *             'tax_sotozeiTarget'                    => '消費税額_外税対象',
 *             'tax_uchizeiTarget'                    => '消費税額_内税対象',
 *             'kingakuIncludeTax'                    => '税込金額',
 *             'kingakuIncludeTax_sotozeiTarget'      => '税込金額_外税対象',
 *             'kingakuIncludeTax_uchizeiTarget'      => '税込金額_内税対象',
 *             'tenpoKingakuExcludeTax'               => '店舗税抜金額',
 *             'tenpoKingakuExcludeTax_sotozeiTarget' => '店舗税抜金額_外税対象',
 *             'tenpoKingakuExcludeTax_uchizeiTarget' => '店舗税抜金額_内税対象',
 *             'tenpoTax'                             => '店舗消費税額',
 *             'tenpoTax_sotozeiTarget'               => '店舗消費税額_外税対象',
 *             'tenpoTax_uchizeiTarget'               => '店舗消費税額_内税対象',
 *             'tenpoKingakuIncludeTax'               => '店舗税込金額',
 *             'tenpoKingakuIncludeTax_sotozeiTarget' => '店舗税込金額_外税対象',
 *             'tenpoKingakuIncludeTax_uchizeiTarget' => '店舗税込金額_内税対象',
 *             'standard' => {
 *                 'kingakuExcludeTax'                    => '税抜金額（標準分）',
 *                 'kingakuExcludeTax_sotozeiTarget'      => '税抜金額_外税対象（標準分）',
 *                 'kingakuExcludeTax_uchizeiTarget'      => '税抜金額_内税対象（標準分）',
 *                 'tax'                                  => '消費税額（標準分）',
 *                 'tax_sotozeiTarget'                    => '消費税額_外税対象（標準分）',
 *                 'tax_uchizeiTarget'                    => '消費税額_内税対象（標準分）',
 *                 'kingakuIncludeTax'                    => '税込金額（標準分）',
 *                 'kingakuIncludeTax_sotozeiTarget'      => '税込金額_外税対象（標準分）',
 *                 'kingakuIncludeTax_uchizeiTarget'      => '税込金額_内税対象（標準分）',
 *                 'tenpoKingakuExcludeTax'               => '店舗税抜金額（標準分）',
 *                 'tenpoKingakuExcludeTax_sotozeiTarget' => '店舗税抜金額_外税対象（標準分）',
 *                 'tenpoKingakuExcludeTax_uchizeiTarget' => '店舗税抜金額_内税対象（標準分）',
 *                 'tenpoTax'                             => '店舗消費税額（標準分）',
 *                 'tenpoTax_sotozeiTarget'               => '店舗消費税額_外税対象（標準分）',
 *                 'tenpoTax_uchizeiTarget'               => '店舗消費税額_内税対象（標準分）',
 *                 'tenpoKingakuIncludeTax'               => '店舗税込金額（標準分）',
 *                 'tenpoKingakuIncludeTax_sotozeiTarget' => '店舗税込金額_外税対象（標準分）',
 *                 'tenpoKingakuIncludeTax_uchizeiTarget' => '店舗税込金額_内税対象（標準分）',
 *             },
 *             'reduced' => {
 *                 'kingakuExcludeTax'                    => '税抜金額（軽減分）',
 *                 'kingakuExcludeTax_sotozeiTarget'      => '税抜金額_外税対象（軽減分）',
 *                 'kingakuExcludeTax_uchizeiTarget'      => '税抜金額_内税対象（軽減分）',
 *                 'tax'                                  => '消費税額（軽減分）',
 *                 'tax_sotozeiTarget'                    => '消費税額_外税対象（軽減分）',
 *                 'tax_uchizeiTarget'                    => '消費税額_内税対象（軽減分）',
 *                 'kingakuIncludeTax'                    => '税込金額（軽減分）',
 *                 'kingakuIncludeTax_sotozeiTarget'      => '税込金額_外税対象（軽減分）',
 *                 'kingakuIncludeTax_uchizeiTarget'      => '税込金額_内税対象（軽減分）',
 *                 'tenpoKingakuExcludeTax'               => '店舗税抜金額（軽減分）',
 *                 'tenpoKingakuExcludeTax_sotozeiTarget' => '店舗税抜金額_外税対象（軽減分）',
 *                 'tenpoKingakuExcludeTax_uchizeiTarget' => '店舗税抜金額_内税対象（軽減分）',
 *                 'tenpoTax'                             => '店舗消費税額（軽減分）',
 *                 'tenpoTax_sotozeiTarget'               => '店舗消費税額_外税対象（軽減分）',
 *                 'tenpoTax_uchizeiTarget'               => '店舗消費税額_内税対象（軽減分）',
 *                 'tenpoKingakuIncludeTax'               => '店舗税込金額（軽減分）',
 *                 'tenpoKingakuIncludeTax_sotozeiTarget' => '店舗税込金額_外税対象（軽減分）',
 *                 'tenpoKingakuIncludeTax_uchizeiTarget' => '店舗税込金額_内税対象（軽減分）',
 *             },
 *             'meisai' => [
 *                 {
 *                     'tankaExcludeTax'      => '税抜単価',
 *                     'tenpoTankaExcludeTax' => '店舗税抜単価',
 *                     'tankaTax'             => '単価消費税'
 *                     'tenpoTankaTax'        => '店舗単価消費税'
 *                     'kingaku'              => '金額',
 *                     'tenpoKingaku'         => '店舗金額',
 *                 },
 *                 …………（最大6個想定）…………
 *             ],
 *         }
 */
Aspit.prototype.calculateTax = function (vParameterMap) {
    var xIdx;
    var meisai;
    //--------------------
    // パラメータチェック
    //--------------------
    var isHasuShoriMethod = function (value) {
        switch (+value) {
            case HASU_SHORI_METHOD_FLOOR:
            case HASU_SHORI_METHOD_ROUND:
            case HASU_SHORI_METHOD_CEILING:
                return true;
            default:
                return false;
        }
    };
    var isShimeDay = function (value) {
        return (+value >= 1 && +value <= 28) || +value === 99;
    };
    var isHasuShoriDigitKubun = function (value) {
        switch (+value) {
            case 1:
            case 2:
            case 3:
                return true;
            default:
                return false;
        }
    };
    var isDenpyoKubun = function (value) {
        switch (+value) {
            case DENPYO_KUBUN_SHIIRE:
            case DENPYO_KUBUN_HENPIN:
            case DENPYO_KUBUN_CHOSEI:
                return true;
            default:
                return false;
        }
    };
    var isTaxCalcMethod = function (value) {
        switch (+value) {
            case 1:
            case 2:
                return true;
            default:
                return false;
        }
    };
    var isOldTaxRateFlag = function (value) {
        switch (+value) {
            case 0:
            case 1:
                return true;
            default:
                return false;
        }
    };
    var isTaxKubun = function (value) {
        switch (+value) {
            case TAX_KUBUN_SOTOZEI:
            case TAX_KUBUN_UCHIZEI:
            case TAX_KUBUN_HIKAZEI:
                return true;
            default:
                return false;
        }
    };
    var isTaxRateKubun = function (value) {
        switch (+value) {
            case TAX_RATE_KUBUN_REDUCED:
            case TAX_RATE_KUBUN_STANDARD:
                return true;
            default:
                return false;
        }
    };
    var isDate = function (value) {
        if (!value || value.length !== 10) {
            return false;
        }
        var y = value.substr(0, 4);
        var m = value.substr(5, 2);
        var d = value.substr(8, 2);
        return aspit.isValidDate(y, m, d);
    };
    var isGetsudo = function (value) {
        return isDate(value + "/01");
    };
    if (!isHasuShoriDigitKubun(vParameterMap.taxCalc_hasuShoriDigitKubun)) {
        throw new Error("消費税計算端数桁数が不正：" + vParameterMap.taxCalc_hasuShoriDigitKubun);
    }
    if (!isHasuShoriMethod(vParameterMap.taxCalc_hasuShoriMethod)) {
        throw new Error("消費税計算端数処理区分が不正：" + vParameterMap.taxCalc_hasuShoriMethod);
    }
    if (!isHasuShoriDigitKubun(vParameterMap.summary_hasuShoriDigitKubun)) {
        throw new Error("合計端数桁数が不正：" + vParameterMap.summary_hasuShoriDigitKubun);
    }
    if (!isHasuShoriMethod(vParameterMap.summary_hasuShoriMethod)) {
        throw new Error("合計端数処理区分が不正：" + vParameterMap.summary_hasuShoriMethod);
    }
    if (!isDenpyoKubun(vParameterMap.denpyoKubun)) {
        throw new Error("伝票区分が不正：" + vParameterMap.denpyoKubun);
    }
    if (!isShimeDay(vParameterMap.shimeDay)) {
        throw new Error("締日が不正：" + vParameterMap.shimeDay);
    }
    if (!isDate(vParameterMap.baseDate)) {
        throw new Error("基準日が不正：" + vParameterMap.baseDate);
    }
    if (!isGetsudo(vParameterMap.henpinMotoNengetsu)) {
        //規定値で初期化
        vParameterMap.henpinMotoNengetsu = "9999/99";
    }
    if (!isDate(vParameterMap.reducedTaxRateStartDate)) {
        throw new Error("軽減税率開始日が不正：" + vParameterMap.reducedTaxRateStartDate);
    }
    if (!isGetsudo(vParameterMap.taxCalcMethodSwitchGetsudo)) {
        throw new Error("消費税計算方法切替月度が不正：" + vParameterMap.taxCalcMethodSwitchGetsudo);
    }
    if (!isTaxCalcMethod(vParameterMap.taxCalcMethod)) {
        throw new Error("消費税計算方法が不正：" + vParameterMap.taxCalcMethod);
    }
    if (!isOldTaxRateFlag(vParameterMap.oldTaxRateFlag)) {
        throw new Error("旧税率フラグが不正：" + vParameterMap.oldTaxRateFlag);
    }
    if (!isFinite(vParameterMap.reducedTaxRate)) {
        throw new Error("軽減税率が不正：" + vParameterMap.reducedTaxRate);
    }
    if (!isFinite(vParameterMap.standardTaxRate)) {
        throw new Error("標準税率が不正：" + vParameterMap.standardTaxRate);
    }
    var meisaiLength = vParameterMap.meisai.length;
    for (xIdx = 0; xIdx < meisaiLength; xIdx++) {
        meisai = vParameterMap.meisai[xIdx];
        if (!isFinite(meisai.shiireAmount)) {
            throw new Error("仕入数量が不正：" + meisai.shiireAmount);
        }
        if (!isFinite(meisai.tanka)) {
            throw new Error("マスタ単価が不正：" + meisai.tanka);
        }
        if (!isFinite(meisai.tenpoTanka)) {
            throw new Error("マスタ店舗単価が不正：" + meisai.tenpoTanka);
        }
        if (!isTaxRateKubun(meisai.taxRateKubun)) {
            throw new Error("税率区分が不正：" + meisai.taxRateKubun);
        }
        if (!isTaxKubun(meisai.taxKubun)) {
            throw new Error("税区分が不正：" + meisai.taxKubun);
        }
    }

    //--------------------
    // 旧税率フラグ、消費税率の導出
    //--------------------
    var xBaseDate = new moment(vParameterMap.baseDate);
    var xReducedTaxRateStartDate = new moment(vParameterMap.reducedTaxRateStartDate);
    if (vParameterMap.oldTaxRateFlag === "1" || xBaseDate.isBefore(xReducedTaxRateStartDate) ||
        (+vParameterMap.denpyoKubun === DENPYO_KUBUN_HENPIN && vParameterMap.henpinMotoNengetsu < vParameterMap.reducedTaxRateStartDate.substr(0, 7))) {
        vParameterMap.oldTaxRateFlag = "1";
    }
    if (vParameterMap.oldTaxRateFlag === "1") {
        //旧税率フラグが 1 のとき、消費税率は固定値
        vParameterMap.reducedTaxRate = "8";
        vParameterMap.standardTaxRate = "8";
    }

    //--------------------
    // 戻り値の初期化
    //--------------------
    var result = {};
    result["kingakuExcludeTax"] = 0;
    result["kingakuExcludeTax_sotozeiTarget"] = 0;
    result["kingakuExcludeTax_uchizeiTarget"] = 0;
    result["tax"] = 0;
    result["tax_sotozeiTarget"] = 0;
    result["tax_uchizeiTarget"] = 0;
    result["kingakuIncludeTax"] = 0;
    result["kingakuIncludeTax_sotozeiTarget"] = 0;
    result["kingakuIncludeTax_uchizeiTarget"] = 0;
    result["tenpoKingakuExcludeTax"] = 0;
    result["tenpoKingakuExcludeTax_sotozeiTarget"] = 0;
    result["tenpoKingakuExcludeTax_uchizeiTarget"] = 0;
    result["tenpoTax"] = 0;
    result["tenpoTax_sotozeiTarget"] = 0;
    result["tenpoTax_uchizeiTarget"] = 0;
    result["tenpoKingakuIncludeTax"] = 0;
    result["tenpoKingakuIncludeTax_sotozeiTarget"] = 0;
    result["tenpoKingakuIncludeTax_uchizeiTarget"] = 0;
    //標準分、軽減分についても項目は同様
    var standard = {};
    var reduced = {};
    for (var key in result) {
        standard[key] = result[key];
        reduced[key] = result[key];
    }
    //消費税計算方法切替月度から月度開始日（終了日）を取得する
    var xTaxCalcMethodSwitchGetsudo = aspit.getGetsudoDate(vParameterMap.taxCalcMethodSwitchGetsudo, vParameterMap.shimeDay, 1);
    //--------------------
    // 明細項目の計算
    //--------------------
    /**
     * 金額計算_消費税額取得。
     * （引数が多く面倒なので、処理を通して渡す値が固定の引数を省略するためのラッパー）
     *
     * @param {number} vKingaku  金額
     * @param {number} vTaxRate  消費税率（例１：8、例２：10）
     * @param {number} vTaxKubun 税区分（0:外税 1:内税 2:非課税）
     * @return vObjectに集計結果をセットして返却する
     */
    var calculateGetTax = function (vKingaku, vTaxRate, vTaxKubun) {
        return aspit.calculateGetTax(vParameterMap.baseDate
            , xTaxCalcMethodSwitchGetsudo["from"]
            , vKingaku
            , vTaxRate
            , vTaxKubun
            , +vParameterMap.taxCalc_hasuShoriMethod
            , +vParameterMap.taxCalc_hasuShoriDigitKubun);
    };
    /**
     * 消費税計算処理。
     *
     * @param vObject             集計結果を格納するオブジェクト
     * @param vInput              入力明細データ
     * @param vShiireKingaku      仕入金額
     * @param vTenpoShiireKingaku 店舗仕入金額
     * @return vObjectに集計結果をセットして返却する
     */
    var setSummaryMeisaiData = function (vObject, vInput, vShiireKingaku, vTenpoShiireKingaku) {
        //伝票税抜金額、店舗伝票税抜金額
        vObject["kingakuExcludeTax_sotozeiTarget"] += (+vInput.taxKubun === TAX_KUBUN_SOTOZEI) ? vShiireKingaku : 0;
        vObject["tenpoKingakuExcludeTax_sotozeiTarget"] += (+vInput.taxKubun === TAX_KUBUN_SOTOZEI) ? vTenpoShiireKingaku : 0;
        //伝票税込金額、店舗伝票税込金額（外税の考慮は集計後の計算処理にて行う）
        vObject["kingakuIncludeTax"] += vShiireKingaku;
        vObject["kingakuIncludeTax_sotozeiTarget"] += (+vInput.taxKubun === TAX_KUBUN_SOTOZEI) ? vShiireKingaku : 0;
        vObject["kingakuIncludeTax_uchizeiTarget"] += (+vInput.taxKubun === TAX_KUBUN_UCHIZEI) ? vShiireKingaku : 0;
        vObject["tenpoKingakuIncludeTax"] += vTenpoShiireKingaku;
        vObject["tenpoKingakuIncludeTax_sotozeiTarget"] += (+vInput.taxKubun === TAX_KUBUN_SOTOZEI) ? vTenpoShiireKingaku : 0;
        vObject["tenpoKingakuIncludeTax_uchizeiTarget"] += (+vInput.taxKubun === TAX_KUBUN_UCHIZEI) ? vTenpoShiireKingaku : 0;
        if (vParameterMap.taxCalcMethod < 3) {
            //消費税計算方法がインボイス対応でなければ内税消費税額を計算
            vObject["tax_uchizeiTarget"] += calculateGetTax((+vInput.taxKubun === TAX_KUBUN_UCHIZEI) ? vShiireKingaku : 0, +vInput.taxRate, TAX_KUBUN_UCHIZEI);
            vObject["tenpoTax_uchizeiTarget"] += calculateGetTax((+vInput.taxKubun === TAX_KUBUN_UCHIZEI) ? vTenpoShiireKingaku : 0, +vInput.taxRate, TAX_KUBUN_UCHIZEI);
        }
        return vObject;
    };
    /**
     * 集計処理後の計算処理。
     *
     * @param vObject  集計結果を格納するオブジェクト
     * @return vObjectに集計結果をセットして返却する
     */
    var setPostCalculateData = function (vObject) {
        //伝票合計金額、店舗伝票合計金額の外税の考慮
        vObject["kingakuIncludeTax"] += vObject["tax_sotozeiTarget"];
        vObject["kingakuIncludeTax_sotozeiTarget"] += vObject["tax_sotozeiTarget"];
        vObject["tenpoKingakuIncludeTax"] += vObject["tenpoTax_sotozeiTarget"];
        vObject["tenpoKingakuIncludeTax_sotozeiTarget"] += vObject["tenpoTax_sotozeiTarget"];
        //集計結果から未取得値の計算
        vObject["kingakuExcludeTax_uchizeiTarget"] = vObject["kingakuIncludeTax_uchizeiTarget"] - vObject["tax_uchizeiTarget"];
        vObject["tenpoKingakuExcludeTax_uchizeiTarget"] = vObject["tenpoKingakuIncludeTax_uchizeiTarget"] - vObject["tenpoTax_uchizeiTarget"];
        //外税対象、内税対象の合計
        vObject["tax"] = vObject["tax_sotozeiTarget"] + vObject["tax_uchizeiTarget"];
        vObject["tenpoTax"] = vObject["tenpoTax_sotozeiTarget"] + vObject["tenpoTax_uchizeiTarget"];
        vObject["kingakuExcludeTax"] = vObject["kingakuIncludeTax"] - vObject["tax"];
        vObject["tenpoKingakuExcludeTax"] = vObject["tenpoKingakuIncludeTax"] - vObject["tenpoTax"];
        return vObject;
    };
    //軽減税率開始日、消費税計算方法切替月度を考慮した消費税計算方法区分を求める
    var taxCalcMethodSwitchDate = new moment(xTaxCalcMethodSwitchGetsudo["from"]);
    if (xBaseDate.isBefore(taxCalcMethodSwitchDate)) {
        //基準日が消費税計算方法切替日より前
        if (xBaseDate.isBefore(xReducedTaxRateStartDate)) {
            //基準日が軽減税率開始日より前 -> 旧計算方法
            vParameterMap.taxCalcMethod = 1;
        } else {
            //基準日が軽減税率開始日以降 -> 旧計算方法（軽減税率対応）
            vParameterMap.taxCalcMethod = 2;
        }
    } else {
        //基準日が消費税計算方法切替日以降のとき、インボイス対応が必要
        if (+vParameterMap.taxCalcMethod === 1) {
            //インボイス対応計算方法（税抜積上げ）
            vParameterMap.taxCalcMethod = 3;
        } else {
            //インボイス対応計算方法（税込積上げ）
            vParameterMap.taxCalcMethod = 4;
        }
    }
    //消費税計算処理
    result["meisai"] = [];
    for (xIdx = 0; xIdx < meisaiLength; xIdx++) {
        var output = {};
        var input = vParameterMap.meisai[xIdx];
        //旧税率の場合、いったん全て標準税率対象と見なして計算を実施
        var taxRateKubun = vParameterMap.oldTaxRateFlag === "1" ? TAX_RATE_KUBUN_STANDARD : +input.taxRateKubun;
        input.taxRate = (taxRateKubun === TAX_RATE_KUBUN_REDUCED) ? vParameterMap.reducedTaxRate : vParameterMap.standardTaxRate;
        //仕入金額、店舗仕入金額
        output["kingaku"] = aspit.calculateHasuByInteger(+input.tanka * +input.shiireAmount, +vParameterMap.summary_hasuShoriDigitKubun, +vParameterMap.summary_hasuShoriMethod);
        output["tenpoKingaku"] = aspit.calculateHasuByInteger(+input.tenpoTanka * +input.shiireAmount, +vParameterMap.summary_hasuShoriDigitKubun, +vParameterMap.summary_hasuShoriMethod);
        //単価消費税
        output["tankaTax"] = aspit.calculateGetTankaTax(+input.tanka, +input.taxRate, +input.taxKubun, +vParameterMap.taxCalc_hasuShoriMethod);
        //店舗単価消費税
        output["tenpoTankaTax"] = aspit.calculateGetTankaTax(+input.tenpoTanka, +input.taxRate, +input.taxKubun, +vParameterMap.taxCalc_hasuShoriMethod);
        //税抜単価
        if (+input.taxKubun === TAX_KUBUN_UCHIZEI) {
            output["tankaExcludeTax"] = +input.tanka - output["tankaTax"];
        } else {
            output["tankaExcludeTax"] = +input.tanka;
        }
        //店舗税抜単価
        if (+input.taxKubun === TAX_KUBUN_UCHIZEI) {
            output["tenpoTankaExcludeTax"] = +input.tenpoTanka - output["tenpoTankaTax"];
        } else {
            output["tenpoTankaExcludeTax"] = +input.tenpoTanka;
        }
        var tempInvoiceKingaku;
        var tempTenpoInvoiceKingaku;
        if (vParameterMap.taxCalcMethod > 2) {
            //以下はインボイス計算用
            if (vParameterMap.taxCalcMethod === 3) {
                //インボイス対応計算方法（税抜積上げ）のとき
                tempInvoiceKingaku = aspit.calculateHasuByInteger(output["tankaExcludeTax"] * +input.shiireAmount, +vParameterMap.summary_hasuShoriDigitKubun, +vParameterMap.summary_hasuShoriMethod);
                tempTenpoInvoiceKingaku = aspit.calculateHasuByInteger(output["tenpoTankaExcludeTax"] * +input.shiireAmount, +vParameterMap.summary_hasuShoriDigitKubun, +vParameterMap.summary_hasuShoriMethod);
                input.taxKubun = (+input.taxKubun === TAX_KUBUN_HIKAZEI) ? TAX_KUBUN_HIKAZEI : TAX_KUBUN_SOTOZEI;
            } else if (vParameterMap.taxCalcMethod === 4) {
                //インボイス対応計算方法（税込積上げ）のとき
                tempInvoiceKingaku = aspit.calculateHasuByInteger((output["tankaExcludeTax"] + output["tankaTax"]) * +input.shiireAmount, +vParameterMap.summary_hasuShoriDigitKubun, +vParameterMap.summary_hasuShoriMethod);
                tempTenpoInvoiceKingaku = aspit.calculateHasuByInteger((output["tenpoTankaExcludeTax"] + output["tenpoTankaTax"]) * +input.shiireAmount, +vParameterMap.summary_hasuShoriDigitKubun, +vParameterMap.summary_hasuShoriMethod);
                input.taxKubun = (+input.taxKubun === TAX_KUBUN_HIKAZEI) ? TAX_KUBUN_HIKAZEI : TAX_KUBUN_UCHIZEI;
            }
        }

        result["meisai"].push(output);

        //--------------------
        // ヘッダ項目の計算
        //--------------------
        switch (vParameterMap.taxCalcMethod) {
            case 1: //消費税計算方法：旧計算方法
                result = setSummaryMeisaiData(result, input, output["kingaku"], output["tenpoKingaku"]);
                break;
            case 2: //消費税計算方法：旧計算方法（軽減税率対応）
                if (taxRateKubun === TAX_RATE_KUBUN_STANDARD) {
                    //■ 標準分の集計
                    standard = setSummaryMeisaiData(standard, input, output["kingaku"], output["tenpoKingaku"]);
                } else if (taxRateKubun === TAX_RATE_KUBUN_REDUCED) {
                    //■ 軽減分の集計
                    reduced = setSummaryMeisaiData(reduced, input, output["kingaku"], output["tenpoKingaku"]);
                }
                break;
            case 3: //消費税計算方法：インボイス対応計算方法（税抜積上げ）
            case 4: //消費税計算方法：インボイス対応計算方法（税込積上げ）
                if (taxRateKubun === TAX_RATE_KUBUN_STANDARD) {
                    //■ 標準分の集計
                    standard = setSummaryMeisaiData(standard, input, tempInvoiceKingaku, tempTenpoInvoiceKingaku, output["kingaku"], output["tenpoKingaku"]);
                } else if (taxRateKubun === TAX_RATE_KUBUN_REDUCED) {
                    //■ 軽減分の集計
                    reduced = setSummaryMeisaiData(reduced, input, tempInvoiceKingaku, tempTenpoInvoiceKingaku, output["kingaku"], output["tenpoKingaku"]);
                }
                break;
        }
    }
    //--------------------
    // 集計した消費税対象金額からの消費税計算
    // （インボイス対応計算方法以外では、内税は集計処理の中で計算する）
    //--------------------
    switch (vParameterMap.taxCalcMethod) {
        case 1: //消費税計算方法：旧計算方法
            result["tax_sotozeiTarget"] += calculateGetTax(result["kingakuExcludeTax_sotozeiTarget"], +vParameterMap.standardTaxRate, TAX_KUBUN_SOTOZEI);
            result["tenpoTax_sotozeiTarget"] += calculateGetTax(result["tenpoKingakuExcludeTax_sotozeiTarget"], +vParameterMap.standardTaxRate, TAX_KUBUN_SOTOZEI);
            break;
        case 2: //消費税計算方法：旧計算方法（軽減税率対応）
        case 3: //消費税計算方法：インボイス対応計算方法（税抜積上げ）
        case 4: //消費税計算方法：インボイス対応計算方法（税込積上げ）
            standard["tax_sotozeiTarget"] += calculateGetTax(standard["kingakuExcludeTax_sotozeiTarget"], +vParameterMap.standardTaxRate, TAX_KUBUN_SOTOZEI);
            standard["tenpoTax_sotozeiTarget"] += calculateGetTax(standard["tenpoKingakuExcludeTax_sotozeiTarget"], +vParameterMap.standardTaxRate, TAX_KUBUN_SOTOZEI);
            reduced["tax_sotozeiTarget"] += calculateGetTax(reduced["kingakuExcludeTax_sotozeiTarget"], +vParameterMap.reducedTaxRate, TAX_KUBUN_SOTOZEI);
            reduced["tenpoTax_sotozeiTarget"] += calculateGetTax(reduced["tenpoKingakuExcludeTax_sotozeiTarget"], +vParameterMap.reducedTaxRate, TAX_KUBUN_SOTOZEI);
            if (vParameterMap.taxCalcMethod > 2) {
                //インボイス対応の場合、内税計算も必要
                standard["tax_uchizeiTarget"] += calculateGetTax(standard["kingakuIncludeTax_uchizeiTarget"], +vParameterMap.standardTaxRate, TAX_KUBUN_UCHIZEI);
                standard["tenpoTax_uchizeiTarget"] += calculateGetTax(standard["tenpoKingakuIncludeTax_uchizeiTarget"], +vParameterMap.standardTaxRate, TAX_KUBUN_UCHIZEI);
                reduced["tax_uchizeiTarget"] += calculateGetTax(reduced["kingakuIncludeTax_uchizeiTarget"], +vParameterMap.reducedTaxRate, TAX_KUBUN_UCHIZEI);
                reduced["tenpoTax_uchizeiTarget"] += calculateGetTax(reduced["tenpoKingakuIncludeTax_uchizeiTarget"], +vParameterMap.reducedTaxRate, TAX_KUBUN_UCHIZEI);
            }
            break;
    }
    //ここまでの集計結果から残りの項目を計算する
    result = setPostCalculateData(result);
    result["standard"] = setPostCalculateData(standard);
    result["reduced"] = setPostCalculateData(reduced);

    if (vParameterMap.taxCalcMethod > 1) {
        //消費税計算方法が「1:旧計算方法」以外の場合、標準分と軽減分の合計を求める
        result["kingakuExcludeTax"] = standard["kingakuExcludeTax"] + reduced["kingakuExcludeTax"];
        result["kingakuExcludeTax_sotozeiTarget"] = standard["kingakuExcludeTax_sotozeiTarget"] + reduced["kingakuExcludeTax_sotozeiTarget"];
        result["kingakuExcludeTax_uchizeiTarget"] = standard["kingakuExcludeTax_uchizeiTarget"] + reduced["kingakuExcludeTax_uchizeiTarget"];
        result["tax"] = standard["tax"] + reduced["tax"];
        result["tax_sotozeiTarget"] = standard["tax_sotozeiTarget"] + reduced["tax_sotozeiTarget"];
        result["tax_uchizeiTarget"] = standard["tax_uchizeiTarget"] + reduced["tax_uchizeiTarget"];
        result["kingakuIncludeTax"] = standard["kingakuIncludeTax"] + reduced["kingakuIncludeTax"];
        result["kingakuIncludeTax_sotozeiTarget"] = standard["kingakuIncludeTax_sotozeiTarget"] + reduced["kingakuIncludeTax_sotozeiTarget"];
        result["kingakuIncludeTax_uchizeiTarget"] = standard["kingakuIncludeTax_uchizeiTarget"] + reduced["kingakuIncludeTax_uchizeiTarget"];
        result["tenpoKingakuExcludeTax"] = standard["tenpoKingakuExcludeTax"] + reduced["tenpoKingakuExcludeTax"];
        result["tenpoKingakuExcludeTax_sotozeiTarget"] = standard["tenpoKingakuExcludeTax_sotozeiTarget"] + reduced["tenpoKingakuExcludeTax_sotozeiTarget"];
        result["tenpoKingakuExcludeTax_uchizeiTarget"] = standard["tenpoKingakuExcludeTax_uchizeiTarget"] + reduced["tenpoKingakuExcludeTax_uchizeiTarget"];
        result["tenpoTax"] = standard["tenpoTax"] + reduced["tenpoTax"];
        result["tenpoTax_sotozeiTarget"] = standard["tenpoTax_sotozeiTarget"] + reduced["tenpoTax_sotozeiTarget"];
        result["tenpoTax_uchizeiTarget"] = standard["tenpoTax_uchizeiTarget"] + reduced["tenpoTax_uchizeiTarget"];
        result["tenpoKingakuIncludeTax"] = standard["tenpoKingakuIncludeTax"] + reduced["tenpoKingakuIncludeTax"];
        result["tenpoKingakuIncludeTax_sotozeiTarget"] = standard["tenpoKingakuIncludeTax_sotozeiTarget"] + reduced["tenpoKingakuIncludeTax_sotozeiTarget"];
        result["tenpoKingakuIncludeTax_uchizeiTarget"] = standard["tenpoKingakuIncludeTax_uchizeiTarget"] + reduced["tenpoKingakuIncludeTax_uchizeiTarget"];
    }

    if (vParameterMap.oldTaxRateFlag === "1") {
        //旧税率の場合、標準/軽減税率の概念が無いため、税率ごとの集計値をクリアする
        var xResultResetFunction = function (vResult) {
            vResult["kingakuExcludeTax"] = 0;
            vResult["kingakuExcludeTax_sotozeiTarget"] = 0;
            vResult["kingakuExcludeTax_uchizeiTarget"] = 0;
            vResult["tax"] = 0;
            vResult["tax_sotozeiTarget"] = 0;
            vResult["tax_uchizeiTarget"] = 0;
            vResult["kingakuIncludeTax"] = 0;
            vResult["kingakuIncludeTax_sotozeiTarget"] = 0;
            vResult["kingakuIncludeTax_uchizeiTarget"] = 0;
            vResult["tenpoKingakuExcludeTax"] = 0;
            vResult["tenpoKingakuExcludeTax_sotozeiTarget"] = 0;
            vResult["tenpoKingakuExcludeTax_uchizeiTarget"] = 0;
            vResult["tenpoTax"] = 0;
            vResult["tenpoTax_sotozeiTarget"] = 0;
            vResult["tenpoTax_uchizeiTarget"] = 0;
            vResult["tenpoKingakuIncludeTax"] = 0;
            vResult["tenpoKingakuIncludeTax_sotozeiTarget"] = 0;
            vResult["tenpoKingakuIncludeTax_uchizeiTarget"] = 0;
        };
        xResultResetFunction(standard);
        xResultResetFunction(reduced);
    }
    return result;
};

/**
 * 金額計算_小数端数処理。
 *
 * aspit.calculateHasuByDecimal(kingaku, digitKubun, method)
 *
 * @param {number} kingaku    金額
 * @param {number} digitKubun 処理桁数区分(1:1円 2:小数第１位 3:小数第２位)
 * @param {number} method     端数処理方法（0(Floor):切捨て、1(Round):四捨五入、2(Ceiling): 切上げ）
 * @returns {number} 端数処理後金額
 */
Aspit.prototype.calculateHasuByDecimal = function (kingaku, digitKubun, method) {
    var digit;
    switch (digitKubun) {
        case 2:
            digit = 1;
            break;
        case 3:
            digit = 2;
            break;
        default:
            digit = 0;
            break;
    }
    return aspit.calculateHasuByDigit(kingaku, digit, method);
};

// noinspection JSUnusedGlobalSymbols
/**
 * 金額計算_整数端数処理。
 *
 * aspit.calculateHasuByInteger(kingaku, digitKubun, method)
 *
 * @param {number} kingaku    金額
 * @param {number} digitKubun 処理桁数区分(1:1円 2:10円 3:100円)
 * @param {number} method     端数処理方法（0(Floor):切捨て、1(Round):四捨五入、2(Ceiling): 切上げ）
 * @returns {number} 端数処理後金額
 */
Aspit.prototype.calculateHasuByInteger = function (kingaku, digitKubun, method) {
    var digit;
    switch (digitKubun) {
        case 2:
            digit = -1;
            break;
        case 3:
            digit = -2;
            break;
        default:
            digit = 0;
            break;
    }
    return aspit.calculateHasuByDigit(kingaku, digit, method);
};

// noinspection JSUnusedGlobalSymbols
/**
 * 金額計算_消費税額取得。
 *
 * aspit.calculateGetTax(baseDate, calcMethodSwitchDate, kingaku, taxRate, taxKubun, method, digitKubun)
 *
 * @param {string} baseDate             基準日
 * @param {string} calcMethodSwitchDate 消費税計算方法切替日
 * @param {number} kingaku              金額
 * @param {number} taxRate              消費税率（例１：8、例２：10）
 * @param {number} taxKubun             税区分（0:外税 1:内税 2:非課税）
 * @param {number} method               端数処理方法（0(Floor):切捨て、1(Round):四捨五入、2(Ceiling): 切上げ）
 * @param {number} digitKubun           消費税計算端数桁数（1:1円 2:10円 3:100円）
 * @returns {number} 端数処理後金額
 */
Aspit.prototype.calculateGetTax = function (baseDate, calcMethodSwitchDate, kingaku, taxRate, taxKubun, method, digitKubun) {
    var xBaseDate = new moment(baseDate);
    var xCalcMethodSwitchDate = new moment(calcMethodSwitchDate);
    var xReturn;
    switch (taxKubun) {
        case TAX_KUBUN_SOTOZEI:
            if (xBaseDate.isBefore(xCalcMethodSwitchDate)) {
                //旧方法
                xReturn = aspit.calculateHasuByInteger((kingaku * taxRate / 100), digitKubun, method);
            } else {
                //新方法
                xReturn = aspit.calculateHasuByInteger((kingaku * taxRate / 100), 1, method);
            }
            break;
        case TAX_KUBUN_UCHIZEI:
            if (xBaseDate.isBefore(xCalcMethodSwitchDate)) {
                //旧方法（税抜金額を求め、税込金額からマイナスして返却）
                xReturn = aspit.calculateHasuByInteger(kingaku - ((kingaku * 100) / (100 + taxRate)), digitKubun, method);
            } else {
                //新方法
                xReturn = aspit.calculateHasuByInteger((kingaku * taxRate / (100 + taxRate)), 1, method);
            }
            break;
        case TAX_KUBUN_HIKAZEI:
            xReturn = 0;
            break;
    }
    return xReturn;
};

// noinspection JSUnusedGlobalSymbols
/**
 * 金額計算_消費税額取得。
 *
 * aspit.calculateGetTankaTax(tanka, taxRate, taxKubun, method)
 *
 * @param {number} tanka    金額
 * @param {number} taxRate  消費税率（例１：8、例２：10）
 * @param {number} taxKubun 税区分（0:外税 1:内税 2:非課税）
 * @param {number} method   端数処理方法（0(Floor):切捨て、1(Round):四捨五入、2(Ceiling): 切上げ）
 * @returns {number} 端数処理後金額
 */
Aspit.prototype.calculateGetTankaTax = function (tanka, taxRate, taxKubun, method) {
    switch (taxKubun) {
        case TAX_KUBUN_SOTOZEI:
            return aspit.calculateHasuByDecimal((tanka * taxRate / 100), 3, method);
        case TAX_KUBUN_UCHIZEI:
            //まず税抜金額を求め、税込金額からマイナスして返却
            return tanka - aspit.calculateHasuByDecimal((tanka * 100 / (100 + taxRate)), 3, method);
        case TAX_KUBUN_HIKAZEI:
            return 0;
    }
    return 0;
};
