/*global searchForm: false */
/*global URL_LOAD_VIEW02: false */
/*global URL_LOAD_VIEW03: false */
/*global URL_UPDATE: false */
/*global URL_UPDATE_CHECK: false */


var dateUpdateDateFrom;
var dateUpdateDateTo;
var dateLimitDateTo;
/**
 * 検索条件フォームの要素定義
 *
 * @typedef {Object} searchForm
 * @property {Object} pageLimit
 */

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version  Rev 17.12.5  No.17_002 電子帳簿保存（s-599） 新規作成 by 松尾
 */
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
            case "img_selFrom_calender":
                //更新日付(From)（抽出条件コンテンツ・カレンダー） '%>
                dateUpdateDateFrom.openCalendar();
                break;
            case "img_selTo_calender":
                //更新日付(To)（抽出条件コンテンツ・カレンダー） '%>
                dateUpdateDateTo.openCalendar();
                break;
            case "img_selLimit_calender":
                //更新日付(To)（抽出条件コンテンツ・カレンダー） '%>
                dateLimitDateTo.openCalendar();
                break;
            case "commandKaikakeShogo":
                //検索（要求部その他）
                $('#touroku').submit();
                break;
            case "file_add_icon":
	        	if($('div.file-grouop').length < 3){
	    	    	var newFile = $(this).parent().clone();
	    	    	newFile.find('input').val('');
	    	        $(this).parent().parent().append(newFile);
	        	}else{
	        		alert('添付ファイルは3つまでです。')
	        	}
	        	break;
            case 'buttonBackToMenu':
            	if(confirm('投稿処理を終了します。よろしいですか？')){
            		$('#fileDestroy').submit();
            		$('#backForm').submit();
            	}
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

    dateLimitDateTo = aspit.getDateObj("selLimit", "回答期限");
    dateLimitDateTo.minYear = MIN_YEAR;
    dateLimitDateTo.maxYear = MAX_YEAR;
    dateLimitDateTo.layerLevel = 1;

    //検索フォーム：更新日付・From～To
    $(document).on("change", "[id^=selFrom]", dateUpdateDateFrom.setWeekName);
  	$(document).on("change", "[id^=selTo]", dateUpdateDateTo.setWeekName);
  	$(document).on("change", "[id^=selLimit]", dateLimitDateTo.setWeekName);

    dateUpdateDateFrom.setWeekName();
    dateUpdateDateTo.setWeekName();
    dateLimitDateTo.setWeekName();


	$('#touroku').submit(function(){
		SetSelToukousakiBySelectBox();
		if(!afValidateTourokuForm()){
			return false;
		}
		// 投稿先がパターン選択されてから変更されている場合
		var patternCd = $('#patternSelect').val();
		var patternName = $('#patternSelect option:selected').text();
		var changeFlag = $('input[name="hidChangeToukousakiFlag"]').val();
		if (patternCd != '00000000' && changeFlag == '1') {
			if (confirm('投稿先パターン「' + patternName + '」から投稿先が変更されています。よろしいですか？')) {
				$('#patternSelect').val('00000000');
			} else {
				return false;
			}
		}
	});

	//アイコンをクリックした場合は、ファイル選択をクリックした挙動とする
    $(document).on('click', '.file_select_icon', function() {
        $('.fileupload-form').eq($('.file_select_icon').index(this)).find('input[type="file"]').trigger('click');
    });


    $('.fileupload-form').on('submit', function() {
    	var form = this;
    	var formIndex = $('.fileupload-form').index(this);
		// iframe内にレスポンスが返ってきたとき
		$('.iframe').off().on('load', function() {
			var textInput = $('div.file-group').eq(formIndex).find('.fileName');
			if($(form).find('input[type="file"]').val() == ""){
				textInput.val('');
				return;
			}
			textInput.val($(form).find('input[type="file"]').val());
			textInput.val($(form).find('input[type="file"]').prop('files')[0].name);
		});
	});

	// ファイル登録処理の送信
	$(document).on('change','input[type="file"]', function() {
		var textInput = $('div.file-group').eq($('input[type="file"]').index(this)).find('.fileName');

		$(this).parent().find('input[name="hidDelFlg"]').val(0);
		$(this).parent().find('input[name="hidFileName"]').val(textInput.val());

		$(this).parent().submit();
	});

	// ファイル削除を送信する
	$(document).on('click','.clear-btn', function() {
		var textInput = $('div.file-group').eq($('input[type="file"]').index(this)).find('.fileName');

    	var form = $('.fileupload-form').eq($('.clear-btn').index(this));

    	form.find('input[name="hidDelFlg"]').val(1);
    	form.find('input[name="hidFileName"]').val(textInput.val());
    	form.find('input[type="file"]').replaceWith('<input name="fileInput" type="file">');

    	form.submit();
	});

    $('.fileupload-form').on('submit', function() {
    	var form = this;
    	var formIndex = $('.fileupload-form').index(this);
		// iframe内にレスポンスが返ってきたとき
		$('.iframe').off().on('load', function() {
			var textInput = $('div.file-group').eq(formIndex).find('.fileName');
			if($(form).find('input[type="file"]').val() == ""){
				textInput.val('');
				showHideFileButton();
				return;
			}
			textInput.val($(form).find('input[type="file"]').val());
			textInput.val($(form).find('input[type="file"]').prop('files')[0].name);
			showHideFileButton();
		});
	});

    // ワークテーブルの全削除処理
	$('#fileDestroy').on('submit', function(event) {
		event.preventDefault();
		$.post(
				$(this).attr('action'),
				$(this).serializeArray(),
				function(result) {},
				'json'
		);
	});

	// 投稿先パターン選択時処理
	$('#patternSelect').change(function() {
		aspit_portal.openLayerLoadingWait(); //ローディングの表示
		// 投稿先リストの再表示
		reloadToukousakiList($(this).val());
	});

    /**
	 * 投稿先選択ボタン押下時イベント
	 */
	$(document).on('click', '#postselect', function(event){
		// 投稿先選択ボタンクリック
		event.preventDefault();
		$('input[name=hidMotoGamen]').val('0');
		$('input[name=hidSelectMode]').val('0');
//		$('input[name=hidToukouList]').val('');
		$('input[name=hidLayerMovePage]').val('1');
		$('input[name=hidPatternName]').val('');
		$('input[name=hidPatternCd]').val('');
		makeToukouList();
		clearToukousakiSentaku();
		aspit_portal.openLayerLoadingWait(); //ローディングの表示
		$.ajax({
			url: '/' + CLIENT_PHP_BASE + '/portal/bbs/toukousakiSentaku',
			type: 'post',
			data: $('form[name=frmToukousakiSentaku]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			// 投稿先選択画面(レイヤー)の描画
			$('#responseContainer_toukousaki_sentaku').html(response);
			toukousakiSentakuAddEvent();
			toukousakiSentakuCheckToukousakiList();
			changeSetteiMethod();
			// 投稿先選択画面(レイヤー)の表示
			$('#modal-postselect').modal('show');
		}).fail(function(){
			alert("ajax failed");
		}).always(function(){
			aspit_portal.closeLayerLoadingWait(); //ローディングの停止
		});
	});

	/**
	 * パターン修正ボタン押下時イベント
	 */
	$(document).on('click', '#patternTeisei', function(event){
		// パターン修正ボタンクリック
		event.preventDefault();
		$('input[name=hidMotoGamen]').val('1');
		$('input[name=hidSelectMode]').val($('#patternSelect option:selected').data('mode'));
		$('input[name=hidToukouList]').val('');
		$('input[name=hidLayer2MovePage]').val('1');
		$('input[name=hidPatternName]').val($('#patternSelect option:selected').text());
		$('input[name=hidPatternCd]').val($('#patternSelect').val());
		$('input[name=hidLayerPhase]').val('0');
		clearToukousakiSentaku();
		aspit_portal.openLayerLoadingWait(); //ローディングの表示
		$.ajax({
			url: '/' + CLIENT_PHP_BASE + '/portal/bbs/patternTeisei',
			type: 'post',
			data: $('form[name=frmPatternTeisei]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			// パターン修正画面(レイヤー)の描画
			$('#responseContainer_pattern_teisei').html(response);
			patternTeiseiAddEvent();
			// パターン修正画面(レイヤー)の表示
			$('#modal-pattern-edit').modal('show');
		}).fail(function(){
			alert("ajax failed");
		}).always(function(){
			aspit_portal.closeLayerLoadingWait(); //ローディングの停止
		});
	});

	// レイヤ外押下時の確認処理
	$('#modal-postselect').on('show.bs.modal', function(e){
		$('input[name=hidLayerCloseFlag]').val(false);
	});
	$('#modal-postselect').on('hide.bs.modal', function(e){
		if ($('input[name=hidLayerCloseFlag]').val() == "true"){
			return true;
		}
		if (!confirm('投稿先選択処理を終了します。よろしいですか？')) {
			e.preventDefault();
			e.stopImmediatePropagation();
			return false;
		}
	});
	$('#modal-pattern-edit').on('show.bs.modal', function(e){
		$('input[name=hidLayerCloseFlag]').val(false);
	});
	$('#modal-pattern-edit').on('hide.bs.modal', function(e){
		if ($('input[name=hidLayerCloseFlag]').val() == "true"){
			return true;
		}
		if (!confirm('投稿先パターンが設定されていません。中止します。よろしいですか？')) {
			e.preventDefault();
			e.stopImmediatePropagation();
			return false;
		}
	});
	$('#modal-pattern-regist').on('show.bs.modal', function(e){
		$('input[name=hidLayerCloseFlag]').val(false);
	});
	$('#modal-pattern-regist').on('hide.bs.modal', function(e){
		if ($('input[name=hidLayerCloseFlag]').val() == "true") {
			return true;
		}
		if (!confirm('投稿先パターンが設定されていません。中止します。よろしいですか？')) {
			e.preventDefault();
			e.stopImmediatePropagation();
			return false;
		}
	});

	showHideFileButton();

	addEventToukousakiSelectBox();

	changeDisplayPatternTeisei($('#patternSelect').val());

	// 投稿先リストの使用有無のチェックボックス処理
	$(document).on('change', 'span.toukou-wrap input[type=checkbox]',function(){
		var selectObj = $(this).parents('.toukou-wrap').find('select');
		if ($(this).prop('checked')) {
			selectObj.prop('disabled', false);	// disabled解除
		} else {
			selectObj.val([]);	// 選択クリア
			selectObj.prop('disabled', true);	// disabled設定
			$('input[name="hidChangeToukousakiFlag"]').val('1');	// 修正フラグ設定
		}
	});

	// モーダルからモーダルを開いた時にスクロールさせるイベント
	$('.modal').on('hidden.bs.modal', function () {
		if($('.modal.in').size() > 0){
			$('body').addClass('modal-open');
		}
	});
    return true;
}

function afValidateTourokuForm(){
	if(!aspit.validateNotEmpty($(touroku.txtTitle), 'タイトル')){
		return false;
	}

	if(!aspit.validateMaxLength($(touroku.txtTitle), 'タイトル', 100)){
		return false;
	}
	if(!aspit.validateNotEmpty($(touroku.txtNaiyou), '内容')){
		return false;
	}
	if(!aspit.validateMaxLength($(touroku.txtNaiyou), '内容', 2048)){
		return false;
	}

    if (!aspit.validateDateByPrefix("selLimit", "回答期限期間")) {
        return false;
    }
    //更新日付：日付妥当性チェック・大小比較チェック
    //範囲指定
    if (!aspit.validateDateByPrefix("selFrom", "掲載日(開始)", true)) {
        return false;
    }
    if (!aspit.validateDateByPrefix("selTo", "掲載日(終了)", true)) {
        return false;
    }
    if (!aspit.validateCompareDateByPrefix("selFrom", "selTo", "投稿期間")) {
        return false;
    }


    if (!aspit.validateMailAddress($(touroku.txtEMail), "E-mail", 50)) {
        return false;
    }


	if($('input[name="selKigyo"]').val() == '' && $('input[name="selShiire"]').val() == ''
	    	&& $('input[name="selMaker"]').val() == ''){
    	alert('投稿先を選択してください。');
    	return false;
    }


    //チェックOK
    return true;
}

/**
 * 投稿先パターン情報の再表示
 */
function reloadToukousakiPatternArea($patternCd) {
	// ローディング表示は、呼び出し元で行う(連続で呼ばれる時もあるため)
	// aspit_portal.openLayerLoadingWait(); //ローディングの表示
	$('.dispToukousaki').empty();
	$.ajax({
		url: '/' + CLIENT_PHP_BASE + '/portal/bbs/reloadSelToukouPtn/'+$patternCd,
		type: 'post',
		data: $('form').serializeArray(),
		dataType: 'html'
	}).done(function(response){
		// 投稿先パターンリストの再描画
		$('#patternSelect').html(response);
		// 投稿先リストの再選択
		reloadToukousakiList($patternCd);
	}).fail(function(){
		alert("ajax failed");
		// エラーの時だけ、ローディング停止
		aspit_portal.closeLayerLoadingWait(); //ローディングの停止
	});
}

/**
 * 投稿先リストの再表示
 */
function reloadToukousakiList($patternCd) {
	// ローディング表示は、呼び出し元で行う(連続で呼ばれる時もあるため)
	// aspit_portal.openLayerLoadingWait(); //ローディングの表示
	changeDisplayPatternTeisei($patternCd);
	$('.dispToukousaki').empty();
	$.ajax({
		url: '/' + CLIENT_PHP_BASE + '/portal/bbs/reloadSelTargets/'+$patternCd,
		type: 'post',
		data: $('form').serializeArray(),
		dataType: 'html'
	}).done(function(response){
		// 投稿先選択リストの再描画
		$('#toukousakiSelectBox').html(response);
		addEventToukousakiSelectBox();
		SetSelToukousakiBySelectBox();
	}).fail(function(){
		alert("ajax failed");
	}).always(function(){
		aspit_portal.closeLayerLoadingWait(); //ローディングの停止
	});
}

/**
 * 投稿先リストのイベント追加
 */
function addEventToukousakiSelectBox(){
	$('input[name="hidChangeToukousakiFlag"]').val('0');
	$('#dispToukousakiKigyou').change(function() {
		$('input[name="hidChangeToukousakiFlag"]').val('1');
	});
	$('#dispToukousakiShiire').change(function() {
		$('input[name="hidChangeToukousakiFlag"]').val('1');
	});
	$('#dispToukousakiMaker').change(function() {
		$('input[name="hidChangeToukousakiFlag"]').val('1');
	});
}

/**
 * パターン修正ボタンの表示切替
 */
function changeDisplayPatternTeisei($value) {
	if ($value == '00000000') {
		// 未選択時、パターン修正ボタン非表示
		$('#patternTeisei').css('visibility','hidden');
	} else if ($value == '99999999') {
		// 全て選択時、パターン修正ボタン非表示
		$('#patternTeisei').css('visibility','hidden');
	} else {
		// 選択時、パターン修正ボタン表示
		$('#patternTeisei').css('visibility','visible');
	}
}

/**
 * 投稿先パターン情報の再表示(選択有り)
 */
function reloadToukousakiPatternAreaWithSelect() {
	aspit_portal.openLayerLoadingWait(); //ローディングの表示
	$('#patternSelect').val('00000000');
	$('.dispToukousaki').empty();
	$.ajax({
		url: '/' + CLIENT_PHP_BASE + '/portal/bbs/reloadSelTargetsWithSelect/',
		type: 'post',
		data: $('form[name=frmToukousakiSentaku]').serializeArray(),
		dataType: 'html'
	}).done(function(response){
		// 投稿先選択画面を閉じる
		$('input[name=hidLayerCloseFlag]').val(true);
		$('#modal-postselect').modal('hide');
		// 投稿先リストの再選択
		$('#toukousakiSelectBox').html(response);
		addEventToukousakiSelectBox();
		// 未選択時、パターン修正ボタン非表示
		$('#patternTeisei').css('visibility','hidden');
	}).fail(function(){
		alert("ajax failed");
	}).always(function(){
		aspit_portal.closeLayerLoadingWait(); //ローディングの停止
	});
}

/**
 * 投稿先パターン情報の再表示()
 */
function makeToukouList(){
	var patternCode = $('#patternSelect').val();
	var cdObjs = [];	//上位配列
	var tempoObjs = [];		// 店舗配列
	// 企業
	var tmpK = $('#dispToukousakiKigyou').val();
	if (tmpK !== undefined) {
		var tmpKNm = [];
		$('#dispToukousakiKigyou option:selected').each(function() {
			tmpKNm.push($(this).text());
		});
		for (var i in tmpK) {
			if (tmpK[i] != '99999999999999') {
				var cd1 = parseInt(tmpK[i].slice(1,9),10);
				var tcd1 = parseInt(tmpK[i].slice(9,14),10);
				if (tcd1 == '99999'){
					var cdObj = {};		// 上位オブジェクト
					cdObj.cd = '3-' + cd1;		// CD
					cdObj.nm = tmpKNm[i];	// 名称
					cdObjs.push(cdObj);	// 配列に追加
				} else {
					var splitValue2 = tmpKNm[i].split(/\(|\)/);
					var tempoObj = {};		// 店舗オブジェクト
					tempoObj.cd = cd1;		// 上位CD
					tempoObj.nm = splitValue2[1];	// 上位名称
					tempoObj.kbn = '3';		// 企業区分(3:企業本部)
					tempoObj.tcd = tcd1;	// 店舗CD
					tempoObj.tnm = splitValue2[0];	// 店舗名称
					tempoObjs.push(tempoObj);	// 配列に追加
				}
			}
		}
	}
	// 仕入先
	var tmpS = $('#dispToukousakiShiire').val();
	if (tmpS !== undefined) {
		var tmpSNm = [];
		$('#dispToukousakiShiire option:selected').each(function() {
			tmpSNm.push($(this).text());
		});
		for (var i in tmpS) {
			if (tmpS[i] != '99999999999999') {
				var cd1 = parseInt(tmpS[i].slice(1,9),10);
				var tcd1 = parseInt(tmpS[i].slice(9,14),10);
				if (tcd1 == '99999'){
					var cdObj = {};
					cdObj.cd = '2-' + cd1;
					cdObj.nm = tmpSNm[i];
					cdObjs.push(cdObj);
				} else {
					var splitValue2 = tmpSNm[i].split(/\(|\)/);
					var tempoObj = {};
					tempoObj.cd = cd1;
					tempoObj.nm = splitValue2[0];
					tempoObj.kbn = '2';		// 企業区分(2:仕入先)
					tempoObj.tcd = tcd1;
					if (tcd1 == '0') {
						tempoObj.tnm = '営業所選択なし';
					} else {
						tempoObj.tnm = splitValue2[1];
					}
					tempoObjs.push(tempoObj);
				}
			}
		}
	}
	// メーカー
	var tmpM = $('#dispToukousakiMaker').val();
	if (tmpM !== undefined) {
		var tmpMNm = [];
		$('#dispToukousakiMaker option:selected').each(function() {
			tmpMNm.push($(this).text());
		});
		for (var i in tmpM) {
			if (tmpM[i] != '99999999999999') {
				var cd1 = parseInt(tmpM[i].slice(1,9),10);
				var tcd1 = parseInt(tmpM[i].slice(9,14),10);
				var cdObj = {};
				cdObj.cd = '6-' + cd1;
				cdObj.nm = tmpMNm[i];
				cdObjs.push(cdObj);
				var tempoObj = {};		// 店舗オブジェクト
				tempoObj.cd = cd1;		// 上位CD
				tempoObj.nm = tmpMNm[i];	// 上位名称
				tempoObj.kbn = '6';		// 企業区分(3:企業本部)
				tempoObj.tcd = '0';	// 店舗CD
				tempoObj.tnm = '';	// 店舗名称
				tempoObjs.push(tempoObj);	// 配列に追加
			}
		}
	}
	if (cdObjs.length > 0 || tempoObjs.length > 0){
		var objJSON = {};	// 投稿先リストオブジェクト
		objJSON.cds = cdObjs;		// 上位オブジェクト
		objJSON.tempos = tempoObjs;	// 店舗オブジェクト
		$('input[name=hidToukouList]').val(JSON.stringify(objJSON));	// JSON形式に変換
	}
}

/**
 * 投稿先選択画面のクリア処理
 */
function clearToukousakiSentaku() {
	$('#shiireCheck').prop('checked',true);
	$('#fcKigyouCheck').prop('checked',true);
	$('#kigyouCheck').prop('checked',true);
	$('#makerCheck').prop('checked',true);
	$('#shiireCodeFrom').val('');
	$('#shiireCodeTo').val('');
	$('#shiireName').val('');
	$('#eigyoushoCodeFrom').val('');
	$('#eigyoushoCodeTo').val('');
	$('#eigyoushoName').val('');
	$('#torihikiCheck').prop('checked',false);
	$('#kigyouCodeFrom').val('');
	$('#kigyouCodeTo').val('');
	$('#kigyouName').val('');
	$('#tenpoCodeFrom').val('');
	$('#tenpoCodeTo').val('');
	$('#tenpoName').val('');
	$('#makerCodeFrom').val('');
	$('#makerCodeTo').val('');
	$('#makerName').val('');
}

////////// 投稿先選択 //////////

/**
 * 投稿先選択画面のイベント追加
 */
function toukousakiSentakuAddEvent() {
	// レイヤーが表示される度にイベントが付与されるので、各イベントは、off->on

	// 投稿先選択画面の閉じるボタンのクリック時処理
	$(document).off('click', '.sentakuClose');
	$(document).on('click', '.sentakuClose', function(event){
		// 確認
		if (!confirm('投稿先選択処理を終了します。よろしいですか？')) {
			return false;
		}
		// 投稿先選択画面を閉じる
		$('input[name=hidLayerCloseFlag]').val(true);
		$('#modal-postselect').modal('hide');
	});

	// 設定方法チェックボックスのクリック時処理
	$(document).off('change', '#fcKigyouCheck');
	$(document).on('change', '#fcKigyouCheck', function() {
		changeSetteiMethodFcKigyou($(this).prop('checked'));
	});
	$(document).off('change', '#shiireCheck');
	$(document).on('change', '#shiireCheck', function() {
		changeSetteiMethodShiire($(this).prop('checked'));
	});
	$(document).off('change', '#kigyouCheck');
	$(document).on('change', '#kigyouCheck', function() {
		changeSetteiMethodKigyou($(this).prop('checked'));
	});
	$(document).off('change', '#makerCheck');
	$(document).on('change', '#makerCheck', function() {
		changeSetteiMethodMaker($(this).prop('checked'));
	});

	// 検索ボタンのクリック時処理
	$(document).off('click', '.kensaku');
	$(document).on('click', '.kensaku', function(event){
		if (!afValidateKensakuCheck()) {
			return false;
		}
		event.preventDefault();
		// 選択リストクリア
		$('input[name=hidLayerDispNum]').val($('#pageLimit').val());
		$('input[name=hidLayerMovePage]').val('1');
		$('input[name=hidToukouList]').val('');
		callAjaxToukousakiSentaku();
	});

	// 前へ・次へボタンのクリック時処理
	$(document).off('click', '#frmToukousakiSentaku .pagination-button');
	$(document).on('click', '#frmToukousakiSentaku .pagination-button', function(){
		event.preventDefault();
		$('input[name=hidLayerMovePage]').val($(this).data('movepage'));
		toukousakiSentakuMakeToukousakiList();
		callAjaxToukousakiSentaku2();
	});

	// ページ切り替え
	$(document).off('change', '#frmToukousakiSentaku .pageChange');
	$(document).on('change', '#frmToukousakiSentaku .pageChange', function(){
		event.preventDefault();
		$('input[name=hidLayerMovePage]').val($(this).val());
		toukousakiSentakuMakeToukousakiList();
		callAjaxToukousakiSentaku2();
	});

	// 表示件数切り替え
	$(document).off('change', '#frmToukousakiSentaku .displayNumber');
	$(document).on('change', '#frmToukousakiSentaku .displayNumber', function(){
		event.preventDefault();
		$('input[name=hidLayerDispNum]').val($(this).val());
		$('input[name=hidLayerMovePage]').val('1');
		toukousakiSentakuMakeToukousakiList();
		callAjaxToukousakiSentaku2();
	});

	// ページ内全選択処理
	$(document).off('click', '#all_select');
	$(document).on('click', '#all_select', function(event) {
		$('input[name="cd[]"]').prop('checked', true);
		$('input[name="tempo[]"]').prop('checked', true);
		// 上位がチェックされた場合、他のページの下位を検索しチェックする
		toukousakiSentakuMakeToukousakiList();
		callAjaxToukousakiSentaku2();
	});

	// ページ内全選択解除処理
	$(document).off('click', '#all_release');
	$(document).on('click', '#all_release', function(event) {
		$('input[name="cd[]"]').prop('checked', false);
		$('input[name="tempo[]"]').prop('checked', false);
		// ページ内全選択解除で、上位のチェック外された場合は、他のページの下位チェックはそのまま
	});

	// 明細チェックボックス処理
	$(document).off('change', 'input[name="cd[]"]');
	$(document).on('change', 'input[name="cd[]"]', function(event){
		// 上位がチェックされた場合、下位を全てチェック（外した場合は処理無し）
		if ($(this).prop('checked')){
			var num = $(this).data('cd');
			$('.tempo'+ num).prop('checked', true);
			// 上位がチェックされた場合、他のページの下位を検索しチェックする
			toukousakiSentakuMakeToukousakiList();
			callAjaxToukousakiSentaku2();
		} else {
			// チェックを外した場合、非表示のチェックボックスだけ外す
			var num = $(this).data('cd');
			if ($('.tempo'+ num).css('display') == 'none') {
				$('.tempo'+ num).prop('checked', false);
			}
		}
	});
	$(document).off('change', 'input[name="tempo[]"]');
	$(document).on('change', 'input[name="tempo[]"]', function(event){
		// 下位のチェックを外した場合、上位のチェックを外す（チェックした場合処理無し）
		if (!$(this).prop('checked')){
			var num = $(this).data('kbn') + '-' + $(this).data('ucd');	// 企業区分+上位CD
			$('#cd' + num).prop('checked', false);
		}
	});

	// 設定ボタンのクリック時処理
	$(document).off('click', '.settei');
	$(document).on('click', '.settei', function(event){
		toukousakiSentakuMakeToukousakiList();
		if (!toukousakiSentakuInputCheck()) {
			alert('投稿先を選択してください。');
			return false;
		}
		event.preventDefault();
		if ($('#regist').prop('checked') && $('input[name=hidMotoGamen]').val() == '0' ){
			// パターン登録チェック有り
			$('#frmPatternTouroku input[name=hidLayerPhase]').val('0');	// 登録
			// $('input[name=hidTourokuList]').val($('input[name=hidToukouList]').val());
			aspit_portal.openLayerLoadingWait(); //ローディングの表示
			$.ajax({
				url: '/' + CLIENT_PHP_BASE + '/portal/bbs/patternTouroku',
				type: 'post',
				data: $('form[name=frmPatternTouroku]').serializeArray(),
				dataType: 'html'
			}).done(function(response){
				// パターン登録画面(レイヤー)の描画
				$('#responseContainer_pattern_touroku').html(response);
				patternTourokuAddEvent();
				// 投稿先選択画面を閉じる
				$('input[name=hidLayerCloseFlag]').val(true);
				$('#modal-postselect').modal('hide');
				// パターン登録画面(レイヤー)の表示
				$('#modal-pattern-regist').modal('show');
			}).fail(function(){
				alert("ajax failed");
			}).always(function(){
				aspit_portal.closeLayerLoadingWait(); //ローディングの停止
			});
		 } else if ($('input[name=hidMotoGamen]').val() == '1') {
			$('input[name=hidTeiseiList]').val($('input[name=hidToukouList]').val());
			$('input[name=hidLayerPhase]').val('4');	// 再表示
			aspit_portal.openLayerLoadingWait(); //ローディングの表示
			$.ajax({
				url: '/' + CLIENT_PHP_BASE + '/portal/bbs/patternTeisei',
				type: 'post',
				data: $('form[name=frmPatternTeisei]').serializeArray(),
				dataType: 'html'
			}).done(function(response){
				// パターン登録画面(レイヤー)の描画
				$('#responseContainer_pattern_teisei').html(response);
				patternTourokuAddEvent();
				// 投稿先選択画面を閉じる
				$('input[name=hidLayerCloseFlag]').val(true);
				$('#modal-postselect').modal('hide');
				// パターン修正画面(レイヤー)の表示
				$('#modal-pattern-edit').modal('show');
			}).fail(function(){
				alert("ajax failed");
			}).always(function(){
				aspit_portal.closeLayerLoadingWait(); //ローディングの停止
			});
		 } else {
			// パターン登録チェック無し
			// 投稿先リストを再構築、設定した投稿先を選択状態に
			SetSelToukousaki($('input[name=hidToukouList]').val());
			reloadToukousakiPatternAreaWithSelect();
		}

	});

    //フォーム要素のキーボード処理
	$("#condition input").complete( function (keyboardEvent) {
		onEnterAction(this);
    });
}

/**
 * フォーム要素でのEnter押下時処理。
 *
 * @param vObj 該当のフォーム要素
 */
function onEnterAction(vObj) {
    switch (vObj.name) {
		// 企業
        case "apintKigyouCodeFrom":
			frmToukousakiSentaku.apintKigyouCodeTo.focus();
            break;
		case "apintKigyouCodeTo":
			frmToukousakiSentaku.apstrKigyouMeisho.focus();
            break;
		case "apstrKigyouMeisho":
			if (frmToukousakiSentaku.apintTenpoCodeFrom === undefined) {
				// 選択リストクリア、検索
				$('input[name=hidToukouList]').val('');
				callAjaxToukousakiSentaku();
			} else {
				frmToukousakiSentaku.apintTenpoCodeFrom.focus();	// 店舗へ
			}
			break;
		// 店舗
		case "apintTenpoCodeFrom":
			frmToukousakiSentaku.apintTenpoCodeTo.focus();
            break;
		case "apintTenpoCodeTo":
			frmToukousakiSentaku.apstrTenpoMeisho.focus();
            break;
		case "apstrTenpoMeisho":
			if (frmToukousakiSentaku.makerCheck.checked) {
				frmToukousakiSentaku.apintMakerCodeFrom.focus();	// メーカーへ
			} else {
				// 選択リストクリア、検索
				$('input[name=hidToukouList]').val('');
				callAjaxToukousakiSentaku();
			}
			break;
		// 仕入先
		case "apintShiireCodeFrom":
			frmToukousakiSentaku.apintShiireCodeTo.focus();
            break;
		case "apintShiireCodeTo":
			frmToukousakiSentaku.apstrShiireMeisho.focus();
            break;
		case "apstrShiireMeisho":
			frmToukousakiSentaku.apintEigyoushoCodeFrom.focus();	// 営業所へ
			break;
		// 営業所
		case "apintEigyoushoCodeFrom":
			frmToukousakiSentaku.apintEigyoushoCodeTo.focus();
            break;
		case "apintEigyoushoCodeTo":
			frmToukousakiSentaku.apstrEigyoushoMeisho.focus();
            break;
		case "apstrEigyoushoMeisho":
			if (frmToukousakiSentaku.fcKigyouCheck === undefined) {
				// 選択リストクリア、検索
				$('input[name=hidToukouList]').val('');
				callAjaxToukousakiSentaku();
			} else if (frmToukousakiSentaku.fcKigyouCheck.checked) {
				frmToukousakiSentaku.apintKigyouCodeFrom.focus();
			} else {
			// 選択リストクリア、検索
				$('input[name=hidToukouList]').val('');
				callAjaxToukousakiSentaku();
			}
			break;
		// メーカー
		case "apintMakerCodeFrom":
			frmToukousakiSentaku.apintMakerCodeTo.focus();
			break;
		case "apintMakerCodeTo":
			frmToukousakiSentaku.apstrMakerMeisho.focus();
            break;
		case "apstrMakerMeisho":
			// 選択リストクリア、検索
			$('input[name=hidToukouList]').val('');
			callAjaxToukousakiSentaku();
			break;
    }
}

/**
 * 投稿先選択画面のajax処理
 */
function callAjaxToukousakiSentaku() {
	aspit_portal.openLayerLoadingWait(); //ローディングの表示
	$.ajax({
		url: '/' + CLIENT_PHP_BASE + '/portal/bbs/toukousakiSentaku',
		type: 'post',
		data: $('form[name=frmToukousakiSentaku]').serializeArray(),
		dataType: 'html'
	}).done(function(response){
		$("#responseContainer_toukousaki_sentaku").html(response);
		changeSetteiMethod();
		toukousakiSentakuCheckToukousakiList();
		toukousakiSentakuAddEvent();
	}).fail(function(){
		alert("ajax failed");
	}).always(function(){
		aspit_portal.closeLayerLoadingWait(); //ローディングの停止
	});
}

function callAjaxToukousakiSentaku2() {
	aspit_portal.openLayerLoadingWait(); //ローディングの表示
	$.ajax({
		url: '/' + CLIENT_PHP_BASE + '/portal/bbs/toukousakiSentakuReloaded',
		type: 'post',
		data: $('form[name=frmToukousakiSentaku]').serializeArray(),
		dataType: 'html'
	}).done(function(response){
		$("#responseContainer_toukousaki_sentaku").html(response);
		// ctp外に有るため
		$('input[name=hidToukouList]').val($('input[name=hidTemp]').val());
		changeSetteiMethod();
		toukousakiSentakuCheckToukousakiList();
		toukousakiSentakuAddEvent();
		$('input[name=hidTemp]').val('');
	}).fail(function(){
		alert("ajax failed");
	}).always(function(){
		aspit_portal.closeLayerLoadingWait(); //ローディングの停止
	});
}

/**
 * 検索時の入力チェック
 */
function afValidateKensakuCheck(){
	// シングル、ダブルクォートの除去
	if (!(frmToukousakiSentaku.apstrKigyouMeisho === undefined)) {
		var value1 = aspit.convertByRule($(frmToukousakiSentaku.apstrKigyouMeisho).val(), ["removeQuote"]);
		$(frmToukousakiSentaku.apstrKigyouMeisho).val(value1);
	}
	if (!(frmToukousakiSentaku.apstrTenpoMeisho === undefined)) {
		var value2 = aspit.convertByRule($(frmToukousakiSentaku.apstrTenpoMeisho).val(), ["removeQuote"]);
		$(frmToukousakiSentaku.apstrTenpoMeisho).val(value2);
	}
	if (!(frmToukousakiSentaku.apstrShiireMeisho === undefined)) {
		var value3 = aspit.convertByRule($(frmToukousakiSentaku.apstrShiireMeisho).val(), ["removeQuote"]);
		$(frmToukousakiSentaku.apstrShiireMeisho).val(value3);
	}
	if (!(frmToukousakiSentaku.apstrEigyoushoMeisho === undefined)) {
		var value4 = aspit.convertByRule($(frmToukousakiSentaku.apstrEigyoushoMeisho).val(), ["removeQuote"]);
		$(frmToukousakiSentaku.apstrEigyoushoMeisho).val(value4);
	}
	if (!(frmToukousakiSentaku.apstrMakerMeisho === undefined)) {
		var value5 = aspit.convertByRule($(frmToukousakiSentaku.apstrMakerMeisho).val(), ["removeQuote"]);
		$(frmToukousakiSentaku.apstrMakerMeisho).val(value5);
	}

	// 数値チェック
	if (!(frmToukousakiSentaku.apintKigyouCodeFrom === undefined)) {
		if (!aspit.validateNumeric($(frmToukousakiSentaku.apintKigyouCodeFrom),'企業コード',8)) {
			return false;
		}
		if (!aspit.validateNumeric($(frmToukousakiSentaku.apintKigyouCodeTo),'企業コード',8)) {
			return false;
		}
	}
	if (!(frmToukousakiSentaku.apintTenpoCodeFrom === undefined)) {
		if (!aspit.validateNumeric($(frmToukousakiSentaku.apintTenpoCodeFrom),'店舗コード',4)) {
			return false;
		}
		if (!aspit.validateNumeric($(frmToukousakiSentaku.apintTenpoCodeTo),'店舗コード',4)) {
			return false;
		}
	}
	if (!(frmToukousakiSentaku.apintShiireCodeFrom === undefined)) {
		if (!aspit.validateNumeric($(frmToukousakiSentaku.apintShiireCodeFrom),'仕入先コード',8)) {
			return false;
		}
		if (!aspit.validateNumeric($(frmToukousakiSentaku.apintShiireCodeTo),'仕入先コード',8)) {
			return false;
		}
	}
	if (!(frmToukousakiSentaku.apintEigyoushoCodeFrom === undefined)) {
		if (!aspit.validateNumeric($(frmToukousakiSentaku.apintEigyoushoCodeFrom),'営業所コード',4)) {
			return false;
		}
		if (!aspit.validateNumeric($(frmToukousakiSentaku.apintEigyoushoCodeTo),'営業所コード',4)) {
			return false;
		}
	}
	if (!(frmToukousakiSentaku.apintMakerCodeFrom === undefined)) {
		if (!aspit.validateNumeric($(frmToukousakiSentaku.apintMakerCodeFrom),'メーカーコード',8)) {
			return false;
		}
		if (!aspit.validateNumeric($(frmToukousakiSentaku.apintMakerCodeTo),'メーカーコード',8)) {
			return false;
		}
	}

	// FromToの大小比較
	if (!aspit.validateCompareNumeric($(frmToukousakiSentaku.apintKigyouCodeFrom),
			$(frmToukousakiSentaku.apintKigyouCodeTo), '企業コード')){
		return false;
	}
	if (!aspit.validateCompareNumeric($(frmToukousakiSentaku.apintTenpoCodeFrom),
			$(frmToukousakiSentaku.apintTenpoCodeTo), '店舗コード')){
		return false;
	}
	if (!aspit.validateCompareNumeric($(frmToukousakiSentaku.apintShiireCodeFrom),
			$(frmToukousakiSentaku.apintShiireCodeTo), '仕入先コード')){
		return false;
	}
	if (!aspit.validateCompareNumeric($(frmToukousakiSentaku.apintEigyoushoCodeFrom),
			$(frmToukousakiSentaku.apintEigyoushoCodeTo), '営業所コード')){
		return false;
	}
	if (!aspit.validateCompareNumeric($(frmToukousakiSentaku.apintMakerCodeFrom),
			$(frmToukousakiSentaku.apintMakerCodeTo), 'メーカーコード')){
		return false;
	}

	// 設定方法
	if (!(frmToukousakiSentaku.apbolFCKigyou === undefined)) {
		var value6 = $('#fcKigyouCheck').prop('checked');
		var value7 = $('#shiireCheck').prop('checked');
		if (!value6 && !value7) {
			alert('設定方法をチェックしてください。');
			return false;
		}
	}
	if (!(frmToukousakiSentaku.apbolKigyou === undefined)) {
		var value8 = $('#kigyouCheck').prop('checked');
		var value9 = $('#makerCheck').prop('checked');
		if (!value8 && !value9) {
			alert('設定方法をチェックしてください。');
			return false;
		}
	}

    //チェックOK
    return true;
}

/**
 * 投稿先選択画面用バリデーション
 */
function toukousakiSentakuInputCheck() {
	var lst = $('input[name=hidToukouList]').val();
	var chks = $('input[name="tempo[]"]:checked');
	// 選択リスト無し、かつ、チェック無し
	if (lst == '' && chks.length == 0) {
		return false;
	}
	if (lst != '') {
		// 元データ有
		var obj = JSON.parse(lst);
		var tempos = []
		tempos = obj.tempos;
		// 99999だけかチェック
		if (tempos.length > 0) {
			for(var i = 0; i < tempos.length; i++){
				if (tempos[i].tcd != 99999) {
					// 99999以外
					return true;
				}
			}
			return false;
		}
	}
	return true;
}

/**
 * 投稿先選択リストの作成
 */
function toukousakiSentakuMakeToukousakiList() {
	var bkCds = [];
	var bkTempos = [];
	// 元データの処理(チェック外れの削除)
	var bkJSON = $('input[name=hidToukouList]').val();
	if (bkJSON != '') {
		// 元データ有
		var bkObjJSON = JSON.parse(bkJSON);		// オブジェクトに変換
		bkCds = bkObjJSON.cds;				// 上位リスト
		// チェックが外れたものを除く
		var noCds = $('input[name="cd[]"]:not(:checked)');	// チェック無しを取得
		if (noCds.length > 0) {
			var bkCds2 = bkCds;
			noCds.each(function(i, elem) {
				bkCds2 = bkCds2.filter(function( cd ){
					return (cd.cd != $(elem).data('cd'));	// チェック無しを除外
				});
			});
			bkCds = bkCds2;
		}
		// チェックが外れたものを除く
		bkTempos = bkObjJSON.tempos;		// 店舗リスト
		var noTempos = $('input[name="tempo[]"]:not(:checked)');	// チェック無しを取得
		if (noTempos.length > 0) {
			var bkTempos2 = bkTempos;
			noTempos.each(function(i, elem) {
				bkTempos2 = bkTempos2.filter( function( tempo ){
					return (tempo.cd != $(elem).data('ucd')
							|| tempo.tcd != $(elem).data('tcd'));	// チェック無しを除外
				});
			});
			bkTempos = bkTempos2;
		}
	}

	// 企業/仕入先/メーカーリスト
	var cds = $('input[name="cd[]"]:checked');
	var cdObjs = [];	//上位配列
	if (cds.length > 0) {
		cds.each(function(i, elem) {
			var cdObj = {};		// 上位オブジェクト
			cdObj.cd = $(elem).data('cd');	// CD
			cdObj.nm = $(elem).data('nm');	// 名称
			cdObjs.push(cdObj);	// 配列に追加
		});
	}
	// 店舗/営業所リスト
	var tempos = $('input[name="tempo[]"]:checked');
	var tempoObjs = [];		// 店舗配列
	if (tempos.length > 0) {
		tempos.each(function(i, elem) {
			var tempoObj = {};		// 店舗オブジェクト
			tempoObj.cd = $(elem).data('ucd');	// 上位CD
			tempoObj.nm = $(elem).data('unm');	// 上位名称
			tempoObj.kbn = $(elem).data('kbn');	// 企業区分
			tempoObj.tcd = $(elem).data('tcd');	// 店舗CD
			tempoObj.tnm = $(elem).val();		// 店舗名称
			tempoObjs.push(tempoObj);	// 配列に追加
		});
	}

	var objJSON = {};	// 投稿先リストオブジェクト
	if (cdObjs.length > 0 || tempoObjs.length > 0) {
		if (bkJSON == '') {
			// 元データ無し
			objJSON.cds = cdObjs;		// 上位オブジェクト
			objJSON.tempos = tempoObjs;	// 店舗オブジェクト
			$('input[name=hidToukouList]').val(JSON.stringify(objJSON));	// JSON形式に変換
		} else {
			// 元データ有り
			var bkCds3 = bkCds.concat(cdObjs);
			var bkTempos3 = bkTempos.concat(tempoObjs);
			objJSON.cds = bkCds3.filter(distinct(['cd']));				// 重複を除いた上位リスト
			objJSON.tempos = bkTempos3.filter(distinct(['cd','tcd']));	// 重複を除いた店舗リスト
			objJSON.tempos.sort(function(x, y){
				return x.kbn - y.kbn || x.cd - y.cd || x.tcd - y.tcd;
			});
			$('input[name=hidToukouList]').val(JSON.stringify(objJSON));	// JSON形式に変換
		}
	} else if (bkCds.length > 0 || bkTempos.length > 0) {
		// 元データを格納
		objJSON.cds = bkCds;		// 上位オブジェクト
		objJSON.tempos = bkTempos;	// 店舗オブジェクト
		$('input[name=hidToukouList]').val(JSON.stringify(objJSON));	// JSON形式に変換
	} else {
		$('input[name=hidToukouList]').val('');
	}
}

/**
 * 配列に対して重複を除く
 * @param fields distinctする対象のフィールドの名前を配列で
 * @return filterメソッドに渡すためのfunctionを返す
 */
function distinct(fieldNames) {
	var self = this;
	return function(item, i, arr) {
		return i == indexOf(arr, item, equalsAllFields)
	}
	// arrのなかにobjが含まれていればそのインデックス番号を返す
	// 探し方はcomparatorを使って探す
	function indexOf(arr, obj, comparator) {
	  	for(var index in arr) {
			if(comparator(obj, arr[index]) == true) return index;
	  	}
	  	return -1;
	}
	// オブジェクトaとbが fieldNamesに当てられたプロパティーを比較して同じであればtrueを返す
	function equalsAllFields(a, b) {
	  	for(var i in fieldNames) {
			var f = fieldNames[i];
			if(a[f] !== b[f]) return false;
	  	}
	  	return true;
	}
}

/**
 * 投稿先リストの再チェック
 */
function toukousakiSentakuCheckToukousakiList() {
	var strJSON = $('input[name=hidToukouList]').val();
	if (strJSON != '') {
		// 企業/仕入先/メーカーリスト
		var obj = JSON.parse(strJSON);
		if (typeof obj.cds !== 'undefined' && obj.cds.length > 0) {
			$.each(obj.cds, function(i, cd) {
				$('#cd' + cd.cd).prop('checked', true);
				$('[id^="tempo' + cd.cd + '-"]').prop('checked', true);
			});
		}
		// 店舗リスト
		if (typeof obj.tempos !== 'undefined' && obj.tempos.length > 0) {
			$.each(obj.tempos, function(i, tempo) {
				$('#tempo' + tempo.kbn + '-' + tempo.cd + '-' + tempo.tcd).prop('checked', true);
			});
		}
	}
}

/**
 * 設定方法による入力制御
 */
function changeSetteiMethod(){
	if (!(frmToukousakiSentaku.apbolFCKigyou === undefined)) {
		changeSetteiMethodFcKigyou($('#fcKigyouCheck').prop('checked'));
		changeSetteiMethodShiire($('#shiireCheck').prop('checked'));
	} else if (!(frmToukousakiSentaku.apbolKigyou === undefined)) {
		changeSetteiMethodKigyou($('#kigyouCheck').prop('checked'));
		changeSetteiMethodMaker($('#makerCheck').prop('checked'));
	}
}
function changeSetteiMethodFcKigyou(flag) {
	if (flag) {
		$("#kigyouCodeFrom").removeAttr("disabled", "disabled");
		$("#kigyouCodeFrom").removeClass("txtDisabled");
		$("#kigyouCodeTo").removeAttr("disabled", "disabled");
		$("#kigyouCodeTo").removeClass("txtDisabled");
		$("#kigyouName").removeAttr("disabled", "disabled");
		$("#kigyouName").removeClass("txtDisabled");
	} else {
		$("#kigyouCodeFrom").attr("disabled", "disabled");
		$("#kigyouCodeFrom").addClass("txtDisabled");
		$("#kigyouCodeFrom").val('');
		$("#kigyouCodeTo").attr("disabled", "disabled");
		$("#kigyouCodeTo").addClass("txtDisabled");
		$("#kigyouCodeTo").val('');
		$("#kigyouName").attr("disabled", "disabled");
		$("#kigyouName").addClass("txtDisabled");
		$("#kigyouName").val('');
	}
}
function changeSetteiMethodShiire(flag) {
	if (flag) {
		$("#shiireCodeFrom").removeAttr("disabled", "disabled");
		$("#shiireCodeFrom").removeClass("txtDisabled");
		$("#shiireCodeTo").removeAttr("disabled", "disabled");
		$("#shiireCodeTo").removeClass("txtDisabled");
		$("#shiireName").removeAttr("disabled", "disabled");
		$("#shiireName").removeClass("txtDisabled");
		$("#eigyoushoCodeFrom").removeAttr("disabled", "disabled");
		$("#eigyoushoCodeFrom").removeClass("txtDisabled");
		$("#eigyoushoCodeTo").removeAttr("disabled", "disabled");
		$("#eigyoushoCodeTo").removeClass("txtDisabled");
		$("#eigyoushoName").removeAttr("disabled", "disabled");
		$("#eigyoushoName").removeClass("txtDisabled");
		$("#torihikiCheck").removeAttr("disabled", "disabled");
	} else {
		$("#shiireCodeFrom").attr("disabled", "disabled");
		$("#shiireCodeFrom").addClass("txtDisabled");
		$("#shiireCodeFrom").val('');
		$("#shiireCodeTo").attr("disabled", "disabled");
		$("#shiireCodeTo").addClass("txtDisabled");
		$("#shiireCodeTo").val('');
		$("#shiireName").attr("disabled", "disabled");
		$("#shiireName").addClass("txtDisabled");
		$("#shiireName").val('');
		$("#eigyoushoCodeFrom").attr("disabled", "disabled");
		$("#eigyoushoCodeFrom").addClass("txtDisabled");
		$("#eigyoushoCodeFrom").val('');
		$("#eigyoushoCodeTo").attr("disabled", "disabled");
		$("#eigyoushoCodeTo").addClass("txtDisabled");
		$("#eigyoushoCodeTo").val('');
		$("#eigyoushoName").attr("disabled", "disabled");
		$("#eigyoushoName").addClass("txtDisabled");
		$("#eigyoushoName").val('');
		$("#torihikiCheck").attr("disabled", "disabled");
	}
}
function changeSetteiMethodKigyou(flag) {
	if (flag) {
		$("#kigyouCodeFrom").removeAttr("disabled", "disabled");
		$("#kigyouCodeFrom").removeClass("txtDisabled");
		$("#kigyouCodeTo").removeAttr("disabled", "disabled");
		$("#kigyouCodeTo").removeClass("txtDisabled");
		$("#kigyouName").removeAttr("disabled", "disabled");
		$("#kigyouName").removeClass("txtDisabled");
		$("#tenpoCodeFrom").removeAttr("disabled", "disabled");
		$("#tenpoCodeFrom").removeClass("txtDisabled");
		$("#tenpoCodeTo").removeAttr("disabled", "disabled");
		$("#tenpoCodeTo").removeClass("txtDisabled");
		$("#tenpoName").removeAttr("disabled", "disabled");
		$("#tenpoName").removeClass("txtDisabled");
	} else {
		$("#kigyouCodeFrom").attr("disabled", "disabled");
		$("#kigyouCodeFrom").addClass("txtDisabled");
		$("#kigyouCodeFrom").val('');
		$("#kigyouCodeTo").attr("disabled", "disabled");
		$("#kigyouCodeTo").addClass("txtDisabled");
		$("#kigyouCodeTo").val('');
		$("#kigyouName").attr("disabled", "disabled");
		$("#kigyouName").addClass("txtDisabled");
		$("#kigyouName").val('');
		$("#tenpoCodeFrom").attr("disabled", "disabled");
		$("#tenpoCodeFrom").addClass("txtDisabled");
		$("#tenpoCodeFrom").val('');
		$("#tenpoCodeTo").attr("disabled", "disabled");
		$("#tenpoCodeTo").addClass("txtDisabled");
		$("#tenpoCodeTo").val('');
		$("#tenpoName").attr("disabled", "disabled");
		$("#tenpoName").addClass("txtDisabled");
		$("#tenpoName").val('');

	}
}
function changeSetteiMethodMaker(flag) {
	if (flag) {
		$("#makerCodeFrom").removeAttr("disabled", "disabled");
		$("#makerCodeFrom").removeClass("txtDisabled");
		$("#makerCodeTo").removeAttr("disabled", "disabled");
		$("#makerCodeTo").removeClass("txtDisabled");
		$("#makerName").removeAttr("disabled", "disabled");
		$("#makerName").removeClass("txtDisabled");
	} else {
		$("#makerCodeFrom").attr("disabled", "disabled");
		$("#makerCodeFrom").addClass("txtDisabled");
		$("#makerCodeFrom").val('');
		$("#makerCodeTo").attr("disabled", "disabled");
		$("#makerCodeTo").addClass("txtDisabled");
		$("#makerCodeTo").val('');
		$("#makerName").attr("disabled", "disabled");
		$("#makerName").addClass("txtDisabled");
		$("#makerName").val('');
	}
}

////////// 投稿先パターン登録 //////////

/**
 * 投稿先パターン登録画面のイベント追加
 */
function patternTourokuAddEvent() {
	// レイヤーが表示される度にイベントが付与されるので、各イベントは、off->on

	// 投稿先パターン登録画面の閉じるボタンのクリック時処理
	$(document).off('click', '.pattenTourokuClose');
	$(document).on('click', '.pattenTourokuClose', function(event){
		// 確認
		if (!confirm('投稿先パターンが設定されていません。中止します。よろしいですか？')) {
			return false;
		}
		// 投稿先パターン登録画面を閉じる
		$('input[name=hidLayerCloseFlag]').val(true);
		$('#modal-pattern-regist').modal('hide');
	});

	// 前へ・次へボタンのクリック時処理
	$(document).off('click', '#frmPatternTouroku .pagination-button');
	$(document).on('click', '#frmPatternTouroku .pagination-button', function(){
		event.preventDefault();
		$('#frmPatternTouroku input[name=hidLayer2MovePage]').val($(this).data('movepage'));
		callAjaxPatternTouroku();
	});

	// ページ切り替え
	$(document).off('change', '#frmPatternTouroku .pageChange');
	$(document).on('change', '#frmPatternTouroku .pageChange', function(){
		event.preventDefault();
		$('#frmPatternTouroku input[name=hidLayer2MovePage]').val($(this).val());
		callAjaxPatternTouroku();
	});

	// 表示件数切り替え
	$(document).off('change', '#frmPatternTouroku .displayNumber');
	$(document).on('change', '#frmPatternTouroku .displayNumber', function(){
		event.preventDefault();
		$('#frmPatternTouroku input[name=hidLayer2DispNum]').val($(this).val());
		$('#frmPatternTouroku input[name=hidLayer2MovePage]').val('1');
		callAjaxPatternTouroku();
	});

	// 投稿先選択ボタンのクリック時処理
	$(document).off('click', '#frmPatternTouroku .toukousakiSentaku');
	$(document).on('click', '#frmPatternTouroku .toukousakiSentaku', function(event){
		aspit_portal.openLayerLoadingWait(); //ローディングの表示
		$('#frmPatternTouroku input[name=hidPatternName]').val($('#apstrPatternName').val());
		$.ajax({
			url: '/' + CLIENT_PHP_BASE + '/portal/bbs/toukousakiSentaku',
			type: 'post',
			data: $('form[name=frmToukousakiSentaku]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			// 投稿先選択画面(レイヤー)の描画
			$('#responseContainer_toukousaki_sentaku').html(response);
			toukousakiSentakuAddEvent();
			changeSetteiMethod();
			toukousakiSentakuCheckToukousakiList();
			// パターン登録画面(レイヤー)を閉じる
			$('input[name=hidLayerCloseFlag]').val(true);
			$('#modal-pattern-regist').modal('hide');
			// 投稿先選択画面の表示
			$('#modal-postselect').modal('show');
		}).fail(function(){
			alert("ajax failed");
		}).always(function(){
			aspit_portal.closeLayerLoadingWait(); //ローディングの停止
		});
	});

	// パターン登録ボタンのクリック時処理
	$(document).off('click', '.patternTouroku');
	$(document).on('click', '.patternTouroku', function(event){
		if (!patternTourokuInputCheck()) {
			return false;
		}
		if (!confirm('投稿先パターンを登録します。よろしいですか？')) {
			return false;
		}
		$('input[name=hidLayerPhase]').val('1');	// 登録
		SetSelToukousaki($('input[name=hidToukouList]').val());
		event.preventDefault();
		aspit_portal.openLayerLoadingWait(); //ローディングの表示
		$.ajax({
			url: '/' + CLIENT_PHP_BASE + '/portal/bbs/patternTouroku',
			type: 'post',
			data: $('form[name=frmPatternTouroku]').serializeArray()
		}).done(function(data,status,jqXHR){
			// 登録/訂正画面への投稿先パターンの反映
			reloadToukousakiPatternArea(data.patternCd);
			// 投稿先パターン登録画面を閉じる
			$('input[name=hidLayerCloseFlag]').val(true);
			$('#modal-pattern-regist').modal('hide');
		}).fail(function(){
			alert("ajax failed");
			// エラーの時だけ、ローディング停止
			aspit_portal.closeLayerLoadingWait(); //ローディングの停止
		});
	});
}

/**
 * 投稿先パターン登録画面のajax処理
 */
function callAjaxPatternTouroku() {
	aspit_portal.openLayerLoadingWait(); //ローディングの表示
	$('#frmPatternTouroku input[name=hidPatternName]').val($('#apstrPatternName').val());
	$.ajax({
		url: '/' + CLIENT_PHP_BASE + '/portal/bbs/patternTouroku',
		type: 'post',
		data: $('form[name=frmPatternTouroku]').serializeArray(),
		dataType: 'html'
	}).done(function(response){
		$('#responseContainer_pattern_touroku').html(response);
	}).fail(function(){
		alert("ajax failed");
	}).always(function(){
		aspit_portal.closeLayerLoadingWait(); //ローディングの停止
	});
}

/**
 * 投稿先パターン登録画面用バリデーション
 */
function patternTourokuInputCheck() {
	if(!aspit.validateNotEmpty($(frmPatternTouroku.apstrPatternName), '投稿先パターン名')){
		return false;
	}

	if(!aspit.validateMaxLength($(frmPatternTouroku.apstrPatternName), '投稿先パターン名', 20)){
		return false;
	}
	return true;
}

////////// 投稿先パターン修正 //////////

/**
 * 投稿先パターン修正画面のイベント追加
 */
function patternTeiseiAddEvent() {
	// レイヤーが表示される度にイベントが付与されるので、各イベントは、off->on

	// 投稿先パターン修正画面の閉じるボタンのクリック時処理
	$(document).off('click', '.pattenTeiseiClose');
	$(document).on('click', '.pattenTeiseiClose', function(event){
		// 確認
		if (!confirm('投稿先パターンが設定されていません。中止します。よろしいですか？')) {
			return false;
		}
		// 投稿先パターン登録画面を閉じる
		$('input[name=hidLayerCloseFlag]').val(true);
		$('#modal-pattern-edit').modal('hide');
	});

	// 前へ・次へボタンのクリック時処理
	$(document).off('click', '#frmPatternTeisei .pagination-button');
	$(document).on('click', '#frmPatternTeisei .pagination-button', function(){
		event.preventDefault();
		$('#frmPatternTeisei input[name=hidLayer3MovePage]').val($(this).data('movepage'));
		callAjaxPatternTeisei();
	});

	// ページ切り替え
	$(document).off('change', '#frmPatternTeisei .pageChange');
	$(document).on('change', '#frmPatternTeisei .pageChange', function(){
		event.preventDefault();
		$('#frmPatternTeisei input[name=hidLayer3MovePage]').val($(this).val());
		callAjaxPatternTeisei();
	});

	// 表示件数切り替え
	$(document).off('change', '#frmPatternTeisei .displayNumber');
	$(document).on('change', '#frmPatternTeisei .displayNumber', function(){
		event.preventDefault();
		$('#frmPatternTeisei input[name=hidLayer3DispNum]').val($(this).val());
		$('#frmPatternTeisei input[name=hidLayer3MovePage]').val('1');
		callAjaxPatternTeisei();
	});

	// 投稿先選択ボタンのクリック時処理
	$(document).off('click', '#frmPatternTeisei .toukousakiSentaku');
	$(document).on('click', '#frmPatternTeisei .toukousakiSentaku', function(event){
		aspit_portal.openLayerLoadingWait(); //ローディングの表示
		$('#frmPatternTeisei input[name=hidPatternName]').val($('#apstrPatternName').val());
		$('input[name=hidToukouList]').val($('input[name=hidTeiseiList]').val());
		$.ajax({
			url: '/' + CLIENT_PHP_BASE + '/portal/bbs/toukousakiSentaku',
			type: 'post',
			data: $('form[name=frmToukousakiSentaku]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			// 投稿先選択画面(レイヤー)の描画
			$('#responseContainer_toukousaki_sentaku').html(response);
			toukousakiSentakuAddEvent();
			changeSetteiMethod();
			toukousakiSentakuCheckToukousakiList();
			// パターン修正画面(レイヤー)を閉じる
			$('input[name=hidLayerCloseFlag]').val(true);
			$('#modal-pattern-edit').modal('hide');
			// 投稿先選択画面の表示
			$('#modal-postselect').modal('show');
		}).fail(function(){
			alert("ajax failed");
		}).always(function(){
			aspit_portal.closeLayerLoadingWait(); //ローディングの停止
		});
	});

	// パターン登録ボタンのクリック時処理
	$(document).off('click', '.patternTeisei');
	$(document).on('click', '.patternTeisei', function(event){
		if (!patternTeiseiInputCheck()) {
			return false;
		}
		if (!confirm('投稿先パターンを修正します。よろしいですか？')) {
			return false;
		}
		$('input[name=hidLayerPhase]').val('3');	// 修正
		SetSelToukousaki($('input[name=hidTeiseiList]').val());
		event.preventDefault();
		aspit_portal.openLayerLoadingWait(); //ローディングの表示
		$.ajax({
			url: '/' + CLIENT_PHP_BASE + '/portal/bbs/patternTeisei',
			type: 'post',
			data: $('form[name=frmPatternTeisei]').serializeArray()
		}).done(function(data,status,jqXHR){
			// 登録/訂正画面への投稿先パターンの反映
			reloadToukousakiPatternArea(data.patternCd);
			// 投稿先パターン修正画面を閉じる
			$('input[name=hidLayerCloseFlag]').val(true);
			$('#modal-pattern-edit').modal('hide');
		}).fail(function(){
			alert("ajax failed");
			// エラーの時だけ、ローディング停止
			aspit_portal.closeLayerLoadingWait(); //ローディングの停止
		});
	});

	// パターン削除ボタンのクリック時処理
	$(document).off('click', '.patternSakujo');
	$(document).on('click', '.patternSakujo', function(event){
		if (!confirm('投稿先パターンを削除します。よろしいですか？')) {
			return false;
		}
		event.preventDefault();
		$('input[name=hidLayerPhase]').val('2');	// 削除
		aspit_portal.openLayerLoadingWait(); //ローディングの表示
		$.ajax({
			url: '/' + CLIENT_PHP_BASE + '/portal/bbs/patternTeisei',
			type: 'post',
			data: $('form[name=frmPatternTeisei]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			// 登録/訂正画面への投稿先パターンの反映
			reloadToukousakiPatternArea('00000000');
			// 投稿先パターン修正画面を閉じる
			$('input[name=hidLayerCloseFlag]').val(true);
			$('#modal-pattern-edit').modal('hide');
		}).fail(function(){
			alert("ajax failed");
			// エラーの時だけ、ローディング停止
			aspit_portal.closeLayerLoadingWait(); //ローディングの停止
		});
	});
}

/**
 * 投稿先パターン修正画面のajax処理
 */
function callAjaxPatternTeisei() {
	aspit_portal.openLayerLoadingWait(); //ローディングの表示
	$('#frmPatternTeisei input[name=hidPatternName]').val($('#apstrPatternName').val());
	$.ajax({
		url: '/' + CLIENT_PHP_BASE + '/portal/bbs/patternTeisei',
		type: 'post',
		data: $('form[name=frmPatternTeisei]').serializeArray(),
		dataType: 'html'
	}).done(function(response){
		$('#responseContainer_pattern_teisei').html(response);
	}).fail(function(){
		alert("ajax failed");
	}).always(function(){
		aspit_portal.closeLayerLoadingWait(); //ローディングの停止
	});
}

/**
 * 投稿先パターン修正画面用バリデーション
 */
function patternTeiseiInputCheck() {
	if(!aspit.validateNotEmpty($(frmPatternTeisei.apstrPatternName), '投稿先パターン名')){
		return false;
	}

	if(!aspit.validateMaxLength($(frmPatternTeisei.apstrPatternName), '投稿先パターン名', 20)){
		return false;
	}
	return true;
}

// ゼロ埋め(10桁まで)
function zeroPadding(num,length){
    return ('0000000000' + num).slice(-length);
}

/**
 * 投稿先選択CSVの作成
 */
function SetSelToukousaki(data) {
	if (data != '') {
		var objJSON = JSON.parse(data);
		// 店舗リスト
		var lstKigyou = '';
		var lstShiire = '';
		var lstMaker = '';
		if (typeof objJSON.tempos !== 'undefined' && objJSON.tempos.length > 0) {
			$.each(objJSON.tempos, function(i, tempo) {
				if (tempo.kbn == '2') {
					lstShiire += zeroPadding(tempo.cd, 9) + zeroPadding(tempo.tcd, 5) + ',';
				} else if (tempo.kbn == '3') {
					lstKigyou += zeroPadding(tempo.cd, 9) + zeroPadding(tempo.tcd, 5) + ',';
				} else if (tempo.kbn == '6') {
					lstMaker += zeroPadding(tempo.cd, 9) + zeroPadding(tempo.tcd, 5) + ',';
				}
			});
			$.each(objJSON.cds, function(i, cd) {
				if (cd.cd.slice(0,1) == '2') {
					lstShiire += zeroPadding(cd.cd.slice(2), 9) + '99999,';
				} else if (cd.cd.slice(0,1) == '3') {
					lstKigyou += zeroPadding(cd.cd.slice(2), 9) + '99999,';
				} else if (cd.cd.slice(0,1) == '6') {
					lstMaker += zeroPadding(cd.cd.slice(2), 9) + '99999,';
				}
			});
			if (lstShiire.length > 0) lstShiire = lstShiire.slice(0, (lstShiire.length - 1));
			if (lstKigyou.length > 0) lstKigyou = lstKigyou.slice(0, (lstKigyou.length - 1));
			if (lstMaker.length > 0) lstMaker = lstMaker.slice(0, (lstMaker.length - 1));
		}
		$('input[name="selShiire"]').val(lstShiire);
		$('input[name="selKigyo"]').val(lstKigyou);
		$('input[name="selMaker"]').val(lstMaker);
	}
}

/**
 * 投稿先選択CSVの再作成
 */
function SetSelToukousakiBySelectBox() {
	// 店舗リスト
	var lstToukousaki = '';
	var lstKigyou = '';
	var lstShiire = '';
	var lstMaker = '';
	var blnAllKigyou = false;
	var blnAllShiire = false;
	var blnAllMaker = false;
	$("#dispToukousakiKigyou option:selected").each(function() {
		if (blnAllKigyou) { return true; }
		lstKigyou += $(this).val() + ',';
		lstToukousaki += $(this).text() + ',';
		// 全ての場合、他の店舗は不要
		if ($(this).val() == '99999999999999') { blnAllKigyou = true; }
	});
	$("#dispToukousakiShiire option:selected").each(function() {
		if (blnAllShiire) { return true; }
		lstShiire += $(this).val() + ',';
		lstToukousaki += $(this).text() + ',';
		// 全ての場合、他の店舗は不要
		if ($(this).val() == '99999999999999') { blnAllShiire = true; }
	});
	$("#dispToukousakiMaker option:selected").each(function() {
		if (blnAllMaker) { return true; }
		lstMaker += $(this).val() + ',';
		lstToukousaki += $(this).text() + ',';
		// 全ての場合、他の店舗は不要
		if ($(this).val() == '99999999999999') { blnAllMaker = true; }
	});
	if (lstShiire.length > 0) lstShiire = lstShiire.slice(0, (lstShiire.length - 1));
	if (lstKigyou.length > 0) lstKigyou = lstKigyou.slice(0, (lstKigyou.length - 1));
	if (lstMaker.length > 0) lstMaker = lstMaker.slice(0, (lstMaker.length - 1));
	if (lstToukousaki.length > 0) lstToukousaki = lstToukousaki.slice(0, (lstToukousaki.length - 1));
	$('input[name="selShiire"]').val(lstShiire);
	$('input[name="selKigyo"]').val(lstKigyou);
	$('input[name="selMaker"]').val(lstMaker);
	$('input[name="selToukouList"]').val(lstToukousaki);
}

//共通定義の上書き
/**
* 指定されたテキスト要素の最大長チェックを行う。
*
* aspit.validateMaxLength($target, name, maxLength[, rule])
*
* @param {object} $target   : 判定対象のテキスト要素。
* @param {string} name      : 判定対象の名称。
* @param {number} maxLength : 最大長（※全角文字を2文字で数える）。
* @param {object} [rule]    : 変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
* @returns {boolean} 妥当な場合true
*/
Aspit.prototype.validateMaxLength = function ($target, name, maxLength, rule) {
 var value = aspit.convertByRule($target.val(), rule);
 $target.val(value);
 if (value === "") {
     return true;
 }
 if (!aspit.isValidMaxLength(value, maxLength)) {
     alert(name + 'は半角' + maxLength + '字(全角'+ ~~(maxLength / 2) +'字)以内で入力してください。');
     aspit.setFocus($target);
     return false;
 }
 //OK
 return true;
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
Aspit.prototype.validateDate = function ($target_Y, $target_M, $target_D, name, rejectEmpty, rejectFuture, minYear, maxYear) {
 var year = $target_Y.val();
 var month = $target_M.val();
 var day = $target_D.val();
 if (year === "" && month === "" && day === "") {
     if (rejectEmpty === true) {
         alert('日付の設定に誤りがあります。');
         aspit.setFocus($target_Y);
         return false;
     } else {
         return true;
     }
 }
 if (!aspit.isValidDate(year, month, day)) {
     alert('日付の設定に誤りがあります。');
     aspit.setFocus($target_Y);
     return false;
 }
 //OK
 return true;
};

/**
 * ファイルの選択状態に応じて参照ボタンを表示する
 * @returns
 */
function showHideFileButton(){
	$('.file-group').each(function(){
		$(this).find('.file_clear_icon').toggle($(this).find('.fileName').val() != "");
		$(this).find('.file_select_icon').toggle($(this).find('.fileName').val() == "");
		$(this).find('label.upFile').text($(this).find('.fileName').val() == "" ? '選択されていません' : $(this).find('.fileName').val());
	});
}


//noinspection JSUnusedGlobalSymbols
/**
* 指定されたテキスト要素の数値判定+桁数判定を行う。
*
* aspit.validateNumeric($target, name, intDigit[, decDigit[, minValue[, maxValue]]])
*
* @param {object} $target    : 判定対象のテキスト要素。
* @param {string} name       : 判定対象の名称。
* @param {number} intDigit   : 整数部桁数。
* @param {number} [decDigit] : 小数部桁数。
* @param {number} [minValue] : 最小値。
* @param {number} [maxValue] : 最大長。
* @returns {boolean} 妥当な場合true
*/
Aspit.prototype.validateNumeric = function ($target, name, intDigit, decDigit, minValue, maxValue) {
 var value = $target.val();
 if (value === "") {
     return true;
 }
 if (!aspit.isValidNumeric(value)) {
     alert(name + 'は半角'+intDigit+'桁以内で入力してください。');
     aspit.setFocus($target);
     return false;
 }
 var numericData = aspit.getNumericData(value);
 $target.val(numericData["value"]);
 if (typeof intDigit === "number" && isFinite(intDigit)) {
     if (numericData["intDigit"] > intDigit) {
         //整数部桁数オーバー
         alert(name + 'は半角'+intDigit+'桁以内で入力してください。');
         aspit.setFocus($target);
         return false;
     }
 }
 decDigit = (typeof decDigit === "number" && isFinite(decDigit)) ? decDigit : 0;
 if (numericData["decDigit"] > decDigit) {
     //小数部桁数オーバー
     if (decDigit === 0) {
         alert(name + 'は半角'+intDigit+'桁以内で入力してください。');
     } else {
         alert(name + 'は半角'+intDigit+'桁以内で入力してください。');
     }
     aspit.setFocus($target);
     return false;
 }
 if (typeof minValue === "number" && isFinite(minValue)) {
     if (value - 0 < minValue) {
         alert(name + 'は半角'+intDigit+'桁以内で入力してください。');
         aspit.setFocus($target);
         return false;
     }
 }
 if (typeof maxValue === "number" && isFinite(maxValue)) {
     if (value - 0 > maxValue) {
         alert(name + 'は半角'+intDigit+'桁以内で入力してください。');
         aspit.setFocus($target);
         return false;
     }
 }
 //OK
 return true;
};
