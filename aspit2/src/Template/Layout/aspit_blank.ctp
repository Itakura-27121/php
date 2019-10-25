<?php
//インポート
use App\View\AspitView;

/**
 * ・Viewクラス
 * @var AspitView $this
 */
?>
<!DOCTYPE html>
<html>
<?php
/*
 * <head>には以下の通り設定
 * ・文字コード指定：UTF-8
 * ・キャッシュ無効
 * ・電話番号検出無効
 * ・ブラウザタイトル設定
 */
?>
<head>
    <?= $this->Html->charset() . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Content-Style-Type', 'content' => 'text/css; charset=utf-8']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) . PHP_EOL ?>
    <?= $this->Html->meta('format-detection', 'telephone=no') . PHP_EOL ?>
    <title>Aspit</title>
</head>
<body>

<?php /*▼▼▼ 画面メイン部 ▼▼▼*/ ?>
<div id="mainArea">
    <?= $this->fetch('content') ?>
</div>

<?php /*▼▼▼ JavaScript ▼▼▼*/ ?>
<?php /*◆ライブラリJS◆*/ ?>
<?= $this->Html->script('lib/jquery-2.1.0.min.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/underscore-1.6.0.min.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/underscore.string-2.3.0.min.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/moment.min.2.5.1.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/decimal-7.1.1.min.js') . PHP_EOL; ?>

</body>
</html>
