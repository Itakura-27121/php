
function afOnloadOnce() { // jshint ignore:line
    if ($("#waiting").length) {
        setTimeout(function () {
            window.location.reload();
        }, 10000);
        return false;
    }
    if (!$("#criteriaTable").length) {
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button", function () {
        $(".text-button, .image-button").prop("disabled", true);
        switch (this.id) {
            case "commandUpdate":
                //実行（コマンドリスト）
                asOnClickExecute();
                break;
            case "actionToggleCriteria":
                //検索条件の開閉（タイトルコンテンツ）
                $(function () {
                    aspit.toggleSearchBlock();
                });
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    asInitialize(true);
                }
                break;
            case "img_selFrom_calender":
                //更新日付(From)（抽出条件コンテンツ・カレンダー） '%>
                dateUpdateDateFrom.openCalendar();
                break;
            case "img_selTo_calender":
                //更新日付(To)（抽出条件コンテンツ・カレンダー） '%>
                dateUpdateDateTo.openCalendar();
                break;
            case "actionSearch":
                //検索（要求部その他）
                if (!afValidateSearchForm()) {
                    break;
                }
                $(this).parents('form').submit()
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button").prop("disabled", false);
        }, 100);
    });

    dateUpdateDateFrom = aspit.getDateObj("selFrom", "掲載期間(開始)");
    dateUpdateDateFrom.minYear = MIN_YEAR;
    dateUpdateDateFrom.maxYear = MAX_YEAR;
    dateUpdateDateFrom.layerLevel = 1;
    dateUpdateDateTo = aspit.getDateObj("selTo", "掲載期間(終了)");
    dateUpdateDateTo.minYear = MIN_YEAR;
    dateUpdateDateTo.maxYear = MAX_YEAR;
    dateUpdateDateTo.layerLevel = 1;

    //検索フォーム：更新日付・From～To
    $(document).on("change", "[id^=selFrom]", dateUpdateDateFrom.setWeekName);
    $(document).on("change", "[id^=selTo]", dateUpdateDateTo.setWeekName);

    dateUpdateDateFrom.setWeekName();
    dateUpdateDateTo.setWeekName();


	$('select[name="apintCategoryCd"], select[name="selCategory"]').change(function(){
		$('#keiziban').load('/' + CLIENT_PHP_BASE + '/portal/bbsint/getKeizibanSelect/'+$(this).val());
	});

    return true;
}



//『登録・更新』ボタン押下処理
$(function() {

	$('#submit').on('click',function(){

		// 内容 - SQL不正文字列チェック
		var xValue = document.frmsubmit.apstrTourokuNaiyou1.value ;
		var x2Value = document.frmsubmit.apstrTourokuNaiyou2.value ;
		while(xValue.search("[']")!=-1){
			xValue=xValue.replace("'", "");
			x2Value=x2Value.replace("'", "");
		}

		while(xValue.search('["]')!=-1){
			xValue=xValue.replace('"', '');
			x2Value=x2Value.replace('"', '');
		}
		document.frmsubmit.apstrTourokuNaiyou1.value = xValue;
		document.frmsubmit.apstrTourokuNaiyou2.value = x2Value;

		if(!aspit.notEmpty($(touroku.txtNaiyou1).val())){
			alert('内容を入力してください。');
			return false;
		}
		if(!aspit.isValidMaxLength($(touroku.txtNaiyou1).val(), 40)){
			alert('内容(1行目)は半角40字(全角20字)以内で入力してください。');
			return false;
		}
		if(!aspit.isValidMaxLength($(touroku.txtNaiyou2).val(), 40)){
			alert('内容(2行目)は半角40字(全角20字)以内で入力してください。');
			return false;
		}
		// 掲載期間(開始) - 日付妥当性チェック
		var xDateCompareFlg = 1;
		var DatevalchkFrom = $('#fromYear').val() + $('#fromMonth').val() + $('#fromDay').val();
		var DatevalchkTo = $('#toYear').val() + $('#toMonth').val() + $('#toDay').val();

		if (DatevalchkFrom == "" || DatevalchkTo == ""){
			alert("掲載日の設定に誤りがあります。");
			return false;
		}

	    //更新日付：日付妥当性チェック・大小比較チェック     必須チェックは第三引数をTrueに
	    //範囲指定
	    if (!validateDateByPrefix("selFrom", "掲載日", true)) {
	        return false;
	    }
	    if (!validateDateByPrefix("selTo", "掲載日", true)) {
	        return false;
	    }
	    if (!validateCompareDateByPrefix("selFrom", "selTo", "掲載期間")) {
	        return false;
	    }
		frmsubmit.submit();
	});
});

// noinspection JSUnusedGlobalSymbols
/**
 * 指定されたテキスト要素（idプレフィックス指定）の日付判定を行う。
 *
 * aspit.validateDateByPrefix(idPrefix, name[, rejectEmpty[, rejectFuture[, minYear[, maxYear]]]])
 *
 * @param {string}  idPrefix       : 年・月・日のidの共通プレフィックス。
 * @param {string}  name           : 判定対象の名称。
 * @param {boolean} [rejectEmpty]  : 未入力ＮＧの場合true。
 * @param {boolean} [rejectFuture] : 未来日ＮＧの場合true。
 * @param {number}  [minYear]      : 最小年（デフォルト1900）。
 * @param {number}  [maxYear]      : 最大年（デフォルト2999）。
 * @returns {boolean} 妥当な場合true
 */
