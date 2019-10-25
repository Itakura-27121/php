$(document).ready(function(){
    $('#dousa-kakunin').on('click',function(){
        $('#modal-example').modal('show');
    	$('#check').click();
    });
    
    $('#check').on('click',function(){
    	$('#kensyo-content').toggleClass('modal-blank', true);
    	$('#loading').toggleClass('modal-blank', false);
    	$('#check').button('loading');
        
    	OperationVerificate();
    });
    
    if(!cookieEnabled()){
    	$("#divCookieDisabled").show();
    	$("body").css('background-color','white');
    }else{
    	$("#nomalForm").show();
    }
});

function popupEnabled(){
	win = window.open('/' + CLIENT_PHP_BASE + '/logon/kensyo','','toolbar=no');
	win && win.close();
	return win != null;
}

function pdfEnabled(){
	return $('#maru-pdf')[0].offsetHeight > 32
}

function OperationVerificate(){
	$('#maru-pdf').replaceWith('<object width="86" height="69" data="/' + CLIENT_PHP_BASE + '/img/Logon/Kensyo/KekkaMaru.pdf#scrollbar=0&view=Fit&toolbar=0&statusbar=0&messages=0&navpanes=0" id="maru-pdf"><span></span></object>');
	
	// 以下2要因のためチェック処理は遅延実行
	// ・クリックイベント由来でのポップアップはブロックされない
	// ・pdfの読み込みはjsと非同期
	setTimeout(function(){

		if($('#pdf-enable')[0]){
			pdf = pdfEnabled();
			$('#pdf-enable').attr('data-enabled', pdf);
		}
		cookie = cookieEnabled();
		$('#cookie-enable').attr('data-enabled', cookie);

		popup = popupEnabled();
		$('#popup-enable').attr('data-enabled', popup);
		
		$('#advice').toggle($('.result-tr[data-enabled="false"]').length > 0);
		
		$('.result-tr[data-enabled="true"] .kekka').toggleClass('glyphicon-ok-sign text-green', true).toggleClass('glyphicon-remove-circle text-red', false);
		$('.result-tr[data-enabled="false"] .kekka').toggleClass('glyphicon-ok-sign text-green', false).toggleClass('glyphicon-remove-circle text-red', true);
		
    	$('#kensyo-content').toggleClass('modal-blank', false);
    	$('#loading').toggleClass('modal-blank', true);
    	
		$('#check').button('reset');
	}, 1001);
}

function cookieEnabled() {
	if (!navigator.cookieEnabled) {
		return false;
	}

	/* IE 11 は navigator.cookieEnabled が常に true を返すので、仮 Cookie を設定して判定する */
	var TEMP_COOKIE = 'tmp_check=' + Date.now();

	var nowCookie = document.cookie;
	document.cookie = TEMP_COOKIE; // 仮 Cookie 設定
	if (nowCookie === document.cookie) {
		return false;
	}

	document.cookie = TEMP_COOKIE + ';expires=' + (new Date(0)).toUTCString(); // 仮 Cookie 削除（有効期限に過去日を指定）
	return true;
};
