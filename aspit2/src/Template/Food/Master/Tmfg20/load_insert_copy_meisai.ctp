<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「店舗価格マスタ」の複写登録明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 24.5.24  V2A9-984 店舗価格マスタの機能追加（s-1291） 新規作成 by 川上
 */
?>
<?php //TODO if ($pagingData->total > 0): ?>
<div id="paginationArea_loadInsertCopyMeisai" class="flexbox-flex-start">
    <div class="flexbox-space-between width-full">
        <?= $this->AspitPaginator->create($pagingData, 'loadInsertCopyMeisai_'); ?>
    </div>
</div>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'loadInsertCopyMeisaiForm', 'type' => 'post']); ?>
<div id="paginationArea_loadInsertCopyMeisai" class="flexbox-flex-start">
    <div class="flexbox-space-between width-full">
        <?= $this->AspitPaginator->create($pagingData, 'loadInsertCopyMeisai_', 'ページ内'); ?>
    </div>
</div>
<div id="detailArea_loadInsertCopyMeisai">
    <table id="criteriaTable_loadLayerInsertCopy_to" class="criteria-table">
        <tbody>
        <tr>
            <td colspan="7" class="criteria-cell-label">■複写先
            </td>
            <?php //TODO 全選択・全選択解除 ?>
        </tr>
        <tr>
            <?php if ($requestData['copySettingTani'] === '1'): ?>
                <td rowspan="2" class="criteria-cell-label">FCｵｰﾅｰ名</td>
            <?php else: ?>
                <td rowspan="2" class="criteria-cell-label">店舗名</td>
            <?php endif; ?>
            <td colspan="3" class="criteria-cell-label">現行仕入先登録件数</td>
            <td rowspan="2" class="criteria-cell-label">現行大分類登録件数</td>
            <td rowspan="2" class="criteria-cell-label">現行食材登録件数</td>
            <td rowspan="2" class="criteria-cell-label">選択</td>
        </tr>
        <tr>
            <td class="criteria-cell-label"></td>
            <td class="criteria-cell-label">＋ 大分類</td>
            <td class="criteria-cell-label">＋ 食材</td>
        </tr>
        <?php foreach ($pagingData->data as $key => $row): ?>
            <tr>
                <?php if ($requestData['copySettingTani'] === '1'): ?>
                    <td><?= h($row['FCｵｰﾅｰ企業名']) ?></td>
                <?php else: ?>
                    <td><?= h($row['店舗名称']) ?></td>
                <?php endif; ?>
                <td><?= h($row['現行仕入先登録件数']) ?></td>
                <td><?= h($row['現行仕入先大分類登録件数']) ?></td>
                <td><?= h($row['現行仕入先食材登録件数']) ?></td>
                <td><?= h($row['現行大分類登録件数']) ?></td>
                <td><?= h($row['現行食材登録件数']) ?></td>
                <td>
                    <?php if ($requestData['copySettingTani'] === '1'): ?>
                        <?= $this->AspitFood->checkbox('copyFlag_' . $key, ['class' => 'chkCopyTarget', 'value' => $row['FCｵｰﾅｰ企業CD'], 'checked' => false]); ?>
                    <?php else: ?>
                        <?= $this->AspitFood->checkbox('copyFlag_' . $key, ['class' => 'chkCopyTarget', 'value' => $row['店舗CD'], 'checked' => false]); ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div class="flexbox-flex-end">
        <div class="text-button command-important command-button" id="actionInsert_loadLayerInsertCopy"
             data-copy-target=""
             data-price-setting-tani="<?= h($requestData['priceSettingTani']) ?>"
             data-copy-moto-code="<?= h($requestData['copyMotoCode']) ?>"
             data-handing-end="<?= h($requestData['handingEnd']) ?>"
             data-copy-setting-tani="<?= h($requestData['copySettingTani']) ?>"
        >
            登録
        </div>
    </div>
</div>

<?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
<?php
///**
// * meisaiFormに含まれる名称かどうか判定
// *
// * @param string $name 名称
// * @return bool meisaiFormに含まれる名称の場合true
// */
//$includeFormName = function (string $name) {
//    $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount'];
//    if (in_array($name, $nameList)) {
//        return true;
//    }
//    $prefixList = ['code_', 'name_', 'kubun_', 'amount_', 'rate_', 'fileName_', 'deleteFlag_'];
//    foreach ($prefixList as $prefix) {
//        if (strpos($name, $prefix) === 0) {
//            return true;
//        }
//    }
//    return false;
//};
//?>
<?php //foreach ($requestData as $name => $value): ?>
<!--    --><?php //if (!$includeFormName($name)): ?>
<!--        <input type="hidden" name="--><?php //= h($name) ?><!--" value="--><?php //= h($value) ?><!--"/>-->
<!--    --><?php //endif; ?>
<?php //endforeach; ?>
<?php ///*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
<!---->
<?php //= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
<?php //= $this->AspitFood->formEnd(); ?>
<?php //TODO endif; ?>
<input type="hidden" id="resultCode_loadInsertCopyMeisai" value="<?= h($resultCode) ?>"/>

