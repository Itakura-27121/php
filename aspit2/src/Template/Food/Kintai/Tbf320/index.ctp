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
<?php if ($fcmode === FcMode::NORMAL && !$isTenpo && $this->isPc()): ?>
    <li id="commandKintaiMaster" class="text-button command-button display-none">勤怠基本<br>マスタへ</li>
    <li id="commandShainMaster" class="text-button command-button display-none">従業員<br>マスタへ</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandRecalculatePersonalCost" class="text-button command-button display-none">人件費のみ<br>再計算</li>
<li id="commandRecalculateTrafficCost" class="text-button command-button display-none">交通費のみ<br>再計算</li>
<li id="commandRecalculateAll" class="text-button command-button display-none">全て<br>再計算</li>
<li id="commandRecalculateLog" class="text-button command-button">再計算<br>実行履歴</li>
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

<div class="criteria-none-tab-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                <label>表示件数</label>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($searchFormData['pageLimit'])]); ?>
                件
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>対象月度</label>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->nengetsu('targetGetsudo', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['getsudo'], ['getsudo' => true]); ?>
            </td>
        </tr>
        <?php if ($searchFormData['showKigyoSelect']): ?>
            <tr>
                <td class="criteria-cell-label">
                    <label>企業<?= ($fcmode === FcMode::FC_SEE) ? '（Ｒ）' : '（Ｅ）' ?></label>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full', 'multiple' => false]) ?>
                </td>
            </tr>
        <?php endif; ?>
        <?php if (!$isTenpo): ?>
            <tr>
                <td class="criteria-cell-label-search" id="idTenpoSearch">
                    店舗名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                    <?php $this->addSearchLayerList('fcOwnerTenpo'); ?>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => true, 'size' => '5']) ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                <label>部署名</label>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->select('busho', [], ['class' => 'width-full', 'multiple' => true, 'size' => '5']) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>従業員区分</label>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->radio('shainKubun', $searchFormData['shainKubunList'], ['val' => $searchFormData['shainKubunDefault']]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label-search" id="idShainSearch" style="width: 150px;">
                従業員<?= $this->AspitFood->loupeIcon(); ?>
                <?php $this->addSearchLayerList('employee'); ?>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->text('employeeCode', 8, ['class' => 'numeric-8']) ?>
                <span id="employeeName"></span>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>表示順</label>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->radio('displayOrder', ['1' => ($isTenpo) ? '部署、従業員' : '店舗、部署、従業員', '2' => '従業員']); ?>
            </td>
        </tr>
    </table>
</div>
<?= $this->AspitFood->hidden('fcMode', ['val' => h($searchFormData['fcMode'])]); ?>
<?= $this->AspitFood->hidden('workUserType', ['val' => $this->getAspitSession()->workUserType()]); ?>
<?= $this->AspitFood->hidden('shimeDay', ['val' => h($searchFormData['shimeDay'])]); ?>
<?= $this->AspitFood->hidden('shimeDayPA', ['val' => h($searchFormData['shimeDayPA'])]); ?>
<?= $this->AspitFood->hidden('getsudoFlag', ['val' => h($searchFormData['getsudoFlag'])]); ?>
<?= $this->AspitFood->hidden('getsudoFlagPA', ['val' => h($searchFormData['getsudoFlagPA'])]); ?>
<?= $this->AspitFood->hidden('getsudo', ['val' => h($searchFormData['getsudo'])]); ?>
<?= $this->AspitFood->hidden('getsudoPA', ['val' => h($searchFormData['getsudoPA'])]); ?>
<?= $this->AspitFood->hidden('fcTenpoSetting', ['val' => h($searchFormData['fcTenpoSetting'])]); ?>
<?= $this->AspitFood->hidden('hidKigyoName', ['val' => '']); ?>
<?= $this->AspitFood->hidden('hidTenpoName', ['val' => '']); ?>
<?= $this->AspitFood->hidden('hidBushoName', ['val' => '']); ?>
<?= $this->AspitFood->hidden('workComCode', ['val' => $this->getAspitSession()->workComCode()]); ?>
<?= $this->AspitFood->hidden('layerClose', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('layerFirst', ['val' => '1']); ?>
<?= $this->AspitFood->hidden('retryCount', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('reDisplayCount', ['val' => '0']); ?>
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(null, ['id' => 'tmf590Form', 'target' => 'TMF590', 'url' => '/food/master/tmf590?popup=1']); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(null, ['id' => 'tmf610Form', 'target' => 'TMF610', 'url' => '/food/master/tmf610?popup=1']); ?>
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
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>

