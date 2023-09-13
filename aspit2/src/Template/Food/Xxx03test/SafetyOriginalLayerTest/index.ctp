<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 *
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 */
?>
<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<li id="commandUpdate" class="text-button command-button">送信<br>テスト</li>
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
        <div class="title-main"><?= h($mainTitle); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
    </div>
    <div class="flexbox-flex-end">
        <div>
            <div id="actionToggleCriteria" class="toggle-criteria-button text-button">
                <span id="actionToggleCriteriaText">検索条件を閉じる</span>
                <span id="actionToggleCriteriaSymbol" class="toggle-symbol">▲</span>
            </div>
        </div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>
<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label-search">
                メーカー名<?= $this->AspitFood->loupeIcon(); ?>
            </td>
            <td>
                <div id="makerNameArea" class="maker-name-area">
                    <div>
                        <div class="name">あいうえおかきくけこ</div>
                        <div class="delete">削除</div>
                        <input type="hidden" name="makerName[]" value="あいうえおかきくけこ">
                    </div>
                    <div>
                        <div class="name">さしすせそたちつてと</div>
                        <div class="delete">削除</div>
                        <input type="hidden" name="makerName[]" value="さしすせそたちつてと">
                    </div>
                    <div>
                        <div class="name">
                            壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐参肆伍陸質捌玖■壱弐参肆伍陸質捌玖◆壱弐参肆伍陸質捌玖■
                        </div>
                        <div class="delete">削除</div>
                        <input type="hidden" name="makerName[]"
                               value="壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐参肆伍陸質捌玖■壱弐参肆伍陸質捌玖◆壱弐参肆伍陸質捌玖■">
                    </div>
                </div>
            </td>
            <td class="criteria-cell-label-search">
                JICFSカテゴリ<?= $this->AspitFood->loupeIcon(); ?>
            </td>
            <td>
                <div id="jicfsArea" class="jicfs-area">
                    <div>
                        <div class="name">あいうえおかきくけこ</div>
                        <div class="delete">削除</div>
                        <input type="hidden" name="jicfsCode[]" value="1">
                        <input type="hidden" name="jicfsName[]" value="あいうえおかきくけこ">
                    </div>
                    <div>
                        <div class="name">さしすせそたちつてと</div>
                        <div class="delete">削除</div>
                        <input type="hidden" name="jicfsCode[]" value="2">
                        <input type="hidden" name="jicfsName[]" value="さしすせそたちつてと">
                    </div>
                    <div>
                        <div class="name">
                            壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐参肆伍陸質捌玖■壱弐参肆伍陸質捌玖◆壱弐参肆伍陸質捌玖■
                        </div>
                        <div class="delete">削除</div>
                        <input type="hidden" name="jicfsCode[]" value="3">
                        <input type="hidden" name="jicfsName[]"
                               value="壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐参肆伍陸質捌玖■壱弐参肆伍陸質捌玖◆壱弐参肆伍陸質捌玖■">
                    </div>
                </div>
            </td>
        </tr>
    </table>
</div>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
