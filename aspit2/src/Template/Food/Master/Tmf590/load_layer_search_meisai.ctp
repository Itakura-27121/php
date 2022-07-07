<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var mixed[]       $requestData
 * @var PagingItem    $pagingData
 * @var string[]      $currentSelected
 * @var string        $mode
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 *           Rev 22.6.27  V2A9-400 勤怠基本マスタにて内部エラーが発生する不具合 by大隈
 */

$this->loadHelper('AspitFood');
$this->loadHelper('AspitPaginator');
$formUrl = $this->Url->build(['controller' => 'searchlayer', 'action' => 'loadLayerMeisai', 'prefix' => 'food/api', '_base' => false]);

const RECORD_TYPE_GYOTAI = '1';
const RECORD_TYPE_AREA = '2';
const RECORD_TYPE_TENPO = '3';

?>
<?php if ($pagingData->total > 0): ?>
    <?= $this->Form->create(NULL, ['id' => 'searchTenpo_meisaiForm', 'type' => 'post', 'url' => $formUrl]); ?>
    <div id="searchTenpo_paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->createMini($pagingData, 'searchTenpo_meisai_'); ?>
    </div>
    <table class="search-layer-detail-table search-layer-detail-table-single">
        <thead>
        <tr>
            <td class="width-50px" >設定</td>
            <td class="width-100px">店舗コード</td>
            <td>店舗名</td>
        </tr>
        </thead>
        <tbody>
        <?php $tempGyotaiCode = 0; ?>
        <?php $tempAreaCode = 0; ?>
        <?php foreach ($pagingData->data as $key => $row): ?>
            <?php switch ($requestData['displayOrder']) {
                case '1': ?>
                    <?php if ($row['業態CD'] <> $tempGyotaiCode): ?>
                        <?php $tempGyotaiCode = $row['業態CD']; ?>
                        <tr>
                            <td style="color:white;background-color:#e29866"></td>
                            <td class="table-cell-left" colspan="2" style="color:white;background-color:#e29866">
                                <span><?= h($row['業態名称']) ?></span>
                                <input type="hidden" class="record-value" value="<?= h($row['業態CD']); ?>">
                                <input type="hidden" class="record-type" value="<?= h(RECORD_TYPE_GYOTAI); ?>">
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php break; ?>
                <?php case '2': ?>
                    <?php if ($row['地区CD'] <> $tempAreaCode): ?>
                        <?php $tempAreaCode = $row['地区CD']; ?>
                        <tr>
                            <td style="color:white;background-color:#e29866"></td>
                            <td class="table-cell-left" colspan="2" style="color:white;background-color:#e29866">
                                <span><?= h($row['地区名称']) ?></span>
                                <input type="hidden" class="record-value" value="<?= h($row['地区CD']); ?>">
                                <input type="hidden" class="record-type" value="<?= h(RECORD_TYPE_AREA); ?>">
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php break; ?>
                <?php } ?>
            <tr>
                <td class="center-text">
                    <span><?= h($row['設定フラグ'] === '1' ? '有' : '') ?></span>
                </td>
                <td class="table-cell-right">
                    <span><?= h($row['店舗CD']) ?></span>
                    <input type="hidden" class="record-value" value="<?= h($row['店舗CD']); ?>">
                    <input type="hidden" class="record-type" value="<?= h(RECORD_TYPE_TENPO); ?>">
                </td>
                <td class="table-cell-left">
                    <span class="link-text"><?= h($row['店舗名称']) ?></span>
                </td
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
<?= $this->AspitFood->hidden('', ['id' => 'resultCode', 'val' => h($resultCode)]); ?>

<div id="resultCodeContainer" class="display-none">
    <div class="flexbox-center">
        <span id="result" class="notice-message"></span>
    </div>
</div>
