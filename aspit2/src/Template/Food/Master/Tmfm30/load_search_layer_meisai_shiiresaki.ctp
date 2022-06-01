<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「食材マスタ削除条件設定」の仕入先検索レイヤ　明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var string        $resultMessage
 * @version  Rev 22.6.1   V2A9-104 食材マスタ自動削除プログラム構築（s-859） by 横尾
 */
$this->loadHelper('AspitFood');
$this->loadHelper('AspitPaginator');
?>
<?php if ($pagingData->total > 0): ?>
    <?= $this->Form->create(NULL, ['id' => 'shiiresaki_meisaiForm', 'type' => 'post']); ?>
    <div id="searchTarget_paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->createMini($pagingData, 'shiiresaki_meisai_'); ?>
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
                        <?= (in_array($row['仕入先CD'], $requestData['shiiresakiSelectBox']) ? 'checked' : ''); ?>
                    />
                </td>
                <td class="table-cell-right">
                    <span><?= h($row['仕入先CD']) ?></span>
                    <input type="hidden" class="record-value" value="<?= h($row['仕入先CD']); ?>">
                </td>
                <td class="table-cell-left">
                    <span><?= h($row['仕入先略称']) ?></span>
                </td>

            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <input type="hidden" name="kigyoSelectBox" value="<?= h($requestData['kigyoSelectBox']) ?>"/>
    <?= $this->AspitFood->hidden('shiiresakiSelectBox', ['val' => is_array($requestData['shiiresakiSelectBox']) ? implode(',', $requestData['shiiresakiSelectBox']) : $requestData['shiiresakiSelectBox']]); ?>

    <?= $this->Form->end(); ?>
<?php endif; ?>
<div id="messageContainer_SearchLayer" <?php if ($resultMessage === ''): ?>class="display-none"<?php endif; ?>>
    <div class="flexbox-center">
        <span id="messageText_SearchLayer" class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
    </div>
</div>
