<?php

use App\View\AspitView;

/**
 * 「アスピット利用規約画面」ファイル
 *
 * ・Viewクラス
 * @var AspitView $this
 *
 * ・コントローラーで設定したView変数
 * @var bool      $ssoFromAsp   ASP転送か否か
 * @var bool      $usePortal    ポータル利用
 * @var string    $targetUrl    転送先URL
 * @var string    $redirectUrl  ポータル使用時の"hidRedirectUrl"パラメータ
 * @var bool      $redirectBase ベースパス指定済みの場合true
 * @var string    $revision     リビジョン
 *
 * @version Rev 23.6.5   V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） by 吉村
 * @version Rev 23.6.26  V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） by 坊野
 * @version Rev 23.8.28  V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） by 坊野
 */
?>
<!DOCTYPE html>
<html>
<head>
    <?= $this->Html->charset() . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Content-Style-Type', 'content' => 'text/css; charset=utf-8']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Content-Language', 'content' => 'ja']) . PHP_EOL ?>
    <?= $this->Html->meta('format-detection', 'telephone=no') . PHP_EOL ?>
    <title>アスピット利用規約</title>
    <?= $this->Html->css('Aspit.css') . PHP_EOL ?>
    <?= $this->Html->css('TermOfService.css?Rev=23.8.28' . $revision) . PHP_EOL ?>
</head>
<body>

<?= $this->Form->create(null, ['id' => 'form', 'url' => $this->Url->build(['controller' => 'TermOfService', 'action' => 'update', '_base' => false]), 'type' => 'post']); ?>
<div id="mainAreaContainer">
    <div id="title">
        アスピット利用規約
    </div>

    <div id="detailText">
        アスピットの利用を開始するには以下の利用規約に同意していただく必要があります。
        <div id="termOfServiceText">
            <?php
            echo nl2br(htmlspecialchars($this->element('term_of_service')));
            ?>
            <div id="agreeContainer">
                <label>
                    <input type="checkbox" id="agree">利用規約に同意する
                </label>
            </div>
        </div>
    </div>

    <?= $this->Form->hidden('ssoFromAsp', ['value' => $ssoFromAsp]); ?>
    <?= $this->Form->hidden('usePortal', ['value' => $usePortal]); ?>
    <?= $this->Form->hidden('targetUrl', ['value' => $targetUrl]); ?>
    <?= $this->Form->hidden('redirectUrl', ['value' => $redirectUrl]); ?>
    <?= $this->Form->hidden('redirectBase', ['value' => $redirectBase]); ?>
    <div id="gotoPortal" class="disabled">
        アスピットの利用を開始する
    </div>
</div>
<?= $this->Form->end(); ?>

<?php /*▼▼▼ JavaScript ▼▼▼*/ ?>
<?= $this->Html->script('lib/jquery-2.1.0.min.js') . PHP_EOL; ?>
<?= $this->Html->script('TermOfService.js?Rev=' . $revision) . PHP_EOL ?>
</body>
</html>
