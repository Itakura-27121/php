<?php
/**
 * ・Viewクラス
 *
 * @var \App\View\AppView $this
 * ・コントローラーで設定したView変数
 * @var array             $maintenance
 * @var string            $resultMessage
 */
?>

<!DOCTYPE html>
<html>
<head>
    <?php /*◆文字コード指定◆*/ ?>
    <?= $this->Html->charset() ?>
    <?= $this->Html->meta(['http-equiv' => 'Content-Style-Type', 'content' => 'text/css; charset=utf-8']) ?>

    <?php /*◆キャッシュ無効要求◆*/ ?>
    <?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) ?>
    <?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) ?>
    <?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) ?>
    <title>エラー</title>
    <style>
        body {
            font-size: 10pt;
            color: #000000;
            background: #ffffff;
        }

        .message {
            margin: 50px 15px;
            color: #ff0000;
            font-weight: bold;
            text-align: center;
        }
    </style>
</head>
<body>
<div class="message">
    <?php foreach ($maintenance as $message): ?>
        <?= $message ?><br><br>
    <?php endforeach; ?>
    <?= lfToBr(h($resultMessage)) ?>
</div>
</body>
</html>
