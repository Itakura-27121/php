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
 */
$this->loadHelper('AspitFood');
$this->loadHelper('AspitPaginator');
?>
<?php if ($pagingData->total > 0): ?>
    <?= $this->Form->create(NULL, ['id' => 'searchOriginal_meisaiForm', 'type' => 'post']); ?>
    <div id="searchOriginal_paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->createMini($pagingData, 'searchOriginal_meisai_'); ?>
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
                    <td>
                        <input type="checkbox" class="checkbox" title="選択"
                            <?= (in_array($row['code'], $currentSelected) ? 'checked' : ''); ?>
                        />
                    </td>
                    <td>
                        <span><?= h($row['code']) ?></span>
                        <input type="hidden" class="record-value" value="<?= h($row['code']); ?>">
                    </td>
                    <td>
                        <span><?= h($row['name']) ?></span>
                    </td>
                <?php else: ?>
                    <td>
                        <span class="link-text"><?= h($row['code']) ?></span>
                        <input type="hidden" class="record-value" value="<?= h($row['code']); ?>">
                    </td>
                    <td>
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