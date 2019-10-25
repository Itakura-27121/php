<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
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
        <div class="title-main">ＣＳＳの調整用</div>
    </div>
    <div class="flexbox-flex-end">
        <div>
        </div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>


<div class="criteria-none-tab-area">
</div>
<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">input.numeric-1</td>
            <td><?= $this->AspitFood->text('numeric-1', 1, ['class' => 'numeric-1', 'val' => '1']); ?></td>
            <td><?= $this->AspitFood->text('a-numeric-1', 1, ['class' => 'alphabet numeric-1', 'val' => '1']); ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">input.numeric-2</td>
            <td><?= $this->AspitFood->text('numeric-2', 2, ['class' => 'numeric-2', 'val' => '12']); ?></td>
            <td><?= $this->AspitFood->text('a-numeric-2', 2, ['class' => 'alphabet numeric-2', 'val' => '12']); ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">input.numeric-3</td>
            <td><?= $this->AspitFood->text('numeric-3', 3, ['class' => 'numeric-3', 'val' => '123']); ?></td>
            <td><?= $this->AspitFood->text('a-numeric-3', 3, ['class' => 'alphabet numeric-3', 'val' => '123']); ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">input.numeric-4</td>
            <td><?= $this->AspitFood->text('numeric-4', 4, ['class' => 'numeric-4', 'val' => '1234']); ?></td>
            <td><?= $this->AspitFood->text('a-numeric-4', 4, ['class' => 'alphabet numeric-4', 'val' => '1234']); ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">input.numeric-5</td>
            <td><?= $this->AspitFood->text('numeric-5', 5, ['class' => 'numeric-5', 'val' => '12345']); ?></td>
            <td><?= $this->AspitFood->text('a-numeric-5', 5, ['class' => 'alphabet numeric-5', 'val' => '12345']); ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">input.numeric-6</td>
            <td><?= $this->AspitFood->text('numeric-6', 6, ['class' => 'numeric-6', 'val' => '123456']); ?></td>
            <td><?= $this->AspitFood->text('a-numeric-6', 6, ['class' => 'alphabet numeric-6', 'val' => '123456']); ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">input.numeric-7</td>
            <td><?= $this->AspitFood->text('numeric-7', 7, ['class' => 'numeric-7', 'val' => '1234567']); ?></td>
            <td><?= $this->AspitFood->text('a-numeric-7', 7, ['class' => 'alphabet numeric-7', 'val' => '1234567']); ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">input.numeric-8</td>
            <td><?= $this->AspitFood->text('numeric-8', 8, ['class' => 'numeric-8', 'val' => '12345678']); ?></td>
            <td><?= $this->AspitFood->text('a-numeric-8', 8, ['class' => 'alphabet numeric-8', 'val' => '12345678']); ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">input.numeric-9</td>
            <td><?= $this->AspitFood->text('numeric-9', 9, ['class' => 'numeric-9', 'val' => '123456789']); ?></td>
            <td><?= $this->AspitFood->text('a-numeric-9', 9, ['class' => 'alphabet numeric-9', 'val' => '123456789']); ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">input.numeric-10</td>
            <td><?= $this->AspitFood->text('numeric-10', 10, ['class' => 'numeric-10', 'val' => '1234567890']); ?></td>
            <td><?= $this->AspitFood->text('a-numeric-10', 10, ['class' => 'alphabet numeric-10', 'val' => '1234567890']); ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">input.numeric-11</td>
            <td><?= $this->AspitFood->text('numeric-11', 11, ['class' => 'numeric-11', 'val' => '12345678901']); ?></td>
            <td><?= $this->AspitFood->text('a-numeric-11', 11, ['class' => 'alphabet numeric-11', 'val' => '12345678901']); ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">input.numeric-12</td>
            <td><?= $this->AspitFood->text('numeric-12', 12, ['class' => 'numeric-12', 'val' => '123456789012']); ?></td>
            <td><?= $this->AspitFood->text('a-numeric-12', 12, ['class' => 'alphabet numeric-12', 'val' => '123456789012']); ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">input.numeric-13</td>
            <td><?= $this->AspitFood->text('numeric-13', 13, ['class' => 'numeric-13', 'val' => '1234567890123']); ?></td>
            <td><?= $this->AspitFood->text('a-numeric-13', 13, ['class' => 'alphabet numeric-13', 'val' => '1234567890123']); ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">select.numeric-1</td>
            <td><?= $this->AspitFood->select('numeric-1', [1], ['class' => 'numeric-1']) ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">select.numeric-2</td>
            <td><?= $this->AspitFood->select('numeric-2', [12], ['class' => 'numeric-2']) ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">select.numeric-3</td>
            <td><?= $this->AspitFood->select('numeric-3', [123], ['class' => 'numeric-3']) ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">select.numeric-4</td>
            <td><?= $this->AspitFood->select('numeric-4', [1234], ['class' => 'numeric-4']) ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">select.numeric-5</td>
            <td><?= $this->AspitFood->select('numeric-5', [12345], ['class' => 'numeric-5']) ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">select.numeric-6</td>
            <td><?= $this->AspitFood->select('numeric-6', [123456], ['class' => 'numeric-6']) ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">select.numeric-7</td>
            <td><?= $this->AspitFood->select('numeric-7', [1234567], ['class' => 'numeric-7']) ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">select.numeric-8</td>
            <td><?= $this->AspitFood->select('numeric-8', [12345678], ['class' => 'numeric-8']) ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">select.numeric-9</td>
            <td><?= $this->AspitFood->select('numeric-9', [123456789], ['class' => 'numeric-9']) ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label">select.numeric-10</td>
            <td><?= $this->AspitFood->select('numeric-10', [1234567890], ['class' => 'numeric-10']) ?></td>
        </tr>
    </table>
</div>











<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
