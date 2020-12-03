<?php 
use App\Common\Enum\UserType; 
use App\Common\Item\AspitSession;
use App\Common\Utility\AspitPath;
use App\Common\Enum\Device;
$session = new AspitSession( $this->request->session());
?>
<!DOCTYPE html>
<html lang="ja">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0">
	
	 <?= $this->Html->meta(['link' => '/img/icon/Favicon_apple.png', 'rel' => 'apple-touch-icon', 'type' => 'image/png']) . PHP_EOL; ?>
	 <?= $this->Html->meta('favicon.ico', '/img/icon/Favicon_default.ico', ['type' => 'icon']) . PHP_EOL; ?>
	
	<?= $this->Html->css('Portal/common/bootstrap.css'); ?>
	<?= $this->Html->css('Portal/bootstrap-theme.min') ?>
	<?= $this->Html->css('Portal/bootstrap.offcanvas.min') ?>
	<?= $this->Html->css('Portal/common.css') ?>
	<?= $this->Html->css('Portal/bg-color') ?>
	<?= $this->Html->css('Portal/calendar') ?>
	<?= $this->Html->css('Portal/portal-root') ?>
	<?= $this->Html->css('Portal/portal-top') ?>
	
	<?= $this->Html->script('Portal/jquery-3.2.1.min') ?>
	<?= $this->Html->script('Portal/jquery.easing.1.3') ?>
	<?= $this->Html->script('Portal/common/bootstrap.min.js'); ?>
	<?= $this->Html->script('Portal/bootstrap.offcanvas.min') ?>
	<?= $this->Html->script('Portal/iscroll.js') ?>
	
	<?= $this->Html->script($program_js) ?>

	<title><?= $browserTitle ?></title>
</head>
<body class="body-offcanvas nopadding" data-back-pressable="<?= $this->eqDeviceType(Device::IOS) ?>">
	<header class="clearfix">
		<div
			class="navbar navbar-default navbar-offcanvas navbar-offcanvas-right"
			role="navigation" id="js-bootstrap-offcanvas">
			<div class="row bg-primary">
				<h4 class="text-center text-white">
					<strong>ポータルトップメニュー</strong>
				</h4>
			</div>
			<ul class="nav navbar-nav">
				<li><?= $this->Html->link('ASPITからの重要なお知らせ',['controller' => 'imp']) ?></li>
				<?php $kozin = $session->logonUserType() == UserType::ASPIT ? '/'.AspitPath::getBasePathOfAsp ().'/MNT/default.asp' : '/'.AspitPath::getBasePathOfAsp ().'/MNT/passkoushin.asp' ?>
				<li><a href="<?= $kozin ?>">会員様個人情報</a></li>
				<?php if($portalMenu['useLogonHis']): ?>
				<li><a href="<?= '/'.AspitPath::getBasePathOfAsp ().'/loginH/default.asp'?>">ログオン履歴</a></li>
				<?php endif; ?>
				<?php if($session->adminUserType() != UserType::ASPIT): ?>
				<li><a href="<?= '/'.AspitPath::getBasePathOfAsp ().'/food/tm/tmfk70/default.asp' ?>">簡単ログオン設定</a></li>
				<?php endif; ?>
				<?php if(!in_array($session->logonUserType(), [UserType::MAKER,UserType::SHIIRE])): ?>
				<li><a id="EiseiKanri" href="http://www.kao.co.jp/pro/aspit/index.html"
					title="衛生管理情報サービス">実践&emsp;衛生管理の基礎知識</a></li>
				<?php endif; ?>
				
				<?php if(in_array($session->logonUserType(), [UserType::ASPIT])): ?>
					<?php if(!$portalMenu['switchingChkS']): ?>
					<li>
						<?= $this->Html->link(
								'企業・ユーザー紐付け設定'
								, ['controller' => 'switching']
								, ['escapeTitle' => false]
						); ?>
					</li>
					<?php endif; ?>
				<?php endif; ?>
				
				<li><?= $this->Html->link('ポータル設定',['controller'=>'top', 'action' => 'setting']) ?></li>
			</ul>
		</div>
	</header>
	<div style="height: 50px; position: fixed; top: 0; left: 0; right: 0; z-index: 99;">
		<?php
			$headerUrl = ['controller' => 'header', 'action' => 'indexS'];
			if(isset($headerParam)){
				$headerUrl['?'] = $headerParam;
			}
		?>
		<iframe id="headerIframe" src="<?= $this->Url->build($headerUrl) ?>" class="header"></iframe>
	</div>
	<a class="offcanvas-toggle menu-trigger" data-toggle="offcanvas" data-target="#js-bootstrap-offcanvas" style="position: fixed; top: 0; right: 0; background: #d33b36; z-index: 999;">
		<div>
			<span></span> <span></span><span></span>
		</div>
	</a>
	<div id="mainframe" style="margin-top: 50px;">
		<?= $this->fetch('content') ?>
	    <?= $this->fetch('modal') ?>
	</div>
	<script type="text/javascript" language="JavaScript">
	</script>
</body>
</html>