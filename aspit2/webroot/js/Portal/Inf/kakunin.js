$(function(){
	/*
	'************************************************************************
	'*  関数名     : ASPITからのお知らせ投稿結果　戻るボタン処理
	'*  機能概要   : ASPITからのお知らせ投稿結果　戻るボタン処理
	'*  引数       : なし
	'*  備考       : 投稿結果画面の戻るボタンクリックで発火
	'*  更新履歴   :
	'************************************************************************
	*/
	$('#Return').on('click', function(){
		this.disabled=true;
		frmOshirase.hidPhase.value='5';
		frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/inf/toukou';
		frmOshirase.submit();
	});

	/*
	'************************************************************************
	'*  関数名     : ASPITからのお知らせ投稿結果　書き込むボタン処理
	'*  機能概要   : ASPITからのお知らせ投稿結果　書き込むボタン処理
	'*  引数       : なし
	'*  備考       : 投稿結果画面の書き込むボタンクリックで発火
	'*  更新履歴   :
	'************************************************************************
	*/
	$('#Write').on('click', function(){
		this.disabled=true;
		if (frmOshirase.hidToukouNo.value == '') {
			frmOshirase.hidPhase.value='2';
		} else {
			frmOshirase.hidPhase.value='3';
		}
		frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/inf/kakunin';
		frmOshirase.submit();
	});

	/*
	'************************************************************************
	'*  関数名     : ASPITからのお知らせ投稿　一覧へボタン処理
	'*  機能概要   : ASPITからのお知らせ投稿　一覧へボタン処理
	'*  引数       : なし
	'*  備考       : 完了画面の一覧へボタンクリックで発火
	'*  更新履歴   :
	'************************************************************************
	*/
	$('#toIchiran').on('click', function(){
			frmOshirase.submit();
	});
});
