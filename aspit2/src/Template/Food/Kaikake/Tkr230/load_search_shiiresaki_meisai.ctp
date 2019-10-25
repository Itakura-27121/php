<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「請求書・支払通知書発行」の仕入先検索レイヤー明細表示のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version Rev 19.6.3   No19_006  No.19_006  請求書・支払通知書発行機能_東洋観光要望(s-868) 新規作成 by 村井
 */

?>
<?php if ($pagingData->total > 0): ?>
    <?= $this->Form->create(NULL, ['id' => 'searchShiiresaki_meisaiForm', 'type' => 'post']); ?>
    <div id="searchShiiresaki_paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->createMini($pagingData, 'searchShiiresaki_meisai_'); ?>
    </div>

    <table class="search-layer-detail-table search-layer-detail-table-multiple">
        <thead>
        <tr>
            <td></td>
            <td>仕入先CD</td>
            <td>請求書社名</td>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($pagingData->data as $key => $row): ?>
            <tr>
                <td class="table-cell-center">
                    <?= $this->AspitFood->checkbox('checkbox_loadSearchShiireMeisai_' . $key,
                        ['value' => h($row['仕入先CD']), 'class' => 'checkbox']); ?>
                </td>
                <td class="table-cell-right">
                    <span><?= h($row['仕入先CD']) ?></span>
                </td>
                <td class="table-cell-left">
                    <span><?= h($row['請求書社名']) ?></span>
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
<?= $this->AspitFood->hidden('resultCode', ['value' => $resultCode, 'id' => 'resultCode_loadSearchShiireMeisai']); ?>
