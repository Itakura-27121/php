<?php
//インポート
use App\Common\Utility\AspitPath;
use App\View\AppView;

/**
 * ・Viewクラス
 *
 * @var AppView $this
 *
 * ・コントローラーで設定したView変数
 * @var bool    $ssoFromAsp    ASP転送か否か
 * @var bool    $usePortal     ポータル利用
 * @var string  $targetUrl     転送先URL
 * @var string  $redirectUrl   ポータル使用時の"hidRedirectUrl"パラメータ
 * @var bool    $redirectBase  ベースパス指定済みの場合true
 * @var string  $logonPageType ログオンページタイプ（'0':通常、'1':トーホーフードサービス（portal_tfs）向け、'2':ポケットフーズ（portal_p）向け）
 * @version  Rev 23.6.5   V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） by 吉村
 */
$target = ($logonPageType === AspitPath::PORTAL_TFS || $logonPageType === AspitPath::PORTAL_P) ? '_top' : '_self';
$action = AspitPath::getBaseUrlOfPhp() . '/term-of-service'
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
<?= $this->Form->create(NULL, ['name' => 'frmRedirect', 'type' => 'post', 'url' => $action, 'target' => $target]); ?>
<?= $this->Form->hidden('ssoFromAsp', ['value' => $ssoFromAsp ? 1 : 0]); ?>
<?= $this->Form->hidden('usePortal', ['value' => $usePortal ? 1 : 0]); ?>
<?= $this->Form->hidden('targetUrl', ['value' => $targetUrl]); ?>
<?= $this->Form->hidden('redirectUrl', ['value' => $redirectUrl]); ?>
<?= $this->Form->hidden('redirectBase', ['value' => $redirectBase ? 1 : 0]); ?>
<?= $this->Form->end(); ?>
</body>
<script type="text/javascript">
    history.forward();
    document.frmRedirect.submit();
</script>
</html>
