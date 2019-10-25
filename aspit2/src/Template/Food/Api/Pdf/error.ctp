<?php
//インポート
use App\View\AppView;

/**
 * ・Viewクラス
 * @var AppView $this
 * ・コントローラーで設定したView変数
 * @var string  $resultMessage
 */
?>
<html>
<head>
    <?= $this->Html->charset() . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) . PHP_EOL ?>
    <title>帳票出力エラー</title>
    <script>
        <!--
        //ブラウザの戻るボタンを無効化
        history.forward();
        //-->
    </script>
</head>
<body>
<?= h($resultMessage); ?>
</body>
</html>
