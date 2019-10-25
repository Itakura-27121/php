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

<body onload="frmLogin.KigyoCD.focus();" scroll="no">
	<?= $this->Form->create('', ['name' => 'frmLogin']) // ユーザーログオン用共通機能待ち ?>
		<table border="0" cellpadding="0" cellspacing="0" width="100%">
			<tr>
				<td width="167"><img src="/aspit2/img/portal/logon/userlogontitle.gif" width="167"
					height="43" border="0" alt="ASPITロゴ"></a></td>
				<td width="123"><img src="/aspit2/img/portal/logon/userlogoncampany.gif" width="123"
					height="43" border="0" alt="外食産業向けASP事業"></td>
				<td width="126"><img src="/aspit2/img/portal/logon/userlogonzigyo.gif" width="126"
					height="43" border="0" alt="株式会社アスピット"></td>
				<td width="*" align="right"><img src="/aspit2/img/portal/logon/userlogon_bg.gif"
					width="100%" height="43" border="0" alt="img"></td>
			</tr>
		</table>
		<table border="0" cellpadding="0" cellspacing="0" width="100%"
			height="100%">
			<tr>
				<td border="0" cellpadding="0" cellspacing="0" width="167"
					height="100%">
					<table border="0" cellpadding="0" cellspacing="0" width="167"
						height="100%">
						<tr>
							<td width="167" height="15" valign="top" bgcolor="#e6e6e6"><img
								src="/aspit2/img/portal/logon/userlogon.bg2.gif" width="160" height="9" border="0"
								alt="ASPITロゴ"></a></td>
						</tr>
						<td width="160" height="*" rowspan="5" bgcolor="#e6e6e6"></td>

					</table>

				<td width="*" style="text-align: center;">
					<table border="0" cellpadding="0" cellspacing="0" align="center"
						height="300" width="500">
						<td colspan="2" align="center" height="43" valign="top"><font
							color="orange" style="font-size: 20pt">ユーザーログオン(管理者用)</font></td>
						<tr>
							<td colspan="2" align="center" height="43">
								<?php if(isset($errMsg)): ?>
								<font color="#FF0000" style="font-size: 9pt"><b><?= nl2br(h($errMsg)) ?></b></font>
								<?php else: ?>
								<font color="blue">企業コード、会員様コードを入力してください。</font>
								<?php endif; ?>
							</td>


						<tr>
							<?php //========== 企業コード ========== ?>
							<td align="right" HEIGHT="18" width="50%"><img
								src="/aspit2/img/portal/logon/kigyo.gif" WIDTH="112" HEIGHT="17">&nbsp;&nbsp;&nbsp;</td>
							<td align="left" HEIGHT="18" width="50%"><input type="text"
								name="KigyoCD" size="20" maxlength="8"
								style="ime-mode: disabled"
								onKeyUp="if(window.event.keyCode==13){UserID.focus();}"></td>


						<tr>
							<?php //========== 会員様コード ========== ?>
							<td align="right" width="50%" HEIGHT="17"><img
								src="/aspit2/img/portal/logon/Member.gif" WIDTH="112" HEIGHT="17">&nbsp;&nbsp;&nbsp;
							</td>

							<td align="left" width="50%" HEIGHT="18"><input type="text"
								name="UserID" size="20" maxlength="8" style="ime-mode: disabled"
								onKeyUp="if(window.event.keyCode==13){
										if(KigyoCD.value!='' &amp;&amp; UserID.value!=''){
											if(fnSubmit()){window.document.frmLogin.submit();}
										}else{
											KigyoCD.focus();
										}
									}"></td>


						<tr>
							<?php //========== ボタン ========== ?>
							<td align="right" height="43" width="30%"><span
								style="cursor: hand"> <br> <img id="img01" src="/aspit2/img/portal/logon/logon-a.gif"
									alt="クリックすると選択したユーザ様としてログオンします。"
									onclick="if(fnSubmit()){window.document.frmLogin.submit();}"
									onmouseover="img01.src='/aspit2/img/portal/logon/logon-b.gif';"
									onmouseout="img01.src='/aspit2/img/portal/logon/logon-a.gif';" WIDTH="61"
									HEIGHT="60"> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
							</span></td>
							<td align="left" height="43" width="30%"><span
								style="cursor: hand"> <br> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<img
									id="img02" src="/aspit2/img/portal/logon/back-a.gif" alt="クリックするとトップページに移動します。"
									onclick="fnBack();" onmouseover="img02.src='/aspit2/img/portal/logon/back-b.gif';"
									onmouseout="img02.src='/aspit2/img/portal/logon/back-a.gif';" WIDTH="61" HEIGHT="60">
							</span></td>
						</tr>
					</table>
				</td>
			</tr>
		</table>
		<input type="hidden" name="job" value="0">
	</form>
</body>
</html>