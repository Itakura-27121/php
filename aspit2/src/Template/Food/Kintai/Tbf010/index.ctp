<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\PageLimit;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $module
 * @var bool          $isPopup
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var mixed[]       $searchFormData
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandInsertNewData" class="text-button command-button display-none">応援設定</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($searchFormData['returnToTBF080']): ?>
    <li id="commandReturnToTBF080" class="text-button command-button">戻る</li>
<?php endif; ?>
<div class="description">
    <div id="commandCellBackgroundColor" class="text-button command-button">背景色説明</div>
    <input type="hidden" class="id" value="description_cellBackgroundColor">
</div>
<?php if ($isPopup): ?>
    <li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php elseif ($urlOfBackToMenu): ?>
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


<div class="action-reset-criteria-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<table id="criteriaTable" class="criteria-table">
    <tr>
        <td class="criteria-cell-label"><label>表示件数</label></td>
        <td class="cell-criteria-field">
            <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($searchFormData['pageLimit'])]); ?>
            件
            <label for="showErrorDataOnly">
                <?= $this->Form->checkbox("showErrorDataOnly", ["value" => "1", "checked" => $searchFormData['showErrorDataOnly'], 'id' => 'showErrorDataOnly']); ?>
                エラーデータのみ表示
            </label>
            <?php if ($searchFormData['showErrorDataRadio']): ?>
                <span>
                    （応援先部署不明エラーデータ：<?= $this->AspitFood->radio('errorData', ['1' => '含む', '2' => '含まない'], ['val' => '1']); ?>）
                </span>
            <?php endif; ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label"><label>検索条件</label></td>
        <td class="cell-criteria-field">
            <div id="searchConditions">
                <?= $this->AspitFood->radio('searchConditions', ['1' => '月度指定', '2' => '日付指定'], ['val' => '1']); ?>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label"><label>対象期間</label></td>
        <td class="cell-criteria-field">
            <div class="display-none target-getsudo" id="targetGetsudo">
                <?= $this->AspitFood->nengetsu('targetGetsudo', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetGetsudo'], ['getsudo' => true]); ?>
            </div>
            <div class="display-none target-date" id="targetDate">
                <?= $this->AspitFood->nengappi('targetDate', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetDate'], ['prependBlank' => false]); ?>
            </div>
            <div class="display-none" id="targetDateFromTo">
                <?= $this->AspitFood->nengappi('targetDateFrom', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetDateFrom'], ['prependBlank' => false]); ?>
                ～
                <?= $this->AspitFood->nengappi('targetDateTo', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetDateTo'], ['prependBlank' => false]); ?>
            </div>
        </td>
    </tr>
    <?php if ($fcmode === FcMode::FC_SEE): ?>
        <tr>
            <td class="criteria-cell-label">
                <label for="kigyoCode">企業名(R)</label>
            </td>
            <td>
                <?= $this->AspitFood->select('kigyoCode', [], ['class' => 'width-full', 'multiple' => false]) ?>
                <?= $this->AspitFood->hidden('hidKigyoCode', ['val' => h($searchFormData['kigyoCode'])]); ?>
            </td>
        </tr>
    <?php endif; ?>
    <tr>
        <td class="criteria-cell-label"><label>入力店舗</label></td>
        <td class="cell-criteria-field"><?= $this->AspitFood->radio('inputTenpo', ['1' => '応援元', '2' => '応援先'], ['val' => '1']); ?></td>
    </tr>
    <?php if (!$isTenpo): ?>
        <tr>
            <td class="criteria-cell-label-search" id="idTenpoSearch">
                店舗名<?= $this->AspitFood->loupeIcon(); ?>
                <?php $this->addSearchLayerList('tenpo'); ?>
            </td>
            <td>
                <?= $this->AspitFood->select('tenpoPkey', [], ['class' => 'width-full', 'multiple' => false]) ?>
            </td>
        </tr>
    <?php endif; ?>
    <tr>
        <td class="criteria-cell-label"><label>従業員区分</label></td>
        <td class="cell-criteria-field">
            <div id="employee">
                <?= $this->AspitFood->radio('employee', ['0' => '社員', '1' => 'PA', '9' => '全員'], ['val' => '9']); ?>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label-search" id="idShainSearch" style="width: 150px;">
            従業員<?= $this->AspitFood->loupeIcon(); ?>
            <?php $this->addSearchLayerList('employee'); ?>
        </td>
        <td>
            <?= $this->AspitFood->text('employeeCode', 8, ['class' => 'numeric-8']) ?>
            <span id="employeeName"></span>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label"><label>表示</label></td>
        <td class="cell-criteria-field"><?= $this->AspitFood->radio('displayOrder', ['1' => '日付順', '2' => '従業員順'], ['val' => '1']); ?></td>
    </tr>
</table>
<?= $this->AspitFood->hidden('webModifyKubun', ['val' => h($searchFormData['webModifyKubun'])]); ?>
<?= $this->AspitFood->hidden('fcMode', ['val' => h($searchFormData['fcMode'])]); ?>
<?= $this->AspitFood->hidden('device', ['val' => ($this->isTablet()) ? 'tablet' : '']); ?>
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

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div class="layer-description" id="description_cellBackgroundColor">
    <div class="flexbox-space-between">
        <div>
        </div>
        <div class="flexbox-flex-end">
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <table id="descriptionLayer">
        <thead>
        <tr>
            <td class="criteria-cell-label">背景色</td>
            <td class="criteria-cell-label">説明</td>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td>
                <div class="record-cell-error-data color-box"></div>
            </td>
            <td>エラー（出勤、退勤の時刻がないなど）のデータ</td>
        </tr>
        <tr>
            <td>
                <div class="record-cell-error-ouen color-box"></div>
            </td>
            <td>応援先部署不明エラーデータ<br>※部署管理単位が店舗単位の場合にのみ表示</td>
        </tr>
        </tbody>
    </table>
</div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>

<?php if ($searchFormData['returnToTBF080']): ?>
    <?php /*勤怠締への「戻る」遷移の為のフォーム*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'returnToTBF080Form', 'type' => 'post', 'url' => $searchFormData['returnToTBF080Url']]); ?>
    <?= $this->AspitFood->hidden('isReturnToThis', ['val' => '1']); ?>
    <?= $this->AspitFood->hidden('criteriaJson', ['val' => $searchFormData['criteriaJson']]); ?>
    <?= $this->AspitFood->hidden('fcmode', ['val' => $searchFormData['fcMode']]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>