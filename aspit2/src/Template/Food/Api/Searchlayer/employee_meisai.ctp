<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this 本当はAjaxViewだがAspitFoodHelper＆AspitPaginatorHelperをloadしているので。
 * ・コントローラーで設定したView変数
 * @var mixed[]       $requestData
 * @var PagingItem    $pagingData
 * @var string[]      $currentSelected
 */
$this->loadHelper('AspitFood');
$this->loadHelper('AspitPaginator');
$formUrl = $this->Url->build(['controller' => 'searchlayer', 'action' => 'loadLayerMeisai', 'prefix' => 'food/api', '_base' => false]);
?>
<?php if ($pagingData->total > 0): ?>
    <?= $this->Form->create(NULL, ['id' => 'searchEmployee_meisaiForm', 'type' => 'post', 'url' => $formUrl]); ?>
    <div id="searchEmployee_paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->createMini($pagingData, 'searchEmployee_meisai_'); ?>
    </div>
    <table class="search-layer-detail-table search-layer-detail-table-single">
        <thead>
        <tr>
            <td>従業員コード</td>
            <td>氏名</td>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($pagingData->data as $key => $row): ?>
            <tr>
                <td class="table-cell-right">
                    <span class="link-text"><?= h($row['社員CD']) ?></span>
                    <input type="hidden" class="record-value" value="<?= h($row['社員CD']); ?>">
                    <input type="hidden" class="record-text" value="<?= h($row['氏名']); ?>">
                </td>
                <td class="table-cell-left">
                    <?= ($row['所属区分'] === '1' ? '(応援) ' : '') ?><span class="link-text"><?= h($row['氏名']) ?></span>
                </td>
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