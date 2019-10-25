$(function() {
	$(document).on("click",'#AllMenu .add-button:not(.disabled)', function(){
		add_list($(this));
	});
	$(document).on("click",'.remove-button', function(e){
		del_list($(this).parent());
		e.stopPropagation();
	});
	$(document).on("click",'#frmShortcut .select-button', function(){
		select_list($(this));
	});
	$(document).on("click",'.replace-button', function(e){
		replace_list($(this).data('list'));
	});
	$(document).on("click",'.return-button', function(){
		$('#frmShortcut').attr('action', $(this).data('action'));
		$('#frmShortcut').submit();
	});
	$(document).on("click",'.update-button', function(){
		if (confirm("更新します。よろしいですか？")) {
			$('input[name="delFlag"]').val(1);
			$('#frmShortcut').attr('action', $(this).data('action'));
			$('#frmShortcut').submit();
			$('.iframe').off().on('load', function() {
				formPortalTop.submit();
			});
		}
	});
});

function view_element() {
	// ショートカット設定済み機能のリスト取得
	var str = '';
	var elis = $('#sortable1 > li:not(.box-dashed)');
	$(elis).each(function(){
		str = str + $.trim($(this).text()) + '\n';
	});
	alert(str);
}

function add_list(elm) {
	// ショートカット設定済み機能に追加
	var eul = $('#sortable1');
	eul.append(elm.clone());
	eul.append($('.box-dashed:first').first().clone().attr('name', 'space-' + elm.attr('name')).data('list', elm.attr('name')));
	elm.toggleClass('disabled', true);
	showHideSelectButton();
}

function select_list(elm) {
	if (elm.hasClass("ui-selected")) {
		//選択済み要素をクリックで解除
		elm.removeClass('ui-selected');
		$('.box-dashed').hide();
		$('.select-container').toggleClass('mode-select', false);
	} else {
		// 選択を解除する
		$('.ui-selected').removeClass('ui-selected');
		// 選択する
		elm.addClass('ui-selected');
		// 挿入用アイコン表示
		$('.box-dashed').show();
		$('#sortable1').find(elm).prev().hide();
		$('#sortable1').find(elm).next().hide();

		$('.select-container').toggleClass('mode-select', true);
	}
}

function select_list2(val) {
	var eli = $('.sortable-menu-list > li[name="' + val + '"]');
	if (eli.hasClass("ui-selected")) {
		//選択済み要素をクリックで解除
		eli.removeClass('ui-selected');
		$('.box-dashed').hide();
	} else {
		// 選択を解除する
		$('.ui-selected').removeClass('ui-selected');
		// 選択する
		eli.addClass('ui-selected');
		// 挿入用アイコン表示
		$('.box-dashed').show();
	}
}

function del_list(elm) {
	// 挿入用の隠しliも削除
	$('#sortable1').find('.box-dashed')
		.filter(function(){ return $(this).data('list') == elm.attr('name')})
		.remove();
	$('#AllMenu li[name="' + elm.attr('name') + '"]').toggleClass('disabled', false);;
	// ショートカット設定済み機能から削除
	elm.remove();
	showHideSelectButton();
}

function replace_list(val) {
	var nm1 = $('.ui-selected').attr('name');
	if ($('#sortable1 > li[name="space-' + nm1 + '"]').length == 0) {
		// 設定済みに無い場合、追加してから
		add_list($('.ui-selected'));
	}
	$('#sortable1 > li[name="space-' + val + '"]').after($('#sortable1 > li[name="space-' + nm1 + '"]'));
	$('#sortable1 > li[name="space-' + val + '"]').after($('#sortable1 > li[name="' + nm1 + '"]'));
	$('.ui-selected').removeClass('ui-selected');
	$('.box-dashed').hide();

	$('.select-container').toggleClass('mode-select', false);
}


function showHideSelectButton(){
	$('#sortable1 > li.box-radius span.select-button').toggleClass('display-hidden', $('#sortable1 > li.box-radius').size() < 2);
}
