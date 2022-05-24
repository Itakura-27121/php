<?php
//インポート
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $categoryId
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var string        $minYear
 * @var string        $maxYear
 * @var mixed[]       $searchFormData
 * @var mixed[]       $targetList
 * @var mixed[]       $outputUnitList
 * @var bool          $existBumonFlag
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
    <!--コマンドリスト（左側）-->
    <li id="commandPreviewPdf" class="text-button command-button display-none">プレビュー</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
    <!--コマンドリスト（右側）-->
    <li id="commandOutputHistory" class="text-button command-button">出力履歴</li>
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
<?= $this->Form->create(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>
    <input type="hidden" id="idPreviewShoriId" name="PreviewShoriID" value="">
    <div id="resetInputButtonArea">
        <div id="actionResetCriteria" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
    </div>
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label-search" id="idTargetLabel">
                <?php if ($searchFormData['workUserType'] === UserType::SHIIRE): ?>
                    <label for="kigyoCode">企業名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <input type="hidden" name="kigyoOrShiiresakiRowName" id="idKigyoOrShiiresakiRowName" value="企業名">
                <?php else: ?>
                    <label for="shiiresakiCode">仕入先名<?= $this->AspitFood->loupeIcon(); ?></label>
                    <input type="hidden" name="kigyoOrShiiresakiRowName" id="idKigyoOrShiiresakiRowName" value="仕入先名">
                <?php endif; ?>
            </td>
            <td>
                <?= $this->AspitFood->select('targetKigyoCode', $targetList, ['id' => 'idTargetSelectBox', 'class' => 'width-full']) ?>
                <input type="hidden" name="targetKigyoName" id="idTargetKigyoName" value="">
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label" rowspan="2">
                <label>対象期間</label>
            </td>
            <td>
                <?= $this->AspitFood->radio('targetRangeDateKubun', [0 => '月度指定', 1 => '範囲指定'], ['value' => 0, 'id' => 'idGetsudoOrRange']) ?>
            </td>
        </tr>
        <tr>
            <td>
                <div id="idGetsudo">
                    <?= $this->AspitFood->numberselect('targetYear', range($minYear, $maxYear), ['id' => 'idTargetYear', 'val' => $searchFormData['targetYear']]); ?>
                    <label for="shimeY_input">年</label>
                    <?= $this->AspitFood->numberselect('targetMonth', range(1, 12), ['id' => 'idTargetMonth', 'val' => $searchFormData['targetMonth']]); ?>
                    <label for="shimeM_input">月度</label>
                </div>
                <div id="idRangeDate" class="display-none">
                    <?= $this->AspitFood->nengappi('targetDateFrom', $minYear, $maxYear, h($searchFormData['targetDateFrom'])); ?>
                    ～
                    <?= $this->AspitFood->nengappi('targetDateTo', $minYear, $maxYear, h($searchFormData['targetDateTo'])); ?>
                </div>
                <input type="hidden" name="stringTargetDate" id="idStringTargetDate" value="">
                <input type="hidden" name="stringTargetDateForSVS" id="idStringTargetDateForSVS" value="">
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>出力単位</label>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <?= $this->AspitFood->radio('outputUnitKubun', $outputUnitList, ['value' => 0]) ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label" rowspan="2">
                <label>出力項目</label>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->checkbox('outputTenpoFlag', ['id' => 'idCheckboxOutputTenpo', 'checked' => 'checked']) ?>
                <label for="idCheckboxOutputTenpo">店舗</label>
                <?php if ($existBumonFlag): ?>
                    <?= $this->AspitFood->checkbox('outputBumonFlag', ['id' => 'idCheckboxOutputBumon', 'checked' => 'checked']) ?>
                    <label for="idCheckboxOutputBumon">部門</label>
                    <input type="hidden" name="existBumonFlag" value="1">
                <?php else: ?>
                    <input type="hidden" name="existBumonFlag" value="0">
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->checkbox('outputDaibunruiFlag', ['id' => 'idCheckboxOutputDaibunrui', 'checked' => 'checked']) ?>
                <label for="idCheckboxOutputDaibunrui">大分類</label>
                <?= $this->AspitFood->checkbox('outputShokuzaiFlag', ['id' => 'idCheckboxOutputShokuzai', 'checked' => 'checked']) ?>
                <label for="idCheckboxOutputShokuzai">食材</label>
                <input type="hidden" name="stringOutputFlag" id="idStringOutputFlag" value="">
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>消費税</label>
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->radio('displayTaxKubun', [1 => '表示する', 0 => '表示しない'], ['value' => 1]) ?>
            </td>
        </tr>
    </table>
    <input type="hidden" name="createDateTime" id="idCreateDateTime" value="">
    <input type="hidden" name="calcShoriId" id="idCalcShoriId" value="">
    <input type="hidden" name="previewShoriId" id="idPreviewShoriId" value="">
<?= $this->Form->end(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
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
<?= $this->Form->create(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
    <input name="fileName" id="fileName" type="hidden">
    <input name="isFileServer" id="isFileServer" type="hidden">
<?= $this->Form->end(); ?>
