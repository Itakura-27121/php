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
 * @var string        $resultMessage
 */
$this->loadHelper('AspitFood');
$this->loadHelper('AspitPaginator');
?>
<?php if ($pagingData->total > 0): ?>
    <?= $this->Form->create(NULL, ['id' => 'searchTarget_meisaiForm', 'type' => 'post']); ?>
    <div id="searchTarget_paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->createMini($pagingData, 'searchTarget_meisai_'); ?>
    </div>
    <table class="search-layer-detail-table">
        <thead>
        <tr>
            <td></td>
            <td>コード</td>
            <td>名称</td>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($pagingData->data as $key => $row): ?>
            <tr>
                <td class="table-cell-center searchLayerTableCodeCol">
                    <input type="checkbox" class="checkbox" title="選択"
                           <?= (in_array($row['code'], $requestData['shiiresakiSelectBox']) ? 'checked' : ''); ?>
                    />
                </td>
                <td class="table-cell-right">
                    <span><?= h($row['code']) ?></span>
                    <input type="hidden" class="record-value" value="<?= h($row['code']); ?>">
                </td>
                <td class="table-cell-left">
                    <span><?= h($row['name']) ?></span>
                </td>

            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= $this->Form->end(); ?>
<?php endif; ?>
<div id="messageContainer_SearchLayer" <?php if ($resultMessage === ''): ?>class="display-none"<?php endif; ?>>
    <div class="flexbox-center">
        <span id="messageText_SearchLayer" class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
    </div>
</div>
