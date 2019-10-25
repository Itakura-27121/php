<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $module
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var mixed[]       $searchFormData
 * @version Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandNew" class="text-button command-button display-none">新規登録</li>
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

<div class="criteria-none-tab-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                <label>食材承認担当コード</label>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div id="shonintantoCodeRangeArea">
                        <?= $this->AspitFood->text('shonintantoCodeFrom', 4, ['class' => 'numeric-8']); ?>
                        ～
                        <?= $this->AspitFood->text('shonintantoCodeTo', 4, ['class' => 'numeric-8']); ?>
                    </div>
                    <div id="shonintantoCodeMethodArea">
                        <?= $this->AspitFood->radio('shonintantoCodeMethod', CodeMethod::getLimitedList(), ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>食材承認担当名</label>
            </td>
            <td class="cell-criteria-field">
                ＊
                <?= $this->AspitFood->text('shonintantoName', 40); ?>
                ＊
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>ユーザIDとの関連付け</label>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div id="settingMethodArea">
                        <?= $this->AspitFood->radio('itemInfoKanriKubun', ExistsFilter::getList109(), ['val' => ExistsFilter::ALL]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
        <tr>
            <td class="criteria-cell-label-search" id="idUserSearch">
                <label>ユーザ情報<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('user'); ?>
            </td>
            <td>
                <div>
                    <div>
                        <?= $this->AspitFood->text('userId', 8); ?>
                        <label id="displayUser"></label>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
    </table>
</div>
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(null, ['id' => 'tmfl51Form', 'target' => 'TMFL51', 'url' => '/food/master/tmfl51']); ?>
<?= $this->AspitFood->hidden('hiddenShonintantoCode', ['val' => '']); ?>
<?= $this->AspitFood->hidden('hiddenShonintantoName', ['val' => '']); ?>
<?= $this->AspitFood->hidden('relation', ['val' => '']); ?>
<?= $this->AspitFood->hidden('showMeisaiFlag', ['val' => '0']); ?>
<?= $this->AspitFood->formEnd(); ?>

<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft"></div>
    <div id="actionSearch" class="request-action-button text-button">
        検索
    </div>
    <div id="requestAdditionFlexRight"></div>
</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>

