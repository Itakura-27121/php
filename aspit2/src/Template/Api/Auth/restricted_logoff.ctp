<?php
/**
 * ・Viewクラス
 *
 * @var \App\View\AppView $this
 */
?>

<?php /* リダイレクトを行う */ ?>
<html>
<head>
    <?= $this->Html->charset() ?>
    <?= $this->Html->meta(['http-equiv' => 'Content-Style-Type', 'content' => 'text/css; charset=utf-8']) ?>
    <?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) ?>
    <?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) ?>
    <?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) ?>
    <title>ログオフ</title>
    <style>
        body {
            font-size: 10pt;
            color: #000000;
            background: #ffffff;
        }

        .message {
            padding: 50px 15px;
            color: #ff0000;
            font-weight: bold;
            text-align: center;
        }
    </style>
</head>

<body>
<div class="message">
    画面を閉じてください
</div>
<script type="text/javascript">
    window.close();
</script>
</body>
</html>
