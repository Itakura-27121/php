<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「食材別/店舗別出荷入力」の店舗部門選択レイヤ明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version Rev 19.4.12  No.18_044  食材別出荷入力の機能追加(s-858) 新規作成 by 吉村
 */
$addedTenpoBumonList = explode(',', $requestData['addedTenpoBumonList']);;
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerChoiceTenpoBumon_meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadChoiceTenpoBumonMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->createMini($pagingData, 'loadChoiceTenpoBumonMeisai_'); ?>
    </div>
    <table id="detailTable_loadChoiceTenpoBumonMeisai" class="search-layer-detail-table">
        <thead>
        <tr>
            <td class="code">店舗コード</td>
            <td class="name">店舗名</td>
            <td class="code">部門コード</td>
            <td class="name">部門名</td>
            <td class="add">選択</td>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($pagingData->data as $key => $row): ?>
            <?php
            $tenpoBumonCode = $row['店舗CD'] * 1000 + $row['部門CD'];
            ?>
            <tr>
                <td class="code table-cell-right">
                    <?= h($row['店舗CD']) ?>
                </td>
                <td class="name table-cell-left">
                    <?= h($row['店舗名称']) ?>
                </td>
                <td class="code table-cell-right">
                    <?= h($row['部門CD']) ?>
                </td>
                <td class="name table-cell-left">
                    <?= h($row['部門名称']) ?>
                </td>
                <td class="add table-cell-center">
                    <?php if (in_array($tenpoBumonCode, $addedTenpoBumonList)): ?>
                        追加済
                    <?php else: ?>
                        <div class="text-button action-button action-add-tenpo-bumon base-color"
                             data-tenpo-code="<?= $row['店舗CD']; ?>"
                             data-tenpo-name="<?= $row['店舗名称']; ?>"
                             data-bumon-code="<?= $row['部門CD']; ?>"
                             data-bumon-name="<?= $row['部門名称']; ?>">
                            追加
                        </div>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <?php foreach ($requestData as $name => $value): ?>
        <?php if ($name != 'page' && $name != 'limit' && $name != 'aspitDummy'): ?>
            <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
        <?php endif; ?>
    <?php endforeach; ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadChoiceTenpoBumonMeisai" value="<?= h($resultCode) ?>"/>

