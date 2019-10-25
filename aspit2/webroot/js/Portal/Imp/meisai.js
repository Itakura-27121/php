$(function(){
	/*
	'***********************************************************************************
	'*  関数名     : ASPITからの重要なお知らせ明細　削除ボタン処理
	'*  機能概要   : ASPITからの重要なお知らせ明細　削除ボタン処理
	'*  引数       : なし
	'*  備考       : 明細画面の削除ボタンクリックで発火
	'*  更新履歴   :
	'***********************************************************************************
	*/
	$('#dataDelete').on('click', function(){
		this.disabled=true;
		frmOshirase.hidPhase.value='2';
		if(confirm('削除します。よろしいですか？')){
			frmOshirase.submit();
		}else{
			this.disabled=false;
		};
	});

	/*
	'***********************************************************************************
	'*  関数名     : ASPITからの重要なお知らせ明細　修正ボタン処理
	'*  機能概要   : ASPITからの重要なお知らせ明細　修正ボタン処理
	'*  引数       : なし
	'*  備考       : 明細画面の修正ボタンクリックで発火
	'*  更新履歴   :
	'***********************************************************************************
	*/
	$('#dataModify').on('click', function(){
		this.disabled=true;
		frmOshirase.hidPhase.value='1';
		frmOshirase.selCategory.value=frmOshirase.hidCategory.value;
		frmOshirase.selToukoutaishou.value=frmOshirase.hidToukoutaishou.value;
		frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/imp/toukou';
		frmOshirase.submit();
	});

	/*
	'***********************************************************************************
	'*  関数名     : ASPITからの重要なお知らせ明細　複写ボタン処理
	'*  機能概要   : ASPITからの重要なお知らせ明細　複写ボタン処理
	'*  引数       : なし
	'*  備考       : 明細画面の複写ボタンクリックで発火
	'*  更新履歴   :
	'***********************************************************************************
	*/
	$('#dataCopy').on('click', function(){
		this.disabled=true;
		frmOshirase.hidPhase.value='6';
		frmOshirase.selCategory.value=frmOshirase.hidCategory.value;
		frmOshirase.selToukoutaishou.value=frmOshirase.hidToukoutaishou.value;
		frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/imp/toukou';
		frmOshirase.submit();
	});

	/*
	'***********************************************************************************
	'*  関数名     : ASPITからの重要なお知らせ明細　一覧へボタン処理
	'*  機能概要   : ASPITからの重要なお知らせ明細　一覧へボタン処理
	'*  引数       : なし
	'*  備考       : 明細画面の一覧へボタンクリックで発火
	'*  更新履歴   :
	'***********************************************************************************
	*/
	$('#toIchiranMeisai').on('click', function(){
		this.disabled=true;
		frmOshirase.hidPhase.value='';
		frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/imp';
		frmOshirase.selCategory.value = frmOshirase.hidHoziCategory.value;
		frmOshirase.selToukoutaishou.value = frmOshirase.hidHoziToukouTaishou.value;
		frmOshirase.submit();
	});

	/*
	'************************************************************************
	'*  関数名     : ASPITからの重要なお知らせ明細　前へボタン処理
	'*  機能概要   : ASPITからの重要なお知らせ明細　前へボタン処理
	'*  引数       : なし
	'*  備考       : 明細画面の前へボタンクリックで発火
	'*  更新履歴   :
	'************************************************************************
	*/
	$('#prevData').on('click', function(){
		this.disabled=true;
		frmOshirase.hidPhase.value=3;
		frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/imp/meisai';
		frmOshirase.hidToukouNo.value=$("#prevData").val();
		frmOshirase.submit();
	});

	/*
	'************************************************************************
	'*  関数名     : ASPITからの重要なお知らせ明細　次へボタン処理
	'*  機能概要   : ASPITからの重要なお知らせ明細　次へボタン処理
	'*  引数       : なし
	'*  備考       : 明細画面の次へボタンクリックで発火
	'*  更新履歴   :
	'************************************************************************
	*/
	$('#nextData').on('click', function(){
		this.disabled=true;
		frmOshirase.hidPhase.value=3;
		frmOshirase.action='/' + CLIENT_PHP_BASE + '/portal/imp/meisai';
		frmOshirase.hidToukouNo.value=$("#nextData").val();
		frmOshirase.submit();
	});
});
