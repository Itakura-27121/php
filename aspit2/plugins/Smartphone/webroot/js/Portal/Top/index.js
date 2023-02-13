var subwindow = null;

$(function () {

	var myScroll;

	
	// 画面表示時に下記処理を行う
	// タブメニューの追従開始位置セット
	// タブメニューの幅セット
	// タブメニューのスクロールセット
	// トップメッセージのスクロールセット(カルーセル)
	// タブコンテンツ上でのスワイプ処理セット
	//setAffixOffset();
	setTabAreaWidth();
	setTabScroll();
	swipeTab();
	swipeTopMessage();

	// タブメニューの追従開始位置セット
	/*function setAffixOffset() {
		$('#tabAffixWrap').removeData('bs.affix').removeClass('affix affix-top affix-bottom');
		$('#tabAffixWrap').affix({
			offset: {
				top: function () {
					return (this.top = $('#tabAffixWrap').offset().top)
				},
				bottom:0
			}
		});
	}*/

	// タブメニューの幅セット
	function setTabAreaWidth() {
		var $scroller = $('#scroller');
		var $scrollerLi = $('#scroller li');

		var tabsLiLen = $scrollerLi.length;
		var tabsLiWid = $scrollerLi.eq(0).width();

		// tabエリアの横幅指定
		$scroller.css('width',tabsLiWid * tabsLiLen);
	}

	// タブメニューのスクロールセット
	function setTabScroll() {
		myScroll = new IScroll('#tabAffixWrap', {
			tap: true,
			scrollX: true,
			scrollY: false,
			mouseWheel: true,
			click: true,
			eventPassthrough: true
		});
		
	}
	
	//タブスクロールクリック時
	$('#scroller li').on('click', function(){
	  var barindex = $(this).index();
	  $('#indicatorList2 li').css('background-color','');
	  $('#indicatorList2 li').eq(barindex).css('background-color','#B40404');
	});
	
	//タブスクロールが何番目か特定
	function indicator(){
	  var barindex = $('#scroller li.active').index();
	  $('#indicatorList2 li').css('background-color','');
	  $('#indicatorList2 li').eq(barindex).css('background-color','#B40404');
	}

	// タイマー制御にて画面リサイズを監視し、下記処理を行う
	// タブメニューの追従開始位置セット
	// タブメニューの幅セット
	// タブメニューのスクロールセット
	var timer = false;
	$(window).resize(function() {
		if (timer !== false) {
			clearTimeout(timer);
		}
		timer = setTimeout(function() {
			//setAffixOffset();
			setTabAreaWidth();
			setTabScroll();
		}, 200);
	});

	$('.alert').on('closed.bs.alert', function () {
		//setAffixOffset();
		setTabAreaWidth();
		setTabScroll();
		$.ajax({
			url: $(this).data('url'),
		});
	})

	// タブコンテンツ上でのスワイプ処理を行う
	function swipeTab() {

		var swipeRight = false;
		var swipeLeft = false;

		/*
		 * タップ、スワイプ、指を離した時のイベントハンドラ
		 */
		$("#tab-content").bind("touchstart", TouchStart);
		$("#tab-content").bind("touchmove" , TouchMove);
		$("#tab-content").bind("touchend"  , TouchLeave);

		/*
		 * タップした位置をメモリーする
		 */
		function TouchStart( event ) {
			var pos = Position(event);
			$("#tab-content").data("memory",pos.x);
		}

		/*
		 * タップした位置からプラスかマイナスかで左右移動を判断
		 */
		function TouchMove( event ) {
			var pos = Position(event); //X,Yを得る

			if( pos.x < $("#tab-content").data("memory") ){
				if(($("#tab-content").data("memory") - pos.x) > 70 ) {
					// 左に移動
					swipeLeft = true;
				}
			}else{
				if((pos.x - $("#tab-content").data("memory")) > 70 ) {
					// 右に移動
					swipeRight = true;
				}
			}
		}

		/*
		* 指を離す
		*/
		function TouchLeave( event ) {

			if( swipeRight == true && swipeLeft == true ) {
			}
			else if( swipeRight == true) {
				var $tab = $('#scroller .active').prev();
				if ($tab.length > 0) {
					$tab.find('a').tab('show');
					var translatex = -1 * ($('#scroller li').width()) * ($tab.index());
					if(($('#scroller').width() - $(window).width()) > -1 * translatex) {
						$('#scroller').css("transform", 'translateX(${translatex}px)');
					}
				}
			}
			else if( swipeLeft == true) {
				var $tab = $('#scroller .active').next();
				if ($tab.length > 0) {
					$tab.find('a').tab('show');
					var translatex = -1 * ($('#scroller li').width()) * ($tab.index());
					if(($('#scroller').width() - $(window).width()) > -1 * translatex) {
						$('#scroller').css("transform", 'translateX(${translatex}px)');
					}
				}
			}
			swipeRight = false;
			swipeLeft = false;
			indicator();
		}

		/*
		* 現在位置を得る
		*/
		function Position(e){
			var x   = e.originalEvent.touches[0].pageX;
			var y   = e.originalEvent.touches[0].pageY;
			x = Math.floor(x);
			y = Math.floor(y);
			var pos = {'x':x , 'y':y};
			return pos;
		}
	}
	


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
	
	// 最初のモーダル通知を表示する
	showFirstModal();
	
	// モーダルを閉じる処理
	$('.modal-close').on('click' ,function() {
		var modalRoot = $(this).parents('.pop-up-modal');
		showNextModal(modalRoot);
	});
	
	// ASPITからの重要なお知らせ確認済み処理
	$('.read-submit-check').click(function(event){
		event.preventDefault();
		$(this).parents('form').submit();
	});

	// ASPITからの重要なお知らせ確認済み送信処理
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
	
	// モーダル確認済み送信処理
	$('.modal-read-submit').submit(function(event){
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
	
	// パスワード変更処理
	$('#PasswordForm').submit(function(event){
		event.preventDefault();
		var password = $(this).find('input[name="password"]').val();
		var cnf = $(this).find('input[name="confirm_password"]').val();
		if($(this).find('input[name="ord_password"]').val() == ''){
			alert('現在のパスワードを入力してください。');
			return;
		}
		if(password == ''){
			alert('新しいパスワードを入力してください。');
			return;
		}
		if(cnf == ''){
			alert('確認の為､新しいパスワードを再度入力してください。');
			return;
		}
		if(cnf != password){
			alert('パスワードが一致しません。再度入力してください。');
			return;
		}
		if(!password.match(/^[0-9a-zA-Z]+$/)){
			alert('使用できない文字が含まれています。\nパスワードは半角英数6～8文字で入力してください。');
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

	// 画像系ダウンロード処理
	$('form[target=subWinDownLoad]').submit(function(){
		window.open('','subWinDownLoad','width=850,status=0,resizable=1,toolbar=0,scrollbars=1,location=0,menubar=0,directories=0');
	});
	
	// 衛生管理ポップアップ処理
	$('#EiseiKanri').click(function(){
		window.open($(this).attr('href'),
				'衛生管理情報サービス',
				'width=1065,height=600,'
			    + 'top=' + (screen.availHeight-600) /2
			    + ',left=' + (screen.availWidth - 1065) /2
 			    +',menubar=0,toolbar=0,locatio=0,statu=0,resizable,scrollbars');
		return false;
	});
	

	// クイックビューポップアップ処理
	$('.firstview-link').click(function(){
		if($(this).data('is-android')){
			window.open("", 'subWindow').close();
			window.open($(this).attr('href'),
						'subWindow',
						'toolbar=no,menubar=no,status=no,scrollbars=yes,resizable=yes');
		}else{
			if(subwindow != null){
				subwindow.close();
			}
			subwindow = window.open($(this).attr('href'),
					'subWindow',
					'toolbar=no,menubar=no,status=no,scrollbars=yes,resizable=yes');
		}
		
		return false;
	});
	
	// collapse内のリンククリック時に開閉しないようにする処理
	$('.panel-heading a:not(.collapse-button), .panel-heading span.badge').on('click', function(e){
		e.stopPropagation();
	});
	
	// トップメッセージのスワイプ処理
	function swipeTopMessage(){
	    $('.carousel').on('touchstart', touchStartCal);
	    $('.carousel').on('touchmove' , touchMoveCal);
		$(".carousel").on('touchend'  , touchLeaveCal);

		var swipeNext = false;
		var swipePrev = false;
		
	    function touchStartCal(e) {
	        var pos = positionCal(e);
	        $('.carousel').attr('data-touchpos',pos.x);
	    }
	    function touchLeaveCal(e) {
	        if (swipePrev && !swipeNext){
	            $('.carousel').carousel('prev');
	        }else if (!swipePrev && swipeNext){
	        	$('.carousel').carousel('next');
	        }
	        swipeNext = swipePrev = false;
	    }
	    function touchMoveCal(e) {
	        var pos = positionCal(e);
	        if( pos.x < $('.carousel').attr('data-touchpos') ){
	        	swipeNext = true;
	        }else{
	        	swipePrev = true;
	        }
	    }
	    function positionCal(e){
	        var x = e.originalEvent.touches[0].pageX;
	        var y = e.originalEvent.touches[0].pageY;
	        x = Math.floor(x);
	        y = Math.floor(y);
	        var pos = {'x':x , 'y':y};
	        return pos;
	    }
	}
	
	$('.acdn-button').on('click', function(){
		$($(this).data('target')).slideToggle(40);
	});
	

	// モーダルからモーダルを開いた時にスクロールさせるイベント
	$('.modal').on('hidden.bs.modal', function () {
		if($('.modal.in').length > 0){
			$('body').addClass('modal-open');
		}
	});
	
    //フォーム要素のキーボード処理
	$("#PasswordForm input").complete( function (keyboardEvent) {
		onEnterAction(this);
    });
	
	$(".btn-passwordset").click(function(){
		$(this).parents('form').submit();
	});
	
	var frameRsizeEvent = function(){
		try {
			$('#headerIframe').height(0);
			$('#headerIframe').height(document.getElementById("headerIframe").contentWindow.document.documentElement.scrollHeight);
			$('#headerIframe').parent().height($('#headerIframe').height());
			$('#mainframe').css({'margin-top': $('#headerIframe').height() + 'px'});
			$('#js-bootstrap-offcanvas').css({'padding-top': ($('#headerIframe').height() + 1) + 'px'});
			$('.offcanvas-toggle').height($('#headerIframe').height());
			$('.menu-trigger').each(function(i, e){
				
			});
		} catch (e) {
		}	
	};
	
	$('#headerIframe').on('load', frameRsizeEvent);
	$(window).on('resize', frameRsizeEvent);
	
	$('.popup-form-link').click(function(){
		if($(this).data('is-sp')){
			if($(this).data('is-android')){
				window.open("", $($(this).data('target-form')).attr('target')).close();
				window.open('', $($(this).data('target-form')).attr('target'),'toolbar=no,menubar=no,status=no,scrollbars=yes,resizable=yes');
			}else{
				if(subwindow != null){
					subwindow.close();
				}
				subwindow = window.open('', $($(this).data('target-form')).attr('target'),'toolbar=no,menubar=no,status=no,scrollbars=yes,resizable=yes');
			}
		}else{
			if(window.name == 'subWindow'){
				this.window.name='';
			}
			
			if($(this).data('is-android')){
				window.open("", $($(this).data('target-form')).attr('target')).close();
				window.open('', $($(this).data('target-form')).attr('target'),'toolbar=no,menubar=no,status=no,scrollbars=yes,resizable=yes,width=1200,height=580');
			}else{
				if($(this).data('is-timerecorder')){
					window.open('','TimeRecorder','toolbar=no,menubar=yes,location=no,status=no,scrollbars=yes,resizable=yes,width=1200,height=580');
				}else{
					if(subwindow != null){
						subwindow.close();
					}
					subwindow = window.open('','subWindow','toolbar=no,menubar=no,status=no,scrollbars=yes,resizable=yes');
				}
			}
		}
		
		
		$($(this).data('target-form')).submit();
	});
});


/*
'************************************************************************
'*  JS関数名    : なし
'*  機能概要    : 画面上部に遷移する(TOPボタン)
'*  引数        : なし
'*  備考        : 
 *  更新履歴    : 
'************************************************************************
*/
$(function() {
  var topBtn = $('#page-top');
  topBtn.hide();
  $(window).scroll(function() {
    if ($(this).scrollTop() > 100) {
      topBtn.fadeIn();
    } else {
      topBtn.fadeOut();
    }
  });
  topBtn.click(function() {
    $('body,html').animate({
      scrollTop: 0
    }, 300);
    return false;
  });
});

/*
'************************************************************************
'*  JS関数名    : なし
'*  機能概要    : 画面下部BBSに遷移する(BBSボタン)
'*  引数        : なし
'*  備考        : 
 *  更新履歴    : 
'************************************************************************
*/

$(function() {
  var bbsBtn = $('#page-bbs');
  bbsBtn.hide();
  $(window).scroll(function() {
    if (isScrolledIntoView('#accordionFour') || isScrolledIntoView('#accordionFive') || isScrolledIntoView('#accordionSix')) {
        bbsBtn.fadeOut();
    } else {
        bbsBtn.fadeIn();
    }
  });
  bbsBtn.click(function() {
	  top1 = $('#accordionFive')[0] ? $('#accordionFive').offset().top :  Infinity;
	  top2 = $('#accordionFour')[0] ? $('#accordionFour').offset().top :  Infinity;
	  top3 = $('#accordionSix')[0] ? $('#accordionSix').offset().top :  Infinity;
	  
	  if(!$('#accordionFive')[0] && !$('#accordionFour')[0] && !$('#accordionSix')[0]){
		  return;
	  }
    $('body,html').animate(
    		{
    			scrollTop: Math.min(
    					top1
    					, Math.min(top2, top3)
    					) - $('.header').height()
    					}
    		);
    return false;
  });
  $(window).trigger('scroll');
});


/*
'************************************************************************
'*  JS関数名    : showFirstModal
'*  機能概要    : 最初のモーダルダイアログを表示する
'*  引数        : なし
'*  備考        : 
 *  更新履歴    : 
'************************************************************************
*/
function showFirstModal(){
	var showModal = $('.pop-up-modal').first();
	if(!showModal){
		return false;
	}
	showModal.modal('show');
	return true;
}

/*
'************************************************************************
'*  JS関数名    : showNextModal
'*  機能概要    : 次のモーダルダイアログを表示する
'*  引数        : 現在のモーダルダイアログ
'*  備考        : 
 *  更新履歴    : 
'************************************************************************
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
 * 要素が画面内に表示されているかを返す
 * @param elem
 * @returns
 */
function isScrolledIntoView(elem) {
	scrollTop = $(window).scrollTop();
	scrollBottom = scrollTop + $(window).height();
	
	if(!$(elem)[0]){
		return false;
	}

	return $(elem).offset().top < scrollBottom 
		 && $(elem).offset().top + $(elem).height() > scrollTop;
}


//発注締状況一覧をポップアップ表示
function ajPopShime(){
  var url = $('.btnHacchuSime').data('url');
  window.open(url,'subWindow');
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

//ローカル変数（実質定数）
var _COOKIE_NAME = "PORTAL_KEY=";

//----- クッキー処理
/**
 * クッキー保存処理。
 *
 * saveCookie(vKey, vValue)
 * 内部的に固定のキー「KEY」で保存する。
 *
 * @param {string} vKey   キー
 * @param {*}      vValue 保存する値
 */
function saveCookie(vKey, vValue) {
    var xJson = _getCookieToJson();
    xJson[vKey] = vValue;
    document.cookie = _COOKIE_NAME + encodeURIComponent(JSON.stringify(xJson)) + ";expires=Fri, 31-Dec-2030 23:59:59;path=/;";
};
/**
 * クッキー読込処理。
 *
 * loadCookie(vKey[, vDefault])
 * 内部的に固定のキー「KEY」で保存されている前提。
 *
 * @param {string} vKey       キー
 * @param {*}      [vDefault] デフォルト値
 * @returns {string} クッキーから読込んだ値、またはデフォルト値（vDefaultが未定義の場合、空文字）。
 */
function loadCookie(vKey, vDefault) {
    var xJson = _getCookieToJson();
    if (typeof xJson[vKey] !== "undefined") {
        return xJson[vKey];
    } else {
        return ((typeof vDefault !== "undefined") ? vDefault : "");
    }
};

/**
 * document.cookieを取得して、JSONオブジェクトにして返却する。
 *
 * @returns {{}} document.cookieのオブジェクト
 * @private
 */
function _getCookieToJson() {
    var xText;
    var allCookies = document.cookie + ";";
    var position = allCookies.indexOf(_COOKIE_NAME);
    if (position !== -1) {
        var startIndex = position + _COOKIE_NAME.length;
        var endIndex = allCookies.indexOf(";", startIndex);
        xText = decodeURIComponent(allCookies.substring(startIndex, endIndex));
    }
    if (typeof xText !== "undefined") {
        try {
            return JSON.parse(xText);
        } catch (ignore) {
            return {};
        }
    } else {
        return {};
    }
};

$(function(){
	if(!$('body').data('back-pressable')){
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
	}
});
