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
                    <td class="table-cell-center searchLayerTableCodeCol">
                        <input type="checkbox" class="checkbox" title="選択"
                            <?= (in_array($row['code'], $currentSelected) ? 'checked' : ''); ?>
                        />
                    </td>
                    <td class="table-cell-right">
                        <span><?= h($row['code']) ?></span>
                        <input type="hidden" class="record-value" value="<?= h($row['code']); ?>">
                    </td>
                    <td class="table-cell-left">
                        <span><?= h($row['name']) ?></span>
                    </td>
                <?php else: ?>
                    <td class="table-cell-right searchLayerTableCodeCol">
                        <span class="link-text"><?= h($row['code']) ?></span>
                        <input type="hidden" class="record-value" value="<?= h($row['code']); ?>">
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
<div id="messageContainer_SearchLayer" <?php if ($resultMessage === ''): ?>class="display-none"<?php endif; ?>>
    <div class="flexbox-center">
        <span id="messageText_SearchLayer" class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
    </div>
</div>
