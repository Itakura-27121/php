<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var PagingItem    $pagingData
 * @var int           $resultCode
 * @var mixed[]       $meisaiFormData
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'meisai_', ''); ?>
    </div>
    <div id="detailArea">
        <table id="detailTable" class="detail-table">
            <thead>
            <tr>
                <td id="colExistsSetting">設定</td>
                <td id="colTenpoCode">店舗コード</td>
                <td id="colTenpoName">店舗名</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="table-cell-center">
                        <span><?= h($row['設定']) ?></span>
                    </td>
                    <?php if ($row['店舗CD'] === '0'): ?>
                        <td colspan=2>
                            <span class="link-text">企業基本設定</span>
                            <?= $this->AspitFood->hidden('hidTenpoCode' . $key, ['class' => 'hidTenpoCode', 'val' => $row['店舗CD']]); ?>
                        </td>
                    <?php else: ?>
                        <td class="table-cell-right">
                            <span class="link-text"><?= h($row['店舗CD']) ?></span>
                            <?= $this->AspitFood->hidden('hidTenpoCode_Code' . $key, ['class' => 'hidTenpoCode', 'val' => $row['店舗CD']]); ?>
                        </td>
                        <td class="table-cell-left">
                            <span class="link-text"><?= h($row['店舗名称']) ?></span>
                        </td>
                    <?php endif ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?= $this->AspitFood->hidden('searchCodeFrom', ['val' => $meisaiFormData['codeFrom']]); ?>
    <?= $this->AspitFood->hidden('searchCodeTo', ['val' => $meisaiFormData['codeTo']]); ?>
    <?= $this->AspitFood->hidden('searchTenpoName', ['val' => $meisaiFormData['tenpoName']]); ?>
    <?= $this->AspitFood->hidden('searchSettingMethod', ['val' => $meisaiFormData['settingMethod']]); ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <?= $this->AspitFood->hidden('createDateTime', ['val' => $meisaiFormData['createDateTime']]); ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>
