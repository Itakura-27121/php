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
<?= $this->Html->css('Portal/common/bootstrap-reboot.min.css'); ?>
<?= $this->Html->css('Portal/common/bootstrap.css'); ?>
<?= $this->Html->css('Portal/common/calendar.css'); ?>
<?= $this->Html->css('Portal/common/ss_common'); ?>
<?= $this->Html->css('Portal/common/ss_main.css'); ?>
<?= $this->Html->css('Portal/common/ss_footer'); ?>
<?= $this->Html->css('Portal/common/ss_aside'); ?>
<?= $this->Html->css('Portal/common/ss_header'); ?>
<?= $this->Html->css('Portal/aspit_Food'); ?>
<?= $this->Html->css('Portal/frame'); ?>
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
<?= $this->Html->script(get_holidays_aspit_js_lib()) . PHP_EOL; ?>

<?= $this->AspitFood->makeScript(
		[
				'number' => [['const' => 'CLIENT_DEVICE_NUMBER', 'value' =>  $this->getAspitSession()->deviceNumber()]],
				'string' => [['const' => 'CLIENT_PHP_BASE', 'value' => AspitPath::getBasePathOfPhp() ]]
		]); ?>
<?= $this->Html->script('Portal/common/js_common.js'); ?>
<?= $this->Html->script('Portal/common/jquery_bottom-1.0.js'); ?>
<?= $this->Html->script('Portal/common/bootstrap.min.js'); ?>
<?= $this->Html->script('Portal/common/content_resize_parent.js'); ?>
<?= $this->Html->script('Portal/common/aspit-message.js'); ?>
<?= $this->Html->script('Portal/common/moment.js'); ?>
<?= $this->Html->script('Portal/common/js_calender.js'); ?>
<?= $this->Html->script('Portal/common/calendar_button.js'); ?>
<?= $this->Html->script('Portal/common/tkf110.js'); ?>
<?= $this->Html->script('Portal/aspit_Food'); ?>
<?= $this->Html->script('Portal/common/detail_header.js'); ?>

<?= $this->Html->script('Portal/aspit_Portal') ?>
<?= $this->Html->script($program_js) ?>

<!-- その他個別設定 -->
<?= $this->fetch('script') ?>

<link rel="icon" href="./common/img/Aspit.ico" type="image/x-icon" />
</head>

<body>
<?php $isSp =$this->isSmartphone() || $this->isTablet(); ?>
	<div id="header" <?php if($isSp): ?> class="sp-header" <?php endif; ?>>
		<?php
			$headerUrl = ['controller' => 'header'];
			if($isSp){
				$headerUrl['action'] = 'index_s';
			}
			if(isset($headerParam)){
				$headerUrl['?'] = $headerParam;
			}
		?>
		<?= $this->Html->tag('iframe', '', ['src' => $this->Url->build($headerUrl), 'name'=>"header1", 'id'=>"header1",'frameborder'=>"0"]) ?>
		<?= $this->fetch('header') ?>
	</div>

	<div id="contents1" onclick="">
	    <?php if($this->fetch('aside')): ?>
		<div id="side" style="overflow:auto; border:none;" class="col-md-3">
			<div class="row box">
				<aside class="col-md-12 MenuPane">
					<?= $this->fetch('aside') ?>
				</aside>
			</div>
		</div>
		<div id="contents3" class="col-md-<?= $this->fetch('aside') ? 9 : 12 ?>">
			<?= $this->fetch('content') ?>
		</div>
	    <?php else: ?>
			<?= $this->fetch('content') ?>
		<?php endif; ?>
		<div class="item-dummy col-md-12" style="height:80px;"></div>
	</div>
    <?= $this->fetch('modal') ?>

<?php /*◆<script>タグの作成処理（PHP混在部での変数設定）◆*/ ?>
<?= $this->AspitFood->makeScript($jsParameters); ?>

</body>
</html>
