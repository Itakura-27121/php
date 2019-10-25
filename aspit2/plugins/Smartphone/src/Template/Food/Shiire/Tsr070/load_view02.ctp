<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var mixed[]       $criteriaList
 * @var int           $selectedTenpoListCount
 * @var mixed[]       $pagingList
 * @var int           $firstPageCode
 * @var int           $lastPageCode
 * @var mixed[]       $reportDataList
 * @var mixed[]       $formData
 * @var string        $targetRangeDateFirstRow
 * @var string        $targetRangeDateSecondRow
 */
?>
<?php if ($formData['formType'] === 'search'): ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>

<?= $this->AspitFood->hidden('previewShoriId', ['id' => 'idPreviewShoriId_meisai', 'value' => $formData['previewShoriId']]) ?>
<?= $this->AspitFood->hidden('previewCreateDateTime', ['id' => 'idPreviewCreateDateTime_meisai', 'value' => $formData['previewCreateDateTime']]) ?>
<?= $this->AspitFood->hidden('previewSessionId', ['id' => 'idPreviewSessionId_meisai', 'value' => $formData['previewSessionId']]) ?>
<?= $this->AspitFood->hidden('PDFWorkTableShoriId', ['id' => 'idPDFWorkTableShoriId_meisai', 'value' => $formData['PDFWorkTableShoriId']]) ?>
<?= $this->AspitFood->hidden('batchId', ['id' => 'idBatchIdMeisai', 'value' => '']) ?>
<?= $this->AspitFood->hidden('formType', ['id' => 'idFormTypeMeisai', 'value' => 'meisai']) ?>
<?= $this->AspitFood->hidden('pagingType', ['id' => 'idPagingType', 'value' => '']) ?>
<?= $this->AspitFood->hidden('pageCode', ['value' => $formData['pageCode']]) ?>
<?= $this->AspitFood->hidden('fcMode', ['value' => $formData['fcMode']]) ?>

    <div class="range-date-criteria">
        <div class="range-date-label-space">
            <div class="range-date-label-space">期間：</div>
            <div class="range-date-value-space"><?= h($targetRangeDateFirstRow) ?></div>
        </div>
        <?php if ($targetRangeDateSecondRow !== ''): ?>
            <div class="range-date-label-space">
                <div class="range-date-label-space"></div>
                <div class="range-date-value-space"><?= h($targetRangeDateSecondRow) ?></div>
            </div>
        <?php endif; ?>
        <?php while (count($criteriaList) > 0): ?>
            <?php if (key($criteriaList) === 'targetRangeDate'): ?>
                <input type="hidden" name="targetRangeDateFrom"
                       value="<?= h(substr(current($criteriaList)['hidden'], 0, 10)) ?>">
                <input type="hidden" name="targetRangeDateTo"
                       value="<?= h(substr(current($criteriaList)['hidden'], -10)) ?>">
                <input type="hidden" name="targetRangeDateKubun" value="1">
            <?php elseif (key($criteriaList) === 'tenpoPkey'): ?>
                <?php for ($loop = 0; $loop < count(current($criteriaList)['hidden']); $loop++): ?>
                    <input type="hidden" name="<?= h(key($criteriaList) . '[' . $loop . ']') ?>"
                           value="<?= h(current($criteriaList)['hidden'][$loop]) ?>">
                <?php endfor; ?>
            <?php else: ?>
                <input type="hidden" name="<?= h(key($criteriaList)) ?>"
                       value="<?= h(current($criteriaList)['hidden']) ?>">
                <?php if (key($criteriaList) === 'targetGetsudo'): ?>
                    <input type="hidden" name="targetRangeDateKubun" value="0">
                <?php endif; ?>
            <?php endif; ?>
            <?php array_shift($criteriaList); ?>
        <?php endwhile; ?>
    </div>
