<?php
//インポート
use App\Common\Enum\PageLimit;
use App\Common\Enum\UserType;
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
 * @var string        $hidPopup
 * @version Rev 19.1.17  No.18_057  Be BLOOM様開発案件 新規作成 by 松尾み
 * @version Rev 19.1.30  No.18_057  Be BLOOM様開発案件 by 川村
 * @version Rev 20.1.6   No.19_016  BeBloom カンファレ２次 by 松尾
 */
?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($hidPopup): ?>
    <li id="commandReflect" class="text-button command-button command-important">確定</li>
<?php elseif ($this->getAspitSession()->workUserType() === UserType::HONBU): ?>
    <li id="commandNendoGoal" class="text-button command-button">年度目標</li>
<?php endif; ?>
<?php if ($hidPopup): ?>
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
        <?php if ($isTenpo): ?>
            <tr>
                <td class="criteria-cell-label">
                    <label>対象期間</label>
                </td>
                <td>
                    <?= $this->AspitFood->numberselect('nendoSelect', range($searchFormData['minYear'], $searchFormData['maxYear']), ['val' => $searchFormData['nowYear']]); ?>
                    <label>年度</label>
                </td>
            </tr>
            <?php //検索条件(年度,店舗)固定 ?>
            <?= $this->AspitFood->hidden('periodMethod', ['val' => '0']); ?>
            <?= $this->AspitFood->hidden('kubunMethod', ['val' => '1']); ?>
        <?php else: ?>
            <tr id="pageLimitArea" class="display-none">
                <td class="criteria-cell-label">
                    <label>表示件数</label>
                </td>
                <td>
                    <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($searchFormData['pageLimit'])]); ?>
                    <label>件</label>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label" rowspan="2">
                    <label>対象期間</label>
                </td>
                <td>
                    <?= $this->AspitFood->radio('periodMethod', ['0' => '年度で表示', '1' => '月度で表示'], ['val' => '0']); ?>
                </td>
            </tr>
            <tr id="nendoPeriod">
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->numberselect('nendoSelect', range($searchFormData['minYear'], $searchFormData['maxYear']), ['val' => $searchFormData['nowYear']]); ?>
                    <label>年度</label>
                </td>
            </tr>
            <tr id="getsudoPeriod" class="display-none">
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->nengetsu('nengetsuSelect', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['getsudo'], ['getsudo' => 'true']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>表示対象</label>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->radio('kubunMethod', ['0' => '地区', '1' => '店舗'], ['val' => '0']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label-search" id="idChikuSearch">
                    <label>地区名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('chiku'); ?>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->select('chikuPKey', [], ['class' => 'width-full', 'multiple' => true, 'size' => '5']); ?>
                </td>
            </tr>
            <tr id="tenpoListBoxArea" class="display-none">
                <td class="criteria-cell-label-search" id="idTenpoSearch">
                    <label>店舗名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->select('tenpoPKey', [], ['class' => 'width-full', 'multiple' => true, 'size' => '5']); ?>
                </td>
            </tr>
        <?php endif; ?>
    </table>
</div>
<?= $this->AspitFood->hidden('isTenpo', ['val' => h($isTenpo)]); ?>
<?= $this->AspitFood->hidden('fcMode', ['val' => h($fcmode)]); ?>
<?= $this->AspitFood->hidden('baseDate', ['val' => h($baseDate)]); ?>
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
<input type="hidden" id="hidPopup" value="<?= h($hidPopup); ?>">

<?php /*▼▼▼ 経費売上予算入力画面用フォーム ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openTff160Form', 'type' => 'post', 'target' => 'windowTff160', 'url' => $this->Url->build(['controller' => 'tff160', 'prefix' => 'food/koguchi', '_base' => false])]); ?>
<input type="hidden" name="hidCreateDateTime" value="">
<input type="hidden" name="hidAspitId" value="">
<input type="hidden" name="hidKigyoCode" value="">
<input type="hidden" name="hidChikuCode" value="">
<input type="hidden" name="hidTenpoCode" value="">
<input type="hidden" name="hidNengetsu" value="">
<?= $this->AspitFood->hidden('fcmode', ['value' => $fcmode]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?php /*▲▲▲ 経費売上予算入力画面用フォーム ▲▲▲*/ ?>
