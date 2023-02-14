
//社内掲示板詳細画面
$(function(){

	//ボタンクリック共通処理（パラメタ変更なしの場合）
	$('.submit').on('click', function(){
		$('#frmBbsInt').attr('action', $(this).data('action'));
		$('#frmBbsInt').submit();
	});

	//前へ、次へボタンクリック時処理
	$('.moverecord').on('click', function(){
		$('input[name=hidToukouCd]').val($(this).data('key'));
		$('#frmBbsInt').attr('action', $(this).data('action'));
		$('#frmBbsInt').submit();
	});

	//回答ボタンクリック時処理
	$('.kaitou').on('click', function(){
		// TODO 回答数MAX処理要る？
		event.preventDefault();
		// 回答/返信モード
		$('input[name=hidUpdFlg]').val('0');
		$('input[name=hidSeqNo]').val('0');
		$('input[name=hidMode]').val($(this).data('mode'));
		aspit.openLoadingWait(); //ローディングの表示
		$.ajax({
			url: $(this).data('action'),
			type: 'post',
			data: $('form[name=frmBbsInt]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			// 回答/返信画面(レイヤー)の描画
			$('#responseContainer_kaitou').html(response);
			// イベント追加
			kaitouAddEvent();
			// 回答/返信画面(レイヤー)の表示
			$('#modal-reply').modal();
		}).fail(function(a,b,message){
			if(message == 'limit-response'){
				alert('これ以上回答はできません。\n投稿画面から新規に登録を行ってください。');
			}else{
				alert('ajax failed')
			}
		}).always(function() {
			aspit.closeLoadingWait(); //ローディングの停止
		});
	});

//
//
	//複写登録ボタンクリック時処理
	$('#toCopy').on('click', function(){
		$('input[name=hidDispMode]').val('4');
		$('#frmBbsInt').attr('action', $(this).data('action'));
		$('#frmBbsInt').submit();
	});
//
//
	//修正ボタンクリック時処理
	$('#toModify').on('click', function(){
		if ($('input[name=hidAnswerFlg]').val() == 1) {
			if (!confirm('既に回答が投稿されています。修正しますか？')) {
				return false;
			}
		}
		$('input[name=hidDispMode]').val('2');
		$('#frmBbsInt').attr('action', $(this).data('action'));
		$('#frmBbsInt').submit();
	});

	//削除ボタンクリック時処理
	$('#toDelete').on('click', function(){
		var message = "";
		if ($('input[name=hidAnswerFlg]').val() == 1 && !$(this).data('isHonbu')) {
			alert('既に回答が投稿されているため削除できません。');
			return false;
		}
		if ($(this).data('isHonbu')) {
			if ($('#detailArea').children().size()) {
				message += "既に回答が投稿されていますが、削除しますか？";
			}
			if ($(this).data('isTatoukou')) {
				if(message){
					message += '\n';
				}
				message += "自投稿ではありませんが、削除しますか？";
			}

			if(message && !confirm(message)) {
				return false;
			}
		}
		$('#frmBbsInt').attr('action', $(this).data('action'));
		$('#frmBbsInt').submit();
	});

	$('.toukouIchiranSearch').on('click', function(event){
		//投稿先一覧の検索ボタンクリック
		event.preventDefault();
		$.ajax({
			url: $(this).data('action'),
			type: 'post',
			data: $('form').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			$("#responseContainer_toukouIchiran").html(response);
			$('#modal-postlist').modal();
		}).fail(function(){
			alert("ajax failed");
		});
	});

	//件数表示変更時処理
	$('select[name=selHyoujiKensuList]').on('change', function() {
		//件数変更時ページは１に戻す（選んだ件数によっては今ページがなくなる可能性もあるため）
		$('input[name=hidPageNo]').val(1);
		$('select[name=selHyoujiKensuList]').val($(this).val());
		$('#frmBbsInt').submit();
	});

	//ページ変更時処理
	$('select[name=selPageNo]').on('change', function() {
		$('input[name=hidPageNo]').val($(this).val());
		$('select[name=selPageNo]').val($(this).val());
		$('#frmBbsInt').submit();
	});

	//先頭ページ処理
	$('[id=topPage]').on('click', function() {
		$('input[name=hidPageNo]').val(1);
		$('#frmBbsInt').submit();
	});

	//前ページ処理
	$('[id=prevPage]').on('click', function() {
		$('input[name=hidPageNo]').val($('select[name=selPageNo]').val() - 1);
		$('#frmBbsInt').submit();
	});

	//次ページ処理
	$('[id=nextPage]').on('click', function() {
		$('input[name=hidPageNo]').val($('select[name=selPageNo]').val() - 0 + 1);
		val = $('select[name=selPageNo]').val();
		$('#frmBbsInt').submit();
	});

	//最終ページ処理
	$('[id=lastPage]').on('click', function() {
		$('input[name=hidPageNo]').val($(this).data('maxpage'));
		$('#frmBbsInt').submit();
	});

	//回答一覧の回答ボタンクリック時処理
	$('.meisaiKaitou').on('click', function(){
		// TODO 回答数MAX処理要る？
		event.preventDefault();
		// 回答/返信モード
		$('input[name=hidUpdFlg]').val('0');
		$('input[name=hidSeqNo]').val($(this).data('seq'));
		$('input[name=hidMode]').val($(this).data('mode'));
		$('input[name=hidKaisou]').val($(this).data('kaisou'));
		aspit.openLoadingWait(); //ローディングの表示
		$.ajax({
			url: $(this).data('action'),
			type: 'post',
			data: $('form[name=frmBbsInt]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			// 回答/返信画面(レイヤー)の描画
			$('#responseContainer_kaitou').html(response);
			// イベント追加
			kaitouAddEvent();
			// 回答/返信画面(レイヤー)の表示
			$('#modal-reply').modal();
		}).fail(function(a,b,message){
			if(message == 'limit-response'){
				alert('これ以上回答はできません。\n投稿画面から新規に登録を行ってください。');
			}else{
				alert('ajax failed')
			}
		}).always(function() {
			aspit.closeLoadingWait(); //ローディングの停止
		});
	});

	//回答一覧の削除ボタンクリック処理
	$('.henshinDel').on('click', function(event){
		if ($(this).data('hidAnswerFlg') == 1) {
			alert('既に回答が投稿されているため削除できません。');
			return false;
		}
		event.preventDefault();
		$('input[name=hidSeqNo]').val($(this).data('seq'));
		$('input[name=hidMode]').val($(this).data('mustRes'));
		if($(this).data('mustRes') == 1){
			$('#modal-delete').find('.Layer_Title').text('社内掲示板　回答削除');
			$('#modal-delete').find('.modal-body h5').text('以下の回答を削除します。よろしいですか？');
		}else{
			$('#modal-delete').find('.Layer_Title').text('社内掲示板　返信削除');
			$('#modal-delete').find('.modal-body h5').text('以下の返信を削除します。よろしいですか？');
		}

		$.ajax({
			url: $(this).data('action'),
			type: 'post',
			data: $('form').serializeArray(),
			dataType: 'html',
			cache: false
		}).done(function(response){
			$('#responseContainer_henshinDel').html(response);
			$('#modal-delete').modal('show');
		}).fail(function(){
			alert("ajax failed");
		});
	});

	$('.henshinDelExecute').on('click', function(event){
		event.preventDefault();
		$('input[name=hidFlgDel]').val('1');
		$.ajax({
			url: $(this).data('url'),
			type: 'post',
			data: $('form[name=frmHenshinDel]').serializeArray(),
			dataType: 'html'
		}).done(function(){
			alert("削除処理が完了しました。");
			//削除データがあるので全体を読み直し
			$('input[name=hidFlgDel]').val('0');
			$('form[name=frmBbsInt]').submit();
		}).fail(function(){
			alert("削除処理が失敗しました。");
			$('#modal-delete').modal('hide');
		});
	});

	//回答一覧の修正ボタンクリック時処理
	$('.kaitouEdit').on('click', function(event){
		if ($(this).data('hidAnswerFlg') == 1) {
			if (!confirm('既に回答が投稿されています。修正しますか？')) {
				return false;
			}
		}
		event.preventDefault();
		// 修正モード
		$('input[name=hidUpdFlg]').val('1');
		$('input[name=hidSeqNo]').val($(this).data('seq'));
		$('input[name=hidMode]').val($(this).data('mustRes'));
		$('input[name=hidParentSeqNo]').val($(this).data('parentseqno'));
		$('input[name=hidKaisou]').val($(this).data('kaisou'));
		aspit.openLoadingWait(); //ローディングの表示
		$.ajax({
			url: $(this).data('action'),
			type: 'post',
			data: $('form[name=frmBbsInt]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			// 回答/返信画面(レイヤー)の描画
			$('#responseContainer_kaitou').html(response);
			// イベント追加
			kaitouAddEvent();
			// 回答/返信画面(レイヤー)の表示
			$('#modal-reply').modal();
		}).fail(function(){
			alert("ajax failed");
		}).always(function(){
			aspit.closeLoadingWait(); //ローディングの停止
		});
	});

	if($('select[name=selHyoujiKensuList]').val() == 0){
		$('#detailArea div:nth-child(n+6)').hide();
	}
	var loading = false;
	$("#contents1").bottom({proximity: 0.1});
 	$("#contents1").bind("bottom", function() {
 		if(!loading && $('#detailArea > div:hidden').size() > 0) {
 			//処理待ち画像表示
 			aspit.openLoadingWait();
 	 		loading = true;
			setTimeout(function() {
	 	 		loading = false;
	 	 		//処理待ち画像非表示化
	 	 		aspit.closeLoadingWait();
				$('#detailArea > div:hidden:first').show();
				$('#detailArea > div:hidden:first').show();
				$('#detailArea > div:hidden:first').show();
				$('#detailArea > div:hidden:first').show();
				$('#detailArea > div:hidden:first').show();
			}, 1000);
 		}
	});

 	 // 削除確認画面の閉じるボタンクリック時処理
	$('.delete-close').on('click', function(event){
		// 回答/返信確認画面を閉じる
		$('#modal-delete').modal('hide');
	});

	// モーダルからモーダルを開いた時にスクロールさせるイベント
	$('.modal').on('hidden.bs.modal', function () {
		if($('.modal.in').size() > 0){
			$('body').addClass('modal-open');
		}
	});

});

///////////////////////////////////////////////////////////////////////////////
// ここからレイヤー処理
///////////////////////////////////////////////////////////////////////////////

/**
 * 社内掲示板回答/返信画面イベント追加
 */
function kaitouAddEvent() {
	// レイヤーが表示される度にイベントが付与されるので、各イベントは、off->on


	var isDialog = false;
	// 回答/返信画面の閉じるボタンクリック時処理
	$('#modal-reply').off('click');
	$('#modal-reply').on('click', function(event){
		if(!isDialog){
			$('.kaitouClose').trigger('click');
		}
		isDialog = false;
	});
	// バブリング防止用
	$('#modal-reply .modal-dialog').off('click');
	$('#modal-reply .modal-dialog').on('click', function(event){
		isDialog = true;
	});

 	$(document).off('click','[id="file_add_icon"]');
 	$(document).on('click','[id="file_add_icon"]',function(event){
		if($('div.file-group').length < 3){
	    	var newFile = $(this).parent().clone();
	    	newFile.find('input').val('');
	        $(this).parent().parent().append(newFile);
			showHideFileButton();
		}else{
			alert('添付ファイルは3つまでです。')
		}
 	});
	// 回答/返信画面の閉じるボタンクリック時処理
	$('.kaitouClose').off('click');
	$('.kaitouClose').on('click', function(event){
		// 確認
		if (!confirm($(this).data('mode') + '処理を終了します。よろしいですか？')) {
			return false;
		}
		// 回答/返信画面を閉じる
		$('#modal-reply').modal('hide');
		// ワークファイル削除
		$.ajax({
			url: $(this).data('action'),
			type: 'post',
			data: $('form[name=frmKaitou]').serializeArray(),
			dataType: 'html'
		}).fail(function(){
			alert("ajax failed");
		});
	});

	$('.toukouIchiranSearch').off('click');
	$('.toukouIchiranSearch').on('click', function(event){
		//投稿先一覧の検索ボタンクリック
		event.preventDefault();
		$.ajax({
			url: $(this).data('action'),
			type: 'post',
			data: $('form').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			$("#responseContainer_toukouIchiran").html(response);
			$('#modal-postlist').modal();
		}).fail(function(){
			alert("ajax failed");
		});
	});

	// 回答/返信画面の内容確認ボタンクリック時処理
	$('.kaitouKakunin').off('click');
	$('.kaitouKakunin').on('click', function(event){
		// 入力チェック
		if (!kaitouInputCheck()) {
			return;
		}
		event.preventDefault();
		aspit.openLoadingWait(); //ローディングの表示
		$.ajax({
			url: $(this).data('action'),
			type: 'post',
			data: $('form[name=frmKaitou]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			// 回答/返信画面を閉じる
			$('#modal-reply').modal('hide');
			// 回答/返信確認画面(レイヤー)の描画
			$('#responseContainer_kaitou_kakunin').html(response);
			// イベント追加
			kaitouKakuninAddEvent();
			// 回答/返信確認画面(レイヤー)の表示
			$('#modal-reply-check').modal();
		}).fail(function(a,b,message){
			if(message == 'limit-response'){
				alert('これ以上回答はできません。\n投稿画面から新規に登録を行ってください。');
			}else{
				alert('ajax failed')
			}
			// 回答/返信画面を閉じる
			$('#modal-reply').modal('hide');
		}).always(function(){
			aspit.closeLoadingWait(); //ローディングの停止
		});
	});

	//アイコンをクリックした場合は、ファイル選択をクリックした挙動とする
	$(document).off('click', '.btn-md');
    $(document).on('click', '.btn-md', function() {
        $('.fileupload-form').eq($('.btn-md').index(this)).find('input[type="file"]').trigger('click');
    });

	$('.fileupload-form').off('submit');
    $('.fileupload-form').on('submit', function() {
    	var form = this;
    	var formIndex = $('.fileupload-form').index(this);
		// iframe内にレスポンスが返ってきたとき
		$('.iframe').off().on('load', function() {
			var response = $(this).contents().find("pre").text(); //iframeに読み込んだテキストを取得
            json = JSON.parse(response); //JSON形式に変換

            if(!json.success){
            	alert(json.message);
				showHideFileButton();
            	return;
            }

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

	// ファイル登録処理の送信
	$(document).off('change', 'input[type="file"]');
	$(document).on('change','input[type="file"]', function() {
		var textInput = $('div.file-group').eq($('input[type="file"]').index(this)).find('.fileName');

		$(this).parent().find('input[name="hidDelFlg"]').val(textInput.val() == "" ? 0 : 1);
		$(this).parent().find('input[name="hidFileName"]').val(textInput.val());

		$(this).parent().submit();
	});

	// ファイル削除を送信する
	$(document).off('click','.clear-btn');
	$(document).on('click','.clear-btn', function() {
		var textInput = $('div.file-group').eq($('.clear-btn').index(this)).find('.fileName');

    	var form = $('.fileupload-form').eq($('.clear-btn').index(this));

    	form.find('input[name="hidDelFlg"]').val(1);
    	form.find('input[name="hidFileName"]').val(textInput.val());
    	form.find('input[type="file"]').replaceWith('<input name="fileInput" type="file">');

    	form.submit();
	});
}

/**
 * 回答/返信画面用バリデーション
 */
function kaitouInputCheck() {
	// タイトル：必須、1024文字
	var $title = $('#txtTitle');
	if(!aspit.validateNotEmpty($title, 'タイトル')) {
		return false;
	}
	// SQL不正文字列チェック(["']の除去)を含むruleに基づいた変換処理
	var value = aspit.convertByRule($title.val(), ["removeQuote"]);
	$title.val(value);
	if (value !== "" && !aspit.isValidMaxLength(value, 100)) {
		alert('タイトルは半角100字(全角50字)以内で入力してください。');
		aspit.setFocus($title);
		return false;
	}
	// 内容：必須、2048文字
	var $contents = $('#txtNaiyou');
	if(!aspit.validateNotEmpty($contents, '内容')) {
		return false;
	}
	// SQL不正文字列チェック(["']の除去)を含むruleに基づいた変換処理
	var value = aspit.convertByRule($contents.val(), ["removeQuote"]);
	$contents.val(value);
	if (value !== "" && !aspit.isValidMaxLength(value, 2048)) {
		alert('内容は半角2048字(全角1024字)以内で入力してください。');
		aspit.setFocus($contents);
		return false;
	}
	aspit.removeQuote(value)
	return true;
}

/**
 * 社内掲示板回答/返信画面イベント追加
 */
function kaitouKakuninAddEvent() {
	// レイヤーが表示される度にイベントが付与されるので、各イベントは、off->on


	var isDialog = false;
	// 回答/返信確認画面の閉じるボタンクリック時処理
	$('#modal-reply-check').off('click');
	$('#modal-reply-check').on('click', function(event){
		if(!isDialog){
			// 確認
			if (!confirm($('.kaitouKakuninClose').data('mode') + '処理を終了します。よろしいですか？')) {
				isDialog = false;
				return false;
			}
			// 回答/返信画面を閉じる
			$('#modal-reply-check').modal('hide');;
			// ワークファイル削除
			$.ajax({
				url: $('.kaitouKakuninClose').data('action'),
				type: 'post',
				data: $('form[name=frmKaitou]').serializeArray(),
				dataType: 'html'
			}).fail(function(){
				alert("ajax failed");
			});
		}
		isDialog = false;
	});

	// バブリング防止用
	$('#modal-reply-check .modal-dialog').off('click');
	$('#modal-reply-check .modal-dialog').on('click', function(event){
		isDialog = true;
	});

	// 回答/返信確認画面の閉じるボタンクリック時処理
	$('.kaitouKakuninClose').off('click');
	$('.kaitouKakuninClose').on('click', function(event){
		// 回答/返信確認画面を閉じる
		$('#modal-reply-check').modal('hide');
		// イベント追加
		kaitouAddEvent();
		// 回答/返信画面(レイヤー)の表示
		$('#modal-reply').modal();
	});

	// 回答/返信確認画面の投稿ボタンクリック時処理
	$('.kaitouToukou').off('click');
	$('.kaitouToukou').on('click', function(event){
		event.preventDefault();
		aspit.openLoadingWait(); //ローディングの表示
		// 投稿フェーズ
		$('input[name=hidPhase]').val('1');
		$.ajax({
			url: $(this).data('action'),
			type: 'post',
			data: $('form[name=frmKaitouKakunin]').serializeArray(),
			dataType: 'html'
		}).done(function(response){
			// 回答/返信確認画面(レイヤー)の表示
			$('#modal-reply-check').modal('hide');
			$('input[name=hidFlgDel]').val('0');
			$('form[name=frmBbsInt]').submit();
		}).fail(function(a,b,message){
			if(message == 'limit-response'){
				alert('これ以上回答はできません。\n投稿画面から新規に登録を行ってください。');
			}else{
				alert('ajax failed')
			}
			// 回答/返信画面を閉じる
			$('#modal-reply-check').modal('hide');
		}).always(function(){
			aspit.closeLoadingWait(); //ローディングの停止
		});
	});
}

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