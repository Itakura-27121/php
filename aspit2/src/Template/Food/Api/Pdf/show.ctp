<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var string        $url
 * @var string        $title
 */
?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Frameset//EN" "http://www.w3.org/TR/html4/frameset.dtd">
<!--suppress RequiredAttributes, HtmlDeprecatedTag, SpellCheckingInspection -->
<html>
<head>
    <?= $this->Html->charset() . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) . PHP_EOL ?>
    <title><?= h($title); ?></title>
    <script language="JavaScript">
        <!--
        //ブラウザの戻るボタンを無効化
        history.forward();
        //-->
    </script>
</head>
<frameset rows="*" cols="*">
    <frame name="fraKensaku" scrolling="no" src="<?= h($url); ?>">
</frameset>
</html>
