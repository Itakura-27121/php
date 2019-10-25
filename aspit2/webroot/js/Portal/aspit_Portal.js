/**
 * Aspitポータル基盤共通処理JavaScript関数群。
 *
 * このファイルの修正時は src\View\AspitPortalView.phpを更新すること！！
 *
 * @version 暫定版
 */

//未実装


window.addEventListener("message", receiveSize, false);
function receiveSize(e, id) {
	document.getElementById("header1").style.height = e.data + "px";
	$('#contents2,#contents1').height((window.innerHeight - document.getElementById("header").clientHeight));
}

// ASPITポータル共通ライブラリの初期化（初回のみ実行・ココカラ）
if (typeof(window.Aspit_Portal) !== "undefined") {
} else {
    // Aspit_Portal オブジェクトのコンストラクタ（何もしない）
    var Aspit_Portal = function () {
        return this;
    };

    /**
     * 画面の上部にスクロールの位置調整。
     *
     * aspit_portal.adjustScrollBlockPosition()
     */
    Aspit_Portal.prototype.adjustScrollBlockPosition = function () {
        var $idScrollBlock = $("#idScrollBlock");
        if (_scrollBlockOffset) {
            _scrollBlockOffset = {
                top: $(window).height() - $idScrollBlock.height(),
                left: $(window).width() - $idScrollBlock.width()
            };
            $idScrollBlock.css(_scrollBlockOffset);
        }
	};
    /**
     * 処理待ち画像を表示する。
     *
     * aspit_portal.openLayerLoadingWait()
     */
    Aspit_Portal.prototype.openLayerLoadingWait = function () {
        $("#imageLoadingWait").show();
        $("#layerLoadingWaitBackground").show();
        aspit_portal.resizeLoadingWait();
    };
    /**
     * 処理待ち画像を非表示にする。
     *
     * aspit_portal.closeLayerLoadingWait()
     */
    Aspit_Portal.prototype.closeLayerLoadingWait = function () {
        $("#imageLoadingWait").hide();
        $("#layerLoadingWaitBackground").hide();
        aspit_portal.adjustScrollBlockPosition();
	};
    /**
     * 処理待ち画像背景のサイズ設定処理。
     *
     * aspit_portal.resizeLoadingWait()
     */
    Aspit_Portal.prototype.resizeLoadingWait = function () {
        $("#layerLoadingWaitBackground").width($(document).width()).height($(document).height());
    };
    

}
// ASPITポータル共通ライブラリの初期化（初回のみ実行・ココマデ）

$(function(){

	//aspitグローバルオブジェクトの初期化
    aspit_portal = new Aspit_Portal();
    
	$(window).on('resize',function(){
		if(aspit.eqDeviceType(DEVICE_IOS)){
			$('#contents2,#contents1').height(($('body').height() - $("#header").height()));
		}else{
			$('#contents2,#contents1').height((window.innerHeight - $("#header").height()));
		}
	});
	
	if(aspit.eqDeviceType(DEVICE_IOS)){
		$('html,body').css('height','100%');
	}
	$(window).trigger('resize');
});


/**
 * 検索条件の初期化処理
 *
 */
function initSearchBlock() {
	var nowUrl = document.URL;
	var refUrl = document.referrer;
	nowUrl = nowUrl.replace(/-/g, '').toLowerCase().replace(/\/$/, '').replace(/index$/, '').replace(/\/$/, '');
	refUrl = refUrl.replace(/-/g, '').toLowerCase().replace(/\/$/, '').replace(/index$/, '').replace(/\/$/, '');
	
	if(nowUrl == refUrl){
		aspit.toggleSearchBlock(aspit.loadCookie('portal_search_is_show', 1) == 1);
	}else{
	    //表示制御
	    aspit.toggleSearchBlock(true);
	}
}

//サイドメニューリンクをクリック時に遷移させるメソッド
$(function(){
	$('aside.MenuPane ul a object a').click(function(e){
		e.stopPropagation();
	});
	

	(function (window, document, $, undefined) {
	    /**
	    * テキスト入力が確定したとき指定されたイベントハンドラを呼び出します。
	    * @param    handler     {function}  イベントハンドラ。イベントハンドラは jQuery.Event を引数にとる。
	    * @return   {jQuery}    jQueryオブジェクト
	    */
	    $.fn.complete = function (handler) {
	        var ENTER_KEY = 13;
	        var keypressed = false;
	 
	        /**
	        * keypressイベント発生時に呼び出されます。
	        * @param    event   {jQuery.Event}  イベントオブジェクト
	        */
	        var onkeypress = function (event) {
	            if (event.keyCode !== ENTER_KEY) {
	                return;
	            }
	            keypressed = true;
	        };
	 
	        /**
	        * keyupイベント発生時に呼び出されます。
	        * @param    event   {jQuery.Event}  イベントオブジェクト
	        */
	        var onkeyup = function (event) {
	            if (event.keyCode === ENTER_KEY && keypressed) {
	                // 入力確定のイベントを発生させます。
	                handler.call(this, event);
	            }
	            keypressed = false;
	        };
	 
	        // 各要素に対してイベントを付与します。
	        return this.each(function (index) {
	            $(this).on('keypress', onkeypress).on('keyup', onkeyup);
	        });
	    };
	})(window, document, jQuery);
	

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
