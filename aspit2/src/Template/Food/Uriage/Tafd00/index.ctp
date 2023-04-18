<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「販売チャネル別利益管理」の検索条件画面のCTPファイル。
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
 * @var bool          $isPopup
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var array         $searchFormData
 * @version  Rev 22.8.26  No.293 販売チャネル別利益管理機能の作成について（s-1135） 新規作成 by 白水
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandKickExePreview" class="text-button command-button display-none">プレビュー</li>
<?php if (!$isTenpo): ?>
    <li id="commandGotoTafd01" class="text-button command-button display-none">販売チャネル<br>設定</li>
    <li id="commandGotoTafd02" class="text-button command-button display-none">科目<br>設定</li>
<?php endif; ?>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandLoadHistoryLayer" class="text-button command-button display-none">出力履歴</li>
<li id="commandConfigurePdf" class="text-button command-button display-none">帳票設定</li>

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
            <td class="criteria-cell-label" rowspan="2">
                <label>対象期間</label>
            </td>
            <td>
                <?= $this->AspitFood->radio('dateMethod', [0 => '年度指定', 1 => '月度指定', 2 => '範囲指定'], ['id' => 'idGetsudoOrRange']) ?>
            </td>
        </tr>
        <tr>
            <td>
                <div id="targetNendo" class="display-none">
                    <?php if ($isAspit): ?>
                        <?= $this->AspitFood->text('targetYear_Y', 4, ['class' => 'numeric-4 nengappi-year', 'value' => substr($searchFormData['nowYear'], 0, 4)]) ?>
                    <?php else: ?>
                        <?= $this->AspitFood->numberselect('targetYear_Y', range($searchFormData['minYear'], $searchFormData['maxYear']), ['val' => $searchFormData['nowYear']]); ?>
                    <?php endif; ?>
                    <?= $this->AspitFood->hidden('targetYear_M', ['val' => '01']); ?>
                    <?= $this->AspitFood->hidden('targetYear_D', ['val' => '01']); ?>
                    <label for="shimeY_input">年度</label>
                </div>
                <div id="targetGetsudo">
                    <?= $this->AspitFood->nengetsu('targetMonthFrom', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['nowGetsudo'], ['getsudo' => 'true', 'unlimitedYear' => $isAspit]); ?>
                    ～
                    <?= $this->AspitFood->nengetsu('targetMonthTo', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['nowGetsudo'], ['getsudo' => 'true', 'unlimitedYear' => $isAspit]); ?>
                    <input type="hidden" name="targetMonthFrom_D" id="targetMonthFrom_D" value="01">
                    <input type="hidden" name="targetMonthTo_D" id="targetMonthTo_D" value="01">
                </div>
                <div id="targetRangeDate" class="display-none">
                    <?= $this->AspitFood->nengappi('targetDateFrom', $searchFormData['minYear'], $searchFormData['maxYear'], h($searchFormData['targetDateFrom']), ['unlimitedYear' => $isAspit]); ?>
                    ～
                    <?= $this->AspitFood->nengappi('targetDateTo', $searchFormData['minYear'], $searchFormData['maxYear'], h($searchFormData['targetDateTo']), ['unlimitedYear' => $isAspit]); ?>
                </div>
                <input type="hidden" name="stringTargetDate" id="idStringTargetDate" value="">
            </td>
        </tr>
        <?php if (!$isTenpo): ?>
            <tr>
                <td class="criteria-cell-label-search" id="idTenpoSearch">
                    店舗名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => true, 'size' => '5']); ?>
                    <?= $this->AspitFood->hidden('tenpoFirstSelected', ['val' => '', 'id' => 'tenpoFirstSelected']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    出力対象
                </td>
                <td>
                    <?= $this->AspitFood->radio('reportType',
                        ['1' => '店舗明細', '2' => '総合計', '3' => '店舗明細＋総合計']); ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr id="fixedCostPerDiemArea">
            <td class="criteria-cell-label description">
                固定費日割
                <input type="hidden" class="id" value="description_koteihihiwariOutputContents">
            </td>
            <td>
                <?= $this->AspitFood->radio('hiwariType',
                    ['1' => 'する', '0' => 'しない']); ?>
            </td>
        </tr>
    </table>
</div>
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
<div class="layer-description" id="description_koteihihiwariOutputContents">
    <div class="flexbox-space-between">
        <div class="title-main">「固定費日割」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <div>対象期間が範囲指定の場合に、固定費（家賃、減価償却費、諸経費）を１ヶ月分から該当日数で日割するかを設定します</div>
    </div>
</div>
<div class="layer-description" id="description_operating_income">
    <div class="flexbox-space-between">
        <div class="title-main">「営業利益」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <div>営業利益＝限界利益額－（家賃＋減価償却費＋諸経費）<br>営業利益（売上比）＝営業利益÷売上（合計）×１００</div>
    </div>
</div>
<div class="layer-description" id="description_marginal_profit">
    <div class="flexbox-space-between">
        <div class="title-main">「限界利益額」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <div>限界利益額＝売上－（原価額＋人件費＋包材代＋販売手数料）<br>限界利益率（売上比）＝限界利益額÷売上×１００</div>
    </div>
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

<?php if ($isPopup): ?>
    <?php $urlAdd = '?popup=1'; ?>
<?php else: ?>
    <?php $urlAdd = ''; ?>
<?php endif; ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTafd01Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tafd01', '_base' => false]) . $urlAdd]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTafd02Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tafd02', '_base' => false]) . $urlAdd]); ?>
<?= $this->AspitFood->formEnd(); ?>


