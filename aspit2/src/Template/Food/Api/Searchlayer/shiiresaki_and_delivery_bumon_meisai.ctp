<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $requestData
 * @var PagingItem    $pagingData
 * @var string[]      $currentSelected
 * @version Rev 25.5.14  V2A9-1105 スマートフォン・タブレット端末のAndroid14対応（s-1366） by メーダーヴィ
 */
$this->loadHelper('AspitFood');
$this->loadHelper('AspitPaginator');
$formUrl = $this->Url->build(['controller' => 'searchlayer', 'action' => 'loadLayerMeisai', 'prefix' => 'food/api', '_base' => false]);
?>
<?php if ($pagingData->total > 0): ?>
    <?= $this->Form->create(NULL, ['id' => 'searchShiiresakiAndDeliveryBumon_meisaiForm', 'type' => 'post', 'url' => $formUrl]); ?>
    <div id="searchShiiresakiAndDeliveryBumon_paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->createMini($pagingData, 'searchShiiresakiAndDeliveryBumon_meisai_'); ?>
    </div>
    <table class="search-layer-detail-table search-layer-detail-table-<?= ($requestData['multiple'] ? 'multiple' : 'single') ?>">
        <thead>
        <tr>
            <?php if ($requestData['multiple']): ?>
                <td></td>
            <?php endif; ?>
            <td>コード</td>
            <td>名称</td>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($pagingData->data as $key => $row): ?>
            <tr>
                <?php if ($requestData['multiple']): ?>
                    <td class="table-cell-center">
                        <input type="checkbox" class="checkbox" title="選択"
                            <?= (in_array($row[$requestData['valueKey']], $currentSelected) ? 'checked' : ''); ?>
                        />
                    </td>
                    <td class="table-cell-right">
                        <span><?= h($row['code']) ?></span>
                        <input type="hidden" class="record-value" value="<?= h($row[$requestData['valueKey']]); ?>">
                    </td>
                    <td class="table-cell-left">
                        <span><?= h($row['name']) ?></span>
                    </td>
                <?php else: ?>
                    <td class="table-cell-right">
                        <span class="link-text"><?= h($row['code']) ?></span>
                        <input type="hidden" class="record-value" value="<?= h($row[$requestData['valueKey']]); ?>">
                    </td>
                    <td class="table-cell-left">
                        <span class="link-text"><?= h($row['name']) ?></span>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php foreach ($requestData as $name => $value): ?>
        <?php if ($name != 'page' && $name != 'limit'): ?>
            <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
        <?php endif; ?>
    <?php endforeach; ?>
    <?= $this->Form->end(); ?>
<?php endif; ?>