function validateDateByPrefix(idPrefix, name, rejectEmpty, rejectFuture, minYear, maxYear) {
    return validateDate($("#" + idPrefix + "_Y"), $("#" + idPrefix + "_M"), $("#" + idPrefix + "_D"), name, rejectEmpty, rejectFuture, minYear, maxYear);
};

/**
 * 指定されたテキスト要素の日付判定を行う。
 *
 * aspit.validateDate($target_Y, $target_M, $target_D, name[, rejectEmpty[, rejectFuture[, minYear[, maxYear]]]])
 *
 * @param {object}  $target_Y      : 判定対象のテキスト要素・年。
 * @param {object}  $target_M      : 判定対象のテキスト要素・月。
 * @param {object}  $target_D      : 判定対象のテキスト要素・日。
 * @param {string}  name           : 判定対象の名称。
 * @param {boolean} [rejectEmpty]  : 未入力ＮＧの場合true。
 * @param {boolean} [rejectFuture] : 未来日ＮＧの場合true。
 * @param {number} [minYear]      : 最小年（デフォルト1900）。
 * @param {number} [maxYear]      : 最大年（デフォルト2999）。
 * @returns {boolean} 妥当な場合true
 */
function validateDate ($target_Y, $target_M, $target_D, name, rejectEmpty, rejectFuture, minYear, maxYear) {
    var year = $target_Y.val();
    var month = $target_M.val();
    var day = $target_D.val();
    if (year === "" && month === "" && day === "") {
        if (rejectEmpty === true) {
            alert(name + "の設定に誤りがあります");
            aspit.setFocus($target_Y);
            return false;
        } else {
            return true;
        }
    }
    if (!aspit.isValidDate(year, month, day)) {
        alert(name + "の設定に誤りがあります");
        aspit.setFocus($target_Y);
        return false;
    }
    if (rejectFuture) {
        //未来日チェック
        if (moment([year - 0, month - 1, day - 0]).isAfter(moment(), "day")) {
            alert(name + "の設定に誤りがあります");
            aspit.setFocus($target_Y);
            return false;
        }
    }
    //最小年・最大年チェック
    minYear = isFinite(minYear) ? minYear : 1900;
    maxYear = isFinite(maxYear) ? maxYear : 2999;
    if (year - 0 < minYear || year - 0 > maxYear) {
        alert(name + "の設定に誤りがあります");
        aspit.setFocus($target_Y);
        return false;
    }
    //OK
    return true;
};

/**
 * 指定されたテキスト要素（idプレフィックス指定）の大小比較（日付順）を行う（※日付妥当性チェックは行わない）。
 *
 * aspit.validateCompareDateByPrefix(idPrefix1, idPrefix2, name)
 *
 * @param {string}  idPrefix1 : 年・月・日のidの共通プレフィックス。
 * @param {string}  idPrefix2 : 年・月・日のidの共通プレフィックス。
 * @param {string}  name      : 判定対象の名称。
 * @returns {boolean} 妥当な場合true。いずれかが未入力の場合もtrue。
 */
function validateCompareDateByPrefix(idPrefix1, idPrefix2, name) {
    return validateCompareDate($("#" + idPrefix1 + "_Y"), $("#" + idPrefix1 + "_M"), $("#" + idPrefix1 + "_D"), $("#" + idPrefix2 + "_Y"), $("#" + idPrefix2 + "_M"), $("#" + idPrefix2 + "_D"), name);
};
// noinspection JSUnusedGlobalSymbols
/**
 * 指定されたテキスト要素の大小比較（日付順）を行う（※日付妥当性チェックは行わない）。
 *
 * aspit.validateCompareDate($target1_Y, $target1_M, $target1_D, $target2_Y, $target2_M, $target2_D, name)
 *
 * @param {object}  $target1_Y : 判定対象のテキスト要素１・年。
 * @param {object}  $target1_M : 判定対象のテキスト要素１・月。
 * @param {object}  $target1_D : 判定対象のテキスト要素１・日。
 * @param {object}  $target2_Y : 判定対象のテキスト要素２・年。
 * @param {object}  $target2_M : 判定対象のテキスト要素２・月。
 * @param {object}  $target2_D : 判定対象のテキスト要素２・日。
 * @param {string}  name       : 判定対象の名称。
 * @returns {boolean} 妥当な場合true。いずれかが未入力の場合もtrue。
 */
function validateCompareDate($target1_Y, $target1_M, $target1_D, $target2_Y, $target2_M, $target2_D, name) {
    var value1_Y = $target1_Y.val();
    var value1_M = $target1_M.val();
    var value1_D = $target1_D.val();
    var value2_Y = $target2_Y.val();
    var value2_M = $target2_M.val();
    var value2_D = $target2_D.val();
    if ((value1_Y === "" && value1_M === "" && value1_D === "") || (value2_Y === "" && value2_M === "" && value2_D === "")) {
        return true;
    }
    var moment1 = moment([value1_Y - 0, value1_M - 1, value1_D - 0]);
    var moment2 = moment([value2_Y - 0, value2_M - 1, value2_D - 0]);
    if (moment1.isAfter(moment2, "day")) {
        alert(name + "の設定に誤りがあります");
        aspit.setFocus($target1_Y);
        return false;
    }
    return true;
};
