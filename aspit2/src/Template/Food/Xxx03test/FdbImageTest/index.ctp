<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $categoryId
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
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
        <div class="title-main">FDB画像表示部品テスト</div>
    </div>
    <div class="flexbox-flex-end">
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>


<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="resultContainer">
    <table class="detail-table">
        <thead>
        <tr>
            <td class="criteria-cell-label">gyoshaCode</td>
            <td class="criteria-cell-label">makerCode</td>
            <td class="criteria-cell-label">makerPrivateCode</td>
            <td class="criteria-cell-label">commonItemCode</td>
            <td class="criteria-cell-label">画像</td>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td>5</td>
            <td>4901001</td>
            <td>185003F000</td>
            <td>4901001019700</td>
            <td><?= $this->AspitFood->fdbImage('5', '4901001', '185003F000', '4901001019700') ?></td>
        </tr>
        </tbody>
    </table>

    <table class="border-table">
        <thead>
        <tr>
            <td class="criteria-cell-label">kigyoCode</td>
            <td class="criteria-cell-label">makerCode</td>
            <td class="criteria-cell-label">makerPrivateCode</td>
            <td class="criteria-cell-label">commonItemCode</td>
            <td class="criteria-cell-label">画像</td>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td>55</td>
            <td>201011101</td>
            <td>11111</td>
            <td>0000000000000</td>
            <td><?= $this->AspitFood->fdbImageKigyo('55', '201011101', '11111', '0000000000000') ?></td>
        </tr>
        </tbody>
    </table>
</div>
