<?php

/**
 * ・Viewクラス
 * @var \App\View\AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string                  $urlOfBackToMenu
 * @var string                  $mainTitle
 * @var string                  $subTitle
 * ・コントローラーで設定したView変数
 * @var mixed[]                 $searchFormData
 * @var bool                    $isAutoSession
 */
?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($isAutoSession): ?>
    <li id="commandClose" class="text-button command-button">閉じる</li>
<?php else: ?>
    <?php if ($urlOfBackToMenu): ?>
        <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
    <?php else: ?>
        <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
    <?php endif; ?>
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
<?= $this->Form->create(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>
<div class="action-reset-criteria-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<table id="criteriaTable" class="criteria-table">
    <tr>
        <td class="criteria-cell-label">
            <label>日付</label>
        </td>
        <td class="cell-criteria-field">
            <?= $this->AspitFood->nengappi('rangeDateFrom', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['rangeDateFrom'], ['prependBlank' => false]); ?>
            ～
            <?= $this->AspitFood->nengappi('rangeDateTo', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['rangeDateTo'], ['prependBlank' => false]); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label>曜日</label>
        </td>
        <td class="cell-criteria-field" id="weekdayCriteria">
            <div class="flexbox-space-between">
                <div class="flexbox-flex-start">
                    <label for="weekdayCheckbox-0">
                        <?= $this->Form->checkbox("weekdayCheckbox-0", ["value" => "1", "checked" => true, 'id' => 'weekdayCheckbox-0']); ?>
                        日
                    </label>
                    <label for="weekdayCheckbox-1">
                        <?= $this->Form->checkbox("weekdayCheckbox-1", ["value" => "1", "checked" => true, 'id' => 'weekdayCheckbox-1']); ?>
                        月
                    </label>
                    <label for="weekdayCheckbox-2">
                        <?= $this->Form->checkbox("weekdayCheckbox-2", ["value" => "1", "checked" => true, 'id' => 'weekdayCheckbox-2']); ?>
                        火
                    </label>
                    <label for="weekdayCheckbox-3">
                        <?= $this->Form->checkbox("weekdayCheckbox-3", ["value" => "1", "checked" => true, 'id' => 'weekdayCheckbox-3']); ?>
                        水
                    </label>
                    <label for="weekdayCheckbox-4">
                        <?= $this->Form->checkbox("weekdayCheckbox-4", ["value" => "1", "checked" => true, 'id' => 'weekdayCheckbox-4']); ?>
                        木
                    </label>
                    <label for="weekdayCheckbox-5">
                        <?= $this->Form->checkbox("weekdayCheckbox-5", ["value" => "1", "checked" => true, 'id' => 'weekdayCheckbox-5']); ?>
                        金
                    </label>
                    <label for="weekdayCheckbox-6">
                        <?= $this->Form->checkbox("weekdayCheckbox-6", ["value" => "1", "checked" => true, 'id' => 'weekdayCheckbox-6']); ?>
                        土
                    </label>
                    <div class="toggle-checkbox-button_TJF380 text-button select-all" id="selectAll">全選択</div>
                    <div class="toggle-checkbox-button_TJF380 text-button select-all-cancel" id="selectAllCancel">全選択解除</div>
                </div>
            </div>
        </td>
    </tr>
</table>
<?= $this->AspitFood->hidden('hidAuto', ['val' => ($isAutoSession ? '1' : '0')]); ?>
<?= $this->Form->end(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft">
    </div>
    <div id="actionSearch" class="request-action-button text-button">
        検索
    </div>
    <div id="requestAdditionFlexRight">&nbsp;</div>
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