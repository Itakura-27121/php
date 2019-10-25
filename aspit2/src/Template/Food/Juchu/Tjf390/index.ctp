<?php

use App\Common\Enum\UserType;
use Cake\Routing\Router;

/**
 * ・Viewクラス
 * @var \App\View\AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string                  $mainTitle
 * @var string                  $subTitle
 * ・コントローラーで設定したView変数
 * @var mixed[]                 $searchFormData
 */
?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandDownload" class="text-button command-button display-none">最新情報<br>DL</li>
<li id="commandClose" class="text-button command-button">閉じる</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="title-main"><?= h($mainTitle); ?></div>
<div class="title-sub"><?= h($subTitle); ?></div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->
<?= $this->Form->create(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>
<table id="criteriaTable" class="criteria-table">
    <tr>
        <td class="criteria-cell-label"><label>対象締時間</label></td>
        <td class="cell-criteria-field"><?= h($searchFormData['targetShimeTime']) ?></td>
    </tr>
    <?php if (h($searchFormData['workUserType']) === UserType::ASPIT): ?>
        <tr>
            <td class="criteria-cell-label"><label>締状況</label></td>
            <td class="cell-criteria-field"><?= $this->Form->radio('shimeSituation', ['0' => '未処理・処理中', '1' => '処理済', '2' => '全て'], ['val' => h($searchFormData['shimeSituationDefault'])]); ?></td>
        </tr>
        <tr>
            <td class="criteria-cell-label"><label>表示内容</label></td>
            <td class="cell-criteria-field"><?= $this->Form->radio('displayContent', ['0' => '仕入先情報のみ表示', '1' => '仕入先＋対象企業まで表示'], ['val' => '0']); ?></td>
        </tr>
    <?php endif; ?>
</table>
<?php foreach ($searchFormData as $key => $value): ?>
    <input type="hidden" name="<?= h($key) ?>" value="<?= h($value) ?>"/>
<?php endforeach; ?>
<?= $this->Form->end(); ?>
<?= $this->Form->create(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => Router::url(['action' => 'downloadFile', '_base' => false])]); ?>
<?php foreach ($searchFormData as $key => $value): ?>
    <input type="hidden" name="<?= h($key) ?>" value="<?= h($value) ?>"/>
<?php endforeach; ?>
<input type="hidden" name="shimeSituation" value=""/>
<input type="hidden" name="displayContent" value=""/>
<?= $this->Form->end(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft">
    </div>
    <div id="actionSearch" class="request-action-button text-button display-none">
        <?= h($searchFormData['workUserType']) === UserType::ASPIT ? '検索' : '再表示' ?>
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