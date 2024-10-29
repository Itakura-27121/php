<?php
//インポート
use App\Common\Enum\PageLimit;
use App\View\AspitFoodView;

/**
 * 「売掛照合」の検索条件画面のCTPファイル。
 *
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
 * @var bool          $isChoai
 * @var bool          $isPopup
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var array         $settingList
 * @var array         $targetDateGetsudoMap
 * @var array         $targetDateFromMap
 * @var array         $targetDateToMap
 * @var int           $pageLimit
 * @var mixed[]       $searchFormData
 * @version  Rev 24.10.10 V2A9-1056 売掛照合と買掛照合のPHP化対応（s-1333） 新規作成 by 森口・高柳
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->

<?php if ($isPopup): ?>
    <li id="commandWindowClose" class="text-button command-button">閉じる</li>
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
                表示件数
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($pageLimit)]); ?>
                件
            </td>
        </tr>
        <?php if ((($searchFormData['logonEigyoshoCode'] && ($settingList['isAllEigyoshoControlable'])) || ($settingList['existHacchuGroup'])) && $isChoai == 0): ?>
            <tr>
                <td class="criteria-cell-label-search" id="idEigyoshoSearch">
                    営業所名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('eigyosho'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('eigyosho', [], ['class' => 'width-full']); ?>
                </td>
            </tr>
            <?= $this->AspitFood->hidden('existHacchuGroup', ['value' => $settingList['existHacchuGroup']]) ?>
            <?= $this->AspitFood->hidden('logonEigyoshoCode', ['value' => $searchFormData['logonEigyoshoCode']]) ?>
        <?php else: ?>
            <?= $this->AspitFood->hidden('eigyosho', ['value' => $searchFormData['logonEigyoshoCode']]) ?>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label-search" id="idKigyoSearch">
                企業名<?= $this->AspitFood->loupeIcon(); ?>
                <?php $this->addSearchLayerList('kigyo'); ?>
            </td>
            <td>
                <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full']) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label" rowspan="2">
                売上日
            </td>
            <td class="cell-criteria-field">
                <div id="searchConditions">
                    <?= $this->AspitFood->radio('searchConditions', ['1' => '月度指定', '2' => '単日指定', '3' => '日付範囲指定'], ['val' => '3']); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="cell-criteria-field">
                <div class="display-none" id="targetGetsudo">
                    <?= $this->AspitFood->nengetsu('targetGetsudo', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetGetsudo'], ['getsudo' => true]); ?>
                </div>
                <div id="targetDateFromTo">
                    <?= $this->AspitFood->nengappi('targetDateFrom', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetDateFrom'], ['prependBlank' => false]); ?>
                    ～
                    <span id="targetDateTo">
                        <?= $this->AspitFood->nengappi('targetDateTo', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetDateTo'], ['prependBlank' => false]); ?>
                    </span>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                表示条件
            </td>
            <td>
                <div id="flexbox-flex-start">
                    <label>
                        <?= $this->AspitFood->checkbox('difference_only', ['checked' => 'true']); ?>
                        差額有りのみ
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('kenpin_only', []); ?>
                        検品済みのみ
                    </label>
                </div>
            </td>
        </tr>
        <?php if ($settingList['existUseTenpoTanka']): ?>
            <tr>
                <td class="criteria-cell-label">
                    金額表示区分
                </td>
                <td>
                    <?php
                    $kingakuDisplayKubunOptions = [
                        '0' => '本部金額',
                        '1' => '店舗金額',
                    ];
                    ?>
                    <?= $this->Form->radio('kingakuDisplayKubun', $kingakuDisplayKubunOptions, ['val' => h($searchFormData['kingakuDisplayKubun'])]); ?>
                </td>
            </tr>
        <?php else: ?>
            <?= $this->AspitFood->hidden('kingakuDisplayKubun', ['value' => '0']) ?>
        <?php endif; ?>
    </table>
</div>
<input type="hidden" name="isChoai" value="<?= $isChoai ? 1 : 0; ?>">
<?php foreach ($targetDateGetsudoMap as $kigyoCode => $targetDateGetsudo): ?>
    <?= $this->AspitFood->hidden('targetDateGetsudo-' . $kigyoCode, ['value' => $targetDateGetsudo]) ?>
<?php endforeach; ?>

<?php foreach ($targetDateFromMap as $kigyoCode => $targetDateFrom): ?>
    <?= $this->AspitFood->hidden('targetDateFrom-' . $kigyoCode, ['value' => $targetDateFrom]) ?>
<?php endforeach; ?>

<?php foreach ($targetDateToMap as $kigyoCode => $targetDateTo): ?>
    <?= $this->AspitFood->hidden('targetDateTo-' . $kigyoCode, ['value' => $targetDateTo]) ?>
<?php endforeach; ?>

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

<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTjf060Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tjf060', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>


