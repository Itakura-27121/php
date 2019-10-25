
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<title>ユーザーログオン(管理者用)</title>

<?= $this->Html->css('Portal/common/bootstrap'); ?>
<?= $this->Html->css('Portal/common/ss_common.css'); ?>
<?= $this->Html->css('Logon/Logon') ?>


<?= $this->Html->script('lib/jquery-2.1.0.min.js'); ?>

<?= $this->Html->script('Portal/common/bootstrap.min.js'); ?>

<?= $this->Html->script('Portal/UserLogon/index.js'); ?>
<!-- アイコン設定 -->

<?= $this->Html->meta(['link' => '/img/icon/Favicon_apple.png', 'rel' => 'apple-touch-icon', 'type' => 'image/png']) . PHP_EOL; ?>
<?= $this->Html->meta('favicon.ico', '/img/icon/Favicon_default.ico', ['type' => 'icon']) . PHP_EOL; ?>
    
</head>

<body class="container nopadding">
	<header>
		<span class="clearfix"></span>
		<div class="row margin-top-15">
			<div class="col-md-12">
				<?= $this->Html->image('Portal/common/透過ASPITロゴ.gif', ['class' => 'Logo1']) ?>
				<h1 class="text-warning"style="display: inline;margin-left: 120px;">ユーザーログオン(管理者用)</h1>
			</div>
		</div>
	</header>
	<main class="maintable2">
		<?= $this->Form->create(false, ['url' => ['prefix' => 'api', 'controller' => 'auth', 'action' => 'userLogon'], 'name' => 'logonForm', 'novalidate' =>true]) ?>
		<article>
			<div class="row align-middle">
				<div class="col-md-12 text-center">
					<?php if($errMsg ?? false): ?>
						<h4 class="logon-red font-weight-bold"><?= nl2br(h($errMsg)) ?></h4>
					<?php else: ?>
						<h4 class="text-white font-weight-bold">企業コード、会員様コードを入力してください。</h4>
					<?php endif; ?>
				</div>
			</div>
			<div class="row align-middle text-center">
				<h4 class="midasi">企業コード</h4>
				<input type="tel" name="KigyoCD" id="KigyoCD" maxlength="8" pattern="[0-9]*" class="form-control userLogonInf inline-block">
				<h5 class="tyusyaku">半角数字</h5>
			</div>
			<div class="row align-middle text-center">
				<h4 class="midasi">会員様コード</h4>
				<input type="text" name="UserID" id="UserID" maxlength="8" class="form-control userLogonInf inline-block">
				<h5 class="tyusyaku">半角英数字</h5>
			</div>
		</article>
		<article>
			<div class="row align-bottom">
				<div class="col-md-6 col-md-offset-3 col-xs-6 col-xs-offset-3 text-center">
					<button type="submit" class="btn btn-logon w-50">ログオン</button>
				</div>
				<div class="col-md-2 col-md-offset-0 col-xs-12 col-xs-offset-0 text-center">
					
					<?= $this->Html->link(
							$this->Html->image('Portal/common/リセット.png').'&nbsp;戻る'
							,['controller' => 'top']
							,[
									'escapeTitle' => false
									, 'class' => 'btn btn-lg btn-default btn-back'
							]
					) ?>
				</div>
			</div>
		</article>
		<?= $this->Form->end() ?>
	</main>
</body><!-- /container -->
</html>

