/************************************************************************
 *  ファイル名  : js_sortable.js
 *  機能概要    : 共通処理関数群
 *  備考        : ショートカット設定、ポータル設定用のソート機能
 *  更新履歴    :
 ************************************************************************/

$(function() {
	$(document).on("click",'.add-button', function(){
		add_list($(this));
	});
	$(document).on("click",'.remove-button', function(){
		del_list($(this).parent());
	});
	$(document).on("click",'.select-button', function(){
		select_list($(this).parent());
	});
	$(document).on("click",'.replace-button', function(){
		replace_list($(this).data('list'), true);
	});
	$(document).on("click",'.select-replace', function(){
		select_list($(this));
	});
	$(document).on("click",'.icon-replace', function(){
		replace_list($(this).data('list'), false);
		$('#order form input[name^=order]').each(function(i,e){$(e).val(i+1)});
	});
});



function select_list(elm) {
	if (elm.hasClass("ui-selected")) {
		//選択済み要素をクリックで解除
		elm.removeClass('ui-selected');
		$('#sortable1 .box-dashed').hide();
		$('#sortable1 .select-container').toggleClass('mode-select', false);
	} else {
		// 選択を解除する
		$('#sortable1 .ui-selected').removeClass('ui-selected');
		// 選択する
		elm.addClass('ui-selected');
		// 挿入用アイコン表示
		$('#sortable1 .box-dashed').show();
		$('#sortable1').find(elm).prev().hide();
		$('#sortable1').find(elm).next().hide();
		
		$('#sortable1 .select-container').toggleClass('mode-select', true);
	}
}

function replace_list(val) {
	var nm1 = $('#sortable1 .ui-selected').attr('name');

	$('#sortable1 > li[name="space-' + val + '"]').after($('#sortable1 > li[name="space-' + nm1 + '"]'));
	$('#sortable1 > li[name="space-' + val + '"]').after($('#sortable1 > li[name="' + nm1 + '"]'));
	$('#sortable1 .ui-selected').removeClass('ui-selected');
	$('#sortable1 .box-dashed').hide();

	$('#sortable1 .select-container').toggleClass('mode-select', false);
}

function showHideSelectButton(){
	$('#sortable1 > li.box-radius span.select-button').toggleClass('display-hidden', $('#sortable1 > li.box-radius').size() < 2);
}

function hideIconPlus(){
	$('#sortable1 > li.box-radius span.icon-plus').hide();
}

function addAddButton(){
 	$('#sortable2 > li.box-radius').addClass('add-button');
}

function showHideFileButton(){
	$('#file_clear_icon').toggle($('#fileName').val() != "");
	$('#file_select_icon').toggle($('#fileName').val() == "");
	$('label#upFile').text($('#fileName').val() == "" ? '選択されていません' : $('#fileName').val());
}

$(function() {
	 tabcanflg = false;
	 submitflg = false;
	 tabname = "";

	 var data = '';
	 var tabForm = '';
	 var defaultFileInput = $('.logo-input').clone();
	 showHideFileButton();
	 
	//登録クリック
	$(document).on("click",'#commandKaikakeShogo', function(){
		if(confirm("更新します。よろしいですか？")){
			$('.tab-pane.active form').submit();
			$('.iframe').off().on('load', function() {
				alert('登録が完了しました。');
				formPortalTop.submit();
			});
		}
	});
	//アイコンをクリックした場合は、ファイル選択をクリックした挙動とする
	$(document).on('click', '#file_select_icon', function() {
	   $('.logo-input').trigger('click');
	});

	$(document).on('change', '.logo-input', function() {
		$('#fileName').val(this.files[0].name);
		showHideFileButton();
	});

	$(document).on('click','#file_clear_icon',function(){
		$('#fileName').val("");
		$('.logo-input').replaceWith(defaultFileInput);
		showHideFileButton();
	});
	
	$(document).on('submit', '.tab-pane.active form', function(){
		if($(this).find('.hyoujiday').size() > 0){
			var validate = true;
			$(this).find('.hyoujiday').each(function(i,e){
				var day = e.value;
				if(!aspit.notEmpty(day)){
					alert('日数を入力してください。');
					validate = false;
					$(e).focus();
					return false;
				}
				if(!aspit.isValidMaxLength(day ,2) || !aspit.isValidNumericCode(day)){
					alert('日数は半角数値の2字数以内で入力してください。');
					validate = false;
					$(e).focus();
					return false;
				}
				return true;
			});
			
			if(!validate){
				return false;
			}
		}
		if($(this).find('.file-limit').get(0)){
			$fileLimit = $(this).find('.file-limit');
			if(!aspit.notEmpty($fileLimit.val())){
				alert('容量を入力してください。');
				$fileLimit.focus();
				return false;
			}
			if(!aspit.isValidNumericCode($fileLimit.val()) || !aspit.isValidMaxLength($fileLimit.val() ,4)){
				alert('容量は半角数値の4字数以内で入力してください。');
				$fileLimit.focus();
				return false;
			}
			if(($fileLimit.val() - 0) > 100){
				alert('100MBを超える容量は、設定できません。');
				$fileLimit.focus();
				return false;				
			}
			if(($fileLimit.val() - 0) < $fileLimit.data('used')){
				return confirm('現在の使用量より小さい値が設定容量に指定されています。反映しますか？');
			}
		}
	});
	
	$('[data-toggle="tab"]').on('show.bs.tab', function (e) {
		if (data && data != JSON.stringify($('.tab-pane.active form').serializeArray())){
			if(!confirm('ポータル設定が変更されています。変更内容を反映しますか？')){
				revertForm();
		    }else{
				$('.tab-pane.active form').submit();
				e.preventDefault();
				var target = e.currentTarget;
				$('.iframe').off().on('load', function() {
					commitForm();
					alert('変更内容を反映しました。');
					$(target).tab('show');
				})
		    }
		}
	});

	$('[data-toggle="tab"]').on('shown.bs.tab', function (e) {
		commitForm();
		//e.preventDefault();
	});
	
	$('.pstab li:first a').tab('show');
	

	function revertForm(){
		$('#sortable1 .select-container').toggleClass('mode-select', false);
		$('.tab-pane.active form').replaceWith(tabForm);
	}

	function commitForm(){
		$('#sortable1 .select-container').toggleClass('mode-select', false);
		data = JSON.stringify($('.tab-pane.active form').serializeArray());
		tabForm = $('.tab-pane.active form').clone();
	}
	
});








