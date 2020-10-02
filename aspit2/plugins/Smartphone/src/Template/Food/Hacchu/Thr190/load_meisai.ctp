<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\UserType;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Hacchu\Item\Thr190Define;
use App\View\AspitFoodView;

/**
 * 「入荷予定／発注実績一覧」の明細画面のCTPファイル（スマートフォン用）。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var string        $workUserType
 * @var string        $nouhinDateLabel
 * @var array         $pageList
 * @var string        $pageCode
 * @var string        $kigyoName
 * @var array         $colList
 * @var array         $detailList
 * @version  Rev 20.6.15  No.129 入荷予定／発注実績一覧画面の数量金額一覧表示（s-1059） 新規作成 by 吉村
 */
//ヘッダ固定用
$fixedHead = "rows: 1; body-header-id:commandContainer; box-shadow:0 0 0 0;";
$pageCodeList = array_keys($pageList);
$sortOrder = $requestData['sortOrder'];
$meisaiDataKubun = $requestData['meisaiDataKubun'];
?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
<?= $this->AspitFood->hidden('dataKubun', ['val' => $requestData['dataKubun']]); ?>
<?= $this->AspitFood->hidden('showHacchuComment', ['val' => $requestData['showHacchuComment']]); ?>
<?= $this->AspitFood->hidden('unitKubun', ['val' => $requestData['unitKubun']]); ?>
<?= $this->AspitFood->hidden('showMeisaiCode', ['val' => $requestData['showMeisaiCode']]); ?>
<?= $this->AspitFood->hidden('meisaiDataKubun', ['val' => $requestData['meisaiDataKubun']]); ?>
<?= $this->AspitFood->hidden('targetDateFrom', ['val' => $requestData['targetDateFrom']]); ?>
<?= $this->AspitFood->hidden('targetDateRange', ['val' => $requestData['targetDateRange']]); ?>
<?= $this->AspitFood->hidden('kigyo', ['val' => $requestData['kigyo']]); ?>
<?= $this->AspitFood->hidden('kigyoName', ['val' => $requestData['kigyoName']]); ?>
<?= $this->AspitFood->hidden('tenpo', ['val' => $requestData['tenpo']]); ?>
<?= $this->AspitFood->hidden('tenpoName', ['val' => $requestData['tenpoName']]); ?>
<?= $this->AspitFood->hidden('bumon', ['val' => $requestData['bumon']]); ?>
<?= $this->AspitFood->hidden('bumonName', ['val' => $requestData['bumonName']]); ?>
<?= $this->AspitFood->hidden('kamoku', ['val' => $requestData['kamoku']]); ?>
<?= $this->AspitFood->hidden('kamokuName', ['val' => $requestData['kamokuName']]); ?>
<?= $this->AspitFood->hidden('shiiresaki', ['val' => $requestData['shiiresaki']]); ?>
<?= $this->AspitFood->hidden('shiiresakiName', ['val' => $requestData['shiiresakiName']]); ?>
<?= $this->AspitFood->hidden('sortOrder', ['val' => $requestData['sortOrder']]); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => $requestData['fcmode']]); ?>
<?= $this->AspitFood->hidden('tenpoKubun', ['val' => $requestData['tenpoKubun']]); ?>
<?= $this->AspitFood->hidden('baseDate', ['val' => $requestData['baseDate']]); ?>
<?= $this->AspitFood->hidden('createDateTime', ['val' => $requestData['createDateTime']]); ?>
<?= $this->AspitFood->formEnd(); ?>

<?php
$pageInfoListList = [];
//納品日
$pageInfoList = [$nouhinDateLabel, '：', ''];
$pageInfoList[2] = $requestData['targetDateFrom'];
$pageInfoList[2] .= '～';
$pageInfoList[2] .= date_create_immutable($requestData['targetDateFrom'])->modify('+' . ($requestData['targetDateRange'] - 1) . ' days')->format(DateTimeUtility::DATE);
$pageInfoListList[] = $pageInfoList;
if (Thr190Define::hasPageBreak_Kigyo($sortOrder)) {
    if ($requestData['fcmode'] === FcMode::FC_SEE || $requestData['fcmode'] === FcMode::FC_SER) {
        //企業
        $pageInfoList = ['', '：', ''];
        $pageInfoList[0] = $requestData['fcmode'] === FcMode::FC_SEE ? '企業(R)' : '企業(E)';
        if (Thr190Define::hasPageBreak_Tenpo($sortOrder)) {
            $pageInfoList[2] = $kigyoName;
        } else {
            $pageInfoList[2] = $this->AspitFood->select('loadMeisai_page', $pageList, ['val' => $pageCode]);
        }
        $pageInfoListList[] = $pageInfoList;
    }
}
if (Thr190Define::hasPageBreak_Tenpo($sortOrder) && $this->getAspitSession()->workUserType() !== UserType::TENPO) {
    //店舗
    $pageInfoList = ['店舗', '：', ''];
    $pageInfoList[2] = $this->AspitFood->select('loadMeisai_page', $pageList, ['val' => $pageCode]);
    $pageInfoListList[] = $pageInfoList;
}
?>
<div id="pageInfoArea_loadMeisai" class="base-color-border">
    <table id="pageInfoTable_loadMeisai">
        <?php foreach ($pageInfoListList as $pageInfoList): ?>
            <tr>
                <?php foreach ($pageInfoList as $pageInfo): ?>
                    <td><?= $pageInfo ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php
