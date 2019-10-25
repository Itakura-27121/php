<?php
//インポート
use App\View\AppView;

/**
 * ・Viewクラス
 *
 * @var AppView $this
 * ・コントローラーで設定したView変数
 * @var string  $strPath 転送先URL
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
    <title>転送します</title>
</head>

<body>
<script type="text/javascript">
    top.location.href = '<?= h($strPath) ?>'
</script>
</body>
</html>
