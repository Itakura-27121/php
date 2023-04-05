<?php
//インポート
use App\Common\Enum\Food\FcMode;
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
 * @version Rev 23.4.5 V2A9-419 iOS16・Android12対応（s-1161） by メーダーヴィ
 */
?>

<?php if (count($pagingList) > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>

    <?= $this->AspitFood->hidden('previewShoriId', ['id' => 'idPreviewShoriId_meisai', 'value' => $formData['previewShoriId']]) ?>
    <?= $this->AspitFood->hidden('previewCreateDateTime', ['id' => 'idPreviewCreateDateTime_meisai', 'value' => $formData['previewCreateDateTime']]) ?>
    <?= $this->AspitFood->hidden('previewSessionId', ['id' => 'idPreviewSessionId_meisai', 'value' => $formData['previewSessionId']]) ?>
    <?= $this->AspitFood->hidden('PDFWorkTableShoriId', ['id' => 'idPDFWorkTableShoriId_meisai', 'value' => $formData['PDFWorkTableShoriId']]) ?>
    <?= $this->AspitFood->hidden('batchId', ['id' => 'idBatchIdMeisai', 'value' => '']) ?>
    <?= $this->AspitFood->hidden('formType', ['id' => 'idFormTypeMeisai', 'value' => 'meisai']) ?>
    <?= $this->AspitFood->hidden('pagingType', ['id' => 'idPagingType', 'value' => '']) ?>
    <?= $this->AspitFood->hidden('pageCode', ['id' => 'idPageCode', 'value' => $formData['pageCode']]) ?>
    <?= $this->AspitFood->hidden('fcMode', ['value' => $formData['fcMode']]) ?>

    <div id="criteriaInformationArea" class="flexbox-space-between">
        <?php $criteriaCount = count($criteriaList) ?>
        <table id="idCriteriaInformationTableLeft" class="flexbox-flex-start criteriaInformationTable">
            <?php while (count($criteriaList) > ($criteriaCount / 2)): ?>
                <tr>
                    <td><?= h(current($criteriaList)['name']) ?></td>
                    <td><?= h(current($criteriaList)['value']) ?></td>
                </tr>
                <?php if (key($criteriaList) === 'targetRangeDate'): ?>
                    <input type="hidden" name="targetRangeDateFrom"
                           value="<?= h(substr(current($criteriaList)['hidden'], 0, 10)) ?>">
                    <input type="hidden" name="targetRangeDateTo"
                           value="<?= h(substr(current($criteriaList)['hidden'], -10)) ?>">
                    <input type="hidden" name="targetRangeDateKubun" value="1">
                <?php else: ?>
                    <input type="hidden" name="<?= h(key($criteriaList)) ?>"
                           value="<?= h(current($criteriaList)['hidden']) ?>">
                    <?php if (key($criteriaList) === 'targetDate'): ?>
                        <input type="hidden" name="targetRangeDateKubun" value="0">
                    <?php endif; ?>
                <?php endif; ?>
                <?php array_shift($criteriaList); ?>
            <?php endwhile; ?>
        </table>
        <table id="idCriteriaInformationTableRight" class="flexbox-flex-end criteriaInformationTable">
            <?php while (count($criteriaList) > 0): ?>
                <?php if (key($criteriaList) !== 'kigyoCode' && key($criteriaList) !== 'tenpoPkey'): ?>
                    <tr>
                        <td><?= h(current($criteriaList)['name']) ?></td>
                        <td><?= h(current($criteriaList)['value']) ?></td>
                    </tr>
                    <input type="hidden" name="<?= h(key($criteriaList)) ?>"
                           value="<?= h(current($criteriaList)['hidden']) ?>">
                <?php elseif (key($criteriaList) === 'kigyoCode'): ?>
                    <?php if ($formData['fcMode'] === FcMode::FC_SEE || $formData['fcMode'] === FcMode::FC_SER): ?>
                        <tr>
                            <td><?= h(current($criteriaList)['name']) ?></td>
                            <?php if (count(current($criteriaList)['value']) === 1): ?>
                                <td><?= h(current(current($criteriaList)['value'])) ?></td>
                            <?php else: ?>
                                <td><?= $this->AspitFood->select('selectKigyoList', current($criteriaList)['value'], ['id' => 'selectKigyoList', 'val' => h($formData['selectKigyoList'])]); ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endif; ?>
                    <input type="hidden" name="<?= h(key($criteriaList)) ?>"
                           value="<?= h(current($criteriaList)['hidden']) ?>">
                <?php else: ?>
                    <?php if (count(current($criteriaList)['value']) > 0 && $formData['meisaiUnit'] !== '4'): ?>
                        <tr>
                            <td><?= h(current($criteriaList)['name']) ?></td>
                            <?php if (count(current($criteriaList)['value']) === 1): ?>
                                <td><?= h(current(current($criteriaList)['value'])) ?></td>
                                <input type="hidden" name="selectTenpoList" id="selectTenpoList"
                                       value="<?= h($formData['selectTenpoList']) ?>">
                            <?php else: ?>
                                <td><?= $this->AspitFood->select('selectTenpoList', current($criteriaList)['value'], ['id' => 'selectTenpoList', 'val' => h($formData['selectTenpoList'])]); ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endif; ?>
                    <?php for ($loop = 0; $loop < count(current($criteriaList)['hidden']); $loop++): ?>
                        <input type="hidden" name="<?= h(key($criteriaList) . '[' . $loop . ']') ?>"
                               value="<?= h(current($criteriaList)['hidden'][$loop]) ?>">
                    <?php endfor; ?>
                <?php endif; ?>
                <?php array_shift($criteriaList); ?>
            <?php endwhile; ?>
        </table>

    </div>
    <div id="paginationArea" class="flexbox-space-between">
        <div class="flexbox-flex-start">
            <?php if ($formData['pageCode'] <> $firstPageCode): ?>
                <div id="pageFirst" class="pagination-button text-button">|<span class="pagination-symbol-prev"></span>
                </div>
                <div id="pagePrev" class="pagination-button text-button"><span class="pagination-symbol-prev"></span>
                </div>
            <?php endif; ?>
            <?= $this->AspitFood->select('selectPagingList', $pagingList, ['id' => 'selectPagingList', 'class' => 'width-full', 'val' => h($formData['pageCode'])]); ?>
            <?php if ($formData['pageCode'] <> $lastPageCode): ?>
                <div id="pageNext" class="pagination-button text-button"><span class="pagination-symbol-next"></span>
                </div>
                <div id="pageLast" class="pagination-button text-button"><span class="pagination-symbol-next"></span>|
                </div>
            <?php endif; ?>
        </div>
        <div class="flexbox-flex-end">
            <div id="idMeisaiOutputAll" class="meisai-output-button command-button text-button">全データ出力</div>
            <div id="idMeisaiOutputSelected" class="meisai-output-button command-button text-button">選択データ出力</div>
        </div>
    </div>
    <div id="detailArea">
        <table id="resultTable" class="detail-table">
            <thead>
            <tr>
                <td colspan="16">分類別</td>
            </tr>
            <tr>
                <td>比率</td>
                <td colspan="15">仕入額</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($reportDataList as $record): ?>
                <tr class="tenpoBumonRow">
                    <td colspan="6">
                        <?= h($record['項目左']) ?>
                    </td>
                    <td colspan="6">
                        <?= h($record['項目中']) ?>
                    </td>
                    <td colspan="4">
                        <?= h($record['項目右']) ?>
                    </td>
                </tr>
                <?php foreach ($record['科目リスト'] as $kamoku): ?>
                    <?php if ($kamoku['科目名'] !== ''): ?>
                        <tr class="kamokuRow">
                            <td colspan="6">
                                <?= h($kamoku['科目名']) ?>
                            </td>
                            <td colspan="6">
                                <?= h($kamoku['合計金額']) ?>
                            </td>
                            <td colspan="4">
                                <?= h($kamoku['構成比']) ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($kamoku['明細リスト'] as $meisai): ?>
                        <tr class="meisaiRow">
                            <?php for ($loop = 1; $loop <= 8; $loop++): ?>
                                <td colspan="2"><?= h($meisai['大分類名' . $loop]) ?></td>
                            <?php endfor; ?>
                        </tr>
                        <tr class="meisaiRow">
                            <?php for ($loop = 1; $loop <= 8; $loop++): ?>
                                <td class="table-cell-right"><?= h($meisai['比率' . $loop]) ?></td>
                                <td class="table-cell-right"><?= h($meisai['仕入額' . $loop]) ?></td>
                            <?php endfor; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>