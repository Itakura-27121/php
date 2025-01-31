<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\PageLimit;
use App\View\AspitFoodView;

/**
 * 「訂正伝票・削除履歴画面」の検索条件画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 *                                  ・BaseAspitFoodControllerで設定したView変数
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
 *                                  ・コントローラーで設定したView変数
 * @var int           $pageLimit
 * @var string        $minYear
 * @var string        $maxYear
 * @var string        $defaultYear
 * @var string        $defaultDate
 * @var bool          $isShiiresaki
 * @var bool          $isUserEigyosho '
 * @version  Rev 24.11.22 V2A9-868 納品明細書の改正電子帳簿保存法対応（s-1257） 新規作成 by 山下
 */

$this->loadHelper('AspitFood');
if ($isShiiresaki) {
    $dateLabel = '売上日';
    $kingakuLabel = '出荷金額';
} else {
    $dateLabel = '精算仕入日';
    $kingakuLabel = '仕入金額';
}
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandKickExePreview" class="text-button command-button display-none">プレビュー</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandLoadHistoryLayer" class="text-button command-button display-none">出力履歴</li>
<li id="commandConfigurePdf" class="text-button command-button display-none">帳票設定</li>
<li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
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
        <tr>
            <td class="criteria-cell-label">
                出力形式
            </td>
            <td>
                <?php
                $outputMethodList = [
                    '0' => '単票(6行明細)',
                    '1' => '一覧(6行明細×4伝票)',
                ];
                $outputMethod = '0';
                ?>
                <?= $this->AspitFood->radio('outputMethod', $outputMethodList, ['val' => $outputMethod]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label" rowspan="2">
                <?= $dateLabel ?>
            </td>
            <td class="cell-criteria-field">
                <div id="searchConditions">
                    <?= $this->AspitFood->radio('searchConditions', ['1' => '年度指定', '2' => '月度指定', '3' => '日付範囲指定'], ['val' => '3']); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="cell-criteria-field">
                <div id="targetNendo" class="display-none">
                    <?php if ($isAspit): ?>
                        <?= $this->AspitFood->text('targetYear_Y', 4, ['class' => 'numeric-4 nengappi-year', 'value' => $defaultYear]) ?>
                    <?php else: ?>
                        <?= $this->AspitFood->numberselect('targetYear_Y', range($minYear, $maxYear), ['id' => 'idTargetYear', 'val' => $defaultYear]); ?>
                    <?php endif; ?>
                    <label for="shimeY_input">年度</label>
                    <?= $this->AspitFood->hidden('targetYear_M', ['val' => '01']); ?>
                    <?= $this->AspitFood->hidden('targetYear_D', ['val' => '01']); ?>
                </div>
                <div id="targetGetsudo" class="display-none">
                    <?= $this->AspitFood->nengetsu('targetGetsudo', $minYear, $maxYear, $defaultDate, ['getsudo' => true, 'unlimitedYear' => $isAspit]); ?>
                </div>
                <div id="targetDateFromTo">
                    <?= $this->AspitFood->nengappi('targetDateFrom', $minYear, $maxYear, $defaultDate, ['unlimitedYear' => $isAspit]); ?>
                    ～
                    <span id="targetDateTo">
                        <?= $this->AspitFood->nengappi('targetDateTo', $minYear, $maxYear, $defaultDate, ['unlimitedYear' => $isAspit]); ?>
                    </span>
                </div>
            </td>
        </tr>
        <?php if ($isShiiresaki): ?>
            <?php if ($isUserEigyosho): ?>
                <tr>
                    <td class="criteria-cell-label-search" id="idEigyoshoSearch">
                        営業所名<?= $this->AspitFood->loupeIcon(); ?>
                        <?php $this->addSearchLayerList('eigyosho'); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('eigyosho', [], ['class' => 'width-full', 'multiple' => false]); ?>
                        <?= $this->AspitFood->hidden('eigyoshoName'); ?>
                    </td>
                </tr>
            <?php endif; ?>
            <tr>
                <td class="criteria-cell-label-search" id="idKigyoSearch">
                    企業名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('kigyo'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full', 'multiple' => false]); ?>
                    <?= $this->AspitFood->hidden('kigyoName'); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label-search" id="idTenpoSearch">
                    店舗名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => true]); ?>
                    <?= $this->AspitFood->hidden('tenpoName'); ?>
                </td>
            </tr>
            <tr id="outputSingleCondition">
                <td class="criteria-cell-label" id="idKamokuSearch">
                    科目
                </td>
                <td>
                    <?= $this->AspitFood->select('kamoku', [], ['class' => 'width-full', 'multiple' => false]); ?>
                    <?= $this->AspitFood->hidden('kamokuName'); ?>
                </td>
            </tr>
        <?php else: ?>
            <?php if (!$isTenpo): ?>
                <tr>
                    <td class="criteria-cell-label-search" id="idTenpoSearch">
                        店舗名<?= $this->AspitFood->loupeIcon(); ?>
                        <?php $this->addSearchLayerList('tenpo'); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => false]); ?>
                        <?= $this->AspitFood->hidden('tenpoName'); ?>
                    </td>
                </tr>
            <?php endif; ?>
            <tr>
                <td class="criteria-cell-label-search" id="idShiiresakiSearch">
                    仕入先<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('shiiresaki'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('shiiresaki', [], ['class' => 'width-full', 'multiple' => false]); ?>
                    <?= $this->AspitFood->hidden('shiiresakiName'); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    仕入先名称種別
                </td>
                <td>
                    <?php
                    $shiiresakiNameKubunList = [
                        '0' => '正式名称',
                        '1' => '略称',
                    ];
                    $shiiresakiNameKubun = '0';
                    ?>
                    <?= $this->Form->radio('shiiresakiNameKubun', $shiiresakiNameKubunList, ['val' => $shiiresakiNameKubun]); ?>
                    <?= $this->AspitFood->hidden('shiiresakiNameKubun'); ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr id="outputListCondition" class="display-none">
            <td class="criteria-cell-label">
                表示条件
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <label>
                        <?= $this->AspitFood->checkbox('outputCondition_subject'); ?>
                        科目計出力
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('outputCondition_total'); ?>
                        総計出力
                    </label>
                </div>
            </td>
        </tr>
        <?php if (!$isShiiresaki): ?>
            <tr>
                <td class="criteria-cell-label">
                    伝票番号
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <div id="denpyoNoRangeArea">
                            <?= $this->AspitFood->text('denpyoNoFrom', 8, ['class' => 'numeric-8']); ?>
                            ～
                            <?= $this->AspitFood->text('denpyoNoTo', 8, ['class' => 'numeric-8', 'disabled' => true]); ?>
                        </div>
                        <div id="denpyoNoListArea" class="display-none">
                            <?= $this->AspitFood->textarea('denpyoNoList', 5); ?>
                        </div>
                        <div id="denpyoNoMethodArea">
                            <?= $this->AspitFood->radio('denpyoNoMethod', CodeMethod::getSpecifiedList([CodeMethod::VALUE, CodeMethod::MULTIPLE, CodeMethod::RANGE]), ['val' => CodeMethod::VALUE]); ?>
                        </div>
                        <div id="actionSearchOneDenpyo" class="text-button command-button">
                            １伝票を表示する
                        </div>
                    </div>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                <?= $kingakuLabel ?>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div>
                        <?= $this->AspitFood->text('kingakuFrom', 8, ['class' => 'numeric-8']); ?>
                        円　～
                        <?= $this->AspitFood->text('kingakuTo', 8, ['class' => 'numeric-8']); ?>
                        円
                    </div>
                </div>
            </td>
        </tr>
    </table>
</div>
<input type="hidden" id="isShiiresaki" value="<?= $isShiiresaki ?>"/>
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
<?= $this->Form->create(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<input type="hidden" name="fileName" id="fileName">
<?= $this->Form->end(); ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>


