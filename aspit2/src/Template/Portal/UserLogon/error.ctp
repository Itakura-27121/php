<html>
<!--Revision 11.1.26 -->
<head>
<meta http-equiv="Content-Type" content="text/html; charset=x-sjis">
<meta NAME="GENERATOR" Content="Microsoft Visual Studio 6.0">
<title>ユーザログオン画面(管理者用)</title>
<style type="text/css">
<!--
td, th {
	font-size: 9pt
}
-->
</style>
<script language="JavaScript">
<!--

//chg sta Rev 11.1.26  ﾁｪｯｸ処理とsubmit処理を分割
// 『ログオン』押下時処理
function fnSubmit()
{
    if( window.document.frmLogin.KigyoCD.value == '' )
    {
        alert("企業コードを入力してください。") ;
        return false;
    }
    if( window.document.frmLogin.UserID.value == '' )
    {
        alert("会員様コードを入力してください。") ;
        return false;
    }
    window.document.frmLogin.job.value = '1';
    return true;
//  window.document.frmLogin.submit() ;
}
//chg end Rev 11.1.26

// 『戻る』押下時処理
function fnBack()
{
    window.document.frmLogin.job.value = '2'
    window.document.frmLogin.submit() ;
}
//-->
</script>
</head>

<body bgcolor="gray">
<br><br><br><br>
<center>
<h3><?= nl2br(h($errMsg)) ?></h3>
<br><br>
<?php if(!empty($returnURL)): ?>
	<a href="<?= h($returnURL) ?>"><?= $this->Html->image('portal/logon/modoru.gif',['width' => 90, 'height' => 18]) ?></a>
<?php else: ?>
	<a href="<?= $this->Url->build(['controller' => 'top']) ?>"><?= $this->Html->image('portal/logon/modoru.gif',['width' => 90, 'height' => 18]) ?></a>
<?php endif; ?>
</center>
</body>
</html>