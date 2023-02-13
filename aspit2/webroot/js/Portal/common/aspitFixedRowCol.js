var AspitFixedRowCol = new function()
{
	var PX = "px";
	var POS_FIXED    = 1;
	var POS_MIX      = 2;
	var _positionMode = 2;
	
	var fixedHeader = null;
	var _resizeTimerId = null;
	var _execFlag = false;
	var _resizeCallback = null;
	var _scrollEndId ;
	
	/* ブラウザ情報 */
	var _isSafari = false;
	var _isMobile = false;
	
	var hdrflg = false;

	this.init = function(fncResizeCallback)
	{
		var isFirstCall = (fixedHeader == null);
		if (isFirstCall) {
			// 初回
			var ua = navigator.userAgent.toLowerCase();
			_isSafari = (ua.indexOf("safari") >= 0) && (ua.indexOf("chrome") < 0);
			_isMobile = (ua.indexOf("mobile") >= 0);
			
			if (_isMobile) {
				// タブレットの場合,POS_FIXED
				_positionMode = POS_FIXED;
			}
		}

		fixedHeader = new _FixedHeader();
		hdrflg = fixedHeader.init();
		
		if(hdrflg) {
			// リサイズのcallback関数
			_resizeCallback = fncResizeCallback;
			
			_addEventListener(window, "resize", _onBodyResize);
			_addEventListener(window, "scroll", _onBodyScroll);
			_addEventListener(window, "touchmove", _onBodyScroll);
			if (_isMobile) {
				_addEventListener(window, "orientationchange", _onBodyResize);
			}
		}
	}

	this.refresh = function() {
		if(hdrflg) {
			_executeResize();
		}
	}
	
	function _onBodyScroll()
	{
		fixedHeader.onBodyScroll();
	}

	function _onBodyResize()
	{
		// 実行中の body の onResize は無視する。
		if (_execFlag) return; // 処理中

		// resize イベントは連続的に発生する可能性があるのですぐ処理しない。
		if (_resizeTimerId != null) clearTimeout(_resizeTimerId);
		var func = function() { _executeResize(); };
		_resizeTimerId = setTimeout(func, 500);
	}
	function _executeResize()
	{
		_execFlag = true;
		_resizeTimerId = null;

		fixedHeader.onBodyResize();
		
		// リサイズ時のコールバック
		if(_resizeCallback != null) {
			_resizeCallback();
		}
		_execFlag = false;
	}
	/*
	 * イベントリスナーの追加
	 */
	function _addEventListener(obj, event, func)
	{
		if (obj.addEventListener) {
			obj.addEventListener(event, func, false);
		} else
		if (obj.attachEvent) { // (_isIE)
			obj.attachEvent("on" + event, func);
		}
	}

	/*
	 * _FixedHeader 内部クラス
	 */
	function _FixedHeader() {
		var _bodyScrollLeft = -1;
		var _bodyScrollTop = -1;
		var _timerId_adjustLeft = null;
		var _timerId_adjustTop = null;
		
		var _tblSource = null;
		var _tblHeader = null;
		var _tblNumber = null;
		var _tblCorner = null;
		var _bodyHeader = null;	// commandAnchor

		var _bodyTop = 0;		//commandAnchorの高さ
		var _bodyLeft = 0;
		var _timerId_bodyScroll = null;
		
		this.init = function()
		{
			_tblSource = document.getElementById("detailMainContainer");
			_tblHeader = document.getElementById("detailHeaderContainer");
			_tblNumber = document.getElementById("detailColHeaderContainer");
			_tblCorner = document.getElementById("detailKadoHeaderContainer");
			_bodyHeader = document.getElementById("commandAnchor");
			
			if (_bodyHeader) _bodyTop = Math.max(_rect(_bodyHeader).bottom, 0);
			
			// 初期全てFixed
			_tblHeader.style.position = "fixed";
			_tblHeader.style.marginTop  = "0px";
			_tblHeader.style.marginLeft = "0px";
			_tblHeader.style.left = "0px";
			_tblHeader.style.minWidth  = "1px";
			_tblHeader.style.minHeight = "1px";
			_tblHeader.style.top  = _bodyTop + PX;

			_tblNumber.style.position = "fixed";
			_tblNumber.style.marginTop  = "0px";
			_tblNumber.style.marginLeft = "0px";
			_tblNumber.style.left = "0px";
			_tblNumber.style.minWidth  = "1px";
			_tblNumber.style.minHeight = "1px";
			_tblNumber.style.top  = _bodyTop + PX;

			_tblCorner.style.position = "fixed";
			_tblCorner.style.marginTop  = "0px";
			_tblCorner.style.marginLeft = "0px";
			_tblCorner.style.left = "0px";
			_tblCorner.style.minWidth  = "1px";
			_tblCorner.style.minHeight = "1px";
			_tblCorner.style.top  = _bodyTop + PX;
			
			// debug
			//_tblHeader.style.transform = "translate3d(0, 0, 0)";
			//_tblNumber.style.transform = "translate3d(0, 0, 0)";
			//_tblCorner.style.transform = "translate3d(0, 0, 0)";
			//_tblHeader.style.transform = "translateZ(0)";
			//_tblHeader.style.webkitTransform = "translateZ(0)";
			//_tblNumber.style.transform = "translateZ(0)";
			//_tblNumber.style.webkitTransform = "translateZ(0)";
			//_tblCorner.style.transform = "translateZ(0)";
			//_tblCorner.style.webkitTransform = "translateZ(0)";
			
			return _tblSource && _tblHeader && _tblNumber && _tblCorner ? true : false;
		}
		
		this.onBodyScroll = function()
		{
			if (_bodyHeader) _bodyTop = Math.max(_rect(_bodyHeader).bottom, 0);
			
			
			_onBodyScroll();
		}
		this.onBodyResize = function()
		{
			if (_bodyHeader) _bodyTop = Math.max(_rect(_bodyHeader).bottom, 0);
			_onBodyScroll(true);
		}
		
		// _onBodyScroll2
		function _onBodyScroll(isFirst)
		{
			var topChanged = (_getBodyScrollTop() != _bodyScrollTop);
			var leftChanged = (_getBodyScrollLeft() != _bodyScrollLeft);
			_bodyScrollTop = _getBodyScrollTop();
			_bodyScrollLeft = _getBodyScrollLeft();
			if (topChanged && leftChanged) isFirst = true;

			var srcRect = _tblSource.getBoundingClientRect();
			var showHeader = ((_tblHeader != null) &&
				(srcRect.top < _bodyTop) &&
				(srcRect.bottom >= _tblHeader.offsetHeight + _bodyTop));
			var showNumber = ((_tblNumber != null) &&
				(srcRect.left < _bodyLeft));
			
			// 表示・非表示
			if (_tblHeader != null) _showTable(_tblHeader, showHeader);
			if (_tblNumber != null) _showTable(_tblNumber, showNumber);
			if (_tblCorner != null) _showTable(_tblCorner, (showHeader && showNumber));
			
			//
			// POS_MIX の場合
			// absolute と fixed の切り替え。
			//
			if ((_positionMode == POS_MIX) && (_tblHeader != null)) {
				var style = _tblHeader.style;
				if (isFirst || (topChanged && (style.position == "absolute"))) {
					// absolute --> fixed
					style.position = "fixed";
					style.left = srcRect.left + PX;
					style.top = _bodyTop + PX;
					if (_tblCorner != null) _tblCorner.style.top = style.top;
				} else
				if (!topChanged && leftChanged && (style.position == "fixed")) {
					// fixed --> absolute
					style.position = "absolute";
					style.left = (_bodyScrollLeft + srcRect.left) + PX;
					style.top = (_bodyScrollTop + _bodyTop) + PX;
				}
				_adjustHeaderLeft(false);
				_adjustHeaderTop();
			}
			if ((_positionMode == POS_MIX) && (_tblNumber != null)) {
				var style = _tblNumber.style;
				if (isFirst || (leftChanged && (style.position == "absolute"))) {
					// absolute --> fixed
					style.position = "fixed";
					style.left = _bodyLeft + PX;
					style.top = srcRect.top + PX;
				} else
				if (!leftChanged && topChanged && (style.position == "fixed")) {
					// fixed --> absolute
					style.position = "absolute";
					style.left = (_bodyScrollLeft + _bodyLeft) + PX;
					style.top = (_bodyScrollTop + srcRect.top) + PX;
				}
				_adjustNumberTop(false);
				_adjustNumberLeft();
			}
			//
			// POS_FIXED の場合
			//
			if (_positionMode == POS_FIXED) {
				_tblHeader.style.left = srcRect.left + PX;
				_tblNumber.style.top = srcRect.top + PX;
				_tblHeader.style.top = _bodyTop + PX;
				if (_tblCorner != null) _tblCorner.style.top = _tblHeader.style.top;
				_adjustHeaderLeft(false);
				_adjustNumberTop(false);
			}
			
			if ((_tblHeader != null) && leftChanged) _adjustHeaderLeft(false);
			if ((_tblNumber != null) && topChanged) _adjustNumberTop(false);
			
			
			clearTimeout( _scrollEndId ) ;

			_scrollEndId = setTimeout( function () {
				if (_bodyHeader) _bodyTop = Math.max(_rect(_bodyHeader).bottom, 0);
				_onBodyScroll();
			}, 100 ) ;
		}
		function _getBodyScrollTop()
		{
			if (document.body.scrollTop) return document.body.scrollTop;
			return document.documentElement.scrollTop;
		}
		function _getBodyScrollLeft()
		{
			if (document.body.scrollLeft) return document.body.scrollLeft;
			return document.documentElement.scrollLeft;
		}
		function _showTable(table, show)
		{
			if (table == null) return;

			var value = (show ? "block" : "none");
			if (table.style.display == value) return;
			table.style.display = value;
		}
		function _adjustHeaderTop()
		{
			if (_tblHeader == null) return;
			var rect = _rect(_tblHeader);
			if (rect.top <= _bodyTop) return;

			_tblHeader.style.top = (_bodyTop + _pixel(_tblHeader.style.top) - rect.top) + PX;
		}
		function _adjustNumberLeft()
		{
			if (_tblNumber == null) return;
			var rect = _rect(_tblNumber);
			if (rect.left <= _bodyLeft) return;

			_tblNumber.style.left = (_bodyLeft + _pixel(_tblNumber.style.left) - rect.left) + PX;
		}
		function _adjustHeaderLeft(atOnce)
		{
			if (_tblHeader == null) return;
			if (!atOnce) {
				if (_timerId_adjustLeft != null) clearTimeout(_timerId_adjustLeft);
				_timerId_adjustLeft = setTimeout(function() { _adjustHeaderLeft(true); }, 200);
				return;
			}
			_timerId_adjustLeft = null;
			// 現在見えている列のずれを計算
			var minLeft = 0;
			var maxLeft = document.documentElement.clientWidth;

			var diff = 0;
			var srcLeft = _rect(_tblSource).left;
			var dstLeft = _rect(_tblHeader).left;
			diff = dstLeft - srcLeft;
			if (diff == 0) return; // 差分なし

			var left = _pixel(_tblHeader.style.left) - diff;
			_tblHeader.style.left = left + PX;
		}
		
		function _adjustNumberTop(atOnce)
		{
			if (_tblNumber == null) return;
			if (!atOnce) {
				if (_timerId_adjustTop != null) clearTimeout(_timerId_adjustTop);
				_timerId_adjustTop = setTimeout(function() { _adjustNumberTop(true); }, 200);
				return;
			}
			_timerId_adjustTop = null;

			// 現在見えている行のずれを計算
			var minTop = 0;
			var maxTop = document.documentElement.clientHeight;
			if (_isVisible(_tblHeader)) {
				minTop += _offsetHeight(_tblHeader);
			}

			var diff = 0;
			var srcTop = _rect(_tblSource).top;
			var dstTop = _rect(_tblNumber).top;
			diff = dstTop - srcTop;
			if (diff == 0) return; // 差分なし
			
			var top = _pixel(_tblNumber.style.top) - diff;
			_tblNumber.style.top = top + PX;
		}
		
	}

	function _isVisible(table)
	{
		return (table != null) && (table.style.display == "block");
	}
	function _offsetWidth(element)
	{
		var rect = _rect(element);
		return rect.right - rect.left;
	}
	function _pixel(str)
	{
		if (str.match(/px$/) != null) {
			str = str.substring(0, str.length - 2); // 最後の "px" を削除
		}
		return Number(str);
	}
	function _offsetHeight(element)
	{
		var rect = _rect(element);
		return rect.bottom - rect.top;
	}
	function _rect(element)
	{
		return element.getBoundingClientRect();
	}
}
