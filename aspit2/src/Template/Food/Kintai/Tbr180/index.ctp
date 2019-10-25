<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Item\Food\Kintai\KintaiMaster;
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
 * @var string        $modifyKubun
 * ・コントローラーで設定したView変数
 * @var mixed[]       $searchFormData
 * @version  18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandPreview" class="text-button command-button">プレビュー</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandOutputLog" class="text-button command-button">出力履歴</li>
<li id="commandConfigurePdf" class="text-button command-button">帳票設定</li>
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
        <td class="criteria-cell-label" nowrap>
            <label>検索条件</label>
        </td>
        <td class="cell-criteria-field" colspan="3">
            <?= $this->AspitFood->radio('searchType', ['1' => '実績', '2' => '打刻詳細(エラー含む)'], ['val' => '1']); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label>日付指定</label>
        </td>
        <td class="cell-criteria-field" colspan="3">
            <?= $this->AspitFood->radio('dateMethod', ['1' => '月度指定', '2' => '日付範囲指定'], ['val' => '1']); ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label id="targetPeriod"></label>
        </td>
        <td class="cell-criteria-field" colspan="3">
            <div class="display-none" id="targetGetsudo">
                <?= $this->AspitFood->nengetsu('targetGetsudo', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetGetsudo'], ['getsudo' => true] + $searchFormData['targetPeriodAttributes']); ?>
            </div>
            <div class="display-none" id="targetDate">
                <?= $this->AspitFood->nengappi('targetDate', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetDateTo'], ['prependBlank' => false] + $searchFormData['targetPeriodAttributes']); ?>
            </div>
            <div class="display-none" id="targetDateFromTo">
                <?= $this->AspitFood->nengappi('targetDateFrom', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetDateFrom'], ['prependBlank' => false] + $searchFormData['targetPeriodAttributes']); ?>
                ～
                <?= $this->AspitFood->nengappi('targetDateTo', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetDateTo'], ['prependBlank' => false] + $searchFormData['targetPeriodAttributes']); ?>
            </div>
        </td>
    </tr>
    <?php if ($fcmode === FcMode::FC_SEE || $fcmode === FcMode::FC_SER): ?>
        <tr>
            <td class="criteria-cell-label">
                <?php if ($fcmode === FcMode::FC_SEE): ?>
                    <label>企業名(R)</label>
                <?php else: ?>
                    <label>企業名(E)</label>
                <?php endif; ?>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full', 'multiple' => false]) ?>
            </td>
        </tr>
    <?php endif; ?>
    <?php if (!$isTenpo): ?>
        <tr>
            <td class="criteria-cell-label-search" id="idTenpoSearch">
                <label>店舗名<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('tenpo'); ?>
            </td>
            <td class="cell-criteria-field" colspan="3">
                <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => false]) ?>
            </td>
        </tr>
    <?php endif; ?>
    <tr>
        <td class="criteria-cell-label" rowspan="2">
            <label>部署名</label>
        </td>
        <td rowspan="2">
            <?= $this->AspitFood->select('busho', [], ['class' => 'width-full', 'multiple' => true, 'size' => '8']) ?>
        </td>
        <td class="criteria-cell-label" nowrap>
            <label>管理区分条件</label>
        </td>
        <td class="cell-criteria-field">
            <?= $this->AspitFood->radio('kanriKubunConditions', ['0' => 'OR', '1' => 'AND'], ['val' => '0']); ?>
        </td>
    </tr>
    <tr class="kanriKubunArea">
        <td class="criteria-cell-label">
            <label>管理区分</label>
        </td>
        <td>
            <div id="kanriKubunConditionsOr" class="display-none">
                <?= $this->AspitFood->select('kanriKubun', [], ['class' => 'width-full', 'multiple' => true, 'size' => '6']) ?>
            </div>
            <div id="kanriKubunConditionsAnd" class="display-none">
                <?= $this->AspitFood->select('kanriKubun1', [], ['class' => 'width-full']) ?>
                <div class="kanriKubun-space"></div>
                <?= $this->AspitFood->select('kanriKubun2', [], ['class' => 'width-full']) ?>
                <div class="kanriKubun-space"></div>
                <?= $this->AspitFood->select('kanriKubun3', [], ['class' => 'width-full']) ?>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label"><label>従業員区分</label></td>
        <td class="cell-criteria-field">
            <?php if ($isTenpo && $modifyKubun === KintaiMaster::KINTAI_MODIFY_KUBUN_UNMODIFIABLE): ?>
                <?= $this->AspitFood->radio('shainKubun', ['0' => '社員', '1' => 'ＰＡ', '2' => '全員'], ['val' => '1', 'disabled']); ?>
            <?php else: ?>
                <?= $this->AspitFood->radio('shainKubun', ['0' => '社員', '1' => 'ＰＡ', '2' => '全員'], ['val' => '2']); ?>
            <?php endif; ?>
        </td>
        <td class="criteria-cell-label" rowspan="2"><label>表示対象データ</label></td>
        <td class="cell-criteria-field" rowspan="2">
            <input type="radio" id="displayTargetData_0" name="displayTargetData" value="0">
            <label for="displayTargetData_0">現在の所属の店舗で集約して表示</label>
            <br>
            <input type="radio" id="displayTargetData_1" name="displayTargetData" value="1" checked>
            <label for="displayTargetData_1">入力実績の店舗で表示</label>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label-search" id="idShainSearch" style="width: 150px;">
            <label>従業員<?= $this->AspitFood->loupeIcon(); ?></label>
            <?php $this->addSearchLayerList('employee'); ?>
        </td>
        <td>
            <?= $this->AspitFood->text('employeeCode', 8, ['class' => 'numeric-8']) ?>
            <span id="employeeName"></span>
        </td>
    </tr>
</table>
<?= $this->AspitFood->hidden('fcMode', ['val' => h($searchFormData['fcMode'])]); ?>
<?= $this->AspitFood->hidden('workUserType', ['val' => $this->getAspitSession()->workUserType()]); ?>
<?= $this->AspitFood->hidden('hidTargetDate', ['val' => h($searchFormData['targetDateTo'])]); ?>
<?= $this->AspitFood->hidden('hidGetsudo', ['val' => h($searchFormData['targetGetsudo'])]); ?>
<?= $this->AspitFood->hidden('isTenpo', ['val' => h($isTenpo)]); ?>
<?= $this->AspitFood->hidden('hidSelectedKigyoName', ['val' => '']); ?>
<?= $this->AspitFood->hidden('hidSelectedTenpoName', ['val' => '']); ?>
<?= $this->AspitFood->hidden('hidSelectedBushoName', ['val' => '']); ?>
<?= $this->AspitFood->hidden('hidSelectedKanriKubunName', ['val' => '']); ?>
<?= $this->AspitFood->hidden('hidSelectedEmployeeName', ['val' => '']); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>
<?= $this->AspitFood->hidden('batchId', ['val' => '']); ?>
<?= $this->AspitFood->hidden('hidCreateDateTime', ['val' => '']); ?>
<?= $this->AspitFood->hidden('retryCount', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('view03Close', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('view03First', ['val' => '1']); ?>
<?= $this->AspitFood->hidden('pageNumber', ['val' => '1']); ?>
<?= $this->AspitFood->hidden('outputReport', ['val' => '']); ?>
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

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>
