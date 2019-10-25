<?php

use App\Common\Item\PagingItem;

/**
 * ・Viewクラス
 * @var \App\View\AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var PagingItem              $pagingData
 * @var int                     $resultCode
 * @var mixed[]                 $meisaiFormData
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->Form->create(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div class="flexbox-flex-start">
        <table id="meisaiBaseDateTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    基準日
                </td>
                <td class="cell-criteria-field">
                    <?= h($meisaiFormData['dateBaseDate']) ?>
                </td>
            </tr>
        </table>
    </div>
    <div id="paginationArea" class="flexbox-space-between">
        <div class="flexbox-flex-start">
            <?= $this->AspitPaginator->first($pagingData, 'meisai_'); ?>
            <?= $this->AspitPaginator->prev($pagingData, 'meisai_'); ?>
            <div class="pagination-page">
                <?= $this->AspitPaginator->page($pagingData, 'meisai_'); ?>
                <?= $this->AspitPaginator->total($pagingData, 'meisai_'); ?>
            </div>
            <?= $this->AspitPaginator->next($pagingData, 'meisai_'); ?>
            <?= $this->AspitPaginator->last($pagingData, 'meisai_'); ?>
            <div id="descriptionBackgroundColorArea">
                <label class="description link-text">
                    背景色説明
                    <input type="hidden" class="id" value="description_BackgroundColor">
                </label>
            </div>
        </div>
        <div class="flexbox-flex-end">
            <div class="pagination-limit">
                <?= $this->AspitPaginator->limit($pagingData, 'meisai_'); ?>
            </div>
        </div>
    </div>
    <input type="hidden" name="createDateTime" value="<?= h($meisaiFormData['createDateTime']) ?>"/>
    <input type="hidden" name="displayRebateRate" value="<?= h($meisaiFormData['displayRebateRate']) ?>"/>
    <input type="hidden" name="displaySettings" value="<?= h($meisaiFormData['displaySettings']) ?>"/>
    <div id="detailArea">
        <table id="detailTable" class="detail-table">
            <thead>
            <tr class="base-column">
                <td rowspan="2">設定<br/>単位</td>
                <td rowspan="2">名称【規格】</td>
                <td rowspan="2">割戻設定</td>
                <td colspan="2">割戻前単価 (税抜)</td>
                <td colspan="2">割戻後単価 (税抜)</td>
                <td rowspan="2">適用開始日</td>
                <td rowspan="2">適用終了日</td>
                <td rowspan="2">有効<br/>設定</td>
                <td rowspan="2">仕入先名</td>
                <td rowspan="2">大分類名</td>
                <td rowspan="2" class="description">
                    ｺｰﾄﾞ
                    <input type="hidden" class="id" value="description_code">
                </td>
            </tr>
            <tr>
                <td>現単価</td>
                <td>新単価</td>
                <td>現単価 <br/><?= h(($meisaiFormData['displayRebateRate'] == 1 ? "(割戻率%)" : "")) ?></td>
                <td>新単価 <br/><?= h(($meisaiFormData['displayRebateRate'] == 1 ? "(割戻率%)" : "")) ?></td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <?php
                /* 表示フラグが1の場合のみ表示処理 */
                if ($row["行表示フラグ"] !== "1") {
                    continue;
                }
                ?>
                <tr>
                    <td>
                        <span class="setting-unit-name"></span>
                    </td>
                    <td>
                        <div class="rebateSettingLayerOpen link-text" title="<?= h($row['コード']) ?>">


                            <?= h(($row['設定単位'] == "1" ? $row['仕入先名'] :
                                ($row['設定単位'] == "2" ? $row['大分類名'] :
                                    $row['企業食材名称'] . (!empty($row["規格"]) ? "【" . $row['規格'] . "】" : "")))) ?>
                            <?php /* 割戻設定レイヤ用 */ ?>
                            <input type="hidden" name="key" class="rebateSettingsInfo" value="<?= h($key) ?>"/>
                            <input type="hidden" name="shiiresakiCode" class="rebateSettingsInfo"
                                   value="<?= h($row['仕入先CD']) ?>"/>
                            <input type="hidden" name="shiiresakiName" class="rebateSettingsInfo"
                                   value="<?= h($row['仕入先名']) ?>"/>
                            <input type="hidden" name="daibunruiCode" class="rebateSettingsInfo"
                                   value="<?= h($row['大分類CD']) ?>"/>
                            <input type="hidden" name="daibunruiName" class="rebateSettingsInfo"
                                   value="<?= h($row['大分類名']) ?>"/>
                            <input type="hidden" name="kigyoShokuzaiCode" class="rebateSettingsInfo"
                                   value="<?= h($row['企業食材CD']) ?>"/>
                            <input type="hidden" name="gyoshaShokuzaiCode" class="rebateSettingsInfo"
                                   value="<?= h($row['業者食材CD']) ?>"/>
                            <input type="hidden" name="kigyoShokuzaiName" class="rebateSettingsInfo"
                                   value="<?= h($row['企業食材名称']) ?>"/>
                            <input type="hidden" name="kikaku" class="rebateSettingsInfo"
                                   value="<?= h($row['規格']) ?>"/>
                            <input type="hidden" name="newTankaStartDate" class="rebateSettingsInfo"
                                   value="<?= h($row['新単価開始日']) ?>"/>
                            <input type="hidden" name="honbuOldTanka" class="rebateSettingsInfo"
                                   value="<?= h($row['本部旧売価']) ?>"/>
                            <input type="hidden" name="honbuNewTanka" class="rebateSettingsInfo"
                                   value="<?= h($row['本部新売価']) ?>"/>
                            <input type="hidden" name="settingUnit" class="rebateSettingsInfo"
                                   value="<?= h($row['設定単位']) ?>"/>
                            <input type="hidden" name="displayRebateRate" class="rebateSettingsInfo"
                                   value="<?= h($meisaiFormData['displayRebateRate']) ?>"/>
                            <input type="hidden" name="dateBaseDate" class="rebateSettingsInfo"
                                   value="<?= h($meisaiFormData['dateBaseDate']) ?>"/>

                            <?php /* 割戻自動計算・行色付け・設定単位表示用 */ ?>
                            <input type="hidden" class="setting-unit" value="<?= h($row['設定単位']) ?>"/>
                            <input type="hidden" class="rebate-setting-value" value="<?= h($row['価格']); ?>"/>
                            <input type="hidden" class="rebate-setting-yen-or-percent" value="<?= h($row['価格設定']); ?>"/>
                            <input type="hidden" class="honbu-old-tanka" value="<?= h($row['本部旧売価']); ?>"/>
                            <input type="hidden" class="honbu-new-tanka" value="<?= h($row['本部新売価']); ?>"/>
                            <input type="hidden" class="new-tanka-start-date" value="<?= h($row['新単価開始日']); ?>"/>
                            <input type="hidden" class="rebate-tanka-digit rebateSettingsInfo" name="rebateTankaDigit"
                                   value="<?= h($row['割戻単価桁数']); ?>"/>
                            <input type="hidden" class="rebate-tanka-round-way rebateSettingsInfo"
                                   name="rebateTankaRoundWay" value="<?= h($row['割戻単価端数処理']); ?>"/>
                            <input type="hidden" class="valid-settings" value="<?= h($row['有効設定']) ?>"/>
                        </div>
                    </td>
                    <td>
                        <?php if ($row["価格"] != 0) { ?>
                            <?= h($row["価格設定"] === '1' ? number_format($row['価格'], 1) . '%引き' : number_format($row['価格'], 2) . '円引き') ?>
                        <?php } ?>
                    </td>
                    <td>
                        <?= h(($row['企業食材CD'] != "" ? number_format($row['本部旧売価'], 2) : "")) ?>
                    </td>
                    <td>
                        <?php if ($row['企業食材CD'] != "" && $row["新単価開始日"] != "9999/99/99"): ?>
                            <?= h(number_format($row['本部新売価'], 2)) ?>
                        <?php endif ?>
                    </td>
                    <td class="displayOldTankaAfterRebate">
                    </td>
                    <td class="displayNewTankaAfterRebate">
                    </td>
                    <td>
                        <?php if ($row["開始日"] != "0000/00/00") { ?>
                            <?= h($row['開始日']) ?>
                        <?php } ?>
                    </td>
                    <td>
                        <?php if ($row["終了日"] != "9999/99/99") { ?>
                            <?= h($row['終了日']) ?>
                        <?php } ?>
                    </td>
                    <td>
                        <span class="valid-settings-name"></span>
                    </td>
                    <td>
                        <?= h($row['仕入先名']) ?>
                    </td>
                    <td>
                        <?= h($row['大分類名']) ?>
                    </td>
                    <td>
                        <?= h($row['コード']) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->Form->end(); ?>

    <div id="underPaginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'meisaiUnder_'); ?>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>