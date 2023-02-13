<?php
use App\Common\Utility\AspitPath;

?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=992" />

 <?= $this->Html->meta(['link' => '/img/icon/Favicon_apple.png', 'rel' => 'apple-touch-icon', 'type' => 'image/png']) . PHP_EOL; ?>
 <?= $this->Html->meta('favicon.ico', '/img/icon/Favicon_default.ico', ['type' => 'icon']) . PHP_EOL; ?>


<title><?= $browserTitle ?></title>
<!-- システム共通CSS -->
<?= $this->Html->css('Portal/common/bootstrap.css'); ?>
<?= $this->Html->css('Portal/common/ss_common.css'); ?>
<?= $this->Html->css('Portal/common/ss_header'); ?>
<?= $this->Html->css('Portal/common/ss_aside'); ?>
<?= $this->Html->css('Portal/common/ss_main.css'); ?>
<?= $this->Html->css('Portal/common/ss_footer'); ?>
<!-- ﾀﾌﾞﾚｯﾄ用 <link rel="StyleSheet" type="text/css" href="../common/css/ss_input_number.css"> -->

<?= $this->Html->css('Portal/common/ss_common_search.css'); ?>
<?php if($needPortalCss ?? true): ?>
<?= $this->Html->css('Aspit'); ?>
<?= $this->Html->css('Portal/aspit_Food'); ?>
<?= $this->Html->css('Portal/Portal'); ?>
<?php endif; ?>
<!-- // TODO cssの整理  -->
<?= $this->Html->css('Portal/Faq'); ?>

<!-- デモ画面用CSS -->
<?= $this->Html->css($program_css) ?>

<?= $this->fetch('css') ?>

<!-- システム共通JavaScript -->

<?= $this->Html->script('lib/jquery-2.1.0.min.js'); ?>
<?= $this->Html->script('lib/underscore-1.6.0.min.js'); ?>
<?= $this->Html->script('lib/underscore.string-2.3.0.min.js'); ?>
<?= $this->Html->script('lib/moment.min.2.5.1.js'); ?>

<?= $this->Html->script('Portal/common/js_common.js'); ?>

<?= $this->Html->script('Portal/common/bootstrap.min.js'); ?>


<?= $this->Html->script('Portal/common/aspit-message.js'); ?>
<?= $this->AspitFood->makeScript(
		[
				'number' =>	[['const' => 'CLIENT_DEVICE_NUMBER', 'value' =>  $this->getAspitSession()->deviceNumber()]],
				'string' => [['const' => 'CLIENT_PHP_BASE', 'value' => AspitPath::getBasePathOfPhp() ]]
		]); ?>
<?= $this->Html->script('Portal/aspit_Food.js'); ?>

<?= $this->Html->script('Portal/Faq.js') ?>
<!-- デモ画面用JavaScript -->
<?= $this->Html->script($program_js) ?>

<!-- その他個別設定 -->
<?= $this->fetch('script') ?>

</head>
<body>
	<div id="contents1"  onclick="">
		<?php if($this->fetch('aside')): ?>
		<div id="side" class="col-md-3">
			<div class="row box">
	    		<?= $this->fetch('aside') ?>
			</div>
		</div>
	    <?php endif; ?>
		<div id="contents3" class="col-md-<?= $this->fetch('aside') ? '9' : '12' ?>">
	    	<?= $this->fetch('content') ?>
	    </div>
	</div>
	<div id="idPopupBackgroundWrapper" class="PopupBackgroundWrapper" >&nbsp;</div>
	<?=  $this->Html->image('Portal/icon/pageTop.png', ['id' => 'idScrollBlock', 'title' => "画面の上部にスクロール"]) ?>
	<?= $this->Html->image('Portal/icon/LoadingWait.gif', ['id' => 'imageLoadingWait'] ) ?>
<?= $this->fetch('form') ?>
</body>
</html>