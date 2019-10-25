<?php /** @var \App\View\AspitInfView $this */ ?>
<?php
use Cake\Core\Configure;
use App\Common\Enum\Portal\ToukouTaishou;
use App\Common\Item\AspitSession;

$aspitSession = new AspitSession($this->request->session());
?>
<html>
<head>
<meta HTTP-EQUIV="Content-Type" Content="text/html; charset=x-sjis">
<meta NAME="GENERATOR" Content="Microsoft Visual Studio 6.0">
<link rel="StyleSheet" type="text/css" href="<% = PORTAL_STYLESHEET %>">
<title>ＡＳＰＩＴからのお知らせ</title>
</head>

<script language="JavaScript">
<!--
//ブラウザの戻るボタンを無効化
history.forward();
//-->
</script>

<body style="margin:0px;">
<!-- 処理ﾎﾞﾀﾝ -->
<?= $this->Form->create(null, ['name' => 'frmUpLoad', 'type' => 'post', 'enctype' => 'multipart/form-data', 'id' => 'frmToukou', 'url' =>  '/portal/inf/fileupload']); ?>
<table cellspacing="0" cellpadding="0" border="0" width="750px">
	<tr><td>
	<table width="100%" cellspacing="0" border="0" align="center">
	<?php if(($requestData['hidFileNmOld'] <> "") && ($requestData['hidPhase'] <> 3)): // 旧型式 ?>
		<?php $agintUploadFileCnt = 999; ?>
		<tr>
		<td width="85px" align="right">
			<?= $this->Html->image('Portal/inf/tempfile.gif', ['width' => '85', 'height' => '19']); ?>
		</td>
		<td width="5px"></td>
		<td width="500px">
			<?= h($requestData['hidFileNmOld']); ?>
			<input type="button" value="削除" name="btnDelete" style="width:55;height:19;font-size:12;"
			onClick="frmFile.hidPhase.value=3;frmFile.submit();parent.frmToukou.hidFileRealOld.value=''">
		</td>
		<td>&nbsp;</td>
		</tr>
	<?php else: ?>
		<?php if($agintUploadFileCnt > 0): ?>
			<tr>
			<td width="85px" align="right">
				<?= $this->Html->image('Portal/inf/tempfile.gif', ['width' => '73', 'height' => '17']); ?>
			</td>
			<td width="5px"></td>
			<td width="500px">
				<?= h($agstrUploadFile); ?>
				<input type="button" value="削除" style="width:55;height:19;font-size:13;"
				onClick="frmFile.hidPhase.value=2;frmFile.submit();" name="btnDelete">
			</td>
			<td>&nbsp;</td>
		    </tr>
		<?php else: ?>
			<tr>
			<td width="85px" align="right">
				<?= $this->Html->image('Portal/inf/tempfile.gif', ['width' => '73', 'height' => '17']); ?>
			</td>
			<td width="5px"></td>
			<td width="600px">
				<input type="file" name="filSansho" width="240px" size="60">
				<input type="button" value="クリア" onClick="frmFile.hidPhase.value=0;frmFile.submit();" name="btnClear"
					 style="width:55;height:19;font-size:13;">
			</td>
			<td>&nbsp;</td>
			</tr>
		<?php endif; ?>
	<?php endif; ?>
    </table>
	</td></tr>
	<tr><td width="100%">&nbsp;</td></tr>
	<input type="hidden" name="hidImageFlg" value="<?= h($agstrImageFlg); ?>">
	<input type="hidden" name="hidPdfFlg" value="<?= h($agstrPdfFlg); ?>">
	<input type="hidden" name="hidSessionId" value="<?= h($aspitSession->read('Aspit.AspitID')); ?>">
	<input type="hidden" name="hidCreateDate" value="<?= h($agStrCreateDate); ?>">
	<input type="hidden" name="hidToukouNo" value="<?= h($requestData['hidToukouNo']); ?>">
	<input type="hidden" name="hidUploadFileCnt" value="<?= h($agintUploadFileCnt); ?>">
</table>
<?= $this->Form->end(); ?>
<?= $this->Form->create(null, ['name' => 'frmFile', 'type' => 'post', 'target' => 'ifra_File', 'url' =>  '/portal/inf/file']); ?>
	<input type="hidden" name="hidSessionId" value="<?= h($aspitSession->read('Aspit.AspitID')); ?>">
	<input type="hidden" name="hidCreateDate" value="<?= h($agStrCreateDate); ?>">
	<input type="hidden" name="hidPhase" value=0>
	<input type="hidden" name="hidFileNmOld" value="<?= h($requestData['hidFileNmOld']); ?>">
	<input type="hidden" name="hidFileRealOld" value="<?= h($requestData['hidFileRealOld']); ?>">
<?= $this->Form->end(); ?>
</body>
</html>