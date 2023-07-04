<?php

/**
 * ・Viewクラス
 * @var \App\View\AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[][]               $specialKigyoDataList
 * @var bool                    $existNormalKigyoData
 * @var mixed[][]               $normalKigyoDataList
 * @var string                  $currentDateTime
 * @var mixed[]                 $tjf390Form
 * ・BaseAspitFoodControllerで設定したView変数
 * @var array                   $jsParameters
 * ・AspitFoodViewで設定したView変数
 * @var string                  $program_css
 * @var string                  $message_js
 * @var string                  $program_js
 */

?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<!DOCTYPE html>
<html>
<?php
/*
 * <head>には以下の通り設定
 * ・文字コード指定：UTF-8
 * ・キャッシュ無効
 * ・電話番号検出無効
 * ・ブラウザタイトル設定
 * ・CSS設定
 *   ・画面固有CSS
 */
?>
<head>
    <?= $this->Html->charset() . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Content-Style-Type', 'content' => 'text/css; charset=utf-8']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Pragma', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Cache-Control', 'content' => 'no-cache']) . PHP_EOL ?>
    <?= $this->Html->meta(['http-equiv' => 'Expires', 'content' => '0']) . PHP_EOL ?>
    <?= $this->Html->meta('format-detection', 'telephone=no') . PHP_EOL ?>
    <title>発注締状況一覧</title>
    <?= $this->Html->css($program_css) . PHP_EOL ?>
</head>
<?php
/*
 * <body>には以下の通り設定
 * ・画面固有
 * ・JavaScript
 *   ・ライブラリJS
 *   ・画面固有JS
 */
?>
<body>
<?php /* 特殊発注企業 */ ?>
<?php if ($specialKigyoDataList): ?>
    <table id="specialKigyoTable">
        <thead>
        <tr>
            <td>企業CD</td>
            <td>特殊発注企業</td>
            <td>直近締時間</td>
            <td>締処理</td>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($specialKigyoDataList as $specialKigyoData): ?>
            <tr>
                <td>
                    <?php if (($specialKigyoData['FTP企業CD'] === '')or($specialKigyoData['FTP企業CD'] === null)): ?>
                        <?= h($specialKigyoData['FTP新企業CD']) ?>
                    <?php else: ?>
                        <?= h($specialKigyoData['FTP企業CD']) ?>
                    <?php endif; ?>
                </td>
                <td><?= h($specialKigyoData['特殊発注企業']) ?></td>
                <td><?= h($specialKigyoData['直近締時間']) ?></td>
                <td><?= h($specialKigyoData['締処理']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <label id="noticeLabel">注）特殊発注企業は、12時間以内の締分になります。</label>
<?php endif; ?>

<?php /* ノーマル企業 */ ?>
<?php if ($existNormalKigyoData): ?>
    <table id="normalKigyoTable">
        <tbody>
        <tr>
            <td>締時間</td>
            <?php foreach ($normalKigyoDataList as $normalKigyoData): ?>
                <td class="<?= ($normalKigyoData['締可否']) ? '' : 'shime-disabled' ?>">
                    <?= h($normalKigyoData['締時間']) ?>
                </td>
            <?php endforeach; ?>
        </tr>
        <tr>
            <td>締処理</td>
            <?php foreach ($normalKigyoDataList as $normalKigyoData): ?>
                <td class="<?= ($normalKigyoData['締可否']) ? '' : 'shime-disabled' ?>">
                    <?php if ($normalKigyoData['締処理'] === '処理中'): ?>
                        <span class="link-to-tjf390">
                            処理中
                            <input type="hidden" class="hacchuDate" value="<?= h($normalKigyoData['締日']) ?>">
                            <input type="hidden" class="shimeTime" value="<?= h($normalKigyoData['締時間']) ?>">
                        </span>
                    <?php else: ?>
                        <?= h($normalKigyoData['締処理']) ?>
                    <?php endif; ?>
                </td>
            <?php endforeach; ?>
        </tr>
        </tbody>
    </table>
<?php endif; ?>

<?php /* 共通表示部 */ ?>
<div class="flexbox-space-between">
    <div class="flexbox-flex-start" id="currentTimeContainer">
        <span id="currentTime"><?= h($currentDateTime) ?></span>　現在
    </div>
    <div class="flexbox-flex-end">
        <input type="button" id="redisplayButton" value="再表示"/>
        <input type="button" id="closeButton" value="閉じる"/>
    </div>
</div>


<?php /*▼▼▼ Form ▼▼▼*/ ?>
<?= $this->Form->create(null, ['id' => 'tjf370Form']); ?>
<?= $this->Form->end(); ?>
<?= $this->Form->create(null, ['id' => 'tjf390Form', 'target' => 'TJF390', 'url' => '/food/juchu/tjf390/index']); ?>
<input type="hidden" name="workUserType" value="<?= h($tjf390Form['workUserType']) ?>">
<input type="hidden" name="hacchuDate" id="hacchuDate" value="">
<input type="hidden" name="shimeTime" id="shimeTime" value="">
<input type="hidden" name="shiiresakiCode" value="<?= h($tjf390Form['shiiresakiCode']) ?>">
<input type="hidden" name="eigyoshoCode" value="<?= h($tjf390Form['eigyoshoCode']) ?>">
<?= $this->Form->end(); ?>

<?php /*▼▼▼ JavaScript ▼▼▼*/ ?>
<?php /*◆ライブラリJS◆*/ ?>
<?= $this->Html->script('lib/jquery-2.1.0.min.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/underscore-1.6.0.min.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/underscore.string-2.3.0.min.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/moment.min.2.5.1.js') . PHP_EOL; ?>
<?= $this->Html->script('lib/decimal-7.1.1.min.js') . PHP_EOL; ?>
<?= $this->Html->script(get_holidays_aspit_js_lib()) . PHP_EOL; ?>

<?php /*◆業務画面共通JS◆*/ ?>
<?= $this->Html->script($message_js) . PHP_EOL; ?>
<?php /*◆<script>タグの作成処理（PHP混在部での変数設定）◆*/ ?>
<?= $this->AspitFood->makeScript($jsParameters); ?>
<?php /*◆画面固有JS◆*/ ?>
<?= $this->Html->script($program_js) . PHP_EOL; ?>

</body>
</html>
