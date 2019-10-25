<?php
/**
 * ・Viewクラス
 *
 * @var \App\View\AppView $this
 * ・コントローラーで設定したView変数
 * @var bool              $usePortal   ポータル利用の場合
 * @var string            $targetUrl   転送先URL
 * @var string            $redirectUrl ポータル使用時の"hidRedirectUrl"パラメータ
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
<form name="ssoForm" method="post" action="<?= h($targetUrl) ?>">
    <?php if ($usePortal): ?>
        <input type="hidden" name="hidRedirectUrl" value="<?= h($redirectUrl) ?>">
    <?php else: ?>
        <input type="hidden" name="hidStartMode" value="2">
    <?php endif; ?>
</form>
<script type="text/javascript">
    window.ssoForm.submit();
</script>
</body>
</html>
