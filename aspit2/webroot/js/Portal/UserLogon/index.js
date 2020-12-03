$(function(){
	logonForm.KigyoCD.focus();
    //フォーム要素のキーボード処理
    $('#KigyoCD').keypress("keyDown", function (keyboardEvent) {
        if (keyboardEvent.key === "Enter" || keyboardEvent.keyCode === 13) {
            $('#UserID').focus();
            return false;
        }
    });
    

    $('form[name=logonForm]').submit(function(){
	    if (!logonForm.KigyoCD.value) {
	        alert("企業コードを入力してください。");
	        logonForm.KigyoCD.focus();
	        return false;
	    }
	    if (/\D/.test(logonForm.KigyoCD.value)) {
	        alert("企業コードは半角数字で入力してください。");
	        logonForm.KigyoCD.focus();
	        return false;
	    }
	    if (!logonForm.UserID.value) {
	        alert("会員様コードを入力してください。");
	        logonForm.UserID.focus();
	        return false;
	    }
	    if (/[^0-9a-zA-Z_]+/.test(logonForm.UserID.value)) {
	        alert("会員様コードは半角英数字で入力してください。");
	        logonForm.UserID.focus();
	        return false;
		}
		
		$('.btn-logon').prop('disabled', true);
		
	    return true;
    });
});
