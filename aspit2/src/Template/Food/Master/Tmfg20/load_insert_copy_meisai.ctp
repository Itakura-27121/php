<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「店舗価格マスタ」の複写登録明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 24.5.24  V2A9-984 店舗価格マスタの機能追加（s-1291） 新規作成 by 川上
 */
?>
<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'loadInsertCopyMeisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadInsertCopyMeisai" class="flexbox-flex-start">
        <div class="flexbox-space-between width-full">
            <?= $this->AspitPaginator->create($pagingData, 'loadInsertCopyMeisai_', 'ページ内'); ?>
        </div>
    </div>
    <div id="detailArea_loadInsertCopyMeisai">
        <table id="criteriaTable_loadLayerInsertCopy_to" class="criteria-table">
            <tbody>
            <tr>
                <td colspan="7" class="criteria-cell-label">■複写先
                </td>
            </tr>
            <tr>
                <?php if ($requestData['copySettingTani'] === '1'): ?>
                    <td rowspan="2" class="criteria-cell-label header-copy-to">FCｵｰﾅｰ名</td>
                <?php else: ?>
                    <td rowspan="2" class="criteria-cell-label header-copy-to">店舗名</td>
                <?php endif; ?>
                <td colspan="3" class="criteria-cell-label">現行仕入先登録件数</td>
                <td rowspan="2" class="criteria-cell-label">現行大分類登録件数</td>
                <td rowspan="2" class="criteria-cell-label">現行食材登録件数</td>
                <td rowspan="2" class="criteria-cell-label">選択</td>
            </tr>
            <tr>
                <td class="criteria-cell-label"></td>
                <td class="criteria-cell-label">＋ 大分類</td>
                <td class="criteria-cell-label">＋ 食材</td>
            </tr>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td><?= h($row['複写先名称']) ?></td>
                    <td><?= h($row['現行仕入先登録件数']) ?></td>
                    <td><?= h($row['現行仕入先大分類登録件数']) ?></td>
                    <td><?= h($row['現行仕入先食材登録件数']) ?></td>
                    <td><?= h($row['現行大分類登録件数']) ?></td>
                    <td><?= h($row['現行食材登録件数']) ?></td>
                    <td>
                        <?= $this->AspitFood->checkbox('copyFlag_' . $key, ['class' => 'chkCopyTarget', 'checked' => $row['選択フラグ']]); ?>
                        <?= $this->AspitFood->hidden('code_' . $key, ['val' => $row['複写先CD']]); ?>
                        <input type="hidden" name="key" value="<?= h($key) ?>"/>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="flexbox-flex-end">
            <div class="text-button command-important command-button" id="actionInsert_loadLayerInsertCopy"
                 data-price-setting-tani="<?= h($requestData['priceSettingTani']) ?>"
                 data-copy-moto-code="<?= h($requestData['copyMotoCode']) ?>"
                 data-handing-end="<?= h($requestData['handingEnd']) ?>"
                 data-copy-setting-tani="<?= h($requestData['copySettingTani']) ?>"
            >
                登録
            </div>
        </div>
    </div>
    <input type="hidden" id="existsSelected_loadInsertCopyMeisai" value="<?= $requestData['existsSelected'] ? 1 : 0 ?>">

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?php
    /**
     * loadInsertCopyMeisaiFormに含まれる名称かどうか判定
     *
     * @param string $name 名称
     * @return bool loadInsertCopyMeisaiFormに含まれる名称の場合true
     */
    $includeFormName = function (string $name) {
        $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount'];
        if (in_array($name, $nameList)) {
            return true;
        }
        $prefixList = ['code_', 'name_', 'kubun_', 'amount_', 'rate_', 'fileName_', 'copyFlag_'];
        foreach ($prefixList as $prefix) {
            if (strpos($name, $prefix) === 0) {
                return true;
            }
        }
        return false;
    };
    ?>
    <?php foreach ($requestData as $name => $value): ?>
        <?php if (!$includeFormName($name)): ?>
            <?php if (($name === 'fcOwnerCopy') || ($name === 'tenpoCopy')): ?>
                <?php foreach ($value as $selectValue): ?>
                    <input type="hidden" name="<?= h($name) ?>[]" value="<?= h($selectValue) ?>"/>
                <?php endforeach; ?>
            <?php else: ?>
                <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
            <?php endif; ?>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadInsertCopyMeisai" value="<?= h($resultCode) ?>"/>

