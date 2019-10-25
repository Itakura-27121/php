<?php
//インポート
use App\View\AppView;
use Cake\Core\Configure;

//Viewクラス
/**
 * @var AppView $this
 */
//コントローラーで設定したView変数
/**
 * @var \Exception $error
 */
$this->layout = 'default';
?>
<!DOCTYPE html>
<html>
<?php
/*
 * <head>には以下の通り設定
 * ・文字コード指定：UTF-8
 * ・キャッシュ無効
 * ・ファビコン指定
 * ・ブラウザタイトル設定
 * ・CSS設定
 *   ・全画面共通CSS
 */
?>
<head>
    <?= $this->Html->charset() . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Content-Style-Type', 'content' => 'text/css; charset=utf-8']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) . PHP_EOL ?>
    <?= $this->Html->meta(['link' => '/img/icon/Favicon_apple.png', 'rel' => 'apple-touch-icon', 'type' => 'image/png']) . PHP_EOL; ?>
    <?= $this->Html->meta('favicon.ico', '/img/icon/Favicon_default.ico', ['type' => 'icon']) . PHP_EOL; ?>
    <?php if ($this->request->is('mobile')): ?>
        <?= $this->Html->meta('viewport', 'width=device-width, initial-scale=1') . PHP_EOL ?>
    <?php endif; ?>
    <title>ポータルログオン画面</title>
    <?= $this->Html->css('Aspit.css') . PHP_EOL ?>
</head>
<body class="error">
<div class="error" id="error_main">
    <div class="error" id="error_message">
        <?= $error->getMessage() ?>
    </div>
    <div class="error">
        <a href="<?= h(Configure::read('Aspit.url.home')) ?>">Aspitホームへ移動する</a>
    </div>
</div>
<script type="text/javascript" language="JavaScript">
    history.forward();
</script>
</body>
</html>
<!--__ASPIT_CUSTOM_ERROR__-->
