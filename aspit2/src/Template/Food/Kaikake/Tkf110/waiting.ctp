<?php

/**
 * ・Viewクラス
 * @var \App\View\AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string                  $urlOfBackToMenu
 * @var string                  $mainTitle
 * @var string                  $subTitle
 * @var string                  $categoryId
 * @var string                  $fcmode
 * @var string                  $tenpoKubun
 * @var string                  $baseDate
 * @var bool                    $isAspit
 * @var bool                    $isTenpo
 * ・コントローラーで設定したView変数
 * @var string                  $resultMessage
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($urlOfBackToMenu): ?>
    <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
<?php else: ?>
    <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main"><?= h($mainTitle); ?></div>
        <div class="title-sub"><?= h($subTitle); ?></div>
    </div>
    <div class="flexbox-flex-end">
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('searchLayerJs'); /*▼▼▼ 検索レイヤ用のJSの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 検索レイヤ用のJSの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer">
    <div class="flexbox-center">
        <div id="messageText" class="notice-message process-message"><p><?= lfToBr(h($resultMessage)) ?></p></div>
        <input type="hidden" id="waiting" name="waiting" value="waiting">
    </div>
</div>
<input type="hidden" id="hidResultMessage" value="waiting">