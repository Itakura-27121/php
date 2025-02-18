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
 * @var string        $mode
 * @var string        $resultMessage
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 25.2.18  V2A9-870 勤怠締プログラム強化（s-1270） by 松本
 */

$this->loadHelper('AspitFood');
$this->loadHelper('AspitPaginator');
$formUrl = $this->Url->build(['controller' => 'searchlayer', 'action' => 'loadLayerMeisai', 'prefix' => 'food/api', '_base' => false]);

const RECORD_TYPE_GYOTAI = '1';
const RECORD_TYPE_AREA = '2';
const RECORD_TYPE_TENPO = '3';
const RECORD_TYPE_KIGYO = '4';

?>
<?php if ($pagingData->total > 0): ?>
    <?= $this->Form->create(NULL, ['id' => 'searchTenpo_meisaiForm', 'type' => 'post', 'url' => $formUrl]); ?>
    <div id="searchTenpo_paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->createMini($pagingData, 'searchTenpo_meisai_'); ?>
    </div>
    <table class="search-layer-detail-table search-layer-detail-table-<?= ($requestData['multiple'] ? 'multiple' : 'single') ?>">
        <thead>
        <tr>
            <td class="width-50px">設定</td>
            <td class="width-100px">店舗コード</td>
            <td>店舗名</td>
        </tr>
        </thead>
        <tbody>
        <?php $tempAreaCode = 0; ?>
        <?php foreach ($pagingData->data as $key => $row): ?>

            <?php if ($row['企業業態店舗区分'] === '4'): ?>
                <tr class="criteria-cell-label">
                    <td class="table-cell-center" style="color:white;background-color:#ea5c52"><span
                            class="center-text"><?= h($row['設定フラグ'] === '1' ? '有' : '') ?></span></td>
                    <td colspan="2" style="color:white;background-color:#ea5c52">
                        <span class="link-text search-layer">企業基本設定</span>
                        <input type="hidden" class="record-value" value="0">
                        <input type="hidden" class="record-name" value="<?= h('企業基本設定'); ?>">
                        <input type="hidden" class="record-type" value="<?= h(RECORD_TYPE_KIGYO); ?>">
                    </td>
                </tr>
            <?php endif; ?>

            <?php if ($requestData['displayOrder'] === '2'): ?>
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
            <?php endif; ?>

            <?php if ($row['企業業態店舗区分'] === '1'): ?>
                <tr>
                    <td class="table-cell-center" style="color:white;background-color:#e29866">
                        <span class="center-text"><?= h($row['設定フラグ'] === '1' ? '有' : '') ?></span>
                    </td>
                    <td class="table-cell-left" style="color:white;background-color:#e29866" colspan="2">
                        <span class="link-text search-layer"><?= h($row['業態名称']) ?></span>
                        <input type="hidden" class="record-value" value="<?= h($row['業態CD']); ?>">
                        <input type="hidden" class="record-name" value="<?= h($row['業態名称']); ?>">
                        <input type="hidden" class="record-type" value="<?= h(RECORD_TYPE_GYOTAI); ?>">
                    </td>
                </tr>
            <?php elseif ($row['企業業態店舗区分'] === '3'): ?>
                <tr>
                    <td class="table-cell-center">
                        <div class="center-text"><?= h($row['設定フラグ'] === '1' ? '有' : '') ?></div>
                    </td>
                    <td class="table-cell-right">
                        <span><?= h($row['店舗CD']) ?></span>
                        <input type="hidden" class="record-value" value="<?= h($row['店舗CD']); ?>">
                        <input type="hidden" class="record-name" value="<?= h($row['店舗名称']); ?>">
                        <input type="hidden" class="record-type" value="<?= h(RECORD_TYPE_TENPO); ?>">
                    </td>
                    <td class="table-cell-left">
                        <span class="link-text search-layer"><?= h($row['店舗名称']) ?></span>
                    </td>
                </tr>
            <?php endif; ?>

        <?php endforeach; ?>
        </tbody>
    </table>
    <?php foreach ($requestData as $name => $value): ?>
        <?php if ($name != 'page' && $name != 'limit'): ?>
            <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
        <?php endif; ?>
    <?php endforeach; ?>
    <?= $this->Form->end(); ?>
<?php else: ?>
    <?php if ($resultMessage): ?>
        <div class="flexbox-center">
            <span class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
        </div>
    <?php endif; ?>
<?php endif; ?>
