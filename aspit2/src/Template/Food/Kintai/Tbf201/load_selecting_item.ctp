<?php
//インポート
use App\Controller\Food\Kintai\Tbf201Controller AS TBF201;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var mixed[]       $dlPattern
 * @var mixed[]       $itemList
 * @var mixed[]       $patternDetail
 * @var mixed[]       $searchFormData
 * @version  18.11.1  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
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
                        <td><?= h($patternDetail[0]['パターン名称']); ?></td>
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
                    <div></div>
                    <div id="addItemAll" class="reset-criteria-button text-button action-text-button">
                        全て追加
                    </div>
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
                        <tr>
                            <td>
                                <span><?= h(TBF201::convertColName($row['項目名'])) ?></span>
                            </td>
                            <td>
                                <div id="<?= $key ?>" class="reset-criteria-button text-button action-text-button addItem">
                                    追加
                                </div>
                                <?= $this->AspitFood->hidden('hidItemName_' . $key, ['val' => h($row['項目名'])]); ?>
                                <?= $this->AspitFood->hidden('hidItemNameAfterConvert_' . $key, ['val' => h(TBF201::convertColName($row['項目名']))]); ?>
                                <?= $this->AspitFood->hidden('hidItemType_' . $key, ['val' => h($row['項目型'])]); ?>
                                <?= $this->AspitFood->hidden('hidFixOutputType_' . $key, ['val' => h($row['固定値区分'])]); ?>
                                <?= $this->AspitFood->hidden('hidFormatTarget_' . $key, ['val' => h($row['ﾌｫｰﾏｯﾄ対象'])]); ?>
                                <?= $this->AspitFood->hidden('hidFractionDisplayKubun_' . $key, ['val' => h($row['端数処理表示フラグ'])]); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div>
                <div class="flexbox-space-between all-action">
                    <div></div>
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
                        <tr id="trPatternMeisai_<?= $key ?>">
                            <td>
                                <?= $this->AspitFood->text('itemOrder_' . $key, 4, ['class' => 'numeric-4 itemOrder', 'val' => bcmul($row['wk項目順'], '10')]); ?>
                            </td>
                            <td>
                                <span class="itemName"><?= h(TBF201::convertColName($row['対象View項目名'])) ?></span>
                            </td>
                            <td>
                                <div id="<?= $key ?>" class="reset-criteria-button text-button action-text-button cancelItem">
                                    解除
                                </div>
                                <?= $this->AspitFood->hidden('hidAddFlg_' . $key, ['val' => '0']); ?>
                                <?= $this->AspitFood->hidden('hidMeisaiDeletedFlg_' . $key, ['val' => '0']); ?>
                                <?= $this->AspitFood->hidden('hidItemCode_' . $key, ['val' => h($row['項目CD'])]); ?>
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
                <?= $this->AspitFood->hidden('hidViewItemNameAdd', ['class' => 'hidViewItemNameAdd', 'val' => '']); ?>
                <?= $this->AspitFood->hidden('hidItemTypeAdd', ['class' => 'hidItemTypeAdd', 'val' => '']); ?>
                <?= $this->AspitFood->hidden('hidFixOutputTypeAdd', ['class' => 'hidFixOutputTypeAdd', 'val' => '']); ?>
                <?= $this->AspitFood->hidden('hidFormatTargetAdd', ['class' => 'hidFormatTargetAdd', 'val' => '']); ?>
                <?= $this->AspitFood->hidden('hidFractionDisplayKubunAdd', ['class' => 'hidFractionDisplayKubunAdd', 'val' => '']); ?>
            </td>
        </tr>
        </tbody>
    </table>
</div>
<?= $this->AspitFood->hidden('hidCreateDateTime', ['val' => h($searchFormData['createDateTime'])]); ?>
<?= $this->AspitFood->hidden('hidPatternCode', ['val' => h($searchFormData['patternCode'])]); ?>
<?= $this->AspitFood->hidden('hidTargetViewName', ['val' => h($dlPattern['対象Viewテーブル名'])]); ?>
<?= $this->AspitFood->hidden('hidPatternDetailListCnt', ['val' => count($patternDetail)]); ?>
<?= $this->AspitFood->hidden('moveMotoStep', ['val' => '2']); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => h($searchFormData['fcmode'])]); ?>
<?= $this->AspitFood->hidden('resultCode_loadSelectingItem', ['val' => h($resultCode)]); ?>
<?= $this->AspitFood->hidden('hidAddCount', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('hidRemoveCount', ['val' => '0']); ?>
