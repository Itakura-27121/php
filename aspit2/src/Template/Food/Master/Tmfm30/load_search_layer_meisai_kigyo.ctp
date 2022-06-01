<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「食材マスタ削除条件設定」の企業検索レイヤ　明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var string[]      $currentSelected
 * @var string        $resultMessage
 * @version  Rev 22.6.1   V2A9-104 食材マスタ自動削除プログラム構築（s-859） by 横尾
 */
$this->loadHelper('AspitFood');
$this->loadHelper('AspitPaginator');
?>
<?php if ($pagingData->total > 0): ?>
    <?= $this->Form->create(NULL, ['id' => 'kigyo_meisaiForm', 'type' => 'post']); ?>
    <div id="searchTarget_paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->createMini($pagingData, 'kigyo_meisai_'); ?>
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
                <td class="table-cell-right searchLayerTableCodeCol">
                    <span class="link-text"><?= h($row['企業CD']) ?></span>
                    <input type="hidden" class="record-value" value="<?= h($row['企業CD']); ?>">
                </td>
                <td class="table-cell-left">
                    <span class="link-text"><?= h($row['企業略称']) ?></span>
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
<div id="messageContainer_SearchLayer" <?php if ($resultMessage === ''): ?>class="display-none"<?php endif; ?>>
    <div class="flexbox-center">
        <span id="messageText_SearchLayer" class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
    </div>
</div>
