<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 食の安心用の「メーカー」検索レイヤの明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 23.9.11  V2A9-98 食の安心情報サービス　リニューアル（s-1162） by 吉村
 */
?>
<?php if ($pagingData->total > 0): ?>
    <?= $this->Form->create(null, ['id' => 'searchSfMaker_meisaiForm', 'url' => '/food/api/sf-maker-search-layer/load-layer-meisai', 'type' => 'post']); ?>
    <div id="searchSfMaker_paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->createMini($pagingData, 'searchSfMaker_meisai_'); ?>
    </div>
    <table id="searchSfMaker_searchLayerDetailTable" class="search-layer-detail-table">
        <thead>
        <tr>
            <td></td>
            <td>名称</td>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($pagingData->data as $key => $row): ?>
            <tr>
                <td class="table-cell-center checkbox">
                    <input type="checkbox" class="checkbox" title="選択" data-name="<?= h($row['メーカー名']) ?>"/>
                </td>
                <td class="table-cell-left">
                    <span><?= h($row['メーカー名']) ?></span>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <input type="hidden" name="pageLimit" value="<?= h($requestData['pageLimit']) ?>"/>
    <input type="hidden" name="name" value="<?= h($requestData['name']) ?>"/>
    <input type="hidden" name="targetId" value="<?= h($requestData['targetId']) ?>"/>
    <input type="hidden" name="nameName" value="<?= h($requestData['nameName']) ?>"/>
    <?= $this->Form->end(); ?>
<?php endif; ?>
