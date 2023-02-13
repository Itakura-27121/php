var subwindow = null;

$(function() {
	// モーダル通知を表示
	showFirstModal();
	
	// モーダル閉じるボタンの処理
	$('.modal-close').on('click' ,function() {
		var modalRoot = $(this).parents('.pop-up-modal');
		showNextModal(modalRoot);
	});
	
	// ASPITからの重要なお知らせ確認処理
	$('.read-submit').submit(function(event){
		event.preventDefault();
		var modalRoot = $(this).parents('.pop-up-modal');
		var closeId = $(this).data('close');
		if(confirm('このお知らせを確認済みとして非表示にします。よろしいですか？')){
			$.ajax({
				type: 'POST',
				url: $(this).data('url'),
				data: $(this).serializeArray()
			}).done(function(){
				modalRoot.modal('hide');
				showNextModal(modalRoot);
				$(closeId).remove();
			});
		}
	});
	// モーダル通知の確認済み処理
	$('.read-submit-check').click(function(event){
		event.preventDefault();
		$(this).parents('form').submit();
	});
	
	// モーダル通知の確認済み送信処理
	$('.read-submit-conf').submit(function(event){
		event.preventDefault();
		var impDiv = $(this).parents('.aspitimp');
		if(confirm('このお知らせを確認済みとして非表示にします。よろしいですか？')){
			$.ajax({
				type: 'POST',
				url: $(this).data('url'),
				data: $(this).serializeArray()
			}).done(function(){
				impDiv.remove();
			});
		}
	});
	
	// パスワード変更モーダル
	$('#PasswordForm').submit(function(event){
		event.preventDefault();
		var password = $(this).find('input[name="password"]').val();
		var cnf = $(this).find('input[name="confirm_password"]').val();
		if($(this).find('input[name="ord_password"]').val() == ''){
			alert('現在のパスワードを入力してください。');
			$(this).find('input[name="ord_password"]').focus();
			return;
		}
		if(password == ''){
			alert('新しいパスワードを入力してください。');
			$(this).find('input[name="password"]').focus();
			return;
		}
		if(cnf == ''){
			alert('確認の為､新しいパスワードを再度入力してください。');
			$(this).find('input[name="confirm_password"]').focus();
			return;
		}
		if(cnf != password){
			alert('パスワードが一致しません。再度入力してください。');
			$(this).find('input[name="password"]').val('');
			$(this).find('input[name="confirm_password"]').val('');
			$(this).find('input[name="password"]').focus();
			return;
		}
		if(!password.match(/^[0-9a-zA-Z]+$/)){
			alert('使用できない文字が含まれています。\nパスワードは半角英数6～8文字で入力してください。');
			$(this).find('input[name="password"]').val('');
			$(this).find('input[name="confirm_password"]').val('');
			$(this).find('input[name="password"]').focus();
			return;
		}
		if(password.length > 8 || password.length < 6){
			alert('パスワードは半角英数6～8文字で入力してください。');
			return;
		}
		$.ajax({
			type: 'POST',
			url: $(this).data('url'),
			data: $(this).serializeArray(),
			dataType: 'json'
		}).done(function(data){
			if(!data.data.success){
				alert(data.data.message);
				return;
			}
			$('#PasswordForm').parents('.pop-up-modal').modal('hide');
		});
	});

    //フォーム要素のキーボード処理
	$("#PasswordForm input").complete( function (keyboardEvent) {
		onEnterAction(this);
    });
	
	$(".btn-passwordset").click(function(){
		$(this).parents('form').submit();
	});
	
	// collapse内のリンククリック時に開閉しないようにする処理
	$('.panel-heading a:not(.collapse-button), .panel-heading p').on('click', function(e){
		e.stopPropagation();
	});
	
	// 画像系ダウンロード処理
	$('form[target=subWinDownLoad]').submit(function(){
		window.open('','subWinDownLoad','width=850,status=0,resizable=1,toolbar=0,scrollbars=1,location=0,menubar=0,directories=0');
	});
	
	$('#AspitImpArea').off('click');
	
	// 社外掲示板見出しクリック時
	$('.acdn-button').on('click', function(){
		var isShow = $($(this).data('target')).is(':visible');
		$($(this).data('target')).slideToggle(40);
		if (isShow) {
			$($(this).data('target') + '-img').attr('src', '/' + CLIENT_PHP_BASE + '/img/Portal/common/開く(ホワイト).png');
		} else {
			$($(this).data('target') + '-img').attr('src', '/' + CLIENT_PHP_BASE + '/img/Portal/common/閉じる(ホワイト).png');
		}
	});
	

	// モーダルからモーダルを開いた時にスクロールさせるイベント
	$('.modal').on('hidden.bs.modal', function () {
		if($('.modal.in').size() > 0){
			$('body').addClass('modal-open');
		}
	});
	
	$('.alert').on('closed.bs.alert', function () {
		$.ajax({
			url: $(this).data('url'),
		});
	});
	
	$('.popup-form-link').click(function(){
		if(window.name == 'subWindow'){
			this.window.name='';
		}
		
		if($(this).data('is-timerecorder')){
			window.open('','TimeRecorder','toolbar=no,menubar=yes,location=no,status=no,scrollbars=yes,resizable=yes,width=1200,height=580');
		}else{
			if(subwindow != null){
				subwindow.close();
			}
			subwindow = window.open('','subWindow','toolbar=no,menubar=no,status=no,scrollbars=yes,resizable=yes');
		}
		
		$($(this).data('target-form')).submit();
	});

	// 経営情報ポップアップ処理
	$('.firstview-link').click(function(){
		if(subwindow != null){
			subwindow.close();
		}
		subwindow = window.open($(this).attr('href'),
				'subWindow',
				'toolbar=no,menubar=no,status=no,scrollbars=yes,resizable=yes');
		return false;
	});
});

// 最初のモーダル通知を表示する
function showFirstModal(){
	var showModal = $('.pop-up-modal').first();
	if(!showModal){
		return false;
	}
	showModal.modal('show');
	return true;
}

/*
 * 次のモーダル通知を表示する
 * @param elm 現在開いているモーダル
 */
function showNextModal(elm){
	var showModal = elm.next('.pop-up-modal');
	if(!showModal){
		return false;
	}
	showModal.modal('show');
	return true;
}


/**
 * フォーム要素でのEnter押下時処理。
 *
 * @param vObj 該当のフォーム要素
 */
function onEnterAction(vObj) {
    switch (vObj.name) {
        case "ord_password":
			$('input[name=password]').focus();
            break;
		case "password":
			$('input[name=confirm_password]').focus();
            break;
		case "confirm_password":
			$(".btn-passwordset").trigger('click');
			break;
    }
}

