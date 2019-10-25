//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 */
function afOnloadOnce() {// jshint ignore:line
    //数値入力レイヤのテスト
    //・上限設定（整数部40桁、小数部9桁、マイナス可）
    if (!aspit.bindInputNumber($("#inputNumeric1"), $("#inputNumeric1Value"), "上限設定", 40, 9, true)) {
        alert("数値入力の紐づけ失敗");
    }
    if (!aspit.bindInputNumber($("#inputNumeric2"), $("#inputNumeric2Value"), "金額など", 9, 0, true)) {
        alert("数値入力の紐づけ失敗");
    }
    if (!aspit.bindInputNumber($("#inputNumeric3"), $("#inputNumeric3Value"), "数量など", 6, 3)) {
        alert("数値入力の紐づけ失敗");
    }
    if (!aspit.bindInputNumber($("#inputNumeric4"), $("#inputNumeric4Value"), "個数など", 6)) {
        alert("数値入力の紐づけ失敗");
    }
    $(".number-label").on("click", function () {
        var $vLabel = $(this);
        var $vField = $(this).parent().next().find(".number-field");
        var vName;
        var vIntDigit;
        var vDecDigit;
        var vAllowNegative;
        switch (this.id) {
            case "inputNumeric21":
                vName = "上限設定";
                vIntDigit = 40;
                vDecDigit = 9;
                vAllowNegative = true;
                break;
            case "inputNumeric22":
                vName = "金額など";
                vIntDigit = 9;
                vDecDigit = 0;
                vAllowNegative = true;
                break;
            case "inputNumeric23":
                vName = "数量など";
                vIntDigit = 6;
                vDecDigit = 3;
                vAllowNegative = false;
                break;
            case "inputNumeric24":
                vName = "個数など";
                vIntDigit = 6;
                vDecDigit = 0;
                vAllowNegative = false;
                break;
        }
        aspit.openInputNumberLayer($vLabel, $vField, vName, vIntDigit, vDecDigit, vAllowNegative);
    });

    //変換系ユーティリティの中でも入力値チェック処理でよく使われるもののテスト
    $("#exec_modifyZenkakuToHankaku").on("click", function () {
        aspit.modifyZenkakuToHankaku($("#input_modifyZenkakuToHankaku"));
    });
    $("#exec_modifyTrim").on("click", function () {
        aspit.modifyTrim($("#input_modifyTrim"));
    });
    $("#exec_modifyQuote").on("click", function () {
        aspit.modifyQuote($("#input_modifyQuote"));
    });
    $("#exec_modifyComma").on("click", function () {
        aspit.modifyComma($("#input_modifyComma"));
    });
    $("#exec_modifyBracket").on("click", function () {
        aspit.modifyBracket($("#input_modifyBracket"));
    });
    $("#exec_modifyFileSpecial").on("click", function () {
        aspit.modifyFileSpecial($("#input_modifyFileSpecial"));
    });
    $("#exec_modifySurrogatePair").on("click", function () {
        aspit.modifySurrogatePair($("#input_modifySurrogatePair"));
    });

    //判断系ユーティリティの中でも入力値チェック処理でよく使われるもののテスト
    $("#exec_validateNotEmpty").on("click", function () {
        $("#output_validateNotEmpty").val(aspit.validateNotEmpty($("#input_validateNotEmpty"), "validateNotEmptyの入力"));
    });
    $("#exec_validateCode0").on("click", function () {
        var maxLength = $("#maxLength_validateCode0").val() - 0;
        $("#output_validateCode0").val(aspit.validateNumericCode0($("#input_validateCode0"), "validateCode0の入力", maxLength));
    });
    $("#exec_validateCode1").on("click", function () {
        var maxLength = $("#maxLength_validateCode1").val() - 0;
        $("#output_validateCode1").val(aspit.validateNumericCode1($("#input_validateCode1"), "validateCode1の入力", maxLength));
    });
    $("#exec_validateShokuzaiCode").on("click", function () {
        var maxLength = $("#maxLength_validateShokuzaiCode").val() - 0;
        $("#output_validateShokuzaiCode").val(aspit.validateStringCode($("#input_validateShokuzaiCode"), "validateShokuzaiCodeの入力", maxLength));
    });
    $("#exec_validateFileName").on("click", function () {
        var maxLength = $("#maxLength_validateFileName").val() - 0;
        $("#output_validateFileName").val(aspit.validateFileName($("#input_validateFileName"), "validateFileNameの入力", maxLength));
    });
    $("#exec_validateMailAddress").on("click", function () {
        var maxLength = $("#maxLength_validateMailAddress").val() - 0;
        $("#output_validateMailAddress").val(aspit.validateMailAddress($("#input_validateMailAddress"), "validateMailAddressの入力", maxLength));
    });
    $("#exec_validateHankaku").on("click", function () {
        var maxLength = $("#maxLength_validateHankaku").val() - 0;
        $("#output_validateHankaku").val(aspit.validateHankaku($("#input_validateHankaku"), "validateHankakuの入力", maxLength));
    });
    $("#exec_validateMaxLength").on("click", function () {
        var maxLength = $("#maxLength_validateMaxLength").val() - 0;
        $("#output_validateMaxLength").val(aspit.validateMaxLength($("#input_validateMaxLength"), "validateMaxLengthの入力", maxLength));
    });
    $("#exec_validateCompareString").on("click", function () {
        $("#output_validateCompareString").val(aspit.validateCompareString($("#input1_validateCompareString"), $("#input2_validateCompareString"), "validateCompareStringの入力"));
    });
    $("#exec_validateNumeric").on("click", function () {
        var intDigit = $("#intDigit_validateNumeric").val() - 0;
        var decDigit = $("#decDigit_validateNumeric").val();
        if (decDigit && isFinite(decDigit)) {
            decDigit = decDigit - 0;
        } else {
            decDigit = null;
        }
        var minValue = $("#minValue_validateNumeric").val();
        if (minValue && isFinite(minValue)) {
            minValue = minValue - 0;
        } else {
            minValue = null;
        }
        var maxValue = $("#maxValue_validateNumeric").val();
        if (maxValue && isFinite(maxValue)) {
            maxValue = maxValue - 0;
        } else {
            maxValue = null;
        }
        $("#output_validateNumeric").val(aspit.validateNumeric($("#input_validateNumeric"), "validateNumericの入力", intDigit, decDigit, minValue, maxValue));
    });
    $("#exec_validateCompareNumeric").on("click", function () {
        $("#output_validateCompareNumeric").val(aspit.validateCompareNumeric($("#input1_validateCompareNumeric"), $("#input2_validateCompareNumeric"), "validateCompareNumericの入力"));
    });
    $("#exec_validateDateByPrefix").on("click", function () {
        var rejectEmpty = $("#rejectEmpty_validateDateByPrefix").prop("checked");
        var rejectFuture = $("#rejectFuture_validateDateByPrefix").prop("checked");
        var minYear = $("#minYear_validateDateByPrefix").val() - 0;
        var maxYear = $("#maxYear_validateDateByPrefix").val() - 0;
        $("#output_validateDateByPrefix").val(aspit.validateDateByPrefix("input_validateDateByPrefix", "validateDateByPrefixの入力", rejectEmpty, rejectFuture, minYear, maxYear));
    });
    $("#exec_validateCompareDateByPrefix").on("click", function () {
        $("#output_validateCompareDateByPrefix").val(aspit.validateCompareDateByPrefix("input1_validateCompareDateByPrefix", "input2_validateCompareDateByPrefix", "validateCompareDateByPrefixの入力"));
    });
    $("#exec_validateTime").on("click", function () {
        var roundUnit = $("#roundUnit_validateTime").val() - 0;
        var roundType = $("#roundType_validateTime").val() - 0;
        $("#output_validateTime").val(aspit.validateTime($("#input_validateTime"), "validateTimeの入力", roundUnit, roundType));
    });
    $("#exec_validateCompareTime").on("click", function () {
        $("#output_validateCompareTime").val(aspit.validateCompareTime($("#input1_validateCompareTime"), $("#input2_validateCompareTime"), "validateCompareTimeの入力", $("#switchTime_validateCompareTime").val()));
    });

    //変換系ユーティリティのテスト
    $("#exec_lfToBr").on("click", function () {
        $("#output_lfToBr").val(aspit.lfToBr($("#input_lfToBr").val()));
    });
    $("#exec_zenkakuToHankaku").on("click", function () {
        $("#output_zenkakuToHankaku").val(aspit.zenkakuToHankaku($("#input_zenkakuToHankaku").val()));
    });
    $("#exec_trim").on("click", function () {
        $("#output_trim").val(aspit.trim($("#input_trim").val()));
    });
    $("#exec_removeQuote").on("click", function () {
        $("#output_removeQuote").val(aspit.removeQuote($("#input_removeQuote").val()));
    });
    $("#exec_removeComma").on("click", function () {
        $("#output_removeComma").val(aspit.removeComma($("#input_removeComma").val()));
    });
    $("#exec_removeBracket").on("click", function () {
        $("#output_removeBracket").val(aspit.removeBracket($("#input_removeBracket").val()));
    });
    $("#exec_removeFileSpecial").on("click", function () {
        $("#output_removeFileSpecial").val(aspit.removeFileSpecial($("#input_removeFileSpecial").val()));
    });
    $("#exec_removeSurrogatePair").on("click", function () {
        $("#output_removeSurrogatePair").val(aspit.removeSurrogatePair($("#input_removeSurrogatePair").val()));
    });
    $("#exec_convertByRule").on("click", function () {
        $("#output_convertByRule").val(aspit.convertByRule($("#input_convertByRule").val()));
    });

    //判断系ユーティリティのテスト
    $("#exec_notEmpty").on("click", function () {
        $("#output_notEmpty").val(aspit.notEmpty($("#input_notEmpty").val()));
    });
    $("#exec_isValidCode").on("click", function () {
        $("#output_isValidCode").val(aspit.isValidNumericCode($("#input_isValidCode").val()));
    });
    $("#exec_isValidShokuzaiCode").on("click", function () {
        $("#output_isValidShokuzaiCode").val(aspit.isValidStringCode($("#input_isValidShokuzaiCode").val()));
    });
    $("#exec_isValidFileName").on("click", function () {
        $("#output_isValidFileName").val(aspit.isValidFileName($("#input_isValidFileName").val()));
    });
    $("#exec_isValidMailAddress").on("click", function () {
        $("#output_isValidMailAddress").val(aspit.isValidMailAddress($("#input_isValidMailAddress").val()));
    });
    $("#exec_isValidHankaku").on("click", function () {
        $("#output_isValidHankaku").val(aspit.isValidHankaku($("#input_isValidHankaku").val()));
    });
    $("#exec_isValidMaxLength").on("click", function () {
        var value = $("#input_isValidMaxLength").val();
        var maxLength = $("#maxLength_isValidMaxLength").val() - 0;
        $("#output_isValidMaxLength").val(aspit.isValidMaxLength(value, maxLength));
    });
    $("#exec_isValidNumeric").on("click", function () {
        $("#output_isValidNumeric").val(aspit.isValidNumeric($("#input_isValidNumeric").val()));
    });
    $("#exec_isValidDate").on("click", function () {
        var year = $("#year_isValidDate").val();
        var month = $("#month_isValidDate").val();
        var day = $("#day_isValidDate").val();
        $("#output_isValidDate").val(aspit.isValidDate(year, month, day));
    });
    $("#exec_isValidTime").on("click", function () {
        $("#output_isValidTime").val(aspit.isValidTime($("#input_isValidTime").val()));
    });
    $("#exec_isSelected").on("click", function () {
        $("#output_isSelected").val(aspit.isSelected($("#input_isSelected")));
    });

    //日付関連ユーティリティのテスト
    $("#exec_getGetsudo").on("click", function () {
        $("#output_getGetsudo").val(aspit.getGetsudo(aspit.getDateByPrefix("date_getGetsudo"), $("#shimeDay_getGetsudo").val(), $("input[name=getsudoFlag_getGetsudo]:checked").val()));
    });
    $("#exec_getGetsudoDate").on("click", function () {
        var output = aspit.getGetsudoDate($("#getsudo_getGetsudoDate_Y").val() + "/" + $("#getsudo_getGetsudoDate_M").val(), $("#shimeDay_getGetsudoDate").val(), $("input[name=getsudoFlag_getGetsudoDate]:checked").val());
        $("#output_getGetsudoDate").val("from:" + output["from"] + "\n" + "  to:" + output["to"]);
    });
    $("#exec_getGetsudoDateByDate").on("click", function () {
        var output = aspit.getGetsudoDateByDate(aspit.getDateByPrefix("date_getGetsudoDateByDate"), $("#shimeDay_getGetsudoDateByDate").val());
        $("#output_getGetsudoDateByDate").val("from:" + output["from"] + "\n" + "  to:" + output["to"]);
    });

    //文字列関連ユーティリティのテスト
    $("#exec_getStringCount").on("click", function () {
        $("#output_getStringCount").val(aspit.getStringCount($("#value_getStringCount").val()));
    });
    $("#exec_getSubstrByStringCount").on("click", function () {
        var value = $("#value_getSubstrByStringCount").val();
        var start = $("#start_getSubstrByStringCount").val();
        var length = $("#length_getSubstrByStringCount").val();
        var result;
        if (length === "") {
            result = aspit.getSubstrByStringCount(value, start - 0);
        } else {
            result = aspit.getSubstrByStringCount(value, start - 0, length - 0);
        }
        $("#output_getSubstrByStringCount").val(result);
    });

    //数値関連ユーティリティのテスト
    $("#exec_calculateHasuByDigit").on("click", function () {
        $("#output_calculateHasuByDigit").val(aspit.calculateHasuByDigit($("#value_calculateHasuByDigit").val() - 0, $("#digit_calculateHasuByDigit").val() - 0, $("#method_calculateHasuByDigit").val() - 0));
    });
    $("#exec_numberFormat").on("click", function () {
        $("#output_numberFormat").val(aspit.numberFormat($("#value_numberFormat").val() - 0, $("#digit_numberFormat").val() - 0));
    });
    $("#exec_numberFormatTrimZero").on("click", function () {
        $("#output_numberFormatTrimZero").val(aspit.numberFormatTrimZero($("#value_numberFormatTrimZero").val() - 0, $("#digit_numberFormatTrimZero").val() - 0));
    });
}