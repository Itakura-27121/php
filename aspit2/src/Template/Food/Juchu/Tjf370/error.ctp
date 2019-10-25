<?php
/**
 * ・Viewクラス
 * @var \App\View\AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var string                  $resultMessage
 * ・AspitFoodViewで設定したView変数
 * @var string                  $program_css
 */
?>
<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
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
    <title>発注締状況一覧</title>
    <?= $this->Html->css($program_css) . PHP_EOL ?>
</head>
<?php
/*
 * <body>には以下の通り設定
 * ・画面固有
 * ・JavaScript
 *   ・ライブラリJS
 *   ・画面固有JS
 */
?>
<body>
<div id="messageContainer">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
    </div>
    <div class="flexbox-flex-end">
        <input type="button" id="closeButtonErr" value="閉じる"/>
    </div>
</div>
<script>
    document.getElementById("closeButtonErr").addEventListener("click", function () {
        window.close()
    });
</script>
</body>
</html>
