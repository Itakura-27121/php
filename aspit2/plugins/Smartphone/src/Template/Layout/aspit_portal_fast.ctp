<?php
use App\Common\Utility\AspitPath;

?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<!--<meta name="viewport" content="width=992" />-->
<meta name="viewport" content="width=device-width,initial-scale=0.7,minimum-scale=0.7,user-scalable=yes" />

 <?= $this->Html->meta(['link' => '/img/icon/Favicon_apple.png', 'rel' => 'apple-touch-icon', 'type' => 'image/png']) . PHP_EOL; ?>
 <?= $this->Html->meta('favicon.ico', '/img/icon/Favicon_default.ico', ['type' => 'icon']) . PHP_EOL; ?>

<title><?= $browserTitle ?></title>
<!-- システム共通CSS -->
<?= $this->Html->css('Portal/common/bootstrap-reboot.min.css'); ?>
<?= $this->Html->css('Portal/common/bootstrap.css'); ?>
<?= $this->Html->css('Portal/common/calendar.css'); ?>
<?= $this->Html->css('Portal/common/ss_common'); ?>
<?= $this->Html->css('Portal/aspit_Food'); ?>
<?= $this->Html->css('Portal/aspit_portal_fast'); ?>
<?= $this->Html->css('Aspit'); ?>

<?= $this->fetch('AspitCss',$this->Html->css('Portal/Portal')); ?>
<!-- ﾀﾌﾞﾚｯﾄ用 <link rel="StyleSheet" type="text/css" href="../common/css/ss_input_number.css"> -->

<!-- デモ画面用CSS -->
<?= $this->Html->css($program_css) ?>

<?= $this->fetch('css') ?>

<!-- システム共通JavaScript（レイヤ表示で使用） -->
<?= $this->Html->script('lib/jquery-2.1.0.min.js'); ?>
<?= $this->Html->script('lib/underscore-1.6.0.min.js'); ?>
<?= $this->Html->script('lib/underscore.string-2.3.0.min.js'); ?>
<?= $this->Html->script('lib/moment.min.2.5.1.js'); ?>
<?= $this->Html->script('lib/decimal-7.1.1.min.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/holidays-17.10.25.js') . PHP_EOL; ?>

<?= $this->AspitFood->makeScript(
		[
				'number' => [['const' => 'CLIENT_DEVICE_NUMBER', 'value' =>  $this->getAspitSession()->deviceNumber()]],
				'string' => [['const' => 'CLIENT_PHP_BASE', 'value' => AspitPath::getBasePathOfPhp() ]]
		]); ?>
<?= $this->Html->script('Portal/common/js_common.js'); ?>
<?= $this->Html->script('Portal/common/bootstrap.min.js'); ?>
<?= $this->Html->script('Portal/common/aspit-message.js'); ?>
<?= $this->Html->script('Portal/common/moment.js'); ?>
<?= $this->Html->script('Portal/aspit_Food.js'); ?>
<?= $this->Html->script('Portal/common/list.min.js'); ?>
<?= $this->Html->script('Portal/aspit_portal_fast.js'); ?>

<!-- その他個別設定 -->
<?= $this->fetch('script') ?>

<?php /*▼▼▼ JavaScript ▼▼▼*/ ?>
<?php /*◆<script>タグの作成処理（PHP混在部での変数設定）◆*/ ?>
<?= $this->AspitFood->makeScript($jsParameters); ?>
<?php /*◆画面固有JS◆*/ ?>
<?= $this->Html->script($program_js); ?>

</head>
<body>
<?php /*◆◆◆ メイン領域の外枠開始 ◆◆◆*/ ?>
<div id="mainAreaContainer">
	<div id="commandAnchor">
		<div id="commandContainer" class="flexbox-space-between">
			<ul id="commandAreaLeft" class="flexbox-flex-start">
				<?= $this->fetch('commandListLeft') ?>
			</ul>
			<ul id="commandAreaRight" class="flexbox-flex-end">
				<?= $this->fetch('commandListRight') ?>
			</ul>
		</div>
	</div>
	<div id="Content">
		<?= $this->fetch('content') ?>
	</div>
</div>
<?php /*◆◆◆ メイン領域の外枠終了 ◆◆◆*/ ?>

<!-- その他個別設定 -->
<?= $this->fetch('scriptfooter') ?>

<?= $this->fetch('modal') ?>

<?php /*▼▼▼ レイヤ用領域 ▼▼▼*/ ?>
<?=  $this->Html->image('Portal/icon/pageTop.png', ['id' => 'idScrollBlock', 'title' => "画面の上部にスクロール"]) ?>
<?= $this->Html->image('icon/LoadingWait.gif', ['id' => 'imageLoadingWait']) . PHP_EOL; ?>
<div id="layerLevel3Container" class="layer-container layer-container-3"></div>
<div id="layerLevel2Container" class="layer-container layer-container-2"></div>
<div id="layerLevel1Container" class="layer-container layer-container-1"></div>
<div id="layerCalenderContainer" class="layer-container"></div>
<div id="layerInputNumberContainer" class="layer-container"></div>
<div id="layerLoadingWaitBackground" class="layer-background"></div>
<div id="layerLevel3Background" class="layer-background"></div>
<div id="layerLevel2Background" class="layer-background"></div>
<div id="layerLevel1Background" class="layer-background"></div>
<div id="layerDescriptions"></div>
<?php /*◆◆◆ レイヤ用領域の終了 ◆◆◆*/ ?>

</body>
</html>
