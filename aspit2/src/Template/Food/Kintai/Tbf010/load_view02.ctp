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
        <?= $this->AspitPaginator->create($pagingData, 'meisai_'); ?>
    </div>
    <div id="detailArea">
        <table id="detailTable" class="detail-table">
            <thead>
                <tr>
                    <td>日付</td>
                    <td>曜日</td>
                    <td>従業員コード</td>
                    <td>従業員名</td>
                    <td>所属店舗名</td>
                    <td>応援先店舗名</td>
                    <td>応援先部署名</td>
                    <td>開始時刻</td>
                    <td>終了時刻</td>
                    <td>応援時間</td>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pagingData->data as $key => $row): ?>
                    <tr>
                        <td class="<?= h($row['表示用明細行クラス名']) ?>">
                            <div class="ouenSettingLayerOpen link-text"><?= h($row['日付']) ?>
                                <?php /* 応援設定レイヤ用 */ ?>
                                <input type="hidden" name="key" class="ouenSettingsInfo" value="<?= h($key) ?>"/>
                                <input type="hidden" name="kigyoCode" class="ouenSettingsInfo" value="<?= h($meisaiFormData['kigyoCode']) ?>"/>
                                <input type="hidden" name="nengappi" class="ouenSettingsInfo" value="<?= h($row['年月日']) ?>"/>
                                <input type="hidden" name="shainCode" class="ouenSettingsInfo" value="<?= h($row['社員CD']) ?>"/>
                                <input type="hidden" name="inputTenpo" class="ouenSettingsInfo" value="<?= h($meisaiFormData['inputTenpo']) ?>"/>
                                <input type="hidden" name="fcMode" class="ouenSettingsInfo" value="<?= h($meisaiFormData['fcMode']) ?>"/>
                                <input type="hidden" name="update" class="ouenSettingsInfo" value=""/>
                                <input type="hidden" id="shainKubun" name="shainKubun" class="ouenSettingsInfo" value="<?= h($row['社員区分']) ?>"/>
                                <input type="hidden" name="ouenMotoTenpo" class="ouenSettingsInfo" value="<?= h($row['応援元店舗コード']) ?>"/>
                            </div>
                        </td>
                        <td class="<?= h($row['表示用明細行クラス名']).' '.h($row['表示用曜日クラス名']) ?>"><?= h($row['曜日']) ?></td>
                        <td class="<?= h($row['表示用明細行クラス名']) ?>"><?= h($row['表示用社員CD']) ?></td>
                        <td class="<?= h($row['表示用明細行クラス名']) ?>"><?= h($row['氏名']) ?></td>
                        <td class="<?= h($row['表示用明細行クラス名']) ?>"><?= h($row['応援元店舗名']) ?></td>
                        <td class="<?= h($row['表示用明細行クラス名']) ?>"><?= h($row['応援先店舗名']) ?></td>
                        <td class="<?= h($row['表示用明細行クラス名']) ?>"><?= h($row['応援先部署名']) ?></td>
                        <td class="<?= h($row['表示用明細行クラス名']) ?>"><?= h($row['応援開始時間']) ?></td>
                        <td class="<?= h($row['表示用明細行クラス名']) ?>"><?= h($row['応援終了時間']) ?></td>
                        <td class="<?= h($row['表示用明細行クラス名']) ?>"><?= h($row['応援時間']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <input type="hidden" name="showErrorDataOnly" value="<?= h($meisaiFormData['showErrorDataOnly']) ?>"/>
    <input type="hidden" name="errorData" value="<?= h($meisaiFormData['errorData']) ?>"/>
    <input type="hidden" name="searchConditions" value="<?= h($meisaiFormData['searchConditions']) ?>"/>
    <input type="hidden" name="targetGetsudo" value="<?= h($meisaiFormData['targetGetsudo']) ?>"/>
    <input type="hidden" name="targetDate" value="<?= h($meisaiFormData['targetDate']) ?>"/>
    <input type="hidden" name="targetDateFrom" value="<?= h($meisaiFormData['targetDateFrom']) ?>"/>
    <input type="hidden" name="targetDateTo" value="<?= h($meisaiFormData['targetDateTo']) ?>"/>
    <input type="hidden" name="inputTenpo" value="<?= h($meisaiFormData['inputTenpo']) ?>"/>
    <input type="hidden" name="kigyoCode" value="<?= h($meisaiFormData['kigyoCode']) ?>"/>
    <input type="hidden" name="tenpoPkey" value="<?= h($meisaiFormData['tenpoPkey']) ?>"/>
    <input type="hidden" name="employee" value="<?= h($meisaiFormData['employee']) ?>"/>
    <input type="hidden" name="employeeCode" value="<?= h($meisaiFormData['employeeCode']) ?>"/>
    <input type="hidden" name="displayOrder" value="<?= h($meisaiFormData['displayOrder']) ?>"/>
    <input type="hidden" name="targetGetsudoPrev" value="<?= h($meisaiFormData['targetGetsudoPrev']) ?>"/>
    <input type="hidden" name="targetGetsudoNext" value="<?= h($meisaiFormData['targetGetsudoNext']) ?>"/>
    <input type="hidden" name="fcMode" value="<?= h($meisaiFormData['fcMode']) ?>"/>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <input type="hidden" name="createDateTime" value="<?= h($meisaiFormData['createDateTime']) ?>"/>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <div id="underPaginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'meisaiUnder_'); ?>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>
