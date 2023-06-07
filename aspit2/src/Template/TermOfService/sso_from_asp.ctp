<?php

use App\View\AspitView;

/**
 * 「アスピット利用規約画面」からポータル画面へ転送するためのファイル
 *
 * ・Viewクラス
 * @var AspitView $this
 *
 * ・コントローラーで設定したView変数
 * @var bool      $usePortal   ポータル利用
 * @var string    $targetUrl   転送先URL
 * @var string    $redirectUrl ポータル使用時の"hidRedirectUrl"パラメータ
 *
 * @version Rev 23.6.5   V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） by 吉村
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
