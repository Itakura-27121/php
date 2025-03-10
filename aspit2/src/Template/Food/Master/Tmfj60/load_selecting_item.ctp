<?php
//インポート
use App\Controller\Food\Master\Dao\Tmfj60Dao;
use App\View\AspitFoodView;

/**
 * 「パターン設定」のパターン設定画面（ステップ２）のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $pattern
 * @var array         $itemList
 * @var array         $patternDetail
 * @var array         $searchFormData
 * @version  Rev 25.2.5   V2A9-1011 売上報告メールの機能追加（s-1302） 新規作成 by 川上
 */
?>
<div id="detailArea_loadSelectingItem">
    <div class="item-selection">
        <div class="flexbox-space-between">
            <div></div>
            <div class="flexbox-center">
                <table class="criteria-table pattern-name">
                    <tr>
                        <td class="criteria-cell-label">パターン名</td>
                        <td><?= h($pattern['パターン名称']); ?></td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">出力形式</td>
                        <td>
                            <?php if ($pattern['出力単位区分'] === "1"): ?>
                                <div class="item-radio">
                                    <?= $this->AspitFood->radio('outputType', ['1' => 'メール本文', '2' => 'PDF添付', '3' => 'CSV添付'], ['val' => $pattern['出力形式'], 'class' => 'outputTypeRadio']) ?>
                                </div>
                            <?php else: ?>
                                メール本文<input type="hidden" name="outputType" value="<?= h($pattern['出力形式']) ?>"/>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </div>
            <div></div>
        </div>
        <div class="flexbox-space-between">
            <div>
                <div id="backToStep1_top" class="reset-criteria-button text-button action-text-button backToStep1">
                    戻る
                </div>
            </div>
            <div>
                <div id="forwardToStep3_top" class="reset-criteria-button text-button action-text-button forwardToStep3">
                    詳細設定
                </div>
            </div>
        </div>
        <div class="flexbox-space-between sort-button">
            <div></div>
            <div id="sort" class="reset-criteria-button text-button action-text-button">
                並び替え
            </div>
        </div>
        <div class="flexbox-space-between item-selection-table">
            <div>
                <div class="flexbox-space-between all-action">
                    <?php if ($pattern['出力単位区分'] === "2"): ?>
                        <div></div>
                        <div id="addItemAll" class="reset-criteria-button text-button action-text-button">
                            全て追加
                        </div>
                    <?php endif; ?>
                </div>
                <table id="detailTable_loadSelectingItem_moto" class="detail-table">
                    <thead>
                    <tr>
                        <td>項目名</td>
                        <td>追加</td>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($itemList as $key => $row): ?>
                        <?PHP $pdfDisplayClass = $row['PDF出力可否'] === "0" ? 'pdfDisplayNone' : '';
                        $csvDisplayFlagClass = $row['CSV出力可否'] === "0" ? 'csvDisplayNone' : '' ?>
                        <tr id="trListMeisai_<?= $key ?>">
                            <td>
                                <span><?= h($row['項目名']) ?></span>
                            </td>
                            <td>
                                <div id="<?= $key ?>"
                                     class="reset-criteria-button text-button action-text-button addItem <?= $pdfDisplayClass ?> <?= $csvDisplayFlagClass ?>">
                                    追加
                                </div>
                                <?= $this->AspitFood->hidden('hidItemName_' . $key, ['val' => h($row['項目名'])]); ?>
                                <?= $this->AspitFood->hidden('hidItemType_' . $key, ['val' => h($row['項目型'])]); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div>
                <div class="flexbox-space-between all-action">
                    <?php if ($pattern['出力単位区分'] === "1"): ?>
                        <?php $detailCount = count($patternDetail);
                        if ($detailCount < Tmfj60Dao::PATTERN_ITEM_MAX_COUNT): ?>
                            <div id="selectableCount">残り<?= Tmfj60Dao::PATTERN_ITEM_MAX_COUNT - $detailCount ?>項目選択可能です</div>
                        <?php else: ?>
                            <div id="selectableCount">既に<?= Tmfj60Dao::PATTERN_ITEM_MAX_COUNT ?>項目選択しているため追加できません</div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div></div>
                    <?php endif; ?>
                    <div id="cancelItemAll" class="reset-criteria-button text-button action-text-button">
                        全て解除
                    </div>
                </div>
                <table id="detailTable_loadSelectingItem_selected" class="detail-table">
                    <thead>
                    <tr>
                        <td>項目順</td>
                        <td>項目名</td>
                        <td>選択</td>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($patternDetail as $key => $row): ?>
                        <?PHP $pdfDisplayClass = $row['PDF出力可否'] === "0" ? 'pdfDisplayNone' : '';
                        $csvDisplayFlagClass = $row['CSV出力可否'] === "0" ? 'csvDisplayNone' : '' ?>
                        <tr id="trPatternMeisai_<?= $key ?>">
                            <td>
                                <?= $this->AspitFood->text('itemOrder_' . $key, 4, ['class' => 'numeric-4 itemOrder', 'val' => bcmul($row['wk項目順'], '10')]); ?>
                            </td>
                            <td>
                                <span class="itemName"><?= h($row['項目名']) ?></span>
                            </td>
                            <td>
                                <div id="<?= $key ?>"
                                     class="reset-criteria-button text-button action-text-button cancelItem <?= $pdfDisplayClass ?> <?= $csvDisplayFlagClass ?>">
                                    解除
                                </div>
                                <?= $this->AspitFood->hidden('hidAddFlg_' . $key, ['val' => '0']); ?>
                                <?= $this->AspitFood->hidden('hidMeisaiDeletedFlg_' . $key, ['val' => '0']); ?>
                                <?= $this->AspitFood->hidden('hidItemCode_' . $key, ['val' => h($row['項目CD'])]); ?>
                                <?= $this->AspitFood->hidden('hidItemType_' . $key, ['val' => h($row['項目型'])]); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="flexbox-space-between">
            <div>
                <div id="backToStep1_bottom" class="reset-criteria-button text-button action-text-button backToStep1">
                    戻る
                </div>
            </div>
            <div>
                <div id="forwardToStep3_bottom" class="reset-criteria-button text-button action-text-button forwardToStep3">
                    詳細設定
                </div>
            </div>
        </div>
    </div>
    <table id="templateTable" class="display-none">
        <tbody>
        <tr>
            <td>
                <?= $this->AspitFood->text('itemOrder', 4, ['class' => 'numeric-4 itemOrder', 'disabled' => true]); ?>
            </td>
            <td>
                <span class="itemName"></span>
            </td>
            <td>
                <div id="" class="reset-criteria-button text-button action-text-button cancelItem">
                    解除
                </div>
                <?= $this->AspitFood->hidden('hidAddFlg', ['class' => 'hidAddFlg', 'val' => '1']); ?>
                <?= $this->AspitFood->hidden('hidItemNameAdd', ['class' => 'hidItemNameAdd', 'val' => '']); ?>
                <?= $this->AspitFood->hidden('hidItemTypeAdd', ['class' => 'hidItemTypeAdd', 'val' => '']); ?>
                <?= $this->AspitFood->hidden('hidFormatTargetAdd', ['class' => 'hidFormatTargetAdd', 'val' => '']); ?>
            </td>
        </tr>
        </tbody>
    </table>
</div>
<input type="hidden" id="resultCode_loadSelectingItem" value="<?= h($resultCode) ?>"/>
<?= $this->AspitFood->hidden('hidCreateDateTime', ['val' => h($searchFormData['createDateTime'])]); ?>
<?= $this->AspitFood->hidden('hidPatternCode', ['val' => h($searchFormData['patternCode'])]); ?>
<?= $this->AspitFood->hidden('hidOutputUnitKubun', ['val' => h($searchFormData['outputUnitKubun'])]); ?>
<?= $this->AspitFood->hidden('hidPatternDetailListCnt', ['val' => count($patternDetail)]); ?>
<?= $this->AspitFood->hidden('moveMotoStep', ['val' => '2']); ?>
<?= $this->AspitFood->hidden('hidAddCount', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('hidRemoveCount', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('hidOutputType', ['val' => h($pattern['出力形式'])]); ?>