<?= $this->AspitFood->formEnd(); ?>
<div id="detailArea">
    <?php endif; ?>
    <?php if (count($reportDataList) > 0): ?>
        <?php foreach ($reportDataList as $reportData): ?>
            <?php if ($reportData['レコードタイプ'] === '総合計'): ?>
                <? /* 🔻▼総合計ここから🔻▼ */ ?>
                <table class="result-table detail-table header">
                    <thead>
                    <tr>
                        <td>
                            <div class="flexbox-space-between">
                                <div class="flexbox-flex-start">
                                    <div class="text-button meisai-toggle-button transform_180">
                                        <span class="content_triangle"></span>
                                    </div>
                                    <div><?= h($reportData['項目左']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="colspan-2" colspan="2"><?= h($reportData['項目右']) ?></td>
                    </tr>
                    </thead>
                    <thead class="meisai">
                    <tr>
                        <td>分類名</td>
                        <td>構成比</td>
                        <td>仕入額</td>
                    </tr>
                    </thead>
                    <tbody class="meisai">
                    <?php foreach ($reportData['科目リスト'] as $kamoku): ?>
                        <?php if ($kamoku['科目名'] !== ''): ?>
                            <tr class="kamokuRow">
                                <td><?= h($kamoku['科目名']) ?></td>
                                <td class="table-cell-right"><?= h($kamoku['構成比']) ?></td>
                                <td class="table-cell-right <?= strlen($kamoku['合計金額']) > 11 ? 'font-size-small' : '' ?>"><?= h($kamoku['合計金額']) ?></td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($kamoku['明細リスト'] as $meisai): ?>
                            <?php for ($loop = 1; $loop <= 8; $loop++): ?>
                                <?php if ($meisai['大分類名' . $loop] !== ''): ?>
                                    <tr class="meisaiRow">
                                        <td><?= h($meisai['大分類名' . $loop]) ?></td>
                                        <td class="table-cell-right"><?= h($meisai['比率' . $loop]) ?></td>
                                        <td class="table-cell-right <?= strlen($meisai['仕入額' . $loop]) > 11 ? 'font-size-small' : '' ?>"><?= h($meisai['仕入額' . $loop]) ?></td>
                                    </tr>
                                <?php endif; ?>
                            <?php endfor; ?>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <? /* ▲▲総合計ここまで▲▲ */ ?>
            <?php elseif ($reportData['レコードタイプ'] === '地区計'): ?>
                <? /* 🔻▼地区計ここから🔻▼ */ ?>
                <table class="result-table detail-table header table-<?= h($reportData['地区ID']) ?>">
                    <thead>
                    <tr>
                        <td>
                            <div class="flexbox-space-between">
                                <div class="flexbox-flex-start">
                                    <div class="text-button meisai-toggle-button transform_180">
                                        <span class="content_triangle"></span>
                                    </div>
                                    <div><?= h($reportData['項目左']) ?></div>
                                </div>
                                <div class="flexbox-flex-end">
                                    <div class="<?= h($reportData['地区ID']) ?> text-button chiku-meisai-toggle-button">
                                        <span class="content_minus"></span>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="colspan-2" colspan="2"><?= h($reportData['項目右']) ?></td>
                    </tr>
                    </thead>
                    <thead class="meisai">
                    <tr>
                        <td>分類名</td>
                        <td>構成比</td>
                        <td>仕入額</td>
                    </tr>
                    </thead>
                    <tbody class="meisai">
                    <?php foreach ($reportData['科目リスト'] as $kamoku): ?>
                        <?php if ($kamoku['科目名'] !== ''): ?>
                            <tr class="kamokuRow">
                                <td><?= h($kamoku['科目名']) ?></td>
                                <td class="table-cell-right"><?= h($kamoku['構成比']) ?></td>
                                <td class="table-cell-right <?= strlen($kamoku['合計金額']) > 11 ? 'font-size-small' : '' ?>"><?= h($kamoku['合計金額']) ?></td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($kamoku['明細リスト'] as $meisai): ?>
                            <?php for ($loop = 1; $loop <= 8; $loop++): ?>
                                <?php if ($meisai['大分類名' . $loop] !== ''): ?>
                                    <tr class="meisaiRow">
                                        <td><?= h($meisai['大分類名' . $loop]) ?></td>
                                        <td class="table-cell-right"><?= h($meisai['比率' . $loop]) ?></td>
                                        <td class="table-cell-right <?= strlen($meisai['仕入額' . $loop]) > 11 ? 'font-size-small' : '' ?>"><?= h($meisai['仕入額' . $loop]) ?></td>
                                    </tr>
                                <?php endif; ?>
                            <?php endfor; ?>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <? /* ▲▲地区計ここまで▲▲ */ ?>
            <?php elseif ($reportData['レコードタイプ'] === '店舗計'): ?>
                <? /* 🔻▼店舗計ここから🔻▼ */ ?>
                <table class="result-table detail-table header table-<?= h($reportData['地区ID']) ?>">
                    <thead>
                    <tr class="tenpoBumonRow">
                        <td>
                            <div class="flexbox-space-between">
                                <div class="flexbox-flex-start">
                                    <div class="text-button meisai-toggle-button transform_180">
                                        <span class="content_triangle"></span>
                                    </div>
                                    <div><?= h($reportData['項目左']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="colspan-2" colspan="2"><?= h($reportData['項目右']) ?></td>
                    </tr>
                    </thead>
                    <thead class="meisai">
                    <tr>
                        <td>分類名</td>
                        <td>構成比</td>
                        <td>仕入額</td>
                    </tr>
                    </thead>
                    <tbody class="meisai">
                    <?php foreach ($reportData['科目リスト'] as $kamoku): ?>
                        <?php if ($kamoku['科目名'] !== ''): ?>
                            <tr class="kamokuRow">
                                <td><?= h($kamoku['科目名']) ?></td>
                                <td class="table-cell-right"><?= h($kamoku['構成比']) ?></td>
                                <td class="table-cell-right <?= strlen($kamoku['合計金額']) > 11 ? 'font-size-small' : '' ?>"><?= h($kamoku['合計金額']) ?></td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($kamoku['明細リスト'] as $meisai): ?>
                            <?php for ($loop = 1; $loop <= 8; $loop++): ?>
                                <?php if ($meisai['大分類名' . $loop] !== ''): ?>
                                    <tr class="meisaiRow">
                                        <td><?= h($meisai['大分類名' . $loop]) ?></td>
                                        <td class="table-cell-right"><?= h($meisai['比率' . $loop]) ?></td>
                                        <td class="table-cell-right <?= strlen($meisai['仕入額' . $loop]) > 11 ? 'font-size-small' : '' ?>"><?= h($meisai['仕入額' . $loop]) ?></td>
                                    </tr>
                                <?php endif; ?>
                            <?php endfor; ?>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <? /* ▲▲店舗計ここまで▲▲ */ ?>
            <?php elseif ($reportData['レコードタイプ'] === '部門計'): ?>
                <? /* 🔻▼部門計ここから🔻▼ */ ?>
                <table class="result-table detail-table header table-<?= h($reportData['地区ID']) ?>">
                    <thead>
                    <tr class="tenpoBumonRow">
                        <td>
                            <div class="flexbox-space-between">
                                <div class="flexbox-flex-start">
                                    <div class="text-button meisai-toggle-button transform_180">
                                        <span class="content_triangle"></span>
                                    </div>
                                    <div>
                                        <div><?= h($reportData['項目左']) ?></div>
                                        <div class="text-align-left"><?= h($reportData['項目中']) ?></div>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="colspan-2" colspan="2"><?= h($reportData['項目右']) ?></td>
                    </tr>
                    </thead>
                    <thead class="meisai">
                    <tr>
                        <td>分類名</td>
                        <td>構成比</td>
                        <td>仕入額</td>
                    </tr>
                    </thead>
                    <tbody class="meisai">
                    <?php foreach ($reportData['科目リスト'] as $kamoku): ?>
                        <?php if ($kamoku['科目名'] !== ''): ?>
                            <tr class="kamokuRow">
                                <td><?= h($kamoku['科目名']) ?></td>
                                <td class="table-cell-right"><?= h($kamoku['構成比']) ?></td>
                                <td class="table-cell-right <?= strlen($kamoku['合計金額']) > 11 ? 'font-size-small' : '' ?>"><?= h($kamoku['合計金額']) ?></td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($kamoku['明細リスト'] as $meisai): ?>
                            <?php for ($loop = 1; $loop <= 8; $loop++): ?>
                                <?php if ($meisai['大分類名' . $loop] !== ''): ?>
                                    <tr class="meisaiRow">
                                        <td><?= h($meisai['大分類名' . $loop]) ?></td>
                                        <td class="table-cell-right"><?= h($meisai['比率' . $loop]) ?></td>
                                        <td class="table-cell-right <?= strlen($meisai['仕入額' . $loop]) > 11 ? 'font-size-small' : '' ?>"><?= h($meisai['仕入額' . $loop]) ?></td>
                                    </tr>
                                <?php endif; ?>
                            <?php endfor; ?>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <? /* ▲▲部門計ここまで▲▲ */ ?>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php elseif ($formData['formType'] === 'meisai'): ?>
        loading
    <?php endif; ?>
    <?php if ($formData['formType'] === 'search'): ?>
</div>
    <div id="notVisibleDetailArea" class="display-none"></div>
<?php endif; ?>
<input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>