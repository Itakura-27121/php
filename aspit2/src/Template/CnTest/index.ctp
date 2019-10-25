<?php

use App\View\AppView;

/**
 * ・Viewクラス
 * @var AppView $this
 * ・コントローラで設定したView変数
 * @var array         $messages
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
 * ・CSS設定
 *   ・全画面共通CSS
 *   ・業務画面共通CSS
 *   ・業務カテゴリCSS
 *   ・画面固有CSS
 */
?>
<head>
    <?= $this->Html->charset() . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Content-Style-Type', 'content' => 'text/css; charset=utf-8']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) . PHP_EOL ?>
    <?= $this->Html->meta('format-detection', 'telephone=no') . PHP_EOL ?>
    <title>証明証テストページ</title>
</head>
<body>
<h1>証明証テストページ</h1>
<ul>
    <?php foreach ($messages as $message): ?>
    <li><?= h($message) ?></li>
    <?php endforeach; ?>
</ul>
</body>
</html>
