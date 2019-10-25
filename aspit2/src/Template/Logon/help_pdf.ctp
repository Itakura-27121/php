<!DOCTYPE html>
<html lang="ja">
<head>
    <?= $this->Html->charset() . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Content-Style-Type', 'content' => 'text/css; charset=utf-8']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) . PHP_EOL ?>
    <?= $this->Html->meta(['link' => '/img/icon/Favicon_apple.png', 'rel' => 'apple-touch-icon', 'type' => 'image/png']) . PHP_EOL; ?>
    <?= $this->Html->meta('favicon.ico', '/img/icon/Favicon_default.ico', ['type' => 'icon']) . PHP_EOL; ?>
    
	<?= $this->Html->script('lib/jquery-2.1.0.min.js'); ?>
	<?= $this->Html->script('Portal/common/bootstrap.min.js'); ?>
	<title>PDFリーダーの設定方法</title>
    <?= $this->Html->css('Portal/common/ss_common.css'); ?>
    <?= $this->Html->css('Portal/common/bootstrap'); ?>
    <?= $this->Html->css('Logon/login') ?>
    <?= $this->Html->css('Logon/login_layer') ?>
</head>

<body>
	
	<?= $this->html->image('logon/kensyo/pdf/0.gif', ['class'=> "img-responsive"]) ?>
</body><!-- /container -->
</html>
