
/**
 * 画面の上部にスクロールの位置調整。
 *
 * aspit.adjustScrollBlockPosition()
 */
Aspit.prototype.adjustScrollBlockPosition = function () {
    var $idScrollBlock = $("#idScrollBlock");
    if (_scrollBlockOffset) {
        _scrollBlockOffset = {
            top: window.innerHeight - $idScrollBlock.height() -15,
            left: $(window).width() - $idScrollBlock.width() -15
        };
        $idScrollBlock.css(_scrollBlockOffset);
    }
};
$(function(){
	// IOS以外の端末で戻るを禁止
	if(!aspit.eqDeviceType(DEVICE_IOS)){
		//履歴にスタックしたかどうかのflag
		var isHistoryPush = false;
		
		(function() {
		    if (history && history.pushState && history.state !== undefined) {
		        // history イベントの監視
		        window.addEventListener('popstate', function (e) {
		            if (isHistoryPush) {
		                history.pushState(null, null, null);
		            }
		        }, false);
		    }
		})();
		
		if (history && history.pushState && history.state !== undefined) {
		    isHistoryPush = true;
		    history.pushState(null, null, null);
		}
	};
});

window.focus();
