//収支集計画面
$(function () {
    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
	$(document).on("click", ".text-button, .image-button", function () {
        $(".text-button, .image-button").prop("disabled", true);
        switch (this.id) {
            case "commandUpdate":
                //最新データ作成
                asOnClickExecute();
                break;
            case "actionToggleCriteria": // ⇒初期「閉じる」があるためcssで実装
                //検索条件の開閉（タイトルコンテンツ）
                // 固定ヘッダの再表示
        		window.setTimeout(function () {
	            	if(typeof AspitFixedRowCol !== 'undefined'){
	            		AspitFixedRowCol.refresh();
	            	}else{
	                    $('#Content').trigger('scroll');
	            	}
                }, 10);
                break;
            case "actionResetCriteria":
                //入力リセット（抽出条件コンテンツ）
                if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
                    //asInitialize(true);
					yojitsuFormReset();
                }
                break;
            case "actionSearch":
                //検索（要求部その他）
                $(this).parents('form').submit()
                break;
            case "commandBackTo":
                //メニューに戻る（コマンドリスト）
                if (aspit.isFunction(afConfirmForPageClosing) && !afConfirmForPageClosing()) {
                    break;
                }
                formBackToMenu.submit();
                break;
			case "commandClose":
				// 閉じる
				if (!confirm('収支集計画面を閉じてよろしいですか？')) {
					break;
				}
				window.open('about:blank','_self').close();
				break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button").prop("disabled", false);
        }, 100);
    });

	// モバイルの場合はツールチップ,hover不要
	if(aspit.isPc()) {
		$('table.tblColHeader tr[class^="oyaKamoku"]').hover(function() {
			// カーソルが当たった時の処理
			$(this).css("cursor", "pointer");
		}, function() {
			// カーソルが離れた時の処理
			$(this).css("cursor", "default");
		});
	}

	// アコーディオン
	$('table.tblColHeader tr[class^="oyaKamoku"]').click( function() {
		var hdrrow = $(this).attr('class').match(/^oyaKamoku\d+/)[0];
		var tglrow = hdrrow.replace(/^oya/,'ko');
		var h = 0;
		if($("#tblColHeaderMain ."+tglrow+":first").css("display")=="none") {
			h = getRow_Height(tglrow,true);
			setDivTblHeight(h,true);
			$("."+tglrow).show();
			$("."+hdrrow+">td span").removeClass("imgPlus");
			$("."+hdrrow+">td span").addClass("imgMinus");
		} else {
			// 孫も隠す
			$("#tblColHeaderMain ."+tglrow).each(function(i, elem) {
				var cnm = $(elem).attr('class').match(/oyaKamoku\d+/);
				if(cnm!=null) {
					var mago = cnm[0].replace("oya","ko");
					h = h + getRow_Height(mago,false);
					$("."+mago).hide();
					$("."+cnm[0]+">td span").removeClass("imgMinus");
					$("."+cnm[0]+">td span").addClass("imgPlus");
				}
			});
			h = h + getRow_Height(tglrow,false);
			setDivTblHeight(h,false);
			$("."+tglrow).hide();
			$("."+hdrrow+">td span").removeClass("imgMinus");
			$("."+hdrrow+">td span").addClass("imgPlus");
		}
	});
	// 行列固定開始（引数はサイズ変更時のコールバック関数）
	if(typeof AspitFixedRowCol !== 'undefined'){
		AspitFixedRowCol.init();
	}
});

/**
 * 対象分の高さ取得（アコーディオン表示）
 */
function getRow_Height(tglrow,flgShow) {
	var cnt = 0;
	if(flgShow){
		cnt = $("#tblColHeaderMain ."+tglrow+":hidden").length;
	} else {
		cnt = $("#tblColHeaderMain ."+tglrow+":visible").length;
	}
	return cnt * 34;
}
/**
 * Div,Table高さ取得（アコーディオン表示）
 */
function setDivTblHeight(h,flgShow) {
	var tblh = $("#tblColHeaderMain").height();
	if(flgShow) {
		$(".tblColHeader").height(tblh + h);
		$(".tblDetailMain").height(tblh + h);
		$("#detailMainContainer").height(tblh + h + 1);
		$("#detailColHeaderContainer").height(tblh + h + 1);
	} else {
		$(".tblColHeader").height(tblh - h);
		$(".tblDetailMain").height(tblh - h);
		$("#detailMainContainer").height(tblh - h + 1);
		$("#detailColHeaderContainer").height(tblh - h + 1);
	}
}
/**
 * 実行ボタン押下時処理。
 */
function asOnClickExecute() {
		event.preventDefault();
		var simeY = $('#shimeYM_Y').val();
		var simeM = $('#shimeYM_M').val();
		//console.log($('#commandUpdate').data('url'));
		if (!confirm(simeY + '年' + simeM + '月の最新データを作成します。よろしいですか？')) {
			return false;
		}

		$('#idScrollBlock').click();
		
		$.ajax({
			type: 'POST',
			url: $('#commandUpdate').data('url'),
			data: $('#searchForm').serializeArray(),
			dataType:'json'
		}).done(function(data){
			if(data.resultMessage){
				$('#exeStatusMessageText').html(data.resultMessage);
				$('#exeStatusMessageContainer').show();
				return false;
			}
		});
}
/*
 * リセット処理。
 */
function  yojitsuFormReset() {
    //フォームコンポーネントの初期化
    searchForm.reset();

	// リセット押しているので、検索部は表示しておく
	$("#searchConditionPannel").prop('checked', true);
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version {History}
 */
function afConfirmForPageClosing() { // jshint ignore:line
    return true;
}

/**
* リサイズ時にdivの幅を変える
*/
$(window).resize(function() {
	var h = $("#detailMainContainer ul.yokoTbl").outerHeight();
	var w = $("#detailMainContainer ul.yokoTbl").outerWidth();
	$("#detailMainContainer").height(h+1).width(w+1);
	$("#detailHeaderContainer").width(w+1);
});