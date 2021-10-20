<?php
//インポート
use App\Common\Utility\AspitPath;
use App\View\AppView;

/**
 * ・Viewクラス
 * @var AppView $this
 * @var array   $menuLinkUrlList
 */
?>
<h1>AspitPathTest</h1>

<div>
    <ul>
        <li>getBasePathOfAsp()＝<?= AspitPath::getBasePathOfAsp() ?></li>
        <li>getBasePathOfPhp()＝<?= AspitPath::getBasePathOfPhp() ?></li>
        <li>isReferOfAsp('/food/menu/')＝<?= strval(AspitPath::isReferOfAsp('/food/menu/')) ?></li>
        <li>isReferOfPhp('/portal/top')＝<?= strval(AspitPath::isReferOfPhp('/portal/top')) ?></li>
        <li>getPathOfPdf()＝<?= AspitPath::getPathOfPdf() ?></li>
        <li>getPathOfFileServerPdf()＝<?= AspitPath::getPathOfFileServerPdf() ?></li>
        <li>getPathOfFileServerUpload()＝<?= AspitPath::getPathOfFileServerUpload() ?></li>
        <li>getPathOfBatchDotNet()＝<?= AspitPath::getPathOfBatchDotNet() ?></li>
        <li>getPathOfBatchOld()＝<?= AspitPath::getPathOfBatchOld() ?></li>
        <li>getMenuUrl('3')＝<?= AspitPath::getMenuUrl('3') ?></li>
        <li>getPortalUrl(null)＝<?= AspitPath::getPortalUrl(null) ?></li>
        <li>getPortalUrl('0')＝<?= AspitPath::getPortalUrl('0') ?></li>
        <li>getPortalUrl('1')＝<?= AspitPath::getPortalUrl('1') ?></li>
        <li>getPortalUrl('2')＝<?= AspitPath::getPortalUrl('2') ?></li>
        <li>getLogonUrl(null)＝<?= AspitPath::getLogonUrl(null) ?></li>
        <li>getLogonUrl('0')＝<?= AspitPath::getLogonUrl('0') ?></li>
        <li>getLogonUrl('1')＝<?= AspitPath::getLogonUrl('1') ?></li>
        <li>getLogonUrl('2')＝<?= AspitPath::getLogonUrl('2') ?></li>
        <li>getLogonFailUrl(null)＝<?= AspitPath::getLogonFailUrl(null) ?></li>
        <li>getLogonFailUrl('0')＝<?= AspitPath::getLogonFailUrl('0') ?></li>
        <li>getLogonFailUrl('1')＝<?= AspitPath::getLogonFailUrl('1') ?></li>
        <li>getLogonFailUrl('2')＝<?= AspitPath::getLogonFailUrl('2') ?></li>
        <li>getLogonSimpleUrlOfAsp()＝<?= AspitPath::getLogonSimpleUrlOfAsp() ?></li>
        <li>getClientCheckUrl()＝<?= AspitPath::getClientCheckUrl() ?></li>
        <li>getBaseUrlOfPdf()＝<?= AspitPath::getBaseUrlOfPdf() ?></li>
        <li>getBaseUrlOfFileServerPdf()＝<?= AspitPath::getBaseUrlOfFileServerPdf() ?></li>
    </ul>
</div>

<div>
    <table border="1">
        <thead>
        <tr>
            <td>[M_メニュー定義].[LinkURL]</td>
            <td>getFullUrlFromMenuLinkUrl([M_メニュー定義].[LinkURL])</td>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($menuLinkUrlList as $menuLinkUrl): ?>
            <tr>
                <td><?= $menuLinkUrl ?></td>
                <td><?= AspitPath::getFullUrlFromMenuLinkUrl($menuLinkUrl) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div>
    <?= $this->Html->link('トップ画面へ戻る', ['controller' => '../../portal/top', 'action' => 'index']); ?>
</div>
