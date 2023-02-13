//予実一覧画面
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
                }, 16);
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
				if (!confirm('予実一覧画面を閉じてよろしいですか？')) {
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
		$(".sortAsc,.sortDesc").hover(function() {
			// カーソルが当たった時の処理
			$(this).css("cursor", "pointer").css("text-decoration","underline");
		}, function() {
			// カーソルが離れた時の処理
			$(this).css("cursor", "default").css("text-decoration","none");
		});
		
		// ソートラベルのツールチップ
		$('label.sortAsc').tooltip({ 
			title: '昇順に並び替える',
			placement: 'left',
			boundary: 'window' 
		});
		$('label.sortDesc').tooltip({ 
			title: '降順に並び替える',
			placement: 'right',
			boundary: 'window' 
		});
	}
	
	// ソート ------------------------
	if(typeof( options ) != 'undefined' ) {
		var yojituList = new List('tblDetailMain', options);
		// ソート完了後,列ヘッダに反映する
		yojituList.on('sortComplete',function(obj){
			var tblData = document.getElementById("tblColHeader");
			for(var i=0;i<obj.items.length;i++) {
				var item = obj.items[i];
				var hd = item.values()['colHdr1'];
				//tblData.rows[i+1].cells[0].innerHtml = hd;
				$(tblData.rows[i+1].cells[0]).html(hd);
			}
		});
	}
	// カスタムソート関数
	function customsort(itemA, itemB, option){
		var hd1 = itemA.values()['sortKeiKbn'];
		var hd2 = itemB.values()['sortKeiKbn'];
		var sk1 = itemA.values()['sortGrpKey'];
		var sk2 = itemB.values()['sortGrpKey'];
	    var ans =0;
	    if(sk1 != sk2){
	    	//グループ内でソート(第１ソートキー)
	    	ans = 0;
			if(sk1 > sk2) {
				ans = (option.order=='desc')?-1:1;
			} else if(sk1 < sk2) {
				ans = (option.order=='desc')?1:-1;
			} 
		} else if(hd1 != hd2) {
	    	// 合計行は常に上部(第２ソートキー)
	    	ans = 0;
			if(hd1 > hd2) {
				ans = (option.order=='desc')?-1:1;
			} else if(hd1 < hd2) {
				ans = (option.order=='desc')?1:-1;
			} 
	    } else {
			var c1 = $(itemA.values()[option.valueName]).text().replace(/,/g,'');
			var c2 = $(itemB.values()[option.valueName]).text().replace(/,/g,'');
			// 数字チェック
			if(!isNaN(c1) && !isNaN(c1)) {
				ans=Number(c1)-Number(c2);
			} else {
				ans = yojituList.utils.naturalSort(c1,c2);
			}
	    }
	    return ans;
	}
	$('input.sortRd:radio').click( function() {
		var id = $(this).attr('id');
		var arr = id.split('_');
		// 固定ヘッダ側も同期
		var rd ="";
		if(arr[0] == "hsortRd") {
			rd =id.substr(1);
		}else{
			rd ="h"+id;
		}
		$('#'+rd).prop('checked', true);
		
	    yojituList.sort(arr[1], {
	      order: arr[2],
	      alphabet: undefined,
	      insensitive: true,
	      sortFunction: customsort
	    });
	});

	// 詳細項目を開く
	$('#detailchkbx').change(function() {
		if($(this).prop('checked')) {
			$('.detailDisp').show();
			$('#tblHeader').width(allWidth);
			$('#detailHeaderContainer').width(allWidth+1);
			$('#tblDetailMain').width(allWidth);
			$('#detailMainContainer').width(allWidth+1);
			$('#dtlDspLabel').text('詳細項目を閉じる');
		} else {
			$('.detailDisp').hide();
			$('#tblHeader').width(detailExWidth);
			$('#detailHeaderContainer').width(detailExWidth+1);
			$('#tblDetailMain').width(detailExWidth);
			$('#detailMainContainer').width(detailExWidth+1);
			$('#dtlDspLabel').text('詳細項目を開く');
		}
	});
	// 行列固定開始（引数はサイズ変更時のコールバック関数）
	if(typeof AspitFixedRowCol !== 'undefined'){
		AspitFixedRowCol.init(resizeCallback);
	}
});

// 行列固定（aspitFixedRowCol.js）から呼ばれるサイズ変更後のコールバック関数
function resizeCallback() {
	var h = $('#tblDetailMain thead').outerHeight();
	$('#colHdrRow').height(h);
	$('#cornerHdrRow').height(h);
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
/**
 * 表示初期処理。
 */
//function asInitialize(vResetFlag) {
//    //フォームコンポーネントの初期化
//    searchForm.reset();
//	// リセット押しているので、検索部は表示しておく
//	$("#searchConditionPannel").prop('checked', true);
//    aspit.closeLoadingWait();
//}
/*
 * リセット処理。
 */
function  yojitsuFormReset() {
    //フォームコンポーネントの初期化
    searchForm.reset();
	
	// リセット押しているので、検索部は表示しておく
	$("#searchConditionPannel").prop('checked', true);
}
/*
* 店舗名クリック時
*/
function postlinkClick(obj) {
	$('#frmhidden input[name="comCd"]').val($(obj).data('comcd'));
	$('#frmhidden input[name="gyotaiCd"]').val($(obj).data('gyotaicd'));
	$('#frmhidden input[name="chikuCd"]').val($(obj).data('chikucd'));
	$('#frmhidden input[name="brcCd"]').val($(obj).data('brccd'));
	
	// ソート状態
	var id = $('input.sortRd:checked').attr('id');
	if(id) {
		var arrid = id.split('_');
		$('#frmhidden input[name="indexFormData[sortCol]"]').val(arrid[1]);
		$('#frmhidden input[name="indexFormData[sortAscDesc]"]').val(arrid[2]);
	}
	console.log($('#frmhidden input[name="indexFormData[sortCol]"]').val());
	console.log($('#frmhidden input[name="indexFormData[sortAscDesc]"]').val());
	
	// 詳細項目 表示/非表示
	var disp=$('#detailchkbx').prop('checked');
	$('#frmhidden input[name="indexFormData[isDetailShow]"]').val(disp ? disp : false);
	
	$('form#frmhidden').submit();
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

// ipad,iphone対応 タッチの場合はhoverを取り除く ⇒これを入れるとレイアウトが崩れてしまう
//	var touch = 'ontouchstart' in document.documentElement
//	|| navigator.maxTouchPoints > 0
//	|| navigator.msMaxTouchPoints > 0;
//
//	if (touch) { // remove all :hover stylesheets
//		try { // prevent exception on browsers not supporting DOM styleSheets properly
//			for (var si in document.styleSheets) {
//				var styleSheet = document.styleSheets[si];
//				if (!styleSheet.rules) continue;
//
//				for (var ri = styleSheet.rules.length - 1; ri >= 0; ri--) {
//					if (!styleSheet.rules[ri].selectorText) continue;
//
//					if (styleSheet.rules[ri].selectorText.match(':hover')) {
//						styleSheet.deleteRule(ri);
//					}
//				}
//			}
//		} catch (ex) {}
//}

/**
* リサイズ時にdivの幅を変える
*/
$(window).resize(function() {
	var h = $("#detailMainContainer table.tblDetailMain").outerHeight();
	var w = $("#detailMainContainer table.tblDetailMain").outerWidth();
	$("#detailMainContainer").height(h+1).width(w+1);
	$("#detailColHeaderContainer").height(h+1);
	$("#detailHeaderContainer").width(w+1);
});