$dummyPagingData = new PagingItem();
$dummyPagingData->page = array_search($pageCode, $pageCodeList) + 1;
$dummyPagingData->maxpage = count($pageCodeList);
?>
<div id="paginationArea_loadMeisai" class="flexbox-flex-start">
    <?= $this->AspitPaginator->prev($dummyPagingData, 'loadMeisai_'); ?>
    <?= $this->AspitPaginator->next($dummyPagingData, 'loadMeisai_'); ?>
</div>

<?php
$colCount = count($colList) + 1;
$key = 0;
?>
<div id="detailArea_loadMeisai">
    <!--suppress HtmlUnknownAttribute : ヘッダ固定の為 -->
    <table id="detailTable_loadMeisai" class="border-table" _fixedhead="<?= $fixedHead; ?>">
        <thead>
        <tr>
            <?php foreach ($colList as $date): ?>
                <td class="criteria-cell-label">
                    <?= $date->format('m/d'); ?><br><?= DateTimeUtility::getWeekdayAbbr($date); ?>
                </td>
            <?php endforeach; ?>
            <td class="criteria-cell-label">合計</td>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($detailList as $dataL1): ?>
            <?php
            $groupContents = '';
            if ($sortOrder === Thr190Define::SORT_ORDER_SHOKUZAI_TENPO) {
                //・表示順が「食材コード、店舗コード」の場合のみ、グループヘッダが食材なので決め打ち対応
                $key++;
                $shokuzaiCode = h($dataL1['shokuzaiCode']);
                $shokuzaiName = h($dataL1['shokuzaiName']);
                $hacchuUnit = h($dataL1['hacchuUnit']);
                $tankaUnit = h($dataL1['tankaUnit']);
                $toggleTriangleIcons = $this->AspitFood->toggleTriangleIcons($key);
                $groupContents .= <<<HTML
<div class='shokuzai-header' data-key='{$key}'>
    {$toggleTriangleIcons}食材名称：{$shokuzaiName}
</div>
<div class='shokuzai-detail shokuzai-detail-{$key} display-none'>
    食材コード：{$shokuzaiCode}
</div>
HTML;
                if ($meisaiDataKubun === Thr190Define::MEISAI_DATA_KUBUN_QUANTITY || $meisaiDataKubun === Thr190Define::MEISAI_DATA_KUBUN_QUANTITY_KINGAKU) {
                    $groupContents .= <<<HTML
<div class='shokuzai-detail shokuzai-detail-{$key} display-none'>
    <span class='hacchu-unit'>発注単位：{$hacchuUnit}</span>
    <span class='tanka-unit'>単価単位：{$tankaUnit}</span>
</div>
HTML;
                }
            } else {
                if ($dataL1['text']) {
                    $groupContents .= '<div>' . h($dataL1['text']) . '</div>';
                }
            }
            ?>
            <?php foreach ($dataL1['list'] as $dataL2): ?>
                <?php
                if ($dataL2['text']) {
                    $groupContents .= '<div>' . h($dataL2['text']) . '</div>';
                }
                if ($dataL2['commentList']) {
                    //「発注コメント表示」がONの場合のみのため、level-1が部門、level-2が仕入先
                    $groupContents .= '<div>';
                    $groupContents .= h('＜＜発注コメント＞＞');
                    foreach ($dataL2['commentList'] as $commentData) {
                        $groupContents .= '<div class="flexbox-flex-start">';
                        $groupContents .= '<div>' . h($commentData['date']) . '</div>';
                        $groupContents .= '<div>：</div>';
                        $groupContents .= '<div>' . lfToBr(implode("\n", $commentData['comment'])) . '</div>';
                        $groupContents .= '</div>';
                    }
                    $groupContents .= '</div>';
                }
                ?>
                <?php foreach ($dataL2['list'] as $dataL3): ?>
                    <?php
                    if ($dataL3['text']) {
                        $groupContents .= '<div>' . h($dataL3['text']) . '</div>';
                    }
                    ?>
                    <?php if ($groupContents > ''): ?>
                        <tr>
                            <td colspan="<?= $colCount; ?>" class="cell-group">
                                <?= $groupContents; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($dataL3['list'] as $row): ?>
                        <tr>
                            <?php if ($row['recordType'] === Thr190Define::RECORD_TYPE_SUMMARY): ?>
                                <td colspan="<?= $colCount; ?>" class="cell-meisai table-cell-center">
                                    合計
                                </td>
                            <?php else: ?>
                                <td colspan="<?= $colCount; ?>" class="cell-meisai table-cell-left">
                                    <?php if (Thr190Define::getMeisaiHeaderLabel_Name($sortOrder) === '食材名称'): ?>
                                        <?php
                                        //食材の場合は、開閉あり
                                        $key++;
                                        ?>
                                        <div class="shokuzai-header" data-key="<?= $key ?>">
                                            <?= $this->AspitFood->toggleTriangleIcons((string)$key) . '食材名称：' . h($row['rowName']); ?>
                                        </div>
                                        <div class="shokuzai-detail shokuzai-detail-<?= $key ?> display-none">
                                            食材コード：<?= h($row['rowCode']) ?>
                                        </div>
                                        <?php if ($meisaiDataKubun === Thr190Define::MEISAI_DATA_KUBUN_QUANTITY || $meisaiDataKubun === Thr190Define::MEISAI_DATA_KUBUN_QUANTITY_KINGAKU): ?>
                                            <div class="shokuzai-detail shokuzai-detail-<?= $key ?> display-none">
                                                <span class="hacchu-unit">発注単位：<?= h($row['hacchuUnit']) ?></span>
                                                <span class="tanka-unit">単価単位：<?= h($row['tankaUnit']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                    <?php elseif (Thr190Define::getMeisaiHeaderLabel_Name($sortOrder) === '店舗名称'): ?>
                                        店舗：<?= $row['rowCode'] ?> <?= h($row['rowName']); ?>
                                    <?php elseif (Thr190Define::getMeisaiHeaderLabel_Name($sortOrder) === '仕入先名称'): ?>
                                        仕入先：<?= $row['rowCode'] ?> <?= h($row['rowName']); ?>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                        <tr>
                            <?php for ($idx = 1; $idx <= $requestData['targetDateRange']; $idx++): ?>
                                <td class="cell-plain table-cell-right">
                                    <?php if ($meisaiDataKubun === Thr190Define::MEISAI_DATA_KUBUN_QUANTITY): ?>
                                        <?= Thr190Define::format3($row["quantity_{$idx}"]); ?>
                                    <?php elseif ($meisaiDataKubun === Thr190Define::MEISAI_DATA_KUBUN_KINGAKU): ?>
                                        <?= Thr190Define::format0($row["kingaku_{$idx}"]); ?>
                                    <?php elseif ($meisaiDataKubun === Thr190Define::MEISAI_DATA_KUBUN_QUANTITY_KINGAKU): ?>
                                        <table class="cell-data-table">
                                            <tr>
                                                <td><?= Thr190Define::format3($row["quantity_{$idx}"]); ?></td>
                                                <td><?= empty(Thr190Define::format3($row["quantity_{$idx}"])) && empty(Thr190Define::format0($row["kingaku_{$idx}"])) ? '' : '/'; ?></td>
                                                <td><?= Thr190Define::format0($row["kingaku_{$idx}"]); ?></td>
                                            </tr>
                                        </table>
                                    <?php endif; ?>
                                </td>
                            <?php endfor; ?>
                            <td class="cell-plain table-cell-right">
                                <?php if ($meisaiDataKubun === Thr190Define::MEISAI_DATA_KUBUN_QUANTITY): ?>
                                    <?= Thr190Define::format3($row['quantity_Total'], true); ?>
                                <?php elseif ($meisaiDataKubun === Thr190Define::MEISAI_DATA_KUBUN_KINGAKU): ?>
                                    <?= Thr190Define::format0($row['kingaku_Total'], true); ?>
                                <?php elseif ($meisaiDataKubun === Thr190Define::MEISAI_DATA_KUBUN_QUANTITY_KINGAKU): ?>
                                    <table class="cell-data-table">
                                        <tr>
                                            <td><?= Thr190Define::format3($row['quantity_Total'], true); ?></td>
                                            <td>/</td>
                                            <td><?= Thr190Define::format0($row['kingaku_Total'], true); ?></td>
                                        </tr>
                                    </table>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php
                    $groupContents = '';
                    ?>
                <?php endforeach; ?>
                <?php
                $groupContents = '';
                ?>
            <?php endforeach; ?>
            <?php
            $groupContents = '';
            ?>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>
