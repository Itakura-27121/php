$(function(){
	$('#faqMasterForm').submit(function(){
		if($('input[name="dispNo"]').val() == ''){
			alert('表示順を入力してください。');
			return false;
		}
		if($('input[name="dispNo"]').val().match(/[^0-9]+/)){
			alert('表示順は半角3桁以内で入力してください');
			return false;
		}
		if($('input[name="faqMasterName"]').val() == ''){
			alert('ヘルプマスタ名を入力してください。');
			return false;
		}

		if(!aspit.validateMaxLength($('input[name="faqMasterName"]'), 'ヘルプマスタ名', 30)){
			return false;
		}
		return true;
	});
	
	$('aside .selected').toggleClass('active', true);
	$( 'input[name="selCategory"]:radio' ).change(function(){
		$(this).parents('form').submit();
	});
});

//共通定義の上書き
/**
* 指定されたテキスト要素の最大長チェックを行う。
*
* aspit.validateMaxLength($target, name, maxLength[, rule])
*
* @param {object} $target   : 判定対象のテキスト要素。
* @param {string} name      : 判定対象の名称。
* @param {number} maxLength : 最大長（※全角文字を2文字で数える）。
* @param {object} [rule]    : 変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
* @returns {boolean} 妥当な場合true
*/
Aspit.prototype.validateMaxLength = function ($target, name, maxLength, rule) {
 var value = aspit.convertByRule($target.val(), rule);
 $target.val(value);
 if (value === "") {
     return true;
 }
 if (!aspit.isValidMaxLength(value, maxLength)) {
     alert(name + 'は半角' + maxLength + '字(全角'+ ~~(maxLength / 2) +'字)以内で入力してください。');
     aspit.setFocus($target);
     return false;
 }
 //OK
 return true;
};
