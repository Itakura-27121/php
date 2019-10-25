/*以下、グローバル変数定義 */

/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 */
function afOnloadOnce() {// jshint ignore:line
    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        if (this.id === "actionCaluculateTax") {
            asOnClick_caluculateTax();
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    $(document).on("change", "#baseDate_cell select, #reducedTaxRateStartDate_cell select, #henpinMotoNengetsu_cell select, #reducedTaxRate, #standardTaxRate, #oldTaxRateFlag, input[name=denpyoKubun]", onchangeDate);

    onchangeDate();
}

function onchangeDate() {
    var xMomentBaseDate = new moment(aspit.getDateByPrefix("baseDate"));
    var xMomentReducedTaxRateStartDate = new moment(aspit.getDateByPrefix("reducedTaxRateStartDate"));
    var xHenpinMotoNengetsu_Y = $("#henpinMotoNengetsu_Y").val();
    var xHenpinMotoNengetsu_M = $("#henpinMotoNengetsu_M").val();
    var xHenpinMotoNengetsu = "9999/99";
    if (xHenpinMotoNengetsu_Y !== "" && xHenpinMotoNengetsu_M !== "") {
        xHenpinMotoNengetsu = xHenpinMotoNengetsu_Y + "/" + xHenpinMotoNengetsu_M;
    }
    var reducedTaxRate_alert = false;
    var standardTaxRate_alert = false;
    if (xMomentBaseDate.isBefore(xMomentReducedTaxRateStartDate) || $("#oldTaxRateFlag").prop("checked") ||
        ($("input[name=denpyoKubun]:checked").val() === "1" && xHenpinMotoNengetsu < aspit.getDateByPrefix("reducedTaxRateStartDate").substr(0, 7))) {
        if (+$("#reducedTaxRate").val() !== 8) {
            reducedTaxRate_alert = true;
        }
        if (+$("#standardTaxRate").val() !== 8) {
            standardTaxRate_alert = true;
        }
    }
    $("#reducedTaxRate_alert").toggle(reducedTaxRate_alert);
    $("#standardTaxRate_alert").toggle(standardTaxRate_alert);
}

/**
 * 消費税計算処理。
 */
function asOnClick_caluculateTax() {
    var xParameterMap = {};
    var xIdx;
    var no;
    var henpinMotoNengetsu_Y = $("#henpinMotoNengetsu_Y").val();
    var henpinMotoNengetsu_M = $("#henpinMotoNengetsu_M").val();
    xParameterMap.taxCalc_hasuShoriDigitKubun = $("input[name='taxCalc_hasuShoriDigitKubun']:checked").val();
    xParameterMap.taxCalc_hasuShoriMethod = $("input[name='taxCalc_hasuShoriMethod']:checked").val();
    xParameterMap.summary_hasuShoriDigitKubun = $("input[name='summary_hasuShoriDigitKubun']:checked").val();
    xParameterMap.summary_hasuShoriMethod = $("input[name='summary_hasuShoriMethod']:checked").val();
    xParameterMap.shimeDay = $("#shimeDay").val();
    xParameterMap.baseDate = aspit.getDateByPrefix("baseDate");
    xParameterMap.reducedTaxRateStartDate = aspit.getDateByPrefix("reducedTaxRateStartDate");
    xParameterMap.taxCalcMethodSwitchGetsudo = $("#taxCalcMethodSwitchGetsudo_Y").val() + "/" + $("#taxCalcMethodSwitchGetsudo_M").val();
    xParameterMap.taxCalcMethod = $("input[name='taxCalcMethod']:checked").val();
    xParameterMap.denpyoKubun = $("input[name=denpyoKubun]:checked").val();
    if (henpinMotoNengetsu_Y !== "" && henpinMotoNengetsu_M !== "") {
        xParameterMap.henpinMotoNengetsu = henpinMotoNengetsu_Y + "/" + henpinMotoNengetsu_M;
    }
    xParameterMap.oldTaxRateFlag = $("#oldTaxRateFlag").prop("checked") ? "1" : "0";
    xParameterMap.reducedTaxRate = $("#reducedTaxRate").val();
    xParameterMap.standardTaxRate = $("#standardTaxRate").val();
    xParameterMap.meisai = [];
    for (xIdx = 0; xIdx < 6; xIdx++) {
        no = xIdx + 1;
        if ($("#check_" + no).prop("checked")) {
            var meisai = {};
            meisai.shiireAmount = $("#shiireAmount_" + no).val();
            meisai.tanka = $("#tanka_" + no).val();
            meisai.tenpoTanka = $("#tenpoTanka_" + no).val();
            meisai.taxRateKubun = $("input[name='taxRateKubun_" + no + "']:checked").val();
            meisai.taxKubun = $("input[name='taxKubun_" + no + "']:checked").val();
            xParameterMap.meisai.push(meisai);
        }
    }

    //取得実行
    var xResultData = aspit.calculateTax(xParameterMap);
    $("#calculateTaxResultContainer").find("span").empty();
    //出力結果（HF）
    $("#kingakuExcludeTax").text(xResultData.kingakuExcludeTax);
    $("#kingakuExcludeTax_sotozeiTarget").text(xResultData.kingakuExcludeTax_sotozeiTarget);
    $("#kingakuExcludeTax_uchizeiTarget").text(xResultData.kingakuExcludeTax_uchizeiTarget);
    $("#tax").text(xResultData.tax);
    $("#tax_sotozeiTarget").text(xResultData.tax_sotozeiTarget);
    $("#tax_uchizeiTarget").text(xResultData.tax_uchizeiTarget);
    $("#kingakuIncludeTax").text(xResultData.kingakuIncludeTax);
    $("#kingakuIncludeTax_sotozeiTarget").text(xResultData.kingakuIncludeTax_sotozeiTarget);
    $("#kingakuIncludeTax_uchizeiTarget").text(xResultData.kingakuIncludeTax_uchizeiTarget);
    $("#tenpoKingakuExcludeTax").text(xResultData.tenpoKingakuExcludeTax);
    $("#tenpoKingakuExcludeTax_sotozeiTarget").text(xResultData.tenpoKingakuExcludeTax_sotozeiTarget);
    $("#tenpoKingakuExcludeTax_uchizeiTarget").text(xResultData.tenpoKingakuExcludeTax_uchizeiTarget);
    $("#tenpoTax").text(xResultData.tenpoTax);
    $("#tenpoTax_sotozeiTarget").text(xResultData.tenpoTax_sotozeiTarget);
    $("#tenpoTax_uchizeiTarget").text(xResultData.tenpoTax_uchizeiTarget);
    $("#tenpoKingakuIncludeTax").text(xResultData.tenpoKingakuIncludeTax);
    $("#tenpoKingakuIncludeTax_sotozeiTarget").text(xResultData.tenpoKingakuIncludeTax_sotozeiTarget);
    $("#tenpoKingakuIncludeTax_uchizeiTarget").text(xResultData.tenpoKingakuIncludeTax_uchizeiTarget);
    if (xResultData.standard) {
        $("#standard_kingakuExcludeTax").text(xResultData.standard.kingakuExcludeTax);
        $("#standard_kingakuExcludeTax_sotozeiTarget").text(xResultData.standard.kingakuExcludeTax_sotozeiTarget);
        $("#standard_kingakuExcludeTax_uchizeiTarget").text(xResultData.standard.kingakuExcludeTax_uchizeiTarget);
        $("#standard_tax").text(xResultData.standard.tax);
        $("#standard_tax_sotozeiTarget").text(xResultData.standard.tax_sotozeiTarget);
        $("#standard_tax_uchizeiTarget").text(xResultData.standard.tax_uchizeiTarget);
        $("#standard_kingakuIncludeTax").text(xResultData.standard.kingakuIncludeTax);
        $("#standard_kingakuIncludeTax_sotozeiTarget").text(xResultData.standard.kingakuIncludeTax_sotozeiTarget);
        $("#standard_kingakuIncludeTax_uchizeiTarget").text(xResultData.standard.kingakuIncludeTax_uchizeiTarget);
        $("#standard_tenpoKingakuExcludeTax").text(xResultData.standard.tenpoKingakuExcludeTax);
        $("#standard_tenpoKingakuExcludeTax_sotozeiTarget").text(xResultData.standard.tenpoKingakuExcludeTax_sotozeiTarget);
        $("#standard_tenpoKingakuExcludeTax_uchizeiTarget").text(xResultData.standard.tenpoKingakuExcludeTax_uchizeiTarget);
        $("#standard_tenpoTax").text(xResultData.standard.tenpoTax);
        $("#standard_tenpoTax_sotozeiTarget").text(xResultData.standard.tenpoTax_sotozeiTarget);
        $("#standard_tenpoTax_uchizeiTarget").text(xResultData.standard.tenpoTax_uchizeiTarget);
        $("#standard_tenpoKingakuIncludeTax").text(xResultData.standard.tenpoKingakuIncludeTax);
        $("#standard_tenpoKingakuIncludeTax_sotozeiTarget").text(xResultData.standard.tenpoKingakuIncludeTax_sotozeiTarget);
        $("#standard_tenpoKingakuIncludeTax_uchizeiTarget").text(xResultData.standard.tenpoKingakuIncludeTax_uchizeiTarget);
    }
    if (xResultData.reduced) {
        $("#reduced_kingakuExcludeTax").text(xResultData.reduced.kingakuExcludeTax);
        $("#reduced_kingakuExcludeTax_sotozeiTarget").text(xResultData.reduced.kingakuExcludeTax_sotozeiTarget);
        $("#reduced_kingakuExcludeTax_uchizeiTarget").text(xResultData.reduced.kingakuExcludeTax_uchizeiTarget);
        $("#reduced_tax").text(xResultData.reduced.tax);
        $("#reduced_tax_sotozeiTarget").text(xResultData.reduced.tax_sotozeiTarget);
        $("#reduced_tax_uchizeiTarget").text(xResultData.reduced.tax_uchizeiTarget);
        $("#reduced_kingakuIncludeTax").text(xResultData.reduced.kingakuIncludeTax);
        $("#reduced_kingakuIncludeTax_sotozeiTarget").text(xResultData.reduced.kingakuIncludeTax_sotozeiTarget);
        $("#reduced_kingakuIncludeTax_uchizeiTarget").text(xResultData.reduced.kingakuIncludeTax_uchizeiTarget);
        $("#reduced_tenpoKingakuExcludeTax").text(xResultData.reduced.tenpoKingakuExcludeTax);
        $("#reduced_tenpoKingakuExcludeTax_sotozeiTarget").text(xResultData.reduced.tenpoKingakuExcludeTax_sotozeiTarget);
        $("#reduced_tenpoKingakuExcludeTax_uchizeiTarget").text(xResultData.reduced.tenpoKingakuExcludeTax_uchizeiTarget);
        $("#reduced_tenpoTax").text(xResultData.reduced.tenpoTax);
        $("#reduced_tenpoTax_sotozeiTarget").text(xResultData.reduced.tenpoTax_sotozeiTarget);
        $("#reduced_tenpoTax_uchizeiTarget").text(xResultData.reduced.tenpoTax_uchizeiTarget);
        $("#reduced_tenpoKingakuIncludeTax").text(xResultData.reduced.tenpoKingakuIncludeTax);
        $("#reduced_tenpoKingakuIncludeTax_sotozeiTarget").text(xResultData.reduced.tenpoKingakuIncludeTax_sotozeiTarget);
        $("#reduced_tenpoKingakuIncludeTax_uchizeiTarget").text(xResultData.reduced.tenpoKingakuIncludeTax_uchizeiTarget);
    }
    var meisaiLength = xResultData.meisai.length;
    for (xIdx = 0; xIdx < meisaiLength; xIdx++) {
        no = xIdx + 1;
        $("#tankaExcludeTax_" + no).text(xResultData.meisai[xIdx].tankaExcludeTax);
        $("#tenpoTankaExcludeTax_" + no).text(xResultData.meisai[xIdx].tenpoTankaExcludeTax);
        $("#tankaTax_" + no).text(xResultData.meisai[xIdx].tankaTax);
        $("#tenpoTankaTax_" + no).text(xResultData.meisai[xIdx].tenpoTankaTax);
        $("#kingaku_" + no).text(xResultData.meisai[xIdx].kingaku);
        $("#tenpoKingaku_" + no).text(xResultData.meisai[xIdx].tenpoKingaku);
    }

}